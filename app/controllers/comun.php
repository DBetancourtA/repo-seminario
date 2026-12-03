<?php
declare(strict_types=1);

function home(): void
{
    $u = Auth::user();
    if (!$u) {
        redirect('login');
    }
    redirect($u['rol'] === 'admin' ? 'admin' : 'panel');
}

/** Sirve imágenes subidas comprobando que quien las pide sea el dueño o el docente. */
function archivo(): void
{
    $u = Auth::requireLogin();
    $tipo = input('t');
    $id = input_int('id');

    if ($tipo === 'proyecto') {
        $row = DB::one('SELECT pc.ruta, p.user_id FROM proyecto_capturas pc JOIN proyectos p ON p.id = pc.proyecto_id WHERE pc.id = ?', [$id]);
    } elseif ($tipo === 'avance') {
        $row = DB::one('SELECT ac.ruta, p.user_id FROM avance_capturas ac JOIN avances a ON a.id = ac.avance_id JOIN proyectos p ON p.id = a.proyecto_id WHERE ac.id = ?', [$id]);
    } else {
        abort(404);
    }
    if (!$row || ((int)$row['user_id'] !== (int)$u['id'] && $u['rol'] !== 'admin')) {
        abort(404);
    }
    $path = Upload::path($row['ruta']);
    if (!$path) {
        abort(404);
    }
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
}

/** PDF semanal. Estudiante: su proyecto. Docente: ?proyecto=ID */
function reporte(): void
{
    $u = Auth::requireLogin();
    $semana = input_int('semana');

    if ($u['rol'] === 'admin') {
        $pid = input_int('proyecto');
    } else {
        $conv = Repo::convocatoriaDe((int)$u['id']);
        $p = $conv ? Repo::proyectoDe((int)$u['id'], (int)$conv['id']) : null;
        $pid = $p ? (int)$p['id'] : 0;
    }
    $proyecto = $pid ? Repo::proyecto($pid) : null;
    if (!$proyecto) {
        abort(404, 'No hay un proyecto para generar el reporte.');
    }
    require_once APP . '/Report.php';
    $r = Report::build($proyecto, $semana);
    if (isset($r['error'])) {
        flash('warn', $r['error']);
        $u['rol'] === 'admin' ? redirect('admin/proyecto', ['id' => $pid]) : redirect('semana', ['n' => $semana]);
    }
    $nombre = sprintf('reporte-semana-%02d-%s.pdf', $semana, preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $proyecto['apellidos'] . '-' . $proyecto['nombres'])));
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . strtolower($nombre) . '"');
    header('Cache-Control: private, no-store');
    echo $r['pdf'];
}

/** Página pública: comprueba un código impreso en un reporte PDF. */
function verificar(): void
{
    $codigo = strtoupper(input('c'));
    $rep = null;
    $integro = null;
    if ($codigo !== '') {
        $rep = DB::one(
            'SELECT r.*, p.titulo, p.convocatoria_id, u.nombres, u.apellidos, c.nombre AS conv_nombre
             FROM reportes r JOIN proyectos p ON p.id = r.proyecto_id JOIN users u ON u.id = p.user_id
             JOIN convocatorias c ON c.id = p.convocatoria_id WHERE r.codigo = ?',
            [$codigo]
        );
        if ($rep) {
            require_once APP . '/Report.php';
            $integro = hash_equals($rep['hash'], Report::contentHash((int)$rep['proyecto_id'], (int)$rep['convocatoria_id'], (int)$rep['semana']));
        }
    }
    view('verificar', ['titulo' => 'Verificar reporte', 'codigo' => $codigo, 'rep' => $rep, 'integro' => $integro], 'auth');
}

/* =====================  COMENTARIOS  ===================== */

/** Proyecto si el usuario actual puede comentar en él (docente: cualquiera; estudiante: los suyos). */
function proyecto_comentable(int $pid): ?array
{
    $u = Auth::user();
    $p = DB::one('SELECT * FROM proyectos WHERE id = ?', [$pid]);
    if (!$p || !$u) {
        return null;
    }
    return ($u['rol'] === 'admin' || (int)$p['user_id'] === (int)$u['id']) ? $p : null;
}

function volver_a_comentarios(array $u, int $pid, ?int $hilo = null): never
{
    $ancla = '#' . ($hilo ? 'hilo-' . $hilo : 'comentarios');
    $url = $u['rol'] === 'admin'
        ? url('admin/proyecto', array_filter(['id' => $pid, 'f' => input('f'), 'q' => input('q')]))
        : url('proyecto');
    header('Location: ' . $url . $ancla);
    exit;
}

function comentarGuardar(): void
{
    $u = Auth::requireLogin();
    if (!is_post() || !Comentarios::disponible()) {
        abort(405);
    }
    $p = proyecto_comentable(input_int('proyecto_id'));
    if (!$p) {
        abort(403);
    }
    $texto = trim((string)input('texto'));
    $parent = input_int('parent_id') ?: null;
    if ($parent) {
        $raiz = DB::one('SELECT * FROM proyecto_comentarios WHERE id = ? AND proyecto_id = ? AND parent_id IS NULL', [$parent, $p['id']]);
        if (!$raiz) {
            abort(404);
        }
    }
    if (mb_strlen($texto) < 2) {
        flash('warn', 'Escribe el comentario antes de enviarlo.');
        volver_a_comentarios($u, (int)$p['id'], $parent);
    }
    $tema = array_key_exists(input('tema'), Comentarios::TEMAS) ? input('tema') : 'general';
    $ref = mb_substr(trim((string)input('referencia')), 0, 120);
    $id = DB::insert(
        'INSERT INTO proyecto_comentarios (proyecto_id, parent_id, user_id, tema, referencia, texto) VALUES (?,?,?,?,?,?)',
        [$p['id'], $parent, $u['id'], $parent ? 'general' : $tema, $parent ? null : ($ref ?: null), mb_substr($texto, 0, 3000)]
    );
    if ($parent) {
        // Si alguien responde, el hilo vuelve a estar abierto
        DB::run('UPDATE proyecto_comentarios SET resuelto = 0 WHERE id = ?', [$parent]);
    }
    Comentarios::marcarVisto((int)$p['id'], (int)$u['id']);
    flash('ok', $parent ? 'Respuesta enviada.' : 'Comentario enviado.');
    volver_a_comentarios($u, (int)$p['id'], $parent ?: $id);
}

function comentarioResolver(): void
{
    $u = Auth::requireLogin();
    if (!is_post() || !Comentarios::disponible()) {
        abort(405);
    }
    $c = DB::one('SELECT * FROM proyecto_comentarios WHERE id = ? AND parent_id IS NULL', [input_int('id')]);
    if (!$c || !proyecto_comentable((int)$c['proyecto_id'])) {
        abort(403);
    }
    $nuevo = $c['resuelto'] ? 0 : 1;
    DB::run('UPDATE proyecto_comentarios SET resuelto = ? WHERE id = ?', [$nuevo, $c['id']]);
    flash('ok', $nuevo ? 'Marcado como resuelto.' : 'Comentario reabierto.');
    volver_a_comentarios($u, (int)$c['proyecto_id'], (int)$c['id']);
}
