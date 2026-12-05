<?php
require_once __DIR__ . '/auth.php';
?>
<?php 
    $fecha_actual = date('Y-m-d');

    require_once("conexion.php");

    // FILTROS
    $buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
    $estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';
    $rol = isset($_GET['rol']) ? trim($_GET['rol']) : '';

    // CONSULTA INICIAL
    $registros = mysqli_query($conex, "SELECT empleados.*, roles.nombre_rol
    FROM empleados
    INNER JOIN roles ON roles.id_rol = empleados.id_rol
    ORDER BY empleados.baja DESC, empleados.id_empleado ASC")
    or die("Problema en la consulta: " . mysqli_error($conex));

    // CONSULTAR ROLES
    $roles = mysqli_query($conex, "SELECT id_rol, nombre_rol FROM roles ORDER BY nombre_rol ASC")
    or die("Problema al consultar roles: " . mysqli_error($conex));

    mysqli_close($conex);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css?v=4">
    <title>Panel de Empleados - Panadería M</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="actualizar_baja.js"></script>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Lista de Empleados - Panadería M</h2>

            <!-- DIV DE FILTROS -->
            <div>
                <form method="GET" action="empleados_panel.php">
                    <div class="div-filtros">
                        <!-- Buscar EMPLEADO -->
                        <div>
                            <label for="buscar">Buscar empleado:</label>
                            <input type="text" name="buscar" id="buscar" placeholder="Nombre, apellido o usuario..." value="<?php echo htmlspecialchars($buscar); ?>">
                        </div>
                        <!-- Buscar ROL -->
                        <div>
                            <label for="rol">Rol:</label>
                            <select name="rol" id="rol">
                                <option value="">Todos los roles</option>
                                <?php while ($row_rol = mysqli_fetch_assoc($roles)) { ?>
                                    <option value="<?php echo htmlspecialchars($row_rol['nombre_rol']); ?>" <?php if($rol == $row_rol['nombre_rol']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($row_rol['nombre_rol']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <!-- Buscar ESTADO -->
                        <div>
                            <label for="estado">Estado:</label>
                            <select name="estado" id="estado">
                                <option value="todos" <?php if($estado == 'todos') echo 'selected'; ?>>Todos</option>
                                <option value="1" <?php if($estado == '1') echo 'selected'; ?>>Activos</option>
                                <option value="0" <?php if($estado == '0') echo 'selected'; ?>>Inactivos</option>
                            </select>
                        </div>
                        <!-- BOTONES -->
                        <div style="padding-top: 30px;">
                            <button type="submit" class="button">Buscar</button>
                            <a href="empleados_panel.php" class="button button-outline">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="div-mayor">
                <div class="b1">
                    <a class="button" href="alta_empleados.php">Nuevo Empleado</a>        
                </div>

                <div class="b1">
                    <a class="button button-outline" href="page1.php">Volver</a>
                </div>
            </div>
        </div>

        <table class="tabla-empleados">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuario</th>
                    <th>DNI</th>
                    <th>Nombre</th>
                    <th>Apellido</th>
                    <th>Teléfono</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Fecha Modificación</th>
                    <th>Fecha Baja</th>
                    <th>Activo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row_registros = mysqli_fetch_assoc($registros)) { ?>
                <?php
                // COMPROBAR BUSCADOR Y FILTROS
                if (
                    ($buscar == '' || stripos($row_registros['nombre'], $buscar) === 0 || stripos($row_registros['apellido'], $buscar) === 0 || stripos($row_registros['username'], $buscar) === 0 || stripos($row_registros['nombre'].' '.$row_registros['apellido'], $buscar) === 0) &&
                    ($estado == 'todos' || $row_registros['baja'] == $estado) &&
                    ($rol == '' || $row_registros['nombre_rol'] == $rol)
                ) {
                ?>
                <tr>
                    <td data-label="ID"><?php echo htmlspecialchars($row_registros['id_empleado']); ?></td>
                    <td data-label="Usuario"><strong><?php echo htmlspecialchars($row_registros['username']); ?></strong></td>
                    <td data-label="DNI"><?php echo htmlspecialchars($row_registros['dni']); ?></td>
                    <td data-label="Nombre"><?php echo htmlspecialchars($row_registros['nombre']); ?></td>
                    <td data-label="Apellido"><?php echo htmlspecialchars($row_registros['apellido']); ?></td>
                    <td data-label="Teléfono"><?php echo htmlspecialchars($row_registros['telefono']); ?></td>
                    <td data-label="Email"><?php echo htmlspecialchars($row_registros['email']); ?></td>
                    <td data-label="Rol"><span style="font-weight:600; color:var(--bakery-primary);"><?php echo htmlspecialchars($row_registros['nombre_rol']); ?></span></td>
                    <td data-label="Fecha Modificación"><?php echo ($row_registros['fecha_modi'] == '' || $row_registros['fecha_modi'] == '0000-00-00') ? '-' : $row_registros['fecha_modi']; ?></td>
                    <td data-label="Fecha Baja"><?php echo ($row_registros['fecha_baja'] == '' || $row_registros['fecha_baja'] == '0000-00-00') ? '-' : $row_registros['fecha_baja']; ?></td>
                    <td data-label="Activo">
                        <select onchange="actualizarBaja('empleado', <?php echo $row_registros['id_empleado']; ?>, this.value)"
                        class="select-estado">
                            <option value="1" <?php echo ($row_registros['baja'] == 1) ? 'selected' : ''; ?>>Activo</option>
                            <option value="0" <?php echo ($row_registros['baja'] == 0) ? 'selected' : ''; ?>>No Activo</option>
                        </select>
                    </td>
                    <td data-label="Acciones">
                        <div class="acciones">
                        <form action="empleados_modi.php" method="post" style="margin:0;">
                            <input type="hidden" name="id_empleado" value="<?php echo $row_registros['id_empleado']; ?>">
                            <button type="submit" class="table-action" title="Editar empleado" aria-label="Editar empleado">
                                <svg width="22px" height="22px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                            </button>
                        </form>
                        <?php if ($row_registros['baja'] == 1) { // clave solo para usuarios activos ?>
                        <form action="empleados_clave.php" method="post" style="margin:0;">
                            <input type="hidden" name="id_empleado" value="<?php echo $row_registros['id_empleado']; ?>">
                            <button type="submit" class="table-action" title="Restablecer clave" aria-label="Restablecer clave">
                                <svg width="22px" height="22px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="7.5" cy="15.5" r="4.5"></circle>
                                    <path d="M10.7 12.3 21 2M16 7l3 3M18 5l2 2"></path>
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