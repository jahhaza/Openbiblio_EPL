<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management: form bersama untuk tambah dan edit genre.
 * [SONAR duplicated lines] dulu disalin di genre_new_form.php dan genre_edit_form.php.
 * Butuh: $loc, $errors, $name, $code, $description, $sortOrder, $activeFlg,
 *        $genreFormName, $genreFormAction, $genreFormTitle, $genreFormId (null = genre baru). */
?>
<?php foreach ($errors as $errorKey) { ?>
  <p><span class="error"><?php echo $loc->getText($errorKey); ?></span></p>
<?php } ?>

<form name="<?php echo H($genreFormName); ?>" method="POST" action="<?php echo H($genreFormAction); ?>">
  <?php echo BiblioCsrf::field(); ?>
  <?php if ($genreFormId !== null) { ?>
  <input type="hidden" name="id" value="<?php echo H($genreFormId); ?>">
  <?php } ?>
  <table class="primary">
    <tr>
      <th colspan="2" align="left"><?php echo H($genreFormTitle); ?></th>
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
