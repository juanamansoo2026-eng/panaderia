<?php
require_once __DIR__ . '/auth.php';
?>
<?php
    $fecha_actual = date('Y-m-d');
    require_once("conexion.php");

    // CONSULTA INICIAL
    $registros = mysqli_query($conex, "SELECT *
    FROM proveedor
    ORDER BY baja DESC, id_proveedor ASC")
    or die("Problema en la consulta " . mysqli_error($conex));

    // FILTROS
    $buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
    $provincia = isset($_GET['provincia']) ? trim($_GET['provincia']) : '';
    $estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';
    $materia = isset($_GET['materia']) ? trim($_GET['materia']) : '';

    // MATERIAS PRIMAS DE CADA PROVEEDOR (para buscar proveedores por lo que venden)
    $materias = [];
    $consulta_materias = mysqli_query($conex, "SELECT proveedor_id, nombre_mp FROM materia_prima")
    or die("Problema en la consulta " . mysqli_error($conex));
    while ($row_materia = mysqli_fetch_assoc($consulta_materias)) {
        $id = $row_materia['proveedor_id'];
        $materias[$id] = (isset($materias[$id]) ? $materias[$id] : '') . ' ' . $row_materia['nombre_mp'];
    }

    // OBTENER PROVINCIAS
    $sql_provincias = "SELECT DISTINCT provincia
    FROM proveedor
    WHERE provincia IS NOT NULL AND provincia != ''
    ORDER BY provincia ASC";

    $provincias = mysqli_query($conex, $sql_provincias)
    or die("Problema al consultar provincias: " . mysqli_error($conex));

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
    <title>Panel de Proveedores - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Lista de Proveedores - Panadería M</h2>

            <!-- DIV DE FILTROS -->
            <div>
                <form method="GET" action="proveedores_panel.php">
                    <div class="div-filtros">

                        <!-- Buscar PROVEEDOR -->
                        <div>
                            <label for="buscar">Buscar proveedor:</label>
                            <input
                                type="text"
                                name="buscar"
                                id="buscar"
                                placeholder="Nombre, apellido o cuil..."
                                value="<?php echo htmlspecialchars($buscar); ?>"
                            >
                        </div>

                        <!-- Buscar MATERIA PRIMA -->
                        <div>
                            <label for="materia">Materia prima:</label>
                            <input
                                type="text"
                                name="materia"
                                id="materia"
                                placeholder="Ej: harina"
                                value="<?php echo htmlspecialchars($materia); ?>"
                            >
                        </div>

                        <!-- Buscar POR PROVINCIA -->
                        <div>
                            <label for="provincia">Provincia:</label>
                            <select name="provincia" id="provincia">
                                <option value="">
                                    Todas las provincias
                                </option>
                                <?php while($row_provincia = mysqli_fetch_assoc($provincias)) { ?>

                                    <option
                                        value="<?php echo htmlspecialchars($row_provincia['provincia']); ?>"
                                        <?php if($provincia == $row_provincia['provincia']) echo 'selected'; ?>
                                    >
                                        <?php echo htmlspecialchars($row_provincia['provincia']); ?>
                                    </option>

                                <?php } ?>
                            </select>
                        </div>

                        <!-- Buscar ESTADO -->
                        <div>
                            <label for="estado">Estado:</label>
                            <select name="estado" id="estado">
                                <option value="todos" <?php if($estado == 'todos') echo 'selected'; ?>>
                                    Todos
                                </option>
                                <option value="1" <?php if($estado == '1') echo 'selected'; ?>>
                                    Activos
                                </option>
                                <option value="0" <?php if($estado == '0') echo 'selected'; ?>>
                                    Inactivos
                                </option>
                            </select>
                        </div>

                        <!-- BOTONES -->
                        <div style="padding-top: 30px;">
                            <button type="submit" class="button">
                                Buscar
                            </button>
                            <a href="proveedores_panel.php" class="button button-outline">
                                Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="div-mayor">
                <div class="b1">
                    <?php if (puedo('proveedores', 'editar')) { ?><a class="button" href="proveedores_alta.php">Nuevo Proveedor</a><?php } ?>
                    <a class="button" href="pedido_compra_panel.php"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4m-9 4v10"/></svg> Compras</a>
                </div>

                <div class="b1">
                    <a class="button button-outline" href="page1.php">Volver</a>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Proveedor</th>
                    <th>Teléfono</th>
                    <th>Provincia - Localidad</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
             <?php while($row_registros = mysqli_fetch_assoc($registros)) { ?>
                <?php
                // COMPROBAR LOS FILTROS
                if (
                    ($buscar == '' ||
                    stripos($row_registros['nombre'], $buscar) === 0 ||
                    stripos($row_registros['apellido'], $buscar) === 0 ||
                    stripos($row_registros['cuil'], $buscar) === 0 ||
                    stripos($row_registros['nombre'] . ' ' . $row_registros['apellido'], $buscar) === 0) &&
                    ($provincia == '' || $row_registros['provincia'] == $provincia) &&
                    ($materia == '' || (isset($materias[$row_registros['id_proveedor']]) && stripos($materias[$row_registros['id_proveedor']], $materia) !== false)) &&
                    ($estado == 'todos' || $row_registros['baja'] == $estado)
                ) {
                ?>
                <tr align="center">
                    <td>
                        <strong><?php echo htmlspecialchars($row_registros['apellido'] . ' ' . $row_registros['nombre']); ?></strong>
                    </td>
                    <td><?php echo htmlspecialchars($row_registros['telefono']); ?></td>
                    <td><?php echo htmlspecialchars($row_registros['provincia']); ?></td>
                    <td>
                        <?php if (puedo('proveedores', 'editar')) { ?>
                        <select onchange="actualizarBaja('proveedor', <?php echo $row_registros['id_proveedor']; ?>, this.value)"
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
                    <td>
                        <div style="display:flex; gap:6px; justify-content:center;">
                        <a class="button button-outline" style="padding: 5px 12px; margin: 0; font-size: 0.85rem; white-space: nowrap;" href="materia_prima_panel.php?proveedor=<?php echo $row_registros['id_proveedor']; ?>">Ver materias primas</a>
                        <?php if (puedo('proveedores', 'editar')) { ?>
                        <form action="proveedores_modi.php" method="post" style="margin:0;">
                            <input type="hidden" name="id_proveedor" value="<?php echo $row_registros['id_proveedor']; ?>">
                            <button type="submit" class="table-action" title="Editar proveedor" aria-label="Editar proveedor">
                                <svg width="22px" height="22px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                            </button>
                        </form>
                        <?php } ?>
                        </div>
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