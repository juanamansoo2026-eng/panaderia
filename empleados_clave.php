<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

// RESTABLECER CLAVE: genera una clave nueva, la guarda cifrada
// y obliga al usuario a cambiarla en su próximo login

if (!isset($_POST['id_empleado'])) {
    header("Location: empleados_panel.php");
    exit;
}
$id_empleado = $_POST['id_empleado'];

$registro = mysqli_query($conex, "SELECT id_empleado, dni, apellido, nombre, username, baja FROM empleados WHERE id_empleado = '$id_empleado'")
or die("problema en la consulta" . mysqli_error($conex));
$row_registro = mysqli_fetch_assoc($registro);
if (!$row_registro) {
    die("No se encontró el empleado solicitado.");
}

$claveNueva = "";

// CLAVE SOLO PARA USUARIOS ACTIVOS (un usuario No activo no puede entrar al sistema)
if (isset($_POST['Restablecer']) && $row_registro['baja'] == 1) {
    // Clave nueva al azar de 8 caracteres (sin letras que se confunden como l, 1, O, 0)
    $claveNueva = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'), 0, 8);

    // Costo 11 = clave temporal: en el próximo login se exige cambiarla
    $hashedPassword = password_hash($claveNueva, PASSWORD_BCRYPT, ['cost' => 11]);
    $fecha_modi = date('Y-m-d');

    mysqli_query($conex, "UPDATE empleados SET password = '$hashedPassword', fecha_modi = '$fecha_modi' WHERE id_empleado = '$id_empleado'")
    or die("problema en la consulta" . mysqli_error($conex));
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Clave - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 500px">
        <h2>Restablecer Clave - Panadería M</h2>

        <label>Usuario:</label>
        <input style="background: #e0e0e0;" type="text" value="<?php echo htmlspecialchars($row_registro['username']); ?>" readonly>

        <label>Apellido y Nombre:</label>
        <input style="background: #e0e0e0;" type="text" value="<?php echo htmlspecialchars($row_registro['apellido'] . ', ' . $row_registro['nombre']); ?>" readonly>

        <label>DNI:</label>
        <input style="background: #e0e0e0;" type="text" value="<?php echo htmlspecialchars($row_registro['dni']); ?>" readonly>

        <?php if ($claveNueva != ""): ?>

            <div class="mensaje exito" role="status">
                Nueva clave temporal: <b style="font-size: 1.2rem; letter-spacing: 1px;"><?php echo htmlspecialchars($claveNueva); ?></b><br>
                Se pedirá cambiarla al ingresar.
            </div>
            <a class="button" href="empleados_panel.php">Volver al Panel de Empleados</a>

        <?php else: ?>

            <?php if ($row_registro['baja'] != 1): ?>
                <div class="mensaje error">Usuario No activo. Activalo para cambiarle la clave.</div>
                <a class="button button-outline" href="empleados_panel.php">Volver</a>
            <?php else: ?>

            <p>Se generará una clave nueva.</p>

            <form action="empleados_clave.php" method="post">
                <input type="hidden" name="id_empleado" value="<?php echo $row_registro['id_empleado']; ?>">
                <div style="text-align: center; margin-top: 20px;">
                    <button type="submit" name="Restablecer" class="button">Generar Nueva Clave</button>
                    <a class="button button-outline" href="empleados_panel.php">Cancelar</a>
                </div>
            </form>

            <?php endif; ?>

        <?php endif; ?>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
