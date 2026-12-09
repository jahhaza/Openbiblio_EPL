<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

// [RE-ENGINEERING | PERBAIKAN BUG 2 + SMELL 10]
// SEBELUM : hapus bibliografi lewat GET (?bibid=..&title=..) tanpa token
//           CSRF; input, aturan, SQL, dan HTML dalam satu file; judul dari
//           URL dicetak tanpa escape.
// SESUDAH : hanya menerima POST bertoken CSRF; aturan di BiblioDeleteService;
//           SQL di BiblioDeleteRepository (prepared statement); judul diambil
//           dari database dan di-escape.

  require_once("../shared/common.php");
  $tab = "cataloging";
  $nav = "deletedone";
  $restrictInDemo = true;
  require_once("../shared/logincheck.php");
  require_once("../classes/BiblioDeleteService.php");
  require_once("../classes/BiblioCsrf.php");
  require_once("../classes/Localize.php");
  $loc = new Localize(OBIB_LOCALE,$tab);

  if ($_SERVER["REQUEST_METHOD"] !== "POST"
      || !isset($_POST["bibid"]) || !ctype_digit((string) $_POST["bibid"])) {
    header("Location: ../catalog/index.php");
    exit();
  }
  $bibid = (int) $_POST["bibid"];

  if (!BiblioCsrf::isValid(isset($_POST[BiblioCsrf::FIELD_NAME]) ? $_POST[BiblioCsrf::FIELD_NAME] : "")) {
    $result = array('errors' => array('csrfInvalid'), 'title' => '');
  } else {
    try {
      $result = (new BiblioDeleteService())->deleteBiblio($bibid);
    } catch (Exception $e) {
      error_log("biblio_del: " . $e->getMessage());
      $result = array('errors' => array('biblioDelErrFailed'), 'title' => '');
    }
  }

  require_once("../shared/header.php");
?>
<div style="text-align: center;">
<?php if (count($result['errors']) > 0) { ?>
  <p><span class="error"><?php echo H($loc->getText($result['errors'][0])); ?></span></p>
  <a href="../shared/biblio_view.php?bibid=<?php echo HURL($bibid); ?>"><?php echo $loc->getText("biblioDelConfirmReturn"); ?></a>
<?php } else { ?>
  <?php echo $loc->getText("biblioDelMsg",array("title"=>H($result['title']))); ?>
  <br><br>
  <a href="../catalog/index.php"><?php echo $loc->getText("biblioDelReturn"); ?></a>
<?php } ?>
</div>

<?php require_once("../shared/footer.php"); ?>
