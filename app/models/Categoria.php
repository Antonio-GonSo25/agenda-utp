<?php
/**
 * Modelo Categoria: acceso a la tabla categorias.
 */
class Categoria
{
    /** Categorías activas, para los filtros y los formularios. */
    public static function activas(): array
    {
        return Database::conexion()
            ->query('SELECT id, nombre FROM categorias WHERE activo = 1 ORDER BY nombre')
            ->fetchAll();
    }

    /** Todas las categorías con su número de eventos (para el admin, RF-10). */
    public static function todasConConteo(): array
    {
        return Database::conexion()->query(
            'SELECT c.*, (SELECT COUNT(*) FROM eventos e WHERE e.categoria_id = c.id) AS eventos
             FROM categorias c ORDER BY c.nombre'
        )->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $stmt = Database::conexion()->prepare('SELECT * FROM categorias WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** ¿Existe otra categoría con ese nombre? (al editar se excluye la propia) */
    public static function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        $stmt = Database::conexion()->prepare('SELECT 1 FROM categorias WHERE nombre = ? AND id <> ?');
        $stmt->execute([$nombre, $excluirId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    public static function crear(string $nombre, ?string $descripcion): void
    {
        $stmt = Database::conexion()->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)');
        $stmt->execute([$nombre, $descripcion]);
    }

    public static function actualizar(int $id, string $nombre, ?string $descripcion): void
    {
        $stmt = Database::conexion()->prepare('UPDATE categorias SET nombre = ?, descripcion = ? WHERE id = ?');
        $stmt->execute([$nombre, $descripcion, $id]);
    }

    public static function cambiarActivo(int $id, bool $activo): void
    {
        $stmt = Database::conexion()->prepare('UPDATE categorias SET activo = ? WHERE id = ?');
        $stmt->execute([(int) $activo, $id]);
    }

    public static function eliminar(int $id): void
    {
        $stmt = Database::conexion()->prepare('DELETE FROM categorias WHERE id = ?');
        $stmt->execute([$id]);
    }
}
