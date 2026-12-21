<?php

session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if ($_SESSION['dbName'] == "") {
	header("location:../index.php");
}
			 
include("config.inc.php");
include("function.inc.php");
//include("Functions_Synchro.php");
include("functions_items.php");
include("Functions_UserAccess.php");
set_time_limit(0);

// Next free item id
function get_next_item_id($connection)
{
	$item_id = get_nextsequence1('', 'Item_Increment', '', $connection);
	$result = mysqli_query($connection, "select ifnull(max(item_id),0) from items") or die(mysqli_error($connection));
	$row = mysqli_fetch_row($result);
	if ($item_id <= $row[0]) {
		$item_id = $row[0] + 1;
		mysqli_query($connection, "update sequenceIDs set field_value=" . $item_id . " where field_name='Item_Increment'") or die(mysqli_error($connection));
	}
	return $item_id;
}

$HideMenu   = $_POST["HideMenu"];
if ($HideMenu == "") {
	$HideMenu = $_GET["HideMenu"];
}
$actionmode = $_GET["actionmode"];
if ($actionmode == "") {
	$actionmode = $_POST["actionmode"];
}
$mainmode   = $_GET["mainmode"];
if ($mainmode == "") {
	$mainmode = $_POST["mainmode"];
}
$message 	= $_GET["message"];
if ($message == "") {
	$message = $_POST["message"];
}
$itemid 	= $_GET["itemid"];
if ($itemid == "") {
	$itemid = $_POST["itemid"];
}
//echo $currency; exit;

$item_id 		   = $_POST["item_id"];
if ($item_id == "") {
	$item_id = $_GET["item_id"];
}
//$checkduplicate    = $_POST["checkduplicate"]; if ($checkduplicate == ""){$checkduplicate = $_GET["checkduplicate"];} 
$setcode 		   = $_POST["setcode"];
if ($setcode == "") {
	$setcode = $_GET["setcode"];
}
$numrow 		   = $_POST["numrow"];
if ($numrow == "") {
	$numrow = $_GET["numrow"];
}
$numbertaxes 	   = $_POST["numbertaxes"];
if ($numbertaxes == "") {
	$numbertaxes = $_GET["numbertaxes"];
}
$item_attribute    = $_POST["item_attribute"];
if ($item_attribute == "") {
	$item_attribute = $_GET["item_attribute"];
}
$item_policy 	   = $_POST["item_policy"];
if ($item_policy == "") {
	$item_policy = $_GET["item_policy"];
}
$ItemDt_ID 		   = $_POST["ItemDt_ID"];
if ($ItemDt_ID == "") {
	$ItemDt_ID = $_GET["ItemDt_ID"];
}
$itemactive 	   = $_POST["itemactive"];
if ($itemactive == "") {
	$itemactive = $_GET["itemactive"];
}
$item_semifinished = $_POST["item_semifinished"];
if ($item_semifinished == "") {
	$item_semifinished = $_GET["item_semifinished"];
}
$Itempackdt 	   = $_POST["Itempackdt"];
if ($Itempackdt == "") {
	$Itempackdt = $_GET["Itempackdt"];
}
$Itempackwarehouse = $_POST["Itempackwarehouse"];
if ($Itempackwarehouse == "") {
	$Itempackwarehouse = $_GET["Itempackwarehouse"];
}
$Itempackid = isset($_POST["Itempackid"]) ? $_POST["Itempackid"] : '';
if ($Itempackid == "") {
	$Itempackid = isset($_GET["Itempackid"]) ? $_GET["Itempackid"] : '';
}
$barcodeindex 	   = $_POST["barcodeindex"];
if ($barcodeindex == "") {
	$barcodeindex = $_GET["barcodeindex"];
}

$reverse_production	= $_POST["reverse_production"];
if ($reverse_production == "") {
	$reverse_production = $_GET["reverse_production"];
}
$nonstock_item 		= $_POST["nonstock_item"];
if ($nonstock_item == "") {
	$nonstock_item = $_GET["nonstock_item"];
}
$item_production 	= $_POST["item_production"];
if ($item_production == "") {
	$item_production = $_GET["item_production"];
}
$ttc_include 		= $_POST["ttc_include"];
if ($ttc_include == "") {
	$ttc_include = $_GET["ttc_include"];
}
$item_pack 			= $_POST["item_pack"];
if ($item_pack == "") { 
	$item_pack = $_GET["item_pack"];
}
$item_wafers             = $_POST["item_wafers"];
if ($item_wafers == "") {
	$item_wafers             = $_GET["item_wafers"];
}
$item_biscuits             = $_POST["item_biscuits"];
if ($item_biscuits == "") {
	$item_biscuits             = $_GET["item_biscuits"];
}
$item_promotion 	= $_POST["item_promotion"];
if ($item_promotion == "") {
	$item_promotion = $_GET["item_promotion"];
}
$item_withserialno 	= $_POST["item_withserialno"];
if ($item_withserialno == "") {
	$item_withserialno = $_GET["item_withserialno"];
}
$item_withmplreel 	= $_POST["item_withmplreel"];
if ($item_withmplreel == "") {
	$item_withmplreel = $_GET["item_withmplreel"];
}
$item_country 	= $_POST["item_country"];
if ($item_country == "") {
	$item_country = $_GET["item_country"];
}

$EvaluateQtyUnit 	= $_POST["EvaluateQtyUnit"];
if ($EvaluateQtyUnit == "") {
	$EvaluateQtyUnit = $_GET["EvaluateQtyUnit"];
}
$item_print 		= $_POST["item_print"];
if ($item_print == "") {
	$item_print = $_GET["item_print"];
}
$Item_showInSalesReport = $_POST["Item_showInSalesReport"];
if ($Item_showInSalesReport == "") {
	$Item_showInSalesReport = $_GET["Item_showInSalesReport"];
}

$item_code 			= $_POST["item_code"];
if ($item_code == "") {
	$item_code = $_GET["item_code"];
}
$item_code          = trim(strtoupper($item_code));
// In edit mode item_id is the authoritative identity.  A Code field can be
// omitted from a user's configured Items layout, so keep the current code
// rather than updating it to blank while saving another field such as quantity.
if ($item_code == '' && $mainmode == 'edit' && $item_id != '') {
	$itemIdEsc = mysqli_real_escape_string($connection, $item_id);
	$itemCodeResult = mysqli_query($connection, "select Item_Code from items where item_id = '$itemIdEsc' limit 1");
	if ($itemCodeResult && ($itemCodeRow = mysqli_fetch_row($itemCodeResult))) {
		$item_code = $itemCodeRow[0];
	}
}
$item_vat 			= $_POST["item_vat"];
if ($item_vat == "") {
	$item_vat = $_GET["item_vat"];
}
$item_vattype 		= $_POST["item_vattype"];
if ($item_vattype == "") {
	$item_vattype = $_GET["item_vattype"];
}
$currency 			= $_POST["currency"];
if ($currency == "") {
	$currency = $_GET["currency"];
}
$item_description 	= $_POST["item_description"];
if ($item_description == "") {
	$item_description = $_GET["item_description"];
}
$item_descriptionf1	= $_POST["item_descriptionf1"];
if ($item_descriptionf1 == "") {
	$item_descriptionf1 = $_GET["item_descriptionf1"];
}
$item_descriptionf2	= $_POST["item_descriptionf2"];
if ($item_descriptionf2 == "") {
	$item_descriptionf2 = $_GET["item_descriptionf2"];
}
$supplier_code 		= $_POST["supplier_code"];
if ($supplier_code == "") {
	$supplier_code = $_GET["supplier_code"];
}
$supplier_name 		= $_POST["supplier_name"];
if ($supplier_name == "") {
	$supplier_name = $_GET["supplier_name"];
}
$group_code 		= $_POST["group_code"];
if ($group_code == "") {
	$group_code = $_GET["group_code"];
}
$group_name 		= $_POST["group_name"];
if ($group_name == "") {
	$group_name = $_GET["group_name"];
}
$subgroup_code 		= $_POST["subgroup_code"];
if ($subgroup_code == "") {
	$subgroup_code = $_GET["subgroup_code"];
}
$subgroup_name 		= $_POST["subgroup_name"];
if ($subgroup_name == "") {
	$subgroup_name = $_GET["subgroup_name"];
}
$costcent_code 		= $_POST["costcent_code"];
if ($costcent_code == "") {
	$costcent_code = $_GET["costcent_code"];
}
$costcent_name 		= $_POST["costcent_name"];
if ($costcent_name == "") {
	$costcent_name = $_GET["costcent_name"];
}
$project_code 		= $_POST["project_code"];
if ($project_code == "") {
	$project_code = $_GET["project_code"];
}
$project_name 		= $_POST["project_name"];
if ($project_name == "") {
	$project_name = $_GET["project_name"];
}
$warehouse_code		= $_POST["warehouse_code"];
if ($warehouse_code == "") {
	$warehouse_code = $_GET["warehouse_code"];
}
$item_remark 		= $_POST["item_remark"];
if ($item_remark == "") {
	$item_remark = $_GET["item_remark"];
}
$item_package 		= $_POST["item_package"];
if ($item_package == "") {
	$item_package = $_GET["item_package"];
}
$item_weight 		= $_POST["item_weight"];
if ($item_weight == "") {
	$item_weight = $_GET["item_weight"];
}
$item_netweight		= $_POST["item_netweight"];
if ($item_netweight == "") {
	$item_netweight = $_GET["item_netweight"];
}
$item_color			= $_POST["item_color"];
if ($item_color == "") {
	$item_color = $_GET["item_color"];
}
$item_volume		= $_POST["item_volume"];
if ($item_volume == "") {
	$item_volume = $_GET["item_volume"];
}
$item_active 		= $_POST["item_active"];
if ($item_active == "") {
	$item_active = $_GET["item_active"];
}


$item_minqty 		= $_POST["item_minqty"];
if ($item_minqty == "") {
	$item_minqty = $_GET["item_minqty"];
}
$item_sgan 		= $_POST["item_sgan"];
if ($item_sgan == "") {
	$item_sgan = $_GET["item_sgan"];
}
// var_dump($_POST);
$items_mastercard_id = $_POST["items_mastercard_id"];
if ($items_mastercard_id == "") { $items_mastercard_id = $_GET["items_mastercard_id"]; }
$mc_extlength = $_POST["itemmastercardtab_extlength"];
$mc_extwidth = $_POST["itemmastercardtab_extwidth"];
$mc_extheight = $_POST["itemmastercardtab_extheight"];
$mc_quality = $_POST["itemmastercardtab_quality"];


$item_maxqty 		= $_POST["item_maxqty"];
if ($item_maxqty == "") {
	$item_maxqty = $_GET["item_maxqty"];
}
$item_unitsales 	= $_POST["item_unitsales"];
if ($item_unitsales == "") {
	$item_unitsales = $_GET["item_unitsales"];
}
$item_quantity 		= $_POST["item_quantity"];
if ($item_quantity == "") {
	$item_quantity = $_GET["item_quantity"];
}
$item_unitpurchase	= $_POST["item_unitpurchase"];
if ($item_unitpurchase == "") {
	$item_unitpurchase = $_GET["item_unitpurchase"];
}
$item_altunitqty	= $_POST["item_altunitqty"];
if ($item_altunitqty == "") {
	$item_altunitqty = $_GET["item_altunitqty"];
}
$item_longdescription 	= $_POST["item_longdescription"];
if ($item_longdescription == "") {
	$item_longdescription = $_GET["item_longdescription"];
}
$item_barcode 		= $_POST["item_barcode"];
if ($item_barcode == "") {
	$item_barcode = $_GET["item_barcode"];
}
$item_barcode2 		= $_POST["item_barcode2"];
if ($item_barcode2 == "") {
	$item_barcode2 = $_GET["item_barcode2"];
}
$item_barcode3 		= $_POST["item_barcode3"];
if ($item_barcode3 == "") {
	$item_barcode3 = $_GET["item_barcode3"];
}
$GeneratedLines 	= $_POST["GeneratedLines"];
if ($GeneratedLines == "") {
	$GeneratedLines = $_GET["GeneratedLines"];
}
$itemtype 		    = $_POST["itemtype"];
if ($itemtype == "") {
	$itemtype = $_GET["itemtype"];
}

// ---- Item type handling: FINISHEDGOOD | PACKING | RAWMATERIAL | SEMIFINISHED ----
if (!function_exists('normalize_item_type')) {
	function normalize_item_type($t)
	{
		$t = strtoupper(trim((string)$t));
		$legacy = array('PACK' => 'PACKING', 'PRODUCTION' => 'FINISHEDGOOD');
		if (isset($legacy[$t])) $t = $legacy[$t];
		return in_array($t, array('FINISHEDGOOD', 'PACKING', 'RAWMATERIAL', 'SEMIFINISHED'), true) ? $t : '';
	}
	// Type is not stored in a column: it is derived from the tinyint flags.
	function derive_item_type($pack, $production, $semifinished)
	{
		if ((int)$pack == 1) return 'PACKING';
		if ((int)$semifinished == 1) return 'SEMIFINISHED';
		if ((int)$production == 1) return 'FINISHEDGOOD';
		return 'RAWMATERIAL';
	}
	// Sets the stock-type flags that go with the chosen type. Returns false if no valid type (flags untouched).
	function apply_item_type($t, &$item_pack, &$item_production, &$reverse_production, &$item_semifinished)
	{
		switch ($t) {
			case 'FINISHEDGOOD': $item_pack = 0; $item_production = 1; $reverse_production = 0; $item_semifinished = 0; return true;
			case 'PACKING':      $item_pack = 1; $item_production = 0; $reverse_production = 0; $item_semifinished = 0; return true;
			case 'RAWMATERIAL':  $item_pack = 0; $item_production = 0; $reverse_production = 0; $item_semifinished = 0; return true;
			case 'SEMIFINISHED': $item_pack = 0; $item_production = 0; $reverse_production = 0; $item_semifinished = 1; return true;
		}
		return false;
	}
}
$itemtype = normalize_item_type($itemtype);
$cost 				= $_POST["cost"];
if ($cost == "") {
	$cost = $_GET["cost"];
}
$item_lastcostprice = $_POST["item_lastcostprice"];
if ($item_lastcostprice == "") {
	$item_lastcostprice = $_GET["item_lastcostprice"];
}
$item_disporder		= $_POST["item_disporder"];
if ($item_disporder == "") {
	$item_disporder = $_GET["item_disporder"];
}
$item_minimumprice 	= $_POST["item_minimumprice"];
if ($item_minimumprice == "") {
	$item_minimumprice = $_GET["item_minimumprice"];
}
$item_discountper 	= $_POST["item_discountper"]; // if($item_discountper == ""){$item_discountper = $_GET["item_discountper"];}
$item_fixedcost 	= $_POST["item_fixedcost"]; // if($item_discountper == ""){$item_discountper = $_GET["item_discountper"];}
//echo "<br><br><br><br>Discount: " . $item_discountper;


$transfer 			= $_POST["transfer"];
if ($transfer == "") {
	$transfer = $_GET["transfer"];
}
$Item_ModifySellingPrice = $_POST["Item_ModifySellingPrice"];
if ($Item_ModifySellingPrice == "") {
	$Item_ModifySellingPrice = $_GET["Item_ModifySellingPrice"];
}
$category_code 		= $_POST["category_code"];
if ($category_code == "") {
	$category_code = $_GET["category_code"];
}
$category_name 		= $_POST["category_name"];
if ($category_name == "") {
	$category_name = $_GET["category_name"];
}
$lastcost 			= $_POST["lastcost"];
if ($lastcost == "") {
	$lastcost = $_GET["lastcost"];
}
$sellingprice1 		= $_POST["sellingprice1"];
if ($sellingprice1 == "") {
	$sellingprice1 = $_GET["sellingprice1"];
}
$sellingprice1base1	= $_POST["sellingprice1base1"];
if ($sellingprice1base1 == "") {
	$sellingprice1base1 = $_GET["sellingprice1base1"];
}
$sellingprice1base2	= $_POST["sellingprice1base2"];
if ($sellingprice1base2 == "") {
	$sellingprice1base2 = $_GET["sellingprice1base2"];
}
$sellingprice2 		= $_POST["sellingprice2"];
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
$sellingprice3 		= $_POST["sellingprice3"];
if ($sellingprice3 == "") {
	$sellingprice3 = $_GET["sellingprice3"];
}
$sellingprice3base1	= $_POST["sellingprice3base1"];
if ($sellingprice3base1 == "") {
	$sellingprice3base1 = $_GET["sellingprice3base1"];
}
$sellingprice3base2	= $_POST["sellingprice3base2"];
if ($sellingprice3base2 == "") {
	$sellingprice3base2 = $_GET["sellingprice3base2"];
}
$sellingprice4 		= $_POST["sellingprice4"];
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
$sellingprice5 		= $_POST["sellingprice5"];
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
$sellingprice6 		= $_POST["sellingprice6"];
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

$currency1 = $_POST["currency1"];
if ($currency1 == "") {
	$currency1 = $_GET["currency1"];
}
$currency2 = $_POST["currency2"];
if ($currency2 == "") {
	$currency2 = $_GET["currency2"];
}
$currency3 = $_POST["currency3"];
if ($currency3 == "") {
	$currency3 = $_GET["currency3"];
}
$currency4 = $_POST["currency4"];
if ($currency4 == "") {
	$currency4 = $_GET["currency4"];
}
$currency5 = $_POST["currency5"];
if ($currency5 == "") {
	$currency5 = $_GET["currency5"];
}
$currency6 = $_POST["currency6"];
if ($currency6 == "") {
	$currency6 = $_GET["currency6"];
}
$currency7 = $_POST["currency7"];
if ($currency7 == "") {
	$currency7 = $_GET["currency7"];
}

$item_businessPt1 = $_POST["item_businessPt1"];
if ($item_businessPt1 == "") {
	$item_businessPt1 = $_GET["item_businessPt1"];
}
$item_businessPt2 = $_POST["item_businessPt2"];
if ($item_businessPt2 == "") {
	$item_businessPt2 = $_GET["item_businessPt2"];
}
$item_businessPt3 = $_POST["item_businessPt3"];
if ($item_businessPt3 == "") {
	$item_businessPt3 = $_GET["item_businessPt3"];
}
$item_businessPt4 = $_POST["item_businessPt4"];
if ($item_businessPt4 == "") {
	$item_businessPt4 = $_GET["item_businessPt4"];
}
$item_businessPt5 = $_POST["item_businessPt5"];
if ($item_businessPt5 == "") {
	$item_businessPt5 = $_GET["item_businessPt5"];
}
$item_businessPt6 = $_POST["item_businessPt6"];
if ($item_businessPt6 == "") {
	$item_businessPt6 = $_GET["item_businessPt6"];
}

$attribute_code 	= $_POST["attribute_code"];
if ($attribute_code == "") {
	$attribute_code = $_GET["attribute_code"];
}
$attribute_desc 	= $_POST["attribute_desc"];
if ($attribute_desc == "") {
	$attribute_desc = $_GET["attribute_desc"];
}
$attribute_value 	= $_POST["attribute_value"];
if ($attribute_value == "") {
	$attribute_value = $_GET["attribute_value"];
}
$attribute_unit 	= $_POST["attribute_unit"];
if ($attribute_unit == "") {
	$attribute_unit = $_GET["attribute_unit"];
}


$Item_QtyToBeProduced 	= $_POST["Item_QtyToBeProduced"];
if ($Item_QtyToBeProduced == "") {
	$Item_QtyToBeProduced = $_GET["Item_QtyToBeProduced"];
}
$item_packgroupcode 	= $_POST["item_packgroupcode"];
if ($item_packgroupcode == "") {
	$item_packgroupcode = $_GET["item_packgroupcode"];
}
$item_packgroupname 	= $_POST["item_packgroupname"];
if ($item_packgroupname == "") {
	$item_packgroupname = $_GET["item_packgroupname"];
}
$item_packcode 			= $_POST["item_packcode"];
if ($item_packcode == "") {
	$item_packcode = $_GET["item_packcode"];
}
$item_packdesc	 		= $_POST["item_packdesc"];
if ($item_packdesc == "") {
	$item_packdesc = $_GET["item_packdesc"];
}
$item_warehousecode 	= $_POST["item_warehousecode"];
if ($item_warehousecode == "") {
	$item_warehousecode = $_GET["item_warehousecode"];
}
$item_warehousedesc 	= $_POST["item_warehousedesc"];
if ($item_warehousedesc == "") {
	$item_warehousedesc = $_GET["item_warehousedesc"];
}
$item_packbarcode 		= $_POST["item_packbarcode"];
if ($item_packbarcode == "") {
	$item_packbarcode = $_GET["item_packbarcode"];
}
$item_packqty 			= $_POST["item_packqty"];
if ($item_packqty == "") {
	$item_packqty = $_GET["item_packqty"];
}
$item_packcost 			= $_POST["item_packcost"];
if ($item_packcost == "") {
	$item_packcost = $_GET["item_packcost"];
}
$item_stage 			= $_POST["item_stage"];
if ($item_stage == "") {
	$item_stage = $_GET["item_stage"];
}
$iscalculated 			= $_POST["iscalculated"];
if ($iscalculated == "") {
	$iscalculated = $_GET["iscalculated"];
}

$deduction_amount 			= $_POST["deduction_amount"];
if ($deduction_amount == "") {
	$deduction_amount = $_GET["deduction_amount"];
}
$deduction_per 			= $_POST["deduction_per"];
if ($deduction_per == "") {
	$deduction_per = $_GET["deduction_per"];
}
$item_packfromdate 		= $_POST["item_packfromdate"];
if ($item_packfromdate == "") {
	$item_packfromdate = $_GET["item_packfromdate"];
}
$item_packtodate 		= $_POST["item_packtodate"];
if ($item_packtodate == "") {
	$item_packtodate = $_GET["item_packtodate"];
}
$item_promoqty 			= $_POST["item_promoqty"];
if ($item_promoqty == "") {
	$item_promoqty = $_GET["item_promoqty"];
}

$manufacture_code 	 = $_POST["manufacture_code"];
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

$rebate_id 			 = $_POST["rebate_id"];
if ($rebate_id == "") {
	$rebate_id = $_GET["rebate_id"];
}
$rebate_rangefrom    = $_POST["rebate_rangefrom"];
if ($rebate_rangefrom == "") {
	$rebate_rangefrom = $_GET["rebate_rangefrom"];
}
$rebate_rangeto 	 = $_POST["rebate_rangeto"];
if ($rebate_rangeto == "") {
	$rebate_rangeto = $_GET["rebate_rangeto"];
}
$rebate_per			 = $_POST["rebate_per"];
if ($rebate_per == "") {
	$rebate_per = $_GET["rebate_per"];
}

$txtitemreducer			 	= $_POST["txtitemreducer"];
if ($txtitemreducer == "") {
	$txtitemreducer = $_GET["txtitemreducer"];
}
$txtitemretarder			= $_POST["txtitemretarder"];
if ($txtitemretarder == "") {
	$txtitemretarder = $_GET["txtitemretarder"];
}

$txtitemShade			 	= $_POST["txtitemShade"];
if ($txtitemShade == "") {
	$txtitemShade = $_GET["txtitemShade"];
}
$txtitemStrength			= $_POST["txtitemStrength"];
if ($txtitemStrength == "") {
	$txtitemStrength = $_GET["txtitemStrength"];
}
$txtitemPacking			 	= $_POST["txtitemPacking"];
if ($txtitemPacking == "") {
	$txtitemPacking = $_GET["txtitemPacking"];
}
$itemViscosityDirect		= $_POST["itemViscosityDirect"];
if ($itemViscosityDirect == "") {
	$itemViscosityDirect = $_GET["itemViscosityDirect"];
}
$itemViscosityReduced		= $_POST["itemViscosityReduced"];
if ($itemViscosityReduced == "") {
	$itemViscosityReduced = $_GET["itemViscosityReduced"];
}

$txtitemgloss			 	= $_POST["txtitemgloss"];
if ($txtitemgloss == "") {
	$txtitemgloss = $_GET["txtitemgloss"];
}
$txtitemAdhesion			= $_POST["txtitemAdhesion"];
if ($txtitemAdhesion == "") {
	$txtitemAdhesion = $_GET["txtitemAdhesion"];
}

$txtitemAlkali			 	= $_POST["txtitemAlkali"];
if ($txtitemAlkali == "") {
	$txtitemAlkali = $_GET["txtitemAlkali"];
}
$txtitemscuff			 	= $_POST["txtitemscuff"];
if ($txtitemscuff == "") {
	$txtitemscuff = $_GET["txtitemscuff"];
}
$item_tax6			 	 	= $_POST["item_tax6"];
if ($item_tax6 == "") {
	$item_tax6 = $_GET["item_tax6"];
}
$item_tax1			 		= $_POST["item_tax1"];
if ($item_tax1 == "") {
	$item_tax1 = $_GET["item_tax1"];
}
$item_tax2			 		= $_POST["item_tax2"];
if ($item_tax2 == "") {
	$item_tax2 = $_GET["item_tax2"];
}
$item_tax3			 		= $_POST["item_tax3"];
if ($item_tax3 == "") {
	$item_tax3 = $_GET["item_tax3"];
}
$item_tax4			 		= $_POST["item_tax4"];
if ($item_tax4 == "") {
	$item_tax4 = $_GET["item_tax4"];
}
$item_tax5				 	= $_POST["item_tax5"];
if ($item_tax5 == "") {
	$item_tax5 = $_GET["item_tax5"];
}
$remaininglength			= $_POST["remaininglength"];
if ($remaininglength == "") {
	$remaininglength = $_GET["remaininglength"];
}
$item_codeexport			= $_POST["item_codeexport"];
if ($item_codeexport == "") {
	$item_codeexport = $_GET["item_codeexport"];
}
$item_descriptionexporten	= $_POST["item_descriptionexporten"];
if ($item_descriptionexporten == "") {
	$item_descriptionexporten = $_GET["item_codeexport"];
}
$item_descriptionexportar	= $_POST["item_descriptionexportar"];
if ($item_descriptionexportar == "") {
	$item_descriptionexportar = $_GET["item_descriptionexportar"];
}
$item_descriptionexportfr	= $_POST["item_descriptionexportfr"];
if ($item_descriptionexportfr == "") {
	$item_descriptionexportfr = $_GET["item_descriptionexportfr"];
}
$item_reducer				= $_POST["item_reducer"];
if ($item_reducer == "") {
	$item_reducer = $_GET["item_reducer"];
}
$currency_code				= $_POST["currency_code"];
if ($currency_code == "") {
	$currency_code = $_GET["currency_code"];
}
$username					= $_POST["username"];
if ($username == "") {
	$username = $_GET["username"];
}
$item_subsequence			= $_POST["item_subsequence"];
if ($item_subsequence == "") {
	$item_subsequence = $_GET["item_subsequence"];
}
$last_SubItemSeq			= $_POST["last_SubItemSeq"];
if ($last_SubItemSeq == "") {
	$last_SubItemSeq = $_GET["last_SubItemSeq"];
}
$vproject					= $_POST["vproject"];
if ($vproject == "") {
	$vproject = $_GET["vproject"];
}
$item_invoiceType			= $_POST["item_invoiceType"];
if ($item_invoiceType == "") {
	$item_invoiceType = $_GET["item_invoiceType"];
}
$item_isCatalogue			= $_POST["item_isCatalogue"];
if ($item_isCatalogue == "") {
	$item_isCatalogue = $_GET["item_isCatalogue"];
}
$item_isFees				= $_POST["item_isFees"];
if ($item_isFees == "") {
	$item_isFees = $_GET["item_isFees"];
}
$itemmobile					= $_POST["itemmobile"];
if ($itemmobile == "") {
	$itemmobile = $_GET["itemmobile"];
}

if (empty($Item_showInSalesReport)) $Item_showInSalesReport = 0;
if ($item_subsequence != '') {
	$seqlen = strlen($item_subsequence);
	$seqs = str_split($item_subsequence, 1);
	$i = 1;
	foreach ($seqs as $seq) {
		if ($seq == '#' && $i != $seqlen) $addedseq = '0';
		else if ($seq == '#' && $i == $seqlen) $addedseq = '1';
		else if ($seq == '*') $addedseq = 'A';
		else if ($seq == '-') $addedseq = '-';
		$AddedSeq = $AddedSeq . $addedseq;
		$i++;
	}
}

if ($last_SubItemSeq != '') $AddedSeq = $last_SubItemSeq;

if ($AddedSeq == '') $AddedSeq = "NULL";
else $AddedSeq = "'" . $AddedSeq . "'";
//echo $txtitemreducer; exit;

/// Ereg Replace

/*$item_remark = preg_replace("'", "\'", trim($item_remark));
$item_package = preg_replace("'", "\'", trim($item_package));
$item_description   = preg_replace("'", "\'", trim($item_description));
$item_descriptionf1 = preg_replace("'", "\'", trim($item_descriptionf1));
$item_descriptionf2 = preg_replace("'", "\'", trim($item_descriptionf2));
$item_longdescription = preg_replace("'", "\'", trim($item_longdescription));

$item_code 	   = preg_replace("'", "\'", trim($item_code));
$item_barcode  = preg_replace("'", "\'", trim($item_barcode));
$item_barcode2 = preg_replace("'", "\'", trim($item_barcode2));
$item_barcode3 = preg_replace("'", "\'", trim($item_barcode3));
 */
if ($item_isCatalogue == '') $item_isCatalogue = 0;
if ($item_isFees == '') 		$item_isFees = 0;
if ($itemmobile == '') 		$itemmobile = 0;

if ($item_fixedcost == '') $item_fixedcost = 0;
$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");
$PackdtOccurrenceReady = false;
$PackdtOccurrenceProbe = mysqli_query($connection, "SHOW COLUMNS FROM packdt LIKE 'packdt_id'");
if ($PackdtOccurrenceProbe && mysqli_num_rows($PackdtOccurrenceProbe) > 0) $PackdtOccurrenceReady = true;

if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
	mysqli_query($connection, "SET NAMES 'utf8'");
	mysqli_query($connection, 'SET CHARACTER SET utf8');
	mysqli_set_charset($connection, 'utf8');
}

/// Belongs to group
//$query_login = "select login_belongstogrp, user_name, language from " . $_SESSION['dbLabel'] . ".login where user_account='" . $_SESSION['useraccount'] . "' and Upper(Login_Schema) = Upper('" . $_SESSION['dbName'] . "')  ";
$query_login = "select ifnull(access_belongstogrp,0) as login_belongstogrp , access_name, language_name as language
			  from " . $_SESSION['dbLabel'] . ".access 
			  Left join " . $_SESSION['dbLabel'] . ".languages on languages.language_id = access_language 
			  where access_code='" . $_SESSION['useraccount'] . "' and access_id='" . $_SESSION['accessid'] . "'";
$resultlogin = mysqli_query($connection, $query_login) or die(mysqli_error($connection));
$row_login = mysqli_fetch_row($resultlogin);
$belongstogroup = $row_login[0];
$username = $row_login[1];
$language = $row_login[2];


$querylang = "select language, buttonclear, save, print, find, clear, results, page,	Add_button,check_button,remainchar,submit_button,excel
		from " . $_SESSION['dbLabel'] . ".buttons_label where language='$language' ";


$resultlang = mysqli_query($connection, $querylang) or die(mysqli_error($connection));
while ($rows = mysqli_fetch_array($resultlang)) {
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

//echo $_SESSION['dbName'];
/*query_setup = " Select base1 As base1, base2 as base2, Setup_Branch,DecimalBase, DecimalBase1, DecimalBase2,remaining_length as remaininglength, 
ifnull(Project_FromItems,0) as Project_FromItems,
				ifnull(alwaysClearPage,0) as alwaysClearPage, ifnull(subgroup_autoIncrement,0) as subgroup_autoIncrement from setup";
$result = mysqli_query($connection, $query_setup) or die(mysqli_error($connection));
while ($rowsetup = mysqli_fetch_array($result)) {
	extract($rowsetup);
}
	*/

$base1 =  getSmodulevalue('base1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$base2 =  getSmodulevalue('base2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

$Setup_Branch =  getSmodulevalue('Setup_Branch', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase =  getSmodulevalue('DecimalBase', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase1 =  getSmodulevalue('DecimalBase1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase2 =  getSmodulevalue('DecimalBase2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$remaininglength =   getSmodulevalue('remaining_length', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Project_FromItems =  getSmodulevalue('Project_FromItems', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$subgroup_autoIncrement =  getSmodulevalue('subgroup_autoIncrement', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$alwaysClearPage =  getSmodulevalue('alwaysClearPage', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

$query_setup = " Select CashReg_BarcodeLength as CashReg_BarcodeLength from cashregister where CashReg_BarcodeLength is not null and CashReg_BarcodeLength<>0 ";
$result = mysqli_query($connection, $query_setup) or die(mysqli_error($connection));
while ($rowsetup = mysqli_fetch_array($result)) {
	extract($rowsetup);
}
$Module_Mass = getCompanyConditionsvalue('Module_Mass', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

$Create_Projects = getCompanyConditionsvalue('Create_Projects', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
//echo$CashReg_BarcodeLength;exit;
/*
//fetching the name of the current user
$query_user_name = "select User_Name from " . $_SESSION['dbLabel'] . ".users where user_account='" . $_SESSION['useraccount'] . "'";
$result_user_name = mysqli_query($connection, $query_user_name);
$rows_user_name = mysqli_fetch_array($result_user_name);
extract($rows_user_name);
*/

//Read From Module Table
$querymodule = " Select ifNull(Module_Synchro,0) As Module_Synchro,ifNull(Module_AutoItemcode,0) as Module_AutoItemcode From Module ";
$resultmodule = mysqli_query($connection, $querymodule) or die(mysqli_error($connection));
while ($rowmodule = mysqli_fetch_array($resultmodule)) {
	extract($rowmodule);
}

if ($actionmode == 'AddAttr') {
	$itemdtid = $_GET['itemdtid'];
	if ($itemdtid != '') {
		$update = "update itemsdt set itemdt_value = '$Attr_val' where Item_Code= '$ItemCode' and ItemDt_ID = $itemdtid";
		$res= mysqli_query($connection, $update);
		
		
	} else {
		$q = "Select Count(*) from  itemsdt where Item_Code= '$ItemCode' and itemparam_code = '$attr_code'";
		$res = mysqli_query($connection, $q);
		$row = mysqli_fetch_array($res);
		if ($row[0] > 0) {
			$delete = "Delete from itemsdt where Item_Code= '$ItemCode' and itemparam_code = '$attr_code'";
			$res = mysqli_query($connection, $delete);
		}
		$q = "insert into itemsdt (Item_Code, ItemParam_Code,itemdt_value) values ('$ItemCode', '$attr_code','$Attr_val') ";
		$res = mysqli_query($connection, $q);
		if ($res) {
			$itemsdt_id=mysqli_insert_id($connection);
			$getColors = "Select TpgColor_Code,TpgColor_Familyname,Pantone_Code from tpgColor where upper(TpgColor_Code) = '$Attr_val'";
			$rescolors = mysqli_query($connection, $getColors);
			while ($rowcolors = mysqli_fetch_array($rescolors)) {
				extract($rowcolors);
			}
			$q = "Select Count(*) from  itemsdt where Item_Code= '$ItemCode' and upper(ItemParam_Code) = upper('Color')";
			$res = mysqli_query($connection, $q);
			$row = mysqli_fetch_array($res);
			if ($row[0] <= 0 && $TpgColor_Familyname != '') {
				$q2 = "insert into itemsdt (Item_Code, ItemParam_Code,itemdt_value) values ('$ItemCode', 'Color','$TpgColor_Familyname') ";
				mysqli_query($connection, $q2);
				$itemsdt_id=mysqli_insert_id($connection);
			} else if ($TpgColor_Familyname != '') {
				$q2 = "Update itemsdt set itemdt_value = '$TpgColor_Familyname' where Item_Code = '$ItemCode' and upper(ItemParam_Code) = upper('Color')  ";
				mysqli_query($connection, $q2);
			}
			$q = "Select Count(*) from  itemsdt where Item_Code= '$ItemCode' and  upper(ItemParam_Code) = upper('Pantone')";
			$res = mysqli_query($connection, $q);
			$row = mysqli_fetch_array($res);
			if ($row[0] <= 0 && $Pantone_Code != '') {
				$q2 = "insert into itemsdt (Item_Code, ItemParam_Code,itemdt_value) values ('$ItemCode', 'Pantone','$Pantone_Code') ";
				mysqli_query($connection, $q2);
				$itemsdt_id=mysqli_insert_id($connection);
			} else if ($Pantone_Code != '') {
				$q2 = "Update itemsdt set itemdt_value = '$Pantone_Code' where Item_Code = '$ItemCode' and upper(ItemParam_Code) = upper('Pantone')  ";
				mysqli_query($connection, $q2);
			}
		}
	}

	echo $item_id;
	echo "[BRK]";
	exit;
}

if ($actionmode == 'convertprices') {
	$price = $_GET['price'];
	$itemCurrency2 = $_GET['itemCurrency2'];
	$pdate = date('Y-m-d');
	$price1 = ConvertCurrency($itemCurrency2, $base1, $pdate, $price, $connection);
	$price2 = ConvertCurrency($itemCurrency2, $base2, $pdate, $price, $connection);

	echo "[BRK]";
	echo $price1;
	echo "[BRK]";
	echo $price2;
	exit;
}
if ($mainmode == 'convertSellingPrice') {
	$price = $_GET['price'];
	$currency_code = $_GET['currency_code'];
	$pdate = date('Y-m-d');
	$pricebase1 = ConvertCurrency($currency_code, $base1, $pdate, $price, $connection);
	$pricebase2 = ConvertCurrency($currency_code, $base2, $pdate, $price, $connection);

	echo "[BRK]";
	echo $pricebase1;
	echo "[BRK]";
	echo $pricebase2;
	exit;
}
// Create Item Code from Subgroup 
if ($actionmode == 'subGroupItemCode' && $subgroup_code != '' && $subgroup_autoIncrement == 1 && $item_code == '') {
	$queryseq = "select ifnull(subgroup_itemSequence,0)+1, subgroup_length from subgroup where subgroup_code = '$subgroup_code';";
	$resseq = mysqli_query($connection, $queryseq);
	$rowseq = mysqli_fetch_row($resseq);
	$seq = $rowseq[0];
	$length = $rowseq[1];

	$queryItem = "select concat('$subgroup_code','-',LPAD('$seq','$length',0))";
	$resItem = mysqli_query($connection, $queryItem);
	$rowItem = mysqli_fetch_row($resItem);
	$message = mysqli_error($connection);
	$itemcode = $rowItem[0];
	if ($length == '') $message .= "Subgroup Length is no defined";
	else if ($itemcode == '') $message .= "No Item Code was Created";


	echo "[BRK]";
	echo $message;
	echo "[BRK]";
	echo $itemcode;
	echo "[BRK]";
	echo $seq;
	exit;
}
// Save Item Option
if ($actionmode == 'saveOpt') {

	$opt_id 	= $_GET['opt_id'];
	$ItemCode 	= $_GET['ItemCode'];
	$optCode 	= $_GET['optCode'];
	$optQty 	= $_GET['optQty'];

	if ($optQty == '') $optQty = 0;

	$ErrorExists = 0;
	//check duplicate item
	$queryChk = "select 1 from item_option where itemOption_code = " . GetSQLValueString($optCode, 'text', $connection) . " and if('$opt_id'='', 1=1, itemOption_id <> '$opt_id') 
					and item_code = '$ItemCode' ";
	$resChk = mysqli_query($connection, $queryChk);
	$numRow = mysqli_num_rows($resChk);

	if ($numRow > 0) {
		$ErrorExists = 1;
		$messsage = "Duplicate Item Code. Item Already Exists!";
	}

	if ($ErrorExists == 0 && $opt_id == '') {
		$queryins = "insert into item_option (itemOption_code, item_code, itemOption_qty) values (" . GetSQLValueString($optCode, 'text', $connection) . ", " . GetSQLValueString($ItemCode, 'text', $connection) . ", $optQty );";
		$resins = mysqli_query($connection, $queryins);
		$messsage = mysqli_error($connection);
		
	}

	if ($ErrorExists == 0 && $opt_id != '') {
		$queryup = "update item_option set itemOption_code = " . GetSQLValueString($optCode, 'text', $connection) . ", 
						item_code = " . GetSQLValueString($ItemCode, 'text', $connection) . ", itemOption_qty =  $optQty 
					where itemOption_id = $opt_id";
		$resup = mysqli_query($connection, $queryup);
		$messsage = mysqli_error($connection);
	}

	echo "[BRK]";
	echo $messsage;
	echo "[BRK]";
	item_option($ItemCode, '', $submit_button, $clear, $connection);
	echo "[BRK]";
	exit;
}
if ($actionmode == 'getOpt') {
	$opt_id 	= $_GET['opt_id'];
	$ItemCode 	= $_GET['ItemCode'];
	echo "[BRK]";
	item_option($ItemCode, $opt_id, $submit_button, $clear, $connection);
	echo "[BRK]";
	exit;
}

if ($actionmode == 'deleteOpt') {
	$opt_id 	= $_GET['opt_id'];
	$ItemCode 	= $_GET['ItemCode'];

	$querydel = "delete from item_option where itemOption_id = $opt_id";
	$resdel = mysqli_query($connection, $querydel);
	$messsage = mysqli_error($connection);

	echo "[BRK]";
	echo $messsage;
	echo "[BRK]";
	item_option($ItemCode, '', $submit_button, $clear, $connection);
	echo "[BRK]";
	exit;
}

/*if ($actionmode == 'insertcostcentprice') {
	$query = "insert into costcenterPrice (costcenter_code,item_code, min_price) values ('$costcent_codep','$item_code',$min_price);";
	$res = mysqli_query($connection, $query);
	
	echo "[BRK]";
	itemcostcentprice('', $item_code, $connection);
	echo "[BRK]";
	showitemcostcentprice($costcenterprice_id, $item_code, $connection);
	exit;
} else if ($actionmode == 'updatecostcentprice') {
	$query = "update costcenterPrice set costcenter_code = '$costcent_codep', min_price = $min_price where costcenterprice_id = $costcenterprice_id;";
	$res = mysqli_query($connection, $query);
	echo "[BRK]";
	itemcostcentprice('', $item_code, $connection);
	echo "[BRK]";
	showitemcostcentprice($costcenterprice_id, $item_code, $connection);
	exit;
} else if ($actionmode == 'getItemCostcenterPrice') {
	echo "[BRK]";
	itemcostcentprice($costcenterprice_id,  $item_code, $connection);
	echo "[BRK]";
	showitemcostcentprice($costcenterprice_id, $item_code, $connection);
	exit;
} else if ($actionmode == 'deleteItemCostcenterPrice') {
	$query = "delete from costcenterPrice where costcenterprice_id = $costcenterprice_id";
	$res = mysqli_query($connection, $query);
	echo "[BRK]";
	itemcostcentprice('',  $item_code, $connection);
	echo "[BRK]";
	showitemcostcentprice('',  $item_code, $connection);
	exit;
}*/
function validate_item_asset_type_for_save($connection, $fixedAsset, $assetType, $mode, $itemId) {
    if (!$fixedAsset) return '';
    $assetType = strtoupper(trim((string)$assetType));
    if ($assetType == '' || strlen($assetType) > 20) die('Select an Asset Type before saving this Fixed Asset item.');
    $safeCode = mysqli_real_escape_string($connection, $assetType);
    $query = "SELECT 1 FROM setupparametersdt d
              INNER JOIN setupparameters s ON s.setupparameter_id = d.setupparameter_id
              WHERE UPPER(TRIM(s.setupparameter_code)) = 'ASSETTYPE'
                AND UPPER(TRIM(d.setupparameterdt_code)) = '$safeCode'
                AND (d.setupparameterdt_country_code IS NULL OR TRIM(d.setupparameterdt_country_code) = '')
              LIMIT 1";
    $result = mysqli_query($connection, $query);
    if (!$result) die('Cannot validate Asset Type: ' . mysqli_error($connection));
    if (!mysqli_num_rows($result)) die('Asset Type is not defined in Setup Parameters.');
    return $assetType;
}

$item_fixedasset_posted = isset($_POST['item_fixedasset']);
$item_assettype_posted = isset($_POST['item_assettype_code']);
$item_fixedasset = $item_fixedasset_posted && $_POST['item_fixedasset'] == '1' ? 1 : 0;
$item_assettype_code = $item_assettype_posted ? strtoupper(trim($_POST['item_assettype_code'])) : '';
if ($mainmode == 'edit' && (!$item_fixedasset_posted || !$item_assettype_posted)) {
    $currentItemId = mysqli_real_escape_string($connection, (string)$item_id);
    $currentAssetRes = mysqli_query($connection, "SELECT Item_FixedAsset, Item_AssetTypeCode FROM items WHERE item_id='$currentItemId' LIMIT 1");
    if ($currentAssetRes && ($currentAsset = mysqli_fetch_assoc($currentAssetRes))) {
        if (!$item_fixedasset_posted) $item_fixedasset = (int)$currentAsset['Item_FixedAsset'];
        if (!$item_assettype_posted) $item_assettype_code = (string)$currentAsset['Item_AssetTypeCode'];
    }
}

if ($mainmode == 'CopyItem' && $item_code != '' && $itemcopy != '') {
	$query = " select Item_Unit,Ledger_Number,Group_code,SubGroup_Code,Item_tax,item_printed,Project_Code,Item_tax1,Item_TTCinclude,CostCent_Code,Item_tax2,Item_tax3,ITEM_ACTIVE,Item_tax4,Item_Remark,Currency_code," .
		" Item_tax5,Item_Package,Item_Vat,Item_Description,item_longdescription,item_BelongsToGroup,Item_CostMethod,Item_UnitSalesDesc, " .
		" Item_SellingPrice1,Item_SellingPrice1Base1,Item_SellingPrice1Base2, 
			   Item_SellingPrice2,Item_SellingPrice2Base1,Item_SellingPrice2Base2,
			   Item_SellingPrice3,Item_SellingPrice3Base1,Item_SellingPrice3Base2,
			   Item_SellingPrice4,Item_SellingPrice4Base1,Item_SellingPrice4Base2,
			   Item_SellingPrice5,Item_SellingPrice5Base1,Item_SellingPrice5Base2,
			   Item_SellingPrice6,Item_SellingPrice6Base1,Item_SellingPrice6Base2,item_pack,Item_ReverseProduction,Item_Production,item_promotion,Item_NonStock,
			   Item_Weight,ITEM_MINQTY,item_sgan,ITEM_MAXQTY,item_withserialno,Item_ModifySellingPrice,EvaluateQtyUnit,item_transfer,item_barcode,item_barcode2,item_barcode3,category_code,Item_SemiFinished, Item_WarehouseCode, 
			   Item_UnitPurchaseDesc, Item_Volume, Item_DescriptionF1, Item_DescriptionF2, Item_NetWeight, Item_Color, item_lastcostprice, item_disporder, item_minimumprice, item_vattype, Owner_Branch, item_discountper,
			   item_codeexport,item_descriptionexporten,item_descriptionexportar,item_descriptionexportfr,item_fixedcost,item_reducer,item_retarder, item_Shade,item_Strength,item_Packing,item_ViscosityDirect,
			   item_ViscosityReduced,item_gloss,item_Adhesion,item_Alkali,item_scuff, Item_SubSequence,Item_SysDateTime, item_createdBy, last_SubItemSeq, Item_showInSalesReport,
			   item_businessPt1,item_businessPt2,item_businessPt3,item_businessPt4,item_businessPt5,item_businessPt6, item_gift, item_businessPoint, item_invoiceType, item_isCatalogue, item_isFees, item_mobile, item_class, item_currency2,
			   Item_SellingPrice7 as ItemSellingPrice7, Item_SellingPrice7base1 as ItemSellingPrice7base1, Item_SellingPrice7base2 as ItemSellingPrice7base2, 
			   item_businessPt7 as itembusinessPt7, Currency_Code1, Currency_Code2, Currency_Code3, Currency_Code4, Currency_Code5, Currency_Code6, Currency_Code7,item_withmplreel,item_country,Item_FixedAsset,Item_AssetTypeCode,Item_AltUnitQty
			   from items where item_code = '$itemcopy';";
	$result = mysqli_query($connection, $query);
	$rws = mysqli_fetch_array($result);
	extract($rws);
	$item_fixedasset = (int)$Item_FixedAsset;
	$item_assettype_code = trim((string)$Item_AssetTypeCode);

	if ($item_quantity == '') 					$item_quantity 				= $Item_Unit;
	if ($supplier_code == '') 					$supplier_code 				= $Ledger_Number;
	if ($group_code == '') 						$group_code 				= $Group_code;
	if ($subgroup_code == '') 					$subgroup_code 				= $SubGroup_Code;
	if ($item_tax1 == '') 						$item_tax1 					= $Item_tax;
	if ($item_print == '') 						$item_print 				= $item_printed;
	if ($project_code == '') 					$project_code	 			= $Project_Code;
	if ($item_tax2 == '') 						$item_tax2 					= $Item_tax1;
	if ($Item_TTCinclude == '') 					$Item_TTCinclude 			= $ttc_include;
	if ($costcent_code == '') 					$costcent_code 				= $CostCent_Code;
	if ($item_tax3 == '') 						$item_tax3 					= $Item_tax2;
	if ($item_tax4 == '') 						$item_tax4 					= $Item_tax4;
	if ($item_active == '') 						$item_active 				= $ITEM_ACTIVE;
	if ($item_tax5 == '') 						$item_tax5 					= $ITEM_ACTIVE;
	if ($Item_Remark == '') 						$Item_Remark 				= $item_remark;
	if ($currency == '') 						$currency 					= $Currency_code;
	if ($item_tax6 == '') 						$item_tax6 					= $Item_tax5;
	if ($item_package == '') 					$item_package 				= $Item_Package;
	if ($item_vat == '') 						$item_vat	 				= $Item_Vat;
	if ($item_description == '') 				$item_description 			= $Item_Description;
	if ($item_longdescription == '') 			$item_longdescription 		= $item_longdescription;
	if ($cost == '') 							$cost 						= $Item_CostMethod;
	if ($item_unitsales == '') 					$item_unitsales 			= $Item_UnitSalesDesc;
	if ($sellingprice1 == '') 					$sellingprice1 				= $Item_SellingPrice1;
	if ($sellingprice1base1 == '') 				$sellingprice1base1 		= $Item_SellingPrice1Base1;
	if ($sellingprice1base2 == '') 				$sellingprice1base2 		= $Item_SellingPrice1Base2;
	if ($sellingprice2 == '') 					$sellingprice2 				= $Item_SellingPrice2;
	if ($sellingprice2base1 == '') 				$sellingprice2base1 		= $Item_SellingPrice2Base1;
	if ($sellingprice2base2 == '') 				$sellingprice2base2 		= $Item_SellingPrice2Base2;
	if ($sellingprice3 == '') 					$sellingprice3 				= $Item_SellingPrice3;
	if ($sellingprice3base1 == '') 				$sellingprice3base1 		= $Item_SellingPrice3Base1;
	if ($sellingprice3base2 == '') 				$sellingprice3base2 		= $Item_SellingPrice3Base2;
	if ($sellingprice4 == '') 					$sellingprice4 				= $Item_SellingPrice4;
	if ($Item_SellingPrice4Base1 == '') 			$Item_SellingPrice4Base1 	= $Item_SellingPrice4Base1;
	if ($sellingprice4base2 == '') 				$sellingprice4base2 		= $Item_SellingPrice4Base2;
	if ($sellingprice5 == '') 					$sellingprice5 				= $Item_SellingPrice5;
	if ($sellingprice5base1 == '') 				$sellingprice5base1 		= $Item_SellingPrice5Base1;
	if ($sellingprice5base2 == '') 				$sellingprice5base2 		= $Item_SellingPrice5Base2;
	if ($sellingprice6 == '') 					$sellingprice6 				= $Item_SellingPrice6;
	if ($sellingprice6base1 == '') 				$sellingprice6base1 		= $Item_SellingPrice6Base1;
	if ($sellingprice6base2 == '') 				$sellingprice6base2 		= $Item_SellingPrice6Base2;
	if ($item_pack == '') 						$item_pack 					= $item_pack;
	if ($reverse_production == '') 				$reverse_production 		= $Item_ReverseProduction;
	if ($item_production == '') 					$item_production 			= $Item_Production;
	if ($item_promotion == '') 					$item_promotion 			= $item_promotion;
	if ($nonstock_item == '') 					$nonstock_item 				= $Item_NonStock;
	if ($item_weight == '') 						$item_weight 				= $Item_Weight;
	if ($item_minqty == '') 						$item_minqty 				= $ITEM_MINQTY;

	if ($item_sgan == '') 						$item_sgan 				    = $item_sgan;

	if ($item_maxqty == '') 						$item_maxqty 				= $ITEM_MAXQTY;
	if ($item_withserialno == '') 				$item_withserialno 			= $item_withserialno;
	if ($item_withmplreel == '') 				$item_withmplreel 			= $item_withmplreel;
	if ($item_country == '') 				$item_country 			= $item_country;
	
	if ($Item_ModifySellingPrice == '') 			$Item_ModifySellingPrice 	= $Item_ModifySellingPrice;
	if ($EvaluateQtyUnit == '') 					$EvaluateQtyUnit 			= $EvaluateQtyUnit;
	if ($transfer == '') 						$transfer 					= $item_transfer;
	if ($item_barcode == '') 					$item_barcode 				= $item_barcode;
	if ($item_barcode2 == '') 					$item_barcode2 				= $item_barcode2;
	if ($item_barcode3 == '') 					$item_barcode3 				= $item_barcode3;
	if ($category_code == '') 					$category_code 				= $category_code;
	if ($item_semifinished == '') 				$item_semifinished 			= $Item_SemiFinished;
	if ($warehouse_code == '') 					$warehouse_code 			= $Item_WarehouseCode;
	if ($item_unitpurchase == '') 				$item_unitpurchase 			= $Item_UnitPurchaseDesc;
	if ($item_altunitqty == '') 				$item_altunitqty 			= $Item_AltUnitQty;	if ($item_volume == '') 						$item_volume 				= $Item_Volume;
	if ($item_descriptionf1 == '') 				$item_descriptionf1 		= $Item_DescriptionF1;
	if ($item_descriptionf2 == '') 				$item_descriptionf2 		= $Item_DescriptionF2;
	if ($item_netweight == '') 					$item_netweight 			= $Item_NetWeight;
	if ($item_color == '') 						$item_color 				= $Item_Color;
	if ($item_lastcostprice == '') 				$item_lastcostprice 		= $item_lastcostprice;
	if ($item_disporder == '') 					$item_disporder 			= $item_disporder;
	if ($item_minimumprice == '') 				$item_minimumprice 			= $item_minimumprice;
	if ($item_vattype == '') 					$item_vattype 				= $item_vattype;
	if ($Setup_Branch == '') 					$Setup_Branch 				= $Owner_Branch;
	if ($item_discountper == '') 				$item_discountper 			= $item_discountper;
	if ($item_codeexport == '') 					$item_codeexport 			= $item_codeexport;
	if ($item_descriptionexporten == '') 		$item_descriptionexporten 	= $item_descriptionexporten;
	if ($item_descriptionexportar == '') 		$item_descriptionexportar 	= $item_descriptionexportar;
	if ($item_descriptionexportfr == '') 		$item_descriptionexportfr 	= $item_descriptionexportfr;
	if ($item_fixedcost == '') 					$item_fixedcost 			= $item_fixedcost;
	if ($txtitemreducer == '') 					$txtitemreducer 			= $item_reducer;
	if ($item_reducer == '') 					$item_reducer 				= $item_retarder;
	if ($txtitemShade == '') 					$txtitemShade 				= $item_Shade;
	if ($txtitemStrength == '') 					$txtitemStrength 			= $item_Strength;
	if ($txtitemPacking == '') 					$txtitemPacking 			= $item_Packing;
	if ($itemViscosityDirect == '') 				$itemViscosityDirect 		= $item_ViscosityDirect;
	if ($itemViscosityReduced == '') 			$itemViscosityReduced 		= $item_ViscosityReduced;
	if ($txtitemgloss == '') 					$txtitemgloss 				= $item_gloss;
	if ($txtitemAdhesion == '') 					$txtitemAdhesion 			= $item_Adhesion;
	if ($txtitemAlkali == '') 					$txtitemAlkali 				= $item_Alkali;
	if ($txtitemscuff == '') 					$txtitemscuff 				= $item_scuff;
	if ($item_subsequence == '') 				$item_subsequence 			= $Item_SubSequence;

	if ($item_businessPt1 == '') 				$item_businessPt1 			= $item_businessPt1;
	if ($item_businessPt2 == '') 				$item_businessPt2 			= $item_businessPt2;
	if ($item_businessPt3 == '') 				$item_businessPt3 			= $item_businessPt3;
	if ($item_businessPt4 == '') 				$item_businessPt4 			= $item_businessPt4;
	if ($item_businessPt5 == '') 				$item_businessPt5 			= $item_businessPt5;
	if ($item_businessPt6 == '') 				$item_businessPt6 			= $item_businessPt6;
	if ($itemclass == '') 						$itemclass 					= $item_class;
	if ($itemCurrency2 == '') 					$itemCurrency2 				= $item_currency2;
	if ($sellingprice7 == '') 					$sellingprice7 				= $ItemSellingPrice7;
	if ($sellingprice7base1 == '') 				$sellingprice7base1 		= $ItemSellingPrice7base1;
	if ($sellingprice7base2 == '') 				$sellingprice7base2 		= $ItemSellingPrice7base2;
	if ($item_businessPt7 == '') 				$item_businessPt7 			= $itembusinessPt7;
	if ($currency1 == '') 						$currency1 					= $Currency_Code1;
	if ($currency2 == '') 						$currency2 					= $Currency_Code2;
	if ($currency3 == '') 						$currency3 					= $Currency_Code3;
	if ($currency4 == '') 						$currency4 					= $Currency_Code4;
	if ($currency5 == '') 						$currency5 					= $Currency_Code5;
	if ($currency6 == '') 						$currency6 					= $Currency_Code6;
	if ($currency7 == '') 						$currency7 					= $Currency_Code7;

	$item_semifinished_src = $Item_SemiFinished;
	if ($itemtype == '') $itemtype = derive_item_type($item_pack, $item_production, $item_semifinished_src);
	apply_item_type($itemtype, $item_pack, $item_production, $reverse_production, $item_semifinished);

$item_assettype_code = validate_item_asset_type_for_save($connection, $item_fixedasset, $item_assettype_code, $mainmode, $item_id);

	fbegin($connection);
	$item_id = get_next_item_id($connection);
	fcommit($connection);

	$query_items = "insert into items (item_id,Item_Code,Item_Unit,Ledger_Number,Group_code,SubGroup_Code,Item_tax,item_printed,Project_Code,Item_tax1,Item_TTCinclude,CostCent_Code," .
		"Item_tax2,Item_tax3,ITEM_ACTIVE,Item_tax4,Item_Remark,Currency_code,Item_tax5,Item_Package,Item_Vat,Item_Description,item_longdescription,item_BelongsToGroup,Item_CostMethod,Item_UnitSalesDesc,
				Item_SellingPrice1,Item_SellingPrice1Base1,Item_SellingPrice1Base2,
				Item_SellingPrice2,Item_SellingPrice2Base1,Item_SellingPrice2Base2,
				Item_SellingPrice3,Item_SellingPrice3Base1,Item_SellingPrice3Base2,
				Item_SellingPrice4,Item_SellingPrice4Base1,Item_SellingPrice4Base2,
				Item_SellingPrice5,Item_SellingPrice5Base1,Item_SellingPrice5Base2,
				Item_SellingPrice6,Item_SellingPrice6Base1,Item_SellingPrice6Base2,item_pack,Item_ReverseProduction,Item_Production,item_promotion,Item_NonStock,
				Item_Weight,ITEM_MINQTY,item_sgan,ITEM_MAXQTY,item_withserialno,Item_ModifySellingPrice,EvaluateQtyUnit,item_transfer,item_barcode,item_barcode2,item_barcode3,category_code,Item_SemiFinished, Item_WarehouseCode, 
				Item_UnitPurchaseDesc, Item_Volume, Item_DescriptionF1, Item_DescriptionF2, Item_NetWeight, Item_Color, item_lastcostprice, item_disporder, item_minimumprice, item_vattype, Owner_Branch, item_discountper,item_codeexport,item_descriptionexporten,item_descriptionexportar,
				item_descriptionexportfr,item_fixedcost,item_reducer,item_retarder, item_Shade,item_Strength,item_Packing,item_ViscosityDirect,item_ViscosityReduced,item_gloss,item_Adhesion,item_Alkali,item_scuff, 
				Item_SubSequence,Item_SysDateTime, item_createdBy, last_SubItemSeq, Item_showInSalesReport, item_businessPt1,item_businessPt2,item_businessPt3,item_businessPt4,item_businessPt5,item_businessPt6,
				item_gift, item_businessPoint, item_invoiceType, item_isCatalogue, item_isFees, item_mobile, item_class, item_currency2,
				Item_SellingPrice7, Item_SellingPrice7base1, Item_SellingPrice7base2, item_businessPt7,
				Currency_Code1, Currency_Code2, Currency_Code3, Currency_Code4, Currency_Code5, Currency_Code6, Currency_Code7,item_withmplreel,item_country,Item_FixedAsset,Item_AssetTypeCode,Item_AltUnitQty)
				values(" . GetSQLValueString($item_id, 'text', $connection) . "," . GetSQLValueString(strtoupper($item_code), 'text', $connection) . "," . GetSQLValueString($item_quantity, 'text', $connection) . "," . GetSQLValueString($supplier_code, 'text', $connection) . "," . GetSQLValueString($group_code, 'text', $connection) . "," . GetSQLValueString($subgroup_code, 'text', $connection) . "," . GetSQLValueString($item_tax1, 'text', $connection) . "," . GetSQLValueString($item_print, 'text', $connection) . "," . GetSQLValueString($project_code, 'text', $connection) . "," . GetSQLValueString($item_tax2, 'text', $connection) . "," . GetSQLValueString($ttc_include, 'text', $connection) . "," . GetSQLValueString($costcent_code, 'text', $connection) . "," .
		"" . GetSQLValueString($item_tax3, 'text', $connection) . "," . GetSQLValueString($item_tax4, 'text', $connection) . "," . GetSQLValueString($item_active, 'text', $connection) . "," . GetSQLValueString($item_tax5, 'text', $connection) . "," . GetSQLValueString($item_remark, 'text', $connection) . "," . GetSQLValueString($currency, 'text', $connection) . "," . GetSQLValueString($item_tax6, 'text', $connection) . "," . GetSQLValueString($item_package, 'text', $connection) . "," . GetSQLValueString($item_vat, 'text', $connection) . "," . GetSQLValueString($item_description, 'text', $connection) . "," . GetSQLValueString($item_longdescription, 'text', $connection) . ",$belongstogroup," . GetSQLValueString($cost, 'text', $connection) . "," . GetSQLValueString($item_unitsales, 'text', $connection) . ",
				" . GetSQLValueString($sellingprice1, 'text', $connection) . "," . GetSQLValueString($sellingprice1base1, 'text', $connection) . "," . GetSQLValueString($sellingprice1base2, 'text', $connection) . ",
				" . GetSQLValueString($sellingprice2, 'text', $connection) . "," . GetSQLValueString($sellingprice2base1, 'text', $connection) . "," . GetSQLValueString($sellingprice2base2, 'text', $connection) . ",
				" . GetSQLValueString($sellingprice3, 'text', $connection) . "," . GetSQLValueString($sellingprice3base1, 'text', $connection) . "," . GetSQLValueString($sellingprice3base2, 'text', $connection) . ",
				" . GetSQLValueString($sellingprice4, 'text', $connection) . "," . GetSQLValueString($sellingprice4base1, 'text', $connection) . "," . GetSQLValueString($sellingprice4base2, 'text', $connection) . ",
				" . GetSQLValueString($sellingprice5, 'text', $connection) . "," . GetSQLValueString($sellingprice5base1, 'text', $connection) . "," . GetSQLValueString($sellingprice5base2, 'text', $connection) . ",
				" . GetSQLValueString($sellingprice6, 'text', $connection) . "," . GetSQLValueString($sellingprice6base1, 'text', $connection) . "," . GetSQLValueString($sellingprice6base2, 'text', $connection) . "," . GetSQLValueString($item_pack, 'text', $connection) . "," . GetSQLValueString($reverse_production, 'text', $connection) . "," . GetSQLValueString($item_production, 'text', $connection) . ", " . GetSQLValueString($item_promotion, 'text', $connection) . "," . GetSQLValueString($nonstock_item, 'text', $connection) . ",
				" . GetSQLValueString($item_weight, 'text', $connection) . "," . GetSQLValueString($item_minqty, 'text', $connection) . "," . GetSQLValueString($item_sgan, 'text', $connection) . "," . GetSQLValueString($item_maxqty, 'text', $connection) . "," . GetSQLValueString($item_withserialno, 'text', $connection) . "," . GetSQLValueString($Item_ModifySellingPrice, 'text', $connection) . ", " . GetSQLValueString($EvaluateQtyUnit, 'text', $connection) . "," . GetSQLValueString($transfer, 'text', $connection) . ",
				" . GetSQLValueString($item_barcode, 'text', $connection) . ", " . GetSQLValueString($item_barcode2, 'text', $connection) . "," . GetSQLValueString($item_barcode3, 'text', $connection) . "," . GetSQLValueString($category_code, 'text', $connection) . "," . GetSQLValueString($item_semifinished, 'text', $connection) . "," . GetSQLValueString($warehouse_code, 'text', $connection) . ", " . GetSQLValueString($item_unitpurchase, 'text', $connection) . ", " . GetSQLValueString($item_volume, 'text', $connection) . ",
				" . GetSQLValueString($item_descriptionf1, 'text', $connection) . "," . GetSQLValueString($item_descriptionf2, 'text', $connection) . ", " . GetSQLValueString($item_netweight, 'text', $connection) . "," . GetSQLValueString($item_color, 'text', $connection) . ", " . GetSQLValueString($item_lastcostprice, 'text', $connection) . ", " . GetSQLValueString($item_disporder, 'text', $connection) . ", " . GetSQLValueString($item_minimumprice, 'text', $connection) . ", " . GetSQLValueString($item_vattype, 'text', $connection) . ", " . GetSQLValueString($Setup_Branch, 'text', $connection) . ", " . $item_discountper . "
				, " . GetSQLValueString($item_codeexport, 'text', $connection) . "
				, " . GetSQLValueString($item_descriptionexporten, 'text', $connection) . "
				, " . GetSQLValueString($item_descriptionexportar, 'text', $connection) . "
				, " . GetSQLValueString($item_descriptionexportfr, 'text', $connection) . "
				, " . GetSQLValueString($item_fixedcost, 'text', $connection) . "
				, " . GetSQLValueString($txtitemreducer, 'text', $connection) . ", " . GetSQLValueString($item_reducer, 'text', $connection) . ",  " . GetSQLValueString($txtitemShade, 'text', $connection) . ", " . GetSQLValueString($txtitemStrength, 'text', $connection) . ", " . GetSQLValueString($txtitemPacking, 'text', $connection) . ", " . GetSQLValueString($itemViscosityDirect, 'text', $connection) . ", " . GetSQLValueString($itemViscosityReduced, 'text', $connection) . "," . GetSQLValueString($txtitemgloss, 'text', $connection) . ", " . GetSQLValueString($txtitemAdhesion, 'text', $connection) . "," . GetSQLValueString($txtitemAlkali, 'text', $connection) . ", " . GetSQLValueString($txtitemscuff, 'text', $connection) . ", " . GetSQLValueString($item_subsequence, 'text', $connection) . "
				, now(), " . GetSQLValueString($_SESSION['useraccount'], 'text', $connection) . ", $AddedSeq, $Item_showInSalesReport, " . GetSQLValueString($item_businessPt1, 'text', $connection) . ", " . GetSQLValueString($item_businessPt2, 'text', $connection) . "," . GetSQLValueString($item_businessPt3, 'text', $connection) . "
				," . GetSQLValueString($item_businessPt4, 'text', $connection) . ", " . GetSQLValueString($item_businessPt5, 'text', $connection) . "," . GetSQLValueString($item_businessPt6, 'text', $connection) . "," . GetSQLValueString($item_gift, 'text', $connection) . ", " . GetSQLValueString($item_businessPoint, 'text', $connection) . "
				, " . GetSQLValueString($item_invoiceType, 'text', $connection) . "," . GetSQLValueString($item_isCatalogue, 'text', $connection) . ", " . GetSQLValueString($item_isFees, 'text', $connection) . ", " . GetSQLValueString($item_mobile, 'text', $connection) . ", " . GetSQLValueString($itemclass, 'text', $connection) . ", " . GetSQLValueString($itemCurrency2, 'text', $connection) . "
				, " . GetSQLValueString($sellingprice7, 'text', $connection) . ", " . GetSQLValueString($sellingprice7base1, 'text', $connection) . ", " . GetSQLValueString($sellingprice7base2, 'text', $connection) . "," . GetSQLValueString($item_businessPt7, 'text', $connection) . "
				, " . GetSQLValueString($currency1, 'text', $connection) . ", " . GetSQLValueString($currency2, 'text', $connection) . ", " . GetSQLValueString($currency3, 'text', $connection) . ", " . GetSQLValueString($currency4, 'text', $connection) . ", " . GetSQLValueString($currency5, 'text', $connection) . ", " . GetSQLValueString($currency6, 'text', $connection) . ", " . GetSQLValueString($currency7, 'text', $connection) . "," . GetSQLValueString($item_withmplreel, 'text', $connection) . ",
				" . GetSQLValueString($item_country, 'text', $connection) . "," . (int)$item_fixedasset . "," . GetSQLValueString($item_assettype_code, 'text', $connection) . "," . (is_numeric($item_altunitqty) ? $item_altunitqty : 1) . ")"; //echo $query_items;echo "<br>";

	//echo $query_items; //exit;
	$result_items = mysqli_query($connection, $query_items);
	if ($config['log_file'] == 1) {
		$transType = "I";
		$company = explode("_", $_SESSION['dbName']);
		$currCompany = strtoupper($company[0]);
		$query_insertToHistory  = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$item_id', '" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'items', '$currCompany')";
		//echo $query_insertToHistory;exit;
		$result_insertToHistory = mysqli_query($connection, $query_insertToHistory);
	}
	if ($result_items) {


		$queryparam = "	insert into itemsdt (Item_Code, ItemParam_Code)
						select '" . $item_code . "',ItemParam_Code
						from itemsparam
						where ItemParam_Code not in (select ItemParam_Code from itemsdt where Item_Code = '" . $item_code . "') "; //echo $queryparam;echo "<br>";
		$resparam = mysqli_query($connection, $queryparam);
		$itemsdt_id=mysqli_insert_id($connection);
		

		if ($Project_FromItems == 1 && $vproject == 1 && $Create_Projects == 1) {
			$maxproj = "select ifnull(max(project_id),0)+1 from project";
			$resmax = mysqli_query($connection, $maxproj);
			$rwmax = mysqli_fetch_row($resmax);
			$project_id = $rwmax[0];

			$query_project = "insert into project (Project_Code, Project_Name, Project_Deactivate, Project_date, Project_BelongsToGroup, Synchronized,Project_posted, project_id)
							values ('" . $item_code . "','" . $item_description . "',0,now(),0,0,0,$project_id)"; //echo $query_project;echo "<br>";exit;
			$resproj = mysqli_query($connection, $query_project);
			if($resproj){
				if($config['log_file']==1){ 
					$transType="I"; 
					$company= explode("_",$_SESSION['dbName']); 
					$currCompany = strtoupper($company[0]); 
					$query_insertToHistory = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$item_code','" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'project', '$currCompany')"; 
					$result_insertToHistory= mysqli_query($connection, $query_insertToHistory) or die(mysqli_error($connection)); 
				}
			}
			$upd = "update items set Project_Code = '$item_code' where item_code = '$item_code';";
			$res = mysqli_query($connection, $upd);
			
		}
		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'I', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}
//exit;			
}

$category_code = trim($category_code);
$category_name = trim($category_name);
if ($category_code != '') {
	$categoryCodeEsc = mysqli_real_escape_string($connection, $category_code);
	$categoryLookup = mysqli_query($connection, "select category_code from category where category_code = '$categoryCodeEsc' limit 1");
	if (!$categoryLookup || mysqli_num_rows($categoryLookup) == 0) {
		$resolvedCategoryCode = '';
		if ($category_name != '') {
			$categoryNameEsc = mysqli_real_escape_string($connection, $category_name);
			$categoryNameLookup = mysqli_query($connection, "select category_code from category where category_name = '$categoryNameEsc' limit 1");
			if ($categoryNameLookup && mysqli_num_rows($categoryNameLookup) > 0) {
				$categoryNameRow = mysqli_fetch_row($categoryNameLookup);
				$resolvedCategoryCode = $categoryNameRow[0];
			}
		}
		if ($resolvedCategoryCode == '' && $mainmode == 'edit' && $item_id != '') {
			$itemIdEsc = mysqli_real_escape_string($connection, $item_id);
			$itemCategoryLookup = mysqli_query($connection, "select category_code from items where item_id = '$itemIdEsc' limit 1");
			if ($itemCategoryLookup && mysqli_num_rows($itemCategoryLookup) > 0) {
				$itemCategoryRow = mysqli_fetch_row($itemCategoryLookup);
				$resolvedCategoryCode = $itemCategoryRow[0];
			}
		}
		$category_code = $resolvedCategoryCode;
	}
}

$sequenceContextGroupCode = $group_code;
$sequenceContextSubgroupCode = $subgroup_code;
$sequenceContextCategoryCode = $category_code;
$sequenceContextWarehouseCode = $warehouse_code;
$sequenceContextSupplierCode = $supplier_code;
$sequenceContextBarcode = $item_barcode;
$sequenceContextTypedPrefix = $item_code;

$costcent_code = "" . $costcent_code;
$project_code = "" . $project_code;

if ($costcent_code == '')  $costcent_code = "NULL";
else  $costcent_code = "'$costcent_code'";

if ($project_code == '')  $project_code = "NULL";
else  $project_code = "'$project_code'";

if (empty($group_code))  $group_code = "NULL";
else  $group_code = "'$group_code'";

if (empty($subgroup_code))  $subgroup_code = "NULL";
else  $subgroup_code = "'$subgroup_code'";

if (empty($supplier_code))  $supplier_code = "NULL";
else  $supplier_code = "'$supplier_code'";

if (empty($category_code))  $category_code = "NULL";
else  $category_code = "'" . mysqli_real_escape_string($connection, $category_code) . "'";

if (empty($warehouse_code))  $warehouse_code = "NULL";
else  $warehouse_code = "'$warehouse_code'";

if ($item_quantity == '')	$item_quantity = 1;
if ($txtitemPacking == '') $txtitemPacking = 1;

if ($item_tax6 == '')	  $item_tax6 = 0;
if ($item_tax1 == '')	  $item_tax1 = 0;
if ($item_tax2 == '')	  $item_tax2 = 0;
if ($item_tax3 == '')	  $item_tax3 = 0;
if ($item_tax4 == '')	  $item_tax4 = 0;
if ($item_tax5 == '')	  $item_tax5 = 0;
if ($item_vat == '')	  $item_vat = 0;
if ($item_vattype == '') $item_vattype = 1;

if ($sellingprice1 == '')	$sellingprice1 = '0';
if ($sellingprice2 == '')	$sellingprice2 = '0';
if ($sellingprice3 == '')	$sellingprice3 = '0';
if ($sellingprice4 == '')	$sellingprice4 = '0';
if ($sellingprice5 == '')	$sellingprice5 = '0';
if ($sellingprice6 == '')	$sellingprice6 = '0';
if ($currency1 == '') $currency1 = $currency;
if ($currency2 == '') $currency2 = $currency;
if ($currency3 == '') $currency3 = $currency;
if ($currency4 == '') $currency4 = $currency;
if ($currency5 == '') $currency5 = $currency;
if ($currency6 == '') $currency6 = $currency;
if ($currency7 == '') $currency7 = $currency;

if ($item_businessPt1 == '')	$item_businessPt1 = '0';
if ($item_businessPt2 == '')	$item_businessPt2 = '0';
if ($item_businessPt3 == '')	$item_businessPt3 = '0';
if ($item_businessPt4 == '')	$item_businessPt4 = '0';
if ($item_businessPt5 == '')	$item_businessPt5 = '0';
if ($item_businessPt6 == '')	$item_businessPt6 = '0';


if ($item_weight == '')		$item_weight = '0';
if ($item_netweight == '')		$item_netweight = '0';
if ($item_volume == '')		$item_volume = '0';
if ($item_lastcostprice == '')	$item_lastcostprice = '0';
if ($item_disporder == '')	$item_disporder	= '0';
if ($item_minimumprice == '')	$item_minimumprice = '0';
if ($item_discountper == '') $item_discountper = '0';

if (!empty($item_packfromdate)) {
	$item_packfromdate  = explodeword($item_packfromdate);
	$item_packfromdate  = "'$item_packfromdate'";
} else {
	$item_packfromdate = "NULL";
}

if (!empty($item_packtodate)) {
	$item_packtodate  = explodeword($item_packtodate);
	$item_packtodate  = "'$item_packtodate'";
} else {
	$item_packtodate = "NULL";
}


if (empty($item_packcost)) $item_packcost = 0;
if (empty($item_packqty))  $item_packqty = 0;
if (empty($item_promoqty)) $item_promoqty = 0;
if (empty($Item_QtyToBeProduced)) $Item_QtyToBeProduced = 0;


if ($item_subsequence == '') $item_subsequence = "NULL";
else $item_subsequence = "'" . $item_subsequence . "'";


$now = date('Y-m-d');
 
apply_item_type($itemtype, $item_pack, $item_production, $reverse_production, $item_semifinished);

if ($item_minqty == '')
	$item_minqty = 0;

if ($item_sgan == '')
	$item_sgan = 0;


if ($item_maxqty == '')
	$item_maxqty = 0;

if ($item_withserialno == '')
	$item_withserialno = 0;

if ($item_withmplreel == '')
	$item_withmplreel = 0;

if ($Item_ModifySellingPrice == '')
	$Item_ModifySellingPrice = 0;

if ($EvaluateQtyUnit == '')
	$EvaluateQtyUnit = 0;

if ($transfer == '')
	$transfer = 0;

if ($txtitemPacking == '') $txtitemPacking = "NULL";
else $txtitemPacking = 0;

if ($sellingprice1base1 == '') $sellingprice1base1 = 0;
if ($sellingprice1base2 == '') $sellingprice1base2 = 0;
if ($sellingprice2base1 == '') $sellingprice2base1 = 0;
if ($sellingprice2base2 == '') $sellingprice2base2 = 0;
if ($sellingprice3base1 == '') $sellingprice3base1 = 0;
if ($sellingprice3base2 == '') $sellingprice3base2 = 0;
if ($sellingprice4base1 == '') $sellingprice4base1 = 0;
if ($sellingprice4base2 == '') $sellingprice4base2 = 0;
if ($sellingprice5base1 == '') $sellingprice5base1 = 0;
if ($sellingprice5base2 == '') $sellingprice5base2 = 0;
if ($sellingprice6base1 == '') $sellingprice6base1 = 0;
if ($sellingprice6base2 == '') $sellingprice6base2 = 0;


if ($mainmode == 'AddCode') {

    if (ob_get_length()) {
        ob_clean();
    }

    $seqContext = array(
        'group_code' => $sequenceContextGroupCode,
        'subgroup_code' => $sequenceContextSubgroupCode,
        'category_code' => $sequenceContextCategoryCode,
        'warehouse_code' => $sequenceContextWarehouseCode,
        'supplier_code' => $sequenceContextSupplierCode,
        'barcode' => $sequenceContextBarcode,
        'typed_prefix' => isset($_GET['typed_prefix']) ? $_GET['typed_prefix'] : (isset($_GET['itemcode']) ? $_GET['itemcode'] : '')
    );

    $seq = generate_next_item_code($connection, $seqContext);

    echo "[BRK]";

    if (!$seq['success']) {
        echo "";
        echo "[BRK]";
        echo "";
        echo "[BRK]";
        echo $seq['message'];
        exit;
    }

    echo $seq['code'];
    echo "[BRK]";
    echo $seq['number'];
    echo "[BRK]";
    echo "";
    exit;
}

if ($mainmode == 'AddItemCode') {
	$familycode = $_GET['familycode'];
	/*$q = "Select Item_code from items where item_code ='$familycode'";
	$result = mysqli_query($connection, $q);
	$numrows = mysqli_num_rows($result);
	if ($numrows <= 0) {
		$itemcode = $familycode;
		$querydt = "Select  StructureItem_SubSequence, ifnull(StructureItem_Sequence,0) from StructureItem where  StructureItem_code = '$familycode'";
		$resultdt = @mysqli_query($connection, $querydt)  or die(mysqli_error($connection));
		while ($rowsdt = @mysqli_fetch_row($resultdt)) {
			$subsequence = $rowsdt[0];
			$AddedSeq = '';
			if ($rowsdt[0] != '') {
				$seqlen = strlen($rowsdt[0]);
				$seqs = str_split($rowsdt[0], 1);
				$i = 1;
				foreach ($seqs as $seq) {
					if ($seq == '#' && $i != $seqlen) $addedseq = '0';
					else if ($seq == '#' && $i == $seqlen) $addedseq = $rowsdt[1];
					else if ($seq == '*') $addedseq = 'A';
					else if ($seq == '-') $addedseq = '-';
					$AddedSeq = $AddedSeq . $addedseq;
					$i++;
				}
			}
		}
	} else {
		$seq = "Select ifnull(StructureItem_Sequence,0)+1 from StructureItem where StructureItem_code = '$familycode' ";
		$resultseq = mysqli_query($connection, $seq);
		$rowseq = mysqli_fetch_array($resultseq);
		$sequence = $rowseq[0];
		if (strlen($sequence) == 1) $sequence = '00' . $sequence;
		else if (strlen($sequence) == 2) $sequence = '0' . $sequence;
		$itemcode = $familycode . "-" . $sequence;
	}*/
	$seq = "Select ifnull(StructureItem_Sequence,0)+1 from StructureItem where StructureItem_code = '$familycode' ";
	$resultseq = mysqli_query($connection, $seq);
	$rowseq = mysqli_fetch_array($resultseq);
	$sequence = $rowseq[0];
	if (strlen($sequence) == 1) $sequence = '00' . $sequence;
	else if (strlen($sequence) == 2) $sequence = '0' . $sequence;
	$itemcode = $familycode . "-" . $sequence;

	echo "[BRK]";

	echo $itemcode;
	echo "[BRK]";
	echo $AddedSeq;
	echo "[BRK]";
	echo $subsequence;
	//echo $item_sequence;
	exit;
}


if ($mainmode == 'insert' && trim($item_code) == '') {
    if (itemsequence_has_default($connection)) {
        $seq = generate_next_item_code($connection, array(
            'group_code' => $sequenceContextGroupCode,
            'subgroup_code' => $sequenceContextSubgroupCode,
            'category_code' => $sequenceContextCategoryCode,
            'warehouse_code' => $sequenceContextWarehouseCode,
            'supplier_code' => $sequenceContextSupplierCode,
            'barcode' => $sequenceContextBarcode,
            'typed_prefix' => $sequenceContextTypedPrefix
        ));
        if (!$seq['success']) {
            die($seq['message']);
        }
        $item_code = $seq['code'];
    } else if ($Module_AutoItemcode == 1) {
        $item_code = Get_AutoItemCode($subgroup_code, $group_code, $category_code, $remaininglength, $connection);
    }
}


$item_code = trim($item_code);
//echo $item_code;exit;

if ($mainmode == 'checkduplicate') {
	$message = '';
	$query = "select count(*) from items where item_code='" . $item_code . "' ";

	if ($item_id != '')
		$query = $query . " and item_id != '" . $item_id . "'";

	$result = mysqli_query($connection, $query);
	$row = mysqli_fetch_row($result);
	$rowcount = $row[0];

	if ($rowcount > 0) {
		$message = "Item Code Already exists.";
	}
}

if ($mainmode == 'insert') {

$item_assettype_code = validate_item_asset_type_for_save($connection, $item_fixedasset, $item_assettype_code, $mainmode, $item_id);

	fbegin($connection);
	$item_id = get_next_item_id($connection);
	fcommit($connection);

	if ($group_code != '') {
		$q = "select Group_discountPer from grouping where group_code = " . $group_code . " ";
		//			echo $q."<br>";
		//			exit;
		$resultdt = mysqli_query($connection, $q) or die(mysqli_error($connection));
		$rowdt1 = mysqli_fetch_array($resultdt);
		$discper = $rowdt1[0];
		if ($discper > 0)
			$item_discountper = $discper;
	}

	if ($item_fixedcost == '')
		$item_fixedcost = "NULL";
 if($item_print =='') $item_print = 0;
    if($ttc_include == '') $ttc_include = 0;
	   if($item_active == '') $item_active = 1;
	   if($item_pack == '') $item_pack = 0;
	   if($reverse_production == '') $reverse_production = 0;
	   if($item_production == '') $item_production = 0;
	     if($item_promotion == '') $item_promotion = 0;
		  if($nonstock_item == '') $nonstock_item = 0;

	$query_items = "insert into items (item_id,Item_Code,Item_Unit,Ledger_Number,Group_code,SubGroup_Code,Item_tax,item_printed,Project_Code,Item_tax1,Item_TTCinclude,CostCent_Code," .
		"Item_tax2,Item_tax3,ITEM_ACTIVE,Item_tax4,Item_Remark,Currency_code,Item_tax5,Item_Package,Item_Vat,Item_Description,item_longdescription,item_BelongsToGroup,Item_CostMethod,Item_UnitSalesDesc,
				Item_SellingPrice1,Item_SellingPrice1Base1,Item_SellingPrice1Base2,
				Item_SellingPrice2,Item_SellingPrice2Base1,Item_SellingPrice2Base2,
				Item_SellingPrice3,Item_SellingPrice3Base1,Item_SellingPrice3Base2,
				Item_SellingPrice4,Item_SellingPrice4Base1,Item_SellingPrice4Base2,
				Item_SellingPrice5,Item_SellingPrice5Base1,Item_SellingPrice5Base2,
				Item_SellingPrice6,Item_SellingPrice6Base1,Item_SellingPrice6Base2,item_pack,Item_ReverseProduction,Item_Production,item_promotion,Item_NonStock,
				Item_Weight,ITEM_MINQTY,item_sgan,ITEM_MAXQTY,item_withserialno,Item_ModifySellingPrice,EvaluateQtyUnit,item_transfer,item_barcode,item_barcode2,item_barcode3,category_code,Item_SemiFinished, Item_WarehouseCode, 
				Item_UnitPurchaseDesc, Item_Volume, Item_DescriptionF1, Item_DescriptionF2, Item_NetWeight, Item_Color, item_lastcostprice, item_disporder, item_minimumprice, item_vattype, Owner_Branch, item_discountper,item_codeexport,item_descriptionexporten,item_descriptionexportar,
				item_descriptionexportfr,item_fixedcost,item_reducer,item_retarder, item_Shade,item_Strength,item_Packing,item_ViscosityDirect,item_ViscosityReduced,item_gloss,item_Adhesion,item_Alkali,item_scuff, 
				Item_SubSequence,Item_SysDateTime, item_createdBy, last_SubItemSeq, Item_showInSalesReport, item_businessPt1,item_businessPt2,item_businessPt3,item_businessPt4,item_businessPt5,item_businessPt6,
				item_gift, item_businessPoint, item_invoiceType, item_isCatalogue, item_isFees, item_mobile, item_class,item_currency2,
				Item_SellingPrice7, Item_SellingPrice7base1, Item_SellingPrice7base2, item_businessPt7,
				Currency_Code1, Currency_Code2, Currency_Code3, Currency_Code4, Currency_Code5, Currency_Code6, Currency_Code7, Item_FamilyCode,item_withmplreel,item_country,Item_FixedAsset,Item_AssetTypeCode,Item_AltUnitQty)
				values(" . GetSQLValueString($item_id, 'text', $connection) . "," . GetSQLValueString(strtoupper($item_code), 'text', $connection) . "," . GetSQLValueString($item_quantity, 'text', $connection) . ",$supplier_code,$group_code,$subgroup_code," . GetSQLValueString($item_tax1, 'text', $connection) . ",$item_print,$project_code," . GetSQLValueString($item_tax2, 'text', $connection) . ",$ttc_include,$costcent_code," .
		"" . GetSQLValueString($item_tax3, 'text', $connection) . "," . GetSQLValueString($item_tax4, 'text', $connection) . "," . GetSQLValueString($item_active, 'text', $connection) . "," . GetSQLValueString($item_tax5, 'text', $connection) . "," . GetSQLValueString($item_remark, 'text', $connection) . "," . GetSQLValueString($currency, 'text', $connection) . "," . GetSQLValueString($item_tax6, 'text', $connection) . "," . GetSQLValueString($item_package, 'text', $connection) . "," . GetSQLValueString($item_vat, 'text', $connection) . "," . GetSQLValueString($item_description, 'text', $connection) . "," . GetSQLValueString($item_longdescription, 'text', $connection) . ",$belongstogroup,$cost," . GetSQLValueString($item_unitsales, 'text', $connection) . ",
				$sellingprice1,$sellingprice1base1,$sellingprice1base2,
				$sellingprice2,$sellingprice2base1,$sellingprice2base2,
				$sellingprice3,$sellingprice3base1,$sellingprice3base2,
				$sellingprice4,$sellingprice4base1,$sellingprice4base2,
				$sellingprice5,$sellingprice5base1,$sellingprice5base2,
				$sellingprice6,$sellingprice6base1,$sellingprice6base2," . GetSQLValueString($item_pack, 'text', $connection) . "," . GetSQLValueString($reverse_production, 'text', $connection) . "," . GetSQLValueString($item_production, 'text', $connection) . "," . GetSQLValueString($item_promotion, 'text', $connection) . "," . GetSQLValueString($nonstock_item, 'text', $connection) . ",
				" . GetSQLValueString($item_weight, 'text', $connection) . "," . GetSQLValueString($item_minqty, 'text', $connection) . "," . GetSQLValueString($item_sgan, 'text', $connection) . "," . GetSQLValueString($item_maxqty, 'text', $connection) . "," . GetSQLValueString($item_withserialno, 'text', $connection) . "," . GetSQLValueString($Item_ModifySellingPrice, 'text', $connection) . "," . GetSQLValueString($EvaluateQtyUnit, 'text', $connection) . "," . GetSQLValueString($transfer, 'text', $connection) . ",
				" . GetSQLValueString($item_barcode, 'text', $connection) . "," . GetSQLValueString($item_barcode2, 'text', $connection) . "," . GetSQLValueString($item_barcode3, 'text', $connection) . ",$category_code," . GetSQLValueString($item_semifinished, 'text', $connection) . ", $warehouse_code, " . GetSQLValueString($item_unitpurchase, 'text', $connection) . ", " . GetSQLValueString($item_volume, 'text', $connection) . ",
				" . GetSQLValueString($item_descriptionf1, 'text', $connection) . "," . GetSQLValueString($item_descriptionf2, 'text', $connection) . ", " . GetSQLValueString($item_netweight, 'text', $connection) . "," . GetSQLValueString($item_color, 'text', $connection) . ", $item_lastcostprice, " . GetSQLValueString($item_disporder, 'text', $connection) . ", $item_minimumprice, $item_vattype, " . GetSQLValueString($Setup_Branch, 'text', $connection) . ", " . $item_discountper . "
				, " . GetSQLValueString($item_codeexport, 'text', $connection) . "
				, " . GetSQLValueString($item_descriptionexporten, 'text', $connection) . "
				, " . GetSQLValueString($item_descriptionexportar, 'text', $connection) . "
				, " . GetSQLValueString($item_descriptionexportfr, 'text', $connection) . "
				, " . $item_fixedcost . "
				, " . GetSQLValueString($txtitemreducer, 'text', $connection) . ", " . GetSQLValueString($item_reducer, 'text', $connection) . ",  " . GetSQLValueString($txtitemShade, 'text', $connection) . ", " . GetSQLValueString($txtitemStrength, 'text', $connection) . ", $txtitemPacking, " . GetSQLValueString($itemViscosityDirect, 'text', $connection) . ", " . GetSQLValueString($itemViscosityReduced, 'text', $connection) . "," . GetSQLValueString($txtitemgloss, 'text', $connection) . ", " . GetSQLValueString($txtitemAdhesion, 'text', $connection) . "," . GetSQLValueString($txtitemAlkali, 'text', $connection) . ", " . GetSQLValueString($txtitemscuff, 'text', $connection) . ", $item_subsequence
				, now(), " . GetSQLValueString($_SESSION['useraccount'], 'text', $connection) . ", $AddedSeq, $Item_showInSalesReport, " . GetSQLValueString($item_businessPt1, 'text', $connection) . ", " . GetSQLValueString($item_businessPt2, 'text', $connection) . "," . GetSQLValueString($item_businessPt3, 'text', $connection) . "," . GetSQLValueString($item_businessPt4, 'text', $connection) . "," . GetSQLValueString($item_businessPt5, 'text', $connection) . "," . GetSQLValueString($item_businessPt6, 'text', $connection) . "
				, " . GetSQLValueString($item_gift, 'text', $connection) . ", " . GetSQLValueString($item_businessPoint, 'text', $connection) . ", " . GetSQLValueString($item_invoiceType, 'text', $connection) . "," . GetSQLValueString($item_isCatalogue, 'text', $connection) . ", " . GetSQLValueString($item_isFees, 'text', $connection) . ", " . GetSQLValueString($itemmobile, 'text', $connection) . ", " . GetSQLValueString($itemclass, 'text', $connection) . ", " . GetSQLValueString($itemCurrency2, 'text', $connection) . "
				, " . GetSQLValueString($sellingprice7, 'text', $connection) . ", " . GetSQLValueString($sellingprice7base1, 'text', $connection) . ", " . GetSQLValueString($sellingprice7base2, 'text', $connection) . "," . GetSQLValueString($item_businessPt7, 'text', $connection) . "
				, " . GetSQLValueString($currency1, 'text', $connection) . ", " . GetSQLValueString($currency2, 'text', $connection) . ", " . GetSQLValueString($currency3, 'text', $connection) . ", " . GetSQLValueString($currency4, 'text', $connection) . ", " . GetSQLValueString($currency5, 'text', $connection) . ", " . GetSQLValueString($currency6, 'text', $connection) . ", " . GetSQLValueString($currency7, 'text', $connection) . ", " . GetSQLValueString($family_code, 'text', $connection) . "," . GetSQLValueString($item_withmplreel, 'text', $connection) . "," . GetSQLValueString($item_country, 'text', $connection) . "," . (int)$item_fixedasset . "," . GetSQLValueString($item_assettype_code, 'text', $connection) . "," . (is_numeric($item_altunitqty) ? $item_altunitqty : 1) . ")";

	//echo $query_items; //exit;
	$result_items = mysqli_query($connection, $query_items) or die(mysqli_error($connection) . "<pre>TEMP-DEBUG insert:\n" . htmlspecialchars($query_items) . "</pre>");
	$message = mysqli_error($connection);
	if ($message == '') {
		if ($subgroupItemSeq != '' && $subgroup_autoIncrement == 1 && $subgroup_code != "NULL") {
			$up = "update subgroup set subgroup_itemSequence = '$subgroupItemSeq' where subgroup_code = $subgroup_code ";
			$res = mysqli_query($connection, $up);
		}





		$item__code = trim(strtoupper($item_code));






		// send notification
		$queryacc = "SELECT user_code, ifnull(nbrofdays,0), ifnull(view_access,0) FROM " . $_SESSION['dbLabel'] . ".notification_access
												where notification_name='item_created' and ifnull(view_access,0) = 1 ";
		$resacc = mysqli_query($connection, $queryacc);



		//echo $queryacc;
		while ($rwacc = mysqli_fetch_array($resacc)) {
			$querynot .= "call sendNotification('item_created', '$rwacc[0]', $rwacc[1], $rwacc[2], $item_id, '" . $_SESSION['useraccount'] . "')  ";
			// echo $querynot;exit;


		}

		$resnot = mysqli_query($connection, $querynot);
		//echo $querynot; exit;
		// end send notification		

		// end by rod
		if ($family_code != '') {
			$qupdate = "Update StructureItem set StructureItem_sequence = ifnull(StructureItem_sequence,0)+1 where StructureItem_code = '$family_code'";
			$resseq = mysqli_query($connection, $qupdate);
		}


		$itemSeq = $_POST['itemSeq'];
		if ($itemSeq != '') {
			$queryseq = "update setup set item_sequence = '$itemSeq';";
			$resseq = mysqli_query($connection, $queryseq);
		}
	}
	if ($config['log_file'] == 1) {
		$transType = "I";
		$company = explode("_", $_SESSION['dbName']);
		$currCompany = strtoupper($company[0]);
		$query_insertToHistory  = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '" . trim(strtoupper($item_code)) . "', '" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'items', '$currCompany')";
		//echo $query_insertToHistory;exit;
		$result_insertToHistory = mysqli_query($connection, $query_insertToHistory);
	}


	if ($result_items) {



		$queryparam = "	insert into itemsdt (Item_Code, ItemParam_Code)
						select '" . $item_code . "',ItemParam_Code
						from itemsparam
						where ItemParam_Code not in (select ItemParam_Code from itemsdt where Item_Code = '" . $item_code . "') "; //echo $queryparam;exit;
		$resparam = mysqli_query($connection, $queryparam);
		
		foreach ($_POST['attrval'] as $key => $value) {
			$paramcode = $_POST['attrcode'][$key];
			//echo "Value of attrval[$key]: " . $value . "<br>";
			if ($value != '') {
				$qupdate = "Update itemsdt set  itemdt_value='" . $value . "' where Item_Code='" . $item_code . "' and ItemParam_Code='" . $paramcode . "'";
				mysqli_query($connection, $qupdate);
				
			}
		}
		if ($Project_FromItems == 1 && $vproject == 1 && $Create_Projects == 1) {
			$maxproj = "select ifnull(max(project_id),0)+1 from project";
			$resmax = mysqli_query($connection, $maxproj);
			$rwmax = mysqli_fetch_row($resmax);
			$project_id = $rwmax[0];

			$query_project = "insert into project (Project_Code, Project_Name, Project_Deactivate, Project_date, Project_BelongsToGroup, Synchronized,Project_posted, project_id)
						values ('" . $item_code . "','" . $item_description . "',0,now(),0,0,0,$project_id)"; //echo $query_project;exit;
			$resproj = mysqli_query($connection, $query_project);
			if($resproj){
				if($config['log_file']==1){ 
					$transType="I";
					$company= explode("_",$_SESSION['dbName']); 
					$currCompany = strtoupper($company[0]); 
					$query_insertToHistory = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$item_code','" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'project', '$currCompany')"; 
					$result_insertToHistory= mysqli_query($connection, $query_insertToHistory) or die(mysqli_error($connection)); 
				}
			}
		}
		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'I', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}
	$querysellingprice = "insert into clientssellingprice (clientssellingprice_code, clientssellingprice_amount, clientssellingprice_currency, clientssellingprice_amountb1,
						  clientssellingprice_amountb2, clientssellingprice_amount2, clientssellingprice_amount2b1, clientssellingprice_amount2b2, clientssellingprice_amount3,
						  clientssellingprice_amount3b1, clientssellingprice_amount3b2, clientssellingprice_amount4, clientssellingprice_amount4b1, clientssellingprice_amount4b2,
						  clientssellingprice_amount5, clientssellingprice_amount5b1, clientssellingprice_amount5b2, clientssellingprice_amount6, clientssellingprice_amount6b1,
						  clientssellingprice_amount6b2 , clientssellingprice_default) values ('$item_code' , $sellingprice1 , '$currency' , $sellingprice1base1,$sellingprice1base2, $sellingprice2,$sellingprice2base1,$sellingprice2base2,
				$sellingprice3,$sellingprice3base1,$sellingprice3base2,
				$sellingprice4,$sellingprice4base1,$sellingprice4base2,
				$sellingprice5,$sellingprice5base1,$sellingprice5base2,
				$sellingprice6,$sellingprice6base1,$sellingprice6base2 , 1)";

	$sellpriceresult = mysqli_query($connection, $querysellingprice);
	//echo $querysellingprice; exit; 
	if($sellpriceresult){
		$sellingpriceresult_id= mysqli_insert_id($connection);
		if($config['log_file']==1){ 
			$transType="I";
			$company= explode("_",$_SESSION['dbName']); 
			$currCompany = strtoupper($company[0]); 
			$query_insertToHistory = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$item_code','" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'clientssellingprice', '$currCompany')"; 
			$result_insertToHistory= mysqli_query($connection, $query_insertToHistory) or die(mysqli_error($connection)); 
		}
	}
}

if ($mainmode == 'calculateaverage') {


	function Get_CostPrice($PItemCode, $PWHCode, $PItemCurr, $PCostMethod, $PDate, $PCurrCode, $PCurBase1, $PCurBase2, $connection)
	{

		$ItemCost = 0;

		if ($PCostMethod == 1) {
			$query = "SELECT ifNull(GetLastValuesFunc('" . $PCurBase1 . "', '" . $PCurBase2 . "', '" . $PItemCode . "'),0) From Dual ";
			$result = selectData($connection, $query);
			//echo $query;
			$ItemCost = $result[0];
			$ItemCost = ConvertCurrency($PItemCurr, $PCurrCode, ($PDate), $ItemCost, $connection);
		} else if ($PCostMethod == 0) {
			if ($PWHCode == '') {
				$query = "SELECT ifNull(MeanCostCur('" . $PItemCode . "', '" . ($PDate) . "', 1, '" . $PCurBase1 . "', '" . $PCurrCode . "'),0) From Dual ";
			} else {
				$query = "SELECT ifNull(MeanCostCurByWH('" . $PItemCode . "', '" . ($PDate) . "', 1, '" . $PCurBase1 . "', '" . $PCurrCode . "','" . $PWHCode . "'),0) From Dual ";
			}
			$result = selectData($connection, $query);
			//echo $query;
			$ItemCost = $result[0];
		}

		return	$ItemCost;
	}

	function displayToday()
	{
		return strftime("%Y") . "-" . strftime("%m") . "-" . strftime("%d");
	}


	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $currency_code . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $currency_code . "' )";
	$result = selectData($connection, $query);
	$rate_dt = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
	$result = selectData($connection, $query);
	$rate_dt1 = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
	$result = selectData($connection, $query);
	$rate_dt2 = $result[0];


	$ItemCode   = $_POST["ItemCode"];
	if ($ItemCode == "") {
		$ItemCode = $_GET["ItemCode"];
	}
	$currency_code   = $_POST["currency_code"];
	if ($currency_code == "") {
		$currency_code = $_GET["currency_code"];
	}

	$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
		" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), ifNull(Item_Unit,0) " .
		" FROM Items WHERE Item_Code = '" . $ItemCode . "'";
	$sub_result = selectData($connection, $sub_query);
	$ItemCostMethod  = $sub_result[5];
	$vAdjDate         = displayToday();
	if ($WHCode == '') {
		$vPrice      = Get_CostPrice($ItemCode, $WHCode, $currency_code, $ItemCostMethod, $vAdjDate, $currency_code, $base1, $base2, $connection);
	} else {
		$vPrice      = Get_CostPrice($ItemCode, $WHCode, $currency_code, $ItemCostMethod, $vAdjDate, $currency_code, $base1, $base2, $connection);
	}
	$vPriceBase1 = ($vPrice * $rate_dt) / $rate_dt1;
	$vPriceBase2 = ($vPrice * $rate_dt) / $rate_dt2;
	//$vPrice=$WHCode;
	//echo number_format($vPrice, $DecimalBase)."[BRK]".number_format($vPriceBase1, $DecimalBase1)."[BRK]".number_format($vPriceBase2, $DecimalBase2);
	echo $vPrice . "[BRK]" . number_format($vPriceBase1, $DecimalBase1) . "[BRK]" . number_format($vPriceBase2, $DecimalBase2);

	exit;
}


if ($mainmode == 'edit') {

$item_assettype_code = validate_item_asset_type_for_save($connection, $item_fixedasset, $item_assettype_code, $mainmode, $item_id);


	
	if ($item_fixedcost == '')
		$item_fixedcost = "NULL";
 if($item_print =='') $item_print = 0;
    if($ttc_include == '') $ttc_include = 0;
	   if($item_active == '') $item_active = 1;
	   if($item_pack == '') $item_pack = 0;
	   if($reverse_production == '') $reverse_production = 0;
	   if($item_production == '') $item_production = 0;
	     if($item_promotion == '') $item_promotion = 0;
		  if($nonstock_item == '') $nonstock_item = 0;

// 
	$query_items = "update items set  Item_Code=" . GetSQLValueString(strtoupper($item_code), 'text', $connection) . ",
									Item_Unit=" . GetSQLValueString($item_quantity, 'text', $connection) . ",
									Ledger_Number=$supplier_code,
									Group_code=$group_code,
									SubGroup_Code=$subgroup_code,
									Item_tax=" . GetSQLValueString($item_tax1, 'text', $connection) . ",
									item_printed=$item_print,
									Project_Code=$project_code,
									Item_tax1=" . GetSQLValueString($item_tax2, 'text', $connection) . ",
									Item_TTCinclude=$ttc_include,
									CostCent_Code=$costcent_code,
									Item_tax2=" . GetSQLValueString($item_tax3, 'text', $connection) . ",
									Item_tax3=" . GetSQLValueString($item_tax4, 'text', $connection) . ",
									ITEM_ACTIVE=" . GetSQLValueString($item_active, 'text', $connection) . ",
									Item_tax4=" . GetSQLValueString($item_tax5, 'text', $connection) . ",
									Item_Remark=" . GetSQLValueString($item_remark, 'text', $connection) . ",
									Currency_code=" . GetSQLValueString($currency, 'text', $connection) . ",
									Item_tax5=" . GetSQLValueString($item_tax6, 'text', $connection) . ",
									Item_Package=" . GetSQLValueString($item_package, 'text', $connection) . ",
									Item_Vat=" . GetSQLValueString($item_vat, 'text', $connection) . ",
									item_vattype=$item_vattype,
									Item_Description=" . GetSQLValueString($item_description, 'text', $connection) . ",
									Item_DescriptionF1=" . GetSQLValueString($item_descriptionf1, 'text', $connection) . ",
									Item_DescriptionF2=" . GetSQLValueString($item_descriptionf2, 'text', $connection) . ",
									item_longdescription=" . GetSQLValueString($item_longdescription, 'text', $connection) . ",
									Item_CostMethod=$cost, item_fixedcost = $item_fixedcost, ";

	if ($item_active == 0 && $itemactive == 1)
		$query_items = $query_items . "item_inactivedate=now(),";
	else if ($item_active == 1 && $itemactive == 0)
		$query_items = $query_items . "item_inactivedate=null,";

	$query_items = $query_items . "Item_UnitSalesDesc=" . GetSQLValueString($item_unitsales, 'text', $connection) . ", Item_UnitPurchaseDesc=" . GetSQLValueString($item_unitpurchase, 'text', $connection) . ", ";
	if ($FI_SellingPriceInItems == 1)
		$query_items = $query_items . "	Item_SellingPrice1='$sellingprice1',
									Item_SellingPrice1Base1='$sellingprice1base1',
									Item_SellingPrice1Base2='$sellingprice1base2',
									Item_SellingPrice2='$sellingprice2',
									Item_SellingPrice2Base1='$sellingprice2base1',
									Item_SellingPrice2Base2='$sellingprice2base2',
									Item_SellingPrice3='$sellingprice3',
									Item_SellingPrice3Base1='$sellingprice3base1',
									Item_SellingPrice3Base2='$sellingprice3base2',
									Item_SellingPrice4='$sellingprice4',
									Item_SellingPrice4Base1='$sellingprice4base1',
									Item_SellingPrice4Base2='$sellingprice4base2',
									Item_SellingPrice5='$sellingprice5',
									Item_SellingPrice5Base1='$sellingprice5base1',
									Item_SellingPrice5Base2='$sellingprice5base2',
									Item_SellingPrice6='$sellingprice6',
									Item_SellingPrice6Base1='$sellingprice6base1',
									Item_SellingPrice6Base2='$sellingprice6base2', ";
	$query_items = $query_items . "item_pack=" . GetSQLValueString($item_pack, 'text', $connection) . ",
									Item_ReverseProduction=" . GetSQLValueString($reverse_production, 'text', $connection) . ",
									Item_Production=" . GetSQLValueString($item_production, 'text', $connection) . ",
									item_promotion=" . GetSQLValueString($item_promotion, 'text', $connection) . ",
									Item_NonStock=" . GetSQLValueString($nonstock_item, 'text', $connection) . ",
									Item_Weight=" . GetSQLValueString($item_weight, 'text', $connection) . ",
									Item_NetWeight=" . GetSQLValueString($item_netweight, 'text', $connection) . ",
									Item_Volume=" . GetSQLValueString($item_volume, 'text', $connection) . ",
									item_disporder=" . GetSQLValueString($item_disporder, 'text', $connection) . ",
									item_discountper=" . GetSQLValueString($item_discountper, 'text', $connection) . ",
									Item_Color=" . GetSQLValueString($item_color, 'text', $connection) . ",
									ITEM_MINQTY=" . GetSQLValueString($item_minqty, 'text', $connection) . ",
									item_sgan  =" . GetSQLValueString($item_sgan, 'text', $connection) . ",
									ITEM_MAXQTY=" . GetSQLValueString($item_maxqty, 'text', $connection) . ",
									item_withserialno=" . GetSQLValueString($item_withserialno, 'text', $connection) . ",
									item_withmplreel=" . GetSQLValueString($item_withmplreel, 'text', $connection) . ",
									item_country=" . GetSQLValueString($item_country, 'text', $connection) . ",
									Item_ModifySellingPrice=" . GetSQLValueString($Item_ModifySellingPrice, 'text', $connection) . ",
									EvaluateQtyUnit=" . GetSQLValueString($EvaluateQtyUnit, 'text', $connection) . ",
									item_transfer=" . GetSQLValueString($transfer, 'text', $connection) . ",
									item_barcode=" . GetSQLValueString($item_barcode, 'text', $connection) . ",
									item_barcode2=" . GetSQLValueString($item_barcode2, 'text', $connection) . ",
									item_barcode3=" . GetSQLValueString($item_barcode3, 'text', $connection) . ",
									category_code=$category_code,
									Item_SemiFinished=" . GetSQLValueString($item_semifinished, 'text', $connection) . ",
									Item_WarehouseCode = $warehouse_code,
									item_lastcostprice = $item_lastcostprice,
									item_minimumprice = $item_minimumprice
									,item_codeexport = " . GetSQLValueString($item_codeexport, 'text', $connection) . "
									,item_descriptionexporten = " . GetSQLValueString($item_descriptionexporten, 'text', $connection) . "
									,item_descriptionexportar = " . GetSQLValueString($item_descriptionexportar, 'text', $connection) . "
									,item_descriptionexportfr = " . GetSQLValueString($item_descriptionexportfr, 'text', $connection) . "
									,item_fixedcost = $item_fixedcost, item_reducer=" . GetSQLValueString($txtitemreducer, 'text', $connection) . ", item_retarder=" . GetSQLValueString($txtitemretarder, 'text', $connection) . ",
									item_Shade=" . GetSQLValueString($txtitemShade, 'text', $connection) . ",item_Strength=" . GetSQLValueString($txtitemStrength, 'text', $connection) . ",item_Packing=$txtitemPacking,
									item_ViscosityDirect=" . GetSQLValueString($itemViscosityDirect, 'text', $connection) . ",item_ViscosityReduced=" . GetSQLValueString($itemViscosityReduced, 'text', $connection) . "
									,item_gloss=" . GetSQLValueString($txtitemgloss, 'text', $connection) . ",item_Adhesion=" . GetSQLValueString($txtitemAdhesion, 'text', $connection) . ",item_Alkali=" . GetSQLValueString($txtitemAlkali, 'text', $connection) . ",item_scuff=" . GetSQLValueString($txtitemscuff, 'text', $connection) . ", Item_SubSequence = $item_subsequence
									,last_SubItemSeq = $AddedSeq
									,Item_showInSalesReport = $Item_showInSalesReport
									,item_businessPt1 = " . GetSQLValueString($item_businessPt1, 'text', $connection) . "
									,item_businessPt2 = " . GetSQLValueString($item_businessPt2, 'text', $connection) . "
									,item_businessPt3 = " . GetSQLValueString($item_businessPt3, 'text', $connection) . "
									,item_businessPt4 = " . GetSQLValueString($item_businessPt4, 'text', $connection) . "
									,item_businessPt5 = " . GetSQLValueString($item_businessPt5, 'text', $connection) . "
									,item_businessPt6 = " . GetSQLValueString($item_businessPt6, 'text', $connection) . "
									,item_gift = " . GetSQLValueString($item_gift, 'text', $connection) . "
									,item_businessPoint = " . GetSQLValueString($item_businessPoint, 'text', $connection) . "
									,item_invoiceType = " . GetSQLValueString($item_invoiceType, 'text', $connection) . "
									,item_isCatalogue = " . GetSQLValueString($item_isCatalogue, 'text', $connection) . "
									,item_isFees = " . GetSQLValueString($item_isFees, 'text', $connection) . "
									,item_mobile = " . GetSQLValueString($itemmobile, 'text', $connection) . "
									,item_class = " . GetSQLValueString($itemclass, 'text', $connection) . "
									,item_currency2 = " . GetSQLValueString($itemCurrency2, 'text', $connection) . "
									,Item_SellingPrice7 = " . GetSQLValueString($sellingprice7, 'text', $connection) . "
									,Item_SellingPrice7base1 = " . GetSQLValueString($sellingprice7base1, 'text', $connection) . "
									,Item_SellingPrice7base2 = " . GetSQLValueString($sellingprice7base2, 'text', $connection) . "
									,item_businessPt7 = " . GetSQLValueString($item_businessPt7, 'text', $connection) . "
									,Currency_Code1 = " . GetSQLValueString($currency1, 'text', $connection) . "
									,Currency_Code2 = " . GetSQLValueString($currency2, 'text', $connection) . "
									,Currency_Code3 = " . GetSQLValueString($currency3, 'text', $connection) . "
									,Currency_Code4 = " . GetSQLValueString($currency4, 'text', $connection) . "
									,Currency_Code5 = " . GetSQLValueString($currency5, 'text', $connection) . "
									,Currency_Code6 = " . GetSQLValueString($currency6, 'text', $connection) . "
									,Currency_Code7 = " . GetSQLValueString($currency7, 'text', $connection) . ",
									item_familyCode =" . GetSQLValueString($family_code, 'text', $connection) . ", Item_FixedAsset=" . (int)$item_fixedasset . ", Item_AssetTypeCode=" . GetSQLValueString($item_assettype_code, 'text', $connection) . ", Item_AltUnitQty=" . (is_numeric($item_altunitqty) ? $item_altunitqty : 1) . "
									where item_id='" . $item_id . "'";

	//echo$query_items;exit;
	if ($FI_SellingPriceInItems == 1)
		SubmittoHistory(
			$item_id,
			$username,
			$currency,
			$sellingprice1,
			$sellingprice1base1,
			$sellingprice1base2,
			$sellingprice2,
			$sellingprice2base1,
			$sellingprice2base2,
			$sellingprice3,
			$sellingprice3base1,
			$sellingprice3base2,
			$sellingprice4,
			$sellingprice4base1,
			$sellingprice4base2,
			$sellingprice5,
			$sellingprice5base1,
			$sellingprice5base2,
			$sellingprice6,
			$sellingprice6base1,
			$sellingprice6base2,
			$connection
		);
	//	echo $username;exit;			
	//echo $query_items;
	// Item code rename guard
	$result_items = mysqli_query($connection, $query_items);
	if (!$result_items) {
		if (mysqli_errno($connection) == 1451 || mysqli_errno($connection) == 1452)
			die("Item code cannot be changed: item already has transactions. Restore the original code and save again.");
		die(mysqli_error($connection) . "<pre>TEMP-DEBUG update:\n" . htmlspecialchars($query_items) . "</pre>");
	}
	if ($config['log_file'] == 1) {
		$transType = "U";
		$company = explode("_", $_SESSION['dbName']);
		$currCompany = strtoupper($company[0]);
		$query_insertToHistory  = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$item_code', '" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'items', '$currCompany')";
		$result_insertToHistory = mysqli_query($connection, $query_insertToHistory);
	}
	$message = mysqli_error($connection);






	if ($result_items) {
		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}


	$querycompare = "select clientssellingprice_id, clientssellingprice_amount, clientssellingprice_currency, clientssellingprice_amountb1, clientssellingprice_amountb2, clientssellingprice_amount2, clientssellingprice_amount2b1, clientssellingprice_amount2b2, clientssellingprice_amount3, clientssellingprice_amount3b1, clientssellingprice_amount3b2, clientssellingprice_amount4, clientssellingprice_amount4b1, clientssellingprice_amount4b2, clientssellingprice_amount5, clientssellingprice_amount5b1, clientssellingprice_amount5b2, clientssellingprice_amount6, clientssellingprice_amount6b1, clientssellingprice_amount6b2, client_code
					from clientssellingprice where clientssellingprice_code = '$item_code' and clientssellingprice_default=1 ";

	$rescompare = mysqli_query($connection, $querycompare, $connection);
	//echo $querycompare; exit;
	$comp = mysqli_fetch_row($rescompare);

	if ($sellingprice1 != $comp[1] or $sellingprice2 != $comp[5] or $sellingprice3 != $comp[8] or $sellingprice4 != $comp[11] or $sellingprice5 != $comp[14] or $sellingprice6 != $comp[17]) {


		$querysellingprice = "insert into clientssellingprice (clientssellingprice_code, clientssellingprice_amount, clientssellingprice_currency, clientssellingprice_amountb1,
						  clientssellingprice_amountb2, clientssellingprice_amount2, clientssellingprice_amount2b1, clientssellingprice_amount2b2, clientssellingprice_amount3,
						  clientssellingprice_amount3b1, clientssellingprice_amount3b2, clientssellingprice_amount4, clientssellingprice_amount4b1, clientssellingprice_amount4b2,
						  clientssellingprice_amount5, clientssellingprice_amount5b1, clientssellingprice_amount5b2, clientssellingprice_amount6, clientssellingprice_amount6b1,
						  clientssellingprice_amount6b2) values ('$item_code' , $sellingprice1 , '$currency' , $sellingprice1base1,$sellingprice1base2, $sellingprice2,$sellingprice2base1,$sellingprice2base2,
						  $sellingprice3,$sellingprice3base1,$sellingprice3base2,
						  $sellingprice4,$sellingprice4base1,$sellingprice4base2,
						  $sellingprice5,$sellingprice5base1,$sellingprice5base2,
						  $sellingprice6,$sellingprice6base1,$sellingprice6base2)";

		$sellpriceresult = mysqli_query($connection, $querysellingprice);
		if($sellpriceresult){
			$clientssellingprice_id=mysqli_insert_id($connection);
			if ($config['log_file'] == 1) {
				$transType = "I";
				$company = explode("_", $_SESSION['dbName']);
				$currCompany = strtoupper($company[0]);
				$query_insertToHistory  = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$clientssellingprice_id', '" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'clientssellingprice', '$currCompany')";
				$result_insertToHistory = mysqli_query($connection, $query_insertToHistory);
			}
		}
		//echo $querysellingprice; exit; 

		$lastid = mysqli_insert_id($connection);
		//echo $lastid; exit;
		$queryup = "update clientssellingprice set clientssellingprice_default=0 where clientssellingprice_code= '$item_code' and clientssellingprice_id!= $lastid";
		$queryupdate = "update clientssellingprice set clientssellingprice_default=1 where  clientssellingprice_id= $lastid ";
		//echo $queryup; echo "<br>";
		//	echo $queryupdate; echo "<br>"; exit;

		$res1 = mysqli_query($connection, $queryup);
		
		$res2 = mysqli_query($connection, $queryupdate);
		
	}
}


if ($mainmode == 'uploadimage' && $item_id != '') {
	$getitem_code = "Select item_code, item_picture from items where item_id =$item_id ";
	$resultitem = mysqli_query($connection, $getitem_code);
	$rowultitem = mysqli_fetch_row($resultitem);
	$itemcode = $rowultitem[0];
	$itempicture = $rowultitem[1];
	$i = 0;
	
	foreach ($_FILES['photo']['tmp_name'] as $key => $tmp_name) {
		
		if (is_uploaded_file($_FILES['photo']['tmp_name'][$key])) {

			$fileType1 = $_FILES['photo']['type'][$key];
			$fileName1 = $_FILES['photo']['name'][$key];
			$tmpName1  = $_FILES['photo']['tmp_name'][$key];
			$fileSize1 = $_FILES['photo']['size'][$key]; 
			$fileName2 = $_FILES['photo']['name'][$key];
			$dest_dir = './uploads/items_photos';
			$foldername = $dest_dir;

			if (!is_dir($foldername)) {
				mkdir($foldername, 0700, true);
			}


			$dest1 = $foldername . '\\' . $fileName1;
			//echo "dest1".$dest1;
			$fileName1 = 'items_photos/' . $fileName1;
			$picture = $fileName1;

			$fp1 = fopen($tmpName1, 'r');
			$content1 = fread($fp1, $fileSize1);
			//$content1 = addslashes($content1);
			fclose($fp1);
			if (!get_magic_quotes_gpc())
				$fileName1 = addslashes($fileName1);

				$r1 = move_uploaded_file($tmpName1, $dest1);

			//echo $image; exit;
			if ($picture != '' && $i == 0 && $itempicture == '') {
				
				$query_items = "Update Items Set Item_picture='$picture' Where item_id='" . $item_id . "'";
				$result_items = mysqli_query($connection, $query_items);
				if ($config['log_file'] == 1) {
					$query_items_history = "insert into items (item_id, item_picture, item_date, operator_id, item_schema, item_status) 
			                        values ('" . $item_id . "', '$picture', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'U')";
					$result_items_history = mysqli_query($connection_history, $query_items_history);
				}
			} else {
				
				// $companyName = explode("_", $_SESSION['dbName']);
				// $companyName = $companyName[0];
				// $formname = 'items';
				// $foldername2 = 'DocumentUploads' . "/" . "$companyName/$formname" . "/" . $itemcode;
				// if (!is_dir($foldername2)) {
				// 	if (!mkdir($foldername2, 0700, true)) {
				// 		echo "Failed to create directory: " . $foldername2;
				// 		exit;
				// 	}
				// }
				// $dest1 = $foldername2 . '/' . $fileName2;
				// $r1 = move_uploaded_file($tmpName1, $dest1);
				if ($picture != ''){
				$q = "insert into itemPicture(item_code, Item_picture) values ('$itemcode', '$picture')";
				$res = mysqli_query($connection, $q) or die(mysqli_error($connection));
				
				}
			}
			$i++;
		}
	}
	
}

if ($mainmode == 'removeimage' && $item_id != '') {
	$query = "update items set Item_Picture = null where item_code = '$item_code';";
	$res = mysqli_query($connection, $query);
	
}
if ($mainmode == 'delete') {
	$query = "select item_code, Item_Description from items where item_id='" . $itemid . "'";
	$result = mysqli_query($connection, $query);
	$rows = mysqli_fetch_row($result);
	$item_code = $rows[0];
	$item_description = $rows[1];
	$deleteitem = "delete from items where item_id='" . $itemid . "'";

	if ($config['log_file'] == 1) {
		$transType = "D";
		$company = explode("_", $_SESSION['dbName']);
		$currCompany = strtoupper($company[0]);
		$query_insertToHistory  = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$item_code', '" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'items', '$currCompany')";
		$result_insertToHistory = mysqli_query($connection, $query_insertToHistory);
	}

	//	echo $deleteledger;
	$result = mysqli_query($connection, $deleteitem);




	$errornum = mysqli_errno($connection);

	if ($errornum == '1451') {
		$message = "Delete Not Allowed . Item is used .";
		//echo $message;
	}
	if ($config['log_file'] == 1) {
		$deleteitem_history = "insert into items (item_code, item_description, item_date, operator_id, item_schema, item_status) 
	                       values ('" . $item_code . "', '" . $item_description . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'D')";
		$result_history = mysqli_query($connection_history, $deleteitem_history);
	}
	if ($result) {

		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'D', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}
}

if ($mainmode == 'editbarcode') {
	$query = "select item_code from items where item_id='" . $item_id . "'";
	$result = mysqli_query($connection, $query);
	$rows = mysqli_fetch_row($result);
	$item_code = $rows[0];

	$update_barcode = "update items set item_barcode='" . $item_barcode . "',
										item_barcode2='" . $item_barcode2 . "',
										item_barcode3='" . $item_barcode3 . "'
					where item_id='" . $item_id . "'";

	$result_items = mysqli_query($connection, $update_barcode);
	if ($config['log_file'] == 1) {
		$update_barcode_history = "insert into items(item_barcode, item_barcode2, item_barcode3, item_id, item_date, operator_id, item_schema, item_status)
	                           values ('" . $item_barcode . "', '" . $item_barcode2 . "', '" . $item_barcode3 . "', '" . $item_id . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'U')";
		$result_items_history = mysqli_query($connection_history, $update_barcode_history);
	}
	$message = mysqli_error($connection);

	if ($result_items) {
		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}
}

if ($mainmode == 'getitemtype') {
	if (ob_get_length()) ob_clean();
	$copyCode = mysqli_real_escape_string($connection, (string)$itemcopy);
	$resType = mysqli_query($connection, "select item_pack, Item_Production, Item_SemiFinished from items where item_code = '$copyCode'");
	$rowType = $resType ? mysqli_fetch_row($resType) : false;
	header('Content-Type: application/json');
	echo json_encode(array('ok' => (bool)$rowType, 'type' => $rowType ? derive_item_type($rowType[0], $rowType[1], $rowType[2]) : ''));
	exit;
}

if ($mainmode == 'getsequential') {

	$query_sequential = "select max(item_code) from items where item_policy='S'";
	$result_sequential = mysqli_query($connection, $query_sequential);
	$row_sequential = mysqli_fetch_row($result_sequential);
	$item_code = $row_sequential[0];

	if ($item_code == '')
		$item_code = 0;

	$item_code = $item_code + 1;

	$query_items = "insert into items (item_code,item_policy) values('" . $item_code . "','S')";
	$result_items = mysqli_query($connection, $query_items);
	if ($config['log_file'] == 1) {
		$query_items_history = "insert into items (item_code,item_policy, item_date, operator_id, item_schema, item_status) values('" . $item_code . "','S', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";
		$result_items_history = mysqli_query($connection_history, $query_items_history);
	}
	$item_id = mysqli_insert_id($connection);
	$message = mysqli_error($connection);
}

if ($actionmode == 'submitattribute') {

	if ($ItemDt_ID == '') {
		$query = "insert into itemsdt(Item_Code,ItemParam_Code,itemdt_value)
				values ('" . $item_code . "','" . $attribute_code . "','" . $attribute_value . "')";
		$result = mysqli_query($connection, $query);
		if ($config['log_file'] == 1) {
			$query_history = "insert into itemsdt(Item_Code,ItemParam_Code,itemdt_value, itemdt_date, itemdt_operator_id, itemdt_schema, itemdt_status)
				values ('" . $item_code . "','" . $attribute_code . "','" . $attribute_value . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";

			$result_history = mysqli_query($connection_history, $query_history);
		}
		$message = mysqli_error($connection);

		if ($result) {
			if ($Module_Synchro == 1) {
				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	} else if ($ItemDt_ID != '') {

		$query = "select item_code from itemsdt where ItemDt_ID='" . $ItemDt_ID . "'";
		$result = mysqli_query($connection, $query);
		$rows = mysqli_fetch_row($result);
		$item_code = $rows[0];


		$query = "update itemsdt set 
								ItemParam_Code='" . $attribute_code . "',
								itemdt_value='" . $attribute_value . "'
								
				where ItemDt_ID='" . $ItemDt_ID . "'";
		//echo$query;exit;
		$result = mysqli_query($connection, $query);
		if ($config['log_file'] == 1) {
			$query_history = "INSERT into itemsdt (item_code,ItemParam_Code, itemdt_value, itemdt_date, itemdt_operator_id, itemdt_schema, itemdt_status)
		                  values ('" . $item_code . "','" . $attribute_code . "', '" . $attribute_value . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'U')";
			$result_history = mysqli_query($connection_history, $query_history);
		}
		$message = mysqli_error($connection);

		if ($result) {
			if ($Module_Synchro == 1) {
				$query = "select item_code from itemsdt where ItemDt_ID='" . $ItemDt_ID . "'";
				$result = mysqli_query($connection, $query);
				$rows = mysqli_fetch_row($result);
				$item_code = $rows[0];

				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	}



	$vTabFocus = 'Attributes';
} else if ($actionmode == 'deleteattribute') {
	$query = "select item_code, ItemDt_ID, ItemParam_Code, itemdt_value, itemdt_sign, itemdt_value2 from itemsdt where ItemDt_ID='" . $ItemDt_ID . "'";
	$result = mysqli_query($connection, $query);
	$rows = mysqli_fetch_row($result);
	$item_code = $rows[0];
	$ItemDt_ID = $rows[1];
	$ItemParam_Code = $rows[2];
	$itemdt_value = $rows[3];
	$itemdt_sign = $rows[4];
	$itemdt_value2 = $rows[5];

	$deleteitem = "delete from itemsdt where ItemDt_ID='" . $ItemDt_ID . "'";
	//	echo $deleteledger;
	$result = mysqli_query($connection, $deleteitem);
	if ($config['log_file'] == 1) {
		$deleteitem_history = "insert into itemsdt (item_code, ItemParam_Code, itemdt_value, itemdt_sign, itemdt_value2,itemdt_date, itemdt_operator_id, itemdt_schema, itemdt_status)
	                       values ('" . $item_code . "', '" . $ItemParam_Code . "', '" . $itemdt_value . "', '" . $itemdt_sign . "', '" . $itemdt_value2 . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'D')";
		$result_history = mysqli_query($connection_history, $deleteitem_history);
	}


	$errornum = mysqli_errno($connection);

	if ($errornum == '1451') {
		$message = "Delete Not Allowed . Attribute is used .";
		//echo $message;
	}

	if ($result) {

		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}

	$vTabFocus = 'Attributes';
} else if ($actionmode == 'submitmanufacture') {

	if ($manufacture_code != $manufacture_codePrv) {
		$query = "insert into itemmanufacture(Item_Code,Item_ManufactureCode,Item_ManufactureDesc)
				values ('" . $item_code . "','" . $manufacture_code . "','" . $manufacture_desc . "')";
		$result = mysqli_query($connection, $query);
		if ($config['log_file'] == 1) {
			$query_history = "insert into itemmanufacture(Item_Code,Item_ManufactureCode,Item_ManufactureDesc, Item_Manufacture_Date, Item_Manufacture_operator_id, Item_Manufacture_schema, Item_Manufacture_status)
				values ('" . $item_code . "','" . $manufacture_code . "','" . $manufacture_desc . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";

			$result_history = mysqli_query($connection_history, $query_history);
		}

		$message = mysqli_error($connection);

		if ($result) {
			if ($Module_Synchro == 1) {
				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	} else if ($manufacture_code == $manufacture_codePrv) {
		$query = "update itemmanufacture set 
						Item_ManufactureDesc='" . $manufacture_desc . "'
				where Item_ManufactureCode='" . $manufacture_code . "'";
		//echo$query;exit;
		$result = mysqli_query($connection, $query);
		if ($config['log_file'] == 1) {
			$query_history = "insert into itemmanufacture (Item_ManufactureDesc, Item_ManufactureCode,
		Item_Manufacture_Date, Item_Manufacture_operator_id, Item_Manufacture_schema, Item_Manufacture_status) values ('" . $manufacture_desc . "', '" . $manufacture_code . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'U')";
			$result_history = mysqli_query($connection_history, $query_history);
		}
		$message = mysqli_error($connection);

		if ($result) {
			if ($Module_Synchro == 1) {
				$query = "select item_code from itemmanufacture where Item_ManufactureCode='" . $manufacture_code . "'";
				$result = mysqli_query($connection, $query);
				$rows = mysqli_fetch_row($result);
				$item_code = $rows[0];

				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	}


	$vTabFocus = 'Manufactured Code';
} else if ($actionmode == 'deletemanufacture') {
	$query = "select item_code, Item_ManufactureDesc, Item_ManufactureCode from itemmanufacture where Item_ManufactureCode='" . $manufacture_code . "'";
	$result = mysqli_query($connection, $query);
	$rows = mysqli_fetch_row($result);
	$item_code = $rows[0];
	$Item_ManufactureDesc = $rows[1];
	$Item_ManufactureCode = $rows[2];

	$deleteitem = "delete from itemmanufacture where Item_ManufactureCode='" . $manufacture_code . "'";
	//	echo $deleteledger;
	$result = mysqli_query($connection, $deleteitem);
	if ($config['log_file'] == 1) {
		$deleteitem_history = "insert into itemmanufacture (item_code, Item_ManufactureDesc, Item_ManufactureCode, 
	Item_Manufacture_Date, Item_Manufacture_operator_id, Item_Manufacture_schema, Item_Manufacture_status) values ('" . $item_code . "', '" . $Item_ManufactureDesc . "', '" . $Item_ManufactureCode . "', now(),
						   '" . $username . "', '" . $_SESSION['dbName'] . "', 'D')";
		$result_item = mysqli_query($connection_history, $deleteitem_history);
	}
	$errornum = mysqli_errno($connection);

	if ($errornum == '1451') {
		$message = "Delete Not Allowed . Manufacture Code is used .";
		//echo $message;
	}

	if ($result) {

		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}

	$vTabFocus = 'Manufactured Code';
} else if ($actionmode == 'submitrebate') {

	if ($rebate_id == '') {
		$query = "insert into itemsrebate(Item_Code, ItemRebate_RangeFrom, ItemRebate_RangeTo, ItemRebate_Per)
				values ('" . $item_code . "','" . $rebate_rangefrom . "','" . $rebate_rangeto . "','" . $rebate_per . "')";
		$result = mysqli_query($connection, $query);

		
		$message = mysqli_error($connection);

		if ($result) {
			if ($Module_Synchro == 1) {
				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	} else if ($rebate_id != '') {
		$query = "update itemsrebate set 
				ItemRebate_RangeFrom='" . $rebate_rangefrom . "',
				ItemRebate_RangeTo='" . $rebate_rangeto . "',
				ItemRebate_Per='" . $rebate_per . "'
				where ItemRebate_Id='" . $rebate_id . "'";
		//echo$query;exit;
		$result = mysqli_query($connection, $query);
		$message = mysqli_error($connection);

		if ($result) {
			if ($Module_Synchro == 1) {
				$query = "select item_code from itemsrebate where ItemRebate_Id='" . $rebate_id . "'";
				$result = mysqli_query($connection, $query);
				$rows = mysqli_fetch_row($result);
				$item_code = $rows[0];

				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	}


	$vTabFocus = 'Item Rebate';
} else if ($actionmode == 'deleterebate') {
	$query = "select item_code, ItemRebate_RangeFrom, ItemRebate_RangeTo, ItemRebate_Per from itemsrebate where ItemRebate_Id='" . $rebate_id . "'";
	$result = mysqli_query($connection, $query);
	$rows = mysqli_fetch_row($result);
	$item_code = $rows[0];
	$ItemRebate_RangeFrom = $rows[1];
	$ItemRebate_RangeTo = $rows[2];
	$ItemRebate_Per = $rows[3];


	$deleteitem = "delete from itemsrebate where ItemRebate_Id='" . $rebate_id . "'";
	
	//	echo $deleteledger;
	$result = mysqli_query($connection, $deleteitem);
	if ($config['log_file'] == 1) {
		$deleteitem_history = "insert into itemsrebate (item_code, ItemRebate_RangeFrom, ItemRebate_RangeTo, ItemRebate_Per, 
	ItemRebate_date, ItemRebate_operator_id, ItemRebate_schema, ItemRebate_status) values ('" . $item_code . "', '" . $ItemRebate_RangeFrom . "', '" . $ItemRebate_RangeTo . "', '" . $ItemRebate_Per . "',
						  now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'D')";
		$result_history = mysqli_query($connection_history, $deleteitem_history);
		//echo $deleteitem_history;
		//exit;
	}
	$errornum = mysqli_errno($connection);

	if ($errornum == '1451') {
		$message = "Delete Not Allowed . Record in use .";
		//echo $message;
	}

	if ($result) {

		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}

	$vTabFocus = 'Item Rebate';
} else if ($actionmode == 'copyreceipes') {
	$query_packdt = "select Item_Code, Warehouse_Code, packdt_price from packdt where Item_Code = '" . $item_code . "'";
	$result_packdt = mysqli_query($connection, $query_packdt);
	$rows_packdt = mysqli_fetch_array($result_packdt);
	extract($rows_packdt);
	$query = "delete from packdt where item_code='" . $item_code . "'";
	$result = mysqli_query($connection, $query);

	if ($result) {

		if ($config['log_file'] == 1) {
			$query_history = "insert into packdt (Item_Code, Warehouse_Code, packdt_price, packdt_date, packdt_operator_id, packdt_schema, packdt_status) 
		                  values ('" . $Item_Code . "', '" . $Warehouse_Code . "', '" . $packdt_price . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'D')";
			$result_history = mysqli_query($connection_history, $query_history);
		}
		//, packdt_bp
		$copyPackdtColumns = $PackdtOccurrenceReady ? ",packdt_seq,packdt_remark" : "";
		$query = "insert into packdt (item_code,Item_CodePackDt,Warehouse_Code,PackDt_Quantity,PackDt_CostPercentage,PackDt_FromDate,PackDt_ToDate,Packdt_PromoQty" . $copyPackdtColumns . ") 
			select '" . $item_code . "',Item_CodePackDt,Warehouse_Code,PackDt_Quantity,PackDt_CostPercentage,PackDt_FromDate,PackDt_ToDate,Packdt_PromoQty" . $copyPackdtColumns . " from packdt where item_code='" . $item_packcode . "'";  //, packdt_bp

		$result = mysqli_query($connection, $query);

		if ($result) {
			if ($config['log_file'] == 1) {
				$query_history = "insert into packdt (item_code,Item_CodePackDt,Warehouse_Code,PackDt_Quantity,PackDt_CostPercentage,PackDt_FromDate,PackDt_ToDate,Packdt_PromoQty,packdt_date, packdt_operator_id, packdt_schema, packdt_status, packdt_bp)
			select '" . $item_code . "',Item_CodePackDt,Warehouse_Code,PackDt_Quantity,PackDt_CostPercentage,PackDt_FromDate,PackDt_ToDate,Packdt_PromoQty, now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I', packdt_bp from packdt where item_code='" . $item_packcode . "'";
				$result_history = mysqli_query($connection_history, $query_history);
			}
			if ($Module_Synchro == 1) {
				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	}
} else if ($actionmode == 'submitpack') {
	if($Module_Mass==1) {$queryField = ",deduction_isper,deduction_amount,iscalculated ";
	$queryVal = ",$deduction_per,$deduction_amount,$iscalculated ";
	}
	if ($item_packbp == '') $item_packbp = 0;
	if ($deduction_per == '') $deduction_per = 0;
	if ($deduction_amount == '') $deduction_amount = 0;
	if($iscalculated=='')$iscalculated=0;
	if ($Itempackid == '' && $Itempackdt == '' && $Itempackwarehouse == '') {
		echo $item_packbp;
		if ($item_stage != '')      																																		//, packdt_bp
			$query = "insert into packdt(Item_Code,Item_CodePackDt,Warehouse_Code,PackDt_Quantity,PackDt_CostPercentage,PackDt_FromDate,PackDt_ToDate,Packdt_PromoQty,Group_Code,item_stage, currency_code $queryField)
				values ('" . $item_code . "','" . $item_packcode . "','" . $item_warehousecode . "',$item_packqty,$item_packcost,$item_packfromdate,$item_packtodate,$item_promoqty,'" . $item_packgroupcode . "','$item_stage', '" . $currency . "' $queryVal )"; //, $item_packbp
		else                                                                                                                                                                                            //,packdt_bp
			$query = "insert into packdt(Item_Code,Item_CodePackDt,Warehouse_Code,PackDt_Quantity,PackDt_CostPercentage,PackDt_FromDate,PackDt_ToDate,Packdt_PromoQty,Group_Code, currency_code $queryField)
				values ('" . $item_code . "','" . $item_packcode . "','" . $item_warehousecode . "',$item_packqty,$item_packcost,$item_packfromdate,$item_packtodate,$item_promoqty,'" . $item_packgroupcode . "', '" . $currency . "' $queryVal)"; // , $item_packbp
		//echo$query;exit;
		$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
		if ($config['log_file'] == 1) {
			$query_history = "insert into packdt(Item_Code,Item_CodePackDt,Warehouse_Code,PackDt_Quantity,PackDt_CostPercentage,PackDt_FromDate,PackDt_ToDate,Packdt_PromoQty,Group_Code, packdt_date, packdt_operator_id, packdt_schema, packdt_status )
				values ('" . $item_code . "','" . $item_packcode . "','" . $item_warehousecode . "',$item_packqty,$item_packcost,$item_packfromdate,$item_packtodate,$item_promoqty,'" . $item_packgroupcode . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";
			$result_history = mysqli_query($connection_history, $query_history);
		}
		$message = mysqli_error($connection);

		if ($result) {
			$query = "update items set Item_QtyToBeProduced=$Item_QtyToBeProduced where Item_Code = '" . $item_code . "'";
			$result = mysqli_query($connection, $query);
			if ($config['log_file'] == 1) {
				$query_history = "insert into items(Item_QtyToBeProduced, Item_Code, item_date, operator_id, item_schema, item_status) 
			                  values ($Item_QtyToBeProduced, '" . $item_code . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'U')";
				$result_history = mysqli_query($connection_history, $query_history);
			}
			if ($Module_Synchro == 1) {
				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	} else if (($PackdtOccurrenceReady && $Itempackid != '') || ($Itempackdt != '' && $Itempackwarehouse != '')) {
		$packUpdateWhere = $PackdtOccurrenceReady && (int)$Itempackid > 0
			? "packdt_id='" . (int)$Itempackid . "' and item_code='" . $item_code . "'"
			: "Warehouse_Code='" . $Itempackwarehouse . "' and Item_CodePackDt='" . $Itempackdt . "' and item_code='" . $item_code . "'";
			if ($deduction_per == '') $deduction_per = 0;
			if ($deduction_amount == '') $deduction_amount = 0;
			if ($iscalculated == '') $iscalculated = 0;
			$query = "update packdt set 
						Item_CodePackDt='" . $item_packcode . "',
						Warehouse_Code='" . $item_warehousecode . "',
						Group_Code='" . $item_packgroupcode . "',
						PackDt_Quantity=$item_packqty,
						PackDt_CostPercentage=$item_packcost,
						PackDt_FromDate=$item_packfromdate,
						PackDt_ToDate=$item_packtodate,
						Packdt_PromoQty=$item_promoqty,
						item_stage = '$item_stage',
                        currency_code = '" . $currency . "'
						 ";//packdt_bp =$item_packbp
	if($Module_Mass==1) {
		$query .= ",deduction_isper=$deduction_per,deduction_amount=$deduction_amount,iscalculated=$iscalculated ";
	}		
				$query .=" where " . $packUpdateWhere;
		//echo $query; exit;
		//echo $query;
		$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
		
		$message = mysqli_error($connection);
		if ($config['log_file'] == 1) {
			$query_history = "insert into packdt (Item_CodePackDt, Warehouse_Code, Group_Code, PackDt_Quantity, PackDt_CostPercentage,
		                  PackDt_FromDate, PackDt_ToDate, Packdt_PromoQty, item_code, packdt_date, packdt_operator_id, packdt_schema, packdt_status) 
						  values ('" . $item_packcode . "', '" . $item_warehousecode . "', '" . $item_packgroupcode . "', $item_packqty, $item_packcost,
						  $item_packfromdate, $item_packtodate, $item_promoqty, '" . $item_code . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'U')";
			$result_history = mysqli_query($connection_history, $query_history);
			



			//echo $query_history;exit;
		}
		if ($result) {
			$query = "update items set Item_QtyToBeProduced=$Item_QtyToBeProduced where Item_Code = '" . $item_code . "'";
			$result = mysqli_query($connection, $query);
			if ($config['log_file'] == 1) {
				$query_history = "insert into items (Item_QtyToBeProduced, Item_Code,item_date, operator_id, item_schema, item_status) 
			                  values ($Item_QtyToBeProduced, '" . $item_code . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'U')";
				$result_history = mysqli_query($connection_history, $query_history);
			}

			if ($Module_Synchro == 1) {
				$query = "select item_code from packdt where " . $packUpdateWhere;
				$result = mysqli_query($connection, $query);
				$rows = mysqli_fetch_row($result);
				$item_code = $rows[0];

				InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
			}
		}
	}




	$vTabFocus = 'Pack';
} else if ($actionmode == 'deletepack') {

	$packDeleteWhere = $PackdtOccurrenceReady && (int)$Itempackid > 0
		? "packdt_id='" . (int)$Itempackid . "' and item_code='" . $item_code . "'"
		: "Warehouse_Code='" . $Itempackwarehouse . "' and Item_CodePackDt='" . $Itempackdt . "' and item_code='" . $item_code . "'";
	$query_packdt = "select Item_Code, Warehouse_Code from packdt where " . $packDeleteWhere;
	$result_packdt = mysqli_query($connection, $query_packdt, $connection);
	$rows_packdt = mysqli_fetch_array($result_packdt);
	extract($rows_packdt);
	$deleteitem = "delete from packdt where " . $packDeleteWhere;
	//	echo $deleteledger;
	$result = mysqli_query($connection, $deleteitem);

	if ($config['log_file'] == 1) {
		$query_history = "insert into packdt (Item_Code, Warehouse_Code, Item_CodePackDt, packdt_date, packdt_operator_id, packdt_schema, packdt_status) 
		                  values ('" . $Item_Code . "', '" . $Itempackwarehouse . "',  '" . $Itempackdt . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'D')";
		$result_history = mysqli_query($connection_history, $query_history);
	}

	$errornum = mysqli_errno($connection);

	if ($errornum == '1451') {
		$message = "Delete Not Allowed . Pack Item is used .";
		//echo $message;
	}

	if ($result) {
		if ($config['log_file'] == 1) {
			$query_history = "insert into packdt (Item_Code, Warehouse_Code, packdt_price, packdt_date, packdt_operator_id, packdt_schema, packdt_status) 
		                  values ('" . $Item_Code . "', '" . $Warehouse_Code . "', '" . $packdt_price . "', now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'D')";
			$result_history = mysqli_query($connection_history, $query_history);
		}
		if ($Module_Synchro == 1) {
			InsertSynchroLoc($connection, 'U', 'ITEMS', '', $item_code, $Setup_Branch);
		}
	}

	$vTabFocus = 'Pack';
} else if ($actionmode == 'generatebarcode2') {

	$query = "call GenerateBarcode2('$CashReg_BarcodeLength')  ";
	//echo$query;exit;
	$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
} else if ($actionmode == 'generatetextfile') {
	$FileName = 'itemfile';
	copytotextfile($connection, $FileName, $item_id, $barcodeindex, $GeneratedLines);
}
if ($actionmode == 'submitfamilyitem') {

	if ($familyitem_id == ''){
		$qinsert = "Insert into Familiesitem (Familyitem_value, Familyitem_description, Familyitem_isparent, Familyitem_code)
                                   Values (" . GetSQLValueString($Familyitem_value, 'text', $connection) . ", " . GetSQLValueString($Familyitem_description, 'text', $connection) . ",
								   0, " . GetSQLValueString($Familyitem_code, 'text', $connection) . ")";
		$result= mysqli_query($connection, $qinsert);
		
	}

	else $qinsert = "Update Familiesitem Set Familyitem_value = " . GetSQLValueString($Familyitem_value, 'text', $connection) . ", Familyitem_description =  " . GetSQLValueString($Familyitem_description, 'text', $connection) . "
	                      , Familyitem_isparent = 0 where id = $familyitem_id";

	$result = mysqli_query($connection, $qinsert);
	
	$message = mysqli_error($connection);

	header("Location: ./Form_AddFamilyItems.php?message=" . $message . "&Familyitem_code=" . $Familyitem_code);
	exit;
} else if ($actionmode == 'deletefamilyitem' &&  $familyitem_id != '') {
	$q = "Delete from Familiesitem where id = $familyitem_id";
	
	$result = mysqli_query($connection, $q);
	$message = mysqli_error($connection);

	header("Location: ./Form_AddFamilyItems.php?message=" . $message);
	exit;
} else if ($actionmode == 'submitfamilyheader') {

	$checkSize = "Select count(*) from Familiesitem where familyitem_order = $familyitem_order ";
	if ($family_id != '')  $checkSize = $checkSize . " and  id <> $family_id ";
	//echo $checkSize;

	$resultsize = mysqli_query($connection, $checkSize);
	$rowsize = mysqli_fetch_array($resultsize);
	//echo $rowsize[0];
	if ($rowsize[0] > 0) {
		$message = "Order Already Exists.";
		header("Location: ./Form_AddFamilyItems.php?message=" . $message . "&Familyitem_code=$familyitem_code");
		exit;
	}
	//exit;
	if (isset($_POST['familyitem_deactivate'])) {
		$deactivate = 1;
		$datedeac = "'" . date("Y-m-d h:i:s") . "'";
	} else {
		$deactivate = 0;
		$datedeac = "NULL";
	}
	if ($family_id == ''){
		$qinsert = "Insert into Familiesitem (Familyitem_code, Familyitem_name, Familyitem_size, familyitem_isparent, familyitem_order , familiesitem_deactivate, familiesitem_deactivatedate ,  $deactivate,$datedeac  )
                                   Values (" . GetSQLValueString($familyitem_code, 'text', $connection) . ", " . GetSQLValueString($familyitem_name, 'text', $connection) . ",
								   " . GetSQLValueString($familyitem_size, 'double', $connection) . ", 1, " . GetSQLValueString($familyitem_order, 'double', $connection) . ")";
		$result= mysqli_query($connection, $qinsert);
		
	}

	else { $qinsert = "Update  Familiesitem set Familyitem_code = " . GetSQLValueString($familyitem_code, 'text', $connection) . ",
                  	                          Familyitem_name = " . GetSQLValueString($familyitem_name, 'text', $connection) . ", 
											  Familyitem_size = " . GetSQLValueString($familyitem_size, 'double', $connection) . ",
											  familyitem_order = " . GetSQLValueString($familyitem_order, 'double', $connection) . " , familiesitem_deactivate = $deactivate, familiesitem_deactivatedate =$datedeac 
					where id =$family_id";
	$result = mysqli_query($connection, $qinsert);
	}
	$message = mysqli_error($connection);

	header("Location: ./Form_AddFamilyItems.php?message=" . $message . "&Familyitem_code=$familyitem_code");
	exit;
} else if ($actionmode == 'SubmitStructure') {
	if ($StructureItem_Sequence == '') $StructureItem_Sequence = 0;
	$queryfamilies = "Select Familyitem_code, id from familiesitem where  familyitem_isparent = 1 and ifnull(familiesitem_deactivate,0) = 0 order by familyitem_order";
	$resultfamilies = mysqli_query($connection, $queryfamilies);
	while ($rowfamilies = mysqli_fetch_array($resultfamilies)) {
		$name = 'family' . $rowfamilies[1];
		if ($structurecode == '') $structurecode = $$name;
		else if (strtoupper($rowfamilies[0]) == 'YEAR')  $structurecode = $structurecode . $$name;
		else  $structurecode = $structurecode . "-" . $$name;
	}

	$qcheck = " Select * from StructureItem where StructureItem_code ='$structurecode'";
	$rescheck = mysqli_query($connection, $qcheck);
	$numrow = mysqli_num_rows($rescheck);
	if ($numrow > 0) {

		header("Location: ./CreateItemStructure.php?message=Code Already Exists");
		exit;
	}

	if ($StructureItem_id == '') {

		$qinsert  = " insert into StructureItem (StructureItem_code) values ('$structurecode')";
		$result= mysqli_query($connection, $qinsert);
		
	} else {
		$qinsert  = " update  StructureItem set StructureItem_code = '$structurecode' where id=$StructureItem_id  ";
		$result = mysqli_query($connection, $qinsert);
		
	}


	$message = mysqli_error($connection);
	header("Location: ./CreateItemStructure.php?message=" . $message);
	exit;
} else if ($actionmode == 'UpdateStrctureItem') {
	$StructureItem_Sequence = 'StructureItem_Sequence' . $id;
	$StructureItem_SubSequence = 'StructureItem_SubSequence' . $id;
	$sequence = $$StructureItem_SubSequence;
	$StructureItem_Sequence = explode("-", $$StructureItem_Sequence);
	$StructureItem_Sequence = (int)$StructureItem_Sequence[1];
	$qinsert  = " update  StructureItem set StructureItem_Sequence = $StructureItem_Sequence, StructureItem_SubSequence = '$sequence' where id=$id  ";
	$result = mysqli_query($connection, $qinsert);
	$message = mysqli_error($connection);
	if ($message == '') {
		$querydt = "Select id, StructureItem_code, StructureItem_SubSequence, ifnull(StructureItem_Sequence,0) from StructureItem where id = $id";
		$selectedfamilies = explode(",", $familycodes);
		$resultdt = @mysqli_query($connection, $querydt)  or die(mysqli_error($connection));
		while ($rowsdt = @mysqli_fetch_row($resultdt)) {
			$AddedSeq = '';
			if ($isprototype == 1) $rowsdt[3] = $rowsdt[3] + 1;
			if ($rowsdt[2] != '') {
				$seqlen = strlen($rowsdt[2]);
				$seqs = str_split($rowsdt[2], 1);
				$i = 1;
				foreach ($seqs as $seq) {
					if ($seq == '#' && $i != $seqlen) $addedseq = '0';
					else if ($seq == '#' && $i == $seqlen) $addedseq = $rowsdt[3];
					else if ($seq == '*') $addedseq = 'A';
					else if ($seq == '-') $addedseq = '-';
					$AddedSeq = $AddedSeq . $addedseq;
					$i++;
				}
			}
			$updateseqitems = "Update Items set item_subsequence = '$sequence' , last_SubItemSeq ='$AddedSeq' where item_code = '$rowsdt[1]' ";
			$result = mysqli_query($connection, $updateseqitems);
	
			$message = mysqli_error($connection);
		}

		$itemsetup = "Select ItemsSetup_DefaultCurr, ItemSetup_DefaultGrp, ItemSetup_DefaultSubGrp, ifnull(ItemsSetup_DefaultVat,0) as ItemsSetup_DefaultVat From ItemsSetup";
		$resultitemsetup = mysqli_query($connection, $itemsetup);
		while ($rowitemsetup = mysqli_fetch_array($resultitemsetup)) {
			extract($rowitemsetup);
		}
		$existitem = "Select count(*) from items where item_code like '$structurecode%'";
		$resultexistitem = mysqli_query($connection, $existitem);
		$rowexist = mysqli_fetch_array($resultexistitem);
		$exist = $rowexist[0];
		if ($isprototype == 1 && $exist == 0) {

			fbegin($connection);
			$item_id = get_next_item_id($connection);
			fcommit($connection);

			$itemCode = $structurecode . $AddedSeq;
			$createitemprototype = "insert into items (item_id,Item_Code,Item_Unit,Group_code,SubGroup_Code, ITEM_ACTIVE,Currency_code,Item_Vat,Item_Description,Item_SubSequence,Item_SysDateTime, item_createdBy, last_SubItemSeq)
	                                   Values ($item_id, '$itemCode', 1, '$ItemSetup_DefaultGrp', '$ItemSetup_DefaultSubGrp', 1,'$ItemsSetup_DefaultCurr', $ItemsSetup_DefaultVat, 'Prototype For Family Code $structurecode', '$sequence', now(), '" . $_SESSION['useraccount'] . "' ,'$AddedSeq'  )";
			mysqli_query($connection, $createitemprototype);
			$message = mysqli_error($connection);
			if ($message == '') {
				$queryparam = "	insert into itemsdt (Item_Code, ItemParam_Code, itemdt_value)
						select '" . $itemCode . "',ItemParam_Code, StructureItemParam_Value
						from itemsparam
						inner join StructureItemdt on StructureItemParam_Code = itemsparam.ItemParam_Code and StructureItemdt_defaultvalue = 1
						where ItemParam_Code not in (select ItemParam_Code from itemsdt where Item_Code = '" . $itemCode . "')
                           and StructureItem_code ='$structurecode'
						";
				$resparam = mysqli_query($connection, $queryparam);
				if($resparam){
					if ($config['log_file'] == 1) {
						$transType = "I";
						$company = explode("_", $_SESSION['dbName']);
						$currCompany = strtoupper($company[0]);
						$query_insertToHistory  = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$item_id', '" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'items', '$currCompany')";
						$result_insertToHistory = mysqli_query($connection, $query_insertToHistory);
					}
				}

				$qinsert  = " update  StructureItem set StructureItem_Sequence =StructureItem_Sequence+1, StructureItem_isprototype=1 where id=$id  ";

				$result = mysqli_query($connection, $qinsert);
				$message = mysqli_error($connection);
			}
		}
	}

	header("Location: ./CreateItemStructure.php?message=" . $message);
	exit;
}
else if ($actionmode == 'submitmastercard') {

	if ($items_mastercard_id == '') {
		$query = "insert into items_mastercard (item_code, item_extlength, item_extwidth, item_extheight, item_quality)
				values (" . GetSQLValueString($item_code, 'text', $connection) . ","
			. GetSQLValueString($mc_extlength, 'double', $connection) . ","
			. GetSQLValueString($mc_extwidth, 'double', $connection) . ","
			. GetSQLValueString($mc_extheight, 'double', $connection) . ","
			. GetSQLValueString($mc_quality, 'text', $connection) . ")";
	} else {
		$query = "update items_mastercard set
				item_extlength=" . GetSQLValueString($mc_extlength, 'double', $connection) . ",
				item_extwidth=" . GetSQLValueString($mc_extwidth, 'double', $connection) . ",
				item_extheight=" . GetSQLValueString($mc_extheight, 'double', $connection) . ",
				item_quality=" . GetSQLValueString($mc_quality, 'text', $connection) . "
				where items_mastercard_id=" . (int)$items_mastercard_id;
	}
	// echo$query;exit;
	mysqli_query($connection, $query);
	$message = mysqli_error($connection);

	$vTabFocus = 'Item MasterCard';
}
 else if ($actionmode == 'deletemastercard') {
	mysqli_query($connection, "delete from items_mastercard where items_mastercard_id=" . (int)$items_mastercard_id);
	$message = mysqli_error($connection);

	$vTabFocus = 'Item MasterCard';
} else if ($actionmode == 'DeleteStructure') {

	$qselect = "Select StructureItem_code from StructureItem where id=$StructureItem_id ";
	$resqselect = mysqli_query($connection, $qselect);
	$rowselect = mysqli_fetch_array($resqselect);
	$StructureItem_code = $rowselect[0];
	$qinsert  = " Delete from StructureItemdt where StructureItem_code='$StructureItem_code'  ";
	
	$result = mysqli_query($connection, $qinsert) or (mysqli_error($connection));
	$message = mysqli_error($connection);
	if ($message == '') {
		$qinsert  = " Delete from StructureItem where id=$StructureItem_id  ";
		
		$result = mysqli_query($connection, $qinsert);
		$message = mysqli_error($connection);
	}
	header("Location: ./CreateItemStructure.php?message=" . $message);
	exit;
} else if ($actionmode == 'SubmitAtt') {

	if ($structurecode != '') {
		if ($StructureItemdt_id == '') {

			$qinsert  = " insert into StructureItemdt (StructureItem_code, StructureItemParam_Code, StructureItemdt_parent) values ('$structurecode', '$att_code', 1)";
			$result= mysqli_query($connection, $qinsert);
			
		} else {
			$qinsert  = " update  StructureItemdt set StructureItem_code = '$structurecode' , StructureItemParam_Code ='$att_code'
			          where StructureItemdt_id=$StructureItemdt_id  ";
			$result= mysqli_query($connection, $qinsert);
						
		}
		$message = mysqli_error($connection);
		header("Location: ./CreateItemStructure.php?message=" . $message . "&StructureItem_id=" . $StructureItem_id);
	} else {
		$selectedfamilies = explode(",", $familycodes);
		$querydt = "Select id, StructureItem_code from StructureItem where id in ($familycodes) order by StructureItem_code";
		$resultdt = @mysqli_query($connection, $querydt)  or die(mysqli_error($connection));
		while ($rowsdt = @mysqli_fetch_row($resultdt)) {
			$check = "Select count(*) from StructureItemdt where StructureItemParam_Code = '$att_code' and StructureItemdt_parent = 1 and StructureItem_code = '$rowsdt[1]'";
			$rescheck = mysqli_query($connection, $check);
			$rowcheck = mysqli_fetch_array($rescheck);
			//echo "<br> count = ".$rowcheck[0];
			if ($rowcheck[0] == 0) {
				$qinsert  = " insert into StructureItemdt (StructureItem_code, StructureItemParam_Code, StructureItemdt_parent) values ('$rowsdt[1]', '$att_code', 1)";
				$result = mysqli_query($connection, $qinsert);
				
				$message = mysqli_error($connection);
			}
		}
		//exit;
		header("Location: ./CreateItemStructure.php?message=" . $message . "&familycodes=" . $familycodes);
	}



	exit;
} else if ($actionmode == 'DeleteAtt') {
	if ($option == 2) {
		$qselect = "Select StructureItem_code, StructureItemparam_code from StructureItemdt where StructureItemdt_id=$StructureItemdt_id ";
		$resqselect = mysqli_query($connection, $qselect);
		$rowselect = mysqli_fetch_array($resqselect);
		$StructureItem_code = $rowselect[0];
		$paramcode = $rowselect[1];
		$qinsert  = " Delete from StructureItemdt where StructureItem_code='$StructureItem_code' and StructureItemdt_parent=0 and  StructureItemparam_code='$paramcode' ";
		
		$result = mysqli_query($connection, $qinsert) or (mysqli_error($connection));
		$message = mysqli_error($connection);
		if ($message == '') {
			$qinsert  = " Delete from StructureItemdt where StructureItemdt_id=$StructureItemdt_id";
			
			$result = mysqli_query($connection, $qinsert);
			$message = mysqli_error($connection);
		}

		header("Location: ./CreateItemStructure.php?message=" . $message . "&StructureItem_id=" . $StructureItem_id);
	} else {

		$qinsert  = " DELETE StructureItemdt FROM StructureItemdt 
                   INNER JOIN StructureItem ON StructureItemdt.StructureItem_code = StructureItem.StructureItem_code
                   WHERE StructureItem.id IN ($familycodes) AND StructureItemparam_code = '$StructureItemdt_id';";
				   $result= mysqli_query($connection, $qinsert);
		
		$result = mysqli_query($connection, $qinsert) or (mysqli_error($connection));
		$message = mysqli_error($connection);
		header("Location: ./CreateItemStructure.php?message=" . $message . "&familycodes=" . $familycodes);
	}

	exit;
} else if ($actionmode == 'SubmitAttdt') {

	//$att_valueold = $att_value;
	//$Selecthex = "Select tpgcolor_hex from TpgColor where TpgColor_code='$att_value'";
	//$resulthex = mysqli_query($connection, $Selecthex);
	//$rowhex = mysqli_fetch_array($resulthex);
	//$att_value = $rowhex[0];
	//if ($att_value == '') $att_value = $att_valueold;
	if (isset($_POST['defaultvalue'])) $default = 1;
	else $default = 0;

	if ($StructureItemdt_dtid == '') {
		if ($option == 2) {
			if ($default == 1) {
				$checkdef = "Select count(*) from StructureItemdt where StructureItemParam_Code='$att_code' and StructureItemdt_defaultvalue = 1 and StructureItem_code = '$structurecode'";
				$resultcheckdef = mysqli_query($connection, $checkdef);
				$rowdef  = mysqli_fetch_array($resultcheckdef);
				if ($rowdef[0] > 0) {
					$m = " Default Value For Attribute $att_code Already Exists";
					$default = 0;
				}
			}
			$qinsert  = " insert into StructureItemdt (StructureItem_code, StructureItemParam_Code, StructureItemParam_value, StructureItemdt_parent,StructureItemdt_defaultvalue) 
		values ('$structurecode', '$att_code', '$att_value', 0, $default)";
			$result = mysqli_query($connection, $qinsert);
			
			$message = mysqli_error($connection);
			header("Location: ./CreateItemStructure.php?message=" . $message . "&StructureItem_id=" . $StructureItem_id . "&StructureItemdt_id=" . $StructureItemdt_id);
			exit;
		} else {
			$famcodes = explode(",", $familycodes);
			foreach ($famcodes as $code) {
				$getcode  = " Select StructureItem_code from StructureItem where id = '$code' ";
				$resultcode = mysqli_query($connection, $getcode) or die(mysqli_error($connection));
				$rowcode = mysqli_fetch_array($resultcode);
				$checkdef = "Select count(*) from StructureItemdt where StructureItemParam_Code='$att_code' and StructureItemdt_defaultvalue = 1 and StructureItem_code = '$rowcode[0]'";
				$resultcheckdef = mysqli_query($connection, $checkdef);
				$rowdef  = mysqli_fetch_array($resultcheckdef);
				if ($rowdef[0] > 0) {
					$m = " Default Value For Attribute $att_code Already Exists";
					$default = 0;
				}
				$qinsert  = " insert into StructureItemdt (StructureItem_code, StructureItemParam_Code, StructureItemParam_value, StructureItemdt_parent, StructureItemdt_defaultvalue) values ('$rowcode[0]', '$att_code', '$att_value', 0, $default)";
				$result = mysqli_query($connection, $qinsert);
				
				$message = mysqli_error($connection);
			}
			if ($message == '') $message = $m;
			header("Location: ./CreateItemStructure.php?message=" . $message . "&StructureItem_id=" . $StructureItem_id . "&familycodes=" . $familycodes . "&tructureItemdt_id=" . $StructureItemdt_id);
			exit;
		}
	} else {
		$getcode  = " Select StructureItem_code from StructureItemdt   where StructureItemdt_id=$StructureItemdt_dtid ";
		$resultcode = mysqli_query($connection, $getcode) or die(mysqli_error($connection));
		$rowcode = mysqli_fetch_array($resultcode);
		$checkdef = "Select count(*) from StructureItemdt where StructureItemParam_Code='$att_code' and StructureItemdt_defaultvalue = 1 and StructureItem_code = '$rowcode[0]'";
		$resultcheckdef = mysqli_query($connection, $checkdef);
		$rowdef  = mysqli_fetch_array($resultcheckdef);
		if ($rowdef[0] > 0) {
			$m = " Default Value For Attribute $att_code Already Exists";
			$default = 0;
		}
		$qinsert  = " update  StructureItemdt set StructureItemParam_value = '$att_value' , StructureItemdt_defaultvalue = $default 
			          where StructureItemdt_id=$StructureItemdt_dtid  ";
		$result = mysqli_query($connection, $qinsert);
		
		$message = mysqli_error($connection);
		if ($message == '') $message = $m;
		header("Location: ./CreateItemStructure.php?message=" . $message . "&StructureItem_id=" . $StructureItem_id . "&StructureItemdt_id=" . $StructureItemdt_id . "&familycodes=" . $familycodes);
		exit;
	}
} else if ($actionmode == 'DeleteAttdt') {
	$qinsert  = " Delete from StructureItemdt where StructureItemdt_id=$StructureItemdt_dtid";
	
	$result = mysqli_query($connection, $qinsert);
	$message = mysqli_error($connection);

	header("Location: ./CreateItemStructure.php?message=" . $message . "&StructureItem_id=" . $StructureItem_id . "&StructureItemdt_id=" . $StructureItemdt_id);
	exit;
} else if ($actionmode == 'addfamilycolor') {
	$qinsert  = "Insert into familycolor (FamilyColor_name) values ('$familycolor')";
	$result = mysqli_query($connection, $qinsert);
	
	$message = mysqli_error($connection);
	header("Location: ./Form_AddFamilyItems.php?message=" . $message);
	exit;
} else if ($actionmode == 'deletefamilycolor') {
	$qinsert  = "delete from familycolor where id=$id";
	
	$result = mysqli_query($connection, $qinsert);
	$message = mysqli_error($connection);
	header("Location: ./Form_AddFamilyItems.php?message=" . $message);
	exit;
}
//save item related to client
if ($actionmode == 'submitclientitem') {

	if ($ClientItem_ID == '') {

		$query = "insert into clientrelateditem(Item_Code,clientitem_clientcode,clientitem_itemcode)
				values ('" . $item_code . "','" . $client_code . "','" . $clientitem_code . "')";
		$result = mysqli_query($connection, $query);
		
		/*if($config['log_file'] == 1){
		$query_history = "insert into itemsdt(Item_Code,ItemParam_Code,itemdt_value, itemdt_date, itemdt_operator_id, itemdt_schema, itemdt_status)
				values ('".$item_code."','".$attribute_code."','".$attribute_value."', now(), '".$username."', '".$_SESSION['dbName']."', 'I')";
		
		$result_history = mysql_query($query_history, $connection_history);
		}
		*/
		$message = mysqli_error($connection);

		/*if ($result) {
			if ($Module_Synchro == 1) {
				InsertSynchroLoc($connection,'U','ITEMS','',$item_code,$Setup_Branch);
			}
		} */
	} else if ($ClientItem_ID != '') {

		$query = "select item_code from clientrelateditem where clientitem_id='" . $ClientItem_ID . "'";
		$result = mysqli_query($connection, $query);
		$rows = mysqli_fetch_row($result);
		$item_code = $rows[0];


		$query = "update clientrelateditem set 
								clientitem_clientcode='" . $client_code . "',
								clientitem_itemcode='" . $clientitem_code . "'
								
				where ClientItem_ID='" . $ClientItem_ID . "'";
		//echo$query;exit;
		$result = mysqli_query($connection, $query);
		
		/*if($config['log_file'] == 1){
		$query_history = "INSERT into itemsdt (item_code,ItemParam_Code, itemdt_value, itemdt_date, itemdt_operator_id, itemdt_schema, itemdt_status)
		                  values ('".$item_code."','".$attribute_code."', '".$attribute_value."', now(), '".$username."', '".$_SESSION['dbName']."', 'U')";
		$result_history = mysql_query($query_history, $connection_history);
		}
		*/
		$message = mysqli_error($connection);
	}



	$vTabFocus = 'Client/Supplier';
} else if ($actionmode == 'deleteclientitem') {
	$deleteitem = "delete from clientrelateditem where clientitem_id='" . $ClientItem_ID . "'";;
	//	echo $deleteledger;
	$result = mysqli_query($connection, $deleteitem);
	$vTabFocus = 'Client/Supplier';
}
//$message = preg_replace(" ", "%20", $message);

/*if($actionmode=='submitattribute' || $actionmode=='generatebarcode2' || $actionmode=='deletepack' || $actionmode=='submitpack' || $actionmode=='copyreceipes' || $actionmode=='deletemanufacture' || $actionmode=='submitmanufacture'
|| $actionmode=='deleteattribute' || $actionmode=='submitattribute')
header ("Location: ./Form_Items.php?item_id=$item_id&mainmode=editmode&vTabFocus=$vTabFocus&message=".$message);

else 
	header ("Location: ./Form_Items.php?mainmode=&message=".$message);*/

if (($mainmode == 'insert' || $mainmode == 'edit'  || $mainmode == 'CopyItem') && $alwaysClearPage == 1)
	$pageclear = 1;
else if (($mainmode == 'insert' || $mainmode == 'CopyItem') && $alwaysClearPage == 0)
	$pageclear = 1;
else $pageclear = 0;
if ($mainmode != 'checkduplicate') {
	if ($mainmode != 'delete') {
		header("Location: ./Form_Items.php?item_id=$item_id&mainmode=&vTabFocus=$vTabFocus&HideMenu=" . $HideMenu . "&message=" . $message . "&currency=" . $currency . "&item_discountper=" . $item_discountper . "&pageclear=$pageclear");
	} else {
		header("Location: ./Form_Items.php?mainmode=&HideMenu=" . $HideMenu . "&message=" . $message);
	}
}

$return_arr = array();

$row_array['message'] = $message;

array_push($return_arr, $row_array);
echo json_encode($return_arr);

mysqli_close($connection);
function ConvertCurrency($FromCurr, $ToCurr, $FromDate, $Amount, $connection)
{
	$query = "SELECT ifNull(convertcurfunc('" . $FromCurr . "', '" . $ToCurr . "', '" . $FromDate . "', 0, 0, '', '', ifNull($Amount,0)),0) From Dual ";
	$result = selectData($connection, $query);
	//echo $query."<BR>";
	return	$result[0];
}
function selectData($conn, $query)
{
	$result = mysqli_query($conn, $query);
	$cur = mysqli_fetch_row($result);
	return $cur;
}

function fbegin($connection)
{
	mysqli_query($connection, "START TRANSACTION");
}
function fcommit($connection)
{
	mysqli_query($connection, "COMMIT");
}
function frollback($connection)
{
	mysqli_query($connection, "ROLLBACK");
}


function copytotextfile($conn, $FileName, $item_id, $barcodeindex, $GeneratedLines)
{


	mkdir("./export", 0700);
	$FileHandle = fopen("./export/" . $FileName . ".txt", 'a') or die("can't open file");

	$query = "select rpad(ITEM_CODE,20,' '),rpad(ITEM_DESCRIPTION,100,' '),rpad(ITEM_BARCODE,20,' '),rpad(ITEM_BARCODE2,20,' '),rpad(ITEM_BARCODE3,20,' '), " .
		" rpad(Currency_code,6,' '),lpad(round(ifnull(Item_SellingPrice1,0),2),20,' '),lpad(round(ifnull(Item_SellingPrice1Base1,0),2),20,' '), " .
		" lpad(round(ifnull(Item_SellingPrice1Base2,0),2),20,' ') " .
		" from items where item_id='" . $item_id . "'";
	//echo$query;exit;
	$result = mysqli_query($conn, $query);
	$row = mysqli_fetch_row($result);

	$item_code = $row[0];
	$ITEM_DESCRIPTION = $row[1];
	$ITEM_BARCODE = $row[2];
	$ITEM_BARCODE2 = $row[3];
	$ITEM_BARCODE3 = $row[4];
	$Currency_code = $row[5];
	$Item_SellingPrice1 = $row[6];
	$Item_SellingPrice1Base1 = $row[7];
	$Item_SellingPrice1Base2 = $row[8];
	$numberoflines = $row[9];

	$stringData = $item_code . ',' . $ITEM_DESCRIPTION . ',';
	$stringData = $stringData . $barcodeindex . ',';

	$stringData = $stringData . $ITEM_BARCODE . ',';
	$stringData = $stringData . $ITEM_BARCODE2 . ',';
	$stringData = $stringData . $ITEM_BARCODE3 . ',' . $Currency_code . ',' . $Item_SellingPrice1 . ',' . $Item_SellingPrice1Base1 . ',' . $Item_SellingPrice1Base2;

	for ($i = 1; $i <= $GeneratedLines; $i++) {
		fwrite($FileHandle, $stringData);
		fwrite($FileHandle, "\r\n");
	}
}


function SubmittoHistory(
	$item_id,
	$username,
	$currency_code,
	$sellingprice1,
	$sellingprice1base1,
	$sellingprice1base2,
	$sellingprice2,
	$sellingprice2base1,
	$sellingprice2base2,
	$sellingprice3,
	$sellingprice3base1,
	$sellingprice3base2,
	$sellingprice4,
	$sellingprice4base1,
	$sellingprice4base2,
	$sellingprice5,
	$sellingprice5base1,
	$sellingprice5base2,
	$sellingprice6,
	$sellingprice6base1,
	$sellingprice6base2,
	$connection
) {


	$query = " Select  Item_SellingPrice1,Item_SellingPrice1Base1,Item_SellingPrice1Base2,Item_SellingPrice2,Item_SellingPrice2Base1,Item_SellingPrice2Base2
							,Item_SellingPrice3,Item_SellingPrice3Base1,Item_SellingPrice3Base2,Item_SellingPrice4,Item_SellingPrice4Base1,Item_SellingPrice4Base2
							,Item_SellingPrice5,Item_SellingPrice5Base1,Item_SellingPrice5Base2,Item_SellingPrice6,Item_SellingPrice6Base1,Item_SellingPrice6Base2
					from Items where item_id =  " . $item_id;

	$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
	while ($row = mysqli_fetch_array($result)) {
		extract($row);
	}

	if (
		$Item_SellingPrice1 != $sellingprice1 or $Item_SellingPrice1Base1 != $sellingprice1base1 or $Item_SellingPrice1Base2 != $sellingprice1base2 or  $Item_SellingPrice2 != $sellingprice2
		or $Item_SellingPrice2Base1 != $sellingprice2base1 or $Item_SellingPrice2Base2 != $sellingprice2base2	or $Item_SellingPrice3 != $sellingprice3
		or $Item_SellingPrice3Base1 != $sellingprice3base1 or $Item_SellingPrice3Base2 != $sellingprice3base2 or $Item_SellingPrice4 != $sellingprice4
		or  $Item_SellingPrice4Base1 != $sellingprice4base1 or $Item_SellingPrice4Base2 != $sellingprice4base2 or $Item_SellingPrice5 != $sellingprice5
		or $Item_SellingPrice5Base1 != $sellingprice5base1 or  $Item_SellingPrice5Base2 != $sellingprice5base2 or $Item_SellingPrice6 != $sellingprice6
		or $Item_SellingPrice6Base1 != $sellingprice6base1 or $Item_SellingPrice6Base2 != $sellingprice6base2
	) {
		$changed = 1;
	}

	$query = "select max(ifnull(groupid,0)) + 1 from sellingpricehistory";
	$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
	$row = mysqli_fetch_array($result);
	$sameid = $row[0];
	if ($sameid == '')
		$sameid = 0; {
		if ($Item_SellingPrice1 != $sellingprice1) {
			$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'I'," . GetSQLValueString($Item_SellingPrice1, 'double', $connection) . "," . GetSQLValueString($sellingprice1, 'double', $connection) . ",now(),'$currency_code',$sameid)";

			$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
			if ($config['log_file'] == 1) {
				$query_history = " insert into sellingpricehistory_history(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid, selling_date, selling_operator_id, selling_schema, selling_status)
					values('$username',$item_id,'I'," . GetSQLValueString($Item_SellingPrice1, 'double', $connection) . "," . GetSQLValueString($sellingprice1, 'double', $connection) . ",now(),'$currency_code',$sameid, now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";
				$result_history = mysqli_query($connection_history, $query_history);
			}
		}
		/*	
if( $Item_SellingPrice1Base1!=$sellingprice1base1) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice1Base1',".GetSQLValueString($Item_SellingPrice1Base1, 'double',$connection).",".GetSQLValueString($sellingprice1base1, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}
if( $Item_SellingPrice1Base2!=$sellingprice1base2) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice1Base2',".GetSQLValueString($Item_SellingPrice1Base2, 'double',$connection).",".GetSQLValueString($sellingprice1base2, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}*/
		if ($Item_SellingPrice2 != $sellingprice2) {
			$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'II'," . GetSQLValueString($Item_SellingPrice2, 'double', $connection) . "," . GetSQLValueString($sellingprice2, 'double', $connection) . ",now(),'$currency_code',$sameid)";
			$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
			if ($config['log_file'] == 1) {
				$query_history = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid, selling_date, selling_operator_id, selling_schema, selling_status)
					values('$username',$item_id,'II'," . GetSQLValueString($Item_SellingPrice2, 'double', $connection) . "," . GetSQLValueString($sellingprice2, 'double', $connection) . ",now(),'$currency_code',$sameid, now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I)";
				$result_history = mysqli_query($connection_history, $query_history);
			}
		}
		/*
if( $Item_SellingPrice2Base1!=$sellingprice2base1) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice2Base1',".GetSQLValueString($Item_SellingPrice2Base1, 'double',$connection).",".GetSQLValueString($sellingprice2base1, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}
if( $Item_SellingPrice2Base2!=$sellingprice2base2) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice2Base2',".GetSQLValueString($Item_SellingPrice2Base2, 'double',$connection).",".GetSQLValueString($sellingprice2base2, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}*/
		if ($Item_SellingPrice3 != $sellingprice3) {
			$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'III'," . GetSQLValueString($Item_SellingPrice3, 'double', $connection) . "," . GetSQLValueString($sellingprice3, 'double', $connection) . ",now(),'$currency_code',$sameid)";
			$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
			if ($config['log_file'] == 1) {
				$query_history = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid, selling_date, selling_operator_id, selling_schema, selling_status)
					values('$username',$item_id,'III'," . GetSQLValueString($Item_SellingPrice3, 'double', $connection) . "," . GetSQLValueString($sellingprice3, 'double', $connection) . ",now(),'$currency_code',$sameid, now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";
				$result_history = mysqli_query($connection_history, $query_history);
			}
		}/*
if( $Item_SellingPrice3Base1!=$sellingprice3base1) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice3Base1',".GetSQLValueString($Item_SellingPrice3Base1, 'double',$connection).",".GetSQLValueString($sellingprice3base1, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}
if( $Item_SellingPrice3Base2!=$sellingprice3base2) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice3Base2',".GetSQLValueString($Item_SellingPrice3Base2, 'double',$connection).",".GetSQLValueString($sellingprice3base2, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}*/
		if ($Item_SellingPrice4 != $sellingprice4) {
			$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'IV'," . GetSQLValueString($Item_SellingPrice4, 'double', $connection) . "," . GetSQLValueString($sellingprice4, 'double', $connection) . ",now(),'$currency_code',$sameid)";
			$result = mysqli_query($connection, $query) or die(mysqli_error($connection));

			if ($config['log_file'] == 1) {
				$query_history = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid, selling_date, selling_operator_id, selling_schema, selling_status)
					values('$username',$item_id,'IV'," . GetSQLValueString($Item_SellingPrice4, 'double', $connection) . "," . GetSQLValueString($sellingprice4, 'double', $connection) . ",now(),'$currency_code',$sameid, now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";
				$result_history = mysqli_query($connection_history, $query_history);
			}
		}/*
if( $Item_SellingPrice4Base1!=$sellingprice4base1) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice4Base1',".GetSQLValueString($Item_SellingPrice4Base1, 'double',$connection).",".GetSQLValueString($sellingprice4base1, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}
if( $Item_SellingPrice4Base2!=$sellingprice4base2) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice4Base2',".GetSQLValueString($Item_SellingPrice4Base2, 'double',$connection).",".GetSQLValueString($sellingprice4base2, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}*/
		if ($Item_SellingPrice5 != $sellingprice5) {
			$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'V'," . GetSQLValueString($Item_SellingPrice5, 'double', $connection) . "," . GetSQLValueString($sellingprice5, 'double', $connection) . ",now(),'$currency_code',$sameid)";
			$result = mysqli_query($connection, $query) or die(mysqli_error($connection));

			if ($config['log_file'] == 1) {
				$query_history = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid, selling_date, selling_operator_id, selling_schema, selling_status)
					values('$username',$item_id,'V'," . GetSQLValueString($Item_SellingPrice5, 'double', $connection) . "," . GetSQLValueString($sellingprice5, 'double', $connection) . ",now(),'$currency_code',$sameid, now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";
				$result_history = mysqli_query($connection_history, $query_history);
			}
		}/*
if( $Item_SellingPrice5Base1!=$sellingprice5base1) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice5Base1',".GetSQLValueString($Item_SellingPrice5Base1, 'double',$connection).",".GetSQLValueString($sellingprice5base1, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}
if( $Item_SellingPrice5Base2!=$sellingprice5base2) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice5Base2',".GetSQLValueString($Item_SellingPrice5Base2, 'double',$connection).",".GetSQLValueString($sellingprice5base2, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}*/
		if ($Item_SellingPrice6 != $sellingprice6) {
			$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'VI'," . GetSQLValueString($Item_SellingPrice6, 'double', $connection) . "," . GetSQLValueString($sellingprice6, 'double', $connection) . ",now(),'$currency_code',$sameid)";
			$result = mysqli_query($connection, $query) or die(mysqli_error($connection));

			if ($config['log_file'] == 1) {
				$query_history = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid, selling_date, selling_operator_id, selling_schema, selling_status)
					values('$username',$item_id,'VI'," . GetSQLValueString($Item_SellingPrice6, 'double', $connection) . "," . GetSQLValueString($sellingprice6, 'double', $connection) . ",now(),'$currency_code',$sameid, now(), '" . $username . "', '" . $_SESSION['dbName'] . "', 'I')";
				$result_history = mysqli_query($connection_history, $query_history);
			}
		}/*
if( $Item_SellingPrice6Base1!=$sellingprice6base1) 
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice6Base1',".GetSQLValueString($Item_SellingPrice6Base1, 'double',$connection).",".GetSQLValueString($sellingprice6base1, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}
if( $Item_SellingPrice6Base2!=$sellingprice6base2)
{
	$query = " insert into sellingpricehistory(username, item_id, fieldname, value_before,value_after, datemodified, currency_code,groupid)
					values('$username',$item_id,'Item_SellingPrice6Base2',".GetSQLValueString($Item_SellingPrice6Base2, 'double',$connection).",".GetSQLValueString($sellingprice6base2, 'double',$connection).",now(),'$currency_code',$sameid)";
	$result=mysqli_query($connection,$query, $connection) or die( mysqli_error($connection));
	}*/
	}


	//echo $query;						
}

function Get_AutoItemCode($subgroup_code, $group_code, $category_code, $remaininglength, $connection)
{

	$query_setup = " select fieldorder,name from (
				Select category_order fieldorder,'categories' as Name from setup
				union
				Select group_order,'grouping'  from setup
				union
				Select subgroup_order, 'subgroup' from setup
				) q1 order by q1.fieldorder asc";
	//echo $query_setup;exit;
	$resultcode = mysqli_query($connection, $query_setup) or die(mysqli_error($connection));
	while ($rowsetuptcode = mysqli_fetch_array($resultcode)) {
		extract($rowsetuptcode);

		if ($name == 'subgroup'  and $subgroup_code != 'null') {
			$q = " select substr(if(subgroup_length>0," . $subgroup_code . ",''),1,subgroup_length) from subgroup where subgroup_code = " . $subgroup_code . " ";
			//echo $q."<br>";
			$resultdt = mysqli_query($connection, $q) or die(mysqli_error($connection));
			$rowdt = mysqli_fetch_array($resultdt);
			$fromsubgroup = $rowdt[0];
			if ($item_code == '')
				$item_code = $fromsubgroup;
			else
				$item_code = $item_code . "-" . $fromsubgroup;
		}

		if ($name == 'grouping' and $group_code != 'null') {
			$q = " select substr(if(group_length>0," . $group_code . ",''),1,group_length) from grouping where group_code = " . $group_code . " ";
			//echo $q."<br>";
			$resultdt = mysqli_query($connection, $q) or die(mysqli_error($connection));
			$rowdt1 = mysqli_fetch_array($resultdt);
			$fromgroup = $rowdt1[0];
			if ($item_code == '')
				$item_code = $fromgroup;
			else
				$item_code = $item_code . "-" . $fromgroup;
		}

		if ($name == 'categories' and  $category_code != 'null') {
			$q = " select substr(if(category_length>0," . $category_code . ",''),1,category_length) from category where category_code = " . $category_code . " ";
			//echo $q."<br>";
			$resultdt = mysqli_query($connection, $q) or die(mysqli_error($connection));
			$rowdt1 = mysqli_fetch_array($resultdt);
			$fromcategory = $rowdt1[0];
			if ($item_code == '')
				$item_code = $fromcategory;
			else
				$item_code = $item_code . "-" . $fromcategory;
		}
	}
	$q = "Select concat('" . $item_code . "','-',LPAD(ifnull(max(replace(item_code , '" . $item_code . "-','')),1) + 1 , $remaininglength, '0')) from items where item_code like '" . $item_code . "%'";
	//echo $q;
	//exit;
	$resultdt = mysqli_query($connection, $q) or die(mysqli_error($connection));
	$rowdt1 = mysqli_fetch_array($resultdt);


	return $rowdt1[0];
}
function strformat($str)
{
	if ($str == '') $str = "NULL";
	else $str = "'" . trim($str)/* preg_replace("'", "\'", trim($str)) */ . "'";
	return $str;
}