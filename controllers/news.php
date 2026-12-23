<?php
Class NewsController {
  private $db = NULL;

  function __construct() {
    $this->db = getDatabaseConnection();
  }

  /**
   *
   * @return News[]
   */
  public function getLastYearsNews() {
    $lastyears = date("Y") - 1 . date("-m-d");
    $condition = "date > '$lastyears'";
    return $this->listOfNewsWithCondition($condition);
  }

  /**
   *
   * @return News[]
   */
  public function getNewsOlderThanAYear() {
    $lastyears = date("Y") - 1 . date("-m-d");
    $condition = "date < '$lastyears'";
    return $this->listOfNewsWithCondition($condition);
  }

  /**
   *
   * @param int $id
   * @return News|null
   */
  public function getNews($id) {
    return $this->listOfNewsWithCondition("id = " . (int) $id)[0] ?? null;
  }

  private function listOfNewsWithCondition($condition) {
    $sql = "SELECT id, date,written_by,text FROM uscm_news WHERE ". $condition . " ORDER BY date DESC, id DESC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    $listOfNews = array();
    while ( $row = $stmt->fetch(PDO::FETCH_ASSOC) ) {
      $news = new News();
      $news->setId($row['id']);
      $news->setDate($row['date']);
      $news->setWrittenBy($row['written_by']);
      $news->setText($row['text']);
      $listOfNews[] = $news;
    }
    return $listOfNews;
  }

  /**
   * Updates the news entry if it has an id, otherwise creates it
   *
   * @param News $news
   */
  public function save($news) {
    $fields = "date=:date, written_by=:writtenBy, text=:text";
    $sql = $news->getId() ? "UPDATE uscm_news SET $fields WHERE id=:id" : "INSERT INTO uscm_news SET $fields";
    $stmt = $this->db->prepare($sql);
    if ($news->getId()) {
      $stmt->bindValue(':id', $news->getId(), PDO::PARAM_INT);
    }
    $stmt->bindValue(':date', $news->getDate(), PDO::PARAM_STR);
    $stmt->bindValue(':writtenBy', $news->getWrittenBy(), PDO::PARAM_STR);
    $stmt->bindValue(':text', $news->getText(), PDO::PARAM_STR);
    $stmt->execute();
  }
}
