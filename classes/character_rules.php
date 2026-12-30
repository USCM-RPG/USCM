<?php
/*
 * Rules for players creating and editing v3 characters, from the v3 rulebook ("RB").
 *
 * Pure functions on plain arrays, no database access (see CharacterController for loading).
 *
 *   $sheet   = ['attributes' => [id => level], 'skills' => [id => level], 'scrating' => 0,
 *               'expertise' => [ids], 'traits' => [ids], 'advs' => [ids], 'disadvs' => [ids]]
 *   $catalog = same keys except scrating, each id => ['name', 'cost', 'version', 'group', 'subgroup']
 *   $facts   = ['Rank' => E-number, 'PP', 'Missions', 'Glory', 'Encounters', 'Purple Heart',
 *               'terrain' => [names from played missions], 'psycho' => [names]]
 *
 * Tests: php -d zend.assertions=1 -d assert.exception=1 tests/character_rules.php
 */

const CREATE_XP = 154;
const CREATE_ATTRIBUTE_POINTS = 25;
const CREATE_MAX_TRAITS = 8;
const MAX_LEVEL = 5;
const LEVEL_XP = 8; // attributes and Ship Class Rating
const NAME_PATTERN = "/^[A-Za-zÀ-ÖØ-öø-ÿ0-9 .'-]{1,45}$/uD";

// RB §7, minimum level 1
const REQUIRED_SKILLS = [
  'Soldiering', 'Space Crew', 'Shooting: Aimed', 'Shooting: Dynamic', 'Shooting: Auto', 'Shoulder-launched',
  'Throwing', 'Close Combat: Standup', 'Swimming', 'Zero-G', 'Parachute', 'Seamanship', 'Navigation', 'Comtech',
  'Computer Systems', 'CBRN Warfare', 'Demolition', 'Mine Warfare', 'Camouflage', 'First Aid', 'Outdoorsman',
];

// RB §3.2 small arms, without grenades, artillery, mortar, EMP and harpoon
const SMALL_ARMS = [
  'M41 Pulse Rifle', 'M39 SMG', 'VP55 LR Pistol', 'M42 Sniper Rifle', 'M56 Smartgun', 'Morita I AR',
  'Dartgun', 'Deer Rifle', 'Flamer', 'Pistol', 'Shotgun',
  'AK-104 Suit Gun', 'AK-4047 Pulse Rifle', 'F44AA Pulse Rifle', 'Harrington AR', 'SK813 PR', 'NSG23 AR',
  'Weyland Storm Rifle', 'X-9 AR',
];

/*
 * Trait requirements from RB §4. A trait not listed here is GM-only.
 *   Name>=n, Name<=n  attribute, skill or fact, missing counts as 0
 *   Name, !Name       has / does not have that expertise, trait or fact
 *   A|B               either one
 *   @bg, @gm          creation only / GM-only
 */
const TRAIT_RULES = [
  // Neutral
  'ARM Sympathizer' => ['!Live long and prosper'],
  'Beer Smuggler' => [],
  'Bloodthirst' => ['!Religious', '!Soft hearted'],
  'Collector' => [],
  'Convict' => ['@bg'],
  'Hamster' => [],
  'Jarhead' => ['!Quick Learner', 'Rank<=3'], // lost at E4
  'Live long and prosper' => ['!ARM Sympathizer', '!Bloodthirst'],
  'Nosy' => [],
  'Paranoid' => ['PP>=1'],
  'Private who?' => ['Rank<=2', 'Charisma<=3', '!Canary', '!Impressive Stature', '!Tacticool'],
  'Reckless Driver' => [],
  'Reckless Pilot' => [],
  'Religious' => [],
  'Small frame' => ['@bg', '!Impressive Stature', '!Strategic reserves'],
  'Strategic reserves' => ['Endurance<=3', '!Tunnel Rat', '!Small frame'],
  'Tacticool' => ['@bg', '!Private who?'],
  'Trigger-happy' => [],
  'X-COM' => ['@gm'],

  // Advantages
  '2nd in Command' => ['Infantry Tactics'],
  'Access to the files' => ['Computer Systems>=4', 'USCM Interface', 'Rank>=6|Hacking', '!Watched'],
  'Alert' => ['Perception>=4', 'Soldiering>=3', '!Catnapper'],
  'Amphibious' => ['Sea'],
  'Arctic Fox' => ['Skiing', 'Arctic'],
  'Attractive' => ['Charisma>=4', '!Bad aura', '!Bad Hygiene'],
  'Authority' => ['Rank>=5', 'Glory>=10'],
  'Baseball Player' => ['@bg'],
  'Bilingual' => ['@bg', 'Languages>=2'],
  'Brown Noser' => [],
  'Catnapper' => ['Soldiering>=3', '!Alert', '!Nightmares', '!Maintenance Fanatic'],
  'Cautious' => ['!Jinxed', '!Dapper Sapper', '!Reckless Driver', '!Reckless Pilot'],
  'Coal Lungs' => [],
  'Combat Correspondent' => ['Charisma>=3', 'Photography'],
  'Combat Drop Wings' => ['@gm'], // needs a combat drop, which is not recorded
  'Cowboy' => [],
  'Cross Country Driver' => [],
  'Dapper Sapper' => ['Soldiering>=4', '!Cautious'],
  'Die bastards!' => [],
  'Doubletap' => ['Pistol|VP55 LR Pistol', 'Reaction>=3'],
  'Draw Stranger' => ['@bg', 'Pistol|VP55 LR Pistol', 'Desert'],
  'Drill Instructor' => ['Rank>=5', 'Soldiering>=4', 'Drill', '!Whisper-voiced'],
  'Efficient Packing' => ['Soldiering>=4'],
  'EOD Expert' => ['IED', 'Mines AP', 'Mines AT', 'Ordnance'],
  'Escape Artist' => ['Sleight of Hand>=3', 'Lockpicking', 'Rope Work'],
  'Eye of the Tiger' => ['Toughness>=4', '!Glass Joe', "!I'm gonna die!!!"],
  'Farmer Family' => ['@bg', 'Temperate|Desert'],
  'Fixer' => ['Charisma>=3', '!Loner', '!Mean Bastard'],
  'Get to the choppa' => ['Strength>=5', '!Whisper-voiced'],
  'Gun Nut' => ['SmallArms>=3'],
  'Gung Ho' => ['!Cautious', '!Combat Shakes', '!Sleepyhead'],
  'Hardened Veteran' => ['Missions>=10', 'Soldiering>=5'],
  'HEMA Fighter' => [],
  'Impressive Stature' => ['Strength>=4', 'Toughness>=4', '!Ninja', '!Private who?', '!Small frame', '!Victim'],
  'Instructor' => ['Charisma>=4'],
  'Iron-fist' => [],
  "I've been through worse" => ['Purple Heart', "!I'm gonna die!!!"],
  'Jungle Jim' => ['Outdoorsman>=3', 'Jungle'],
  'Kendoka' => ['Sword'],
  'Leading from the front' => ['Rank>=5', 'Soldiering>=3'],
  "Let's Rock!" => [],
  'Life of the party' => ['Charisma>=4'],
  'Lucky Bastard' => ['!Purple Heart'],
  'Machete' => ['Knife'],
  'Maintenance Fanatic' => ['!Catnapper'],
  'Management by Fear' => ['Charisma<=2', 'Intimidation>=3', 'Rank>=4'],
  'Martial Artist: Grappler' => ['Close Combat: Grappling>=4', 'Strength>=3', 'Endurance>=3'],
  'Martial Artist: Striker' => ['Close Combat: Standup>=4', 'Dexterity>=3', 'Endurance>=3'],
  'Mountaineer' => ['Outdoorsman>=3', 'Mountain'],
  'Mule' => ['Endurance>=4', 'Psyche>=4'],
  'Neon Tan' => ['Urban'],
  'Ninja' => ['Close Combat: Standup>=3', 'Throwing>=3', '!Fear of the dark', '!Impressive Stature'],
  'Nintendo Kid' => ['@bg', 'Reaction>=4'],
  'Offhand Shooter' => ['Dexterity>=4'],
  'Officer' => ['@gm'],
  'Quick Learner' => ['Charisma>=3', '!Jarhead', '!Thick-skulled'],
  'Rise and shine' => [],
  'Scarred Veteran' => ['Missions>=10', 'Purple Heart'],
  'Sea legs' => ['Seamanship>=3', 'Sea'],
  'Secondary Weapon' => ['Reaction>=4'],
  "Shake n' Bake Colonist" => ['@bg', 'Barren', 'Colonist>=2'],
  'Shellback' => ['Missions>=10', 'Space Crew>=4', 'Space'],
  'Smuggler Tricks' => ['Criminal>=1', 'Space'],
  'Snake-eater' => ['Outdoorsman>=3', 'Jungle'],
  'Spacer' => ['@bg', 'Space Crew>=1', 'Space'],
  'Spotter' => ['Shooting: Aimed>=3', 'Soldiering>=2', 'M42 Sniper Rifle|Deer Rifle'],
  'Squad Leader' => ['@bg', 'Charisma>=3', 'Infantry Tactics', '!Scapegoat'],
  'Stiff upper lip' => ['Rank>=4', '!Life of the party', '!Bad Hygiene'],
  'Streetfighter' => ['@bg'],
  'Swamp Rat' => ['Outdoorsman>=3', 'Swamp'],
  'The Big Five' => ['Encounters>=5'], // the five enc* columns
  'Thick-skulled' => ['Psyche<=2', '!Glass Joe', '!Quick Learner'],
  'Tough' => [],
  'Tunnel Rat' => ['@bg', 'Dexterity>=3', 'Strength<=3', '!Strategic reserves'],
  'Trusted Leader' => ['Rank>=5', 'Psyche>=3', 'Soldiering>=3', 'Infantry Tactics'],
  'Ultimate Badass' => ['Rank>=8', 'Soldiering>=5'],

  // Disadvantages (players: creation only)
  'Absent-minded' => [],
  'All out of bubblegum' => ['!Private who?', '!Impressive Stature', '!Victim'],
  'Apricot Eater' => [],
  'Bad aura' => ['!Attractive', '!Life of the party', '!Private who?'],
  'Bad Hygiene' => ['!Stiff upper lip'],
  'Blabbermouth' => ['Charisma>=3'],
  'Canary' => [],
  'Combat Shakes' => ['@bg', '!Gung Ho'],
  'Compulsive Gambler' => ['Gambling>=1'],
  'Cryo Dreams' => ['!Rise and shine'],
  'Debt to the Mafia' => [],
  'Dislike androids' => [],
  'Fear of the dark' => ['!Ninja'],
  'Fire in the hole!' => ['Demolition>=3', '!Cautious'],
  'Former Alcoholic' => ['@bg', '!Low Tolerance'],
  'Glass Joe' => ['!Thick-skulled'],
  'Heart Issue' => [],
  "I'm gonna die!!!" => ['@bg', '!Gung Ho', '!Tough', '!Just a flesh wound'],
  'Inflated Ego' => [],
  'Jinxed' => [],
  'Just a flesh wound' => ["!I'm gonna die!!!"],
  'Kleptomaniac' => [],
  'Low Tolerance' => ['@bg', '!Former Alcoholic'],
  'Lucky Charm' => [],
  'Mean Bastard' => ['Intimidation>=2', '!Fixer', '!Soft hearted', '!Life of the party', '!Victim'],
  'Mentally unstable' => [],
  'Nervous' => [],
  'No sense of direction' => [],
  'Not one step back' => [],
  'Psychic powers' => ['!Psi tested'],
  'Rival' => [],
  'Scapegoat' => ['@bg', '!Squad Leader'],
  'Sleepyhead' => ['!Alert', '!Gung Ho', '!Rise and shine'],
  'Soft hearted' => ['!Bloodthirst', '!Mean Bastard', '!Killer'],
  'Sore feet' => [],
  'TLDR' => [],
  'Victim' => ['Strength<=3', 'Charisma<=3', '!Mean Bastard'],
  'Voodoo curse' => [],
  'Wanted' => ['@bg', 'Convict'],
  'Watched' => ['@gm'],
  'Whisper-voiced' => ['!Life of the party', '!Mean Bastard', '!Drill Instructor'],

  // Psychotic disadvantages: GM-only to add, listed for their exclusions
  'Alcoholic' => ['@gm', '!Low Tolerance'],
  'Killer' => ['@gm', '!Soft hearted'],
  'Loner' => ['@gm', '!Fixer', '!Monophobia', '!Life of the party', '!Neon Tan'],
  'Monophobia' => ['@gm', '!Loner', '!Nosy'],
  'Nightmares' => ['@gm', '!Catnapper'],

  // Not listed, so GM-only: cybernetics, psionic powers, other psychotic disadvantages
];

/** Names differ in capitals and apostrophes between the rulebook and the database */
function ruleKey($name) {
  return preg_replace('/[^a-z0-9]/', '', strtolower((string) $name));
}

/** @return string[]|null Requirements, null if the trait is not in the rules */
function traitRules($name) {
  static $rules = null;
  $rules ??= array_combine(array_map('ruleKey', array_keys(TRAIT_RULES)), TRAIT_RULES);
  return $rules[ruleKey($name)] ?? null;
}

/**
 * @return string|null 'full' (no rule checks), 'player' (rule checks) or null (not allowed)
 */
function editMode($user, $character) {
  if (!$character || !$character->getId()) {
    return null;
  }
  if ($user->isAdmin() || ($user->isGm() && $user->getPlatoonId() !== null
      && (int) $user->getPlatoonId() === (int) $character->getPlatoonId())) {
    return 'full';
  }
  if ($user->getId() > 0 && (int) $user->getId() === (int) $character->getPlayerId()
      && $character->getVersion() == 3 && !in_array($character->getStatus(), ['Dead', 'Retired'])) {
    return 'player';
  }
  return null;
}

function isPsionics($catalog, $attributeId) {
  return ruleKey($catalog['attributes'][$attributeId]['name'] ?? '') === 'psionics';
}

function isTerrain($item) {
  return ruleKey($item['group'] ?? '') === 'terrain';
}

function isLanguage($item) {
  return str_starts_with(ruleKey($item['group'] ?? ''), 'language');
}

function emptySheet() {
  return ['attributes' => [], 'skills' => [], 'scrating' => 0, 'expertise' => [], 'traits' => [], 'advs' => [], 'disadvs' => []];
}

/** @return int|false Capped so a forged huge level cannot overflow the XP sum */
function wholeNumber($value) {
  return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => -127, 'max_range' => 127]]);
}

/**
 * The sheet a player asks for: what the character has, plus posted levels and additions.
 * Owned items are kept even if they are not posted, since disabled checkboxes are not submitted.
 * Levels that are not whole numbers become false, which the validation rejects.
 */
function playerSheet($old, $post, $catalog) {
  $new = $old;
  foreach (['attributes' => 'attribute', 'skills' => 'skills'] as $key => $field) {
    foreach ((array) ($post[$field] ?? []) as $id => $value) {
      if ($value === '' || ($key === 'attributes' && isPsionics($catalog, $id))) {
        continue;
      }
      $level = wholeNumber($value);
      if ($level !== 0 || isset($old[$key][$id])) {
        $new[$key][$id] = $level;
      }
    }
  }
  if (($post['scrating'] ?? '') !== '') {
    $new['scrating'] = wholeNumber($post['scrating']);
  }
  foreach (['expertise', 'traits', 'advs', 'disadvs'] as $key) {
    $new[$key] = array_values(array_unique(array_merge($old[$key], array_keys((array) ($post[$key] ?? [])))));
  }
  return $new;
}

/** XP value of a sheet, must agree with the v3 query in Character::getXPvalue() */
function spentXp($sheet, $catalog) {
  $xp = LEVEL_XP * ($sheet['scrating'] - CREATE_ATTRIBUTE_POINTS);
  foreach ($sheet['attributes'] as $id => $level) {
    $xp += isPsionics($catalog, $id) ? 0 : LEVEL_XP * $level;
  }
  foreach ($sheet['skills'] as $level) {
    $xp += intdiv($level * ($level + 1), 2);
  }
  foreach (['expertise', 'advs', 'disadvs'] as $key) {
    foreach ($sheet[$key] as $id) {
      $xp += (int) ($catalog[$key][$id]['cost'] ?? 0);
    }
  }
  return $xp;
}

/** Skill levels keyed by rule name */
function skillLevels($sheet, $catalog) {
  $levels = [];
  foreach ($sheet['skills'] as $id => $level) {
    $levels[ruleKey($catalog['skills'][$id]['name'] ?? '')] = $level;
  }
  return $levels;
}

function hasSquadLeader($sheet, $catalog) {
  return in_array('squadleader', array_map(fn($id) => ruleKey($catalog['advs'][$id]['name'] ?? ''), $sheet['advs']), true);
}

/** Starting E-number, Squad Leaders start as Lance Corporal (RB §4.2) */
function startingRank($sheet, $catalog) {
  return hasSquadLeader($sheet, $catalog) ? 3 : 1;
}

/**
 * @return string|null Why a player can never add this item to any sheet, null if it may be possible
 */
function itemError($key, $item, $creating, $facts = []) {
  if (!$item || $item['version'] < 3) {
    return 'Unknown choice in ' . $key;
  }
  $name = $item['name'];
  if ($key === 'expertise') {
    if (isTerrain($item)) {
      $visited = array_map('ruleKey', $facts['terrain'] ?? []);
      return $creating || in_array(ruleKey($name), $visited, true) ? null : "$name: no played mission in this terrain";
    }
    $gmOnly = $item['cost'] <= 0 || $item['subgroup'] === 'upp' || ruleKey($name) === 'pups';
    return $gmOnly ? "$name can only be added by a GM" : null;
  }
  $rules = traitRules($name);
  if ($rules === null || in_array('@gm', $rules, true)
      || ($key === 'advs' && $item['cost'] <= 0) || ($key === 'disadvs' && !$creating)) {
    return "$name can only be added by a GM";
  }
  return !$creating && in_array('@bg', $rules, true) ? "$name can only be chosen at creation" : null;
}

/** Everything trait requirements can refer to, as rule name => number */
function ruleState($sheet, $catalog, $facts) {
  $state = ['smallarms' => 0, 'languages' => 0];
  foreach ($facts as $name => $value) {
    if (!is_array($value)) {
      $state[ruleKey($name)] = (int) $value;
    }
  }
  foreach (['attributes', 'skills'] as $key) {
    foreach ($sheet[$key] as $id => $level) {
      $state[ruleKey($catalog[$key][$id]['name'] ?? '')] = $level;
    }
  }
  $smallArms = array_map('ruleKey', SMALL_ARMS);
  foreach ($sheet['expertise'] as $id) {
    $item = $catalog['expertise'][$id] ?? [];
    $state['smallarms'] += in_array(ruleKey($item['name'] ?? ''), $smallArms, true) ? 1 : 0;
    $state['languages'] += isLanguage($item) ? 1 : 0;
  }
  foreach (['expertise', 'traits', 'advs', 'disadvs'] as $key) {
    foreach ($sheet[$key] as $id) {
      $state[ruleKey($catalog[$key][$id]['name'] ?? '')] = 1;
    }
  }
  foreach ($facts['psycho'] ?? [] as $name) {
    $state[ruleKey($name)] = 1;
  }
  return $state;
}

function requirementMet($requirement, $state) {
  foreach (explode('|', $requirement) as $option) {
    if (preg_match('/^(.+)(>=|<=)(\d+)$/', $option, $m)) {
      $level = $state[ruleKey($m[1])] ?? 0;
      $met = $m[2] === '>=' ? $level >= (int) $m[3] : $level <= (int) $m[3];
    } else {
      $has = ($state[ruleKey($option)] ?? 0) > 0;
      $met = $option[0] === '!' ? !$has : $has;
    }
    if ($met) {
      return true;
    }
  }
  return false;
}

/** Requirements of the added traits, and exclusions in both directions */
function traitErrors($old, $new, $catalog, $facts) {
  $errors = [];
  // Keyed by the pair, so two traits that exclude each other give one message
  $exclude = function ($name, $other) use (&$errors) {
    $pair = [ruleKey($name), ruleKey($other)];
    sort($pair);
    $errors[implode('|', $pair)] ??= "$name cannot be combined with $other";
  };
  $state = ruleState($new, $catalog, $facts);
  foreach (['traits', 'advs', 'disadvs'] as $key) {
    foreach (array_diff($new[$key], $old[$key]) as $id) {
      $name = $catalog[$key][$id]['name'] ?? '';
      foreach (traitRules($name) ?? [] as $requirement) {
        if ($requirement[0] === '@' || requirementMet($requirement, $state)) {
          continue;
        }
        if ($requirement[0] === '!') {
          $exclude($name, substr($requirement, 1));
        } else {
          $errors[] = "$name requires " . str_replace('|', ' or ', $requirement);
        }
      }
      foreach (TRAIT_RULES as $other => $requirements) {
        if (!empty($state[ruleKey($other)])
            && in_array('!' . ruleKey($name), array_map(fn($r) => ($r[0] === '!' ? '!' : '') . ruleKey($r), $requirements), true)) {
          $exclude($name, $other);
        }
      }
    }
  }
  return $errors;
}

/** Checks shared by create and edit, everything only for what changed */
function validateChange($old, $new, $catalog, $facts, $creating) {
  $errors = [];
  foreach (['attributes' => 1, 'skills' => 0] as $key => $min) {
    foreach ($new[$key] as $id => $level) {
      if (isset($old[$key][$id]) && $old[$key][$id] === $level) {
        continue;
      }
      $item = $catalog[$key][$id] ?? null;
      if (!$item || $item['version'] < 3 || ($key === 'attributes' && isPsionics($catalog, $id))) {
        $errors[] = "Unknown choice in $key";
      } elseif (!is_int($level) || $level < $min || $level > MAX_LEVEL) {
        $errors[] = "{$item['name']} must be a whole number from $min to " . MAX_LEVEL;
      }
    }
  }
  if ($new['scrating'] !== $old['scrating']
      && (!is_int($new['scrating']) || $new['scrating'] < 0 || $new['scrating'] > MAX_LEVEL)) {
    $errors[] = 'Ship Class Rating must be a whole number from 0 to ' . MAX_LEVEL;
  }
  foreach (['expertise', 'traits', 'advs', 'disadvs'] as $key) {
    foreach (array_diff($new[$key], $old[$key]) as $id) {
      $errors[] = itemError($key, $catalog[$key][$id] ?? null, $creating, $facts);
    }
  }
  $errors = array_filter($errors);
  if ($errors) {
    return $errors; // the checks below need known items and whole numbers
  }

  $shooting = fn($sheet) => array_map(
    fn($name) => skillLevels($sheet, $catalog)[$name] ?? 0,
    ['shootingaimed', 'shootingdynamic', 'shootingauto']
  );
  $levels = $shooting($new);
  if ($levels !== $shooting($old) && max($levels) - min($levels) > 2) {
    $errors[] = 'No Shooting skill may be more than 2 levels above the lowest one';
  }
  return array_merge($errors, traitErrors($old, $new, $catalog, $facts));
}

/** @return string[] Error messages, empty if the new character is valid */
function validateCreate($sheet, $catalog) {
  $errors = validateChange(emptySheet(), $sheet, $catalog, ['Rank' => startingRank($sheet, $catalog)], true);

  $points = 0;
  foreach ($catalog['attributes'] as $id => $attribute) {
    if (!isPsionics($catalog, $id)) {
      $points += (int) ($sheet['attributes'][$id] ?? 0);
      if (!isset($sheet['attributes'][$id])) {
        $errors[] = "{$attribute['name']} is missing";
      }
    }
  }
  if ($points !== CREATE_ATTRIBUTE_POINTS) {
    $errors[] = 'Attributes must total ' . CREATE_ATTRIBUTE_POINTS . ", not $points";
  }

  $skills = skillLevels($sheet, $catalog);
  foreach (REQUIRED_SKILLS as $name) {
    if (($skills[ruleKey($name)] ?? 0) < 1) {
      $errors[] = "$name must be at least 1";
    }
  }
  foreach (['Soldiering', 'Space Crew'] as $name) {
    if (($skills[ruleKey($name)] ?? 0) > 1) {
      $errors[] = "$name can be at most 1 at creation";
    }
  }
  $isConvict = in_array('convict', array_map(fn($id) => ruleKey($catalog['traits'][$id]['name'] ?? ''), $sheet['traits']), true);
  if (($skills['criminal'] ?? 0) > ($isConvict ? 1 : 0)) {
    $errors[] = 'Criminal can only be chosen by a Convict, and be at most 1 at creation';
  }

  $expertise = array_map(fn($id) => $catalog['expertise'][$id] ?? [], $sheet['expertise']);
  if (!in_array('environmentalsuit', array_map(fn($item) => ruleKey($item['name'] ?? ''), $expertise), true)) {
    $errors[] = 'Environmental Suit is required';
  }
  if (!array_filter($expertise, 'isLanguage')) {
    $errors[] = 'At least one language is required';
  }
  if (count(array_filter($expertise, 'isTerrain')) !== 1) {
    $errors[] = 'Choose exactly one home terrain';
  }

  if (count($sheet['traits']) + count($sheet['advs']) + count($sheet['disadvs']) > CREATE_MAX_TRAITS) {
    $errors[] = 'At most ' . CREATE_MAX_TRAITS . ' traits, advantages and disadvantages combined';
  }
  $unused = CREATE_XP - spentXp($sheet, $catalog);
  if ($unused < 0) {
    $errors[] = 'The character costs ' . -$unused . ' XP too much';
  }
  return array_values(array_unique($errors));
}

/** @return string[] Error messages, empty if the change is valid */
function validateEdit($old, $new, $unusedXp, $catalog, $facts) {
  $errors = validateChange($old, $new, $catalog, $facts, false);
  foreach (['attributes', 'skills'] as $key) {
    foreach ($old[$key] as $id => $level) {
      if (($new[$key][$id] ?? 0) < $level) {
        $errors[] = ($catalog[$key][$id]['name'] ?? $key) . ' cannot be lowered';
      }
    }
  }
  if ($new['scrating'] < $old['scrating']) {
    $errors[] = 'Ship Class Rating cannot be lowered';
  }
  foreach (['expertise', 'traits', 'advs', 'disadvs'] as $key) {
    foreach (array_diff($old[$key], $new[$key]) as $id) {
      $errors[] = ($catalog[$key][$id]['name'] ?? $key) . ' cannot be removed';
    }
  }
  $cost = spentXp($new, $catalog) - spentXp($old, $catalog);
  if ($cost > 0 && $cost > $unusedXp) {
    $errors[] = "The changes cost $cost XP, but only $unusedXp are left";
  }
  return array_values(array_unique($errors));
}

/**
 * Name, age, gender and specialty. On edit only what changed is checked.
 * The name pattern also keeps markup out, since many pages print names unescaped.
 * @param array $new forname, lastname, age, gender, specialty as posted
 * @param array $old same keys, empty when creating
 */
function basicsErrors($new, $specialtyIds, $old = []) {
  $changed = array_filter($new, fn($value, $key) => !isset($old[$key]) || (string) $old[$key] !== $value, ARRAY_FILTER_USE_BOTH);
  $errors = [];
  foreach (['forname' => 'First name', 'lastname' => 'Last name'] as $key => $label) {
    if (isset($changed[$key]) && !preg_match(NAME_PATTERN, $changed[$key])) {
      $errors[] = "$label must be 1-45 letters, digits, spaces or . ' -";
    }
  }
  if (isset($changed['age']) && filter_var($changed['age'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 127]]) === false) {
    $errors[] = 'Age must be a whole number from 1 to 127';
  }
  if (isset($changed['gender']) && !in_array($changed['gender'], ['Male', 'Female'], true)) {
    $errors[] = 'Gender must be Male or Female';
  }
  if (isset($changed['specialty']) && !in_array($changed['specialty'], array_map('strval', $specialtyIds), true)) {
    $errors[] = 'Unknown specialty';
  }
  return $errors;
}

/** Posted basics as trimmed strings, so arrays and missing fields fail validation instead of crashing */
function postedBasics($post) {
  $basics = [];
  foreach (['forname', 'lastname', 'age', 'gender', 'specialty'] as $key) {
    $basics[$key] = is_string($post[$key] ?? null) ? trim($post[$key]) : '';
  }
  return $basics;
}
