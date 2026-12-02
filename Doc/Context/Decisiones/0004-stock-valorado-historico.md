# 0004. Guardar el stock valorado por días

- Fecha: 2026-04-28
- Commits: `5c66c32`, `d0f4000`, `e4b1be5`, `db3d69f`
- Estado: vigente

## Contexto

Antes se guardaban el valor del stock a coste y a precio como campos del almacén (`0a3b534`).

## Decisión

Se sustituyeron por la tabla `stock_valorado_historico` (una fila por almacén y día) que rellena el cron `stock-value`.
Se muestra en la pestaña de `EditAlmacen` con filtro de período. Se borraron los campos de la tabla `almacenes`.

## Consecuencias

El histórico solo empieza desde que se instaló el cron. Hay una restricción única por almacén y fecha.
