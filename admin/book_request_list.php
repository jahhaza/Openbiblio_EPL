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

<?php if ($flashMsg != "") { ?>
  <p><font class="error"><?php echo H($flashMsg); ?></font></p>
<?php } ?>

<?php if ($loadError) { ?>
  <p><font class="error"><?php echo $loc->getText("bookRequestErrLoad"); ?></font></p>
<?php } else { ?>

<p>
  <?php if ($statusFilter === null) { ?>
    <b><?php echo $loc->getText("bookRequestFilterAll"); ?> (<?php echo H(array_sum($counts)); ?>)</b>
  <?php } else { ?>
    <a href="../admin/book_request_list.php"><?php echo $loc->getText("bookRequestFilterAll"); ?> (<?php echo H(array_sum($counts)); ?>)</a>
  <?php } ?>
  <?php foreach (BookRequestService::STATUSES as $status) { ?>
    |
    <?php if ($statusFilter === $status) { ?>
      <b><?php echo $loc->getText("bookRequestStatus_" . $status); ?> (<?php echo H($counts[$status]); ?>)</b>
    <?php } else { ?>
      <a href="../admin/book_request_list.php?status=<?php echo HURL($status); ?>"><?php echo $loc->getText("bookRequestStatus_" . $status); ?> (<?php echo H($counts[$status]); ?>)</a>
    <?php } ?>
  <?php } ?>
</p>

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
        <font class="small">(<?php echo $loc->getText("bookRequestGuest"); ?>)</font>
      <?php } ?>
    </td>
    <td valign="top" class="<?php echo H($row_class); ?>"><?php echo $loc->getText("bookRequestStatus_" . $request["status"]); ?></td>
  </tr>
  <?php
    }
  ?>
</table>
<?php } ?>

<?php } ?>

<?php include("../shared/footer.php"); ?>
