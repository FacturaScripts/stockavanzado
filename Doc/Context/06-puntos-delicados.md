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
- **Botones de reconstrucción.** Solo con `debug` activo; no se muestran si hay un evento pendiente del producto
  (`e95aa61`).
