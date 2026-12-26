El plugin calcula el stock **reservado** de cada producto a partir de los pedidos, albaranes y facturas de cliente, y el stock **pendiente de recibir** a partir de los de proveedor. Si tu plugin reserva stock o espera recibirlo por otra vía (por ejemplo, con los pedidos de una tienda online o las órdenes de producción), puedes sumar tus cantidades a ese cálculo con un **mod**. Necesitas la versión 5 o superior de **StockAvanzado**.

⚠️ No sumes directamente en los campos `reservada` o `pterecibir` del modelo `Stock`: cada vez que se recalcula el stock, esos campos se ponen a cero y se vuelven a calcular, así que tu cantidad se perdería.

## 1. Crear el mod

Un mod es una clase que implementa `FacturaScripts\Plugins\StockAvanzado\Contract\StockRebuildModInterface`, que tiene dos métodos:

```php
public function getPterecibir(string $codalmacen, ?int $idproducto = null): array;
public function getReservada(string $codalmacen, ?int $idproducto = null): array;
```

Cada uno devuelve sus cantidades en el almacén `$codalmacen`, indexadas por la referencia de la variante. Si tu plugin no aporta una de las dos, devuelve un array vacío. `$idproducto` es el producto que se recalcula, o `null` si se recalculan todos.

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin\Lib;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Plugins\StockAvanzado\Contract\StockRebuildModInterface;

class MiStockMod implements StockRebuildModInterface
{
    public function getPterecibir(string $codalmacen, ?int $idproducto = null): array
    {
        // este plugin no tiene cantidades pendientes de recibir
        return [];
    }

    public function getReservada(string $codalmacen, ?int $idproducto = null): array
    {
        $db = new DataBase();
        $sql = 'SELECT r.referencia, SUM(r.cantidad) AS total FROM mi_reservas r'
            . ' JOIN variantes v ON v.referencia = r.referencia'
            . ' WHERE r.codalmacen = ' . $db->var2str($codalmacen);
        if (null !== $idproducto) {
            $sql .= ' AND v.idproducto = ' . $db->var2str($idproducto);
        }

        $quantities = [];
        foreach ($db->select($sql . ' GROUP BY r.referencia') as $row) {
            $quantities[$row['referencia']] = (float)$row['total'];
        }

        return $quantities;
    }
}
```

Ten en cuenta que:

- Las cantidades se **suman** a las de los documentos y a las de otros mods. Si tu reserva acaba generando un pedido, albarán o factura, deja de devolverla o se contará dos veces. Lo mismo ocurre con lo pendiente de recibir y los documentos de compra.
- El mod debe devolver siempre todas sus cantidades vigentes, no solo los cambios.
- Se ignoran las referencias que no existen, las de productos que no controlan stock y, si se recalcula un único producto, las de los demás. La referencia debe ser idéntica a la de la variante, también en mayúsculas y minúsculas.
- Cada método se llama una vez por almacén en cada recálculo: haz una única consulta, como en el ejemplo.
- Si el mod lanza una excepción, el recálculo se revierte y el stock se queda como estaba.

## 2. Registrar el mod

Se registra una sola vez en el `Init.php` de tu plugin. Si **StockAvanzado** es opcional para tu plugin, comprueba antes que está activado y que su versión incluye este contrato:

```php
use FacturaScripts\Core\Plugins;
use FacturaScripts\Dinamic\Lib\StockRebuildManager;
use FacturaScripts\Plugins\StockAvanzado\Contract\StockRebuildModInterface;

public function init(): void
{
    if (Plugins::isEnabled('StockAvanzado') && interface_exists(StockRebuildModInterface::class)) {
        StockRebuildManager::addMod(new Lib\MiStockMod());
    }
}
```

## 3. Pedir que se recalcule el stock

El plugin no sabe cuándo cambian tus cantidades, así que pide el recálculo de cada producto afectado al crear, modificar o eliminar una reserva o una entrada pendiente:

```php
use FacturaScripts\Dinamic\Lib\StockMovementManager;

StockMovementManager::queueProductRebuild($idproducto, true);
```

El segundo parámetro es necesario: sin él, solo se reconstruyen los movimientos y tus cantidades no se actualizan, salvo que la opción **Reconstruir stock tras los movimientos** esté activada. El recálculo se hace en segundo plano.

## Ver también

- [Generar movimientos de stock propios desde otro plugin](generar-movimientos-de-stock-desde-otro-plugin.md)
