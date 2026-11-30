<?php
require_once __DIR__ . '/auth.php';
?>
<?php
include 'conexion.php';

$registroExitoso = false;
$mensajeError = "";

$fecha_actual = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $dni = $_POST['dni'];
    $rol = $_POST['id_rol'];
    $telefono = $_POST['telefono'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = $_POST['email'];

    $fecha_alta = $fecha_actual;
    $fecha_modi = NULL;
    $fecha_baja = NULL;
    $baja = 1; // 1 = Activo

    $resultado = registrarUsuario(
        $nombre,
        $apellido,
        $dni,
        $rol,
        $telefono,
        $username,
        $password,
        $email,
        $fecha_alta,
        $fecha_modi,
        $fecha_baja,
        $baja
    );

    if ($resultado === true) {
        $registroExitoso = true;
    } else {
        $mensajeError = $resultado;
    }
}

function registrarUsuario(
    $nombre,
    $apellido,
    $dni,
    $rol,
    $telefono,
    $username,
    $password,
    $email,
    $fecha_alta,
    $fecha_modi,
    $fecha_baja,
    $baja
) {
    global $conex;

    // Si el usuario llega vacío, se arma con apellido + inicial del nombre
    if (trim($username) == '') {
        $username = strtolower(str_replace(' ', '', $apellido) . substr(trim($nombre), 0, 1));
    }

    // Verificar si el usuario ya existe: si existe se le agrega un número (altamiranoa1, altamiranoa2...)
    $usuario_base = $username;
    $numero = 0;
    $verificar = $conex->prepare(
        "SELECT username FROM empleados WHERE username = ?"
    );

    $verificar->bind_param("s", $username);
    $verificar->execute();
    $resultado = $verificar->get_result();

    while ($resultado->num_rows > 0) {
        $numero++;
        $username = $usuario_base . $numero;
        $verificar->execute();
        $resultado = $verificar->get_result();
    }

    $verificar->close();
    $GLOBALS['usuario_creado'] = $username;

    // Encriptar contraseña
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insertar empleado
    $stmt = $conex->prepare(
        "INSERT INTO empleados 
        (nombre, apellido, dni, id_rol, telefono, username, password, email, fecha_alta, fecha_modi, fecha_baja, baja) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        return "Error al preparar el registro: " . $conex->error;
    }

    $stmt->bind_param(
        "ssssssssssss",
        $nombre,
        $apellido,
        $dni,
        $rol,
        $telefono,
        $username,
        $hashedPassword,
        $email,
        $fecha_alta,
        $fecha_modi,
        $fecha_baja,
        $baja
    );

    if ($stmt->execute()) {
        $stmt->close();
        return true;
    }

    $error = $stmt->error;
    $stmt->close();

    return "Error al registrar el usuario: " . $error;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panadería M - Registrarse</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container">
        <?php if ($registroExitoso): ?>

            <script>
                alert("¡Usuario creado exitosamente!");
            </script>

            <p>Registro exitoso. Usuario creado: <b><?php echo htmlspecialchars($usuario_creado); ?></b></p>

            <form action="empleados_panel.php" method="get">
                <button type="submit" class="button button-outline">
                    Volver al Panel de Empleados
                </button>
            </form>

        <?php else: ?>

        <?php if (!empty($mensajeError)): ?>

                
            <div class="notificacion error">
                <?php echo htmlspecialchars($mensajeError); ?>
            </div>
            

        <?php endif; ?>
            <script>
                // Esta función se ejecuta cada vez que se escribe en "nombre" o "apellido"
                function generarUsuario() {
                    var nombre = document.getElementById("nombre").value.trim();
                    var apellido = document.getElementById("apellido").value.replace(/ /g, "");

                    // Si ambos campos tienen algo escrito, generamos el nombre de usuario
                    if (nombre && apellido) {
                        document.getElementById("username").value = apellido.toLowerCase() + nombre.charAt(0).toLowerCase();
                    }
                }
            </script>
            <h2>Registrarse - Panadería M</h2>
            <form action="nuevo_emple.php" method="post">
                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre" required oninput="generarUsuario()"> <!-- Ejecuta la función al escribir -->
                
                <label for="apellido">Apellido:</label>
                <input type="text" id="apellido" name="apellido" required oninput="generarUsuario()"> <!-- Ejecuta la función al escribir -->
                
                <label for="dni">DNI:</label>
                <input type="text" name="dni" maxlength="15" required>

                <label for="id_rol">Rol:</label>

                <select name="id_rol" id="id_rol" required>
                    <option value="">Seleccione un rol</option>

                    <?php
                    $consulta_roles = "SELECT * FROM roles";
                    $resultado_roles = mysqli_query($conex, $consulta_roles);

                    foreach ($resultado_roles as $rol) {
                        echo "<option value='" . $rol['id_rol'] . "'>";
                        echo $rol['nombre_rol'];
                        echo "</option>";
                    }
                    ?>
                </select>
                
                <label for="telefono">Teléfono:</label>
                <input type="text" name="telefono" required>
                
                <label for="username">Usuario:</label>
                <input type="text" id="username" name="username" required readonly> <!-- el Usuario se genera automáticamente -->
                
                <label for="password">Contraseña:</label>
                <input type="password" name="password" required>
                
                <label for="email">Email:</label>
                <input type="email" name="email" required>

                <input type="hidden" name="baja" value="1">

                <br>
                <button type="submit" class="button">Registrarse</button>
                <a class="button" href="empleados_panel.php">Cancelar</a>
            </form>
        <?php endif; ?>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
