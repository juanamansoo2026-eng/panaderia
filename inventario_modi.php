<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$fecha_actual = date('Y-m-d');
if (isset($_REQUEST['id_inventario'])) {
    $id_inventario = $_REQUEST['id_inventario'];
    require_once("conexion.php");
    $registro= mysqli_query($conex, "SELECT id_inventario, materia_prima_id, nombre_mp, inventario.marca_id, marca_mp.nombre_marca, cantidad_ingreso_mp, cantidad_salida_mp, stock_total, fecha_modi
    FROM inventario
    INNER JOIN materia_prima ON materia_prima.id_materia_prima = inventario.materia_prima_id
    INNER JOIN marca_mp ON marca_mp.id_marca = inventario.marca_id
    WHERE id_inventario = $id_inventario")
    or die ("problema en la consulta".mysqli_error($conex));
    if ($registro) {
        $row_registro= mysqli_fetch_assoc($registro);
    } else {
        echo 'error en la conexion';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Modificar Inventario - Panadería M</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function actualizarStock() {
            var stockInicial = parseInt('<?php echo $row_registro['stock_total']; ?>') || 0;
            var ingreso = parseInt(document.getElementsByName('cant_ingreso')[0].value) || 0;
            var salida = parseInt(document.getElementsByName('cant_salida')[0].value) || 0;
            var stockTotal = stockInicial + ingreso - salida;
            document.getElementsByName('stock_total')[0].value = stockTotal;
        }

        window.onload = function() {
            document.getElementsByName('cant_ingreso')[0].addEventListener('input', actualizarStock);
            document.getElementsByName('cant_salida')[0].addEventListener('input', actualizarStock);
        };
    </script>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="container" style="max-width: 650px;">
        <h2 style="text-align: center;">Modificar Inventario - Panadería M</h2>
        <form action="modi_inventario.php" method="post" autocomplete="off">
            <label>ID Inventario:</label>
            <input style="background:#F0E6D8;" type="text" name="id_inventario" value="<?php echo htmlspecialchars($row_registro['id_inventario']);?>" readonly>

            <label>Materia Prima:</label>
            <select name="nombre_mp" required>
                <?php
                    include_once('conexion.php'); 
                    $resultado = mysqli_query($conex, "SELECT id_materia_prima, nombre_mp, nombre_marca FROM materia_prima
                    INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
                    ORDER BY nombre_mp, nombre_marca"); 
                    while ($row = mysqli_fetch_assoc($resultado)) {?> 
                        <option value="<?php echo $row['id_materia_prima'];?>" <?php if($row['id_materia_prima'] == $row_registro['materia_prima_id']){ echo 'selected';} ?>> <?php echo htmlspecialchars($row['nombre_mp'] . ' - ' . $row['nombre_marca']);?> </option> 
                    <?php }
                    mysqli_close($conex);
                ?>
            </select>


            <!-- EL INGRESO LO HACEN SOLO LAS COMPRAS -->
            <input type="hidden" name="cant_ingreso" value="0">

            <label>Cantidad de Salida (-):</label>
            <input type="number" step="1" min="0" name="cant_salida" value="0" required>

            <label>Stock Total Resultante:</label>
            <input type="number" step="1" name="stock_total" value="<?php echo htmlspecialchars($row_registro['stock_total']);?>" readonly style="background:#F0E6D8; font-weight:bold; color:var(--bakery-primary);">

            <label>Fecha Modificación:</label>
            <input type="date" name="fecha_modi" value="<?php echo $fecha_actual; ?>" readonly style="background:#F0E6D8;">

            <div style="text-align: center; margin-top: 20px;">
                <button type="submit" name="enviar"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>Guardar Cambios</button>
                <a class="button button-outline" href="inventario_panel.php">Cancelar</a>
            </div>
        </form>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>