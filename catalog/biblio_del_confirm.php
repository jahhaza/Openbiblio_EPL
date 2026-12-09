<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */
 
  require_once("../shared/common.php");
  $tab = "cataloging";
  $nav = "delete";
  require_once("../shared/logincheck.php");
  require_once("../classes/BiblioQuery.php");
  require_once("../classes/BiblioCopyQuery.php");
  require_once("../classes/BiblioHoldQuery.php");
  require_once("../classes/Localize.php");
  require_once("../classes/BiblioCsrf.php");
  $loc = new Localize(OBIB_LOCALE,$tab);

  $bibid = $_GET["bibid"];
  $biblioQ = new BiblioQuery();
  $biblioQ->connect_e();
  $biblio = $biblioQ->doQuery($bibid);
  $biblioFlds = $biblio->getBiblioFields();
  $title = '';
  if (isset($biblioFlds["245a"])) {
    $title .= $biblioFlds["245a"]->getFieldData();
  }
  if (isset($biblioFlds["245b"])) {
    $title .= $biblioFlds["245b"]->getFieldData();
  }
  $biblioQ->close();


  #****************************************************************************
  #*  Check for copies and holds
  #****************************************************************************
  $copyQ = new BiblioCopyQuery();
  $copyQ->connect_e();
  $copyQ->execSelect($bibid);
  $copyCount = $copyQ->getRowCount();
  $copyQ->close();

  $holdQ = new BiblioHoldQuery();
  $holdQ->connect_e();
  $holdQ->queryByBibid($bibid);
  $holdCount = $holdQ->getRowCount();
  $holdQ->close();

  #**************************************************************************
  #*  Show confirm page
  #**************************************************************************
  require_once("../shared/header.php");

  if (($copyCount > 0) or ($holdCount > 0)) {
?>
<div style="text-align: center;">
  <?php echo $loc->getText("biblioDelConfirmWarn",array("copyCount"=>$copyCount,"holdCount"=>$holdCount)); ?>
  <br><br>
  <a href="../shared/biblio_view.php?bibid=<?php echo HURL($bibid);?>"><?php echo $loc->getText("biblioDelConfirmReturn"); ?></a>
</div>

<?php
  } else {
?>
<div style="text-align: center;">
<form name="delbiblioform" method="POST" action="../catalog/biblio_del.php">
<?php echo BiblioCsrf::field(); ?>
<input type="hidden" name="bibid" value="<?php echo H($bibid); ?>">
<?php echo $loc->getText("biblioDelConfirmMsg",array("title"=>H($title))); ?>
<br><br>
      <input type="submit" value="<?php echo $loc->getText("catalogDelete"); ?>" class="button">
      <input type="button" onClick="self.location='../shared/biblio_view.php?bibid=<?php echo HURL($bibid);?>'" value="<?php echo $loc->getText("catalogCancel"); ?>" class="button">
</form>
</div>
<?php 
  }
  include("../shared/footer.php");
?>
