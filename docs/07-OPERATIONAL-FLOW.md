# Flujo operativo de produccion y venta

1. Se registra cada insumo con su unidad y, si ya se tiene existencia, su cantidad, almacen y costo inicial. Ese costo queda en el kardex y alimenta el costo de las recetas.
2. Una receta tiene un rendimiento base y sus componentes. Al crear una orden, el sistema multiplica cada componente por `cantidad solicitada / rendimiento base`. Por ejemplo, una receta de 300 galletas con 50 kg de harina requiere 25 kg al solicitar 150 galletas.
3. Una receta puede resultar en `Semielaborado / congelado` o en `Producto final listo para vender`. Los semielaborados (masa, topping o galletas congeladas) quedan como stock interno con costo acumulado y pueden ser componentes de una receta posterior.
4. Produccion confirma, inicia y completa la orden. Al confirmar reserva el stock; al completar descuenta exactamente lo consumido, libera lo no usado y recibe el resultado con su costo real ponderado. La merma consume sus componentes, pero no ingresa al stock de resultado.
5. Para una torta se crean recetas de masa congelada y toppings; cada topping (frambuesa, nido, etc.) tiene su propia receta, peso y stock interno. La receta de torta puede registrar el mismo topping en dos lineas con su uso, por ejemplo `relleno: 450 g` y `decoracion: 50 g`, junto con masas y otros ingredientes.
6. Para galletas se registra una receta de galleta congelada por sabor y otra de horneado cuyo componente es esa galleta congelada. POS permite hornear una cantidad concreta (por ejemplo, 40 de 80), descontando solo ese sabor congelado y dejando el producto horneado listo para vender.
7. La entrada a stock de venta sucede al completar la orden de produccion, en el almacen elegido para esa orden. POS descuenta del almacen de su sucursal: si cocina produce en otro almacen, se debe registrar una transferencia antes de vender en caja.
8. La tienda web muestra solo productos finales publicados, con precio y stock disponible. Cada pedido web se identifica como tal y POS lo muestra en un aviso que se actualiza cada 30 segundos.
9. POS emite movimientos de salida del producto terminado; no vuelve a descontar ingredientes. Al anular, emite el movimiento inverso. No se elimina historial.
10. Las ventas de clientes identificados acreditan puntos. El portal cliente permite consultar historial y saldo de fidelizacion.
