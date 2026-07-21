


<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
$base = getSiteBaseUrl();

if (!isset($_SESSION['language'])) $_SESSION['language'] = 'en';
$lang_session = $_SESSION['language'];
?>
</div><!-- End Main Content Wrapper -->

<!-- YouTube Studio Style Footer -->

<footer class="yt-footer">
  <div class="yt-footer-content">
    <div class="yt-footer-links">
      <a href="<?php echo $base; ?>/about.php">About</a>
      <a href="<?php echo $base; ?>/terms.php">Terms</a>
      <a href="<?php echo $base; ?>/privacy.php">Privacy</a>
      <a href="<?php echo $base; ?>/contact.php">Contact</a>
      <a href="<?php echo $base; ?>/help.php">Help</a>
    </div>
    <div class="yt-footer-copy">
      &copy; <?php echo date('Y'); ?> <?php echo sanitize(SITE_NAME); ?>
    </div>
  </div>
</footer>

<style>
/* YouTube Studio Footer */
.yt-footer {
  background: var(--app-bg);
  border-top: none;
  padding: 24px 0;
  margin-top: auto;
}

.yt-footer-content {
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
}

.yt-footer-links {
  display: flex;
  gap: 24px;
  flex-wrap: wrap;
}

.yt-footer-links a {
  color: #aaa;
  text-decoration: none;
  font-size: 13px;
  font-weight: 500;
  transition: color 0.2s;
}

.yt-footer-links a:hover {
  color: #fff;
}

.yt-footer-copy {
  color: #888;
  font-size: 13px;
  font-weight: 500;
}

@media (max-width: 768px) {
  .yt-footer {
    padding: 20px 0;
  }
  
  .yt-footer-content {
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 16px;
    padding: 0 16px;
  }
  
  .yt-footer-links {
    justify-content: center;
    gap: 12px;
    flex-wrap: wrap;
  }
  
  .yt-footer-links a {
    font-size: 12px;
  }
  
  .yt-footer-copy {
    font-size: 12px;
  }
}

@media (max-width: 480px) {
  .yt-footer {
    padding: 16px 0;
  }
  
  .yt-footer-content {
    padding: 0 12px;
    gap: 12px;
  }
  
  .yt-footer-links {
    gap: 8px;
  }
  
  .yt-footer-links a {
    font-size: 11px;
    padding: 4px 8px;
  }
  
  .yt-footer-copy {
    font-size: 11px;
  }
}
</style>

<script>
window.RTS_BASE_URL = window.RTS_BASE_URL || '<?php echo $base; ?>';
window.RTS_CSRF_TOKEN = window.RTS_CSRF_TOKEN || '<?php echo generateCSRF(); ?>';
window.isLoggedIn = typeof window.isLoggedIn !== 'undefined' ? window.isLoggedIn : <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
</script>

