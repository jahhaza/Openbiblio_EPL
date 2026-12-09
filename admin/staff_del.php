<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

// [RE-ENGINEERING | PERBAIKAN BUG 3 + SMELL 10]
// SEBELUM : hapus staf lewat GET (?UID=..&LAST=..&FIRST=..) tanpa token CSRF;
//           input, aturan, SQL, dan HTML dalam satu file.
// SESUDAH : hanya POST bertoken CSRF; aturan di StaffAccountService; SQL di
//           StaffAccountRepository (prepared statement); nama dari database.

  require_once("../shared/common.php");
  $tab = "admin";
  $nav = "staff";
  $restrictInDemo = true;
  require_once("../shared/logincheck.php");
  require_once("../classes/admin/StaffAccountService.php");
  require_once("../classes/admin/Csrf.php");
  require_once("../classes/Localize.php");
  $loc = new Localize(OBIB_LOCALE,$tab);

  if ($_SERVER["REQUEST_METHOD"] !== "POST"
      || !isset($_POST["UID"]) || !ctype_digit((string) $_POST["UID"])) {
    header("Location: ../admin/staff_list.php");
    exit();
  }
  $uid = (int) $_POST["UID"];

  if (!Csrf::isValid(isset($_POST[Csrf::FIELD_NAME]) ? $_POST[Csrf::FIELD_NAME] : "")) {
    $result = array('errors' => array('csrfInvalid'), 'staff' => null);
  } else {
    try {
      $result = (new StaffAccountService())->deleteStaff($uid, isset($_SESSION["userid"]) ? $_SESSION["userid"] : 0);
    } catch (Exception $e) {
      error_log("staff_del: " . $e->getMessage());
      $result = array('errors' => array('adminStaff_delErrFailed'), 'staff' => null);
    }
  }

  require_once("../shared/header.php");
  if (count($result['errors']) > 0) {
?>
<p><span class="error"><?php echo H($loc->getText($result['errors'][0])); ?></span></p>
<?php } else { ?>
<?php echo $loc->getText("adminStaff_Staffmember"); ?> <?php echo H($result['staff']['first_name']);?> <?php echo H($result['staff']['last_name']);?><?php echo $loc->getText("adminStaff_delDeleted"); ?><br><br>
<?php } ?>
<a href="../admin/staff_list.php"><?php echo $loc->getText("adminStaff_Return"); ?></a>

<?php require_once("../shared/footer.php"); ?>
