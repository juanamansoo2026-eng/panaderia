<?php
require_once __DIR__ . '/auth.php';
?>
<?php
// BAJA LÓGICA: no se borra el registro, queda No activo (baja = 0)
if (isset($_REQUEST['eliminar'])) {
    $id = (int) $_REQUEST['id_inventario'];

    require_once("conexion.php");

    $resultado_baja= mysqli_query($conex,"UPDATE inventario SET baja = 0 WHERE id_inventario = '$id'")
    or die ("problema en la consulta".mysqli_error($conex));
    mysqli_close($conex);
}
header('location: inventario_panel.php');
?>
