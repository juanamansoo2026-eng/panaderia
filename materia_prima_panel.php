<?php
require_once __DIR__ . '/auth.php';
?>
<?php
require_once("conexion.php");
$registros= mysqli_query($conex,"SELECT id_materia_prima, nombre_mp, materia_prima.marca_id, marca_mp.nombre_marca, proveedor_id, proveedor.nombre, proveedor.apellido, precio
FROM materia_prima
INNER JOIN proveedor ON proveedor.id_proveedor = materia_prima.proveedor_id
INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
order by nombre_mp asc")
or die ("problema en la consulta".mysqli_error($conex));

// LISTAS PARA LOS FILTROS
$marcas = mysqli_query($conex,"SELECT id_marca, nombre_marca FROM marca_mp ORDER BY nombre_marca")
or die ("problema en la consulta".mysqli_error($conex));
$proveedores = mysqli_query($conex,"SELECT id_proveedor, nombre, apellido FROM proveedor ORDER BY apellido")
or die ("problema en la consulta".mysqli_error($conex));

// BUSCADOR Y FILTROS
$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : ''; // texto a buscar, si no viene queda vacío
$marca = isset($_GET['marca']) ? $_GET['marca'] : 'todas'; // marca elegida, si no viene son todas
$proveedor = isset($_GET['proveedor']) ? $_GET['proveedor'] : 'todos'; // proveedor elegido, si no viene son todos

// NOMBRE DEL PROVEEDOR ELEGIDO (para el título cuando se entra desde Proveedores)
$nombre_proveedor = '';
while ($row = mysqli_fetch_assoc($proveedores)) {
    if ($row['id_proveedor'] == $proveedor) {
        $nombre_proveedor = $row['apellido'] . ' ' . $row['nombre'];
    }
}
mysqli_data_seek($proveedores, 0); // vuelve al principio para armar la lista del filtro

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
                    <div class="div-filtros">

                        <!-- Buscar MATERIA PRIMA -->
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

                        <!-- Buscar MARCA -->
                        <div>
                            <label for="marca">Marca:</label>
                            <select name="marca" id="marca">
                                <option value="todas">Todas</option>
                                <?php while ($row = mysqli_fetch_assoc($marcas)) { ?>
                                    <option value="<?php echo $row['id_marca']; ?>" <?php if($marca == $row['id_marca']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($row['nombre_marca']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <!-- Buscar PROVEEDOR -->
                        <div>
                            <label for="proveedor">Proveedor:</label>
                            <select name="proveedor" id="proveedor">
                                <option value="todos">Todos</option>
                                <?php while ($row = mysqli_fetch_assoc($proveedores)) { ?>
                                    <option value="<?php echo $row['id_proveedor']; ?>" <?php if($proveedor == $row['id_proveedor']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($row['apellido'] . ' ' . $row['nombre']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <!-- BOTONES -->
                        <div style="padding-top: 30px;">
                            <button type="submit" class="button">
                                Buscar
                            </button>
                            <a href="materia_prima_panel.php" class="button button-outline">
                                Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="div-mayor">
                <div class="b1">
                    <?php if (puedo('materia_prima', 'editar')) { ?><a class="button" href="materia_prima_alta.php?proveedor=<?php echo htmlspecialchars($proveedor); ?>">Nueva Materia Prima</a><?php } ?>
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
                    <?php if (puedo('materia_prima', 'editar')) { ?><th>Acciones</th><?php } ?>
                </tr>
            </thead>
            <tbody>
            <?php while($row_registros= mysqli_fetch_assoc($registros)) { ?>
                <?php
                // COMPROBAR BUSCADOR Y FILTROS
                if (
                    ($buscar == '' || stripos($row_registros['nombre_mp'], $buscar) !== false) && // stripos() busca el texto en cualquier parte del nombre, sin importar mayúsculas
                    ($marca == 'todas' || $row_registros['marca_id'] == $marca) && // la marca coincide con la elegida
                    ($proveedor == 'todos' || $row_registros['proveedor_id'] == $proveedor) // el proveedor coincide con el elegido
                ) { // Si se cumplen las condiciones, se muestra el registro en la tabla.
                ?>
                <tr>   
                    <td><strong><?php echo htmlspecialchars($row_registros['nombre_mp']);?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['nombre_marca']);?></td>
                    <td><strong>$<?php echo number_format($row_registros['precio'], 2, ',', '.');?></strong></td>
                    <td><?php echo htmlspecialchars($row_registros['apellido'] . ' ' . $row_registros['nombre']);?></td>
                    <?php if (puedo('materia_prima', 'editar')) { ?>
                    <td align="center">
                        <form action="materia_prima_modi.php" method="post">
                            <input type="hidden" name="id_materia_prima" value="<?php echo $row_registros['id_materia_prima'];?>">
                            <input type="image" name="editar" src="img/lapiz2.png" width="22" title="Editar">
                        </form>
                    </td>
                    <?php } ?>
                    <!-- <td align="center">
                        <form action="materia_prima_baja.php" method="post">
                            <input type="hidden" name="id_materia_prima" value="<?php echo $row_registros['id_materia_prima']; ?>">
                            <input type="hidden" name="nombre_mp" value="<?php echo htmlspecialchars($row_registros['nombre_mp']);?>">
                            <input type="image" name="eliminar" src="img/papelera2.png" width="22" title="Eliminar">
                        </form>
                    </td> -->
                </tr>
                <?php } ?>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
