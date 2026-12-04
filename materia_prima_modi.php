<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['id_materia_prima'])) {
    $id_materia_prima = $_REQUEST['id_materia_prima'];
    require_once("conexion.php"); //conexion a la bd

    $registro = mysqli_query($conex, "SELECT id_materia_prima, nombre_mp, marca_id, nombre_marca, proveedor_id, proveedor.nombre, proveedor.apellido, precio
    FROM materia_prima
    INNER JOIN proveedor ON proveedor.id_proveedor = materia_prima.proveedor_id
    INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
    WHERE id_materia_prima = $id_materia_prima")
    or die("Problema en la consulta " . mysqli_error($conex));    
    
    if ($registro) {
        $row_registro= mysqli_fetch_assoc($registro); //carga cada columna/campo como id, nombre, etc, lo guardad aca
    } else {
        echo 'error en la conexion';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Materia Prima - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style= "width: 500px">
    <h2>Modificar Materia Prima - Panadería M</h2>
    <form action="modi_materia_prima.php" method="post" autocomplete="off">
        <label>ID Materia Prima:</label>
        <input style="background:silver;" type="text" name="id_materia_prima" value="<?php echo $row_registro['id_materia_prima'];?>" readonly>
        <br>

        <label>Proveedor:</label>
        <input style="background:silver;" type="text" value="<?php echo htmlspecialchars($row_registro['apellido'] . ' ' . $row_registro['nombre']); ?>" readonly>
        <br>

        <label>Nombre de la Materia Prima:</label>
        <input type="text" name="nombre_mp" maxlength="50" value="<?php echo $row_registro['nombre_mp']; ?>" required>
        <br>

        <label>Marca:</label>
        <select name="marca" required>
                <?php
                    include_once ('conexion.php'); 
                    $resultado = mysqli_query($conex,"SELECT id_marca, nombre_marca FROM marca_mp");
                    while ($row= mysqli_fetch_assoc($resultado)) { ?> 
                        <option value="<?php echo $row['id_marca'];?>" <?php if($row['id_marca'] == $row_registro['marca_id']){ echo 'selected';} ?>> <?php echo $row['nombre_marca'];?> </option> 
                    <?php
                    }
                ?>
            </select>
        <br>

        <label>Precio:</label>
        <input type="number" step="0.01" name="precio" value="<?php echo $row_registro['precio']; ?>" required>
        <br>
        
        <div style="text-align: center; margin-top: 20px;">
            <button type="submit" name="enviar"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>Guardar</button>
            <a class="button button-outline" href="materia_prima_panel.php?proveedor=<?php echo $row_registro['proveedor_id']; ?>">Cancelar</a>        
        </div>

    </form>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>