<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sin permiso - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 500px; text-align: center;">
        <h2>Acceso no permitido</h2>
        <p>Tu perfil no tiene permiso para entrar a esta sección o hacer esta acción.</p>
        <p>Si lo necesitás, pedile al Administrador que revise tu perfil.</p>
        <a class="button" href="page1.php">Volver al Menú</a>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
