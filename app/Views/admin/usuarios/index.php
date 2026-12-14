<?= $this->extend('layouts/admin') ?>
<?= $this->section('titulo') ?>Equipo de trabajo<?= $this->endSection() ?>
<?= $this->section('contenido') ?>
<?php
$renderCargoSelect = static function (string $name, string $id, string $seleccionado, array $cargos): string {
    $html = '<select name="' . esc($name, 'attr') . '" id="' . esc($id, 'attr') . '" required>';
    $html .= '<option value="">Selecciona un cargo</option>';
    foreach ($cargos as $cargo) {
        $html .= '<option value="' . esc($cargo, 'attr') . '"' . ($seleccionado === $cargo ? ' selected' : '') . '>' . esc($cargo) . '</option>';
    }
    $html .= '</select>';

    return $html;
};
$renderPermisos = static function (array $permissionGroups, array $seleccionados): string {
    $html = '<div class="permission-groups">';
    foreach ($permissionGroups as $key => $group) {
        $permisos = $group['permissions'];
        if ($key === 'cotizaciones') {
            $abierto = array_intersect(array_keys($permisos), $seleccionados) !== [];
            $html .= '<details class="permission-group" ' . ($abierto ? 'open' : '') . '>';
            $html .= '<summary>' . esc($group['label']) . '<span class="permission-group-hint">Elige una o varias vistas</span></summary>';
            $html .= '<div class="permission-list permission-list--nested">';
            foreach ($permisos as $permission => $label) {
                $html .= '<label><input type="checkbox" name="permisos[]" value="' . esc($permission, 'attr') . '"'
                    . (in_array($permission, $seleccionados, true) ? ' checked' : '') . '>' . esc($label) . '</label>';
            }
            $html .= '</div></details>';
            continue;
        }

        foreach ($permisos as $permission => $label) {
            $html .= '<label class="permission-group-item"><input type="checkbox" name="permisos[]" value="' . esc($permission, 'attr') . '"'
                . (in_array($permission, $seleccionados, true) ? ' checked' : '') . '>' . esc($label) . '</label>';
        }
    }
    $html .= '</div>';

    return $html;
};

$error = session()->getFlashdata('error');
$mensaje = session()->getFlashdata('mensaje');
$claveTemporal = session()->getFlashdata('clave_temporal');

$permisosAnteriores = old('permisos');
if (! is_array($permisosAnteriores)) {
    $permisosAnteriores = [];
}
$permisosAnteriores = \App\Libraries\AdminAccess::normalizePermissions($permisosAnteriores);
$cargoAnterior = (string) old('cargo');
$cargoOtroAnterior = (string) old('cargo_otro');
if ($cargoAnterior === '' && $cargoOtroAnterior !== '') {
    $cargoAnterior = 'Otro';
}
$abrirModal = $error !== null || old('nombre') !== null || old('usuario') !== null;
?>
<div class="page-heading users-heading">
    <div>
        <h1>Equipo de trabajo</h1>
        <p>Administra las cuentas internas y las secciones que puede ver cada persona.</p>
    </div>
    <?php if (! empty($esAdmin)): ?>
        <button class="button primary" type="button" data-open-user-modal>Crear usuario</button>
    <?php endif; ?>
</div>

<?php if ($mensaje): ?><div class="alert success"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error && ! $abrirModal): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>
<?php if (is_array($claveTemporal)): ?>
    <div class="alert success">
        Clave temporal para <strong><?= esc($claveTemporal['usuario']) ?></strong>:
        <code><?= esc($claveTemporal['clave']) ?></code>. Cópiala ahora; no se volverá a mostrar.
    </div>
<?php endif; ?>

<section class="panel">
    <h2>Cuentas existentes</h2>
    <?php if ($usuarios === []): ?>
        <p>No hay cuentas registradas.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Nombre</th><th>Usuario</th><th>Cargo</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?= esc($usuario['nombre'] ?: $usuario['usuario']) ?></td>
                            <td><?= esc($usuario['usuario']) ?></td>
                            <td><?= esc($usuario['cargo'] ?: 'Sin cargo') ?></td>
                            <td>
                                <?= (int) $usuario['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                                <?php if ((int) ($usuario['debe_cambiar_password'] ?? 0) === 1): ?>
                                    <br><small>Clave temporal pendiente</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $protegida = (int) $usuario['id'] === 1
                                    || (int) $usuario['id'] === (int) session()->get('id_usuario')
                                    || $usuario['rol'] === 'Dueno'; ?>

                                <?php if (! empty($esAdmin) && $usuario['rol'] !== 'Dueno'): ?>
                                <?php
                                $permisosUsuario = json_decode($usuario['permisos_json'] ?? '[]', true);
                                if (! is_array($permisosUsuario)) {
                                    $permisosUsuario = [];
                                }
                                $permisosUsuario = \App\Libraries\AdminAccess::normalizePermissions($permisosUsuario);
                                $cargoUsuario = (string) ($usuario['cargo'] ?? '');
                                $cargoEnLista = in_array($cargoUsuario, $cargos, true) && $cargoUsuario !== 'Otro';
                                $cargoSeleccionado = $cargoEnLista ? $cargoUsuario : 'Otro';
                                $uniqueId = 'cargo-edit-' . (int) $usuario['id'];
                                ?>
                                <details>
                                    <summary>Editar</summary>
                                    <form class="quote-form" action="<?= base_url('admin/usuarios/' . $usuario['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <label class="form-field">Nombre
                                            <input name="nombre" maxlength="100" value="<?= esc($usuario['nombre']) ?>" required>
                                        </label>
                                        <label class="form-field">Cargo
                                            <?= $renderCargoSelect('cargo', $uniqueId, $cargoSeleccionado, $cargos) ?>
                                        </label>
                                        <label class="form-field cargo-otro" data-cargo-otro-for="<?= esc($uniqueId, 'attr') ?>" <?= $cargoSeleccionado === 'Otro' ? '' : 'hidden' ?>>Cargo personalizado
                                            <input name="cargo_otro" maxlength="80" value="<?= esc($cargoEnLista ? '' : $cargoUsuario) ?>" placeholder="Escribe el cargo" <?= $cargoSeleccionado === 'Otro' ? 'required' : '' ?>>
                                        </label>
                                        <fieldset class="form-field permissions-fieldset">
                                            <legend>Secciones y permisos</legend>
                                            <p class="form-hint">El Dashboard empieza desmarcado. Marca solo las secciones que esta cuenta puede ver.</p>
                                            <?= $renderPermisos($permissionGroups, $permisosUsuario) ?>
                                        </fieldset>
                                        <button class="button primary" type="submit">Guardar cambios</button>
                                    </form>
                                </details>
                                <?php endif; ?>

                                <?php if (! empty($esAdmin) && ! $protegida): ?>
                                    <form class="inline-form" action="<?= base_url('admin/usuarios/' . $usuario['id'] . '/estado') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <button class="button secondary compact" type="submit">
                                            <?= (int) $usuario['activo'] === 1 ? 'Desactivar' : 'Reactivar' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if (! empty($esAdmin) && ! $protegida): ?>
                                    <form class="inline-form" action="<?= base_url('admin/usuarios/' . $usuario['id'] . '/reset-password') ?>" method="post" onsubmit="return confirm('¿Generar una clave temporal para esta cuenta?')">
                                        <?= csrf_field() ?>
                                        <button class="button secondary compact" type="submit">Clave temporal</button>
                                    </form>
                                <?php endif; ?>

                                <?php if (! empty($esAdmin) && ! $protegida): ?>
                                    <button class="icon-button danger" type="button"
                                        data-delete-url="<?= base_url('admin/usuarios/' . $usuario['id'] . '/eliminar') ?>"
                                        data-delete-label="<?= esc($usuario['usuario'], 'attr') ?>"
                                        title="Eliminar"
                                        aria-label="Eliminar la cuenta <?= esc($usuario['usuario'], 'attr') ?>">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if (! empty($esAdmin)): ?>
<dialog id="create-user-dialog" class="user-modal" aria-labelledby="create-user-title">
    <form class="user-modal-form" action="<?= base_url('admin/usuarios') ?>" method="post">
        <?= csrf_field() ?>
        <header class="user-modal-head">
            <div>
                <h2 id="create-user-title">Crear usuario</h2>
                <p>Registra una cuenta y define las secciones que podrá ver.</p>
            </div>
            <button class="user-modal-close" type="button" data-close-user-modal aria-label="Cerrar">&times;</button>
        </header>
        <div class="user-modal-body">
            <?php if ($error && $abrirModal): ?><div class="alert error"><?= esc($error) ?></div><?php endif; ?>
            <div class="form-grid">
                <label class="form-field">Nombre
                    <input name="nombre" maxlength="100" value="<?= esc(old('nombre')) ?>" required>
                </label>
                <label class="form-field">Usuario
                    <input name="usuario" maxlength="50" value="<?= esc(old('usuario')) ?>" autocomplete="off" required>
                </label>
                <label class="form-field">Contraseña
                    <input name="password" type="password" minlength="10" maxlength="255" autocomplete="new-password" required>
                </label>
                <label class="form-field">Cargo
                    <?= $renderCargoSelect('cargo', 'cargo-create', $cargoAnterior, $cargos) ?>
                </label>
                <label class="form-field full cargo-otro" data-cargo-otro-for="cargo-create" <?= $cargoAnterior === 'Otro' ? '' : 'hidden' ?>>Cargo personalizado
                    <input name="cargo_otro" maxlength="80" value="<?= esc($cargoOtroAnterior) ?>" placeholder="Escribe el cargo" <?= $cargoAnterior === 'Otro' ? 'required' : '' ?>>
                </label>
                <fieldset class="form-field full permissions-fieldset">
                    <legend>Secciones y permisos</legend>
                    <p class="form-hint">El Dashboard empieza desmarcado. Marca solo las secciones que esta cuenta puede ver.</p>
                    <?= $renderPermisos($permissionGroups, $permisosAnteriores) ?>
                </fieldset>
            </div>
        </div>
        <footer class="user-modal-foot">
            <button class="button secondary" type="button" data-close-user-modal>Cancelar</button>
            <button class="button primary" type="submit" data-submit-user>Crear usuario</button>
        </footer>
    </form>
</dialog>
<?php endif; ?>

<dialog id="delete-dialog" aria-labelledby="delete-title">
    <form id="delete-form" method="post">
        <?= csrf_field() ?>
        <h2 id="delete-title">Confirmar eliminación</h2>
        <p id="delete-message"></p>
        <div class="dialog-actions">
            <button class="button secondary" type="button" data-close-dialog>Cancelar</button>
            <button class="button danger" type="submit">Confirmar</button>
        </div>
    </form>
</dialog>
<script>
    const deleteDialog = document.getElementById('delete-dialog');
    const deleteForm = document.getElementById('delete-form');
    document.querySelectorAll('[data-delete-url]').forEach((button) => {
        button.addEventListener('click', () => {
            deleteForm.action = button.dataset.deleteUrl;
            document.getElementById('delete-message').textContent = `¿Eliminar la cuenta ${button.dataset.deleteLabel}? Esta acción no se puede deshacer.`;
            deleteDialog.showModal();
        });
    });
    document.querySelector('[data-close-dialog]')?.addEventListener('click', () => deleteDialog.close());

    const createDialog = document.getElementById('create-user-dialog');
    if (createDialog) {
        const openCreateDialog = () => {
            createDialog.showModal();
            createDialog.querySelector('input[name="nombre"]')?.focus();
        };
        document.querySelector('[data-open-user-modal]')?.addEventListener('click', openCreateDialog);
        createDialog.querySelectorAll('[data-close-user-modal]').forEach((button) => {
            button.addEventListener('click', () => createDialog.close());
        });
        createDialog.addEventListener('click', (event) => {
            if (event.target === createDialog) {
                createDialog.close();
            }
        });
        createDialog.querySelector('form')?.addEventListener('submit', (event) => {
            const form = event.currentTarget;
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';
            form.querySelector('[data-submit-user]')?.setAttribute('disabled', 'disabled');
        });
        <?php if ($abrirModal): ?>
        openCreateDialog();
        <?php endif; ?>
    }

    document.querySelectorAll('[data-cargo-otro-for]').forEach((wrapper) => {
        const select = document.getElementById(wrapper.dataset.cargoOtroFor);
        const input = wrapper.querySelector('input[name="cargo_otro"]');
        if (!select || !input) return;

        const sync = () => {
            const esOtro = select.value === 'Otro';
            wrapper.hidden = !esOtro;
            input.required = esOtro;
            if (!esOtro) input.value = '';
        };

        select.addEventListener('change', sync);
        sync();
    });
</script>
<?= $this->endSection() ?>
