<?php
/**
 * Modelo Usuario: ÚNICO lugar donde se escribe SQL sobre la tabla usuarios.
 * Todas las consultas con datos externos son preparadas (prepare + execute).
 */
class Usuario
{
    public const FACULTADES = [
        'Ingeniería Civil',
        'Ingeniería Eléctrica',
        'Ingeniería Industrial',
        'Ingeniería Mecánica',
        'Ingeniería de Sistemas Computacionales',
        'Ciencias y Tecnología',
    ];

    /** Datos públicos de un usuario (sin la contraseña). */
    public static function buscarPorId(int $id): ?array
    {
        $sql = 'SELECT id, nombre, email, facultad, rol, activo, creado_en
                FROM usuarios WHERE id = ?';
        $stmt = Database::conexion()->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Incluye password_hash: solo se usa para verificar el login. */
    public static function buscarPorEmail(string $email): ?array
    {
        $sql = 'SELECT id, nombre, email, password_hash, rol, activo
                FROM usuarios WHERE email = ?';
        $stmt = Database::conexion()->prepare($sql);
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public static function existeEmail(string $email): bool
    {
        $stmt = Database::conexion()->prepare('SELECT 1 FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        return (bool) $stmt->fetchColumn();
    }

    /** Crea un usuario normal. El rol NO se recibe: la BD pone 'usuario'. */
    public static function crear(string $nombre, string $email, string $facultad, string $password): int
    {
        $sql = 'INSERT INTO usuarios (nombre, email, facultad, password_hash)
                VALUES (:nombre, :email, :facultad, :hash)';
        $pdo = Database::conexion();
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'nombre'   => $nombre,
            'email'    => $email,
            'facultad' => $facultad,
            'hash'     => password_hash($password, PASSWORD_DEFAULT),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizarPerfil(int $id, string $nombre, string $facultad): void
    {
        $stmt = Database::conexion()->prepare(
            'UPDATE usuarios SET nombre = ?, facultad = ? WHERE id = ?'
        );
        $stmt->execute([$nombre, $facultad, $id]);
    }

    public static function verificarPassword(int $id, string $password): bool
    {
        $stmt = Database::conexion()->prepare('SELECT password_hash FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        return $hash !== false && password_verify($password, $hash);
    }

    public static function cambiarPassword(int $id, string $password): void
    {
        $stmt = Database::conexion()->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }
}
