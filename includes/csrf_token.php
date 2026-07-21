<?php
// ============================================================
// Rwanda Talent Show – CSRF Token Include
// ============================================================

require_once __DIR__ . '/functions.php';
$csrf = generateCSRF();
?>
<input type="hidden" name="csrf_token" value="<?= $csrf ?>">