<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2024-2025 Carlos García Gómez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\StockAvanzado\CronJob;

use FacturaScripts\Core\Template\CronJobClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Lib\InitialStockMovementManager;

/**
 * Este cron, que además sirve de clase, es para crear movimientos iniciales de stock
 * cuando el producto tiene stock, pero no tiene movimientos.
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
final class InitialStockMovement extends CronJobClass
{
    const JOB_NAME = 'initial-stock-movements';
    const JOB_PERIOD = '99 years';

    /**
     * Ejecuta la creación de movimientos iniciales y guarda la salida del cron.
     *
     * @return void
     */
    public static function run(): void
    {
        self::echo("\n\n* JOB: " . self::JOB_NAME . ' ...');

        $messages = [];
        InitialStockMovementManager::initial(null, $messages, true);

        foreach ($messages as $message) {
            self::echo("\n- " . Tools::trans($message));
        }

        self::saveEcho();
    }
}
