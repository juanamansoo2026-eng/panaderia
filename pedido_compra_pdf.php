<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
require_once ('vendor/autoload.php');

$id_pedido_compra = $_REQUEST['id_pedido_compra'];

// DATOS DE LA COMPRA
$registro = mysqli_query($conex, "SELECT pedido_compra.*, proveedor.nombre, proveedor.apellido, proveedor.razon_social, proveedor.cuil,
    empleados.nombre AS e_nombre, empleados.apellido AS e_apellido,
    IFNULL(CONCAT(anulo.apellido, ' ', anulo.nombre), pedido_compra.usuario_anulacion) AS anulo_empleado
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    LEFT JOIN empleados ON empleados.id_empleado = pedido_compra.empleado_id
    LEFT JOIN empleados AS anulo ON anulo.username = pedido_compra.usuario_anulacion
    WHERE id_pedido_compra = '$id_pedido_compra'") or die ("Ocurrió un error. Volvé e intentá de nuevo.");
$row_registro = mysqli_fetch_assoc($registro);

// TODA LA COMPRA: las materias primas que se cargaron juntas (mismo proveedor, fecha y empleado)
$proveedor_id = $row_registro['proveedor_id'];
$fecha = $row_registro['fecha'];
$empleado_id = $row_registro['empleado_id'];
$filtro_empleado = ($empleado_id == '') ? "pedido_compra.empleado_id IS NULL" : "pedido_compra.empleado_id = '$empleado_id'"; // compras viejas sin empleado
$items = mysqli_query($conex, "SELECT pedido_compra.*, materia_prima.nombre_mp
    FROM pedido_compra
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
    WHERE pedido_compra.proveedor_id = '$proveedor_id' AND pedido_compra.fecha = '$fecha' AND $filtro_empleado
    ORDER BY pedido_compra.id_pedido_compra") or die ("Ocurrió un error. Volvé e intentá de nuevo.");

$filas = '';
$total_compra = 0;
$numeros = [];
$hay_anuladas = false;
$cant_anuladas = 0;
while ($row = mysqli_fetch_assoc($items)) {
    $numeros[] = $row['id_pedido_compra'];
    $estado_fila = '';
    if ($row['estado_compra'] == 'Anulado') {
        $hay_anuladas = true;
        $cant_anuladas++;
        $estado_fila = ' (ANULADA)';
    } else {
        $total_compra += $row['total'];
    }
    $filas .= '
        <tr>
            <td style="text-align:left;">' . strtoupper($row['nombre_mp']) . $estado_fila . '</td>
            <td>' . $row['marca_pc'] . '</td>
            <td>' . $row['cantidad'] . '</td>
            <td>$ ' . number_format($row['precio'], 2, ',', '.') . '</td>
            <td style="text-align:right;">$ ' . number_format($row['total'], 2, ',', '.') . '</td>
        </tr>';
}
mysqli_close($conex);

$anulada = '';
if ($cant_anuladas == count($numeros) && count($numeros) == 1) {
    $anulada = '<div class="negrita" style="text-align:center; font-size:22px;">ANULADA</div>
        <div style="text-align:center;">' . date('d/m/Y H:i', strtotime($row_registro['fecha_anulacion'])) . ' - ' . $row_registro['anulo_empleado'] . ' - Motivo: ' . $row_registro['motivo_anulacion'] . '</div>';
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
    <div class="negrita" style="text-align:right;">PEDIDO DE COMPRA Nº ' . $numeros[0] . '</div>
    ' . $anulada . '
    <div class="linea"></div>
    <table border=0 width="100%">
        <tr><td class="negrita">Fecha: ' . date('d/m/Y H:i', strtotime($row_registro['fecha'])) . '</td></tr>
        <tr><td class="negrita">Proveedor: ' . $row_registro['apellido'] . ' ' . $row_registro['nombre'] . ($row_registro['razon_social'] != '' ? ' - ' . $row_registro['razon_social'] : '') . ' - CUIL: ' . $row_registro['cuil'] . '</td></tr>
        <tr><td class="negrita">Registró: ' . $row_registro['e_apellido'] . ' ' . $row_registro['e_nombre'] . '</td></tr>
        <tr><td class="negrita">Estado: ' . ($cant_anuladas == count($numeros) ? 'Anulado' : ($hay_anuladas ? 'Confirmado (' . $cant_anuladas . ' anulada' . ($cant_anuladas > 1 ? 's' : '') . ')' : 'Confirmado')) . '</td></tr>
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
        ' . $filas . '
    </table>
    <div class="linea"></div>
    <div class="negrita" style="text-align:right;">Total: $' . number_format($total_compra, 2, ',', '.') . '</div>
</body>
</html>';

$mpdf = new \Mpdf\Mpdf(['format' => 'A4', 'margin_left' => '30', 'margin_right' => '20', 'margin_top' => '15', 'margin_bottom' => '20']);
$mpdf->writeHTML($html);
$mpdf->Output('Pedido_compra' . $numeros[0] . '.pdf', 'I');
?>
