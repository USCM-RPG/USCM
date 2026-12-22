<?php
// Shared setup for create_v*.php: access check and HTML helpers
require_once("../../session.php");
require_once("../../functions.php");

$characterId = $_GET['character_id'];
$backside = isset($_GET['backside']) && $_GET['backside'];
$loadouts = require('loadouts.php');
$loadoutKey = $_GET['loadout'] ?? '';
$loadout = is_string($loadoutKey) ? ($loadouts[$loadoutKey] ?? null) : null;
$characterController = new CharacterController();
$character = $characterController->getCharacter($characterId);
$user = new Player();

if (!($user->getId() == $character->getPlayerId() || $user->isAdmin() || $user->isGm())) {
  exit;
}

$player = $character->getPlayer();
$bonuses = new Bonus($characterId);

// double_encode=false: some fields (missions) are stored already escaped
function e($text) {
  return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false);
}

function names($items) {
  return e(implode(', ', array_map(function($i) { return $i->getName(); }, $items)));
}

function boxes($count, $class = '', $marked = 0) {
  $html = '';
  for ($i = 0; $i < $count; $i++) {
    $html .= '<span class="box ' . $class . '">' . ($i < $marked ? 'X' : '') . '</span>';
  }
  return $html;
}
