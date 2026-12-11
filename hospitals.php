<?php
require_once __DIR__ . '/includes/crud.php';

crud_run([
    'module' => 'hospitals', 'title' => 'Hospitals', 'singular' => 'hospital',
    'table' => 'Hospital', 'pk' => 'HID', 'id_start' => 301,
    'list_sql' => 'SELECT HID, HName, City, Address, Contact, Email FROM Hospital',
    'order'  => 'HID DESC',
    'search' => ['HID', 'HName', 'City', 'Address', 'Email'],
    'columns' => ['HID' => 'ID', 'HName' => 'Hospital', 'City' => 'City', 'Address' => 'Address', 'Contact' => 'Contact', 'Email' => 'Email'],
    'fields' => [
        'HName'   => ['label' => 'Hospital name', 'required' => true, 'maxlength' => 30],
        'City'    => ['label' => 'City', 'required' => true, 'maxlength' => 20],
        'Address' => ['label' => 'Address', 'required' => true, 'maxlength' => 30],
        'Contact' => ['label' => 'Contact number', 'maxlength' => 20],
        'Email'   => ['label' => 'Email', 'type' => 'email', 'maxlength' => 40],
    ],
]);
