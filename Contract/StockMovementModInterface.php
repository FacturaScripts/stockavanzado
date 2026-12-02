<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2020-2021 Carlos García Gómez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\StockAvanzado\Contract;

/**
 * Contrato para los mods de otros plugins que generan movimientos de stock propios.
 * Se registran con StockMovementManager::addMod() y se ejecutan al final de cada reconstrucción.
 */
interface StockMovementModInterface
{
    /**
     * Genera los movimientos de stock propios del mod.
     * Los movimientos se guardan sin saldo: el rebuild recalcula después los saldos del producto.
     *
     * @param int|null $idproducto producto que se reconstruye, o null si es una reconstrucción de todos.
     * @return void
     */
    public function run(?int $idproducto = null): void;
}
