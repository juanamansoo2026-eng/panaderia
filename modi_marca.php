<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])){

    $id_marca = $_REQUEST['id_marca'];
    $nombre_marca = $_REQUEST['nombre_marca'];

    require_once("conexion.php");
    
    // NO SE PUEDE REPETIR: la misma marca
    $repetido = mysqli_query($conex, "SELECT id_marca FROM marca_mp WHERE nombre_marca = '$nombre_marca' AND id_marca <> '$id_marca'");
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
                <div class="mensaje error" role="alert">Esa marca ya existe.</div>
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

    $resultado_modi = mysqli_query($conex,"UPDATE marca_mp SET nombre_marca = '$nombre_marca' 
    WHERE id_marca = $id_marca ") 
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    if ($resultado_modi){
        header('location: marca_panel.php');
    } else {
        echo 'se produjo un error al modificar';
    }      
    mysqli_close($conex);
}

?>