Una transferencia mueve stock de un almacén a otro de la misma empresa: el programa resta las unidades del almacén de origen y las suma al de destino, y deja registrado el movimiento en los dos. Hasta que la ejecutas, el stock no cambia, así que puedes preparar la transferencia con calma.

## 🚚 Crear la transferencia

1. Ve al **menú Almacén** → **Almacenes** y abre la pestaña **Transferencias** (1).
2. Pulsa **Nuevo** (2).

![Pestaña Transferencias del listado de almacenes con la pestaña y el botón Nuevo marcados](../Assets/hacer-una-transferencia-de-stock-entre-almacenes/01-transferencias.png)

Después rellena el formulario:

1. Selecciona el **Almacén de orígen**, de donde sale el stock.
2. Selecciona el **Almacén de destino**, donde entra. Deben ser distintos y pertenecer a la misma empresa.
3. Pulsa **Guardar**.

![Formulario de una transferencia nueva con los almacenes de origen y destino y el botón Guardar marcados](../Assets/hacer-una-transferencia-de-stock-entre-almacenes/02-nueva-transferencia.png)

La **Fecha** viene rellenada con el momento actual (no puede ser futura), el **Usuario** es quien crea la transferencia y la casilla **Completado** se marca sola cuando ejecutas la transferencia. Al guardar aparece la sección **Líneas**.

## 🗃 Añadir los productos

Hay dos formas de añadir productos a la transferencia:

- **Uno a uno**: escribe o escanea el **Código de barras** (1) o la **Referencia** (2) y pulsa **Añadir**. Cada vez se suma una unidad; si el producto ya estaba, se incrementa su cantidad. En cada línea, el recuadro gris muestra el stock actual del almacén de origen y a su lado puedes escribir la cantidad a transferir. Pulsa el botón de guardar de la línea para confirmarla.
- **Precargar** (3): añade de golpe los productos que tienen stock en el almacén de origen.

![Líneas de una transferencia con los campos de código de barras y referencia, el botón Precargar y el botón Transferir stock marcados](../Assets/hacer-una-transferencia-de-stock-entre-almacenes/03-lineas-de-la-transferencia.png)

Al pulsar **Precargar** se abre la ventana **Precargar todos los productos**:

1. Elige la **Familia** (1), o **Todos** para incluir todas.
2. Elige la cantidad inicial de cada línea: **Empieza con el stock a uno** (2), para empezar con una unidad de cada producto, o **Inicializar con el stock actual** (3), para transferir todo el stock que haya en el origen.
3. Pulsa **Guardar**.

![Ventana Precargar todos los productos de una transferencia con la familia y las dos opciones de cantidad marcadas](../Assets/hacer-una-transferencia-de-stock-entre-almacenes/04-precargar-productos.png)

## ⚙️ Aplicar los cambios

Cuando hayas introducido todos los productos y cantidades, pulsa **Transferir stock** (4). El programa comprueba que el almacén de origen tiene stock suficiente de cada línea. Si alguna supera lo que hay, te avisa con «No hay suficiente stock de» y la referencia, y no transfiere nada; ajusta la cantidad y vuelve a pulsar el botón. Si todo es correcto, se resta el stock del origen, se suma al destino y la transferencia queda **Completada**: ya no se puede modificar.

⚠️ Los productos que no controlan stock no se pueden transferir.

## Ver también

- [Cómo ver los movimientos de stock de un producto](ver-movimientos-de-stock-de-un-producto.md)
- [Cómo usar el informe de stock](usar-el-informe-de-stock.md)
- [Cómo hacer inventario del almacén](hacer-inventario-del-almacen.md)
