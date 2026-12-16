<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2026 Carlos García Gómez <carlos@facturascripts.com>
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

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\DbUpdater;
use FacturaScripts\Dinamic\Model\ConteoStock;
use FacturaScripts\Dinamic\Model\LineaConteoStock;
use FacturaScripts\Plugins\StockAvanzado\Init;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

final class InitTest extends TestCase
{
    use CleanTestDataTrait;
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    private const CONSTRAINT = 'ca_stocks_lineasconteos_variantes';

    public static function setUpBeforeClass(): void
    {
        self::loadCoreModels();
        self::saveLastIds();
    }

    public static function tearDownAfterClass(): void
    {
        self::deleteNewRecords();
    }

    /**
     * Una instalación antigua puede tener líneas de conteo de variantes que ya no existen y la tabla
     * sin su clave foránea. Al actualizar el plugin hay que quitar esas líneas, o la clave no se puede crear.
     */
    public function testUpdateRemovesOrphanCountLines(): void
    {
        $db = new DataBase();
        $db->connect();

        // creamos un almacén, un producto y un conteo con una línea
        $warehouse = $this->getRandomWarehouse();
        $this->assertTrue($warehouse->save());
        $product = $this->getRandomProduct();
        $this->assertTrue($product->save());

        $conteo = new ConteoStock();
        $conteo->codalmacen = $warehouse->codalmacen;
        $this->assertTrue($conteo->save());
        $line = $conteo->addLine($product->referencia, $product->idproducto, 5);
        $this->assertNotEmpty($line->id());

        // creamos un segundo conteo con otra línea, que debe conservarse
        $conteo2 = new ConteoStock();
        $conteo2->codalmacen = $warehouse->codalmacen;
        $this->assertTrue($conteo2->save());
        $line2 = $conteo2->addLine($product->referencia, $product->idproducto, 3);
        $this->assertNotEmpty($line2->id());

        // dejamos la tabla como en una instalación antigua: sin la clave foránea
        // y con una línea cuya referencia no existe en variantes
        $sqlDrop = $db->getEngine()->getSQL()->sqlDropConstraint(
            LineaConteoStock::tableName(),
            ['name' => self::CONSTRAINT, 'type' => 'FOREIGN KEY']
        );
        $this->assertTrue($db->exec($sqlDrop));
        $sqlOrphan = 'UPDATE ' . LineaConteoStock::tableName() . ' SET referencia = ' . $db->var2str('no-existe-12441')
            . ' WHERE idlinea = ' . $db->var2str($line->id());
        $this->assertTrue($db->exec($sqlOrphan));
        $this->assertNotContains(self::CONSTRAINT, $this->constraintNames($db));

        // actualizamos el plugin, obligando a comprobar las tablas de nuevo
        DbUpdater::rebuild();
        (new Init())->update();

        // la línea huérfana ya no existe, la otra sí y la clave foránea se ha creado
        $this->assertFalse($line->reload());
        $this->assertTrue($line2->reload());
        $this->assertContains(self::CONSTRAINT, $this->constraintNames($db));

        // eliminamos
        $this->assertTrue($conteo->delete());
        $this->assertTrue($conteo2->delete());
        $this->assertTrue($product->delete());
        $this->assertTrue($warehouse->delete());
    }

    protected function tearDown(): void
    {
        $this->logErrors();
    }

    private function constraintNames(DataBase $db): array
    {
        return array_column($db->getConstraints(LineaConteoStock::tableName()), 'name');
    }
}
