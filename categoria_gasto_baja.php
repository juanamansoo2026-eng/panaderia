<?php
require_once __DIR__ . '/auth.php';
// LAS CATEGORÍAS NO SE BORRAN (la tabla no tiene baja y borrar arrastra sus gastos)
header('location: categoria_gasto_panel.php');
?>
