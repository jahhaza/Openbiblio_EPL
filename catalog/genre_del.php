<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management: delete genre handler (POST only) */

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

if (!BiblioCsrf::isValid(isset($_POST[BiblioCsrf::FIELD_NAME]) ? $_POST[BiblioCsrf::FIELD_NAME] : "")) {
    $_SESSION["genre_msg"] = $loc->getText("genreErrCsrf");
    header("Location: ../catalog/genre_list.php");
    exit();
}

$service = new BiblioGenreService();
try {
    $errors = $service->deleteGenre($genreId);
    if (count($errors) > 0) {
        $_SESSION["genre_msg"] = $loc->getText($errors[0]);
    } else {
        $_SESSION["genre_msg"] = $loc->getText("genreMsgDeleted");
    }
} catch (Exception $e) {
    error_log("genre_del: " . $e->getMessage());
    $_SESSION["genre_msg"] = $loc->getText("genreErrLoad");
}

header("Location: ../catalog/genre_list.php");
exit();
