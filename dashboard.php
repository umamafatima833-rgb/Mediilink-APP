<?php
require_once __DIR__ . '/includes/layout.php';
require_module('dashboard');
$pdo = db();

$count = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();

$stats = [
    ['Patients',            $count('SELECT COUNT(*) FROM Patient'),                                'patients.php',  'patients'],
    ['Visits',              $count('SELECT COUNT(*) FROM Visit'),                                  'visits.php',    'visits'],
    ['Hospitals',           $count('SELECT COUNT(*) FROM Hospital'),                               'hospitals.php', 'hospitals'],
    ['Doctors',             $count('SELECT COUNT(*) FROM Doctor'),                                 'doctors.php',   'doctors'],
    ['Prescriptions',       $count('SELECT COUNT(*) FROM Prescription'),                           'prescriptions.php','prescriptions'],
];

$byHospital = $pdo->query('SELECT h.HName AS label, COUNT(v.VID) AS value
                           FROM Hospital h LEFT JOIN Visit v ON v.HID = h.HID
                           GROUP BY h.HID, h.HName ORDER BY value DESC, h.HName LIMIT 8')->fetchAll();
$byDiagnosis = $pdo->query("SELECT Diagnosis AS label, COUNT(*) AS value FROM Visit
                            WHERE Diagnosis IS NOT NULL AND Diagnosis <> ''
                            GROUP BY Diagnosis ORDER BY value DESC, Diagnosis LIMIT 8")->fetchAll();
$byCity = $pdo->query("SELECT City AS label, COUNT(*) AS value FROM Patient
                       WHERE City IS NOT NULL AND City <> '' GROUP BY City ORDER BY value DESC LIMIT 8")->fetchAll();
$recent = $pdo->query('SELECT v.VID, v.Visitdate, p.PName, h.HName, d.DName, v.Diagnosis
                       FROM Visit v JOIN Patient p ON p.PID = v.PID
                       JOIN Hospital h ON h.HID = v.HID JOIN Doctor d ON d.DID = v.DID
                       ORDER BY v.Visitdate DESC, v.VID DESC LIMIT 6')->fetchAll();

page_header('Dashboard', 'dashboard');
?>
<div class="cards">
  <?php foreach ($stats as [$label, $value, $href, $mod]): if (!can($mod)) continue; ?>
    <a class="stat" href="<?= e($href) ?>"><strong><?= $value ?></strong><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
</div>

<div class="quick">
  <?php if (can('patients')): ?><a class="btn primary" href="patients.php?action=add">Register patient</a><?php endif; ?>
  <a class="btn" href="patient_history.php">Find patient history</a>
  <?php if (can('visits')): ?><a class="btn" href="visits.php?action=add">Record visit</a><?php endif; ?>
</div>

<div class="grid-3">
  <section class="panel"><h2>Visits by hospital</h2><?= bar_chart($byHospital) ?></section>
  <section class="panel"><h2>Common diagnoses</h2><?= bar_chart($byDiagnosis) ?></section>
  <section class="panel"><h2>Patients by city</h2><?= bar_chart($byCity) ?></section>
</div>

<section class="panel table-wrap">
  <h2 class="panel-title">Recent visits</h2>
  <?php if (!$recent): ?><div class="empty"><p>No visits recorded yet.</p></div><?php else: ?>
  <table>
    <thead><tr><th>Date</th><th>Patient</th><th>Hospital</th><th>Doctor</th><th>Diagnosis</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $r): ?>
      <tr>
        <td data-label="Date"><?= e($r['Visitdate']) ?></td>
        <td data-label="Patient"><?= e($r['PName']) ?></td>
        <td data-label="Hospital"><?= e($r['HName']) ?></td>
        <td data-label="Doctor"><?= e($r['DName']) ?></td>
        <td data-label="Diagnosis"><?= e($r['Diagnosis']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php page_footer();
