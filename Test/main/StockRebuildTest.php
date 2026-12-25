<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2025-2026 Carlos García Gómez <carlos@facturascripts.com>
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

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\StockRebuildManager;
use FacturaScripts\Dinamic\Model\ConteoStock;
use FacturaScripts\Dinamic\Model\PedidoCliente;
use FacturaScripts\Dinamic\Model\PedidoProveedor;
use FacturaScripts\Dinamic\Model\Producto;
use FacturaScripts\Dinamic\Model\Stock;
use FacturaScripts\Dinamic\Model\Variante;
use FacturaScripts\Plugins\StockAvanzado\Contract\StockRebuildModInterface;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class StockRebuildTest extends TestCase
{
    use CleanTestDataTrait;
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    public static function setUpBeforeClass(): void
    {
        self::loadCoreModels();
        self::setDefaultSettings();
        self::installAccountingPlan();
        self::removeTaxRegularization();
        self::saveLastIds();
    }

    public static function tearDownAfterClass(): void
    {
        self::deleteNewRecords();
    }

    public function testCreate(): void
    {
        // creamos un almacén
        $warehouse = $this->getRandomWarehouse();
        $this->assertTrue($warehouse->save());

        // creamos un producto
        $product = $this->getRandomProduct();
        $this->assertTrue($product->save());

        // creamos un conteo de stock
        $conteo = new ConteoStock();
        $conteo->codalmacen = $warehouse->codalmacen;
        $conteo->observaciones = 'Test';
        $this->assertTrue($conteo->save());

        // añadimos el producto al conteo de stock
        $linea = $conteo->addLine($product->referencia, $product->idproducto, 50);
        $this->assertTrue($linea->exists());

        // ejecutamos el conteo
        $this->assertTrue($conteo->updateStock());

        // obtenemos el stock del producto
        $stock = new Stock();
        $where = [
            Where::eq('codalmacen', $warehouse->codalmacen),
            Where::eq('referencia', $product->referencia)
        ];
        $this->assertTrue($stock->loadWhere($where));

        // comprobamos que el stock es correcto
        $this->assertEquals(50, $stock->cantidad);

        // cambiamos la cantidad del stock
        $stock->cantidad = 100;
        $this->assertTrue($stock->save());

        // ejecutamos la reconstrucción del stock con base en sus movimientos
        $messages = [];
        StockRebuildManager::rebuild($product->idproducto, $messages);
        $this->assertEmpty($messages);

        // recargamos el stock
        $stock->reload();

        // comprobamos que el stock es correcto
        $this->assertEquals(50, $stock->cantidad);

        // eliminamos
        $this->assertTrue($conteo->delete());
        $this->assertTrue($product->delete());
        $this->assertTrue($warehouse->delete());
    }

    public function testRebuildSkipsOrphanReference(): void
    {
        // creamos un almacén
        $warehouse = $this->getRandomWarehouse();
        $this->assertTrue($warehouse->save());

        // creamos un producto
        $product = $this->getRandomProduct();
        $this->assertTrue($product->save());

        // creamos un proveedor
        $proveedor = $this->getRandomSupplier();
        $this->assertTrue($proveedor->save());

        // creamos un pedido en ese almacén con una línea pendiente de recibir
        $pedido = new PedidoProveedor();
        $this->assertTrue($pedido->setSubject($proveedor));
        $this->assertTrue($pedido->setWarehouse($warehouse->codalmacen));
        $this->assertTrue($pedido->save());

        // añadimos una línea al pedido
        $linea = $pedido->getNewProductLine($product->referencia);
        $linea->cantidad = 10;
        $linea->pvpunitario = 10;
        $this->assertTrue($linea->save());

        // renombramos la referencia de la variante;
        // la línea del pedido conserva la referencia antigua, que queda huérfana
        $oldRef = $product->referencia;
        $variante = new Variante();
        $this->assertTrue($variante->loadWhereEq('referencia', $oldRef));
        $variante->referencia = $oldRef . '-R';
        $this->assertTrue($variante->save());
        $this->assertEquals($oldRef, $pedido->getLines()[0]->referencia);

        // reconstruimos el stock; la referencia huérfana se debe omitir sin errores
        $messages = [];
        StockRebuildManager::rebuild($product->idproducto, $messages);
        $this->assertEmpty($messages);

        // comprobamos que no se ha creado stock para la referencia huérfana
        $stock = new Stock();
        $where = [
            Where::eq('codalmacen', $warehouse->codalmacen),
            Where::eq('referencia', $oldRef)
        ];
        $this->assertFalse($stock->loadWhere($where));

        // eliminamos
        $this->assertTrue($pedido->delete());
        $this->assertTrue($proveedor->delete());
        $this->assertTrue($proveedor->getDefaultAddress()->delete());
        $this->assertTrue($product->delete());
        $this->assertTrue($warehouse->delete());
    }

    public function testModAddsReservedAndPendingStock(): void
    {
        $warehouse = $this->getRandomWarehouse();
        $this->assertTrue($warehouse->save());

        $product = $this->getRandomProduct();
        $this->assertTrue($product->save());
        $this->setStock($warehouse->codalmacen, $product, 50);

        // reservamos 10 con un pedido de cliente
        $customer = $this->getRandomCustomer();
        $this->assertTrue($customer->save());
        $order = new PedidoCliente();
        $this->assertTrue($order->setSubject($customer));
        $this->assertTrue($order->setWarehouse($warehouse->codalmacen));
        $this->assertTrue($order->save());
        $line = $order->getNewProductLine($product->referencia);
        $line->cantidad = 10;
        $this->assertTrue($line->save());

        // y otras 8 están pendientes de recibir en un pedido de proveedor
        $supplier = $this->getRandomSupplier();
        $this->assertTrue($supplier->save());
        $purchase = new PedidoProveedor();
        $this->assertTrue($purchase->setSubject($supplier));
        $this->assertTrue($purchase->setWarehouse($warehouse->codalmacen));
        $this->assertTrue($purchase->save());
        $purchaseLine = $purchase->getNewProductLine($product->referencia);
        $purchaseLine->cantidad = 8;
        $this->assertTrue($purchaseLine->save());

        // dos mods reservan 3 y 4 más, y tienen 5 y 1 más pendientes de recibir
        $mod1 = $this->addStockMod($warehouse->codalmacen, [$product->referencia => 3]);
        $mod1->pterecibir = [$product->referencia => 5];
        $mod2 = $this->addStockMod($warehouse->codalmacen, [$product->referencia => 4]);
        $mod2->pterecibir = [$product->referencia => 1];

        // al recalcular dos veces, las cantidades de los mods no se acumulan
        for ($i = 0; $i < 2; $i++) {
            $messages = [];
            StockRebuildManager::rebuild($product->idproducto, $messages);
            $this->assertEmpty($messages);

            $stock = $this->getStock($warehouse->codalmacen, $product->referencia);
            $this->assertEquals(50, $stock->cantidad);
            $this->assertEquals(14, $stock->pterecibir);
            $this->assertEquals(17, $stock->reservada);
            $this->assertEquals(33, $stock->disponible);
        }
        $this->assertSame($product->idproducto, $mod1->lastIdproducto);

        // cuando los mods no aportan nada, solo quedan las cantidades de los pedidos
        $mod1->pterecibir = $mod1->reservada = [];
        $mod2->pterecibir = $mod2->reservada = [];
        StockRebuildManager::rebuild($product->idproducto);
        $stock = $this->getStock($warehouse->codalmacen, $product->referencia);
        $this->assertEquals(8, $stock->pterecibir);
        $this->assertEquals(10, $stock->reservada);
        $this->assertEquals(40, $stock->disponible);

        // eliminamos
        $this->assertTrue($purchase->delete());
        $this->assertTrue($supplier->getDefaultAddress()->delete());
        $this->assertTrue($supplier->delete());
        $this->assertTrue($order->delete());
        $this->assertTrue($customer->getDefaultAddress()->delete());
        $this->assertTrue($customer->delete());
        $this->assertTrue($product->delete());
        $this->assertTrue($warehouse->delete());
    }

    public function testModIgnoresInvalidReferences(): void
    {
        $warehouse = $this->getRandomWarehouse();
        $this->assertTrue($warehouse->save());

        // un producto con referencia numérica, que PHP convierte en entero al usarla como clave
        $product = $this->getRandomProduct();
        $product->referencia = (string)mt_rand(100000000, 999999999);
        $this->assertTrue($product->save());

        // otro producto con stock, que no se recalcula
        $other = $this->getRandomProduct();
        $this->assertTrue($other->save());
        $this->setStock($warehouse->codalmacen, $other, 20);

        // y otro que no controla stock
        $noStock = $this->getRandomProduct();
        $noStock->nostock = true;
        $this->assertTrue($noStock->save());

        $mod = $this->addStockMod($warehouse->codalmacen, [
            $product->referencia => 5,
            $other->referencia => 6,
            $noStock->referencia => 7,
            'no-existe-' . mt_rand() => 8,
        ]);
        $mod->pterecibir = $mod->reservada;

        // al recalcular el primero, el stock del segundo no cambia
        $messages = [];
        StockRebuildManager::rebuild($product->idproducto, $messages);
        $this->assertEmpty($messages);

        // sin stock previo, se crea el registro con la reserva
        $stock = $this->getStock($warehouse->codalmacen, $product->referencia);
        $this->assertEquals(0, $stock->cantidad);
        $this->assertEquals(5, $stock->pterecibir);
        $this->assertEquals(5, $stock->reservada);
        $this->assertEquals(0, $stock->disponible);

        $stock = $this->getStock($warehouse->codalmacen, $other->referencia);
        $this->assertEquals(20, $stock->cantidad);
        $this->assertEquals(0, $stock->pterecibir);
        $this->assertEquals(0, $stock->reservada);

        // el que no controla stock tampoco reserva al recalcularlo
        StockRebuildManager::rebuild($noStock->idproducto);
        $this->assertFalse($this->getStock($warehouse->codalmacen, $noStock->referencia)->exists());

        // eliminamos
        $mod->pterecibir = $mod->reservada = [];
        $this->assertTrue($noStock->delete());
        $this->assertTrue($other->delete());
        $this->assertTrue($product->delete());
        $this->assertTrue($warehouse->delete());
    }

    public function testModExceptionKeepsStock(): void
    {
        $warehouse = $this->getRandomWarehouse();
        $this->assertTrue($warehouse->save());

        $product = $this->getRandomProduct();
        $this->assertTrue($product->save());
        $this->setStock($warehouse->codalmacen, $product, 50);

        $mod = $this->addStockMod($warehouse->codalmacen, []);
        $mod->fail = true;

        $error = '';
        try {
            StockRebuildManager::rebuild($product->idproducto);
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
        $mod->fail = false;
        $this->assertEquals('test-mod-error', $error);

        // el stock se conserva y se puede volver a recalcular
        $this->assertEquals(50, $this->getStock($warehouse->codalmacen, $product->referencia)->cantidad);
        StockRebuildManager::rebuild($product->idproducto);
        $this->assertEquals(50, $this->getStock($warehouse->codalmacen, $product->referencia)->cantidad);

        // eliminamos
        $this->assertTrue($product->delete());
        $this->assertTrue($warehouse->delete());
    }

    /**
     * Registra un mod que solo aporta cantidades en el almacén indicado, para no afectar a otros tests.
     */
    private function addStockMod(string $codalmacen, array $reservada): StockRebuildModInterface
    {
        $mod = new class($codalmacen, $reservada) implements StockRebuildModInterface {
            /** @var bool */
            public $fail = false;

            /** @var int|null */
            public $lastIdproducto;

            /** @var array */
            public $pterecibir = [];

            /** @var array */
            public $reservada;

            /** @var string */
            private $codalmacen;

            public function __construct(string $codalmacen, array $reservada)
            {
                $this->codalmacen = $codalmacen;
                $this->reservada = $reservada;
            }

            public function getPterecibir(string $codalmacen, ?int $idproducto = null): array
            {
                return $codalmacen === $this->codalmacen ? $this->pterecibir : [];
            }

            public function getReservada(string $codalmacen, ?int $idproducto = null): array
            {
                if ($this->fail) {
                    throw new RuntimeException('test-mod-error');
                }

                $this->lastIdproducto = $idproducto;
                return $codalmacen === $this->codalmacen ? $this->reservada : [];
            }
        };
        StockRebuildManager::addMod($mod);

        return $mod;
    }

    private function getStock(string $codalmacen, string $referencia): Stock
    {
        $stock = new Stock();
        $stock->loadWhere([
            Where::eq('codalmacen', $codalmacen),
            Where::eq('referencia', $referencia)
        ]);
        return $stock;
    }

    private function setStock(string $codalmacen, Producto $product, float $quantity): void
    {
        $conteo = new ConteoStock();
        $conteo->codalmacen = $codalmacen;
        $conteo->observaciones = 'Test';
        $this->assertTrue($conteo->save());
        $this->assertTrue($conteo->addLine($product->referencia, $product->idproducto, $quantity)->exists());
        $this->assertTrue($conteo->updateStock());
    }

    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
