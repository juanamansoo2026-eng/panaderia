<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])){

    $id_turno = $_REQUEST['id_turno'];
    $observaciones = $_REQUEST['observaciones'];

    require_once("conexion.php");

    // SOLO LA CAJA ABIERTA (los montos y fechas los pone el sistema)
    $resultado_modi = mysqli_query($conex,"UPDATE turno_caja SET observaciones = '$observaciones'
    WHERE id_turno = '$id_turno' AND estado = 'ABIERTO'")
    or die ("problema en la consulta".mysqli_error($conex));
    if ($resultado_modi){
        header('location: turno_caja_panel.php');
    } else {
        echo 'se produjo un error al modificar';
    }
    mysqli_close($conex);
}
?>
