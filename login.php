<?php
session_start();
include 'conexion.php';

$loginExitoso = false;
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username !== '' && $password !== '') {

        $resultado = loginUsuario($username, $password);

        if ($resultado !== true) {
            $error = $resultado;
        }
    }
}
function loginUsuario($username, $password) {
    global $conex;

    $stmt = $conex->prepare(
        "SELECT empleados.password, roles.nombre_rol
         FROM empleados
         INNER JOIN roles ON roles.id_rol = empleados.id_rol
         WHERE empleados.username = ? AND empleados.baja = 1"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {

        $stmt->bind_result($hashedPassword, $roleName);
        $stmt->fetch();

        if (password_verify($password, $hashedPassword)) {

            // SESIÓN NUEVA al entrar (evita que se reutilice una sesión anterior)
            session_regenerate_id(true);
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $roleName;

            // CLAVE TEMPORAL (alta de usuario o clave restablecida): se guarda con costo 11
            // y se exige cambiarla antes de entrar al sistema
            $info_clave = password_get_info($hashedPassword);
            if (isset($info_clave['options']['cost']) && $info_clave['options']['cost'] == 11) {
                $_SESSION['cambiar_clave'] = true;
                header("Location: cambiar_clave.php");
                exit();
            }

            unset($_SESSION['cambiar_clave']);
            header("Location: page1.php");
            exit();

        } else {

            $stmt->close();
            return "Contraseña incorrecta";
        }

    } else {

        $stmt->close();
        return "Usuario no encontrado";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="css/login.css">

    <title>Panadería M - Iniciar Sesión</title>

</head>

<body>

    <div class="container">

        <h2>Panadería M - Iniciar Sesión</h2>
        <?php if ($error != ""): ?>

            <p class="mensaje error">
                <?php echo htmlspecialchars($error); ?>
            </p>

        <?php endif; ?>

        <form action="login.php" method="post">

            <div>

                <label for="username">Usuario</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                >

            </div>

            <div>

                <label for="password">Contraseña</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >

                <div class="mostrar">

                    <input
                        type="checkbox"
                        id="mostrarPass"
                        onclick="togglePass()"
                    >

                    <label for="mostrarPass" style="padding-top: 7px;">
                        Ver contraseña
                    </label>

                </div>

            </div>

            <div>

                <button type="submit" class="boton">
                    Ingresar
                </button>

            </div>

        </form>

        <!-- Recuperar contraseña: la restablece el Administrador desde el panel de empleados -->
        <div class="recuperar">

            <span style="font-size: 0.85rem; color: #7A6257; text-align: center;">¿Olvidaste tu clave? Consultá al administrador.</span>

        </div>

    </div>

    <script>

        function togglePass() {

            const password = document.getElementById("password");

            if (password.type === "password") {

                password.type = "text";

            } else {

                password.type = "password";

            }

        }

    </script>

</body>

</html>
