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

namespace FacturaScripts\Plugins\StockAvanzado\Controller;

use FacturaScripts\Core\Lib\ExtendedController\EditController;
use FacturaScripts\Core\Plugins;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\ConteoStock;
use FacturaScripts\Dinamic\Model\Familia;
use FacturaScripts\Dinamic\Model\LineaConteoStock;
use FacturaScripts\Dinamic\Model\LineaConteoStockTraza;
use FacturaScripts\Dinamic\Model\Variante;

/**
 * @author Carlos García Gómez          <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez     <contacto@danielfg.es>
 */
class EditConteoStock extends EditController
{
    /** número máximo de líneas por cada petición ajax de renderLines */
    const RENDER_LINES_LIMIT = 1000;

    /**
     * Devuelve las familias de producto para el filtro de la ficha, con la opción vacía al principio.
     *
     * @return array
     */
    public function getFamilySelect(): array
    {
        $families = [];
        foreach (Familia::all() as $family) {
            $families[] = [
                'value' => $family->id(),
                'description' => $family->descripcion
            ];
        }
        return $families;
    }

    /**
     * Nombre del modelo que edita el controlador.
     *
     * @return string
     */
    public function getModelClassName(): string
    {
        return 'ConteoStock';
    }

    /**
     * Datos de la página: menú de almacenes, no aparece en el menú y se carga desde los listados.
     *
     * @return array
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'warehouse';
        $data['title'] = 'stock-count';
        $data['icon'] = 'fa-solid fa-scroll';
        return $data;
    }

    /**
     * Acción ajax: añade una línea al conteo (por referencia o código de barras) y devuelve el resultado en JSON.
     *
     * @return array
     */
    protected function addLineAction(): array
    {
        // permisos
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-update');
            return ['addLine' => false];
        }

        // obtenemos datos del formulario
        $code = $this->request->get('code');
        $barcode = $this->request->request->get('codbarras');
        $ref = $this->request->request->get('referencia');
        if (empty($code) || (empty($barcode) && empty($ref))) {
            return ['addLine' => false];
        }

        // buscamos la variante
        $variante = new Variante();
        $where = empty($barcode) ?
            [Where::eq('referencia', $ref)] :
            [Where::eq('codbarras', $barcode)];
        if (false === $variante->loadWhere($where)) {
            Tools::log()->warning('no-data');
            return ['addLine' => false];
        }

        // comprobamos si el producto controla stock
        $product = $variante->getProducto();
        if ($product->nostock) {
            Tools::log()->warning('no-stock-this-product', ['%referencia%' => $variante->referencia]);
            return ['addLine' => false];
        }

        // cargamos el conteo
        $conteo = new ConteoStock();
        if (false === $conteo->load($code)) {
            return ['addLine' => false];
        }

        // añadimos la línea
        $newLine = $conteo->addLine($variante->referencia, $variante->idproducto, 1);
        if (empty($newLine->id())) {
            Tools::log()->error('record-save-error');
            return ['addLine' => false];
        }

        Tools::log()->notice('record-updated-correctly');
        return ['addLine' => true];
    }

    /**
     * Acción ajax: busca productos para el autocompletado del formulario de líneas.
     *
     * @return array
     */
    protected function autocompleteProductAction(): array
    {
        $list = [];
        $variante = new Variante();
        $query = (string)$this->request->get('term');
        foreach ($variante->codeModelSearch($query, 'referencia') as $value) {
            $list[] = [
                'key' => Tools::fixHtml($value->code),
                'value' => Tools::fixHtml($value->description)
            ];
        }

        if (empty($list)) {
            $list[] = ['key' => null, 'value' => Tools::trans('no-data')];
        }

        return [
            'autocompleteProduct' => true,
            'list' => $list,
        ];
    }

    /**
     * Crea las vistas del controlador: la ficha del conteo y la tabla de líneas.
     *
     * @return void
     */
    protected function createViews()
    {
        parent::createViews();
        $this->setTabsPosition('bottom');
        $this->createViewsLines();
    }

    /**
     * Añade la vista HTML con las líneas del conteo.
     *
     * @param string $viewName nombre de la vista de líneas.
     * @return void
     */
    protected function createViewsLines(string $viewName = 'EditConteoStockLines'): void
    {
        $this->addHtmlView($viewName, $viewName, 'LineaConteoStock', 'lines', 'fa-solid fa-list');
    }

    /**
     * Acción ajax: elimina una línea del conteo abierto.
     *
     * @return array
     */
    protected function deleteLineAction(): array
    {
        if (false === $this->permissions->allowDelete) {
            Tools::log()->warning('not-allowed-delete');
            return ['deleteLine' => false];
        }

        // cargamos el conteo
        $conteo = new ConteoStock();
        if (false === $conteo->load($this->request->get('code'))) {
            Tools::log()->warning('record-not-found');
            return ['deleteLine' => false];
        }

        $lineaConteo = new LineaConteoStock();
        $idLinea = $this->request->get('idlinea');
        if (false === $lineaConteo->load($idLinea)) {
            Tools::log()->warning('record-not-found');
            return ['deleteLine' => false];
        }

        if ($lineaConteo->idconteo !== $conteo->idconteo) {
            Tools::log()->warning('line-not-belong-to-count');
            return ['deleteLine' => false];
        }

        if ($lineaConteo->delete()) {
            Tools::log()->notice('record-deleted-correctly');
            return ['deleteLine' => true];
        }

        Tools::log()->error('record-deleted-error');
        return ['deleteLine' => false];
    }

    /**
     * Exporta o imprime el conteo junto con sus líneas.
     *
     * @return void
     */
    protected function exportAction()
    {
        if (false === $this->views[$this->active]->settings['btnPrint'] ||
            false === $this->permissions->allowExport) {
            Tools::log()->warning('no-print-permission');
            return;
        }

        $this->setTemplate(false);
        $this->exportManager->newDoc(
            $this->request->get('option', ''),
            $this->title,
            (int)$this->request->request->get('idformat', ''),
            $this->request->request->get('langcode', '')
        );

        foreach ($this->views as $selectedView) {
            if (false === $selectedView->settings['active']) {
                continue;
            }

            if ($selectedView->getViewName() === 'EditConteoStockLines') {
                $lines = [];
                $idconteo = $this->views[$this->active]->model->id();
                foreach (LineaConteoStock::allWhereEq('idconteo', $idconteo) as $line) {
                    $lines[] = [
                        Tools::trans('reference') => $line->referencia,
                        Tools::trans('quantity') => $line->cantidad,
                        Tools::trans('date') => $line->fecha,
                    ];
                }

                if (empty($lines)) {
                    continue;
                }

                $this->exportManager->addTablePage(array_keys($lines[0]), $lines, [], Tools::trans('lines'));

                if (Plugins::isEnabled('Trazabilidad')) {
                    $lotes = [];
                    foreach (LineaConteoStockTraza::allWhereEq('idconteo', $idconteo) as $lineTraza) {
                        $lote = $lineTraza->getLote();
                        $line = $lineTraza->getCountingLine();
                        $lotes[] = [
                            Tools::trans('reference') => $line->referencia,
                            Tools::trans('batch-serial-number') => $lote->numserie,
                            Tools::trans('quantity') => $lineTraza->quantity,
                            Tools::trans('date') => $lineTraza->last_update,
                        ];
                    }

                    if (empty($lotes)) {
                        continue;
                    }

                    $this->exportManager->addTablePage(array_keys($lotes[0]), $lotes, [], Tools::trans('traceability'));
                }

                continue;
            }

            $codes = $this->request->request->getArray('codes');
            if (false === $selectedView->export($this->exportManager, $codes)) {
                break;
            }
        }

        $this->exportManager->show($this->response);
    }

    /**
     * @param string $action
     *
     * @return bool
     */
    protected function execPreviousAction($action)
    {
        if ((bool)$this->request->get('ajax', false)) {
            $this->setTemplate(false);

            switch ($action) {
                case 'addLine':
                    $data = $this->addLineAction();
                    break;

                case 'autocomplete-product':
                    $data = $this->autocompleteProductAction();
                    break;

                case 'deleteLine':
                    $data = $this->deleteLineAction();
                    break;

                case 'preloadProduct':
                    $data = $this->preloadProductAction();
                    break;

                case 'renderLines':
                    $data = $this->getRenderLines();
                    break;

                case 'updateLine':
                    $data = $this->updateLineAction();
                    break;
            }

            $content = array_merge(
                ['messages' => $this->getMessages()],
                $data ?? []
            );
            $this->response->setContent(json_encode($content));
            return false;
        }

        return match ($action) {
            'update-stock' => $this->updateStockAction(),
            default => parent::execPreviousAction($action),
        };
    }

    /**
     * Lee los mensajes del log para devolverlos en las respuestas ajax.
     *
     * @return array
     */
    protected function getMessages(): array
    {
        $logLevels = ['critical', 'error', 'info', 'notice', 'warning'];
        return Tools::log()->read('master', $logLevels);
    }

    /**
     * Acción ajax: devuelve el HTML de las líneas por bloques para no cargarlas todas de una vez.
     *
     * @return array
     */
    protected function getRenderLines(): array
    {
        $offset = (int)$this->request->request->get('offset', 0);

        // permisos
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-update');
            return [
                'renderLines' => false,
                'count' => 0,
                'offset' => $offset,
                'limit' => self::RENDER_LINES_LIMIT,
                'html' => '',
            ];
        }

        // cargamos el conteo
        $conteo = new ConteoStock();
        if (false === $conteo->load($this->request->get('code'))) {
            return [
                'renderLines' => false,
                'count' => 0,
                'offset' => $offset,
                'limit' => self::RENDER_LINES_LIMIT,
                'html' => '',
            ];
        }

        // contamos las líneas y obtenemos el bloque solicitado
        $count = LineaConteoStock::count([Where::eq('idconteo', $conteo->idconteo)]);
        $lines = $conteo->getLines(['idlinea' => 'DESC'], $offset, self::RENDER_LINES_LIMIT);

        // si no hay líneas, terminamos
        if (empty($lines)) {
            return [
                'renderLines' => true,
                'count' => $count,
                'offset' => $offset,
                'limit' => self::RENDER_LINES_LIMIT,
                'html' => '',
            ];
        }

        $tableHead = [
            '<th>' . Tools::trans('reference') . '</th>',
            '<th class="text-center" style="width: 15%;">' . Tools::trans('quantity') . '</th>',
            '<th class="text-end">' . Tools::trans('user') . '</th>',
            '<th class="text-end">' . Tools::trans('date') . '</th>',
        ];

        $resultHead = $this->pipe('renderLinesTableHead', $tableHead, $conteo);
        if (is_array($resultHead)) {
            $tableHead = $resultHead;
        }

        // recorremos las líneas de la transferencia
        $tableBody = [];
        foreach ($lines as $line) {
            $dataLine = [];
            $product = $line->getProducto();

            $dataLine[] = '<td class="align-middle">'
                . '<a href="EditProducto?code=' . $line->idproducto . '" target="_blank">' . $line->referencia . '</a>'
                . '<div class="small">' . Tools::textBreak($product->descripcion) . '</div>'
                . '</td>';

            if ($conteo->completed) {
                $dataLine[] = '<td class="text-center align-middle">'
                    . '<input type="number" name="cantidad" id="lineaCantidad' . $line->idlinea . '" class="form-control text-center qty-line" value="' . $line->cantidad . '"/>'
                    . '</td>';
            } else {
                $dataLine[] = '<td class="text-center align-middle">'
                    . '<div class="input-group">'
                    . '<button class="btn btn-outline-danger delete-line btn-spin-action" title="'
                    . Tools::trans('delete') . '" onclick="deleteLine(\'' . $line->idlinea . '\')"><i class="fa-solid fa-trash-alt"></i></button>'
                    . '<span class="input-group-text" title="' . Tools::trans('current-stock') . '">' . $line->getStock()->cantidad . '</span>'
                    . '<input type="number" name="cantidad" id="lineaCantidad' . $line->idlinea . '" class="form-control text-center qty-line" value="' . $line->cantidad . '"/>'
                    . '<button class="btn btn-info btn-update-line btn-spin-action" type="button" onclick="updateLine(\''
                    . $line->idlinea . '\')" title="' . Tools::trans('update') . '"><i class="fa-solid fa-save"></i></button>'
                    . '</div>'
                    . '</td>';
            }

            $dataLine[] = '<td class="text-end align-middle">'
                . $line->nick
                . '</td>';

            $dataLine[] = '<td class="text-end align-middle">'
                . Tools::dateTime($line->fecha)
                . '</td>';

            $resultDataLine = $this->pipe('renderLinesTableBodyLine', $dataLine, $line, $conteo);
            if (is_array($resultDataLine)) {
                $dataLine = $resultDataLine;
            }

            $tableBody[$line->idlinea] = $dataLine;
        }

        return [
            'renderLines' => true,
            'count' => $count,
            'offset' => $offset,
            'limit' => self::RENDER_LINES_LIMIT,
            'html' => $offset > 0 ?
                $this->getRenderLinesRows($tableBody) :
                $this->getRenderLinesTable($tableHead, $tableBody),
        ];
    }

    /**
     * Genera las filas HTML de la tabla de líneas.
     *
     * @param array $tableBody filas ya preparadas.
     * @return string
     */
    protected function getRenderLinesRows(array $tableBody): string
    {
        $html = '';
        foreach ($tableBody as $idlinea => $line) {
            $html .= '<tr data-idlinea="' . $idlinea . '">'
                . implode('', $line)
                . '</tr>';
        }

        return $html;
    }

    /**
     * Genera el HTML de la tabla de líneas completa.
     *
     * @param array $tableHead cabeceras de la tabla.
     * @param array $tableBody filas ya preparadas.
     * @return string
     */
    protected function getRenderLinesTable(array $tableHead, array $tableBody): string
    {
        if (empty($tableHead) || empty($tableBody)) {
            return '';
        }

        return '<thead>'
            . '<tr>'
            . implode('', $tableHead)
            . '</tr>'
            . '</thead>'
            . '<tbody>'
            . $this->getRenderLinesRows($tableBody)
            . '</tbody>';
    }

    /**
     * Carga los datos de cada vista; la de líneas se pinta por ajax.
     *
     * @param string $viewName nombre de la vista.
     * @param mixed $view vista que se carga.
     * @return void
     */
    protected function loadData($viewName, $view)
    {
        $mvn = $this->getMainViewName();
        parent::loadData($viewName, $view);

        // si el modelo está completado, bloqueamos la edición
        if ($viewName === $mvn && $view->model->completed) {
            $this->setSettings($viewName, 'btnSave', false);
            $this->setSettings($viewName, 'btnUndo', false);
        }
    }

    /**
     * Acción ajax: devuelve los datos de un producto (stock, variantes) antes de añadirlo.
     *
     * @return array
     */
    protected function preloadProductAction(): array
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-update');
            return ['preloadProduct' => false];
        }

        // cargamos el conteo
        $conteo = new ConteoStock();
        if (false === $conteo->load($this->request->get('code'))) {
            return ['preloadProduct' => false];
        }

        // obtenemos los datos
        $codfamilia = $this->request->get('family');
        $option = $this->request->get('option', 'cero');

        // obtenemos todas las variantes
        $sql = 'SELECT v.referencia, v.idproducto, COALESCE(s.cantidad, 0) AS cantidad '
            . ' FROM variantes as v'
            . ' JOIN productos as p ON p.idproducto = v.idproducto'
            . ' LEFT JOIN stocks as s ON s.referencia = v.referencia AND s.codalmacen = ' . $this->dataBase->var2str($conteo->codalmacen)
            . ' WHERE p.nostock = 0';

        // si hay familia, filtramos
        if (!empty($codfamilia)) {
            $sql .= ' AND p.codfamilia = ' . $this->dataBase->var2str($codfamilia);
        }

        // obtenemos las variantes
        $variants = $this->dataBase->select($sql);

        // si no hay variantes, terminamos
        if (empty($variants)) {
            return ['preloadProduct' => true];
        }

        // recorremos las variantes
        foreach ($variants as $variant) {
            $qty = $option === 'cero' ? 0.0 : (float)$variant['cantidad'];
            $newLine = $conteo->addLine($variant['referencia'], $variant['idproducto'], $qty);
            if (empty($newLine->id())) {
                Tools::log()->error('record-save-error');
                return ['preloadProduct' => false];
            }
        }

        return ['preloadProduct' => true];
    }

    /**
     * Acción ajax: actualiza la cantidad de una línea del conteo.
     *
     * @return array
     */
    protected function updateLineAction(): array
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-update');
            return ['updateLine' => false];
        }

        // cargamos el conteo
        $conteo = new ConteoStock();
        if (false === $conteo->load($this->request->get('code'))) {
            Tools::log()->warning('record-not-found');
            return ['updateLine' => false];
        }

        $lineaConteo = new LineaConteoStock();
        $idLinea = $this->request->request->get('idlinea');
        if (false === $lineaConteo->load($idLinea)) {
            Tools::log()->notice('record-not-found');
            return ['updateLine' => false];
        }

        if ($lineaConteo->idconteo !== $conteo->idconteo) {
            Tools::log()->warning('line-not-belong-to-count');
            return ['deleteLine' => false];
        }

        $lineaConteo->cantidad = (float)$this->request->request->get('cantidad');

        $resultLine = $this->pipe('updateLine', $lineaConteo);
        if (null !== $resultLine) {
            $lineaConteo = $resultLine;
        }

        if (false === $lineaConteo->save()) {
            Tools::log()->error('record-save-error');
            return ['updateLine' => false];
        }

        Tools::log()->notice('record-updated-correctly');
        return ['updateLine' => true];
    }

    /**
     * Completa el conteo: crea sus movimientos y actualiza el stock.
     *
     * @return bool
     */
    protected function updateStockAction(): bool
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-update');
            return true;
        } elseif (false === $this->validateFormToken()) {
            return true;
        }

        $model = $this->getModel();
        if (false === $model->load($this->request->get('code'))) {
            Tools::log()->warning('record-not-found');
            return true;
        } elseif ($model->completed) {
            return true;
        }

        if (false === $model->updateStock()) {
            Tools::log()->error('record-save-error');
            return true;
        }

        Tools::log()->notice('record-updated-correctly');
        Tools::log('audit')->info('applied-stock-count', ['%code%' => $model->id()]);
        return true;
    }
}
