# Puntos delicados

- **Cola y duplicados.** `WorkQueue` descarta en el mismo proceso los eventos con el mismo hash. Por eso se añaden
  `round` y `run` a los parámetros. Si encolas eventos nuevos, mantén esa idea.
- **PostgreSQL.** Consultar una tabla que no existe aborta toda la transacción del rebuild: se comprueba antes con
  `tableExists()` (`f5fa002`, `5b2b67e`).
- **Documentos agrupados.** Un fallo al clonar líneas (DocumentStitcher) duplicaba movimientos. Se corrigió en el core
  y por eso `min_version` subió a 2026.5 (`a359439`).
- **Mismo instante.** Fecha, hora e id no bastan: manda la prioridad del documento (`1b6c475`).
- **Rendimiento.** Se ha optimizado varias veces (consultas fijas por página en `dd20de0`, `perf` en `ReportStock`,
  índices). No reintroduzcas consultas por línea o por documento.
- **Compatibilidad.** Los tests de CSVimport y los eventos antiguos `updateStockMovements` dependen del alias de
  worker; no lo borres sin avisar.
- **Contratos de mods.** Los implementan otros plugins (Shopeame 2.6 usa `StockRebuildModInterface`): añadir un método o
  cambiar una firma provoca un error fatal en ellos. Para ampliarlos, crea un contrato nuevo (ver
  [0006](Decisiones/0006-mods-del-calculo-de-stock.md)).
- **Botones de reconstrucción.** Solo con `debug` activo; no se muestran si hay un evento pendiente del producto
  (`e95aa61`).
- **Tablas dentro de una transacción.** El core no crea una tabla que falta si hay una transacción abierta
  (`cant create table ... in transaction`); sin `debug` solo lo anota en el log y el modelo se queda sin campos, y
  `save()` lanza `The model fields are not defined`. Ocurre en `change-stock` de `EditProducto` si falta
  `stocks_conteos`. Las tablas las crea `Init::update()`: actualizar el plugin, o desactivarlo y activarlo, las
  vuelve a comprobar.
- **Registros huérfanos al actualizar.** `DbUpdater` lanza juntas todas las restricciones que faltan de una tabla:
  si una clave foránea falla por registros huérfanos, falla la actualización entera. Por eso `Init::update()`
  ejecuta `unlinkUsers()` y `deleteOrphanLines()` antes de instanciar los modelos: borra de las líneas de conteo,
  las líneas de transferencia y los movimientos lo que apunta a variantes o productos que ya no existen, y lo
  anota en el log (`0dce3df`).
- **Estados que no mueven stock.** Una factura puede tener `actualizastock = 0` aunque venga de un albarán. No des
  por hecho que el documento hijo mueve stock ni que el core avisará al borrarlo (ver
  `03-movimientos-y-reconstruccion.md`).
