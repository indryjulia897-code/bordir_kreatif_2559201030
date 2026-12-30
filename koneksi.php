<?php

$host = "localhost";
$user = "root";
$pass = "";
$db = "db_bordir_kreatif_2559201030";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

?>
