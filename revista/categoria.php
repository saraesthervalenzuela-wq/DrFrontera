<!-- Main Content -->
    <div class="container my-5">
        <div class="row">
            <!-- Articles Content -->
            <div class="col-lg-8">
                <?php if (!empty($noticias)): ?>
                    <!-- Featured Article (First article if sorting by featured or most visited) -->
                    <?php if ($paginaActual === 1 && $articuloPopular && ($ordenarPor === 'destacadas' || $ordenarPor === 'visitas')): ?>
                    <div class="featured-article-card position-relative" data-aos="fade-up">
                        <div class="featured-badge">
                            <i class="fas fa-star me-1"></i>
                            <?php echo $ordenarPor === 'visitas' ? 'Más Popular' : 'Destacado'; ?>
                        </div>
                        
                        <div class="row g-0">
                            <div class="col-md-5">
                                <?php if (!empty($articuloPopular['imagen_destacada'])): ?>
                                    <img src="<?php echo UPLOAD_URL . htmlspecialchars($articuloPopular['imagen_destacada']); ?>" 
                                         alt="<?php echo htmlspecialchars($articuloPopular['titulo']); ?>">
                                <?php else: ?>
                                    <div style="height: 300px; background: var(--light-bg);" class="d-flex align-items-center justify-content-center">
                                        <i class="fas fa-newspaper fa-4x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-7">
                                <div class="card-body">
                                    <h3 class="card-title mb-3">
                                        <a href="noticia.php?slug=<?php echo urlencode($articuloPopular['slug']); ?>" 
                                           class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($articuloPopular['titulo']); ?>
                                        </a>
                                    </h3>
                                    
                                    <?php if (!empty($articuloPopular['resumen'])): ?>
                                    <p class="card-text text-muted mb-3">
                                        <?php echo htmlspecialchars(substr($articuloPopular['resumen'], 0, 200)) . '...'; ?>
                                    </p>
                                    <?php endif; ?>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($articuloPopular['autor_nombre'] . ' ' . $articuloPopular['autor_apellido']); ?>
                                        </small>
                                        <small class="text-muted">
                                            <i class="fas fa-eye me-1"></i>
                                            <?php echo number_format($articuloPopular['visitas']); ?> visitas
                                        </small>
                                    </div>
                                    
                                    <a href="noticia.php?slug=<?php echo urlencode($articuloPopular['slug']); ?>" 
                                       class="btn btn-primary">
                                        Leer artículo completo <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Articles Grid/List -->
                    <div id="articlesContainer">
                        <?php if ($tipoVista === 'grid'): ?>
                            <!-- Grid View -->
                            <div class="row g-4 mt-2">
                                <?php foreach ($noticias as $index => $noticia): ?>
                                    <!-- Skip the featured article if it's already shown -->
                                    <?php if ($paginaActual === 1 && $articuloPopular && $noticia['id'] === $articuloPopular['id'] && ($ordenarPor === 'destacadas' || $ordenarPor === 'visitas')) continue; ?>
                                    
                                    <div class="col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                                        <article class="card article-card">
                                            <div class="position-relative">
                                                <?php if (!empty($noticia['imagen_destacada'])): ?>
                                                    <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_destacada']); ?>" 
                                                         class="card-img-top" 
                                                         alt="<?php echo htmlspecialchars($noticia['titulo']); ?>"
                                                         loading="lazy">
                                                <?php else: ?>
                                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                                        <i class="fas fa-newspaper fa-3x text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($noticia['destacado']): ?>
                                                    <span class="position-absolute top-0 end-0 m-3">
                                                        <span class="badge bg-warning text-dark">
                                                            <i class="fas fa-star me-1"></i>Destacado
                                                        </span>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="card-body d-flex flex-column">
                                                <h5 class="card-title">
                                                    <a href="noticia.php?slug=<?php echo urlencode($noticia['slug']); ?>" 
                                                       class="text-decoration-none text-dark">
                                                        <?php echo htmlspecialchars($noticia['titulo']); ?>
                                                    </a>
                                                </h5>
                                                
                                                <?php if (!empty($noticia['resumen'])): ?>
                                                    <p class="card-text text-muted flex-grow-1">
                                                        <?php echo htmlspecialchars(substr($noticia['resumen'], 0, 120)) . '...'; ?>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <div class="mt-auto">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <small class="text-muted">
                                                            <i class="fas fa-user me-1"></i>
                                                            <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>
                                                        </small>
                                                        <small class="text-muted">
                                                            <i class="fas fa-eye me-1"></i>
                                                            <?php echo number_format($noticia['visitas']); ?>
                                                        </small>
                                                    </div>
                                                    
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <i class="fas fa-calendar me-1"></i>
                                                            <?php echo formatDate($noticia['fecha_publicacion'], 'd/m/Y'); ?>
                                                        </small>
                                                        <a href="noticia.php?slug=<?php echo urlencode($noticia['slug']); ?>" 
                                                           class="btn btn-outline-primary btn-sm">
                                                            Leer más
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <!-- List View -->
                            <div class="mt-3">
                                <?php foreach ($noticias as $index => $noticia): ?>
                                    <!-- Skip the featured article if it's already shown -->
                                    <?php if ($paginaActual === 1 && $articuloPopular && $noticia['id'] === $articuloPopular['id'] && ($ordenarPor === 'destacadas' || $ordenarPor === 'visitas')) continue; ?>
                                    
                                    <article class="article-list-item" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                        <div class="row g-0 p-3">
                                            <div class="col-md-3">
                                                <?php if (!empty($noticia['imagen_destacada'])): ?>
                                                    <img src="<?php echo UPLOAD_URL . htmlspecialchars($noticia['imagen_destacada']); ?>" 
                                                         alt="<?php echo htmlspecialchars($noticia['titulo']); ?>"
                                                         class="w-100">
                                                <?php else: ?>
                                                    <div style="height: 120px;" class="bg-light d-flex align-items-center justify-content-center rounded">
                                                        <i class="fas fa-newspaper fa-2x text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-9 ps-md-4">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h5 class="mb-0">
                                                        <a href="noticia.php?slug=<?php echo urlencode($noticia['slug']); ?>" 
                                                           class="text-decoration-none text-dark">
                                                            <?php echo htmlspecialchars($noticia['titulo']); ?>
                                                        </a>
                                                    </h5>
                                                    <?php if ($noticia['destacado']): ?>
                                                        <span class="badge bg-warning text-dark ms-2">
                                                            <i class="fas fa-star me-1"></i>Destacado
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <?php if (!empty($noticia['resumen'])): ?>
                                                <p class="text-muted mb-2">
                                                    <?php echo htmlspecialchars(substr($noticia['resumen'], 0, 200)) . '...'; ?>
                                                </p>
                                                <?php endif; ?>
                                                
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <small class="text-muted">
                                                            <i class="fas fa-user me-1"></i>
                                                            <?php echo htmlspecialchars($noticia['autor_nombre'] . ' ' . $noticia['autor_apellido']); ?>
                                                        </small>
                                                        <small class="text-muted">
                                                            <i class="fas fa-calendar me-1"></i>
                                                            <?php echo formatDate($noticia['fecha_publicacion'], 'd/m/Y'); ?>
                                                        </small>
                                                        <small class="text-muted">
                                                            <i class="fas fa-eye me-1"></i>
                                                            <?php echo number_format($noticia['visitas']); ?>
                                                        </small>
                                                    </div>
                                                    <a href="noticia.php?slug=<?php echo urlencode($noticia['slug']); ?>" 
                                                       class="btn btn-outline-primary btn-sm">
                                                        Leer más <i class="fas fa-arrow-right ms-1"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPaginas > 1): ?>
                    <nav aria-label="Paginación de artículos" class="custom-pagination">
                        <ul class="pagination justify-content-center">
                            <!-- Previous -->
                            <?php if ($paginaActual > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $paginaActual - 1])); ?>">
                                    <i class="fas fa-chevron-left me-1"></i>Anterior
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <!-- Page Numbers -->
                            <?php
                            $startPage = max(1, $paginaActual - 2);
                            $endPage = min($totalPaginas, $paginaActual + 2);
                            
                            // Show first page if not in range
                            if ($startPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
                                </li>
                                <?php if ($startPage > 2): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <!-- Main page range -->
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="page-item <?php echo $i === $paginaActual ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <!-- Show last page if not in range -->
                            <?php if ($endPage < $totalPaginas): ?>
                                <?php if ($endPage < $totalPaginas - 1): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $totalPaginas])); ?>">
                                        <?php echo $totalPaginas; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <!-- Next -->
                            <?php if ($paginaActual < $totalPaginas): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $paginaActual + 1])); ?>">
                                    Siguiente<i class="fas fa-chevron-right ms-1"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h4>No se encontraron artículos</h4>
                        <?php if (!empty($busqueda)): ?>
                            <p class="text-muted">
                                No hay artículos en <strong><?php echo htmlspecialchars($categoria['nombre']); ?></strong> 
                                que coincidan con "<strong><?php echo htmlspecialchars($busqueda); ?></strong>"
                            </p>
                            <div class="mt-3">
                                <a href="?id=<?php echo $categoria['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-list me-2"></i>Ver todos los artículos de esta categoría
                                </a>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">
                                Aún no hay artículos publicados en la categoría 
                                <strong><?php echo htmlspecialchars($categoria['nombre']); ?></strong>
                            </p>
                            <div class="mt-3">
                                <a href="index.php" class="btn btn-primary">
                                    <i class="fas fa-arrow-left me-2"></i>Explorar otras categorías
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Featured Articles in Category -->
                <?php if (!empty($articulosDestacados)): ?>
                <div class="sidebar-section" data-aos="fade-left">
                    <h6>
                        <i class="fas fa-star"></i>
                        Destacados en <?php echo htmlspecialchars($categoria['nombre']); ?>
                    </h6>
                    
                    <?php foreach ($articulosDestacados as $destacado): ?>
                    <div class="d-flex mb-3 pb-3 border-bottom">
                        <?php if (!empty($destacado['imagen_destacada'])): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($destacado['imagen_destacada']); ?>" 
                                 style="width: 80px; height: 60px; object-fit: cover;" 
                                 class="rounded me-3" 
                                 alt="<?php echo htmlspecialchars($destacado['titulo']); ?>">
                        <?php else: ?>
                            <div style="width: 80px; height: 60px;" 
                                 class="bg-light rounded me-3 d-flex align-items-center justify-content-center">
                                <i class="fas fa-newspaper text-muted"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="flex-grow-1">
                            <h6 class="mb-1" style="font-size: 0.9rem;">
                                <a href="noticia.php?slug=<?php echo urlencode($destacado['slug']); ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars(substr($destacado['titulo'], 0, 60)) . '...'; ?>
                                </a>
                            </h6>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo formatDate($destacado['fecha_publicacion'], 'd/m/Y'); ?>
                                <span class="ms-2">
                                    <i class="fas fa-eye me-1"></i>
                                    <?php echo number_format($destacado['visitas']); ?>
                                </span>
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Related Categories -->
                <?php if (!empty($categoriasRelacionadas)): ?>
                <div class="sidebar-section" data-aos="fade-left" data-aos-delay="100">
                    <h6>
                        <i class="fas fa-tags"></i>
                        Otras Categorías
                    </h6>
                    
                    <?php foreach ($categoriasRelacionadas as $relacionada): ?>
                    <a href="categoria.php?id=<?php echo $relacionada['id']; ?>" class="category-link">
                        <div class="category-dot" style="background-color: <?php echo htmlspecialchars($relacionada['color']); ?>"></div>
                        <div class="flex-grow-1">
                            <span class="fw-medium"><?php echo htmlspecialchars($relacionada['nombre']); ?></span>
                            <small class="text-muted d-block"><?php echo $relacionada['articulos_count']; ?> artículos</small>
                        </div>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </a>
                    <?php endforeach; ?>
                    
                    <div class="mt-3">
                        <a href="index.php" class="btn btn-outline-primary btn-sm w-100">
                            <i class="fas fa-list me-1"></i>Ver todas las categorías
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Category Actions -->
                <div class="sidebar-section" data-aos="fade-left" data-aos-delay="200">
                    <h6>
                        <i class="fas fa-tools"></i>
                        Acciones de Categoría
                    </h6>
                    
                    <div class="d-grid gap-2">
                        <button onclick="subscribeToCategory(<?php echo $categoria['id']; ?>)" 
                                class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-bell me-1"></i>
                            Suscribirse a actualizaciones <small>(Próximamente)</small>
                        </button>
                        
                        <button onclick="shareCategory()" class="btn btn-outline-info btn-sm">
                            <i class="fas fa-share-alt me-1"></i>
                            Compartir categoría
                        </button>
                        
                        <a href="index.php?categoria=<?php echo $categoria['id']; ?>&view=rss" 
                           class="btn btn-outline-warning btn-sm">
                            <i class="fas fa-rss me-1"></i>
                            Feed RSS <small>(Próximamente)</small>
                        </a>
                        
                        <a href="index.php" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>
                            Volver a la revista
                        </a>
                    </div>
                </div>

                <!-- Statistics Widget -->
                <div class="sidebar-section" data-aos="fade-left" data-aos-delay="300">
                    <h6>
                        <i class="fas fa-chart-bar"></i>
                        Estadísticas de <?php echo htmlspecialchars($categoria['nombre']); ?>
                    </h6>
                    
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2">
                                <div class="fw-bold text-primary" style="color: var(--categoria-color) !important;">
                                    <?php echo number_format($estadisticas['total_articulos'] ?? 0); ?>
                                </div>
                                <small class="text-muted">Total Artículos</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border rounded p-2">
                                <div class="fw-bold text-success">
                                    <?php echo number_format($estadisticas['total_visitas'] ?? 0); ?>
                                </div>
                                <small class="text-muted">Total Visitas</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2">
                                <div class="fw-bold text-warning">
                                    <?php echo $estadisticas['articulos_destacados'] ?? 0; ?>
                                </div>
                                <small class="text-muted">Destacados</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2">
                                <div class="fw-bold text-info">
                                    <?php echo number_format($estadisticas['promedio_visitas'] ?? 0); ?>
                                </div>
                                <small class="text-muted">Prom. Visitas</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Back to Top (Sticky) -->
                <div class="text-center">
                    <button onclick="scrollToTop()" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-up me-1"></i>Ir al inicio
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <h6><?php echo SITE_NAME; ?> - <?php echo htmlspecialchars($categoria['nombre']); ?></h6>
                    <p class="text-muted small">
                        Artículos especializados en <?php echo htmlspecialchars($categoria['nombre']); ?> 
                        para profesionales de la salud.
                    </p>
                </div>
                <div class="col-lg-6 text-lg-end">
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                    </div>
                    <small class="text-muted">
                        &copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. Todos los derechos reservados.
                    </small>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Change View Function
        function changeView(view) {
            const url = new URL(window.location);
            url.searchParams.set('view', view);
            window.location.href = url.toString();
        }

        // Auto-submit search form
        let searchTimeout;
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    if (this.value.length >= 3 || this.value.length === 0) {
                        document.getElementById('filtersForm').submit();
                    }
                }, 1000);
            });
        }

        // Category subscription (placeholder)
        function subscribeToCategory(categoryId) {
            showToast('Función de suscripción disponible próximamente', 'info');
        }

        // Share category
        function shareCategory() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($categoria['nombre']) . ' - ' . SITE_NAME; ?>',
                    text: '<?php echo addslashes($metaDescription); ?>',
                    url: window.location.href
                });
            } else {
                // Fallback: copy to clipboard
                navigator.clipboard.writeText(window.location.href).then(() => {
                    showToast('Enlace copiado al portapapeles', 'success');
                });
            }
        }

        // Scroll to top
        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Toast notification
        function showToast(message, type = 'info') {
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                toastContainer.style.zIndex = '1055';
                document.body.appendChild(toastContainer);
            }

            const toastId = 'toast-' + Date.now();
            const toastHtml = `
                <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>
                            ${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            const toast = new bootstrap.Toast(document.getElementById(toastId), {
                autohide: true,
                delay: 4000
            });
            toast.show();
            
            document.getElementById(toastId).addEventListener('hidden.bs.toast', function() {
                this.remove();
            });
        }

        // Loading states for pagination
        document.querySelectorAll('.pagination a').forEach(link => {
            link.addEventListener('click', function() {
                showLoadingSkeleton();
            });
        });

        // Show loading skeleton
        function showLoadingSkeleton() {
            const container = document.getElementById('articlesContainer');
            if (container) {
                const isGridView = <?php echo $tipoVista === 'grid' ? 'true' : 'false'; ?>;
                
                if (isGridView) {
                    container.innerHTML = `
                        <div class="row g-4 mt-2">
                            ${Array(6).fill(0).map(() => `
                                <div class="col-md-6">
                                    <div class="card article-card">
                                        <div class="loading-skeleton" style="height: 200px;"></div>
                                        <div class="card-body">
                                            <div class="loading-skeleton" style="height: 20px; margin-bottom: 10px;"></div>
                                            <div class="loading-skeleton" style="height: 15px; width: 80%; margin-bottom: 10px;"></div>
                                            <div class="loading-skeleton" style="height: 40px;"></div>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `;
                } else {
                    container.innerHTML = `
                        <div class="mt-3">
                            ${Array(5).fill(0).map(() => `
                                <div class="article-list-item mb-3">
                                    <div class="row g-0 p-3">
                                        <div class="col-md-3">
                                            <div class="loading-skeleton" style="height: 120px;"></div>
                                        </div>
                                        <div class="col-md-9 ps-md-4">
                                            <div class="loading-skeleton" style="height: 20px; margin-bottom: 10px;"></div>
                                            <div class="loading-skeleton" style="height: 15px; width: 90%; margin-bottom: 10px;"></div>
                                            <div class="loading-skeleton" style="height: 15px; width: 60%;"></div>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `;
                }
            }
        }

        // Smooth scroll for internal links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Intersection Observer for lazy loading
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src || img.src;
                        img.classList.remove('lazy');
                        imageObserver.unobserve(img);
                    }
                });
            });

            document.querySelectorAll('img[loading="lazy"]').forEach(img => {
                imageObserver.observe(img);
            });
        }

        // Enhanced article card interactions
        document.querySelectorAll('.article-card, .article-list-item').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = this.classList.contains('article-card') ? 'translateY(-8px)' : 'translateX(5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = this.classList.contains('article-card') ? 'translateY(0)' : 'translateX(0)';
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + F to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
            }
            
            // G for Grid view, L for List view
            if (e.key === 'g' || e.key === 'G') {
                changeView('grid');
            } else if (e.key === 'l' || e.key === 'L') {
                changeView('list');
            }
            
            // Arrow keys for pagination
            if (e.key === 'ArrowLeft' && e.ctrlKey) {
                const prevLink = document.querySelector('.pagination .page-item:not(.disabled) a[href*="page=' + (<?php echo $paginaActual; ?> - 1) + '"]');
                if (prevLink) prevLink.click();
            } else if (e.key === 'ArrowRight' && e.ctrlKey) {
                const nextLink = document.querySelector('.pagination .page-item:not(.disabled) a[href*="page=' + (<?php echo $paginaActual; ?> + 1) + '"]');
                if (nextLink) nextLink.click();
            }
        });

        // Enhanced view toggle animation
        document.querySelectorAll('.view-toggle button').forEach(btn => {
            btn.addEventListener('click', function() {
                // Remove active class from all buttons
                document.querySelectorAll('.view-toggle button').forEach(b => b.classList.remove('active'));
                // Add active class to clicked button
                this.classList.add('active');
                
                // Show loading animation
                showLoadingSkeleton();
            });
        });

        // Parallax effect for category header
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const rate = scrolled * -0.3;
            const categoryHeader = document.querySelector('.category-header');
            if (categoryHeader) {
                categoryHeader.style.transform = `translateY(${rate}px)`;
            }
        });

        // Dynamic category color updates
        document.documentElement.style.setProperty('--categoria-color', '<?php echo $categoria['color']; ?>');

        // Analytics tracking (placeholder)
        function trackCategoryView() {
            // This could send data to your analytics system
            console.log('Category viewed:', '<?php echo addslashes($categoria['nombre']); ?>');
            console.log('Articles shown:', <?php echo count($noticias); ?>);
            console.log('Current page:', <?php echo $paginaActual; ?>);
        }

        // Track page view on load
        document.addEventListener('DOMContentLoaded', function() {
            trackCategoryView();
            
            // Show keyboard shortcuts hint
            setTimeout(() => {
                if (localStorage.getItem('categoria-shortcuts-shown') !== 'true') {
                    showToast('💡 Atajos: G = Vista cuadrícula, L = Vista lista, Ctrl+F = Buscar', 'info');
                    localStorage.setItem('categoria-shortcuts-shown', 'true');
                }
            }, 3000);
        });

        // Auto-refresh content every 5 minutes (for live updates)
        let autoRefreshInterval;
        function startAutoRefresh() {
            autoRefreshInterval = setInterval(() => {
                // Check if there are new articles (could be implemented with AJAX)
                console.log('Auto-refresh check for new articles...');
            }, 5 * 60 * 1000); // 5 minutes
        }

        // Start auto-refresh if user is active
        let userActive = true;
        let activityTimeout;

        function resetActivityTimer() {
            clearTimeout(activityTimeout);
            userActive = true;
            activityTimeout = setTimeout(() => {
                userActive = false;
                clearInterval(autoRefreshInterval);
            }, 10 * 60 * 1000); // 10 minutes of inactivity
        }

        ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'].forEach(event => {
            document.addEventListener(event, resetActivityTimer, true);
        });

        startAutoRefresh();

        // Error handling for images
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('error', function() {
                this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMzAwIiBoZWlnaHQ9IjIwMCIgZmlsbD0iI2Y4ZjlmYSIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTQiIGZpbGw9IiM2Yzc1N2QiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5JbWFnZW4gbm8gZGlzcG9uaWJsZTwvdGV4dD48L3N2Zz4=';
                this.alt = 'Imagen no disponible';
            });
        });

        // Social media integration (for sharing)
        function enhanceSharing() {
            // Add dynamic Open Graph image based on category
            const metaImage = document.querySelector('meta[property="og:image"]');
            if (metaImage && !metaImage.content) {
                // Could generate a dynamic image URL based on category
                metaImage.content = '<?php echo SITE_URL; ?>/assets/images/categories/<?php echo strtolower($categoria['nombre']); ?>.jpg';
            }
        }

        enhanceSharing();

        // Performance monitoring
        window.addEventListener('load', function() {
            const loadTime = performance.now();
            console.log('Page load time:', Math.round(loadTime), 'ms');
            
            // Could send to analytics
            if (loadTime > 3000) {
                console.warn('Slow page load detected');
            }
        });

        // Console information for developers
        console.log('%c🏥 Doctor Frontera - Categoría: <?php echo addslashes($categoria['nombre']); ?>', 'color: <?php echo $categoria['color']; ?>; font-size: 16px; font-weight: bold;');
        console.log('%cTotal de artículos: <?php echo $totalNoticias; ?>', 'color: #27ae60;');
        console.log('%cPágina actual: <?php echo $paginaActual; ?> de <?php echo $totalPaginas; ?>', 'color: #3498db;');
        console.log('%cVista actual: <?php echo $tipoVista; ?>', 'color: #9b59b6;');
        
        <?php if (!empty($busqueda)): ?>
        console.log('%cBúsqueda activa: "<?php echo addslashes($busqueda); ?>"', 'color: #f39c12;');
        <?php endif; ?>

        // Feature detection and progressive enhancement
        if ('serviceWorker' in navigator) {
            // Could register a service worker for offline support
            console.log('Service Worker support detected');
        }

        if ('IntersectionObserver' in window) {
            console.log('Intersection Observer supported - lazy loading enabled');
        }

        if (navigator.share) {
            console.log('Web Share API supported');
        }

        // Accessibility enhancements
        function enhanceAccessibility() {
            // Add skip links
            const skipLink = document.createElement('a');
            skipLink.href = '#main-content';
            skipLink.textContent = 'Saltar al contenido principal';
            skipLink.className = 'visually-hidden-focusable btn btn-primary position-absolute';
            skipLink.style.top = '10px';
            skipLink.style.left = '10px';
            skipLink.style.zIndex = '9999';
            document.body.insertBefore(skipLink, document.body.firstChild);

            // Add ARIA labels to pagination
            document.querySelectorAll('.pagination .page-link').forEach(link => {
                const pageNum = link.textContent.trim();
                if (pageNum.match(/^\d+$/)) {
                    link.setAttribute('aria-label', `Ir a la página ${pageNum}`);
                }
            });

            // Enhance form accessibility
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                searchInput.setAttribute('aria-label', 'Buscar artículos en esta categoría');
            }
        }

        enhanceAccessibility();

        // Initialize all components
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize tooltips if any
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Show welcome message for first-time visitors
            if (!localStorage.getItem('categoria-visited-<?php echo $categoria['id']; ?>')) {
                setTimeout(() => {
                    showToast(`¡Bienvenido a la sección de ${<?php echo json_encode($categoria['nombre']); ?>}!`, 'info');
                    localStorage.setItem('categoria-visited-<?php echo $categoria['id']; ?>', 'true');
                }, 1500);
            }
        });
    </script>
</body>
</html><?php
/**
 * Página de Categoría - Doctor Frontera
 * Muestra todos los artículos de una categoría específica
 */

require_once '../config/config.php';
require_once '../config/functions.php';

// Obtener parámetros
$categoriaId = intval($_GET['id'] ?? 0);
$categoriaSlug = $_GET['slug'] ?? '';

if (empty($categoriaId) && empty($categoriaSlug)) {
    header('Location: index.php');
    exit;
}

$db = getDB();

// Obtener información de la categoría
if ($categoriaSlug) {
    $categoria = $db->selectOne(
        "SELECT * FROM categorias_noticias WHERE slug = ? AND activo = 1",
        [$categoriaSlug]
    );
} else {
    $categoria = $db->selectOne(
        "SELECT * FROM categorias_noticias WHERE id = ? AND activo = 1",
        [$categoriaId]
    );
}

if (!$categoria) {
    header('HTTP/1.0 404 Not Found');
    include '../404.php';
    exit;
}

// Configuración de paginación
$noticiasPorPagina = 12;
$paginaActual = max(1, intval($_GET['page'] ?? 1));
$offset = ($paginaActual - 1) * $noticiasPorPagina;

// Filtros adicionales
$busqueda = trim($_GET['search'] ?? '');
$ordenarPor = $_GET['sort'] ?? 'fecha_desc';
$tipoVista = $_GET['view'] ?? 'grid'; // grid o list

// Construir condiciones WHERE
$whereConditions = ["n.estado = 'publicado'", "n.categoria_id = ?"];
$params = [$categoria['id']];

if (!empty($busqueda)) {
    $whereConditions[] = "(n.titulo LIKE ? OR n.resumen LIKE ? OR n.contenido LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$whereClause = implode(' AND ', $whereConditions);

// Determinar ORDER BY
$orderBy = match($ordenarPor) {
    'fecha_asc' => 'n.fecha_publicacion ASC',
    'titulo' => 'n.titulo ASC',
    'visitas' => 'n.visitas DESC',
    'destacadas' => 'n.destacado DESC, n.fecha_publicacion DESC',
    'comentarios' => 'n.fecha_publicacion DESC', // Para futuro sistema de comentarios
    default => 'n.fecha_publicacion DESC'
};

// Obtener noticias de la categoría
$noticias = $db->select(
    "SELECT n.*, u.nombre as autor_nombre, u.apellido as autor_apellido
     FROM noticias n 
     LEFT JOIN usuarios u ON n.autor_id = u.id 
     WHERE $whereClause
     ORDER BY $orderBy
     LIMIT ? OFFSET ?",
    array_merge($params, [$noticiasPorPagina, $offset])
);

// Contar total para paginación
$totalNoticias = $db->selectOne(
    "SELECT COUNT(*) as total FROM noticias n WHERE $whereClause",
    $params
)['total'];

$totalPaginas = ceil($totalNoticias / $noticiasPorPagina);

// Obtener estadísticas de la categoría
$estadisticas = $db->selectOne(
    "SELECT 
        COUNT(*) as total_articulos,
        SUM(visitas) as total_visitas,
        COUNT(CASE WHEN destacado = 1 THEN 1 END) as articulos_destacados,
        AVG(visitas) as promedio_visitas
     FROM noticias 
     WHERE categoria_id = ? AND estado = 'publicado'",
    [$categoria['id']]
);

// Obtener artículo más popular de la categoría
$articuloPopular = $db->selectOne(
    "SELECT n.*, u.nombre as autor_nombre, u.apellido as autor_apellido
     FROM noticias n 
     LEFT JOIN usuarios u ON n.autor_id = u.id 
     WHERE n.categoria_id = ? AND n.estado = 'publicado'
     ORDER BY n.visitas DESC 
     LIMIT 1",
    [$categoria['id']]
);

// Obtener artículos destacados de la categoría
$articulosDestacados = $db->select(
    "SELECT n.*, u.nombre as autor_nombre, u.apellido as autor_apellido
     FROM noticias n 
     LEFT JOIN usuarios u ON n.autor_id = u.id 
     WHERE n.categoria_id = ? AND n.estado = 'publicado' AND n.destacado = 1
     ORDER BY n.fecha_publicacion DESC 
     LIMIT 3",
    [$categoria['id']]
);

// Obtener otras categorías relacionadas
$categoriasRelacionadas = $db->select(
    "SELECT c.*, COUNT(n.id) as articulos_count
     FROM categorias_noticias c
     LEFT JOIN noticias n ON c.id = n.categoria_id AND n.estado = 'publicado'
     WHERE c.activo = 1 AND c.id != ?
     GROUP BY c.id
     HAVING articulos_count > 0
     ORDER BY articulos_count DESC
     LIMIT 5",
    [$categoria['id']]
);

// Meta datos para SEO
$pageTitle = $categoria['nombre'] . ' - Artículos Médicos';
$metaDescription = !empty($categoria['descripcion']) ? 
    $categoria['descripcion'] : 
    "Artículos médicos sobre {$categoria['nombre']}. Información actualizada y confiable para profesionales de la salud.";

// Structured data para SEO
$structuredData = [
    "@context" => "https://schema.org",
    "@type" => "CollectionPage",
    "name" => $categoria['nombre'],
    "description" => $metaDescription,
    "url" => SITE_URL . '/revista/categoria.php?id=' . $categoria['id'],
    "mainEntity" => [
        "@type" => "ItemList",
        "numberOfItems" => $totalNoticias,
        "itemListElement" => []
    ]
];

// Añadir artículos al structured data
foreach (array_slice($noticias, 0, 5) as $index => $noticia) {
    $structuredData['mainEntity']['itemListElement'][] = [
        "@type" => "ListItem",
        "position" => $index + 1,
        "item" => [
            "@type" => "Article",
            "headline" => $noticia['titulo'],
            "url" => SITE_URL . '/revista/noticia.php?slug=' . $noticia['slug'],
            "datePublished" => date('c', strtotime($noticia['fecha_publicacion']))
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle) . ' - ' . SITE_NAME; ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo SITE_URL . '/revista/categoria.php?id=' . $categoria['id']; ?>">
    
    <!-- Canonical URL -->
    <link rel="canonical" href="<?php echo SITE_URL . '/revista/categoria.php?id=' . $categoria['id']; ?>">
    
    <!-- Structured Data -->
    <script type="application/ld+json">
    <?php echo json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
    </script>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #27ae60;
            --text-color: #2c3e50;
            --light-bg: #f8f9fa;
            --categoria-color: <?php echo $categoria['color']; ?>;
            --gradient-primary: linear-gradient(135deg, var(--categoria-color) 0%, #3498db 100%);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: #ffffff;
        }

        /* Category Header */
        .category-header {
            background: var(--gradient-primary);
            color: white;
            padding: 4rem 0 2rem;
            position: relative;
            overflow: hidden;
        }

        .category-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M20 20c0-11.046 8.954-20 20-20s20 8.954 20 20-8.954 20-20 20-20-8.954-20-20zm20 15c8.284 0 15-6.716 15-15s-6.716-15-15-15-15 6.716-15 15 6.716 15 15 15z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
            opacity: 0.1;
        }

        .category-header .container {
            position: relative;
            z-index: 2;
        }

        .category-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1.5rem;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255,255,255,0.3);
        }

        .category-stats {
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
            margin-top: 2rem;
        }

        .stat-item {
            text-align: center;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1rem 1.5rem;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Breadcrumb */
        .custom-breadcrumb {
            background: var(--light-bg);
            padding: 1rem 0;
            border-bottom: 1px solid #e9ecef;
        }

        .breadcrumb {
            background: none;
            padding: 0;
            margin: 0;
        }

        .breadcrumb-item a {
            color: var(--secondary-color);
            text-decoration: none;
        }

        /* Controls Section */
        .controls-section {
            background: white;
            padding: 1.5rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            border-top: 3px solid var(--categoria-color);
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            border-radius: 25px;
            padding: 10px 45px 10px 20px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            border-color: var(--categoria-color);
            box-shadow: 0 0 0 0.2rem rgba(var(--categoria-color), 0.25);
        }

        .search-box button {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: var(--categoria-color);
            color: white;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .view-toggle {
            display: flex;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            overflow: hidden;
        }

        .view-toggle button {
            border: none;
            background: transparent;
            padding: 8px 15px;
            color: #6c757d;
            transition: all 0.3s ease;
        }

        .view-toggle button.active {
            background: var(--categoria-color);
            color: white;
        }

        /* Featured Article */
        .featured-article-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 3rem;
            border: 2px solid var(--categoria-color);
        }

        .featured-article-card .featured-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            background: var(--categoria-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 10;
        }

        .featured-article-card img {
            width: 100%;
            height: 300px;
            object-fit: cover;
        }

        .featured-article-card .card-body {
            padding: 2rem;
        }

        /* Article Cards */
        .article-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            overflow: hidden;
            border: none;
            border-top: 4px solid var(--categoria-color);
        }

        .article-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .article-card .card-img-top {
            height: 200px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .article-card:hover .card-img-top {
            transform: scale(1.05);
        }

        /* List View */
        .article-list-item {
            background: white;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            margin-bottom: 1.5rem;
            overflow: hidden;
            border-left: 4px solid var(--categoria-color);
            transition: all 0.3s ease;
        }

        .article-list-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .article-list-item .row {
            align-items: center;
        }

        .article-list-item img {
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
        }

        /* Sidebar */
        .sidebar-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            border-top: 3px solid var(--categoria-color);
        }

        .sidebar-section h6 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .sidebar-section h6 i {
            margin-right: 0.5rem;
            color: var(--categoria-color);
        }

        /* Related Categories */
        .category-link {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-color);
            transition: all 0.3s ease;
            border: 1px solid #f1f3f4;
            margin-bottom: 0.5rem;
        }

        .category-link:hover {
            background: var(--light-bg);
            transform: translateX(5px);
            color: var(--text-color);
        }

        .category-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 0.75rem;
        }

        /* Pagination */
        .custom-pagination {
            margin-top: 3rem;
        }

        .page-link {
            border: none;
            border-radius: 8px;
            margin: 0 0.25rem;
            padding: 0.75rem 1rem;
            color: var(--text-color);
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: var(--categoria-color);
            color: white;
            transform: translateY(-2px);
        }

        .page-item.active .page-link {
            background: var(--categoria-color);
            border-color: var(--categoria-color);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--categoria-color);
            margin-bottom: 1rem;
            opacity: 0.7;
        }

        /* Loading States */
        .loading-skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
            border-radius: 8px;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .category-header {
                padding: 2rem 0 1rem;
            }
            
            .category-header h1 {
                font-size: 2rem;
            }
            
            .category-stats {
                gap: 1rem;
            }
            
            .stat-item {
                padding: 0.75rem 1rem;
            }
            
            .article-card .card-img-top {
                height: 160px;
            }
            
            .view-toggle {
                width: 100%;
                margin-top: 1rem;
            }
        }

        /* Print Styles */
        @media print {
            .navbar, .controls-section, .sidebar, .custom-pagination {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-universal.php'; ?>

    <!-- Breadcrumb -->
    <div class="custom-breadcrumb">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="../index.php">
                            <i class="fas fa-home me-1"></i>Inicio
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="index.php">Revista</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <?php echo htmlspecialchars($categoria['nombre']); ?>
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Category Header -->
    <header class="category-header">
        <div class="container text-center">
            <div class="category-icon" data-aos="zoom-in">
                <i class="fas fa-stethoscope"></i>
            </div>
            
            <h1 class="display-4 fw-bold mb-3" data-aos="fade-up">
                <?php echo htmlspecialchars($categoria['nombre']); ?>
            </h1>
            
            <?php if (!empty($categoria['descripcion'])): ?>
            <p class="lead mb-4" data-aos="fade-up" data-aos-delay="200">
                <?php echo htmlspecialchars($categoria['descripcion']); ?>
            </p>
            <?php endif; ?>
            
            <div class="category-stats" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($estadisticas['total_articulos'] ?? 0); ?></span>
                    <span class="stat-label">Artículos</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($estadisticas['total_visitas'] ?? 0); ?></span>
                    <span class="stat-label">Visitas Totales</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $estadisticas['articulos_destacados'] ?? 0; ?></span>
                    <span class="stat-label">Destacados</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($estadisticas['promedio_visitas'] ?? 0); ?></span>
                    <span class="stat-label">Promedio Visitas</span>
                </div>
            </div>
        </div>
    </header>

    <!-- Controls Section -->
    <div class="controls-section">
        <div class="container">
            <form method="GET" id="filtersForm">
                <input type="hidden" name="id" value="<?php echo $categoria['id']; ?>">
                
                <div class="row align-items-center">
                    <!-- Search -->
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="search-box">
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($busqueda); ?>" 
                                   placeholder="Buscar en <?php echo htmlspecialchars($categoria['nombre']); ?>...">
                            <button type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Sort -->
                    <div class="col-lg-3 col-md-6 mb-3">
                        <select class="form-select" name="sort" onchange="document.getElementById('filtersForm').submit()">
                            <option value="fecha_desc" <?php echo $ordenarPor === 'fecha_desc' ? 'selected' : ''; ?>>
                                Más recientes
                            </option>
                            <option value="fecha_asc" <?php echo $ordenarPor === 'fecha_asc' ? 'selected' : ''; ?>>
                                Más antiguos
                            </option>
                            <option value="titulo" <?php echo $ordenarPor === 'titulo' ? 'selected' : ''; ?>>
                                Por título A-Z
                            </option>
                            <option value="visitas" <?php echo $ordenarPor === 'visitas' ? 'selected' : ''; ?>>
                                Más visitados
                            </option>
                            <option value="destacadas" <?php echo $ordenarPor === 'destacadas' ? 'selected' : ''; ?>>
                                Destacados primero
                            </option>
                        </select>
                    </div>

                    <!-- View Toggle -->
                    <div class="col-lg-2 col-md-6 mb-3">
                        <div class="view-toggle">
                            <button type="button" onclick="changeView('grid')" 
                                    class="<?php echo $tipoVista === 'grid' ? 'active' : ''; ?>" 
                                    title="Vista en cuadrícula">
                                <i class="fas fa-th"></i>
                            </button>
                            <button type="button" onclick="changeView('list')" 
                                    class="<?php echo $tipoVista === 'list' ? 'active' : ''; ?>" 
                                    title="Vista en lista">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Results Info -->
                    <div class="col-lg-3 mb-3">
                        <div class="results-info text-lg-end">
                            <span class="text-muted">
                                <?php if ($totalNoticias > 0): ?>
                                    <?php echo count($noticias); ?> de <?php echo $totalNoticias; ?> artículos
                                    <?php if ($totalPaginas > 1): ?>
                                        (Página <?php echo $paginaActual; ?> de <?php echo $totalPaginas; ?>)
                                    <?php endif; ?>
                                <?php else: ?>
                                    Sin resultados
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container my-5">
        <div