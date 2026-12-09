<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

// [RE-ENGINEERING | PERBAIKAN BUG 3]
// SEBELUM : form konfirmasi mengirim UID/nama lewat URL ke staff_del.php.
// SESUDAH : nama staf diambil dari database; form mengirim POST + token CSRF.

  require_once("../shared/common.php");
  $tab = "admin";
  $nav = "staff";
  require_once("../shared/logincheck.php");
  require_once("../classes/admin/StaffAccountService.php");
  require_once("../classes/admin/Csrf.php");
  require_once("../classes/Localize.php");
  $loc = new Localize(OBIB_LOCALE,$tab);

  if (!isset($_GET["UID"]) || !ctype_digit((string) $_GET["UID"])) {
    header("Location: ../admin/staff_list.php");
    exit();
  }
  $uid = (int) $_GET["UID"];
  $staff = (new StaffAccountService())->find($uid);
  if ($staff === null) {
    header("Location: ../admin/staff_list.php");
    exit();
  }

  require_once("../shared/header.php");
?>
<div style="text-align: center;">
<form name="delstaffform" method="POST" action="../admin/staff_del.php">
<?php echo Csrf::field(); ?>
<input type="hidden" name="UID" value="<?php echo H($uid); ?>">
<?php echo $loc->getText("adminStaff_del_confirmConfirmText"); ?><?php echo H($staff['first_name']);?> <?php echo H($staff['last_name']);?>?<br><br>
      <input type="submit" value="  <?php echo $loc->getText("adminDelete"); ?>  " class="button">
      <input type="button" onClick="self.location='../admin/staff_list.php'" value="  <?php echo $loc->getText("adminCancel"); ?>  " class="button">
</form>
</div>
<?php include("../shared/footer.php"); ?>
