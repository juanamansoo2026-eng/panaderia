<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    require_once("conexion.php");

    // FILTROS
    $buscar_cliente = isset($_GET['buscar_cliente']) ? trim($_GET['buscar_cliente']) : '';
    $producto = isset($_GET['producto']) ? $_GET['producto'] : '';
    $fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
    $fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
    $estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';
    $caja = isset($_GET['caja']) ? trim($_GET['caja']) : ''; // número de caja (viene desde el panel de Caja)

    // CONSULTA INICIAL (con los productos de cada venta para el filtro)
    $registros = mysqli_query($conex, "SELECT id_venta, cliente_id, empleado_id, turno_caja_id,
        clientes.nombre AS c_nombre, clientes.apellido AS c_apellido,
        empleados.nombre AS e_nombre, empleados.apellido AS e_apellido,
        subtotal, descuento, total, forma_pago, fecha, estado_venta,
        (SELECT GROUP_CONCAT(producto_id) FROM detalle_venta WHERE detalle_venta.venta_id = ventas.id_venta) AS productos
        FROM ventas
        INNER JOIN clientes ON clientes.id_cliente = ventas.cliente_id
        INNER JOIN empleados ON empleados.id_empleado = ventas.empleado_id
        ORDER BY ventas.id_venta DESC")
        or die("Problema en la consulta " . mysqli_error($conex));

    // PRODUCTOS PARA EL FILTRO
    $productos = mysqli_query($conex, "SELECT id_producto, nombre FROM productos ORDER BY nombre")
        or die("Problema en la consulta " . mysqli_error($conex));

    mysqli_close($conex);

    // PERMISOS DEL USUARIO
    $puede_vender = puedeAbrirPagina($_SESSION['id_rol'], 'ventas_alta.php');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Historial de Ventas - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <?php if ($caja != '') { ?>
                <h2>Ventas de la Caja N° <?php echo htmlspecialchars($caja); ?></h2>
            <?php } else { ?>
                <h2>Historial de Ventas - Panadería M</h2>
            <?php } ?>

            <!-- DIV DE FILTROS -->
            <div>
                <form method="GET" action="ventas_panel.php">
                    <div class="div-filtros">

                        <!-- Buscar POR NOMBRE O APELLIDO -->
                        <div>
                            <label for="buscar_cliente">Buscar cliente:</label>
                            <input type="text" name="buscar_cliente" id="buscar_cliente" placeholder="Nombre o apellido..."
                                value="<?php echo htmlspecialchars($buscar_cliente); ?>">
                        </div>

                        <!-- Buscar POR PRODUCTO -->
                        <div>
                            <label for="producto">Producto:</label>
                            <select name="producto" id="producto">
                                <option value="">Todos</option>
                                <?php while ($row_producto = mysqli_fetch_assoc($productos)) { ?>
                                    <option value="<?php echo $row_producto['id_producto']; ?>" <?php if ($producto == $row_producto['id_producto']) echo 'selected'; ?>>
                                        <?php echo $row_producto['nombre']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <!-- Buscar DESDE FECHA -->
                        <div>
                            <label for="fecha_desde">Desde:</label>
                            <input type="date" name="fecha_desde" id="fecha_desde" value="<?php echo htmlspecialchars($fecha_desde); ?>">
                        </div>

                        <!-- Buscar HASTA FECHA -->
                        <div>
                            <label for="fecha_hasta">Hasta:</label>
                            <input type="date" name="fecha_hasta" id="fecha_hasta" value="<?php echo htmlspecialchars($fecha_hasta); ?>">
                        </div>

                        <!-- Buscar CAJA -->
                        <div>
                            <label for="caja">Caja N°:</label>
                            <input type="number" name="caja" id="caja" min="1" placeholder="Todas" value="<?php echo htmlspecialchars($caja); ?>" style="max-width: 110px;">
                        </div>

                        <!-- Buscar ESTADO -->
                        <div>
                            <label for="estado">Estado:</label>
                            <select name="estado" id="estado">
                                <option value="todos" <?php if($estado == 'todos') echo 'selected'; ?>>Todos</option>
                                <option value="Confirmado" <?php if($estado == 'Confirmado') echo 'selected'; ?>>Confirmadas</option>
                                <option value="Anulado" <?php if($estado == 'Anulado') echo 'selected'; ?>>Anuladas</option>
                            </select>
                        </div>

                        <!-- BOTONES Buscar Y Limpiar -->
                        <div style="padding-top: 30px;">
                            <button type="submit" class="button">Buscar</button>
                            <button type="submit" class="button" formaction="ventas_historial_pdf.php" formtarget="_blank">Historial PDF</button>
                            <a href="ventas_panel.php" class="button button-outline">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="div-mayor">
                <div class="b1">
                    <?php if ($puede_vender) { ?>
                        <a class="button" href="ventas_alta.php">Nueva Venta</a>
                    <?php } ?>
                </div>

                <div class="b1">
                    <a class="button button-outline" href="<?php echo ($caja != '') ? 'turno_caja_panel.php' : 'page1.php'; ?>">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>N° Venta</th>
                    <th>Cliente</th>
                    <th>Empleado</th>
                    <th>Caja</th>
                    <th>Subtotal</th>
                    <th>Desc.</th>
                    <th>Total</th>
                    <th>Forma de Pago</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $encontrados = 0;
            while($row_registros = mysqli_fetch_assoc($registros)) {
                // las ventas viejas sin estado se toman como confirmadas
                $estado_venta = ($row_registros['estado_venta'] == 'Anulado') ? 'Anulado' : 'Confirmado';

                // COMPROBAR LOS FILTROS
                if (
                    ($buscar_cliente == '' || stripos($row_registros['c_nombre'] . ' ' . $row_registros['c_apellido'], $buscar_cliente) !== false) &&
                    ($producto == '' || in_array($producto, explode(',', $row_registros['productos']))) &&
                    ($fecha_desde == '' || date('Y-m-d', strtotime($row_registros['fecha'])) >= $fecha_desde) &&
                    ($fecha_hasta == '' || date('Y-m-d', strtotime($row_registros['fecha'])) <= $fecha_hasta) &&
                    ($caja == '' || $row_registros['turno_caja_id'] == $caja) && // solo las ventas de esa caja
                    ($estado == 'todos' || $estado_venta == $estado)
                ) {
                    $encontrados++;
            ?>
                <tr align="center">
                    <td><?php echo $row_registros['id_venta'];?></td>
                    <td><strong><?php echo htmlspecialchars($row_registros['c_nombre'] . " " . $row_registros['c_apellido']);?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['e_nombre'] . " " . $row_registros['e_apellido']);?></td>
                    <td><?php echo $row_registros['turno_caja_id'] ? $row_registros['turno_caja_id'] : '-'; ?></td>
                    <td>$<?php echo number_format($row_registros['subtotal'], 2, ',', '.');?></td>
                    <td><?php echo $row_registros['descuento'] + 0;?>%</td>
                    <td><strong style="color: var(--bakery-primary);">$<?php echo number_format($row_registros['total'], 2, ',', '.');?></strong></td>
                    <td><span class="bakery-badge"><?php echo htmlspecialchars($row_registros['forma_pago']);?></span></td>
                    <td><?php echo date('d-m-Y H:i', strtotime($row_registros['fecha'])); ?></td>
                    <td><span class="bakery-badge"><?php echo $estado_venta; ?></span></td>
                    <td>
                        <div style="display:flex; gap:10px; justify-content:center; align-items:center;">
                            <a href="ventas_detalle.php?id_venta=<?php echo $row_registros['id_venta']; ?>">Ver</a>
                            <a href="ventas_pdf.php?id_venta=<?php echo $row_registros['id_venta']; ?>" target="_blank">
                                <img src="img/pdf.png" width="22" title="Comprobante PDF">
                            </a>
                        </div>
                    </td>
                </tr>
            <?php
                }
            }
            if ($encontrados == 0) { ?>
                <tr><td colspan="11" class="sin-resultados">No se encontraron ventas.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
