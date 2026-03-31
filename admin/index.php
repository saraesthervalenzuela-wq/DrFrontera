<?php
// doctor-frontera/admin/index.php

require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/functions.php';

// Verificar autenticación y permisos
if (!isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit;
}

if (!isAdmin()) {
    header('Location: ../index.php');
    exit;
}

// Redirigir al dashboard
header('Location: dashboard.php');
exit;