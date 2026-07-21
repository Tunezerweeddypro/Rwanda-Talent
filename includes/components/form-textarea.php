<?php
/**
 * Premium Form Textarea Component
 * Reusable textarea with label and helper text
 */

function renderFormTextarea($options = []) {
    $defaults = [
        'name' => '',
        'id' => '',
        'value' => '',
        'placeholder' => '',
        'label' => '',
        'required' => false,
        'helper' => '',
        'error' => '',
        'disabled' => false,
        'rows' => 5,
        'class' => '',
        'attributes' => []
    ];
    
    $options = array_merge($defaults, $options);
    
    if (empty($options['id'])) {
        $options['id'] = 'textarea_' . $options['name'];
    }
    
    $requiredAttr = $options['required'] ? 'required' : '';
    $disabledAttr = $options['disabled'] ? 'disabled' : '';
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
        
        <textarea 
            id="<?php echo $options['id']; ?>"
            name="<?php echo $options['name']; ?>"
            placeholder="<?php echo htmlspecialchars($options['placeholder']); ?>"
            rows="<?php echo $options['rows']; ?>"
            class="premium-form-textarea <?php echo $options['class']; ?>"
            <?php echo $requiredAttr; ?>
            <?php echo $disabledAttr; ?>
            <?php echo $attributes; ?>
            aria-invalid="<?php echo $options['error'] ? 'true' : 'false'; ?>"
        ><?php echo htmlspecialchars($options['value']); ?></textarea>
        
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
    <?php
    return ob_get_clean();
}
