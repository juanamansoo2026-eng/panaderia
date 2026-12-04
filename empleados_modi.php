<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
$row_registro = null;
if (isset($_POST['id_empleado'])) {
    $id_empleado = $_POST['id_empleado'];
    $registro = mysqli_query($conex, "SELECT empleados.*, roles.nombre_rol
    FROM empleados
    INNER JOIN roles ON roles.id_rol = empleados.id_rol
    WHERE id_empleado = '$id_empleado'")
    or die("problema en la consulta" . mysqli_error($conex));
    $row_registro = mysqli_fetch_assoc($registro);
}
if (!$row_registro) {
    header("Location: empleados_panel.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Usuario - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 500px">
        <h2>Modificar Usuario - Panadería M</h2>
        <p>Se puede modificar el rol y el correo. La fecha de última modificación se actualiza sola.</p>
        <form action="modificar_emple.php" method="post" autocomplete="off">
            <label>ID Empleado:</label>
            <input style="background: #e0e0e0;" type="text" name="id_empleado" value="<?php echo $row_registro['id_empleado']; ?>" readonly>

            <label>DNI:</label>
            <input style="background: #e0e0e0;" type="text" value="<?php echo htmlspecialchars($row_registro['dni']); ?>" readonly>

            <label>Apellido:</label>
            <input style="background: #e0e0e0;" type="text" value="<?php echo htmlspecialchars($row_registro['apellido']); ?>" readonly>

            <label>Nombre:</label>
            <input style="background: #e0e0e0;" type="text" value="<?php echo htmlspecialchars($row_registro['nombre']); ?>" readonly>

            <label>Usuario:</label>
            <input style="background: #e0e0e0;" type="text" value="<?php echo htmlspecialchars($row_registro['username']); ?>" readonly>

            <label for="id_rol">Rol (acceso al sistema):</label>
            <?php if ($row_registro['username'] === $_SESSION['username']) { ?>
                <!-- El usuario logueado no puede cambiarse su propio rol (para no quedarse sin acceso) -->
                <input style="background: #e0e0e0;" type="text" value="<?php echo htmlspecialchars($row_registro['nombre_rol']); ?>" readonly>
                <small>No podés cambiar tu propio rol. Pedile a otro Administrador.</small>
            <?php } else { ?>
                <select name="id_rol" id="id_rol" required>
                    <?php
                    $resultado_roles = mysqli_query($conex, "SELECT id_rol, nombre_rol FROM roles WHERE baja_rol = 0");
                    while ($rol = mysqli_fetch_assoc($resultado_roles)) { ?>
                        <option value="<?php echo $rol['id_rol']; ?>" <?php echo ($rol['id_rol'] == $row_registro['id_rol']) ? 'selected' : ''; ?>><?php echo $rol['nombre_rol']; ?></option>
                    <?php } ?>
                </select>
            <?php } ?>

            <label>Activo:</label>
            <input style="background: #e0e0e0;" type="text" value="<?php echo ($row_registro['baja'] == 1) ? 'Sí' : 'No'; ?>" readonly>

            <!-- Correo (editable) -->
            <label>Correo:</label>
            <input type="email" name="email" maxlength="50" value="<?php echo htmlspecialchars($row_registro['email']); ?>" required>

            <label>Fecha Alta:</label>
            <input style="background: #e0e0e0;" type="text" value="<?php echo date('d/m/Y', strtotime($row_registro['fecha_alta'])); ?>" readonly>

            <label>Fecha Última Modificación:</label>
            <input style="background: #e0e0e0;" type="text" value="<?php echo empty($row_registro['fecha_modi']) ? '' : date('d/m/Y', strtotime($row_registro['fecha_modi'])); ?>" readonly>
            
            <label>Fecha Baja:</label>
            <input style="background: #e0e0e0;" type="text" value="<?php echo empty($row_registro['fecha_baja']) ? '' : date('d/m/Y', strtotime($row_registro['fecha_baja'])); ?>" readonly>

            <div style="text-align: center; margin-top: 20px;">
                <button type="submit" name="Guardar"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>Guardar Cambios</button>
                <a class="button button-outline" href="empleados_panel.php">Cancelar</a>
            </div>
        </form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>