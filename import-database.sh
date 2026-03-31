#!/bin/bash
# Script para importar la base de datos de Doctor Frontera

set -e

echo "=========================================="
echo "Importación de Base de Datos - Doctor Frontera"
echo "=========================================="

# Verificar que Docker esté corriendo
if ! docker ps > /dev/null 2>&1; then
    echo "ERROR: Docker no está corriendo. Por favor, inicia Docker primero."
    exit 1
fi

# Verificar que el contenedor MySQL esté corriendo
if ! docker ps | grep -q "doctor_frontera_mysql"; then
    echo "ERROR: El contenedor doctor_frontera_mysql no está corriendo."
    echo "Por favor, ejecuta primero: docker-compose up -d"
    exit 1
fi

echo "Esperando a que MySQL esté listo..."
sleep 5

# Buscar archivo SQL
SQL_FILE_GZ="./base de datos/vacunam1_vacunam1.sql.gz"
SQL_FILE="./base de datos/vacunam1_vacunam1.sql"

if [ -f "$SQL_FILE_GZ" ]; then
    echo "Descomprimiendo archivo SQL..."
    gunzip -c "$SQL_FILE_GZ" | docker exec -i doctor_frontera_mysql mysql -uroot -prootpassword vacunam1_doctor_frontera
    echo "✓ Base de datos importada exitosamente desde archivo comprimido"
elif [ -f "$SQL_FILE" ]; then
    echo "Importando archivo SQL..."
    docker exec -i doctor_frontera_mysql mysql -uroot -prootpassword vacunam1_doctor_frontera < "$SQL_FILE"
    echo "✓ Base de datos importada exitosamente"
else
    echo "ERROR: No se encontró el archivo SQL en:"
    echo "  - $SQL_FILE_GZ"
    echo "  - $SQL_FILE"
    exit 1
fi

# Verificar importación
echo ""
echo "Verificando importación..."
TABLE_COUNT=$(docker exec doctor_frontera_mysql mysql -uroot -prootpassword -e "USE vacunam1_doctor_frontera; SHOW TABLES;" | wc -l)
echo "Tablas en la base de datos: $((TABLE_COUNT - 1))"
echo ""
echo "=========================================="
echo "✓ Importación completada exitosamente!"
echo "=========================================="


