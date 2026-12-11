<?php
require_once __DIR__ . '/includes/crud.php';

crud_run([
    'module' => 'doctors', 'title' => 'Doctors', 'singular' => 'doctor',
    'table' => 'Doctor', 'pk' => 'DID', 'id_start' => 201,
    'list_sql' => 'SELECT d.DID, d.DName, d.Speciality, d.Contact, d.Gender, d.City, h.HName
                   FROM Doctor d JOIN Hospital h ON h.HID = d.HID',
    'order'  => 'DID DESC',
    'search' => ['DID', 'DName', 'Speciality', 'City', 'HName'],
    'columns' => ['DID' => 'ID', 'DName' => 'Name', 'Speciality' => 'Speciality', 'Contact' => 'Contact', 'Gender' => 'Gender', 'City' => 'City', 'HName' => 'Hospital'],
    'fields' => [
        'DName'      => ['label' => 'Doctor name', 'required' => true, 'maxlength' => 20],
        'Speciality' => ['label' => 'Speciality', 'required' => true, 'maxlength' => 30],
        'Contact'    => ['label' => 'Contact number', 'maxlength' => 15],
        'Gender'     => ['label' => 'Gender', 'type' => 'select', 'required' => true, 'options' => ['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other']],
        'City'       => ['label' => 'City', 'maxlength' => 20],
        'HID'        => ['label' => 'Hospital', 'type' => 'select', 'required' => true,
                         'options_sql' => "SELECT HID AS v, CONCAT(HName, ' (', City, ')') AS l FROM Hospital ORDER BY HName"],
    ],
]);
