<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id_pedido_compra = $_REQUEST['id_pedido_compra'];
require_once("conexion.php");

$compra = mysqli_fetch_assoc(mysqli_query($conex, "SELECT pedido_compra.*, proveedor.nombre, proveedor.apellido, proveedor.razon_social,
    materia_prima.nombre_mp, empleados.nombre AS e_nombre, empleados.apellido AS e_apellido,
    anulo.nombre AS a_nombre, anulo.apellido AS a_apellido
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
    LEFT JOIN empleados ON empleados.id_empleado = pedido_compra.empleado_id
    LEFT JOIN empleados AS anulo ON anulo.username = pedido_compra.usuario_anulacion
    WHERE id_pedido_compra = '$id_pedido_compra'"));
mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Compra - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 700px; max-width: 96%;">

    <?php if (!$compra) { ?>
        <h2 style="text-align: center">Compra no encontrada</h2>
    <?php } else { ?>

        <h2 style="text-align: center">Compra N° <?php echo $compra['id_pedido_compra']; ?></h2>
        <p style="text-align: center">
            <span class="bakery-badge"><?php echo $compra['estado_compra']; ?></span><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($compra['fecha'])); ?><br>
            Proveedor: <b><?php echo $compra['nombre'] . ' ' . $compra['apellido']; ?></b><?php if ($compra['razon_social'] != '') { echo ' (' . $compra['razon_social'] . ')'; } ?><br>
            Registró: <?php echo $compra['e_nombre'] ? $compra['e_nombre'] . ' ' . $compra['e_apellido'] : '-'; ?>
        </p>

        <?php if ($compra['estado_compra'] == 'Anulado') { ?>
            <p style="text-align: center">
                Anulada el <?php echo date('d/m/Y H:i', strtotime($compra['fecha_anulacion'])); ?>
                por <?php echo $compra['a_nombre'] ? $compra['a_nombre'] . ' ' . $compra['a_apellido'] : $compra['usuario_anulacion']; ?><br>
                Motivo: <?php echo $compra['motivo_anulacion']; ?>
            </p>
        <?php } ?>

        <table>
            <thead><tr><th>Materia prima</th><th>Marca</th><th>Cantidad</th><th>P. Unitario</th><th>Total</th></tr></thead>
            <tbody>
                <tr>
                    <td><?php echo $compra['nombre_mp']; ?></td>
                    <td><?php echo $compra['marca_pc']; ?></td>
                    <td><?php echo $compra['cantidad']; ?></td>
                    <td>$<?php echo number_format($compra['precio'], 2, ',', '.'); ?></td>
                    <td><b>$<?php echo number_format($compra['total'], 2, ',', '.'); ?></b></td>
                </tr>
            </tbody>
        </table>

        <div class="resultado-acciones" style="margin-top: 20px;">
            <a class="button" href="pedido_compra_pdf.php?id_pedido_compra=<?php echo $compra['id_pedido_compra']; ?>" target="_blank">Comprobante PDF</a>
            <?php if ($compra['estado_compra'] == 'Confirmado' && puedeAbrirPagina($_SESSION['id_rol'], 'pedido_compra_anular.php')) { ?>
                <a class="button button-outline" href="pedido_compra_anular.php?id_pedido_compra=<?php echo $compra['id_pedido_compra']; ?>">Anular</a>
            <?php } ?>
        </div>
    <?php } ?>

        <div class="resultado-acciones" style="margin-top: 10px;">
            <a class="button button-outline" href="pedido_compra_panel.php">Volver</a>
        </div>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
