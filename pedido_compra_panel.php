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

$registros= mysqli_query($conex,"SELECT id_pedido_compra, pedido_compra.proveedor_id, proveedor.nombre, proveedor.apellido, materia_prima_id, materia_prima.nombre_mp,
    marca_pc, cantidad, pedido_compra.precio, total, turno_id, fecha, estado_compra
    FROM pedido_compra
    INNER JOIN proveedor ON proveedor.id_proveedor = pedido_compra.proveedor_id
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = pedido_compra.materia_prima_id
    ORDER BY id_pedido_compra DESC")
or die ("problema en la consulta".mysqli_error($conex));

// LISTAS PARA LOS FILTROS
$proveedores = mysqli_query($conex, "SELECT id_proveedor, nombre, apellido FROM proveedor ORDER BY nombre")
or die ("problema en la consulta".mysqli_error($conex));
$materias = mysqli_query($conex, "SELECT id_materia_prima, nombre_mp FROM materia_prima ORDER BY nombre_mp")
or die ("problema en la consulta".mysqli_error($conex));
// PRESUPUESTO DE COMPRAS DISPONIBLE
$presupuesto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'EGRESO' AND desripcion = 'Presupuesto de compras') -
        (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'INGRESO' AND desripcion = 'Devolución de presupuesto de compras') -
        (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE estado_compra <> 'Anulado'
            AND EXISTS (SELECT 1 FROM registros_financieros WHERE tipo = 'COMPRA' AND desripcion = CONCAT('Compra #', pedido_compra.id_pedido_compra))) AS disponible"));
mysqli_close($conex);

// PERMISOS DEL USUARIO
$puede_comprar = puedeAbrirPagina($_SESSION['id_rol'], 'pedido_compra_alta.php');
$puede_asignar = puedeAbrirPagina($_SESSION['id_rol'], 'presupuesto_compras_alta.php');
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
            <p>Presupuesto de compras disponible: <strong>$<?php echo number_format($presupuesto['disponible'], 2, ',', '.'); ?></strong></p>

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
                    <?php if ($puede_asignar) { ?>
                        <a class="button button-outline" href="presupuesto_compras_alta.php">Cargar presupuesto</a>
                        <a class="button button-outline" href="presupuesto_compras_devolver.php">Devolver presupuesto</a>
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
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Cantidad</th>
                    <th>P. Unitario</th>
                    <th>Total</th>
                    <th>Caja</th>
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

                // COMPROBAR BUSCADOR Y FILTRO
                if (($proveedor == '' || $row_registros['proveedor_id'] == $proveedor)
                    && ($materia == '' || $row_registros['materia_prima_id'] == $materia)
                    && ($fecha_desde == '' || $fecha >= $fecha_desde)
                    && ($fecha_hasta == '' || $fecha <= $fecha_hasta)
                    && ($estado == 'todos' || $row_registros['estado_compra'] == $estado)) {
                    $encontrados++;
            ?>
                <tr>
                    <td><?php echo $row_registros['id_pedido_compra'];?></td>
                    <td><strong><?php echo htmlspecialchars($row_registros['nombre'] . ' ' . $row_registros['apellido']);?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['nombre_mp']);?></td>
                    <td><?php echo htmlspecialchars($row_registros['marca_pc']);?></td>
                    <td><?php echo $row_registros['cantidad'];?></td>
                    <td>$<?php echo number_format($row_registros['precio'], 2, ',', '.');?></td>
                    <td><strong style="color:var(--bakery-primary);">$<?php echo number_format($row_registros['total'], 2, ',', '.');?></strong></td>
                    <td><?php echo $row_registros['turno_id'];?></td>
                    <td><?php echo date('d-m-Y H:i', strtotime($row_registros['fecha']));?></td>
                    <td><span class="bakery-badge"><?php echo $row_registros['estado_compra'];?></span></td>
                    <td>
                        <div style="display:flex; gap:10px; justify-content:center; align-items:center;">
                            <a href="pedido_compra_detalle.php?id_pedido_compra=<?php echo $row_registros['id_pedido_compra']; ?>">Ver</a>
                            <a href="pedido_compra_pdf.php?id_pedido_compra=<?php echo $row_registros['id_pedido_compra']; ?>" target="_blank">
                                <img src="img/pdf.png" width="22" title="Comprobante PDF">
                            </a>
                        </div>
                    </td>
                </tr>
            <?php
                }
            }
            if ($encontrados == 0) { ?>
                <tr><td colspan="11" class="sin-resultados">No se encontraron compras.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
