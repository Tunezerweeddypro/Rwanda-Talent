document.addEventListener('DOMContentLoaded', function() {
  const uploadForm = document.getElementById('uploadForm');
  const videoFile = document.getElementById('videoFile');
  const videoZone = document.getElementById('videoZone');
  const dropContent = document.getElementById('dropContent');
  const fileSelectedContent = document.getElementById('fileSelectedContent');
  const selectedFileName = document.getElementById('selectedFileName');
  const selectedFileSize = document.getElementById('selectedFileSize');
  const titleInput = document.getElementById('videoTitle');
  const aiSuggestions = document.getElementById('aiSuggestions');
  const aiTags = document.getElementById('aiTags');
  const aiCategory = document.getElementById('aiCategory');
  const aiImproved = document.getElementById('aiImproved');
  const thumbFile = document.getElementById('thumbFile');
  const thumbUploadBtn = document.getElementById('thumbUploadBtn');
  const submitBtn = document.getElementById('submitBtn');
  const progressWrap = document.getElementById('progressWrap');
  const progressFill = document.getElementById('progressFill');
  const progressPct = document.getElementById('progressPct');
  const progressStatus = document.getElementById('progressStatus');

  function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  }

  function getCsrfToken() {
    const csrfField = document.querySelector('input[name="csrf_token"]');
    return csrfField ? csrfField.value : '';
  }

  function showFlash(type, message, duration = 4000) {
    const flashContainer = document.getElementById('flashContainer') || createFlashContainer();
    const flashDiv = document.createElement('div');
    flashDiv.className = `flash-${type} alert alert-${type === 'error' ? 'danger' : type}`;
    flashDiv.setAttribute('role', 'alert');

    const icon = document.createElement('i');
    icon.className = `fa fa-${type === 'error' ? 'exclamation-circle' : type === 'success' ? 'check-circle' : 'info-circle'} me-2`;
    icon.setAttribute('aria-hidden', 'true');

    const text = document.createElement('span');
    text.textContent = message;

    flashDiv.appendChild(icon);
    flashDiv.appendChild(text);
    flashContainer.appendChild(flashDiv);

    setTimeout(() => {
      flashDiv.style.animation = 'fadeOut 0.3s ease-out';
      setTimeout(() => flashDiv.remove(), 300);
    }, duration);
  }

  function createFlashContainer() {
    const container = document.createElement('div');
    container.id = 'flashContainer';
    container.style.cssText = 'position: fixed; top: 80px; right: 20px; z-index: 9998; max-width: 400px;';
    document.body.appendChild(container);
    return container;
  }

  function applyTag(tag) {
    const hashtags = document.querySelector('input[name="hashtags"]');
    if (!hashtags) return;
    const current = hashtags.value.trim();
    const parts = current === '' ? [] : current.split(/,\s*/).filter(Boolean);
    if (!parts.includes(tag)) parts.push(tag);
    hashtags.value = parts.join(', ');
  }

  if (videoFile) {
    videoFile.addEventListener('change', function() {
      if (this.files && this.files[0]) {
        const file = this.files[0];
        selectedFileName.textContent = file.name;
        selectedFileSize.textContent = formatFileSize(file.size);
        dropContent.classList.add('hidden');
        fileSelectedContent.classList.remove('hidden');
        videoZone.classList.add('has-file');
      }
    });
  }

  if (titleInput) {
    let suggestTimer = null;
    titleInput.addEventListener('input', function() {
      if (suggestTimer) clearTimeout(suggestTimer);
      suggestTimer = setTimeout(async function() {
        const title = titleInput.value.trim();
        const description = document.querySelector('textarea[name="description"]').value.trim();
        if (title.length === 0) {
          aiSuggestions.style.display = 'none';
          return;
        }

        const form = new FormData();
        form.append('csrf_token', getCsrfToken());
        form.append('title', title);
        form.append('description', description);

        try {
          const res = await fetch('../ajax/ai_suggest.php', { method: 'POST', body: form });
          const data = await res.json();
          if (data.success && data.data) {
            aiTags.innerHTML = '';
            if (Array.isArray(data.data.suggested_tags)) {
              data.data.suggested_tags.forEach(function(tag) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-secondary me-2 mb-2';
                button.textContent = tag;
                button.addEventListener('click', function() {
                  applyTag(tag);
                  button.classList.add('active');
                });
                aiTags.appendChild(button);
              });
            }
            aiCategory.textContent = data.data.suggested_category ? 'Suggested category: ' + data.data.suggested_category : '';
            aiImproved.innerHTML = data.data.improved_title ? 'Suggested title: <strong>' + data.data.improved_title + '</strong>' : '';
            aiSuggestions.classList.remove('hidden');
          } else {
            aiSuggestions.classList.add('hidden');
          }
        } catch (err) {
          aiSuggestions.classList.add('hidden');
        }
      }, 800);
    });
  }

  if (videoZone) {
    videoZone.addEventListener('click', function() {
      if (videoFile) {
        videoFile.click();
      }
    });

    videoZone.addEventListener('dragover', function(e) {
      e.preventDefault();
      this.classList.add('drag-over');
    });

    videoZone.addEventListener('dragleave', function() {
      this.classList.remove('drag-over');
    });

    videoZone.addEventListener('drop', function(e) {
      e.preventDefault();
      this.classList.remove('drag-over');
      if (e.dataTransfer.files && e.dataTransfer.files.length) {
        const dt = new DataTransfer();
        dt.items.add(e.dataTransfer.files[0]);
        videoFile.files = dt.files;
        videoFile.dispatchEvent(new Event('change'));
      }
    });
  }

  if (thumbUploadBtn) {
    thumbUploadBtn.addEventListener('click', function() {
      if (thumbFile) {
        thumbFile.click();
      }
    });
  }

  if (thumbFile && thumbUploadBtn) {
    thumbFile.addEventListener('change', function() {
      if (this.files && this.files[0]) {
        thumbUploadBtn.innerHTML = '<i class="fa fa-check"></i><span>Uploaded</span>';
        thumbUploadBtn.classList.add('selected');
      }
    });
  }

  if (uploadForm) {
    uploadForm.addEventListener('submit', function(e) {
      e.preventDefault();
      if (!submitBtn) return;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>Uploading...';
      progressWrap.style.display = 'block';
      progressFill.style.width = '0%';
      progressPct.textContent = '0%';
      progressStatus.textContent = 'Uploading...';

      const xhr = new XMLHttpRequest();
      const data = new FormData(this);

      xhr.upload.addEventListener('progress', function(ev) {
        if (ev.lengthComputable) {
          const p = Math.round((ev.loaded / ev.total) * 100);
          progressFill.style.width = p + '%';
          progressPct.textContent = p + '%';
          progressStatus.textContent = p < 100 ? 'Uploading...' : 'Processing...';
        }
      });

      xhr.addEventListener('load', function() {
        try {
          const res = JSON.parse(xhr.responseText);
          if (res.status === 'ok') {
            progressStatus.textContent = 'Done!';
            progressFill.style.background = '#2ecc71';
            setTimeout(function() {
              window.location.href = '../videos/watch.php?id=' + encodeURIComponent(res.video_id);
            }, 800);
          } else if (res.status === 'duplicate') {
            progressStatus.textContent = 'Duplicate video detected!';
            progressFill.style.background = '#f39c12';
            if (confirm(res.message + ' Go to existing video?')) {
              window.location.href = '../videos/watch.php?id=' + encodeURIComponent(res.video_id);
            } else {
              submitBtn.disabled = false;
              submitBtn.innerHTML = '<i class="fa fa-upload"></i>Upload Video';
              progressWrap.style.display = 'none';
            }
          } else {
            showFlash('error', res.message || 'Upload failed.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa fa-upload"></i>Upload Video';
            progressWrap.style.display = 'none';
          }
        } catch (err) {
          showFlash('error', 'Unexpected error. Please try again.');
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="fa fa-upload"></i>Upload Video';
        }
      });

      xhr.addEventListener('error', function() {
        showFlash('error', 'Network error. Please try again.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fa fa-upload"></i>Upload Video';
        progressWrap.style.display = 'none';
      });

      xhr.open('POST', 'process_upload.php');
      xhr.send(data);
    });
  }
});
