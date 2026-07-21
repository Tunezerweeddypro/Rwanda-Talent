<?php
/**
 * Premium Form Checkbox Component
 * Reusable checkbox with label
 */

function renderFormCheckbox($options = []) {
    $defaults = [
        'name' => '',
        'id' => '',
        'value' => '1',
        'checked' => false,
        'label' => '',
        'required' => false,
        'helper' => '',
        'error' => '',
        'disabled' => false,
        'class' => '',
        'attributes' => []
    ];
    
    $options = array_merge($defaults, $options);
    
    if (empty($options['id'])) {
        $options['id'] = 'checkbox_' . $options['name'];
    }
    
    $checkedAttr = $options['checked'] ? 'checked' : '';
    $requiredAttr = $options['required'] ? 'required' : '';
    $disabledAttr = $options['disabled'] ? 'disabled' : '';
    $errorClass = $options['error'] ? 'error' : '';
    
    $attributes = '';
    foreach ($options['attributes'] as $key => $value) {
        $attributes .= $key . '="' . htmlspecialchars($value) . '" ';
    }
    
    ob_start();
    ?>
    <div class="premium-form-group <?php echo $errorClass; ?>">
        <label class="premium-form-checkbox">
            <input 
                type="checkbox"
                id="<?php echo $options['id']; ?>"
                name="<?php echo $options['name']; ?>"
                value="<?php echo htmlspecialchars($options['value']); ?>"
                class="premium-checkbox-input <?php echo $options['class']; ?>"
                <?php echo $checkedAttr; ?>
                <?php echo $requiredAttr; ?>
                <?php echo $disabledAttr; ?>
                <?php echo $attributes; ?>
                aria-invalid="<?php echo $options['error'] ? 'true' : 'false'; ?>"
            >
            <span class="premium-checkbox-label">
                <?php echo $options['label']; ?>
            </span>
        </label>
        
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
