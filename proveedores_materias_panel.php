<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

// PROVEEDORES CON SUS MATERIAS PRIMAS (cada proveedor tiene su propio precio)
$registros = mysqli_query($conex,"SELECT id_proveedor, proveedor.nombre, proveedor.apellido, proveedor.telefono, proveedor.baja,
id_materia_prima, nombre_mp, marca_mp.nombre_marca, materia_prima.precio
FROM proveedor
LEFT JOIN materia_prima ON materia_prima.proveedor_id = proveedor.id_proveedor
LEFT JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
ORDER BY proveedor.baja DESC, proveedor.apellido, nombre_mp")
or die ("problema en la consulta".mysqli_error($conex));

// COMPARAR PRECIOS: la misma materia prima y marca en todos los proveedores
$comparar = mysqli_query($conex,"SELECT nombre_mp, marca_mp.nombre_marca, materia_prima.precio, proveedor.nombre, proveedor.apellido
FROM materia_prima
INNER JOIN proveedor ON proveedor.id_proveedor = materia_prima.proveedor_id
INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
ORDER BY nombre_mp, marca_mp.nombre_marca, materia_prima.precio")
or die ("problema en la consulta".mysqli_error($conex));

// ÚLTIMA COMPRA DE CADA MATERIA PRIMA (las compras vienen de la más vieja a la más nueva, la última pisa a las anteriores)
$compras = mysqli_query($conex,"SELECT materia_prima_id, precio, fecha FROM pedido_compra
WHERE estado_compra = 'Confirmado' ORDER BY fecha, id_pedido_compra")
or die ("problema en la consulta".mysqli_error($conex));
$ultima_compra = [];
while ($row = mysqli_fetch_assoc($compras)) {
    $ultima_compra[$row['materia_prima_id']] = $row;
}

mysqli_close($conex);

// BUSCADOR Y FILTRO
$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : ''; // busca por proveedor o materia prima
$estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos'; // estado del proveedor
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Proveedores y Materias Primas - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Proveedores y Materias Primas - Panadería M</h2>

            <!-- Buscar Y Buscar -->
            <div>
                <form method="GET" action="proveedores_materias_panel.php">
                    <div class="div-filtros">
                        <div>
                            <label for="buscar">Buscar proveedor o materia prima:</label>
                            <input type="text" name="buscar" id="buscar" placeholder="Ej: Perez, Harina..."
                                value="<?php echo htmlspecialchars($buscar); ?>">
                        </div>
                        <div>
                            <label for="estado">Proveedor:</label>
                            <select name="estado" id="estado">
                                <option value="todos" <?php if($estado == 'todos') echo 'selected'; ?>>Todos</option>
                                <option value="1" <?php if($estado == '1') echo 'selected'; ?>>Activos</option>
                                <option value="0" <?php if($estado == '0') echo 'selected'; ?>>Inactivos</option>
                            </select>
                        </div>
                        <div style="padding-top: 30px;">
                            <button type="submit" class="button">Buscar</button>
                            <a href="proveedores_materias_panel.php" class="button button-outline">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="div-mayor">
                <div class="b1">
                </div>
                <div class="b1">
                    <a class="button button-outline" href="proveedores_panel.php">Volver</a>
                </div>
            </div>
        </div>

        <!-- LISTADO POR PROVEEDOR -->
        <table>
            <thead>
                <tr>
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Precio actual</th>
                    <th>Última compra</th>
                    <th>Fecha última compra</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $proveedor_anterior = '';
            $encontrados = 0;
            while ($row_registros = mysqli_fetch_assoc($registros)) {
                $nombre_proveedor = $row_registros['apellido'] . ' ' . $row_registros['nombre'];

                // COMPROBAR BUSCADOR Y FILTRO
                if (
                    ($buscar == '' || stripos($nombre_proveedor, $buscar) !== false || stripos($row_registros['nombre_mp'], $buscar) !== false) &&
                    ($estado == 'todos' || $row_registros['baja'] == $estado)
                ) {
                    $encontrados++;

                    // FILA DEL PROVEEDOR (solo cuando cambia de proveedor)
                    if ($proveedor_anterior != $row_registros['id_proveedor']) {
                        $proveedor_anterior = $row_registros['id_proveedor'];
                    ?>
                    <tr style="background: var(--bakery-cream, #f6efe6);">
                        <td colspan="4" style="text-align:left;">
                            <strong><?php echo htmlspecialchars($nombre_proveedor); ?></strong>
                            - Tel: <?php echo htmlspecialchars($row_registros['telefono']); ?>
                            <?php if ($row_registros['baja'] == 0) { ?> <span class="bakery-badge">No activo</span><?php } ?>
                        </td>
                        <td>
                            <a class="table-action" href="proveedores_historial.php?id_proveedor=<?php echo $row_registros['id_proveedor']; ?>" title="Historial de compras y precios" aria-label="Historial">
                            <svg width="22px" height="22px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v5l3 3"></path>
                            </svg>
                            </a>
                        </td>
                    </tr>
                    <?php
                    }

                    if ($row_registros['id_materia_prima'] == '') { ?>
                    <tr><td colspan="5" class="sin-resultados">Sin materias primas cargadas.</td></tr>
                    <?php } else {
                        $id_mp = $row_registros['id_materia_prima'];
                    ?>
                    <tr align="center">
                        <td><strong><?php echo htmlspecialchars($row_registros['nombre_mp']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row_registros['nombre_marca']); ?></td>
                        <td><strong style="color:var(--bakery-primary);">$<?php echo number_format($row_registros['precio'], 2, ',', '.'); ?></strong></td>
                        <?php if (isset($ultima_compra[$id_mp])) { ?>
                            <td>$<?php echo number_format($ultima_compra[$id_mp]['precio'], 2, ',', '.'); ?></td>
                            <td><?php echo date('d-m-Y', strtotime($ultima_compra[$id_mp]['fecha'])); ?></td>
                        <?php } else { ?>
                            <td colspan="2">Sin compras</td>
                        <?php } ?>
                    </tr>
                    <?php
                    }
                }
            }
            if ($encontrados == 0) { ?>
                <tr><td colspan="5" class="sin-resultados">No se encontraron proveedores.</td></tr>
            <?php } ?>
            </tbody>
        </table>

        <!-- COMPARAR PRECIOS ENTRE PROVEEDORES -->
        <h2 style="text-align:center; margin-top: 30px;">Comparar precios entre proveedores</h2>
        <table>
            <thead>
                <tr>
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Proveedor</th>
                    <th>Precio</th>
                    <th>Diferencia con el más barato</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $grupo_anterior = '';
            $precio_mas_barato = 0;
            while ($row = mysqli_fetch_assoc($comparar)) {
                if ($buscar == '' || stripos($row['nombre_mp'], $buscar) !== false || stripos($row['apellido'] . ' ' . $row['nombre'], $buscar) !== false) {
                    $grupo = trim($row['nombre_mp']) . ' - ' . $row['nombre_marca'];

                    // vienen ordenados por precio, el primero de cada grupo es el más barato
                    if ($grupo != $grupo_anterior) {
                        $grupo_anterior = $grupo;
                        $precio_mas_barato = $row['precio'];
                    }
                    $diferencia = $row['precio'] - $precio_mas_barato;
            ?>
                <tr align="center">
                    <td><strong><?php echo htmlspecialchars($row['nombre_mp']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['nombre_marca']); ?></td>
                    <td><?php echo htmlspecialchars($row['apellido'] . ' ' . $row['nombre']); ?></td>
                    <td>$<?php echo number_format($row['precio'], 2, ',', '.'); ?></td>
                    <td>
                        <?php if ($diferencia == 0) { ?>
                            <strong style="color:#2E7D32;">Más barato</strong>
                        <?php } else { ?>
                            <span style="color:#C62828;">+$<?php echo number_format($diferencia, 2, ',', '.'); ?></span>
                        <?php } ?>
                    </td>
                </tr>
            <?php
                }
            }
            ?>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
