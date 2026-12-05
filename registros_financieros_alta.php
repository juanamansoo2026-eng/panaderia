<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar Dinero - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px">
        <h2 style="text-align: center">Ingresar Dinero - Panadería M</h2>
        <p style="text-align: center">Se suma directo al capital total, sin pasar por la caja.</p>
        <form action="alta_registros_financieros.php" method="post" autocomplete="off">
            <label>Monto:</label>
            <input type="number" step="0.01" min="0.01" name="monto" required>

            <label>Tipo:</label>
            <select name="tipo_aporte" id="tipo_aporte" onchange="document.getElementById('descripcion').required = (this.value == 'Otro');" required>
                <option value="Aporte del dueño">Aporte del dueño</option>
                <option value="Préstamo">Préstamo</option>
                <option value="Otro">Otro</option>
            </select>

            <label>Detalle:</label>
            <input type="text" name="descripcion" id="descripcion" maxlength="80">

            <div style="text-align: center; margin-top: 20px;">
                <button type="submit" name="enviar"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>Grabar</button>
                <a class="button button-outline" href="registros_financieros_panel.php">Cancelar</a>
            </div>
        </form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
