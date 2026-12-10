<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');
date_default_timezone_set('America/Argentina/Salta');

// FILTROS (los mismos de la pantalla Capital Total)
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

// CAPITAL TOTAL (sin filtros)
$capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
    IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) - IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total
    FROM registros_financieros"))
or die ("Ocurrió un error. Volvé e intentá de nuevo.");

// MOVIMIENTOS DEL CAPITAL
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

$rellenocuadro = '';
$entro = 0;
$salio = 0;
$saldo = $capital['total']; // SALDO: se arranca del capital de hoy y se va para atrás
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
            if ($row_registros['tipo'] == 'INGRESO') {
                $col_entro = '$ '.number_format($parte[1], 2, ',', '.');
                $col_salio = '';
            } else {
                $col_entro = '';
                $col_salio = '$ '.number_format($parte[1], 2, ',', '.');
            }

            $rellenocuadro = $rellenocuadro.'<tr>
                <td>'.date('d/m/Y H:i', strtotime($row_registros['fecha'])).'</td>
                <td style="text-align:left;">'.htmlspecialchars($parte[0])
                    .($row_registros['anulado'] > 0 ? ' (anulado)' : '').'</td>
                <td style="text-align:right;">'.$col_entro.'</td>
                <td style="text-align:right;">'.$col_salio.'</td>
                <td style="text-align:right;">$ '.number_format($saldo_fila, 2, ',', '.').'</td>
                </tr>';
            if ($row_registros['tipo'] == 'INGRESO') {
                $saldo_fila -= $parte[1];
            } else {
                $saldo_fila += $parte[1];
            }
        }
    }
}
mysqli_close($conex);

// TEXTO DEL PERIODO
if ($fecha_desde == '' && $fecha_hasta == '') {
    $periodo = 'Todas las fechas';
} else {
    $periodo = 'Desde: '.($fecha_desde == '' ? '-' : date('d/m/Y', strtotime($fecha_desde))).'  Hasta: '.($fecha_hasta == '' ? '-' : date('d/m/Y', strtotime($fecha_hasta)));
}
if ($tipo == 'INGRESO') {
    $periodo = $periodo.' - Solo lo que entró';
} elseif ($tipo == 'EGRESO') {
    $periodo = $periodo.' - Solo lo que salió';
} elseif (isset($tipos_mov[$tipo])) {
    $periodo = $periodo.' - '.$tipos_mov[$tipo];
}
if ($buscar != '') {
    $periodo = $periodo.' - Buscar: '.htmlspecialchars($buscar);
}

$html = '
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Historial del Capital</title>
    <style type="text/css">
        body { font-family: Arial; font-size: 0.9em; }
        .negrita { font-weight: bold; }
        table.lista { border-collapse: collapse; }
        table.lista td { padding: 4px; border-bottom: 1px solid #ccc; }
    </style>
</head>
<body>
    <table width="100%" border=0>
        <tr>
            <td style="font-size:29px;" align="right">
                <div>PANADERIA M</div>
                <div style="font-size:17px;">Historial del Capital Total</div>
            </td>
        </tr>
    </table>
    <p>______________________________________________________________________________________________________</p>
    <table border=0 width="100%">
        <tr><td class="negrita">Fecha de impresión: '.date('d/m/Y H:i').'</td></tr>
        <tr><td class="negrita">'.$periodo.'</td></tr>
    </table>
    <br>
    <table class="lista" width="100%" style="text-align:center;">
        <tr>
            <td colspan=5 style="background:silver;">MOVIMIENTOS</td>
        </tr>
        <tr class="negrita">
            <td width="17%">FECHA</td>
            <td width="41%" style="text-align:left;">DETALLE</td>
            <td width="14%" style="text-align:right;">ENTRÓ</td>
            <td width="14%" style="text-align:right;">SALIÓ</td>
            <td width="14%" style="text-align:right;">SALDO</td>
        </tr>
        '.$rellenocuadro.'
        <tr class="negrita">
            <td colspan=2 style="text-align:right;">Total:</td>
            <td style="text-align:right;">$ '.number_format($entro, 2, ',', '.').'</td>
            <td style="text-align:right;">$ '.number_format($salio, 2, ',', '.').'</td>
            <td></td>
        </tr>
    </table>
</body>
</html>
';

$mpdf = new \Mpdf\Mpdf([ 'format' => 'A4', 'margin_left' => '20', 'margin_right' =>'15', 'margin_top'=>'15', 'margin_bottom'=>'20']);
$mpdf ->setAutoBottomMargin = 'stretch';
$mpdf -> writeHTML($html);
$mpdf -> Output ('Historial_capital.pdf', 'I');
?>
