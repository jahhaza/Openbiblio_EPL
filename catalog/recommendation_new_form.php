<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Recommendation Management: add curated recommendation form */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "recommendations";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioRecommendationService.php");
require_once("../classes/BiblioCsrf.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if (isset($_GET["reset"])) {
    unset($_SESSION["rec_errors"]);
    unset($_SESSION["rec_post"]);
}

$errors = isset($_SESSION["rec_errors"]) ? $_SESSION["rec_errors"] : array();
$previous = isset($_SESSION["rec_post"]) ? $_SESSION["rec_post"] : null;
unset($_SESSION["rec_errors"]);
unset($_SESSION["rec_post"]);

$service = new BiblioRecommendationService();
$searchQuery = isset($_GET["q"]) ? trim((string) $_GET["q"]) : "";
$selectedBibid = 0;
if ($previous !== null && isset($previous["bibid"]) && ctype_digit((string) $previous["bibid"])) {
    $selectedBibid = (int) $previous["bibid"];
} elseif (isset($_GET["bibid"]) && ctype_digit((string) $_GET["bibid"])) {
    $selectedBibid = (int) $_GET["bibid"];
}

// If an existing recommendation already exists for a preselected bibid, redirect straight to edit
if ($previous === null && $selectedBibid > 0) {
    try {
        $existingRec = $service->getRecommendationByBibid($selectedBibid);
        if ($existingRec !== null) {
            header("Location: ../catalog/recommendation_edit_form.php?id=" . U($existingRec["recommendation_id"]));
            exit();
        }
    } catch (Exception $e) {
        error_log("recommendation_new_form precheck: " . $e->getMessage());
    }
}

$catalogResults = array();
$preselectedBib = null;
try {
    if ($selectedBibid > 0) {
        $preselectedBib = $service->getBiblioSummary($selectedBibid);
    }
    $catalogResults = $service->searchCatalog($searchQuery);
} catch (Exception $e) {
    error_log("recommendation_new_form: " . $e->getMessage());
    $errors[] = "recErrLoad";
}

$badgeLabel = $previous !== null ? $previous["badge_label"] : "Staff Pick";
$staffNote = $previous !== null ? $previous["staff_note"] : "";
$sortOrder = $previous !== null ? $previous["sort_order"] : "10";
$startDt = $previous !== null ? $previous["start_dt"] : "";
$endDt = $previous !== null ? $previous["end_dt"] : "";
$activeFlg = $previous !== null ? $previous["active_flg"] : "Y";

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("recNewTitle"); ?></h1>

<?php foreach ($errors as $errorKey) { ?>
  <p><font class="error"><?php echo $loc->getText($errorKey); ?></font></p>
<?php } ?>

<form method="GET" action="../catalog/recommendation_new_form.php">
  <table class="primary">
    <tr>
      <th align="left"><?php echo $loc->getText("recSearchBookHdr"); ?></th>
    </tr>
    <tr>
      <td class="primary">
        <input type="text" name="q" size="45" value="<?php echo H($searchQuery); ?>" placeholder="<?php echo H($loc->getText("recSearchPlaceholder")); ?>">
        <input type="submit" value="<?php echo H($loc->getText("recSearchBtn")); ?>" class="button">
      </td>
    </tr>
  </table>
</form>
<br>

<form name="newrecform" method="POST" action="../catalog/recommendation_new.php">
  <?php echo BiblioCsrf::field(); ?>
  <table class="primary">
    <tr>
      <th colspan="2" align="left"><?php echo $loc->getText("recNewTitle"); ?></th>
    </tr>
    <tr>
      <td class="primary" valign="top"><sup>*</sup> <?php echo $loc->getText("recSelectBook"); ?>:</td>
      <td class="primary" valign="top">
        <select name="bibid" required>
          <?php if ($preselectedBib !== null) { ?>
            <option value="<?php echo H($preselectedBib["bibid"]); ?>" selected>
              [#<?php echo H($preselectedBib["bibid"]); ?>] <?php echo H($preselectedBib["title"]); ?>
              <?php if (!empty($preselectedBib["author"])) { echo " — " . H($preselectedBib["author"]); } ?>
            </option>
          <?php } ?>
          <?php foreach ($catalogResults as $item) {
              if ($preselectedBib !== null && (int) $item["bibid"] === (int) $preselectedBib["bibid"]) {
                  continue;
              }
              $disabled = !empty($item["existing_rec_id"]) ? " disabled" : "";
              $isSelected = ($selectedBibid > 0 && (int) $item["bibid"] === $selectedBibid) ? " selected" : "";
          ?>
            <option value="<?php echo H($item["bibid"]); ?>"<?php echo $isSelected . $disabled; ?>>
              [#<?php echo H($item["bibid"]); ?>] <?php echo H($item["title"]); ?>
              <?php if (!empty($item["author"])) { echo " — " . H($item["author"]); } ?>
              <?php if (!empty($item["existing_rec_id"])) { echo " (already recommended)"; } ?>
            </option>
          <?php } ?>
        </select>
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
