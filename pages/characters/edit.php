<?php

$characterId = $_GET['character_id'];
$playerController = new PlayerController();
$platoonController = new PlatoonController();
$rankController = new RankController();
$characterController = new CharacterController();
$character = new Character($characterId);
$character = $characterController->getCharacter($characterId);
$user = $playerController->getCurrentUser();
$mode = editMode($user, $character);
$gmOnly = $mode === 'player' ? 'disabled' : '';

if ($user->getId() == $character->getPlayerId() || $user->isAdmin() || $user->isGm()) {
  $player = $character->getPlayer();
  $playerPlatoon = NULL;
    ?>
  <h1 class="heading heading-h1">
    Modify character
    <span class="span">
      <a href="index.php?url=characters/list.php&platoon=<?php echo $character->getPlatoonId(); ?>">Back</a>
    </span>
  </h1>
  <h2 class="heading heading-h2">
    <span>
      <?php echo htmlspecialchars($character->getGivenName() . " " . $character->getSurname()); ?>
    </span>
    <span class="span">
      <a href="index.php?url=characters/details.php&character_id=<?php echo $characterId; ?>">Do you want to know more?</a>
    </span>
  </h2>

  <a href="pages/sheet/create_v<?php echo $character->getVersion(); ?>.php?character_id=<?php echo $characterId; ?>" target="_blank">Generate character sheet</a> |
  <a href="pages/sheet/create_v<?php echo $character->getVersion(); ?>.php?character_id=<?php echo $characterId; ?>&backside=1" target="_blank">Generate 2-page character sheet</a>

    <?php
  $creating = false;
  $version = $character->getVersion();
  $catalog = $characterController->getRuleCatalog();
  $sheet = $characterController->getRuleSheet($character);
  $facts = $mode === 'player' ? $characterController->getRuleFacts($character) : [];
  $unusedXp = $character->getUnusedXp();
  $formId = "edit:" . $character->getId();
  include("components/form_errors.php");

	if ($mode) { ?><form class="form" method="post" action="actions/character.php?action=update_character"><?php } ?>
    <input type="hidden" name="player" value="<?php echo $player->getId(); ?>">
    <input type="hidden" name="character" value="<?php echo $characterId; ?>">

  <div class="grid grid--1x2 mt-20">
    <div>
      Player
      <div>
        <?php echo $player->getName(); ?>
      </div>
    </div>
    <label for="platoon">
      Platoon
      <?php
                $platoons = $platoonController->getPlatoons();
    ?>
                    <select id="platoon" name="platoon" <?php echo $gmOnly; ?>>
    <?php foreach ($platoons as $platoon) {
            $platoonId = $platoon->getId();
            if ($platoonId == $character->getPlatoonId()) {
              $playerPlatoon = $platoon;
            } ?>
                            <option value="<?php echo $platoonId; ?>" <?php echo ($platoonId == $character->getPlatoonId()) ? ("selected") : (""); ?> ><?php echo $platoon->getName(); ?></option>
    <?php } ?>
                    </select>
    </label>

    <label for="forname">
      Firstname
      <input type="text" id="forname" name="forname" maxlength="45" value="<?php echo $field($character->getGivenName(), 'forname'); ?>">
    </label>

    <label for="lastname">
      Lastname
      <input type="text" id="lastname" name="lastname" maxlength="45" value="<?php echo $field($character->getSurname(), 'lastname'); ?>">
    </label>

    <label for="specialty">
      Specialty
      <select id="specialty" name="specialty">
        <?php $specialties = $characterController->getSpecialties(); ?>
        <?php foreach ($specialties as $specialty) {
                      $specialtyId = $specialty->getId(); ?>
          <option <?php echo ($specialtyId == $field($character->getSpecialtyId(), 'specialty')) ? ("selected") : (""); ?> value="<?php echo $specialtyId; ?>" >
                            <?php echo $specialty->getName(); ?></option>
        <?php } ?>
      </select>
    </label>

    <label for="rank">
      Rank (bör ej ändras om karaktären har fått befordran)
      <select id="rank" name="rank" <?php echo $gmOnly; ?>>
        <?php $ranks = $rankController->getRanks(); ?>
        <?php foreach ($ranks as $rank) { ?>
          <option <?php echo ($rank->getId() == $character->getRankId()) ? ("selected") : (""); ?> value="<?php echo $rank->getId(); ?>" >
        <?php echo $rank->getName(); ?></option>
        <?php } ?>
      </select>
    </label>

    <label for="enlisted">
      Enlisted (format: YYYY-MM-DD)
      <input type="text" id="enlisted" name="enlisted" pattern="\d{4}-\d{2}-\d{2}" value="<?php echo $character->getEnlistedDate(); ?>" <?php echo $gmOnly; ?>>
    </label>

    <label for="age">
      Age
      <input type="number" id="age" name="age" value="<?php echo $field($character->getAge(), 'age'); ?>">
    </label>

    <label for="gender">
      Gender
      <select id="gender" name="gender">
        <option <?php echo ($field($character->getGender(), 'gender') == "Male") ? ("selected ") : (""); ?>value="Male">Male</option>
        <option <?php echo ($field($character->getGender(), 'gender') == "Female") ? ("selected ") : (""); ?>value="Female">Female</option>
      </select>
    </label>

    <label for="status">
      Status
      <select id="status" name="status" <?php echo $gmOnly; ?>>
          <option <?php echo ($character->getStatus() == "Active") ? ("selected ") : (""); ?>value="Active" >Active</option>
          <option <?php echo ($character->getStatus() == "PoW") ? ("selected ") : (""); ?>value="PoW">PoW</option>
          <option <?php echo ($character->getStatus() == "Retired") ? ("selected ") : (""); ?>value="Retired">Retired</option>
          <option <?php echo ($character->getStatus() == "Dead") ? ("selected ") : (""); ?>value="Dead">Dead</option>
        </select>
    </label>

    <label for="status_desc">
      Status Description
      <input type="text" id="status_desc" name="status_desc" value="<?php echo htmlspecialchars((string) $character->getStatusDescription()); ?>" size="60" <?php echo $gmOnly; ?>>
    </label>
  </div>

  <fieldset class="form--inline grid grid--small grid--leftalign">
    <legend>Encounters</legend>

    <label for="cbalien">
      <input type="checkbox" id="cbalien" name="cbalien" <?php echo ($character->getEncounterAlien()==1) ? ('checked="1"') : (""); ?> <?php echo $gmOnly; ?>>
      Alien
    </label>

    <label for="cbgrey">
      <input type="checkbox" id="cbgrey" name="cbgrey" <?php echo ($character->getEncounterGrey()==1) ? ('checked="1"') : (""); ?> <?php echo $gmOnly; ?>>
      Grey
    </label>

    <label for="cbpredator">
      <input type="checkbox" id="cbpredator" name="cbpredator" <?php echo ($character->getEncounterPredator()==1) ? ('checked="1"') : (""); ?> <?php echo $gmOnly; ?>>
      Predator
    </label>

    <label for="cbai">
      <input type="checkbox" id="cbai" name="cbai" <?php echo ($character->getEncounterAI()==1) ? ('checked="1"') : (""); ?> <?php echo $gmOnly; ?>>
      AI/Android
    </label>

    <label for="cbarachnid">
      <input type="checkbox" id="cbarachnid" name="cbarachnid" <?php echo ($character->getEncounterArachnid()==1) ? ('checked="1"') : (""); ?> <?php echo $gmOnly; ?>>
      Arachnid
    </label>
  </fieldset>

  <fieldset class="form--inline grid grid--small">
    <legend>Attributes</legend>
            <?php
            //Ta ut alla attribut
            $allattributes = $characterController->getAttributes();
            foreach ($allattributes as $attribute) {
              $attributeId = $attribute->getId();
              $level = $sheet['attributes'][$attributeId] ?? null;
              $isLimited = $mode === 'player';
                ?>
              <label for="attribute_<?php echo $attribute->getId();?>">
                <?php echo $attribute->getName();?>
                <input
                  type="number"
                  id="attribute_<?php echo $attribute->getId();?>"
                  name="attribute[<?php echo $attribute->getId();?>]"
                  min="<?php echo $isLimited ? max(1, $level) : 0; ?>"
                  max="<?php echo $isLimited ? max(MAX_LEVEL, $level) : 10; ?>"
                  value="<?php echo $field($level, 'attribute', $attributeId); ?>"
                  <?php echo $isLimited && isPsionics($catalog, $attributeId) ? 'disabled' : 'data-level="attribute" data-base="' . (int) $level . '"'; ?>
                >
              </label>
    <?php } ?>
  </fieldset>

  <fieldset class="form--inline grid grid--small">
    <legend>Points</legend>

    <label for="cp">
      Stunts
      <input type="number" id="cp" name="cp" min="0" value="<?php echo $character->getCoolPoints(); ?>" <?php echo $gmOnly; ?>>
    </label>

    <label for="fp">
      Stress
      <input type="number" id="fp" name="fp" min="0" value="<?php echo $character->getFearPoints(); ?>" <?php echo $gmOnly; ?>>
    </label>

    <label for="lp">
      Leadership Points
      <input type="number" id="lp" name="lp" min="0" value="<?php echo $character->getLeadershipPoints(); ?>" <?php echo $gmOnly; ?>>
    </label>

    <label for="pp">
      Psycho Points
      <input type="number" id="pp" name="pp" min="0" value="<?php echo $character->getPsychoPoints(); ?>" <?php echo $gmOnly; ?>>
    </label>

    <label for="xp">
      Unused XP
      <input type="number" id="xp" name="xp" min="0" value="<?php echo $character->getUnusedXp(); ?>" <?php echo $gmOnly; ?>>
    </label>

    <label for="scrating">
      Ship Class Rating
      <input type="number" id="scrating" name="scrating" min="<?php echo $mode === 'player' ? $sheet['scrating'] : 0; ?>" value="<?php echo $field($sheet['scrating'], 'scrating'); ?>" data-level="scrating" data-base="<?php echo $sheet['scrating']; ?>">
    </label>
  </fieldset>

  <fieldset class="form--inline grid grid--small">
    <legend>Skills</legend>
            <?php
            $allSkills = array();
            if ($character->getVersion() > 2) {
				$allSkills = $characterController->getSkillsGrouped($character->getVersion());
			} else {
				$allSkills = $characterController->getSkillsGrouped();
			}
            $previousGroupId = null;
            foreach($allSkills as $skill) {
              $skillId = $skill->getId();
              $level = $sheet['skills'][$skillId] ?? null;
              if ($previousGroupId != $skill->getSkillGroupId()) {
                echo "<div class='skill-category colorfont'>". $skill->getSkillGroupName() ."</div>";
              }
              $previousGroupId = $skill->getSkillGroupId();
            ?>
    <label for="skills_<?php echo $skillId; ?>">
      <?php echo $skill->getName(); ?>
                  <input
                    type="number"
                    min="<?php echo $mode === 'player' ? (int) $level : 0; ?>"
                    max="<?php echo $mode === 'player' ? max(MAX_LEVEL, $level) : 10; ?>"
                    id="skills_<?php echo $skillId; ?>"
                    name="skills[<?php echo $skillId; ?>]"
                    value="<?php echo $field($level, 'skills', $skillId); ?>"
                    data-level="skill"
                    data-base="<?php echo (int) $level; ?>"
                  >
    </label>
                  <input type="hidden" name="optional[<?php echo $skillId; ?>]" value="<?php echo $skill->getOptional(); ?>">
            <?php } ?>
  </fieldset>

<?php include("components/character_picks.php"); ?>

<?php
if ($character->getVersion() > 2) {
  $characterPsychoDisadvantageIds = array_map(fn($d) => $d->getId(), $character->getPsychoDisadvantagesAll());
?>
  <fieldset class="form--inline grid grid--small grid--leftalign">
    <legend>Psychotic Disadvantages</legend>
            <?php
            foreach ($characterController->getPsychoDisadvantages() as $disadvantage) {
              $disadvantageId = $disadvantage->getId();
                ?>
              <label for="psychodisadvs_<?php echo $disadvantageId; ?>">
                <input type="checkbox" id="psychodisadvs_<?php echo $disadvantageId; ?>" name="psychodisadvs[<?php echo $disadvantageId; ?>]" <?php echo (in_array($disadvantageId, $characterPsychoDisadvantageIds)) ? ("checked") : (""); ?> <?php echo $gmOnly; ?>>
                <?php echo $disadvantage->getName() . " (" . $disadvantage->getValue() . " PP)"; ?>
              </label>
            <?php } ?>
  </fieldset>
<?php } ?>

<?php
if ($character->getVersion() < 3) {
?>
  <fieldset class="form--inline grid grid--small grid--leftalign">
    <legend>Certificates</legend>
            <?php
            $allPlatoonCertificates = array();
            foreach ($playerPlatoon->getCertificates() as $certificate) {
              $allPlatoonCertificates[] = $certificate->getId();
            }
            $allCertificates = $characterController->getCertificates();
            $characterCertificates = $character->getCertsForCharacterWithoutReqCheck();
            $enumerate_disadv = TRUE;
            foreach ($allCertificates as $certificate) {
              $certificateId = $certificate->getId();
                ?>
              <label for="certs_<?php echo $certificateId; ?>">

                <input type="checkbox" id="certs_<?php echo $certificateId; ?>" name="certs[<?php echo $certificateId; ?>]" <?php echo (array_key_exists($certificateId, $characterCertificates)) ? ("checked ") : (""); echo (in_array($certificateId, $allPlatoonCertificates)) ? ("disabled ") : (""); ?>>
                <?php echo $certificate->getName(); ?>
              </label>
            <?php } ?>
  </fieldset>
<?php } ?>

    <?php if ($mode) { ?>
      <input class="button" type="submit" value="Modify Character">
    </form>
    <?php }
}
?>
