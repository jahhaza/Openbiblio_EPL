<?php
/*
 * This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once ("../shared/common.php");

$tab = "home";
$nav = "pwdforget";

require_once("../classes/PwdResetWorkflow.php");

#**************************************************************************
#*  Staff member sets a new password with the code from the e-mail link.
#*  Link: staff_pwd_newset_form.php?username=...&code=...
#**************************************************************************
// [RE-ENGINEERING C3 | TIPE: IDEA FUSION = IMPROVEMENT + INOVASI]
// SEBELUM : file ini berisi seluruh logika reset (~170 baris) dan punya
//           celah: sandi tetap diganti walau kode salah.
// SESUDAH : hanya pengaturan untuk staf; logika ada di
//           shared/pwd_newset.php. Link e-mail lama tetap berfungsi.
$pwdResetWorkflow = PwdResetWorkflow::forStaff();
$pwdNewsetSelf = "../admin/staff_pwd_newset_form.php";
$pwdNewsetHeader = "../shared/header.php";
$pwdNewsetTitleKey = "staff_pwd_reset_form_Resetheader";

require("../shared/pwd_newset.php");
?>
