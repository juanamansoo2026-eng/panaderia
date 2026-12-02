<?php
require_once __DIR__ . '/auth.php';
// LAS MARCAS NO SE BORRAN (la tabla no tiene baja y borrar arrastra materias primas, compras e inventario)
header('location: marca_panel.php');
?>
