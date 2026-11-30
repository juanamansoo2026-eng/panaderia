<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $monto_inicial = $_REQUEST['monto_inicial'];
    $observaciones = $_REQUEST['observaciones'];

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    // EMPLEADO: el usuario logueado
    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_empleado FROM empleados WHERE username = '$usuario'"));
    $empleado_id = $empleado['id_empleado'];

    // ¿YA HAY UNA CAJA ABIERTA? (una sola caja a la vez)
    $caja_abierta = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno FROM turno_caja WHERE estado = 'ABIERTO' LIMIT 1"));

    if ($monto_inicial == '' || $monto_inicial < 0) {
        $titulo = 'No se pudo abrir la caja';
        $mensaje = 'El monto inicial no es válido.';
    } elseif ($caja_abierta) {
        $titulo = 'No se pudo abrir la caja';
        $mensaje = 'Ya hay una caja abierta (N° ' . $caja_abierta['id_turno'] . ').';
    } else {
        // TRANSACCIÓN: se guarda todo o nada
        mysqli_query($conex, "START TRANSACTION");

        // GUARDAR LA APERTURA DE LA CAJA (número, fecha, usuario y estado automáticos)
        $ok = mysqli_query($conex, "INSERT INTO turno_caja (empleado_id, tipo_caja, turno, fecha_apertura, monto_inicial, fecha_cierre, total_recaudado, monto_final, estado, observaciones)
        VALUE ('$empleado_id','VENTAS','CAJA', NOW(),'$monto_inicial','0000-00-00 00:00:00', 0, 0,'ABIERTO','$observaciones')");

        $id_turno = mysqli_insert_id($conex);

        // EL MONTO INICIAL SALE DEL CAPITAL (vuelve al cerrar la caja)
        if ($ok && $monto_inicial > 0) {
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
            VALUE ('EGRESO','$monto_inicial','Apertura de caja #$id_turno', NOW())");
        }

        if (!$ok) {
            mysqli_query($conex, "ROLLBACK");
            die ("problema en la consulta: " . mysqli_error($conex));
        }
        mysqli_query($conex, "COMMIT");

        $titulo = 'Caja abierta';
        $mensaje = 'Caja N° ' . $id_turno . ' abierta con $' . number_format($monto_inicial, 2, ',', '.') . '.';
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Abrir Caja - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <h2><?php echo $titulo; ?></h2>
            <p style="text-align: center"><?php echo $mensaje; ?></p>
            <div class="resultado-acciones">
                <a class="button" href="turno_caja_panel.php">Continuar</a>
            </div>
        </main>
        <?php include("footer.php"); ?>
    </body>
    </html>
    <?php
}
?>
