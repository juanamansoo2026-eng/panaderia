<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])){

    $id_materia_prima = $_REQUEST['id_materia_prima'];
    $nombre = $_REQUEST['nombre_mp'];
    $marca = $_REQUEST['marca'];
    $apellido_prov = $_REQUEST['apellido'];
    $precio=$_REQUEST['precio'];

    require_once("conexion.php");
    
    // NO SE PUEDE REPETIR: la misma materia prima y marca en el mismo proveedor
    $repetido = mysqli_query($conex, "SELECT id_materia_prima FROM materia_prima WHERE proveedor_id = '$apellido_prov' AND nombre_mp = '$nombre' AND marca_id = '$marca' AND id_materia_prima <> '$id_materia_prima'");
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
                <div class="mensaje error" role="alert">Ese proveedor ya tiene esa materia prima con esa marca.</div>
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

    $resultado_modi = mysqli_query($conex,"UPDATE materia_prima SET nombre_mp = '$nombre', proveedor_id = '$apellido_prov', marca_id = '$marca', precio = '$precio'
    WHERE id_materia_prima = $id_materia_prima") 
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    if ($resultado_modi){
        header('location: materia_prima_panel.php');
    } else {
        echo 'se produjo un error al modificar';
    }      
    mysqli_close($conex);
}

?>