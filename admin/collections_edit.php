<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

// [RE-ENGINEERING | SMELL 10]
// SEBELUM : god script - input, validasi (Dm), SQL (DmQuery::update dengan
//           mkSQL), dan HTML dalam satu file, tanpa token CSRF.
// SESUDAH : halaman hanya cek POST + CSRF, memanggil CollectionService, lalu
//           menampilkan hasil.

require_once("../shared/common.php");
$tab = "admin";
$nav = "collections";
$restrictInDemo = true;
require_once("../shared/logincheck.php");
require_once("../classes/admin/CollectionService.php");
require_once("../classes/admin/Csrf.php");
require_once("../classes/Localize.php");
$loc = new Localize(OBIB_LOCALE, $tab);

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST["code"])) {
    header("Location: ../admin/collections_list.php");
    exit();
}
$code = (string) $_POST["code"];
$description = isset($_POST["description"]) ? (string) $_POST["description"] : "";
$daysDueBack = isset($_POST["daysDueBack"]) ? (string) $_POST["daysDueBack"] : "";
$dailyLateFee = isset($_POST["dailyLateFee"]) ? (string) $_POST["dailyLateFee"] : "";

if (!Csrf::isValid(isset($_POST[Csrf::FIELD_NAME]) ? $_POST[Csrf::FIELD_NAME] : "")) {
    $pageErrors = array("description" => $loc->getText("csrfInvalid"));
} else {
    try {
        $pageErrors = (new CollectionService())->update($code, $description, $daysDueBack, $dailyLateFee);
    } catch (Exception $e) {
        error_log("collections_edit: " . $e->getMessage());
        $pageErrors = array("description" => $loc->getText("adminStaff_delErrFailed"));
    }
}

if (count($pageErrors) > 0) {
    $_SESSION["postVars"] = array("code" => $code, "description" => $description,
        "daysDueBack" => $daysDueBack, "dailyLateFee" => $dailyLateFee);
    $_SESSION["pageErrors"] = $pageErrors;
    header("Location: ../admin/collections_edit_form.php");
    exit();
}

unset($_SESSION["postVars"]);
unset($_SESSION["pageErrors"]);

require_once("../shared/header.php");
?>
<?php echo $loc->getText("adminCollections_delStart"); ?>
<?php echo H(trim($description)); ?>
<?php echo $loc->getText("adminCollections_editEnd"); ?><br><br>
<a href="../admin/collections_list.php">
    <?php echo $loc->getText("adminCollections_delReturn"); ?>
</a>

<?php require_once("../shared/footer.php"); ?>
