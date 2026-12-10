<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

// PDF DEL REPORTE: STOCK VALORIZADO (mismos filtros que la pantalla)
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$proveedor = isset($_GET['proveedor']) ? $_GET['proveedor'] : '';

$materias = mysqli_query($conex, "SELECT id_materia_prima, nombre_mp, nombre_marca, materia_prima.proveedor_id,
    proveedor.nombre, proveedor.apellido, materia_prima.Precio,
    (SELECT IFNULL(SUM(stock_total), 0) FROM inventario
        WHERE inventario.materia_prima_id = materia_prima.id_materia_prima AND inventario.baja = 1) AS stock,
    (SELECT precio FROM pedido_compra
        WHERE pedido_compra.materia_prima_id = materia_prima.id_materia_prima AND estado_compra <> 'Anulado'
        ORDER BY fecha DESC, id_pedido_compra DESC LIMIT 1) AS ultimo_precio
    FROM materia_prima
    INNER JOIN proveedor ON proveedor.id_proveedor = materia_prima.proveedor_id
    INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
    ORDER BY nombre_mp")
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");
$compras = mysqli_query($conex, "SELECT materia_prima_id, cantidad, total, fecha FROM pedido_compra WHERE estado_compra <> 'Anulado'")
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");

// NOMBRE DEL PROVEEDOR FILTRADO (para el pie)
$nombre_proveedor = 'Todos';
if ($proveedor != '') {
    $id_proveedor = (int) $proveedor;
    $fila_proveedor = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM proveedor WHERE id_proveedor = '$id_proveedor'"));
    if ($fila_proveedor) { $nombre_proveedor = $fila_proveedor['nombre'] . ' ' . $fila_proveedor['apellido']; }
}

// NOMBRE DEL USUARIO QUE IMPRIME
$usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
$empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));
$quien = $empleado ? $empleado['nombre'] . ' ' . $empleado['apellido'] : $_SESSION['username'];
mysqli_close($conex);

$comprado = [];
while ($row = mysqli_fetch_assoc($compras)) {
    $dia = date('Y-m-d', strtotime($row['fecha']));
    if (($fecha_desde == '' || $dia >= $fecha_desde) && ($fecha_hasta == '' || $dia <= $fecha_hasta)) {
        $id = $row['materia_prima_id'];
        if (!isset($comprado[$id])) { $comprado[$id] = ['cantidad' => 0, 'total' => 0]; }
        $comprado[$id]['cantidad'] += $row['cantidad'];
        $comprado[$id]['total'] += $row['total'];
    }
}

$rellenocuadro = '';
$tot_stock = 0; $tot_valor = 0; $tot_cant_comprada = 0; $tot_comprado = 0;
while ($row = mysqli_fetch_assoc($materias)) {
    if ($proveedor == '' || $row['proveedor_id'] == $proveedor) {
        $id = $row['id_materia_prima'];
        $precio = ($row['ultimo_precio'] !== null) ? $row['ultimo_precio'] : $row['Precio'];
        $cant_comprada = isset($comprado[$id]) ? $comprado[$id]['cantidad'] : 0;
        $total_comprado = isset($comprado[$id]) ? $comprado[$id]['total'] : 0;
        if (($fecha_desde == '' && $fecha_hasta == '') ? ($row['stock'] > 0 || $cant_comprada > 0) : $cant_comprada > 0) { // con fechas: solo lo que se compró en esas fechas
            $valor = $row['stock'] * $precio;
            $tot_stock += $row['stock'];
            $tot_valor += $valor;
            $tot_cant_comprada += $cant_comprada;
            $tot_comprado += $total_comprado;
            $rellenocuadro = $rellenocuadro.'<tr>
                <td style="text-align:left;">'.htmlspecialchars($row['nombre_mp']).'</td>
                <td>'.htmlspecialchars($row['nombre_marca']).'</td>
                <td style="text-align:left;">'.htmlspecialchars($row['nombre'].' '.$row['apellido']).'</td>
                <td>'.$row['stock'].'</td>
                <td style="text-align:right;">$ '.number_format($precio, 2, ',', '.').'</td>
                <td style="text-align:right;">$ '.number_format($valor, 2, ',', '.').'</td>
                <td>'.$cant_comprada.'</td>
                <td style="text-align:right;">$ '.number_format($total_comprado, 2, ',', '.').'</td>
                </tr>';
        }
    }
}
if ($rellenocuadro == '') {
    $rellenocuadro = '<tr><td colspan=8>No hay materias primas con stock o compras.</td></tr>';
}

$texto_filtros = 'Entró por compras desde: '.($fecha_desde == '' ? '-' : date('d/m/Y', strtotime($fecha_desde))).' | Hasta: '.($fecha_hasta == '' ? '-' : date('d/m/Y', strtotime($fecha_hasta))).' | Proveedor: '.$nombre_proveedor;

$html = '
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Stock valorizado</title>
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
                <div style="font-size:17px;">Reporte: Stock valorizado</div>
            </td>
        </tr>
    </table>
    <p>______________________________________________________________________________________________________</p>
    <br>
    <table class="lista" width="100%" style="text-align:center;">
        <tr class="negrita" style="background:silver;">
            <td style="text-align:left;">MATERIA PRIMA</td><td>MARCA</td><td style="text-align:left;">PROVEEDOR</td><td>STOCK</td><td style="text-align:right;">ÚLTIMO PRECIO</td><td style="text-align:right;">VALOR</td><td>COMPRADO (CANT.)</td><td style="text-align:right;">COMPRADO ($)</td>
        </tr>
        '.$rellenocuadro.'
        <tr class="negrita">
            <td colspan=3 style="text-align:left;">TOTAL</td>
            <td>'.$tot_stock.'</td>
            <td></td>
            <td style="text-align:right;">$ '.number_format($tot_valor, 2, ',', '.').'</td>
            <td>'.$tot_cant_comprada.'</td>
            <td style="text-align:right;">$ '.number_format($tot_comprado, 2, ',', '.').'</td>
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
$mpdf -> Output ('Reporte_stock.pdf', 'I');
?>
