</section>

<?php if ($backside) { ?>
<section class="page back">
  <?php
  // name, armour, left, top (px on a 794x1123 A4 page)
  $armor = array(
    array('Skull', 'M10 Full', 144, 36),    array('Face', 'M10 Rear', 279, 37),
    array('R Shoulder', 'M3 Full', 167, 155), array('L Shoulder', 'M3 Full', 449, 156),
    array('Chest', 'M3 Full', 150, 259),    array('Abdomen', 'M3 Full', 463, 320),
    array('Groin', 'M2 Front', 131, 352),   array('L Knee', 'M3 Front', 461, 429),
    array('R Knee', 'M3 Front', 131, 453),  array('L Shin', 'M3 Front', 461, 543),
    array('R Shin', 'M3 Front', 131, 552),
  );
  foreach ( $armor as list($name, $type, $left, $top) ) { ?>
  <table class="armor" style="left: <?php echo $left; ?>px; top: <?php echo $top; ?>px">
    <tr><td colspan="4"><?php echo $name; ?></td></tr>
    <tr><td colspan="4"><?php echo $type; ?></td></tr>
    <tr><td></td><td></td><td></td><td></td></tr>
  </table>
  <?php } ?>

  <table style="left: 547px; top: 40px">
    <tr><td>Protection</td><td>Ballistic</td><td>Sharp</td></tr>
    <tr><td>M3/M10</td><td>10</td><td>15</td></tr>
    <tr><td>M2</td><td>3</td><td>7</td></tr>
  </table>

  <table style="left: 613px; top: 157px">
    <tr><td>Hits</td><td>Protection</td></tr>
    <tr><td>1</td><td>-1</td></tr>
    <tr><td>2</td><td>-4</td></tr>
    <tr><td>3</td><td>-9</td></tr>
    <tr><td>4</td><td>-16</td></tr>
  </table>

  <img src="../../assets/images/sheet/character.svg" alt="" style="left: 268px; top: 161px; width: 183px; height: 486px">

  <?php if ($loadout) { ?><div class="loadout-name"><?php echo e($loadout['name']); ?></div><?php } ?>

  <?php foreach ( array('Combat Loadout' => array(79, 'combat'), 'Backpack' => array(410, 'backpack')) as $title => list($left, $list) ) {
    $items = $loadout ? $loadout[$list] : array(); ?>
  <table class="loadout" style="left: <?php echo $left; ?>px">
    <tr><td><?php echo $title; ?></td><td><?php echo $items ? round(array_sum(array_column(array_filter($items), 1)), 2) : ''; ?></td></tr>
    <?php for ($i = 0; $i < 13; $i++) { $item = $items[$i] ?? null; ?>
    <tr><td><?php echo $item ? e($item[0]) : ''; ?></td><td><?php echo $item ? e($item[1]) : ''; ?></td></tr>
    <?php } ?>
  </table>
  <?php } ?>
</section>
<?php } ?>
</body>
</html>
