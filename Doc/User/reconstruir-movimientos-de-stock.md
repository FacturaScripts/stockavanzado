A veces la cantidad de stock que ves en la ficha de un producto o en un almacén **no coincide** con la suma de sus movimientos. El plugin incluye herramientas para volver a generar los movimientos a partir de tus documentos (albaranes y facturas de compra y de venta, transferencias y conteos) y dejar el stock cuadrado.

## 🤔 ¿Por qué se produce un descuadre?

El plugin mantiene un histórico de movimientos que se calcula a partir de tus documentos. La cantidad de stock debería coincidir con el saldo de esos movimientos. Pueden aparecer diferencias por varios motivos:

- Importaciones masivas de datos sin revisar las cantidades.
- Activar y desactivar plugins relacionados con el stock mientras se procesaban documentos.
- Errores corregidos en versiones antiguas del plugin. **Actualizar el plugin evita nuevos descuadres, pero no repara los datos que ya estaban mal**: para eso hay que reconstruir los movimientos.

## 🔧 Reconstruir los movimientos de todos los productos

El plugin trae un trabajo programado (cron) llamado `movements-rebuild` que vuelve a generar los movimientos de todos los productos. No borra los movimientos de golpe: cada producto sustituye los suyos al reconstruirse, dentro de una transacción, así que ninguno se queda sin movimientos si algo falla. Este trabajo se ejecuta una sola vez, poco después de instalar el plugin; para lanzarlo de nuevo basta con eliminarlo y dejar que el cron lo vuelva a crear.

1. Comprueba que tienes el plugin actualizado a la última versión y el **cron en funcionamiento**. Si la pestaña **Crons** está vacía, el cron no se ha ejecutado nunca.
2. Ve al **menú Administrador** → **Logs**.
3. Abre la pestaña **Crons**.
4. Busca el trabajo `movements-rebuild` y **elimínalo**.

![Pestaña Crons de los logs filtrada por el trabajo movements-rebuild, con la pestaña (3) y el trabajo (4) marcados](../Assets/reconstruir-movimientos-de-stock/01-trabajo-movements-rebuild.png)

No tienes que hacer nada más: en la siguiente ejecución del cron, el trabajo se vuelve a crear y empieza a reconstruir los movimientos.

El proceso trabaja en segundo plano mediante la cola de trabajos: recorre los productos por bloques de 100 y solo reconstruye los que tienen líneas de albaranes o facturas, transferencias, conteos o movimientos. En instalaciones con muchos productos puede tardar un rato; deja que el cron siga ejecutándose hasta el final. Si ya hay una reconstrucción completa en curso, no se lanza otra.

⚠️ En instalaciones antiguas puede aparecer también un trabajo llamado `rebuild-movements`. Es de versiones anteriores del plugin y ya no se usa: el que hay que eliminar es `movements-rebuild`.

## 🧰 Reconstruir un solo producto

Si solo necesitas cuadrar un producto, no hace falta reconstruir toda la instalación. Cuando el programa está en **modo depuración** y entras como **administrador**, la pestaña **Movimientos** de la ficha del producto muestra dos botones:

- **Reconstruir movimientos** (1): regenera los movimientos de ese producto. La página se recarga sola hasta que termina. Si el producto aún tiene una reconstrucción pendiente, por ejemplo porque acabas de guardar un documento, el programa te pide que esperes a que termine.
- **Reconstruir stock** (2): recalcula la cantidad de stock del producto a partir de sus movimientos. También recalcula el stock **reservado** y el **pendiente de recibir**, con los documentos pendientes y con lo que añadan otros plugins compatibles.

![Pestaña Movimientos de un producto con los botones Reconstruir movimientos y Reconstruir stock marcados](../Assets/reconstruir-movimientos-de-stock/02-botones-reconstruir.png)

Si no ves estos botones, es porque el modo depuración está desactivado o no has entrado como administrador.

En el listado de productos (**menú Almacén** → **Productos**, pestaña **Stock**) también hay un botón **Reconstruir stock** con el modo depuración activo: hace el mismo recálculo en los productos que muestra el listado, uno a uno, respetando los filtros que hayas aplicado.

## ⚙️ Recalcular también la cantidad de stock

En la mayoría de los casos la cantidad de stock real es correcta y el descuadre está solo en el histórico, así que **reconstruir los movimientos es suficiente**: regenera el histórico sin tocar la cantidad de stock.

Si tu cantidad de stock también está mal, puedes activar la casilla **Reconstruir stock tras los movimientos**, en el **menú Administrador** → **Panel de control**, pestaña **Por defecto**, apartado **Productos**. Con ella activa, cada vez que se regeneran los movimientos de un producto se sustituye su cantidad de stock por el saldo calculado y se recalculan el stock reservado y el pendiente de recibir.

![Casilla Reconstruir stock tras los movimientos en el apartado Productos del panel de control](../Assets/reconstruir-movimientos-de-stock/03-ajuste-reconstruir-stock.png)

⚠️ **Úsala con cuidado.** Los movimientos de un producto se regeneran cada vez que se guarda un documento, una transferencia o un conteo que lo incluye, así que con la casilla activada el stock se recalcula también en cada uno de esos guardados. Si tu cantidad de stock real ya es correcta, no la actives: podrías sustituir un dato bueno por otro calculado a partir de movimientos que todavía no están cuadrados.

## 💡 Buenas prácticas para evitar descuadres

- La cantidad de la pestaña **Stock** de la ficha del producto no se puede editar a mano. Para corregirla usa el botón **Nueva cantidad**, que deja registrado el cambio.
- Haz los ajustes, mermas y regularizaciones mediante conteos de stock, para que quede el movimiento correspondiente.

## Ver también

- [Cómo ver los movimientos de stock de un producto](ver-movimientos-de-stock-de-un-producto.md)
- [Cómo corregir el stock de un producto](corregir-el-stock-de-un-producto.md)
- [Cómo hacer inventario del almacén](hacer-inventario-del-almacen.md)
- [Trabajos programados de Stock Avanzado](trabajos-programados-de-stock-avanzado.md)
