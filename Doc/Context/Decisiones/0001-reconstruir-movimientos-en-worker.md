# 0001. Reconstruir los movimientos de cada producto en un worker

- Fecha: 2026-10-06
- Commits: `24739b9`, `3903924`, `060e07e`, `dd20de0`
- Estado: vigente

## Contexto

Al guardar un documento se creaban o actualizaban movimientos y se recalculaba el histórico de saldos varias veces
por línea. Al agrupar documentos esto superaba el tiempo máximo.

## Decisión

Los hooks de documentos y del generador solo encolan `Model.Producto.rebuildStockMovements`. El worker
`RebuildStockMovements` ejecuta `StockMovementManager::rebuild()`, que calcula todos los movimientos del producto en
memoria y los inserta por bloques con saldos acumulados.

## Alternativas

Un saldo provisional con un worker de saldos (`UpdateStockMovements`) se probó en `24739b9` y se retiró en `1ff9066`,
porque el rebuild ya recalcula los saldos.

## Consecuencias

Los movimientos de un documento recién guardado no existen hasta que el worker procesa la cola. Los tests procesan la
cola antes de comprobar. Cualquier lógica nueva de movimientos va dentro de `rebuild()`.
