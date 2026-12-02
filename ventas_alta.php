<?php
require_once __DIR__ . '/auth.php';
?>
<?php if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
include_once("conexion.php");

$fecha_actual = date('Y-m-d H:i:s');

$clientes_query = "SELECT id_cliente, nombre, apellido FROM clientes WHERE baja = 1";
$empleados_query = "SELECT id_empleado, nombre, apellido, username FROM empleados";
$productos_query = "SELECT id_producto, nombre, precio FROM productos WHERE baja = 1";

// CAJA ABIERTA (la venta entra en esta caja)
$caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno FROM turno_caja WHERE estado = 'ABIERTO' ORDER BY id_turno DESC LIMIT 1"));

$clientes_result = $conex->query($clientes_query);
$empleados_result = $conex->query($empleados_query);
$productos_result = $conex->query($productos_query);

$username = isset($_SESSION['username']) ? htmlspecialchars((string) $_SESSION['username'], ENT_QUOTES, 'UTF-8') : '';

// Pre-fetch product options HTML so JavaScript clones work smoothly
$product_options = '<option value="">Seleccione un producto</option>';
while ($row_producto = $productos_result->fetch_assoc()) {
    $texto_producto = htmlspecialchars($row_producto['nombre']) . ' ($' . number_format($row_producto['precio'], 2, ',', '.') . ')';
    $product_options .= '<option value="' . $row_producto['id_producto'] . '" data-precio="' . $row_producto['precio'] . '">' . $texto_producto . '</option>';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Nueva Venta - Panadería M</title>
    <style>
        /* BUSCADOR DE PRODUCTOS (autocompletado) */
        .celda-buscador { position: relative; }
        .sugerencias { display: none; position: absolute; left: 0; right: 0; top: 100%; z-index: 20; background: #fff; border: 1px solid #D9B99B; border-radius: 4px; box-shadow: 0 2px 6px rgba(0,0,0,0.12); max-height: 240px; overflow-y: auto; }
        .sugerencias div { padding: 8px 12px; cursor: pointer; }
        .sugerencias div:hover, .sugerencias div.activa { background: #FDE8D6; }
        .sugerencias .sin-resultados { color: #888; cursor: default; }
    </style>
</head>
<body>

    <?php include("menu.php"); ?>

    <div class="container" style="max-width: 900px;">
        <h2 style="text-align: center;">Registrar Nueva Venta - Panadería M</h2>

        <?php if (!$caja) { ?>
            <p style="text-align: center;">No hay caja abierta. Abrí la caja para vender.</p>
            <div class="resultado-acciones">
                <a class="button" href="turno_caja_panel.php">Ir a Caja</a>
            </div>
        <?php } else { ?>
        <p style="text-align: center;">Caja N° <?php echo $caja['id_turno']; ?></p>

        <form action="alta_ventas.php" method="post" id="formVenta">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                <div>
                    <label>Fecha:</label>
                    <input type="text" name="fecha" value="<?php echo $fecha_actual; ?>" readonly style="background:#F0E6D8;">
                </div>

                <div>
                    <label>Empleado:</label>
                    <?php
                    $emp = $conex->query("SELECT id_empleado FROM empleados WHERE username = '" . $conex->real_escape_string($_SESSION['username']) . "'")->fetch_assoc();
                    ?>
                    <div style="padding:11px 16px; background:#F0E6D8; border-radius:8px; font-weight:600;"><?= htmlspecialchars($_SESSION['username']) ?></div>
                </div>


                <div class="celda-buscador">
                    <label for="buscar_cliente">Cliente:</label>
                    <?php
                    // BUSCADOR DE CLIENTES: el select queda oculto y se completa desde el buscador
                    $opciones_clientes = '<option value="">Seleccione un cliente</option>';
                    $cliente_texto = '';
                    while ($row_cliente = $clientes_result->fetch_assoc()) {
                        $texto = htmlspecialchars($row_cliente['nombre'] . " " . $row_cliente['apellido']);
                        if ($row_cliente['nombre'] == 'Consumidor Final') {
                            $opciones_clientes .= '<option value="' . $row_cliente['id_cliente'] . '" selected>' . $texto . '</option>';
                            $cliente_texto = $texto;
                        } else {
                            $opciones_clientes .= '<option value="' . $row_cliente['id_cliente'] . '">' . $texto . '</option>';
                        }
                    }
                    ?>
                    <input type="text" id="buscar_cliente" class="buscador" value="<?= $cliente_texto ?>" placeholder="Escribí para buscar..." autocomplete="off" required style="margin-bottom:0;">
                    <div class="sugerencias"></div>
                    <select name="cliente_id" id="cliente_id" style="display:none;">
                        <?php echo $opciones_clientes; ?>
                    </select>
                </div>

                <div>
                    <label for="forma_pago">Forma de Pago:</label>
                    <select name="forma_pago" id="forma_pago" required>
                        <option value="efectivo">Efectivo</option>
                        <option value="tarjeta">Tarjeta</option>
                        <option value="transferencia">Transferencia</option>
                    </select>
                </div>
            </div>

            <h3 style="color: var(--bakery-dark); margin-top: 25px;">Detalle de Productos</h3>
            <table id="tablaProductos" style="margin-top: 10px;">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th style="width: 120px;">Cantidad</th>
                        <th style="width: 120px;">P. Unitario</th>
                        <th style="width: 130px;">Subtotal</th>
                        <th style="width: 100px;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="producto-row">
                        <td class="celda-buscador">
                            <!-- BUSCADOR: se escribe el nombre y se elige de la lista -->
                            <input type="text" class="buscar_producto buscador" placeholder="Escribí para buscar..." autocomplete="off" required style="margin-bottom:0;">
                            <div class="sugerencias"></div>
                            <select name="productos[]" class="producto" style="display:none;">
                                <?php echo $product_options; ?>
                            </select>
                        </td>
                        <td><input type="number" name="cantidades[]" class="cantidad" value="1" min="1" required style="margin-bottom:0;"></td>
                        <td><input type="number" name="precio[]" class="precio" value="0" readonly style="margin-bottom:0; background:#F0E6D8;"></td>
                        <td><input type="number" class="precio_subtotal" value="0" readonly style="margin-bottom:0; background:#F0E6D8; font-weight:600;"></td>
                        <td align="center"><button type="button" class="eliminar button-danger" style="padding: 5px 12px; margin:0;">Eliminar</button></td>
                    </tr>

                    <tr>
                        <th colspan="3" style="text-align: right;">Subtotal General:</th>
                        <td colspan="2"><input type="number" name="subtotal" id="subtotal" value="0" readonly style="margin-bottom:0; font-weight:bold; background:#F0E6D8;"></td>
                    </tr>
                    <tr>
                        <th colspan="3" style="text-align: right;">Descuento (%):</th>
                        <td colspan="2"><input type="number" name="descuento" id="descuento" value="0" step="0.1" min="0" max="100" required style="margin-bottom:0;"></td>
                    </tr>
                    <tr>
                        <th colspan="3" style="text-align: right;">Total Final ($):</th>
                        <td colspan="2"><input type="number" name="total" id="total" value="0" readonly style="margin-bottom:0; font-weight:bold; color:var(--bakery-primary); font-size:1.1rem; background:#FFF8EE;"></td>
                    </tr>
                </tbody>
            </table>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 25px;">
                <button type="button" id="agregarProducto" class="button-outline"><svg width="25px" height="25px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <circle cx="12" cy="12" r="10" stroke="#B85C28" stroke-width="1.5"></circle> <path d="M15 12L12 12M12 12L9 12M12 12L12 9M12 12L12 15" stroke="#B85C28" stroke-width="1.5" stroke-linecap="round"></path></g></svg>  Agregar Otro Producto</button>
                <div>
                    <button type="submit" name="enviar"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>Confirmar Venta</button>
                    <a class="button button-outline" href="ventas_panel.php"><svg width="25px" height="25px" fill="#B85C28" viewBox="0 0 32 32" version="1.1" xmlns="http://www.w3.org/2000/svg" stroke="#B85C28"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <title>cancel1</title> <path d="M16 29c-7.18 0-13-5.82-13-13s5.82-13 13-13 13 5.82 13 13-5.82 13-13 13zM16 6c-5.522 0-10 4.478-10 10s4.478 10 10 10c5.523 0 10-4.478 10-10s-4.477-10-10-10zM20.537 19.535l-1.014 1.014c-0.186 0.186-0.488 0.186-0.675 0l-2.87-2.87-2.87 2.87c-0.187 0.186-0.488 0.186-0.675 0l-1.014-1.014c-0.186-0.186-0.186-0.488 0-0.675l2.871-2.869-2.871-2.87c-0.186-0.187-0.186-0.489 0-0.676l1.014-1.013c0.187-0.187 0.488-0.187 0.675 0l2.87 2.87 2.87-2.87c0.187-0.187 0.489-0.187 0.675 0l1.014 1.013c0.186 0.187 0.186 0.489 0 0.676l-2.871 2.87 2.871 2.869c0.186 0.187 0.186 0.49 0 0.675z"></path> </g></svg>Cancelar</a>
                </div>
            </div>
        </form>
        <?php } ?>
    </div>

    <?php if ($caja) { ?>
    <script>
    document.getElementById('formVenta').addEventListener('change', function (e) {
        if (e.target.classList.contains('producto') || e.target.classList.contains('cantidad') || e.target.id === 'descuento') {
            calcularTotales();
        }
    });

    document.getElementById('formVenta').addEventListener('input', function (e) {
        // BUSCADOR: si lo escrito es un producto/cliente, lo elige; y muestra la lista
        if (e.target.classList.contains('buscador')) {
            const select = e.target.closest('.celda-buscador').querySelector('select');
            const escrito = e.target.value.trim().toLowerCase();
            select.selectedIndex = 0;
            for (let i = 1; i < select.options.length; i++) {
                const texto = select.options[i].text.trim().toLowerCase();
                if (texto == escrito || texto.split(' ($')[0] == escrito) {
                    select.selectedIndex = i;
                    break;
                }
            }
            e.target.setCustomValidity(select.selectedIndex == 0 ? 'Elegí uno de la lista' : '');
            mostrarSugerencias(e.target);
            calcularTotales();
        }
        if (e.target.classList.contains('cantidad') || e.target.id === 'descuento') {
            calcularTotales();
        }
    });

    document.getElementById('agregarProducto').addEventListener('click', function () {
        const tablaProductos = document.getElementById('tablaProductos').getElementsByTagName('tbody')[0];
        const nuevaFila = document.querySelector('.producto-row').cloneNode(true);

        const inputs = nuevaFila.querySelectorAll('input');
        inputs.forEach(input => {
            if (input.classList.contains('cantidad')) {
                input.value = 1;
            } else if (input.classList.contains('buscar_producto')) {
                input.value = '';
                input.setCustomValidity('');
            } else {
                input.value = 0;
            }
        });

        const selects = nuevaFila.querySelectorAll('select');
        selects.forEach(select => {
            select.selectedIndex = 0;
        });

        nuevaFila.querySelector('.sugerencias').innerHTML = '';
        nuevaFila.querySelector('.sugerencias').style.display = 'none';

        const filaSubtotal = document.getElementById('tablaProductos').querySelector('tr:nth-last-child(3)');
        tablaProductos.insertBefore(nuevaFila, filaSubtotal);
        nuevaFila.querySelector('.buscar_producto').focus();

        calcularTotales();
    });

    document.getElementById('tablaProductos').addEventListener('click', function (e) {
        if (e.target.classList.contains('eliminar')) {
            const filas = document.querySelectorAll('.producto-row');
            if (filas.length > 1) {
                e.target.closest('tr').remove();
                calcularTotales();
            } else {
                alert('Debe incluir al menos un producto en la venta.');
            }
        }
    });

    // ===== BUSCADOR DE PRODUCTOS Y CLIENTES (autocompletado) =====
    function mostrarSugerencias(input, todos) {
        const celda = input.closest('.celda-buscador');
        const select = celda.querySelector('select');
        const lista = celda.querySelector('.sugerencias');
        const escrito = todos ? '' : input.value.trim().toLowerCase(); // al entrar muestra todos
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

    function elegirProducto(item) {
        const celda = item.closest('.celda-buscador');
        const select = celda.querySelector('select');
        const input = celda.querySelector('.buscador');
        select.selectedIndex = item.getAttribute('data-indice');
        input.value = item.textContent;
        input.setCustomValidity('');
        celda.querySelector('.sugerencias').style.display = 'none';
        calcularTotales();
        // en productos pasa a la cantidad
        if (input.classList.contains('buscar_producto')) {
            celda.closest('tr').querySelector('.cantidad').focus();
        }
    }

    // al entrar al buscador, muestra la lista
    document.getElementById('formVenta').addEventListener('focusin', function (e) {
        if (e.target.classList.contains('buscador')) {
            e.target.select();
            mostrarSugerencias(e.target, true);
        }
    });

    // click en una sugerencia
    document.getElementById('formVenta').addEventListener('mousedown', function (e) {
        if (e.target.parentNode.classList && e.target.parentNode.classList.contains('sugerencias') && e.target.hasAttribute('data-indice')) {
            e.preventDefault();
            elegirProducto(e.target);
        }
    });

    // flechas, Enter y Escape
    document.getElementById('formVenta').addEventListener('keydown', function (e) {
        if (!e.target.classList.contains('buscador')) return;
        const lista = e.target.closest('.celda-buscador').querySelector('.sugerencias');
        const items = lista.querySelectorAll('div[data-indice]');
        let activa = lista.querySelector('.activa');
        let pos = -1;
        for (let i = 0; i < items.length; i++) {
            if (items[i] == activa) pos = i;
        }
        if (e.key == 'ArrowDown' || e.key == 'ArrowUp') {
            e.preventDefault();
            if (lista.style.display != 'block') mostrarSugerencias(e.target);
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
                elegirProducto(activa ? activa : items[0]);
            }
        } else if (e.key == 'Escape') {
            lista.style.display = 'none';
        }
    });

    // al salir del buscador, se cierra la lista
    document.getElementById('formVenta').addEventListener('focusout', function (e) {
        if (e.target.classList.contains('buscador')) {
            e.target.closest('.celda-buscador').querySelector('.sugerencias').style.display = 'none';
        }
    });

    function calcularTotales() {
        let subtotal = 0;
        const filas = document.querySelectorAll('.producto-row');
        filas.forEach(function (fila) {
            const cantidad = parseFloat(fila.querySelector('.cantidad').value) || 0;
            const productoSelect = fila.querySelector('.producto');
            const precio = parseFloat(productoSelect.options[productoSelect.selectedIndex]?.getAttribute('data-precio')) || 0;
            const subtotalProducto = cantidad * precio;

            fila.querySelector('.precio').value = precio.toFixed(2);
            fila.querySelector('.precio_subtotal').value = subtotalProducto.toFixed(2);

            subtotal += subtotalProducto;
        });

        const descuentoPorcentaje = parseFloat(document.getElementById('descuento').value) || 0;
        document.getElementById('subtotal').value = subtotal.toFixed(2);

        const descuento = (descuentoPorcentaje / 100) * subtotal;
        let total = subtotal - descuento;
        if (total < 0) total = 0;

        document.getElementById('total').value = total.toFixed(2);
    }
    </script>
    <?php } ?>

    <?php include("footer.php"); ?>
</body>
</html>