<?php
require_once __DIR__ . '/auth.php';
?>
<?php
// DETALLE DE UNA CAJA: si está abierta se puede cerrar
$id_turno = $_REQUEST['id_turno'];
require_once("conexion.php");

$caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT turno_caja.*, empleados.nombre, empleados.apellido
    FROM turno_caja
    INNER JOIN empleados ON empleados.id_empleado = turno_caja.empleado_id
    WHERE id_turno = '$id_turno'"));

if ($caja) {
    // TOTALES DE LA CAJA
    $totales = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado') AS ventas_total,
        (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado' AND forma_pago = 'efectivo') AS ventas_efectivo,
        (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado' AND forma_pago = 'tarjeta') AS ventas_tarjeta,
        (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado' AND forma_pago = 'transferencia') AS ventas_transferencia,
        (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE turno_id = '$id_turno' AND estado_compra <> 'Anulado' AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Compra #', pedido_compra.id_pedido_compra))) AS compras,
        (SELECT IFNULL(SUM(monto), 0) FROM gastos_administrativos WHERE turno_id = '$id_turno' AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Gasto #', gastos_administrativos.id_gasto)) AND gastos_administrativos.baja = 1) AS gastos"));
    $esperado = $caja['monto_inicial'] + $totales['ventas_efectivo'] - $totales['compras'] - $totales['gastos'];
    $abierta = ($caja['estado'] == 'ABIERTO');

    // VENTAS POR FORMA DE PAGO
    $ventas = mysqli_query($conex, "SELECT forma_pago, COUNT(*) AS cantidad, SUM(total) AS total
        FROM ventas WHERE turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado' GROUP BY forma_pago");

    // PRODUCTOS VENDIDOS
    $productos = mysqli_query($conex, "SELECT productos.nombre, SUM(detalle_venta.cantidad) AS cantidad,
        SUM(detalle_venta.cantidad * detalle_venta.precio_unitario) AS total
        FROM detalle_venta
        INNER JOIN ventas ON ventas.id_venta = detalle_venta.venta_id
        INNER JOIN productos ON productos.id_producto = detalle_venta.producto_id
        WHERE ventas.turno_caja_id = '$id_turno' AND estado_venta <> 'Anulado'
        GROUP BY productos.nombre ORDER BY cantidad DESC");

    // COMPRAS A PROVEEDORES
    $compras = mysqli_query($conex, "SELECT materia_prima.nombre_mp, proveedor.nombre, proveedor.apellido, cantidad, pedido_compra.total
        FROM pedido_compra
        INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
        INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
        WHERE pedido_compra.turno_id = '$id_turno' AND estado_compra <> 'Anulado' AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Compra #', pedido_compra.id_pedido_compra))");

    // GASTOS
    $gastos = mysqli_query($conex, "SELECT descripcion, nombre_categoria, monto
        FROM gastos_administrativos
        INNER JOIN categoria_gasto ON categoria_gasto.id_categoria_gasto = gastos_administrativos.categoria_gasto_id
        WHERE turno_id = '$id_turno' AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Gasto #', gastos_administrativos.id_gasto)) AND gastos_administrativos.baja = 1");
}
mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Caja - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <style>
        .detalle td.num { text-align: right; white-space: nowrap; }
        .fila-total td { font-weight: 700; }
        .form-container h2 { display: block; text-align: center !important; margin-bottom: 6px; }
        .datos-caja { text-align: center; color: #7A6257; margin-bottom: 18px; }
        .detalle th:first-child { text-align: left; }
        .detalle th:not(:first-child) { text-align: right; }
        .campos-cierre { display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px; margin-top: 20px; }
        .acciones-cierre { display: flex; justify-content: center; gap: 10px; margin-top: 10px; }
        .form-container h3 { margin-top: 26px !important; }
        @media (max-width: 600px) { .campos-cierre { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 760px; max-width: 96%;">

    <?php if (!$caja) { ?>
        <h2 style="text-align: center">Caja no encontrada</h2>
        <div class="resultado-acciones"><a class="button button-outline" href="turno_caja_panel.php">Volver</a></div>
    <?php } else { ?>

        <h2 style="text-align: center"><?php echo $abierta ? 'Cerrar Caja' : 'Detalle de Caja'; ?> N° <?php echo $caja['id_turno']; ?></h2>
        <p class="datos-caja">
            Abrió: <b><?php echo $caja['nombre'] . ' ' . $caja['apellido']; ?></b> -
            <?php echo date('d/m/Y H:i', strtotime($caja['fecha_apertura'])); ?>
            <?php if (!$abierta && substr($caja['fecha_cierre'], 0, 4) != '0000') { ?>
                <br>Cierre: <?php echo date('d/m/Y H:i', strtotime($caja['fecha_cierre'])); ?>
            <?php } ?>
            <?php if ($caja['observaciones'] != '') { ?>
                <br><?php echo $caja['observaciones']; ?>
            <?php } ?>
        </p>

        <!-- ARQUEO -->
        <table class="detalle">
            <tbody>
                <tr><td>Monto inicial</td><td class="num">$<?php echo number_format($caja['monto_inicial'], 2, ',', '.'); ?></td></tr>
                <tr><td>+ Ventas en efectivo</td><td class="num">$<?php echo number_format($totales['ventas_efectivo'], 2, ',', '.'); ?></td></tr>
                <?php if ($totales['compras'] > 0) { // solo cajas viejas: hoy las compras salen del presupuesto, no de la caja ?>
                <tr><td>- Compras</td><td class="num">$<?php echo number_format($totales['compras'], 2, ',', '.'); ?></td></tr>
                <?php } ?>
                <?php if ($totales['gastos'] > 0) { // solo cajas viejas: hoy los gastos salen del capital, no de la caja ?>
                <tr><td>- Gastos</td><td class="num">$<?php echo number_format($totales['gastos'], 2, ',', '.'); ?></td></tr>
                <?php } ?>
                <tr><td>+ Ventas con tarjeta</td><td class="num">$<?php echo number_format($totales['ventas_tarjeta'], 2, ',', '.'); ?></td></tr>
                <tr><td>+ Ventas por transferencia</td><td class="num">$<?php echo number_format($totales['ventas_transferencia'], 2, ',', '.'); ?></td></tr>
                <tr class="fila-total"><td>Total de la caja</td><td class="num">$<?php echo number_format($esperado + $totales['ventas_tarjeta'] + $totales['ventas_transferencia'], 2, ',', '.'); ?></td></tr>
                <tr class="fila-total"><td>Efectivo esperado (a contar)</td><td class="num">$<?php echo number_format($esperado, 2, ',', '.'); ?></td></tr>
                <?php if (!$abierta) { ?>
                    <tr class="fila-total"><td>Efectivo contado</td><td class="num">$<?php echo number_format($caja['monto_final'], 2, ',', '.'); ?></td></tr>
                    <tr><td>Diferencia</td><td class="num">$<?php echo number_format($caja['monto_final'] - $esperado, 2, ',', '.'); ?></td></tr>
                <?php } ?>
            </tbody>
        </table>

        <?php if ($abierta) { ?>
        <!-- CIERRE -->
        <form action="cierre_turno_caja.php" method="post" autocomplete="off">
            <input type="hidden" name="id_turno" value="<?php echo $caja['id_turno']; ?>">
            <div class="campos-cierre">
                <div>
                    <label>Efectivo contado ($):</label>
                    <input type="number" step="0.01" min="0" name="monto_final" required>
                </div>
                <div>
                    <label>Observaciones:</label>
                    <input type="text" name="observaciones" maxlength="200">
                </div>
            </div>
            <div class="acciones-cierre">
                <button type="submit" name="enviar" value="Cerrar Caja">Cerrar Caja</button>
                <a class="button button-outline" href="turno_caja_panel.php">Cancelar</a>
            </div>
        </form>
        <?php } ?>

        <!-- VENTAS POR FORMA DE PAGO -->
        <h3 style="margin-top: 20px;">Ventas</h3>
        <table class="detalle">
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($ventas)) { ?>
                    <tr><td><?php echo ucfirst($row['forma_pago']) . ' (' . $row['cantidad'] . ')'; ?></td><td class="num">$<?php echo number_format($row['total'], 2, ',', '.'); ?></td></tr>
                <?php } ?>
                <tr class="fila-total"><td>Total vendido</td><td class="num">$<?php echo number_format($totales['ventas_total'], 2, ',', '.'); ?></td></tr>
            </tbody>
        </table>

        <!-- PRODUCTOS VENDIDOS -->
        <h3 style="margin-top: 20px;">Productos vendidos</h3>
        <table class="detalle">
            <thead><tr><th>Producto</th><th>Cantidad</th><th>Total</th></tr></thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($productos)) { ?>
                    <tr><td><?php echo $row['nombre']; ?></td><td class="num"><?php echo $row['cantidad']; ?></td><td class="num">$<?php echo number_format($row['total'], 2, ',', '.'); ?></td></tr>
                <?php } ?>
            </tbody>
        </table>

        <!-- COMPRAS (solo cajas viejas: hoy las compras salen del presupuesto, no de la caja) -->
        <?php if ($totales['compras'] > 0) { ?>
        <h3 style="margin-top: 20px;">Compras a proveedores</h3>
        <table class="detalle">
            <thead><tr><th>Materia prima</th><th>Proveedor</th><th>Cantidad</th><th>Total</th></tr></thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($compras)) { ?>
                    <tr><td><?php echo $row['nombre_mp']; ?></td><td><?php echo $row['nombre'] . ' ' . $row['apellido']; ?></td><td class="num"><?php echo $row['cantidad']; ?></td><td class="num">$<?php echo number_format($row['total'], 2, ',', '.'); ?></td></tr>
                <?php } ?>
            </tbody>
        </table>
        <?php } ?>

        <!-- GASTOS (solo cajas viejas: hoy los gastos salen del capital, no de la caja) -->
        <?php if ($totales['gastos'] > 0) { ?>
        <h3 style="margin-top: 20px;">Gastos</h3>
        <table class="detalle">
            <thead><tr><th>Descripción</th><th>Categoría</th><th>Monto</th></tr></thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($gastos)) { ?>
                    <tr><td><?php echo $row['descripcion']; ?></td><td><?php echo $row['nombre_categoria']; ?></td><td class="num">$<?php echo number_format($row['monto'], 2, ',', '.'); ?></td></tr>
                <?php } ?>
            </tbody>
        </table>
        <?php } ?>

        <?php if (!$abierta) { // si está abierta ya está el botón Cancelar arriba ?>
        <div class="acciones-cierre" style="margin-top: 20px;">
            <a class="button button-outline" href="turno_caja_panel.php">Volver</a>
        </div>
        <?php } ?>
    <?php } ?>

    </div>
    <?php include("footer.php"); ?>
</body>
</html>
