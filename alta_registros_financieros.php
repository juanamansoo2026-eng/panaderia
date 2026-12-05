<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $monto = $_REQUEST['monto'];
    $tipo_aporte = isset($_REQUEST['tipo_aporte']) ? $_REQUEST['tipo_aporte'] : '';
    $detalle = trim($_REQUEST['descripcion']);

    // TIPO DE APORTE (de la lista) + detalle opcional; "Otro" necesita el detalle
    if ($tipo_aporte != 'Aporte del dueño' && $tipo_aporte != 'Préstamo' && $tipo_aporte != 'Otro') {
        $tipo_aporte = '';
    }
    if ($tipo_aporte == 'Otro') {
        $descripcion = $detalle;
    } else {
        $descripcion = $tipo_aporte . ($detalle != '' ? ' - ' . $detalle : '');
    }

    if ($monto == '' || $monto <= 0 || $tipo_aporte == '' || $descripcion == '') {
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
