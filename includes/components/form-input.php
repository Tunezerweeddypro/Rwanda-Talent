<?php
/**
 * Premium Form Input Component
 * Reusable text input with floating label and icon support
 */

function renderFormInput($options = []) {
    $defaults = [
        'name' => '',
        'type' => 'text',
        'id' => '',
        'value' => '',
        'placeholder' => '',
        'label' => '',
        'required' => false,
        'icon' => '',
        'iconPosition' => 'left',
        'helper' => '',
        'error' => '',
        'disabled' => false,
        'autocomplete' => '',
        'class' => '',
        'attributes' => []
    ];
    
    $options = array_merge($defaults, $options);
    
    if (empty($options['id'])) {
        $options['id'] = 'input_' . $options['name'];
    }
    
    $requiredAttr = $options['required'] ? 'required' : '';
    $disabledAttr = $options['disabled'] ? 'disabled' : '';
    $autocompleteAttr = $options['autocomplete'] ? 'autocomplete="' . $options['autocomplete'] . '"' : '';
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
        
        <?php if ($options['icon']): ?>
            <div class="premium-input-wrapper">
                <?php if ($options['iconPosition'] === 'left'): ?>
                    <i class="premium-input-icon fa fa-<?php echo $options['icon']; ?>"></i>
                <?php endif; ?>
                
                <input 
                    type="<?php echo $options['type']; ?>"
                    id="<?php echo $options['id']; ?>"
                    name="<?php echo $options['name']; ?>"
                    value="<?php echo htmlspecialchars($options['value']); ?>"
                    placeholder="<?php echo htmlspecialchars($options['placeholder']); ?>"
                    class="premium-form-input <?php echo $options['class']; ?>"
                    <?php echo $requiredAttr; ?>
                    <?php echo $disabledAttr; ?>
                    <?php echo $autocompleteAttr; ?>
                    <?php echo $attributes; ?>
                    aria-invalid="<?php echo $options['error'] ? 'true' : 'false'; ?>"
                >
                
                <?php if ($options['iconPosition'] === 'right'): ?>
                    <i class="premium-input-icon fa fa-<?php echo $options['icon']; ?>"></i>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <input 
                type="<?php echo $options['type']; ?>"
                id="<?php echo $options['id']; ?>"
                name="<?php echo $options['name']; ?>"
                value="<?php echo htmlspecialchars($options['value']); ?>"
                placeholder="<?php echo htmlspecialchars($options['placeholder']); ?>"
                class="premium-form-input <?php echo $options['class']; ?>"
                <?php echo $requiredAttr; ?>
                <?php echo $disabledAttr; ?>
                <?php echo $autocompleteAttr; ?>
                <?php echo $attributes; ?>
                aria-invalid="<?php echo $options['error'] ? 'true' : 'false'; ?>"
            >
        <?php endif; ?>
        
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
