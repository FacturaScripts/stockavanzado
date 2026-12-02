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

namespace FacturaScripts\Plugins\StockAvanzado;

use FacturaScripts\Core\Template\CronClass;
use FacturaScripts\Plugins\StockAvanzado\CronJob\FixedIdProduct;
use FacturaScripts\Plugins\StockAvanzado\CronJob\InitialStockMovement;
use FacturaScripts\Plugins\StockAvanzado\CronJob\StockMinMax;
use FacturaScripts\Plugins\StockAvanzado\CronJob\StockMovement;
use FacturaScripts\Plugins\StockAvanzado\CronJob\StockValue;

/** Registra las tareas periódicas del plugin: corrección de ids de producto, movimiento inicial, reconstrucción de movimientos, stock valorado y avisos de stock mínimo y máximo. */
final class Cron extends CronClass
{
    /**
     * Programa cada tarea sin solapamientos.
     *
     * @return void
     */
    public function run(): void
    {
        // con este proceso rectificamos los IDs de productos que no estén bien enlazados con el ID producto de la variante
        $this->job(FixedIdProduct::JOB_NAME)
            ->every(FixedIdProduct::JOB_PERIOD)
            ->withoutOverlapping()
            ->run(function () {
                FixedIdProduct::run();
            });

        // con este proceso añadimos un conteo inicial a los productos que no tengan movimientos
        $this->job(InitialStockMovement::JOB_NAME)
            ->every(InitialStockMovement::JOB_PERIOD)
            ->withoutOverlapping()
            ->run(function () {
                InitialStockMovement::run();
            });

        // añadimos este proceso al cron para no tener que hacerlo durante la instalación del plugin
        $this->job(StockMovement::JOB_NAME)
            ->every(StockMovement::JOB_PERIOD)
            ->withoutOverlapping()
            ->run(function () {
                StockMovement::run();
            });

        // con este proceso recalculamos el valor del stock de cada almacén
        $this->job(StockValue::JOB_NAME)
            ->everyDayAt(0)
            ->withoutOverlapping()
            ->run(function () {
                StockValue::run();
            });

        // con este proceso notificamos de stock bajo/alto
        $this->job(StockMinMax::JOB_NAME)
            ->everyDayAt(1)
            ->withoutOverlapping()
            ->run(function () {
                StockMinMax::run();
            });
    }
}
