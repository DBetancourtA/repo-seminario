<?php
declare(strict_types=1);

/** Conversación entre docente y estudiante dentro de un proyecto. */
final class Comentarios
{
    public const TEMAS = [
        'general'      => 'General',
        'bitacora'     => 'Bitácora',
        'entregable'   => 'Entregable',
        'base_datos'   => 'Base de datos',
        'arquitectura' => 'Arquitectura',
        'codigo'       => 'Código',
    ];

    public static function disponible(): bool
    {
        return DB::hasTable('proyecto_comentarios') && DB::hasTable('proyecto_lecturas');
    }

    public static function temaLabel(string $t): string
    {
        return self::TEMAS[$t] ?? 'General';
    }

    /** Hilos del proyecto: abiertos primero (más recientes arriba), luego resueltos. */
    public static function hilos(int $pid): array
    {
        $rows = DB::all(
            'SELECT c.*, u.nombres, u.apellidos, u.rol FROM proyecto_comentarios c
             JOIN users u ON u.id = c.user_id WHERE c.proyecto_id = ? ORDER BY c.created_at, c.id',
            [$pid]
        );
        $hilos = [];
        foreach ($rows as $r) {
            if ($r['parent_id'] === null) {
                $r['respuestas'] = [];
                $hilos[(int)$r['id']] = $r;
            }
        }
        foreach ($rows as $r) {
            if ($r['parent_id'] !== null && isset($hilos[(int)$r['parent_id']])) {
                $hilos[(int)$r['parent_id']]['respuestas'][] = $r;
            }
        }
        foreach ($hilos as &$h) {
            $ultimo = $h['respuestas'] ? end($h['respuestas'])['created_at'] : $h['created_at'];
            $h['actividad'] = $ultimo;
        }
        unset($h);
        usort($hilos, fn($a, $b) => [$a['resuelto'], $b['actividad']] <=> [$b['resuelto'], $a['actividad']]);
        return $hilos;
    }

    public static function vistoEn(int $pid, int $userId): ?string
    {
        return DB::value('SELECT visto_at FROM proyecto_lecturas WHERE proyecto_id = ? AND user_id = ?', [$pid, $userId]);
    }

    public static function marcarVisto(int $pid, int $userId): void
    {
        DB::run(
            'INSERT INTO proyecto_lecturas (proyecto_id, user_id, visto_at) VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE visto_at = NOW()',
            [$pid, $userId]
        );
    }

    /** Comentarios de otras personas posteriores a la última visita. */
    public static function noLeidos(int $pid, int $userId): int
    {
        if (!self::disponible()) {
            return 0;
        }
        return (int) DB::value(
            "SELECT COUNT(*) FROM proyecto_comentarios c
             LEFT JOIN proyecto_lecturas l ON l.proyecto_id = c.proyecto_id AND l.user_id = ?
             WHERE c.proyecto_id = ? AND c.user_id <> ? AND c.created_at > COALESCE(l.visto_at, '1970-01-01')",
            [$userId, $pid, $userId]
        );
    }

    /** Para el docente: proyecto_id => mensajes de estudiantes sin leer. */
    public static function noLeidosDocente(int $adminId, ?int $convId = null): array
    {
        if (!self::disponible()) {
            return [];
        }
        $sql = "SELECT c.proyecto_id, COUNT(*) n FROM proyecto_comentarios c
                JOIN users u ON u.id = c.user_id AND u.rol = 'estudiante'
                JOIN proyectos p ON p.id = c.proyecto_id
                LEFT JOIN proyecto_lecturas l ON l.proyecto_id = c.proyecto_id AND l.user_id = ?
                WHERE c.created_at > COALESCE(l.visto_at, '1970-01-01')";
        $params = [$adminId];
        if ($convId) {
            $sql .= ' AND p.convocatoria_id = ?';
            $params[] = $convId;
        }
        $sql .= ' GROUP BY c.proyecto_id';
        return array_map('intval', array_column(DB::all($sql, $params), 'n', 'proyecto_id'));
    }

    /** Hilos abiertos iniciados por el docente (para el resumen del estudiante). */
    public static function abiertos(int $pid): int
    {
        if (!self::disponible()) {
            return 0;
        }
        return (int) DB::value('SELECT COUNT(*) FROM proyecto_comentarios WHERE proyecto_id = ? AND parent_id IS NULL AND resuelto = 0', [$pid]);
    }
}
