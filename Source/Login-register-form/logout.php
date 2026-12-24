<?php
require_once __DIR__ . '/../includes/app.php';
cek_csrf();

$_SESSION = [];
session_destroy();
redirect('../Beranda/index.html');
