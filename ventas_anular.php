<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id_venta = $_REQUEST['id_venta'];
require_once("conexion.php");
$venta = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_venta, total, fecha, estado_venta, clientes.nombre, clientes.apellido
    FROM ventas
    INNER JOIN clientes ON clientes.id_cliente = ventas.cliente_id
    WHERE id_venta = '$id_venta'"));

// PRODUCTOS DE LA VENTA que se van a anular
$detalle = '';
$items = mysqli_query($conex, "SELECT productos.nombre, cantidad
    FROM detalle_venta
    INNER JOIN productos ON productos.id_producto = detalle_venta.producto_id
    WHERE venta_id = '$id_venta'");
while ($row = mysqli_fetch_assoc($items)) {
    $detalle .= $row['cantidad'] . ' x ' . $row['nombre'] . '<br>';
}
mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anular Venta - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px; text-align: center;">
    <h2>Anular Venta - Panadería M</h2>

    <?php if (!$venta || $venta['estado_venta'] == 'Anulado') { ?>
        <p>La venta no existe o ya está anulada.</p>
    <?php } else { ?>
        <h3>Venta N° <?php echo $venta['id_venta']; ?></h3>
        <p>
            Cliente: <b><?php echo $venta['nombre'] . ' ' . $venta['apellido']; ?></b><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($venta['fecha'])); ?>
        </p>
        <p><?php echo $detalle; ?></p>
        <p>Total: <b>$<?php echo number_format($venta['total'], 2, ',', '.'); ?></b></p>
        <form action="anular_ventas.php" method="post" autocomplete="off">
            <input type="hidden" name="id_venta" value="<?php echo $venta['id_venta']; ?>">
            <label>Motivo:</label>
            <input type="text" name="motivo" maxlength="255" required>
            <input type="submit" name="anular" value="Anular">
            <input type="submit" value="Cancelar" form="volver">
        </form>
    <?php } ?>
    <form action="ventas_panel.php" id="volver"></form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
