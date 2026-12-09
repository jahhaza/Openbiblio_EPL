<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management: list of genres */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "genres";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioGenreService.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

$service = new BiblioGenreService();
$statusFilter = isset($_GET["status"]) && $service->isValidStatus($_GET["status"])
    ? $_GET["status"]
    : null;

$flashMsg = "";
if (isset($_SESSION["genre_msg"])) {
    $flashMsg = $_SESSION["genre_msg"];
    unset($_SESSION["genre_msg"]);
}

$loadError = false;
$genres = array();
$counts = array('Y' => 0, 'N' => 0);
try {
    if (!$service->isSchemaReady()) {
        $loadError = true;
    } else {
        $counts = $service->statusCounts();
        $genres = $service->listGenres($statusFilter);
    }
} catch (Exception $e) {
    error_log("genre_list: " . $e->getMessage());
    $loadError = true;
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("genreTitle"); ?></h1>

<?php echo mgmtFlash($flashMsg); ?>

<?php if ($loadError) { ?>
  <p><span class="error"><?php echo $loc->getText("genreErrLoad"); ?></span></p>
<?php } else { ?>

<p>
  <a href="../catalog/genre_new_form.php?reset=Y" class="alt1"><?php echo $loc->getText("genreAddNew"); ?></a>
</p>

<?php
  $statusLabels = array();
  foreach (BiblioGenreService::STATUSES as $st) {
      $statusLabels[$st] = $loc->getText("genreStatus_" . $st);
  }
  echo mgmtFilterBar("../catalog/genre_list.php", $loc->getText("genreFilterAll"), $counts, $statusLabels, $statusFilter);
?>

<?php if (count($genres) == 0) { ?>
  <p><?php echo $loc->getText("genreNone"); ?></p>
<?php } else { ?>
<table class="primary">
  <tr>
    <th colspan="2" valign="top" style="white-space: nowrap;"><?php echo $loc->getText("genreColFunction"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColName"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColCode"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColDescription"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColSort"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColBooks"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("genreColStatus"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($genres as $genre) {
  ?>
  <tr>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../catalog/genre_edit_form.php?id=<?php echo HURL($genre["genre_id"]); ?>" class="<?php echo H($row_class); ?>"><?php echo $loc->getText("genreEdit"); ?></a>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../catalog/genre_del_confirm.php?id=<?php echo HURL($genre["genre_id"]); ?>" class="<?php echo H($row_class); ?>"><?php echo $loc->getText("genreDelete"); ?></a>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><b><?php echo H($genre["name"]); ?></b></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><code><?php echo H($genre["code"]); ?></code></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H($genre["description"]); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H($genre["sort_order"]); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../catalog/genre_books.php?id=<?php echo HURL($genre["genre_id"]); ?>" class="<?php echo H($row_class); ?>">
        <?php echo H($genre["biblio_count"]); ?> (<?php echo $loc->getText("genreViewBooks"); ?>)
      </a>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo mgmtStatusBadge("genre", $genre["active_flg"], $loc->getText("genreStatus_" . $genre["active_flg"])); ?></td>
  </tr>
  <?php
      $row_class = mgmtNextRowClass($row_class);
    }
  ?>
</table>
<?php } ?>

<?php } ?>

<?php include("../shared/footer.php"); ?>
