<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    require_once("conexion.php");

    // REPORTE: RESULTADO POR MES = VENTAS - COMPRAS - GASTOS
    // Cruza tres procesos: ventas, compras y gastos administrativos. Solo Administrador (permiso 'finanzas').

    // FILTROS
    $fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
    $fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
    $forma_pago = isset($_GET['forma_pago']) ? $_GET['forma_pago'] : 'todas';
    $pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;

    // CONSULTAS (las anuladas no suman)
    $ventas = mysqli_query($conex, "SELECT fecha, total, forma_pago FROM ventas WHERE estado_venta <> 'Anulado'")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    $compras = mysqli_query($conex, "SELECT fecha, total FROM pedido_compra WHERE estado_compra <> 'Anulado'")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    $gastos = mysqli_query($conex, "SELECT fecha, monto FROM gastos_administrativos WHERE baja = 1")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    mysqli_close($conex);

    // ARMAR UNA FILA POR MES
    $meses = [];

    while ($row = mysqli_fetch_assoc($ventas)) {
        $dia = date('Y-m-d', strtotime($row['fecha']));
        // COMPROBAR LOS FILTROS
        if (
            ($fecha_desde == '' || substr($dia, 0, 7) >= $fecha_desde) &&
            ($fecha_hasta == '' || substr($dia, 0, 7) <= $fecha_hasta) &&
            ($forma_pago == 'todas' || strtolower($row['forma_pago']) == $forma_pago)
        ) {
            $mes = date('Y-m', strtotime($row['fecha']));
            if (!isset($meses[$mes])) { $meses[$mes] = ['cant_ventas' => 0, 'ventas' => 0, 'compras' => 0, 'gastos' => 0]; }
            $meses[$mes]['cant_ventas']++;
            $meses[$mes]['ventas'] += $row['total'];
        }
    }

    while ($row = mysqli_fetch_assoc($compras)) {
        $dia = date('Y-m-d', strtotime($row['fecha']));
        if (($fecha_desde == '' || substr($dia, 0, 7) >= $fecha_desde) && ($fecha_hasta == '' || substr($dia, 0, 7) <= $fecha_hasta)) {
            $mes = date('Y-m', strtotime($row['fecha']));
            if (!isset($meses[$mes])) { $meses[$mes] = ['cant_ventas' => 0, 'ventas' => 0, 'compras' => 0, 'gastos' => 0]; }
            $meses[$mes]['compras'] += $row['total'];
        }
    }

    while ($row = mysqli_fetch_assoc($gastos)) {
        $dia = date('Y-m-d', strtotime($row['fecha']));
        if (($fecha_desde == '' || substr($dia, 0, 7) >= $fecha_desde) && ($fecha_hasta == '' || substr($dia, 0, 7) <= $fecha_hasta)) {
            $mes = date('Y-m', strtotime($row['fecha']));
            if (!isset($meses[$mes])) { $meses[$mes] = ['cant_ventas' => 0, 'ventas' => 0, 'compras' => 0, 'gastos' => 0]; }
            $meses[$mes]['gastos'] += $row['monto'];
        }
    }

    krsort($meses); // el mes más nuevo primero

    // TOTALES AL PIE (de todos los meses filtrados, no solo de la página)
    $tot_cant = 0; $tot_ventas = 0; $tot_compras = 0; $tot_gastos = 0;
    foreach ($meses as $m) {
        $tot_cant += $m['cant_ventas'];
        $tot_ventas += $m['ventas'];
        $tot_compras += $m['compras'];
        $tot_gastos += $m['gastos'];
    }

    // PAGINACIÓN
    $por_pagina = 12;
    $total_filas = count($meses);
    $total_paginas = max(1, ceil($total_filas / $por_pagina));
    if ($pagina < 1) { $pagina = 1; }
    if ($pagina > $total_paginas) { $pagina = $total_paginas; }
    $filas_pagina = array_slice($meses, ($pagina - 1) * $por_pagina, $por_pagina, true);

    // FILTROS PARA LOS LINKS DE PÁGINAS
    $filtros = 'fecha_desde=' . urlencode($fecha_desde) . '&fecha_hasta=' . urlencode($fecha_hasta) . '&forma_pago=' . urlencode($forma_pago);

    $nombres_mes = ['01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
        '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <script src="js/reportes.js"></script>
    <title>Resultado por mes - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Resultado por mes</h2>

            <!-- DIV DE FILTROS -->
            <form method="GET" action="reporte_resultado.php" onsubmit="return validarFechas()">
                <div class="div-filtros">
                    <div>
                        <label for="fecha_desde">Mes desde:</label>
                        <input type="month" name="fecha_desde" id="fecha_desde" value="<?php echo htmlspecialchars($fecha_desde); ?>">
                    </div>
                    <div>
                        <label for="fecha_hasta">Mes hasta:</label>
                        <input type="month" name="fecha_hasta" id="fecha_hasta" value="<?php echo htmlspecialchars($fecha_hasta); ?>">
                    </div>
                    <div>
                        <label for="forma_pago">Ventas cobradas con:</label>
                        <select name="forma_pago" id="forma_pago">
                            <option value="todas" <?php if($forma_pago == 'todas') echo 'selected'; ?>>Todas</option>
                            <option value="efectivo" <?php if($forma_pago == 'efectivo') echo 'selected'; ?>>Efectivo</option>
                            <option value="tarjeta" <?php if($forma_pago == 'tarjeta') echo 'selected'; ?>>Tarjeta</option>
                            <option value="transferencia" <?php if($forma_pago == 'transferencia') echo 'selected'; ?>>Transferencia</option>
                        </select>
                    </div>
                    <div style="padding-top: 30px;">
                        <button type="submit" class="button">Buscar</button>
                        <button type="submit" class="button" formaction="reporte_resultado_pdf.php" formtarget="_blank">PDF</button>
                        <a href="reporte_resultado.php" class="button button-outline">Limpiar</a>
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
                    <th>Mes</th>
                    <th>Cant. ventas</th>
                    <th>Ventas</th>
                    <th>Compras</th>
                    <th>Gastos</th>
                    <th>Resultado</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($filas_pagina as $mes => $m) {
                $resultado = $m['ventas'] - $m['compras'] - $m['gastos'];
            ?>
                <tr align="center">
                    <td><strong><?php echo $nombres_mes[substr($mes, 5, 2)] . ' ' . substr($mes, 0, 4); ?></strong></td>
                    <td><?php echo $m['cant_ventas']; ?></td>
                    <td>$<?php echo number_format($m['ventas'], 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($m['compras'], 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($m['gastos'], 2, ',', '.'); ?></td>
                    <td><strong style="color: <?php echo ($resultado < 0) ? '#b00020' : '#2E7D32'; ?>;">$<?php echo number_format($resultado, 2, ',', '.'); ?></strong></td>
                </tr>
            <?php }
            if ($total_filas == 0) { ?>
                <tr><td colspan="6" class="sin-resultados">No hay movimientos.</td></tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr align="center" style="font-weight: bold;">
                    <td>TOTAL</td>
                    <td><?php echo $tot_cant; ?></td>
                    <td>$<?php echo number_format($tot_ventas, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($tot_compras, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($tot_gastos, 2, ',', '.'); ?></td>
                    <td style="color: <?php echo ($tot_ventas - $tot_compras - $tot_gastos < 0) ? '#b00020' : '#2E7D32'; ?>;">$<?php echo number_format($tot_ventas - $tot_compras - $tot_gastos, 2, ',', '.'); ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- PÁGINAS -->
        <?php if ($total_paginas > 1) { ?>
        <div class="paginacion">
            <?php if ($pagina > 1) { ?><a href="reporte_resultado.php?<?php echo $filtros; ?>&pagina=<?php echo $pagina - 1; ?>">&laquo; Anterior</a><?php } ?>
            <span>Página <?php echo $pagina; ?> de <?php echo $total_paginas; ?></span>
            <?php if ($pagina < $total_paginas) { ?><a href="reporte_resultado.php?<?php echo $filtros; ?>&pagina=<?php echo $pagina + 1; ?>">Siguiente &raquo;</a><?php } ?>
        </div>
        <?php } ?>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
