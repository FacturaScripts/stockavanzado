# 0002. Reconstrucción global por páginas y sin borrado

- Fecha: 2026-10-20
- Commits: `ad5a4bc`
- Estado: vigente

## Contexto

El cron `movements-rebuild` borraba todos los movimientos y encolaba un evento por producto: superaba el tiempo del
cron web, dejaba productos sin movimientos y duplicaba la cola al relanzarse.

## Decisión

El cron solo encola `StockAvanzado.rebuildAllStockMovements` (si no hay otro pendiente). El worker procesa páginas de
100 productos con actividad (`queueRebuildPage`) y encola la siguiente. Cada producto sustituye sus movimientos en su
propia transacción.

## Consecuencias

No hay un instante sin movimientos. La reconstrucción de todo el sistema tarda en completarse según la cola.
