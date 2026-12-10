<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    require_once("conexion.php");

    // REPORTE: STOCK VALORIZADO
    // Cruza inventario (stock actual) con compras (último precio pagado y lo comprado en el período).
    // Administrador y Depósito (permiso 'inventario').

    // FILTROS
    $fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
    $fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
    $proveedor = isset($_GET['proveedor']) ? $_GET['proveedor'] : '';
    $pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;

    // MATERIAS PRIMAS con su stock actual y el último precio de compra (si nunca se compró, el precio de la materia prima)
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

    // COMPRAS (para sumar lo comprado en el período)
    $compras = mysqli_query($conex, "SELECT materia_prima_id, cantidad, total, fecha FROM pedido_compra WHERE estado_compra <> 'Anulado'")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");

    // LISTA PARA EL FILTRO DE PROVEEDOR
    $proveedores = mysqli_query($conex, "SELECT id_proveedor, nombre, apellido FROM proveedor ORDER BY nombre")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    mysqli_close($conex);

    // COMPRADO EN EL PERÍODO, por materia prima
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

    // ARMAR LAS FILAS
    $filas = [];
    $tot_stock = 0; $tot_valor = 0; $tot_cant_comprada = 0; $tot_comprado = 0;
    while ($row = mysqli_fetch_assoc($materias)) {
        // COMPROBAR EL FILTRO DE PROVEEDOR
        if ($proveedor == '' || $row['proveedor_id'] == $proveedor) {
            $id = $row['id_materia_prima'];
            $precio = ($row['ultimo_precio'] !== null) ? $row['ultimo_precio'] : $row['Precio'];
            $cant_comprada = isset($comprado[$id]) ? $comprado[$id]['cantidad'] : 0;
            $total_comprado = isset($comprado[$id]) ? $comprado[$id]['total'] : 0;
            // si no tiene stock ni compras en el período, no se muestra
            if (($fecha_desde == '' && $fecha_hasta == '') ? ($row['stock'] > 0 || $cant_comprada > 0) : $cant_comprada > 0) { // con fechas: solo lo que se compró en esas fechas
                $filas[] = [
                    'materia' => $row['nombre_mp'],
                    'marca' => $row['nombre_marca'],
                    'proveedor' => $row['nombre'] . ' ' . $row['apellido'],
                    'stock' => $row['stock'],
                    'precio' => $precio,
                    'valor' => $row['stock'] * $precio,
                    'cant_comprada' => $cant_comprada,
                    'total_comprado' => $total_comprado
                ];
                $tot_stock += $row['stock'];
                $tot_valor += $row['stock'] * $precio;
                $tot_cant_comprada += $cant_comprada;
                $tot_comprado += $total_comprado;
            }
        }
    }

    // PAGINACIÓN
    $por_pagina = 15;
    $total_filas = count($filas);
    $total_paginas = max(1, ceil($total_filas / $por_pagina));
    if ($pagina < 1) { $pagina = 1; }
    if ($pagina > $total_paginas) { $pagina = $total_paginas; }
    $filas_pagina = array_slice($filas, ($pagina - 1) * $por_pagina, $por_pagina);

    $filtros = 'fecha_desde=' . urlencode($fecha_desde) . '&fecha_hasta=' . urlencode($fecha_hasta) . '&proveedor=' . urlencode($proveedor);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <script src="js/reportes.js"></script>
    <title>Stock valorizado - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Stock valorizado</h2>

            <form method="GET" action="reporte_stock.php" onsubmit="return validarFechas()">
                <div class="div-filtros">
                    <div>
                        <label for="fecha_desde">Entró por compras desde:</label>
                        <input type="date" name="fecha_desde" id="fecha_desde" value="<?php echo htmlspecialchars($fecha_desde); ?>">
                    </div>
                    <div>
                        <label for="fecha_hasta">Entró por compras hasta:</label>
                        <input type="date" name="fecha_hasta" id="fecha_hasta" value="<?php echo htmlspecialchars($fecha_hasta); ?>">
                    </div>
                    <div>
                        <label for="proveedor">Proveedor:</label>
                        <select name="proveedor" id="proveedor">
                            <option value="">Todos</option>
                            <?php while ($row_proveedor = mysqli_fetch_assoc($proveedores)) { ?>
                                <option value="<?php echo $row_proveedor['id_proveedor']; ?>" <?php if($proveedor == $row_proveedor['id_proveedor']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($row_proveedor['nombre'] . ' ' . $row_proveedor['apellido']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div style="padding-top: 30px;">
                        <button type="submit" class="button">Buscar</button>
                        <button type="submit" class="button" formaction="reporte_stock_pdf.php" formtarget="_blank">PDF</button>
                        <a href="reporte_stock.php" class="button button-outline">Limpiar</a>
                    </div>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <a class="button button-outline" href="reportes.php">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Materia prima</th>
                    <th>Marca</th>
                    <th>Proveedor</th>
                    <th>Stock actual</th>
                    <th>Último precio</th>
                    <th>Valor del stock</th>
                    <th>Entró por compras (cant.)</th>
                    <th>Entró por compras ($)</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($filas_pagina as $f) { ?>
                <tr align="center">
                    <td><strong><?php echo htmlspecialchars($f['materia']); ?></strong></td>
                    <td><?php echo htmlspecialchars($f['marca']); ?></td>
                    <td><?php echo htmlspecialchars($f['proveedor']); ?></td>
                    <td><?php echo $f['stock']; ?></td>
                    <td>$<?php echo number_format($f['precio'], 2, ',', '.'); ?></td>
                    <td><strong style="color: var(--bakery-primary);">$<?php echo number_format($f['valor'], 2, ',', '.'); ?></strong></td>
                    <td><?php echo $f['cant_comprada']; ?></td>
                    <td>$<?php echo number_format($f['total_comprado'], 2, ',', '.'); ?></td>
                </tr>
            <?php }
            if ($total_filas == 0) { ?>
                <tr><td colspan="8" class="sin-resultados">No hay materias primas con stock o compras.</td></tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr align="center" style="font-weight: bold;">
                    <td colspan="3">TOTAL</td>
                    <td><?php echo $tot_stock; ?></td>
                    <td></td>
                    <td>$<?php echo number_format($tot_valor, 2, ',', '.'); ?></td>
                    <td><?php echo $tot_cant_comprada; ?></td>
                    <td>$<?php echo number_format($tot_comprado, 2, ',', '.'); ?></td>
                </tr>
            </tfoot>
        </table>

        <?php if ($total_paginas > 1) { ?>
        <div class="paginacion">
            <?php if ($pagina > 1) { ?><a href="reporte_stock.php?<?php echo $filtros; ?>&pagina=<?php echo $pagina - 1; ?>">&laquo; Anterior</a><?php } ?>
            <span>Página <?php echo $pagina; ?> de <?php echo $total_paginas; ?></span>
            <?php if ($pagina < $total_paginas) { ?><a href="reporte_stock.php?<?php echo $filtros; ?>&pagina=<?php echo $pagina + 1; ?>">Siguiente &raquo;</a><?php } ?>
        </div>
        <?php } ?>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
