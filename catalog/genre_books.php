<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management: list bibliographies in a genre */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "genres";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioGenreService.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

if (!isset($_GET["id"]) || !ctype_digit((string) $_GET["id"])) {
    header("Location: ../catalog/genre_list.php");
    exit();
}
$genreId = (int) $_GET["id"];

$service = new BiblioGenreService();
$genre = null;
$biblios = array();
try {
    $genre = $service->getGenre($genreId);
    if ($genre !== null) {
        $biblios = $service->getBibliosInGenre($genreId, false);
    }
} catch (Exception $e) {
    error_log("genre_books: " . $e->getMessage());
}

if ($genre === null) {
    $_SESSION["genre_msg"] = $loc->getText("genreErrNotFound");
    header("Location: ../catalog/genre_list.php");
    exit();
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("genreBooksTitle", array("name" => $genre["name"])); ?></h1>

<?php if (!empty($genre["description"])) { ?>
  <p><?php echo H($genre["description"]); ?></p>
<?php } ?>

<p>
  <a href="../catalog/genre_list.php"><?php echo $loc->getText("genreBackToList"); ?></a>
  | <a href="../catalog/genre_edit_form.php?id=<?php echo HURL($genreId); ?>"><?php echo $loc->getText("genreEdit"); ?></a>
</p>

<?php if (count($biblios) == 0) { ?>
  <p><?php echo $loc->getText("genreBooksNone"); ?></p>
<?php } else { ?>
<table class="primary">
  <tr>
    <th valign="top" align="left"><?php echo $loc->getText("genreColFunction"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColBibTitle"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColBibAuthor"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColBibCall"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColBibOpac"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($biblios as $bib) {
        $callNo = trim($bib["call_nmbr1"] . " " . $bib["call_nmbr2"] . " " . $bib["call_nmbr3"]);
  ?>
  <tr>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../shared/biblio_view.php?bibid=<?php echo HURL($bib["bibid"]); ?>" class="<?php echo H($row_class); ?>">view</a>
      | <a href="../catalog/biblio_edit.php?bibid=<?php echo HURL($bib["bibid"]); ?>" class="<?php echo H($row_class); ?>"><?php echo $loc->getText("genreEdit"); ?></a>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <b><?php echo H($bib["title"]); ?></b>
      <?php if (!empty($bib["title_remainder"])) { ?>
        : <?php echo H($bib["title_remainder"]); ?>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H($bib["author"]); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H($callNo); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo mgmtStatusBadge("flag", $bib["opac_flg"], $bib["opac_flg"]); ?></td>
  </tr>
  <?php
        $row_class = mgmtNextRowClass($row_class);
    }
  ?>
</table>
<?php } ?>

<?php include("../shared/footer.php"); ?>
