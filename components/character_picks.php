<?php
/*
 * Expertise, traits, advantages and disadvantages, plus the XP counter for players.
 * Included by characters/create_v3.php and characters/edit.php, which set:
 *   $mode      'full', 'player' or null, see editMode()
 *   $creating  bool
 *   $version   character version
 *   $catalog, $sheet, $facts  see classes/character_rules.php, $sheet is what the character has now
 *   $checked   like $sheet, ids to check in addition to what the character has
 *   $unusedXp  XP left before the changes in the form
 */
$sections = ['traits' => 'Traits', 'advs' => 'Advantages', 'disadvs' => 'Disadvantages'];
$fieldsets = [];
if ($version > 2) {
  foreach ($catalog['expertise'] as $id => $item) {
    $fieldsets[$item['group'] . ' Expertise'][$id] = ['expertise', $item];
  }
}
foreach ($sections as $key => $legend) {
  foreach ($catalog[$key] as $id => $item) {
    $fieldsets[$legend][$id] = [$key, $item];
  }
}

foreach ($fieldsets as $legend => $items) {
  $items = array_filter($items, function ($entry, $id) use ($mode, $creating, $version, $sheet, $facts) {
    [$key, $item] = $entry;
    return in_array($id, $sheet[$key])
      || ($item['version'] >= $version && ($mode !== 'player' || itemError($key, $item, $creating, $facts) === null));
  }, ARRAY_FILTER_USE_BOTH);
  if (!$items) {
    continue;
  }
  ?>
  <fieldset class="form--inline grid grid--small grid--leftalign">
    <legend><?php echo htmlspecialchars($legend); ?></legend>
    <?php foreach ($items as $id => [$key, $item]) {
      $owned = in_array($id, $sheet[$key]);
      $requirements = $key === 'expertise' ? [] : array_filter(traitRules($item['name']) ?? [], fn($r) => $r[0] !== '@');
      ?>
      <label for="<?php echo "{$key}_{$id}"; ?>" title="<?php echo htmlspecialchars(implode(', ', str_replace(['!', '|'], ['not ', ' or '], $requirements))); ?>">
        <input
          type="checkbox"
          id="<?php echo "{$key}_{$id}"; ?>"
          name="<?php echo "{$key}[{$id}]"; ?>"
          data-cost="<?php echo (int) $item['cost']; ?>"
          <?php echo $owned || in_array($id, $checked[$key]) ? 'checked' : ''; ?>
          <?php echo $owned && $mode === 'player' ? 'disabled' : ''; ?>
        >
        <?php echo htmlspecialchars($item['name']) . ($key === 'traits' ? '' : ' (' . (int) $item['cost'] . ')'); ?>
      </label>
    <?php } ?>
  </fieldset>
<?php }

if ($mode === 'player') { ?>
  <output class="xp-counter" id="xp-counter"></output>
  <script>
    // Only a guide, the server decides. Level inputs carry data-base, their level before the changes.
    (function () {
      const output = document.getElementById('xp-counter');
      const form = output.closest('form');
      const creating = <?php echo json_encode($creating); ?>;
      const cost = (type, level) => type === 'skill' ? level * (level + 1) / 2 : level * <?php echo LEVEL_XP; ?>;
      const level = (input) => input.value === '' ? Number(input.dataset.base) : Number(input.value);
      function update() {
        let left = <?php echo (int) $unusedXp; ?>;
        let attributes = 0;
        form.querySelectorAll('input[data-level]').forEach((input) => {
          const type = input.dataset.level;
          if (creating && type === 'attribute') {
            attributes += level(input);
          } else {
            left -= cost(type, level(input)) - cost(type, Number(input.dataset.base));
          }
        });
        form.querySelectorAll('input[data-cost]:checked:not(:disabled)').forEach((input) => {
          left -= Number(input.dataset.cost);
        });
        output.textContent = `XP left: ${left}`
          + (creating ? `, attribute points: ${attributes} of <?php echo CREATE_ATTRIBUTE_POINTS; ?>` : '');
      }
      form.addEventListener('input', update);
      update();
    })();
  </script>
<?php } ?>
