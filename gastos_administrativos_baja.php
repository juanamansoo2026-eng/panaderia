<?php
require_once __DIR__ . '/auth.php';
// LOS GASTOS NO SE MODIFICAN NI SE DAN DE BAJA: solo se anulan (gastos_administrativos_anular.php)
header('location: gastos_administrativos_panel.php');
?>
