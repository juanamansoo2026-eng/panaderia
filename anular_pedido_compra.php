<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['anular'])) {
    $id_pedido_compra = $_REQUEST['id_pedido_compra'];

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $motivo = mysqli_real_escape_string($conex, trim($_REQUEST['motivo']));

    // COMPRA, SU CAJA Y LA MARCA DE LA MATERIA PRIMA
    $compra = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_pedido_compra, materia_prima_id, cantidad, total, estado_compra,
        materia_prima.marca_id, turno_caja.estado AS estado_caja
        FROM pedido_compra
        INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
        LEFT JOIN turno_caja ON turno_caja.id_turno = pedido_compra.turno_id
        WHERE id_pedido_compra = '$id_pedido_compra'"));

    $error = '';
    if (!$compra || $compra['estado_compra'] == 'Anulado') {
        $error = 'La compra no existe o ya está anulada.';
    } elseif ($motivo == '') {
        $error = 'Escribí el motivo.';
    } else {
        // STOCK DE ESA MATERIA PRIMA
        $materia_prima_id = $compra['materia_prima_id'];
        $marca_id = $compra['marca_id'];
        $cantidad = $compra['cantidad'];
        $inventario = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_inventario, stock_total FROM inventario
            WHERE materia_prima_id = '$materia_prima_id' AND marca_id = '$marca_id' AND baja = 1 ORDER BY id_inventario DESC LIMIT 1"));

        if (!$inventario || $inventario['stock_total'] < $cantidad) {
            $error = 'No hay stock suficiente para devolver esta compra.';
        }
    }

    if ($error == '') {
        // TRANSACCIÓN: se anula todo o nada
        mysqli_query($conex, "START TRANSACTION");

        // CAMBIAR ESTADO (no se borra la compra)
        $ok = mysqli_query($conex, "UPDATE pedido_compra SET estado_compra = 'Anulado', fecha_anulacion = NOW(),
            motivo_anulacion = '$motivo', usuario_anulacion = '$usuario'
            WHERE id_pedido_compra = '$id_pedido_compra' AND estado_compra <> 'Anulado'");

        // DESCONTAR DEL STOCK
        if ($ok) {
            $id_inventario = $inventario['id_inventario'];
            $ok = mysqli_query($conex, "UPDATE inventario SET cantidad_salida_mp = cantidad_salida_mp + '$cantidad',
                stock_total = stock_total - '$cantidad', fecha_modi = NOW()
                WHERE id_inventario = '$id_inventario'");
        }

        // DEVOLVER LA PLATA:
        // - pagada con el presupuesto de compras: al quedar Anulado, el presupuesto se libera solo
        // - pagada con el capital, o con una caja que ya se cerró: vuelve al capital
        // - pagada con una caja que sigue abierta: deja de restar en esa caja
        $marca_compra = mysqli_fetch_assoc(mysqli_query($conex, "SELECT tipo FROM registros_financieros
            WHERE desripcion = 'Compra #$id_pedido_compra'"));
        $vuelve_al_capital = ($marca_compra && $marca_compra['tipo'] == 'EGRESO') || (!$marca_compra && $compra['estado_caja'] == 'CERRADO');
        if ($ok && $vuelve_al_capital) {
            $total = $compra['total'];
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
            VALUE ('INGRESO','$total','Anulación compra #$id_pedido_compra', NOW())");
        }

        if ($ok) {
            mysqli_query($conex, "COMMIT");
        } else {
            mysqli_query($conex, "ROLLBACK");
            $error = 'No se pudo anular la compra.';
        }
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Anular Compra - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <h2><?php echo ($error == '') ? 'Compra N° ' . $id_pedido_compra . ' anulada' : 'No se pudo anular'; ?></h2>
            <?php if ($error != '') { ?><p style="text-align: center"><?php echo $error; ?></p><?php } ?>
            <div class="resultado-acciones">
                <a class="button" href="pedido_compra_panel.php">Continuar</a>
            </div>
        </main>
        <?php include("footer.php"); ?>
    </body>
    </html>
    <?php
}
?>
