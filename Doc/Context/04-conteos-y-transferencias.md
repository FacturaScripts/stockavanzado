# Conteos y transferencias

Dos documentos propios del plugin que se editan por ajax y se "ejecutan" para cambiar el stock.

## Cómo es hoy

- **Conteo** (`ConteoStock`): se crea abierto (`completed = false`) para un almacén; se pueden tener varios abiertos
  en el mismo almacén (`13a4fba`). `addLine()` suma si la referencia ya está en el conteo y valida que la referencia
  exista y coincida con el producto. `addLineIfChanged()` solo crea línea si la cantidad difiere del stock actual.
  `updateStock()` completa el conteo: pone `fechafin`, crea un movimiento por referencia con saldo = suma de las
  líneas, fija `stocks.cantidad` con `rebuildReference()` y encola el rebuild del producto. Una vez completado no se
  puede modificar. `delete()` de un conteo completado elimina sus líneas y encola rebuild con recálculo de stock.
- **Transferencia** (`TransferenciaStock`): `transferStock()` comprueba stock suficiente en el origen, usa
  `Stock::transferTo()` del core y encola el rebuild. `delete()` de una transferencia completada deshace el traspaso.
  Los almacenes deben ser distintos y de la misma empresa, y los dos son obligatorios: `test()` rechaza la
  transferencia sin almacén de origen o de destino con `warehouse-not-found` (`b7f80ad`).
- Validaciones de fecha (`testDate()`): sin fechas futuras; en conteos, la fecha de fin no es anterior a la de inicio
  y el inicio no es anterior al último conteo completado del almacén; en transferencias, la fecha no es anterior al
  último conteo completado de origen o destino.
- Pipes que otros plugins pueden usar: `addLine`, `deleteLineCounting`, `deleteLineTransfer`, `updateStock`,
  `transferStock`.
- Controladores `EditConteoStock` y `EditTransferenciaStock`: la tabla de líneas se carga por bloques con varias
  llamadas ajax (`29d59bb`) y las acciones ajax devuelven JSON (`addLine`, `deleteLine`, `updateLine`,
  `preloadProduct`, `autocomplete-product`, `renderLines`); además `update-stock` o `transfer-stock` y la exportación.
- El buscador de referencia de las líneas pinta la referencia y la descripción por separado con
  `widgetAutocompleteRenderItem()` del core 2026.85. `min_version` sigue en 2026.5: si la función no existe, se
  muestra `referencia | descripción` (`9d342d4`).
- Cambiar manualmente el stock desde `EditProducto` (`change-stock`) crea un conteo de una línea y lo completa
  (`cc53391`).
- API: `POST /api/3/counting-execute` y `POST /api/3/transfer-execute` con el parámetro `code` ejecutan el conteo o la
  transferencia (404 si no existe, 400 si ya está completado, 500 si falla).

## Por qué

Las validaciones de fechas y coherencia (almacén, líneas, referencias) se añadieron en mayo de 2026 con sus tests
(`48005e1`, `3408369`, `9c9a7e2`, `dd8c321`) para que el orden de los movimientos sea coherente.

## Al cambiarlo

- Los permisos del rol `StockAvanzado` se crean solo para los controladores del plugin (`Init::createRoleForPlugin`).
- Un conteo tiene que poder ejecutarse con la cola de trabajos sin procesar: por eso el stock contado se actualiza al
  instante y el resto lo corrige el worker.
