<?php
require_once __DIR__ . '/auth.php';
// LAS VENTAS NO SE BORRAN: se anulan
header('location: ventas_anular.php?id_venta=' . $_REQUEST['id_venta']);
?>
