// ============================================================
// Rwanda Talent Show – Live Search System
// YouTube-style search bar with dropdown suggestions
// ============================================================

(function() {
  'use strict';

  // ── DOM ready ──────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', function() {
    initSearchInfiniteScroll();
    initVideoHover();
  });

  // ── Search page infinite scroll ────────────────────────────
  function initSearchInfiniteScroll() {
    var sentinel = document.getElementById('scroll-sentinel');
    var grid = document.getElementById('searchGrid');
    if (!sentinel || !grid) return;

    var page = window.RTS_SEARCH_PAGE || 1;
    var totalPages = window.RTS_SEARCH_PAGES || 1;
    var loading = false;
    var maxPages = Math.min(totalPages, 20);

    var observer = new IntersectionObserver(function(entries) {
      if (entries[0].isIntersecting && !loading && page < maxPages) {
        loading = true;
        page++;
        loadSearchPage(page, grid, function() {
          loading = false;
          window.RTS_SEARCH_PAGE = page;
        });
      }
    }, { rootMargin: '400px' });

    observer.observe(sentinel);
  }

  function loadSearchPage(page, grid, callback) {
    var baseUrl = window.RTS_BASE_URL || '';
    var query = window.RTS_SEARCH_QUERY || '';
    var params = new URLSearchParams(window.location.search);
    params.set('page', page);
    params.set('ajax', '1');

    fetch(baseUrl + '/videos/explore.php?' + params.toString())
      .then(function(res) { return res.text(); })
      .then(function(html) {
        if (html.trim()) {
          grid.insertAdjacentHTML('beforeend', html);
          initVideoHover();
        }
        if (callback) callback();
      })
      .catch(function() {
        if (callback) callback();
      });
  }

  // ── Video hover preview ────────────────────────────────────
  function initVideoHover() {
    var thumbs = document.querySelectorAll('.video-thumb');
    thumbs.forEach(function(thumb) {
      if (thumb.dataset.hoverInit) return;
      thumb.dataset.hoverInit = '1';

      var video = thumb.querySelector('video');
      var img = thumb.querySelector('img');
      if (!video || !img) return;

      thumb.addEventListener('mouseenter', function() {
        var src = video.dataset.src || video.querySelector('source')?.src;
        if (src && !video.src) video.src = src;
        video.classList.add('active');
        img.classList.add('hidden');
        video.currentTime = 0;
        video.play().catch(function() {});
      });

      thumb.addEventListener('mouseleave', function() {
        video.classList.remove('active');
        img.classList.remove('hidden');
        video.pause();
        video.currentTime = 0;
      });
    });
  }

  // ── Utility: escape HTML ───────────────────────────────────
  function escapeHtml(str) {
    if (!str) return '';
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
  }

})();
