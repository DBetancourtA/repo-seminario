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
  <div class="note" style="margin-bottom:24px"><strong>Ficha cerrada</strong>Desde la semana <?= (int)$conv['semana_congelamiento'] ?> solo el docente puede modificar la ficha del proyecto; si necesitas una corrección, pídesela en clase. La excepción son los <a href="#repositorio">enlaces del repositorio y la demo</a>, que puedes actualizar cuando quieras.</div>
<?php endif; ?>

<div class="grid-2">
  <section>
    <?php fold_open('e-ficha', 'Ficha del proyecto', '', true); ?>
    <?php partial('ficha', compact('p', 'objetivos', 'capturas', 'tecs')); ?>
    <?php fold_close(); ?>

    <?php if (Cambios::repoEditable($p)): ?>
    <div class="section" id="repositorio">
      <div class="section-head"><h2>Repositorio y demo</h2><span class="meta">Puedes actualizarlos en cualquier momento</span></div>
      <form method="post" action="<?= e(url('proyecto/repositorio')) ?>" class="form" style="gap:8px" novalidate>
        <?= csrf_field() ?>
        <div class="field">
          <label for="repo_url">Repositorio Git</label>
          <input class="input mono" id="repo_url" name="repo_url" type="url" placeholder="https://github.com/usuario/proyecto" value="<?= e(old('repo_url', $p['repo_url'] ?? '')) ?>"<?= invalid('repo_url') ?>>
          <?= field_error('repo_url') ?>
          <?php partial('repo_hint', ['for' => 'repo_url']); ?>
        </div>
        <div class="field">
          <label for="demo_url">Demo en GitHub Pages <span class="opt">(opcional)</span></label>
          <input class="input mono" id="demo_url" name="demo_url" type="url" placeholder="https://usuario.github.io/proyecto" value="<?= e(old('demo_url', $p['demo_url'] ?? '')) ?>"<?= invalid('demo_url') ?>>
          <?= field_error('demo_url') ?>
        </div>
        <div><button class="btn" type="submit">Guardar enlaces</button></div>
      </form>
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
