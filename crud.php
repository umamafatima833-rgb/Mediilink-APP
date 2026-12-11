<?php
/**
 * Reusable CRUD engine. Each module page (patients.php, visits.php, ...) passes
 * a configuration array and this file renders the list, the add/edit form and
 * handles saving and deleting with validation and prepared statements.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';

function crud_run(array $cfg): void
{
    require_login();
    require_module($cfg['module']);

    $action = $_GET['action'] ?? 'list';
    if ($action === 'add' || $action === 'edit') {
        crud_form($cfg, $action);
    } elseif ($action === 'delete') {
        crud_delete($cfg);
    } elseif (isset($cfg['handlers'][$action])) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect($cfg['module'] . '.php');
        }
        csrf_verify();
        $cfg['handlers'][$action]((int)($_GET['id'] ?? 0));
        redirect($cfg['module'] . '.php');
    } else {
        crud_list($cfg);
    }
}

/* ---------------------------------------------------------------- LIST */
function crud_list(array $cfg): void
{
    $pdo    = db();
    $q      = trim($_GET['q'] ?? '');
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $per    = 12;
    $where  = '';
    $params = [];

    if ($q !== '' && !empty($cfg['search'])) {
        $parts = [];
        foreach ($cfg['search'] as $col) {
            $parts[]  = "`$col` LIKE ?";
            $params[] = "%$q%";
        }
        $where = ' WHERE ' . implode(' OR ', $parts);
    }
    $base = "SELECT * FROM ({$cfg['list_sql']}) t" . $where;

    $st = $pdo->prepare("SELECT COUNT(*) FROM ($base) c");
    $st->execute($params);
    $total = (int)$st->fetchColumn();
    $pages = max(1, (int)ceil($total / $per));
    $page  = min($page, $pages);
    $off   = ($page - 1) * $per;

    $st = $pdo->prepare($base . " ORDER BY {$cfg['order']} LIMIT $per OFFSET $off");
    $st->execute($params);
    $rows = $st->fetchAll();

    page_header($cfg['title'], $cfg['module']);
    ?>
    <div class="toolbar">
      <form method="get" class="search">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search <?= e(strtolower($cfg['title'])) ?>…">
        <button class="btn">Search</button>
        <?php if ($q !== ''): ?><a class="btn ghost" href="<?= e($cfg['module']) ?>.php">Clear</a><?php endif; ?>
      </form>
      <a class="btn primary" href="<?= e($cfg['module']) ?>.php?action=add">Add <?= e($cfg['singular']) ?></a>
    </div>

    <div class="panel table-wrap">
      <?php if (!$rows): ?>
        <div class="empty">
          <h2><?= $q !== '' ? 'No matches found' : 'No ' . e(strtolower($cfg['title'])) . ' yet' ?></h2>
          <p><?= $q !== '' ? 'Try a different search term.' : 'Add the first ' . e(strtolower($cfg['singular'])) . ' to get started.' ?></p>
        </div>
      <?php else: ?>
      <table>
        <thead><tr>
          <?php foreach ($cfg['columns'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?>
          <th class="actions-col">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $id = $r[$cfg['pk']]; ?>
          <tr>
            <?php foreach ($cfg['columns'] as $col => $label): ?>
              <td data-label="<?= e($label) ?>"><?php
                if (isset($cfg['format'][$col])) {
                    echo $cfg['format'][$col]($r[$col], $r);
                } else {
                    echo ($r[$col] === null || $r[$col] === '') ? '<span class="muted">—</span>' : e($r[$col]);
                }
              ?></td>
            <?php endforeach; ?>
            <td class="actions">
              <?php if (isset($cfg['row_extra'])) echo $cfg['row_extra']($r); ?>
              <a class="btn small" href="<?= e($cfg['module']) ?>.php?action=edit&id=<?= (int)$id ?>">Edit</a>
              <?= post_button($cfg['module'] . '.php?action=delete&id=' . (int)$id, 'Delete', 'btn small danger',
                    'Delete this ' . strtolower($cfg['singular']) . '? This cannot be undone.') ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <?php if ($pages > 1): ?>
    <div class="pager">
      <span><?= $total ?> records · page <?= $page ?> of <?= $pages ?></span>
      <span>
        <?php if ($page > 1): ?><a class="btn small" href="?q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>">Previous</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn small" href="?q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>">Next</a><?php endif; ?>
      </span>
    </div>
    <?php endif;
    page_footer();
}

/* ---------------------------------------------------------------- FORM */
function field_options(array $f): array
{
    if (isset($f['options'])) {
        $out = [];
        foreach ($f['options'] as $v => $l) {
            $out[] = ['v' => (string)$v, 'l' => $l, 'd' => null];
        }
        return $out;
    }
    $out = [];
    foreach (db()->query($f['options_sql'])->fetchAll() as $r) {
        $out[] = ['v' => (string)$r['v'], 'l' => $r['l'], 'd' => $r['d'] ?? null];
    }
    return $out;
}

function crud_form(array $cfg, string $mode): void
{
    $pdo    = db();
    $isEdit = $mode === 'edit';
    $id     = (int)($_GET['id'] ?? 0);
    $row    = null;

    if ($isEdit) {
        $st = $pdo->prepare("SELECT * FROM `{$cfg['table']}` WHERE `{$cfg['pk']}` = ?");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            flash('error', 'That record was not found.');
            redirect($cfg['module'] . '.php');
        }
    }

    $fields = array_filter($cfg['fields'], fn($f) => !(($f['only'] ?? '') === 'edit' && !$isEdit));
    $values = [];
    foreach ($fields as $name => $f) {
        if (($f['type'] ?? '') === 'password') {
            $values[$name] = '';
        } elseif ($isEdit) {
            $values[$name] = $row[$name] ?? '';
        } else {
            $values[$name] = $_GET[$name] ?? ($f['default'] ?? '');
        }
    }
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $data = [];
        foreach ($fields as $name => $f) {
            $type  = $f['type'] ?? 'text';
            $raw   = trim($_POST[$name] ?? '');
            $label = $f['label'];
            $req   = $f['required'] ?? false;
            if ($req === 'add') $req = !$isEdit;
            $values[$name] = $type === 'password' ? '' : $raw;

            if ($raw === '') {
                if ($req) $errors[] = "$label is required.";
                $data[$name] = null;
                continue;
            }
            if (isset($f['maxlength']) && mb_strlen($raw) > $f['maxlength']) {
                $errors[] = "$label must be at most {$f['maxlength']} characters.";
            }
            switch ($type) {
                case 'number':
                    $opt = ['options' => ['min_range' => $f['min'] ?? 0, 'max_range' => $f['max'] ?? 2147483647]];
                    if (filter_var($raw, FILTER_VALIDATE_INT, $opt) === false) {
                        $errors[] = "$label must be a whole number between " . ($f['min'] ?? 0) . ' and ' . ($f['max'] ?? 2147483647) . '.';
                    }
                    break;
                case 'date':
                    $d = DateTime::createFromFormat('Y-m-d', $raw);
                    if (!$d || $d->format('Y-m-d') !== $raw) $errors[] = "$label must be a valid date.";
                    break;
                case 'datetime':
                    $d = DateTime::createFromFormat('Y-m-d\TH:i', $raw);
                    if (!$d) { $errors[] = "$label must be a valid date and time."; }
                    else { $raw = $d->format('Y-m-d H:i:s'); }
                    break;
                case 'email':
                    if (!filter_var($raw, FILTER_VALIDATE_EMAIL)) $errors[] = "$label must be a valid email address.";
                    break;
                case 'select':
                    $valid = array_column(field_options($f), 'v');
                    if (!in_array($raw, $valid, true)) $errors[] = "Please choose a valid $label.";
                    break;
            }
            if (isset($f['pattern']) && !preg_match('~^(?:' . $f['pattern'] . ')$~', $raw)) {
                $errors[] = "$label format is invalid" . (isset($f['hint']) ? ' (' . $f['hint'] . ').' : '.');
            }
            $data[$name] = $raw;
        }

        if (!$errors && isset($cfg['validate'])) {
            $errors = array_merge($errors, $cfg['validate']($data, $id));
        }

        if (!$errors) {
            if (isset($cfg['before_save'])) {
                $data = $cfg['before_save']($data, $isEdit, $row);
            }
            try {
                if ($isEdit) {
                    $sets = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
                    $st = $pdo->prepare("UPDATE `{$cfg['table']}` SET $sets WHERE `{$cfg['pk']}` = ?");
                    $st->execute([...array_values($data), $id]);
                    flash('success', ucfirst($cfg['singular']) . ' updated.');
                } else {
                    $pdo->beginTransaction();
                    $start = $cfg['id_start'] ?? 1;
                    $next  = (int)$pdo->query("SELECT COALESCE(MAX(`{$cfg['pk']}`), " . ($start - 1) . ") FROM `{$cfg['table']}` FOR UPDATE")->fetchColumn() + 1;
                    $cols  = array_merge([$cfg['pk']], array_keys($data));
                    $marks = implode(', ', array_fill(0, count($cols), '?'));
                    $names = implode(', ', array_map(fn($c) => "`$c`", $cols));
                    $st = $pdo->prepare("INSERT INTO `{$cfg['table']}` ($names) VALUES ($marks)");
                    $st->execute([$next, ...array_values($data)]);
                    $pdo->commit();
                    flash('success', ucfirst($cfg['singular']) . " added (ID $next).");
                }
                redirect(($cfg['after_save'] ?? $cfg['module'] . '.php'));
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = friendly_db_error($e);
            }
        }
    }

    page_header(($isEdit ? 'Edit ' : 'Add ') . $cfg['singular'], $cfg['module']);
    ?>
    <div class="panel form-panel">
      <?php if ($errors): ?>
        <div class="flash error"><strong>Please fix the following:</strong>
          <ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
      <form method="post" novalidate class="form-grid">
        <?= csrf_field() ?>
        <?php foreach ($fields as $name => $f):
            $type = $f['type'] ?? 'text';
            $req  = $f['required'] ?? false;
            if ($req === 'add') $req = !$isEdit;
            $val  = $values[$name];
            $wide = in_array($type, ['textarea'], true) ? ' wide' : '';
        ?>
        <div class="field<?= $wide ?>">
          <label for="f_<?= e($name) ?>"><?= e($f['label']) ?><?= $req ? ' <span class="req">*</span>' : '' ?></label>
          <?php if ($type === 'textarea'): ?>
            <textarea id="f_<?= e($name) ?>" name="<?= e($name) ?>" rows="4"><?= e($val) ?></textarea>
          <?php elseif ($type === 'select'): ?>
            <select id="f_<?= e($name) ?>" name="<?= e($name) ?>" <?= $req ? 'required' : '' ?>
                    <?= isset($f['filter_by']) ? 'data-filter-by="' . e($f['filter_by']) . '"' : '' ?>>
              <option value="">Select…</option>
              <?php foreach (field_options($f) as $o): ?>
                <option value="<?= e($o['v']) ?>" <?= $o['d'] !== null ? 'data-group="' . e($o['d']) . '"' : '' ?>
                  <?= (string)$val === $o['v'] ? 'selected' : '' ?>><?= e($o['l']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else:
              $htmlType = ['number' => 'number', 'date' => 'date', 'email' => 'email', 'password' => 'password', 'datetime' => 'datetime-local'][$type] ?? 'text';
              if ($type === 'datetime' && $val) $val = str_replace(' ', 'T', substr($val, 0, 16));
          ?>
            <input id="f_<?= e($name) ?>" name="<?= e($name) ?>" type="<?= $htmlType ?>" value="<?= e($val) ?>"
              <?= isset($f['maxlength']) ? 'maxlength="' . (int)$f['maxlength'] . '"' : '' ?>
              <?= isset($f['min']) ? 'min="' . (int)$f['min'] . '"' : '' ?>
              <?= isset($f['max']) ? 'max="' . (int)$f['max'] . '"' : '' ?>
              <?= isset($f['pattern']) ? 'pattern="' . e($f['pattern']) . '"' : '' ?>
              <?= isset($f['hint']) ? 'placeholder="' . e($f['hint']) . '"' : '' ?>
              <?= $type === 'password' ? 'autocomplete="new-password"' : '' ?>
              <?= $req ? 'required' : '' ?>>
          <?php endif; ?>
          <?php if (!empty($f['help'])): ?><small class="help"><?= e($f['help']) ?></small><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <div class="form-actions wide">
          <button class="btn primary"><?= $isEdit ? 'Save changes' : 'Add ' . e($cfg['singular']) ?></button>
          <a class="btn ghost" href="<?= e($cfg['module']) ?>.php">Cancel</a>
        </div>
      </form>
    </div>
    <?php
    page_footer();
}

/* -------------------------------------------------------------- DELETE */
function crud_delete(array $cfg): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($cfg['module'] . '.php');
    }
    csrf_verify();
    $id = (int)($_GET['id'] ?? 0);

    if (isset($cfg['can_delete']) && ($msg = $cfg['can_delete']($id))) {
        flash('error', $msg);
        redirect($cfg['module'] . '.php');
    }
    try {
        $st = db()->prepare("DELETE FROM `{$cfg['table']}` WHERE `{$cfg['pk']}` = ?");
        $st->execute([$id]);
        $st->rowCount() ? flash('success', ucfirst($cfg['singular']) . ' deleted.') : flash('error', 'That record was not found.');
    } catch (PDOException $e) {
        flash('error', friendly_db_error($e, 'delete'));
    }
    redirect($cfg['module'] . '.php');
}
