<?php
session_start();
header('Location: ' . (isset($_SESSION['student_id']) ? 'home.php' : 'login.php'));
exit();
