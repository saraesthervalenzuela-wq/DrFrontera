# 🩺 Configuración de n8n para Búsqueda de Médicos con IA

## 📋 Nuevos Endpoints Agregados

Se agregaron **7 endpoints** para que la IA pueda consultar información de médicos:

| Endpoint | Descripción | Uso Principal |
|----------|-------------|---------------|
| `buscar_medicos` | Buscar médicos por filtros | "¿Hay un cardiólogo en Tijuana?" |
| `get_especialidades` | Listar especialidades | "¿Qué especialidades hay?" |
| `get_medico_detalle` | Info completa de un médico | "Cuéntame sobre el Dr. Juan" |
| `get_horarios_medico` | Horarios de atención | "¿Qué horarios tiene?" |
| `verificar_disponibilidad` | Disponibilidad en fecha | "¿Tiene espacio el viernes?" |
| `get_medicos_destacados` | Médicos destacados | "Muéstrame los mejores médicos" |
| `get_ciudades` | Ciudades disponibles | "¿En qué ciudades hay médicos?" |

---

## 🔧 Cómo Modificar el Workflow de n8n

### **Paso 1: Agregar Nodo para Detectar Consultas de Médicos**

Después del nodo **"Formatear Contexto"** y **antes** de **"OpenAI ChatGPT"**, agregar:

#### **Nodo: Code - Detectar Intención**

```javascript
// Detectar si el usuario está buscando médicos
const mensaje = $('Webhook - Recibir Mensaje').item.json.body.mensaje.toLowerCase();

// Palabras clave para búsqueda de médicos
const palabrasClaveMedicos = [
  'médico', 'doctor', 'doctora', 'especialista',
  'cardiólogo', 'pediatra', 'dermatólogo', 'ginecólogo',
  'buscar', 'encontrar', 'recomendar', 'agendar',
  'cita', 'consulta', 'disponible', 'horario'
];

// Palabras clave para especialidades
const palabrasClaveEspecialidades = [
  'especialidades', 'qué especialidades', 'especialistas',
  'tipos de médicos', 'áreas médicas'
];

// Palabras clave para médicos destacados
const palabrasClaveDestacados = [
  'mejores médicos', 'destacados', 'recomendados',
  'top médicos', 'populares'
];

const buscarMedicos = palabrasClaveMedicos.some(palabra => mensaje.includes(palabra));
const buscarEspecialidades = palabrasClaveEspecialidades.some(palabra => mensaje.includes(palabra));
const buscarDestacados = palabrasClaveDestacados.some(palabra => mensaje.includes(palabra));

// Extraer especialidad del mensaje (si existe)
const especialidades = [
  'cardiólogo', 'cardiología', 'corazón',
  'pediatra', 'pediatría', 'niños',
  'dermatólogo', 'dermatología', 'piel',
  'ginecólogo', 'ginecología', 'mujer',
  'oftalmólogo', 'oftalmología', 'ojos',
  'traumatólogo', 'traumatología', 'huesos',
  'psiquiatra', 'psiquiatría', 'mental',
  'neurólogo', 'neurología', 'nervios'
];

let especialidadDetectada = '';
for (const esp of especialidades) {
  if (mensaje.includes(esp)) {
    // Normalizar a nombre de especialidad
    if (esp.includes('cardio')) especialidadDetectada = 'Cardiología';
    else if (esp.includes('pediatr')) especialidadDetectada = 'Pediatría';
    else if (esp.includes('dermato')) especialidadDetectada = 'Dermatología';
    else if (esp.includes('gineco')) especialidadDetectada = 'Ginecología';
    else if (esp.includes('oftalmo')) especialidadDetectada = 'Oftalmología';
    else if (esp.includes('traumato')) especialidadDetectada = 'Traumatología';
    else if (esp.includes('psiquiatr')) especialidadDetectada = 'Psiquiatría';
    else if (esp.includes('neuro')) especialidadDetectada = 'Neurología';
    break;
  }
}

// Extraer ciudad del mensaje
const ciudades = ['tijuana', 'mexicali', 'ensenada', 'rosarito', 'tecate'];
let ciudadDetectada = '';
for (const ciudad of ciudades) {
  if (mensaje.includes(ciudad)) {
    ciudadDetectada = ciudad.charAt(0).toUpperCase() + ciudad.slice(1);
    break;
  }
}

return [{
  json: {
    ...items[0].json,
    intencion: {
      buscar_medicos: buscarMedicos,
      buscar_especialidades: buscarEspecialidades,
      buscar_destacados: buscarDestacados
    },
    filtros: {
      especialidad: especialidadDetectada,
      ciudad: ciudadDetectada
    },
    requiere_consulta_bd: buscarMedicos || buscarEspecialidades || buscarDestacados
  }
}];
```

---

### **Paso 2: Agregar Nodo IF para Bifurcación**

#### **Nodo: IF - ¿Requiere Consultar BD de Médicos?**

**Condición:**
```
{{ $json.requiere_consulta_bd }} equals true
```

---

### **Paso 3: Agregar Nodos de Consulta (Rama TRUE)**

#### **Opción A: Buscar Médicos**

**Nodo: IF - ¿Buscar Médicos?**
```
{{ $json.intencion.buscar_medicos }} equals true
```

**Si TRUE → Nodo: HTTP Request - Buscar Médicos**

```javascript
Method: POST
URL: https://doctorfrontera.com/api/n8n-chat.php
Headers: {
  "X-N8N-Token": "a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77",
  "Content-Type": "application/json"
}
Body: {
  "action": "buscar_medicos",
  "especialidad": "{{ $json.filtros.especialidad }}",
  "ciudad": "{{ $json.filtros.ciudad }}",
  "verificado": 1,
  "limit": 5
}
```

---

#### **Opción B: Listar Especialidades**

**Nodo: IF - ¿Listar Especialidades?**
```
{{ $json.intencion.buscar_especialidades }} equals true
```

**Si TRUE → Nodo: HTTP Request - Get Especialidades**

```javascript
Method: POST
URL: https://doctorfrontera.com/api/n8n-chat.php
Headers: {
  "X-N8N-Token": "a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77",
  "Content-Type": "application/json"
}
Body: {
  "action": "get_especialidades",
  "con_conteo": true
}
```

---

#### **Opción C: Médicos Destacados**

**Nodo: IF - ¿Médicos Destacados?**
```
{{ $json.intencion.buscar_destacados }} equals true
```

**Si TRUE → Nodo: HTTP Request - Get Destacados**

```javascript
Method: POST
URL: https://doctorfrontera.com/api/n8n-chat.php
Headers: {
  "X-N8N-Token": "a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77",
  "Content-Type": "application/json"
}
Body: {
  "action": "get_medicos_destacados",
  "limit": 5,
  "solo_verificados": true
}
```

---

### **Paso 4: Formatear Respuesta de BD para IA**

**Nodo: Code - Formatear Datos de Médicos**

```javascript
// Obtener resultados de la consulta a BD
const apiResponse = items[0].json;
const data = apiResponse.data || {};

let contextoMedicos = "";

// Si hay médicos en la respuesta
if (data.medicos && data.medicos.length > 0) {
  contextoMedicos = "\n\n=== MÉDICOS ENCONTRADOS ===\n\n";
  
  data.medicos.forEach((medico, index) => {
    contextoMedicos += `${index + 1}. ${medico.nombre_medico}\n`;
    contextoMedicos += `   Especialidad: ${medico.especialidad}\n`;
    contextoMedicos += `   Ciudad: ${medico.ciudad_completa || medico.ciudad}\n`;
    contextoMedicos += `   Verificado: ${medico.verificado ? '✅ Sí' : '❌ No'}\n`;
    contextoMedicos += `   Destacado: ${medico.mostrar_en_inicio ? '⭐ Sí' : 'No'}\n`;
    contextoMedicos += `   Calificación: ${medico.calificacion_promedio || 'N/A'} ⭐\n`;
    contextoMedicos += `   Precio consulta: $${medico.precio_consulta || 'No especificado'}\n`;
    contextoMedicos += `   Consulta online: ${medico.consulta_online ? '💻 Sí' : 'No'}\n`;
    contextoMedicos += `   Consulta presencial: ${medico.consulta_presencial ? '🏥 Sí' : 'No'}\n`;
    contextoMedicos += `   Años de experiencia: ${medico.anos_experiencia || 'N/A'}\n`;
    contextoMedicos += `   Link: https://doctorfrontera.com/medicos/perfil.php?slug=${medico.slug}\n\n`;
  });
  
  contextoMedicos += `Total encontrados: ${data.total}\n`;
}

// Si hay especialidades
if (data.especialidades && data.especialidades.length > 0) {
  contextoMedicos = "\n\n=== ESPECIALIDADES DISPONIBLES ===\n\n";
  
  data.especialidades.forEach((esp, index) => {
    contextoMedicos += `${index + 1}. ${esp.nombre} (${esp.total_medicos} médicos)\n`;
  });
}

// Si hay médicos destacados
if (data.medicos_destacados && data.medicos_destacados.length > 0) {
  contextoMedicos = "\n\n=== MÉDICOS DESTACADOS ===\n\n";
  
  data.medicos_destacados.forEach((medico, index) => {
    contextoMedicos += `${index + 1}. ${medico.nombre_medico} - ${medico.especialidad}\n`;
    contextoMedicos += `   Ciudad: ${medico.ciudad}\n`;
    contextoMedicos += `   Calificación: ${medico.calificacion_promedio} ⭐ (${medico.total_resenas} reseñas)\n`;
    contextoMedicos += `   Link: https://doctorfrontera.com/medicos/perfil.php?slug=${medico.slug}\n\n`;
  });
}

// Combinar con contexto original
const contextoOriginal = $('Formatear Contexto').item.json.contexto;

return [{
  json: {
    contexto: contextoOriginal + contextoMedicos,
    mensaje_actual: $('Formatear Contexto').item.json.mensaje_actual,
    ticket_id: $('Formatear Contexto').item.json.ticket_id,
    usuario_id: $('Formatear Contexto').item.json.usuario_id,
    tiene_datos_medicos: contextoMedicos.length > 0
  }
}];
```

---

### **Paso 5: Modificar Prompt de OpenAI**

En el nodo **"OpenAI ChatGPT"**, actualizar el **System Message**:

```
Eres un asistente virtual de soporte para **Doctor Frontera**, una plataforma médica en México.

## 🎯 TU MISIÓN:
- Ayudar con información sobre servicios médicos
- **Recomendar médicos según especialidad y ciudad**
- Explicar cómo agendar citas
- Resolver problemas técnicos de la plataforma
- Gestión de cuentas de usuario

## 📊 DATOS DISPONIBLES:
Cuando el usuario pregunte por médicos, recibirás una lista con:
- Nombre completo del médico
- Especialidad
- Ciudad
- Verificación (✅ verificado o no)
- Calificación promedio
- Precio de consulta
- Disponibilidad (online/presencial)
- Link directo al perfil

## 📋 INSTRUCCIONES PARA RECOMENDAR MÉDICOS:

1. **Si hay médicos en el contexto:**
   - Presenta los médicos de forma amigable
   - Menciona su especialidad y ubicación
   - Destaca si están verificados ✅
   - Incluye el link para agendar: "Puedes agendar aquí: [link]"
   - Si tienen buena calificación, menciónalo

2. **Si NO hay médicos disponibles:**
   - Di amablemente que no encontraste médicos con esos filtros
   - Sugiere ampliar la búsqueda (otras ciudades o especialidades)
   - Ofrece mostrar especialidades disponibles

3. **Formato de Respuesta:**
   ```
   Encontré estos médicos para ti:
   
   🩺 Dr. Juan Pérez - Cardiología
   📍 Tijuana | ✅ Verificado
   ⭐ 4.8 (12 reseñas)
   💰 $500 MXN
   🔗 Agendar: [link]
   
   ¿Te gustaría saber más sobre alguno?
   ```

## 🔑 CASOS ESPECIALES:
- Si preguntan por horarios específicos, recomienda visitar el perfil del médico
- Si quieren agendar, proporciona el link directo
- Si buscan especialidad no disponible, sugiere alternativas

## 💬 TONO:
- Amable y profesional
- Conciso pero informativo
- Usa emojis moderadamente 😊
- Español de México

---

{{ $json.contexto }}
```

---

## 🧪 Ejemplos de Uso

### **Ejemplo 1: Búsqueda por Especialidad**

**Usuario:** "Necesito un cardiólogo"

**n8n detecta:**
- `buscar_medicos: true`
- `especialidad: "Cardiología"`

**API responde:**
```json
{
  "success": true,
  "data": {
    "medicos": [
      {
        "nombre_medico": "Dr. Juan Pérez",
        "especialidad": "Cardiología",
        "ciudad_completa": "Tijuana",
        "verificado": 1,
        "calificacion_promedio": 4.8,
        "precio_consulta": 800,
        "slug": "dr-juan-perez"
      }
    ],
    "total": 1
  }
}
```

**IA responde:**
```
¡Encontré un cardiólogo excelente para ti! 🩺

Dr. Juan Pérez - Cardiología
📍 Tijuana | ✅ Verificado
⭐ 4.8 de calificación
💰 $800 MXN por consulta

Puedes agendar tu cita aquí:
https://doctorfrontera.com/medicos/perfil.php?slug=dr-juan-perez

¿Te gustaría saber más detalles o prefieres buscar en otra ciudad?
```

---

### **Ejemplo 2: Búsqueda por Ciudad y Especialidad**

**Usuario:** "¿Hay pediatras en Mexicali?"

**n8n detecta:**
- `buscar_medicos: true`
- `especialidad: "Pediatría"`
- `ciudad: "Mexicali"`

**API responde:** Lista de pediatras en Mexicali

**IA responde:** Presenta la lista formateada con links

---

### **Ejemplo 3: Listar Especialidades**

**Usuario:** "¿Qué especialidades tienen?"

**n8n detecta:**
- `buscar_especialidades: true`

**API responde:**
```json
{
  "success": true,
  "data": {
    "especialidades": [
      {"nombre": "Cardiología", "total_medicos": 5},
      {"nombre": "Pediatría", "total_medicos": 8},
      {"nombre": "Dermatología", "total_medicos": 3}
    ]
  }
}
```

**IA responde:**
```
Tenemos médicos en estas especialidades:

🩺 Cardiología (5 médicos)
👶 Pediatría (8 médicos)
🧴 Dermatología (3 médicos)

¿Te interesa alguna especialidad en particular?
```

---

## 📝 Checklist de Implementación

- [ ] Agregar nodo "Detectar Intención"
- [ ] Agregar nodo IF para bifurcación
- [ ] Agregar nodos HTTP Request para cada tipo de consulta
- [ ] Agregar nodo "Formatear Datos de Médicos"
- [ ] Actualizar System Message de OpenAI
- [ ] Probar con mensajes de ejemplo
- [ ] Verificar que los links funcionen
- [ ] Ajustar detección de palabras clave según uso real

---

## 🔧 Pruebas Recomendadas

```bash
# Probar endpoint directamente
curl -X POST https://doctorfrontera.com/api/n8n-chat.php \
  -H "Content-Type: application/json" \
  -H "X-N8N-Token: a2bf8b5e34594807b7f8350056239babd9f69323881d96238cd2cd8709840c77" \
  -d '{
    "action": "buscar_medicos",
    "especialidad": "Cardiología",
    "ciudad": "Tijuana",
    "limit": 3
  }'
```

**Mensajes de prueba en el widget:**
1. "Necesito un cardiólogo en Tijuana"
2. "¿Qué especialidades hay disponibles?"
3. "Muéstrame los mejores médicos"
4. "¿Hay pediatras verificados?"
5. "Busco un dermatólogo"

---

## 📊 Estructura del Workflow Actualizado

```
1. [Webhook Trigger]
   ↓
2. [API - Procesar Mensaje]
   ↓
3. [Formatear Contexto]
   ↓
4. [Code - Detectar Intención] ← NUEVO
   ↓
5. [IF - ¿Requiere Consultar BD?] ← NUEVO
   ├─ TRUE → 6. [IF - ¿Qué buscar?]
   │          ├─ Médicos → [HTTP - Buscar Médicos]
   │          ├─ Especialidades → [HTTP - Get Especialidades]
   │          └─ Destacados → [HTTP - Get Destacados]
   │          ↓
   │       7. [Code - Formatear Datos]
   │          ↓
   └─ FALSE → (salta al siguiente paso)
   ↓
8. [OpenAI ChatGPT] (con contexto enriquecido)
   ↓
9. [Guardar Respuesta]
   ↓
10. [Respond to Webhook]
```

---

¡Con esta configuración, tu chatbot podrá ayudar a los usuarios a encontrar médicos! 🎉


