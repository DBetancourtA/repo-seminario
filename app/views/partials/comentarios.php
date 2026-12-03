<?php
/** @var array $p @var array $hilos @var ?string $visto @var array $volver */
$yo = Auth::user();
$esDocente = $yo['rol'] === 'admin';
$abiertos = array_values(array_filter($hilos, fn($h) => !$h['resuelto']));
$resueltos = array_values(array_filter($hilos, fn($h) => $h['resuelto']));
$esNuevo = fn($c) => (int)$c['user_id'] !== (int)$yo['id'] && ($visto === null || $c['created_at'] > $visto);
$quien = fn($c) => ($c['rol'] === 'admin' ? 'Docente · ' : '') . e(explode(' ', $c['nombres'])[0] . ' ' . explode(' ', $c['apellidos'])[0]);
$hidden = function () use ($p, $volver) {
    $h = csrf_field() . '<input type="hidden" name="proyecto_id" value="' . (int)$p['id'] . '">';
    foreach ($volver as $k => $v) {
        if ($v !== '' && $v !== null) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $h;
};
$nuevosEn = fn($h) => count(array_filter(array_merge([$h], $h['respuestas']), $esNuevo));
$totalNuevos = array_sum(array_map($nuevosEn, $hilos));
$render = function (array $h) use ($esNuevo, $quien, $hidden, $esDocente, $nuevosEn) {
  $todos = array_merge([$h], $h['respuestas']);
  $ultimo = end($todos);
  $nn = $nuevosEn($h);
  $resp = count($h['respuestas']);
?>
  <details class="thread<?= $h['resuelto'] ? ' is-resolved' : '' ?>" id="hilo-<?= (int)$h['id'] ?>"<?= $nn ? ' open' : '' ?>>
    <summary class="thread-head">
      <span class="badge badge-accent"><?= e(Comentarios::temaLabel($h['tema'])) ?></span>
      <?php if ($h['referencia']): ?><span class="small muted"><?= e($h['referencia']) ?></span><?php endif; ?>
      <?php if ($h['resuelto']): ?><span class="badge badge-ok">Resuelto</span><?php endif; ?>
      <?php if ($nn): ?><span class="badge badge-warn"><?= $nn ?> nuevo<?= $nn > 1 ? 's' : '' ?></span><?php endif; ?>
      <span class="thread-preview"><b><?= $quien($ultimo) ?>:</b> <?= e(mb_strimwidth(preg_replace('/\s+/', ' ', $ultimo['texto']), 0, 110, '…')) ?></span>
      <span class="thread-count small muted"><?= $resp ? $resp . ' respuesta' . ($resp > 1 ? 's' : '') . ' · ' : '' ?><?= e(fecha_corta($ultimo['created_at'])) ?></span>
    </summary>
    <div class="thread-body">
    <?php foreach (array_merge([$h], $h['respuestas']) as $c): ?>
      <div class="msg<?= $c['rol'] === 'admin' ? ' msg-docente' : '' ?>">
        <div class="msg-meta"><b><?= $quien($c) ?></b> · <?= e(fecha_hora($c['created_at'])) ?><?php if ($esNuevo($c)): ?> <span class="badge badge-warn">Nuevo</span><?php endif; ?></div>
        <p class="msg-text"><?= nl2br(e($c['texto'])) ?></p>
      </div>
    <?php endforeach; ?>
    <div class="thread-actions">
      <form class="reply" method="post" action="<?= e(url('comentario')) ?>">
        <?= $hidden() ?><input type="hidden" name="parent_id" value="<?= (int)$h['id'] ?>">
        <label class="sr-only" for="r-<?= (int)$h['id'] ?>">Responder</label>
        <textarea class="textarea" id="r-<?= (int)$h['id'] ?>" name="texto" rows="1" maxlength="3000" placeholder="Responder…"></textarea>
        <button class="btn btn-sm" type="submit">Responder</button>
      </form>
      <form method="post" action="<?= e(url('comentario/resolver')) ?>">
        <?= $hidden() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
        <button class="btn btn-sm btn-ghost" type="submit"><?= $h['resuelto'] ? 'Reabrir' : icon('check', 14) . ' Marcar resuelto' ?></button>
      </form>
    </div>
    </div>
  </details>
<?php };
?>
<section class="section comments">
<?php
$meta = count($abiertos) . ' abierto' . (count($abiertos) === 1 ? '' : 's')
      . ($resueltos ? ' · ' . count($resueltos) . ' resuelto' . (count($resueltos) === 1 ? '' : 's') : '')
      . ($totalNuevos ? ' · <span class="badge badge-warn">' . $totalNuevos . ' nuevo' . ($totalNuevos > 1 ? 's' : '') . '</span>' : '');
fold_open(($esDocente ? 'd' : 'e') . '-comentarios', 'Comentarios', $meta, !$esDocente, $totalNuevos > 0, 'comentarios');
?>

  <details class="new-wrap"<?= $hilos ? '' : ' open' ?>>
  <summary class="btn btn-sm"><?= icon('plus', 14) ?> <?= $esDocente ? 'Escribir un comentario nuevo' : 'Escribir un mensaje nuevo' ?></summary>
  <form class="comment-new" method="post" action="<?= e(url('comentario')) ?>">
    <?= $hidden() ?>
    <div class="comment-new-top">
      <label class="sr-only" for="c-tema">Tema</label>
      <select class="select" id="c-tema" name="tema">
        <?php foreach (Comentarios::TEMAS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?>
      </select>
      <label class="sr-only" for="c-ref">Referencia</label>
      <input class="input" id="c-ref" name="referencia" maxlength="120" placeholder="Referencia (opcional): Semana 3 · Clase 2, Manual técnico…">
    </div>
    <label class="sr-only" for="c-texto"><?= $esDocente ? 'Comentario para el estudiante' : 'Mensaje para tu docente' ?></label>
    <textarea class="textarea" id="c-texto" name="texto" rows="3" maxlength="3000" placeholder="<?= $esDocente ? 'Escribe una observación o sugerencia para el estudiante…' : 'Escribe una duda o un mensaje para tu docente…' ?>"></textarea>
    <div><button class="btn btn-primary btn-sm" type="submit"><?= $esDocente ? 'Enviar comentario' : 'Enviar mensaje' ?></button></div>
  </form>
  </details>

  <?php if (!$hilos): ?>
    <p class="muted small">Todavía no hay comentarios en este proyecto.</p>
  <?php endif; ?>
  <div class="threads"><?php foreach ($abiertos as $h) $render($h); ?></div>
  <?php if ($resueltos): ?>
    <details class="resolved">
      <summary>Ver resueltos (<?= count($resueltos) ?>)</summary>
      <div class="threads"><?php foreach ($resueltos as $h) $render($h); ?></div>
    </details>
  <?php endif; ?>
<?php fold_close(); ?>
</section>
