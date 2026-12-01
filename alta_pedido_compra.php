<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $proveedor_id = $_REQUEST['id_proveedor'];
    $materia_prima_id = $_REQUEST['id_materia_prima'];
    $cantidad = $_REQUEST['cantidad'];

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    // USUARIO LOGUEADO
    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_empleado FROM empleados WHERE username = '$usuario'"));

    // CAJA ABIERTA (la compra se paga con esta caja)
    $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno, monto_inicial FROM turno_caja WHERE estado = 'ABIERTO' ORDER BY id_turno DESC LIMIT 1"));

    // PROVEEDOR Y MATERIA PRIMA (precio y marca salen de la base)
    $proveedor = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM proveedor WHERE id_proveedor = '$proveedor_id'"));
    $materia = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_materia_prima, nombre_mp, precio, marca_id, nombre_marca
        FROM materia_prima
        INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
        WHERE id_materia_prima = '$materia_prima_id'"));

    $error = '';
    if (!$caja) {
        $error = 'No hay caja abierta.';
    } elseif (!$empleado) {
        $error = 'No se encontró el empleado.';
    } elseif (!$proveedor) {
        $error = 'Elegí un proveedor.';
    } elseif (!$materia) {
        $error = 'Elegí un producto.';
    } elseif ($cantidad == '' || $cantidad < 1) {
        $error = 'La cantidad tiene que ser 1 o más.';
    } else {
        // CÁLCULOS
        $precio = $materia['precio'];
        $total = $cantidad * $precio;
        $marca_pc = $materia['nombre_marca'];
        $marca_id = $materia['marca_id'];
        $turno_id = $caja['id_turno'];
        $empleado_id = $empleado['id_empleado'];

        // EFECTIVO DISPONIBLE EN LA CAJA
        $efectivo = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
            (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$turno_id' AND estado_venta <> 'Anulado' AND forma_pago = 'efectivo') AS ventas,
            (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE turno_id = '$turno_id' AND estado_compra <> 'Anulado') AS compras,
            (SELECT IFNULL(SUM(monto), 0) FROM gastos_administrativos WHERE turno_id = '$turno_id') AS gastos"));
        $disponible = $caja['monto_inicial'] + $efectivo['ventas'] - $efectivo['compras'] - $efectivo['gastos'];

        if ($total > $disponible) {
            $error = 'No alcanza el efectivo de la caja ($' . number_format($disponible, 2, ',', '.') . ').';
        }
    }

    if ($error == '') {
        // TRANSACCIÓN: compra y stock juntos, o nada
        mysqli_query($conex, "START TRANSACTION");

        // COMPRA (número, fecha, usuario, caja y estado automáticos)
        $ok = mysqli_query($conex, "INSERT INTO pedido_compra (proveedor_id, materia_prima_id, marca_pc, cantidad, precio, total, turno_id, fecha, empleado_id, estado_compra)
        VALUE ('$proveedor_id','$materia_prima_id','$marca_pc','$cantidad','$precio','$total','$turno_id', NOW(),'$empleado_id','Confirmado')");
        $id_pedido = mysqli_insert_id($conex);

        // SUMAR AL STOCK DEL INVENTARIO
        if ($ok) {
            $inventario = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_inventario FROM inventario
                WHERE materia_prima_id = '$materia_prima_id' AND marca_id = '$marca_id' AND baja = 1 ORDER BY id_inventario DESC LIMIT 1"));
            if ($inventario) {
                $id_inventario = $inventario['id_inventario'];
                $ok = mysqli_query($conex, "UPDATE inventario SET cantidad_ingreso_mp = cantidad_ingreso_mp + '$cantidad',
                    stock_total = stock_total + '$cantidad', fecha_modi = NOW()
                    WHERE id_inventario = '$id_inventario'");
            } else {
                $ok = mysqli_query($conex, "INSERT INTO inventario (materia_prima_id, marca_id, cantidad_ingreso_mp, cantidad_salida_mp, stock_total, fecha_modi, baja)
                VALUE ('$materia_prima_id','$marca_id','$cantidad', 0,'$cantidad', NOW(), 1)");
            }
        }

        if ($ok) {
            mysqli_query($conex, "COMMIT");
        } else {
            $error = 'No se pudo guardar la compra. ' . mysqli_error($conex);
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
        <title>Compra - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <?php if ($error == '') { ?>
                <h2>Compra N° <?php echo $id_pedido; ?> registrada</h2>
                <p style="text-align: center">
                    <?php echo $cantidad . ' x ' . $materia['nombre_mp'] . ' - ' . $marca_pc; ?><br>
                    Proveedor: <?php echo $proveedor['nombre'] . ' ' . $proveedor['apellido']; ?><br>
                    Total: $<?php echo number_format($total, 2, ',', '.'); ?> - Caja N° <?php echo $turno_id; ?>
                </p>
            <?php } else { ?>
                <h2>No se pudo registrar la compra</h2>
                <p style="text-align: center"><?php echo $error; ?></p>
            <?php } ?>
            <div class="resultado-acciones">
                <?php if ($error == '') { ?>
                    <a class="button button-outline" href="pedido_compra_pdf.php?id_pedido_compra=<?php echo $id_pedido; ?>" target="_blank">Comprobante</a>
                <?php } ?>
                <a class="button" href="pedido_compra_panel.php">Continuar</a>
            </div>
        </main>
        <?php include("footer.php"); ?>
    </body>
    </html>
    <?php
}
?>
