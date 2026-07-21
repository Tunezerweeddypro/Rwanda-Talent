<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

// Facebook login has been disabled
setFlash('info', 'Facebook login is not available. Please use email/password login or Google login.');
redirect('auth/login.php');
