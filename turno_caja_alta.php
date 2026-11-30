<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

$fecha_actual = date('Y-m-d H:i');

// EMPLEADO QUE INICIÓ SESIÓN (la caja la abre el usuario logueado)
$usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
$empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_empleado, nombre, apellido FROM empleados WHERE username = '$usuario'"));

// ¿YA HAY UNA CAJA ABIERTA? (una sola caja a la vez)
$caja_abierta = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno FROM turno_caja WHERE estado = 'ABIERTO' ORDER BY id_turno DESC LIMIT 1"));

mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abrir Caja - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px">
    <h2 style="text-align: center">Abrir Caja - Panadería M</h2>

    <?php if ($caja_abierta) { ?>
        <p style="text-align: center">Ya hay una caja abierta (N° <?php echo $caja_abierta['id_turno']; ?>). Cerrala primero.</p>
        <div class="resultado-acciones">
            <a class="button button-outline" href="turno_caja_panel.php">Volver</a>
        </div>
    <?php } else { ?>
    <form action="alta_turno_caja.php" method="post" autocomplete="off">

        <label>Empleado:</label>
        <input type="text" value="<?php echo $empleado['nombre'] . ' ' . $empleado['apellido']; ?>" readonly style="background:#F0E6D8;">
        <br>

        <label>Fecha de apertura:</label>
        <input type="text" value="<?php echo $fecha_actual; ?>" readonly style="background:#F0E6D8;">
        <br>

        <label>Monto inicial ($):</label>
        <input type="number" step="0.01" min="0" name="monto_inicial" required>
        <br>

        <label>Observaciones:</label>
        <input type="text" name="observaciones" maxlength="200">
        <br>

        <input type="submit" name="enviar" value="Abrir Caja">
        <input type="submit" value="Cancelar" form="volver">
    </form>
    <form action="turno_caja_panel.php" id="volver" method="post"></form>
    <?php } ?>

    </div>
    <?php include("footer.php"); ?>
</body>
</html>
