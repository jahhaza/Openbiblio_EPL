<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management: update genre handler (POST only) */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "genres";
$restrictInDemo = true;

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioGenreService.php");
require_once("../classes/BiblioCsrf.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || !isset($_POST["id"]) || !ctype_digit((string) $_POST["id"])) {
    header("Location: ../catalog/genre_list.php");
    exit();
}
$genreId = (int) $_POST["id"];

$input = array(
    "id" => $genreId,
    "name" => isset($_POST["name"]) ? (string) $_POST["name"] : "",
    "code" => isset($_POST["code"]) ? (string) $_POST["code"] : "",
    "description" => isset($_POST["description"]) ? (string) $_POST["description"] : "",
    "sort_order" => isset($_POST["sort_order"]) ? (string) $_POST["sort_order"] : "0",
    "active_flg" => isset($_POST["active_flg"]) ? "Y" : "N",
);

if (!BiblioCsrf::isValid(isset($_POST[BiblioCsrf::FIELD_NAME]) ? $_POST[BiblioCsrf::FIELD_NAME] : "")) {
    $_SESSION["genre_errors"] = array("genreErrCsrf");
    $_SESSION["genre_post"] = $input;
    header("Location: ../catalog/genre_edit_form.php?id=" . U($genreId));
    exit();
}

$service = new BiblioGenreService();
try {
    $errors = $service->updateGenre($genreId, $input, $_SESSION["userid"]);
} catch (Exception $e) {
    error_log("genre_edit: " . $e->getMessage());
    $errors = array("genreErrLoad");
}

if (count($errors) > 0) {
    $_SESSION["genre_errors"] = $errors;
    $_SESSION["genre_post"] = $input;
    header("Location: ../catalog/genre_edit_form.php?id=" . U($genreId));
    exit();
}

$_SESSION["genre_msg"] = $loc->getText("genreMsgUpdated", array("name" => trim($input["name"])));
header("Location: ../catalog/genre_list.php");
exit();
