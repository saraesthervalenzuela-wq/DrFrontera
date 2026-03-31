#!/bin/bash
# Script para probar los endpoints de médicos de la API n8n-chat.php
# Doctor Frontera

TOKEN="a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77"
API_URL="https://doctorfrontera.com/api/n8n-chat.php"

echo "╔══════════════════════════════════════════════════════════╗"
echo "║                                                            ║"
echo "║     PRUEBAS DE ENDPOINTS DE MÉDICOS - Doctor Frontera    ║"
echo "║                                                            ║"
echo "╚══════════════════════════════════════════════════════════╝"
echo ""

# Test 1: Buscar médicos por especialidad
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "1️⃣  TEST: Buscar Cardiólogos"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -s -X POST "$API_URL" \
  -H "X-N8N-Token: $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "action": "buscar_medicos",
    "especialidad": "Cardiología",
    "limit": 3
  }' | jq '.'
echo ""
echo ""

# Test 2: Buscar médicos por ciudad
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "2️⃣  TEST: Buscar Médicos en Tijuana"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -s -X POST "$API_URL" \
  -H "X-N8N-Token: $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "action": "buscar_medicos",
    "ciudad": "Tijuana",
    "limit": 3
  }' | jq '.'
echo ""
echo ""

# Test 3: Buscar solo médicos verificados
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "3️⃣  TEST: Buscar Solo Médicos Verificados"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -s -X POST "$API_URL" \
  -H "X-N8N-Token: $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "action": "buscar_medicos",
    "verificado": 1,
    "limit": 3
  }' | jq '.'
echo ""
echo ""

# Test 4: Obtener especialidades
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "4️⃣  TEST: Listar Especialidades Disponibles"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -s -X POST "$API_URL" \
  -H "X-N8N-Token: $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "action": "get_especialidades",
    "con_conteo": true
  }' | jq '.'
echo ""
echo ""

# Test 5: Médicos destacados
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "5️⃣  TEST: Médicos Destacados"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -s -X POST "$API_URL" \
  -H "X-N8N-Token: $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "action": "get_medicos_destacados",
    "limit": 5,
    "solo_verificados": true
  }' | jq '.'
echo ""
echo ""

# Test 6: Obtener ciudades
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "6️⃣  TEST: Listar Ciudades con Médicos"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -s -X POST "$API_URL" \
  -H "X-N8N-Token: $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "action": "get_ciudades"
  }' | jq '.'
echo ""
echo ""

# Test 7: Health check
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "7️⃣  TEST: Health Check"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
curl -s -X POST "$API_URL" \
  -H "X-N8N-Token: $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "action": "health"
  }' | jq '.'
echo ""
echo ""

echo "╔══════════════════════════════════════════════════════════╗"
echo "║                 ✅ PRUEBAS COMPLETADAS                    ║"
echo "╚══════════════════════════════════════════════════════════╝"


