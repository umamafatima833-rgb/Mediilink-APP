<?php
/**
 * Sessions, permissions, CSRF protection and small helpers.
 */
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* Which roles may open which module */
const PERMISSIONS = [
    'dashboard'     => ['Admin', 'Doctor', 'Receptionist'],
    'patients'      => ['Admin', 'Doctor', 'Receptionist'],
    'history'       => ['Admin', 'Doctor', 'Receptionist'],
    'visits'        => ['Admin', 'Doctor', 'Receptionist'],
    'prescriptions' => ['Admin', 'Doctor'],
    'reports'       => ['Admin', 'Doctor'],
    'hospitals'     => ['Admin'],
    'doctors'       => ['Admin'],
    'medicines'     => ['Admin'],
    'users'         => ['Admin'],
];

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- flash messages ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

/* ---------- login state and roles ---------- */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect('login.php');
    }
}

function can(string $module): bool
{
    $u = current_user();
    return $u && in_array($u['role'], PERMISSIONS[$module] ?? [], true);
}

function require_module(string $module): void
{
    require_login();
    if (!can($module)) {
        require_once __DIR__ . '/layout.php';
        http_response_code(403);
        page_header('Access denied', '');
        echo '<div class="panel empty"><h2>You do not have access to this page</h2>'
           . '<p>Your role (' . e(current_user()['role']) . ') cannot open this section. Ask an administrator if you need access.</p>'
           . '<a class="btn primary" href="dashboard.php">Back to dashboard</a></div>';
        page_footer();
        exit;
    }
}

/* ---------- friendly database errors ---------- */
function friendly_db_error(PDOException $e, string $context = 'save'): string
{
    $code = (int)($e->errorInfo[1] ?? 0);
    switch ($code) {
        case 1062: return 'A record with the same unique value already exists (for example, the same CNIC).';
        case 1451: return 'This record cannot be deleted because other records depend on it (for example visits or prescriptions). Remove or reassign those first.';
        case 1452: return 'One of the selected related records does not exist.';
        case 1406: return 'One of the values is too long for its field.';
        case 1048: return 'A required value is missing.';
        default:
            error_log('MediiLink DB error: ' . $e->getMessage());
            return 'The database could not ' . $context . ' this record. Please check the values and try again.';
    }
}
