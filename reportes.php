<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Reportes - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="container" style="max-width: 1000px; text-align: center;">
        <h2>Reportes</h2>

        <div class="dashboard-grid">
            <?php if (puedo('finanzas')) { ?>
            <div class="dashboard-card">
                <h3>Resultado por mes</h3>
                <p>Ventas, compras y gastos de cada mes</p>
                <a class="button" href="reporte_resultado.php">Ver reporte</a>
            </div>
            <?php } ?>

            <?php if (puedo('ventas')) { ?>
            <div class="dashboard-card">
                <h3>Ranking de clientes</h3>
                <p>Clientes que más compraron, por caja y forma de pago</p>
                <a class="button" href="reporte_clientes.php">Ver reporte</a>
            </div>
            <?php } ?>

            <?php if (puedo('ventas') || puedo('compras') || puedo('gastos')) { ?>
            <div class="dashboard-card">
                <h3>Gráficos</h3>
                <p>Ventas, compras y gastos, por separado o los tres juntos</p>
                <a class="button" href="graficos.php">Ver gráficos</a>
            </div>
            <?php } ?>

            <?php if (puedo('inventario')) { ?>
            <div class="dashboard-card">
                <h3>Stock valorizado</h3>
                <p>Stock actual con el precio de la última compra</p>
                <a class="button" href="reporte_stock.php">Ver reporte</a>
            </div>
            <?php } ?>
        </div>

        <div class="div-mayor">
            <div class="b1">
                <a class="button button-outline" href="page1.php">Volver</a>
            </div>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
