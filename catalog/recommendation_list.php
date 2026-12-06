<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Recommendation Management: list curated recommendations */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "recommendations";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioRecommendationService.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

$service = new BiblioRecommendationService();
$statusFilter = isset($_GET["status"]) && $service->isValidStatus($_GET["status"])
    ? $_GET["status"]
    : null;

$flashMsg = "";
if (isset($_SESSION["rec_msg"])) {
    $flashMsg = $_SESSION["rec_msg"];
    unset($_SESSION["rec_msg"]);
}

$loadError = false;
$recommendations = array();
$counts = array('Y' => 0, 'N' => 0);
try {
    if (!$service->isSchemaReady()) {
        $loadError = true;
    } else {
        $counts = $service->statusCounts();
        $recommendations = $service->listRecommendations($statusFilter);
    }
} catch (Exception $e) {
    error_log("recommendation_list: " . $e->getMessage());
    $loadError = true;
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("recTitle"); ?></h1>

<?php echo mgmtFlash($flashMsg); ?>

<?php if ($loadError) { ?>
  <p><font class="error"><?php echo $loc->getText("recErrLoad"); ?></font></p>
<?php } else { ?>

<p>
  <a href="../catalog/recommendation_new_form.php?reset=Y" class="alt1"><?php echo $loc->getText("recAddNew"); ?></a>
  | <a href="../opac/recommendations.php"><?php echo $loc->getText("opacFeaturedViewAll"); ?></a>
</p>

<?php
  $statusLabels = array();
  foreach (BiblioRecommendationService::STATUSES as $st) {
      $statusLabels[$st] = $loc->getText("recStatus_" . $st);
  }
  echo mgmtFilterBar("../catalog/recommendation_list.php", $loc->getText("recFilterAll"), $counts, $statusLabels, $statusFilter);
?>

<?php if (count($recommendations) == 0) { ?>
  <p><?php echo $loc->getText("recNone"); ?></p>
<?php } else { ?>
<table class="primary">
  <tr>
    <th colspan="2" valign="top" style="white-space: nowrap;"><?php echo $loc->getText("recColFunction"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColBook"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColBadge"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColNote"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColSchedule"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColSort"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColStatus"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($recommendations as $rec) {
        $schedule = $loc->getText("recAlways");
        if (!empty($rec["start_dt"]) || !empty($rec["end_dt"])) {
            $schedule = ($rec["start_dt"] ?: "...") . " - " . ($rec["end_dt"] ?: "...");
        }
  ?>
  <tr>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../catalog/recommendation_edit_form.php?id=<?php echo HURL($rec["recommendation_id"]); ?>" class="<?php echo H($row_class); ?>"><?php echo $loc->getText("recEdit"); ?></a>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../catalog/recommendation_del_confirm.php?id=<?php echo HURL($rec["recommendation_id"]); ?>" class="<?php echo H($row_class); ?>"><?php echo $loc->getText("recDelete"); ?></a>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../shared/biblio_view.php?bibid=<?php echo HURL($rec["bibid"]); ?>" class="<?php echo H($row_class); ?>">
        <b><?php echo H($rec["title"]); ?></b>
      </a>
      <?php if (!empty($rec["author"])) { ?>
        <br><font class="small"><?php echo H($rec["author"]); ?></font>
      <?php } ?>
      <?php if ($rec["opac_flg"] !== "Y") { ?>
        <br><font class="error"><?php echo $loc->getText("recHiddenInOpacWarn"); ?></font>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php if (!empty($rec["badge_label"])) { echo mgmtBadge($rec["badge_label"], "warning"); } ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo nl2br(H($rec["staff_note"])); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>" style="white-space: nowrap;"><?php echo H($schedule); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H($rec["sort_order"]); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo mgmtStatusBadge("recommendation", $rec["active_flg"], $loc->getText("recStatus_" . $rec["active_flg"])); ?></td>
  </tr>
  <?php
        $row_class = mgmtNextRowClass($row_class);
    }
  ?>
</table>
<?php } ?>

<?php } ?>

<?php include("../shared/footer.php"); ?>
