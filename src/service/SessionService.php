<?php

namespace services;

use models\User;

require_once __DIR__ . '/../models/User.php';

/**
 * Class SessionService
 * @package services
 * Esta clase se encarga de gestionar la sesión de usuario
 */
class SessionService
{
    // Instancia unica del servicio
    private static $instance = null;

    // Tiempo maximo de inactividad: una hora
    private $expireAfterSeconds = 3600;

    // Constructor privado para aplicar Singleton
    private function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Comprobar si la sesion ha caducado
        if (
            isset($_SESSION['last_activity']) &&
            (time() - $_SESSION['last_activity']) > $this->expireAfterSeconds
        ) {
            $_SESSION = [];
            session_regenerate_id(true);
        }

        // Inicializar las variables de sesion
        if (!isset($_SESSION['visitas'])) {
            $_SESSION['visitas'] = 0;
        }

        $_SESSION['loggedIn'] = isset($_SESSION['user']['id']);

        // Actualizar la ultima actividad
        $_SESSION['last_activity'] = time();
    }

    // Obtener la instancia unica
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    // Guardar los datos del usuario en la sesion
    public function setUser(User $user)
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $user->id,
            'nombre' => $user->nombre,
            'email' => $user->email,
            'rol' => $user->rol,
            'last_login' => date('d/m/Y H:i:s')
        ];

        $_SESSION['loggedIn'] = true;
        $_SESSION['visitas'] = 0;
        $_SESSION['last_activity'] = time();
    }

    // Obtener los datos del usuario conectado
    public function getUser()
    {
        return $_SESSION['user'] ?? null;
    }

    // Obtener el identificador del usuario
    public function getUserId()
    {
        return $_SESSION['user']['id'] ?? null;
    }

    // Obtener el rol del usuario
    public function getUserRole()
    {
        return $_SESSION['user']['rol'] ?? null;
    }

    // Comprobar si hay un usuario conectado
    public function isLoggedIn()
    {
        return isset($_SESSION['loggedIn'])
            && $_SESSION['loggedIn'] === true
            && isset($_SESSION['user']['id']);
    }

    // Comprobar si el usuario tiene un rol determinado
    public function hasRole($role)
    {
        return $this->isLoggedIn()
            && $this->getUserRole() === $role;
    }

    // Registrar una visita al catalogo
    public function registerVisit()
    {
        if ($this->isLoggedIn()) {
            $_SESSION['visitas']++;
        }

        return $_SESSION['visitas'];
    }

    // Obtener el numero de visitas
    public function getVisits()
    {
        return $_SESSION['visitas'] ?? 0;
    }

    // Obtener la fecha del ultimo inicio de sesion
    public function getLastLogin()
    {
        return $_SESSION['user']['last_login'] ?? null;
    }

    // Cerrar la sesion
    public function logout()
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}
