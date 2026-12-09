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

<?php foreach ($errors as $errorKey) { ?>
  <p><span class="error"><?php echo $loc->getText($errorKey); ?></span></p>
<?php } ?>

<form name="editgenreform" method="POST" action="../catalog/genre_edit.php">
  <?php echo BiblioCsrf::field(); ?>
  <input type="hidden" name="id" value="<?php echo H($genreId); ?>">
  <table class="primary">
    <tr>
      <th colspan="2" align="left"><?php echo $loc->getText("genreEditTitle", array("name" => $genre["name"])); ?></th>
    </tr>
    <tr>
      <td class="primary" valign="top"><sup>*</sup> <label for="genre_name"><?php echo $loc->getText("genreFieldName"); ?></label>:</td>
      <td class="primary" valign="top">
        <input type="text" id="genre_name" name="name" size="40" maxlength="<?php echo H(BiblioGenreService::NAME_MAX_LENGTH); ?>" value="<?php echo H($name); ?>" required>
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><label for="genre_code"><?php echo $loc->getText("genreFieldCode"); ?></label>:</td>
      <td class="primary" valign="top">
        <input type="text" id="genre_code" name="code" size="30" maxlength="<?php echo H(BiblioGenreService::CODE_MAX_LENGTH); ?>" value="<?php echo H($code); ?>">
        <br><span class="small"><?php echo $loc->getText("genreFieldCodeHint"); ?></span>
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><label for="genre_description"><?php echo $loc->getText("genreFieldDescription"); ?></label>:</td>
      <td class="primary" valign="top">
        <textarea id="genre_description" name="description" rows="3" cols="50" maxlength="<?php echo H(BiblioGenreService::DESC_MAX_LENGTH); ?>"><?php echo H($description); ?></textarea>
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><label for="genre_sort_order"><?php echo $loc->getText("genreFieldSort"); ?></label>:</td>
      <td class="primary" valign="top">
        <input type="number" id="genre_sort_order" name="sort_order" min="-999" max="9999" value="<?php echo H($sortOrder); ?>">
      </td>
    </tr>
    <tr>
      <td class="primary" valign="top"><label for="genre_active_flg"><?php echo $loc->getText("genreFieldActive"); ?></label>:</td>
      <td class="primary" valign="top">
        <input type="checkbox" id="genre_active_flg" name="active_flg" value="Y"<?php echo $activeFlg === "Y" ? " checked" : ""; ?>>
      </td>
    </tr>
    <tr>
      <td align="center" colspan="2" class="primary">
        <input type="submit" value="<?php echo H($loc->getText("genreSave")); ?>" class="button">
        <input type="button" onClick="self.location='../catalog/genre_list.php'" value="<?php echo H($loc->getText("genreCancel")); ?>" class="button">
      </td>
    </tr>
  </table>
</form>

<?php include("../shared/footer.php"); ?>
