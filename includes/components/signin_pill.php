<?php
// Reusable sign-in pill component
$id = isset($id) ? $id : 'modalSignInBtn';
$aria = isset($aria) ? $aria : 'Sign in to your account';
?>
<button id="<?php echo htmlspecialchars($id); ?>" class="signin-pill" aria-label="<?php echo htmlspecialchars($aria); ?>" type="button">
  <span class="signin-pill__icon"><i class="fa fa-user"></i></span>
  <span class="signin-pill__text">
    <span class="line1">Sign</span>
    <span class="line2">in</span>
  </span>
</button>
