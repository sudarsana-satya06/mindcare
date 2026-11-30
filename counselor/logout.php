<?php
require_once __DIR__ . '/../includes/helpers.php';
unset($_SESSION['counselor_id']);
session_regenerate_id(true);
redirect('counselor/login.php');
