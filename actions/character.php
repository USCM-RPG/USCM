<?php

/*
 * Functions handling characters should go in here
 *
 */
require_once("../session.php");
require_once "../functions.php";
$characterController = new CharacterController();
$db = getDatabaseConnection();
$playerController = new PlayerController();
$user = $playerController->getCurrentUser();

/**
 * Sends the player back to the form, which shows the errors and the posted values once
 */
function rejectForm($formId, $errors, $url) {
  $_SESSION['character_form'] = ['id' => $formId, 'errors' => $errors, 'post' => $_POST];
  header("location:{$GLOBALS['url_root']}/index.php?url={$url}");
  exit;
}

/**
 * Checked ids and levels from the form, without any rule checks. Only for admins and GMs.
 */
function postedSheet($version) {
  $sheet = [
    'attributes' => $_POST['attribute'] ?? [],
    'skills' => $_POST['skills'] ?? $_POST['skill'] ?? [], // create_v2.php posts skill
  ];
  $items = ['expertise', 'traits', 'advs', 'disadvs', $version > 2 ? 'psychodisadvs' : 'certs'];
  foreach ($items as $key) {
    $sheet[$key] = array_keys($_POST[$key] ?? []);
  }
  return $sheet;
}

$action = $_GET['action'] ?? '';

if ($action == "update_character") {
  $character_id = $_POST['character'] ?? null;
  $character = $characterController->getCharacter($character_id);
  $mode = editMode($user, $character);
} elseif ($action == "create_character") {
  $mode = $user->isAdmin() || $user->isGm() ? 'full' : ($user->getId() > 0 ? 'player' : null);
} else {
  $mode = null;
}

if ($mode === null) {
  http_response_code(403);
  exit("You are not allowed to do this.");
}

if ($action == "update_character" && $mode === 'player') {
  /*
   * A player updates their own v3 character, within the rules
   */
  $catalog = $characterController->getRuleCatalog();
  $old = $characterController->getRuleSheet($character);
  $new = playerSheet($old, $_POST, $catalog);
  $unusedXp = (int) $character->getUnusedXp();
  $basics = postedBasics($_POST);
  $specialtyIds = array_map(fn($specialty) => $specialty->getId(), $characterController->getSpecialties());
  $errors = array_merge(
    basicsErrors($basics, $specialtyIds, [
      'forname' => $character->getGivenName(),
      'lastname' => $character->getSurname(),
      'age' => $character->getAge(),
      'gender' => $character->getGender(),
      'specialty' => $character->getSpecialtyId(),
    ]),
    validateEdit($old, $new, $unusedXp, $catalog, $characterController->getRuleFacts($character))
  );
  $formId = "edit:" . $character->getId();
  $formUrl = "characters/edit.php&character_id=" . $character->getId();
  if ($errors) {
    rejectForm($formId, $errors, $formUrl);
  }

  // Take the XP first, so two simultaneous saves cannot spend it twice. MyISAM has no transactions.
  $cost = spentXp($new, $catalog) - spentXp($old, $catalog);
  if ($cost !== 0) {
    $stmt = $db->prepare("UPDATE uscm_characters SET UnusedXP=:new WHERE id=:id AND COALESCE(UnusedXP, 0)=:old");
    $stmt->execute([':new' => $unusedXp - $cost, ':id' => $character->getId(), ':old' => $unusedXp]);
    if ($stmt->rowCount() !== 1) {
      rejectForm($formId, ["The character was changed by someone else. Check the values and save again."], $formUrl);
    }
  }

  $stmt = $db->prepare("UPDATE uscm_characters SET forname=:forname, lastname=:lastname, Age=:age, Gender=:gender,
                          scrating=:scrating WHERE id=:id");
  $stmt->execute([
    ':forname' => $basics['forname'],
    ':lastname' => $basics['lastname'],
    ':age' => $basics['age'],
    ':gender' => $basics['gender'],
    ':scrating' => $new['scrating'],
    ':id' => $character->getId(),
  ]);
  $stmt = $db->prepare("UPDATE uscm_specialty SET specialty_name_id=:specialty WHERE character_id=:id");
  $stmt->execute([':specialty' => $basics['specialty'], ':id' => $character->getId()]);
  $characterController->saveSheet($character->getId(), $new);
} elseif ($action == "update_character") {
  /*
   * Updates a characters stats and skills
   *
   */
  $version = $character->getVersion();

  // updates character basic stats
  $player = $_POST['player'];
  $platoon = $_POST['platoon'];
  $givenname = $_POST['forname'];
  $lastname = $_POST['lastname'];
  $enlisted = $_POST['enlisted'];
  $age = $_POST['age'];
  $gender = $_POST['gender'];
  $xp = $_POST['xp'];
  $scrating = $_POST['scrating'];
  //$ap = $_POST['ap'];
  $cp = $_POST['cp'];
  //$ep = $_POST['ep'];
  $fp = $_POST['fp'];
  $lp = $_POST['lp'];
  $pp = $_POST['pp'];
  //$tp = $_POST['tp'];
  //$mp = $_POST['mp'];
  $status = $_POST['status'];
  $status_desc = $_POST['status_desc'];
  $cbalien = 0;
  $cbgrey = 0;
  $cbpredator = 0;
  $cbai = 0;
  $cbarachnid = 0;
  if (isset($_POST['cbalien'])) { $cbalien = 1; }
  if (isset($_POST['cbgrey'])) { $cbgrey = 1; }
  if (isset($_POST['cbpredator'])) { $cbpredator = 1; }
  if (isset($_POST['cbai'])) { $cbai = 1; }
  if (isset($_POST['cbarachnid'])) { $cbarachnid = 1; }

  $charactersql = "UPDATE uscm_characters SET userid=:playerid,
                         platoon_id=:platoonid,
                         forname=:givenname,
                         lastname=:lastname,
                         Enlisted=:enlisted,
                         Age=:age,
                         Gender=:gender,
                         UnusedXP=:xp,
                         CoolPoints=:cp,
                         FearPoints=:fp,
                         LeadershipPoints=:lp,
                         PsychoPoints=:pp,
                         scrating=:scrating,
                         status=:status,
                         status_desc=:status_desc,
						 encalien=:cbalien,
						 encgrey=:cbgrey,
						 encpred=:cbpredator,
						 encai=:cbai,
						 encarach=:cbarachnid
						 WHERE id=:character_id";

  $stmt = $db->prepare($charactersql);
  $stmt->bindValue(':playerid', $player, PDO::PARAM_INT);
  $stmt->bindValue(':platoonid', $platoon, PDO::PARAM_INT);
  $stmt->bindValue(':givenname', $givenname, PDO::PARAM_STR);
  $stmt->bindValue(':lastname', $lastname, PDO::PARAM_STR);
  $stmt->bindValue(':enlisted', $enlisted, PDO::PARAM_STR);
  $stmt->bindValue(':age', $age, PDO::PARAM_INT);
  $stmt->bindValue(':gender', $gender, PDO::PARAM_STR);
  $stmt->bindValue(':xp', $xp, PDO::PARAM_INT);
  $stmt->bindValue(':scrating', $scrating, PDO::PARAM_INT);
  //$stmt->bindValue(':ap', $ap, PDO::PARAM_INT);
  //$stmt->bindValue(':ep', $ep, PDO::PARAM_INT);
  $stmt->bindValue(':cp', $cp, PDO::PARAM_INT);
  $stmt->bindValue(':fp', $fp, PDO::PARAM_INT);
  $stmt->bindValue(':lp', $lp, PDO::PARAM_INT);
  $stmt->bindValue(':pp', $pp, PDO::PARAM_INT);
  //$stmt->bindValue(':tp', $tp, PDO::PARAM_INT);
  //$stmt->bindValue(':mp', $mp, PDO::PARAM_INT);
  $stmt->bindValue(':status', $status, PDO::PARAM_STR);
  $stmt->bindValue(':status_desc', $status_desc, PDO::PARAM_STR);
  $stmt->bindValue(':cbalien', $cbalien, PDO::PARAM_INT);
  $stmt->bindValue(':cbgrey', $cbgrey, PDO::PARAM_INT);
  $stmt->bindValue(':cbpredator', $cbpredator, PDO::PARAM_INT);
  $stmt->bindValue(':cbai', $cbai, PDO::PARAM_INT);
  $stmt->bindValue(':cbarachnid', $cbarachnid, PDO::PARAM_INT);
  $stmt->bindValue(':character_id', $character_id, PDO::PARAM_STR);
  $stmt->execute();

  $specialty = $_POST['specialty'];
  $specialtysql = "UPDATE uscm_specialty SET specialty_name_id=:specialty WHERE character_id=:cid";
  $stmt = $db->prepare($specialtysql);
  $stmt->bindValue(':cid', $character_id, PDO::PARAM_INT);
  $stmt->bindValue(':specialty', $specialty, PDO::PARAM_STR);
  $stmt->execute();

  $rank = $_POST['rank'];
  $ranksql = "UPDATE uscm_ranks SET rank_id=:rank WHERE character_id=:cid LIMIT 1";
  $stmt = $db->prepare($ranksql);
  $stmt->bindValue(':cid', $character_id, PDO::PARAM_INT);
  $stmt->bindValue(':rank', $rank, PDO::PARAM_INT);
  $stmt->execute();

  $characterController->saveSheet($character_id, postedSheet($version), $_POST['optional'] ?? []);
} else {
  /*
   * Creates a new character
   *
   */
  if ($mode === 'player') {
    $catalog = $characterController->getRuleCatalog();
    $sheet = playerSheet(emptySheet(), $_POST, $catalog);
    $basics = postedBasics($_POST);
    $specialtyIds = array_map(fn($specialty) => $specialty->getId(), $characterController->getSpecialties());
    $errors = array_merge(basicsErrors($basics, $specialtyIds), validateCreate($sheet, $catalog));
    if (!$user->getPlatoonId()) {
      $errors[] = "You must belong to a platoon to create a character, ask an admin to add you to one";
    }
    $stmt = $db->prepare("SELECT id FROM uscm_rank_names WHERE rank_type='E' AND rank_value=:rank");
    $stmt->execute([':rank' => startingRank($sheet, $catalog)]);
    $rankId = $stmt->fetchColumn();
    if (!$rankId) {
      $errors[] = "The starting rank is missing in the database, contact an admin";
    }
    if ($errors) {
      rejectForm("create", $errors, "characters/create_v3.php");
    }
    // Everything the player does not decide is set here, whatever was posted
    $_POST = $basics + [
      'version' => 3,
      'enlisted' => date("Y-m-d"),
      'player' => $user->getId(),
      'platoon' => $user->getPlatoonId(),
      'xp' => CREATE_XP - spentXp($sheet, $catalog),
      'cp' => 0,
      'fp' => 0,
      'lp' => 0,
      'pp' => 0,
      'scrating' => $sheet['scrating'],
      'rank' => $rankId,
    ];
  } else {
    $sheet = postedSheet($_POST['version']);
  }

  $version =  $_POST['version'];
  if ($_POST['enlisted'] != "") {
    $enlisted = $_POST['enlisted'];
  } else {
    $enlisted = date("Y-m-d");
  }

  $player = $_POST['player'];
  $platoon = $_POST['platoon'];
  $givenname = $_POST['forname'];
  $lastname = $_POST['lastname'];
  $age = $_POST['age'];
  $gender = $_POST['gender'];
  $xp = $_POST['xp'];
  $cp = $_POST['cp'];
  $fp = $_POST['fp'];
  $lp = $_POST['lp'];
  $pp = $_POST['pp'];
  $scrating = $_POST['scrating'] ?? 0;

  $charactersql = "INSERT INTO {$_SESSION['table_prefix']}characters (`userid`, `platoon_id`, `forname`, `lastname`,
            `Enlisted`, `Age`, `Gender`, `UnusedXP`,	`CoolPoints`, `FearPoints`,
            `LeadershipPoints`, `PsychoPoints`, `scrating`, `version`)
          VALUES(:playerid, :platoonid, :givenname, :lastname, :enlisted, :age, :gender, :xp,
            :cp, :fp, :lp, :pp, :scrating, :version)";

  $stmt = $db->prepare($charactersql);
  $stmt->bindValue(':playerid', $player, PDO::PARAM_INT);
  $stmt->bindValue(':platoonid', $platoon, PDO::PARAM_INT);
  $stmt->bindValue(':givenname', $givenname, PDO::PARAM_STR);
  $stmt->bindValue(':lastname', $lastname, PDO::PARAM_STR);
  $stmt->bindValue(':enlisted', $enlisted, PDO::PARAM_STR);
  $stmt->bindValue(':age', $age, PDO::PARAM_INT);
  $stmt->bindValue(':gender', $gender, PDO::PARAM_STR);
  $stmt->bindValue(':xp', $xp, PDO::PARAM_INT);
  $stmt->bindValue(':cp', $cp, PDO::PARAM_INT);
  $stmt->bindValue(':fp', $fp, PDO::PARAM_INT);
  $stmt->bindValue(':lp', $lp, PDO::PARAM_INT);
  $stmt->bindValue(':pp', $pp, PDO::PARAM_INT);
  $stmt->bindValue(':scrating', $scrating, PDO::PARAM_INT);
  $stmt->bindValue(':version', $version, PDO::PARAM_INT);
  $stmt->execute();
  $characterid = $db->lastInsertId();

  $characterController->saveSheet($characterid, $sheet);

  $specialty = $_POST['specialty'];
  $specialtysql = "INSERT INTO {$_SESSION['table_prefix']}specialty (character_id,specialty_name_id) VALUES (:cid, :specialty)";
  $stmt = $db->prepare($specialtysql);
  $stmt->bindValue(':cid', $characterid, PDO::PARAM_INT);
  $stmt->bindValue(':specialty', $specialty, PDO::PARAM_STR);
  $stmt->execute();
  $rank = $_POST['rank'];
  $ranksql = "INSERT INTO {$_SESSION['table_prefix']}ranks (character_id,rank_id) VALUES (:cid, :rankid)";
  $stmt = $db->prepare($ranksql);
  $stmt->bindValue(':cid', $characterid, PDO::PARAM_INT);
  $stmt->bindValue(':rankid', $rank, PDO::PARAM_INT);
  $stmt->execute();
}

header("location:{$url_root}/index.php?url=characters/list.php");
