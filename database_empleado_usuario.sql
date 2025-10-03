-- Migración: Agregar relación Empleado → users (UsuarioID único)
-- Ejecutar en la base de datos `pizzeria`

-- 1) Agregar columna UsuarioID (permite NULL para no romper datos existentes)
ALTER TABLE Empleado
  ADD COLUMN IF NOT EXISTS UsuarioID INT NULL;

-- 2) Crear índice único para asegurar un usuario por empleado
CREATE UNIQUE INDEX IF NOT EXISTS uq_empleado_usuario ON Empleado(UsuarioID);

-- 3) Agregar clave foránea a users(UserID)
ALTER TABLE Empleado
  ADD CONSTRAINT IF NOT EXISTS fk_empleado_usuario
  FOREIGN KEY (UsuarioID) REFERENCES users(UserID)
  ON UPDATE CASCADE
  ON DELETE RESTRICT;

-- Nota:
-- - La aplicación obligará a seleccionar UsuarioID al crear empleado.
-- - Para empleados existentes, puedes dejar UsuarioID NULL y asignarlo luego.


