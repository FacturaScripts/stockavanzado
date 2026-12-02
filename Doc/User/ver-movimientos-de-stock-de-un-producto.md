El plugin guarda un histórico con cada entrada y salida de stock: las que producen los albaranes y facturas de compra y de venta, las transferencias entre almacenes y los conteos de inventario. Puedes consultarlo por producto, por almacén o de todos los almacenes a la vez, y desde cada movimiento abrir el documento que lo originó.

## 📦 Ver los movimientos de un producto

1. Ve al **menú Almacén** → **Productos**.

![Menú Almacén abierto con la opción Productos marcada](../Assets/ver-movimientos-de-stock-de-un-producto/01-menu-almacen-productos.png)

2. Abre el producto que quieres revisar.
3. Pulsa la pestaña **Movimientos** (1).

![Ficha de un producto con la pestaña Movimientos marcada y la lista de movimientos](../Assets/ver-movimientos-de-stock-de-un-producto/02-pestana-movimientos-del-producto.png)

Cada fila es un movimiento y muestra el **Almacén** (solo si tienes más de uno), el **Documento** que lo originó, la **Referencia**, la **Cantidad** que entra o sale, el **Stock** que queda en el almacén después del movimiento, la **Fecha** y la **Hora**. El color de la fila indica el tipo:

- **Verde**: entrada de stock (cantidad positiva).
- **Rojo**: salida de stock (cantidad negativa).
- **Amarillo**: conteo de inventario.

Haz clic en una fila para abrir el albarán, la factura, la transferencia o el conteo que generó el movimiento.

⚠️ La pestaña **Movimientos** solo aparece cuando el producto ya tiene al menos un movimiento. Los movimientos se generan en segundo plano unos instantes después de guardar el documento, así que en un producto recién usado puede tardar un poco en aparecer.

## 🔎 Filtrar los movimientos

Pulsa **Filtros** para acotar la lista. Puedes filtrar por **Referencia** (si el producto tiene varias variantes), por **Cantidad** (mayor o igual, menor o igual), por **Fecha** y, si trabajas con varios almacenes, por **Almacén**. El buscador encuentra movimientos por el texto del documento o por la referencia, y puedes ordenar por **Fecha** o por **Cantidad**.

![Filtros de la pestaña Movimientos desplegados](../Assets/ver-movimientos-de-stock-de-un-producto/03-filtros-de-movimientos.png)

## 🏭 Ver los movimientos de un almacén

1. Ve al **menú Almacén** → **Almacenes** y abre el almacén.
2. Pulsa la pestaña **Movimientos** (1).

![Pestaña Movimientos de un almacén con los movimientos de todos sus productos](../Assets/ver-movimientos-de-stock-de-un-producto/04-movimientos-del-almacen.png)

Aquí ves los movimientos de todos los productos del almacén, con el mismo código de colores, y además la columna **Producto**, que abre la ficha del producto al hacer clic.

## 🌍 Ver los movimientos de todos los almacenes

En **menú Almacén** → **Almacenes**, la pestaña **Movimientos** del listado reúne los movimientos de todos los almacenes. Si tienes varios, puedes filtrar por **Almacén**, por **Fecha** y por **Cantidad**. También los encuentras en la pestaña **Movimientos** del informe de stock.

## Ver también

- [Cómo reconstruir los movimientos de stock](reconstruir-movimientos-de-stock.md)
- [Cómo usar el informe de stock](usar-el-informe-de-stock.md)
- [Cómo hacer inventario del almacén](hacer-inventario-del-almacen.md)
