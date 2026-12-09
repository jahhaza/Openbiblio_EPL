<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Exclude or Restore a book in Top-Rated Recommendations (POST only) */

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
    || !isset($_POST["bibid"]) || !ctype_digit((string) $_POST["bibid"])) {
    header("Location: ../catalog/recommendation_list.php");
    exit();
}

$bibid = (int) $_POST["bibid"];
$action = isset($_POST["action"]) ? (string) $_POST["action"] : "";
$returnStatus = isset($_POST["return_status"]) ? (string) $_POST["return_status"] : "";

$redirectUrl = "../catalog/recommendation_list.php";
if (in_array($returnStatus, array("shown", "excluded", "below_threshold", "opac_off", "over_limit"), true)) {
    $redirectUrl .= "?status=" . U($returnStatus);
}

if (!BiblioCsrf::isValid(isset($_POST[BiblioCsrf::FIELD_NAME]) ? $_POST[BiblioCsrf::FIELD_NAME] : "")) {
    $_SESSION["rec_msg"] = $loc->getText("recErrCsrf");
    header("Location: " . $redirectUrl);
    exit();
}

$service = new BiblioRecommendationService();
try {
    if ($action === "exclude") {
        $service->toggleExclusion($bibid, true, $_SESSION["userid"]);
        $_SESSION["rec_msg"] = $loc->getText("recMsgExcluded");
    } elseif ($action === "restore") {
        $service->toggleExclusion($bibid, false, $_SESSION["userid"]);
        $_SESSION["rec_msg"] = $loc->getText("recMsgRestored");
    }
} catch (Exception $e) {
    error_log("recommendation_toggle: " . $e->getMessage());
    $_SESSION["rec_msg"] = $loc->getText("recErrLoad");
}

header("Location: " . $redirectUrl);
exit();
