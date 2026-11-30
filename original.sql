-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 30-11-2026 a las 22:08:37
-- Versión del servidor: 10.4.27-MariaDB
-- Versión de PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `original`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categoria_gasto`
--

CREATE TABLE `categoria_gasto` (
  `id_categoria_gasto` int(2) UNSIGNED NOT NULL,
  `nombre_categoria` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `categoria_gasto`
--

INSERT INTO `categoria_gasto` (`id_categoria_gasto`, `nombre_categoria`) VALUES
(1, 'Factura de Luz'),
(2, 'Factura de Agua'),
(3, 'Factura de Gas'),
(4, 'Factura de Internet'),
(5, 'Mantenimiento y Reparaciones'),
(6, 'Seguro'),
(7, 'Sueldo'),
(8, 'Adelanto Sueldo'),
(9, 'Otros Gastos');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id_cliente` int(5) UNSIGNED NOT NULL,
  `nombre` varchar(20) NOT NULL,
  `apellido` varchar(20) NOT NULL,
  `direccion` varchar(50) NOT NULL,
  `telefono` bigint(20) NOT NULL,
  `descripcion` varchar(150) NOT NULL,
  `baja` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id_cliente`, `nombre`, `apellido`, `direccion`, `telefono`, `descripcion`, `baja`) VALUES
(1, 'Juana', 'Gimenéz', 'Pje Los Pinares N°1234', 3875123123, '1 bolsa de cuadrada, 20 tiras de pan', 1),
(2, 'Pedro', 'Picapiedra', 'Los Palmeras N°123', 3874654321, '1 bolsa de tortillas cuadradas, 1 bolsa de tortillas caseras, 30 tiras, 5 bolsas de pizza, 3 bolsas de hamburguesas, 5 bolsas de viena', 0),
(5, 'alejandro ', 'mendieta', 'belgrano 102', 3875654125, '10 tiras pan', 1),
(6, 'Consumidor Final', '-', '-', 0, '-', 1),
(7, 'Alejo', 'Frijolito', '-', 0, 'Negocio de la Esquina', 1),
(8, 'Jose', 'Germany', '-', 0, '-', 0),
(9, 'Anacleta', 'Roldan', 'Alvarado N° 1323', 4343434, '3 bolsas de cuadras, 20 tiras', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_venta`
--

CREATE TABLE `detalle_venta` (
  `id_detalle` int(100) NOT NULL,
  `venta_id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(4) UNSIGNED NOT NULL,
  `cantidad` int(4) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `detalle_venta`
--

INSERT INTO `detalle_venta` (`id_detalle`, `venta_id`, `producto_id`, `cantidad`, `precio_unitario`) VALUES
(8, 3, 2, 3, '1000.00'),
(9, 4, 2, 5, '1000.00'),
(10, 4, 1, 3, '300.70'),
(11, 5, 2, 5, '1000.00'),
(12, 5, 6, 3, '500.00'),
(13, 6, 2, 3, '1000.00'),
(14, 6, 1, 4, '300.70'),
(15, 7, 3, 3, '100.00'),
(16, 7, 7, 1, '500.00'),
(17, 7, 2, 2, '1000.00'),
(18, 7, 1, 1, '300.70'),
(19, 8, 1, 1, '300.70'),
(20, 8, 2, 1, '1000.00'),
(21, 8, 3, 1, '100.00'),
(22, 8, 4, 1, '100.00'),
(23, 8, 6, 1, '500.00'),
(24, 9, 9, 1, '200.00'),
(25, 10, 1, 1, '300.70'),
(26, 10, 9, 2, '200.00'),
(27, 11, 10, 12, '150.00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empleados`
--

CREATE TABLE `empleados` (
  `id_empleado` int(3) UNSIGNED NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `dni` int(15) NOT NULL,
  `id_rol` int(11) NOT NULL,
  `telefono` int(20) NOT NULL,
  `username` varchar(20) NOT NULL,
  `password` varchar(100) NOT NULL,
  `email` varchar(50) NOT NULL,
  `fecha_alta` date DEFAULT NULL,
  `fecha_modi` date DEFAULT NULL,
  `fecha_baja` date DEFAULT NULL,
  `baja` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `empleados`
--

INSERT INTO `empleados` (`id_empleado`, `nombre`, `apellido`, `dni`, `id_rol`, `telefono`, `username`, `password`, `email`, `fecha_alta`, `fecha_modi`, `fecha_baja`, `baja`) VALUES
(1, 'Lionel', 'Messi', 10101010, 1, 387101010, 'LioMessi', '$2y$10$ywjo.4jWu/qv91DIdCCcm.g/r5ini0qYk0EFI/6jXqLGYmUtceRdG', 'messi@gmail.com', '2024-11-01', '2026-11-20', NULL, 1),
(2, 'Lionel', 'Messi', 10101010, 2, 387101010, 'LioMessi1', '$2y$10$ywjo.4jWu/qv91DIdCCcm.g/r5ini0qYk0EFI/6jXqLGYmUtceRdG', 'LioMessi10@gmail.com', '2024-11-01', '0000-00-00', NULL, 1),
(3, 'Agustin', 'Mendez', 42111111, 1, 384399934, 'mendeza', '$2y$10$6giQVXGgRCV0Bc0eVYPXg./kUxrgFlDUzi1BTVYXjSEngXfbUWKia', 'abc_12@gmail.com', '2024-11-28', '0000-00-00', NULL, 1),
(4, 'julian', 'alvarez', 21323, 2, 3232342, 'alvarezj', '$2y$10$FRcjgtzUzHC8sXWcL46JZeAz8XQwoLVw821vSSmAcfB.AzJQyFB32', 'arana@gmail.com', '2024-11-28', '0000-00-00', '2026-08-24', 0),
(5, 'Angel', 'Di Maria', 30232323, 3, 283823, 'di mariaa', '$2y$10$t09gEG5Ka9aU1jLLFh5lZe5FisCA5i9kwdMG/qpFSoASarVpNOiGi', 'fideo11@gmail.com', '2024-11-28', '2026-11-05', '2026-11-20', 0),
(6, 'nicolas', 'otamendi', 2323, 2, 32232, 'otamendin', '$2y$10$jhtxi6NC3zP97WFdx4DRkeNWeRn6b7seMi1pzT43AzTDh8rtxS48q', 'ota@gmail.com', '2024-11-05', '0000-00-00', '2024-11-28', 0),
(7, 'Lautaro', 'Martinez', 323242, 3, 23243, 'martinezl', '$2y$10$sRZrS.erJzVbTDlEMBTTKuanS8kybbgZ00OyL/2jLpI0KG6Q.g7TC', 'toro@gmail.com', '2024-11-28', '2026-11-18', NULL, 1),
(8, 'Edinson', 'Cavani', 999999, 2, 2147483647, 'cavanie', '$2y$10$F0Z32wgVGxJE7NHeCWPr8OSBbE85QMFV78cIk8aJCmlAaDOPANJo2', 'matador@gmail.com', '2024-11-30', '2026-11-18', NULL, 1),
(9, 'milton', 'gimenez', 12121212, 2, 38761332, 'gimenezm', '$2y$10$gkiqkxUxeIz6W9SECqWGzODeyhX5mxJN376qkKwXxqCtK5YYZOL4m', 'milton_12@gmail.com', '2024-12-08', '2024-12-08', '2026-08-22', 0),
(10, 'paulo', 'dybala', 12323232, 3, 2147483647, 'paulod', '$2y$10$kD5tWEV0luE/MkXubCI7Huh/qe2yk5qvxVpuPmNHRvBRDkzAauek.', 'juancruz_10@gmail.com', '2024-12-09', '2024-12-09', '0000-00-00', 1),
(11, 'nahuel', 'diaz', 21313123, 3, 38726636, 'diazn', '$2y$10$/rQGtDgwyMTz7Vei8Hm5DO9lOeEnDzhCYa64ToYKOJOu7USsG6mqW', 'abc@gmail.com', '2024-12-09', '2024-12-09', '2026-11-28', 0),
(12, 'Andres', 'Messi', 23232323, 2, 2147483647, 'messia', '$2y$10$Q2sTVry.kq/Asow.KObih.Yi3JAu0M6iPhxYIdivc7M2S9jvNfd1m', 'abc@gmail.com', '2024-12-13', '2024-12-13', '0000-00-00', 1),
(13, 'alejo', 'altamirano', 434343, 2, 28382838, 'altamiranoa', '$2y$10$PCDgTsb6CNyS5J7UwXEj/.c4pWIMVrUCyKd08qz4/j.Dch2M.lssS', 'alejo@gmail.com', '2026-08-25', NULL, NULL, 1),
(14, 'mailen', 'altamirano', 2343434, 1, 27372473, 'altamiranom', '$2y$10$uVRRixh.ZPUtUcwvNQkk6eHHEHvknHd1a4ovNvAA/iqSbgn.ORnXq', 'mai@gmail.com', '2026-08-25', NULL, NULL, 0),
(15, 'alejandra', 'altamirano', 163626326, 1, 223232, 'altamiranoa1', '$2y$10$rM0utkJsVU2RlxvjLxEpMeIAT80Rn57FyoUObdq2G2kIQ4dZ2cpC6', 'ale@gmail.com', '2026-08-25', NULL, NULL, 0),
(16, 'alejandro', 'altamirano', 36263626, 3, 2636266, 'altamiranoa2', '$2y$10$HivCHFF97NFKSdso0/VcfuFzp91R/Vt1EFRgziNt2FEokMJPjIra2', 'ale@gmail.com', '2026-08-25', '2026-11-20', '2026-11-20', 0),
(17, 'assads', 'sadsas', 12315456, 1, 2147483647, 'asdasd', '$2y$10$Yhsc/bW6jVburEYY7M5/neNpzi078t/4uclV/h1fX5iKeTjW0wXXm', 'a@gmail.com', '2026-08-25', NULL, NULL, 1),
(24, 'Marlene', 'altamirano', 6362636, 1, 6263626, 'Alejo123', '$2y$10$yICalKFcUDdnpjgMHquz.usCN0RN4zOkXrQgf1xG2QcIS7cAUFiUO', 'alejo@gmail.com', '2026-08-27', '2026-11-20', NULL, 1),
(25, 'nose', 'nose', 123, 1, 32323, 'nosen', '$2y$10$J0VQU3BeE3INwlu9271PyuZipSyhc3WHzUBcwTsjAoK5RM4bih0ZC', 'a@gmail.com', '2026-11-25', '2026-11-25', NULL, 1),
(26, 'alejo', 'alejo', 3232323, 2, 545454, '', '$2y$10$dYyTcQg7.KjO.ye1v5sR2.Qu.Yh0nRqenduI8MCOevxKnRkl1e8bW', 'alejo@gmail.com', '2026-11-30', NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `factura`
--

CREATE TABLE `factura` (
  `id_factura` int(7) UNSIGNED NOT NULL,
  `venta_id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(4) UNSIGNED NOT NULL,
  `cantidad` int(3) NOT NULL,
  `fecha` date NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `baja` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `gastos_administrativos`
--

CREATE TABLE `gastos_administrativos` (
  `id_gasto` int(5) UNSIGNED NOT NULL,
  `turno_id` int(2) UNSIGNED NOT NULL,
  `categoria_gasto_id` int(2) UNSIGNED NOT NULL,
  `descripcion` varchar(100) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `empleado` varchar(100) NOT NULL,
  `fecha` datetime NOT NULL,
  `baja` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `gastos_administrativos`
--

INSERT INTO `gastos_administrativos` (`id_gasto`, `turno_id`, `categoria_gasto_id`, `descripcion`, `monto`, `empleado`, `fecha`, `baja`) VALUES
(1, 5, 3, 'Diciembre - 2024', '50000.32', 'angel di maria', '2024-12-20 00:00:00', 1),
(2, 2, 3, 'Diciembre - 2024', '40000.38', 'Andres Messi', '2024-12-10 00:00:00', 0),
(5, 7, 2, 'Noviembre - 2026', '130000.00', 'Lionel Messi', '2026-11-20 00:00:00', 1),
(6, 5, 1, 'Enero - 2025', '93443.42', 'Angel Di Maria', '2025-01-10 00:00:00', 0),
(7, 8, 3, 'Agosto - 2025', '23233.22', 'Lionel Messi', '2025-08-08 00:00:00', 1),
(8, 5, 5, 'Repuestos Amasadora', '150000.00', 'Angel Di Maria', '2026-11-22 00:00:00', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventario`
--

CREATE TABLE `inventario` (
  `id_inventario` int(3) UNSIGNED NOT NULL,
  `materia_prima_id` int(3) UNSIGNED NOT NULL,
  `marca_id` int(5) UNSIGNED NOT NULL,
  `cantidad_ingreso_mp` int(3) NOT NULL,
  `cantidad_salida_mp` int(3) NOT NULL,
  `stock_total` int(5) NOT NULL,
  `fecha_modi` datetime NOT NULL,
  `baja` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `inventario`
--

INSERT INTO `inventario` (`id_inventario`, `materia_prima_id`, `marca_id`, `cantidad_ingreso_mp`, `cantidad_salida_mp`, `stock_total`, `fecha_modi`, `baja`) VALUES
(1, 1, 1, 0, 0, 22, '2026-11-22 00:00:00', 1),
(2, 3, 1, 0, 5, 10, '2024-12-13 00:00:00', 0),
(3, 3, 1, 0, 15, 10, '2024-12-13 00:00:00', 1),
(4, 1, 2, 0, 0, 35, '2024-12-13 00:00:00', 1),
(5, 3, 2, 3, 0, 3, '2024-12-09 00:00:00', 0),
(6, 1, 2, 5, 0, 5, '2024-12-09 00:00:00', 1),
(11, 1, 1, 5, 0, 5, '2024-12-13 00:00:00', 0),
(12, 5, 2, 3, 0, 8, '2024-12-13 00:00:00', 0),
(14, 1, 1, 5, 0, 5, '2024-12-13 00:00:00', 0),
(15, 8, 3, 5, 0, 5, '2024-12-13 00:00:00', 1),
(16, 10, 3, 0, 0, 7, '2026-11-24 00:00:00', 0),
(17, 12, 7, 0, 2, 0, '2024-12-13 00:00:00', 0),
(18, 7, 7, 3, 0, 3, '2026-11-22 00:00:00', 0),
(19, 16, 7, 3, 0, 3, '2026-11-26 00:00:00', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marca_mp`
--

CREATE TABLE `marca_mp` (
  `id_marca` int(5) UNSIGNED NOT NULL,
  `nombre_marca` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `marca_mp`
--

INSERT INTO `marca_mp` (`id_marca`, `nombre_marca`) VALUES
(1, 'Cañuelas'),
(2, 'Pampeana'),
(3, 'Legitimo'),
(5, 'Cocinero'),
(7, 'Sin Marca');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `materia_prima`
--

CREATE TABLE `materia_prima` (
  `id_materia_prima` int(3) UNSIGNED NOT NULL,
  `proveedor_id` int(2) UNSIGNED NOT NULL,
  `nombre_mp` varchar(50) NOT NULL,
  `marca_id` int(5) UNSIGNED NOT NULL,
  `Precio` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `materia_prima`
--

INSERT INTO `materia_prima` (`id_materia_prima`, `proveedor_id`, `nombre_mp`, `marca_id`, `Precio`) VALUES
(1, 1, 'Harina 50Kg', 1, '15000.00'),
(3, 1, 'Harina 25Kg', 1, '10000.00'),
(5, 2, 'Aceite 5Lts', 3, '4000.00'),
(7, 4, 'Aditivos para Pan', 2, '3000.00'),
(8, 2, 'Semitas 25Kg', 2, '15000.00'),
(9, 1, 'Semitas 50Kg', 2, '20000.00'),
(10, 4, 'Aceite 1lt', 5, '2000.00'),
(12, 5, 'Grasa 5Kg', 7, '5000.00'),
(14, 1, 'Harina 50Kg', 2, '14000.00'),
(15, 1, 'Harina 25Kg ', 2, '13000.00'),
(16, 4, 'Grasa Vacuna', 7, '20000.00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedido_compra`
--

CREATE TABLE `pedido_compra` (
  `id_pedido_compra` int(5) UNSIGNED NOT NULL,
  `proveedor_id` int(2) UNSIGNED NOT NULL,
  `materia_prima_id` int(3) UNSIGNED NOT NULL,
  `marca_pc` varchar(40) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `turno_id` int(2) UNSIGNED NOT NULL,
  `fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `pedido_compra`
--

INSERT INTO `pedido_compra` (`id_pedido_compra`, `proveedor_id`, `materia_prima_id`, `marca_pc`, `precio`, `cantidad`, `total`, `turno_id`, `fecha`) VALUES
(9, 5, 1, 'Cañuelas', '15000.00', 2, '30000.00', 1, '2024-12-15 00:00:00'),
(10, 2, 15, 'Pampeana', '13000.00', 3, '39000.00', 2, '2024-12-14 00:00:00'),
(12, 1, 12, 'Sin Marca                    ', '5000.00', 1, '5000.00', 1, '2024-12-10 00:00:00'),
(14, 4, 10, 'Cocinero                ', '2000.00', 2, '4000.00', 2, '2024-12-15 00:00:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id_producto` int(4) UNSIGNED NOT NULL,
  `nombre` varchar(30) NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `baja` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id_producto`, `nombre`, `tipo`, `precio`, `baja`) VALUES
(1, 'Pan Frances', 'Pan', '300.70', 1),
(2, 'Hamburguesa', 'Especialidades Salados', '1000.00', 1),
(3, 'Tortilla Cuadrada', 'Tortillas', '100.00', 1),
(4, 'Tortilla Caserita', 'Tortillas', '100.00', 1),
(6, 'Tortillon', 'Tortillas', '500.00', 0),
(7, 'Cremona', 'Tortillas', '500.00', 0),
(8, 'Medialuna', 'Especialidades Dulces', '900.00', 0),
(9, 'Tortilla Librito', 'Tortillas', '200.00', 1),
(10, 'Tortilla Rombo', 'Tortillas', '150.00', 0),
(11, 'Factura con DDL', 'Especialidades Dulces', '900.00', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedor`
--

CREATE TABLE `proveedor` (
  `id_proveedor` int(2) UNSIGNED NOT NULL,
  `nombre` varchar(20) NOT NULL,
  `apellido` varchar(20) NOT NULL,
  `telefono` bigint(20) NOT NULL,
  `razon_social` varchar(50) NOT NULL,
  `cuil` varchar(50) NOT NULL,
  `provincia` varchar(50) NOT NULL,
  `descripcion` varchar(50) NOT NULL,
  `baja` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `proveedor`
--

INSERT INTO `proveedor` (`id_proveedor`, `nombre`, `apellido`, `telefono`, `razon_social`, `cuil`, `provincia`, `descripcion`, `baja`) VALUES
(1, 'Leonel Andres', 'Messi', 3875123456, 'Mayorista', '', 'Salta', 'Grasa, Harina 50kg', 1),
(2, 'Juan', 'Perez', 3875111111, '', '20-323232-2', 'Salta - Capital', 'Aditivos, Harina 25Kg', 0),
(4, 'Luis', 'Gimenez', 3875123453, '', '9-3232323-2', 'Salta - Rosario de Lerma', 'Bolsas de Pizzas', 1),
(5, 'Angel', 'Di Maria', 3875163233, '', '20234343', '', 'Aceites, Grasa, Aditivo', 1),
(6, 'Carlos', 'Gomez', 34939943, '', '', 'Buenos Aires', 'Aceite 5lts', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `registros_financieros`
--

CREATE TABLE `registros_financieros` (
  `id_registro_financiero` bigint(20) UNSIGNED NOT NULL,
  `tipo` varchar(10) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `desripcion` varchar(255) NOT NULL,
  `fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL,
  `nombre_rol` varchar(30) CHARACTER SET utf8 COLLATE utf8_spanish2_ci NOT NULL,
  `baja_rol` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre_rol`, `baja_rol`) VALUES
(1, 'Administrador', 0),
(2, 'Vendedor', 0),
(3, 'Deposito', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `turno_caja`
--

CREATE TABLE `turno_caja` (
  `id_turno` int(2) UNSIGNED NOT NULL,
  `empleado_id` int(3) UNSIGNED NOT NULL,
  `tipo_caja` enum('VENTAS','COMPRAS','GASTOS ADMINISTRATIVOS') NOT NULL,
  `turno` varchar(30) NOT NULL,
  `fecha_apertura` datetime NOT NULL,
  `monto_inicial` decimal(10,2) NOT NULL,
  `fecha_cierre` datetime NOT NULL,
  `total_recaudado` decimal(10,2) NOT NULL,
  `monto_final` decimal(10,2) NOT NULL,
  `estado` enum('ABIERTO','CERRADO') NOT NULL,
  `observaciones` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `turno_caja`
--

INSERT INTO `turno_caja` (`id_turno`, `empleado_id`, `tipo_caja`, `turno`, `fecha_apertura`, `monto_inicial`, `fecha_cierre`, `total_recaudado`, `monto_final`, `estado`, `observaciones`) VALUES
(1, 1, '', 'Mañana', '2024-12-14 00:00:00', '0.00', '0000-00-00 00:00:00', '15000.00', '0.00', 'ABIERTO', ''),
(2, 12, '', 'Tarde', '2024-12-14 00:00:00', '0.00', '0000-00-00 00:00:00', '0.00', '0.00', 'ABIERTO', ''),
(5, 5, '', 'Mañana', '2024-12-15 00:00:00', '0.00', '0000-00-00 00:00:00', '10.00', '0.00', 'ABIERTO', ''),
(7, 1, '', 'Mañana', '2026-08-18 00:00:00', '0.00', '0000-00-00 00:00:00', '0.00', '0.00', 'ABIERTO', ''),
(8, 1, '', 'Mañana', '2026-08-18 00:00:00', '0.00', '0000-00-00 00:00:00', '0.00', '0.00', 'ABIERTO', ''),
(9, 7, '', 'Mañana', '2026-08-24 00:00:00', '0.00', '0000-00-00 00:00:00', '6567.00', '0.00', 'ABIERTO', '');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id_venta` int(10) UNSIGNED NOT NULL,
  `cliente_id` int(5) UNSIGNED NOT NULL,
  `empleado_id` int(3) UNSIGNED NOT NULL,
  `turno_caja_id` int(10) UNSIGNED NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `descuento` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `forma_pago` varchar(50) NOT NULL,
  `fecha` datetime NOT NULL,
  `estado_venta` varchar(45) NOT NULL,
  `baja` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id_venta`, `cliente_id`, `empleado_id`, `turno_caja_id`, `subtotal`, `descuento`, `total`, `forma_pago`, `fecha`, `estado_venta`, `baja`) VALUES
(3, 1, 3, 0, '3000.00', '20.00', '2400.00', 'efectivo', '2025-09-14 00:00:00', '', 1),
(4, 1, 3, 0, '5902.10', '10.00', '5311.89', 'efectivo', '2026-11-05 00:00:00', '', 0),
(5, 2, 6, 0, '6500.00', '5.00', '6175.00', 'efectivo', '2026-11-05 00:00:00', '', 0),
(6, 2, 13, 0, '4202.80', '0.00', '4202.80', 'efectivo', '2026-11-05 00:00:00', '', 0),
(7, 1, 13, 0, '3100.70', '0.00', '3100.70', 'efectivo', '2026-11-05 19:07:09', '', 0),
(8, 1, 13, 0, '2000.70', '0.00', '2000.70', 'efectivo', '2026-11-05 19:09:30', '', 1),
(9, 6, 13, 0, '200.00', '0.00', '200.00', 'efectivo', '2026-11-19 15:00:15', '', 0),
(10, 8, 13, 0, '700.70', '0.00', '700.70', 'efectivo', '2026-11-19 17:37:55', '', 1),
(11, 6, 3, 0, '1800.00', '0.00', '1800.00', 'efectivo', '2026-11-30 17:21:45', '', 0);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `categoria_gasto`
--
ALTER TABLE `categoria_gasto`
  ADD PRIMARY KEY (`id_categoria_gasto`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`);

--
-- Indices de la tabla `detalle_venta`
--
ALTER TABLE `detalle_venta`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `venta_id` (`venta_id`),
  ADD KEY `producto_id` (`producto_id`);

--
-- Indices de la tabla `empleados`
--
ALTER TABLE `empleados`
  ADD PRIMARY KEY (`id_empleado`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `id_rol` (`id_rol`);

--
-- Indices de la tabla `factura`
--
ALTER TABLE `factura`
  ADD PRIMARY KEY (`id_factura`),
  ADD KEY `venta_id` (`venta_id`),
  ADD KEY `producto_id` (`producto_id`);

--
-- Indices de la tabla `gastos_administrativos`
--
ALTER TABLE `gastos_administrativos`
  ADD PRIMARY KEY (`id_gasto`),
  ADD KEY `turno_id` (`turno_id`),
  ADD KEY `categoria_gasto_id` (`categoria_gasto_id`);

--
-- Indices de la tabla `inventario`
--
ALTER TABLE `inventario`
  ADD PRIMARY KEY (`id_inventario`),
  ADD KEY `materia_prima_id` (`materia_prima_id`),
  ADD KEY `marca_id` (`marca_id`);

--
-- Indices de la tabla `marca_mp`
--
ALTER TABLE `marca_mp`
  ADD PRIMARY KEY (`id_marca`);

--
-- Indices de la tabla `materia_prima`
--
ALTER TABLE `materia_prima`
  ADD PRIMARY KEY (`id_materia_prima`),
  ADD KEY `proveedor_id` (`proveedor_id`),
  ADD KEY `marca_id` (`marca_id`);

--
-- Indices de la tabla `pedido_compra`
--
ALTER TABLE `pedido_compra`
  ADD PRIMARY KEY (`id_pedido_compra`),
  ADD KEY `proveedor_id` (`proveedor_id`),
  ADD KEY `materia_prima_id` (`materia_prima_id`),
  ADD KEY `turno_id` (`turno_id`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`);

--
-- Indices de la tabla `proveedor`
--
ALTER TABLE `proveedor`
  ADD PRIMARY KEY (`id_proveedor`);

--
-- Indices de la tabla `registros_financieros`
--
ALTER TABLE `registros_financieros`
  ADD PRIMARY KEY (`id_registro_financiero`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`);

--
-- Indices de la tabla `turno_caja`
--
ALTER TABLE `turno_caja`
  ADD PRIMARY KEY (`id_turno`),
  ADD KEY `empleado_id` (`empleado_id`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `empleado_id` (`empleado_id`),
  ADD KEY `turno_caja_id` (`turno_caja_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `categoria_gasto`
--
ALTER TABLE `categoria_gasto`
  MODIFY `id_categoria_gasto` int(2) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id_cliente` int(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `detalle_venta`
--
ALTER TABLE `detalle_venta`
  MODIFY `id_detalle` int(100) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de la tabla `empleados`
--
ALTER TABLE `empleados`
  MODIFY `id_empleado` int(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de la tabla `factura`
--
ALTER TABLE `factura`
  MODIFY `id_factura` int(7) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `gastos_administrativos`
--
ALTER TABLE `gastos_administrativos`
  MODIFY `id_gasto` int(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `inventario`
--
ALTER TABLE `inventario`
  MODIFY `id_inventario` int(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `marca_mp`
--
ALTER TABLE `marca_mp`
  MODIFY `id_marca` int(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `materia_prima`
--
ALTER TABLE `materia_prima`
  MODIFY `id_materia_prima` int(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `pedido_compra`
--
ALTER TABLE `pedido_compra`
  MODIFY `id_pedido_compra` int(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id_producto` int(4) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `proveedor`
--
ALTER TABLE `proveedor`
  MODIFY `id_proveedor` int(2) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `registros_financieros`
--
ALTER TABLE `registros_financieros`
  MODIFY `id_registro_financiero` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `turno_caja`
--
ALTER TABLE `turno_caja`
  MODIFY `id_turno` int(2) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id_venta` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `detalle_venta`
--
ALTER TABLE `detalle_venta`
  ADD CONSTRAINT `detalle_venta_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `detalle_venta_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `empleados`
--
ALTER TABLE `empleados`
  ADD CONSTRAINT `empleados_ibfk_1` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `factura`
--
ALTER TABLE `factura`
  ADD CONSTRAINT `factura_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `factura_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `gastos_administrativos`
--
ALTER TABLE `gastos_administrativos`
  ADD CONSTRAINT `gastos_administrativos_ibfk_2` FOREIGN KEY (`turno_id`) REFERENCES `turno_caja` (`id_turno`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `gastos_administrativos_ibfk_3` FOREIGN KEY (`categoria_gasto_id`) REFERENCES `categoria_gasto` (`id_categoria_gasto`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `inventario`
--
ALTER TABLE `inventario`
  ADD CONSTRAINT `inventario_ibfk_1` FOREIGN KEY (`materia_prima_id`) REFERENCES `materia_prima` (`id_materia_prima`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `inventario_ibfk_2` FOREIGN KEY (`marca_id`) REFERENCES `marca_mp` (`id_marca`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `materia_prima`
--
ALTER TABLE `materia_prima`
  ADD CONSTRAINT `materia_prima_ibfk_1` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedor` (`id_proveedor`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `materia_prima_ibfk_2` FOREIGN KEY (`marca_id`) REFERENCES `marca_mp` (`id_marca`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `pedido_compra`
--
ALTER TABLE `pedido_compra`
  ADD CONSTRAINT `pedido_compra_ibfk_1` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedor` (`id_proveedor`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `pedido_compra_ibfk_2` FOREIGN KEY (`materia_prima_id`) REFERENCES `materia_prima` (`id_materia_prima`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `pedido_compra_ibfk_3` FOREIGN KEY (`turno_id`) REFERENCES `turno_caja` (`id_turno`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `turno_caja`
--
ALTER TABLE `turno_caja`
  ADD CONSTRAINT `turno_caja_ibfk_1` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id_empleado`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `ventas_ibfk_3` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id_empleado`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
