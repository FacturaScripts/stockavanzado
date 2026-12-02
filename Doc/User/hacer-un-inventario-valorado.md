El inventario valorado consiste en contar las existencias de un almacén y calcular cuánto valen. El plugin guarda cada día el valor del stock de cada almacén, a coste y a precio de venta, así que puedes ver cómo evoluciona con el tiempo y detectar desviaciones: pérdidas, errores de inventario o productos que se acumulan sin salida.

## ⚙️ Antes de empezar

- Comprueba que el plugin **StockAvanzado** está activado (**menú Administrador** → **Plugins**).
- Comprueba que tienes el **cron en funcionamiento**. El valor se calcula con un trabajo programado, por lo que sin cron no se genera ningún dato.

## 📊 Ver el stock valorado de un almacén

1. Ve al **menú Almacén** → **Almacenes** y abre el almacén.
2. Abre la pestaña **Histórico Stock valorado** (1).

![Pestaña Histórico Stock valorado de un almacén con una fila por día](../Assets/hacer-un-inventario-valorado/01-historico-stock-valorado.png)

Verás una fila por cada día, con estos campos:

- **Fecha**: el día al que corresponde la valoración.
- **Coste Total**: valor del stock a precio de coste.
- **Precio Total**: valor del stock a precio de venta.

Puedes filtrar por **Fecha** para ver un periodo concreto. El histórico es de solo lectura: no se pueden crear ni borrar filas a mano.

### 📦 Stock valorado a coste

Es la suma del coste de todo lo que hay en el almacén. Si tienes 2 unidades de un producto con coste de 5 €, ese producto aporta 10 € al **Coste Total**. La operación se repite con todos los productos del almacén que tienen stock.

### 💲 Stock valorado a precio

Es la suma del precio de venta de todo lo que hay en el almacén. Si tienes 3 unidades de un producto con precio de 10 €, ese producto aporta 30 € al **Precio Total**.

## 🕛 Cuándo se calcula

El trabajo programado `stock-value` se ejecuta una vez al día, a las 00:00, y guarda una fila por almacén con los valores de ese momento. Solo cuenta los productos con stock mayor que cero, y usa el precio de coste y el precio de venta que tiene cada variante en ese momento. Si ya existe la fila de un almacén para ese día, no se recalcula.

## 🔁 Rehacer el inventario

Si el stock del almacén está desactualizado y la valoración no te sirve, [haz un nuevo inventario del almacén](hacer-inventario-del-almacen.md) desde la pestaña **Conteos**: la valoración del día siguiente ya reflejará las cantidades corregidas.

## Ver también

- [Cómo hacer inventario del almacén](hacer-inventario-del-almacen.md)
- [Cómo usar el informe de stock](usar-el-informe-de-stock.md)
- [Trabajos programados de Stock Avanzado](trabajos-programados-de-stock-avanzado.md)
