<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Recommendation Management: delete handler (POST only) */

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

if (!BiblioCsrf::isValid(isset($_POST[BiblioCsrf::FIELD_NAME]) ? $_POST[BiblioCsrf::FIELD_NAME] : "")) {
    $_SESSION["rec_msg"] = $loc->getText("recErrCsrf");
    header("Location: ../catalog/recommendation_list.php");
    exit();
}

$service = new BiblioRecommendationService();
try {
    $errors = $service->deleteRecommendation($recId);
    if (count($errors) > 0) {
        $_SESSION["rec_msg"] = $loc->getText($errors[0]);
    } else {
        $_SESSION["rec_msg"] = $loc->getText("recMsgDeleted");
    }
} catch (Exception $e) {
    error_log("recommendation_del: " . $e->getMessage());
    $_SESSION["rec_msg"] = $loc->getText("recErrLoad");
}

header("Location: ../catalog/recommendation_list.php");
exit();
