# Evolución

Historial leído de principio a fin (385 commits que tocan la carpeta del plugin).

| Etapa | Fechas | Qué cambia |
|---|---|---|
| 1. Movimientos y transferencias | julio-agosto 2020 | Versión inicial, `MovimientoStock`, movimientos al transferir, reconstrucción de stock desde movimientos |
| 2. Conteos | octubre 2020 | Modelos de conteo y líneas, conteo genera movimientos, informe de stock valorado |
| 3. Cron | septiembre-octubre 2021 | La reconstrucción sale de `Init.php` a `Cron.php`; se quita el límite de 300 y de memoria; rol propio |
| 4. Mejoras de informes y conteo | 2022-2023 | Filtros, pestañas de reservado y pendiente de recibir, informe de movimientos, stock valorado a coste y a precio (luego se retiran las pestañas al llegar al core, `864bcc3`) |
| 5. Ajax y tests | 2024-2025 | Conteo y transferencia por ajax, informe de stock, pipes de transferencia, tests y CI |
| 6. Min/max, workers | 2025 | Avisos de mínimo y máximo, rebuild en worker (`ad25f5e`), `StockVariante` en lugar de `StockProducto` (`5895757`) |
| 7. Rol, endurecimiento | marzo-mayo 2026 | Rol `StockAvanzado`, acción de cambio de stock del producto endurecida, validaciones de conteos y transferencias, consolidación de movimientos |
| 8. Rebuild único | octubre-noviembre 2026 | Los hooks síncronos desaparecen: todo pasa por `rebuild()` (decisión 0001), páginas globales, inserción por bloques, nuevas traducciones |
| 9. Casos límite (4.9) | diciembre 2026 | Facturas cuyo estado no mueve stock, limpieza de huérfanos al actualizar, transferencia sin almacén, buscador de referencia con el formato del core |
| 10. Mods del cálculo de stock (4.91) | diciembre 2026 | Otros plugins pueden sumar stock reservado y pendiente de recibir con `StockRebuildModInterface` (decisión 0006) |

Partes abandonadas: worker `UpdateStockMovements` (`1ff9066`), extensión de CSVimport `ManualTemplates\Products`
(`6becb28`), botones de reconstruir de `ListAlmacen` (`8442945`), código síncrono de movimientos (`060e07e`).
