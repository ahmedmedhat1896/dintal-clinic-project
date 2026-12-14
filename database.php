<?php
$host='localhost'; $dbname='dental_clinic_system'; $username='root'; $password='';
try { $conn=new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4",$username,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }
catch(PDOException $e){ die('Database connection failed. Check config/database.php and import database.sql.'); }
