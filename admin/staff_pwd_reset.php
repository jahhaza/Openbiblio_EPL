<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../shared/common.php");
$tab = "admin";
$nav = "staff";
$restrictInDemo = true;
require_once("../shared/logincheck.php");

require_once("../classes/PwdResetWorkflow.php");
require_once("../functions/errorFuncs.php");
require_once("../classes/Localize.php");
$loc = new Localize(OBIB_LOCALE, $tab);
$sharedLoc = new Localize(OBIB_LOCALE, 'shared');

#****************************************************************************
#*  Checking for post vars.  Go back to form if none found.
#****************************************************************************
if (count($_POST) == 0) {
    header("Location: ../admin/staff_list.php");
    exit();
}

#****************************************************************************
#*  Validate data and update staff member (shared password reset workflow)
#****************************************************************************
// [RE-ENGINEERING C3 | TIPE: IDEA FUSION = IMPROVEMENT + INOVASI]
// SEBELUM : validasi sandi + query reset ditulis sendiri di file ini.
// SESUDAH : memakai workflow bersama -> aturan sama untuk staf & anggota.
$workflow = PwdResetWorkflow::forStaff();
$staff = new Staff();
$staff->setUserid($_POST["userid"]);
if (!$workflow->changePassword($staff, $_POST["pwd"], $_POST["pwd2"])) {
    $pageErrors["pwd"] = $workflow->getErrorText($sharedLoc);
    $_SESSION["postVars"] = array("userid" => $_POST["userid"]);
    $_SESSION["pageErrors"] = $pageErrors;
    header("Location: ../admin/staff_pwd_reset_form.php");
    exit();
}

#**************************************************************************
#*  Destroy form values and errors
#**************************************************************************
unset($_SESSION["postVars"]);
unset($_SESSION["pageErrors"]);

#**************************************************************************
#*  Show success page
#**************************************************************************
require_once("../shared/header.php");
?>
<?php echo $loc->getText("adminStaff_pwd_reset_Passwordreset"); ?><br><br>
<a href="../admin/staff_list.php">
    <?php echo $loc->getText("adminStaff_Return"); ?>
</a>

<?php require_once("../shared/footer.php"); ?>
