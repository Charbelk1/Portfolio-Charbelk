<?php



session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if ($_SESSION['dbName'] == "") {
	header("location:../index.php");
} 
 
// Turn off error reporting
ini_set('error_reporting', 0);
set_time_limit(0);
include 'phpqrcode/qrlib.php';
include("config.inc.php");
include("functions_items.php");
include("Functions_UserAccess.php");

$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
$connection1 = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");


mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");
mysqli_select_db($connection1, $_SESSION['dbName']) or die("Could not find DB");






if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
	@mysqli_query($connection, "SET NAMES 'utf8'");
	@mysqli_query($connection, 'SET CHARACTER SET utf8');
	mysqli_set_charset($connection, 'utf8');
}



$query_login = "select ifnull(access_belongstogrp,0) as login_belongstogrp , language_name as language, access_code as user_account
			  from " . $_SESSION['dbLabel'] . ".access 
			  Left join " . $_SESSION['dbLabel'] . ".languages on languages.language_id = access_language 
			  where access_code='" . $_SESSION['useraccount'] . "' and access_id='" . $_SESSION['accessid'] . "' ";
$resultlogin = mysqli_query($connection, $query_login) or die(mysqli_error($connection));
while ($rows = mysqli_fetch_array($resultlogin)) {
	extract($rows);
}
/*
$query_login = "select ifNull(FI_ItemsApp,0) as FI_ItemsApp,ifNull(FI_ItemsMod,0) as FI_ItemsMod,ifNull(FI_ItemsDel,0) as FI_ItemsDel,FI_SellingPriceInItems as FI_SellingPriceInItems,
			FI_CostPriceInItems as FI_CostPriceInItems,RI_SatementofItems as RI_SatementofItems,language
			from " . $_SESSION['dbLabel'] . ".login where user_account='" . $_SESSION['useraccount'] . "' and Upper(Login_Schema) = Upper('" . $_SESSION['dbName'] . "')  ";
$resultlogin = mysqli_query($connection, $query_login) or die(mysqli_error($connection));



while ($rows = @mysqli_fetch_array($resultlogin)) {
    extract($rows);
}
	*/

$sub_result = getformdetails('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
//echo  $query_login;
$row_login = mysqli_fetch_row($sub_result);
$Form_View = $row_login[7];
$loginaccess = $Form_View;
$FI_ItemsApp	= $row_login[1];
$FI_ItemsMod  = $row_login[2];
$FI_ItemsDel  = $row_login[3];
$FI_Print = $row_login[4];
$FI_Preview = $row_login[5];
$FI_Excel = $row_login[6];
// SHould be tabs not conditions
$FI_SellingPriceInItems =  getConditionsvalue('FI_SellingPriceInItems', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$FI_CostPriceInItems =  getConditionsvalue('FI_CostPriceInItems', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$FI_ShowPriceHistory = getConditionsvalue('FI_ShowPriceHistory', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
///////////////////////////////
$Module_Mass = getCompanyConditionsvalue('Module_Mass', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

$sub_result = getformdetails('Statement of Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
$row_login = mysqli_fetch_row($sub_result);
$RI_SatementofItems = $row_login[7];

if ($loginaccess == '' or $loginaccess == 0)
	header("location:menu.php");

$querymodule = " Select ifNull(Module_CostCenterParent,0) As Module_CostCenterParent, ifNull(Module_ProjectParent,0) As Module_ProjectParent, ifNull(Module_BPPlan,0) As Module_BPPlan, ifnull(Module_ClientDiscount,0) as Module_ClientDiscount,
		ifnull(module_PriceByQty,0) as module_PriceByQty
		From Module";
$resultmodule = @mysqli_query($connection, $querymodule) or die(mysqli_error($connection));
while ($rowmodule = @mysqli_fetch_array($resultmodule)) {
	extract($rowmodule);
}

$itemSequenceUiType = '';
$itemSequenceUiSource = '';
$itemSequenceDefaultResult = get_default_itemsequence($connection);
if ($itemSequenceDefaultResult && ($itemSequenceDefaultRow = mysqli_fetch_assoc($itemSequenceDefaultResult))) {
	$itemSequenceUiType = strtoupper(trim($itemSequenceDefaultRow['itemsequence_type']));
	$itemSequenceUiSource = strtoupper(trim($itemSequenceDefaultRow['itemsequence_source']));
}



$querymastercostcenter = " select distinct Mastercostcenter from " . $_SESSION['dbLabel'] . ".loginstk " .
	" where loginstk.user_account='" . $_SESSION['useraccount'] . "' " .
	" and (Mastercostcenter is not null and Mastercostcenter != '') ";

$costcentermasterresult  = @mysqli_query($connection, $querymastercostcenter) or die(mysqli_error($connection));
$costcentermasterexist   = mysqli_num_rows($costcentermasterresult);



$query1 = " select distinct costcent.costcent_code as costcent_code, costcent_name as costcent_name " .
	" from Costcent  ";
if ($costcentermasterexist > 0) {
	$query1 = $query1 . " inner join ( select distinct Mastercostcenter from " . $_SESSION['dbLabel'] . ".loginstk " .
		"			   where loginstk.user_account='" . $_SESSION['useraccount'] . "' " .
		"             and (Mastercostcenter is not null and Mastercostcenter != '') " .
		"			 ) CstMasterQry on ifnull(Costcent.CostCent_Code ,concat(CstMasterQry.Mastercostcenter,'%')) like concat(CstMasterQry.Mastercostcenter,'%') ";
}

$query1 = $query1 . " left join " . $_SESSION['dbLabel'] . ".loginstk on (($Module_CostCenterParent=1 and costcent.costcent_code like concat(ifnull(loginstk.costcent_code,costcent.costcent_code),'%')) or ($Module_CostCenterParent=0 and costcent.costcent_code = loginstk.costcent_code )) " .
	" where user_account='" . $_SESSION['useraccount'] . "' " .
	" and (loginstk.costcent_code is not null and loginstk.costcent_code != '') " .
	" and ifnull(costcent.costcent_deactivate,0) = 0 " .
	" ";

$query1 = $query1 . " and (costcent.Costcent_code  like" . "('%" . $PRef . "%') or Costcent_name like" . "('%" . $PRef . "%')) and ifnull(Costcent_Deactivate,0)=0 " .
	" order by costcent.costcent_code";




$result1 = @mysqli_query($connection, $query1) or die(mysqli_error($connection));


// echo $query1;exit;

$costcentrows   = mysqli_num_rows($result1);
if ($costcentrows != 0) {

	$costcent_array = "";
	$i = 0;
	$costcent_array = "(";
	while ($rows = @mysqli_fetch_array($result1)) {


		if ($i == 0) {
			$costcent_array = $costcent_array . "'" . $rows[0] . "'";
		} else {
			$costcent_array = $costcent_array . ",'" . $rows[0] . "'";
		}
		$i = $i + 1;
	}
	$costcent_array = $costcent_array . ")";

	//echo $costcent_array; echo "<br>";
	$filtercostcent = "and ( costcent_code in";
	$filtercostcent = $filtercostcent . $costcent_array;


	$filtercostcent .= " or costcent_code IS NULL   or costcent_code = '')";

	//  echo $filtercostcent;exit;
}

$querymasterproject = " select distinct Masterproject from " . $_SESSION['dbLabel'] . ".loginstk " .
	" where loginstk.user_account='" . $_SESSION['useraccount'] . "' " .
	" and (Masterproject is not null and Masterproject != '') ";

$projectmasterresult  = @mysqli_query($connection, $querymasterproject) or die(mysqli_error($connection));
$projectmasterexist   = mysqli_num_rows($projectmasterresult);

$queryproj1 = " select distinct project.project_code as project_code, project_name as project_name " .
	" from Project  ";
if ($projectmasterexist > 0) {
	$queryproj1 = $queryproj1 . " inner join ( select distinct Masterproject from " . $_SESSION['dbLabel'] . ".loginstk " .
		"			   where loginstk.user_account='" . $_SESSION['useraccount'] . "' " .
		"             and (Masterproject is not null and Masterproject != '') " .
		"			 ) PrjMasterQry on ifnull(Project.Project_Code ,concat(PrjMasterQry.Masterproject,'%')) like concat(PrjMasterQry.Masterproject,'%') ";
}

$queryproj1 = $queryproj1 . " left join " . $_SESSION['dbLabel'] . ".loginstk on (($Module_ProjectParent=1 and project.project_code like concat(ifnull(loginstk.project_code,project.project_code),'%')) or ($Module_ProjectParent=0 and project.project_code = loginstk.project_code )) " .
	" where user_account='" . $_SESSION['useraccount'] . "' " .
	" and (loginstk.project_code is not null and loginstk.project_code != '') " .
	" and ifnull(project.project_deactivate,0) = 0 " .
	" order by project.project_code";

$resultproj1 = @mysqli_query($connection, $queryproj1) or die(mysqli_error($connection));

$projectrestrictrows = mysqli_num_rows($resultproj1);
$project_array = "";
if ($projectrestrictrows != 0) {

	$i = 0;
	$project_array = "(";
	while ($rows = @mysqli_fetch_array($resultproj1)) {
		if ($i == 0) {
			$project_array = $project_array . "'" . $rows[0] . "'";
		} else {
			$project_array = $project_array . ",'" . $rows[0] . "'";
		}
		$i = $i + 1;
	}
	$project_array = $project_array . ")";

	$filterproject = "and ( items.Project_Code in";
	$filterproject = $filterproject . $project_array;
	$filterproject .= " or items.Project_Code IS NULL   or items.Project_Code = '')";
}


//by rod  end check cost center 


class tabs
{
	var $name;
	var $tabs;
	var $active;
	var $current;
	function start($name)
	{

		if (empty($this->active)) {
			$this->active = $name;
		}
		$this->current = $name;
		ob_start();
	}
	function end()
	{
		$this->tabs[$this->current] = ob_get_contents();
		ob_end_clean();
	}
	function run()
	{

		if (count($this->tabs) > 0) {
			echo "<DIV CLASS='tabs'>\n";
			$jsClear = "";
			foreach ($this->tabs as $tabname => $tabcontent) {
				$tabid = "tab_" . $this->name . "_$tabname";
				$contentid = "tabcontent_" . $this->name . "_$tabname";
				$jsClear .= "\tdocument.getElementById('$tabid').className = 'tab_inactive';\n";
				$jsClear .= "\tdocument.getElementById('$contentid').style.display = 'none';\n";
			}
			echo "<script type=\"text/javascript\">\n";
			echo "function tab_" . $this->name . "(id,fieldname){\n";



			echo "$jsClear";
			echo "\tdocument.getElementById('tab_" . $this->name . "_'+id).className = 'tab_active';\n";
			echo "\tdocument.getElementById('tabcontent_" . $this->name . "_'+id).style.display = '';\n";
			echo "	
				//alert(fieldname);
				if(fieldname!='' && fieldname!=undefined)
					
					document.items[fieldname].focus();
				";
			echo "}\n";
			echo "</script>\n";
			foreach ($this->tabs as $tabname => $tabcontent) {
				$tabid = "tab_" . $this->name . "_$tabname";
				$contentid = "tabcontent_" . $this->name . "_$tabname";
				echo "<DIV CLASS='";
				if ($this->active == $tabname) {
					echo "tab_active";
				} else {
					echo "tab_inactive";
				}
				echo "' ID='$tabid' ";
				echo "onClick=\"tab_" . $this->name . "('$tabname');\">$tabname</DIV>\n";
			}
			echo "<DIV STYLE='float: center; clear:both;'></DIV>\n";
			foreach ($this->tabs as $tabname => $tabcontent) {
				$contentid = "tabcontent_" . $this->name . "_$tabname";
				echo "<DIV ID = '$contentid' CLASS='tab_content' STYLE='display: ";
				if ($this->active == $tabname) {
					echo "block";
				} else {
					echo "none";
				}
				echo ";'>$tabcontent</DIV>\n";
			}
			echo "</DIV>\n";
			echo "<DIV STYLE='clear: both;'></DIV>\n";
		}
	}
}



/* Legacy items_label/buttons_label language block replaced by shared FieldArray/ButtonArray setup.
//echo $language;


$querylang = "select 
			language, code as code_label, vat as vat_label, currency as currency_label, activedate as activeat, inactivedate as inactiveat,
			creationdate, createdby, longdesc, 
			item_group, description_arabic, subgroup, description, costcenter, supplier, project, remark,
			warehouse, package, lastprice, minimumprice, fixedcost, category, discount, reducer, retarder, 
			Gloss, Adhesion, Alkali, Scuff, Shade, Strength, Packing, Viscositydirect, Viscosityreduced, name,
			sellingprice, qtyexist, lastcostusd, aubroupsupplier, disporder, minqty, maxqty, subseq, avgcost,
			wholeunit, gweight, netweight, volume, reverseprodu, nonstock_item as nonstock_item_label, item_serialno, evaluateqtyunit, 
			codeexp, exp_ar, exp_en, exp_fr, production, ttcinclude, print_item, pack, promotion, color, upload,
			picture, barcode1, barcode2, barcode3, generate_barcode2, quantity, additem_unit, History, Transfer,
			modifyingsellpr as modifying, lastcost as lastcost_label, sellingngn, sellingusd, attribute, value as value_label, unit, quantityproduced, item as item_label, 
			Cost as cost_label, Stage, Barcode, FromDate, ToDate, Qty, reference, NGN, Chg, QtyRet, chg_r, USD, Price, perunit,
			warehousecode, qty_producedin, qtyproduceout, qty_entered, qtydelivered, qty_sold,
			qty_p_ordered, qty_sordered, qty_availabe, rangefrom, rangeto, rebate, Promotion_Qty,description_french,
			average_cost,barcode,price,
			currency_item,item_date,wh,discount_abr,expire,additem,attribut_param,
			 search_att, total, tab1, tab2, tab3, tab4, tab5, tab6, tab7, tab8, tab9,history, businessPoint , copyfrom,mainpage, others, attributes, manufacturedcode, costprice, itemrebate, itemoption,
			 ItemGift, familycode_label
			from " . $_SESSION['dbLabel'] . ".items_label 
			where 
			language='$language';";





//echo $querylang;
$resultlang = @mysqli_query($connection, $querylang) or die(mysqli_error($connection));
while ($rows = @mysqli_fetch_array($resultlang)) {
	extract($rows);
}

$querylang = "select language, buttonclear, save, print, find, clear, results, page,
		Add_button,check_button,remainchar,submit_button,excel
		from " . $_SESSION['dbLabel'] . ".buttons_label 
		where language='$language'";
//echo $querylang;


$resultlang = @mysqli_query($connection, $querylang) or die(mysqli_error($connection));
while ($rows = @mysqli_fetch_array($resultlang)) {
	//extract($rows);

	$buttonclear = $rows[1];
	$save = $rows[2];
	$print = $rows[3];
	$find = $rows[4];
	$clear = $rows[5];
	$results = $rows[6];
	$page = $rows[7];
	$add = $rows[8];
	$check = $rows[9];
	$Remaining = $rows[10];
	$submit_button = $rows[11];
	$excel = $rows[12];
}



//echo $language;

*/
$FieldArray = array();
$ButtonArray = array();
$vMandatoryFields = '';

$itemsFieldMap = array(
	'items' => array('itemsbrowsertitle_label', 'Items'),
	'code' => array('code_label', 'Code'),
	'vat' => array('vat_label', 'VAT'),
	'currency' => array('currency_label', 'Currency'),
	'itemsmain_active' => array('activeat', 'Active Date'),
	'itemsmain_inactive' => array('inactiveat', 'Inactive Date'),
	'itemsmain_creationdate' => array('creationdate', 'Creation Date'),
	'itemsmain_createdby' => array('createdby', 'Created By'),
	'itemsmain_notavailable' => array('not_available', 'Not Available'),
	'itemsmain_longdesc' => array('longdesc', 'Long Description'),
	'item_group' => array('item_group', 'Item Group'),
	'group' => array('group_label', 'Group'),
	'description_arabic' => array('description_arabic', 'Arabic Description'),
	'subgroup' => array('subgroup', 'Subgroup'),
	'description' => array('description', 'Description'),
	'supplier' => array('supplier', 'Supplier'),
	'remark' => array('remark', 'Remark'),
	'warehouse' => array('warehouse', 'Warehouse'),
	'itemsmain_package' => array('package', 'SubCategory'),
	'itemsmain_category' => array('category', 'Category'),
	'itemsmain_reducer' => array('reducer', 'Reducer'),
	'itemsmain_retarder' => array('retarder', 'Retarder'),
	'itemsmain_gloss' => array('Gloss', 'Gloss'),
	'itemsmain_adhesion' => array('Adhesion', 'Adhesion'),
	'itemsmain_alkali' => array('Alkali', 'Alkali'),
	'itemsmain_scuff' => array('Scuff', 'Scuff'),
	'itemsmain_shade' => array('Shade', 'Shade'),
	'itemsmain_strength' => array('Strength', 'Strength'),
	'itemsmain_packing' => array('Packing', 'Packing'),
	'itemsmain_itemoption' => array('itemoptionfieldlabel', 'Item Option'),
	'itemsmain_viscositydirect' => array('Viscositydirect', 'Viscosity Direct'),
	'itemsmain_viscosityreduced' => array('Viscosityreduced', 'Viscosity Reduced'),
	'itemscostpricetab_gridname' => array('name', 'Name'),
	'sellingprice' => array('sellingprice', 'Selling Price'),
	'itemswarehousetab_qtyexist' => array('qtyexist', 'Qty Exist'),
	'lastcostusd' => array('lastcostusd', 'Last Cost USD'),
	'aubroupsupplier' => array('aubroupsupplier', 'Supplier Group'),
	'itemsotherstab_disporder' => array('disporder', 'Display Order'),
	'itemsmain_minqty' => array('minqty', 'Min Qty'),
	'itemsmain_maxqty' => array('maxqty', 'Max Qty'),
	'subseq' => array('subseq', 'Sub Sequence'),
	'itemmastercardtab_code' => array('itemmastercardtab_code', 'Code'),
	'itemmastercardtab_desc' => array('itemmastercardtab_desc', 'Description'),
	'itemmastercardtab_curr' => array('itemmastercardtab_curr', 'Currency'),
	'itemmastercardtab_extlength' => array('itemmastercardtab_extlength', 'Ext. Length'),
	'itemmastercardtab_extwidth' => array('itemmastercardtab_extwidth', 'Ext. Width'),
	'itemmastercardtab_extheight' => array('itemmastercardtab_extheight', 'Ext. Height'),
	'itemmastercardtab_quality' => array('itemmastercardtab_quality', 'Quality'),
	'itemmastercardtab_country' => array('itemmastercardtab_country', 'Country'),
	'itemsotherstab_avgcost' => array('avgcost', 'Average'),
	'wholeunit' => array('wholeunit', 'Whole Unit'),
	'itemsotherstab_gweight' => array('gweight', 'G. Weight'),
	'itemsotherstab_netweight' => array('netweight', 'Net Weight'),
	'itemsotherstab_volume' => array('volume', 'Volume'),
	'reverseprodu' => array('reverseprodu', 'Reverse Production'),
	'itemsotherstab_nonstock' => array('nonstock_item_label', 'Non Stock Item'),
	'itemsotherstab_serialno' => array('item_serialno', 'Serial No'),
	'itemsotherstab_mplreel' => array('item_mplreel', 'Mpl Reel'),
	'itemsotherstab_evaluateqty' => array('evaluateqtyunit', 'Evaluate Qty Unit'),
	'itemsotherstab_codeexp' => array('codeexp', 'Code Export'),
	'exp_ar' => array('exp_ar', 'Export AR'),
	'exp_en' => array('exp_en', 'Export EN'),
	'exp_fr' => array('exp_fr', 'Export FR'),
	'production' => array('production', 'Production'),
	'itemsotherstab_ttcinclude' => array('ttcinclude', 'TTC Include'),
	'itemsotherstab_printitem' => array('print_item', 'Print Item'),
	'pack' => array('pack', 'Pack'),
	'itemsotherstab_promotion' => array('promotion', 'Promotion'),
	'itemsotherstab_color' => array('color', 'Color'),
	'upload' => array('upload', 'Upload'),
	'picture' => array('picture', 'Picture'),
	'itemsotherstab_barcode1' => array('barcode1', 'Barcode 1'),
	'barcode2' => array('barcode2', 'Barcode 2'),
	'itemsotherstab_barcode3' => array('barcode3', 'Barcode 3'),
	'quantity' => array('quantity', 'Quantity'),
	'additem_unit' => array('additem_unit', 'Unit'),
	'History' => array('History', 'History'),
	'itemssellingtab_transfer' => array('itemssellingtab_transfer', 'Transfer'),
	'itemssellingtab_modifyingsellpr' => array('itemssellingtab_modifyingsellpr', 'Modifying'),
	'itemssellingtab_lastcost' => array('itemssellingtab_lastcost', 'Last Cost'),
	'itemssellingtab_code' => array('itemssellingtab_code', 'Code'),
	'itemssellingtab_desc' => array('itemssellingtab_desc', 'Description'),
	'itemssellingtab_curr' => array('itemssellingtab_curr', 'Currency'),
	'sellingngn' => array('sellingngn', 'Selling NGN'),
	'sellingusd' => array('sellingusd', 'Selling USD'),
	'attribute' => array('attribute', 'Attribute'),
	'value' => array('value_label', 'Value'),
	'unit' => array('unit', 'Unit'),
	'itemsattributestab_code' => array('itemsattributestab_code', 'Code'),
	'itemsattributestab_desc' => array('itemsattributestab_desc', 'Description'),
	'itemsattributestab_curr' => array('itemsattributestab_curr', 'Currency'),
	'itemspacktab_code' => array('itemspacktab_code', 'Code'),
	'itemspacktab_desc' => array('itemspacktab_desc', 'Description'),
	'itemspacktab_curr' => array('itemspacktab_curr', 'Currency'),
	'itemspacktab_quantityproduced' => array('itemspacktab_quantityproduced', 'Quantity Produced'),
	'itemspacktab_group' => array('itemspacktab_group', 'Group'),
	'itemspacktab_packitem' => array('itemspacktab_packitem', 'Item'),
	'itemspacktab_warehouse' => array('itemspacktab_warehouse', 'Warehouse'),
	'itemspacktab_qty' => array('itemspacktab_qty', 'Qty'),
	'itemspacktab_cost' => array('itemspacktab_cost', 'Cost'),
	'itemspacktab_fromdate' => array('itemspacktab_fromdate', 'From Date'),
	'itemspacktab_todate' => array('itemspacktab_todate', 'To Date'),
	'itemspacktab_stage' => array('itemspacktab_stage', 'Stage'),
	'itemspacktab_iscalculated' => array('itemspacktab_iscalculated', 'iscalculated'),
	'itemspacktab_deductionIsper' => array('itemspacktab_deductionIsper', 'Deduction'),
	'itemscostpricetab_code' => array('itemscostpricetab_code', 'Code'),
	'itemscostpricetab_desc' => array('itemscostpricetab_desc', 'Description'),
	'itemscostpricetab_curr' => array('itemscostpricetab_curr', 'Currency'),
	'itemscostpricetab_wh' => array('itemscostpricetab_wh', 'WH'),
	'itemscostpricetab_avgcost' => array('itemscostpricetab_avgcost', 'Average Cost'),
	'itemswarehousetab_code' => array('itemswarehousetab_code', 'Code'),
	'itemswarehousetab_desc' => array('itemswarehousetab_desc', 'Description'),
	'itemswarehousetab_curr' => array('itemswarehousetab_curr', 'Currency'),
	'itemsrebatetab_code' => array('itemsrebatetab_code', 'Code'),
	'itemsrebatetab_desc' => array('itemsrebatetab_desc', 'Description'),
	'itemsrebatetab_curr' => array('itemsrebatetab_curr', 'Currency'),
	'itemsoptiontab_code' => array('itemsoptiontab_code', 'Code'),
	'itemsoptiontab_desc' => array('itemsoptiontab_desc', 'Description'),
	'itemsoptiontab_curr' => array('itemsoptiontab_curr', 'Currency'),
	'itemsoptiontab_costcenter' => array('itemsoptiontab_costcenter', 'Cost Center'),
	'itemsoptiontab_project' => array('itemsoptiontab_project', 'Project'),
	'itemsoptiontab_lastprice' => array('itemsoptiontab_lastprice', 'Last Price'),
	'itemsoptiontab_warehouse' => array('itemsoptiontab_warehouse', 'Warehouse'),
	'itemsoptiontab_supplier' => array('itemsoptiontab_supplier', 'Supplier'),
	'itemsoptiontab_sellingprice' => array('itemsoptiontab_sellingprice', 'Selling Price'),
	'itemsoptiontab_minimumprice' => array('itemsoptiontab_minimumprice', 'Minimum Price'),
	'itemsoptiontab_discount' => array('itemsoptiontab_discount', 'Discount'),
	'itemsoptiontab_costpercent' => array('itemsoptiontab_costpercent', 'Cost %'),
	'itemsoptiontab_fixedcost' => array('itemsoptiontab_fixedcost', 'Fixed Cost'),
	'itemsclientsuppliertab_code' => array('itemsclientsuppliertab_code', 'Code'),
	'itemsclientsuppliertab_desc' => array('itemsclientsuppliertab_desc', 'Description'),
	'itemsclientsuppliertab_curr' => array('itemsclientsuppliertab_curr', 'Currency'),
	'itemsclientsuppliertab_clientcode' => array('itemsclientsuppliertab_clientcode', 'Code'),
	'itemsclientsuppliertab_clientitemcode' => array('itemsclientsuppliertab_clientitemcode', 'Item Code'),
	'itemsclientsuppliertab_type' => array('itemsclientsuppliertab_type', 'Client/Supplier'),
	'item' => array('item_label', 'Item'),
	'Cost' => array('cost_label', 'Cost'),
	'itemspacktab_gridstage' => array('Stage', 'Stage'),
	'Barcode' => array('Barcode', 'Barcode'),
	'itemspacktab_gridbarcode' => array('itemspacktab_gridbarcode', 'Barcode'),
	'itemspacktab_gridfromdate' => array('FromDate', 'From Date'),
	'itemspacktab_gridtodate' => array('ToDate', 'To Date'),
	'itemscostpricetab_gridqty' => array('Qty', 'Qty'),
	'itemscostpricetab_gridreference' => array('reference', 'Reference'),
	'NGN' => array('NGN', 'NGN'),
	'itemscostpricetab_gridchg' => array('Chg', 'Chg'),
	'itemscostpricetab_gridqtyret' => array('QtyRet', 'Qty Ret'),
	'itemscostpricetab_gridchgr' => array('chg_r', 'Chg R'),
	'USD' => array('USD', 'USD'),
	'itemscostpricetab_gridprice' => array('Price', 'Price'),
	'itemscostpricetab_gridperunit' => array('perunit', 'Per Unit'),
	'warehousecode' => array('warehousecode', 'Warehouse Code'),
	'itemswarehousetab_qtyproducedin' => array('qty_producedin', 'Qty Produced In'),
	'itemswarehousetab_qtyproducedout' => array('qtyproduceout', 'Qty Produced Out'),
	'itemswarehousetab_qtyentered' => array('qty_entered', 'Qty Entered'),
	'itemswarehousetab_qtydelivered' => array('qtydelivered', 'Qty Delivered'),
	'itemswarehousetab_qtysold' => array('qty_sold', 'Qty Sold'),
	'itemswarehousetab_qtypordered' => array('qty_p_ordered', 'Qty P Ordered'),
	'itemswarehousetab_qtysordered' => array('qty_sordered', 'Qty S Ordered'),
	'itemswarehousetab_qtyavailable' => array('qty_availabe', 'Qty Available'),
	'itemsrebatetab_rangefrom' => array('rangefrom', 'Range From'),
	'itemsrebatetab_rangeto' => array('rangeto', 'Range To'),
	'itemsrebatetab_rebate' => array('rebate', 'Rebate'),
	'Promotion_Qty' => array('Promotion_Qty', 'Promotion Qty'),
	'description_french' => array('description_french', 'French Description'),
	'barcode' => array('barcode', 'Barcode'),
	'price' => array('price', 'Price'),
	'currency_item' => array('currency_item', 'Currency'),
	'itemscostpricetab_griddate' => array('item_date', 'Date'),
	'itemscostpricetab_gridwh' => array('wh', 'WH'),
	'itemscostpricetab_griddiscabr' => array('discount_abr', 'Disc.'),
	'itemscostpricetab_gridexpire' => array('expire', 'Expire'),
	'attribut_param' => array('attribut_param', 'Attribute Parameter'),
	'search_att' => array('search_att', 'Search Attribute'),
	'total' => array('total', 'Total'),
	'itemsqtyexist' => array('itemsqtyexist_label', 'Qty Exist'),
	'tab1' => array('tab1', 'Tab 1'),
	'tab2' => array('tab2', 'Tab 2'),
	'tab3' => array('tab3', 'Tab 3'),
	'tab4' => array('tab4', 'Tab 4'),
	'tab5' => array('tab5', 'Tab 5'),
	'tab6' => array('tab6', 'Tab 6'),
	'tab7' => array('tab7', 'Tab 7'),
	'tab8' => array('tab8', 'Tab 8'),
	'tab9' => array('tab9', 'Tab 9'),
	'history' => array('history', 'History'),
	'itemssellingtab_businesspoint' => array('itemssellingtab_businesspoint', 'Business Point'),
	'copyfrom' => array('copyfrom', 'Copy From'),
	'mainpage' => array('mainpage', 'Main Page'),
	'others' => array('others', 'Others'),
	'attributes' => array('attributes', 'Attributes'),
	'itemsclassificationtab' => array('classification_tab', 'Classification'),
	'manufacturedcode' => array('manufacturedcode', 'Manufactured Code'),
	'costprice' => array('costprice', 'Cost Price'),
	'itemrebate' => array('itemrebate', 'Item Rebate'),
	'itemmastercard' => array('itemmastercard', 'Item MasterCard'),
	'itemoption' => array('itemoption', 'Item Option'),
	'pricehistory' => array('pricehistory', 'Selling Price History'),
	'batchmaster' => array('batchmaster_label', 'Batch Master'),
	'batchtab_date' => array('batchtab_date_label', 'Date'),
	'batchtab_transtype' => array('batchtab_transtype_label', 'Trans. Type'),
	'batchtab_transid' => array('batchtab_transid_label', 'Trans. ID'),
	'batchtab_warehouse' => array('batchtab_warehouse_label', 'Warehouse'),
	'batchtab_batchno' => array('batchtab_batchno_label', 'Batch No'),
	'batchtab_mplreel' => array('batchtab_mplreel_label', 'MPL Reel'),
	'batchtab_expiredate' => array('batchtab_expiredate_label', 'Expire Date'),
	'batchtab_parameter' => array('batchtab_parameter_label', 'Parameter'),
	'batchtab_qtyin' => array('batchtab_qtyin_label', 'Qty In'),
	'batchtab_qtyout' => array('batchtab_qtyout_label', 'Qty Out'),
	'batchtab_balance' => array('batchtab_balance_label', 'Balance'),
	'batchtab_user' => array('batchtab_user_label', 'User'),
	'batchtab_total' => array('batchtab_total_label', 'Total'),
	'itemsotherstab_itemgift' => array('ItemGift', 'Item Gift'),
	'itemsmain_familycode' => array('familycode_label', 'Family Code'),
	'mandatory' => array('mandatory_label', 'Mandatory'),
	'itemsmain_attrmandatoryyes' => array('itemsmain_attrmandatoryyes_label', 'Yes'),
	'copy_attribute' => array('copy_attribute_label', 'Copy Attribute'),
	'add_attribute' => array('add_attribute_label', 'Add Attribute'),
	'value_source' => array('value_source_label', 'Value Source'),
	'text' => array('text_label', 'Text'),
	'color_family' => array('color_family_label', 'Color Family'),
	'item_class' => array('item_class_label', 'Class'),
	'invoice_type' => array('invoice_type_label', 'Invoice Type'),
	'item_type' => array('item_type_label', 'Item Type'),
	'last_subsequence' => array('last_subsequence_label', 'Last Sub-Sequence'),
	'sequence' => array('sequence_label', 'Sequence'),
	'print_barcode' => array('print_barcode_label', 'Print Barcode'),
	'item_with_discount' => array('item_with_discount_label', 'Item With Discount'),
	'catalogue' => array('catalogue_label', 'Catalogue'),
	'handling_fees' => array('handling_fees_label', 'Handling Fees'),
	'semi_finished' => array('semi_finished_label', 'Semi Finished'),
	'today' => array('today_label', 'Today'),
	'cost_percent' => array('cost_percent_label', 'Cost %'),
	'fefo' => array('fefo_label', 'FEFO'),

	// hardcoded-text sweep
	'editrecord' => array('editrecord_label', 'Edit Record'),
	'deleterecord' => array('deleterecord_label', 'Delete Record'),
	'submitrecord' => array('submitrecord_label', 'Submit Record'),
	'itemsdetailstip' => array('itemsdetailstip_label', 'Items Details'),
	'itemsstatementtip' => array('itemsstatementtip_label', 'Statement Of Items'),
	'itemsdeletedetailtip' => array('itemsdeletedetailtip_label', 'Delete Detail'),
	'itemscopyitemtip' => array('itemscopyitemtip_label', 'Copy Item'),
	'itemsprintbarcode1tip' => array('itemsprintbarcode1tip_label', 'Print Barcode 1'),
	'itemsprintbarcode2tip' => array('itemsprintbarcode2tip_label', 'Print Barcode 2'),
	'itemsprintbarcode3tip' => array('itemsprintbarcode3tip_label', 'Print Barcode 3'),
	'itemsprintqrcodetip' => array('itemsprintqrcodetip_label', 'Print QrCode'),
	'itemspagprevtip' => array('itemspagprevtip_label', 'Previous'),
	'itemspagnexttip' => array('itemspagnexttip_label', 'Next'),
	'itemssearchplaceholder' => array('itemssearchplaceholder_label', 'Search...'),
	'itemsheading' => array('itemsheading_label', 'ITEMS'),
	'itemsselectfamilytip' => array('itemsselectfamilytip_label', 'Select Family Code'),
	'itemsselectgrouptip' => array('itemsselectgrouptip_label', 'Select Group'),
	'itemsselectsubgrouptip' => array('itemsselectsubgrouptip_label', 'Select SubGroup'),
	'itemsselectcategorytip' => array('itemsselectcategorytip_label', 'Select Category'),
	'itemsselectitemtip' => array('itemsselectitemtip_label', 'Select Item'),
	'itemsselectunittip' => array('itemsselectunittip_label', 'Select Unit'),
	'itemsselectcostcentertip' => array('itemsselectcostcentertip_label', 'Select CostCenter'),
	'itemsselectprojecttip' => array('itemsselectprojecttip_label', 'Select Project'),
	'itemsselectwarehousetip' => array('itemsselectwarehousetip_label', 'Select Warehouse'),
	'itemsselectsuppliertip' => array('itemsselectsuppliertip_label', 'Select Supplier'),
	'itemsselectparametertip' => array('itemsselectparametertip_label', 'Select Parameter'),
	'itemsselectitempacktip' => array('itemsselectitempacktip_label', 'Select Item Pack'),
	'itemsselectclienttip' => array('itemsselectclienttip_label', 'Select Client'),
	'itemsaddcodetip' => array('itemsaddcodetip_label', 'Add Code'),
	'itemsimportexceltip' => array('itemsimportexceltip_label', 'Import Items From Excel'),
	'itemsunitconversiontip' => array('itemsunitconversiontip_label', 'Unit Conversion'),
	'itemsadditemunittip' => array('itemsadditemunittip_label', 'Add Item Unit'),
	'itemsviewhistorytip' => array('itemsviewhistorytip_label', 'View History'),
	'itemscleardetailtip' => array('itemscleardetailtip_label', 'Clear Detail'),
	'itemschoosefiletip' => array('itemschoosefiletip_label', 'Choose File'),
	'itemswindowunittip' => array('itemswindowunittip_label', 'Item Unit'),
	'itemswindowaddfamilytip' => array('itemswindowaddfamilytip_label', 'Add Family'),
	'itemswindowuploadtip' => array('itemswindowuploadtip_label', 'Upload'),
	'itemsb1' => array('itemsb1_label', 'B1'),
	'itemsb2' => array('itemsb2_label', 'B2'),
	'itemsb3' => array('itemsb3_label', 'B3'),
	'itemsgrid_qrcol' => array('itemsgrid_qrcol_label', 'QR'),
	'itemsgrid_code' => array('itemsgrid_code_label', 'Code'),
	'itemsgrid_name' => array('itemsgrid_name_label', 'Name'),
	'itemsgrid_price' => array('itemsgrid_price_label', 'Price'),
	'itemsgrid_quantity' => array('itemsgrid_quantity_label', 'Quantity'),
	'itemsgrid_barcode' => array('itemsgrid_barcode_label', 'Barcode'),
	'itemsgrid_lastcostusd' => array('itemsgrid_lastcostusd_label', 'Last Cost USD'),
	'itemsgrid_barcode3' => array('itemsgrid_barcode3_label', 'Barcode 3'),
	'itemsgrid_itemgroup' => array('itemsgrid_itemgroup_label', 'Item Group'),
	'itemsgrid_subgroup' => array('itemsgrid_subgroup_label', 'Subgroup'),
	'itemsgrid_supplier' => array('itemsgrid_supplier_label', 'Supplier'),
	'itemsgrid_remark' => array('itemsgrid_remark_label', 'Remark'),
	'itemsotherstab_sgan' => array('itemssgan_label', 'SGAN'),
	'itemsotherstab_altunit' => array('itemsalternativeunit_label', 'Alternative Unit'),	'itemsotherstab_country' => array('itemsCountry_label', 'Country'),
	'itemsotherstab_Quality' => array('itemsQuality_label', 'Quality'),
	
	'itemsotherstab_generatedlines' => array('itemsgeneratedline_label', 'Generated Line'),
	'itemsotherstab_unit' => array('itemsotherstab_unit', 'Unit'),
	'itemsotherstab_quantity' => array('itemsotherstab_quantity', 'Quantity'),
	'itemsotherstab_barcode2' => array('itemsotherstab_barcode2', 'Barcode 2'),
	'itemsotherstab_code' => array('itemsotherstab_code', 'Code'),
	'itemsotherstab_desc' => array('itemsotherstab_desc', 'Description'),
	'itemsotherstab_curr' => array('itemsotherstab_curr', 'Currency'),
	'itemsotherstab_class' => array('itemsotherstab_class', 'Class'),
	'itemsotherstab_fixedasset' => array('itemsotherstab_fixedasset', 'Fixed Asset'),
	'itemsotherstab_assettype' => array('itemsotherstab_assettype', 'Asset Type'),
	'itemsotherstab_invoicetype' => array('itemsotherstab_invoicetype', 'Invoice Type'),
	'itemsotherstab_itemtype' => array('itemsotherstab_itemtype', 'Item Type'),
	'itemsotherstab_lastsubseq' => array('itemsotherstab_lastsubseq', 'Last Sub-Sequence'),
	'itemsotherstab_sequence' => array('itemsotherstab_sequence', 'Sequence'),
	'itemsotherstab_withdiscount' => array('itemsotherstab_withdiscount', 'Item With Discount'),
	'itemsotherstab_catalogue' => array('itemsotherstab_catalogue', 'Catalogue'),
	'itemsotherstab_handlingfees' => array('itemsotherstab_handlingfees', 'Handling Fees'),
	'itemsotherstab_semifinished' => array('itemsotherstab_semifinished', 'Semi Finished'),
	'itemsotherstab_mobile' => array('itemsotherstab_mobile', 'Mobile'),
	'itemsotherstab_showreport' => array('itemsotherstab_showreport', 'Show In Sales Report'),
	'itemsusername' => array('itemsusername_label', 'Username'),
	'itemsgriddate' => array('itemsgriddate_label', 'Date'),
	'itemsdesc' => array('itemsdesc_label', 'Desc'),
	'itemssellingpriceold' => array('itemssellingpriceold_label', 'Selling Price Old'),
	'itemssellingpricenew' => array('itemssellingpricenew_label', 'Selling Price New'),
	'itemswarehousetab_cost1' => array('itemscost1_label', 'cost1'),
	'itemswarehousetab_cost2' => array('itemscost2_label', 'cost2'),
	'itemswarehousetab_cost3' => array('itemscost3_label', 'cost3'),
	'itemsclientsuppliertab_gridcodename' => array('itemscodename_label', 'Code / Name'),
	'itemsclientsuppliertab_griditemcode' => array('itemsclientitemcode_label', 'Item Code'),
	'itemsclientsupplier' => array('itemsclientsupplier_label', 'Client/Supplier'),
	'itemsentercode' => array('itemsentercode_label', 'Please enter item code'),
	'itemsnoitemselected' => array('itemsnoitemselected_label', 'No Item was Selected!'),
	'itemsgencodefail' => array('itemsgencodefail_label', 'Unable to generate Item Code. The server returned an invalid response.'),
	'itemscodesigns' => array('itemscodesigns_label', 'Item Code should not contain signs.'),
	'itemsbarcodesigns' => array('itemsbarcodesigns_label', 'Item Barcode should not contain signs.'),
	'itemsbarcode2signs' => array('itemsbarcode2signs_label', 'Item Barcode2 should not contain signs.'),
	'itemsbarcode3signs' => array('itemsbarcode3signs_label', 'Item Barcode3 should not contain signs.'),
	'itemsqtynumeric' => array('itemsqtynumeric_label', 'Quantity Must be A Number !'),
	'itemsrebatefromnumeric' => array('itemsrebatefromnumeric_label', 'Rebate From Range Must be Numeric !'),
	'itemsrebatetonumeric' => array('itemsrebatetonumeric_label', 'Rebate To Range Must be Numeric !'),
	'itemsrebatepernumeric' => array('itemsrebatepernumeric_label', 'Rebate % Must be Numeric !'),
	'itemsdiscountnumber' => array('itemsdiscountnumber_label', 'Discount must be a number'),
	'itemsdiscountrange' => array('itemsdiscountrange_label', 'Discount must be a number between 0 and 100'),
	'itemsconfirmcreateproject' => array('itemsconfirmcreateproject_label', 'Create Project For Item?'),
	'itemsconfirmaction' => array('itemsconfirmaction_label', 'Are you sure?'),
	'itemschooseitemfirst' => array('itemschooseitemfirst_label', 'Please choose an item!'),
	'itemsaddbarcodefirst' => array('itemsaddbarcodefirst_label', 'Please add an item barcode!'),
	'itemscostcenterempty' => array('itemscostcenterempty_label', 'Costcenter is Empty!'),
	'itemspriceempty' => array('itemspriceempty_label', 'Price is Empty!'),
	'itemsselectcodefirst' => array('itemsselectcodefirst_label', 'Please select an Item Code!'),
	'itemscodeexists' => array('itemscodeexists_label', 'Code Already Exists')
);

foreach ($itemsFieldMap as $captionCode => $labelInfo) {
	$varName = $labelInfo[0];
	$fallback = $labelInfo[1];
	$FieldArray[$captionCode]['FieldLabel'] = $fallback;
	$FieldArray[$captionCode]['MandatoryLabel'] = '';
	$FieldArray[$captionCode]['FieldMod'] = '';
	$FieldArray[$captionCode]['IsHidden'] = 0;
}

$sub_result = get_labelbuttons($_SESSION['dbLabel'], $_SESSION['accessid'], $connection);
while ($sub_row = mysqli_fetch_row($sub_result)) {
	$ButtonArray[$sub_row[0]]['ButtonLabel'] = $sub_row[1];
	$ButtonArray[$sub_row[0]]['ButtonTitle'] = $sub_row[2];
}

$ui = initFormLanguageUI('Items', $_SESSION['dbLabel'], $connection, $FieldArray, $ButtonArray);
$rtl_class = $ui['container_class'];
$alignment = $ui['align'];
$is_rtl = $ui['is_rtl'];
$body_dir = $ui['dir'];
$body_class = $ui['body_class'];
$Language = $ui['language_name'];

// Data-driven mandatory-star
$sub_result = get_mandatory('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection);
if ($sub_result) {
	while ($sub_row = mysqli_fetch_row($sub_result)) {
		$isHidden        = ($sub_row[5] == '1');
		$vMandatoryLabel = (!$isHidden && $sub_row[1] == '1') ? "<span class='style2'>*</span>&nbsp;" : '';
		$vReadOnly       = ($sub_row[0] == '0') ? 'readonly' : '';
		if ($vMandatoryLabel != '') $vMandatoryFields .= $sub_row[2] . ',';
		$FieldArray[$sub_row[2]]['MandatoryLabel'] = $vMandatoryLabel;
		$FieldArray[$sub_row[2]]['FieldMod']       = $vReadOnly;
		$FieldArray[$sub_row[2]]['IsHidden']       = $isHidden;
	}
}
$vMandatoryFields = substr($vMandatoryFields, 0, -1);
// Every key defined above must have a MandatoryLabel
foreach ($FieldArray as $vK => $vV) {
	if (!isset($FieldArray[$vK]['MandatoryLabel'])) $FieldArray[$vK]['MandatoryLabel'] = '';
}

foreach ($itemsFieldMap as $captionCode => $labelInfo) {
	$varName = $labelInfo[0];
	if (isset($FieldArray[$captionCode]['FieldLabel']) && $FieldArray[$captionCode]['FieldLabel'] != '') {
		$$varName = $FieldArray[$captionCode]['FieldLabel'];
	}
}

$buttonclear = isset($ButtonArray['buttonclear']['ButtonLabel']) ? $ButtonArray['buttonclear']['ButtonLabel'] : 'Clear';
$save = isset($ButtonArray['save']['ButtonLabel']) ? $ButtonArray['save']['ButtonLabel'] : 'Save';
$print = isset($ButtonArray['print']['ButtonLabel']) ? $ButtonArray['print']['ButtonLabel'] : 'Print';
$find = isset($ButtonArray['find']['ButtonLabel']) ? $ButtonArray['find']['ButtonLabel'] : 'Find';
$clear = isset($ButtonArray['clear']['ButtonLabel']) ? $ButtonArray['clear']['ButtonLabel'] : 'Clear';
$results = isset($ButtonArray['results']['ButtonLabel']) ? $ButtonArray['results']['ButtonLabel'] : 'Results';
$page = isset($ButtonArray['page']['ButtonLabel']) ? $ButtonArray['page']['ButtonLabel'] : 'Page';
$add = isset($ButtonArray['Add_button']['ButtonLabel']) ? $ButtonArray['Add_button']['ButtonLabel'] : (isset($ButtonArray['add']['ButtonLabel']) ? $ButtonArray['add']['ButtonLabel'] : 'Add');
$check = isset($ButtonArray['check_button']['ButtonLabel']) ? $ButtonArray['check_button']['ButtonLabel'] : (isset($ButtonArray['check']['ButtonLabel']) ? $ButtonArray['check']['ButtonLabel'] : 'Check');
$Remaining = isset($ButtonArray['remainchar']['ButtonLabel']) ? $ButtonArray['remainchar']['ButtonLabel'] : 'Remaining';
$submit_button = isset($ButtonArray['submit_button']['ButtonLabel']) ? $ButtonArray['submit_button']['ButtonLabel'] : (isset($ButtonArray['submit']['ButtonLabel']) ? $ButtonArray['submit']['ButtonLabel'] : 'Submit');
$excel = isset($ButtonArray['excel']['ButtonLabel']) ? $ButtonArray['excel']['ButtonLabel'] : 'Excel';
$itemsAddItemButton = isset($ButtonArray[99]['ButtonLabel']) ? $ButtonArray[99]['ButtonLabel'] : 'Add Item';
$itemsGenerateBarcodeButton = isset($ButtonArray[100]['ButtonLabel']) ? $ButtonArray[100]['ButtonLabel'] : 'Generate Barcode';
$itemsCalcAvgButton = isset($ButtonArray[101]['ButtonLabel']) ? $ButtonArray[101]['ButtonLabel'] : 'Calculate Average';
$itemsHistoryButton = isset($ButtonArray[102]['ButtonLabel']) ? $ButtonArray[102]['ButtonLabel'] : 'History';
$html_charset = isset($_SESSION['encodingmode']) ? $_SESSION['encodingmode'] : 'utf-8';
$styleCssVersion = @filemtime(__DIR__ . '/css/style.css') ?: time();
$checkMandatoryFieldsVersion = @filemtime(__DIR__ . '/js/CheckMandatoryFields.js') ?: time();
$enableEnterAsTabVersion = @filemtime(__DIR__ . '/js/EnableEnterAsTab.js') ?: time();

// Mandatory-check labels for SaveChanges()
$itemsCodeMandLabel       = $code_label . ' ' . $mandatory_label;
$itemsGroupMandLabel      = $item_group . ' ' . $mandatory_label;
$itemsCurrencyMandLabel   = $currency_label . ' ' . $mandatory_label;
$itemsVatMandLabel        = $vat_label . ' ' . $mandatory_label;
$itemsAttrCodeMandLabel   = $code_label . '/' . $description . ' ' . $mandatory_label;
$itemsAttrValueMandLabel  = $value_label . ' ' . $mandatory_label;
$itemsAttrUnitMandLabel   = $unit . ' ' . $mandatory_label;
$itemsManufCodeMandLabel  = $code_label . ' ' . $mandatory_label;
$itemsManufDescMandLabel  = $description . ' ' . $mandatory_label;
$itemsPackItemMandLabel   = $item_label . ' ' . $mandatory_label;
$itemsPackWhMandLabel     = $warehouse . ' ' . $mandatory_label;
$itemsRebateFromMandLabel = $rangefrom . ' ' . $mandatory_label;
$itemsRebateToMandLabel   = $rangeto . ' ' . $mandatory_label;
$itemsRebatePerMandLabel  = $rebate . ' ' . $mandatory_label;

$itemsMandAttrCode   = empty($FieldArray['attribute_code']['MandatoryLabel']) ? 0 : 1;
$itemsMandAttrValue  = empty($FieldArray['attribute_value']['MandatoryLabel']) ? 0 : 1;
$itemsMandAttrUnit   = empty($FieldArray['attribute_unit']['MandatoryLabel']) ? 0 : 1;
$itemsMandManufCode  = empty($FieldArray['manufacture_code']['MandatoryLabel']) ? 0 : 1;
$itemsMandManufDesc  = empty($FieldArray['manufacture_desc']['MandatoryLabel']) ? 0 : 1;
$itemsMandPackItem   = empty($FieldArray['item_packcode']['MandatoryLabel']) ? 0 : 1;
$itemsMandPackWh     = empty($FieldArray['item_warehousecode']['MandatoryLabel']) ? 0 : 1;
$itemsMandRebateFrom = empty($FieldArray['rebate_rangefrom']['MandatoryLabel']) ? 0 : 1;
$itemsMandRebateTo   = empty($FieldArray['rebate_rangeto']['MandatoryLabel']) ? 0 : 1;
$itemsMandRebatePer  = empty($FieldArray['rebate_per']['MandatoryLabel']) ? 0 : 1;

function itemAttributeNormalizeValueSource($source, $code = '')
{
    $source = strtoupper(trim((string)$source));
    $code = strtoupper(trim((string)$code));
    if ($source == '') {
        if ($code == 'COLFAMILY') return 'COLOR_FAMILY';
        if ($code == 'COLOR') return 'COLOR';
        if ($code == 'SIZE') return 'SIZE';
        return 'TEXT';
    }
    $allowed = array('TEXT', 'COLOR_FAMILY', 'COLOR', 'SIZE');
    return in_array($source, $allowed) ? $source : 'TEXT';
}

function itemAttributeSourceQuery($source, $code = '', $structureCode = '')
{
    $source = itemAttributeNormalizeValueSource($source, $code);
    if ($source == 'COLOR_FAMILY') return "SELECT id, FamilyColor_name FROM familyColor ORDER BY FamilyColor_name";
    if ($source == 'COLOR') return "SELECT TpgColor_Code, TpgColor_name FROM TpgColor ORDER BY TpgColor_name, TpgColor_Code";
    if ($source == 'SIZE') return "SELECT Size_Code, Size_Name FROM size ORDER BY Size_Name, Size_Code";
    $code = strtoupper(trim((string)$code));
    if ($code == 'NAME') return "SELECT TpgColor_Code, TpgColor_name FROM TpgColor ORDER BY TpgColor_name, TpgColor_Code";
    if ($code == 'PANTONE') return "SELECT Pantone_Code, Pantone_Code FROM TpgColor WHERE IFNULL(Pantone_Code, '') <> '' ORDER BY Pantone_Code";
    if ($code == 'COLOR CODE') {
        $safeStructureCode = mysqli_real_escape_string($GLOBALS['connection'], $structureCode);
        $query = "SELECT TpgColor_Code, TpgColor_name FROM tpgcolor INNER JOIN structureitemdt ON TpgColor_Familyname = StructureItemParam_Value WHERE StructureItemParam_Code='COLOR'";
        if ($safeStructureCode != '') $query .= " AND StructureItem_code = '$safeStructureCode'";
        $query .= " ORDER BY TpgColor_name, TpgColor_Code";
        return $query;
    }
    return '';
}

function renderItemAttributeValueControl($connection, $inputClass, $fieldName, $fieldId, $value, $source, $itemparamCode, $status, $onchange = '', $structureCode = '', $gridStyle = false)
{
    $source = itemAttributeNormalizeValueSource($source, $itemparamCode);
    $value_h = htmlspecialchars((string)$value, ENT_QUOTES);
    $onchangeAttr = ($onchange != '') ? " onchange='$onchange'" : '';
    $controlClass = $gridStyle ? 'roundedtext_amortization_medium' : $inputClass;
    if ($source == 'TEXT') {
        $html = "<input class='$controlClass' type='text' name='$fieldName' id='$fieldId' value='$value_h' $status maxlength='50' style='text-align:right;'$onchangeAttr>";
        return $gridStyle ? "<span class='grid-single-control'>$html</span>" : $html;
    }
    $html = "<select class='$controlClass' name='$fieldName' id='$fieldId' $status$onchangeAttr>";
    $html .= "<option value=''></option>";
    $query = itemAttributeSourceQuery($source, $itemparamCode, $structureCode);
    if ($query != '') {
        $result = @mysqli_query($connection, $query);
        if ($result) {
            while ($row = mysqli_fetch_row($result)) {
                $optValue = (string)$row[0];
                $optText = isset($row[1]) && $row[1] != '' ? $row[1] : $row[0];
                $selected = (strtoupper($value) == strtoupper($optValue)) ? ' selected' : '';
                $html .= "<option value='" . htmlspecialchars($optValue, ENT_QUOTES) . "'$selected>" . htmlspecialchars($optText, ENT_QUOTES) . "</option>";
            }
        }
    }
    $html .= "</select>";
    return $gridStyle ? "<span class='grid-single-control'>$html</span>" : $html;
}

function renderItemsSellingCurrencySelect($connection, $query_currency, $inputClass, $name, $value, $defaultValue, $priceField, $base1Field, $base2Field) {
    $value = trim((string)$value);

    if ($value == '') {
        $value = trim((string)$defaultValue);
    }

    $value_h = htmlspecialchars($value, ENT_QUOTES);
    $matched = false;

    $html = "<select class='$inputClass flag-select' "
          . "name='$name' id='$name' style='width:100%;height:28px;' "
          . "onchange=\"ConvertSellingPrice(this.value, '$priceField', '$base1Field', '$base2Field');\">";

    $result = mysqli_query($connection, $query_currency);

    if ($result) {
        while ($row_currency = mysqli_fetch_row($result)) {

            $currencyCode = htmlspecialchars($row_currency[0], ENT_QUOTES);

            $countryAttr = '';
            if (isset($row_currency[2]) && preg_match('/^[A-Za-z]{2}$/', $row_currency[2])) {
                $countryAttr = " data-country='" . strtolower(htmlspecialchars($row_currency[2], ENT_QUOTES)) . "'";
            }

            $selected = (strtoupper($value) == strtoupper($row_currency[0])) ? ' selected' : '';
            if ($selected != '') {
                $matched = true;
            }

            $html .= "<option value='$currencyCode'$countryAttr$selected>$currencyCode</option>";
        }
    }

    // If the requested value wasn't found in the list, append it as its own
    // option so the select still reflects the real stored value.
    if ($value != '' && !$matched) {
        $html .= "<option value='$value_h' selected>$value_h</option>";
    }

    $html .= "</select>";

    return $html;
}
$query_production = "select ifNull(Production_extraInfo,0) as Production_extraInfo from productionsetup ";
$resultproduction = @mysqli_query($connection, $query_production) or die(mysqli_error($connection));

while ($rows = @mysqli_fetch_array($resultproduction)) {
	extract($rows);
}

$AddMode = '';

if ($FI_ItemsApp == 0)
	$AddMode = ' disabled ';

// Currency Code
$itemsCurrencyOrderBase1 = getSmodulevalue('base1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$itemsCurrencyOrderBase2 = getSmodulevalue('base2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$query_currency = "SELECT c.currency_code,
            IFNULL(dt.curdt_count, 0) AS curdt_count,
            IFNULL(a.Area_Code, '') AS Area_Code,
            IFNULL(a.area_country, 0) AS area_country
     FROM currency c
     LEFT JOIN area a ON a.Increment = c.area_id
     LEFT JOIN (
         SELECT currency_id, COUNT(*) AS curdt_count
         FROM curdt
         GROUP BY currency_id
     ) dt ON dt.currency_id = c.currency_id
     ORDER BY CASE
                  WHEN UPPER(TRIM(c.currency_code)) = UPPER('$itemsCurrencyOrderBase1') THEN 0
                  WHEN UPPER(TRIM(c.currency_code)) = UPPER('$itemsCurrencyOrderBase2') THEN 1
                  ELSE 2
              END ASC,
              curdt_count DESC,
              c.currency_name ASC,
              c.currency_code ASC";
$result_currency = @mysqli_query($connection, $query_currency)    or die(mysqli_error($connection));



/// Item Type

$query_itemtype = "select item_typecode from itemstype";
$result_itemtype = @mysqli_query($connection, $query_itemtype);
$row_type = @mysqli_fetch_row($result_itemtype);


//Read From Setup Table		
/*					
$querysetup = " select grid_color1, grid_color2,maxperpage,base1,base2,DecimalBase,DecimalBase1,DecimalBase2,maxperpage, ifnull(costcentminimum,0) as costcentminimum,
				ifNull(Setup_VatPercentage,0) as Setup_VatPercentage, ifnull(Project_FromItems,0) as Project_FromItems, ifnull(subgroup_autoIncrement,0) as subgroup_autoIncrement,
				ifnull(item_UnitConversion,0) as item_UnitConversion
				from setup ";
				*/

//echo $querysetup;
$grid_color1 =  getSmodulevalue('grid_color1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$grid_color2 =  getSmodulevalue('grid_color2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$base1 =  getSmodulevalue('base1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$base2 =  getSmodulevalue('base2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

$maxperpage =  getSmodulevalue('maxperpage', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$SEARCH_OPTION =  getSmodulevalue('SEARCH_OPTION', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

$DecimalBase =  getSmodulevalue('DecimalBase', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase1 =  getSmodulevalue('DecimalBase1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase2 =  getSmodulevalue('DecimalBase2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Setup_VatPercentage =   getSmodulevalue('Setup_VatPercentage', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Project_FromItems =  getSmodulevalue('Project_FromItems', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$subgroup_autoIncrement =  getSmodulevalue('subgroup_autoIncrement', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$item_UnitConversion =  getSmodulevalue('item_UnitConversion', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
// Should be tabs not setup
$costcentminimum =  getSmodulevalue('costcentminimum', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
///////////////////////
/*
$resultsetup = @mysqli_query($connection, $querysetup) or die(mysqli_error($connection));
//echo "test";exit;
while ($rowsetup = @mysqli_fetch_array($resultsetup)) {
	extract($rowsetup);
}
	*/
/*
$querylog = "SELECT ifnull(FI_ShowPriceHistory,0) as FI_ShowPriceHistory from " . $_SESSION['dbLabel'] . ".login where user_account='" . $_SESSION['useraccount'] . "' 	and Upper(Login_Schema) = Upper('" . $_SESSION['dbName'] . "')	";
$resultlog = @mysqli_query($connection, $querylog) or die(mysqli_error($connection));
while ($rows = @mysqli_fetch_array($resultlog)) {
    extract($rows);
}
*/

// Module .Module_Project
$query_project_module = "select Module_Project,Module_Costcenter,ifNull(Module_Pack,0),ifNull(Module_AutoItemcode,0) as Module_AutoItemcode, ifNull(Module_sizes, 0) as Module_sizes, ifNull(Module_Color, 0) as Module_Color  from module";
$result_project_module = @mysqli_query($connection, $query_project_module) or die(mysqli_error($connection));
$row_module = @mysqli_fetch_row($result_project_module);
$module_project = $row_module[0];
$Module_AutoItemcode = $row_module[3];
$Module_sizes = $row_module[4];
$Module_Color = $row_module[5];
// Module .Module_Costcent
$module_costcent = $row_module[1];


/// Module Pack
$module_pack = $row_module[2];



$currency = $_GET["currency"];



$HideMenu   = $_POST["HideMenu"];
if ($HideMenu == "") {
	$HideMenu     = $_GET["HideMenu"];
}
$actionmode = $_POST["actionmode"];
if ($actionmode == "") {
	$actionmode = $_GET["actionmode"];
}
$mainmode   = $_POST["mainmode"];
if ($mainmode == "") {
	$mainmode     = $_GET["mainmode"];
}
$message     = $_POST["message"];
if ($message == "") {
	$message     = $_GET["message"];
}
$txtKeyword = $_POST["txtKeyword"];
if ($txtKeyword == "") {
	$txtKeyword = $_GET["txtKeyword"];
}
$perpage     = $_POST["perpage"];
if ($perpage == "") {
	$perpage     = $_GET["perpage"];
}
$startrange    = $_POST["startrange"];
if ($startrange == "") {
	$startrange = $_GET["startrange"];
}
$chkqty0 = isset($_POST["chkqty0"]) ? $_POST["chkqty0"] : (isset($_GET["chkqty0"]) ? $_GET["chkqty0"] : (isset($chkqty0) ? $chkqty0 : ''));
$chkattr = isset($_POST["chkattr"]) ? $_POST["chkattr"] : (isset($_GET["chkattr"]) ? $_GET["chkattr"] : (isset($chkattr) ? $chkattr : ''));
$vTabFocus     = $_POST["vTabFocus"];
if ($vTabFocus == "") {
	$vTabFocus     = $_GET["vTabFocus"];
}

$item_id            = $_POST["item_id"];
if ($item_id == "") {
	$item_id             = $_GET["item_id"];
}
$checkduplicate    = $_POST["checkduplicate"];
if ($checkduplicate == "") {
	$checkduplicate     = $_GET["checkduplicate"];
}
$setcode            = $_POST["setcode"];
if ($setcode == "") {
	$setcode             = $_GET["setcode"];
}
$numrow            = $_POST["numrow"];
if ($numrow == "") {
	$numrow             = $_GET["numrow"];
}
$numbertaxes        = $_POST["numbertaxes"];
if ($numbertaxes == "") {
	$numbertaxes         = $_GET["numbertaxes"];
}
$item_attribute    = $_POST["item_attribute"];
if ($item_attribute == "") {
	$item_attribute     = $_GET["item_attribute"];
}
$item_policy        = $_POST["item_policy"];
if ($item_policy == "") {
	$item_policy         = $_GET["item_policy"];
}
$ItemDt_ID            = $_POST["ItemDt_ID"];
if ($ItemDt_ID == "") {
	$ItemDt_ID             = $_GET["ItemDt_ID"];
}
$itemactive        = $_POST["itemactive"];
if ($itemactive == "") {
	$itemactive         = $_GET["itemactive"];
}
$item_semifinished = $_POST["item_semifinished"];
if ($item_semifinished == "") {
	$item_semifinished     = $_GET["item_semifinished"];
}
$Itempackdt        = $_POST["Itempackdt"];
if ($Itempackdt == "") {
	$Itempackdt         = $_GET["Itempackdt"];
}
$Itempackwarehouse = $_POST["Itempackwarehouse"];
if ($Itempackwarehouse == "") {
	$Itempackwarehouse     = $_GET["Itempackwarehouse"];
}
$Itempackid = isset($_POST["Itempackid"]) ? $_POST["Itempackid"] : '';
if ($Itempackid == "") {
	$Itempackid = isset($_GET["Itempackid"]) ? $_GET["Itempackid"] : '';
}
$barcodeindex        = $_POST["barcodeindex"];
if ($barcodeindex == "") {
	$barcodeindex         = $_GET["barcodeindex"];
}

$reverse_production    = $_POST["reverse_production"];
if ($reverse_production == "") {
	$reverse_production = $_GET["reverse_production"];
}
$nonstock_item         = $_POST["nonstock_item"];
if ($nonstock_item == "") {
	$nonstock_item         = $_GET["nonstock_item"];
}
$item_production     = $_POST["item_production"];
if ($item_production == "") {
	$item_production     = $_GET["item_production"];
}


$ttc_include         = $_POST["ttc_include"];
if ($ttc_include == "") {
	$ttc_include         = $_GET["ttc_include"];
}
$item_pack             = $_POST["item_pack"];
if ($item_pack == "") {
	$item_pack             = $_GET["item_pack"];
}
// $item_wafers             = $_POST["item_wafers"];
// if ($item_wafers == "") {
// 	$item_wafers             = $_GET["item_wafers"];
// }
// $item_biscuits             = $_POST["item_biscuits"];
// if ($item_biscuits == "") {
// 	$item_biscuits             = $_GET["item_biscuits"];
// }
$item_none             = $_POST["item_none"];
if ($item_none == "") {
	$item_none             = $_GET["item_none"];
}
$item_promotion     = $_POST["item_promotion"];
if ($item_promotion == "") {
	$item_promotion     = $_GET["item_promotion"];
}
$item_withserialno     = $_POST["item_withserialno"];
if ($item_withserialno == "") {
	$item_withserialno  = $_GET["item_withserialno"];
}
$EvaluateQtyUnit     = $_POST["EvaluateQtyUnit"];
if ($EvaluateQtyUnit == "") {
	$EvaluateQtyUnit    = $_GET["EvaluateQtyUnit"];
}
$item_print         = $_POST["item_print"];
if ($item_print == "") {
	$item_print         = $_GET["item_print"];
}

$item_code             = $_POST["item_code"];
if ($item_code == "") {
	$item_code             = $_GET["item_code"];
}
$item_vat             = $_POST["item_vat"];
if ($item_vat == "") {
	$item_vat             = $_GET["item_vat"];
}
$item_vattype         = $_POST["item_vattype"];
if ($item_vattype == "") {
	$item_vattype         = $_GET["item_vattype"];
}
//$currency 	= $_POST["currency"]; if ($currency == ""){$currency = $_GET["currency"];} 
$item_description     = $_POST["item_description"];
if ($item_description == "") {
	$item_description     = $_GET["item_description"];
}
$item_descriptionf1    = $_POST["item_descriptionf1"];
if ($item_descriptionf1 == "") {
	$item_descriptionf1 = $_GET["item_descriptionf1"];
}
$item_descriptionf2    = $_POST["item_descriptionf2"];
if ($item_descriptionf2 == "") {
	$item_descriptionf2 = $_GET["item_descriptionf2"];
}
$supplier_code         = $_POST["supplier_code"];
if ($supplier_code == "") {
	$supplier_code         = $_GET["supplier_code"];
}
$supplier_name         = $_POST["supplier_name"];
if ($supplier_name == "") {
	$supplier_name         = $_GET["supplier_name"];
}
$group_code         = $_POST["group_code"];
if ($group_code == "") {
	$group_code         = $_GET["group_code"];
}
$group_name         = $_POST["group_name"];
if ($group_name == "") {
	$group_name         = $_GET["group_name"];
}
$subgroup_code         = $_POST["subgroup_code"];
if ($subgroup_code == "") {
	$subgroup_code         = $_GET["subgroup_code"];
}
$subgroup_name         = $_POST["subgroup_name"];
if ($subgroup_name == "") {
	$subgroup_name         = $_GET["subgroup_name"];
}
$costcent_code         = $_POST["costcent_code"];
if ($costcent_code == "") {
	$costcent_code         = $_GET["costcent_code"];
}
$costcent_name         = $_POST["costcent_name"];
if ($costcent_name == "") {
	$costcent_name         = $_GET["costcent_name"];
}
$project_code         = $_POST["project_code"];
if ($project_code == "") {
	$project_code         = $_GET["project_code"];
}
$project_name         = $_POST["project_name"];
if ($project_name == "") {
	$project_name         = $_GET["project_name"];
}
$warehouse_code        = $_POST["warehouse_code"];
if ($warehouse_code == "") {
	$warehouse_code     = $_GET["warehouse_code"];
}
$warehouse_desc        = $_POST["warehouse_desc"];
if ($warehouse_desc == "") {
	$warehouse_desc     = $_GET["warehouse_desc"];
}
$item_remark         = $_POST["item_remark"];
if ($item_remark == "") {
	$item_remark = $_GET["item_remark"];
}
$item_package         = $_POST["item_package"];
if ($item_package == "") {
	$item_package = $_GET["item_package"];
}
$item_weight         = $_POST["item_weight"];
if ($item_weight == "") {
	$item_weight = $_GET["item_weight"];
}
$item_netweight     = $_POST["item_netweight"];
if ($item_netweight == "") {
	$item_netweight = $_GET["item_netweight"];
}
$item_color            = $_POST["item_color"];
if ($item_color == "") {
	$item_color = $_GET["item_color"];
}
$item_volume        = $_POST["item_volume"];
if ($item_volume == "") {
	$item_volume = $_GET["item_volume"];
}

$items_mastercard_id = $_POST["items_mastercard_id"];
if ($items_mastercard_id == "") {
	$items_mastercard_id = $_GET["items_mastercard_id"];
}
$mc_extlength = $_POST["itemmastercardtab_extlength"];
if ($mc_extlength == "") {
	$mc_extlength = $_GET["itemmastercardtab_extlength"];
}
$mc_extwidth = $_POST["itemmastercardtab_extwidth"];
if ($mc_extwidth == "") {
	$mc_extwidth = $_GET["itemmastercardtab_extwidth"];
}
$mc_extheight = $_POST["itemmastercardtab_extheight"];
if ($mc_extheight == "") {
	$mc_extheight = $_GET["itemmastercardtab_extheight"];
}
$mc_quality = $_POST["itemmastercardtab_quality"];
if ($mc_quality == "") {
	$mc_quality = $_GET["itemmastercardtab_quality"];
}
$mc_country = $_POST["itemmastercardtab_country"];
if ($mc_country == "") {
	$mc_country = $_GET["itemmastercardtab_country"];
}

$item_active         = $_POST["item_active"];
if ($item_active == "") {
	$item_active = $_GET["item_active"];
}

$item_minqty         = $_POST["item_minqty"];
if ($item_minqty == "") {
	$item_minqty = $_GET["item_minqty"];
}

$item_sgan         = $_POST["item_sgan"];
if ($item_sgan == "") {
	$item_sgan = $_GET["item_sgan"];
}

$item_maxqty         = $_POST["item_maxqty"];
if ($item_maxqty == "") {
	$item_maxqty = $_GET["item_maxqty"];
}
$item_unitsales     = $_POST["item_unitsales"];
if ($item_unitsales == "") {
	$item_unitsales = $_GET["item_unitsales"];
}
$item_quantity         = $_POST["item_quantity"];
if ($item_quantity == "") {
	$item_quantity = $_GET["item_quantity"];
}
$item_unitpurchase    = $_POST["item_unitpurchase"];
if ($item_unitpurchase == "") {
	$item_unitpurchase = $_GET["item_unitpurchase"];
}
$item_altunitqty    = $_POST["item_altunitqty"];
if ($item_altunitqty == "") {
	$item_altunitqty = $_GET["item_altunitqty"];
}
$item_country    = $_POST["item_country"];
if ($item_country == "") {
	$item_country = $_GET["item_country"];
}

$item_longdescription     = $_POST["item_longdescription"];
if ($item_longdescription == "") {
	$item_longdescription = $_GET["item_longdescription"];
}
$item_barcode         = $_POST["item_barcode"];
if ($item_barcode == "") {
	$item_barcode = $_GET["item_barcode"];
}
$item_barcode2         = $_POST["item_barcode2"];
if ($item_barcode2 == "") {
	$item_barcode2 = $_GET["item_barcode2"];
}
$item_barcode3         = $_POST["item_barcode3"];
if ($item_barcode3 == "") {
	$item_barcode3 = $_GET["item_barcode3"];
}
$GeneratedLines     = $_POST["GeneratedLines"];
if ($GeneratedLines == "") {
	$GeneratedLines = $_GET["GeneratedLines"];
}
$itemtype             = $_POST["itemtype"];
if ($itemtype == "") {
	$itemtype = $_GET["itemtype"];
}
$cost                 = $_POST["cost"];
if ($cost == "") {
	$cost = $_GET["cost"];
}
$item_lastcostprice    = $_POST["item_lastcostprice"];
if ($item_lastcostprice == "") {
	$item_lastcostprice = $_GET["item_lastcostprice"];
}
$item_disporder        = $_POST["item_disporder"];
if ($item_disporder == "") {
	$item_disporder = $_GET["item_disporder"];
}
$item_minimumprice    = $_POST["item_minimumprice"];
if ($item_minimumprice == "") {
	$item_minimumprice = $_GET["item_minimumprice"];
}
$item_discountper = $_POST["item_discountper"];
if ($item_discountper == "") {
	$item_discountper = $_GET["item_discountper"];
}

$item_code2         = $_POST["item_code2"];
if ($item_code2 == "") {
	$item_code2 = $_GET["item_code2"];
}
$item_cur2             = $_POST["item_cur2"];
if ($item_cur2 == "") {
	$item_cur2 = $_GET["item_cur2"];
}
$item_desc2         = $_POST["item_desc2"];
if ($item_desc2 == "") {
	$item_desc2 = $_GET["item_desc2"];
}

$item_code3         = $_POST["item_code3"];
if ($item_code3 == "") {
	$item_code3 = $_GET["item_code3"];
}
$item_cur3             = $_POST["item_cur3"];
if ($item_cur3 == "") {
	$item_cur3 = $_GET["item_cur3"];
}
$currency1             = $_POST["currency1"];
if ($currency1 == "") {
	$currency1 = $_GET["currency1"];
}
$currency2             = $_POST["currency2"];
if ($currency2 == "") {
	$currency2 = $_GET["currency2"];
}
$currency3             = $_POST["currency3"];
if ($currency3 == "") {
	$currency3 = $_GET["currency3"];
}
$currency4             = $_POST["currency4"];
if ($currency4 == "") {
	$currency4 = $_GET["currency4"];
}
$currency5             = $_POST["currency5"];
if ($currency5 == "") {
	$currency5 = $_GET["currency5"];
}
$currency6             = $_POST["currency6"];
if ($currency6 == "") {
	$currency6 = $_GET["currency6"];
}
$currency7             = $_POST["currency7"];
if ($currency7 == "") {
	$currency7 = $_GET["currency7"];
}
$item_desc3         = $_POST["item_desc3"];
if ($item_desc3 == "") {
	$item_desc3 = $_GET["item_desc3"];
}
$transfer             = $_POST["transfer"];
if ($transfer == "") {
	$transfer = $_GET["transfer"];
}
$Item_ModifySellingPrice = $_POST["Item_ModifySellingPrice"];
if ($Item_ModifySellingPrice == "") {
	$Item_ModifySellingPrice = $_GET["Item_ModifySellingPrice"];
}
$category_code         = $_POST["category_code"];
if ($category_code == "") {
	$category_code = $_GET["category_code"];
}
$category_name         = $_POST["category_name"];
if ($category_name == "") {
	$category_name = $_GET["category_name"];
}
$lastcost             = $_POST["lastcost"];
if ($lastcost == "") {
	$lastcost = $_GET["lastcost"];
}
$sellingprice1         = $_POST["sellingprice1"];
if ($sellingprice1 == "") {
	$sellingprice1 = $_GET["sellingprice1"];
}
$sellingprice1base1    = $_POST["sellingprice1base1"];
if ($sellingprice1base1 == "") {
	$sellingprice1base1 = $_GET["sellingprice1base1"];
}
$sellingprice1base2    = $_POST["sellingprice1base2"];
if ($sellingprice1base2 == "") {
	$sellingprice1base2 = $_GET["sellingprice1base2"];
}
$sellingprice2         = $_POST["sellingprice2"];
if ($sellingprice2 == "") {
	$sellingprice2 = $_GET["sellingprice2"];
}
$sellingprice2base1 = $_POST["sellingprice2base1"];
if ($sellingprice2base1 == "") {
	$sellingprice2base1 = $_GET["sellingprice2base1"];
}
$sellingprice2base2 = $_POST["sellingprice2base2"];
if ($sellingprice2base2 == "") {
	$sellingprice2base2 = $_GET["sellingprice2base2"];
}
$sellingprice3         = $_POST["sellingprice3"];
if ($sellingprice3 == "") {
	$sellingprice3 = $_GET["sellingprice3"];
}
$sellingprice3base1    = $_POST["sellingprice3base1"];
if ($sellingprice3base1 == "") {
	$sellingprice3base1 = $_GET["sellingprice3base1"];
}
$sellingprice3base2    = $_POST["sellingprice3base2"];
if ($sellingprice3base2 == "") {
	$sellingprice3base2 = $_GET["sellingprice3base2"];
}
$sellingprice4         = $_POST["sellingprice4"];
if ($sellingprice4 == "") {
	$sellingprice4 = $_GET["sellingprice4"];
}
$sellingprice4base1 = $_POST["sellingprice4base1"];
if ($sellingprice4base1 == "") {
	$sellingprice4base1 = $_GET["sellingprice4base1"];
}
$sellingprice4base2 = $_POST["sellingprice4base2"];
if ($sellingprice4base2 == "") {
	$sellingprice4base2 = $_GET["sellingprice4base2"];
}
$sellingprice5         = $_POST["sellingprice5"];
if ($sellingprice5 == "") {
	$sellingprice5 = $_GET["sellingprice5"];
}
$sellingprice5base1 = $_POST["sellingprice5base1"];
if ($sellingprice5base1 == "") {
	$sellingprice5base1 = $_GET["sellingprice5base1"];
}
$sellingprice5base2 = $_POST["sellingprice5base2"];
if ($sellingprice5base2 == "") {
	$sellingprice5base2 = $_GET["sellingprice5base2"];
}
$sellingprice6         = $_POST["sellingprice6"];
if ($sellingprice6 == "") {
	$sellingprice6 = $_GET["sellingprice6"];
}
$sellingprice6base1 = $_POST["sellingprice6base1"];
if ($sellingprice6base1 == "") {
	$sellingprice6base1 = $_GET["sellingprice6base1"];
}
$sellingprice6base2 = $_POST["sellingprice6base2"];
if ($sellingprice6base2 == "") {
	$sellingprice6base2 = $_GET["sellingprice6base2"];
}

$item_code4         = $_POST["item_code4"];
if ($item_code4 == "") {
	$item_code4 = $_GET["item_code4"];
}
$item_cur4            = $_POST["item_cur4"];
if ($item_cur4 == "") {
	$item_cur4 = $_GET["item_cur4"];
}
$item_desc4         = $_POST["item_desc4"];
if ($item_desc4 == "") {
	$item_desc4 = $_GET["item_desc4"];
}
$attribute_code     = $_POST["attribute_code"];
if ($attribute_code == "") {
	$attribute_code = $_GET["attribute_code"];
}
$attribute_desc     = $_POST["attribute_desc"];
if ($attribute_desc == "") {
	$attribute_desc = $_GET["attribute_desc"];
}
$attribute_value     = $_POST["attribute_value"];
if ($attribute_value == "") {
	$attribute_value = $_GET["attribute_value"];
}
$attribute_unit     = $_POST["attribute_unit"];
if ($attribute_unit == "") {
	$attribute_unit = $_GET["attribute_unit"];
}

$item_code5             = $_POST["item_code5"];
if ($item_code5 == "") {
	$item_code5 = $_GET["item_code5"];
}
$item_cur5                = $_POST["item_cur5"];
if ($item_cur5 == "") {
	$item_cur5 = $_GET["item_cur5"];
}
$item_desc5             = $_POST["item_desc5"];
if ($item_desc5 == "") {
	$item_desc5 = $_GET["item_desc5"];
}
$Item_QtyToBeProduced     = $_POST["Item_QtyToBeProduced"];
if ($Item_QtyToBeProduced == "") {
	$Item_QtyToBeProduced = $_GET["Item_QtyToBeProduced"];
}
$item_packgroupcode     = $_POST["item_packgroupcode"];
if ($item_packgroupcode == "") {
	$item_packgroupcode = $_GET["item_packgroupcode"];
}
$item_packgroupname     = $_POST["item_packgroupname"];
if ($item_packgroupname == "") {
	$item_packgroupname = $_GET["item_packgroupname"];
}
$item_packcode             = $_POST["item_packcode"];
if ($item_packcode == "") {
	$item_packcode = $_GET["item_packcode"];
}
$item_packdesc             = $_POST["item_packdesc"];
if ($item_packdesc == "") {
	$item_packdesc = $_GET["item_packdesc"];
}
$item_warehousecode     = $_POST["item_warehousecode"];
if ($item_warehousecode == "") {
	$item_warehousecode = $_GET["item_warehousecode"];
}
$item_warehousedesc     = $_POST["item_warehousedesc"];
if ($item_warehousedesc == "") {
	$item_warehousedesc = $_GET["item_warehousedesc"];
}
$item_packbarcode         = $_POST["item_packbarcode"];
if ($item_packbarcode == "") {
	$item_packbarcode = $_GET["item_packbarcode"];
}
$item_packqty             = $_POST["item_packqty"];
if ($item_packqty == "") {
	$item_packqty = $_GET["item_packqty"];
}
$item_packcost             = $_POST["item_packcost"];
if ($item_packcost == "") {
	$item_packcost = $_GET["item_packcost"];
}
$item_stage             = $_POST["item_stage"];
if ($item_stage == "") {
	$item_stage = $_GET["item_stage"];
}
$iscalculated             = $_POST["iscalculated"];
if ($iscalculated == "") {
	$iscalculated = $_GET["iscalculated"];
}


$deduction_per             = $_POST["deduction_per"];
if ($deduction_per == "") {
	$deduction_per = $_GET["deduction_per"];
}

$deduction_amount             = $_POST["deduction_amount"];
if ($deduction_amount == "") {
	$deduction_amount = $_GET["deduction_amount"];
}



$item_packfromdate         = $_POST["item_packfromdate"];
if ($item_packfromdate == "") {
	$item_packfromdate = $_GET["item_packfromdate"];
}
$item_packtodate         = $_POST["item_packtodate"];
if ($item_packtodate == "") {
	$item_packtodate = $_GET["item_packtodate"];
}
$item_promoqty             = $_POST["item_promoqty"];
if ($item_promoqty == "") {
	$item_promoqty = $_GET["item_promoqty"];
}

$item_code6          = $_POST["item_code6"];
if ($item_code6 == "") {
	$item_code6 = $_GET["item_code6"];
}
$item_cur6             = $_POST["item_cur6"];
if ($item_cur6 == "") {
	$item_cur6 = $_GET["item_cur6"];
}
$item_desc6          = $_POST["item_desc6"];
if ($item_desc6 == "") {
	$item_desc6 = $_GET["item_desc6"];
}
$manufacture_code      = $_POST["manufacture_code"];
if ($manufacture_code == "") {
	$manufacture_code = $_GET["manufacture_code"];
}
$manufacture_desc    = $_POST["manufacture_desc"];
if ($manufacture_desc == "") {
	$manufacture_desc = $_GET["manufacture_desc"];
}
$manufacture_codePrv = $_POST["manufacture_codePrv"];
if ($manufacture_codePrv == "") {
	$manufacture_codePrv = $_GET["manufacture_codePrv"];
}

$item_code7          = $_POST["item_code7"];
if ($item_code7 == "") {
	$item_code7 = $_GET["item_code7"];
}
$item_cur7             = $_POST["item_cur7"];
if ($item_cur7 == "") {
	$item_cur7 = $_GET["item_cur7"];
}
$costpricecurrency    = $_POST["costpricecurrency"];
if ($costpricecurrency == "") {
	$costpricecurrency = $_GET["costpricecurrency"];
}
$item_desc7          = $_POST["item_desc7"];
if ($item_desc7 == "") {
	$item_desc7 = $_GET["item_desc7"];
}
$item_code8          = $_POST["item_code8"];
if ($item_code8 == "") {
	$item_code8 = $_GET["item_code8"];
}
$item_cur8             = $_POST["item_cur8"];
if ($item_cur8 == "") {
	$item_cur8 = $_GET["item_cur8"];
}
$item_desc8          = $_POST["item_desc8"];
if ($item_desc8 == "") {
	$item_desc8 = $_GET["item_desc8"];
}
$item_showInSalesReport = $_POST["item_showInSalesReport"];
if ($item_showInSalesReport == "") {
	$item_showInSalesReport = $_GET["item_showInSalesReport"];
}

$item_code9          = $_POST["item_code9"];
if ($item_code9 == "") {
	$item_code9 = $_GET["item_code9"];
}
$item_cur9             = $_POST["item_cur9"];
if ($item_cur9 == "") {
	$item_cur9 = $_GET["item_cur9"];
}
$item_desc9          = $_POST["item_desc9"];
if ($item_desc9 == "") {
	$item_desc9 = $_GET["item_desc9"];
}
$rebate_id              = $_POST["rebate_id"];
if ($rebate_id == "") {
	$rebate_id = $_GET["rebate_id"];
}
$ClientItem_ID          = $_POST["ClientItem_ID"];
if ($ClientItem_ID == "") {
	$ClientItem_ID = $_GET["ClientItem_ID"];
}
$rebate_rangefrom    = $_POST["rebate_rangefrom"];
if ($rebate_rangefrom == "") {
	$rebate_rangefrom = $_GET["rebate_rangefrom"];
}
$rebate_rangeto      = $_POST["rebate_rangeto"];
if ($rebate_rangeto == "") {
	$rebate_rangeto = $_GET["rebate_rangeto"];
}
$rebate_per             = $_POST["rebate_per"];
if ($rebate_per == "") {
	$rebate_per = $_GET["rebate_per"];
}


$txtitemreducer            =  $_POST["txtitemreducer"];
if ($txtitemreducer == "") {
	$txtitemreducer         = $_GET["txtitemreducer"];
}
$txtitemretarder        = $_POST["txtitemretarder"];
if ($txtitemretarder == "") {
	$txtitemretarder         = $_GET["txtitemretarder"];
}

$txtitemShade            =  $_POST["txtitemShade"];
if ($txtitemShade == "") {
	$txtitemShade             = $_GET["txtitemShade"];
}
$txtitemStrength        = $_POST["txtitemStrength"];
if ($txtitemStrength == "") {
	$txtitemStrength         = $_GET["txtitemStrength"];
}
$txtitemPacking         =  $_POST["txtitemPacking"];
if ($txtitemPacking  == "") {
	$txtitemPacking          = $_GET["txtitemPacking"];
}
$itemViscosityDirect    = $_POST["itemViscosityDirect"];
if ($itemViscosityDirect == "") {
	$itemViscosityDirect     = $_GET["itemViscosityDirect"];
}
$itemViscosityReduced    = $_POST["itemViscosityReduced"];
if ($itemViscosityReduced == "") {
	$itemViscosityReduced     = $_GET["itemViscosityReduced"];
}

$txtitemgloss            =  $_POST["txtitemgloss"];
if ($txtitemgloss == "") {
	$txtitemgloss             = $_GET["txtitemgloss"];
}
$txtitemAdhesion        = $_POST["txtitemAdhesion"];
if ($txtitemAdhesion == "") {
	$txtitemAdhesion         = $_GET["txtitemAdhesion"];
}

$txtitemAlkali            =  $_POST["txtitemAlkali"];
if ($txtitemAlkali == "") {
	$txtitemAlkali             = $_GET["txtitemAlkali"];
}
$txtitemscuff            = $_POST["txtitemscuff"];
if ($txtitemscuff == "") {
	$txtitemscuff             = $_GET["txtitemscuff"];
}



if ($item_minqty == '') $item_minqty = 0;
if ($item_maxqty == '') $item_maxqty = 1000;


/// Attributes
/*
$query_attributes="select subgroup.SubGroup_Name,s1.SubGroup_Name,attribute_parent,attribute_child,s1.increment from attributes 
					left join subgroup on subgroup.Increment=attributes.attribute_parent
					left join subgroup as s1 on s1.Increment=attributes.attribute_child
					where item_id='".$item_id."'";
//echo$query_attributes;
$result_attributes=@mysqli_query($connection,$query_attributes);*/

///BarCodes
/*
$query_barcodes="select item_barcode,item_barcode2,item_barcode3 from items where item_id='".$item_id."'";
$resultbarcodes=@mysqli_query($connection,$query_barcodes);
$row_barcode=@mysqli_fetch_row($resultbarcodes);
$item_barcode=$row_barcode[0];
$item_barcode2=$row_barcode[1];
$item_barcode3=$row_barcode[2];*/

/// Edit Detail

//if($mainmode=='editmode' && $checkduplicate==0){

//echo $currency; exit;
if (empty($item_vat) and $item_id == '') {
	$item_vat = $Setup_VatPercentage;
}
/* if($item_id != ''  && $checkduplicate==0){
	$currency = '';
} */


$item_fixedasset = 0;
$item_assettype_code = '';

if ($item_id != ''  && $checkduplicate == 0) {


	$query_items = "select items.Item_Code,Item_Unit,Item_Barcode,items.Ledger_Number,Item_Barcode2,items.Group_code,Item_Barcode3,items.SubGroup_Code,Item_tax,item_printed,items.Project_Code,
				Item_tax1,Item_TTCinclude,items.CostCent_Code,Item_tax2,Item_tax3,ITEM_ACTIVE,Item_tax4,Item_Remark,items.Currency_code,Item_tax5,Item_Package,Item_Vat,Item_Description,
				project_name,group_name,ledger_name,Costcent_name,subgroup_name,item_longdescription,Item_CostMethod,item_id,Item_UnitSalesDesc,item_picture,
				Item_SellingPrice1,	Item_SellingPrice2,	Item_SellingPrice3,	Item_SellingPrice4,	Item_SellingPrice5,	Item_SellingPrice6,
				item_pack,Item_ReverseProduction,Item_Production,item_promotion,Item_NonStock,
				Item_Weight,ITEM_MINQTY,ITEM_MAXQTY,date_Format(Item_LastDatePurchase,'%d-%m-%Y'),item_withserialno,Item_ModifySellingPrice,EvaluateQtyUnit,
				Item_SellingPrice1Base1,Item_SellingPrice1Base2,Item_SellingPrice2Base1,Item_SellingPrice2Base2,Item_SellingPrice3Base1,Item_SellingPrice3Base2,
				Item_SellingPrice4Base1,Item_SellingPrice4Base2,Item_SellingPrice5Base1,Item_SellingPrice5Base2,Item_SellingPrice6Base1,Item_SellingPrice6Base2,
				item_transfer,item_barcode,item_barcode2,item_barcode3,items.category_code,category.category_name,date_Format(item_inactivedate,'%d-%m-%Y'),Item_SemiFinished,
				ifNull(Item_QtyToBeProduced,0),  Item_Volume, Item_UnitPurchaseDesc, item_descriptionf1, item_descriptionf2, Items.Item_WarehouseCode, warehouse.Warehouse_Name, Item_NetWeight, 
				Item_Color, item_lastcostprice, Item_DispOrder, Item_MinimumPrice, item_vattype, item_discountper
				,item_codeexport,item_descriptionexporten,item_descriptionexportar,item_descriptionexportfr, item_reducer, item_retarder,
				item_Shade,item_Strength,item_Packing,item_ViscosityDirect,item_ViscosityReduced,item_gloss,Item_Adhesion,item_Alkali,item_scuff, Item_SubSequence, date_format(Item_SysDateTime,'%d-%m-%Y'), 
				item_createdBy, item_fixedcost , last_SubItemSeq, Item_showInSalesReport ,item_sgan, item_businessPt1,item_businessPt2,item_businessPt3,item_businessPt4,item_businessPt5,item_businessPt6, item_gift,
				item_businessPoint, item_invoiceType, ifnull(item_isCatalogue,0), ifnull(item_isFees,0), ifnull(item_mobile,0), item_class, ifnull(item_isNotAvailable,0), ifNull(item_costper, 0) as ItemCostPer,
				ifnull(Item_withdisc,0), ifnull(item_priceByQty,0) as item_priceByQty,
				Item_SellingPrice7, Item_SellingPrice7base1, Item_SellingPrice7base2, item_businessPt7,
				Currency_Code1, Currency_Code2, Currency_Code3, Currency_Code4, Currency_Code5, Currency_Code6, Currency_Code7,item_withmplreel,item_country, IFNULL(items.Item_FixedAsset,0), IFNULL(items.Item_AssetTypeCode,''), IFNULL(items.Item_AltUnitQty,1), CASE WHEN IFNULL(items.Item_Pack,0)=1 THEN 'PACKING' WHEN IFNULL(items.Item_SemiFinished,0)=1 THEN 'SEMIFINISHED' WHEN IFNULL(items.Item_Production,0)=1 THEN 'FINISHEDGOOD' ELSE 'RAWMATERIAL' END
				from items 
				left join project on project.project_code=items.project_code
				left join costcent on costcent.costcent_code=items.costcent_code
				left join grouping on grouping.group_code=items.group_code
				left join suppliers on suppliers.ledger_number=items.ledger_number
				left join subgroup on subgroup.subgroup_code=items.subgroup_code
				left join category on category.category_code=items.category_code
				left join warehouse on warehouse.warehouse_code=items.Item_WarehouseCode
				where items.item_id='" . $item_id . "'";
	//echo $query_items;
	//exit;

	//echo $query_items;exit;
	$result_items = @mysqli_query($connection, $query_items) or die(mysqli_error($connection));
	while ($row_item = @mysqli_fetch_row($result_items)) {

		$item_code = $row_item[0];
		$item_code2 = $row_item[0];
		$item_code3 = $row_item[0];
		$item_code4 = $row_item[0];
		$item_code5 = $row_item[0];
		$item_code6 = $row_item[0];
		$item_code7 = $row_item[0];
		$item_code8 = $row_item[0];
		$item_code9 = $row_item[0];

		$item_quantity = $row_item[1];
		$item_barcode = $row_item[2];
		$supplier_code = $row_item[3];
		$item_barcode2 = $row_item[4];
		$group_code = $row_item[5];
		$item_barcode3 = $row_item[6];
		$subgroup_code = $row_item[7];
		$item_tax1 = $row_item[8];
		$item_print = $row_item[9];
		$project_code = $row_item[10];
		$item_tax2 = $row_item[11];
		$ttc_include = $row_item[12];
		$costcent_code = $row_item[13];
		$item_tax3 = $row_item[14];
		$item_tax4 = $row_item[15];
		$item_active = $row_item[16];
		$itemactive = $row_item[16];
		$item_tax5 = $row_item[17];
		$item_remark = $row_item[18];

		if ($currency == '')
			$currency = $row_item[19];
		$item_cur2 = $row_item[19];
		$item_cur3 = $row_item[19];
		$item_cur4 = $row_item[19];
		$item_cur5 = $row_item[19];
		$item_cur6 = $row_item[19];
		$item_cur7 = $row_item[19];
		$item_cur8 = $row_item[19];
		$item_cur9 = $row_item[19];


		$item_tax6 = $row_item[20];
		$item_package = $row_item[21];
		$item_vat = $row_item[22];
		$item_vattype = $row_item[84];

		$item_description = $row_item[23];
		$item_descriptionf1 = $row_item[75];
		$item_descriptionf2 = $row_item[76];
		$item_desc2 = $row_item[23];
		$item_desc3 = $row_item[23];
		$item_desc4 = $row_item[23];
		$item_desc5 = $row_item[23];
		$item_desc6 = $row_item[23];
		$item_desc7 = $row_item[23];
		$item_desc8 = $row_item[23];
		$item_desc9 = $row_item[23];


		$project_name = $row_item[24];
		$group_name = $row_item[25];
		$supplier_name = $row_item[26];
		$costcent_name = $row_item[27];
		$subgroup_name = $row_item[28];
		$item_longdescription = $row_item[29];
		$cost = $row_item[30];

		$item_id = $row_item[31];
		$item_unitsales = $row_item[32];
		$item_unitpurchase = $row_item[74];

		$sellingprice1 = $row_item[34];
		$sellingprice2 = $row_item[35];
		$sellingprice3 = $row_item[36];
		$sellingprice4 = $row_item[37];
		$sellingprice5 = $row_item[38];
		$sellingprice6 = $row_item[39];

		$avg1 = '';
		$avg2 = '';
		$avg3 = '';



		if ($radio != 1)
			$item_pack = $row_item[40];

		if ($radio != 1)
			$reverse_production = $row_item[41];

		if ($radio != 1)
			$item_production = $row_item[42];

		$item_promotion = $row_item[43];
		$nonstock_item = $row_item[44];
		$item_weight = $row_item[45];
		$item_netweight = $row_item[79];
		$item_color = $row_item[80];
		$item_volume = $row_item[73];
		$item_minqty = $row_item[46];
		$item_sgan = $row_item[107];
		$item_maxqty = $row_item[47];
		$Item_LastDatePurchase = $row_item[48];
		$item_withserialno = $row_item[49];
		$Item_ModifySellingPrice = $row_item[50];
		$EvaluateQtyUnit = $row_item[51];
		$item_lastcostprice = $row_item[81];
		$item_disporder = $row_item[82];
		$item_minimumprice = $row_item[83];
		$item_discountper = $row_item[85];
		$item_codeexport = $row_item[86];
		$item_descriptionexporten = $row_item[87];
		$item_descriptionexportar = $row_item[88];
		$item_descriptionexportfr = $row_item[89];

		$sellingprice1base1 = $row_item[52];
		$sellingprice1base2 = $row_item[53];

		$sellingprice2base1 = $row_item[54];
		$sellingprice2base2 = $row_item[55];

		$sellingprice3base1 = $row_item[56];
		$sellingprice3base2 = $row_item[57];

		$sellingprice4base1 = $row_item[58];
		$sellingprice4base2 = $row_item[59];

		$sellingprice5base1 = $row_item[60];
		$sellingprice5base2 = $row_item[61];

		$sellingprice6base1 = $row_item[62];
		$sellingprice6base2 = $row_item[63];

		$transfer = $row_item[64];

		$item_barcode = $row_item[65];
		$item_barcode2 = $row_item[66];
		$item_barcode3 = $row_item[67];

		if ($category_code == '')
			$category_code = $row_item[68];

		if ($category_name == '')
			$category_name = $row_item[69];

		$inactivedate = $row_item[70];
		$item_semifinished = $row_item[71];

		$Item_QtyToBeProduced = $row_item[72];

		$warehouse_code = $row_item[77];
		$warehouse_desc = $row_item[78];

		$txtitemreducer = $row_item[90];
		$txtitemretarder = $row_item[91];

		$txtitemShade = $row_item[92];
		$txtitemStrength = $row_item[93];
		$txtitemPacking = $row_item[94];
		$itemViscosityDirect = $row_item[95];
		$itemViscosityReduced = $row_item[96];

		$txtitemgloss = $row_item[97];
		$txtitemAdhesion = $row_item[98];

		$txtitemAlkali       = $row_item[99];
		$txtitemscuff       = $row_item[100];
		$item_subsequence = $row_item[101];
		$item_createdDate = $row_item[102];
		$item_createdBy   = $row_item[103];
		$item_fixedcost      = $row_item[104];
		$last_SubItemSeq  = $row_item[105];
		if ($item_tax1 != '' && $item_tax1 != 0)
			$numbertaxes = 1;
		if ($item_tax2 != '' && $item_tax2 != 0)
			$numbertaxes = 2;
		if ($item_tax3 != '' && $item_tax3 != 0)
			$numbertaxes = 3;
		if ($item_tax4 != '' && $item_tax4 != 0)
			$numbertaxes = 4;
		if ($item_tax5 != '' && $item_tax5 != 0)
			$numbertaxes = 5;
		if ($item_tax6 != '' && $item_tax6 != 0)
			$numbertaxes = 6;

		$Item_showInSalesReport = $row_item[106];

		$item_businessPt1     = $row_item[108];
		$item_businessPt2     = $row_item[109];
		$item_businessPt3     = $row_item[110];
		$item_businessPt4     = $row_item[111];
		$item_businessPt5     = $row_item[112];
		$item_businessPt6    = $row_item[113];
		$item_gift              = $row_item[114];
		$item_businessPoint    = $row_item[115];
		$item_invoiceType    = $row_item[116];
		$item_isCatalogue    = $row_item[117];
		$item_isFees        = $row_item[118];
		$itemmobile            = $row_item[119];
		$itemclass            = $row_item[120];
		$item_isNotAvailable  = $row_item[121];
		$item_costper  = $row_item[122];
		$Item_withdisc  = $row_item[123];
		$priceByQty      = $row_item[124];
		$sellingprice7        = $row_item[125];
		$sellingprice7base1    = $row_item[126];
		$sellingprice7base2    = $row_item[127];
		$item_businessPt7    = $row_item[128];
		$currency1    = $row_item[129];
		$currency2    = $row_item[130];
		$currency3    = $row_item[131];
		$currency4    = $row_item[132];
		$currency5    = $row_item[133];
		$currency6    = $row_item[134];
		$currency7    = $row_item[135];
		$item_withmplreel    = $row_item[136];
		$item_country = $row_item[137];
		$item_fixedasset = (int)$row_item[138];
		$item_assettype_code = $row_item[139];
		$item_altunitqty = $row_item[140];
		if (!isset($_POST['itemtype'])) $itemtype = strtoupper(trim((string)$row_item[141]));		//echo $Item_showInSalesReport;exit;

	}
	$mainmode = 'edit';

	if ($copy_yes == 1) {
		$mainmode = 'insert';
	}
}

if (empty($currency)) {
	// New items and blank currency fields always start from the system Base1.
	// Existing item/selling-price currencies are loaded above and are not changed.
	$currency = $base1;
	/*
    $query_setup = "select if(Itemcurrency=1,base1,base2) from setup";
    $result_setup = @mysqli_query($connection, $query_setup) or die(mysqli_error($connection));
    $row_defaultcur = @mysqli_fetch_row($result_setup);
    $currency = $row_defaultcur[0];
	*/
}

if ($currency1 == '') $currency1 = $currency;
if ($currency2 == '') $currency2 = $currency;
if ($currency3 == '') $currency3 = $currency;
if ($currency4 == '') $currency4 = $currency;
if ($currency5 == '') $currency5 = $currency;
if ($currency6 == '') $currency6 = $currency;
if ($currency7 == '') $currency7 = $currency;



$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $currency . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $currency . "' )";
$result = @mysqli_query($connection, $query) or die(mysqli_error($connection));
$row = @mysqli_fetch_row($result);
$rate_dt = $row[0];
//echo $query;
$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
$result = @mysqli_query($connection, $query);
$row = @mysqli_fetch_row($result);
$rate_dt1 = $row[0];

$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
$result = @mysqli_query($connection, $query);
$row = @mysqli_fetch_row($result);
$rate_dt2 = $row[0];


if ($mainmode == '')
	$mainmode = 'insert';

if ($item_inactive == "")
	$item_inactive = '0';

if ($ttc_include == "")
	$ttc_include = '0';

if ($ttc_include == 1)
	$selectedttc = 'checked';

if ($item_print == "")
	$item_print = '0';

if ($item_print == 1)
	$selectedprintitem = 'checked';

if ($item_semifinished == 1)
	$selectedsemifinished = 'checked';

if ($item_active == "") {
	$selectedactive = 'checked';
	$item_active = 1;
}

if ($item_active == "")
	$item_active = '0';

if ($item_active == 1)
	$selectedactive = 'checked';

if ($cost == "")
	$cost = '0';

if ($item_quantity == "")
	$item_quantity = '1';
if ($item_altunitqty == "")
	$item_altunitqty = '1';


if ($mainmode == 'edit') {
	$codestatus = 'readonly';
	$statusdisabled = '';
	$statusreadonly = '';
}

if ($mainmode == '') {
	$codestatus = 'readonly';
	$statusdisabled = 'disabled';
	$statusreadonly = 'readonly';
}

if ($numbertaxes == '')
	$numbertaxes = '1';

if ($numbertaxes == '2')
	$selectedtax2 = 'selected';

if ($numbertaxes == '3')
	$selectedtax3 = 'selected';

if ($numbertaxes == '4')
	$selectedtax4 = 'selected';

if ($numbertaxes == '5')
	$selectedtax5 = 'selected';

if ($numbertaxes == '6')
	$selectedtax6 = 'selected';

if ($numbertaxes == '1')
	$selectedtax1 = 'selected';

$itemtype = strtoupper(trim((string)$itemtype));

if ($item_sellingprice1 == '')
	$item_sellingprice1 = '0';

if ($item_sellingprice2 == '')
	$item_sellingprice2 = '0';

if ($item_sellingprice3 == '')
	$item_sellingprice3 = '0';

if ($item_sellingprice4 == '')
	$item_sellingprice4 = '0';

if ($item_sellingprice5 == '')
	$item_sellingprice5 = '0';

if ($item_sellingprice6 == '')
	$item_sellingprice6 = '0';

if ($nonstockitem == '')
	$nonstockitem = 0;

if ($reverse_production == '')
	$reverse_production = 0;

if ($item_promotion == '')
	$item_promotion = 0;

if ($Item_showInSalesReport == '')
	$Item_showInSalesReport = 1;

if ($item_pack == '')
	$item_pack = 0;

if ($nonstock_item == '')
	$nonstock_item = 0;


if ($item_production == '')
	$item_production = 0;

if ($lastcost == '')
	$lastcost = 0;

if ($item_semifinished == '')
	$item_semifinished = 0;



$style = "style=' background-color:#4069A7; color:#FFFFFF;font-family:Verdana, Arial, Helvetica, sans-serif; font-size:12px;'";
$style2 = "style=' background-color:#D0D0D0; color:#000000;font-family:Verdana, Arial, Helvetica, sans-serif; font-size:12px;'";

$querydflcostcent = "select costcent_code as costcentcode from " . $_SESSION['dbLabel'] . ".loginstk where user_account='" . $_SESSION['useraccount'] . "' and default_costcenter=1 ";
//echo$querydflcostcent;
$resultdflcostcent = @mysqli_query($connection, $querydflcostcent) or die(mysqli_error($connection));
$rowcount = mysqli_num_rows($resultdflcostcent);
if ($rowcount == 0 || $rowcount > 1) {
	//echo"inside";
	$usercostcent = '';
} else {
	$rowscostcent = @mysqli_fetch_array($resultdflcostcent);
	extract($rowscostcent);
	if ($costcentcode != '')
		$usercostcent = $costcentcode;
}

/*
$query_language  = "select user_account, Language from " . $_SESSION['dbLabel'] . ".login  where user_account = '" . $_SESSION['useraccount'] . "'";
$result_language = mysqli_query($connection, $query_language) or die(mysqli_error($connection));
$row_language    = mysqli_fetch_array($result_language);
extract($row_language);
*/
$query_field17  = "select add_code,import_excel,remove,not_available,items,qty_exist,search_by,code,description,all1,search_type,start_with,contain,deductable,collactable,not_clear,
					   none,mobile,show_report,last_subsequence,business_point,cost, add_family
	From " . $_SESSION['dbLabel'] . ".tranlate_label
	where Language = '" . $language . "'";
$result_field17 = mysqli_query($connection, $query_field17) or die(mysqli_error($connection));
$row_field17    = mysqli_fetch_array($result_field17);
extract($row_field17);

if ($chkattr == '') $chkattr = 0;
$setup_chkqty =  getSmodulevalue('itemqtypositive', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
if (strtoupper($_SERVER['REQUEST_METHOD']) != 'POST' && $chkqty0 == '') {
	$chkqty0 = $setup_chkqty;
}
$INPUT_BORDER = getSmodulevalue('INPUT_BORDER', 'int', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$inputClass = ($INPUT_BORDER == 0) ? 'inputBox-clean' : 'inputBox';

function build_items_search_query($connection, $txtKeyword, $SEARCH_OPTION, $chkattr, $chkqty0, $filtercostcent, $costcent_array, $usercostcent, $login_belongstogrp, $filterproject = '', $project_array = '', $countMode = false)
{
	if ($SEARCH_OPTION != "startwith" && $SEARCH_OPTION != "contain") {
		$SEARCH_OPTION = "contain";
	}
	$txtKeywordSql = mysqli_real_escape_string($connection, $txtKeyword);
	if ($countMode) {
		$querysearch = " select count(distinct items.item_id) ";
	} else {
		$querysearch = " select distinct item_id,items.item_code,item_description,Item_SellingPrice1,Item_barcode,concat(items.Group_Code,'-',Group_name),concat(items.SubGroup_Code,'-',subgroup_name), " .
			" concat(items.Ledger_Number,'-',suppliers.ledger_name),Item_barcode2,Item_barcode3, Item_Remark ";
	}
	$querysearch .= " from items " .
		" left join suppliers on suppliers.ledger_number=items.ledger_number " .
		" left join subgroup on subgroup.subgroup_code=items.subgroup_code " .
		" left join grouping on grouping.group_code=items.group_code ";

	if ($chkattr == 1) {
		$querysearch .= " left join itemsdt on itemsdt.Item_Code=items.item_code ";
		$querysearch .= " where itemdt_value like ('" . $txtKeywordSql . "%') ";
	} else {
		if ($SEARCH_OPTION == "startwith") {
			$querysearch .= " where (item_code like ('" . $txtKeywordSql . "%') or item_description like ('" . $txtKeywordSql . "%') or Item_barcode like ('" . $txtKeywordSql . "%') 
				or Item_barcode2 like('" . $txtKeywordSql . "%') or Item_barcode3 like('" . $txtKeywordSql . "%')
				or items.Group_Code like('" . $txtKeywordSql . "%') or Group_name like('" . $txtKeywordSql . "%') or items.SubGroup_Code like('" . $txtKeywordSql . "%')
				or subgroup_name like('" . $txtKeywordSql . "%') or items.Ledger_Number like('" . $txtKeywordSql . "%')
				or Item_Remark like('" . $txtKeywordSql . "%')) ";
		}
		if ($SEARCH_OPTION == "contain") {
			$querysearch .= " where (item_code like ('%" . $txtKeywordSql . "%') or item_description like ('%" . $txtKeywordSql . "%') or Item_barcode like ('%" . $txtKeywordSql . "%') 
				or Item_barcode2 like('%" . $txtKeywordSql . "%') or Item_barcode3 like('%" . $txtKeywordSql . "%')
				or items.Group_Code like('%" . $txtKeywordSql . "%') or Group_name like('%" . $txtKeywordSql . "%') or items.SubGroup_Code like('%" . $txtKeywordSql . "%')
				or subgroup_name like('%" . $txtKeywordSql . "%') or items.Ledger_Number like('%" . $txtKeywordSql . "%')
				or Item_Remark like('%" . $txtKeywordSql . "%')) ";
		}
	}

	if ($chkqty0 == 1) {
		$safeUserCostcent = ($usercostcent == '') ? "NULL" : "'" . mysqli_real_escape_string($connection, $usercostcent) . "'";
		$querysearch .= " and QtyExistsPerCostCent(Items.item_code,'',now(),null,'','',''," . $safeUserCostcent . ") >0";
	}

	if (!empty($costcent_array)) {
		$querysearch .= " " . $filtercostcent;
	}

	if (!empty($project_array)) {
		$querysearch .= " " . $filterproject;
	}

	$querysearch .= " and ifNull(items.item_BelongsToGroup,0) >= ifNull(" . (int)$login_belongstogrp . ",0)";

	return $querysearch;
}

function render_items_search_table($connection, $resultsearch)
{
	global $base1, $base2, $mainmode, $item_id, $usercostcent, $errorCorrectionLevel;
	global $RI_SatementofItems, $FI_ItemsMod, $FI_ItemsDel, $FI_CostPriceInItems, $DecimalBase;
	global $itemsgrid_qrcol_label, $itemsgrid_code_label, $itemsgrid_name_label, $itemsgrid_price_label;
	global $itemsgrid_quantity_label, $itemsgrid_barcode_label, $itemsgrid_lastcostusd_label, $itemsgrid_barcode3_label;
	global $itemsgrid_itemgroup_label, $itemsgrid_subgroup_label, $itemsgrid_supplier_label, $itemsgrid_remark_label;
	global $editrecord_label;
	global $itemsdetailstip_label, $itemsstatementtip_label, $itemsdeletedetailtip_label, $itemscopyitemtip_label;
	global $itemsprintbarcode1tip_label, $itemsprintbarcode2tip_label, $itemsprintbarcode3tip_label, $itemsprintqrcodetip_label;

	echo '<div id="items-list-container"><div class="list-grid-section">
	<div id="itemsListGrid" class="table-responsive list-grid-wrap">
<table class="table table-bordered mb-0">';
	echo "<thead><tr class='Search-Label-bg'>
			 <th class='text-alignment items-grid-qr-col'><span class='style1'>$itemsgrid_qrcol_label</span></th>
			 <th class='text-alignment pa-actions'><span class='style1'>&nbsp;</span></th>
			 <th class='text-alignment'><span class='style1'>$itemsgrid_code_label</span></th>
			 <th class='text-alignment'><span class='style1'>$itemsgrid_name_label</span></th>
			 <th class='text-alignment'><span class='style1'>$itemsgrid_price_label 1</span></th>
			 <th class='text-alignment'><span class='style1'>$itemsgrid_quantity_label</span></th>
			 <th class='text-alignment'><span class='style1'>$itemsgrid_barcode_label</span></th>";
	if ($FI_CostPriceInItems) {
		echo "<th class='text-alignment'><span class='style1'>$itemsgrid_lastcostusd_label</span></th>";
	} else {
		echo "<th class='text-alignment'><span class='style1'>$itemsgrid_barcode3_label</span></th>";
	}
	echo "<th class='text-alignment'><span class='style1'>$itemsgrid_itemgroup_label</span></th>
			<th class='text-alignment'><span class='style1'>$itemsgrid_subgroup_label</span></th>
			<th class='text-alignment'><span class='style1'>$itemsgrid_supplier_label</span></th>
			<th class='text-alignment'><span class='style1'>$itemsgrid_remark_label</span></th>
	 </tr></thead><tbody>";

	while ($rows = @mysqli_fetch_row($resultsearch)) {
		$q = "select IFNULL(GetLastValuesFunc('" . $base1 . "', '" . $base2 . "', '$rows[1]'),0) as LastcostPrice2";
		$res = @mysqli_query($connection, $q)  or die(mysqli_error($connection));
		$rw = @mysqli_fetch_row($res);

		$rowEditClass = ($mainmode == 'edit' && $item_id == $rows[0]) ? ' pa-row-editing' : '';

		$qtyCostcent = ($usercostcent == '') ? "NULL" : "'" . mysqli_real_escape_string($connection, $usercostcent) . "'";
		$query = "select QtyExistsPerCostCent('$rows[1]','',now(),null,'','','',$qtyCostcent)";
		$result = @mysqli_query($connection, $query)  or die(mysqli_error($connection));
		$row = @mysqli_fetch_array($result);

		echo "<tr class='$rowEditClass'>";
		$queryy = "SELECT date_format(min(Transaction_Date), '%d/%m/%Y') FROM stktransaction where Item_code = '$rows[1]'";
		$resultt = @mysqli_query($connection, $queryy)  or die(mysqli_error($connection));
		$minDater = @mysqli_fetch_row($resultt);
		$qrcode = "ItemsInfo.php?itemcode=" . urlencode($rows[1]);
		$minDate = $minDater[0];
		$data = "ItemsInfo.php?itemcode=" . urlencode($rows[1]) . "";
		$filePath = "./uploads/qrcode2" . $rows[1] . ".png";
		if (!file_exists($filePath)) {
			QRcode::png($data, $filePath, $errorCorrectionLevel, 10, 3);
		}

		echo "<td class='text-alignment items-grid-qr-col'><img class='items-grid-qr-thumb' onclick=\"OpenQrcode('$qrcode');\" src='$filePath' title='$itemsdetailstip_label'></td>";

		echo "<td class='text-alignment pa-actions'><div class='pa-actions-grid pa-actions--items'>";
		if ($RI_SatementofItems == 1) {
			echo "<i class='fa fa-file-invoice pa-row-ico' onclick=\"StatementOfItems('$minDate', '$rows[1]')\" title='$itemsstatementtip_label'></i>";
		}
		if ($FI_ItemsMod == 1) {
			echo "<i class='fa fa-pen pa-row-ico' onclick=\"SetItem('" . $rows[0] . "');\" title='$editrecord_label'></i>";
		}
		if ($FI_ItemsDel == 1) {
			echo "<i class='fa fa-trash pa-row-ico' onclick=\"confirm_delete('" . $rows[0] . "');\" title='$itemsdeletedetailtip_label'></i>";
		}
		echo "<i class='fa fa-copy pa-row-ico' onclick=\"copyItem('" . $rows[0] . "');\" title='$itemscopyitemtip_label'></i>";
		echo "<i class='fa fa-qrcode pa-row-ico' onclick=\"generateQrCode('$rows[1]');\" title='$itemsprintqrcodetip_label'></i>";
		echo "</div></td>";

		echo "<td class='text-alignment'><span class='style5'>$rows[1]&nbsp;</span></td>";
		echo "<td class='text-alignment'><span class='style5'>$rows[2]&nbsp;</span></td>";
		echo "<td class='text-alignment'><span class='style5'>$rows[3]&nbsp;</span></td>";
		echo "<td class='text-alignment' onclick=\"openWhQty('" . $rows[0] . "')\"><span class='style5'>$row[0]&nbsp;</span></td>";
		echo "<td class='text-alignment'><span class='style5'>$rows[4] &nbsp;</span></td>";
		if ($FI_CostPriceInItems) {
			echo "<td class='text-alignment'><span class='style5'>" . number_format($rw[0], $DecimalBase) . " &nbsp;</span></td>";
		} else {
			echo "<td class='text-alignment'><span class='style5'>$rows[9] &nbsp; </span></td>";
		}
		echo "<td class='text-alignment'><span class='style5'>$rows[5] &nbsp;</span></td>";
		echo "<td class='text-alignment'><span class='style5'>$rows[6] &nbsp;</span></td>";
		echo "<td class='text-alignment'><span class='style5'>$rows[7] &nbsp;</span></td>";
		echo "<td class='text-alignment'><span class='style5'>$rows[10] &nbsp;</span></td>";
		echo "</tr>";
	}
	echo "</tbody></table></div></div></div>";
}

$startrange = ($startrange == '') ? 0 : (int)$startrange;
$perpage = ($perpage == '') ? (int)$maxperpage : (int)$perpage;
if ($perpage <= 0) $perpage = (int)$maxperpage;
if ($startrange < 0) $startrange = 0;

$querysearchBase = build_items_search_query($connection, $txtKeyword, $SEARCH_OPTION, $chkattr, $chkqty0, $filtercostcent, $costcent_array, $usercostcent, $login_belongstogrp, $filterproject, $project_array);
$querysearchCount = build_items_search_query($connection, $txtKeyword, $SEARCH_OPTION, $chkattr, $chkqty0, $filtercostcent, $costcent_array, $usercostcent, $login_belongstogrp, $filterproject, $project_array, true);
$resultsearchCount = @mysqli_query($connection, $querysearchCount) or die(mysqli_error($connection));
$rowSearchCount = @mysqli_fetch_row($resultsearchCount);
$totalrows = (int)$rowSearchCount[0];
if ($startrange >= $totalrows && $totalrows > 0) {
	$startrange = max(0, floor(($totalrows - 1) / $perpage) * $perpage);
}
$querysearch = $querysearchBase . " limit " . $startrange . "," . $perpage;
$resultsearch = @mysqli_query($connection, $querysearch) or die(mysqli_error($connection));
$disablePrevJs = ($startrange <= 0 || $totalrows <= 0) ? 'true' : 'false';
$disableNextJs = (($startrange + $perpage) >= $totalrows || $totalrows <= 0) ? 'true' : 'false';

if (isset($_GET['ajax']) && $_GET['ajax'] == 'items_list') {
	ob_start();
	render_items_search_table($connection, $resultsearch);
	$html = ob_get_clean();
	header("Content-Type: application/json; charset=" . $_SESSION['encodingmode']);
	echo json_encode(array(
		'html' => $html,
		'totalrows' => (int)$totalrows,
		'startrange' => (int)$startrange,
		'perpage' => (int)$perpage,
		'disablePrev' => ($startrange <= 0 || $totalrows <= 0),
		'disableNext' => (($startrange + $perpage) >= $totalrows || $totalrows <= 0)
	));
	exit;
}

// The block below is a heredoc: PHP interpolates variables in it but does
// not execute tags. Every label that reaches the page as a JavaScript string
// is therefore escaped here, once, and used by its $js_ name inside.
$js_itemsentercode_label = addslashes($itemsentercode_label);
$js_itemsnoitemselected_label = addslashes($itemsnoitemselected_label);
$js_itemsGroupMandLabel = addslashes($itemsGroupMandLabel);
$js_itemSequenceUiType = addslashes($itemSequenceUiType);
$js_group_label = addslashes($group_label);
$js_category = addslashes($category);
$js_warehouse = addslashes($warehouse);
$js_supplier = addslashes($supplier);
$js_Barcode = addslashes($Barcode);
$js_itemsgencodefail_label = addslashes($itemsgencodefail_label);
$js_itemsCodeMandLabel = addslashes($itemsCodeMandLabel);
$js_itemsCurrencyMandLabel = addslashes($itemsCurrencyMandLabel);
$js_itemsVatMandLabel = addslashes($itemsVatMandLabel);
$js_itemscodesigns_label = addslashes($itemscodesigns_label);
$js_itemsbarcodesigns_label = addslashes($itemsbarcodesigns_label);
$js_itemsbarcode2signs_label = addslashes($itemsbarcode2signs_label);
$js_itemsbarcode3signs_label = addslashes($itemsbarcode3signs_label);
$js_itemsqtynumeric_label = addslashes($itemsqtynumeric_label);
$js_itemsAttrCodeMandLabel = addslashes($itemsAttrCodeMandLabel);
$js_itemsAttrValueMandLabel = addslashes($itemsAttrValueMandLabel);
$js_itemsAttrUnitMandLabel = addslashes($itemsAttrUnitMandLabel);
$js_itemsManufCodeMandLabel = addslashes($itemsManufCodeMandLabel);
$js_itemsManufDescMandLabel = addslashes($itemsManufDescMandLabel);
$js_itemsPackItemMandLabel = addslashes($itemsPackItemMandLabel);
$js_itemsPackWhMandLabel = addslashes($itemsPackWhMandLabel);
$js_itemsRebateFromMandLabel = addslashes($itemsRebateFromMandLabel);
$js_itemsRebateToMandLabel = addslashes($itemsRebateToMandLabel);
$js_itemsRebatePerMandLabel = addslashes($itemsRebatePerMandLabel);
$js_itemsrebatefromnumeric_label = addslashes($itemsrebatefromnumeric_label);
$js_itemsrebatetonumeric_label = addslashes($itemsrebatetonumeric_label);
$js_itemsrebatepernumeric_label = addslashes($itemsrebatepernumeric_label);
$js_itemsdiscountnumber_label = addslashes($itemsdiscountnumber_label);
$js_itemsdiscountrange_label = addslashes($itemsdiscountrange_label);
$js_itemsconfirmcreateproject_label = addslashes($itemsconfirmcreateproject_label);
$js_itemsconfirmaction_label = addslashes($itemsconfirmaction_label);
$js_itemschooseitemfirst_label = addslashes($itemschooseitemfirst_label);
$js_itemsaddbarcodefirst_label = addslashes($itemsaddbarcodefirst_label);
$js_itemscostcenterempty_label = addslashes($itemscostcenterempty_label);
$js_itemspriceempty_label = addslashes($itemspriceempty_label);
$js_itemsselectcodefirst_label = addslashes($itemsselectcodefirst_label);

// Mandatory maps: built after item load so gates see the final $item_id
// Main Page mandatory map
$itemsMainMandatoryFieldMap = array(
	'itemsmain_familycode'  => array('el' => 'family_code',         'gate' => true),
	'itemsmain_currency'    => array('el' => 'currency',            'gate' => true),
	// An existing item is identified by item_id.  Its code must be required
	// when creating a new item only; edit saves (for example a quantity change)
	// must not fail when the Code field is unavailable in the configured layout.
	'itemsmain_code'        => array('el' => 'item_code',           'gate' => ($item_id == '' && $Module_AutoItemcode == 0 && empty($FieldArray['itemsmain_code']['IsHidden'])), 'hardcoded' => true),
	'itemsmain_barcode2'    => array('el' => 'item_barcode2',       'gate' => true),
	'itemsmain_description' => array('el' => 'item_description',    'gate' => true),
	'itemsmain_vat'         => array('el' => 'item_vat',            'gate' => true),
	'itemsmain_minqty'      => array('el' => 'item_minqty',         'gate' => true),
	'itemsmain_maxqty'      => array('el' => 'item_maxqty',         'gate' => true),
	'itemsmain_item_group'  => array('el' => 'group_code',          'gate' => true),
	'itemsmain_subgroup'    => array('el' => 'subgroup_code',       'gate' => true),
	'itemsmain_remark'      => array('el' => 'item_remark',         'gate' => true),
	'itemsmain_longdesc'    => array('el' => 'item_longdescription', 'gate' => true),
	'itemsmain_package'     => array('el' => 'item_package',        'gate' => true),
	'itemsmain_category'    => array('el' => 'category_code',       'gate' => true),
);

foreach (array('itemsmain_code' => 'code', 'itemsmain_vat' => 'vat', 'itemsmain_currency' => 'currency', 'itemsmain_item_group' => 'item_group', 'itemsmain_subgroup' => 'subgroup', 'itemsmain_remark' => 'remark', 'itemsmain_barcode2' => 'barcode2', 'itemsmain_description' => 'description') as $prefixed => $bare) {
	if (empty($FieldArray[$prefixed]['FieldLabel']) && !empty($FieldArray[$bare]['FieldLabel'])) {
		$FieldArray[$prefixed]['FieldLabel'] = $FieldArray[$bare]['FieldLabel'];
	}
}
$itemsMainMandatoryFieldsJs = build_mandatory_fields_js($FieldArray, $itemsMainMandatoryFieldMap, 'mandatory');
// group_code/subgroup_code/category_code are hidden; focus their visible display sibling instead
// $itemsMainMandatoryFieldsJs = str_replace(
// 	array('el: x.group_code,', 'el: x.subgroup_code,', 'el: x.category_code,'),
// 	array("el: document.getElementById('group_code_display'),", "el: document.getElementById('subgroup_code_display'),", "el: document.getElementById('category_code_display'),"),
// 	$itemsMainMandatoryFieldsJs
// );

$itemsMainMandatoryFieldsJs = str_replace(
	array('el: x.group_code,', 'el: x.subgroup_code,', 'el: x.category_code,', 'el: x.currency,', 'x.currency.value'),
	array("el: document.getElementById('group_code_display'),", "el: document.getElementById('subgroup_code_display'),", "el: document.getElementById('category_code_display'),",
	"el: document.getElementById('currency'),", "document.getElementById('currency').value"),
	$itemsMainMandatoryFieldsJs
);


// Others tab mandatory map
$itemsOthersMandatoryFieldMap = array(
	'itemsotherstab_disporder'      => array('el' => 'item_disporder', 'gate' => true),
	'itemsotherstab_sgan'           => array('el' => 'item_sgan', 'gate' => true),
	'itemsotherstab_unit'           => array('el' => 'item_unitsales', 'gate' => true),
	'itemsotherstab_quantity'       => array('el' => 'item_quantity', 'gate' => true),
	'itemsotherstab_altunit'        => array('el' => 'item_unitpurchase', 'gate' => true),	'itemsotherstab_volume'         => array('el' => 'item_volume', 'gate' => true),
	'itemsotherstab_gweight'        => array('el' => 'item_weight', 'gate' => true),
	'itemsotherstab_netweight'      => array('el' => 'item_netweight', 'gate' => true),
	'itemsotherstab_color'          => array('el' => 'item_color', 'gate' => true),
	'itemsotherstab_class'          => array('el' => 'itemclass', 'gate' => true),
	'itemsotherstab_itemtype'       => array('el' => 'itemtype', 'gate' => true),
	'itemsotherstab_lastsubseq'     => array('el' => 'last_SubItemSeq', 'gate' => true),
	'itemsotherstab_sequence'       => array('el' => 'item_subsequence', 'gate' => true),
	'itemsotherstab_barcode1'       => array('el' => 'item_barcode', 'gate' => true),
	'itemsotherstab_barcode3'       => array('el' => 'item_barcode3', 'gate' => true),
	'itemsotherstab_codeexp'        => array('el' => 'item_codeexport', 'gate' => true),
	'itemsotherstab_invoicetype'    => array('el' => 'item_invoiceType', 'gate' => ($Module_BPPlan == 1)),
	'itemsotherstab_itemgift'       => array('el' => 'item_gift', 'gate' => ($Module_BPPlan == 1)),
	'itemsotherstab_generatedlines' => array('el' => 'GeneratedLines', 'gate' => (($FI_ItemsApp == 1 && $item_id == '') || ($FI_ItemsMod == 1 && $item_id != ''))),
);
$itemsOthersMandatoryFieldsJs = build_mandatory_fields_js($FieldArray, $itemsOthersMandatoryFieldMap, 'mandatory');

print <<<HERE
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=$html_charset" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<LINK REL="stylesheet" TYPE="text/css" MEDIA="all" HREF="css/tabs.css">
 <link type="text/css" href="js/calendar/jquery.datepick.css" rel="stylesheet">
 
<link rel="stylesheet" type="text/css" media="all" href="css/style.css?v=$styleCssVersion">


<link rel="stylesheet" type="text/css" href="r-main-css.css">


<link rel="stylesheet" type="text/css" media="all" href="css-v2/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flag-icons@7.2.3/css/flag-icons.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css">
<script type="text/javascript" src="jquery-1.9.1.js"></script>
<script type="text/javascript" src="js/CheckMandatoryFields.js?v=$checkMandatoryFieldsVersion"></script>
<script type="text/javascript" src="js/EnableEnterAsTab.js?v=$enableEnterAsTabVersion"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
<script type="text/javascript" src="UI_DataGrid.js"></script>
<SCRIPT type="text/javascript" src="shortcut.js"></script>
<script type="text/javascript" src="js/jscolor/jscolor.js"></script>
<script type="text/javascript" src="js/calendar/jquery.datepick.js"></script>
<script type="text/javascript" src="js/clearform.js"></script>
<script type="text/javascript" src="js/jquery.datepick.js"></script>
<script type="text/javascript" language="javascript">
	
					
						$(document).ready(function() {
							$(function() {
									$('.roundeddate_attendcostcent').datepick({showTrigger: '#calImg'});
									});
									});	
	
	
	$(document).ready(function() {
							$(function() {
									$('.roundeddate_vacation').datepick({showTrigger: '#calImg'});
									});
									});
	$(document).ready(function() {
							$(function() {
									$('.roundeddate_employee').datepick({showTrigger: '#calImg'});
									});
									});		
$(document).ready(function() {
							$(function() {
									$('.roundeddate_employeedependent').datepick({showTrigger: '#calImg'});
									});
									});		
$(document).ready(function() {
							$(function() {
									$('.roundeddate_salarymovement').datepick({showTrigger: '#calImg'});
									});
									});		
																		
									
</script>
<script type="text/javascript" language="javascript">

if (!Array.prototype.indexOf)
{
	Array.prototype.indexOf = function(obj, start) {
		for (var i = (start || 0), j = this.length; i < j; i++) {
			if (this[i] === obj) { return i; }
		}
		return -1;
	}
}

function OpenModal(index){
     
}
function CalculateAvg(ItemCode,Curr){
	
	x=document.items;
	var WHCode=x.WHCode.value;
	//alert(WHCode);
	if (window.XMLHttpRequest)
	{// code for IE7+, Firefox, Chrome, Opera, Safari
	xmlhttp=new XMLHttpRequest();
	}
	else
	{// code for IE6, IE5
	xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
	}
	xmlhttp.onreadystatechange=function()
	{
	if (xmlhttp.readyState==4 && xmlhttp.status==200)
		{
					{ 
						//document.getElementById('salarymovementgrid').innerHTML=
						var data = xmlhttp.responseText.split("[BRK]");
						x.avg1.value = data[0];
						x.avg2.value = data[1];
						x.avg3.value = data[2];

					}
			}
	}
		
	xmlhttp.open("GET","Form_Items_Actions.php?mainmode=calculateaverage&currency_code="+Curr+"&ItemCode="+ItemCode+"&WHCode="+WHCode);
	xmlhttp.send();	

}
/*
function setAttrs(vindex){
	x=document.items;
	var vmainmode = x.mainmode.value;
	var ItemCode = x.item_code.value;
	if(ItemCode != ''){ 
		// to get warehouse code -> var WHCode=x.WHCode.value;
		// get Attr_code,attr_val
		var vAttr_code = document.getElementById('attrcode['+vindex+']').value;
		var vAttr_val = document.getElementById('attrval['+vindex+']').value;
		if (window.XMLHttpRequest)
		{
			xmlhttp=new XMLHttpRequest();
		}
		else
		{
			xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
		}
		xmlhttp.onreadystatechange=function(){
			if (xmlhttp.readyState==4 && xmlhttp.status==200){
					var data = xmlhttp.responseText.split("[BRK]");
					x.mainmode.value = 'edit';
					alert(vmainmode);
					//console.log(data[0]); // -    data[0]
					window.location.replace("./form_items.php?item_id="+data[0]);

			}
		}
			
		xmlhttp.open("GET","Form_Items_Actions.php?mainmode="+ vmainmode +"&actionmode=AddAttr&ItemCode="+ItemCode+"&attr_code="+vAttr_code+"&Attr_val="+vAttr_val);
		xmlhttp.send();	

	}else{
		alert("$js_itemsentercode_label");
	}

}
*/

function setAttrs(vindex){
	x=document.items;
	var vmainmode = x.mainmode.value;
	var ItemCode = x.item_code.value;
	var item_id=document.items.item_id.value;
	if(ItemCode != ''){ 
		// to get warehouse code -> var WHCode=x.WHCode.value;
		// get Attr_code,attr_val
		var vAttr_code = document.getElementById('attrcode['+vindex+']').value;
		var vAttr_val = document.getElementById('attrval['+vindex+']').value;
		var itemdtid =  document.getElementById('attrid['+vindex+']').value;
		if (window.XMLHttpRequest)
		{
			xmlhttp=new XMLHttpRequest();
		}
		else
		{
			xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
		}
		xmlhttp.onreadystatechange=function(){
			if (xmlhttp.readyState==4 && xmlhttp.status==200){
				//console.log(xmlhttp.responseText);
					var data = xmlhttp.responseText.split("[BRK]");
					x.mainmode.value = 'edit';
				    //console.log(data[0]); // -    data[0]
					window.location.replace("./form_items.php?item_id="+data[0]);
			}
		}
			//x.action = "Form_Items_Actions.php?mainmode="+ vmainmode +"&actionmode=AddAttr&ItemCode="+ItemCode+"&attr_code="+encodeURIComponent(vAttr_code)+"&Attr_val="+encodeURIComponent(vAttr_val)+"&itemdtid="+itemdtid+"&item_id="+item_id;
		//x.submit();
		xmlhttp.open("GET","Form_Items_Actions.php?mainmode="+ vmainmode +"&actionmode=AddAttr&ItemCode="+ItemCode+"&attr_code="+encodeURIComponent(vAttr_code)+"&Attr_val="+encodeURIComponent(vAttr_val)+"&itemdtid="+itemdtid+"&item_id="+item_id);
		xmlhttp.send();	

	}else{
		alert("$js_itemsentercode_label");
	}

}



function openUnit(){
	let itemCode = encodeURIComponent(document.items.item_code.value);
	if(itemCode==''){
		alert('$js_itemsnoitemselected_label');
		return 0;
	}
	else
	window.open('Form_UnitConversion.php?itemCode='+itemCode,'mywindow','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
function showlistprojects(str){
	window.open('List_SorProject.php?frm=56&index=0','List_SorProject','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showlistcountry(str){
	window.open('List_Country.php?str='+str,'List_Country','width=850,height=400,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
} 
	
function showlistitemparam(str){
	window.open('List_ItemParam.php?str=1','paramwindow','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function copyAttrPAram(){
	window.open('Form_Item_Attribute.php?mode=copyItems','paramwindow','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
function addItemUnit(){
	window.open('Form_ItemUnit.php','Item Unit','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
function showlistitemUnit(str){
	window.open('List_ItemUnit.php?str='+str,'Item Unit','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
function showlistitem(str){
	if (str != 4)
	var vGroupCode = document.items.item_packgroupcode.value;
	else var vGroupCode = '';
	window.open('List_SorItems.php?frm=35&index=0&ItemType=All&ItemGroup='+encodeURIComponent(vGroupCode),'List_SorItems','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
	

function showlistcategory(str){
	var scrWidth = screen.width;
	var scrHeight = screen.height;
	var left = (scrWidth / 2)-(scrWidth * 0.70/2);
	var top = (scrHeight / 2)-(scrHeight * 0.70/2);	
	let subgroupcode = document.items.subgroup_code.value;
	window.open('List_Categories.php?str=1&subgroupcode='+subgroupcode,'categorywindow','width='+ (scrWidth * 0.90) +',height='+ (scrHeight * 0.70) +',top='+ top +',left='+ left +',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}


// SubCategory (formerly Package): only the SubCategories of the category chosen for this item
function showlistsubcategory(){
	var scrWidth = screen.width;
	var scrHeight = screen.height;
	var left = (scrWidth / 2)-(scrWidth * 0.70/2);
	var top = (scrHeight / 2)-(scrHeight * 0.70/2);
	var catcode = (document.items.category_code) ? document.items.category_code.value : '';
	window.open('List_SubCategories.php?category='+encodeURIComponent(catcode),'subcategorywindow','width='+ (scrWidth * 0.60) +',height='+ (scrHeight * 0.70) +',top='+ top +',left='+ left +',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showlistcostcentercode(str){
	window.open('List_SorCostcenter.php?frm=56&index=0','List_SorCostcenter','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showlistgroups(str){
	var scrWidth = screen.width;
	var scrHeight = screen.height;
	var left = (scrWidth / 2)-(scrWidth * 0.70/2);
	var top = (scrHeight / 2)-(scrHeight * 0.70/2);	
	window.open('List_Grouping.php?str='+str,'List_Grouping','width='+ (scrWidth * 0.90) +',height='+ (scrHeight * 0.70) +',top='+ top +',left='+ left +',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showlistsubgroups(str){
	var scrWidth = screen.width;
	var scrHeight = screen.height;
	var left = (scrWidth / 2)-(scrWidth * 0.70/2);
	var top = (scrHeight / 2)-(scrHeight * 0.70/2);	
	let groupcode = document.items.group_code.value;
	window.open('List_SubGroup.php?str='+str+'&groupcode='+groupcode,'List_SubGroup','width='+ (scrWidth * 0.90) +',height='+ (scrHeight * 0.70) +',top='+ top +',left='+ left +',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showlistsupplier(str){
	window.open('List_Supplier.php?frm=9','List_Supplier','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showlistwarehouse(str){
	var vFrm = (str == 3) ? 18 : 17;
	window.open('List_SorWarehouse.php?frm='+vFrm+'&index=0','List_SorWarehouse','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showlistfamilycode(str){
		window.open('List_FamilyCode.php?str='+str,'List_FamilyCode','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');

}
function Insertitemsdetails(){

	var item_id=document.items.item_id.value;
	window.open('Form_Items_Warehouses.php?item_id='+item_id,'warehousedetails','width=850,height=400,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function openmap(){
	
	x=document.items;
	var group_code=x.group_code.value;
	if(group_code==""){
		alert('$js_itemsGroupMandLabel');
		x.group_code.focus();
	}
	else{
		window.open('List_Items_AccountingMap.php?group_code='+group_code,'Accountingmap','width=850,height=400,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
	}
}

function openinventory(){

	x=document.items;
	var item_id=x.item_id.value;
	window.open('List_Items_Warehouse_Availability.php?item_id='+item_id,'inventory','width=850,height=400,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function openbarcode(){

	x=document.items;
	var item_id=x.item_id.value;
	window.open('List_Items_BarCodes.php?item_id='+item_id,'barcodes','width=400,height=300,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}


function show_picture(){

	var item_code=document.items.item_code.value;
	var width=window.innerWidth;
	window.open('List_Items_Picture.php?item_code='+item_code,'itempicture','width='+width+',height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function remove_picture(){
	x=document.items;
	
	var item_id=document.items.item_id.value;
	if (item_id != "") {
		x.mainmode.value='removeimage';
		x.action="Form_Items_Actions.php";
		x.submit();	
	}
	
}

function upload_picture(){
	x=document.items;
	
	var item_id=document.items.item_id.value;
	if (item_id != "") {
		x.mainmode.value='uploadimage';
		x.action="Form_Items_Actions.php";
		x.submit();	
	}
}

function showlistvalues(attributeid,num){

	window.open('List_Attributes_Values.php?itemparam_id='+attributeid+'&indexnum='+num,'itempicture','width=850,height=400,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
function generateBarcode(item_code){
	var GeneratedLines = document.items.GeneratedLines.value;
	var str = "Rep_ItemBarcode.php?item_code="+item_code+"&GeneratedLines="+GeneratedLines;
	window.open(str, 'itembarcode','width=260,height=500,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
function generateBarcodee(item_code){
	var GeneratedLines = document.items.GeneratedLines.value;
	var str = "Rep_ItemBarcode2.php?item_code="+item_code+"&GeneratedLines="+GeneratedLines;
	window.open(str, 'itembarcode','width=260,height=500,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
function generateBarcodeee(item_code){
	var GeneratedLines = document.items.GeneratedLines.value;
	var str = "Rep_ItemBarcode3.php?item_code="+item_code+"&GeneratedLines="+GeneratedLines;
	window.open(str, 'itembarcode','width=260,height=500,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}
function generateQrCode(item_code){
	var str = "Rep_ItemQRcode.php?item_code="+item_code;
	window.open(str, 'itemQRcode','width=260,height=500,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');

}
function set_itemcode(){
	var max=document.items.numrow.value;
	document.items.item_code.value='';
	document.items.item_description.value='';
	for(i=1;i<=max;i++){
		var attr=document.items['attr_value'+i].value;
		var attrname=document.items['attr_valuename'+i].value;
		var code=document.items.item_code.value;
		var desc=document.items.item_description.value;
		var skip;
				
		if(attr!='' && skip!='1'){
			skip=1;
			code=code+attr;
			desc=desc+attrname;
		}
		else if(attr!='' && skip=='1'){
			code=code+'-'+attr;	
			desc=desc+' '+attrname;
		}	
		document.items.item_code.value=code;
		document.items.item_description.value=desc;
	}
	
}

function set_itemstatus(){
	x=document.items;
	
	if(x.deactivate_item.checked)
		x.item_inactive.value='1';
	else x.item_inactive.value='0';
}

function set_reverse(){
	x=document.items;
	
	if(x.reverse_chk.checked)
		x.reverse_production.value='1';
	else x.reverse_production.value='0';
}

function set_stock(){
	x=document.items;
	
	if(x.stock_item.checked)
		x.nonstock_item.value='1';
	else x.nonstock_item.value='0';
}

function set_fixedasset(){
    var x = document.items;
    if (!x || !x.asset_fixed || !x.item_fixedasset) return;
    x.item_fixedasset.value = x.asset_fixed.checked ? '1' : '0';
    var details = document.getElementById('assetTypeFieldWrapper');
    if (details) details.style.display = x.asset_fixed.checked ? '' : 'none';
    if (!x.asset_fixed.checked && x.item_assettype_code) x.item_assettype_code.value = '';
}

function set_productionitem(){
	x=document.items;
	
	if(x.production_chk.checked)
		x.item_production.value='1';
	else x.item_production.value='0';
}

function set_ttc(){
	x=document.items;
	
	if(x.ttc_chk.checked)
		x.ttc_include.value='1';
	else x.ttc_include.value='0';
}

function set_printitem() {
	x=document.items;
	
	if(x.print_item.checked)
		x.item_print.value='1';
	else x.item_print.value='0';
}



function set_promotion(pt){
	x=document.items;
	if(pt == 1){
		if(x.promo_chk.checked)
			x.item_promotion.value='1';
		else x.item_promotion.value='0';
	} else if(pt == 2) {
		if(x.gift_chk.checked)
			x.item_gift.value='1';
		else x.item_gift.value='0';
	}
}

function set_showInSalesReport(){
	x=document.items;
	
	if(x.showInSalesReport.checked)
		x.Item_showInSalesReport.value='1';
	else x.Item_showInSalesReport.value='0';
}

function set_Item_withdisc(){
	x=document.items;
	
	if(x.Item_withdisc.checked)
		x.Item_withdisc.value='1';
	else x.Item_withdisc.value='0';
}

function set_pack(){
	x=document.items;
	
	if(x.pack_chk.checked)
		x.item_pack.value='1';
	else x.item_pack.value='0';
}

function set_serial(){
	x=document.items;
	
	if(x.serial_chk.checked)
		x.item_withserialno.value='1';
	else x.item_withserialno.value='0';
}

function set_mplreel(){
	x=document.items;
	
	if(x.mplreel_chk.checked)
		x.item_withmplreel.value='1';
	else x.item_withmplreel.value='0';
}

function set_sel(){
	x=document.items;
	
	if(x.sel_chk.checked)
		x.Item_ModifySellingPrice.value='1';
	else x.Item_ModifySellingPrice.value='0';
}

function set_evaluate(){
	x=document.items;
	
	if(x.evaluate_chk.checked)
		x.EvaluateQtyUnit.value='1';
	else x.EvaluateQtyUnit.value='0';
}


function set_finished(){
	x=document.items;
	
	if(x.finished_chk.checked)
		x.item_semifinished.value='1';
	else x.item_semifinished.value='0';
}

function set_active(){
	x=document.items;
	
	if(x.active_chk.checked)
		x.item_active.value='1';
	else x.item_active.value='0';
}

function aet_none(){
	x=document.items;
	x.nonstock.checked='false';
	x.itemtype.checked='false';
	
	
}

function set_nonstock(){
	x=document.items;
	
	if(x.nonstock.checked)
		x.nonstock_item.value='1';
	else x.nonstock_item.value='0';
}

function Chk_Last(){
	x=document.items;
	
	if(x.last_cost.checked)
		x.lastcost.value='1';
	else x.lastcost.value='0';
	
	x.action='Form_Items.php?vTabFocus=Selling Price';
	x.submit();
}

function ClearPage() {

	x=document.items;
	if (confirm ( "Are you sure you want to Clear Page?"))
	{
		// Fresh GET: no posted item_id / fields / mode survive, so the page loads in its blank state
		window.location.href = 'Form_Items.php';
	}
}


function ClearAll(){
	x=document.items;
	x.txtKeyword.value='';
	x.message.value="";
	x.item_id.value="";
	x.item_code.value="";
	x.family_code.value = "";
	x.item_quantity.value="";
	x.item_barcode.value="";
	x.item_barcode2.value="";
	x.item_barcode3.value="";
	x.supplier_code.value="";
	x.supplier_name.value="";
	if (document.getElementById('supplier_code_display')) document.getElementById('supplier_code_display').value="";
	x.group_code.value="";
	x.group_name.value="";
	if (document.getElementById('group_code_display')) document.getElementById('group_code_display').value="";
	x.subgroup_code.value="";
	x.subgroup_name.value="";
	if (document.getElementById('subgroup_code_display')) document.getElementById('subgroup_code_display').value="";
	x.warehouse_code.value="";
	x.warehouse_desc.value="";
	if (document.getElementById('warehouse_code_display')) document.getElementById('warehouse_code_display').value="";
	//x.item_tax1.value="";
	if (x.item_print) x.item_print.value="";
	x.project_code.value="";
	x.project_name.value="";
	if (document.getElementById('project_code_display')) document.getElementById('project_code_display').value="";
	//x.item_tax2.value="";
	if (x.ttc_include) x.ttc_include.value="";
	x.costcent_code.value="";
	x.costcent_name.value="";
	if (document.getElementById('costcent_code_display')) document.getElementById('costcent_code_display').value="";
	//x.item_tax3.value="";
	//x.item_tax4.value="";
	x.item_active.value="";
	//x.item_tax5.value="";
	x.item_remark.value="";
	x.currency.value="";
	//x.item_tax6.value="";
	x.item_package.value="";
	if (document.getElementById('item_subcategory_name')) document.getElementById('item_subcategory_name').value="";
	if (document.getElementById('item_package_display')) document.getElementById('item_package_display').value="";
	x.item_vat.value="";
	x.item_vattype.value="";
	x.item_description.value="";
	x.item_descriptionf1.value="";
	// x.item_descriptionf2.value="";
	x.item_longdescription.value="";
	x.item_fixedcost.value='';
	x.item_isNotAvailable.value='';
	// x.itemCurrency2.value='';
	
	x.item_codeexport.value="";
	x.item_descriptionexporten.value="";
	x.item_descriptionexportar.value="";
	x.item_descriptionexportfr.value="";
	
	x.cost.value="";
	x.item_unitsales.value="";
	x.item_unitpurchase.value="";
	if (x.item_altunitqty) x.item_altunitqty.value="1";
	x.setcode.value=0;
	x.numbertaxes.value=1;
	if(x.avg1)
	x.avg1.value='';
	if(x.avg2)
	x.avg2.value='';
	if(x.avg3)
	x.avg3.value='';
	
	if(x.FI_SellingPriceInItems.value==1){
		x.transfer.value='';
		x.sellingprice1.value='';
		x.sellingprice2.value='';
		x.sellingprice3.value='';
		x.sellingprice4.value='';
		x.sellingprice5.value='';
		x.sellingprice6.value='';
		x.sellingprice7.value='';
		
		x.sellingprice1base1.value='';
		x.sellingprice2base1.value='';
		x.sellingprice3base1.value='';
		x.sellingprice4base1.value='';
		x.sellingprice5base1.value='';
		x.sellingprice6base1.value='';
		x.sellingprice7base1.value='';

		x.sellingprice1base2.value='';
		x.sellingprice2base2.value='';
		x.sellingprice3base2.value='';
		x.sellingprice4base2.value='';
		x.sellingprice5base2.value='';
		x.sellingprice6base2.value='';
		x.sellingprice7base2.value='';
		
		x.item_businessPt1.value='';
		x.item_businessPt2.value='';
		x.item_businessPt3.value='';
		x.item_businessPt4.value='';
		if(x.item_businessPt5) x.item_businessPt5.value='';
		x.item_businessPt6.value='';
		x.item_businessPt7.value='';
		if(x.currency1) x.currency1.value='';
		if(x.currency2) x.currency2.value='';
		if(x.currency3) x.currency3.value='';
		if(x.currency4) x.currency4.value='';
		if(x.currency5) x.currency5.value='';
		if(x.currency6) x.currency6.value='';
		if(x.currency7) x.currency7.value='';
		
		x.category_code.value='';
		x.category_name.value='';
		if (document.getElementById('category_code_display')) document.getElementById('category_code_display').value='';
		
		
	}
	
	
	x.numbertaxes.value=1;
	x.item_pack.value='';
	x.reverse_production.value='';
	x.item_production.value='';
	if (x.item_promotion) x.item_promotion.value='';
	if (x.Item_showInSalesReport) x.Item_showInSalesReport.value=1;
	x.nonstock_item.value='';
	x.item_weight.value='';
	x.item_netweight.value='';
	x.item_volume.value='';
	x.item_disporder.value='';
	x.item_discountper.value='';
	x.item_color.value='';
	x.item_lastcostprice.value='';
	x.item_sellingprice.value='';
	x.item_minimumprice.value='';
	x.item_minqty.value='';
	x.item_sgan.value = '';
	x.item_maxqty.value='';
	//x.Item_LastDatePurchase.value='';
	x.item_withserialno.value='';
	x.item_withmplreel.value='';
	x.item_country.value='';
	x.item_quality.value='';
	
	if (x.Item_ModifySellingPrice)
		x.Item_ModifySellingPrice.value='';
	
	if (x.EvaluateQtyUnit) x.EvaluateQtyUnit.value='';
	x.mainmode.value='';
	x.actionmode.value='';
	
	x.item_code2.value='';	
	
	if(x.FI_SellingPriceInItems.value==1)
		x.item_code3.value='';
	
	if(x.item_code4)
	x.item_code4.value='';	
	
	if(x.item_pack.value==1)
		x.item_code5.value='';
	
	if(x.item_code6)
	x.item_code6.value='';

	if(x.FI_CostPriceInItems.value==1 && x.item_code7)
		x.item_code7.value='';
		
	if(x.item_code8)	
	x.item_code8.value='';	
	
	if(x.item_code9)
	x.item_code9.value='';	
	if(x.item_desc2)
	x.item_desc2.value='';
	
	if(x.FI_SellingPriceInItems.value==1 && x.item_desc3)
		x.item_desc3.value='';
	
	if(x.item_desc4)	
		x.item_desc4.value='';

		if(x.item_pack.value==1 && x.item_desc5)
			x.item_desc5.value='';
	if(x.item_desc6)		
		x.item_desc6.value='';

		if(x.FI_CostPriceInItems.value==1  && x.item_desc7)
			x.item_desc7.value='';
	if(x.item_desc8)
		x.item_desc8.value='';	
	if(x.item_desc9)	
		x.item_desc9.value='';
	if(x.item_cur2)	
		x.item_cur2.value='';	
	
	if(x.FI_SellingPriceInItems.value==1)
		x.item_cur3.value='';	
	if(x.item_cur4)			
		x.item_cur4.value='';	

		if(x.item_pack.value==1)
			x.item_cur5.value='';

	if(x.item_cur6)			
		x.item_cur6.value='';	
		
		if(x.FI_CostPriceInItems.value==1 && x.item_cur7)
			x.item_cur7.value='';
	if(x.item_cur7)			
		x.item_cur7.value='';		
	
	if(x.item_cur8)				
		x.item_cur8.value='';		
		
	if(x.item_cur9)					
		x.item_cur9.value='';
		
	x.subgroupItemSeq.value='';
	// x.item_gift.value='';
	x.item_businessPoint.value='';
	// x.item_invoiceType.value='';
	x.item_isCatalogue.value='';
	x.item_isFees.value='';
	if (x.itemmobile) x.itemmobile.value='';
	x.itemclass.value='';
	x.Item_withdisc.value='';
	if(x.priceByQty) x.priceByQty.value='';
	
		
	cleardetail();
	cleardetailmanu();
	//cleardetailpack();
	cleardetailrebate();
}

function Additem() {
	//window.open('Form_Item_Type.php','itempicture','addressbar=no,statusbar=0,toolbar=no,location=no,status=0,menubar=no,scrollbars=no,resizable=no,width=320,height=150,top=200,left=350,titlebar=0');
	x = document.items;
	x.mainmode.value='insert';
	x.action='Form_Items.php';
	x.submit();
}

function loadItemEx(){
	 win = window.open('form_exceloads.php?type=items', '_blank');
}



function textCounter(field, countfield, maxlimit) {
	if (field.value.length > maxlimit) // if too long...trim it!
		field.value = field.value.substring(0, maxlimit);
	// otherwise, update 'characters center' counter
	else {
		countfield.value = maxlimit - field.value.length;
	}
}
var itemSequenceGenerationType = '$js_itemSequenceUiType';

function getItemSequenceFieldValue(fieldName) {
    if (!document.items || !document.items[fieldName]) return '';
    return document.items[fieldName].value || '';
}

function itemSequenceRequiredField(type) {
    if (type == 'GROUP') return 'group_code';
    if (type == 'CATEGORY') return 'category_code';
    if (type == 'WAREHOUSE') return 'warehouse_code';
    if (type == 'SUPPLIER') return 'supplier_code';
    if (type == 'BARCODE') return 'item_barcode';
    return '';
}

function itemSequenceRequiredLabel(type) {
    if (type == 'GROUP') return '$js_group_label';
    if (type == 'CATEGORY') return '$js_category';
    if (type == 'WAREHOUSE') return '$js_warehouse';
    if (type == 'SUPPLIER') return '$js_supplier';
    if (type == 'BARCODE') return '$js_Barcode';
    return '';
}

function addItem() {

    var requiredField = itemSequenceRequiredField(itemSequenceGenerationType);
    if (requiredField != '' && getItemSequenceFieldValue(requiredField) == '') {
        alert(itemSequenceRequiredLabel(itemSequenceGenerationType) + ' is required for the selected item sequence.');
        if (document.items[requiredField]) document.items[requiredField].focus();
        return false;
    }

    var xmlhttp;

    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }

    xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
            var response = xmlhttp.responseText || '';
            if (response.indexOf('[BRK]') !== 0) {
                console.error(response);
                alert('$js_itemsgencodefail_label');
                return false;
            }
            var data = response.split("[BRK]");

            var generatedCode = data[1] || '';
            var sequenceNo = data[2] || '';
            var message = data[3] || '';

            if (message != '') {
                alert(message);
                return false;
            }

            if (generatedCode != '') {
                document.items.item_code.value = generatedCode;

                if (document.items.item_sequence) {
                    document.items.item_sequence.value = sequenceNo;
                }

                document.items.item_code.focus();
                document.items.item_code.select();
            }
        }
    }

    var url = "Form_Items_Actions.php?mainmode=AddCode"
        + "&itemcode=" + encodeURIComponent(getItemSequenceFieldValue('item_code'))
        + "&typed_prefix=" + encodeURIComponent(getItemSequenceFieldValue('item_code'))
        + "&group_code=" + encodeURIComponent(getItemSequenceFieldValue('group_code'))
        + "&subgroup_code=" + encodeURIComponent(getItemSequenceFieldValue('subgroup_code'))
        + "&category_code=" + encodeURIComponent(getItemSequenceFieldValue('category_code'))
        + "&warehouse_code=" + encodeURIComponent(getItemSequenceFieldValue('warehouse_code'))
        + "&supplier_code=" + encodeURIComponent(getItemSequenceFieldValue('supplier_code'))
        + "&item_barcode=" + encodeURIComponent(getItemSequenceFieldValue('item_barcode'));

    xmlhttp.open("GET", url, true);
    xmlhttp.send();

    return false;
}


function AddItemCode(){
	
		var xmlhttp = getXMLHttpRequest();	
		if(xmlhttp) {
			
			xmlhttp.onreadystatechange=function()
			{
				if (xmlhttp.readyState==4 && xmlhttp.status==200)
				{
					console.log(xmlhttp.responseText);
					var data = xmlhttp.responseText.split("[BRK]");
					document.items.item_code.value = data[1];
					document.items.last_SubItemSeq.value = data[2];
					document.items.item_subsequence.value = data[3];
							document.items.submit();		 
				}
			}
			
				
			xmlhttp.open("GET","Form_Items_Actions.php?mainmode=AddItemCode&familycode="+document.items.family_code.value);
			xmlhttp.send();
				
		}
	
}


function addFamily(){
	XPos = (screen.availHeight - 560) / 2;
	YPos = (screen.availWidth - 970) / 2;
	window.open('Form_AddFamilyItems.php', 'Add Family', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=no,width=900,height=480,left='+YPos+',top='+XPos);
}
function createStruct(){
	XPos = (screen.availHeight - 760) / 2;
	YPos = (screen.availWidth - 970) / 2;
	window.open('createItemStructure.php', 'Add Family', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=no,width=860,height=580,left='+YPos+',top='+XPos);
}

// function fillAttributes(){
// 	var Attributes = [];
// 	var x = document.items;
// 	 var totalattrs = document.getElementById('attrnumber').value;
// 	for(i=0;i<=totalattrs;i++){ 
// 		// var currentAttrCode = document.getElementById('attrcode['+i+']').value;
// 		var currentAttrVal = document.getElementById('attrval['+i+']').value; 
// 		document.getElementById('Hattrval[' + i + ']').value = currentAttrVal;
// 		// Attributes.push([currentAttrCode,currentAttrVal]);
// 	}
// 	return Attributes;

// }


// function setvalHidden(myindex){
// 	var currentAttrVal = document.getElementById('attrval['+myindex+']').value; 
// 	document.getElementById('Hattrval[' + myindex + ']').value = currentAttrVal;
// }
function SaveChanges(option,Module_AutoItemcode){
	var x=document.items;
	// var vmainAttributes =fillAttributes(); 
	// document.getElementById('mainattrx').value = encodeURIComponent(JSON.stringify(vmainAttributes));
 //alert(option);
	var error = 0;
	
	var qty=x.item_quantity.value;
	var qty1=parseFloat(qty)*1/1;
	
	var fromrange=0, torange=0, rebateper=0;
	if (document.getElementById('rebate_rangefrom')) {
		fromrange = x.rebate_rangefrom.value;
		torange = x.rebate_rangeto.value;
		rebateper = x.rebate_per.value;
	}	
	
	var itemcopy = document.getElementById('itemcopy').value;
	
	
	if(itemcopy == ''){
		var vitemreducer = x.txtitemreducer.value;
		var vitemretarder = x.txtitemretarder.value;
		
		if (!CheckMandatoryFields([
			{$itemsMainMandatoryFieldsJs}
		])) {

			error = 1;
		}

		else if(CheckValue(x.item_code.value)==1){
			error = 1;
			alert('$js_itemscodesigns_label');
			x.item_code.focus();
		}
		else if(CheckValue(x.item_barcode.value)==1){
			error = 1;
			alert('$js_itemsbarcodesigns_label');
			x.item_barcode.focus();
		}
		else if(CheckValue(x.item_barcode2.value)==1){
			error = 1;
			alert('$js_itemsbarcode2signs_label');
			x.item_barcode.focus();
		}
		else if(CheckValue(x.item_barcode3.value)==1){
			error = 1;
			alert('$js_itemsbarcode3signs_label');
			x.item_barcode.focus();
		}

		else if(qty!=qty1 && qty!=""){
			error = 1;
			alert('$js_itemsqtynumeric_label');
			x.item_quantity.focus();
		}

		else if (!CheckMandatoryFields([
			{$itemsOthersMandatoryFieldsJs}
		])) {
	
			error = 1;
		}


		/*else if(tax1!=itemtax1 && tax1!=""){
			alert('Tax 1 Must be A Number !');
			x.item_tax1.focus();
		}
		
		else if(tax2!=itemtax2 && tax2!=""){
			alert('Tax 2 Must be A Number !');
			x.item_tax2.focus();
		}
		
		else if(tax3!=itemtax3 && tax3!=""){
			alert('Tax 3 Must be A Number !');
			x.item_tax3.focus();
		}
		else if(tax4!=itemtax4 && tax4!=""){
			alert('Tax 4 Must be A Number !');
			x.item_tax4.focus();
		}
		
		else if(tax5!=itemtax5 && tax5!=""){
			alert('Tax 5 Must be A Number !');
			x.item_tax5.focus();
		}
		
		else if(tax6!=itemtax6 && tax6!=""){
			alert('Tax 6 Must be A Number !');
			x.item_tax6.focus();
		}
		
		else if(vat!=itemvat1 && vat!=""){
			alert('VAT Must be A Number !');
			x.item_vat.focus();
		}*/
		else if (option==2 && document.getElementById('attribute_code') && !CheckMandatoryFields([
			{ value: x.attribute_code.value, mandatory: $itemsMandAttrCode, el: document.getElementById('attribute_code_display'), label: '$js_itemsAttrCodeMandLabel' },
			{ value: x.attribute_value.value, mandatory: $itemsMandAttrValue, el: x.attribute_value, label: '$js_itemsAttrValueMandLabel' },
			{ value: x.attribute_unit.value, mandatory: $itemsMandAttrUnit, el: x.attribute_unit, label: '$js_itemsAttrUnitMandLabel' }
		])) {
			error = 1;
		}
		else if (option==3 && document.getElementById('manufacture_code') && !CheckMandatoryFields([
			{ value: x.manufacture_code.value, mandatory: $itemsMandManufCode, el: x.manufacture_code, label: '$js_itemsManufCodeMandLabel' },
			{ value: x.manufacture_desc.value, mandatory: $itemsMandManufDesc, el: x.manufacture_desc, label: '$js_itemsManufDescMandLabel' }
		])) {
			error = 1;
		}
		else if (option==5 && document.getElementById('item_packcode') && !CheckMandatoryFields([
			{ value: x.item_packcode.value, mandatory: $itemsMandPackItem, el: document.getElementById('item_packcode_display'), label: '$js_itemsPackItemMandLabel' },
			{ value: x.item_warehousecode.value, mandatory: $itemsMandPackWh, el: document.getElementById('item_warehousecode_display'), label: '$js_itemsPackWhMandLabel' }
		])) {
			error = 1;
		}

		else if (option==6 && document.getElementById('rebate_rangefrom') && !CheckMandatoryFields([
			{ value: x.rebate_rangefrom.value, mandatory: $itemsMandRebateFrom, el: x.rebate_rangefrom, label: '$js_itemsRebateFromMandLabel' },
			{ value: x.rebate_rangeto.value, mandatory: $itemsMandRebateTo, el: x.rebate_rangeto, label: '$js_itemsRebateToMandLabel' },
			{ value: x.rebate_per.value, mandatory: $itemsMandRebatePer, el: x.rebate_per, label: '$js_itemsRebatePerMandLabel' }
		])) {
			error = 1;
		}
		else if(fromrange*1 != fromrange/1 && fromrange!=""){
			error = 1;
			alert('$js_itemsrebatefromnumeric_label');
			x.rebate_rangefrom.focus();
		}
		else if(torange*1 != torange/1 && torange!=""){
			error = 1;
			alert('$js_itemsrebatetonumeric_label');
			x.rebate_rangeto.focus();
		}
		else if(rebateper*1 != rebateper/1 && rebateper!=""){
			error = 1;
			alert('$js_itemsrebatepernumeric_label');
			x.rebate_per.focus();
		}

		disc = x.item_discountper.value;
		if(isNaN(disc)){
			error = 1;
			alert('$js_itemsdiscountnumber_label');
			x.item_discountper.focus();
		}
		else if( disc < 0 || disc > 100){
			error = 1;
			alert('$js_itemsdiscountrange_label');
			x.item_discountper.focus();
		}
// error=0;
		if (error == 0){
		
			if(option==2)	x.actionmode.value='submitattribute';
			if(option==3)	x.actionmode.value='submitmanufacture';
			if(option==4)	x.actionmode.value='copyreceipes';
			if(option==5) 	x.actionmode.value='submitpack';
			if(option==6) 	x.actionmode.value='submitrebate';
			if(option==7) 	x.actionmode.value='submitclientitem';
			if(option==8) 	x.actionmode.value='submitmastercard';
		   
					
			x.checkduplicate.value=1;
			var currency = x.currency.value; 
					var item_id = document.items.item_id.value;
					var item_discountper = document.items.item_discountper.value;
				

					if(x.mainmode.value == "edit"){
						x.action = 'Form_Items.php?item_id='+item_id+'&mainmode=edit&vTabFocus=&HideMenu=&message=&currency='+currency+'&item_discountper='+item_discountper+'&txtitemreducer='+vitemreducer; 
					}
					else{
					
					x.action = 'Form_Items.php?item_id='+item_id+'&mainmode=&vTabFocus=&HideMenu=&message=&currency='+currency+'&item_discountper='+item_discountper+'&txtitemreducer='+vitemreducer; }
			//x.action="Form_Items.php";
			x.submit();
		}
	} else if(itemcopy != ''){
		if(x.item_code.value == ''){
			alert('$js_itemsCodeMandLabel');
			x.item_code.focus();
			return 0;
		} else {
			if(x.Project_FromItems.value == 1){
				if(confirm('$js_itemsconfirmcreateproject_label')) var vproject = 1;
				else  var vproject = 0;
			} else var vproject = 0; 
			// x.action = 'Form_Items_Actions.php?mainmode=CopyItem&vproject='+vproject+'&mainattr='+vmainAttributes;
			x.action = 'Form_Items_Actions.php?mainmode=CopyItem&vproject='+vproject;
			x.submit();
		}		
	}
}

function showtaxes(){
	x=document.items;
	x.numbertaxes.value=x.numtaxes.value;
	x.action="Form_Items.php";
	x.submit();
}


function SetItem(ItemId){
//alert("SetItem" + ItemId);
	document.items.radio.value=0;	
	document.items.item_id.value=ItemId;
	document.items.message.value='';
	document.items.currency.value = '';	
	document.items.category_code.value='';
	document.items.category_name.value='';
	if (document.getElementById('category_code_display')) document.getElementById('category_code_display').value='';
	document.items.actionmode.value='';
	document.items.mainmode.value='editmode';
	var item_id = document.items.item_id.value;
	var item_discountper = document.items.item_discountper.value;
	document.items.action = 'Form_Items.php?item_id='+item_id+'&mainmode=&vTabFocus=&HideMenu=&message=&currency=&item_discountper='+item_discountper;
	document.items.submit();
}
function copyItem(ItemId){
	if(confirm("$js_itemsconfirmaction_label")){
	document.items.radio.value=0;	
	document.items.item_id.value='';
	document.items.message.value='';
	document.items.currency.value = '';	
	document.items.category_code.value='';
	document.items.category_name.value='';
	if (document.getElementById('category_code_display')) document.getElementById('category_code_display').value='';
	document.items.actionmode.value='';
	document.items.mainmode.value='insert';
	document.items.action = 'Form_Items.php?item_id='+ItemId+'&mainmode=&vTabFocus=&HideMenu=&message=&currency=&copy_yes=1';
	document.items.submit();
	}
}
function SetNextPage(startrange,perpage){
	loadItemsTable(startrange,perpage);
}

function SetPrvPage(startrange,perpage){
	loadItemsTable(startrange,perpage);
}

function PagNextPage() {
	var perpage = document.getElementById('perpage').value;
	var startrange = window.itemsStartrange || 0;
	SetNextPage(startrange + parseInt(perpage), perpage);
	return false;
}

function PagPrevPage() {
	var perpage = document.getElementById('perpage').value;
	var startrange = window.itemsStartrange || 0;
	if (startrange < parseInt(perpage)) return false;
	SetPrvPage(startrange - parseInt(perpage), perpage);
	return false;
}

function SearchForSup(){
	loadItemsTable(0, document.getElementById('perpage').value);
}

function ClearKeyword(){
	x = document.items;
	x.txtKeyword.value='';
	if (document.getElementById('chkattr')) {
		document.getElementById('chkattr').checked = false;
		document.getElementById('chkattr').value = 0;
	}
	if (document.getElementById('chkqty0')) {
		document.getElementById('chkqty0').checked = false;
		document.getElementById('chkqty0').value = 0;
	}
	loadItemsTable(0, document.getElementById('perpage').value);
}

function liveFilterRows(keyword){
	if (window.itemsSearchTimer) {
		clearTimeout(window.itemsSearchTimer);
	}
	updateItemsUrl(0, document.getElementById('perpage').value);
	window.itemsSearchTimer = setTimeout(function(){
		loadItemsTable(0, document.getElementById('perpage').value);
	}, 120);
}




function submitenter(myfield,e){
var keycode;
if (window.event) keycode = window.event.keyCode;
else if (e) keycode = e.which;
else return true;

if (keycode == 13)
   {
   	loadItemsTable(0, document.getElementById('perpage').value);
  
   return false;
   }
else
   return true;
}

function confirm_delete(Code) {

				
	if (confirm ( "Are you sure you want to Delete this Record " + "?")) {
		
		document.items.mainmode.value='delete';	
		
		document.items.action='Form_Items_Actions.php?itemid='+Code;
		document.items.submit();
	}
					
}

function openWhQty(code){
	x = document.items;
	window.open("List_QtyInWareHouse.php?itemCode="+code,'QtyInWarehouse','screenX=0,screenY=0,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=450,top=100,left=0');
}

function set_limit(){

	perpage=document.items.perpage.value;
	loadItemsTable(0,perpage);
}
function setCheckAtrr(){
	if(document.getElementById("chkattr").checked)
		document.getElementById("chkattr").value=1;
	else document.getElementById("chkattr").value=0;
	loadItemsTable(0, document.getElementById('perpage').value);
}
function setCheckqty()
{
		if(document.getElementById("chkqty0").checked)
		document.getElementById("chkqty0").value=1;
	else document.getElementById("chkqty0").value=0;
	loadItemsTable(0, document.getElementById('perpage').value);
}

function updateItemsPager(totalrows, startrange, perpage, disablePrev, disableNext){
	window.itemsStartrange = parseInt(startrange) || 0;
	window.itemsPerpage = parseInt(perpage) || 0;
	var totalLabel = document.getElementById('items-total-count');
	if (totalLabel) totalLabel.innerHTML = totalrows;
	var prev = document.querySelector('.js-pag-prev');
	var next = document.querySelector('.js-pag-next');
	if (prev) { prev.disabled = disablePrev; prev.classList.toggle('is-disabled', disablePrev); }
	if (next) { next.disabled = disableNext; next.classList.toggle('is-disabled', disableNext); }
}

function updateItemsUrl(startrange, perpage){
	if (!history.replaceState) return;
	var keyword = document.items.txtKeyword ? document.items.txtKeyword.value : '';
	var chkqty0 = document.getElementById('chkqty0') ? document.getElementById('chkqty0').value : '';
	var chkattr = document.getElementById('chkattr') ? document.getElementById('chkattr').value : '';
	history.replaceState(null, '', 'Form_Items.php?startrange=' + encodeURIComponent(startrange) + '&perpage=' + encodeURIComponent(perpage) + '&txtKeyword=' + encodeURIComponent(keyword) + '&chkqty0=' + encodeURIComponent(chkqty0) + '&chkattr=' + encodeURIComponent(chkattr));
}

function loadItemsTable(startrange, perpage){
	var keyword = document.items.txtKeyword ? document.items.txtKeyword.value : '';
	var chkqty0 = document.getElementById('chkqty0') ? document.getElementById('chkqty0').value : '';
	var chkattr = document.getElementById('chkattr') ? document.getElementById('chkattr').value : '';
	updateItemsUrl(startrange, perpage);
	if (window.itemsListXhr && window.itemsListXhr.readyState != 4) {
		window.itemsListXhr.abort();
	}
	var xhr = new XMLHttpRequest();
	window.itemsListXhr = xhr;
	var url = 'Form_Items.php?ajax=items_list'
		+ '&startrange=' + encodeURIComponent(startrange)
		+ '&perpage=' + encodeURIComponent(perpage)
		+ '&txtKeyword=' + encodeURIComponent(keyword)
		+ '&chkqty0=' + encodeURIComponent(chkqty0)
		+ '&chkattr=' + encodeURIComponent(chkattr);
	xhr.onreadystatechange = function(){
		if (xhr.readyState == 4 && xhr.status == 200) {
			var data = JSON.parse(xhr.responseText);
			var container = document.getElementById('items-list-container');
			if (container) {
				container.outerHTML = data.html;
			}
			updateItemsPager(data.totalrows, data.startrange, data.perpage, data.disablePrev, data.disableNext);
		}
	};
	xhr.open('GET', url, true);
	xhr.send();
}

window.itemsStartrange = $startrange;
window.itemsPerpage = $perpage;
function refreshItemsFlagSelects(root) {
	if (typeof jQuery === 'undefined' || !jQuery.fn.select2) return;
	var flagRoot = root ? jQuery(root) : jQuery(document);
	var flagSelects = flagRoot.is('select.flag-select') ? flagRoot : flagRoot.find('select.flag-select');
	function formatItemsFlagCurrency(opt) {
		if (!opt || !opt.element) return opt ? opt.text : '';
		var country = opt.element.getAttribute('data-country');
		if (!country || !/^[a-zA-Z]{2}$/.test(country)) return opt.text;
		return jQuery('<span class="currency-option-with-flag"><span class="fi fi-' + country.toLowerCase() + '"></span><span>' + opt.text + '</span></span>');
	}
	flagSelects.each(function () {
		var flagSelect = jQuery(this);
		if (flagSelect.hasClass('select2-hidden-accessible')) return;
		flagSelect.select2({
			templateResult: formatItemsFlagCurrency,
			templateSelection: formatItemsFlagCurrency,
			minimumResultsForSearch: Infinity,
			width: '100%',
			dropdownParent: jQuery(document.body)
		});
	});
}
document.addEventListener('DOMContentLoaded', function(){
	updateItemsPager($totalrows, $startrange, $perpage, $disablePrevJs, $disableNextJs);
	if (typeof refreshFlagSelects === 'function') {
		refreshFlagSelects(document);
	}
	refreshItemsFlagSelects(document);
});

 
// ---- Classification tab (same table as the attributes, ItemParam_Type = CLASSIFICATION) ----
function showlistclassification(){
	window.open('List_ItemParam.php?str=6&type=CLASSIFICATION','paramwindow','width=1150,height=800,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function UpdateDetailClassification(ItemDt_ID){
	x = document.items;
	x.ItemDt_ID.value=ItemDt_ID;
	x.actionmode.value='refresh';
	x.action='Form_Items.php?vTabFocus=Classification';
	x.submit();
}

function DeleteDetailClassification(ItemDt_ID){
	if (confirm ( "Are you sure you want to Delete record?"))
	{
		document.items.ItemDt_ID.value = ItemDt_ID;
		document.items.classification_tab_active.value = '1';
		document.items.actionmode.value = 'deleteattribute';
		document.items.action="Form_Items_Actions.php";
		document.items.submit();
	}
}

// the classification rows are saved by the same code as the attribute rows: the entry row is copied into the attribute fields first
function SaveClassification(){
	x = document.items;
	if (!x.attribute_code) return false;
	x.attribute_code.value = x.classification_code.value;
	if (x.attribute_desc) x.attribute_desc.value = x.classification_desc.value;
	if (x.attribute_value && x.classification_value) x.attribute_value.value = x.classification_value.value;
	if (x.attribute_unit && x.classification_unit) x.attribute_unit.value = x.classification_unit.value;
	x.classification_tab_active.value = '1';
	SaveChanges(2);
}

function cleardetailclassification(){
	x = document.items;
	if(x.classification_code) x.classification_code.value='';
	if(x.classification_desc) x.classification_desc.value='';
	if(x.classification_value) x.classification_value.value='';
	if(x.classification_unit) x.classification_unit.value='';
	if(document.getElementById('classification_code_display')) document.getElementById('classification_code_display').value='';
	x.ItemDt_ID.value='';
	x.actionmode.value='';
	x.action='Form_Items.php?vTabFocus=Classification';
	x.submit();
}
function UpdateDetail(ItemDt_ID){
	 x = document.items;
	 x.ItemDt_ID.value=ItemDt_ID;
	x.actionmode.value='refresh';
	x.action='Form_Items.php?vTabFocus=Attributes';
	x.submit();
}	

function DeleteDetail(ItemDt_ID){

	if (confirm ( "Are you sure you want to Delete record?"))
	{
		
		document.items.ItemDt_ID.value = ItemDt_ID;
		document.items.actionmode.value = 'deleteattribute';
		
		document.items.action="Form_Items_Actions.php";
		document.items.submit();
	}	
}

function UpdateDetailRebate(rebate_id){
	x = document.items;
	x.rebate_id.value=rebate_id;
	x.actionmode.value='refresh';
	x.action='Form_Items.php?vTabFocus=Item Rebate';
	x.submit();
}

function DeleteDetailRebate(rebate_id){

	if (confirm ( "Are you sure you want to Delete record?"))
	{
		
		document.items.rebate_id.value = rebate_id;
		document.items.actionmode.value = 'deleterebate';
		
		document.items.action="Form_Items_Actions.php";
		document.items.submit();
	}	
}

function UpdateDetailPack(Itempackid,Itempackdt,Itempackwarehouse){
	 x = document.items;
	 x.Itempackid.value=Itempackid;
	 x.Itempackdt.value=Itempackdt;
	 x.Itempackwarehouse.value=Itempackwarehouse;
	x.actionmode.value='refresh';
	x.action='Form_Items.php?vTabFocus=Pack';
	x.submit();
}	


function DeleteDetailPack(Itempackid,Itempackdt,Itempackwarehouse){
	 x = document.items;
	if (confirm ( "Are you sure you want to Delete record?"))
	{
		
		x.Itempackid.value=Itempackid;
		x.Itempackdt.value=Itempackdt;
		x.Itempackwarehouse.value=Itempackwarehouse;
		document.items.actionmode.value = 'deletepack';
		
		document.items.action="Form_Items_Actions.php";
		document.items.submit();
	}	
}

function CreateCustomeBarcode1(barcode){
	var x = document.items;
	var item_barcode = document.getElementById('item_barcode'+barcode).value;
	var item_code = x.item_code.value;
	if(item_code == ""){
		alert("$js_itemschooseitemfirst_label");
	}
	else
	if(item_barcode == ""){
		alert("$js_itemsaddbarcodefirst_label");
	}
	else{
		var str = "GenerateBarcode1ProjCost.php?item_code="+item_code+"&item_barcode="+item_barcode+"&barcode="+barcode;
		window.open(str,'itembarcode1','screenX=0,screenY=0,status=no,menubar=no,scrollbars=yes,resizable=yes,width=775,height=450,top=100,left=0');
	}
}


function SetDeduction(){
	if(document.items.deductionper.checked)
	   document.items.deduction_per.value='1';
	else
	document.items.deduction_per.value= '0';
}

function UpdateDetailManufacture(manufcode){
	 x = document.items;
	 x.manufacture_code.value=manufcode;
	x.actionmode.value='refresh';
	x.action='Form_Items.php?vTabFocus=Manufactured Code';
	x.submit();
}	

function DeleteDetailManufacture(manufcode){

	if (confirm ( "Are you sure you want to Delete record?"))
	{
		
		document.items.manufacture_code.value = manufcode;
		document.items.actionmode.value = 'deletemanufacture';
		
		document.items.action="Form_Items_Actions.php";
		document.items.submit();
	}	
}



function cleardetail(){
	 x = document.items;
if(x.attribute_code)
	x.attribute_code.value='';
if(x.attribute_value)
	x.attribute_value.value='';
if(x.attribute_unit)
	x.attribute_unit.value='';

if(x.attribute_desc)
	x.attribute_desc.value='';

if(document.getElementById('attribute_code_display'))
	document.getElementById('attribute_code_display').value='';
	
	
	x.ItemDt_ID.value='';
	x.actionmode.value='';
	x.submit();	
}

function cleardetailmanu(){
	 x = document.items;
if(x.manufacture_code)
	x.manufacture_code.value='';
	
if(x.manufacture_desc)
	x.manufacture_desc.value='';

	x.actionmode.value='';
	x.submit();	
}

function cleardetailpack(){
	 x = document.items;

	x.item_warehousecode.value='';
	x.item_warehousedesc.value='';
	if (document.getElementById('item_warehousecode_display')) document.getElementById('item_warehousecode_display').value='';
	x.item_packqty.value='';
	x.item_packcost.value='';
	x.item_stage.value='';
	x.iscalculated.value='';
	x.deduction_per.value='';
	x.deduction_amount.vaalue='';
	x.item_packbarcode.value='';
	x.item_packfromdate.value='';
	x.item_packtodate.value='';
	x.item_promoqty.value='';
	x.item_packcode.value='';
	x.item_packdesc.value='';
	if (document.getElementById('item_packcode_display')) document.getElementById('item_packcode_display').value='';
	x.Itempackdt.value='';
	x.Itempackwarehouse.value='';
	x.Itempackid.value='';
	x.item_packgroupcode.value='';
	x.item_packgroupname.value='';
	if (document.getElementById('item_packgroupcode_display')) document.getElementById('item_packgroupcode_display').value='';


	x.actionmode.value='';
	x.submit();	
}

function UpdateDetailMastercard(id){
	x = document.items;
	x.items_mastercard_id.value=id;
	x.actionmode.value='refresh';
	x.action='Form_Items.php?vTabFocus=Item MasterCard';
	x.submit();
}

function DeleteDetailMastercard(id){
	if (confirm ( "Are you sure you want to Delete record?"))
	{
		document.items.items_mastercard_id.value = id;
		document.items.actionmode.value = 'deletemastercard';
		document.items.action="Form_Items_Actions.php";
		document.items.submit();
	}
}

function cleardetailmastercard(){
	x = document.items;
	if(x.itemmastercardtab_extlength) x.itemmastercardtab_extlength.value='';
	if(x.itemmastercardtab_extwidth) x.itemmastercardtab_extwidth.value='';
	if(x.itemmastercardtab_extheight) x.itemmastercardtab_extheight.value='';
	if(x.itemmastercardtab_quality) x.itemmastercardtab_quality.value='';
	if(x.items_mastercard_id) x.items_mastercard_id.value='';
	x.actionmode.value='';
	x.submit();
}

function cleardetailrebate(){
	 x = document.items;
if(x.rebate_rangefrom)
	x.rebate_rangefrom.value='';
if(x.rebate_rangeto)	
	x.rebate_rangeto.value='';
	
if(x.rebate_per)	
	x.rebate_per.value='';
	
if(x.rebate_id)	
	x.rebate_id.value='';
	
	
	x.actionmode.value='';
	x.submit();	
}


function Setprices(index){
	var x = document.items;
	var base1=x.base1.value;
	var base2=x.base2.value;
	var cur=x.currency.value;
	
	if (index == 10) {
		index = 1;
		document.items["sellingprice"+index].value = document.items["item_sellingprice"].value;	
		Setprices(1);
	}
	if (index == 7 && x.itemCurrency2.value != ''){
		if (window.XMLHttpRequest)
		  {// code for IE7+, Firefox, Chrome, Opera, Safari
		  xmlhttp=new XMLHttpRequest();
		  }
		else
		  {// code for IE6, IE5
		  xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
		  }
		xmlhttp.onreadystatechange=function()
		  {
		  if (xmlhttp.readyState==4 && xmlhttp.status==200)
			{
						{ 	var data = xmlhttp.responseText.split("[BRK]");
							x.sellingprice7base1.value = parseFloat(data[1]);					
							x.sellingprice7base2.value = parseFloat(data[2]);					
						}
				}
		  }

		xmlhttp.open("GET","Form_Items_Actions.php?actionmode=convertprices&price="+x.sellingprice7.value+"&itemCurrency2="+x.itemCurrency2.value,true);
		xmlhttp.send();
	}
	else {
	if(base1==cur){
		var amount1=document.items["sellingprice"+index].value;
		document.items["sellingprice"+index+"base1"].value=amount1;
	}	

	if(base2==cur){
		var amount2=document.items["sellingprice"+index].value;
		document.items["sellingprice"+index+"base2"].value=amount2;
	}	

	var dec1=x.DecimalBase1.value;
	var dec2=x.DecimalBase2.value;
	
	dec1=parseInt(dec1);
	dec2=parseInt(dec2);
	
	var amount=document.items["sellingprice"+index].value;
	amount=parseFloat(amount);
	
	var rate=x.rate_dt.value;
	rate=parseFloat(rate);
	
	var rate1=x.rate_dt1.value;
	rate1=parseFloat(rate1);
	
	var rate2=x.rate_dt2.value;
	rate2=parseFloat(rate2);
	
	if (amount>=0) {
	
		var amount1=Math.round(((amount*rate)/rate1)*Math.pow(10,dec1))/Math.pow(10,dec1);
		amount1=parseFloat(amount1);
		document.items["sellingprice"+index+"base1"].value=amount1;
			
		var amount2=Math.round(((amount*rate)/rate2)*Math.pow(10,dec2))/Math.pow(10,dec2);
		amount2=parseFloat(amount2);
		//alert(amount2);
		document.items["sellingprice"+index+"base2"].value=amount2;
	}	

	}

	}

function Setpricesbase(index,index2){

	x = document.items;
	var base1=x.base1.value;
	var base2=x.base2.value;
	var cur=x.currency.value;
	
	if(index==1){
		if(base1==cur){
		var amount1=document.items["sellingprice"+index2+"base1"].value;
		document.items["sellingprice"+index2].value=amount1;
		}		
	}
	else if(index==2){
		if(base2==cur){
		var amount2=document.items["sellingprice"+index2+"base2"].value;
		document.items["sellingprice"+index2].value=amount2;
		}		
	}
}

function ConvertSellingPrice(Currency, priceField, base1Field, base2Field){
	var priceInput = document.items[priceField];
	if (!Currency || !priceInput) return;
	var price = priceInput.value || 0;
	var xmlhttp;
	if (window.XMLHttpRequest) {
		xmlhttp = new XMLHttpRequest();
	} else {
		xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
	}
	xmlhttp.onreadystatechange = function(){
		if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
			var data = xmlhttp.responseText.split("[BRK]");
			if (document.items[base1Field] && data[1] !== undefined) {
				document.items[base1Field].value = parseFloat(data[1]);
			}
			if (document.items[base2Field] && data[2] !== undefined) {
				document.items[base2Field].value = parseFloat(data[2]);
			}
		}
	};
	xmlhttp.open("GET","Form_Items_Actions.php?mainmode=convertSellingPrice&currency_code="+encodeURIComponent(Currency)+"&price="+encodeURIComponent(price),true);
	xmlhttp.send();
}

function Refreshpage(){
	
x = document.items;
x.submit();
}

function loadCopyItemType(code) {
    var select = document.getElementById('itemtype');
    if (!select || select.disabled) return;
    var initialValue = select.value;
    var request = new XMLHttpRequest();
    request.open('GET', 'Form_Items_Actions.php?mainmode=getitemtype&itemcopy=' + encodeURIComponent(code), true);
    request.onreadystatechange = function () {
        if (request.readyState !== 4 || request.status !== 200) return;
        var source = document.getElementById('itemcopy');
        if (!source || source.value !== code || select.disabled || select.value !== initialValue) return;
        var result;
        try { result = JSON.parse(request.responseText); } catch (e) { return; }
        if (!result || result.ok !== true) return;
        var type = String(result.type || '').toUpperCase();
        select.value = '';
        for (var i = 0; i < select.options.length; i++) {
            if (String(select.options[i].value).toUpperCase() === type) {
                select.selectedIndex = i;
                break;
            }
        }
    };
    request.send(null);
}

function Refreshpage2(value){
    var x = document.items;
    x.radio.value = 1;
    x.action = 'Form_Items.php?vTabFocus=Others';
    x.submit();
}

function setCostPriceCurrency(choice){
	x = document.items;
	x.action = 'Form_Items.php?item_id=' + x.item_id.value + '&mainmode=edit&vTabFocus=Cost Price&costpricecurrency=' + choice;
	x.submit();
}




function CopyRecepies(){
	x = document.items;

	x.actionmode.value='copyreceipes';
	x.submit();
}

function setMirrorValue(names, val){
	var x = document.items;
	for (var i = 0; i < names.length; i++) {
		var els = x.querySelectorAll ? x.querySelectorAll("[name='" + names[i] + "']") : [];
		for (var j = 0; j < els.length; j++) els[j].value = val;
	}
}
function Changecode(){
	x = document.items;
	// Mirror tabs are optional; set only the ones present
	setMirrorValue(['item_code2','item_code3','item_code4','item_code5','item_code6','item_code7','item_code8','item_code9'], x.item_code.value);
}
function Changebarcode2(){
	var src = document.getElementById('item_barcode2');
	if (src) setMirrorValue(['item_barcode2_mirror'], src.value);
}
function Changedesc(){
	x = document.items;
	// Mirror tabs are optional; set only the ones present
	setMirrorValue(['item_desc2','item_desc3','item_desc4','item_desc5','item_desc6','item_desc7','item_desc8','item_desc9'], x.item_description.value);
}

function Changecur(){
	var x = document.items; 
	x.item_cur2.value=x.currency.value;	
	
	if(x.FI_SellingPriceInItems.value==1)
		x.item_cur3.value=x.currency.value;	
		
	if(x.item_cur4)
	x.item_cur4.value=x.currency.value;	

	if(x.item_pack.value==1)
		x.item_cur5.value=x.currency.value;
	
	if(x.item_cur6)
	x.item_cur6.value=x.currency.value;	
	
	if(x.FI_CostPriceInItems.value==1 && x.item_cur7)
		x.item_cur7.value=x.currency.value;
		
	if(x.item_cur7)
		x.item_cur7.value=x.currency.value;		
	if(x.item_cur8)	
	x.item_cur8.value=x.currency.value;		
	
	if(x.item_cur9)	
	x.item_cur9.value=x.currency.value;	
	
	x.selected.value=1;	
	var currency = x.currency.value; 
	var item_id = document.items.item_id.value;
	var item_discountper = document.items.item_discountper.value;
	
	x.action = 'Form_Items.php?item_id='+item_id+'&mainmode=&vTabFocus=&HideMenu=&message=&currency='+currency+'&item_discountper='+item_discountper;
	x.submit();
}

function generatebarcode2(){
	x = document.items;
	
	x.actionmode.value='generatebarcode2';
	x.action='Form_Items_Actions.php';
	x.submit();
	
}

function generatetextfile(Pindex){
	x = document.items;
	x.actionmode.value='generatetextfile';
	x.barcodeindex.value=Pindex;
	SaveChanges('1');
}

function CheckValue(val) {
	var str = new Array('\'','"','#','&');
	var result = 0;
	
	for(i=0;i<str.length;i++){
		if(val.indexOf(str[i]) > -1) result = 1;
	}

	return result;
}

function CheckDuplicateItem(e) {
	x = document.items;
	var intKey = (window.Event) ? e.which : e.keyCode;
	
	if (intKey != 13) { //enter key
		return false;
    }
	
	var xmlhttp = getXMLHttpRequest();	
	var getdate = new Date();  //Used to prevent caching during ajax call
	
	var item_id   = document.items.item_id.value;
	var item_code = document.items.item_code.value;
	
	
	var xmlhttp = getXMLHttpRequest();	
	xmlhttp.onreadystatechange=function()
	{
		if (xmlhttp.readyState==4 && xmlhttp.status==200)
		{
			var data = $.parseJSON(xmlhttp.responseText);
			var msg = data[0].message;

			if (msg) {
				alert(decodeURIComponent(msg));
			}
		}
	}
	   
	xmlhttp.open("GET","Form_Items_Actions.php?mainmode=checkduplicate&item_id="+item_id+"&item_code="+item_code);
	xmlhttp.send();
		
}
	
function ExportExcel() {
	if(confirm("$js_itemsconfirmaction_label")){
	var str = '';
	str = 'Form_ItemsExcel.php';
	window.open(str);
	}
}

function StatementOfItems(minDate, item_code){
	if(minDate == '//') minDate = '01/01/1997';
	var today = new Date();
	var dd = today.getDate();
	var mm = today.getMonth() + 1; //January is 0
	var yyyy = today.getFullYear();
	if(dd < 10) {
   		dd = '0' + dd;
	}
	if(mm < 10) {
	    mm = '0' + mm;
	}
	today = dd + '/' + mm + '/' + yyyy;
	x = document.items;
	window.open("Rep_StatementofItems.php?fromdate=" + minDate + "&todate=" + today + "&fromitem=" + item_code + "&fromheatno=&toheatno=&toitem=" + item_code + "&fromwarehouse=&fromgroup=&togroup=&fromsubgroup=&tosubgroup=&fromcategory=&tocategory=&fromtranswh=&totranswh=&fromproject=&toproject=&fromcostcent=&tocostcent=&prtcost=" + x.FI_CostPriceInItems.value + "&updmeancost=0&searchserial=0&TransPI=1&TransPR=1&TransSI=1&TransSR=1&TransTR=1&TransPD=1&TransAD=1&curr=USD&vShowProject=$module_project&vShowCostcenter=$module_costcent&vShowHeatno=1&showserials=0&towarehouse=&TransPRT=1&fromedate=&toedate=&edatechk=0&showTransValue=0&frombatchno=&tobatchno=&showbatch=0", "_blank");
}

function ViewHistory () {
	var x = document.items
	
	if(x.item_code)
		var item_code = x.item_code.value;
	
	var history=1;
	window.open('Form_SellingPrice.php?item_code='+item_code+'&history='+history);
}

function checkSeq(){
	var str = document.getElementById("item_subsequence").value;
	//var s = str.match(/^[#]/ig);
	//alert(s);
	
}

function showItemList(){ 
	var scrWidth = screen.width;
	var scrHeight = screen.height;
	var left = (scrWidth / 2)-(scrWidth * 0.70/2);
	var top = (scrHeight / 2)-(scrHeight * 0.70/2);
	window.open('List_SorItems.php?frm=34&index=0&ItemType=All','List_SorItems','width='+ (scrWidth * 0.70) +',height='+ (scrHeight * 0.70) +',top='+ top +',left='+ left +',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function submitCostcentPrice(costcenterprice_id){
	if(costcenterprice_id == '')
		var actionmode='insertcostcentprice';
	else var actionmode='updatecostcentprice';
	
	if(document.items.costcent_codep.value==''){
		alert("$js_itemscostcenterempty_label");
		document.items.costcent_codep.focus();
		return 0;
	} else if(document.items.min_price.value==''){
		alert("$js_itemspriceempty_label");
		document.items.costcent_codep.focus();
		return 0;
	} else {
		var xmlhttp = getXMLHttpRequest();	
		if(xmlhttp) {
					
			xmlhttp.onreadystatechange=function()
			{
				if (xmlhttp.readyState==4 && xmlhttp.status==200)
				{
					var data = xmlhttp.responseText.split("[BRK]");
					document.getElementById('costcentprice').innerHTML='';
					document.getElementById('costcentprice').innerHTML=data[1];	
					document.getElementById('costcentprice2').innerHTML='';
					document.getElementById('costcentprice2').innerHTML=data[2];								
					
				}
			}
			
			var costcent_codep = document.items.costcent_codep.value;
			var min_price = document.items.min_price.value;
			var item_code = document.items.item_code.value;
			xmlhttp.open("GET","Form_Items_Actions.php?actionmode="+actionmode+"&costcenterprice_id="+costcenterprice_id+"&item_code="+item_code+"&costcent_codep="+costcent_codep+"&min_price="+min_price);
			xmlhttp.send();
			
		}
	}
}

function UpdateCostcentPrice(costcenterprice_id){
	var xmlhttp = getXMLHttpRequest();	
		if(xmlhttp) {
					
			xmlhttp.onreadystatechange=function()
			{
				if (xmlhttp.readyState==4 && xmlhttp.status==200)
				{
					var data = xmlhttp.responseText.split("[BRK]");
					document.getElementById('costcentprice').innerHTML='';
					document.getElementById('costcentprice').innerHTML=data[1];	
					document.getElementById('costcentprice2').innerHTML='';
					document.getElementById('costcentprice2').innerHTML=data[2];	
												
					
				}
			}
			
			var costcent_codep = document.items.costcent_codep.value;
			var min_price = document.items.min_price.value;
			var item_code = document.items.item_code.value;
			xmlhttp.open("GET","Form_Items_Actions.php?actionmode=getItemCostcenterPrice&item_code="+item_code+"&costcenterprice_id="+costcenterprice_id);
			xmlhttp.send();
		}
}
function DeleteCostcentPrice(costcenterprice_id){
	var xmlhttp = getXMLHttpRequest();	
		if(xmlhttp) {
					
			xmlhttp.onreadystatechange=function()
			{
				if (xmlhttp.readyState==4 && xmlhttp.status==200)
				{
					var data = xmlhttp.responseText.split("[BRK]");
					document.getElementById('costcentprice').innerHTML='';
					document.getElementById('costcentprice').innerHTML=data[1];	
					document.getElementById('costcentprice2').innerHTML='';
					document.getElementById('costcentprice2').innerHTML=data[2];	
												
					
				}
			}
			
			var costcent_codep = document.items.costcent_codep.value;
			var min_price = document.items.min_price.value;
			var item_code = document.items.item_code.value;
			xmlhttp.open("GET","Form_Items_Actions.php?actionmode=deleteItemCostcenterPrice&item_code="+item_code+"&costcenterprice_id="+costcenterprice_id);
			xmlhttp.send();
		}
	
}

function SaveOpt(opt_id){
	var item_code 	= document.items.item_code.value;
	var optQty 		= document.getElementById('opt_itemqty').value;
	var optCode 	= document.getElementById('opt_itemcode').value;
	
	if (optCode == ''){
		alert("$js_itemsselectcodefirst_label");
		return 0;
	} else {
		if (window.XMLHttpRequest)
	  {// code for IE7+, Firefox, Chrome, Opera, Safari
		xmlhttp=new XMLHttpRequest();
	  }
		else
	  {// code for IE6, IE5
		xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
	  }
		xmlhttp.onreadystatechange=function()
	  {
	  if (xmlhttp.readyState==4 && xmlhttp.status==200)
		{
			var data = xmlhttp.responseText.split("[BRK]");
			if (data[1] != ''){
				alert(data[1]);
			} else {
				document.getElementById('opt').innerHTML=data[2];
			}
		
		}
	  }

			
				
		xmlhttp.open("GET","Form_Items_Actions.php?actionmode=saveOpt&opt_id="+opt_id+"&ItemCode="+item_code+"&optCode="+optCode+"&optQty="+optQty);
		xmlhttp.send();	
	}
	
}

function UpdateOpt(opt_id){
	var item_code 	= document.items.item_code.value;
	if (window.XMLHttpRequest)
	  {// code for IE7+, Firefox, Chrome, Opera, Safari
		xmlhttp=new XMLHttpRequest();
	  }
		else
	  {// code for IE6, IE5
		xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
	  }
		xmlhttp.onreadystatechange=function()
	  {
	  if (xmlhttp.readyState==4 && xmlhttp.status==200)
		{
			var data = xmlhttp.responseText.split("[BRK]");
			document.getElementById('opt').innerHTML=data[1];
					
		}
	  }

		xmlhttp.open("GET","Form_Items_Actions.php?actionmode=getOpt&opt_id="+opt_id+"&ItemCode="+item_code);
		xmlhttp.send();	
}

function DeleteOpt(opt_id){
	var item_code 	= document.items.item_code.value;
	if (window.XMLHttpRequest)
	  {// code for IE7+, Firefox, Chrome, Opera, Safari
		xmlhttp=new XMLHttpRequest();
	  }
		else
	  {// code for IE6, IE5
		xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
	  }
		xmlhttp.onreadystatechange=function()
	  {
	  if (xmlhttp.readyState==4 && xmlhttp.status==200)
		{
			var data = xmlhttp.responseText.split("[BRK]");
			if (data[1] != ''){
				alert(data[1]);
			} else {
				document.getElementById('opt').innerHTML=data[2];
			}
					
		}
	  }

		xmlhttp.open("GET","Form_Items_Actions.php?actionmode=deleteOpt&opt_id="+opt_id+"&ItemCode="+item_code);
		xmlhttp.send();	
}

function subgroup_itemCode(){
	var subgroup_code 	= document.items.subgroup_code.value;
	var item_code 	= document.items.item_code.value;
	if (item_code == '') {
	if (window.XMLHttpRequest)
	  {// code for IE7+, Firefox, Chrome, Opera, Safari
		xmlhttp=new XMLHttpRequest();
	  }
		else
	  {// code for IE6, IE5
		xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
	  }
		xmlhttp.onreadystatechange=function()
	  {
	  if (xmlhttp.readyState==4 && xmlhttp.status==200)
		{
			var data = xmlhttp.responseText.split("[BRK]");
			if (data[1] != ''){
				alert(data[1]);
			} else {
				if (data[2] != '') document.items.item_code.value = data[2];
				if (data[3] != '') document.items.subgroupItemSeq.value = data[3];
			}
					
		}
	  }

		xmlhttp.open("GET","Form_Items_Actions.php?actionmode=subGroupItemCode&subgroup_code="+subgroup_code+"&item_code="+item_code);
		xmlhttp.send();	
	}
}



function setBP(dec){
	let item_businessPoint = document.getElementById('item_businessPoint').value;
	if(item_businessPoint == '') item_businessPoint = 0;
	item_businessPoint = parseFloat(item_businessPoint);
	let item_vat = parseFloat(document.items.item_vat.value);
	if(item_businessPoint != 0){
		for(i=1;i<=6;i++){
			let sellingprice = document.getElementById('sellingprice'+i).value;
			if(sellingprice == '') sellingprice = 0;
			sellingprice = parseFloat(sellingprice);
			if(item_vat != 0)
				sellingprice = (sellingprice/(1+item_vat/100)).toFixed(dec) ;
			
			if(sellingprice != 0)
				document.getElementById('item_businessPt'+i).value = (sellingprice/item_businessPoint).toFixed(0);;
		}
	}
} 

function setChkd(vId){
	if(document.getElementById(vId).checked)
		document.getElementById(vId).value = 1;
	else 
		document.getElementById(vId).value = 0;
}


function SetpricesQty(index){
	var x = document.items;
	var base1=x.base1.value;
	var base2=x.base2.value;
	var cur=x.currency.value;
	
		
	if(base1==cur){
		var amount1=document.getElementById('qtyprice'+index).value;
		document.getElementById('qtyprice1b'+index).value=amount1;
	}	

	if(base2==cur){
		var amount2=document.getElementById('qtyprice'+index).value;
		document.getElementById('qtyprice2b'+index).value=amount2;
	}	

	var dec1=x.DecimalBase1.value;
	var dec2=x.DecimalBase2.value;
	
	dec1=parseInt(dec1);
	dec2=parseInt(dec2);
	
	var amount=document.getElementById('qtyprice'+index).value;
	amount=parseFloat(amount);
	
	var rate=x.rate_dt.value;
	rate=parseFloat(rate);
	
	var rate1=x.rate_dt1.value;
	rate1=parseFloat(rate1);
	
	var rate2=x.rate_dt2.value;
	rate2=parseFloat(rate2);
	
	if (amount>=0) {
	
		var amount1=Math.round(((amount*rate)/rate1)*Math.pow(10,dec1))/Math.pow(10,dec1);
		amount1=parseFloat(amount1);
		document.getElementById('qtyprice1b'+index).value=amount1;
			
		var amount2=Math.round(((amount*rate)/rate2)*Math.pow(10,dec2))/Math.pow(10,dec2);
		amount2=parseFloat(amount2);
		//alert(amount2);
		document.getElementById('qtyprice2b'+index).value=amount2;
	}	

}
function submitpricebyqty(index,priceByQty_id,item_code){
	item_code = encodeURIComponent(item_code); 
	//alert(item_code);
	var priceByQty = document.getElementById('priceByQty').value;
	var currency = document.getElementById('currency').value;
	var fromqty = document.getElementById('fromqty'+index).value;
	var toqty = document.getElementById('toqty'+index).value;
	var qtyprice = document.getElementById('qtyprice'+index).value;
	var qtyprice1b = document.getElementById('qtyprice1b'+index).value;
	var qtyprice2b = document.getElementById('qtyprice2b'+index).value;
	
	if (window.XMLHttpRequest)
	  {// code for IE7+, Firefox, Chrome, Opera, Safari
		xmlhttp=new XMLHttpRequest();
	  }
		else
	  {// code for IE6, IE5
		xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
	  }
		xmlhttp.onreadystatechange=function()
	  {
	  if (xmlhttp.readyState==4 && xmlhttp.status==200)
		{
			alert( xmlhttp.responseText);
			var data = xmlhttp.responseText.split("[BRK]");
			if (data[1] != ''){
				//alert(data[1]);
			} 
			document.getElementById('pricebyqtyDiv').innerHTML = data[2];
					
		}
	  }

		xmlhttp.open("GET","Form_Items_Actions.php?actionmode=addPriceByQty&item_code="+item_code+"&fromqty="+fromqty+"&toqty="+toqty+"&qtyprice="+qtyprice
					+"&qtyprice1b="+qtyprice1b+"&qtyprice2b="+qtyprice2b+"&priceByQty_id="+priceByQty_id+"&priceByQty="+priceByQty+"&currency="+currency);
		xmlhttp.send();
}

function deletepricebyqty(index,priceByQty_id,item_code){
	item_code = encodeURIComponent(item_code); 
	var priceByQty = document.getElementById('priceByQty').value;
	var currency = document.getElementById('currency').value;
	
	
	if (window.XMLHttpRequest)
	  {// code for IE7+, Firefox, Chrome, Opera, Safari
		xmlhttp=new XMLHttpRequest();
	  }
		else
	  {// code for IE6, IE5
		xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
	  }
		xmlhttp.onreadystatechange=function()
	  {
	  if (xmlhttp.readyState==4 && xmlhttp.status==200)
		{
			var data = xmlhttp.responseText.split("[BRK]");
			if (data[1] != ''){
				alert(data[1]);
			} 
			document.getElementById('pricebyqtyDiv').innerHTML = data[2];
					
		}
	  }

		xmlhttp.open("GET","Form_Items_Actions.php?actionmode=deletePriceByQty&item_code="+item_code+"&priceByQty_id="+priceByQty_id+"&priceByQty="+priceByQty+"&currency="+currency);
		xmlhttp.send();
}

function OpenQrcode(qrcode){
	window.open(qrcode);
}

function clearClientItemDetail(){
	x = document.items;
if(x.client_code)
   x.client_code.value='';
if(x.clientitem_code)	
   x.clientitem_code.value='';

if(x.client_name)
   x.client_name.value='';
if (document.getElementById('client_code_display'))
   document.getElementById('client_code_display').value='';

if(x.type)			
   x.type.value='';

x.ClientItem_ID.value='';
x.actionmode.value='';
x.submit();	
}

function showlistclientSupplier(){
	window.open('List_ClientSupplier.php?str=1','paramwindow','width=850,height=400,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function UpdateDetailClientItem(ClientItem_ID){
	x = document.items;
	x.ClientItem_ID.value=ClientItem_ID;
   x.actionmode.value='refresh';
   x.action='Form_Items.php?vTabFocus=Client/Supplier';
   x.submit();
}	

function DeleteDetailClientItem(ClientItem_ID){

	if (confirm ( "Are you sure you want to Delete record?"))
	{
		
		document.items.ClientItem_ID.value = ClientItem_ID;
		document.items.actionmode.value = 'deleteclientitem';
		
		document.items.action="Form_Items_Actions.php";
		document.items.submit();
	}	
}

function UploadDocuments(vform){

var item_code = document.items.item_code.value;

win = window.open('UploadDocuments.php?vform='+vform+'&porderid='+encodeURIComponent(item_code), 'Upload', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=yes,width='+screen.width+',height='+screen.height+',top=0,left=0');		
	win.creator = self;
	win.focus();	

}
</script>

<link type="text/css" rel="stylesheet" href="dhtmlgoodies_calendar.css?random=20051112" media="screen"></LINK>
<SCRIPT type="text/javascript" src="dhtmlgoodies_calendar.js?random=20060118"></script>

<link rel="stylesheet" type="text/css" media="all" href="UI_DataGrid.css">

<title>$itemsbrowsertitle_label</title>
</head>
<body dir="$body_dir" class="items-page $body_class">
<form name='items' method='post'  enctype='multipart/form-data'>
<input type='hidden' name='HideMenu' value='$HideMenu'>
<input type='hidden' name='mainmode' value='$mainmode'>
<input type='hidden' name='radio' value='$radio'>
<input type='hidden' name='actionmode' value='$actionmode'>
<input type='hidden' name='message' value='$message'>
<input type='hidden' name='item_id' value='$item_id'>
<input type='hidden' name='checkduplicate' value='$checkduplicate'>
<input type='hidden' name='setcode' value='$setcode'>
<input type='hidden' name='numrow' value='$numrow'>
<input type='hidden' name='numbertaxes' value='$numbertaxes'>

<input type=hidden name='item_attribute'  value='$item_attribute'>
<input type=hidden name='item_policy'  value='$item_policy'>
<input type=hidden name='ItemDt_ID'  value='$ItemDt_ID'>
<input type=hidden name='classification_tab_active' value=''>
<input type=hidden name='base1'  value='$base1'>
<input type=hidden name='base2'  value='$base2'>
<input type=hidden name='DecimalBase1'  value='$DecimalBase1'>
<input type=hidden name='DecimalBase2'  value='$DecimalBase2'>
<input type='hidden' name='rate_dt'  value='$rate_dt'>
<input type='hidden' name='rate_dt1'  value='$rate_dt1'>
<input type='hidden' name='rate_dt2'  value='$rate_dt2'>
<input type='hidden' name='lastcost'  value='$lastcost'>
<input type='hidden' name='FI_SellingPriceInItems'  value='$FI_SellingPriceInItems'>
<input type='hidden' name='FI_CostPriceInItems'  value='$FI_CostPriceInItems'>
<input type='hidden' name='RI_SatementofItems' value='$RI_SatementofItems'>
<input type='hidden' name='itemactive'  value='$itemactive'>
<input type='hidden' name='item_semifinished'  value='$item_semifinished'>
<input type='hidden' name='Itempackdt'  value='$Itempackdt'>
<input type='hidden' name='Itempackwarehouse'  value='$Itempackwarehouse'>
<input type='hidden' name='Itempackid'  value='$Itempackid'>
<input type='hidden' name='barcodeindex'  value='$barcodeindex'>
<input type='hidden' name='txtitemreducer'  value='$txtitemreducer'>
<input type='hidden' name='txtitemretarder'  value='$txtitemretarder'>
<input type='hidden' name='selected'  value='$selected'>
<input type='hidden' name='itemSeq' id='itemSeq' value='$itemSeq'>
<input type='hidden' name='Project_FromItems' id='Project_FromItems' value='$Project_FromItems'>
<input type='hidden' name='subgroupItemSeq' id='subgroupItemSeq' value='$subgroupItemSeq'>
<input type='hidden' name='mainattr' id='mainattrx'>

HERE;
include('Datacom.php');
include('Menubar.php');

// Menubar.php's legacy extract($row_field1) (mainform_label table) clobbers
// any $itemsFieldMap variable whose name collides with a legacy menu-module
// column -- 'sellingprice' is one such column. Re-apply captions after the
// includes to undo that clobbering.
foreach ($itemsFieldMap as $captionCode => $labelInfo) {
	$varName = $labelInfo[0];
	if (isset($FieldArray[$captionCode]['FieldLabel']) && $FieldArray[$captionCode]['FieldLabel'] != '') {
		$$varName = $FieldArray[$captionCode]['FieldLabel'];
	}
}

echo "<div class='$rtl_class form-rtl-page' dir='$body_dir'>";

if ($mainmode == '')
	$mainmode = 'insert';
if ($item_id != ''  && $checkduplicate == 0) {
	$query_items = "select items.Item_Code,Item_Unit,Item_Barcode,items.Ledger_Number,Item_Barcode2,items.Group_code,Item_Barcode3,items.SubGroup_Code,Item_tax,item_printed,items.Project_Code,
				Item_tax1,Item_TTCinclude,items.CostCent_Code,Item_tax2,Item_tax3,ITEM_ACTIVE,Item_tax4,Item_Remark,items.Currency_code,Item_tax5,Item_Package,Item_Vat,Item_Description,
				project_name,group_name,ledger_name,Costcent_name,subgroup_name,item_longdescription,Item_CostMethod,item_id,Item_UnitSalesDesc,item_picture,
				Item_SellingPrice1,	Item_SellingPrice2,	Item_SellingPrice3,	Item_SellingPrice4,	Item_SellingPrice5,	Item_SellingPrice6,
				item_pack,Item_ReverseProduction,Item_Production,item_promotion,Item_NonStock,
				Item_Weight,ITEM_MINQTY,ITEM_MAXQTY,date_Format(Item_LastDatePurchase,'%d-%m-%Y'),item_withserialno,Item_ModifySellingPrice,EvaluateQtyUnit,
				Item_SellingPrice1Base1,Item_SellingPrice1Base2,Item_SellingPrice2Base1,Item_SellingPrice2Base2,Item_SellingPrice3Base1,Item_SellingPrice3Base2,
				Item_SellingPrice4Base1,Item_SellingPrice4Base2,Item_SellingPrice5Base1,Item_SellingPrice5Base2,Item_SellingPrice6Base1,Item_SellingPrice6Base2,
				item_transfer,item_barcode,item_barcode2,item_barcode3,items.category_code,category.category_name,date_Format(item_inactivedate,'%d-%m-%Y'),Item_SemiFinished,
				ifNull(Item_QtyToBeProduced,0),  Item_Volume, Item_UnitPurchaseDesc, item_descriptionf1, item_descriptionf2, Items.Item_WarehouseCode, warehouse.Warehouse_Name, Item_NetWeight, 
				Item_Color, item_lastcostprice, Item_DispOrder, Item_MinimumPrice, item_vattype, item_discountper
				,item_codeexport,item_descriptionexporten,item_descriptionexportar,item_descriptionexportfr, item_reducer, item_retarder,
				item_Shade,item_Strength,item_Packing,item_ViscosityDirect,item_ViscosityReduced,item_gloss,Item_Adhesion,item_Alkali,item_scuff, Item_SubSequence, date_format(Item_SysDateTime,'%d-%m-%Y'), 
				item_createdBy, item_fixedcost , last_SubItemSeq, Item_showInSalesReport ,item_sgan, item_businessPt1,item_businessPt2,item_businessPt3,item_businessPt4,item_businessPt5,item_businessPt6, item_gift,
				item_businessPoint, item_invoiceType, ifnull(item_isCatalogue,0), ifnull(item_isFees,0), ifnull(item_mobile,0), item_class, ifnull(item_isNotAvailable,0), ifNull(item_costper, 0) as ItemCostPer,
				ifnull(Item_withdisc,0), ifnull(item_priceByQty,0) as item_priceByQty,
				Item_SellingPrice7, Item_SellingPrice7base1, Item_SellingPrice7base2, item_businessPt7,
				Currency_Code1, Currency_Code2, Currency_Code3, Currency_Code4, Currency_Code5, Currency_Code6, Currency_Code7, Item_FamilyCode,item_withmplreel,item_country, IFNULL(items.Item_FixedAsset,0), IFNULL(items.Item_AssetTypeCode,''), IFNULL(items.Item_AltUnitQty,1), CASE WHEN IFNULL(items.Item_Pack,0)=1 THEN 'PACKING' WHEN IFNULL(items.Item_SemiFinished,0)=1 THEN 'SEMIFINISHED' WHEN IFNULL(items.Item_Production,0)=1 THEN 'FINISHEDGOOD' ELSE 'RAWMATERIAL' END
				from items 
				left join project on project.project_code=items.project_code
				left join costcent on costcent.costcent_code=items.costcent_code
				left join grouping on grouping.group_code=items.group_code
				left join suppliers on suppliers.ledger_number=items.ledger_number
				left join subgroup on subgroup.subgroup_code=items.subgroup_code
				left join category on category.category_code=items.category_code
				left join warehouse on warehouse.warehouse_code=items.Item_WarehouseCode
				where items.item_id='" . $item_id . "'";
	// echo $query_items;
	//exit;

	// echo $query_items;//exit;
	$result_items = @mysqli_query($connection, $query_items) or die(mysqli_error($connection));
	while ($row_item = @mysqli_fetch_row($result_items)) {

		$item_code = $row_item[0];
		$item_code2 = $row_item[0];
		$item_code3 = $row_item[0];
		$item_code4 = $row_item[0];
		$item_code5 = $row_item[0];
		$item_code6 = $row_item[0];
		$item_code7 = $row_item[0];
		$item_code8 = $row_item[0];
		$item_code9 = $row_item[0];

		$item_quantity = $row_item[1];
		$item_barcode = $row_item[2];
		$supplier_code = $row_item[3];
		$item_barcode2 = $row_item[4];
		$group_code = $row_item[5];
		$item_barcode3 = $row_item[6];
		$subgroup_code = $row_item[7];
		$item_tax1 = $row_item[8];
		$item_print = $row_item[9];
		$project_code = $row_item[10];
		$item_tax2 = $row_item[11];
		$ttc_include = $row_item[12];
		$costcent_code = $row_item[13];
		$item_tax3 = $row_item[14];
		$item_tax4 = $row_item[15];
		$item_active = $row_item[16];
		$itemactive = $row_item[16];
		$item_tax5 = $row_item[17];
		$item_remark = $row_item[18];

		if ($currency == '')
			$currency = $row_item[19];
		$item_cur2 = $row_item[19];
		$item_cur3 = $row_item[19];
		$item_cur4 = $row_item[19];
		$item_cur5 = $row_item[19];
		$item_cur6 = $row_item[19];
		$item_cur7 = $row_item[19];
		$item_cur8 = $row_item[19];
		$item_cur9 = $row_item[19];


		$item_tax6 = $row_item[20];
		$item_package = $row_item[21];
		$item_vat = $row_item[22];
		$item_vattype = $row_item[84];

		$item_description = $row_item[23];
		$item_descriptionf1 = $row_item[75];
		$item_descriptionf2 = $row_item[76];
		$item_desc2 = $row_item[23];
		$item_desc3 = $row_item[23];
		$item_desc4 = $row_item[23];
		$item_desc5 = $row_item[23];
		$item_desc6 = $row_item[23];
		$item_desc7 = $row_item[23];
		$item_desc8 = $row_item[23];
		$item_desc9 = $row_item[23];


		$project_name = $row_item[24];
		$group_name = $row_item[25];
		$supplier_name = $row_item[26];
		$costcent_name = $row_item[27];
		$subgroup_name = $row_item[28];
		$item_longdescription = $row_item[29];
		$cost = $row_item[30];

		$item_id = $row_item[31];
		$item_unitsales = $row_item[32];
		$item_unitpurchase = $row_item[74];

		$sellingprice1 = $row_item[34];
		$sellingprice2 = $row_item[35];
		$sellingprice3 = $row_item[36];
		$sellingprice4 = $row_item[37];
		$sellingprice5 = $row_item[38];
		$sellingprice6 = $row_item[39];

		$avg1 = '';
		$avg2 = '';
		$avg3 = '';



		if ($radio != 1)
			$item_pack = $row_item[40];

		if ($radio != 1)
			$reverse_production = $row_item[41];

		if ($radio != 1)
			$item_production = $row_item[42];

		$item_promotion = $row_item[43];
		$nonstock_item = $row_item[44];
		$item_weight = $row_item[45];
		$item_netweight = $row_item[79];
		$item_color = $row_item[80];
		$item_volume = $row_item[73];
		$item_minqty = $row_item[46];
		$item_sgan = $row_item[107];
		$item_maxqty = $row_item[47];
		$Item_LastDatePurchase = $row_item[48];
		$item_withserialno = $row_item[49];
		$Item_ModifySellingPrice = $row_item[50];
		$EvaluateQtyUnit = $row_item[51];
		$item_lastcostprice = $row_item[81];
		$item_disporder = $row_item[82];
		$item_minimumprice = $row_item[83];
		$item_discountper = $row_item[85];
		$item_codeexport = $row_item[86];
		$item_descriptionexporten = $row_item[87];
		$item_descriptionexportar = $row_item[88];
		$item_descriptionexportfr = $row_item[89];

		$sellingprice1base1 = $row_item[52];
		$sellingprice1base2 = $row_item[53];

		$sellingprice2base1 = $row_item[54];
		$sellingprice2base2 = $row_item[55];

		$sellingprice3base1 = $row_item[56];
		$sellingprice3base2 = $row_item[57];

		$sellingprice4base1 = $row_item[58];
		$sellingprice4base2 = $row_item[59];

		$sellingprice5base1 = $row_item[60];
		$sellingprice5base2 = $row_item[61];

		$sellingprice6base1 = $row_item[62];
		$sellingprice6base2 = $row_item[63];

		$transfer = $row_item[64];

		$item_barcode = $row_item[65];
		$item_barcode2 = $row_item[66];
		$item_barcode3 = $row_item[67];

		if ($category_code == '')
			$category_code = $row_item[68];

		if ($category_name == '')
			$category_name = $row_item[69];

		$inactivedate = $row_item[70];
		$item_semifinished = $row_item[71];

		$Item_QtyToBeProduced = $row_item[72];

		$warehouse_code = $row_item[77];
		$warehouse_desc = $row_item[78];

		$txtitemreducer = $row_item[90];
		$txtitemretarder = $row_item[91];

		$txtitemShade = $row_item[92];
		$txtitemStrength = $row_item[93];
		$txtitemPacking = $row_item[94];
		$itemViscosityDirect = $row_item[95];
		$itemViscosityReduced = $row_item[96];

		$txtitemgloss = $row_item[97];
		$txtitemAdhesion = $row_item[98];

		$txtitemAlkali       = $row_item[99];
		$txtitemscuff       = $row_item[100];
		$item_subsequence = $row_item[101];
		$item_createdDate = $row_item[102];
		$item_createdBy   = $row_item[103];
		$item_fixedcost      = $row_item[104];
		$last_SubItemSeq  = $row_item[105];
		if ($item_tax1 != '' && $item_tax1 != 0)
			$numbertaxes = 1;
		if ($item_tax2 != '' && $item_tax2 != 0)
			$numbertaxes = 2;
		if ($item_tax3 != '' && $item_tax3 != 0)
			$numbertaxes = 3;
		if ($item_tax4 != '' && $item_tax4 != 0)
			$numbertaxes = 4;
		if ($item_tax5 != '' && $item_tax5 != 0)
			$numbertaxes = 5;
		if ($item_tax6 != '' && $item_tax6 != 0)
			$numbertaxes = 6;

		$Item_showInSalesReport = $row_item[106];

		$item_businessPt1     = $row_item[108];
		$item_businessPt2     = $row_item[109];
		$item_businessPt3     = $row_item[110];
		$item_businessPt4     = $row_item[111];
		$item_businessPt5     = $row_item[112];
		$item_businessPt6    = $row_item[113];
		$item_gift              = $row_item[114];
		$item_businessPoint    = $row_item[115];
		$item_invoiceType    = $row_item[116];
		$item_isCatalogue    = $row_item[117];
		$item_isFees        = $row_item[118];
		$itemmobile            = $row_item[119];
		$itemclass            = $row_item[120];
		$item_isNotAvailable  = $row_item[121];
		$item_costper  = $row_item[122];
		$Item_withdisc  = $row_item[123];
		$priceByQty      = $row_item[124];
		$sellingprice7        = $row_item[125];
		$sellingprice7base1    = $row_item[126];
		$sellingprice7base2    = $row_item[127];
		$item_businessPt7    = $row_item[128];
		$currency1    = $row_item[129];
		$currency2    = $row_item[130];
		$currency3    = $row_item[131];
		$currency4    = $row_item[132];
		$currency5    = $row_item[133];
		$currency6    = $row_item[134];
		$currency7    = $row_item[135];
		$family_code    = $row_item[136];
		$item_withmplreel  = $row_item[137];
		$item_country = $row_item[138];
		$item_fixedasset = (int)$row_item[139];
		$item_assettype_code = $row_item[140];
		$item_altunitqty = $row_item[141];
		if (!isset($_POST['itemtype'])) $itemtype = strtoupper(trim((string)$row_item[142]));
		//echo $Item_showInSalesReport;exit;

	}
	$mainmode = 'edit';

	if ($copy_yes == 1) {
		$mainmode = 'insert';
	}
}

if ($currency1 == '') $currency1 = $currency;
if ($currency2 == '') $currency2 = $currency;
if ($currency3 == '') $currency3 = $currency;
if ($currency4 == '') $currency4 = $currency;
if ($currency5 == '') $currency5 = $currency;
if ($currency6 == '') $currency6 = $currency;
if ($currency7 == '') $currency7 = $currency;



if ($ItemDt_ID != '' && $actionmode != 'submitattribute') {

	$query = "select itemsdt.ItemParam_Code,itemdt_value,itemsparam.Unit_Code,ItemParam_Name, ifnull(itemsparam.ItemParam_ValueSource,'TEXT') as ItemParam_ValueSource, ifnull(itemsparam.ItemParam_Type,'ATTRIBUTE') as ItemParam_Type from itemsdt   left join itemsparam on itemsparam.ItemParam_Code=itemsdt.ItemParam_Code where ItemDt_ID='" . $ItemDt_ID . "'";
	$result = @mysqli_query($connection, $query) or die('1' . mysqli_error($connection));
	while ($row = @mysqli_fetch_array($result)) {
		$attribute_code = $row[0];
		$attribute_value = $row[1];
		$attribute_unit = $row[2];
		$attribute_desc = $row[3];
		$attribute_value_source = isset($row[4]) ? $row[4] : 'TEXT';
		$cls_loaded = (isset($row[5]) && $row[5] == 'CLASSIFICATION');
		if ($cls_loaded) { $cls_code = $row[0]; $cls_value = $row[1]; $cls_unit = $row[2]; $cls_desc = $row[3]; $cls_source = $attribute_value_source; $attribute_code = ''; $attribute_value = ''; $attribute_unit = ''; $attribute_desc = ''; $attribute_value_source = 'TEXT'; }
	}
}

/* The new recipe structure identifies a row by packdt_id. Keep the legacy
   three-column lookup for databases which have not received the migration. */
$PackdtIdEnabled = false;
$PackdtIdProbe = mysqli_query($connection, "SHOW COLUMNS FROM packdt LIKE 'packdt_id'");
if ($PackdtIdProbe && mysqli_num_rows($PackdtIdProbe) > 0) $PackdtIdEnabled = true;

if (($Itempackid != '' || ($Itempackdt != '' && $Itempackwarehouse != '')) && $actionmode != 'submitpack') {
	$packEditWhere = $PackdtIdEnabled && (int)$Itempackid > 0
		? "packdt.packdt_id='" . (int)$Itempackid . "' and packdt.item_code='" . $item_code . "'"
		: "packdt.item_code='" . $item_code . "' and packdt.Item_CodePackDt='" . $Itempackdt . "' and packdt.warehouse_code='" . $Itempackwarehouse . "'";

		if($Module_Mass==1) $packEditField = ",deduction_isper,deduction_amount,iscalculated ";
	$query = "select packdt.Warehouse_Code,PackDt_Quantity,PackDt_CostPercentage,packdt.BARCODE,date_format(PackDt_FromDate,'%d-%m-%Y'),date_format(PackDt_ToDate,'%d-%m-%Y'),
			packdt.Packdt_PromoQty,packdt.Item_CodePackDt, grouping.group_code, grouping.group_name, items.item_description, warehouse.warehouse_name,item_stage ".$packEditField."
			from packdt  
			inner join items on items.item_code = packdt.Item_CodePackDt
			left join warehouse on warehouse.Warehouse_Code=packdt.Warehouse_Code 
			left join grouping on grouping.group_code=packdt.group_code 
			where " . $packEditWhere;
	// echo$query;
	$result = mysqli_query($connection, $query) or die('2' . mysqli_error($connection));
	while ($row = mysqli_fetch_array($result)) {
		$item_warehousecode = $row[0];
		$item_warehousedesc = $row[11];
		$item_packqty = $row[1];
		$item_packcost = $row[2];
		$item_packbarcode = $row[3];
		$item_packfromdate = $row[4];
		$item_packtodate = $row[5];
		$item_promoqty = $row[6];
		$item_packcode = $row[7];
		$item_packdesc = $row[10];
		$item_packgroupcode = $row[8];
		$item_packgroupname = $row[9];
		$item_stage = $row[12];

		$deduction_per = $row[13];
		$deduction_amount = $row[14];
		$iscalculated=$row[15];
	}
}


if ($manufacture_code != '' && $actionmode != 'submitmanufacture') {

	$query = "select Item_ManufactureDesc,Item_ManufactureCode from itemmanufacture  where Item_ManufactureCode='" . $manufacture_code . "'";
	$result = @mysqli_query($connection, $query) or die(mysqli_error($connection));
	while ($row = @mysqli_fetch_array($result)) {
		$manufacture_desc = $row[0];
		$manufacture_codePrv = $row[1];
	}
}

if ($rebate_id != '' && $actionmode != 'submitrebate') {

	$query = "select ItemRebate_Id, ItemRebate_RangeFrom, ItemRebate_RangeTo, ItemRebate_Per from ItemsRebate where ItemRebate_Id='" . $rebate_id . "'";
	$result = @mysqli_query($connection, $query) or die(mysqli_error($connection));
	while ($row = @mysqli_fetch_array($result)) {
		$rebate_id = $row[0];
		$rebate_rangefrom = $row[1];
		$rebate_rangeto = $row[2];
		$rebate_per = $row[3];
	}
}


//echo "test";exit;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if ($_POST['actionmode'] == 'submitChanges') {
		// we save the attributes if the item has a code
		if ($item_id != '') {
			extract($_POST);
		}
	}
}
$item_show_ = '';
//echo $querysearch;exit;
if (isset($config['item_searchoption'])) {
	if ($config['item_searchoption'] == 0) {
		$item_show_ = 'display:none;';
	}
} else {
	$item_show_ = 'display:none;';
}
/*
echo "	<tr>
        <td  height='13'  valign='top' id='content-top2'>";

echo "</td>
    </tr>	";

*/
$select_startwith = "";
$select_contain = "";
$select_code = "";
$select_description = "";
$select_all = "";


if (strtoupper($_SERVER['REQUEST_METHOD']) == 'POST') {
	//post back

	if ($select_searchtype == "startwith")
		$select_startwith = "selected";

	if ($select_searchtype == "contain")
		$select_contain = "selected";


	if ($select_searchby == "code")
		$select_code = "selected";
	if ($select_searchby == "desc")
		$select_description = "selected";
	if ($select_searchby == "all")
		$select_all = "selected";
} else {


	// not post back
	if (isset($config['item_searchtype'])) {
		if ($config['item_searchtype'] == "Start With")
			$select_startwith = "selected";

		if ($config['item_searchtype'] == "Contain")
			$select_contain = "selected";
	} else {
		$select_contain = "selected";
	}



	if (isset($config['item_searchby'])) {
		if ($config['item_searchby'] == "Code")
			$select_code = "selected";
		if ($config['item_searchby'] == "Description")
			$select_description = "selected";
		if ($config['item_searchby'] == "All")
			$select_all = "selected";
	} else {
		$select_all = "selected";
	}
}

echo "<div class='topbar' id='itemsTopbar'>";

echo "<div class='topbar-title d-flex'>
<div> <img src='icons/items.png' width='25' height='25'></img></div> &nbsp; <span>$itemsheading_label</span>
<span class='topbar-info font-weight-bold'>$total : <span id='items-total-count'>$totalrows</span></span>
<label class='topbar-check'><input class='mr-1' type='checkbox' name='chkqty0' id='chkqty0' value='$chkqty0' onclick=\"setCheckqty();\" " . ($chkqty0 == 1 ? 'checked' : '') . ">$itemsqtyexist_label &gt;0</label>
<label class='topbar-check'><input class='mr-1' type='checkbox' name='chkattr' id='chkattr' value='$chkattr' onclick=\"setCheckAtrr();\" " . ($chkattr == 1 ? 'checked' : '') . ">$search_att</label>
</div>";

echo "<div class='topbar-center'>
		<input class='topbar-search ' type='text' name='txtKeyword' placeholder='$itemssearchplaceholder_label' value='$txtKeyword' oninput='liveFilterRows(this.value)'>
		<select class='topbar-select' name='perpage' id='perpage' value='$perpage' onchange=set_limit();>";

if ($startrange == '')
	$startrange = 0;
if ($perpage == '')
	$perpage = $maxperpage;
foreach ($config['trowlimit'] as $value) {
	echo "<option value='$value' ";
	if ($value == $perpage) echo "selected";
	echo " >$value</option>";
}

echo "</select>";
echo "<button type='button' class='topbar-nav-btn js-pag-prev enter-as-tab-btn' title='$itemspagprevtip_label' onclick='PagPrevPage(); return false;'><i class='fa fa-step-backward'></i></button>
		<button type='button' class='topbar-nav-btn js-pag-next enter-as-tab-btn' title='$itemspagnexttip_label' onclick='PagNextPage(); return false;'><i class='fa fa-step-forward'></i></button>";

echo "</div>";

echo "<div class='topbar-actions'>
		<button type='button' class='btn-top btn-top-danger enter-as-tab-btn' id='btnClear' name='btnClear' onclick='ClearPage(); return false;' title='{$ButtonArray[3]['ButtonTitle']}'><i class='fa fa-eraser'></i><span>{$ButtonArray[3]['ButtonLabel']}</span></button>";

if (($FI_ItemsApp == 1 and $item_id == '') or  ($FI_ItemsMod == 1  and $item_id != '')) {
	echo "<button type='button' class='btn-top btn-top-success enter-as-tab-btn' id='btnPost' name='btnPost' onclick=SaveChanges('','$Module_AutoItemcode') title='{$ButtonArray[1]['ButtonTitle']}' $Insmode><i class='fa fa-bookmark'></i><span>{$ButtonArray[1]['ButtonLabel']}</span></button>";
}

echo "<button type='button' class='btn-top btn-top-warm enter-as-tab-btn' id='btnAdd' name='btnAdd' onclick=\"addItem();\" title='$itemsaddcodetip_label'><i class='fa fa-plus'></i><span>$itemsaddcodetip_label</span></button>";

if($FI_Excel == 1){
	echo "<button type='button' class='btn-top btn-top-success enter-as-tab-btn' id='btnExcel' name='btnExcel' onclick='ExportExcel(); return false;' title='{$ButtonArray[47]['ButtonTitle']}'><i class='fa fa-file-export'></i></button>";
}

echo "<button type='button' class='btn-top btn-top-success enter-as-tab-btn' id='btnAdd' name='btnAdd' onclick=\"loadItemEx();\" title='$itemsimportexceltip_label'><i class='fa fa-file-import'></i></button>
	</div>";

echo "</div>";



if ($item_UnitConversion == 1)
	echo "<div class='row pl-1 no-gutters'>
			<div class='col-md-12'>
				<button type='button' class='btn-top btn-top-ghost enter-as-tab-btn' id='btnUnit' name='btnUnit' onclick=\"openUnit();\" title='$itemsunitconversiontip_label'><span><span>$itemsunitconversiontip_label</span></span></button>
			</div>
		</div> ";
echo "<div class='container-fluid'>"; //Start Div Container
if (htmlspecialchars($message, ENT_QUOTES) != '') {
	echo "<div class='row pt-2'>
			<div class='col-md message'>" . htmlspecialchars($message, ENT_QUOTES) . "</div>
		</div>";
}



echo "	<div class='row pb-1' style='background-color: white;'> <!-- Start row3 -->
<div class='col-md-12 pl-0'>";
$tabs = new tabs("Items");
$tabs->start(htmlspecialchars($mainpage, ENT_QUOTES));

if ($Module_AutoItemcode == 1)
	$dis = ' readonly ';
else
	$dis = ' ';

if ($copy_yes == 1) {
	$item_code = "";
}
echo "<div class='row no-gutters pt-2'>";

echo "<div class='col-md-custom-big bg-d-1 pr-2'>";

$fieldHtml = array();

ob_start();
echo "<span class='style1'>$familycode_label{$FieldArray['itemsmain_familycode']['MandatoryLabel']}</span>
      <div class='lookup-wrap field-control-wrap'>
          <input class='$inputClass' type=text name='family_code' value='$family_code' $dis onchange='AddItemCode();'>
          <img src='img/openlist.png' title='$itemsselectfamilytip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistfamilycode(1);'>
      </div>";
$fieldHtml['familycode'] = ob_get_clean();
$fieldHtml['family_code'] = $fieldHtml['familycode'];

ob_start();
echo "<span class='style1'>$currency_label{$FieldArray['itemsmain_currency']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <select class='$inputClass' name='currency' $statusdisabled onchange='Changecur();' id='currency'>
              <option value=''>&nbsp;</option>";
while ($row_currency = @mysqli_fetch_row($result_currency)) {
    if ($row_currency[0] == $currency) echo "<option value='$row_currency[0]' selected>$row_currency[0]</option>";
    else echo "<option value='$row_currency[0]'>$row_currency[0]</option>";
}
echo "    </select>
      </div>";
$fieldHtml['currency'] = ob_get_clean();

$fieldHtml['vat'] = "<span class='style1'>$vat_label{$FieldArray['itemsmain_vat']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <input class='$inputClass' type=text name='item_vat' value='$item_vat' maxlength='4' style='flex:0 0 45px;' $statusreadonly>
          <select class='$inputClass' name='item_vattype' id='item_vattype' $statusdisabled>
              <option value='1'" . ($item_vattype == 1 ? " selected" : "") . ">$deductable</option>
              <option value='2'" . ($item_vattype == 2 ? " selected" : "") . ">$collactable</option>
              <option value='3'" . ($item_vattype == 3 ? " selected" : "") . ">$not_clear</option>
          </select>
      </div>";
$fieldHtml['item_vat'] = $fieldHtml['vat'];

$fieldHtml['code'] = "<span class='style1'>$code_label{$FieldArray['itemsmain_code']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <input class='$inputClass' type=text name='item_code' value='$item_code' maxlength='25' size='10' $dis onchange='Changecode();' onkeydown='CheckDuplicateItem(event);'>
      </div>";
$fieldHtml['item_code'] = $fieldHtml['code'];

$fieldHtml['barcode2'] = "<span class='style1'>$barcode2{$FieldArray['itemsmain_barcode2']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <input class='$inputClass' type=text name='item_barcode2' id='item_barcode2' value='" . htmlspecialchars($item_barcode2, ENT_QUOTES) . "' maxlength='20' size='20' oninput='Changebarcode2();'>
      </div>";
$fieldHtml['item_barcode2'] = $fieldHtml['barcode2'];

$fieldHtml['description'] = "<span class='style1'>$description{$FieldArray['itemsmain_description']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <input class='$inputClass' type='text' name='item_description' value='" . htmlspecialchars($item_description, ENT_QUOTES) . "' maxlength='60' $statusreadonly onchange='Changedesc();'>
      </div>";
$fieldHtml['item_description'] = $fieldHtml['description'];

$fieldHtml['minqty'] = "<span class='style1'>$minqty{$FieldArray['itemsmain_minqty']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <input class='$inputClass' type='text' name='item_minqty' value='" . htmlspecialchars($item_minqty, ENT_QUOTES) . "' maxlength='30' size='10'>
      </div>";
$fieldHtml['item_minqty'] = $fieldHtml['minqty'];

$fieldHtml['maxqty'] = "<span class='style1'>$maxqty{$FieldArray['itemsmain_maxqty']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <input class='$inputClass' type='text' name='item_maxqty' value='" . htmlspecialchars($item_maxqty, ENT_QUOTES) . "' maxlength='30' size='10'>
      </div>";
$fieldHtml['item_maxqty'] = $fieldHtml['maxqty'];

ob_start();
$safeGroupCodeDisplay = htmlspecialchars($group_code != '' ? $group_code . ($group_name != '' ? ' - ' . $group_name : '') : '', ENT_QUOTES);
echo "<span class='style1'>$item_group{$FieldArray['itemsmain_item_group']['MandatoryLabel']}</span>
      <div class='lookup-wrap'>
          <input type='hidden' name='group_code' id='group_code' value='$group_code'>
          <input type='hidden' name='group_name' id='group_name' value='$group_name'>
          <input class='$inputClass' style='background-color:white;flex:1 1 auto;max-width:none;' type='text' id='group_code_display' value='$safeGroupCodeDisplay' readonly>";
if ($mainmode != '') echo "<img src='img/openlist.png' title='$itemsselectgrouptip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistgroups(2);'>"; else echo "&nbsp;";
echo "</div>";
$fieldHtml['item_group'] = ob_get_clean();
$fieldHtml['group_code'] = $fieldHtml['item_group'];

ob_start();
$safeSubgroupCodeDisplay = htmlspecialchars($subgroup_code != '' ? $subgroup_code . ($subgroup_name != '' ? ' - ' . $subgroup_name : '') : '', ENT_QUOTES);
echo "<span class='style1'>$subgroup{$FieldArray['itemsmain_subgroup']['MandatoryLabel']}</span>
      <div class='lookup-wrap'>
          <input type='hidden' name='subgroup_code' id='subgroup_code' value='$subgroup_code' " . ($subgroup_autoIncrement == 1 ? "onchange=\"subgroup_itemCode();\"" : "") . ">
          <input type='hidden' name='subgroup_name' id='subgroup_name' value='$subgroup_name'>
          <input type='text' class='$inputClass' style='background-color:white;flex:1 1 auto;max-width:none;' id='subgroup_code_display' value='$safeSubgroupCodeDisplay' readonly>";
if ($mainmode != '') echo "<img src='img/openlist.png' title='$itemsselectsubgrouptip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistsubgroups(1);'>"; else echo "&nbsp;";
echo "</div>";
$fieldHtml['subgroup'] = ob_get_clean();
$fieldHtml['subgroup_code'] = $fieldHtml['subgroup'];

$fieldHtml['remark'] = "<span class='style1'>$remark{$FieldArray['itemsmain_remark']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <textarea class='$inputClass' type='text' name='item_remark' value='" . htmlspecialchars($item_remark, ENT_QUOTES) . "' maxlength='1000' $statusreadonly>" . htmlspecialchars($item_remark, ENT_QUOTES) . "</textarea>
      </div>";
$fieldHtml['item_remark'] = $fieldHtml['remark'];

$lendesc = strlen($item_longdescription);
$restdesc = 1000 - $lendesc;

$fieldHtml['longdesc'] = "<span class='style1'>$longdesc{$FieldArray['itemsmain_longdesc']['MandatoryLabel']}</span>
      <div class='field-control-wrap'>
          <textarea class='$inputClass' name='item_longdescription' size=100% cols=48 rows=1 $status onKeyDown='textCounter(this.form.item_longdescription,this.form.remLenaddress,1000);' onKeyUp='textCounter(this.form.item_longdescription,this.form.remLenaddress,1000)'; $statusreadonly>" . htmlspecialchars($item_longdescription, ENT_QUOTES) . "</textarea>
          <input class='form-control form-control-sm $inputClass' readonly type=text name=remLenaddress size=1 maxlength=3 value='$restdesc' style='flex:0 0 40px;font-size:11px;border:none;background-color:#F7F7F7;'>
      </div>";
$fieldHtml['item_longdescription'] = $fieldHtml['longdesc'];

// SubCategory (formerly Package): the code is kept in item_package, shown as "code - name" like the Category field.
// The name is looked up in SubCategory (the item's own category first, then any category with that code).
$item_subcategory_name = '';
if ($item_package != '') {
	$scCodeEsc = mysqli_real_escape_string($connection, $item_package);
	$scCatEsc = mysqli_real_escape_string($connection, $category_code);
	$scRes = @mysqli_query($connection, "select ifnull(SubCategory_Name,'') from SubCategory where SubCategory_Code = '" . $scCodeEsc . "' order by (Category_Code <=> '" . $scCatEsc . "') desc limit 1");
	if ($scRes && ($scRow = mysqli_fetch_row($scRes))) $item_subcategory_name = $scRow[0];
}
$subcategoryLabel = (strcasecmp(trim($package), 'Package') == 0) ? 'SubCategory' : $package;
$safeSubCategoryDisplay = htmlspecialchars($item_package != '' ? $item_package . ($item_subcategory_name != '' ? ' - ' . $item_subcategory_name : '') : '', ENT_QUOTES);
$fieldHtml['package'] = "<span class='style1'>$subcategoryLabel{$FieldArray['itemsmain_package']['MandatoryLabel']}</span>
      <div class='lookup-wrap'>
          <input type='hidden' name='item_package' id='item_package' value='" . htmlspecialchars($item_package, ENT_QUOTES) . "'>
          <input type='hidden' name='item_subcategory_name' id='item_subcategory_name' value='" . htmlspecialchars($item_subcategory_name, ENT_QUOTES) . "'>
          <input class='$inputClass' type='text' id='item_package_display' value='$safeSubCategoryDisplay' style='background-color:white;flex:1 1 auto;max-width:none;' readonly>"
      . ($mainmode != '' ? "<img src='img/openlist.png' title='$subcategoryLabel' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistsubcategory();'>" : "&nbsp;") . "
      </div>";
$fieldHtml['item_package'] = $fieldHtml['package'];

ob_start();
$safeCategoryCodeDisplay = htmlspecialchars($category_code != '' ? $category_code . ($category_name != '' ? ' - ' . $category_name : '') : $category_name, ENT_QUOTES);
echo "<span class='style1'>$category{$FieldArray['itemsmain_category']['MandatoryLabel']}</span>
      <div class='lookup-wrap'>
          <input type='hidden' name='category_code' id='category_code' value='" . htmlspecialchars($category_code, ENT_QUOTES) . "'>
          <input type='hidden' name='category_name' id='category_name' value='" . htmlspecialchars($category_name, ENT_QUOTES) . "'>
          <input class='$inputClass' type='text' id='category_code_display' value='$safeCategoryCodeDisplay' style='background-color:white;flex:1 1 auto;max-width:none;'
              onfocus='this.select();'
              oninput=\"document.getElementById('category_name').value=this.value; document.getElementById('category_code').value='';\"
              onblur=\"var self=this; setTimeout(function(){ var _c=document.getElementById('category_code').value; var _n=document.getElementById('category_name').value; self.value = _c ? (_c + (_n ? ' - ' + _n : '')) : _n; },20);\">";
if ($mainmode != '') echo "<img src='img/openlist.png' title='$itemsselectcategorytip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistcategory();'>"; else echo "&nbsp;";
echo "</div>";
$fieldHtml['category'] = ob_get_clean();
$fieldHtml['category_code'] = $fieldHtml['category'];

if ($item_id == '') {
    $safeItemCopyDisplay = htmlspecialchars($itemcopy != '' ? $itemcopy . ($itemcopydesc != '' ? ' - ' . $itemcopydesc : '') : '', ENT_QUOTES);
    $fieldHtml['copyfrom'] = "<span class='style1'>$itemoptionfieldlabel{$FieldArray['itemsmain_itemoption']['MandatoryLabel']}</span>
          <div class='lookup-wrap'>
              <input type='hidden' name='itemcopy' id='itemcopy' value='$itemcopy'>
              <input type='hidden' name='itemcopydesc' id='itemcopydesc' value='$itemcopydesc'>
              <input class='$inputClass' type='text' id='itemcopy_display' value='$safeItemCopyDisplay' style='background-color:white;flex:1 1 auto;max-width:none;' readonly>
              <img src='img/openlist.png' title='$itemsselectitemtip_label' border='0' onmouseover=\"style.cursor='hand'\" onclick=\"showItemList();\">
          </div>";
    $fieldHtml['itemcopy'] = $fieldHtml['copyfrom'];
} else {
    echo "<input type='hidden' name='itemcopy' id='itemcopy' value=''>";
}

$query = "select item_picture from items where item_code='" . $item_code . "'";
$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
$row = mysqli_fetch_row($result);
$image = $row[0];
$item_picture = $item_picture;

$fieldHtml['itemsmain_familycode']  = $fieldHtml['familycode'];
$fieldHtml['itemsmain_currency']    = $fieldHtml['currency'];
$fieldHtml['itemsmain_code']        = $fieldHtml['code'];
$fieldHtml['itemsmain_barcode2']    = $fieldHtml['barcode2'];
$fieldHtml['itemsmain_description'] = $fieldHtml['description'];
$fieldHtml['itemsmain_vat']         = $fieldHtml['vat'];
$fieldHtml['itemsmain_minqty']      = $fieldHtml['minqty'];
$fieldHtml['itemsmain_maxqty']      = $fieldHtml['maxqty'];
$fieldHtml['itemsmain_item_group']  = $fieldHtml['item_group'];
$fieldHtml['itemsmain_subgroup']    = $fieldHtml['subgroup'];
$fieldHtml['itemsmain_remark']      = $fieldHtml['remark'];
$fieldHtml['itemsmain_longdesc']    = $fieldHtml['longdesc'];
$fieldHtml['itemsmain_package']     = $fieldHtml['package'];
$fieldHtml['itemsmain_category']    = $fieldHtml['category'];
if (isset($fieldHtml['copyfrom'])) $fieldHtml['itemsmain_itemoption'] = $fieldHtml['copyfrom'];

$fieldHtml['itemsmain_creationdate'] = "<span class='style1'>$creationdate</span><div class='field-control-wrap'><span class='style1'>$item_createdDate</span></div>";
$fieldHtml['itemsmain_createdby']    = "<span class='style1'>$createdby</span><div class='field-control-wrap'><span class='style1'>$item_createdBy</span></div>";
$fieldHtml['itemsmain_active']       = "<span class='style1'>$activeat</span><div class='field-control-wrap'><input type='hidden' name='item_active' value='$item_active'><input type='checkbox' name='active_chk' onclick='set_active()'; $selectedactive $statusdisabled><span class='style1'>$inactiveat</span></div>";
$fieldHtml['itemsmain_notavailable'] = "<span class='style1'>$not_available</span><div class='field-control-wrap'><input class='mr-1' type='checkbox' name='item_isNotAvailable' id='item_isNotAvailable' value='$item_isNotAvailable' onclick=\"setChkd(this.id);\" " . ($item_isNotAvailable == 1 ? 'checked' : '') . "></div>";
$fieldHtml['itemsmain_picture']      = "<div class='picture-field-rows'>
      <div class='picture-sub-row'><span class='style1'>$picture</span><div class='field-control-wrap'><div class='file-input-wrapper'><input type='file' name='photo[]' id='photo[]' multiple accept='video/mp4,image/*' style='display:none;' onchange=\"document.getElementById('photoFileNameDisplay').innerHTML = this.files.length ? this.files.length + ' file(s)' : ''; \"><button type='button' class='file-input-btn' onclick=\"document.getElementById('photo[]').click();\" title='$itemschoosefiletip_label'><i class='fa fa-file'></i><span>$itemschoosefiletip_label</span></button><span class='file-name-display' id='photoFileNameDisplay'></span></div></div></div>
      <div class='picture-sub-row'><span class='style1'>&nbsp;</span><div class='field-control-wrap'><div class='picture-actions-row'><input class='btn-top btn-top-success' type='button' value='$upload' onclick='upload_picture()'><input class='btn-top btn-top-system' type='button' value='$picture' onclick='show_picture()'><input class='btn-top btn-top-danger' type='button' value='$remove' onclick='remove_picture()'></div></div></div>
      </div>";

$render_result = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');

// One element per Main Page field
$registeredMainCodes = array();
while ($rfTmp = mysqli_fetch_assoc($render_result)) $registeredMainCodes[$rfTmp['fieldcode']] = true;
mysqli_data_seek($render_result, 0);
$mainAliasGroups = array(
	array('itemsmain_familycode', 'familycode', 'family_code'),
	array('itemsmain_currency', 'currency'),
	array('itemsmain_code', 'code', 'item_code'),
	array('itemsmain_barcode2', 'barcode2', 'item_barcode2'),
	array('itemsmain_description', 'description', 'item_description'),
	array('itemsmain_vat', 'vat', 'item_vat'),
	array('itemsmain_minqty', 'minqty', 'item_minqty'),
	array('itemsmain_maxqty', 'maxqty', 'item_maxqty'),
	array('itemsmain_item_group', 'item_group', 'group_code'),
	array('itemsmain_subgroup', 'subgroup', 'subgroup_code'),
	array('itemsmain_remark', 'remark', 'item_remark'),
	array('itemsmain_longdesc', 'longdesc', 'item_longdescription'),
	array('itemsmain_package', 'package', 'item_package'),
	array('itemsmain_category', 'category', 'category_code'),
	array('itemsmain_itemoption', 'copyfrom', 'itemcopy'),
);
foreach ($mainAliasGroups as $aliasGroup) {
	$keepKey = $aliasGroup[0];
	foreach ($aliasGroup as $aliasKey) {
		if (isset($registeredMainCodes[$aliasKey])) { $keepKey = $aliasKey; break; }
	}
	foreach ($aliasGroup as $aliasKey) {
		if ($aliasKey != $keepKey) unset($fieldHtml[$aliasKey]);
	}
}
render_fields_grid($render_result, $fieldHtml, array(), 2);

if ($image != '' && file_exists('uploads/' . $image)) echo "<div class='text-center'><img src='uploads/$image' alt='$item_code image' width='100' height='100'></div>";
echo "</div>"; // end BIG (fields) column

echo "<div class='col-md-custom-small pl-2'>";
echo "<div class='mt-2'>"; // right side: attributes table
echo "<div id='itemsMainAttrsWrap' class='table-responsive pt-1 item-attrs-wrap'>";
//JP 13-4-2020
//items Params
// insert mode on
if ($item_id == '') {
	$queryParams = 'select itemparam_code,itemparam_name,Unit_Code,null as itemdt_value, ifnull(ItemParam_ValueSource,"TEXT") as ItemParam_ValueSource from itemsparam where ifnull(ItemParam_Type,"ATTRIBUTE") = "ATTRIBUTE"';
} else { // edit mode on

	$queryParams = 'select itemsparam.itemparam_code,itemsparam.itemparam_name,itemsparam.Unit_Code,itemdt_value, itemdt_id, ifnull(itemsparam.ItemParam_ValueSource,"TEXT") as ItemParam_ValueSource from itemsdt
												left join itemsparam on itemsdt.itemParam_code = itemsparam.itemParam_code
												where item_code = "' . $item_code . '" and ifnull(itemsparam.ItemParam_Type,"ATTRIBUTE") = "ATTRIBUTE"';
}

if ($family_code != '') {


	$queryParams = 'select itemsparam.itemparam_code,itemsparam.itemparam_name,itemsparam.Unit_Code,itemdt_value, itemdt_id, ifnull(itemsparam.ItemParam_ValueSource,"TEXT") as ItemParam_ValueSource from itemsdt
												left join itemsparam on itemsdt.itemParam_code = itemsparam.itemParam_code
												where item_code = "' . $item_code . '" and ifnull(itemsparam.ItemParam_Type,"ATTRIBUTE") = "ATTRIBUTE"';
	$resParams = mysqli_query($connection, $queryParams);
	$numPP = mysqli_num_rows($resParams);
	if ($numPP == 0) {
		$queryParams = "Select StructureItemParam_Code as itemparam_code, itemparam_name, ifnull(attribute_mandatory,0)
                                             as attribute_mandatory, Unit_Code, null as itemdt_value, ifnull(ItemParam_ValueSource,'TEXT') as ItemParam_ValueSource from StructureItemdt
                                      left join itemsparam on StructureItemParam_Code = itemsparam.itemParam_code
                                     where StructureItemdt_parent = 1
                                         and StructureItem_code = '$family_code' and ifnull(itemsparam.ItemParam_Type,'ATTRIBUTE') = 'ATTRIBUTE'";
	}
} else
	$queryParams = 'select itemparam_code,itemparam_name,Unit_Code,null as itemdt_value, ifnull(attribute_mandatory,0) as attribute_mandatory, ifnull(ItemParam_ValueSource,"TEXT") as ItemParam_ValueSource
                     from itemsparam where ifnull(ItemParam_Type,"ATTRIBUTE") = "ATTRIBUTE"';
// echo $queryParams;
if ($item_id != '') {
	// edit/view mode: only the attributes saved for this item (itemsdt), so their values can be updated here
	$queryParams = "select itemsdt.ItemParam_Code as itemparam_code, itemsparam.itemparam_name, itemsparam.Unit_Code, itemsdt.itemdt_value, itemsdt.ItemDt_ID as itemdt_id,
	                       ifnull(itemsparam.attribute_mandatory,0) as attribute_mandatory, ifnull(itemsparam.ItemParam_ValueSource,'TEXT') as ItemParam_ValueSource
	                  from itemsdt
	                  left join itemsparam on itemsparam.ItemParam_Code = itemsdt.ItemParam_Code
	                 where itemsdt.Item_Code = '" . mysqli_real_escape_string($connection, $item_code) . "'
	                   and ifnull(itemsparam.ItemParam_Type,'ATTRIBUTE') = 'ATTRIBUTE'
	                 order by itemsdt.ItemDt_ID";
} else {
	// insert mode: all the attribute parameters
	$queryParams = 'select itemparam_code,itemparam_name,Unit_Code,null as itemdt_value, null as itemdt_id, ifnull(attribute_mandatory,0) as attribute_mandatory, ifnull(ItemParam_ValueSource,"TEXT") as ItemParam_ValueSource
                     from itemsparam where ifnull(ItemParam_Type,"ATTRIBUTE") = "ATTRIBUTE"';
}
$queryParamRes = @mysqli_query($connection, $queryParams) or die(mysqli_error($connection));


echo '<table class="table table-bordered table-striped item-attrs-table">';


echo "<thead><tr>
										<th><span class='style1'>$attribute $code_label/$description</span></th>
										<th><span class='style1'>$value_label</span></th>
										<th><span class='style1'>$unit</span></th>
										<th><span class='style1'>$mandatory_label</span></th>
									</tr>
									</thead>";
$i = 0;
while ($paramRow = @mysqli_fetch_array($queryParamRes)) {
	$itemdt_id = '';
	$numparamvalue = 0;
	extract($paramRow);

	/*	$getCountitemsdt = "Select count(*) from itemsdt where item_Code = '" . $item_code . "' and itemparam_code = '$itemparam_code'";
	$countitemsdt = mysqli_query($connection, $getCountitemsdt);
	$rowcountitemsdt  = mysqli_fetch_array($countitemsdt);

	if ($rowcountitemsdt[0] <= 0 && $family_code != '') {
		$getStrcutureparam = "Select StructureItemParam_Value from StructureItemdt where StructureItemdt_parent = 0
                               and StructureItem_code = '$family_code'
               and StructureItemParam_Code = '$itemparam_code'";
		$resultStrctParam = mysqli_query($connection, $getStrcutureparam);
		$numparam = mysqli_num_rows($resultStrctParam);
	} 
	else if($rowcountitemsdt[0] >0) {
		$getStrcutureparam = "Select itemdt_value from itemsdt where item_Code = '" . $item_code . "' and itemparam_code = '$itemparam_code'";
		$resultStrctParam = mysqli_query($connection, $getStrcutureparam);
		$numparam = mysqli_num_rows($resultStrctParam);
	}
	else $numparam = 0;
*/
	if ($family_code != '') {

		$getStrcutureparam = "Select itemdt_value from itemsdt where item_Code = '" . $item_code . "' and itemparam_code = '$itemparam_code'";
		$resultStrctParam = mysqli_query($connection, $getStrcutureparam);
		$numparam = mysqli_num_rows($resultStrctParam);
	//	if ($numparam == 0) {
			$getStrcutureparam = "Select StructureItemParam_Value from StructureItemdt where ifnull(StructureItemdt_parent,0) = 0
                               and StructureItem_code = '$family_code'
               and StructureItemParam_Code = '$itemparam_code'";
			$resultStrctParam = mysqli_query($connection, $getStrcutureparam);
			$numparam = mysqli_num_rows($resultStrctParam);
		//}
		$getStrcutureparamvalue = "Select StructureItemParam_Value from StructureItemdt where ifnull(StructureItemdt_parent,0) = 0
		and StructureItem_code = '$family_code'
and StructureItemParam_Code = '$itemparam_code' and ifnull(StructureItemParam_Value,'') <> ''";
		$resultStrctParamvalue = mysqli_query($connection, $getStrcutureparamvalue);
		$numparamvalue = mysqli_num_rows($resultStrctParamvalue);
	} else {
		$getStrcutureparam = "Select itemdt_value from itemsdt where item_Code = '" . $item_code . "' and itemparam_code = '$itemparam_code'";
		$resultStrctParam = mysqli_query($connection, $getStrcutureparam);
		$numparam = mysqli_num_rows($resultStrctParam);
	}


	$getStrcutureparam2 = "Select itemdt_value from itemsdt where item_Code = '" . $item_code . "' and itemparam_code = '$itemparam_code'";
	$resultStrctParam2 = mysqli_query($connection, $getStrcutureparam2);
	$rowdtitem = mysqli_fetch_array($resultStrctParam2);
	$itemdt_value = $rowdtitem[0];
	echo "<tr>";

	echo "<td class='grid-cell-nowrap'><span class='style9'>$itemparam_code  -  $itemparam_name</span>
										<input type='hidden' name='attrcode[$i]' id='attrcode[$i]' value='$itemparam_code'>
										<input type='hidden' name='attrid[$i]' id='attrid[$i]' value='$itemdt_id'></td>

										<td class='grid-cell-nowrap'>  ";
    $paramValueSource = itemAttributeNormalizeValueSource(isset($ItemParam_ValueSource) ? $ItemParam_ValueSource : '', $itemparam_code);
    $attrOnchange = ($item_id != '') ? "setAttrs($i)" : '';
    if ($numparam > 0 && ($numparamvalue > 0 || $family_code == '')) {
        echo "<span class='grid-single-control'>";
        if ($item_id != '') echo "<select name='attrval[$i]' id='attrval[$i]' class='roundedtext_amortization_medium' onchange='setAttrs($i)'>";
        else echo "<select name='attrval[$i]' id='attrval[$i]' class='roundedtext_amortization_medium'>";
        echo "<option value=''></option>";
        while ($rowStructparm = mysqli_fetch_array($resultStrctParam)) {
            $optValue = $rowStructparm[0];
            $selected = ($itemdt_value == $optValue) ? ' selected' : '';
            echo "<option value='" . htmlspecialchars($optValue, ENT_QUOTES) . "'$selected>" . htmlspecialchars($optValue, ENT_QUOTES) . "</option>";
        }
        echo "</select></span>";
    } else {
        echo renderItemAttributeValueControl($connection, $inputClass, "attrval[$i]", "attrval[$i]", $itemdt_value, $paramValueSource, $itemparam_code, $status, $attrOnchange, $family_code, true);
    }

	echo "</td>";
	$attributeMandatoryDisplay = ($attribute_mandatory == 1) ? $itemsmain_attrmandatoryyes_label : '';
	echo "<td class='grid-cell-nowrap'><span class='style9'>$Unit_Code</span><input type='hidden' name='attrunit[$i]'id='attrunit[$i]' value='$Unit_Code'></td>
	<td class='grid-cell-nowrap'><span class='style9'>$attributeMandatoryDisplay</span><input type='hidden' name='attribute_mandatory[$i]'id='attribute_mandatory[$i]' value='$attribute_mandatory'></td>
									</tr>";
	$i++;
}
$totalattr = $i - 1;

echo "<input type='hidden' value='$totalattr' id='attrnumber'>";
echo "</table>";
echo "</div >";
// Add Attribute: only when editing an existing item, opens the Attributes tab to add a new one
if ($item_id != '' && $mainmode == 'edit' && $HideMenu != 1) {
	$addAttrTabJs = htmlspecialchars(json_encode((string)$attributes), ENT_QUOTES);
	$addAttrLabel = htmlspecialchars(!empty($add_attribute_label) ? $add_attribute_label : 'Add Attribute', ENT_QUOTES);
	echo "<div class='text-right mt-1'>
		<button type='button' class='btn-top btn-top-system' id='btnAddAttribute' onclick='tab_($addAttrTabJs, \"\"); return false;' title='$addAttrLabel'>
		<i class='fa fa-plus' aria-hidden='true'></i><span>$addAttrLabel</span></button>
	</div>";
}
echo "</div>"; // end attributes table
echo "</div>"; // end SMALL (attributes-only) column
echo "</div>"; // end main tab split row

if ($Production_extraInfo == 1) {
	$itemsProdInfoFieldHtml = array();
	$itemsProdInfoFieldHtml['itemsmain_reducer'] = "<span class='style1'>$reducer</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemreducer' value='" . htmlspecialchars($txtitemreducer, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_retarder'] = "<span class='style1'>$retarder</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemretarder' value='" . htmlspecialchars($txtitemretarder, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_gloss'] = "<span class='style1'>$Gloss</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemgloss' value='" . htmlspecialchars($txtitemgloss, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_adhesion'] = "<span class='style1'>$Adhesion</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemAdhesion' value='" . htmlspecialchars($txtitemAdhesion, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_alkali'] = "<span class='style1'>$Alkali</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemAlkali' value='" . htmlspecialchars($txtitemAlkali, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_scuff'] = "<span class='style1'>$Scuff</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemscuff' value='" . htmlspecialchars($txtitemscuff, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_shade'] = "<span class='style1'>$Shade</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemShade' value='" . htmlspecialchars($txtitemShade, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_strength'] = "<span class='style1'>$Strength</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemStrength' value='" . htmlspecialchars($txtitemStrength, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_packing'] = "<span class='style1'>$Packing</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='txtitemPacking' value='" . htmlspecialchars($txtitemPacking, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_viscositydirect'] = "<span class='style1'>$Viscositydirect</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='itemViscosityDirect' value='" . htmlspecialchars($itemViscosityDirect, ENT_QUOTES) . "'>
		</div>";
	$itemsProdInfoFieldHtml['itemsmain_viscosityreduced'] = "<span class='style1'>$Viscosityreduced</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='itemViscosityReduced' value='" . htmlspecialchars($itemViscosityReduced, ENT_QUOTES) . "'>
		</div>";

	$itemsProdInfoRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($itemsProdInfoRenderResult, $itemsProdInfoFieldHtml, array());
}
$tabs->end();
$tabs->start("$others");
/* Others tab action bar: Add Item / Generate Barcode, removed, kept restorable
echo "<div class='row no-gutters tab-actions-bar'>";
echo "<div class='col-md-12'><button type='button' class='btn-top btn-top-warm enter-as-tab-btn' id='btnAdd' name='btnAdd' onclick='addItemUnit(); return false;' title='$itemsAddItemButton' ><i class='fa fa-plus-circle' aria-hidden='true'></i><span> $itemsAddItemButton</span></button>";
if (($FI_ItemsApp == 1 and $item_id == '') or  ($FI_ItemsMod == 1  and $item_id != ''))
	echo "<button type='button' class='btn-top btn-top-success enter-as-tab-btn' id='generate' name='generate' onclick='generatebarcode2(); return false;' title='$itemsGenerateBarcodeButton'><i class='fa fa-plus-circle' aria-hidden='true'></i><span> $itemsGenerateBarcodeButton</span></button>";
echo "</div></div>";
*/

echo "<div class='row pl-1 no-gutters' style='display:flex;align-items:flex-start;flex-wrap:wrap;'>";
echo "<div class='pr-2' style='flex:0 0 54%;max-width:54%;'>";

$othersCol1FieldHtml = array();

$othersCol1FieldHtml['itemsotherstab_code'] = "<span class='style1'>{$FieldArray['itemsotherstab_code']['FieldLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' type='text' name='item_code2' value='$item_code2' readonly style='width:80%;'>
	</div>";

$othersCol1FieldHtml['itemsotherstab_desc'] = "<span class='style1'>{$FieldArray['itemsotherstab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' style='width:90%;' type='text' name='item_desc2' value='$item_desc2' readonly>
	</div>";

$othersCol1FieldHtml['itemsotherstab_curr'] = "<span class='style1'>{$FieldArray['itemsotherstab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' type='text' name='item_cur2' value='$item_cur2' readonly style='width:80%;'>
	</div>";

$othersCol1FieldHtml['itemsotherstab_disporder'] = "<span class='style1'>$disporder{$FieldArray['itemsotherstab_disporder']['MandatoryLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' type='text' name='item_disporder' value='$item_disporder' maxlength='30' size='20' style='width:80%;'>
	</div>";

$othersCol1FieldHtml['itemsotherstab_sgan'] = "<span class='style1'>$itemssgan_label{$FieldArray['itemsotherstab_sgan']['MandatoryLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' style='width:80%;' type='text' name='item_sgan' value='" . htmlspecialchars($item_sgan, ENT_QUOTES) . "' maxlength='30' size='15'>
	</div>";

$othersCol1FieldHtml['itemsotherstab_unit'] = "<span class='style1'>{$FieldArray['itemsotherstab_unit']['FieldLabel']}{$FieldArray['itemsotherstab_unit']['MandatoryLabel']}</span><div class='lookup-wrap'>
		<input class='$inputClass' style='width:14%;' type='text' name='item_unitsales' value='$item_unitsales' size='10' maxlength='20' readonly>
		<img class='ml-1' src='img/openlist.png' title='$itemsselectunittip_label' border='0' onclick=\"showlistitemUnit(1);\">
		</div>";

$othersCol1FieldHtml['itemsotherstab_quantity'] = "<span class='style1'>{$FieldArray['itemsotherstab_quantity']['FieldLabel']}{$FieldArray['itemsotherstab_quantity']['MandatoryLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' style='width:18%;' type='text' name='item_quantity' value='$item_quantity' size='10' maxlength='10'>
		</div>";

$othersCol1FieldHtml['itemsotherstab_altunit'] = "<div style='display:flex;flex-direction:column;width:100%;min-width:0;'>
		<div class='field-row'><span class='style1'>$itemsalternativeunit_label{$FieldArray['itemsotherstab_altunit']['MandatoryLabel']}</span><div class='lookup-wrap'>
		<input class='$inputClass' style='width:18%;' type='text' name='item_unitpurchase' value='$item_unitpurchase' size='10' maxlength='20'>
		<img class='ml-1' src='img/openlist.png' title='$itemsselectunittip_label' border='0' onclick=\"showlistitemUnit(3);\">
	</div></div>
		<div class='field-row'><span class='style1'>$itemsalternativeunit_label Qty</span><div class='field-control-wrap'>
		<input class='$inputClass' style='width:18%;' type='text' name='item_altunitqty' value='$item_altunitqty' size='10' maxlength='10'>
	</div></div>
	</div>";

$othersCol1FieldHtml['itemsotherstab_country'] ="<span class='style1'>$itemsCountry_label{$FieldArray['itemsotherstab_country']['MandatoryLabel']}</span><div class='lookup-wrap'>
		<input class='$inputClass' style='width:18%;' type='text' name='item_country' value='$item_country' size='10' maxlength='20'>
		<img class='ml-1' src='img/openlist.png' title='$itemsselectcountrytip_label' border='0' onclick=\"showlistcountry(1);\">
	</div>";

// $othersCol1FieldHtml['itemsotherstab_quality'] = "<span class='style1'>$itemsQuality_label{$FieldArray['itemsotherstab_quality']['MandatoryLabel']}</span><div class='lookup-wrap'>
// 		<input class='$inputClass' style='width:18%;' type='text' name='item_quality' value='$item_quality' size='10' maxlength='20'>
// 	</div>";

$othersCol1FieldHtml['itemsotherstab_volume'] = "<span class='style1'>$volume{$FieldArray['itemsotherstab_volume']['MandatoryLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' style='width:24%' type='text' name='item_volume' value='" . htmlspecialchars($item_volume, ENT_QUOTES) . "' maxlength='30' size='20'>
		</div>";

$othersCol1FieldHtml['itemsotherstab_gweight'] = "<span class='style1'>$gweight{$FieldArray['itemsotherstab_gweight']['MandatoryLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' style='width:24%;' type='text' name='item_weight' value='" . htmlspecialchars($item_weight, ENT_QUOTES) . "' maxlength='30' size='9'>
		</div>";

$othersCol1FieldHtml['itemsotherstab_netweight'] = "<span class='style1'>$netweight{$FieldArray['itemsotherstab_netweight']['MandatoryLabel']}</span><div class='field-control-wrap'>
		<input class='$inputClass' style='width:24%;' type='text' name='item_netweight' value='" . htmlspecialchars($item_netweight, ENT_QUOTES) . "' maxlength='30' size='10'>
	</div>";

$othersCol1FieldHtml['itemsotherstab_color'] = "<span class='style1'>$color{$FieldArray['itemsotherstab_color']['MandatoryLabel']}</span><div class='field-control-wrap'>
		<input type='text' name='item_color' value='$item_color' class='$inputClass color' style='width:80%;'>
	</div>";

$queritemclass = "Select itemclass_code from itemclass";
$resultitemclass = mysqli_query($connection, $queritemclass);
ob_start();
echo "<select class='$inputClass' name='itemclass' id='itemclass'>
	<option value='' " . ($itemclass == '' ? "selected" : "") . "></option>";
while ($rowitemclass = mysqli_fetch_array($resultitemclass)) {
	echo "<option value='$rowitemclass[0]'";
	if ($itemclass == $rowitemclass[0]) echo " selected ";
	echo  "> $rowitemclass[0] </option>";
}
echo "</select>";
$othersCol1FieldHtml['itemsotherstab_class'] = "<span class='style1'>$itemsotherstab_class{$FieldArray['itemsotherstab_class']['MandatoryLabel']}</span><div class='field-control-wrap'>" . ob_get_clean() . "</div>";

$checkedAsset = $item_fixedasset == 1 ? 'checked' : '';
$othersCol1FieldHtml['itemsotherstab_fixedasset'] = "<label class='chk-label'><input type='hidden' name='item_fixedasset' id='item_fixedasset' value='" . (int)$item_fixedasset . "'><input type='checkbox' name='asset_fixed' id='asset_fixed' onclick='set_fixedasset()' $checkedAsset $statusdisabled><span class='style1'>Fixed Asset</span></label>";
$assetTypeOptions = "<option value=''></option>";
$assetTypeFound = false;
$assetTypesQuery = "SELECT d.setupparameterdt_code AS asset_code, d.setupparameterdt_name AS asset_name
    FROM setupparametersdt d
    INNER JOIN setupparameters s ON s.setupparameter_id = d.setupparameter_id
    WHERE UPPER(TRIM(s.setupparameter_code)) = 'ASSETTYPE'
      AND (d.setupparameterdt_country_code IS NULL OR TRIM(d.setupparameterdt_country_code) = '')
    ORDER BY d.setupparameterdt_name, d.setupparameterdt_code";
$assetTypesRes = mysqli_query($connection, $assetTypesQuery);
if ($assetTypesRes) while ($assetTypeRow = mysqli_fetch_assoc($assetTypesRes)) {
    $assetCode = $assetTypeRow['asset_code'];
    $selected = strtoupper($assetCode) == strtoupper($item_assettype_code) ? 'selected' : '';
    if ($selected) $assetTypeFound = true;
    $assetTypeOptions .= "<option value='" . htmlspecialchars($assetCode, ENT_QUOTES, 'UTF-8') . "' $selected>" . htmlspecialchars($assetTypeRow['asset_name'], ENT_QUOTES, 'UTF-8') . "</option>";
}
if ($item_assettype_code != '' && !$assetTypeFound) {
    $assetText = htmlspecialchars($item_assettype_code, ENT_QUOTES, 'UTF-8');
    $assetTypeOptions .= "<option value='$assetText' selected>$assetText</option>";
}
$assetDisplay = $item_fixedasset == 1 ? '' : 'none';
$othersCol1FieldHtml['itemsotherstab_assettype'] = "<div id='assetTypeFieldWrapper' style='display:$assetDisplay'><span class='style1'>Asset Type</span><div class='field-control-wrap'><select class='$inputClass' name='item_assettype_code' id='item_assettype_code' $statusdisabled>$assetTypeOptions</select></div></div>";

if ($Module_BPPlan == 1) {
	$queryInv = "select InvoiceAddress_Code, InvoiceAddress_description from InvoiceAddress_Type order by InvoiceAddress_Code;";
	$resInv = mysqli_query($connection, $queryInv) or die(mysqli_error($connection));
	ob_start();
	echo "<select class='$inputClass' name='item_invoiceType' id='item_invoiceType'>
	<option value='' " . ($item_invoiceType == '' ? 'selected' : '') . "></option>";
	while ($rowInv = mysqli_fetch_array($resInv))
		echo "<option value='$rowInv[0]' " . ($item_invoiceType == $rowInv[0] ? 'selected' : '') . ">$rowInv[1]</option>";
	echo "</select>";
	$othersCol1FieldHtml['itemsotherstab_invoicetype'] = "<span class='style1'>$itemsotherstab_invoicetype{$FieldArray['itemsotherstab_invoicetype']['MandatoryLabel']}</span><div class='field-control-wrap'>" . ob_get_clean() . "</div>";
} else echo "<input type='hidden' name='item_isCatalogue' id='item_isCatalogue' value='$item_isCatalogue'><input type='hidden' name='item_isFees' id='item_isFees' value='$item_isFees'><input type='hidden' name='item_invoiceType' id='item_invoiceType' value='$item_invoiceType'>";

if ($item_gift == '') $item_gift = 0;
if ($Module_BPPlan == 1) {
	$queryGift = "select itemGift_number, itemGift_name from itemGift order by itemGift_number";
	$resGift = @mysqli_query($connection, $queryGift) or die(mysqli_error($connection));
	ob_start();
	echo "<select class='$inputClass' name='item_gift' id='item_gift' $statusdisabled>
	<option value='0' " . ($item_gift == '0' ? 'selected' : '') . "></option>";
	while ($rowGift = @mysqli_fetch_array($resGift)) {
		echo "<option value='$rowGift[0]' " . ($item_gift == $rowGift[0] ? 'selected' : '') . ">$rowGift[1]</option>";
	}
	echo "</select>";
	$othersCol1FieldHtml['itemsotherstab_itemgift'] = "<span class='style1'>$ItemGift{$FieldArray['itemsotherstab_itemgift']['MandatoryLabel']}</span><div class='field-control-wrap'>" . ob_get_clean() . "</div>";
} else echo "<input type='hidden' name='item_gift' id='item_gift' value='$item_gift'>";

$itemTypeSelected = strtoupper(trim((string)$itemtype));
echo "<input type='hidden' name='item_none' value='$item_none'><input type='hidden' name='item_wafers' value='$item_wafers'>
<input type='hidden' name='item_biscuits' value='$item_biscuits'><input type='hidden' name='reverse_production' value='$reverse_production'><input type='hidden' name='item_pack' value='$item_pack'><input type='hidden' name='item_production' id='item_production' value='$item_production'>";
$queryItemTypeOptions = "select dt.setupparameterdt_code, dt.setupparameterdt_name
	from setupparametersdt dt
	join setupparameters t on t.setupparameter_id = dt.setupparameter_id
	where upper(t.setupparameter_code) = 'ITEMTYPE'
	order by dt.setupparameterdt_id";
$resultItemTypeOptions = mysqli_query($connection, $queryItemTypeOptions);
   
ob_start();
echo "<select class='$inputClass' name='itemtype' id='itemtype' onchange='Refreshpage2(this.value);' $statusdisabled>";
echo "<option value=''></option>";
if ($resultItemTypeOptions && mysqli_num_rows($resultItemTypeOptions) > 0) {
	while ($rowItemType = mysqli_fetch_row($resultItemTypeOptions)) {
		$itemTypeCode = strtoupper(trim((string)$rowItemType[0]));
		$itemTypeLabel = htmlspecialchars($rowItemType[1], ENT_QUOTES);
		echo "<option value='" . htmlspecialchars($itemTypeCode, ENT_QUOTES) . "' " . ($itemTypeSelected == $itemTypeCode ? 'selected' : '') . ">$itemTypeLabel</option>";
	}
}
echo "</select>";
$othersCol1FieldHtml['itemsotherstab_itemtype'] = "<span class='style1'>$itemsotherstab_itemtype{$FieldArray['itemsotherstab_itemtype']['MandatoryLabel']}</span><div class='field-control-wrap'>" . ob_get_clean() . "</div>";

$othersCol1RenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
render_fields_grid($othersCol1RenderResult, $othersCol1FieldHtml, array_keys($othersCol1FieldHtml), 1);

echo "</div>";


echo "<div class='pl-2' style='flex:0 0 28%;max-width:28%;background:none;'>";

$othersCol2FieldHtml = array();

$othersCol2FieldHtml['itemsotherstab_lastsubseq'] = "<span class='style1'>$itemsotherstab_lastsubseq{$FieldArray['itemsotherstab_lastsubseq']['MandatoryLabel']}</span><div class='field-control-wrap'><input class='$inputClass' style='width:70%;' type='text' id='last_SubItemSeq' name='last_SubItemSeq' value='" . htmlspecialchars($last_SubItemSeq, ENT_QUOTES) . "' maxlength='30' size='10'></div>";

$othersCol2FieldHtml['itemsotherstab_sequence'] = "<span class='style1'>$itemsotherstab_sequence{$FieldArray['itemsotherstab_sequence']['MandatoryLabel']}</span><div class='field-control-wrap'><input class='$inputClass' style='width:70%;' type='text' id='item_subsequence' name='item_subsequence' value='" . htmlspecialchars($item_subsequence, ENT_QUOTES) . "' maxlength='30' size='10'></div>";

ob_start();
echo "<label class='style1 mb-0'><input $statusdisabled type='radio' name='cost' value='0' ";
if ($cost == 0) echo 'checked';
echo "> Cost</label><label class='style1 mb-0'><input $statusdisabled type='radio' name='cost' value='1' ";
if ($cost == 1) echo 'checked';
echo "> FIFO</label><label class='style1 mb-0'><input $statusdisabled type='radio' name='cost' value='2' ";
if ($cost == 2) echo 'checked';
echo "> LIFO</label><label class='style1 mb-0'><input $statusdisabled type='radio' name='cost' value='3' ";
if ($cost == 3) echo 'checked';
echo "> FEFO</label>";
$othersCol2FieldHtml['itemsotherstab_avgcost'] = "<span class='style1'>$avgcost</span><div class='field-control-wrap'>" . ob_get_clean() . "</div>";

ob_start();
if (($FI_ItemsApp == 1 and $item_id == '') or  ($FI_ItemsMod == 1  and $item_id != ''))
	echo "<span class='style1 barcode-label-btn'><input class='btn-top btn-top-success enter-as-tab-btn' type='button' value='$barcode1' onclick=\"generateBarcodee('$item_code');\"></span>{$FieldArray['itemsotherstab_barcode1']['MandatoryLabel']}";
else
	echo "<span class='style1'>$barcode1{$FieldArray['itemsotherstab_barcode1']['MandatoryLabel']}</span>";
echo "<div class='field-control-wrap'><input class='$inputClass' style='width:100%;' type=text name='item_barcode' id='item_barcode1' value='" . htmlspecialchars($item_barcode, ENT_QUOTES) . "' maxlength='20' size='20'>";
if ($Module_sizes == 1 && $Module_Color == 1) echo " <input class='btn-top btn-top-system' type='button' value='$print_barcode_label' onclick=\"CreateCustomeBarcode1(1)\">";
echo "</div>";
$othersCol2FieldHtml['itemsotherstab_barcode1'] = ob_get_clean();

ob_start();
if (($FI_ItemsApp == 1 and $item_id == '') or  ($FI_ItemsMod == 1  and $item_id != ''))
	echo "<span class='style1 barcode-label-btn'><input class='btn-top btn-top-success enter-as-tab-btn' type='button' value='$itemsotherstab_barcode2' onclick=\"generateBarcode('$item_code')\"></span>";
else
	echo "<span class='style1'>$itemsotherstab_barcode2</span>";
// Read-only mirror of the Main Page barcode 2 (distinct name/id so the Main Page field stays the only item_barcode2)
echo "<div class='field-control-wrap'><input class='$inputClass' style='width:100%;' type=text name='item_barcode2_mirror' id='item_barcode2_mirror' value='" . htmlspecialchars($item_barcode2, ENT_QUOTES) . "' maxlength='20' size='20' readonly>";
if ($Module_sizes == 1 && $Module_Color == 1) echo " <input class='btn-top btn-top-system' type='button' value='$print_barcode_label' onclick=\"CreateCustomeBarcode1(2)\">";
echo "</div>";
$othersCol2FieldHtml['itemsotherstab_barcode2'] = ob_get_clean();

ob_start();
if (($FI_ItemsApp == 1 and $item_id == '') or  ($FI_ItemsMod == 1  and $item_id != ''))
	echo "<span class='style1 barcode-label-btn'><input class='btn-top btn-top-success enter-as-tab-btn' type='button' value='$barcode3' onclick=\"generateBarcodeee('$item_code');\"></span>{$FieldArray['itemsotherstab_barcode3']['MandatoryLabel']}";
else
	echo "<span class='style1'>$barcode3{$FieldArray['itemsotherstab_barcode3']['MandatoryLabel']}</span>";
echo "<div class='field-control-wrap'><input class='$inputClass' style='width:100%;' type=text name='item_barcode3' id='item_barcode3' value='" . htmlspecialchars($item_barcode3, ENT_QUOTES) . "' maxlength='20' size='20'>";
if ($Module_sizes == 1 && $Module_Color == 1) echo " <input class='btn-top btn-top-system' type='button' value='$print_barcode_label' onclick=\"CreateCustomeBarcode1(2)\">";
echo "</div>";
$othersCol2FieldHtml['itemsotherstab_barcode3'] = ob_get_clean();

if ($GeneratedLines == '') $GeneratedLines = 1;
if (($FI_ItemsApp == 1 and $item_id == '') or  ($FI_ItemsMod == 1  and $item_id != ''))
	$othersCol2FieldHtml['itemsotherstab_generatedlines'] = "<span class='style1'>$itemsgeneratedline_label{$FieldArray['itemsotherstab_generatedlines']['MandatoryLabel']}</span><div class='field-control-wrap'><input class='$inputClass' style='width:100%;' name='GeneratedLines' value='$GeneratedLines' maxlength='10'></div>";

$othersCol2FieldHtml['itemsotherstab_codeexp'] = "<span class='style1'>$codeexp{$FieldArray['itemsotherstab_codeexp']['MandatoryLabel']}</span><div class='field-control-wrap'><input class='$inputClass' type='text' name='item_codeexport' id='item_codeexport' value='$item_codeexport' style='font-size:12px;width:100%;'></div>";

$othersCol2RenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
render_fields_grid($othersCol2RenderResult, $othersCol2FieldHtml, array_keys($othersCol2FieldHtml), 1);

/* Export descriptions hidden per request.
echo "<input class='$inputClass' type='text' name='item_descriptionexporten' id='item_descriptionexporten' value='$item_descriptionexporten'>";
echo "<input class='$inputClass' type='text' name='item_descriptionexportar' id='item_descriptionexportar' value='$item_descriptionexportar'>";
echo "<input class='$inputClass' type='text' name='item_descriptionexportfr' id='item_descriptionexportfr' value='$item_descriptionexportfr'>";
*/
echo "<input type='hidden' name='item_descriptionexporten' id='item_descriptionexporten' value='" . htmlspecialchars($item_descriptionexporten, ENT_QUOTES) . "'>";
echo "<input type='hidden' name='item_descriptionexportar' id='item_descriptionexportar' value='" . htmlspecialchars($item_descriptionexportar, ENT_QUOTES) . "'>";
echo "<input type='hidden' name='item_descriptionexportfr' id='item_descriptionexportfr' value='" . htmlspecialchars($item_descriptionexportfr, ENT_QUOTES) . "'>";
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ? 'https://'
    : 'http://';

$host = $_SERVER['HTTP_HOST'];
$basePath = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');

$itemsInfoBaseUrl = $protocol . $host . $basePath . '/ItemsInfo.php';

$qrDbName = $_SESSION['dbName'];

$qrSignature = hash_hmac(
    'sha256',
    $item_code . '|' . $qrDbName,
    $config['api_signing_key']
);

$data = $itemsInfoBaseUrl
    . "?itemcode=" . urlencode($item_code)
    . "&db=" . urlencode($qrDbName)
    . "&sig=" . urlencode($qrSignature);
$filePath = "./uploads/qrcode" . $item_code . ".png";
$frameSize = 3;
$pixelSize = 10;
QRcode::png($data, $filePath, $errorCorrectionLevel, $pixelSize, $frameSize);
echo "<div class='col-md-12 text-center pt-1'><img src='" . $filePath . "' style='width:72px; height:72px' /></div>";
echo "</div>";

echo "<div class='pl-2' style='flex:0 0 18%;max-width:18%;'>";

$othersCol3FieldHtml = array();

$othersCol3FieldHtml['itemsotherstab_nonstock'] = "<label class='chk-label'><input type='hidden' name='nonstock_item' value='$nonstock_item'><input type='checkbox' name='nonstock' onclick='set_nonstock()'; " . ($nonstock_item == 1 ? ' checked ' : '') . " $statusdisabled><span class='style1'>$nonstock_item_label</span></label>";
$othersCol3FieldHtml['itemsotherstab_serialno'] = "<label class='chk-label'><input type='hidden' name='item_withserialno' value='$item_withserialno'><input type='checkbox' name='serial_chk' onclick='set_serial()'; " . ($item_withserialno == 1 ? ' checked ' : '') . " $statusdisabled><span class='style1'>$item_serialno</span></label>";
$othersCol3FieldHtml['itemsotherstab_mplreel'] = "<label class='chk-label'><input type='hidden' name='item_withmplreel' value='$item_withmplreel'><input type='checkbox' name='mplreel_chk' onclick='set_mplreel()'; " . ($item_withmplreel == 1 ? ' checked ' : '') . " $statusdisabled><span class='style1'>$item_mplreel</span></label>";
/* Others tab checkbox column: Evaluate Qty Unit / TTC Include / Print Item / Mobile / Promotion / Show In Sales Report, removed, kept restorable
$othersCol3FieldHtml['itemsotherstab_evaluateqty'] = "<label class='chk-label'><input type='hidden' name='EvaluateQtyUnit' value='$EvaluateQtyUnit'><input type='checkbox' name='evaluate_chk' onclick='set_evaluate()'; " . ($EvaluateQtyUnit == 1 ? ' checked ' : '') . " $statusdisabled><span class='style1'>$evaluateqtyunit</span></label>";
$othersCol3FieldHtml['itemsotherstab_ttcinclude'] = "<label class='chk-label'><input type='hidden' name='ttc_include' value='$ttc_include'><input type='checkbox' name='ttc_chk' onclick='set_ttc()'; $selectedttc $statusdisabled><span class='style1'>$ttcinclude</span></label>";
$othersCol3FieldHtml['itemsotherstab_printitem'] = "<label class='chk-label'><input type='hidden' name='item_print' value='$item_print'><input type='checkbox' name='print_item' onclick='set_printitem()'; $selectedprintitem $statusdisabled><span class='style1'>$print_item</span></label>";
$othersCol3FieldHtml['itemsotherstab_mobile'] = "<label class='chk-label'><input type='checkbox' name='itemmobile' id='itemmobile' value='$itemmobile' " . ($itemmobile == '1' ? 'checked' : '') . " onclick=\"setChkd(this.id);\"><span class='style1'>$itemsotherstab_mobile</span></label>";
$othersCol3FieldHtml['itemsotherstab_promotion'] = "<label class='chk-label'><input type='hidden' name='item_promotion' value='$item_promotion'><input type='checkbox' name='promo_chk' onclick=\"set_promotion('1')\"; " . ($item_promotion == 1 ? ' checked ' : '') . " $statusdisabled><span class='style1'>$promotion</span></label>";
$othersCol3FieldHtml['itemsotherstab_showreport'] = "<label class='chk-label'><input type='hidden' name='Item_showInSalesReport' value='$Item_showInSalesReport'><input type='checkbox' name='showInSalesReport' onClick='set_showInSalesReport()'" . ($Item_showInSalesReport == 1 ? ' checked' : '') . "><span class='style1'>$itemsotherstab_showreport</span></label>";
*/
if ($Module_ClientDiscount == 1) {
	$othersCol3FieldHtml['itemsotherstab_withdiscount'] = "<label class='chk-label'><input type='checkbox' name='Item_withdisc' value='$Item_withdisc' onClick='set_Item_withdisc()' " . ($Item_withdisc == 1 ? ' checked' : '') . "><span class='style1'>$itemsotherstab_withdiscount</span></label>";
} else echo "<input type='hidden' name='Item_withdisc' id='Item_withdisc' value='$Item_withdisc'>";
if ($Module_BPPlan == 1) {
	if ($item_isCatalogue == '') $item_isCatalogue = 0;
	if ($item_isFees == '') $item_isFees = 0;
	$othersCol3FieldHtml['itemsotherstab_catalogue'] = "<label class='chk-label'><input type='checkbox' name='item_isCatalogue' id='item_isCatalogue' value='$item_isCatalogue' onclick=\"setChkd(this.id);\" " . ($item_isCatalogue == 1 ? 'checked' : '') . " $statusdisabled><span class='style1'>$itemsotherstab_catalogue</span></label>";
	$othersCol3FieldHtml['itemsotherstab_handlingfees'] = "<label class='chk-label'><input type='checkbox' name='item_isFees' id='item_isFees' value='$item_isFees' onclick=\"setChkd(this.id);\" " . ($item_isFees == 1 ? 'checked' : '') . " $statusdisabled><span class='style1'>$itemsotherstab_handlingfees</span></label>";
}
if ($item_production == 1) $othersCol3FieldHtml['itemsotherstab_semifinished'] = "<label class='chk-label'><input type='checkbox' name='finished_chk' onclick='set_finished()'; $selectedsemifinished $statusdisabled><span class='style1'>$itemsotherstab_semifinished</span></label>";

$othersCol3RenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
render_fields_grid($othersCol3RenderResult, $othersCol3FieldHtml, array_keys($othersCol3FieldHtml), 1);

echo "</div>";
echo "</div>";
$tabs->end();
if ($HideMenu != 1) {
	$tabs->start("$itemoption");

	$itemOptionFieldHtml = array();
	$itemOptionFieldHtml['itemsoptiontab_code'] = "<span class='style1'>{$FieldArray['itemsoptiontab_code']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_code9' value='$item_code9' readonly>
			</div>";
	$itemOptionFieldHtml['itemsoptiontab_desc'] = "<span class='style1'>{$FieldArray['itemsoptiontab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_desc9' value='$item_desc9' readonly>
			</div>";
	$itemOptionFieldHtml['itemsoptiontab_curr'] = "<span class='style1'>{$FieldArray['itemsoptiontab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_cur9' value='$item_cur9' readonly>
			</div>";

	if ($module_costcent == '0') {
		echo "<input type='hidden' name='costcent_code' value='$costcent_code' readonly size='17'><input type='hidden' name='costcent_name' value='$costcent_name' readonly size='37'>";
	} else if ($module_costcent == '1') {
		ob_start();
		$safeCostcentCodeDisplay = htmlspecialchars($costcent_code != '' ? $costcent_code . ($costcent_name != '' ? ' - ' . $costcent_name : '') : '', ENT_QUOTES);
		echo "<span class='style1'>{$FieldArray['itemsoptiontab_costcenter']['FieldLabel']}</span>
	<div class='lookup-wrap'>
		<input type='hidden' name='costcent_code' id='costcent_code' value='" . htmlspecialchars($costcent_code, ENT_QUOTES) . "'>
		<input type='hidden' name='costcent_name' id='costcent_name' value='" . htmlspecialchars($costcent_name, ENT_QUOTES) . "'>
		<input class='$inputClass' style='background-color:white;flex:1 1 auto;max-width:none;' type='text' id='costcent_code_display' value='$safeCostcentCodeDisplay' readonly>";
		if ($mainmode != '') echo "<img class='ml-1' src='img/openlist.png' title='$itemsselectcostcentertip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistcostcentercode(6); '>";
		else echo "&nbsp;";
		echo "</div>";
		$itemOptionFieldHtml['itemsoptiontab_costcenter'] = ob_get_clean();
	}
	if ($module_project == '0') {
		echo "<input type='hidden' name='project_code' value='$project_code' readonly size='15'><input type='hidden' name='project_name' value='$project_name' readonly size='37'>";
	} else if ($module_project == '1') {
		ob_start();
		$safeProjectCodeDisplay = htmlspecialchars($project_code != '' ? $project_code . ($project_name != '' ? ' - ' . $project_name : '') : '', ENT_QUOTES);
		echo "<span class='style1'>{$FieldArray['itemsoptiontab_project']['FieldLabel']}</span>
	<div class='lookup-wrap'>
		<input type='hidden' name='project_code' id='project_code' value='" . htmlspecialchars($project_code, ENT_QUOTES) . "'>
		<input type='hidden' name='project_name' id='project_name' value='" . htmlspecialchars($project_name, ENT_QUOTES) . "'>
		<input class='$inputClass' style='background-color:white;flex:1 1 auto;max-width:none;' type='text' id='project_code_display' value='$safeProjectCodeDisplay' readonly>";
		if ($mainmode != '') echo "<img class='ml-1' src='img/openlist.png' title='$itemsselectprojecttip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistprojects(8); '>";
		else echo "&nbsp;";
		echo "</div>";
		$itemOptionFieldHtml['itemsoptiontab_project'] = ob_get_clean();
	}
	$itemOptionFieldHtml['itemsoptiontab_lastprice'] = "<span class='style1'>{$FieldArray['itemsoptiontab_lastprice']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='item_lastcostprice' value='$item_lastcostprice' maxlength='30'>
			</div>";

	ob_start();
	$safeWarehouseCodeDisplay = htmlspecialchars($warehouse_code != '' ? $warehouse_code . ($warehouse_desc != '' ? ' - ' . $warehouse_desc : '') : '', ENT_QUOTES);
	echo "<span class='style1'>{$FieldArray['itemsoptiontab_warehouse']['FieldLabel']}</span>
	<div class='lookup-wrap'>
		<input type='hidden' name='warehouse_code' id='warehouse_code' value='" . htmlspecialchars($warehouse_code, ENT_QUOTES) . "'>
		<input type='hidden' name='warehouse_desc' id='warehouse_desc' value='" . htmlspecialchars($warehouse_desc, ENT_QUOTES) . "'>
		<input class='$inputClass' type='text' id='warehouse_code_display' value='$safeWarehouseCodeDisplay' style='flex:1 1 auto;max-width:none;'
			onfocus='this.select();'
			oninput=\"document.getElementById('warehouse_code').value=this.value; document.getElementById('warehouse_desc').value='';\"
			onblur=\"var self=this; setTimeout(function(){ var _c=document.getElementById('warehouse_code').value; var _d=document.getElementById('warehouse_desc').value; self.value = _c + (_d ? ' - ' + _d : ''); },20);\">";
	if ($mainmode != '') echo "<img class='ml-1' src='img/openlist.png' title='$itemsselectwarehousetip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistwarehouse(6); '>";
	echo "</div>";
	$itemOptionFieldHtml['itemsoptiontab_warehouse'] = ob_get_clean();

	ob_start();
	$safeSupplierCodeDisplay = htmlspecialchars($supplier_code != '' ? $supplier_code . ($supplier_name != '' ? ' - ' . $supplier_name : '') : '', ENT_QUOTES);
	echo "<span class='style1'>{$FieldArray['itemsoptiontab_supplier']['FieldLabel']}</span>
	<div class='lookup-wrap'>
		<input type='hidden' name='supplier_code' id='supplier_code' value='" . htmlspecialchars($supplier_code, ENT_QUOTES) . "'>
		<input type='hidden' name='supplier_name' id='supplier_name' value='" . htmlspecialchars($supplier_name, ENT_QUOTES) . "'>
		<input class='$inputClass' style='background-color:white;flex:1 1 auto;max-width:none;' type='text' id='supplier_code_display' value='$safeSupplierCodeDisplay' readonly>";
	if ($mainmode != '') echo "<img class='ml-1' src='img/openlist.png' title='$itemsselectsuppliertip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistsupplier(1); '>";
	echo "</div>";
	$itemOptionFieldHtml['itemsoptiontab_supplier'] = ob_get_clean();

	$itemOptionFieldHtml['itemsoptiontab_sellingprice'] = "<span class='style1'>{$FieldArray['itemsoptiontab_sellingprice']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass itemsellPW' type='text' name='item_sellingprice' value='$sellingprice1' onchange='Setprices(10);' maxlength='30'>
			</div>";
	$itemOptionFieldHtml['itemsoptiontab_minimumprice'] = "<span class='style1'>{$FieldArray['itemsoptiontab_minimumprice']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_minimumprice' value='$item_minimumprice' maxlength='30'>
			</div>";
	$itemOptionFieldHtml['itemsoptiontab_discount'] = "<span class='style1'>{$FieldArray['itemsoptiontab_discount']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_discountper' value='$item_discountper'>
			</div>";
	$itemOptionFieldHtml['itemsoptiontab_costpercent'] = "<span class='style1'>{$FieldArray['itemsoptiontab_costpercent']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass itemOpI' style='background-color:white;' type='text' name='item_costper' value='$item_costper'>
			</div>";
	$itemOptionFieldHtml['itemsoptiontab_fixedcost'] = "<span class='style1'>{$FieldArray['itemsoptiontab_fixedcost']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass itemOpI' style='background-color:white;' type='text' name='item_fixedcost' value='$item_fixedcost' maxlength='30'>
			</div>";

	$itemOptionRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($itemOptionRenderResult, $itemOptionFieldHtml, array());
	/* Arabic description hidden per request.
	echo "<input class='$inputClass' type='text' name='item_descriptionf1' value='" . htmlspecialchars($item_descriptionf1, ENT_QUOTES) . "' maxlength='100'>";
	*/
	echo "<input type='hidden' name='item_descriptionf1' value='" . htmlspecialchars($item_descriptionf1, ENT_QUOTES) . "'>";
	$tabs->end();
}
if ($FI_SellingPriceInItems == 1) {
	$tabs->start("$sellingprice");
	// Start row10
	echo "<div class='row no-gutters tab-actions-bar'>
		<div class='col-md-12'>
			<button type='button' class='btn-top btn-top-warm enter-as-tab-btn' id='btnHistory' name='btnHistory' onclick='ViewHistory(); return false;' title='$itemsHistoryButton'><i class='fa fa-clock-o' aria-hidden='true'></i><span> $itemsHistoryButton</span></button>
		</div>
	</div>"; // end row 10
	
	// row11
	$sellingPriceFieldHtml = array();
	$sellingPriceFieldHtml['itemssellingtab_code'] = "<span class='style1'>{$FieldArray['itemssellingtab_code']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='item_code3' value='$item_code3' readonly>
			</div>";
	$sellingPriceFieldHtml['itemssellingtab_desc'] = "<span class='style1'>{$FieldArray['itemssellingtab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='item_desc3' value='$item_desc3' readonly>
			</div>";
	$sellingPriceFieldHtml['itemssellingtab_curr'] = "<span class='style1'>{$FieldArray['itemssellingtab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='item_cur3' value='$item_cur3' readonly>
			</div>";

	// row12
	$sellingPriceFieldHtml['itemssellingtab_transfer'] = "<span class='style1'>{$FieldArray['itemssellingtab_transfer']['FieldLabel']}</span><div class='field-control-wrap'>"
		. "<select class='$inputClass' name='transfer'>
				<option value=''>&nbsp;</option>
				<option value='1'" . ($transfer == 1 ? " selected " : "") . ">I</option>
				<option value='2'" . ($transfer == 2 ? " selected " : "") . ">II</option>
				<option value='3'" . ($transfer == 3 ? " selected " : "") . ">III</option>
				<option value='4'" . ($transfer == 4 ? " selected " : "") . ">IV</option>
				<option value='5'" . ($transfer == 5 ? " selected " : "") . ">V</option>
				<option value='6'" . ($transfer == 6 ? " selected " : "") . ">VI</option>
			</select>
		 </div>";

	$sellingPriceFieldHtml['itemssellingtab_modifyingsellpr'] = "<span class='style1'>{$FieldArray['itemssellingtab_modifyingsellpr']['FieldLabel']}</span><div class='field-control-wrap'>
			<input type='hidden' name='Item_ModifySellingPrice' value='$Item_ModifySellingPrice'>
			<input type='checkbox' name='sel_chk' onclick='set_sel()'; " . ($Item_ModifySellingPrice == 1 ? " checked " : "") . " $statusdisabled>
			</div>";

	$sellingPriceFieldHtml['itemssellingtab_lastcost'] = "<span class='style1'>{$FieldArray['itemssellingtab_lastcost']['FieldLabel']}</span><div class='field-control-wrap'>
		<input class='mr-1' type='checkbox' name='last_cost' onclick='Chk_Last();' " . ($lastcost == 1 ? " checked " : "") . " $statusdisabled>
	</div>";

	if ($Module_BPPlan == 1) {
		$BPfunc = "setBP('$DecimalBase');";
		$sellingPriceFieldHtml['itemssellingtab_businesspoint'] = "<span class='style1'>{$FieldArray['itemssellingtab_businesspoint']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='item_businessPoint' id='item_businessPoint' value='$item_businessPoint' onkeyup=\"setBP('$DecimalBase');\">
			</div>";
	} else {
		echo "<input type='hidden' name='item_businessPoint' id='item_businessPoint' value='$item_businessPoint' >";
	}

	$sellingPriceRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($sellingPriceRenderResult, $sellingPriceFieldHtml, array());



	
	echo "<div class='row selling-price-grid selling-price-grid-header' >
	<div class='col-md-2 field-col px-2'><div class='field-row mb-2'><span class='selling-price-grid-header-label'>$sellingprice</span></div></div>
	<div class='col-md-1 field-col px-2'><div class='field-row mb-2'><span class='selling-price-grid-header-label'>{$FieldArray['itemssellingtab_curr']['FieldLabel']}</span></div></div>
	<div class='col-md-2 field-col px-2'><div class='field-row mb-2'><span class='selling-price-grid-header-label'>$sellingprice $base1</span></div></div>
	<div class='col-md-2 field-col px-2'><div class='field-row mb-2'><span class='selling-price-grid-header-label'>$sellingprice $base2</span></div></div>
	<div class='col-md-2 field-col px-2'><div class='field-row mb-2'><span class='selling-price-grid-header-label'>{$FieldArray['itemssellingtab_businesspoint']['FieldLabel']}</span></div></div>
</div>";

	$sellingPriceSlotLabels = array('I' => 'I', 'II' => 'II', 'III' => 'III', 'IV' => 'IV', 'V' => 'V', 'VI' => 'VI', 'VII' => 'VII');
	$querySellingPriceLabels = "select dt.setupparameterdt_code, dt.setupparameterdt_name
		from setupparametersdt dt
		join setupparameters t on t.setupparameter_id = dt.setupparameter_id
		where upper(t.setupparameter_code) = 'SELLINGPRICE'";
	$resultSellingPriceLabels = mysqli_query($connection, $querySellingPriceLabels);
	if ($resultSellingPriceLabels) {
		while ($rowSellingPriceLabel = mysqli_fetch_row($resultSellingPriceLabels)) {
			if (isset($sellingPriceSlotLabels[$rowSellingPriceLabel[0]])) {
				$sellingPriceSlotLabels[$rowSellingPriceLabel[0]] = $rowSellingPriceLabel[1];
			}
		}
	}

	$sellingPriceRows = array(
		array($sellingPriceSlotLabels['I'], 1, $sellingprice1, $sellingprice1base1, $sellingprice1base2, $item_businessPt1, $currency1),
		array($sellingPriceSlotLabels['II'], 2, $sellingprice2, $sellingprice2base1, $sellingprice2base2, $item_businessPt2, $currency2),
		array($sellingPriceSlotLabels['III'], 3, $sellingprice3, $sellingprice3base1, $sellingprice3base2, $item_businessPt3, $currency3),
		array($sellingPriceSlotLabels['IV'], 4, $sellingprice4, $sellingprice4base1, $sellingprice4base2, $item_businessPt4, $currency4),
		array($sellingPriceSlotLabels['V'], 5, $sellingprice5, $sellingprice5base1, $sellingprice5base2, $item_businessPt5, $currency5),
		array($sellingPriceSlotLabels['VI'], 6, $sellingprice6, $sellingprice6base1, $sellingprice6base2, $item_businessPt6, $currency6),
		array($sellingPriceSlotLabels['VII'], 7, $sellingprice7, $sellingprice7base1, $sellingprice7base2, $item_businessPt7, $currency7)
	);

	foreach ($sellingPriceRows as $sellingPriceRow) {
		$priceLabel = htmlspecialchars($sellingPriceRow[0], ENT_QUOTES);
		$priceIndex = $sellingPriceRow[1];
		$priceValue = htmlspecialchars($sellingPriceRow[2], ENT_QUOTES);
		$base1Value = htmlspecialchars($sellingPriceRow[3], ENT_QUOTES);
		$base2Value = htmlspecialchars($sellingPriceRow[4], ENT_QUOTES);
		$businessPointValue = htmlspecialchars($sellingPriceRow[5], ENT_QUOTES);
		$currencyValue = $sellingPriceRow[6];
		$priceField = 'sellingprice' . $priceIndex;
		$base1Field = 'sellingprice' . $priceIndex . 'base1';
		$base2Field = 'sellingprice' . $priceIndex . 'base2';
		$businessPointField = 'item_businessPt' . $priceIndex;
		$currencyField = 'currency' . $priceIndex;

		echo "<div class='row pl-1 no-gutters selling-price-grid'>
	<div class='col-md-2 px-2 field-col'>
		<div class='field-row mb-2'>
			<span class='style1'>$priceLabel</span>
			<div class='field-control-wrap'>
				<input class='$inputClass' style='width:80%;' type='text' name='$priceField' id='$priceField' value='$priceValue' onchange=\"Setprices($priceIndex);$BPfunc\">
			</div>
		</div>
	</div>
	<div class='col-md-1 px-2 field-col'>
		<div class='field-row mb-2'>
			<div class='field-control-wrap'>" . renderItemsSellingCurrencySelect($connection, $query_currency, $inputClass, $currencyField, $currencyValue, $currency, $priceField, $base1Field, $base2Field) . "</div>
		</div>
	</div>
	<div class='col-md-2 px-2 field-col'>
		<div class='field-row mb-2'>
			<div class='field-control-wrap'>
				<input class='$inputClass' style='width:80%;' type='text' name='$base1Field' value='$base1Value' onchange='Setpricesbase(1,$priceIndex);'>
			</div>
		</div>
	</div>
	<div class='col-md-2 px-2 field-col'>
		<div class='field-row mb-2'>
			<div class='field-control-wrap'>
				<input class='$inputClass' style='width:80%;' type='text' name='$base2Field' value='$base2Value' onchange='Setpricesbase(2,$priceIndex);'>
			</div>
		</div>
	</div>
	<div class='col-md-2 px-2 field-col'>
		<div class='field-row mb-2'>
			<div class='field-control-wrap'>
				<input class='inputBox-clean' style='width:80%;' type='text' name='$businessPointField' id='$businessPointField' value='$businessPointValue' readonly>
			</div>
		</div>
	</div>
</div>";
	}

	$tabs->end();
}


if ($HideMenu != 1) {
	$tabs->start("$attributes");

	/* Attributes tab action bar: Copy Attribute button, removed, kept restorable
	echo "<div class='row no-gutters tab-actions-bar'>
	<div class='col-md-12'>
	  <button type='button' class='btn-top btn-top-system enter-as-tab-btn' id='cpyAdd' name='cpyAdd' onclick='copyAttrPAram(); return false;' title='{$ButtonArray[103]['ButtonTitle']}' >
	  <i class='fa fa-clone' aria-hidden='true'></i><span>{$ButtonArray[103]['ButtonLabel']}</span></button>

	</div>
	</div>";
	*/
	$attributesFieldHtml = array();
	$attributesFieldHtml['itemsattributestab_code'] = "<span class='style1'>{$FieldArray['itemsattributestab_code']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='item_code4' value='$item_code4' readonly>
			</div>";
	$attributesFieldHtml['itemsattributestab_desc'] = "<span class='style1'>{$FieldArray['itemsattributestab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='item_desc4' value='$item_desc4' readonly>
			</div>";
	$attributesFieldHtml['itemsattributestab_curr'] = "<span class='style1'>{$FieldArray['itemsattributestab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='item_cur4' value='$item_cur4' readonly>
			</div>";

	$attributesRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($attributesRenderResult, $attributesFieldHtml, array());

if ($ItemDt_ID != '' && $actionmode != 'submitattribute') {

	$query = "select itemsdt.ItemParam_Code,itemdt_value,itemsparam.Unit_Code,ItemParam_Name, ifnull(itemsparam.ItemParam_ValueSource,'TEXT') as ItemParam_ValueSource, ifnull(itemsparam.ItemParam_Type,'ATTRIBUTE') as ItemParam_Type from itemsdt   left join itemsparam on itemsparam.ItemParam_Code=itemsdt.ItemParam_Code where ItemDt_ID='" . $ItemDt_ID . "'";
	$result = @mysqli_query($connection, $query)  or die(mysqli_error($connection));
	while ($row = @mysqli_fetch_array($result)) {
		$attribute_code = $row[0];
		$attribute_value = $row[1];
		$attribute_unit = $row[2];
		$attribute_desc = $row[3];
		$attribute_value_source = isset($row[4]) ? $row[4] : 'TEXT';
		$cls_loaded = (isset($row[5]) && $row[5] == 'CLASSIFICATION');
		if ($cls_loaded) { $cls_code = $row[0]; $cls_value = $row[1]; $cls_unit = $row[2]; $cls_desc = $row[3]; $cls_source = $attribute_value_source; $attribute_code = ''; $attribute_value = ''; $attribute_unit = ''; $attribute_desc = ''; $attribute_value_source = 'TEXT'; }
	}
}

echo "<div id='tablespan' class='table-responsive pt-2' style='min-height: 85px;'>
		<table class='table table-bordered table-striped mb-0'>
		<thead><tr height='22px'>
			<th style='width:1%;white-space:nowrap;'>&nbsp;&nbsp;</th>
			<th align='center'><span class='style1'>$attribute $code_label/$description{$FieldArray['attribute_code']['MandatoryLabel']}</span></th>
			<th align='center'><span class='style1'>$value_label{$FieldArray['attribute_value']['MandatoryLabel']}</span></th>
			<th align='center'><span class='style1'>$unit{$FieldArray['attribute_unit']['MandatoryLabel']}</span></th>
		</tr></thead><tbody>";
echo "<tr style='background-color:#f8fbfc;'>";
echo "<td align='center' class='grid-cell-nowrap' style='width:1%;'><i class='fa fa-circle-check pa-row-ico' onclick='SaveChanges(2); return false;' title='{$ButtonArray[2]['ButtonTitle']}'></i><i class='fa fa-rotate-left pa-row-ico' onclick='cleardetail(); return false;' title='{$ButtonArray[3]['ButtonTitle']}'></i></td>";
$attributeCodeDisplay = htmlspecialchars(trim($attribute_code) . (trim($attribute_desc) !== '' ? ' - ' . $attribute_desc : ''), ENT_QUOTES);
echo "<td class='grid-cell-nowrap'><div class='lookup-wrap grid-inline-control'>
	<input type='hidden' name='attribute_code' id='attribute_code' value='$attribute_code'>
	<input type='hidden' name='attribute_desc' id='attribute_desc' value='$attribute_desc'>
	<input class='roundedtext_amortization_medium' type='text' id='attribute_code_display' value='$attributeCodeDisplay' style='width:88%;' onfocus='this.select();' oninput=\"document.getElementById('attribute_code').value=this.value;document.getElementById('attribute_desc').value='';\" onblur=\"var self=this; setTimeout(function(){ var _c=document.getElementById('attribute_code').value; var _d=document.getElementById('attribute_desc').value; self.value=_c+(_d?' - '+_d:''); },20);\">";
if ($mainmode != '')
	echo "<span><img src='img/openlist.png' title='$itemsselectparametertip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistitemparam(); ' /></span>";
echo "</div></td>";
$attributeValueControl = renderItemAttributeValueControl($connection, $inputClass, 'attribute_value', 'attribute_value', $attribute_value, isset($attribute_value_source) ? $attribute_value_source : 'TEXT', $attribute_code, $status, '', '', true);
echo "<td class='grid-cell-nowrap'>$attributeValueControl</td>";
echo "<td class='grid-cell-nowrap'><div class='grid-single-control'><input class='roundedtext_amortization_medium' type='text' name='attribute_unit' id='attribute_unit' value='$attribute_unit' $status maxlength='15' style='width:100%;text-align:left;' readonly onkeydown=\"if(event.key==='Enter'||event.keyCode===13){event.preventDefault();SaveChanges(2);}\"></div></td>";
echo "</tr>";

	$querydt = " select ItemDt_ID,itemsdt.ItemParam_Code,itemdt_value,unit_code,ItemParam_Name " .
		" from itemsdt " .
		" left join itemsparam on itemsparam.ItemParam_Code=itemsdt.ItemParam_Code " .

		" where Item_Code='" . $item_code . "' and ifnull(itemsparam.ItemParam_Type,'ATTRIBUTE') = 'ATTRIBUTE'";

	//echo $item_code;
	$resultdt = @mysqli_query($connection, $querydt)  or die(mysqli_error($connection));
	while ($rowsdt = @mysqli_fetch_row($resultdt)) {

		$ct += 1;

		if ($ct % 2 == 0)
			$Color = "style='background-color:" . $grid_color1 . "'";
		else
			$Color = "style='background-color:" . $grid_color2 . "'";


		echo "<tr " . $Color . " >";

		echo "	<td align='center' valign='center' style='width:1%;white-space:nowrap;'><i class='fa fa-pen pa-row-ico' onclick=UpdateDetail('" . $rowsdt[0] . "') title='$editrecord_label'></i>";

		echo "	<i class='fa fa-trash pa-row-ico' onclick=DeleteDetail('" . $rowsdt[0] . "') title='$deleterecord_label'></i></td>";
		echo "	<td align='left' width='35%'><span class='style15'>" . $rowsdt[1] . '   ' . $rowsdt[4] . "</span></td>";
		echo "	<td align='right' width='25%'><span class='style15'>" . $rowsdt[2] . "</span></td>";

		echo "	<td align='left' width='5%'><span class='style15'>" . $rowsdt[3] . "</span></td>";
		echo "</tr>";
	}

	echo "</tbody></table></div>";


	$tabs->end();
}



if ($HideMenu != 1) {
	// Classification tab: same table / same save as the attributes, but only the parameters of type CLASSIFICATION
	$tabs->start("$classification_tab");

	if (!isset($cls_code)) { $cls_code = ''; $cls_value = ''; $cls_unit = ''; $cls_desc = ''; $cls_source = 'TEXT'; }

	echo "<div id='tablespan' class='table-responsive pt-2' style='min-height: 85px;'>
			<table class='table table-bordered table-striped mb-0'>
			<thead><tr height='22px'>
				<th style='width:1%;white-space:nowrap;'>&nbsp;&nbsp;</th>
				<th align='center'><span class='style1'>$classification_tab $code_label/$description</span></th>
				<th align='center'><span class='style1'>$value_label</span></th>
				<th align='center'><span class='style1'>$unit</span></th>
			</tr></thead><tbody>";
	echo "<tr style='background-color:#f8fbfc;'>";
	echo "<td align='center' class='grid-cell-nowrap' style='width:1%;'><i class='fa fa-circle-check pa-row-ico' onclick='SaveClassification(); return false;' title='{$ButtonArray[2]['ButtonTitle']}'></i><i class='fa fa-rotate-left pa-row-ico' onclick='cleardetailclassification(); return false;' title='{$ButtonArray[3]['ButtonTitle']}'></i></td>";
	$classificationCodeDisplay = htmlspecialchars(trim($cls_code) . (trim($cls_desc) !== '' ? ' - ' . $cls_desc : ''), ENT_QUOTES);
	echo "<td class='grid-cell-nowrap'><div class='lookup-wrap grid-inline-control'>
		<input type='hidden' name='classification_code' id='classification_code' value='" . htmlspecialchars($cls_code, ENT_QUOTES) . "'>
		<input type='hidden' name='classification_desc' id='classification_desc' value='" . htmlspecialchars($cls_desc, ENT_QUOTES) . "'>
		<input class='roundedtext_amortization_medium' type='text' id='classification_code_display' value='$classificationCodeDisplay' style='width:88%;' onfocus='this.select();' oninput=\"document.getElementById('classification_code').value=this.value;document.getElementById('classification_desc').value='';\" onblur=\"var self=this; setTimeout(function(){ var _c=document.getElementById('classification_code').value; var _d=document.getElementById('classification_desc').value; self.value=_c+(_d?' - '+_d:''); },20);\">";
	if ($mainmode != '')
		echo "<span><img src='img/openlist.png' title='$itemsselectparametertip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistclassification(); ' /></span>";
	echo "</div></td>";
	$classificationValueControl = renderItemAttributeValueControl($connection, $inputClass, 'classification_value', 'classification_value', $cls_value, $cls_source, $cls_code, $status, '', '', true);
	echo "<td class='grid-cell-nowrap'>$classificationValueControl</td>";
	echo "<td class='grid-cell-nowrap'><div class='grid-single-control'><input class='roundedtext_amortization_medium' type='text' name='classification_unit' id='classification_unit' value='" . htmlspecialchars($cls_unit, ENT_QUOTES) . "' $status maxlength='15' style='width:100%;text-align:left;' readonly onkeydown=\"if(event.key==='Enter'||event.keyCode===13){event.preventDefault();SaveClassification();}\"></div></td>";
	echo "</tr>";

	$queryclassification = " select ItemDt_ID,itemsdt.ItemParam_Code,itemdt_value,itemsparam.Unit_Code,ItemParam_Name " .
		" from itemsdt " .
		" left join itemsparam on itemsparam.ItemParam_Code=itemsdt.ItemParam_Code " .
		" where Item_Code='" . $item_code . "' and itemsparam.ItemParam_Type = 'CLASSIFICATION'";
	$resultclassification = @mysqli_query($connection, $queryclassification) or die(mysqli_error($connection));
	$ctcls = 0;
	while ($rowscls = @mysqli_fetch_row($resultclassification)) {
		$ctcls += 1;
		if ($ctcls % 2 == 0)
			$ColorCls = "style='background-color:" . $grid_color1 . "'";
		else
			$ColorCls = "style='background-color:" . $grid_color2 . "'";
		echo "<tr " . $ColorCls . " >";
		echo "	<td align='center' valign='center' style='width:1%;white-space:nowrap;'><i class='fa fa-pen pa-row-ico' onclick=UpdateDetailClassification('" . $rowscls[0] . "') title='$editrecord_label'></i>";
		echo "	<i class='fa fa-trash pa-row-ico' onclick=DeleteDetailClassification('" . $rowscls[0] . "') title='$deleterecord_label'></i></td>";
		echo "	<td align='left' width='35%'><span class='style15'>" . $rowscls[1] . '   ' . $rowscls[4] . "</span></td>";
		echo "	<td align='right' width='25%'><span class='style15'>" . $rowscls[2] . "</span></td>";
		echo "	<td align='left' width='5%'><span class='style15'>" . $rowscls[3] . "</span></td>";
		echo "</tr>";
	}

	echo "</tbody></table></div>";

	$tabs->end();
}
$tabs->start("$pack");

echo "<div class='row no-gutters tab-actions-bar'>
	<div class='col-md-12'>
	<button type='button' class='btn-top btn-top-success enter-as-tab-btn' id='submitrecord' name='submitrecord' onclick='SaveChanges(5); return false;' title='{$ButtonArray[2]['ButtonTitle']}' $Insmode><i class='fa fa-paper-plane' aria-hidden='true'></i><span>{$ButtonArray[2]['ButtonLabel']}</span></button>
	<button type='button' class='btn-top btn-top-danger enter-as-tab-btn' id='clearbutton' name='clearbutton' onclick='cleardetailpack(); return false;' title='{$ButtonArray[3]['ButtonTitle']}' $Insmode><i class='fa fa-eraser' aria-hidden='true'></i><span>{$ButtonArray[3]['ButtonLabel']}</span></button>
	</div>
</div>";

if ($mainmode != 'view' && $mainmode != '') $class = 'mydate';
else $class = '';

$packFieldHtml = array();
$packFieldHtml['itemspacktab_code'] = "<span class='style1'>{$FieldArray['itemspacktab_code']['FieldLabel']}</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='item_code5' value='$item_code5' readonly>
		</div>";
$packFieldHtml['itemspacktab_desc'] = "<span class='style1'>{$FieldArray['itemspacktab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='item_desc5' value='$item_desc5' readonly>
		</div>";
$packFieldHtml['itemspacktab_quantityproduced'] = "<span class='style1'>{$FieldArray['itemspacktab_quantityproduced']['FieldLabel']}</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='Item_QtyToBeProduced' value='$Item_QtyToBeProduced'>
		</div>";

ob_start();
$safePackGroupCodeDisplay = htmlspecialchars($item_packgroupcode != '' ? $item_packgroupcode . ($item_packgroupname != '' ? ' - ' . $item_packgroupname : '') : '', ENT_QUOTES);
echo "<span class='style1'>{$FieldArray['itemspacktab_group']['FieldLabel']}</span>
	<div class='lookup-wrap'>
		<input type='hidden' name='item_packgroupcode' id='item_packgroupcode' value='" . htmlspecialchars($item_packgroupcode, ENT_QUOTES) . "'>
		<input type='hidden' name='item_packgroupname' id='item_packgroupname' value='" . htmlspecialchars($item_packgroupname, ENT_QUOTES) . "'>
		<input class='$inputClass' type='text' id='item_packgroupcode_display' value='$safePackGroupCodeDisplay' style='flex:1 1 auto;max-width:none;'
			onfocus='this.select();'
			oninput=\"document.getElementById('item_packgroupcode').value=this.value; document.getElementById('item_packgroupname').value='';\"
			onblur=\"var self=this; setTimeout(function(){ var _c=document.getElementById('item_packgroupcode').value; var _n=document.getElementById('item_packgroupname').value; self.value = _c + (_n ? ' - ' + _n : ''); },20);\">";
if ($mainmode != '') echo "<img class='ml-1' src='img/openlist.png' title='$itemsselectgrouptip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistgroups(5); '>";
else echo "&nbsp;";
echo "</div>";
$packFieldHtml['itemspacktab_group'] = ob_get_clean();

ob_start();
$safePackItemCodeDisplay = htmlspecialchars($item_packcode != '' ? $item_packcode . ($item_packdesc != '' ? ' - ' . $item_packdesc : '') : '', ENT_QUOTES);
echo "<span class='style1'>{$FieldArray['itemspacktab_packitem']['FieldLabel']}{$FieldArray['item_packcode']['MandatoryLabel']}</span>
	<div class='lookup-wrap'>
		<input type='hidden' name='item_packcode' id='item_packcode' value='" . htmlspecialchars($item_packcode, ENT_QUOTES) . "'>
		<input type='hidden' name='item_packdesc' id='item_packdesc' value='" . htmlspecialchars($item_packdesc, ENT_QUOTES) . "'>
		<input class='$inputClass' type='text' id='item_packcode_display' value='$safePackItemCodeDisplay' style='flex:1 1 auto;max-width:none;'
			onfocus='this.select();'
			oninput=\"document.getElementById('item_packcode').value=this.value; document.getElementById('item_packdesc').value='';\"
			onblur=\"var self=this; setTimeout(function(){ var _c=document.getElementById('item_packcode').value; var _d=document.getElementById('item_packdesc').value; self.value = _c + (_d ? ' - ' + _d : ''); },20);\">";
if ($mainmode != '') echo "<img class='ml-1' src='img/openlist.png' title='$itemsselectitempacktip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistitem(3); '>";
else echo "&nbsp;";
echo "</div>";
$packFieldHtml['itemspacktab_packitem'] = ob_get_clean();

ob_start();
$safePackWhCodeDisplay = htmlspecialchars($item_warehousecode != '' ? $item_warehousecode . ($item_warehousedesc != '' ? ' - ' . $item_warehousedesc : '') : '', ENT_QUOTES);
echo "<span class='style1'>{$FieldArray['itemspacktab_warehouse']['FieldLabel']}{$FieldArray['item_warehousecode']['MandatoryLabel']}</span>
	<div class='lookup-wrap'>
		<input type='hidden' name='item_warehousecode' id='item_warehousecode' value='" . htmlspecialchars($item_warehousecode, ENT_QUOTES) . "'>
		<input type='hidden' name='item_warehousedesc' id='item_warehousedesc' value='" . htmlspecialchars($item_warehousedesc, ENT_QUOTES) . "'>
		<input class='$inputClass' type='text' id='item_warehousecode_display' value='$safePackWhCodeDisplay' style='flex:1 1 auto;max-width:none;'
			onfocus='this.select();'
			oninput=\"document.getElementById('item_warehousecode').value=this.value; document.getElementById('item_warehousedesc').value='';\"
			onblur=\"var self=this; setTimeout(function(){ var _c=document.getElementById('item_warehousecode').value; var _d=document.getElementById('item_warehousedesc').value; self.value = _c + (_d ? ' - ' + _d : ''); },20);\">";
if ($mainmode != '') echo "<img class='ml-1' src='img/openlist.png' title='$itemsselectwarehousetip_label' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistwarehouse(3); '>";
else echo "&nbsp;";
echo "</div>";
$packFieldHtml['itemspacktab_warehouse'] = ob_get_clean();

$packFieldHtml['itemspacktab_curr'] = "<span class='style1'>{$FieldArray['itemspacktab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='item_cur5' value='$item_cur5' readonly>
		</div>";
$packFieldHtml['itemspacktab_qty'] = "<span class='style1'>{$FieldArray['itemspacktab_qty']['FieldLabel']}</span><div class='field-control-wrap'>
			<input class='$inputClass' style='text-align:right;' type='text' name='item_packqty' value='$item_packqty' $status maxlength='15'>
		</div>";
$packFieldHtml['itemspacktab_cost'] = "<span class='style1'>{$FieldArray['itemspacktab_cost']['FieldLabel']} %</span><div class='field-control-wrap'>
			<input class='$inputClass' style='text-align:right;' type='text' name='item_packcost' value='$item_packcost' $status maxlength='15'>
		</div>";
$packFieldHtml['itemspacktab_fromdate'] = "<span class='style1'>{$FieldArray['itemspacktab_fromdate']['FieldLabel']}</span><div class='field-control-wrap'>
			<input type='text' class='$inputClass par $class' name='item_packfromdate' value='$item_packfromdate' maxlength='20' readonly>
		</div>";
$packFieldHtml['itemspacktab_todate'] = "<span class='style1'>{$FieldArray['itemspacktab_todate']['FieldLabel']}</span><div class='field-control-wrap'>
			<input type='text' class='$inputClass par $class' name='item_packtodate' value='$item_packtodate' maxlength='20' readonly>
		</div>";
$packFieldHtml['itemspacktab_stage'] = "<span class='style1'>{$FieldArray['itemspacktab_stage']['FieldLabel']}</span><div class='field-control-wrap'>
			<input class='$inputClass' type='text' name='item_stage' value='$item_stage' $status maxlength='15'>
		</div>";

$packFieldHtml['itemspacktab_deductionIsper'] =
    "<span class='style1'>{$FieldArray['itemspacktab_deductionIsper']['FieldLabel']}</span>
    <div class='field-control-wrap'>
        <input type='hidden' name='deduction_per' value='$deduction_per'>

        <input class='mr-1' type='checkbox' name='deductionper'
        " . (($deduction_per == 1 || $deduction_per == '') ? "checked" : "") . "
        onclick='SetDeduction();'>

        <input class='$inputClass' type='text' name='deduction_amount'
        value='$deduction_amount' $status maxlength='15'>
    </div>";
$packFieldHtml['itemspacktab_iscalculated'] =
    "<span class='style1'>{$FieldArray['itemspacktab_iscalculated']['FieldLabel']}</span>
    <div class='field-control-wrap'>
        <input type='number' class='$inputClass' name='iscalculated' style='width:55px' value='$iscalculated' >

    </div>";

	

$packRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
render_fields_grid($packRenderResult, $packFieldHtml, array());

echo "<input type='hidden' name='item_packbarcode' value='$item_packbarcode' $status maxlength='20'>
<input type='hidden' name='item_promoqty' value='$item_promoqty' $status maxlength='15'>";
/* Promotion quantity field hidden per request.
echo "<input class='$inputClass' type='text' name='item_promoqty' value='$item_promoqty' $status maxlength='15'>";
*/

echo "<div class='row pl-1 no-gutters'><div id='tablespan' class='table-responsive pt-2' style='min-height:31px;'>
	<table class='table table-bordered table-striped mb-0'>
	<thead>
	<tr height='22px'>
		<th>&nbsp;</th>
		<th>&nbsp;</th>
		<th><span class='style1'>$Item $code_label/$description</span></th>
		<th align='center'><span class='style1'>$warehouse</span></th>
		<th align='center'><span class='style1'>$item_group</span></th>
		<th align='center'><span class='style1'>$Quantity</span></th>
		<th align='center'><span class='style1'>$cost_label %</span></th>
		<th align='center'><span class='style1'>$Stage</span></th>
		<th align='center'><span class='style1'>$itemspacktab_gridbarcode</span></th>
		<th align='center'><span class='style1'>$FromDate</span></th>
		<th align='center'><span class='style1'>$ToDate</span></th>
		<!-- Promotion quantity column hidden per request. -->
	</tr>
	</thead>";

if ($item_code != '') {
	$packdtIdSelect = $PackdtIdEnabled ? ",packdt.packdt_id" : ",0 as packdt_id";
	$packdtOrder = $PackdtIdEnabled ? " order by ifnull(packdt.packdt_seq,0),packdt.packdt_id" : "";
	$querydt = " select Item_CodePackDt,item_description,packdt.Warehouse_Code,warehouse.warehouse_name,PackDt_Quantity,PackDt_CostPercentage
			,date_format(PackDt_FromDate,'%d/%m/%Y')
			,date_format(PackDt_ToDate,'%d/%m/%Y')
			,Packdt_PromoQty,BARCODE, packdt.group_code,item_stage " . $packdtIdSelect .
		" from packdt " .
		" left join items on items.item_code=packdt.Item_CodePackDt " .
		" left join warehouse on warehouse.warehouse_code=packdt.Warehouse_Code " .
		" where packdt.Item_Code='" . $item_code . "'" . $packdtOrder;

	$resultdt = @mysqli_query($connection, $querydt)  or die(mysqli_error($connection));
	while ($rowsdt = @mysqli_fetch_row($resultdt)) {
		$ct += 1;
		if ($ct % 2 == 0)
			$Color = "style='background-color:" . $grid_color1 . "'";
		else
			$Color = "style='background-color:" . $grid_color2 . "'";

		echo "<tr " . $Color . ">";
		echo "	<td align='center' valign='center'><i class='fa fa-pen pa-row-ico' onclick=\"UpdateDetailPack('" . (int)$rowsdt[12] . "','" . $rowsdt[0] . "','" . $rowsdt[2] . "');\" title='$editrecord_label'></i></td>";
		echo "	<td align='center' valign='center'><i class='fa fa-trash pa-row-ico' onclick=\"DeleteDetailPack('" . (int)$rowsdt[12] . "','" . $rowsdt[0] . "','" . $rowsdt[2] . "');\" title='$deleterecord_label'></i></td>";
		echo "	<td align='left' ><span class='style15'>" . $rowsdt[0] . " - " . $rowsdt[1] . "&nbsp;&nbsp;&nbsp;</span></td>";
		echo "	<td align='left'><span class='style15'>" . $rowsdt[2] . " - " . $rowsdt[3] . "&nbsp;&nbsp;&nbsp;</span></td>";
		echo "	<td align='right'><span class='style15'>" . $rowsdt[10] . "</span></td>";
		echo "	<td align='right'><span class='style15'>" . $rowsdt[4] . "</span></td>";
		echo "	<td align='right'><span class='style15'>" . $rowsdt[5] . "</span></td>";
		echo "	<td align='right'><span class='style15'>" . $rowsdt[11] . "</span></td>";
		echo "	<td align='left'><span class='style15'>" . $rowsdt[9] . "</span></td>";
		echo "	<td align='left'><span class='style15'>" . $rowsdt[6] . "</span></td>";
		echo "	<td align='left'><span class='style15'>" . $rowsdt[7] . "</span></td>";
		// Promotion quantity column hidden per request.
		echo "</tr>";
	}
}
echo "</table></div></div>";

$tabs->end();
/* Manufactured Code tab hidden per request.
if ($HideMenu != 1) {

	$tabs->start("$manufacturedcode");

	if ($manufacture_code != '' && $actionmode != 'submitmanufacture') {

		$query = "select Item_ManufactureDesc,Item_ManufactureCode from itemmanufacture  where Item_ManufactureCode='" . $manufacture_code . "'";
		$result = @mysqli_query($connection, $query)  or die(mysqli_error($connection));
		while ($row = @mysqli_fetch_array($result)) {
			$manufacture_desc = $row[0];
			$manufacture_codePrv = $row[1];
		}
	}

	echo "<div class='row pl-1 no-gutters'>
		<div class='col-md-4 px-2 field-col'><div class='field-row mb-2'><span class='style1'>$code_label</span><div style='flex:1;min-width:0;display:flex;align-items:center;gap:4px;'><input class='$inputClass' type='text' name='item_code6' value='$item_code6' readonly style='border-color:#016a88;width:80%; height:28px; background-color:white;'></div></div></div>
		<div class='col-md-4 px-2 field-col'><div class='field-row mb-2'><span class='style1'>$description</span><div style='flex:1;min-width:0;display:flex;align-items:center;gap:4px;'><input class='$inputClass' type='text' name='item_desc6' value='$item_desc6' readonly style='border-color:#016a88;width:80%; height:28px; background-color:white;'></div></div></div>
		<div class='col-md-4 px-2 field-col'><div class='field-row mb-2'><span class='style1'>$currency_item</span><div style='flex:1;min-width:0;display:flex;align-items:center;gap:4px;'><input class='$inputClass' type='text' name='item_cur6' value='$item_cur6' readonly style='border-color:#016a88;width:80%; height:28px; background-color:white;'></div></div></div>
	</div>";

	echo "<div class='row pl-1 no-gutters'>
		<div class='col-md-4 px-2 field-col'><div class='field-row mb-2'><span class='style1'>$code_label{$FieldArray['manufacture_code']['MandatoryLabel']}</span><div style='flex:1;min-width:0;display:flex;align-items:center;gap:4px;'><input class='$inputClass' type='text' name='manufacture_code' id='manufacture_code' value='$manufacture_code' style='width:100%;height:24px;' maxlength=10><input type='hidden' name='manufacture_codePrv' value='$manufacture_codePrv' style='width:100px;height:20px;' maxlength=10></div></div></div>
		<div class='col-md-5 px-2 field-col'><div class='field-row mb-2'><span class='style1'>$description{$FieldArray['manufacture_desc']['MandatoryLabel']}</span><div style='flex:1;min-width:0;display:flex;align-items:center;gap:4px;'><input class='$inputClass' type='text' name='manufacture_desc' id='manufacture_desc' value='$manufacture_desc' style='width:100%;height:24px;' maxlength=60></div></div></div>
		<div class='col-md-2 px-2 field-col'><div class='field-row mb-2' style='justify-content:flex-start;gap:6px;'><button type='button' class='btn-top btn-top-success' id='submitrecord' name='submitrecord' onclick='SaveChanges(3); return false;' title='$submitrecord_label' $Insmode><i class='fa fa-paper-plane' aria-hidden='true'></i><span>$submit_button</span></button><button type='button' class='btn-top btn-top-danger' id='clearbutton' name='clearbutton' onclick='cleardetailmanu(); return false;' title='$itemscleardetailtip_label' $Insmode><i class='fa fa-eraser' aria-hidden='true'></i><span> $clear</span></button></div></div>
	</div>";

	echo "<div id='tablespan1' class='table-responsive pt-2' style='min-height:65px; background-color:white;'>
		<table class='table table-bordered table-striped mb-0'>
		<thead><tr height='25px'>
			<th style='width:60px;'>&nbsp;&nbsp;</th>
			<th align='center'><span class='style1'> $code_label{$FieldArray['manufacture_code']['MandatoryLabel']}</span></th>
			<th align='center'><span class='style1'>$description{$FieldArray['manufacture_desc']['MandatoryLabel']}</span></th>
		</tr></thead>";

	$querydt = " select Item_ManufactureCode,Item_ManufactureDesc " .
		" from itemmanufacture " .
		" where Item_Code='" . $item_code . "'";

	$resultdt = @mysqli_query($connection, $querydt)  or die(mysqli_error($connection));
	while ($rowsdt = @mysqli_fetch_row($resultdt)) {
		$ct += 1;
		if ($ct % 2 == 0)
			$Color = "style='background-color:" . $grid_color1 . "'";
		else
			$Color = "style='background-color:" . $grid_color2 . "'";

		echo "<tr " . $Color . " style='height:20px;'>";
		echo "	<td align='center' width='4%' valign='center'><span class='style15'><img src='img/button_edit.png'  onMouseOver=\"style.cursor='hand'\" onclick=\"UpdateDetailManufacture('" . $rowsdt[0] . "');\" title='$editrecord_label'  ></span>";
		echo "	<span class='style15'><img src='img/c_delete.png'  onMouseOver=\"style.cursor='hand'\" onclick=\"DeleteDetailManufacture('" . $rowsdt[0] . "');\" title='$deleterecord_label'  ></span></td>";
		echo "	<td align='left' width='42%'><span class='style15'>" . $rowsdt[0] . "</span></td>";
		echo "	<td align='left' width='50%'><span class='style15'>" . $rowsdt[1] . "</span></td>";
		echo "</tr>";
	}

	echo "</table></div>";

	$tabs->end();
}

*/
if ($FI_CostPriceInItems == 1 && $HideMenu != 1) {
	$tabs->start("$costprice");

	$costPriceCurrency = ($item_cur7 != '') ? $item_cur7 : $currency;
	// Default = the item's own currency, same as before; a user toggle (below) can override it for this view only -- nothing is persisted.
	if ($costpricecurrency == 'base2') $costPriceShowBase2 = true;
	else if ($costpricecurrency == 'base1') $costPriceShowBase2 = false;
	else $costPriceShowBase2 = ($costPriceCurrency == $base2);
	$costPriceBaseLabel = $costPriceShowBase2 ? $base2 : $base1;
	$costPriceAvgName = $costPriceShowBase2 ? 'avg2' : 'avg1';
	$costPriceAvgValue = $costPriceShowBase2 ? $avg2 : $avg1;
	$costPriceDecimal = $costPriceShowBase2 ? $DecimalBase2 : $DecimalBase1;

	$costPriceBase1BtnClass = $costPriceShowBase2 ? 'btn-top-system' : 'btn-top-success';
	$costPriceBase2BtnClass = $costPriceShowBase2 ? 'btn-top-success' : 'btn-top-system';

	echo "<div class='row no-gutters tab-actions-bar'>
		<div class='col-md-12'>
		  <input class='btn-top btn-top-warm enter-as-tab-btn' type='button' name='calcavg' value='$itemsCalcAvgButton' title='$itemsCalcAvgButton' onclick=\"CalculateAvg('$item_code','$currency')\" onmouseover=this.style.cursor='pointer'>
		  <input class='btn-top $costPriceBase1BtnClass enter-as-tab-btn' type='button' value='$base1' title='$base1' onclick=\"setCostPriceCurrency('base1')\">
		  <input class='btn-top $costPriceBase2BtnClass enter-as-tab-btn' type='button' value='$base2' title='$base2' onclick=\"setCostPriceCurrency('base2')\">
		</div>
	</div>";

	$costPriceFieldHtml = array();
	$costPriceFieldHtml['itemscostpricetab_code'] = "<span class='style1'>{$FieldArray['itemscostpricetab_code']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_code7' value='$item_code7' readonly>
			</div>";
	$costPriceFieldHtml['itemscostpricetab_desc'] = "<span class='style1'>{$FieldArray['itemscostpricetab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_desc7' value='$item_desc7' readonly>
			</div>";
	$costPriceFieldHtml['itemscostpricetab_curr'] = "<span class='style1'>{$FieldArray['itemscostpricetab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass currW' style='background-color:white;' type='text' name='item_cur7' value='$item_cur7' readonly>
			</div>";
	$costPriceFieldHtml['itemscostpricetab_wh'] = "<span class='style1'>{$FieldArray['itemscostpricetab_wh']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='WHCode'>
			</div>";
	$costPriceFieldHtml['itemscostpricetab_avgcost'] = "<span class='style1'>{$FieldArray['itemscostpricetab_avgcost']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' readonly name='$costPriceAvgName' value='$costPriceAvgValue'>
			</div>";

	$costPriceRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($costPriceRenderResult, $costPriceFieldHtml, array());
	if ($costPriceShowBase2) echo "<input type='hidden' name='avg1' value='$avg1'><input type='hidden' name='avg3' value='$avg3'>"; else echo "<input type='hidden' name='avg2' value='$avg2'><input type='hidden' name='avg3' value='$avg3'>";
	echo "<div id='tablespan' class='table-responsive pt-2' style='min-height: 38px; background-color: white;'>
		<table class='table table-bordered table-striped mb-0 cost-price-table'>
		<thead><tr height='25px'>";
	echo "<th><span class='style1'>$reference</span></th>";
	echo "<th align='center'><span class='style1'>$item_date</span></th>";
	echo "<th align='center'><span class='style1'>$code_label</span></th>";
	echo "<th align='center'><span class='style1'>$name</span></th>";
	echo "<th align='center'><span class='style1'>$currency_label</span></th>";
	echo "<th align='center'><span class='style1'>$cost_label</span></th>";
	echo "<th align='center'><span class='style1'>$cost_label</span></th>";
	echo "<th align='center'><span class='style1'>$wh</span></th>";
	echo "<th align='center'><span class='style1'>$Qty</span></th>";
	echo "<th align='center'><span class='style1'>$QtyRet</span></th>";
	echo "<th align='center'><span class='style1'>$Chg</span></th>";
	echo "<th align='center'><span class='style1'>$chg_r</span></th>";
	echo "<th align='center'><span class='style1'>$Chg $perunit</span></th>";
	echo "<th align='center'><span class='style1'>$expire</span></th>";
	echo "<th align='center'><span class='style1'>$discount_abr%</span></th>";
	echo "<th align='center'><span class='style1'>$Price</span></th>";
	echo "<th align='center'><span class='style1'>$Price</span></th>";
	echo "<th align='center'><span class='style1'>$discount_abr</span></th>";
	echo "<th align='center'><span class='style1'>$discount_abr</span></th>";
	echo "</tr></thead>";


	if ($item_code != '') {


		$subquery = "select Purchase_Reference,date_format(purchasesdt.Purchase_Date,'%d/%m/%Y'),
		purchasesdt.Supplier_code,
		suppliers.ledger_name,
		purchasesdt.Currency_Code," .
			" (PurchaseDt_Price - (PurchaseDt_DiscountAmount/PurchaseDt_Quantity) - (PurchaseDt_Price*PurchaseDt_DiscountPer/100) + (PurchaseDt_Charges/PurchaseDt_Quantity))
					,Warehouse_Code,PurchaseDt_Quantity, " .
			" PurchaseDt_QuantityReturn,PurchaseDt_ChargesBase1,PurchaseDt_ChargesBase1R,PurchaseDt_ChargesBase2,PurchaseDt_ChargesBase2R,PurchaseDt_ChargesBase1/PurchaseDt_Quantity, " .
			" PurchaseDt_ChargesBase2/PurchaseDt_Quantity,date_format(PurchaseDt_ExpireDate,'%d/%m/%Y'),PurchaseDt_DiscountPer,PurchaseDt_Price,PurchaseDt_PriceBase1,PurchaseDt_PriceBase2, " .
			" PurchaseDt_DiscountAmount,PurchaseDt_DiscountBase1,PurchaseDt_DiscountBase2,purchasesdt.Purchase_Date " .
			" from purchasesdt " .
			" inner join purchases on purchases.purchase_id=purchasesdt.purchase_id " .
			" inner join suppliers on suppliers.ledger_number=purchasesdt.Supplier_code " .
			" where item_code='" . $item_code . "' and purchases.journal_type='PI' and if('$usercostcent' = '', true,purchasesdt.Costcent_code ='$usercostcent')";
		//" order by purchasesdt.Purchase_Date desc";

		/*$subquery=$subquery." UNION ".
				" select production_reference as PURCHASE_Reference,
				date_format(productiondt.production_Date,'%d/%m/%Y'),
				'RAW' as Supplier_code,'RAW' as ledger_name,
				productiondt.Currency_Code,
				(productionDt_cost),
				productiondt.Warehouse_Code,
				productionDt_Quantity as PurchaseDt_Quantity,
				0 as PurchaseDt_QuantityReturn,
				0 as  PurchaseDt_ChargesBase1,
				0 as PurchaseDt_ChargesBase1R,
				0 as PurchaseDt_ChargesBase2,
				0 as PurchaseDt_ChargesBase2R,0 , 0,date_format(ProductionDt_ExpireDate,'%d/%m/%Y'),0 as PurchaseDt_DiscountPer,
				ProductionDt_cost as PurchaseDt_Price,
				ProductionDt_costbase1 as PurchaseDt_PriceBase1,
				ProductionDt_costbase2 as PurchaseDt_PriceBase2,
				0 as PurchaseDt_DiscountAmount,
				0 as PurchaseDt_DiscountBase1,
				0 as PurchaseDt_DiscountBase2,
				production.Production_Date as Purchase_Date
				from productiondt
			inner join production on production.production_id=productiondt.production_id
			where (productiondt.item_code='".$item_code."') ";*/

		$subquery = $subquery . " UNION " .
			" select production_reference as PURCHASE_Reference,
				date_format(production.production_Date,'%d/%m/%Y'),
				'Prod' as Supplier_code,'Prod' as ledger_name,
				production.Currency_Code,
				(Production_Total/production_Quantity),
				production.Warehouse_Code,
				production_Quantity as PurchaseDt_Quantity,
				0 as PurchaseDt_QuantityReturn,
				0 as  PurchaseDt_ChargesBase1,
				0 as PurchaseDt_ChargesBase1R,
				0 as PurchaseDt_ChargesBase2,
				0 as PurchaseDt_ChargesBase2R,0 , 0,date_format(Production_ExpireDate,'%d/%m/%Y'),0 as PurchaseDt_DiscountPer,
				Production_Total as PurchaseDt_Price,
				Production_Totalbase1/production_Quantity as PurchaseDt_PriceBase1,
				Production_Totalbase2/production_Quantity as PurchaseDt_PriceBase2,
				0 as PurchaseDt_DiscountAmount,
				0 as PurchaseDt_DiscountBase1,
				0 as PurchaseDt_DiscountBase2,
				production.Production_Date as Purchase_Date
				from  production
				where (production.item_code='" . $item_code . "') ";
		$subquery = $subquery . "  and if('$usercostcent' = '', true,production.Costcenter_code ='$usercostcent')";

		$subquery = $subquery . "	order by Purchase_Date desc";

		$resultsub = @mysqli_query($connection, $subquery)  or die(mysqli_error($connection));

		while ($rowsub = @mysqli_fetch_row($resultsub)) {
			$ct += 1;
			if ($ct % 2 == 0)
				$Color = "style='background-color:" . $grid_color1 . "'";
			else
				$Color = "style='background-color:" . $grid_color2 . "'";

			echo '<tr ' . $Color . ' height="20px" >';
			echo "<td align='center'>$rowsub[0] </td>";
			echo "<td align='center'>$rowsub[1]</td>";
			echo "<td align='left'>$rowsub[2]</td>";
			echo "<td align='left'>$rowsub[3]</td>";
			echo "<td align='center'>$rowsub[4]</td>";
			echo "<td align='right'>" . number_format($rowsub[5], $DecimalBase) . "</td>";

			if ($costPriceShowBase2) {
				$costbase2 = ConvertCurrency($rowsub[4], $base2, $rowsub[23], $rowsub[5], $connection);
				echo "<td align='right'>" . number_format($costbase2, $DecimalBase2) . "</td>";
			} else {
				$costbase1 = ConvertCurrency($rowsub[4], $base1, $rowsub[23], $rowsub[5], $connection);
				echo "<td align='right'>" . number_format($costbase1, $DecimalBase1) . "</td>";
			}

			echo "<td align='left'>$rowsub[6]</td>";
			echo "<td align='right'>$rowsub[7]</td>";
			echo "<td align='right'>$rowsub[8]</td>";
			if ($costPriceShowBase2) {
				echo "<td align='right'>" . number_format($rowsub[11], $DecimalBase2) . "</td>";
				echo "<td align='right'>" . number_format($rowsub[12], $DecimalBase2) . "</td>";
				echo "<td align='right'>" . number_format($rowsub[14], $DecimalBase2) . "</td>";
			} else {
				echo "<td align='right'>" . number_format($rowsub[9], $DecimalBase1) . "</td>";
				echo "<td align='right'>" . number_format($rowsub[10], $DecimalBase1) . "</td>";
				echo "<td align='right'>" . number_format($rowsub[13], $DecimalBase1) . "</td>";
			}
			echo "<td align='right'>$rowsub[15]</td>";
			echo "<td align='right'>$rowsub[16]</td>";
			echo "<td align='right'>" . number_format($rowsub[17], $DecimalBase) . "</td>";
			if ($costPriceShowBase2) {
				echo "<td align='right'>" . number_format($rowsub[19], $DecimalBase2) . "</td>";
			} else {
				echo "<td align='right'>" . number_format($rowsub[18], $DecimalBase1) . "</td>";
			}
			echo "<td align='right'>" . number_format($rowsub[20], $DecimalBase) . "</td>";
			if ($costPriceShowBase2) {
				echo "<td align='right'>" . number_format($rowsub[22], $DecimalBase2) . "</td>";
			} else {
				echo "<td align='right'>" . number_format($rowsub[21], $DecimalBase1) . "</td>";
			}
			echo "</tr>";
		}
	}
	echo "</table></div>";

	$tabs->end();
}

if ($HideMenu != 1) {
	$tabs->start("$warehouse");

	$warehouseFieldHtml = array();
	$warehouseFieldHtml['itemswarehousetab_code'] = "<span class='style1'>{$FieldArray['itemswarehousetab_code']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_code8' value='$item_code8' readonly>
			</div>";
	$warehouseFieldHtml['itemswarehousetab_desc'] = "<span class='style1'>{$FieldArray['itemswarehousetab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_desc8' value='$item_desc8' readonly>
			</div>";
	$warehouseFieldHtml['itemswarehousetab_curr'] = "<span class='style1'>{$FieldArray['itemswarehousetab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_cur8' value='$item_cur8' readonly>
			</div>";

	$warehouseRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($warehouseRenderResult, $warehouseFieldHtml, array());
	echo "<div id='tablespan' class='table-responsive pt-2' style='min-height: 55px; background-color: white;'>
		<table class='table table-bordered table-striped mb-0'>
		<thead><tr height='25px'>
			<th align='center'><span class='style1'>$warehouse $code_label</span></th>
			<th align='center'><span class='style1'>$qtyexist</span></th>
			<th align='center'><span class='style1'>$qty_producedin</span></th>
			<th align='center'><span class='style1'>$qtyproduceout</span></th>
			<th align='center'><span class='style1'>$qty_entered</span></th>
			<th align='center'><span class='style1'>$qtydelivered</span></th>
			<th align='center'><span class='style1'>$qty_sold</span></th>
			<th align='center'><span class='style1'>$qty_p_ordered</span></th>
			<th align='center'><span class='style1'>$qty_sordered</span></th>
			<th align='center'><span class='style1'>$qty_availabe</span></th>
			<th align='center'><span class='style1'>$itemscost1_label</span></th>
			<th align='center'><span class='style1'>$itemscost2_label</span></th>
			<th align='center'><span class='style1'>$itemscost3_label</span></th>
		</tr></thead>";


	if ($item_code != '') {
		if ($usercostcent == "") $usercostcent = "null";
		else $usercostcent = "'" . $usercostcent . "'";
		//fbegin();
		 $subquery = "call ItemsPerWarehouseViewPerCostCent('" . $item_code . "','%%',now(),0,0,0,0,$usercostcent)";
		//$subquery="call ItemsPerWarehouseView('".$item_code."','%%',now(),0,0,0,0)   ";
		//echo$subquery;
		$resultsub = @mysqli_query($connection1, $subquery) or die(mysqli_error($connection1));

		while ($rowsub = @mysqli_fetch_row($resultsub)) {
			$ct += 1;
			if ($ct % 2 == 0)
				$Color = "style='background-color:" . $grid_color1 . "'";
			else
				$Color = "style='background-color:" . $grid_color2 . "'";

			echo '<tr ' . $Color . ' height="20px" >';
			echo "<td align='left'>$rowsub[0] </td>";
			echo "<td align='right'>$rowsub[1]</td>";
			echo "<td align='right'>$rowsub[2]</td>";
			echo "<td align='right'>$rowsub[3]</td>";
			echo "<td align='right'>$rowsub[4]</td>";
			echo "<td align='right'>$rowsub[5]</td>";
			echo "<td align='right'>$rowsub[6]</td>";
			echo "<td align='right'>$rowsub[7]</td>";
			echo "<td align='right'>$rowsub[8]</td>";
			echo "<td align='right'>$rowsub[9]</td>";
			echo "<td align='right'>$rowsub[10]</td>";
			echo "<td align='right'>$rowsub[11]</td>";
			echo "<td align='right'>$rowsub[12]</td>";
			echo "</tr>";
		}
		//fcommit();
	}
	echo "</table></div>";

	$tabs->end();
}

if ($HideMenu != 1) {
	//Items Rebate
	$tabs->start("$itemrebate");
	if ($rebate_id != '' && $actionmode != 'submitrebate') {

		$query = "select ItemRebate_Id, ItemRebate_RangeFrom, ItemRebate_RangeTo, ItemRebate_Per from ItemsRebate where ItemRebate_Id='" . $rebate_id . "'";
		$result = @mysqli_query($connection, $query)  or die(mysqli_error($connection));
		while ($row = @mysqli_fetch_array($result)) {
			$rebate_id = $row[0];
			$rebate_rangefrom = $row[1];
			$rebate_rangeto = $row[2];
			$rebate_per = $row[3];
		}
	}

	echo "<div class='row no-gutters tab-actions-bar'><div class='col-md-12'>
		<button type='button' class='btn-top btn-top-success enter-as-tab-btn' id='submitrecord' name='submitrecord' onclick='SaveChanges(6); return false;' title='{$ButtonArray[2]['ButtonTitle']}' $Insmode><i class='fa fa-paper-plane' aria-hidden='true'></i><span>{$ButtonArray[2]['ButtonTitle']}</span></button>
		<button type='button' class='btn-top btn-top-danger enter-as-tab-btn' id='clearbutton' name='clearbutton' onclick='cleardetailrebate(); return false;' title='{$ButtonArray[3]['ButtonTitle']} '><i class='fa fa-eraser' aria-hidden='true'></i><span>{$ButtonArray[3]['ButtonTitle']}</span></button>
	</div></div>";

	$itemRebateFieldHtml = array();
	$itemRebateFieldHtml['itemsrebatetab_code'] = "<span class='style1'>{$FieldArray['itemsrebatetab_code']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_code9' value='$item_code9' readonly>
			</div>";
	$itemRebateFieldHtml['itemsrebatetab_desc'] = "<span class='style1'>{$FieldArray['itemsrebatetab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_desc9' value='$item_desc9' readonly>
			</div>";
	$itemRebateFieldHtml['itemsrebatetab_curr'] = "<span class='style1'>{$FieldArray['itemsrebatetab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_cur9' value='$item_cur9' readonly>
			</div>";
	$itemRebateFieldHtml['itemsrebatetab_rangefrom'] = "<span class='style1'>{$FieldArray['itemsrebatetab_rangefrom']['FieldLabel']}{$FieldArray['rebate_rangefrom']['MandatoryLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='text-align:right;' type='text' name='rebate_rangefrom' id='rebate_rangefrom' value='$rebate_rangefrom' maxlength=10>
				<input type='hidden' name='rebate_id' value='$rebate_id'>
			</div>";
	$itemRebateFieldHtml['itemsrebatetab_rangeto'] = "<span class='style1'>{$FieldArray['itemsrebatetab_rangeto']['FieldLabel']}{$FieldArray['rebate_rangeto']['MandatoryLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='text-align:right;' type='text' name='rebate_rangeto' id='rebate_rangeto' value='$rebate_rangeto' maxlength='10'>
			</div>";
	$itemRebateFieldHtml['itemsrebatetab_rebate'] = "<span class='style1'>{$FieldArray['itemsrebatetab_rebate']['FieldLabel']} (%){$FieldArray['rebate_per']['MandatoryLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='text-align:right;' type='text' name='rebate_per' id='rebate_per' value='$rebate_per' maxlength='10'>
			</div>";

	$itemRebateRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($itemRebateRenderResult, $itemRebateFieldHtml, array());

	echo "<div id='tablespan' class='table-responsive pt-2' style='min-height:67px; background-color:white;'>
		<table class='table table-bordered table-striped mb-0'>
		<thead><tr height='25px'>
			<th style='width:1%;white-space:nowrap;'>&nbsp;&nbsp;</th>
			<th align='center'><span class='style1'>$rangefrom{$FieldArray['rebate_rangefrom']['MandatoryLabel']}</span></th>
			<th align='center'><span class='style1'>$rangeto{$FieldArray['rebate_rangeto']['MandatoryLabel']}</span></th>
			<th align='center'><span class='style1'>$rebate (%){$FieldArray['rebate_per']['MandatoryLabel']}</span></th>
		</tr></thead>";

	$queryrebate = " select ItemRebate_Id, ItemRebate_RangeFrom, ItemRebate_RangeTo, ItemRebate_Per " .
		" from itemsrebate " .
		" where Item_Code='" . $item_code . "'";

	$resultrebate = @mysqli_query($connection, $queryrebate)  or die('3_ ' . mysqli_error($connection));
	while ($rowsrebate = @mysqli_fetch_array($resultrebate)) {
		$ct += 1;
		if ($ct % 2 == 0)
			$Color = "style='background-color:" . $grid_color1 . "'";
		else
			$Color = "style='background-color:" . $grid_color2 . "'";

		echo "<tr " . $Color . " style='height:22px;'>";
		echo "	<td align='center' valign='center' style='width:1%;white-space:nowrap;'><i class='fa fa-pen pa-row-ico' onclick=\"UpdateDetailRebate('" . $rowsrebate[0] . "');\" title='$editrecord_label'></i>";
		echo "	<i class='fa fa-trash pa-row-ico' onclick=\"DeleteDetailRebate('" . $rowsrebate[0] . "');\" title='$deleterecord_label'></i></td>";
		echo "	<td align='right'><span class='style15'>" . $rowsrebate[1] . "</span></td>";
		echo "	<td align='right'><span class='style15'>" . $rowsrebate[2] . "</span></td>";
		echo "	<td align='right'><span class='style15'>" . $rowsrebate[3] . "</span></td>";
		echo "</tr>";
	}

	echo "</table></div>";
	$tabs->end();
}

if ($HideMenu != 1) {
	$tabs->start("$itemmastercard");

	if ($items_mastercard_id != '' && $actionmode != 'submitmastercard') {
		$query = "select item_extlength, item_extwidth, item_extheight, item_quality
			from items_mastercard where items_mastercard_id='" .(int)$items_mastercard_id . "'";
		$result = @mysqli_query($connection, $query) or die(mysqli_error($connection));
		while ($row = @mysqli_fetch_array($result)) {
			$mc_extlength = $row[0];
			$mc_extwidth = $row[1];
			$mc_extheight = $row[2];
			$mc_quality = $row[3];
			$mc_country = $row[4];
		}
	}

	// echo "<div class='row no-gutters tab-actions-bar'><div class='col-md-12'>";
	// if ($items_mastercard_id != ''){
	// 	echo"<button type='button' class='btn-top btn-top-success enter-as-tab-btn' id='submitmastercard' name='submitmastercard' onclick='SaveChanges(8); return false;' title='{$ButtonArray[2]['ButtonTitle']}' $Insmode><i class='fa fa-paper-plane' aria-hidden='true'></i><span>{$ButtonArray[2]['ButtonLabel']}</span></button>";
	// }
	// 	echo"<button type='button' class='btn-top btn-top-danger enter-as-tab-btn' id='clearmastercard' name='clearmastercard' onclick='cleardetailmastercard(); return false;' title='{$ButtonArray[3]['ButtonTitle']}'><i class='fa fa-eraser' aria-hidden='true'></i><span>{$ButtonArray[3]['ButtonLabel']}</span></button>
	// </div></div>";

	// $mastercardFieldHtml = array();
	// $mastercardFieldHtml['itemmastercardtab_code'] = "<span class='style1'>{$FieldArray['itemmastercardtab_code']['FieldLabel']}</span><div class='field-control-wrap'>
	// 			<input class='$inputClass' style='background-color:white;' type='text' name='item_code10' value='$item_code' readonly>
	// 		</div>";
	// $mastercardFieldHtml['itemmastercardtab_desc'] = "<span class='style1'>{$FieldArray['itemmastercardtab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
	// 			<input class='$inputClass' style='background-color:white;' type='text' name='item_desc10' value='" . htmlspecialchars($item_description, ENT_QUOTES) . "' readonly>
	// 		</div>";
	// $mastercardFieldHtml['itemmastercardtab_curr'] = "<span class='style1'>{$FieldArray['itemmastercardtab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
	// 			<input class='$inputClass' style='background-color:white;' type='text' name='item_cur10' value='$currency' readonly>
	// 		</div>";
	// $mastercardFieldHtml['itemmastercardtab_extlength'] = "<span class='style1'>{$FieldArray['itemmastercardtab_extlength']['FieldLabel']}{$FieldArray['itemmastercardtab_extlength']['MandatoryLabel']}</span><div class='field-control-wrap'>
	// 			<input class='$inputClass' style='text-align:right;' type='text' name='itemmastercardtab_extlength' id='itemmastercardtab_extlength' value='" . htmlspecialchars($mc_extlength, ENT_QUOTES) . "' maxlength='10'>
	echo"<input type='hidden' name='items_mastercard_id' id='items_mastercard_id' value='" . htmlspecialchars($items_mastercard_id, ENT_QUOTES) . "'>";
	// 		</div>";
	// $mastercardFieldHtml['itemmastercardtab_extwidth'] = "<span class='style1'>{$FieldArray['itemmastercardtab_extwidth']['FieldLabel']}{$FieldArray['itemmastercardtab_extwidth']['MandatoryLabel']}</span><div class='field-control-wrap'>
	// 			<input class='$inputClass' style='text-align:right;' type='text' name='itemmastercardtab_extwidth' id='itemmastercardtab_extwidth' value='" . htmlspecialchars($mc_extwidth, ENT_QUOTES) . "' maxlength='10'>
	// 		</div>";
	// $mastercardFieldHtml['itemmastercardtab_extheight'] = "<span class='style1'>{$FieldArray['itemmastercardtab_extheight']['FieldLabel']}{$FieldArray['itemmastercardtab_extheight']['MandatoryLabel']}</span><div class='field-control-wrap'>
	// 			<input class='$inputClass' style='text-align:right;' type='text' name='itemmastercardtab_extheight' id='itemmastercardtab_extheight' value='" . htmlspecialchars($mc_extheight, ENT_QUOTES) . "' maxlength='10'>
	// 		</div>";
	// $mastercardFieldHtml['itemmastercardtab_quality'] = "<span class='style1'>{$FieldArray['itemmastercardtab_quality']['FieldLabel']}{$FieldArray['itemmastercardtab_quality']['MandatoryLabel']}</span><div class='field-control-wrap'>
	// 			<input class='$inputClass' type='text' name='itemmastercardtab_quality' id='itemmastercardtab_quality' value='" . htmlspecialchars($mc_quality, ENT_QUOTES) . "' maxlength='20'>
	// 		</div>";



	$mastercardRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($mastercardRenderResult, $mastercardFieldHtml, array());

	echo "<div id='tablespan' class='table-responsive pt-2' style='min-height:67px; background-color:white;'>
		<table class='table table-bordered table-striped mb-0'>
		<thead><tr height='25px'>
			<th style='width:1%;white-space:nowrap;'>&nbsp;&nbsp;</th>
			<th align='center'><span class='style1'>{$FieldArray['itemmastercardtab_extlength']['FieldLabel']}</span></th>
			<th align='center'><span class='style1'>{$FieldArray['itemmastercardtab_extwidth']['FieldLabel']}</span></th>
			<th align='center'><span class='style1'>{$FieldArray['itemmastercardtab_extheight']['FieldLabel']}</span></th>
			<th align='center'><span class='style1'>{$FieldArray['itemmastercardtab_quality']['FieldLabel']}</span></th>
		</tr></thead>";

	$querymc = "select items_mastercard_id, item_extlength, item_extwidth, item_extheight, item_quality
		from items_mastercard where item_code='" . mysqli_real_escape_string($connection, $item_code) . "' order by items_mastercard_id";
	$resultmc = @mysqli_query($connection, $querymc) or die('mastercard: ' . mysqli_error($connection));
	$ctmc = 0;
	while ($rowsmc = @mysqli_fetch_array($resultmc)) {
		$ctmc += 1;
		if ($ctmc % 2 == 0)
			$Color = "style='background-color:" . $grid_color1 . "'";
		else
			$Color = "style='background-color:" . $grid_color2 . "'";

		echo "<tr " . $Color . " style='height:22px;'>";
		//echo "	<td align='center' valign='center' style='width:1%;white-space:nowrap;'><i class='fa fa-pen pa-row-ico' onclick=\"UpdateDetailMastercard('" . $rowsmc[0] . "');\" title='$editrecord_label'></i>";
		echo "	<td align='center' valign='center' style='width:1%;white-space:nowrap;'><i class='fa fa-trash pa-row-ico' onclick=\"DeleteDetailMastercard('" . $rowsmc[0] . "');\" title='$deleterecord_label'></i></td>";
		echo "	<td align='right'><span class='style15'>" . htmlspecialchars($rowsmc[1], ENT_QUOTES) . "</span></td>";
		echo "	<td align='right'><span class='style15'>" . htmlspecialchars($rowsmc[2], ENT_QUOTES) . "</span></td>";
		echo "	<td align='right'><span class='style15'>" . htmlspecialchars($rowsmc[3], ENT_QUOTES) . "</span></td>";
		echo "	<td align='left'><span class='style15'>" . htmlspecialchars($rowsmc[4], ENT_QUOTES) . "</span></td>";
		echo "</tr>";
	}

	echo "</table></div>";
	$tabs->end();
}


if ($HideMenu != 1 and $FI_ShowPriceHistory == 1) {
	$tabs->start("$pricehistory");
	echo "<div id='tablespan' class='table-responsive pt-2' style='min-height:85px; background-color:white;'>";
	echo "<table class='table table-bordered table-striped mb-0'>";
	echo "<thead><tr height='25px'>
		<th align='left'><span class='style1'>$itemsusername_label&nbsp;</span></th>
		<th><span class='style1'>$itemsgriddate_label&nbsp;</span></th>
		<th><span class='style1'>$item_label &nbsp;</span></th>
		<th><span class='style1'>$itemsdesc_label&nbsp;</span></th>
		<th><span class='style1'>$sellingprice&nbsp;</span></th>
		<th><span class='style1'>$currency_label</span></th>
		<th><span class='style1'>$itemssellingpriceold_label<span class='style26'></span></span></th>
		<th><span class='style1'>$itemssellingpricenew_label</span></th>
	</tr></thead>";

	if ($item_code != '')
		$queryrebate = " select sellingpricehistory.username,Item_Code,item_description,value_before,value_after,datemodified,sellingpricehistory.currency_code,groupid,fieldname" .
			" from sellingpricehistory,items  " .
			" where items.item_id = sellingpricehistory.item_id and items.item_code='$item_code' order by id ";
	else
		$queryrebate = " select sellingpricehistory.username,Item_Code,item_description,value_before,value_after,datemodified,sellingpricehistory.currency_code,groupid,fieldname" .
			" from sellingpricehistory,items  " .
			" where items.item_id = sellingpricehistory.item_id order by id ";

	$ct = 0;
	$groupid = '';
	$resultrebate = @mysqli_query($connection, $queryrebate)  or die(mysqli_error($connection));
	while ($rowsrebate = @mysqli_fetch_array($resultrebate)) {
		$ct += 1;
		if ($ct % 2 == 0)
			$Color = "style='background-color:" . $grid_color1 . "'";
		else
			$Color = "style='background-color:" . $grid_color2 . "'";

		echo "<tr " . $Color . " >";
		echo "<td align='left'><span class='style15'>" . $rowsrebate[0] . "</span></td>";
		echo "<td align='left'><span class='style15'>" . $rowsrebate[5] . "</span></td>";
		echo "<td align='left'><span class='style15'>" . $rowsrebate[1] . "</span></td>";
		echo "<td align='left'><span class='style15'>" . $rowsrebate[2] . "</span></td>";
		echo "<td align='center' class='font-weight-bold'>" . $rowsrebate[8] . "</td>";
		echo "<td align='left'><span class='style15'>" . $rowsrebate[6] . "</span></td>";
		echo "<td align='right'>" . $rowsrebate[3] . "</td>";
		echo "<td align='right'>" . $rowsrebate[4] . "</td>";
		echo "</tr>";
	}
	echo "</table></div>";
	$tabs->end();
}
if ($HideMenu != 1) {
	$tabs->start("$itemsclientsupplier_label");

	if ($ClientItem_ID != '' && $actionmode != 'submitclientitem') {
		$query = "select clientitem_id, clientitem_clientcode, clientitem_itemcode from clientrelateditem where clientitem_id='" . $ClientItem_ID . "'";
		$result = @mysqli_query($connection, $query) or die(mysqli_error($connection));
		while ($row = @mysqli_fetch_array($result)) {
			$ClientItem_ID = $row[0];
			$client_code = $row[1];
			$clientitem_code = $row[2];
		}
		if ($client_code != '') {
			$qCnameEdit = "select ledger_name, ledger_type from ledger where ledger_number = '" . $client_code . "'";
			$resultcnameEdit = @mysqli_query($connection, $qCnameEdit) or die(mysqli_error($connection));
			$rowcnameEdit = @mysqli_fetch_array($resultcnameEdit);
			if ($rowcnameEdit) {
				$client_name = $rowcnameEdit[0];
				$type = ($rowcnameEdit[1] == 1) ? 'Client' : 'Supplier';
			}
		}
	}

	echo "<div class='row no-gutters tab-actions-bar'><div class='col-md-12'>
		<button type='button' class='btn-top btn-top-success enter-as-tab-btn' id='submitrecord' name='submitrecord' onclick='SaveChanges(7); return false;' title='{$ButtonArray[2]['ButtonTitle']}' $Insmode><i class='fa fa-paper-plane'></i><span> {$ButtonArray[2]['ButtonTitle']}</span></button>
		<button type='button' class='btn-top btn-top-danger enter-as-tab-btn' id='clearbutton' name='clearbutton' onclick='clearClientItemDetail(); return false;' title='{$ButtonArray[3]['ButtonTitle']}'><i class='fa fa-eraser'></i><span> {$ButtonArray[3]['ButtonTitle']} </span></button>
	</div></div>";

	$clientSupplierFieldHtml = array();
	$clientSupplierFieldHtml['itemsclientsuppliertab_code'] = "<span class='style1'>{$FieldArray['itemsclientsuppliertab_code']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_code2' value='$item_code2' readonly>
			</div>";
	$clientSupplierFieldHtml['itemsclientsuppliertab_desc'] = "<span class='style1'>{$FieldArray['itemsclientsuppliertab_desc']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_desc2' value='$item_desc2' readonly>
			</div>";
	$clientSupplierFieldHtml['itemsclientsuppliertab_curr'] = "<span class='style1'>{$FieldArray['itemsclientsuppliertab_curr']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='item_cur2' value='$item_cur2' readonly>
			</div>";

	ob_start();
	$safeClientCodeDisplay = htmlspecialchars($client_code != '' ? $client_code . ($client_name != '' ? ' - ' . $client_name : '') : '', ENT_QUOTES);
	echo "<span class='style1'>{$FieldArray['itemsclientsuppliertab_clientcode']['FieldLabel']}{$FieldArray['client_code']['MandatoryLabel']}</span>
	<div class='lookup-wrap'>
		<input type='hidden' name='client_code' id='client_code' value='" . htmlspecialchars($client_code, ENT_QUOTES) . "'>
		<input type='hidden' name='client_name' id='client_name' value='" . htmlspecialchars($client_name, ENT_QUOTES) . "'>
		<input class='$inputClass' type='text' id='client_code_display' value='$safeClientCodeDisplay' style='flex:1 1 auto;max-width:none;'
			onfocus='this.select();'
			oninput=\"document.getElementById('client_code').value=this.value; document.getElementById('client_name').value='';\"
			onblur=\"var self=this; setTimeout(function(){ var _c=document.getElementById('client_code').value; var _n=document.getElementById('client_name').value; self.value = _c + (_n ? ' - ' + _n : ''); },20);\">
		<img class='ml-1' src='img/openlist.png' title='$itemsselectclienttip_label' border='0' onClick='showlistclientSupplier()'>
	</div>";
	$clientSupplierFieldHtml['itemsclientsuppliertab_clientcode'] = ob_get_clean();

	$clientSupplierFieldHtml['itemsclientsuppliertab_clientitemcode'] = "<span class='style1'>{$FieldArray['itemsclientsuppliertab_clientitemcode']['FieldLabel']}{$FieldArray['clientitem_code']['MandatoryLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' type='text' name='clientitem_code' id='clientitem_code' value='$clientitem_code' maxlength='50'>
				<input type='hidden' name='ClientItem_ID' id='ClientItem_ID' value='$ClientItem_ID'>
			</div>";
	$clientSupplierFieldHtml['itemsclientsuppliertab_type'] = "<span class='style1'>{$FieldArray['itemsclientsuppliertab_type']['FieldLabel']}</span><div class='field-control-wrap'>
				<input class='$inputClass' style='background-color:white;' type='text' name='type' id='type' value='$type' maxlength='50' readonly>
			</div>";

	$clientSupplierRenderResult = get_fields_for_render('Items', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	render_fields_grid($clientSupplierRenderResult, $clientSupplierFieldHtml, array());

	echo "<div class='row pl-1 no-gutters'><div id='tablespan' class='table-responsive pt-2' style='min-height:85px;'>
	<table class='table table-bordered table-striped mb-0'>
	<thead><tr height='22px'>
		<th style='width:1%;white-space:nowrap;'>&nbsp;&nbsp;</th>
		<th align='left'><span class='style1'>$itemscodename_label {$FieldArray['client_code']['MandatoryLabel']}</span></th>
		<th align='center'><span class='style1'>$itemsclientitemcode_label{$FieldArray['clientitem_code']['MandatoryLabel']}</span></th>
		<th align='center'><span class='style1'>$itemsclientsupplier_label</span></th>
	</tr></thead><tbody>";

	$queryitemclient = " select clientitem_id,clientitem_clientcode, clientitem_itemcode " .
		" from clientrelateditem where Item_Code='$item_code' ";
	$resultdtclient = mysqli_query($connection, $queryitemclient);
	while ($rowsdtclient = mysqli_fetch_row($resultdtclient)) {
		$qCname = "select ledger_name, ledger_type from ledger where ledger_number = '$rowsdtclient[1]'";
		$resultcname = mysqli_query($connection, $qCname);
		$rowcname = mysqli_fetch_row($resultcname);
		if ($rowcname[1] == 1) $type = 'Client';
		else $type = 'Supplier';
		$ct += 1;

		if ($ct % 2 == 0)
			$Color = "style='background-color:" . $grid_color1 . "'";
		else
			$Color = "style='background-color:" . $grid_color2 . "'";

		echo "<tr " . $Color . " >";
		echo "<td align='center' valign='center' style='width:1%;white-space:nowrap;'><i class='fa fa-pen pa-row-ico' onclick=UpdateDetailClientItem('" . $rowsdtclient[0] . "') title='$editrecord_label'></i>";
		echo "<i class='fa fa-trash pa-row-ico' onclick=DeleteDetailClientItem('" . $rowsdtclient[0] . "') title='$deleterecord_label'></i></td>";
		echo "<td align='left'><span class='style15'>" . $rowsdtclient[1] . " - " . $rowcname[0] . "</span></td>";
		echo "<td align='center'><span class='style15'>$rowsdtclient[2]</span></td>";
		echo "<td align='center'><span class='style15'>$type</span></td>";
		echo "</tr>";
	}

	echo "</tbody></table></div></div>";
	$tabs->end();
}


/* ---------- Extra Charges tab ---------- */
if ($HideMenu != 1) {
	// the tab name must stay "Extra Charges": the actions file returns to it through vTabFocus
	$tabs->start("Extra Charges");
	include("Items_ExtraChargesTab.php");
	$tabs->end();
}
/* ---------- End Extra Charges tab ---------- */


/* ---------- Batch Master tab ---------- */
if ($HideMenu != 1) {
	$tabs->start(htmlspecialchars($batchmaster_label, ENT_QUOTES));

	echo "<div id='tablespan' class='table-responsive pt-2' style='min-height:85px; background-color:white;'>";
	echo "<table class='table table-bordered table-striped mb-0'>";
	echo "<thead><tr height='25px'>
		<th><span class='style1'>$batchtab_date_label</span></th>
		<th><span class='style1'>$batchtab_transtype_label</span></th>
		<th><span class='style1'>$batchtab_transid_label</span></th>
		<th><span class='style1'>$batchtab_warehouse_label</span></th>
		<th><span class='style1'>$batchtab_batchno_label</span></th>
		<th><span class='style1'>$batchtab_mplreel_label</span></th>
		<th><span class='style1'>$batchtab_expiredate_label</span></th>
		<th><span class='style1'>$batchtab_parameter_label</span></th>
		<th><span class='style1'>$batchtab_qtyin_label</span></th>
		<th><span class='style1'>$batchtab_qtyout_label</span></th>
		<th><span class='style1'>$batchtab_balance_label</span></th>
		<th><span class='style1'>$batchtab_user_label</span></th>
	</tr></thead><tbody>";

	$batch_total_in = 0;
	$batch_total_out = 0;

	if ($item_code != '') {
		$batch_item_code = mysqli_real_escape_string($connection, $item_code);
		$querybatch = "select transaction_date, transaction_type, transaction_id, warehouse, batch_no, mpl_reel,
				expire_date, parameter, qty_in, qty_out, user_account
			from batchmaster
			where item_code = '" . $batch_item_code . "'
			order by transaction_date, id";

		$resultbatch = @mysqli_query($connection, $querybatch) or die('batchmaster: ' . mysqli_error($connection));

		$ct = 0; 
		while ($rowbatch = @mysqli_fetch_row($resultbatch)) {
			$ct += 1;  
			if ($ct % 2 == 0)
				$Color = "style='background-color:" . $grid_color1 . "'";
			else
				$Color = "style='background-color:" . $grid_color2 . "'";

			$batch_total_in  += $rowbatch[8];
			$batch_total_out += $rowbatch[9];
			$batch_balance    = $batch_total_in - $batch_total_out;

			echo "<tr " . $Color . " height='20px'>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[0], ENT_QUOTES) . "</span></td>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[1], ENT_QUOTES) . "</span></td>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[2], ENT_QUOTES) . "</span></td>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[3], ENT_QUOTES) . "</span></td>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[4], ENT_QUOTES) . "</span></td>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[5], ENT_QUOTES) . "</span></td>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[6], ENT_QUOTES) . "</span></td>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[7], ENT_QUOTES) . "</span></td>";
			echo "<td align='right'>" . number_format($rowbatch[8], 2) . "</td>";
			echo "<td align='right'>" . number_format($rowbatch[9], 2) . "</td>";
			echo "<td align='right'>" . number_format($batch_balance, 2) . "</td>";
			echo "<td align='left'><span class='style15'>" . htmlspecialchars($rowbatch[10], ENT_QUOTES) . "</span></td>";
			echo "</tr>";
		}
	}

	echo "</tbody><tfoot><tr class='font-weight-bold'>
		<td colspan='8' align='right'>$batchtab_total_label</td>
		<td align='right'>" . number_format($batch_total_in, 2) . "</td>
		<td align='right'>" . number_format($batch_total_out, 2) . "</td>
		<td align='right'>" . number_format($batch_total_in - $batch_total_out, 2) . "</td>
		<td>&nbsp;</td>
	</tr></tfoot>";
	echo "</table></div>";
	$tabs->end();
}
/* ---------- End Batch Master tab ---------- */


$tabs->run();
echo "</div>"; // end col-md-12 pl-0 (opened before tabs->start, row3)
echo "</div>"; // end row3
echo "</div>"; // end div container
echo "<div class='container-fluid'>"; //Start container
render_items_search_table($connection, $resultsearch);
include("footer.php");
echo "</div>"; // end div container

if ($checkduplicate == '1') {


	$query_testcode = "select count(*) from items where item_code='" . $item_code . "'";

	if ($mainmode == 'edit') {
		$query_testcode = $query_testcode . " and item_id<>'" . $item_id . "'";
	}
	//echo  $query_testcode;
	//exit;
	//echo $query_testcode;
	$result_testcode = mysqli_query($connection, $query_testcode) or die(mysqli_error($connection));
	$row_code = mysqli_fetch_row($result_testcode);
	var_dump($row_code);
	$num = $row_code[0];

	if ($num > 0) {

		$message = "Code Already exists";

		echo "<script type='text/javascript'>";
		echo "	document.items.message.value='$itemscodeexists_label';";
		echo "	document.items.checkduplicate.value='0';";
		echo "	var curr = document.items.currency.value;  
				var item_id = document.items.item_id.value;
				var item_discountper = document.items.item_discountper.value;
				//alert('Edit');
				document.items.action = 'Form_Items.php?item_id='+item_id+'&mainmode=&vTabFocus=&HideMenu=&message=&curr='+curr+'&item_discountper='+item_discountper;";
		echo "	document.items.submit();";
		echo "</script>";
	} else {
		echo "<script type='text/javascript'>";

		echo "function validateAndSubmit() {";
		if ($mainmode == 'insert' && $Project_FromItems == 1) {
			echo "if (confirm('$itemsconfirmcreateproject_label')) {
						var vproject = 1; 
					} else { 
						var vproject = 0; 
					}
					document.items.action = 'Form_Items_Actions.php?vproject=' + vproject;";
		} else {
			echo "let validationFailed = false;";
			if ($family_code != '') {
				$check = "Select * from StructureItemdt where StructureItemdt_parent = 0 and StructureItem_Code = '$family_code'";
				$resultcheck = mysqli_query($connection, $check);
				$numfam = mysqli_num_rows($resultcheck);
				if ($numfam > 0) {
					$q = "Select ItemParam_Code from itemsparam where ifnull(attribute_mandatory,0) = 1 and ifnull(ItemParam_Type,'ATTRIBUTE') = 'ATTRIBUTE'";
					$result = mysqli_query($connection, $q) or die(mysqli_error($connection));

					while ($rowatt = mysqli_fetch_array($result)) {
						$attcode = $rowatt[0];
						$getatt = "Select count(*) from itemsdt where item_code='$item_code' and ItemParam_Code ='$attcode'";
						$attresult = mysqli_query($connection, $getatt);
						$attrow = mysqli_fetch_row($attresult);
						if ($attrow[0] == 0) {
							$message = "Attribute $attcode is mandatory";
							echo "alert('$message'); 
						  validationFailed = true;";
						}
					}
				}
			}
			echo "if (validationFailed) {
						return false;
				  }
				  document.items.action = 'Form_Items_Actions.php';";
		}
		echo "document.items.submit();";
		echo "}";
		echo "validateAndSubmit();";
		echo "</script>";
	}
}
if ($pageclear == 1) {
	echo "<script type='text/javascript'> ";
	echo "	ClearPage(); ";
	echo "</script>";
}
if ($setcode == '1') {

	echo "<script type='text/javascript'>";
	echo "var max=document.items.numrow.value;";
	echo "document.items.item_code.value='';";
	echo "document.items.item_description.value='';";
	echo "for(i=1;i<=max;i++){
				var attr=document.items['attr_value'+i].value;
				var attrname=document.items['attr_valuename'+i].value;
				var code=document.items.item_code.value;
				var desc=document.items.item_description.value;
				var skip;
				
				if(attr!='' && skip!='1'){
					skip=1;
					code=code+attr;
					desc=desc+attrname;
				}
				else if(attr!='' && skip=='1'){
					code=code+'-'+attr;	
					desc=desc+' '+attrname;
				}	
				document.items.item_code.value=code;
				document.items.item_description.value=desc;
			}";
	echo "</script>";
}
echo "<script type='text/javascript'>

flatpickr('.mydate', {
        dateFormat: 'd/m/Y', 
        
        disableMobile: 'true',
        animate: true,
        onReady: function(selectedDates, dateStr, instance) {
        // Create a footer container
        const footer = document.createElement('div');
        footer.style.padding = '5px';
        footer.style.display = 'flex';
        footer.style.justifyContent = 'space-between';
        footer.style.borderTop = '1px solid #eee';

        // Today Button
        const todayBtn = document.createElement('div');
        todayBtn.innerHTML = 'Today';
        todayBtn.style.cursor = 'pointer';
        todayBtn.onclick = () => instance.setDate(new Date());
        
        // Clear Button
        const clearBtn = document.createElement('div');
        clearBtn.innerHTML = 'Clear';
        clearBtn.style.cursor = 'pointer';
        clearBtn.onclick = () => instance.clear();

        footer.appendChild(todayBtn);
        footer.appendChild(clearBtn);
        instance.calendarContainer.appendChild(footer);
    }
       
    });

</script>";

if ($item_attribute == '1') {
	echo "<script type='text/javascript'>";
	echo "	window.open('List_Items_Attributes_Wizard.php','itempicture','screenX=0,screenY=0,status=no,menubar=no,scrollbars=yes,resizable=yes,width=775,height=450,top=100,left=0');";
	echo "document.items.item_attribute.value=0;";
	echo "</script>";
}

if ($item_attribute == '2') {
	echo "<script type='text/javascript'>";
	echo "document.items.item_code.focus();";
	echo "document.items.item_attribute.value=0;";
	echo "</script>";
}


if ($vTabFocus != '') {
	echo '<script type="text/javascript" language="javascript">';
	echo "tab_('$vTabFocus','');";
	echo '</script>';
}
echo "<script type='text/javascript'>
document.addEventListener('DOMContentLoaded', function(){
	if (typeof EnableEnterAsTab === 'function' && document.items) {
		EnableEnterAsTab(document.items, { autoAdvanceTabs: true, skipContainerIds: ['itemsTopbar'] });
	}
});
</script>";
echo "</div>";
print <<<SAVEMSG
<!-- A failed save puts its reason in a hidden field that nothing used to
     display. This shows it once, above the form. -->
<script type="text/javascript">
(function () {
  var el = document.querySelector('input[name="message"]');
  if (!el) { return; }
  var msg = (el.value || '').trim();
  if (!msg) { return; }
  var bar = document.createElement('div');
  bar.setAttribute('role', 'alert');
  bar.style.cssText = 'margin:10px 14px;padding:10px 14px;border-radius:6px;border:1px solid #e0b4b4;background:#fdf0f0;color:#7d2b2b;font-family:Segoe UI,Arial,sans-serif;font-size:12px;font-weight:600;display:flex;align-items:center;gap:10px;';
  var txt = document.createElement('span');
  txt.textContent = msg;
  var btn = document.createElement('button');
  btn.type = 'button';
  btn.textContent = 'Dismiss';
  btn.style.cssText = 'margin-left:auto;border:1px solid #cdd8e3;background:#fff;border-radius:4px;padding:3px 10px;font-size:11px;cursor:pointer;';
  btn.onclick = function () { if (bar.parentNode) { bar.parentNode.removeChild(bar); } };
  bar.appendChild(txt);
  bar.appendChild(btn);
  var top = document.querySelector('.topbar');
  if (top && top.parentNode) { top.parentNode.insertBefore(bar, top.nextSibling); }
  else { document.body.insertBefore(bar, document.body.firstChild); }
  el.value = '';
})();
</script>
SAVEMSG;
echo "</form></body></html> "; // End of Html Body Tag

mysqli_close($connection);

function fbegin($connection)
{
	@mysqli_query($connection, "START TRANSACTION");
}
function fcommit($connection)
{
	@mysqli_query($connection, "COMMIT");
}
function frollback($connection)
{
	@mysqli_query($connection, "ROLLBACK");
}


function ConvertCurrency($FromCurr, $ToCurr, $FromDate, $Amount, $connection)
{
	$query = "SELECT ifNull(convertcurfunc('" . $FromCurr . "', '" . $ToCurr . "', '" . $FromDate . "', 0, 0, '', '', ifNull($Amount,0)),0) From Dual ";
	$result = selectData($connection, $query);
	//echo $query;
	return	$result[0];
}
function selectData($conn, $query)
{
	$result = @mysqli_query($conn, $query)  or die(mysqli_error($conn));
	$cur = @mysqli_fetch_row($result);
	return $cur;
}
function explodeword($date)
{
	// Creating timestamp from given date
	$timestamp = strtotime($date);

	// Creating new date format from that timestamp
	$date = date("d-m-Y", $timestamp);


	$trim = explode('-', $date);
	$trim = substr($trim[2], 0, 2) . "/" . "$trim[1]" . "/" . "$trim[0]";
	return $trim;
}