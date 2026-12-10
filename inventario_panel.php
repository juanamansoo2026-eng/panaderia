<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    $fecha_actual = date('Y-m-d');

    require_once("conexion.php");

    $registros = mysqli_query($conex, "SELECT id_inventario, materia_prima_id, inventario.marca_id,
    materia_prima.nombre_mp, marca_mp.nombre_marca,
    cantidad_ingreso_mp, cantidad_salida_mp, stock_total,
    fecha_modi, baja
    FROM inventario
    INNER JOIN marca_mp ON marca_mp.id_marca = inventario.marca_id
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = inventario.materia_prima_id
    ORDER BY id_inventario ASC")
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");

    // BUSCADOR Y FILTRO    
    $buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : ''; // isset() comprueba si existe, $_GET obtiene el texto que pusimos, ? indica si existe se ejecuta antes de los :, trim() elimina los espacios, : indica falso y '' deja vacío, : si no pongo nada, '' muestra vacio.
    $estado = isset($_GET['estado']) ? $_GET['estado'] : '1'; // isset() comprueba si existe el estado, $_GET obtiene el estado seleccionado que pusimos, ? indica verdadero, : indica falso y '1' (Activos) establece el estado predeterminado.

    // VER LOS REGISTROS DE UNA MATERIA PRIMA Y MARCA (si viene vacío se muestra el resumen)
    $materia = isset($_GET['materia']) ? $_GET['materia'] : '';
    $marca = isset($_GET['marca']) ? $_GET['marca'] : '';
    if ($materia != '') { $estado = 'todos'; } // en los registros de una materia prima se ven todos

    // RESUMEN: una fila por materia prima y marca, sumando el stock de los registros activos
    $resumen = [];
    while ($row = mysqli_fetch_assoc($registros)) {
        $clave = $row['materia_prima_id'] . '-' . $row['marca_id'];
        if (!isset($resumen[$clave])) {
            $resumen[$clave] = [
                'materia_prima_id' => $row['materia_prima_id'],
                'marca_id' => $row['marca_id'],
                'nombre_mp' => $row['nombre_mp'],
                'nombre_marca' => $row['nombre_marca'],
                'stock' => 0,
                'fecha_modi' => $row['fecha_modi'],
                'cantidad' => 0,
                'id_inventario' => $row['id_inventario'],
                'baja' => 0
            ];
        }
        if ($row['baja'] == 1) {
            $resumen[$clave]['stock'] += $row['stock_total'];
            $resumen[$clave]['baja'] = 1; // si tiene algún registro activo, está Activo
        }
        $resumen[$clave]['id_inventario'] = $row['id_inventario']; // queda el último registro
        if ($row['fecha_modi'] > $resumen[$clave]['fecha_modi']) {
            $resumen[$clave]['fecha_modi'] = $row['fecha_modi'];
        }
        $resumen[$clave]['cantidad']++;
    }
    mysqli_data_seek($registros, 0); // vuelve al principio para recorrer los registros otra vez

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
    <title>Inventario de Materia Prima - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Inventario de Materia Prima - Panadería M</h2>

            <?php if ($materia == '') { ?>
            
            <!-- Buscar Y Buscar -->
            <div>
                <form method="GET" action="inventario_panel.php">
                    <div class="div-filtros">

                        <!-- Buscar MATERIA PRIMA -->
                        <div>
                            <label for="buscar">Buscar materia prima:</label>
                            <input
                                type="text"
                                name="buscar"
                                id="buscar"
                                placeholder="Buscar materia prima..."
                                value="<?php echo htmlspecialchars($buscar); ?>"
                            >
                        </div>

                        <!-- ESTADO -->
                        <div>
                            <label for="estado">Estado:</label>
                            <select name="estado" id="estado">
                                <option value="1" <?php if($estado == '1') echo 'selected'; ?>>Activos</option>
                                <option value="0" <?php if($estado == '0') echo 'selected'; ?>>Inactivos</option>
                                <option value="todos" <?php if($estado == 'todos') echo 'selected'; ?>>Todos</option>
                            </select>
                        </div>

                        <!-- BOTONES -->
                        <div style="padding-top: 30px;">
                            <button type="submit" class="button">
                                Buscar
                            </button>
                            <a href="inventario_panel.php" class="button button-outline">
                                Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="div-mayor">
                <div class="b1">
                    <a class="button button-outline" href="page1.php">Volver</a>
                </div>
            </div>

        </div>

        <table>
            <thead>
                <tr>
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Stock Total</th>
                    <th>Última Modificación</th>
                    <th>Estado</th>
                    <?php if (puedo('salida_inventario', 'editar')) { ?><th>Acciones</th><?php } ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($resumen as $fila) { ?>
                <?php if (($buscar == '' || stripos($fila['nombre_mp'], $buscar) === 0) && ($estado == 'todos' || $fila['baja'] == $estado)) { ?>
                <tr align="center">
                    <td><strong><?php echo htmlspecialchars($fila['nombre_mp']); ?></strong></td>
                    <td><?php echo htmlspecialchars($fila['nombre_marca']); ?></td>
                    <td><strong style="color:var(--bakery-primary); font-size:1.05rem;"><?php echo $fila['stock']; ?></strong></td>
                    <td><?php echo htmlspecialchars($fila['fecha_modi']); ?></td>
                    <td>
                        <?php if (puedo('inventario', 'editar')) { ?>
                        <select onchange="actualizarBaja('inventario', <?php echo $fila['id_inventario']; ?>, this.value)"
                        style="margin-bottom:0; padding: 4px 8px; font-size:0.85rem;">
                            <option value="1" <?php echo ($fila['baja'] == 1) ? 'selected' : ''; ?>>
                                Activo
                            </option>
                            <option value="0" <?php echo ($fila['baja'] == 0) ? 'selected' : ''; ?>>
                                No Activo
                            </option>
                        </select>
                        <?php } else { echo ($fila['baja'] == 1) ? 'Activo' : 'No Activo'; } ?>
                    </td>
                    <?php if (puedo('salida_inventario', 'editar')) { ?><td><?php if ($fila['baja'] == 1) { ?><a class="button button-outline" style="padding: 5px 12px; margin: 0; font-size: 0.85rem; white-space: nowrap;" href="inventario_salida.php?materia=<?php echo $fila['materia_prima_id']; ?>&marca=<?php echo $fila['marca_id']; ?>">Registrar salida</a><?php } ?></td><?php } ?>
                </tr>
                <?php } ?>
            <?php } ?>
            </tbody>
        </table>

            <?php } else { ?>
            <!-- REGISTROS DE UNA MATERIA PRIMA Y MARCA -->
            <div class="div-mayor">
                <div class="b1">
                    <a class="button button-outline" href="inventario_panel.php">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Ingresos</th>
                    <th>Salidas</th>
                    <th>Stock Total</th>
                    <th>Última Modificación</th>
                    <th>Estado</th>
                    <?php if (puedo('inventario', 'editar')) { ?><th>Acciones</th><?php } ?>
                </tr>
            </thead>
            <tbody>
             <?php while($row_registros = mysqli_fetch_assoc($registros)) { ?>
                <?php
                // COMPROBAR BUSCADOR Y FILTRO
                if (
                    $row_registros['materia_prima_id'] == $materia && $row_registros['marca_id'] == $marca && // muestra solo la materia prima y marca elegidas
                    ($buscar == '' || stripos($row_registros['nombre_mp'], $buscar) === 0) && // == compara si está vacío el campo, || significa "o", stripos() busca el texto, [] accede al elemento del array o contiene lo que pusimos y === 0 comprueba que comience al principio.
                    ($estado == 'todos' || $row_registros['baja'] == $estado) // "todos" comprueba si el estado es "todos", || significa "o", [] accede al elemento del array de la bd y comprueba si el estado $estado coincide con el que elegeimo.
                ) { // Si se cumplen las condiciones, se muestra el registro en la tabla.
                ?>
                <tr align="center">
                    <td><?php echo htmlspecialchars($row_registros['id_inventario']); ?></td>
                    <td><strong><?php echo htmlspecialchars($row_registros['nombre_mp']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['nombre_marca']); ?></td>
                    <td style="color:#2E7D32;">+<?php echo htmlspecialchars($row_registros['cantidad_ingreso_mp']); ?></td>
                    <td style="color:#C62828;">-<?php echo htmlspecialchars($row_registros['cantidad_salida_mp']); ?></td>
                    <td><strong style="color:var(--bakery-primary); font-size:1.05rem;"><?php echo htmlspecialchars($row_registros['stock_total']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['fecha_modi']); ?></td>
                    <td>
                        <?php if (puedo('inventario', 'editar')) { ?>
                        <select onchange="actualizarBaja('inventario', <?php echo $row_registros['id_inventario']; ?>, this.value)"
                        style="margin-bottom:0; padding: 4px 8px; font-size:0.85rem;">
                            <option value="1" <?php echo ($row_registros['baja'] == 1) ? 'selected' : ''; ?>>
                                Activo
                            </option>
                            <option value="0" <?php echo ($row_registros['baja'] == 0) ? 'selected' : ''; ?>>
                                No Activo
                            </option>
                        </select>
                        <?php } else { echo ($row_registros['baja'] == 1) ? 'Activo' : 'No Activo'; } ?>
                    </td>
                    <?php if (puedo('inventario', 'editar')) { ?>
                    <td>
                        <form action="inventario_modi.php" method="post" style="margin:0;">
                            <input type="hidden" name="id_inventario" value="<?php echo $row_registros['id_inventario']; ?>">
                            <button type="submit" class="table-action" title="Editar inventario" aria-label="Editar inventario">
                                <svg width="22px" height="22px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                            </button>
                        </form>
                    </td>
                    <?php } ?>
                </tr>
                <?php } ?>
            <?php } ?>

            </tbody>
        </table>
            <?php } ?>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>