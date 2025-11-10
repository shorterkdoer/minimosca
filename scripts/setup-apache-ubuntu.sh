#!/bin/bash

# Script para configurar Apache para Light PHP Framework
# Uso: ./setup-apache.sh [dev|prod]

set -e

CONFIG_TYPE=${1:-dev}
FRAMEWORK_PATH="/var/www/light-framework"
SITES_AVAILABLE="/etc/apache2/sites-available"

echo "🔧 Configurando Apache para Light PHP Framework ($CONFIG_TYPE)"

# Verificar si es root
if [ "$EUID" -ne 0 ]; then
    echo "❌ Por favor, ejecuta como root: sudo $0"
    exit 1
fi

# Verificar Apache instalado
if ! command -v apache2 &> /dev/null; then
    echo "❌ Apache2 no está instalado"
    exit 1
fi

case $CONFIG_TYPE in
    "dev")
        CONFIG_FILE="light-framework-dev.conf"
        DOCUMENT_ROOT="$FRAMEWORK_PATH/public"
        ;;
    "prod")
        CONFIG_FILE="light-framework-prod.conf"
        DOCUMENT_ROOT="$FRAMEWORK_PATH/production/public"
        ;;
    *)
        echo "❌ Tipo de configuración inválido. Usa: dev o prod"
        exit 1
        ;;
esac

# Crear directorios si no existen
echo "📁 Creando directorios..."
mkdir -p $DOCUMENT_ROOT
mkdir -p $FRAMEWORK_PATH/storage/logs
mkdir -p $FRAMEWORK_PATH/storage/cache

# Configurar permisos
echo "🔐 Configurando permisos..."
chown -R www-data:www-data $FRAMEWORK_PATH/storage
chmod -R 755 $FRAMEWORK_PATH/storage
chmod -R 755 $DOCUMENT_ROOT

# Habilitar módulos necesarios
echo "⚙️  Habilitando módulos Apache..."
a2enmod rewrite
a2enmod headers
a2enmod expires
a2enmod deflate

if [ "$CONFIG_TYPE" = "prod" ]; then
    a2enmod ssl
    a2enmod http2
fi

# Copiar configuración
echo "📄 Configurando VirtualHost..."
cp $CONFIG_FILE $SITES_AVAILABLE/

# Deshabilitar sitio por defecto
echo "🚫 Deshabilitando sitio por defecto..."
a2dissite 000-default.conf

# Habilitar nuestro sitio
echo "✅ Habilitando sitio Light Framework..."
a2ensite $CONFIG_FILE

# Configurar hosts local para desarrollo
if [ "$CONFIG_TYPE" = "dev" ]; then
    echo "🌐 Configurando /etc/hosts para desarrollo..."
    if ! grep -q "framework.local" /etc/hosts; then
        echo "127.0.0.1 framework.local" >> /etc/hosts
        echo "127.0.0.1 www.framework.local" >> /etc/hosts
        echo "127.0.0.1 tenant1.framework.local" >> /etc/hosts
        echo "127.0.0.1 tenant2.framework.local" >> /etc/hosts
        echo "127.0.0.1 admin.framework.local" >> /etc/hosts
    fi
fi

# Reiniciar Apache
echo "🔄 Reiniciando Apache..."
systemctl restart apache2

echo "🎉 Configuración completada!"
echo "📝 VirtualHost: $CONFIG_FILE"
echo "🌐 URL: http://framework.local (dev) o https://mi-aplicacion.com (prod)"
echo "📁 DocumentRoot: $DOCUMENT_ROOT"