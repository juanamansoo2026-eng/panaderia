<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

// FILTROS
$proveedor = isset($_GET['proveedor']) ? $_GET['proveedor'] : '';
$materia = isset($_GET['materia']) ? $_GET['materia'] : '';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';

// UNA FILA POR PEDIDO: las materias primas que se cargaron juntas (mismo proveedor, fecha y empleado)
$registros= mysqli_query($conex,"SELECT MIN(id_pedido_compra) AS numero, pedido_compra.proveedor_id, proveedor.nombre, proveedor.apellido, fecha,
    GROUP_CONCAT(materia_prima.nombre_mp ORDER BY id_pedido_compra SEPARATOR ', ') AS materias,
    GROUP_CONCAT(materia_prima_id) AS materias_id,
    COUNT(*) AS items, SUM(estado_compra = 'Anulado') AS anuladas,
    SUM(IF(estado_compra = 'Anulado', 0, total)) AS total
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
    GROUP BY pedido_compra.proveedor_id, proveedor.nombre, proveedor.apellido, fecha, empleado_id
    ORDER BY numero DESC")
or die ("Ocurrió un error. Volvé e intentá de nuevo.");

// LISTAS PARA LOS FILTROS
$proveedores = mysqli_query($conex, "SELECT id_proveedor, nombre, apellido FROM proveedor ORDER BY nombre")
or die ("Ocurrió un error. Volvé e intentá de nuevo.");
$materias = mysqli_query($conex, "SELECT id_materia_prima, nombre_mp FROM materia_prima ORDER BY nombre_mp")
or die ("Ocurrió un error. Volvé e intentá de nuevo.");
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
mysqli_close($conex);

// PERMISOS DEL USUARIO
$puede_comprar = puedeAbrirPagina($_SESSION['id_rol'], 'pedido_compra_alta.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Pedidos de Compra - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Pedidos de Compra - Panadería M</h2>
            <p>Disponible para comprar: <strong>$<?php echo number_format($disponible, 2, ',', '.'); ?></strong><?php if ($tope > 0) { echo ' | Comprado este mes: $' . number_format($comprado_mes['total'], 2, ',', '.') . ' de $' . number_format($tope, 2, ',', '.'); } ?></p>

            <!-- FILTROS -->
            <form method="GET" action="pedido_compra_panel.php">
                <div class="div-filtros">
                    <div>
                        <label>Proveedor:</label>
                        <select name="proveedor">
                            <option value="">Todos</option>
                            <?php while ($row_proveedor = mysqli_fetch_assoc($proveedores)) { ?>
                                <option value="<?php echo $row_proveedor['id_proveedor']; ?>" <?php if ($proveedor == $row_proveedor['id_proveedor']) echo 'selected'; ?>>
                                    <?php echo $row_proveedor['nombre'] . ' ' . $row_proveedor['apellido']; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label>Materia prima:</label>
                        <select name="materia">
                            <option value="">Todas</option>
                            <?php while ($row_materia = mysqli_fetch_assoc($materias)) { ?>
                                <option value="<?php echo $row_materia['id_materia_prima']; ?>" <?php if ($materia == $row_materia['id_materia_prima']) echo 'selected'; ?>>
                                    <?php echo $row_materia['nombre_mp']; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label>Desde:</label>
                        <input type="date" name="fecha_desde" value="<?php echo $fecha_desde; ?>">
                    </div>
                    <div>
                        <label>Hasta:</label>
                        <input type="date" name="fecha_hasta" value="<?php echo $fecha_hasta; ?>">
                    </div>
                    <div>
                        <label>Estado:</label>
                        <select name="estado">
                            <option value="todos" <?php if ($estado == 'todos') echo 'selected'; ?>>Todos</option>
                            <option value="Confirmado" <?php if ($estado == 'Confirmado') echo 'selected'; ?>>Confirmadas</option>
                            <option value="Anulado" <?php if ($estado == 'Anulado') echo 'selected'; ?>>Anuladas</option>
                        </select>
                    </div>
                    <div style="padding-top: 30px;">
                        <button type="submit" class="button">Buscar</button>
                        <button type="submit" class="button" formaction="pedido_compra_historial_pdf.php" formtarget="_blank">Historial PDF</button>
                        <a href="pedido_compra_panel.php" class="button button-outline">Limpiar</a>
                    </div>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <?php if ($puede_comprar) { ?>
                        <a class="button" href="pedido_compra_alta.php">Nuevo Pedido</a>
                    <?php } ?>
                </div>

                <div class="b1">
                    <a class="button button-outline" href="proveedores_panel.php">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>N° Pedido</th>
                    <th>Proveedor</th>
                    <th>Materias Primas</th>
                    <th>Total</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $encontrados = 0;
            while($row_registros= mysqli_fetch_assoc($registros)) {
                $fecha = substr($row_registros['fecha'], 0, 10);
                // ESTADO DEL PEDIDO: anulado solo si se anularon todas sus materias primas
                $estado_pedido = ($row_registros['anuladas'] == $row_registros['items']) ? 'Anulado' : 'Confirmado';

                // COMPROBAR BUSCADOR Y FILTRO
                if (($proveedor == '' || $row_registros['proveedor_id'] == $proveedor)
                    && ($materia == '' || in_array($materia, explode(',', $row_registros['materias_id'])))
                    && ($fecha_desde == '' || $fecha >= $fecha_desde)
                    && ($fecha_hasta == '' || $fecha <= $fecha_hasta)
                    && ($estado == 'todos' || $estado_pedido == $estado)) {
                    $encontrados++;
            ?>
                <tr>
                    <td><?php echo $row_registros['numero'];?></td>
                    <td><strong><?php echo htmlspecialchars($row_registros['nombre'] . ' ' . $row_registros['apellido']);?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['materias']);?></td>
                    <td><strong style="color:var(--bakery-primary);">$<?php echo number_format($row_registros['total'], 2, ',', '.');?></strong></td>
                    <td><?php echo date('d-m-Y H:i', strtotime($row_registros['fecha']));?></td>
                    <td><span class="bakery-badge"><?php echo $estado_pedido; if ($estado_pedido == 'Confirmado' && $row_registros['anuladas'] > 0) { echo ' (' . $row_registros['anuladas'] . ' anulada' . ($row_registros['anuladas'] > 1 ? 's' : '') . ')'; } ?></span></td>
                    <td>
                        <div style="display:flex; gap:10px; justify-content:center; align-items:center;">
                            <a href="pedido_compra_detalle.php?id_pedido_compra=<?php echo $row_registros['numero']; ?>">Ver</a>
                            <a href="pedido_compra_pdf.php?id_pedido_compra=<?php echo $row_registros['numero']; ?>" target="_blank">
                                <img src="img/pdf.png" width="22" title="Comprobante PDF">
                            </a>
                        </div>
                    </td>
                </tr>
            <?php
                }
            }
            if ($encontrados == 0) { ?>
                <tr><td colspan="7" class="sin-resultados">No se encontraron compras.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
