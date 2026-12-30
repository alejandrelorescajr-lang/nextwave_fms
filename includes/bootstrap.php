<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
start_secure_session();
if (empty($_SESSION['user_id'])) { header('Location: ' . app_url('login.php')); exit; }
$currentModule = basename($_SERVER['SCRIPT_NAME'], '.php');
if ($currentModule === 'index') $currentModule = 'dashboard';
