<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

$registroExitoso = false;
$mensajeError = "";
$usuario_creado = "";
$clave_temporal = "";
$fecha_actual = date('Y-m-d');

if (isset($_POST['enviar'])) {
    $dni = trim($_POST['dni']);
    $apellido = trim($_POST['apellido']);
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    $id_rol = $_POST['id_rol'];
    $baja = $_POST['baja']; // 1 = Activo (Sí), 0 = No activo

    if ($dni == '' || $email == '') {
        $mensajeError = "Complete el DNI y el correo.";
    } elseif (mysqli_num_rows(mysqli_query($conex, "SELECT id_empleado FROM empleados WHERE dni = '$dni'")) > 0) {
        // NO SE PUEDE REPETIR EL DNI
        $mensajeError = "Ya existe un empleado con ese DNI.";
    } else {
        // USUARIO AUTOMÁTICO: apellido + primera letra del primer nombre
        $usuario_base = strtolower(str_replace(' ', '', $apellido) . substr($nombre, 0, 1));
        $username = $usuario_base;

        // Si ya existe se le agrega un número (altamiranoa1, altamiranoa2...)
        $numero = 0;
        $existe = mysqli_query($conex, "SELECT id_empleado FROM empleados WHERE username = '$username'");
        while (mysqli_num_rows($existe) > 0) {
            $numero++;
            $username = $usuario_base . $numero;
            $existe = mysqli_query($conex, "SELECT id_empleado FROM empleados WHERE username = '$username'");
        }

        // CLAVE TEMPORAL AUTOMÁTICA: 8 caracteres al azar (sin letras que se confunden como l, 1, O, 0)
        $clave_temporal = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'), 0, 8);

        // CLAVE CIFRADA con hash (bcrypt): costo 11 = clave temporal, se exige cambiarla en el próximo login
        $hashedPassword = password_hash($clave_temporal, PASSWORD_BCRYPT, ['cost' => 11]);

        // FECHAS AUTOMÁTICAS DEL SISTEMA
        $fecha_alta = $fecha_actual;
        $fecha_modi = $fecha_actual;
        $fecha_baja = ($baja == '0') ? "'$fecha_actual'" : "NULL";

        $resultado_alta = mysqli_query($conex, "INSERT INTO empleados (nombre, apellido, dni, id_rol, telefono, username, password, email, fecha_alta, fecha_modi, fecha_baja, baja)
        VALUE ('$nombre', '$apellido', '$dni', '$id_rol', '$telefono', '$username', '$hashedPassword', '$email', '$fecha_alta', '$fecha_modi', $fecha_baja, '$baja')")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");

        if ($resultado_alta) {
            $registroExitoso = true;
            $usuario_creado = $username;
        } else {
            $mensajeError = "Error al registrar el usuario.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alta de Usuario - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px">
        <?php if ($registroExitoso): ?>

            <h2>Usuario creado</h2>
            <div class="mensaje exito" role="status">
                Se creó el usuario <b><?php echo htmlspecialchars($usuario_creado); ?></b>.<br>
                Clave temporal: <b style="font-size: 1.2rem; letter-spacing: 1px;"><?php echo htmlspecialchars($clave_temporal); ?></b><br>
                Se pedirá cambiarla al ingresar.
            </div>
            <a class="button" href="empleados_panel.php">Volver al Panel de Empleados</a>

        <?php else: ?>

            <?php if ($mensajeError != ""): ?>
                <div class="mensaje error"><?php echo htmlspecialchars($mensajeError); ?></div>
            <?php endif; ?>

            <script>
                // Se ejecuta cada vez que se escribe en "nombre" o "apellido"
                function generarUsuario() {
                    var nombre = document.getElementById("nombre").value.trim();
                    var apellido = document.getElementById("apellido").value.replace(/ /g, "");
                    if (nombre && apellido) {
                        document.getElementById("username").value = apellido.toLowerCase() + nombre.charAt(0).toLowerCase();
                    }
                }
            </script>

            <h2 style="text-align: center">Alta de Usuario - Panadería M</h2>
            <form action="alta_empleados.php" method="post" autocomplete="off">
                <label for="dni">DNI:</label>
                <input type="number" id="dni" name="dni" min="1" required>

                <label for="apellido">Apellido:</label>
                <input type="text" id="apellido" name="apellido" maxlength="50" required oninput="generarUsuario()">

                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre" maxlength="50" required oninput="generarUsuario()">

                <label for="email">Correo:</label>
                <input type="email" id="email" name="email" maxlength="50" required>

                <label for="telefono">Teléfono:</label>
                <input type="number" id="telefono" name="telefono" required>

                <label for="id_rol">Rol (acceso al sistema):</label>
                <select name="id_rol" id="id_rol" required>
                    <option value="">Seleccione un rol</option>
                    <?php
                    $resultado_roles = mysqli_query($conex, "SELECT id_rol, nombre_rol FROM roles WHERE baja_rol = 0");
                    while ($rol = mysqli_fetch_assoc($resultado_roles)) { ?>
                        <option value="<?php echo $rol['id_rol']; ?>"><?php echo $rol['nombre_rol']; ?></option>
                    <?php } ?>
                </select>

                <label for="username">Usuario (automático):</label>
                <input style="background: #e0e0e0;" type="text" id="username" name="username" readonly placeholder="Se genera con el apellido y la inicial del nombre">

                <label>Clave temporal:</label>
                <input style="background: #e0e0e0;" type="text" value="Se genera sola al guardar (cifrada con hash)" readonly>

                <label for="baja">Activo:</label>
                <select name="baja" id="baja" required>
                    <option value="1">Sí</option>
                    <option value="0">No</option>
                </select>

                <label>Fecha última modificación (automática):</label>
                <input style="background: #e0e0e0;" type="date" value="<?php echo $fecha_actual; ?>" readonly>

                <label>Fecha baja (automática):</label>
                <input style="background: #e0e0e0;" type="text" value="Se carga sola cuando el usuario queda No activo" readonly>

                <br>
                <button type="submit" name="enviar" class="button">Guardar</button>
                <a class="button button-outline" href="empleados_panel.php">Cancelar</a>
            </form>

        <?php endif; ?>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
