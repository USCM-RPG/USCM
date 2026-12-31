<?php
/*
 * Run: php -d zend.assertions=1 -d assert.exception=1 tests/character_rules.php
 */
require __DIR__ . '/../classes/character_rules.php';

if (ini_get('zend.assertions') !== '1') {
  exit("Assertions are off, run with -d zend.assertions=1 -d assert.exception=1\n");
}

// Catalog with names as ids would hide type errors, so ids are numbered and looked up with ids()
$catalog = [];
$add = function ($key, $items, $group = null, $version = 3, $subgroup = null) use (&$catalog) {
  foreach ($items as $name => $cost) {
    $id = count($catalog[$key] ?? []) + 1;
    $catalog[$key][$id] = compact('name', 'cost', 'version', 'group', 'subgroup');
  }
};
$add('attributes', array_fill_keys(['Strength', 'Dexterity', 'Endurance', 'Perception', 'Psyche', 'Reaction', 'Toughness', 'Charisma', 'Psionics'], 0));
$add('skills', array_fill_keys([...REQUIRED_SKILLS, 'Colonist', 'Criminal', 'Leadership', 'Gambling'], 0));
$add('skills', ['Old skill' => 0], null, 2);
$add('expertise', ['Bayonet' => 1, 'Hand Grenade' => 3, 'M41 Pulse Rifle' => 5, 'M83 SADAR' => 3, 'Pistol' => 2, 'ASM' => 3, 'HMG' => 3, 'M39 SMG' => 3], 'Weapons');
$add('expertise', ['Infantry Tactics' => 4], 'Military training');
$add('expertise', ['IR' => 2, 'USCM Interface' => 2, 'Radar' => 4, 'Radio' => 2, 'Hacking' => 6], 'Sensors & IT');
$add('expertise', ['Environmental Suit' => 3], 'Space & piloting');
$add('expertise', ['English' => 3, 'Spanish' => 3], 'Language');
$add('expertise', ['Urban' => 0, 'Barren' => 0, 'Desert' => 0], 'Terrain');
$add('expertise', ['Wildcat' => 0, 'PUPS' => 12], 'Aircraft');
$add('expertise', ['AK-4047 Pulse Rifle' => 4], 'Weapons', 3, 'upp');
$add('traits', array_fill_keys(['Convict', 'Private Who?', 'Collector', 'Hamster', 'Nosy', 'Beer Smuggler', 'Religious', 'Trigger-happy', 'Cyber arm', 'X-COM'], 0));
$add('advs', ['Squad Leader' => 4, 'Shake n’ Bake Colonist' => 2, 'Tough' => 6, 'Gun Nut' => 2, 'Streetfighter' => 2, 'Officer' => 15, 'Bilingual' => 3, 'Loose Cannon' => 1, 'Brown Noser' => null]);
$add('advs', ['Coal Lungs' => 1], null, 2);
$add('disadvs', ['Canary' => -1, 'Rival' => -1, "I’m gonna die!!!" => -2, 'Low Tolerance' => -1]);

function ids($key, ...$names) {
  global $catalog;
  return array_map(function ($name) use ($key, $catalog) {
    $id = array_search($name, array_column($catalog[$key], 'name', null), true);
    assert($id !== false, "$name is not in the test catalog");
    return $id + 1;
  }, $names);
}

/** Minimum package plus changes: skills/attributes by name, items added */
function character($changes = []) {
  $sheet = emptySheet();
  foreach (['Strength' => 4, 'Dexterity' => 3, 'Endurance' => 3, 'Perception' => 3, 'Psyche' => 3, 'Reaction' => 3, 'Toughness' => 3, 'Charisma' => 3] as $name => $level) {
    $sheet['attributes'][ids('attributes', $name)[0]] = $level;
  }
  foreach (REQUIRED_SKILLS as $name) {
    $sheet['skills'][ids('skills', $name)[0]] = 1;
  }
  $sheet['expertise'] = ids('expertise', 'Environmental Suit', 'English', 'Urban');
  return change($sheet, $changes);
}

function change($sheet, $changes) {
  foreach ($changes as $key => $values) {
    if ($key === 'scrating') {
      $sheet[$key] = $values;
    } elseif (in_array($key, ['attributes', 'skills'])) {
      foreach ($values as $name => $level) {
        $sheet[$key][ids($key, $name)[0]] = $level;
      }
    } else {
      $sheet[$key] = array_merge($sheet[$key], ids($key, ...$values));
    }
  }
  return $sheet;
}

function accepted($errors) {
  assert($errors === [], implode("\n", $errors));
}

/** Exactly one error, containing the text, so a case cannot pass for the wrong reason */
function rejected($errors, $text) {
  assert(count($errors) === 1 && str_contains($errors[0], $text), "expected '$text', got: " . implode(' / ', $errors));
}

$create = fn($changes = []) => validateCreate(character($changes), $catalog);
$facts = ['Rank' => 1, 'PP' => 0, 'Missions' => 0, 'Glory' => 0, 'Encounters' => 0, 'Purple Heart' => false, 'terrain' => ['Barren'], 'psycho' => []];
$edit = fn($changes, $xp = 100, $old = null, $extraFacts = []) =>
  validateEdit($old ?? character(), change($old ?? character(), $changes), $xp, $catalog, $extraFacts + $facts);

// XP
assert(spentXp(character(), $catalog) === 27);
$rifleman = ['Bayonet', 'Hand Grenade', 'IR', 'M41 Pulse Rifle', 'M83 SADAR', 'Pistol', 'Infantry Tactics', 'USCM Interface'];
assert(CREATE_XP - spentXp(character(['expertise' => $rifleman]), $catalog) === 105);
$pilot = ['scrating' => 2, 'expertise' => ['ASM', 'HMG', 'M39 SMG', 'Radar', 'Radio', 'USCM Interface']];
assert(CREATE_XP - spentXp(character($pilot), $catalog) === 94);
assert(spentXp(character(['attributes' => ['Psionics' => 3]]), $catalog) === 27);
accepted($create());
accepted($create(['expertise' => $rifleman]));
accepted($create($pilot));
rejected($create(['skills' => ['Leadership' => 5, 'Navigation' => 5, 'Comtech' => 5, 'Swimming' => 5, 'Throwing' => 5, 'First Aid' => 5,
  'Zero-G' => 5, 'Parachute' => 5, 'Seamanship' => 5, 'Demolition' => 5]]), 'XP too much');

// Creation limits
rejected($create(['attributes' => ['Strength' => 3]]), 'must total 25, not 24');
rejected($create(['attributes' => ['Strength' => 5]]), 'must total 25, not 26');
rejected($create(['skills' => ['Soldiering' => 2]]), 'Soldiering can be at most 1');
rejected($create(['skills' => ['Swimming' => 0]]), 'Swimming must be at least 1');
rejected($create(['skills' => ['Shooting: Auto' => 4]]), 'Shooting');
accepted($create(['skills' => ['Shooting: Auto' => 3]]));
rejected($create(['skills' => ['Criminal' => 1]]), 'Criminal');
accepted($create(['skills' => ['Criminal' => 1], 'traits' => ['Convict']]));
rejected($create(['skills' => ['Criminal' => 2], 'traits' => ['Convict']]), 'Criminal');
rejected($create(['expertise' => ['Desert']]), 'exactly one home terrain');
rejected($create(['skills' => ['Leadership' => 6]]), 'Leadership must be a whole number') ;
rejected($create(['skills' => ['Old skill' => 1]]), 'Unknown choice');

// Traits
$colonist = character(['skills' => ['Colonist' => 2], 'advs' => ['Shake n’ Bake Colonist']]);
$colonist['expertise'] = ids('expertise', 'Environmental Suit', 'English', 'Barren');
accepted(validateCreate($colonist, $catalog));
rejected($create(['advs' => ['Shake n’ Bake Colonist'], 'skills' => ['Colonist' => 2]]), 'requires Barren');
accepted($create(['advs' => ['Squad Leader'], 'expertise' => ['Infantry Tactics']]));
assert(startingRank(character(['advs' => ['Squad Leader']]), $catalog) === 3 && startingRank(character(), $catalog) === 1);
rejected($create(['advs' => ['Squad Leader'], 'expertise' => ['Infantry Tactics'], 'traits' => ['Private Who?']]), 'requires Rank<=2');
rejected($create(['advs' => ['Gun Nut'], 'expertise' => ['Pistol', 'M39 SMG', 'Hand Grenade']]), 'SmallArms>=3');
accepted($create(['advs' => ['Gun Nut'], 'expertise' => ['Pistol', 'M39 SMG', 'M41 Pulse Rifle']]));
rejected($create(['advs' => ['Bilingual']]), 'Languages>=2');
accepted($create(['advs' => ['Bilingual'], 'expertise' => ['Spanish']]));
$many = ['traits' => ['Collector', 'Hamster', 'Nosy', 'Beer Smuggler', 'Religious', 'Trigger-happy'], 'disadvs' => ['Rival', 'Low Tolerance']];
accepted($create($many));
rejected($create($many + ['advs' => ['Tough']]), 'At most 8');

// Exclusions in both directions, although only Private who? lists Canary and only I'm gonna die!!! lists Tough
rejected($create(['traits' => ['Private Who?'], 'disadvs' => ['Canary']]), 'cannot be combined');
rejected($edit(['traits' => ['Private Who?']], 100, character(['disadvs' => ['Canary']])), 'cannot be combined');
rejected($edit(['advs' => ['Tough']], 100, character(['disadvs' => ["I’m gonna die!!!"]])), "cannot be combined with I'm gonna die!!!");
rejected($edit(['traits' => ['Nosy']], 100, null, ['psycho' => ['Monophobia']]), 'cannot be combined with Monophobia');

// GM-only
rejected($create(['expertise' => ['Wildcat']]), 'only be added by a GM');
rejected($create(['expertise' => ['PUPS']]), 'only be added by a GM');
rejected($create(['expertise' => ['AK-4047 Pulse Rifle']]), 'only be added by a GM');
rejected($create(['traits' => ['Cyber arm']]), 'only be added by a GM');
rejected($create(['traits' => ['X-COM']]), 'only be added by a GM');
rejected($create(['advs' => ['Officer']]), 'only be added by a GM');
rejected($create(['advs' => ['Loose Cannon']]), 'only be added by a GM');
rejected($create(['advs' => ['Brown Noser']]), 'only be added by a GM');
rejected($create(['advs' => ['Coal Lungs']]), 'Unknown choice');

// Edit
accepted($edit([]));
rejected($edit(['skills' => ['Leadership' => 3]], 5), 'cost 6 XP');
$level3 = character(['skills' => ['Navigation' => 3]]);
accepted($edit(['skills' => ['Navigation' => 4]], 4, $level3));
rejected($edit(['skills' => ['Navigation' => 4]], 3, $level3), 'cost 4 XP');
rejected($edit(['skills' => ['Navigation' => 2]], 100, $level3), 'cannot be lowered');
accepted($edit(['attributes' => ['Strength' => 5]], 8));
rejected($edit(['attributes' => ['Psionics' => 1]]), 'Unknown choice');
rejected(validateEdit(character(['scrating' => 1]), character(), 100, $catalog, $facts), 'cannot be lowered');
rejected(validateEdit(character(['advs' => ['Tough']]), character(), 100, $catalog, $facts), 'cannot be removed');
rejected($edit(['disadvs' => ['Rival']]), 'only be added by a GM');
rejected($edit(['advs' => ['Streetfighter']]), 'only be chosen at creation');
accepted($edit(['expertise' => ['Barren']], 0));
rejected($edit(['expertise' => ['Desert']]), 'no played mission');
accepted($edit(['advs' => ['Gun Nut'], 'expertise' => ['Pistol', 'M39 SMG', 'M41 Pulse Rifle']])); // bought in the same save

// Older characters that break a rule can still be edited, but not made worse
$broken = character(['skills' => ['Shooting: Auto' => 5, 'Leadership' => 7], 'expertise' => ['Wildcat'], 'traits' => ['Cyber arm'], 'advs' => ['Coal Lungs']]);
accepted($edit(['skills' => ['Swimming' => 2]], 2, $broken));
rejected($edit(['skills' => ['Shooting: Aimed' => 2]], 2, $broken), 'Shooting');

// Posted values
$aimed = ids('skills', 'Shooting: Aimed')[0];
$psionics = ids('attributes', 'Psionics')[0];
$posted = playerSheet(character(), ['skills' => [$aimed => '2'], 'attribute' => [$psionics => '5'], 'traits' => [1 => 'on']], $catalog);
assert($posted['skills'][$aimed] === 2 && !isset($posted['attributes'][$psionics]) && $posted['traits'] === [1]);
assert($posted['expertise'] === character()['expertise']); // owned but not posted
foreach (['2.5', 'x', '-1', '99999999999999999999', ['1']] as $value) {
  $errors = validateEdit(character(), playerSheet(character(), ['skills' => [$aimed => $value]], $catalog), 100, $catalog, $facts);
  assert($errors && str_contains($errors[0], 'whole number'));
}
assert(validateCreate(playerSheet(emptySheet(), ['skills' => 'x', 'expertise' => 'x', 'traits' => ['x' => 1], 'scrating' => ['1']], $catalog), $catalog) !== []);

// Basics
$basics = ['forname' => 'Åsa-Lena', 'lastname' => "O'Neil Jr.", 'age' => '21', 'gender' => 'Male', 'specialty' => '2'];
accepted(basicsErrors($basics, [1, 2]));
foreach ([['forname', '<script>'], ['forname', ''], ['lastname', str_repeat('a', 46)], ['lastname', "a\n"], ['lastname', 'a"b'],
  ['age', '0'], ['age', '128'], ['age', '2.5'], ['gender', 'Male,Female'], ['specialty', '3']] as [$key, $value]) {
  assert(count(basicsErrors([$key => $value] + $basics, [1, 2])) === 1, "$key: $value");
}
accepted(basicsErrors(['forname' => 'Old "Nick" Name'] + $basics, [1, 2], ['forname' => 'Old "Nick" Name']));

// Every requirement must refer to something that can exist
$known = array_map('ruleKey', array_merge(array_keys(TRAIT_RULES), ['Rank', 'PP', 'Glory', 'Missions', 'Encounters', 'Purple Heart']));
foreach (TRAIT_RULES as $name => $requirements) {
  foreach ($requirements as $requirement) {
    if ($requirement[0] === '!' && $requirement !== '!Psi tested') {
      assert(in_array(ruleKey($requirement), $known, true), "$name: $requirement");
    }
  }
}
echo "OK\n";
