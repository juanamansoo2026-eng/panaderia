<?php
require_once __DIR__ . '/auth.php';
?>
<?php
// PRODUCTOS VENDIDOS EN UNA CAJA (sin ventas anuladas)
$id_turno = $_REQUEST['id_turno'];
require_once("conexion.php");

$caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT turno_caja.*, empleados.nombre, empleados.apellido
    FROM turno_caja
    INNER JOIN empleados ON empleados.id_empleado = turno_caja.empleado_id
    WHERE id_turno = '$id_turno'"));

if ($caja) {
    $productos = mysqli_query($conex, "SELECT productos.nombre, SUM(detalle_venta.cantidad) AS cantidad,
        SUM(detalle_venta.cantidad * detalle_venta.precio_unitario) AS total
        FROM detalle_venta
        INNER JOIN ventas ON ventas.id_venta = detalle_venta.venta_id
        INNER JOIN productos ON productos.id_producto = detalle_venta.producto_id
        WHERE ventas.turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado'
        GROUP BY productos.nombre ORDER BY cantidad DESC")
    or die("problema en la consulta" . mysqli_error($conex));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos vendidos - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <style>
        .detalle td.num { text-align: right; white-space: nowrap; }
        .fila-total td { font-weight: 700; }
        .form-container h2 { display: block; text-align: center !important; margin-bottom: 6px; }
        .datos-caja { text-align: center; color: #7A6257; margin-bottom: 18px; }
        .detalle th:first-child { text-align: left; }
        .detalle th:not(:first-child) { text-align: right; }
        .acciones-cierre { display: flex; justify-content: center; gap: 10px; margin-top: 20px; }
    </style>
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 760px; max-width: 96%;">

    <?php if (!$caja) { ?>
        <h2>Caja no encontrada</h2>
    <?php } else { ?>
        <h2>Productos vendidos - Caja N° <?php echo $caja['id_turno']; ?></h2>
        <p class="datos-caja">
            Abrió: <b><?php echo $caja['nombre'] . ' ' . $caja['apellido']; ?></b> -
            <?php echo date('d/m/Y H:i', strtotime($caja['fecha_apertura'])); ?>
        </p>

        <table class="detalle">
            <thead><tr><th>Producto</th><th>Cantidad</th><th>Total</th></tr></thead>
            <tbody>
                <?php
                $cantidad_total = 0;
                $importe_total = 0;
                while ($row = mysqli_fetch_assoc($productos)) {
                    $cantidad_total += $row['cantidad'];
                    $importe_total += $row['total'];
                ?>
                    <tr><td><?php echo $row['nombre']; ?></td><td class="num"><?php echo $row['cantidad']; ?></td><td class="num">$<?php echo number_format($row['total'], 2, ',', '.'); ?></td></tr>
                <?php } ?>
                <tr class="fila-total"><td>Total</td><td class="num"><?php echo $cantidad_total; ?></td><td class="num">$<?php echo number_format($importe_total, 2, ',', '.'); ?></td></tr>
            </tbody>
        </table>
    <?php } ?>

        <div class="acciones-cierre">
            <a class="button button-outline" href="<?php echo $caja ? 'turno_caja_cierre.php?id_turno=' . $caja['id_turno'] : 'turno_caja_panel.php'; ?>">Volver</a>
        </div>
    </div>
    <?php mysqli_close($conex); ?>
    <?php include("footer.php"); ?>
</body>
</html>
