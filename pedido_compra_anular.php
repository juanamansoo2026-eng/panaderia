<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id_pedido_compra = $_REQUEST['id_pedido_compra'];
require_once("conexion.php");
$compra = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_pedido_compra, total, cantidad, fecha, estado_compra, proveedor.nombre, proveedor.apellido, materia_prima.nombre_mp
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
    WHERE id_pedido_compra = '$id_pedido_compra'"));
mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anular Compra - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px; text-align: center;">
    <h2>Anular Compra - Panadería M</h2>

    <?php if (!$compra || $compra['estado_compra'] == 'Anulado') { ?>
        <p>La compra no existe o ya está anulada.</p>
    <?php } else { ?>
        <h3>Compra N° <?php echo $compra['id_pedido_compra']; ?></h3>
        <p>
            Proveedor: <b><?php echo $compra['nombre'] . ' ' . $compra['apellido']; ?></b><br>
            <?php echo $compra['cantidad'] . ' x ' . $compra['nombre_mp']; ?> - Total: <b>$<?php echo number_format($compra['total'], 2, ',', '.'); ?></b><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($compra['fecha'])); ?>
        </p>
        <form action="anular_pedido_compra.php" method="post" autocomplete="off">
            <input type="hidden" name="id_pedido_compra" value="<?php echo $compra['id_pedido_compra']; ?>">
            <label>Motivo:</label>
            <input type="text" name="motivo" maxlength="255" required>
            <input type="submit" name="anular" value="Anular">
            <input type="submit" value="Cancelar" form="volver">
        </form>
    <?php } ?>
    <form action="pedido_compra_panel.php" id="volver"></form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
