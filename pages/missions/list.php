<h1 class="heading heading-h1">
  Missions
  <?php if ($_SESSION['level']>=2) { ?>
    <span class="span">
      <a href="index.php?url=missions/create.php">Create mission</a>
    </span>
  <?php } ?>
</h1>

<?php
$missionController = new MissionController();
$labels = ['tag' => 'Tags', 'terrain' => 'Terrain', 'gm' => 'GM'];
$options = ['tag' => [], 'terrain' => [], 'gm' => $missionController->getMissionGms()];
foreach ((new TagController())->getAllTags() as $tag) {
  $options['tag'][$tag->getId()] = $tag->getName();
}
foreach ((new ExpertiseController())->getAllTerrain() as $type) {
  $options['terrain'][$type->getId()] = $type->getName();
}
asort($options['terrain']);

$selected = [];
foreach ($options as $key => $items) {
  // Existing links use a single ID. Filter links can supply several.
  $ids = array_filter((array) ($_GET[$key] ?? []), 'is_string');
  $selected[$key] = array_values(array_intersect(array_keys($items), $ids));
}
$missions = $missionController->getMissions($selected['tag'], $selected['terrain'], $selected['gm']);
?>

<details class="details mission-filter"<?php if (array_filter($selected) || isset($_GET['filter'])) echo ' open'; ?>>
  <summary>Filter missions</summary>
  <?php foreach ($labels as $key => $label) { ?>
    <div class="mission-filter-group" role="group" aria-labelledby="filter-<?php echo $key; ?>">
      <span id="filter-<?php echo $key; ?>">
        <?php echo $label; ?>
        <?php if ($selected[$key]) { ?>(<?php echo count($selected[$key]); ?> selected)<?php } ?>
      </span>
      <?php foreach ($options[$key] as $id => $name) {
        $next = $selected;
        $active = in_array($id, $selected[$key], true);
        if ($active) {
          $next[$key] = array_values(array_diff($selected[$key], [$id]));
        } else {
          $next[$key][] = $id;
        }
        $query = array_filter($next) ? http_build_query($next) : 'filter=1';
        ?>
        <a href="index.php?url=missions/list.php&amp;<?php echo htmlspecialchars($query); ?>"
           <?php if ($active) echo 'aria-current="true"'; ?>><?php echo htmlspecialchars($name); ?></a>
      <?php } ?>
    </div>
  <?php } ?>
</details>

<?php if (!$missions) { ?>
  <p>No missions match the selected filters.</p>
<?php } ?>
<ul class="list">
<?php foreach ($missions as $mission) { ?>
  <li>
    <span class="tag tag-<?php echo strtolower($mission->getPlatoonShortName());?>"><?php echo $mission->getPlatoonShortName();?></span>
    <a
      href="index.php?url=missions/details.php&id=<?php echo $mission->getId();?>"
    >
      <?php echo $mission->getShortName();?>
</a>
    <span>
      <?php echo $mission->getName();?>
    </span>
  </li>
<?php } ?>
</ul>
