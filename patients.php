<?php
require_once __DIR__ . '/includes/crud.php';

crud_run([
    'module' => 'patients', 'title' => 'Patients', 'singular' => 'patient',
    'table' => 'Patient', 'pk' => 'PID', 'id_start' => 101,
    'list_sql' => 'SELECT PID, PName, CNIC, Contact, City, Age, Gender FROM Patient',
    'order'  => 'PID DESC',
    'search' => ['PID', 'PName', 'CNIC', 'Contact', 'City'],
    'columns' => ['PID' => 'ID', 'PName' => 'Name', 'CNIC' => 'CNIC', 'Contact' => 'Contact', 'City' => 'City', 'Age' => 'Age', 'Gender' => 'Gender'],
    'row_extra' => fn($r) =>
        '<a class="btn small primary" href="patient_history.php?pid=' . (int)$r['PID'] . '">History</a>'
      . '<a class="btn small" href="visits.php?action=add&PID=' . (int)$r['PID'] . '">New visit</a>',
    'fields' => [
        'PName'   => ['label' => 'Full name', 'required' => true, 'maxlength' => 30],
        'CNIC'    => ['label' => 'CNIC', 'required' => true, 'maxlength' => 15, 'pattern' => '[0-9]{5}-[0-9]{7}-[0-9]', 'hint' => '35202-1234567-1'],
        'FName'   => ['label' => "Father's name", 'maxlength' => 50],
        'Contact' => ['label' => 'Contact number', 'required' => true, 'maxlength' => 20, 'pattern' => '[0-9+\- ]{7,20}', 'hint' => '03001234567'],
        'City'    => ['label' => 'City', 'maxlength' => 20],
        'Address' => ['label' => 'Address', 'maxlength' => 100],
        'Age'     => ['label' => 'Age', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 120],
        'Gender'  => ['label' => 'Gender', 'type' => 'select', 'required' => true, 'options' => ['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other']],
    ],
]);
