<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    require_once("conexion.php");

    // DETALLE DE UN MOVIMIENTO DEL CAPITAL y de lo que lo generó (caja, venta, compra, gasto o ingreso anulado)
    $id = (int) $_GET['id'];

    $registro = mysqli_fetch_assoc(mysqli_query($conex, "SELECT * FROM registros_financieros WHERE id_registro_financiero = '$id'"));
    if (!$registro) {
        mysqli_close($conex);
        header('location: registros_financieros_panel.php');
        exit();
    }

    // CAJA
    $caja = false;
    if ($registro['turno_caja_id'] != '') {
        $id_caja = (int) $registro['turno_caja_id'];
        $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno, fecha_apertura, fecha_cierre, monto_inicial, monto_final, estado,
            empleados.nombre, empleados.apellido
            FROM turno_caja INNER JOIN empleados ON empleados.id_empleado = turno_caja.empleado_id
            WHERE id_turno = '$id_caja'"));
    }

    // VENTA
    $venta = false;
    if ($registro['venta_id'] != '') {
        $id_venta = (int) $registro['venta_id'];
        $venta = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_venta, ventas.fecha, total, forma_pago, estado_venta, motivo_anulacion,
            clientes.nombre, clientes.apellido
            FROM ventas INNER JOIN clientes ON clientes.id_cliente = ventas.cliente_id
            WHERE id_venta = '$id_venta'"));
    }

    // COMPRA (todo el pedido: mismo proveedor, fecha y empleado)
    $compra = false;
    $materias = '';
    if ($registro['pedido_compra_id'] != '') {
        $id_compra = (int) $registro['pedido_compra_id'];
        $compra = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_pedido_compra, pedido_compra.proveedor_id, pedido_compra.fecha, pedido_compra.empleado_id,
            proveedor.nombre, proveedor.apellido, empleados.nombre AS e_nombre, empleados.apellido AS e_apellido
            FROM pedido_compra INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
            LEFT JOIN empleados ON empleados.id_empleado = pedido_compra.empleado_id
            WHERE id_pedido_compra = '$id_compra'"));
        if ($compra) {
            $proveedor_id = $compra['proveedor_id'];
            $fecha_compra = $compra['fecha'];
            $filtro_empleado = ($compra['empleado_id'] == '') ? "empleado_id IS NULL" : "empleado_id = '" . $compra['empleado_id'] . "'";
            $renglones = mysqli_query($conex, "SELECT materia_prima.nombre_mp, cantidad, total, estado_compra FROM pedido_compra
                INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
                WHERE pedido_compra.proveedor_id = '$proveedor_id' AND pedido_compra.fecha = '$fecha_compra' AND $filtro_empleado");
            $compra['total'] = 0;
            $compra['anulado'] = true;
            while ($row = mysqli_fetch_assoc($renglones)) {
                $materias .= ($materias == '' ? '' : ', ') . $row['nombre_mp'] . ' x' . $row['cantidad'];
                $compra['total'] += $row['total'];
                if ($row['estado_compra'] != 'Anulado') { $compra['anulado'] = false; }
            }
        }
    }

    // GASTO
    $gasto = false;
    if ($registro['gasto_id'] != '') {
        $id_gasto = (int) $registro['gasto_id'];
        $gasto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_gasto, descripcion, monto, empleado, gastos_administrativos.fecha,
            gastos_administrativos.baja, categoria_gasto.nombre_categoria
            FROM gastos_administrativos INNER JOIN categoria_gasto ON categoria_gasto.id_categoria_gasto = gastos_administrativos.categoria_gasto_id
            WHERE id_gasto = '$id_gasto'"));
    }

    // INGRESO QUE ESTE MOVIMIENTO ANULÓ
    $anulo_a = false;
    if ($registro['registro_anulado_id'] != '') {
        $id_anulado = (int) $registro['registro_anulado_id'];
        $anulo_a = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_registro_financiero, fecha, monto, desripcion FROM registros_financieros
            WHERE id_registro_financiero = '$id_anulado'"));
    }

    // ¿ESTE MOVIMIENTO FUE ANULADO?
    $anulado_por = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_registro_financiero, fecha, desripcion FROM registros_financieros
        WHERE registro_anulado_id = '$id'"));
    mysqli_close($conex);

    $entro = ($registro['tipo'] == 'INGRESO');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Movimiento del capital - Panadería M</title>
    <style>
        .detalle th { text-align: left; width: 35%; }
    </style>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="container" style="max-width: 800px;">
        <h2 style="text-align: center;">Movimiento N° <?php echo $registro['id_registro_financiero']; ?></h2>

        <table class="detalle">
            <tr><th>Fecha</th><td><?php echo date('d/m/Y H:i', strtotime($registro['fecha'])); ?></td></tr>
            <tr><th><?php echo $entro ? 'Entró' : 'Salió'; ?></th><td><b>$<?php echo number_format($registro['monto'], 2, ',', '.'); ?></b></td></tr>
            <tr><th>Detalle</th><td><?php echo htmlspecialchars($registro['desripcion']); ?></td></tr>
            <?php if ($anulado_por) { ?>
            <tr><th>Estado</th><td><span class="bakery-badge">Anulado</span> el <?php echo date('d/m/Y H:i', strtotime($anulado_por['fecha'])); ?>
                (<a href="registros_financieros_detalle.php?id=<?php echo $anulado_por['id_registro_financiero']; ?>">ver anulación</a>)</td></tr>
            <?php } ?>
        </table>

        <?php if ($caja) { ?>
        <h3 style="margin-top: 25px;">Caja N° <?php echo $caja['id_turno']; ?></h3>
        <table class="detalle">
            <tr><th>Abrió</th><td><?php echo htmlspecialchars($caja['nombre'] . ' ' . $caja['apellido']); ?> - <?php echo date('d/m/Y H:i', strtotime($caja['fecha_apertura'])); ?></td></tr>
            <tr><th>Monto inicial</th><td>$<?php echo number_format($caja['monto_inicial'], 2, ',', '.'); ?></td></tr>
            <tr><th>Estado</th><td><?php echo $caja['estado']; ?><?php if ($caja['estado'] == 'CERRADO') { echo ' - ' . date('d/m/Y H:i', strtotime($caja['fecha_cierre'])) . ' - contado $' . number_format($caja['monto_final'], 2, ',', '.'); } ?></td></tr>
        </table>
        <div class="resultado-acciones"><a class="button" href="turno_caja_cierre.php?id_turno=<?php echo $caja['id_turno']; ?>">Ver caja</a></div>
        <?php } ?>

        <?php if ($venta) { ?>
        <h3 style="margin-top: 25px;">Venta N° <?php echo $venta['id_venta']; ?></h3>
        <table class="detalle">
            <tr><th>Cliente</th><td><?php echo htmlspecialchars($venta['nombre'] . ' ' . $venta['apellido']); ?></td></tr>
            <tr><th>Fecha</th><td><?php echo date('d/m/Y H:i', strtotime($venta['fecha'])); ?></td></tr>
            <tr><th>Total</th><td>$<?php echo number_format($venta['total'], 2, ',', '.'); ?> (<?php echo htmlspecialchars($venta['forma_pago']); ?>)</td></tr>
            <tr><th>Estado</th><td><?php echo ($venta['estado_venta'] == 'Anulado') ? 'Anulada - ' . htmlspecialchars($venta['motivo_anulacion']) : 'Confirmada'; ?></td></tr>
        </table>
        <div class="resultado-acciones"><a class="button" href="ventas_detalle.php?id_venta=<?php echo $venta['id_venta']; ?>">Ver venta</a></div>
        <?php } ?>

        <?php if ($compra) { ?>
        <h3 style="margin-top: 25px;">Compra N° <?php echo $compra['id_pedido_compra']; ?></h3>
        <table class="detalle">
            <tr><th>Proveedor</th><td><?php echo htmlspecialchars($compra['nombre'] . ' ' . $compra['apellido']); ?></td></tr>
            <tr><th>Fecha</th><td><?php echo date('d/m/Y H:i', strtotime($compra['fecha'])); ?></td></tr>
            <tr><th>Registró</th><td><?php echo htmlspecialchars($compra['e_nombre'] . ' ' . $compra['e_apellido']); ?></td></tr>
            <tr><th>Materias primas</th><td><?php echo htmlspecialchars($materias); ?></td></tr>
            <tr><th>Total</th><td>$<?php echo number_format($compra['total'], 2, ',', '.'); ?></td></tr>
            <tr><th>Estado</th><td><?php echo $compra['anulado'] ? 'Anulada' : 'Confirmada'; ?></td></tr>
        </table>
        <div class="resultado-acciones"><a class="button" href="pedido_compra_detalle.php?id_pedido_compra=<?php echo $compra['id_pedido_compra']; ?>">Ver compra</a></div>
        <?php } ?>

        <?php if ($gasto) { ?>
        <h3 style="margin-top: 25px;">Gasto N° <?php echo $gasto['id_gasto']; ?></h3>
        <table class="detalle">
            <tr><th>Descripción</th><td><?php echo htmlspecialchars($gasto['descripcion']); ?></td></tr>
            <tr><th>Categoría</th><td><?php echo htmlspecialchars($gasto['nombre_categoria']); ?></td></tr>
            <tr><th>Registró</th><td><?php echo htmlspecialchars($gasto['empleado']); ?> - <?php echo date('d/m/Y H:i', strtotime($gasto['fecha'])); ?></td></tr>
            <tr><th>Monto</th><td>$<?php echo number_format($gasto['monto'], 2, ',', '.'); ?></td></tr>
            <tr><th>Estado</th><td><?php echo ($gasto['baja'] == 1) ? 'Confirmado' : 'Anulado'; ?></td></tr>
        </table>
        <div class="resultado-acciones"><a class="button" href="gastos_administrativos_pdf.php?id_gasto=<?php echo $gasto['id_gasto']; ?>" target="_blank">Comprobante del gasto</a></div>
        <?php } ?>

        <?php if ($anulo_a) { ?>
        <h3 style="margin-top: 25px;">Ingreso anulado</h3>
        <table class="detalle">
            <tr><th>Fecha</th><td><?php echo date('d/m/Y H:i', strtotime($anulo_a['fecha'])); ?></td></tr>
            <tr><th>Monto</th><td>$<?php echo number_format($anulo_a['monto'], 2, ',', '.'); ?></td></tr>
            <tr><th>Detalle</th><td><?php echo htmlspecialchars($anulo_a['desripcion']); ?></td></tr>
        </table>
        <div class="resultado-acciones"><a class="button" href="registros_financieros_detalle.php?id=<?php echo $anulo_a['id_registro_financiero']; ?>">Ver ingreso</a></div>
        <?php } ?>

        <?php if ($registro['desripcion'] == 'Presupuesto de compras') { ?>
        <div class="resultado-acciones"><a class="button" href="presupuesto_compras_detalle.php?id=<?php echo $registro['id_registro_financiero']; ?>">Ver lo que se compró</a></div>
        <?php } ?>

        <div class="resultado-acciones" style="margin-top: 20px;">
            <a class="button button-outline" href="registros_financieros_panel.php">Volver</a>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
