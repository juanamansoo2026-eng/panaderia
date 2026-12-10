<?php
/*
 * PERFILES Y PERMISOS - Panadería M
 * Usa los perfiles que ya existen en la tabla roles (no se modifica la base):
 *   1 = Administrador, 2 = Vendedor, 3 = Deposito
 *
 * Cada página pertenece a un MÓDULO, y cada perfil tiene en cada módulo:
 *   'total' = ver, dar de alta, modificar y dar de baja
 *   'ver'   = solo entrar a los listados (paneles), sin alta/modificación/baja
 *   (si el módulo no figura, el perfil no puede entrar)
 */

define('ROL_ADMINISTRADOR', 1);
define('ROL_VENDEDOR', 2);
define('ROL_DEPOSITO', 3);

// Permisos de cada perfil por módulo
$PERMISOS_POR_ROL = [
    ROL_ADMINISTRADOR => [
        'empleados'     => 'total',
        'clientes'      => 'total',
        'ventas'        => 'total',
        'caja'          => 'total',
        'finanzas'      => 'total',
        'gastos'        => 'total',
        'productos'     => 'total',
        'inventario'    => 'total',
        'materia_prima' => 'total',
        'proveedores'   => 'total',
        'compras'       => 'total',
        'anular_ventas' => 'total',
        'anular_compras' => 'total',
        'anular_gastos' => 'total',
        'anular_finanzas' => 'total',
        'baja_clientes' => 'total',
        'salida_inventario' => 'total',
    ],
    ROL_VENDEDOR => [
        'clientes'      => 'total',
        'ventas'        => 'total',
        'caja'          => 'total',
        'productos'     => 'ver',
    ],
    ROL_DEPOSITO => [
        'productos'     => 'ver',
        'inventario'    => 'ver',
        'salida_inventario' => 'total',
        'materia_prima' => 'ver',
        'proveedores'   => 'ver',
        'compras'       => 'ver',
    ],
];

// Páginas que puede abrir cualquier usuario que haya iniciado sesión
// (actualizar_baja revisa el permiso adentro, según la tabla que se cambia)
$PAGINAS_LIBRES = ['page1', 'cambiar_clave', 'sin_permiso', 'actualizar_baja', 'reportes', 'notificacion_panel', 'notificacion_leer', 'graficos'];

// Páginas cuyo nombre no alcanza para saber el módulo
$PAGINAS_ESPECIALES = [
    'modificar_emple'             => ['empleados', 'editar'],
    'empleados_clave'             => ['empleados', 'editar'],
    'ventas_pdf'                  => ['ventas', 'ver'],
    'cierre_turno_caja'           => ['caja', 'editar'],
    'turno_caja_cierre'           => ['caja', 'editar'],
    'turno_caja_productos'        => ['caja', 'ver'],
    'quitar_compra_caja'          => ['caja', 'editar'],
    'registros_financieros_panel' => ['finanzas', 'ver'],
    'registros_financieros_pdf'   => ['finanzas', 'ver'],
    'registros_financieros_detalle' => ['finanzas', 'ver'],
    'presupuesto_compras_detalle' => ['finanzas', 'ver'],
    'ventas_historial_pdf'        => ['ventas', 'ver'],
    'pedido_compra_historial_pdf' => ['compras', 'ver'],
    'gastos_administrativos_historial_pdf' => ['gastos', 'ver'],
    'gastos_administrativos_pdf'  => ['gastos', 'ver'],
    'gastos_administrativos_detalle' => ['gastos', 'ver'],
    'ventas_detalle'              => ['ventas', 'ver'],
    'ventas_anular'               => ['anular_ventas', 'editar'],
    'anular_ventas'               => ['anular_ventas', 'editar'],
    'pedido_compra_detalle'       => ['compras', 'ver'],
    'pedido_compra_pdf'           => ['compras', 'ver'],
    'pedido_compra_anular'        => ['anular_compras', 'editar'],
    'anular_pedido_compra'        => ['anular_compras', 'editar'],
    'gastos_administrativos_anular' => ['anular_gastos', 'editar'],
    'anular_gastos_administrativos' => ['anular_gastos', 'editar'],
    'registros_financieros_anular' => ['anular_finanzas', 'editar'],
    'anular_registros_financieros' => ['anular_finanzas', 'editar'],
    'proveedores_materias_panel'  => ['proveedores', 'ver'],
    'proveedores_historial'       => ['proveedores', 'ver'],
    'inventario_salida'           => ['salida_inventario', 'editar'],
    'salida_inventario'           => ['salida_inventario', 'editar'],
    'clientes_baja'               => ['baja_clientes', 'editar'],
    // REPORTES (Parcial 2): el de resultado es sensible, solo quien ve el capital (Administrador)
    'reporte_resultado'           => ['finanzas', 'ver'],
    'reporte_resultado_pdf'       => ['finanzas', 'ver'],
    'reporte_clientes'            => ['ventas', 'ver'],
    'reporte_clientes_pdf'        => ['ventas', 'ver'],
    'reporte_stock'               => ['inventario', 'ver'],
    'reporte_stock_pdf'           => ['inventario', 'ver'],
    'baja_clientes'               => ['baja_clientes', 'editar'],
];

// Nombre base de la tabla/página -> módulo
$MODULO_DE_BASE = [
    'empleados'              => 'empleados',
    'clientes'               => 'clientes',
    'ventas'                 => 'ventas',
    'turno_caja'             => 'caja',
    'gastos_administrativos' => 'gastos',
    'categoria_gasto'        => 'gastos',
    'productos'              => 'productos',
    'inventario'             => 'inventario',
    'materia_prima'          => 'materia_prima',
    'marca'                  => 'materia_prima',
    'proveedores'            => 'proveedores',
    'pedido_compra'          => 'compras',
    'registros_financieros'  => 'finanzas',
];

// Devuelve [modulo, accion] de una página (accion = 'ver' o 'editar'), o null si no se reconoce
function moduloDePagina($pagina)
{
    global $PAGINAS_ESPECIALES, $MODULO_DE_BASE;

    $pagina = basename($pagina, '.php');

    if (isset($PAGINAS_ESPECIALES[$pagina])) {
        return $PAGINAS_ESPECIALES[$pagina];
    }

    $accion = 'editar';
    $base = $pagina;

    if (preg_match('/^(alta|baja|modi)_(.+)$/', $pagina, $partes)) {
        $base = $partes[2];
    } elseif (preg_match('/^(.+)_panel$/', $pagina, $partes)) {
        $base = $partes[1];
        $accion = 'ver';
    } elseif (preg_match('/^(.+)_(alta|baja|modi)$/', $pagina, $partes)) {
        $base = $partes[1];
    }

    if (!isset($MODULO_DE_BASE[$base])) {
        return null;
    }

    return [$MODULO_DE_BASE[$base], $accion];
}

// ¿El perfil puede ver / editar el módulo?
function puede($id_rol, $modulo, $accion = 'ver')
{
    global $PERMISOS_POR_ROL;

    $nivel = $PERMISOS_POR_ROL[(int) $id_rol][$modulo] ?? null;

    if ($nivel === 'total') {
        return true;
    }
    if ($nivel === 'ver') {
        return $accion === 'ver';
    }
    return false;
}

// ¿El perfil puede abrir esta página? Las páginas que no se reconocen quedan solo para el Administrador.
function puedeAbrirPagina($id_rol, $pagina)
{
    global $PAGINAS_LIBRES;

    $nombre = basename($pagina, '.php');

    if (in_array($nombre, $PAGINAS_LIBRES, true)) {
        return true;
    }

    $modulo = moduloDePagina($nombre);

    if ($modulo === null) {
        return (int) $id_rol === ROL_ADMINISTRADOR;
    }

    return puede($id_rol, $modulo[0], $modulo[1]);
}

// Atajo para usar en las páginas con el usuario logueado: if (puedo('productos', 'editar')) { ... }
function puedo($modulo, $accion = 'ver')
{
    return puede($_SESSION['id_rol'] ?? 0, $modulo, $accion);
}
