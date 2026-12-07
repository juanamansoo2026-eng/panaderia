<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

$id_gasto = (int) $_REQUEST['id_gasto'];

// DATOS DEL GASTO
$registro = mysqli_query($conex, "SELECT gastos_administrativos.*, categoria_gasto.nombre_categoria
    FROM gastos_administrativos
    INNER JOIN categoria_gasto ON categoria_gasto.id_categoria_gasto = gastos_administrativos.categoria_gasto_id
    WHERE id_gasto = '$id_gasto'") or die ("Ocurrió un error. Volvé e intentá de nuevo.");
$row_registro = mysqli_fetch_assoc($registro);

if (!$row_registro) {
    header('location: gastos_administrativos_panel.php');
    exit();
}

// SI ESTÁ ANULADO: la anulación quedó en el capital ("Anulación gasto #N - quién - motivo")
$anulado = '';
if ($row_registro['baja'] == 0) {
    $anulacion = mysqli_fetch_assoc(mysqli_query($conex, "SELECT desripcion, fecha FROM registros_financieros
        WHERE desripcion LIKE 'Anulación gasto #$id_gasto - %' ORDER BY id_registro_financiero DESC LIMIT 1"));
    $anulado = '<div class="negrita" style="text-align:center; font-size:22px;">ANULADO</div>';
    if ($anulacion) {
        $anulado .= '<div style="text-align:center;">' . date('d/m/Y H:i', strtotime($anulacion['fecha'])) . ' - '
            . str_replace('Anulación gasto #' . $id_gasto . ' - ', '', $anulacion['desripcion']) . '</div>';
    }
}
mysqli_close($conex);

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
    <div class="negrita" style="text-align:right;">COMPROBANTE DE GASTO Nº ' . $row_registro['id_gasto'] . '</div>
    ' . $anulado . '
    <div class="linea"></div>
    <table border=0 width="100%">
        <tr><td class="negrita">Fecha: ' . date('d/m/Y H:i', strtotime($row_registro['fecha'])) . '</td></tr>
        <tr><td class="negrita">Registró: ' . htmlspecialchars($row_registro['empleado']) . '</td></tr>
        <tr><td class="negrita">Estado: ' . ($row_registro['baja'] == 1 ? 'Confirmado' : 'Anulado') . '</td></tr>
    </table>
    <table border=0 width="100%" style="text-align:center;">
        <tr><td colspan=3 style="background:silver;">DETALLE DEL GASTO</td></tr>
        <tr>
            <td width="50%">DESCRIPCIÓN</td>
            <td width="30%">CATEGORÍA</td>
            <td width="20%">MONTO</td>
        </tr>
        <tr>
            <td style="text-align:left;">' . htmlspecialchars($row_registro['descripcion']) . '</td>
            <td>' . htmlspecialchars($row_registro['nombre_categoria']) . '</td>
            <td style="text-align:right;">$ ' . number_format($row_registro['monto'], 2, ',', '.') . '</td>
        </tr>
    </table>
    <div class="linea"></div>
    <div class="negrita" style="text-align:right;">Total: $' . number_format($row_registro['monto'], 2, ',', '.') . '</div>
    <div style="text-align:right;">Pagado con el capital total</div>
</body>
</html>';

$mpdf = new \Mpdf\Mpdf(['format' => 'A4', 'margin_left' => '30', 'margin_right' => '20', 'margin_top' => '15', 'margin_bottom' => '20']);
$mpdf->writeHTML($html);
$mpdf->Output('Gasto' . $row_registro['id_gasto'] . '.pdf', 'I');
?>
