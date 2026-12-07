<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['anular'])) {
    $id_gasto = (int) $_REQUEST['id_gasto'];
    $motivo = trim($_REQUEST['motivo']);

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    // NOMBRE DEL QUE ANULA (en el detalle se ve el nombre, no el usuario)
    $empleado_anula = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));
    $quien = $empleado_anula ? mysqli_real_escape_string($conex, $empleado_anula['nombre'] . ' ' . $empleado_anula['apellido']) : $usuario;
    $motivo = mysqli_real_escape_string($conex, $motivo);

    // GASTO Y SU CAJA
    $gasto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_gasto, monto, gastos_administrativos.baja, turno_caja.estado AS estado_caja,
        (SELECT COUNT(*) FROM registros_financieros WHERE tipo = 'EGRESO' AND gasto_id = gastos_administrativos.id_gasto) AS del_capital
        FROM gastos_administrativos
        LEFT JOIN turno_caja ON turno_caja.id_turno = gastos_administrativos.turno_id
        WHERE id_gasto = '$id_gasto'"));

    $error = '';
    if (!$gasto || $gasto['baja'] == 0) {
        $error = 'El gasto no existe o ya está anulado.';
    } elseif ($motivo == '') {
        $error = 'Escribí el motivo.';
    } else {
        // TRANSACCIÓN: se anula todo o nada
        mysqli_query($conex, "START TRANSACTION");

        // CAMBIAR ESTADO (no se borra el gasto; baja = 0 es Anulado)
        $ok = mysqli_query($conex, "UPDATE gastos_administrativos SET baja = 0 WHERE id_gasto = '$id_gasto' AND baja = 1");

        // DEVOLVER LA PLATA: si salió del capital o su caja ya se cerró, vuelve al capital.
        // Si la caja está abierta, el gasto deja de contar en la caja.
        if ($ok && ($gasto['del_capital'] > 0 || $gasto['estado_caja'] == 'CERRADO')) {
            $monto = $gasto['monto'];
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha, gasto_id)
            VALUE ('INGRESO','$monto','Anulación gasto #$id_gasto - $quien - $motivo', NOW(), '$id_gasto')");
        }

        if ($ok) {
            mysqli_query($conex, "COMMIT");
        } else {
            mysqli_query($conex, "ROLLBACK");
            $error = 'No se pudo anular el gasto.';
        }
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Anular Gasto - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <h2><?php echo ($error == '') ? 'Gasto N° ' . $id_gasto . ' anulado' : 'No se pudo anular'; ?></h2>
            <?php if ($error != '') { ?><p style="text-align: center"><?php echo $error; ?></p><?php } ?>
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
