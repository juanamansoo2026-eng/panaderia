<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

// FILTROS (los mismos del panel de compras)
$proveedor = isset($_GET['proveedor']) ? $_GET['proveedor'] : '';
$materia = isset($_GET['materia']) ? $_GET['materia'] : '';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';

$registros = mysqli_query($conex, "SELECT id_pedido_compra, pedido_compra.proveedor_id, proveedor.nombre, proveedor.apellido, materia_prima_id, materia_prima.nombre_mp,
    marca_pc, cantidad, pedido_compra.precio, total, fecha, estado_compra
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
    ORDER BY id_pedido_compra DESC")
or die ("problema en la consulta".mysqli_error($conex));
mysqli_close($conex);

$rellenocuadro = '';
$cantidad = 0;
$total_general = 0;
while ($row_registros = mysqli_fetch_assoc($registros)) {
    $fecha = substr($row_registros['fecha'], 0, 10);

    // COMPROBAR BUSCADOR Y FILTRO
    if (($proveedor == '' || $row_registros['proveedor_id'] == $proveedor)
        && ($materia == '' || $row_registros['materia_prima_id'] == $materia)
        && ($fecha_desde == '' || $fecha >= $fecha_desde)
        && ($fecha_hasta == '' || $fecha <= $fecha_hasta)
        && ($estado == 'todos' || $row_registros['estado_compra'] == $estado)) {
        $cantidad++;
        // las anuladas se muestran pero no suman
        if ($row_registros['estado_compra'] != 'Anulado') {
            $total_general += $row_registros['total'];
        }
        $rellenocuadro = $rellenocuadro.'<tr>
            <td>'.$row_registros['id_pedido_compra'].'</td>
            <td>'.date('d/m/Y H:i', strtotime($row_registros['fecha'])).'</td>
            <td style="text-align:left;">'.htmlspecialchars($row_registros['nombre'].' '.$row_registros['apellido']).'</td>
            <td style="text-align:left;">'.htmlspecialchars($row_registros['nombre_mp']).'</td>
            <td>'.htmlspecialchars($row_registros['marca_pc']).'</td>
            <td>'.$row_registros['cantidad'].'</td>
            <td style="text-align:right;">$ '.number_format($row_registros['precio'], 2, ',', '.').'</td>
            <td>'.$row_registros['estado_compra'].'</td>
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

$html = '
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Historial de Compras a Proveedores</title>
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
                <div style="font-size:17px;">Historial de Compras a Proveedores</div>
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
            <td>N°</td><td>FECHA</td><td style="text-align:left;">PROVEEDOR</td><td style="text-align:left;">MATERIA PRIMA</td><td>MARCA</td><td>CANTIDAD</td><td style="text-align:right;">P. UNITARIO</td><td>ESTADO</td><td style="text-align:right;">TOTAL</td>
        </tr>
        '.$rellenocuadro.'
        <tr class="negrita">
            <td colspan=9 style="text-align:right;">Total comprado (sin anuladas): $ '.number_format($total_general, 2, ',', '.').'</td>
        </tr>
    </table>
</body>
</html>
';

$mpdf = new \Mpdf\Mpdf([ 'format' => 'A4', 'orientation' => 'L', 'margin_left' => '15', 'margin_right' =>'15', 'margin_top'=>'15', 'margin_bottom'=>'20']);
$mpdf ->setAutoBottomMargin = 'stretch';
$mpdf -> writeHTML($html);
$mpdf -> Output ('Historial_compras.pdf', 'I');
?>
