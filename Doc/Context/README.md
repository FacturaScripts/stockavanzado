# StockAvanzado: contexto del equipo

Esta carpeta guarda **por qué el código es como es**: las decisiones que no se ven leyendo una sola clase, para que
todo el equipo y los agentes trabajen con el mismo contexto. Lee este índice y abre solo el tema o la decisión que
necesites.

Se puede dividir en tantos archivos y subcarpetas como haga falta; este índice dice qué hay en cada uno y se actualiza
en el mismo trabajo que cambia el código.

## Temas

- [`01-arquitectura.md`](01-arquitectura.md): piezas del plugin, qué extiende del core y qué toca.
- [`02-modelo-de-datos.md`](02-modelo-de-datos.md): tablas, modelos, orden y saldo de los movimientos.
- [`03-movimientos-y-reconstruccion.md`](03-movimientos-y-reconstruccion.md): cómo se calculan los movimientos y el stock, workers y botones.
- [`04-conteos-y-transferencias.md`](04-conteos-y-transferencias.md): ciclo de vida, validaciones, pipes y API.
- [`05-cron-workers-api.md`](05-cron-workers-api.md): tareas del cron, avisos de min/max y stock valorado.
- [`06-puntos-delicados.md`](06-puntos-delicados.md): trampas y compatibilidad.
- [`07-evolucion.md`](07-evolucion.md): etapas del código según el historial.

## Decisiones

- [`0001-reconstruir-movimientos-en-worker.md`](Decisiones/0001-reconstruir-movimientos-en-worker.md): por qué los movimientos se reconstruyen por producto en un worker.
- [`0002-reconstruccion-global-por-paginas.md`](Decisiones/0002-reconstruccion-global-por-paginas.md): por qué el rebuild global va por páginas y sin borrar.
- [`0003-renombrar-join-stockvariante.md`](Decisiones/0003-renombrar-join-stockvariante.md): por qué `StockVariante` sustituye a `StockProducto`.
- [`0004-stock-valorado-historico.md`](Decisiones/0004-stock-valorado-historico.md): por qué el stock valorado se guarda por días.
- [`0005-varios-conteos-abiertos.md`](Decisiones/0005-varios-conteos-abiertos.md): por qué se permiten varios conteos abiertos por almacén.
- [`0006-mods-del-calculo-de-stock.md`](Decisiones/0006-mods-del-calculo-de-stock.md): cómo suman otros plugins stock reservado y pendiente de recibir.
