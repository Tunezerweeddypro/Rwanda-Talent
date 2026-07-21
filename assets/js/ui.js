/* ── UI ENHANCEMENTS ───────────────────────────────────────────── */
/* Infinite Scroll, Toast Notifications, Like Animation, Lazy Loading */

// ── TOAST NOTIFICATIONS ─────────────────────────────────────────
class Toast {
  constructor() {
    this.container = this.createContainer();
  }

  createContainer() {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 10000;
        display: flex;
        flex-direction: column;
        gap: 10px;
      `;
      document.body.appendChild(container);
    }
    return container;
  }

  show(message, type = 'info', duration = 3000) {
    const toast = document.createElement('div');
    const colors = {
      success: '#2ba640',
      error: '#ff0033',
      info: '#3ea6ff'
    };
    
    toast.style.cssText = `
      min-width: 250px;
      max-width: 400px;
      padding: 16px 20px;
      background: var(--bg-secondary);
      border-left: 4px solid ${colors[type] || colors.info};
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      color: var(--text-primary);
      font-size: 14px;
      font-weight: 500;
      transform: translateX(100%);
      transition: transform 0.3s ease;
      display: flex;
      align-items: center;
      gap: 12px;
    `;
    
    const icon = this.getIcon(type);
    toast.innerHTML = `${icon}<span>${message}</span>`;
    
    this.container.appendChild(toast);
    
    // Trigger animation
    requestAnimationFrame(() => {
      toast.style.transform = 'translateX(0)';
    });
    
    // Auto dismiss
    setTimeout(() => {
      toast.style.transform = 'translateX(100%)';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  }

  getIcon(type) {
    const icons = {
      success: '<i class="fas fa-check-circle" style="color: #2ba640;"></i>',
      error: '<i class="fas fa-exclamation-circle" style="color: #ff0033;"></i>',
      info: '<i class="fas fa-info-circle" style="color: #3ea6ff;"></i>'
    };
    return icons[type] || icons.info;
  }
}

const toast = new Toast();

// Replace alert() with toast
window.showToast = function(message, type = 'info', duration = 3000) {
  toast.show(message, type, duration);
};

// ── LIKE BUTTON ANIMATION ───────────────────────────────────────
function animateLikeButton(button) {
  if (!button) return;
  
  const icon = button.querySelector('i') || button;
  icon.style.transition = 'transform 0.15s ease, color 0.15s ease';
  icon.style.transform = 'scale(1.3)';
  
  if (button.classList.contains('liked') || button.classList.contains('active')) {
    icon.style.color = '#ff0033';
  }
  
  setTimeout(() => {
    icon.style.transform = 'scale(1)';
  }, 150);
}

// ── VIDEO CARD LAZY LOADING ─────────────────────────────────────
class LazyLoader {
  constructor() {
    this.observer = null;
    this.init();
  }

  init() {
    if ('IntersectionObserver' in window) {
      this.observer = new IntersectionObserver(
        (entries) => {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              this.loadImage(entry.target);
              this.observer.unobserve(entry.target);
            }
          });
        },
        {
          rootMargin: '50px 0px',
          threshold: 0.01
        }
      );
      this.observeImages();
    } else {
      // Fallback for older browsers
      this.loadAllImages();
    }
  }

  observeImages() {
    const images = document.querySelectorAll('img[data-src], img[loading="lazy"]');
    images.forEach(img => this.observer.observe(img));
  }

  loadImage(img) {
    const src = img.getAttribute('data-src');
    if (src) {
      img.src = src;
      img.removeAttribute('data-src');
      img.classList.add('lazy-loaded');
    }
  }

  loadAllImages() {
    const images = document.querySelectorAll('img[data-src]');
    images.forEach(img => this.loadImage(img));
  }

  observeNewImages() {
    if (this.observer) {
      this.observeImages();
    } else {
      this.loadAllImages();
    }
  }
}

const lazyLoader = new LazyLoader();

// ── INFINITE SCROLL ─────────────────────────────────────────────
class InfiniteScroll {
  constructor(options = {}) {
    this.container = options.container || document.querySelector('.video-grid');
    this.loadMoreUrl = options.loadMoreUrl || '/ajax/load_more.php';
    this.currentPage = options.currentPage || 1;
    this.loading = false;
    this.hasMore = true;
    this.threshold = options.threshold || 300;
    
    this.init();
  }

  init() {
    if (!this.container) return;
    
    window.addEventListener('scroll', () => {
      if (this.shouldLoadMore()) {
        this.loadMore();
      }
    });
  }

  shouldLoadMore() {
    if (this.loading || !this.hasMore) return false;
    
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
    const windowHeight = window.innerHeight;
    const documentHeight = document.documentElement.scrollHeight;
    
    return scrollTop + windowHeight >= documentHeight - this.threshold;
  }

  async loadMore() {
    if (this.loading || !this.hasMore) return;
    
    this.loading = true;
    this.showLoadingIndicator();
    
    try {
      const response = await fetch(`${this.loadMoreUrl}?page=${this.currentPage + 1}`, {
        method: 'GET',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      
      const data = await response.json();
      
      if (data.videos && data.videos.length > 0) {
        this.appendVideos(data.videos);
        this.currentPage++;
        this.hasMore = data.hasMore !== false;
      } else {
        this.hasMore = false;
      }
    } catch (error) {
      console.error('Failed to load more videos:', error);
      showToast('Failed to load more videos', 'error');
    } finally {
      this.loading = false;
      this.hideLoadingIndicator();
      lazyLoader.observeNewImages();
    }
  }

  appendVideos(videos) {
    videos.forEach(video => {
      const videoCard = this.createVideoCard(video);
      this.container.appendChild(videoCard);
    });
  }

  createVideoCard(video) {
    const card = document.createElement('div');
    card.className = 'video-card';
    card.innerHTML = `
      <a href="/videos/watch?v=${video.video_id}" class="video-thumbnail">
        <img data-src="${video.thumbnail}" loading="lazy" alt="${video.title}">
        <span class="video-duration">${video.duration}</span>
      </a>
      <div class="video-info">
        <div class="video-creator-avatar">
          <img data-src="${video.profile_image}" loading="lazy" alt="${video.username}">
        </div>
        <div class="video-details">
          <h3 class="video-title">${video.title}</h3>
          <div class="video-creator">
            <span class="video-creator-name">${video.username}</span>
          </div>
          <div class="video-meta">
            <span>${video.views} views</span>
            <span>•</span>
            <span>${video.time_ago}</span>
          </div>
        </div>
      </div>
    `;
    return card;
  }

  showLoadingIndicator() {
    let indicator = document.getElementById('infinite-scroll-loading');
    if (!indicator) {
      indicator = document.createElement('div');
      indicator.id = 'infinite-scroll-loading';
      indicator.style.cssText = `
        display: flex;
        justify-content: center;
        padding: 20px;
        align-items: center;
        gap: 10px;
        color: var(--text-secondary);
      `;
      indicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading more videos...';
      this.container.parentNode.appendChild(indicator);
    }
    indicator.style.display = 'flex';
  }

  hideLoadingIndicator() {
    const indicator = document.getElementById('infinite-scroll-loading');
    if (indicator) {
      indicator.style.display = 'none';
    }
  }
}

// Initialize infinite scroll on explore page
if (document.querySelector('.video-grid') && window.location.pathname.includes('explore')) {
  new InfiniteScroll({
    container: document.querySelector('.video-grid'),
    loadMoreUrl: window.RTS_BASE_URL + '/ajax/load_more.php'
  });
}

// ── EXPORT FOR USE IN OTHER FILES ───────────────────────────────
window.UI = {
  toast,
  animateLikeButton,
  lazyLoader,
  InfiniteScroll
};
