<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

// PDF DEL REPORTE: RESULTADO POR MES (mismos filtros que la pantalla)
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$forma_pago = isset($_GET['forma_pago']) ? $_GET['forma_pago'] : 'todas';

$ventas = mysqli_query($conex, "SELECT fecha, total, forma_pago FROM ventas WHERE estado_venta <> 'Anulado'")
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");
$compras = mysqli_query($conex, "SELECT fecha, total FROM pedido_compra WHERE estado_compra <> 'Anulado'")
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");
$gastos = mysqli_query($conex, "SELECT fecha, monto FROM gastos_administrativos WHERE baja = 1")
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");

// NOMBRE DEL USUARIO QUE IMPRIME
$usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
$empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));
$quien = $empleado ? $empleado['nombre'] . ' ' . $empleado['apellido'] : $_SESSION['username'];
mysqli_close($conex);

$meses = [];
while ($row = mysqli_fetch_assoc($ventas)) {
    $dia = date('Y-m-d', strtotime($row['fecha']));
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
krsort($meses);

$nombres_mes = ['01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
    '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'];

$rellenocuadro = '';
$tot_cant = 0; $tot_ventas = 0; $tot_compras = 0; $tot_gastos = 0;
foreach ($meses as $mes => $m) {
    $resultado = $m['ventas'] - $m['compras'] - $m['gastos'];
    $tot_cant += $m['cant_ventas'];
    $tot_ventas += $m['ventas'];
    $tot_compras += $m['compras'];
    $tot_gastos += $m['gastos'];
    $rellenocuadro = $rellenocuadro.'<tr>
        <td style="text-align:left;">'.$nombres_mes[substr($mes, 5, 2)].' '.substr($mes, 0, 4).'</td>
        <td>'.$m['cant_ventas'].'</td>
        <td style="text-align:right;">$ '.number_format($m['ventas'], 2, ',', '.').'</td>
        <td style="text-align:right;">$ '.number_format($m['compras'], 2, ',', '.').'</td>
        <td style="text-align:right;">$ '.number_format($m['gastos'], 2, ',', '.').'</td>
        <td style="text-align:right; color:'.($resultado < 0 ? '#b00020' : '#2E7D32').';">$ '.number_format($resultado, 2, ',', '.').'</td>
        </tr>';
}
if ($rellenocuadro == '') {
    $rellenocuadro = '<tr><td colspan=6>No hay movimientos.</td></tr>';
}

// TEXTO DE LOS FILTROS (va en el pie)
$texto_filtros = 'Desde: '.($fecha_desde == '' ? '-' : $nombres_mes[substr($fecha_desde, 5, 2)].' '.substr($fecha_desde, 0, 4)).' | Hasta: '.($fecha_hasta == '' ? '-' : $nombres_mes[substr($fecha_hasta, 5, 2)].' '.substr($fecha_hasta, 0, 4)).' | Forma de pago: '.ucfirst($forma_pago);

$html = '
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Resultado por mes</title>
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
                <div style="font-size:17px;">Reporte: Resultado por mes (ventas - compras - gastos)</div>
            </td>
        </tr>
    </table>
    <p>______________________________________________________________________________________________________</p>
    <br>
    <table class="lista" width="100%" style="text-align:center;">
        <tr class="negrita" style="background:silver;">
            <td style="text-align:left;">MES</td><td>CANT. VENTAS</td><td style="text-align:right;">VENTAS</td><td style="text-align:right;">COMPRAS</td><td style="text-align:right;">GASTOS</td><td style="text-align:right;">RESULTADO</td>
        </tr>
        '.$rellenocuadro.'
        <tr class="negrita">
            <td style="text-align:left;">TOTAL</td>
            <td>'.$tot_cant.'</td>
            <td style="text-align:right;">$ '.number_format($tot_ventas, 2, ',', '.').'</td>
            <td style="text-align:right;">$ '.number_format($tot_compras, 2, ',', '.').'</td>
            <td style="text-align:right;">$ '.number_format($tot_gastos, 2, ',', '.').'</td>
            <td style="text-align:right;">$ '.number_format($tot_ventas - $tot_compras - $tot_gastos, 2, ',', '.').'</td>
        </tr>
    </table>
</body>
</html>
';

// PIE: filtros aplicados, usuario, fecha y hora
$pie = '<table width="100%" style="font-size:9px; border-top:1px solid #999;">
    <tr><td>Filtros: '.htmlspecialchars($texto_filtros).'</td><td align="right">Página {PAGENO} de {nbpg}</td></tr>
    <tr><td>Usuario: '.htmlspecialchars($quien).' | Fecha y hora: '.date('d/m/Y H:i').'</td><td></td></tr>
</table>';

$mpdf = new \Mpdf\Mpdf([ 'format' => 'A4', 'orientation' => 'P', 'margin_left' => '15', 'margin_right' =>'15', 'margin_top'=>'15', 'margin_bottom'=>'25']);
$mpdf -> SetHTMLFooter($pie);
$mpdf -> writeHTML($html);
$mpdf -> Output ('Reporte_resultado.pdf', 'I');
?>
