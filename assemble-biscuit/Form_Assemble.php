<?php

session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if ($_SESSION['dbName'] == "") {
	header("location:../index.php");
	exit;
}
   

include("config.inc.php");
include("Functions_Purchase.php");
include("Forms_DataGrid_Assemble.php");
include("Functions_UserAccess.php");
include_once("Functions_ProductionJobCard.php");
// Finish Production (this form) and Semi Production (Form_SemiProduction.php) share this engine (mode helpers: Functions_UserAccess.php).
$PRODMODE = prod_mode();
$PRODHOME = prod_home($PRODMODE);
$PRODITEMTYPE = ($PRODMODE === 'SEMI') ? 'ProdSemi' : 'ProdFinish';
$asmSemiBatchHidden = ($PRODMODE !== 'SEMI' && empty($_REQUEST['txtPrdId']) && !empty($_REQUEST['semibatch_no'])) ? htmlspecialchars(substr((string)$_REQUEST['semibatch_no'], 0, 40), ENT_QUOTES) : '';
$asmSfQtyHidden = (isset($_GET['semibatch_sfqty']) && is_numeric($_GET['semibatch_sfqty']) && (float)$_GET['semibatch_sfqty'] > 0) ? (float)$_GET['semibatch_sfqty'] : '';
$asmLoadToken = '';
if (empty($_REQUEST['txtPrdId'])) {
	$asmLoadToken = bin2hex(random_bytes(16));
	if (!isset($_SESSION['asm_load_tokens']) || !is_array($_SESSION['asm_load_tokens'])) $_SESSION['asm_load_tokens'] = array();
	$_SESSION['asm_load_tokens'][$asmLoadToken] = 0;
	if (count($_SESSION['asm_load_tokens']) > 30) $_SESSION['asm_load_tokens'] = array_slice($_SESSION['asm_load_tokens'], -30, null, true);
}
$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");

if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') { 
	mysqli_query($connection, "SET NAMES 'utf8'");
	mysqli_query($connection, 'SET CHARACTER SET utf8');
	mysqli_set_charset($connection, 'utf8');
}
$PRODDIV = proddiv_boot($connection, array('production' => array('txtPrdId', 'PrPrdId'), 'jobcard' => array('productionjobcard_id')));
$proddivJs = proddiv_js();
proddiv_batch_guard($connection, array('semibatch_no'));

$sub_result = getformdetails(proddiv_form('Production'), $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
$row_login = mysqli_fetch_row($sub_result);
$Form_View = $row_login[7];
$loginaccess = $Form_View;
$FI_ProductionApp	= $row_login[1];

$FI_Print = $row_login[4];
$FI_Preview = $row_login[5];
$FI_Excel = $row_login[6];

$FI_ShowCostPrice =  getConditionsvalue('FI_ShowCostPrice', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Login_FastPrint = getConditionsvalue('Login_FastPrint', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
// $querylog = "select * from " . $_SESSION['dbLabel'] . ".login where user_account='" . $_SESSION['useraccount'] . "' and Upper(Login_Schema) = Upper('" . $_SESSION['dbName'] . "')  ";
// $resultlog = mysqli_query($connection, $querylog) or die(mysqli_error($connection));
// while ($rows = mysqli_fetch_array($resultlog)) {
// 	extract($rows);
// }

// $querylog = "SELECT FI_Production as loginaccess, ifNull(Login_FastPrint,0) As Login_FastPrint from " . $_SESSION['dbLabel'] . ".login where user_account='" . $_SESSION['useraccount'] . "' 	and Upper(Login_Schema) = Upper('" . $_SESSION['dbName'] . "')	";
// $resultlog = mysqli_query($connection, $querylog) or die(mysqli_error($connection));
// while ($rows = mysqli_fetch_array($resultlog)) {
// 	extract($rows);
// }

if ($loginaccess == '' or $loginaccess == 0) {
	header("location:menu.php");
	exit;
}

// A document that belongs to the other production form must not be opened here.
$__prodDocId = prod_rq('txtPrdId');
if ($__prodDocId === '') $__prodDocId = prod_rq('PrPrdId');
if ($__prodDocId !== '' && is_numeric($__prodDocId)) {
	$__prodDocMode = prod_doc_mode($connection, $__prodDocId);
	if ($__prodDocMode === 'UNTYPED') {
		header("location:" . prod_home($PRODMODE) . "?message=" . rawurlencode('This document has no Item Type classification (Semi Production or Packing) and cannot be opened.'));
		exit;
	}
	if ($__prodDocMode !== '' && $__prodDocMode !== $PRODMODE) {
		if ($_SERVER['REQUEST_METHOD'] === 'GET')
			header("location:" . prod_home($__prodDocMode) . ($_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
		else
			header("location:" . prod_home($__prodDocMode) . "?message=" . rawurlencode('This document belongs to ' . prod_title($__prodDocMode) . '.'));
		exit;
	}
}


/* ===================== Labels / mandatory / language (same setup as Form_Delivery.php) ===================== */
$FieldArray  = array();
$ButtonArray = array();

// Header fields (fieldcodes of the 'Production' form - placed by get_fields_for_render/render_fields_grid)
$FieldArray['asmtitle']['FieldLabel']         = 'Assemble';
$FieldArray['asmref']['FieldLabel']           = 'Reference';
$FieldArray['asmfolio']['FieldLabel']         = 'Folio';
$FieldArray['asmjvref']['FieldLabel']         = 'JV Ref.';
$FieldArray['asmdate']['FieldLabel']          = 'Date';
$FieldArray['asmcurr']['FieldLabel']          = 'Currency';
$FieldArray['asmcolor']['FieldLabel']         = 'Colour';
$FieldArray['asmitem']['FieldLabel']          = 'Item';
$FieldArray['asmactualqty']['FieldLabel']     = 'Actual Qty';
$FieldArray['asmtotalqty']['FieldLabel']      = 'Total Qty';
$FieldArray['asmwarehouse']['FieldLabel']     = 'Warehouse';
$FieldArray['asmtotalideal']['FieldLabel']    = 'Total Ideal';
$FieldArray['asmremark']['FieldLabel']        = 'Remark';
$FieldArray['asmyield']['FieldLabel']         = 'Yield';
$FieldArray['asmtotalqtyextra']['FieldLabel'] = 'Total Qty';
$FieldArray['asmproject']['FieldLabel']       = 'Project';
$FieldArray['asmcostcent']['FieldLabel']      = 'Costcenter';
$FieldArray['asmmixer']['FieldLabel']         = 'Mixer';
$FieldArray['asmsize']['FieldLabel']          = 'Size';
$FieldArray['asmclient']['FieldLabel']        = 'Client';
$FieldArray['asmbatchno']['FieldLabel']       = 'Batch No';
$FieldArray['asmprodunit']['FieldLabel']      = 'Prod.Unit';
$FieldArray['asmnonstock']['FieldLabel']      = 'Non Stock Item';
$FieldArray['asmnonstockper']['FieldLabel']   = 'Non Stock Item %';

// Caption-only text (never passes through get_fields_for_render) - same pattern as Form_Delivery.php
$FieldArray['asmselectitem']['FieldLabel']      = 'Select Item';
$FieldArray['asmjobcard']['FieldLabel']         = 'Job Card';
$FieldArray['asmselectwarehouse']['FieldLabel'] = 'Select Warehouse';
$FieldArray['asmselectproject']['FieldLabel']   = 'Select Project';
$FieldArray['asmselectcostcent']['FieldLabel']  = 'Select Costcenter';
$FieldArray['asmselectclient']['FieldLabel']    = 'Select Client';
$FieldArray['asmselectnonstock']['FieldLabel']  = 'Select Non Stock Item';
$FieldArray['asmaddparam']['FieldLabel']        = 'Add Parameters';
$FieldArray['asmrecalc']['FieldLabel']          = 'Recalculate Details';
$FieldArray['asmsummary']['FieldLabel']         = 'Summary';
$FieldArray['asmmatboxtitle']['FieldLabel']     = 'Load Materials By Project';
$FieldArray['asmtransincluded']['FieldLabel']   = 'Transaction Included';
$FieldArray['asmtransfer']['FieldLabel']        = 'Transfer';
$FieldArray['btnclosepopup']['FieldLabel']      = 'Close';

// Button captions / tooltips (texts unchanged from the previous version of this form)
$FieldArray['asmbtnclear']['FieldLabel']          = 'Clear Page';
$FieldArray['asmbtncleartip']['FieldLabel']       = 'Clear Page';
$FieldArray['asmbtncancel']['FieldLabel']         = 'Cancel';
$FieldArray['asmbtncanceltip']['FieldLabel']      = 'Cancel Changes';
$FieldArray['asmbtnsave']['FieldLabel']           = 'Save';
$FieldArray['asmbtnsavetip']['FieldLabel']        = 'Save Changes';
$FieldArray['asmbtnsearch']['FieldLabel']         = 'Search';
$FieldArray['asmbtnsearchtip']['FieldLabel']      = 'Search By Reference';
$FieldArray['asmbtnpending']['FieldLabel']        = 'Pending';
$FieldArray['asmbtnpendingtip']['FieldLabel']     = 'Pending Productions';
$FieldArray['asmbtnloadpreprod']['FieldLabel']    = 'Load Preproductions';
$FieldArray['asmbtnloadsorder']['FieldLabel']     = 'Load Sales Order';
$FieldArray['asmbtnloadmat']['FieldLabel']        = 'Load Materials';
$FieldArray['asmbtnloadmattip']['FieldLabel']     = 'Load Raw Materials';
$FieldArray['asmbtnloadallmat']['FieldLabel']     = 'Load All Materials';
$FieldArray['asmbtnloadallmattip']['FieldLabel']  = 'Load All Raw Materials';
$FieldArray['asmbtnloadmatproj']['FieldLabel']    = 'Load Materials By Project';
$FieldArray['asmbtnaddserial']['FieldLabel']      = 'Add Serials';
$FieldArray['asmbtnaddserialtip']['FieldLabel']   = 'Add Serial No';
$FieldArray['asmbtnqa']['FieldLabel']             = 'Quality Assurance';
$FieldArray['asmbtnqatip']['FieldLabel']          = 'More Information';
$FieldArray['asmbtnadditem']['FieldLabel']        = 'Add Item';
$FieldArray['asmbtnadditemtip']['FieldLabel']     = 'Add Non Stock Item';

$vMandatoryFields = '';
$sub_result = get_mandatory('Production', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection);
while ($sub_row = mysqli_fetch_row($sub_result)) {
	// preview/search/report rows share fieldcodes with mainform ones and must not override their flags
	if (in_array(strtolower($sub_row[8]), array('preview', 'search', 'report'))) continue;
	$vFieldLabel = '';
	$vFieldLabel = get_labelnames('Production', $_SESSION['dbLabel'], $_SESSION['accessid'], $sub_row[2], $connection);

	$isHidden = ($sub_row[5] == '1');

	$vMandatoryLabel = '';

	if (!$isHidden && $sub_row[1] == '1') {
		$vMandatoryFields = $vMandatoryFields . $sub_row[2] . ',';
		$vMandatoryLabel = "<span class='style2'>*</span>&nbsp;";
	} else {
		$vMandatoryLabel = "";
	}

	$vReadOnly = '';
	if ($sub_row[0] == '0')
		$vReadOnly = 'readonly';

	// keep the default label when the setup has no label text for this field
	if ($vFieldLabel != '' || !isset($FieldArray[$sub_row[2]]["FieldLabel"])) $FieldArray[$sub_row[2]]["FieldLabel"] = $vFieldLabel;
	$FieldArray[$sub_row[2]]["MandatoryLabel"] = $vMandatoryLabel;
	$FieldArray[$sub_row[2]]["FieldMod"]       = $vReadOnly;
	$FieldArray[$sub_row[2]]["IsHidden"]       = $isHidden;
}
$vMandatoryFields = substr($vMandatoryFields,  0, -1);

$sub_result = get_labelbuttons($_SESSION['dbLabel'], $_SESSION['accessid'], $connection);
while ($sub_row = mysqli_fetch_row($sub_result)) {
	$ButtonArray[$sub_row[0]]['ButtonLabel'] = $sub_row[1];
	$ButtonArray[$sub_row[0]]['ButtonTitle'] = $sub_row[2];
}

$ui = initFormLanguageUI('Production', $_SESSION['dbLabel'], $connection, $FieldArray, $ButtonArray);

$rtl_class = $ui['container_class'];
$alignment = $ui['align'];
$is_rtl = $ui['is_rtl'];
$body_dir = $ui['dir'];
$body_class = $ui['body_class'];

// Batch Production layout: company SModule PRODUCTION_BATCH_LAYOUT (0 = current DataCom layout, 1 = Batch Production layout).
// A missing row, an empty value or anything but 1 means 0, so existing companies keep the current layout. Presentation only.
$pbLayout = 0;
if (function_exists('getSmodulevalue') && isset($_SESSION['logincompany']) && isset($_SESSION['dbLabel'])) {
	$pbLayout = ((int)@getSmodulevalue('PRODUCTION_BATCH_LAYOUT', 'int', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection) === 1) ? 1 : 0;
}
$pbLink = '';
if ($pbLayout) {
	$pbLink = "<link rel='stylesheet' type='text/css' media='all' href='css/production-batch.css?v=" . (@filemtime(dirname(__FILE__) . '/css/production-batch.css') ?: time()) . "'>\n";
	$ui['body_class'] = trim($ui['body_class'] . ' production-batch-layout');
	$body_class = $ui['body_class'];
}
$Language = $ui['language_name'];

$FormTitle = $FieldArray['asmtitle']['FieldLabel'];
// Caption per form. Semi Production always uses its own caption; Finish Production keeps a translated caption when one exists.
if ($PRODMODE === 'SEMI' || $FormTitle === 'Assemble' || $FormTitle === '') $FormTitle = prod_title($PRODMODE);
if ($PRODMODE !== 'SEMI') $FormTitle = 'Packing';
$FormTitleH = htmlspecialchars($FormTitle, ENT_QUOTES);
$FormTitleUpper = strtoupper($FormTitle);

$cssStyleVersion = @filemtime(__DIR__ . '/css/style.css') ?: time();

// Label text for a header field (label from the access field setup, default label otherwise)
function asm_label($FieldArray, $code)
{
	return (isset($FieldArray[$code]['FieldLabel']) && $FieldArray[$code]['FieldLabel'] != '') ? $FieldArray[$code]['FieldLabel'] : $code;
}
// Mandatory star: from the access field setup, or kept for the fields this form already marked with a star
function asm_star($FieldArray, $code, $alwaysStar = false)
{
	if (!empty($FieldArray[$code]['MandatoryLabel'])) return $FieldArray[$code]['MandatoryLabel'];
	return $alwaysStar ? "<span class='style2'>*</span>&nbsp;" : '';
}
/*
 * Fields placed by the access field setup (get_fields_for_render + render_fields_grid).
 * A field hidden in the setup still posts its value(s) through $fieldHidden, so the save/validation JS keeps working.
 * Fields not yet configured for 'Production' are still shown, in a default grid, so the form works before setup.
 */
// Finished items offered for packing a semi item: those whose active recipe uses it, then the same category or item-code family (a suggestion only, never proof).
// Each option shows the packaging of its active recipe, so the configured sizes are visible.
function asm_pack_options($connection, $sf, $dateSql)
{
	$e = function ($v) use ($connection) { return mysqli_real_escape_string($connection, trim((string)$v)); };
	$d = $e(substr((string)$dateSql, 0, 10));
	$s = $e($sf);
	$fgType = prod_type_sql('f', 'items_type') . "='FINISHEDGOOD'";
	$useRecipe = function_exists('getSmodulevalue') && (int)@getSmodulevalue('PRODUCTION_RECIPE_SOURCE', 'int', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection) === 1;
	$active = "r.recipe_status=1 AND (r.recipe_validfrom IS NULL OR r.recipe_validfrom<='$d') AND (r.recipe_validto IS NULL OR r.recipe_validto>='$d')
		AND r.recipe_version=(SELECT MAX(r2.recipe_version) FROM recipe r2 WHERE r2.Item_Code=r.Item_Code AND r2.recipe_status=1 AND (r2.recipe_validfrom IS NULL OR r2.recipe_validfrom<='$d') AND (r2.recipe_validto IS NULL OR r2.recipe_validto>='$d'))
		AND (d.recipedt_fromdate IS NULL OR d.recipedt_fromdate<='$d') AND (d.recipedt_todate IS NULL OR d.recipedt_todate>='$d')";
	$lineSql = $useRecipe
		? "SELECT r.Item_Code AS fg, d.Item_Code AS code FROM recipedt d JOIN recipe r ON r.recipe_id=d.recipe_id WHERE d.recipedt_type IN ('M','F') AND $active"
		: "SELECT pk.Item_Code AS fg, pk.Item_CodePackDt AS code FROM packdt pk WHERE (pk.PackDt_FromDate IS NULL OR pk.PackDt_FromDate='0000-00-00' OR DATE(pk.PackDt_FromDate)<='$d') AND (pk.PackDt_ToDate IS NULL OR pk.PackDt_ToDate='0000-00-00' OR DATE(pk.PackDt_ToDate)>='$d')";
	$cand = array();
	$q = mysqli_query($connection, "SELECT DISTINCT f.Item_Code, f.Item_Description FROM ($lineSql) l JOIN items f ON f.Item_Code=l.fg AND $fgType WHERE l.code='$s' ORDER BY f.Item_Code");
	if (!$q) return null;
	while ($r = mysqli_fetch_row($q)) $cand[strtoupper($r[0])] = array('code' => $r[0], 'desc' => $r[1], 'kind' => 'recipe', 'pack' => array(), 'other' => '');
	// Same family: the finished-goods category that mirrors the semi item's category (SF-AF-DT -> FG-AF-DT), or the same item-code family.
	$fam = array();
	$cq = mysqli_query($connection, "SELECT IFNULL(category_code,'') FROM items WHERE Item_Code='$s'");
	$cr = $cq ? mysqli_fetch_row($cq) : null;
	if (!$cr) return null;
	if (preg_match('/^SF(-.+)$/i', trim($cr[0]), $cm)) $fam[] = "f.category_code='" . $e('FG' . $cm[1]) . "'";
	if (preg_match('/^SF-([^-]+-[^-]+)-/i', $sf, $m)) $fam[] = "f.Item_Code LIKE '" . $e('FG-' . $m[1] . '-') . "%'";
	if (count($fam)) {
		$q = mysqli_query($connection, "SELECT f.Item_Code, f.Item_Description FROM items f WHERE $fgType AND (" . implode(' OR ', $fam) . ") ORDER BY f.Item_Code LIMIT 50");
		if (!$q) return null;
		while ($r = mysqli_fetch_row($q)) if (!isset($cand[strtoupper($r[0])])) $cand[strtoupper($r[0])] = array('code' => $r[0], 'desc' => $r[1], 'kind' => 'none', 'pack' => array(), 'other' => '');
	}
	if (!count($cand)) return array();
	$in = array();
	foreach ($cand as $c) $in[] = "'" . $e($c['code']) . "'";
	$q = mysqli_query($connection, "SELECT l.fg, l.code, IFNULL(i.Item_Description,l.code), " . prod_type_sql('i', 'items_type') . " FROM ($lineSql) l LEFT JOIN items i ON i.Item_Code=l.code WHERE l.fg IN (" . implode(',', $in) . ")");
	if (!$q) return null;
	while ($r = mysqli_fetch_row($q)) {
		$k = strtoupper($r[0]);
		if (!isset($cand[$k])) continue;
		if (strcasecmp(trim($r[1]), $sf) === 0) continue;
		if ($r[3] === 'SEMIFINISHED') { if ($cand[$k]['other'] === '') $cand[$k]['other'] = $r[1]; continue; }
		$cand[$k]['pack'][] = $r[2];
		if ($cand[$k]['kind'] === 'none') $cand[$k]['kind'] = 'template';
	}
	foreach ($cand as $k => $c) if ($c['other'] !== '' && $c['kind'] !== 'recipe') $cand[$k]['kind'] = 'other';
	uasort($cand, function ($x, $y) { $o = array('recipe' => 0, 'template' => 1, 'none' => 2, 'other' => 3); return $o[$x['kind']] !== $o[$y['kind']] ? $o[$x['kind']] - $o[$y['kind']] : strcmp($x['code'], $y['code']); });
	return array_values($cand);
}

function asm_render_fields($connection, $fieldHtml, $fieldHidden, $fieldSize)
{
	$render_result = get_fields_for_render('Production', $_SESSION['accessschemaid'], $_SESSION['dbLabel'], $connection, 'mainform');
	$configured = array();
	if ($render_result) {
		while ($row = mysqli_fetch_array($render_result)) {
			$code = isset($row['fieldcode']) ? $row['fieldcode'] : $row[2];
			$configured[strtolower($code)] = (isset($row['is_hidden']) && $row['is_hidden'] == 1) ? 'hidden' : 'shown';
		}
		if (mysqli_num_rows($render_result) > 0) mysqli_data_seek($render_result, 0);
	}
	$visible = array();
	foreach ($fieldHtml as $code => $html) {
		$key = strtolower($code);
		if (isset($configured[$key]) && $configured[$key] == 'hidden') {
			if (isset($fieldHidden[$code])) echo $fieldHidden[$code];
		} else {
			$visible[$code] = $html;
		}
	}
	// Two columns on every row: main document fields on the left (col-md-8), quantities and the rest on the right (col-md-4).
	$left = array('asmjobcard', 'asmscmixer', 'asmbatchno', 'asmshift', 'asmpackoption', 'asmitem', 'asmwarehouse', 'asmproject', 'asmremark');
	$right = array('asmcurr', 'asmactualqty', 'asmtotalqty', 'asmtotalideal', 'asmyield', 'asmunit2total', 'asmdirectcost', 'asmcolor', 'asmcostcent', 'asmtotalqtyextra');
	$l = array();
	$refDate = '';
	foreach (array('asmref', 'asmdate') as $code) if (isset($visible[$code])) { $refDate .= "<div class='col-md-6 render-field-col field-col'><div class='field-row'>" . $visible[$code] . "</div></div>"; unset($visible[$code]); }
	// Reference and Date share the first left cell (col-md-8), split in two halves by a full-width inner row.
	if ($refDate !== '') $l[] = "<div class='row col-md-12'>" . $refDate . "</div>";

	foreach ($left as $code) if (isset($visible[$code])) { $l[] = "<div class='field-row'>" . $visible[$code] . "</div>"; unset($visible[$code]); }
	$r = array();
	foreach ($right as $code) if (isset($visible[$code])) { $r[] = $visible[$code]; unset($visible[$code]); }
	foreach ($visible as $code => $html) $r[] = $html;
	echo "<div class='asm-header-grid'>";
	$n = max(count($l), count($r));
	for ($i = 0; $i < $n; $i++) {
		echo "<div class='row render-row'>";
		echo "<div class='col-md-8 render-field-col field-col'>" . (isset($l[$i]) ? $l[$i] : '') . "</div>";
		echo "<div class='col-md-4 render-field-col field-col'>" . (isset($r[$i]) ? "<div class='field-row'>" . $r[$i] . "</div>" : '') . "</div>";
		echo "</div>";
	}
	echo "</div>";
}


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

$ledgerdesign = getSmodulevalue('INPUT_BORDER', 'int', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

if ($ledgerdesign == 0) {
    // Use clean design classes
    $inputClass = "inputBox-clean";
    $selectClass = "select-clean";
    $textareaClass = "textarea-clean";
    $formRowClass = "form-row-clean";
} else {
    // Use original design classes
    $inputClass = "inputBox";
    $selectClass = "form-control form-control-sm inputBox";
    $textareaClass = "form-control form-control-sm inputBox";
    $formRowClass = "form-row";
}

//Read From Module Table
/*
$querymodule = " Select ifNull(Module_Project,0) As Module_Project, ifNull(Module_Costcenter,0) As Module_CostCenter, " .
	" ifNull(Module_RestrictProjCost,0) As Module_RestrictProjCost, ifNull(Module_RestrictCost,0) As Module_RestrictCost, " .
	" ifNull(Module_SerialNo,0) As Module_SerialNo, ifNull(Module_PostToJournal,0) As Module_PostToJournal, " .
	" ifNull(Module_ProjectDt,0) As Module_ProjectDt, ifNull(Module_CostCenterDt,0) As Module_CostCenterDt, " .
	" ifNull(Module_DoubleUnit,0) As Module_DoubleUnit, ifNull(Module_ExpireDate,0) As Module_ExpireDate, " .
	" ifNull(Module_ReferenceByCostcenter,0) As Module_ReferenceByCostcenter, ifNull(Module_ReferenceByProject,0) As Module_ReferenceByProject, " .
	" ifNull(Module_Pack,0) As Module_Pack, ifNull(Module_DirectStockPD,0) As Module_DirectStockPD " .
	" ,ifNull(Module_Heatno,0) As Module_Heatno,ifNull(Module_Sorderproduction,0) As Module_Sorderproduction " .
	" From Module ";
$resultmodule = mysqli_query($connection, $querymodule) or die(mysqli_error($connection));
while ($rowmodule = mysqli_fetch_array($resultmodule)) {
	extract($rowmodule);
}*/
$Module_Project = getCompanyConditionsvalue('Module_Project', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_Costcenter = getCompanyConditionsvalue('Module_Costcenter', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_RestrictProjCost = getCompanyConditionsvalue('Module_RestrictProjCost', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_RestrictCost = getCompanyConditionsvalue('Module_RestrictCost', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_SerialNo = getCompanyConditionsvalue('Module_SerialNo', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_PostToJournal = getCompanyConditionsvalue('Module_PostToJournal', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ProjectDt = getCompanyConditionsvalue('Module_ProjectDt', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_CostCenterDt = getCompanyConditionsvalue('Module_CostCenterDt', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_DoubleUnit = getCompanyConditionsvalue('Module_DoubleUnit', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ExpireDate = getCompanyConditionsvalue('Module_ExpireDate', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ReferenceByCostcenter = getCompanyConditionsvalue('Module_ReferenceByCostcenter', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ReferenceByProject = getCompanyConditionsvalue('Module_ReferenceByProject', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_Pack = getCompanyConditionsvalue('Module_Pack', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_DirectStockPD = getCompanyConditionsvalue('Module_DirectStockPD', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_Heatno = getCompanyConditionsvalue('Module_Heatno', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_Sorderproduction = getCompanyConditionsvalue('Module_Sorderproduction', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_BiscuitPacking = getCompanyConditionsvalue('Module_BiscuitPacking', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$bpShowUnit2 = 0;

//Read From ProductionSetup Table
$queryProductionSetup = " Select ifNull(DisableIdeal,0) As DisableIdeal, Currency_code As SetupDftCurrency, Warehouse_code As SetupDftWareHouse, " .
	" ifNull(ShowCostCentLayout,0) As ShowCostCentLayout, ifNull(Actual_Zero,0) As Actual_Zero, ifNull(Production_extraInfo,0) As Production_extraInfo " .
	" ,ifNull(ShowStage,0) As ShowStage, ifNull(ShowAdditions,0) As ShowAdditions, ifnull(showNonStockItem,0) as showNonStockItem, ifnull(ShowProjectLayout,0) as ShowProjectLayout " .
	" From ProductionSetup";
$resultProductionSetup = mysqli_query($connection, $queryProductionSetup) or die(mysqli_error($connection));
while ($rowProductionSetup = mysqli_fetch_array($resultProductionSetup)) {
	extract($rowProductionSetup);
}
$querySalesSetup = "Select ifnull(SubItem_Production,0) as SubItem_Production,ifnull(show_discountAmount,0) as show_discountAmount From SorderSetup";
$resultSalesSetup = mysqli_query($connection, $querySalesSetup) or die(mysqli_error($connection));
while ($rowSalesSetup = mysqli_fetch_array($resultSalesSetup)) {
    extract($rowSalesSetup);
}


$querydflwh = "select default_warehouse_code as defaultwarehouse from " . $_SESSION['dbLabel'] . ".loginstk where user_account='" . $_SESSION['useraccount'] . "' and default_warehouse_code != '' ";
$resultdflwh = mysqli_query($connection, $querydflwh) or die(mysqli_error($connection));
while ($rows = mysqli_fetch_array($resultdflwh)) {
	extract($rows);
}

$querycurrency = "select Currency_code from currency order by currency_code";
$resultcurrency = mysqli_query($connection, $querycurrency) or die(mysqli_error($connection));


$actionmode = $_POST["actionmode"];
if ($actionmode == "") {
	$actionmode = $_GET["actionmode"];
}
$mainaction = $_POST["mainaction"];
if ($mainaction == "") {
	$mainaction = $_GET["mainaction"];
}


if (empty($mainaction))
	$mainaction = 'insert';

$message = $message; // preg_replace("'"," ",$message);


if ($txtPrdId != '') {
	$queryUnselected = "select GROUP_CONCAT(ProductionDt_id) from temp_productiondt where Production_ID = $txtPrdId and ifnull(ProductionDt_Checked,1) = 0 group by Production_ID";
	$resUnselected = mysqli_query($connection, $queryUnselected);
	$rowUnselected = mysqli_fetch_row($resUnselected);
	if ($rowUnselected[0] != '') $UnSelectedRows = $rowUnselected[0];
}

print <<<HERE
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset={$_SESSION['encodingmode']}" />
<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Same stylesheet set as Form_Delivery.php. css-v2/style.css and the Bootstrap CDN link are dropped:
     css-v2 is emptied app-wide, and Bootstrap / Font Awesome come from the Datacom.php / Menubar.php includes below. -->
<link type="text/css" href="js/calendar/jquery.datepick.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link type="text/css" href="js/grid/scripts/jquery-ui.css" rel="stylesheet">
<link rel="stylesheet" type="text/css" media="all" href="js/grid/UI_DataGrid_V1.css">

<!-- ERP CSS last so ERP styling can override vendor defaults -->
<link rel="stylesheet" type="text/css" media="all" href="r-main-css.css">
<link rel="stylesheet" type="text/css" media="all" href="css/style.css?v=$cssStyleVersion">

<!-- Scripts: unchanged, same order as before -->
<script src="//code.jquery.com/jquery-1.10.2.js"></script>
<script type="text/javascript" src="js/grid/UI_DataGrid.js"></script>
<script type="text/javascript" src="js/grid/jquery-1.9.1.js"></script>
<script type="text/javascript" src="js/EnableEnterAsTab.js"></script>
<script type="text/javascript" src="js/calendar/jquery.datepick.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script type="text/javascript" src="js/grid/scripts/jquery-ui.min.js"></script>

<script type="text/javascript" language="javascript">
	$(document).ready(function() { 
		
		$(document).on('focus', '.date', function() {
			$('.date').datepick({showTrigger: '#calImg'});
		});
		
		$(document).on('focusin', '.table-focus-g1', function() {
			AutoSaveRecordGrid(this.id,'SelectedRec','ModRec_G1','imgSubmit');
			selRecordColor(this,'SelectedRec','SelectedRecColor');
		});
		
		//Set Scroll Positions on Page Load
		scrollToPage();
		
		$(window).scroll(function(){
			scrollPage();
		});
		
		//Set Cursor Position After Page Reload
		var NextElement = readCookie('ass-nextcell');
		MoveNextRecord(NextElement);
		eraseCookie('ass-nextcell');
		
		
		
	});
	
	
</script>

<script type="text/javascript" language="javascript">


function checkduplicate(PItem) {


x = document.production;
	
		var xmlhttp = getXMLHttpRequest();	
		var SaId  = x.txtPrdId.value;
		
		xmlhttp.onreadystatechange=function()
		{
			if (xmlhttp.readyState==4 && xmlhttp.status==200)
			{
				var data = xmlhttp.responseText;
					 
					if(data==1)
						alert('Duplicate Item');
				
			}
		}
	    
		xmlhttp.open("GET","Form_Assemble_Actions.php?mode=checkduplicate&PItem="+PItem+"&SSaId="+SaId);
		xmlhttp.send();


}
 
function showlistHeatNo(PIndex) {
	XPos = (screen.availHeight - 550) / 2;
	YPos = (screen.availWidth - 850) / 2;
	
	var vHeatNoCode = encodeURIComponent(document.getElementById('productiondt_heatno['+PIndex+']').value);
	
	window.open('List_HeatNo.php?frm=8&index='+PIndex+'&PHeatNoCode='+vHeatNoCode,'List_HeatNo','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=no,left='+YPos+',top='+XPos);
}
function ShowSlidingDiv(PDivID) {

	$(PDivID).slideToggle();
}


function CheckFields(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate){
  
    x = document.production;
	
	var PrdDate     = x.txtDate.value;
	var PrdItemCode = x.txtItemCodeFG.value;
	var PrdWhCode   = x.txtWhCode.value;
	var PrdCurr     = x.txtCurr.value;
	var PrdProject  = x.txtProjectCode.value;
	var PrdCostCenter  = x.txtCostCentCode.value;
	var PrdQty         = x.txtPrdQty.value;
	var ItemWithSerial = x.txtItemWithSerialNo.value;
	
	var PrdExpireDate = x.txtPrdExpireDate.value;
	var PrdBatchNo    = x.txtPrdBatchNo.value;
	
	if (PrdQty == '') PrdQty = 0;
	if (ItemWithSerial == '') ItemWithSerial = 0;
	
	var vmode  = x.mainaction.value;
	var vmode1 = x.actionmode.value;
	
	if (PrdDate=='' )
	{
		alert("Date Column is mandatory!");
		x.txtDate.focus();
		return 0;
	}
	else if (PrdItemCode=='' )
	{
		alert("Item Column is mandatory!");
		x.txtItemCodeFG.focus();
		return 0;
	}
	else if (PrdWhCode=='' )
	{
		alert("Warehouse Column is mandatory!");
		x.txtWhCode.focus();
		return 0;
	}
	else if (PrdCurr=='' )
	{
		alert("Currency Column is mandatory!");
		x.txtCurr.focus();
		return 0;
	}
	else if (PrdProject=='' && ModuleRestProj==1 && ModuleProj==1)
	{
		alert("Project is mandatory!");
		x.txtProjectCode.focus();
		return 0;
	}
	else if (PrdCostCenter=='' && ModuleRestCost==1 && ModuleCost==1 && document.getElementById('txtCostCentCode').type == 'text')
	{
		alert("CostCenter is mandatory!");
		x.txtCostCentCode.focus();
		return 0;
	}
	else if (PrdQty == 0 && ItemWithSerial == 0){
		alert('Item Actual Quantity is mandatory! ');
		x.txtPrdQty.focus();
		return 0;
	}
	else if (PrdQty*1 != PrdQty/1 || PrdQty < 0) {
		alert('Quantity should be a NUMERIC and POSITIVE value! ');
		x.txtPrdQty.focus();
		return 0;
	}
	else if (ItemExpire == 1 && ModuleExpireDate==1 && PrdExpireDate == '' ) {
		alert('Item Expire Date is mandatory.');
		x.txtPrdExpireDate.focus();
		return 0;
	}
	else if (ItemExpire == 1 && ModuleExpireDate==1 && PrdBatchNo == '' ) {
		alert('Item Batch No is mandatory.');
		x.txtPrdBatchNo.focus();
		return 0;
	}
	
			
	
	else
	return 1 ;	
}


function CheckFieldsDt(PIndex,ItemExpire,ModuleExpireDate,ItemWithSerial,ModuleSerialNo){
  
    x = document.production;
	
	var PrdDtItem 	   = document.getElementById('itemcode['+PIndex+']').value;
	var PrdDtWarehouse = document.getElementById('warehousecode['+PIndex+']').value;
	var PrdDtQty       = document.getElementById('prddtquantity['+PIndex+']').value;
	var PrdDtPrice     = 0;
	if(document.getElementById('costprice['+PIndex+']'))
		PrdDtPrice = document.getElementById('costprice['+PIndex+']').value;
	
	var PrdDtExpireDate = document.getElementById('expiredate['+PIndex+']').value;
	var PrdDtBatchNo    = document.getElementById('batchno['+PIndex+']').value;
	
	
	var vmode = x.actionmode.value;
	
	if (PrdDtPrice == '')   PrdDtPrice = 0;
	if (PrdDtQty == '')     PrdDtQty = 0;
	
	PrdDtQty     = parseFloat(PrdDtQty);	
	
	
	if (PrdDtItem=='')
	{
		alert("Item is mandatory!");
		document.getElementById('itemcode['+PIndex+']').focus();
		return 0;
	}	
	else if (PrdDtWarehouse=='')
	{
		alert("Warehouse is mandatory!");
		document.getElementById('warehousecode['+PIndex+']').focus();
		return 0;
	}
	/*else if (PrdDtQty*1 != PrdDtQty/1 || PrdDtQty <= 0  ) {
		alert('Quantity ('+PrdDtQty+') should be NUMERIC and POSITIVE and GREATER Than Zero. ');
		document.getElementById('prddtquantity['+PIndex+']').focus();
		return 0;
	}*/
	else if (PrdDtQty == 0  ) {
		alert('Item Quantity is mandatory. ');
		document.getElementById('prddtquantity['+PIndex+']').focus();
		return 0;
	}
	else if ((PrdDtPrice*1 != PrdDtPrice/1 || PrdDtPrice < 0) ) {
		alert('Cost Price should be a NUMERIC and POSITIVE value');
		document.getElementById('costprice['+PIndex+']').focus();
		return 0;
	}
	else if (ItemExpire == 1 && ModuleExpireDate==1 && PrdDtExpireDate == '' ) {
		alert('Item Expire Date is mandatory.');
		document.getElementById('expiredate['+PIndex+']').focus();
		return 0;
	}
	else if (ItemExpire == 1 && ModuleExpireDate==1 && PrdDtBatchNo == '' ) {
		alert('Item Batch No is mandatory.');
		document.getElementById('batchno['+PIndex+']').focus();
		return 0;
	}
	
		
	
	else
	return 1 ;	
}


function ClearPage(){
	if (confirm ( "Are you sure you want to Clear Page?"))
	{
		ClearForm('All');
		x = document.production;
		x.mainaction.value='insert';
		x.actionmode.value='';
		x.action=x.getAttribute('data-home');
		x.submit();
	}	
}

function ClearPage1(){
	x = document.production;
	var msg = x.message.value;
	
	ClearForm('All');
	
	x.mainaction.value='insert';
	x.actionmode.value='';
	x.message.value=msg;
	x.action=x.getAttribute('data-home');
	x.submit();
}


function CancelRecord(){
	var x = document.production;
	var vmode   = x.mainaction.value;
	var vmode1  = x.actionmode.value;
	var PrdId   = x.txtPrdId.value;
		
	if (confirm ( "Are you sure you want to Delete current pending production permenantly?"))
	{
		x.action="Form_Assemble_Actions.php?mode=cancel&mainmode=&SPrdId="+PrdId;
		x.submit();
	}
    
}

function CheckExtraInfo(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate){
	var x = document.production;
	var PrdId  = x.txtPrdId.value;
	var vMainMode = x.mainaction.value;
	var xmlhttp = getXMLHttpRequest();	
	
	if(xmlhttp) {
		
		xmlhttp.onreadystatechange=function()
		{
			if (xmlhttp.readyState==4)
			{
				if (xmlhttp.status!=200) {
					alert('Unable to check production details before saving. Please try again.');
					return;
				}
				var data;
				try { data = $.parseJSON(xmlhttp.responseText); }
				catch (e) {
					alert('Unable to read the production details check. Please try again.');
					return;
				}
				if (!data || !data[0] || typeof data[0].message === 'undefined') {
					alert('The production details check returned an invalid response. Please try again.');
					return;
				}
				
				var msg = data[0].message;
				
				if (msg != "") {
				alert(decodeURIComponent(msg));
				AddInfo(PrdId);
				} else {	
					PostChanges(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate) 
					
				}
			}
		}
		
		xmlhttp.open("GET","Form_Assemble_Actions.php?mode=CheckExtraInfo&SPrdId="+PrdId);
		xmlhttp.send();
		
	} else alert('Unable to start the production details check. Please try again.');
}
function PostChanges(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate) {
	var x = document.production;
	var PrdId  = x.txtPrdId.value;
	var vMainMode = x.mainaction.value;
	
	var result = CheckFields(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate);
	var CountSelectRec = CheckIfSelected();
	
	if (x.txtPrdCountDetail.value == 0 || x.txtPrdCountDetail.value == '') {
		alert('Save not allowed. Please add at least one item.');
	}
	
	else if (CountSelectRec == 0) {
		alert('Save not allowed. Please select at least one item.');
	}

	else
	{
		if (result == 1) {
			if (confirm ( "Are you sure you want to Save current production?"))
			{
				//Save Grid Before Posting	
				var vModRec  = document.getElementById('ModRec_G1').value;
				if (vModRec != "") {
					var Obj = document.getElementById('CurRec'+vModRec);
					Obj.style.backgroundColor='#F13A3A';
					alert("Please Submit changes before.");
					
				} else {
					if (document.getElementById('btnPost'))
						x.btnPost.disabled = true;
					if (document.getElementById('btnCancel'))
						x.btnCancel.disabled = true;	
					if (document.getElementById('btnClear'))
						x.btnClear.disabled = true;
					if (document.getElementById('btnAddItem'))
						x.btnAddItem.disabled = true;
					if (document.getElementById('btnAddSerial'))
						x.btnAddSerial.disabled = true;		
					
						
					x.actionmode.value='post';
					x.action="Form_Assemble_Actions.php?mode=post&mainmode="+vMainMode+"&SPrdId="+PrdId;
					x.submit();
				}	
			}
		}	
	}
}
	
function DeletePrdDt(PrdDtId, ItemPackCode, ItemCode) {
	x = document.production;
	var PrdId  = x.txtPrdId.value;
	var vMainMode = x.mainaction.value;
	var vDelMsg = '';
	
	
	if (ItemPackCode != '')
	   vDelMsg = "Are you sure you want to Delete Pack Item "+ItemPackCode+" ?";
	else  
	   vDelMsg = "Are you sure you want to Delete Item "+ItemCode+" ?";
	   
	if (confirm ( vDelMsg ))
	{
		x.action="Form_Assemble_Actions.php?mode=deletedt&mainmode="+vMainMode+"&SPrdId="+PrdId+"&SPrdDtId="+PrdDtId;
		x.submit();
	}

}



function AddSerial() {
	x = document.production;
	var PrdId = x.txtPrdId.value;
	
	
	XPos = (screen.availHeight - 450) / 2;
	YPos = (screen.availWidth - 550) / 2;
    win = window.open('Form_AssembleSerialNo.php?SRPrdId='+PrdId, 'Form_AssembleSerialNo', 'titlebar=no,toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=no,directories=no, width=550,height=450,left='+YPos+',top='+XPos);
	//win.creator = self;
	//win.focus();		
	
}



//All= All form; D= Detail Part
function ClearForm(Option){
    x = document.production;
	var vmode = x.actionmode.value;
	
	if (Option == 'All') {
		
		x.txtPrdId.value='';
		x.txtRef.value='';
		x.txtDate.value='';
		x.txtJvRef.value='';
		x.txtJvFolio.value='';
		x.txtPrdExpireDate.value='';
		x.txtPrdBatchNo.value='';
		x.txtItemCodeFG.value='';
		x.txtItemDescFG.value='';
		x.txtWhCode.value='';
		x.txtWhDesc.value='';
		x.txtRemark.value='';
		x.txtPrdBatchNo.value='';
		x.txtCurr.value='';
		x.txtProjectCode.value='';
		x.txtCostCentCode.value='';
		if(x.txtClientCode){
			x.txtClientCode.value='';
		}
		x.txtPrdQty.value='';
		if(x.txtPrdQtyIdeal)
			x.txtPrdQtyIdeal.value='';
		
		x.txtPrdTotal.value='';
		x.txtPrdTotalIdeal.value='';
		x.txtPrdCostPerUnit.value='';
		x.txtPrdCostPerUnitIdeal.value='';
		
		x.txtqtyill.value='';
		
		x.message.value='';
		x.txtPrdCountDetail.value='';
		
		x.actionmode.value = '';
		x.mainaction.value = '';
	} 
}

function AddItems(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate) {
	x = document.production;
	var result = CheckFields(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate);

	var vPrdId         = x.txtPrdId.value;
	var vPrdDate       = x.txtDate.value;
	var vPrdExpireDate = x.txtPrdExpireDate.value;
	var vPrdBatchNo    = x.txtPrdBatchNo.value;
	var vPrdItemCode   = x.txtItemCodeFG.value;
	var vPrdWhCode     = x.txtWhCode.value;
	var vPrdRemark     = x.txtRemark.value;
	var vPrdCurr       = x.txtCurr.value;
	var vPrdProjectCode  = x.txtProjectCode.value;
	var vPrdCostCentCode = x.txtCostCentCode.value;
	var vPrdQty          = x.txtPrdQty.value;
	var vPrdQtyIdeal          = x.txtPrdQtyIdeal.value;
		
	
	var vMainMode = x.mainaction.value;
	
	vPrdRemark = vPrdRemark.replace('&','%26');
	vPrdWhCode = vPrdWhCode.replace('&','%26');
	
	vPrdRemark = vPrdRemark.replace('#','%23');
	vPrdWhCode = vPrdWhCode.replace('#','%23');
	
	if (result == 1) {
		win = window.open('Form_AssembleDetail.php?mainaction='+vMainMode+'&actionmode=&PPrdId='+vPrdId+'&PPrdDate='+vPrdDate+'&PPrdExpireDate='+vPrdExpireDate+
		                  '&PPrdItemCode='+vPrdItemCode+'&PPrdWhCode='+vPrdWhCode+'&PPrdCurr='+vPrdCurr+'&PPrdProjectCode='+vPrdProjectCode+'&PPrdCostCentCode='+vPrdCostCentCode+
						  '&PPrdQty='+vPrdQty+'&PPrdQtyIdeal='+vPrdQtyIdeal+'&PPrdBatchNo='+vPrdBatchNo+'&PPrdRemark='+vPrdRemark	, 
						  'Form_AssembleDetail', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=yes,width=720,height=340,top=100');		
		win.creator = self;
		win.focus();		
	}	
	
    
}

function LoadPreprod() {
	x = document.production;
	
	var vPrdId    = x.txtPrdId.value;
	var vMainMode = x.mainaction.value;
	
	win = window.open('Form_Assemble_LoadPreprod.php?prodmode='+x.getAttribute('data-prodmode'), 'Form_Assemble_LoadPreprod', 
					  'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=no,width=1400,height=580,top=100,left=10');
	win.creator = self;
	win.focus();		
	
}

function asmOpenJobCard() {
	if (document.production.txtPrdId.value) return;
	window.open('Form_DailyJobCard_LoadDailyJobs.php?mode=production&prodmode=' + document.production.getAttribute('data-prodmode'), 'AssembleJobCard',
		'width=1100,height=700,scrollbars=yes,resizable=yes');
}
var asmHeaderEdited = false;
document.addEventListener('change', function(event) {
	if (event.isTrusted && event.target && event.target.form === document.production &&
		event.target.type !== 'hidden') asmHeaderEdited = true;
});
function asmOpenSemiBatch() {
	var x = document.production;
	var q = x.txtPrdBatchNo ? x.txtPrdBatchNo.value.trim() : '';
	window.open(proddivUrl('Form_DailyJobCard_LoadDailyJobs.php?mode=semibatch' + (q !== '' && q !== x.semibatch_no.value ? '&q=' + encodeURIComponent(q) : '')), 'AssembleSemiBatch', 'width=1100,height=700,scrollbars=yes,resizable=yes');
}
function asmPickPackOption(sel) {
	var x = document.production, o = sel.options[sel.selectedIndex];
	if (!o || o.value === '') return;
	x.txtItemCodeFG.value = o.value;
	x.txtItemDescFG.value = o.getAttribute('data-desc') || '';
	if (typeof GetItemProjCostCent === 'function') GetItemProjCostCent('txtItemCodeFG', o.value, -1);
	ASMPK.seen = o.value.toUpperCase();
	x.semibatch_namecheck.value = '';
	asmPackChanged(true);
}
/* Packing of a semi batch without a Load step. New document: the batch shows its semi line, choosing the finished item creates the document
   with its packaging lines. Saved draft: a new batch, finished item or quantity replaces the generated lines; lines edited by hand are
   replaced only after the user confirms it. The server decides every quantity; nothing is guessed here. */
var ASMPK = {key: '', seen: '', ticks: 0, busy: false, pending: false};
function asmPackOn() { var x = document.production; return x && x.getAttribute('data-packflow') === '1'; }
/* The values a request was made for. An answer counts only while the screen still shows them; a change made while a request runs
   is asked again as soon as that request ends, and nothing is submitted for values that are no longer on the screen. */
function asmPackKey() {
	var x = document.production;
	return [x.txtPrdBatchNo ? x.txtPrdBatchNo.value.trim() : '', x.semibatch_no.value.trim(), (x.txtItemCodeFG.value || '').trim().toUpperCase(),
		(x.txtPrdQty ? x.txtPrdQty.value.trim() : ''), x.elements['semibatch_sfqty'].value.trim(), x.semibatch_namecheck.value].join('|');
}
function asmPackAsk(cb) {
	if (ASMPK.busy) { ASMPK.pending = true; return; }
	ASMPK.busy = true;
	ASMPK.pending = false;
	var x = document.production, r = new XMLHttpRequest(), key = asmPackKey();
	function done(j) {
		ASMPK.busy = false;
		if (ASMPK.pending || key !== asmPackKey()) { ASMPK.pending = false; asmPackChanged(true); return; }
		cb(j, key);
	}
	r.open('POST', 'Form_Assemble_Actions.php?mode=packplan', true);
	r.onload = function () { var j = null; try { j = JSON.parse(r.responseText); } catch (e) {} done(j || {ok: false, error: 'Unexpected answer from the server (' + r.status + ').'}); };
	r.onerror = function () { done({ok: false, error: 'Connection interrupted. Nothing was changed.'}); };
	r.send(new FormData(x));
}
function asmPackNote(t, field) {
	var n = document.getElementById('asmPackNote');
	if (n) { n.textContent = t || ''; n.style.display = t ? '' : 'none'; }
	['txtPrdQty', 'asmPackOption', 'txtItemCodeFG'].forEach(function (id) { var e = document.getElementById(id); if (e) e.style.outline = (id === field ? '2px solid #C86045' : ''); });
}
function asmPackEsc(v) { return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
function asmPackChanged(now) {
	if (!asmPackOn()) return;
	var x = document.production;
	if (x.getAttribute('data-loading') === '1') return;
	if (x.txtPrdId.value) { asmRepack(); return; }
	asmPackOpen();
}
/* The single finished item of the batch's family is chosen by itself; with several the user chooses. */
function asmPackAutoFg() {
	var x = document.production, sel = document.getElementById('asmPackOption'), on = [];
	if (!sel || (x.txtItemCodeFG.value || '').trim() !== '') return false;
	for (var i = 0; i < sel.options.length; i++) if (sel.options[i].value !== '' && !sel.options[i].disabled) on.push(i);
	if (on.length !== 1) return false;
	sel.selectedIndex = on[0];
	x.txtItemCodeFG.value = sel.options[on[0]].value;
	x.txtItemDescFG.value = sel.options[on[0]].getAttribute('data-desc') || '';
	ASMPK.seen = x.txtItemCodeFG.value.toUpperCase();
	return true;
}
/* New document: opens as soon as the batch is chosen, with the semi line (Job Card quantity, checked against what is left) in the material grid. */
function asmPackOpen() {
	var x = document.production;
	asmPackAutoFg();
	asmPackAsk(function (j, key) {
		if (!j.ok) { asmPackNote(j.error); return; }
		if (j.need === 'name') {
			if (confirm(j.error.replace(/ Check the finished item.*$/, '') + '\\n\\nPack the batch as ' + x.txtItemCodeFG.value + ' anyway?')) { x.semibatch_namecheck.value = '1'; asmPackOpen(); }
			else asmPackNote(j.error, 'asmPackOption');
			return;
		}
		if (j.sf && !(j.jcqty > 0) && x.elements['semibatch_sfqty'].value === '') {
			var left = (j.left || []).reduce(function (t, l) { return t + l.qty; }, 0);
			var v = prompt('Semi batch ' + x.semibatch_no.value + ' has no Job Card quantity.\\n\\nQuantity of ' + j.sf + ' to consume' + (j.unit ? ' (' + j.unit + ')' : '') + ', ' + left + ' left:', '');
			if (v === null || v.trim() === '') { asmPackNote('Enter the quantity of ' + j.sf + ' to consume to open the document.'); return; }
			x.elements['semibatch_sfqty'].value = v.trim();
			asmPackOpen();
			return;
		}
		if (j.need !== '' && j.need !== 'fg' && j.need !== 'qty' && j.need !== 'sfqty') { asmPackNote(j.error, 'asmPackOption'); return; }
		if (j.need === 'sfqty' && x.elements['semibatch_sfqty'].value !== '') { asmPackNote(j.error); return; }
		if (key !== asmPackKey()) { asmPackChanged(true); return; }
		asmPackNote('');
		x.setAttribute('data-loading', '1');
		x.action = 'Form_Assemble_Actions.php?mode=loadmaterials&mainmode=' + encodeURIComponent(x.mainaction.value) + '&SPrdId=&loadAllMaterial=0';
		HTMLFormElement.prototype.submit.call(x);
	});
}
function asmRepackRevert(msg) { if (msg) alert(msg); location.href = location.href.replace(/#.*$/, ''); }
function asmRepack() {
	var x = document.production;
	if (x.getAttribute('data-loading') === '1') return;
	x.semibatch_no.value = x.txtPrdBatchNo.value.trim();
	asmPackAsk(function (j, key) {
		if (!j.ok) return asmRepackRevert(j.error);
		if (j.need === 'name') {
			if (!confirm(j.error.replace(/ Check the finished item.*$/, '') + '\\n\\nPack the batch as ' + x.txtItemCodeFG.value + ' anyway?')) return asmRepackRevert('');
			x.semibatch_namecheck.value = '1';
			return asmRepack();
		}
		if (j.need === 'sfqty') {
			var v = prompt(j.error + '\\n\\nQuantity of ' + j.sf + (j.unit ? ' (' + j.unit + ')' : '') + ':', '');
			if (v === null || v.trim() === '') return asmRepackRevert('');
			x.elements['semibatch_sfqty'].value = v.trim();
			return asmRepack();
		}
		if (j.need === 'fg') { asmPackNote('Select the finished item / packaging option.', 'asmPackOption'); return; }
		if (j.need === 'qty') { asmPackNote('Enter the number of finished containers.', 'txtPrdQty'); return; }
		if (j.need !== '') return asmRepackRevert(j.error || 'Select the semi batch and the finished item. Nothing was changed.');
		if (key !== asmPackKey()) { asmRepack(); return; }
		x.semibatch_discard.value = '';
		if (j.discard && j.discard.length) {
			if (!confirm('These lines were changed by hand and will be replaced:\\n\\n' + j.discard.join('\\n') + '\\n\\nReplace them?')) return asmRepackRevert('');
			x.semibatch_discard.value = '1';
		}
		if (key !== asmPackKey()) { x.semibatch_discard.value = ''; asmRepack(); return; }
		asmPackNote('');
		x.elements['semibatch_sfqty'].value = j.sfqty;
		x.setAttribute('data-loading', '1');
		x.action = 'Form_Assemble_Actions.php?mode=loadmaterials&mainmode=' + encodeURIComponent(x.mainaction.value) + '&SPrdId=' + encodeURIComponent(x.txtPrdId.value) + '&loadAllMaterial=0&repack=1';
		HTMLFormElement.prototype.submit.call(x);
	});
}
document.addEventListener('DOMContentLoaded', function () {
	if (!asmPackOn()) return;
	var x = document.production;
	if (x.txtPrdQty) x.txtPrdQty.addEventListener('change', function () { asmPackChanged(true); });
	if (typeof CalculateQty === 'function') { var calc = CalculateQty; CalculateQty = function () { if (asmPackOn() && x.txtPrdId.value) asmRepack(); else calc(); }; }
	ASMPK.seen = (x.txtItemCodeFG.value || '').trim().toUpperCase();
	/* The item lookup windows fill the item code without a change event: a new code that stays the same for a moment counts as chosen. */
	setInterval(function () {
		var v = (x.txtItemCodeFG.value || '').trim().toUpperCase();
		if (v === ASMPK.seen) { ASMPK.key = ''; return; }
		if (v !== ASMPK.key) { ASMPK.key = v; ASMPK.ticks = 0; return; }
		if (++ASMPK.ticks < 2 || document.activeElement === x.txtItemCodeFG) return;
		ASMPK.seen = v;
		ASMPK.key = '';
		var sel = document.getElementById('asmPackOption');
		if (sel) sel.value = '';
		if (sel) for (var i = 0; i < sel.options.length; i++) if (sel.options[i].value.toUpperCase() === v) sel.selectedIndex = i;
		x.semibatch_namecheck.value = '';
		asmPackChanged(true);
	}, 400);
	if (!x.txtPrdId.value) { if (!/[?&]semibatch_retry=/.test(location.search)) asmPackOpen(); else asmPackNote(x.getAttribute('data-msg') || ''); }
	else if ((x.txtItemCodeFG.value || '').trim() === '' && asmPackAutoFg()) asmRepack();
	else if ((x.txtItemCodeFG.value || '').trim() === '') asmPackNote('Select the finished item / packaging option.', 'asmPackOption');
});
function asmSelectSemiBatch(fg, batch) {
	var x = document.production;
	if (x.txtPrdId.value) {
		if (x.txtPrdBatchNo.value.trim() === batch) return true;
		x.txtPrdBatchNo.value = batch;
		x.semibatch_no.value = batch;
		if (x.elements['semibatch_sfqty']) x.elements['semibatch_sfqty'].value = '';
		asmRepack();
		return true;
	}
	// A batch without a linked finished item is opened with the item left blank (never the text "null"): the user picks it.
	if (fg === null || fg === undefined || fg === 'null' || fg === 'undefined') fg = '';
	location.href = proddivUrl(document.production.getAttribute('data-home') + '?semibatch_no=' + encodeURIComponent(batch) + (fg !== '' ? '&semibatch_item=' + encodeURIComponent(fg) : ''));
	return true;
}
function asmSelectJobCard(id) {
	if (document.production.txtPrdId.value) return false;
	if (asmHeaderEdited && !confirm('Discard unsaved production header changes?')) return false;
	location.href = proddivUrl(document.production.getAttribute('data-home') + '?productionjobcard_id=' + encodeURIComponent(id) + '&load_jobcard=1');
	return true;
}

function LoadMaterials(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate,Module_Sorderproduction, loadAllMaterial) {
	x = document.production;
	if (x.getAttribute('data-loading') === '1') return 0;
	var fromJobCard = x.elements['productionjobcard_id'] && parseInt(x.elements['productionjobcard_id'].value, 10) > 0;
	var result = fromJobCard ? 1 : CheckFields(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost, ItemExpire, ModuleExpireDate);

	var vPrdId    = x.txtPrdId.value;
	var vMainMode = x.mainaction.value;
	var chooseClient=1;
	if(!fromJobCard && Module_Sorderproduction==1){
		if(document.getElementById("txtClientCode").value==''){
		if(confirm('Choose a Client!')){
			chooseClient=0;
			return 0;
		}
		else chooseClient=1;
		}
	}
	if (result == 1 && chooseClient==1) {
		x.action="Form_Assemble_Actions.php?mode=loadmaterials&mainmode="+vMainMode+"&SPrdId="+vPrdId+"&loadAllMaterial="+loadAllMaterial;
		// Use the existing ERP submit/redirect path. The earlier fetch assumed a specific
		// redirect format and incorrectly reported successful loader responses as errors.
		x.setAttribute('data-loading', '1');
		HTMLFormElement.prototype.submit.call(x);
		return true;
	}
	return false;
}


function DeleteRecordGrid(filepath,formname,transid,PrdDtId,index,dftorderby,orderby,morelines,startrange,perpage,direction) {
	x = document.production;
	var vPrdId    = x.txtPrdId.value;
	var vPrdCurr  = x.txtCurr.value;
	var vPrdDate  = x.txtDate.value;
	var vMainMode = x.mainaction.value;
	var vDelMsg = 'Are you sure you want to delete this record?';

	
	if (confirm ( vDelMsg ))
	{
		var xmlhttp = getXMLHttpRequest();	
		$("#Loader").addClass("ajaxsaving");
		
		xmlhttp.onreadystatechange=function()
		{
			if (xmlhttp.readyState==4 && xmlhttp.status==200)
			{
			console.log(xmlhttp.responseText);
				var data = $.parseJSON(xmlhttp.responseText);
					
				var msg = data[0].message;
					
				if (msg != "") {
					$("#Loader").removeClass("ajaxsaving");
					alert(decodeURIComponent(msg));
				} else { 
					$("#Loader").removeClass("ajaxsaving");
					ReloadGrid(filepath,formname,transid,'datagrid',index,dftorderby,'DEL',orderby,morelines,startrange,perpage,0,direction);			
					ReloadGridDt(filepath,'ASS-TOT','TOTALS','totals',transid,-1);
				}
			}
		}
    
		xmlhttp.open("GET","Form_Assemble_Actions.php?mode=deletedt&mainmode="+vMainMode+"&SPrdId="+vPrdId+"&SPrdDtId="+PrdDtId+"&txtCurr="+vPrdCurr+"&txtDate="+vPrdDate);
		xmlhttp.send();
	}	

}


function SubmitRecordGrid(PIndex,filepath,formname,transid,dftorderby,orderby,morelines,startrange,perpage,direction,ModuleRestProj,ModuleRestCost,ModuleProj,ModuleCost,ModuleExpireDate,ModuleSerialNo) {
	
	var x = document.production;
	
	var ItemExpire     = '';
	if(document.getElementById('itemexpire['+PIndex+']'))
		ItemExpire = document.getElementById('itemexpire['+PIndex+']').value;
	var ItemWithSerial = '';
	if(document.getElementById('itemwithserial['+PIndex+']'))
		ItemWithSerial = document.getElementById('itemwithserial['+PIndex+']').value;
	
	
	var result = 1;
	result = CheckFields(ModuleRestProj, ModuleRestCost, ModuleProj, ModuleCost);
	
	if (result == 1) {
		result = CheckFieldsDt(PIndex,ItemExpire,ModuleExpireDate,ItemWithSerial,ModuleSerialNo);
	}
	
	var PrdDtId   = document.getElementById('prddtid['+PIndex+']').value;
	if (PrdDtId == '') vMode = 'submitrecord-ajax';	
	else vMode = 'editdt-ajax';	
	
	if(document.getElementById('prddtinitialquantity['+PIndex+']'))
	var SaDtiniQty = document.getElementById('prddtinitialquantity['+PIndex+']').value;
	else SaDtiniQty = 0;
	
	if(document.getElementById('prddtaddquantity['+PIndex+']'))
	var SaDtaddQty = document.getElementById('prddtaddquantity['+PIndex+']').value;
	else SaDtaddQty = 0;
	
	if(document.getElementById('item_stage['+PIndex+']'))
	var SaDtitem_stage = document.getElementById('item_stage['+PIndex+']').value;
	else SaDtitem_stage = 0;
	
	var vClientCode = '';
	if(x.txtClientCode)
		vClientCode = x.txtClientCode.value;	
	
	var txtItemCodeFG = '';
	if(x.txtItemCodeFG) txtItemCodeFG = x.txtItemCodeFG.value;
	var txtPrdExpireDate = '';
	if(x.txtPrdExpireDate) txtPrdExpireDate = x.txtPrdExpireDate.value;
	var txtPrdBatchNo = '';
	if(x.txtPrdBatchNo) txtPrdBatchNo = x.txtPrdBatchNo.value;

	var prddtidealqty = '';
	if(document.getElementById('prddtidealqty['+PIndex+']'))
		prddtidealqty = document.getElementById('prddtidealqty['+PIndex+']').value;

	var prddtwaste = '';
	if(document.getElementById('prddtwaste['+PIndex+']'))
		prddtwaste = document.getElementById('prddtwaste['+PIndex+']').value;

	var costprice = '';	
	if(document.getElementById('costprice['+PIndex+']')) 
		costprice = document.getElementById('costprice['+PIndex+']').value;
			
	var batchno = '';
	if(document.getElementById('batchno['+PIndex+']'))
		batchno	= document.getElementById('batchno['+PIndex+']').value;
				
	var expiredate = '';
	if(document.getElementById('expiredate['+PIndex+']'))
		expiredate	= document.getElementById('expiredate['+PIndex+']').value;
			
	var projectcodedt = '';
	if(document.getElementById('projectcodedt['+PIndex+']'))
		projectcodedt = document.getElementById('projectcodedt['+PIndex+']').value;

	var productiondt_heatno = '';
	if(document.getElementById('productiondt_heatno['+PIndex+']'))
		productiondt_heatno = document.getElementById('productiondt_heatno['+PIndex+']').value;
		
	var costcentcodedt = '';
	if(document.getElementById('costcentcodedt['+PIndex+']'))
		costcentcodedt = document.getElementById('costcentcodedt['+PIndex+']').value;

	var olditem = document.getElementById('olditem['+PIndex+']').value;
	let chkIndex = parseInt(PIndex)+1;
	let productionchecked = 0;
	if(document.getElementById('R'+chkIndex)){
		if(document.getElementById('R'+chkIndex).checked)
			productionchecked = 1;
	}
	// Module_BiscuitPacking: Unit2 values of the row, shift and Unit2 total (only present when the module renders them)
	var bpExtra = '';
	if (document.getElementById('itemunit2['+PIndex+']'))
		bpExtra += '&itemunit2='+encodeURIComponent(document.getElementById('itemunit2['+PIndex+']').value)+
				   '&itemunit2qty='+encodeURIComponent(document.getElementById('itemunit2qty['+PIndex+']').value)+
				   '&itemunit2val='+encodeURIComponent(document.getElementById('itemunit2val['+PIndex+']').value);
	if (x.txtShift) bpExtra += '&txtShift='+encodeURIComponent(x.txtShift.value);
	if (x.txtUnit2TotQty) bpExtra += '&txtUnit2TotQty='+encodeURIComponent(x.txtUnit2TotQty.value);
	var  the_data = 'mode='+vMode+
					'&mainmode='+x.mainaction.value+
					'&SPrdId='+x.txtPrdId.value+
					'&PPrdId='+x.txtPrdId.value+
					'&PPrdDate='+x.txtDate.value+
					'&PPrdCurr='+x.txtCurr.value+
					'&PPrdItemCode='+x.txtItemCodeFG.value+
					'&PPrdWhCode='+x.txtWhCode.value+
					'&PPrdQty='+x.txtPrdQty.value+
					'&PPrdExpireDate='+x.txtPrdExpireDate.value+
					'&PPrdBatchNo='+x.txtPrdBatchNo.value+
					'&PPrdProjectCode='+x.txtProjectCode.value+
					'&PPrdCostCentCode='+x.txtCostCentCode.value+
					'&PPrdRemark='+encodeURIComponent(x.txtRemark.value)+
					'&SPrdDtId='+document.getElementById('prddtid['+PIndex+']').value+
					'&lstWarehouse='+document.getElementById('warehousecode['+PIndex+']').value+
					'&txtItemCode='+document.getElementById('itemcode['+PIndex+']').value+
					'&txtPrdDtRemark='+document.getElementById('remarkdt['+PIndex+']').value+
					'&txtPrdDtQty='+document.getElementById('prddtquantity['+PIndex+']').value+
					'&txtPrdDtQtyIdeal='+prddtidealqty+
					'&txtPrdDtWaste='+prddtwaste+
					'&txtPrdDtCostPrice='+costprice+
					'&txtPrdDtBatchNo='+batchno+
					'&txtPrdDtExpireDate='+expiredate+
					'&txtProjectCodeDt='+projectcodedt+
					'&productiondt_heatno='+productiondt_heatno+
					'&txtCostCentCodeDt='+costcentcodedt+
					'&SaDtiniQty='+SaDtiniQty+'&SaDtaddQty='+SaDtaddQty+'&clientcode='+vClientCode+
					'&SaDtitem_stage='+SaDtitem_stage+'&olditem='+olditem+'&productionchecked='+productionchecked+bpExtra;
		

	if (result == 1) {
		var xmlhttp = getXMLHttpRequest();	
		var getdate = new Date();  //Used to prevent caching during ajax call
  
		$("#Loader").addClass("ajaxsaving");
		//$('#datagrid :input').attr('disabled', true);
		
		var SubBtnID = 'imgSubmit['+PIndex+']';
		if (document.getElementById(SubBtnID))	document.getElementById(SubBtnID).disabled = true;
		
		if(xmlhttp) {
			//xmlhttp.open("POST", "Form_Assemble_Actions.php", true);
		
			xmlhttp.onreadystatechange=function()
			{
				if (xmlhttp.readyState==4 && xmlhttp.status==200)
				{
					var data = $.parseJSON(xmlhttp.responseText);
					
					var msg = data[0].message;
					
					if(document.getElementById("txttotalQty")){
					totQty = data[0].totalQty; 
					x.txttotalQty.value = totQty;
					}
					if (msg != "") {
						$("#Loader").removeClass("ajaxsaving");
						if (document.getElementById(SubBtnID))	document.getElementById(SubBtnID).disabled = false;
						alert(decodeURIComponent(msg));
					} else {	
						if (transid == ""){ 
							transid = data[0].transid;
							x.txtPrdId.value = transid;
								
							x.submit();
						} 
							
						var index = parseInt(PIndex) + 1;
						var nextcell = 'itemcode['+index+']';
						
						createCookie('ass-nextcell',nextcell);
						
						ReloadGrid(filepath,formname,transid,'datagrid',PIndex,dftorderby,'ADD',orderby,morelines,startrange,perpage,0,direction,function() {
							MoveNextRecord(nextcell);
							ReloadGridDt(filepath,'ASS-TOT','TOTALS','totals',transid,-1);
							document.getElementById('ModRec_G1').value = "";
						});
						
						
					}
				}
			}
			
			// adds  a header to tell the PHP script to recognize the data as is sent via POST
			//xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
			//xmlhttp.send(the_data);
			
			xmlhttp.open("GET","Form_Assemble_Actions.php?"+the_data);
			xmlhttp.send();
			
		}
	}
}


function SearchForRef(){
    //ClearForm('All');
	var width= window.innerWidth;
    x = document.production;
    win = window.open('Form_AssembleSearch.php?prodmode='+x.getAttribute('data-prodmode'), 'Form_AssembleSearch', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=yes,width='+width+',height=800,top=100,left=10');		
	win.creator = self;
	win.focus();		
			
}

function SearchForPending(){
    //ClearForm('All');
	var width= window.innerWidth;
    x = document.production;
    win = window.open('Form_AssembleSearchPending.php?prodmode='+x.getAttribute('data-prodmode'), 'Form_AssembleSearchPending', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=yes,width='+width+',height=780,top=100,left=10');		
	win.creator = self;
	win.focus();		
			
}


function CalcQuantities(tagID, DisableIdeal) {

	x = document.production;
	
	var vPrdQty      = x.txtPrdQty.value;
	var vPrdQtyIdeal = x.txtPrdQtyIdeal.value;
	var vPrdWaste    = x.txtPrdWasteCalc.value;
	
	if (vPrdQty == '')      vPrdQty = 0;
	if (vPrdQtyIdeal == '') vPrdQtyIdeal = 0;
	if (vPrdWaste == '')    vPrdWaste = 0;
	
	
	
	if (vPrdQty != 0 && (vPrdQty*1 != vPrdQty/1 || vPrdQty < 0)) {
		alert('Quantity should be a NUMERIC and POSITIVE value ');
		x.txtPrdQty.focus();
		return false;
	}
	else 
	if (vPrdQtyIdeal != 0 && (vPrdQtyIdeal*1 != vPrdQtyIdeal/1 || vPrdQtyIdeal < 0)) {
		alert('Quantity Ideal should be a NUMERIC and POSITIVE value ');
		x.txtPrdQtyIdeal.focus();
		return false;
	}
	else if (DisableIdeal == 0)
	{
		vPrdQty      = parseFloat(vPrdQty);
		vPrdQtyIdeal = parseFloat(vPrdQtyIdeal);
	
		vPrdWaste = vPrdQtyIdeal - vPrdQty;
		x.txtPrdWasteCalc.value = vPrdWaste;
	
	}


}

// Enter advances through editable fields in the production header and detail grid.
// Capture phase prevents the grid's legacy Enter-to-submit handler from firing.
document.addEventListener('keydown', function(event) {
    if (event.key !== 'Enter' || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey || event.isComposing) return;
    var target = event.target;
    if (!target || !target.closest || !target.closest('form[name=production]')) return;
    if (!target.matches('input:not([type=button]):not([type=submit]):not([type=checkbox]):not([type=radio]), select')) return;
    if (target.readOnly || target.disabled || target.type === 'hidden') return;
    // Let the finished-good Item code's legacy Enter handler perform its lookup.
    if (target.id === 'txtItemCodeFG' || target.id === 'txtItemDescFG') return;
    var form = target.form;
    var fields = Array.prototype.filter.call(form.querySelectorAll('input,select,textarea'), function(el) {
        if (el.type === 'hidden' || el.type === 'checkbox' || el.type === 'radio' || el.type === 'button' || el.type === 'submit') return false;
        if (el.disabled || el.readOnly || el.tabIndex < 0) return false;
        if (el.offsetWidth === 0 && el.offsetHeight === 0) return false;
        return true;
    });
    var pos = fields.indexOf(target);
    if (pos >= 0 && pos + 1 < fields.length) {
        event.preventDefault();
        event.stopImmediatePropagation();
        target.dispatchEvent(new Event('change', { bubbles: true }));
        fields[pos + 1].focus();
        if (typeof fields[pos + 1].select === 'function') fields[pos + 1].select();
    } else {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

function setRecord(index){
	let qty = document.getElementById('prddtquantity['+index+']').value;	
	let chkIndex = parseInt(index)+1;
	qty = parseFloat(qty);
	if(qty > 0)
		document.getElementById('R'+chkIndex).checked=true;
	if(!(qty > 0))
		document.getElementById('R'+chkIndex).checked=false;
	UnSelectRecord();
}


function UnSelectRecord() {
	var CheckName, vUnSelectedRows;
	var x, y;
	
	x = document.production;
	
	vUnSelectedRows = '';
	for (var i=1; i <= x.ChkCounter.value; i++)
	{
		CheckName='R'+i;
		y = document.getElementById(CheckName);
		
		if (y.checked==false)
			vUnSelectedRows = vUnSelectedRows + ',' + y.value;
		
	}
	
	vUnSelectedRows = vUnSelectedRows.substr(1);
	x.UnSelectedRows.value = vUnSelectedRows;
} 

function CheckIfSelected() {
	var CheckName, vSelectedRows;
	var x, y;
	
	x = document.production;
	
	vSelectedRows = 0;
	for (var i=1; i <= x.ChkCounter.value; i++)
	{
		CheckName='R'+i;
		y = document.getElementById(CheckName);
		
		if (y && y.checked)
			vSelectedRows = vSelectedRows + 1;
		
	}
	
	return vSelectedRows;
	
}

function PrintProduction(PrdId, PrdRef, printaccess) {
	var str = '';
	
	
	if (confirm ( "Do you want to Print current Production with reference "+PrdRef+" ?"))
	{
		str = 'Form_AssemblePreview.php?ProductionId='+PrdId+'&printaccess='+printaccess;
		window.open(str);
	}	
 
	/*var str = '';
	if (confirm ( "Do you want to Print current Certificate of Quality with reference "+PrdRef+" ?"))
	{
		str = 'Form_AssemblePreview2.php?ProductionId='+PrdId;
		window.open(str);
	}*/	


	
}

function CalculateQty() {
	var x = document.production;
	
	var PrdId  = x.txtPrdId.value;
	var PrdQty = x.txtPrdQty.value;
	if(x.txtPrdQtyIdeal)
		var PrdQtyIdeal = x.txtPrdQtyIdeal.value;
	else
		var PrdQtyIdeal ='';
	
	if (PrdId != '') {
		x.action="Form_Assemble_Actions.php?mode=changeprodqty&SPrdId="+PrdId+"&PPrdQty="+PrdQty+"&PPrdQtyIdeal="+PrdQtyIdeal;
		x.submit();
	} 
}
function CalculateQtyIdeal() {
	x = document.production;
	
	var PrdId  = x.txtPrdId.value;
	
	var PrdQtyIdeal = x.txtPrdQtyIdeal.value;
	var PrdQty = x.txtPrdQty.value;
	
	if (PrdId != '') {
		x.action="Form_Assemble_Actions.php?mode=changeprodqtyideal&SPrdId="+PrdId+"&PPrdQtyIdeal="+PrdQtyIdeal+"&PPrdQty="+PrdQty;
		x.submit();
	} 
}

function showlistItemsH(str){
	var vDate, vItemCode;
	x = document.production;
	
	XPos = (screen.availHeight - 400) / 2;
	YPos = (screen.availWidth - 850) / 2;
  
	vDate 	   = x.txtDate.value;
	vItemCode  = encodeURIComponent(document.getElementById('txtItemCodeFG').value);
  
	window.open('List_SorItems.php?frm=3&PItem_Code='+vItemCode+'&ItemType='+x.getAttribute('data-itemtype')+'&TransDate='+vDate,'List_SorItems','width='+screen.availWidth+',height='+screen.availHeight+',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes,left=0,top=0');
}

function showlistItemsDescH(str){
	var vDate, vItemDesc;
	x = document.production;
	
	XPos = (screen.availHeight - 400) / 2;
	YPos = (screen.availWidth - 850) / 2;
  
	vDate 	   = x.txtDate.value;
	vItemDesc  = encodeURIComponent(document.getElementById('txtItemDescFG').value);
	
	window.open('List_SorItems.php?frm=3&PItem_Description='+vItemDesc+'&ItemType='+x.getAttribute('data-itemtype')+'&TransDate='+vDate,'List_SorItems','width='+screen.availWidth+',height='+screen.availHeight+',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes,left=0,top=0');
}



function showlistWarehouseH(str) {
	XPos = (screen.availHeight - 550) / 2;
	YPos = (screen.availWidth - 850) / 2;
	
	var vWarehouseCode = encodeURIComponent(document.getElementById('txtWhCode').value);
	
	window.open('List_SorWarehouse.php?frm=1&item='+str+'&PWarehouse_Code='+vWarehouseCode,'List_SorWarehouse','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=no,left='+YPos+',top='+XPos);
}

function showlistWarehouseDescH(str) {
	XPos = (screen.availHeight - 550) / 2;
	YPos = (screen.availWidth - 850) / 2;
	
	var vWarehouseDesc = encodeURIComponent(document.getElementById('txtWhDesc').value);
	
	window.open('List_SorWarehouse.php?frm=1&item='+str+'&PWarehouse_Name='+vWarehouseDesc,'List_SorWarehouse','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=no,left='+YPos+',top='+XPos);
}

function showlistProject(str){

	vProjectCode = encodeURIComponent(document.getElementById('txtProjectCode').value);
	window.open('List_SorProject.php?frm=7&PProject_Code='+vProjectCode,'mywindow','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showlistCostcenter(str){

	vCostcentCode = encodeURIComponent(document.getElementById('txtCostCentCode').value);
	window.open('List_SorCostcenter.php?frm=7&PCostcent_Code='+vCostcentCode,'mywindow','width=850,height=550,,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}


function showlistProjectDt(str,PIndex){
	XPos = (screen.availHeight - 550) / 2;
	YPos = (screen.availWidth - 850) / 2;
	
	vProjectCode = encodeURIComponent(document.getElementById('projectcodedt['+PIndex+']').value);
	
	window.open('List_SorProject.php?frm=25&index='+PIndex+'&item='+str+'&PProject_Code='+vProjectCode,'List_SorProject','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes,left='+YPos+',top='+XPos);
}

function showlistCostcenterDt(str,PIndex){
	XPos = (screen.availHeight - 550) / 2;
	YPos = (screen.availWidth - 850) / 2;
	
	vCostcentCode = encodeURIComponent(document.getElementById('costcentcodedt['+PIndex+']').value);
	
	window.open('List_SorCostcenter.php?frm=25&index='+PIndex+'&item='+str+'&PCostcent_Code='+vCostcentCode,'List_SorCostcenter','width=850,height=550,,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes,left='+YPos+',top='+XPos);
}

function showlistItems(str,PIndex){
	var vDate, vItemCode;
	x = document.production;
	
	XPos = (screen.availHeight - 400) / 2;
	YPos = (screen.availWidth - 850) / 2;
  
	vDate 	   = x.txtDate.value;
	vItemCode  = encodeURIComponent(document.getElementById('itemcode['+PIndex+']').value);
  
	window.open('List_SorItems.php?frm=7&index='+PIndex+'&PItem_Code='+vItemCode+'&ItemType=All&TransDate='+vDate,'List_SorItems','width='+screen.availWidth+',height='+screen.availHeight+',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes,left=0,top=0');
}

function getQtyExists(index, Prdt_id){
	vItemCode 		= document.getElementById('itemcode['+index+']').value;
	vWarehouseCode 	= document.getElementById('warehousecode['+index+']').value;
	vDate 		  	= document.production.txtDate.value;
	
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
			document.getElementById('prddtqtyexists['+index+']').value = data[1];
		}
	  }
	 
	xmlhttp.open("GET","Form_Assemble_Actions.php?mode=CheckQtyExists&vItemCode="+vItemCode+"&vWarehouseCode="+vWarehouseCode+"&vDate="+vDate+"&Prdt_id="+Prdt_id,true);
	xmlhttp.send(); 
}
function showlistItemsDesc(str,PIndex){
	var vDate, vItemCode;
	x = document.production;
	
	XPos = (screen.availHeight - 400) / 2;
	YPos = (screen.availWidth - 850) / 2;
  
	vDate 	   = x.txtDate.value;
	vItemDesc  = encodeURIComponent(document.getElementById('itemdescription['+PIndex+']').value);
	
	window.open('List_SorItems.php?frm=7&index='+PIndex+'&PItem_Description='+vItemDesc+'&ItemType=All&TransDate='+vDate,'List_SorItems','width='+screen.availWidth+',height='+screen.availHeight+',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes,left=0,top=0');
}

function showlistWarehouse(PIndex) {
	XPos = (screen.availHeight - 550) / 2;
	YPos = (screen.availWidth - 850) / 2;
	
	var vWarehouseCode = encodeURIComponent(document.getElementById('warehousecode['+PIndex+']').value);
	
	window.open('List_SorWarehouse.php?frm=2&index='+PIndex+'&PWarehouse_Code='+vWarehouseCode,'List_SorWarehouse','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=no,left='+YPos+',top='+XPos);
}

function showlistBatchNo(str,PIndex) {
	x = document.production;
	
	XPos = (screen.availHeight - 400) / 2;
	YPos = (screen.availWidth - 580) / 2;
	
	vItemCode = encodeURIComponent(document.getElementById('itemcode['+PIndex+']').value);
	vWarehouseCode = encodeURIComponent(document.getElementById('warehousecode['+PIndex+']').value);
	
	window.open('List_BatchNo.php?frm=10&index='+PIndex+'&PItem_Code='+vItemCode+'&PWarehouseCode='+vWarehouseCode,'List_BatchNo','width=580,height=400,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes,left='+YPos+',top='+XPos);
}

function CalcPrdDtTotal(dec,PIndex) {
	x = document.production;
	var vmode = x.actionmode.value;
	var Qty      = document.getElementById('prddtquantity['+PIndex+']').value;
	var Price    = 0;
	if(document.getElementById('costprice['+PIndex+']'))
		Price = document.getElementById('costprice['+PIndex+']').value;
	
	if (Qty == '') 		Qty = 0;
	if (Price == '') 	Price = 0;
	
	Qty      = parseFloat(Qty);
	Price    = parseFloat(Price);
	
	if (Qty > 0 && Price >= 0 && document.getElementById('prddttotal['+PIndex+']')) {
	   document.getElementById('prddttotal['+PIndex+']').value = roundNumber((Qty*Price),dec);
	}  

}

function ChangeCurrency(){
	x = document.production;
	
	var PrdId  = x.txtPrdId.value;
	
	if (PrdId != '') {
		x.action="Form_Assemble_Actions.php?mode=changecurrency&SPrdId="+PrdId;
		x.submit();
	} else {
		x.submit();
	}
}

function PrintPreview(PrdId)
{
	var str = '';
	str = 'Form_AssemblePreview_temp.php?ProductionId='+PrdId;
	window.open(str);

}

function kdItem(choice,e)
{   
	 x = document.production;
	
	 if(choice==0)
		var itemcode = x.txtItemCodeFG.value;
	else
		var itemcode = x.txtItemDescFG.value;
		
    var intKey = (window.Event) ? e.which : e.keyCode;
	
		
    if (intKey == 13) { //enter key
	
	
		var xmlhttp = getXMLHttpRequest();	
		
		
		xmlhttp.onreadystatechange=function()
		{
			if (xmlhttp.readyState==4 && xmlhttp.status==200)
			{
				var data = xmlhttp.responseText.split("[BRK]");
				  
					if(data[1]!=''){
							 
							if(choice==0)
								x.txtItemDescFG.value = data[2];
							else
								x.txtItemCodeFG.value = data[1];
								
						
						if(x.txtItemDescFG.value!='')
							{
								x.submit();	
							} 
							
						
						
					}else {
					 
					document.getElementById('lstItemCodeH').click();
				}
			}
		}
	    
		xmlhttp.open("GET","Form_Assemble_Actions.php?mode=getitemname&itemcode="+itemcode+"&choice="+choice);
		xmlhttp.send();
	
      
			
			
    }
}

function LoadSorder() {
	var x = document.production;
	
	var vPrdId    = x.txtPrdId.value;
	var vMainMode = x.mainaction.value;
	
	win = window.open('Form_Production_LoadSorder.php', 'Form_Production_LoadSorder', 
					  'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=no,width=960,height=600,top=100,left=10');
	win.creator = self;
	win.focus();		
	
}

function AddInfo(txtPrdId){
	var x = document.production;
	
	var vPrdId    = x.txtPrdId.value;
	var vMainMode = x.mainaction.value;
	var newbatchno = document.getElementById("txtPrdBatchNo").value;
	var newRemark = document.getElementById("txtRemark").value;
	win = window.open('Form_Production_info.php?txtPrdId='+txtPrdId+'&newbatchno='+newbatchno+'&newRemark='+newRemark, 'Form_Production_info', 
					  'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=no,width=600,height=600,top=100,left=10');
	
	
	win.creator = self;
	win.focus();	
}

function adjustQty(){
	var x = document.production;
	if(document.getElementById("txtPrdQtyIdeal"))
	x.txtPrdQtyIdeal.value=x.txtPrdQty.value;
	
}

function CalcAddition(dec,PIndex){
	var x = document.production;
	
	var addQty      = document.getElementById('prddtaddquantity['+PIndex+']').value;
	var iniQty    = document.getElementById('prddtinitialquantity['+PIndex+']').value;
	
	
	if (addQty == '') 		addQty = 0;
	if (iniQty == '') 	iniQty = 0;
	
	
	addQty      = parseFloat(addQty);
	iniQty    = parseFloat(iniQty);
	
	

	   document.getElementById('prddtquantity['+PIndex+']').value = (addQty+iniQty);
	 
}

function changePrice(){
	var Qtyill = document.getElementById("txtqtyill").value;
	var totCost = document.getElementById("totalactual").value;
	
	if(Qtyill > 0){
	var newVal = roundNumber(parseFloat(totCost/Qtyill),2);
	document.getElementById("unitcostactual").value=newVal;
	}
}

function showlistClient(str){
	var vdate, vcode;
	vdate=document.production.txtDate.value;
	vcode=encodeURIComponent(document.production.txtClientCode.value);
	vname=encodeURIComponent(document.production.txtclientname.value);
  
	window.open('List_SorClient.php?frm=8&item='+str+'&PLedger_name='+vname+'&PLedger_number='+vcode+'&TransDate='+vdate,'mywindow','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}


function OpenMaterialProj(){
	$('#matbox').slideToggle();
}

function closeMatWin(){
	document.getElementById('matbox').style.display = "none";
}

function setTrans(transtype){
	if(transtype == 'TR'){
		if(document.getElementById('chk_tr').checked){	
			document.getElementById('chk_tr').value=1;
			document.getElementById('chk_tr').checked=true;
		}
		else {
			document.getElementById('chk_tr').value=0;
			document.getElementById('chk_tr').checked=false;
		}
	}
}

function showMatProject(){
	vProjectCode = encodeURIComponent(document.getElementById('mat_project').value);
	window.open('List_SorProject.php?frm=39&PProject_Code='+vProjectCode,'mywindow','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes');
}

function showMatWarehouse(){
	XPos = (screen.availHeight - 550) / 2;
	YPos = (screen.availWidth - 850) / 2;
	
	var vWarehouseCode = encodeURIComponent(document.getElementById('mat_warehouse').value);
	
	window.open('List_SorWarehouse.php?frm=12&item=1&PWarehouse_Code='+vWarehouseCode,'List_SorWarehouse','width=850,height=550,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=no,left='+YPos+',top='+XPos);

}
function LoadMaterialProj(ModuleProj, ModuleRestProj, ModuleCost, ModuleRestCost){
	var x = document.production;
	var chk_tr = 0;
	if(x.chk_tr.checked)
		chk_tr = 1;
	
	if (x.txtDate.value=='' )
	{
		alert("Date Column is mandatory!");
		x.txtDate.focus();
		return 0;
	}
	else if (x.txtItemCodeFG.value=='' )
	{
		alert("Item Column is mandatory!");
		x.txtItemCodeFG.focus();
		return 0;
	}
	else if (x.txtWhCode.value=='' )
	{
		alert("Warehouse Column is mandatory!");
		x.txtWhCode.focus();
		return 0;
	}
	else if (x.txtCurr.value=='' )
	{
		alert("Currency Column is mandatory!");
		x.txtCurr.focus();
		return 0;
	}
	else if (x.txtProjectCode.value =='' && ModuleRestProj==1 && ModuleProj==1)
	{
		alert("Project is mandatory!");
		x.txtProjectCode.focus();
		return 0;
	}
	else if (x.txtCostCentCode.value =='' && ModuleRestCost==1 && ModuleCost==1 )
	{
		alert("CostCenter is mandatory!");
		x.txtCostCentCode.focus();
		return 0;
	} else if(x.mat_project.value == '' && ModuleRestProj==1 && ModuleProj==1){
		alert("Project in Load Material is mandatory!");
		x.mat_project.focus();
		return 0;
	} else if( chk_tr == 0){
		alert("At Least 1 Transaction should be included!");
		return 0;
	} else if( x.mat_warehouse.value == ''){
		alert("Warehouse is Mandatory!");
		x.mat_warehouse.focus();
		return 0;
	} 
	else {
		var vPrdId    = x.txtPrdId.value;
		var vMainMode = x.mainaction.value;
		x.action="Form_Assemble_Actions.php?mode=loadmaterialsproj&mainmode="+vMainMode+"&SPrdId="+vPrdId;
		x.submit();	
	}
}

function showlistItemsOpt(str, index){
	var vItem;
	
	XPos = (screen.availHeight - 400) / 2;
	YPos = (screen.availWidth - 650) / 2;
	vItem = encodeURIComponent(document.getElementById('itemcode['+index+']').value);
	
	window.open('List_itemOption.php?frm=1&vIndex='+index+'&itemCode='+vItem,'listItemsOpt','width=850,height=400,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=no,left='+YPos+',top='+XPos);
}

function showlistNonStockItems(){
	var vDate;
	x = document.production;
	
	XPos = (screen.availHeight - 400) / 2;
	YPos = (screen.availWidth - 850) / 2;
  
	vDate 	   = x.txtDate.value;
	
	window.open('List_SorItems.php?frm=20&index=&ItemType=NonStock&TransDate='+vDate,'List_SorItems','width='+screen.availWidth+',height='+screen.availHeight+',toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=yes,left=0,top=0');
}

function addNonStock(){
	var x = document.production;
	var vmainmode = x.mainaction.value;
	
	if (x.txtPrdId.value == ''){
		alert('Please Add Some Details First!');
		return 0;
	}
	else if (x.itemnCode_NonStock.value == ''){
		alert('No Item was Selected!');
		x.itemnCode_NonStock.focus();
		return 0;
	} 
	else if (x.nonStockPer.value == ''){
		alert('Percentage Value is Empty!');
		x.nonStockPer.focus();
		return 0;
	}else if (x.nonStockPer.value > 100 || x.nonStockPer.value < 0){
		alert('Percentage Value Should be between 0 and 100!');
		x.nonStockPer.focus();
		return 0;
	}
	else {
		x.action="Form_Assemble_Actions.php?mode=addNonStock&mainmode="+vmainmode+"&SPrdId="+x.txtPrdId.value;
		x.submit();
	}
}
function AddParamter(index,transdt_id){
	if(transdt_id == ''){
	alert('Create Production First!!');
	return 0;
  }
	XPos = (screen.availHeight - 750) / 2;
	YPos = (screen.availWidth - 1050) / 2;
	var item_code = document.getElementById("txtItemCodeFG").value;
	window.open('Form_add_itemAttr.php?item_code='+item_code+'&sorderdt_id='+transdt_id+'&Transtype=PD','Add Item Attribute','width=1100,height=700,toolbar=no,location=no,directories=no,status=yes,menubar=no,scrollbars=yes,copyhistory=no,resizable=no,left='+YPos+',top='+XPos);
}

</script>

<title>{$FormTitleH}</title>


<link type="text/css" rel="stylesheet" href="dhtmlgoodies_calendar.css?random=20051112" media="screen"></LINK>
<SCRIPT type="text/javascript" src="dhtmlgoodies_calendar.js?random=20060118"></script>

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
		if (typeof flatpickr !== 'undefined') {
			var productionDate = document.getElementById('txtDate');
			if (productionDate) {
				var productionCalendar = flatpickr(productionDate, {dateFormat:'d/m/Y', allowInput:true, disableMobile:true, clickOpens:false});
				productionDate.addEventListener('click', function () { productionCalendar.open(); });
			}
		}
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
<style>
/* Input boxes, form rows, topbar and its buttons, summary card: styled by the global css/style.css (same as Form_Delivery.php). */
/* Grid header/footer: styled by the global .grid-header-cell / .datagrid-footer-* rules (Forms_DataGrid_Assemble.php now uses them). */
/* Only rules specific to this form are kept here. */
#matbox {
	width: 600px;
    min-height: 200px;
    z-index: 99999999;
    position: absolute;
    background-color: rgb(220, 213, 213);
    right: 50%;
    left: 30%;
    top: 30%;
    display: none;
	border: 2px solid darkgray;
}
		.style10 {
    font-size: 11px;
    color: #000000;
    font-weight: bold;
}
/* code + description pairs (Item, Warehouse, Client, Non Stock Item, material box) */
.asm-code-input { flex: 0 0 35%; max-width: 35%; }
.asm-desc-input { flex: 1 1 auto; min-width: 0; }
/* small "C" (recalculate) button next to Actual Qty */
.asm-inline-btn { height: 24px; min-width: 24px; padding: 0 6px; justify-content: center; }
.asm-header-grid .render-row { margin-left:-6px; margin-right:-6px; }
.asm-header-grid .field-col { padding:0 6px 10px; }
.asm-header-grid .field-row, .asm-header-grid .field-control-wrap { min-width:0; }
</style>
{$pbLink}</head>
<body dir="$body_dir" class="$body_class">{$proddivJs}
<form name='production' method='post' data-home='$PRODHOME' data-prodmode='$PRODMODE' data-itemtype='$PRODITEMTYPE'>
<input type='hidden' name='semibatch_no' value='$asmSemiBatchHidden'>
<input type='hidden' name='semibatch_namecheck' value=''>
<input type='hidden' name='semibatch_sfqty' value='$asmSfQtyHidden'>
<input type='hidden' name='semibatch_discard' value=''>
<input type='hidden' name='asm_load_token' value='$asmLoadToken'>
<input type='hidden' name='prodmode' value='$PRODMODE'>
<input type='hidden' name='actionmode' value='$actionmode'>
<input type='hidden' name='mainaction' value='$mainaction'>
<input type='hidden' name='message' value='$message' size='200'>
<input type='hidden' name='UnSelectedRows' value='$UnSelectedRows'>

HERE;

include_once("Datacom.php");
include_once("Menubar.php");

$inputClass = "$inputClass";

//Get Default Project
$querydflproject = "select project_code as defaultproject from " . $_SESSION['dbLabel'] . ".loginstk where user_account='" . $_SESSION['useraccount'] . "' and default_project=1 ";
$resultdflproject = mysqli_query($connection, $querydflproject) or die(mysqli_error($connection));
while ($rows = mysqli_fetch_array($resultdflproject)) {
	extract($rows);
}

//Get Default Coscenter
$querydflcostcent = "select costcent_code as defaultcostcent from " . $_SESSION['dbLabel'] . ".loginstk where user_account='" . $_SESSION['useraccount'] . "' and default_costcenter=1 ";
$resultdflcostcent = mysqli_query($connection, $querydflcostcent) or die(mysqli_error($connection));
while ($rows = mysqli_fetch_array($resultdflcostcent)) {
	extract($rows);
}


if ((empty($txtProjectCode)) && $Module_Project == 1)
	$txtProjectCode = $defaultproject;
if ((empty($txtCostCentCode)) && $Module_CostCenter == 1)
	$txtCostCentCode = $defaultcostcent;
if (empty($txtCurr)) {
	if ($SetupDftCurrency != '')
		$txtCurr = $SetupDftCurrency;
	else
		$txtCurr = $base1;
}

if (empty($txtWhCode)) {
	if (!empty($SetupDftWareHouse))
		$txtWhCode = $SetupDftWareHouse;
	else
		$txtWhCode = $defaultwarehouse;

	$querywarehouse = "select warehouse_name as SetupDftWareHouseName from warehouse where warehouse_code = '" . $txtWhCode . "'";
	$resultwarehouse = mysqli_query($connection, $querywarehouse) or die(mysqli_error($connection));
	while ($rows = mysqli_fetch_array($resultwarehouse)) {
		extract($rows);
	}

	$txtWhDesc  = $SetupDftWareHouseName;
}

$jobCardSource = null;
$jobCardId = 0;
$jobCardFromGet = ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['productionjobcard_id']));
$jobCardFromPost = ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($txtPrdId) && !empty($_POST['productionjobcard_id']));
if ($FI_ProductionApp == 1 && ($jobCardFromGet || $jobCardFromPost)) {
	$jobCardId = (int)($jobCardFromGet ? $_GET['productionjobcard_id'] : $_POST['productionjobcard_id']);
	if ($jobCardId > 0) {
		// any Production Job Card that is not cancelled, and released when it goes through approval
		$sourceResult = mysqli_query($connection, "SELECT c.Item_Code, i.Item_Description, c.productionjobcard_quantity AS jobcard_quantity, c.productionjobcard_reference AS jobcard_reference,
			DATE_FORMAT(c.productionjobcard_date, '%d/%m/%Y') AS card_date, c.productionjobcard_batchno AS jobcard_batchno, IFNULL(c.productionjobcard_color,'') AS jobcard_color
			FROM productionjobcard c
			INNER JOIN items i ON i.Item_Code = c.Item_Code
			WHERE c.productionjobcard_id = $jobCardId AND c.productionjobcard_cancelleddate IS NULL
			AND (c.productionjobcard_gated = 0 OR c.productionjobcard_releaseddate IS NOT NULL) AND " . prod_doc_pred($PRODMODE, 'i'));
		if ($sourceResult) $jobCardSource = mysqli_fetch_assoc($sourceResult);
		if ($jobCardSource && empty($txtPrdId)) {
			$txtItemCodeFG = $jobCardSource['Item_Code'];
			$txtItemDescFG = $jobCardSource['Item_Description'];
			$txtDate = $jobCardSource['card_date'];
			$planWarehouseResult = mysqli_query($connection, "SELECT COALESCE(NULLIF(j.dailyjob_confirmedtowh,''), NULLIF(j.dailyjob_towh,'')) AS w
				FROM productionjobcard c JOIN dailyjobdt d ON d.dailyjobdt_id=c.dailyjobdt_id
				JOIN dailyjob j ON j.dailyjob_id=d.dailyjob_id WHERE c.productionjobcard_id=$jobCardId");
			$planWarehouse = $planWarehouseResult ? mysqli_fetch_assoc($planWarehouseResult) : null;
			if ($planWarehouse && trim((string)$planWarehouse['w']) !== '') $txtWhCode = $planWarehouse['w'];
		} elseif ($jobCardSource && !empty($txtPrdId)) {
			// A redirect may carry the source ID; verify the pending header before displaying it.
			$pendingId = (float)$txtPrdId;
			$pendingUser = mysqli_real_escape_string($connection, $_SESSION['useraccount']);
			$pendingItem = mysqli_real_escape_string($connection, $jobCardSource['Item_Code']);
			$pendingResult = mysqli_query($connection, "SELECT Production_ID FROM temp_production
				WHERE Production_ID=$pendingId AND Item_Code='$pendingItem' AND Logged_Code='$pendingUser' LIMIT 1");
			if (!$pendingResult || !mysqli_fetch_row($pendingResult)) $jobCardSource = null;
		}
	}
}
if (empty($txtPrdId) && !$jobCardSource && $PRODMODE !== 'SEMI' && !empty($_GET['semibatch_no']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
	// Finished item: the one linked by the recipe (semibatch_item), or the one kept after a refused load (semibatch_retry). Never the text "null".
	$sbItem = isset($_GET['semibatch_item']) ? trim((string)$_GET['semibatch_item']) : '';
	if (strcasecmp($sbItem, 'null') === 0 || strcasecmp($sbItem, 'undefined') === 0) $sbItem = '';
	$sbItem = mysqli_real_escape_string($connection, $sbItem);
	$sbRow = null;
	if ($sbItem !== '') {
		$sbRes = mysqli_query($connection, "SELECT Item_Code, Item_Description FROM Items WHERE Item_Code='$sbItem' AND UPPER(TRIM(IFNULL(items_type,'')))='FINISHEDGOOD' LIMIT 1");
		$sbRow = $sbRes ? mysqli_fetch_row($sbRes) : null;
	}
	if ($sbRow) {
		$txtItemCodeFG = $sbRow[0];
		$txtItemDescFG = $sbRow[1];
	}
	{
		$txtPrdBatchNo = substr((string)$_GET['semibatch_no'], 0, 40);
		$sbNo = mysqli_real_escape_string($connection, $txtPrdBatchNo);
		$sbHq = mysqli_query($connection, "SELECT Warehouse_Code, Project_Code, Costcenter_Code, Production_Quantity, Item_Code FROM production WHERE Production_BatchNo='$sbNo' AND " . prod_hdr_pred('SEMI', 'production') . " AND " . proddiv_prod_pred('production') . " ORDER BY Production_Date DESC, Production_ID DESC LIMIT 1");
		$sbHdr = $sbHq ? mysqli_fetch_row($sbHq) : null;
		if ($sbHdr && $sbHdr[0] !== null && $sbHdr[0] !== '' && empty($txtWhCode)) $txtWhCode = $sbHdr[0];
		// After a refused Load Materials the warehouse and quantity the user had entered are kept.
		if (!empty($_GET['semibatch_retry']) && !empty($_GET['semibatch_wh'])) {
			$sbWhRes = mysqli_query($connection, "SELECT Warehouse_Code FROM warehouse WHERE Warehouse_Code='" . mysqli_real_escape_string($connection, (string)$_GET['semibatch_wh']) . "' LIMIT 1");
			$sbWhRow = $sbWhRes ? mysqli_fetch_row($sbWhRes) : null;
			if ($sbWhRow) $txtWhCode = $sbWhRow[0];
		}
		if (!$sbHdr && empty($message)) $message = 'Semi batch ' . $txtPrdBatchNo . ' was not found.';
	}
}
if (empty($txtDate)) $txtDate = displayToday();
//if (empty($txtPrdExpireDate))	
//$txtPrdExpireDate = displayToday();

$i_expire   = 0;
if ($txtPrdId == '' && $txtItemCodeFG != '') {
	$sub_query = " Select ifnull(Item_QtyToBeProduced, 1) As Item_QtyToBeProduced, ifNull(item_withserialno,0) As ItemWithSerialNo, ifNull(Item_Expire,1), Project_Code, CostCent_Code From Items " .
		" Where Item_Code = '" . $txtItemCodeFG . "' ";
	$sub_result = selectData($connection, $sub_query);

	$sub_query1  = " Select Warehouse_Name From Warehouse " .
		" Where Warehouse_Code = '" . $txtWhCode . "' ";
	$sub_result1 = selectData($connection, $sub_query1);

	$txtWhDesc    = $sub_result1[0];
	$txtPrdQty    = $sub_result[0];
	$txtItemWithSerialNo = $sub_result[1];
	$i_expire	  = $sub_result[2];
	//$txtPrdQtyIdeal  = $sub_result[0];
	//$txtPrdWasteCalc = 0;

	if ($Module_ReferenceByProject != 1)    $txtProjectCode  = $sub_result[3];
	if ($Module_ReferenceByCostcenter != 1) $txtCostCentCode = $sub_result[4];
}
if (empty($txtPrdId) && !$jobCardSource && $PRODMODE !== 'SEMI' && !empty($sbHdr) && $_SERVER['REQUEST_METHOD'] === 'GET') {
	if ($sbHdr[1] !== null && $sbHdr[1] !== '') $txtProjectCode = $sbHdr[1];
	if ($sbHdr[2] !== null && $sbHdr[2] !== '') $txtCostCentCode = $sbHdr[2];
}
if (empty($txtPrdId) && !$jobCardSource && $PRODMODE !== 'SEMI' && !empty($_GET['semibatch_no']) && !empty($_GET['semibatch_retry']) && isset($_GET['semibatch_qty']) && is_numeric($_GET['semibatch_qty']) && (float)$_GET['semibatch_qty'] > 0)
	$txtPrdQty = (float)$_GET['semibatch_qty'];
if ($jobCardSource && empty($txtPrdId)) {
	$txtPrdQty = $jobCardSource['jobcard_quantity'];
	$txtPrdQtyIdeal = $jobCardSource['jobcard_quantity'];
}


if ($actionmode != "cancel" && $txtPrdId != '') {
	// Read From Temp Tables For Selected Record				 
	$query = " Select Production_ID, Production_Reference, Date_Format(Production_Date,'%d/%m/%Y') As Production_Date, " .
		" Date_Format(Production_ExpireDate,'%d/%m/%Y') As ExpireDate, Production.Currency_Code, " .
		" Production.Item_code, Item_Description, Production.Warehouse_Code, Warehouse_Name, Round(Production_Quantity, " . $DecimalBase . ") As Production_Quantity,  " .
		" Round(Production_IdealQty, " . $DecimalBase . ") As Production_IdealQty,  ifNull(Production_IdealQty,0) - ifNull(Production_Quantity,0) As ProductionWasteCalc, " .
		" Production_Waste, Production_Remark, Production_Type, Production.Project_Code, Production.Costcenter_code,  " .
		" Round(Production_Total, " . $DecimalBase . ") As ProductionTotal, " .
		" Round(Production_IdealTotal, " . $DecimalBase . ") As ProductionIdealTotal, " .
		" if('$Production_extraInfo'=1,Round(Production_Total/if(Quantity_Ill is null or Quantity_Ill=0,1,Quantity_Ill), " . $DecimalBase . "),Round(Production_Total/ifNull(Production_Quantity,1), " . $DecimalBase . ")) As CostPricePerUnit, " .
		" Round(Production_IdealTotal/ifNull(Production_IdealQty,1), " . $DecimalBase . ") As CostPricePerUnitIdeal, " .
		" Journal.Journal_folio, Journal.Journal_refgovernment, ifNull(item_withserialno,0) As ItemWithSerialNo, " .
		" Production.Production_BatchNo, ledger_name, Round(Quantity_Ill, " . $DecimalBase . ") As Quantity_Ill, Client_Code " .
		" From Temp_Production As Production " .
		" Left Join Items on Production.Item_code = Items.Item_code " .
		" Left Join Warehouse on Production.Warehouse_Code = Warehouse.Warehouse_Code " .
		" Left Join Journal on Production.Journal_ID = Journal.Journal_ID " .
		" left join clients on clients.ledger_number = Client_Code " .
		" Where Production_ID = " . $txtPrdId;
	//" And Logged_Code = '".$_SESSION['useraccount']."' ";


	//echo $query;
	$result = mysqli_query($connection, $query) or die(mysqli_error($connection));
	$rows = mysqli_fetch_array($result);

	$txtPrdId      = $rows[0];
	$txtRef        = $rows[1];
	$txtDate       = $rows[2];
	$txtCurr       = $rows[4];
	if ($txtItemCodeFG == '')
		$txtItemCodeFG = $rows[5];
	if ($txtItemDescFG == '')
		$txtItemDescFG = $rows[6];
	$txtWhCode     = $rows[7];
	$txtWhDesc     = $rows[8];
	$txtPrdQty     = $rows[9];
	$txtPrdQtyIdeal  = $rows[10];
	//$txtPrdWasteCalc = $rows[11];
	//$txtPrdWaste     = $rows[12];
	$txtRemark       = $rows[13];
	$txtProjectCode  = $rows[15];
	$txtCostCentCode = $rows[16];

	$txtPrdExpireDate = $rows[3];
	$txtPrdBatchNo    = $rows[24];

	$txtPrdTotal            = $rows[17];
	$txtPrdTotalIdeal       = $rows[18];
	$txtPrdCostPerUnit      = $rows[19];
	$txtPrdCostPerUnitIdeal = $rows[20];

	$txtJvFolio	    = $rows[21];
	$txtJvRef 	    = $rows[22];

	$txtItemWithSerialNo = $rows[23];

	if ($txtClientCode == '') {
		$txtClientCode = $rows[27];
		$txtclientname = $rows[25];
	}
	$txtqtyill = $rows[26];

	$query = " Select Count(*),SUM(ProductionDt_Quantity),SUM(Productiondt_idealqty) FROM Temp_ProductionDt " .
		" WHERE Production_id = " . $txtPrdId;
	$result = selectData($connection, $query);

	$txtPrdCountDetail = $result[0];
	$txtTotaldtQty = $result[1];
	$txtTotaldtIdealQty = $result[2];
	//echo "xxxxxxxxxxxxxxxxxttt".$txtPrdCountDetail;

	if ($txtPrdCountDetail == '') $txtPrdCountDetail = 1;
	$txtPrdCountDetail = 1;
}



//$style= "style=' background-color:#4069A7; color:#FFFFFF;font-family:Verdana, Arial, Helvetica, sans-serif; font-size:12px;'";
/* ===================== TOPBAR (same structure as Form_Delivery.php) ===================== */
echo "<div class='topbar'>";
echo "<div class='topbar-title'><div class='icon-wrap'><i class='fa fa-cubes'></i></div><span>" . $FormTitleUpper . "</span></div>";
if (htmlspecialchars($message, ENT_QUOTES) != '') {
	echo "<div class='topbar-message'>" . htmlspecialchars($message, ENT_QUOTES) . "</div>";
}
echo "<div class='topbar-actions'>";
echo "<button type='button' class='btn-top btn-top-danger' id='btnClear' name='btnClear' onclick='ClearPage();return false;' title='" . $FieldArray['asmbtncleartip']['FieldLabel'] . "'><i class='fa fa-eraser'></i><span>" . $FieldArray['asmbtnclear']['FieldLabel'] . "</span></button>";

if ($txtPrdId != '')
	echo "<button type='button' class='btn-top btn-top-danger' id='btnCancel' name='btnCancel' onclick='CancelRecord();return false;' title='" . $FieldArray['asmbtncanceltip']['FieldLabel'] . "'><i class='fa fa-times'></i><span>" . $FieldArray['asmbtncancel']['FieldLabel'] . "</span></button>";

if ($txtPrdId != '' && $FI_ProductionApp == 1 && prod_can_post($connection, $PRODMODE)) {
	$postArgs = implode(', ', array((int)$Module_RestrictProjCost, (int)$Module_RestrictCost,
		(int)$Module_Project, (int)$Module_Costcenter, (int)$i_expire, (int)$Module_ExpireDate));
	echo "<button type='button' class='btn-top btn-top-success' id='btnPost' name='btnPost' onclick='";
	if ($Production_extraInfo == 1)
		echo "CheckExtraInfo($postArgs);return false;' ";
	else
		echo "PostChanges($postArgs);return false;' ";

	echo "title='" . $FieldArray['asmbtnsavetip']['FieldLabel'] . "'><i class='fa fa-bookmark'></i><span>" . $FieldArray['asmbtnsave']['FieldLabel'] . "</span></button>";
}

if ($txtPrdId == '')
	echo "<button type='button' class='btn-top btn-top-ghost' id='btnSearch' name='btnSearch' onclick='SearchForRef();return false;' title='" . $FieldArray['asmbtnsearchtip']['FieldLabel'] . "'><i class='fa fa-search'></i><span>" . $FieldArray['asmbtnsearch']['FieldLabel'] . "</span></button>";

if ($txtPrdId == '')
	echo "<button type='button' class='btn-top btn-top-ghost' id='btnPending' name='btnPending' onclick='SearchForPending();return false;' title='" . $FieldArray['asmbtnpendingtip']['FieldLabel'] . "'><i class='fa fa-clock-rotate-left'></i><span>" . $FieldArray['asmbtnpending']['FieldLabel'] . "</span></button>";

if ($FI_ProductionApp == 1 && $txtPrdId == "")
	echo "<button type='button' class='btn-top btn-top-warm' id='btnLoadPreprod' name='btnLoadPreprod' onclick='LoadPreprod();return false;' title='" . $FieldArray['asmbtnloadpreprod']['FieldLabel'] . "'><i class='fa fa-undo'></i><span>" . $FieldArray['asmbtnloadpreprod']['FieldLabel'] . "</span></button>";
if ($Module_Sorderproduction == 1 && $txtPrdId == "")
	echo "<button type='button' class='btn-top btn-top-warm' id='btnLoadSorder' name='btnLoadSorder' onclick='LoadSorder();return false;' title='" . $FieldArray['asmbtnloadsorder']['FieldLabel'] . "'><i class='fa fa-undo'></i><span>" . $FieldArray['asmbtnloadsorder']['FieldLabel'] . "</span></button>";

echo "</div></div>";

echo " <div class='$rtl_class form-rtl-page' dir='$body_dir'>
<div class='container-fluid form-content-pad'>";

echo "<div class='row no-gutters'>
		<div class='col-md-custom-big bg-d-1 bg-d-1-flush'>";

/* ===================== RECORD-IDENTITY FIELDS (always posted) ===================== */
echo "<input type='hidden' name='txtPrdCountDetail' value='$txtPrdCountDetail' >";
echo "<input type='hidden' name='txtItemWithSerialNo' value='$txtItemWithSerialNo' >";
echo "<input type='hidden' name='txtPrdId' value='$txtPrdId' >";

/* ===================== Module_BiscuitPacking: job card / shift / unit2 / direct cost ===================== */
if ($Module_BiscuitPacking == 1) {
	$bpSMId = '';
	$bpPackId = '';
	$bpSMRef = '';
	$bpShift = isset($_POST['txtShift']) ? $_POST['txtShift'] : '';
	$bpUnit2Tot = isset($_POST['txtUnit2TotQty']) ? $_POST['txtUnit2TotQty'] : '';
	$bpDirectCost = '';
	$bpPid = preg_match('/^\d+$/', (string)$txtPrdId) ? $txtPrdId : '';
	if ($bpPid != '') {
		$bpRes = mysqli_query($connection, "select production_Shift, production_totUnit2Qty, production_directCost from temp_production where Production_id = $bpPid");
		if ($bpRes && ($bpRow = mysqli_fetch_row($bpRes))) {
			if ($bpShift === '') $bpShift = $bpRow[0];
			if ($bpUnit2Tot === '') $bpUnit2Tot = $bpRow[1];
			$bpDirectCost = $bpRow[2];
		}
		$bpRes = mysqli_query($connection, "Select Scmixer_id, SFPackWeight_Id from temp_ScmixerProduction where production_id = $bpPid");
		while ($bpRes && ($bpRow = mysqli_fetch_row($bpRes))) {
			$bpSMId .= ($bpSMId == '' ? '' : ',') . (int)$bpRow[0];
			if ($bpRow[1] !== null && $bpRow[1] !== '') $bpPackId .= ($bpPackId == '' ? '' : ',') . (int)$bpRow[1];
		}
	} else if (isset($_POST['txtSMId'])) {
		$bpSMId = preg_replace('/[^0-9,]/', '', $_POST['txtSMId']);
		$bpPackId = isset($_POST['txtPackId']) ? preg_replace('/[^0-9,]/', '', $_POST['txtPackId']) : '';
	}
	if ($bpSMId != '') {
		$bpRes = mysqli_query($connection, "select ifnull(Scmixer_LinkedRef,Scmixer_reference) from Scmixer left join Scmixer_linked on Scmixer_linked.Scmixer_id = Scmixer.Scmixer_id where Scmixer.Scmixer_id in ($bpSMId)");
		while ($bpRes && ($bpRow = mysqli_fetch_row($bpRes))) $bpSMRef .= ($bpSMRef == '' ? '' : ',') . $bpRow[0];
	}
	$bpH = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES); };
	$bpRes = mysqli_query($connection, 'select ifnull(showUnit2,0) from ProductionSetup');
	if ($bpRes && ($bpRow = mysqli_fetch_row($bpRes))) $bpShowUnit2 = (int)$bpRow[0];

}
echo "<input type='hidden' name='txtRef' value='$txtRef' >";
echo "<input type='hidden' name='txtJvFolio' value='$txtJvFolio' >";
echo "<input type='hidden' name='txtJvRef' value='$txtJvRef' >";

/* ===================== HEADER FIELDS ===================== */
// $fieldHtml   : visible field (label + control), placed by the access field setup
// $fieldHidden : what still has to be posted when that field is hidden in the setup
// $fieldSize   : default column size, used only while the field is not configured in the setup
$fieldHtml = array();
$fieldHidden = array();
$fieldSize = array();

$fieldHtml['asmref'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmref') . "&nbsp;" . asm_star($FieldArray, 'asmref', true) . "</span>
	<div class='field-control-wrap'><span class='$inputClass'>&nbsp;" . htmlspecialchars($txtRef, ENT_QUOTES) . "</span></div>";

if ($Module_PostToJournal == 1 && $Module_DirectStockPD == 1) {
	$fieldHtml['asmfolio'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmfolio') . asm_star($FieldArray, 'asmfolio') . "</span>
	<div class='field-control-wrap'><span class='$inputClass'>&nbsp;" . htmlspecialchars($txtJvFolio, ENT_QUOTES) . "</span></div>";
	$fieldHtml['asmjvref'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmjvref') . asm_star($FieldArray, 'asmjvref') . "</span>
	<div class='field-control-wrap'><span class='$inputClass'>&nbsp;" . htmlspecialchars($txtJvRef, ENT_QUOTES) . "</span></div>";
}

$fieldHtml['asmdate'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmdate') . "&nbsp;" . asm_star($FieldArray, 'asmdate', true) . "</span>
	<div class='field-control-wrap'><input type='text' name='txtDate' id='txtDate' value='$txtDate' maxlength='10' onBlur=checkDateFormat(this,$strt,$end) class='$inputClass par mydate'></div>";
$fieldHidden['asmdate'] = "<input type='hidden' name='txtDate' value='$txtDate'>";

$curr_options = "<option></option>";
while ($curf = mysqli_fetch_row($resultcurrency)) {
	$curr_options .= "<option " . ($txtCurr == $curf[0] ? " selected " : "") . " value='$curf[0]'>$curf[0] </option>";
}
$fieldHtml['asmcurr'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmcurr') . asm_star($FieldArray, 'asmcurr') . "</span>
	<div class='field-control-wrap'><select name='txtCurr' id='txtCurr' class='$inputClass' onchange='ChangeCurrency();'>$curr_options</select></div>";
$fieldHidden['asmcurr'] = "<input type='hidden' name='txtCurr' id='txtCurr' value='$txtCurr'>";

$vAddParam = '';
if ($PRODMODE !== 'SEMI' || $SubItem_Production == 1 || $SubItem_Production == 2)
	$vAddParam = "<img src='img/show.png' class='ml-1' onmouseover=\"style.cursor='hand'\" onclick=\"AddParamter('0', '$txtPrdId');\" title='" . $FieldArray['asmaddparam']['FieldLabel'] . "' height='15px' width='15px' style='cursor: pointer;'>";
$fieldHtml['asmitem'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmitem') . "&nbsp;" . asm_star($FieldArray, 'asmitem', true) . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input type='text' name='txtItemCodeFG' id='txtItemCodeFG' value='$txtItemCodeFG' onkeyup=\"AutoCompleteData(event,this.id,'txtItemCodeFG','txtItemDescFG','items');\" onkeydown=\"return kdItem(0,event);\" class='$inputClass asm-code-input' maxlength='20' onchange=\"CheckLookup('chkcodeexists','items','item_code',this.value,'lstItemCodeH'); GetItemProjCostCent(this.id,this.value,-1);\" />
		<input type='text' name='txtItemDescFG' id='txtItemDescFG' value='$txtItemDescFG' class='$inputClass asm-desc-input ml-1' onchange=\"CheckLookup('chkcodeexists','items','item_description',this.value,'lstItemDescH');\" onkeydown=\"return kdItem(1,event);\" />
		<span class='style1 ml-1'><img src='img/openlist.png' title='" . $FieldArray['asmselectitem']['FieldLabel'] . "' id='lstItemCodeH' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\"  onClick='showlistItemsH(1); ' /></span>
		<img src='img/openlist.png' title='" . $FieldArray['asmselectitem']['FieldLabel'] . "' id='lstItemDescH' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\"  onClick='showlistItemsDescH(1);' style='display:none;' />
		$vAddParam
	</div>";
$fieldHidden['asmitem'] = "<input type='hidden' name='txtItemCodeFG' id='txtItemCodeFG' value='$txtItemCodeFG'><input type='hidden' name='txtItemDescFG' id='txtItemDescFG' value='$txtItemDescFG'>";
$fieldSize['asmitem'] = 8;

$asmColorText = null;
if ($jobCardSource) $asmColorText = pjc_color_names($connection, (string)$jobCardSource['jobcard_color']);
elseif (trim((string)$txtPrdBatchNo) !== '' && trim((string)$txtItemCodeFG) !== '') {
	$asmColorRes = mysqli_query($connection, "SELECT IFNULL(productionjobcard_color,'') FROM productionjobcard WHERE productionjobcard_batchno='" . mysqli_real_escape_string($connection, $txtPrdBatchNo) . "' AND Item_Code='" . mysqli_real_escape_string($connection, $txtItemCodeFG) . "' AND productionjobcard_cancelleddate IS NULL AND " . proddiv_jc_pred('productionjobcard') . " ORDER BY productionjobcard_id DESC LIMIT 1");
	$asmColorRow = $asmColorRes ? mysqli_fetch_row($asmColorRes) : null;
	if ($asmColorRow) $asmColorText = pjc_color_names($connection, (string)$asmColorRow[0]);
}
if ($PRODMODE !== 'SEMI' && ($asmColorText === null || $asmColorText === '') && trim((string)$txtPrdBatchNo)!=='') {
    $batchColor = mysqli_query($connection,"SELECT DISTINCT a.Attribute_value FROM production p JOIN transactionattribute a ON a.transactiondt_id=p.Production_ID AND a.Transaction_type='PD' JOIN Colors col ON col.Color_Code=a.Attribute_code WHERE p.Production_BatchNo='" . mysqli_real_escape_string($connection,$txtPrdBatchNo) . "' AND " . prod_hdr_pred('SEMI','p') . " AND " . proddiv_prod_pred('p'));
    $batchNames=array(); while ($batchColor && ($bc=mysqli_fetch_row($batchColor))) $batchNames[]=$bc[0];
    if ($batchNames) $asmColorText=implode(', ',array_unique($batchNames));
}
if ($asmColorText !== null) {
	$fieldHtml['asmcolor'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmcolor') . "</span>
	<div class='field-control-wrap'><input type='text' value='" . htmlspecialchars($asmColorText, ENT_QUOTES) . "' class='$inputClass' readonly tabindex='-1'></div>";
	$fieldSize['asmcolor'] = 4;
}

// Job Card is a separate Production lookup, immediately before Item, not a wrapper for Item.
$jobCardHeaderHtml = '';
if ($FI_ProductionApp == 1) {
	$jobCardDisplay = $jobCardSource ? htmlspecialchars($jobCardSource['jobcard_reference'], ENT_QUOTES) : '';
	$jobCardHidden = "<input type='hidden' name='productionjobcard_id' value='" . ($jobCardSource ? (int)$jobCardId : 0) . "'>";
	$jobCardHeaderHtml = "<div class='row render-row'>"
		. "<div class='col-md-6 render-field-col field-col'><div class='field-row'>"
		. "<span class='style1'>" . asm_label($FieldArray, 'asmjobcard') . "</span>"
		. "<div class='field-control-wrap lookup-wrap'><input type='text' class='$inputClass' value='$jobCardDisplay' readonly>"
		. (empty($txtPrdId) ? "<img src='img/openlist.png' class='lookup-icon' alt='" . htmlspecialchars(asm_label($FieldArray, 'asmjobcard'), ENT_QUOTES) . "' onclick='asmOpenJobCard();'>" : '')
		. "</div></div></div></div>" . $jobCardHidden;
}

$fieldHtml['asmactualqty'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmactualqty') . asm_star($FieldArray, 'asmactualqty') . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input type='text'  name='txtPrdQty' id='txtPrdQty' value='$txtPrdQty' class='$inputClass' />
		<button type='button' class='btn-top btn-top-system asm-inline-btn ml-1' id='btnCalculateQty' name='btnCalculateQty' onclick='CalculateQty();return false;' title='" . $FieldArray['asmrecalc']['FieldLabel'] . "'>C</button>
	</div>";
$fieldHidden['asmactualqty'] = "<input type='hidden' name='txtPrdQty' id='txtPrdQty' value='$txtPrdQty'>";

if(($txtqtyill == '' || $txtqtyill == 0) && $txtPrdId != ''){

	$txtqtyill = ((float)$txtTotaldtQty != 0) ? ((float)$txtTotaldtIdealQty / (float)$txtTotaldtQty) * 100 : 0;
}
$fieldHtml['asmtotalqty'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmtotalqty') . asm_star($FieldArray, 'asmtotalqty') . "</span>
	<div class='field-control-wrap'><input type='text' readonly  value='$txtTotaldtQty' class='$inputClass'/></div>";
$fieldSize['asmtotalqty'] = 4;

$fieldHtml['asmwarehouse'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmwarehouse') . "&nbsp;" . asm_star($FieldArray, 'asmwarehouse', true) . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input type='text' name='txtWhCode' id='txtWhCode' value='$txtWhCode' class='$inputClass asm-code-input' maxlength='10' onchange=\"CheckLookup('chkcodeexists','warehouse','warehouse_code',this.value,'lstWarehouseCodeH');\" />
		<input type='text' name='txtWhDesc' id='txtWhDesc' value='$txtWhDesc' class='$inputClass asm-desc-input ml-1' onchange=\"CheckLookup('chkcodeexists','warehouse','warehouse_name',this.value,'lstWarehouseDescH');\" />
		<span class='style1 ml-1'><img src='img/openlist.png' title='" . $FieldArray['asmselectwarehouse']['FieldLabel'] . "' id='lstWarehouseCodeH' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\"  onClick='showlistWarehouseH(1); ' /></span>
		<img src='img/openlist.png' title='" . $FieldArray['asmselectitem']['FieldLabel'] . "' id='lstWarehouseDescH' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\"  onClick='showlistWarehouseDescH(1);' style='display:none;' />
	</div>";
$fieldHidden['asmwarehouse'] = "<input type='hidden' name='txtWhCode' id='txtWhCode' value='$txtWhCode'><input type='hidden' name='txtWhDesc' id='txtWhDesc' value='$txtWhDesc'>";
$fieldSize['asmwarehouse'] = 8;

if ($DisableIdeal == 0){

	if ($txtPrdQtyIdeal == '')
	$txtPrdQtyIdeal = $txtPrdQty;

	$txtWstQty = $txtPrdQtyIdeal - $txtPrdQty;

	// posted values (no visible control, as before)
	echo "<input type='hidden' name='txtPrdQtyIdeal'  id='txtPrdQtyIdeal' value='$txtPrdQtyIdeal' />";
	echo "<input type='hidden' name='txtWstQty' id='txtWstQty' value='$txtWstQty' readonly />";

	$fieldHtml['asmtotalideal'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmtotalideal') . asm_star($FieldArray, 'asmtotalideal') . "</span>
	<div class='field-control-wrap'><input type='text' readonly  value='$txtTotaldtIdealQty' class='$inputClass'/></div>";
}

$vYieldKeyup = '';
if ($Production_extraInfo == 1) $vYieldKeyup = " onkeyup=\"changePrice();\" ";
$asmYieldValue = (isset($txtTotaldtIdealQty) ? (float)$txtTotaldtIdealQty : 0) - (isset($txtTotaldtQty) ? (float)$txtTotaldtQty : 0);
$fieldHtml['asmyield'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmyield') . asm_star($FieldArray, 'asmyield') . "</span>
	<div class='field-control-wrap'><input type='text' readonly tabindex='-1' value='" . ((int)$DisableIdeal === 0 ? number_format($asmYieldValue,3) : '') . "' title='" . ((int)$DisableIdeal === 0 ? 'Recipe quantity minus actual quantity' : 'Shown when Disable Ideal is off in Production Setup') . "' class='$inputClass' ><input type='hidden' name='txtqtyill' id='txtqtyill' value='" . number_format($txtqtyill,3) . "'></div>";
$fieldHidden['asmyield'] = "<input type='hidden' name='txtqtyill' id='txtqtyill' value='" . number_format($txtqtyill,3) . "'>";

$fieldHtml['asmremark'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmremark') . asm_star($FieldArray, 'asmremark') . "</span>
	<div class='field-control-wrap'><input type='text' name='txtRemark' id='txtRemark' value='" . htmlspecialchars($txtRemark, ENT_QUOTES) . "'  class='$inputClass' maxlength='100' ></div>";
$fieldHidden['asmremark'] = "<input type='hidden' name='txtRemark' id='txtRemark' value='" . htmlspecialchars($txtRemark, ENT_QUOTES) . "'>";
$fieldSize['asmremark'] = 6;

if ($Production_extraInfo == 1) {
	$queryCalcQty = "select round(sum(Productiondt_Quantity)," . $DecimalBase . ") from temp_productiondt B inner join items A on A.item_code=B.Item_Code 
				where A.Group_code != 'PKG' and Production_ID = $txtPrdId;";
	$resCalcQty = mysqli_query($connection, $queryCalcQty);
	$rowCalcQty = mysqli_fetch_row($resCalcQty);
	$txttotalQty = 	$rowCalcQty[0];

	$fieldHtml['asmtotalqtyextra'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmtotalqtyextra') . asm_star($FieldArray, 'asmtotalqtyextra') . "</span>
	<div class='field-control-wrap'><input type='text' name='txttotalQty' id='txttotalQty'  readonly value='" . htmlspecialchars($txttotalQty, ENT_QUOTES) . "'  class='$inputClass' ></div>";
	$fieldHidden['asmtotalqtyextra'] = "<input type='hidden' name='txttotalQty' id='txttotalQty' value='" . htmlspecialchars($txttotalQty, ENT_QUOTES) . "'>";
}

if ($Module_Project == 1) {
	$fieldHtml['asmproject'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmproject') . "&nbsp;" . asm_star($FieldArray, 'asmproject', true) . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input class='$inputClass' type='text' name='txtProjectCode' id='txtProjectCode' value='$txtProjectCode' size='13' maxlength='20' onchange=\"CheckLookup('chkcodeexists','project','project_code',this.value,'lstProjectCodeH');\" />
		<span class='style1 ml-1'><img src='img/openlist.png' title='" . $FieldArray['asmselectproject']['FieldLabel'] . "' id='lstProjectCodeH' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\" onClick='showlistProject(1); '  /></span>
	</div>";
	$fieldHidden['asmproject'] = "<input type='hidden' name='txtProjectCode' id='txtProjectCode' value='$txtProjectCode' />";
	$fieldSize['asmproject'] = 4;
} else {
	echo "<input type='hidden' name='txtProjectCode' id='txtProjectCode' value='$txtProjectCode' />";
}

if ($Module_CostCenter == 1 && $ShowCostCentLayout == 1) {
	$fieldHtml['asmcostcent'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmcostcent') . "&nbsp;" . asm_star($FieldArray, 'asmcostcent', true) . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input class='$inputClass' type='text' name='txtCostCentCode' id='txtCostCentCode' value='$txtCostCentCode' maxlength='20' onchange=\"CheckLookup('chkcodeexists','costcent','costcent_code',this.value,'lstCostCentCodeH');\" />
		<span class='style1 ml-1'><img src='img/openlist.png' title='" . $FieldArray['asmselectcostcent']['FieldLabel'] . "' id='lstCostCentCodeH' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\"  onClick='showlistCostcenter(1); ' /></span>
	</div>";
	$fieldHidden['asmcostcent'] = "<input type='hidden' name='txtCostCentCode' id='txtCostCentCode' value='$txtCostCentCode' />";
} else {
	echo "<input type='hidden' name='txtCostCentCode' id='txtCostCentCode' value='$txtCostCentCode' />";
}

if ($Module_ExpireDate == 1 || $Module_Sorderproduction == 1) {
	$fieldHtml['asmmixer'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmmixer') . asm_star($FieldArray, 'asmmixer') . "</span>
	<div class='field-control-wrap'><input type='text' name='txtPrdMixer' id='txtPrdMixer' value='" . htmlspecialchars($txtPrdMixer, ENT_QUOTES) . "'  maxlength='40' class='$inputClass' ></div>";
	$fieldHidden['asmmixer'] = "<input type='hidden' name='txtPrdMixer' id='txtPrdMixer' value='" . htmlspecialchars($txtPrdMixer, ENT_QUOTES) . "'>";

	$fieldHtml['asmsize'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmsize') . asm_star($FieldArray, 'asmsize') . "</span>
	<div class='field-control-wrap'><input type='text' name='txtPrdSize' id='txtPrdSize' value='" . htmlspecialchars($txtPrdSize, ENT_QUOTES) . "'  maxlength='40' class='$inputClass' ></div>";
	$fieldHidden['asmsize'] = "<input type='hidden' name='txtPrdSize' id='txtPrdSize' value='" . htmlspecialchars($txtPrdSize, ENT_QUOTES) . "'>";
} else {
	echo "<input type='hidden' name='txtPrdMixer' value='$txtPrdMixer'>";
	echo "<input type='hidden' name='txtPrdSize' value='$txtPrdSize'>";
}

if ($Module_Sorderproduction == 1) {
	$fieldHtml['asmclient'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmclient') . asm_star($FieldArray, 'asmclient') . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input type='text'   name='txtClientCode' id='txtClientCode' value='$txtClientCode'  class='$inputClass asm-code-input' maxlength='10'  />
		<input type='text' name='txtclientname' id='txtclientname' value='$txtclientname' class='$inputClass asm-desc-input ml-1'>
		<span class='style1 ml-1'><img src='img/openlist.png' title='" . $FieldArray['asmselectclient']['FieldLabel'] . "' id='lstClientCodeH' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\"  onClick='showlistClient(1); ' /></span>
	</div>";
	$fieldHidden['asmclient'] = "<input type='hidden' name='txtClientCode' id='txtClientCode' value='$txtClientCode'><input type='hidden' name='txtclientname' id='txtclientname' value='$txtclientname'>";
	$fieldSize['asmclient'] = 6;
} else
	echo "<input type='hidden'   name='txtClientCode' id='txtClientCode' value='' maxlength='10'  />";

// expire date is posted in both cases, as before
echo "<input type='hidden' name='txtPrdExpireDate' value='$txtPrdExpireDate'>";
// The batch number is always shown: the whole production cycle follows it.
	$fieldHtml['asmbatchno'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmbatchno') . asm_star($FieldArray, 'asmbatchno') . "</span>
	<div class='field-control-wrap'><input type='text' name='txtPrdBatchNo' id='txtPrdBatchNo' value='" . htmlspecialchars($txtPrdBatchNo, ENT_QUOTES) . "'  maxlength='40' class='$inputClass'  ></div>";
	$fieldHidden['asmbatchno'] = "<input type='hidden' name='txtPrdBatchNo' id='txtPrdBatchNo' value='" . htmlspecialchars($txtPrdBatchNo, ENT_QUOTES) . "'>";

$asmPackSf = '';
if ($PRODMODE !== 'SEMI' && !$jobCardSource) {
	if ($txtPrdId == '') {
		if ($asmSemiBatchHidden !== '' && !empty($sbHdr)) $asmPackSf = (string)$sbHdr[4];
	} elseif (trim((string)$txtPrdBatchNo) !== '') {
		$asmSfQ = mysqli_query($connection, "SELECT p.Item_Code FROM production p WHERE p.Production_BatchNo='" . mysqli_real_escape_string($connection, trim((string)$txtPrdBatchNo)) . "' AND " . prod_hdr_pred('SEMI', 'p') . " AND " . proddiv_prod_pred('p') . " LIMIT 1");
		$asmSfR = $asmSfQ ? mysqli_fetch_row($asmSfQ) : null;
		if ($asmSfR) $asmPackSf = (string)$asmSfR[0];
	}
}
$asmPackFlow = ($asmPackSf !== '');
if ($PRODMODE !== 'SEMI' && $FI_ProductionApp == 1 && !$jobCardSource)
	$fieldHtml['asmbatchno'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmbatchno') . asm_star($FieldArray, 'asmbatchno') . "</span>
	<div class='lookup-wrap field-control-wrap'><input type='text' name='txtPrdBatchNo' id='txtPrdBatchNo' value='" . htmlspecialchars($txtPrdBatchNo, ENT_QUOTES) . "' maxlength='40' class='$inputClass'>
		<img src='img/openlist.png' class='ml-1' title='Select Semi Batch' width='20' height='20' border='0' style='cursor:pointer' onclick='asmOpenSemiBatch();'></div>";
if ($asmPackFlow) {
	$packOpts = asm_pack_options($connection, $asmPackSf, insertMySQLDate($txtDate));
	$optHtml = "<option value=''>" . ($packOpts === null ? 'The packing options could not be read' : (count($packOpts) ? 'Select the finished item / packaging' : 'No match: select the finished item with the item lookup')) . "</option>";
	$fgSel = strtoupper(trim((string)$txtItemCodeFG));
	foreach ((array)$packOpts as $o) {
		$why = $o['kind'] === 'recipe' ? 'recipe uses ' . $asmPackSf : ($o['kind'] === 'template' ? 'packaging recipe' : ($o['kind'] === 'other' ? 'recipe uses ' . $o['other'] . ', another product' : 'no packaging recipe'));
		$pk = count($o['pack']) ? implode(' + ', array_unique($o['pack'])) : '';
		$optHtml .= "<option value='" . htmlspecialchars($o['code'], ENT_QUOTES) . "' data-desc='" . htmlspecialchars($o['desc'], ENT_QUOTES) . "' data-kind='" . $o['kind'] . "'"
			. ($o['kind'] === 'other' ? ' disabled' : '') . (strtoupper($o['code']) === $fgSel ? ' selected' : '') . ">"
			. htmlspecialchars($o['code'] . ' - ' . $o['desc'] . ($pk !== '' ? ' | ' . $pk : '') . ' (' . $why . ')', ENT_QUOTES) . "</option>";
	}
	$fieldHtml['asmpackoption'] = "
	<span class='style1'>Packing option</span>
	<div class='field-control-wrap'><select id='asmPackOption' class='$inputClass' onchange='asmPickPackOption(this);'>$optHtml</select></div>";
}

if ($Module_ExpireDate == 1 || $Module_Sorderproduction == 1) {
	$fieldHtml['asmprodunit'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmprodunit') . asm_star($FieldArray, 'asmprodunit') . "</span>
	<div class='field-control-wrap'><input type='text' name='txtPrdUnit' id='txtPrdUnit' value='" . htmlspecialchars($txtPrdUnit, ENT_QUOTES) . "'  maxlength='40' class='$inputClass' ></div>";
	$fieldHidden['asmprodunit'] = "<input type='hidden' name='txtPrdUnit' id='txtPrdUnit' value='" . htmlspecialchars($txtPrdUnit, ENT_QUOTES) . "'>";
} else {
	echo "<input type='hidden' name='txtPrdUnit' value='$txtPrdUnit'>";
}

// Add non Stock Item to detail
if ($showNonStockItem == '1' && $txtPrdId != '') {
	$fieldHtml['asmnonstock'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmnonstock') . asm_star($FieldArray, 'asmnonstock') . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input type='text' name='itemnCode_NonStock' id='itemnCode_NonStock' value='" . htmlspecialchars($itemnCode_NonStock, ENT_QUOTES) . "'  class='$inputClass asm-code-input' maxlength='20' >
		<input type='text' name='itemndesc_NonStock' id='itemndesc_NonStock' value='" . htmlspecialchars($itemndesc_NonStock, ENT_QUOTES) . "'  class='$inputClass asm-desc-input ml-1' >
		<span class='style1 ml-1'><img src='img/openlist.png' title='" . $FieldArray['asmselectnonstock']['FieldLabel'] . "' width='20' height='20' onMouseOver=\"style.cursor='hand'\" onclick=\"showlistNonStockItems();\"></span>
	</div>";
	$fieldHidden['asmnonstock'] = "<input type='hidden' name='itemnCode_NonStock' id='itemnCode_NonStock' value='" . htmlspecialchars($itemnCode_NonStock, ENT_QUOTES) . "'><input type='hidden' name='itemndesc_NonStock' id='itemndesc_NonStock' value='" . htmlspecialchars($itemndesc_NonStock, ENT_QUOTES) . "'>";
	$fieldSize['asmnonstock'] = 6;

	$fieldHtml['asmnonstockper'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmnonstockper') . asm_star($FieldArray, 'asmnonstockper') . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input type='text' name='nonStockPer' id='nonStockPer' value='" . htmlspecialchars($nonStockPer, ENT_QUOTES) . "' class='$inputClass'>
		<button type='button' class='btn-top btn-top-system ml-1' id='btnAddItem' name='btnAddItem' title='" . $FieldArray['asmbtnadditemtip']['FieldLabel'] . "' onclick=\"addNonStock();\" ><i class='fa fa-plus'></i><span>" . $FieldArray['asmbtnadditem']['FieldLabel'] . "</span></button>
	</div>";
	$fieldHidden['asmnonstockper'] = "<input type='hidden' name='nonStockPer' id='nonStockPer' value='" . htmlspecialchars($nonStockPer, ENT_QUOTES) . "'>";
	$fieldSize['asmnonstockper'] = 6;
} else echo "<input type='hidden' name='itemnCode_NonStock' id='itemnCode_NonStock' value=''>";

/* ===================== Module_BiscuitPacking: header fields (same registry as the other fields) ===================== */
if ($Module_BiscuitPacking == 1) {
	if (empty($FieldArray['asmscmixer']['FieldLabel']))    $FieldArray['asmscmixer']['FieldLabel']    = 'Schedule Mixer';
	if (empty($FieldArray['asmshift']['FieldLabel']))      $FieldArray['asmshift']['FieldLabel']      = 'Shift';
	if (empty($FieldArray['asmunit2total']['FieldLabel'])) $FieldArray['asmunit2total']['FieldLabel'] = 'Unit2 Total Qty';
	if (empty($FieldArray['asmdirectcost']['FieldLabel'])) $FieldArray['asmdirectcost']['FieldLabel'] = 'Direct Cost';

	$fieldHidden['asmscmixer'] = "<input type='hidden' name='txtSMId' id='txtSMId' value='" . $bpH($bpSMId) . "'><input type='hidden' name='txtPackId' id='txtPackId' value='" . $bpH($bpPackId) . "'>";
	$fieldHtml['asmscmixer'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmscmixer') . asm_star($FieldArray, 'asmscmixer') . "</span>
	<div class='field-control-wrap lookup-wrap'><input type='text' name='txtSMRef' id='txtSMRef' value='" . $bpH($bpSMRef) . "' readonly class='$inputClass' maxlength='60'>
		" . ($bpPid == '' ? "<img src='img/openlist.png' class='lookup-icon' alt='" . $bpH(asm_label($FieldArray, 'asmscmixer')) . "' onclick='bpLoadSM();'>" : '') . "
	</div>" . $fieldHidden['asmscmixer'];
	$fieldSize['asmscmixer'] = 8;

	$fieldHidden['asmshift'] = "<input type='hidden' name='txtShift' id='txtShift' value='" . $bpH($bpShift) . "'>";
	$fieldHtml['asmshift'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmshift') . asm_star($FieldArray, 'asmshift') . "</span>
	<div class='field-control-wrap'><input type='text' name='txtShift' id='txtShift' value='" . $bpH($bpShift) . "' class='$inputClass' maxlength='20'></div>";
	$fieldSize['asmshift'] = 4;

	$fieldHidden['asmunit2total'] = "<input type='hidden' name='txtUnit2TotQty' id='txtUnit2TotQty' value='" . $bpH($bpUnit2Tot) . "'>";
	$fieldHtml['asmunit2total'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmunit2total') . asm_star($FieldArray, 'asmunit2total') . "</span>
	<div class='field-control-wrap'><input type='text' name='txtUnit2TotQty' id='txtUnit2TotQty' value='" . $bpH($bpUnit2Tot) . "' readonly tabindex='-1' class='$inputClass'></div>";
	$fieldSize['asmunit2total'] = 4;

	$fieldHtml['asmdirectcost'] = "
	<span class='style1'>" . asm_label($FieldArray, 'asmdirectcost') . asm_star($FieldArray, 'asmdirectcost') . "</span>
	<div class='lookup-wrap field-control-wrap'>
		<input type='text' name='txtDirectCost' id='txtDirectCost' value='" . $bpH($bpDirectCost) . "' readonly tabindex='-1' class='$inputClass' />
		<button type='button' class='btn-top btn-top-system asm-inline-btn ml-1' id='btnClaculCost' name='btnClaculCost' onclick='bpCalcCost();return false;' title='Recalculate Direct Cost'>C</button>
	</div>";
	$fieldHidden['asmdirectcost'] = "<input type='hidden' name='txtDirectCost' id='txtDirectCost' value='" . $bpH($bpDirectCost) . "'>";
	$fieldSize['asmdirectcost'] = 4;
}

/* ===================== render (access field setup order / sizes / hidden) ===================== */
if ($jobCardHeaderHtml !== '') {
	$fieldHtml['asmjobcard'] = "<span class='style1'>" . asm_label($FieldArray, 'asmjobcard') . "</span>"
		. "<div class='field-control-wrap lookup-wrap'><input type='text' class='$inputClass' value='$jobCardDisplay' readonly>"
		. (empty($txtPrdId) ? "<img src='img/openlist.png' class='lookup-icon' alt='Select Job Card' onclick='asmOpenJobCard();'>" : '')
		. "</div>" . $jobCardHidden;
	$fieldHidden['asmjobcard'] = $jobCardHidden;
}
asm_render_fields($connection, $fieldHtml, $fieldHidden, $fieldSize);
if ($asmPackFlow) echo "<div id='asmPackNote' class='topbar-message' role='alert' style='display:none;margin:4px 0'></div>";


//start material by project box
if($mat_project == ''){
	$mat_project = $txtProjectCode;
	$q="Select project_name from project where project_code = '$mat_project'";
    $res = mysqli_query( $connection,$q);
	$row = mysqli_fetch_array($res);
	$txtProjectName = $row[0];

	$mat_projectdesc = $txtProjectName;
}
if($mat_warehouse == ''){
	$mat_warehouse = $txtWhCode;
	$mat_warehousedesc = $txtWhDesc;

}
echo "<div id='matbox'>
	<div class='delivery-popup-header'>
		<div class='delivery-popup-title'>" . $FieldArray['asmmatboxtitle']['FieldLabel'] . "</div>
		<button type='button' class='btn-top btn-top-danger' onclick=\"closeMatWin(); return false;\" title='" . $FieldArray['btnclosepopup']['FieldLabel'] . "'><i class='fa fa-times'></i></button>
	</div>
	<div class='delivery-popup-body'>
		<div class='row no-gutters mx-0'>
			<div class='col-md-12 px-2 field-col'><div class='field-row mb-2'><span class='style1'>" . asm_label($FieldArray, 'asmitem') . "</span>
				<div class='col-md lookup-wrap p-0'>
					<input type='text' readonly name='mat_item' id='mat_item' value='$txtItemCodeFG'  class='$inputClass asm-code-input' />
					<input type='text' readonly name='mat_itemdesc' id='mat_itemdesc' value='$txtItemDescFG' class='$inputClass asm-desc-input ml-1' onchange=\"CheckLookup('chkcodeexists','items','item_description',this.value,'lstItemDescH');\" onkeydown=\"return kdItem(1,event);\" />
				</div></div></div>
			<div class='col-md-12 px-2 field-col'><div class='field-row mb-2'><span class='style1'>" . asm_label($FieldArray, 'asmproject') . "</span>
				<div class='col-md lookup-wrap p-0'>
					<input type='text' name='mat_project' id='mat_project' value='$mat_project'  class='$inputClass asm-code-input'>
					<input type='text' name='mat_projectdesc' id='mat_projectdesc' value='$mat_projectdesc'  class='$inputClass asm-desc-input ml-1'>
					<span class='style1 ml-1'><img src='img/openlist.png' title='" . $FieldArray['asmselectproject']['FieldLabel'] . "' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\"  onClick=\"showMatProject();\" /></span>
				</div></div></div>
			<div class='col-md-12 px-2 field-col'><div class='field-row mb-2'><span class='style1'>" . asm_label($FieldArray, 'asmwarehouse') . "</span>
				<div class='col-md lookup-wrap p-0'>
					<input type='text' name='mat_warehouse' id='mat_warehouse' value='$mat_warehouse' class='$inputClass asm-code-input'>
					<input type='text' name='mat_warehousedesc' id='mat_warehousedesc' value='$mat_warehousedesc' class='$inputClass asm-desc-input ml-1'>
					<span class='style1 ml-1'><img src='img/openlist.png' title='" . $FieldArray['asmselectwarehouse']['FieldLabel'] . "' width='20' height='20' border='0' onMouseOver=\"style.cursor='hand'\"  onClick=\"showMatWarehouse(1);\" /></span>
				</div></div></div>
			<div class='col-md-12 px-2 field-col'><div class='field-row mb-2'><span class='style1'>" . $FieldArray['asmtransincluded']['FieldLabel'] . "</span>
				<div class='col-md lookup-wrap p-0'><input type='checkbox' name='chk_tr' id='chk_tr' value='1' checked onclick=\"setTrans('TR');\"><span class='style1 ml-1'>" . $FieldArray['asmtransfer']['FieldLabel'] . "</span></div></div></div>
			<div class='col-md-12 px-2 text-center'>";
if($FI_ProductionApp == 1)
echo"<button type='button' class='btn-top btn-top-system' id='btnLoad' name='btnLoad' title='" . $FieldArray['asmbtnloadmatproj']['FieldLabel'] . "' onclick=\"LoadMaterialProj('$Module_Project', '$Module_RestrictProjCost', '$Module_CostCenter', '$Module_RestrictCost');return false;\" ><i class='fa fa-undo'></i><span>" . $FieldArray['asmbtnloadmatproj']['FieldLabel'] . "</span></button>";
echo "		</div>
		</div>
	</div>
</div>";


echo "</div>"; // end col-md-custom-big


$Parameters = array();
$Parameters['Module_Pack'] = $Module_Pack;
$Parameters['Module_DoubleUnit'] = $Module_DoubleUnit;
$Parameters['Module_BiscuitPacking'] = $Module_BiscuitPacking;
$Parameters['showUnit2'] = $bpShowUnit2;
$Parameters['Module_Project'] = $Module_Project;
$Parameters['Module_CostCenter'] = $Module_CostCenter;
$Parameters['Module_ProjectDt'] = $Module_ProjectDt;
$Parameters['Module_CostCenterDt'] = $Module_CostCenterDt;
$Parameters['Module_RestrictProjCost'] = $Module_RestrictProjCost;
$Parameters['Module_RestrictCost'] = $Module_RestrictCost;
$Parameters['ShowCostCentLayout'] = $ShowCostCentLayout;
$Parameters['ShowProjectLayout'] = $ShowProjectLayout;
$Parameters['Module_SerialNo'] = $Module_SerialNo;
$Parameters['Module_ExpireDate'] = $Module_ExpireDate;
$Parameters['DecimalBase'] = $DecimalBase;
$Parameters['Base1'] = $base1;
$Parameters['Base2'] = $base2;
$Parameters['DisableIdeal'] = $DisableIdeal;
$Parameters['Module_Heatno'] = $Module_Heatno;
$Parameters['Actual_Zero'] = $Actual_Zero;

$Parameters['SetupDftWareHouse'] 	= $SetupDftWareHouse;
$Parameters['defaultwarehouse']  	= $defaultwarehouse;
$Parameters['FI_ShowCostPrice']  	= $FI_ShowCostPrice;

$Parameters['txtDate'] 		   		= $txtDate;
$Parameters['txtCurrCode']     		= $txtCurr;
$Parameters['actionmode']     		= $actionmode;
$Parameters['ShowStage']     		= $ShowStage;
$Parameters['ShowAdditions']     	= $ShowAdditions;
$Parameters['Production_extraInfo'] = $Production_extraInfo;
$Parameters['Load_AllMaterial']     = $Load_AllMaterial;
//session_unregister("gass_parameters");
//$_SESSION['gass_parameters'] = '';
$_SESSION['gass_parameters'] = $Parameters;


/* ===================== SUMMARY (same card as Form_Delivery.php) ===================== */
echo "<div class='col-md-custom-small bg-d-2 delivery-summary-card'>";
echo "  <div class='delivery-summary-title'><i class='fa fa-calculator'></i><span>" . $FieldArray['asmsummary']['FieldLabel'] . "</span></div>";
echo "  <div id='totals' class='summary-totals-wrap'>";
ShowAssembleTotals($connection, $txtPrdId, $_SESSION['gass_parameters'], $_SESSION['gass_arrayaccess']);
echo "  </div>";
echo "</div>";

echo "</div>"; // end row
echo "</div>"; // end container-fluid

if (empty($Module_CostCenter)) $Module_CostCenter = 0;
if (empty($Module_Sorderproduction)) $Module_Sorderproduction = 0;
if (empty($Load_AllMaterial)) $Load_AllMaterial = 0;

/* ===================== GRID TOOLBAR (same as Form_Delivery.php) ===================== */
echo "<div class='topbar' id='gridToolbar'>";
echo "  <div class='topbar-center'>";

// Allow a Job Card import to be retried if its pending header exists but it has no detail rows.
$canRetryJobCard = false;
if ($jobCardSource && $jobCardId > 0 && $txtPrdId != '') {
    $retryProductionId = (float)$txtPrdId;
    $retryQuery = mysqli_query($connection, "SELECT COUNT(*) FROM temp_productiondt WHERE Production_ID=$retryProductionId");
    if ($retryQuery) {
        $retryRow = mysqli_fetch_row($retryQuery);
        $canRetryJobCard = ((int)$retryRow[0] === 0);
    }
}
// Semi Production loads the item's own recipe automatically, so there is no Load Recipe button (kept only to retry an empty Job Card import).
$semiAutoLoad = ($PRODMODE === 'SEMI' && !$canRetryJobCard);
if (!$semiAutoLoad && !$asmPackFlow) {
echo "<button type='button' id='btnLoad' name='btnLoad' ";
if ($txtPrdId != '' && !$canRetryJobCard)
echo " disabled ";
echo " onclick='LoadMaterials($Module_RestrictProjCost, $Module_RestrictCost, $Module_Project, $Module_CostCenter, $i_expire, $Module_ExpireDate,$Module_Sorderproduction,0);return false;' title='" . $FieldArray['asmbtnloadmattip']['FieldLabel'] . "' class='btn-top btn-top-system'><i class='fa fa-undo'></i><span>" . ($canRetryJobCard ? 'Retry Job Card Materials' : $FieldArray['asmbtnloadmat']['FieldLabel']) . "</span></button>";

if ($Load_AllMaterial == 1)
echo "<button type='button' id='btnLoad' name='btnLoad' " . ($txtPrdId != '' ? 'disabled' : '') . " onclick='LoadMaterials($Module_RestrictProjCost, $Module_RestrictCost, $Module_Project, $Module_CostCenter, $i_expire, $Module_ExpireDate,$Module_Sorderproduction,1);return false;' title='" . $FieldArray['asmbtnloadallmattip']['FieldLabel'] . "' class='btn-top btn-top-system'><i class='fa fa-undo'></i><span>" . $FieldArray['asmbtnloadallmat']['FieldLabel'] . "</span></button>";
}

echo "<button type='button' class='btn-top btn-top-system' id='btnLoad' name='btnLoad' title='" . $FieldArray['asmbtnloadmatproj']['FieldLabel'] . "' onclick=\"OpenMaterialProj();return false;\" ><i class='fa fa-undo'></i><span>" . $FieldArray['asmbtnloadmatproj']['FieldLabel'] . "</span></button>";

if ($FI_ProductionApp == 1 && $Module_SerialNo == 1 && $txtItemWithSerialNo == 1 && $txtPrdId != '')
echo "<button type='button' class='btn-top btn-top-system' id='btnAddSerial' name='btnAddSerial' onclick='AddSerial(); return false;' title='" . $FieldArray['asmbtnaddserialtip']['FieldLabel'] . "'><i class='fa fa-plus'></i><span>" . $FieldArray['asmbtnaddserial']['FieldLabel'] . "</span></button>";
if ($Production_extraInfo == 1 && $txtPrdId != '')
echo "<button type='button' class='btn-top btn-top-system' id='btnXtraInfo' name='btnXtraInfo' onclick='AddInfo($txtPrdId); return false;' title='" . $FieldArray['asmbtnqatip']['FieldLabel'] . "'><i class='fa fa-plus'></i><span>" . $FieldArray['asmbtnqa']['FieldLabel'] . "</span></button>";
if ($Module_BiscuitPacking == 1 && $txtPrdId != '') {
	echo "<button type='button' class='btn-top btn-top-system' id='btnConsump' name='btnConsump' onclick='bpAddConsumption(); return false;' title='Consumption'><i class='fa fa-bolt'></i></button>";
	echo "<button type='button' class='btn-top btn-top-system' id='btnAtt' name='btnAtt' onclick='bpOpenAttribute(); return false;' title='Attributes'><i class='fa fa-tags'></i></button>";
}
if ($Module_BiscuitPacking == 1) {
	echo "<script>
	function bpLoadSM(){
		window.open('Form_LoadJobCardByPack.php?option=5', 'Form_LoadJobCardByPack', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=yes,width=1150,height=600,top=100,left=10');
	}
	function bpSelectSM(id, packId){
		var x = document.production;
		if (!x || !x.txtSMId) return false;
		x.txtSMId.value = id;
		x.txtPackId.value = packId;
		x.action = x.getAttribute('data-home') || 'Form_Assemble.php';
		x.submit();
		return true;
	}
	function bpAddConsumption(){
		var x = document.production;
		if (!x.txtPrdId.value) { alert('Save the production first'); return; }
		window.open('Form_Consumption.php?FormType=A&txtPrdId=' + encodeURIComponent(x.txtPrdId.value), 'Form_Consumption', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=yes,width=960,height=600,top=100,left=10');
	}
	function bpOpenAttribute(){
		var x = document.production;
		var itemCode = x.txtItemCodeFG ? x.txtItemCodeFG.value : '';
		if (itemCode == '') { alert('Choose Item Code first!'); return; }
		var types = x.txtRemark ? x.txtRemark.value : '';
		window.open('SetAttribute.php?dtid=' + encodeURIComponent(x.txtPrdId.value) + '&porderid=' + encodeURIComponent(x.txtPrdId.value) + '&Transtype=' + encodeURIComponent(types) + '&itemCode=' + encodeURIComponent(itemCode) + '&attr=assemble&parent=1', 'Upload', 'toolbar=no,location=no,status=yes,menubar=no,scrollbars=yes,resizable=yes,width=700,height=450,top=100,left=100');
	}
	function bpUnit2Totals(index, dec){
		var x = document.production;
		var SPrdDtId = document.getElementById('prddtid['+index+']') ? document.getElementById('prddtid['+index+']').value : '';
		var u2val = document.getElementById('itemunit2val['+index+']').value;
		var qty = document.getElementById('prddtquantity['+index+']').value;
		var xmlhttp = getXMLHttpRequest();
		xmlhttp.onreadystatechange = function(){
			if (xmlhttp.readyState==4 && xmlhttp.status==200) {
				var data = xmlhttp.responseText.split('[BRK]');
				document.getElementById('itemunit2qty['+index+']').value = parseFloat(u2val*qty) || 0;
				if (x.txtUnit2TotQty) x.txtUnit2TotQty.value = (parseFloat(data[1]) || 0).toFixed(dec);
				if (x.txtqtyill) x.txtqtyill.value = (parseFloat(data[2]) || 0).toFixed(dec);
			}
		};
		xmlhttp.open('GET','Form_Assemble_Actions.php?mode=calculateQty2&SPrdId='+encodeURIComponent(x.txtPrdId.value)+'&SPrdDtId='+encodeURIComponent(SPrdDtId)+'&itemunit2val='+encodeURIComponent(u2val)+'&prddtquantity='+encodeURIComponent(qty)+'&txtPrdQty='+encodeURIComponent(x.txtPrdQty.value)+'&itemcode='+encodeURIComponent(document.getElementById('itemcode['+index+']').value));
		xmlhttp.send();
	}
	function calculateNewQuantity(index, dec){ bpUnit2Totals(index, dec); }
	function getUnit2Info(index, dec){
		var itemCode = document.getElementById('itemcode['+index+']').value;
		var xmlhttp = getXMLHttpRequest();
		xmlhttp.onreadystatechange = function(){
			if (xmlhttp.readyState==4 && xmlhttp.status==200) {
				var data = xmlhttp.responseText.split('[BRK]');
				document.getElementById('itemunit2['+index+']').value = data[1];
				document.getElementById('itemunit2val['+index+']').value = data[2];
				bpUnit2Totals(index, dec);
			}
		};
		xmlhttp.open('GET','Form_Assemble_Actions.php?mode=getUnit2Info&item_code='+encodeURIComponent(itemCode));
		xmlhttp.send();
	}
	function bpCalcCost(){
		var x = document.production;
		if (!x.txtPrdId.value) { alert('Save the production first'); return; }
		x.action = 'Form_Assemble_Actions.php?mode=changeCost&mainmode=' + encodeURIComponent(x.mainaction.value) + '&SPrdId=' + encodeURIComponent(x.txtPrdId.value) + '&txtSMId=' + encodeURIComponent(x.txtSMId.value) + '&txtItemCodeFG=' + encodeURIComponent(x.txtItemCodeFG ? x.txtItemCodeFG.value : '');
		x.submit();
	}
	</script>";
}
echo "  </div>";
echo "  <div class='topbar-actions'>";
echo "<div id='asm-row-context' class='detail-row-context'>
	<span class='btn-top btn-top-ghost'><span>Warehouse Qty:</span> <strong id='asm-topbar-existingqty'>0.00</strong></span>
	<span class='btn-top btn-top-ghost'><span>Booking Qty:</span> <strong id='asm-topbar-bookingqty'>0.00</strong></span>
	<span class='btn-top btn-top-ghost'><span>Available Qty:</span> <strong id='asm-topbar-availableqty'>0.00</strong></span>
</div>";
echo "<script type='text/javascript'>

function asmRowIndex(el) {
	while (el && el !== document) {
		if (el.id) { var m = String(el.id).match(/\[(\d+)\]/); if (m) return m[1]; }
		el = el.parentNode;
	}
	return null;
}
function asmShowRowQty(i) {
	if (i === null) return;
	[['existingqty', 'asm-topbar-existingqty'], ['bookingqty', 'asm-topbar-bookingqty'], ['availableqty', 'asm-topbar-availableqty']].forEach(function (p) {
		var src = document.getElementById(p[0] + '[' + i + ']'), dst = document.getElementById(p[1]);
		if (dst) dst.textContent = (src && src.value !== '') ? src.value : '0.00';
	});
}
document.addEventListener('focusin', function (e) { asmShowRowQty(asmRowIndex(e.target)); });
document.addEventListener('click', function (e) {
	var row = e.target && e.target.closest ? e.target.closest('.table-focus-g1') : null;
	if (row) asmShowRowQty(asmRowIndex(row));
});
</script>";
echo "  </div>";
echo "</div>";
if ($canRetryJobCard) {
    echo "<div class='topbar-message' role='alert'>No Job Card raw materials were imported into this pending production. Click Retry Job Card Materials; if stock or setup prevents loading, the reason will be displayed.</div>";
}

echo "   <div class='row no-gutters'>
		<div class='col-md-12'>";
echo "	<div id='datagrid' class='grid'>";

//Show Items Grid
ShowAssembleDtGrid($connection, 'ASS', $txtPrdId, $_SESSION['gass_parameters'], $_SESSION['gass_arrayaccess'], 'ProductionDt.ProductionDt_ID', '', '', '', '', '', '', '');

echo "	  </div>";
echo "   </div></div>";


echo "</div>"; // end form-rtl-page


if ($actionmode == "post" && $PrPrdId != '') {
	echo '<script type="text/javascript" language="javascript">';

	if ($Login_FastPrint == 1 && $FI_Preview == 1)
		echo ' PrintProduction(\'' . $PrPrdId . '\', \'' . $PrPrdRef . '\', \'' . $FI_Print . '\'); ';

	echo ' ClearPage1(); ';
	echo '</script>';
}

if ($jobCardSource && empty($txtPrdId) && !empty($_GET['load_jobcard'])) {
	// Import once the form exists. Leave the selection URL intact if validation blocks submission.
	echo "<script>(function() {"
		. "function importJobCard() {"
		. "var f = document.forms['production'];"
		. "if (!f || !f.elements['productionjobcard_id'] || !f.elements['productionjobcard_id'].value) {"
		. "alert('Job Card import could not start: the production form or Job Card ID is missing.'); return; }"
		. "if (f.txtPrdId.value) return;"
		. "try {"
		. "f.action = 'Form_Assemble_Actions.php?mode=loadmaterials&mainmode=' + encodeURIComponent(f.mainaction.value) + '&SPrdId=' + encodeURIComponent(f.txtPrdId.value) + '&loadAllMaterial=0';"
		. "HTMLFormElement.prototype.submit.call(f);"
		. "} catch (err) { alert('Job Card import failed: ' + err.message); }"
		. "}"
		. "if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', importJobCard);"
		. "else importJobCard();"
		. "})();</script>";
}

$autoLoadArgs = implode(', ', array((int)$Module_RestrictProjCost, (int)$Module_RestrictCost, (int)$Module_Project,
	(int)$Module_CostCenter, (int)$i_expire, (int)$Module_ExpireDate, (int)$Module_Sorderproduction, 0));
echo "<script>var ASM_LOAD_ARGS = [$autoLoadArgs];" . ($asmPackFlow ? " document.production.setAttribute('data-packflow', '1');" : '') . "</script>";
// Semi Production: loading the item's own recipe is automatic - no Load Recipe step.
// Runs once an eligible item, warehouse and a positive quantity are on the header of a new document.
if ($PRODMODE === 'SEMI' && empty($txtPrdId) && !$jobCardSource) {
	echo "<script>(function() {"
		. "var f = document.forms['production'], busy = false;"
		. "function ready() {"
		. "return f && f.txtPrdId && !f.txtPrdId.value && f.txtItemCodeFG && f.txtItemCodeFG.value"
		. " && f.txtWhCode && f.txtWhCode.value && f.txtPrdQty && parseFloat(f.txtPrdQty.value) > 0; }"
		. "function go() {"
		. "if (busy || !ready()) return;"
		. "busy = true;"
		. "if (!LoadMaterials($autoLoadArgs)) busy = false;"
		. "}"
		. "if (f && f.txtPrdQty) f.txtPrdQty.addEventListener('change', go);"
		. "if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();"
		. "})();</script>";
}

print <<<HERE
<script type="text/javascript">if (typeof EnableEnterAsTab === 'function') EnableEnterAsTab(document.production, {});</script>
</form>
</body>
</html>
HERE;
