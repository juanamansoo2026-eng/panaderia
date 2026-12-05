<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id_venta = $_REQUEST['id_venta'];
require_once("conexion.php");

$venta = mysqli_fetch_assoc(mysqli_query($conex, "SELECT ventas.*, clientes.nombre AS c_nombre, clientes.apellido AS c_apellido,
    empleados.nombre AS e_nombre, empleados.apellido AS e_apellido,
    anulo.nombre AS a_nombre, anulo.apellido AS a_apellido
    FROM ventas
    INNER JOIN clientes ON clientes.id_cliente = ventas.cliente_id
    INNER JOIN empleados ON empleados.id_empleado = ventas.empleado_id
    LEFT JOIN empleados AS anulo ON anulo.username = ventas.usuario_anulacion
    WHERE id_venta = '$id_venta'"));

$detalle = mysqli_query($conex, "SELECT productos.nombre, cantidad, precio_unitario
    FROM detalle_venta
    INNER JOIN productos ON productos.id_producto = detalle_venta.producto_id
    WHERE venta_id = '$id_venta'");

mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Venta - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 700px; max-width: 96%;">

    <?php if (!$venta) { ?>
        <h2 style="text-align: center">Venta no encontrada</h2>
    <?php } else {
        $estado_venta = ($venta['estado_venta'] == 'Anulado') ? 'Anulado' : 'Confirmado'; ?>

        <h2 style="text-align: center">Venta N° <?php echo $venta['id_venta']; ?></h2>
        <p style="text-align: center">
            <span class="bakery-badge"><?php echo $estado_venta; ?></span><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($venta['fecha'])); ?><br>
            Cliente: <b><?php echo $venta['c_nombre'] . ' ' . $venta['c_apellido']; ?></b><br>
            Vendedor: <?php echo $venta['e_nombre'] . ' ' . $venta['e_apellido']; ?><br>
            Caja: <?php echo $venta['turno_caja_id'] ? 'N° ' . $venta['turno_caja_id'] : '-'; ?> - Pago: <?php echo $venta['forma_pago']; ?>
        </p>

        <?php if ($estado_venta == 'Anulado') { ?>
            <p style="text-align: center">
                Anulada el <?php echo date('d/m/Y H:i', strtotime($venta['fecha_anulacion'])); ?>
                por <?php echo $venta['a_nombre'] ? $venta['a_nombre'] . ' ' . $venta['a_apellido'] : $venta['usuario_anulacion']; ?><br>
                Motivo: <?php echo $venta['motivo_anulacion']; ?>
            </p>
        <?php } ?>

        <table>
            <thead><tr><th>Producto</th><th>Cantidad</th><th>P. Unitario</th><th>Subtotal</th></tr></thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($detalle)) { ?>
                <tr>
                    <td><?php echo $row['nombre']; ?></td>
                    <td><?php echo $row['cantidad']; ?></td>
                    <td>$<?php echo number_format($row['precio_unitario'], 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($row['cantidad'] * $row['precio_unitario'], 2, ',', '.'); ?></td>
                </tr>
            <?php } ?>
                <tr><td colspan="3" style="text-align: right;">Subtotal:</td><td>$<?php echo number_format($venta['subtotal'], 2, ',', '.'); ?></td></tr>
                <tr><td colspan="3" style="text-align: right;">Descuento:</td><td><?php echo $venta['descuento'] + 0; ?>%</td></tr>
                <tr><td colspan="3" style="text-align: right;"><b>Total:</b></td><td><b>$<?php echo number_format($venta['total'], 2, ',', '.'); ?></b></td></tr>
            </tbody>
        </table>

        <div class="resultado-acciones" style="margin-top: 20px;">
            <a class="button" href="ventas_pdf.php?id_venta=<?php echo $venta['id_venta']; ?>" target="_blank">Comprobante PDF</a>
            <?php if ($estado_venta == 'Confirmado' && puedeAbrirPagina($_SESSION['id_rol'], 'ventas_anular.php')) { ?>
                <a class="button button-outline" href="ventas_anular.php?id_venta=<?php echo $venta['id_venta']; ?>">Anular</a>
            <?php } ?>
        </div>
    <?php } ?>

        <div class="resultado-acciones" style="margin-top: 10px;">
            <a class="button button-outline" href="ventas_panel.php">Volver</a>
        </div>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
