<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['anular'])) {
    $id_venta = $_REQUEST['id_venta'];
    $motivo = trim($_REQUEST['motivo']);

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $motivo = mysqli_real_escape_string($conex, $motivo);

    // VENTA Y SU CAJA
    $venta = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_venta, total, estado_venta, turno_caja_id, turno_caja.estado AS estado_caja
        FROM ventas
        LEFT JOIN turno_caja ON turno_caja.id_turno = ventas.turno_caja_id
        WHERE id_venta = '$id_venta'"));

    $error = '';
    if (!$venta || $venta['estado_venta'] == 'Anulado') {
        $error = 'La venta no existe o ya está anulada.';
    } elseif ($motivo == '') {
        $error = 'Escribí el motivo.';
    } else {
        // TRANSACCIÓN: se anula todo o nada
        mysqli_query($conex, "START TRANSACTION");

        // CAMBIAR ESTADO (no se borra la venta)
        $ok = mysqli_query($conex, "UPDATE ventas SET estado_venta = 'Anulado', fecha_anulacion = NOW(),
            motivo_anulacion = '$motivo', usuario_anulacion = '$usuario'
            WHERE id_venta = '$id_venta' AND estado_venta <> 'Anulado'");

        // REVERTIR LA PLATA: si la caja está abierta, la venta deja de contar en la caja.
        // Si la caja ya se cerró, la plata entró al capital: se descuenta.
        if ($ok && $venta['estado_caja'] == 'CERRADO') {
            $total = $venta['total'];
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha, venta_id)
            VALUE ('EGRESO','$total','Anulación venta #$id_venta', NOW(), '$id_venta')");
        }

        if ($ok) {
            mysqli_query($conex, "COMMIT");
        } else {
            mysqli_query($conex, "ROLLBACK");
            $error = 'No se pudo anular la venta.';
        }
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Anular Venta - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <h2><?php echo ($error == '') ? 'Venta N° ' . $id_venta . ' anulada' : 'No se pudo anular'; ?></h2>
            <?php if ($error != '') { ?><p style="text-align: center"><?php echo $error; ?></p><?php } ?>
            <div class="resultado-acciones">
                <a class="button" href="ventas_panel.php">Continuar</a>
            </div>
        </main>
        <?php include("footer.php"); ?>
    </body>
    </html>
    <?php
}
?>
