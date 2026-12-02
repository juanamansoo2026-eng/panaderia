<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

// FILTROS (los mismos del panel de ventas)
$buscar_cliente = isset($_GET['buscar_cliente']) ? trim($_GET['buscar_cliente']) : '';
$producto = isset($_GET['producto']) ? $_GET['producto'] : '';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';
$caja = isset($_GET['caja']) ? trim($_GET['caja']) : '';

$registros = mysqli_query($conex, "SELECT id_venta, turno_caja_id,
    clientes.nombre AS c_nombre, clientes.apellido AS c_apellido,
    empleados.nombre AS e_nombre, empleados.apellido AS e_apellido,
    total, forma_pago, fecha, estado_venta,
    (SELECT GROUP_CONCAT(producto_id) FROM detalle_venta WHERE detalle_venta.venta_id = ventas.id_venta) AS productos
    FROM ventas
    INNER JOIN clientes ON clientes.id_cliente = ventas.cliente_id
    INNER JOIN empleados ON empleados.id_empleado = ventas.empleado_id
    ORDER BY ventas.id_venta DESC")
    or die("Problema en la consulta " . mysqli_error($conex));
mysqli_close($conex);

$rellenocuadro = '';
$cantidad = 0;
$total_general = 0;
while ($row_registros = mysqli_fetch_assoc($registros)) {
    $estado_venta = ($row_registros['estado_venta'] == 'Anulado') ? 'Anulado' : 'Confirmado';

    // COMPROBAR LOS FILTROS
    if (
        ($buscar_cliente == '' || stripos($row_registros['c_nombre'] . ' ' . $row_registros['c_apellido'], $buscar_cliente) !== false) &&
        ($producto == '' || in_array($producto, explode(',', $row_registros['productos']))) &&
        ($fecha_desde == '' || date('Y-m-d', strtotime($row_registros['fecha'])) >= $fecha_desde) &&
        ($fecha_hasta == '' || date('Y-m-d', strtotime($row_registros['fecha'])) <= $fecha_hasta) &&
        ($caja == '' || $row_registros['turno_caja_id'] == $caja) &&
        ($estado == 'todos' || $estado_venta == $estado)
    ) {
        $cantidad++;
        // las anuladas se muestran pero no suman
        if ($estado_venta != 'Anulado') {
            $total_general += $row_registros['total'];
        }
        $rellenocuadro = $rellenocuadro.'<tr>
            <td>'.$row_registros['id_venta'].'</td>
            <td>'.date('d/m/Y H:i', strtotime($row_registros['fecha'])).'</td>
            <td style="text-align:left;">'.htmlspecialchars($row_registros['c_nombre'].' '.$row_registros['c_apellido']).'</td>
            <td style="text-align:left;">'.htmlspecialchars($row_registros['e_nombre'].' '.$row_registros['e_apellido']).'</td>
            <td>'.($row_registros['turno_caja_id'] ? $row_registros['turno_caja_id'] : '-').'</td>
            <td>'.htmlspecialchars($row_registros['forma_pago']).'</td>
            <td>'.$estado_venta.'</td>
            <td style="text-align:right;">$ '.number_format($row_registros['total'], 2, ',', '.').'</td>
            </tr>';
    }
}

// TEXTO DEL PERIODO
if ($fecha_desde == '' && $fecha_hasta == '') {
    $periodo = 'Todas las fechas';
} else {
    $periodo = 'Desde: '.($fecha_desde == '' ? '-' : date('d/m/Y', strtotime($fecha_desde))).'  Hasta: '.($fecha_hasta == '' ? '-' : date('d/m/Y', strtotime($fecha_hasta)));
}
if ($caja != '') {
    $periodo = $periodo.' - Caja N° '.htmlspecialchars($caja);
}

$html = '
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Historial de Ventas</title>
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
            <td style="font-size:29px;" align="right">
                <div>PANADERIA M</div>
                <div style="font-size:17px;">Historial de Ventas</div>
            </td>
        </tr>
    </table>
    <p>______________________________________________________________________________________________________</p>
    <table border=0 width="100%">
        <tr><td class="negrita">Fecha de impresión: '.date('d/m/Y H:i').'</td></tr>
        <tr><td class="negrita">'.$periodo.'</td></tr>
        <tr><td class="negrita">Cantidad: '.$cantidad.'</td></tr>
    </table>
    <br>
    <table class="lista" width="100%" style="text-align:center;">
        <tr class="negrita" style="background:silver;">
            <td>N°</td><td>FECHA</td><td style="text-align:left;">CLIENTE</td><td style="text-align:left;">EMPLEADO</td><td>CAJA</td><td>FORMA DE PAGO</td><td>ESTADO</td><td style="text-align:right;">TOTAL</td>
        </tr>
        '.$rellenocuadro.'
        <tr class="negrita">
            <td colspan=8 style="text-align:right;">Total vendido (sin anuladas): $ '.number_format($total_general, 2, ',', '.').'</td>
        </tr>
    </table>
</body>
</html>
';

$mpdf = new \Mpdf\Mpdf([ 'format' => 'A4', 'orientation' => 'L', 'margin_left' => '15', 'margin_right' =>'15', 'margin_top'=>'15', 'margin_bottom'=>'20']);
$mpdf ->setAutoBottomMargin = 'stretch';
$mpdf -> writeHTML($html);
$mpdf -> Output ('Historial_ventas.pdf', 'I');
?>
