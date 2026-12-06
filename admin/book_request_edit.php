<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Admin Management - Book Request Management: save a status change (POST only) */

require_once("../shared/common.php");
$tab = "admin";
$nav = "book_requests";
$restrictInDemo = true;

require_once("../shared/logincheck.php");
require_once("../classes/Localize.php");
require_once("../classes/admin/BookRequestService.php");
require_once("../classes/admin/Csrf.php");
$loc = new Localize(OBIB_LOCALE, "admin_book_request");

#****************************************************************************
#*  Only accept POST requests with a valid id
#****************************************************************************
if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || !isset($_POST["id"]) || !ctype_digit((string) $_POST["id"])) {
    header("Location: ../admin/book_request_list.php");
    exit();
}
$requestId = (int) $_POST["id"];
$status = isset($_POST["status"]) ? (string) $_POST["status"] : "";
$staffNote = isset($_POST["staff_note"]) ? (string) $_POST["staff_note"] : "";

function backToForm($requestId, $errors, $status, $staffNote)
{
    $_SESSION["book_request_errors"] = $errors;
    $_SESSION["book_request_post"] = array(
        "id" => $requestId,
        "status" => $status,
        "staff_note" => $staffNote,
    );
    header("Location: ../admin/book_request_edit_form.php?id=" . U($requestId));
    exit();
}

#****************************************************************************
#*  CSRF check
#****************************************************************************
if (!Csrf::isValid(isset($_POST[Csrf::FIELD_NAME]) ? $_POST[Csrf::FIELD_NAME] : "")) {
    backToForm($requestId, array("bookRequestErrCsrf"), $status, $staffNote);
}

#****************************************************************************
#*  Apply the change
#****************************************************************************
$service = new BookRequestService();
try {
    $errors = $service->changeStatus($requestId, $status, $staffNote, $_SESSION["userid"]);
} catch (Exception $e) {
    error_log("book_request_edit: " . $e->getMessage());
    $errors = array("bookRequestErrLoad");
}

if (count($errors) > 0) {
    backToForm($requestId, $errors, $status, $staffNote);
}

$_SESSION["book_request_msg"] = $loc->getText("bookRequestMsgSaved", array("id" => $requestId));
header("Location: ../admin/book_request_list.php");
exit();
