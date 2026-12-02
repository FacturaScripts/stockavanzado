<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2022-2026 Carlos García Gómez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\StockAvanzado\Extension\Controller;

use Closure;
use FacturaScripts\Core\DataSrc\Almacenes;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;

/**
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class ReportProducto
{
    /**
     * Añade al informe de productos la pestaña de movimientos.
     *
     * @return Closure
     */
    protected function createViews(): Closure
    {
        return function () {
            $this->createViewsMovements();
        };
    }

    /**
     * Pestaña con la suma de movimientos por producto y filtros de periodo, tipo, cantidad y conteos.
     *
     * @return Closure
     */
    protected function createViewsMovements(): Closure
    {
        return function ($viewName = 'ListMovimientoProducto') {
            $this->addView($viewName, 'Join\MovimientoProducto', 'movements', 'fa-solid fa-truck-loading')
                ->addOrderBy(['cantidad'], 'quantity')
                ->addSearchFields(['sm.referencia', 'p.descripcion'])
                ->setSettings('btnDelete', false)
                ->setSettings('btnNew', false)
                ->setSettings('checkBoxes', false)
                ->addFilterPeriod('fecha', 'date', 'sm.fecha')
                ->addFilterSelectWhere('type', [
                    ['label' => Tools::trans('all'), 'where' => []],
                    ['label' => '------', 'where' => []],
                    ['label' => Tools::trans('purchases'), 'where' => [Where::gt('sm.cantidad', 0)]],
                    ['label' => Tools::trans('sales'), 'where' => [Where::lt('sm.cantidad', 0)]],
                ])
                ->addFilterNumber('cantidadgt', 'quantity', 'cantidad', '>=')
                ->addFilterNumber('cantidadlt', 'quantity', 'cantidad', '<=')
                ->addFilterCheckbox('ex-conteo', 'without-stock-count', 'sm.docmodel', '!=', 'ConteoStock');

            $warehouses = Almacenes::codeModel();
            if (count($warehouses) > 2) {
                $this->addFilterSelect($viewName, 'codalmacen', 'warehouse', 'sm.codalmacen', $warehouses);
            }
        };
    }
}
