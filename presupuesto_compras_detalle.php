<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    require_once("conexion.php");

    // DETALLE DE UN PRESUPUESTO DE COMPRAS: qué se compró con esa plata.
    // Se toman las compras hechas desde que se cargó este presupuesto hasta que se cargó el siguiente.
    $id = (int) $_GET['id'];

    $presupuesto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_registro_financiero, monto, fecha FROM registros_financieros
        WHERE id_registro_financiero = '$id' AND tipo = 'EGRESO' AND desripcion = 'Presupuesto de compras'"));

    if (!$presupuesto) {
        mysqli_close($conex);
        header('location: registros_financieros_panel.php');
        exit();
    }
    $desde = $presupuesto['fecha'];

    // PRÓXIMO PRESUPUESTO (hasta ahí llega este)
    $siguiente = mysqli_fetch_assoc(mysqli_query($conex, "SELECT fecha FROM registros_financieros
        WHERE tipo = 'EGRESO' AND desripcion = 'Presupuesto de compras'
        AND (fecha > '$desde' OR (fecha = '$desde' AND id_registro_financiero > '$id'))
        ORDER BY fecha, id_registro_financiero LIMIT 1"));
    $hasta = $siguiente ? $siguiente['fecha'] : '';
    $filtro_hasta = ($hasta != '') ? "AND r.fecha < '$hasta'" : '';

    // LO QUE QUEDABA DISPONIBLE ANTES DE ESTE PRESUPUESTO
    $antes = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'EGRESO' AND desripcion = 'Presupuesto de compras'
            AND (fecha < '$desde' OR (fecha = '$desde' AND id_registro_financiero < '$id'))) -
        (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'INGRESO' AND desripcion = 'Devolución de presupuesto de compras'
            AND fecha < '$desde') -
        (SELECT IFNULL(SUM(r.monto), 0) FROM registros_financieros r
            INNER JOIN pedido_compra ON pedido_compra.id_pedido_compra = r.pedido_compra_id
            WHERE r.tipo = 'COMPRA' AND r.fecha < '$desde' AND pedido_compra.estado_compra <> 'Anulado') AS disponible"));

    // COMPRAS DEL PERÍODO, una fila por pedido (mismo proveedor, fecha y empleado)
    $compras = mysqli_query($conex, "SELECT MIN(pedido_compra.id_pedido_compra) AS numero, MIN(r.fecha) AS fecha,
        proveedor.nombre, proveedor.apellido,
        GROUP_CONCAT(CONCAT(materia_prima.nombre_mp, ' x', pedido_compra.cantidad) ORDER BY pedido_compra.id_pedido_compra SEPARATOR ', ') AS materias,
        SUM(pedido_compra.total) AS total, SUM(pedido_compra.estado_compra = 'Anulado') AS anuladas, COUNT(*) AS items
        FROM registros_financieros r
        INNER JOIN pedido_compra ON pedido_compra.id_pedido_compra = r.pedido_compra_id
        INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
        INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
        WHERE r.tipo = 'COMPRA' AND r.fecha >= '$desde' $filtro_hasta
        GROUP BY pedido_compra.proveedor_id, proveedor.nombre, proveedor.apellido, pedido_compra.fecha, pedido_compra.empleado_id
        ORDER BY numero")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");

    // DEVOLUCIONES AL CAPITAL EN EL PERÍODO
    $devoluciones = mysqli_query($conex, "SELECT r.fecha, r.monto FROM registros_financieros r
        WHERE r.tipo = 'INGRESO' AND r.desripcion = 'Devolución de presupuesto de compras'
        AND r.fecha >= '$desde' $filtro_hasta ORDER BY r.fecha")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    mysqli_close($conex);

    $disponible_antes = $antes['disponible'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Presupuesto de compras - Panadería M</title>
    <style>
        td.num { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Presupuesto de compras del <?php echo date('d/m/Y H:i', strtotime($desde)); ?></h2>
            <p>Compras hechas <?php echo ($hasta != '') ? 'hasta el ' . date('d/m/Y H:i', strtotime($hasta)) . ' (siguiente presupuesto)' : 'hasta hoy'; ?></p>
        </div>

        <table>
            <thead>
                <tr><th>N° Pedido</th><th>Fecha</th><th>Proveedor</th><th>Materias primas</th><th>Estado</th><th>Total</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="5"><b>Disponible antes de este presupuesto</b></td>
                    <td class="num">$<?php echo number_format($disponible_antes, 2, ',', '.'); ?></td>
                </tr>
                <tr>
                    <td colspan="5"><b>+ Presupuesto cargado</b></td>
                    <td class="num">$<?php echo number_format($presupuesto['monto'], 2, ',', '.'); ?></td>
                </tr>
            <?php
            $total_compras = 0;
            $cantidad = 0;
            while ($row = mysqli_fetch_assoc($compras)) {
                $cantidad++;
                $anulado = ($row['anuladas'] == $row['items']);
                if (!$anulado) { $total_compras += $row['total']; } // las anuladas devolvieron la plata al presupuesto
            ?>
                <tr>
                    <td><a href="pedido_compra_detalle.php?id_pedido_compra=<?php echo $row['numero']; ?>"><?php echo $row['numero']; ?></a></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($row['fecha'])); ?></td>
                    <td><?php echo htmlspecialchars($row['nombre'] . ' ' . $row['apellido']); ?></td>
                    <td><?php echo htmlspecialchars($row['materias']); ?></td>
                    <td><span class="bakery-badge"><?php echo $anulado ? 'Anulado' : 'Confirmado'; ?></span></td>
                    <td class="num"><?php echo $anulado ? '<s>' : '- '; ?>$<?php echo number_format($row['total'], 2, ',', '.'); ?><?php echo $anulado ? '</s>' : ''; ?></td>
                </tr>
            <?php }
            if ($cantidad == 0) { ?>
                <tr><td colspan="6" class="sin-resultados">No se compró nada con este presupuesto.</td></tr>
            <?php }

            $total_devuelto = 0;
            while ($row = mysqli_fetch_assoc($devoluciones)) {
                $total_devuelto += $row['monto'];
            ?>
                <tr>
                    <td></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($row['fecha'])); ?></td>
                    <td colspan="3">Devolución al capital</td>
                    <td class="num">- $<?php echo number_format($row['monto'], 2, ',', '.'); ?></td>
                </tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="text-align: right;"><b>Total comprado:</b></td>
                    <td class="num"><b>$<?php echo number_format($total_compras, 2, ',', '.'); ?></b></td>
                </tr>
                <tr>
                    <td colspan="5" style="text-align: right;"><b>Quedó disponible:</b></td>
                    <td class="num"><b>$<?php echo number_format($disponible_antes + $presupuesto['monto'] - $total_compras - $total_devuelto, 2, ',', '.'); ?></b></td>
                </tr>
            </tfoot>
        </table>

        <div class="div-mayor">
            <div class="b1"></div>
            <div class="b1">
                <a class="button button-outline" href="registros_financieros_panel.php">Volver</a>
            </div>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
