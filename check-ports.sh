#!/bin/bash
# Script para verificar que los puertos necesarios estén disponibles

echo "=========================================="
echo "Verificación de Puertos - Doctor Frontera"
echo "=========================================="
echo ""

PORTS=(3307 8080 8082)
ALL_AVAILABLE=true

for port in "${PORTS[@]}"; do
    if ss -tuln | grep -q ":$port "; then
        echo "❌ Puerto $port está OCUPADO"
        echo "   Proceso usando el puerto:"
        ss -tulnp | grep ":$port " | head -1
        ALL_AVAILABLE=false
    else
        echo "✓ Puerto $port está DISPONIBLE"
    fi
done

echo ""
if [ "$ALL_AVAILABLE" = true ]; then
    echo "=========================================="
    echo "✓ Todos los puertos están disponibles"
    echo "=========================================="
    echo ""
    echo "Puertos configurados:"
    echo "  - MySQL:     3307 (interno: 3306)"
    echo "  - Nginx:     8080 (interno: 80)"
    echo "  - phpMyAdmin: 8082 (interno: 80)"
    exit 0
else
    echo "=========================================="
    echo "❌ Algunos puertos están ocupados"
    echo "=========================================="
    echo ""
    echo "Por favor, libera los puertos ocupados o modifica"
    echo "los puertos en docker-compose.yml"
    exit 1
fi


