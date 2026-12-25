# Movimientos de stock y reconstrucción

Los movimientos no se crean al guardar un documento: se **reconstruyen por producto** en un worker a partir de las
líneas de documentos, transferencias completadas y conteos completados.

## Cómo es hoy

1. Un cambio en un documento dispara una extensión que llama a `StockMovementManager::queueProductRebuild($idproducto)`:
   - `Extension/Model/Base/BusinessDocumentLine.php`: `updateStock` (alta, cantidad o estado), `transfer`
     (cambio de almacén) y `onDelete` (eliminar una línea de albarán o de factura). El core no llama a
     `updateStock` si la línea no movía stock, así que sin `onDelete` quedaba el movimiento de una factura
     eliminada cuyo estado no actualiza stock (`8b7a4ed`).
   - `Extension/Model/Base/BusinessDocument.php`: `saveUpdate` solo si cambian `fecha` u `hora`.
   - `Extension/Lib/BusinessDocumentGenerator.php`: `cloneLine` (transformaciones entre documentos).
   - `ConteoStock::updateStock()/delete()` y `TransferenciaStock::transferStock()/delete()`.
2. `queueProductRebuild()` envía el evento `Model.Producto.rebuildStockMovements` a `WorkQueue` con el parámetro
   `round` (la cola descarta eventos repetidos en el mismo proceso; el contador permite encolar de nuevo) y, a
   veces, `stock = true`. No hace nada durante un rebuild.
3. `Worker/RebuildStockMovements.php` llama a `StockMovementManager::rebuild($idproducto, ..., true)` y, si el evento
   trae `stock` o el ajuste `stock_rebuild` está activo, a `StockRebuildManager::rebuild($idproducto)`.
4. `rebuild()` abre una transacción, borra los movimientos del producto, calcula en memoria los de documentos
   (`getBusinessDocumentMovements`, páginas de 250 líneas), transferencias y conteos, ordena, acumula saldos
   (`accumulateSaldos`) e inserta por bloques de 500 sin pasar por `save()`. Después ejecuta los mods.
5. Reglas de documentos:
   - Solo cuentan albaranes y facturas, de productos con `nostock = false` y referencias que siguen siendo variantes
     del producto.
   - La cantidad de una línea es `actualizastock * (cantidad - servido)` si `actualizastock` es 1 o -1.
   - Albarán facturado: la línea del albarán conserva lo facturado y la factura solo aporta la diferencia (usa
     `DocTransformation`, solo albarán a factura del mismo tipo). Una factura que viene de albarán guarda su
     movimiento aunque sea 0.
   - Esa compensación solo se aplica si la línea de la factura mueve stock en el sentido de su documento
     (`childLineMovesStock()`): -1 en ventas, 1 en compras. Con estados de factura que no actualizan stock, el
     albarán conserva su cantidad y la factura queda con un movimiento de 0; antes el albarán contaba el doble
     (`dcd7cae`).
   - Varias líneas con la misma referencia en un documento se consolidan en un único movimiento.
6. `StockRebuildManager::rebuild()` pone a cero stock, `stockfis` de variante y producto, y vuelve a calcular por
   almacén: cantidad = saldo del último movimiento (`getLastMovement`), más `pterecibir` y `reservada` leídos de
   pedidos, albaranes y facturas (`actualizastock` = 2 y -2). A ambos se suma lo que devuelvan los
   mods registrados con `StockRebuildManager::addMod()` (ver
   [0006](Decisiones/0006-mods-del-calculo-de-stock.md)). `rebuildReference()` hace solo una referencia (la usa
   el conteo al completarse).
7. Reconstrucción global: el cron `movements-rebuild` encola `StockAvanzado.rebuildAllStockMovements`; el worker
   `RebuildAllStockMovements` procesa páginas de 100 productos con actividad y encola la siguiente.
8. Movimiento inicial: `InitialStockMovementManager` crea un conteo "initial-stock-movements" por almacén con el
   stock existente de las referencias sin movimientos.

Botones manuales (`rebuild-movements`, `rebuild-stock`) en la pestaña de movimientos del producto y en `ListProducto`:
solo con `debug` activo. El de `ListProducto` respeta los filtros activos de `ListStock` y recorre producto a producto
con redirecciones.

## Por qué

- Calcular movimientos y saldos en cada guardado provocaba timeouts al agrupar documentos (`24739b9`) y consultas por
  documento (`dd20de0`): ver decisión [0001](Decisiones/0001-reconstruir-movimientos-en-worker.md).
- El orden con prioridad evita que un conteo y una factura simultáneos dejen el stock mal (`1b6c475`).
- El rebuild global ya no borra todo ni encola de golpe (`ad5a4bc`): ver [0002](Decisiones/0002-reconstruccion-global-por-paginas.md).

## Al cambiarlo

- El evento `Model.Producto.updateStockMovements` se mantiene como alias del worker de rebuild por compatibilidad
  (`1ff9066`).
- Las clases de mods de movimientos se registran con `StockMovementManager::addMod()`; sus movimientos van sin saldo y
  el rebuild recalcula todos los saldos del producto al final.
- Los tests `StockMovement*`, `StockRebuildTest` y `StockPerformanceTest` cubren los casos (albarán a factura,
  mismas fecha y hora, mods, colas).
