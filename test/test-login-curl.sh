#!/bin/bash

echo "=== Test de Login con CURL ==="
echo ""

# Colores para output
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# URL base
BASE_URL="http://admin.minimosca.local"

# Archivo temporal para cookies
COOKIE_FILE="/tmp/minimosca_cookies.txt"
rm -f $COOKIE_FILE

echo "1. Obteniendo página de login..."
LOGIN_PAGE=$(curl -s -c $COOKIE_FILE "${BASE_URL}/login")

if echo "$LOGIN_PAGE" | grep -q "Iniciar Sesión"; then
    echo -e "${GREEN}✓${NC} Página de login cargada correctamente"
else
    echo -e "${RED}✗${NC} Error al cargar página de login"
    exit 1
fi

echo ""
echo "2. Enviando credenciales de login..."
echo "   Email: admin@minimosca.local"
echo "   Password: admin123"

# Realizar login
LOGIN_RESPONSE=$(curl -s -L -c $COOKIE_FILE -b $COOKIE_FILE \
    -X POST "${BASE_URL}/login" \
    -d "email=admin@minimosca.local" \
    -d "password=admin123" \
    -d "remember=0" \
    -w "\nHTTP_CODE:%{http_code}\nREDIRECT_URL:%{redirect_url}\n")

HTTP_CODE=$(echo "$LOGIN_RESPONSE" | grep "HTTP_CODE:" | cut -d: -f2)
REDIRECT_URL=$(echo "$LOGIN_RESPONSE" | grep "REDIRECT_URL:" | cut -d: -f2-)

echo ""
echo "3. Resultado del login:"
echo "   HTTP Code: $HTTP_CODE"
echo "   Redirect URL: $REDIRECT_URL"

# Verificar si hay error en la respuesta
if echo "$LOGIN_RESPONSE" | grep -q "Credenciales inválidas"; then
    echo -e "${RED}✗${NC} Login fallido - Credenciales inválidas"
    exit 1
fi

# Verificar si redirige a dashboard
if echo "$LOGIN_RESPONSE" | grep -q "dashboard\|Dashboard"; then
    echo -e "${GREEN}✓${NC} Login exitoso - Redirigido a dashboard"
else
    echo -e "${YELLOW}?${NC} Respuesta inesperada"
fi

echo ""
echo "4. Verificando sesión - Intentando acceder a /dashboard..."

DASHBOARD_RESPONSE=$(curl -s -L -b $COOKIE_FILE "${BASE_URL}/dashboard" -w "\nHTTP_CODE:%{http_code}\n")
DASHBOARD_HTTP_CODE=$(echo "$DASHBOARD_RESPONSE" | grep "HTTP_CODE:" | cut -d: -f2)

echo "   HTTP Code: $DASHBOARD_HTTP_CODE"

# Verificar si se redirige de vuelta a login (loop)
if echo "$DASHBOARD_RESPONSE" | grep -q "Iniciar Sesión"; then
    echo -e "${RED}✗✗✗ LOOP DETECTADO - Redirigido de vuelta a login${NC}"
    echo ""
    echo "La sesión no persiste después del login."
    exit 1
elif echo "$DASHBOARD_RESPONSE" | grep -q "dashboard\|Dashboard"; then
    echo -e "${GREEN}✓✓✓ SESIÓN VÁLIDA - Dashboard cargado correctamente${NC}"
    echo ""
    echo -e "${GREEN}=== LOGIN FIX EXITOSO ===${NC}"
    exit 0
else
    echo -e "${YELLOW}? Respuesta inesperada del dashboard${NC}"
    echo ""
    echo "Primeros 200 caracteres de la respuesta:"
    echo "$DASHBOARD_RESPONSE" | head -c 200
fi

echo ""
echo "5. Contenido de cookies:"
cat $COOKIE_FILE

# Limpiar
rm -f $COOKIE_FILE

echo ""
echo "=== Fin del Test ==="
