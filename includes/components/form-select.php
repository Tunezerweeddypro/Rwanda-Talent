<?php
/**
 * Premium Form Select Component
 * Reusable select dropdown with label and helper text
 */

function renderFormSelect($options = []) {
    $defaults = [
        'name' => '',
        'id' => '',
        'value' => '',
        'label' => '',
        'required' => false,
        'helper' => '',
        'error' => '',
        'disabled' => false,
        'options' => [],
        'placeholder' => 'Select an option',
        'class' => '',
        'attributes' => []
    ];
    
    $options = array_merge($defaults, $options);
    
    if (empty($options['id'])) {
        $options['id'] = 'select_' . $options['name'];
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
        
        <select 
            id="<?php echo $options['id']; ?>"
            name="<?php echo $options['name']; ?>"
            class="premium-form-select <?php echo $options['class']; ?>"
            <?php echo $requiredAttr; ?>
            <?php echo $disabledAttr; ?>
            <?php echo $attributes; ?>
            aria-invalid="<?php echo $options['error'] ? 'true' : 'false'; ?>"
        >
            <?php if ($options['placeholder']): ?>
                <option value=""><?php echo htmlspecialchars($options['placeholder']); ?></option>
            <?php endif; ?>
            
            <?php foreach ($options['options'] as $optValue => $optLabel): ?>
                <option value="<?php echo htmlspecialchars($optValue); ?>" <?php echo $optValue == $options['value'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($optLabel); ?>
                </option>
            <?php endforeach; ?>
        </select>
        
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
