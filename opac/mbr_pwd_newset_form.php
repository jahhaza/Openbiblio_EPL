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
#*  Member sets a new password with the code from the e-mail link.
#*  Link: mbr_pwd_newset_form.php?mbrid=...&code=...
#**************************************************************************
$pwdResetWorkflow = PwdResetWorkflow::forMember();
$pwdNewsetSelf = "../opac/mbr_pwd_newset_form.php";
$pwdNewsetHeader = "../shared/header_opac.php";
$pwdNewsetTitleKey = "mbr_pwd_create_form_Resetheader";

require("../shared/pwd_newset.php");
?>
