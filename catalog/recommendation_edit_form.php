<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Recommendation Management: edit recommendation form */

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

$errors = array();
$previous = null;
if (isset($_SESSION["rec_errors"]) && isset($_SESSION["rec_post"])
    && isset($_SESSION["rec_post"]["id"]) && (int) $_SESSION["rec_post"]["id"] === $recId) {
    $errors = $_SESSION["rec_errors"];
    $previous = $_SESSION["rec_post"];
}
unset($_SESSION["rec_errors"]);
unset($_SESSION["rec_post"]);

$service = new BiblioRecommendationService();
try {
    $rec = $service->getRecommendation($recId);
} catch (Exception $e) {
    error_log("recommendation_edit_form: " . $e->getMessage());
    $rec = null;
}

if ($rec === null) {
    $_SESSION["rec_msg"] = $loc->getText("recErrNotFound");
    header("Location: ../catalog/recommendation_list.php");
    exit();
}

$badgeLabel = $previous !== null ? $previous["badge_label"] : $rec["badge_label"];
$staffNote = $previous !== null ? $previous["staff_note"] : $rec["staff_note"];
$sortOrder = $previous !== null ? $previous["sort_order"] : $rec["sort_order"];
$startDt = $previous !== null ? $previous["start_dt"] : $rec["start_dt"];
$endDt = $previous !== null ? $previous["end_dt"] : $rec["end_dt"];
$activeFlg = $previous !== null ? $previous["active_flg"] : $rec["active_flg"];

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("recEditTitle", array("id" => $recId)); ?></h1>

<?php foreach ($errors as $errorKey) { ?>
  <p><font class="error"><?php echo $loc->getText($errorKey); ?></font></p>
<?php } ?>

<form name="editrecform" method="POST" action="../catalog/recommendation_edit.php">
  <?php echo BiblioCsrf::field(); ?>
  <input type="hidden" name="id" value="<?php echo H($recId); ?>">
  <table class="primary">
    <tr>
      <th colspan="2" align="left"><?php echo $loc->getText("recEditTitle", array("id" => $recId)); ?></th>
    </tr>
    <tr>
      <td class="primary" valign="top"><?php echo $loc->getText("recColBook"); ?>:</td>
      <td class="primary" valign="top">
        <a href="../shared/biblio_view.php?bibid=<?php echo HURL($rec["bibid"]); ?>">
          <b><?php echo H($rec["title"]); ?></b>
        </a>
        <?php if (!empty($rec["author"])) { ?>
          — <?php echo H($rec["author"]); ?>
        <?php } ?>
        <?php if ($rec["opac_flg"] !== "Y") { ?>
          <br><font class="error"><?php echo $loc->getText("recHiddenInOpacWarn"); ?></font>
        <?php } ?>
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><?php echo $loc->getText("recFieldBadge"); ?>:</td>
      <td class="primary" valign="top">
        <input type="text" name="badge_label" size="30" maxlength="<?php echo H(BiblioRecommendationService::BADGE_MAX_LENGTH); ?>" value="<?php echo H($badgeLabel); ?>">
        <br><font class="small"><?php echo $loc->getText("recFieldBadgeHint"); ?></font>
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><?php echo $loc->getText("recFieldNote"); ?>:</td>
      <td class="primary" valign="top">
        <textarea name="staff_note" rows="4" cols="55" maxlength="<?php echo H(BiblioRecommendationService::NOTE_MAX_LENGTH); ?>"><?php echo H($staffNote); ?></textarea>
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><?php echo $loc->getText("recFieldSort"); ?>:</td>
      <td class="primary" valign="top">
        <input type="number" name="sort_order" min="-999" max="9999" value="<?php echo H($sortOrder); ?>">
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><?php echo $loc->getText("recFieldStartDt"); ?>:</td>
      <td class="primary" valign="top">
        <input type="date" name="start_dt" value="<?php echo H($startDt); ?>">
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><?php echo $loc->getText("recFieldEndDt"); ?>:</td>
      <td class="primary" valign="top">
        <input type="date" name="end_dt" value="<?php echo H($endDt); ?>">
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><?php echo $loc->getText("recFieldActive"); ?>:</td>
      <td class="primary" valign="top">
        <input type="checkbox" name="active_flg" value="Y"<?php echo $activeFlg === "Y" ? " checked" : ""; ?>>
      </td>
    </tr>
    <tr>
      <td align="center" colspan="2" class="primary">
        <input type="submit" value="<?php echo H($loc->getText("recSave")); ?>" class="button">
        <input type="button" onClick="self.location='../catalog/recommendation_list.php'" value="<?php echo H($loc->getText("genreCancel")); ?>" class="button">
      </td>
    </tr>
  </table>
</form>

<?php include("../shared/footer.php"); ?>
