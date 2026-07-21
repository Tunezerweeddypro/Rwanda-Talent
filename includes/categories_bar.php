<?php
// Do not render categories bar on pages that hide it (e.g., user dashboard)
if (!empty($GLOBALS['_hide_catbar'])) return;
// Also skip if current script is the user dashboard
$curPage = isset($_SERVER['PHP_SELF']) ? basename($_SERVER['PHP_SELF']) : '';
if ($curPage === 'dashboard.php') return;

// Prevent double rendering
if (isset($GLOBALS['_catbar_rendered'])) return;
$GLOBALS['_catbar_rendered'] = true;

// ============================================================
// Rwanda Talent Show – Categories Bar
// ============================================================
if (!isset($GLOBALS['_cats_loaded'])) {
    $GLOBALS['_cats_loaded'] = true;
    try {
        global $pdo;
        if (!isset($pdo)) require_once __DIR__ . '/../config/database.php';
        $catBarStmt = $pdo->query('SELECT MIN(category_id) as category_id, category_name FROM categories GROUP BY category_name ORDER BY category_name');
        $GLOBALS['_cats_bar'] = $catBarStmt->fetchAll();
    } catch (Exception $e) {
        $GLOBALS['_cats_bar'] = array();
    }
}

$_bar_cats   = $GLOBALS['_cats_bar'];
$_active_cat = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
$requestPath = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
$segments = array_values(array_filter(explode('/', $requestPath)));
$rootPath = count($segments) <= 2 ? dirname($requestPath) : dirname($requestPath, 2);
if ($rootPath === '/' || $rootPath === '\\') {
    $rootPath = '';
}
$computedBase = rtrim($scheme . '://' . $host . $rootPath, '/');
$base = $computedBase;
if (defined('SITE_URL') && SITE_URL) {
    $siteUrlPath = parse_url(SITE_URL, PHP_URL_PATH);
    if ($siteUrlPath && strpos($_SERVER['REQUEST_URI'], $siteUrlPath) === 0) {
        $base = rtrim(SITE_URL, '/');
    }
}
?>
<div class="rts-cat-bar" id="searchFilters">
  <div class="cat-bar-inner">

    <a href="<?php echo $base; ?>/videos/explore.php"
       class="cat-pill <?php echo !$_active_cat ? 'active' : ''; ?>">
      All
    </a>

    <?php foreach ($_bar_cats as $cat): ?>
      <a href="<?php echo $base; ?>/videos/explore.php?category=<?php echo $cat['category_id']; ?>"
         class="cat-pill <?php echo $_active_cat === (int)$cat['category_id'] ? 'active' : ''; ?>">
        <?php echo sanitize($cat['category_name']); ?>
      </a>
    <?php endforeach; ?>

  </div>
  
  <!-- Additional Search Filters -->
  <div class="search-filters-extra" id="searchFiltersExtra">
    <div class="cat-bar-inner">
      <span class="filter-label">Sort by:</span>
      <a href="#" class="cat-pill active" onclick="applySort('popular'); return false;">
        <i class="fa fa-fire"></i> Popular
      </a>
      <a href="#" class="cat-pill" onclick="applySort('newest'); return false;">
        <i class="fa fa-clock-o"></i> Newest
      </a>
      <a href="#" class="cat-pill" onclick="applySort('oldest'); return false;">
        <i class="fa fa-history"></i> Oldest
      </a>
      <a href="#" class="cat-pill" onclick="applySort('likes'); return false;">
        <i class="fa fa-heart"></i> Most Liked
      </a>
    </div>
  </div>
</div>

<style>
.rts-cat-bar {
  background: #000000;
  border-bottom: none;
  position: sticky;
  top: 64px;
  z-index: 990;
}
.cat-bar-inner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 15px 25px;
  overflow-x: auto;
  scrollbar-width: none;
  -ms-overflow-style: none;
  flex-wrap: wrap;
}
.cat-bar-inner::-webkit-scrollbar { display: none; }

.cat-pill {
  border: none;
  padding: 12px 22px;
  border-radius: 999px;
  background: #111;
  color: white;
  cursor: pointer;
  transition: .3s;
  display: inline-flex;
  align-items: center;
  white-space: nowrap;
  text-decoration: none;
  font-size: 0.9rem;
  font-weight: 600;
}
.cat-pill:hover {
  background: #ff0050;
}
.cat-pill.active {
  background: #ff0050;
}
@media (max-width: 1024px) {
  .cat-bar-inner { justify-content: flex-start; gap: 10px; padding: 12px 20px; }
  .cat-pill { padding: 10px 18px; font-size: 0.85rem; }
}

@media (max-width: 768px) {
  .cat-bar-inner {
    justify-content: flex-start;
    gap: 9px;
    padding: 13px 18px;
  }
  .cat-pill { padding: 9px 16px; font-size: 0.82rem; }
}

@media (max-width: 480px) {
  .cat-bar-inner { padding: 10px 15px; gap: 8px; }
  .cat-pill { padding: 8px 14px; font-size: 0.8rem; }
}

.search-filters-extra {
  display: none;
  border-top: none;
  background: #000000;
  transition: all 0.3s ease;
}
.search-filters-extra.active {
  display: block;
}
.filter-label {
  color: #555555;
  font-size: 0.82rem;
  font-weight: 600;
  margin-right: 12px;
  white-space: nowrap;
}
</style>
