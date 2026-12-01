<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $descripcion = $_REQUEST['descripcion'];
    $categoria_gasto_id = $_REQUEST['categoria_gasto_id'];
    $monto = $_REQUEST['monto'];

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    // CAJA ABIERTA Y USUARIO LOGUEADO
    $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno, monto_inicial FROM turno_caja WHERE estado = 'ABIERTO' ORDER BY id_turno DESC LIMIT 1"));
    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $row_empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));
    $categoria = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre_categoria FROM categoria_gasto WHERE id_categoria_gasto = '$categoria_gasto_id'"));

    $error = '';
    if (!$caja) {
        $error = 'No hay caja abierta.';
    } elseif (!$categoria) {
        $error = 'Elegí una categoría.';
    } elseif ($descripcion == '') {
        $error = 'Escribí la descripción.';
    } elseif ($monto == '' || $monto <= 0) {
        $error = 'El monto tiene que ser mayor a 0.';
    } else {
        $turno_id = $caja['id_turno'];

        // EFECTIVO DISPONIBLE EN LA CAJA
        $efectivo = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
            (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$turno_id' AND estado_venta <> 'Anulado' AND forma_pago = 'efectivo') AS ventas,
            (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE turno_id = '$turno_id' AND estado_compra <> 'Anulado' AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Compra #', pedido_compra.id_pedido_compra))) AS compras,
            (SELECT IFNULL(SUM(monto), 0) FROM gastos_administrativos WHERE turno_id = '$turno_id') AS gastos"));
        $disponible = $caja['monto_inicial'] + $efectivo['ventas'] - $efectivo['compras'] - $efectivo['gastos'];

        if ($monto > $disponible) {
            $error = 'No alcanza el efectivo de la caja ($' . number_format($disponible, 2, ',', '.') . ').';
        }
    }

    if ($error == '') {
        $empleado = $row_empleado['nombre'] . ' ' . $row_empleado['apellido'];

        // GUARDAR EL GASTO (fecha, caja y empleado automáticos)
        $resultado_alta = mysqli_query($conex, "INSERT INTO gastos_administrativos (turno_id, categoria_gasto_id, descripcion, monto, empleado, fecha, baja)
        VALUE ('$turno_id','$categoria_gasto_id','$descripcion','$monto','$empleado', NOW(), 1)")
        or die ("problema en la consulta: " . mysqli_error($conex));
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Gasto - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <?php if ($error == '') { ?>
                <h2>Gasto registrado</h2>
                <p style="text-align: center">
                    <?php echo $descripcion . ' - ' . $categoria['nombre_categoria']; ?><br>
                    $<?php echo number_format($monto, 2, ',', '.'); ?> - Caja N° <?php echo $turno_id; ?>
                </p>
            <?php } else { ?>
                <h2>No se pudo registrar el gasto</h2>
                <p style="text-align: center"><?php echo $error; ?></p>
            <?php } ?>
            <div class="resultado-acciones">
                <a class="button" href="gastos_administrativos_panel.php">Continuar</a>
            </div>
        </main>
        <?php include("footer.php"); ?>
    </body>
    </html>
    <?php
}
?>
