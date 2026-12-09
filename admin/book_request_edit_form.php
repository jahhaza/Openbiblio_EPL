<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Book Request Management: view one request and change its status */

require_once("../shared/common.php");
$tab = "admin";
$nav = "book_requests";

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/BookRequestService.php");
require_once("../classes/admin/Csrf.php");
require_once("../shared/mgmt_ui.php");
$loc = new Localize(OBIB_LOCALE, "admin_book_request");

if (!isset($_GET["id"]) || !ctype_digit((string) $_GET["id"])) {
    header("Location: ../admin/book_request_list.php");
    exit();
}
$requestId = (int) $_GET["id"];

#****************************************************************************
#*  Errors and previous input from a failed save (set by book_request_edit.php)
#****************************************************************************
$errors = array();
$previous = null;
if (isset($_SESSION["book_request_errors"]) && isset($_SESSION["book_request_post"])
    && (int) $_SESSION["book_request_post"]["id"] === $requestId) {
    $errors = $_SESSION["book_request_errors"];
    $previous = $_SESSION["book_request_post"];
}
unset($_SESSION["book_request_errors"]);
unset($_SESSION["book_request_post"]);

#****************************************************************************
#*  Load request
#****************************************************************************
$service = new BookRequestService();
try {
    $request = $service->getRequest($requestId);
} catch (Exception $e) {
    error_log("book_request_edit_form: " . $e->getMessage());
    $request = null;
}
if ($request === null) {
    $_SESSION["book_request_msg"] = $loc->getText("bookRequestErrNotFound");
    header("Location: ../admin/book_request_list.php");
    exit();
}

$nextStatuses = $service->allowedNextStatuses($request["status"]);
$selectedStatus = $previous !== null ? $previous["status"] : $request["status"];
$staffNote = $previous !== null ? $previous["staff_note"] : $request["staff_note"];

require_once("../shared/header.php");
?>
<h1>
  <?php echo $loc->getText("bookRequestEditTitle", array("id" => $requestId)); ?>
  <?php echo mgmtStatusBadge("book_request", $request["status"], $loc->getText("bookRequestStatus_" . $request["status"])); ?>
</h1>

<?php foreach ($errors as $errorKey) { ?>
  <p><span class="error"><?php echo $loc->getText($errorKey); ?></span></p>
<?php } ?>

<form name="bookrequestform" method="POST" action="../admin/book_request_edit.php">
  <?php echo Csrf::field(); ?>
  <input type="hidden" name="id" value="<?php echo H($requestId); ?>">
  <table class="primary">
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("bookRequestColTitle"); ?></th>
      <td class="primary" valign="top"><?php echo H($request["title"]); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("bookRequestColAuthor"); ?></th>
      <td class="primary" valign="top"><?php echo H($request["author"]); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("bookRequestIsbn"); ?></th>
      <td class="primary" valign="top"><?php echo H($request["isbn"]); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("bookRequestColRequester"); ?></th>
      <td class="primary" valign="top">
        <?php echo H($request["requester_name"]); ?>
        <?php if ($request["mbrid"] === null) { ?>
          (<?php echo $loc->getText("bookRequestGuest"); ?>)
        <?php } else { ?>
          (<?php echo $loc->getText("bookRequestMember"); ?>: <?php echo H($request["mbrid"]); ?>)
        <?php } ?>
      </td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("bookRequestEmail"); ?></th>
      <td class="primary" valign="top"><?php echo H($request["requester_email"]); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("bookRequestNote"); ?></th>
      <td class="primary" valign="top"><?php echo nl2br(H($request["note"])); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("bookRequestCreated"); ?></th>
      <td class="primary" valign="top"><?php echo H($request["create_dt"]); ?></td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><?php echo $loc->getText("bookRequestLastChange"); ?></th>
      <td class="primary" valign="top">
        <?php echo H($request["last_change_dt"]); ?>
        <?php if (!empty($request["last_change_username"])) { ?>
          <?php echo $loc->getText("bookRequestBy"); ?> <?php echo H($request["last_change_username"]); ?>
        <?php } ?>
      </td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><label for="br_status"><?php echo $loc->getText("bookRequestNewStatus"); ?></label></th>
      <td class="primary" valign="top">
        <select id="br_status" name="status">
          <option value="<?php echo H($request["status"]); ?>"<?php echo $selectedStatus === $request["status"] ? " selected" : ""; ?>>
            <?php echo $loc->getText("bookRequestStatus_" . $request["status"]); ?>
          </option>
          <?php foreach ($nextStatuses as $status) { ?>
            <option value="<?php echo H($status); ?>"<?php echo $selectedStatus === $status ? " selected" : ""; ?>>
              <?php echo $loc->getText("bookRequestStatus_" . $status); ?>
            </option>
          <?php } ?>
        </select>
        <?php if (count($nextStatuses) == 0) { ?>
          <br><span class="small"><?php echo $loc->getText("bookRequestFinal"); ?></span>
        <?php } ?>
      </td>
    </tr>
    <tr>
      <th scope="row" class="primary" valign="top" style="text-align: left;"><label for="br_staff_note"><?php echo $loc->getText("bookRequestStaffNote"); ?></label></th>
      <td class="primary" valign="top">
        <textarea id="br_staff_note" name="staff_note" rows="5" cols="50" maxlength="<?php echo H(BookRequestService::STAFF_NOTE_MAX_LENGTH); ?>"><?php echo H($staffNote); ?></textarea>
      </td>
    </tr>
    <tr>
      <td align="center" colspan="2" class="primary">
        <input type="submit" value="<?php echo H($loc->getText("bookRequestSave")); ?>" class="button">
        <a href="../admin/book_request_list.php"><?php echo $loc->getText("bookRequestBack"); ?></a>
      </td>
    </tr>
  </table>
</form>

<?php include("../shared/footer.php"); ?>
