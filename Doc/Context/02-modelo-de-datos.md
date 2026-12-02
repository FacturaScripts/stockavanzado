# Modelo de datos

Seis tablas propias y dos columnas añadidas a `stocks`.

## Cómo es hoy

| Tabla | Modelo | Contenido |
|---|---|---|
| `stocks_movimientos` | `MovimientoStock` | Un movimiento por documento, almacén y referencia: `cantidad` (con signo), `saldo` acumulado, `docmodel`/`docid`/`documento` (origen), `fecha` y `hora` |
| `stocks_conteos` | `ConteoStock` | Inventario de un almacén: `completed`, `fechainicio`, `fechafin`, `nick`, `observaciones` |
| `stocks_lineasconteos` | `LineaConteoStock` | Cantidad contada por referencia (`idconteo`, `idproducto`, `referencia`) |
| `stocks_transferencias` | `TransferenciaStock` | Traspaso entre `codalmacenorigen` y `codalmacendestino`: `completed`, `fecha`, `fecha_completed` |
| `stocks_lineastransferencias` | `LineaTransferenciaStock` | Cantidad (siempre positiva) por referencia |
| `stock_valorado_historico` | `StockValoradoHistorico` | Una fila por almacén y día (`UNIQUE(codalmacen, fecha)`) con `total_coste` y `total_precio` |
| `stocks` (core) | `Stock` (extensión) | Añade `sa_notification_min` y `sa_notification_max`: fecha del último aviso enviado |

- `MovimientoStock.docmodel` toma los valores `AlbaranCliente`, `AlbaranProveedor`, `FacturaCliente`,
  `FacturaProveedor`, `TransferenciaStock` y `ConteoStock`. Los presupuestos y pedidos no generan movimientos.
- Orden de los saldos: fecha, hora, prioridad del documento (albarán 10, transferencia 20, conteo 30, factura 40,
  otros 50) e id (`StockMovementManager::compareMovements()`).
- Un conteo no suma: **fija** el saldo del almacén y la referencia con la cantidad contada.
- La tabla de movimientos tiene claves foráneas con `ON DELETE CASCADE` a almacén, producto y variante, y tres
  índices (`stocks_movimientos_alm_ref`, `_doc`, `_prod`) añadidos en `50fd256`.
- Ajuste `stock_rebuild` (`Extension/XMLView/SettingsDefault.xml`): tras reconstruir movimientos, el worker
  recalcula también el stock.
- `Join\StockVariante` (antes `StockProducto`, ver `5895757`) une variantes, stocks y productos; calcula
  `falta_sobra`, totales a coste y precio y `total_movimientos` como subconsulta correlacionada.
- `Join\MovimientoProducto` agrupa por referencia la suma de movimientos para el informe de productos.

## Por qué

- Los datos antiguos (versión 2017, tablas `transferenciasstock` y `lineastransferenciasstock`) se migran y se
  eliminan en `Init::migrateData()`.
- `unlinkUsers()` pone a `NULL` el `nick` de conteos y transferencias cuyo usuario ya no existe, para que la
  clave foránea no impida actualizar el plugin (el historial lo introduce en `4c1b342`; el motivo exacto es una
  deducción por el código).

## Al cambiarlo

- Cambiar el orden o la prioridad de `compareMovements()` cambia saldos ya calculados: hay que reconstruir.
- Los `idproducto` de líneas y movimientos deben coincidir con el de la variante: lo garantiza el cron
  `fixed-id-product`.
