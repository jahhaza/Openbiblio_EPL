<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management: edit genre form */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "genres";
$focus_form_name = "editgenreform";
$focus_form_field = "name";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioGenreService.php");
require_once("../classes/BiblioCsrf.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if (!isset($_GET["id"]) || !ctype_digit((string) $_GET["id"])) {
    header("Location: ../catalog/genre_list.php");
    exit();
}
$genreId = (int) $_GET["id"];

$errors = array();
$previous = null;
if (isset($_SESSION["genre_errors"]) && isset($_SESSION["genre_post"])
    && isset($_SESSION["genre_post"]["id"]) && (int) $_SESSION["genre_post"]["id"] === $genreId) {
    $errors = $_SESSION["genre_errors"];
    $previous = $_SESSION["genre_post"];
}
unset($_SESSION["genre_errors"]);
unset($_SESSION["genre_post"]);

$service = new BiblioGenreService();
try {
    $genre = $service->getGenre($genreId);
} catch (Exception $e) {
    error_log("genre_edit_form: " . $e->getMessage());
    $genre = null;
}

if ($genre === null) {
    $_SESSION["genre_msg"] = $loc->getText("genreErrNotFound");
    header("Location: ../catalog/genre_list.php");
    exit();
}

$name = $previous !== null ? $previous["name"] : $genre["name"];
$code = $previous !== null ? $previous["code"] : $genre["code"];
$description = $previous !== null ? $previous["description"] : $genre["description"];
$sortOrder = $previous !== null ? $previous["sort_order"] : $genre["sort_order"];
$activeFlg = $previous !== null ? $previous["active_flg"] : $genre["active_flg"];

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("genreEditTitle", array("name" => $genre["name"])); ?></h1>

<?php
$genreFormName = "editgenreform";
$genreFormAction = "../catalog/genre_edit.php";
$genreFormTitle = $loc->getText("genreEditTitle", array("name" => $genre["name"]));
$genreFormId = $genreId;
include("../catalog/genre_form_fields.php");
?>

<?php include("../shared/footer.php"); ?>
