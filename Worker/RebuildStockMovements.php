<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2025 Carlos García Gómez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\StockAvanzado\Worker;

use FacturaScripts\Core\Model\WorkEvent;
use FacturaScripts\Core\Template\WorkerClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Lib\StockMovementManager;
use FacturaScripts\Dinamic\Lib\StockRebuildManager;

/** Worker que reconstruye los movimientos de stock de un producto y, si se pide, recalcula también su stock. */
class RebuildStockMovements extends WorkerClass
{
    /**
     * Reconstruye los movimientos del producto y, si el evento lo pide o el ajuste stock_rebuild está activo, su stock.
     *
     * @param WorkEvent $event evento; su valor es el idproducto.
     * @return bool
     */
    public function run(WorkEvent $event): bool
    {
        // el rebuild ya recalcula los saldos de los movimientos
        $messages = [];
        StockMovementManager::rebuild((int)$event->value, $messages, true);

        // el evento puede forzar el recálculo del stock, por ejemplo al eliminar un conteo
        if ($event->param('stock', false) || (bool)Tools::settings('default', 'stock_rebuild', false)) {
            StockRebuildManager::rebuild((int)$event->value);
        }

        return $this->done();
    }
}
