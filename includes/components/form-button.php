<?php
/**
 * Premium Form Button Component
 * Reusable button with loading state and variants
 */

function renderFormButton($options = []) {
    $defaults = [
        'type' => 'submit',
        'text' => 'Submit',
        'icon' => '',
        'variant' => 'primary', // primary, secondary, danger, success
        'size' => '', // sm, lg
        'fullWidth' => false,
        'loading' => false,
        'disabled' => false,
        'class' => '',
        'attributes' => [],
        'href' => ''
    ];
    
    $options = array_merge($defaults, $options);
    
    $variantClass = 'premium-btn-' . $options['variant'];
    $sizeClass = $options['size'] ? 'premium-btn-' . $options['size'] : '';
    $fullWidthClass = $options['fullWidth'] ? 'premium-btn-full' : '';
    $loadingClass = $options['loading'] ? 'loading' : '';
    $disabledAttr = $options['disabled'] || $options['loading'] ? 'disabled' : '';
    
    $attributes = '';
    foreach ($options['attributes'] as $key => $value) {
        $attributes .= $key . '="' . htmlspecialchars($value) . '" ';
    }
    
    $classes = implode(' ', array_filter([
        'premium-btn',
        $variantClass,
        $sizeClass,
        $fullWidthClass,
        $loadingClass,
        $options['class']
    ]));
    
    ob_start();
    
    if ($options['href']) {
        ?>
        <a 
            href="<?php echo htmlspecialchars($options['href']); ?>"
            class="<?php echo $classes; ?>"
            <?php echo $disabledAttr; ?>
            <?php echo $attributes; ?>
            role="button"
        >
            <?php if ($options['icon']): ?>
                <i class="fa fa-<?php echo $options['icon']; ?>"></i>
            <?php endif; ?>
            <span class="premium-btn-text"><?php echo htmlspecialchars($options['text']); ?></span>
        </a>
        <?php
    } else {
        ?>
        <button 
            type="<?php echo $options['type']; ?>"
            class="<?php echo $classes; ?>"
            <?php echo $disabledAttr; ?>
            <?php echo $attributes; ?>
        >
            <?php if ($options['icon']): ?>
                <i class="fa fa-<?php echo $options['icon']; ?>"></i>
            <?php endif; ?>
            <span class="premium-btn-text"><?php echo htmlspecialchars($options['text']); ?></span>
        </button>
        <?php
    }
    
    return ob_get_clean();
}
