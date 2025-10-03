-- Migración: Asegurar columnas de contacto en Empleado
-- Ejecutar en base de datos `pizzeria`

-- Eliminar columnas de contacto obsoletas en Empleado
ALTER TABLE Empleado
  DROP COLUMN IF EXISTS Correo,
  DROP COLUMN IF EXISTS Telefono;



