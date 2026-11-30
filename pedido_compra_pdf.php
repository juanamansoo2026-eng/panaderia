<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

$id_pedido_compra = $_REQUEST['id_pedido_compra'];

// DATOS DE LA COMPRA
$registro = mysqli_query($conex, "SELECT pedido_compra.*, proveedor.nombre, proveedor.apellido, proveedor.razon_social, proveedor.cuil,
    materia_prima.nombre_mp, empleados.nombre AS e_nombre, empleados.apellido AS e_apellido
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
    LEFT JOIN empleados ON empleados.id_empleado = pedido_compra.empleado_id
    WHERE id_pedido_compra = '$id_pedido_compra'") or die('Problemas con la consulta');
$row_registro = mysqli_fetch_assoc($registro);
mysqli_close($conex);

$anulada = '';
if ($row_registro['estado_compra'] == 'Anulado') {
    $anulada = '<div class="negrita" style="text-align:center; font-size:22px;">ANULADA</div>
        <div style="text-align:center;">' . date('d/m/Y H:i', strtotime($row_registro['fecha_anulacion'])) . ' - ' . $row_registro['usuario_anulacion'] . ' - Motivo: ' . $row_registro['motivo_anulacion'] . '</div>';
}

$html = '
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style type="text/css">
        body { font-family: Arial; font-size: 0.9em; }
        .negrita { font-weight: bold; }
        .linea { border-bottom: 2px solid #000; margin: 10px 0; }
    </style>
</head>
<body>
    <table width="100%" border=0>
        <tr>
            <td style="font-size:29px;" align="right">PANADERIA M</td>
        </tr>
    </table>
    <div class="negrita" style="text-align:right;">PEDIDO DE COMPRA Nº ' . $row_registro['id_pedido_compra'] . '</div>
    ' . $anulada . '
    <div class="linea"></div>
    <table border=0 width="100%">
        <tr><td class="negrita">Fecha: ' . date('d/m/Y H:i', strtotime($row_registro['fecha'])) . '</td></tr>
        <tr><td class="negrita">Proveedor: ' . $row_registro['apellido'] . ' ' . $row_registro['nombre'] . ' - ' . $row_registro['razon_social'] . ' - CUIL: ' . $row_registro['cuil'] . '</td></tr>
        <tr><td class="negrita">Registró: ' . $row_registro['e_apellido'] . ' ' . $row_registro['e_nombre'] . '</td></tr>
        <tr><td class="negrita">Caja Nº: ' . $row_registro['turno_id'] . ' - Estado: ' . $row_registro['estado_compra'] . '</td></tr>
    </table>
    <table border=0 width="100%" style="text-align:center;">
        <tr><td colspan=5 style="background:silver;">DETALLE DE LA COMPRA</td></tr>
        <tr>
            <td width="35%">MATERIA PRIMA</td>
            <td width="20%">MARCA</td>
            <td width="10%">CANTIDAD</td>
            <td width="15%">PRECIO UNITARIO</td>
            <td width="15%">TOTAL</td>
        </tr>
        <tr>
            <td style="text-align:left;">' . strtoupper($row_registro['nombre_mp']) . '</td>
            <td>' . $row_registro['marca_pc'] . '</td>
            <td>' . $row_registro['cantidad'] . '</td>
            <td>$ ' . number_format($row_registro['precio'], 2, ',', '.') . '</td>
            <td style="text-align:right;">$ ' . number_format($row_registro['total'], 2, ',', '.') . '</td>
        </tr>
    </table>
    <div class="linea"></div>
    <div class="negrita" style="text-align:right;">Total: $' . number_format($row_registro['total'], 2, ',', '.') . '</div>
</body>
</html>';

$mpdf = new \Mpdf\Mpdf(['format' => 'A4', 'margin_left' => '30', 'margin_right' => '20', 'margin_top' => '15', 'margin_bottom' => '20']);
$mpdf->writeHTML($html);
$mpdf->Output('Pedido_compra' . $row_registro['id_pedido_compra'] . '.pdf', 'I');
?>
