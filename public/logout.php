<?php

require_once __DIR__ . '/../src/includes/auth.php';

$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
