<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Search Analytics Dashboard */

require_once("../shared/common.php");
$tab = "admin";
$nav = "search_analytics";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/SearchAnalyticsService.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "admin_search_analytics");

$service = new SearchAnalyticsService();
$days = $service->normalizePeriod(isset($_GET["days"]) ? $_GET["days"] : SearchAnalyticsService::DEFAULT_PERIOD);

/* Translated label for a search type, or the raw value if there is no translation. */
function searchTypeLabel($loc, $type)
{
    $key = "searchType_" . $type;
    $label = $loc->getText($key);
    return $label === $key ? H($type) : $label;
}

#****************************************************************************
#*  Load data
#****************************************************************************
$loadError = false;
$data = null;
try {
    $data = $service->dashboard($days);
} catch (Exception $e) {
    error_log("search_analytics: " . $e->getMessage());
    $loadError = true;
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("searchAnalyticsTitle"); ?></h1>

<p>
  <?php echo $loc->getText("searchAnalyticsPeriod"); ?>:
  <?php foreach (SearchAnalyticsService::PERIODS as $i => $period) { ?>
    <?php if ($i > 0) { ?>|<?php } ?>
    <?php if ($period === $days) { ?>
      <b><?php echo $loc->getText("searchAnalyticsLastDays", array("days" => $period)); ?></b>
    <?php } else { ?>
      <a href="../admin/search_analytics.php?days=<?php echo HURL($period); ?>"><?php echo $loc->getText("searchAnalyticsLastDays", array("days" => $period)); ?></a>
    <?php } ?>
  <?php } ?>
</p>

<?php if ($loadError) { ?>
  <p><span class="error"><?php echo $loc->getText("searchAnalyticsErrLoad"); ?></span></p>
<?php } elseif ($data["totals"]["total"] == 0) { ?>
  <p><?php echo $loc->getText("searchAnalyticsNone"); ?></p>
<?php } else { ?>

<!-- Summary -->
<table class="primary">
  <tr>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsTotal"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsOpac"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsStaff"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsDistinct"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsZero"); ?></th>
  </tr>
  <tr>
    <td class="primary"><b><?php echo H($data["totals"]["total"]); ?></b></td>
    <td class="primary"><?php echo H($data["totals"]["opac"]); ?></td>
    <td class="primary"><?php echo H($data["totals"]["staff"]); ?></td>
    <td class="primary"><?php echo H($data["totals"]["distinct_terms"]); ?></td>
    <td class="primary">
      <?php
        $zeroText = $data["totals"]["zero_results"] . " (" . number_format($data["totals"]["zero_rate"], 1) . "%)";
        echo $data["totals"]["zero_results"] > 0 ? mgmtBadge($zeroText, "warning") : H($zeroText);
      ?>
    </td>
  </tr>
</table>
<br>

<!-- Top search terms -->
<h3><?php echo $loc->getText("searchAnalyticsTopTerms"); ?></h3>
<table class="primary">
  <tr>
    <th valign="top">#</th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColTerm"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColSearches"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColAvgResults"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColLast"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($data["top_terms"] as $i => $row) {
  ?>
  <tr>
    <td class="<?php echo H($row_class); ?>"><?php echo H($i + 1); ?></td>
    <td class="<?php echo H($row_class); ?>"><?php echo H($row["search_text"]); ?></td>
    <td class="<?php echo H($row_class); ?>"><?php echo H($row["searches"]); ?></td>
    <td class="<?php echo H($row_class); ?>"><?php echo H(number_format((float) $row["avg_results"], 1)); ?></td>
    <td class="<?php echo H($row_class); ?>"><?php echo H(substr($row["last_dt"], 0, 16)); ?></td>
  </tr>
  <?php
      $row_class = mgmtNextRowClass($row_class);
    }
  ?>
</table>
<br>

<!-- Searches with no results -->
<h3><?php echo $loc->getText("searchAnalyticsZeroTerms"); ?></h3>
<p><span class="small"><?php echo $loc->getText("searchAnalyticsZeroHint"); ?></span></p>
<?php if (count($data["zero_terms"]) == 0) { ?>
  <p><?php echo $loc->getText("searchAnalyticsNoZero"); ?></p>
<?php } else { ?>
<table class="primary">
  <tr>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColTerm"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColSearches"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColLast"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($data["zero_terms"] as $row) {
  ?>
  <tr>
    <td class="<?php echo H($row_class); ?>"><?php echo H($row["search_text"]); ?></td>
    <td class="<?php echo H($row_class); ?>"><?php echo mgmtBadge($row["searches"], "danger"); ?></td>
    <td class="<?php echo H($row_class); ?>"><?php echo H(substr($row["last_dt"], 0, 16)); ?></td>
  </tr>
  <?php
      $row_class = mgmtNextRowClass($row_class);
    }
  ?>
</table>
<?php } ?>
<br>

<!-- Searches by type -->
<h3><?php echo $loc->getText("searchAnalyticsByType"); ?></h3>
<table class="primary">
  <tr>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColType"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColSearches"); ?></th>
  </tr>
  <?php foreach ($data["by_type"] as $row) { ?>
  <tr>
    <td class="primary"><?php echo searchTypeLabel($loc, $row["search_type"]); ?></td>
    <td class="primary"><?php echo H($row["searches"]); ?></td>
  </tr>
  <?php } ?>
</table>
<br>

<!-- Searches per day -->
<h3><?php echo $loc->getText("searchAnalyticsPerDay"); ?></h3>
<table class="primary">
  <tr>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColDay"); ?></th>
    <th valign="top"><?php echo $loc->getText("searchAnalyticsColSearches"); ?></th>
    <th valign="top" style="width: 300px;">&nbsp;</th>
  </tr>
  <?php foreach ($data["per_day"] as $row) { ?>
    <?php $width = $data["max_per_day"] > 0 ? (int) round(100 * $row["searches"] / $data["max_per_day"]) : 0; ?>
  <tr>
    <td class="primary"><?php echo H($row["day"]); ?></td>
    <td class="primary"><?php echo H($row["searches"]); ?></td>
    <td class="primary">
      <div style="background: #3c8dbc; height: 12px; width: <?php echo H($width); ?>%;"></div>
    </td>
  </tr>
  <?php } ?>
</table>

<?php } ?>

<?php include("../shared/footer.php"); ?>
