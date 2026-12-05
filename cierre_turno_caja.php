<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $id_turno = $_REQUEST['id_turno'];
    $monto_final = $_REQUEST['monto_final'];
    $observaciones = $_REQUEST['observaciones'];

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    // USUARIO QUE CIERRA (el logueado)
    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));

    $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno, monto_inicial, estado FROM turno_caja WHERE id_turno = '$id_turno'"));

    if (!$caja || $caja['estado'] != 'ABIERTO') {
        $titulo = 'No se pudo cerrar la caja';
        $mensaje = 'La caja ya está cerrada.';
    } elseif ($monto_final == '' || $monto_final < 0) {
        $titulo = 'No se pudo cerrar la caja';
        $mensaje = 'El efectivo contado no es válido.';
    } else {
        // TOTALES CALCULADOS POR EL SISTEMA
        $totales = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
            (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado') AS ventas_total,
            (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado' AND forma_pago = 'efectivo') AS ventas_efectivo,
            (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado' AND forma_pago = 'tarjeta') AS ventas_tarjeta,
            (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE turno_id = '$id_turno' AND estado_compra <> 'Anulado' AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Compra #', pedido_compra.id_pedido_compra))) AS compras,
            (SELECT IFNULL(SUM(monto), 0) FROM gastos_administrativos WHERE turno_id = '$id_turno' AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Gasto #', gastos_administrativos.id_gasto)) AND gastos_administrativos.baja = 1) AS gastos"));
        $total_recaudado = $totales['ventas_total'];
        $esperado = $caja['monto_inicial'] + $totales['ventas_efectivo'] - $totales['compras'] - $totales['gastos'];
        $sin_efectivo = $totales['ventas_total'] - $totales['ventas_efectivo'];
        $tarjeta = $totales['ventas_tarjeta'];
        $transferencia = $sin_efectivo - $tarjeta;
        $observaciones = 'Cerró: ' . $empleado['nombre'] . ' ' . $empleado['apellido'] . ($observaciones != '' ? ' | ' . $observaciones : '');

        // TRANSACCIÓN: se guarda todo o nada
        mysqli_query($conex, "START TRANSACTION");

        // CERRAR LA CAJA
        $ok = mysqli_query($conex, "UPDATE turno_caja SET fecha_cierre = NOW(), total_recaudado = '$total_recaudado', monto_final = '$monto_final',
            estado = 'CERRADO', observaciones = '$observaciones'
            WHERE id_turno = '$id_turno' AND estado = 'ABIERTO'");

        // VUELVE AL CAPITAL EL EFECTIVO CONTADO
        if ($ok && $monto_final > 0) {
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
            VALUE ('INGRESO','$monto_final','Cierre de caja #$id_turno - efectivo', NOW())");
        }

        // Y LAS VENTAS CON TARJETA Y POR TRANSFERENCIA (un renglón cada una)
        if ($ok && $tarjeta > 0) {
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
            VALUE ('INGRESO','$tarjeta','Cierre de caja #$id_turno - tarjeta', NOW())");
        }
        if ($ok && $transferencia > 0) {
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
            VALUE ('INGRESO','$transferencia','Cierre de caja #$id_turno - transferencia', NOW())");
        }

        if (!$ok) {
            mysqli_query($conex, "ROLLBACK");
            die ("problema en la consulta: " . mysqli_error($conex));
        }
        mysqli_query($conex, "COMMIT");

        $diferencia = $monto_final - $esperado;
        $titulo = 'Caja N° ' . $id_turno . ' cerrada';
        $mensaje = 'Esperado: $' . number_format($esperado, 2, ',', '.') . ' - Contado: $' . number_format($monto_final, 2, ',', '.')
                 . ' - Diferencia: $' . number_format($diferencia, 2, ',', '.');
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Cierre de Caja - Panadería M</title>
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
