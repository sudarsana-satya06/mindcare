<?php
// Chat kini menjadi bagian dari Dashboard; halaman ini hanya meneruskan tautan lama.
require_once __DIR__ . '/includes/helpers.php';
$c = (int)($_GET['c'] ?? 0);
redirect($c > 0 ? 'dashboard.php?c=' . $c . '#chat' : 'dashboard.php#chat');
