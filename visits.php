<?php
require_once __DIR__ . '/includes/crud.php';

crud_run([
    'module' => 'visits', 'title' => 'Visits', 'singular' => 'visit',
    'table' => 'Visit', 'pk' => 'VID', 'id_start' => 401,
    'list_sql' => 'SELECT v.VID, v.Visitdate, v.PID, p.PName, h.HName, d.DName, v.Diagnosis, v.Treatment
                   FROM Visit v
                   JOIN Patient p  ON p.PID = v.PID
                   JOIN Hospital h ON h.HID = v.HID
                   JOIN Doctor d   ON d.DID = v.DID',
    'order'  => 'Visitdate DESC, VID DESC',
    'search' => ['VID', 'PName', 'HName', 'DName', 'Diagnosis', 'Treatment'],
    'columns' => ['VID' => 'ID', 'Visitdate' => 'Date', 'PName' => 'Patient', 'HName' => 'Hospital', 'DName' => 'Doctor',
                  'Diagnosis' => 'Diagnosis', 'Treatment' => 'Treatment'],
    'row_extra' => function ($r) {
        $out = '<a class="btn small primary" href="patient_history.php?pid=' . (int)$r['PID'] . '">History</a>';
        if (can('prescriptions')) {
            $out .= '<a class="btn small" href="prescriptions.php?action=add&VID=' . (int)$r['VID'] . '">Add Rx</a>';
        }
        return $out;
    },
    'validate' => function (array $d, int $id): array {
        $st = db()->prepare('SELECT HID FROM Doctor WHERE DID = ?');
        $st->execute([$d['DID']]);
        $docHospital = $st->fetchColumn();
        return ($docHospital !== false && (string)$docHospital !== (string)$d['HID'])
            ? ['The selected doctor does not work at the selected hospital.'] : [];
    },
    'fields' => [
        'PID' => ['label' => 'Patient', 'type' => 'select', 'required' => true,
                  'options_sql' => "SELECT PID AS v, CONCAT(PName, ' - ', CNIC) AS l FROM Patient ORDER BY PName"],
        'Visitdate' => ['label' => 'Visit date', 'type' => 'date', 'required' => true, 'default' => date('Y-m-d')],
        'HID' => ['label' => 'Hospital', 'type' => 'select', 'required' => true,
                  'options_sql' => "SELECT HID AS v, CONCAT(HName, ' (', City, ')') AS l FROM Hospital ORDER BY HName"],
        'DID' => ['label' => 'Doctor', 'type' => 'select', 'required' => true, 'filter_by' => 'HID',
                  'options_sql' => "SELECT DID AS v, CONCAT(DName, ' - ', Speciality) AS l, HID AS d FROM Doctor ORDER BY DName",
                  'help' => 'Only doctors of the selected hospital are shown.'],
        'Complaint' => ['label' => 'Complaint', 'required' => true, 'maxlength' => 100],
        'Complaint_Duration' => ['label' => 'Complaint duration', 'maxlength' => 50, 'hint' => '2 days'],
        'Diagnosis' => ['label' => 'Diagnosis', 'maxlength' => 30],
        'Treatment' => ['label' => 'Treatment', 'maxlength' => 40],
    ],
]);
