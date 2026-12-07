-- TURNO_CAJA SIN tipo_caja NI turno: hay una sola caja, no se usan
ALTER TABLE `turno_caja` DROP COLUMN `tipo_caja`, DROP COLUMN `turno`;
