# Arquitectura

StockAvanzado añade al core un libro de movimientos de stock (`stocks_movimientos`) con saldo acumulado, conteos de
inventario, transferencias entre almacenes, un histórico de stock valorado y avisos de stock mínimo y máximo. No tiene
dependencias de otros plugins (`facturascripts.ini` no declara `require`; `compatible = 'CSVimport'`). Requiere el core
2026.5 y PHP 8.1.

## Cómo es hoy

| Pieza | Archivos | Qué hace |
|---|---|---|
| Modelos | `Model/ConteoStock.php`, `LineaConteoStock.php`, `TransferenciaStock.php`, `LineaTransferenciaStock.php`, `MovimientoStock.php`, `StockValoradoHistorico.php` | Datos del plugin (ver `02-modelo-de-datos.md`) |
| Join models | `Model/Join/StockVariante.php`, `Model/Join/MovimientoProducto.php` | Listados de `ReportStock` y `ReportProducto` |
| Controladores | `Controller/EditConteoStock.php`, `EditTransferenciaStock.php`, `ReportStock.php`, `ApiCountingExecute.php`, `ApiTransferExecute.php` | Fichas de conteo y transferencia (líneas por ajax), informe de stock y API |
| Extensiones de controlador | `Extension/Controller/EditProducto`, `ListProducto`, `EditAlmacen`, `ListAlmacen`, `ReportProducto` | Pestañas de movimientos, conteos y transferencias en productos y almacenes; botones de reconstrucción |
| Extensiones del núcleo de documentos | `Extension/Model/Base/BusinessDocument.php`, `BusinessDocumentLine.php`, `Extension/Lib/BusinessDocumentGenerator.php` | Encolan la reconstrucción de movimientos cuando un documento cambia |
| Extensión de modelo | `Extension/Model/Stock.php` | Limpia los avisos de min/max al volver al rango |
| Lógica | `Lib/StockMovementManager.php`, `StockRebuildManager.php`, `InitialStockMovementManager.php`, `StockValueManager.php`, `StockMinMaxManager.php` | Ver `03-movimientos-y-reconstruccion.md` y `05-cron-workers-api.md` |
| Workers | `Worker/RebuildStockMovements.php`, `RebuildAllStockMovements.php` | Reconstrucción en segundo plano |
| Cron | `Cron.php`, `CronJob/*.php` | Mantenimiento periódico |
| Contratos para mods | `Contract/StockMovementModInterface.php`, `StockRebuildModInterface.php` | Otros plugins generan movimientos propios (`StockMovementManager::addMod()`) o suman stock reservado y pendiente de recibir (`StockRebuildManager::addMod()`) |
| Tablas | `Table/*.xml`, `Extension/Table/stocks.xml` | Estructura; la extensión añade `sa_notification_min/max` a `stocks` |
| Vistas | `XMLView/*.xml`, `View/Edit*StockLines.html.twig`, `Extension/XMLView/*`, `Assets/JS/EditProductoButtons.js` | Listados, líneas de conteo/transferencia, ajuste `stock_rebuild` |

`Init.php` registra las extensiones, las rutas API, los workers, el rol `StockAvanzado`, las dos notificaciones de
correo y migra los datos de la versión 2017 (`transferenciasstock`).

Qué toca del core: `Stock` (cantidad), `Variante`/`Producto` (`stockfis`), líneas y documentos de compra y venta
(pipes `updateStock`, `transfer`, `onDelete`, `saveUpdate`, `cloneLine`), `WorkQueue`, `WorkEvent`, `DocTransformation`, `Cron`,
`EmailNotification`/`MailNotifier`, `Role`/`RoleAccess`, y las rutas de `ApiRoot`.

## Por qué

Los motivos de cada pieza grande están en las decisiones y en `07-evolucion.md`. No hay `Mod/` propio: el plugin
ofrece los contratos `StockMovementModInterface` (movimientos) y `StockRebuildModInterface` (reservado y pendiente de
recibir, ver [0006](Decisiones/0006-mods-del-calculo-de-stock.md)), pero no registra ninguno (`060e07e` indica que los
plugins conocidos solo usan `addMod()`).

## Al cambiarlo

- Usa siempre las clases `FacturaScripts\Dinamic\...` para modelos y libs (`48847a9`).
- Un XMLView, una tabla o una clase nueva exigen reconstruir `Dinamic`.
- Ejecuta los tests de `Test/main/` con los scripts del entorno (PHP 8.1 a 8.5, MySQL y PostgreSQL).
