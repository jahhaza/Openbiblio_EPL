<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

$tab = "home";
require_once("../shared/common.php");
require_once("../classes/Staff.php");
require_once("../classes/StaffQuery.php");
require_once("../classes/SessionQuery.php");
require_once("../functions/errorFuncs.php");
require_once("../classes/Localize.php");
$loc = new Localize(OBIB_LOCALE, "shared");

#****************************************************************************
#*  Checking for post vars.  Go back to form if none found.
#****************************************************************************
if (count($_POST) == 0) {
    header("Location: ../shared/loginform.php");
    exit();
}

#****************************************************************************
#*  Helpers
#****************************************************************************
function loginBackToForm($pageErrors)
{
    $_SESSION["postVars"] = array("username" => isset($_POST["username"]) ? $_POST["username"] : "");
    $_SESSION["pageErrors"] = $pageErrors;
    header("Location: ../shared/loginform.php");
    exit();
}

function loginRegisterFailedAttempt($staffQ, $username, $tab)
{
    $attempts = empty($_SESSION["loginAttempts"]) ? 1 : intval($_SESSION["loginAttempts"]) + 1;
    $_SESSION["loginAttempts"] = $attempts;
    # Suspend userid for OBIB_PWD_TIMEOUT minutes if there are too many login attempts
    if ($attempts >= OBIB_LOGIN_ATTEMPTS) {
        $staffQ->LoginTimeoutStaff($username);
        $staffQ->close();
        $_SESSION["loginAttempts"] = 0;
        $_SESSION["loginPage"] = $tab;
        header("Location: ../shared/timeout.php");
        exit();
    }
}

function loginIsTimedOut($staff)
{
    $timeoutEnd = new DateTimeImmutable($staff->getPwdTimeout());
    $timeoutEnd = $timeoutEnd->add(new DateInterval('PT' . OBIB_PWD_TIMEOUT . 'M'));
    return $timeoutEnd > new DateTimeImmutable("now");
}

#****************************************************************************
#*  Required fields
#****************************************************************************
$pageErrors = array();
$username = isset($_POST["username"]) ? trim($_POST["username"]) : "";
$pwd = isset($_POST["pwd"]) ? $_POST["pwd"] : "";

if ($username == "") {
    $pageErrors["username"] = $loc->getText("loginUserNameReqErr");
}
if (str_replace(' ', '', $pwd) == "") {
    $pageErrors["pwd"] = $loc->getText("loginPwdReqErr");
}
if (count($pageErrors) > 0) {
    loginBackToForm($pageErrors);
}

#****************************************************************************
#*  Look up staff member and verify password
#****************************************************************************
$staffQ = new StaffQuery();
$staffQ->connect_e();
if ($staffQ->errorOccurred()) {
    displayErrorPage($staffQ);
}
$staff = $staffQ->getByUsername($username);
if ($staffQ->errorOccurred()) {
    displayErrorPage($staffQ);
}
if ($staff == false) {
    $staffQ->close();
    loginBackToForm(array("username" => $loc->getText("loginUserNameReqErr")));
}

#****************************************************************************
#*  Redirect to a message if timeout due to too frequent incorrect login
#****************************************************************************
if (loginIsTimedOut($staff)) {
    $staffQ->close();
    $_SESSION["loginPage"] = $tab;
    header("Location: ../shared/timeout.php");
    exit();
}

if (!$staffQ->verifyPassword($staff, $pwd)) {
    # invalid password.  Add one to login attempts.
    loginRegisterFailedAttempt($staffQ, $username, $tab);
    $staffQ->close();
    loginBackToForm(array("pwd" => $loc->getText("loginPwdInvErr")));
}
$staffQ->close();

#****************************************************************************
#*  Redirect to suspended message if suspended
#****************************************************************************
if ($staff->isSuspended()) {
    header("Location: ../shared/suspended.php");
    exit();
}

#**************************************************************************
#*  Prevent session fixation: new session id after successful signon
#**************************************************************************
session_regenerate_id(true);

#**************************************************************************
#*  Insert new session row with random token
#**************************************************************************
$sessionQ = new SessionQuery();
$sessionQ->connect_e();
if ($sessionQ->errorOccurred()) {
    $sessionQ->close();
    displayErrorPage($sessionQ);
}
$token = $sessionQ->getToken($staff->getUserid());
if ($token == false) {
    $sessionQ->close();
    displayErrorPage($sessionQ);
}
$sessionQ->close();

#**************************************************************************
#*  Destroy form values and errors and reset signon variables
#**************************************************************************
unset($_SESSION["postVars"]);
unset($_SESSION["pageErrors"]);

$_SESSION["username"] = $staff->getUsername();
$_SESSION["userid"] = $staff->getUserid();
$_SESSION["firstName"] = $staff->getFirstName();
$_SESSION["lastName"] = $staff->getLastName();
$_SESSION["token"] = $token;
$_SESSION["loginAttempts"] = 0;
$_SESSION["hasAdminAuth"] = $staff->hasAdminAuth();
$_SESSION["hasCircAuth"] = $staff->hasCircAuth();
$_SESSION["hasCircMbrAuth"] = $staff->hasCircMbrAuth();
$_SESSION["hasCatalogAuth"] = $staff->hasCatalogAuth();
$_SESSION["hasReportsAuth"] = $staff->hasReportsAuth();

if (!isset($_SESSION["returnPage"]) || ($_SESSION["returnPage"] == "")) {
    $_SESSION["returnPage"] = '../home/index.php';
}

#**************************************************************************
#*  Redirect to return page
#**************************************************************************
header("Location: " . $_SESSION["returnPage"]);
exit();

?>
