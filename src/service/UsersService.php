<?php

namespace services;

use Exception;
use models\User;
use PDO;

require_once __DIR__ . '/../models/User.php';

class UsersService
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Comprobar los datos de acceso del usuario
    public function authenticate($username, $password): User
    {
        // Buscar al usuario por su correo electronico
        $stmt = $this->db->prepare(
            "SELECT * FROM usuarios WHERE nombre = :nombre"
        );

        $stmt->execute([
            'nombre' => $username
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Comprobar si existe el usuario y si la contraseña es correcta
        if (!$row || !password_verify($password, $row['password'])) {
            throw new Exception("Correo electronico o contraseña incorrectos.");
        }

        // Crear el objeto User con los datos de la base de datos
        $user = new User(
            $row['id'],
            $row['nombre'],
            $row['email'],
            $row['password'],
            $row['rol']
        );

        return $user;
    }
}
