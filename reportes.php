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
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg></div>
                <h3>Resultado por mes</h3>
                <p>Ventas, compras y gastos de cada mes</p>
                <a class="button" href="reporte_resultado.php">Ver reporte</a>
            </div>
            <?php } ?>

            <?php if (puedo('ventas')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="15" r="5"/><path d="M8.5 11 6 3h4l2 5 2-5h4l-2.5 8"/></svg></div>
                <h3>Ranking de clientes</h3>
                <p>Clientes que más compraron</p>
                <a class="button" href="reporte_clientes.php">Ver reporte</a>
            </div>
            <?php } ?>

            <?php if (puedo('ventas')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 3v9h9"/></svg></div>
                <h3>Gráficos de ventas</h3>
                <p>Productos más vendidos y facturación</p>
                <a class="button" href="graficos.php?proceso=ventas">Ver gráficos</a>
            </div>
            <?php } ?>
            <?php if (puedo('compras')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 3v9h9"/></svg></div>
                <h3>Gráficos de compras</h3>
                <p>Compras por proveedor y materia prima</p>
                <a class="button" href="graficos.php?proceso=compras">Ver gráficos</a>
            </div>
            <?php } ?>
            <?php if (puedo('gastos')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 3v9h9"/></svg></div>
                <h3>Gráficos de gastos</h3>
                <p>Gastos por categoría</p>
                <a class="button" href="graficos.php?proceso=gastos">Ver gráficos</a>
            </div>
            <?php } ?>
            <?php if ((puedo('ventas') + puedo('compras') + puedo('gastos')) > 1) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg></div>
                <h3>Ventas, compras y gastos</h3>
                <p>Los tres juntos</p>
                <a class="button" href="graficos.php?proceso=todos">Ver gráficos</a>
            </div>
            <?php } ?>

            <?php if (puedo('inventario')) { ?>
            <div class="dashboard-card">
                <div class="icon-badge"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/></svg></div>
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
