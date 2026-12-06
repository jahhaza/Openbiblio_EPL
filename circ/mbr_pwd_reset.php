<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */
 
  require_once("../shared/common.php");
  $tab = "circulation";
  $restrictToMbrAuth = TRUE;
  $nav = "PwdReset";
  $restrictInDemo = true;
  require_once("../shared/logincheck.php");

  require_once("../classes/PwdResetWorkflow.php");
  require_once("../functions/errorFuncs.php");
  require_once("../classes/Localize.php"); 
  $loc = new Localize(OBIB_LOCALE, 'shared');
  
  #****************************************************************************
  #*  Checking for post vars.  Go back to form if none found.
  #****************************************************************************
  if (count($_POST) == 0) {
    header("Location: ../circ/index.php");
    exit();
  }

  #****************************************************************************
  #*  Validasi lalu simpan sandi baru anggota (workflow reset sandi bersama)
  #****************************************************************************
  $mbrid = $_POST["mbrid"];

  // [RE-ENGINEERING C3 | TIPE: IDEA FUSION = IMPROVEMENT + INOVASI]
  // SEBELUM : validasi sandi + query reset ditulis sendiri di file ini.
  // SESUDAH : memakai workflow bersama -> aturan sama untuk staf & anggota.
  $workflow = PwdResetWorkflow::forMember();
  $mbr = new Member();
  $mbr->setMbrid($mbrid);
  if (!$workflow->changePassword($mbr, $_POST["pwd"], $_POST["pwdRepeat"])) {
    $pageErrors["pwdError"] = $workflow->getErrorText($loc);
    $_SESSION["pageErrors"] = $pageErrors;
    $_SESSION["postVars"] = array("mbrid" => $mbrid);
    header("Location: ../circ/mbr_pwd_reset_form.php?mbrid=" . U($mbrid));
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

  echo $loc->getText("PwdResetSuccessfully");?>
  <br><br>
  <a href="../circ/mbr_view.php?mbrid=<?php echo U($mbrid); ?>"> <?php echo $loc->getText("mbr_return"); ?> </a>
  

  <?php require_once("../shared/footer.php"); ?>
