<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

unset($_SESSION['admin']);
session_regenerate_id(true);
flash('success', 'Anda telah logout dari panel admin.');
redirect('admin/login.php');
