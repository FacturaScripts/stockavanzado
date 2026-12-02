# 0003. Prefijo de tabla y renombrado de StockProducto a StockVariante

- Fecha: 2025-12-10
- Commits: `5895757`, `f7a7e14`, `d421038`
- Estado: vigente

## Contexto

El Join model `StockProducto` del plugin se solapaba con el del core.

## Decisión

Se renombró a `Join\StockVariante`, con la referencia tomada de `variantes.referencia`. Los botones de reconstruir
movimientos de las pantallas se retiraron para dejarlo en el cron (más tarde se volvieron a añadir solo con `debug`).

## Consecuencias

El nombre de la vista de stock es `StockVariante`; el informe `ReportStock` usa ese nombre para sus filtros y orden.
