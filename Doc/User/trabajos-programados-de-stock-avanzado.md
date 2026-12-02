El plugin registra cinco trabajos programados (cron) que mantienen al día los movimientos de stock, la valoración de los almacenes y los avisos. Para que se ejecuten, el cron del programa tiene que estar en funcionamiento.

## 👀 Dónde verlos

Ve al **menú Administrador** → **Logs** y abre la pestaña **Crons** (1). Escribe `StockAvanzado` en el buscador para ver solo los trabajos del plugin. Cada uno muestra su fecha de última ejecución, si se ha realizado y si ha fallado.

![Pestaña Crons de los logs filtrada por el plugin, con la pestaña marcada](../Assets/trabajos-programados-de-stock-avanzado/01-crons-del-plugin.png)

Lo que hace cada trabajo queda anotado en el historial de logs, en el canal con el nombre del trabajo.

⚠️ En instalaciones antiguas puede aparecer además un trabajo llamado `rebuild-movements`. Es de versiones anteriores del plugin y ya no se usa.

## 🛠 fixed-id-product

Corrige los productos mal enlazados.

- Revisa las líneas de presupuestos, pedidos, albaranes y facturas, tanto de compra como de venta.
- Revisa también las líneas de conteos, las líneas de transferencias y los movimientos de stock.
- Si en alguna línea o movimiento el producto no coincide con el de la variante que tiene la misma referencia, lo corrige.

Cada corrección, y cada error al corregir, queda registrado en el log del cron.

**Cuándo se ejecuta:** una vez al mes.

## 📦 initial-stock-movements

Crea el punto de partida de los movimientos de un almacén.

- Busca, en cada almacén, los productos que tienen stock pero ningún movimiento de stock.
- Crea un conteo inicial en cada almacén, con las observaciones «Conteo inicial automático», con esas cantidades, de modo que el stock actual quede respaldado por un movimiento.

**Cuándo se ejecuta:** una sola vez, poco después de instalar el plugin.

## 🔧 movements-rebuild

Reconstruye los movimientos de stock de todos los productos.

- No borra todos los movimientos de golpe: envía a la cola de trabajo la reconstrucción de los productos con actividad de stock (líneas de albaranes o facturas, transferencias, conteos o movimientos), por bloques de 100 productos. Cada producto sustituye los suyos al reconstruirse.
- Si ya hay una reconstrucción completa en curso, no lanza otra.

**Cuándo se ejecuta:** una sola vez, poco después de instalar el plugin. Para repetirlo, mira [cómo reconstruir los movimientos de stock](reconstruir-movimientos-de-stock.md).

## 💰 stock-value

Calcula el valor del stock de cada almacén.

- Guarda una fila por almacén y día en el histórico de stock valorado.
- Calcula el **Coste Total** (cantidad × coste) y el **Precio Total** (cantidad × precio) de los productos con stock.
- Si el almacén ya tiene la fila de ese día, la salta.

**Cuándo se ejecuta:** todos los días a las 00:00. Los resultados se ven en [el inventario valorado](hacer-un-inventario-valorado.md).

## ✉️ stock-min-max

Avisa de los productos que han llegado a sus límites.

- Busca los productos cuyo stock está en el mínimo o por debajo, o en el máximo o por encima, siempre que tengan definidos esos límites.
- Envía un email a todos los usuarios administradores con el listado de esos productos.
- Marca esos stocks como notificados para no repetir el aviso.

**Cuándo se ejecuta:** todos los días a la 01:00.

⚠️ Cada producto se notifica una sola vez. Solo se vuelve a avisar cuando su stock ha vuelto a estar dentro de los límites y después los sobrepasa de nuevo. Más detalles en [avisos de stock mínimo y máximo](avisos-de-stock-minimo-y-maximo.md).

## Ver también

- [Cómo reconstruir los movimientos de stock](reconstruir-movimientos-de-stock.md)
- [Cómo hacer un inventario valorado](hacer-un-inventario-valorado.md)
- [Avisos de stock mínimo y máximo](avisos-de-stock-minimo-y-maximo.md)
