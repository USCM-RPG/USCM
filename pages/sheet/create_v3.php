<?php
/*
 * Character sheet as an A4 HTML page. The browser's print dialog makes the PDF.
 */
require_once("common.php");

function skillbonus($skill) {
  $sometimes = $skill['bonus_sometimes'] != 0 ? array($skill['bonus_sometimes']) : array();
  return format_bonus($skill['bonus_always'], $sometimes);
}

$expertise = array('weapons' => array(), 'terrain' => array(), 'languages' => array(), 'other' => array());
$groups = array(6 => 'weapons', 7 => 'terrain', 14 => 'languages');
foreach ( $characterController->getExpertiseNotOnSkills($character) as $exp ) {
  $expertise[$groups[$exp->getExpertiseGroupId()] ?? 'other'][] = $exp;
}

$skillgroups = array(
  $character->getWeaponSkills(),
  $character->getPhysicalSkills(),
  $character->getVehiclesSkills(),
  array_merge($character->getTechnicalSkills(), $character->getMilitarySkills(), $character->getOtherSkills()),
  $character->getExpertSkills(),
);
$hasskillbonus = false;
foreach ( $skillgroups as $group ) {
  foreach ( $group as $skill ) {
    $hasskillbonus = $hasskillbonus || skillbonus($skill) !== '';
  }
}

$missions = $character->getMissionsShort();
$health = $character->getHealthPoints();
?>
<?php require("page_start.php"); ?>

    <table>
      <tr><th><h2>Attributes</h2></th><th><h2>Level</h2></th></tr>
      <?php foreach ( $characterController->characterattributes($characterId) as $attributeid => $attribute ) {
        $bonus = $bonuses->attributeBonus("modifier_basic_value", $attributeid); ?>
      <tr>
        <td><?php echo e($attribute['attribute_name']); ?></td>
        <td><?php echo e($attribute['value']); ?> <?php echo e(format_bonus($bonus['always'], $bonus['sometimes'])); ?></td>
      </tr>
      <?php } ?>
    </table>
  </div>

  <div class="middle">
    <h2>Weapons</h2>
    <div class="textbox" style="--lines: 4"><?php echo names($expertise['weapons']); ?></div>
    <h2>Other Expertise</h2>
    <div class="textbox" style="--lines: 4"><?php echo names($expertise['other']); ?></div>
    <h2>Language</h2>
    <div class="textbox"><?php echo names($expertise['languages']); ?></div>
    <h2>Terrain</h2>
    <div class="textbox" style="--lines: 2"><?php echo names($expertise['terrain']); ?></div>
  </div>

  <div class="points">
    <table>
      <tr><td>Health:</td><td><?php echo boxes($health, 'big'); ?><img class="healtheffects" src="../../assets/images/sheet/healtheffects.svg" alt=""></td></tr>
      <tr><td>Leadership:</td><td><?php echo boxes($character->getLeadership()); ?></td></tr>
      <tr><td>Stunts:</td><td><?php echo e($character->getCoolPoints()); ?></td></tr>
      <tr><td>Stress:</td><td><?php echo boxes($character->getFearLimit()); ?></td></tr>
      <tr><td>Psycho:</td><td><?php echo boxes($character->getPsychoLimit(), '', $character->getPsychoPoints()); ?></td></tr>
      <tr><td>Experience:</td><td><?php echo e($character->getUnusedXp()); ?></td></tr>
    </table>
    <table>
      <?php if ($character->getShipClassRating() > 0) { ?>
      <tr><td>Ship Class Rating:</td><td><?php echo e($character->getShipClassRating()); ?></td><td></td></tr>
      <?php } ?>
      <tr><td>Carry Capacity:</td><td><?php echo e($character->getCarryCapacity()); ?></td>
        <td><?php $b = $bonuses->carryCapacity(); echo e(format_bonus($b['always'], $b['sometimes'])); ?></td></tr>
      <tr><td>Combat Load:</td><td><?php echo e($character->getCombatLoad()); ?></td>
        <td><?php $b = $bonuses->combatLoad(); echo e(format_bonus($b['always'], $b['sometimes'])); ?></td></tr>
      <tr><td>Unarmed damage:</td><td><?php echo e($character->getUnarmedDamage()); ?></td>
        <td><?php echo $character->getUnarmedDamageBonus() > 0 ? '+' . e($character->getUnarmedDamageBonus()) : ''; ?></td></tr>
      <tr><td>Risk:</td><td colspan="2"><?php echo boxes(5); ?></td></tr>
    </table>
  </div>

  <div class="bottom">
    <div>
      <h2>Missions</h2>
      <?php if ($character->getExtraSims() > 0 || $character->getExtraMissions() > 0) { ?>
        <div>Simulated: <?php echo e($character->getExtraSims()); ?></div>
        <div>Combat: <?php echo e($character->getExtraMissions() + count($missions)); ?></div>
        <div class="gap"></div>
      <?php } ?>
      <?php foreach ( $missions as $mission ) { ?>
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
      <div class="gap"></div>
      <?php foreach ( $character->getPsychoDisadvantagesAll() as $dis ) { ?>
        <div><?php echo e($dis->getName()); ?></div>
      <?php } ?>
    </div>
  </div>

  <div class="skills">
    <div class="site">www.uscm.se</div>
    <table>
      <tr><th><h2>Skills</h2></th><th><h2>Level</h2></th><th><h2><?php echo $hasskillbonus ? 'Bonus' : ''; ?></h2></th></tr>
      <?php foreach ( $skillgroups as $i => $group ) {
        if ($i > 0) { ?><tr class="gap"><td colspan="3"></td></tr><?php }
        foreach ( $group as $skill ) {
        
        // Only print skills with value 1 or higher
          if ($skill['value'] < 1) {
            continue;
          }
          $skillexpertise = $characterController->getExpertiseOnSkill($character, $skill['id']); ?>
      <tr>
        <td><?php echo e($skill['name']); ?></td>
        <td><?php echo e($skill['value']); ?></td>
        <td><?php echo e(skillbonus($skill)); ?></td>
      </tr>
      <?php if ($skillexpertise) { ?>
      <tr class="exp"><td colspan="3"><div class="textbox"><?php echo names($skillexpertise); ?></div></td></tr>
      <?php } } } ?>
    </table>
  </div>
<?php require("page_end.php"); ?>
