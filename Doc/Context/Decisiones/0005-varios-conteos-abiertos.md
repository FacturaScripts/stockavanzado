# 0005. Permitir varios conteos abiertos en el mismo almacén

- Fecha: 2026-05-26
- Commits: `13a4fba`
- Estado: vigente

## Contexto

Existía una restricción que impedía crear un conteo si había otro abierto en el mismo almacén.

## Decisión

Se eliminó. Sigue vigente que la fecha de inicio no puede ser anterior al último conteo completado del almacén
(`ConteoStock::testDate()`).

## Consecuencias

Dos conteos abiertos pueden completarse en cualquier orden; cada uno fija el saldo en su fecha.
