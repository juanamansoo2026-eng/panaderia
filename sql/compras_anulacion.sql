-- COMPRAS: usuario que la registró, estado y datos de anulación
ALTER TABLE `pedido_compra`
  ADD `empleado_id` INT(3) UNSIGNED NULL DEFAULT NULL,
  ADD `estado_compra` VARCHAR(20) NOT NULL DEFAULT 'Confirmado',
  ADD `fecha_anulacion` DATETIME NULL DEFAULT NULL,
  ADD `motivo_anulacion` VARCHAR(255) NULL DEFAULT NULL,
  ADD `usuario_anulacion` VARCHAR(50) NULL DEFAULT NULL;
