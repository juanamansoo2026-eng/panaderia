<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['id_turno'])) {
    $id_turno_caja = $_REQUEST['id_turno'];
    require_once("conexion.php"); //conexion a la bd
    $registro= mysqli_query($conex, "SELECT id_turno, empleado_id, empleados.nombre, empleados.apellido, fecha_apertura, monto_inicial, estado, observaciones
    FROM turno_caja
    INNER JOIN empleados ON empleados.id_empleado = turno_caja.empleado_id
    WHERE id_turno = '$id_turno_caja'")
    or die ("problema en la consulta".mysqli_error($conex));
    $row_registro= mysqli_fetch_assoc($registro);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Caja - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px">
    <h2 style="text-align: center">Modificar Caja - Panadería M</h2>

    <?php if (!$row_registro || $row_registro['estado'] != 'ABIERTO') { ?>
        <p style="text-align: center">Solo se puede modificar la caja abierta.</p>
    <?php } else { ?>
    <form action="modi_turno_caja.php" method="post" autocomplete="off">

        <label>Caja N°:</label>
        <input style="background:#F0E6D8;" type="text" name="id_turno" value="<?php echo $row_registro['id_turno'];?>" readonly>
        <br>

        <label>Empleado:</label>
        <input style="background:#F0E6D8;" type="text" value="<?php echo $row_registro['nombre'] . ' ' . $row_registro['apellido']; ?>" readonly>
        <br>

        <label>Fecha de apertura:</label>
        <input style="background:#F0E6D8;" type="text" value="<?php echo date('d/m/Y H:i', strtotime($row_registro['fecha_apertura'])); ?>" readonly>
        <br>

        <label>Monto inicial:</label>
        <input style="background:#F0E6D8;" type="text" value="$<?php echo number_format($row_registro['monto_inicial'], 2, ',', '.'); ?>" readonly>
        <br>

        <label>Observaciones:</label>
        <input type="text" name="observaciones" maxlength="200" value="<?php echo $row_registro['observaciones']; ?>">
        <br>

        <input type="submit" name="enviar" value="Grabar">
        <input type="submit" value="Cancelar" form="volver">
    </form>
    <?php } ?>
    <form action="turno_caja_panel.php" id="volver" method="post"></form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
