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

    // CAJA DE REFERENCIA: la abierta o, si no hay, la última (el gasto se paga con el capital total, no con la caja)
    $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno FROM turno_caja ORDER BY (estado = 'ABIERTO') DESC, id_turno DESC LIMIT 1"));

    // USUARIO LOGUEADO
    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $row_empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));

    // CATEGORIA ELEGIDA EN EL BUSCADOR
    $categoria_gasto_id = mysqli_real_escape_string($conex, $categoria_gasto_id);
    $categoria = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_categoria_gasto, nombre_categoria FROM categoria_gasto WHERE id_categoria_gasto = '$categoria_gasto_id'"));

    // CAPITAL TOTAL
    $capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) - IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total
        FROM registros_financieros"));

    $error = '';
    if (!$caja) {
        $error = 'No hay ninguna caja registrada.';
    } elseif (!$categoria) {
        $error = 'Elegí una categoría de la lista.';
    } elseif ($descripcion == '') {
        $error = 'Escribí la descripción.';
    } elseif ($monto == '' || $monto <= 0) {
        $error = 'El monto tiene que ser mayor a 0.';
    } elseif ($monto > $capital['total']) {
        $error = 'No alcanza el capital total ($' . number_format($capital['total'], 2, ',', '.') . ').';
    }

    if ($error == '') {
        $turno_id = $caja['id_turno'];
        $categoria_gasto_id = $categoria['id_categoria_gasto'];
        $empleado = $row_empleado['nombre'] . ' ' . $row_empleado['apellido'];

        // TRANSACCIÓN: el gasto y el egreso del capital juntos, o nada
        mysqli_query($conex, "START TRANSACTION");

        // GUARDAR EL GASTO (fecha, caja y empleado automáticos)
        $ok = mysqli_query($conex, "INSERT INTO gastos_administrativos (turno_id, categoria_gasto_id, descripcion, monto, empleado, fecha, baja)
        VALUE ('$turno_id','$categoria_gasto_id','$descripcion','$monto','$empleado', NOW(), 1)");
        $id_gasto = mysqli_insert_id($conex);

        // SALE DEL CAPITAL TOTAL
        if ($ok) {
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
            VALUE ('EGRESO','$monto','Gasto #$id_gasto', NOW())");
        }

        if ($ok) {
            mysqli_query($conex, "COMMIT");
        } else {
            $error = 'No se pudo guardar el gasto. ' . mysqli_error($conex);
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
                    $<?php echo number_format($monto, 2, ',', '.'); ?> - salió del capital total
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
