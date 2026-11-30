<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    require_once("conexion.php");

    // FILTROS
    $buscar_cliente = isset($_GET['buscar_cliente']) ? trim($_GET['buscar_cliente']) : '';
    $fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
    $fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
    $estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';

    // VALIDAR FECHAS
    function validarFecha($fecha) {
        $d = DateTime::createFromFormat('!Y-m-d', $fecha);
        return ($d && $d->format('Y-m-d') === $fecha) ? $fecha : '';
    }

    $fecha_desde = validarFecha($fecha_desde);
    $fecha_hasta = validarFecha($fecha_hasta);

    // CONSULTA INICIAL
    $registros = mysqli_query($conex, "SELECT id_venta, cliente_id, empleado_id,
        clientes.nombre AS c_nombre, clientes.apellido AS c_apellido,
        empleados.nombre AS e_nombre, empleados.apellido AS e_apellido,
        subtotal, descuento, total, forma_pago, fecha, ventas.baja AS baja
        FROM ventas 
        INNER JOIN clientes ON clientes.id_cliente = ventas.cliente_id
        INNER JOIN empleados ON empleados.id_empleado = ventas.empleado_id
        ORDER BY ventas.baja DESC, ventas.id_venta DESC")
        or die("Problema en la consulta " . mysqli_error($conex));

    mysqli_close($conex);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="actualizar_baja.js"></script>
    <title>Historial de Ventas - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Historial de Ventas - Panadería M</h2>

            <!-- DIV DE FILTROS -->
            <div>
                <form method="GET" action="ventas_panel.php">
                    <div class="div-filtros">

                        <!-- BUSCAR POR NOMBRE O APELLIDO -->
                        <div>
                            <label for="buscar_cliente">Buscar cliente:</label>
                            <input
                                type="text"
                                name="buscar_cliente"
                                id="buscar_cliente"
                                placeholder="Nombre o apellido..."
                                value="<?php echo htmlspecialchars($buscar_cliente); ?>"
                            >
                        </div>

                        <!-- FILTRAR DESDE FECHA -->
                        <div>
                            <label for="fecha_desde">Desde:</label>
                            <input
                                type="date"
                                name="fecha_desde"
                                id="fecha_desde"
                                value="<?php echo htmlspecialchars($fecha_desde); ?>"
                            >
                        </div>

                        <!-- FILTRAR HASTA FECHA -->
                        <div>
                            <label for="fecha_hasta">Hasta:</label>
                            <input
                                type="date"
                                name="fecha_hasta"
                                id="fecha_hasta"
                                value="<?php echo htmlspecialchars($fecha_hasta); ?>"
                            >
                        </div>

                        <!-- FILTRAR ESTADO -->
                        <div>
                            <label for="estado">Estado:</label>
                            <select name="estado" id="estado">
                                <option value="todos" <?php if($estado == 'todos') echo 'selected'; ?>>Todos</option>
                                <option value="1" <?php if($estado == '1') echo 'selected'; ?>>Activos</option>
                                <option value="0" <?php if($estado == '0') echo 'selected'; ?>>Inactivos</option>
                            </select>
                        </div>


                        <!-- BOTONES BUSCAR Y LIMPIAR -->
                        <div style="padding-top: 30px;">
                            <button type="submit" class="button">
                                BUSCAR
                            </button>
                            <a href="ventas_panel.php" class="button button-outline">
                                LIMPIAR
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="div-mayor">
                <div class="b1">
                    <a class="button" href="ventas_alta.php">Nueva Venta</a>
                    <a class="button" href="turno_caja_panel.php"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 21V4m0 7c-3 0-5-2-5-5 3 0 5 2 5 5zm0 4c3 0 5-2 5-5-3 0-5 2-5 5z"/></svg> Abrir Caja</a>
                </div>

                <div class="b1">
                    <a class="button button-outline" href="page1.php">Volver al Menú</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID Venta</th>
                    <th>Cliente</th>
                    <th>Empleado</th>
                    <th>Subtotal</th>
                    <th>Descuento</th>
                    <th>Total</th>
                    <th>Forma de Pago</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row_registros = mysqli_fetch_assoc($registros)) { ?>
                <?php
                // COMPROBAR LOS FILTROS
                if (
                    ($buscar_cliente == '' || stripos($row_registros['c_nombre'] . ' ' . $row_registros['c_apellido'], $buscar_cliente) !== false) &&
                    ($fecha_desde == '' || date('Y-m-d', strtotime($row_registros['fecha'])) >= $fecha_desde) &&
                    ($fecha_hasta == '' || date('Y-m-d', strtotime($row_registros['fecha'])) <= $fecha_hasta) &&
                    ($estado == 'todos' || $row_registros['baja'] == $estado)
                ) {
                ?>
                <tr align="center">
                    <td><?php echo htmlspecialchars($row_registros['id_venta']);?></td>
                    <td><strong><?php echo htmlspecialchars($row_registros['c_nombre'] . " " . $row_registros['c_apellido']);?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['e_nombre'] . " " . $row_registros['e_apellido']);?></td>
                    <td>$<?php echo number_format($row_registros['subtotal'], 2, ',', '.');?></td>
                    <td>$<?php echo number_format($row_registros['descuento'], 2, ',', '.');?></td>
                    <td><strong style="color: var(--bakery-primary);">$<?php echo number_format($row_registros['total'], 2, ',', '.');?></strong></td>
                    <td><span class="bakery-badge"><?php echo htmlspecialchars($row_registros['forma_pago']);?></span></td>
                    <td><?php echo date('d-m-Y H:i:s', strtotime($row_registros['fecha'])); ?></td>
                    <td>
                        <select onchange="actualizarBaja('ventas', <?php echo $row_registros['id_venta']; ?>, this.value)"
                        style="margin-bottom:0; padding: 4px 8px; font-size:0.85rem;">
                            <option value="1" <?php echo ($row_registros['baja'] == 1) ? 'selected' : ''; ?>>Activo</option>
                            <option value="0" <?php echo ($row_registros['baja'] == 0) ? 'selected' : ''; ?>>No Activo</option>
                        </select>
                    </td>
                    <td>
                        <form action="ventas_pdf.php" method="post" target="_blank">
                            <input type="hidden" name="id_venta" value="<?php echo $row_registros['id_venta'];?>">
                            <input type="image" name="editar" src="img/pdf.png" width="22" title="Imprimir PDF / Detalles">
                        </form>
                    </td>
                </tr>
                <?php } ?>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>