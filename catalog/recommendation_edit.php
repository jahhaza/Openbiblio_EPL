<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Recommendation Management: update handler (POST only) */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "recommendations";
$restrictInDemo = true;

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioRecommendationService.php");
require_once("../classes/BiblioCsrf.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || !isset($_POST["id"]) || !ctype_digit((string) $_POST["id"])) {
    header("Location: ../catalog/recommendation_list.php");
    exit();
}
$recId = (int) $_POST["id"];

$input = array(
    "id" => $recId,
    "badge_label" => isset($_POST["badge_label"]) ? (string) $_POST["badge_label"] : "",
    "staff_note" => isset($_POST["staff_note"]) ? (string) $_POST["staff_note"] : "",
    "sort_order" => isset($_POST["sort_order"]) ? (string) $_POST["sort_order"] : "0",
    "start_dt" => isset($_POST["start_dt"]) ? (string) $_POST["start_dt"] : "",
    "end_dt" => isset($_POST["end_dt"]) ? (string) $_POST["end_dt"] : "",
    "active_flg" => isset($_POST["active_flg"]) ? "Y" : "N",
);

if (!BiblioCsrf::isValid(isset($_POST[BiblioCsrf::FIELD_NAME]) ? $_POST[BiblioCsrf::FIELD_NAME] : "")) {
    $_SESSION["rec_errors"] = array("recErrCsrf");
    $_SESSION["rec_post"] = $input;
    header("Location: ../catalog/recommendation_edit_form.php?id=" . U($recId));
    exit();
}

$service = new BiblioRecommendationService();
try {
    $errors = $service->updateRecommendation($recId, $input, $_SESSION["userid"]);
} catch (Exception $e) {
    error_log("recommendation_edit: " . $e->getMessage());
    $errors = array("recErrLoad");
}

if (count($errors) > 0) {
    $_SESSION["rec_errors"] = $errors;
    $_SESSION["rec_post"] = $input;
    header("Location: ../catalog/recommendation_edit_form.php?id=" . U($recId));
    exit();
}

$_SESSION["rec_msg"] = $loc->getText("recMsgUpdated", array("id" => $recId));
header("Location: ../catalog/recommendation_list.php");
exit();
