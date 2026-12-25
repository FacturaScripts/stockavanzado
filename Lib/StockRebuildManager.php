<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2020-2026 Carlos García Gómez <carlos@facturascripts.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace FacturaScripts\Plugins\StockAvanzado\Lib;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\DataSrc\Almacenes;
use FacturaScripts\Core\KernelException;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\StockMovementManager;
use FacturaScripts\Dinamic\Model\Stock;
use FacturaScripts\Dinamic\Model\Variante;
use FacturaScripts\Plugins\StockAvanzado\Contract\StockRebuildModInterface;
use Throwable;

/**
 * Está clase sirve para recalcular el stock de todos los productos
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class StockRebuildManager
{
    /** @var DataBase */
    private static $db;

    /** @var int|null */
    protected static $idproducto = null;

    /** @var StockRebuildModInterface[] */
    private static $mods = [];

    /**
     * Registra un mod de otro plugin que añade cantidades reservadas o pendientes de recibir al recalcular el stock.
     *
     * @param StockRebuildModInterface $mod mod a registrar.
     * @return void
     */
    public static function addMod(StockRebuildModInterface $mod): void
    {
        static::$mods[] = $mod;
    }

    /**
     * Recalcula el stock (cantidad, pendiente de recibir y reservado) desde los movimientos y las líneas pendientes.
     *
     * @param int|null $idproducto limita a un producto, o null para todos.
     * @param array $messages mensajes de salida.
     * @param bool $cron si es true no se muestran los mensajes en el log.
     * @return void
     */
    public static function rebuild(?int $idproducto = null, array &$messages = [], bool $cron = false): void
    {
        if (false === static::db()->tableExists('stocks_movimientos')) {
            $messages[] = 'stock-rebuild-no-table-movements';
            return;
        }

        self::setIdProducto($idproducto);

        $newTransaction = false === static::db()->inTransaction() && static::db()->beginTransaction();
        try {
            static::clear();

            foreach (Almacenes::all() as $war) {
                foreach (static::calculateStockData($war->codalmacen) as $data) {
                    $stock = new Stock();
                    $where = [
                        Where::eq('codalmacen', $data['codalmacen']),
                        Where::eq('referencia', $data['referencia'])
                    ];
                    if ($stock->loadWhere($where)) {
                        // el stock ya existe
                        $stock->loadFromData($data);
                    } else {
                        // si la referencia ya no existe (renombrada o eliminada), la omitimos
                        $variante = new Variante();
                        if (false === $variante->loadWhereEq('referencia', $data['referencia'])) {
                            Tools::log()->warning('stock-rebuild-reference-not-found', [
                                '%referencia%' => $data['referencia'],
                                '%codalmacen%' => $data['codalmacen']
                            ]);
                            continue;
                        }

                        // creamos un nuevo stock
                        $stock = new Stock($data);
                        $stock->idproducto = $variante->idproducto;
                    }

                    if (false === $stock->save()) {
                        $messages[] = 'error-saving-stock';
                        if ($newTransaction) {
                            static::db()->rollBack();
                        }
                        return;
                    }
                }
            }
        } catch (Throwable $th) {
            // si falla un mod de otro plugin, no dejamos el stock a cero
            if ($newTransaction && static::db()->inTransaction()) {
                static::db()->rollback();
            }
            self::setIdProducto(null);
            throw $th;
        }

        if ($newTransaction) {
            static::db()->commit();
        }

        self::setIdProducto(null);

        // si hemos ejecutado la clase desde el cron, terminamos
        if ($cron) {
            return;
        }

        // mostramos los mensajes
        foreach ($messages as $message) {
            Tools::log('audit')->warning($message);
        }
    }

    /**
     * Actualiza la cantidad en stock de una referencia en un almacén con el saldo de su último movimiento.
     */
    public static function rebuildReference(string $codalmacen, string $referencia, array &$messages = []): void
    {
        $lastMovement = StockMovementManager::getLastMovement($codalmacen, $referencia);
        if (false === $lastMovement->exists()) {
            return;
        }

        $where = [
            Where::eq('codalmacen', $codalmacen),
            Where::eq('referencia', $referencia)
        ];
        $stock = new Stock();
        if (false === $stock->loadWhere($where)) {
            $stock->codalmacen = $codalmacen;
            $stock->idproducto = $lastMovement->idproducto;
            $stock->referencia = $referencia;
        }

        $stock->cantidad = $lastMovement->saldo;
        if (false === $stock->save()) {
            $messages[] = 'error-saving-stock';
        }
    }

    /**
     * Pone a cero los stocks, el stock físico de variantes y de productos antes de recalcular.
     *
     * @return void
     */
    protected static function clear(): void
    {
        if (false === static::db()->tableExists('stocks')) {
            return;
        }

        $sqlStock = "UPDATE stocks SET cantidad = '0', disponible = '0', pterecibir = '0', reservada = '0'";
        $sqlVariante = "UPDATE variantes SET stockfis = '0'";
        $sqlProducto = "UPDATE productos SET stockfis = '0'";
        if (null !== static::$idproducto) {
            $sqlStock .= " WHERE idproducto = " . static::db()->var2str(static::$idproducto) . ";";
            $sqlVariante .= " WHERE idproducto = " . static::db()->var2str(static::$idproducto) . ";";
            $sqlProducto .= " WHERE idproducto = " . static::db()->var2str(static::$idproducto) . ";";
        }

        static::db()->exec($sqlStock);
        static::db()->exec($sqlVariante);
        static::db()->exec($sqlProducto);
    }

    /**
     * Calcula los datos de stock de un almacén: cantidad del último movimiento, pendiente de recibir y reservado.
     *
     * @param string $codalmacen almacén.
     * @return array
     */
    protected static function calculateStockData(string $codalmacen): array
    {
        $stockData = [];
        static::setPterecibir($stockData, $codalmacen);
        static::setReservada($stockData, $codalmacen);

        // obtenemos un array de referencias únicas
        $sql = "SELECT referencia"
            . " FROM stocks_movimientos"
            . " WHERE codalmacen = " . static::db()->var2str($codalmacen);
        if (null !== static::$idproducto) {
            $sql .= " AND idproducto = " . static::db()->var2str(static::$idproducto);
        }
        $sql .= " GROUP BY 1";
        $rows = static::db()->select($sql);

        // si no hay referencias, devolvemos array vacío
        if (empty($rows)) {
            return $stockData;
        }

        foreach ($rows as $row) {
            // obtenemos el último movimiento de cada referencia
            $lastMovement = StockMovementManager::getLastMovement($codalmacen, $row['referencia']);

            $ref = trim($row['referencia']);
            if (!isset($stockData[$ref])) {
                $stockData[$ref] = [
                    'codalmacen' => $codalmacen,
                    'pterecibir' => 0,
                    'referencia' => $ref,
                    'reservada' => 0
                ];
            }
            $stockData[$ref]['cantidad'] = $lastMovement->saldo;
        }

        return $stockData;
    }

    /**
     * Devuelve la conexión a la base de datos, creándola la primera vez.
     *
     * @return DataBase
     */
    protected static function db(): DataBase
    {
        if (!isset(static::$db)) {
            static::$db = new DataBase();
        }

        return static::$db;
    }

    /**
     * Establece el producto a recalcular, o null para todos.
     *
     * @param int|null $idproducto producto.
     * @return void
     */
    public static function setIdProducto(?int $idproducto): void
    {
        static::$idproducto = $idproducto;
    }

    /**
     * Calcula las cantidades pendientes de recibir para un almacén
     * para cada tipo de documento de proveedor y para los mods de otros plugins.
     *
     * @param array $stockData
     * @param string $codalmacen
     * @return void
     * @throws KernelException
     */
    protected static function setPterecibir(array &$stockData, string $codalmacen): void
    {
        static::applyPteRecibirFromTable($stockData, $codalmacen, 'pedidosprov', 'idpedido');
        static::applyPteRecibirFromTable($stockData, $codalmacen, 'albaranesprov', 'idalbaran');
        static::applyPteRecibirFromTable($stockData, $codalmacen, 'facturasprov', 'idfactura');
        foreach (static::$mods as $mod) {
            static::applyFromMod($stockData, $codalmacen, 'pterecibir', $mod->getPterecibir($codalmacen, static::$idproducto));
        }
    }

    /**
     * Calcula las cantidades reservadas para un almacén
     * para cada tipo de documento de cliente y para los mods de otros plugins.
     *
     * @param array $stockData
     * @param string $codalmacen
     * @return void
     * @throws KernelException
     */
    protected static function setReservada(array &$stockData, string $codalmacen): void
    {
        static::applyReservadaFromTable($stockData, $codalmacen, 'pedidoscli', 'idpedido');
        static::applyReservadaFromTable($stockData, $codalmacen, 'albaranescli', 'idalbaran');
        static::applyReservadaFromTable($stockData, $codalmacen, 'facturascli', 'idfactura');
        foreach (static::$mods as $mod) {
            static::applyFromMod($stockData, $codalmacen, 'reservada', $mod->getReservada($codalmacen, static::$idproducto));
        }
    }

    /**
     * Aplica las cantidades pendientes de recibir desde una tabla específica
     *
     * @param array $stockData
     * @param string $codalmacen
     * @param string $table
     * @param string $field
     * @return void
     * @throws KernelException
     */
    private static function applyPteRecibirFromTable(array &$stockData, string $codalmacen, string $table, string $field): void
    {
        $linesTable = 'lineas' . $table;
        if (false === static::db()->tableExists($linesTable)) {
            return;
        }

        $sql = "SELECT l.referencia,"
            . " SUM(CASE WHEN l.cantidad > l.servido THEN l.cantidad - l.servido ELSE 0 END) as pte"
            . " FROM {$linesTable} l"
            . " JOIN {$table} p ON p.{$field} = l.{$field}"
            . " WHERE l.referencia IS NOT NULL";

        if (null !== static::$idproducto) {
            $sql .= " AND l.idproducto = " . static::db()->var2str(static::$idproducto);
        }

        $sql .= " AND l.actualizastock = '2'"
            . " AND p.codalmacen = " . static::db()->var2str($codalmacen)
            . " GROUP BY 1;";

        foreach (static::db()->select($sql) as $row) {
            $ref = trim($row['referencia']);
            if (!isset($stockData[$ref])) {
                $stockData[$ref] = [
                    'cantidad' => 0,
                    'codalmacen' => $codalmacen,
                    'referencia' => $ref,
                    'reservada' => 0,
                    'pterecibir' => 0,
                ];
            }

            $stockData[$ref]['pterecibir'] += (float)$row['pte'];
        }
    }

    /**
     * Suma a un campo del stock las cantidades de un mod de otro plugin. Solo se aceptan referencias de productos que
     * controlan stock y, si se recalcula un único producto, solo las suyas: con cualquier otra referencia
     * pondríamos a cero el stock de un producto que no se está recalculando.
     *
     * @param array $stockData
     * @param string $codalmacen
     * @param string $field pterecibir o reservada.
     * @param array $quantities cantidades del mod, indexadas por referencia.
     * @return void
     * @throws KernelException
     */
    private static function applyFromMod(array &$stockData, string $codalmacen, string $field, array $quantities): void
    {
        if (empty($quantities)) {
            return;
        }

        // PHP convierte en enteros las claves numéricas de los arrays
        $refs = array_map(fn($ref) => static::db()->var2str((string)$ref), array_keys($quantities));
        $sql = "SELECT v.referencia FROM variantes v"
            . " JOIN productos p ON p.idproducto = v.idproducto"
            . " WHERE p.nostock = " . static::db()->var2str(false)
            . " AND v.referencia IN (" . implode(',', $refs) . ")";
        if (null !== static::$idproducto) {
            $sql .= " AND v.idproducto = " . static::db()->var2str(static::$idproducto);
        }

        foreach (static::db()->select($sql) as $row) {
            $ref = trim($row['referencia']);
            if (!isset($quantities[$ref])) {
                continue;
            }

            if (!isset($stockData[$ref])) {
                $stockData[$ref] = [
                    'cantidad' => 0,
                    'codalmacen' => $codalmacen,
                    'pterecibir' => 0,
                    'referencia' => $ref,
                    'reservada' => 0,
                ];
            }

            $stockData[$ref][$field] += (float)$quantities[$ref];
        }
    }

    /**
     * Aplica las cantidades reservadas desde una tabla específica
     *
     * @param array $stockData
     * @param string $codalmacen
     * @param string $table
     * @param string $field
     * @return void
     * @throws KernelException
     */
    private static function applyReservadaFromTable(array &$stockData, string $codalmacen, string $table, string $field): void
    {
        $linesTable = 'lineas' . $table;
        if (false === static::db()->tableExists($linesTable)) {
            return;
        }

        $sql = "SELECT l.referencia,"
            . " SUM(CASE WHEN l.cantidad > l.servido THEN l.cantidad - l.servido ELSE 0 END) as reservada"
            . " FROM {$linesTable} l"
            . " JOIN {$table} p ON p.{$field} = l.{$field}"
            . " WHERE l.referencia IS NOT NULL";

        if (null !== static::$idproducto) {
            $sql .= " AND l.idproducto = " . static::db()->var2str(static::$idproducto);
        }

        $sql .= " AND l.actualizastock = '-2'"
            . " AND p.codalmacen = " . static::db()->var2str($codalmacen)
            . " GROUP BY 1;";

        foreach (static::db()->select($sql) as $row) {
            $ref = trim($row['referencia']);
            if (!isset($stockData[$ref])) {
                $stockData[$ref] = [
                    'cantidad' => 0,
                    'codalmacen' => $codalmacen,
                    'pterecibir' => 0,
                    'referencia' => $ref,
                    'reservada' => 0,
                ];
            }

            $stockData[$ref]['reservada'] += (float)$row['reservada'];
        }
    }
}
