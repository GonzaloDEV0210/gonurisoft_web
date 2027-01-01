<?php
/**
 * Plantilla de configuración SMTP para Gonuri Soft.
 * Copia este archivo como "api/config.php" en tu servidor (Hostinger)
 * y coloca ahí tu contraseña real. "api/config.php" está en .gitignore
 * para que nunca se suba a GitHub.
 */
return [
    'smtp_host'  => 'smtp.hostinger.com',
    'smtp_port'  => 465, // 465 (SSL) recomendado por Hostinger
    'smtp_user'  => 'contacto@gonurisoft.com',
    'smtp_pass'  => 'TU_CONTRASENA_DE_HOSTINGER',
    'to_email'   => 'contacto@gonurisoft.com',
    'from_name'  => 'Gonuri Soft Web',
];
