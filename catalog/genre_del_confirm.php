<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management: confirm genre deletion */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "genres";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioGenreService.php");
require_once("../classes/BiblioCsrf.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if (!isset($_GET["id"]) || !ctype_digit((string) $_GET["id"])) {
    header("Location: ../catalog/genre_list.php");
    exit();
}
$genreId = (int) $_GET["id"];

$service = new BiblioGenreService();
try {
    $genre = $service->getGenre($genreId);
} catch (Exception $e) {
    error_log("genre_del_confirm: " . $e->getMessage());
    $genre = null;
}

if ($genre === null) {
    $_SESSION["genre_msg"] = $loc->getText("genreErrNotFound");
    header("Location: ../catalog/genre_list.php");
    exit();
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("genreDelConfirmTitle"); ?></h1>

<form name="delgenreform" method="POST" action="../catalog/genre_del.php">
  <?php echo BiblioCsrf::field(); ?>
  <input type="hidden" name="id" value="<?php echo H($genreId); ?>">
  <p>
    <?php echo $loc->getText("genreDelConfirmMsg", array(
        "name" => $genre["name"],
        "count" => $genre["biblio_count"],
    )); ?>
  </p>
  <input type="submit" value="<?php echo H($loc->getText("genreDelConfirmBtn")); ?>" class="button">
  <input type="button" onClick="self.location='../catalog/genre_list.php'" value="<?php echo H($loc->getText("genreCancel")); ?>" class="button">
</form>

<?php include("../shared/footer.php"); ?>
