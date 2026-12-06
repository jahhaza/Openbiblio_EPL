<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Review Moderation: approve or reject a review (POST only) */

require_once("../shared/common.php");
$tab = "admin";
$nav = "reviews";
$restrictInDemo = true;

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/ReviewService.php");
require_once("../classes/admin/Csrf.php");
$loc = new Localize(OBIB_LOCALE, "admin_review");

$service = new ReviewService();

#****************************************************************************
#*  Where to go back to: the same filter the staff member was looking at
#****************************************************************************
$returnStatus = isset($_POST["return_status"]) ? (string) $_POST["return_status"] : "pending";
if ($returnStatus !== "all" && !$service->isValidStatus($returnStatus)) {
    $returnStatus = "pending";
}
$returnUrl = "../admin/review_list.php?status=" . U($returnStatus);

#****************************************************************************
#*  Only accept POST requests with a valid id
#****************************************************************************
if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || !isset($_POST["id"]) || !ctype_digit((string) $_POST["id"])) {
    header("Location: ../admin/review_list.php");
    exit();
}
$reviewId = (int) $_POST["id"];
$action = isset($_POST["action"]) ? (string) $_POST["action"] : "";

#****************************************************************************
#*  CSRF check, then apply the action
#****************************************************************************
if (!Csrf::isValid(isset($_POST[Csrf::FIELD_NAME]) ? $_POST[Csrf::FIELD_NAME] : "")) {
    $errors = array("reviewErrCsrf");
} else {
    try {
        $errors = $service->moderate($reviewId, $action, $_SESSION["userid"]);
    } catch (Exception $e) {
        error_log("review_moderate: " . $e->getMessage());
        $errors = array("reviewErrLoad");
    }
}

if (count($errors) > 0) {
    $_SESSION["review_msg"] = $loc->getText($errors[0]);
} else {
    $msgKey = $action === "approve" ? "reviewMsgApproved" : "reviewMsgRejected";
    $_SESSION["review_msg"] = $loc->getText($msgKey, array("id" => $reviewId));
}
header("Location: " . $returnUrl);
exit();
