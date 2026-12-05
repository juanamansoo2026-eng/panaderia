<?php
session_start();
require_once("conexion.php");

// CAJA ABIERTA DEL USUARIO: antes de salir avisa que la cierre
$caja = null;
if (isset($_SESSION['username']) && !isset($_GET['salir'])) {
    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno FROM turno_caja
        INNER JOIN empleados ON empleados.id_empleado = turno_caja.empleado_id
        WHERE empleados.username = '$usuario' AND turno_caja.estado = 'ABIERTO'
        ORDER BY id_turno DESC LIMIT 1"));
}

if (!$caja) {
    session_destroy(); // Destruir la sesión
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Cerrar Sesión - Panadería M</title>
</head>
<body>
<?php if ($caja) { ?>
    <div class="container" style="max-width: 500px; text-align: center;">
        <h2>Cerrar Sesión</h2>
        <div class="mensaje error">Tenés la caja N° <?php echo $caja['id_turno']; ?> abierta.</div>
        <div style="margin-top: 20px;">
            <a class="button" href="turno_caja_cierre.php?id_turno=<?php echo $caja['id_turno']; ?>">Cerrar Caja</a>
            <a class="button button-outline" href="cerrar.php?salir=1">Salir igual</a>
            <a class="button button-outline" href="page1.php">Volver</a>
        </div>
    </div>
<?php } else { ?>
    <script>
        // Avisa a las otras pestañas que se cerró la sesión (ver menu.php)
        localStorage.setItem('panaderia_usuario', '');
        location.replace('login.php');
    </script>
    <noscript><meta http-equiv="refresh" content="0;url=login.php"></noscript>
<?php } ?>
</body>
</html>
