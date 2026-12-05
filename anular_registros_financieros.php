<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['anular'])) {
    $id = (int) $_REQUEST['id'];
    $motivo = trim($_REQUEST['motivo']);

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    // NOMBRE DEL QUE ANULA (en el detalle se ve el nombre, no el usuario)
    $empleado_anula = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));
    $quien = $empleado_anula ? mysqli_real_escape_string($conex, $empleado_anula['nombre'] . ' ' . $empleado_anula['apellido']) : $usuario;
    $motivo = mysqli_real_escape_string($conex, $motivo);

    // INGRESO A ANULAR (solo el que se cargó a mano con "Ingresar dinero")
    $registro = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_registro_financiero, tipo, monto, desripcion,
        (SELECT COUNT(*) FROM registros_financieros a WHERE a.desripcion LIKE CONCAT('Anulación ingreso #', registros_financieros.id_registro_financiero, ' -%')) AS anulado,
        (SELECT COUNT(*) FROM registros_financieros u WHERE u.tipo = 'EGRESO' AND u.id_registro_financiero > registros_financieros.id_registro_financiero) AS usado
        FROM registros_financieros WHERE id_registro_financiero = '$id'"));

    // CAPITAL TOTAL
    $capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) - IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total
        FROM registros_financieros"));

    $error = '';
    if (!$registro || $registro['tipo'] != 'INGRESO' || $registro['anulado'] > 0) {
        $error = 'El ingreso no existe o ya está anulado.';
    } elseif (substr($registro['desripcion'], 0, 14) == 'Cierre de caja' || substr($registro['desripcion'], 0, 10) == 'Anulación'
        || $registro['desripcion'] == 'Devolución de presupuesto de compras') {
        $error = 'Este movimiento es automático y no se anula desde acá.';
    } elseif ($motivo == '') {
        $error = 'Escribí el motivo.';
    } elseif ($registro['usado'] > 0 || $registro['monto'] > $capital['total']) {
        // UNA VEZ USADO EL CAPITAL, NO SE ANULA
        $error = 'Después de este ingreso ya salió plata del capital: no se puede anular.';
    } else {
        // NO SE BORRA: se registra la salida que lo anula
        $monto = $registro['monto'];
        mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
        VALUE ('EGRESO','$monto','Anulación ingreso #$id - $quien - $motivo', NOW())")
        or die ("Problema en la consulta: " . mysqli_error($conex));
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Anular Ingreso - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <h2><?php echo ($error == '') ? 'Ingreso anulado' : 'No se pudo anular'; ?></h2>
            <?php if ($error != '') { ?><p style="text-align: center"><?php echo $error; ?></p><?php } ?>
            <div class="resultado-acciones">
                <a class="button" href="registros_financieros_panel.php">Continuar</a>
            </div>
        </main>
        <?php include("footer.php"); ?>
    </body>
    </html>
    <?php
}
?>
