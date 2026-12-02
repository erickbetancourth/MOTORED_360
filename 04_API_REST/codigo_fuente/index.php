<?php
/**
 * MOTORED 360 – API REST.
 *
 * Puerta de entrada única de /motored360/api/. La subruta llega en $_GET['ruta']
 * gracias al .htaccess de la raíz. Aquí se traducen los errores del núcleo al
 * formato {"error": "mensaje"} con su código HTTP.
 */

declare(strict_types=1);

require_once __DIR__ . '/nucleo/arranque.php';

require_once __DIR__ . '/auth/login.php';
require_once __DIR__ . '/usuarios/usuarios.php';
require_once __DIR__ . '/motos/motos.php';
require_once __DIR__ . '/clientes/clientes.php';

$ruta = trim((string) ($_GET['ruta'] ?? ''), '/');
$metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    if ($ruta === '') {
        responder([
            'servicio' => 'api',
            'estado' => 'ok',
            'autenticacion' => tokenDeCabecera() !== null ? 'presente' : 'ausente',
        ]);
    }

    if ($ruta === 'auth/login') {
        iniciarSesion();
    }

    if ($ruta === 'usuarios') {
        $sesion = exigirRol(['administrador']);

        if ($metodo === 'GET') {
            listarUsuarios();
        }

        if ($metodo === 'POST') {
            crearUsuario($sesion);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    if (preg_match('#^usuarios/(\d+)$#', $ruta, $partes) === 1) {
        $sesion = exigirRol(['administrador']);
        $id = (int) $partes[1];

        if ($metodo === 'GET') {
            verUsuario($id);
        }

        if ($metodo === 'PUT') {
            actualizarUsuario($sesion, $id);
        }

        if ($metodo === 'DELETE') {
            eliminarUsuario($sesion, $id);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    if ($ruta === 'motos') {
        $sesion = exigirRol(
            $metodo === 'GET' ? ['administrador', 'vendedor', 'tecnico'] : ['administrador']
        );

        if ($metodo === 'GET') {
            listarMotos();
        }

        if ($metodo === 'POST') {
            crearMoto($sesion);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    if (preg_match('#^motos/(\d+)$#', $ruta, $partes) === 1) {
        $id = (int) $partes[1];
        $sesion = exigirRol(
            $metodo === 'GET' ? ['administrador', 'vendedor', 'tecnico'] : ['administrador']
        );

        if ($metodo === 'GET') {
            verMoto($id);
        }

        if ($metodo === 'PUT') {
            actualizarMoto($sesion, $id);
        }

        if ($metodo === 'DELETE') {
            eliminarMoto($sesion, $id);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    if (preg_match('#^motos/(\d+)/disponibilidad$#', $ruta, $partes) === 1) {
        exigirRol(['administrador', 'vendedor', 'tecnico']);

        if ($metodo === 'GET') {
            disponibilidadMoto((int) $partes[1]);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    if (preg_match('#^motos/(\d+)/(descontar|reponer)$#', $ruta, $partes) === 1) {
        $sesion = exigirRol(['administrador', 'vendedor']);

        if ($metodo === 'POST' && $partes[2] === 'descontar') {
            descontarStock($sesion, (int) $partes[1]);
        }

        if ($metodo === 'POST' && $partes[2] === 'reponer') {
            reponerStock($sesion, (int) $partes[1]);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    if ($ruta === 'clientes') {
        $sesion = exigirRol(
            $metodo === 'GET' ? ['administrador', 'vendedor', 'tecnico'] : ['administrador', 'vendedor']
        );

        if ($metodo === 'GET') {
            listarClientes();
        }

        if ($metodo === 'POST') {
            crearCliente($sesion);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    if (preg_match('#^clientes/(\d+)$#', $ruta, $partes) === 1) {
        $id = (int) $partes[1];
        $sesion = exigirRol(match ($metodo) {
            'PUT' => ['administrador', 'vendedor'],
            'DELETE' => ['administrador'],
            default => ['administrador', 'vendedor', 'tecnico'],
        });

        if ($metodo === 'GET') {
            verCliente($id);
        }

        if ($metodo === 'PUT') {
            actualizarCliente($sesion, $id);
        }

        if ($metodo === 'DELETE') {
            eliminarCliente($sesion, $id);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    if (preg_match('#^clientes/(\d+)/ventas$#', $ruta, $partes) === 1) {
        exigirRol(['administrador', 'vendedor']);

        if ($metodo === 'GET') {
            ventasDeCliente((int) $partes[1]);
        }

        throw new ErrorHttp('Método no permitido para esta ruta.', 400);
    }

    throw new ErrorHttp('Ruta no encontrada.', 404);
} catch (ErrorHttp $e) {
    responderError($e->getMessage(), $e->codigoHttp());
} catch (Throwable $e) {
    error_log('MOTORED 360 – API: ' . $e->getMessage());

    responderError('Error interno del servidor.', 500);
}
