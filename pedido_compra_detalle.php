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

// TODO EL PEDIDO: las materias primas que se cargaron juntas (mismo proveedor, fecha y empleado)
if ($compra) {
    $proveedor_id = $compra['proveedor_id'];
    $fecha = $compra['fecha'];
    $empleado_id = $compra['empleado_id'];
    $filtro_empleado = ($empleado_id == '') ? "pedido_compra.empleado_id IS NULL" : "pedido_compra.empleado_id = '$empleado_id'"; // compras viejas sin empleado
    $items = mysqli_query($conex, "SELECT pedido_compra.*, materia_prima.nombre_mp,
        anulo.nombre AS a_nombre, anulo.apellido AS a_apellido
        FROM pedido_compra
        INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
        LEFT JOIN empleados AS anulo ON anulo.username = pedido_compra.usuario_anulacion
        WHERE pedido_compra.proveedor_id = '$proveedor_id' AND pedido_compra.fecha = '$fecha' AND $filtro_empleado
        ORDER BY pedido_compra.id_pedido_compra") or die ("Ocurrió un error. Volvé e intentá de nuevo.");

    // NÚMERO, TOTAL Y ESTADO DEL PEDIDO
    $numero = '';
    $total_pedido = 0;
    $cant_items = 0;
    $cant_anuladas = 0;
    $filas = [];
    while ($row = mysqli_fetch_assoc($items)) {
        if ($numero == '') {
            $numero = $row['id_pedido_compra'];
        }
        $cant_items++;
        if ($row['estado_compra'] == 'Anulado') {
            $cant_anuladas++;
        } else {
            $total_pedido += $row['total'];
        }
        $filas[] = $row;
    }
    $estado_pedido = ($cant_anuladas == $cant_items) ? 'Anulado' : 'Confirmado';
}
$puede_anular = puedeAbrirPagina($_SESSION['id_rol'], 'pedido_compra_anular.php');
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

        <h2 style="text-align: center">Compra N° <?php echo $numero; ?></h2>
        <p style="text-align: center">
            <span class="bakery-badge"><?php echo $estado_pedido; if ($estado_pedido == 'Confirmado' && $cant_anuladas > 0) { echo ' (' . $cant_anuladas . ' anulada' . ($cant_anuladas > 1 ? 's' : '') . ')'; } ?></span><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($compra['fecha'])); ?><br>
            Proveedor: <b><?php echo $compra['nombre'] . ' ' . $compra['apellido']; ?></b><?php if ($compra['razon_social'] != '') { echo ' (' . $compra['razon_social'] . ')'; } ?><br>
            Registró: <?php echo $compra['e_nombre'] ? $compra['e_nombre'] . ' ' . $compra['e_apellido'] : '-'; ?>
        </p>

        <table>
            <thead><tr><th>Materia prima</th><th>Marca</th><th>Cantidad</th><th>P. Unitario</th><th>Total</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($filas as $row) { ?>
                <tr>
                    <td><?php echo $row['nombre_mp']; ?></td>
                    <td><?php echo $row['marca_pc']; ?></td>
                    <td><?php echo $row['cantidad']; ?></td>
                    <td>$<?php echo number_format($row['precio'], 2, ',', '.'); ?></td>
                    <td><b>$<?php echo number_format($row['total'], 2, ',', '.'); ?></b></td>
                    <td>
                        <?php if ($row['estado_compra'] == 'Anulado') { ?>
                            <span title="<?php echo date('d/m/Y H:i', strtotime($row['fecha_anulacion'])) . ' - ' . ($row['a_nombre'] ? $row['a_nombre'] . ' ' . $row['a_apellido'] : $row['usuario_anulacion']) . ' - ' . htmlspecialchars($row['motivo_anulacion']); ?>">Anulada</span>
                        <?php } else { ?>
                            Confirmada
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
                <tr>
                    <td colspan="4" style="text-align:right;"><b>Total del pedido:</b></td>
                    <td colspan="2"><b>$<?php echo number_format($total_pedido, 2, ',', '.'); ?></b></td>
                </tr>
            </tbody>
        </table>

        <div class="resultado-acciones" style="margin-top: 20px;">
            <a class="button" href="pedido_compra_pdf.php?id_pedido_compra=<?php echo $numero; ?>" target="_blank">Comprobante PDF</a>
            <?php if ($estado_pedido == 'Confirmado' && $puede_anular) { ?>
                <a class="button button-outline" href="pedido_compra_anular.php?id_pedido_compra=<?php echo $numero; ?>">Anular</a>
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
