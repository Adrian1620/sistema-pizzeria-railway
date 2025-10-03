-- Script para permitir EmpleadoID NULL en tabla pedido
-- Ejecutar paso a paso en phpMyAdmin

-- Paso 1: Verificar la estructura actual
DESCRIBE pedido;

-- Paso 2: Eliminar la foreign key constraint si existe
SET FOREIGN_KEY_CHECKS = 0;
ALTER TABLE `pedido` DROP FOREIGN KEY IF EXISTS `pedido_ibfk_1`;
SET FOREIGN_KEY_CHECKS = 1;

-- Paso 3: Modificar la columna para permitir NULL
ALTER TABLE `pedido` 
MODIFY COLUMN `EmpleadoID` int(11) NULL;

-- Paso 4: Recrear la foreign key constraint
ALTER TABLE `pedido` 
ADD CONSTRAINT `pedido_ibfk_1` 
FOREIGN KEY (`EmpleadoID`) REFERENCES `empleado` (`EmpleadoID`) 
ON UPDATE CASCADE 
ON DELETE SET NULL;

-- Paso 5: Verificar que el cambio se aplicó
DESCRIBE pedido;
