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
    <style>
        .celda-buscador { position: relative; margin-bottom: 15px; }
        .sugerencias { display: none; position: absolute; left: 0; right: 0; top: 100%; z-index: 20; background: #fff; border: 1px solid #D9B99B; border-radius: 4px; box-shadow: 0 2px 6px rgba(0,0,0,0.12); max-height: 240px; overflow-y: auto; }
        .sugerencias div { padding: 8px 12px; cursor: pointer; }
        .sugerencias div:hover, .sugerencias div.activa { background: #FDE8D6; }
        .sugerencias .sin-resultados { color: #888; cursor: default; }
    </style>
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px">
        <h2 style="text-align: center">Alta Gastos Administrativos - Panadería M</h2>
        <?php
            include_once ('conexion.php');
            // USUARIO LOGUEADO
            $usuario = mysqli_real_escape_string($conex, $_SESSION['username']);
            $empleado = mysqli_fetch_assoc(mysqli_query($conex, "SELECT nombre, apellido FROM empleados WHERE username = '$usuario'"));

            // CAPITAL TOTAL (de ahí sale la plata del gasto)
            $capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
                IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) - IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total
                FROM registros_financieros"));
        ?>
        <p style="text-align: center">Disponible en Capital: <b>$<?php echo number_format($capital['total'], 2, ',', '.'); ?></b></p>
        <form action="alta_gastos_administrativos.php" method="post" autocomplete="off" id="formGasto">

            <!-- BUSCADOR DE CATEGORÍAS: el select queda oculto y se completa desde el buscador (igual que clientes en ventas) -->
            <div class="celda-buscador">
                <label for="buscar_categoria">Categoría:</label>
                <input type="text" id="buscar_categoria" class="buscador" placeholder="Escribí para buscar..." autocomplete="off" required style="margin-bottom:0;">
                <div class="sugerencias"></div>
                <select name="categoria_gasto_id" id="categoria_gasto_id" style="display:none;">
                    <option value="">Seleccione..</option>
                    <?php
                        $resultado = mysqli_query($conex,"SELECT id_categoria_gasto, nombre_categoria FROM categoria_gasto GROUP BY nombre_categoria");
                        while ($row = mysqli_fetch_assoc($resultado)) { ?>
                            <option value="<?php echo $row['id_categoria_gasto'];?>"><?php echo htmlspecialchars($row['nombre_categoria']);?></option>
                    <?php } ?>
                </select>
            </div>

            <label>Descripcion:</label>
            <input type="text" name="descripcion" maxlength="100" required>
            <br>

            <label>Monto:</label>
            <input type="number" step="0.01" min="0.01" max="<?php echo $capital['total']; ?>" name="monto" required>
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
    </div>
    <?php include("footer.php"); ?>

    <script>
    // ===== BUSCADOR DE CATEGORÍAS (autocompletado) =====
    const buscador = document.getElementById('buscar_categoria');
    const select = document.getElementById('categoria_gasto_id');
    const lista = document.querySelector('.sugerencias');

    function mostrarSugerencias(todos) {
        const escrito = todos ? '' : buscador.value.trim().toLowerCase(); // al entrar muestra todas
        lista.innerHTML = '';
        for (let i = 1; i < select.options.length; i++) {
            if (select.options[i].text.toLowerCase().indexOf(escrito) != -1) {
                const item = document.createElement('div');
                item.textContent = select.options[i].text.trim();
                item.setAttribute('data-indice', i);
                lista.appendChild(item);
            }
        }
        if (lista.children.length == 0) {
            lista.innerHTML = '<div class="sin-resultados">Sin resultados</div>';
        }
        lista.style.display = 'block';
    }

    function elegirCategoria(item) {
        select.selectedIndex = item.getAttribute('data-indice');
        buscador.value = item.textContent;
        buscador.setCustomValidity('');
        lista.style.display = 'none';
    }

    // al escribir: filtra y obliga a elegir de la lista
    buscador.addEventListener('input', function () {
        select.selectedIndex = 0;
        buscador.setCustomValidity('Elegí una categoría de la lista');
        mostrarSugerencias(false);
    });

    // al entrar, muestra la lista
    buscador.addEventListener('focus', function () {
        buscador.select();
        mostrarSugerencias(true);
    });

    // click en una sugerencia
    lista.addEventListener('mousedown', function (e) {
        if (e.target.hasAttribute('data-indice')) {
            e.preventDefault();
            elegirCategoria(e.target);
        }
    });

    // flechas, Enter y Escape
    buscador.addEventListener('keydown', function (e) {
        const items = lista.querySelectorAll('div[data-indice]');
        let activa = lista.querySelector('.activa');
        let pos = -1;
        for (let i = 0; i < items.length; i++) {
            if (items[i] == activa) pos = i;
        }
        if (e.key == 'ArrowDown' || e.key == 'ArrowUp') {
            e.preventDefault();
            if (lista.style.display != 'block') mostrarSugerencias(false);
            if (items.length == 0) return;
            if (activa) activa.classList.remove('activa');
            pos = (e.key == 'ArrowDown') ? pos + 1 : pos - 1;
            if (pos >= items.length) pos = 0;
            if (pos < 0) pos = items.length - 1;
            items[pos].classList.add('activa');
            items[pos].scrollIntoView({ block: 'nearest' });
        } else if (e.key == 'Enter') {
            if (lista.style.display == 'block' && items.length > 0) {
                e.preventDefault();
                elegirCategoria(activa ? activa : items[0]);
            }
        } else if (e.key == 'Escape') {
            lista.style.display = 'none';
        }
    });

    // al salir, se cierra la lista
    buscador.addEventListener('blur', function () {
        lista.style.display = 'none';
    });
    </script>
</body>
</html>
