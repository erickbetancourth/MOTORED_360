<?php
/**
 * MOTORED 360 – Configuración de ejemplo.
 *
 * Copiar este archivo como config.php en cada máquina y rellenar los valores reales:
 *     cp config.ejemplo.php config.php
 *
 * config.php está en .gitignore y NUNCA se versiona.
 * Para generar una clave JWT:
 *     php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
 */

return [
    'bd' => [
        'servidor'     => 'localhost',
        'puerto'       => 3306,
        'base'         => 'motored360',
        'usuario'      => 'cambiar_usuario',
        'contrasena'   => 'cambiar_contrasena',
        'juego_caracteres' => 'utf8mb4',
    ],
    'jwt' => [
        'clave'     => 'cambiar_por_una_cadena_larga_y_aleatoria',
        'algoritmo' => 'HS256',
        'duracion'  => 3600,
        'emisor'    => 'motored360',
    ],
];
