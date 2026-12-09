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

<?php foreach ($errors as $errorKey) { ?>
  <p><span class="error"><?php echo $loc->getText($errorKey); ?></span></p>
<?php } ?>

<form name="newgenreform" method="POST" action="../catalog/genre_new.php">
  <?php echo BiblioCsrf::field(); ?>
  <table class="primary">
    <tr>
      <th colspan="2" align="left"><?php echo $loc->getText("genreNewTitle"); ?></th>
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
