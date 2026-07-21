<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Fetch featured videos for hero slider
$featuredVideos = $pdo->query('
    SELECT v.video_id, v.title, v.description, v.thumbnail, v.views, 
           v.likes_count, u.username, u.full_name, u.profile_image, c.category_name
    FROM videos v
    JOIN users u ON v.user_id = u.user_id
    LEFT JOIN categories c ON v.category_id = c.category_id
    WHERE v.moderation_status = "approved" AND v.visibility = "public"
    ORDER BY v.views DESC
    LIMIT 5
')->fetchAll();

// Fetch statistics
$stats = $pdo->query('
    SELECT 
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM videos WHERE moderation_status = "approved") as total_videos,
        (SELECT COALESCE(SUM(views), 0) FROM videos) as total_views
')->fetch();
?>

<!-- Premium Hero Section -->
<section class="premium-hero">
  <?php if (!empty($featuredVideos)): ?>
    <div class="premium-hero-slider" id="heroSlider">
      <?php foreach ($featuredVideos as $index => $video): ?>
        <div class="premium-hero-slide <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>">
          <div class="premium-hero-bg" style="background-image: url('<?php echo UPLOAD_VIDEOS . sanitize($video['thumbnail']); ?>');"></div>
          <div class="premium-hero-overlay"></div>
          <div class="premium-hero-content">
            <div class="premium-hero-badge">
              <i class="fa fa-fire"></i>
              <span>Featured Talent</span>
            </div>
            <h1 class="premium-hero-title">
              Discover <span><?php echo sanitize($video['title']); ?></span>
            </h1>
            <p class="premium-hero-description">
              <?php echo sanitize(truncate($video['description'], 150)); ?>
            </p>
            <div class="premium-hero-buttons">
              <a href="videos/watch.php?id=<?php echo $video['video_id']; ?>" class="premium-hero-btn premium-hero-btn-primary premium-ripple">
                <i class="fa fa-play"></i>
                <span>Watch Now</span>
              </a>
              <a href="user/profile.php?username=<?php echo sanitize($video['username']); ?>" class="premium-hero-btn premium-hero-btn-secondary">
                <i class="fa fa-user"></i>
                <span>View Profile</span>
              </a>
            </div>
            <div class="premium-hero-creator">
              <img src="<?php echo UPLOAD_USERS . sanitize($video['profile_image'] ?: 'default.png'); ?>" 
                   class="premium-hero-creator-avatar" 
                   alt=""
                   onerror="this.src='assets/images/default/avatar.png'">
              <div class="premium-hero-creator-info">
                <div class="premium-hero-creator-name"><?php echo sanitize($video['full_name']); ?></div>
                <div class="premium-hero-creator-category"><?php echo sanitize($video['category_name'] ?: 'Talent'); ?></div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Hero Navigation -->
    <div class="premium-hero-nav">
      <button class="premium-hero-nav-btn" id="heroPrev">
        <i class="fa fa-chevron-left"></i>
      </button>
      <button class="premium-hero-nav-btn" id="heroNext">
        <i class="fa fa-chevron-right"></i>
      </button>
    </div>

    <!-- Hero Indicators -->
    <div class="premium-hero-indicators" id="heroIndicators">
      <?php foreach ($featuredVideos as $index => $video): ?>
        <button class="premium-hero-indicator <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <!-- Fallback Hero -->
    <div class="premium-hero-slide active">
      <div class="premium-hero-bg" style="background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);"></div>
      <div class="premium-hero-overlay"></div>
      <div class="premium-hero-content">
        <div class="premium-hero-badge">
          <i class="fa fa-star"></i>
          <span>Welcome to Rwanda Talent</span>
        </div>
        <h1 class="premium-hero-title">
          Showcase Your <span>Talent</span>
        </h1>
        <p class="premium-hero-description">
          Join thousands of talented Rwandans sharing their skills with the world. From music to dance, comedy to art - discover the best talent in Rwanda.
        </p>
        <div class="premium-hero-buttons">
          <a href="videos/explore.php" class="premium-hero-btn premium-hero-btn-primary premium-ripple">
            <i class="fa fa-compass"></i>
            <span>Explore Videos</span>
          </a>
          <a href="upload/upload_video.php" class="premium-hero-btn premium-hero-btn-secondary">
            <i class="fa fa-upload"></i>
            <span>Upload Your Talent</span>
          </a>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Hero Statistics -->
  <div class="premium-hero-stats">
    <div class="premium-hero-stat">
      <div class="premium-hero-stat-value"><?php echo formatCount((int)$stats['total_users']); ?>+</div>
      <div class="premium-hero-stat-label">Talents</div>
    </div>
    <div class="premium-hero-stat">
      <div class="premium-hero-stat-value"><?php echo formatCount((int)$stats['total_videos']); ?>+</div>
      <div class="premium-hero-stat-label">Videos</div>
    </div>
    <div class="premium-hero-stat">
      <div class="premium-hero-stat-value"><?php echo formatCount((int)$stats['total_views']); ?>+</div>
      <div class="premium-hero-stat-label">Views</div>
    </div>
  </div>
</section>

<script>
// Hero Slider JavaScript
document.addEventListener('DOMContentLoaded', function() {
  const slider = document.getElementById('heroSlider');
  const slides = document.querySelectorAll('.premium-hero-slide');
  const indicators = document.querySelectorAll('.premium-hero-indicator');
  const prevBtn = document.getElementById('heroPrev');
  const nextBtn = document.getElementById('heroNext');
  
  if (!slider || slides.length === 0) return;
  
  let currentSlide = 0;
  let autoSlideInterval;
  
  function goToSlide(index) {
    if (index < 0) index = slides.length - 1;
    if (index >= slides.length) index = 0;
    
    slides.forEach((slide, i) => {
      slide.classList.remove('active');
      if (indicators[i]) indicators[i].classList.remove('active');
    });
    
    slides[index].classList.add('active');
    if (indicators[index]) indicators[index].classList.add('active');
    
    currentSlide = index;
  }
  
  function nextSlide() {
    goToSlide(currentSlide + 1);
  }
  
  function prevSlide() {
    goToSlide(currentSlide - 1);
  }
  
  function startAutoSlide() {
    autoSlideInterval = setInterval(nextSlide, 5000);
  }
  
  function stopAutoSlide() {
    clearInterval(autoSlideInterval);
  }
  
  // Event Listeners
  if (prevBtn) {
    prevBtn.addEventListener('click', function() {
      stopAutoSlide();
      prevSlide();
      startAutoSlide();
    });
  }
  
  if (nextBtn) {
    nextBtn.addEventListener('click', function() {
      stopAutoSlide();
      nextSlide();
      startAutoSlide();
    });
  }
  
  indicators.forEach((indicator, index) => {
    indicator.addEventListener('click', function() {
      stopAutoSlide();
      goToSlide(index);
      startAutoSlide();
    });
  });
  
  // Pause on hover
  slider.addEventListener('mouseenter', stopAutoSlide);
  slider.addEventListener('mouseleave', startAutoSlide);
  
  // Start auto-slide
  startAutoSlide();
  
  // Touch swipe support
  let touchStartX = 0;
  let touchEndX = 0;
  
  slider.addEventListener('touchstart', function(e) {
    touchStartX = e.changedTouches[0].screenX;
  });
  
  slider.addEventListener('touchend', function(e) {
    touchEndX = e.changedTouches[0].screenX;
    handleSwipe();
  });
  
  function handleSwipe() {
    const swipeThreshold = 50;
    const diff = touchStartX - touchEndX;
    
    if (Math.abs(diff) > swipeThreshold) {
      stopAutoSlide();
      if (diff > 0) {
        nextSlide();
      } else {
        prevSlide();
      }
      startAutoSlide();
    }
  }
});
</script>
