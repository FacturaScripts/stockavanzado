<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2013-2026 Carlos García Gómez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\StockAvanzado\Model;

use FacturaScripts\Core\Session;
use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Template\ModelTrait;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\StockMovementManager;
use FacturaScripts\Dinamic\Model\Almacen;
use FacturaScripts\Dinamic\Model\ConteoStock as DinConteoStock;
use FacturaScripts\Dinamic\Model\LineaTransferenciaStock;
use FacturaScripts\Dinamic\Model\Producto;
use FacturaScripts\Dinamic\Model\Stock;
use FacturaScripts\Dinamic\Model\TransferenciaStock as DinTransferenciaStock;

/**
 * @author Cristo M. Estévez Hernández  <cristom.estevez@gmail.com>
 * @author Carlos García Gómez          <carlos@facturascripts.com>
 */
class TransferenciaStock extends ModelClass
{
    use ModelTrait;

    /** @var string */
    public $codalmacendestino;

    /** @var string */
    public $codalmacenorigen;

    /** @var bool */
    public $completed;

    /** @var string */
    public $fecha;

    /** @var string */
    public $fecha_completed;

    /** @var int */
    public $idtrans;

    /** @var string */
    public $nick;

    /**  @var string */
    public $observaciones;

    /**
     * Añade una línea a la transferencia, o suma a la existente de la misma referencia.
     *
     * @param string $referencia referencia de la variante.
     * @param int $idproducto producto de la referencia.
     * @param float $quantity cantidad a transferir.
     * @return LineaTransferenciaStock línea guardada.
     */
    public function addLine(string $referencia, int $idproducto, float $quantity): LineaTransferenciaStock
    {
        if ($this->completed) {
            Tools::log()->warning('cannot-modify-completed-transfer');
            return new LineaTransferenciaStock();
        }

        $line = new LineaTransferenciaStock();
        $where = [
            Where::eq('idtrans', $this->idtrans),
            Where::eq('referencia', $referencia)
        ];
        $orderBy = ['idlinea' => 'DESC'];

        // si no existe la línea, la creamos
        if (false === $line->loadWhere($where, $orderBy)) {
            $line->cantidad = $quantity;
            $line->idtrans = $this->idtrans;
            $line->idproducto = $idproducto;
            $line->referencia = $referencia;
        } else {
            // si ya existe la línea, incrementamos la cantidad
            $line->cantidad += $quantity;
        }

        $line->fecha = Tools::dateTime();
        $line->nick = Session::user()->nick;

        $resultLine = $this->pipe('addLine', $line);
        if (null !== $resultLine) {
            $line = $resultLine;
        }

        $line->save();
        return $line;
    }

    /**
     * Valores por defecto: abierta, fecha y hora actuales y usuario actual.
     *
     * @return void
     */
    public function clear(): void
    {
        parent::clear();
        $this->completed = false;
        $this->fecha = Tools::dateTime();
        $this->nick = Session::user()->nick;
    }

    /**
     * Elimina la transferencia; si estaba completada deshace el traspaso de cada línea.
     *
     * @return bool
     */
    public function delete(): bool
    {
        $transfer = new DinTransferenciaStock();
        if (false === $transfer->load($this->idtrans)) {
            return false;
        }

        $newTransaction = false === self::db()->inTransaction() && self::db()->beginTransaction();
        foreach ($this->getLines(['fecha' => 'DESC']) as $line) {
            // si la transferencia no está completada, saltamos
            if (false === $transfer->completed) {
                continue;
            }

            // ejecutamos las extensiones
            if (false === $this->pipeFalse('deleteLineTransfer', $line, $transfer)) {
                if ($newTransaction) {
                    self::db()->rollback();
                }
                return false;
            }

            // cargamos el stock de la línea
            $stock = new Stock();
            $where = [
                Where::eq('codalmacen', $transfer->codalmacenorigen),
                Where::eq('referencia', $line->referencia)
            ];
            if (false === $stock->loadWhere($where)) {
                if ($newTransaction) {
                    self::db()->rollback();
                }
                return false;
            }

            // transferimos el stock de la línea
            if (false === $stock->transferTo($transfer->codalmacendestino, 0 - $line->cantidad)) {
                if ($newTransaction) {
                    self::db()->rollback();
                }
                return false;
            }

            // eliminamos la línea
            $line->bypassCompletedCheck = true;
            if (false === $line->delete()) {
                if ($newTransaction) {
                    self::db()->rollback();
                }
                return false;
            }

            // los movimientos de stock los reconstruye el worker
            StockMovementManager::queueProductRebuild($line->idproducto);
        }

        // eliminamos la transferencia
        if (false === parent::delete()) {
            if ($newTransaction) {
                self::db()->rollback();
            }
            return false;
        }

        if ($newTransaction) {
            self::db()->commit();
        }
        return true;
    }

    /**
     * Devuelve las líneas de la transferencia.
     *
     * @param array $order orden de las líneas.
     * @param int $offset desplazamiento.
     * @param int $limit máximo de líneas (0 = todas).
     * @return array
     */
    public function getLines(array $order = [], int $offset = 0, int $limit = 0): array
    {
        $where = [Where::eq('idtrans', $this->id())];
        return LineaTransferenciaStock::all($where, $order, $offset, $limit);
    }

    /**
     * Devuelve el almacén de destino.
     *
     * @return Almacen
     */
    public function getWarehouseDest(): Almacen
    {
        $warehouse = new Almacen();
        $warehouse->load($this->codalmacendestino);
        return $warehouse;
    }

    /**
     * Devuelve el almacén de origen.
     *
     * @return Almacen
     */
    public function getWarehouseOrig(): Almacen
    {
        $warehouse = new Almacen();
        $warehouse->load($this->codalmacenorigen);
        return $warehouse;
    }

    /**
     * Carga las tablas de las que depende antes de crear la de transferencias.
     *
     * @return string
     */
    public function install(): string
    {
        // dependencias
        new Almacen();

        return parent::install();
    }

    /**
     * Columna de la clave primaria.
     *
     * @return string
     */
    public static function primaryColumn(): string
    {
        return 'idtrans';
    }

    /**
     * Nombre de la tabla.
     *
     * @return string
     */
    public static function tableName(): string
    {
        return 'stocks_transferencias';
    }

    /**
     * Sanea las observaciones y comprueba que los almacenes son distintos y de la misma empresa.
     *
     * @return bool
     */
    public function test(): bool
    {
        $this->observaciones = Tools::noHtml($this->observaciones);

        // sin los dos almacenes no hay transferencia posible
        if (empty($this->codalmacenorigen) || empty($this->codalmacendestino)) {
            Tools::log()->warning('warehouse-not-found');
            return false;
        }

        if ($this->codalmacenorigen == $this->codalmacendestino) {
            Tools::log()->warning('warehouse-cant-be-same');
            return false;
        }

        if ($this->getIdempresa($this->codalmacendestino) !== $this->getIdempresa($this->codalmacenorigen)) {
            Tools::log()->warning('warehouse-must-be-same-business');
            return false;
        }

        return parent::test();
    }

    /**
     * Completa la transferencia: comprueba el stock de origen, lo mueve al destino y encola la reconstrucción de movimientos, en una transacción.
     *
     * @return bool
     */
    public function transferStock(): bool
    {
        $transfer = new DinTransferenciaStock();
        if (false === $transfer->load($this->idtrans)) {
            return false;
        }

        // si la transferencia ya está completada, no hacemos nada
        if ($transfer->completed) {
            return true;
        }

        // si no hay líneas no se puede completar la transferencia
        $lines = $transfer->getLines(['fecha' => 'ASC']);
        if (empty($lines)) {
            Tools::log()->warning('transfer-without-lines');
            return false;
        }

        // establecemos la fecha de fin del conteo
        $transfer->fecha_completed = Tools::dateTime();

        $newTransaction = false === self::db()->inTransaction() && self::db()->beginTransaction();
        foreach ($lines as $line) {
            // comprobamos que el producto sigue gestionando stock
            $product = new Producto();
            if ($product->load($line->idproducto) && $product->nostock) {
                Tools::log()->warning('no-stock-this-product', ['%referencia%' => $line->referencia]);
                if ($newTransaction) {
                    self::db()->rollback();
                }
                return false;
            }

            // cargamos el stock de la línea
            $stock = new Stock();
            $where = [
                Where::eq('codalmacen', $transfer->codalmacenorigen),
                Where::eq('referencia', $line->referencia)
            ];
            if (false === $stock->loadWhere($where) || $stock->cantidad < $line->cantidad) {
                Tools::log()->warning('not-enough-stock', ['%reference%' => $line->referencia]);
                if ($newTransaction) {
                    self::db()->rollback();
                }
                return false;
            }

            // transferimos el stock de la línea
            if (false === $stock->transferTo($transfer->codalmacendestino, $line->cantidad)) {
                if ($newTransaction) {
                    self::db()->rollback();
                }
                return false;
            }

            // los movimientos de stock los reconstruye el worker
            StockMovementManager::queueProductRebuild($line->idproducto);

            // ejecutamos las extensiones
            if (false === $this->pipeFalse('transferStock', $line, $transfer)) {
                if ($newTransaction) {
                    self::db()->rollback();
                }
                return false;
            }
        }

        $transfer->completed = true;
        if (false === $transfer->save()) {
            if ($newTransaction) {
                self::db()->rollback();
            }
            return false;
        }

        if ($newTransaction) {
            self::db()->commit();
        }
        return true;
    }

    /**
     * URL de la transferencia; el listado por defecto es el de almacenes.
     *
     * @param string $type tipo de URL.
     * @param string $list listado de retorno.
     * @return string
     */
    public function url(string $type = 'auto', string $list = 'ListAlmacen?activetab=List'): string
    {
        return parent::url($type, $list);
    }

    /**
     * Devuelve la empresa de un almacén.
     *
     * @param string $codalmacen almacén.
     * @return int
     */
    protected function getIdempresa(string $codalmacen): int
    {
        $warehouse = new Almacen;
        $warehouse->load($codalmacen);
        return (int)$warehouse->idempresa;
    }

    /**
     * Revalida la fecha cuando cambia.
     *
     * @param string $field campo que cambia.
     * @return bool
     */
    protected function onChange(string $field): bool
    {
        if ($field === 'fecha' && false === $this->testDate()) {
            return false;
        }

        return parent::onChange($field);
    }

    /**
     * Valida la fecha antes de insertar.
     *
     * @return bool
     */
    protected function saveInsert(): bool
    {
        if (false === $this->testDate()) {
            return false;
        }

        return parent::saveInsert();
    }

    /**
     * Valida la fecha: no futura y no anterior al último conteo completado de los almacenes de origen y destino.
     *
     * @return bool
     */
    protected function testDate(): bool
    {
        if (empty($this->fecha)) {
            return true;
        }

        // no se permiten fechas futuras
        if (strtotime($this->fecha) > time()) {
            Tools::log()->warning('future-date-not-allowed');
            return false;
        }

        // la fecha de la transferencia no puede ser anterior al último conteo
        // completado de los almacenes implicados (origen o destino)
        foreach ([$this->codalmacenorigen, $this->codalmacendestino] as $codalmacen) {
            if (empty($codalmacen)) {
                continue;
            }
            $where = [
                Where::eq('codalmacen', $codalmacen),
                Where::eq('completed', true),
            ];
            foreach (DinConteoStock::all($where, ['fechafin' => 'DESC'], 0, 1) as $last) {
                $lastDate = $last->fechafin ?? $last->fechainicio;
                if (!empty($lastDate) && strtotime(Tools::date($this->fecha)) < strtotime(Tools::date($lastDate))) {
                    Tools::log()->warning('date-before-last-counting');
                    return false;
                }
            }
        }

        return true;
    }
}
