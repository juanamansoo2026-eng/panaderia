<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])) { 
    $apellido_prov=$_REQUEST['apellido'];
    $nombre=$_REQUEST['nombre_mp']; 
    $marca=$_REQUEST['marca'];
    $precio=$_REQUEST['precio'];
    

    require_once("conexion.php"); 
    mysqli_query($conex,"SET NAMES 'UTF8'");
    $resultado_alta= mysqli_query($conex,"INSERT INTO materia_prima (proveedor_id, nombre_mp, marca_id, precio) 
    VALUE ('$apellido_prov','$nombre','$marca','$precio')");

    if ($resultado_alta) { // si se grabó, vuelve al listado de materias primas del proveedor
        mysqli_close($conex);
        header('location: materia_prima_panel.php?proveedor=' . $apellido_prov);
        exit();
    } else {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error al guardar la Materia Prima - Panadería M</title>
            <link rel="stylesheet" href="css/panaderia-moderna.css">
        </head>
        <body>
            <?php include("menu.php"); ?>
            <main class="container form-container resultado-container">
                <h2>No se pudo registrar la materia prima</h2>
                <div class="mensaje error" role="alert">Ocurrió un error. Revisá los datos e intentá de nuevo.</div>
                <div class="resultado-acciones">
                    <a class="button button-outline" href="materia_prima_alta.php?proveedor=<?php echo htmlspecialchars($apellido_prov); ?>">Volver al formulario</a>
                </div>
            </main>
            <?php include("footer.php"); ?>
        </body>
        </html>
        <?php
    }
    mysqli_close($conex);
}

?>
