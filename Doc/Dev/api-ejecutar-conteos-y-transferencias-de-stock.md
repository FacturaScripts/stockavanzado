El plugin añade dos endpoints a la API para **ejecutar operaciones de stock pendientes** desde sistemas externos: finalizar un conteo de stock (inventario) y finalizar una transferencia entre almacenes. Ambos reciben una petición **POST**, identifican el registro por su parámetro `code` y aplican la operación sobre el stock. Solo actúan sobre registros que **aún no están completados**.

## 🔑 Autenticación

Las llamadas se autentican con una **API key** enviada en la cabecera `Token` (también se acepta `X-Auth-Token`).

1. Activa la API: en **menú Administrador** → **Panel de control**, pestaña **Por defecto**, apartado **Avanzado**, marca **Activar API**.
2. Crea la clave en la pestaña **API Keys** del mismo panel.
3. Si la clave no tiene acceso total, permite en ella los recursos `counting-execute` y `transfer-execute`.

## 📥 counting-execute: ejecutar un conteo de stock

Finaliza un conteo existente y aplica las cantidades contadas al stock real. Equivale a pulsar **Actualizar stock** en la pantalla del conteo.

- **Ruta**: `/api/3/counting-execute`
- **Método**: `POST`
- **Parámetro**: `code`, el identificador del conteo (`idconteo`).

```bash
curl -X POST "https://TU-DOMINIO/api/3/counting-execute?code=123" \
  -H "Token: TU_API_KEY"
```

Respuesta correcta:

```json
{ "status": "ok", "message": "Counting executed" }
```

## 🔄 transfer-execute: ejecutar una transferencia de stock

Finaliza una transferencia entre almacenes existente: resta el stock del almacén de origen y lo suma al de destino. Equivale a pulsar **Transferir stock** en la pantalla de la transferencia.

- **Ruta**: `/api/3/transfer-execute`
- **Método**: `POST`
- **Parámetro**: `code`, el identificador de la transferencia (`idtrans`).

```bash
curl -X POST "https://TU-DOMINIO/api/3/transfer-execute?code=456" \
  -H "Token: TU_API_KEY"
```

Respuesta correcta:

```json
{ "status": "ok", "message": "Transfer executed" }
```

## ⚠️ Respuestas de error

Los dos endpoints devuelven el mismo formato `{ "status": "error", "message": "..." }` con el código HTTP correspondiente:

| Código HTTP | Situación | `message` |
| --- | --- | --- |
| 405 Method Not Allowed | La petición no es POST | `Method not allowed` |
| 404 Not Found | No existe el conteo o la transferencia con ese `code` | `Counting not found` / `Transfer not found` |
| 400 Bad Request | El registro ya estaba completado | `Counting already completed` / `Transfer already completed` |
| 500 Internal Server Error | Error al aplicar la operación sobre el stock | `Error executing counting` / `Error executing transfer` |

Un error 500 suele deberse a que el conteo o la transferencia no tiene líneas, o a que la transferencia pide más stock del que hay en el almacén de origen.

## 💡 Notas

- Los endpoints solo **ejecutan** operaciones ya creadas: no crean el conteo ni la transferencia. Para crear los registros y sus líneas usa los recursos estándar de la API (`conteostocks`, `lineaconteostocks`, `transferenciastocks` y `lineatransferenciastocks`) o la interfaz web.
- Una vez ejecutado, el registro queda completado y no puede volver a ejecutarse: otra llamada devuelve el error 400.
- Flujo habitual: crear el conteo o la transferencia y sus líneas por API, y después llamar al endpoint correspondiente para aplicarlo al stock.
- El plugin crea el rol `StockAvanzado`, con acceso a las pantallas y endpoints del plugin, para los usuarios que lo necesiten.

## Ver también

- [Cómo hacer inventario del almacén](../User/hacer-inventario-del-almacen.md)
- [Cómo hacer una transferencia de stock entre almacenes](../User/hacer-una-transferencia-de-stock-entre-almacenes.md)
- [Generar movimientos de stock propios desde otro plugin](generar-movimientos-de-stock-desde-otro-plugin.md)
