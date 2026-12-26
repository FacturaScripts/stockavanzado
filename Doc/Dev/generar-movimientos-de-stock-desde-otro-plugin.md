El plugin calcula los movimientos de stock de un producto a partir de sus documentos, transferencias y conteos. Si tu plugin genera movimientos de stock por otra vía, puedes engancharlo a ese cálculo con un **mod**, y si cambia datos que afectan a los movimientos puedes pedir que se reconstruyan los de un producto.

## 1. Cómo se reconstruyen los movimientos

La reconstrucción de un producto la hace `FacturaScripts\Plugins\StockAvanzado\Lib\StockMovementManager::rebuild()`: borra los movimientos del producto, calcula los nuevos en memoria con sus saldos y los guarda de una vez, todo en una transacción. Después ejecuta los mods registrados y recalcula los saldos del producto. Si algo lanza una excepción, la reconstrucción de ese producto se revierte.

Como cada reconstrucción **borra todos los movimientos del producto**, incluidos los de un mod, el mod debe generar siempre todos los suyos cada vez que se ejecuta.

## 2. Crear el mod

Un mod es una clase que implementa `FacturaScripts\Plugins\StockAvanzado\Contract\StockMovementModInterface`, que tiene un único método:

```php
public function run(?int $idproducto = null): void;
```

`$idproducto` es el producto que se reconstruye, o `null` si se reconstruyen todos. El mod crea sus movimientos con el modelo `MovimientoStock` y los guarda **sin saldo**: el plugin recalcula después los saldos del producto.

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin\Lib;

use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\MovimientoStock;
use FacturaScripts\Plugins\StockAvanzado\Contract\StockMovementModInterface;

class MiMovimientoStockMod implements StockMovementModInterface
{
    public function run(?int $idproducto = null): void
    {
        // aquí se buscan los datos propios del plugin para ese producto
        // (o para todos si $idproducto es null) y se crea un movimiento por cada uno
        $movement = new MovimientoStock();
        $movement->codalmacen = 'ALG';
        $movement->referencia = 'REF001';
        $movement->idproducto = $idproducto;
        $movement->fecha = Tools::date();
        $movement->hora = '10:00:00';
        $movement->docmodel = 'MiDocumento';
        $movement->docid = 1;
        $movement->documento = 'Mi documento 1';
        $movement->cantidad = 5;
        $movement->save();
    }
}
```

Los campos de `MovimientoStock` son `codalmacen`, `referencia`, `idproducto`, `fecha`, `hora`, `cantidad`, `documento` (el texto que se ve en la lista) y `docmodel` con `docid`, que identifican el documento de origen. Si `docmodel` es el nombre de un modelo de `Dinamic\Model` y `docid` existe, al hacer clic en el movimiento se abre ese documento; en caso contrario se abre la ficha del producto.

## 3. Registrar el mod

Se registra una sola vez en el `Init.php` de tu plugin:

```php
use FacturaScripts\Plugins\StockAvanzado\Lib\StockMovementManager;

public function init(): void
{
    StockMovementManager::addMod(new Lib\MiMovimientoStockMod());
}
```

El plugin **StockAvanzado** debe estar activado, por lo que conviene declararlo como dependencia (`require`) en el `facturascripts.ini` de tu plugin.

## 4. Pedir que se reconstruyan los movimientos de un producto

Si tu plugin modifica datos que afectan a los movimientos (por ejemplo, líneas de documentos con una consulta SQL directa), pide la reconstrucción del producto afectado:

```php
StockMovementManager::queueProductRebuild($idproducto);
```

El método encola el evento `Model.Producto.rebuildStockMovements` y lo procesa el worker en segundo plano, así que no bloquea la petición. Los eventos repetidos del mismo producto se descartan. Con `queueProductRebuild($idproducto, true)` el worker recalcula además el stock del producto (cantidad, reservado y pendiente de recibir) aunque la opción **Reconstruir stock tras los movimientos** esté desactivada.

⚠️ Dentro de un guardado de documentos, encola la reconstrucción con `queueProductRebuild()` en lugar de llamar a `rebuild()`: es lo que hace el propio plugin con los documentos, las transferencias y los conteos.

## Ver también

- [Modificar el stock reservado y pendiente de recibir desde otro plugin](modificar-el-stock-reservado-y-pendiente-de-recibir-desde-otro-plugin.md)
- [API: ejecutar conteos y transferencias de stock](api-ejecutar-conteos-y-transferencias-de-stock.md)
- [Cómo reconstruir los movimientos de stock](../User/reconstruir-movimientos-de-stock.md)
- [Cómo ver los movimientos de stock de un producto](../User/ver-movimientos-de-stock-de-un-producto.md)
