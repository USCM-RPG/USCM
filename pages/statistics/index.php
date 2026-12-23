<link rel="stylesheet" href="<?php echo $url_root ?>/assets/charts.css">
<style>
  .charts-css {
    margin-top: 20px;

    th {
      font-weight: normal;
      white-space: nowrap;
    }

    .rotate {
      rotate: -67.5deg;
    }

    &.column {
      --labels-size: 2.5rem;
    }
  }
</style>

<h1 class="heading heading-h1">Statistics</h1>

<table class="charts-css column show-heading show-labels labels-align-block-center data-outside show-data-on-hover show-data-axes">
  <caption class="colorfont">
    Missions per year
    <hr class="line">
  </caption>
  <thead>
  <tr>
    <th scope="col">Year</th>
    <th scope="col">Missions</th>
  </tr>
  </thead>
  <tbody>
  <?php
  $sql = "select DATE_FORMAT(mn.date, '%Y') as year, count(id) as missions from uscm_mission_names mn where id>3 group by year order by year asc";
  $dbReference = getDatabaseConnection();
  $stmt = $dbReference->query($sql);
  $stmt->execute();
  $start=0;
  while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    ?>
    <tr>
      <th scope="row" class="rotate"><?php echo $row['year'] ?></th>
      <td style="--start: <?php echo $start / 50 ?>; --end: <?php echo $row['missions'] / 50 ?>">
        <span class="data"><?php echo $row['missions'] ?></span>
      </td>
    </tr>
    <?php
    $start=$row['missions'];
  }
  ?>
  </tbody>
</table>

<?php
// Users 0 and 59 own the non-player characters
$tables = [
  "Players" => "
    SELECT CONCAT_WS(' ', u.forname, u.lastname) AS 'Player',
      COUNT(*) AS 'Characters',
      SUM(c.status = 'Dead') AS 'Dead',
      COALESCE(SUM(m.missions), 0) AS 'Missions',
      COALESCE(SUM(m.glory), 0) AS 'Glory',
      ROUND(COALESCE(SUM(m.glory), 0) / SUM(m.missions), 2) AS 'Glory per mission',
      ROUND(AVG(COALESCE(m.missions, 0)), 1) AS 'Missions per character',
      ROUND(AVG(IF(c.status IN ('Dead', 'Retired'), COALESCE(m.missions, 0), NULL)), 1) AS 'Missions per dead or retired character'
    FROM uscm_characters c
    JOIN Users u ON u.id = c.userid
    LEFT JOIN (
      SELECT character_id, COUNT(*) AS missions, SUM(medal_glory) AS glory
      FROM uscm_missions
      LEFT JOIN uscm_medal_names mn ON mn.id = medal_id
      GROUP BY character_id
    ) m ON m.character_id = c.id
    WHERE c.userid NOT IN (0, 59)
    GROUP BY u.id
    ORDER BY SUM(m.missions) DESC, u.forname, u.lastname",
  "Player characters by status" => "
    SELECT status AS 'Status', COUNT(*) AS 'Characters'
    FROM uscm_characters
    WHERE userid NOT IN (0, 59)
    GROUP BY status
    ORDER BY COUNT(*) DESC",
  "Player characters by number of missions" => "
    SELECT missions AS 'Missions', COUNT(*) AS 'Characters', SUM(status IN ('Dead', 'Retired')) AS 'Dead or retired'
    FROM (
      SELECT c.status, COUNT(*) AS missions
      FROM uscm_characters c
      JOIN uscm_missions m ON m.character_id = c.id
      WHERE c.userid NOT IN (0, 59)
      GROUP BY c.id
    ) careers
    GROUP BY missions
    ORDER BY missions",
  "Missions per game master" => "
    SELECT CONCAT_WS(' ', u.forname, u.lastname) AS 'Game master', COUNT(*) AS 'Missions'
    FROM uscm_mission_names mn
    JOIN Users u ON u.id = mn.gm
    GROUP BY u.id
    ORDER BY COUNT(*) DESC, u.forname, u.lastname",
  "Specialties" => "
    SELECT n.specialty_name AS 'Specialty',
      SUM(c.userid NOT IN (0, 59)) AS 'Player characters',
      SUM(c.userid IN (0, 59)) AS 'Non-player characters'
    FROM uscm_characters c
    JOIN uscm_specialty s ON s.character_id = c.id
    JOIN uscm_specialty_names n ON n.id = s.specialty_name_id
    GROUP BY n.id
    ORDER BY SUM(c.userid NOT IN (0, 59)) DESC, n.specialty_name",
  "Average attributes for player characters" => "
    SELECT an.attribute_name AS 'Attribute', ROUND(AVG(a.value), 2) AS 'Average'
    FROM uscm_characters c
    JOIN uscm_attributes a ON a.character_id = c.id
    JOIN uscm_attribute_names an ON an.id = a.attribute_id
    WHERE c.userid NOT IN (0, 59) AND a.value != 0
    GROUP BY an.id
    ORDER BY an.id",
];

foreach ($tables as $caption => $sql) {
  $rows = $dbReference->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  if (!$rows) {
    continue;
  }
  ?>
  <div class="table-wrapper mt-20">
    <table class="table">
      <caption>
        <?php echo $caption ?>
        <hr class="line">
      </caption>
      <thead>
      <tr>
        <?php foreach (array_keys($rows[0]) as $heading) { ?>
          <th scope="col"><?php echo $heading ?></th>
        <?php } ?>
      </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $row) { ?>
        <tr>
          <?php foreach ($row as $value) { ?>
            <td><?php echo htmlspecialchars($value ?? "-") ?></td>
          <?php } ?>
        </tr>
      <?php } ?>
      </tbody>
    </table>
  </div>
  <?php
}
?>
