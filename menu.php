<?php
$scriptDirectory = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$pathSegments = $scriptDirectory === '' ? [] : explode('/', $scriptDirectory);
if (($pathSegments[0] ?? '') === basename(__DIR__)) {
    array_shift($pathSegments);
}
$prefix = str_repeat('../', count($pathSegments));
$username = isset($_SESSION['username']) ? htmlspecialchars((string) $_SESSION['username'], ENT_QUOTES, 'UTF-8') : '';
$role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';

if ($role === '' && isset($_SESSION['username'])) {
    include_once __DIR__ . '/conexion.php';
    $stmt = $conex->prepare(
        "SELECT roles.nombre_rol
         FROM empleados
         INNER JOIN roles ON roles.id_rol = empleados.id_rol
         WHERE empleados.username = ? AND empleados.baja = 1"
    );
    $stmt->bind_param('s', $_SESSION['username']);
    $stmt->execute();
    $stmt->bind_result($roleName);
    if ($stmt->fetch()) {
        $_SESSION['role'] = $roleName;
        $role = (string) $roleName;
    }
    $stmt->close();
}

$role = htmlspecialchars($role, ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?php echo $prefix; ?>css/menu.css?v=20261215">
<nav class="nav-class" aria-label="Navegaci&oacute;n principal">
    <a class="link brand-link" href="<?php echo $prefix; ?>page1.php">
        <img class="logo" src="<?php echo $prefix; ?>img/logo_panaderia.png" alt="Panader&iacute;a M">
        <span>Panader&iacute;a "M"</span>
    </a>
    <!-- MENÚ EN CELULAR: el botón ☰ abre y cierra la lista (sin JavaScript) -->
    <input type="checkbox" id="menu-toggle" class="menu-toggle">
    <label for="menu-toggle" class="menu-boton" title="Menú" aria-label="Abrir menú">&#9776;</label>
    <section class="menu menu-desktop">
        <ul class="ul-links">
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>page1.php">Inicio</a></li>
            <?php if (puedo('ventas')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>ventas_panel.php">Ventas</a></li>
            <?php } ?>
            <?php if (puedo('caja')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>turno_caja_panel.php">Caja</a></li>
            <?php } ?>
            <?php if (puedo('compras')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>pedido_compra_panel.php">Compras</a></li>
            <?php } ?>
            <?php if (puedo('clientes')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>clientes_panel.php">Clientes</a></li>
            <?php } ?>
            <?php if (puedo('productos')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>productos_panel.php">Productos</a></li>
            <?php } ?>
            <?php if (puedo('inventario')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>inventario_panel.php">Inventario</a></li>
            <?php } ?>
            <?php if (puedo('proveedores')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>proveedores_panel.php">Proveedores</a></li>
            <?php } ?>
            <?php if (puedo('gastos')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>gastos_administrativos_panel.php">Gastos</a></li>
            <?php } ?>
            <?php if (puedo('finanzas')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>registros_financieros_panel.php">Capital</a></li>
            <?php } ?>
            <?php if (puedo('empleados')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>empleados_panel.php">Empleados</a></li>
            <?php } ?>
            <?php if (puedo('finanzas') || puedo('ventas') || puedo('inventario') || puedo('compras') || puedo('gastos')) { ?>
            <li class="li-links"><a class="link" href="<?php echo $prefix; ?>reportes.php">Reportes</a></li>
            <?php } ?>
        </ul>
    </section>
    <div class="nav-user">
        <?php if ($username !== ''): ?>
            <div class="nav-user-identity">
                <?php if ($role !== ''): ?><span class="nav-user-role"><span class="nav-user-label">Rol:</span> <?php echo $role; ?></span><?php endif; ?>
                <span class="nav-user-name"><span class="nav-user-label">Usuario:</span> <?php echo $username; ?></span>
            </div>
        <?php endif; ?>
        <!-- AVISOS: número rojo con los avisos sin leer -->
        <a class="link" href="<?php echo $prefix; ?>notificacion_panel.php" title="Avisos">Avisos
            <?php if (!empty($avisos_sin_leer)) { ?><span class="aviso-badge"><?php echo $avisos_sin_leer; ?></span><?php } ?>
        </a>
        <a class="link" href="<?php echo $prefix; ?>cerrar.php">Cerrar Sesi&oacute;n</a>
    </div>
</nav>
<script>
    // SESIÓN EN OTRAS PESTAÑAS: si en otra pestaña se cierra sesión o entra otro usuario, esta vuelve al inicio
    localStorage.setItem('panaderia_usuario', '<?php echo $username; ?>');
    window.addEventListener('storage', function (e) {
        if (e.key == 'panaderia_usuario' && e.newValue != '<?php echo $username; ?>') {
            location.href = '<?php echo $prefix; ?>page1.php';
        }
    });
</script>
