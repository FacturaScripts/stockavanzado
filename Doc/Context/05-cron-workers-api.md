# Cron, workers, notificaciones y stock valorado

## Cómo es hoy

| Tarea | Clase | Cuándo | Qué hace |
|---|---|---|---|
| `fixed-id-product` | `CronJob/FixedIdProduct` | cada mes | Corrige `idproducto` en líneas de documentos, conteos, transferencias y movimientos tomando el de la variante |
| `initial-stock-movements` | `CronJob/InitialStockMovement` | cada 99 años (una vez) | Conteo inicial para stock sin movimientos |
| `movements-rebuild` | `CronJob/StockMovement` | cada 99 años (una vez) | Lanza la reconstrucción global por páginas |
| `stock-value` | `CronJob/StockValue` | cada día a las 0 h | Guarda en `stock_valorado_historico` el coste y precio valorados de cada almacén (salta si ya hay fila del día) |
| `stock-min-max` | `CronJob/StockMinMax` | cada día a la 1 h | Avisa por correo a los usuarios admin de los stocks que alcanzan mínimo o máximo y marca `sa_notification_*` |

Todos usan `withoutOverlapping()` (`Cron.php`). El período de "99 años" es el truco para ejecutar el proceso una sola
vez (`c2f93bb`).

- Notificaciones: `Init::updateEmailNotifications()` crea las `EmailNotification` `stock_min` y `stock_max`.
  `Extension/Model/Stock.php` pone a `NULL` el aviso cuando la cantidad vuelve al rango, para que se pueda avisar de
  nuevo.
- Workers (`Init.php`): `Model.Producto.rebuildStockMovements` y el alias `Model.Producto.updateStockMovements` van a
  `RebuildStockMovements`; `StockAvanzado.rebuildAllStockMovements` va a `RebuildAllStockMovements`.
- `ListStockValoradoHistorico` (pestaña en `EditAlmacen`) no es pulsable: no existe ficha de histórico.

## Por qué

- Las tareas pasaron del `Init` al `Cron` en 2021 para no cargar la instalación (`3252e8d`, `35874c8`).
- Las notificaciones de mínimo y máximo se añadieron en `d4283ac`; el stock valorado diario en `d0f4000`.

## Al cambiarlo

- Los avisos de mínimo y máximo necesitan configuración de correo en el core.
- La reconstrucción global depende de que el cron del servidor esté en marcha y de que el worker procese la cola.
