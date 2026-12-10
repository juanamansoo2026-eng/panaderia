<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

// FILTROS
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : 'todos';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : ''; // texto del detalle (proveedor, gasto, N°...)

// TIPOS DE MOVIMIENTO (select)
$tipos_mov = [
    'apertura' => 'Apertura de caja',
    'cierre' => 'Cierre de caja',
    'compra' => 'Compra a proveedores',
    'gasto' => 'Gasto',
    'aporte' => 'Aporte (ingresar dinero)',
    'anulacion_venta' => 'Anulación de venta',
    'anulacion_compra' => 'Anulación de compra',
    'anulacion_gasto' => 'Anulación de gasto',
    'anulacion_aporte' => 'Anulación de aporte',
];

// CAPITAL TOTAL (ingresos - egresos, sin filtros)
$capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
    IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) - IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total
    FROM registros_financieros"))
or die ("Ocurrió un error. Volvé e intentá de nuevo.");

// MOVIMIENTOS DEL CAPITAL (los renglones COMPRA son de cuando había presupuesto de compras; no se muestran)
// manual = dinero cargado a mano con "Ingresar dinero" (se puede anular); gasto_desc = qué fue el gasto
$registros = mysqli_query($conex, "SELECT r.id_registro_financiero, r.tipo, r.monto, r.desripcion, r.fecha, r.pedido_compra_id, r.gasto_id, CONCAT(ec.nombre, ' ', ec.apellido) AS compra_proveedor,
    g.descripcion AS gasto_desc, c.nombre_categoria,
    (r.tipo = 'INGRESO' AND r.desripcion NOT LIKE 'Cierre de caja%' AND r.desripcion NOT LIKE 'Anulación%'
        AND r.desripcion <> 'Devolución de presupuesto de compras') AS manual,
    (SELECT COUNT(*) FROM registros_financieros u WHERE u.tipo = 'EGRESO' AND u.id_registro_financiero > r.id_registro_financiero) AS usado,
    (SELECT COUNT(*) FROM registros_financieros a WHERE a.registro_anulado_id = r.id_registro_financiero) AS anulado,
    (CASE WHEN r.desripcion LIKE 'Cierre de caja #% - tarjeta y transferencia' THEN
        (SELECT IFNULL(SUM(v.total), 0) FROM ventas v JOIN turno_caja t ON t.id_turno = v.turno_caja_id
        WHERE v.turno_caja_id = r.turno_caja_id AND v.forma_pago = 'tarjeta'
        AND (v.estado_venta <> 'Anulado' OR v.fecha_anulacion > t.fecha_cierre))
    ELSE 0 END) AS tarjeta_vieja
    FROM registros_financieros r
    LEFT JOIN gastos_administrativos g ON g.id_gasto = r.gasto_id
    LEFT JOIN categoria_gasto c ON c.id_categoria_gasto = g.categoria_gasto_id
    LEFT JOIN pedido_compra pc ON pc.id_pedido_compra = r.pedido_compra_id
    LEFT JOIN proveedor ec ON ec.id_proveedor = pc.proveedor_id
    WHERE r.tipo <> 'COMPRA' ORDER BY r.fecha DESC, r.id_registro_financiero DESC")
or die ("Ocurrió un error. Volvé e intentá de nuevo.");
// SUGERENCIAS DEL BUSCADOR: proveedores, gastos y categorías que aparecen en el capital
$sugerencias = [];
while ($row = mysqli_fetch_assoc($registros)) {
    if ($row['compra_proveedor'] != '') { $sugerencias[$row['compra_proveedor']] = 1; }
    if ($row['gasto_desc'] != '') { $sugerencias[$row['gasto_desc']] = 1; }
    if ($row['nombre_categoria'] != '') { $sugerencias[$row['nombre_categoria']] = 1; }
}
ksort($sugerencias);
mysqli_data_seek($registros, 0); // vuelve al principio para recorrer los movimientos otra vez
mysqli_close($conex);

// PERMISOS DEL USUARIO
$puede_anular = puedeAbrirPagina($_SESSION['id_rol'], 'registros_financieros_anular.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Capital Total - Panadería M</title>
    <style>
        .resumen td { text-align: center; font-size: 1.3rem; }
        td.num { text-align: right; white-space: nowrap; }
        .ingreso { color: var(--bakery-primary); font-weight: 700; }
        .egreso { color: var(--bakery-dark); font-weight: 700; }
    </style>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Capital Total - Panadería M</h2>

            <!-- RESUMEN -->
            <table class="resumen">
                <thead>
                    <tr>
                        <th>Capital total hoy</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><b class="ingreso">$<?php echo number_format($capital['total'], 2, ',', '.'); ?></b></td>
                    </tr>
                </tbody>
            </table>

            <!-- FILTROS -->
            <form method="GET" action="registros_financieros_panel.php" class="div-filtros">
                <div>
                    <label>Tipo de movimiento:</label>
                    <select name="tipo">
                        <option value="todos" <?php if ($tipo == 'todos') echo 'selected'; ?>>Todos</option>
                        <option value="INGRESO" <?php if ($tipo == 'INGRESO') echo 'selected'; ?>>Todo lo que entró</option>
                        <option value="EGRESO" <?php if ($tipo == 'EGRESO') echo 'selected'; ?>>Todo lo que salió</option>
                        <?php foreach ($tipos_mov as $valor => $nombre) { ?>
                            <option value="<?php echo $valor; ?>" <?php if ($tipo == $valor) echo 'selected'; ?>><?php echo $nombre; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div>
                    <label for="buscar">Buscar:</label>
                    <input type="text" name="buscar" id="buscar" list="lista_buscar" placeholder="Proveedor, gasto, N°..." autocomplete="off" value="<?php echo htmlspecialchars($buscar); ?>">
                    <datalist id="lista_buscar">
                        <?php foreach ($sugerencias as $sugerencia => $x) { ?>
                            <option value="<?php echo htmlspecialchars($sugerencia); ?>"></option>
                        <?php } ?>
                    </datalist>
                </div>
                <div>
                    <label>Desde:</label>
                    <input type="date" name="fecha_desde" value="<?php echo $fecha_desde; ?>">
                </div>
                <div>
                    <label>Hasta:</label>
                    <input type="date" name="fecha_hasta" value="<?php echo $fecha_hasta; ?>">
                </div>
                <div>
                    <button type="submit">Buscar</button>
                    <button type="submit" formaction="registros_financieros_pdf.php" formtarget="_blank">Historial PDF</button>
                    <a href="registros_financieros_panel.php?fecha_desde=<?php echo date('Y-m-d'); ?>&fecha_hasta=<?php echo date('Y-m-d'); ?>" class="button button-outline">Hoy</a>
                    <a href="registros_financieros_panel.php" class="button button-outline">Limpiar</a>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <?php if (puedeAbrirPagina($_SESSION['id_rol'], 'registros_financieros_alta.php')) { ?>
                        <a class="button" href="registros_financieros_alta.php">Ingresar dinero</a>
                    <?php } ?>
                </div>
                <div class="b1">
                    <a class="button button-outline" href="turno_caja_panel.php">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Detalle</th>
                    <th>Entró</th>
                    <th>Salió</th>
                    <th>Saldo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $entro = 0;
            $salio = 0;
            $saldo = $capital['total']; // SALDO: se arranca del capital de hoy y se va para atrás, movimiento por movimiento
            while ($row_registros = mysqli_fetch_assoc($registros)) {
                $fecha = substr($row_registros['fecha'], 0, 10);
                $saldo_despues = $saldo;
                if ($row_registros['tipo'] == 'INGRESO') {
                    $saldo -= $row_registros['monto'];
                } else {
                    $saldo += $row_registros['monto'];
                }

                // TIPO DE MOVIMIENTO Y TEXTO QUE SE MUESTRA
                $d = $row_registros['desripcion'];
                $mov = '';
                if (strpos($d, 'Apertura de caja') === 0) { $mov = 'apertura'; }
                elseif (strpos($d, 'Cierre de caja') === 0) { $mov = 'cierre'; }
                elseif (strpos($d, 'Anulación venta') === 0) { $mov = 'anulacion_venta'; }
                elseif (strpos($d, 'Anulación compra') === 0) { $mov = 'anulacion_compra'; }
                elseif (strpos($d, 'Anulación gasto') === 0) { $mov = 'anulacion_gasto'; }
                elseif (strpos($d, 'Anulación ingreso') === 0) { $mov = 'anulacion_aporte'; }
                elseif ($row_registros['tipo'] == 'EGRESO' && ($row_registros['pedido_compra_id'] != '' || strpos($d, 'Compra') === 0)) { $mov = 'compra'; }
                elseif ($row_registros['tipo'] == 'EGRESO' && ($row_registros['gasto_id'] != '' || strpos($d, 'Gasto') === 0)) { $mov = 'gasto'; }
                elseif ($row_registros['manual'] == 1) { $mov = 'aporte'; }

                $proveedor = ($row_registros['compra_proveedor'] != '') ? ' - ' . $row_registros['compra_proveedor'] : '';
                $texto = $d;
                if ($mov == 'compra' && $row_registros['pedido_compra_id'] != '') {
                    $texto = 'Compra a proveedores #' . $row_registros['pedido_compra_id'] . $proveedor;
                } elseif ($mov == 'anulacion_compra' && $row_registros['pedido_compra_id'] != '') {
                    $texto = 'Anulación compra a proveedores #' . $row_registros['pedido_compra_id'] . $proveedor;
                } elseif ($mov == 'gasto' && $row_registros['gasto_desc'] != '') {
                    $texto = $d . ' - ' . $row_registros['gasto_desc'] . ' (' . $row_registros['nombre_categoria'] . ')';
                } elseif ($mov == 'anulacion_gasto' && $row_registros['gasto_desc'] != '') {
                    // se guarda "Anulación gasto #N - quién - motivo": quién se ve en Ver, acá va el gasto y el motivo
                    $resto = substr($d, strlen('Anulación gasto #' . $row_registros['gasto_id'] . ' - '));
                    $motivo = (strpos($resto, ' - ') !== false) ? substr($resto, strpos($resto, ' - ') + 3) : $resto;
                    $texto = 'Anulación gasto #' . $row_registros['gasto_id'] . ' - ' . $row_registros['gasto_desc'] . ' (' . $row_registros['nombre_categoria'] . ') - ' . $motivo;
                }

                // COMPROBAR BUSCADOR Y FILTRO
                if (($tipo == 'todos' || $mov == $tipo || $row_registros['tipo'] == $tipo)
        && ($buscar == '' || stripos($texto, $buscar) !== false)
                    && ($fecha_desde == '' || $fecha >= $fecha_desde)
                    && ($fecha_hasta == '' || $fecha <= $fecha_hasta)) {

                    if ($row_registros['tipo'] == 'INGRESO') {
                        $entro += $row_registros['monto'];
                    } else {
                        $salio += $row_registros['monto'];
                    }
                    // CIERRES VIEJOS: guardaban tarjeta y transferencia en un solo renglón, se muestran separados
                    $partes = array();
                    if (substr($row_registros['desripcion'], -26) == ' - tarjeta y transferencia') {
                        $base = substr($row_registros['desripcion'], 0, -26);
                        $tarjeta = min($row_registros['tarjeta_vieja'], $row_registros['monto']);
                        $transferencia = $row_registros['monto'] - $tarjeta;
                        if ($transferencia > 0) { $partes[] = array($base . ' - transferencia', $transferencia); }
                        if ($tarjeta > 0) { $partes[] = array($base . ' - tarjeta', $tarjeta); }
                    } else {
                        $partes[] = array($texto, $row_registros['monto']);
                    }
                    $saldo_fila = $saldo_despues;
                    foreach ($partes as $parte) {
            ?>
                <tr>
                    <td><?php echo date('d/m/Y H:i', strtotime($row_registros['fecha'])); ?></td>
                    <td>
                        <?php echo htmlspecialchars($parte[0]); ?>
                        <?php if ($row_registros['anulado'] > 0) { ?> <span class="bakery-badge">Anulado</span><?php } ?>
                    </td>
                    <?php if ($row_registros['tipo'] == 'INGRESO') { ?>
                        <td class="num ingreso">$<?php echo number_format($parte[1], 2, ',', '.'); ?></td>
                        <td></td>
                    <?php } else { ?>
                        <td></td>
                        <td class="num egreso">$<?php echo number_format($parte[1], 2, ',', '.'); ?></td>
                    <?php } ?>
                    <td class="num">$<?php echo number_format($saldo_fila, 2, ',', '.'); ?></td>
                    <td style="text-align: center;">
                        <a href="registros_financieros_detalle.php?id=<?php echo $row_registros['id_registro_financiero']; ?>">Ver</a>
                        <?php if ($row_registros['manual'] == 1 && $row_registros['anulado'] == 0 && $row_registros['usado'] == 0 && $puede_anular) { ?>
                            <a href="registros_financieros_anular.php?id=<?php echo $row_registros['id_registro_financiero']; ?>">Anular</a>
                        <?php } ?>

                    </td>
                </tr>
            <?php
                        if ($row_registros['tipo'] == 'INGRESO') {
                            $saldo_fila -= $parte[1];
                        } else {
                            $saldo_fila += $parte[1];
                        }
                    }
                }
            }
            ?>
                <tr>
                    <td colspan="2" style="text-align: right;"><b>Total de la lista:</b></td>
                    <td class="num ingreso">$<?php echo number_format($entro, 2, ',', '.'); ?></td>
                    <td class="num egreso">$<?php echo number_format($salio, 2, ',', '.'); ?></td>
                    <td></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
