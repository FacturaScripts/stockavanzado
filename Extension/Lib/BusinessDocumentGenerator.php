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

namespace FacturaScripts\Plugins\StockAvanzado\Extension\Lib;

use Closure;
use FacturaScripts\Core\Model\Base\TransformerDocument;
use FacturaScripts\Dinamic\Lib\StockMovementManager;

/** Extensión del generador de documentos: al transformar un documento cambian los movimientos de origen y destino. */
class BusinessDocumentGenerator
{
    /**
     * Encola la reconstrucción de los productos de la línea original y de la nueva.
     *
     * @return Closure
     */
    public function cloneLine(): Closure
    {
        return function ($prototype, $line, $cantidad, $newDoc, $newLine) {
            if (false === $newDoc instanceof TransformerDocument) {
                return;
            }

            // la transformación cambia los movimientos del documento origen y del nuevo
            StockMovementManager::queueProductRebuild($line->idproducto);
            StockMovementManager::queueProductRebuild($newLine->idproducto);
        };
    }
}
