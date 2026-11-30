<?php
require_once __DIR__ . '/auth.php';
// LAS COMPRAS NO SE MODIFICAN (cambiarían el stock y la caja): se anulan y se cargan de nuevo
header('location: pedido_compra_detalle.php?id_pedido_compra=' . $_REQUEST['id_pedido_compra']);
?>
