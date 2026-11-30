<?php
require_once __DIR__ . '/../includes/helpers.php';
destroy_session(); session_start();
redirect('admin/login.php');
