<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");

$proveedor = isset($_GET['proveedor']) ? $_GET['proveedor'] : '';

$registros = mysqli_query($conex, "SELECT id_materia_prima, nombre_mp, materia_prima.marca_id, marca_mp.nombre_marca, proveedor_id, proveedor.nombre, proveedor.apellido, precio
FROM materia_prima
INNER JOIN proveedor ON proveedor.id_proveedor = materia_prima.proveedor_id
INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
WHERE materia_prima.proveedor_id = '$proveedor'
ORDER BY nombre_mp ASC")
or die("Problema en la consulta " . mysqli_error($conex));

// BUSCADOR
$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// NOMBRE DEL PROVEEDOR
$nombre_proveedor = '';

$consulta_proveedor = mysqli_query($conex, "SELECT nombre, apellido FROM proveedor WHERE id_proveedor = '$proveedor'")
or die("Problema en la consulta " . mysqli_error($conex));

if ($row = mysqli_fetch_assoc($consulta_proveedor)) {
    $nombre_proveedor = $row['apellido'] . ' ' . $row['nombre'];
}

mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Panel de Materia Prima - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <?php if ($nombre_proveedor != '') { ?>
                <h2>Materias primas de <?php echo htmlspecialchars($nombre_proveedor); ?></h2>
            <?php } else { ?>
                <h2>Materias primas</h2>
            <?php } ?>

            <!-- Buscar Y Buscar -->
            <div>
                <form method="GET" action="materia_prima_panel.php">
                    <input type="hidden" name="proveedor" value="<?php echo htmlspecialchars($proveedor); ?>">
                    <div class="div-filtros">

                        <div>
                            <label for="buscar">Buscar materia prima:</label>
                            <input
                                type="text"
                                name="buscar"
                                id="buscar"
                                placeholder="Buscar materia prima..."
                                value="<?php echo htmlspecialchars($buscar); ?>"
                            >
                        </div>

                        <!-- BOTONES -->
                        <div style="padding-top: 30px;">
                            <button type="submit" class="button">
                                Buscar
                            </button>
                            <a href="materia_prima_panel.php?proveedor=<?php echo $proveedor; ?>" class="button button-outline">
                                Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="div-mayor">
                <div class="b1">
                    <a class="button" href="materia_prima_alta.php?proveedor=<?php echo htmlspecialchars($proveedor); ?>">Nueva Materia Prima</a>
                    <a class="button" href="marca_panel.php"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M20 13 13 20 4 11V4h7z"/><circle cx="8" cy="8" r="1"/></svg> Marcas</a>
                </div>

                <div class="b1">
                    <a class="button button-outline" href="proveedores_panel.php">Volver</a>
                </div>
            </div>

        </div>

        <table>
            <thead>
                <tr>
                    <th>Materia Prima</th>
                    <th>Marca</th>
                    <th>Precio</th>
                    <th>Proveedor</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row_registros= mysqli_fetch_assoc($registros)) { ?>
                <?php
                // COMPROBAR BUSCADOR Y FILTROS
                if (
                    ($buscar == '' || stripos($row_registros['nombre_mp'], $buscar) === 0)
                ) { // Si se cumplen las condiciones, se muestra el registro en la tabla.
                ?>
                <tr align="center">   
                    <td><strong><?php echo htmlspecialchars($row_registros['nombre_mp']);?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['nombre_marca']);?></td>
                    <td><strong>$<?php echo number_format($row_registros['precio'], 2, ',', '.');?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['apellido'] . ' ' . $row_registros['nombre']);?></td>
                    <td>
                        <form action="materia_prima_modi.php" method="post" style="margin:0;">
                            <input type="hidden" name="id_materia_prima" value="<?php echo $row_registros['id_materia_prima']; ?>">
                            <button type="submit" class="table-action" title="Editar materia prima" aria-label="Editar materia prima">
                                <svg width="22px" height="22px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>