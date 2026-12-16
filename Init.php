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

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Controller\ApiRoot;
use FacturaScripts\Core\Kernel;
use FacturaScripts\Core\Model\Role;
use FacturaScripts\Core\Model\RoleAccess;
use FacturaScripts\Core\Template\InitClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Core\WorkQueue;
use FacturaScripts\Dinamic\Lib\StockMinMaxManager;
use FacturaScripts\Dinamic\Model\ConteoStock;
use FacturaScripts\Dinamic\Model\EmailNotification;
use FacturaScripts\Dinamic\Model\LineaConteoStock;
use FacturaScripts\Dinamic\Model\LineaTransferenciaStock;
use FacturaScripts\Dinamic\Model\MovimientoStock;
use FacturaScripts\Dinamic\Model\TransferenciaStock;

/**
 * Description of Init
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class Init extends InitClass
{
    /** Código y descripción del rol que da acceso a los controladores del plugin. */
    const ROLE_NAME = 'StockAvanzado';

    /** @var DataBase */
    private $db;

    /**
     * Registra las extensiones, las rutas de la API y los workers de reconstrucción de movimientos.
     *
     * @return void
     */
    public function init(): void
    {
        // extensiones
        $this->loadExtension(new Extension\Controller\EditAlmacen());
        $this->loadExtension(new Extension\Controller\EditProducto());
        $this->loadExtension(new Extension\Controller\ListAlmacen());
        $this->loadExtension(new Extension\Controller\ListProducto());
        $this->loadExtension(new Extension\Controller\ReportProducto());
        $this->loadExtension(new Extension\Lib\BusinessDocumentGenerator());
        $this->loadExtension(new Extension\Model\Stock());
        $this->loadExtension(new Extension\Model\Base\BusinessDocument());
        $this->loadExtension(new Extension\Model\Base\BusinessDocumentLine());

        // API
        Kernel::addRoute('/api/3/counting-execute', 'ApiCountingExecute', -1);
        Kernel::addRoute('/api/3/transfer-execute', 'ApiTransferExecute', -1);
        ApiRoot::addCustomResource('counting-execute');
        ApiRoot::addCustomResource('transfer-execute');

        // workers
        WorkQueue::addWorker('RebuildStockMovements', 'Model.Producto.rebuildStockMovements');
        WorkQueue::addWorker('RebuildAllStockMovements', 'StockAvanzado.rebuildAllStockMovements');

        // compatibilidad: los eventos antiguos de recálculo de saldos que queden en cola,
        // o que envíen otros plugins, hacen un rebuild, que también recalcula los saldos
        WorkQueue::addWorker('RebuildStockMovements', 'Model.Producto.updateStockMovements');
    }

    /**
     * No hace nada al desinstalar: los datos se conservan.
     *
     * @return void
     */
    public function uninstall(): void
    {
    }

    /**
     * Crea las tablas, el rol, las notificaciones y migra los datos antiguos al instalar o actualizar.
     *
     * @return void
     */
    public function update(): void
    {
        // antes de comprobar las tablas, o no se podrían crear sus claves foráneas
        $this->unlinkUsers();
        $this->deleteOrphanLines();

        new MovimientoStock();
        new ConteoStock();
        new LineaConteoStock();
        new TransferenciaStock();
        new LineaTransferenciaStock();

        $this->createRoleForPlugin();
        $this->updateEmailNotifications();
        $this->migrateData();
    }

    /**
     * Crea el rol del plugin y sus permisos sobre los controladores propios, en una transacción.
     *
     * @return void
     */
    private function createRoleForPlugin(): void
    {
        // force table checks for Role and RoleAccess
        new Role();
        new RoleAccess();

        $this->db()->beginTransaction();

        // creates the role if not exists
        $role = new Role();
        if (false === $role->load(self::ROLE_NAME)) {
            $role->codrole = $role->descripcion = self::ROLE_NAME;
            if (false === $role->save()) {
                return;
            }
        }

        // checks the role permissions (only plugin's own controllers)
        $nameControllers = [
            'ApiCountingExecute', 'ApiTransferExecute', 'EditConteoStock',
            'EditTransferenciaStock', 'ReportStock'
        ];
        foreach ($nameControllers as $nameController) {
            $roleAccess = new RoleAccess();
            $where = [
                Where::eq('codrole', self::ROLE_NAME),
                Where::eq('pagename', $nameController)
            ];
            if ($roleAccess->loadWhere($where)) {
                // permission exists? Then skip
                continue;
            }

            // creates the permission if not exists
            $roleAccess->allowdelete = true;
            $roleAccess->allowupdate = true;
            $roleAccess->codrole = self::ROLE_NAME;
            $roleAccess->pagename = $nameController;
            $roleAccess->onlyownerdata = false;
            if (false === $roleAccess->save()) {
                // rollback and exit on fail
                $this->db()->rollback();
                return;
            }
        }

        $this->db()->commit();
    }

    /**
     * Devuelve la conexión a la base de datos, creándola la primera vez.
     *
     * @return DataBase
     */
    protected function db(): DataBase
    {
        if ($this->db === null) {
            $this->db = new DataBase();
            $this->db->connect();
        }

        return $this->db;
    }

    /**
     * Migración de datos de la versión 2017
     * @return void
     */
    private function migrateData(): void
    {
        if (false === $this->db()->tableExists('transferenciasstock')) {
            return;
        }

        foreach ($this->db()->select('SELECT * FROM transferenciasstock') as $row) {
            $trans = new TransferenciaStock($row);
            $trans->completed = true;
            if (false === $trans->save()) {
                return;
            }
        }

        if (false === $this->db()->tableExists('lineastransferenciasstock')) {
            $this->db()->exec('DROP TABLE transferenciasstock;');
            return;
        }

        foreach ($this->db()->select('SELECT * FROM lineastransferenciasstock') as $row) {
            $line = new LineaTransferenciaStock($row);
            if (false === $line->save()) {
                return;
            }
        }

        $this->db()->exec('DROP TABLE lineastransferenciasstock;');
        $this->db()->exec('DROP TABLE transferenciasstock;');
    }

    /**
     * Elimina las líneas de conteos y transferencias, y los movimientos, de productos o variantes
     * que ya no existen. Es lo que habrían hecho sus claves foráneas (ON DELETE CASCADE), pero una
     * instalación antigua puede no tenerlas, y con estos registros no se pueden crear.
     *
     * @return void
     */
    private function deleteOrphanLines(): void
    {
        $parents = ['referencia' => 'variantes', 'idproducto' => 'productos'];
        $tables = ['stocks_lineasconteos', 'stocks_lineastransferencias', 'stocks_movimientos'];
        foreach ($tables as $table) {
            if (false === $this->db()->tableExists($table)) {
                continue;
            }

            $columns = array_keys($this->db()->getColumns($table));
            foreach ($parents as $column => $parent) {
                if (false === in_array($column, $columns, true) || false === $this->db()->tableExists($parent)) {
                    continue;
                }

                $sqlWhere = ' where ' . $column . ' is not null'
                    . ' and ' . $column . ' not in (select ' . $column . ' from ' . $parent . ')';
                $count = $this->db()->select('select count(*) as total from ' . $table . $sqlWhere);
                $total = (int)($count[0]['total'] ?? 0);
                if ($total > 0 && $this->db()->exec('delete from ' . $table . $sqlWhere)) {
                    Tools::log()->warning('orphan-records-deleted', [
                        '%total%' => $total,
                        '%table%' => $table,
                        '%column%' => $column,
                        '%parent%' => $parent,
                    ]);
                }
            }
        }
    }

    /**
     * Quita el nick de conteos, transferencias y sus líneas cuando el usuario ya no existe.
     *
     * @return void
     */
    private function unlinkUsers(): void
    {
        $tables = ['stocks_conteos', 'stocks_lineasconteos', 'stocks_transferencias', 'stocks_lineastransferencias'];
        foreach ($tables as $table) {
            if (false === $this->db()->tableExists($table) || false === $this->db()->tableExists('users')) {
                continue;
            }

            $sqlUnlink = 'update ' . $table . ' set nick = null'
                . ' where nick is not null and nick not in (select nick from users)';

            $this->db()->exec($sqlUnlink);
        }
    }

    /**
     * Crea las notificaciones de correo de stock mínimo y máximo si no existen.
     *
     * @return void
     */
    private function updateEmailNotifications(): void
    {
        $notificationMax = new EmailNotification();
        if (!$notificationMax->load(StockMinMaxManager::NOTIFICATION_STOCK_MAX)) {
            $notificationMax->name = StockMinMaxManager::NOTIFICATION_STOCK_MAX;
            $notificationMax->body = "Hola {nick}.\n\nSe ha alcanzado el stock máximo de los siguientes productos.";
            $notificationMax->subject = 'Stock máximo alcanzado';
            $notificationMax->enabled = true;
            $notificationMax->save();
        }

        $notificationMin = new EmailNotification();
        if (!$notificationMin->load(StockMinMaxManager::NOTIFICATION_STOCK_MIN)) {
            $notificationMin->name = StockMinMaxManager::NOTIFICATION_STOCK_MIN;
            $notificationMin->body = "Hola {nick}.\n\nSe ha alcanzado el stock mínimo de los siguientes productos.";
            $notificationMin->subject = 'Stock mínimo alcanzado';
            $notificationMin->enabled = true;
            $notificationMin->save();
        }
    }
}
