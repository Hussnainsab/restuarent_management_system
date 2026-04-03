<?php

$host = 'localhost';

date_default_timezone_set('Asia/Karachi'); // Set System Timezone logic

$dbname = 'rmsystem';

$username = 'root';

$password = '';



try {

    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    // If the database doesn't exist yet, we might need a separate connection to try creating it

    // But for simplicity, we assume the user might have run the database.sql or we expect the DB to be there.

    die("Connection failed: " . $e->getMessage());

}

?>