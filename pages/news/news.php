<?php
require_once("session.php");
$newsController = new NewsController();
$playerController = new PlayerController();
$user = $playerController->getCurrentUser();
?>
  <h1 class="heading heading-h1">News</h1>
  <?php
if ($user->isAdmin() || $user->isGm()) {
  if (isset($_GET['action']) && $_GET['action'] == "post") {
    if ($user->isAdmin() || $user->isGm()) {
      $newsentry = new News();
      $newsentry->setId((int) ($_POST['id'] ?? 0));
      $newsentry->setDate($_POST['date']);
      $newsentry->setWrittenBy($_POST['written_by']);
      $newsentry->setText($_POST['text']);
      $newsController->save($newsentry);
    }
  }
}

    $listOfNews = $newsController->getLastYearsNews();
    foreach ($listOfNews as $news) { ?>
      <article class="news">
        <header>
          <h2 class="heading"><?php echo $news->getDate(); ?></h2>
          <?php echo $news->getWrittenBy(); ?>
          <?php if ($user->isAdmin() || $user->isGm()) { ?>
            <a href="index.php?url=news/news.php&edit=<?php echo $news->getId(); ?>#news-form">Edit</a>
          <?php } ?>
        </header>
        <div>
          <?php echo $news->getText(); ?>
        </div>
      </article>
<?php } ?>

  <div class="p-10 center"><a href="index.php?url=news/archive.php">News archive</a></div>

  <?php if ($user->isAdmin() || $user->isGm()) {
    $editNews = isset($_GET['edit']) ? $newsController->getNews($_GET['edit']) : null;
    $formNews = $editNews ?? new News();
  ?>
    <h2 class="heading heading-h2" id="news-form"><?php echo $editNews ? "Edit news" : "Create news"; ?></h2>
    <form class="form" action="index.php?url=news/news.php&action=post" method="post">
      <?php if ($editNews) { ?>
        <input type="hidden" name="id" value="<?php echo $editNews->getId(); ?>">
      <?php } ?>
      <label for="date">
        Datum
        <input type="text" id="date" name="date" required pattern="\d{4}-\d{2}-\d{2}" value="<?php echo htmlspecialchars($formNews->getDate() ?? ""); ?>">
      </label>

      <label for="written_by">
        Skrivet av
        <input type="text" id="written_by" name="written_by" required value="<?php echo htmlspecialchars($formNews->getWrittenBy() ?? ""); ?>">
      </label>

      <label for="text">
        Text (htmlkod)<br>
        Note, to put in links within the site do it like this
        <code>
          &lt;a href="index.php?url=missions/details.php&id=224"&gt;Mission 192&lt;/a&gt;
        </code>
        <textarea name="text" rows="7" required><?php echo htmlspecialchars($formNews->getText() ?? ""); ?></textarea>
      </label>

      <input class="button" type="submit" value="<?php echo $editNews ? "Save News" : "Create News"; ?>">
    </form>
<?php } ?>
