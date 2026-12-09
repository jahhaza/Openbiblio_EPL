<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Admin Feedback Dashboard: view one feedback, reply and mark handled */

require_once("../shared/common.php");
$tab = "admin";
$nav = "feedback";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/FeedbackService.php");
require_once("../classes/admin/Csrf.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "admin_feedback");

if (!isset($_GET["id"]) || !ctype_digit((string) $_GET["id"])) {
    header("Location: ../admin/feedback_list.php");
    exit();
}
$feedbackId = (int) $_GET["id"];

#****************************************************************************
#*  Errors and previous input from a failed save (set by feedback_edit.php)
#****************************************************************************
$errors = array();
$previous = null;
if (isset($_SESSION["feedback_errors"]) && isset($_SESSION["feedback_post"])
    && (int) $_SESSION["feedback_post"]["id"] === $feedbackId) {
    $errors = $_SESSION["feedback_errors"];
    $previous = $_SESSION["feedback_post"];
}
unset($_SESSION["feedback_errors"]);
unset($_SESSION["feedback_post"]);

#****************************************************************************
#*  Load feedback
#****************************************************************************
$service = new FeedbackService();
try {
    $feedback = $service->getFeedback($feedbackId);
} catch (Exception $e) {
    error_log("feedback_edit_form: " . $e->getMessage());
    $feedback = null;
}
if ($feedback === null) {
    $_SESSION["feedback_msg"] = $loc->getText("feedbackErrNotFound");
    header("Location: ../admin/feedback_list.php");
    exit();
}

$allowedStatuses = $service->allowedStatuses($feedback["status"]);
$selectedStatus = $previous !== null ? $previous["status"] : $feedback["status"];
$staffReply = $previous !== null ? $previous["staff_reply"] : $feedback["staff_reply"];

require_once("../shared/header.php");
?>
<h1>
  <?php echo $loc->getText("feedbackEditTitle", array("id" => $feedbackId)); ?>
  <?php echo mgmtStatusBadge("feedback", $feedback["status"], $loc->getText("feedbackStatus_" . $feedback["status"])); ?>
</h1>

<?php foreach ($errors as $errorKey) { ?>
  <p><span class="error"><?php echo $loc->getText($errorKey); ?></span></p>
<?php } ?>

<form name="feedbackform" method="POST" action="../admin/feedback_edit.php">
  <?php echo Csrf::field(); ?>
  <input type="hidden" name="id" value="<?php echo H($feedbackId); ?>">
  <table class="primary">
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("feedbackColType"); ?></th>
      <td class="primary" valign="top"><?php echo $loc->getText("feedbackType_" . $feedback["feedback_type"]); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("feedbackColMember"); ?></th>
      <td class="primary" valign="top">
        <?php if ($feedback["last_name"] === null) { ?>
          <?php echo $loc->getText("feedbackMemberMissing", array("id" => $feedback["mbrid"])); ?>
        <?php } else { ?>
          <?php echo H($feedback["first_name"] . " " . $feedback["last_name"]); ?>
          (<?php echo H($feedback["barcode_nmbr"]); ?>)
          <?php if (!empty($feedback["member_email"])) { ?>
            <br><?php echo H($feedback["member_email"]); ?>
          <?php } ?>
        <?php } ?>
      </td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("feedbackColRating"); ?></th>
      <td class="primary" valign="top">
        <?php if ($feedback["rating"] !== null) { ?><?php echo H($feedback["rating"]); ?> / 5<?php } else { ?>&ndash;<?php } ?>
      </td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("feedbackColMessage"); ?></th>
      <td class="primary" valign="top"><?php echo nl2br(H($feedback["message"])); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("feedbackColDate"); ?></th>
      <td class="primary" valign="top"><?php echo H($feedback["create_dt"]); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("feedbackLastChange"); ?></th>
      <td class="primary" valign="top">
        <?php echo H($feedback["last_change_dt"]); ?>
        <?php if (!empty($feedback["last_change_username"])) { ?>
          <?php echo $loc->getText("feedbackBy"); ?> <?php echo H($feedback["last_change_username"]); ?>
        <?php } ?>
      </td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><label for="fb_status"><?php echo $loc->getText("feedbackColStatus"); ?></label></th>
      <td class="primary" valign="top">
        <select id="fb_status" name="status">
          <?php foreach ($allowedStatuses as $status) { ?>
            <option value="<?php echo H($status); ?>"<?php echo $selectedStatus === $status ? " selected" : ""; ?>>
              <?php echo $loc->getText("feedbackStatus_" . $status); ?>
            </option>
          <?php } ?>
        </select>
        <?php if ($feedback["feedback_type"] === "question" && $feedback["status"] === "open") { ?>
          <br><span class="small"><?php echo $loc->getText("feedbackReplyHint"); ?></span>
        <?php } ?>
      </td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><label for="fb_staff_reply"><?php echo $loc->getText("feedbackStaffReply"); ?></label></th>
      <td class="primary" valign="top">
        <textarea id="fb_staff_reply" name="staff_reply" rows="6" cols="50" maxlength="<?php echo H(FeedbackService::REPLY_MAX_LENGTH); ?>"><?php echo H($staffReply); ?></textarea>
      </td>
    </tr>
    <tr>
      <td align="center" colspan="2" class="primary">
        <input type="submit" value="<?php echo H($loc->getText("feedbackSave")); ?>" class="button">
        <a href="../admin/feedback_list.php"><?php echo $loc->getText("feedbackBack"); ?></a>
      </td>
    </tr>
  </table>
</form>

<?php include("../shared/footer.php"); ?>
