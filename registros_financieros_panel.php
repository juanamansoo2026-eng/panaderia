<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

// FILTROS
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : 'todos';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';

$registros = mysqli_query($conex, "SELECT id_registro_financiero, tipo, monto, desripcion, fecha
    FROM registros_financieros ORDER BY fecha DESC, id_registro_financiero DESC")
or die ("problema en la consulta".mysqli_error($conex));
mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Registros Financieros - Panadería M</title>
    <style>
        td.num { text-align: right; white-space: nowrap; }
        .ingreso { color: var(--bakery-primary); font-weight: 700; }
        .egreso { color: var(--bakery-dark); font-weight: 700; }
    </style>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Registros Financieros - Panadería M</h2>

            <!-- FILTROS -->
            <form method="GET" action="registros_financieros_panel.php" class="div-filtros">
                <div>
                    <label>Tipo:</label>
                    <select name="tipo">
                        <option value="todos" <?php if ($tipo == 'todos') echo 'selected'; ?>>Todos</option>
                        <option value="INGRESO" <?php if ($tipo == 'INGRESO') echo 'selected'; ?>>Ingresos</option>
                        <option value="EGRESO" <?php if ($tipo == 'EGRESO') echo 'selected'; ?>>Egresos</option>
                        <option value="COMPRA" <?php if ($tipo == 'COMPRA') echo 'selected'; ?>>Compras</option>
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
                    <a href="registros_financieros_panel.php" class="button button-outline">Limpiar</a>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <?php if (puedeAbrirPagina($_SESSION['id_rol'], 'registros_financieros_alta.php')) { ?>
                        <a class="button" href="registros_financieros_alta.php">Ingresar dinero</a>
                    <?php } ?>
                </div>
                <div class="b1">
                    <a class="button button-outline" href="turno_caja_panel.php">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Descripción</th>
                    <th>Monto</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $ingresos = 0;
            $egresos = 0;
            while ($row_registros = mysqli_fetch_assoc($registros)) {
                $fecha = substr($row_registros['fecha'], 0, 10);

                // COMPROBAR BUSCADOR Y FILTRO
                if (($tipo == 'todos' || $row_registros['tipo'] == $tipo)
                    && ($fecha_desde == '' || $fecha >= $fecha_desde)
                    && ($fecha_hasta == '' || $fecha <= $fecha_hasta)) {

                    // las COMPRA se pagan con el presupuesto de compras: se muestran pero no cambian el capital
                    if ($row_registros['tipo'] == 'INGRESO') {
                        $ingresos += $row_registros['monto'];
                    } elseif ($row_registros['tipo'] == 'EGRESO') {
                        $egresos += $row_registros['monto'];
                    }
            ?>
                <tr>
                    <td><?php echo $row_registros['id_registro_financiero']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($row_registros['fecha'])); ?></td>
                    <td><span class="bakery-badge"><?php echo $row_registros['tipo']; ?></span></td>
                    <?php if ($row_registros['tipo'] == 'COMPRA') { ?>
                        <td><?php echo $row_registros['desripcion']; ?> <small>(del presupuesto de compras)</small></td>
                        <td class="num egreso">-$<?php echo number_format($row_registros['monto'], 2, ',', '.'); ?></td>
                    <?php } else { ?>
                        <td><?php echo $row_registros['desripcion']; ?></td>
                        <td class="num <?php echo ($row_registros['tipo'] == 'INGRESO') ? 'ingreso' : 'egreso'; ?>">
                            <?php echo ($row_registros['tipo'] == 'INGRESO') ? '+' : '-'; ?>$<?php echo number_format($row_registros['monto'], 2, ',', '.'); ?>
                        </td>
                    <?php } ?>
                </tr>
            <?php
                }
            }
            ?>
                <tr>
                    <td colspan="4" style="text-align: right;"><b>Ingresos - Egresos:</b></td>
                    <td class="num"><b>$<?php echo number_format($ingresos - $egresos, 2, ',', '.'); ?></b></td>
                </tr>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
