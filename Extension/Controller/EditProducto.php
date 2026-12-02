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
use FacturaScripts\Core\DataSrc\Almacenes;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Core\WorkQueue;
use FacturaScripts\Dinamic\Lib\AssetManager;
use FacturaScripts\Dinamic\Lib\StockRebuildManager;
use FacturaScripts\Dinamic\Model\ConteoStock;
use FacturaScripts\Dinamic\Model\Producto;
use FacturaScripts\Dinamic\Model\Stock;
use FacturaScripts\Dinamic\Model\WorkEvent;

/**
 * Description of EditProducto
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 * @author Jose Antonio Cuello <yopli2000@gmail.com>
 */
class EditProducto
{
    /**
     * Cambia el stock de un almacén creando y completando un conteo de una línea, dentro de una transacción.
     *
     * @return Closure
     */
    protected function changeStockAction(): Closure
    {
        return function () {
            if (false === $this->permissions->allowUpdate) {
                Tools::log()->warning('not-allowed-modify');
                return;
            } elseif (false === $this->validateFormToken()) {
                return;
            }

            $stock = new Stock();
            $data = $this->request->request->all();
            if (empty($data['code']) || false === $stock->load($data['code'])) {
                Tools::log()->warning('record-not-found');
                return true;
            }

            // iniciamos una transacción
            $this->db()->beginTransaction();

            // creamos un nuevo conteo
            $conteo = new ConteoStock();
            $conteo->codalmacen = $stock->codalmacen;
            $conteo->observaciones = $data['mov-description'];
            if (false === $conteo->save()) {
                $this->db()->rollback();
                Tools::log()->warning('record-save-error');
                return true;
            }

            // añadimos una línea con la nueva cantidad
            $line = $conteo->addLine($stock->referencia, $stock->idproducto, (float)$data['mov-quantity']);
            if (empty($line->id())) {
                $this->db()->rollback();
                Tools::log()->warning('record-save-error');
                return true;
            }

            // ejecutamos el conteo
            if (false === $conteo->updateStock()) {
                $this->db()->rollback();
                Tools::log()->warning('record-save-error');
                return true;
            }

            $this->db()->commit();
            Tools::log()->notice('record-updated-correctly');
            return true;
        };
    }

    /**
     * Carga el JS de los botones, bloquea la edición manual de la cantidad y añade la pestaña de movimientos.
     *
     * @return Closure
     */
    protected function createViews(): Closure
    {
        return function () {
            $route = Tools::config('route');
            AssetManager::addJs($route . '/Plugins/StockAvanzado/Assets/JS/EditProductoButtons.js');

            // marcamos la columna de cantidad en el stock como no editable
            $this->tab('EditStock')->disableColumn('quantity', false, 'true');

            // añadimos las nuevas pestañas
            $this->createViewsMovements();
        };
    }

    /**
     * Pestaña de movimientos del producto con filtros; los botones de reconstruir solo salen con debug activo.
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
                ->disableColumn('product')
                ->setSettings('btnDelete', false)
                ->setSettings('btnNew', false)
                ->setSettings('checkBoxes', false)
                ->setSettings('group', 'warehouse');

            // filtros: referencia, cantidad, periodo, almacén
            $references = $this->codeModel->all('variantes', 'referencia', 'referencia', false, [Where::eq('idproducto', $this->request->get('code'))]);
            $this->listView($viewName)
                ->addFilterSelect('referencia', 'reference', 'referencia', $references)
                ->addFilterNumber('cantidadgt', 'quantity', 'cantidad', '>=')
                ->addFilterNumber('cantidadlt', 'quantity', 'cantidad', '<=')
                ->addFilterPeriod('fecha', 'date', 'fecha');

            // desactivamos la columna de almacén si solo hay uno
            if (count(Almacenes::codeModel(false)) <= 1) {
                $this->listView($viewName)->disableColumn('warehouse');
            } else {
                $this->listView($viewName)->addFilterSelect('codalmacen', 'warehouse', 'codalmacen', Almacenes::codeModel());
            }

            // desactivamos los botones de nuevo, eliminar y checkbox
            if (Tools::config('debug')) {
                $this->addButton($viewName, [
                    'action' => 'rebuild-movements',
                    'color' => 'info',
                    'confirm' => true,
                    'icon' => 'fa-solid fa-repeat',
                    'label' => 'rebuild-movements'
                ]);

                $this->addButton($viewName, [
                    'action' => 'rebuild-stock',
                    'color' => 'warning',
                    'confirm' => true,
                    'icon' => 'fa-solid fa-dolly',
                    'label' => 'rebuild-stock'
                ]);
            }
        };
    }

    /**
     * Atiende las acciones del plugin: change-stock, rebuild-movements, rebuild-stock y wait-queue-end.
     *
     * @return Closure
     */
    protected function execPreviousAction(): Closure
    {
        return function ($action) {
            switch ($action) {
                case 'change-stock':
                    $this->changeStockAction();
                    break;

                case 'rebuild-movements':
                    $this->rebuildMovementsAction();
                    break;

                case 'rebuild-stock':
                    $this->rebuildStockAction();
                    break;

                case 'wait-queue-end':
                    $this->waitQueueEnd();
                    break;
            }
        };
    }

    /**
     * Carga los movimientos del producto y oculta la pestaña si no tiene ninguno.
     *
     * @return Closure
     */
    protected function loadData(): Closure
    {
        return function ($viewName, $view) {
            $id = $this->getViewModelValue('EditProducto', 'idproducto');

            if ($viewName == 'ListMovimientoStock') {
                $where = [Where::eq('idproducto', $id)];
                $view->loadData('', $where);
                $view->setSettings('active', $view->model->count($where) > 0);
            }
        };
    }

    /**
     * Encola la reconstrucción de movimientos del producto (solo admin con debug) y espera a que termine.
     *
     * @return Closure
     */
    protected function rebuildMovementsAction(): Closure
    {
        return function () {
            if (false === $this->user->admin) {
                Tools::log()->warning('not-allowed-modify');
                return;
            } elseif (false === $this->validateFormToken()) {
                return;
            }  elseif (false === Tools::config('debug')) {
                return;
            }

            $product = new Producto();
            if (false === $product->load($this->request->get('code'))) {
                return;
            }

            // si hay reconstrucción de movimientos en curso, no reconstruimos los movimientos
            $where = [
                Where::eq('done', false),
                Where::in('name', ['Model.Producto.rebuildStockMovements', 'Model.Producto.updateStockMovements']),
                Where::eq('value', $product->id())
            ];

            if (WorkEvent::count($where) > 0) {
                Tools::log()->warning('wait-stock-movements-rebuild');
                return;
            }

            WorkQueue::send('Model.Producto.rebuildStockMovements', $product->id());

            Tools::log()->info('reloading');

            $this->redirect($product->url() . '&action=wait-queue-end', 3);
        };
    }

    /**
     * Recalcula el stock del producto a partir de sus movimientos (solo admin con debug), si no hay una reconstrucción pendiente.
     *
     * @return Closure
     */
    protected function rebuildStockAction(): Closure
    {
        return function () {
            if (false === $this->user->admin) {
                Tools::log()->warning('not-allowed-modify');
                return;
            } elseif (false === $this->validateFormToken()) {
                return;
            }  elseif (false === Tools::config('debug')) {
                return;
            }

            $product = $this->getModel();
            if (false === $product->load($this->request->get('code'))) {
                return;
            }

            // si hay reconstrucción de movimientos en curso, no reconstruimos el stock
            $where = [
                Where::eq('done', false),
                Where::in('name', ['Model.Producto.rebuildStockMovements', 'Model.Producto.updateStockMovements']),
                Where::eq('value', $product->id())
            ];

            if (WorkEvent::count($where) > 0) {
                Tools::log()->warning('wait-stock-movements-rebuild');
                return;
            }

            StockRebuildManager::rebuild($product->idproducto);

            Tools::log()->notice('rebuilt-stock');
        };
    }

    /**
     * Recarga la ficha hasta que no queden eventos pendientes en la cola.
     *
     * @return Closure
     */
    protected function waitQueueEnd(): Closure
    {
        return function () {
            // comprobamos si hay trabajos pendientes
            $where = [Where::eq('done', false)];
            if (WorkEvent::count($where) === 0) {
                Tools::log()->notice('rebuilt-movements');
                return;
            }

            $product = $this->getModel();
            if (false === $product->load($this->request->get('code'))) {
                return;
            }

            Tools::log()->info('reloading');

            $this->redirect($product->url() . '&action=wait-queue-end', 3);
        };
    }
}
