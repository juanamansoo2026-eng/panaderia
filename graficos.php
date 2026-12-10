<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    require_once("conexion.php");

    // GRÁFICOS (Parcial 2 - Analítica) de VENTAS, COMPRAS y GASTOS ADMINISTRATIVOS
    // PHP lee la base y hace las cuentas; JavaScript dibuja los gráficos (js/graficos.js).

    // QUÉ PROCESOS PUEDE VER ESTE PERFIL
    $permitidos = [];
    if (puedo('ventas')) { $permitidos['ventas'] = 'Ventas'; }
    if (puedo('compras')) { $permitidos['compras'] = 'Compras'; }
    if (puedo('gastos')) { $permitidos['gastos'] = 'Gastos administrativos'; }
    if (count($permitidos) == 0) {
        header('Location: sin_permiso.php');
        exit();
    }

    // FILTROS
    // "todos" = los tres juntos (si el perfil ve más de uno)
    $opciones = $permitidos;
    if (count($permitidos) > 1) { $opciones['todos'] = 'Los tres juntos'; }
    $proceso = isset($_GET['proceso']) ? $_GET['proceso'] : '';
    if (!isset($opciones[$proceso])) { $proceso = array_key_first($permitidos); }
    // casillas de la vista "Los tres juntos" (sin ninguna marcada se muestran todos)
    $mostrar = [];
    foreach ($permitidos as $clave => $nombre) {
        if (isset($_GET['ver_' . $clave])) { $mostrar[] = $clave; }
    }
    if (count($mostrar) == 0) { $mostrar = array_keys($permitidos); }
    $fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
    $fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
    $forma_pago = isset($_GET['forma_pago']) ? $_GET['forma_pago'] : 'todas'; // solo ventas

    // TEXTOS DE CADA PROCESO
    // (los títulos se arman más abajo, cuando se sabe si va por mes o por día)

    // CONSULTAS: cada renglón trae fecha, operación, grupo (barras), ítem (torta), valor de la barra e importe
    $consultas = [];
    $consultas['ventas'] = "SELECT ventas.fecha, ventas.id_venta AS operacion, ventas.forma_pago,
        productos.tipo AS grupo, productos.nombre AS item,
        detalle_venta.cantidad AS valor_barra, detalle_venta.cantidad * detalle_venta.precio_unitario AS importe,
        ventas.total AS total_operacion
        FROM ventas
        INNER JOIN detalle_venta ON detalle_venta.venta_id = ventas.id_venta
        INNER JOIN productos ON productos.id_producto = detalle_venta.producto_id
        WHERE ventas.estado_venta <> 'Anulado'";
    // un pedido = mismo proveedor, fecha y empleado (igual que en el panel de compras)
    $consultas['compras'] = "SELECT pedido_compra.fecha,
        CONCAT(pedido_compra.proveedor_id, '-', pedido_compra.fecha, '-', pedido_compra.empleado_id) AS operacion,
        '' AS forma_pago,
        CONCAT(proveedor.nombre, ' ', proveedor.apellido) AS grupo, materia_prima.nombre_mp AS item,
        pedido_compra.total AS valor_barra, pedido_compra.total AS importe, 0 AS total_operacion
        FROM pedido_compra
        INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
        INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
        WHERE pedido_compra.estado_compra <> 'Anulado'";
    $consultas['gastos'] = "SELECT gastos_administrativos.fecha, gastos_administrativos.id_gasto AS operacion,
        '' AS forma_pago,
        categoria_gasto.nombre_categoria AS grupo, categoria_gasto.nombre_categoria AS item,
        gastos_administrativos.monto AS valor_barra, gastos_administrativos.monto AS importe, 0 AS total_operacion
        FROM gastos_administrativos
        INNER JOIN categoria_gasto ON categoria_gasto.id_categoria_gasto = gastos_administrativos.categoria_gasto_id
        WHERE gastos_administrativos.baja = 1";

    // QUÉ PROCESOS SE LEEN
    $leer = ($proceso == 'todos') ? $mostrar : [$proceso];

    $nombres_mes = ['01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
        '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'];

    // POR DÍA O POR MES: si las fechas elegidas abarcan 2 meses o menos, los gráficos van por día
    $por_dia = false;
    if ($fecha_desde != '' && $fecha_hasta != '' && (strtotime($fecha_hasta) - strtotime($fecha_desde)) / 86400 <= 62) {
        $por_dia = true;
    }
    $formato = $por_dia ? 'Y-m-d' : 'Y-m';

    $operaciones = [];   // operación => [fecha, total, proceso]
    $barras = [];        // mes => [grupo => valor]
    $grupos = [];
    $por_item = [];      // ítem => importe

    foreach ($leer as $p) {
        $registros = mysqli_query($conex, $consultas[$p])
            or die ("Ocurrió un error. Volvé e intentá de nuevo.");

        while ($row = mysqli_fetch_assoc($registros)) {
            $dia = date('Y-m-d', strtotime($row['fecha']));
            // COMPROBAR LOS FILTROS
            if (
                ($fecha_desde == '' || $dia >= $fecha_desde) &&
                ($fecha_hasta == '' || $dia <= $fecha_hasta) &&
                ($proceso != 'ventas' || $forma_pago == 'todas' || strtolower($row['forma_pago']) == $forma_pago)
            ) {
                $mes = date($formato, strtotime($row['fecha']));

                // operación (venta, pedido de compra o gasto) con su total
                $op = $p . '|' . $row['operacion'];
                if (!isset($operaciones[$op])) { $operaciones[$op] = ['fecha' => $row['fecha'], 'total' => 0, 'proceso' => $p]; }
                if ($p == 'ventas') {
                    $operaciones[$op]['total'] = $row['total_operacion']; // total de la venta (con descuento)
                } else {
                    $operaciones[$op]['total'] += $row['importe'];
                }

                // barras y torta de un solo proceso
                if ($proceso != 'todos') {
                    $grupos[$row['grupo']] = 1;
                    if (!isset($barras[$mes][$row['grupo']])) { $barras[$mes][$row['grupo']] = 0; }
                    $barras[$mes][$row['grupo']] += $row['valor_barra'];
                    if (!isset($por_item[$row['item']])) { $por_item[$row['item']] = 0; }
                    $por_item[$row['item']] += $row['importe'];
                }
            }
        }
    }
    mysqli_close($conex);

    // LOS TRES JUNTOS: barras y torta con el total de cada proceso
    if ($proceso == 'todos') {
        foreach ($leer as $p) { $grupos[$permitidos[$p]] = 1; $por_item[$permitidos[$p]] = 0; }
        foreach ($operaciones as $op) {
            $mes = date($formato, strtotime($op['fecha']));
            $nombre = $permitidos[$op['proceso']];
            if (!isset($barras[$mes][$nombre])) { $barras[$mes][$nombre] = 0; }
            $barras[$mes][$nombre] += $op['total'];
            $por_item[$nombre] += $op['total'];
        }
    }

    // TOTALES POR MES, MAPA DE CALOR Y MONTOS (por operación)
    $por_mes = [];
    $calor = [];
    for ($d = 0; $d < 7; $d++) { $calor[$d] = []; }
    $totales = [];
    $hora_min = 23; $hora_max = 0;
    $por_mes_proceso = []; // proceso => [mes => total]
    $cantidad_proceso = []; // proceso => [cantidad, total]
    foreach ($operaciones as $op) {
        $mes = date($formato, strtotime($op['fecha']));
        if (!isset($por_mes[$mes])) { $por_mes[$mes] = 0; }
        $por_mes[$mes] += $op['total'];
        if (!isset($por_mes_proceso[$op['proceso']][$mes])) { $por_mes_proceso[$op['proceso']][$mes] = 0; }
        $por_mes_proceso[$op['proceso']][$mes] += $op['total'];
        if (!isset($cantidad_proceso[$op['proceso']])) { $cantidad_proceso[$op['proceso']] = ['cantidad' => 0, 'total' => 0]; }
        $cantidad_proceso[$op['proceso']]['cantidad']++;
        $cantidad_proceso[$op['proceso']]['total'] += $op['total'];
        $totales[] = (float) $op['total'];

        $dia_semana = date('N', strtotime($op['fecha'])) - 1; // 0 = lunes
        $hora = (int) date('G', strtotime($op['fecha']));
        if (!isset($calor[$dia_semana][$hora])) { $calor[$dia_semana][$hora] = 0; }
        $calor[$dia_semana][$hora]++;
        if ($hora < $hora_min) { $hora_min = $hora; }
        if ($hora > $hora_max) { $hora_max = $hora; }
    }

    // MESES (O DÍAS) SIN MOVIMIENTOS EN EL MEDIO: van con 0
    if (count($por_mes) > 0) {
        $mes = $por_dia ? $fecha_desde : min(array_keys($por_mes));
        $ultimo = $por_dia ? $fecha_hasta : max(array_keys($por_mes));
        while ($mes <= $ultimo) {
            if (!isset($por_mes[$mes])) { $por_mes[$mes] = 0; }
            $mes = $por_dia ? date('Y-m-d', strtotime($mes . ' +1 day')) : date('Y-m', strtotime($mes . '-01 +1 month'));
        }
        ksort($por_mes);
    }

    // TÍTULOS
    $periodo = $por_dia ? 'día' : 'mes';
    if ($proceso == 'ventas') {
        $titulo_barras = 'Unidades vendidas por ' . $periodo . ' y tipo de producto';
        $titulo_torta = 'Cuánto facturó cada producto';
        $titulo_lineas = 'Facturación por ' . $periodo;
        $titulo_calor = 'Cantidad de ventas según el día de la semana y la hora';
        $nombre_operacion = 'Ventas';
    } elseif ($proceso == 'compras') {
        $titulo_barras = 'Plata gastada en compras por ' . $periodo . ' y proveedor';
        $titulo_torta = 'Cuánto se gastó en cada materia prima';
        $titulo_lineas = 'Compras por ' . $periodo;
        $nombre_operacion = 'Compras';
    } elseif ($proceso == 'todos') {
        $titulo_barras = 'Plata por ' . $periodo . ': ventas, compras y gastos';
        $titulo_torta = 'Cuánto fue cada uno';
        $titulo_lineas = 'Ventas, compras y gastos por ' . $periodo;
        $nombre_operacion = 'Movimientos';
    } else {
        $titulo_barras = 'Gastos por ' . $periodo . ' y categoría';
        $titulo_torta = 'Cuánto se gastó en cada categoría';
        $titulo_lineas = 'Gastos por ' . $periodo;
        $nombre_operacion = 'Gastos';
    }

    // ---- DATOS PARA CADA GRÁFICO ----

    // 1) BARRAS AGRUPADAS
    $etiquetas_mes = [];
    foreach ($por_mes as $mes => $valor) {
        if ($por_dia) {
            $etiquetas_mes[] = substr($mes, 8, 2) . '/' . substr($mes, 5, 2); // 05/11
        } else {
            $etiquetas_mes[] = $nombres_mes[substr($mes, 5, 2)] . ' ' . substr($mes, 0, 4); // Noviembre 2026
        }
    }
    $series_barras = [];
    foreach (array_keys($grupos) as $grupo) {
        $valores = [];
        foreach ($por_mes as $mes => $valor) {
            $valores[] = isset($barras[$mes][$grupo]) ? round($barras[$mes][$grupo], 2) : 0;
        }
        $series_barras[] = ['nombre' => $grupo, 'valores' => $valores];
    }

    // 2) TORTA: todos, del más grande al más chico
    arsort($por_item);
    $torta = [];
    foreach ($por_item as $item => $importe) {
        $torta[] = ['nombre' => $item, 'valor' => round($importe, 2)];
    }
    $alto_torta = max(400, 60 + count($torta) * 22); // más alto si hay muchos productos

    // 3) LÍNEAS: total por mes (o día) y tendencia. El objetivo de ventas se pone en la pantalla.
    $mensual = array_values($por_mes);
    $n = count($mensual);
    // tendencia: recta por mínimos cuadrados (y = a + b*x)
    $tendencia = [];
    if ($n >= 2) {
        $suma_x = 0; $suma_y = 0; $suma_xy = 0; $suma_xx = 0;
        for ($x = 0; $x < $n; $x++) {
            $suma_x += $x; $suma_y += $mensual[$x];
            $suma_xy += $x * $mensual[$x]; $suma_xx += $x * $x;
        }
        $b = ($n * $suma_xy - $suma_x * $suma_y) / ($n * $suma_xx - $suma_x * $suma_x);
        $a = ($suma_y - $b * $suma_x) / $n;
        for ($x = 0; $x < $n; $x++) { $tendencia[] = round($a + $b * $x, 2); }
    }

    // LOS TRES JUNTOS: una línea por proceso
    $series_lineas = [];
    if ($proceso == 'todos') {
        foreach ($leer as $p) {
            $valores = [];
            foreach ($por_mes as $mes => $valor) {
                $valores[] = isset($por_mes_proceso[$p][$mes]) ? round($por_mes_proceso[$p][$mes], 2) : 0;
            }
            $series_lineas[] = ['nombre' => $permitidos[$p], 'valores' => $valores];
        }
    }

    // 4) MAPA DE CALOR: 7 días x horas
    $horas = [];
    if (count($totales) > 0) {
        for ($h = $hora_min; $h <= $hora_max; $h++) { $horas[] = $h; }
    }
    $matriz = [];
    for ($d = 0; $d < 7; $d++) {
        $fila = [];
        foreach ($horas as $h) { $fila[] = isset($calor[$d][$h]) ? $calor[$d][$h] : 0; }
        $matriz[] = $fila;
    }

    // NÚMEROS CLAVE: cantidad, total, promedio, la más grande y la más chica
    $cantidad = count($totales);
    $total = array_sum($totales);
    $promedio = 0; $mayor = 0; $menor = 0;
    if ($cantidad > 0) {
        $promedio = $total / $cantidad;
        $mayor = max($totales);
        $menor = min($totales);
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <script src="js/reportes.js"></script>
    <script src="js/graficos.js"></script>
    <title>Gráficos - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Gráficos: <?php echo $opciones[$proceso]; ?></h2>

            <form method="GET" action="graficos.php" onsubmit="return validarFechas()">
                <div class="div-filtros">
                    <input type="hidden" name="proceso" value="<?php echo $proceso; ?>">
                    <div>
                        <label for="fecha_desde">Desde:</label>
                        <input type="date" name="fecha_desde" id="fecha_desde" value="<?php echo htmlspecialchars($fecha_desde); ?>">
                    </div>
                    <div>
                        <label for="fecha_hasta">Hasta:</label>
                        <input type="date" name="fecha_hasta" id="fecha_hasta" value="<?php echo htmlspecialchars($fecha_hasta); ?>">
                    </div>
                    <?php if ($proceso == 'ventas') { ?>
                    <div>
                        <label for="forma_pago">Forma de pago:</label>
                        <select name="forma_pago" id="forma_pago">
                            <option value="todas" <?php if($forma_pago == 'todas') echo 'selected'; ?>>Todas</option>
                            <option value="efectivo" <?php if($forma_pago == 'efectivo') echo 'selected'; ?>>Efectivo</option>
                            <option value="tarjeta" <?php if($forma_pago == 'tarjeta') echo 'selected'; ?>>Tarjeta</option>
                            <option value="transferencia" <?php if($forma_pago == 'transferencia') echo 'selected'; ?>>Transferencia</option>
                        </select>
                    </div>
                    <?php } ?>
                    <?php if ($proceso == 'todos') { ?>
                    <div>
                        <label>Mostrar:</label>
                        <?php foreach ($permitidos as $clave => $nombre) { ?>
                            <label style="display: inline; margin-right: 10px;">
                                <input type="checkbox" name="ver_<?php echo $clave; ?>" <?php if (in_array($clave, $mostrar)) echo 'checked'; ?> onchange="this.form.submit();">
                                <?php echo $nombre; ?>
                            </label>
                        <?php } ?>
                    </div>
                    <?php } ?>
                    <div style="padding-top: 30px;">
                        <button type="submit" class="button">Buscar</button>
                        <a href="graficos.php?proceso=<?php echo $proceso; ?>" class="button button-outline">Limpiar</a>
                    </div>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <a class="button button-outline" href="reportes.php">Volver</a>
                </div>
            </div>
        </div>

        <?php if ($cantidad == 0) { ?>
            <p class="sin-resultados">No hay movimientos con esos filtros.</p>
        <?php } else { ?>

        <!-- NÚMEROS CLAVE -->
        <table>
            <thead>
                <tr><th>Cantidad</th><th>Total</th><th>Promedio</th><th>La más grande</th><th>La más chica</th></tr>
            </thead>
            <tbody>
                <?php if ($proceso == 'todos') { foreach ($cantidad_proceso as $p => $c) { ?>
                <tr align="center">
                    <td><?php echo $permitidos[$p] . ': ' . $c['cantidad']; ?></td>
                    <td>$<?php echo number_format($c['total'], 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($c['total'] / $c['cantidad'], 2, ',', '.'); ?></td>
                    <td colspan="2"></td>
                </tr>
                <?php } } ?>
                <tr align="center">
                    <td><?php echo ($proceso == 'todos') ? 'Todos' : $nombre_operacion; ?>: <?php echo $cantidad; ?></td>
                    <td>$<?php echo number_format($total, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($promedio, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($mayor, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($menor, 2, ',', '.'); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="grafico">
            <h3><?php echo $titulo_barras; ?></h3>
            <canvas id="g_barras" width="900" height="400"></canvas>
            <button class="button" onclick="descargar('g_barras', '<?php echo $proceso; ?>_barras.png')">Bajar PNG</button>
        </div>

        <div class="grafico">
            <h3><?php echo $titulo_torta; ?></h3>
            <canvas id="g_torta" width="900" height="<?php echo $alto_torta; ?>"></canvas>
            <button class="button" onclick="descargar('g_torta', '<?php echo $proceso; ?>_torta.png')">Bajar PNG</button>
        </div>

        <div class="grafico">
            <h3><?php echo $titulo_lineas; ?></h3>
            <?php if ($proceso == 'ventas') { ?>
            <div class="div-filtros">
                <div>
                    <label for="objetivo">Objetivo por <?php echo $periodo; ?> $:</label>
                    <input type="number" id="objetivo" min="0" step="any" style="max-width: 140px;">
                </div>
                <div style="padding-top: 30px;">
                    <button type="button" class="button" onclick="ponerObjetivo()">Poner objetivo</button>
                </div>
            </div>
            <?php } ?>
            <canvas id="g_lineas" width="900" height="400"></canvas>
            <button class="button" onclick="descargar('g_lineas', '<?php echo $proceso; ?>_lineas.png')">Bajar PNG</button>
        </div>

        <?php if ($proceso == 'ventas') { ?>
        <div class="grafico">
            <h3><?php echo $titulo_calor; ?></h3>
            <canvas id="g_calor" width="900" height="400"></canvas>
            <button class="button" onclick="descargar('g_calor', '<?php echo $proceso; ?>_mapa_calor.png')">Bajar PNG</button>
        </div>
        <?php } ?>

        <script>
            // DATOS QUE ARMÓ PHP
            var meses = <?php echo json_encode($etiquetas_mes); ?>;
            var seriesBarras = <?php echo json_encode($series_barras); ?>;
            var torta = <?php echo json_encode($torta); ?>;
            var mensual = <?php echo json_encode($mensual); ?>;
            var tendencia = <?php echo json_encode($tendencia); ?>;
            var horas = <?php echo json_encode($horas); ?>;
            var matriz = <?php echo json_encode($matriz); ?>;

            // OBJETIVO DE VENTAS: se escribe y se vuelve a dibujar el gráfico (sin recargar)
            function ponerObjetivo() {
                var valor = parseFloat(document.getElementById('objetivo').value);
                graficoLineas('g_lineas', meses, mensual, (valor > 0) ? valor : 0, tendencia);
            }

            // DIBUJAR
            barrasAgrupadas('g_barras', meses, seriesBarras);
            graficoTorta('g_torta', torta);
            <?php if ($proceso == 'todos') { ?>
            lineasVarias('g_lineas', meses, <?php echo json_encode($series_lineas); ?>);
            <?php } else { ?>
            graficoLineas('g_lineas', meses, mensual, 0, tendencia);
            <?php } ?>
            <?php if ($proceso == 'ventas') { ?>
            mapaCalor('g_calor', horas, matriz);
            <?php } ?>
        </script>
        <?php } ?>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
