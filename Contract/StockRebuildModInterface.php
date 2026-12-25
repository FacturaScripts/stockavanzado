<?php
/**
 * This file is part of StockAvanzado plugin for FacturaScripts
 * Copyright (C) 2026 Carlos García Gómez <carlos@facturascripts.com>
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
 * Contrato para los mods de otros plugins que reservan stock, o lo tienen pendiente de recibir, por una vía distinta
 * de los documentos de compra y venta.
 * Se registran con StockRebuildManager::addMod() y se consultan cada vez que se recalcula el stock.
 */
interface StockRebuildModInterface
{
    /**
     * Devuelve las cantidades pendientes de recibir del mod en un almacén. Se suman a las de los documentos de
     * compra, así que no debe incluir lo que ya esté pendiente en ellos. Si no aporta ninguna, devuelve un array vacío.
     *
     * @param string $codalmacen almacén que se recalcula.
     * @param int|null $idproducto producto que se recalcula, o null si se recalculan todos.
     * @return array<string, float> cantidad pendiente de recibir, indexada por la referencia de la variante.
     */
    public function getPterecibir(string $codalmacen, ?int $idproducto = null): array;

    /**
     * Devuelve las cantidades reservadas por el mod en un almacén. Se suman a las de los documentos de venta, así
     * que no debe incluir lo que ya esté reservado en ellos. Si no aporta ninguna, devuelve un array vacío.
     *
     * @param string $codalmacen almacén que se recalcula.
     * @param int|null $idproducto producto que se recalcula, o null si se recalculan todos.
     * @return array<string, float> cantidad reservada, indexada por la referencia de la variante.
     */
    public function getReservada(string $codalmacen, ?int $idproducto = null): array;
}
