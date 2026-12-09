<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Book Request Management: list of requests */

require_once("../shared/common.php");
$tab = "admin";
$nav = "book_requests";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/BookRequestService.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "admin_book_request");

#****************************************************************************
#*  Read filter and flash message
#****************************************************************************
$service = new BookRequestService();
$statusFilter = isset($_GET["status"]) && $service->isValidStatus($_GET["status"])
    ? $_GET["status"]
    : null;

$flashMsg = "";
if (isset($_SESSION["book_request_msg"])) {
    $flashMsg = $_SESSION["book_request_msg"];
    unset($_SESSION["book_request_msg"]);
}

#****************************************************************************
#*  Load data
#****************************************************************************
$loadError = false;
$requests = array();
$counts = array();
try {
    $counts = $service->statusCounts();
    $requests = $service->listRequests($statusFilter);
} catch (Exception $e) {
    error_log("book_request_list: " . $e->getMessage());
    $loadError = true;
}

require_once("../shared/header.php");
?>
<h1><?php echo $loc->getText("bookRequestTitle"); ?></h1>

<?php echo mgmtFlash($flashMsg); ?>

<?php if ($loadError) { ?>
  <p><span class="error"><?php echo $loc->getText("bookRequestErrLoad"); ?></span></p>
<?php } else { ?>

<?php
  $statusLabels = array();
  foreach (BookRequestService::STATUSES as $status) {
      $statusLabels[$status] = $loc->getText("bookRequestStatus_" . $status);
  }
  echo mgmtFilterBar("../admin/book_request_list.php", $loc->getText("bookRequestFilterAll"), $counts, $statusLabels, $statusFilter);
?>

<?php if (count($requests) == 0) { ?>
  <p><?php echo $loc->getText("bookRequestNone"); ?></p>
<?php } else { ?>
<table class="primary">
  <tr>
    <th valign="top"><?php echo $loc->getText("bookRequestColFunction"); ?></th>
    <th valign="top"><?php echo $loc->getText("bookRequestColDate"); ?></th>
    <th valign="top"><?php echo $loc->getText("bookRequestColTitle"); ?></th>
    <th valign="top"><?php echo $loc->getText("bookRequestColAuthor"); ?></th>
    <th valign="top"><?php echo $loc->getText("bookRequestColRequester"); ?></th>
    <th valign="top"><?php echo $loc->getText("bookRequestColStatus"); ?></th>
  </tr>
  <?php
    $row_class = "primary";
    foreach ($requests as $request) {
  ?>
  <tr>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <a href="../admin/book_request_edit_form.php?id=<?php echo HURL($request["request_id"]); ?>" class="<?php echo H($row_class); ?>"><?php echo $loc->getText("bookRequestView"); ?></a>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H(substr($request["create_dt"], 0, 16)); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H($request["title"]); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo H($request["author"]); ?></td>
    <td valign="top" class="<?php echo H($row_class); ?>">
      <?php echo H($request["requester_name"]); ?>
      <?php if ($request["mbrid"] === null) { ?>
        <span class="small">(<?php echo $loc->getText("bookRequestGuest"); ?>)</span>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo mgmtStatusBadge("book_request", $request["status"], $loc->getText("bookRequestStatus_" . $request["status"])); ?></td>
  </tr>
  <?php
      $row_class = mgmtNextRowClass($row_class);
    }
  ?>
</table>
<?php } ?>

<?php } ?>

<?php include("../shared/footer.php"); ?>
