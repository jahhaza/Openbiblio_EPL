<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Admin Feedback Dashboard: save reply / status (POST only) */

require_once("../shared/common.php");
$tab = "admin";
$nav = "feedback";
$restrictInDemo = true;

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/FeedbackService.php");
require_once("../classes/admin/Csrf.php");
$loc = new Localize(OBIB_LOCALE, "admin_feedback");

#****************************************************************************
#*  Only accept POST requests with a valid id
#****************************************************************************
if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || !isset($_POST["id"]) || !ctype_digit((string) $_POST["id"])) {
    header("Location: ../admin/feedback_list.php");
    exit();
}
$feedbackId = (int) $_POST["id"];
$status = isset($_POST["status"]) ? (string) $_POST["status"] : "";
$staffReply = isset($_POST["staff_reply"]) ? (string) $_POST["staff_reply"] : "";

function backToFeedbackForm($feedbackId, $errors, $status, $staffReply)
{
    $_SESSION["feedback_errors"] = $errors;
    $_SESSION["feedback_post"] = array(
        "id" => $feedbackId,
        "status" => $status,
        "staff_reply" => $staffReply,
    );
    header("Location: ../admin/feedback_edit_form.php?id=" . U($feedbackId));
    exit();
}

#****************************************************************************
#*  CSRF check
#****************************************************************************
if (!Csrf::isValid(isset($_POST[Csrf::FIELD_NAME]) ? $_POST[Csrf::FIELD_NAME] : "")) {
    backToFeedbackForm($feedbackId, array("feedbackErrCsrf"), $status, $staffReply);
}

#****************************************************************************
#*  Save
#****************************************************************************
$service = new FeedbackService();
try {
    $errors = $service->save($feedbackId, $status, $staffReply, $_SESSION["userid"]);
} catch (Exception $e) {
    error_log("feedback_edit: " . $e->getMessage());
    $errors = array("feedbackErrLoad");
}

if (count($errors) > 0) {
    backToFeedbackForm($feedbackId, $errors, $status, $staffReply);
}

$_SESSION["feedback_msg"] = $loc->getText("feedbackMsgSaved", array("id" => $feedbackId));
header("Location: ../admin/feedback_list.php");
exit();
