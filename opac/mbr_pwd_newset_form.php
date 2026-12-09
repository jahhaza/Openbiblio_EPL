<?php
/*
 * This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once ("../shared/common.php");

$tab = "opac";
$nav = "pwdforget";
$helpPage = "opac";

require_once("../classes/PwdResetWorkflow.php");

#**************************************************************************
#*  Anggota membuat sandi baru dengan kode dari link e-mail.
#*  Link: mbr_pwd_newset_form.php?mbrid=...&code=...
#**************************************************************************
// [RE-ENGINEERING C3 | TIPE: IDEA FUSION = IMPROVEMENT + INOVASI]
// SEBELUM : file ini berisi seluruh logika reset (~170 baris) dan punya
//           celah: sandi tetap diganti walau kode salah.
// SESUDAH : hanya pengaturan untuk anggota; logika ada di
//           shared/pwd_newset.php. Link e-mail lama tetap berfungsi.
$pwdResetWorkflow = PwdResetWorkflow::forMember();
$resetFormSelf = "../opac/mbr_pwd_newset_form.php";
$resetFormHeader = "../shared/header_opac.php";
$resetFormTitleKey = "mbr_pwd_create_form_Resetheader";

require("../shared/pwd_newset.php");
?>
