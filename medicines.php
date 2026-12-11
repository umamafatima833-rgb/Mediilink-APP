<?php
require_once __DIR__ . '/includes/crud.php';

crud_run([
    'module' => 'medicines', 'title' => 'Medicines', 'singular' => 'medicine',
    'table' => 'Medicine', 'pk' => 'MID', 'id_start' => 501,
    'list_sql' => 'SELECT MID, MName, Generic_Name, Manufacturer FROM Medicine',
    'order'  => 'MID DESC',
    'search' => ['MID', 'MName', 'Generic_Name', 'Manufacturer'],
    'columns' => ['MID' => 'ID', 'MName' => 'Brand name', 'Generic_Name' => 'Generic name', 'Manufacturer' => 'Manufacturer'],
    'fields' => [
        'MName'        => ['label' => 'Brand name', 'required' => true, 'maxlength' => 20],
        'Generic_Name' => ['label' => 'Generic name', 'required' => true, 'maxlength' => 20],
        'Manufacturer' => ['label' => 'Manufacturer', 'maxlength' => 30],
    ],
]);
