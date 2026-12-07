<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {

    $cliente_id = $_REQUEST['cliente_id'];
    $descuento = $_REQUEST['descuento'];
    $forma_pago = $_REQUEST['forma_pago'];

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    // EMPLEADO: el usuario logueado
    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_empleado FROM empleados WHERE username = '$usuario'"));

    // CAJA ABIERTA
    $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno FROM turno_caja WHERE estado = 'ABIERTO' ORDER BY id_turno DESC LIMIT 1"));

    // CLIENTE
    $cliente = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_cliente FROM clientes WHERE id_cliente = '$cliente_id'"));

    // VALIDACIONES
    $error = '';
    if (!$caja) {
        $error = 'No hay caja abierta.';
    } elseif (!$empleado) {
        $error = 'No se encontró el empleado.';
    } elseif (!$cliente) {
        $error = 'Elegí un cliente.';
    } elseif ($forma_pago != 'efectivo' && $forma_pago != 'tarjeta' && $forma_pago != 'transferencia') {
        $error = 'Elegí la forma de pago.';
    } elseif ($descuento == '' || $descuento < 0 || $descuento > 100) {
        $error = 'El descuento va de 0 a 100.';
    } elseif (!isset($_REQUEST['productos'])) {
        $error = 'Agregá al menos un producto.';
    }

    // PRODUCTOS: el precio se toma de la base, no del formulario
    $detalle = [];
    $subtotal = 0;
    if ($error == '') {
        foreach ($_REQUEST['productos'] as $key => $producto_id) {
            $cantidad = $_REQUEST['cantidades'][$key];
            $producto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_producto, precio FROM productos WHERE id_producto = '$producto_id' AND baja = 1"));
            if (!$producto) {
                $error = 'Hay un producto que no está disponible.';
            } elseif ($cantidad == '' || $cantidad < 1) {
                $error = 'La cantidad tiene que ser 1 o más.';
            } else {
                $detalle[] = ['producto_id' => $producto['id_producto'], 'cantidad' => $cantidad, 'precio' => $producto['precio']];
                $subtotal += $cantidad * $producto['precio'];
            }
        }
    }

    if ($error == '') {
        // CÁLCULOS
        $total = round($subtotal - ($subtotal * $descuento / 100), 2);
        $empleado_id = $empleado['id_empleado'];
        $turno_caja_id = $caja['id_turno'];

        // TRANSACCIÓN: se guarda la venta con todo su detalle, o nada
        mysqli_query($conex, "START TRANSACTION");

        // VENTA (número, fecha, usuario, caja y estado automáticos)
        $ok = mysqli_query($conex,"INSERT INTO ventas (cliente_id, empleado_id, turno_caja_id, subtotal, descuento, total, forma_pago, fecha, estado_venta)
        VALUES ('$cliente_id', '$empleado_id', '$turno_caja_id', '$subtotal', '$descuento', '$total', '$forma_pago', NOW(), 'Confirmado')");
        $ventas_id = mysqli_insert_id($conex);

        // DETALLE
        foreach ($detalle as $item) {
            if ($ok) {
                $ok = mysqli_query($conex, "INSERT INTO detalle_venta (venta_id, producto_id, cantidad, precio_unitario)
                VALUES ('$ventas_id','" . $item['producto_id'] . "','" . $item['cantidad'] . "','" . $item['precio'] . "')");
            }
        }

        if ($ok) {
            mysqli_query($conex, "COMMIT");
            // AVISO: ¿es una venta de monto inusual?
            require_once __DIR__ . '/notificaciones.php';
            revisarVentaInusual($conex, $ventas_id);
        } else {
            $error = 'No se pudo guardar la venta.';
            mysqli_query($conex, "ROLLBACK");
        }
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Venta - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <?php if ($error == '') { ?>
                <h2>Venta N° <?php echo $ventas_id; ?> registrada</h2>
                <p style="text-align: center">Total: $<?php echo number_format($total, 2, ',', '.'); ?></p>
                <div class="resultado-acciones">
                    <a class="button" href="ventas_alta.php">Nueva Venta</a>
                    <a class="button button-outline" href="ventas_pdf.php?id_venta=<?php echo $ventas_id; ?>" target="_blank">Comprobante</a>
                    <a class="button button-outline" href="ventas_panel.php">Ventas</a>
                </div>
            <?php } else { ?>
                <h2>No se pudo registrar la venta</h2>
                <p style="text-align: center"><?php echo $error; ?></p>
                <div class="resultado-acciones">
                    <a class="button button-outline" href="ventas_alta.php">Volver</a>
                </div>
            <?php } ?>
        </main>
        <?php include("footer.php"); ?>
    </body>
    </html>
    <?php
}
?>
