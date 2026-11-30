<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['supervisor']);
$pdo = getDB();
include __DIR__ . '/../includes/profile_handler.php';
