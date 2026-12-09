<?php
/*
 * This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */
session_cache_limiter(null);
require_once ("../shared/common.php");

if (OBIB_LATEST_DB_VERSION != OBIB_DB_VERSION) {
      header("Location: ../install/maintenance.php");
      exit();
}

$tab = "opac";
$nav = "home";
$helpPage = "opac";
$focus_form_name = "phrasesearch";
$focus_form_field = "searchText";
require_once ("../classes/DmQuery.php");
require_once ("../classes/Localize.php");
$loc = new Localize(OBIB_LOCALE, $tab);

$lookup = "N";
if (isset($_GET["lookup"])) {
    $lookup = "Y";
    $helpPage = "opacLookup";
}
if (isset($_GET["msg"])) {
    $msg = "<span class=\"error\">" . H($_GET["msg"]) . "</span><br><br>";
} else {
    $msg = "";
}
require_once ("../shared/header_opac.php");
?>

<h1>
    <?php echo $loc->getText("opac_Header"); ?>
</h1>
<?php echo $loc->getText("opac_WelcomeMsg"); ?>
<form name="phrasesearch" method="POST"
	action="../shared/biblio_search.php">
	<br />
	<table class="primary">
		<tr>
			<th valign="top" style="white-space: nowrap;" align="left">
                <?php echo $loc->getText("opac_SearchTitle"); ?>
                </th>
		</tr>
		<tr>
			<td style="white-space: nowrap;" class="primary"><label for="searchType" class="sr-only"><?php echo $loc->getText("opac_SearchTitle"); ?></label><select
				name="searchType" id="searchType">
					<option value="keyword" selected>
                        <?php echo $loc->getText("opac_Keyword"); ?>
                    
					
					
					
					<option value="author">
                        <?php echo $loc->getText("opac_Author"); ?>
                    
					
					
					
					<option value="title">
                        <?php echo $loc->getText("opac_Title"); ?>
                    
					
					
					
					<option value="subject">
                        <?php echo $loc->getText("opac_Subject"); ?>
                    
					
					
					
					<option value="all">
                        <?php echo $loc->getText("opac_All"); ?>
                    
					
					
					
					<option value="callno">
                        <?php echo $loc->getText("opac_Callno"); ?>
                
			
			
			
			</select> <label for="searchText" class="sr-only"><?php echo $loc->getText("opac_Search"); ?></label><input type="text" name="searchText" id="searchText" size="30"
				maxlength="256"> <input type="hidden" name="sortBy" value="default">
				<input type="hidden" name="tab" value="<?php echo H($tab); ?>"> <input
				type="hidden" name="lookup" value="<?php echo H($lookup); ?>"> <input
				type="submit" value="<?php echo $loc->getText("opac_Search"); ?>"
				class="button"></td>
		</tr>
	</table>
	<br>

	<table class="primary">
		<tr>
			<th valign="top" style="white-space: nowrap;" align="left">
                <?php
                echo $loc->getText('opac_SearchColl')?>
                </th>
			<th valign="top" style="white-space: nowrap;" align="left">
                <?php
                echo $loc->getText('opac_SearchMat')?>
                </th>
		</tr>
		<tr>
			<td style="white-space: nowrap;" class="primary"><span class="small">
					<script type="text/javascript">
                        function selectAll(ident) {
                            var checkBoxes = document.getElementsByName(ident);
                            for (i = 0; i < checkBoxes.length; i++) {
                                if (checkBoxes[i].checked == true) {
                                    checkBoxes[i].checked = false;
                                } else {
                                    checkBoxes[i].checked = true;
                                }
                            }
                        }
                    </script> <input type="checkbox" name="selectall" id="selectallColl"
					value="select_all" onclick="selectAll('collec[]');"><label for="selectallColl"><b>
                        <?php echo $loc->getText("opac_SearchInvert"); ?>
					</b></label><br>

                    <?php
                    $dmQ = new DmQuery();
                    $dmQ->connect_e();
                    $dms = $dmQ->get("collection_dm");
                    $dmQ->close();
                    foreach ($dms as $dm) {
                        $cbId = 'collec_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $dm->getCode());
                        echo '<input type="checkbox" id="' . H($cbId) . '" value="' . H($dm->getCode()) . '" name="collec[]"> <label for="' . H($cbId) . '">' . H($dm->getDescription()) . "</label><br>
";
                    }
                    ?>
                    </span></td>
			<td style="white-space: nowrap;" valign="top" class="primary"><span
				class="small"> <input type="checkbox" name="selectall" id="selectallMaterial"
					value="select_all" onclick="selectAll('material[]');"><label for="selectallMaterial"><b>
                        <?php echo $loc->getText("opac_SearchInvert"); ?>
                    </b></label><br>

                    <?php
                    $dmQ = new DmQuery();
                    $dmQ->connect_e();
                    $dms = $dmQ->get("material_type_dm");
                    $dmQ->close();
                    foreach ($dms as $dm) {
                        $cbId = 'material_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $dm->getCode());
                        echo '<input type="checkbox" id="' . H($cbId) . '" value="' . H($dm->getCode()) . '" name="material[]"> <label for="' . H($cbId) . '">' . H($dm->getDescription()) . "</label><br>
";
                    }
                    ?>

                </span></td>
		</tr>
	</table>
</form>
<?php echo $msg ?>
<?php include("../opac/recommendations_widget.php"); ?>

<?php include("../shared/footer.php"); ?>
