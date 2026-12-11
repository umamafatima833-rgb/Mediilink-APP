<?php
require_once __DIR__ . '/includes/crud.php';

crud_run([
    'module' => 'prescriptions', 'title' => 'Prescriptions', 'singular' => 'prescription',
    'table' => 'Prescription', 'pk' => 'PersID', 'id_start' => 601,
    'list_sql' => 'SELECT pr.PersID, pr.VID, p.PName, v.Diagnosis, m.MName, m.Generic_Name, pr.Dose, pr.Duration, pr.Instruction
                   FROM Prescription pr
                   JOIN Visit v    ON v.VID = pr.VID
                   JOIN Patient p  ON p.PID = v.PID
                   JOIN Medicine m ON m.MID = pr.MID',
    'order'  => 'PersID DESC',
    'search' => ['PersID', 'VID', 'PName', 'Diagnosis', 'MName', 'Generic_Name'],
    'columns' => ['PersID' => 'ID', 'VID' => 'Visit', 'PName' => 'Patient', 'Diagnosis' => 'Diagnosis', 'MName' => 'Medicine',
                  'Dose' => 'Dose', 'Duration' => 'Duration', 'Instruction' => 'Instruction'],
    'fields' => [
        'VID' => ['label' => 'Visit', 'type' => 'select', 'required' => true,
                  'options_sql' => "SELECT v.VID AS v, CONCAT('#', v.VID, ' - ', p.PName, ' - ', v.Visitdate, ' - ', COALESCE(v.Diagnosis, 'no diagnosis')) AS l
                                    FROM Visit v JOIN Patient p ON p.PID = v.PID ORDER BY v.Visitdate DESC, v.VID DESC"],
        'MID' => ['label' => 'Medicine', 'type' => 'select', 'required' => true,
                  'options_sql' => "SELECT MID AS v, CONCAT(MName, ' (', Generic_Name, ')') AS l FROM Medicine ORDER BY MName"],
        'Dose'        => ['label' => 'Dose', 'required' => true, 'maxlength' => 20, 'hint' => '500 mg'],
        'Duration'    => ['label' => 'Duration', 'required' => true, 'maxlength' => 30, 'hint' => '5 days'],
        'Instruction' => ['label' => 'Instruction', 'maxlength' => 50, 'hint' => 'After meal'],
    ],
]);
