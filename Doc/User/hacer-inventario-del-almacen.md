Un conteo de stock sirve para hacer el inventario de un almacén: cuentas físicamente los productos, anotas las cantidades en el programa y, al terminar, el stock del almacén se actualiza con lo contado. Puedes hacerlo en varias sesiones, porque el stock no cambia hasta que finalizas el conteo.

## 📝 Crear un conteo

1. Ve al **menú Almacén** → **Almacenes** y abre el almacén del que quieres hacer el inventario.
2. Abre la pestaña **Conteos**.
3. Pulsa el botón **+** para crear un conteo nuevo.

![Pestaña Conteos de un almacén con la pestaña (2) y el botón de crear conteo (3) marcados](../Assets/hacer-inventario-del-almacen/01-conteos-del-almacen.png)

También puedes crearlo desde el listado de almacenes (**menú Almacén** → **Almacenes**, pestaña **Conteos**): en ese caso eliges tú el almacén.

## ✍️ Rellenar los datos del conteo

1. Selecciona el **Almacén** donde vas a ajustar el stock. Si has creado el conteo desde la pestaña **Conteos** de un almacén concreto, el campo viene fijado a ese almacén y no se puede cambiar.
2. En **Observaciones**, anota el motivo del conteo para recordarlo más adelante: «Inventario anual», «Rotura de stock», «Hurtos detectados»...
3. Pulsa **Guardar**.

![Formulario de un conteo nuevo con el almacén, las observaciones y el botón Guardar marcados](../Assets/hacer-inventario-del-almacen/02-nuevo-conteo.png)

Los campos **Desde**, **Hasta**, **Usuario** y **Completado** los rellena el programa: la fecha de inicio, la de fin al terminar, quién hace el conteo y si ya está completado. Al guardar aparece la sección **Líneas**.

## 🗃 Añadir productos al conteo

Hay dos formas de añadir productos:

- **Uno a uno**: escribe o escanea el **Código de barras** (1) o la **Referencia** (2) y pulsa **Añadir** (3). Cada vez que lo haces se suma una unidad; si el producto ya estaba en el conteo, se incrementa su cantidad. Los productos que no controlan stock no se pueden añadir.
- **Precargar** (4): añade de golpe todos los productos que controlan stock.

![Líneas de un conteo con los campos de código de barras y referencia, el botón Añadir y el botón Precargar marcados](../Assets/hacer-inventario-del-almacen/03-anadir-productos.png)

Al pulsar **Precargar** se abre la ventana **Precargar todos los productos**:

1. Elige la **Familia** (1), o **Todos** para incluir todas.
2. Elige con qué cantidad empiezan las líneas: **Inicializar con stock 0** (2) o **Inicializar con el stock actual** (3).
3. Pulsa **Guardar**.

![Ventana Precargar todos los productos con la familia y las dos opciones de cantidad marcadas](../Assets/hacer-inventario-del-almacen/04-precargar-productos.png)

## 🛠 Ajustar las cantidades

Con los productos añadidos, cuenta físicamente el stock del almacén y escribe lo que hay en la columna **Cantidad** de cada línea (1). A su izquierda, el recuadro gris muestra el stock actual que tiene el programa. Pulsa el botón de guardar de la línea para confirmar la cantidad, o la papelera para quitar el producto del conteo.

## ✅ Finalizar el inventario

Cuando termines, pulsa **Actualizar stock** (2). El stock de los productos del conteo se actualiza con las cantidades que has escrito, el conteo queda marcado como **Completado** y ya no se puede modificar. Si te equivocas, haz un nuevo conteo para corregir las cantidades.

![Líneas de un conteo con la columna Cantidad y el botón Actualizar stock marcados](../Assets/hacer-inventario-del-almacen/05-actualizar-stock.png)

⚠️ Un conteo sin líneas no se puede completar.

## Ver también

- [Cómo corregir el stock de un producto](corregir-el-stock-de-un-producto.md)
- [Cómo hacer un inventario valorado](hacer-un-inventario-valorado.md)
- [Cómo usar el informe de stock](usar-el-informe-de-stock.md)
