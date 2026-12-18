<?php

// Change these settings if your local XAMPP database uses different credentials.
$host = '127.0.0.1';
$port = (int) (getenv('VERISCAN_DB_PORT') ?: 3306);
$database = 'veriscan_demo';
$username = 'root';
$password = '';

// PDO lets the feature pages pass form values to SQL as prepared parameters.
$pdo = new PDO(
    "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
    $username,
    $password,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
