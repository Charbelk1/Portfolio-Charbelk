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
if (!defined('DCC_ACTIONS')) define('DCC_ACTIONS', 'Form_DirectCost_Actions.php');
if (!defined('DCC_SRCH')) define('DCC_SRCH', 'SRCH_DirectCostConfirmation.php');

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

// for a JS string between single quotes inside the page
function dcc_js($value)
{
	return str_replace(array("\\", "'", "\r", "\n", "</"), array("\\\\", "\\'", "", "\\n", "<\\/"), (string)$value);
}

// Live check used by the unconfirm buttons: which of these costings belong to a job card used in Semi-Finished right now
// (picked in a pending sheet: temp_ScmixerProductionsheet, or in a posted one: Scmixer.Related_ProductionSheetId)
if (isset($_GET['checkUsed'])) {
	$checkIds = array();
	foreach (explode(',', (string)dcc_req('ids')) as $checkId) {
		$checkId = (int)trim($checkId);
		if ($checkId > 0) $checkIds[$checkId] = $checkId;
	}
	$used = array();
	if (count($checkIds) > 0) {
		$checkRes = mysqli_query($connection, "select productcosting.productcosting_id from productcosting " .
			" inner join Scmixer on Scmixer.Scmixer_id = productcosting.related_jobcardId " .
			" where productcosting.productcosting_id in (" . implode(',', $checkIds) . ") " .
			" and (ifnull(Scmixer.Related_ProductionSheetId,0) > 0 " .
			"      or exists (select 1 from temp_ScmixerProductionsheet t where t.scmixer_id = Scmixer.Scmixer_id))");
		while (($checkRes instanceof mysqli_result) && ($checkRow = mysqli_fetch_row($checkRes))) $used[(int)$checkRow[0]] = (int)$checkRow[0];
	}
	header('Content-Type: application/json');
	echo json_encode(array('used' => array_values($used)));
	exit;
}

/* ===================== rights ===================== */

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
	$resLog = mysqli_query($connection, "select ifnull(FI_DirectCostconfirm,0) from " . $_SESSION['dbLabel'] . ".listuserdir where usercode='" . mysqli_real_escape_string($connection, $_SESSION['useraccount']) . "' and Upper(concat(companyname,'_',DirYear)) = Upper('" . mysqli_real_escape_string($connection, $_SESSION['dbName']) . "')");
	$rowLog = ($resLog instanceof mysqli_result) ? mysqli_fetch_row($resLog) : null;
	if ($rowLog) $FI_SOApp = $FI_SOMod = $loginaccess = (int)$rowLog[0];
}
if ($loginaccess != 1) {
	header("location:menu.php");
	exit;
}

$NO_RESTRICTIONS = (int)getConditionsvalue('NO_RESTRICTIONS', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
if ($NO_RESTRICTIONS == 1) {
	$FI_SOApp = 1;
	$FI_SOMod = 1;
}
$dcconfdesign = getSmodulevalue('INPUT_BORDER', 'int', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

/* ===================== labels ===================== */

$FieldArray  = array();
$ButtonArray = array();

$FieldArray['dcconftitle']['FieldLabel'] = 'Direct Cost Confirmation';
$FieldArray['dcconffromdate']['FieldLabel'] = 'From Date';
$FieldArray['dcconftodate']['FieldLabel'] = 'To Date';
$FieldArray['dcconfsearch']['FieldLabel'] = 'Search';
$FieldArray['dcconffilter']['FieldLabel'] = 'Filter';
$FieldArray['dcconffilterall']['FieldLabel'] = 'All';
$FieldArray['dcconffilterconf']['FieldLabel'] = 'Confirmed';
$FieldArray['dcconffilterunconf']['FieldLabel'] = 'Not Confirmed';
$FieldArray['dcconflegend']['FieldLabel'] = 'Legend';
$FieldArray['dcconficonalt']['FieldLabel'] = 'Direct Cost Confirmation';
$FieldArray['dcconfprevpage']['FieldLabel'] = 'Previous';
$FieldArray['dcconfnextpage']['FieldLabel'] = 'Next';
$FieldArray['dcconfusedmsg']['FieldLabel'] = 'The job card of this direct cost is used in Semi-Finished (production sheet), so it cannot be unconfirmed. The list will be refreshed.';
$FieldArray['dcconfallusedmsg']['FieldLabel'] = 'The job cards of all these direct costs are used in Semi-Finished (production sheet), so none can be unconfirmed. The list will be refreshed.';
$FieldArray['dcconfusedskipped']['FieldLabel'] = '{0} of the skipped direct costs belong to a job card used in Semi-Finished (production sheet) and cannot be unconfirmed.';
$FieldArray['dcconfconfirmmsg']['FieldLabel'] = 'Are you sure you want to confirm current direct cost?';
$FieldArray['dcconfunconfirmmsg']['FieldLabel'] = 'Are you sure you want to unconfirm current direct cost?';
$FieldArray['dcconfconfirmselbtn']['FieldLabel'] = 'Confirm Selected';
$FieldArray['dcconfconfirmselmsg']['FieldLabel'] = 'Are you sure you want to confirm the selected direct costs?';
$FieldArray['dcconfnoselection']['FieldLabel'] = 'Please select at least one direct cost.';
$FieldArray['dcconfconfirmallbtn']['FieldLabel'] = 'Confirm All';
$FieldArray['dcconfconfirmallmsg']['FieldLabel'] = 'Are you sure you want to confirm all displayed Not Confirmed direct costs?';
$FieldArray['dcconfunconfirmallbtn']['FieldLabel'] = 'Unconfirm All';
$FieldArray['dcconfunconfirmallmsg']['FieldLabel'] = 'This will unconfirm all displayed Confirmed direct costs. Continue?';
$FieldArray['dcconfbulkresult']['FieldLabel'] = '{0} confirmed, {1} skipped.';
$FieldArray['dcconfunconfirmbulkresult']['FieldLabel'] = '{0} unconfirmed, {1} skipped.';
$FieldArray['dcconfclearmsg']['FieldLabel'] = 'Are you sure you want to Clear Page?';

$sub_result = get_mandatory(DCC_ACCESS_FORM, $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection);
while (($sub_result instanceof mysqli_result) && ($sub_row = mysqli_fetch_row($sub_result))) {
	$vFieldLabel = get_labelnames(DCC_ACCESS_FORM, $_SESSION['dbLabel'], $_SESSION['accessid'], $sub_row[2], $connection);
	if ($vFieldLabel != '') $FieldArray[$sub_row[2]]['FieldLabel'] = $vFieldLabel;
	$FieldArray[$sub_row[2]]['MandatoryLabel'] = ($sub_row[1] == '1') ? "<span class='style2'>*</span>&nbsp;" : '';
	$FieldArray[$sub_row[2]]['FieldMod'] = ($sub_row[0] == '0') ? 'readonly' : '';
	$FieldArray[$sub_row[2]]['IsHidden'] = isset($sub_row[5]) ? ($sub_row[5] == '1') : false;
}

$sub_result = get_labelbuttons($_SESSION['dbLabel'], $_SESSION['accessid'], $connection);
while (($sub_result instanceof mysqli_result) && ($sub_row = mysqli_fetch_row($sub_result))) {
	$ButtonArray[$sub_row[0]]['ButtonLabel'] = $sub_row[1];
	$ButtonArray[$sub_row[0]]['ButtonTitle'] = $sub_row[2];
}
foreach (array(3 => 'Clear', 57 => 'Display') as $btnId => $btnText) {
	if (!isset($ButtonArray[$btnId]['ButtonLabel'])) $ButtonArray[$btnId]['ButtonLabel'] = $btnText;
	if (!isset($ButtonArray[$btnId]['ButtonTitle'])) $ButtonArray[$btnId]['ButtonTitle'] = $btnText;
}

$ui = initFormLanguageUI(DCC_ACCESS_FORM, $_SESSION['dbLabel'], $connection, $FieldArray, $ButtonArray);
$rtl_class    = $ui['container_class'];
$body_dir     = $ui['dir'];
$body_class   = $ui['body_class'];
$encodingmode = $_SESSION['encodingmode'];

/* ===================== request ===================== */

$fromdate  = (string)dcc_req('txtFromDate', dcc_req('fromdate'));
$todate    = (string)dcc_req('txtToDate', dcc_req('todate'));
$search_PO = (string)dcc_req('search_PO');
$groupBy   = (string)dcc_req('groupBy');
$message   = (string)dcc_req('message');
if ($groupBy !== '1' && $groupBy !== '2') $groupBy = '';
if ($fromdate == '') $fromdate = displayToday();
if ($todate == '') $todate = displayToday();

$perpage = (int)dcc_req('perpage', 100);
if ($perpage <= 0) $perpage = 100;
$startrange = (int)dcc_req('startrange', 0);
if ($startrange < 0) $startrange = 0;

if ($dcconfdesign == 0) {
	$inputClass  = "inputBox-clean";
	$selectClass = "select-clean";
} else {
	$inputClass  = "inputBox";
	$selectClass = "form-control form-control-sm inputBox";
}

// data driven form icon
$dcConfIconData = 'icons/deliveryconfirmation.png';
$resultFormIcon = mysqli_query($connection, "SELECT accessform_image FROM " . $_SESSION['dbLabel'] . ".accessforms WHERE accessform_name = '" . mysqli_real_escape_string($connection, DCC_ACCESS_FORM) . "' AND accessform_defaulttype = 'DEFAULT'");
$rowFormIcon = ($resultFormIcon instanceof mysqli_result) ? mysqli_fetch_row($resultFormIcon) : null;
if ($rowFormIcon && $rowFormIcon[0] != '') $dcConfIconData = $rowFormIcon[0];

$js = array();
foreach (array('dcconfconfirmmsg', 'dcconfunconfirmmsg', 'dcconfusedmsg', 'dcconfallusedmsg', 'dcconfusedskipped', 'dcconfconfirmselmsg', 'dcconfnoselection', 'dcconfconfirmallmsg', 'dcconfunconfirmallmsg', 'dcconfbulkresult', 'dcconfunconfirmbulkresult', 'dcconfclearmsg') as $key) {
	$js[$key] = dcc_js($FieldArray[$key]['FieldLabel']);
}
$jsActions = DCC_ACTIONS;
$jsSrch = DCC_SRCH;
$jsSelf = dcc_js(basename($_SERVER['SCRIPT_NAME']));

$cssStyleVersion = @filemtime(__DIR__ . '/css/style.css') ?: time();
$titleTxt = dcc_h($FieldArray['dcconftitle']['FieldLabel']);

print <<<HERE
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=$encodingmode" />
<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>$titleTxt</title>
<script src="//code.jquery.com/jquery-1.10.2.js"></script>
<link rel="stylesheet" type="text/css" media="all" href="r-main-css.css">
<link rel="stylesheet" type="text/css" media="all" href="css/style.css?v=$cssStyleVersion">
<link rel="stylesheet" type="text/css" media="all" href="js/grid/UI_DataGrid_V1.css">
<script type="text/javascript" src="js/grid/UI_DataGrid.js"></script>
<script type="text/javascript" src="js/EnableEnterAsTab.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<style>
#spinner{
	visibility: hidden;
	width: 100px;
	height: 100px;
	border: 8px solid rgb(222, 220, 220);
	border-top: 10px solid #f25a41;
	border-radius: 100%;
	position: fixed;
	top: 50%;
	left: 50%;
	margin: auto;
	z-index: 1050;
	animation: spin 1s infinite linear;
}
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
#spinner.show { visibility: visible; }
</style>

<script type="text/javascript">
var DCC_ACTIONS = '$jsActions';
var DCC_SRCH = '$jsSrch';
var DCC_SELF = '$jsSelf';
var listRequest = null;

$(document).ready(function() {
	if (typeof EnableEnterAsTab === 'function') EnableEnterAsTab(document.prodadjust);
	display();
});

function ClearPage() {
	if (confirm('{$js['dcconfclearmsg']}')) {
		window.location.href = DCC_SELF;
	}
}

// Asks the server, at the moment of the click, which of these costings belong to a job card used in Semi-Finished.
// If the check itself fails, nothing is blocked here: the actions page still refuses them.
async function costingsUsed(ids) {
	try {
		var response = await fetch(DCC_SELF + '?checkUsed=1&ids=' + encodeURIComponent(ids.join(',')), {credentials: 'same-origin', cache: 'no-store'});
		var result = await response.json();
		return (result && result.used) ? result.used.map(String) : [];
	} catch (e) {
		return [];
	}
}

function alertUsedAndReload() {
	alert('{$js['dcconfusedmsg']}');
	display();
}

function addHidden(form, name, value) {
	var input = form.querySelector('input[type="hidden"][name="' + name + '"]');
	if (!input) {
		input = document.createElement('input');
		input.type = 'hidden';
		input.name = name;
		form.appendChild(input);
	}
	input.value = value;
}

// filters travel with every post so the page comes back as it was
function addFilters(form) {
	var x = document.prodadjust;
	addHidden(form, 'fromdate', x.txtFromDate.value);
	addHidden(form, 'todate', x.txtToDate.value);
	addHidden(form, 'search_PO', x.search_PO.value);
	addHidden(form, 'groupBy', x.groupBy.value);
	addHidden(form, 'perpage', x.perpage.value);
}

function savePost(rowindex, costingId) {
	var x = document.prodadjust;
	var e = document.getElementById('dc_Confirm_' + rowindex);
	if (!e) return;
	var status = e.value;
	if (!confirm(status == 1 ? '{$js['dcconfconfirmmsg']}' : '{$js['dcconfunconfirmmsg']}')) {
		display();
		return;
	}
	addHidden(x, 'mode', 'updateStatusConfirm');
	addHidden(x, 'vshipingStat', status);
	addHidden(x, 'SSaId', costingId);
	addFilters(x);
	x.actionmode.value = 'post';
	x.action = DCC_ACTIONS;
	x.submit();
}

// the 2-way switch is a skin over the hidden dc_Confirm_<i> select that savePost() reads
async function soDecision(btn, val, rowindex, costingId) {
	// only unconfirm is refused for a job card used in Semi-Finished
	if (val == 0) {
		var blocked = await costingsUsed([costingId]);
		if (blocked.length > 0) {
			alertUsedAndReload();
			return;
		}
	}
	var h = document.getElementById('dc_Confirm_' + rowindex);
	if (h) h.value = String(val);
	savePost(rowindex, costingId);
}

/* ---------- checkboxes / Confirm Selected (kept from the PHP 5 page) ---------- */

function toggleSelectAll(src) {
	var boxes = document.querySelectorAll('.chk_confirm');
	for (var i = 0; i < boxes.length; i++) boxes[i].checked = src.checked;
	updateBulkButtonsVisibility();
}

function updateSelectAll() {
	var boxes = document.querySelectorAll('.chk_confirm');
	var all = document.getElementById('chk_all');
	var checked = document.querySelectorAll('.chk_confirm:checked').length;
	if (all) all.checked = (boxes.length > 0 && checked == boxes.length);
	updateBulkButtonsVisibility();
}

async function saveBulk() {
	var boxes = document.querySelectorAll('.chk_confirm:checked');
	if (boxes.length == 0) {
		alert('{$js['dcconfnoselection']}');
		return;
	}
	var ids = [];
	for (var i = 0; i < boxes.length; i++) ids.push(boxes[i].value);
	if (!confirm('{$js['dcconfconfirmselmsg']}')) return;

	var x = document.prodadjust;
	var btn = document.getElementById('btnSave');
	if (btn) btn.disabled = true;
	x.selectedIds.value = ids.join(',');
	addHidden(x, 'mode', 'posttrx');
	addFilters(x);
	x.actionmode.value = 'post';
	x.action = DCC_ACTIONS;
	x.submit();
}

/* ---------- Confirm All / Unconfirm All ---------- */

function updateBulkButtonsVisibility() {
	var confirmAllBtn = document.getElementById('btnConfirmAll');
	var unconfirmAllBtn = document.getElementById('btnUnconfirmAll');
	var saveBtn = document.getElementById('btnSave');
	if (confirmAllBtn) confirmAllBtn.style.display = document.querySelector("tr[data-confirmall-eligible='1']") ? '' : 'none';
	if (unconfirmAllBtn) unconfirmAllBtn.style.display = document.querySelector("tr[data-unconfirmall-eligible='1']") ? '' : 'none';
	if (saveBtn) saveBtn.style.display = document.querySelector('.chk_confirm:checked') ? '' : 'none';
}

async function runBulkAction(confirmValue, confirmMsg, eligibleAttr, triggerBtnId, resultFmt) {
	var rows = document.querySelectorAll("tr[data-" + eligibleAttr + "='1']");
	if (rows.length == 0) return;

	var rowIds = [];
	for (var r = 0; r < rows.length; r++) rowIds.push(rows[r].getAttribute('data-costing-id'));
	// unconfirm: costings of a job card used in Semi-Finished are left out and counted as skipped
	var usedCount = 0;
	if (confirmValue == 0) {
		var usedIds = await costingsUsed(rowIds);
		if (usedIds.length > 0) {
			rowIds = rowIds.filter(function (id) { return usedIds.indexOf(String(id)) == -1; });
			usedCount = usedIds.length;
			if (rowIds.length == 0) {
				alert('{$js['dcconfallusedmsg']}');
				display();
				return;
			}
		}
	}
	if (!confirm(confirmMsg)) return;

	var triggerBtn = document.getElementById(triggerBtnId);
	if (triggerBtn) triggerBtn.disabled = true;

	var okCount = 0, skipCount = 0;
	for (var i = 0; i < rowIds.length; i++) {
		var params = new URLSearchParams();
		params.set('actionmode', 'post');
		params.set('mode', 'updateStatusConfirm');
		params.set('vshipingStat', confirmValue);
		params.set('SSaId', rowIds[i]);
		params.set('bulkAjax', '1');
		try {
			var response = await fetch(DCC_ACTIONS, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
				body: params.toString()
			});
			var result = await response.json();
			if (result && result.success) okCount++;
			else if (result && result.reason == 'used') usedCount++;   // taken by a production sheet meanwhile
			else skipCount++;
		} catch (e) {
			skipCount++;
		}
	}

	if (triggerBtn) triggerBtn.disabled = false;
	var resultMsg = resultFmt.replace('{0}', okCount).replace('{1}', skipCount + usedCount);
	if (usedCount > 0) resultMsg += '\\n' + '{$js['dcconfusedskipped']}'.replace('{0}', usedCount);
	alert(resultMsg);
	document.getElementById('startrange').value = 0;
	display();
}

function confirmAllCostings() {
	runBulkAction(1, '{$js['dcconfconfirmallmsg']}', 'confirmall-eligible', 'btnConfirmAll', '{$js['dcconfbulkresult']}');
}

function unconfirmAllCostings() {
	runBulkAction(0, '{$js['dcconfunconfirmallmsg']}', 'unconfirmall-eligible', 'btnUnconfirmAll', '{$js['dcconfunconfirmbulkresult']}');
}

/* ---------- paging / list ---------- */

function updatePaginationButtons() {
	var current = parseInt(document.prodadjust.startrange.value || 0, 10);
	var perpage = parseInt(document.prodadjust.perpage.value || 100, 10);
	var totalrows = parseInt(document.prodadjust.totalrows.value || 0, 10);
	var prevBtn = document.getElementById('PrevBtn');
	var nextBtn = document.getElementById('NextBtn');
	if (prevBtn) {
		prevBtn.disabled = (current <= 0);
		prevBtn.classList.toggle('is-disabled', current <= 0);
	}
	if (nextBtn) {
		var last = ((current + perpage) >= totalrows);
		nextBtn.disabled = last;
		nextBtn.classList.toggle('is-disabled', last);
	}
}

function updateTotalRowsFromAjax() {
	var ajaxTotal = document.getElementById('ajax_totalrows');
	if (ajaxTotal) document.prodadjust.totalrows.value = ajaxTotal.value;
	updatePaginationButtons();
}

function set_limit() {
	document.prodadjust.startrange.value = 0;
	display();
}

function PagPrevPage() {
	var current = parseInt(document.prodadjust.startrange.value || 0, 10);
	var perpage = parseInt(document.prodadjust.perpage.value || 100, 10);
	if (current <= 0) {
		updatePaginationButtons();
		return false;
	}
	document.prodadjust.startrange.value = Math.max(0, current - perpage);
	display();
	return false;
}

function PagNextPage() {
	var current = parseInt(document.prodadjust.startrange.value || 0, 10);
	var perpage = parseInt(document.prodadjust.perpage.value || 100, 10);
	var totalrows = parseInt(document.prodadjust.totalrows.value || 0, 10);
	if ((current + perpage) >= totalrows) {
		updatePaginationButtons();
		return false;
	}
	document.prodadjust.startrange.value = current + perpage;
	display();
	return false;
}

// search box: back to the first page
function filterby(val) {
	document.getElementById('startrange').value = 0;
	display();
}

function display() {
	var search = document.getElementById('search_PO').value;
	var filter = document.getElementById('groupBy').value;
	var fromdate = document.getElementById('txtFromDate').value;
	var todate = document.getElementById('txtToDate').value;
	var perpage = document.getElementById('perpage').value;
	var startrange = document.getElementById('startrange').value;

	// keep the filters in the URL so a refresh shows the same list
	var url = new URL(window.location.href);
	url.searchParams.delete('message');
	url.searchParams.set('search_PO', search);
	url.searchParams.set('groupBy', filter);
	url.searchParams.set('fromdate', fromdate);
	url.searchParams.set('todate', todate);
	url.searchParams.set('perpage', perpage);
	url.searchParams.set('startrange', startrange);
	window.history.replaceState({}, '', url);

	var spinner = document.getElementById('spinner');
	if (spinner) spinner.classList.add('show');

	// only the latest request fills the list (typing in the search box sends several)
	if (listRequest) listRequest.abort();
	var xmlhttp = new XMLHttpRequest();
	listRequest = xmlhttp;
	xmlhttp.onreadystatechange = function() {
		if (xmlhttp.readyState == 4) {
			if (listRequest === xmlhttp) listRequest = null;
			if (spinner) spinner.classList.remove('show');
			if (xmlhttp.status == 200) {
				document.getElementById('listDiv').innerHTML = xmlhttp.responseText;
				updateTotalRowsFromAjax();
				updateBulkButtonsVisibility();
			}
		}
	};
	xmlhttp.open('GET', DCC_SRCH + '?PRef=' + encodeURIComponent(filter) + '&PReff=' + encodeURIComponent(search) +
		'&filter_by_per=' + encodeURIComponent(perpage) + '&fromdate=' + encodeURIComponent(fromdate) +
		'&todate=' + encodeURIComponent(todate) + '&startrange=' + encodeURIComponent(startrange));
	xmlhttp.send();
}

function ShowHideDetails(costingId, Option, startrange) {
	$('#displaydetails' + costingId).slideToggle();
}
</script>
</head>
HERE;

$messageSafe = dcc_h($message);
echo "<body dir='" . dcc_h($body_dir) . "' class='" . dcc_h($body_class) . "'>
<form name='prodadjust' method='post' enctype='multipart/form-data'>
<input type='hidden' name='actionmode' value=''>
<input type='hidden' name='mainaction' value='insert'>
<input type='hidden' name='message' value='$messageSafe'>
<input type='hidden' name='selectedIds' value=''>
<input type='hidden' name='startrange' id='startrange' value='" . (int)$startrange . "'>
<input type='hidden' name='totalrows' id='totalrows' value='0'>";

include_once("datacom.php");
include_once("menubar.php");
echo "<div class='" . dcc_h($rtl_class) . " form-rtl-page' dir='" . dcc_h($body_dir) . "'>";

/* ===================== topbar ===================== */

echo "<div class='topbar'>";
echo "	<div class='topbar-title d-flex'>
			<div class='icon-wrap'><img src='" . dcc_h($dcConfIconData) . "' alt='" . dcc_h($FieldArray['dcconficonalt']['FieldLabel']) . "'></div>
			<span>$titleTxt</span>
		</div>";

echo "	<div class='topbar-center'>
			<input class='topbar-search' type='text' id='search_PO' name='search_PO' placeholder='" . dcc_h($FieldArray['dcconfsearch']['FieldLabel']) . "' value='" . dcc_h($search_PO) . "' oninput='filterby(this.value)'>
			<select class='topbar-select' name='perpage' id='perpage' onchange='set_limit();'>";
$rowLimitOptions = (isset($config['trowlimit']) && is_array($config['trowlimit'])) ? $config['trowlimit'] : array(50, 100, 200, 500);
if (!in_array($perpage, $rowLimitOptions)) $rowLimitOptions[] = $perpage;
foreach ($rowLimitOptions as $value) {
	echo "<option value='" . (int)$value . "'" . ((int)$value == $perpage ? ' selected' : '') . ">" . (int)$value . "</option>";
}
echo "		</select>
			<button type='button' class='topbar-nav-btn topbar-nav-prev is-disabled' id='PrevBtn' disabled title='" . dcc_h($FieldArray['dcconfprevpage']['FieldLabel']) . "' onclick='PagPrevPage(); return false;'><i class='fa fa-step-backward'></i></button>
			<button type='button' class='topbar-nav-btn topbar-nav-next is-disabled' id='NextBtn' disabled title='" . dcc_h($FieldArray['dcconfnextpage']['FieldLabel']) . "' onclick='PagNextPage(); return false;'><i class='fa fa-step-forward'></i></button>
		</div>";

if ($message != '') echo "<div class='topbar-message'>$messageSafe</div>";

echo "	<div class='topbar-actions'>
			<button type='button' class='btn-top btn-top-danger' id='btnClear' name='btnClear' title='" . dcc_h($ButtonArray[3]['ButtonTitle']) . "' onclick='ClearPage(); return false;'>
				<i class='fa fa-eraser'></i><span>" . dcc_h($ButtonArray[3]['ButtonLabel']) . "</span>
			</button>
			<button type='button' class='btn-top btn-top-ghost' id='btnDisplay' name='btnDisplay' title='" . dcc_h($ButtonArray[57]['ButtonTitle']) . "' onclick='display(); return false;'>
				<i class='fa fa-search'></i><span>" . dcc_h($ButtonArray[57]['ButtonLabel']) . "</span>
			</button>";
if ($FI_SOApp == 1) {
	$lblSel = dcc_h($FieldArray['dcconfconfirmselbtn']['FieldLabel']);
	$lblAll = dcc_h($FieldArray['dcconfconfirmallbtn']['FieldLabel']);
	echo "<button type='button' class='btn-top btn-top-primary' id='btnSave' name='btnSave' title='$lblSel' onclick='saveBulk(); return false;' style='display:none;'><i class='fa fa-check'></i><span>$lblSel</span></button>";
	echo "<button type='button' class='btn-top btn-top-success' id='btnConfirmAll' name='btnConfirmAll' title='$lblAll' onclick='confirmAllCostings(); return false;' style='display:none;'><i class='fa fa-check-double'></i><span>$lblAll</span></button>";
}
if ($FI_SOMod == 1) {
	$lblUnAll = dcc_h($FieldArray['dcconfunconfirmallbtn']['FieldLabel']);
	echo "<button type='button' class='btn-top btn-top-system' id='btnUnconfirmAll' name='btnUnconfirmAll' title='$lblUnAll' onclick='unconfirmAllCostings(); return false;' style='display:none;'><i class='fa fa-rotate-left'></i><span>$lblUnAll</span></button>";
}
echo "	</div>";
echo "</div>";

/* ===================== filters ===================== */

echo "<div class='container-fluid " . dcc_h($rtl_class) . "'>";
echo "<div class='row'><div class='col-md-12 bg-d-1 bg-d-1-flush'>";

$fieldHtml = array();
$fieldHtml['dcconffromdate'] =
	"<span class='style1'>" . dcc_h($FieldArray['dcconffromdate']['FieldLabel']) . "</span>" .
	"<div class='field-control-wrap'><input class='$inputClass mydate' type='text' id='txtFromDate' name='txtFromDate' value='" . dcc_h($fromdate) . "' onchange='set_limit()'></div>";
$fieldHtml['dcconftodate'] =
	"<span class='style1'>" . dcc_h($FieldArray['dcconftodate']['FieldLabel']) . "</span>" .
	"<div class='field-control-wrap'><input class='$inputClass mydate' type='text' id='txtToDate' name='txtToDate' value='" . dcc_h($todate) . "' onchange='set_limit()'></div>";
$fieldHtml['dcconffilter'] =
	"<span class='style1'>" . dcc_h($FieldArray['dcconffilter']['FieldLabel']) . "</span>" .
	"<div class='field-control-wrap'><select name='groupBy' id='groupBy' class='$selectClass' onchange='set_limit()'>
		<option value=''>" . dcc_h($FieldArray['dcconffilterall']['FieldLabel']) . "</option>
		<option value='1'" . ($groupBy === '1' ? ' selected' : '') . ">" . dcc_h($FieldArray['dcconffilterconf']['FieldLabel']) . "</option>
		<option value='2'" . ($groupBy === '2' ? ' selected' : '') . ">" . dcc_h($FieldArray['dcconffilterunconf']['FieldLabel']) . "</option>
	</select></div>";

$render_result = get_fields_for_render(DCC_ACCESS_FORM, $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection);
if (($render_result instanceof mysqli_result) && mysqli_num_rows($render_result) > 0 && function_exists('render_fields_grid')) {
	render_fields_grid($render_result, $fieldHtml, array());
} else {
	// form not configured in accessforms yet: the three filters side by side
	echo "<div class='row render-row'>";
	foreach ($fieldHtml as $html) echo "<div class='col-md-4 render-field-col'><div class='field-row'>$html</div></div>";
	echo "</div>";
}

echo "<div class='row render-row'><div class='col-md-12'><div id='spinner'></div></div></div>";

echo "<div class='row render-row pt-2'><div class='col-md-12'><div class='pa-legend-box'>";
echo "<span class='pa-legend-title'>" . dcc_h($FieldArray['dcconflegend']['FieldLabel']) . "</span>";
echo "<div class='d-flex flex-wrap align-items-center pa-legend-row'>
	<div class='d-flex'><div class='pa-legend-swatch--pill pa-pill--info'></div>&nbsp;<span class='pa-legend-label'>" . dcc_h($FieldArray['dcconffilterconf']['FieldLabel']) . "</span></div>
	<div class='d-flex'><div class='pa-legend-swatch--pill pa-pill--warn'></div>&nbsp;<span class='pa-legend-label'>" . dcc_h($FieldArray['dcconffilterunconf']['FieldLabel']) . "</span></div>
</div>";
echo "</div></div></div>";

// the list is filled by SRCH_DirectCostConfirmation.php (display() runs on load)
echo "<div class='row render-row'><div class='col-md-12'>
<div id='listDiv' class='table-responsive pt-2 list-grid-wrap'></div>
</div></div>";

echo "</div></div>"; // end row
echo "</div>";       // end container
echo "</div>";       // end form-rtl-page

print <<<HERE
</form>

<script>
document.addEventListener("DOMContentLoaded", function () {
	flatpickr(".mydate", {
		dateFormat: "d/m/Y",
		disableMobile: true,
		allowInput: true,
		animate: true,
		onReady: function(selectedDates, dateStr, instance) {
			const footer = document.createElement("div");
			footer.style.padding = "5px";
			footer.style.display = "flex";
			footer.style.justifyContent = "space-between";
			footer.style.borderTop = "1px solid #eee";

			const todayBtn = document.createElement("button");
			todayBtn.type = "button";
			todayBtn.innerHTML = "Today";
			todayBtn.style.cursor = "pointer";
			todayBtn.onclick = function () { instance.setDate(new Date(), true); };

			const clearBtn = document.createElement("button");
			clearBtn.type = "button";
			clearBtn.innerHTML = "Clear";
			clearBtn.style.cursor = "pointer";
			clearBtn.onclick = function () { instance.clear(); };

			footer.appendChild(todayBtn);
			footer.appendChild(clearBtn);
			instance.calendarContainer.appendChild(footer);
		}
	});
	updatePaginationButtons();
});
</script>
</body>
</html>
HERE;
