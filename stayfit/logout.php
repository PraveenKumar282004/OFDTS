<?php
require_once __DIR__ . '/includes/functions.php';

$_SESSION = [];
session_destroy();

setcookie(session_name(), '', time() - 3600, '/');

redirect('login.php');
