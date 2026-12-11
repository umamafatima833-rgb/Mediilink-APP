<?php
require_once __DIR__ . '/includes/crud.php';

crud_run([
    'module' => 'users', 'title' => 'Users', 'singular' => 'user',
    'table' => 'Users', 'pk' => 'UID', 'id_start' => 701,
    'list_sql' => 'SELECT UID, UName, UserRole FROM Users',   // password is never listed
    'order'  => 'UID DESC',
    'search' => ['UID', 'UName', 'UserRole'],
    'columns' => ['UID' => 'ID', 'UName' => 'Username', 'UserRole' => 'Role'],
    'fields' => [
        'UName' => ['label' => 'Username', 'required' => true, 'maxlength' => 20, 'pattern' => '[A-Za-z0-9_.]{3,20}', 'hint' => 'letters, numbers, _ or .'],
        'UserPassword' => ['label' => 'Password', 'type' => 'password', 'required' => 'add', 'maxlength' => 60,
                           'help' => 'When editing, leave empty to keep the current password.'],
        'UserRole' => ['label' => 'Role', 'type' => 'select', 'required' => true,
                       'options' => ['Admin' => 'Admin', 'Doctor' => 'Doctor', 'Receptionist' => 'Receptionist']],
    ],
    'validate' => function (array $d, int $id): array {
        $st = db()->prepare('SELECT COUNT(*) FROM Users WHERE UName = ? AND UID <> ?');
        $st->execute([$d['UName'], $id]);
        $errs = $st->fetchColumn() ? ['That username is already taken.'] : [];
        if (!empty($d['UserPassword']) && strlen($d['UserPassword']) < 6) {
            $errs[] = 'Password must be at least 6 characters.';
        }
        if ($id === (int)current_user()['id'] && $d['UserRole'] !== 'Admin') {
            $errs[] = 'You cannot remove your own Admin role.';
        }
        return $errs;
    },
    'before_save' => function (array $d, bool $isEdit, ?array $old): array {
        if (empty($d['UserPassword'])) {
            unset($d['UserPassword']);                       // keep the existing password
        } else {
            $d['UserPassword'] = password_hash($d['UserPassword'], PASSWORD_DEFAULT);
        }
        return $d;
    },
    'can_delete' => fn(int $id) => $id === (int)current_user()['id'] ? 'You cannot delete your own account.' : null,
]);
