<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Top-Rated Recommendation Management dashboard */

require_once("../shared/common.php");
$tab = "cataloging";
$nav = "recommendations";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/BiblioRecommendationService.php");
require_once("../classes/BiblioCsrf.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "bibliography_management");

$validStatuses = array("shown", "excluded", "below_threshold", "opac_off", "over_limit");
$statusFilter = (isset($_GET["status"]) && in_array($_GET["status"], $validStatuses, true))
    ? $_GET["status"]
    : null;

$flashMsg = "";
if (isset($_SESSION["rec_msg"])) {
    $flashMsg = $_SESSION["rec_msg"];
    unset($_SESSION["rec_msg"]);
}
$errors = isset($_SESSION["rec_errors"]) ? $_SESSION["rec_errors"] : array();
$previous = isset($_SESSION["rec_post"]) ? $_SESSION["rec_post"] : null;
unset($_SESSION["rec_errors"]);
unset($_SESSION["rec_post"]);

$service = new BiblioRecommendationService();
$loadError = false;
$settings = array("min_rating" => 3.50, "min_reviews" => 1, "max_items" => 10);
$counts = array("shown" => 0, "excluded" => 0, "below_threshold" => 0, "opac_off" => 0, "over_limit" => 0);
$items = array();

try {
    if (!$service->isSchemaReady()) {
        $loadError = true;
    } else {
        $data = $service->listRatedForAdmin($statusFilter);
        $settings = $data["settings"];
        $counts = $data["counts"];
        $items = $data["items"];
    }
} catch (Exception $e) {
    error_log("recommendation_list: " . $e->getMessage());
    $loadError = true;
}

$minRatingVal = $previous !== null ? $previous["min_rating"] : number_format((float) $settings["min_rating"], 2, ".", "");
$minReviewsVal = $previous !== null ? $previous["min_reviews"] : (string) $settings["min_reviews"];
$maxItemsVal = $previous !== null ? $previous["max_items"] : (string) $settings["max_items"];

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("recTitle"); ?></h1>

<?php echo mgmtFlash($flashMsg); ?>
<?php foreach ($errors as $errorKey) { ?>
  <p><span class="error"><?php echo $loc->getText($errorKey); ?></span></p>
<?php } ?>

<?php if ($loadError) { ?>
  <p><span class="error"><?php echo $loc->getText("recErrLoad"); ?></span></p>
<?php } else { ?>

<p>
  <a href="../opac/recommendations.php"><?php echo $loc->getText("opacFeaturedViewAll"); ?></a>
  | <a href="../admin/review_list.php"><?php echo $loc->getText("recReviewModLink"); ?></a>
</p>

<!-- Top-Rated Threshold Settings -->
<form method="POST" action="../catalog/recommendation_settings_save.php">
  <?php echo BiblioCsrf::field(); ?>
  <table class="primary">
    <tr>
      <th colspan="2" align="left"><?php echo $loc->getText("recTopSettingsHdr"); ?></th>
    </tr>
    <tr>
      <td colspan="2" class="primary">
        <span class="small"><?php echo $loc->getText("recTopSettingsHint"); ?></span>
      </td>
    </tr>
    <tr>
      <td class="primary"><label for="rec_min_rating"><?php echo $loc->getText("recFieldMinRating"); ?></label>:</td>
      <td class="primary">
        <input type="number" id="rec_min_rating" name="min_rating" step="0.1" min="1.0" max="5.0" value="<?php echo H($minRatingVal); ?>" required>
      </td>
    </tr>
    <tr>
      <td class="primary"><label for="rec_min_reviews"><?php echo $loc->getText("recFieldMinReviews"); ?></label>:</td>
      <td class="primary">
        <input type="number" id="rec_min_reviews" name="min_reviews" min="1" max="100" value="<?php echo H($minReviewsVal); ?>" required>
      </td>
    </tr>
    <tr>
      <td class="primary"><label for="rec_max_items"><?php echo $loc->getText("recFieldMaxItems"); ?></label>:</td>
      <td class="primary">
        <input type="number" id="rec_max_items" name="max_items" min="1" max="50" value="<?php echo H($maxItemsVal); ?>" required>
      </td>
    </tr>
    <tr>
      <td colspan="2" align="center" class="primary">
        <input type="submit" value="<?php echo H($loc->getText("recSaveSettings")); ?>" class="button">
      </td>
    </tr>
  </table>
</form>
<br>

<?php
  $statusLabels = array();
  foreach ($validStatuses as $st) {
      $statusLabels[$st] = $loc->getText("recTopStatus_" . $st);
  }
  echo mgmtFilterBar("../catalog/recommendation_list.php", $loc->getText("recFilterAll"), $counts, $statusLabels, $statusFilter);
?>

<?php if (count($items) == 0) { ?>
  <p><?php echo $loc->getText("recTopNone"); ?></p>
<?php } else { ?>
<table class="primary">
  <tr>
    <th valign="top" align="left"><?php echo $loc->getText("recColRank"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColBook"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("biblioViewGenres"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColRating"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColReviews"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColStatus"); ?></th>
    <th valign="top" align="left"><?php echo $loc->getText("recColFunction"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($items as $item) {
        $isExcluded = ((int) $item["is_excluded"] === 1);
  ?>
  <tr>
    <td valign="top" class="<?php echo H($row_class); ?>" style="white-space: nowrap;">
      <?php if ($item["opac_rank"] !== null) { ?>
        <?php echo mgmtBadge("#" . $item["opac_rank"], "warning"); ?>
      <?php } else { ?>
        &ndash;
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../shared/biblio_view.php?bibid=<?php echo HURL($item["bibid"]); ?>" class="<?php echo H($row_class); ?>">
        <b><?php echo H($item["title"]); ?></b>
      </a>
      <?php if (!empty($item["author"])) { ?>
        <br><span class="small"><?php echo H($item["author"]); ?></span>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php if (!empty($item["genres"])) { ?>
        <?php foreach ($item["genres"] as $gIdx => $g) { ?>
          <?php if ($gIdx > 0) echo ", "; ?>
          <a href="../catalog/genre_books.php?id=<?php echo HURL($g["genre_id"]); ?>" class="<?php echo H($row_class); ?>"><?php echo H($g["name"]); ?></a>
        <?php } ?>
      <?php } else { ?>
        <span class="small">&ndash;</span>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>" style="white-space: nowrap;">
      <?php echo mgmtBadge(number_format((float) $item["avg_rating"], 2) . " / 5", "warning"); ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H($item["review_count"]); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>" style="white-space: nowrap;">
      <?php echo mgmtStatusBadge("top_rec", $item["rec_status"], $loc->getText("recTopStatus_" . $item["rec_status"])); ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>" style="white-space: nowrap;">
      <form method="POST" action="../catalog/recommendation_toggle.php" style="display: inline;">
        <?php echo BiblioCsrf::field(); ?>
        <input type="hidden" name="bibid" value="<?php echo H($item["bibid"]); ?>">
        <input type="hidden" name="action" value="<?php echo $isExcluded ? "restore" : "exclude"; ?>">
        <input type="hidden" name="return_status" value="<?php echo H($statusFilter !== null ? $statusFilter : ""); ?>">
        <input type="submit" class="button" value="<?php echo H($loc->getText($isExcluded ? "recActionRestore" : "recActionExclude")); ?>">
      </form>
    </td>
  </tr>
  <?php
        $row_class = mgmtNextRowClass($row_class);
    }
  ?>
</table>
<?php } ?>

<?php } ?>

<?php include("../shared/footer.php"); ?>
