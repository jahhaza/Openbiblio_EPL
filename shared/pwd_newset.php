<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * Shared "set a new password with an e-mail code" page for staff and members.
 *
 * Included by admin/staff_pwd_newset_form.php and opac/mbr_pwd_newset_form.php
 * which must set before:
 *   $pwdResetWorkflow  PwdResetWorkflow
 *   $pwdNewsetSelf     URL of the including page, e.g. '../admin/staff_pwd_newset_form.php'
 *   $pwdNewsetHeader   header file, e.g. '../shared/header.php'
 *   $pwdNewsetTitleKey locale key ("shared") of the form title
 *   $tab, $nav         as usual for the header
 ******************************************************************************
 */

require_once("../classes/Localize.php");
require_once("../classes/PwdResetWorkflow.php");
$loc = new Localize(OBIB_LOCALE, 'shared');

$pageErrors = isset($_SESSION["pageErrors"]) ? $_SESSION["pageErrors"] : array();
$postVars = isset($_SESSION["postVars"]) ? $_SESSION["postVars"] : array();
unset($_SESSION["postVars"]);
unset($_SESSION["pageErrors"]);

$idParam = $pwdResetWorkflow->getLinkIdParam();
$identifier = isset($_GET[$idParam]) ? (string)$_GET[$idParam] : '';
$code = isset($_GET['code']) ? (string)$_GET['code'] : '';
$formUrl = $pwdNewsetSelf . '?' . http_build_query(array($idParam => $identifier, 'code' => $code));

#**************************************************************************
#*  Check the code from the link (exists, matches, not expired)
#**************************************************************************
$errorKey = $pwdResetWorkflow->checkToken($identifier, $code);
$success = false;

#**************************************************************************
#*  The code is correct, so the user may set a new password.
#**************************************************************************
if ($errorKey === null && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $pwd = isset($_POST['pwd']) ? $_POST['pwd'] : '';
    $pwdRepeat = isset($_POST['pwdRepeat']) ? $_POST['pwdRepeat'] : '';
    if ($pwdResetWorkflow->resetWithToken($identifier, $code, $pwd, $pwdRepeat)) {
        $success = true;
    } else {
        $_SESSION["pageErrors"] = array("pwdError" => $pwdResetWorkflow->getErrorText($loc));
        header("Location: " . $formUrl);
        exit();
    }
}

require_once($pwdNewsetHeader);

if ($errorKey !== null) {
    #**************************************************************************
    #*  Show Error page - invalid Code or expired code
    #**************************************************************************
    echo $loc->getText($errorKey);
} else if ($success) {
    echo $loc->getText("PwdResetSuccessfully");
} else {
?>
    <div class="middle primary formular">
        <div class="header1"><?php echo $loc->getText($pwdNewsetTitleKey); ?></div>
        <div class="info">
            <?php echo $loc->getText("PwdRequirement"); ?>
        </div>
        <div class="form middle">
            <div class="formContent">
                <form action="<?php echo H($formUrl); ?>" method="post">
                    <div class="descriptionField"><?php echo $loc->getText('new_form_Password'); ?><br></div>
                    <div class="inputField"><input type="password" name="pwd" size="20" maxlength="20" value=""></div>
                    <div class="descriptionField"><?php echo $loc->getText('new_form_Reenterpassword'); ?><br></div>
                    <div class="inputField"><input type="password" name="pwdRepeat" size="20" maxlength="20" value=""></div>
                    <div class="errorInfo">
                        <font class="error">
                            <?php if (isset($pageErrors["pwdError"])) echo '<br />' . H($pageErrors["pwdError"]); ?>
                        </font>
                    </div>
                    <div class="submit"><input type="submit" value="<?php echo $loc->getText('sharedSubmit'); ?>" class="button"></div>
                </form>
            </div>
            <br />
        </div>
    </div>
<?php
}

include("../shared/footer.php");
?>
