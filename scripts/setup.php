<?php
/**
 * Script de configuración para Railway
 * Este script se ejecuta automáticamente después de la instalación
 */

echo "🚀 Configurando Pizza4elements para Railway...\n";

// Crear directorios necesarios si no existen
$directories = [
    'logs',
    'cache',
    'uploads',
    'backups'
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✅ Directorio creado: $dir\n";
        } else {
            echo "❌ Error al crear directorio: $dir\n";
        }
    } else {
        echo "ℹ️  Directorio ya existe: $dir\n";
    }
}

// Configurar permisos
$permissions = [
    'logs' => 0755,
    'cache' => 0755,
    'uploads' => 0755,
    'backups' => 0755
];

foreach ($permissions as $dir => $perm) {
    if (is_dir($dir)) {
        chmod($dir, $perm);
        echo "✅ Permisos configurados para: $dir\n";
    }
}

// Crear archivo .env si no existe
if (!file_exists('.env') && file_exists('env.example')) {
    copy('env.example', '.env');
    echo "✅ Archivo .env creado desde env.example\n";
}

// Verificar extensiones PHP requeridas
$required_extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'session'];
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_extensions[] = $ext;
    }
}

if (!empty($missing_extensions)) {
    echo "⚠️  Extensiones PHP faltantes: " . implode(', ', $missing_extensions) . "\n";
    echo "   Railway debería instalarlas automáticamente.\n";
} else {
    echo "✅ Todas las extensiones PHP requeridas están disponibles\n";
}

echo "🎉 Configuración completada para Railway\n";
echo "📋 Próximos pasos:\n";
echo "   1. Configurar variables de entorno en Railway\n";
echo "   2. Importar base de datos\n";
echo "   3. Verificar que la aplicación funcione correctamente\n";
