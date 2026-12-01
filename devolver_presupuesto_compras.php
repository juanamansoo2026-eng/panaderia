<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $monto = $_REQUEST['monto'];

    require_once("conexion.php");

    // PRESUPUESTO DE COMPRAS DISPONIBLE
    $presupuesto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'EGRESO' AND desripcion = 'Presupuesto de compras') -
        (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'INGRESO' AND desripcion = 'Devolución de presupuesto de compras') -
        (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE estado_compra <> 'Anulado'
            AND EXISTS (SELECT 1 FROM registros_financieros WHERE tipo = 'COMPRA' AND desripcion = CONCAT('Compra #', pedido_compra.id_pedido_compra))) AS disponible"));

    // NO SE PUEDE DEVOLVER MÁS DE LO QUE HAY
    if ($monto == '' || $monto <= 0 || $monto > $presupuesto['disponible']) {
        mysqli_close($conex);
        header('location: presupuesto_compras_devolver.php');
        exit();
    }

    // VUELVE AL CAPITAL TOTAL
    mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
    VALUE ('INGRESO','$monto','Devolución de presupuesto de compras', NOW())")
    or die ("Problema en la consulta: " . mysqli_error($conex));

    mysqli_close($conex);
    header('location: pedido_compra_panel.php');
    exit();
}
?>
