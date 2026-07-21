'use strict';

/* ============================================================
   Rwanda Talent Show – Frontend Core (Optimized)
   YouTube-like performance with debounce/throttle/lazy-load
   ============================================================ */

// ── Config ──────────────────────────────────────────────────
const RTS_BASE_URL = (typeof window.RTS_BASE_URL !== 'undefined' && window.RTS_BASE_URL)
    ? window.RTS_BASE_URL.replace(/\/$/, '')
    : window.location.origin;
const RTS_CSRF_TOKEN = (typeof window.RTS_CSRF_TOKEN !== 'undefined' && window.RTS_CSRF_TOKEN)
    ? window.RTS_CSRF_TOKEN : '';

function buildAjaxUrl(ep) { return RTS_BASE_URL + '/ajax/' + ep; }
function buildAuthUrl(f) { return RTS_BASE_URL + '/auth/' + f; }

// ── Utilities ───────────────────────────────────────────────
function debounce(fn, ms) {
    var t;
    return function() {
        var args = arguments, ctx = this;
        clearTimeout(t);
        t = setTimeout(function() { fn.apply(ctx, args); }, ms);
    };
}
function throttle(fn, ms) {
    var last = 0;
    return function() {
        var now = Date.now();
        if (now - last >= ms) {
            last = now;
            fn.apply(this, arguments);
        }
    };
}
function formatCountSimple(n) {
    n = parseInt(n, 10);
    if (n >= 1000000) return Math.round(n / 1000000 * 10) / 10 + 'M';
    if (n >= 1000) return Math.round(n / 1000 * 10) / 10 + 'K';
    return String(n);
}
function escapeHtml(s) {
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(s));
    return d.innerHTML;
}
function getCsrfToken() {
    return typeof window.currentCsrf !== 'undefined' ? window.currentCsrf : RTS_CSRF_TOKEN;
}

// ── Login prompt ────────────────────────────────────────────
function showLoginPrompt() {
    var modal = document.getElementById('loginModal');
    sessionStorage.setItem('redirectAfterLogin', window.location.href);
    try { window._rts_prevFocus = document.activeElement; } catch(e) { window._rts_prevFocus = null; }

    if (modal) {
        modal.classList.add('open');
        try { modal.style.removeProperty('display'); } catch(e) {}
        var signInBtn = document.getElementById('modalSignInBtn');
        if (signInBtn) {
            signInBtn.disabled = false;
            signInBtn.removeAttribute('disabled');
            signInBtn.onclick = function() { window.location.href = buildAuthUrl('login.php'); };
            setTimeout(function() { try { signInBtn.focus(); } catch(e) {} }, 40);
        }
        var onKeyDown = function(e) {
            if (e.key === 'Escape') closeModal();
        };
        function closeModal() {
            modal.classList.remove('open');
            try { modal.style.removeProperty('display'); } catch(e) {}
            modal.removeEventListener('keydown', onKeyDown);
            if (window._rts_prevFocus && typeof window._rts_prevFocus.focus === 'function') {
                try { window._rts_prevFocus.focus(); } catch(e) {}
            }
        }
        modal.addEventListener('keydown', onKeyDown);
        modal.onclick = function(e) { if (e.target === modal) closeModal(); };
    } else {
        if (confirm('Please login to continue!')) {
            window.location.href = buildAuthUrl('login.php');
        }
    }
}

function toggleSidebar() {
    var sidebar = document.querySelector('.rts-sidebar');
    if (sidebar) sidebar.classList.toggle('open');
}

function openChatPopup(userId) {
    if (userId) {
        window.location.href = RTS_BASE_URL + '/chat/messages.php?with=' + userId;
    } else {
        alert('Unable to open chat.');
    }
}

// ── Like / Dislike / Save / Follow (throttled) ──────────────
function likeVideo(videoId, btn) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    if (btn.disabled) return;
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';

    fetch(buildAjaxUrl('like.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'video_id=' + encodeURIComponent(videoId) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'liked' || data.status === 'unliked') {
            btn.classList.toggle('liked', data.status === 'liked');
            btn.innerHTML = '<i class="fa fa-thumbs-up"></i> <span class="like-count">' + formatCountSimple(data.count) + '</span>';
            
            // Update dislike button to handle mutual exclusion
            var dislikeBtn = document.getElementById('dislikeBtn');
            if (dislikeBtn && data.dislike_count !== undefined) {
                var dc = dislikeBtn.querySelector('.dislike-count');
                if (dc) dc.textContent = formatCountSimple(data.dislike_count);
                if (data.status === 'liked') dislikeBtn.classList.remove('disliked');
            }
            
            if (data.status === 'liked' && typeof showSupportOverlay === 'function') showSupportOverlay();
        } else {
            btn.innerHTML = orig;
        }
    })
    .catch(function() { btn.innerHTML = orig; })
    .finally(function() { btn.disabled = false; });
}

function dislikeVideo(videoId, btn) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    if (btn.disabled) return;
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';

    fetch(buildAjaxUrl('dislike.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'video_id=' + encodeURIComponent(videoId) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'disliked' || data.status === 'undisliked') {
            btn.classList.toggle('disliked', data.status === 'disliked');
            btn.innerHTML = '<i class="fa fa-thumbs-down"></i> <span class="dislike-count">' + formatCountSimple(data.dislike_count || 0) + '</span>';
            
            // Update like button to handle mutual exclusion
            var likeBtn = document.getElementById('likeBtn');
            if (likeBtn && data.like_count !== undefined) {
                var lc = likeBtn.querySelector('.like-count');
                if (lc) lc.textContent = formatCountSimple(data.like_count);
                if (data.status === 'disliked') likeBtn.classList.remove('liked');
            }
        } else {
            btn.innerHTML = orig;
        }
    })
    .catch(function() { btn.innerHTML = orig; })
    .finally(function() { btn.disabled = false; });
}

function shareVideo() {
    if (navigator.share) {
        navigator.share({ title: document.title, url: window.location.href }).catch(function() {
            navigator.clipboard.writeText(window.location.href);
            alert('Link copied!');
        });
    } else {
        navigator.clipboard.writeText(window.location.href);
        alert('Link copied to clipboard!');
    }
}

function saveVideo(videoId, btn) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    if (btn.disabled) return;
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';

    fetch(buildAjaxUrl('save_video.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'video_id=' + encodeURIComponent(videoId) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'saved') { btn.classList.add('saved'); btn.innerHTML = '<i class="fa fa-bookmark"></i> Saved'; }
        else if (data.status === 'unsaved') { btn.classList.remove('saved'); btn.innerHTML = '<i class="fa fa-bookmark-o"></i> Save'; }
        else { btn.innerHTML = orig; }
    })
    .catch(function() { btn.innerHTML = orig; })
    .finally(function() { btn.disabled = false; });
}

function followUser(userId, btn) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    if (btn.disabled) return;
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';

    fetch(buildAjaxUrl('follow.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'user_id=' + encodeURIComponent(userId) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'followed') {
            btn.innerHTML = '<i class="fa fa-bell"></i>Following';
            btn.classList.add('btn-subscribed');
            btn.classList.remove('btn-subscribe');
        } else if (data.status === 'unfollowed') {
            btn.innerHTML = '<i class="fa fa-plus"></i>Follow';
            btn.classList.remove('btn-subscribed');
            btn.classList.add('btn-subscribe');
        }
        var fc = document.getElementById('followerCount');
        if (fc && data.count !== undefined) {
            fc.innerHTML = '<strong>' + formatCountSimple(data.count) + '</strong> ' + (fc.dataset.label || 'followers');
        }
    })
    .catch(function() { btn.innerHTML = orig; })
    .finally(function() { btn.disabled = false; });
}

// ── Comments ────────────────────────────────────────────────
function submitComment(form) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    var input = form.querySelector('[name="comment_text"]');
    var text = input ? input.value.trim() : '';
    if (!text) return;

    var submitBtn = form.querySelector('button[type="submit"]');
    var origText = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Posting...'; }

    fetch(buildAjaxUrl('comment.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(new FormData(form)).toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'ok') {
            if (data.parent_id) { appendReply(data); toggleReply(data.parent_id); }
            else { appendComment(data); }
            if (input) input.value = '';
        } else {
            alert(data.message || 'Error posting comment');
        }
    })
    .catch(function() { alert('Error posting comment. Please try again.'); })
    .finally(function() { if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = origText; } });
}

function appendComment(data) {
    var list = document.getElementById('commentsList');
    if (!list) return;
    if (data.parent_id) { appendReply(data); return; }
    list.insertAdjacentHTML('afterbegin', createCommentElement(data, false));
    updateCommentsCount(1);
}

function appendReply(data) {
    var parent = document.getElementById('comment-' + data.parent_id);
    if (!parent) return;
    var container = parent.querySelector('.replies-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'replies-container';
        parent.appendChild(container);
    }
    container.insertAdjacentHTML('beforeend', createCommentElement(data, true));
}

function createCommentElement(data, isReply) {
    var indentStyle = isReply ? 'margin-left:52px;padding-left:16px;border-left:2px solid #272727;' : '';
    var bgStyle = isReply ? 'background:#1a1a1a;border-radius:12px;padding:12px 12px 12px 0;' : '';
    var avatarSize = isReply ? '32px' : '40px';
    var isOwn = window.isLoggedIn && data.username === (window.currentUsername || '');
    var likes = data.likes || 0;
    var menuHtml = '';
    if (isOwn) {
        menuHtml = '<div style="position:relative;"><button class="comment-action-btn" onclick="toggleCommentMenu(' + data.comment_id + ')"><i class="fa fa-ellipsis-h"></i></button><div id="comment-menu-' + data.comment_id + '" class="menu-popup"><button class="start-edit-btn menu-item-btn" data-comment-id="' + data.comment_id + '" data-original-text="' + escapeHtml(data.comment_text) + '"><i class="fa fa-edit"></i> Edit</button><button class="menu-item-btn" onclick="deleteComment(' + data.comment_id + ')"><i class="fa fa-trash"></i> Delete</button></div></div>';
    }
    return '<div class="comment" id="comment-' + data.comment_id + '" style="position:relative;' + indentStyle + bgStyle + '">' +
        '<img src="../' + data.avatar + '" alt="" class="user-avatar" style="width:' + avatarSize + ';height:' + avatarSize + ';">' +
        '<div class="comment-content" style="flex:1;"><div class="comment-header"><span class="username">@' + data.username + '</span><span class="time">' + data.time_ago + '</span>' + menuHtml + '</div>' +
        '<p class="comment-text">' + data.comment_text + '</p>' +
        '<div class="actions"><button class="comment-action-btn" onclick="likeComment(' + data.comment_id + ', this)"><i class="fa fa-thumbs-up"></i> ' + formatCountSimple(likes) + '</button><button class="comment-action-btn"><i class="fa fa-thumbs-down"></i></button><button class="comment-action-btn" onclick="toggleReply(' + data.comment_id + ')">Reply</button></div>' +
        '<div class="reply-box" id="reply-box-' + data.comment_id + '" style="display:none;margin-top:15px;"><form class="reply-form" onsubmit="event.preventDefault(); submitReply(' + data.comment_id + ', this);"><img src="../' + (window.currentAvatar || 'uploads/profiles/default.png') + '" class="user-avatar" style="width:34px;height:34px;"><div class="reply-input-area" style="flex:1;"><input type="hidden" name="csrf_token" value="' + (window.currentCsrf || '') + '"><input type="hidden" name="video_id" value="' + (window.currentVideoId || '') + '"><input type="hidden" name="parent_id" value="' + data.comment_id + '"><input type="text" name="comment_text" class="reply-input" placeholder="Add a reply..." required><div class="reply-actions"><button type="button" class="cancel-btn" onclick="toggleReply(' + data.comment_id + ')">Cancel</button><button type="submit" class="comment-btn">Reply</button></div></div></form></div>' +
        '<div class="reply-list replies-container"></div></div></div>';
}

function updateCommentsCount(delta) {
    var el = document.querySelector('.comments-count');
    if (!el) return;
    var m = el.textContent.trim().match(/(\d+)/);
    if (m) el.textContent = parseInt(m[1], 10) + delta;
}

function toggleReply(commentId) {
    var box = document.getElementById('reply-box-' + commentId);
    if (box) {
        box.style.display = box.style.display === 'none' ? 'block' : 'none';
        if (box.style.display === 'block') {
            var input = box.querySelector('input[type="text"]');
            if (input) setTimeout(function() { input.focus(); }, 100);
        }
    }
}

function toggleCommentMenu(commentId) {
    document.querySelectorAll('[id^="comment-menu-"]').forEach(function(m) {
        if (m.id !== 'comment-menu-' + commentId) m.style.display = 'none';
    });
    var menu = document.getElementById('comment-menu-' + commentId);
    if (menu) menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}

function startEditComment(commentId, originalText) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    var el = document.getElementById('comment-' + commentId);
    if (!el) return;
    var textEl = el.querySelector('.comment-text');
    if (!textEl) return;
    var menu = document.getElementById('comment-menu-' + commentId);
    if (menu) menu.style.display = 'none';
    textEl.innerHTML = '<textarea style="width:100%;background:#1a1a1a;border:1px solid #3f3f3f;border-radius:8px;padding:8px;color:#f1f1f1;font-size:.85rem;resize:vertical;min-height:60px;" class="edit-textarea">' + originalText + '</textarea><div style="display:flex;justify-content:flex-end;gap:8px;margin-top:8px;"><button type="button" class="cancel-edit-btn" onclick="cancelEditComment(' + commentId + ',\'' + escapeHtml(originalText).replace(/'/g, "\\'") + '\')" style="background:transparent;border:none;color:#f1f1f1;padding:8px 16px;border-radius:18px;cursor:pointer;">Cancel</button><button type="button" class="save-edit-btn" onclick="saveEditComment(' + commentId + ')" style="background:#3ea6ff;color:#0f0f0f;border:none;padding:8px 16px;border-radius:18px;font-weight:500;cursor:pointer;">Save</button></div>';
    var ta = textEl.querySelector('.edit-textarea');
    if (ta) ta.focus();
}

function cancelEditComment(commentId, originalText) {
    var el = document.getElementById('comment-' + commentId);
    if (el) { var t = el.querySelector('.comment-text'); if (t) t.textContent = originalText; }
}

function saveEditComment(commentId) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    var el = document.getElementById('comment-' + commentId);
    if (!el) return;
    var ta = el.querySelector('.edit-textarea');
    if (!ta) return;
    var newText = ta.value.trim();
    if (!newText) return;
    fetch(buildAjaxUrl('edit_comment.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'comment_id=' + encodeURIComponent(commentId) + '&comment_text=' + encodeURIComponent(newText) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    }).then(function(r) { return r.json(); }).then(function(data) {
        if (data.status === 'ok') { var t = el.querySelector('.comment-text'); if (t) t.textContent = newText; }
    });
}

var commentToDelete = null;
function deleteComment(commentId) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    commentToDelete = commentId;
    var modal = document.getElementById('deleteConfirmModal');
    if (modal) { modal.style.display = 'flex'; modal.classList.add('open'); }
}
function confirmDeleteComment() {
    if (!commentToDelete) return;
    fetch(buildAjaxUrl('delete_comment.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'comment_id=' + encodeURIComponent(commentToDelete) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    }).then(function(r) { return r.json(); }).then(function(data) {
        if (data.status === 'ok') location.reload();
    }).finally(function() { closeDeleteModal(); });
}
function closeDeleteModal() {
    var modal = document.getElementById('deleteConfirmModal');
    if (modal) { modal.style.display = 'none'; modal.classList.remove('open'); }
    commentToDelete = null;
}

function submitReply(commentId, form) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    var input = form.querySelector('[name="comment_text"]');
    var text = input ? input.value.trim() : '';
    if (!text) return;
    var submitBtn = form.querySelector('button[type="submit"]');
    var origText = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Replying...'; }

    fetch(buildAjaxUrl('comment.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(new FormData(form)).toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'ok') { appendReply(data); toggleReply(commentId); if (input) input.value = ''; }
        else { alert(data.message || 'Error posting reply'); }
    })
    .catch(function() { alert('Error posting reply.'); })
    .finally(function() { if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = origText; } });
}

function likeComment(commentId, btn) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
    fetch(buildAjaxUrl('like_comment.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'comment_id=' + encodeURIComponent(commentId) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    }).then(function(r) { return r.json(); }).then(function(data) {
        if (data.status === 'liked' || data.status === 'unliked') {
            btn.classList.toggle('liked', data.status === 'liked');
            btn.innerHTML = '<i class="fa fa-thumbs-up"></i> ' + formatCountSimple(data.count);
        }
    }).finally(function() { btn.disabled = false; });
}

function dislikeComment(commentId, btn) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
    fetch(buildAjaxUrl('dislike_comment.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'comment_id=' + encodeURIComponent(commentId) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    }).then(function(r) { return r.json(); }).then(function(data) {
        if (data.status === 'disliked' || data.status === 'undisliked') {
            btn.classList.toggle('disliked', data.status === 'disliked');
            btn.innerHTML = '<i class="fa fa-thumbs-down"></i> ' + formatCountSimple(data.count);
        }
    }).finally(function() { btn.disabled = false; });
}

function toggleMoreMenu() {
    var menu = document.getElementById('moreMenu');
    if (menu) menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}

function reportVideo(videoId, reportedUserId) {
    if (!window.isLoggedIn) { showLoginPrompt(); return; }
    var reason = prompt('Please enter the reason for reporting:');
    if (reason === null) return;
    fetch(buildAjaxUrl('report.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'video_id=' + encodeURIComponent(videoId) + '&reported_user_id=' + encodeURIComponent(reportedUserId) + '&reason=' + encodeURIComponent(reason) + '&csrf_token=' + encodeURIComponent(getCsrfToken())
    }).then(function(r) { return r.json(); }).then(function(data) {
        alert(data.status === 'ok' ? 'Thank you for your report!' : (data.message || 'An error occurred.'));
    });
}

// ── Refresh comments (throttled to 30s) ────────────────────
function refreshComments() {
    if (!window.currentVideoId) return;
    fetch(buildAjaxUrl('fetch_comments.php') + '?video_id=' + encodeURIComponent(window.currentVideoId))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status === 'ok') {
                document.querySelectorAll('.comments-count').forEach(function(el) { el.textContent = data.count; });
                var tc = document.getElementById('totalCommentsCount');
                if (tc) tc.textContent = data.count;
            }
        }).catch(function() {});
}

// ── Skeleton loading for images ─────────────────────────────
function initMediaSkeletons() {
    document.querySelectorAll('.video-card .video-thumb img, .featured-card .featured-thumb img').forEach(function(img) {
        var card = img.closest('.video-card, .featured-card');
        if (!card) return;
        if (img.complete && img.naturalWidth > 0) { card.classList.remove('skeleton'); return; }
        card.classList.add('skeleton');
        function done() { card.classList.remove('skeleton'); img.removeEventListener('load', done); img.removeEventListener('error', done); }
        img.addEventListener('load', done);
        img.addEventListener('error', done);
        setTimeout(done, 3000);
    });
}

// ── Hover-to-play video (throttled) ─────────────────────────
function initHoverPlay() {
    document.querySelectorAll('.video-thumb, .featured-thumb').forEach(function(thumb) {
        var video = thumb.querySelector('video');
        var img = thumb.querySelector('img');
        if (!video || !img) return;
        thumb.addEventListener('mouseenter', function() {
            if (video.dataset.src && !video.querySelector('source').src) {
                video.querySelector('source').src = video.dataset.src;
                video.load();
            }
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

// ── INFINITE SCROLL – YouTube-style with debounce + max pages ─
function initInfiniteScroll() {
    var sentinel = document.getElementById('scroll-sentinel');
    if (!sentinel) return;

    var section = sentinel.closest('section');
    var grid = section ? (section.querySelector('.video-grid') || section.querySelector('.row')) : null;
    if (!grid) return;

    var page = 2;
    var loading = false;
    var done = false;
    var maxPages = 20;  // Prevent infinite loading
    var retryCount = 0;
    var maxRetries = 3;

    var spinner = document.createElement('div');
    spinner.className = 'infinite-spinner';
    spinner.style.cssText = 'display:none;width:100%;text-align:center;padding:18px 0;';
    spinner.innerHTML = '<i class="fa fa-spinner fa-spin fa-2x"></i>';
    grid.parentNode.appendChild(spinner);

    function loadMore() {
        if (loading || done || page > maxPages) return;
        loading = true;
        spinner.style.display = 'block';

        var params = new URLSearchParams(window.location.search);
        params.set('page', page);
        params.set('ajax', '1');
        var url = window.location.pathname + '?' + params.toString();

        fetch(url)
            .then(function(r) { return r.text(); })
            .then(function(html) {
                var trimmed = html.trim();
                if (!trimmed) {
                    done = true;
                    observer.disconnect();
                    spinner.style.display = 'none';
                    return;
                }
                var wrapper = document.createElement('div');
                wrapper.innerHTML = html;
                var cards = wrapper.querySelectorAll('.video-card');
                if (cards.length === 0) {
                    done = true;
                    observer.disconnect();
                } else {
                    cards.forEach(function(card) { grid.appendChild(card); });
                    page++;
                    retryCount = 0;
                    // Init skeleton + hover on new cards
                    initMediaSkeletons();
                    initHoverPlay();
                }
            })
            .catch(function() {
                retryCount++;
                if (retryCount >= maxRetries) { done = true; observer.disconnect(); }
            })
            .finally(function() {
                loading = false;
                spinner.style.display = 'none';
            });
    }

    var observer = new IntersectionObserver(throttle(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting && !loading && !done) loadMore();
        });
    }, 200), { rootMargin: '400px' });

    observer.observe(sentinel);
}

// ── Auto-refresh comments every 30s (throttled) ─────────────
var _commentRefreshInterval = null;
function startCommentAutoRefresh() {
    if (window.currentVideoId && !_commentRefreshInterval) {
        _commentRefreshInterval = setInterval(refreshComments, 30000);
    }
}

// ── DOMContentLoaded – Initialize everything ────────────────
document.addEventListener('DOMContentLoaded', function() {
    // Theme
    document.documentElement.setAttribute('data-theme', 'dark');
    var icon = document.getElementById('themeIcon');
    if (icon) icon.className = 'fa fa-sun';

    // Loading screen
    var ls = document.getElementById('loadingScreen');
    if (ls) ls.classList.add('hidden');

    // Init UI
    initMediaSkeletons();
    initHoverPlay();
    initInfiniteScroll();
    startCommentAutoRefresh();

    // Modal overlays
    var loginModal = document.getElementById('loginModal');
    if (loginModal) {
        loginModal.addEventListener('click', function(e) {
            if (e.target === loginModal) loginModal.classList.remove('open');
        });
    }

    var deleteModal = document.getElementById('deleteConfirmModal');
    if (deleteModal) {
        deleteModal.addEventListener('click', function(e) {
            if (e.target === deleteModal) closeDeleteModal();
        });
    }
    var cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    if (cancelDeleteBtn) cancelDeleteBtn.addEventListener('click', closeDeleteModal);
    var confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    if (confirmDeleteBtn) confirmDeleteBtn.addEventListener('click', confirmDeleteComment);

    // Event delegation for edit/delete
    document.addEventListener('click', function(e) {
        var editBtn = e.target.closest('.start-edit-btn');
        if (editBtn) {
            startEditComment(editBtn.getAttribute('data-comment-id'), editBtn.getAttribute('data-original-text'));
        }
    });

    // Keyboard: Enter/Space on signin pill
    document.body.addEventListener('keydown', function(e) {
        var active = document.activeElement;
        if (active && active.classList && active.classList.contains('signin-pill')) {
            if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); active.click(); }
        }
    });

    // Visibility API: pause video when tab hidden (saves bandwidth)
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            document.querySelectorAll('video.active').forEach(function(v) { v.pause(); });
        }
    });
});
