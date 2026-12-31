<?php
$currentPlayer = new Player();
$characterController = new CharacterController();
$platoonController = new PlatoonController();
$playerController = new PlayerController();
$rankController = new RankController();
$user = $playerController->getCurrentUser();

$mode = $user->isAdmin() || $user->isGm() ? 'full' : ($user->getId() > 0 ? 'player' : null);

if ($mode) {
  $creating = true;
  $version = 3;
  $catalog = $characterController->getRuleCatalog();
  $sheet = emptySheet();
  $facts = [];
  $unusedXp = CREATE_XP;
  $requiredSkills = array_map('ruleKey', REQUIRED_SKILLS);
?>
  <h1 class="heading heading-h1">
    Create character
    <?php if ($_SESSION['level']>=3) { ?>
      <span class="span">
        <a href="index.php?url=player/create.php">Create player</a>
      </span>
    <?php } ?>
  </h1>

<?php
  $formId = 'create';
  include("components/form_errors.php");
  if (!$posted) {
    $checked['expertise'] = array_keys(array_filter($catalog['expertise'], fn($item) => ruleKey($item['name']) === 'environmentalsuit'));
  }
?>

<form class="form" method="post" action="actions/character.php?action=create_character">
  <div class="grid grid--1x2">
    <?php if ($mode === 'full') { ?>
    <label for="player">
      Player
      <?php
      $players = $playerController->getActivePlayers();
      ?>
      <select id="player" name="player">
        <?php foreach ($players as $player) { ?>
          <option value="<?php echo $player->getId();?>"><?php echo $player->getNameWithNickname(); ?></option>
        <?php } ?>
      </select>
    </label>

    <label for="platoon">
      Platoon
      <?php
      $platoons = $platoonController->getPlatoons(); ?>
      <select id="platoon" name="platoon">
        <?php foreach ($platoons as $platoon) { ?>
          <option value="<?php echo $platoon->getId();?>" <?php echo ($platoon->getId()==$_SESSION['platoon_id'])?("selected"):("");?> ><?php echo $platoon->getName(); ?></option>
        <?php } ?>
      </select>
    </label>
    <?php } ?>

    <label for="forname">
      Firstname
      <input type="text" id="forname" name="forname" value="<?php echo $field('', 'forname'); ?>" maxlength="45" required>
    </label>

    <label for="lastname">
      Lastname
      <input type="text" id="lastname" name="lastname" value="<?php echo $field('', 'lastname'); ?>" maxlength="45" required>
    </label>

    <label for="specialty">
      Specialty
      <select id="specialty" name="specialty">
        <?php $specialties = $characterController->getSpecialties(); ?>
        <?php foreach ($specialties as $specialty) { ?>
          <option value="<?php echo $specialty->getId();?>" <?php echo $field('', 'specialty') == $specialty->getId() ? 'selected' : ''; ?>><?php echo $specialty->getName(); ?></option>
        <?php } ?>
      </select>
    </label>

    <?php if ($mode === 'full') { ?>
    <label for="rank">
      Rank
      <select id="rank" name="rank">
        <?php $ranks = $rankController->getRanks(); ?>
        <?php foreach ($ranks as $rank) { ?>
          <option <?php echo ($rank->getId()=="1")?("selected"):("");?> value="<?php echo $rank->getId();?>" >
            <?php echo $rank->getName(); ?></option>
        <?php } ?>
      </select>
    </label>

    <label for="enlisted">
      Enlisted (format: YYYY-MM-DD)
      <input type="text" id="enlisted" name="enlisted" pattern="\d{4}-\d{2}-\d{2}" value="<?php echo date('Y-m-d'); ?>">
    </label>
    <?php } ?>

    <label for="age">
      Age
      <input type="number" id="age" name="age" min="1" max="127" value="<?php echo $field(21, 'age'); ?>" required>
    </label>

    <label for="gender">
      Gender
      <select id="gender" name="gender">
        <option value="Male">Male</option>
        <option value="Female" <?php echo $field('', 'gender') === 'Female' ? 'selected' : ''; ?>>Female</option>
      </select>
    </label>
  </div>

  <fieldset class="form--inline grid grid--small">
    <legend>Attributes</legend>
    <?php //Ta ut alla attribut
    $attributes = $characterController->getAttributes();
    foreach ($attributes as $attribute) {
      if ($mode === 'player' && isPsionics($catalog, $attribute->getId())) {
        continue;
      } ?>
      <label for="attribute_<?php echo $attribute->getId();?>">
        <?php echo $attribute->getName();?>
        <input type="number" id="attribute_<?php echo $attribute->getId();?>" name="attribute[<?php echo $attribute->getId();?>]"
          value="<?php echo $field('', 'attribute', $attribute->getId()); ?>" data-level="attribute" data-base="0"
          <?php echo $mode === 'player' ? 'min="1" max="' . MAX_LEVEL . '" required' : 'min="0" max="10"'; ?>>
      </label>
    <?php } ?>
  </fieldset>

  <fieldset class="form--inline grid grid--small">
    <legend>Points</legend>

    <?php if ($mode === 'full') { ?>
    <label for="cp">
      Stunts
      <input type="number" id="cp" name="cp" value="0" min="0">
    </label>

    <label for="fp">
      Stress
      <input type="number" id="fp" name="fp" value="0" min="0">
    </label>

    <label for="lp">
      Leadership Points
      <input type="number" id="lp" name="lp" value="0" min="0">
    </label>

    <label for="pp">
      Psycho Points
      <input type="number" id="pp" name="pp" value="0" min="0">
    </label>

    <label for="xp">
      Unused XP
      <input type="number" id="xp" name="xp" min="0">
    </label>
    <?php } ?>

    <label for="scrating">
      Ship Class Rating
      <input type="number" id="scrating" name="scrating" min="0" max="<?php echo MAX_LEVEL; ?>" value="<?php echo $field(0, 'scrating'); ?>" data-level="scrating" data-base="0">
    </label>
  </fieldset>

  <fieldset class="form--inline grid grid--small">
    <legend>Skills</legend>

    <?php //Ta ut alla skills
    $skills = $characterController->getSkillsGrouped(3);
    foreach ($skills as $skill) { ?>
      <label for="skill_<?php echo $skill->getId();?>">
        <?php echo $skill->getName();?>
        <input type="number" id="skill_<?php echo $skill->getId();?>" name="skills[<?php echo $skill->getId();?>]"
          value="<?php echo $field(in_array(ruleKey($skill->getName()), $requiredSkills) ? 1 : '', 'skills', $skill->getId()); ?>"
          min="0" max="<?php echo $mode === 'player' ? MAX_LEVEL : 10; ?>" data-level="skill" data-base="0">
      </label>

      <input type="hidden" name="optional[<?php echo $skill->getId();?>]" value="<?php echo $skill->getOptional();?>">
    <?php } ?>
  </fieldset>

  <?php include("components/character_picks.php"); ?>

  <input type="hidden" name="version" value="3">
  <input class="button" type="submit" value="Create Character">
</form>
<?php }
else {
  include("components/403.php");
}?>
