<?php
/**
 * Premium Form File Upload Component
 * Reusable drag-and-drop file upload with preview
 */

function renderFormFileUpload($options = []) {
    $defaults = [
        'name' => '',
        'id' => '',
        'label' => '',
        'required' => false,
        'helper' => '',
        'error' => '',
        'disabled' => false,
        'accept' => '',
        'multiple' => false,
        'maxSize' => '',
        'class' => '',
        'attributes' => []
    ];
    
    $options = array_merge($defaults, $options);
    
    if (empty($options['id'])) {
        $options['id'] = 'file_' . $options['name'];
    }
    
    $requiredAttr = $options['required'] ? 'required' : '';
    $disabledAttr = $options['disabled'] ? 'disabled' : '';
    $multipleAttr = $options['multiple'] ? 'multiple' : '';
    $requiredClass = $options['required'] ? 'required' : '';
    $errorClass = $options['error'] ? 'error' : '';
    
    $attributes = '';
    foreach ($options['attributes'] as $key => $value) {
        $attributes .= $key . '="' . htmlspecialchars($value) . '" ';
    }
    
    ob_start();
    ?>
    <div class="premium-form-group <?php echo $errorClass; ?>">
        <?php if ($options['label']): ?>
            <label for="<?php echo $options['id']; ?>" class="premium-form-label <?php echo $requiredClass; ?>">
                <?php echo htmlspecialchars($options['label']); ?>
            </label>
        <?php endif; ?>
        
        <div class="premium-file-upload" id="<?php echo $options['id']; ?>_dropzone">
            <input 
                type="file"
                id="<?php echo $options['id']; ?>"
                name="<?php echo $options['name']; ?>"
                class="premium-file-input"
                <?php echo $requiredAttr; ?>
                <?php echo $disabledAttr; ?>
                <?php echo $multipleAttr; ?>
                accept="<?php echo htmlspecialchars($options['accept']); ?>"
                <?php echo $attributes; ?>
                aria-invalid="<?php echo $options['error'] ? 'true' : 'false'; ?>"
            >
            
            <div class="premium-file-upload-icon">
                <i class="fa fa-cloud-upload-alt"></i>
            </div>
            <div class="premium-file-upload-title">
                Drag and drop files here
            </div>
            <div class="premium-file-upload-subtitle">
                <?php if ($options['maxSize']): ?>
                    Maximum file size: <?php echo htmlspecialchars($options['maxSize']); ?>
                <?php endif; ?>
            </div>
            <button type="button" class="premium-file-upload-btn">
                <i class="fa fa-folder-open"></i>
                Browse Files
            </button>
        </div>
        
        <div class="premium-file-upload-preview" id="<?php echo $options['id']; ?>_preview" style="display: none;"></div>
        
        <?php if ($options['error']): ?>
            <div class="premium-form-error" role="alert">
                <?php echo htmlspecialchars($options['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($options['helper']): ?>
            <div class="premium-form-helper">
                <?php echo htmlspecialchars($options['helper']); ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    (function() {
        const dropzone = document.getElementById('<?php echo $options['id']; ?>_dropzone');
        const fileInput = document.getElementById('<?php echo $options['id']; ?>');
        const browseBtn = dropzone.querySelector('.premium-file-upload-btn');
        
        if (dropzone && fileInput && browseBtn) {
            // Click browse button
            browseBtn.addEventListener('click', function(e) {
                e.preventDefault();
                fileInput.click();
            });
            
            // Drag and drop events
            dropzone.addEventListener('dragover', function(e) {
                e.preventDefault();
                dropzone.classList.add('dragover');
            });
            
            dropzone.addEventListener('dragleave', function(e) {
                e.preventDefault();
                dropzone.classList.remove('dragover');
            });
            
            dropzone.addEventListener('drop', function(e) {
                e.preventDefault();
                dropzone.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                fileInput.files = files;
                
                // Trigger change event
                const event = new Event('change');
                fileInput.dispatchEvent(event);
            });
            
            // File selection
            fileInput.addEventListener('change', function(e) {
                const files = e.target.files;
                if (files.length > 0) {
                    // Update UI to show selected file
                    const title = dropzone.querySelector('.premium-file-upload-title');
                    title.textContent = files[0].name;
                }
            });
        }
    })();
    </script>
    <?php
    return ob_get_clean();
}
