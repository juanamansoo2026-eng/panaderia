<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    require_once("conexion.php");

    // REPORTE: RANKING DE CLIENTES POR FACTURACIÓN
    // Cruza ventas con caja (en qué cajas compró y cómo pagó). Administrador y Vendedor (permiso 'ventas').

    // FILTROS
    $fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
    $fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
    $cliente = isset($_GET['cliente']) ? $_GET['cliente'] : '';
    $forma_pago = isset($_GET['forma_pago']) ? $_GET['forma_pago'] : 'todas';
    $pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;

    // CONSULTA: ventas no anuladas con su cliente y su caja
    $registros = mysqli_query($conex, "SELECT ventas.cliente_id, clientes.nombre, clientes.apellido,
        ventas.total, ventas.forma_pago, ventas.fecha, ventas.turno_caja_id
        FROM ventas
        INNER JOIN clientes ON clientes.id_cliente = ventas.cliente_id
        INNER JOIN turno_caja ON turno_caja.id_turno = ventas.turno_caja_id
        WHERE ventas.estado_venta <> 'Anulado'")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");

    // LISTA PARA EL FILTRO DE CLIENTE
    $clientes = mysqli_query($conex, "SELECT id_cliente, nombre, apellido FROM clientes ORDER BY nombre, apellido")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    mysqli_close($conex);

    // ARMAR UNA FILA POR CLIENTE
    $ranking = [];
    $total_general = 0;
    while ($row = mysqli_fetch_assoc($registros)) {
        $dia = date('Y-m-d', strtotime($row['fecha']));
        // COMPROBAR LOS FILTROS
        if (
            ($fecha_desde == '' || $dia >= $fecha_desde) &&
            ($fecha_hasta == '' || $dia <= $fecha_hasta) &&
            ($cliente == '' || $row['cliente_id'] == $cliente) &&
            ($forma_pago == 'todas' || strtolower($row['forma_pago']) == $forma_pago)
        ) {
            $id = $row['cliente_id'];
            if (!isset($ranking[$id])) {
                $ranking[$id] = ['cliente' => $row['nombre'] . ' ' . $row['apellido'], 'ventas' => 0, 'total' => 0,
                    'cajas' => [], 'efectivo' => 0, 'tarjeta' => 0, 'transferencia' => 0, 'ultima' => $row['fecha']];
            }
            $ranking[$id]['ventas']++;
            $ranking[$id]['total'] += $row['total'];
            $ranking[$id]['cajas'][$row['turno_caja_id']] = 1; // cajas distintas donde compró
            $pago = strtolower($row['forma_pago']);
            if (isset($ranking[$id][$pago])) { $ranking[$id][$pago] += $row['total']; }
            if ($row['fecha'] > $ranking[$id]['ultima']) { $ranking[$id]['ultima'] = $row['fecha']; }
            $total_general += $row['total'];
        }
    }

    // ORDENAR: el que más facturó primero
    uasort($ranking, function ($a, $b) { return $b['total'] <=> $a['total']; });

    // TOTALES AL PIE
    $tot_ventas = 0; $tot_efectivo = 0; $tot_tarjeta = 0; $tot_transferencia = 0;
    foreach ($ranking as $r) {
        $tot_ventas += $r['ventas'];
        $tot_efectivo += $r['efectivo'];
        $tot_tarjeta += $r['tarjeta'];
        $tot_transferencia += $r['transferencia'];
    }

    // PAGINACIÓN
    $por_pagina = 15;
    $total_filas = count($ranking);
    $total_paginas = max(1, ceil($total_filas / $por_pagina));
    if ($pagina < 1) { $pagina = 1; }
    if ($pagina > $total_paginas) { $pagina = $total_paginas; }
    $desde_fila = ($pagina - 1) * $por_pagina;
    $filas_pagina = array_slice($ranking, $desde_fila, $por_pagina, true);

    $filtros = 'fecha_desde=' . urlencode($fecha_desde) . '&fecha_hasta=' . urlencode($fecha_hasta) . '&cliente=' . urlencode($cliente) . '&forma_pago=' . urlencode($forma_pago);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <script src="js/reportes.js"></script>
    <title>Ranking de clientes - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Ranking de clientes por facturación</h2>

            <form method="GET" action="reporte_clientes.php" onsubmit="return validarFechas()">
                <div class="div-filtros">
                    <div>
                        <label for="fecha_desde">Desde:</label>
                        <input type="date" name="fecha_desde" id="fecha_desde" value="<?php echo htmlspecialchars($fecha_desde); ?>">
                    </div>
                    <div>
                        <label for="fecha_hasta">Hasta:</label>
                        <input type="date" name="fecha_hasta" id="fecha_hasta" value="<?php echo htmlspecialchars($fecha_hasta); ?>">
                    </div>
                    <div>
                        <label for="cliente">Cliente:</label>
                        <select name="cliente" id="cliente">
                            <option value="">Todos</option>
                            <?php while ($row_cliente = mysqli_fetch_assoc($clientes)) { ?>
                                <option value="<?php echo $row_cliente['id_cliente']; ?>" <?php if($cliente == $row_cliente['id_cliente']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($row_cliente['nombre'] . ' ' . $row_cliente['apellido']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label for="forma_pago">Forma de pago:</label>
                        <select name="forma_pago" id="forma_pago">
                            <option value="todas" <?php if($forma_pago == 'todas') echo 'selected'; ?>>Todas</option>
                            <option value="efectivo" <?php if($forma_pago == 'efectivo') echo 'selected'; ?>>Efectivo</option>
                            <option value="tarjeta" <?php if($forma_pago == 'tarjeta') echo 'selected'; ?>>Tarjeta</option>
                            <option value="transferencia" <?php if($forma_pago == 'transferencia') echo 'selected'; ?>>Transferencia</option>
                        </select>
                    </div>
                    <div style="padding-top: 30px;">
                        <button type="submit" class="button">Buscar</button>
                        <button type="submit" class="button" formaction="reporte_clientes_pdf.php" formtarget="_blank">PDF</button>
                        <a href="reporte_clientes.php" class="button button-outline">Limpiar</a>
                    </div>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <a class="button button-outline" href="reportes.php">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Puesto</th>
                    <th>Cliente</th>
                    <th>Ventas</th>
                    <th>Cajas</th>
                    <th>Efectivo</th>
                    <th>Tarjeta</th>
                    <th>Transferencia</th>
                    <th>Total</th>
                    <th>%</th>
                    <th>Última compra</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $puesto = $desde_fila;
            foreach ($filas_pagina as $r) {
                $puesto++;
            ?>
                <tr align="center">
                    <td><?php echo $puesto; ?></td>
                    <td><strong><?php echo htmlspecialchars($r['cliente']); ?></strong></td>
                    <td><?php echo $r['ventas']; ?></td>
                    <td><?php echo count($r['cajas']); ?></td>
                    <td>$<?php echo number_format($r['efectivo'], 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($r['tarjeta'], 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($r['transferencia'], 2, ',', '.'); ?></td>
                    <td><strong style="color: var(--bakery-primary);">$<?php echo number_format($r['total'], 2, ',', '.'); ?></strong></td>
                    <td><?php echo ($total_general > 0) ? number_format($r['total'] * 100 / $total_general, 1, ',', '.') : '0'; ?>%</td>
                    <td><?php echo date('d-m-Y', strtotime($r['ultima'])); ?></td>
                </tr>
            <?php }
            if ($total_filas == 0) { ?>
                <tr><td colspan="10" class="sin-resultados">No hay ventas.</td></tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr align="center" style="font-weight: bold;">
                    <td colspan="2">TOTAL (<?php echo $total_filas; ?> clientes)</td>
                    <td><?php echo $tot_ventas; ?></td>
                    <td></td>
                    <td>$<?php echo number_format($tot_efectivo, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($tot_tarjeta, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($tot_transferencia, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($total_general, 2, ',', '.'); ?></td>
                    <td>100%</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <?php if ($total_paginas > 1) { ?>
        <div class="paginacion">
            <?php if ($pagina > 1) { ?><a href="reporte_clientes.php?<?php echo $filtros; ?>&pagina=<?php echo $pagina - 1; ?>">&laquo; Anterior</a><?php } ?>
            <span>Página <?php echo $pagina; ?> de <?php echo $total_paginas; ?></span>
            <?php if ($pagina < $total_paginas) { ?><a href="reporte_clientes.php?<?php echo $filtros; ?>&pagina=<?php echo $pagina + 1; ?>">Siguiente &raquo;</a><?php } ?>
        </div>
        <?php } ?>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
