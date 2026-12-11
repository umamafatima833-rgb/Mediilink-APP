<?php
/**
 * Reports built from the queries in your SQL file.
 */
require_once __DIR__ . '/includes/layout.php';
require_module('reports');
$pdo = db();

$reports = [
    'all_visits' => ['All visits (patient, doctor, hospital)',
        'SELECT p.PName AS Patient, d.DName AS Doctor, h.HName AS Hospital, v.Diagnosis, v.Visitdate
         FROM Patient p JOIN Visit v ON p.PID = v.PID JOIN Doctor d ON d.DID = v.DID JOIN Hospital h ON h.HID = v.HID
         ORDER BY v.Visitdate DESC, v.VID DESC'],
    'prescribed' => ['Medicines prescribed per patient',
        'SELECT p.PName AS Patient, v.Diagnosis, m.MName AS Medicine, pr.Dose, pr.Duration
         FROM Patient p JOIN Visit v ON p.PID = v.PID JOIN Prescription pr ON v.VID = pr.VID JOIN Medicine m ON pr.MID = m.MID
         ORDER BY p.PName'],
    'total_patients' => ['Total number of patients',
        'SELECT COUNT(*) AS TotalPatients FROM Patient'],
    'visits_per_patient' => ['Visits per patient',
        'SELECT p.PID, p.PName AS Patient, COUNT(*) AS Visits FROM Visit v JOIN Patient p ON p.PID = v.PID
         GROUP BY p.PID, p.PName ORDER BY Visits DESC, p.PName'],
    'repeat_patients' => ['Patients with more than one visit',
        'SELECT p.PID, p.PName AS Patient, COUNT(*) AS Visits FROM Visit v JOIN Patient p ON p.PID = v.PID
         GROUP BY p.PID, p.PName HAVING COUNT(*) > 1 ORDER BY Visits DESC'],
    'patients_all' => ['All patients with their visit count (including no visits)',
        'SELECT p.PID, p.PName AS Patient, COUNT(v.VID) AS Visits FROM Patient p LEFT JOIN Visit v ON p.PID = v.PID
         GROUP BY p.PID, p.PName ORDER BY p.PName'],
    'doctors_per_hospital' => ['Number of doctors per hospital',
        'SELECT h.HID, h.HName AS Hospital, COUNT(d.DID) AS Doctors FROM Hospital h LEFT JOIN Doctor d ON d.HID = h.HID
         GROUP BY h.HID, h.HName ORDER BY Doctors DESC, h.HName'],
    'hospitals_city' => ['Hospitals in a city',
        'SELECT HID, HName AS Hospital, City, Address, Contact FROM Hospital WHERE City = ? ORDER BY HName', 'city'],
    'doctors_hospital' => ['Doctors of a hospital',
        'SELECT DID, DName AS Doctor, Speciality FROM Doctor WHERE HID = ? ORDER BY DName', 'hospital'],
];

$key = $_GET['r'] ?? 'all_visits';
if (!isset($reports[$key])) $key = 'all_visits';
[$title, $sql] = $reports[$key];
$filter = $reports[$key][2] ?? null;

$cities    = $pdo->query('SELECT DISTINCT City FROM Hospital ORDER BY City')->fetchAll(PDO::FETCH_COLUMN);
$hospitals = $pdo->query('SELECT HID, HName FROM Hospital ORDER BY HName')->fetchAll();
$param     = trim($_GET['p'] ?? '');

$rows = null;
if (!$filter || $param !== '') {
    $st = $pdo->prepare($sql);
    $st->execute($filter ? [$param] : []);
    $rows = $st->fetchAll();
}

page_header('Reports', 'reports');
?>
<form method="get" class="toolbar no-print">
  <div class="search">
    <select name="r" onchange="this.form.p && (this.form.p.value=''); this.form.submit()">
      <?php foreach ($reports as $k => $r): ?>
        <option value="<?= e($k) ?>" <?= $k === $key ? 'selected' : '' ?>><?= e($r[0]) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if ($filter === 'city'): ?>
      <select name="p" required>
        <option value="">Choose city…</option>
        <?php foreach ($cities as $c): ?><option <?= $c === $param ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select>
      <button class="btn primary">Show</button>
    <?php elseif ($filter === 'hospital'): ?>
      <select name="p" required>
        <option value="">Choose hospital…</option>
        <?php foreach ($hospitals as $h): ?><option value="<?= (int)$h['HID'] ?>" <?= (string)$h['HID'] === $param ? 'selected' : '' ?>><?= e($h['HName']) ?></option><?php endforeach; ?>
      </select>
      <button class="btn primary">Show</button>
    <?php endif; ?>
  </div>
  <button type="button" class="btn" onclick="window.print()">Print report</button>
</form>

<section class="panel table-wrap">
  <h2 class="panel-title"><?= e($title) ?></h2>
  <?php if ($rows === null): ?>
    <div class="empty"><p>Choose a value above to run this report.</p></div>
  <?php elseif (!$rows): ?>
    <div class="empty"><p>No results.</p></div>
  <?php else: ?>
  <table>
    <thead><tr><?php foreach (array_keys($rows[0]) as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><?php foreach ($r as $h => $v): ?><td data-label="<?= e($h) ?>"><?= e($v) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="muted pad"><?= count($rows) ?> row(s)</p>
  <?php endif; ?>
</section>
<?php page_footer();
