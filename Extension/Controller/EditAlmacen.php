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

namespace FacturaScripts\Plugins\StockAvanzado\Extension\Controller;

use Closure;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;

/**
 * Description of EditAlmacen
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class EditAlmacen
{
    /**
     * Añade al almacén las pestañas de movimientos, conteos e histórico de stock valorado.
     *
     * @return Closure
     */
    protected function createViews(): Closure
    {
        return function () {
            $this->createViewsMovements();
            $this->createViewsCounts();
            $this->createViewsHistorico();
        };
    }

    /**
     * Pestaña de conteos del almacén, con filtros de periodo, estado y usuario.
     *
     * @return Closure
     */
    protected function createViewsCounts(): Closure
    {
        return function ($viewName = 'ListConteoStock') {
            $this->addListView($viewName, 'ConteoStock', 'stock-counts', 'fa-solid fa-scroll')
                ->addOrderBy(['fechainicio'], 'date', 2)
                ->addSearchFields(['observaciones'])
                ->disableColumn('warehouse')
                ->setSettings('btnDelete', false)
                ->setSettings('checkBoxes', false)
                ->addFilterPeriod('fechainicio', 'date', 'fechainicio')
                ->addFilterSelectWhere(
                    'completed', 
                    [['label' => Tools::trans('all'), 'where' => []],
                    ['label' => Tools::trans('not-completed'), 'where' => [Where::eq('completed', false)]],
                    ['label' => Tools::trans('completed'), 'where' => [Where::eq('completed', true)]]]
                )
                ->addFilterAutocomplete('nick', 'user', 'nick', 'users', 'nick', 'nick');
        };
    }
    /**
     * Añade la pestaña de histórico de stock valorado del almacén.
     *
     * Las filas no son pulsables porque el histórico no tiene ficha propia
     * (no existe EditStockValoradoHistorico) y todos sus datos ya se ven en el listado.
     *
     * @return Closure
     */
    protected function createViewsHistorico(): Closure
    {
        return function ($viewName = 'ListStockValoradoHistorico') {
            $this->addListView($viewName, 'StockValoradoHistorico', 'stock-valorado-historico', 'fa-solid fa-chart-line')
                ->addOrderBy(['fecha'], 'date', 2)
                ->addFilterPeriod('fecha', 'date', 'fecha')
                ->disableColumn('warehouse')
                ->setSettings('btnNew', false)
                ->setSettings('btnDelete', false)
                ->setSettings('checkBoxes', false)
                ->setSettings('clickable', false);
        };
    }


    /**
     * Pestaña de movimientos del almacén, con filtros de periodo y cantidad.
     *
     * @return Closure
     */
    protected function createViewsMovements(): Closure
    {
        return function ($viewName = 'ListMovimientoStock') {
            $this->addListView($viewName, 'MovimientoStock', 'movements', 'fa-solid fa-truck-loading')
                ->addOrderBy(['fecha', 'hora', 'id'], 'date', 2)
                ->addOrderBy(['cantidad'], 'quantity')
                ->addSearchFields(['documento', 'referencia'])
                ->disableColumn('warehouse')
                ->setSettings('btnDelete', false)
                ->setSettings('btnNew', false)
                ->setSettings('checkBoxes', false);

            // filters
            $this->listView($viewName)
                ->addFilterPeriod('fecha', 'date', 'fecha')
                ->addFilterNumber('cantidadgt', 'quantity', 'cantidad', '>=')
                ->addFilterNumber('cantidadlt', 'quantity', 'cantidad', '<=');
        };
    }

    /**
     * Filtra las pestañas añadidas por el almacén que se está editando.
     *
     * @return Closure
     */
    protected function loadData(): Closure
    {
        return function ($viewName, $view) {
            switch ($viewName) {
                case 'ListConteoStock':
                case 'ListMovimientoStock':
                case 'ListStockValoradoHistorico':
                    $codalmacen = $this->getViewModelValue('EditAlmacen', 'codalmacen');
                    $where = [Where::eq('codalmacen', $codalmacen)];
                    $view->loadData('', $where);
                    break;
            }
        };
    }
}
