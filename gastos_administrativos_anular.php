<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id_gasto = (int) $_REQUEST['id_gasto'];
require_once("conexion.php");
$gasto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_gasto, descripcion, nombre_categoria, monto, fecha, gastos_administrativos.baja
    FROM gastos_administrativos
    INNER JOIN categoria_gasto ON categoria_gasto.id_categoria_gasto = gastos_administrativos.categoria_gasto_id
    WHERE id_gasto = '$id_gasto'"));
mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anular Gasto - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px; text-align: center;">
    <h2>Anular Gasto - Panadería M</h2>

    <?php if (!$gasto || $gasto['baja'] == 0) { ?>
        <p>El gasto no existe o ya está anulado.</p>
    <?php } else { ?>
        <h3>Gasto N° <?php echo $gasto['id_gasto']; ?></h3>
        <p>
            <?php echo htmlspecialchars($gasto['descripcion']); ?> - <?php echo htmlspecialchars($gasto['nombre_categoria']); ?><br>
            Monto: <b>$<?php echo number_format($gasto['monto'], 2, ',', '.'); ?></b><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($gasto['fecha'])); ?><br>
            La plata vuelve al capital total.
        </p>
        <form action="anular_gastos_administrativos.php" method="post" autocomplete="off">
            <input type="hidden" name="id_gasto" value="<?php echo $gasto['id_gasto']; ?>">
            <label>Motivo:</label>
            <input type="text" name="motivo" maxlength="150" required>
            <input type="submit" name="anular" value="Anular">
            <input type="submit" value="Cancelar" form="volver">
        </form>
    <?php } ?>
    <form action="gastos_administrativos_panel.php" id="volver"></form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
