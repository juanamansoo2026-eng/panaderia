<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// SIN CACHÉ: después de cerrar sesión, el botón "atrás" no muestra páginas del usuario anterior
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

if (empty($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// PERFIL DEL USUARIO: se lee de la base en cada página,
// así si le cambian el rol o le dan de baja, vale enseguida
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';

$auth_usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
$auth_consulta = mysqli_query($conex, "SELECT empleados.id_rol, roles.nombre_rol
    FROM empleados
    INNER JOIN roles ON roles.id_rol = empleados.id_rol
    WHERE empleados.username = '$auth_usuario' AND empleados.baja = 1")
    or die("problema en la consulta" . mysqli_error($conex));
$auth_fila = mysqli_fetch_assoc($auth_consulta);

if (!$auth_fila) {
    // El usuario ya no existe o está inactivo
    session_destroy();
    header('Location: login.php');
    exit();
}

$_SESSION['id_rol'] = $auth_fila['id_rol'];
$_SESSION['role'] = $auth_fila['nombre_rol'];

// CLAVE TEMPORAL (alta de usuario o clave restablecida): debe cambiarla antes de seguir
if (!empty($_SESSION['cambiar_clave']) && basename($_SERVER['SCRIPT_NAME']) !== 'cambiar_clave.php') {
    header('Location: cambiar_clave.php');
    exit();
}

// PERMISOS DEL ROL: si no puede abrir esta página, lo manda a "sin permiso"
if (!puedeAbrirPagina($_SESSION['id_rol'], $_SERVER['SCRIPT_NAME'])) {
    header('Location: sin_permiso.php');
    exit();
}
