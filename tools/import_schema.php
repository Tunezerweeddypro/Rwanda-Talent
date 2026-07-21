<?php
/**
 * One-click database schema import.
 * Run this from your browser after setting up config/database.local.php.
 * It reads database/rwanda_talent_show_complete.sql and executes it.
 */
$setupOk = false;
$errors  = array();

// Only proceed on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import'])) {
    try {
        // Connect without database first, then create/use it
        require_once __DIR__ . '/../config/database.local.php';
        $dsn = "mysql:host=$host;charset=utf8mb4";
        $pdo = new PDO($dsn, $dbuser, $dbpass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sqlFile = __DIR__ . '/../database/rwanda_talent_show_complete.sql';
        if (!is_file($sqlFile)) {
            throw new Exception('Schema file not found: ' . $sqlFile);
        }

        $sql = file_get_contents($sqlFile);
        if ($sql === false || trim($sql) === '') {
            throw new Exception('Empty or unreadable schema file.');
        }

        // Remove DELIMITER statements (not supported by PDO)
        $sql = preg_replace('/^DELIMITER\s+\S+\s*$/im', '', $sql);
        $sql = preg_replace('/^DELIMITER\s*;/im', '', $sql);

        // Split by semicolons
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($s) { return $s !== ''; }
        );

        $count = 0;
        foreach ($statements as $stmt) {
            try {
                $pdo->exec($stmt);
                $count++;
            } catch (PDOException $e) {
                // Ignore "already exists" and similar non-fatal errors
                $code = $e->getCode();
                if (!in_array($code, array('42S01', '42S21', '42S22', '23000', '42S02'))) {
                    throw $e;
                }
            }
        }

        // Also run optimization indexes
        $optFile = __DIR__ . '/../database/optimization_safe.sql';
        if (is_file($optFile)) {
            $optSql = file_get_contents($optFile);
            if ($optSql && trim($optSql) !== '') {
                $optStmts = array_filter(
                    array_map('trim', explode(';', $optSql)),
                    function($s) { return $s !== ''; }
                );
                foreach ($optStmts as $stmt) {
                    try {
                        $pdo->exec($stmt);
                        $count++;
                    } catch (PDOException $e) {
                        // Ignore "duplicate key name" and similar
                    }
                }
            }
        }

        // Run migration files that add columns not in the main schema
        $migrationFiles = array(
            __DIR__ . '/../database/migration_upload_2026.sql',
            __DIR__ . '/../database/migration_security_2026.sql',
            __DIR__ . '/../database/migrations/009_add_performance_indexes.sql',
            __DIR__ . '/../database/migrations/010_add_search_indexes.sql',
        );
        foreach ($migrationFiles as $migFile) {
            if (is_file($migFile)) {
                $migSql = file_get_contents($migFile);
                if ($migSql && trim($migSql) !== '') {
                    $migStmts = array_filter(
                        array_map('trim', explode(';', $migSql)),
                        function($s) { return $s !== ''; }
                    );
                    foreach ($migStmts as $stmt) {
                        try {
                            // Skip USE statements
                            if (stripos($stmt, 'USE ') === 0) continue;
                            $pdo->exec($stmt);
                            $count++;
                        } catch (PDOException $e) {
                            // Ignore non-fatal errors
                        }
                    }
                }
            }
        }

        $setupOk = true;
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Database Schema Import</title>
<style>
  body { background:#0a0a0a; color:#fff; font-family:Arial,sans-serif; padding:40px; }
  .card { background:#111; border:1px solid rgba(201,168,76,0.3); border-radius:12px; max-width:640px; margin:40px auto; padding:32px; }
  h1 { color:#C9A84C; font-size:1.6rem; margin-bottom:12px; }
  .btn { background:#C9A84C; color:#000; border:none; border-radius:8px; padding:12px 28px; font-weight:700; cursor:pointer; transition:.2s; }
  .btn:hover { background:#e0b84e; }
  .msg-success { color:#4caf50; padding:12px; background:rgba(76,175,80,0.1); border-radius:8px; margin:16px 0; }
  .msg-error { color:#f44336; padding:12px; background:rgba(244,67,54,0.1); border-radius:8px; margin:16px 0; }
  code { color:#C9A84C; font-size:.9rem; }
</style>
</head>
<body>
<div class="card">
  <h1>Database Schema Import</h1>
  <p style="color:rgba(255,255,255,0.6);margin-bottom:16px;">Imports all required tables, indexes, and seed data into the <code>rwanda_talent_show</code> database.</p>

  <?php if ($setupOk): ?>
    <div class="msg-success">Schema imported successfully! You can now use the application.</div>
    <p style="color:rgba(255,255,255,0.6);">If you haven't already, <a href="../index.php" style="color:#C9A84C;">go to the homepage</a>.</p>
  <?php elseif (!empty($errors)): ?>
    <div class="msg-error"><?php echo htmlspecialchars(implode('<br>', $errors)); ?></div>
  <?php endif; ?>

  <form method="post" style="margin-top:20px;">
    <button type="submit" name="import" value="1" class="btn" onclick="this.disabled=true;this.textContent='Importing...'">
      Import Schema Now
    </button>
  </form>
  <p style="color:rgba(255,255,255,0.4);margin-top:12px;font-size:.85rem;">This is safe to run multiple times. Existing tables are preserved.</p>
</div>
</body>
</html>
