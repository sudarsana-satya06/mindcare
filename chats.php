<?php
// Chat kini menjadi bagian dari Dashboard; halaman ini hanya meneruskan tautan lama.
require_once __DIR__ . '/includes/helpers.php';
redirect('dashboard.php#chat');
