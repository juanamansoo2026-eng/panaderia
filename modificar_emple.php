<?php
require_once __DIR__ . '/auth.php';
?>
<?php
// MODIFICACIÓN DE USUARIO: se edita el rol y el correo, y se actualiza sola la fecha de última modificación
if (isset($_REQUEST['Guardar'])) {
    $id_empleado = $_REQUEST['id_empleado'];
    $email = trim($_REQUEST['email']);
    $fecha_modi = date('Y-m-d');

    require_once("conexion.php");

    // El rol solo se cambia si vino en el formulario (el usuario logueado no puede cambiarse el suyo)
    $cambio_rol = '';
    if (isset($_REQUEST['id_rol']) && $_REQUEST['id_rol'] != '') {
        $id_rol = (int) $_REQUEST['id_rol'];
        $registro_emple = mysqli_query($conex, "SELECT username FROM empleados WHERE id_empleado = '$id_empleado'")
        or die("problema en la consulta" . mysqli_error($conex));
        $fila_emple = mysqli_fetch_assoc($registro_emple);
        if ($fila_emple && $fila_emple['username'] !== $_SESSION['username']) {
            $cambio_rol = ", id_rol = '$id_rol'";
        }
    }

    $resultado_modi = mysqli_query($conex, "UPDATE empleados SET email = '$email'$cambio_rol, fecha_modi = '$fecha_modi'
    WHERE id_empleado = '$id_empleado'")
    or die("problema en la consulta" . mysqli_error($conex));

    if ($resultado_modi) {
        header('Location: empleados_panel.php');
        exit();
    } else {
        echo 'se produjo un error al modificar';
    }
    mysqli_close($conex);
}
?>
