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
    $objetivo = isset($_GET['objetivo']) ? (float) $_GET['objetivo'] : 0;

    // TEXTOS DE CADA PROCESO
    if ($proceso == 'ventas') {
        $titulo_barras = 'Unidades vendidas por mes y tipo de producto';
        $titulo_torta = 'Participación de productos en la facturación';
        $titulo_lineas = 'Facturación mensual contra el objetivo';
        $titulo_calor = 'Ventas por día de la semana y hora';
        $nombre_objetivo = 'Objetivo mensual $';
        $mas_es_mejor = true;   // pasar el objetivo es bueno
    } elseif ($proceso == 'compras') {
        $titulo_barras = 'Plata gastada en compras por mes y proveedor';
        $titulo_torta = 'Participación de cada materia prima en las compras';
        $titulo_lineas = 'Compras por mes contra el tope';
        $titulo_calor = 'Compras por día de la semana y hora';
        $nombre_objetivo = 'Tope mensual $';
        $mas_es_mejor = false;  // pasar el tope es malo
    } elseif ($proceso == 'todos') {
        $titulo_barras = 'Plata por mes: ventas, compras y gastos';
        $titulo_torta = 'Participación de cada uno en el total movido';
        $titulo_lineas = 'Evolución mensual de cada uno';
        $titulo_calor = 'Movimientos por día de la semana y hora';
        $nombre_objetivo = '';
        $mas_es_mejor = true;
    } else {
        $titulo_barras = 'Gastos por mes y categoría';
        $titulo_torta = 'Participación de cada categoría en los gastos';
        $titulo_lineas = 'Gastos por mes contra el tope';
        $titulo_calor = 'Gastos por día de la semana y hora';
        $nombre_objetivo = 'Tope mensual $';
        $mas_es_mejor = false;
    }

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

    $nombres_mes = ['01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr', '05' => 'May', '06' => 'Jun',
        '07' => 'Jul', '08' => 'Ago', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic'];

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
                $mes = date('Y-m', strtotime($row['fecha']));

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
            $mes = date('Y-m', strtotime($op['fecha']));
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
        $mes = date('Y-m', strtotime($op['fecha']));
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

    // MESES SIN MOVIMIENTOS EN EL MEDIO: van con 0
    if (count($por_mes) > 0) {
        $mes = min(array_keys($por_mes));
        $ultimo = max(array_keys($por_mes));
        while ($mes <= $ultimo) {
            if (!isset($por_mes[$mes])) { $por_mes[$mes] = 0; }
            $mes = date('Y-m', strtotime($mes . '-01 +1 month'));
        }
        ksort($por_mes);
    }

    // ---- DATOS PARA CADA GRÁFICO ----

    // 1) BARRAS AGRUPADAS
    $etiquetas_mes = [];
    foreach ($por_mes as $mes => $valor) {
        $etiquetas_mes[] = $nombres_mes[substr($mes, 5, 2)] . ' ' . substr($mes, 2, 2);
    }
    $series_barras = [];
    foreach (array_keys($grupos) as $grupo) {
        $valores = [];
        foreach ($por_mes as $mes => $valor) {
            $valores[] = isset($barras[$mes][$grupo]) ? round($barras[$mes][$grupo], 2) : 0;
        }
        $series_barras[] = ['nombre' => $grupo, 'valores' => $valores];
    }

    // 2) TORTA: los 5 más grandes y el resto en "Otros"
    arsort($por_item);
    $torta = [];
    $otros = 0;
    $i = 0;
    foreach ($por_item as $item => $importe) {
        if ($i < 5) { $torta[] = ['nombre' => $item, 'valor' => round($importe, 2)]; }
        else { $otros += $importe; }
        $i++;
    }
    if ($otros > 0) { $torta[] = ['nombre' => 'Otros', 'valor' => round($otros, 2)]; }

    // 3) LÍNEAS: total por mes, objetivo/tope y tendencia
    $mensual = array_values($por_mes);
    $n = count($mensual);
    $promedio_mes = ($n > 0) ? array_sum($mensual) / $n : 0;
    if ($objetivo <= 0) {
        $objetivo = round($promedio_mes * 1.10, 2); // si no se carga, promedio mensual + 10%
    }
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

    // NÚMEROS CLAVE: total, promedio, mediana, percentil 90 y desvío
    $cantidad = count($totales);
    $total = array_sum($totales);
    $promedio = 0; $mediana = 0; $p90 = 0; $desvio = 0;
    if ($cantidad > 0) {
        sort($totales);
        $promedio = $total / $cantidad;
        $medio = floor($cantidad / 2);
        $mediana = ($cantidad % 2 == 0) ? ($totales[$medio - 1] + $totales[$medio]) / 2 : $totales[$medio];
        $p90 = $totales[(int) ceil(0.9 * $cantidad) - 1];
        $suma_cuadrados = 0;
        foreach ($totales as $t) { $suma_cuadrados += ($t - $promedio) * ($t - $promedio); }
        $desvio = sqrt($suma_cuadrados / $cantidad);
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
                    <div>
                        <label for="proceso">Ver:</label>
                        <!-- al cambiar, se recarga con el proceso elegido (el objetivo vuelve a calcularse) -->
                        <select name="proceso" id="proceso" onchange="if (document.getElementById('objetivo')) { document.getElementById('objetivo').value = ''; } this.form.submit();">
                            <?php foreach ($opciones as $clave => $nombre) { ?>
                                <option value="<?php echo $clave; ?>" <?php if($proceso == $clave) echo 'selected'; ?>><?php echo $nombre; ?></option>
                            <?php } ?>
                        </select>
                    </div>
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
                    <?php } else { ?>
                    <div>
                        <label for="objetivo"><?php echo $nombre_objetivo; ?>:</label>
                        <input type="number" name="objetivo" id="objetivo" min="0" step="any" value="<?php echo $objetivo; ?>" style="max-width: 140px;">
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
                <tr><th>Cantidad</th><th>Total</th><th>Promedio</th><th>Mediana</th><th>Percentil 90</th><th>Desvío</th></tr>
            </thead>
            <tbody>
                <?php if ($proceso == 'todos') { foreach ($cantidad_proceso as $p => $c) { ?>
                <tr align="center">
                    <td><?php echo $permitidos[$p] . ': ' . $c['cantidad']; ?></td>
                    <td>$<?php echo number_format($c['total'], 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($c['total'] / $c['cantidad'], 2, ',', '.'); ?></td>
                    <td colspan="3"></td>
                </tr>
                <?php } } ?>
                <tr align="center">
                    <td><?php echo ($proceso == 'todos') ? 'Todos: ' : ''; ?><?php echo $cantidad; ?></td>
                    <td>$<?php echo number_format($total, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($promedio, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($mediana, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($p90, 2, ',', '.'); ?></td>
                    <td>$<?php echo number_format($desvio, 2, ',', '.'); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="grafico">
            <h3>1. <?php echo $titulo_barras; ?></h3>
            <canvas id="g_barras" width="900" height="400"></canvas>
            <button class="button" onclick="descargar('g_barras', '<?php echo $proceso; ?>_barras.png')">Bajar PNG</button>
        </div>

        <div class="grafico">
            <h3>2. <?php echo $titulo_torta; ?></h3>
            <canvas id="g_torta" width="900" height="400"></canvas>
            <button class="button" onclick="descargar('g_torta', '<?php echo $proceso; ?>_torta.png')">Bajar PNG</button>
        </div>

        <div class="grafico">
            <h3>3. <?php echo $titulo_lineas; ?></h3>
            <canvas id="g_lineas" width="900" height="400"></canvas>
            <button class="button" onclick="descargar('g_lineas', '<?php echo $proceso; ?>_lineas.png')">Bajar PNG</button>
        </div>

        <div class="grafico">
            <h3>4. <?php echo $titulo_calor; ?></h3>
            <canvas id="g_calor" width="900" height="400"></canvas>
            <button class="button" onclick="descargar('g_calor', '<?php echo $proceso; ?>_mapa_calor.png')">Bajar PNG</button>
        </div>

        <script>
            // DATOS QUE ARMÓ PHP
            var meses = <?php echo json_encode($etiquetas_mes); ?>;
            var seriesBarras = <?php echo json_encode($series_barras); ?>;
            var torta = <?php echo json_encode($torta); ?>;
            var mensual = <?php echo json_encode($mensual); ?>;
            var objetivo = <?php echo json_encode($objetivo); ?>;
            var tendencia = <?php echo json_encode($tendencia); ?>;
            var horas = <?php echo json_encode($horas); ?>;
            var matriz = <?php echo json_encode($matriz); ?>;
            var masEsMejor = <?php echo $mas_es_mejor ? 'true' : 'false'; ?>;
            var nombreObjetivo = '<?php echo ($mas_es_mejor) ? 'Objetivo' : 'Tope'; ?>';

            // DIBUJAR
            barrasAgrupadas('g_barras', meses, seriesBarras);
            graficoTorta('g_torta', torta);
            <?php if ($proceso == 'todos') { ?>
            lineasVarias('g_lineas', meses, <?php echo json_encode($series_lineas); ?>);
            <?php } else { ?>
            graficoLineas('g_lineas', meses, mensual, objetivo, tendencia, masEsMejor, nombreObjetivo);
            <?php } ?>
            mapaCalor('g_calor', horas, matriz);
        </script>
        <?php } ?>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
