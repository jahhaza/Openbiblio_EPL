<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - OPAC homepage widget for Featured Recommendations & Genres */

require_once("../classes/BiblioRecommendationService.php");
require_once("../classes/BiblioGenreService.php");
require_once("../classes/Localize.php");
require_once("../shared/mgmt_ui.php");

(function () {
    try {
        $bmLoc = new Localize(OBIB_LOCALE, "bibliography_management");
        $recSvc = new BiblioRecommendationService();
        $genreSvc = new BiblioGenreService();

        $featured = $recSvc->isSchemaReady() ? $recSvc->listFeaturedForOpac(4) : array();
        $genres = $genreSvc->isSchemaReady() ? $genreSvc->listActiveForOpac() : array();

        if (count($featured) === 0 && count($genres) === 0) {
            return;
        }
?>
<br>
<?php if (count($featured) > 0) { ?>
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
    foreach ($featured as $item) {
        $badge = !empty($item["badge_label"]) ? $item["badge_label"] : $bmLoc->getText("opacRecDefaultBadge");
  ?>
  <tr>
    <td class="<?php echo H($rowClass); ?>" valign="top" style="white-space: nowrap; width: 140px;">
      <?php echo mgmtBadge($badge, "warning"); ?>
    </td>
    <td class="<?php echo H($rowClass); ?>" valign="top">
      <a href="../shared/biblio_view.php?bibid=<?php echo HURL($item["bibid"]); ?>&amp;tab=opac">
        <b><?php echo H($item["title"]); ?></b>
      </a>
      <?php if (!empty($item["author"])) { ?>
        <br><font class="small"><?php echo H($item["author"]); ?></font>
      <?php } ?>
      <?php if (!empty($item["staff_note"])) { ?>
        <div style="margin-top: 3px;"><font class="small"><i><?php echo H($item["staff_note"]); ?></i></font></div>
      <?php } ?>
    </td>
    <td class="<?php echo H($rowClass); ?>" valign="top" style="white-space: nowrap;">
      <?php if ((int) $item["total_copies"] > 0) { ?>
        <font class="small"><?php echo $bmLoc->getText("opacRecCopiesAvail", array(
            "avail" => (int) $item["avail_copies"],
            "total" => (int) $item["total_copies"],
        )); ?></font>
      <?php } else { ?>
        <font class="small"><?php echo $bmLoc->getText("opacRecNoCopies"); ?></font>
      <?php } ?>
    </td>
  </tr>
  <?php
        $rowClass = ($rowClass === "primary") ? "alt1" : "primary";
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
