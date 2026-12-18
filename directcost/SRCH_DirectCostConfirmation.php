<?php

session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if (!isset($_SESSION['dbName']) || $_SESSION['dbName'] == "") {
	header("location:../index.php");
	exit;
}

include("config.inc.php");
include("Functions_Purchase.php");
include("Functions_UserAccess.php");

if (!defined('DCC_ACCESS_FORM')) define('DCC_ACCESS_FORM', 'Confirm Direct Cost');

$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");

if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
	mysqli_query($connection, "SET NAMES 'utf8'");
	mysqli_query($connection, 'SET CHARACTER SET utf8');
	mysqli_set_charset($connection, 'utf8');
}

/* ===================== helpers ===================== */

function dcc_req($name, $default = '')
{
	if (isset($_POST[$name])) return $_POST[$name];
	if (isset($_GET[$name])) return $_GET[$name];
	return $default;
}

function dcc_h($value)
{
	return htmlspecialchars((string)$value, ENT_QUOTES);
}

// job card reference as shown everywhere: a linked (child) job card gets _01, _02 ...
function dcc_jobcard_ref($reference, $isLinked, $linkedCount)
{
	if ((int)$isLinked == 0 || $reference == '') return (string)$reference;
	return $reference . ((int)$linkedCount < 10 ? '_0' : '_') . (int)$linkedCount;
}

function explodeword1($date)
{
	if (empty($date)) return $date;
	if (strpos($date, '-') !== false) {
		$trim = explode('-', $date);
		if (count($trim) == 3) return $trim[0] . "-" . $trim[1] . "-" . $trim[2];
	}
	$trim = explode('/', $date);
	if (count($trim) == 3) return $trim[2] . "-" . $trim[1] . "-" . $trim[0];
	return $date;
}

/* ===================== request ===================== */

$PRef          = (string)dcc_req('PRef');
$PReff         = mysqli_real_escape_string($connection, trim((string)dcc_req('PReff')));
$fromdate      = (string)dcc_req('fromdate');
$todate        = (string)dcc_req('todate');
$filter_by_per = (int)dcc_req('filter_by_per', 50);
$startrange    = (int)dcc_req('startrange', 0);
if ($filter_by_per <= 0) $filter_by_per = 50;
if ($startrange < 0) $startrange = 0;
if ($fromdate == '') $fromdate = date('d/m/Y');
if ($todate == '') $todate = date('d/m/Y');
$fromdate_sql = mysqli_real_escape_string($connection, explodeword1($fromdate));
$todate_sql   = mysqli_real_escape_string($connection, explodeword1($todate));
$useraccount  = mysqli_real_escape_string($connection, $_SESSION['useraccount']);

/* ===================== rights / setup ===================== */

$FI_SOApp = 0;
$FI_SOMod = 0;
$loginaccess = 0;
$rightsFound = false;
$sub_result = getformdetails(DCC_ACCESS_FORM, $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
$row_login = ($sub_result instanceof mysqli_result) ? mysqli_fetch_row($sub_result) : null;
if ($row_login) {
	$rightsFound = true;
	$FI_SOApp    = (int)$row_login[1];
	$FI_SOMod    = (int)$row_login[2];
	$loginaccess = (int)$row_login[7];
}
if (!$rightsFound) {
	$resLog = mysqli_query($connection, "select ifnull(FI_DirectCostconfirm,0) from " . $_SESSION['dbLabel'] . ".listuserdir where usercode='$useraccount' and Upper(concat(companyname,'_',DirYear)) = Upper('" . mysqli_real_escape_string($connection, $_SESSION['dbName']) . "')");
	$rowLog = ($resLog instanceof mysqli_result) ? mysqli_fetch_row($resLog) : null;
	if ($rowLog) $FI_SOApp = $FI_SOMod = $loginaccess = (int)$rowLog[0];
}
if ($loginaccess != 1) {
	echo "<input type='hidden' id='ajax_totalrows' value='0'>";
	exit;
}

$ShowTransaction = getConditionsvalue('ShowTransaction', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
if ($ShowTransaction === '' || $ShowTransaction === null) $ShowTransaction = 1;   // PHP 5 page showed every user's direct costs
$NO_RESTRICTIONS = (int)getConditionsvalue('NO_RESTRICTIONS', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
if ($NO_RESTRICTIONS == 1) {
	$FI_SOApp = 1;
	$FI_SOMod = 1;
}

// PHP 5 page: quantity DecimalBase, cost DecimalBase1, value DecimalBase2
$DecimalBase = 2;
$DecimalBase1 = 2;
$DecimalBase2 = 2;
$resSetup = mysqli_query($connection, "select ifnull(DecimalBase,2), ifnull(DecimalBase1,2), ifnull(DecimalBase2,2) from setup limit 1");
if (($resSetup instanceof mysqli_result) && ($rowSetup = mysqli_fetch_row($resSetup))) list($DecimalBase, $DecimalBase1, $DecimalBase2) = array_map('intval', $rowSetup);

/* ===================== labels ===================== */

$FieldArray = array();
$FieldArray['dcconfref']['FieldLabel'] = 'Reference';
$FieldArray['dcconfdate']['FieldLabel'] = 'Costing Date';
$FieldArray['dcconfitem']['FieldLabel'] = 'Item Code / Description';
$FieldArray['dcconfjobcard']['FieldLabel'] = 'JobCard#';
$FieldArray['dcconfpaperjc']['FieldLabel'] = 'Paper JobCard#';
$FieldArray['dcconfproject']['FieldLabel'] = 'Project';
$FieldArray['dcconfprodsheet']['FieldLabel'] = 'Semi-Finished';
$FieldArray['dcconfstatus']['FieldLabel'] = 'Status';
$FieldArray['dcconfscenario']['FieldLabel'] = 'Scenario';
$FieldArray['dcconfrevision']['FieldLabel'] = 'Revision';
$FieldArray['dcconfcurrency']['FieldLabel'] = 'Currency';
$FieldArray['dcconfuser']['FieldLabel'] = 'User';
$FieldArray['dcconfconfirmedby']['FieldLabel'] = 'Confirmed By';
$FieldArray['dcconfconfirmeddate']['FieldLabel'] = 'Confirmed On';
$FieldArray['dcconfremark']['FieldLabel'] = 'Remark';
$FieldArray['dcconffilterconf']['FieldLabel'] = 'Confirmed';
$FieldArray['dcconffilterunconf']['FieldLabel'] = 'Not Confirmed';
$FieldArray['dcconfused']['FieldLabel'] = 'Used in Semi-Finished';
$FieldArray['dcconfpending']['FieldLabel'] = '(pending)';
$FieldArray['dcconfshowdet']['FieldLabel'] = 'Show Details';
$FieldArray['dcconfselectall']['FieldLabel'] = 'Select All';
$FieldArray['dcconfnolines']['FieldLabel'] = 'No direct cost lines';
$FieldArray['dcconfsection']['FieldLabel'] = 'Section';
$FieldArray['dcconflinedate']['FieldLabel'] = 'Date';
$FieldArray['dcconfstockitem']['FieldLabel'] = 'Stock Item';
$FieldArray['dcconfdesc']['FieldLabel'] = 'Description';
$FieldArray['dcconfqty']['FieldLabel'] = 'Quantity';
$FieldArray['dcconfcost']['FieldLabel'] = 'Cost';
$FieldArray['dcconfvalue']['FieldLabel'] = 'Value';
$FieldArray['dcconfcurr']['FieldLabel'] = 'Curr.';
$FieldArray['dcconfemp']['FieldLabel'] = 'EmpNo.';

$sub_result = get_mandatory(DCC_ACCESS_FORM, $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection);
while (($sub_result instanceof mysqli_result) && ($sub_row = mysqli_fetch_row($sub_result))) {
	$vFieldLabel = get_labelnames(DCC_ACCESS_FORM, $_SESSION['dbLabel'], $_SESSION['accessid'], $sub_row[2], $connection);
	if ($vFieldLabel != '') $FieldArray[$sub_row[2]]['FieldLabel'] = $vFieldLabel;
	$FieldArray[$sub_row[2]]['IsHidden'] = isset($sub_row[5]) ? ($sub_row[5] == '1') : false;
}

/* ===================== restrictions ===================== */

$Module_Project = 0;
$Module_ProjectParent = 0;
$resultmodule = mysqli_query($connection, "Select ifNull(Module_Project,0), ifnull(Module_ProjectParent,0) From Module");
if (($resultmodule instanceof mysqli_result) && ($rowmodule = mysqli_fetch_row($resultmodule))) list($Module_Project, $Module_ProjectParent) = array_map('intval', $rowmodule);

$resP = mysqli_query($connection, "select 1 from " . $_SESSION['dbLabel'] . ".loginstk where user_account='$useraccount' and (project_code is not null and project_code != '') limit 1");
$projectexist = ($resP instanceof mysqli_result) ? mysqli_num_rows($resP) : 0;

/* ===================== query ===================== */

$queryX = " Select productcosting.productcosting_id, productcosting.productcosting_reference, " .
	" Date_Format(productcosting.productcosting_costingdate,'%d/%m/%Y') as costingDate, " .
	" productcosting.Item_Code, items.Item_Description, productcosting.productcosting_scenario, productcosting.productcosting_revision, " .
	" productcosting.Currency_Code, ifnull(productcosting.productcosting_status,'') as productcosting_status, " .
	" ifnull(productcosting.productcosting_approvedby,'') as approvedBy, " .
	" ifnull(Date_Format(productcosting.productcosting_approveddate,'%d/%m/%Y %H:%i'),'') as approvedDate, " .
	" ifnull(productcosting.productcosting_createdby,'') as createdBy, productcosting.productcosting_remark, " .
	" productcosting.related_jobcardId, Scmixer.Scmixer_reference, ifNull(Scmixer.isLinked_Scmixer,0) as isLinked_Scmixer, Scmixer.isLinkedCount_Scmixer, " .
	" ifnull(Scmixer.Scmixer_PaperJobCardNumber,'') as Scmixer_PaperJobCardNumber, ifnull(Scmixer.projectCode,'') as projectCode, " .
	" ifnull(Scmixer.Related_ProductionSheetId,0) as Related_ProductionSheetId, " .
	" (select productionSheet_reference from productionSheet where productionSheet.productionSheet_id = Scmixer.Related_ProductionSheetId) as ProductionSheetRef, " .
	" (select count(*) from temp_ScmixerProductionsheet t where t.scmixer_id = Scmixer.Scmixer_id) as InPendingSheet " .
	" From productcosting " .
	" Left join Scmixer on Scmixer.Scmixer_id = productcosting.related_jobcardId " .
	" Left join items on items.Item_Code = productcosting.Item_Code ";
if ($projectexist > 0)
	$queryX .= " Inner join ( select distinct project_code from " . $_SESSION['dbLabel'] . ".loginstk where loginstk.user_account='$useraccount' and (project_code is not null and project_code != '') ) Q1 " .
		" on (($Module_ProjectParent=1 and Scmixer.projectCode like concat(Q1.project_code,'%')) or ($Module_ProjectParent=0 and Scmixer.projectCode = Q1.project_code)) ";
// only the direct cost of a job card (the costings Form_ProductionSheet_Actions.php reads)
$queryX .= " Where ifnull(productcosting.related_jobcardId,0) > 0 ";
$queryX .= " and productcosting.productcosting_costingdate between '$fromdate_sql 00:00:00' and '$todate_sql 23:59:59' ";
if ($PReff != '')
	$queryX .= " and (productcosting.productcosting_reference like '%$PReff%' or Scmixer.Scmixer_reference like '%$PReff%' " .
		" or Scmixer.Scmixer_PaperJobCardNumber like '%$PReff%' or productcosting.Item_Code like '%$PReff%' " .
		" or items.Item_Description like '%$PReff%' or productcosting.productcosting_scenario like '%$PReff%') ";
if ($PRef == '1') $queryX .= " and productcosting.productcosting_status = 'APPROVED' ";
else if ($PRef == '2') $queryX .= " and productcosting.productcosting_status = 'DRAFT' ";
if ($NO_RESTRICTIONS != 1 && $ShowTransaction != 1)
	$queryX .= " and Upper(productcosting.productcosting_createdby) = Upper('$useraccount') ";
$queryX .= " ORDER BY productcosting.productcosting_costingdate desc, productcosting.productcosting_id desc ";
$queryX .= " LIMIT $startrange, " . ($filter_by_per + 1) . " ";

$resultsearch = mysqli_query($connection, $queryX) or die(mysqli_error($connection));
$pageRows = array();
while ($row = mysqli_fetch_assoc($resultsearch)) $pageRows[] = $row;
$srchHasNext = (count($pageRows) > $filter_by_per);
if ($srchHasNext) array_pop($pageRows);
$totalrows = $startrange + ($srchHasNext ? $filter_by_per + 1 : count($pageRows));

/* ===================== DC lines of the page ===================== */

$linesByCosting = array();
$pageIds = array();
foreach ($pageRows as $row) $pageIds[] = (int)$row['productcosting_id'];
if (count($pageIds) > 0) {
	$res = mysqli_query($connection, "select productcosting_id, productcostingdt_section, ifnull(Date_Format(productcostingdt_pricedate,'%d/%m/%Y'),''), " .
		" productcostingdt_code, productcostingdt_name, productcostingdt_qty, productcostingdt_rate, productcostingdt_amount, Currency_Code, productcostingdt_valuetext " .
		" from productcostingdt where productcostingdt_type = 'DC' and productcosting_id in (" . implode(',', $pageIds) . ") " .
		" order by productcosting_id, productcostingdt_seq, productcostingdt_id");
	while (($res instanceof mysqli_result) && ($r = mysqli_fetch_row($res))) $linesByCosting[(int)$r[0]][] = $r;
}

/* ===================== output ===================== */

$show = function ($key) use ($FieldArray) {
	return empty($FieldArray[$key]['IsHidden']);
};
$lbl = function ($key) use ($FieldArray) {
	return dcc_h($FieldArray[$key]['FieldLabel']);
};
$num = function ($value, $decimals) {
	return ($value === null || $value === '') ? '' : number_format((float)$value, (int)$decimals);
};

echo "<input type='hidden' id='ajax_totalrows' value='" . (int)$totalrows . "'>";
echo "<table class='table table-bordered mb-0'>";
echo "<thead><tr class='Search-Label-bg' height='25px'>";
echo "<th class='text-alignment'>" . ($FI_SOApp == 1 ? "<input type='checkbox' id='chk_all' onclick='toggleSelectAll(this)' title='" . $lbl('dcconfselectall') . "'>" : "") . "</th>";
echo "<th class='text-alignment'><span class='style1'></span></th>";
if ($show('dcconfref')) echo "<th class='text-alignment'><span class='style1'>" . $lbl('dcconfref') . "</span></th>";
if ($show('dcconfdate')) echo "<th class='text-alignment'><span class='style1'>" . $lbl('dcconfdate') . "</span></th>";
if ($show('dcconfitem')) echo "<th class='text-alignment'><span class='style1'>" . $lbl('dcconfitem') . "</span></th>";
if ($show('dcconfjobcard')) echo "<th class='text-alignment'><span class='style1'>" . $lbl('dcconfjobcard') . "</span></th>";
if ($show('dcconfpaperjc')) echo "<th class='text-alignment'><span class='style1'>" . $lbl('dcconfpaperjc') . "</span></th>";
if ($Module_Project == 1 && $show('dcconfproject')) echo "<th class='text-alignment'><span class='style1'>" . $lbl('dcconfproject') . "</span></th>";
if ($show('dcconfprodsheet')) echo "<th class='text-alignment'><span class='style1'>" . $lbl('dcconfprodsheet') . "</span></th>";
if ($show('dcconfstatus')) echo "<th class='text-alignment'><span class='style1'>" . $lbl('dcconfstatus') . "</span></th><th class='text-alignment'><span class='style1'></span></th>";
echo "</tr></thead><tbody>";

$pillConfirmed   = "<span class='pa-pill pa-pill--info'><span class='pa-pill-dot'></span>" . $lbl('dcconffilterconf') . "</span>";
$pillUnconfirmed = "<span class='pa-pill pa-pill--warn'><span class='pa-pill-dot'></span>" . $lbl('dcconffilterunconf') . "</span>";
$dash = '&mdash;';

$rowIndx = 0;
foreach ($pageRows as $row) {
	$costingId = (int)$row['productcosting_id'];
	$status    = strtoupper($row['productcosting_status']);
	$confirmed = ($status == 'APPROVED') ? 1 : 0;
	$isDraft   = ($status == 'DRAFT');
	$jobcardRef = dcc_jobcard_ref($row['Scmixer_reference'], $row['isLinked_Scmixer'], $row['isLinkedCount_Scmixer']);

	// the job card is taken by a semi-finished production sheet: posted (reference) or picked in a pending one
	$usedIn = '';
	if ((int)$row['Related_ProductionSheetId'] > 0) $usedIn = ($row['ProductionSheetRef'] != '') ? $row['ProductionSheetRef'] : (string)$row['Related_ProductionSheetId'];
	else if ((int)$row['InPendingSheet'] > 0) $usedIn = $FieldArray['dcconfpending']['FieldLabel'];
	$isUsed = ($usedIn != '');

	$rowStatusClass = ($confirmed == 1) ? 'pa-rail pa-rail--confirmed' : 'pa-rail pa-rail--awaiting pa-row-attn';
	$confirmAllEligible   = ($FI_SOApp == 1 && $isDraft) ? 1 : 0;
	$unconfirmAllEligible = ($FI_SOMod == 1 && $confirmed == 1 && !$isUsed) ? 1 : 0;

	echo "<tr class='$rowStatusClass' data-costing-id='$costingId' data-confirmall-eligible='$confirmAllEligible' data-unconfirmall-eligible='$unconfirmAllEligible'>";

	// bulk "Confirm Selected" checkbox: only for drafts this user can confirm
	if ($confirmAllEligible == 1)
		echo "<td class='text-alignment'><input type='checkbox' class='chk_confirm' value='$costingId' data-row='$rowIndx' onclick='updateSelectAll()'></td>";
	else
		echo "<td></td>";
	echo "<td class='text-alignment'><i class='fa fa-chevron-down pa-row-ico' title='" . $lbl('dcconfshowdet') . "' onclick='ShowHideDetails($costingId, \"S\", $startrange);'></i></td>";

	if ($show('dcconfref')) echo "<td class='text-alignment'><b class='pa-refnum'>" . dcc_h($row['productcosting_reference']) . "</b></td>";
	if ($show('dcconfdate')) echo "<td class='text-alignment'><b>" . dcc_h($row['costingDate']) . "</b></td>";
	if ($show('dcconfitem')) echo "<td class='text-alignment'>" . dcc_h($row['Item_Code']) . ($row['Item_Description'] != '' ? " / " . dcc_h($row['Item_Description']) : '') . "</td>";
	if ($show('dcconfjobcard')) echo "<td class='text-alignment'>" . ($jobcardRef != '' ? dcc_h($jobcardRef) : $dash) . "</td>";
	if ($show('dcconfpaperjc')) echo "<td class='text-alignment'>" . (trim($row['Scmixer_PaperJobCardNumber']) != '' ? dcc_h($row['Scmixer_PaperJobCardNumber']) : $dash) . "</td>";
	if ($Module_Project == 1 && $show('dcconfproject')) echo "<td class='text-alignment'>" . (trim($row['projectCode']) != '' ? dcc_h($row['projectCode']) : $dash) . "</td>";
	if ($show('dcconfprodsheet')) echo "<td class='text-alignment'>" . ($isUsed ? dcc_h($usedIn) : $dash) . "</td>";

	if ($show('dcconfstatus')) {
		if ($confirmed == 1) $pill = $pillConfirmed;
		else if ($isDraft) $pill = $pillUnconfirmed;
		else $pill = "<span class='pa-pill'><span class='pa-pill-dot'></span>" . dcc_h($row['productcosting_status']) . "</span>";
		echo "<td class='text-alignment'><div class='pa-status-stack'>$pill</div></td>";
		echo "<td class='text-alignment'>";
		// switch: draft or confirmed only; a confirmed one whose job card is used in Semi-Finished stays confirmed
		if (($FI_SOApp == 1 || $FI_SOMod == 1) && ($isDraft || $confirmed == 1) && !($confirmed == 1 && $isUsed)) {
			// confirm needs App, unconfirm needs Mod
			$decisionDisabled = (($confirmed == 0 && $FI_SOApp != 1) || ($confirmed == 1 && $FI_SOMod != 1)) ? 'disabled' : '';
			$onOk   = ($confirmed == 1) ? 'is-on' : '';
			$onHold = ($confirmed == 0) ? 'is-on' : '';
			echo "<select class='pa-switch-hidden' name='dc_Confirm_$rowIndx' id='dc_Confirm_$rowIndx'>"
				. "<option value='1'" . ($confirmed == 1 ? ' selected' : '') . ">" . $lbl('dcconffilterconf') . "</option>"
				. "<option value='0'" . ($confirmed == 0 ? ' selected' : '') . ">" . $lbl('dcconffilterunconf') . "</option>"
				. "</select>";
			echo "<div class='pa-switch' role='group'>"
				. "<button type='button' class='is-ok $onOk' $decisionDisabled title='" . $lbl('dcconffilterconf') . "' onclick=\"soDecision(this, 1, $rowIndx, $costingId); return false;\">&#10003;</button>"
				. "<button type='button' class='is-hold $onHold' $decisionDisabled title='" . $lbl('dcconffilterunconf') . "' onclick=\"soDecision(this, 0, $rowIndx, $costingId); return false;\">&#9208;</button>"
				. "</div>";
		} else {
			$note = '';
			if ($confirmed == 1 && $isUsed) $note = "(" . $lbl('dcconfused') . ")";
			else if ($row['approvedBy'] != '') $note = "(By " . dcc_h($row['approvedBy']) . ")";
			if ($note != '') echo "<span class='pa-decision-note'>$note</span>";
		}
		echo "</td>";
	}
	echo "</tr>";
	$rowIndx++;

	// detail panel: summary cards + DC lines
	echo "<tr class='details-row pa-detail-row'><td colspan='16' valign='top' class='details-toggle-cell text-alignment'>";
	echo "<div id='displaydetails$costingId' class='details-toggle-panel pa-detail-panel'>";
	echo "<div class='pa-detail-summary'>";
	echo "<div><div class='k'>" . $lbl('dcconfscenario') . "</div><div class='v'>" . (trim($row['productcosting_scenario']) != '' ? dcc_h($row['productcosting_scenario']) : $dash) . "</div></div>";
	echo "<div><div class='k'>" . $lbl('dcconfrevision') . "</div><div class='v'>" . dcc_h((int)$row['productcosting_revision']) . "</div></div>";
	echo "<div><div class='k'>" . $lbl('dcconfcurrency') . "</div><div class='v'>" . (trim($row['Currency_Code']) != '' ? dcc_h($row['Currency_Code']) : $dash) . "</div></div>";
	echo "<div><div class='k'>" . $lbl('dcconfuser') . "</div><div class='v'>" . (trim($row['createdBy']) != '' ? dcc_h($row['createdBy']) : $dash) . "</div></div>";
	echo "<div><div class='k'>" . $lbl('dcconfconfirmedby') . "</div><div class='v'>" . (trim($row['approvedBy']) != '' ? dcc_h($row['approvedBy']) : $dash) . "</div></div>";
	echo "<div><div class='k'>" . $lbl('dcconfconfirmeddate') . "</div><div class='v'>" . (trim($row['approvedDate']) != '' ? dcc_h($row['approvedDate']) : $dash) . "</div></div>";
	echo "<div class='wide'><div class='k'>" . $lbl('dcconfremark') . "</div><div class='v'>" . (trim((string)$row['productcosting_remark']) != '' ? nl2br(dcc_h($row['productcosting_remark'])) : $dash) . "</div></div>";
	echo "</div>";

	// the DC lines are divided by section (SF / FG / Energy ...), each with its own total
	$bySection = array();
	if (isset($linesByCosting[$costingId])) foreach ($linesByCosting[$costingId] as $ln) $bySection[trim((string)$ln[1]) != '' ? trim((string)$ln[1]) : '-'][] = $ln;
	$sectionOrder = array('SF' => 1, 'FG' => 2, 'ENERGY' => 3);
	uksort($bySection, function ($a, $b) use ($sectionOrder) {
		$oa = isset($sectionOrder[strtoupper($a)]) ? $sectionOrder[strtoupper($a)] : 9;
		$ob = isset($sectionOrder[strtoupper($b)]) ? $sectionOrder[strtoupper($b)] : 9;
		return ($oa == $ob) ? strcmp($a, $b) : $oa - $ob;
	});
	if (count($bySection) > 0) {
		// one block per section: a heading with its total, then its lines (a heading row inside the table is collapsed by the theme)
		foreach ($bySection as $sectionName => $lines) {
			$sectionTotal = 0; 
			foreach ($lines as $ln) $sectionTotal += (float)$ln[7];
			echo "<div style='margin:10px 0 4px 0;'><b class='pa-refnum'>" . dcc_h($sectionName) . "</b>" .
				" <span class='pa-decision-note'>" . $lbl('dcconfvalue') . ": " . $num($sectionTotal, $DecimalBase2) . " " . dcc_h($row['Currency_Code']) . "</span></div>";
			echo "<table border='0' class='details-toggle-table' cellpadding='0' cellspacing='1'>";
			echo "<tr><td width='85px' class='text-alignment'><span class='style4'>" . $lbl('dcconflinedate') . "</span></td>
				<td width='100px' class='text-alignment'><span class='style4'>" . $lbl('dcconfstockitem') . "</span></td>
				<td width='200px' class='text-alignment'><span class='style4'>" . $lbl('dcconfdesc') . "</span></td>
				<td width='90px' class='text-alignment'><span class='style4'>" . $lbl('dcconfqty') . "</span></td>
				<td width='90px' class='text-alignment'><span class='style4'>" . $lbl('dcconfcost') . "</span></td>
				<td width='100px' class='text-alignment'><span class='style4'>" . $lbl('dcconfvalue') . "</span></td>
				<td width='60px' class='text-alignment'><span class='style4'>" . $lbl('dcconfcurr') . "</span></td>
				<td width='80px' class='text-alignment'><span class='style4'>" . $lbl('dcconfemp') . "</span></td></tr>";
			foreach ($lines as $ln) {
				// [2] date [3] stock item [4] description [5] qty [6] cost [7] value [8] currency [9] employees
				echo "<tr><td valign='top' class='style9 text-alignment'>" . dcc_h($ln[2]) . "</td>
					<td valign='top' class='style9 text-alignment'>" . dcc_h($ln[3]) . "</td>
					<td valign='top' class='style9 text-alignment'>" . dcc_h($ln[4]) . "</td>
					<td valign='top' class='style9 text-alignment'>" . $num($ln[5], $DecimalBase) . "</td>
					<td valign='top' class='style9 text-alignment'>" . $num($ln[6], $DecimalBase1) . "</td>
					<td valign='top' class='style9 text-alignment'>" . $num($ln[7], $DecimalBase2) . "</td>
					<td valign='top' class='style9 text-alignment'>" . dcc_h($ln[8]) . "</td>
					<td valign='top' class='style9 text-alignment'>" . dcc_h($ln[9]) . "</td></tr>";
			}
			echo "</table>";
		}
	} else {
		echo "<span class='pa-decision-note'>" . $lbl('dcconfnolines') . "</span>";
	}
	echo "</div></td></tr>";
}
echo "</tbody></table>";
