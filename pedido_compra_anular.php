<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id_pedido_compra = $_REQUEST['id_pedido_compra'];
require_once("conexion.php");
$compra = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_pedido_compra, pedido_compra.proveedor_id, fecha, empleado_id, proveedor.nombre, proveedor.apellido
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    WHERE id_pedido_compra = '$id_pedido_compra'"));

// TODO EL PEDIDO: las materias primas que se cargaron juntas (mismo proveedor, fecha y empleado)
$numero = '';
$total_pedido = 0;
$detalle = '';
if ($compra) {
    $proveedor_id = $compra['proveedor_id'];
    $fecha = $compra['fecha'];
    $empleado_id = $compra['empleado_id'];
    $filtro_empleado = ($empleado_id == '') ? "pedido_compra.empleado_id IS NULL" : "pedido_compra.empleado_id = '$empleado_id'"; // compras viejas sin empleado
    $items = mysqli_query($conex, "SELECT id_pedido_compra, cantidad, total, estado_compra, materia_prima.nombre_mp
        FROM pedido_compra
        INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
        WHERE pedido_compra.proveedor_id = '$proveedor_id' AND pedido_compra.fecha = '$fecha' AND $filtro_empleado
        ORDER BY pedido_compra.id_pedido_compra");
    while ($row = mysqli_fetch_assoc($items)) {
        if ($numero == '') {
            $numero = $row['id_pedido_compra'];
        }
        if ($row['estado_compra'] != 'Anulado') {
            $total_pedido += $row['total'];
            $detalle .= $row['cantidad'] . ' x ' . $row['nombre_mp'] . '<br>';
        }
    }
}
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

    <?php if (!$compra || $detalle == '') { ?>
        <p>La compra no existe o ya está anulada.</p>
    <?php } else { ?>
        <h3>Compra N° <?php echo $numero; ?></h3>
        <p>
            Proveedor: <b><?php echo $compra['nombre'] . ' ' . $compra['apellido']; ?></b><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($compra['fecha'])); ?>
        </p>
        <p><?php echo $detalle; ?></p>
        <p>Total: <b>$<?php echo number_format($total_pedido, 2, ',', '.'); ?></b></p>
        <form action="anular_pedido_compra.php" method="post" autocomplete="off">
            <input type="hidden" name="id_pedido_compra" value="<?php echo $numero; ?>">
            <label>Motivo:</label>
            <input type="text" name="motivo" maxlength="255" required>
            <input type="submit" name="anular" value="Anular">
            <input type="submit" value="Cancelar" form="volver">
        </form>
    <?php } ?>
    <form action="pedido_compra_detalle.php" id="volver">
        <input type="hidden" name="id_pedido_compra" value="<?php echo $id_pedido_compra; ?>">
    </form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
