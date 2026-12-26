# 0006. Mods del cálculo de stock

- Fecha: 2026-12-25
- Estado: vigente

## Contexto

`StockRebuildManager` pone `reservada` y `pterecibir` a cero y las recalcula solo con pedidos, albaranes y facturas.
Shopeame necesita reservar el stock de los pedidos de las tiendas, que no son documentos de venta hasta que se
facturan. Sumar en la tabla `stocks` desde fuera se perdía en el siguiente recálculo, y sustituir la clase desde
`Dinamic` no permite combinar varios plugins.

## Decisión

- Contrato aparte, `StockRebuildModInterface`, registrado con `StockRebuildManager::addMod()`. No se amplió
  `StockMovementModInterface` porque rompería los mods que ya la implementan.
- Un solo contrato con `getReservada()` y `getPterecibir()`. Se añadieron los dos a la vez, aunque Shopeame solo
  necesita el primero, porque añadir un método después rompería los mods existentes.
- El mod **devuelve** cantidades por referencia y el plugin las suma; no recibe ni modifica los datos calculados.
- El plugin filtra las referencias: solo variantes existentes de productos que controlan stock y, si se recalcula un
  producto, solo las suyas. Sin ese filtro, un mod que ignorase `$idproducto` dejaría a cero la cantidad de productos
  que no se están recalculando.
- `StockRebuildManager::rebuild()` revierte su transacción si salta una excepción, porque ya ha puesto el stock a cero
  y ahora ejecuta código de otros plugins.

## Consecuencias

- El plugin no sabe cuándo cambian las cantidades de un mod: cada plugin debe llamar a
  `StockMovementManager::queueProductRebuild($idproducto, true)`.
- El contrato existe desde la versión 5. La 4.91 que citan algunos commits no llegó a publicarse.
- Shopeame 2.6 es el primer plugin que lo usa (`Mod/StockReservationMod.php`) y solo aporta stock reservado.
- Evitar la doble cuenta cuando una reserva se convierte en documento es responsabilidad del mod.
- Lo cubren los tests `testMod*` de `StockRebuildTest`.
