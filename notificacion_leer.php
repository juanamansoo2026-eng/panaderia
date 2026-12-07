<?php
require_once __DIR__ . '/auth.php';

// SI TODAVÍA NO SE CORRIÓ sql/notificaciones.sql
require_once __DIR__ . '/notificaciones.php';
if (!hayTablasAvisos($conex)) {
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><link rel="stylesheet" href="css/panaderia-moderna.css"><title>Avisos - Panadería M</title></head><body>';
    include("menu.php");
    echo '<main class="container form-container resultado-container"><h2>Avisos sin activar</h2><p style="text-align: center">Falta correr sql/notificaciones.sql en la base.</p><div class="resultado-acciones"><a class="button" href="page1.php">Volver</a></div></main>';
    include("footer.php");
    echo '</body></html>';
    exit();
}
?>
<?php
require_once("conexion.php");

// MARCAR COMO LEÍDO (uno o todos). Solo los avisos del perfil del usuario.
$id_rol = (int) $_SESSION['id_rol'];

if (isset($_GET['todas'])) {
    mysqli_query($conex, "UPDATE notificacion SET leida = 1, fecha_lectura = NOW()
        WHERE destino_perfil = '$id_rol' AND leida = 0")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
} else {
    $id = (int) $_GET['id'];
    mysqli_query($conex, "UPDATE notificacion SET leida = 1, fecha_lectura = NOW()
        WHERE id = '$id' AND destino_perfil = '$id_rol' AND leida = 0")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
}

mysqli_close($conex);
header('location: notificacion_panel.php');
