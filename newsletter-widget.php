<?php
/**
 * Widget de Newsletter - Doctor Frontera
 * Componente reutilizable para suscripción al newsletter
 */

// Obtener categorías para el formulario
$db = getDB();
$categoriasNewsletter = $db->select("SELECT id, nombre, color FROM categorias_noticias WHERE activo = 1 ORDER BY nombre");
?>

<!-- Newsletter Widget -->
<div class="newsletter-widget" id="newsletterWidget">
    <div class="newsletter-header">
        <div class="newsletter-icon">
            <i class="fas fa-envelope-open-text"></i>
        </div>
        <h4>📧 Newsletter Médico</h4>
        <p>Recibe las últimas noticias y artículos médicos directamente en tu correo</p>
    </div>
    
    <form id="newsletterForm" class="newsletter-form">
        <input type="hidden" name="action" value="suscribir">
        <input type="hidden" name="ajax" value="1">
        
        <div class="form-step" id="step1">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" class="form-control" id="nombre_newsletter" name="nombre" 
                               placeholder="Tu nombre" required>
                        <label for="nombre_newsletter">
                            <i class="fas fa-user me-2"></i>Tu nombre
                        </label>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email_newsletter" name="email" 
                               placeholder="tu@email.com" required>
                        <label for="email_newsletter">
                            <i class="fas fa-envelope me-2"></i>Tu email
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="newsletter-frecuencia mt-3">
                <label class="form-label fw-bold">
                    <i class="fas fa-clock me-2"></i>¿Con qué frecuencia quieres recibir nuestro newsletter?
                </label>
                <div class="frecuencia-options">
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="frecuencia" 
                               id="frecuencia_semanal" value="semanal" checked>
                        <label class="form-check-label" for="frecuencia_semanal">
                            <i class="fas fa-calendar-week me-1"></i>
                            <strong>Semanal</strong>
                            <small class="d-block text-muted">Recomendado</small>
                        </label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="frecuencia" 
                               id="frecuencia_diario" value="diario">
                        <label class="form-check-label" for="frecuencia_diario">
                            <i class="fas fa-calendar-day me-1"></i>
                            <strong>Diario</strong>
                            <small class="d-block text-muted">Más frecuente</small>
                        </label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="frecuencia" 
                               id="frecuencia_mensual" value="mensual">
                        <label class="form-check-label" for="frecuencia_mensual">
                            <i class="fas fa-calendar-alt me-1"></i>
                            <strong>Mensual</strong>
                            <small class="d-block text-muted">Menos frecuente</small>
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="step-actions mt-4">
                <button type="button" class="btn btn-primary w-100" onclick="irAPaso2()">
                    Continuar <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </div>
        </div>
        
        <div class="form-step" id="step2" style="display: none;">
            <div class="step-header">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="volverAPaso1()">
                    <i class="fas fa-arrow-left me-1"></i>Volver
                </button>
                <h6 class="mb-3">
                    <i class="fas fa-tags me-2"></i>Selecciona tus áreas de interés (opcional)
                </h6>
            </div>
            
            <div class="categorias-grid">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="todas_categorias" 
                           onchange="toggleTodasCategorias()">
                    <label class="form-check-label fw-bold" for="todas_categorias">
                        <i class="fas fa-list me-2"></i>Todas las categorías
                    </label>
                </div>
                <hr>
                
                <?php foreach ($categoriasNewsletter as $categoria): ?>
                <div class="form-check categoria-item">
                    <input class="form-check-input categoria-checkbox" type="checkbox" 
                           name="categorias[]" value="<?php echo $categoria['id']; ?>" 
                           id="categoria_<?php echo $categoria['id']; ?>">
                    <label class="form-check-label" for="categoria_<?php echo $categoria['id']; ?>">
                        <span class="categoria-dot" 
                              style="background-color: <?php echo $categoria['color']; ?>"></span>
                        <?php echo htmlspecialchars($categoria['nombre']); ?>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="step-actions mt-4">
                <button type="submit" class="btn btn-success w-100" id="submitNewsletter">
                    <i class="fas fa-paper-plane me-2"></i>¡Suscribirme al Newsletter!
                </button>
                <small class="text-muted d-block text-center mt-2">
                    Recibirás un email de confirmación
                </small>
            </div>
        </div>
    </form>
    
    <!-- Success State -->
    <div id="successState" class="newsletter-success" style="display: none;">
        <div class="success-animation">
            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
        </div>
        <h5>¡Suscripción exitosa!</h5>
        <p class="text-muted">
            Hemos enviado un correo de confirmación a tu email. 
            Haz clic en el enlace para activar tu suscripción.
        </p>
        <button class="btn btn-outline-primary btn-sm" onclick="resetWidget()">
            <i class="fas fa-plus me-1"></i>Suscribir otro email
        </button>
    </div>
    
    <!-- Newsletter Features -->
    <div class="newsletter-features mt-4">
        <div class="feature-item">
            <i class="fas fa-shield-alt text-success"></i>
            <span>Sin spam, solo contenido médico de calidad</span>
        </div>
        <div class="feature-item">
            <i class="fas fa-times-circle text-muted"></i>
            <span>Puedes desuscribirte en cualquier momento</span>
        </div>
        <div class="feature-item">
            <i class="fas fa-user-md text-primary"></i>
            <span>Contenido curado por profesionales médicos</span>
        </div>
    </div>
</div>

<style>
.newsletter-widget {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 2px solid #e9ecef;
    border-radius: 15px;
    padding: 2rem;
    margin: 2rem 0;
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}

.newsletter-widget:hover {
    border-color: #3498db;
    box-shadow: 0 8px 25px rgba(52, 152, 219, 0.15);
}

.newsletter-widget::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #3498db, #2ecc71, #f39c12);
}

.newsletter-header {
    text-align: center;
    margin-bottom: 2rem;
}

.newsletter-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #3498db, #2ecc71);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
    color: white;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
}

.newsletter-header h4 {
    color: #2c3e50;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.newsletter-header p {
    color: #6c757d;
    margin: 0;
    font-size: 0.95rem;
}

.newsletter-form .form-floating {
    position: relative;
}

.newsletter-form .form-floating label {
    color: #6c757d;
}

.newsletter-form .form-control:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
}

.newsletter-frecuencia .form-label {
    color: #2c3e50;
    font-size: 0.95rem;
}

.frecuencia-options {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    justify-content: center;
    margin-top: 1rem;
}

.frecuencia-options .form-check {
    background: white;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 1rem;
    text-align: center;
    transition: all 0.3s ease;
    cursor: pointer;
    flex: 1;
    min-width: 120px;
}

.frecuencia-options .form-check:hover {
    border-color: #3498db;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.15);
}

.frecuencia-options .form-check-input:checked + .form-check-label {
    color: #3498db;
}

.frecuencia-options .form-check-input:checked ~ * {
    border-color: #3498db;
    background: #f0f8ff;
}

.step-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.categorias-grid {
    max-height: 250px;
    overflow-y: auto;
    padding: 1rem;
    background: white;
    border-radius: 10px;
    border: 1px solid #e9ecef;
}

.categoria-item {
    padding: 0.5rem;
    border-radius: 8px;
    transition: background-color 0.3s ease;
    margin-bottom: 0.5rem;
}

.categoria-item:hover {
    background-color: #f8f9fa;
}

.categoria-dot {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    margin-right: 0.5rem;
}

.newsletter-success {
    text-align: center;
    padding: 2rem 0;
}

.success-animation {
    animation: bounceIn 0.6s ease;
}

@keyframes bounceIn {
    0% { transform: scale(0); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.newsletter-features {
    border-top: 1px solid #e9ecef;
    padding-top: 1rem;
}

.feature-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
    color: #6c757d;
}

.feature-item i {
    width: 16px;
}

/* Loading states */
.btn-loading {
    position: relative;
    pointer-events: none;
}

.btn-loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 16px;
    height: 16px;
    margin: -8px 0 0 -8px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 768px) {
    .newsletter-widget {
        padding: 1.5rem;
        margin: 1rem 0;
    }
    
    .frecuencia-options {
        flex-direction: column;
    }
    
    .frecuencia-options .form-check {
        min-width: auto;
    }
    
    .step-header {
        flex-direction: column;
        gap: 1rem;
    }
    
    .categorias-grid {
        max-height: 200px;
    }
}
</style>

<script>
// Newsletter Widget JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initNewsletterWidget();
});

function initNewsletterWidget() {
    const form = document.getElementById('newsletterForm');
    
    if (form) {
        form.addEventListener('submit', handleNewsletterSubmit);
        
        // Validación en tiempo real
        const emailInput = document.getElementById('email_newsletter');
        emailInput.addEventListener('blur', validarEmail);
        
        // Animaciones de entrada
        const widget = document.getElementById('newsletterWidget');
        if (isElementInViewport(widget)) {
            widget.style.animation = 'fadeInUp 0.6s ease';
        } else {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.animation = 'fadeInUp 0.6s ease';
                        observer.unobserve(entry.target);
                    }
                });
            });
            observer.observe(widget);
        }
    }
}

function irAPaso2() {
    const nombre = document.getElementById('nombre_newsletter').value.trim();
    const email = document.getElementById('email_newsletter').value.trim();
    
    if (!nombre) {
        showToast('Por favor ingresa tu nombre', 'error');
        document.getElementById('nombre_newsletter').focus();
        return;
    }
    
    if (!email || !isValidEmail(email)) {
        showToast('Por favor ingresa un email válido', 'error');
        document.getElementById('email_newsletter').focus();
        return;
    }
    
    // Animación de transición
    document.getElementById('step1').style.animation = 'slideOutLeft 0.3s ease';
    setTimeout(() => {
        document.getElementById('step1').style.display = 'none';
        document.getElementById('step2').style.display = 'block';
        document.getElementById('step2').style.animation = 'slideInRight 0.3s ease';
    }, 300);
}

function volverAPaso1() {
    document.getElementById('step2').style.animation = 'slideOutRight 0.3s ease';
    setTimeout(() => {
        document.getElementById('step2').style.display = 'none';
        document.getElementById('step1').style.display = 'block';
        document.getElementById('step1').style.animation = 'slideInLeft 0.3s ease';
    }, 300);
}

function toggleTodasCategorias() {
    const todasCheckbox = document.getElementById('todas_categorias');
    const categoriaCheckboxes = document.querySelectorAll('.categoria-checkbox');
    
    categoriaCheckboxes.forEach(checkbox => {
        checkbox.checked = todasCheckbox.checked;
    });
}

function handleNewsletterSubmit(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submitNewsletter');
    const originalText = submitBtn.innerHTML;
    
    // Estado de carga
    submitBtn.classList.add('btn-loading');
    submitBtn.innerHTML = 'Procesando...';
    submitBtn.disabled = true;
    
    const formData = new FormData(e.target);
    
    // Verificar si no se seleccionaron categorías y "todas" está marcado
    const todasCategorias = document.getElementById('todas_categorias').checked;
    if (todasCategorias) {
        // Agregar todas las categorías disponibles
        const todasLasCategorias = document.querySelectorAll('.categoria-checkbox');
        todasLasCategorias.forEach(checkbox => {
            formData.append('categorias[]', checkbox.value);
        });
    }
    
    fetch('../revista/newsletter.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mostrar estado de éxito
            document.querySelector('.newsletter-form').style.display = 'none';
            document.getElementById('successState').style.display = 'block';
            
            // Tracking (opcional)
            if (typeof gtag !== 'undefined') {
                gtag('event', 'newsletter_signup', {
                    'method': 'newsletter_widget'
                });
            }
            
            showToast(data.message, 'success');
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error al procesar suscripción. Intenta nuevamente.', 'error');
    })
    .finally(() => {
        submitBtn.classList.remove('btn-loading');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

function resetWidget() {
    // Resetear formulario
    document.getElementById('newsletterForm').reset();
    document.getElementById('step1').style.display = 'block';
    document.getElementById('step2').style.display = 'none';
    document.querySelector('.newsletter-form').style.display = 'block';
    document.getElementById('successState').style.display = 'none';
    
    // Limpiar checkboxes
    document.querySelectorAll('.categoria-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    document.getElementById('todas_categorias').checked = false;
    
    showToast('Widget reiniciado', 'info');
}

function validarEmail() {
    const email = document.getElementById('email_newsletter').value;
    const emailInput = document.getElementById('email_newsletter');
    
    if (email && !isValidEmail(email)) {
        emailInput.classList.add('is-invalid');
        if (!document.querySelector('.email-error')) {
            emailInput.parentNode.insertAdjacentHTML('afterend', 
                '<div class="email-error text-danger small mt-1">Formato de email inválido</div>'
            );
        }
    } else {
        emailInput.classList.remove('is-invalid');
        const errorMsg = document.querySelector('.email-error');
        if (errorMsg) errorMsg.remove();
    }
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function isElementInViewport(el) {
    const rect = el.getBoundingClientRect();
    return (
        rect.top >= 0 &&
        rect.left >= 0 &&
        rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
        rect.right <= (window.innerWidth || document.documentElement.clientWidth)
    );
}

// Función para mostrar el widget automáticamente después de cierto tiempo
function autoShowNewsletter() {
    const widget = document.getElementById('newsletterWidget');
    const hasSeenWidget = localStorage.getItem('newsletter_widget_seen');
    const hasSubscribed = localStorage.getItem('newsletter_subscribed');
    
    if (!hasSeenWidget && !hasSubscribed) {
        setTimeout(() => {
            widget.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center' 
            });
            widget.style.animation = 'pulse 1s ease';
            localStorage.setItem('newsletter_widget_seen', 'true');
        }, 30000); // Mostrar después de 30 segundos
    }
}

// Marcar como suscrito cuando sea exitoso
document.addEventListener('DOMContentLoaded', function() {
    const originalSubmit = handleNewsletterSubmit;
    window.handleNewsletterSubmit = function(e) {
        originalSubmit(e);
        // Si es exitoso, marcar como suscrito
        const formData = new FormData(e.target);
        fetch('../revista/newsletter.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                localStorage.setItem('newsletter_subscribed', 'true');
            }
        });
    };
});

// Inicializar auto-show si está configurado
// autoShowNewsletter(); // Descomentar para activar auto-show

// Animaciones CSS adicionales
const additionalStyles = `
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideOutLeft {
    from {
        opacity: 1;
        transform: translateX(0);
    }
    to {
        opacity: 0;
        transform: translateX(-100%);
    }
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(100%);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes slideOutRight {
    from {
        opacity: 1;
        transform: translateX(0);
    }
    to {
        opacity: 0;
        transform: translateX(100%);
    }
}

@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-100%);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.02); }
    100% { transform: scale(1); }
}

.newsletter-widget.sticky {
    position: sticky;
    top: 2rem;
    z-index: 100;
}
`;

// Agregar estilos adicionales
if (!document.querySelector('#newsletter-animations')) {
    const styleElement = document.createElement('style');
    styleElement.id = 'newsletter-animations';
    styleElement.textContent = additionalStyles;
    document.head.appendChild(styleElement);
}

// Función para hacer el widget pegajoso (opcional)
function makeWidgetSticky() {
    const widget = document.getElementById('newsletterWidget');
    widget.classList.add('sticky');
}

// Funciones de utilidad para integración con analytics
window.newsletterTracking = {
    trackView: function() {
        if (typeof gtag !== 'undefined') {
            gtag('event', 'newsletter_widget_view');
        }
    },
    
    trackStep2: function() {
        if (typeof gtag !== 'undefined') {
            gtag('event', 'newsletter_step2_reached');
        }
    },
    
    trackSubmit: function() {
        if (typeof gtag !== 'undefined') {
            gtag('event', 'newsletter_form_submit');
        }
    }
};

console.log('Newsletter Widget inicializado correctamente');
</script>

<!-- INSTRUCCIONES DE USO -->
<!--
CÓMO USAR ESTE WIDGET:

1. INCLUIR EN CUALQUIER PÁGINA:
   <?php include 'newsletter-widget.php'; ?>

2. COLOCAR EN SIDEBAR:
   <!-- En revista/index.php, categoria.php, etc. -->
   <div class="col-lg-4">
       <?php include 'newsletter-widget.php'; ?>
   </div>

3. USAR COMO MODAL (opcional):
   <button onclick="showNewsletterModal()">Suscribirse</button>

4. CONFIGURAR AUTO-SHOW:
   Descomentar la línea autoShowNewsletter() para mostrar automáticamente

5. PERSONALIZAR ESTILOS:
   Modificar las variables CSS o agregar clases personalizadas

REQUISITOS:
- Bootstrap 5
- Font Awesome
- Función showToast() disponible
- Base de datos con tablas de newsletter configuradas
-->