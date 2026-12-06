<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Recommendation Management: confirm deletion */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "recommendations";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioRecommendationService.php");
require_once("../classes/BiblioCsrf.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if (!isset($_GET["id"]) || !ctype_digit((string) $_GET["id"])) {
    header("Location: ../catalog/recommendation_list.php");
    exit();
}
$recId = (int) $_GET["id"];

$service = new BiblioRecommendationService();
try {
    $rec = $service->getRecommendation($recId);
} catch (Exception $e) {
    error_log("recommendation_del_confirm: " . $e->getMessage());
    $rec = null;
}

if ($rec === null) {
    $_SESSION["rec_msg"] = $loc->getText("recErrNotFound");
    header("Location: ../catalog/recommendation_list.php");
    exit();
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("recDelConfirmTitle"); ?></h1>

<form name="delrecform" method="POST" action="../catalog/recommendation_del.php">
  <?php echo BiblioCsrf::field(); ?>
  <input type="hidden" name="id" value="<?php echo H($recId); ?>">
  <p><?php echo $loc->getText("recDelConfirmMsg", array("title" => $rec["title"])); ?></p>
  <input type="submit" value="<?php echo H($loc->getText("recDelConfirmBtn")); ?>" class="button">
  <input type="button" onClick="self.location='../catalog/recommendation_list.php'" value="<?php echo H($loc->getText("genreCancel")); ?>" class="button">
</form>

<?php include("../shared/footer.php"); ?>
