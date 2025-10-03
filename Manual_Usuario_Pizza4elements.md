# 📖 **MANUAL DE USUARIO - PIZZA4ELEMENTS**

## 🍕 **Sistema de Gestión de Pizzería**

**Versión:** 1.0.0  
**Fecha:** Septiembre 2025  
**Desarrollado por:** Sistema Pizza4elements  

---

## 📋 **ÍNDICE**

1. [Introducción](#introducción)
2. [Acceso al Sistema](#acceso-al-sistema)
3. [Roles y Permisos](#roles-y-permisos)
4. [Interfaz Principal](#interfaz-principal)
5. [Gestión de Usuarios](#gestión-de-usuarios)
6. [Gestión de Empleados](#gestión-de-empleados)
7. [Gestión de Sucursales](#gestión-de-sucursales)
8. [Gestión de Menús](#gestión-de-menús)
9. [Gestión de Pedidos](#gestión-de-pedidos)
10. [Gestión de Facturas](#gestión-de-facturas)
11. [Gestión de Inventario](#gestión-de-inventario)
12. [Gestión de Movimientos de Inventario](#gestión-de-movimientos-de-inventario)
13. [Perfil de Usuario](#perfil-de-usuario)
14. [Monitoreo del Sistema](#monitoreo-del-sistema)
15. [Resolución de Problemas](#resolución-de-problemas)
16. [Preguntas Frecuentes](#preguntas-frecuentes)

---

## 🎯 **INTRODUCCIÓN**

### ¿Qué es Pizza4elements?
Pizza4elements es un sistema integral de gestión para pizzerías que permite administrar todos los aspectos del negocio desde una plataforma web moderna y segura.

### 🎯 **Objetivos del Sistema:**
- Gestionar usuarios, empleados y sucursales
- Administrar menús y productos
- Procesar pedidos en tiempo real
- Generar facturas y reportes
- Controlar inventario y movimientos
- Monitorear el rendimiento del sistema

### 🌟 **Características Principales:**
- ✅ **Interfaz intuitiva** y fácil de usar
- ✅ **Seguridad avanzada** con roles y permisos
- ✅ **Diseño responsive** para móviles y tablets
- ✅ **Reportes automáticos** en formato PDF
- ✅ **Monitoreo en tiempo real** del sistema

---

## 🔐 **ACCESO AL SISTEMA**

### 🌐 **URL de Acceso:**
```
http://localhost/pizzeria/login.php
```

### 📝 **Proceso de Login:**

1. **Abrir el navegador** y dirigirse a la URL del sistema
2. **Ingresar credenciales:**
   - **Usuario:** Tu nombre de usuario
   - **Contraseña:** Tu contraseña asignada
3. **Hacer clic** en "Iniciar sesión"
4. **Esperar** la validación y redirección automática

### 🔒 **Medidas de Seguridad:**
- **Rate Limiting:** Máximo 5 intentos de login por IP
- **Bloqueo temporal:** 15 minutos después de intentos fallidos
- **Sesiones seguras:** Timeout automático por inactividad
- **Tokens CSRF:** Protección contra ataques maliciosos

### ❌ **Solución de Problemas de Login:**
- **Credenciales incorrectas:** Verificar usuario y contraseña
- **Usuario bloqueado:** Esperar 15 minutos o contactar administrador
- **Error de conexión:** Verificar conexión a internet
- **Página no carga:** Verificar que el servidor esté funcionando

---

## 👥 **ROLES Y PERMISOS**

### 🔑 **Tipos de Usuario:**

#### 👑 **ADMINISTRADOR**
**Acceso completo a todas las funcionalidades:**
- ✅ Gestión de usuarios
- ✅ Gestión de empleados
- ✅ Gestión de sucursales
- ✅ Gestión de menús
- ✅ Gestión de pedidos
- ✅ Gestión de facturas
- ✅ Gestión de inventario
- ✅ Gestión de movimientos de inventario
- ✅ Monitoreo del sistema

#### 👔 **GERENTE**
**Acceso a funciones operativas:**
- ✅ Gestión de pedidos
- ✅ Gestión de facturas
- ✅ Gestión de inventario
- ✅ Gestión de movimientos de inventario
- ❌ Sin acceso a gestión de usuarios

#### 👨‍💼 **EMPLEADO**
**Acceso básico operativo:**
- ✅ Gestión de pedidos
- ✅ Gestión de facturas
- ❌ Sin acceso a funciones administrativas

### 🔍 **Verificar Permisos:**
Los usuarios solo ven las opciones del menú para las cuales tienen permisos. Si no ves una opción, significa que tu rol no tiene acceso a esa funcionalidad.

---

## 🏠 **INTERFAZ PRINCIPAL**

### 🎨 **Elementos de la Interfaz:**

#### 📱 **Barra de Navegación (Navbar):**
- **Logo:** Enlace a la página principal
- **Menú:** Opciones disponibles según tu rol
- **Perfil:** Acceso a tu perfil y logout

#### 🎯 **Página Principal:**
- **Dashboard:** Resumen de información importante
- **Carrusel:** Imágenes promocionales
- **Accesos rápidos:** Enlaces a funciones principales

#### 📊 **Indicadores Visuales:**
- **Spinner de pizza:** Indica operaciones en proceso
- **Mensajes de éxito:** Confirmaciones en verde
- **Mensajes de error:** Alertas en rojo
- **Badges de estado:** Indicadores de rol y estado

### 🎨 **Colores del Sistema:**
- **Azul:** Elementos principales y navegación
- **Verde:** Éxito y confirmaciones
- **Rojo:** Errores y alertas
- **Amarillo:** Advertencias
- **Gris:** Información secundaria

---

## 👥 **GESTIÓN DE USUARIOS**

> ⚠️ **Solo disponible para Administradores**

### 📍 **Acceso:**
```
Menú Principal → Usuarios
```

### ➕ **Crear Nuevo Usuario:**

1. **Hacer clic** en "Crear Nuevo Usuario"
2. **Completar formulario:**
   - **Nombre de usuario:** Único, sin espacios
   - **Contraseña:** Mínimo 8 caracteres, con mayúsculas y números
   - **Email:** Dirección válida (opcional)
   - **Rol:** Admin, Gerente o Empleado
   - **Teléfono:** Número de contacto
   - **Sucursal:** Asignar a sucursal específica
   - **Nombre y Apellido:** Datos personales
3. **Hacer clic** en "Guardar"

### ✏️ **Editar Usuario:**

1. **Buscar usuario** en la lista
2. **Hacer clic** en el ícono de editar (✏️)
3. **Modificar datos** necesarios
4. **Hacer clic** en "Actualizar"

### 🗑️ **Eliminar Usuario:**

1. **Buscar usuario** a eliminar
2. **Hacer clic** en el ícono de eliminar (🗑️)
3. **Confirmar** la eliminación
4. **Verificar** que el usuario se eliminó

### 🔄 **Activar/Desactivar Usuario:**

1. **Localizar usuario** en la lista
2. **Hacer clic** en el botón de estado
3. **Confirmar** el cambio de estado

### 📊 **Información Mostrada:**
- **ID:** Identificador único
- **Usuario:** Nombre de usuario
- **Email:** Dirección de correo
- **Rol:** Tipo de usuario (con badge de color)
- **Estado:** Activo/Inactivo
- **Sucursal:** Ubicación asignada
- **Fecha de creación:** Cuándo se creó

---

## 👨‍💼 **GESTIÓN DE EMPLEADOS**

### 📍 **Acceso:**
```
Menú Principal → Empleados
```

### ➕ **Agregar Empleado:**

1. **Hacer clic** en "Agregar Empleado"
2. **Completar información:**
   - **Nombre y Apellido:** Datos personales
   - **Correo:** Email de contacto
   - **Teléfono:** Número de contacto
   - **Fecha de Contratación:** Cuándo inició
   - **Posición:** Cargo en la empresa
   - **Salario:** Remuneración mensual
   - **Sucursal:** Ubicación de trabajo
3. **Hacer clic** en "Guardar"

### ✏️ **Editar Empleado:**

1. **Buscar empleado** en la lista
2. **Hacer clic** en "Editar"
3. **Modificar información** necesaria
4. **Guardar cambios**

### 📊 **Información de Empleados:**
- **ID:** Identificador único
- **Nombre completo:** Nombre y apellido
- **Posición:** Cargo actual
- **Sucursal:** Ubicación de trabajo
- **Fecha de contratación:** Cuándo inició
- **Salario:** Remuneración (solo visible para administradores)

### 🔗 **Vincular con Usuario:**
Los empleados pueden estar vinculados con usuarios del sistema para acceso a funcionalidades específicas.

---

## 🏢 **GESTIÓN DE SUCURSALES**

### 📍 **Acceso:**
```
Menú Principal → Sucursales
```

### ➕ **Crear Sucursal:**

1. **Hacer clic** en "Crear Sucursal"
2. **Completar datos:**
   - **Nombre:** Nombre de la sucursal
   - **Dirección:** Ubicación física
   - **Teléfono:** Número de contacto
   - **Email:** Correo electrónico
   - **Horarios:** Horas de operación
3. **Hacer clic** en "Guardar"

### ✏️ **Editar Sucursal:**

1. **Seleccionar sucursal** de la lista
2. **Hacer clic** en "Editar"
3. **Modificar información** necesaria
4. **Actualizar datos**

### 📊 **Información de Sucursales:**
- **ID:** Identificador único
- **Nombre:** Nombre de la sucursal
- **Dirección:** Ubicación completa
- **Teléfono:** Contacto telefónico
- **Estado:** Activa/Inactiva

---

## 🍕 **GESTIÓN DE MENÚS**

### 📍 **Acceso:**
```
Menú Principal → Menús
```

### ➕ **Agregar Producto al Menú:**

1. **Hacer clic** en "Agregar Producto"
2. **Completar información:**
   - **Nombre:** Nombre del producto
   - **Descripción:** Detalles del producto
   - **Precio:** Costo en quetzales (Q)
   - **Categoría:** Tipo de producto
   - **Disponibilidad:** Activo/Inactivo
   - **Imagen:** Foto del producto (opcional)
3. **Hacer clic** en "Guardar"

### ✏️ **Editar Producto:**

1. **Buscar producto** en la lista
2. **Hacer clic** en "Editar"
3. **Modificar información** necesaria
4. **Actualizar producto**

### 🗑️ **Eliminar Producto:**

1. **Localizar producto** a eliminar
2. **Hacer clic** en "Eliminar"
3. **Confirmar** eliminación

### 📊 **Información del Menú:**
- **ID:** Identificador único
- **Nombre:** Nombre del producto
- **Descripción:** Detalles del producto
- **Precio:** Costo en Q
- **Categoría:** Tipo de producto
- **Estado:** Disponible/No disponible

### 🔍 **Filtros y Búsqueda:**
- **Por categoría:** Filtrar por tipo de producto
- **Por precio:** Rango de precios
- **Por estado:** Disponible/No disponible
- **Búsqueda:** Buscar por nombre o descripción

---

## 🛒 **GESTIÓN DE PEDIDOS**

### 📍 **Acceso:**
```
Menú Principal → Pedidos
```

### ➕ **Crear Nuevo Pedido:**

1. **Hacer clic** en "Nuevo Pedido"
2. **Seleccionar cliente:**
   - **Cliente existente:** Buscar en la lista
   - **Cliente nuevo:** Crear nuevo cliente
3. **Agregar productos:**
   - **Seleccionar producto** del menú
   - **Especificar cantidad**
   - **Ver precio unitario** y subtotal
4. **Revisar pedido:**
   - **Total de productos** agregados
   - **Subtotal** por producto
   - **Total general** del pedido
5. **Confirmar pedido:**
   - **Hacer clic** en "Procesar Pedido"
   - **Ver spinner** de procesamiento
   - **Recibir confirmación** de éxito

### 📊 **Visualización de Pedidos:**

#### 📋 **Lista de Pedidos:**
- **ID del Pedido:** Identificador único
- **Fecha:** Cuándo se realizó
- **Cliente:** Nombre del cliente
- **Empleado:** Quien tomó el pedido
- **Total:** Monto en quetzales (Q)
- **Estado:** Procesado/En proceso/Cancelado

#### 🔍 **Filtros Disponibles:**
- **Por fecha:** Rango de fechas
- **Por empleado:** Quien tomó el pedido
- **Por cliente:** Cliente específico
- **Por estado:** Estado del pedido

### ✏️ **Editar Pedido:**

1. **Buscar pedido** en la lista
2. **Hacer clic** en "Editar"
3. **Modificar productos** o cantidades
4. **Actualizar totales** automáticamente
5. **Guardar cambios**

### 🗑️ **Cancelar Pedido:**

1. **Localizar pedido** a cancelar
2. **Hacer clic** en "Cancelar"
3. **Confirmar** cancelación
4. **Verificar** cambio de estado

### 💰 **Cálculo de Precios:**
- **Precio unitario:** Precio individual del producto
- **Subtotal:** Cantidad × Precio unitario
- **Total:** Suma de todos los subtotales
- **Moneda:** Quetzales (Q) guatemaltecos

### 🎨 **Características Especiales:**
- **Spinner de pizza:** Animación durante el procesamiento
- **Cálculo automático:** Totales se actualizan automáticamente
- **Validación:** Verificación de datos antes de guardar
- **Confirmaciones:** Mensajes de éxito y error

---

## 🧾 **GESTIÓN DE FACTURAS**

### 📍 **Acceso:**
```
Menú Principal → Facturas
```

### ➕ **Crear Factura:**

1. **Seleccionar pedido** para facturar
2. **Hacer clic** en "Crear Factura"
3. **Completar información:**
   - **Pedido:** Seleccionar de la lista
   - **Fecha:** Fecha de la factura
   - **Método de pago:** Efectivo, Tarjeta o Transferencia
   - **Impuestos:** Calcular automáticamente
   - **Descripción:** Detalles de la factura
   - **Sucursal:** Ubicación donde se emite
4. **Revisar totales:**
   - **Subtotal:** Monto sin impuestos
   - **Impuestos:** Cálculo automático
   - **Total:** Monto final a cobrar
5. **Hacer clic** en "Generar Factura"

### 📄 **Generar PDF:**

1. **Localizar factura** en la lista
2. **Hacer clic** en "Descargar PDF"
3. **Esperar** generación del archivo
4. **Descargar** archivo PDF

### 📊 **Información de Facturas:**
- **ID de Factura:** Identificador único
- **Pedido:** Número de pedido relacionado
- **Fecha:** Fecha de emisión
- **Cliente:** Datos del cliente
- **Empleado:** Quien emitió la factura
- **Sucursal:** Ubicación de emisión
- **Monto Total:** Cantidad en quetzales (Q)
- **Método de Pago:** Forma de pago utilizada

### ✏️ **Editar Factura:**

1. **Buscar factura** en la lista
2. **Hacer clic** en "Editar"
3. **Modificar información** necesaria
4. **Actualizar factura**

### 🗑️ **Eliminar Factura:**

1. **Localizar factura** a eliminar
2. **Hacer clic** en "Eliminar"
3. **Confirmar** eliminación

### 🔍 **Filtros y Búsqueda:**
- **Por fecha:** Rango de fechas
- **Por sucursal:** Ubicación específica
- **Por empleado:** Quien emitió
- **Por método de pago:** Tipo de pago

---

## 📦 **GESTIÓN DE INVENTARIO**

### 📍 **Acceso:**
```
Menú Principal → Inventario
```

### ➕ **Agregar Producto al Inventario:**

1. **Hacer clic** en "Agregar Producto"
2. **Completar información:**
   - **Nombre del Producto:** Nombre del artículo
   - **Cantidad:** Cantidad disponible
   - **Cantidad Mínima:** Stock mínimo requerido
   - **Fecha de Ingreso:** Cuándo se recibió
   - **Fecha de Vencimiento:** Cuándo expira (opcional)
   - **Sucursal:** Ubicación del inventario
3. **Hacer clic** en "Guardar"

### ✏️ **Editar Inventario:**

1. **Buscar producto** en la lista
2. **Hacer clic** en "Editar"
3. **Modificar cantidad** o información
4. **Actualizar inventario**

### 📊 **Información del Inventario:**
- **ID:** Identificador único
- **Producto:** Nombre del artículo
- **Cantidad:** Stock disponible
- **Mínimo:** Cantidad mínima requerida
- **Fecha de Ingreso:** Cuándo se recibió
- **Sucursal:** Ubicación del inventario
- **Estado:** Normal/Bajo stock/Agotado

### 🚨 **Alertas de Stock:**
- **Verde:** Stock normal (por encima del mínimo)
- **Amarillo:** Stock bajo (cerca del mínimo)
- **Rojo:** Stock crítico (por debajo del mínimo)

### 🔍 **Filtros Disponibles:**
- **Por sucursal:** Ubicación específica
- **Por estado:** Normal/Bajo/Agotado
- **Por producto:** Buscar artículo específico

---

## 📈 **GESTIÓN DE MOVIMIENTOS DE INVENTARIO**

### 📍 **Acceso:**
```
Menú Principal → Movimientos de Inventario
```

### ➕ **Registrar Movimiento:**

1. **Hacer clic** en "Nuevo Movimiento"
2. **Completar información:**
   - **Tipo de Movimiento:** Entrada/Salida
   - **Producto:** Seleccionar del inventario
   - **Cantidad:** Cantidad del movimiento
   - **Fecha:** Fecha del movimiento
   - **Motivo:** Razón del movimiento
   - **Sucursal:** Ubicación del movimiento
   - **Responsable:** Empleado responsable
3. **Hacer clic** en "Registrar Movimiento"

### 📊 **Tipos de Movimiento:**

#### ➕ **Entrada:**
- **Compra:** Productos comprados
- **Devolución:** Productos devueltos
- **Transferencia:** Productos recibidos de otra sucursal
- **Ajuste:** Correcciones de inventario

#### ➖ **Salida:**
- **Venta:** Productos vendidos
- **Uso interno:** Consumo interno
- **Transferencia:** Productos enviados a otra sucursal
- **Pérdida:** Productos perdidos o dañados

### 📊 **Información de Movimientos:**
- **ID:** Identificador único
- **Fecha:** Cuándo ocurrió
- **Tipo:** Entrada/Salida
- **Producto:** Artículo movido
- **Cantidad:** Cantidad del movimiento
- **Motivo:** Razón del movimiento
- **Responsable:** Empleado que registró
- **Sucursal:** Ubicación del movimiento

### 🔍 **Filtros y Búsqueda:**
- **Por fecha:** Rango de fechas
- **Por tipo:** Entrada/Salida
- **Por producto:** Artículo específico
- **Por sucursal:** Ubicación específica
- **Por responsable:** Empleado específico

---

## 👤 **PERFIL DE USUARIO**

### 📍 **Acceso:**
```
Navbar → Perfil (esquina superior derecha)
```

### 👁️ **Ver Perfil:**

1. **Hacer clic** en tu nombre en el navbar
2. **Ver información:**
   - **Nombre completo:** Tu nombre y apellido
   - **Usuario:** Nombre de usuario
   - **Email:** Dirección de correo
   - **Rol:** Tipo de usuario
   - **Sucursal:** Ubicación asignada
   - **Fecha de registro:** Cuándo se creó la cuenta

### ✏️ **Editar Perfil:**

1. **Hacer clic** en "Editar Perfil"
2. **Modificar información:**
   - **Nombre y Apellido:** Datos personales
   - **Email:** Dirección de correo
   - **Teléfono:** Número de contacto
3. **Cambiar contraseña (opcional):**
   - **Contraseña actual:** Tu contraseña actual
   - **Nueva contraseña:** Nueva contraseña (mínimo 8 caracteres)
   - **Confirmar contraseña:** Repetir nueva contraseña
4. **Hacer clic** en "Actualizar"

### 🔒 **Cambio de Contraseña:**
- **Mínimo 8 caracteres**
- **Al menos una letra mayúscula**
- **Al menos una letra minúscula**
- **Al menos un número**
- **Confirmación requerida**

### 🚪 **Cerrar Sesión:**

1. **Hacer clic** en "Cerrar Sesión"
2. **Confirmar** que deseas salir
3. **Ser redirigido** a la página de login

---

## 📊 **MONITOREO DEL SISTEMA**

> ⚠️ **Solo disponible para Administradores**

### 📍 **Acceso:**
```
http://localhost/pizzeria/system_monitor.php
```

### 🏥 **Health Checks:**

#### ✅ **Estado del Sistema:**
- **Healthy:** Sistema funcionando correctamente
- **Degraded:** Sistema con problemas menores
- **Critical:** Sistema con problemas críticos

#### 🔍 **Verificaciones Automáticas:**
- **Base de Datos:** Conexión y funcionamiento
- **Espacio en Disco:** Espacio disponible
- **Archivos Críticos:** Archivos del sistema
- **Permisos:** Permisos de directorios
- **Servicios Externos:** Conectividad

### 📊 **Métricas del Sistema:**

#### 💾 **Recursos:**
- **Memoria Actual:** Uso de memoria en MB
- **Memoria Pico:** Uso máximo de memoria
- **Límite de Memoria:** Límite configurado
- **Espacio Libre:** Espacio en disco disponible
- **Conexiones BD:** Conexiones activas a la base de datos

#### 🗂️ **Caché:**
- **Archivos Válidos:** Archivos en caché activos
- **Archivos Expirados:** Archivos en caché expirados
- **Tamaño Total:** Tamaño del caché en MB
- **Total Archivos:** Número total de archivos

### 💾 **Gestión de Backups:**

#### 📁 **Backups Disponibles:**
- **Total Backups:** Número de backups disponibles
- **Último Backup:** Fecha del último backup
- **Tamaño:** Tamaño del último backup
- **Crear Backup:** Botón para crear backup manual

#### 🔧 **Acciones Disponibles:**
- **Crear Backup:** Generar backup manual de la base de datos
- **Ver Backups:** Listar todos los backups disponibles
- **Descargar:** Descargar backup específico

### 📝 **Gestión de Logs:**

#### 📋 **Información de Logs:**
- **Archivos de Log:** Número de archivos de log
- **Tamaño Total:** Tamaño total de logs en MB
- **Limpiar Logs:** Botón para limpiar logs antiguos

#### 🔍 **Logs Disponibles:**
- **Application Log:** Logs generales de la aplicación
- **Security Log:** Logs de seguridad
- **Audit Log:** Logs de auditoría

### ⚙️ **Estadísticas de la Aplicación:**

#### 📊 **Información General:**
- **Usuarios Activos:** Número de usuarios conectados
- **Archivos de Backup:** Número de backups
- **Versión:** Versión actual del sistema
- **Entorno:** Desarrollo o Producción

### 🔄 **Actualización Automática:**
- **Auto-refresh:** La página se actualiza cada 5 minutos
- **Botón de actualización:** Actualizar manualmente
- **Tiempo real:** Información actualizada en tiempo real

---

## 🔧 **RESOLUCIÓN DE PROBLEMAS**

### ❌ **Problemas Comunes:**

#### 🚫 **Error de Login:**
**Síntomas:** No puedo acceder al sistema
**Soluciones:**
1. Verificar usuario y contraseña
2. Verificar conexión a internet
3. Limpiar caché del navegador
4. Verificar que el servidor esté funcionando
5. Contactar administrador si persiste

#### ⏱️ **Sesión Expirada:**
**Síntomas:** Me redirige al login automáticamente
**Soluciones:**
1. Hacer login nuevamente
2. No cerrar el navegador por períodos largos
3. Mantener actividad en el sistema

#### 🐌 **Sistema Lento:**
**Síntomas:** Las páginas cargan lentamente
**Soluciones:**
1. Verificar conexión a internet
2. Cerrar otras pestañas del navegador
3. Limpiar caché del navegador
4. Contactar administrador si persiste

#### 📱 **Problemas en Móvil:**
**Síntomas:** La interfaz no se ve bien en móvil
**Soluciones:**
1. Usar navegador actualizado
2. Rotar la pantalla horizontalmente
3. Hacer zoom para ver mejor
4. Usar navegador de escritorio si es posible

#### 💾 **Error al Guardar:**
**Síntomas:** No se guardan los datos
**Soluciones:**
1. Verificar que todos los campos requeridos estén completos
2. Verificar conexión a internet
3. Intentar nuevamente
4. Contactar administrador si persiste

### 🔍 **Verificar Estado del Sistema:**

#### 📊 **Health Checks:**
1. Acceder a la página de monitoreo
2. Verificar que todos los checks estén en verde
3. Si hay problemas, contactar administrador

#### 📝 **Logs del Sistema:**
1. Revisar logs en la página de monitoreo
2. Buscar errores recientes
3. Reportar problemas encontrados

### 📞 **Contacto de Soporte:**

#### 👨‍💻 **Administrador del Sistema:**
- **Email:** admin@pizza4elements.com
- **Teléfono:** [Número de contacto]
- **Horario:** [Horario de atención]

#### 📋 **Información a Proporcionar:**
- **Usuario:** Tu nombre de usuario
- **Rol:** Tu tipo de usuario
- **Descripción:** Descripción detallada del problema
- **Pasos:** Pasos para reproducir el problema
- **Navegador:** Navegador y versión utilizada
- **Dispositivo:** Tipo de dispositivo (PC, móvil, tablet)

---

## ❓ **PREGUNTAS FRECUENTES**

### 🔐 **Seguridad:**

**P: ¿Cómo cambio mi contraseña?**
R: Ve a tu perfil → Editar Perfil → Cambiar Contraseña. Necesitas tu contraseña actual y la nueva debe tener al menos 8 caracteres con mayúsculas, minúsculas y números.

**P: ¿Por qué me bloquean el acceso?**
R: Si intentas hacer login incorrectamente 5 veces, tu IP se bloquea por 15 minutos por seguridad. Espera o contacta al administrador.

**P: ¿Es seguro el sistema?**
R: Sí, el sistema tiene múltiples medidas de seguridad: hash de contraseñas, protección CSRF, rate limiting, y logging de auditoría.

### 👥 **Usuarios y Permisos:**

**P: ¿Por qué no veo algunas opciones del menú?**
R: Tu rol determina qué opciones puedes ver. Los empleados solo ven pedidos y facturas, los gerentes ven más opciones, y los administradores ven todo.

**P: ¿Cómo obtengo acceso a más funciones?**
R: Contacta al administrador para que revise tu rol y permisos. Solo los administradores pueden cambiar roles.

**P: ¿Puedo tener acceso desde múltiples dispositivos?**
R: Sí, puedes acceder desde cualquier dispositivo con internet usando tu usuario y contraseña.

### 🍕 **Funcionalidades:**

**P: ¿Cómo agrego un nuevo producto al menú?**
R: Ve a Menús → Agregar Producto. Completa el nombre, descripción, precio y categoría del producto.

**P: ¿Cómo proceso un pedido?**
R: Ve a Pedidos → Nuevo Pedido. Selecciona el cliente, agrega productos con sus cantidades, y confirma el pedido.

**P: ¿Cómo genero una factura?**
R: Ve a Facturas → Crear Factura. Selecciona el pedido y completa la información de pago.

**P: ¿Cómo controlo el inventario?**
R: Ve a Inventario para ver el stock actual, o a Movimientos de Inventario para registrar entradas y salidas.

### 📊 **Reportes y Datos:**

**P: ¿Cómo descargo un reporte en PDF?**
R: En la sección de Facturas, busca la factura y haz clic en "Descargar PDF".

**P: ¿Cómo veo las estadísticas del sistema?**
R: Los administradores pueden acceder a la página de monitoreo para ver estadísticas en tiempo real.

**P: ¿Se respaldan mis datos automáticamente?**
R: Sí, el sistema hace backups automáticos diarios de la base de datos.

### 🔧 **Técnico:**

**P: ¿Qué navegadores son compatibles?**
R: Chrome, Firefox, Safari y Edge. Se recomienda usar la versión más reciente.

**P: ¿Funciona en móviles?**
R: Sí, el sistema es responsive y funciona en móviles y tablets.

**P: ¿Necesito instalar algo en mi computadora?**
R: No, solo necesitas un navegador web y conexión a internet.

### 📞 **Soporte:**

**P: ¿Cómo reporto un problema?**
R: Contacta al administrador del sistema con detalles del problema, tu usuario, y pasos para reproducirlo.

**P: ¿Hay horarios de soporte?**
R: Contacta al administrador para conocer los horarios de soporte disponibles.

**P: ¿Qué información necesito para reportar un problema?**
R: Tu usuario, descripción del problema, pasos para reproducirlo, navegador usado, y dispositivo.

---

## 🎉 **CONCLUSIÓN**

Este manual te guía a través de todas las funcionalidades del sistema Pizza4elements. El sistema está diseñado para ser intuitivo y fácil de usar, con medidas de seguridad robustas y funcionalidades completas para la gestión de tu pizzería.

### 🎯 **Recuerda:**
- **Siempre cierra sesión** cuando termines de usar el sistema
- **Mantén tu contraseña segura** y cámbiala regularmente
- **Contacta al administrador** si tienes problemas o necesitas ayuda
- **Usa el sistema responsablemente** según tu rol y permisos

### 🚀 **¡Disfruta usando Pizza4elements!**

---

**Versión del Manual:** 1.0  
**Última Actualización:** Septiembre 2025  
**Sistema:** Pizza4elements v1.0.0  

*Este manual está diseñado para ayudarte a aprovechar al máximo todas las funcionalidades del sistema Pizza4elements.*
