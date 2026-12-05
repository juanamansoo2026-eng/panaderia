<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id_proveedor = isset($_GET['id_proveedor']) ? $_GET['id_proveedor'] : '';
require_once("conexion.php");

// DATOS DEL PROVEEDOR
$proveedor = mysqli_fetch_assoc(mysqli_query($conex,"SELECT id_proveedor, nombre, apellido, telefono, razon_social, cuil, provincia
FROM proveedor WHERE id_proveedor = '$id_proveedor'"));

// MATERIAS PRIMAS QUE PROVEE (para el filtro)
$materias = mysqli_query($conex,"SELECT id_materia_prima, nombre_mp, marca_mp.nombre_marca, precio FROM materia_prima
INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
WHERE proveedor_id = '$id_proveedor' ORDER BY nombre_mp")
or die ("problema en la consulta".mysqli_error($conex));

// HISTORIAL DE PRECIOS: precio pagado en cada compra confirmada, de la más vieja a la más nueva
$precios = mysqli_query($conex,"SELECT id_pedido_compra, materia_prima_id, materia_prima.nombre_mp, marca_pc, pedido_compra.precio, fecha
FROM pedido_compra
INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
WHERE pedido_compra.proveedor_id = '$id_proveedor' AND estado_compra = 'Confirmado'
ORDER BY materia_prima.nombre_mp, materia_prima_id, fecha, id_pedido_compra")
or die ("problema en la consulta".mysqli_error($conex));

// HISTORIAL DE COMPRAS: todas, de la más nueva a la más vieja
$compras = mysqli_query($conex,"SELECT id_pedido_compra, materia_prima_id, materia_prima.nombre_mp, marca_pc, cantidad, pedido_compra.precio, total, fecha, estado_compra
FROM pedido_compra
INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
WHERE pedido_compra.proveedor_id = '$id_proveedor'
ORDER BY fecha DESC, id_pedido_compra DESC")
or die ("problema en la consulta".mysqli_error($conex));
mysqli_close($conex);

// FILTROS
$materia = isset($_GET['materia']) ? $_GET['materia'] : '';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Historial del Proveedor - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
    <?php if (!$proveedor) { ?>
        <h2 style="text-align:center;">No se encontró el proveedor</h2>
        <div style="text-align:center;"><a class="button" href="proveedores_panel.php">Volver</a></div>
    <?php } else { ?>
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Historial de <?php echo htmlspecialchars($proveedor['apellido'] . ' ' . $proveedor['nombre']); ?></h2>
            <p>
                Tel: <?php echo htmlspecialchars($proveedor['telefono']); ?>
                <?php if ($proveedor['razon_social'] != '') { ?> - <?php echo htmlspecialchars($proveedor['razon_social']); ?><?php } ?>
                <?php if ($proveedor['provincia'] != '') { ?> - <?php echo htmlspecialchars($proveedor['provincia']); ?><?php } ?>
            </p>

            <!-- FILTROS -->
            <form method="GET" action="proveedores_historial.php">
                <input type="hidden" name="id_proveedor" value="<?php echo $proveedor['id_proveedor']; ?>">
                <div class="div-filtros">
                    <div>
                        <label for="materia">Materia prima:</label>
                        <select name="materia" id="materia">
                            <option value="">Todas</option>
                            <?php
                            $lista_materias = []; // se guarda para mostrar los precios actuales abajo
                            while ($row = mysqli_fetch_assoc($materias)) {
                                $lista_materias[] = $row;
                            ?>
                                <option value="<?php echo $row['id_materia_prima']; ?>" <?php if ($materia == $row['id_materia_prima']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($row['nombre_mp'] . ' - ' . $row['nombre_marca']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label for="fecha_desde">Desde:</label>
                        <input type="date" name="fecha_desde" id="fecha_desde" value="<?php echo $fecha_desde; ?>">
                    </div>
                    <div>
                        <label for="fecha_hasta">Hasta:</label>
                        <input type="date" name="fecha_hasta" id="fecha_hasta" value="<?php echo $fecha_hasta; ?>">
                    </div>
                    <div style="padding-top: 30px;">
                        <button type="submit" class="button">FILTRAR</button>
                        <a href="proveedores_historial.php?id_proveedor=<?php echo $proveedor['id_proveedor']; ?>" class="button button-outline">LIMPIAR</a>
                    </div>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <?php if (puedo('compras', 'editar')) { ?><a class="button" href="pedido_compra_alta.php">Nueva Compra</a><?php } ?>
                </div>
                <div class="b1">
                    <a class="button button-outline" href="proveedores_panel.php">Volver</a>
                </div>
            </div>
        </div>

        <!-- PRECIOS ACTUALES -->
        <h2 style="text-align:center;">Precios actuales</h2>
        <table>
            <thead>
                <tr>
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Precio actual</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($lista_materias as $row) {
                if ($materia == '' || $row['id_materia_prima'] == $materia) { ?>
                <tr align="center">
                    <td><strong><?php echo htmlspecialchars($row['nombre_mp']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['nombre_marca']); ?></td>
                    <td><strong style="color:var(--bakery-primary);">$<?php echo number_format($row['precio'], 2, ',', '.'); ?></strong></td>
                </tr>
            <?php }
            }
            if (count($lista_materias) == 0) { ?>
                <tr><td colspan="3" class="sin-resultados">Este proveedor no tiene materias primas cargadas.</td></tr>
            <?php } ?>
            </tbody>
        </table>

        <!-- HISTORIAL DE PRECIOS -->
        <h2 style="text-align:center; margin-top: 30px;">Historial de precios</h2>
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Precio pagado</th>
                    <th>Cambio</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $materia_anterior = '';
            $precio_anterior = 0;
            $encontrados = 0;
            while ($row = mysqli_fetch_assoc($precios)) {
                $fecha = substr($row['fecha'], 0, 10);

                // si cambia la materia prima, arranca de nuevo la comparación
                if ($materia_anterior != $row['materia_prima_id']) {
                    $materia_anterior = $row['materia_prima_id'];
                    $precio_anterior = 0;
                }
                $cambio = ($precio_anterior == 0) ? 0 : $row['precio'] - $precio_anterior;
                $primera = ($precio_anterior == 0);
                $precio_anterior = $row['precio'];

                // COMPROBAR FILTROS
                if (($materia == '' || $row['materia_prima_id'] == $materia)
                    && ($fecha_desde == '' || $fecha >= $fecha_desde)
                    && ($fecha_hasta == '' || $fecha <= $fecha_hasta)) {
                    $encontrados++;
            ?>
                <tr align="center">
                    <td><?php echo date('d-m-Y', strtotime($row['fecha'])); ?></td>
                    <td><strong><?php echo htmlspecialchars($row['nombre_mp']); ?></strong></td>
                    <td><?php echo htmlspecialchars(trim($row['marca_pc'])); ?></td>
                    <td>$<?php echo number_format($row['precio'], 2, ',', '.'); ?></td>
                    <td>
                        <?php if ($primera) { ?>
                            Primera compra
                        <?php } elseif ($cambio > 0) { ?>
                            <span style="color:#C62828;">Subió $<?php echo number_format($cambio, 2, ',', '.'); ?></span>
                        <?php } elseif ($cambio < 0) { ?>
                            <span style="color:#2E7D32;">Bajó $<?php echo number_format(-$cambio, 2, ',', '.'); ?></span>
                        <?php } else { ?>
                            Igual
                        <?php } ?>
                    </td>
                </tr>
            <?php
                }
            }
            if ($encontrados == 0) { ?>
                <tr><td colspan="5" class="sin-resultados">No hay precios registrados.</td></tr>
            <?php } ?>
            </tbody>
        </table>

        <!-- HISTORIAL DE COMPRAS -->
        <h2 style="text-align:center; margin-top: 30px;">Historial de compras</h2>
        <table>
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Fecha</th>
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $encontrados = 0;
            $total_comprado = 0;
            while ($row = mysqli_fetch_assoc($compras)) {
                $fecha = substr($row['fecha'], 0, 10);

                // COMPROBAR FILTROS
                if (($materia == '' || $row['materia_prima_id'] == $materia)
                    && ($fecha_desde == '' || $fecha >= $fecha_desde)
                    && ($fecha_hasta == '' || $fecha <= $fecha_hasta)) {
                    $encontrados++;
                    if ($row['estado_compra'] == 'Confirmado') {
                        $total_comprado = $total_comprado + $row['total'];
                    }
            ?>
                <tr align="center">
                    <td><?php echo $row['id_pedido_compra']; ?></td>
                    <td><?php echo date('d-m-Y H:i', strtotime($row['fecha'])); ?></td>
                    <td><strong><?php echo htmlspecialchars($row['nombre_mp']); ?></strong></td>
                    <td><?php echo htmlspecialchars(trim($row['marca_pc'])); ?></td>
                    <td><?php echo $row['cantidad']; ?></td>
                    <td>$<?php echo number_format($row['precio'], 2, ',', '.'); ?></td>
                    <td><strong>$<?php echo number_format($row['total'], 2, ',', '.'); ?></strong></td>
                    <td><span class="bakery-badge"><?php echo $row['estado_compra']; ?></span></td>
                    <td><a href="pedido_compra_detalle.php?id_pedido_compra=<?php echo $row['id_pedido_compra']; ?>">Ver</a></td>
                </tr>
            <?php
                }
            }
            if ($encontrados == 0) { ?>
                <tr><td colspan="9" class="sin-resultados">No hay compras a este proveedor.</td></tr>
            <?php } else { ?>
                <tr>
                    <td colspan="6" style="text-align:right;"><strong>Total comprado (confirmadas):</strong></td>
                    <td colspan="3"><strong style="color:var(--bakery-primary);">$<?php echo number_format($total_comprado, 2, ',', '.'); ?></strong></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    <?php } ?>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
