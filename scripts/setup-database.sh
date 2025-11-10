#!/bin/bash

# Script para configurar la base de datos del framework
set -e

echo "🗄️  Configurando base de datos para Minimosca Framework"

# Verificar si MySQL/MariaDB está corriendo
if ! systemctl is-active --quiet mysql && ! systemctl is-active --quiet mariadb; then
    echo "❌ MySQL/MariaDB no está corriendo"
    exit 1
fi

# Configuración
DB_HOST="localhost"
DB_USER="root"
DB_PASS=""
DB_MAIN="minimoscadb"
DB_TENANT_DEFAULT="mmosca_tenant_default"
DB_TENANT_EJEMPLO="mmosca_tenant_ejemplo"

# Función para ejecutar consultas MySQL
mysql_exec() {
    if [ -z "$DB_PASS" ]; then
        mysql -h $DB_HOST -u $DB_USER -e "$1"
    else
        mysql -h $DB_HOST -u $DB_USER -p$DB_PASS -e "$1"
    fi
}

# Crear base de datos principal
echo "📦 Creando base de datos principal..."
mysql_exec "CREATE DATABASE IF NOT EXISTS $DB_MAIN CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Crear bases de datos para tenants
echo "🏢 Creando bases de datos para tenants..."
mysql_exec "CREATE DATABASE IF NOT EXISTS $DB_TENANT_DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql_exec "CREATE DATABASE IF NOT EXISTS $DB_TENANT_EJEMPLO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Ejecutar migraciones
echo "🔄 Ejecutando migraciones..."
cd /var/www/minimosca
php migrate.php migrate

echo "✅ Base de datos configurada correctamente"
echo "📊 Bases de datos creadas:"
echo "   - $DB_MAIN (sistema principal)"
echo "   - $DB_TENANT_DEFAULT (tenant por defecto)"
echo "   - $DB_TENANT_EJEMPLO (tenant ejemplo)"
echo ""
echo "👤 Credenciales de acceso:"
echo "   Email: admin@framework.local"
echo "   Password: admin123"