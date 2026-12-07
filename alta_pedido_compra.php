<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $proveedor_id = $_REQUEST['id_proveedor'];
    $materias_ids = isset($_REQUEST['id_materia_prima']) ? $_REQUEST['id_materia_prima'] : []; // una materia prima por fila
    $cantidades = isset($_REQUEST['cantidad']) ? $_REQUEST['cantidad'] : [];

    require_once("conexion.php");
    mysqli_query($conex,"SET NAMES 'UTF8'");

    // USUARIO LOGUEADO
    $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
    $empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_empleado FROM empleados WHERE username = '$usuario'"));

    // PLATA PARA COMPRAR: sale del capital total, sin pasarse del capital ni del tope de compras del mes
    $capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) - IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total
        FROM registros_financieros"));
    $comprado_mes = mysqli_fetch_assoc(mysqli_query($conex, "SELECT IFNULL(SUM(total), 0) AS total FROM pedido_compra
        WHERE estado_compra <> 'Anulado' AND DATE_FORMAT(fecha, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')"));
    $tope = 0; // 0 = sin tope
    if (mysqli_num_rows(mysqli_query($conex, "SHOW TABLES LIKE 'configuracion'")) > 0) {
        $fila_tope = mysqli_fetch_assoc(mysqli_query($conex, "SELECT valor FROM configuracion WHERE clave = 'compras_tope_mes'"));
        if ($fila_tope) { $tope = (float) $fila_tope['valor']; }
    }
    $queda_tope = $tope - $comprado_mes['total'];
    $disponible = $capital['total'];
    if ($tope > 0 && $queda_tope < $disponible) { $disponible = $queda_tope; }
    if ($disponible < 0) { $disponible = 0; }

    // PROVEEDOR
    $proveedor = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM proveedor WHERE id_proveedor = '$proveedor_id'"));

    $error = '';
    $items = []; // materias primas a comprar
    $total_general = 0;

    if (!$empleado) {
        $error = 'No se encontró el empleado.';
    } elseif (!$proveedor) {
        $error = 'Elegí un proveedor.';
    } elseif (count($materias_ids) == 0) {
        $error = 'Agregá al menos una materia prima.';
    } elseif (count($materias_ids) != count(array_unique($materias_ids))) {
        $error = 'No repitas la misma materia prima.';
    } else {
        // CADA FILA: precio y marca salen de la base
        for ($i = 0; $i < count($materias_ids); $i++) {
            $materia_prima_id = $materias_ids[$i];
            $cantidad = isset($cantidades[$i]) ? $cantidades[$i] : '';
            $materia = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_materia_prima, nombre_mp, precio, marca_id, nombre_marca
                FROM materia_prima
                INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
                WHERE id_materia_prima = '$materia_prima_id' AND proveedor_id = '$proveedor_id'")); // la materia prima tiene que ser de ese proveedor
            if (!$materia) {
                $error = 'Elegí materias primas de ese proveedor.';
                break;
            }
            if ($cantidad == '' || $cantidad < 1) {
                $error = 'La cantidad tiene que ser 1 o más.';
                break;
            }
            $materia['cantidad'] = $cantidad;
            $materia['total'] = $cantidad * $materia['precio'];
            $total_general += $materia['total'];
            $items[] = $materia;
        }
    }

    if ($error == '') {
        $empleado_id = $empleado['id_empleado'];

        // NO PUEDE PASARSE DEL CAPITAL NI DEL TOPE DEL MES
        if ($total_general > $capital['total']) {
            $error = 'No alcanza el capital ($' . number_format($capital['total'], 2, ',', '.') . ').';
        } elseif ($tope > 0 && $total_general > $queda_tope) {
            $error = 'Te pasás del tope de compras del mes. Te quedan $' . number_format(max($queda_tope, 0), 2, ',', '.') . '.';
        }
    }

    if ($error == '') {
        // TRANSACCIÓN: todas las compras y el stock juntos, o nada
        mysqli_query($conex, "START TRANSACTION");
        $ok = true;

        // MISMA FECHA Y HORA PARA TODAS LAS FILAS: así el comprobante junta toda la compra
        $ahora = mysqli_fetch_assoc(mysqli_query($conex, "SELECT NOW() AS fecha"));
        $fecha = $ahora['fecha'];

        for ($i = 0; $i < count($items) && $ok; $i++) {
            $materia_prima_id = $items[$i]['id_materia_prima'];
            $marca_pc = $items[$i]['nombre_marca'];
            $marca_id = $items[$i]['marca_id'];
            $cantidad = $items[$i]['cantidad'];
            $precio = $items[$i]['precio'];
            $total = $items[$i]['total'];

            // COMPRA (número, fecha, usuario y estado automáticos)
            $ok = mysqli_query($conex, "INSERT INTO pedido_compra (proveedor_id, materia_prima_id, marca_pc, cantidad, precio, total, fecha, empleado_id, estado_compra)
            VALUE ('$proveedor_id','$materia_prima_id','$marca_pc','$cantidad','$precio','$total', '$fecha','$empleado_id','Confirmado')");
            $id_pedido = mysqli_insert_id($conex);
            $items[$i]['id_pedido'] = $id_pedido;


            // SUMAR AL STOCK DEL INVENTARIO
            if ($ok) {
                $inventario = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_inventario FROM inventario
                    WHERE materia_prima_id = '$materia_prima_id' AND marca_id = '$marca_id' AND baja = 1 ORDER BY id_inventario DESC LIMIT 1"));
                if ($inventario) {
                    $id_inventario = $inventario['id_inventario'];
                    $ok = mysqli_query($conex, "UPDATE inventario SET cantidad_ingreso_mp = cantidad_ingreso_mp + '$cantidad',
                        stock_total = stock_total + '$cantidad', fecha_modi = NOW()
                        WHERE id_inventario = '$id_inventario'");
                } else {
                    $ok = mysqli_query($conex, "INSERT INTO inventario (materia_prima_id, marca_id, cantidad_ingreso_mp, cantidad_salida_mp, stock_total, fecha_modi, baja)
                    VALUE ('$materia_prima_id','$marca_id','$cantidad', 0,'$cantidad', NOW(), 1)");
                }
            }
        }

        // SALE DEL CAPITAL: un solo renglón por pedido, con el N° del primer renglón
        if ($ok) {
            $numero = $items[0]['id_pedido'];
            $quien_vende = mysqli_real_escape_string($conex, $proveedor['nombre'] . ' ' . $proveedor['apellido']);
            $ok = mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha, pedido_compra_id)
            VALUE ('EGRESO','$total_general','Compra #$numero - $quien_vende', NOW(), '$numero')");
        }

        if ($ok) {
            mysqli_query($conex, "COMMIT");
        } else {
            $error = 'No se pudo guardar la compra.';
            mysqli_query($conex, "ROLLBACK");
        }
    }
    mysqli_close($conex);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Compra - Panadería M</title>
        <link rel="stylesheet" href="css/panaderia-moderna.css">
    </head>
    <body>
        <?php include("menu.php"); ?>
        <main class="container form-container resultado-container">
            <?php if ($error == '') { ?>
                <h2>Compra registrada</h2>
                <p style="text-align: center">
                    Proveedor: <?php echo $proveedor['apellido'] . ' ' . $proveedor['nombre']; ?> - Pagado con el capital
                </p>
                <table>
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Materia Prima</th>
                            <th>Cantidad</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $item) { ?>
                        <tr align="center">
                            <td><?php echo $item['id_pedido']; ?></td>
                            <td><?php echo $item['nombre_mp'] . ' - ' . $item['nombre_marca']; ?></td>
                            <td><?php echo $item['cantidad']; ?></td>
                            <td>$<?php echo number_format($item['total'], 2, ',', '.'); ?></td>
                        </tr>
                    <?php } ?>
                        <tr>
                            <th colspan="3" style="text-align: right;">Total:</th>
                            <td><strong>$<?php echo number_format($total_general, 2, ',', '.'); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            <?php } else { ?>
                <h2>No se pudo registrar la compra</h2>
                <p style="text-align: center"><?php echo $error; ?></p>
            <?php } ?>
            <div class="resultado-acciones">
                <?php if ($error == '') { ?>
                <a class="button button-outline" href="pedido_compra_pdf.php?id_pedido_compra=<?php echo $items[0]['id_pedido']; ?>" target="_blank">Comprobante PDF</a>
                <?php } ?>
                <a class="button" href="pedido_compra_panel.php">Continuar</a>
            </div>
        </main>
        <?php include("footer.php"); ?>
    </body>
    </html>
    <?php
}
?>
