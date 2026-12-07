<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])){

    $id_categoria_gasto = $_REQUEST['id_categoria_gasto'];
    $nombre_categoria = $_REQUEST['nombre_categoria'];

    require_once("conexion.php");
    
    // NO SE PUEDE REPETIR: la misma categoría
    $repetido = mysqli_query($conex, "SELECT id_categoria_gasto FROM categoria_gasto WHERE nombre_categoria = '$nombre_categoria' AND id_categoria_gasto <> '$id_categoria_gasto'");
    if (mysqli_num_rows($repetido) > 0) {
        mysqli_close($conex);
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Dato repetido - Panadería M</title>
            <link rel="stylesheet" href="css/panaderia-moderna.css">
        </head>
        <body>
            <?php include("menu.php"); ?>
            <main class="container form-container resultado-container">
                <h2>No se pudo guardar</h2>
                <div class="mensaje error" role="alert">Esa categoría ya existe.</div>
                <div class="resultado-acciones">
                    <a class="button button-outline" href="javascript:history.back()">Volver al formulario</a>
                </div>
            </main>
            <?php include("footer.php"); ?>
        </body>
        </html>
        <?php
        exit();
    }

    $resultado_modi = mysqli_query($conex,"UPDATE categoria_gasto SET nombre_categoria = '$nombre_categoria' 
    WHERE id_categoria_gasto = $id_categoria_gasto ") 
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    if ($resultado_modi){
        header('location: categoria_gasto_panel.php');
    } else {
        echo 'se produjo un error al modificar';
    }      
    mysqli_close($conex);
}

?>