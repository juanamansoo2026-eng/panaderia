<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

// PDF DEL REPORTE: RANKING DE CLIENTES (mismos filtros que la pantalla)
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$cliente = isset($_GET['cliente']) ? $_GET['cliente'] : '';
$forma_pago = isset($_GET['forma_pago']) ? $_GET['forma_pago'] : 'todas';

$registros = mysqli_query($conex, "SELECT ventas.cliente_id, clientes.nombre, clientes.apellido,
    ventas.total, ventas.forma_pago, ventas.fecha, ventas.turno_caja_id
    FROM ventas
    INNER JOIN clientes ON clientes.id_cliente = ventas.cliente_id
    INNER JOIN turno_caja ON turno_caja.id_turno = ventas.turno_caja_id
    WHERE ventas.estado_venta <> 'Anulado'")
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");

// NOMBRE DEL CLIENTE FILTRADO (para el pie)
$nombre_cliente = 'Todos';
if ($cliente != '') {
    $id_cliente = (int) $cliente;
    $fila_cliente = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM clientes WHERE id_cliente = '$id_cliente'"));
    if ($fila_cliente) { $nombre_cliente = $fila_cliente['nombre'] . ' ' . $fila_cliente['apellido']; }
}

// NOMBRE DEL USUARIO QUE IMPRIME
$usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
$empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));
$quien = $empleado ? $empleado['nombre'] . ' ' . $empleado['apellido'] : $_SESSION['username'];
mysqli_close($conex);

$ranking = [];
$total_general = 0;
while ($row = mysqli_fetch_assoc($registros)) {
    $dia = date('Y-m-d', strtotime($row['fecha']));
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
        $ranking[$id]['cajas'][$row['turno_caja_id']] = 1;
        $pago = strtolower($row['forma_pago']);
        if (isset($ranking[$id][$pago])) { $ranking[$id][$pago] += $row['total']; }
        if ($row['fecha'] > $ranking[$id]['ultima']) { $ranking[$id]['ultima'] = $row['fecha']; }
        $total_general += $row['total'];
    }
}
uasort($ranking, function ($a, $b) { return $b['total'] <=> $a['total']; });

$rellenocuadro = '';
$puesto = 0;
$tot_ventas = 0; $tot_efectivo = 0; $tot_tarjeta = 0; $tot_transferencia = 0;
foreach ($ranking as $r) {
    $puesto++;
    $tot_ventas += $r['ventas'];
    $tot_efectivo += $r['efectivo'];
    $tot_tarjeta += $r['tarjeta'];
    $tot_transferencia += $r['transferencia'];
    $porcentaje = ($total_general > 0) ? number_format($r['total'] * 100 / $total_general, 1, ',', '.') : '0';
    $rellenocuadro = $rellenocuadro.'<tr>
        <td>'.$puesto.'</td>
        <td style="text-align:left;">'.htmlspecialchars($r['cliente']).'</td>
        <td>'.$r['ventas'].'</td>
        <td>'.count($r['cajas']).'</td>
        <td style="text-align:right;">$ '.number_format($r['efectivo'], 2, ',', '.').'</td>
        <td style="text-align:right;">$ '.number_format($r['tarjeta'], 2, ',', '.').'</td>
        <td style="text-align:right;">$ '.number_format($r['transferencia'], 2, ',', '.').'</td>
        <td style="text-align:right;">$ '.number_format($r['total'], 2, ',', '.').'</td>
        <td>'.$porcentaje.'%</td>
        <td>'.date('d/m/Y', strtotime($r['ultima'])).'</td>
        </tr>';
}
if ($rellenocuadro == '') {
    $rellenocuadro = '<tr><td colspan=10>No hay ventas.</td></tr>';
}

$texto_filtros = 'Desde: '.($fecha_desde == '' ? '-' : date('d/m/Y', strtotime($fecha_desde))).' | Hasta: '.($fecha_hasta == '' ? '-' : date('d/m/Y', strtotime($fecha_hasta))).' | Cliente: '.$nombre_cliente.' | Forma de pago: '.ucfirst($forma_pago);

$html = '
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Ranking de clientes</title>
    <style type="text/css">
        body { font-family: Arial; font-size: 0.85em; }
        .negrita { font-weight: bold; }
        table.lista { border-collapse: collapse; }
        table.lista td { padding: 4px; border-bottom: 1px solid #ccc; }
    </style>
</head>
<body>
    <table width="100%" border=0>
        <tr>
            <td><img src="img/logo_panaderia.png" width="70"></td>
            <td style="font-size:29px;" align="right">
                <div>PANADERIA M</div>
                <div style="font-size:17px;">Reporte: Ranking de clientes por facturación</div>
            </td>
        </tr>
    </table>
    <p>______________________________________________________________________________________________________</p>
    <br>
    <table class="lista" width="100%" style="text-align:center;">
        <tr class="negrita" style="background:silver;">
            <td>PUESTO</td><td style="text-align:left;">CLIENTE</td><td>VENTAS</td><td>CAJAS</td><td style="text-align:right;">EFECTIVO</td><td style="text-align:right;">TARJETA</td><td style="text-align:right;">TRANSF.</td><td style="text-align:right;">TOTAL</td><td>%</td><td>ÚLTIMA COMPRA</td>
        </tr>
        '.$rellenocuadro.'
        <tr class="negrita">
            <td colspan=2 style="text-align:left;">TOTAL ('.count($ranking).' clientes)</td>
            <td>'.$tot_ventas.'</td>
            <td></td>
            <td style="text-align:right;">$ '.number_format($tot_efectivo, 2, ',', '.').'</td>
            <td style="text-align:right;">$ '.number_format($tot_tarjeta, 2, ',', '.').'</td>
            <td style="text-align:right;">$ '.number_format($tot_transferencia, 2, ',', '.').'</td>
            <td style="text-align:right;">$ '.number_format($total_general, 2, ',', '.').'</td>
            <td>100%</td>
            <td></td>
        </tr>
    </table>
</body>
</html>
';

$pie = '<table width="100%" style="font-size:9px; border-top:1px solid #999;">
    <tr><td>Filtros: '.htmlspecialchars($texto_filtros).'</td><td align="right">Página {PAGENO} de {nbpg}</td></tr>
    <tr><td>Usuario: '.htmlspecialchars($quien).' | Fecha y hora: '.date('d/m/Y H:i').'</td><td></td></tr>
</table>';

$mpdf = new \Mpdf\Mpdf([ 'format' => 'A4', 'orientation' => 'L', 'margin_left' => '15', 'margin_right' =>'15', 'margin_top'=>'15', 'margin_bottom'=>'25']);
$mpdf -> SetHTMLFooter($pie);
$mpdf -> writeHTML($html);
$mpdf -> Output ('Reporte_clientes.pdf', 'I');
?>
