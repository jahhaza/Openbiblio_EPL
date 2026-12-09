<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Review Moderation: list of reviews with approve/reject actions */

require_once("../shared/common.php");
$tab = "admin";
$nav = "reviews";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/ReviewService.php");
require_once("../classes/admin/Csrf.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "admin_review");

#****************************************************************************
#*  Read filter (default: pending = the moderation queue) and flash messages
#****************************************************************************
$service = new ReviewService();
$statusParam = isset($_GET["status"]) ? (string) $_GET["status"] : "pending";
$statusFilter = $service->isValidStatus($statusParam) ? $statusParam : null;
$filterParam = $statusFilter === null ? "all" : $statusFilter;

$flashMsg = "";
if (isset($_SESSION["review_msg"])) {
    $flashMsg = $_SESSION["review_msg"];
    unset($_SESSION["review_msg"]);
}

#****************************************************************************
#*  Load data
#****************************************************************************
$loadError = false;
$reviews = array();
$counts = array();
try {
    $counts = $service->statusCounts();
    $reviews = $service->listReviews($statusFilter);
} catch (Exception $e) {
    error_log("review_list: " . $e->getMessage());
    $loadError = true;
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("reviewTitle"); ?></h1>

<?php echo mgmtFlash($flashMsg); ?>

<?php if ($loadError) { ?>
  <p><span class="error"><?php echo $loc->getText("reviewErrLoad"); ?></span></p>
<?php } else { ?>

<p>
  <?php foreach (ReviewService::STATUSES as $status) { ?>
    <?php if ($statusFilter === $status) { ?>
      <b><?php echo $loc->getText("reviewStatus_" . $status); ?> (<?php echo H($counts[$status]); ?>)</b>
    <?php } else { ?>
      <a href="../admin/review_list.php?status=<?php echo HURL($status); ?>"><?php echo $loc->getText("reviewStatus_" . $status); ?> (<?php echo H($counts[$status]); ?>)</a>
    <?php } ?>
    |
  <?php } ?>
  <?php if ($statusFilter === null) { ?>
    <b><?php echo $loc->getText("reviewFilterAll"); ?> (<?php echo H(array_sum($counts)); ?>)</b>
  <?php } else { ?>
    <a href="../admin/review_list.php?status=all"><?php echo $loc->getText("reviewFilterAll"); ?> (<?php echo H(array_sum($counts)); ?>)</a>
  <?php } ?>
</p>

<?php if (count($reviews) == 0) { ?>
  <p><?php echo $loc->getText("reviewNone"); ?></p>
<?php } else { ?>
<table class="primary">
  <tr>
    <th valign="top"><?php echo $loc->getText("reviewColDate"); ?></th>
    <th valign="top"><?php echo $loc->getText("reviewColBook"); ?></th>
    <th valign="top"><?php echo $loc->getText("reviewColMember"); ?></th>
    <th valign="top"><?php echo $loc->getText("reviewColRating"); ?></th>
    <th valign="top"><?php echo $loc->getText("reviewColText"); ?></th>
    <th valign="top"><?php echo $loc->getText("reviewColStatus"); ?></th>
    <th valign="top"><?php echo $loc->getText("reviewColFunction"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($reviews as $review) {
  ?>
  <tr>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H(substr($review["create_dt"], 0, 16)); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php if ($review["title"] === null) { ?>
        <?php echo $loc->getText("reviewBookMissing", array("id" => $review["bibid"])); ?>
      <?php } else { ?>
        <a href="../shared/biblio_view.php?bibid=<?php echo HURL($review["bibid"]); ?>" class="<?php echo H($row_class); ?>"><?php echo H($review["title"]); ?></a>
        <?php if ($review["author"] != "") { ?>
          <br><span class="small"><?php echo H($review["author"]); ?></span>
        <?php } ?>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php if ($review["last_name"] === null) { ?>
        <?php echo $loc->getText("reviewMemberMissing", array("id" => $review["mbrid"])); ?>
      <?php } else { ?>
        <?php echo H($review["first_name"] . " " . $review["last_name"]); ?>
        <br><span class="small"><?php echo H($review["barcode_nmbr"]); ?></span>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H(str_repeat("*", (int) $review["rating"])); ?> (<?php echo H($review["rating"]); ?>/5)</td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php if ($review["review_text"] === null || $review["review_text"] === "") { ?>
        <span class="small"><?php echo $loc->getText("reviewRatingOnly"); ?></span>
      <?php } else { ?>
        <?php echo nl2br(H($review["review_text"])); ?>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php echo mgmtStatusBadge("review", $review["status"], $loc->getText("reviewStatus_" . $review["status"])); ?>
      <?php if (!empty($review["last_change_username"])) { ?>
        <br><span class="small"><?php echo $loc->getText("reviewBy"); ?> <?php echo H($review["last_change_username"]); ?></span>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>" style="white-space: nowrap;">
      <?php foreach ($service->availableActions($review["status"]) as $action) { ?>
        <form method="POST" action="../admin/review_moderate.php" style="display: inline;">
          <?php echo Csrf::field(); ?>
          <input type="hidden" name="id" value="<?php echo H($review["review_id"]); ?>">
          <input type="hidden" name="action" value="<?php echo H($action); ?>">
          <input type="hidden" name="return_status" value="<?php echo H($filterParam); ?>">
          <input type="submit" class="button" value="<?php echo H($loc->getText("reviewAction_" . $action)); ?>">
        </form>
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
