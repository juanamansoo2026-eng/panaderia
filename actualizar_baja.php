<?php
require_once __DIR__ . '/auth.php';
require_once("conexion.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Invalid Request');
}

// RECIBIR DATOS
$tipo = $_POST['tipo'] ?? '';
$id = $_POST['id'] ?? '';
$baja = $_POST['baja'] ?? '';

// VALIDAR DATOS
if (
    !is_string($id) ||
    !ctype_digit($id) ||
    (int)$id <= 0 ||
    !in_array($baja, ['0', '1'], true)
) {
    http_response_code(400);
    exit('Datos inválidos');
}

$id = (int)$id;

// TABLAS PERMITIDAS
$tablas = [
    'empleado' => [
        'tabla' => 'empleados',
        'campo' => 'id_empleado',
        'fecha_baja' => true
    ],
    'cliente' => [
        'tabla' => 'clientes',
        'campo' => 'id_cliente',
        'fecha_baja' => false
    ],
    'producto' => [
        'tabla' => 'productos',
        'campo' => 'id_producto',
        'fecha_baja' => false
    ],
    'proveedor' => [
        'tabla' => 'proveedor',
        'campo' => 'id_proveedor',
        'fecha_baja' => false
    ],
    'gasto' => [
        'tabla' => 'gastos_administrativos',
        'campo' => 'id_gasto',
        'fecha_baja' => false
    ],
    'inventario' => [
        'tabla' => 'inventario',
        'campo' => 'id_inventario',
        'fecha_baja' => false
    ],
    'ventas' => [
        'tabla' => 'ventas',
        'campo' => 'id_venta',
        'fecha_baja' => false
    ]
];

// COMPROBAR QUE EL TIPO EXISTA
if (!isset($tablas[$tipo])) {
    http_response_code(400);
    exit('Tipo inválido');
}

// PERMISO DEL ROL PARA ESA TABLA
$modulos = [
    'empleado'   => 'empleados',
    'cliente'    => 'clientes',
    'producto'   => 'productos',
    'proveedor'  => 'proveedores',
    'gasto'      => 'gastos',
    'inventario' => 'inventario',
    'ventas'     => 'ventas'
];
if (!puedo($modulos[$tipo], 'editar')) {
    http_response_code(403);
    exit('Sin permiso');
}

$tabla = $tablas[$tipo]['tabla'];
$campo = $tablas[$tipo]['campo'];

// ACTUALIZAR EMPLEADOS
if ($tablas[$tipo]['fecha_baja']) {

    if ($baja == '0') {

        $fecha_actual = date('Y-m-d');

        $query = "UPDATE $tabla
                  SET baja = ?, fecha_baja = ?
                  WHERE $campo = ?";

        $stmt = $conex->prepare($query);
        $stmt->bind_param("isi", $baja, $fecha_actual, $id);

    } else {

        $query = "UPDATE $tabla
                  SET baja = ?, fecha_baja = NULL
                  WHERE $campo = ?";

        $stmt = $conex->prepare($query);
        $stmt->bind_param("ii", $baja, $id);
    }

} else {

    // ACTUALIZAR LOS DEMÁS MÓDULOS
    $query = "UPDATE $tabla
              SET baja = ?
              WHERE $campo = ?";

    $stmt = $conex->prepare($query);
    $stmt->bind_param("ii", $baja, $id);
}

// EJECUTAR ACTUALIZACIÓN
if ($stmt && $stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo 'success';
    } else {
        // Puede ser que el registro ya tuviera ese estado.
        $stmt->close();
        mysqli_close($conex);
        exit('success');
    }

} else {
    http_response_code(500);
    echo 'error';
}

if ($stmt) {
    $stmt->close();
}

mysqli_close($conex);
?>