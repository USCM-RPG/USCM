<?php
/*
 * Shows why a character form was rejected, once.
 * Expects $formId, sets $posted to the rejected values or an empty array.
 */
$posted = [];
if (($_SESSION['character_form']['id'] ?? null) === $formId) {
  $posted = $_SESSION['character_form']['post']; ?>
  <div role="alert">
    <p>The character was not saved:</p>
    <ul>
      <?php foreach ($_SESSION['character_form']['errors'] as $error) { ?>
        <li><?php echo htmlspecialchars($error); ?></li>
      <?php } ?>
    </ul>
  </div>
  <?php
  unset($_SESSION['character_form']);
}

/** A posted scalar if there is one, otherwise the given value, escaped */
$field = function ($value, ...$path) use ($posted) {
  $post = $posted;
  foreach ($path as $key) {
    $post = is_array($post) ? ($post[$key] ?? null) : null;
  }
  return htmlspecialchars((string) (is_scalar($post) ? $post : $value));
};
$checked = [];
foreach (['expertise', 'traits', 'advs', 'disadvs'] as $key) {
  $checked[$key] = array_keys((array) ($posted[$key] ?? []));
}
