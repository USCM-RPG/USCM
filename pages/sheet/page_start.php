<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo e($character->getSurname()); ?> - Character Sheet, USCM</title>
<link rel="stylesheet" href="sheet.css?v30122026">
</head>
<body>
<div class="controls">
<button class="print" onclick="window.print()" hidden>Print / Save as PDF</button>
<?php if ($backside) { ?>
<form class="loadout-select">
  <input type="hidden" name="character_id" value="<?php echo e($characterId); ?>">
  <input type="hidden" name="backside" value="1">
  <select name="loadout" onchange="this.form.submit()" aria-label="Loadout">
    <option value="">No loadout</option>
    <?php foreach ( $loadouts as $key => $l ) {
      if (array_intersect(array('*', $character->getSpecialtyName()), $l['specialties'])) { ?>
    <option value="<?php echo $key; ?>"<?php echo $key === $loadoutKey ? ' selected' : ''; ?>><?php echo e($l['name']); ?></option>
    <?php } } ?>
  </select>
</form>
<?php } ?>
</div>
<script>
  // Not in Safari (or other Apple WebKit browsers): there the button's print saves a blank PDF, while ⌘P works
  if (navigator.vendor !== 'Apple Computer, Inc.') document.querySelector('.print').hidden = false;
</script>

<section class="page v<?php echo e($character->getVersion()); ?>">
  <div class="left">
    <img class="logo" src="../../assets/logo/uscm-blip-logo@512px.png" alt="USCM">
    <h2>Character sheet</h2>
    <table class="info">
      <tr><th>Player</th><td><?php echo e($player->getName()); ?></td></tr>
      <tr><th>Email</th><td><?php echo e($player->getEmailaddress()); ?></td></tr>
      <tr class="gap"><td colspan="2"></td></tr>
      <tr><th>Name</th><td><?php echo e($character->getName()); ?></td></tr>
      <tr><th>Rank</th><td><?php echo e($character->getRankLong()); ?></td></tr>
      <tr><th>Specialty</th><td><?php echo e($character->getSpecialtyName()); ?></td></tr>
      <tr><th>Enlisted</th><td><?php echo e($character->getEnlistedDate()); ?></td></tr>
      <tr><th>Age</th><td><?php echo e($character->getAge()); ?></td></tr>
      <tr><th>Gender</th><td><?php echo e($character->getGender()); ?></td></tr>
    </table>
