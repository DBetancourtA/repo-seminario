<?php
$tabs = ['' => 'Todos', 'en_revision' => 'Por revisar', 'observado' => 'Observados', 'aprobado' => 'Aprobados', 'tecnologias_definidas' => 'Con stack', 'en_desarrollo' => 'En desarrollo', 'finalizado' => 'Finalizados', 'rechazado' => 'Rechazados'];
$total = array_sum($conteo);
?>
<div class="page-head">
  <div>
    <p class="eyebrow"><span>Proyectos</span><?php if ($conv): ?><span aria-hidden="true">·</span><span><?= e($conv['periodo']) ?></span><?php endif; ?></p>
    <h1><?= $conv ? e($conv['nombre']) : 'Proyectos' ?></h1>
  </div>
  <?php if ($conv): ?><a class="btn" href="<?= e(url('admin/exportar', ['conv' => $conv['id']])) ?>"><?= icon('download', 16) ?> Exportar CSV</a><?php endif; ?>
</div>

<nav class="tabs" aria-label="Filtrar por estado">
  <?php $tabs = array_slice($tabs, 0, 2, true) + ['mensajes' => 'Mensajes nuevos', 'cambios' => 'Cambios pendientes'] + array_slice($tabs, 2, null, true);
  foreach ($tabs as $k => $l): $n = $k === '' ? $total : ($k === 'cambios' ? $conteoCambios : ($k === 'mensajes' ? count($sinLeer) : (int)($conteo[$k] ?? 0))); ?>
    <a href="<?= e(url('admin/proyectos', array_filter(['estado' => $k, 'q' => $q]))) ?>"<?= $estado === $k ? ' aria-current="true"' : '' ?>><?= e($l) ?><span class="count"><?= $n ?></span></a>
  <?php endforeach; ?>
</nav>

<form class="toolbar" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="admin/proyectos">
  <?php if ($estado !== ''): ?><input type="hidden" name="estado" value="<?= e($estado) ?>"><?php endif; ?>
  <label class="sr-only" for="q">Buscar</label>
  <input class="input" id="q" name="q" type="search" placeholder="Buscar por título, nombre o cédula" value="<?= e($q) ?>">
  <?php if (count($convs) > 1): ?>
    <label class="sr-only" for="conv">Convocatoria</label>
    <select class="select" id="conv" name="conv">
      <?php foreach ($convs as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$c['id'] === (int)($conv['id'] ?? 0) ? ' selected' : '' ?>><?= e($c['nombre'] . ' · ' . $c['periodo']) ?></option><?php endforeach; ?>
    </select>
  <?php endif; ?>
  <label class="sort-label" for="orden"><span class="small muted">Ordenar por</span>
    <select class="select" id="orden" name="orden" data-autosubmit>
      <?php foreach ($ordenes as $k => [$l]): ?><option value="<?= e($k) ?>"<?= $orden === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
  </label>
  <button class="btn" type="submit">Aplicar</button>
</form>

<?php if (!$rows): ?>
  <div class="panel empty"><strong>No hay proyectos con este filtro</strong><?= $q !== '' ? 'Prueba con otra búsqueda.' : 'Cuando los estudiantes registren sus proyectos aparecerán aquí.' ?></div>
<?php else: ?>
<div class="table-wrap">
  <table class="table">
    <?php
    // Encabezados que ordenan al hacer clic; un segundo clic invierte el orden cuando aplica.
    $th = function (string $label, string $asc, ?string $desc = null, string $cls = '') use ($orden, $estado, $q) {
        $activo = $orden === $asc || $orden === $desc;
        $sig = ($orden === $asc && $desc) ? $desc : $asc;
        $dir = ['estudiante' => '↑', 'estudiante_desc' => '↓', 'titulo' => '↑', 'estado' => '↑', 'actualizado' => '↓', 'avances_desc' => '↓', 'avances_asc' => '↑'];
        $flecha = $activo ? ($dir[$orden] ?? '') : '';
        $aria = $activo ? ($flecha === '↓' ? 'descending' : 'ascending') : 'none';
        echo '<th scope="col" class="' . e(trim("sortable $cls")) . '" aria-sort="' . $aria . '"><a href="' . e(url('admin/proyectos', array_filter(['estado' => $estado, 'q' => $q, 'orden' => $sig]))) . '">' . e($label) . '<span class="sort-ind" aria-hidden="true">' . $flecha . '</span></a></th>';
    };
    ?>
    <thead><tr><?php
      $th('Proyecto', 'titulo');
      $th('Estudiante', 'estudiante', 'estudiante_desc');
      $th('Estado', 'estado');
      $th('Avances', 'avances_desc', 'avances_asc', 'num');
      $th('Actualizado', 'actualizado');
    ?></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="title-cell"><a href="<?= e(url('admin/proyecto', array_filter(['id' => $r['id'], 'f' => $estado, 'q' => $q]))) ?>"><?= e($r['titulo']) ?></a><?php if (!empty($sinLeer[(int)$r['id']])): ?> <span class="badge badge-warn"><?= $sinLeer[(int)$r['id']] ?> mensaje<?= $sinLeer[(int)$r['id']] > 1 ? 's' : '' ?> nuevo<?= $sinLeer[(int)$r['id']] > 1 ? 's' : '' ?></span><?php endif; ?><?php if ($r['cambios_pend']): ?> <span class="badge badge-accent"><?= (int)$r['cambios_pend'] ?> cambio<?= $r['cambios_pend'] > 1 ? 's' : '' ?> por revisar</span><?php endif; ?><?php if (!empty($r['demo_url'])): ?><div class="small"><a class="demo-link" href="<?= e($r['demo_url']) ?>" target="_blank" rel="noopener">Ver demo ↗</a></div><?php endif; ?></td>
          <td><?= e($r['apellidos'] . ', ' . $r['nombres']) ?><div class="mono small muted"><?= e($r['cedula']) ?></div></td>
          <td><span class="badge badge-<?= e(['ok' => 'ok', 'warn' => 'warn', 'danger' => 'danger', 'neutral' => 'accent'][estado_tono($r['estado'])]) ?>"><?= e(estado_label($r['estado'])) ?></span></td>
          <td class="num"><?= (int)$r['avances'] ?></td>
          <td class="nowrap small muted"><?= e(fecha_hora($r['updated_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
