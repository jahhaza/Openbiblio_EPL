<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - OPAC page: Top-Rated Recommendations & Browse by Genre */

session_cache_limiter(null);
require_once("../shared/common.php");

$tab = "opac";
$nav = "recommendations";
$helpPage = "opac";

require_once("../classes/Localize.php");
require_once("../classes/BiblioGenreService.php");
require_once("../classes/BiblioRecommendationService.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, $tab);
$bmLoc = new Localize(OBIB_LOCALE, "bibliography_management");

$genreSvc = new BiblioGenreService();
$recSvc = new BiblioRecommendationService();

$selectedGenreCode = isset($_GET["genre"]) ? trim((string) $_GET["genre"]) : "";
$selectedGenre = null;
$genreBooks = array();
$genres = array();
$topRated = array();

try {
    if ($genreSvc->isSchemaReady()) {
        $genres = $genreSvc->listActiveForOpac();
        if ($selectedGenreCode !== "") {
            $g = $genreSvc->getGenreByCode($selectedGenreCode);
            if ($g !== null && $g["active_flg"] === "Y") {
                $selectedGenre = $g;
                $genreBooks = $genreSvc->getBibliosInGenre((int) $g["genre_id"], true);
            }
        }
    }
    if ($recSvc->isSchemaReady()) {
        $topRated = $recSvc->listTopRatedForOpac();
    }
} catch (Exception $e) {
    error_log("opac/recommendations: " . $e->getMessage());
}

require_once("../shared/header_opac.php");
?>
<h1><?php echo $bmLoc->getText("opacRecPageTitle"); ?></h1>

<?php if (count($genres) > 0) { ?>
<table class="primary" style="width: 100%; max-width: 920px;">
  <tr>
    <th align="left"><?php echo $bmLoc->getText("opacBrowseGenresHdr"); ?></th>
  </tr>
  <tr>
    <td class="primary">
      <?php if ($selectedGenre === null) { ?>
        <b><?php echo $bmLoc->getText("opacGenreFilterClear"); ?></b>
      <?php } else { ?>
        <a href="../opac/recommendations.php"><?php echo $bmLoc->getText("opacGenreFilterClear"); ?></a>
      <?php } ?>
      <?php foreach ($genres as $g) { ?>
        &bull;
        <?php if ($selectedGenre !== null && (int) $selectedGenre["genre_id"] === (int) $g["genre_id"]) { ?>
          <b><?php echo H($g["name"]); ?> (<?php echo H($g["biblio_count"]); ?>)</b>
        <?php } else { ?>
          <a href="../opac/recommendations.php?genre=<?php echo HURL($g["code"]); ?>">
            <?php echo H($g["name"]); ?> (<?php echo H($g["biblio_count"]); ?>)
          </a>
        <?php } ?>
      <?php } ?>
    </td>
  </tr>
</table>
<br>
<?php } ?>

<?php if ($selectedGenre !== null) { ?>
  <h2><?php echo $bmLoc->getText("opacGenreResultsHdr", array("name" => $selectedGenre["name"])); ?></h2>
  <?php if (!empty($selectedGenre["description"])) { ?>
    <p><?php echo H($selectedGenre["description"]); ?></p>
  <?php } ?>

  <?php if (count($genreBooks) === 0) { ?>
    <p><?php echo $bmLoc->getText("opacGenreNoBooks"); ?></p>
  <?php } else { ?>
  <table class="primary" style="width: 100%; max-width: 920px;">
    <tr>
      <th align="left"><?php echo $bmLoc->getText("genreColBibTitle"); ?></th>
      <th align="left"><?php echo $bmLoc->getText("genreColBibAuthor"); ?></th>
      <th align="left"><?php echo $bmLoc->getText("genreColBibCall"); ?></th>
      <th align="left"><?php echo $bmLoc->getText("recColStatus"); ?></th>
    </tr>
    <?php
      $rowClass = "primary";
      foreach ($genreBooks as $book) {
          $callNo = trim($book["call_nmbr1"] . " " . $book["call_nmbr2"] . " " . $book["call_nmbr3"]);
    ?>
    <tr>
      <td class="<?php echo H($rowClass); ?>" valign="top">
        <a href="../shared/biblio_view.php?bibid=<?php echo HURL($book["bibid"]); ?>&amp;tab=opac">
          <b><?php echo H($book["title"]); ?></b>
        </a>
        <?php if (!empty($book["title_remainder"])) { ?>
          : <?php echo H($book["title_remainder"]); ?>
        <?php } ?>
      </td>
      <td class="<?php echo H($rowClass); ?>" valign="top"><?php echo H($book["author"]); ?></td>
      <td class="<?php echo H($rowClass); ?>" valign="top"><?php echo H($callNo); ?></td>
      <td class="<?php echo H($rowClass); ?>" valign="top" style="white-space: nowrap;">
        <?php if ((int) $book["total_copies"] > 0) { ?>
          <?php echo $bmLoc->getText("opacRecCopiesAvail", array(
              "avail" => (int) $book["avail_copies"],
              "total" => (int) $book["total_copies"],
          )); ?>
        <?php } else { ?>
          <?php echo $bmLoc->getText("opacRecNoCopies"); ?>
        <?php } ?>
      </td>
    </tr>
    <?php
          $rowClass = mgmtNextRowClass($rowClass);
      }
    ?>
  </table>
  <?php } ?>
  <br>
<?php } ?>

<h2><?php echo $bmLoc->getText("opacFeaturedHdr"); ?></h2>
<?php if (count($topRated) === 0) { ?>
  <p><?php echo $bmLoc->getText("recOpacNone"); ?></p>
<?php } else { ?>
<table class="primary" style="width: 100%; max-width: 920px;">
  <tr>
    <th align="left"><?php echo $bmLoc->getText("recColRank"); ?></th>
    <th align="left"><?php echo $bmLoc->getText("recColRating"); ?></th>
    <th align="left"><?php echo $bmLoc->getText("recColBook"); ?></th>
    <th align="left"><?php echo $bmLoc->getText("biblioViewGenres"); ?></th>
    <th align="left"><?php echo $bmLoc->getText("recColStatus"); ?></th>
  </tr>
  <?php
    $rowClass = "primary";
    foreach ($topRated as $idx => $item) {
        $rank = $idx + 1;
        $ratingText = number_format((float) $item["avg_rating"], 2) . " / 5";
  ?>
  <tr>
    <td class="<?php echo H($rowClass); ?>" valign="top" style="white-space: nowrap;">
      <?php echo mgmtBadge("#" . $rank, "info"); ?>
    </td>
    <td class="<?php echo H($rowClass); ?>" valign="top" style="white-space: nowrap;">
      <?php echo mgmtBadge($ratingText, "warning"); ?>
      <br><font class="small"><?php echo H($item["review_count"]); ?> <?php echo $bmLoc->getText("recColReviews"); ?></font>
    </td>
    <td class="<?php echo H($rowClass); ?>" valign="top">
      <a href="../shared/biblio_view.php?bibid=<?php echo HURL($item["bibid"]); ?>&amp;tab=opac">
        <b><?php echo H($item["title"]); ?></b>
      </a>
      <?php if (!empty($item["author"])) { ?>
        <br><font class="small"><?php echo H($item["author"]); ?></font>
      <?php } ?>
    </td>
    <td class="<?php echo H($rowClass); ?>" valign="top">
      <?php if (!empty($item["genres"])) { ?>
        <?php foreach ($item["genres"] as $gIdx => $gItem) { ?>
          <?php if ($gIdx > 0) echo ", "; ?>
          <a href="../opac/recommendations.php?genre=<?php echo HURL($gItem["code"]); ?>">
            <?php echo H($gItem["name"]); ?>
          </a>
        <?php } ?>
      <?php } else { ?>
        <font class="small">&ndash;</font>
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
        $rowClass = mgmtNextRowClass($rowClass);
    }
  ?>
</table>
<?php } ?>

<?php include("../shared/footer.php"); ?>
