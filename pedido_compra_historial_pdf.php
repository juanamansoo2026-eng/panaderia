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

// UNA FILA POR PEDIDO (igual que el panel)
$registros = mysqli_query($conex, "SELECT MIN(id_pedido_compra) AS numero, pedido_compra.proveedor_id, proveedor.nombre, proveedor.apellido, fecha,
    GROUP_CONCAT(materia_prima.nombre_mp ORDER BY id_pedido_compra SEPARATOR ', ') AS materias,
    GROUP_CONCAT(materia_prima_id) AS materias_id,
    COUNT(*) AS items, SUM(estado_compra = 'Anulado') AS anuladas,
    SUM(IF(estado_compra = 'Anulado', 0, total)) AS total
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
    GROUP BY pedido_compra.proveedor_id, proveedor.nombre, proveedor.apellido, fecha, empleado_id
    ORDER BY numero DESC")
or die ("problema en la consulta".mysqli_error($conex));
mysqli_close($conex);

$rellenocuadro = '';
$cantidad = 0;
$total_general = 0;
while ($row_registros = mysqli_fetch_assoc($registros)) {
    $fecha = substr($row_registros['fecha'], 0, 10);
    // ESTADO DEL PEDIDO: anulado solo si se anularon todas sus materias primas
    $estado_pedido = ($row_registros['anuladas'] == $row_registros['items']) ? 'Anulado' : 'Confirmado';

    // COMPROBAR BUSCADOR Y FILTRO
    if (($proveedor == '' || $row_registros['proveedor_id'] == $proveedor)
        && ($materia == '' || in_array($materia, explode(',', $row_registros['materias_id'])))
        && ($fecha_desde == '' || $fecha >= $fecha_desde)
        && ($fecha_hasta == '' || $fecha <= $fecha_hasta)
        && ($estado == 'todos' || $estado_pedido == $estado)) {
        $cantidad++;
        // el total ya viene sin las anuladas
        $total_general += $row_registros['total'];
        $texto_estado = $estado_pedido;
        if ($estado_pedido == 'Confirmado' && $row_registros['anuladas'] > 0) {
            $texto_estado = 'Confirmado ('.$row_registros['anuladas'].' anulada'.($row_registros['anuladas'] > 1 ? 's' : '').')';
        }
        $rellenocuadro = $rellenocuadro.'<tr>
            <td>'.$row_registros['numero'].'</td>
            <td>'.date('d/m/Y H:i', strtotime($row_registros['fecha'])).'</td>
            <td style="text-align:left;">'.htmlspecialchars($row_registros['nombre'].' '.$row_registros['apellido']).'</td>
            <td style="text-align:left;">'.htmlspecialchars($row_registros['materias']).'</td>
            <td>'.$texto_estado.'</td>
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
            <td>N°</td><td>FECHA</td><td style="text-align:left;">PROVEEDOR</td><td style="text-align:left;">MATERIAS PRIMAS</td><td>ESTADO</td><td style="text-align:right;">TOTAL</td>
        </tr>
        '.$rellenocuadro.'
        <tr class="negrita">
            <td colspan=6 style="text-align:right;">Total comprado (sin anuladas): $ '.number_format($total_general, 2, ',', '.').'</td>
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
