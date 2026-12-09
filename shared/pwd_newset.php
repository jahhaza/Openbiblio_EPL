<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * Halaman bersama "buat sandi baru dengan kode dari e-mail" untuk staf
 * dan anggota.
 *
 * Di-include oleh admin/staff_pwd_newset_form.php dan
 * opac/mbr_pwd_newset_form.php, yang harus mengisi dulu:
 *   $pwdResetWorkflow  objek PwdResetWorkflow
 *   $resetFormSelf     URL halaman pemanggil, contoh '../admin/staff_pwd_newset_form.php'
 *   $resetFormHeader   file header, contoh '../shared/header.php'
 *   $resetFormTitleKey kunci locale ("shared") untuk judul form
 *   $tab, $nav         seperti biasa untuk header
 ******************************************************************************
 */

// [RE-ENGINEERING C3 | TIPE: IDEA FUSION = IMPROVEMENT + INOVASI]
// =====================================================================
// Halaman BERSAMA "buat sandi baru dari link e-mail".
// SEBELUM : admin/staff_pwd_newset_form.php dan opac/mbr_pwd_newset_form
//           .php masing-masing ~170 baris dan hampir identik.
// SESUDAH : logika ada di sini, kedua file itu tinggal pengaturan saja.
// =====================================================================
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
$formUrl = $resetFormSelf . '?' . http_build_query(array($idParam => $identifier, 'code' => $code));

#**************************************************************************
#*  Cek kode dari link (ada, cocok, belum kedaluwarsa)
#**************************************************************************
// [RE-ENGINEERING C3 | TIPE: IDEA FUSION = IMPROVEMENT + INOVASI]
// Langkah 1: cek kode dari link. Kalau tidak valid -> tampilkan error,
//            form TIDAK ditampilkan dan sandi TIDAK bisa diganti.
$errorKey = $pwdResetWorkflow->checkToken($identifier, $code);
$success = false;

#**************************************************************************
#*  Kode benar, pengguna boleh membuat sandi baru.
#**************************************************************************
// [RE-ENGINEERING C3 | TIPE: IDEA FUSION = IMPROVEMENT + INOVASI]
// Langkah 2: sandi hanya diproses jika kode VALID (perbaikan celah lama).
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

require_once($resetFormHeader);

if ($errorKey !== null) {
    #**************************************************************************
    #*  Tampilkan error - kode salah atau sudah kedaluwarsa
    #**************************************************************************
    echo $loc->getText($errorKey);
} else if ($success) {
    echo $loc->getText("PwdResetSuccessfully");
} else {
?>
    <div class="middle primary formular">
        <div class="header1"><?php echo $loc->getText($resetFormTitleKey); ?></div>
        <div class="info">
            <?php echo $loc->getText("PwdRequirement"); ?>
        </div>
        <div class="form middle">
            <div class="formContent">
                <form action="<?php echo H($formUrl); ?>" method="post">
                    <div class="descriptionField"><label for="pwd"><?php echo $loc->getText('new_form_Password'); ?></label><br></div>
                    <div class="inputField"><input type="password" id="pwd" name="pwd" size="20" maxlength="20" value=""></div>
                    <div class="descriptionField"><label for="pwdRepeat"><?php echo $loc->getText('new_form_Reenterpassword'); ?></label><br></div>
                    <div class="inputField"><input type="password" id="pwdRepeat" name="pwdRepeat" size="20" maxlength="20" value=""></div>
                    <div class="errorInfo">
                        <span class="error">
                            <?php if (isset($pageErrors["pwdError"])) echo '<br />' . H($pageErrors["pwdError"]); ?>
                        </span>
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
