<?php
require_once __DIR__ . '/auth.php';
?>
<?php
// MODIFICACIÓN DE USUARIO: solo se edita el correo y se actualiza sola la fecha de última modificación
if (isset($_REQUEST['Guardar'])) {
    $id_empleado = $_REQUEST['id_empleado'];
    $email = trim($_REQUEST['email']);
    $fecha_modi = date('Y-m-d');

    if (!ctype_digit((string) $id_empleado) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die('El correo no es válido.');
    }

    require_once("conexion.php");

    $resultado_modi = mysqli_query($conex, "UPDATE empleados SET email = '$email', fecha_modi = '$fecha_modi'
    WHERE id_empleado = $id_empleado")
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
