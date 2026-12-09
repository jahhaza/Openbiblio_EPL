<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management: add new genre form */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "genres";
$focus_form_name = "newgenreform";
$focus_form_field = "name";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioGenreService.php");
require_once("../classes/BiblioCsrf.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if (isset($_GET["reset"])) {
    unset($_SESSION["genre_errors"]);
    unset($_SESSION["genre_post"]);
}

$errors = isset($_SESSION["genre_errors"]) ? $_SESSION["genre_errors"] : array();
$previous = isset($_SESSION["genre_post"]) ? $_SESSION["genre_post"] : null;
unset($_SESSION["genre_errors"]);
unset($_SESSION["genre_post"]);

$name = $previous !== null ? $previous["name"] : "";
$code = $previous !== null ? $previous["code"] : "";
$description = $previous !== null ? $previous["description"] : "";
$sortOrder = $previous !== null ? $previous["sort_order"] : "10";
$activeFlg = $previous !== null ? $previous["active_flg"] : "Y";

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("genreNewTitle"); ?></h1>

<?php
$genreFormName = "newgenreform";
$genreFormAction = "../catalog/genre_new.php";
$genreFormTitle = $loc->getText("genreNewTitle");
$genreFormId = null;
include("../catalog/genre_form_fields.php");
?>

<?php include("../shared/footer.php"); ?>
