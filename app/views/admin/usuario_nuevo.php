<?php $val = fn($k) => old($k, ''); ?>
<div class="page-head">
  <div>
    <p class="eyebrow"><a href="<?= e(url('admin/usuarios')) ?>">Usuarios</a><span aria-hidden="true">/</span><span>Agregar docente</span></p>
    <h1>Agregar docente</h1>
    <p class="lead">La cuenta tendrá el mismo acceso que la tuya: convocatorias, proyectos, comentarios y usuarios. Al guardar se genera una contraseña temporal que verás una sola vez.</p>
  </div>
</div>

<form class="form" method="post" action="<?= e(url('admin/usuarios/nuevo')) ?>" novalidate style="max-width:760px">
  <?= csrf_field() ?>
  <fieldset class="fieldset">
    <div class="legend-row"><legend>Datos del docente</legend><p>Con el correo y la contraseña temporal ingresa en la misma página de inicio de sesión.</p></div>
    <div class="row">
      <div class="field"><label for="nombres">Nombres</label><input class="input" id="nombres" name="nombres" autocomplete="off" value="<?= e($val('nombres')) ?>"<?= invalid('nombres') ?> required><?= field_error('nombres') ?></div>
      <div class="field"><label for="apellidos">Apellidos</label><input class="input" id="apellidos" name="apellidos" autocomplete="off" value="<?= e($val('apellidos')) ?>"<?= invalid('apellidos') ?> required><?= field_error('apellidos') ?></div>
    </div>
    <div class="row-3">
      <div class="field"><label for="cedula">Cédula</label><input class="input mono" id="cedula" name="cedula" inputmode="numeric" value="<?= e($val('cedula')) ?>"<?= invalid('cedula') ?> required><?= field_error('cedula') ?></div>
      <div class="field"><label for="email">Correo institucional</label><input class="input" id="email" name="email" type="email" autocomplete="off" value="<?= e($val('email')) ?>"<?= invalid('email') ?> required><?= field_error('email') ?></div>
      <div class="field"><label for="telefono">Teléfono <span class="muted">(opcional)</span></label><input class="input" id="telefono" name="telefono" type="tel" value="<?= e($val('telefono')) ?>"<?= invalid('telefono') ?>><?= field_error('telefono') ?></div>
    </div>
  </fieldset>
  <div class="form-actions">
    <a class="btn" href="<?= e(url('admin/usuarios')) ?>">Cancelar</a>
    <button class="btn btn-primary" type="submit">Crear cuenta</button>
  </div>
</form>
