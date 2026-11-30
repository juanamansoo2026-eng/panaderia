<?php
require_once __DIR__ . '/auth.php';
// LAS COMPRAS NO SE BORRAN: se anulan
header('location: pedido_compra_anular.php?id_pedido_compra=' . $_REQUEST['id_pedido_compra']);
?>
