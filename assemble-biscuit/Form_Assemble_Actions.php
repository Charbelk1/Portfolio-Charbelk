<?php

session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if ($_SESSION['dbName'] == "") {
	header("location:../index.php");
	exit;
}  

include("config.inc.php");
include("Functions_Purchase.php");
include("Functions_UserAccess.php");

set_time_limit(0);

$txtItemCode = $_POST['txtItemCode'];
if ($txtItemCode == "") {
	$txtItemCode = $_GET['txtItemCode'];
}
$txtItemCode = trim(strtoupper($txtItemCode));

$lstWarehouse = $_POST['lstWarehouse'];
if ($lstWarehouse == "") {
	$lstWarehouse = $_GET['lstWarehouse'];
}
$lstWarehouse = trim(strtoupper($lstWarehouse));

$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");

if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
	mysqli_query($connection, "SET NAMES 'utf8'");
	mysqli_query($connection, 'SET CHARACTER SET utf8');
	mysqli_set_charset($connection, 'utf8');
}

$PRODDIV = proddiv_boot($connection, array('production' => array('txtPrdId', 'SPrdId', 'PPrdId', 'PrdId'), 'jobcard' => array('productionjobcard_id')), function ($m) { prod_deny(prod_mode(), $m, prod_redirect_req()); });

// FG / SF gate: permission of the form that owns this document + item class restriction.
// Authoritative server-side check; the page is not trusted. Exits with a message when refused.
$PRODMODE = prod_gate($connection);
if (isset($_REQUEST['mode']) && $_REQUEST['mode'] === 'post' && !prod_can_post($connection, $PRODMODE))
	prod_deny($PRODMODE, 'Posting a Semi Production requires Production Inspection approval permission.', true);
$PRODHOME = prod_home($PRODMODE);
$PRODDENY = function ($m) use ($PRODMODE) { prod_deny($PRODMODE, $m, prod_redirect_req()); };
proddiv_batch_guard($connection, array('semibatch_no', 'txtPrdBatchNo', 'PPrdBatchNo'), $PRODDENY);
$sbReq = '';
$sbRefused = false;

// Packing of a semi batch, asked by the page while the user picks the batch, the finished item and the quantity: what the grid will hold,
// and for a saved draft which of its lines would be replaced. Nothing is written here.
if (isset($_REQUEST['mode']) && $_REQUEST['mode'] === 'packplan') {
	header('Content-type: application/json; charset=utf-8');
	if ($PRODMODE === 'SEMI') { echo json_encode(array('ok' => false, 'error' => 'Not available in Semi Production.')); exit; }
	$ppDate = isset($_REQUEST['txtDate']) && trim((string)$_REQUEST['txtDate']) !== '' ? insertMySQLDate(trim((string)$_REQUEST['txtDate'])) : date('Y-m-d');
	echo json_encode(asm_pack_state($connection, isset($_REQUEST['txtPrdId']) ? (float)$_REQUEST['txtPrdId'] : 0,
		isset($_REQUEST['semibatch_no']) ? substr(trim((string)$_REQUEST['semibatch_no']), 0, 40) : '',
		isset($_REQUEST['txtItemCodeFG']) ? trim((string)$_REQUEST['txtItemCodeFG']) : '',
		isset($_REQUEST['txtPrdQty']) ? trim((string)$_REQUEST['txtPrdQty']) : '', $ppDate,
		isset($_REQUEST['semibatch_sfqty']) ? trim((string)$_REQUEST['semibatch_sfqty']) : '', !empty($_REQUEST['semibatch_namecheck'])));
	exit;
}

$PRODQS   = 'prodmode=' . $PRODMODE;

// $querylog = "select ifNull(Login_negativeQty,0) As Login_negativeQty, ifNull(login_belongstogrp,0) As FI_BelongsToGrp from " . $_SESSION['dbLabel'] . ".login where user_account='" . $_SESSION['useraccount'] . "' and Upper(Login_Schema) = Upper('" . $_SESSION['dbName'] . "') ";
// $resultlog = mysqli_query($connection, $querylog) or die(mysqli_error($connection));
// while ($rows = mysqli_fetch_array($resultlog)) {
// 	extract($rows);
// }

$query_login = "select access_code as user_account, ifnull(access_belongstogrp,0) as FI_BelongsToGrp
			  from " . $_SESSION['dbLabel'] . ".access 
			  where access_code='" . $_SESSION['useraccount'] . "' and access_id='" . $_SESSION['accessid'] . "' ";
$resultlogin = mysqli_query($connection, $query_login) or die(mysqli_error($connection));
while ($rows = mysqli_fetch_array($resultlogin)) {
	extract($rows);
}
$Login_negativeQty = getConditionsvalue('Login_negativeQty', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

//Read From Setup Table							
// $querysetup = " select DecimalBase, DecimalBase1, DecimalBase2, base1, base2, grid_color1, grid_color2 from setup ";
// $resultsetup = mysqli_query($connection, $querysetup) or die(mysqli_error($connection));
// while ($rowsetup = mysqli_fetch_array($resultsetup)) {
// 	extract($rowsetup);
// }
$DecimalBase =  getSmodulevalue('DecimalBase', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase1 =  getSmodulevalue('DecimalBase1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase2 =  getSmodulevalue('DecimalBase2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$base1 =  getSmodulevalue('base1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$base2 =  getSmodulevalue('base2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

$querySalesSetup = "Select ifnull(SubItem_Production,0) as SubItem_Production,ifnull(show_discountAmount,0) as show_discountAmount From SorderSetup";
$resultSalesSetup = mysqli_query($connection, $querySalesSetup) or die(mysqli_error($connection));
while ($rowSalesSetup = mysqli_fetch_array($resultSalesSetup)) {
	extract($rowSalesSetup);
}


//Read From Module Table
/*$querymodule = " Select ifNull(Module_NegativeQuantity,0) As Module_NegativeQuantity, ifNull(Module_rawmaterial,0) As Module_RawMaterial, " .
	" ifNull(Module_PostToJournal,0) As Module_PostToJournal, ifNull(Module_DirectStockPD,0) As Module_DirectStockPD, " .
	" ifNull(Module_ReferenceByCostcenter,0) As Module_ReferenceByCostcenter, ifNull(Module_ReferenceByProject,0) As Module_ReferenceByProject, " .
	" ifNull(Module_ProjectDt,0) As Module_ProjectDt, ifNull(Module_CostCenterDt,0) As Module_CostCenterDt, " .
	" ifNull(Module_SerialNo,0) As Module_SerialNo, ifNull(Module_ExpireDate,0) As Module_ExpireDate, ifNull(Module_Sorderproduction,0) As Module_Sorderproduction, " .
	" ifnull(Module_ReferenceByBelongsToGroup,0) as Module_ReferenceByBelongsToGroup " .
	" From Module";
$resultmodule = mysqli_query($connection, $querymodule) or die(mysqli_error($connection));
while ($rowmodule = mysqli_fetch_array($resultmodule)) {
	extract($rowmodule);
}*/

$Module_NegativeQuantity = getCompanyConditionsvalue('Module_NegativeQuantity', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_RawMaterial = getCompanyConditionsvalue('Module_rawmaterial', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_PostToJournal = getCompanyConditionsvalue('Module_PostToJournal', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_DirectStockPD = getCompanyConditionsvalue('Module_DirectStockPD', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ReferenceByCostcenter = getCompanyConditionsvalue('Module_ReferenceByCostcenter', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ReferenceByProject = getCompanyConditionsvalue('Module_ReferenceByProject', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ProjectDt = getCompanyConditionsvalue('Module_ProjectDt', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_CostCenterDt = getCompanyConditionsvalue('Module_CostCenterDt', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_SerialNo = getCompanyConditionsvalue('Module_SerialNo', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ExpireDate = getCompanyConditionsvalue('Module_ExpireDate', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_Sorderproduction = getCompanyConditionsvalue('Module_Sorderproduction', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_BiscuitPacking = getCompanyConditionsvalue('Module_BiscuitPacking', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

//Read From ProductionSetup Table
$queryProductionSetup = "Select ifNull(DisableIdeal,0) As DisableIdeal, ifNull(Actual_Zero,0) As Actual_Zero,ifNull(ShowAdditions,0) as ShowAdditions, ifNull(Production_extraInfo,0) As Production_extraInfo,
					   ifnull(showNonStockItem,0) as showNonStockItem, waste_warehouseCode From ProductionSetup";
$resultProductionSetup = mysqli_query($connection, $queryProductionSetup) or die(mysqli_error($connection));
while ($rowProductionSetup = mysqli_fetch_array($resultProductionSetup)) {
	extract($rowProductionSetup);
}




$Sequence_ByCostcent  = getCompanyConditionsvalue('Sequence_ByCostcent', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Sequence_ByProject =  getCompanyConditionsvalue('Sequence_ByProject', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);


$Module_ReferenceByBelongsToGroup  = getCompanyConditionsvalue('Module_ReferenceByBelongsToGroup', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ReferenceByProject =  getCompanyConditionsvalue('Module_ReferenceByProject', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ReferenceByCostcenter =  getCompanyConditionsvalue('Module_ReferenceByCostcenter', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);


$accesscycle_id = 0;
$getaccessform_id = "Select menutitle_id from " . $_SESSION['dbLabel'] . ".accessforms where upper(accessform_name)=upper('Production') and upper(accessform_defaulttype)='DEFAULT'";
$resultaccessform_id = mysqli_query($connection, $getaccessform_id) or die(mysqli_error($connection));
$rowaccessform_id = mysqli_fetch_array($resultaccessform_id);
if ($rowaccessform_id) {
	$menutitle_id = $rowaccessform_id['menutitle_id'];
	$getaccesscycle_id = "Select accesscycle_id from " . $_SESSION['dbLabel'] . ".accesscycle where menutitle_id = $menutitle_id and upper(concat(accessschema_name, '_', diryear)) = upper('" . $_SESSION['dbName'] . "')";
	$resultaccesscycle_id = mysqli_query($connection, $getaccesscycle_id) or die(mysqli_error($connection));
	$rowaccesscycle_id = mysqli_fetch_array($resultaccesscycle_id);
	if ($rowaccesscycle_id) $accesscycle_id = $rowaccesscycle_id['accesscycle_id'];
}
$queryLoginStk = "select ifnull(costcent_code,'') costCentCodeStk,strictcostcent strictcostcentStk from " . $config['dbName_log'] . ".loginstk where user_account = '" . $_SESSION['useraccount'] . "'";
$resultStk = mysqli_query($connection, $queryLoginStk) or die(mysqli_error($connection));
$rowsStk = mysqli_fetch_assoc($resultStk);
extract($rowsStk);


/*
print <<<HERE
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<link rel="stylesheet" href="default.css" type="text/css" />
<script type="text/javascript" language="javascript">


</script>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />

</head>
<body>
<form name='insertproduction' method=''>
<input type='text' name='mode' value='$mode'>
<input type='text' name='mainmode' value='$mainmode'>
<input type='text' name='SPrdId' value='$SPrdId'>
<input type='text' name='SPrdDtId' value='$SPrdDtId'>
<input type='text' name='SSelectdId' value='$SSelectdId'>
HERE;
*/
$message = '';

if ($actionmode == 'updateProduction') {
	$PrdId = $_GET['PrdId'];
	$proExpiryDate = $_GET['proExpiryDate'];
	$ndate = explode('/', $proExpiryDate);
	$proExpiryDate = $ndate[2] . "-" . $ndate[1] . "-" . $ndate[0];

	$query = "update Production set Production_ExpireDate = '$proExpiryDate' where Production_id = '$PrdId' ";
	$result = mysqli_query($connection, $query);
	$message = mysqli_error($connection);
	if ($$message == '') {
		$message = "Expiry Date is Updated!";
	}

	echo "[BRK]";
	echo $message;
	exit;
}

// =====================================================================================================
// Module_BiscuitPacking - features ported from the PHP5 build (mysql_* -> mysqli_*).
// Every block below is guarded by $Module_BiscuitPacking == 1, so with the module off nothing changes.
// =====================================================================================================
$biscuitFromReport = 0;
if ($Module_BiscuitPacking == 1) {
	$bpR  = function ($k, $d = '') { return isset($_REQUEST[$k]) ? $_REQUEST[$k] : $d; };
	$bpE  = function ($v) use ($connection) { return mysqli_real_escape_string($connection, (string)$v); };
	$bpId = function ($v) { return preg_match('/^\d+$/', trim((string)$v)) ? trim((string)$v) : '0'; };
	$bpIdList = function ($v) {
		$o = array();
		foreach (explode(',', (string)$v) as $p) { $p = trim($p); if (preg_match('/^\d+$/', $p)) $o[] = $p; }
		return implode(',', $o);
	};
	$bpNum = function ($v) { $v = trim((string)$v); return is_numeric($v) ? $v : 'NULL'; };
	$bpDec = (int)$DecimalBase;
	$bpPrd = $bpId($bpR('SPrdId', isset($SPrdId) ? $SPrdId : ''));
	// FinishedGoods_Confirm notification to every user allowed to see it
	$bpNotify = function ($ids) use ($connection, $bpE) {
		$acc = array();
		$r = mysqli_query($connection, "SELECT distinct user_code, ifnull(nbrofdays,0), ifnull(view_access,0) FROM " . $_SESSION['dbLabel'] . ".notification_access where notification_name='FinishedGoods_Confirm' and ifnull(view_access,0) = 1");
		while ($r && ($w = mysqli_fetch_array($r))) $acc[] = $w;
		foreach ($ids as $id)
			foreach ($acc as $w)
				mysqli_query($connection, "call sendNotification('FinishedGoods_Confirm', '" . $bpE($w[0]) . "', " . (int)$w[1] . ", " . (int)$w[2] . ", $id, '" . $bpE($_SESSION['useraccount']) . "')");
	};
	$bpConfirmUrl = function ($extra = '') use ($bpR) {
		return "form_FinishedGoodsConfirmation.php?fromdate=" . urlencode($bpR('txtFromDate')) . "&todate=" . urlencode($bpR('txtToDate')) .
			"&search_PO=" . urlencode($bpR('search_PO')) . "&groupBy=" . urlencode($bpR('groupBy')) . $extra;
	};

	if ($mode == 'updateStatusConfirm') {
		$st = (int)$bpR('vshipingStat');
		$sa = $bpId($bpR('SSaId'));
		mysqli_query($connection, "update production set production_Confirmed=$st, production_ConfirmedBy='" . $bpE($_SESSION['useraccount']) . "' where production_id=$sa") or die(mysqli_error($connection));
		if ($st == 1 && $sa != '0') $bpNotify(array($sa));
		header("Location:" . $bpConfirmUrl());
		exit;
	}
	if ($mode == 'confirmSelected') {
		$ids = array();
		foreach (explode(',', (string)$bpR('selectedIds')) as $id) {
			$id = preg_replace('/[^0-9]/', '', $id);
			if ($id != '') $ids[] = $id;
		}
		$pending = array();
		if (count($ids) > 0) {
			$r = mysqli_query($connection, "select production_id from production where production_id in (" . implode(',', $ids) . ") and ifNull(production_Confirmed,0) = 0") or die(mysqli_error($connection));
			while ($w = mysqli_fetch_array($r)) $pending[] = $w[0];
		}
		if (count($pending) > 0) {
			mysqli_query($connection, "update production set production_Confirmed = 1, production_ConfirmedBy = '" . $bpE($_SESSION['useraccount']) . "' where production_id in (" . implode(',', $pending) . ")") or die(mysqli_error($connection));
			$bpNotify($pending);
		}
		header("Location:" . $bpConfirmUrl("&message=" . urlencode(count($pending) . " record(s) confirmed")));
		exit;
	}
	if ($mode == 'getUnit2Info') {
		$r = mysqli_query($connection, "select Item_UnitPurchaseDesc, Item_Unit from items where item_code = '" . $bpE($bpR('item_code')) . "'");
		$w = $r ? mysqli_fetch_row($r) : array('', '');
		echo "[BRK]" . $w[0] . "[BRK]" . $w[1];
		exit;
	}
	if ($mode == 'consumption' && $bpId($bpR('txtPrdId')) != '0') {
		$pid = $bpId($bpR('txtPrdId'));
		mysqli_query($connection, "update temp_Production set Production_Energy=" . $bpNum($bpR('txtEnergy')) . ", Production_Rework=" . $bpNum($bpR('txtRework')) .
			", Production_Variance=" . $bpNum($bpR('txtVariance')) . ", Production_Labor=" . $bpNum($bpR('txtLabor')) . " where Production_id=$pid") or die(mysqli_error($connection));
		header("Location:./Form_Consumption.php?txtPrdId=" . $pid . "&FormType=" . urlencode($bpR('FormType')) . "&actionmode=done");
		exit;
	}
	if ($mode == 'submitattribute') {
		$dt = $bpId($bpR('dtid'));
		$code = $bpE($bpR('attr_code1'));
		$val = $bpE($bpR('subattrcode'));
		$par = ((int)$bpR('parent') == 1);
		$r = mysqli_query($connection, "select 1 from temp_assembleattributes where Assembledt_id=$dt and itemParam_code='$code'");
		if ($r && mysqli_num_rows($r) > 0)
			$qa = "update temp_assembleattributes set AssembleAttr_value='$val'" . ($par ? ", assemble_parent=1" : "") . " where Assembledt_id=$dt and itemParam_code='$code'";
		else if ($par)
			$qa = "insert into temp_assembleattributes (Assembledt_id,itemParam_code,AssembleAttr_value,assemble_parent) values ($dt,'$code','$val',1)";
		else
			$qa = "insert into temp_assembleattributes (Assembledt_id,itemParam_code,AssembleAttr_value) values ($dt,'$code','$val')";
		mysqli_query($connection, $qa);
		header("Location: ./SetAttribute.php?dtid=" . $dt . "&message=" . urlencode(mysqli_error($connection)) . "&Trans=" . urlencode($bpR('trans')) . "&attr=" . urlencode($bpR('attr')) . "&itemCode=" . urlencode($bpR('itemCode')));
		exit;
	}
	if ($mode == 'deleteattribute') {
		mysqli_query($connection, "delete from temp_assembleattributes where AssembleAtt_id=" . $bpId($bpR('atid')));
		header("Location: ./SetAttribute.php?dtid=" . $bpId($bpR('dtid')) . "&message=" . urlencode(mysqli_error($connection)) . "&attr=" . urlencode($bpR('attr')));
		exit;
	}
	if ($mode == 'calculateQty22' || $mode == 'calculateQty2') {
		$qty = (float)$bpR('txtPrdQty');
		$r = mysqli_query($connection, "select item_unit, Item_unitsalesdesc from temp_production inner join items on items.item_code = temp_production.item_code where production_id = $bpPrd");
		$w = $r ? mysqli_fetch_row($r) : array(1, '');
		$unit = ($w[0] == '' ? 1 : (float)$w[0]);
		$calc = function ($q, $tot2) use ($w, $unit) {
			if ($tot2 == 0) return 0;
			return ($w[1] == 'KG') ? ($q / $tot2) * 100 : ($q / $tot2) * 100 * $unit;
		};
		if ($mode == 'calculateQty22') {
			$tot2 = $bpR('totqty2') == '' ? 1 : (float)$bpR('totqty2');
			echo "[BRK]" . round($calc($qty, $tot2), $bpDec);
			exit;
		}
		$u2val = (float)$bpR('itemunit2val');
		$dtq = (float)$bpR('prddtquantity');
		$u2qty = $u2val * $dtq;
		$ri = mysqli_query($connection, "select 1 from items where item_code = '" . $bpE($bpR('itemcode')) . "' and items.group_code <> 'FG-Overhead'");
		$isItem = ($ri && mysqli_num_rows($ri) > 0);
		$rt = mysqli_query($connection, "select sum(ifnull(productiondt_ItemUnit2Qty,0)) from temp_productiondt inner join items on items.item_Code=temp_productiondt.item_Code " .
			"where production_id=$bpPrd and productiondt_id != " . $bpId($bpR('SPrdDtId')) . " and items.group_code <> 'FG-Overhead'");
		$wt = $rt ? mysqli_fetch_row($rt) : array(0);
		$tot2 = (float)$wt[0];
		if ($isItem) $tot2 += $u2qty;
		echo "[BRK]" . round($tot2, $bpDec) . "[BRK]" . round($qty != 0 ? $calc($qty, $tot2) : 0, $bpDec);
		exit;
	}
	if ($mode == 'changeCost' && $bpPrd != '0') {
		$r = mysqli_query($connection, "Select currency_code, production_date from temp_production where production_id = $bpPrd");
		$rowP = mysqli_fetch_array($r);
		$bpCur = $rowP[0];
		$bpDate = $rowP[1];
		$bpSM = $bpIdList($bpR('txtSMId'));
		$directcost = 0;
		if ($bpSM != '' && function_exists('getDirectCostFinishGood')) {
			$rs = mysqli_query($connection, "Select max(date_format(Scmixer_Date,'%Y-%m-%d')) FROM Scmixer WHERE Scmixer_id in ($bpSM)");
			$ws = $rs ? mysqli_fetch_row($rs) : array('');
			$directcost = getDirectCostFinishGood($bpSM, $ws[0], $connection, $bpCur, trim($bpR('txtItemCodeFG')));
		}
		if ($directcost == '') $directcost = 0;
		$dc1 = ConvertCurrency($bpCur, $base1, $bpDate, $directcost, $connection);
		$dc2 = ConvertCurrency($bpCur, $base2, $bpDate, $directcost, $connection);
		if ($dc1 == '') $dc1 = 0;
		if ($dc2 == '') $dc2 = 0;
		mysqli_query($connection, "Update temp_production set production_directCost = $directcost, production_directCostBase1 = $dc1, production_directCostBase2 = $dc2 where production_id = $bpPrd");
		header("Location: ./" . $PRODHOME . "?actionmode=submitrecord&mainaction=" . urlencode($mainmode) . "&txtPrdId=" . $bpPrd . "&message=" . urlencode(mysqli_error($connection)));
		exit;
	}
	// Edit a posted production straight from a report: same copy-to-temp as "search", then open it for edit
	if ($mainmode == 'EditProductionFromReport' && $bpPrd != '0') {
		$mainmode = 'search';
		$SPrdId = $bpPrd;
		$biscuitFromReport = 1;
	}
}

if ($mode == 'CheckQtyExists') {
	$vItemCode 		= $_GET['vItemCode'];
	$vWarehouseCode = $_GET['vWarehouseCode'];
	$vDate 			= $_GET['vDate'];
	$data = substr($vDate, 6, 4) . substr($vDate, 3, 2) . substr($vDate, 0, 2);
	$vDate = substr($data, 0, 4) . "-" . substr($data, 4, 2) . "-" . substr($data, 6, 2) . " " . strftime("%H") . ":" . strftime("%M") . ":" . strftime("%S");

	$QtyExists = 0;
	if ($Prdt_id == '') $Prdt_id = 0;

	if ($vItemCode != '') {
		$query = "select ifnull(Item_Pack,0) from items where item_code = '$vItemCode' ";
		$res = mysqli_query($connection, $query);
		$rw = mysqli_fetch_row($res);
		$Item_Pack = $rw[0];
		if ($Item_Pack == 1) {
			$min_sorder_qty = 0;
			$min_available_qty = 9999999999;
			$min_exists_qty = 9999999999;
			$available_qty = 0;
			$exist_qty = 0;

			$queryPack = "SELECT Item_CodePackDt, PackDt_Quantity FROM packdt WHERE Item_Code = '" . $vItemCode . "' And ifNull(PackDt_CostPercentage,0) != 0 ";
			$resultPack = mysqli_query($connection, $queryPack);

			while ($cur = mysqli_fetch_row($resultPack)) {
				if ($strictcostcentStk == '1') {
					$Qry_QtyExists = " SELECT ifnull(QtyExistsPerCostCent('" . $cur[0] . "', '" . $vWarehouseCode . "', '" . $vDate . "', $Prdt_id, 'PD', '', '','" . $costCentCodeStk . "'),0) As QtyExists ";
				} else {
					$Qry_QtyExists = " SELECT ifnull(QtyExists('" . $cur[0] . "', '" . $vWarehouseCode . "', '" . $vDate . "', $Prdt_id, 'PD', '', ''),0) As QtyExists ";
				}

				$resultex = mysqli_query($connection, $Qry_QtyExists);
				$sub_result3 = mysqli_fetch_row($resultex);

				$exist_qty = ($sub_result3[0] / $cur[1]);
				if ($exist_qty < $min_exists_qty && $exist_qty != 0) {
					$min_exists_qty = $exist_qty;
				}
			}
			$min_exists_qty = floor($min_exists_qty);
		} else {
			if ($strictcostcentStk == '1') {
				$Qry_QtyExists = " SELECT ifnull(QtyExistsPerCostCent('" . $vItemCode . "', '" . $vWarehouseCode . "', '" . $vDate . "', $Prdt_id, 'PD', '', '','" . $costCentCodeStk . "'),0) As QtyExists ";
			} else {
				$Qry_QtyExists = " SELECT ifnull(QtyExists('" . $vItemCode . "', '" . $vWarehouseCode . "', '" . $vDate . "', $Prdt_id, 'PD', '', ''),0) As QtyExists ";
			}

			echo $Qry_QtyExists;
			$resultex = mysqli_query($connection, $Qry_QtyExists);
			$rex = mysqli_fetch_row($resultex);
			$min_exists_qty = $rex[0];
		}
	}
	if ($min_exists_qty != '') $QtyExists = $min_exists_qty;
	if ($Module_BiscuitPacking == 1 && $vItemCode != '') {
		// old rule: an FG-Overhead item has no stock
		$bpG = mysqli_query($connection, "select ifnull(Group_code,'') from items where item_code = '" . mysqli_real_escape_string($connection, $vItemCode) . "'");
		$bpGw = $bpG ? mysqli_fetch_row($bpG) : null;
		if ($bpGw && strtoupper($bpGw[0]) == 'FG-OVERHEAD') $QtyExists = 0;
	}
	echo "[BRK]";
	echo $QtyExists;
	exit;
}
if ($mode == 'CheckExtraInfo' && $SPrdId != '') {
	$query = "select item_Shade, production_shadeAct, item_Strength , production_strengthAct, production_prevBatchno , production_referenceStd ,
		production_viscosityDirect, production_viscosityReduced, packingdt_amountStrd, packingdt_nbrStrd , packingdt_amountAct,
		packingdt_nbrAct, item_reducer, Item_UnitSalesDesc, item_retarder, item_ViscosityDirect,item_ViscosityReduced,production_gloss,production_Adhesion,item_gloss,item_Adhesion,
		production_Alkali,production_scuff,item_Alkali,item_scuff,packingdt_amountAct2,packingdt_nbrAct2 from temp_production
		left join items on items.item_code = temp_production.item_code
		where Production_id=$SPrdId"; //echo $query;
	$res = mysqli_query($connection, $query);
	$rows = mysqli_fetch_row($res);

	$txtprodshadestrd = $rows[0];
	$txtprodshadeact = $rows[1];
	$txtprodstrengthstrd = $rows[2];
	$txtprodstrengthact = $rows[3];
	$txtproduction_prevBatchno = $rows[4];
	$txtproduction_referenceStd = $rows[5];

	$txtproduction_viscosityDirect = $rows[6];
	$txtproduction_viscosityReduced = $rows[7];

	$txtproduction_gloss = $rows[17];
	$txtproduction_Adhesion = $rows[18];

	$txtpackingdt_amountStrd = $rows[8];
	$txtpackingdt_nbrStrd = $rows[9];

	$txtpackingdt_amountAct = $rows[10];
	$txtpackingdt_nbrAct = $rows[11];

	$txtReducer = $rows[12];
	$txtRetarder = $rows[14];

	$txtitem_ViscosityDirect = $rows[15];
	$txtitem_ViscosityReduced = $rows[16];

	$txtitem_gloss = $rows[19];
	$txtitem_Adhesion = $rows[20];

	$txtproduction_Alkali = $rows[21];
	$txtproduction_scuff = $rows[22];

	$txtitem_Alkali = $rows[23];
	$txtitem_scuff = $rows[24];

	$txtpackingdt_amountAct2 = $rows[25];
	$txtpackingdt_nbrAct2 = $rows[26];

	if (($txtprodshadestrd != '' && $txtprodshadeact == '') || ($txtprodstrengthstrd != '' && $txtprodstrengthact == '') || ($txtitem_ViscosityDirect != '' && $txtproduction_viscosityDirect == '')
		|| ($txtitem_ViscosityReduced != '' && $txtproduction_viscosityReduced == '')  || ($txtitem_gloss != '' && $txtproduction_gloss == '') || ($txtitem_Adhesion != '' && $txtproduction_Adhesion == '')
		|| ($txtitem_Alkali != '' && $txtproduction_Alkali == '') || ($txtitem_scuff != '' && $txtproduction_scuff == '') || ($txtitem_scuff != '' && $txtproduction_scuff == '')
	)

		$message = "Please Check Quality Assurance!";
	else $message = "";
	//	exit;
} else if ($mode == 'transferDataFG') {
	$prodActualQty = $_GET['prodActualQty'];

	$ErrorExists = 0;

	$getaccessform_id = "Select menutitle_id from " . $_SESSION['dbLabel'] . ".accessforms where upper(accessform_name)=upper('Transfer') and upper(accessform_defaulttype)='DEFAULT'";
	$resultaccessform_id = mysqli_query($connection, $getaccessform_id) or die(mysqli_error($connection));
	$rowaccessform_id = mysqli_fetch_array($resultaccessform_id);
	if ($rowaccessform_id) {
		$menutitle_id = $rowaccessform_id['menutitle_id'];
		$getaccesscycle_id = "Select accesscycle_id from " . $_SESSION['dbLabel'] . ".accesscycle where menutitle_id = $menutitle_id and upper(concat(accessschema_name, '_', diryear)) = upper('" . $_SESSION['dbName'] . "')";
		$resultaccesscycle_id = mysqli_query($connection, $getaccesscycle_id) or die(mysqli_error($connection));
		$rowaccesscycle_id = mysqli_fetch_array($resultaccesscycle_id);
		$accesscycletr_id = $rowaccesscycle_id['accesscycle_id'];
	}

	//$transferid = get_nextsequence1('', 'transfer_id', '', $connection);
	//$transferref = get_nextsequence1('', 'transfer_reference', '', $connection);
	//$transferdtid = get_nextsequence1('', 'transferdt_id', '', $connection);

	$queryProd = "select ifnull(production_quantity,0), project_code, Costcenter_Code from production where Production_ID = $SPrdId ";
	$resProd = mysqli_query($connection, $queryProd);
	$rowProd = mysqli_fetch_row($resProd);
	$production_quantity = $rowProd[0];
	$project_code = $rowProd[1];
	$Costcenter_Code = $rowProd[2];

	if ($Sequence_ByCostcent == 1) $ProjCostCent = $Costcenter_Code;
	else if ($Sequence_ByProject == 1)  $ProjCostCent = $project_code;
	else $ProjCostCent = '';
	fbegin($connection);
	$transferid = get_nextsequence1("'" . insertMySQLDate($PSaDate) . "'", 'transfer_id', $ProjCostCent, $connection);
	fcommit($connection);

	$transfer_date = date("d/m/Y");
	$transferref = get_nextsequence_belongsToGroup("'" . insertMySQLDate($transfer_date) . "'", 'CashType_Reference', $FI_BelongsToGrp, $connection, '', 'TR', $project_code, $Costcenter_Code, $accesscycletr_id);



	$querydttr = "select ifnull(max(transferdt_id),0) from transferdt where transfer_id = " . $transferid;
	$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
	$rowdttr = mysqli_fetch_row($resdttr);
	$MaxDtId = $rowdttr[0];
	$transferdtid = get_nextsequencedt($MaxDtId, $transferid, 'transfer', 'transfer_dtincr', 'transfer_id', $connection);


	$wasteQty = $production_quantity - $prodActualQty;

	fbegin($connection);
	$query = "insert into transfer(Transfer_reference,Transfer_Id,Transfer_Date, Transfer_Posted, Transfer_Edit, Project_code1, Project_code2, Costcenter_Code,  Transfer_BelongsToGroup, Synchronized,    User_account,
			Transfer_Type) 
			select $transferref,$transferid,now(),0,0,project_code,project_code,costcenter_code,0,0,'" . $_SESSION['useraccount'] . "','Tr' 
			from production Where Production.Production_ID = $SPrdId";

	//echo $query."<br>"; exit;
	$result = mysqli_query($connection, $query);

	if (!$result) {
		frollback($connection);
		$ErrorExists = 1;
		$message = mysqli_error($connection);
	}
	if ($ErrorExists == 0) {
		$querydt = "insert into transferdt ( Transferdt_Id,Transfer_Id, Transfer_Date, Item_code, TransferDt_WarehouseFrom, TransferDt_WarehouseTo, TransferDt_Quantity,
						TransferDt_Price, TransferDt_PriceBase1, TransferDt_PriceBase2, Transfer_Posted, Project_Code1, Project_Code2, Costcent_Code,
						Transferdt_posted) 
					select $transferdtid,$transferid,now(),item_code,warehouse_code,'FG',production_quantity,
					   0,0,0,0,project_code,project_code,costcenter_code,0 from production Where Production.Production_ID = $SPrdId";
		$resultdt = mysqli_query($connection, $querydt) or die(mysqli_error($connection));

		if ($resultdt) {
			fcommit($connection);
		} else {
			frollback($connection);
			$ErrorExists = 1;
			$message = mysqli_error($connection);
		}
	}
	if ($ErrorExists == 0) {
		$query2 = "update production set transfer_id=$transferid Where Production.Production_ID = $SPrdId";
		$result2 = mysqli_query($connection, $query2) or die(mysqli_error($connection));
	}

	if ($ErrorExists == 0 && $waste_warehouseCode != '' && $wasteQty > 0) {

		fbegin($connection);
		$transferid2 = get_nextsequence1("'" . insertMySQLDate($PSaDate) . "'", 'transfer_id', $ProjCostCent, $connection);
		fcommit($connection);

		$transfer_date = date("d/m/Y");
		$transferref2 = get_nextsequence_belongsToGroup("'" . insertMySQLDate($transfer_date) . "'", 'CashType_Reference', $FI_BelongsToGrp, $connection, '', 'TR', $project_code, $Costcenter_Code, $accesscycletr_id);



		$querydttr = "select ifnull(max(transferdt_id),0) from transferdt where transfer_id = " . $transferid;
		$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
		$rowdttr = mysqli_fetch_row($resdttr);
		$MaxDtId = $rowdttr[0];
		$transferdtid2 = get_nextsequencedt($MaxDtId, $transferid, 'transfer', 'transfer_dtincr', 'transfer_id', $connection);

		//	$transferid2 = get_nextsequence1('', 'transfer_id', '', $connection);
		//	$transferref2 = get_nextsequence1('', 'transfer_reference', '', $connection);
		//	$transferdtid2 = get_nextsequence1('', 'transferdt_id', '', $connection);
		fbegin($connection);
		$query = "insert into transfer(Transfer_reference,Transfer_Id,Transfer_Date, Transfer_Posted, Transfer_Edit, Project_code1, Project_code2, Costcenter_Code,  Transfer_BelongsToGroup, 
				Synchronized,User_account,Transfer_Type) 
				select $transferref2,$transferid2,now(),0,0,project_code,project_code,costcenter_code,0,0,'" . $_SESSION['useraccount'] . "','Tr' 
				from production Where Production.Production_ID = $SPrdId";

		//echo $query."<br>"; exit;
		$result = mysqli_query($connection, $query);

		if (!$result) {
			frollback($connection);
			$ErrorExists = 1;
			$message = mysqli_error($connection);
		}
		if ($ErrorExists == 0) {
			$querydt = "insert into transferdt ( Transferdt_Id,Transfer_Id, Transfer_Date, Item_code, TransferDt_WarehouseFrom, TransferDt_WarehouseTo, TransferDt_Quantity,
							TransferDt_Price, TransferDt_PriceBase1, TransferDt_PriceBase2, Transfer_Posted, Project_Code1, Project_Code2, Costcent_Code,
							Transferdt_posted) 
						select $transferdtid2,$transferid2,now(),item_code,'FG', '$waste_warehouseCode', '$wasteQty',
						   0,0,0,0,project_code,project_code,costcenter_code,0 from production Where Production.Production_ID = $SPrdId";
			$resultdt = mysqli_query($connection, $querydt) or die(mysqli_error($connection));
			if ($resultdt) {
				fcommit($connection);
				$query2 = "update production set transfer_id2=$transferid2 Where Production.Production_ID = $SPrdId";
				$result2 = mysqli_query($connection, $query2) or die(mysqli_error($connection));
			} else {
				frollback($connection);
				$ErrorExists = 1;
				$message = mysqli_error($connection);
			}
		}
	}
} else if ($mode == "checkduplicate") {

	$query = " select  1 from Temp_Productiondt where item_code='" . $PItem . "' and Production_id = " . $SSaId;
	$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
	$row = mysqli_fetch_array($result);
	echo $row[0];
	exit;
} else
if ($mode == "submitrecord" || $mode == "loadmaterials" || $mode == "submitrecord-ajax" || $mode == 'loadmaterialsproj') { //Submit Record Mode

	$ErrorExists = 0;
	$InsertAllow = 1;


	if ($mode == "submitrecord" || $mode == "submitrecord-ajax") {
		$vPrdDate         = $PPrdDate;
		$vPrdExpireDate   = $PPrdExpireDate;
		$vPrdBatchNo 	  = $PPrdBatchNo;
		$vPrdItemCode     = $PPrdItemCode;
		$vPrdWhCode       = $PPrdWhCode;
		$vPrdCurr         = $PPrdCurr;
		$vPrdProjectCode  = $PPrdProjectCode;
		$vPrdCostCentCode = $PPrdCostCentCode;
		$vPrdQty          = $PPrdQty;
		$vPrdQtyIdeal     = $PPrdQtyIdeal;
		$vPrdWaste        = $PPrdWaste;
		$vPrdRemark       = $PPrdRemark;
		$vPrdQtyill		  = $txtqtyill;
	} else if ($mode == "loadmaterials" || $mode == 'loadmaterialsproj') {
		$vPrdDate         = $txtDate;
		$vPrdExpireDate   = $txtExpireDate;
		$vPrdBatchNo 	  = $txtPrdBatchNo;
		$vPrdItemCode     = $txtItemCodeFG;
		$vPrdWhCode       = $txtWhCode;
		$vPrdCurr         = $txtCurr;
		$vPrdProjectCode  = $txtProjectCode;
		$vPrdCostCentCode = $txtCostCentCode;
		$vPrdQty          = $txtPrdQty;
		$vPrdQtyIdeal     = $txtPrdQtyIdeal;
		$vPrdWaste        = $txtPrdWaste;
		$vPrdRemark       = $txtRemark;
		$vPrdQtyill		  = $txtqtyill;
	}



	$jobCardId = isset($_POST['productionjobcard_id']) ? (int)$_POST['productionjobcard_id'] : 0;
	$jobCardMaterialQuery = '';
	if ($mode === 'loadmaterials' && $jobCardId > 0) {
		// Validate the saved snapshot before the existing loader writes a production header.
		$productionAccess = getformdetails(proddiv_form('Production'), $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
		$productionRights = $productionAccess ? mysqli_fetch_row($productionAccess) : null;
		if (!$productionRights || empty($productionRights[7]) || empty($productionRights[1]))
			die(prod_title($PRODMODE) . ' view and add permissions are required.');
		// the Job Card must not be cancelled, and must be released when it goes through approval
		$sourceResult = mysqli_query($connection, "SELECT c.Item_Code, c.productionjobcard_quantity AS jobcard_quantity
			FROM productionjobcard c
			INNER JOIN items i ON i.Item_Code=c.Item_Code
			WHERE c.productionjobcard_id=$jobCardId AND c.productionjobcard_cancelleddate IS NULL
			AND (c.productionjobcard_gated=0 OR c.productionjobcard_releaseddate IS NOT NULL) AND " . prod_doc_pred($PRODMODE, 'i'));
		if (!$sourceResult) die('Unable to read the Job Card.');
		$sourceCard = mysqli_fetch_assoc($sourceResult);
		if (!$sourceCard || $sourceCard['Item_Code'] !== $vPrdItemCode || (float)$sourceCard['jobcard_quantity'] <= 0
			|| !is_numeric($vPrdQty) || (float)$vPrdQty <= 0 || (float)$vPrdQty > (float)$sourceCard['jobcard_quantity'])
			die('The production item and quantity must match the selected Job Card.');
		if (!empty($SPrdId)) {
			$existingSource = mysqli_query($connection, "SELECT p.Production_ID FROM temp_production p
				WHERE p.Production_ID=" . (int)$SPrdId . " AND p.Logged_Code='" . mysqli_real_escape_string($connection, $_SESSION['useraccount']) . "'
				AND NOT EXISTS (SELECT 1 FROM temp_productiondt d WHERE d.Production_ID=p.Production_ID)");
			if (!$existingSource || !mysqli_fetch_row($existingSource)) die('Load the Job Card into an empty production only.');
		}
		$planWip = '';
		try {
			$planRes = mysqli_query($connection, "SELECT j.dailyjob_confirmedtowh, j.dailyjob_reference FROM productionjobcard c
				JOIN dailyjobdt d ON d.dailyjobdt_id=c.dailyjobdt_id JOIN dailyjob j ON j.dailyjob_id=d.dailyjob_id
				WHERE c.productionjobcard_id=$jobCardId AND j.dailyjob_status='CONFIRMED'");
			$planRow = $planRes ? mysqli_fetch_row($planRes) : null;
		} catch (Throwable $e) {
			$planRow = null;
		}
		if ($planRow && trim((string)$planRow[0]) !== '') {
			$planWip = mysqli_real_escape_string($connection, trim((string)$planRow[0]));
			$planLike = mysqli_real_escape_string($connection, str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), 'PLAN:' . $planRow[1]) . '|%');
			$pendRes = mysqli_query($connection, "SELECT GROUP_CONCAT(IFNULL(t.transferrequest_reference, t.transferrequest_id) SEPARATOR ', ') FROM transferrequest t
				WHERE t.Document_RefNo LIKE '$planLike'
				AND EXISTS (SELECT 1 FROM transferrequestdt d WHERE d.transferrequest_id=t.transferrequest_id AND UPPER(IFNULL(d.TransferrequestDt_status,''))<>'R')
				AND NOT EXISTS (SELECT 1 FROM transfer tr WHERE tr.transferrequest_id=t.transferrequest_id AND IFNULL(tr.Transfer_Posted,0)=1)");
			$pendRow = $pendRes ? mysqli_fetch_row($pendRes) : null;
			if ($pendRow && trim((string)$pendRow[0]) !== '')
				die('The materials of Daily Job ' . htmlspecialchars($planRow[1], ENT_QUOTES) . ' are not transferred yet (request ' . htmlspecialchars($pendRow[0], ENT_QUOTES) . '). Tick them as Transferred in Material Request first.');
		}
		/* New Job Cards carry the recipe occurrence ID. The SELECT remains usable
		   before the migration so existing production is not interrupted. */
		$jobCardPackdtId = false;
		$jobCardPackdtProbe = mysqli_query($connection, "SELECT COUNT(*) FROM information_schema.columns
			WHERE table_schema = DATABASE() AND LOWER(column_name) = 'packdt_id'
			AND LOWER(table_name) IN ('packdt','productionjobcardrm')");
		$jobCardPackdtProbeRow = $jobCardPackdtProbe ? mysqli_fetch_row($jobCardPackdtProbe) : null;
		if ($jobCardPackdtProbeRow && (int)$jobCardPackdtProbeRow[0] === 2) $jobCardPackdtId = true;
		$jobCardPackdtSelect = $jobCardPackdtId ? 'r.packdt_id' : 'NULL AS packdt_id';
		$sourceMaterials = mysqli_query($connection, "SELECT r.Item_Code, r.Warehouse_Code, r.productionjobcardrm_quantity,
			r.productionjobcardrm_level, r.productionjobcardrm_seq, r.productionjobcardrm_id, " . $jobCardPackdtSelect . ", i.Item_Code AS valid_item, IFNULL(i.Item_NonStock,0) AS nonstock
			FROM productionjobcardrm r LEFT JOIN items i ON i.Item_Code=r.Item_Code
			WHERE r.productionjobcard_id=$jobCardId ORDER BY r.productionjobcardrm_seq,r.productionjobcardrm_id");
		if (!$sourceMaterials || mysqli_num_rows($sourceMaterials) === 0) die('The Job Card has no saved raw materials.');
		$sourceSelects = array();
		while ($material = mysqli_fetch_assoc($sourceMaterials)) {
			if ($material['valid_item'] === null) die('A Job Card raw material no longer exists.');
			$rmCode = mysqli_real_escape_string($connection, $material['Item_Code']);
			$fgCode = mysqli_real_escape_string($connection, $vPrdItemCode);
			$warehouse = $material['Warehouse_Code'] !== null && $material['Warehouse_Code'] !== '' ? $material['Warehouse_Code'] : $vPrdWhCode;
			$rmWarehouse = mysqli_real_escape_string($connection, $warehouse);
			$rmConsumeWh = ($planWip !== '') ? $planWip : $rmWarehouse;
			/* A plan Job Card is already an immutable recipe snapshot. Its packdt_id
			   contains recipedt_id, not a legacy PackDt key, and modern recipes have
			   no PackDt_PreCosting flag. Keep every saved occurrence independent. */
			$preCost = 0;
			if (!$planRow) {
				/* Legacy non-plan cards still use PackDt. Require exactly one occurrence;
				   never fall back to a component/warehouse join that can multiply rows. */
				$packdtWhere = "Item_Code='$fgCode' AND Item_CodePackDt='$rmCode' AND Warehouse_Code='$rmWarehouse'";
				if ($jobCardPackdtId && (int)$material['packdt_id'] > 0) $packdtWhere = "packdt_id='" . (int)$material['packdt_id'] . "' AND " . $packdtWhere;
				$costSource = mysqli_query($connection, "SELECT IFNULL(PackDt_PreCosting,0) FROM packdt WHERE " . $packdtWhere);
				if (!$costSource || mysqli_num_rows($costSource) !== 1) {
					$materialRef = htmlspecialchars($material['Item_Code'] . ' / ' . $warehouse, ENT_QUOTES);
					die('Legacy Job Card material ' . $materialRef . ' cannot be matched to one PackDt occurrence. Review the Job Card before loading production.');
				}
				$costRow = mysqli_fetch_row($costSource);
				$preCost = (int)$costRow[0];
			}
			$sourceSelects[] = "SELECT '$fgCode' AS fg_code, '$rmCode' AS rm_code, NULL AS group_code, " . (float)$material['productionjobcardrm_quantity']
				. " AS recipe_quantity, 0 AS cost_percentage, $preCost AS precosting, 1 AS item_checked, " . (int)$material['productionjobcardrm_level']
				. " AS item_stage, '$rmConsumeWh' AS warehouse_code, " . number_format((float)$material['productionjobcardrm_seq'], 4, '.', '')
				. " AS snapshot_seq, " . (int)$material['productionjobcardrm_id'] . " AS snapshot_id";
		}
		/* One explicit SELECT per saved snapshot row retains the old nine-column
		   loader contract without any PackDt join that can duplicate a row. */
		$jobCardMaterialQuery = "SELECT fg_code, rm_code, group_code, recipe_quantity, cost_percentage, precosting, item_checked, item_stage, warehouse_code
			FROM (" . implode(' UNION ALL ', $sourceSelects) . ") jobcard_snapshot
			ORDER BY snapshot_seq, snapshot_id";
	}

	if (empty($vPrdExpireDate))		$vPrdExpireDate = 'Null';
	else  $vPrdExpireDate = "'" . insertMySQLDate($vPrdExpireDate) . "'";


	if (!isset($vPrdCurr))	    $vPrdCurr = $base1;
	if (empty($vPrdQty))		$vPrdQty = 0;
	if (empty($vPrdQtyIdeal))	$vPrdQtyIdeal = $vPrdQty;
	if (empty($vPrdWaste))		$vPrdWaste = 0;
	if (empty($vPrdQtyill))		$vPrdQtyill = 0;

	$vPrdCostCentCode = "" . $vPrdCostCentCode;
	if ($vPrdCostCentCode == '')
		$CostCentCode = 'Null';
	else
		$CostCentCode = "'" . $vPrdCostCentCode . "'";

	$vPrdProjectCode = "" . $vPrdProjectCode;
	if ($vPrdProjectCode == '')
		$ProjectCode = 'Null';
	else
		$ProjectCode = "'" . $vPrdProjectCode . "'";

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' )";
	$result = selectData($connection, $query);
	$rate_dt = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
	$result = selectData($connection, $query);
	$rate_dt1 = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
	$result = selectData($connection, $query);
	$rate_dt2 = $result[0];


	// Biscuit Packing: ids of the Schedule Mixer (job card) picked on the form, and its Packaging Weight Control check (old rule)
	$bpSM = '';
	$bpPack = '';
	if ($Module_BiscuitPacking == 1 && $mode == 'loadmaterials' && $jobCardId <= 0 && !(isset($_REQUEST['semibatch_no']) && trim((string)$_REQUEST['semibatch_no']) !== '')) {
		$bpSM = bp_ids(isset($_REQUEST['txtSMId']) ? $_REQUEST['txtSMId'] : '');
		$bpPack = bp_ids(isset($_REQUEST['txtPackId']) ? $_REQUEST['txtPackId'] : '');
		if ($bpSM != '') {
			$bpMsg = bp_sm_check($connection, $bpSM);
			if ($bpMsg !== '') {
				$ErrorExists = 1;
				$message = $bpMsg;
			}
		}
	}

	//Check For Supplier, Project and Costcenter Codes Before Insert
	if ($vPrdCostCentCode != '') {
		$sub_query = " Select Count(Costcent_code) From Costcent " .
			" Where Costcent_code = '" . $vPrdCostCentCode . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for Costcenter Code.';
		}
	}
	if ($vPrdProjectCode != '') {
		$sub_query = " Select Count(Project_Code) From Project " .
			" Where Project_Code = '" . $vPrdProjectCode . "' and ifnull(project_blocked,0) = 0 ";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for Project Code.';
		}
	}
	if ($vPrdItemCode != '') {
		$sub_query = " Select Count(Item_Code) From Items " .
			" Where Item_Code = '" . $vPrdItemCode . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for FG Item Code.';
		}
	}
	if ($vPrdWhCode != '') {
		$sub_query = " Select Count(Warehouse_Code) From Warehouse " .
			" Where Warehouse_Code = '" . $vPrdWhCode . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for FG Warehouse Code.';
		}
	}

	if ($mode == "submitrecord" || $mode == "submitrecord-ajax") {
		if ($txtItemCode != '') {
			$sub_query = " Select Count(Item_Code) From Items " .
				" Where Item_Code = '" . $txtItemCode . "'";
			$sub_result = selectData($connection, $sub_query);
			if ($sub_result[0] == 0) {
				$ErrorExists = 1;
				$message = 'Insert not allowed. Please check for RM Item Code.';
			}
		}

		if ($lstWarehouse != '') {
			$sub_query = " Select Count(Warehouse_Code) From Warehouse " .
				" Where Warehouse_Code = '" . $lstWarehouse . "'";
			$sub_result = selectData($connection, $sub_query);
			if ($sub_result[0] == 0) {
				$ErrorExists = 1;
				$message = 'Insert not allowed. Please check for RM Warehouse Code.';
			}
		}
		if ($txtProjectCodeDt != '') {
			$sub_query = " Select Count(Project_Code) From Project " .
				" Where Project_Code = '" . $txtProjectCodeDt . "' and ifnull(project_blocked,0) = 0 ";
			$sub_result = selectData($connection, $sub_query);
			if ($sub_result[0] == 0) {
				$ErrorExists = 1;
				$message = 'Insert not allowed. Please check for Detail Project Code.';
			}
		}

		$txtCostCentCodeDt = "" . $txtCostCentCodeDt;
		if ($txtCostCentCodeDt != '') {
			$sub_query = " Select Count(Costcent_code) From Costcent " .
				" Where Costcent_code = '" . $txtCostCentCodeDt . "'";
			$sub_result = selectData($connection, $sub_query);
			if ($sub_result[0] == 0) {
				$ErrorExists = 1;
				$message = 'Insert not allowed. Please check for Detail Costcenter Code.';
			}
		}
	}


	// Batch rules. Semi Production: every new batch gets its own unique number. Finish Production (Packing): the batch is the
	// semi-finished batch it packs - reference only, but it must be a real Semi Production batch.
	if ($SPrdId == "" && $ErrorExists == 0) {
		$vPrdBatchNo = trim((string)$vPrdBatchNo);
		if ($PRODMODE === 'SEMI') {
			if ($vPrdBatchNo === '') $vPrdBatchNo = prod_next_batch($connection);
			elseif (prod_semi_batch_exists($connection, $vPrdBatchNo)) {
				$ErrorExists = 1;
				$message = 'Batch number ' . $vPrdBatchNo . ' is already used by another Semi Production.';
			}
		} elseif ($vPrdBatchNo !== '' && !prod_semi_batch_exists($connection, $vPrdBatchNo)) {
			$ErrorExists = 1;
			$message = 'Semi-finished batch ' . $vPrdBatchNo . ' was not found in Semi Production.';
		}
	}

	// A second click or a resubmitted Load Materials of the same new document opens the document already created instead of creating another one.
	$asmLoadTok = ($mode == 'loadmaterials' && isset($_POST['asm_load_token'])) ? substr((string)$_POST['asm_load_token'], 0, 40) : '';
	if ($SPrdId == "" && $asmLoadTok !== '' && !empty($_SESSION['asm_load_tokens'][$asmLoadTok])) {
		$SPrdId = (string)(float)$_SESSION['asm_load_tokens'][$asmLoadTok];
		$PPrdId = $SPrdId;
		$ErrorExists = 1;
		$message = 'This document was already created. It is open below.';
	}

	// Packing a selected semi batch: the finished item, the batch, the semi quantity and the recipe or packaging template are checked
	// before anything is created, so a refused Load Materials never leaves an empty document behind.
	if ($PRODMODE !== 'SEMI' && $mode == 'loadmaterials' && isset($_REQUEST['semibatch_no'])) $sbReq = trim((string)$_REQUEST['semibatch_no']);
	$sbSfOnly = false;
	$sbOpenMsg = '';
	if ($SPrdId == "" && $ErrorExists == 0 && $sbReq !== '' && $jobCardId <= 0) {
		$sbPre = asm_semi_pack_open($connection, $sbReq, trim((string)$vPrdItemCode), $vPrdQty, insertMySQLDate($vPrdDate), isset($_REQUEST['semibatch_sfqty']) ? $_REQUEST['semibatch_sfqty'] : '', !empty($_REQUEST['semibatch_namecheck']));
		if ($sbPre['error'] !== '') {
			$sbRefused = true;
			$message = $sbPre['error'];
			$ErrorExists = 1;
		} else {
			$_REQUEST['semibatch_sfqty'] = $sbPre['sfqty'];
			$sbSfOnly = $sbPre['sfonly'];
			$sbOpenMsg = $sbPre['note'];
		}
	}

	//Insert Master Table
	if ($SPrdId == "" && $ErrorExists == 0) {

		$vPrdDirectStkDbt = '';
		$vPrdDirectStkCrd = '';
		$vPrdDirectStkCur = '';
		$vPrdWasteDbtAcc  = '';
		$vPrdWasteCrdAcc  = '';
		$vPrdWasteDifAcc  = '';
		$vPrdItemAcc      = '';


		if ($Sequence_ByCostcent == 1) $ProjCostCent = $vPrdCostCentCode;
		else if ($Sequence_ByProject == 1)  $ProjCostCent = $vPrdProjectCode;
		else $ProjCostCent = '';
		fbegin($connection);
		$vPrdId = get_nextsequence1("'" . insertMySQLDate($vPrdDate) . "'", 'Production_id', $ProjCostCent, $connection);
		fcommit($connection);

		// fbegin($connection);
		// $vPrdId = get_nextsequence1('', 'Production_id', '', $connection);
		// fcommit($connection);

		$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), ifNull(Item_QtyToBeProduced, 1) " .
			" FROM Items WHERE Item_Code = '" . $vPrdItemCode . "'";
			//echo$sub_query;exit;
		$sub_result = selectData($connection, $sub_query);
		$ItemVat 	     = $sub_result[0];
		$ItemGroupCode   = $sub_result[1];
		$ItemProd        = $sub_result[2];
		$ItemTTCInc      = $sub_result[3];
		$ItemQtyToBeProd = $sub_result[4];
		//ECHO "XXXXX3";
		//EXIT;



		$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
			" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
			" FROM transactionsetup " .
			" WHERE Journal_type = 'PD' " .
			" AND Group_code = '" . $ItemGroupCode . "'  ";
		//echo $sub_query; exit;			 
		$sub_result = selectData($connection, $sub_query);

		$vTranStpDirectStkDbt = $sub_result[0];
		$vTranStpDirectStkCrd = $sub_result[1];
		$vTranStpDirectStkCur = $sub_result[2];
		$vTranStpWasteDbtAcc  = $sub_result[3];
		$vTranStpWasteCrdAcc  = $sub_result[4];
		$vTranStpWasteDifAcc  = $sub_result[5];
		$vTranStpNonRmVatAcc  = $sub_result[6];
		$vTranStpRmVatAcc     = $sub_result[7];
		$vTranStpNonRmTTCIncAcc  = $sub_result[8];
		$vTranStpRmTTCIncAcc     = $sub_result[9];
		$vTranStpNonRmAcc        = $sub_result[10];
		$vTranStpRmAcc           = $sub_result[11];

		$vPrdDirectStkDbt = $vTranStpDirectStkDbt;
		$vPrdDirectStkCrd = $vTranStpDirectStkCrd;
		$vPrdDirectStkCur = $vTranStpDirectStkCur;
		$vPrdWasteDbtAcc  = $vTranStpWasteDbtAcc;
		$vPrdWasteCrdAcc  = $vTranStpWasteCrdAcc;
		$vPrdWasteDifAcc  = $vTranStpWasteDifAcc;

		if ($ItemVat > 0) {
			if ($ItemProd == 1)	$vPrdItemAcc = $vTranStpNonRmVatAcc;
			else $vPrdItemAcc = $vTranStpRmVatAcc;
		} else {
			if ($ItemProd == 1) {
				if ($ItemTTCInc == 1) $vPrdItemAcc = $vTranStpNonRmTTCIncAcc;
				else $vPrdItemAcc = $vTranStpNonRmAcc;
			} else {
				if ($ItemTTCInc == 1) $vPrdItemAcc = $vTranStpRmTTCIncAcc;
				else $vPrdItemAcc = $vTranStpRmAcc;
			}
		}

		if ($Module_ExpireDate == 1 || $Module_Sorderproduction == 1) {
			$expdate = explode('/', $vPrdDate);
			$newdate = $expdate[2] . "" . $expdate[1] . "" . $expdate[0];
			$querydate = "select date_format('$newdate','%c'), date_format('$newdate','%y') ;";
			$resdate = mysqli_query($connection, $querydate);
			$rwdate = mysqli_fetch_row($resdate);
			$vmonth = $rwdate[0];
			$vyear = $rwdate[1];
			$queryseq = "select (prod_ref+1) from jfolio where Journal_Date = '$vmonth'";
			$resseq = mysqli_query($connection, $queryseq);
			$rowseq = mysqli_fetch_row($resseq);
			$seqno = $rowseq[0];
			if (strlen($seqno) == 1) $seqno = '00' . $seqno;
			else if (strlen($seqno) == 2) $seqno = '0' . $seqno;
			//$vbacthno = $vmonth."".$seqno."/".$vyear;

		}
		//else $vbacthno = '0';
		if ($txtClientCode != '') $clientcode = $txtClientCode;
		fbegin($connection);
		$query = " INSERT INTO temp_production (Production_ID, Production_Reference, Production_Date, Production_Remark, Currency_Code, Project_Code, Costcenter_code, " .
			" Production_Type, Item_code, Warehouse_Code, Production_Quantity, Production_Total, Production_TotalBase1, Production_TotalBase2, " .
			" Production_IdealTotal, Journal_Id, Production_BelongsToGroup, Production_Posted, Production_Edit, Production_Reversed, Production_ItemAccount, Production_DirectStkDbt, " .
			" Production_DirectStkCrd, Production_DirectStkCur, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff, Production_ExpireDate, Production_BatchNo, User_Account, Logged_Code, Production_idealqty,Quantity_Ill";
		if ($clientcode != '') $query = $query . " ,Client_Code ";
		$query = $query . " ) ";
		$query = $query . " VALUES ( " . $vPrdId . ", Null, '" . insertMySQLDate($vPrdDate) . "', '" .  trim($vPrdRemark) /*preg_replace("'", "\'", trim($vPrdRemark))*/ . "', '" . $vPrdCurr . "', " .
			"          $ProjectCode, $CostCentCode, 'P', '" .  trim($vPrdItemCode) /*preg_replace("'", "\'", trim($vPrdItemCode))*/ . "', '" .  trim($vPrdWhCode) /*preg_replace("'", "\'", trim($vPrdWhCode))*/ . "', $vPrdQty, " .
			"          0, 0, 0, 0, Null, $FI_BelongsToGrp, 0, 0, 0, '" . $vPrdItemAcc . "', '" . $vPrdDirectStkDbt . "', '" . $vPrdDirectStkCrd . "', '" . $vPrdDirectStkCur . "', " .
			"          '" . $vPrdWasteDbtAcc . "', '" . $vPrdWasteCrdAcc . "', '" . $vPrdWasteDifAcc . "', $vPrdExpireDate, '" .  trim($vPrdBatchNo) /*preg_replace("'", "\'", trim($vPrdBatchNo))*/ . "', " .
			"          '" . $_SESSION['useraccount'] . "', '" . $_SESSION['useraccount'] . "',$vPrdQtyIdeal, $vPrdQtyill ";
		if ($clientcode != '') $query = $query . " ,'" . $clientcode . "' ";
		$query = $query . " ) ";


		$result = mysqli_query($connection, $query);
		if ($result && !proddiv_save($connection, 'temp_production', $vPrdId)) proddiv_fail($connection, 'The production division could not be saved. Nothing was created.', $PRODDENY);
		if ($result && trim((string)$vPrdItemCode) === '' && $sbReq !== '' && $PRODMODE !== 'SEMI') {
			if (!mysqli_query($connection, "UPDATE temp_production SET Production_ItemType='" . prod_type_of_mode($PRODMODE) . "' WHERE Production_ID=" . (float)$vPrdId)) proddiv_fail($connection, 'The Item Type of the document could not be saved. Nothing was created.', $PRODDENY);
		} elseif ($result && ($typeMsg = prod_save_type($connection, 'temp_production', $vPrdId, $PRODMODE)) !== '') proddiv_fail($connection, $typeMsg, $PRODDENY);
		//echo $query."<br>";exit;	

		if ($result) {
			$SPrdId = $vPrdId;
			$PPrdId = $vPrdId;
			if ($asmLoadTok !== '' && isset($_SESSION['asm_load_tokens'][$asmLoadTok])) $_SESSION['asm_load_tokens'][$asmLoadTok] = $vPrdId;
			$querydt = " insert into temp_transactionattribute(Item_Code, Attribute_code, Attribute_value, transactiondt_id, Transaction_type,Logged_code, transaction_date,transaction_qty, transaction_price, transaction_pricebase1,transaction_pricebase2,Transaction_warehouseCode)
								   Select Item_Code, ItemParam_Code, itemdt_value, $vPrdId, 'PD', '" . $_SESSION['useraccount'] . "', '" . insertMySQLDate($vPrdDate) . "', $vPrdQty,0,0,0,'" .  trim($vPrdWhCode) . "'
								   from itemsdt where item_code = '$vPrdItemCode' and itemdt_value is not null ";

			$resdt = mysqli_query($connection, $querydt);
            if ($PRODMODE !== 'SEMI' && trim((string)$sbReq) !== '') asm_inherit_batch_color($connection, $vPrdId, $vPrdItemCode, $vPrdWhCode, insertMySQLDate($vPrdDate), $vPrdQty, $sbReq);
			if ($Module_ExpireDate == 1 || $Module_Sorderproduction == 1) {
				$queryupdatebacth = "update jfolio set prod_ref = prod_ref+1 where Journal_Date='$vmonth'";
				$resupdatebatch = mysqli_query($connection, $queryupdatebacth);
			}
			fcommit($connection);
		} else {
			$PPrdId = "";
			$SPrdId = "";
			$message  = mysqli_error($connection);
			frollback($connection);
			if ($Module_ExpireDate == 1 || $Module_Sorderproduction == 1) {

				$queryupdatebacth = "update jfolio set prod_ref = prod_ref-1 where Journal_Date='$vmonth'";
				$resupdatebatch = mysqli_query($connection, $queryupdatebacth);
			}
		}
	}
	// Saved Packing draft of a semi batch: a new batch, finished item or quantity replaces the lines generated before (the page has asked
	// the user before discarding lines that were edited by hand). The new lines are then loaded by the loader below.
	// Header, attributes, removal of the old lines and the new lines are one transaction ($asmTx): the loader below does not commit on its own
	// while it is open, and anything incomplete rolls everything back, so the saved document keeps its previous lines.
	$asmSkipLoad = false;
	$asmTx = false;
	$asmKeepSf = false;
	$asmSkipped = 0;
	if ($SPrdId != "" && $ErrorExists == 0 && $mode == "loadmaterials" && !empty($_REQUEST['repack']) && $PRODMODE !== 'SEMI') {
		$rpBatch = isset($_REQUEST['semibatch_no']) ? substr(trim((string)$_REQUEST['semibatch_no']), 0, 40) : '';
		$rp = asm_repack_prepare($connection, $SPrdId, $rpBatch, trim((string)$vPrdItemCode), $vPrdQty,
			insertMySQLDate($vPrdDate), $vPrdWhCode, isset($_REQUEST['semibatch_sfqty']) ? $_REQUEST['semibatch_sfqty'] : '', !empty($_REQUEST['semibatch_namecheck']), !empty($_REQUEST['semibatch_discard']), $PRODMODE);
		if ($rp['error'] !== '') {
			$ErrorExists = 1;
			$message = $rp['error'];
		} else {
			fbegin($connection);
			$asmTx = true;
			$rpErr = asm_repack_apply($connection, $SPrdId, $rpBatch, trim((string)$vPrdItemCode), $vPrdQty, insertMySQLDate($vPrdDate), $vPrdWhCode, $rp, $PRODMODE);
			if ($rpErr !== '') {
				frollback($connection);
				$asmTx = false;
				$ErrorExists = 1;
				$message = $rpErr;
			} else {
				$_REQUEST['semibatch_sfqty'] = $rp['sfqty'];
				$asmKeepSf = !empty($rp['keepsf']);
				$asmSkipLoad = $rp['qtyonly'];
				if ($asmSkipLoad) $message = 'Quantity changed. ' . $vPrdItemCode . ' has no packaging recipe: check the packaging and semi quantities on the grid.';
			}
		}
	}
	//echo $vPrdQty; exit;
	//Insert Detail Tables
	if ($SPrdId != "" && $ErrorExists == 0 && $mode == "loadmaterials" && !$asmSkipLoad) {
		$recipeOccurrenceReady = false;
		$recipeOccurrenceProbe = mysqli_query($connection, "SHOW COLUMNS FROM packdt LIKE 'packdt_id'");
		if ($recipeOccurrenceProbe && mysqli_num_rows($recipeOccurrenceProbe) > 0) $recipeOccurrenceReady = true;
		$recipeSortColumns = $recipeOccurrenceReady ? ", ifnull(PackDt.packdt_seq,0) as recipe_seq, PackDt.packdt_id as recipe_id" : "";
		$recipeOrder = $recipeOccurrenceReady ? " order by item_stage, recipe_seq, recipe_id" : " order by item_stage";
		$recipeDate = insertMySQLDate($vPrdDate);
		$recipeDateFilter = " AND (PackDt.PackDt_FromDate IS NULL OR PackDt.PackDt_FromDate='0000-00-00' OR DATE(PackDt.PackDt_FromDate)<='$recipeDate')"
			. " AND (PackDt.PackDt_ToDate IS NULL OR PackDt.PackDt_ToDate='0000-00-00' OR DATE(PackDt.PackDt_ToDate)>='$recipeDate')";

		if ($loadAllMaterial == 1)
			$packdt_query = " select Item_Code, Item_Code, Group_Code, 0 as qty, 0 as CostPercentage, 0 as PreCosting, 0 as ItemChecked, 
		'' as item_Stage, Warehouse_Code from items where item_production = 0 order by item_code ";

		$packdt_query = " SELECT PackDt.Item_Code, PackDt.Item_CodePackDt, PackDt.Group_Code, ifNull(PackDt.PackDt_Quantity,1) as PackDt_Quantity,
		 PackDt.PackDt_CostPercentage, ifNull(PackDt.PackDt_PreCosting,0) as PackDt_PreCosting, 1 as ItemChecked, PackDt.item_stage, PackDt.Warehouse_Code" . $recipeSortColumns . " " .
			" FROM PackDt " .
			" WHERE PackDt.Item_Code = '" . $vPrdItemCode . "' " .
			" AND (PackDt.Group_Code IS NULL OR PackDt.Group_Code = '') " .
			$recipeDateFilter .
			" UNION ALL " .
			" SELECT PackDt.Item_Code, PackDt.Item_CodePackDt, PackDt.Group_Code, ifNull(PackDt.PackDt_Quantity,1) as PackDt_Quantity,
		 PackDt.PackDt_CostPercentage, ifNull(PackDt.PackDt_PreCosting,0) as PackDt_PreCosting, 1 as ItemChecked, PackDt.item_stage, PackDt.Warehouse_Code" . $recipeSortColumns . " " .
			" FROM PackDt " .
			" WHERE PackDt.Item_Code = '" . $vPrdItemCode . "' " .
			" AND PackDt.Group_Code IS NOT NULL AND PackDt.Group_Code <> '' " .
			$recipeDateFilter . $recipeOrder;
		//echo $packdt_query; exit;					   
		// The Production Recipe replaces the old PackDt recipe when the item has an active recipe.
		$asmRecipe = asm_recipe_load_sql($connection, $vPrdItemCode, insertMySQLDate($vPrdDate));
		if ($asmRecipe) {
			$packdt_query = $asmRecipe['sql'];
			$ItemQtyToBeProd = $asmRecipe['batch'];
		}
		if ($jobCardMaterialQuery !== '') {
			$packdt_query = $jobCardMaterialQuery;
			$ItemQtyToBeProd = (float)$sourceCard['jobcard_quantity'];
		} elseif (!$asmRecipe && asm_recipe_source($connection) >= 1 && !($PRODMODE !== 'SEMI' && isset($_REQUEST['semibatch_no']) && trim((string)$_REQUEST['semibatch_no']) !== '')) {
			die('No active Production Recipe exists for ' . htmlspecialchars($vPrdItemCode, ENT_QUOTES) . ' on ' . htmlspecialchars($vPrdDate, ENT_QUOTES) . '. Check Production Recipe.');
		}
		$packdt_result = mysqli_query($connection, $packdt_query) or die(mysqli_error($connection));
		$packdt_list = array();
		while ($packdt_one = mysqli_fetch_array($packdt_result)) $packdt_list[] = $packdt_one;
		$sbBatchNo = isset($_REQUEST['semibatch_no']) ? trim((string)$_REQUEST['semibatch_no']) : '';
		$sbSemiItem = '';
		$sbSemiWh = '';
		$sbSemiInserted = false;
		$sbSemiQty = 0;
		$sbKind = '';
		$sbUnit = '';
		if ($PRODMODE !== 'SEMI' && $sbBatchNo !== '' && $jobCardMaterialQuery === '' && $sbSfOnly) {
			// Document opened by its batch before the packaging is known: only the semi line, with the confirmed quantity.
			$sbOne = asm_semi_pack_open($connection, $sbBatchNo, '', 0, insertMySQLDate($vPrdDate), $_REQUEST['semibatch_sfqty'], true, (float)$SPrdId);
			if ($sbOne['error'] !== '') {
				$ErrorExists = 1;
				$packdt_list = array();
				$message = $sbOne['error'];
			} else {
				$sbSemiItem = $sbOne['sf'];
				$sbUnit = $sbOne['unit'];
				$ItemQtyToBeProd = 1;
				$packdt_list = asm_semi_lines(trim((string)$vPrdItemCode), $sbOne['sf'], $sbOne['bal'], $sbOne['sfqty']);
				$sbSemiWh = count($sbOne['bal']) === 1 ? $sbOne['bal'][0]['wh'] : '';
				$sbKind = 'open';
			}
		} elseif ($PRODMODE !== 'SEMI' && $sbBatchNo !== '' && $jobCardMaterialQuery === '') {
			// Packaging lines from the recipe (or the packaging-only template) of the finished item, plus the selected semi item as one line
			// per warehouse that still holds part of the batch. The semi item's own raw materials are never loaded again.
			$sbPlan = asm_semi_pack_plan($connection, $sbBatchNo, trim((string)$vPrdItemCode), $vPrdQty, insertMySQLDate($vPrdDate), isset($_REQUEST['semibatch_sfqty']) ? $_REQUEST['semibatch_sfqty'] : '', !empty($_REQUEST['semibatch_namecheck']), (float)$SPrdId);
			if ($sbPlan['error'] !== '') {
				$ErrorExists = 1;
				$packdt_list = array();
				$message = $sbPlan['error'];
			} else {
				$sbSemiItem = $sbPlan['sf'];
				$sbKind = $sbPlan['kind'];
				$sbUnit = $sbPlan['unit'];
				$ItemQtyToBeProd = $sbPlan['batchqty'];
				$packdt_list = $sbPlan['rows'];
				$sbBal = $sbPlan['bal'];
				if ($asmKeepSf) { $sbSemiInserted = true; $sbSemiQty = $sbPlan['sfqty']; }
				else $packdt_list = array_merge($packdt_list, asm_semi_lines(trim((string)$vPrdItemCode), $sbSemiItem, $sbBal, $sbPlan['sfqty']));
				$sbSemiWh = count($sbBal) === 1 ? $sbBal[0]['wh'] : '';
			}
		}
		// A kept semi line is the document's material when the finished item has no packaging to generate: the packaging is then entered on the grid.
		if ($ErrorExists == 0 && count($packdt_list) === 0 && !($asmKeepSf && $sbSemiInserted)) {
			$ErrorExists = 1;
			$message = 'No recipe materials are active for this item on the production date.';
		}
		// $ItemQtyToBeProd is only read when a NEW header is created above; loading into an existing document left it empty (division by nothing). Same value the old build read from the item.
		if (!isset($ItemQtyToBeProd) || !is_numeric($ItemQtyToBeProd) || (float)$ItemQtyToBeProd <= 0) {
			$bpQr = mysqli_query($connection, "SELECT ifNull(Item_QtyToBeProduced, 1) FROM Items WHERE Item_Code = '" . mysqli_real_escape_string($connection, trim((string)$vPrdItemCode)) . "'");
			$bpQw = $bpQr ? mysqli_fetch_row($bpQr) : null;
			$ItemQtyToBeProd = ($bpQw && is_numeric($bpQw[0]) && (float)$bpQw[0] > 0) ? (float)$bpQw[0] : 1;
		}
		foreach ($packdt_list as $packdt_rows) {

			$vItemCodePacked = $packdt_rows[0];
			$vItemCode       = $packdt_rows[1];
			$vPackDtQty      = $packdt_rows[3];
			$vPackDtCostPer  = $packdt_rows[4];
			$vPackDtPreCost  = $packdt_rows[5];
			$vItemChecked    = $packdt_rows[6];
			$SaDtitem_stage  = $packdt_rows[7];
			$packWarehouse_Code = $packdt_rows[8];
			$materialWarehouse = trim((string)$packWarehouse_Code) !== '' ? $packWarehouse_Code : $vPrdWhCode;
			if ($jobCardMaterialQuery !== '') {
				if ($vItemCode === '' || $packWarehouse_Code === '') die('Job Card material item or warehouse is missing.');
				$checkRmCode = mysqli_real_escape_string($connection, $vItemCode);
				$checkWhCode = mysqli_real_escape_string($connection, $packWarehouse_Code);
				$checkRm = mysqli_query($connection, "SELECT 1 FROM items WHERE Item_Code='$checkRmCode' LIMIT 1");
				$checkWh = mysqli_query($connection, "SELECT 1 FROM warehouse WHERE Warehouse_code='$checkWhCode' LIMIT 1");
				if (!$checkRm || !mysqli_fetch_row($checkRm) || !$checkWh || !mysqli_fetch_row($checkWh)) die('Invalid Job Card material: ' . htmlspecialchars($vItemCode, ENT_QUOTES) . ' / ' . htmlspecialchars($packWarehouse_Code, ENT_QUOTES));
				$materialWarehouse = $packWarehouse_Code;
			}
			$isSbLine = ($sbSemiItem !== '' && strcasecmp(trim((string)$vItemCode), $sbSemiItem) === 0);
			if ($isSbLine && trim((string)$packWarehouse_Code) !== '') $materialWarehouse = $packWarehouse_Code;
			$materialWarehouseSql = mysqli_real_escape_string($connection, trim((string)$materialWarehouse));

			// Biscuit Packing: a recipe line flagged "calculated" takes its quantity from the Packaging Weight Control of the Schedule Mixer
			if ($bpSM != '' && !isset($packdt_rows['sbqty']) && $jobCardMaterialQuery === '') {
				$bpCalc = bp_sm_calc_qty($connection, $vItemCode, $vPrdItemCode, $bpSM, $bpPack);
				if ($bpCalc !== null) {
					// old rule: the divisor is the finished item's own Item_QtyToBeProduced, even when a recipe batch size replaced $ItemQtyToBeProd
					if (!isset($bpFgBatch)) {
						$bpFr = mysqli_query($connection, "select ifnull(Item_QtyToBeProduced,1) from items where Item_Code='" . mysqli_real_escape_string($connection, trim((string)$vPrdItemCode)) . "'");
						$bpFw = $bpFr ? mysqli_fetch_row($bpFr) : array(1);
						$bpFgBatch = ((float)$bpFw[0] > 0) ? (float)$bpFw[0] : 1;
					}
					// the loader divides by $ItemQtyToBeProd below, so scale to leave exactly (qty x weight) / item batch
					$vPackDtQty = ((float)$ItemQtyToBeProd > 0) ? $bpCalc * (float)$ItemQtyToBeProd / $bpFgBatch : $bpCalc;
				}
			}
			$vPrdDtaddQty   = 0;

			$vPrdDtQty       = 0;
			$vPrdDtQtyIdeal  = 0;
			$vPrdDtWaste     = 0;
			$vPrdDtCost      = 0;
			$vPrdDtCostBase1 = 0;
			$vPrdDtCostBase2 = 0;

			$vPrdDtDirectStkDbt = '';
			$vPrdDtDirectStkCrd = '';
			$vPrdDtDirectStkCur = '';
			$vPrdDtWasteDbtAcc  = '';
			$vPrdDtWasteCrdAcc  = '';
			$vPrdDtItemAcc      = '';



			$QtyExistExceeded   = 0;

			$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
				" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), Project_Code, CostCent_Code " .
				" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
			$sub_result = selectData($connection, $sub_query);
			$ItemVat 	     = $sub_result[0];
			$ItemGroupCode   = $sub_result[1];
			$ItemProd        = $sub_result[2];
			$ItemTTCInc      = $sub_result[3];
			$ItemCurr		 = $sub_result[4];
			$ItemCostMethod  = $sub_result[5];
			$ItemNonStock    = $sub_result[6];
			$ItemProject     = $sub_result[7];
			$ItemCostCent    = $sub_result[8];

			if ($Module_ProjectDt == 1) {
				if (empty($ItemProject)) {
					if (empty($vPrdProjectCode))
						$vPrdDtProject = 'Null';
					else
						$vPrdDtProject = "'" . $vPrdProjectCode . "'";
				} else {
					$vPrdDtProject = "'" . $ItemProject . "'";
				}
			} else {
				if (empty($vPrdProjectCode))
					$vPrdDtProject = 'Null';
				else
					$vPrdDtProject = "'" . $vPrdProjectCode . "'";
			}

			$vPrdCostCentCode = "" . $vPrdCostCentCode;
			if ($Module_CostCenterDt == 1) {
				if (empty($ItemCostCent)) {
					if ($vPrdCostCentCode == '')
						$vPrdDtCostCent = 'Null';
					else
						$vPrdDtCostCent = "'" . $vPrdCostCentCode . "'";
				} else {
					$vPrdDtCostCent = "'" . $ItemCostCent . "'";
				}
			} else {
				if ($vPrdCostCentCode == '')
					$vPrdDtCostCent = 'Null';
				else
					$vPrdDtCostCent = "'" . $vPrdCostCentCode . "'";
			}


			//If Item NonStock Is False Then Check On QtyExists For The Item
			if ($ItemNonStock == 0) {
				$sub_query  = " Select QtyExistsWSorder('" . $vItemCode . "', '" . $materialWarehouseSql . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
				$sub_result = selectData($connection, $sub_query);
				$vItemQtyExists = 0;
				$vItemQtyExists = $sub_result[0];

				$vPrdDtQty      = (isset($packdt_rows['sbqty']) ? (float)$packdt_rows['sbqty'] : ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd);
				//echo$ItemQtyToBeProd;
				//ECHO 	($vPrdQty*$vPackDtQty)/$ItemQtyToBeProd."<BR>";
				//ECHO "vPrdQty=".$vPrdQty."<BR>$vPackDtQty=".$vPackDtQty."<BR>ItemQtyToBeProd=".$ItemQtyToBeProd;	
				//				ECHO "XXXXX3";
				//EXIT;				
				if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0)
					$QtyExistExceeded = 1;
			}

			if ($jobCardMaterialQuery !== '' || $QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

				$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
					" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
					" FROM transactionsetup " .
					" WHERE Journal_type = 'PD' " .
					" AND Group_code = '" . $ItemGroupCode . "'  ";

				$sub_result = selectData($connection, $sub_query);

				$vTranStpDirectStkDbt = $sub_result[0];
				$vTranStpDirectStkCrd = $sub_result[1];
				$vTranStpDirectStkCur = $sub_result[2];
				$vTranStpWasteDbtAcc  = $sub_result[3];
				$vTranStpWasteCrdAcc  = $sub_result[4];
				$vTranStpWasteDifAcc  = $sub_result[5];
				$vTranStpNonRmVatAcc  = $sub_result[6];
				$vTranStpRmVatAcc     = $sub_result[7];
				$vTranStpNonRmTTCIncAcc  = $sub_result[8];
				$vTranStpRmTTCIncAcc     = $sub_result[9];
				$vTranStpNonRmAcc        = $sub_result[10];
				$vTranStpRmAcc           = $sub_result[11];

				$vPrdDtDirectStkDbt = $vTranStpDirectStkDbt;
				$vPrdDtDirectStkCrd = $vTranStpDirectStkCrd;
				$vPrdDtDirectStkCur = $vTranStpDirectStkCur;
				$vPrdDtWasteDbtAcc  = $vTranStpWasteDbtAcc;
				$vPrdDtWasteCrdAcc  = $vTranStpWasteCrdAcc;

				if ($ItemVat > 0) {
					if ($ItemProd == 1)	$vPrdDtItemAcc = $vTranStpNonRmVatAcc;
					else $vPrdDtItemAcc = $vTranStpRmVatAcc;
				} else {
					if ($ItemProd == 1) {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpNonRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpNonRmAcc;
					} else {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpRmAcc;
					}
				}



				$vPrdDtQty      = (isset($packdt_rows['sbqty']) ? (float)$packdt_rows['sbqty'] : ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd);

				if ($DisableIdeal == 0) {
					$vPrdDtQtyIdeal = (isset($packdt_rows['sbqty']) ? (float)$packdt_rows['sbqty'] : ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd);
					//$vPrdDtQtyIdeal = ($vPrdQtyIdeal*$vPackDtQty)/$ItemQtyToBeProd; 
					$vPrdDtWaste    = $vPrdDtQtyIdeal - $vPrdDtQty;
				} else {
					$vPrdDtQtyIdeal = 0;
					$vPrdDtWaste    = 0;
				}
				if ($ShowAdditions == 1)
					$vPrdDtiniQty   = (isset($packdt_rows['sbqty']) ? (float)$packdt_rows['sbqty'] : ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd);
				else $vPrdDtiniQty   = 0;
				//If Item Is Non-Stock And PreCosting True Then Get RawMaterial PreCosting
				if ($ItemNonStock == 1 && $vPackDtPreCost == 1)
					$vPrdDtCost = Get_RawMaterialCost($vPrdItemCode, $vPrdDate, $vPrdCurr, $connection);
				else
					$vPrdDtCost = Get_CostPrice($vItemCode, $ItemCurr, $ItemCostMethod, $vPrdDate, $vPrdCurr, $base1, $base2, $connection);
				//$vPrdDtCost = 400;
				// Cost history may not exist for newly registered materials.
				$vPrdDtCost = is_numeric($vPrdDtCost) ? (float)$vPrdDtCost : 0.0;
				$rate_dt = is_numeric($rate_dt) ? (float)$rate_dt : 0.0;
				$rate_dt1 = (is_numeric($rate_dt1) && (float)$rate_dt1 != 0) ? (float)$rate_dt1 : 1.0;
				$rate_dt2 = (is_numeric($rate_dt2) && (float)$rate_dt2 != 0) ? (float)$rate_dt2 : 1.0;
				$vPrdDtCostBase1 = ($vPrdDtCost * $rate_dt) / $rate_dt1;
				$vPrdDtCostBase2 = ($vPrdDtCost * $rate_dt) / $rate_dt2;



				// fbegin($connection);
				// $vPrdDtId = get_nextsequence1('', 'ProductionDt_id', '', $connection);
				// fcommit($connection);

				$querydttr = "select ifnull(max(ProductionDt_id),0) from temp_productiondt where production_id = " . $SPrdId;
				$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
				$rowdttr = mysqli_fetch_row($resdttr);
				$MaxDtId = $rowdttr[0];
				$vPrdDtId = get_nextsequencedt($MaxDtId, $SPrdId, 'temp_production', 'production_dtincr', 'production_id', $connection);


				$vPrdDtQty = is_numeric($vPrdDtQty) ? (float)$vPrdDtQty : 0;
				$vPrdDtQtyIdeal = is_numeric($vPrdDtQtyIdeal) ? (float)$vPrdDtQtyIdeal : 0;
				$vPrdDtWaste = is_numeric($vPrdDtWaste) ? (float)$vPrdDtWaste : 0;
				$vPrdDtiniQty = is_numeric($vPrdDtiniQty) ? (float)$vPrdDtiniQty : 0;
				$vPrdDtaddQty = is_numeric($vPrdDtaddQty) ? (float)$vPrdDtaddQty : 0;
				$vItemChecked = is_numeric($vItemChecked) ? (int)$vItemChecked : 1;
				if (!$asmTx) fbegin($connection);
				$query = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
					" Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
					" ProductionDt_CostBase2, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
					" ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_Checked, Logged_Code, " .
					" productiondt_initialQty, productiondt_addition, ProductionDt_BatchNo";
				if ($SaDtitem_stage != '') $query = $query . ",productiondt_stage";
				$query = $query . ", productiondt_oldItem) ";
				$query = $query . " VALUES ( " . $vPrdDtId . ", " . $SPrdId . ", '" . $vPrdCurr . "', '" . insertMySQLDate($vPrdDate) . "', $vPrdDtProject, $vPrdDtCostCent, '" . $materialWarehouseSql . "', " .
					"          '" .  trim($vItemCode) /*preg_replace("'", "\'", trim($vItemCode))*/ . "',  Null, 0, $vPrdDtQty, $vPrdDtQtyIdeal, $vPrdDtWaste, $vPrdDtCost, $vPrdDtCostBase1, $vPrdDtCostBase2, " .
					"          Null, '" . $vPrdDtItemAcc . "', '" . $vPrdDtDirectStkDbt . "', '" . $vPrdDtDirectStkCrd . "', '" . $vPrdDtDirectStkCur . "', '" . $vPrdDtWasteDbtAcc . "', '" . $vPrdDtWasteCrdAcc . "', " .
					"          $vItemChecked, '" . $_SESSION['useraccount'] . "', $vPrdDtiniQty,$vPrdDtaddQty, " . ($isSbLine ? "'" . mysqli_real_escape_string($connection, $sbBatchNo) . "'" : 'Null');
				if ($SaDtitem_stage != '') $query = $query . ",'$SaDtitem_stage'";
				$query = $query . ",  '" .  trim($vItemCode) /*preg_replace("'", "\'", trim($vItemCode))*/ . "') ";
				//echo $query."<br>";exit;
				$result = mysqli_query($connection, $query);
				//echo $query."<br>";
				//exit;
				if ($result) {
					if (!$asmTx) fcommit($connection);
					if ($isSbLine) {
						$sbSemiInserted = true;
						$sbSemiQty += $vPrdDtQty;
					}
				} else {
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					if (!$asmTx) frollback($connection);
				}
			} else {
				//$ErrorExists = 1;
				$message  = "Qty[$vPrdDtQty] exceeds Existing Qty[$vItemQtyExists] for Item (" . $vItemCode . ")";
				$asmSkipped++;
			}
		} // End Loop Of Packdt

		if ($ErrorExists == 0) {
			//Calculating Master Amounts
			if ($bpSM != '' && $jobCardMaterialQuery === '') bp_sm_apply($connection, $SPrdId, $vPrdItemCode, $vPrdQty, $vPrdQtyIdeal, $bpSM, $bpPack, 'load');
			$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection, $asmTx);
			if ($asmTx && $CalculateResult != '') $ErrorExists = 1;
			$message  = $message . $CalculateResult;
			if ($sbKind === 'open' && $sbSemiInserted) {
				$message = trim('Semi batch ' . $sbBatchNo . ': ' . $sbSemiItem . ' ' . round($sbSemiQty, 4) . ($sbUnit !== '' ? ' ' . $sbUnit : '') . ' is on the grid. ' . $sbOpenMsg
					. (trim((string)$vPrdItemCode) === '' ? ' Select the finished item.' : ' Enter the number of finished containers.'));
			} elseif ($sbSemiItem !== '' && !$sbSemiInserted)
				$message = trim($message . ' The ' . $sbSemiItem . ' line of semi batch ' . $sbBatchNo . ' could not be added. Add it on the grid with batch ' . $sbBatchNo . ' before posting.');
			elseif ($sbSemiInserted && $message === '')
				$message = 'Semi batch ' . $sbBatchNo . ': ' . $sbSemiItem . ' ' . round($sbSemiQty, 4) . ($sbUnit !== '' ? ' ' . $sbUnit : '') . ($sbSemiWh !== '' ? ' from warehouse ' . $sbSemiWh : '') . ' is on the grid.'
					. ($sbKind === 'manual' ? ' No packaging recipe exists for this finished item: add the packaging materials on the grid.' : ' Check the packaging quantities on the grid before posting.');
		}
	}

	if ($asmTx) {
		// Every replacement line must be in: a refused stock check, a missing semi line or any error keeps the previous document.
		if ($ErrorExists == 0 && $asmSkipped == 0 && ($asmSkipLoad || $sbSemiItem === '' || $sbSemiInserted)) {
			fcommit($connection);
		} else {
			frollback($connection);
			$ErrorExists = 1;
			$message = 'The materials were not replaced: ' . trim(strip_tags((string)$message)) . ' The document keeps its previous header and lines.';
		}
		$asmTx = false;
	}
	// load material by project 
	if ($SPrdId != "" && $ErrorExists == 0 && $mode == "loadmaterialsproj") {
		//and date_format(transfer.Transfer_Date,'%Y-%m-%d') <= '".insertMySQLDate($vPrdDate)."'	
		$query_item = " select '' as item_code, '' as qty, '' as price from dual where 1=0 ";
		if ($chk_tr == 1)
			$query_item .= " union select item_code, round(qty, $DecimalBase), price from (
						select item_code, sum(qty) as qty,
						round(MeanCostCur(item_code,now(),if(upper('$vPrdCurr')='$base1', 1,if(upper('$vPrdCurr')='$base2',2, 0)),'$vPrdCurr', if(upper('$vPrdCurr')='$base1', '',if(upper('$vPrdCurr')='$base2','','$vPrdCurr' ))), $DecimalBase) as price
						from (
						select transferdt.item_code as item_code, sum(TransferDt_Quantity)  as qty
						from transferdt
						inner join transfer on transfer.Transfer_Id = transferdt.Transfer_Id
						left join temp_transfer on temp_transfer.Transfer_Id = transfer.Transfer_Id
						where ifnull(temp_transfer.Transfer_Id, -1) = -1 and if('$mat_warehouse' = '', 1=1, TransferDt_WarehouseTo = '$mat_warehouse') 
						and if('$mat_project' = '', 1=1, transferdt.Project_code2 = '$mat_project') 
						group by item_code
						union	
						select transferdt.item_code as item_code, sum(ifnull(TransferDt_Quantity,0)*-1)  as qty
						from transferdt
						inner join transfer on transfer.Transfer_Id = transferdt.Transfer_Id
						left join temp_transfer on temp_transfer.Transfer_Id = transfer.Transfer_Id
						where ifnull(temp_transfer.Transfer_Id, -1) = -1 and if('$mat_warehouse' = '', 1=1, TransferDt_Warehousefrom = '$mat_warehouse') 
						and if('$mat_project' = '', 1=1, transferdt.Project_code1 = '$mat_project') 
						group by item_code
							) as Qitem  group by item_code
					) as Qtr where qty > 0 ";


		$mat_project = "" . $mat_project;
		//echo $query_item;exit;
		$res_item = mysqli_query($connection, $query_item);
		while ($rw_item = mysqli_fetch_array($res_item)) {
			$vItemCode = $rw_item[0];
			$vPrdDtQty = $rw_item[1];

			$queryItemProd = "select round(sum(qty), $DecimalBase) from (
							select productiondt.item_code as item_code, sum(ifnull(ProductionDt_Quantity,0)) as qty
							from productiondt
							inner join production on production.production_id = productiondt.production_id
							left join temp_production on temp_production.production_id = production.production_id
							where productiondt.production_id <> $SPrdId and productiondt.item_code='$vItemCode' and ifnull(temp_production.production_id,-1) = -1
							and if('$mat_project' = '', 1=1, production.Project_code = '$mat_project')
							group by productiondt.item_code
							union
							select temp_productiondt.item_code as item_code, sum(ifnull(ProductionDt_Quantity,0)) as qty
							from temp_productiondt
							inner join temp_production on temp_production.production_id = temp_productiondt.production_id
							where temp_productiondt.item_code='$vItemCode' and temp_productiondt.production_id <> $SPrdId
							and if('$mat_project' = '', 1=1, temp_production.Project_code = '$mat_project')
							group by temp_productiondt.item_code
							) as Qitem";
			//echo $queryItemProd;exit;
			$resItemProd = mysqli_query($connection, $queryItemProd);
			$rowItemProd = mysqli_fetch_row($resItemProd);
			$prodQty = $rowItemProd[0];
			if ($prodQty == '') $prodQty = 0;

			$vPrdDtQty = $vPrdDtQty - $prodQty;

			if ($vPrdDtQty > 0) {

				$vPrdDtCost = $rw_item[2];
				$vPrdDtCostBase1 = ($vPrdDtCost * $rate_dt) / $rate_dt1;
				$vPrdDtCostBase2 = ($vPrdDtCost * $rate_dt) / $rate_dt2;

				if ($DisableIdeal == 0) {
					$vPrdDtQtyIdeal = $vPrdDtQty;
					$vPrdDtWaste    = $vPrdDtQtyIdeal - $vPrdDtQty;
				} else {
					$vPrdDtQtyIdeal = 0;
					$vPrdDtWaste    = 0;
				}
				if ($ShowAdditions == 1)
					$vPrdDtiniQty   = $vPrdDtQty;
				else $vPrdDtiniQty   = 0;

				$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
					" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), Project_Code, CostCent_Code, Item_WarehouseCode " .
					" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
				$sub_result = selectData($connection, $sub_query);
				$ItemVat 	     = $sub_result[0];
				$ItemGroupCode   = $sub_result[1];
				$ItemProd        = $sub_result[2];
				$ItemTTCInc      = $sub_result[3];
				$ItemCurr		 = $sub_result[4];
				$ItemCostMethod  = $sub_result[5];
				$ItemNonStock    = $sub_result[6];
				$ItemProject     = $sub_result[7];
				$ItemCostCent    = $sub_result[8];
				$ItemWarehouse   = $sub_result[9];

				$ItemProject = "" . $ItemProject;
				$ItemCostCent = "" . $ItemCostCent;

				if ($Module_ProjectDt == 1) {
					if ($mat_project == '') {
						if ($ItemProject == '') {
							if ($vPrdProjectCode == '')
								$vPrdDtProject = 'Null';
							else
								$vPrdDtProject = "'" . $vPrdProjectCode . "'";
						} else {
							$vPrdDtProject = "'" . $ItemProject . "'";
						}
					} else {
						$vPrdDtProject = "'" . $mat_project . "'";
					}
				} else {
					if ($vPrdProjectCode == '')
						$vPrdDtProject = 'Null';
					else
						$vPrdDtProject = "'" . $vPrdProjectCode . "'";
				}

				if ($Module_CostCenterDt == 1) {
					if ($ItemCostCent == '') {
						if ($vPrdCostCentCode == '')
							$vPrdDtCostCent = 'Null';
						else
							$vPrdDtCostCent = "'" . $vPrdCostCentCode . "'";
					} else {
						$vPrdDtCostCent = "'" . $ItemCostCent . "'";
					}
				} else {
					if ($vPrdCostCentCode == '')
						$vPrdDtCostCent = 'Null';
					else
						$vPrdDtCostCent = "'" . $vPrdCostCentCode . "'";
				}

				if ($mat_warehouse == '') {
					if ($ItemWarehouse == '') {
						if ($vPrdWhCode == '')
							$vPrdWhCodedt = 'Null';
						else
							$vPrdWhCodedt = "'" . $vPrdWhCode . "'";
					} else $vPrdWhCodedt = "'" . $ItemWarehouse . "'";
				} else $vPrdWhCodedt = "'" . $mat_warehouse . "'";

				$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
					" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
					" FROM transactionsetup " .
					" WHERE Journal_type = 'PD' " .
					" AND Group_code = '" . $ItemGroupCode . "'  ";

				$sub_result = selectData($connection, $sub_query);

				$vTranStpDirectStkDbt = $sub_result[0];
				$vTranStpDirectStkCrd = $sub_result[1];
				$vTranStpDirectStkCur = $sub_result[2];
				$vTranStpWasteDbtAcc  = $sub_result[3];
				$vTranStpWasteCrdAcc  = $sub_result[4];
				$vTranStpWasteDifAcc  = $sub_result[5];
				$vTranStpNonRmVatAcc  = $sub_result[6];
				$vTranStpRmVatAcc     = $sub_result[7];
				$vTranStpNonRmTTCIncAcc  = $sub_result[8];
				$vTranStpRmTTCIncAcc     = $sub_result[9];
				$vTranStpNonRmAcc        = $sub_result[10];
				$vTranStpRmAcc           = $sub_result[11];

				$vPrdDtDirectStkDbt = $vTranStpDirectStkDbt;
				$vPrdDtDirectStkCrd = $vTranStpDirectStkCrd;
				$vPrdDtDirectStkCur = $vTranStpDirectStkCur;
				$vPrdDtWasteDbtAcc  = $vTranStpWasteDbtAcc;
				$vPrdDtWasteCrdAcc  = $vTranStpWasteCrdAcc;

				if ($ItemVat > 0) {
					if ($ItemProd == 1)	$vPrdDtItemAcc = $vTranStpNonRmVatAcc;
					else $vPrdDtItemAcc = $vTranStpRmVatAcc;
				} else {
					if ($ItemProd == 1) {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpNonRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpNonRmAcc;
					} else {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpRmAcc;
					}
				}

				/*$querychk = "select productiondt_id from temp_productiondt
						where production_id = $SPrdId and warehouse_code = $vPrdWhCodedt and item_code = '" . $vItemCode . "'";
				$reschk = mysqli_query($connection, $querychk);
				while ($rwchk = mysqli_fetch_array($reschk)) {
					$pdt_id = $rwchk[0];
					if ($pdt_id != '') {
						$querydel = "delete from temp_productiondt where productiondt_id = $pdt_id; ";
						$resdel = mysqli_query($connection, $querydel);
					}
				}
					*/
				// fbegin($connection);
				// $vPrdDtId = get_nextsequence1('', 'ProductionDt_id', '', $connection);
				// fcommit($connection);

				$querydttr = "select ifnull(max(ProductionDt_id),0) from temp_productiondt where production_id = " . $SPrdId;
				$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
				$rowdttr = mysqli_fetch_row($resdttr);
				$MaxDtId = $rowdttr[0];
				$vPrdDtId = get_nextsequencedt($MaxDtId, $SPrdId, 'temp_production', 'production_dtincr', 'production_id', $connection);

				$getexist = "Select productiondt_id from temp_productiondt
				where item_code = '" . $vItemCode . "' and warehouse_code = $vPrdWhCodedt and production_id = $SPrdId ";
				$exist = mysqli_query($connection, $getexist);
				$exist = mysqli_fetch_array($exist);
				if ($exist[0] == '') {
					$getexist2 = "Select productiondt_id from temp_productiondt
				where item_code = '" . $vItemCode . "' and production_id = $SPrdId ";
					$exist2 = mysqli_query($connection, $getexist2);
					$exist2 = mysqli_fetch_array($exist2);
					if ($exist2[0] != '')  $vPrdDtQtyIdeal = 0;
					fbegin($connection);
					$query = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
						" Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
						" ProductionDt_CostBase2, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
						" ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_Checked, Logged_Code, " .
						" productiondt_initialQty, productiondt_addition, InsertedDetail)";

					$query = $query . " VALUES ( " . $vPrdDtId . ", " . $SPrdId . ", '" . $vPrdCurr . "', '" . insertMySQLDate($vPrdDate) . "', $vPrdDtProject, $vPrdDtCostCent, $vPrdWhCodedt, " .
						"          '" . $vItemCode . "',  Null, 0, $vPrdDtQty, $vPrdDtQtyIdeal, $vPrdDtWaste, $vPrdDtCost, $vPrdDtCostBase1, $vPrdDtCostBase2, " .
						"          Null, '" . $vPrdDtItemAcc . "', '" . $vPrdDtDirectStkDbt . "', '" . $vPrdDtDirectStkCrd . "', '" . $vPrdDtDirectStkCur . "', '" . $vPrdDtWasteDbtAcc . "', '" . $vPrdDtWasteCrdAcc . "', " .
						"          1, '" . $_SESSION['useraccount'] . "', $vPrdDtiniQty, 0, 1 ) ";
					//	echo $query."<br>";exit;
					$result = mysqli_query($connection, $query);
				} else {
					$updquery = "UPDATE temp_productiondt SET ProductionDt_Quantity = $vPrdDtQty where productiondt_id = $exist[0] ";
					$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
				}
				//echo $query."<br>";
				//exit;
				if ($result) {
					fcommit($connection);
				} else {
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} // end if Qty > 0
		} // end while items
		if ($ErrorExists == 0) {
			//Calculating Master Amounts
			$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
			$message  = $message . $CalculateResult;
		} //exit;	
	}
	//Insert Detail Tables
	if ($SPrdId != "" && $SPrdDtId == "" && $ErrorExists == 0 && ($mode == "submitrecord" || $mode == "submitrecord-ajax")) {

		if (empty($txtPrdDtQty))			$txtPrdDtQty = 0;
		if (empty($txtPrdDtQtyIdeal))	    $txtPrdDtQtyIdeal = 0;
		if (empty($txtPrdDtWaste))		    $txtPrdDtWaste = 0;
		if (empty($txtPrdDtCostPrice))	    $txtPrdDtCostPrice = 0;

		if (empty($txtPrdDtExpireDate))		$vPrdDtExpireDate = 'Null';
		else  $vPrdDtExpireDate = "'" . insertMySQLDate($txtPrdDtExpireDate) . "'";

		if ($Module_ProjectDt == 1) {
			if (empty($txtProjectCodeDt))	$ProjectCodeDt = 'Null';
			else	$ProjectCodeDt = "'" . $txtProjectCodeDt . "'";
		} else {
			$ProjectCodeDt = $ProjectCode;
		}

		$txtCostCentCodeDt = "" . $txtCostCentCodeDt;
		if ($Module_CostCenterDt == 1) {
			if ($txtCostCentCodeDt == '')	$CostCentCodeDt = 'Null';
			else	$CostCentCodeDt = "'" . $txtCostCentCodeDt . "'";
		} else {
			$CostCentCodeDt = $CostCentCode;
		}



		$vPrdDtQty       = 0;
		$vPrdDtQtyIdeal  = 0;
		$vPrdDtQtyIni 	 = 0;
		$vPrdDtWaste     = 0;
		$vPrdDtCost      = 0;
		$vPrdDtCostBase1 = 0;
		$vPrdDtCostBase2 = 0;

		$vPrdDtDirectStkDbt = '';
		$vPrdDtDirectStkCrd = '';
		$vPrdDtDirectStkCur = '';
		$vPrdDtWasteDbtAcc  = '';
		$vPrdDtWasteCrdAcc  = '';
		$vPrdDtItemAcc      = '';

		$QtyExistExceeded   = 0;

		if ($olditem == '') $olditem = $txtItemCode;

		$query = " SELECT ifNull(Item_Pack, 0) " .
			" FROM Items WHERE Item_Code = '" . $txtItemCode . "'";
		$result   = selectData($connection, $query);
		$ItemPack = $result[0];


		// Case Not Pack Item
		//if ($lstItemType == "Trading" || $lstItemType == "PromoTrading" || $lstItemType == "Production" || $lstItemType == "NonStock" || $lstItemType == "All") {
		if ($ItemPack != 1) {

			$vPrdDtQty       = $txtPrdDtQty;

			if ($DisableIdeal == 0) {
				//$vPrdDtQtyIdeal  = $txtPrdDtQty; //Ideal Qty Is Equal To Qty On Insert
				$vPrdDtQtyIdeal  = $txtPrdDtQtyIdeal; //Ideal Qty Is Equal To Qty On Insert
				$vPrdDtWaste     = $txtPrdDtWaste;
			} else {
				$vPrdDtQtyIdeal  = 0;
				$vPrdDtWaste     = 0;
			}
			$vPrdDtQtyIni	= $vPrdDtQtyIdeal;
			$vPrdDtCost      = $txtPrdDtCostPrice;
			$vPrdDtCostBase1 = ($vPrdDtCost * $rate_dt) / $rate_dt1;
			$vPrdDtCostBase2 = ($vPrdDtCost * $rate_dt) / $rate_dt2;

			$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
				" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0) " .
				" FROM Items WHERE Item_Code = '" . $txtItemCode . "'";
			$sub_result = selectData($connection, $sub_query);
			$ItemVat 	     = $sub_result[0];
			$ItemGroupCode   = $sub_result[1];
			$ItemProd        = $sub_result[2];
			$ItemTTCInc      = $sub_result[3];
			$ItemCurr		 = $sub_result[4];
			$ItemCostMethod  = $sub_result[5];
			$ItemNonStock    = $sub_result[6];


			//If Item NonStock Is False Then Check On QtyExists For The Item
			if ($ItemNonStock == 0) {
				if ($Module_ExpireDate == 1 && $txtPrdDtBatchNo != "") {
					$sub_query  = " Select QtyExistsByBatchNo('" . $txtItemCode . "', '" . $lstWarehouse . "', '" . $txtPrdDtBatchNo . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
				} else {
					$sub_query  = " Select QtyExistsWSorder('" . $txtItemCode . "', '" . $lstWarehouse . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
				}
				$sub_result = selectData($connection, $sub_query);
				$vItemQtyExists = 0;
				$vItemQtyExists = $sub_result[0];

				$sub_query1 = " Select ifNull(Sum(ifNull(ProductionDt_Quantity,0)),0) FROM Temp_ProductionDt " .
					" Where Item_code = '" . $txtItemCode . "'  And  Warehouse_code = '" . $lstWarehouse . "' And Production_ID = $SPrdId And ProductionDt_ID != ifNull('" . $SPrdDtId . "',0) ";
				if ($Module_ExpireDate == 1 && $txtPrdDtBatchNo != "")
					$sub_query1 = $sub_query1 . " And	ProductionDt_BatchNo = '" . $txtPrdDtBatchNo . "' ";
				$sub_result1 = selectData($connection, $sub_query1);
				if (empty($sub_result1[0])) $sub_result1[0] = 0;

				$vItemQtyExists = $vItemQtyExists - $sub_result1[0];


				if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0)
					$QtyExistExceeded = 1;
			}


			if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

				$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
					" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
					" FROM transactionsetup " .
					" WHERE Journal_type = 'PD' " .
					" AND Group_code = '" . $ItemGroupCode . "'  ";

				$sub_result = selectData($connection, $sub_query);

				$vTranStpDirectStkDbt = $sub_result[0];
				$vTranStpDirectStkCrd = $sub_result[1];
				$vTranStpDirectStkCur = $sub_result[2];
				$vTranStpWasteDbtAcc  = $sub_result[3];
				$vTranStpWasteCrdAcc  = $sub_result[4];
				$vTranStpWasteDifAcc  = $sub_result[5];
				$vTranStpNonRmVatAcc  = $sub_result[6];
				$vTranStpRmVatAcc     = $sub_result[7];
				$vTranStpNonRmTTCIncAcc  = $sub_result[8];
				$vTranStpRmTTCIncAcc     = $sub_result[9];
				$vTranStpNonRmAcc        = $sub_result[10];
				$vTranStpRmAcc           = $sub_result[11];

				$vPrdDtDirectStkDbt = $vTranStpDirectStkDbt;
				$vPrdDtDirectStkCrd = $vTranStpDirectStkCrd;
				$vPrdDtDirectStkCur = $vTranStpDirectStkCur;
				$vPrdDtWasteDbtAcc  = $vTranStpWasteDbtAcc;
				$vPrdDtWasteCrdAcc  = $vTranStpWasteCrdAcc;

				if ($ItemVat > 0) {
					if ($ItemProd == 1)	$vPrdDtItemAcc = $vTranStpNonRmVatAcc;
					else $vPrdDtItemAcc = $vTranStpRmVatAcc;
				} else {
					if ($ItemProd == 1) {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpNonRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpNonRmAcc;
					} else {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpRmAcc;
					}
				}


				$querydttr = "select ifnull(max(ProductionDt_id),0) from temp_productiondt where production_id = " . $SPrdId;
				$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
				$rowdttr = mysqli_fetch_row($resdttr);
				$MaxDtId = $rowdttr[0];
				$vPrdDtId = get_nextsequencedt($MaxDtId, $SPrdId, 'temp_production', 'production_dtincr', 'production_id', $connection);



				// fbegin($connection);
				// $vPrdDtId = get_nextsequence1('', 'ProductionDt_id', '', $connection);
				// fcommit($connection);

				fbegin($connection);
				$query = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
					" Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty,productiondt_initialQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
					" ProductionDt_CostBase2, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
					" ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_ExpireDate, ProductionDt_BatchNo, Logged_Code  ";
				if ($SaDtitem_stage != '') $query = $query . ",productiondt_stage";
				$query = $query . " ,productiondt_oldItem ) " .
					" VALUES ( " . $vPrdDtId . ", " . $SPrdId . ", '" . $vPrdCurr . "', '" . insertMySQLDate($vPrdDate) . "', $ProjectCodeDt, $CostCentCodeDt, '" .  trim($lstWarehouse) /*preg_replace("'", "\'", trim($lstWarehouse))*/ . "', " .
					"          '" . $txtItemCode . "', Null, 0, $vPrdDtQty, $vPrdDtQtyIdeal,$vPrdDtQtyIni, $vPrdDtWaste, $vPrdDtCost, $vPrdDtCostBase1, $vPrdDtCostBase2, " .
					"          '" .  trim($txtPrdDtRemark) /*preg_replace("'", "\'", trim($txtPrdDtRemark))*/ . "', '" . $vPrdDtItemAcc . "', '" . $vPrdDtDirectStkDbt . "', '" . $vPrdDtDirectStkCrd . "', '" . $vPrdDtDirectStkCur . "', " .
					"          '" . $vPrdDtWasteDbtAcc . "', '" . $vPrdDtWasteCrdAcc . "', $vPrdDtExpireDate, '" .  trim($txtPrdDtBatchNo) /*preg_replace("'", "\'", trim($txtPrdDtBatchNo))*/ . "', '" . $_SESSION['useraccount'] . "' ";
				if ($SaDtitem_stage != '') $query = $query . ",'$SaDtitem_stage'";
				$query = $query . " ,'" .  trim($olditem) /*preg_replace("'", "\'", trim($olditem))*/ . "') ";
				//echo $query."<br>";exit;
				$result = mysqli_query($connection, $query);
				//$message= $query."<br>";

				if ($result) {
					fcommit($connection);

					if ($showNonStockItem == 1) NonStuckItem_Recalculation($SPrdId, $base1, $base2, $connection);
				} else {
					$txtPrdDtId  = "";
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} else {
				//$ErrorExists = 1;
				$message  = "Qty[$vPrdDtQty] exceeds Existing Qty[$vItemQtyExists] for Item (" . $txtItemCode . ")";
			}
		}	// End Case Not Pack Item
		else {

			$QtyExistExceeded   = 0;

			$packdt_query = " SELECT Item_Code, Item_CodePackDt, ifNull(PackDt_Quantity,1), PackDt_CostPercentage " .
				" FROM PackDt " .
				" WHERE Item_Code = '" . $txtItemCode . "'  ";

			$packdt_result = mysqli_query($connection, $packdt_query) or die(mysqli_error($connection));
			while ($packdt_rows = mysqli_fetch_array($packdt_result)) {

				$vItemCodePacked = $packdt_rows[0];
				$vItemCode 		 = $packdt_rows[1];
				$vPackDtQty 	 = $packdt_rows[2];
				$vPackDtCostPer  = $packdt_rows[3];

				$vPrdDtQty       = $txtPrdDtQty;

				$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
					" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0) " .
					" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
				$sub_result = selectData($connection, $sub_query);
				$ItemVat 	     = $sub_result[0];
				$ItemGroupCode   = $sub_result[1];
				$ItemProd        = $sub_result[2];
				$ItemTTCInc      = $sub_result[3];
				$ItemCurr		 = $sub_result[4];
				$ItemCostMethod  = $sub_result[5];
				$ItemNonStock    = $sub_result[6];


				//If Item NonStock Is False Then Check On QtyExists For The Item
				if ($ItemNonStock == 0) {
					if ($Module_ExpireDate == 1 && $txtPrdDtBatchNo != "") {
						$sub_query  = " Select QtyExistsByBatchNo('" . $vItemCode . "', '" . $lstWarehouse . "', '" . $txtPrdDtBatchNo . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
					} else {
						$sub_query  = " Select QtyExistsWSorder('" . $vItemCode . "', '" . $lstWarehouse . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
					}
					$sub_result = selectData($connection, $sub_query);
					$vItemQtyExists = 0;
					$vItemQtyExists = $sub_result[0];

					$sub_query1 = " Select ifNull(Sum(ifNull(ProductionDt_Quantity,0)),0) FROM Temp_ProductionDt " .
						" Where Item_code = '" . $vItemCode . "'  And  Warehouse_code = '" . $lstWarehouse . "' And Production_ID = $SPrdId And ProductionDt_ID != ifNull('" . $SPrdDtId . "',0) ";
					if ($Module_ExpireDate == 1 && $txtPrdDtBatchNo != "")
						$sub_query1 = $sub_query1 . " And	ProductionDt_BatchNo = '" . $txtPrdDtBatchNo . "' ";
					$sub_result1 = selectData($connection, $sub_query1);
					if (empty($sub_result1[0])) $sub_result1[0] = 0;

					$vItemQtyExists = $vItemQtyExists - $sub_result1[0];
					$vPrdDtQty      = $vPrdDtQty * $vPackDtQty;

					if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0) {
						$QtyExistExceeded = 1;
						break;
					}
				}
			}

			if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

				fbegin($connection);

				$packdt_query = " SELECT Item_Code, Item_CodePackDt, ifNull(PackDt_Quantity,1), PackDt_CostPercentage " .
					" FROM PackDt " .
					" WHERE Item_Code = '" . $txtItemCode . "'  ";

				$packdt_result = mysqli_query($connection, $packdt_query) or die(mysqli_error($connection));
				while ($packdt_rows = mysqli_fetch_array($packdt_result)) {

					$vItemCodePacked = $packdt_rows[0];
					$vItemCode 		 = $packdt_rows[1];
					$vPackDtQty 	 = $packdt_rows[2];
					$vPackDtCostPer  = $packdt_rows[3];



					$vPrdDtQty       = 0;
					$vPrdDtQtyIdeal  = 0;
					$vPrdDtQtyIni  = 0;
					$vPrdDtWaste     = 0;
					$vPrdDtCost      = 0;
					$vPrdDtCostBase1 = 0;
					$vPrdDtCostBase2 = 0;

					$vPrdDtDirectStkDbt = '';
					$vPrdDtDirectStkCrd = '';
					$vPrdDtDirectStkCur = '';
					$vPrdDtWasteDbtAcc  = '';
					$vPrdDtWasteCrdAcc  = '';
					$vPrdDtItemAcc      = '';

					$QtyExistExceeded   = 0;

					$vPrdDtQty       = $txtPrdDtQty;

					if ($DisableIdeal == 0) {
						$vPrdDtQtyIdeal  = $txtPrdDtQty; //Ideal Qty Is Equal To Qty On Insert
						$vPrdDtWaste     = $txtPrdDtWaste;
					} else {
						$vPrdDtQtyIdeal  = 0;
						$vPrdDtWaste     = 0;
					}
					$vPrdDtCost      = $txtPrdDtCostPrice;

					$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
						" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0) " .
						" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
					$sub_result = selectData($connection, $sub_query);
					$ItemVat 	     = $sub_result[0];
					$ItemGroupCode   = $sub_result[1];
					$ItemProd        = $sub_result[2];
					$ItemTTCInc      = $sub_result[3];
					$ItemCurr		 = $sub_result[4];
					$ItemCostMethod  = $sub_result[5];
					$ItemNonStock    = $sub_result[6];



					$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
						" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
						" FROM transactionsetup " .
						" WHERE Journal_type = 'PD' " .
						" AND Group_code = '" . $ItemGroupCode . "'  ";

					$sub_result = selectData($connection, $sub_query);

					$vTranStpDirectStkDbt = $sub_result[0];
					$vTranStpDirectStkCrd = $sub_result[1];
					$vTranStpDirectStkCur = $sub_result[2];
					$vTranStpWasteDbtAcc  = $sub_result[3];
					$vTranStpWasteCrdAcc  = $sub_result[4];
					$vTranStpWasteDifAcc  = $sub_result[5];
					$vTranStpNonRmVatAcc  = $sub_result[6];
					$vTranStpRmVatAcc     = $sub_result[7];
					$vTranStpNonRmTTCIncAcc  = $sub_result[8];
					$vTranStpRmTTCIncAcc     = $sub_result[9];
					$vTranStpNonRmAcc        = $sub_result[10];
					$vTranStpRmAcc           = $sub_result[11];

					$vPrdDtDirectStkDbt = $vTranStpDirectStkDbt;
					$vPrdDtDirectStkCrd = $vTranStpDirectStkCrd;
					$vPrdDtDirectStkCur = $vTranStpDirectStkCur;
					$vPrdDtWasteDbtAcc  = $vTranStpWasteDbtAcc;
					$vPrdDtWasteCrdAcc  = $vTranStpWasteCrdAcc;

					if ($ItemVat > 0) {
						if ($ItemProd == 1)	$vPrdDtItemAcc = $vTranStpNonRmVatAcc;
						else $vPrdDtItemAcc = $vTranStpRmVatAcc;
					} else {
						if ($ItemProd == 1) {
							if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpNonRmTTCIncAcc;
							else $vPrdDtItemAcc = $vTranStpNonRmAcc;
						} else {
							if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpRmTTCIncAcc;
							else $vPrdDtItemAcc = $vTranStpRmAcc;
						}
					}



					$vPrdDtQty      = $vPrdDtQty * $vPackDtQty;

					if ($DisableIdeal == 0) {
						$vPrdDtQtyIdeal = $vPrdDtQty * $vPackDtQty;
						$vPrdDtWaste    = $vPrdDtWaste * $vPackDtQty;
					} else {
						$vPrdDtQtyIdeal = 0;
						$vPrdDtWaste    = 0;
					}

					$vPrdDtCost      = Get_CostPrice($vItemCode, $ItemCurr, $ItemCostMethod, $vPrdDate, $vPrdCurr, $base1, $base2, $connection);
					//$vPrdDtCost      = 100;
					$vPrdDtCostBase1 = ($vPrdDtCost * $rate_dt) / $rate_dt1;
					$vPrdDtCostBase2 = ($vPrdDtCost * $rate_dt) / $rate_dt2;

					$olditem = $vItemCode;

					$querydttr = "select ifnull(max(ProductionDt_id),0) from temp_productiondt where production_id = " . $SPrdId;
					$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
					$rowdttr = mysqli_fetch_row($resdttr);
					$MaxDtId = $rowdttr[0];
					$vPrdDtId = get_nextsequencedt($MaxDtId, $SPrdId, 'temp_production', 'production_dtincr', 'production_id', $connection);



					// fbegin($connection);
					// $vPrdDtId = get_nextsequence1('', 'ProductionDt_id', '', $connection);
					// fcommit($connection);


					$query = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
						" Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty,productiondt_initialQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
						" ProductionDt_CostBase2, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
						" ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_ExpireDate, ProductionDt_BatchNo, Logged_Code, productiondt_oldItem, InsertedDetail ) " .
						" VALUES ( " . $vPrdDtId . ", " . $SPrdId . ", '" . $vPrdCurr . "', '" . insertMySQLDate($vPrdDate) . "', $ProjectCodeDt, $CostCentCodeDt, '" .  trim($lstWarehouse) /*preg_replace("'", "\'", trim($lstWarehouse))*/ . "', " .
						"          '" . $vItemCode . "',  '" . $vItemCodePacked . "', $vPackDtQty, $vPrdDtQty, $vPrdDtQtyIdeal,$vPrdDtQtyIni, $vPrdDtWaste, $vPrdDtCost, $vPrdDtCostBase1, $vPrdDtCostBase2, " .
						"          '" .  trim($txtPrdDtRemark) /*preg_replace("'", "\'", trim($txtPrdDtRemark))*/ . "', '" . $vPrdDtItemAcc . "', '" . $vPrdDtDirectStkDbt . "', " .
						"          '" . $vPrdDtDirectStkCrd . "', '" . $vPrdDtDirectStkCur . "', '" . $vPrdDtWasteDbtAcc . "', '" . $vPrdDtWasteCrdAcc . "', $vPrdDtExpireDate, '" .  trim($txtPrdDtBatchNo) /*preg_replace("'", "\'", trim($txtPrdDtBatchNo))*/ . "', " .
						"          '" . $_SESSION['useraccount'] . "', ,'" .  trim($olditem) /*preg_replace("'", "\'", trim($olditem))*/ . "', 1 ) ";
					//echo $query."<br>";exit;	
					$result = mysqli_query($connection, $query);
				} // End Loop Of Packdt

				//echo $ErrorExists; echo $message; exit;
				if ($result) {
					fcommit($connection);
					if ($showNonStockItem == 1) NonStuckItem_Recalculation($SPrdId, $base1, $base2, $connection);
				} else {
					$txtPrdDtId = "";
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} else {
				$ErrorExists = 1;
				$message  = "Qty[$vPrdDtQty] exceeds Existing Qty[$vItemQtyExists] for Item (" . $vItemCode . ")";
			}
		} // End CasePack Item

		if ($ErrorExists == 0) {
			//Calculating Master Amounts
			$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
			$message  = $message . $CalculateResult;
		}
	} // End Case Insert In Detail Tables

}


//Edit Detail Tables
else if (($mode == "editdt" || $mode == "editdt-ajax") && $SPrdId != "" && $SPrdDtId != "") {

	$ErrorExists == 0;

	if ($txtItemCode != '') {
		$sub_query = " Select Count(Item_Code) From Items " .
			" Where Item_Code = '" . $txtItemCode . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for Item Code.';
		}
	}
	if ($lstWarehouse != '') {
		$sub_query = " Select Count(Warehouse_Code) From Warehouse " .
			" Where Warehouse_Code = '" . $lstWarehouse . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for Warehouse Code.';
		}
	}
	if ($txtProjectCodeDt != '') {
		$sub_query = " Select Count(Project_Code) From Project " .
			" Where Project_Code = '" . $txtProjectCodeDt . "' and ifnull(project_blocked,0) = 0 ";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for Detail Project Code.';
		}
	}
	$txtCostCentCodeDt = "" . $txtCostCentCodeDt;
	if ($txtCostCentCodeDt != '') {
		$sub_query = " Select Count(Costcent_code) From Costcent " .
			" Where Costcent_code = '" . $txtCostCentCodeDt . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for Detail Costcenter Code.';
		}
	}

	if ($ErrorExists == 0) {

		if (empty($txtPrdDtQty))		$txtPrdDtQty = 0;
		if (empty($txtPrdDtQtyIdeal))   $txtPrdDtQtyIdeal = 0;
		if (empty($txtPrdDtWaste))	    $txtPrdDtWaste = 0;
		if (empty($txtPrdDtCostPrice))  $txtPrdDtCostPrice = 0;

		if (empty($txtPrdDtExpireDate))		$vPrdDtExpireDate = 'Null';
		else  $vPrdDtExpireDate = "'" . insertMySQLDate($txtPrdDtExpireDate) . "'";

		if ($Module_ProjectDt == 1) {
			if (empty($txtProjectCodeDt))	$ProjectCodeDt = 'Null';
			else	$ProjectCodeDt = "'" . $txtProjectCodeDt . "'";
		}
		if ($Module_CostCenterDt == 1) {
			if ($txtCostCentCodeDt == '')	$CostCentCodeDt = 'Null';
			else	$CostCentCodeDt = "'" . $txtCostCentCodeDt . "'";
		}

		if ($productionchecked == '') $productionchecked = 0;

		$vPrdDtQty       = 0;
		$vPrdDtQtyIdeal  = 0;
		$vPrdDtWaste     = 0;
		$vPrdDtCost      = 0;
		$vPrdDtCostBase1 = 0;
		$vPrdDtCostBase2 = 0;

		$vPrdDtDirectStkDbt = '';
		$vPrdDtDirectStkCrd = '';
		$vPrdDtDirectStkCur = '';
		$vPrdDtWasteDbtAcc  = '';
		$vPrdDtWasteCrdAcc  = '';
		$vPrdDtItemAcc      = '';


		$QtyExistExceeded   = 0;

		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $PPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $PPrdCurr . "' )";
		$result = selectData($connection, $query);
		$rate_dt = $result[0];

		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
		$result = selectData($connection, $query);
		$rate_dt1 = $result[0];

		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
		$result = selectData($connection, $query);
		$rate_dt2 = $result[0];

		$vPrdDtQty       = $txtPrdDtQty;
		$vPrdDtWaste     = $txtPrdDtWaste;
		$vPrdDtCost      = $txtPrdDtCostPrice;

		$vPrdDtCostBase1 = ($vPrdDtCost * $rate_dt) / $rate_dt1;
		$vPrdDtCostBase2 = ($vPrdDtCost * $rate_dt) / $rate_dt2;

		$productiondt_initialQty = $SaDtiniQty;
		$productiondt_addition = $SaDtaddQty;

		if ($productiondt_initialQty == '')
			$productiondt_initialQty = $vPrdDtQty;
		if ($productiondt_addition == '')
			$productiondt_addition = 0;

		$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
			" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0) " .
			" FROM Items WHERE Item_Code = '" . $txtItemCode . "'";
		$sub_result = selectData($connection, $sub_query);
		$ItemVat 	     = $sub_result[0];
		$ItemGroupCode   = $sub_result[1];
		$ItemProd        = $sub_result[2];
		$ItemTTCInc      = $sub_result[3];
		$ItemCurr		 = $sub_result[4];
		$ItemCostMethod  = $sub_result[5];
		$ItemNonStock    = $sub_result[6];


		//If Item NonStock Is False Then Check On QtyExists For The Item
		if ($ItemNonStock == 0) {
			if ($Module_ExpireDate == 1 && $txtPrdDtBatchNo != "") {
				$sub_query  = " Select QtyExistsByBatchNo('" . $txtItemCode . "', '" . $lstWarehouse . "', '" . $txtPrdDtBatchNo . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
			} else {
				$sub_query  = " Select QtyExistsWSorder('" . $txtItemCode . "', '" . $lstWarehouse . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
			}
			$sub_result = selectData($connection, $sub_query);
			$vItemQtyExists = 0;
			$vItemQtyExists = $sub_result[0];

			$sub_query1 = " Select ifNull(Sum(ifNull(ProductionDt_Quantity,0)),0) FROM Temp_ProductionDt " .
				" Where Item_code = '" . $txtItemCode . "'  And  Warehouse_code = '" . $lstWarehouse . "' And Production_ID = $SPrdId And ProductionDt_ID != ifNull('" . $SPrdDtId . "',0) ";
			if ($Module_ExpireDate == 1 && $txtPrdDtBatchNo != "")
				$sub_query1 = $sub_query1 . " And	ProductionDt_BatchNo = '" . $txtPrdDtBatchNo . "' ";
			$sub_result1 = selectData($connection, $sub_query1);
			if (empty($sub_result1[0])) $sub_result1[0] = 0;

			$vItemQtyExists = $vItemQtyExists - $sub_result1[0];


			if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0)
				$QtyExistExceeded = 1;
		}



		if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

			fbegin($connection);

			$query = " UPDATE temp_productiondt SET Item_Code = '" .  trim($txtItemCode) /*preg_replace("'", "\'", trim($txtItemCode))*/ . "', " .
				" ProductionDt_Quantity = $vPrdDtQty, ProductionDt_Waste = $vPrdDtWaste, " .
				" ProductionDt_Cost = $vPrdDtCost, ProductionDt_CostBase1 = $vPrdDtCostBase1, ProductionDt_CostBase2 = $vPrdDtCostBase2, " .
				" ProductionDt_Remark = '" .  trim($txtPrdDtRemark) /*preg_replace("'", "\'", trim($txtPrdDtRemark))*/ . "', " .
				" ProductionDt_ExpireDate = $vPrdDtExpireDate, Warehouse_code = '$lstWarehouse', ProductionDt_BatchNo = '" .  trim($txtPrdDtBatchNo) /*preg_replace("'", "\'", trim($txtPrdDtBatchNo))*/ . "', " .
				" ProductionDt_Checked = $productionchecked ";

			if ($Module_ProjectDt == 1)
				$query = $query . ", Project_Code = $ProjectCodeDt ";
			if ($Module_CostCenterDt == 1)
				$query = $query . ", CostCenter_Code = $CostCentCodeDt ";
			if ($ShowAdditions == 1) {
				$query = $query . ", productiondt_initialQty = $productiondt_initialQty ";
				$query = $query . ", productiondt_addition = $productiondt_addition ";
			}
			if ($SaDtitem_stage != '') $query = $query . ",productiondt_stage='$SaDtitem_stage'";
			$query = $query . " , productiondt_oldItem = '" .  trim($olditem) /*preg_replace("'", "\'", trim($olditem))*/ . "'  Where ProductionDt_ID = " . $SPrdDtId;


			//echo $query; exit;
			$result = mysqli_query($connection, $query);
			if ($result) {
				fcommit($connection);

				if ($showNonStockItem == 1) NonStuckItem_Recalculation($SPrdId, $base1, $base2, $connection);
				//Calculating Master Amounts
				$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
				$message  = $message . $CalculateResult;
			} else {
				$message  = mysqli_error($connection);
				frollback($connection);
			}
		} else {
			//$ErrorExists = 1;
			$message  = "Qty[$vPrdDtQty] exceeds Existing Qty[$vItemQtyExists] for Item (" . $txtItemCode . ")";
		}
	}
}

//Delete Detail Mode
else if ($mode == "deletedt" && $SPrdDtId != "") {

	$AllowDelete = 1;
	$message  = '';


	//If No Constraints Exists On Delete
	if ($AllowDelete == 1) {

		$ErrorExists    = 0;


		if (!isset($txtCurr))
			$txtCurr = $base1;

		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $txtCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $txtCurr . "' )";
		$result = selectData($connection, $query);
		$rate_dt = $result[0];

		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
		$result = selectData($connection, $query);
		$rate_dt1 = $result[0];

		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
		$result = selectData($connection, $query);
		$rate_dt2 = $result[0];




		$querypack = " SELECT ProductionDt.Item_CodePacked, ProductionDt.Item_code " .
			" FROM Temp_ProductionDt As ProductionDt " .
			" Where ProductionDt.ProductionDt_ID = " . $SPrdDtId;


		$resultpack = mysqli_query($connection, $queryPack);
		$rowspack = mysqli_fetch_array($resultpack);
		$vItemCodePacked = $rowspack[0];

		fbegin($connection);

		// Item Not Packed
		if ($vItemCodePacked == '') {


			// Delete From TempProductionDt For Selected Record
			$query = " DELETE FROM Temp_ProductionDt " .
				" WHERE ProductionDt_id = " . $SPrdDtId;
			//" And Logged_Code = '".$_SESSION['useraccount']."' ";

			if (!updateData($connection, $query, true)) {
				$message  = mysqli_error($connection);
				$ErrorExists = 1;
				frollback($connection);
			} else {
				fcommit($connection);
			}
		}
		// Item Packed Case
		else {

			$message = '';

			$querydt = " Select ProductionDt_ID, ProductionDt.Item_CodePacked, ProductionDt.Item_code  " .
				" From Temp_ProductionDt As ProductionDt  " .
				" Where ProductionDt.Production_ID = " . $SPrdId .
				" And ProductionDt.Item_CodePacked =  '" . $vItemCodePacked . "'  ";


			$resultdt = mysqli_query($connection, $querydt) or die(mysqli_error($connection));
			while ($rowsdt = mysqli_fetch_array($resultdt)) {

				$vPrdDtId =	$rowsdt[0];


				// Delete From TempProductionDt For Selected Record
				$query = " DELETE FROM Temp_ProductionDt " .
					" WHERE ProductionDt_id = " . $vPrdDtId;


				if (!updateData($connection, $query, true)) {
					$message  = mysqli_error($connection);
					$ErrorExists = 1;
					frollback($connection);
				}
			}

			if ($ErrorExists == 0)
				fcommit($connection);
		} // End Item Packed Case

		if ($ErrorExists == 0) {
			if ($Module_BiscuitPacking == 1 && bp_show_unit2($connection)) {
				$bpT = mysqli_query($connection, "select sum(ifnull(productiondt_ItemUnit2Qty,0)), sum(ifnull(ProductionDt_Quantity,0)) from temp_productiondt where production_id=" . sprintf('%.0f', (float)$SPrdId));
				$bpTw = $bpT ? mysqli_fetch_row($bpT) : array(0, 0);
				mysqli_query($connection, "update temp_production set Quantity_Ill = " . (float)$bpTw[1] . ", production_totUnit2Qty = " . (float)$bpTw[0] . " where production_id=" . sprintf('%.0f', (float)$SPrdId));
			}

			if ($showNonStockItem == 1) NonStuckItem_Recalculation($SPrdId, $base1, $base2, $connection);
			//Calculating Master Amounts
			$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
			$message  = $message . $CalculateResult;
		} // End If No Error Exists 


	} // End If No Constraints Found On Delete


} else if ($mode == "editqty" && $SPrdId != '') {

	$sub_query = " Select Production.Currency_Code, Date_Format(Production_Date,'%d/%m/%Y') As Production_Date, " .
		" Production.Item_Code, Production.Warehouse_Code " .
		" From Temp_Production As Production  " .
		" Where Production.Production_ID = '" . $SPrdId . "' ";
	$sub_result = selectData($connection, $sub_query);
	$vPrdCurr      = $sub_result[0];
	$vPrdDate      = $sub_result[1];
	$vPrdItemCode  = $sub_result[2];
	$vPrdWhCode    = $sub_result[3];
	$vPrdQty       = $QItemQty;

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' )";
	$result = selectData($connection, $query);
	$rate_dt = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
	$result = selectData($connection, $query);
	$rate_dt1 = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
	$result = selectData($connection, $query);
	$rate_dt2 = $result[0];

	$jobCardId = isset($_POST['productionjobcard_id']) ? (int)$_POST['productionjobcard_id'] : 0;
	if ($jobCardId > 0) {
		$jcError = asmjc_scale_snapshot($connection, $jobCardId, $SPrdId, $vPrdQty, 0, $PRODMODE, $DisableIdeal, 'edit', "Production_Quantity=" . asmjc_dec($vPrdQty));
		if ($jcError !== '') { $ErrorExists = 1; $message = $jcError; }
	} else {
	fbegin($connection);

	$sub_query = " UPDATE Temp_Production SET  " .
		" Production_Quantity = $vPrdQty " .
		" Where Production_ID = '" . $SPrdId . "'";

	//echo $sub_query; exit;
	$sub_result = mysqli_query($connection, $sub_query);

	$packdt_query = " SELECT PackDt.Item_Code, PackDt.Item_CodePackDt, ifNull(PackDt.PackDt_Quantity,1), PackDt.PackDt_CostPercentage " .
		" , ifNull(Item_QtyToBeProduced, 1) " .
		" FROM PackDt " .
		" INNER JOIN Temp_ProductionDt on Temp_ProductionDt.Item_Code = PackDt.Item_CodePackDt " .
		" INNER JOIN items on items.Item_Code = PackDt.Item_Code " .
		" WHERE PackDt.Item_Code = '" . $vPrdItemCode . "'  ";
	$asmRecipeChange = asm_recipe_change_sql($connection, $vPrdItemCode, $vPrdDate, $SPrdId);
	if ($asmRecipeChange !== '') $packdt_query = $asmRecipeChange;

	$packdt_result = mysqli_query($connection, $packdt_query) or die(mysqli_error($connection));
	while ($packdt_rows = mysqli_fetch_array($packdt_result)) {

		$vItemCodePacked = $packdt_rows[0];
		$vItemCode       = $packdt_rows[1];
		$vPackDtQty      = $packdt_rows[2];
		$vPackDtCostPer  = $packdt_rows[3];
		$ItemQtyToBeProd = $packdt_rows[4];

		$vPrdDtQty       = 0;
		$vPrdDtQtyIdeal  = 0;
		$vPrdDtWaste     = 0;
		$vPrdDtCost      = 0;
		$vPrdDtCostBase1 = 0;
		$vPrdDtCostBase2 = 0;

		$QtyExistExceeded   = 0;

		$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
			" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0) " .
			" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
		$sub_result = selectData($connection, $sub_query);
		$ItemVat 	     = $sub_result[0];
		$ItemGroupCode   = $sub_result[1];
		$ItemProd        = $sub_result[2];
		$ItemTTCInc      = $sub_result[3];
		$ItemCurr		 = $sub_result[4];
		$ItemCostMethod  = $sub_result[5];
		$ItemNonStock    = $sub_result[6];
		//nabil $ItemQtyToBeProd = $sub_result[7];
		//$ItemQtyToBeProd =1;
		//ECHO "XXXXX4";
		//EXIT;		

		//If Item NonStock Is False Then Check On QtyExists For The Item
		if ($ItemNonStock == 0) {
			$sub_query  = " Select QtyExistsWSorder('" . $vItemCode . "', '" . $vPrdWhCode . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
			$sub_result = selectData($connection, $sub_query);
			$vItemQtyExists = 0;
			$vItemQtyExists = $sub_result[0];

			$vPrdDtQty      = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;


			if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0)
				$QtyExistExceeded = 1;
		}

		if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

			$vPrdDtQty      = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;

			if ($DisableIdeal == 0) {
				$vPrdDtQtyIdeal = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;
				$vPrdDtWaste    = $vPrdDtQtyIdeal - $vPrdDtQty;
			} else {
				$vPrdDtQtyIdeal = 0;
				$vPrdDtWaste    = 0;
			}

			$vPrdDtCost = Get_CostPrice($vItemCode, $ItemCurr, $ItemCostMethod, $vPrdDate, $vPrdCurr, $base1, $base2, $connection);
			//$vPrdDtCost = 200;	
			$vPrdDtCostBase1 = ($vPrdDtCost * $rate_dt) / $rate_dt1;
			$vPrdDtCostBase2 = ($vPrdDtCost * $rate_dt) / $rate_dt2;


			fbegin($connection);
			$query = " UPDATE temp_productiondt SET " .
				" ProductionDt_Quantity = $vPrdDtQty, ProductionDt_IdealQty = $vPrdDtQtyIdeal, " .
				" ProductionDt_Waste = $vPrdDtWaste, ProductionDt_Cost =  $vPrdDtCost, " .
				" ProductionDt_CostBase1 = $vPrdDtCostBase1, ProductionDt_CostBase2 = $vPrdDtCostBase2 " .
				" WHERE Production_ID = '" . $SPrdId . "' " .
				" AND Item_code = '" . $vItemCode . "'";

			$result = mysqli_query($connection, $query);
			//echo $query."<br>";

			if ($result) {
				fcommit($connection);
			} else {
				$ErrorExists = 1;
				$message  = mysqli_error($connection);
				frollback($connection);
			}
		} else {
			//$ErrorExists = 1;
			$message  = "Qty[$vPrdDtQty] exceeds Existing Qty[$vItemQtyExists] for Item (" . $vItemCode . ")";
		}
	} // End Loop Of Packdt
	}

	if ($ErrorExists == 0) {

		//Calculating Master Amounts
		$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
		$message  = $message . $CalculateResult;
	}
}

//Load Sales Order

else if ($mainmode == "loadsorder" && $SPrdId != '') {
	if (!isset($vPrdCurr))
		$vPrdCurr = $base1;

	//echo $SPrdId; exit;
	$vPrdCostCentCode = "" . $vPrdCostCentCode;
	if ($vPrdCostCentCode == '')
		$CostCentCode = 'Null';
	else
		$CostCentCode = "'" . $vPrdCostCentCode . "'";

	if (empty($vPrdProjectCode))
		$ProjectCode = 'Null';
	else
		$ProjectCode = "'" . $vPrdProjectCode . "'";

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' )";
	$result = selectData($connection, $query);
	$rate_dt = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
	$result = selectData($connection, $query);
	$rate_dt1 = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
	$result = selectData($connection, $query);
	$rate_dt2 = $result[0];

	$ErrorExists = 0;
	if ($vPrdCostCentCode != '') {
		$sub_query = " Select Count(Costcent_code) From Costcent " .
			" Where Costcent_code = '" . $vPrdCostCentCode . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) $ErrorExists = 1;
	}
	if ($vPrdProjectCode != '') {
		$sub_query = " Select Count(Project_Code) From Project " .
			" Where Project_Code = '" . $vPrdProjectCode . "' and ifnull(project_blocked,0) = 0 ";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) $ErrorExists = 1;
	}

	if ($ErrorExists == 1)
		$message = 'Load not allowed. Please check for Project/Costcenter Code.';

	$message = '';

	if ($SPrdId != '' && $ErrorExists == 0) {
		// fbegin($connection);
		// $vPrdId = get_nextsequence1('', 'Production_id', '', $connection);
		// fcommit($connection);

		$PSaDate = date("d/m/Y");
		if ($Sequence_ByCostcent == 1) $ProjCostCent = $vPrdCostCentCode;
		else if ($Sequence_ByProject == 1)  $ProjCostCent = $vPrdProjectCode;
		else $ProjCostCent = '';
		fbegin($connection);
		$vPrdId = get_nextsequence1("'" . insertMySQLDate($PSaDate) . "'", 'Production_id', $ProjCostCent, $connection);
		fcommit($connection);


		$queryQty = " select ifNull(SorderDt.SorderDt_Quantity,0) - (ifNull(Q1.QuantityDelivered,0) + ifNull(Q2.QuantityDeliveredTemp,0)) " .
			" from sorderdt " .
			" Left Join ( Select production.RelatedDt_ID, production.Item_code, Sum(ifNull(production.Production_quantity,0)) As QuantityDelivered " .
			"             From production " .
			"             Where (production.RelatedDt_ID != '' or production.RelatedDt_ID Is Not Null)  " .
			"             Group By production.RelatedDt_ID, production.Item_code " .
			"            ) Q1 on Q1.Item_code = SorderDt.Item_code  and Q1.RelatedDt_ID = SorderDt.SorderDt_id " .
			" Left Join ( Select Temp_production.RelatedDt_ID, Temp_production.Item_code, Sum(ifNull(Temp_production.Production_quantity,0)) As QuantityDeliveredTemp " .
			"             From Temp_production " .
			"             Where (Temp_production.RelatedDt_ID != '' or Temp_production.RelatedDt_ID Is Not Null) " .
			"             Group By Temp_production.RelatedDt_ID, Temp_production.Item_code " .
			"            ) Q2 on Q2.Item_code = SorderDt.Item_code  and Q2.RelatedDt_ID = SorderDt.SorderDt_id " .
			" where SorderDt_id = $SPrdId";
		$resultQty = mysqli_query($connection, $queryQty);
		$rowQty = mysqli_fetch_row($resultQty);
		$remainingQty = $rowQty[0];
		if ($Module_ExpireDate == 1 || $Module_Sorderproduction == 1) {
			$vyear  = date('y');
			$vmonth = date('n');
			$queryseq = "select (prod_ref+1) from jfolio where Journal_Date = '$vmonth'";
			$resseq = mysqli_query($connection, $queryseq);
			$rowseq = mysqli_fetch_row($resseq);
			$seqno = $rowseq[0];
			if (strlen($seqno) == 1) $seqno = '00' . $seqno;
			else if (strlen($seqno) == 2) $seqno = '0' . $seqno;
			//$vbacthno = $vmonth."".$seqno."/".$vyear;
			$queryupdatebacth = "update jfolio set prod_ref = prod_ref+1 where Journal_Date='$vmonth'";
			$resupdatebatch = mysqli_query($connection, $queryupdatebacth);
		}
		//else $vbacthno = '0';
		fbegin($connection);
		$query = "insert into temp_production (Production_id, Production_Reference, Production_Date, Item_Code, Warehouse_Code, Production_quantity,Currency_Code, Project_Code, Costcenter_Code, " .
			" Item_UnitCoef, Item_Unit2Qty, User_account, RelatedDt_Id, Client_Code, Production_idealqty, Quantity_Ill, Production_BatchNo, Production_DirectStkCur) " .
			" select $vPrdId, null, now(), Item_code, Warehouse_code, $remainingQty, CURRENCY_cODE, Project_Code, CostCent_Code, " .
			" Item_UnitCoef, Item_Unit2Qty, '" . $_SESSION['useraccount'] . "', $SPrdId, CLIENT_CODE, $remainingQty, $remainingQty, '$vPrdBatchNo', CURRENCY_cODE" .
			" from sorderdt where SorderDt_id = $SPrdId";

		$result = mysqli_query($connection, $query);
		if ($result && !proddiv_save($connection, 'temp_production', $vPrdId)) proddiv_fail($connection, 'The production division could not be saved. Nothing was created.', $PRODDENY);
		if ($result && ($typeMsg = prod_save_type($connection, 'temp_production', $vPrdId, $PRODMODE)) !== '') proddiv_fail($connection, $typeMsg, $PRODDENY);
		//echo $query; exit;	
		$query_item_group_code  = "select item_code as ItemCodeX, Warehouse_Code as WareHouseCodeX, CURRENCY_cODE as CurrencyCodeX from sorderdt where SorderDt_id = $SPrdId";
		//echo $query_item_group_code; exit;
		$result_item_group_code = mysqli_query($connection, $query_item_group_code);
		$row_item_group_code    = mysqli_fetch_array($result_item_group_code);
		extract($row_item_group_code);

		$query_group_code  = "select group_code as ItemGroupCode from items where item_code = '" . $ItemCodeX . "'";
		$result_group_code = mysqli_query($connection, $query_group_code);
		$row_group_code    = mysqli_fetch_array($result_group_code);
		extract($row_group_code);

		$query_item_non_stock  = "select Item_NonStock as ItemNonStock from items where item_code = '" . $ItemCodeX . "'";
		$result_item_non_stock = mysqli_query($connection, $query_item_non_stock);
		$row_item_non_stock    = mysqli_fetch_array($result_item_non_stock);
		extract($row_item_non_stock);

		$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
			" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
			" FROM transactionsetup " .
			" WHERE Journal_type = 'PD' " .
			" AND Group_code = '" . $ItemGroupCode . "'  ";
		//echo $sub_query; exit;			 
		$sub_result = selectData($connection, $sub_query);

		$vTranStpDirectStkDbt = $sub_result[0];
		$vTranStpDirectStkCrd = $sub_result[1];
		$vTranStpDirectStkCur = $sub_result[2];
		$vTranStpWasteDbtAcc  = $sub_result[3];
		$vTranStpWasteCrdAcc  = $sub_result[4];
		$vTranStpWasteDifAcc  = $sub_result[5];
		$vTranStpNonRmVatAcc  = $sub_result[6];
		$vTranStpRmVatAcc     = $sub_result[7];
		$vTranStpNonRmTTCIncAcc  = $sub_result[8];
		$vTranStpRmTTCIncAcc     = $sub_result[9];
		$vTranStpNonRmAcc        = $sub_result[10];
		$vTranStpRmAcc           = $sub_result[11];

		$vPrdDirectStkDbt = $vTranStpDirectStkDbt;
		$vPrdDirectStkCrd = $vTranStpDirectStkCrd;
		$vPrdDirectStkCur = $vTranStpDirectStkCur;
		$vPrdWasteDbtAcc  = $vTranStpWasteDbtAcc;
		$vPrdWasteCrdAcc  = $vTranStpWasteCrdAcc;
		$vPrdWasteDifAcc  = $vTranStpWasteDifAcc;

		$query_update_temp_production  = "update temp_production set Production_DirectStkDbt = '" . $vPrdDirectStkDbt . "',
		                                                             Production_DirectStkCrd = '" . $vPrdDirectStkCrd . "'
										  where production_id = $vPrdId";

		$result_update_temp_production = mysqli_query($connection, $query_update_temp_production);

		if ($result) {
			$SPrdId = $vPrdId;
			fcommit($connection);
		} else {
			$SPrdId = "";
			$vPrdId = "";
			$message  = mysqli_error($connection);
			frollback($connection);
		}
		if ($SPrdId != '') {
			//echo $SPrdId; exit;
			$queryitem = "select item_code from temp_production where production_id = $vPrdId";
			$resultitem = mysqli_query($connection, $queryitem);
			$rwitem = mysqli_fetch_row($resultitem);
			$itemcode = $rwitem[0];
			$vPrdDate     = date("d/m/Y");
			$vPrdItemCode = $ItemCodeX;
			$vPrdWhCode   = $WareHouseCodeX;
			$vPrdCurr     = $CurrencyCodeX;
			$querydt = " select Item_CodePackDt,packdt.Warehouse_Code, PackDt_Quantity,packdt.CURRENCY_CODE,BARCODE, Packdt_cost,
				ifNull(B.Item_QtyToBeProduced, 1), ifNull(PackDt_PreCosting,0) as PackDt_PreCosting
			    from packdt
			    left join items A on A.item_code=packdt.Item_CodePackDt
				left join items B on B.item_code=packdt.Item_Code
			    left join warehouse on warehouse.warehouse_code=packdt.Warehouse_Code
			    where packdt.Item_Code='$itemcode'";
			//echo $querydt; exit;
			$resultdt = mysqli_query($connection, $querydt);
			while ($rwdt = mysqli_fetch_row($resultdt)) {
				$vPackDtPreCost = $rwdt[7];
				$vItem_CodePackDt = $rwdt[0];
				$QtyExistExceeded   = 0;
				$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
					" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0)" .
					" FROM Items WHERE Item_Code = '" . $rwdt[0] . "'";
				$sub_result = selectData($connection, $sub_query);
				$ItemVat 	     = $sub_result[0];
				$ItemGroupCode   = $sub_result[1];
				$ItemProd        = $sub_result[2];
				$ItemTTCInc      = $sub_result[3];
				$ItemCurr		 = $sub_result[4];
				$ItemCostMethod  = $sub_result[5];
				$ItemNonStock    = $sub_result[6];


				$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
					" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
					" FROM transactionsetup " .
					" WHERE Journal_type = 'PD' " .
					" AND Group_code = '" . $ItemGroupCode . "'  ";
				//echo $sub_query; exit;			 
				$sub_result = selectData($connection, $sub_query);

				$vTranStpDirectStkDbt = $sub_result[0];
				$vTranStpDirectStkCrd = $sub_result[1];
				$vTranStpDirectStkCur = $sub_result[2];
				$vTranStpWasteDbtAcc  = $sub_result[3];
				$vTranStpWasteCrdAcc  = $sub_result[4];
				$vTranStpWasteDifAcc  = $sub_result[5];
				$vTranStpNonRmVatAcc  = $sub_result[6];
				$vTranStpRmVatAcc     = $sub_result[7];
				$vTranStpNonRmTTCIncAcc  = $sub_result[8];
				$vTranStpRmTTCIncAcc     = $sub_result[9];
				$vTranStpNonRmAcc        = $sub_result[10];
				$vTranStpRmAcc           = $sub_result[11];

				$vPrdDirectStkDbt = $vTranStpDirectStkDbt;
				$vPrdDirectStkCrd = $vTranStpDirectStkCrd;
				$vPrdDirectStkCur = $vTranStpDirectStkCur;
				$vPrdWasteDbtAcc  = $vTranStpWasteDbtAcc;
				$vPrdWasteCrdAcc  = $vTranStpWasteCrdAcc;
				$vPrdWasteDifAcc  = $vTranStpWasteDifAcc;

				if ($ItemVat > 0) {
					if ($ItemProd == 1)	$vPrdDtItemAcc = $vTranStpNonRmVatAcc;
					else $vPrdDtItemAcc = $vTranStpRmVatAcc;
				} else {
					if ($ItemProd == 1) {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpNonRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpNonRmAcc;
					} else {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpRmAcc;
					}
				}

				$querysetup = " select DecimalBase, DecimalBase1, DecimalBase2, base1, base2, grid_color1, grid_color2 from setup ";
				$resultsetup = mysqli_query($connection, $querysetup) or die(mysqli_error($connection));
				while ($rowsetup = mysqli_fetch_array($resultsetup)) {
					extract($rowsetup);
				}

				$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' )";
				$result = selectData($connection, $query);
				$rate_dt = $result[0];

				$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
				$result = selectData($connection, $query);
				$rate_dt1 = $result[0];

				$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
				$result = selectData($connection, $query);
				$rate_dt2 = $result[0];

				/*
				echo $vPrdItemCode."<br>";
				echo $vPrdDate."<br>";
				echo $vPrdCurr."<br>";
				echo $connection."<br><br>";
				
				echo $vItem_CodePackDt."<br>";
				echo $ItemCurr."<br>";
				echo $ItemCostMethod."<br>";
				echo $base1."<br>";
				echo $base2."<br>";
				exit;
				*/


				if ($ItemNonStock == 1 && $vPackDtPreCost == 1) {
					//echo "test1";
					$vPrdDtCost = Get_RawMaterialCost($vPrdItemCode, $vPrdDate, $vPrdCurr, $connection);
				} else {
					//echo "test2<br>";
					$vPrdDtCost = Get_CostPrice($vItem_CodePackDt, $vPrdCurr, $ItemCostMethod, $vPrdDate, $vPrdCurr, $base1, $base2, $connection);
				}
				//echo $vPrdCurr."<br>";
				//echo $vPrdDtCost;exit;
				//exit;
				$vPrdDtCostBase1 = ($vPrdDtCost * $rate_dt) / $rate_dt1;
				$vPrdDtCostBase2 = ($vPrdDtCost * $rate_dt) / $rate_dt2;
				//echo "xxxx".$ItemNonStock	;
				$vPrdDtQty      = ($rwdt[2]) / $rwdt[6];
				if ($ItemNonStock == 0) {
					$sub_query  = " Select QtyExistsWSorder('" . $rwdt[0] . "', '" . $rwdt[1] . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
					$sub_result = selectData($connection, $sub_query);
					$vItemQtyExists = 0;
					$vItemQtyExists = $sub_result[0];

					$vPrdDtQty      = ($remainingQty * $rwdt[2]) / $rwdt[6];
					//echo "xxxx".$remainingQty;
					//echo 	$remainingQty;
					if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0)
						$QtyExistExceeded = 1;
				}

				if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

					if ($DisableIdeal == 0) {
						$vPrdDtQtyIdeal = ($remainingQty * $rwdt[2]) / $rwdt[6];
					} else {
						$vPrdDtQtyIdeal = 0;
					}
					if (empty($Actual_Zero) || !isset($Actual_Zero))
						$Actual_Zero = 0;

					if ($Actual_Zero == 1) $actualqty = 0;
					else if ($Actual_Zero == 0) $actualqty = $vPrdDtQty;
					//	echo "x".$vPrdDtQty;
					// fbegin($connection);
					// $vPrddtId = get_nextsequence1('', 'ProductionDt_id', '', $connection);
					// fcommit($connection);


					$querydttr = "select ifnull(max(ProductionDt_id),0) from temp_productiondt where production_id = " . $SPrdId;
					$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
					$rowdttr = mysqli_fetch_row($resdttr);
					$MaxDtId = $rowdttr[0];
					$vPrddtId = get_nextsequencedt($MaxDtId, $SPrdId, 'temp_production', 'production_dtincr', 'production_id', $connection);

					fbegin($connection);
					$queryins = " insert into temp_productiondt (ProductionDt_id,Production_id,Production_Date,Item_Code,Warehouse_Code,ProductionDt_Quantity,Currency_Code,Productiondt_idealqty, ProductionDt_cost, ProductionDt_CostBase1, ProductionDt_CostBase2, Productiondt_ItemAccount,ProductionDt_DirectStkCur, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd) " .
						" values " .
						" ($vPrddtId,$SPrdId,now(), '$rwdt[0]','$rwdt[1]',$actualqty, '$vPrdCurr', $vPrdDtQtyIdeal, '" . $vPrdDtCost . "', '" . $vPrdDtCostBase1 . "', '" . $vPrdDtCostBase2 . "', '" . $vPrdDtItemAcc . "', '" . $vPrdCurr . "', '" . $vPrdDirectStkDbt . "', '" . $vPrdDirectStkCrd . "') ";
					//	echo $queryins;exit;
					$resultins = mysqli_query($connection, $queryins);
					if ($resultins) {
						$sum_temp_productiondt    = "select sum(ProductionDt_cost) as TotalProduction, sum(ProductionDt_CostBase1) as TotalProduction1, sum(ProductionDt_CostBase2) as TotalProduction2
			                             from temp_productiondt
									     where production_id = '" . $SPrdId . "'";
						$result_temp_productiondt = mysqli_query($connection, $sum_temp_productiondt);
						$row_temp_productiondt    = mysqli_fetch_array($result_temp_productiondt);
						extract($row_temp_productiondt);

						//echo $TotalProduction."<br>";
						//echo $TotalProduction1."<br>";
						//echo $TotalProduction2."<br>";exit;

						$update_total_production = "update temp_production set Production_Total = '" . $TotalProduction . "',
			                                                  Production_TotalBase1 = '" . $TotalProduction1 . "',
															  Production_TotalBase2 = '" . $TotalProduction2 . "'
															  where production_id = '" . $SPrdId . "'";

						//echo $update_total_production; exit;
						$result_total_production = mysqli_query($connection, $update_total_production);

						fcommit($connection);
					} else {
						$vPrddtId = "";
						$message  = mysqli_error($connection);
						frollback($connection);
					}
				}
			} //echo $querydt;exit;

		}
		//echo $ErrorExists; exit;

	}
}
//Load Data From PreProduction 
else if ($mode == "" && $mainmode == "updateinfo" && $SPrdId != "") {
	if ($txtpackingdt_amountStrd == '') $txtpackingdt_amountStrd = 0;
	if ($txtpackingdt_nbrStrd == '') $txtpackingdt_nbrStrd = 0;
	if ($txtpackingdt_amountAct == '') $txtpackingdt_amountAct = 0;
	if ($txtpackingdt_nbrAct == '') $txtpackingdt_nbrAct = 0;
	if ($txtpackingdt_amountAct2 == '') $txtpackingdt_amountAct2 = 0;
	if ($txtpackingdt_nbrAct2 == '') $txtpackingdt_nbrAct2 = 0;
	if ($txttotalSum == '') $txttotalSum = 0;

	if ($txtprodshadeact != '')		$txtprodshadeact = "'" . $txtprodshadeact . "'";
	else $txtprodshadeact = "NULL";

	if ($txtprodstrengthact != '')		$txtprodstrengthact = "'" . $txtprodstrengthact . "'";
	else $txtprodstrengthact = "NULL";

	if ($txtproduction_prevBatchno != '') $txtproduction_prevBatchno = "'" . $txtproduction_prevBatchno . "'";
	else $txtproduction_prevBatchno = "NULL";

	if ($txtproduction_referenceStd != '')		$txtproduction_referenceStd = "'" . $txtproduction_referenceStd . "'";
	else $txtproduction_referenceStd = "NULL";

	if ($txtproduction_viscosityDirect != '')		$txtproduction_viscosityDirect = "'" . $txtproduction_viscosityDirect . "'";
	else $txtproduction_viscosityDirect = "NULL";

	if ($txtproduction_viscosityReduced != '')		$txtproduction_viscosityReduced = "'" . $txtproduction_viscosityReduced . "'";
	else $txtproduction_viscosityReduced = "NULL";

	if ($txtproduction_gloss != '')		$txtproduction_gloss = "'" . $txtproduction_gloss . "'";
	else $txtproduction_gloss = "NULL";

	if ($txtproduction_Adhesion != '')		$txtproduction_Adhesion = "'" . $txtproduction_Adhesion . "'";
	else $txtproduction_Adhesion = "NULL";

	if ($txtproduction_Alkali != '')		$txtproduction_Alkali = "'" . $txtproduction_Alkali . "'";
	else $txtproduction_Alkali = "NULL";

	if ($txtproduction_scuff != '')		$txtproduction_scuff = "'" . $txtproduction_scuff . "'";
	else $txtproduction_scuff = "NULL";

	$queryupdate = "update temp_production set  ";
	$queryupdate = $queryupdate . "  packingdt_amountStrd='$txtpackingdt_amountStrd' ";
	$queryupdate = $queryupdate . " , packingdt_nbrStrd='$txtpackingdt_nbrStrd' ";

	$queryupdate = $queryupdate . " , packingdt_amountAct='$txtpackingdt_amountAct' ";
	$queryupdate = $queryupdate . " , packingdt_nbrAct='$txtpackingdt_nbrAct' ";

	$queryupdate = $queryupdate . " , packingdt_amountAct2='$txtpackingdt_amountAct2' ";
	$queryupdate = $queryupdate . " , packingdt_nbrAct2='$txtpackingdt_nbrAct2' "
		. " , production_shadeAct=$txtprodshadeact "
		. " , production_strengthAct=$txtprodstrengthact "
		. " , production_prevBatchno=$txtproduction_prevBatchno "
		. " , production_referenceStd=$txtproduction_referenceStd "
		. " , production_viscosityDirect=$txtproduction_viscosityDirect "
		. " , production_viscosityReduced=$txtproduction_viscosityReduced "
		. " , production_gloss=$txtproduction_gloss "
		. " , production_Adhesion=$txtproduction_Adhesion "
		. " , production_Alkali=$txtproduction_Alkali "
		. " , production_scuff=$txtproduction_scuff "
		. " , Quantity_Ill='$txttotalSum' ";


	$queryupdate = $queryupdate . " where Production_id=$SPrdId ";
	//echo $queryupdate; exit;
	$resupdate = mysqli_query($connection, $queryupdate);

	$queryUphead = "update temp_production set  ";

	if ($newbatchno != '') $queryUphead = $queryUphead . " Production_BatchNo = '$newbatchno' ";
	else $queryUphead = $queryUphead . " Production_BatchNo = NULL ";
	if ($newRemark != '') $queryUphead = $queryUphead . ",Production_Remark = '$newRemark' ";
	$queryUphead = $queryUphead . "  where Production_id = $SPrdId " .
		$resUpHead = mysqli_query($connection, $queryUphead);
	//echo $queryUphead;exit;
	header("Location: ./Form_Production_info.php?txtPrdId=" . $SPrdId . "&closeWin=1");
	exit;
} else if ($mode == "" && $mainmode == "loadpreprod" && $SSelectdId != "") {

	$ErrorExists = 0;
	$InsertAllow = 1;


	$sub_query = " Select Production_Id, Item_Code, Warehouse_Code, ifNull(Production_quantity,0), " .
		" Project_Code, Costcenter_Code, Currency_Code, Production_Remark, ifNull(Production_idealqty,0) " .
		" From PreProduction " .
		" Where Production_Id = '" . $SSelectdId . "'";
	$sub_result = selectData($connection, $sub_query);
	$vPrePrdID	  = $sub_result[0];
	$vPrdItemCode = $sub_result[1];

	if ($vPrePrdID != "" && $SPrdId == "") {
		//Insert Master Table

		$vPrdDate         = displayToday();
		$vPrdExpireDate   = '';
		$vPrdBatchNo      = '';
		$vPrdWhCode		  = $sub_result[2];
		$vPrdQty		  = $sub_result[3];
		$vProjectCode	  = $sub_result[4];
		$vCostCentCode	  = $sub_result[5];
		$vPrdCurr         = $sub_result[6];
		$vPrdRemark       = $sub_result[7];
		$vPrdQtyIdeal	  = $sub_result[8];


		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' )";
		$result = selectData($connection, $query);
		$rate_dt = $result[0];

		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
		$result = selectData($connection, $query);
		$rate_dt1 = $result[0];

		$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
		$result = selectData($connection, $query);
		$rate_dt2 = $result[0];



		$vPrdDirectStkDbt = '';
		$vPrdDirectStkCrd = '';
		$vPrdDirectStkCur = '';
		$vPrdWasteDbtAcc  = '';
		$vPrdWasteCrdAcc  = '';
		$vPrdWasteDifAcc  = '';
		$vPrdItemAcc      = '';

		// fbegin($connection);
		// $vPrdId = get_nextsequence1('', 'Production_id', '', $connection);
		// fcommit($connection);

		// $PSaDate = date("d/m/Y");
		if ($Sequence_ByCostcent == 1) $ProjCostCent = $vCostCentCode;
		else if ($Sequence_ByProject == 1)  $ProjCostCent = $vProjectCode;
		else $ProjCostCent = '';
		fbegin($connection);
		$vPrdId = get_nextsequence1("'" . insertMySQLDate($vPrdDate) . "'", 'Production_id', $ProjCostCent, $connection);
		fcommit($connection);


		$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), ifNull(Item_QtyToBeProduced, 1) " .
			" FROM Items WHERE Item_Code = '" . $vPrdItemCode . "'";
		$sub_result = selectData($connection, $sub_query);
		$ItemVat 	     = $sub_result[0];
		$ItemGroupCode   = $sub_result[1];
		$ItemProd        = $sub_result[2];
		$ItemTTCInc      = $sub_result[3];
		$ItemQtyToBeProd = $sub_result[4];
		//ECHO "XXXXX5";
		//EXIT;



		$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
			" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
			" FROM transactionsetup " .
			" WHERE Journal_type = 'PD' " .
			" AND Group_code = '" . $ItemGroupCode . "'  ";

		$sub_result = selectData($connection, $sub_query);

		$vTranStpDirectStkDbt = $sub_result[0];
		$vTranStpDirectStkCrd = $sub_result[1];
		$vTranStpDirectStkCur = $sub_result[2];
		$vTranStpWasteDbtAcc  = $sub_result[3];
		$vTranStpWasteCrdAcc  = $sub_result[4];
		$vTranStpWasteDifAcc  = $sub_result[5];
		$vTranStpNonRmVatAcc  = $sub_result[6];
		$vTranStpRmVatAcc     = $sub_result[7];
		$vTranStpNonRmTTCIncAcc  = $sub_result[8];
		$vTranStpRmTTCIncAcc     = $sub_result[9];
		$vTranStpNonRmAcc        = $sub_result[10];
		$vTranStpRmAcc           = $sub_result[11];

		$vPrdDirectStkDbt = $vTranStpDirectStkDbt;
		$vPrdDirectStkCrd = $vTranStpDirectStkCrd;
		$vPrdDirectStkCur = $vTranStpDirectStkCur;
		$vPrdWasteDbtAcc  = $vTranStpWasteDbtAcc;
		$vPrdWasteCrdAcc  = $vTranStpWasteCrdAcc;
		$vPrdWasteDifAcc  = $vTranStpWasteDifAcc;

		if ($ItemVat > 0) {
			if ($ItemProd == 1)	$vPrdItemAcc = $vTranStpNonRmVatAcc;
			else $vPrdItemAcc = $vTranStpRmVatAcc;
		} else {
			if ($ItemProd == 1) {
				if ($ItemTTCInc == 1) $vPrdItemAcc = $vTranStpNonRmTTCIncAcc;
				else $vPrdItemAcc = $vTranStpNonRmAcc;
			} else {
				if ($ItemTTCInc == 1) $vPrdItemAcc = $vTranStpRmTTCIncAcc;
				else $vPrdItemAcc = $vTranStpRmAcc;
			}
		}


		fbegin($connection);
		$query = " INSERT INTO temp_production (Production_ID, Production_Reference, Production_Date, Production_ExpireDate, Production_Remark, Currency_Code, Project_Code, Costcenter_code, " .
			" Production_Type, Item_code, Warehouse_Code, Production_Quantity, Production_Total, Production_TotalBase1, Production_TotalBase2, " .
			" Production_IdealTotal, Production_idealqty, Journal_Id, Production_BelongsToGroup, Production_Posted, Production_Edit, Production_Reversed, Production_ItemAccount, Production_DirectStkDbt, " .
			" Production_DirectStkCrd, Production_DirectStkCur, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff, PreProduction_id, User_Account, Logged_Code ) " .
			" VALUES ( " . $vPrdId . ", Null, '" . insertMySQLDate($vPrdDate) . "', Null, '" .  trim($vPrdRemark) /*preg_replace("'", "\'", trim($vPrdRemark))*/ . "', '" . $vPrdCurr . "', " .
			"          '" . $vProjectCode . "', '" . $vCostCentCode . "', 'P', '" .  trim($vPrdItemCode) /*preg_replace("'", "\'", trim($vPrdItemCode))*/ . "', '" .  trim($vPrdWhCode) /*preg_replace("'", "\'", trim($vPrdWhCode))*/ . "', $vPrdQty, " .
			"          0, 0, 0, 0, $vPrdQtyIdeal, Null, $FI_BelongsToGrp, 0, 0, 0, '" . $vPrdItemAcc . "', '" . $vPrdDirectStkDbt . "', '" . $vPrdDirectStkCrd . "', '" . $vPrdDirectStkCur . "', " .
			"          '" . $vPrdWasteDbtAcc . "', '" . $vPrdWasteCrdAcc . "', '" . $vPrdWasteDifAcc . "', " . $vPrePrdID . ", '" . $_SESSION['useraccount'] . "', '" . $_SESSION['useraccount'] . "' )";


		$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
		if ($result && !proddiv_save($connection, 'temp_production', $vPrdId)) proddiv_fail($connection, 'The production division could not be saved. Nothing was created.', $PRODDENY);
		if ($result && ($typeMsg = prod_save_type($connection, 'temp_production', $vPrdId, $PRODMODE)) !== '') proddiv_fail($connection, $typeMsg, $PRODDENY);
		//echo $query."<br>";exit;	

		if ($result) {
			$SPrdId = $vPrdId;
			fcommit($connection);
			// insert attribute
			if ($SubItem_Production == 1) {
				$querydt = " insert into temp_transactionattribute(Item_Code, Attribute_code, Attribute_value, transactiondt_id, Transaction_type,Logged_code, transaction_date,transaction_qty, transaction_price, transaction_pricebase1,transaction_pricebase2,Transaction_warehouseCode)
				Select Item_Code, Attribute_code, Attribute_value, $vPrdId, 'PD', '" . $_SESSION['useraccount'] . "', '" . insertMySQLDate($vPrdDate) . "',transaction_qty, transaction_price, transaction_pricebase1,transaction_pricebase2,Transaction_warehouseCode
				from transactionattribute where item_code = '$vPrdItemCode' and Attribute_value is not null and transactiondt_id = $vPrePrdID and Transaction_type = 'PPD' ";

				$result = mysqli_query($connection, $querydt) or die(mysqli_error($connection));
			}
		} else {
			$SPrdId = "";
			$message  = mysqli_error($connection);
			frollback($connection);
		}
	}

	//Insert Detail Tables
	if ($SPrdId != "" && $ErrorExists == 0 && $SSelectdId != "") {


		//Load Items From PreProductionDt 
		$sub_query1 = " Select PreProductionDt.ProductionDt_Id, PreProductionDt.Item_Code, PreProductionDt.Warehouse_Code, " .
			" ifNull(ProductionDt_Quantity,1), ifNull(Productiondt_idealqty,0), Item_Barcode, Item_UnitCoef, Item_Unit2Qty, " .
			" PreProductionDt.Project_Code, PreProductionDt.CostCenter_Code, InsertedDetail " .
			" From PreProductionDt " .
			" Where PreProductionDt.Production_Id = '" . $SSelectdId . "' ";

		$sub_result1 = mysqli_query($connection, $sub_query1) or die(mysqli_error($connection));
		while ($sub_rows1 = mysqli_fetch_array($sub_result1)) {

			$vItemCode       = $sub_rows1[1];
			$vPrdDtWhCode    = $sub_rows1[2];
			$vPrdDtQty       = $sub_rows1[3];
			if ($DisableIdeal == 0) {
				$vPrdDtQtyIdeal  = $vPrdDtQty; //Ideal Qty Is Equal To Qty On Insert
				$vPrdDtWaste     = 0;
			} else {
				$vPrdDtQtyIdeal  = 0;
				$vPrdDtWaste     = 0;
			}

			$vItemBarcode    = $sub_rows1[5];
			$vItemUnitCoef   = $sub_rows1[6];
			$vItemUnit2Qty   = $sub_rows1[7];

			$vProjectCodeDt	  = $sub_rows1[8];
			$vCostCentCodeDt  = $sub_rows1[9];
			$InsertedDetail  = $sub_rows1[10];

			$vPrdDtRemark    = '';
			$vPrdDtOption    = 1;

			$vPrdDtCost      = 0;
			$vPrdDtCostBase1 = 0;
			$vPrdDtCostBase2 = 0;

			$vPrdDtDirectStkDbt = '';
			$vPrdDtDirectStkCrd = '';
			$vPrdDtDirectStkCur = '';
			$vPrdDtWasteDbtAcc  = '';
			$vPrdDtWasteCrdAcc  = '';
			$vPrdDtItemAcc      = '';

			$QtyExistExceeded   = 0;

			$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
				" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0) " .
				" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
			$sub_result = selectData($connection, $sub_query);
			$ItemVat 	     = $sub_result[0];
			$ItemGroupCode   = $sub_result[1];
			$ItemProd        = $sub_result[2];
			$ItemTTCInc      = $sub_result[3];
			$ItemCurr		 = $sub_result[4];
			$ItemCostMethod  = $sub_result[5];
			$ItemNonStock    = $sub_result[6];


			//If Item NonStock Is False Then Check On QtyExists For The Item
			/*if ($ItemNonStock == 0) {
				$sub_query  = " Select QtyExistsWSorder('".$vItemCode."', '".$vPrdDtWhCode."', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
				$sub_result = selectData($connection, $sub_query);
				$vItemQtyExists = 0;
				$vItemQtyExists = $sub_result[0];
				
				$sub_query = " Select ifNull(Sum(ifNull(ProductionDt_Quantity,0)),0) FROM Temp_PreProductionDt ".
							 " Where Item_code = '".$vItemCode."'  And  Warehouse_code = '".$vPrdDtWhCode."' And Production_ID = '".$SPrdId."' ";	
				$sub_result = selectData($connection, $sub_query);
				if (empty($sub_result[0])) $sub_result[0] = 0;
				
				$vItemQtyExists = $vItemQtyExists - $sub_result[0];
				
					
				if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0)
					$QtyExistExceeded = 1;
			}*/

			if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {
				$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
					" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
					" FROM transactionsetup " .
					" WHERE Journal_type = 'PD' " .
					" AND Group_code = '" . $ItemGroupCode . "'  ";

				$sub_result = selectData($connection, $sub_query);

				$vTranStpDirectStkDbt = $sub_result[0];
				$vTranStpDirectStkCrd = $sub_result[1];
				$vTranStpDirectStkCur = $sub_result[2];
				$vTranStpWasteDbtAcc  = $sub_result[3];
				$vTranStpWasteCrdAcc  = $sub_result[4];
				$vTranStpWasteDifAcc  = $sub_result[5];
				$vTranStpNonRmVatAcc  = $sub_result[6];
				$vTranStpRmVatAcc     = $sub_result[7];
				$vTranStpNonRmTTCIncAcc  = $sub_result[8];
				$vTranStpRmTTCIncAcc     = $sub_result[9];
				$vTranStpNonRmAcc        = $sub_result[10];
				$vTranStpRmAcc           = $sub_result[11];

				$vPrdDtDirectStkDbt = $vTranStpDirectStkDbt;
				$vPrdDtDirectStkCrd = $vTranStpDirectStkCrd;
				$vPrdDtDirectStkCur = $vTranStpDirectStkCur;
				$vPrdDtWasteDbtAcc  = $vTranStpWasteDbtAcc;
				$vPrdDtWasteCrdAcc  = $vTranStpWasteCrdAcc;

				if ($ItemVat > 0) {
					if ($ItemProd == 1)	$vPrdDtItemAcc = $vTranStpNonRmVatAcc;
					else $vPrdDtItemAcc = $vTranStpRmVatAcc;
				} else {
					if ($ItemProd == 1) {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpNonRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpNonRmAcc;
					} else {
						if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpRmTTCIncAcc;
						else $vPrdDtItemAcc = $vTranStpRmAcc;
					}
				}

				$vPrdDtCost      = Get_CostPrice($vItemCode, $ItemCurr, $ItemCostMethod, $vPrdDate, $vPrdCurr, $base1, $base2, $connection);
				//$vPrdDtCost      = 300;
				$vPrdDtCostBase1 = ($vPrdDtCost * $rate_dt) / $rate_dt1;
				$vPrdDtCostBase2 = ($vPrdDtCost * $rate_dt) / $rate_dt2;


				// fbegin($connection);
				// $vPrdDtId = get_nextsequence1('', 'ProductionDt_id', '', $connection);
				// fcommit($connection);

				$querydttr = "select ifnull(max(ProductionDt_id),0) from temp_productiondt where production_id = " . $SPrdId;
				$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
				$rowdttr = mysqli_fetch_row($resdttr);
				$MaxDtId = $rowdttr[0];
				$vPrdDtId = get_nextsequencedt($MaxDtId, $SPrdId, 'temp_production', 'production_dtincr', 'production_id', $connection);



				fbegin($connection);
				$query = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
					" Item_code, Item_CodePacked, Item_qtyPacked,productiondt_initialQty,productiondt_addition, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
					" ProductionDt_CostBase2, ProductionDt_ExpireDate, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
					" ProductionDt_WasteDebit, ProductionDt_WasteCredit, Logged_Code, ProductionDt_DirectStkCur,productiondt_oldItem, InsertedDetail) " .
					" VALUES ( " . $vPrdDtId . ", " . $SPrdId . ", '" . $vPrdCurr . "', '" . insertMySQLDate($vPrdDate) . "', '" . $vProjectCodeDt . "', '" . $vCostCentCodeDt . "', '" .  trim($vPrdWhCode) /*preg_replace("'", "\'", trim($vPrdWhCode))*/ . "', " .
					"          '" . $vItemCode . "',  Null, 0,$vPrdDtQty,0, $vPrdDtQty, $vPrdDtQtyIdeal, $vPrdDtWaste, $vPrdDtCost, $vPrdDtCostBase1, $vPrdDtCostBase2, Null, " .
					"          Null, '" . $vPrdDtItemAcc . "', '" . $vPrdDtDirectStkDbt . "', '" . $vPrdDtDirectStkCrd . "', '" . $vPrdDtWasteDbtAcc . "', '" . $vPrdDtWasteCrdAcc . "', " .
					"          '" . $_SESSION['useraccount'] . "', '" . $vPrdCurr . "','" . $vItemCode . "', $InsertedDetail ) ";
				//echo $query."<br>";	//exit;	 
				$result = mysqli_query($connection, $query);


				if ($result) {
					fcommit($connection);
				} else {
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} else {
				//$ErrorExists = 1;
				$message  = "Qty[$vPrdDtQty] exceeds Existing Qty[$vItemQtyExists] for Item (" . $vItemCode . ")";
			}
		} // End Loop Of PreProductionDt





		if ($ErrorExists == 0) {
			//Calculating Master Amounts
			$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
			$message  = $message . $CalculateResult;
		}
	}
}
//Delete Record Mode From Main Tables
else if ($mode == "" && $mainmode == "delete" && $SPrdId != '') {

	$AllowDelete = 1;
	$message  = '';

	//Check If Production Is Posted
	$sub_query = "SELECT ifNull(Production_Posted,0) As ProductionPosted FROM Production WHERE Production_id = " . $SPrdId;
	$sub_result = selectData($connection, $sub_query);
	$PrdPosted = $sub_result[0];

	if ($PrdPosted == 1) {
		$message  = 'Delete not allowed, transaction posted.';
		$AllowDelete = 0;
	}



	if ($AllowDelete == 1 && ($Module_NegativeQuantity == 0 || $Login_negativeQty == 0)) {
		//Check Production Item For Quantity Exists If Negative
		$sub_query = " Select Count(Item_Code) " .
			" From ( " .
			" Select Item_Code, WareHouse_Code, Production_Quantity, " .
			" QtyExistsWSorder(Item_Code, WareHouse_Code, Now(), Production_Id, 'PD', '', '') QtyExists " .
			" From Production " .
			" Where Production.Production_ID = '" . $SPrdId . "' " .
			" ) Q1 Where QtyExists < 0 ";

		$sub_result   = selectData($connection, $sub_query);
		$ItemQtyExists = $sub_result[0];

		if ($ItemQtyExists > 0) {
			$message  = 'Delete not allowed, negative quantity exists.';
			$AllowDelete = 0;
		}
	}

	if ($AllowDelete == 1) {
		//Check Each Production If Has Serial No Used
		$query = " Select Count(Purchasesserialno.SerialNo_Code) " .
			" From Production " .
			" Inner Join Purchasesserialno on Purchasesserialno.PurchaseDt_Id = Production.Production_ID " .
			" Where Production.Production_ID = '" . $SPrdId . "' " .
			" And ifNull(SerialNo_Used,0) = 1 " .
			" And Purchasesserialno.Journal_Type = 'PD' ";

		$result = selectData($connection, $query);
		$SerNoUsedExists = $result[0];

		if ($SerNoUsedExists > 0) {
			$message  = 'Delete not allowed, serial(s) no in use.';
			$AllowDelete = 0;
		}
	}




	//If No Constraints Exists On Delete
	if ($AllowDelete == 1) {

		$sub_query = " Select Journal_Id From Production Where Production_id = " . $SPrdId;
		$sub_result = selectData($connection, $sub_query);
		$vPrdJournalID = $sub_result[0];
		if (empty($vPrdJournalID)) $vPrdJournalID = -1;

		if ($config['log_file'] == 1) {
			$company = explode("_", $_SESSION['dbName']);
			$currCompany = strtoupper($company[0]);
			$transType = "D";
			$query_insertToHistory  = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$SPrdId', '" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'production', '$currCompany')";
			//echo $query_insertToHistory;exit;
			$result_insertToHistory = mysqli_query($connection, $query_insertToHistory);
		}


		// Delete From ProductionDt For Selected Record
		$query = " DELETE FROM ProductionDt " .
			" WHERE Production_id = " . $SPrdId;

		if (updateData($connection, $query, true)) {
			$query = " DELETE FROM Purchasesserialno " .
				" WHERE PurchaseDt_id = '" . $SPrdId . "' " .
				" AND Journal_Type = 'PD' ";
			//echo $query; exit;	 
			if (!updateData($connection, $query, true))
				$message  = mysqli_error($connection);

			$query = "DELETE FROM transactionattribute WHERE transactiondt_id = " . $SPrdId . " and transaction_type='PD'";

			if (!updateData($connection, $query, true))
				$message  = mysqli_error($connection);
			// Delete From Production For Selected Record
			$query = " DELETE FROM Production " .
				" WHERE Production_id = " . $SPrdId;

			if (!updateData($connection, $query, true))
				$message  = mysqli_error($connection);
			if ($Module_BiscuitPacking == 1) {
				$bpI = sprintf('%.0f', (float)$SPrdId);
				mysqli_query($connection, "update scmixer set production_id = NULL where Production_id = $bpI");
				mysqli_query($connection, "delete from ScmixerProduction where production_id = $bpI");
			}


			if ($vPrdJournalID != -1) {

				$query = " DELETE FROM Journal " .
					" WHERE Journal_Id = " . $vPrdJournalID;

				if (!updateData($connection, $query, true))
					$message  = mysqli_error($connection);
			}
		} else
			$message  = mysqli_error($connection);
	}
}

//Delete Record Mode From Temp Tables
else if (($mode == "cancel" || $mainmode == "deletepending") && $SPrdId != '') {

	// Delete From TempProductionDt For Selected Record
	$query = " DELETE FROM Temp_ProductionDt " .
		" WHERE Production_id = " . $SPrdId;
	//" And Logged_Code = '".$_SESSION['useraccount']."' ";

	if (updateData($connection, $query, true)) {
		$query = " DELETE FROM Temp_Purchasesserialno " .
			" WHERE PurchaseDt_id = '" . $SPrdId . "' " .
			" AND Journal_Type = 'PD' ";
		//" AND Logged_Code = '".$_SESSION['useraccount']."' ";
		if (!updateData($connection, $query, true))
			$message  = mysqli_error($connection);
		$query = "DELETE FROM temp_transactionattribute WHERE transactiondt_id = " . $SPrdId . " and transaction_type='PD'";
		if (!updateData($connection, $query, true))
			$message  = mysqli_error($connection);
		if ($Module_BiscuitPacking == 1)
			mysqli_query($connection, "delete from temp_ScmixerProduction where production_id = " . sprintf('%.0f', (float)$SPrdId));
		// Delete From TempProduction For Selected Record
		$query = " DELETE FROM Temp_Production " .
			" WHERE Production_id = " . $SPrdId;
		//" And Logged_Code = '".$_SESSION['useraccount']."' ";

		if (!updateData($connection, $query, true))
			$message  = mysqli_error($connection);
		$expdate = explode('/', $txtDate);
		$newdate = $expdate[2] . "" . $expdate[1] . "" . $expdate[0];
		$querydate = "select date_format('$newdate','%c'), date_format('$newdate','%y') ;";
		$resdate = mysqli_query($connection, $querydate);
		$rwdate = mysqli_fetch_row($resdate);
		$vmonth = $rwdate[0];

		$queryupdatebacth = "update jfolio set prod_ref = prod_ref-1 where Journal_Date='$vmonth'";
		$resupdatebatch = mysqli_query($connection, $queryupdatebacth);
	} else
		$message  = mysqli_error($connection);
}

//Search Mode	
else if ($mainmode == "search" && $SPrdId != '') {

	$ErrorExists = 0;
	$message  = '';
	$staleId = (float)$SPrdId;
	$stalePosted = mysqli_query($connection, "SELECT 1 FROM production WHERE Production_ID = $staleId LIMIT 1");
	if ($stalePosted && mysqli_fetch_row($stalePosted)) {
		mysqli_query($connection, "DELETE FROM temp_transactionattribute WHERE transactiondt_id = $staleId AND Transaction_type = 'PD'");
		mysqli_query($connection, "DELETE FROM temp_purchasesserialno WHERE PurchaseDt_ID = $staleId AND Journal_Type = 'PD'");
		mysqli_query($connection, "DELETE FROM temp_productiondt WHERE Production_ID = $staleId");
		mysqli_query($connection, "DELETE FROM temp_production WHERE Production_ID = $staleId");
	}


	//Copy Data From Main Tables To Temp Tables
	$query = " INSERT INTO temp_production (Production_ID, Production_Reference, Production_Date, Production_ExpireDate, Production_Remark, Currency_Code, Project_Code, Costcenter_code, " .
		" Production_Type, Item_code, Warehouse_Code, Production_Quantity, Production_IdealQty, Production_Waste, Production_Total, Production_TotalBase1, Production_TotalBase2, " .
		" Production_IdealTotal, Journal_Id, Production_BelongsToGroup, Production_Posted, Production_Edit, Production_Reversed, Production_ItemAccount, Production_DirectStkDbt, " .
		" Production_DirectStkCrd, Production_DirectStkCur, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff, PreProduction_id, Production_BatchNo, " .
		" User_Account, Logged_Code,RelatedDt_Id,Client_Code,Quantity_Ill,production_shadeStrd, production_shadeAct, production_strengthStrd , production_strengthAct, production_prevBatchno , " .
		" production_referenceStd , production_viscosityDirect, production_viscosityReduced, packingdt_amountStrd, packingdt_nbrStrd , packingdt_amountAct, packingdt_nbrAct,packingdt_amountAct2, " .
		" packingdt_nbrAct2,production_gloss,production_Adhesion,production_Alkali,production_scuff, transfer_id, transfer_id2,production_dtincr ) " .
		" SELECT Production_ID, Production_Reference, Production_Date, Production_ExpireDate, Production_Remark, Currency_Code, Project_Code, Costcenter_code, " .
		" Production_Type, Item_code, Warehouse_Code, Production_Quantity, Production_IdealQty, Production_Waste, Production_Total, Production_TotalBase1, Production_TotalBase2, " .
		" Production_IdealTotal, Journal_Id, Production_BelongsToGroup, Production_Posted, Production_Edit, Production_Reversed, Production_ItemAccount, Production_DirectStkDbt, " .
		" Production_DirectStkCrd, Production_DirectStkCur, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff, PreProduction_id, Production_BatchNo, " .
		" User_Account, '" . $_SESSION['useraccount'] . "',RelatedDt_Id,Client_Code,Quantity_Ill,production_shadeStrd, production_shadeAct, production_strengthStrd , production_strengthAct, " .
		" production_prevBatchno , production_referenceStd , production_viscosityDirect, production_viscosityReduced, packingdt_amountStrd, packingdt_nbrStrd , packingdt_amountAct,packingdt_nbrAct, " .
		" packingdt_amountAct2, packingdt_nbrAct2,production_gloss,production_Adhesion,production_Alkali,production_scuff, transfer_id, transfer_id2, production_dtincr " .
		" FROM Production " .
		" WHERE Production_id = " . $SPrdId;
	//echo $query; exit;
	if (!updateData($connection, $query, true)) {
		$ErrorExists = 1;
		$message  = mysqli_error($connection);
	}
	if (!proddiv_load($connection, $SPrdId)) {
		mysqli_query($connection, 'DELETE FROM temp_production WHERE Production_ID = ' . (float)$SPrdId);
		proddiv_fail($connection, 'The production division could not be saved. The document was not opened.', $PRODDENY);
	}
	if (($typeMsg = prod_load_type($connection, $SPrdId)) !== '') {
		mysqli_query($connection, 'DELETE FROM temp_production WHERE Production_ID = ' . (float)$SPrdId);
		proddiv_fail($connection, $typeMsg, $PRODDENY);
	}

	//echo $message.$query; exit;				 

	if ($ErrorExists == 0) {

		$query = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
			" Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
			" ProductionDt_CostBase2, ProductionDt_ExpireDate, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
			" ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_BatchNo, Logged_Code,productiondt_initialQty, productiondt_addition,productiondt_stage, " .
			" productiondt_oldItem, prodcutiondt_isNonStock, prodcutiondt_nonStockPer, InsertedDetail) " .
			" SELECT ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
			" Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
			" ProductionDt_CostBase2, ProductionDt_ExpireDate, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
			" ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_BatchNo, '" . $_SESSION['useraccount'] . "' ,productiondt_initialQty, productiondt_addition,productiondt_stage, " .
			" productiondt_oldItem, prodcutiondt_isNonStock, prodcutiondt_nonStockPer, InsertedDetail " .
			" FROM ProductionDt " .
			" WHERE Production_id = " . $SPrdId;
		//echo $query; exit;
		if (!updateData($connection, $query, true))
			$message  = mysqli_error($connection);


		$query = " INSERT INTO temp_purchasesserialno (Serial_ID, Journal_Type, PurchaseDt_ID, Production_ID, Item_Code, SerialNo_Code, SerialNo_Used, RelatedSerial_Id, SerialNo_Quantity, SerialNo_QuantitySold, Warehouse_code, Item_ExpireDate, Item_BatchNo, Logged_Code ) " .
			" SELECT Serial_ID, Purchasesserialno.Journal_Type, Purchasesserialno.PurchaseDt_ID, Purchasesserialno.Production_ID, Purchasesserialno.Item_Code, Purchasesserialno.SerialNo_Code, Purchasesserialno.SerialNo_Used, Purchasesserialno.RelatedSerial_Id, Purchasesserialno.SerialNo_Quantity, " .
			" SerialNo_QuantitySold, Purchasesserialno.Warehouse_code, Item_ExpireDate, Item_BatchNo, '" . $_SESSION['useraccount'] . "' " .
			" FROM Purchasesserialno " .
			" Inner Join Temp_Production on Purchasesserialno.PurchaseDt_ID = Temp_Production.Production_ID " .
			" WHERE Temp_Production.Production_ID = " . $SPrdId .
			" AND Purchasesserialno.Journal_Type = 'PD' ";

		if (!updateData($connection, $query, true))
			$message  = mysqli_error($connection);

		$querydt = " insert into temp_transactionattribute(Item_Code, Attribute_code, Attribute_value, transactiondt_id, Transaction_type,Logged_code, transaction_date,transaction_qty, transaction_price, transaction_pricebase1,transaction_pricebase2,Transaction_warehouseCode)
				Select Item_Code, Attribute_code, Attribute_value, transactiondt_id, Transaction_type,'" . $_SESSION['useraccount'] . "', transaction_date,transaction_qty, transaction_price, transaction_pricebase1,transaction_pricebase2,Transaction_warehouseCode
				from transactionattribute where transactiondt_id = $SPrdId and Transaction_type = 'PD' ";

		$result = mysqli_query($connection, $querydt) or die(mysqli_error($connection));

		// Module_BiscuitPacking: bring the extra header / detail data into the temp tables
		if ($Module_BiscuitPacking == 1) {
			$bpI = sprintf('%.0f', (float)$SPrdId);
			$bpQ = array(
				"update temp_production t inner join production p on p.Production_ID = t.Production_ID set t.production_totUnit2Qty = p.production_totUnit2Qty, t.Production_Energy = p.Production_Energy, t.Production_Rework = p.Production_Rework, t.Production_Variance = p.Production_Variance, t.Production_Labor = p.Production_Labor, t.related_ScmixerId = p.related_ScmixerId, t.production_Shift = p.production_Shift, t.production_directCost = p.production_directCost, t.production_directCostBase1 = p.production_directCostBase1, t.production_directCostBase2 = p.production_directCostBase2, t.production_Confirmed = p.production_Confirmed, t.production_ConfirmedBy = p.production_ConfirmedBy where t.Production_ID = $bpI",
				"delete from temp_ScmixerProduction where production_id = $bpI",
				"insert into temp_ScmixerProduction(scmixer_id,production_id,SFPackWeight_Id) select scmixer_id,production_id,SFPackWeight_Id from ScmixerProduction where Production_id = $bpI",
				"update temp_productiondt d inner join productiondt p on p.ProductionDt_ID = d.ProductionDt_ID set d.productiondt_ItemUnit2 = p.productiondt_ItemUnit2, d.productiondt_ItemUnit2Qty = p.productiondt_ItemUnit2Qty, d.productiondt_ItemUnit2Val = p.productiondt_ItemUnit2Val where d.Production_ID = $bpI",
				"delete from temp_AssembleAttributes where Assembledt_id = $bpI or Assembledt_id in (select ProductionDt_ID from productiondt where Production_id = $bpI)",
				"insert into temp_AssembleAttributes (AssembleAtt_id,Assembledt_id,itemParam_code,AssembleAttr_value,assemble_parent) select AssembleAtt_id,Assembledt_id,itemParam_code,AssembleAttr_value,assemble_parent from AssembleAttributes inner join productiondt on productiondt.productiondt_id = AssembleAttributes.Assembledt_id where production_id = $bpI",
				"insert into temp_AssembleAttributes (AssembleAtt_id,Assembledt_id,itemParam_code,AssembleAttr_value,assemble_parent) select AssembleAtt_id,Assembledt_id,itemParam_code,AssembleAttr_value,assemble_parent from AssembleAttributes where AssembleAttributes.Assembledt_id = $bpI"
			);
			foreach ($bpQ as $bpSql)
				if (!mysqli_query($connection, $bpSql)) $message .= ' ' . mysqli_error($connection);
		}
	}
} else if ($mode == "getitemname") {

	$query = "SELECT item_code,item_description
					FROM items ";

	if ($choice == 0)
		$query = $query . " WHERE Upper(item_code) = Upper('" . str_replace('\\', '\\\\', $itemcode) . "') ";
	else
		$query = $query . " WHERE Upper(item_description) = Upper('" . str_replace('\\', '\\\\', $itemcode) . "') ";

	$result = selectData($connection, $query);
	$ItemCode = $result[0];
	$ItemDesc = $result[1];
	echo "[BRK]";
	echo $ItemCode;
	echo "[BRK]";
	echo $ItemDesc;

	exit;
}


//Changing Sales Currency
else if ($mode == "changecurrency" && $SPrdId != '') {

	$Rate_Query  = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $txtCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $txtCurr . "' )";
	$Rate_Result = selectData($connection, $Rate_Query);
	$vRate = $Rate_Result[0];

	$Rate_Query1  = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
	$Rate_Result1 = selectData($connection, $Rate_Query1);
	$vRateB1 = $Rate_Result1[0];

	$Rate_Query2  = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
	$Rate_Result2 = selectData($connection, $Rate_Query2);
	$vRateB2 = $Rate_Result2[0];



	$query = " UPDATE Temp_Production SET Currency_Code = '" . $txtCurr . "' WHERE Production_ID = $SPrdId ";
	$result = mysqli_query($connection, $query);

	//echo $query; exit;


	//Update Detail Amount Columns
	$sub_query = " Select ProductionDt_Id, Currency_Code, ifNull(ProductionDt_Cost,0), ifNull(ProductionDt_CostBase1,0), ifNull(ProductionDt_CostBase2,0) " .
		" From Temp_ProductionDt " .
		" Where Production_ID = " . $SPrdId;
	$sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
	while ($sub_row = mysqli_fetch_array($sub_result)) {

		$vPrdDtCost         = $sub_row[2];
		$vPrdDtCostBase1    = $sub_row[3];
		$vPrdDtCostBase2    = $sub_row[4];

		$vPrdDtCost       = ConvertCurrency($sub_row[1], $txtCurr, insertMySQLDate($txtDate), $vPrdDtCost, $connection);
		$vPrdDtCostBase1  = ConvertCurrency($txtCurr, $base1, insertMySQLDate($txtDate), $vPrdDtCost, $connection);
		$vPrdDtCostBase2  = ConvertCurrency($txtCurr, $base2, insertMySQLDate($txtDate), $vPrdDtCost, $connection);

		$sub_query1 = " UPDATE Temp_ProductionDt SET  " .
			" Currency_Code = '" . $txtCurr . "', " .
			" ProductionDt_Cost = $vPrdDtCost, ProductionDt_CostBase1 = $vPrdDtCostBase1, ProductionDt_CostBase2 = $vPrdDtCostBase2 " .
			" Where ProductionDt_Id = " . $sub_row[0];

		//echo $sub_query1; exit;	
		if (!updateData($connection, $sub_query1, true))
			$message  = mysqli_error($connection);
	}  //End Loop of SalesDt Query


	//Calculating Master Amounts
	$CalculateResult = Calculate_MasterAmounts($SPrdId, $vRate, $vRateB1, $vRateB2, $connection);
	$message  = $message . $CalculateResult;
}

//Change Header Item Qty
else if ($mode == "changeprodqty" && $SPrdId != '') {

	if (empty($PPrdQty)) $PPrdQty = 0;
	if (empty($PPrdQtyIdeal)) $PPrdQtyIdeal = 0;

	$sub_query = " Select Production.Currency_Code, Date_Format(Production_Date,'%d/%m/%Y') As Production_Date, " .
		" Production.Item_Code, Production.Warehouse_Code " .
		" From Temp_Production As Production  " .
		" Where Production.Production_ID = '" . $SPrdId . "' ";
	$sub_result = selectData($connection, $sub_query);
	$vPrdCurr      = $sub_result[0];
	$vPrdDate      = $sub_result[1];
	$vPrdItemCode  = $sub_result[2];
	$vPrdWhCode    = $sub_result[3];
	$vPrdQty       = $PPrdQty;
	$vPrdQtyIdeal  = $PPrdQtyIdeal;

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' )";
	$result = selectData($connection, $query);
	$rate_dt = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
	$result = selectData($connection, $query);
	$rate_dt1 = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
	$result = selectData($connection, $query);
	$rate_dt2 = $result[0];

	$jobCardId = isset($_POST['productionjobcard_id']) ? (int)$_POST['productionjobcard_id'] : 0;
	if ($jobCardId > 0) {
		$jcError = asmjc_scale_snapshot($connection, $jobCardId, $SPrdId, $vPrdQty, $vPrdQtyIdeal, $PRODMODE, $DisableIdeal, 'qty', "Production_Quantity=" . asmjc_dec($vPrdQty) . ", Production_IdealQty=" . asmjc_dec(is_numeric($vPrdQtyIdeal) ? $vPrdQtyIdeal : 0));
		if ($jcError !== '') { $ErrorExists = 1; $message = $jcError; }
	} else {
	$sub_query = " UPDATE Temp_Production SET  " .
		" Production_Quantity = $vPrdQty " .
		" ,Production_IdealQty = $vPrdQtyIdeal " .
		" Where Production_ID = '" . $SPrdId . "'";

	//echo $sub_query; exit;
	$sub_result = mysqli_query($connection, $sub_query);

	$packdt_query = " SELECT PackDt.Item_Code, PackDt.Item_CodePackDt, ifNull(PackDt.PackDt_Quantity,1), PackDt.PackDt_CostPercentage " .
		" , ifNull(Item_QtyToBeProduced, 1) " .
		" FROM PackDt " .
		" INNER JOIN Temp_ProductionDt on Temp_ProductionDt.Item_Code = PackDt.Item_CodePackDt " .
		" INNER JOIN items on items.Item_Code = PackDt.Item_Code " .
		" WHERE PackDt.Item_Code = '" . $vPrdItemCode . "'  ";
	$asmRecipeChange = asm_recipe_change_sql($connection, $vPrdItemCode, $vPrdDate, $SPrdId);
	if ($asmRecipeChange !== '') $packdt_query = $asmRecipeChange;

	$packdt_result = mysqli_query($connection, $packdt_query) or die(mysqli_error($connection));

	while ($packdt_rows = mysqli_fetch_array($packdt_result)) {

		$vItemCodePacked = $packdt_rows[0];
		$vItemCode       = $packdt_rows[1];
		$vPackDtQty      = $packdt_rows[2];
		$vPackDtCostPer  = $packdt_rows[3];
		$ItemQtyToBeProd = $packdt_rows[4];
		$vPrdDtQty       = 0;
		$vPrdDtQtyIdeal  = 0;
		$vPrdDtWaste     = 0;
		$vPrdDtCost      = 0;
		$vPrdDtCostBase1 = 0;
		$vPrdDtCostBase2 = 0;
		$vPrdDtQtyIni = 0;
		$QtyExistExceeded   = 0;

		$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
			" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0)" .
			" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
		$sub_result = selectData($connection, $sub_query);
		$ItemVat 	     = $sub_result[0];
		$ItemGroupCode   = $sub_result[1];
		$ItemProd        = $sub_result[2];
		$ItemTTCInc      = $sub_result[3];
		$ItemCurr		 = $sub_result[4];
		$ItemCostMethod  = $sub_result[5];
		$ItemNonStock    = $sub_result[6];
		//$ItemQtyToBeProd = $sub_result[7];
		//ECHO "XXXXX1";
		//EXIT;
		//$ItemQtyToBeProd = 1;	
		//echo $sub_query;
		//exit;		
		//If Item NonStock Is False Then Check On QtyExists For The Item

		if ($ItemNonStock == 0) {
			$sub_query  = " Select QtyExistsWSorder('" . $vItemCode . "', '" . $vPrdWhCode . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
			$sub_result = selectData($connection, $sub_query);
			$vItemQtyExists = 0;
			$vItemQtyExists = $sub_result[0];

			$vPrdDtQty      = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;
			//IF ($vItemCode=='RM-RAR-BAP') {
			//	ECHO 	($vPrdQty*$vPackDtQty)/$ItemQtyToBeProd."<BR>";
			//	ECHO "vPrdQty=".$vPrdQty."<BR>vPackDtQty=".$vPackDtQty."<BR>ItemQtyToBeProd=".$ItemQtyToBeProd;
			//	ECHO "XXXXX1";
			//	EXIT;					
			//}

			if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0)
				$QtyExistExceeded = 1;
		}

		if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

			$vPrdDtQty      = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;
			//	echo $ItemQtyToBeProd ;
			//echo $sub_query;
			//exit;	
			if ($DisableIdeal == 0) {
				if ($vPrdQtyIdeal == '' or $vPrdQtyIdeal == 0)
					$vPrdDtQtyIdeal = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;
				else $vPrdDtQtyIdeal = ($vPrdQtyIdeal * $vPackDtQty) / $ItemQtyToBeProd;

				$vPrdDtWaste    = $vPrdDtQtyIdeal - $vPrdDtQty;
				$vPrdDtQtyIni = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;
			} else {
				$vPrdDtQtyIdeal = 0;
				$vPrdDtWaste    = 0;
			}

			//" ProductionDt_Quantity = $vPrdDtQty, " .
			fbegin($connection);
			$query = " UPDATE temp_productiondt SET " .

			" ProductionDt_Quantity = $vPrdDtQty, " .
				" Productiondt_idealqty = $vPrdDtQtyIdeal," .
				" productiondt_initialQty = $vPrdDtQtyIni ";


			//$query = $query."  ,ProductionDt_IdealQty = $vPrdDtQtyIdeal ";


			$query = $query . " ,ProductionDt_Waste = $vPrdDtWaste " .
				" WHERE Production_ID = '" . $SPrdId . "' " .
				" AND Item_code = '" . $vItemCode . "'";

			$result = mysqli_query($connection, $query);
			//echo $query."<br>";

			if ($result) {
				fcommit($connection);
			} else {
				$ErrorExists = 1;
				$message  = mysqli_error($connection);
				frollback($connection);
			}
		} else {
			//$ErrorExists = 1;
			$message  = "Qty[$vPrdDtQty] exceeds Existing Qty[$vItemQtyExists] for Item (" . $vItemCode . ")";
		}
	} // End Loop Of Packdt
	}

	if ($Module_BiscuitPacking == 1 && $ErrorExists == 0 && $jobCardId <= 0) {
		// Biscuit Packing: keep the Schedule Mixer based quantities, waste and Unit2 totals in step with the new quantity
		$bpRs = mysqli_query($connection, "Select Scmixer_id, SFPackWeight_Id from temp_ScmixerProduction where production_id=" . sprintf('%.0f', (float)$SPrdId));
		$bpSMl = array();
		$bpPkl = array();
		while ($bpRs && ($bpW = mysqli_fetch_row($bpRs))) {
			$bpSMl[] = $bpW[0];
			if ($bpW[1] !== null) $bpPkl[] = $bpW[1];
		}
		if (count($bpSMl) > 0) bp_sm_apply($connection, $SPrdId, $vPrdItemCode, $vPrdQty, $vPrdQtyIdeal, bp_ids(implode(',', $bpSMl)), bp_ids(implode(',', $bpPkl)), 'qty');
	}
	if ($ErrorExists == 0) {

		//Calculating Master Amounts
		$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
		$message  = $message . $CalculateResult;
	}
} else if ($mode == "changeprodqtyideal" && $SPrdId != '') {

	if (empty($PPrdQty)) $PPrdQty = 0;
	if (empty($PPrdQtyIdeal)) $PPrdQtyIdeal = 0;

	$sub_query = " Select Production.Currency_Code, Date_Format(Production_Date,'%d/%m/%Y') As Production_Date, " .
		" Production.Item_Code, Production.Warehouse_Code " .
		" From Temp_Production As Production  " .
		" Where Production.Production_ID = '" . $SPrdId . "' ";
	$sub_result = selectData($connection, $sub_query);
	$vPrdCurr      = $sub_result[0];
	$vPrdDate      = $sub_result[1];
	$vPrdItemCode  = $sub_result[2];
	$vPrdWhCode    = $sub_result[3];
	$vPrdQty       = $PPrdQty;
	$vPrdQtyIdeal  = $PPrdQtyIdeal;

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' )";
	$result = selectData($connection, $query);
	$rate_dt = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
	$result = selectData($connection, $query);
	$rate_dt1 = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
	$result = selectData($connection, $query);
	$rate_dt2 = $result[0];

	$jobCardId = isset($_POST['productionjobcard_id']) ? (int)$_POST['productionjobcard_id'] : 0;
	if ($jobCardId > 0) {
		$jcError = asmjc_scale_snapshot($connection, $jobCardId, $SPrdId, $vPrdQty, $vPrdQtyIdeal, $PRODMODE, $DisableIdeal, 'ideal', "Production_Quantity=" . asmjc_dec($vPrdQty) . ", Production_IdealQty=" . asmjc_dec(is_numeric($vPrdQtyIdeal) ? $vPrdQtyIdeal : 0));
		if ($jcError !== '') { $ErrorExists = 1; $message = $jcError; }
	} else {
	$sub_query = " UPDATE Temp_Production SET  " .
		" Production_Quantity = $vPrdQty " .
		" ,Production_IdealQty = $vPrdQtyIdeal " .
		" Where Production_ID = '" . $SPrdId . "'";

	//echo $sub_query; exit;
	$sub_result = mysqli_query($connection, $sub_query);

	$packdt_query = " SELECT PackDt.Item_Code, PackDt.Item_CodePackDt, ifNull(PackDt.PackDt_Quantity,1), PackDt.PackDt_CostPercentage " .
		" , ifNull(Item_QtyToBeProduced, 1) " .
		" FROM PackDt " .
		" INNER JOIN Temp_ProductionDt on Temp_ProductionDt.Item_Code = PackDt.Item_CodePackDt " .
		" INNER JOIN items on items.Item_Code = PackDt.Item_Code " .
		" WHERE PackDt.Item_Code = '" . $vPrdItemCode . "'  ";
	$asmRecipeChange = asm_recipe_change_sql($connection, $vPrdItemCode, $vPrdDate, $SPrdId);
	if ($asmRecipeChange !== '') $packdt_query = $asmRecipeChange;

	$packdt_result = mysqli_query($connection, $packdt_query) or die(mysqli_error($connection));
	while ($packdt_rows = mysqli_fetch_array($packdt_result)) {

		$vItemCodePacked = $packdt_rows[0];
		$vItemCode       = $packdt_rows[1];
		$vPackDtQty      = $packdt_rows[2];
		$vPackDtCostPer  = $packdt_rows[3];
		$ItemQtyToBeProd = $packdt_rows[4];

		$vPrdDtQty       = 0;
		$vPrdDtQtyIdeal  = 0;
		$vPrdDtWaste     = 0;
		$vPrdDtCost      = 0;
		$vPrdDtCostBase1 = 0;
		$vPrdDtCostBase2 = 0;

		$QtyExistExceeded   = 0;

		$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
			" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0)" .
			" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
		$sub_result = selectData($connection, $sub_query);
		$ItemVat 	     = $sub_result[0];
		$ItemGroupCode   = $sub_result[1];
		$ItemProd        = $sub_result[2];
		$ItemTTCInc      = $sub_result[3];
		$ItemCurr		 = $sub_result[4];
		$ItemCostMethod  = $sub_result[5];
		$ItemNonStock    = $sub_result[6];
		//$ItemQtyToBeProd = $sub_result[7];

		//$ItemQtyToBeProd = 1;
		//ECHO "XXXXX2";
		//EXIT;			
		//If Item NonStock Is False Then Check On QtyExists For The Item
		if ($ItemNonStock == 0) {
			$sub_query  = " Select QtyExistsWSorder('" . $vItemCode . "', '" . $vPrdWhCode . "', Now(), 0, 'PDT', '', '') QtyExists From Dual ";
			$sub_result = selectData($connection, $sub_query);
			$vItemQtyExists = 0;
			$vItemQtyExists = $sub_result[0];

			$vPrdDtQty      = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;
			$vPrdDtQtyIdeal      = ($vPrdQtyIdeal * $vPackDtQty) / $ItemQtyToBeProd;


			if ($vPrdDtQty > $vItemQtyExists && $vPrdDtQty > 0)
				$QtyExistExceeded = 1;

			if ($vPrdDtQtyIdeal > $vItemQtyExists && $vPrdDtQtyIdeal > 0)
				$QtyExistExceeded = 1;
		}

		if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

			$vPrdDtQty      = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;
			$vPrdDtQtyIdeal      = ($vPrdQtyIdeal * $vPackDtQty) / $ItemQtyToBeProd;

			if ($DisableIdeal == 0) {

				if ($vPrdQtyIdeal == '' or $vPrdQtyIdeal == 0)
					$vPrdDtQtyIdeal = ($vPrdQty * $vPackDtQty) / $ItemQtyToBeProd;
				else
					$vPrdDtQtyIdeal = ($vPrdQtyIdeal * $vPackDtQty) / $ItemQtyToBeProd;

				$vPrdDtWaste    = $vPrdDtQtyIdeal - $vPrdDtQty;
			} else {
				$vPrdDtQtyIdeal = 0;
				$vPrdDtWaste    = 0;
			}


			fbegin($connection);
			$query = " UPDATE temp_productiondt SET " .
				// " ProductionDt_Quantity = $vPrdDtQty, ".
				" ProductionDt_IdealQty = $vPrdDtQtyIdeal, " .
				" ProductionDt_Waste = $vPrdDtWaste " .
				" WHERE Production_ID = '" . $SPrdId . "' " .
				" AND Item_code = '" . $vItemCode . "'";

			$result = mysqli_query($connection, $query);
			//echo $query."<br>";

			if ($result) {
				fcommit($connection);
			} else {
				$ErrorExists = 1;
				$message  = mysqli_error($connection);
				frollback($connection);
			}
		} else {
			//$ErrorExists = 1;
			$message  = "Qty[$vPrdDtQty] exceeds Existing Qty[$vItemQtyExists] for Item (" . $vItemCode . ")";
		}
	} // End Loop Of Packdt
	}

	if ($ErrorExists == 0) {

		//Calculating Master Amounts
		$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
		$message  = $message . $CalculateResult;
	}
}

//Post Mode	
else if ($mode == "post" && $SPrdId != '') {


	$vPrdDate         = $txtDate;
	$vPrdExpireDate   = $txtPrdExpireDate;
	$vPrdBatchNo 	  = $txtPrdBatchNo;
	$vPrdItemCode     = $txtItemCodeFG;
	$vPrdWhCode       = $txtWhCode;
	$vPrdCurr         = $txtCurr;
	$vPrdProjectCode  = $txtProjectCode;
	$vPrdCostCentCode = $txtCostCentCode;
	$vPrdQty          = $txtPrdQty;
	$vPrdQtyIdeal     = $txtPrdQtyIdeal;
	$vPrdWaste        = $txtPrdWaste;
	$vPrdRemark       = $txtRemark;
	$vPrdQtyill 	  = $txtqtyill;

	if (empty($vPrdExpireDate))		$vPrdExpireDate = 'Null';
	else  $vPrdExpireDate = "'" . insertMySQLDate($vPrdExpireDate) . "'";


	if (!isset($vPrdCurr))
		$vPrdCurr = $base1;
	if (empty($vPrdQty))
		$vPrdQty = 0;
	if (empty($vPrdQtyIdeal))
		$vPrdQtyIdeal = 0;
	if (empty($vPrdWaste))
		$vPrdWaste = 0;

	if (empty($vPrdQtyill))
		$vPrdQtyill = 0;

	$vPrdCostCentCode = "" . $vPrdCostCentCode;
	if ($vPrdCostCentCode == '')
		$CostCentCode = 'Null';
	else
		$CostCentCode = "'" . $vPrdCostCentCode . "'";

	$vPrdProjectCode = "" . $vPrdProjectCode;
	if ($vPrdProjectCode == '')
		$ProjectCode = 'Null';
	else
		$ProjectCode = "'" . $vPrdProjectCode . "'";

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' )";
	$result = selectData($connection, $query);
	$rate_dt = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
	$result = selectData($connection, $query);
	$rate_dt1 = $result[0];

	$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
	$result = selectData($connection, $query);
	$rate_dt2 = $result[0];

	//Stopped by nadine
	/*
	if ($UnSelectedRows != '') {
		// Delete From TempProductionDt For UnSelected Records
		$query = " DELETE FROM Temp_ProductionDt ".
				 " WHERE ProductionDt_Id IN (".$UnSelectedRows.")";
					 
		if (!updateData($connection, $query, true))		 
			$message  = mysqli_error($connection); 
	}*/
	//by nadine
	// Delete From TempProductionDt For UnSelected Records
	$query = " DELETE FROM Temp_ProductionDt " .
		" WHERE Production_ID = $SPrdId and ifnull(ProductionDt_Checked,1) = 0  ";

	if (!updateData($connection, $query, true))
		$message  = mysqli_error($connection);

	$SaveAllow   = 1;
	$ErrorExists = 0;

	$sub_query = " Select Distinct Item_CodePacked " .
		" From Temp_ProductionDt " .
		" Where Production_ID = '" . $SPrdId . "' " .
		" And (Item_CodePacked Is Not Null and Item_CodePacked != '') ";
	$sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
	$sub_rowcount = mysqli_num_rows($sub_result);

	if ($sub_rowcount > 0) {
		while ($sub_row = mysqli_fetch_array($sub_result)) {
			$ItemQty = 0;
			$ItemPackQty = 0;

			$CheckQty = 0;
			$PackDtCode = '';
			$PackDtQty  = 0;

			$sub_query1 = " Select Item_Code, Item_CodePackDt, PackDt_Quantity " .
				" From PackDt " .
				" Where Item_Code = '" . $sub_row[0] . "' ";
			$sub_result1 = mysqli_query($connection, $sub_query1) or die(mysqli_error($connection));
			while ($sub_row1 = mysqli_fetch_array($sub_result1)) {
				// PackDt Items Should Be Different And Have Same Qty
				if ($PackDtCode != '' && $PackDtCode != $sub_row1[1] && $PackDtQty  == $sub_row1[2])
					$CheckQty = 1;

				$PackDtCode = $sub_row1[1];
				$PackDtQty  = $sub_row1[2];
			}

			// If PackDt Items Are Different And Have Same Qty Then Check For Qty Differences
			if ($CheckQty == 1) {
				$sub_query1 = " Select Item_Code, Item_CodePackDt, PackDt_Quantity " .
					" From PackDt " .
					" Where Item_Code = '" . $sub_row[0] . "' ";
				$sub_result1 = mysqli_query($connection, $sub_query1) or die(mysqli_error($connection));
				while ($sub_row1 = mysqli_fetch_array($sub_result1)) {
					$sub_query2 = " Select Item_CodePacked, Item_Code, Sum(ifNull(ProductionDt_Quantity,0)) As ProductionDtQuantity " .
						" From Temp_ProductionDt " .
						" Where Production_ID = '" . $SPrdId . "' " .
						" And Item_CodePacked = '" . $sub_row1[0] . "' " .
						" And Item_Code = '" . $sub_row1[1] . "' " .
						" Group by Item_CodePacked, Item_Code ";

					$sub_result2 = selectData($connection, $sub_query2);
					$ItemPackQty = $sub_result2[2] / $sub_row1[2];
					if (empty($sub_result2[2])) $ItemPackQty = -1;

					if ($ItemQty == 0) $ItemQty = $ItemPackQty;
					if ($ItemQty != $ItemPackQty) $SaveAllow = 0;
				}
			}
		}
	}


	//Check For Supplier, Project and Costcenter Codes Before Insert
	if ($vPrdCostCentCode != '') {
		$sub_query = " Select Count(Costcent_code) From Costcent " .
			" Where Costcent_code = '" . $vPrdCostCentCode . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Save not allowed. Please check for Costcenter Code.';
		}
	}
	if ($vPrdProjectCode != '') {
		$sub_query = " Select Count(Project_Code) From Project " .
			" Where Project_Code = '" . $vPrdProjectCode . "' and ifnull(project_blocked,0) = 0 ";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Save not allowed. Please check for Project Code.';
		}
	}
	if ($vPrdItemCode != '') {
		$sub_query = " Select Count(Item_Code) From Items " .
			" Where Item_Code = '" . $vPrdItemCode . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Save not allowed. Please check for FG Item Code.';
		}
	}
	if ($vPrdWhCode != '') {
		$sub_query = " Select Count(Warehouse_Code) From Warehouse " .
			" Where Warehouse_Code = '" . $vPrdWhCode . "'";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Save not allowed. Please check for FG Warehouse Code.';
		}
	}

	if ($ErrorExists == 0 && $PRODMODE !== 'SEMI') {
		$sbPostMsg = asm_refresh_fg_attrs($connection, $SPrdId, $vPrdItemCode, $vPrdWhCode, insertMySQLDate($vPrdDate), $vPrdQty);
		if ($sbPostMsg === '' && trim((string)$vPrdBatchNo) !== '') asm_inherit_batch_color($connection, $SPrdId, $vPrdItemCode, $vPrdWhCode, insertMySQLDate($vPrdDate), $vPrdQty, $vPrdBatchNo);
		if ($sbPostMsg === '') $sbPostMsg = asm_semi_batch_post_check($connection, $SPrdId, $vPrdBatchNo, $vPrdItemCode, insertMySQLDate($vPrdDate));
		if ($sbPostMsg === '') $sbPostMsg = asm_fg_attr_post_check($connection, $SPrdId, $vPrdItemCode, $vPrdBatchNo);
		if ($sbPostMsg !== '') { $ErrorExists = 1; $message = 'Save not allowed. ' . $sbPostMsg; }
	}

	if ($txtClientCode != '') {
		$query = "update temp_production set Client_Code = '$txtClientCode' where Production_id=$SPrdId";
		$res = mysqli_query($connection, $query); // echo $query;
		//exit;
	}
	if ($ErrorExists == 0) {
		//Checking For Qty Not To Be Zero
		$sub_query = " Select Count(*) From ( " .
			" 	Select ProductionDt.ProductionDt_ID, ProductionDt.Item_code, ifNull(ProductionDt_Quantity,0) as ProductionDt_Quantity " .
			" 	From Temp_ProductionDt As ProductionDt " .
			" 	Where ProductionDt.Production_ID = " . $SPrdId .
			" 	And ifNull(ProductionDt_Quantity,0) = 0 and ifnull(ProductionDt_Checked,1) = 1 " .
			" ) Q1 ";
		//echo $sub_query; exit;
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] > 0) {
			$ErrorExists = 1;
			$message = 'Save not allowed. Please check for Item(s) Quantity [Qty cannot be zero].';
		}
	}

	//Check User Access For Date Modification/ Lock Period
	$MainCompanyName = explode('_', $_SESSION['dbName']);

	// $sub_query = " Select ifNull(AllowLockedPeriod,0) As AllowLockedPeriod, LockedPeriod As LockedPeriodDate, LockedPeriodDays As LockedPeriodDays " .
	// 	" From " . $_SESSION['dbLabel'] . ".ListUserDir  " .
	// 	" Where Usercode='" . $_SESSION['useraccount'] . "' " .
	// 	" And Upper(CompanyName) = Upper('" . $MainCompanyName[0] . "') " .
	// 	" And Upper(Diryear) = Upper('" . $MainCompanyName[1] . "') ";

	// $sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
	// $rowsperiod = mysqli_num_rows($sub_result);

	// while ($sub_rows = mysqli_fetch_array($sub_result)) {
	// 	extract($sub_rows);
	// }

	$AllowLockedPeriod =  getConditionsvalue('AllowLockedPeriod', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$LockedPeriodDate =  getConditionsvalue('LockedPeriod', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$LockedPeriodDays =  getConditionsvalue('LockedPeriodDays', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	if ($LockedPeriodDays == '') $LockedPeriodDays = 0;

	$rowsperiod = 1;
	$ExceedLockPeriod = 0;
	if ($rowsperiod > 0 && $AllowLockedPeriod == 1) {
		if (!(empty($LockedPeriodDate)) && $LockedPeriodDate != '' && insertMySQLDate($vPrdDate) < $LockedPeriodDate) $ExceedLockPeriod = 1;
		if ($LockedPeriodDays != '' && dateDiff(insertMySQLDate(displayToday()), insertMySQLDate($vPrdDate)) > $LockedPeriodDays) $ExceedLockPeriod = 1;
	}
	//echo $sub_query;exit;



	if ($SaveAllow == 1 && $ErrorExists == 0 && $ExceedLockPeriod == 0) {

		//Update Detail Amount Columns In Case Currency Is Modified
		$sub_query = " Select ProductionDt_Id, Currency_Code, ifNull(ProductionDt_Cost,0), ifNull(ProductionDt_CostBase1,0), ifNull(ProductionDt_CostBase2,0) " .
			" From Temp_ProductionDt " .
			" Where Production_ID = " . $SPrdId;
		//echo $sub_query; exit;
		$sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
		while ($sub_row = mysqli_fetch_array($sub_result)) {

			$vPrdDtCost         = $sub_row[2];
			$vPrdDtCostBase1    = $sub_row[3];
			$vPrdDtCostBase2    = $sub_row[4];



			if ($sub_row[1] != $vPrdCurr) {
				//ConvertCurrency($sub_row[1], $vPrdCurr, insertMySQLDate($vPrdDate), $vPrdDtCost, $connection); exit;
				$vPrdDtCost    = ConvertCurrency($sub_row[1], $vPrdCurr, insertMySQLDate($vPrdDate), $vPrdDtCost, $connection);

				$vPrdDtCostBase1    = ($vPrdDtCost * $rate_dt) / $rate_dt1;
				$vPrdDtCostBase2    = ($vPrdDtCost * $rate_dt) / $rate_dt2;

				$sub_query1 = " UPDATE Temp_ProductionDt SET  " .
					" Currency_Code = '" . $vPrdCurr . "', " .
					" ProductionDt_Cost = $vPrdDtCost, ProductionDt_CostBase1 = $vPrdDtCostBase1, ProductionDt_CostBase2 = $vPrdDtCostBase2 " .
					" Where ProductionDt_Id = " . $sub_row[0];

				//echo $sub_query1; exit;	
				if (!updateData($connection, $sub_query1, true))
					$message  = mysqli_error($connection);
			}
		}  //End Loop of ProductionDt Query


		//Update Serials ExpireDate and BatchNo From Detail Table
		if ($Module_ExpireDate == 1 && $Module_SerialNo == 1) {
			$sub_query5 = " Select Production_Id, Production_ExpireDate, Production_BatchNo " .
				" From Temp_Production As Production  " .
				" Where Production.Production_ID = " . $SPrdId;

			//echo $sub_query5; 
			$sub_result5 = mysqli_query($connection, $sub_query5) or die(mysqli_error($connection));
			while ($sub_rows5 = mysqli_fetch_array($sub_result5)) {
				if (empty($sub_rows5[1]))		$vPrdDtExpireDate = 'Null';
				else  $vPrdDtExpireDate = "'" . $sub_rows5[1] . "'";

				$query = " UPDATE temp_purchasesserialno SET " .
					" Item_ExpireDate = $vPrdDtExpireDate, Item_BatchNo = '" . $sub_rows5[2] . "' " .
					" WHERE PurchaseDt_Id  = '" . $sub_rows5[0] . "' " .
					" AND Journal_Type = 'PD' ";
				//echo $query."<br>";exit;		   
				if (!updateData($connection, $query, true))
					$message  = mysqli_error($connection);
			}
		}

		//Calculating Master Amounts
		$CalculateResult = Calculate_MasterAmounts($SPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
		$message  = $message . $CalculateResult;


		$sub_query2 = " UPDATE Temp_ProductionDt SET " .
			" Currency_Code = '" . $vPrdCurr . "', Production_Date = '" . insertMySQLDate($vPrdDate) . "' ";

		if ($Module_ProjectDt != 1)
			$sub_query2 = $sub_query2 . ", Project_Code = $ProjectCode ";
		if ($Module_CostCenterDt != 1)
			$sub_query2 = $sub_query2 . ", CostCenter_Code = $CostCentCode ";

		$sub_query2 = $sub_query2 . " WHERE Production_id = $SPrdId ";
		//echo $sub_query2."<br>";exit;		   
		if (!updateData($connection, $sub_query2, true))
			$message  = mysqli_error($connection);


		if ($Module_SerialNo == 1) {
			//Check Each Production If Has Serial No Used
			$query = " Select Count(Purchasesserialno.SerialNo_Code) " .
				" From Temp_Production " .
				" Inner Join Temp_Purchasesserialno on Temp_Purchasesserialno.PurchaseDt_Id = Temp_Production.Production_ID " .
				" Where Temp_Production.Production_ID = '" . $SPrdId . "' " .
				" And ifNull(SerialNo_Used,0) = 1 " .
				" And Temp_Purchasesserialno.Journal_Type = 'PD' ";

			$result = selectData($connection, $query);
			$SerNoUsedExists = $result[0];

			if ($SerNoUsedExists == 0) {
				$query = " UPDATE temp_purchasesserialno SET " .
					" Item_code = '" .  trim($vPrdItemCode) /*preg_replace("'", "\'", trim($vPrdItemCode))*/ . "', Warehouse_Code = '" .  trim($vPrdWhCode) /*preg_replace("'", "\'", trim($vPrdWhCode))*/ . "' " .
					" WHERE PurchaseDt_Id  = '" . $SPrdId . "' " .
					" AND Journal_Type = 'PD' ";
				//echo $query."<br>";exit;		   
				if (!updateData($connection, $query, true))
					$message  = mysqli_error($connection);
			}
		}


		$query = " UPDATE Temp_Production SET " .
			" Production_Date = '" . insertMySQLDate($vPrdDate) . "' , Production_ExpireDate = $vPrdExpireDate, " .
			" Production_Remark = '" .  trim($vPrdRemark) /*preg_replace("'", "\'", trim($vPrdRemark))*/ . "', " .
			" Production_BatchNo = '" .  trim($vPrdBatchNo) /*preg_replace("'", "\'", trim($vPrdBatchNo))*/ . "', " .
			" Currency_Code = '" . $vPrdCurr . "', Project_Code = $ProjectCode, Costcenter_code = $CostCentCode, " .
			" Production_Quantity = $vPrdQty, Item_code = '" .  trim($vPrdItemCode) /*preg_replace("'", "\'", trim($vPrdItemCode))*/ . "', " .
			" Warehouse_Code = '" .  trim($vPrdWhCode) /*preg_replace("'", "\'", trim($vPrdWhCode))*/ . "', " .
			" Quantity_Ill = $vPrdQtyill " .
			" WHERE Production_id = $SPrdId ";


		$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
		if ($Module_BiscuitPacking == 1 && isset($_REQUEST['txtShift']))
			mysqli_query($connection, "UPDATE Temp_Production SET production_Shift = '" . mysqli_real_escape_string($connection, $_REQUEST['txtShift']) . "', production_totUnit2Qty = " .
				(is_numeric(isset($_REQUEST['txtUnit2TotQty']) ? $_REQUEST['txtUnit2TotQty'] : '') ? $_REQUEST['txtUnit2TotQty'] : 'NULL') . " WHERE Production_id = $SPrdId");
		//echo $query."<br>"; exit;

		if ($result) {

			$get = "Select Production_Total, Production_TotalBase1, Production_TotalBase2 from temp_production WHERE Production_id = $SPrdId";
			$resultget = mysqli_query($connection, $get);
			$rowget = mysqli_fetch_array($resultget);
			$Production_Total = $rowget[0];
			$Production_TotalB1 = $rowget[1];
			$Production_TotalB2 = $rowget[2];

            if ($PRODMODE !== 'SEMI') asm_inherit_batch_color($connection, $SPrdId, $vPrdItemCode, $vPrdWhCode, insertMySQLDate($vPrdDate), $vPrdQty, $vPrdBatchNo);
			$update = "Update temp_transactionattribute set transaction_date = '" . insertMySQLDate($vPrdDate) . "',
			                           Transaction_warehouseCode = '" .  trim($vPrdWhCode) . "', transaction_qty =  $vPrdQty,
									    item_code = '" .  trim($vPrdItemCode) . "',   transaction_price = $Production_Total, 
										  transaction_pricebase1 =$Production_TotalB1,transaction_pricebase2 = $Production_TotalB2
										where transactiondt_id = $SPrdId and transaction_type = 'PD'";
			$resultupdate = mysqli_query($connection, $update);

			if ($mainmode == 'insert') $SMode = 'I';
			if ($mainmode == 'edit') $SMode = 'U';
			//echo $SMode;exit;

			$vOldProjCode  	= '';
			$vOldCostCentCode = '';
			// In Edit Case, Get The Old Values For Project and Costcenter For References Issue
			$query   = " SELECT Project_Code, Costcenter_Code  FROM Production WHERE Production_id = $SPrdId ";
			$result  = selectData($connection, $query);
			$vOldProjCode     = $result[0];
			$vOldCostCentCode = $result[1];

			$query = "Select Count(*) From Temp_Production where Production_ID = '" . $SPrdId . "'";
			//echo $query; exit;
			$result = selectData($connection, $query);
			$ExistInTemp = $result[0];

			$query_checkDelivery  = "select count(*) as ProductionExist from production where production_id = '$SPrdId'";
			$result_checkDelivery = mysqli_query($connection, $query_checkDelivery) or die(mysqli_error($connection));
			$row_checkDelivery    = mysqli_fetch_array($result_checkDelivery);
			extract($row_checkDelivery);
			if ($ProductionExist > 0) {
				$transType = "U";
			} else {
				$transType = "I";
			}
			$company = explode("_", $_SESSION['dbName']);
			$currCompany = strtoupper($company[0]);

			//Check If Record Exists In Temp Tables
			if ($ExistInTemp == 1) {
				fbegin($connection);
				$query_test_temp  = "select ProductionDt_cost from temp_productiondt";
				$result_test_temp = mysqli_query($connection, $query_test_temp) or die(mysqli_error($connection));
				$row_test_temp    = mysqli_fetch_array($result_test_temp);
				//extract($row_test_temp);
				//echo $ProductionDt_cost; exit;
				if (($typeMsg = prod_post_check($connection, $SPrdId, $PRODMODE)) !== '') proddiv_fail($connection, $typeMsg, $PRODDENY);
				$query = "SELECT CopyData_TempAssemble('" . $SMode . "', " . $SPrdId . ", '" . $_SESSION['useraccount'] . "') FROM Dual ";
				//echo $query; exit;
				$result = selectData($connection, $query);
				$result = $result[0];

				if ($result != 0) {
					if (!proddiv_save($connection, 'production', $SPrdId)) proddiv_fail($connection, 'The production division could not be saved. The posting was cancelled.', $PRODDENY);
					if (($typeMsg = prod_post_type($connection, $SPrdId, $PRODMODE)) !== '') proddiv_fail($connection, $typeMsg, $PRODDENY);
					fcommit($connection);

					$query   = " SELECT Production_Reference, Costcenter_Code, Project_Code, production_date FROM Production WHERE Production_id = $SPrdId ";
					$result  = selectData($connection, $query);
					$vPrdRef = $result[0];
					$vCostCentCode = $result[1];
					$vProjectCode  = $result[2];
					$productiondate =  $result[3];

					$existCode = 0;
					if ($vOldCostCentCode != $txtCostCentCode && $Module_ReferenceByCostcenter == 1 && $vPrdRef != '') {

						$querychk = "select 1 from cashtype where Journal_Type = 'PD' and '$vOldCostCentCode' like Concat(cashtype.CostCent_Code,'%') and '$txtCostCentCode' like Concat(cashtype.CostCent_Code,'%') ";
						$reschk = mysqli_query($connection, $querychk);
						$rwchk = mysqli_fetch_row($reschk);
						$existCode = $rwchk[0];
					}
					if ($vOldProjCode != $txtProjectCode && $Module_ReferenceByProject == 1 && $vPrdRef != '') {
						// $querychk = "select 1 from sequence where '$vOldProjCode' like Concat(Sequence.Project,'%') and '$txtProjectCode' like Concat(Sequence.Project,'%') ";
						// $reschk = mysqli_query($connection, $querychk) or die(mysqli_error($connection));
						// $rwchk = mysqli_fetch_row($reschk);
						// $existCode = $rwchk[0];
						$querychk = "select 1 from cashtype where Journal_Type = 'PD' and '$vOldProjCode' like Concat(cashtype.project_code,'%') and '$txtProjectCode' like Concat(cashtype.project_code,'%') ";
						$reschk = mysqli_query($connection, $querychk);
						$rwchk = mysqli_fetch_row($reschk);
						$existCode = $rwchk[0];
					}
					if (($vPrdRef == '' || ($vOldProjCode != $txtProjectCode && $Module_ReferenceByProject == 1 && $existCode == 0) ||
							($vOldCostCentCode != $txtCostCentCode && $Module_ReferenceByCostcenter == 1 && $existCode == 0)) ||
						($Module_ReferenceByBelongsToGroup == 1 && $vPrdRef == '')
					) {

						if ($Module_ReferenceByCostcenter == 1)   $vProjCostCent = $vCostCentCode;
						else if ($Module_ReferenceByProject == 1) $vProjCostCent = $vProjectCode;
						else $vProjCostCent = '';

						fbegin($connection);
						// if ($Module_ReferenceByBelongsToGroup == 1)
						// 	$vPrdRef = get_nextsequence_belongsToGroup('production_reference', $FI_BelongsToGrp, $connection);
						// else $vPrdRef = get_nextsequence1("'" . insertMySQLDate($vPrdDate) . "'", 'production_reference', $vProjCostCent, $connection);

						$vPrdRef = get_nextsequence_belongsToGroup("'" . $productiondate . "'", 'CashType_Reference', $FI_BelongsToGrp, $connection, '', 'PD', $vProjectCode, $vCostCentCode, $accesscycle_id);


						fcommit($connection);

						$query = " UPDATE Production SET " .
							" Production_Reference = $vPrdRef " .
							" WHERE Production_id = $SPrdId ";

						if (!updateData($connection, $query, true)) {
							$message  = mysqli_error($connection);
						}
					}

					if ($Module_BiscuitPacking == 1) {
						$bpI = sprintf('%.0f', (float)$SPrdId);
						mysqli_query($connection, "Delete from ScmixerProduction where production_id = $bpI");
						if (!mysqli_query($connection, "insert into ScmixerProduction(scmixer_id,production_id,SFPackWeight_Id) select scmixer_id,production_id,SFPackWeight_Id from temp_ScmixerProduction where Production_id = $bpI"))
							$message = mysqli_error($connection);
						mysqli_query($connection, "Delete from temp_ScmixerProduction where production_id = $bpI");
					}

					if ($Module_PostToJournal == 1 && $Module_DirectStockPD == 1)
						$message = Create_AssembleJv($SPrdId, $_SESSION['dbName'], $_SESSION['dbLabel'], $_SESSION['useraccount'], $_SESSION['username']);
				} else {
					//$message  = mysqli_error($connection); 
					$message  = 'Error In CopyData_TempAssemble Function';
					frollback($connection);
				}
			}
			if ($config['log_file'] == 1) {
				$query_insertToHistory  = "call " . $config['dbName_history'] . ".InsertToHistory('$transType', '$SPrdId', '" . $_SESSION['useraccount'] . "', now(), '" . $_SESSION['dbName'] . "', 'production', '$currCompany')";
				//echo $query_insertToHistory;exit;
				$result_insertToHistory = mysqli_query($connection, $query_insertToHistory);
			}
		} else {
			$message  = mysqli_error($connection);
			frollback($connection);
		}
	} // End if($SaveAllowed == 1)
	else {
		if ($SaveAllow == 0)
			$message = "Save not allowed. Not allowed to load part of Pack/PromoPack Items.";
		else if ($ExceedLockPeriod == 1)
			$message = 'Save not allowed. Exceed Lock Period.';

		frollback($connection);
	}
}

//Add non Stock Item Mode
else if ($mode == "addNonStock" && $SPrdId != '') {
	$itemnCode_NonStock = $_POST['itemnCode_NonStock'];
	$txtProjectCode		= $_POST['txtProjectCode'];
	$txtCostCentCode	= $_POST['txtCostCentCode'];
	$nonStockPer		= $_POST['nonStockPer'];

	$ErrorExists = 0;

	if ($itemnCode_NonStock != '') {
		$sub_query = " Select Count(Item_Code) From Items " .
			" Where Item_Code = '" . $itemnCode_NonStock . "' and ifnull(Item_NonStock,0) = 1 ";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for Item Code.';
		}
	}

	if ($ErrorExists == 0) {
		$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
			" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), Project_Code, CostCent_Code " .
			" FROM Items WHERE Item_Code = '" . $itemnCode_NonStock . "'";
		$sub_result = selectData($connection, $sub_query);
		$ItemVat 	     = $sub_result[0];
		$ItemGroupCode   = $sub_result[1];
		$ItemProd        = $sub_result[2];
		$ItemTTCInc      = $sub_result[3];
		$ItemCurr		 = $sub_result[4];
		$ItemCostMethod  = $sub_result[5];
		$ItemNonStock    = $sub_result[6];
		$ItemProject     = $sub_result[7];
		$ItemCostCent    = $sub_result[8];

		if ($Module_ProjectDt == 1) {
			if (empty($ItemProject)) {
				if (empty($txtProjectCode))
					$vPrdDtProject = 'Null';
				else
					$vPrdDtProject = "'" . $txtProjectCode . "'";
			} else {
				$vPrdDtProject = "'" . $ItemProject . "'";
			}
		} else {
			if (empty($txtProjectCode))
				$vPrdDtProject = 'Null';
			else
				$vPrdDtProject = "'" . $txtProjectCode . "'";
		}

		$txtCostCentCode = "" . $txtCostCentCode;
		if ($Module_CostCenterDt == 1) {
			if (empty($ItemCostCent)) {
				if ($txtCostCentCode == '')
					$vPrdDtCostCent = 'Null';
				else
					$vPrdDtCostCent = "'" . $txtCostCentCode . "'";
			} else {
				$vPrdDtCostCent = "'" . $ItemCostCent . "'";
			}
		} else {
			if ($txtCostCentCode == '')
				$vPrdDtCostCent = 'Null';
			else
				$vPrdDtCostCent = "'" . $txtCostCentCode . "'";
		}

		$sub_query = " SELECT Trans_DirectStkDbt, Trans_DirectStkCrd, Trans_DirectStkCur, Trans_wasteDebitAcc, Trans_wasteCreditAcc, " .
			" Trans_wasteDifferenceAcc, Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc " .
			" FROM transactionsetup " .
			" WHERE Journal_type = 'PD' " .
			" AND Group_code = '" . $ItemGroupCode . "'  ";

		$sub_result = selectData($connection, $sub_query);

		$vTranStpDirectStkDbt 	 = $sub_result[0];
		$vTranStpDirectStkCrd 	 = $sub_result[1];
		$vTranStpDirectStkCur 	 = $sub_result[2];
		$vTranStpWasteDbtAcc  	 = $sub_result[3];
		$vTranStpWasteCrdAcc  	 = $sub_result[4];
		$vTranStpWasteDifAcc  	 = $sub_result[5];
		$vTranStpNonRmVatAcc  	 = $sub_result[6];
		$vTranStpRmVatAcc     	 = $sub_result[7];
		$vTranStpNonRmTTCIncAcc  = $sub_result[8];
		$vTranStpRmTTCIncAcc     = $sub_result[9];
		$vTranStpNonRmAcc        = $sub_result[10];
		$vTranStpRmAcc           = $sub_result[11];

		$vPrdDtDirectStkDbt 	 = $vTranStpDirectStkDbt;
		$vPrdDtDirectStkCrd 	 = $vTranStpDirectStkCrd;
		$vPrdDtDirectStkCur 	 = $vTranStpDirectStkCur;
		$vPrdDtWasteDbtAcc  	 = $vTranStpWasteDbtAcc;
		$vPrdDtWasteCrdAcc  	 = $vTranStpWasteCrdAcc;

		if ($ItemVat > 0) {
			if ($ItemProd == 1)	$vPrdDtItemAcc = $vTranStpNonRmVatAcc;
			else $vPrdDtItemAcc = $vTranStpRmVatAcc;
		} else {
			if ($ItemProd == 1) {
				if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpNonRmTTCIncAcc;
				else $vPrdDtItemAcc = $vTranStpNonRmAcc;
			} else {
				if ($ItemTTCInc == 1) $vPrdDtItemAcc = $vTranStpRmTTCIncAcc;
				else $vPrdDtItemAcc = $vTranStpRmAcc;
			}
		}

		$vPrdDtQty		= 1;
		$vPrdDtQtyIdeal = 0;
		$vPrdDtWaste    = 0;
		$vPrdDtiniQty   = 0;
		$vPrdDtaddQty	= 0;

		$vPrdDtCost		= 0;

		$queryCost = "select sum(ProductionDt_Quantity*ProductionDt_cost), production.Production_Date, production.Currency_Code, production.Warehouse_Code
					from temp_productiondt
					inner join temp_production as production on production.production_id = temp_productiondt.production_id
					where production.production_id = $SPrdId and ifnull(prodcutiondt_isNonStock,0) <> 1 
					group by production.production_id ";
		$resCost 	= mysqli_query($connection, $queryCost);
		$rowCost 	= mysqli_fetch_row($resCost);
		$vPrdDtCost = $rowCost[0] * $nonStockPer / 100;

		$vPrdDtCostBase1 = ConvertCurrency($rowCost[2], $base1, $rowCost[1], $vPrdDtCost, $connection);
		$vPrdDtCostBase2 = ConvertCurrency($rowCost[2], $base2, $rowCost[1], $vPrdDtCost, $connection);

		// fbegin($connection);
		// $vPrdDtId = get_nextsequence1('', 'ProductionDt_id', '', $connection);
		// fcommit($connection);


		$querydttr = "select ifnull(max(ProductionDt_id),0) from temp_productiondt where production_id = " . $SPrdId;
		$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
		$rowdttr = mysqli_fetch_row($resdttr);
		$MaxDtId = $rowdttr[0];
		$vPrdDtId = get_nextsequencedt($MaxDtId, $SPrdId, 'temp_production', 'production_dtincr', 'production_id', $connection);


		fbegin($connection);
		$queryins = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
			" Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
			" ProductionDt_CostBase2, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
			" ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_Checked, Logged_Code, " .
			" productiondt_initialQty, productiondt_addition, productiondt_oldItem, prodcutiondt_isNonStock, prodcutiondt_nonStockPer ) " .
			" VALUES ( " . $vPrdDtId . ", " . $SPrdId . ", '" . $rowCost[2] . "', '" . $rowCost[1] . "', $vPrdDtProject, $vPrdDtCostCent, '" . $rowCost[3] . "', " .
			"          '" .  trim($itemnCode_NonStock) /*preg_replace("'", "\'", trim($itemnCode_NonStock))*/ . "',  Null, 0, $vPrdDtQty, $vPrdDtQtyIdeal, $vPrdDtWaste, $vPrdDtCost, $vPrdDtCostBase1, $vPrdDtCostBase2, " .
			"          Null, '" . $vPrdDtItemAcc . "', '" . $vPrdDtDirectStkDbt . "', '" . $vPrdDtDirectStkCrd . "', '" . $vPrdDtDirectStkCur . "', '" . $vPrdDtWasteDbtAcc . "', '" . $vPrdDtWasteCrdAcc . "', " .
			"          1, '" . $_SESSION['useraccount'] . "', $vPrdDtiniQty,$vPrdDtaddQty,  '" .  trim($itemnCode_NonStock) /*preg_replace("'", "\'", trim($itemnCode_NonStock))*/ . "', 1, $nonStockPer) ";

		$resultins = mysqli_query($connection, $queryins);

		if ($resultins) {
			fcommit($connection);
		} else {
			$ErrorExists = 1;
			$message  = mysqli_error($connection);
			frollback($connection);
		}
	}
} else if ($mainmode == 'duplicateProduction' && $SPrdId != '') {

	// fbegin($connection);
	// $vPrdId = get_nextsequence1('', 'Production_id', '', $connection);
	// fcommit($connection);

	$vPrdDate = date("d/m/Y");
	$getprojCost = "Select Costcenter_Code, Project_code from production where production_id = $SPrdId ";
	$resheader = mysqli_query($connection, $getprojCost);
	$rowp = mysqli_fetch_array($resheader);
	$vCostCentCode = $rowp[0];
	$vProjectCode =  $rowp[1];


	if ($Sequence_ByCostcent == 1) $ProjCostCent = $vCostCentCode;
	else if ($Sequence_ByProject == 1)  $ProjCostCent = $vProjectCode;
	else $ProjCostCent = '';
	fbegin($connection);
	$vPrdId = get_nextsequence1("'" . insertMySQLDate($vPrdDate) . "'", 'Production_id', $ProjCostCent, $connection);
	fcommit($connection);



	$errorExist = 0;
	fbegin($connection);
	$queryheader = "insert into temp_production (Production_id, Production_Reference, Production_Date, Item_Code, SerialNo_Code, Warehouse_Code, Production_quantity, Currency_Code, Project_code,
				Costcenter_Code, Production_Remark, Journal_id, Production_Total, Production_TotalBase1, Production_TotalBase2, Production_ExpireDate, ProductionDt_Id,
				Production_edit, Size_Measure, Color_code, Production_MeanOrLastCost, Production_ItemAccount, Production_BelongsToGroup, PreProduction_id, Production_idealqty,
				Production_IdealTotal, SERIALNO_CODEREF, Production_DirectStkDbt, Production_DirectStkCrd, Production_DirectStkCur, Production_posted, Sendreceive_reference,
				Synchronized, Barcode, Production_waste, TimeStart, TimeStop, CounterStart, CounterStop, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff,
				Production_Reversed, Item_UnitCoef, Item_Unit2Qty, production_type, subgroup_code, production_WIDTH, production_WIDTHTrim, production_WIDTHTrimPer,
				production_ActualNetWidth, production_thick, production_ActualNetWeight, production_BabyQuantity, BRANCH_CODE, Production_BatchNo,
				packingdt_amountAct2, packingdt_nbrAct2, Client_Code, Quantity_Ill, production_gloss, production_Adhesion, production_Alkali, production_scuff,
				Production_investper, production_shadeStrd, production_strengthStrd, production_shadeAct, production_strengthAct, production_prevBatchno, production_referenceStd,
				production_viscosityDirect, production_viscosityReduced, packingdt_amountStrd, packingdt_nbrStrd, packingdt_amountAct, packingdt_nbrAct, User_account, Logged_Code)
				select $vPrdId, NULL, now(), Item_Code, SerialNo_Code, Warehouse_Code, Production_quantity, Currency_Code, Project_code,
				Costcenter_Code, Production_Remark, Journal_id, Production_Total, Production_TotalBase1, Production_TotalBase2, Production_ExpireDate, ProductionDt_Id,
				Production_edit, Size_Measure, Color_code, Production_MeanOrLastCost, Production_ItemAccount, Production_BelongsToGroup, PreProduction_id, Production_idealqty,
				Production_IdealTotal, SERIALNO_CODEREF, Production_DirectStkDbt, Production_DirectStkCrd, Production_DirectStkCur, Production_posted, Sendreceive_reference,
				Synchronized, Barcode, Production_waste, TimeStart, TimeStop, CounterStart, CounterStop, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff,
				Production_Reversed, Item_UnitCoef, Item_Unit2Qty, production_type, subgroup_code, production_WIDTH, production_WIDTHTrim, production_WIDTHTrimPer,
				production_ActualNetWidth, production_thick, production_ActualNetWeight, production_BabyQuantity, BRANCH_CODE, Production_BatchNo,
				packingdt_amountAct2, packingdt_nbrAct2, Client_Code, Quantity_Ill, production_gloss, production_Adhesion, production_Alkali, production_scuff,
				Production_investper, production_shadeStrd, production_strengthStrd, production_shadeAct, production_strengthAct, production_prevBatchno, production_referenceStd,
				production_viscosityDirect, production_viscosityReduced, packingdt_amountStrd, packingdt_nbrStrd, packingdt_amountAct, packingdt_nbrAct, '" . $_SESSION['useraccount'] . "', '" . $_SESSION['useraccount'] . "'
				from production where production_id = $SPrdId ";
	$resheader = mysqli_query($connection, $queryheader);
	if ($resheader && !proddiv_save($connection, 'temp_production', $vPrdId)) proddiv_fail($connection, 'The production division could not be saved. Nothing was created.', $PRODDENY);
	if ($resheader && ($typeMsg = prod_save_type($connection, 'temp_production', $vPrdId, $PRODMODE, $SPrdId)) !== '') proddiv_fail($connection, $typeMsg, $PRODDENY);
	if ($resheader) {
		$errorExist = 0;
		fcommit($connection);
	} else {
		$message  = mysqli_error($connection);
		frollback($connection);
		$errorExist = 1;
	}

	if ($errorExist == 0) {

		$querydt = "select Production_Date, Item_Code, SerialNo_Code, Warehouse_Code, ProductionDt_Quantity, Currency_Code, ProductionDt_cost, ProductionDt_CostBase1, 
					ProductionDt_CostBase2, Project_code, Costcenter_Code, ProductionDt_ExpireDate, Size_Measure, Color_Code, Item_Barcode, Productiondt_ItemAccount, Productiondt_idealqty, ProductionDt_DirectStkDbt, 
					ProductionDt_DirectStkCrd, ProductionDt_DirectStkCur, Item_CodePacked, Item_qtyPacked, Synchronized, Production_DefaultSerial, Productiondt_Remark, ProductionDt_Waste, ProductionDt_WasteDebit, 
					ProductionDt_WasteCredit, Item_UnitCoef, Item_Unit2Qty, Productionmaster_id, item_special, productiondt_Weight, productiondt_width, ProductionDt_BatchNo, ProductionDt_Checked, productiondt_heatno, 
					productiondt_stage, productiondt_initialQty, productiondt_addition, '" . $_SESSION['useraccount'] . "', productiondt_oldItem 
					from productiondt where production_id = $SPrdId ";
		$resdt = mysqli_query($connection, $querydt);
		while ($rwdt = mysqli_fetch_array($resdt)) {
			// fbegin($connection);
			// $vPrdDtId = get_nextsequence1('', 'ProductionDt_id', '', $connection);
			// fcommit($connection);


			$querydttr = "select ifnull(max(ProductionDt_id),0) from temp_productiondt where production_id = " . $vPrdId;
			$resdttr = mysqli_query($connection, $querydttr) or die(mysqli_error($connection));
			$rowdttr = mysqli_fetch_row($resdttr);
			$MaxDtId = $rowdttr[0];
			$vPrdDtId = get_nextsequencedt($MaxDtId, $vPrdId, 'temp_production', 'production_dtincr', 'production_id', $connection);

			$queryins = " insert into temp_productiondt (ProductionDt_id, Production_id, Production_Date, Item_Code, SerialNo_Code, Warehouse_Code, ProductionDt_Quantity, Currency_Code, ProductionDt_cost, ProductionDt_CostBase1, 
					ProductionDt_CostBase2, Project_code, Costcenter_Code, ProductionDt_ExpireDate, Size_Measure, Color_Code, Item_Barcode, Productiondt_ItemAccount, Productiondt_idealqty, ProductionDt_DirectStkDbt, 
					ProductionDt_DirectStkCrd, ProductionDt_DirectStkCur, Item_CodePacked, Item_qtyPacked, Synchronized, Production_DefaultSerial, Productiondt_Remark, ProductionDt_Waste, ProductionDt_WasteDebit, 
					ProductionDt_WasteCredit, Item_UnitCoef, Item_Unit2Qty, Productionmaster_id, item_special, productiondt_Weight, productiondt_width, ProductionDt_BatchNo, ProductionDt_Checked, productiondt_heatno, 
					productiondt_stage, productiondt_initialQty, productiondt_addition, Logged_Code, productiondt_oldItem) values " .
				"($vPrdDtId, $vPrdId, " . strformat($rwdt[0]) . ", " . strformat($rwdt[1]) . ", " . strformat($rwdt[2]) . ", " . strformat($rwdt[3]) . ", " . strformat($rwdt[4]) . ", " . strformat($rwdt[5]) . ", " . strformat($rwdt[6]) . ", " . strformat($rwdt[7]) . ", 
					" . strformat($rwdt[8]) . ", " . strformat($rwdt[9]) . ", " . strformat($rwdt[10]) . ", " . strformat($rwdt[11]) . ", " . strformat($rwdt[12]) . ", " . strformat($rwdt[13]) . ", " . strformat($rwdt[14]) . ", " . strformat($rwdt[15]) . ", 
					" . strformat($rwdt[16]) . ", " . strformat($rwdt[17]) . ", 
					" . strformat($rwdt[18]) . ", " . strformat($rwdt[19]) . ", " . strformat($rwdt[20]) . ", " . strformat($rwdt[21]) . ", " . strformat($rwdt[22]) . ", " . strformat($rwdt[23]) . ", " . strformat($rwdt[24]) . ", " . strformat($rwdt[25]) . ", 
					" . strformat($rwdt[26]) . ", 
					" . strformat($rwdt[27]) . ", " . strformat($rwdt[28]) . ", " . strformat($rwdt[29]) . ", " . strformat($rwdt[30]) . ", " . strformat($rwdt[31]) . ", " . strformat($rwdt[32]) . ", " . strformat($rwdt[33]) . ", 
					" . strformat($rwdt[34]) . ", " . strformat($rwdt[35]) . ", " . strformat($rwdt[36]) . ", 
					" . strformat($rwdt[37]) . ", " . strformat($rwdt[38]) . ", " . strformat($rwdt[39]) . ", '" . $_SESSION['useraccount'] . "', " . strformat($rwdt[41]) . " )";
			$resins = mysqli_query($connection, $queryins);
		}
	}

	if ($errorExist == 0)
		header("Location: ./Form_AssembleSearch.php?message=Production%20has%20been%20Copied!");
	else header("Location: ./Form_AssembleSearch.php?" . $PRODQS . "&message=" . $message);
	exit;
}

if ($SPrdId != '' && $Production_extraInfo == 1 && ($mode == "submitrecord-ajax" || $mode == "editdt-ajax")) {
	$queryCalcQty = "select sum(Productiondt_Quantity) from temp_productiondt B inner join items A on A.item_code=B.Item_Code 
				where A.Group_code != 'PKG' and Production_ID = $SPrdId;";
	$resCalcQty = mysqli_query($connection, $queryCalcQty);
	$rowCalcQty = mysqli_fetch_row($resCalcQty);
	$totalQty = 	$rowCalcQty[0];
}

//$message = preg_replace(' ','%20',$message);
//$WarningMsg = preg_replace(' ','%20',$WarningMsg);

$PPrdRemark = preg_replace(' ', '%20', $PPrdRemark);
$PPrdWhCode = preg_replace(' ', '%20', $PPrdWhCode);

$lstWarehouse  = preg_replace('#', '%23', $lstWarehouse);
$PPrdRemark    = preg_replace('#', '%23', $PPrdRemark);
$PPrdWhCode    = preg_replace('#', '%23', $PPrdWhCode);

$lstWarehouse  = preg_replace('&', '%26', $lstWarehouse);
$PPrdRemark    = preg_replace('&', '%26', $PPrdRemark);
$PPrdWhCode    = preg_replace('&', '%26', $PPrdWhCode);


if (!isset($jobCardId)) $jobCardId = isset($_POST['productionjobcard_id']) ? (int)$_POST['productionjobcard_id'] : 0;
//if($mode == "post")
//header ("Location: ./" . $PRODHOME . "?actionmode=post&mainaction=&PrPrdId=".$SPrdId."&PrPrdRef=".$vPrdRef."&message=".$message);
if ($Module_BiscuitPacking == 1 && $SPrdId != '' && isset($_REQUEST['txtShift']) && in_array($mode, array('submitrecord', 'submitrecord-ajax', 'loadmaterials', 'loadmaterialsproj', 'addNonStock', 'editqty', 'changeprodqty', 'changeprodqtyideal'), true)) {
	// loading materials / changing the quantity recalculate the Unit2 total themselves: the posted (old) value must not overwrite it
	$bpKeepTot = in_array($mode, array('loadmaterials', 'changeprodqty', 'changeprodqtyideal'), true);
	if (!$bpKeepTot && in_array($mode, array('submitrecord', 'submitrecord-ajax'), true) && isset($_REQUEST['txtqtyill']) && is_numeric($_REQUEST['txtqtyill']) && bp_show_unit2($connection))
		mysqli_query($connection, "UPDATE Temp_Production SET Quantity_Ill = " . $_REQUEST['txtqtyill'] . " WHERE Production_id = " . sprintf('%.0f', (float)$SPrdId));
	mysqli_query($connection, "UPDATE Temp_Production SET production_Shift = '" . mysqli_real_escape_string($connection, $_REQUEST['txtShift']) . "'" . ($bpKeepTot ? "" : ", production_totUnit2Qty = " .
		(is_numeric(isset($_REQUEST['txtUnit2TotQty']) ? $_REQUEST['txtUnit2TotQty'] : '') ? $_REQUEST['txtUnit2TotQty'] : 'NULL')) . " WHERE Production_id = " . sprintf('%.0f', (float)$SPrdId));
}
if ($Module_BiscuitPacking == 1 && $SPrdId != '' && isset($_REQUEST['itemunit2val']) && in_array($mode, array('submitrecord', 'submitrecord-ajax'), true) && $ErrorExists == 0) {
	$bpWhere = "Production_ID = " . sprintf('%.0f', (float)$SPrdId);
	if (preg_match('/^\d+$/', (string)$SPrdDtId)) $bpWhere .= " AND ProductionDt_ID = " . $SPrdDtId;
	else $bpWhere .= " AND Item_Code = '" . mysqli_real_escape_string($connection, trim($txtItemCode)) . "'";
	mysqli_query($connection, "UPDATE temp_productiondt SET productiondt_ItemUnit2 = '" . mysqli_real_escape_string($connection, (string)$_REQUEST['itemunit2']) . "', productiondt_ItemUnit2Val = " .
		(is_numeric($_REQUEST['itemunit2val']) ? $_REQUEST['itemunit2val'] : 0) . ", productiondt_ItemUnit2Qty = " . (is_numeric($_REQUEST['itemunit2val']) ? $_REQUEST['itemunit2val'] : 0) . " * ifNull(ProductionDt_Quantity,0) WHERE $bpWhere" .
		(preg_match('/^\d+$/', (string)$SPrdDtId) ? '' : " ORDER BY ProductionDt_ID DESC LIMIT 1"));
}
if ($biscuitFromReport == 1) {
	header("Location: ./" . $PRODHOME . "?actionmode=&mainaction=edit&txtPrdId=" . $SPrdId . "&message=" . urlencode($message));
} else if ($mode == "post") {
	if ($SaveAllow == 1 && $ErrorExists == 0 && $ExceedLockPeriod == 0)
		header("Location: ./" . $PRODHOME . "?actionmode=" . $mode . "&mainaction=" . $mainmode . "&PrPrdId=" . $SPrdId . "&PrPrdRef=" . $vPrdRef . "&message=" . $message);
	else
		header("Location: ./" . $PRODHOME . "?actionmode=submitrecord&mainaction=" . $mainmode . "&txtPrdId=" . $SPrdId . "&message=" . $message . (!empty($jobCardId) ? "&productionjobcard_id=" . (int)$jobCardId : ''));
} else if ($mode == "" && $mainmode == "delete")
	header("Location: ./Form_AssembleSearch.php?" . $PRODQS . "&message=" . $message);
else if ($mode == "" && $mainmode == "deletepending")
	header("Location: ./Form_AssembleSearchPending.php?" . $PRODQS);
else if ($mode == "cancel")
	header("Location: ./" . $PRODHOME . "?message=" . $message);
//else if ($mode == "deletedt" )		
//header ("Location: ./" . $PRODHOME . "?actionmode=".$mode."&mainaction=".$mainmode."&txtPrdId=".$SPrdId."&message=".$message);	
else if ($mode == "editdt")
	header("Location: ./Form_AssembleDetail.php?actionmode=" . $mode . "&mainaction=" . $mainmode . "&PPrdId=" . $SPrdId . "&PPrdDate=" . $PPrdDate . "&PPrdDtId=" . $SPrdDtId . "&message=" . $message);
else if ($mode == "" && $mainmode == "search")
	header("Location: ./Form_AssembleSearch.php?PMode=" . ($message != '' ? '0' : '1') . "&" . $PRODQS . "&message=" . urlencode($message));
else if ($mode == "loadmaterials" || $mode == 'loadmaterialsproj' || $mode == 'addNonStock')
	header("Location: ./" . $PRODHOME . "?actionmode=" . $mode . "&mainaction=" . $mainmode . "&txtPrdId=" . $SPrdId . "&message=" . $message . (!empty($jobCardId) ? "&productionjobcard_id=" . (int)$jobCardId : '') .
		($sbRefused ? "&semibatch_no=" . urlencode($sbReq) . "&semibatch_retry=1&semibatch_item=" . urlencode(trim((string)$vPrdItemCode)) . "&semibatch_wh=" . urlencode(trim((string)$vPrdWhCode)) . "&semibatch_qty=" . urlencode(trim((string)$vPrdQty)) . "&semibatch_sfqty=" . urlencode(isset($_REQUEST['semibatch_sfqty']) ? substr(trim((string)$_REQUEST['semibatch_sfqty']), 0, 20) : '') : ''));
else if ($mode == "" && $mainmode == "loadpreprod")
	header("Location: ./Form_Assemble_LoadPreprod.php?PMode=1&" . $PRODQS . "&actionmode=" . $mode . "&mainaction=" . $mainmode . "&GeneratedId=" . $SPrdId . "&message=" . $message);
else if ($mode == "editqty" && $mainmode == "")
	header("Location: ./Form_AssembleSerialNo.php?SRPrdId=" . $SPrdId . "&PMode=1&message=" . $message);
else if ($mode == "changecurrency")
	header("Location: ./" . $PRODHOME . "?actionmode=submitrecord&mainaction=" . $mainmode . "&txtPrdId=" . $SPrdId . "&message=" . $message . (!empty($jobCardId) ? "&productionjobcard_id=" . (int)$jobCardId : ''));
else if ($mode == "changeprodqty" or $mode == "changeprodqtyideal")
	header("Location: ./" . $PRODHOME . "?actionmode=submitrecord&mainaction=" . $mainmode . "&txtPrdId=" . $SPrdId . "&message=" . $message . (!empty($jobCardId) ? "&productionjobcard_id=" . (int)$jobCardId : ''));
else if ($mode == "submitrecord") {
	header("Location: ./Form_AssembleDetail.php?actionmode=" . $mode . "&mainaction=" . $mainmode . "&PPrdId=" . $PPrdId . "&PPrdDate=" . $PPrdDate .
		"&PPrdExpireDate=" . $PPrdExpireDate . "&PPrdItemCode=" . $PPrdItemCode . "&PPrdWhCode=" . $PPrdWhCode . "&PPrdCurr=" . $PPrdCurr .
		"&PPrdProjectCode=" . $PPrdProjectCode . "&PPrdCostCentCode=" . $PPrdCostCentCode . "&PPrdQty=" . $PPrdQty . "&PPrdQtyIdeal=" . $PPrdQtyIdeal .
		"&PPrdWaste=" . $PPrdWaste . "&PPrdRemark=" . $PPrdRemark . "&message=" . $message);
} else if ($mode == "" && $mainmode == "loadsorder")
	header("Location: ./Form_Production_LoadSorder.php?PMode=1&GeneratedId=" . $SPrdId . "&message=" . $message . "&SSorId=" . $SSorId);
else if ($mode == "transferDataFG")
	header("Location: ./Form_AssembleSearch.php?PMode=0&" . $PRODQS);


//echo $mode; exit;
//echo $mainmode;exit;

$return_arr = array();

$row_array['message'] = $message;
$row_array['transid'] = $SPrdId;
$row_array['totalQty'] = $totalQty;

array_push($return_arr, $row_array);
echo json_encode($return_arr);



/* Job Card production: scale the saved Job Card materials (productionjobcardrm) to the production quantity.
   PackDt is never read here. Returns '' on success, otherwise the error message (nothing is written on error). */
function asmjc_dec($v)
{
	$s = sprintf('%.8F', (float)$v);
	$s = rtrim(rtrim($s, '0'), '.');
	return ($s === '' || $s === '-0') ? '0' : $s;
}

function asmjc_scale_snapshot($connection, $jobCardId, $prodId, $newQty, $idealQty, $PRODMODE, $disableIdeal, $kind, $headerSet)
{
	$jobCardId = (int)$jobCardId;
	$prodId = (int)$prodId;
	$user = mysqli_real_escape_string($connection, $_SESSION['useraccount']);
	$hdrRes = mysqli_query($connection, "SELECT Item_Code, Warehouse_Code FROM temp_production WHERE Production_ID=$prodId AND Logged_Code='$user'");
	$hdr = $hdrRes ? mysqli_fetch_assoc($hdrRes) : null;
	if (!$hdr) return 'The production record was not found.';
	if (!is_numeric($newQty) || (float)$newQty <= 0) return 'Enter a production quantity above 0.';
	$cardRes = mysqli_query($connection, "SELECT c.Item_Code, c.productionjobcard_quantity AS qty, c.dailyjobdt_id, j.dailyjob_status, j.dailyjob_confirmedtowh
		FROM productionjobcard c
		INNER JOIN items i ON i.Item_Code=c.Item_Code
		LEFT JOIN dailyjobdt d ON d.dailyjobdt_id=c.dailyjobdt_id
		LEFT JOIN dailyjob j ON j.dailyjob_id=d.dailyjob_id
		WHERE c.productionjobcard_id=$jobCardId AND c.productionjobcard_cancelleddate IS NULL
		AND (c.productionjobcard_gated=0 OR c.productionjobcard_releaseddate IS NOT NULL) AND " . prod_doc_pred($PRODMODE, 'i'));
	$card = $cardRes ? mysqli_fetch_assoc($cardRes) : null;
	if (!$card || $card['Item_Code'] !== $hdr['Item_Code'] || (float)$card['qty'] <= 0) return 'The production item does not match the selected Job Card, or the Job Card is cancelled or not released.';
	if ((int)$card['dailyjobdt_id'] > 0 && (string)$card['dailyjob_status'] !== 'CONFIRMED') return 'The Production Plan of this Job Card is not confirmed.';
	$cardQty = (float)$card['qty'];
	if ((float)$newQty > $cardQty + 0.00005) return 'The production quantity cannot be more than the Job Card quantity (' . asmjc_dec($cardQty) . ').';
	$planWip = (string)$card['dailyjob_status'] === 'CONFIRMED' ? trim((string)$card['dailyjob_confirmedtowh']) : '';
	$hdrWh = trim((string)$hdr['Warehouse_Code']);
	$snapRes = mysqli_query($connection, "SELECT productionjobcardrm_id, Item_Code, Warehouse_Code, productionjobcardrm_quantity, productionjobcardrm_level, productionjobcardrm_seq
		FROM productionjobcardrm WHERE productionjobcard_id=$jobCardId");
	if (!$snapRes || mysqli_num_rows($snapRes) === 0) return 'The Job Card has no saved raw materials.';
	$snap = array();
	while ($r = mysqli_fetch_assoc($snapRes)) {
		$wh = trim((string)$r['Warehouse_Code']) !== '' ? trim((string)$r['Warehouse_Code']) : $hdrWh;
		$consume = $planWip !== '' ? $planWip : $wh;
		$snap[] = array('id' => (int)$r['productionjobcardrm_id'], 'qty' => (float)$r['productionjobcardrm_quantity'], 'seq' => (float)number_format((float)$r['productionjobcardrm_seq'], 4, '.', ''),
			'key' => strtolower(trim((string)$r['Item_Code'])) . '|' . strtolower($consume) . '|' . (int)$r['productionjobcardrm_level']);
	}
	/* same order as the loader: seq rounded with number_format(4), then productionjobcardrm_id */
	usort($snap, function ($a, $b) {
		if ($a['seq'] != $b['seq']) return $a['seq'] < $b['seq'] ? -1 : 1;
		return $a['id'] - $b['id'];
	});
	$tmpRes = mysqli_query($connection, "SELECT ProductionDt_ID, Item_code, Warehouse_Code, productiondt_stage FROM temp_productiondt WHERE Production_ID=$prodId ORDER BY ProductionDt_ID");
	if (!$tmpRes) return 'Unable to read the production materials.';
	$tmp = array();
	while ($r = mysqli_fetch_assoc($tmpRes)) {
		$tmp[] = array('dt' => (int)$r['ProductionDt_ID'],
			'key' => strtolower(trim((string)$r['Item_code'])) . '|' . strtolower(trim((string)$r['Warehouse_Code'])) . '|' . (int)$r['productiondt_stage']);
	}
	/* temp_productiondt keeps no Job Card row id. Loading inserts exactly one production row per saved Job Card row, in the order
	   (rounded seq, productionjobcardrm_id), with ascending ProductionDt_ID. So the n-th saved row is the n-th production row.
	   Every position must agree on material / warehouse / level and the counts must be equal; otherwise nothing is changed. */
	if (count($tmp) !== count($snap)) return 'The materials of this production no longer match the saved Job Card rows (rows were added, deleted or failed to load). Reload the Job Card into a new production.';
	$pairs = array();
	foreach ($snap as $n => $s) {
		if ($tmp[$n]['key'] !== $s['key']) return 'Production row ' . ($n + 1) . ' does not match its saved Job Card row. Reload the Job Card into a new production.';
		$pairs[] = array('dt' => $tmp[$n]['dt'], 'qty' => $s['qty']);
	}
	$idealBase = (is_numeric($idealQty) && (float)$idealQty > 0) ? (float)$idealQty : (float)$newQty;
	fbegin($connection);
	foreach ($pairs as $p) {
		$q = $p['qty'] * (float)$newQty / $cardQty;
		$ideal = ((int)$disableIdeal == 0) ? $p['qty'] * $idealBase / $cardQty : 0;
		$waste = ((int)$disableIdeal == 0) ? $ideal - $q : 0;
		if ($kind === 'qty')
			$set = "ProductionDt_Quantity=" . asmjc_dec($q) . ", ProductionDt_IdealQty=" . asmjc_dec($ideal) . ", ProductionDt_Waste=" . asmjc_dec($waste) . ", productiondt_initialQty=" . asmjc_dec((int)$disableIdeal == 0 ? $q : 0);
		elseif ($kind === 'ideal')
			$set = "ProductionDt_IdealQty=" . asmjc_dec($ideal) . ", ProductionDt_Waste=" . asmjc_dec($waste);
		else
			$set = "ProductionDt_Quantity=" . asmjc_dec($q) . ", ProductionDt_IdealQty=" . asmjc_dec((int)$disableIdeal == 0 ? $q : 0) . ", ProductionDt_Waste=0";
		if (!mysqli_query($connection, "UPDATE temp_productiondt SET $set WHERE Production_ID=$prodId AND ProductionDt_ID=" . (int)$p['dt'])) {
			$err = mysqli_error($connection);
			frollback($connection);
			return $err !== '' ? $err : 'Unable to update the production materials.';
		}
	}
	if (!mysqli_query($connection, "UPDATE Temp_Production SET $headerSet WHERE Production_ID=$prodId")) {
		$err = mysqli_error($connection);
		frollback($connection);
		return $err !== '' ? $err : 'Unable to update the production quantity.';
	}
	fcommit($connection);
	return '';
}

// Production Recipe (recipe / recipedt): the active recipe of an item on a date, with the colour lines it uses
// (common lines plus the recipe default colour). Returns null when the item has no active recipe: the old PackDt recipe is used.
// SModule PRODUCTION_RECIPE_SOURCE (Boolean): 1 = Packing reads its materials from the Production Recipe, 0 or missing = from PackDt.
function asm_recipe_source($connection)
{
	static $v = null;
	if ($v === null) {
		$v = function_exists('getSmodulevalue') ? (int)@getSmodulevalue('PRODUCTION_RECIPE_SOURCE', 'int', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection) : 0;
		if ($v < 0 || $v > 1) $v = 0;
	}
	return $v;
}

/*
 * What is left of a posted Semi Production batch per item and warehouse: the batch quantity (Production_ItemType SEMIFINISHED,
 * Production_BatchNo) minus the lines of other production documents that consume that item with ProductionDt_BatchNo = the batch.
 * Posted documents count only when no edit copy of them is open, edit copies and drafts count from temp_productiondt
 * (same rule as the ERP's material-by-project check). $excludeDraftId leaves out the document being worked on.
 * Returns array of array('item', 'wh', 'rem') with rem > 0, or null when a query failed (callers must stop).
 */
function asm_semi_batch_balance($connection, $batch, $item = '', $excludeDraftId = 0)
{
    $b = mysqli_real_escape_string($connection, $batch);
    $ex = (float)$excludeDraftId;
    $itemSql = $item !== '' ? " AND p.Item_Code='" . mysqli_real_escape_string($connection, $item) . "'" : '';
    $itemDt = $item !== '' ? " AND pd.Item_code='" . mysqli_real_escape_string($connection, $item) . "'" : '';
    $bal = array();
    $q = mysqli_query($connection, "SELECT p.Item_Code, IFNULL(p.Warehouse_Code,''), SUM(IFNULL(p.Production_Quantity,0)) FROM production p WHERE p.Production_BatchNo='$b' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p') . $itemSql . " GROUP BY p.Item_Code, p.Warehouse_Code");
    if (!$q) return null;
    while ($r = mysqli_fetch_row($q)) $bal[strtolower(trim($r[0])) . "\t" . strtolower(trim($r[1]))] = array('item' => $r[0], 'wh' => trim($r[1]), 'rem' => (float)$r[2]);
    if (!count($bal)) return array();
    $sqls = array(
        "SELECT pd.Item_code, IFNULL(pd.Warehouse_Code,''), SUM(IFNULL(pd.ProductionDt_Quantity,0)) FROM productiondt pd JOIN production h ON h.Production_ID=pd.Production_ID
            LEFT JOIN temp_production t ON t.Production_ID=h.Production_ID
            WHERE t.Production_ID IS NULL AND h.Production_ID<>$ex AND NOT " . prod_hdr_pred('SEMI', 'h') . " AND " . proddiv_prod_pred('h') . " AND TRIM(IFNULL(pd.ProductionDt_BatchNo,''))='$b'$itemDt GROUP BY pd.Item_code, pd.Warehouse_Code",
        "SELECT pd.Item_code, IFNULL(pd.Warehouse_Code,''), SUM(IFNULL(pd.ProductionDt_Quantity,0)) FROM temp_productiondt pd JOIN temp_production h ON h.Production_ID=pd.Production_ID
            WHERE h.Production_ID<>$ex AND NOT " . prod_hdr_pred('SEMI', 'h') . " AND " . proddiv_prod_pred('h') . " AND IFNULL(pd.ProductionDt_Checked,1)=1 AND TRIM(IFNULL(pd.ProductionDt_BatchNo,''))='$b'$itemDt GROUP BY pd.Item_code, pd.Warehouse_Code");
    foreach ($sqls as $sql) {
        $q = mysqli_query($connection, $sql);
        if (!$q) return null;
        while ($r = mysqli_fetch_row($q)) {
            $k = strtolower(trim($r[0])) . "\t" . strtolower(trim($r[1]));
            if (isset($bal[$k])) $bal[$k]['rem'] -= (float)$r[2];
        }
    }
    $out = array();
    foreach ($bal as $row) if ($row['rem'] > 0.00005) $out[] = $row;
    return $out;
}

/* Post check: every semi-finished material line that names a batch must take that item from a posted Semi Production batch,
   from a warehouse that still holds that much of it. Any failed query refuses the post. */
function asm_semi_batch_post_check($connection, $draftId, $hdrBatch = null, $hdrItem = null, $dateSql = '')
{
    $id = (float)$draftId;
    $fail = 'The semi batch quantities could not be checked. Nothing was posted.';
    if ($hdrBatch === null) {
        $hq = mysqli_query($connection, "SELECT IFNULL(Production_BatchNo,''), IFNULL(Item_Code,'') FROM temp_production WHERE Production_ID=$id");
        $hr = $hq ? mysqli_fetch_row($hq) : null;
        if (!$hr) return $fail;
        $hdrBatch = $hr[0];
        $hdrItem = $hr[1];
    }
    $hdrBatch = trim((string)$hdrBatch);
    $hdrItem = trim((string)$hdrItem);
    if ($hdrBatch !== '') {
        $hb = mysqli_query($connection, "SELECT DISTINCT p.Item_Code FROM production p WHERE p.Production_BatchNo='" . mysqli_real_escape_string($connection, $hdrBatch) . "' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p'));
        if (!$hb) return $fail;
        $sfs = array();
        while ($r = mysqli_fetch_row($hb)) $sfs[] = $r[0];
        if (count($sfs)) {
            $fq = mysqli_query($connection, "SELECT 1 FROM items WHERE Item_Code='" . mysqli_real_escape_string($connection, $hdrItem) . "' AND " . prod_type_sql('items', 'items_type') . "='FINISHEDGOOD' LIMIT 1");
            if (!$fq) return $fail;
            if (!mysqli_fetch_row($fq)) return 'Packing semi batch ' . $hdrBatch . ' needs a finished item (FINISHEDGOOD) as the product.';
        }
        foreach ($sfs as $sf) {
            $sfEsc = mysqli_real_escape_string($connection, $sf);
            $miss = mysqli_query($connection, "SELECT SUM(TRIM(IFNULL(pd.ProductionDt_BatchNo,''))=''), SUM(TRIM(IFNULL(pd.ProductionDt_BatchNo,''))='" . mysqli_real_escape_string($connection, $hdrBatch) . "' AND IFNULL(pd.ProductionDt_Quantity,0)>0)
                FROM temp_productiondt pd WHERE pd.Production_ID=$id AND IFNULL(pd.ProductionDt_Checked,1)=1 AND pd.Item_code='$sfEsc'");
            $mr = $miss ? mysqli_fetch_row($miss) : null;
            if (!$mr) return $fail;
            if ((int)$mr[0] > 0) return 'This Packing is made from semi batch ' . $hdrBatch . ': every ' . $sf . ' material line must keep batch number ' . $hdrBatch . '. Enter it on the line and save again.';
            if ((int)$mr[1] <= 0) return 'This Packing is made from semi batch ' . $hdrBatch . ': keep at least one checked ' . $sf . ' material line with batch ' . $hdrBatch . ' and a quantity above zero.';
            $idm = asm_fg_identity_msg($connection, $hdrItem, $sf, $dateSql);
            if ($idm !== '') return $idm;
        }
    }
    $q = mysqli_query($connection, "SELECT TRIM(pd.ProductionDt_BatchNo), pd.Item_code, IFNULL(pd.Warehouse_Code,''), SUM(IFNULL(pd.ProductionDt_Quantity,0)) FROM temp_productiondt pd
        JOIN items i ON i.Item_Code=pd.Item_code
        WHERE pd.Production_ID=" . (float)$draftId . " AND IFNULL(pd.ProductionDt_Checked,1)=1 AND TRIM(IFNULL(pd.ProductionDt_BatchNo,''))<>''
        AND " . prod_type_sql('i', 'items_type') . "='SEMIFINISHED' GROUP BY TRIM(pd.ProductionDt_BatchNo), pd.Item_code, pd.Warehouse_Code");
    if (!$q) return 'The semi batch quantities could not be checked. Nothing was posted.';
    while ($r = mysqli_fetch_row($q)) {
        $bal = asm_semi_batch_balance($connection, $r[0], $r[1], $draftId);
        if ($bal === null) return 'The semi batch quantities could not be checked. Nothing was posted.';
        $exists = mysqli_query($connection, "SELECT 1 FROM production p WHERE p.Production_BatchNo='" . mysqli_real_escape_string($connection, $r[0]) . "' AND p.Item_Code='" . mysqli_real_escape_string($connection, $r[1]) . "' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p') . " LIMIT 1");
        if (!$exists) return 'The semi batch quantities could not be checked. Nothing was posted.';
        if (!mysqli_fetch_row($exists)) return 'Batch ' . $r[0] . ' is not a posted Semi Production batch of ' . $r[1] . ' in this production division.';
        $left = 0.0;
        foreach ($bal as $bb) if (strcasecmp($bb['wh'], trim($r[2])) === 0) $left += $bb['rem'];
        if ((float)$r[3] > $left + 0.00005) return 'Semi batch ' . $r[0] . ': ' . $r[1] . ' quantity ' . round((float)$r[3], 4) . ' from warehouse ' . $r[2] . ' is more than the batch still holds there (' . round($left, 4) . '; the rest is used by other production documents).';
    }
    return '';
}

function asm_recipe_head($connection, $item, $dateSql)
{
	$t = @mysqli_query($connection, "SHOW TABLES LIKE 'recipedt'");
	if (!$t || !mysqli_fetch_row($t)) return null;
	if (asm_recipe_source($connection) < 1) return null;
	$i = mysqli_real_escape_string($connection, (string)$item);
	$d = mysqli_real_escape_string($connection, substr((string)$dateSql, 0, 10));
	$r = mysqli_query($connection, "SELECT recipe_id, IFNULL(recipe_batchqty,0), IFNULL(recipe_color,'') FROM recipe WHERE Item_Code='$i' AND recipe_status=1
		AND (recipe_validfrom IS NULL OR recipe_validfrom<='$d') AND (recipe_validto IS NULL OR recipe_validto>='$d') ORDER BY recipe_version DESC LIMIT 1");
	$h = $r ? mysqli_fetch_row($r) : null;
	if (!$h || (float)$h[1] <= 0) return null;
	$color = '';
	$cc = @mysqli_query($connection, "SHOW COLUMNS FROM recipedt LIKE 'TpgColor_Code'");
	if ($cc && mysqli_fetch_row($cc)) {
		$pick = '';
		$first = '';
		$cr = mysqli_query($connection, "SELECT TpgColor_Code FROM recipedt WHERE recipe_id=" . (int)$h[0] . " AND IFNULL(TpgColor_Code,'')<>'' GROUP BY TpgColor_Code ORDER BY MIN(recipedt_id)");
		while ($cr && ($x = mysqli_fetch_row($cr))) {
			if ($first === '') $first = (string)$x[0];
			if (trim((string)$h[2]) !== '' && strcasecmp((string)$x[0], trim((string)$h[2])) == 0) $pick = (string)$x[0];
		}
		if ($pick === '') $pick = $first;
		if ($pick !== '') $color = " AND (IFNULL(d.TpgColor_Code,'')='' OR d.TpgColor_Code='" . mysqli_real_escape_string($connection, $pick) . "')";
	}
	$where = "d.recipe_id=" . (int)$h[0] . " AND d.recipedt_stage=1 AND d.recipedt_type='M' AND IFNULL(d.recipedt_qty,0)<>0 AND IFNULL(d.Item_Code,'')<>''"
		. " AND (d.recipedt_fromdate IS NULL OR d.recipedt_fromdate<='$d') AND (d.recipedt_todate IS NULL OR d.recipedt_todate>='$d')" . $color;
	return array('id' => (int)$h[0], 'batch' => (float)$h[1], 'where' => $where, 'color' => isset($pick) ? $pick : '');
}

// Material rows for Load Materials, in the column order of the PackDt query they replace.
function asm_recipe_load_sql($connection, $item, $dateSql)
{
	$h = asm_recipe_head($connection, $item, $dateSql);
	if (!$h) return null;
	return array('batch' => $h['batch'], 'sql' => "SELECT r.Item_Code, d.Item_Code, NULL AS Group_Code, d.recipedt_qty AS PackDt_Quantity, 0 AS PackDt_CostPercentage, 0 AS PackDt_PreCosting,
		1 AS ItemChecked, '' AS item_stage, IFNULL(d.Warehouse_Code,'') AS Warehouse_Code, d.recipedt_seq AS recipe_seq, d.recipedt_id AS recipe_id
		FROM recipedt d JOIN recipe r ON r.recipe_id=d.recipe_id WHERE " . $h['where'] . " ORDER BY d.recipedt_seq, d.recipedt_id");
}

// Material rows for the quantity changes of a production, in the column order of the PackDt query they replace.
function asm_recipe_change_sql($connection, $item, $date, $prodId)
{
	$dateSql = preg_match('#^(\d{2})/(\d{2})/(\d{4})#', (string)$date, $m) ? $m[3] . '-' . $m[2] . '-' . $m[1] : substr((string)$date, 0, 10);
	$h = asm_recipe_head($connection, $item, $dateSql);
	if (!$h) return '';
	return "SELECT r.Item_Code, d.Item_Code, d.recipedt_qty, 0, r.recipe_batchqty FROM recipedt d JOIN recipe r ON r.recipe_id=d.recipe_id
		INNER JOIN Temp_ProductionDt t ON t.Item_Code=d.Item_Code AND t.Production_ID=" . (float)$prodId . " WHERE " . $h['where'];
}

// Packing a semi batch: what will be loaded. 'recipe' = the active recipe of the finished item uses the semi item (its quantities apply),
// 'template' = the recipe holds packaging only (the semi item is added with the quantity the user entered), 'manual' = no recipe (packaging is entered on the grid).
// error <> '' refuses the load; a failed query refuses it too.
function asm_semi_pack_plan($connection, $batch, $fg, $containers, $dateSql, $sfqtyIn, $nameOk, $excludeId = 0)
{
	$p = array('error' => '', 'code' => '', 'sf' => '', 'sfdesc' => '', 'unit' => '', 'kind' => '', 'sfqty' => 0.0, 'bal' => array(), 'rows' => array(), 'batchqty' => 0.0);
	$fail = 'The semi batch, the finished item or its recipe could not be checked. Nothing was loaded.';
	$e = function ($v) use ($connection) { return mysqli_real_escape_string($connection, trim((string)$v)); };
	$fgRow = null;
	if ($fg !== '') {
		$fq = mysqli_query($connection, "SELECT Item_Description FROM items WHERE Item_Code='" . $e($fg) . "' AND " . prod_type_sql('items', 'items_type') . "='FINISHEDGOOD' LIMIT 1");
		if (!$fq) { $p['error'] = $fail; return $p; }
		$fgRow = mysqli_fetch_row($fq);
	}
	if (!$fgRow) { $p['error'] = 'Select the finished item (FINISHEDGOOD) to pack semi batch ' . $batch . '.'; return $p; }
	$sq = mysqli_query($connection, "SELECT p.Item_Code, IFNULL(i.Item_Description,''), IFNULL(i.Item_UnitSalesDesc,'') FROM production p JOIN items i ON i.Item_Code=p.Item_Code
		WHERE p.Production_BatchNo='" . $e($batch) . "' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p') . " GROUP BY p.Item_Code, i.Item_Description, i.Item_UnitSalesDesc");
	if (!$sq) { $p['error'] = $fail; return $p; }
	$sfs = array();
	while ($r = mysqli_fetch_row($sq)) $sfs[] = $r;
	if (!count($sfs)) { $p['error'] = 'Semi batch ' . $batch . ' was not found in this production division.'; return $p; }
	if (count($sfs) > 1) { $p['error'] = 'Semi batch ' . $batch . ' holds several semi-finished items. A Packing document takes a batch of one item.'; return $p; }
	$sf = $sfs[0][0];
	$sfDesc = $sfs[0][1];
	$p['sf'] = $sf;
	$p['sfdesc'] = $sfDesc;
	$p['unit'] = $sfs[0][2];
	$u = $p['unit'] !== '' ? ' ' . $p['unit'] : '';
	if (!is_numeric($containers) || (float)$containers <= 0) { $p['error'] = 'Enter the number of finished containers to produce.'; $p['code'] = 'qty'; return $p; }
	$bal = asm_semi_batch_balance($connection, $batch, $sf, $excludeId);
	if ($bal === null) { $p['error'] = 'The quantity left in semi batch ' . $batch . ' could not be checked. Nothing was loaded.'; return $p; }
	if (!count($bal)) { $p['error'] = 'Semi batch ' . $batch . ' has no quantity left: it is already used by other production documents (posted or draft).'; return $p; }
	$left = 0.0;
	foreach ($bal as $b) $left += $b['rem'];
	$p['bal'] = $bal;

	$rows = array();
	$batchQty = 0.0;
	$rec = asm_recipe_load_sql($connection, $fg, $dateSql);
	if ($rec) {
		$q = mysqli_query($connection, $rec['sql']);
		if (!$q) { $p['error'] = $fail; return $p; }
		while ($r = mysqli_fetch_row($q)) $rows[] = $r;
		$batchQty = (float)$rec['batch'];
	} elseif (asm_recipe_source($connection) < 1) {
		$d = $e(substr((string)$dateSql, 0, 10));
		$q = mysqli_query($connection, "SELECT Item_Code, Item_CodePackDt, Group_Code, IFNULL(PackDt_Quantity,1), PackDt_CostPercentage, IFNULL(PackDt_PreCosting,0), 1, item_stage, Warehouse_Code FROM PackDt
			WHERE Item_Code='" . $e($fg) . "' AND (PackDt_FromDate IS NULL OR PackDt_FromDate='0000-00-00' OR DATE(PackDt_FromDate)<='$d') AND (PackDt_ToDate IS NULL OR PackDt_ToDate='0000-00-00' OR DATE(PackDt_ToDate)>='$d')");
		if (!$q) { $p['error'] = $fail; return $p; }
		while ($r = mysqli_fetch_row($q)) $rows[] = $r;
		$iq = mysqli_query($connection, "SELECT IFNULL(Item_QtyToBeProduced,1) FROM items WHERE Item_Code='" . $e($fg) . "'");
		$ir = $iq ? mysqli_fetch_row($iq) : null;
		if (!$ir) { $p['error'] = $fail; return $p; }
		$batchQty = (float)$ir[0];
	}
	$types = array();
	if (count($rows)) {
		$codes = array();
		foreach ($rows as $r) $codes["'" . $e($r[1]) . "'"] = 1;
		$tq = mysqli_query($connection, "SELECT Item_Code, " . prod_type_sql('items', 'items_type') . " FROM items WHERE Item_Code IN (" . implode(',', array_keys($codes)) . ")");
		if (!$tq) { $p['error'] = $fail; return $p; }
		while ($t = mysqli_fetch_row($tq)) $types[strtolower(trim($t[0]))] = $t[1];
	}
	$sfNeed = 0.0;
	$other = '';
	foreach ($rows as $r) {
		$code = trim((string)$r[1]);
		if (strcasecmp($code, $sf) === 0) { $sfNeed += (float)$r[3]; continue; }
		if ($other === '' && isset($types[strtolower($code)]) && $types[strtolower($code)] === 'SEMIFINISHED') $other = $code;
		$p['rows'][] = $r;
	}
	if ($sfNeed > 0.00005) {
		if ($batchQty <= 0) { $p['error'] = 'The recipe of ' . $fg . ' has no batch quantity. Correct the Production Recipe.'; return $p; }
		$p['kind'] = 'recipe';
		$p['sfqty'] = $sfNeed * (float)$containers / $batchQty;
	} else {
		if ($other !== '') { $p['error'] = 'The recipe of ' . $fg . ' uses ' . $other . ', another semi-finished product. ' . $fg . ' cannot be packed from ' . $sf . ' without changing the product. Select a finished item of ' . $sf . '.'; return $p; }
		$idm = asm_fg_identity_msg($connection, $fg, $sf, $dateSql);
		if ($idm !== '') { $p['error'] = $idm; return $p; }
		$fgName = strtolower(trim((string)$fgRow[0]));
		$sfName = strtolower(trim((string)$sfDesc));
		if (!$nameOk && ($sfName === '' || strpos($fgName, $sfName) !== 0)) {
			$p['code'] = 'name';
			$p['error'] = $fg . ' (' . trim((string)$fgRow[0]) . ') is not named after ' . $sf . ' (' . trim((string)$sfDesc) . ') and its recipe does not use ' . $sf . '. Check the finished item, then click Load Materials again and confirm it.';
			return $p;
		}
		$p['kind'] = count($p['rows']) ? 'template' : 'manual';
		if ($batchQty <= 0) $batchQty = (float)$containers;
	}
	$p['batchqty'] = $batchQty;
	$in = trim((string)$sfqtyIn);
	if ($in !== '') {
		if (!is_numeric($in) || (float)$in <= 0) { $p['code'] = 'sfqty'; $p['error'] = 'Enter the ' . $sf . ' quantity to consume as a number above zero' . ($p['unit'] !== '' ? ' (' . $p['unit'] . ')' : '') . '.'; return $p; }
		$p['sfqty'] = (float)$in;
	} elseif ($p['kind'] !== 'recipe') {
		$p['code'] = 'sfqty';
		$p['error'] = 'Enter the ' . $sf . ' quantity to consume from semi batch ' . $batch . ($p['unit'] !== '' ? ', in ' . $p['unit'] : '') . '. The recipe of ' . $fg . ' does not use ' . $sf . ', so it cannot be calculated.';
		return $p;
	}
	if ($p['sfqty'] > $left + 0.00005) {
		$p['code'] = $p['kind'] === 'recipe' && $in === '' ? 'qty' : 'sfqty';
		$p['error'] = 'Semi batch ' . $batch . ' holds only ' . round($left, 4) . $u . ' of ' . $sf . ', but ' . round($p['sfqty'], 4) . $u . ' is needed. '
			. ($p['kind'] === 'recipe' && $in === '' ? 'Reduce the quantity to produce to ' . (floor((float)$containers * $left / $p['sfqty'] * 10000) / 10000) . ' or less' : 'Reduce the semi-finished quantity') . ', or choose another batch.';
		return $p;
	}
	return $p;
}

// A finished item keeps one product identity: its recipe must not name another semi-finished item, and it must not already have been
// packed from another one (stock and reports tell finished products apart by item code and attributes, and colour alone is not enough).
function asm_fg_identity_msg($connection, $fg, $sf, $dateSql = '')
{
	$fail = 'The product of ' . $fg . ' could not be checked. Nothing was done.';
	$e = function ($v) use ($connection) { return mysqli_real_escape_string($connection, trim((string)$v)); };
	if ($dateSql === '') $dateSql = date('Y-m-d');
	$rec = asm_recipe_load_sql($connection, $fg, $dateSql);
	if ($rec) {
		$q = mysqli_query($connection, $rec['sql']);
		if (!$q) return $fail;
		$codes = array();
		while ($r = mysqli_fetch_row($q)) {
			if (strcasecmp(trim((string)$r[1]), $sf) === 0) return '';
			$codes["'" . $e($r[1]) . "'"] = 1;
		}
		if (count($codes)) {
			$t = mysqli_query($connection, "SELECT Item_Code FROM items WHERE Item_Code IN (" . implode(',', array_keys($codes)) . ") AND " . prod_type_sql('items', 'items_type') . "='SEMIFINISHED' LIMIT 1");
			if (!$t) return $fail;
			$tr = mysqli_fetch_row($t);
			if ($tr) return 'The recipe of ' . $fg . ' uses ' . $tr[0] . ', another semi-finished product. ' . $fg . ' cannot be packed from ' . $sf . ' without changing the product. Select a finished item of ' . $sf . '.';
		}
	}
	$h = mysqli_query($connection, "SELECT pd.Item_code FROM productiondt pd JOIN production h ON h.Production_ID=pd.Production_ID JOIN items i ON i.Item_Code=pd.Item_code
		WHERE h.Item_Code='" . $e($fg) . "' AND NOT " . prod_hdr_pred('SEMI', 'h') . " AND " . prod_type_sql('i', 'items_type') . "='SEMIFINISHED' AND pd.Item_code<>'" . $e($sf) . "'
		AND IFNULL(pd.ProductionDt_Checked,1)=1 AND IFNULL(pd.ProductionDt_Quantity,0)>0 LIMIT 1");
	if (!$h) return $fail;
	$hr = mysqli_fetch_row($h);
	if ($hr) return $fg . ' has already been packed from ' . $hr[0] . '. Packing ' . $sf . ' under the same item code would mix two products in stock (colour alone does not tell them apart). Select a finished item of ' . $sf . '.';
	return '';
}

// When the finished item of a draft changes, attributes that belong to the previous item are removed and the configured attributes of the new item are added.
// Colours are kept here: they follow the semi batch (asm_inherit_batch_color).
function asm_refresh_fg_attrs($connection, $prodId, $item, $wh, $dateSql, $qty)
{
	$id = (float)$prodId;
	$it = mysqli_real_escape_string($connection, trim((string)$item));
	$fail = 'The finished-product attributes could not be updated. Nothing was posted.';
	if ($id <= 0 || $it === '') return '';
	$c = mysqli_query($connection, "SELECT COUNT(*) FROM temp_transactionattribute WHERE transactiondt_id=$id AND Transaction_type='PD' AND IFNULL(Item_Code,'')<>'$it'");
	$cr = $c ? mysqli_fetch_row($c) : null;
	if (!$cr) return $fail;
	if ((int)$cr[0] === 0) return '';
	if (!mysqli_query($connection, "DELETE a FROM temp_transactionattribute a LEFT JOIN Colors col ON col.Color_Code=a.Attribute_code
		WHERE a.transactiondt_id=$id AND a.Transaction_type='PD' AND col.Color_Code IS NULL")) return $fail;
	if (!mysqli_query($connection, "INSERT INTO temp_transactionattribute (Item_Code,Attribute_code,Attribute_value,transactiondt_id,Transaction_type,Logged_code,transaction_date,transaction_qty,transaction_price,transaction_pricebase1,transaction_pricebase2,Transaction_warehouseCode)
		SELECT Item_Code, ItemParam_Code, itemdt_value, $id, 'PD', '" . mysqli_real_escape_string($connection, $_SESSION['useraccount']) . "', '" . mysqli_real_escape_string($connection, substr((string)$dateSql, 0, 10)) . "', " . (float)$qty . ", 0, 0, 0, '" . mysqli_real_escape_string($connection, trim((string)$wh)) . "'
		FROM itemsdt WHERE item_code='$it' AND itemdt_value IS NOT NULL")) return $fail;
	if (!mysqli_query($connection, "UPDATE temp_transactionattribute SET Item_Code='$it' WHERE transactiondt_id=$id AND Transaction_type='PD'")) return $fail;
	return '';
}

// Attributes of a Packing draft before posting: every attribute configured for the finished item has a value, and the colour is the colour of the semi batch.
function asm_fg_attr_post_check($connection, $prodId, $item, $batch)
{
	$id = (float)$prodId;
	$it = mysqli_real_escape_string($connection, trim((string)$item));
	$fail = 'The finished-product attributes could not be checked. Nothing was posted.';
	$q = mysqli_query($connection, "SELECT DISTINCT d.ItemParam_Code FROM itemsdt d WHERE d.item_code='$it'
		AND NOT EXISTS (SELECT 1 FROM temp_transactionattribute a WHERE a.transactiondt_id=$id AND a.Transaction_type='PD' AND a.Attribute_code=d.ItemParam_Code AND TRIM(IFNULL(a.Attribute_value,''))<>'')");
	if (!$q) return $fail;
	$miss = array();
	while ($r = mysqli_fetch_row($q)) $miss[] = $r[0];
	if (count($miss)) return 'Enter the ' . implode(', ', $miss) . ' attribute' . (count($miss) > 1 ? 's' : '') . ' of ' . trim((string)$item) . ' (attribute icon beside the item).';
	$b = mysqli_real_escape_string($connection, trim((string)$batch));
	if ($b === '') return '';
	$bq = mysqli_query($connection, "SELECT DISTINCT a.Attribute_code FROM production p JOIN transactionattribute a ON a.transactiondt_id=p.Production_ID AND a.Transaction_type='PD'
		JOIN Colors col ON col.Color_Code=a.Attribute_code WHERE p.Production_BatchNo='$b' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p'));
	if (!$bq) return $fail;
	$want = array();
	while ($r = mysqli_fetch_row($bq)) $want[strtolower(trim($r[0]))] = $r[0];
	if (!count($want)) return '';
	$dq = mysqli_query($connection, "SELECT DISTINCT a.Attribute_code FROM temp_transactionattribute a JOIN Colors col ON col.Color_Code=a.Attribute_code WHERE a.transactiondt_id=$id AND a.Transaction_type='PD'");
	if (!$dq) return $fail;
	$have = array();
	while ($r = mysqli_fetch_row($dq)) $have[strtolower(trim($r[0]))] = $r[0];
	ksort($want);
	ksort($have);
	if (array_keys($want) !== array_keys($have)) return 'The colour of this Packing (' . (count($have) ? implode(', ', $have) : 'none') . ') must be the colour of semi batch ' . trim((string)$batch) . ' (' . implode(', ', $want) . ').';
	return '';
}

// Semi quantity planned on the Job Card(s) of a batch, in the semi item's unit. null when the query failed.
function asm_jobcard_sfqty($connection, $batch)
{
	$q = mysqli_query($connection, "SELECT IFNULL(SUM(j.productionjobcard_quantity),0) FROM productionjobcard j WHERE j.productionjobcard_batchno='" . mysqli_real_escape_string($connection, trim((string)$batch)) . "'
		AND j.productionjobcard_cancelleddate IS NULL AND " . proddiv_jc_pred('j'));
	$r = $q ? mysqli_fetch_row($q) : null;
	return $r ? (float)$r[0] : null;
}

// Semi lines of a batch: the quantity is taken from the warehouses that still hold the batch, largest first; each line carries its own quantity ('sbqty').
function asm_semi_lines($fg, $sf, $bal, $qty)
{
	usort($bal, function ($x, $y) { return $y['rem'] > $x['rem'] ? 1 : ($y['rem'] < $x['rem'] ? -1 : 0); });
	$out = array();
	$want = (float)$qty;
	foreach ($bal as $b) {
		if ($want <= 0.00005) break;
		$take = min($want, $b['rem']);
		if ($take <= 0.00005) continue;
		$out[] = array(0 => $fg, 1 => $sf, 2 => null, 3 => 0, 4 => 0, 5 => 0, 6 => 1, 7 => '', 8 => $b['wh'], 'sbqty' => round($take, 4));
		$want -= $take;
	}
	return $out;
}

// Opening a Packing document from a semi batch. The semi quantity is the one entered, else the Job Card's (never more than the batch holds; a difference
// is reported). With a finished item and a container quantity the whole plan is checked; otherwise the document opens with the semi line only.
function asm_semi_pack_open($connection, $batch, $fg, $containers, $dateSql, $sfqtyIn, $nameOk, $excludeId = 0)
{
	$o = array('error' => '', 'code' => '', 'sf' => '', 'unit' => '', 'sfqty' => 0.0, 'bal' => array(), 'sfonly' => true, 'note' => '');
	$e = function ($v) use ($connection) { return mysqli_real_escape_string($connection, trim((string)$v)); };
	$sq = mysqli_query($connection, "SELECT p.Item_Code, IFNULL(i.Item_UnitSalesDesc,'') FROM production p JOIN items i ON i.Item_Code=p.Item_Code
		WHERE p.Production_BatchNo='" . $e($batch) . "' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p') . " GROUP BY p.Item_Code, i.Item_UnitSalesDesc");
	if (!$sq) { $o['error'] = 'The semi batch could not be read. Nothing was created.'; return $o; }
	$sfs = array();
	while ($r = mysqli_fetch_row($sq)) $sfs[] = $r;
	if (!count($sfs)) { $o['error'] = 'Semi batch ' . $batch . ' was not found in this production division.'; return $o; }
	if (count($sfs) > 1) { $o['error'] = 'Semi batch ' . $batch . ' holds several semi-finished items. A Packing document takes a batch of one item.'; return $o; }
	$o['sf'] = $sfs[0][0];
	$o['unit'] = $sfs[0][1];
	$u = $o['unit'] !== '' ? ' ' . $o['unit'] : '';
	$bal = asm_semi_batch_balance($connection, $batch, $o['sf'], $excludeId);
	if ($bal === null) { $o['error'] = 'The quantity left in semi batch ' . $batch . ' could not be checked. Nothing was created.'; return $o; }
	if (!count($bal)) { $o['error'] = 'Semi batch ' . $batch . ' has no quantity left: it is already used by other production documents (posted or draft).'; return $o; }
	$o['bal'] = $bal;
	$left = 0.0;
	foreach ($bal as $b) $left += $b['rem'];
	$jc = asm_jobcard_sfqty($connection, $batch);
	if ($jc === null) { $o['error'] = 'The Job Card of semi batch ' . $batch . ' could not be read. Nothing was created.'; return $o; }
	$in = trim((string)$sfqtyIn);
	if ($in !== '') {
		if (!is_numeric($in) || (float)$in <= 0) { $o['error'] = 'Enter the ' . $o['sf'] . ' quantity to consume as a number above zero.'; $o['code'] = 'sfqty'; return $o; }
		$o['sfqty'] = round((float)$in, 4);
		if ($o['sfqty'] > $left + 0.00005) { $o['error'] = 'Semi batch ' . $batch . ' holds only ' . round($left, 4) . $u . ' of ' . $o['sf'] . ', not ' . $o['sfqty'] . $u . '.'; $o['code'] = 'sfqty'; return $o; }
		if ($jc > 0 && abs($jc - $o['sfqty']) > 0.00005) $o['note'] = 'The Job Card planned ' . round($jc, 4) . $u . '.';
	} elseif ($jc > 0) {
		$o['sfqty'] = round(min($jc, $left), 4);
		if ($jc > $left + 0.00005) $o['note'] = 'The Job Card planned ' . round($jc, 4) . $u . ' but only ' . round($left, 4) . $u . ' is left in the batch, so the line holds ' . $o['sfqty'] . $u . '. Correct it on the grid if needed.';
	} else {
		$o['error'] = 'Semi batch ' . $batch . ' has no Job Card quantity. Enter the ' . $o['sf'] . ' quantity to consume (' . round($left, 4) . $u . ' left).';
		$o['code'] = 'sfqty';
		return $o;
	}
	if ($fg !== '') {
		$fq = mysqli_query($connection, "SELECT 1 FROM items WHERE Item_Code='" . $e($fg) . "' AND " . prod_type_sql('items', 'items_type') . "='FINISHEDGOOD' LIMIT 1");
		if (!$fq) { $o['error'] = 'The finished item could not be checked. Nothing was created.'; return $o; }
		if (!mysqli_fetch_row($fq)) { $o['error'] = $fg . ' is not a finished item (FINISHEDGOOD).'; return $o; }
		if (is_numeric($containers) && (float)$containers > 0) {
			$plan = asm_semi_pack_plan($connection, $batch, $fg, $containers, $dateSql, $o['sfqty'], $nameOk, $excludeId);
			if ($plan['error'] !== '') { $o['error'] = $plan['error']; $o['code'] = $plan['code']; return $o; }
			$o['sfonly'] = false;
		}
	}
	return $o;
}

// Colour of a posted semi batch (attribute of its Semi Production, else the colour planned on its Job Card), for display.
function asm_batch_color_text($connection, $batch)
{
	$b = mysqli_real_escape_string($connection, trim((string)$batch));
	$q = mysqli_query($connection, "SELECT DISTINCT a.Attribute_value FROM production p JOIN transactionattribute a ON a.transactiondt_id=p.Production_ID AND a.Transaction_type='PD'
		JOIN Colors col ON col.Color_Code=a.Attribute_code WHERE p.Production_BatchNo='$b' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p'));
	if (!$q) return null;
	$o = array();
	while ($r = mysqli_fetch_row($q)) $o[] = $r[0];
	if (!count($o)) {
		$q = mysqli_query($connection, "SELECT DISTINCT IFNULL(col.Color_Name, j.productionjobcard_color) FROM productionjobcard j LEFT JOIN Colors col ON col.Color_Code=j.productionjobcard_color
			WHERE j.productionjobcard_batchno='$b' AND IFNULL(j.productionjobcard_color,'')<>'' AND " . proddiv_jc_pred('j'));
		if (!$q) return null;
		while ($r = mysqli_fetch_row($q)) $o[] = $r[0];
	}
	return implode(', ', $o);
}

// Lines of a saved Packing draft that were not generated from its batch, finished item and quantity (added, changed or unchecked by hand).
// Returns array('list' => descriptions, 'sf' => current semi quantity of the batch, 'kind' => kind of the saved state) or null when a query failed.
function asm_pack_edits($connection, $prodId)
{
	$id = (float)$prodId;
	$h = mysqli_query($connection, "SELECT IFNULL(Production_BatchNo,''), IFNULL(Item_Code,''), IFNULL(Production_Quantity,0), Production_Date FROM temp_production WHERE Production_ID=$id");
	$hr = $h ? mysqli_fetch_row($h) : null;
	if (!$hr) return null;
	$l = mysqli_query($connection, "SELECT pd.Item_code, IFNULL(pd.ProductionDt_Quantity,0), TRIM(IFNULL(pd.ProductionDt_BatchNo,'')), IFNULL(pd.ProductionDt_Checked,1) FROM temp_productiondt pd WHERE pd.Production_ID=$id");
	if (!$l) return null;
	$lines = array();
	while ($r = mysqli_fetch_row($l)) $lines[] = $r;
	$batch = trim($hr[0]);
	$sf = '';
	if ($batch !== '') {
		$q = mysqli_query($connection, "SELECT p.Item_Code FROM production p WHERE p.Production_BatchNo='" . mysqli_real_escape_string($connection, $batch) . "' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p') . " LIMIT 1");
		if (!$q) return null;
		$x = mysqli_fetch_row($q);
		if ($x) $sf = $x[0];
	}
	$sfQty = 0.0;
	foreach ($lines as $r) if ($sf !== '' && strcasecmp($r[0], $sf) === 0 && strcasecmp($r[2], $batch) === 0 && (int)$r[3] === 1) $sfQty += (float)$r[1];
	$exp = array();
	$kind = '';
	$plan = null;
	if ($sf !== '') {
		$plan = asm_semi_pack_plan($connection, $batch, $hr[1], $hr[2], substr((string)$hr[3], 0, 10), $sfQty > 0 ? $sfQty : '', true, $id);
		if ($plan['error'] === '' || $plan['code'] === 'sfqty') {
			$kind = $plan['kind'];
			if ($kind !== 'manual') foreach ($plan['rows'] as $r) {
				$k = strtolower(trim($r[1]));
				$exp[$k] = (isset($exp[$k]) ? $exp[$k] : 0) + (float)$hr[2] * (float)$r[3] / ($plan['batchqty'] > 0 ? $plan['batchqty'] : 1);
			}
		}
	}
	$have = array();
	$out = array();
	foreach ($lines as $r) {
		$isSf = $sf !== '' && strcasecmp($r[0], $sf) === 0 && strcasecmp($r[2], $batch) === 0;
		if ((int)$r[3] !== 1) { $out[] = $r[0] . ' (unchecked)'; continue; }
		if ($isSf) continue;
		$k = strtolower(trim($r[0]));
		if (!isset($exp[$k])) { $out[] = $r[0] . ' ' . round((float)$r[1], 4) . ($kind === 'manual' ? ' (entered by hand)' : ' (added by hand)'); continue; }
		$have[$k] = (isset($have[$k]) ? $have[$k] : 0) + (float)$r[1];
	}
	foreach ($have as $k => $q) if (abs($q - $exp[$k]) > 0.0001) $out[] = strtoupper($k) . ' quantity changed to ' . round($q, 4) . ' (generated ' . round($exp[$k], 4) . ')';
	return array('list' => $out, 'sf' => $sf, 'sfqty' => $sfQty, 'batch' => $batch, 'fg' => $hr[1], 'qty' => (float)$hr[2], 'kind' => $kind);
}

// State shown by the page: the semi item of the batch (with its colour and what is left), the lines the finished item will generate,
// and for a saved draft the lines that would be discarded. 'need' tells the page what is missing: batch, fg, qty, sfqty or name.
function asm_pack_state($connection, $prodId, $batch, $fg, $qty, $dateSql, $sfqtyIn, $nameOk)
{
	$o = array('ok' => true, 'error' => '', 'need' => '', 'jcqty' => 0, 'keepsf' => false, 'sf' => '', 'sfdesc' => '', 'unit' => '', 'color' => '', 'left' => array(), 'kind' => '', 'sfqty' => '', 'rows' => array(), 'discard' => array(), 'qtyonly' => false);
	if ($batch === '') { $o['need'] = 'batch'; return $o; }
	$sq = mysqli_query($connection, "SELECT p.Item_Code, IFNULL(i.Item_Description,''), IFNULL(i.Item_UnitSalesDesc,'') FROM production p JOIN items i ON i.Item_Code=p.Item_Code
		WHERE p.Production_BatchNo='" . mysqli_real_escape_string($connection, $batch) . "' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p') . " GROUP BY p.Item_Code, i.Item_Description, i.Item_UnitSalesDesc");
	if (!$sq) return array('ok' => false, 'error' => 'The semi batch could not be read.');
	$sr = mysqli_fetch_row($sq);
	if (!$sr) return array('ok' => false, 'error' => 'Semi batch ' . $batch . ' was not found in this production division.');
	$o['sf'] = $sr[0];
	$o['sfdesc'] = $sr[1];
	$o['unit'] = $sr[2];
	$o['color'] = asm_batch_color_text($connection, $batch);
	if ($o['color'] === null) return array('ok' => false, 'error' => 'The colour of semi batch ' . $batch . ' could not be read.');
	$bal = asm_semi_batch_balance($connection, $batch, $sr[0], $prodId);
	if ($bal === null) return array('ok' => false, 'error' => 'The quantity left in semi batch ' . $batch . ' could not be checked.');
	$leftAll = 0.0;
	foreach ($bal as $b) { $o['left'][] = array('wh' => $b['wh'], 'qty' => round($b['rem'], 4)); $leftAll += $b['rem']; }
	$jc = asm_jobcard_sfqty($connection, $batch);
	if ($jc === null) return array('ok' => false, 'error' => 'The Job Card of semi batch ' . $batch . ' could not be read.');
	$o['jcqty'] = round($jc, 4);
	$edits = null;
	$keep = '';
	if ($prodId > 0) {
		$edits = asm_pack_edits($connection, $prodId);
		if ($edits === null) return array('ok' => false, 'error' => 'The lines of this Packing could not be read.');
		if (strcasecmp($edits['batch'], $batch) === 0 && $edits['sfqty'] > 0) { $keep = $edits['sfqty']; $o['keepsf'] = true; }
	}
	if ($keep === '' && $jc > 0) $keep = round(min($jc, $leftAll), 4);
	if ($fg === '') { $o['need'] = 'fg'; $o['sfqty'] = $sfqtyIn !== '' ? $sfqtyIn : $keep; return $o; }
	$plan = asm_semi_pack_plan($connection, $batch, $fg, $qty, $dateSql, $sfqtyIn !== '' ? $sfqtyIn : $keep, $nameOk, $prodId);
	$o['kind'] = $plan['kind'];
	if ($plan['error'] !== '') {
		$o['error'] = $plan['error'];
		$o['need'] = $plan['code'] !== '' ? $plan['code'] : 'error';
		return $o;
	}
	$o['sfqty'] = round($plan['sfqty'], 4);
	$codes = array();
	foreach ($plan['rows'] as $r) $codes["'" . mysqli_real_escape_string($connection, trim($r[1])) . "'"] = 1;
	$names = array();
	if (count($codes)) {
		$nq = mysqli_query($connection, "SELECT Item_Code, Item_Description FROM items WHERE Item_Code IN (" . implode(',', array_keys($codes)) . ")");
		if (!$nq) return array('ok' => false, 'error' => 'The packaging items could not be read.');
		while ($n = mysqli_fetch_row($nq)) $names[strtolower($n[0])] = $n[1];
	}
	foreach ($plan['rows'] as $r) $o['rows'][] = array('item' => $r[1], 'desc' => isset($names[strtolower(trim($r[1]))]) ? $names[strtolower(trim($r[1]))] : '', 'qty' => round((float)$qty * (float)$r[3] / ($plan['batchqty'] > 0 ? $plan['batchqty'] : 1), 4));
	if ($edits) {
		$same = strcasecmp($edits['batch'], $batch) === 0 && strcasecmp($edits['fg'], $fg) === 0;
		$o['qtyonly'] = $same && $plan['kind'] === 'manual';
		if (!$o['qtyonly']) $o['discard'] = $edits['list'];
	}
	return $o;
}

// Before reloading the lines of a saved draft: the new state must be valid, and hand-made lines are discarded only when the user confirmed it.
// Checks only; asm_repack_apply writes.
function asm_repack_prepare($connection, $prodId, $batch, $fg, $qty, $dateSql, $wh, $sfqtyIn, $nameOk, $discardOk, $mode)
{
	$r = array('error' => '', 'sfqty' => '', 'qtyonly' => false, 'keepsf' => false, 'sf' => '');
	$id = (float)$prodId;
	$st = asm_pack_state($connection, $id, $batch, $fg, $qty, $dateSql, trim((string)$sfqtyIn), $nameOk);
	if (empty($st['ok'])) { $r['error'] = $st['error'] . ' Nothing was changed.'; return $r; }
	if ($st['need'] !== '') { $r['error'] = ($st['error'] !== '' ? $st['error'] : 'Select the semi batch and the finished item.') . ' Nothing was changed.'; return $r; }
	if (count($st['discard']) && !$discardOk) { $r['error'] = 'Lines edited by hand would be replaced: ' . implode('; ', $st['discard']) . '. Nothing was changed.'; return $r; }
	$r['sfqty'] = $st['sfqty'];
	$r['qtyonly'] = $st['qtyonly'];
	$r['keepsf'] = $st['keepsf'];
	$r['sf'] = $st['sf'];
	$cur = mysqli_query($connection, "SELECT IFNULL(Item_Code,'') FROM temp_production WHERE Production_ID=$id");
	$cr = $cur ? mysqli_fetch_row($cur) : null;
	if (!$cr) { $r['error'] = 'This Packing could not be read. Nothing was changed.'; return $r; }
	$r['acc'] = '';
	if (strcasecmp($cr[0], $fg) !== 0) {
		$r['acc'] = asm_fg_item_account($connection, $fg);
		if ($r['acc'] === null) { $r['error'] = 'The account of ' . $fg . ' could not be read. Nothing was changed.'; return $r; }
	}
	return $r;
}

// Writes of a replacement, inside the caller's open transaction (no commit here): colour of the batch, header, item type, attributes of the
// finished item, and removal of the old lines. Returns '' or the reason; the caller rolls back on any reason.
function asm_repack_apply($connection, $prodId, $batch, $fg, $qty, $dateSql, $wh, $rp, $mode)
{
	$id = (float)$prodId;
	$e = function ($v) use ($connection) { return mysqli_real_escape_string($connection, trim((string)$v)); };
	$fail = 'This Packing could not be updated. The document keeps its previous header and lines.';
	asm_inherit_batch_color($connection, $id, $fg, $wh, $dateSql, $qty, $batch);
	if (!mysqli_query($connection, "UPDATE temp_production SET Item_Code='" . $e($fg) . "', Production_BatchNo='" . $e($batch) . "', Production_Quantity=" . (float)$qty
		. ($rp['acc'] !== '' ? ", Production_ItemAccount='" . $e($rp['acc']) . "'" : '') . " WHERE Production_ID=$id")) return $fail;
	if (($tm = prod_save_type($connection, 'temp_production', $id, $mode)) !== '') return $tm;
	if (!$rp['qtyonly'] && !mysqli_query($connection, "DELETE FROM temp_productiondt WHERE Production_ID=$id"
		. ($rp['keepsf'] ? " AND NOT (Item_code='" . $e($rp['sf']) . "' AND TRIM(IFNULL(ProductionDt_BatchNo,''))='" . $e($batch) . "')" : ''))) return $fail;
	if (asm_refresh_fg_attrs($connection, $id, $fg, $wh, $dateSql, $qty) !== '') return $fail;
	if (!mysqli_query($connection, "UPDATE temp_transactionattribute SET transaction_qty=" . (float)$qty . " WHERE transactiondt_id=$id AND Transaction_type='PD'")) return $fail;
	return '';
}

// Production item account of a finished item, chosen as when the document is created (transactionsetup of its group). null when a query failed.
function asm_fg_item_account($connection, $fg)
{
	$q = mysqli_query($connection, "SELECT IFNULL(Item_Vat,0), Group_code, IFNULL(Item_Production,0), IFNULL(Item_TTCInclude,0) FROM items WHERE Item_Code='" . mysqli_real_escape_string($connection, $fg) . "'");
	$i = $q ? mysqli_fetch_row($q) : null;
	if (!$i) return null;
	$q = mysqli_query($connection, "SELECT Trans_NonRMVatAcc, Trans_RMVatAcc, Trans_NonRMTTCIncAcc, Trans_RMTTCIncAcc, Trans_NonRMAcc, Trans_RMAcc FROM transactionsetup WHERE Journal_type='PD' AND Group_code='" . mysqli_real_escape_string($connection, (string)$i[1]) . "'");
	if (!$q) return null;
	$t = mysqli_fetch_row($q);
	if (!$t) return '';
	if ($i[0] > 0) return (string)($i[2] == 1 ? $t[0] : $t[1]);
	if ($i[2] == 1) return (string)($i[3] == 1 ? $t[2] : $t[4]);
	return (string)($i[3] == 1 ? $t[3] : $t[5]);
}

function Calculate_MasterAmounts($PId, $PRate, $PRate1, $PRate2, $connection, $inTx = false)
{



	$vPrdTotalCost      = 0;
	$vPrdTotalCostBase1 = 0;
	$vPrdTotalCostBase2 = 0;
	$vPrdTotalCostIdeal = 0;

	//Calculating Master Amounts
	$sub_query = " Select ifNull(Sum(ifNull(ProductionDt_Quantity,0)*ifNull(ProductionDt_Cost,0)),0) As TotalCost,  " .
		" ifNull(Sum(ifNull(ProductionDt_IdealQty,0)*ifNull(ProductionDt_Cost,0)),0) As TotalCostIdeal " .
		" From Temp_ProductionDt " .
		" Where Production_ID = " . $PId;
	$sub_result = selectData($connection, $sub_query);

	//echo $sub_query;exit;

	$vPrdTotalCost       = $sub_result[0];
	$vPrdTotalCostIdeal  = $sub_result[1];
	$vPrdTotalCostBase1  = ($vPrdTotalCost * $PRate) / $PRate1;
	$vPrdTotalCostBase2  = ($vPrdTotalCost * $PRate) / $PRate2;


	if (!$inTx) fbegin($connection);

	$sub_query1 = " UPDATE temp_production SET " .
		" Production_Total = $vPrdTotalCost, Production_TotalBase1 = $vPrdTotalCostBase1, " .
		" Production_TotalBase2 = $vPrdTotalCostBase2, Production_IdealTotal = $vPrdTotalCostIdeal " .
		" WHERE Production_ID = " . $PId;

	$sub_result1 = mysqli_query($connection, $sub_query1);
	//echo $sub_query1."<br>";exit;
	if ($sub_result1) {
		if (!$inTx) fcommit($connection);
	} else {
		$message  = mysqli_error($connection);
		$error = 'Error In Function Calculate_MasterAmounts: ' . $message;
		if (!$inTx) frollback($connection);
	}

	return $error;
}


function strformat($str)
{
	if ($str == '') $str = "NULL";
	//else $str = "'".preg_replace("'", "\'", trim($str))."'";
	return $str;
}

function NonStuckItem_Recalculation($SPrdId, $base1, $base2, $connection)
{
	$vPrdDtCost		= 0;

	$queryCost = "select sum(ProductionDt_Quantity*ProductionDt_cost), production.Production_Date, production.Currency_Code
				from temp_productiondt
				inner join temp_production as production on production.production_id = temp_productiondt.production_id
				where production.production_id = $SPrdId and ifnull(prodcutiondt_isNonStock,0) <> 1 
				group by production.production_id ";
	$resCost 	= mysqli_query($connection, $queryCost);
	$rowCost 	= mysqli_fetch_row($resCost);
	$totCost 	= $rowCost[0];
	$ProdDate 	= $rowCost[1];
	$ProdCurr 	= $rowCost[2];

	$queryItems = "select ProductionDt_id, prodcutiondt_nonStockPer from temp_productiondt where production_id = $SPrdId and ifnull(prodcutiondt_isNonStock,0) = 1  ";
	$resItems = mysqli_query($connection, $queryItems);
	while ($rowItems = mysqli_fetch_array($resItems)) {

		$vPrdDtCost = $totCost * $rowItems[1] / 100;
		$vPrdDtCostBase1 = ConvertCurrency($ProdCurr, $base1, $ProdDate, $vPrdDtCost, $connection);
		$vPrdDtCostBase2 = ConvertCurrency($ProdCurr, $base2, $ProdDate, $vPrdDtCost, $connection);

		if ($vPrdDtCost == '') 		$vPrdDtCost = 0;
		if ($vPrdDtCostBase1 == '') $vPrdDtCostBase1 = 0;
		if ($vPrdDtCostBase2 == '') $vPrdDtCostBase2 = 0;

		$update = "update temp_productiondt set ProductionDt_Cost = $vPrdDtCost, ProductionDt_CostBase1 = $vPrdDtCostBase1, ProductionDt_CostBase2 = $vPrdDtCostBase2				
					where ProductionDt_id = $rowItems[0] ";
		$res = mysqli_query($connection, $update);
	}
}

/*
print <<<HERE
</form>
</body>

HERE;
*/


function asm_inherit_batch_color($connection, $prodId, $item, $wh, $date, $qty, $batch)
{
    $id=(float)$prodId; $qty=(float)$qty;
    if ($id<=0 || $qty<=0 || trim((string)$batch)==='') return;
    $q="SELECT DISTINCT a.Attribute_code, a.Attribute_value FROM production p JOIN transactionattribute a ON a.transactiondt_id=p.Production_ID AND a.Transaction_type='PD'
        JOIN Colors col ON col.Color_Code=a.Attribute_code
        WHERE p.Production_BatchNo='" . mysqli_real_escape_string($connection,$batch) . "' AND " . prod_hdr_pred('SEMI','p') . " AND " . proddiv_prod_pred('p');
    $r=mysqli_query($connection,$q); if (!$r) die('Could not read the semi batch colour.');
    $colors=array(); while ($x=mysqli_fetch_row($r)) $colors[]=$x;
    if (!count($colors)) {
        $fallback=mysqli_query($connection,"SELECT DISTINCT col.Color_Code,col.Color_Name FROM productionjobcard j JOIN Colors col ON (col.Color_Code=j.productionjobcard_color OR col.Color_Name=j.productionjobcard_color) WHERE j.productionjobcard_batchno='" . mysqli_real_escape_string($connection,$batch) . "' AND " . proddiv_jc_pred('j'));
        if (!$fallback) die('Could not read the planned batch colour.');
        while ($x=mysqli_fetch_row($fallback)) $colors[]=$x;
    }
    if (!count($colors)) {
        $source=mysqli_query($connection,"SELECT 1 FROM production p WHERE p.Production_BatchNo='" . mysqli_real_escape_string($connection,$batch) . "' AND " . prod_hdr_pred('SEMI','p') . " AND " . proddiv_prod_pred('p') . " LIMIT 1");
        if (!$source) die('Could not verify the semi batch colour.');
        if (mysqli_fetch_row($source)) die('The selected semi batch has no verified colour. Set its colour before creating the finished-product colour attribute.');
        return;
    }
    if (count($colors)!==1) die('This semi batch has several colours. Use a batch with one colour for this Packing document.');
    $esc=function($v)use($connection){return "'".mysqli_real_escape_string($connection,(string)$v)."'";};
    $x=$colors[0];
    if (!mysqli_query($connection,"DELETE a FROM temp_transactionattribute a JOIN Colors col ON col.Color_Code=a.Attribute_code WHERE a.transactiondt_id=$id AND a.Transaction_type='PD'")) die('Could not prepare the finished-product colour.');
    if (!mysqli_query($connection,"INSERT INTO temp_transactionattribute (Item_Code,Attribute_code,Attribute_value,transactiondt_id,Transaction_type,Logged_code,transaction_date,transaction_qty,transaction_price,transaction_pricebase1,transaction_pricebase2,Transaction_warehouseCode) VALUES (".$esc($item).",".$esc($x[0]).",".$esc($x[1]).",$id,'PD',".$esc($_SESSION['useraccount']).",".$esc(substr($date,0,10)).",$qty,0,0,0,".$esc($wh).")")) die('Could not save the finished-product colour.');
}


/* ===== Module_BiscuitPacking: Schedule Mixer (job card) based loading, ported from the previous version ===== */
function bp_ids($v)
{
	$o = array();
	foreach (explode(',', (string)$v) as $p) {
		$p = trim($p);
		if (preg_match('/^\d+$/', $p)) $o[$p] = $p;
	}
	return implode(',', $o);
}

function bp_show_unit2($connection)
{
	$r = mysqli_query($connection, "select ifnull(showUnit2,0) from ProductionSetup limit 1");
	$w = $r ? mysqli_fetch_row($r) : array(0);
	return ((int)$w[0] == 1);
}

function bp_sm_check($connection, $smIds)
{
	// the picked Schedule Mixer (or its master job card) must have a Packaging Weight Control
	$msg = 'Insert not allowed. Please check for Packaging Weight Control.';
	$r = mysqli_query($connection, "Select count(*) from SFPackWeightdt where Relateddt_SMId in($smIds)");
	$w = $r ? mysqli_fetch_row($r) : array(0);
	if ($w[0] > 0) return '';
	$r = mysqli_query($connection, "Select linked_Scmixer from scmixer where scmixer_id in($smIds)");
	$p = $r ? mysqli_fetch_row($r) : array('');
	if ($p && preg_match('/^\d+$/', (string)$p[0])) {
		$r = mysqli_query($connection, "Select count(*) from SFPackWeightdt where Relateddt_SMId = " . $p[0]);
		$w = $r ? mysqli_fetch_row($r) : array(0);
		if ($w[0] > 0) return '';
	}
	return $msg;
}

/* Quantity per batch of a recipe line flagged "calculated" (packdt.iscalculated = % of the weighed pack weight); null when the line is not calculated */
function bp_sm_calc_qty($connection, $itemCode, $fgCode, $smIds, $packIds)
{
	$i = mysqli_real_escape_string($connection, trim((string)$itemCode));
	$f = mysqli_real_escape_string($connection, trim((string)$fgCode));
	$r = mysqli_query($connection, "select ifNull(Packdt_Quantity,0), ifnull(iscalculated,0) from packdt where item_codepackdt ='$i' and item_code='$f'");
	$w = $r ? mysqli_fetch_row($r) : null;
	if (!$w || (float)$w[1] <= 0) return null;
	$q = "Select (((sum(SFPackWeightdt_Value)/count(*))/10)*" . (float)$w[0] . "/1000)*(" . (float)$w[1] . "/100) from SFPackWeightdt where Relateddt_SMId in($smIds) " .
		"and ifNull(SFPackWeightdt_Value,0)<>0 and FinishedItemCode='$f'" . ($packIds != '' ? " and SFPackWeightdt.SFPackWeight_id in($packIds)" : "") . " group by ItemCode";
	$r = mysqli_query($connection, $q);
	$tot = 0;
	while ($r && ($row = mysqli_fetch_row($r))) $tot += (float)$row[0];
	return $tot;
}

/* Waste of a packing line per finished unit: the reusable (PKW) value of the Schedule Mixer(s), or the share of the master job card */
function bp_sm_waste($connection, $itemCode, $fgCode, $smIds, $prdQty)
{
	$i = mysqli_real_escape_string($connection, trim((string)$itemCode));
	$f = mysqli_real_escape_string($connection, trim((string)$fgCode));
	$sum = function ($where) use ($connection, $i, $f) {
		$r = mysqli_query($connection, "Select sum(Reusable_value) from Reusabledt inner join reusable on reusable.reusable_id=Reusabledt.reusable_id
			where ItemCode='$i' and $where and Reusable_Type in ('PKW') and ItemFGdt_Code='$f' group by ItemCode");
		$t = 0;
		while ($r && ($w = mysqli_fetch_row($r))) $t += (float)$w[0];
		return $t;
	};
	$waste = $sum("relateddt_ScmixerId in($smIds)");
	if ($waste == 0) {
		$r = mysqli_query($connection, "Select distinct linked_Scmixer from Scmixer where Scmixer_id in($smIds)");
		$m = $r ? mysqli_fetch_row($r) : null;
		if ($m && preg_match('/^\d+$/', (string)$m[0])) {
			$r = mysqli_query($connection, "Select Sum(Scmixer_NbOfMixing) from scmixer where linked_Scmixer = " . $m[0]);
			$tn = $r ? mysqli_fetch_row($r) : array(0);
			$r = mysqli_query($connection, "Select Sum(Scmixer_NbOfMixing) from scmixer where Scmixer_id in($smIds)");
			$nb = $r ? mysqli_fetch_row($r) : array(0);
			$waste = $sum("relateddt_ScmixerId = " . $m[0]);
			$waste = ((float)$tn[0] > 0) ? ($waste * (float)$nb[0]) / (float)$tn[0] : 0;
		}
	}
	return ((float)$prdQty > 0) ? $waste / (float)$prdQty : 0;
}

/* Applies the Schedule Mixer rules to the lines already loaded in temp_productiondt: $kind = 'load' (Load Materials) or 'qty' (header quantity changed) */
function bp_sm_apply($connection, $prdId, $fgCode, $prdQty, $prdQtyIdeal, $smIds, $packIds, $kind)
{
	global $base1, $base2, $DecimalBase;
	$prdId = sprintf('%.0f', (float)$prdId);
	$qty = (float)$prdQty;
	$ideal = (float)$prdQtyIdeal;
	$f = mysqli_real_escape_string($connection, trim((string)$fgCode));
	$hr = mysqli_query($connection, "select Currency_Code, date_format(Production_Date,'%Y-%m-%d') from temp_production where Production_ID=$prdId");
	$hd = $hr ? mysqli_fetch_row($hr) : array('', '');
	$cur = $hd[0];
	$pdate = $hd[1];
	$showUnit2 = bp_show_unit2($connection);
	$sa = mysqli_query($connection, "select ifnull(ShowAdditions,0) from ProductionSetup limit 1");
	$saw = $sa ? mysqli_fetch_row($sa) : array(0);
	$showAdditions = ((int)$saw[0] == 1);
	$fr = mysqli_query($connection, "select ifnull(Item_QtyToBeProduced,1) from items where Item_Code='$f'");
	$frw = $fr ? mysqli_fetch_row($fr) : array(1);
	$qtyToBeProd = ((float)$frw[0] > 0) ? (float)$frw[0] : 1;

	if ($kind == 'load') {
		// link the Schedule Mixers to this production
		mysqli_query($connection, "delete from temp_ScmixerProduction where production_id=$prdId");
		$pk = explode(',', $packIds);
		$pk = ($pk[0] != '') ? $pk[0] : '0';
		foreach (explode(',', $smIds) as $sc) mysqli_query($connection, "insert into temp_ScmixerProduction(scmixer_id,production_id,SFPackWeight_Id) values($sc,$prdId,$pk)");
		// direct cost of the finished good from the Schedule Mixers
		if (function_exists('getDirectCostFinishGood')) {
			$rs = mysqli_query($connection, "Select max(date_format(Scmixer_Date,'%Y-%m-%d')) from Scmixer where Scmixer_id in($smIds)");
			$sw = $rs ? mysqli_fetch_row($rs) : array('');
			$dc = getDirectCostFinishGood($smIds, $sw[0], $connection, $cur, trim((string)$fgCode));
			if ($dc == '') $dc = 0;
			$dc1 = ConvertCurrency($cur, $base1, $pdate, $dc, $connection);
			$dc2 = ConvertCurrency($cur, $base2, $pdate, $dc, $connection);
			if ($dc1 == '') $dc1 = 0;
			if ($dc2 == '') $dc2 = 0;
			mysqli_query($connection, "update temp_production set production_directCost=$dc, production_directCostBase1=$dc1, production_directCostBase2=$dc2 where production_id=$prdId");
		}
	}

	$lines = array();
	$lr = mysqli_query($connection, "select d.ProductionDt_ID, d.Item_Code, ifNull(d.ProductionDt_Quantity,0), ifnull(i.Group_Code,''), ifnull(i.Item_UnitPurchaseDesc,''), ifnull(i.Item_Unit,0)
		from temp_productiondt d left join items i on i.Item_Code=d.Item_Code where d.Production_ID=$prdId" .
		($kind == 'qty' ? " and exists (select 1 from packdt pk where pk.Item_Code='$f' and pk.Item_CodePackDt=d.Item_Code)" : ""));
	while ($lr && ($w = mysqli_fetch_row($lr))) $lines[] = $w;

	foreach ($lines as $ln) {
		$set = array();
		$dq = (float)$ln[2];
		$ic = $ln[1];
		if ($kind == 'qty') {
			$c = bp_sm_calc_qty($connection, $ic, $fgCode, $smIds, $packIds);
			if ($c !== null) {
				$dq = $c * $qty;
				$set[] = "ProductionDt_Quantity=$dq";
				$set[] = "ProductionDt_IdealQty=$dq";
			}
		}
		if (strtoupper($ln[3]) == 'DOUGH' && $ideal > 0) {
			$r = mysqli_query($connection, "select ProductionSheetFG_quantity from ProductionSheet
				left join ProductionSheetFG on ProductionSheetFG.productionSheet_id=ProductionSheet.productionSheet_id
				left join items on items.item_code=ProductionSheetFG.Item_Code
				where ProductionSheet.related_ScmixerId in($smIds) and items.item_code='" . mysqli_real_escape_string($connection, $ic) . "' and items.group_code='DOUGH'");
			$dw = $r ? mysqli_fetch_row($r) : null;
			if ($dw && $dw[0] !== null && $dw[0] !== '') {
				$dq = (((float)$dw[0]) / $ideal) * $qty;
				$set[] = "ProductionDt_Quantity=$dq";
				$set[] = "ProductionDt_IdealQty=" . (float)$dw[0];
			}
		}
		$set[] = "ProductionDt_Waste=" . bp_sm_waste($connection, $ic, $fgCode, $smIds, $qty);
		if ($kind == 'load' && bp_sm_calc_qty($connection, $ic, $fgCode, $smIds, $packIds) !== null) {
			// calculated line: ideal quantity = quantity; the initial quantity stays the plain recipe quantity
			$set[] = "ProductionDt_IdealQty=$dq";
			if ($showAdditions) {
				$rq = mysqli_query($connection, "select ifNull(Packdt_Quantity,0) from packdt where item_codepackdt='" . mysqli_real_escape_string($connection, $ic) . "' and item_code='$f'");
				$rqw = $rq ? mysqli_fetch_row($rq) : array(0);
				$set[] = "productiondt_initialQty=" . (($qty * (float)$rqw[0]) / $qtyToBeProd);
			}
			// cost of a calculated line: the net cost of the same item in the Schedule Mixer production sheet
			$r = mysqli_query($connection, "Select sum(netCostPrice),sum(netCostPricebase1),sum(netCostPricebase2), productionsheet.currency_code
				From productionsheetFG inner join productionsheet on productionsheet.productionsheet_id=productionsheetfg.productionsheet_id
				inner join scmixer on scmixer.Related_ProductionSheetId=productionsheetfg.productionsheet_id and scmixer_id in ($smIds)
				and productionsheetFG.item_code='" . mysqli_real_escape_string($connection, $ic) . "' group by productionsheetFG.item_code");
			while ($r && ($cw = mysqli_fetch_row($r))) {
				if ($cw[0] === null || (float)$cw[0] == 0) continue;
				if ($cur != $cw[3]) {
					if ($cur == $base2) $cost = $cw[2];
					else if ($cur == $base1) $cost = $cw[1];
					else $cost = ConvertCurrency($cw[3], $cur, $pdate, $cw[0], $connection);
				} else $cost = $cw[0];
				if ($cost == '') continue;
				$set[] = "ProductionDt_Cost=" . (float)$cost;
				$set[] = "ProductionDt_CostBase1=" . (float)$cw[1];
				$set[] = "ProductionDt_CostBase2=" . (float)$cw[2];
			}
		}
		if ($showUnit2 && $kind == 'load') {
			$set[] = "productiondt_ItemUnit2='" . mysqli_real_escape_string($connection, $ln[4]) . "'";
			$set[] = "productiondt_ItemUnit2Val=" . (float)$ln[5];
		}
		mysqli_query($connection, "update temp_productiondt set " . implode(', ', $set) . " where ProductionDt_ID=" . (int)$ln[0] . " and Production_ID=$prdId");
	}

	if ($kind == 'qty') {
		// overhead lines follow the finished quantity
		mysqli_query($connection, "update temp_productiondt, items set ProductionDt_Quantity=$qty, ProductionDt_Checked=1
			where items.item_code=temp_productiondt.item_code and items.group_code='FG Sy-Overhead' and Production_id=$prdId");
	}

	if ($showUnit2) {
		mysqli_query($connection, "update temp_productiondt set productiondt_ItemUnit2Qty=(ifnull(productiondt_ItemUnit2Val,0)*ifnull(ProductionDt_Quantity,0)) where production_id=$prdId");
		$r = mysqli_query($connection, "select sum(ifnull(productiondt_ItemUnit2Qty,0)) from temp_productiondt inner join items on items.item_code=temp_productiondt.item_code
			where production_id=$prdId and items.group_code <> 'FG-Overhead'");
		$tw = $r ? mysqli_fetch_row($r) : array(0);
		$tot2 = (float)$tw[0];
		$r = mysqli_query($connection, "select ifnull(item_unit,1), ifnull(Item_unitsalesdesc,'') from temp_production inner join items on items.item_code=temp_production.item_code where production_id=$prdId");
		$pw = $r ? mysqli_fetch_row($r) : array(1, '');
		$unit = ((float)$pw[0] == 0) ? 1 : (float)$pw[0];
		$ill = 0;
		if ($tot2 != 0) $ill = round(($qty / $tot2) * 100 * ($pw[1] == 'KG' ? 1 : $unit), (int)$DecimalBase);
		mysqli_query($connection, "update temp_production set production_totUnit2Qty=$tot2, Quantity_Ill=$ill where production_id=$prdId");
	}
}
