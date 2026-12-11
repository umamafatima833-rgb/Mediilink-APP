<?php
/**
 * Patient lookup and complete history across all hospitals
 * (the "Patient complete history" query from the SQL file, grouped per visit).
 */
require_once __DIR__ . '/includes/layout.php';
require_module('history');
$pdo = db();

$pid = (int)($_GET['pid'] ?? 0);
$q   = trim($_GET['q'] ?? '');
$showRx = can('prescriptions');

$patient = null;
$visits  = [];
$rx      = [];
$matches = [];

if ($pid) {
    $st = $pdo->prepare('SELECT * FROM Patient WHERE PID = ?');
    $st->execute([$pid]);
    $patient = $st->fetch();

    if ($patient) {
        $st = $pdo->prepare('SELECT v.VID, v.Visitdate, v.Complaint, v.Complaint_Duration,
                                    v.Diagnosis, v.Treatment, d.DName, d.Speciality, h.HName, h.City AS HCity, h.Address AS HAddress
                             FROM Visit v
                             JOIN Doctor d   ON d.DID = v.DID
                             JOIN Hospital h ON h.HID = v.HID
                             WHERE v.PID = ?
                             ORDER BY v.Visitdate DESC, v.VID DESC');
        $st->execute([$pid]);
        $visits = $st->fetchAll();

        if ($showRx && $visits) {
            $st = $pdo->prepare('SELECT pr.VID, pr.PersID, m.MName, m.Generic_Name, m.Manufacturer, pr.Dose, pr.Duration, pr.Instruction
                                 FROM Prescription pr
                                 JOIN Visit v    ON v.VID = pr.VID
                                 JOIN Medicine m ON m.MID = pr.MID
                                 WHERE v.PID = ? ORDER BY pr.PersID');
            $st->execute([$pid]);
            foreach ($st->fetchAll() as $r) {
                $rx[$r['VID']][] = $r;
            }
        }
    }
} elseif ($q !== '') {
    $st = $pdo->prepare('SELECT PID, PName, CNIC, Contact, City, Age, Gender FROM Patient
                         WHERE PName LIKE ? OR CNIC LIKE ? OR Contact LIKE ? OR PID = ? ORDER BY PName LIMIT 25');
    $st->execute(["%$q%", "%$q%", "%$q%", ctype_digit($q) ? (int)$q : 0]);
    $matches = $st->fetchAll();
}

page_header('Patient history', 'history');
?>
<div class="toolbar no-print">
  <form method="get" class="search">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name, CNIC, contact or patient ID…" autofocus>
    <button class="btn primary">Find patient</button>
  </form>
  <?php if ($patient): ?><button class="btn" onclick="window.print()">Print history</button><?php endif; ?>
</div>

<?php if ($pid && !$patient): ?>
  <div class="panel empty"><h2>Patient not found</h2><p>Check the patient ID and try again.</p></div>

<?php elseif ($patient):
    $hospitals = count(array_unique(array_column($visits, 'HName'))); ?>
  <section class="panel profile">
    <div class="profile-head">
      <div>
        <h2><?= e($patient['PName']) ?></h2>
        <p class="muted">Patient ID <?= (int)$patient['PID'] ?> · CNIC <?= e($patient['CNIC']) ?></p>
      </div>
      <div class="profile-actions no-print">
        <a class="btn small" href="patients.php?action=edit&id=<?= (int)$patient['PID'] ?>">Edit patient</a>
        <a class="btn small primary" href="visits.php?action=add&PID=<?= (int)$patient['PID'] ?>">New visit</a>
      </div>
    </div>
    <dl class="facts">
      <div><dt>Age</dt><dd><?= (int)$patient['Age'] ?></dd></div>
      <div><dt>Gender</dt><dd><?= e($patient['Gender']) ?></dd></div>
      <div><dt>Contact</dt><dd><?= e($patient['Contact']) ?></dd></div>
      <div><dt>City</dt><dd><?= e($patient['City']) ?></dd></div>
      <div><dt>Father's name</dt><dd><?= e($patient['FName']) ?: '—' ?></dd></div>
      <div><dt>Address</dt><dd><?= e($patient['Address']) ?: '—' ?></dd></div>
      <div><dt>Total visits</dt><dd><?= count($visits) ?></dd></div>
      <div><dt>Hospitals visited</dt><dd><?= $hospitals ?></dd></div>
    </dl>
  </section>

  <?php if (!$visits): ?>
    <div class="panel empty"><h2>No visits yet</h2><p>This patient has no recorded visits.</p></div>
  <?php else: ?>
  <ol class="timeline">
    <?php foreach ($visits as $v): ?>
    <li>
      <article class="panel visit">
        <header>
          <div>
            <h3><?= e($v['HName']) ?> <small><?= e($v['HCity']) ?></small></h3>
            <p class="muted"><?= e($v['Visitdate']) ?> · Dr. <?= e($v['DName']) ?> (<?= e($v['Speciality']) ?>)</p>
          </div>
        </header>
        <dl class="facts compact">
          <div><dt>Complaint</dt><dd><?= e($v['Complaint']) ?><?= $v['Complaint_Duration'] ? ' (' . e($v['Complaint_Duration']) . ')' : '' ?></dd></div>
          <div><dt>Diagnosis</dt><dd><?= e($v['Diagnosis']) ?: '—' ?></dd></div>
          <div><dt>Treatment</dt><dd><?= e($v['Treatment']) ?: '—' ?></dd></div>
        </dl>
        <?php if ($showRx): ?>
          <?php if (!empty($rx[$v['VID']])): ?>
          <table class="mini">
            <thead><tr><th>Medicine</th><th>Generic</th><th>Dose</th><th>Duration</th><th>Instruction</th></tr></thead>
            <tbody>
            <?php foreach ($rx[$v['VID']] as $r): ?>
              <tr><td><?= e($r['MName']) ?></td><td><?= e($r['Generic_Name']) ?></td><td><?= e($r['Dose']) ?></td>
                  <td><?= e($r['Duration']) ?></td><td><?= e($r['Instruction']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?><p class="muted">No medicines prescribed.</p><?php endif; ?>
          <p class="no-print"><a class="btn small" href="prescriptions.php?action=add&VID=<?= (int)$v['VID'] ?>">Add prescription</a></p>
        <?php endif; ?>
        <p class="no-print visit-actions">
          <a class="btn small" href="visits.php?action=edit&id=<?= (int)$v['VID'] ?>">Edit visit</a>
        </p>
      </article>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>

<?php elseif ($q !== ''): ?>
  <div class="panel table-wrap">
    <?php if (!$matches): ?>
      <div class="empty"><h2>No matching patients</h2><p>Try a different name, CNIC or contact number, or <a href="patients.php?action=add">register a new patient</a>.</p></div>
    <?php else: ?>
    <table>
      <thead><tr><th>ID</th><th>Name</th><th>CNIC</th><th>Contact</th><th>City</th><th>Age</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($matches as $m): ?>
        <tr>
          <td data-label="ID"><?= (int)$m['PID'] ?></td><td data-label="Name"><?= e($m['PName']) ?></td>
          <td data-label="CNIC"><?= e($m['CNIC']) ?></td><td data-label="Contact"><?= e($m['Contact']) ?></td>
          <td data-label="City"><?= e($m['City']) ?></td><td data-label="Age"><?= (int)$m['Age'] ?></td>
          <td class="actions"><a class="btn small primary" href="patient_history.php?pid=<?= (int)$m['PID'] ?>">View history</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="panel empty"><h2>Find a patient</h2><p>Search by name, CNIC, contact number or patient ID to see their complete history from every hospital.</p></div>
<?php endif;
page_footer();
