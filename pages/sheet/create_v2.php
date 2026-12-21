<?php
/*
 * Character sheet as an A4 HTML page. The browser's print dialog makes the PDF.
 */
require_once("common.php");

function bonustext($bonusarray) {
  return e(format_bonus($bonusarray['always'], $bonusarray['sometimes']));
}

function skillbonus($skill) {
  $sometimes = is_array($skill['bonus_sometimes']) ? $skill['bonus_sometimes'] : array();
  return e(format_bonus($skill['bonus_always'], $sometimes));
}

// 10 boxes: white up to the value, light grey for situational bonus, dark grey after
function shadedboxes($value, $bonusarray) {
  $sometimes = is_array($bonusarray['sometimes']) ? array_sum($bonusarray['sometimes']) : 0;
  $white = min($value, $value + $sometimes);
  $light = max($value, $value + $sometimes);
  $html = '';
  for ($i = 1; $i <= 10; $i++) {
    $html .= '<span class="box' . ($i > $light ? ' dark' : ($i > $white ? ' light' : '')) . '"></span>';
  }
  return $html;
}

$awarenessbonus = $bonuses->pointAndLimitBonus("awareness");
$leadershipbonus = $bonuses->pointAndLimitBonus("leadership");

$skillgroups = array(
  $character->getWeaponSkills(),
  $character->getPhysicalSkills(),
  $character->getVehiclesSkills(),
  array_merge($character->getTechnicalSkills(), $character->getMilitarySkills(), $character->getOtherSkills()),
);
?>
<?php require("page_start.php"); ?>

    <table>
      <tr><th><h2>Attributes</h2></th><th><h2>Level</h2></th><th><h2>Bonus</h2></th></tr>
      <?php foreach ( $characterController->characterattributes($characterId) as $attributeid => $attribute ) { ?>
      <tr>
        <td><?php echo e($attribute['attribute_name']); ?></td>
        <td><?php echo e($attribute['value']); ?> <?php echo bonustext($bonuses->attributeBonus("modifier_basic_value", $attributeid)); ?></td>
        <td><?php echo bonustext($bonuses->attributeBonus("modifier_dice_value", $attributeid)); ?></td>
      </tr>
      <?php } ?>
    </table>
  </div>

  <div class="middle">
    <div class="certificates">
      <h2>Certificates</h2>
      <?php foreach ( $character->getCertificates() as $certificate ) { ?>
        <div><?php echo e($certificate['name']); ?></div>
      <?php } ?>
    </div>
    <h2>Commendations</h2>
    <?php foreach ( $character->getMedals() as $medal ) { ?>
      <div><?php echo e($medal->getShortName()); ?> (<?php echo e($medal->getGlory()); ?>)</div>
    <?php } ?>
  </div>

  <div class="points">
    <table>
      <tr><td colspan="3"><h2>Points</h2></td></tr>
      <tr><td>Experience:</td><td colspan="2"><?php echo e($character->getUnusedXp()); ?></td></tr>
      <tr><td>Cool Points:</td><td colspan="2"><?php echo e($character->getCoolPoints()); ?></td></tr>
      <tr><td>Awareness:</td><td colspan="2"><?php echo shadedboxes($character->getAwareness() + $awarenessbonus['always'], $awarenessbonus); ?></td></tr>
      <tr><td>Leadership:</td><td colspan="2"><?php echo shadedboxes($character->getLeadership(), $leadershipbonus); ?></td></tr>
      <tr><td>Psycho:</td><td><?php echo e($character->getPsychoPoints()); ?></td><td><?php echo bonustext($bonuses->psychoPoints()); ?></td></tr>
      <tr><td>Fear:</td><td><?php echo e($character->getFearPoints()); ?></td><td><?php echo bonustext($bonuses->fearPoints()); ?></td></tr>
      <tr><td>Exhaustion:</td><td><?php echo e($character->getExhaustionPoints()); ?></td><td><?php echo bonustext($bonuses->exhaustionPoints()); ?></td></tr>
    </table>
    <table>
      <tr><td colspan="3"><h2>&nbsp;</h2></td></tr>
      <tr><td>Carry Capacity:</td><td><?php echo e($character->getCarryCapacity()); ?></td><td><?php echo bonustext($bonuses->carryCapacity()); ?></td></tr>
      <tr><td>Combat Load:</td><td><?php echo e($character->getCombatLoad()); ?></td><td><?php echo bonustext($bonuses->combatLoad()); ?></td></tr>
      <tr class="gap"><td colspan="3"></td></tr>
      <tr class="gap"><td colspan="3"></td></tr>
      <tr><td>Psycho Limit:</td><td><?php echo e($character->getPsychoLimit()); ?></td><td><?php echo bonustext($bonuses->psychoLimit()); ?></td></tr>
      <tr><td>Fear Limit:</td><td><?php echo e($character->getFearLimit()); ?></td><td><?php echo bonustext($bonuses->fearLimit()); ?></td></tr>
      <tr><td>Exhaustion Limit:</td><td><?php echo e($character->getExhaustionLimit()); ?></td><td><?php echo bonustext($bonuses->exhaustionLimit()); ?></td></tr>
    </table>
  </div>

  <div class="bottom">
    <div>
      <h2>Missions</h2>
      <?php foreach ( $character->getMissionsShort() as $mission ) { ?>
        <div><?php echo e(print_text_without_br($mission['mission_name'])); ?> <?php echo e(print_text_without_br($mission['text'])); ?></div>
      <?php } ?>
    </div>
    <div>
      <h2>Traits</h2>
      <?php foreach ( $character->getTraits() as $trait ) { ?>
        <div><?php echo e($trait['trait_name']); ?></div>
      <?php } ?>
      <h2>Advantages</h2>
      <?php foreach ( $character->getAdvantagesAll() as $adv ) { ?>
        <div><?php echo e($adv->getName()); ?></div>
      <?php } ?>
    </div>
    <div>
      <h2>Disadvantages</h2>
      <?php foreach ( $character->getDisadvantagesAll() as $dis ) { ?>
        <div><?php echo e($dis->getName()); ?></div>
      <?php } ?>
    </div>
  </div>

  <div class="skills">
    <div class="site">www.uscm.se</div>
    <table>
      <tr><th><h2>Skills</h2></th><th><h2>Level</h2></th><th><h2>Bonus</h2></th></tr>
      <?php foreach ( $skillgroups as $i => $group ) {
        if ($i > 0) { ?><tr class="gap"><td colspan="3"></td></tr><?php }
        foreach ( $group as $skill ) { ?>
      <tr>
        <td><?php echo e($skill['name']); ?></td>
        <td><?php echo e($skill['value']); ?></td>
        <td><?php echo skillbonus($skill); ?></td>
      </tr>
      <?php } } ?>
      <tr class="gap"><td colspan="3"></td></tr>
      <?php foreach ( $character->getLanguagesSkills() as $skill ) { ?>
      <tr><td><?php echo e($skill['name']); ?></td><td><?php echo e($skill['value']); ?></td><td></td></tr>
      <?php } ?>
    </table>
  </div>
<?php require("page_end.php"); ?>
