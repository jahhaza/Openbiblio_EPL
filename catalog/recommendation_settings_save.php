<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Save Top-Rated Recommendation Settings (POST only) */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "recommendations";
$restrictInDemo = true;

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioRecommendationService.php");
require_once("../classes/BiblioCsrf.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../catalog/recommendation_list.php");
    exit();
}

$input = array(
    "min_rating" => isset($_POST["min_rating"]) ? (string) $_POST["min_rating"] : "",
    "min_reviews" => isset($_POST["min_reviews"]) ? (string) $_POST["min_reviews"] : "",
    "max_items" => isset($_POST["max_items"]) ? (string) $_POST["max_items"] : "",
);

if (!BiblioCsrf::isValid(isset($_POST[BiblioCsrf::FIELD_NAME]) ? $_POST[BiblioCsrf::FIELD_NAME] : "")) {
    $_SESSION["rec_errors"] = array("recErrCsrf");
    $_SESSION["rec_post"] = $input;
    header("Location: ../catalog/recommendation_list.php");
    exit();
}

$service = new BiblioRecommendationService();
try {
    $errors = $service->updateSettings($input, $_SESSION["userid"]);
} catch (Exception $e) {
    error_log("recommendation_settings_save: " . $e->getMessage());
    $errors = array("recErrLoad");
}

if (count($errors) > 0) {
    $_SESSION["rec_errors"] = $errors;
    $_SESSION["rec_post"] = $input;
} else {
    $_SESSION["rec_msg"] = $loc->getText("recMsgSettingsSaved");
}

header("Location: ../catalog/recommendation_list.php");
exit();
