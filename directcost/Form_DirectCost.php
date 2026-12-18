<?php
/*
 * Direct Cost document: recipe snapshot -> editable cost components -> costing report.
 * Recipe and calculation logic remain in Functions_ProductCosting.php.
 */
session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if ($_SESSION['dbName'] == "") {
    header("location:../index.php");
    exit;
}

include("config.inc.php");
include("function.inc.php");
include("Functions_UserAccess.php");
include("Functions_ProductCosting.php");

$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");
if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
    mysqli_query($connection, "SET NAMES 'utf8'");
    mysqli_query($connection, 'SET CHARACTER SET utf8');
    mysqli_set_charset($connection, 'utf8');
}
$c = $connection;
$form_name = 'DirectCost';
$access = pc_access($form_name);
if (!$access['view']) {
    header("location:menu.php");
    exit;
}
$ui = pc_init_labels($c, $form_name, array(
    'dctitle' => 'Direct Cost', 'dcnew' => 'New', 'dcsave' => 'Save', 'dccreate' => 'Create Costing',
    'dcapprove' => 'Approve', 'dccopy' => 'Copy / New Revision', 'dcdelete' => 'Delete',
    'dcreport' => 'Report', 'dcreload' => 'Reload Recipe', 'dcrefresh' => 'Refresh Prices',
    'dcitem' => 'Finished Good', 'dcmode' => 'Calculation', 'dcunit' => 'Costed unit',
    'dcscenario' => 'Scenario', 'dcrevision' => 'Revision', 'dcstatus' => 'Status',
    'dccostingdate' => 'Costing date', 'dcpricedate' => 'Price date', 'dccurrency' => 'Currency',
    'dcline' => 'Production line', 'dcpackdesc' => 'Packing description', 'dcremark' => 'Remarks',
    'dcreference' => 'Reference', 'dcgrid' => 'Costings'
));

$id = intval(pc_get('productcosting_id'));
$message = pc_get('message');
$hd = $id > 0 ? pc_row($c, "SELECT h.*, i.Item_Description FROM productcosting h
    LEFT JOIN items i ON i.Item_Code = h.Item_Code WHERE h.productcosting_id = $id") : null;
if ($id > 0 && !$hd) {
    $id = 0;
    $message = 'Costing not found';
}
$canEdit = $hd ? ($access['mod'] && $hd['productcosting_status'] == 'DRAFT' && (int)$hd['productcosting_confirmed'] != 1) : $access['add'];
$ro = $canEdit ? '' : ' disabled ';
$fixed = $hd ? ' readonly ' : '';
$fixedSelect = $hd ? ' disabled ' : '';
$ic = 'form-control form-control-sm inputBox-clean';
$sc = 'form-control form-control-sm select-clean';

$P = $MAT = $PKG = $CONV = $MACH = array();
$calc = array('issues' => array(), 'warnings' => array());
if ($hd) {
    foreach (pc_rows($c, "SELECT * FROM productcostingdt WHERE productcosting_id = $id
        ORDER BY productcostingdt_seq, productcostingdt_id") as $r) {
        if ($r['productcostingdt_type'] == 'PARAM') $P[] = $r;
        elseif ($r['productcostingdt_type'] == 'MAT') $MAT[] = $r;
        elseif ($r['productcostingdt_type'] == 'PKG') $PKG[] = $r;
        elseif ($r['productcostingdt_type'] == 'CONV') {
            if ($r['productcostingdt_section'] === 'MACHINE' && preg_match('/^MACHINE_[0-9]+$/', (string)$r['productcostingdt_code'])) $MACH[] = $r;
            else $CONV[] = $r;
        }
    }
    $stored = json_decode((string)$hd['productcosting_calcdata'], true);
    if (is_array($stored)) $calc = array_merge($calc, $stored);
}   
$hasCostingLines = count($MAT) + count($PKG) + count($CONV) > 0;
$needsInitialization = $hd && count($P) + count($MAT) + count($PKG) + count($CONV) == 0;
// Legacy blank drafts are initialized automatically, once, using the existing transactional action.
if ($needsInitialization && $canEdit) {
    header('Location: Form_DirectCost_Actions.php?mainaction=initialize&productcosting_id=' . (int)$id);
    exit;
}
$materialTotal = $hd && ($hd['productcosting_matcarton'] !== null || $hd['productcosting_sfgcarton'] !== null)
    ? (float)$hd['productcosting_matcarton'] + (float)$hd['productcosting_sfgcarton'] : null;
$unit = $hd ? pc_unit_name($hd) : pc_get('hd_unitname');
if ($unit == '') $unit = 'unit';
$currency = $hd ? $hd['Currency_Code'] : pc_get('hd_currency');
if ($currency == '') {
    $currencySetting = pc_setting($c, '', 'costing_currency', date('Y-m-d'));
    $currency = $currencySetting && $currencySetting['txt'] != '' ? $currencySetting['txt'] : 'USD';
}
$mode = $hd ? $hd['productcosting_mode'] : 'STANDARD'; // All newly created costings use generic costing; legacy modes remain readable.
$item = $hd ? $hd['Item_Code'] : pc_get('txtItemCodeFG');
$itemRow = !$hd && $item != '' ? pc_item($c, $item) : null;
$description = $hd ? $hd['Item_Description'] : ($itemRow ? $itemRow['Item_Description'] : '');
$scenario = $hd ? $hd['productcosting_scenario'] : 'STANDARD COSTING';
$costingDate = $hd ? pc_date_show($hd['productcosting_costingdate']) : date('d/m/Y');
$priceDate = $hd ? pc_date_show($hd['productcosting_pricedate']) : date('d/m/Y');
$lineCode = $hd ? $hd['productcosting_linecode'] : '';
$packDesc = $hd ? $hd['productcosting_packdesc'] : '';
$remark = $hd ? $hd['productcosting_remark'] : '';
$JobCardId = $hd ? (string)$hd['related_jobcardId'] : pc_get('txtJobCardId');
$JobCardReference = pc_get('txtJobCardReference');
$jobCardRow = (int)$JobCardId > 0 ? pc_row($c, "SELECT Scmixer_reference, ifNull(isLinked_Scmixer,0) AS isLinked_Scmixer, isLinkedCount_Scmixer FROM scmixer WHERE Scmixer_id = " . (int)$JobCardId) : null;
if ($hd && $jobCardRow)
    $JobCardReference = $jobCardRow['Scmixer_reference'] . ($jobCardRow['isLinked_Scmixer'] != 0 ? ($jobCardRow['isLinkedCount_Scmixer'] < 10 ? '_0' : '_') . $jobCardRow['isLinkedCount_Scmixer'] : '');
$dcLines = $hd ? pc_rows($c, "SELECT d.productcostingdt_id AS directcost_id, d.productcostingdt_code AS itemcode_NonStock, d.productcostingdt_name AS ns_desc, d.Item_Code AS item_code, fg.Item_Description AS fg_desc,
        DATE_FORMAT(d.productcostingdt_pricedate, '%d/%m/%Y') AS line_date, d.productcostingdt_qty AS directcost_Qty, d.productcostingdt_rate AS cost, d.productcostingdt_amount AS directcost_value,
        d.Currency_Code AS directcost_Currency, d.productcostingdt_valuetext AS NumberOfEmployee, d.productcostingdt_section AS directcost_Type
    FROM productcostingdt d LEFT JOIN items fg ON fg.Item_Code = d.Item_Code
    WHERE d.productcosting_id = $id AND d.productcostingdt_type = 'DC'
    ORDER BY FIELD(IFNULL(d.productcostingdt_section, 'SF'), 'SF', 'Energy', 'FG'), d.productcostingdt_seq, d.productcostingdt_id") : array();
$dcGroups = array('SF' => 'Semi Finished', 'Energy' => 'Energy', 'FG' => 'Finished Goods');
$inputCatalog = pc_input_catalog();
$convCategories = pc_conv_categories();
$pkgCategories = pc_pkg_sections();
$lines = pc_production_lines($c);
$currencyRows = pc_currency_rows($c);
// Only machines with valid general rates are selectable; no item-to-machine setup required.
$availableMachines = pc_rows($c, "SELECT r.id, r.Routing_code, r.Routing_name FROM routing r
    INNER JOIN productcostingparam p ON p.productcostingparam_code = CONCAT('MACHINE_', r.id)
      AND p.productcostingparam_scopecode = '' AND p.productcostingparam_from <= " . pc_s($c, $hd ? $hd['productcosting_costingdate'] : date('Y-m-d')) . "
    WHERE IFNULL(r.Routing_Active, 1) = 1 AND p.productcostingparam_from = (SELECT MAX(q.productcostingparam_from) FROM productcostingparam q
      WHERE q.productcostingparam_code = p.productcostingparam_code AND q.productcostingparam_scopecode = ''
        AND q.productcostingparam_from <= " . pc_s($c, $hd ? $hd['productcosting_costingdate'] : date('Y-m-d')) . ")
    ORDER BY r.Routing_code");
$usedMachineCodes = array();
foreach ($MACH as $usedMachine) $usedMachineCodes[(string)$usedMachine['productcostingdt_code']] = 1;
$marginRow = null;
foreach ($P as $pr) if ($pr['productcostingdt_code'] === 'min_margin_pct') { $marginRow = $pr; break; }
$grossMargin = $marginRow && $marginRow['productcostingdt_qty'] !== null ? (float)$marginRow['productcostingdt_qty'] : null;
$finishedCost = $hd && $hd['productcosting_fullcarton'] !== null ? (float)$hd['productcosting_fullcarton'] : null;
$suggestedSale = ($finishedCost !== null && $grossMargin !== null && $grossMargin >= 0 && $grossMargin < 100)
    ? $finishedCost / (1 - $grossMargin / 100) : null;
$batchQty = null;
foreach ($P as $pr) if ($pr['productcostingdt_code'] === 'batch_qty' && $pr['productcostingdt_qty'] !== null) $batchQty = (float)$pr['productcostingdt_qty'];
$rawBatchTotal = 0;
foreach ($MAT as $mr) $rawBatchTotal += (float)$mr['productcostingdt_qty'] * (float)$mr['productcostingdt_rate'];
$costCurrent = $hd && (int)$hd['productcosting_issues'] === 0;

// Clear display names; values remain identical for the existing save/calculation code.
$displayCostMethods = array(
    'QTY_RATE' => 'Quantity × unit price',
    'QTY_QTY_RATE' => 'Quantity × hours × rate',
    'FIXED' => 'Fixed expense',
    'PERCENT' => 'Percentage of cost'
);
$displayCostMethods = array_intersect_key($displayCostMethods, pc_methods()) + pc_methods();

function dc_num_input($name, $value, $disabled, $title = '')
{
    return "<input type='text' name='" . pc_h($name) . "' value='" . pc_h(pc_in($value)) .
        "' class='form-control form-control-sm inputBox-clean pc-cell-input pc-num' title='" . pc_h($title) . "' $disabled>";
}

function dc_modal_open($id, $title, $wide = false)
{
    echo "<div class='pc-modal' id='" . pc_h($id) . "' hidden onclick='if(event.target===this) pcModal(\"" . pc_h($id) . "\",false)'>";
    echo "<div class='pc-modal-dialog" . ($wide ? ' pc-modal-wide' : '') . "' role='dialog' aria-modal='true' aria-label='" . pc_h($title) . "'>";
    echo "<div class='pc-modal-heading'><strong>" . pc_h($title) . "</strong><button type='button' class='pc-iconbtn' title='Close' aria-label='Close' onclick='pcModal(\"" . pc_h($id) . "\",false)'><i class='fa fa-times'></i></button></div>";
}

function dc_modal_close($id)
{
    echo "<div class='pc-modal-footer'><button type='button' class='btn-top btn-top-ghost' onclick='pcModal(\"" . pc_h($id) . "\",false)'>Done</button></div></div></div>";
}

$css = ".topbar-message{font-size:12px;padding:4px 10px;color:inherit}.pc-price-row{display:flex;align-items:center;flex-wrap:wrap;gap:8px 14px;padding:10px 12px;border-bottom:1px solid #dce5ea}.pc-price-row .pc-cell-input{width:90px;max-width:90px}.pc-price-row strong{font-size:13px}.pc-action-cell{text-align:center;width:74px}.pc-action-cell .pa-row-ico{cursor:pointer;display:inline-flex;align-items:center;justify-content:center}.pc-costings-grid th:first-child{text-align:center;width:42px}.pc-material-grid th:nth-child(3){min-width:115px}.pc-material-grid th:last-child{min-width:145px}.pc-doc-header{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px 18px;padding:10px 12px;align-items:center}
.pc-doc-header .pc-field .field-row,.pc-modal-fields .field-row{display:flex;align-items:center;gap:8px;min-width:0;width:100%} .pc-doc-header .pc-field .field-row>.style1{flex:0 0 120px;min-width:0;margin:0;font-size:12px;line-height:1.25} .pc-doc-header .pc-field .field-control-wrap{flex:1 1 0;min-width:0;display:flex;align-items:center;gap:5px} .pc-doc-header .pc-field .field-control-wrap>.form-control{min-width:0;flex:1} .pc-doc-header .pc-item-control-inner{display:flex;align-items:center;gap:6px;min-width:0;width:100%} .pc-doc-header .pc-item-control-inner input:first-child{width:32%;flex:none} .pc-doc-header .pc-item-control-inner input:nth-child(2){flex:1;min-width:0} .pc-modal-fields .field-col{min-width:0} .pc-modal-fields .field-row>.style1{flex:0 0 132px;min-width:0;margin:0} .pc-modal-fields .field-control-wrap{flex:1;min-width:0} .pc-modal-fields .field-control-wrap .form-control{width:100%} .pc-field{min-width:0}.pc-field .style1{font-size:12px;font-weight:600;color:#315162}
.pc-field .form-control{width:100%;min-width:0}.pc-span-2{grid-column:span 2}.pc-span-3{grid-column:span 3}.pc-span-4{grid-column:span 4}.pc-span-5{grid-column:span 5}.pc-span-6{grid-column:span 6}
.pc-item-control{display:flex;align-items:center;gap:6px}.pc-item-control input:first-child{width:34%}.pc-item-control input:nth-child(2){flex:1}
.pc-item-control img{flex:none;cursor:pointer}.pc-doc-header .pc-field{width:100%;max-width:none;flex:none;padding:0!important}.pc-doc-header .field-control-wrap .form-control[readonly]{background:#f5f7f8}.pc-doc-header .pc-span-3{grid-column:span 1}.pc-doc-header .pc-span-6{grid-column:span 2}.pc-doc-header .pc-span-9{grid-column:span 3}.pc-doc-header .field-row>.style1{white-space:nowrap}.pc-header-help{grid-column:1/-1;font-size:12px;color:#45616f;padding:0 1px}.pc-iconbtn[aria-label]{min-width:28px;display:inline-flex;align-items:center;justify-content:center}.pc-more-fields{grid-column:1/-1;border-top:1px solid #e1e9ed;margin-top:2px;padding-top:3px}.pc-more-fields summary{cursor:pointer;color:#315162;font-size:12px;font-weight:600}.pc-more-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:5px 12px;padding-top:5px}.pc-small-label{margin:0;font-size:12px;font-weight:600}.pc-subheading{padding:7px 10px;font-size:12px;font-weight:700;color:#315162;border-bottom:1px solid #dde6ec;background:#f6f9fb}.pc-param-grid{width:100%;margin:0;table-layout:fixed}.pc-param-grid th,.pc-param-grid td{vertical-align:middle}.pc-param-grid th:first-child{width:55%}.pc-param-grid th:nth-child(2){width:25%}.pc-param-grid td .pc-cell-input{max-width:180px!important}.pc-more-fields{border-top:none;padding-top:0}.pc-doc-header .form-control{height:27px;padding:2px 6px}.pc-doc-header .pc-field label{font-size:12px}.pc-grid-tools{min-height:34px}.pc-sec-title{padding:4px 8px!important}.pc-totals{font-size:13px}.pc-tools-extra{margin-left:auto}.pc-tools-extra summary{cursor:pointer;font-size:12px;color:#315162}.pc-tools-extra button{margin-left:5px}.pc-document-grid{width:100%;table-layout:fixed;margin:0}
.pc-parameters-table th:first-child{width:58%}.pc-parameters-table th:nth-child(2){width:25%}.pc-parameters-table td input{max-width:210px!important}.pc-material-grid{width:100%;margin:0}.pc-material-grid th,.pc-material-grid td{vertical-align:middle}.pc-material-grid .pc-num{text-align:right}.pc-extras{border-bottom:1px solid #e1e8ec}.pc-extras>summary{padding:7px 12px;cursor:pointer;font-size:12px;font-weight:600;color:#315162}.pc-extras>summary i{margin-right:6px}.pc-document-grid th,.pc-document-grid td{vertical-align:middle}.pc-document-grid th{white-space:normal;line-height:1.25}
.pc-cell-input,.pc-document-grid select{width:100%!important;min-width:0!important;max-width:none!important}
.pc-document-grid .pc-code-name{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pc-document-grid .pc-num{text-align:right}.pc-grid-tools{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:9px 10px;background:#f8fafb;border-bottom:1px solid #e1e8ec}
.pc-grid-tools .pc-item-code{width:115px}.pc-grid-tools .pc-item-desc{width:170px}
.pc-totals{display:flex;flex-wrap:wrap;gap:0;border-top:1px solid #dbe3e8;padding:9px 12px}
.pc-totals span{margin-right:24px;white-space:nowrap}.pc-totals b{margin-left:6px}.pc-totals .pc-grand{margin-left:auto;font-weight:700}
.pc-modal[hidden]{display:none!important}.pc-modal{position:fixed;inset:0;z-index:1100;background:rgba(20,35,43,.42);display:flex;align-items:center;justify-content:center;padding:16px}
.pc-modal-dialog{width:min(720px,96vw);max-height:84vh;overflow:auto;background:#fff;border:1px solid #cddbe1;box-shadow:0 12px 30px rgba(0,0,0,.2)}
.pc-modal-wide{width:min(1080px,96vw)}.pc-modal-heading,.pc-modal-footer{display:flex;align-items:center;justify-content:space-between;padding:9px 12px;border-bottom:1px solid #e0e7eb}
.pc-modal-footer{border-top:1px solid #e0e7eb;border-bottom:0;justify-content:flex-end}
.pc-modal-body{padding:10px 12px}.pc-modal-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px 12px}
.pc-modal-fields label{display:block;font-size:12px;font-weight:600;margin-bottom:3px}.pc-modal-fields .form-control{width:100%}
.pc-compact-list{width:100%}.pc-compact-list th,.pc-compact-list td{padding:4px 6px}
@media(max-width:850px){.pc-doc-header{grid-template-columns:1fr}.pc-doc-header .pc-span-3,.pc-doc-header .pc-span-6,.pc-doc-header .pc-span-9{grid-column:1/-1}.pc-span-2,.pc-span-3,.pc-span-4,.pc-span-5,.pc-span-6{grid-column:span 6}.pc-document-grid{min-width:780px}.pc-totals .pc-grand{margin-left:0}}
@media(max-width:520px){.pc-span-2,.pc-span-3,.pc-span-4,.pc-span-5,.pc-span-6{grid-column:span 12}.pc-modal-fields{grid-template-columns:1fr}}
.pc-doc-header .pc-item-field{grid-column:span 1}.pc-doc-header .pc-item-control-inner{flex:1 1 auto;width:100%;min-width:0}.pc-doc-header .pc-item-control-inner #txtItemCodeFG{flex:0 0 42%;width:42%;min-width:80px}.pc-doc-header .pc-item-control-inner #txtItemDescFG{flex:1 1 0;width:auto;min-width:0}.pc-doc-header .pc-item-control-inner img{flex:0 0 20px}
@media(max-width:520px){.pc-doc-header .pc-item-control-inner{flex-wrap:wrap}.pc-doc-header .pc-item-control-inner #txtItemDescFG{flex:1 0 100%}.pc-doc-header .pc-field .field-row>.style1{flex-basis:90px}}";
pc_page_head(pc_l('dctitle'), $css);
?>
<body dir="<?php echo pc_h($ui['dir']); ?>" class="<?php echo pc_h($ui['body_class']); ?>">
<form name="recipe" id="recipe" method="post" action="Form_DirectCost_Actions.php">
<input type="hidden" name="productcosting_id" value="<?php echo (int)$id; ?>">
<input type="hidden" name="mainaction" id="mainaction" value="">
<input type="hidden" name="actionid" id="actionid" value="">
<input type="hidden" name="add_item" id="add_item" value=""> 
<input type="hidden" name="add_section" id="add_section" value="">
<input type="hidden" name="copy_scenario" id="copy_scenario" value="">
<?php
include_once("Datacom.php");
include_once("Menubar.php");
?>
<div class="topbar">
  <div class="topbar-title"><div class="icon-wrap"><i class="fa fa-calculator"></i></div><span><?php echo pc_lh('dctitle'); ?></span>
    <?php if ($hd) echo "<span class='pc-badge'>" . pc_h($hd['productcosting_reference']) . " / " . pc_h($hd['productcosting_status']) . ((int)$hd['productcosting_confirmed'] == 1 ? ' / CONFIRMED' : '') . "</span>"; ?>
  </div>
  <?php if ($message != '') echo "<div class='topbar-message'>" . pc_h($message) . "</div>"; ?>
  <div class="topbar-actions">
    <?php if ($hd) { ?><button type="button" class="btn-top btn-top-ghost" onclick="location.href='Form_DirectCost.php'"><i class="fa fa-file-o"></i><span><?php echo pc_lh('dcnew'); ?></span></button><?php } ?>
    <?php if (!$hd && $access['add']) { ?>
      <button type="button" class="btn-top btn-top-success" onclick="pcAction('create')"><i class="fa fa-plus"></i><span>Start Costing</span></button>
    <?php } elseif ($hd) { ?>
      <?php if ($access['view'] && $hasCostingLines) { ?>
        <button type="button" class="btn-top btn-top-ghost" onclick="window.open('rep_ProductCosting.php?productcosting_id=<?php echo (int)$id; ?>','pcreport')"><i class="fa fa-print"></i><span><?php echo pc_lh('dcreport'); ?></span></button>
        <?php if ($access['excel']) { ?><button type="button" class="btn-top btn-top-ghost" onclick="window.open('rep_ProductCosting.php?productcosting_id=<?php echo (int)$id; ?>&excel=1','pcexcel')"><i class="fa fa-file-excel-o"></i><span>Export</span></button><?php } ?>
      <?php } ?>
      <?php if ($canEdit) { ?>
        <button type="button" class="btn-top btn-top-success" onclick="pcAction('save')"><i class="fa fa-save"></i><span><?php echo pc_lh('dcsave'); ?></span></button>
      <?php } ?>
      <?php if ($hd['productcosting_status'] == 'DRAFT' && (int)$hd['productcosting_confirmed'] != 1 && $access['del']) { ?><button type="button" class="btn-top btn-top-danger" onclick="if(confirm('Delete this draft costing?')) pcAction('delete')"><i class="fa fa-trash"></i><span><?php echo pc_lh('dcdelete'); ?></span></button><?php } ?>
    <?php } ?>
  </div>
</div>

<div class="container-fluid pc-wrap <?php echo pc_h($ui['container_class']); ?>">
  <!-- Technical scenario/mode and optional routing fields remain posted for the existing server actions,
       but ordinary users only see the fields necessary to begin a costing. -->
  <input type="hidden" name="hd_scenario" value="<?php echo pc_h($scenario); ?>">
  <input type="hidden" name="hd_mode" value="<?php echo pc_h($mode); ?>">
  <input type="hidden" name="hd_linecode" value="<?php echo pc_h($lineCode); ?>">
  <input type="hidden" name="hd_packdesc" value="<?php echo pc_h($packDesc); ?>">
  <div class="render-row ledger-header-fields pc-doc-header">
    <div class="field-col pc-field pc-item-field">
      <div class="field-row"><span class="style1" id="labelItemCodeFG">Item</span><div class="field-control-wrap pc-item-control"><div class="pc-item-control-inner">
        <input type="text" name="txtItemCodeFG" id="txtItemCodeFG" value="<?php echo pc_h($item); ?>" class="<?php echo $ic; ?>" maxlength="30" <?php echo $fixed; ?> autocomplete="off" onkeyup="if(!this.readOnly) AutoCompleteData(event,this.id,'txtItemCodeFG','txtItemDescFG','items');" aria-label="Item code">
        <input type="text" name="txtItemDescFG" id="txtItemDescFG" value="<?php echo pc_h($description); ?>" class="<?php echo $ic; ?>" readonly aria-label="Item description">
        <?php if (!$hd) { ?><img src="img/openlist.png" title="Select item" width="20" height="20" alt="Select item" onclick="pcListFG()" style="cursor:pointer"><?php } ?>
        <input type="hidden" name="txtQtyProduced" id="txtQtyProduced" value="">
        <input type="hidden" name="txtUnitSales" id="txtUnitSales" value="">
      </div></div></div>
    </div>
    <div class="field-col pc-field pc-span-3"><div class="field-row"><span class="style1">Reference</span><div class="field-control-wrap"><input type="text" class="<?php echo $ic; ?>" value="<?php echo $hd ? pc_h($hd['productcosting_reference']) : 'Automatic'; ?>" readonly></div></div></div>
    <div class="field-col pc-field pc-span-3"><div class="field-row"><span class="style1">Currency</span><div class="field-control-wrap"><?php echo pc_currency_select("hd_currency", $currencyRows, $currency, $sc, $fixedSelect); ?><?php if ($hd) { ?><input type="hidden" name="hd_currency" value="<?php echo pc_h($currency); ?>"><?php } ?></div></div></div>
    <div class="field-col pc-field pc-span-3"><div class="field-row"><span class="style1">Costing date</span><div class="field-control-wrap"><input type="text" name="hd_costingdate" value="<?php echo pc_h($costingDate); ?>" class="<?php echo $ic; ?> mydate" <?php echo $fixed; ?>></div></div></div>
    <div class="field-col pc-field pc-span-3"><div class="field-row"><span class="style1">Cost per</span><div class="field-control-wrap"><input type="text" id="pcUnitDisplay" value="<?php echo $hd ? pc_h($unit) : "Automatic from item"; ?>" class="<?php echo $ic; ?>" readonly title="Determined by the finished-good item and its costing unit"><input type="hidden" name="hd_unitname" value="<?php echo $hd ? pc_h($unit) : ""; ?>"></div></div></div>
    <div class="field-col pc-field pc-span-3"><div class="field-row"><span class="style1">Price date</span><div class="field-control-wrap"><input type="text" name="hd_pricedate" value="<?php echo pc_h($priceDate); ?>" class="<?php echo $ic; ?> mydate" <?php echo $ro; ?>></div></div></div>
    <div class="field-col pc-field pc-item-field">
      <div class="field-row"><span class="style1" id="labelJobCard">JobCard</span><div class="field-control-wrap pc-item-control"><div class="pc-item-control-inner">
        <input type="hidden" name="txtJobCardId" id="txtJobCardId" value="<?php echo pc_h($JobCardId); ?>">
        <input type="text" name="txtJobCardReference" id="txtJobCardReference" value="<?php echo pc_h($JobCardReference); ?>" class="<?php echo $ic; ?>" readonly aria-label="JobCard Reference">
        <?php if (!$hd) { ?><img src="img/openlist.png" title="Select JobCard" width="20" height="20" alt="Select JobCard" onclick="pcListJC()" style="cursor:pointer"><?php } ?>
      </div></div></div>
    </div>
    
    <div class="field-col pc-field pc-span-3"><div class="field-row"><span class="style1">Status</span><div class="field-control-wrap"><input type="text" class="<?php echo $ic; ?>" value="<?php echo $hd ? pc_h($hd['productcosting_status']) : 'New'; ?>" readonly></div></div></div>
    <?php if ($hd && !$needsInitialization && $marginRow) { ?>
    <div class="field-col pc-field pc-span-3"><div class="field-row"><span class="style1">Gross margin (%)</span><div class="field-control-wrap"><?php echo str_replace("class='", "id='dcProfitMargin' class='", dc_num_input('param_qty[' . (int)$marginRow['productcostingdt_id'] . ']', $marginRow['productcostingdt_qty'], $ro, 'Gross margin on selling price')); ?></div></div></div>
    <?php } ?>
    <div class="field-col pc-field <?php echo ($hd && !$needsInitialization && $marginRow) ? 'pc-span-3' : 'pc-span-6'; ?>"><div class="field-row"><span class="style1">Remarks</span><div class="field-control-wrap"><input type="text" name="hd_remark" value="<?php echo pc_h($remark); ?>" class="<?php echo $ic; ?>" <?php echo $ro; ?>></div></div></div>

  </div>
<?php if ($hd) { ?>
  <div class="pc-sec">

    <?php if (!$needsInitialization) { ?>
    <?php if ($marginRow) { ?>
    <div class="pc-price-row">
      <span class="style1">Estimated production cost per <?php echo pc_h($unit); ?></span><strong><?php echo $costCurrent ? pc_fmt($finishedCost, 4) . ' ' . pc_h($currency) : 'Not calculated'; ?></strong>
      <span class="style1">Suggested selling price per <?php echo pc_h($unit); ?></span><strong id="dcSellingPrice" data-cost="<?php echo $costCurrent ? pc_h($finishedCost) : ''; ?>" data-cur="<?php echo pc_h($currency); ?>"><?php echo $costCurrent && $suggestedSale !== null ? pc_fmt($suggestedSale, 4) . ' ' . pc_h($currency) : 'Not calculated'; ?></strong>
    </div>
    <?php } ?>
    <?php if (count($P)) { ?>
    <div class="pc-subheading">Production parameters</div>
    <div class="table-responsive list-grid-wrap">
      <table class="table table-bordered table-striped mb-0 live-data-table pc-param-grid pc-parameters-table">
        <thead><tr class="Search-Label-bg"><th>Parameter</th><th>Value</th><th>Unit</th></tr></thead>
        <tbody>
        <?php foreach ($P as $r) {
            $i = (int)$r['productcostingdt_id'];
            $code = (string)$r['productcostingdt_code'];
            // Technical values are entered for the selected item; saved through the original handler.
            $labels = array(
                'batch_qty' => 'Recipe output quantity',
                'yield_pct' => 'Usable output (%)',
                'units_per_shift' => 'Units made per shift',
                'kg_per_cost_unit' => 'Weight per finished unit',
                'packets_per_unit' => 'Packets per finished unit',
                'fx_buffer_pct' => 'Currency fluctuation allowance',
                'min_margin_pct' => 'Minimum profit margin'
            );
            $hints = array(
                'batch_qty' => 'Number of finished units produced by the recipe batch',
                'yield_pct' => 'Percentage of output expected to meet quality requirements; usually 100 when no loss is assumed',
                'units_per_shift' => 'Expected finished units produced during one shift',
                'kg_per_cost_unit' => 'Net kilograms in one finished product unit',
                'packets_per_unit' => 'Only needed when this product is divided into packets',
                'fx_buffer_pct' => 'Optional percentage allowance for currency changes',
                'min_margin_pct' => 'Optional minimum gross profit margin for pricing checks'
            );
            $label = isset($labels[$code]) ? $labels[$code] : $r['productcostingdt_name'];
            $hint = isset($hints[$code]) ? $hints[$code] : (isset($inputCatalog[$code]) ? $inputCatalog[$code][6] : '');
            if ($code === 'min_margin_pct') continue;
            if ($code === 'packets_per_unit' && $r['productcostingdt_qty'] === null && strtoupper($mode) === 'STANDARD') continue;
            $input = dc_num_input("param_qty[$i]", $r['productcostingdt_qty'], $ro, $hint);
        ?>
          <tr><td title="<?php echo pc_h($hint); ?>"><?php echo pc_h($label); ?></td>
              <td><?php echo $input; ?></td>
              <td><?php echo pc_h($r['productcostingdt_unit']); ?></td></tr>
        <?php } ?>
        </tbody>
      </table>
    </div>
    <?php } ?>
    <?php if (count($MACH) || $canEdit) { ?><div class="pc-subheading">Machine cost allocation</div><?php } ?>
    <?php if ($canEdit && $hd) { ?>
    <div class="pc-grid-tools">
      <span class="style1">Machine</span>
      <select id="dcMachineSelect" class="<?php echo $sc; ?>" style="max-width:360px" onchange="pcAddMachineFromSettings()"><option value="">Select machine</option>
        <?php foreach ($availableMachines as $machineOption) { if (isset($usedMachineCodes['MACHINE_' . (int)$machineOption['id']])) continue; ?><option value="<?php echo (int)$machineOption['id']; ?>"><?php echo pc_h($machineOption['Routing_code'] . ' - ' . $machineOption['Routing_name']); ?></option><?php } ?>
      </select>
    </div>
    <?php } ?>
    <?php if (count($MACH)) { ?>
    <div class="table-responsive list-grid-wrap">
      <table class="table table-bordered table-striped mb-0 live-data-table pc-material-grid">
        <thead><tr class="Search-Label-bg"><th class="grid-action-cell">&nbsp;</th><th>Machine</th><th class="pc-num">Allocated expense</th><th class="pc-num">Expected output (<?php echo pc_h($unit); ?>)</th><th class="pc-num">Cost / <?php echo pc_h($unit); ?></th></tr></thead><tbody>
        <?php foreach ($MACH as $machine) { $mid = (int)$machine['productcostingdt_id']; ?>
        <tr>
          <td class="grid-action-cell"><?php if ($canEdit) { ?><i class="fa fa-trash pa-row-ico" role="button" tabindex="0" title="Remove machine" onclick="if(confirm('Remove machine from this costing?'))pcAction('delrow',<?php echo $mid; ?>)"></i><?php } ?></td>
          <td><?php echo pc_h($machine['productcostingdt_name']); ?></td>
          <td class="pc-num"><?php echo pc_fmt($machine['productcostingdt_rate'], 4); ?></td>
          <td class="pc-num"><?php echo pc_fmt($machine['productcostingdt_qty'], 4) . ' ' . pc_h($machine['productcostingdt_unit']); ?></td>
          <td class="pc-num"><?php echo $costCurrent ? pc_fmt($machine['productcostingdt_amount'],4) : '—'; ?></td>
        </tr>
        <?php } ?>
        </tbody></table>
    </div>
    <?php } ?>
    <?php if (count($CONV)) { ?>
    <div class="pc-subheading">Production and operating expenses</div>
    <div class="table-responsive list-grid-wrap">
      <table class="table table-bordered table-striped mb-0 live-data-table pc-material-grid">
        <thead><tr class="Search-Label-bg"><th>Expense</th><th>Method</th><th>Applies per</th><th class="pc-num">Rate / amount</th><th class="pc-num">Cost per finished <?php echo pc_h($unit); ?></th></tr></thead>
        <tbody>
        <?php foreach ($CONV as $expense) { ?>
          <tr><td><?php echo pc_h($expense['productcostingdt_name']); ?></td>
              <td><?php echo pc_h(isset($displayCostMethods[$expense['productcostingdt_method']]) ? $displayCostMethods[$expense['productcostingdt_method']] : $expense['productcostingdt_method']); ?></td>
              <td><?php echo pc_h($expense['productcostingdt_basis']); ?></td>
              <td class="pc-num"><?php echo pc_fmt($expense['productcostingdt_rate'], 4); ?></td>
              <td class="pc-num"><?php echo $costCurrent ? pc_fmt($expense['productcostingdt_amount'], 4) : '—'; ?></td></tr>
        <?php } ?>
        </tbody>
      </table>
    </div>
    <?php } ?>
    <?php if (count($MAT)) { ?>
    <div class="pc-subheading">Recipe materials</div>
    <div class="table-responsive list-grid-wrap">
      <table class="table table-bordered table-striped mb-0 live-data-table pc-material-grid">
        <thead><tr class="Search-Label-bg"><th>Material</th><th>Description</th><th class="pc-num">Recipe batch qty</th><th>Unit</th><th class="pc-num">Material cost / unit</th><th class="pc-num">Cost / finished <?php echo pc_h($unit); ?></th></tr></thead><tbody>
        <?php foreach ($MAT as $r) { ?>
          <tr><td><?php echo pc_h($r['Item_Code']); ?></td><td><?php echo pc_h($r['productcostingdt_name']); ?></td>
          <td class="pc-num"><?php echo pc_fmt($r['productcostingdt_qty'], 3); ?></td><td><?php echo pc_h($r['productcostingdt_unit']); ?></td>
          <td class="pc-num"><?php echo pc_fmt($r['productcostingdt_rate'], 4); ?></td><td class="pc-num"><?php echo $costCurrent ? pc_fmt($r['productcostingdt_amount2'], 4) : '—'; ?></td>
          </tr>
        <?php } ?>
        </tbody></table></div>
    <?php } ?>
    <?php if ($hd && (int)$hd['related_jobcardId'] > 0) { ?>
    <div class="pc-subheading">JobCard direct costs <?php echo pc_h($JobCardReference); ?></div>
    <div class="table-responsive list-grid-wrap">
      <table class="table table-bordered table-striped mb-0 live-data-table pc-material-grid">
        <thead><tr class="Search-Label-bg"><th class="grid-action-cell">&nbsp;</th><th>Date</th><th>Stock Item</th><th>Description</th><th>Item Code</th><th>Description</th><th class="pc-num">Quantity</th><th class="pc-num">Cost</th><th class="pc-num">Value</th><th>Currency</th><th>Employees</th></tr></thead>
        <tbody>
        <?php $dcGroup = null; foreach ($dcLines as $dl) { $did = (int)$dl['directcost_id'];
            $dcType = $dl['directcost_Type'] != '' ? $dl['directcost_Type'] : 'SF';
            if ($dcType !== $dcGroup) { $dcGroup = $dcType; echo "<tr><th colspan='11'>" . pc_h(isset($dcGroups[$dcType]) ? $dcGroups[$dcType] : $dcType) . "</th></tr>"; } ?>
          <tr>
            <td class="grid-action-cell"><?php if ($canEdit) { ?><i class="fa fa-trash pa-row-ico" role="button" tabindex="0" title="Remove line" onclick="if(confirm('Remove this cost line?'))pcAction('deldc',<?php echo $did; ?>)"></i><?php } ?></td>
            <td><input type="text" name="dc_date[<?php echo $did; ?>]" value="<?php echo pc_h($dl['line_date']); ?>" class="form-control form-control-sm inputBox-clean pc-cell-input mydate" <?php echo $ro; ?>></td>
            <td><?php echo pc_h($dl['itemcode_NonStock']); ?></td>
            <td><?php echo pc_h($dl['ns_desc']); ?></td>
            <td><?php echo pc_h($dl['item_code']); ?></td>
            <td><?php echo pc_h($dl['fg_desc']); ?></td>
            <td><?php echo dc_num_input("dc_qty[$did]", $dl['directcost_Qty'], $ro); ?></td>
            <td><?php echo dc_num_input("dc_cost[$did]", $dl['cost'], $ro); ?></td>
            <td><?php echo dc_num_input("dc_value[$did]", $dl['directcost_value'], $ro); ?></td>
            <td><input type="text" name="dc_curr[<?php echo $did; ?>]" value="<?php echo pc_h($dl['directcost_Currency']); ?>" maxlength="10" class="form-control form-control-sm inputBox-clean pc-cell-input" <?php echo $ro; ?>></td>
            <td><input type="text" name="dc_emp[<?php echo $did; ?>]" value="<?php echo pc_h($dl['NumberOfEmployee']); ?>" maxlength="50" class="form-control form-control-sm inputBox-clean pc-cell-input" <?php echo $ro; ?>></td>
          </tr>
        <?php } ?>
        <?php if (!count($dcLines)) echo "<tr><td colspan='11' class='pc-note'>No direct cost lines</td></tr>"; ?>
        </tbody></table></div>
    <?php } ?>
    <div class="pc-totals">
      <span>Recipe batch materials <b><?php echo pc_fmt($rawBatchTotal, 4) . ' ' . pc_h($currency); ?></b></span>
      <span>Materials / <?php echo pc_h($unit); ?> <b><?php echo $costCurrent ? pc_fmt($materialTotal, 4) : 'Not calculated'; ?></b></span>
      <?php if ((float)$hd['productcosting_pkgcarton'] != 0) { ?><span>Packaging <b><?php echo pc_fmt($hd['productcosting_pkgcarton'], 4); ?></b></span><?php } ?>
      <?php if (!empty($calc['tot']['machine'])) { ?><span>Machine cost <b><?php echo pc_fmt($calc['tot']['machine'],4); ?></b></span><?php } ?>
      <?php if (abs((float)$hd['productcosting_convcarton'] - (float)($calc['tot']['machine'] ?? 0)) > 0.0000001) { ?><span>Other costs <b><?php echo pc_fmt((float)$hd['productcosting_convcarton'] - (float)($calc['tot']['machine'] ?? 0), 4); ?></b></span><?php } ?>
      <span class="pc-grand">Total / <?php echo pc_h($unit); ?> <b><?php echo !$costCurrent ? 'Not calculated' : pc_fmt($hd['productcosting_fullcarton'], 4) . ' ' . pc_h($currency); ?></b></span>
    </div>
    <?php } ?>
  </div>

<?php } else { ?>
  <?php $costings = pc_rows($c, "SELECT h.productcosting_id, h.productcosting_reference, h.Item_Code, i.Item_Description,
      h.productcosting_scenario, h.productcosting_revision, h.productcosting_status,
      h.productcosting_costingdate, h.productcosting_fullcarton, h.Currency_Code, h.productcosting_confirmed
      FROM productcosting h LEFT JOIN items i ON i.Item_Code = h.Item_Code
      ORDER BY h.productcosting_id DESC LIMIT 100"); ?>
  <div class="pc-sec">
     
    <div class="table-responsive list-grid-wrap"><table class="table table-bordered table-striped mb-0 live-data-table pc-costings-grid">
      <thead><tr class="Search-Label-bg"><th></th><th><?php echo pc_lh('dcreference'); ?></th><th><?php echo pc_lh('dcitem'); ?></th><th>Description</th><th><?php echo pc_lh('dcscenario'); ?></th><th><?php echo pc_lh('dcrevision'); ?></th><th><?php echo pc_lh('dccostingdate'); ?></th><th><?php echo pc_lh('dcstatus'); ?></th><th>Cost</th></tr></thead>
      <tbody>
      <?php foreach ($costings as $r) {
          $rid = (int)$r['productcosting_id'];
          $isEditable = $r['productcosting_status'] == 'DRAFT' && (int)$r['productcosting_confirmed'] != 1 && $access['mod'];
          echo "<tr><td class='grid-action-cell'><a href='Form_DirectCost.php?productcosting_id=$rid' title='" . ($isEditable ? 'Edit Detail' : 'View Detail') . "' aria-label='" . ($isEditable ? 'Edit' : 'View') . "'><i class='fa fa-" . ($isEditable ? 'pen' : 'search') . " pa-row-ico'></i></a></td>";
          echo "<td>" . pc_h($r['productcosting_reference']) . "</td><td>" . pc_h($r['Item_Code']) . "</td><td>" . pc_h($r['Item_Description']) . "</td>";
          echo "<td>" . pc_h($r['productcosting_scenario']) . "</td><td>" . (int)$r['productcosting_revision'] . "</td><td>" . pc_h(pc_date_show($r['productcosting_costingdate'])) . "</td>";
          echo "<td>" . pc_h($r['productcosting_status']) . "</td><td class='pc-num'>" . ($r['productcosting_fullcarton'] === null ? 'Not calculated' : pc_fmt($r['productcosting_fullcarton'], 4) . ' ' . pc_h($r['Currency_Code'])) . "</td></tr>";
      }
      if (!count($costings)) echo "<tr><td colspan='9' class='pc-note'>No costings found.</td></tr>"; ?>
      </tbody>
    </table></div>
  </div> 
<?php } ?>   
</div>
</form>
<script>
if (typeof refreshFlagSelects == 'function') refreshFlagSelects(document);
var dcMarginField = document.getElementById('dcProfitMargin');
if (dcMarginField) dcMarginField.addEventListener('input', function () {
    var price = document.getElementById('dcSellingPrice');
    if (!price) return;
    var cost = Number(price.getAttribute('data-cost'));
    var margin = Number(this.value);
    price.textContent = this.value.trim() !== '' && margin >= 0 && margin < 100 && price.getAttribute('data-cost') !== ''
        ? (cost / (1 - margin / 100)).toFixed(4) + ' ' + price.getAttribute('data-cur') : 'Not calculated';
});
function pcAddMachineFromSettings() {
    var select = document.getElementById('dcMachineSelect');
    if (!select || !select.value) return;
    document.getElementById('add_item').value = select.value;
    pcAction('addmachine');
}
function pcDcValue(input) {
    var m = input.name.match(/\[(\d+)\]/);
    if (!m) return;
    var f = document.recipe;
    var qty = parseFloat(String(f.elements['dc_qty[' + m[1] + ']'].value).replace(/,/g, ''));
    var cost = parseFloat(String(f.elements['dc_cost[' + m[1] + ']'].value).replace(/,/g, ''));
    if (!isNaN(qty) && !isNaN(cost)) f.elements['dc_value[' + m[1] + ']'].value = qty * cost;
}
document.addEventListener('input', function (event) {
    if (event.target && /^dc_(qty|cost)\[/.test(event.target.name || '')) pcDcValue(event.target);
});
function pcAction(action, rowId) {
    document.getElementById('mainaction').value = action;
    document.getElementById('actionid').value = rowId || '';
    document.recipe.submit();
}
function pcCostTypeChanged() {
    var packaging = document.getElementById('pcAddType').value === 'package';
    document.getElementById('pcPkgFields').style.display = packaging ? 'inline-flex' : 'none';
    document.getElementById('pcCostFields').style.display = packaging ? 'none' : 'inline-flex';
}
function pcAddSelected() {
    if (document.getElementById('pcAddType').value === 'package') pcAddPkg();
    else pcAddCost();
}
function pcAddCost() {
    document.getElementById('add_section').value = document.getElementById('add_conv_section').value;
    pcAction('addconv');
}
function pcAddPkg() {
    var code = document.getElementById('packcode2').value.trim();
    if (!code) { alert('Select an existing packaging material from inventory'); return; }
    document.getElementById('add_item').value = code;
    document.getElementById('add_section').value = document.getElementById('add_pkg_section').value;
    pcAction('addpkg');
}
function pcCopy() {
    var scenario = prompt('Scenario of the copy:', <?php echo json_encode($scenario); ?>);
    if (scenario === null) return;
    document.getElementById('copy_scenario').value = scenario;
    pcAction('copy');
}
function pcConvMethod(select, id) {
    document.getElementById('cb' + id).style.display = select.value == 'PERCENT' ? 'none' : '';
    document.getElementById('cp' + id).style.display = select.value == 'PERCENT' ? '' : 'none';
}
function pcModal(id, open) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modal.hidden = !open;
    if (open) {
        var input = modal.querySelector('input:not([disabled]),select:not([disabled])');
        if (input) input.focus();
    }
}
document.addEventListener('keydown', function (event) {
    if (event.key != 'Escape') return;
    Array.prototype.forEach.call(document.querySelectorAll('.pc-modal'), function (modal) { modal.hidden = true; });
});
function pcListJC() {
    var w = Math.min(1100, screen.availWidth - 40), h = Math.min(800, screen.availHeight - 80);
    var l = Math.max(0, Math.round((screen.availWidth - w) / 2)), t = Math.max(0, Math.round((screen.availHeight - h) / 2));
    window.open('Form_LoadScheduleMixed.php?option=7', 'Form_LoadScheduleMixed', 'width=' + w + ',height=' + h + ',left=' + l + ',top=' + t + ',scrollbars=yes,status=yes');
}
function pcListFG() {
    var code = encodeURIComponent(document.getElementById('txtItemCodeFG').value);
    var w = Math.min(1100, screen.availWidth - 40), h = Math.min(800, screen.availHeight - 80);
    var l = Math.max(0, Math.round((screen.availWidth - w) / 2)), t = Math.max(0, Math.round((screen.availHeight - h) / 2));
    window.open('List_SorItems.php?frm=directcostfg&PItem_Code=' + code + '&ItemType=FinishedGood&TransDate=', 'List_SorItems', 'width=' + w + ',height=' + h + ',left=' + l + ',top=' + t + ',scrollbars=yes,status=yes');
}
function pcListPkg() {
    var code = encodeURIComponent(document.getElementById('packcode2').value);
    window.open('List_SorItems.php?frm=22&index=2&PItem_Code=' + code + '&ItemType=All&TransDate=', 'Items', 'width=900,height=500,scrollbars=yes');
}
if (typeof flatpickr == 'function') flatpickr('.mydate', {dateFormat:'d/m/Y',disableMobile:'true',allowInput:true});
if (typeof EnableEnterAsTab == 'function') EnableEnterAsTab(document.recipe);
</script>
</body>
</html>