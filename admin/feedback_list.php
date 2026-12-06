<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Admin Feedback Dashboard: summary and list */

require_once("../shared/common.php");
$tab = "admin";
$nav = "feedback";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/FeedbackService.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "admin_feedback");

#****************************************************************************
#*  Read filters (default: open feedback of all types) and flash message
#****************************************************************************
$service = new FeedbackService();
$typeParam = isset($_GET["type"]) ? (string) $_GET["type"] : "all";
$typeFilter = $service->isValidType($typeParam) ? $typeParam : null;
$statusParam = isset($_GET["status"]) ? (string) $_GET["status"] : "open";
$statusFilter = $service->isValidStatus($statusParam) ? $statusParam : null;

$typeArg = $typeFilter === null ? "all" : $typeFilter;
$statusArg = $statusFilter === null ? "all" : $statusFilter;

function feedbackListUrl($type, $status)
{
    return "../admin/feedback_list.php?type=" . U($type) . "&status=" . U($status);
}

$flashMsg = "";
if (isset($_SESSION["feedback_msg"])) {
    $flashMsg = $_SESSION["feedback_msg"];
    unset($_SESSION["feedback_msg"]);
}

#****************************************************************************
#*  Load data
#****************************************************************************
$loadError = false;
$summary = array();
$items = array();
try {
    $summary = $service->summary();
    $items = $service->listFeedback($typeFilter, $statusFilter);
} catch (Exception $e) {
    error_log("feedback_list: " . $e->getMessage());
    $loadError = true;
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("feedbackTitle"); ?></h1>

<?php echo mgmtFlash($flashMsg); ?>

<?php if ($loadError) { ?>
  <p><font class="error"><?php echo $loc->getText("feedbackErrLoad"); ?></font></p>
<?php } else { ?>

<!-- Summary -->
<table class="primary">
  <tr>
    <th valign="top"><?php echo $loc->getText("feedbackColType"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackSumOpen"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackSumTotal"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackSumAvgRating"); ?></th>
  </tr>
  <?php foreach (FeedbackService::TYPES as $type) { ?>
  <tr>
    <td valign="top" class="primary">
      <a href="<?php echo H(feedbackListUrl($type, "open")); ?>"><?php echo $loc->getText("feedbackType_" . $type); ?></a>
    </td>
    <td valign="top" class="primary"><b><?php echo H($summary[$type]["open"]); ?></b></td>
    <td valign="top" class="primary"><?php echo H($summary[$type]["total"]); ?></td>
    <td valign="top" class="primary">
      <?php if (!in_array($type, FeedbackService::RATED_TYPES, true)) { ?>
        &ndash;
      <?php } elseif ($summary[$type]["avg_rating"] === null) { ?>
        <?php echo $loc->getText("feedbackNoRatings"); ?>
      <?php } else { ?>
        <?php echo H(number_format($summary[$type]["avg_rating"], 1)); ?> / 5
        <font class="small">(<?php echo $loc->getText("feedbackRatingCount", array("count" => $summary[$type]["rated"])); ?>)</font>
      <?php } ?>
    </td>
  </tr>
  <?php } ?>
</table>
<br>

<!-- Filters -->
<p>
  <?php echo $loc->getText("feedbackColType"); ?>:
  <?php foreach (array_merge(array("all"), FeedbackService::TYPES) as $type) { ?>
    <?php $label = $type === "all" ? $loc->getText("feedbackFilterAll") : $loc->getText("feedbackType_" . $type); ?>
    <?php if ($typeArg === $type) { ?>
      <b><?php echo $label; ?></b>
    <?php } else { ?>
      <a href="<?php echo H(feedbackListUrl($type, $statusArg)); ?>"><?php echo $label; ?></a>
    <?php } ?>
    <?php if ($type !== "facility") { ?>|<?php } ?>
  <?php } ?>
  <br>
  <?php echo $loc->getText("feedbackColStatus"); ?>:
  <?php foreach (array_merge(FeedbackService::STATUSES, array("all")) as $status) { ?>
    <?php $label = $status === "all" ? $loc->getText("feedbackFilterAll") : $loc->getText("feedbackStatus_" . $status); ?>
    <?php if ($statusArg === $status) { ?>
      <b><?php echo $label; ?></b>
    <?php } else { ?>
      <a href="<?php echo H(feedbackListUrl($typeArg, $status)); ?>"><?php echo $label; ?></a>
    <?php } ?>
    <?php if ($status !== "all") { ?>|<?php } ?>
  <?php } ?>
</p>

<!-- List -->
<?php if (count($items) == 0) { ?>
  <p><?php echo $loc->getText("feedbackNone"); ?></p>
<?php } else { ?>
<table class="primary">
  <tr>
    <th valign="top"><?php echo $loc->getText("feedbackColFunction"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackColDate"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackColType"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackColMember"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackColRating"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackColMessage"); ?></th>
    <th valign="top"><?php echo $loc->getText("feedbackColStatus"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($items as $item) {
  ?>
  <tr>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../admin/feedback_edit_form.php?id=<?php echo HURL($item["feedback_id"]); ?>" class="<?php echo H($row_class); ?>"><?php echo $loc->getText("feedbackView"); ?></a>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H(substr($item["create_dt"], 0, 16)); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo mgmtStatusBadge("feedback_type", $item["feedback_type"], $loc->getText("feedbackType_" . $item["feedback_type"])); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php if ($item["last_name"] === null) { ?>
        <?php echo $loc->getText("feedbackMemberMissing", array("id" => $item["mbrid"])); ?>
      <?php } else { ?>
        <?php echo H($item["first_name"] . " " . $item["last_name"]); ?>
        <br><font class="small"><?php echo H($item["barcode_nmbr"]); ?></font>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php if ($item["rating"] !== null) { ?><?php echo H($item["rating"]); ?>/5<?php } else { ?>&ndash;<?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo nl2br(H($item["message"])); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php echo mgmtStatusBadge("feedback", $item["status"], $loc->getText("feedbackStatus_" . $item["status"])); ?>
      <?php if ($item["feedback_type"] === "question" && $item["staff_reply"] !== null) { ?>
        <br><font class="small"><?php echo $loc->getText("feedbackReplied"); ?></font>
      <?php } ?>
    </td>
  </tr>
  <?php
      $row_class = mgmtNextRowClass($row_class);
    }
  ?>
</table>
<?php } ?>

<?php } ?>

<?php include("../shared/footer.php"); ?>
