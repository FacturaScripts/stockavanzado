El plugin puede avisarte por email cuando el stock de un producto llega al mínimo o al máximo que has definido para un almacén. Es útil para reponer a tiempo y para detectar excesos de existencias sin tener que revisar el inventario a mano.

## ⚙️ Antes de empezar

- Define el stock mínimo y máximo de los productos que quieres vigilar (ver más abajo).
- Comprueba que el **cron** está en funcionamiento: los avisos los envía un trabajo programado.
- Comprueba que el programa tiene configurado el envío de correo y que los usuarios administradores tienen un email en su perfil, porque son quienes reciben los avisos.

## 📉 Definir el stock mínimo y máximo

1. Ve al **menú Almacén** → **Productos** y abre el producto.
2. Abre la pestaña **Stock**. Verás una fila por cada almacén.
3. Escribe el **Stock mín.** (1) y el **Stock máx.** (2) del almacén.
4. Pulsa **Guardar**.

![Pestaña Stock de un producto con los campos Stock mín. y Stock máx. marcados](../Assets/avisos-de-stock-minimo-y-maximo/01-stock-minimo-y-maximo.png)

Cada almacén tiene sus propios límites. Si dejas un límite a 0, ese aviso no se envía.

## ✉️ Cómo funcionan los avisos

Todos los días a la 01:00 el programa busca los stocks que han llegado a sus límites:

- **Stock mínimo**: productos con una cantidad igual o inferior al mínimo.
- **Stock máximo**: productos con una cantidad igual o superior al máximo.

Si encuentra alguno, envía un email a todos los usuarios administradores con el listado de referencias, agrupadas por almacén. Los asuntos son **Stock mínimo alcanzado** y **Stock máximo alcanzado**.

## 🔁 Cada producto se avisa una sola vez

Para no repetir el mismo aviso cada día, el programa marca el stock como notificado en cuanto se envía. Solo volverá a avisar cuando la cantidad vuelva a quedar dentro de los límites y después los sobrepase de nuevo: por ejemplo, si repones un producto por encima del mínimo y más adelante vuelve a bajar hasta él.

## 🔎 Ver los productos bajo mínimos en cualquier momento

Sin esperar al aviso, el informe de stock tiene un filtro **Bajo mínimos** y otro **En exceso** que listan al instante los productos que están fuera de sus límites.

## Ver también

- [Cómo usar el informe de stock](usar-el-informe-de-stock.md)
- [Trabajos programados de Stock Avanzado](trabajos-programados-de-stock-avanzado.md)
