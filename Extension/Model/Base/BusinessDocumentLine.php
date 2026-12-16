<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2020-2025 Carlos García Gómez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\StockAvanzado\Extension\Model\Base;

use Closure;
use FacturaScripts\Dinamic\Lib\StockMovementManager;

/**
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class BusinessDocumentLine
{
    /**
     * Encola la reconstrucción del producto al eliminar una línea de albarán o de factura.
     * El core sólo avisa con updateStock() si la línea movía stock, así que sin esto quedaría
     * el movimiento de una factura eliminada cuyo estado no actualiza stock.
     *
     * @return Closure
     */
    protected function onDelete(): Closure
    {
        return function () {
            $models = ['LineaAlbaranCliente', 'LineaAlbaranProveedor', 'LineaFacturaCliente', 'LineaFacturaProveedor'];
            if (empty($this->idproducto) || false === in_array($this->modelClassName(), $models, true)) {
                return;
            }

            StockMovementManager::queueProductRebuild($this->idproducto);
        };
    }

    /**
     * Encola la reconstrucción del producto cuando el documento cambia de almacén.
     *
     * @return Closure
     */
    public static function transfer(): Closure
    {
        return function ($fromCodalmacen, $toCodalmacen, $doc) {
            if (empty($this->idproducto)) {
                return;
            }

            // el documento cambia de almacén: reconstruimos los movimientos del producto en segundo plano
            StockMovementManager::queueProductRebuild($this->idproducto);
        };
    }

    /**
     * Encola la reconstrucción del producto cuando el core actualiza el stock de la línea.
     *
     * @return Closure
     */
    protected function updateStock(): Closure
    {
        return function ($doc) {
            if (empty($this->idproducto)) {
                return;
            }

            // el stock ya lo actualiza el core: reconstruimos los movimientos del producto en segundo plano
            StockMovementManager::queueProductRebuild($this->idproducto);
        };
    }
}
