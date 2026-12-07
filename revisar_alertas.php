<?php
/*
 * REVISIÓN DIARIA DE ALERTAS (job programado)
 * Se puede correr:
 *   - desde el Programador de tareas de Windows, una vez por día:
 *       D:\xampp\php\php.exe D:\xampp\htdocs\panaderia\revisar_alertas.php
 *   - o desde el navegador (solo Administrador).
 */
if (php_sapi_name() == 'cli') {
    require_once __DIR__ . '/conexion.php';
    require_once __DIR__ . '/permisos.php';
} else {
    require_once __DIR__ . '/auth.php';
}
require_once __DIR__ . '/notificaciones.php';

revisarStockBajo($conex);
revisarCajaAbierta($conex);
mysqli_close($conex);

if (php_sapi_name() == 'cli') {
    echo "Alertas revisadas: " . date('d/m/Y H:i') . "\n";
} else {
    header('location: notificacion_panel.php');
}
