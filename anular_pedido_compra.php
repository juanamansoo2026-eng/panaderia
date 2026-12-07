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

    // RENGLÓN QUE IDENTIFICA EL PEDIDO
    $compra = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_pedido_compra, proveedor_id, fecha, empleado_id
        FROM pedido_compra WHERE id_pedido_compra = '$id_pedido_compra'"));

    $error = '';
    $items = [];
    $numero = $id_pedido_compra;
    if ($compra) {
        // TODO EL PEDIDO: las materias primas que se cargaron juntas (mismo proveedor, fecha y empleado)
        $proveedor_id = $compra['proveedor_id'];
        $fecha = $compra['fecha'];
        $empleado_id = $compra['empleado_id'];
        $filtro_empleado = ($empleado_id == '') ? "pedido_compra.empleado_id IS NULL" : "pedido_compra.empleado_id = '$empleado_id'"; // compras viejas sin empleado
        $renglones = mysqli_query($conex, "SELECT id_pedido_compra, materia_prima_id, cantidad, total, estado_compra,
            materia_prima.marca_id, materia_prima.nombre_mp
            FROM pedido_compra
            INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
            WHERE pedido_compra.proveedor_id = '$proveedor_id' AND pedido_compra.fecha = '$fecha' AND $filtro_empleado
            ORDER BY pedido_compra.id_pedido_compra");
        $numero = '';
        while ($row = mysqli_fetch_assoc($renglones)) {
            if ($numero == '') {
                $numero = $row['id_pedido_compra'];
            }
            // los renglones ya anulados no se tocan
            if ($row['estado_compra'] != 'Anulado') {
                $items[] = $row;
            }
        }
    }

    if (!$compra || count($items) == 0) {
        $error = 'La compra no existe o ya está anulada.';
    } elseif ($motivo == '') {
        $error = 'Escribí el motivo.';
    } else {
        // STOCK DE CADA MATERIA PRIMA
        foreach ($items as $i => $item) {
            $materia_prima_id = $item['materia_prima_id'];
            $marca_id = $item['marca_id'];
            $inventario = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_inventario, stock_total FROM inventario
                WHERE materia_prima_id = '$materia_prima_id' AND marca_id = '$marca_id' AND baja = 1 ORDER BY id_inventario DESC LIMIT 1"));
            if (!$inventario || $inventario['stock_total'] < $item['cantidad']) {
                $error = 'No hay stock suficiente de ' . $item['nombre_mp'] . ' para devolver esta compra.';
                break;
            }
            $items[$i]['id_inventario'] = $inventario['id_inventario'];
        }
    }

    if ($error == '') {
        // TRANSACCIÓN: se anula todo el pedido o nada
        mysqli_query($conex, "START TRANSACTION");
        $ok = true;

        foreach ($items as $item) {
            if (!$ok) {
                break;
            }
            $id_renglon = $item['id_pedido_compra'];
            $cantidad = $item['cantidad'];

            // CAMBIAR ESTADO (no se borra la compra)
            $ok = mysqli_query($conex, "UPDATE pedido_compra SET estado_compra = 'Anulado', fecha_anulacion = NOW(),
                motivo_anulacion = '$motivo', usuario_anulacion = '$usuario'
                WHERE id_pedido_compra = '$id_renglon' AND estado_compra <> 'Anulado'");

            // DESCONTAR DEL STOCK
            if ($ok) {
                $id_inventario = $item['id_inventario'];
                $ok = mysqli_query($conex, "UPDATE inventario SET cantidad_salida_mp = cantidad_salida_mp + '$cantidad',
                    stock_total = stock_total - '$cantidad', fecha_modi = NOW()
                    WHERE id_inventario = '$id_inventario'");
            }

            // DEVOLVER LA PLATA:
            // - pagada con el presupuesto de compras: al quedar Anulado, el presupuesto se libera solo
            // - pagada con el capital o con una caja vieja: vuelve al capital
            if ($ok) {
                $marca_compra = mysqli_fetch_assoc(mysqli_query($conex, "SELECT tipo FROM registros_financieros
                    WHERE pedido_compra_id = '$id_renglon' AND tipo IN ('COMPRA','EGRESO')"));
                $vuelve_al_capital = !$marca_compra || $marca_compra['tipo'] == 'EGRESO';
                if ($vuelve_al_capital) {
                    $total = $item['total'];
                    $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha, pedido_compra_id)
                    VALUE ('INGRESO','$total','Anulación compra #$id_renglon', NOW(), '$id_renglon')");
                }
            }
        }

        if ($ok) {
            mysqli_query($conex, "COMMIT");
            // AVISO: al anular la compra baja el stock
            require_once __DIR__ . '/notificaciones.php';
            revisarStockBajo($conex);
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
            <h2><?php echo ($error == '') ? 'Compra N° ' . $numero . ' anulada' : 'No se pudo anular'; ?></h2>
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
