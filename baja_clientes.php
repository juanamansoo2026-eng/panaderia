<?php
require_once __DIR__ . '/auth.php';
?>
<?php
// BAJA LÓGICA: no se borra el registro, queda No activo (baja = 0)
if (isset($_REQUEST['eliminar'])) {
    $id = (int) $_REQUEST['id_cliente'];

    require_once("conexion.php");

    $resultado_baja= mysqli_query($conex,"UPDATE clientes SET baja = 0 WHERE id_cliente = '$id'")
    or die ("problema en la consulta".mysqli_error($conex));
    mysqli_close($conex);
}
header('location: clientes_panel.php');
?>
