<?php $nPend = count(array_filter($cambios, fn($c) => $c['estado'] === 'pendiente')); ?>
<div class="page-head">
  <div>
    <p class="eyebrow"><a href="<?= e(url('panel')) ?>">Mi seminario</a><span aria-hidden="true">/</span><span>Ficha del proyecto</span></p>
    <h1><?= e($p['titulo']) ?></h1>
  </div>
  <div class="actions">
    <?php if ($p['estado'] === 'rechazado'): ?>
      <a class="btn btn-primary" href="<?= e(url('proyecto', ['nuevo' => 1])) ?>"><?= icon('plus', 16) ?> Nueva propuesta</a>
    <?php else: ?>
      <?php if ($puedeAjustar): ?><a class="btn btn-primary" href="<?= e(url('proyecto/ajustes')) ?>"><?= icon('edit', 16) ?> Ajustar ficha<?= $nPend ? ' · ' . $nPend . ' pendiente' . ($nPend > 1 ? 's' : '') : '' ?></a><?php endif; ?>
      <?php if (ProjectState::techEditable($p['estado'])): ?><a class="btn" href="<?= e(url('tecnologias')) ?>">Tecnologías</a><?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php partial('workflow', ['p' => $p, 'conv' => $conv, 'actual' => Calendar::currentWeek((int)$conv['id'])]); ?>

<?php if (!$puedeAjustar && in_array($p['estado'], ['aprobado', 'tecnologias_definidas', 'en_desarrollo', 'finalizado'], true) && $congela && date('Y-m-d') >= $congela): ?>
  <div class="note" style="margin-bottom:24px"><strong>Ficha cerrada</strong>Desde la semana <?= (int)$conv['semana_congelamiento'] ?> solo el docente puede modificar la ficha del proyecto; si necesitas una corrección, pídesela en clase. La excepción es el <a href="#repositorio">enlace del repositorio</a>, que puedes actualizar cuando quieras.</div>
<?php endif; ?>

<div class="grid-2">
  <section>
    <?php fold_open('e-ficha', 'Ficha del proyecto', '', true); ?>
    <?php partial('ficha', compact('p', 'objetivos', 'capturas', 'tecs')); ?>
    <?php fold_close(); ?>

    <?php if (Cambios::repoEditable($p)): ?>
    <div class="section" id="repositorio">
      <div class="section-head"><h2>Repositorio del proyecto</h2><span class="meta">Puedes actualizarlo en cualquier momento</span></div>
      <form method="post" action="<?= e(url('proyecto/repositorio')) ?>" class="form" style="gap:8px" novalidate>
        <?= csrf_field() ?>
        <label class="sr-only" for="repo_url">Enlace del repositorio</label>
        <div class="repo-inline">
          <input class="input mono" id="repo_url" name="repo_url" type="url" placeholder="https://github.com/usuario/proyecto" value="<?= e(old('repo_url', $p['repo_url'] ?? '')) ?>"<?= invalid('repo_url') ?>>
          <button class="btn" type="submit">Guardar enlace</button>
        </div>
        <?= field_error('repo_url') ?>
        <?php partial('repo_hint', ['for' => 'repo_url']); ?>
      </form>
    </div>

    <?php if (Cambios::demoDisponible()): $demo = $p['demo_url'] ?? ''; ?>
    <div class="section" id="demo">
      <div class="section-head"><h2>Demo publicada</h2><span class="meta">Puedes actualizarla en cualquier momento</span></div>
      <?php if ($demo): ?>
        <p class="demo-actual"><a class="btn btn-primary" href="<?= e($demo) ?>" target="_blank" rel="noopener"><?= icon('link', 16) ?> Abrir mi demo</a> <span class="mono small muted"><?= e($demo) ?></span></p>
      <?php endif; ?>
      <form method="post" action="<?= e(url('proyecto/demo')) ?>" class="form" style="gap:8px" novalidate>
        <?= csrf_field() ?>
        <label class="sr-only" for="demo_url">Enlace de la demo</label>
        <div class="repo-inline">
          <input class="input mono" id="demo_url" name="demo_url" type="url" placeholder="https://mi-proyecto.page.gd" value="<?= e(old('demo_url', $demo)) ?>"<?= invalid('demo_url') ?>>
          <button class="btn" type="submit"><?= $demo ? 'Actualizar demo' : 'Subir URL de la demo' ?></button>
        </div>
        <?= field_error('demo_url') ?>
        <p class="help">La dirección pública donde se ve tu demo o vitrina funcionando (InfinityFree, GitHub Pages, Netlify…). Si tiene inicio de sesión, pon las cuentas de prueba en la descripción de la demo o en tu README. Para borrarla, deja el campo vacío y guarda.</p>
      </form>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <?php
    $entLista = Entregables::deConvocatoria($conv);
    if ($entLista):
      $mias = Entregables::entregasDe((int)$p['id']);
      $ok = count(array_filter($mias, fn($e) => $e['estado'] === 'aprobado'));
    ?>
    <div class="section" id="entregables">
      <?php fold_open('e-entregables', 'Entregables: manuales, documento, video y presentación', $ok . ' de ' . count($entLista) . ' aprobados', true); ?>
      <p class="help" style="margin:0 0 12px">Aquí no se suben archivos: se pega el <b>enlace</b> del documento en Drive (o el video en YouTube) compartido en modo lectura con tu docente.</p>
      <ul class="ent-resumen">
        <?php foreach ($entLista as $ent):
          $en = $mias[(int)$ent['id']] ?? null;
          $st = Entregables::estado($en, $conv, $ent);
          $lim = Entregables::limite($conv, (int)$ent['semana']); ?>
        <li>
          <div>
            <strong><?= e($ent['nombre']) ?></strong>
            <span class="small muted">Semana <?= (int)$ent['semana'] ?><?= $lim ? ' · hasta el ' . e(fecha_corta($lim)) : '' ?></span>
            <?php if ($en && $en['url']): ?><div class="small"><a class="mono" href="<?= e($en['url']) ?>" target="_blank" rel="noopener">Abrir mi enlace ↗</a></div><?php endif; ?>
          </div>
          <span class="badge <?= e(Entregables::estadoBadge($st)) ?>"><?= e(Entregables::estadoLabel($st)) ?></span>
          <a class="btn btn-sm<?= $en ? '' : ' btn-primary' ?>" href="<?= e(url('entregables')) ?>#ent-<?= (int)$ent['id'] ?>"><?= $en ? 'Ver o cambiar' : 'Cargar enlace' ?></a>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php fold_close(); ?>
    </div>
    <?php endif; ?>

    <?php if ($cambios): ?>
    <div class="section">
      <?php fold_open('e-cambios', 'Registro de cambios', count($cambios) . ' cambio' . (count($cambios) === 1 ? '' : 's'), false); ?>
      <?php partial('cambios', ['cambios' => $cambios]); ?>
      <?php fold_close(); ?>
    </div>
    <?php endif; ?>
  </section>
  <aside aria-labelledby="hist">
    <?php fold_open('e-historial', 'Historial', count($historial) . ' evento' . (count($historial) === 1 ? '' : 's'), true); ?>
    <?php partial('historial', ['historial' => $historial]); ?>
    <?php fold_close(); ?>
  </aside>
</div>

<?php if (!empty($comDisp) && !empty($p['id'])) partial('comentarios', ['p' => $p, 'hilos' => $hilos, 'visto' => $visto, 'volver' => $volver]); ?>
