<?php
require_once __DIR__ . '/auth.php';
// 07/12: las compras se pagan directo del capital; ya no hay presupuesto de compras
header('location: pedido_compra_panel.php');
exit();
