<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $monto = $_REQUEST['monto'];
    $descripcion = trim($_REQUEST['descripcion']);

    if ($monto == '' || $monto <= 0 || $descripcion == '') {
        header('location: registros_financieros_alta.php');
        exit();
    }

    require_once("conexion.php");
    mysqli_query($conex, "SET NAMES 'UTF8'");
    $descripcion = mysqli_real_escape_string($conex, $descripcion);

    // INGRESO AL CAPITAL TOTAL (no pasa por la caja)
    mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
    VALUE ('INGRESO','$monto','$descripcion', NOW())")
    or die ("Problema en la consulta: " . mysqli_error($conex));

    mysqli_close($conex);
    header('location: registros_financieros_panel.php');
    exit();
}
?>
