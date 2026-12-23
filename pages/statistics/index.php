<link rel="stylesheet" href="<?php echo $url_root ?>/assets/charts.css">
<style>
  .stats {
    display: grid;
    gap: 10px;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    margin: 20px 0;
  }

  .stats > div {
    background-color: #222;
    border-left: 2px solid var(--uscm-color-green);
    display: flex;
    flex-direction: column-reverse;
    padding: 10px 14px;
  }

  .stats dd {
    font-size: 2rem;
    margin: 0;
  }

  .chart {
    overflow-x: auto;
    padding: 0 20px;
  }

  .charts-css.legend {
    border: 0;
    font-size: inherit;
    justify-content: center;
    margin: 0;
    padding: 0;
  }

  .charts-css:is(.column, .bar) {
    --labels-size: 1.5rem;
    --primary-axis-color: #666;

    th {
      font-weight: normal;
      white-space: nowrap;
    }

    td {
      animation: grow .8s ease-out;
    }

    /* Hidden with opacity only, so that screen readers can read the values */
    .tooltip {
      pointer-events: none;
      visibility: visible;
    }
  }

  .charts-css.column {
    min-width: calc(var(--rows) * 34px);

    tbody {
      height: 240px;
    }

    th {
      font-size: calc(11rem / 16);
    }
  }

  .charts-css.bar {
    --labels-size: 11rem;

    th {
      justify-content: start;
    }

    tbody tr td {
      padding-block: 0;
    }

    .data {
      padding-left: 6px;
      white-space: nowrap;
    }
  }

  @keyframes grow {
    from { --size: 0; }
  }

  @property --size {
    syntax: "<number>";
    inherits: true;
    initial-value: 1;
  }

  @media (prefers-reduced-motion: reduce) {
    .charts-css td {
      animation: none !important;
    }
  }
</style>

<h1 class="heading heading-h1">Statistics</h1>

<?php
/**
 * Stacked Charts.css chart with a total for each row
 *
 * @param string $type "column" or "bar"
 * @param string $caption
 * @param string $rowHeading what the rows are
 * @param array<string, string> $series series name => CSS color
 * @param array<int|string, array<string, int|float>> $rows row label => values by series name
 */
function renderChart($type, $caption, $rowHeading, $series, $rows) {
  if (!$rows) {
    return;
  }
  // Leave some room for the total after the largest value
  $scale = (max(array_map('array_sum', $rows)) ?: 1) * 1.1;
  $colors = "";
  foreach (array_values($series) as $i => $color) {
    $colors .= "--color-" . ($i + 1) . ": $color; ";
  }
  $colors = htmlspecialchars($colors);
  ?>
  <div class="colorfont center mt-40">
    <?php echo $caption ?>
    <hr class="line">
  </div>
  <?php if (count($series) > 1) { ?>
    <ul class="charts-css legend legend-inline legend-square" style="<?php echo $colors ?>" aria-hidden="true">
      <?php foreach ($series as $name => $color) { ?>
        <li><?php echo htmlspecialchars($name) ?></li>
      <?php } ?>
    </ul>
  <?php } ?>
  <div class="chart" tabindex="0" role="region" aria-label="<?php echo $caption ?>">
    <table
      class="charts-css <?php echo $type ?> multiple stacked show-labels show-primary-axis data-outside data-spacing-4"
      style="<?php echo $colors ?>--rows: <?php echo count($rows) ?>"
    >
      <caption><?php echo $caption ?></caption>
      <thead>
      <tr>
        <th scope="col"><?php echo $rowHeading ?></th>
        <?php foreach ($series as $name => $color) { ?>
          <th scope="col"><?php echo htmlspecialchars($name) ?></th>
        <?php } ?>
        <th scope="col">Total</th>
      </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $label => $values) { ?>
        <tr>
          <th scope="row"><?php echo htmlspecialchars($label) ?></th>
          <?php foreach ($series as $name => $color) {
            $value = $values[$name] ?? 0;
            ?>
            <td style="--size: <?php echo $value / $scale ?>">
              <span class="tooltip"><?php echo htmlspecialchars("$name: $value") ?></span>
            </td>
          <?php } ?>
          <td style="--size: 0; --color: transparent"><span class="data"><?php echo array_sum($values) ?></span></td>
        </tr>
      <?php } ?>
      </tbody>
    </table>
  </div>
  <?php
}

$dbReference = getDatabaseConnection();

$rows = $dbReference->query("
  SELECT YEAR(mn.date) AS year, COALESCE(p.name_short, 'Other') AS platoon, COUNT(*) AS missions
  FROM uscm_mission_names mn
  LEFT JOIN uscm_platoon_names p ON p.id = mn.platoon_id
  WHERE mn.id > 3 AND YEAR(mn.date) > 0
  GROUP BY YEAR(mn.date), p.id, p.name_short
  ORDER BY p.id IS NULL, p.id")->fetchAll(PDO::FETCH_ASSOC);
$years = [];
$platoons = [];
if ($rows) {
  // Include the years without any missions
  $found = array_column($rows, 'year');
  $years = array_fill_keys(range(min($found), max(date('Y'), ...$found)), []);
  foreach ($rows as $row) {
    $years[$row['year']][$row['platoon']] = (int) $row['missions'];
    $platoons[$row['platoon']] = "var(--" . strtolower($row['platoon']) . "-theme-color, #f9f9f9)";
  }
}

// Users 0 and 59 own the non-player characters
$rows = $dbReference->query("
  SELECT missions, COUNT(*) AS characters, SUM(status IN ('Dead', 'Retired')) AS ended
  FROM (
    SELECT c.status, COUNT(*) AS missions
    FROM uscm_characters c
    JOIN uscm_missions m ON m.character_id = c.id
    WHERE c.userid NOT IN (0, 59)
    GROUP BY c.id
  ) careers
  GROUP BY missions")->fetchAll(PDO::FETCH_ASSOC);
$careers = $rows ? array_fill_keys(range(1, max(array_column($rows, 'missions'))), []) : [];
foreach ($rows as $row) {
  $careers[$row['missions']] = [
    "Dead or retired" => (int) $row['ended'],
    "Active or PoW" => $row['characters'] - $row['ended'],
  ];
}

$characters = $dbReference->query("
  SELECT COUNT(*) AS total, COALESCE(SUM(status = 'Dead'), 0) AS dead
  FROM uscm_characters
  WHERE userid NOT IN (0, 59)")->fetch(PDO::FETCH_ASSOC);

$missionsPerYear = array_map('array_sum', $years);
$stats = [
  "Missions" => array_sum($missionsPerYear),
  "Busiest year" => $years ? array_search(max($missionsPerYear), $missionsPerYear) : "-",
  "Player characters" => $characters['total'],
  "Player characters dead" => $characters['total'] ? round(100 * $characters['dead'] / $characters['total']) . "%" : "-",
];
?>
<dl class="stats">
  <?php foreach ($stats as $label => $value) { ?>
    <div>
      <dt><?php echo $label ?></dt>
      <dd><?php echo $value ?></dd>
    </div>
  <?php } ?>
</dl>

<?php
$green = "var(--uscm-color-green)";
$grey = "#888";

renderChart("column", "Missions per year", "Year", $platoons, $years);

renderChart("column", "Player characters by number of missions", "Missions", [
  "Dead or retired" => $grey,
  "Active or PoW" => $green,
], $careers);

// The first column is the label and the others are the values
$charts = [
  "Player characters by status" => "
    SELECT status AS 'Status', COUNT(*) AS 'Characters'
    FROM uscm_characters
    WHERE userid NOT IN (0, 59)
    GROUP BY status
    ORDER BY COUNT(*) DESC",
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

foreach ($charts as $caption => $sql) {
  $chart = [];
  foreach ($dbReference->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $heading = array_key_first($row);
    $label = array_shift($row);
    // Different people can have the same name
    while (isset($chart[$label])) {
      $label .= " ";
    }
    $chart[$label] = array_map('floatval', $row);
  }
  if ($chart) {
    $series = array_combine(array_keys($row), array_slice([$green, $grey], 0, count($row)));
    renderChart("bar", $caption, $heading, $series, $chart);
  }
}

$rows = $dbReference->query("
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
  ORDER BY SUM(m.missions) DESC, u.forname, u.lastname")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php if ($rows) { ?>
  <div class="table-wrapper mt-40">
    <table class="table">
      <caption>
        Players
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
<?php } ?>
