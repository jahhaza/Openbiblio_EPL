<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

// [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
// =====================================================================
// File ini adalah modul login staf yang direkayasa ulang (Clean Up).
// SEBELUM : 2 query untuk 1 login, if/else berlapis, bug $error_found,
//           session id tidak diganti, sandi disimpan ke session.
// SESUDAH : alur lurus atas-ke-bawah + fungsi kecil yang jelas namanya.
// ALASAN TIPE IMPROVEMENT: proses login TETAP sama (username + sandi),
//           yang dibuang hanya pemborosan dan cacat di dalamnya.
// =====================================================================
$tab = "home";
require_once("../shared/common.php");
require_once("../classes/Staff.php");
require_once("../classes/StaffQuery.php");
require_once("../classes/SessionQuery.php");
require_once("../functions/errorFuncs.php");
require_once("../classes/Localize.php");
$loc = new Localize(OBIB_LOCALE, "shared");

#****************************************************************************
#*  Cek data POST. Kalau kosong, kembali ke form login.
#****************************************************************************
if (count($_POST) == 0) {
    header("Location: ../shared/loginform.php");
    exit();
}

#****************************************************************************
#*  Fungsi bantu
#****************************************************************************
// [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
// SEBELUM : kode "kembali ke form" ditulis berulang dan ikut menyimpan
//           SELURUH $_POST (termasuk sandi) ke session.
// SESUDAH : satu fungsi; yang disimpan hanya username.
function loginBackToForm($pageErrors)
{
    $_SESSION["postVars"] = array("username" => isset($_POST["username"]) ? $_POST["username"] : "");
    $_SESSION["pageErrors"] = $pageErrors;
    header("Location: ../shared/loginform.php");
    exit();
}

// [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
// SEBELUM : hitungan salah login + penguncian akun tercampur di dalam
//           if/else bersarang.
// SESUDAH : dipisah jadi fungsi sendiri supaya mudah dibaca dan diubah.
//           Aturannya tetap: salah OBIB_LOGIN_ATTEMPTS kali -> dikunci.
function loginRegisterFailedAttempt($staffQ, $staff, $tab)
{
    // [PERBAIKAN BUG 14] hitungan disimpan di database, bukan di session,
    // sehingga tidak bisa diulang dari nol dengan menghapus cookie.
    $attempts = $staffQ->registerFailedLogin($staff->getUserid());
    # Kunci akun selama OBIB_PWD_TIMEOUT menit jika terlalu banyak salah login
    if ($attempts >= OBIB_LOGIN_ATTEMPTS) {
        $staffQ->LoginTimeoutStaff($staff->getUsername());
        $staffQ->resetLoginAttempts($staff->getUserid());
        $staffQ->close();
        $_SESSION["loginPage"] = $tab;
        header("Location: ../shared/timeout.php");
        exit();
    }
}

// [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
// SEBELUM : cek "akun sedang dikunci" memakai perbandingan == dan <
//           yang membingungkan.
// SESUDAH : satu fungsi: true jika masa kunci belum habis.
function loginIsTimedOut($staff)
{
    $timeoutEnd = new DateTimeImmutable($staff->getPwdTimeout());
    $timeoutEnd = $timeoutEnd->add(new DateInterval('PT' . OBIB_PWD_TIMEOUT . 'M'));
    return $timeoutEnd > new DateTimeImmutable("now");
}

#****************************************************************************
#*  Field wajib
#****************************************************************************
// [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
// SEBELUM : BUG - $error_found di-reset ke false SETELAH username dicek,
//           jadi error "username wajib diisi" hilang dan DB tetap di-query.
// SESUDAH : semua field wajib dicek DULU, kalau ada yang kosong langsung
//           kembali ke form tanpa menyentuh database.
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
#*  Cari data staf lalu cek sandinya
#****************************************************************************
$staffQ = new StaffQuery();
$staffQ->connect_e();
// [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
// SEBELUM : 2 query (verifySignonMd5 lalu verifySignonPwdHash).
// SESUDAH : cukup 1 query untuk mengambil data staf.
$staff = $staffQ->getByUsername($username);
// [RE-ENGINEERING C1 | PERBAIKAN BUG 15]
// SEBELUM : username tidak dikenal -> pesan di kolom username, sandi salah
//           -> pesan lain di kolom sandi. Penyerang bisa menebak username
//           mana yang benar-benar ada (username enumeration).
// SESUDAH : keduanya mendapat pesan dan posisi yang SAMA ("Invalid signon").
//           password_verify() tetap dijalankan supaya waktu responsnya mirip.
if ($staff == false) {
    // [SONAR secrets:S8215] hash tiruan dibuat saat itu juga, bukan ditulis di kode.
    password_verify($pwd, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT));
    $staffQ->close();
    loginBackToForm(array("pwd" => $loc->getText("loginPwdInvErr")));
}

#****************************************************************************
#*  Akun sedang dikunci karena terlalu sering salah login -> tampilkan pesan
#****************************************************************************
if (loginIsTimedOut($staff)) {
    $staffQ->close();
    $_SESSION["loginPage"] = $tab;
    header("Location: ../shared/timeout.php");
    exit();
}

// [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
// SEBELUM : password_verify + upgrade md5 tersebar di login.php.
// SESUDAH : semua aturan cek sandi ada di StaffQuery::verifyPassword().
if (!$staffQ->verifyPassword($staff, $pwd)) {
    # Sandi salah. Tambah 1 hitungan percobaan login.
    loginRegisterFailedAttempt($staffQ, $staff, $tab);
    $staffQ->close();
    loginBackToForm(array("pwd" => $loc->getText("loginPwdInvErr")));
}
$staffQ->resetLoginAttempts($staff->getUserid());
$staffQ->close();

#****************************************************************************
#*  Akun dinonaktifkan -> tampilkan pesan
#****************************************************************************
if ($staff->isSuspended()) {
    header("Location: ../shared/suspended.php");
    exit();
}

#**************************************************************************
#*  Cegah session fixation: ID session baru setelah login berhasil
#**************************************************************************
// [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
// BARU    : ganti ID session setelah login berhasil.
// ALASAN  : menutup celah "session fixation" (penyerang menyiapkan
//           session lalu ikut masuk setelah korban login).
session_regenerate_id(true);

#**************************************************************************
#*  Simpan baris session baru dengan token acak
#**************************************************************************
$sessionQ = new SessionQuery();
$sessionQ->connect_e();
$token = $sessionQ->getToken($staff->getUserid());
if ($token == false) {
    $sessionQ->close();
    displayErrorPage($sessionQ);
}
$sessionQ->close();

#**************************************************************************
#*  Hapus isian form & error, lalu isi data login ke session
#**************************************************************************
unset($_SESSION["postVars"]);
unset($_SESSION["pageErrors"]);

$_SESSION["username"] = $staff->getUsername();
$_SESSION["userid"] = $staff->getUserid();
$_SESSION["firstName"] = $staff->getFirstName();
$_SESSION["lastName"] = $staff->getLastName();
$_SESSION["token"] = $token;
$_SESSION["hasAdminAuth"] = $staff->hasAdminAuth();
$_SESSION["hasCircAuth"] = $staff->hasCircAuth();
$_SESSION["hasCircMbrAuth"] = $staff->hasCircMbrAuth();
$_SESSION["hasCatalogAuth"] = $staff->hasCatalogAuth();
$_SESSION["hasReportsAuth"] = $staff->hasReportsAuth();

if (!isset($_SESSION["returnPage"]) || ($_SESSION["returnPage"] == "")) {
    $_SESSION["returnPage"] = '../home/index.php';
}

#**************************************************************************
#*  Arahkan ke halaman tujuan
#**************************************************************************
header("Location: " . $_SESSION["returnPage"]);
exit();

?>
