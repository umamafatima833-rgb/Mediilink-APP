<?php
/**
 * Shared page layout: sidebar, top bar, flash messages, small UI helpers.
 */
require_once __DIR__ . '/auth.php';

function nav_items(): array
{
    return [
        'dashboard'     => ['Dashboard',     'dashboard.php',       '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>'],
        'patients'      => ['Patients',      'patients.php',        '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>'],
        'history'       => ['Patient history','patient_history.php','<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>'],
        'visits'        => ['Visits',        'visits.php',          '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>'],
        'prescriptions' => ['Prescriptions', 'prescriptions.php',   '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>'],
        'hospitals'     => ['Hospitals',     'hospitals.php',       '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M12 8v4M10 10h4"/>'],
        'doctors'       => ['Doctors',       'doctors.php',         '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'],
        'medicines'     => ['Medicines',     'medicines.php',       '<path d="M10.5 20.5 3.5 13.5a5 5 0 0 1 7-7l7 7a5 5 0 0 1-7 7z"/><path d="M8.5 8.5l7 7"/>'],
        'reports'       => ['Reports',       'reports.php',         '<path d="M18 20V10M12 20V4M6 20v-6"/>'],
        'users'         => ['Users',         'users.php',           '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'],
    ];
}

function page_header(string $title, string $module = ''): void
{
    $user = current_user();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · MediiLink</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/><circle cx="12" cy="12" r="10"/></svg>
      <span>MediiLink</span>
    </div>
    <nav>
      <?php foreach (nav_items() as $key => [$label, $href, $icon]):
          if (!can($key)) continue; ?>
        <a href="<?= e($href) ?>" class="<?= $key === $module ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg>
          <?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" aria-label="Toggle menu">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
      <h1><?= e($title) ?></h1>
      <?php if ($user): ?>
      <div class="user">
        <div><strong><?= e($user['name']) ?></strong><small><?= e($user['role']) ?></small></div>
        <a class="btn ghost" href="logout.php">Log out</a>
      </div>
      <?php endif; ?>
    </header>
    <main class="content">
      <?php foreach (take_flashes() as $f): ?>
        <div class="flash <?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
<?php
}

function page_footer(): void
{
    ?>
    </main>
  </div>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
<?php
}

/** A POST button with CSRF token (used for actions such as "Mark exit"). */
function post_button(string $url, string $label, string $class = 'btn small', string $confirm = ''): string
{
    return '<form method="post" action="' . e($url) . '" class="inline"'
         . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
         . csrf_field() . '<button class="' . e($class) . '">' . e($label) . '</button></form>';
}

/** Simple horizontal bar chart in pure HTML/CSS. $rows: [['label'=>..,'value'=>..], ...] */
function bar_chart(array $rows): string
{
    if (!$rows) {
        return '<p class="muted">No data yet.</p>';
    }
    $max = max(array_map(fn($r) => (int)$r['value'], $rows)) ?: 1;
    $html = '<div class="bars">';
    foreach ($rows as $r) {
        $w = max(3, round(((int)$r['value'] / $max) * 100));
        $html .= '<div class="bar-row"><span class="bar-label">' . e($r['label']) . '</span>'
               . '<span class="bar-track"><span class="bar-fill" style="width:' . $w . '%"></span></span>'
               . '<span class="bar-value">' . (int)$r['value'] . '</span></div>';
    }
    return $html . '</div>';
}
