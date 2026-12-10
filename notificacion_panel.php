<?php
require_once __DIR__ . '/auth.php';

// SI TODAVÍA NO SE CORRIÓ sql/notificaciones.sql
require_once __DIR__ . '/notificaciones.php';
if (!hayTablasAvisos($conex)) {
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><link rel="stylesheet" href="css/panaderia-moderna.css"><title>Avisos - Panadería M</title></head><body>';
    include("menu.php");
    echo '<main class="container form-container resultado-container"><h2>Avisos sin activar</h2><p style="text-align: center">Falta correr sql/notificaciones.sql en la base.</p><div class="resultado-acciones"><a class="button" href="page1.php">Volver</a></div></main>';
    include("footer.php");
    echo '</body></html>';
    exit();
}
?>
<?php
    require_once("conexion.php");

    // BANDEJA DE AVISOS: cada perfil ve solo los suyos
    $id_rol = (int) $_SESSION['id_rol'];

    // FILTROS
    $estado = isset($_GET['estado']) ? $_GET['estado'] : '0'; // por defecto, las no leídas
    $tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
    $pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;

    $registros = mysqli_query($conex, "SELECT id, fecha, tipo, mensaje, leida, fecha_lectura, referencia
        FROM notificacion
        WHERE destino_perfil = '$id_rol'
        ORDER BY leida ASC, fecha DESC")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    mysqli_close($conex);

    // COMPROBAR LOS FILTROS
    $filas = [];
    while ($row = mysqli_fetch_assoc($registros)) {
        if (($estado == 'todos' || $row['leida'] == $estado) && ($tipo == '' || $row['tipo'] == $tipo)) {
            $filas[] = $row;
        }
    }

    // PAGINACIÓN
    $por_pagina = 15;
    $total_filas = count($filas);
    $total_paginas = max(1, ceil($total_filas / $por_pagina));
    if ($pagina < 1) { $pagina = 1; }
    if ($pagina > $total_paginas) { $pagina = $total_paginas; }
    $filas_pagina = array_slice($filas, ($pagina - 1) * $por_pagina, $por_pagina);
    $filtros = 'estado=' . urlencode($estado) . '&tipo=' . urlencode($tipo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Avisos - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Avisos</h2>

            <form method="GET" action="notificacion_panel.php">
                <div class="div-filtros">
                    <div>
                        <label for="estado">Estado:</label>
                        <select name="estado" id="estado">
                            <option value="0" <?php if($estado == '0') echo 'selected'; ?>>Sin leer</option>
                            <option value="1" <?php if($estado == '1') echo 'selected'; ?>>Leídos</option>
                            <option value="todos" <?php if($estado == 'todos') echo 'selected'; ?>>Todos</option>
                        </select>
                    </div>
                    <div>
                        <label for="tipo">Tipo:</label>
                        <select name="tipo" id="tipo">
                            <option value="">Todos</option>
                            <option value="Stock bajo" <?php if($tipo == 'Stock bajo') echo 'selected'; ?>>Stock bajo</option>
                            <option value="Venta inusual" <?php if($tipo == 'Venta inusual') echo 'selected'; ?>>Venta inusual</option>
                            <option value="Caja abierta" <?php if($tipo == 'Caja abierta') echo 'selected'; ?>>Caja abierta</option>
                        </select>
                    </div>
                    <div style="padding-top: 30px;">
                        <button type="submit" class="button">Buscar</button>
                        <a href="notificacion_panel.php" class="button button-outline">Limpiar</a>
                    </div>
                </div>
            </form>

            <div class="div-mayor">
                <div class="b1">
                    <a class="button" href="notificacion_leer.php?todas=1">Marcar todos como leídos</a>
                    <?php if ($id_rol == ROL_ADMINISTRADOR) { ?>
                        <a class="button" href="revisar_alertas.php">Revisar ahora</a>
                        <a class="button" href="configuracion_panel.php">Configurar avisos</a>
                    <?php } ?>
                </div>
                <div class="b1">
                    <a class="button button-outline" href="page1.php">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Mensaje</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($filas_pagina as $row) { ?>
                <tr align="center" <?php if ($row['leida'] == 0) echo 'style="font-weight: bold;"'; ?>>
                    <td><?php echo date('d-m-Y H:i', strtotime($row['fecha'])); ?></td>
                    <td><span class="bakery-badge"><?php echo htmlspecialchars($row['tipo']); ?></span></td>
                    <td style="text-align: left;"><?php echo htmlspecialchars($row['mensaje']); ?></td>
                    <td><?php echo ($row['leida'] == 1) ? 'Leído ' . date('d-m-Y H:i', strtotime($row['fecha_lectura'])) : 'Sin leer'; ?></td>
                    <td>
                        <?php if ($row['tipo'] == 'Venta inusual' && puedo('ventas')) { ?>
                            <a href="ventas_detalle.php?id_venta=<?php echo (int) str_replace('venta_', '', $row['referencia']); ?>">Ver venta</a>
                        <?php } ?>
                        <?php if ($row['leida'] == 0) { ?>
                            <a href="notificacion_leer.php?id=<?php echo $row['id']; ?>">Marcar leído</a>
                        <?php } ?>
                    </td>
                </tr>
            <?php }
            if ($total_filas == 0) { ?>
                <tr><td colspan="5" class="sin-resultados">No hay avisos.</td></tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr><td colspan="5" style="font-weight: bold; text-align: right;">Total: <?php echo $total_filas; ?></td></tr>
            </tfoot>
        </table>

        <?php if ($total_paginas > 1) { ?>
        <div class="paginacion">
            <?php if ($pagina > 1) { ?><a href="notificacion_panel.php?<?php echo $filtros; ?>&pagina=<?php echo $pagina - 1; ?>">&laquo; Anterior</a><?php } ?>
            <span>Página <?php echo $pagina; ?> de <?php echo $total_paginas; ?></span>
            <?php if ($pagina < $total_paginas) { ?><a href="notificacion_panel.php?<?php echo $filtros; ?>&pagina=<?php echo $pagina + 1; ?>">Siguiente &raquo;</a><?php } ?>
        </div>
        <?php } ?>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
