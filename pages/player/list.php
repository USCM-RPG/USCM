<h1 class="heading heading-h1">
  Players
  <?php if ($_SESSION['level']>=3) { ?>
    <span class="span">
      <a href="index.php?url=player/create.php">Create player</a>
    </span>
  <?php } ?>
</h1>

<?php
$playerController = new PlayerController();
$user = $playerController->getCurrentUser();
$platoonController = new PlatoonController();
$playerId = 0;
if (array_key_exists('player', $_GET)) {
  $playerId = $_GET['player'];
}
if ($user->isAdmin() || $user->getId() == $playerId) {
?>
        <?php
        $playersByLetter = array();
        foreach ($playerController->getAllPlayers() as $player) {
          // The u flag keeps multibyte letters such as Å intact
          preg_match('/^./u', trim($player->getNameWithNickname()), $match);
          $playersByLetter[htmlspecialchars(strtoupper($match[0] ?? '?'))][] = $player;
        }
        ?>
        <nav class="p-10" aria-label="Players by letter">
          <?php foreach (array_keys($playersByLetter) as $letter) { ?>
            <a href="#letter-<?php echo $letter; ?>"><?php echo $letter; ?></a>
          <?php } ?>
        </nav>
        <ul class="list">
        <?php
        foreach ($playersByLetter as $letter => $players) { ?>
          <li id="letter-<?php echo $letter; ?>"><?php echo $letter; ?></li>
          <?php foreach ($players as $player) { ?>
                <li>
                    <?php if ($user->isAdmin() || $user->getId() == $player->getId()) { ?>
                      <a href="index.php?url=player/edit.php&player=<?php echo $player->getId(); ?>"><?php
                    }
                    echo stripslashes($player->getNameWithNickname());
                    if ($user->isAdmin() || $user->getId() == $player->getId()) { ?>
                      </a><?php
                    }
                    ?>
                </li>
        <?php }
        }
    ?>
    </ul>
<?php
} else {
    include("components/403.php");
}
?>
