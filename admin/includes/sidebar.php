<!-- Sidebar -->
<nav class="admin-sidebar" id="sidebar">
    <div class="sidebar-header">
        <h4><i class="fas fa-heartbeat me-2"></i>Doctor Frontera</h4>
        <small>Panel de Administración</small>
    </div>
    
    <ul class="navbar-nav sidebar-nav">
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>Dashboard
            </a>
        </li>
        <li class="nav-item mt-2">
            <div class="px-3 mb-2 small text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Gestión de Contenido</div>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-homepage.php' ? 'active' : ''; ?>" href="manage-homepage.php">
                <i class="fas fa-home"></i>Gestionar Inicio
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-news.php' ? 'active' : ''; ?>" href="manage-news.php">
                <i class="fas fa-newspaper"></i>Noticias
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-institutions.php' ? 'active' : ''; ?>" href="manage-institutions.php">
                <i class="fas fa-hospital"></i>Instituciones
            </a>
        </li>

        <li class="nav-item mt-3">
            <div class="px-3 mb-2 small text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Panel de Profesionales</div>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-doctors.php' ? 'active' : ''; ?>" href="manage-doctors.php">
                <i class="fas fa-user-md"></i>Médicos Gral.
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-veterinarios.php' ? 'active' : ''; ?>" href="manage-veterinarios.php">
                <i class="fas fa-paw"></i>Veterinarios
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-dentistas.php' ? 'active' : ''; ?>" href="manage-dentistas.php">
                <i class="fas fa-tooth"></i>Dentistas
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-psicologos.php' ? 'active' : ''; ?>" href="manage-psicologos.php">
                <i class="fas fa-brain"></i>Psicólogos
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-nutriologos.php' ? 'active' : ''; ?>" href="manage-nutriologos.php">
                <i class="fas fa-apple-alt"></i>Nutriólogos
            </a>
        </li>

        <li class="nav-item mt-3">
            <div class="px-3 mb-2 small text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Administración</div>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-users.php' ? 'active' : ''; ?>" href="manage-users.php">
                <i class="fas fa-users"></i>Usuarios
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-specialties.php' ? 'active' : ''; ?>" href="manage-specialties.php">
                <i class="fas fa-stethoscope"></i>Especialidades
            </a>
        </li>
        
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-cupons.php' ? 'active' : ''; ?>" href="manage-cupons.php">
                <i class="fas fa-ticket-alt"></i>Cupones
            </a>
        </li>
        
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
                <i class="fas fa-cog"></i>Configuración
            </a>
        </li>
        <li class="nav-item mt-3">
            <a class="nav-link" href="../index.php" target="_blank">
                <i class="fas fa-external-link-alt"></i>Ver Sitio Web
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="../auth/logout.php">
                <i class="fas fa-sign-out-alt"></i>Cerrar Sesión
            </a>
        </li>
    </ul>
</nav>
