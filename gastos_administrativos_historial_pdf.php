<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

// FILTROS (los mismos del panel de gastos)
$categoria = isset($_GET['categoria']) ? trim($_GET['categoria']) : '';
$fecha_desde = isset($_GET['fecha_desde']) ? trim($_GET['fecha_desde']) : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? trim($_GET['fecha_hasta']) : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';

$registros = mysqli_query($conex, "SELECT id_gasto, turno_id,
    gastos_administrativos.descripcion, categoria_gasto_id, nombre_categoria,
    monto, empleado, gastos_administrativos.fecha, gastos_administrativos.baja
    FROM gastos_administrativos
    INNER JOIN turno_caja ON turno_caja.id_turno = gastos_administrativos.turno_id
    INNER JOIN categoria_gasto ON categoria_gasto.id_categoria_gasto = gastos_administrativos.categoria_gasto_id
    ORDER BY gastos_administrativos.fecha DESC")
    or die("Problema en la consulta " . mysqli_error($conex));
mysqli_close($conex);

$rellenocuadro = '';
$cantidad = 0;
$total_general = 0;
while ($row_registros = mysqli_fetch_assoc($registros)) {
    $fecha = date('Y-m-d', strtotime($row_registros['fecha']));

    // COMPROBAR LOS FILTROS
    if (
        ($categoria == '' || $row_registros['categoria_gasto_id'] == $categoria) &&
        ($fecha_desde == '' || $fecha >= $fecha_desde) &&
        ($fecha_hasta == '' || $fecha <= $fecha_hasta) &&
        ($estado == 'todos' || $row_registros['baja'] == $estado)
    ) {
        $cantidad++;
        // los anulados se muestran pero no suman
        if ($row_registros['baja'] == 1) {
            $total_general += $row_registros['monto'];
        }
        $rellenocuadro = $rellenocuadro.'<tr>
            <td>'.$row_registros['id_gasto'].'</td>
            <td>'.date('d/m/Y H:i', strtotime($row_registros['fecha'])).'</td>
            <td style="text-align:left;">'.htmlspecialchars($row_registros['descripcion']).'</td>
            <td>'.htmlspecialchars($row_registros['nombre_categoria']).'</td>
            <td>'.htmlspecialchars($row_registros['empleado']).'</td>
            <td>'.($row_registros['baja'] == 1 ? 'Confirmado' : 'Anulado').'</td>
            <td style="text-align:right;">$ '.number_format($row_registros['monto'], 2, ',', '.').'</td>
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
    <title>Historial de Gastos Administrativos</title>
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
                <div style="font-size:17px;">Historial de Gastos Administrativos</div>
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
            <td>N°</td><td>FECHA</td><td style="text-align:left;">DESCRIPCIÓN</td><td>CATEGORÍA</td><td>EMPLEADO</td><td>ESTADO</td><td style="text-align:right;">MONTO</td>
        </tr>
        '.$rellenocuadro.'
        <tr class="negrita">
            <td colspan=7 style="text-align:right;">Total gastado (sin anulados): $ '.number_format($total_general, 2, ',', '.').'</td>
        </tr>
    </table>
</body>
</html>
';

$mpdf = new \Mpdf\Mpdf([ 'format' => 'A4', 'orientation' => 'L', 'margin_left' => '15', 'margin_right' =>'15', 'margin_top'=>'15', 'margin_bottom'=>'20']);
$mpdf ->setAutoBottomMargin = 'stretch';
$mpdf -> writeHTML($html);
$mpdf -> Output ('Historial_gastos.pdf', 'I');
?>
