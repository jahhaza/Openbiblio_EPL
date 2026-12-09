<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - OPAC homepage widget for Top-Rated Recommendations & Genres */

require_once("../classes/BiblioRecommendationService.php");
require_once("../classes/BiblioGenreService.php");
require_once("../classes/Localize.php");
require_once("../shared/mgmt_ui.php");

(function () {
    try {
        $bmLoc = new Localize(OBIB_LOCALE, "bibliography_management");
        $recSvc = new BiblioRecommendationService();
        $genreSvc = new BiblioGenreService();

        $topRated = $recSvc->isSchemaReady() ? $recSvc->listTopRatedForOpac(4) : array();
        $genres = $genreSvc->isSchemaReady() ? $genreSvc->listActiveForOpac() : array();

        if (count($topRated) === 0 && count($genres) === 0) {
            return;
        }
?>
<br>
<?php if (count($topRated) > 0) { ?>
<table class="primary" style="width: 100%; max-width: 900px;">
  <tr>
    <th align="left" colspan="3">
      <?php echo $bmLoc->getText("opacFeaturedHdr"); ?>
      &nbsp;|&nbsp;
      <a href="../opac/recommendations.php" style="font-weight: normal; text-decoration: underline;">
        <?php echo $bmLoc->getText("opacFeaturedViewAll"); ?>
      </a>
    </th>
  </tr>
  <?php
    $rowClass = "primary";
    foreach ($topRated as $idx => $item) {
        $rank = $idx + 1;
        $ratingText = number_format((float) $item["avg_rating"], 1) . " / 5";
  ?>
  <tr>
    <td class="<?php echo H($rowClass); ?>" valign="top" style="white-space: nowrap; width: 150px;">
      <?php echo mgmtBadge("#" . $rank, "info"); ?>
      <?php echo mgmtBadge($ratingText, "warning"); ?>
    </td>
    <td class="<?php echo H($rowClass); ?>" valign="top">
      <a href="../shared/biblio_view.php?bibid=<?php echo HURL($item["bibid"]); ?>&amp;tab=opac">
        <b><?php echo H($item["title"]); ?></b>
      </a>
      <?php if (!empty($item["author"])) { ?>
        <br><span class="small"><?php echo H($item["author"]); ?></span>
      <?php } ?>
      <div style="margin-top: 2px;">
        <span class="small"><?php echo $bmLoc->getText("recRatingSummary", array(
            "rating" => number_format((float) $item["avg_rating"], 2),
            "count" => (int) $item["review_count"],
        )); ?></span>
      </div>
    </td>
    <td class="<?php echo H($rowClass); ?>" valign="top" style="white-space: nowrap;">
      <?php if ((int) $item["total_copies"] > 0) { ?>
        <span class="small"><?php echo $bmLoc->getText("opacRecCopiesAvail", array(
            "avail" => (int) $item["avail_copies"],
            "total" => (int) $item["total_copies"],
        )); ?></span>
      <?php } else { ?>
        <span class="small"><?php echo $bmLoc->getText("opacRecNoCopies"); ?></span>
      <?php } ?>
    </td>
  </tr>
  <?php
        $rowClass = mgmtNextRowClass($rowClass);
    }
  ?>
</table>
<?php } ?>

<?php if (count($genres) > 0) { ?>
<br>
<table class="primary" style="width: 100%; max-width: 900px;">
  <tr>
    <th align="left"><?php echo $bmLoc->getText("opacBrowseGenresHdr"); ?></th>
  </tr>
  <tr>
    <td class="primary">
      <?php foreach ($genres as $idx => $g) { ?>
        <?php if ($idx > 0) echo " &bull; "; ?>
        <a href="../opac/recommendations.php?genre=<?php echo HURL($g["code"]); ?>">
          <?php echo H($g["name"]); ?> (<?php echo H($g["biblio_count"]); ?>)
        </a>
      <?php } ?>
    </td>
  </tr>
</table>
<?php } ?>
<?php
    } catch (Exception $e) {
        error_log("opac recommendations_widget: " . $e->getMessage());
    }
})();
