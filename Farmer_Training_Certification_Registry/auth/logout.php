<?php
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/auth.php';
logout();
header('Location: /Farmer_Training_Certification_Registry/index.php');
exit;
