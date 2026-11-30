<?php
require_once __DIR__ . '/includes/helpers.php';
destroy_session();
session_start(); flash('success', 'Anda telah logout.');
redirect('login.php');
