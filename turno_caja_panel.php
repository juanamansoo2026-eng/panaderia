<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

// FILTROS
$empleado = isset($_GET['empleado']) ? $_GET['empleado'] : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';

// CAPITAL TOTAL (ingresos - egresos de registros financieros)
$capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
    IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) AS ingresos,
    IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS egresos
    FROM registros_financieros"))
or die ("problema en la consulta".mysqli_error($conex));
$capital_total = $capital['ingresos'] - $capital['egresos'];

// CAJAS CON SUS VENTAS, COMPRAS Y GASTOS
$registros = mysqli_query($conex, "SELECT id_turno, empleado_id, empleados.nombre, empleados.apellido,
    fecha_apertura, fecha_cierre, monto_inicial, total_recaudado, monto_final, estado,
    (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE ventas.turno_caja_id = turno_caja.id_turno AND estado_venta <> 'Anulado') AS ventas_total,
    (SELECT IFNULL(SUM(total), 0) FROM ventas WHERE ventas.turno_caja_id = turno_caja.id_turno AND estado_venta <> 'Anulado' AND forma_pago = 'efectivo') AS ventas_efectivo,
    (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE pedido_compra.turno_id = turno_caja.id_turno AND estado_compra <> 'Anulado' AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Compra #', pedido_compra.id_pedido_compra))) AS compras,
    (SELECT IFNULL(SUM(monto), 0) FROM gastos_administrativos WHERE gastos_administrativos.turno_id = turno_caja.id_turno AND NOT EXISTS (SELECT 1 FROM registros_financieros WHERE registros_financieros.desripcion = CONCAT('Gasto #', gastos_administrativos.id_gasto)) AND gastos_administrativos.baja = 1) AS gastos
    FROM turno_caja
    INNER JOIN empleados ON empleados.id_empleado = turno_caja.empleado_id
    ORDER BY id_turno DESC")
or die ("problema en la consulta".mysqli_error($conex));

// CAJA ABIERTA (la más nueva)
$caja_abierta = null;
$abiertas = 0;
while ($fila = mysqli_fetch_assoc($registros)) {
    if ($fila['estado'] == 'ABIERTO') {
        $abiertas++;
        if (!$caja_abierta) {
            $caja_abierta = $fila;
        }
    }
}
mysqli_data_seek($registros, 0);

// EMPLEADOS PARA EL FILTRO
// solo los que manejan la caja: los que abrieron al menos una
$empleados = mysqli_query($conex, "SELECT DISTINCT id_empleado, nombre, apellido FROM empleados
    INNER JOIN turno_caja ON turno_caja.empleado_id = empleados.id_empleado ORDER BY nombre")
or die ("problema en la consulta".mysqli_error($conex));

mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Caja - Panadería M</title>
    <style>
        .resumen td { text-align: center; font-size: 1.1rem; }
        .tabla-cajas td.num { text-align: right; white-space: nowrap; }
        .ingreso { color: var(--bakery-primary); font-weight: 700; }
        .egreso { color: var(--bakery-dark); font-weight: 700; }
    </style>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Caja - Panadería M</h2>

            <!-- RESUMEN -->
            <table class="resumen">
                <thead>
                    <tr>
                        <?php if (puedo('finanzas')) { ?><th>Capital total</th><?php } ?>
                        <th>Caja</th>
                        <th>Efectivo en caja</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php if (puedo('finanzas')) { ?><td><b class="ingreso">$<?php echo number_format($capital_total, 2, ',', '.'); ?></b></td><?php } ?>
                        <td>
                            <?php if ($caja_abierta) { ?>
                                <span class="bakery-badge">Abierta</span> N° <?php echo $caja_abierta['id_turno']; ?> - <?php echo $caja_abierta['nombre'] . ' ' . $caja_abierta['apellido']; ?>
                            <?php } else { ?>
                                <span class="bakery-badge">Cerrada</span>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($caja_abierta) {
                                $efectivo = $caja_abierta['monto_inicial'] + $caja_abierta['ventas_efectivo'] - $caja_abierta['compras'] - $caja_abierta['gastos']; ?>
                                <b>$<?php echo number_format($efectivo, 2, ',', '.'); ?></b>
                            <?php } else { echo '-'; } ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <?php if ($abiertas > 1) { ?>
                <p>Hay <?php echo $abiertas; ?> cajas abiertas. Cerrá las viejas.</p>
            <?php } ?>

            <!-- BOTONES -->
            <div style="margin: 15px 0;">
                <?php if ($caja_abierta) { ?>
                    <a class="button" href="ventas_alta.php">Nueva Venta</a>
                    <?php if (puedo('compras', 'editar')) { ?><a class="button" href="pedido_compra_alta.php">Nueva Compra</a><?php } ?>
                    <a class="button button-outline" href="turno_caja_cierre.php?id_turno=<?php echo $caja_abierta['id_turno']; ?>">Cerrar Caja</a>
                <?php } else { ?>
                    <a class="button" href="turno_caja_alta.php">Abrir Caja</a>
                <?php } ?>
            </div>

            <!-- FILTROS -->
            <form method="GET" action="turno_caja_panel.php" class="div-filtros">
                <div>
                    <label>Empleado:</label>
                    <select name="empleado">
                        <option value="">Todos</option>
                        <?php while ($row_empleado = mysqli_fetch_assoc($empleados)) { ?>
                            <option value="<?php echo $row_empleado['id_empleado']; ?>" <?php if ($empleado == $row_empleado['id_empleado']) echo 'selected'; ?>>
                                <?php echo $row_empleado['nombre'] . ' ' . $row_empleado['apellido']; ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div>
                    <label>Estado:</label>
                    <select name="estado">
                        <option value="todos" <?php if ($estado == 'todos') echo 'selected'; ?>>Todas</option>
                        <option value="ABIERTO" <?php if ($estado == 'ABIERTO') echo 'selected'; ?>>Abiertas</option>
                        <option value="CERRADO" <?php if ($estado == 'CERRADO') echo 'selected'; ?>>Cerradas</option>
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
                    <button type="submit">Buscar</button>
                    <a href="turno_caja_panel.php" class="button button-outline">Limpiar</a>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <?php if (puedo('ventas')) { ?><a class="button button-outline" href="ventas_panel.php?caja=<?php echo $caja_abierta ? $caja_abierta['id_turno'] : ''; ?>">Ver Ventas</a><?php } ?>
                    <?php if (puedo('compras')) { ?><a class="button button-outline" href="pedido_compra_panel.php">Ver Compras</a><?php } ?>
                    <?php if (puedo('finanzas')) { ?><a class="button button-outline" href="registros_financieros_panel.php">Ver Capital</a><?php } ?>
                </div>
                <div class="b1">
                    <a class="button button-outline" href="page1.php">Volver</a>
                </div>
            </div>
        </div>

        <table class="tabla-cajas">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Empleado</th>
                    <th>Apertura</th>
                    <th>Cierre</th>
                    <th>Inicial</th>
                    <th>Vendido</th>
                    <th>Esperado</th>
                    <th>Contado</th>
                    <th>Dif.</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php
            $encontrados = 0;
            while ($row_registros = mysqli_fetch_assoc($registros)) {
                $fecha = substr($row_registros['fecha_apertura'], 0, 10);

                // COMPROBAR BUSCADOR Y FILTRO
                if (($empleado == '' || $row_registros['empleado_id'] == $empleado)
                    && ($estado == 'todos' || $row_registros['estado'] == $estado)
                    && ($fecha_desde == '' || $fecha >= $fecha_desde)
                    && ($fecha_hasta == '' || $fecha <= $fecha_hasta)) {

                    $encontrados++;
                    $abierta = ($row_registros['estado'] == 'ABIERTO');
                    $egresos = $row_registros['compras'] + $row_registros['gastos'];
                    $esperado = $row_registros['monto_inicial'] + $row_registros['ventas_efectivo'] - $egresos;
            ?>
                <tr>
                    <td><strong><?php echo $row_registros['id_turno']; ?></strong></td>
                    <td><?php echo $row_registros['nombre'] . ' ' . $row_registros['apellido']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($row_registros['fecha_apertura'])); ?></td>
                    <td><?php echo (substr($row_registros['fecha_cierre'], 0, 4) == '0000') ? '-' : date('d/m/Y H:i', strtotime($row_registros['fecha_cierre'])); ?></td>
                    <td class="num">$<?php echo number_format($row_registros['monto_inicial'], 2, ',', '.'); ?></td>
                    <td class="num ingreso">$<?php echo number_format($row_registros['ventas_total'], 2, ',', '.'); ?></td>
                    <td class="num">$<?php echo number_format($esperado, 2, ',', '.'); ?></td>
                    <td class="num"><?php echo $abierta ? '-' : '$' . number_format($row_registros['monto_final'], 2, ',', '.'); ?></td>
                    <td class="num"><?php echo $abierta ? '-' : '$' . number_format($row_registros['monto_final'] - $esperado, 2, ',', '.'); ?></td>
                    <td><span class="bakery-badge"><?php echo $abierta ? 'Abierta' : 'Cerrada'; ?></span></td>
                    <td align="center">
                        <div style="display:flex; gap:6px; justify-content:center; align-items:center;">
                        <a class="button <?php if (!$abierta) echo 'button-outline'; ?>" style="padding: 5px 14px; margin: 0;" href="turno_caja_cierre.php?id_turno=<?php echo $row_registros['id_turno']; ?>"><?php echo $abierta ? 'Cerrar' : 'Ver'; ?></a>
                        <?php if ($abierta) { ?>
                            <a class="table-action" href="turno_caja_modi.php?id_turno=<?php echo $row_registros['id_turno']; ?>" title="Editar observaciones" aria-label="Editar">
                                <svg width="22px" height="22px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                            </a>
                        <?php } ?>
                        </div>
                    </td>
                </tr>
            <?php
                }
            }
            if ($encontrados == 0) { ?>
                <tr><td colspan="11" class="sin-resultados">No se encontraron cajas.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
