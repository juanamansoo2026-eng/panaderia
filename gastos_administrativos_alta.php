<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alta Gastos Administrativos - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px">
        <h2 style="text-align: center">Alta Gastos Administrativos - Panadería M</h2>
        <?php
            include_once ('conexion.php');
            // CAJA ABIERTA Y USUARIO LOGUEADO
            $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno FROM turno_caja WHERE estado = 'ABIERTO' ORDER BY id_turno DESC LIMIT 1"));
            $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
            $empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));
        ?>
        <?php if (!$caja) { ?>
            <p style="text-align: center">No hay caja abierta. Abrí la caja para cargar gastos.</p>
            <div class="resultado-acciones"><a class="button" href="turno_caja_panel.php">Ir a Caja</a></div>
        <?php } else { ?>
        <form action="alta_gastos_administrativos.php" method="post" autocomplete="off" required>
            
            <label>Descripcion:</label>
            <input type="text" name="descripcion" maxlength="100" required>
            <br>

            <label>Categoría:</label>
            <select name="categoria_gasto_id" required>
                <?php
                    include_once ('conexion.php'); 
                    $resultado = mysqli_query($conex,"SELECT id_categoria_gasto, nombre_categoria FROM categoria_gasto GROUP BY nombre_categoria"); 
                ?>
                <option value="">Seleccione..</option>
                <?php
                    while ($row = mysqli_fetch_assoc($resultado)) { ?> 
                        <option value="<?php echo $row['id_categoria_gasto'];?>"> <?php echo $row['nombre_categoria'];?></option> 
                <?php } ?>
            </select>
            <br>

            <label>Monto:</label>
            <input type="number" step="0.01" min="0.01" name="monto" required>
            <br>

            <label>Caja:</label>
            <input type="text" value="N° <?php echo $caja['id_turno']; ?>" readonly style="background:#F0E6D8;">
            <br>

            <label>Empleado:</label>
            <input type="text" value="<?php echo $empleado['nombre'] . ' ' . $empleado['apellido']; ?>" readonly style="background:#F0E6D8;">
            <br>

            <label>Fecha Pago:</label>
            <input type="text" value="<?php echo date('d/m/Y H:i'); ?>" readonly style="background:#F0E6D8;">
            <br>

            <div style="text-align: center; margin-top: 20px;">
                <button type="submit" name="enviar"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>Guardar</button>
                <a class="button button-outline" href="gastos_administrativos_panel.php">Cancelar</a>
            </div>        
        </form>
        <?php } ?>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>