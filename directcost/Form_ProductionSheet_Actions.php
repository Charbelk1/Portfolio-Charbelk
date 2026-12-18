<?php
/*
 * Form_ProductionSheet_Actions.php  --  PHP 7 version
 *
 * Converted from the PHP 5 version following Form_Delivery_Actions.php:
 *   - mysql_* -> mysqli_* (connection first), fbegin/fcommit/frollback($connection),
 *     ereg_replace() -> str_replace() / mysqli_real_escape_string()
 *   - request values come from the superglobals with EXTR_SKIP, as in Form_Delivery_Actions.php
 *     (the PHP 5 page relied on register_globals); ids are cast to integers before use in SQL
 *   - setup values through getSmodulevalue(), rights/conditions through getConditionsvalue() /
 *     getCompanyConditionsvalue() / getCycleConditionsvalue(), belongs-to-group from the access table
 *
 * Sequences / ids, the Delivery way:
 *   - sheet id:      get_nextsequence1(date, 'productionSheet_id', <project or costcenter>, ...)
 *                    (Sequence_ByProject / Sequence_ByCostcent company conditions)
 *   - FG / RM ids:   get_nextsequencedt(max id of the sheet, sheet id, 'temp_productionSheet',
 *                    'productionSheet_dtincr', 'productionSheet_id', ...)  -- per-sheet detail counter
 *   - reference:     get_nextsequence_belongsToGroup(date, 'CashType_Reference', belongs-to-group, ...,
 *                    cashtype, journal type, project, costcenter, access cycle) on save
 *   See ps_next_sheet_id(), ps_next_detail_id(), ps_next_reference() below.
 */

session_start();

if (!isset($_SESSION['dbName']) || $_SESSION['dbName'] == "") {
    header("location:../index.php");
    exit;
}

// Legacy page (register_globals style): reads many request keys without isset(). Notices/warnings
// printed into the response break the JSON the grid ajax calls expect, so keep them in the log only.
error_reporting(E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_RECOVERABLE_ERROR);
ini_set('display_errors', '0');

include("config.inc.php");
include("Functions_Purchase.php");
include_once("Functions_UserAccess.php");

if (!defined('PS_ACCESS_FORM')) define('PS_ACCESS_FORM', 'Production Sheet');
// journal types used for the cashtype references (check them against your cashtype table)
if (!defined('PS_JOURNAL_TYPE')) define('PS_JOURNAL_TYPE', 'PS');
if (!defined('PD_JOURNAL_TYPE')) define('PD_JOURNAL_TYPE', 'PD');

function ps_req($name, $default = '') 
{
    if (isset($_POST[$name]) && $_POST[$name] !== '') return $_POST[$name];
    if (isset($_GET[$name])) return $_GET[$name];
    return $default;
}

$txtItemCode  = trim(strtoupper(ps_req('txtItemCode')));
$lstWarehouse = trim(strtoupper(ps_req('lstWarehouse')));
$type         = ps_req('type');
$txtEnergy    = ps_req('txtEnergy');
$txtRework    = ps_req('txtRework');
$txtVariance  = ps_req('txtVariance');
$txtLabor     = ps_req('txtLabor');
$FormType     = ps_req('FormType');
$mainmode     = ps_req('mainmode');
$mode         = ps_req('mode');

// Every other request value (SPrAdjId, PPrAdjDate, qty, cost, ...) is read the way the PHP 5 page did
// with register_globals, as Form_Delivery_Actions.php does; values set above are not overwritten.
if (!ini_get('register_globals')) {
    $superglobals = array($_SERVER, $_ENV, $_FILES, $_COOKIE, $_POST, $_GET);
    if (isset($_SESSION)) array_unshift($superglobals, $_SESSION);
    foreach ($superglobals as $superglobal) {
        extract($superglobal, EXTR_SKIP);
    }
}

// ids and numbers that go straight into SQL
foreach (array('SPrAdjId', 'PPrAdjId', 'SAdjId', 'SPrAdjDtId', 'PrdAdjDtId', 'FGID', 'txtProdAdjId', 'Scmixer_id',
    'SJobCardId', 'dtid', 'atid', 'AdjInId', 'AdjOutId', 'adjIn', 'adjOut') as $psIdVar) {
    if (isset($$psIdVar) && $$psIdVar !== '' && !is_array($$psIdVar)) $$psIdVar = (string)(int)$$psIdVar;
}
foreach (array('qty', 'cost', 'costbase1', 'costbase2', 'directcost', 'qtybefore', 'deductionamount', 'distributeCost', 'recipewh', 'weekSchedule', 'price') as $psNumVar) {
    if (isset($$psNumVar) && $$psNumVar !== '' && !is_array($$psNumVar)) $$psNumVar = (string)(float)str_replace(',', '', $$psNumVar);
}
// selected job cards: a list of ids
if (isset($selectedid)) $selectedid = implode(',', array_filter(array_map('intval', explode(',', (string)$selectedid))));

set_time_limit(0);

$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");

if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
    mysqli_query($connection, "SET NAMES 'utf8'");
    mysqli_query($connection, 'SET CHARACTER SET utf8');
    mysqli_set_charset($connection, 'utf8');
}

// text values that go into SQL between quotes
foreach (array('txtItemCode', 'lstWarehouse', 'txtProjectCodeDt', 'txtCostCentCodeDt', 'PPRAdjProjectCode', 'PPrAdjCostCentCode',
    'txtProjectCode', 'txtCostCentCode', 'PPrAdjCurr', 'vAdjCurr', 'txtCurr', 'curr', 'item_code', 'batchno', 'warehousecodeIN',
    'attr_code', 'attr_val', 'vshipingStat') as $psTxtVar) {
    if (isset($$psTxtVar) && !is_array($$psTxtVar)) $$psTxtVar = mysqli_real_escape_string($connection, $$psTxtVar);
}

/* ===================== setup / rights (as Form_Delivery_Actions.php) ===================== */

//User Access
$FI_BelongsToGrp = 0;
$query_login = "select ifnull(access_belongstogrp,0) as FI_BelongsToGrp
            from " . $_SESSION['dbLabel'] . ".access
            where access_code='" . mysqli_real_escape_string($connection, $_SESSION['useraccount']) . "' and access_id='" . (int)$_SESSION['accessid'] . "' ";
$resultlogin = mysqli_query($connection, $query_login);
while ($resultlogin && ($rows = mysqli_fetch_array($resultlogin))) {
    extract($rows);
}
$Login_negativeQty = getConditionsvalue('Login_negativeQty', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
if ($Login_negativeQty === '' || $Login_negativeQty === null) $Login_negativeQty = 0;

$DecimalBase  = getSmodulevalue('DecimalBase', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase1 = getSmodulevalue('DecimalBase1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$DecimalBase2 = getSmodulevalue('DecimalBase2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$base1        = getSmodulevalue('base1', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$base2        = getSmodulevalue('base2', 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

//Read From Module Table
$querymodule = " Select ifNull(Module_NegativeQuantity,0) As Module_NegativeQuantity, ifNull(Module_rawmaterial,0) As Module_RawMaterial, " .
    " ifNull(Module_SerialNo,0) As Module_SerialNo, ifNull(Module_PostToJournal,0) As Module_PostToJournal, " .
    " ifNull(Module_DoubleUnit,0) As Module_DoubleUnit, ifNull(Module_Unit1Method,0) As Module_Unit1Method, " .
    " ifNull(Module_Project,0) As Module_Project, ifNull(Module_Costcenter,0) As Module_CostCenter, " .
    " ifNull(Module_RestrictProjCost,0) As Module_RestrictProjCost, ifNull(Module_RestrictCost,0) As Module_RestrictCost, " .
    " ifNull(Module_ProjectDt,0) As Module_ProjectDt, ifNull(Module_CostCenterDt,0) As Module_CostCenterDt, " .
    " ifNull(Module_DivisionsDt,0) As Module_DivisionsDt, ifNull(Module_ExpireDate,0) As Module_ExpireDate, " .
    " ifNull(Module_DirectStockAI,0) As Module_DirectStockAI, ifNull(module_outconfirm, 0) as module_outconfirm, ifNull(Module_IsInvoice,0) As Module_IsInvoice, " .
    " ifNull(module_notification,0) as Module_Notification " .
    " From Module";
$resultmodule = mysqli_query($connection, $querymodule) or die(mysqli_error($connection));
while ($rowmodule = mysqli_fetch_array($resultmodule)) {
    extract($rowmodule);
}

// reference / sequence conditions now live in the company conditions (Form_Delivery_Actions.php)
$Module_ReferenceByBelongsToGroup = getCompanyConditionsvalue('Module_ReferenceByBelongsToGroup', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ReferenceByProject        = getCompanyConditionsvalue('Module_ReferenceByProject', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Module_ReferenceByCostcenter     = getCompanyConditionsvalue('Module_ReferenceByCostcenter', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Sequence_ByCostcent              = getCompanyConditionsvalue('Sequence_ByCostcent', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Sequence_ByProject               = getCompanyConditionsvalue('Sequence_ByProject', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

if (!isset($AdjustType)) $AdjustType = '';
if ($module_outconfirm == 1 && $AdjustType == 'O') $checkConfirm = 1;
else $checkConfirm = 0;

$queryAdjustSetup =  " Select ifNull(ShowCostCentLayout,0) As ShowCostCentLayout, ifNull(CurrencyBase,1) As SetupCurrencyBase, Warehouse_code As SetupDftWareHouse,Barcode, " .
    " ifnull(Adjustment_loadCharging,0) as Adjustment_loadCharging, ifnull(pack_stockOut,0) as pack_stockOut " .
    " From AdjustmentSetup ";
$resultAdjustSetup = mysqli_query($connection, $queryAdjustSetup) or die(mysqli_error($connection));
while ($rowAdjustSetup = mysqli_fetch_array($resultAdjustSetup)) {
    extract($rowAdjustSetup);
}

// access cycle of the form (cashtype references are kept per cycle)
$menutitle_id = '';
$accesscycle_id = '';
$resultaccessform_id = mysqli_query($connection, "Select menutitle_id from " . $_SESSION['dbLabel'] . ".accessforms where upper(accessform_name)=upper('" . PS_ACCESS_FORM . "') and upper(accessform_defaulttype)='DEFAULT'");
if ($resultaccessform_id && ($rowaccessform_id = mysqli_fetch_array($resultaccessform_id))) $menutitle_id = $rowaccessform_id['menutitle_id'];
if ($menutitle_id != '') {
    $resultaccesscycle_id = mysqli_query($connection, "Select accesscycle_id from " . $_SESSION['dbLabel'] . ".accesscycle where menutitle_id = " . (int)$menutitle_id . " and upper(concat(accessschema_name, '_', diryear)) = upper('" . mysqli_real_escape_string($connection, $_SESSION['dbName']) . "')");
    if ($resultaccesscycle_id && ($rowaccesscycle_id = mysqli_fetch_array($resultaccesscycle_id))) $accesscycle_id = $rowaccesscycle_id['accesscycle_id'];
}

$defaultwarehouse = '';
$warehouse_value = ($accesscycle_id != '') ? getCycleConditionsvalue('Default_Warehouse', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection, $accesscycle_id, $_SESSION['accessid']) : '';
if (is_array($warehouse_value)) $defaultwarehouse = isset($warehouse_value['Default_Warehouse']) ? $warehouse_value['Default_Warehouse'] : implode(', ', $warehouse_value);
else $defaultwarehouse = (string)$warehouse_value;

/* ===================== helpers ===================== */

// Row fetches that tolerate a failed query: PHP 5 returned false with a warning, PHP 8 throws a
// TypeError on mysqli_fetch_*(false). The page keeps its PHP 5 behaviour (no row = empty values).
function ps_fetch_array($result)
{
    return ($result instanceof mysqli_result) ? mysqli_fetch_array($result) : null;
}
function ps_fetch_row($result)
{
    return ($result instanceof mysqli_result) ? mysqli_fetch_row($result) : null;
}
function ps_num_rows($result)
{
    return ($result instanceof mysqli_result) ? mysqli_num_rows($result) : 0;
}

// a / b, 0 when b is 0 or empty (PHP 8 throws DivisionByZeroError)
function ps_div($a, $b)
{
    $b = (float)$b;
    return ($b == 0) ? 0 : ((float)$a / $b);
}

// sequence key used by get_nextsequence1(): project or costcenter when the company numbers by them
function ps_projcostcent($projectCode, $costcentCode)
{
    global $Sequence_ByCostcent, $Sequence_ByProject;
    if ($Sequence_ByCostcent == 1) return $costcentCode;
    if ($Sequence_ByProject == 1) return $projectCode;
    return '';
}

// new production sheet id ($mysqlDate as Y-m-d)
function ps_next_sheet_id($connection, $mysqlDate, $projectCode, $costcentCode)
{
    $projCostCent = ps_projcostcent($projectCode, $costcentCode);
    fbegin($connection);
    $id = get_nextsequence1("'" . $mysqlDate . "'", 'productionSheet_id', $projCostCent, $connection);
    fcommit($connection);
    return $id;
}

// new finished-good / raw-material line id of a sheet: per-sheet counter kept in
// temp_productionSheet.productionSheet_dtincr, as temp_deliveries.delivery_dtincr for deliveries
function ps_next_detail_id($connection, $sheetId)
{
    $sheetId = (int)$sheetId;
    $querydt = "select greatest(ifnull((select max(ProductionSheetFG_id) from temp_ProductionSheetFG where ProductionSheet_id = $sheetId),0), " .
        " ifnull((select max(ProductionSheetRM_id) from temp_ProductionSheetRM where ProductionSheet_id = $sheetId),0)) from dual";
    $resdt = mysqli_query($connection, $querydt) or die(mysqli_error($connection));
    $rowdt = mysqli_fetch_row($resdt);
    $MaxDtId = $rowdt[0];
    fbegin($connection);
    $id = get_nextsequencedt($MaxDtId, $sheetId, 'temp_productionSheet', 'productionSheet_dtincr', 'productionSheet_id', $connection);
    fcommit($connection);
    return $id;
}

// reference given on save, from the cashtype sequences (Form_Delivery_Actions.php); the old
// ProductionSheet_reference sequence is used while the form has no access cycle
function ps_next_reference($connection, $mysqlDate, $journalType, $oldSequenceName, $projectCode, $costcentCode, $cashType = '')
{
    global $FI_BelongsToGrp, $accesscycle_id, $Module_ReferenceByProject, $Module_ReferenceByCostcenter;
    fbegin($connection);
    if ($accesscycle_id != '') {
        $ref = get_nextsequence_belongsToGroup("'" . $mysqlDate . "'", 'CashType_Reference', $FI_BelongsToGrp, $connection, $cashType, $journalType, $projectCode, $costcentCode, $accesscycle_id);
    } else {
        if ($Module_ReferenceByCostcenter == 1) $projCostCent = $costcentCode;
        else if ($Module_ReferenceByProject == 1) $projCostCent = $projectCode;
        else $projCostCent = '';
        $ref = get_nextsequence1("'" . $mysqlDate . "'", $oldSequenceName, $projCostCent, $connection);
    }
    fcommit($connection);
    return $ref;
}

// CALL of a stored procedure: drop its extra result sets so the next query is not out of sync
function ps_call($connection, $query)
{
    $result = mysqli_query($connection, $query);
    while (mysqli_more_results($connection) && mysqli_next_result($connection)) {
        $extra = mysqli_store_result($connection);
        if ($extra) mysqli_free_result($extra);
    }
    return $result;
}

// d/m/Y (form) or Y-m-d [time] (database) -> Y-m-d
function ps_mysql_date($date)
{
    $date = trim((string)$date);
    if ($date === '') return date('Y-m-d');
    if (strpos($date, '/') !== false) return insertMySQLDate($date);
    return substr($date, 0, 10);
}

$message = '';
$WarningMsg = '';
$ErrorExists = 0;
$SaveAllow = 1;
$ExceedLockPeriod = 0;
$FG_id = '';
$vAdjRef = '';
if (!isset($ProdAdjustType)) $ProdAdjustType = '';
if (!isset($SPrAdjId)) $SPrAdjId = '';
if (!isset($PrdAdjDtId)) $PrdAdjDtId = '';
if (!isset($recipewh) || $recipewh === '') $recipewh = 1;

if ($ProdAdjustType == 'OUT') {
    $JourType = 'AR';
} else if ($ProdAdjustType == 'IN') {
    $JourType = 'AI';
}

if ($mainmode == 'loadSMall' && $selectedid != '') {
    $ErrorExists = 0;
    $message  = '';
    $productionSheetRMIdArr = array();
    $vAdjCurr = mysqli_real_escape_string($connection, ps_req('vAdjCurr'));
    if ($type == '') $type = 1;
    if ($vAdjCurr == '') $vAdjCurr = $base2;

    $querySM = "Select Scmixer_id,Scmixer_reference, max(Scmixer_Date), ItemCode, Scmixer_size, Scmixer_shift, sum(Scmixer_NbOfMixing), 
                              projectCode,date_format(Scmixer_Date,'%Y-%m-%d')
                FROM  Scmixer WHERE Scmixer_id in ($selectedid) group by ItemCode";
    $resultSM = mysqli_query($connection, $querySM);
    $rowSM = ps_fetch_array($resultSM);
    $Scmixer_id        = $rowSM[0];
    $Scmixer_Date      = $rowSM[2];
    $ItemCode          = $rowSM[3];
    $txtNumberOfMixing = $rowSM[6];
    $ProjectCode       = $rowSM[7];
    $Scmixer_Date1     = $rowSM[8];
    // new sheet id, numbered by date (and project/costcenter when the company numbers by them)
    $vPrAdjId = ps_next_sheet_id($connection, $Scmixer_Date1, $ProjectCode, '');

    fbegin($connection);
    $query = " INSERT INTO temp_ProductionSheet (ProductionSheet_id, ProductionSheet_reference, ProductionSheet_date,
                                                   Project_Code,  User_account,Currency_Code,ProductionSheet_BelongsToGroup) " .
        " VALUES ( " . $vPrAdjId . ", Null, '$Scmixer_Date1 00:00:00','$ProjectCode', '" . $_SESSION['useraccount'] . "','$vAdjCurr', $FI_BelongsToGrp)";
    //echo$query ;exit;

    if (!updateData($connection, $query, true)) {
        $ErrorExists = 1;
        $message  = mysqli_error($connection);
    } else {
        $SPrAdjId = $vPrAdjId;
        fcommit($connection);
    }
    if ($ErrorExists == 0) {
   
        $vPrAdjDtId = ps_next_detail_id($connection, $vPrAdjId);
        $directcost = 0;  

        $directcost = getDirectCost($selectedid, $Scmixer_Date1, $connection,$vAdjCurr,$ItemCode);
        if ($directcost == '') $directcost = 0;
        $directcostbase1 = ConvertCurrency($vAdjCurr, $base1, $Scmixer_Date,  $directcost, $connection);
        $directcostbase2 = ConvertCurrency($vAdjCurr, $base2, $Scmixer_Date,  $directcost, $connection);
        $queryQtyOut = "SELECT SUM(Reusable_Value) FROM Reusable
					LEFT JOIN Reusabledt ON Reusabledt.Reusable_Id = Reusable.Reusable_Id
					WHERE Reusabledt.relateddt_ScmixerId in ($selectedid) and Reusable_Type in ('RU', 'NRU')
					GROUP BY Reusable.Reusable_ItemCode";
        //echo$queryQtyOut;exit;
        $resultQtyOut = mysqli_query($connection, $queryQtyOut);
        $rowsQtyOut = ps_fetch_array($resultQtyOut);
        $QtyOut = $rowsQtyOut[0];
        if ($QtyOut == '') {
            $QtyOut = 0;
        }

        $qtyWaste = "SELECT SUM(Reusable_Value) FROM Reusable
					LEFT JOIN Reusabledt ON Reusabledt.Reusable_Id = Reusable.Reusable_Id
					WHERE Reusabledt.relateddt_ScmixerId in ($selectedid) and Reusable_Type in ('NRU')
					GROUP BY Reusable.Reusable_ItemCode";
        //echo$queryQtyOut;exit;
        $resultwate = mysqli_query($connection, $qtyWaste);
        $rowswate = ps_fetch_array($resultwate);
        $qtyWaste = $rowswate[0];
        if ($qtyWaste == '') {
            $qtyWaste = 0;
        }


       

        //$lstWarehouse = $config['AdjStockOut_WareHouseCode'];
        $lstWarehouse = getCycleConditionsvalue('AdjStockOut_WareHouseCode', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection, $accesscycle_id);
        $QtyIN = 0;
        $CostPriceIn = 0;
        $CostPriceInB1 = 0;
        $CostPriceInB2 = 0;
        $queryQtyIN = "SELECT SUM(reworker_Value),
          ifNull(MeanCostCur(item_reusable,reworker_Date, if('$vAdjCurr' = '$base2', 2, 1),  if('$vAdjCurr' = '$base2', '$base2', '$base1'), '$vAdjCurr'),0) as MeanCostAmount,
		  ifNull(MeanCostCur(item_reusable,reworker_Date, 1, '$base1', '$base1'),0) as MeanCostAmountB1,
		  ifNull(MeanCostCur(item_reusable,reworker_Date, 2, '$base2', '$base2'),0) as MeanCostAmountB2  
							FROM ReWorker
							LEFT JOIN ReWorkerdt ON ReWorkerdt.reworker_Id = ReWorker.reworker_Id
                            inner join items on items.item_code = reworker_ItemCode
							WHERE ReWorkerdt.relateddt_ScmixerId in ($selectedid)
							GROUP BY ReWorker.reworker_ItemCode";
        //echo$queryQtyIN;exit;
        $resultQtyIN = mysqli_query($connection, $queryQtyIN);
        while ($rowsQtyIN = ps_fetch_array($resultQtyIN)) {
            $QtyIN = $QtyIN + $rowsQtyIN[0];
            $CostPriceIn = $CostPriceIn + $rowsQtyIN[1];
            $CostPriceInB1 = $CostPriceInB1 + $rowsQtyIN[2];
            $CostPriceInB2 = $CostPriceInB2 + $rowsQtyIN[3];
        }

        if ($QtyIN == '') {
            $QtyIN = 0;
        }
        if ($CostPriceIn == '') {
            $CostPriceIn = 0;
        }
        if ($CostPriceInB1 == '') {
            $CostPriceInB1 = 0;
        }
        if ($CostPriceInB2 == '') {
            $CostPriceInB2 = 0;
        }
        $CostPriceIn = $CostPriceIn * $QtyIN;
        $CostPriceInB1 = $CostPriceInB1 * $QtyIN;
        $CostPriceInB2 = $CostPriceInB2 * $QtyIN;

        $query = " INSERT INTO temp_ProductionSheetFG (ProductionSheetFG_id, productionSheet_id, productionSheet_date, Item_Code, " .
            " project_code,warehouse_code,Currency_Code,directCost,directCostBase1,directCostBase2,ProductionSheetFG_quantityIn,ProductionSheetFG_quantityOut,ProductionSheetFG_CostIn, ProductionSheetFG_CostInBase1,ProductionSheetFG_CostInBase2,ProductionSheetFG_quantityWaste) " .
            " VALUES ( " . $vPrAdjDtId . "," . $vPrAdjId . ", '$Scmixer_Date1 00:00:00','$ItemCode','$ProjectCode','SF','$vAdjCurr',$directcost,$directcostbase1,$directcostbase2,
       $QtyIN,$QtyOut,$CostPriceIn, $CostPriceInB1,$CostPriceInB2, $qtyWaste )";
        $query; //exit;

        if (!updateData($connection, $query, true)) {
            $ErrorExists = 1;
            $message  = mysqli_error($connection);
        } else {
            $FG_id = $vPrAdjDtId;
        }


        $queryLoad = "select Item_CodePackDt,PackDt_Quantity,warehouse_code
					from packdt
					left join items on items.item_code=packdt.Item_CodePackDt
					where packdt.item_code like '%" . $ItemCode . "%'
                    and (date_format(PackDt_FromDate,'%Y-%m-%d')<='$Scmixer_Date1' or PackDt_FromDate is null)
					and (date_format(PackDt_ToDate,'%Y-%m-%d')>='$Scmixer_Date1' or PackDt_ToDate is null)
					order by Item_CodePackDt asc";

        $resLoad = mysqli_query($connection, $queryLoad);
        while ($rowpackdt  = ps_fetch_array($resLoad)) { 
            $message = mysqli_error($connection);
            $totBatchValRM = 0;
            $getsscmixer = "Select Scmixer_id,Scmixer_NbOfMixing from Scmixer where Scmixer_id in ($selectedid)";
            $resuktsc = mysqli_query($connection, $getsscmixer);
            while ($rowsc = ps_fetch_array($resuktsc)) {
                $Scmixer_id = $rowsc[0];
                $txtNumberOfMixing =  $rowsc[1];


                for ($col = 1; $col <= $txtNumberOfMixing; $col++) {
                    $sub_query = " SELECT ifNull(batchVal,'') " .
                        " FROM Scmixerdt " .
                        " WHERE ItemCode = '" . $ItemCode . "' and ItemCodePackDt='" . $rowpackdt[0] . "' " .
                        " and batchNb ='$col' and Scmixer_id='$Scmixer_id'";

                    $sub_result = selectData($connection, $sub_query);
                    $batchVal   = $sub_result[0];
                    if ($batchVal == '') {
                        $batchVal = $rowpackdt[1];
                    }

                    $totBatchVal   += $batchVal;
                    $totBatchValRM += $batchVal;
                }
            }
            $vPrRMAdjDtId = ps_next_detail_id($connection, $vPrAdjId);

            // $totBatchValAvgRM = $totBatchValRM/$txtNumberOfMixing;
            $totBatchValAvgRM = $totBatchValRM;

            $query = " INSERT INTO temp_ProductionSheetRM (ProductionSheetRM_id,ProductionSheetFG_id,ProductionSheet_id, ProductionSheet_date,
                                    project_code,Costcent_code,Warehouse_Code,
                            Item_Code,ProductionSheetRM_quantityBefore,Currency_Code) " .
                " VALUES ( $vPrRMAdjDtId, " . $vPrAdjDtId . ", " . $vPrAdjId . ", '$Scmixer_Date', '$ProjectCode', NULL, '$rowpackdt[2]', " .
                "         '$rowpackdt[0]',$totBatchValAvgRM,'$vAdjCurr') ";
            //echo$query;exit;
            $result = mysqli_query($connection, $query);
            $message = mysqli_error($connection);
            $productionSheetRMIdArr[] = $vPrRMAdjDtId;
        }

        $totBatchValAvg  = $totBatchVal;
        $curr            = $vAdjCurr;

        // $query = " Update  temp_ProductionSheetFG set" .
        //     " ProductionSheetFG_quantity='$totBatchValAvg' " .
        //     " WHERE ProductionSheetFG_id = '$vPrAdjDtId' ";
        // //echo$query;exit;
        // if (!updateData($connection, $query, true)) {
        //     $ErrorExists = 1;
        //     $message  = mysqli_error($connection);
        // }

        $vAdjDtQty = $totBatchValAvg;
        $queryRM  = " select ProductionSheetRM_id,ProductionSheetRM_quantityBefore,Item_Code from temp_ProductionSheetRM where ProductionSheetFG_id='$vPrAdjDtId'";
        //echo$queryRM;exit;
        $resultRM = mysqli_query($connection, $queryRM);
        $totalqtyAfter = 0;
        while ($rowsRM        = ps_fetch_array($resultRM)) {
            $vPrRMAdjDtId    = $rowsRM[0];
            $qtybefore       = $rowsRM[1];
            $Item_Codepackdt = $rowsRM[2];

            $packdt = "Select Item_Codepackdt, warehouse_code,ifnull($qtybefore,0),
                        ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), if('$vAdjCurr' = '$base2', 2, 1),  if('$vAdjCurr' = '$base2', '$base2', '$base1'), '$vAdjCurr',warehouse_code),0) as MeanCostAmount,
                        ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), 1, '$base1', '$base1',warehouse_code),0) as MeanCostAmountB1,
                        ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), 2, '$base2', '$base2',warehouse_code),0) as MeanCostAmountB2,
                        if(deduction_isper = 1, (ifnull($qtybefore,0))*(deduction_amount/100), deduction_amount),
                        if(deduction_isper = 1, ($qtybefore)*(deduction_amount/100), deduction_amount),Currency_code
                        from packdt  
                        where item_code='$ItemCode' and Item_Codepackdt='$Item_Codepackdt'
                        and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('$Scmixer_Date', '%Y-%m-%d')) <= date_format('$Scmixer_Date', '%Y-%m-%d')
                        and ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('$Scmixer_Date', '%Y-%m-%d')) >= date_format('$Scmixer_Date', '%Y-%m-%d')";
            //echo$packdt;exit;
            $respackdt = mysqli_query($connection, $packdt);
            while ($rowpackdt = ps_fetch_array($respackdt)) {
                if ($rowpackdt[6] == '') $rowpackdt[6] = 0;
                if ($rowpackdt[7] == '') $rowpackdt[7] = 0;
                if ($recipewh == 0) $rowpackdt[1] = $lstWarehouse;
                $qtybefore = $rowpackdt[2];
                $deductionamount = $rowpackdt[6];
                $packdtCurr = $rowpackdt[8];

                $qtyafter = $qtybefore -  $deductionamount;


                $ProductionSheetRM_Cost   = $rowpackdt[3];
                $ProductionSheetRM_CostB1 = $rowpackdt[4];
                $ProductionSheetRM_CostB2 = $rowpackdt[5];



                $totalqtyAfter = $totalqtyAfter + $qtyafter;
                $queryUpdRM = " UPDATE temp_ProductionSheetRM
        SET
            ProductionSheetRM_Quantity = $qtyafter,
            ProductionSheetRM_Cost = $ProductionSheetRM_Cost,
            ProductionSheetRM_CostB1 = $ProductionSheetRM_CostB1,
            ProductionSheetRM_CostB2 = $ProductionSheetRM_CostB2,
            ProductionSheetRM_quantityBefore = $qtybefore,
            ProductionSheetRM_deduction = $deductionamount
        WHERE ProductionSheetRM_id = $vPrRMAdjDtId ";
                //echo$queryUpdRM."<br>";//exit;
                $resUpdRM = mysqli_query($connection, $queryUpdRM);
            }
        }



        //exit;
        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $curr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '$curr' and Curdt_date <='$Scmixer_Date' )";
        $result = selectData($connection, $query);
        $rate_dt = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='$Scmixer_Date')";
        $result = selectData($connection, $query);
        $rate_dt1 = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='$Scmixer_Date' )";
        $result = selectData($connection, $query);
        $rate_dt2 = $result[0];



        Calculate_MasterAmounts($vPrAdjId, $rate_dt, $rate_dt1, $rate_dt2, $connection, $type);





        // $ProductionSheetFG_netTotalQuantity = $totalqtyAfter+ $QtyIn - $QtyOut;


        // echo$q;exit;
    }
    $selectedids = explode(",", $selectedid);
    foreach ($selectedids as $sc_id) {
        $q = "insert into temp_ScmixerProductionsheet(scmixer_id,Related_ProductionSheetId) values($sc_id, $vPrAdjId )";
        $res = mysqli_query($connection, $q);
    }

    header("Location: ./Form_LoadScheduleMixteDetails.php?PMode=1&GeneratedId=" . $vPrAdjId . "&message=" . $message . "&type=" . $type . "&option=1");
    exit;
}

//loadSM Mode
else if ($mainmode == "loadSM" && $Scmixer_id != '') {

    $ErrorExists = 0;
    $message  = '';
    $productionSheetRMIdArr = array();
    $vAdjCurr = mysqli_real_escape_string($connection, ps_req('vAdjCurr'));
    if ($vAdjCurr == '') $vAdjCurr = $base2;

    $querySM = "Select Scmixer_id,Scmixer_reference, Scmixer_Date, ItemCode, Scmixer_size, Scmixer_shift, Scmixer_NbOfMixing, projectCode,date_format(Scmixer_Date,'%Y-%m-%d')
       FROM  Scmixer WHERE Scmixer_id= '$Scmixer_id'";

    // echo $querySM;exit;
    $resultSM = mysqli_query($connection, $querySM);
    $rowSM = ps_fetch_array($resultSM);
    $Scmixer_id        = $rowSM[0];
    $Scmixer_Date      = $rowSM[2];
    $ItemCode          = $rowSM[3];
    $txtNumberOfMixing = $rowSM[6];
    $ProjectCode       = $rowSM[7];
    $Scmixer_Date1     = $rowSM[8];


    // new sheet id, numbered by date (and project/costcenter when the company numbers by them)
    $vPrAdjId = ps_next_sheet_id($connection, $Scmixer_Date1, $ProjectCode, '');

    fbegin($connection);
    $query = " INSERT INTO temp_ProductionSheet (ProductionSheet_id, ProductionSheet_reference, ProductionSheet_date,
                                                   Project_Code,  User_account,Currency_Code,related_ScmixerId,ProductionSheet_BelongsToGroup) " .
        " VALUES ( " . $vPrAdjId . ", Null, '$Scmixer_Date1 00:00:00','$ProjectCode', '" . $_SESSION['useraccount'] . "','$vAdjCurr',$Scmixer_id, $FI_BelongsToGrp)";
    //echo$query ;exit;

    if (!updateData($connection, $query, true)) {
        $ErrorExists = 1;
        $message  = mysqli_error($connection);
    } else {
        $SPrAdjId = $vPrAdjId;
        fcommit($connection);
    }
 
    if ($ErrorExists == 0) { 

        $vPrAdjDtId = ps_next_detail_id($connection, $vPrAdjId);

        // $queryDC  =  " select sum(if(directcost_Currency = '$vAdjCurr', ifnull(directcost_value,0),ifNull(convertcurfunc(directcost_Currency, '" . $vAdjCurr . "', '" . $Scmixer_Date1 . "', 0, 0, '', '', ifNull(directcost_value,0)),0) )) " .
        //     " from DirectCost " .
        //     " left join Scmixer on Scmixer.Scmixer_id=DirectCost.related_jobcardId " .
        //     " where  related_jobcardId='$Scmixer_id' and (directcost_type='SF' or directcost_type='Energy' or ifNull(directcost_type,'')='') " .
        //     " AND date_format(fromdate,'%Y-%m-%d') <= '$Scmixer_Date1' AND date_format(todate,'%Y-%m-%d') >= '$Scmixer_Date1' " .
        //     " group by related_jobcardId";
        $queryDC  =  "select sum(if(productcostingdt.Currency_Code = '$vAdjCurr', ifnull(productcostingdt_amount,0),ifNull(convertcurfunc(productcostingdt.Currency_Code, '" . $vAdjCurr . "', '" . $Scmixer_Date1 . "', 0, 0, '', '', ifNull(productcostingdt_amount,0)),0) )) " .
		" from productcostingdt " .
		" left join productcosting on productcosting.productcosting_id= productcostingdt.productcosting_id " .
		" left join Scmixer on Scmixer.Scmixer_id=productcosting.related_jobcardId " .
		" where  related_jobcardId in ($Scmixer_id) and (productcostingdt_section='SF' or productcostingdt_section='Energy' or ifNull(productcostingdt_section,'')='') " .
		" AND DATE_FORMAT(productcosting.productcosting_costingdate,'%Y-%m-%d') <= '$Scmixer_Date1' ". 
		" group by related_jobcardId";
        //  echo$queryDC;exit;
        $resultDC = mysqli_query($connection, $queryDC);
        $rowDC    = ps_fetch_array($resultDC);
        $directcost        = $rowDC[0];
        if ($directcost == '') $directcost = 0;
        $directcostbase1 = ConvertCurrency($vAdjCurr, $base1, $Scmixer_Date,  $directcost, $connection);
        $directcostbase2 = ConvertCurrency($vAdjCurr, $base2, $Scmixer_Date,  $directcost, $connection);

        $queryQtyOut = "SELECT SUM(Reusable_Value) 
							FROM Reusable
							LEFT JOIN Reusabledt ON Reusabledt.Reusable_Id = Reusable.Reusable_Id
							WHERE Reusable.related_ScmixerId = '$Scmixer_id'
                             and Reusable_Type in ('RU', 'NRU')
							GROUP BY Reusable.related_ScmixerId";
        //echo$queryQtyOut;exit;
        $resultQtyOut = mysqli_query($connection, $queryQtyOut);
        $rowsQtyOut = ps_fetch_array($resultQtyOut);
        $QtyOut = $rowsQtyOut[0];
        if ($QtyOut == '') {
            $QtyOut = 0;
        }

        
        $queryqtyWaste = "SELECT SUM(Reusable_Value) 
							FROM Reusable
							LEFT JOIN Reusabledt ON Reusabledt.Reusable_Id = Reusable.Reusable_Id
							WHERE Reusable.related_ScmixerId = '$Scmixer_id'
                             and Reusable_Type in ( 'NRU')
							GROUP BY Reusable.related_ScmixerId";
        //echo$queryqtyWaste;exit;
        $resultqtyWaste = mysqli_query($connection, $queryqtyWaste);
        $rowsqtyWaste = ps_fetch_array($resultqtyWaste);
        $qtyWaste = $rowsqtyWaste[0];
        if ($qtyWaste == '') {
            $qtyWaste = 0;
        }

        
        $lstWarehouse = $config['AdjStockOut_WareHouseCode'];

        $queryQtyIN = "SELECT SUM(reworker_Value),
          ifNull(MeanCostCur(item_reusable,reworker_Date, if('$vAdjCurr' = '$base2', 2, 1),  if('$vAdjCurr' = '$base2', '$base2', '$base1'), '$vAdjCurr'),0) as MeanCostAmount,
		  ifNull(MeanCostCur(item_reusable,reworker_Date, 1, '$base1', '$base1'),0) as MeanCostAmountB1,
		  ifNull(MeanCostCur(item_reusable,reworker_Date, 2, '$base2', '$base2'),0) as MeanCostAmountB2  
							FROM ReWorker
							LEFT JOIN ReWorkerdt ON ReWorkerdt.reworker_Id = ReWorker.reworker_Id
                            inner join items on items.item_code = reworker_ItemCode
							WHERE ReWorker.related_ScmixerId = '$Scmixer_id'
							GROUP BY ReWorker.related_ScmixerId";
        //echo$queryQtyIN;exit;
        $resultQtyIN = mysqli_query($connection, $queryQtyIN);
        $rowsQtyIN = ps_fetch_array($resultQtyIN);
        $QtyIN = $rowsQtyIN[0];
        $CostPriceIn = $rowsQtyIN[1];
        $CostPriceInB1 = $rowsQtyIN[2];
        $CostPriceInB2 = $rowsQtyIN[3];
        if ($QtyIN == '') {
            $QtyIN = 0;
        }
        if ($CostPriceIn == '') {
            $CostPriceIn = 0;
        }
        if ($CostPriceInB1 == '') {
            $CostPriceInB1 = 0;
        }
        if ($CostPriceInB2 == '') {
            $CostPriceInB2 = 0;
        }
        $CostPriceIn = $CostPriceIn * $QtyIN;
        $CostPriceInB1 = $CostPriceInB1 * $QtyIN;
        $CostPriceInB2 = $CostPriceInB2 * $QtyIN;



        $query = " INSERT INTO temp_ProductionSheetFG (ProductionSheetFG_id, productionSheet_id, productionSheet_date, Item_Code, " .
            " project_code,warehouse_code,Currency_Code,directCost,directCostBase1,directCostBase2,ProductionSheetFG_quantityIn,ProductionSheetFG_quantityOut,ProductionSheetFG_CostIn, ProductionSheetFG_CostInBase1,ProductionSheetFG_CostInBase2,ProductionSheetFG_quantityWaste) " .
            " VALUES ( " . $vPrAdjDtId . "," . $vPrAdjId . ", '$Scmixer_Date1 00:00:00','$ItemCode','$ProjectCode','SF','$vAdjCurr',$directcost,$directcostbase1,$directcostbase2,
       $QtyIN,$QtyOut,$CostPriceIn, $CostPriceInB1,$CostPriceInB2, $qtyWaste )";
        //echo$query;exit;

        if (!updateData($connection, $query, true)) {
            $ErrorExists = 1;
            $message  = mysqli_error($connection);
        } else {
            $FG_id = $vPrAdjDtId;
        }

        $queryLoad = "select Item_CodePackDt,PackDt_Quantity,warehouse_code
					from packdt
					left join items on items.item_code=packdt.Item_CodePackDt
					where packdt.item_code like '%" . $ItemCode . "%'
                    and (date_format(PackDt_FromDate,'%Y-%m-%d')<='$Scmixer_Date1' or PackDt_FromDate is null)
					and (date_format(PackDt_ToDate,'%Y-%m-%d')>='$Scmixer_Date1' or PackDt_ToDate is null)
					order by Item_CodePackDt asc";

        $resLoad = mysqli_query($connection, $queryLoad);
        while ($rowpackdt  = ps_fetch_array($resLoad)) {
            $message = mysqli_error($connection);
            $totBatchValRM = 0;

            for ($col = 1; $col <= $txtNumberOfMixing; $col++) {
                $sub_query = " SELECT ifNull(batchVal,'') " .
                    " FROM Scmixerdt " .
                    " WHERE ItemCode = '" . $ItemCode . "' and ItemCodePackDt='" . $rowpackdt[0] . "' " .
                    " and batchNb ='$col' and Scmixer_id='$Scmixer_id'";

                $sub_result = selectData($connection, $sub_query);
                $batchVal   = $sub_result[0];
                if ($batchVal == '') {
                    $batchVal = $rowpackdt[1];
                }

                $totBatchVal   += $batchVal;
                $totBatchValRM += $batchVal;
            }



            $vPrRMAdjDtId = ps_next_detail_id($connection, $vPrAdjId);

            // $totBatchValAvgRM = $totBatchValRM/$txtNumberOfMixing;
            $totBatchValAvgRM = $totBatchValRM;

            $query = " INSERT INTO temp_ProductionSheetRM (ProductionSheetRM_id,ProductionSheetFG_id,ProductionSheet_id, ProductionSheet_date,
                                    project_code,Costcent_code,Warehouse_Code,
                            Item_Code,ProductionSheetRM_quantityBefore,Currency_Code) " .
                " VALUES ( $vPrRMAdjDtId, " . $vPrAdjDtId . ", " . $vPrAdjId . ", '$Scmixer_Date', '$ProjectCode', NULL, '$rowpackdt[2]', " .
                "         '$rowpackdt[0]',$totBatchValAvgRM,'$vAdjCurr') ";
            //echo$query;exit;
            $result = mysqli_query($connection, $query);
            $message = mysqli_error($connection);
            $productionSheetRMIdArr[] = $vPrRMAdjDtId;
        }
        // echo$totBatchVal;exit;

        //Check For Linked SM
        $linkedCount  = 1;
        $queryLinked  = "select Scmixer_Id from Scmixer_Linked where Scmixer_relatedId='$Scmixer_id'";
        $resultLinked = mysqli_query($connection, $queryLinked);
        $linkedCount  += ps_num_rows($resultLinked);
        while ($rowsLinked   = ps_fetch_array($resultLinked)) {
            $ScmixerLinked_Id  = $rowsLinked[0];

            if ($ScmixerLinked_Id != '') {

                $querySMLinked  = "Select Scmixer_id,Scmixer_reference, Scmixer_Date, ItemCode, Scmixer_size, Scmixer_shift, Scmixer_NbOfMixing, projectCode
                FROM  Scmixer WHERE Scmixer_id= '$ScmixerLinked_Id'";
                //echo $querySM;exit;
                $resultSMLinked = mysqli_query($connection, $querySMLinked);
                $rowSMLinked    = ps_fetch_array($resultSMLinked);
                $ScmixerLinked_Id        = $rowSMLinked[0];
                $ItemCodeLinked          = $rowSMLinked[3];
                $txtNumberOfMixingLinked = $rowSMLinked[6];


 
                $queryLoadLinked = "select Item_CodePackDt,PackDt_Quantity,warehouse_code
					from packdt
					left join items on items.item_code=packdt.Item_CodePackDt
					where packdt.item_code like '%" . $ItemCodeLinked . "%'
                    and (date_format(PackDt_FromDate,'%Y-%m-%d')<='$Scmixer_Date1' or PackDt_FromDate is null)
					and (date_format(PackDt_ToDate,'%Y-%m-%d')>='$Scmixer_Date1' or PackDt_ToDate is null)
					order by Item_CodePackDt asc";

                $resLoadLinked = mysqli_query($connection, $queryLoadLinked);
                while ($rowpackdtLinked  = ps_fetch_array($resLoadLinked)) {
                    $message = mysqli_error($connection);
                    $totBatchValRMLinked = 0;

                    for ($col = 1; $col <= $txtNumberOfMixingLinked; $col++) {
                        $sub_query = " SELECT ifNull(batchVal,'') " .
                            " FROM Scmixerdt " .
                            " WHERE ItemCode = '" . $ItemCodeLinked . "' and ItemCodePackDt='" . $rowpackdtLinked[0] . "' " .
                            " and batchNb ='$col' and Scmixer_id='$ScmixerLinked_Id'";

                        $sub_result = selectData($connection, $sub_query);
                        $batchValLinked   = $sub_result[0];
                        if ($batchValLinked == '') {
                            $batchValLinked = $rowpackdtLinked[1];
                        }

                        $totBatchValLinked   += $batchValLinked;
                        $totBatchValRMLinked += $batchValLinked;
                    }

                    $totBatchValAvgRMLinked = $totBatchValRMLinked;

                    $query = " update temp_ProductionSheetRM set ProductionSheetRM_quantityBefore= ProductionSheetRM_quantityBefore+($totBatchValAvgRMLinked)
                where ProductionSheetFG_id='" . $vPrAdjDtId . "' and ProductionSheet_id='" . $vPrAdjId . "' and Item_Code='" . $rowpackdtLinked[0] . "'";
                    //echo$query;exit;
                    $result = mysqli_query($connection, $query);
                    $message = mysqli_error($connection);
                }
            }
        }
        // echo$totBatchValAvgRMLinked;exit;
        // echo$linkedCount;exit;


        $totBatchVal = $totBatchVal + $totBatchValLinked;
        //end linked


        // $totBatchValAvg = $totBatchVal/$txtNumberOfMixing;
        $totBatchValAvg  = $totBatchVal;
        $curr            = $vAdjCurr;

        $query = " Update  temp_ProductionSheetFG set" .
            " ProductionSheetFG_quantity='$totBatchValAvg' " .
            " WHERE ProductionSheetFG_id = '$vPrAdjDtId' ";
        //echo$query;exit;
        if (!updateData($connection, $query, true)) {
            $ErrorExists = 1;
            $message  = mysqli_error($connection);
        }

        $vAdjDtQty = $totBatchValAvg;
        $queryRM  = " select ProductionSheetRM_id,ProductionSheetRM_quantityBefore,Item_Code from temp_ProductionSheetRM where ProductionSheetFG_id='$vPrAdjDtId'";
        //echo$queryRM;exit;
        $resultRM = mysqli_query($connection, $queryRM);
        $totalqtyAfter = 0;
        while ($rowsRM        = ps_fetch_array($resultRM)) {
            $vPrRMAdjDtId    = $rowsRM[0];
            $qtybefore       = $rowsRM[1];
            $Item_Codepackdt = $rowsRM[2];
            // $packdt = "Select Item_Codepackdt, warehouse_code,ifnull($qtybefore,0) * $vAdjDtQty,
            // ifNull(MeanCostCur(Item_Codepackdt, '$Mixte_Date', 1, '$base1', '$vAdjCurr'),0) MeanCostAmount,
            // ifNull(MeanCostCur(Item_Codepackdt, '$Mixte_Date', 1, '$base1', '$base1'),0) MeanCostAmountB1,
            // ifNull(MeanCostCur(Item_Codepackdt, '$Mixte_Date', 2, '$base2', '$base2'),0) MeanCostAmountB2,
            // if(deduction_isper = 1, (ifnull($qtybefore,0) * $vAdjDtQty)*(deduction_amount/100), deduction_amount),
            // if(deduction_isper = 1, ($qtybefore)*(deduction_amount/100), deduction_amount)
            // from packdt 
            // where item_code='$ItemCode' and Item_Codepackdt='$Item_Codepackdt'
            // and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('$Mixte_Date', '%Y-%m-%d')) <= date_format('$Mixte_Date', '%Y-%m-%d')
            // and ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('$Mixte_Date', '%Y-%m-%d')) >= date_format('$Mixte_Date', '%Y-%m-%d')";

            //  if('$type'=1,PackDt_CostPercentage,
            //             ifNull(MeanCostCur(Item_Codepackdt, '$Scmixer_Date', 1, '$base1', '$vAdjCurr'),0)) as MeanCostAmount,


            $packdt = "Select Item_Codepackdt, warehouse_code,ifnull($qtybefore,0),
                        ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), if('$vAdjCurr' = '$base2', 2, 1),  if('$vAdjCurr' = '$base2', '$base2', '$base1'), '$vAdjCurr',warehouse_code),0) as MeanCostAmount,
                        ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), 1, '$base1', '$base1',warehouse_code),0) as MeanCostAmountB1,
                        ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), 2, '$base2', '$base2',warehouse_code),0) as MeanCostAmountB2,
                        if(deduction_isper = 1, (ifnull($qtybefore,0))*(deduction_amount/100), deduction_amount),
                        if(deduction_isper = 1, ($qtybefore)*(deduction_amount/100), deduction_amount),Currency_code
                        from packdt  
                        where item_code='$ItemCode' and Item_Codepackdt='$Item_Codepackdt'
                        and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('$Scmixer_Date', '%Y-%m-%d')) <= date_format('$Scmixer_Date', '%Y-%m-%d')
                        and ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('$Scmixer_Date', '%Y-%m-%d')) >= date_format('$Scmixer_Date', '%Y-%m-%d')";
            // ifNull(MeanCostCur(Item_Codepackdt, '$Scmixer_Date', 1, '$base1', '$vAdjCurr'),0) as MeanCostAmount,
            // ifNull(MeanCostCur(Item_Codepackdt, '$Scmixer_Date', 1, '$base1', '$base1'),0) MeanCostAmountB1,
            //  ifNull(MeanCostCur(Item_Codepackdt, '$Scmixer_Date', 2, '$base2', '$base2'),0) MeanCostAmountB2,
            //echo$packdt;exit;
            $respackdt = mysqli_query($connection, $packdt);
            while ($rowpackdt = ps_fetch_array($respackdt)) {
                if ($rowpackdt[6] == '') $rowpackdt[6] = 0;
                if ($rowpackdt[7] == '') $rowpackdt[7] = 0;
                if ($recipewh == 0) $rowpackdt[1] = $lstWarehouse;
                $qtybefore = $rowpackdt[2];
                $deductionamount = $rowpackdt[6];
                $packdtCurr = $rowpackdt[8];
                //$deductionamount = $rowpackdt[7];
                // $qtyafter =$rowpackdt[2] -  $rowpackdt[6];
                $qtyafter = $qtybefore -  $deductionamount;

                // if($type==1){
                //     if($curr==$packdtCurr){
                //         $ProductionSheetRM_Cost = $rowpackdt[3];
                //     }else{
                //         $ProductionSheetRM_Cost =  ConvertCurrency($packdtCurr, $curr, $Scmixer_Date, $rowpackdt[3], $connection);
                //     }

                //     $ProductionSheetRM_CostB1 =  ConvertCurrency($curr, $base1, $Scmixer_Date, $ProductionSheetRM_Cost, $connection);
                //     $ProductionSheetRM_CostB2 =  ConvertCurrency($curr, $base2, $Scmixer_Date, $ProductionSheetRM_Cost, $connection);
                // }else{
                $ProductionSheetRM_Cost   = $rowpackdt[3];
                $ProductionSheetRM_CostB1 = $rowpackdt[4];
                $ProductionSheetRM_CostB2 = $rowpackdt[5];
                //}


                //     $queryUpdRM = " UPDATE temp_ProductionSheetRM
                // SET
                //     ProductionSheetRM_Quantity = $qtyafter,
                //     ProductionSheetRM_Cost = $rowpackdt[3],
                //     ProductionSheetRM_CostB1 = $rowpackdt[4],
                //     ProductionSheetRM_CostB2 = $rowpackdt[5],
                //     ProductionSheetRM_deduction = $deductionamount
                // WHERE ProductionSheetRM_id = $vPrRMAdjDtId ";
                $totalqtyAfter = $totalqtyAfter + $qtyafter;
                $queryUpdRM = " UPDATE temp_ProductionSheetRM
        SET
            ProductionSheetRM_Quantity = $qtyafter,
            ProductionSheetRM_Cost = $ProductionSheetRM_Cost,
            ProductionSheetRM_CostB1 = $ProductionSheetRM_CostB1,
            ProductionSheetRM_CostB2 = $ProductionSheetRM_CostB2,
            ProductionSheetRM_quantityBefore = $qtybefore,
            ProductionSheetRM_deduction = $deductionamount
        WHERE ProductionSheetRM_id = $vPrRMAdjDtId ";
                //echo$queryUpdRM."<br>";exit;
                $resUpdRM = mysqli_query($connection, $queryUpdRM);
            }
        }



        //exit;
        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $curr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '$curr' and Curdt_date <='$Scmixer_Date' )";
        $result = selectData($connection, $query);
        $rate_dt = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='$Scmixer_Date')";
        $result = selectData($connection, $query);
        $rate_dt1 = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='$Scmixer_Date' )";
        $result = selectData($connection, $query);
        $rate_dt2 = $result[0];



        Calculate_MasterAmounts($vPrAdjId, $rate_dt, $rate_dt1, $rate_dt2, $connection, $type);


        // $ProductionSheetFG_netTotalQuantity = $totalqtyAfter -  $QtyOut;
        //     $q =  "Update temp_ProductionSheetFG set ProductionSheetFG_Quantity  =  $totalqtyAfter,unitDirectCost=directcost/ ($totalqtyAfter+ $QtyIN),
        // unitDirectCostB1=directCostBase1/($totalqtyAfter+ $QtyIN),unitDirectCostB2=directCostBase2/($totalqtyAfter+ $QtyIN),
        // ProductionSheetFG_netTotalQuantity=$ProductionSheetFG_netTotalQuantity+$QtyIN,netCostPrice=(directcost+ProductionSheetFG_Cost+ProductionSheetFG_CostIn)/($ProductionSheetFG_netTotalQuantity+$QtyIN),
        // netCostPricebase1=(directcostbase1+ProductionSheetFG_Costb1+ProductionSheetFG_CostInbase1)/($ProductionSheetFG_netTotalQuantity+$QtyIN),
        // netCostPricebase2=(directcostbase2+ProductionSheetFG_Costb2+ProductionSheetFG_CostInbase2)/($ProductionSheetFG_netTotalQuantity+$QtyIN)
        // where ProductionSheetFG_id='$vPrAdjDtId'";
        //     //exit;
        //     $resUpdRM = mysqli_query($connection, $q) or die(mysql_query());

        //     $q =  "Update temp_ProductionSheetFG set unitDirectCost=directcost/(ProductionSheetFG_Quantity+ProductionSheetFG_quantityIn),
        // unitDirectCostB1=directCostBase1/(ProductionSheetFG_Quantity+ProductionSheetFG_quantityIn),unitDirectCostB2=directCostBase2/(ProductionSheetFG_Quantity+ProductionSheetFG_quantityIn),
        // ProductionSheetFG_netTotalQuantity=((ProductionSheetFG_quantityIn + ProductionSheetFG_Quantity) - ProductionSheetFG_quantityOut),
        // netCostPrice=((directcost+ProductionSheetFG_Cost+ProductionSheetFG_CostIn)/(ProductionSheetFG_netTotalQuantity+ProductionSheetFG_quantityIn)),
        // netCostPricebase1=((directcostbase1+ProductionSheetFG_Costb1+ProductionSheetFG_CostInbase1)/(ProductionSheetFG_netTotalQuantity+ProductionSheetFG_quantityIn)),
        // netCostPricebase2=((directcostbase2+ProductionSheetFG_Costb2+ProductionSheetFG_CostInbase2)/(ProductionSheetFG_netTotalQuantity+ProductionSheetFG_quantityIn))


        // where ProductionSheetFG_id='$vPrAdjDtId'";
        //     $resUpdRM = mysqli_query($connection, $q);


        // $ProductionSheetFG_netTotalQuantity = $totalqtyAfter+ $QtyIn - $QtyOut;


        // echo$q;exit;
    }
    $q = "insert into temp_ScmixerProductionsheet(scmixer_id,Related_ProductionSheetId) values($Scmixer_id, $vPrAdjId )";
    $res = mysqli_query($connection, $q);

    header("Location:./Form_ProductionSheet.php?txtProdAdjId=" . $vPrAdjId . "&type=" . $type);
    exit;
}

if ($mode == 'consumption' && $txtProdAdjId != '') {
    foreach (array('txtEnergy', 'txtRework', 'txtVariance', 'txtLabor') as $psCons) {
        if ($$psCons !== '') $$psCons = (string)(float)str_replace(',', '', $$psCons);
    }
    if ($txtEnergy == '') {
        $txtEnergy = 'NULL';
    }
    if ($txtRework == '') {
        $txtRework = 'NULL';
    }
    if ($txtVariance == '') {
        $txtVariance = 'NULL';
    }
    if ($txtLabor == '') {
        $txtLabor = 'NULL';
    }
    $query = "update temp_ProductionSheet set 
    ProductionSheet_Energy=$txtEnergy,
    ProductionSheet_Rework=$txtRework,
    ProductionSheet_Variance=$txtVariance,
    ProductionSheet_Labor=$txtLabor
    where ProductionSheet_id=$txtProdAdjId";
    $result = mysqli_query($connection, $query) or die(mysqli_error($connection));
    header("Location:./Form_Consumption.php?txtProdAdjId=" . $txtProdAdjId . "&FormType=" . $FormType . "&actionmode=done");
    exit;
}

if ($mode == 'calculebaseamount') {
    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "' )";
    $result = selectData($connection, $query);
    $rate_dt = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "')";
    $result = selectData($connection, $query);
    $rate_dt1 = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "' )";
    $result = selectData($connection, $query);
    $rate_dt2 = $result[0];

    $pricebase1 = ps_div(($price * $rate_dt), $rate_dt1);
    $pricebase2 = ps_div(($price * $rate_dt), $rate_dt2);
    echo $pricebase1;
    echo "[BRK]";
    echo $pricebase2;
    exit;
} else if ($mode == 'getcostperinch') {
    $query = "Select costperinch from ProdRecipeDensityFG
	 inner join ProdRecipeDensity on ProdRecipeDensity.ProdRecipe_Id = ProdRecipeDensityFG.ProdRecipe_Id
	 where item_code = '$item_code' and ProdRecipe_batchNo = '$batchno'";
    $result = selectData($connection, $query);
    $cotsperinch =  $result[0];
    echo "[BRK]";
    echo $cotsperinch;
    echo "[BRK]";
    exit;
}
if ($mode == 'getProjectDesc') {
    $project_code = mysqli_real_escape_string($connection, ps_req('project_code'));

    $query = "select project_name from project where project_code= '$project_code' ";
    $result = mysqli_query($connection, $query);
    $row = ps_fetch_row($result);
    $message = mysqli_error($connection);
    $project_name = $row[0];

    if ($message != '') {
        echo "[BRK]";
        echo 0;
        echo "[BRK]";
        echo $message;
    } else {
        echo "[BRK]";
        echo 1;
        echo "[BRK]";
        echo $project_name;
    }

    exit; 
} else if ($mode == "submitattribute") {
    //echo"TEST";exit;
    $queryexist = "select * from temp_cuttingattributes where Cuttingdt_id=" . $dtid . " and itemParam_code = '" . $attr_code . "'";
    $resexist = mysqli_query($connection, $queryexist);
    $numexist = ps_num_rows($resexist);
    $trans = ps_req('trans');
    $attr = ps_req('attr');
    if ($numexist > 0) {
        $queryatt = "update temp_cuttingattributes set CuttingAttr_value = '" . $attr_val . "'  where Cuttingdt_id=" . $dtid . " and itemParam_code = '" . $attr_code . "'";
    } else {

        $queryatt = "insert into temp_cuttingattributes (Cuttingdt_id,itemParam_code,CuttingAttr_value)  values ($dtid,'" . $attr_code . "','" . $attr_val . "' ) ";
    }
    // echo$queryatt ;exit;
    $resatt = mysqli_query($connection, $queryatt);
    $message = mysqli_error($connection);
    header("Location: ./SetAttribute.php?dtid=" . $dtid . "&message=" . $message . "&Trans=" . $trans . "&attr=" . $attr);
    exit;
}

if ($mode == "deleteattribute") {
    $queryattr = "delete from  temp_cuttingattributes where CuttingAtt_id=" . $atid;
    //exit;
    $resattr = mysqli_query($connection, $queryattr);
    $message = mysqli_error($connection);
    header("Location: ./SetAttribute.php?dtid=" . $dtid . "&message=" . $message . "&attr=" . $attr);
    exit;
}
/*
 * Semi-Finished confirmation (Form_SemiFinishedConfirmation.php):
 *   - updateStatusConfirm: one sheet, vshipingStat 1 = confirm / 0 = unconfirm, SSaId = productionSheet_id;
 *     with bulkAjax=1 it answers JSON {success, message} (Confirm All / Unconfirm All), otherwise it
 *     redirects back to the confirmation page with its filters;
 *   - confirmSelected: the checked sheets (selectedIds), confirms only the unconfirmed ones.
 * A sheet that is open for editing (in temp_productionSheet) is never changed.
 */
if (!defined('SFC_ACCESS_FORM')) define('SFC_ACCESS_FORM', 'Confirm Semi Finished');
if (!defined('SFC_PAGE')) define('SFC_PAGE', 'Form_SemiFinishedConfirmation.php');

// [confirm right, unconfirm right] from getformdetails (App / Mod), PHP 5 listuserdir.FI_SemiFinishedconfirm as fallback
function ps_confirm_rights($connection)
{
	$app = 0;
	$mod = 0;
	$found = false;
	if (function_exists('getformdetails') && isset($_SESSION['accessschemaid'])) {
		$res = getformdetails(SFC_ACCESS_FORM, $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
		$row = ($res instanceof mysqli_result) ? mysqli_fetch_row($res) : null;
		if ($row) {
			$found = true;
			$app = (int)$row[1];
			$mod = (int)$row[2];
		}
	}
	if (!$found) {
		$res = mysqli_query($connection, "select ifnull(FI_SemiFinishedconfirm,0) from " . $_SESSION['dbLabel'] . ".listuserdir where usercode='" . mysqli_real_escape_string($connection, $_SESSION['useraccount']) . "' and Upper(concat(companyname,'_',DirYear)) = Upper('" . mysqli_real_escape_string($connection, $_SESSION['dbName']) . "')");
		$row = ($res instanceof mysqli_result) ? mysqli_fetch_row($res) : null;
		if ($row) $app = $mod = (int)$row[0];
	}
	$noRestrictions = function_exists('getConditionsvalue') ? (int)getConditionsvalue('NO_RESTRICTIONS', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection) : 0;
	if ($noRestrictions == 1) {
		$app = 1;
		$mod = 1;
	}
	return array($app, $mod);
}

// notify that a semi-finished sheet was confirmed: the users with SEMIFINISHED_CONFIRM access,
// the person who created the sheet and the person who confirmed it
function ps_notify_confirmed($connection, $sheetId)
{
	$sheetId = (int)$sheetId;
	$res = mysqli_query($connection, "select ifnull(ProductionSheet_reference,''), ifnull(User_account,'') from productionSheet where productionSheet_id = $sheetId");
	$sheet = ($res instanceof mysqli_result) ? mysqli_fetch_row($res) : null;
	if (!$sheet) return;
	$ref = (string)$sheet[0];

	$recipients = array();
	$resUsers = mysqli_query($connection, "SELECT user_code FROM " . $_SESSION['dbLabel'] . ".Notification_Access WHERE Notification_Name = 'SEMIFINISHED_CONFIRM' AND View_Access = 1");
	while (($resUsers instanceof mysqli_result) && ($u = mysqli_fetch_row($resUsers))) $recipients[$u[0]] = $u[0];
	if ($sheet[1] != '') $recipients[$sheet[1]] = $sheet[1];
	$recipients[$_SESSION['useraccount']] = $_SESSION['useraccount'];

	$refSql  = mysqli_real_escape_string($connection, $ref);
	$descSql = mysqli_real_escape_string($connection, 'Semi-Finished ' . $ref . ' was confirmed');
	$bySql   = mysqli_real_escape_string($connection, $_SESSION['useraccount']);
	foreach ($recipients as $recipient) {
		mysqli_query($connection, "INSERT INTO `notification` (notification_type, notification_action, notification_description, notification_reference,
				notification_createduser, notification_date, notification_done, notification_checked, trans_id, notification_table, notification_field, createdby_user)
			VALUES ('SEMIFINISHED_CONFIRMED', 'SEMIFINISHED', '$descSql', '$refSql', '" . mysqli_real_escape_string($connection, $recipient) . "', NOW(), 0, 0,
				$sheetId, 'Productionsheet', 'ProductionSheet_id', '$bySql')");
	}
}

function ps_confirm_back_url($message)
{
	$keys = array('fromdate' => array('txtFromDate', 'fromdate'), 'todate' => array('txtToDate', 'todate'), 'search_PO' => array('search_PO'), 'groupBy' => array('groupBy'), 'perpage' => array('perpage'));
	$params = array();
	foreach ($keys as $key => $names) {
		$value = '';
		foreach ($names as $name) {
			$value = (string)ps_req($name);
			if ($value !== '') break;
		}
		$params[$key] = $value;
	}
	$params['message'] = $message;
	return SFC_PAGE . '?' . http_build_query($params);
}

if ($mode == "updateStatusConfirm") { 
	$newStatus = ((string)ps_req('vshipingStat') === '1') ? 1 : 0;
	$SSaId = (int)ps_req('SSaId');
	$bulkAjax = (ps_req('bulkAjax') == '1');
	list($canConfirm, $canUnconfirm) = ps_confirm_rights($connection);

	$ok = false;
	$message = '';
	if ($SSaId <= 0) {
		$message = 'No production sheet selected';
	} else if (($newStatus == 1 && $canConfirm != 1) || ($newStatus == 0 && $canUnconfirm != 1)) {
		$message = 'You do not have the right to do this';
	} else {
		$resTemp = mysqli_query($connection, "select productionSheet_id from temp_productionSheet where productionSheet_id = $SSaId");
		$resCur = mysqli_query($connection, "select ifnull(productionSheet_Confirmed,0) from productionSheet where productionSheet_id = $SSaId");
		$rowCur = ($resCur instanceof mysqli_result) ? mysqli_fetch_row($resCur) : null;
		if (($resTemp instanceof mysqli_result) && mysqli_num_rows($resTemp) > 0) {
			$message = 'This production sheet is open for editing';
		} else if (!$rowCur) {
			$message = 'Production sheet not found';
		} else if ((int)$rowCur[0] == $newStatus) {
			$message = 'No change';
		} else {
			$query = "update productionSheet set productionSheet_Confirmed = $newStatus, productionSheet_ConfirmedBy = '" . mysqli_real_escape_string($connection, $_SESSION['useraccount']) . "' where productionSheet_id = $SSaId";
			$ok = (bool)mysqli_query($connection, $query);
			if ($ok && $newStatus == 1) ps_notify_confirmed($connection, $SSaId);
			$message = $ok ? ($newStatus == 1 ? 'Confirmed' : 'Unconfirmed') : mysqli_error($connection);
		}
	}

	if ($bulkAjax) {
		header('Content-Type: application/json');
		echo json_encode(array('success' => $ok, 'message' => $message));
		exit;
	}
	header("Location: " . ps_confirm_back_url($message));
	exit;
}
if ($mode == "confirmSelected") {
	list($canConfirm, $canUnconfirm) = ps_confirm_rights($connection);

	$ids = array();
	foreach (explode(',', (string)ps_req('selectedIds')) as $id) {
		$id = (int)trim($id);
		if ($id > 0) $ids[$id] = $id;
	}

	$pendingIds = array();
	if ($canConfirm == 1 && count($ids) > 0) {
		// not confirmed yet and not open for editing
		$queryPending = "select productionSheet.productionSheet_id from productionSheet " .
			" left join temp_productionSheet on temp_productionSheet.productionSheet_id = productionSheet.productionSheet_id " .
			" where productionSheet.productionSheet_id in (" . implode(',', $ids) . ") and ifNull(productionSheet.productionSheet_Confirmed,0) = 0 " .
			" and temp_productionSheet.productionSheet_id is null";
		$resPending = mysqli_query($connection, $queryPending) or die(mysqli_error($connection));
		while ($rowPending = mysqli_fetch_row($resPending)) {
			$pendingIds[] = (int)$rowPending[0];
		}
	}

	if (count($pendingIds) > 0) {
		$query = "update productionSheet set productionSheet_Confirmed = 1, productionSheet_ConfirmedBy = '" . mysqli_real_escape_string($connection, $_SESSION['useraccount']) . "' where productionSheet_id in (" . implode(',', $pendingIds) . ")";
		mysqli_query($connection, $query) or die(mysqli_error($connection));
		foreach ($pendingIds as $confirmedId) ps_notify_confirmed($connection, $confirmedId);
	}

	$message = ($canConfirm == 1) ? count($pendingIds) . " record(s) confirmed" : 'You do not have the right to do this';
	if ($canConfirm == 1 && count($ids) > count($pendingIds)) $message .= ", " . (count($ids) - count($pendingIds)) . " skipped";
	header("Location: " . ps_confirm_back_url($message));
	exit;
}

if ($mode == 'getcost' && $item_code != '') {

    //if($item_calculatedCost == 1){
    //$query = "SELECT ifNull(MeanCostCur2('" . $item_code . "', '" . insertMySQLDate($date) . "', 1, '" . $base1 . "', '" . $base1 . "'),0) From Dual ";
    $query = "SELECT ifNull(MeanCostCurByWH('" . $item_code . "', '" . insertMySQLDate($date) . "', 1, '" . $base1 . "', '" . $base1 . "', '$lstWarehouse'),0) From Dual ";

    $result = selectData($connection, $query);
    //echo $query;
    $ItemCostBase1 = $result[0];
    //}
    if (empty($ItemCost)) $ItemCost = 0;

    $query = "SELECT ifNull(MeanCostCurByWH('" . $item_code . "', '" . insertMySQLDate($date) . "', 2, '" . $base2 . "', '" . $base2 . "','$lstWarehouse'),0) From Dual ";
    $result = selectData($connection, $query);
    //echo $query;
    $ItemCostBase2 = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $curr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' and Curdt_date <='" . insertMySQLDate($date) . "' )";
    $result = selectData($connection, $query);
    $rate_dt = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='" . insertMySQLDate($date) . "')";
    $result = selectData($connection, $query);
    $rate_dt1 = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='" . insertMySQLDate($date) . "' )";
    $result = selectData($connection, $query);
    $rate_dt2 = $result[0];

    if ($curr == $base1) $ItemCost = $ItemCostBase1;
    else if ($curr == $base2) $ItemCost = $ItemCostBase2;
    else $ItemCost = $ItemCostBase1 * $rate_dt;


    //}
    echo $ItemCost;
    echo "[BRK]";
    echo $ItemCostBase1;
    echo "[BRK]";
    echo $ItemCostBase2;

    exit;
}
if ($mode == 'calculcost') {

    if ($distributeCost == 1) {
        $q = " Select Sum(ProductionSheetRM_Cost*ProductionSheetRM_Quantity), Sum(ProductionSheetRM_CostB1*ProductionSheetRM_Quantity),Sum(ProductionSheetRM_CostB2*ProductionSheetRM_Quantity) from  temp_ProductionSheetRM where ProductionSheet_id = $vPrAdjId";
        $resultq = mysqli_query($connection, $q);
        $row = ps_fetch_array($resultq);
        $totalcostOut = $row[0];
        $totalcostOutbase1 = $row[1];
        $totalcostOutbase2 = $row[2];
        $param = "Select itemdt_value from itemsdt where item_code = '$item_code' and upper(ItemParam_Code) = upper('height')";
        $resultparam = mysqli_query($connection, $param);
        $rowvalue = ps_fetch_array($resultparam);
        $paramvalue = $rowvalue[0];
        if ($paramvalue == '') $paramvalue = 1;

        $query = " Select sum(ProductionSheetFG_Quantity * ifnull(itemdt_value,1)) from  temp_ProductionSheetFG
	               left join itemsdt on itemsdt.item_code = temp_ProductionSheetFG.item_code  
				   where ProductionSheet_id = $vPrAdjId and upper(ItemParam_Code) = upper('height') ";
        if ($dtid != '')  $query  = $query . " and ProductionSheetFG_id <> $dtid ";
        $result = mysqli_query($connection, $query);
        $row = ps_fetch_array($result);
        if ($row[0] != '') {
            $totalqty = $row[0] + ($qty * $paramvalue);
            $cost = ps_div((($qty * $paramvalue) * $totalcostOut), $totalqty);
            $costbase1 = ps_div((($qty * $paramvalue) * $totalcostOutbase1), $totalqty);
            $costbase2 = ps_div((($qty * $paramvalue) * $totalcostOutbase2), $totalqty);
            $cost = ps_div($cost, $qty);
            $costbase1 = ps_div($costbase1, $qty);
            $costbase2 = ps_div($costbase2, $qty);
            $queryin = " Select ProductionSheetFG_id, ProductionSheetFG_Quantity, Adjust_relatedId, ifnull(itemdt_value,1)
	  from  temp_ProductionSheetFG
	  left join itemsdt on itemsdt.item_code = temp_ProductionSheetFG.item_code   
	  where ProductionSheet_id = $vPrAdjId  and upper(ItemParam_Code) = upper('height')";
            if ($dtid != '')  $queryin  = $queryin . " and ProductionSheetFG_id <> $dtid ";
            $resulte = mysqli_query($connection, $queryin);

            while ($row2 = ps_fetch_array($resulte)) {
                $cost1 = ps_div((($row2[1] * $row2[3]) * $totalcostOut), $totalqty);
                $cost2base1 = ps_div((($row2[1] * $row2[3]) * $totalcostOutbase1), $totalqty);
                $cost2base2 = ps_div((($row2[1] * $row2[3]) * $totalcostOutbase2), $totalqty);
                $cost1 = ps_div($cost1, $row2[1]);
                $cost2base1 = ps_div($cost2base1, $row2[1]);
                $cost2base2 = ps_div($cost2base2, $row2[1]);
                $update = " Update temp_ProductionSheetFG set ProductionSheetFG_Cost = $cost1, ProductionSheetFG_CostB1 = $cost2base1, ProductionSheetFG_CostB2 = $cost2base2 
	                 where ProductionSheetFG_id = $row2[0] ";
                mysqli_query($connection, $update);

                /*$update = " Update temp_adjustmentdt set adjustmentdt_Price = $cost1, adjustmentdt_PriceBase1 = $cost2base1, adjustmentdt_PriceBase2 = $cost2base2 
	                 where adjustmentdt_id = $row2[2] ";
				mysqli_query($connection, $update);
				*/
            }
        } else {
            //echo "<br> ".$totalcostOut;
            //echo "<br> ".$qty." * ".$paramvalue;
            $cost = ps_div($totalcostOut, $qty);
            $costbase1 = ps_div($totalcostOutbase1, $qty);
            $costbase2 = ps_div($totalcostOutbase2, $qty);
        }
    } else {
        // $query = "SELECT ifNull(MeanCostCur2('" . $item_code . "', '" . insertMySQLDate($date) . "', 1, '" . $base1 . "', '" . $base1 . "'),0) From Dual ";
        $query = "SELECT ifNull(MeanCostCurByWH('" . $item_code . "', '" . insertMySQLDate($date) . "', 1, '" . $base1 . "', '" . $base1 . "','" . $warehousecodeIN . "'),0) From Dual ";
        $result = selectData($connection, $query);
        //echo $query; 
        $costbase1 = $result[0];
        //}
        if (empty($ItemCost)) $ItemCost = 0;

        //ifNull(MeanCostCurByWH(Item_Codepackdt,'$Scmixer_Date', 1, '$base1', '$vAdjCurr',warehouse_code),0) as MeanCostAmount,
        //$query = "SELECT ifNull(MeanCostCur2('" . $item_code . "', '" . insertMySQLDate($date) . "', 2, '" . $base2 . "', '" . $base2 . "'),0) From Dual ";
        $query = "SELECT ifNull(MeanCostCurByWH('" . $item_code . "', '" . insertMySQLDate($date) . "', 2, '" . $base2 . "', '" . $base2 . "','" . $warehousecodeIN . "'),0) From Dual ";
        $result = selectData($connection, $query);
        //echo $query;
        $costbase2 = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $curr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' and Curdt_date <='" . insertMySQLDate($date) . "' )";
        $result = selectData($connection, $query);
        $rate_dt = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='" . insertMySQLDate($date) . "')";
        $result = selectData($connection, $query);
        $rate_dt1 = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='" . insertMySQLDate($date) . "' )";
        $result = selectData($connection, $query);
        $rate_dt2 = $result[0];

        if ($curr == $base1) $cost = $costbase1;
        else if ($curr == $base2) $cost = $costbase2;
        else $cost = $ItemCostBase1 * $rate_dt;
    }

    echo "[BRK]";
    echo $cost;
    echo "[BRK]";
    echo $costbase1;
    echo "[BRK]";
    echo $costbase2;
    exit;
}
if ($mode == "submitrecord" || $mode == "submitrecord-ajax") {

    $ErrorExists = 0;
    $InsertAllow = 1;


    $vAdjDate         = $PPrAdjDate;
    $vAdjCurr         = $PPrAdjCurr;
    $vAdjProjectCode  = $PPRAdjProjectCode;
    $vAdjCostCentCode = $PPrAdjCostCentCode;

    $vAdjRemark       = $PPrAdjRemark;
    // txtItemCode / txtCostCentCodeDt were read (and escaped) at the top of the page


    if (!isset($vAdjCurr))
        $vAdjCurr = $base1;


    $vAdjProjectCode  = "" . $vAdjProjectCode;
    $vAdjCostCentCode = "" . $vAdjCostCentCode;

    if ($vAdjCostCentCode == '')    $CostCentCode = 'Null';
    else    $CostCentCode = "'" . $vAdjCostCentCode . "'";

    if ($vAdjProjectCode == '')    $ProjectCode = 'Null';
    else    $ProjectCode = "'" . $vAdjProjectCode . "'";


    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "' )";
    $result = selectData($connection, $query);
    $rate_dt = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "')";
    $result = selectData($connection, $query);
    $rate_dt1 = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "' )";
    $result = selectData($connection, $query);
    $rate_dt2 = $result[0];




    //Check For Project and Costcenter Codes Before Insert
    if ($vAdjCostCentCode != '') {
        $sub_query = " Select Count(Costcent_code) From Costcent " .
            " Where Costcent_code = '" . $vAdjCostCentCode . "'";
        $sub_result = selectData($connection, $sub_query);
        if ($sub_result[0] == 0) {
            $ErrorExists = 1;
            $message = 'Insert not allowed. Please check for Costcenter Code.';
        }
    }
    if ($vAdjProjectCode != '') {
        $sub_query = " Select Count(Project_Code) From Project " .
            " Where Project_Code = '" . $vAdjProjectCode . "'";
        $sub_result = selectData($connection, $sub_query);
        if ($sub_result[0] == 0) {
            $ErrorExists = 1;
            $message = 'Insert not allowed. Please check for Project Code.';
        }
    }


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
    $txtProjectCodeDt = "" . $txtProjectCodeDt;
    if ($txtProjectCodeDt != '') {
        $sub_query = " Select Count(Project_Code) From Project " .
            " Where Project_Code = '" . $txtProjectCodeDt . "'";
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
    $batchno = mysqli_real_escape_string($connection, ps_req('batchno'));
    if ($batchno == '') $batchno = "NULL";
    else $batchno = "'" . $batchno . "'";
    $vAdjDate1 = explode("/", $vAdjDate);
    $prodate = $vAdjDate1[2] . "-" . $vAdjDate1[1] . "-" . $vAdjDate1[0];
    $weekSchedule = (int)ps_req('weekSchedule');
    if ($weekSchedule == '') $weekSchedule = 0;
    if ($SPrAdjId == "" && $ErrorExists == 0) {
        // new sheet id, numbered by date (and project/costcenter when the company numbers by them)
        $vPrAdjId = ps_next_sheet_id($connection, ps_mysql_date($vAdjDate), $vAdjProjectCode, $vAdjCostCentCode);
        fbegin($connection);


        $query = " INSERT INTO temp_ProductionSheet (ProductionSheet_id, ProductionSheet_reference, ProductionSheet_date, ProductionSheet_Remark, Currency_Code, 
		                                              Project_Code, Costcent_code,  User_account, productionSheet_batchNo,productionSheet_weekSchedule) " .
            " VALUES ( " . $vPrAdjId . ", Null, '$prodate 00:00:00', '" . mysqli_real_escape_string($connection, trim($vAdjRemark)) . "', '" . $vAdjCurr . "', " .
            "          $ProjectCode, $CostCentCode, '" . $_SESSION['useraccount'] . "', $batchno , $weekSchedule)";

        $query;
        $result = mysqli_query($connection, $query);


        if ($result) {
            $SPrAdjId = $vPrAdjId;
            $PPrAdjId = $vPrAdjId;
            fcommit($connection);
        } else {
            $PPrAdjId = "";
            $SPrAdjId = "";
            $message  = mysqli_error($connection);
            frollback($connection);
        }
    }
    if ($SPrAdjId != "" && $PrdAdjDtId == "" && $ErrorExists == 0) {



        if ($Module_ProjectDt == 1) {
            if ($txtProjectCodeDt == '')    $ProjectCodeDt = 'Null';
            else    $ProjectCodeDt = "'" . $txtProjectCodeDt . "'";
        } else {
            $ProjectCodeDt = $ProjectCode;
        }
        if ($Module_CostCenterDt == 1) {
            if ($txtCostCentCodeDt == '')    $CostCentCodeDt = 'Null';
            else    $CostCentCodeDt = "'" . $txtCostCentCodeDt . "'";
        } else {
            $CostCentCodeDt = $CostCentCode;
        }



        $vAdjDtQty        = 0;
        $vAdjDtQty2       = 0;
        $vAdjDtPrice      = 0;
        $vAdjDtPriceBase1 = 0;
        $vAdjDtPriceBase2 = 0;

        $vAdjDtDirectStkDbt = '';
        $vAdjDtDirectStkCrd = '';
        $vAdjDtDirectStkCur = '';

        $QtyExistExceeded   = 0;


        if ($ErrorExists == 0) {
            $vAdjDtQty        = $qty;
            $vAdjDtPrice      = $cost;
            if ($vAdjDtPrice == '') $vAdjDtPrice = 0;
            if ($vAdjDtQty == '') $vAdjDtQty = 0;
            $vAdjDtPriceBase1 = $costbase1;
            if ($vAdjDtPriceBase1 == '') {
                $vAdjDtPriceBase1 = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt1);
            }

            $vAdjDtPriceBase2 = $costbase2;
            if ($vAdjDtPriceBase2 == '') {
                $vAdjDtPriceBase2 = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt2);
            }


            $sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
                " ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), ifNull(Item_Unit, 0) " .
                " FROM Items WHERE Item_Code = '" . $txtItemCode . "'";
            $sub_result = selectData($connection, $sub_query);
            $ItemVat          = $sub_result[0];
            $ItemGroupCode   = $sub_result[1];
            $ItemProd        = $sub_result[2];
            $ItemTTCInc      = $sub_result[3];
            $ItemCurr         = $sub_result[4];
            $ItemCostMethod  = $sub_result[5];
            $ItemNonStock    = $sub_result[6];
            $ItemUnit        = $sub_result[7];

            $vItemUnitCoef = 0;
            $vItemUnit2Qty = 0;
            if ($Module_DoubleUnit == 1) {
                $vItemUnitCoef = $ItemUnit;
                $vItemUnit2Qty = $vAdjDtQty2;
            }


            //If Item NonStock Is False And Stock Out Case Then Check On QtyExists For The Item
            if ($ItemNonStock == 0) {

                $sub_query  = " select QtyExists('" . $txtItemCode . "', '" . $lstWarehouse . "', '" . insertMySQLDate($vAdjDate) . "', 0, '" . $JourType . "', '', '') QtyExists From Dual ";


                $sub_result = selectData($connection, $sub_query);
                $vItemQtyExists = 0;
                $vItemQtyExists = $sub_result[0];

                if (abs($vAdjDtQty) > $vItemQtyExists && abs($vAdjDtQty) > 0)
                    $QtyExistExceeded = 1;
            }

            if ($directcost == '') $directcost = 0;
            $directcostbase1 = ConvertCurrency($vAdjCurr, $base1, insertMySQLDate($vAdjDate),  $directcost, $connection);
            $directcostbase2 = ConvertCurrency($vAdjCurr, $base2, insertMySQLDate($vAdjDate),  $directcost, $connection);
            if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {

                if ($ProdAdjustType == "IN") {
                    $vPrAdjDtId = ps_next_detail_id($connection, $SPrAdjId);

                    fbegin($connection);
                    $query = " INSERT INTO temp_ProductionSheetFG (ProductionSheetFG_id,ProductionSheet_id, Currency_Code, ProductionSheet_date, project_code,Costcent_code,Warehouse_Code,
					                            Item_Code, ProductionSheetFG_Quantity,ProductionSheetFG_Cost ,ProductionSheetFG_CostB1,ProductionSheetFG_CostB2,directcost, directcostBase1, directcostBase2) " .
                        " VALUES ( " . $vPrAdjDtId . ", " . $SPrAdjId . ", '" . $vAdjCurr . "', '$prodate 00:00:00', $ProjectCodeDt, $CostCentCodeDt, '" . mysqli_real_escape_string($connection, trim($lstWarehouse)) . "', " .
                        "          '" . trim(strtoupper($txtItemCode)) . "', $vAdjDtQty, $vAdjDtPrice, $vAdjDtPriceBase1, $vAdjDtPriceBase2, $directcost, $directcostbase1 ,$directcostbase2) ";

                    $result = mysqli_query($connection, $query);

                    if ($result) {
                        $FG_id = $vPrAdjDtId;
                        fcommit($connection);

                        // Insert Rm From Packdt
                        // $packdt = "Select Item_Codepackdt, warehouse_code,ifnull(packdt_quantity,0) * $vAdjDtQty,
                        //                   ifNull(MeanCostCur(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$vAdjCurr'),0) MeanCostAmount,
                        //                   ifNull(MeanCostCur(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$base1'),0) MeanCostAmountB1,
                        //                   ifNull(MeanCostCur(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 2, '$base2', '$base2'),0) MeanCostAmountB2,
                        //                   if(deduction_isper = 1, (ifnull(packdt_quantity,0) * $vAdjDtQty)*(deduction_amount/100), deduction_amount)
                        //         from packdt where item_code='$txtItemCode' and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')) <= date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')
                        //                            and  ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')) >= date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')";

                        $packdt = "Select Item_Codepackdt, warehouse_code,ifnull(packdt_quantity,0) * $vAdjDtQty,
                                          ifNull(MeanCostCurByWH(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', if('$vAdjCurr' = '$base2', 2, 1), if('$vAdjCurr' = '$base2', '$base2','$base1'), '$vAdjCurr',warehouse_code),0) MeanCostAmount,
                                          ifNull(MeanCostCurByWH(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$base1',warehouse_code),0) MeanCostAmountB1,
                                          ifNull(MeanCostCurByWH(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 2, '$base2', '$base2',warehouse_code),0) MeanCostAmountB2,
                                          if(deduction_isper = 1, (ifnull(packdt_quantity,0) * $vAdjDtQty)*(deduction_amount/100), deduction_amount)
                                from packdt where item_code='$txtItemCode' and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')) <= date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')
                                                   and  ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')) >= date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')";
                        $totalqtyAfter = 0;
                        $respackdt = mysqli_query($connection, $packdt);
                        while ($rowpackdt = ps_fetch_array($respackdt)) {
                            $vPrRMAdjDtId = ps_next_detail_id($connection, $SPrAdjId);
                            if ($rowpackdt[6] == '') $rowpackdt[6] = 0;
                            if ($recipewh == 0) $rowpackdt[1] = $lstWarehouse;
                            $qtybefore = $rowpackdt[2];
                            $deductionamount = $rowpackdt[6];
                            $qtyafter = $rowpackdt[2] -  $rowpackdt[6];
                            $totalqtyAfter = $totalqtyAfter + $qtyafter;


                            $query = " INSERT INTO temp_ProductionSheetRM (ProductionSheetRM_id,ProductionSheetFG_id,ProductionSheet_id, Currency_Code, ProductionSheet_date, project_code,Costcent_code,Warehouse_Code,
					                            Item_Code, ProductionSheetRM_Quantity,ProductionSheetRM_Cost ,ProductionSheetRM_CostB1,ProductionSheetRM_CostB2,ProductionSheetRM_quantityBefore, ProductionSheetRM_deduction) " .
                                " VALUES ( $vPrRMAdjDtId, " . $vPrAdjDtId . ", " . $SPrAdjId . ", '" . $vAdjCurr . "', '" . insertMySQLDate($vAdjDate) . "', $ProjectCodeDt, $CostCentCodeDt, '$rowpackdt[1]', " .
                                "         '$rowpackdt[0]', $qtyafter, $rowpackdt[3], $rowpackdt[4],$rowpackdt[5],$qtybefore, $deductionamount ) ";

                            $result = mysqli_query($connection, $query);
                            $message = mysqli_error($connection);
                        }
                    } else {
                        $FG_id = "";
                        $ErrorExists = 1;
                        $message  = mysqli_error($connection);
                        frollback($connection);
                    }
                    $ProductionSheetFG_netTotalQuantity = $totalqtyAfter;
                    $q =  "Update temp_ProductionSheetFG set ProductionSheetFG_netTotalQuantity=$ProductionSheetFG_netTotalQuantity
                                where ProductionSheetFG_id='$FG_id'";
                    //exit;
                    $resUpdRM = mysqli_query($connection, $q);
                } else   if ($ProdAdjustType == "OUT") {
                    $FG_id = $FGID;

                    $vPrRMAdjDtId = ps_next_detail_id($connection, $SPrAdjId);

                    fbegin($connection);
                    $query = " Insert Into  temp_ProductionSheetRM (ProductionSheetRM_id,ProductionSheetFG_id,ProductionSheet_id, Currency_Code, ProductionSheet_date, project_code,Costcent_code,Warehouse_Code,
					                            Item_Code, ProductionSheetRM_Quantity,ProductionSheetRM_Cost ,ProductionSheetRM_CostB1,ProductionSheetRM_CostB2) " .
                        " VALUES ( " . $vPrRMAdjDtId . ", $FGID, " . $SPrAdjId . ", '" . $vAdjCurr . "', '" . insertMySQLDate($vAdjDate) . "', $ProjectCodeDt, $CostCentCodeDt, '" . mysqli_real_escape_string($connection, trim($lstWarehouse)) . "', " .
                        "          '" . trim(strtoupper($txtItemCode)) . "', $vAdjDtQty, $vAdjDtPrice, $vAdjDtPriceBase1, $vAdjDtPriceBase2) ";

                    $result = mysqli_query($connection, $query);

                    if ($result) {
                        fcommit($connection);
                    } else {
                        $ErrorExists = 1;
                        $message  = mysqli_error($connection);
                        frollback($connection);
                    }
                }
            } else {
                //$ErrorExists = 1;
                $message  = "Qty[" . abs($vAdjDtQty) . "] exceeds Existing Qty[$vItemQtyExists] for Item (" . $txtItemCode . ")";
            }
        }

        if ($ErrorExists == 0) {
            //Calculating Master Amounts
            $CalculateResult = Calculate_MasterAmounts($SPrAdjId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
            $message  = $message . $CalculateResult;

            // $qupdate =  "Update temp_ProductionSheetFG set
            //            netCostPrice=(ifnull(directcost,0)+ifnull(ProductionSheetFG_Cost,0)+ifnull(ProductionSheetFG_CostIn,0))/(ProductionSheetFG_netTotalQuantity),
            //                  netCostPricebase1=(ifnull(directcostbase1,0)+ifnull(ProductionSheetFG_Costb1,0)+ifnull(ProductionSheetFG_CostInbase1,0))/(ProductionSheetFG_netTotalQuantity),
            //                  netCostPricebase2=(ifnull(directcostbase2,0)+ifnull(ProductionSheetFG_Costb2,0)+ifnull(ProductionSheetFG_CostInbase2,0))/(ProductionSheetFG_netTotalQuantity)
            //                     where ProductionSheetFG_id=$FG_id";
            // //exit;
            // $resUpdRM = mysqli_query($connection, $qupdate) or die(mysql_query());
        }
    } // End Case Insert In Detail Tables
    //exit;
} else if ($mode == "import") {

    $ErrorExists = 0;
    $InsertAllow = 1;


    $vAdjDate         = $PPrAdjDate;
    $vAdjCurr         = $PPrAdjCurr;
    $vAdjProjectCode  = $PPRAdjProjectCode;
    $vAdjCostCentCode = $PPrAdjCostCentCode;

    $vAdjRemark       = $PPrAdjRemark;



    if (!isset($vAdjCurr))
        $vAdjCurr = $base1;


    $vAdjProjectCode  = "" . $vAdjProjectCode;
    $vAdjCostCentCode = "" . $vAdjCostCentCode;

    if ($vAdjCostCentCode == '')    $CostCentCode = 'Null';
    else    $CostCentCode = "'" . $vAdjCostCentCode . "'";

    if ($vAdjProjectCode == '')    $ProjectCode = 'Null';
    else    $ProjectCode = "'" . $vAdjProjectCode . "'";


    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "' )";
    $result = selectData($connection, $query);
    $rate_dt = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "')";
    $result = selectData($connection, $query);
    $rate_dt1 = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='" . insertMySQLDate($vAdjDate) . "' )";
    $result = selectData($connection, $query);
    $rate_dt2 = $result[0];


    $batchno = mysqli_real_escape_string($connection, ps_req('batchno'));
    if ($batchno == '') $batchno = "NULL";
    else $batchno = "'" . $batchno . "'";

    $weekSchedule = (int)ps_req('weekSchedule');
    if ($weekSchedule == '') $weekSchedule = 0;
    if ($SPrAdjId == "" && $ErrorExists == 0) {
        // new sheet id, numbered by date (and project/costcenter when the company numbers by them)
        $vPrAdjId = ps_next_sheet_id($connection, ps_mysql_date($vAdjDate), $vAdjProjectCode, $vAdjCostCentCode);
        fbegin($connection);
        $query = " INSERT INTO temp_ProductionSheet (ProductionSheet_id, ProductionSheet_reference, ProductionSheet_date, ProductionSheet_Remark, Currency_Code, 
                                                          Project_Code, Costcent_code,  User_account, productionSheet_batchNo,productionSheet_weekSchedule) " .
            " VALUES ( " . $vPrAdjId . ", Null, '" . insertMySQLDate($vAdjDate) . "', '" . mysqli_real_escape_string($connection, trim($vAdjRemark)) . "', '" . $vAdjCurr . "', " .
            "          $ProjectCode, $CostCentCode, '" . $_SESSION['useraccount'] . "', $batchno , $weekSchedule)";

        $query;
        $result = mysqli_query($connection, $query);


        if ($result) {
            $SPrAdjId = $vPrAdjId;
            $PPrAdjId = $vPrAdjId;
            fcommit($connection);
        } else {
            $PPrAdjId = "";
            $SPrAdjId = "";
            $message  = mysqli_error($connection);
            frollback($connection);
        }
    }
    if ($SPrAdjId != "" && $PrdAdjDtId == "" && $ErrorExists == 0) {


        // (the PHP 5 page ran getimagesize() on the Excel file here; its result was never used)

        $foldername = 'uploads';
        if (!file_exists($foldername)) {
            mkdir("./uploads", 0700);
        }

        $fileName = $_FILES["image"]["name"];
        $fileTmpLoc = $_FILES["image"]["tmp_name"];
        // Path and file name
        $pathAndName = "uploads/" . $fileName;
        $pathAndName1 = "./uploads/" . $fileName;
        // Run the move_uploaded_file() function here
        $moveResult = move_uploaded_file($fileTmpLoc, $pathAndName);




        require_once('Spreadsheet/Excel/Reader.php');
        $excel = new Spreadsheet_Excel_Reader();
        $excel->read($pathAndName1);


        $x = 2;
        $arrayemp = array();
        while ($x <= $excel->sheets[0]['numRows']) { ///rowwwww

            $txtItemCode = $excel->sheets[0]['cells'][$x][1];
            //  $itemdesc = $excel->sheets[0]['cells'][$x][2];
            $lstWarehouse = $excel->sheets[0]['cells'][$x][2];
            $vAdjDtQty = $excel->sheets[0]['cells'][$x][3];
            $txtProjectCodeDt = $excel->sheets[0]['cells'][$x][5];
            $txtCostCentCodeDt = $excel->sheets[0]['cells'][$x][6];
            $txtItemCode = trim($txtItemCode);
            if ($Module_ProjectDt == 1) {
                if ($txtProjectCodeDt == '')    $ProjectCodeDt = 'Null';
                else    $ProjectCodeDt = "'" . $txtProjectCodeDt . "'";
            } else {
                $ProjectCodeDt = $ProjectCode;
            }

            $ProjectCodeDt = $ProjectCode;
            if ($Module_CostCenterDt == 1) {
                if ($txtCostCentCodeDt == '')    $CostCentCodeDt = 'Null';
                else    $CostCentCodeDt = "'" . $txtCostCentCodeDt . "'";
            } else {
                $CostCentCodeDt = $CostCentCode;
            }
            $CostCentCodeDt = $CostCentCode;


            $vAdjDtQty2       = 0;
            $vAdjDtPrice      = 0;
            $vAdjDtPriceBase1 = 0;
            $vAdjDtPriceBase2 = 0;

            $vAdjDtDirectStkDbt = '';
            $vAdjDtDirectStkCrd = '';
            $vAdjDtDirectStkCur = '';
            $item_code = $txtItemCode;
            $item_code = trim($item_code);
            $item_code = preg_replace('/[^\x20-\x7E]/', '', $item_code);
            $txtItemCode = $item_code;

            $lstWarehouse = trim($lstWarehouse);
            $lstWarehouse = preg_replace('/[^\x20-\x7E]/', '', $lstWarehouse);
            // values from the Excel file go into SQL
            $txtItemCode  = mysqli_real_escape_string($connection, strtoupper($txtItemCode));
            $lstWarehouse = mysqli_real_escape_string($connection, strtoupper($lstWarehouse));


            $QtyExistExceeded   = 0;
            // $getcost = "Select  ifNull(MeanCostCur('$txtItemCode', '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$vAdjCurr'),0) MeanCostAmount,
            //                                   ifNull(MeanCostCur('$txtItemCode', '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$base1'),0) MeanCostAmountB1,
            //                                   ifNull(MeanCostCur('$txtItemCode', '" . insertMySQLDate($vAdjDate) . "', 2, '$base2', '$base2'),0) MeanCostAmountB2 FROM DUAL";


            $getcost = "Select  ifNull(MeanCostCurByWH('$txtItemCode', '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$vAdjCurr','$lstWarehouse'),0) MeanCostAmount,
                                              ifNull(MeanCostCurByWH('$txtItemCode', '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$base1','$lstWarehouse'),0) MeanCostAmountB1,
                                              ifNull(MeanCostCurByWH('$txtItemCode', '" . insertMySQLDate($vAdjDate) . "', 2, '$base2', '$base2','$lstWarehouse'),0) MeanCostAmountB2 FROM DUAL";
            $rescost = mysqli_query($connection, $getcost) or die(mysqli_error($connection));
            $rowcost = ps_fetch_array($rescost);
            $vAdjDtPrice = $rowcost[0];
            $vAdjDtPriceBase1 = $rowcost[1];
            $vAdjDtPriceBase2 = $rowcost[2];



            if ($ErrorExists == 0) {


                if ($vAdjDtPrice == '') $vAdjDtPrice = 0;
                $vAdjDtQty = (float)str_replace(',', '', (string)$vAdjDtQty);
                // keep the base costs read above (PHP 5 replaced them with the never-sent $costbase1/2)
                if ($vAdjDtPriceBase1 == '') {
                    $vAdjDtPriceBase1 = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt1);
                }

                if ($vAdjDtPriceBase2 == '') {
                    $vAdjDtPriceBase2 = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt2);
                }


                $sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
                    " ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), ifNull(Item_Unit, 0) " .
                    " FROM Items WHERE Item_Code = '" . $txtItemCode . "'";
                $sub_result = selectData($connection, $sub_query);
                $ItemVat          = $sub_result[0];
                $ItemGroupCode   = $sub_result[1];
                $ItemProd        = $sub_result[2];
                $ItemTTCInc      = $sub_result[3];
                $ItemCurr         = $sub_result[4];
                $ItemCostMethod  = $sub_result[5];
                $ItemNonStock    = $sub_result[6];
                $ItemUnit        = $sub_result[7];

                $vItemUnitCoef = 0;
                $vItemUnit2Qty = 0;
                if ($Module_DoubleUnit == 1) {
                    $vItemUnitCoef = $ItemUnit;
                    $vItemUnit2Qty = $vAdjDtQty2;
                }


                //If Item NonStock Is False And Stock Out Case Then Check On QtyExists For The Item
                if ($ItemNonStock == 0) {

                    $sub_query  = " select QtyExists('" . $txtItemCode . "', '" . $lstWarehouse . "', '" . insertMySQLDate($vAdjDate) . "', 0, '" . $JourType . "', '', '') QtyExists From Dual ";


                    $sub_result = selectData($connection, $sub_query);
                    $vItemQtyExists = 0;
                    $vItemQtyExists = $sub_result[0];

                    if (abs($vAdjDtQty) > $vItemQtyExists && abs($vAdjDtQty) > 0)
                        $QtyExistExceeded = 1;
                }



                if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {


                    $vPrAdjDtId = ps_next_detail_id($connection, $SPrAdjId);

                    fbegin($connection);
                    $query = " INSERT INTO temp_ProductionSheetFG (ProductionSheetFG_id,ProductionSheet_id, Currency_Code, ProductionSheet_date, project_code,Costcent_code,Warehouse_Code,
                                                    Item_Code, ProductionSheetFG_Quantity,ProductionSheetFG_Cost ,ProductionSheetFG_CostB1,ProductionSheetFG_CostB2) " .
                        " VALUES ( " . $vPrAdjDtId . ", " . $SPrAdjId . ", '" . $vAdjCurr . "', '" . insertMySQLDate($vAdjDate) . "', $ProjectCodeDt, $CostCentCodeDt, '" . mysqli_real_escape_string($connection, trim($lstWarehouse)) . "', " .
                        "          '" . trim(strtoupper($txtItemCode)) . "', $vAdjDtQty, $vAdjDtPrice, $vAdjDtPriceBase1, $vAdjDtPriceBase2) ";

                    $result = mysqli_query($connection, $query) or die(mysqli_error($connection));

                    if ($result) {
                        $FG_id = $vPrAdjDtId;
                        fcommit($connection);

                        // Insert Rm From Packdt
                        //  $packdt = "Select Item_Codepackdt, warehouse_code,ifnull(packdt_quantity,0)*$vAdjDtQty,
                        //                   ifNull(MeanCostCur(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$vAdjCurr'),0) MeanCostAmount,
                        //                   ifNull(MeanCostCur(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$base1'),0) MeanCostAmountB1,
                        //                   ifNull(MeanCostCur(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 2, '$base2', '$base2'),0) MeanCostAmountB2
                        //         from packdt where item_code='$txtItemCode' and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')) <= date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')
                        //                        and  ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')) >= date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')";
                        $packdt = "Select Item_Codepackdt, warehouse_code,ifnull(packdt_quantity,0) * $vAdjDtQty,
                            ifNull(MeanCostCurByWH(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$vAdjCurr',warehouse_code),0) MeanCostAmount,
                            ifNull(MeanCostCurByWH(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 1, '$base1', '$base1',warehouse_code),0) MeanCostAmountB1,
                            ifNull(MeanCostCurByWH(Item_Codepackdt, '" . insertMySQLDate($vAdjDate) . "', 2, '$base2', '$base2',warehouse_code),0) MeanCostAmountB2,
                            if(deduction_isper = 1, (ifnull(packdt_quantity,0) * $vAdjDtQty)*(deduction_amount/100), deduction_amount)
                  from packdt where item_code='$txtItemCode' and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')) <= date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')
                                     and  ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')) >= date_format('" . insertMySQLDate($vAdjDate) . "', '%Y-%m-%d')";

                        $respackdt = mysqli_query($connection, $packdt);
                        while ($rowpackdt = ps_fetch_array($respackdt)) {
                            $vPrRMAdjDtId = ps_next_detail_id($connection, $SPrAdjId);

                            $qtybefore = $rowpackdt[2];
                            $deductionamount = $rowpackdt[6];
                            $qtyafter = $rowpackdt[2] -  $rowpackdt[6];
                            if ($rowpackdt[6] == '') $rowpackdt[6] = 0;

                            $query = " INSERT INTO temp_ProductionSheetRM (ProductionSheetRM_id,ProductionSheetFG_id,ProductionSheet_id, Currency_Code, ProductionSheet_date, project_code,Costcent_code,Warehouse_Code,
                                                    Item_Code, ProductionSheetRM_Quantity,ProductionSheetRM_Cost ,ProductionSheetRM_CostB1,ProductionSheetRM_CostB2,ProductionSheetRM_quantityBefore, ProductionSheetRM_deduction) " .
                                " VALUES ( $vPrRMAdjDtId, " . $vPrAdjDtId . ", " . $SPrAdjId . ", '" . $vAdjCurr . "', '" . insertMySQLDate($vAdjDate) . "', $ProjectCodeDt, $CostCentCodeDt, '$rowpackdt[1]', " .
                                "         '$rowpackdt[0]', $qtyafter, $rowpackdt[3], $rowpackdt[4],$rowpackdt[5], $qtybefore,$deductionamount) ";

                            $result = mysqli_query($connection, $query);
                        }
                    } else {
                        $FG_id = "";
                        $ErrorExists = 1;
                        $message  = mysqli_error($connection);
                        frollback($connection);
                    }
                } else {
                    //$ErrorExists = 1;
                    $message  = "Qty[" . abs($vAdjDtQty) . "] exceeds Existing Qty[$vItemQtyExists] for Item (" . $txtItemCode . ")";
                }
            }

            if ($ErrorExists == 0) {
                //Calculating Master Amounts
                $CalculateResult = Calculate_MasterAmounts($SPrAdjId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
                $message  = $message . $CalculateResult;
            }
            $x++;
        }
    } // End Case Insert In Detail Tables


}
//Edit Detail Tables
else if (($mode == "editdt" || $mode == "editdt-ajax") && $SPrAdjId != "" && $PrdAdjDtId != "") {

    $ErrorExists = 0;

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
    $txtProjectCodeDt = "" . $txtProjectCodeDt;
    if ($txtProjectCodeDt != '') {
        $sub_query = " Select Count(Project_Code) From Project " .
            " Where Project_Code = '" . $txtProjectCodeDt . "'";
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
    // if ($ErrorExists == 0) {
    //     if ($ProdAdjustType == "OUT") {
    //         $sub_query = "select 1 from temp_ProductionSheetRM where ProductionSheet_id=$SPrAdjId 
    // 		      and ProductionSheetRM_id != $PrdAdjDtId and item_code='" . $txtItemCode . "' ";
    //     } else {
    //         $sub_query = "select 1 from temp_ProductionSheetFG where ProductionSheet_id=$SPrAdjId 
    // 		and ProductionSheetFG_id != $PrdAdjDtId and item_code='" . $txtItemCode . "' ";
    //     }

    //     $sub_result = selectData($connection, $sub_query);
    //     if ($sub_result[0] == 1) {
    //         $ErrorExists = 1;
    //         $message  = "Insert not allowed. Item Already Exists.";
    //     }
    // }
    if ($ErrorExists == 0) {
        if ($AdjInId != "" && $ProdAdjustType == "IN")
            $SAdjId = $AdjInId;
        else 	if ($AdjOutId != "" && $ProdAdjustType == "OUT")  $SAdjId = $AdjOutId;

        $txtAdjDtQty = $qty;
        $txtAdjDtPrice = $cost;
        $txtAdjDtPricebase1 = $costbase1;
        $txtAdjDtPricebase2 = $costbase2;
        if (empty($txtAdjDtQty))    $txtAdjDtQty = 0;

        if (empty($txtAdjDtPrice))  $txtAdjDtPrice = 0;



        if ($Module_ProjectDt == 1) {
            if ($txtProjectCodeDt == '')    $ProjectCodeDt = 'Null';
            else    $ProjectCodeDt = "'" . $txtProjectCodeDt . "'";
        }
        if ($Module_CostCenterDt == 1) {
            if ($txtCostCentCodeDt == '')    $CostCentCodeDt = 'Null';
            else    $CostCentCodeDt = "'" . $txtCostCentCodeDt . "'";
        }



        $vAdjDtQty        = 0;
        $vAdjDtQty2       = 0;
        $vAdjDtPrice      = 0;
        $vAdjDtPriceBase1 = 0;
        $vAdjDtPriceBase2 = 0;
        $vAdjCurr = $PPrAdjCurr;

        $QtyExistExceeded   = 0;
        //$PPrAdjDate;
        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $PPrAdjCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $PPrAdjCurr . "' 
		and curdt_date <=  '" . insertMySQLDate($PPrAdjDate) . "')";
        $result = selectData($connection, $query);
        $rate_dt = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "'  	and curdt_date <=  '" . insertMySQLDate($PPrAdjDate) . "')";
        $result = selectData($connection, $query);
        $rate_dt1 = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' 	and curdt_date <=  '" . insertMySQLDate($PPrAdjDate) . "')";
        $result = selectData($connection, $query);
        $rate_dt2 = $result[0];

        $vAdjDtQty        = $qty;
        $vAdjDtQty2       = $txtAdjDtQty2;
        $vAdjDtPrice      = $txtAdjDtPrice;
        $vAdjDtPriceBase1 = $txtAdjDtPricebase1;
        $vAdjDtPriceBase2 = $txtAdjDtPricebase2;
        if ($vAdjDtPriceBase1 == '') $vAdjDtPriceBase1 = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt1);
        if ($vAdjDtPriceBase2 == '') $vAdjDtPriceBase2 = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt2);


        $sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
            " ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0) " .
            " FROM Items WHERE Item_Code = '" . $txtItemCode . "'";
        $sub_result = selectData($connection, $sub_query);
        $ItemVat          = $sub_result[0];
        $ItemGroupCode   = $sub_result[1];
        $ItemProd        = $sub_result[2];
        $ItemTTCInc      = $sub_result[3];
        $ItemCurr         = $sub_result[4];
        $ItemCostMethod  = $sub_result[5];
        $ItemNonStock    = $sub_result[6];



        //If Item NonStock Is False And Stock Out Case Then Check On QtyExists For The Item
        if ($ItemNonStock == 0) {

            $sub_query  = " select QtyExists('" . $txtItemCode . "', '" . $lstWarehouse . "', '" . insertMySQLDate($PPrAdjDate) . "', $PrdAdjDtId, '" . $JourType . "', '', '') QtyExists From Dual ";
// echo$sub_query ;exit;
            $sub_result = selectData($connection, $sub_query);
            $vItemQtyExists = 0;
            $vItemQtyExists = $sub_result[0];



            $vItemQtyExists = $vItemQtyExists;


            if (abs($vAdjDtQty) > $vItemQtyExists && abs($vAdjDtQty) > 0)
                $QtyExistExceeded = 1;
        }


        if ($deductionamount == '') $deductionamount = 0;
        if ($qtybefore == '') $qtybefore = 0;
        if ($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1)) {
            $vAdjDtPrice = str_replace(",", "", $vAdjDtPrice);
            $vAdjDtPriceBase1 = str_replace(",", "", $vAdjDtPriceBase1);
            $vAdjDtPriceBase2 = str_replace(",", "", $vAdjDtPriceBase2);
            $totalcost = str_replace(",", "", $totalcost);
            $costperinch = str_replace(",", "", $costperinch);

            if ($ProdAdjustType == "OUT") {
                $vAdjDtQty = $qtybefore - $deductionamount;
                fbegin($connection);
                if (empty($costperinch)) $costperinch = 0;

                $query = " UPDATE temp_ProductionSheetRM SET  " .
                    " ProductionSheetRM_Quantity = $vAdjDtQty,  ProductionSheetRM_Cost = $vAdjDtPrice, " .
                    " ProductionSheetRM_CostB1 = $vAdjDtPriceBase1, ProductionSheetRM_CostB2 = $vAdjDtPriceBase2,
                    ProductionSheetRM_quantityBefore = $qtybefore, ProductionSheetRM_deduction = $deductionamount ";

                $query = $query . ", Project_Code = $ProjectCodeDt ";

                $query = $query . ", CostCent_Code = $CostCentCodeDt ";

                $query = $query . ", Warehouse_Code = '" . $lstWarehouse . "', Item_Code = '" . trim(strtoupper($txtItemCode)) . "' ";   // already escaped at the top

                $query = $query . " Where ProductionSheetRM_id = " . $PrdAdjDtId . " and ProductionSheet_id = " . $SPrAdjId;

                //echo $query; //exit;
                $result = mysqli_query($connection, $query);
                if ($result) {
                    fcommit($connection);
                    $getSum = "Select sum(ProductionSheetRM_Quantity) from temp_ProductionSheetRM  Where ProductionSheetFG_id = " . (int)$FGID . " and ProductionSheet_id = " . $SPrAdjId;
                    $r = mysqli_query($connection, $getSum);
                    $row = ps_fetch_array($r);
                    $qupdate = "Update temp_ProductionSheetFG set  ProductionSheetFG_Quantity = " . (float)$row[0] . ", ProductionSheetFG_netTotalQuantity=" . (float)$row[0] . "  Where ProductionSheetFG_id = " . (int)$FGID . " and ProductionSheet_id = " . $SPrAdjId;
                    mysqli_query($connection, $qupdate);
                    $ProductionSheetFG_netTotalQuantity = $row[0];
                } else {
                    $message  = mysqli_error($connection);
                    frollback($connection);
                }


                $FG_id = $FGID;
            } else {
                fbegin($connection);
                $vPrAdjDtId = $PrdAdjDtId;
                $getScmixer_id = "Select scmixer_id from  temp_ScmixerProductionsheet where Related_ProductionSheetId =(Select productionsheet_id
                 from temp_productionsheetFG where productionsheetFG_id =   $PrdAdjDtId)";
                $resultscmixer = mysqli_query($connection, $getScmixer_id);
                $selectedid = '';
                $ii = 0;
                while ($rowscmixer = ps_fetch_array($resultscmixer)) {
                    if ($ii == 0) $selectedid = $rowscmixer[0];
                    else   $selectedid = $selectedid . "," . $rowscmixer[0];
                    $ii++;
                }
                if ($selectedid == '') $selectedid = '0';   // line not loaded from a job card
                $totalqtyAfter = 0;

                $querySM = "Select Scmixer_id,Scmixer_reference, max(Scmixer_Date), ItemCode, Scmixer_size, Scmixer_shift, sum(Scmixer_NbOfMixing), 
                              projectCode,date_format(Scmixer_Date,'%Y-%m-%d')
                FROM  Scmixer WHERE Scmixer_id in ($selectedid) group by ItemCode";
                $resultSM = mysqli_query($connection, $querySM);
                $rowSM = ps_fetch_array($resultSM);
                $Scmixer_id        = $rowSM[0];
                $Scmixer_Date      = $rowSM[2];
                $ItemCode          = $rowSM[3];
                $txtNumberOfMixing = $rowSM[6];
                $ProjectCode       = $rowSM[7];
                $Scmixer_Date1     = $rowSM[8];
                $directcost = 0;

                $directcost = getDirectCost($selectedid, $Scmixer_Date1, $connection,$vAdjCurr,$ItemCode);
                if ($directcost == '') $directcost = 0;
                $directcostbase1 = ConvertCurrency($vAdjCurr, $base1, $Scmixer_Date,  $directcost, $connection);
                $directcostbase2 = ConvertCurrency($vAdjCurr, $base2, $Scmixer_Date,  $directcost, $connection);
                $queryQtyOut = "SELECT SUM(Reusable_Value) FROM Reusable
					LEFT JOIN Reusabledt ON Reusabledt.Reusable_Id = Reusable.Reusable_Id
					WHERE Reusabledt.relateddt_ScmixerId in ($selectedid) and Reusable_Type in ('RU', 'NRU')
					GROUP BY Reusable.Reusable_ItemCode";
                //echo$queryQtyOut;exit;
                $resultQtyOut = mysqli_query($connection, $queryQtyOut);
                $rowsQtyOut = ps_fetch_array($resultQtyOut);
                $QtyOut = $rowsQtyOut[0];
                if ($QtyOut == '') {
                    $QtyOut = 0;
                }

                  $queryqtyWaste = "SELECT SUM(Reusable_Value) FROM Reusable
					LEFT JOIN Reusabledt ON Reusabledt.Reusable_Id = Reusable.Reusable_Id
					WHERE Reusabledt.relateddt_ScmixerId in ($selectedid) and Reusable_Type in ('NRU')
					GROUP BY Reusable.Reusable_ItemCode";
                //echo$queryqtyWaste;exit;
                $resultqtyWaste = mysqli_query($connection, $queryqtyWaste);
                $rowsqtyWaste = ps_fetch_array($resultqtyWaste);
                $qtyWaste = $rowsqtyWaste[0];
                if ($qtyWaste == '') {
                    $qtyWaste = 0;
                }

                $lstWarehouse = $config['AdjStockOut_WareHouseCode'];
                $QtyIN = 0;
                $CostPriceIn = 0;
                $CostPriceInB1 = 0;
                $CostPriceInB2 = 0;
                $queryQtyIN = "SELECT SUM(reworker_Value),
                                ifNull(MeanCostCur(item_reusable,reworker_Date, if('$vAdjCurr' = '$base2', 2, 1),  if('$vAdjCurr' = '$base2', '$base2', '$base1'), '$vAdjCurr'),0) as MeanCostAmount,
		                        ifNull(MeanCostCur(item_reusable,reworker_Date, 1, '$base1', '$base1'),0) as MeanCostAmountB1,
		                         ifNull(MeanCostCur(item_reusable,reworker_Date, 2, '$base2', '$base2'),0) as MeanCostAmountB2  
							FROM ReWorker
							LEFT JOIN ReWorkerdt ON ReWorkerdt.reworker_Id = ReWorker.reworker_Id
                            inner join items on items.item_code = reworker_ItemCode
							WHERE ReWorkerdt.relateddt_ScmixerId in ($selectedid)
							GROUP BY ReWorker.reworker_ItemCode";
                //echo$queryQtyIN;exit;
                $resultQtyIN = mysqli_query($connection, $queryQtyIN);
                while ($rowsQtyIN = ps_fetch_array($resultQtyIN)) {
                    $QtyIN = $QtyIN + $rowsQtyIN[0];
                    $CostPriceIn = $CostPriceIn + $rowsQtyIN[1];
                    $CostPriceInB1 = $CostPriceInB1 + $rowsQtyIN[2];
                    $CostPriceInB2 = $CostPriceInB2 + $rowsQtyIN[3];
                }

                if ($QtyIN == '') {
                    $QtyIN = 0;
                }
                if ($CostPriceIn == '') {
                    $CostPriceIn = 0;
                }
                if ($CostPriceInB1 == '') {
                    $CostPriceInB1 = 0;
                }
                if ($CostPriceInB2 == '') {
                    $CostPriceInB2 = 0;
                }
                $CostPriceIn = $CostPriceIn * $QtyIN;
                $CostPriceInB1 = $CostPriceInB1 * $QtyIN;
                $CostPriceInB2 = $CostPriceInB2 * $QtyIN;


                $query = " UPDATE temp_ProductionSheetFG SET  " .
                    " directCost = $directcost,directCostBase1 = $directcostbase1,directCostBase2 = $directcostbase2,
                    ProductionSheetFG_quantityIn = $QtyIN,ProductionSheetFG_quantityOut = $QtyOut,ProductionSheetFG_CostIn = $CostPriceIn,
                      ProductionSheetFG_CostInBase1=$CostPriceInB1,ProductionSheetFG_CostInBase2 = $CostPriceInB2 ,
                      ProductionSheetFG_quantityWaste = $qtyWaste";

                $query = $query . ", Project_Code = $ProjectCodeDt ";

                $query = $query . ", CostCent_Code = $CostCentCodeDt ";

                $query = $query . ", Warehouse_Code = '" . $lstWarehouse . "', Item_Code = '" . trim(strtoupper($txtItemCode)) . "' ";   // already escaped at the top

                $query = $query . " Where ProductionSheetFG_id = " . $PrdAdjDtId . " and ProductionSheet_id = " . $SPrAdjId;

                $FG_id = $PrdAdjDtId;
                // echo $query;// exit;
                $result = mysqli_query($connection, $query);
                if ($result) {
                    $queryRM  = " select ProductionSheetRM_id,ProductionSheetRM_quantityBefore,Item_Code, productionsheet_date from temp_ProductionSheetRM where ProductionSheetFG_id='$PrdAdjDtId'";
                    //echo$queryRM;exit;
                    $resultRM = mysqli_query($connection, $queryRM);

                    while ($rowsRM        = ps_fetch_array($resultRM)) {
                        $vPrRMAdjDtId    = $rowsRM[0];
                        $qtybefore       = $rowsRM[1];
                        $Item_Codepackdt = $rowsRM[2];
                        $ppdate = $rowsRM[3];

                        $packdt = "Select Item_Codepackdt, warehouse_code,ifnull($qtybefore,0),
                        ifNull(MeanCostCurByWH(Item_Codepackdt,'$ppdate', if('$vAdjCurr' = '$base2', 2, 1),  if('$vAdjCurr' = '$base2', '$base2', '$base1'), '$vAdjCurr',warehouse_code),0) as MeanCostAmount,
                        ifNull(MeanCostCurByWH(Item_Codepackdt,'$ppdate', 1, '$base1', '$base1',warehouse_code),0) as MeanCostAmountB1,
                        ifNull(MeanCostCurByWH(Item_Codepackdt,'$ppdate', 2, '$base2', '$base2',warehouse_code),0) as MeanCostAmountB2,
                        if(deduction_isper = 1, (ifnull($qtybefore,0))*(deduction_amount/100), deduction_amount),
                        if(deduction_isper = 1, ($qtybefore)*(deduction_amount/100), deduction_amount),Currency_code
                        from packdt  
                        where item_code='$ItemCode' and Item_Codepackdt='$Item_Codepackdt'
                        and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('$Scmixer_Date1', '%Y-%m-%d')) <= date_format('$Scmixer_Date1', '%Y-%m-%d')
                        and ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('$Scmixer_Date1', '%Y-%m-%d')) >= date_format('$Scmixer_Date1', '%Y-%m-%d')";

                        $respackdt = mysqli_query($connection, $packdt);
                        while ($rowpackdt = ps_fetch_array($respackdt)) {


                            $ProductionSheetRM_Cost   = $rowpackdt[3];
                            $ProductionSheetRM_CostB1 = $rowpackdt[4];
                            $ProductionSheetRM_CostB2 = $rowpackdt[5];
                             if ($rowpackdt[6] == '') $rowpackdt[6] = 0;
                           
                            $qtybefore = $rowpackdt[2];
                            $deductionamount = $rowpackdt[6];
                            $qtyafter = $rowpackdt[2] -  $rowpackdt[6];
                            $totalqtyAfter = $totalqtyAfter + $qtyafter;

                            $queryUpdRM = " UPDATE temp_ProductionSheetRM
        SET
            ProductionSheetRM_Cost = $ProductionSheetRM_Cost,
            ProductionSheetRM_CostB1 = $ProductionSheetRM_CostB1,
            ProductionSheetRM_CostB2 = $ProductionSheetRM_CostB2, ProductionSheetRM_Quantity = $qtyafter,
            ProductionSheetRM_quantityBefore = $qtybefore , ProductionSheetRM_deduction = $deductionamount ";
            if($recipewh == 1){
                  $queryUpdRM = $queryUpdRM." , warehouse_code = '$rowpackdt[1]' "; 
            }
        $queryUpdRM = $queryUpdRM."  WHERE ProductionSheetRM_id = $vPrRMAdjDtId ";
                    //  echo "\n ".  $queryUpdRM."<br>";//exit;
                            $resUpdRM = mysqli_query($connection, $queryUpdRM);
                        }
                    }

                    $ProductionSheetFG_netTotalQuantity = 0;
                    fcommit($connection);
                    $queryLoad = "select Item_CodePackDt,PackDt_Quantity,warehouse_code
					from packdt
					left join items on items.item_code=packdt.Item_CodePackDt
					where packdt.item_code like '%" . $ItemCode . "%'
                    and (date_format(PackDt_FromDate,'%Y-%m-%d')<='$Scmixer_Date1' or PackDt_FromDate is null)
					and (date_format(PackDt_ToDate,'%Y-%m-%d')>='$Scmixer_Date1' or PackDt_ToDate is null)
					order by Item_CodePackDt asc";

                    $resLoad = mysqli_query($connection, $queryLoad);
                    while ($rowpackdt  = ps_fetch_array($resLoad)) {
                        $message = mysqli_error($connection);
                        $totBatchValRM = 0;
                        $getsscmixer = "Select Scmixer_id,Scmixer_NbOfMixing from Scmixer where Scmixer_id in ($selectedid)";
                        $resuktsc = mysqli_query($connection, $getsscmixer);
                        while ($rowsc = ps_fetch_array($resuktsc)) {
                            $Scmixer_id = $rowsc[0];
                            $txtNumberOfMixing =  $rowsc[1];


                            for ($col = 1; $col <= $txtNumberOfMixing; $col++) {
                                $sub_query = " SELECT ifNull(batchVal,'') " .
                                    " FROM Scmixerdt " .
                                    " WHERE ItemCode = '" . $ItemCode . "' and ItemCodePackDt='" . $rowpackdt[0] . "' " .
                                    " and batchNb ='$col' and Scmixer_id='$Scmixer_id'";

                                $sub_result = selectData($connection, $sub_query);
                                $batchVal   = $sub_result[0];
                                if ($batchVal == '') {
                                    $batchVal = $rowpackdt[1];
                                }

                                $totBatchVal   += $batchVal;
                                $totBatchValRM += $batchVal;
                            }
                        }
                    }

                    $totBatchValAvg  = $totBatchVal;
                    $curr            = $vAdjCurr;

                    //     $query = " Update  temp_ProductionSheetFG set" .
                    //         " ProductionSheetFG_quantity='$totBatchValAvg' " .
                    //         " WHERE ProductionSheetFG_id = '$vPrAdjDtId' ";
                    //     //echo$query;//exit;
                    //     if (!updateData($connection, $query, true)) {
                    //         $ErrorExists = 1;
                    //         $message  = mysqli_error($connection);
                    //     }

                    //     $vAdjDtQty = $totBatchValAvg;
                    //    //  $totalqtyAfter = $totBatchValAvg;
                    //     $queryRM  = " select ProductionSheetRM_id,ProductionSheetRM_quantityBefore,Item_Code from temp_ProductionSheetRM where ProductionSheetFG_id='$vPrAdjDtId'";
                    //     //echo$queryRM;exit;
                    //     $resultRM = mysqli_query($connection, $queryRM);
                    //     $totalqtyAfter = 0;
                    //     while ($rowsRM        = ps_fetch_array($resultRM)) {
                    //         $vPrRMAdjDtId    = $rowsRM[0];
                    //         $qtybefore       = $rowsRM[1];
                    //         $Item_Codepackdt = $rowsRM[2];

                    //        echo "<br>". $packdt = "Select Item_Codepackdt, warehouse_code,ifnull($qtybefore,0),
                    //         ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), if('$vAdjCurr' = '$base2', 2, 1),  if('$vAdjCurr' = '$base2', '$base2', '$base1'), '$vAdjCurr',warehouse_code),0) as MeanCostAmount,
                    //         ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), 1, '$base1', '$base1',warehouse_code),0) as MeanCostAmountB1,
                    //         ifNull(MeanCostCurByWH(Item_Codepackdt,concat('$Scmixer_Date1 ', '23:59:59'), 2, '$base2', '$base2',warehouse_code),0) as MeanCostAmountB2,
                    //         if(deduction_isper = 1, (ifnull($qtybefore,0))*(deduction_amount/100), deduction_amount),
                    //         if(deduction_isper = 1, ($qtybefore)*(deduction_amount/100), deduction_amount),Currency_code
                    //         from packdt  
                    //         where item_code='$ItemCode' and Item_Codepackdt='$Item_Codepackdt'
                    //         and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('$Scmixer_Date', '%Y-%m-%d')) <= date_format('$Scmixer_Date', '%Y-%m-%d')
                    //         and ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('$Scmixer_Date', '%Y-%m-%d')) >= date_format('$Scmixer_Date', '%Y-%m-%d')";

                    //         $respackdt = mysqli_query($connection, $packdt);
                    //         while ($rowpackdt = ps_fetch_array($respackdt)) {
                    //             if ($rowpackdt[6] == '') $rowpackdt[6] = 0;
                    //             if ($rowpackdt[7] == '') $rowpackdt[7] = 0;
                    //             if ($recipewh == 0) $rowpackdt[1] = $lstWarehouse;
                    //             $qtybefore = $rowpackdt[2];
                    //             $deductionamount = $rowpackdt[6];
                    //             $packdtCurr = $rowpackdt[8];
                    //             echo "<br> $qtybefore -  $deductionamount";
                    //             echo "<br>".$qtyafter = $qtybefore -  $deductionamount;


                    //             $ProductionSheetRM_Cost   = $rowpackdt[3];
                    //             $ProductionSheetRM_CostB1 = $rowpackdt[4];
                    //             $ProductionSheetRM_CostB2 = $rowpackdt[5];



                    //            echo "<br>". $totalqtyAfter = $totalqtyAfter + $qtyafter;
                    //         }
                    //     }


                    $getTotatAfter = "Select ProductionSheetFG_quantity from temp_ProductionSheetFG where  ProductionSheetFG_id='$vPrAdjDtId'";
                    $restotal = mysqli_query($connection, $getTotatAfter);
                    $rowtotal = ps_fetch_array($restotal);
                    $totalqtyAfter = $rowtotal[0];
                    //exit;
                    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $curr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '$curr' and Curdt_date <='$Scmixer_Date' )";
                    $result = selectData($connection, $query);
                    $rate_dt = $result[0];

                    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='$Scmixer_Date')";
                    $result = selectData($connection, $query);
                    $rate_dt1 = $result[0];

                    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='$Scmixer_Date' )";
                    $result = selectData($connection, $query);
                    $rate_dt2 = $result[0];



                    Calculate_MasterAmounts($SPrAdjId, $rate_dt, $rate_dt1, $rate_dt2, $connection, $type);


                    //                     $ProductionSheetFG_netTotalQuantity = $totalqtyAfter -  $QtyOut;
                    //                     $q =  "Update temp_ProductionSheetFG set ProductionSheetFG_Quantity  =  $totalqtyAfter,unitDirectCost=directcost/ ($totalqtyAfter+ $QtyIN),
                    //                              unitDirectCostB1=directCostBase1/($totalqtyAfter+ $QtyIN),unitDirectCostB2=directCostBase2/($totalqtyAfter+ $QtyIN),
                    //                               ProductionSheetFG_netTotalQuantity=$ProductionSheetFG_netTotalQuantity+$QtyIN,
                    //                               netCostPrice=(directcost+ProductionSheetFG_Cost+ProductionSheetFG_CostIn)/($ProductionSheetFG_netTotalQuantity+$QtyIN),
                    //     netCostPricebase1=(directcostbase1+ProductionSheetFG_Costb1+ProductionSheetFG_CostInbase1)/($ProductionSheetFG_netTotalQuantity+$QtyIN),
                    //     netCostPricebase2=(directcostbase2+ProductionSheetFG_Costb2+ProductionSheetFG_CostInbase2)/($ProductionSheetFG_netTotalQuantity+$QtyIN)
                    //     where ProductionSheetFG_id='$vPrAdjDtId'";
                    //                     //exit;
                    //                     $resUpdRM = mysqli_query($connection, $q) or die(mysql_query());

                    //                     $q =  "Update temp_ProductionSheetFG set unitDirectCost=directcost/(ProductionSheetFG_Quantity+ProductionSheetFG_quantityIn),
                    //     unitDirectCostB1=directCostBase1/(ProductionSheetFG_Quantity+ProductionSheetFG_quantityIn),unitDirectCostB2=directCostBase2/(ProductionSheetFG_Quantity+ProductionSheetFG_quantityIn),
                    //     ProductionSheetFG_netTotalQuantity=((ProductionSheetFG_quantityIn + ProductionSheetFG_Quantity) - ProductionSheetFG_quantityOut),
                    //     netCostPrice=((directcost+ProductionSheetFG_Cost+ProductionSheetFG_CostIn)/(ProductionSheetFG_netTotalQuantity+ProductionSheetFG_quantityIn)),
                    //    netCostPricebase1=((directcostbase1+ProductionSheetFG_CostB1+ProductionSheetFG_CostInbase1)/(ProductionSheetFG_netTotalQuantity+ProductionSheetFG_quantityIn)),
                    //       netCostPricebase2=((directcostbase2+ProductionSheetFG_CostB2+ProductionSheetFG_CostInbase2)/(ProductionSheetFG_netTotalQuantity+ProductionSheetFG_quantityIn))

                    //     where ProductionSheetFG_id='$vPrAdjDtId'";
                    //                     $resUpdRM = mysqli_query($connection, $q);




                    // $packdt = "Select Item_Codepackdt, warehouse_code,ifnull(packdt_quantity,0) * $vAdjDtQty, 
                    //          if(deduction_isper = 1, (ifnull(packdt_quantity,0) * $vAdjDtQty)*(deduction_amount/100), deduction_amount)
                    //             from packdt where item_code='$txtItemCode'
                    //             and ifnull(date_format(PackDt_FromDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($PPrAdjDate) . "', '%Y-%m-%d')) <= date_format('" . insertMySQLDate($PPrAdjDate) . "', '%Y-%m-%d')
                    //                                and  ifnull(date_format(PackDt_ToDate, '%Y-%m-%d'),date_format('" . insertMySQLDate($PPrAdjDate) . "', '%Y-%m-%d')) >= date_format('" . insertMySQLDate($PPrAdjDate) . "', '%Y-%m-%d')";
                    // $respackdt = mysqli_query($connection, $packdt);
                    // while ($rowpackdt = ps_fetch_array($respackdt)) {
                    //     if ($recipewh == 0) $rowpackdt[1] = $lstWarehouse;
                    //     $qtybefore = $rowpackdt[2];
                    //     $deductionamount = $rowpackdt[3];
                    //     if ($deductionamount == '') $deductionamount = 0;
                    //     $qtyafter = $rowpackdt[2] - $rowpackdt[3];
                    //     $ProductionSheetFG_netTotalQuantity = $ProductionSheetFG_netTotalQuantity + $qtyafter;
                    //     $qupdateRM = "update temp_ProductionSheetRM set warehouse_code ='$rowpackdt[1]' ,
                    // ProductionSheetRM_Quantity =$qtyafter, ProductionSheetRM_quantityBefore = $qtybefore, 
                    // ProductionSheetRM_deduction = $deductionamount  Where item_code='$rowpackdt[0]' and  ProductionSheetFG_id = " . $PrdAdjDtId;
                    //     $resultRM = mysqli_query($connection, $qupdateRM);
                    // }


                    // $qupdate = "Update temp_ProductionSheetFG set  ProductionSheetFG_netTotalQuantity=$ProductionSheetFG_netTotalQuantity  Where ProductionSheetFG_id = " . $PrdAdjDtId;
                    // mysqli_query($connection, $qupdate);
                } else {
                    $message  = $query . mysqli_error($connection);
                    frollback($connection);
                }
            }
        } else {
            $ErrorExists = 1;
            $message  = "Qty[" . abs($vAdjDtQty) . "] exceeds Existing Qty[$vItemQtyExists] for Item (" . $txtItemCode . ")";
        }
    }
    if ($ErrorExists == 0) {

        //Calculating Master Amounts
        $CalculateResult = Calculate_MasterAmounts($SPrAdjId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
        $message  = $message . $CalculateResult;

        // $qupdate =  "Update temp_ProductionSheetFG set
        //                netCostPrice=(ifnull(directcost,0)+ifnull(ProductionSheetFG_Cost,0)+ifnull(ProductionSheetFG_CostIn,0))/(ProductionSheetFG_netTotalQuantity),
        //                      netCostPricebase1=(ifnull(directcostbase1,0)+ifnull(ProductionSheetFG_Costb1,0)+ifnull(ProductionSheetFG_CostInbase1,0))/(ProductionSheetFG_netTotalQuantity),
        //                      netCostPricebase2=(ifnull(directcostbase2,0)+ifnull(ProductionSheetFG_Costb2,0)+ifnull(ProductionSheetFG_CostInbase2,0))/(ProductionSheetFG_netTotalQuantity)
        //                         where ProductionSheetFG_id=$FG_id";
        // //exit;
        // $resUpdRM = mysqli_query($connection, $qupdate) or die(mysql_query());
    }
}


//Delete Detail Mode
else if ($mode == "deletedt" && $SPrAdjDtId != "") {

    $AllowDelete = 1;
    $message  = '';



    //If No Constraints Exists On Delete
    if ($AllowDelete == 1) {



        //	if ($prAdjType == 'OUT') {
        //		$query2 = " Select Adjust_relatedId from temp_ProductionSheetRM where ProductionSheetRM_id = $SPrAdjDtId";
        //		$SAdjId = $adjOut;
        //	} else {
        //		$query2 = " Select Adjust_relatedId from temp_ProductionSheetFG where ProductionSheetFG_id = $SPrAdjDtId";
        //		$SAdjId = $adjIn;
        //	}
        //	$result2 = mysqli_query($connection, $query2);
        //	$row2 = ps_fetch_array($result2);
        //	fbegin($connection);
        //	if ($row2[0] == '') {
        //		$ErrorExists = 1;
        //	}
        // Delete From TempAdjustmentDt For Selected Record
        //$query = " DELETE FROM Temp_AdjustmentDt " .
        //	" WHERE AdjustmentDt_ID = '" . $row2[0] . "'";
        //" And Logged_Code = '".$_SESSION['useraccount']."' ";

        //if (!updateData($connection, $query, true)) {
        //	$message  = mysqli_error($connection);
        //	$ErrorExists = 1;
        //	frollback($connection);
        //	} else {
        //		fcommit($connection);

        // Delete From TempAdjustmentDt For Selected Record
        if ($prAdjType == 'OUT') {
            fbegin($connection);
            $query = " DELETE from temp_ProductionSheetRM where ProductionSheetRM_id = $SPrAdjDtId" . ($SPrAdjId != '' ? " and ProductionSheet_id = $SPrAdjId" : "");

            if (!updateData($connection, $query, true)) {
                $message  = mysqli_error($connection);
                $ErrorExists = 1;
                frollback($connection);
            } else {
                fcommit($connection);
            }
        } else {

            fbegin($connection);
            $query = " DELETE from temp_ProductionSheetRM where ProductionSheetFG_id = $SPrAdjDtId" . ($SPrAdjId != '' ? " and ProductionSheet_id = $SPrAdjId" : "");
            if (!updateData($connection, $query, true)) {
                $message  = mysqli_error($connection);
                $ErrorExists = 1;
                frollback($connection);
            } else {
                fcommit($connection);
                $query2 = " DELETE from temp_ProductionSheetFG where ProductionSheetFG_id = $SPrAdjDtId" . ($SPrAdjId != '' ? " and ProductionSheet_id = $SPrAdjId" : "");
                fbegin($connection);
                if (!updateData($connection, $query2, true)) {
                    $message  = mysqli_error($connection);
                    $ErrorExists = 1;
                    frollback($connection);
                } else   fcommit($connection);
            }
        }
        //" And Logged_Code = '".$_SESSION['useraccount']."' ";

    }


    if ($ErrorExists == 0) {

        //Calculating Master Amounts
        $CalculateResult = Calculate_MasterAmounts($SPrAdjId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
        $message  = $message . $CalculateResult;
    }
    // End If No Error Exists
    if ($distributeCost == 1) {
        calculcost($SPrAdjId, $connection);
    }
    // End If No Constraints Found On Delete


}
//Delete Record Mode From Main Tables
else if ($mode == "" && $mainmode == "delete" && $SPrAdjId != '') {


    $query = " Select relatedId_AdjustOut ,relatedId_AdjustIN from ProductionSheet 
	             where ProductionSheet_id = $SPrAdjId ";
    $result = mysqli_query($connection, $query);
    $row = ps_fetch_array($result);

    //$deletedt = " Delete from adjustmentdt where adjustment_id = '$row[0]' or adjustment_id = '$row[1]' ";
    $deletedt = "Delete from productiondt where productiondt_id in (Select Adjust_relatedId from ProductionSheetRM where productionSheet_id=$SPrAdjId)";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    //$deletedt = " Delete from adjustment where adjustment_id = '$row[0]' or adjustment_id = '$row[1]' ";
    $deletedt = "Delete from production where production_id in (Select Adjust_relatedId from ProductionSheetFG where productionSheet_id=$SPrAdjId)";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    $q = "Update scmixer set Related_ProductionSheetId = NULL where Related_ProductionSheetId = $SPrAdjId";
    $resultdt = mysqli_query($connection, $q) or die(mysqli_error($connection));
    $deletedt = " Delete from ProductionSheetFG where ProductionSheet_id = $SPrAdjId ";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    $deletedt = " Delete from ProductionSheetRM where ProductionSheet_id = $SPrAdjId ";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    $deletedt = " Delete from ProductionSheet where ProductionSheet_id = $SPrAdjId ";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
}
//Delete Record Mode From Temp Tables
else if (($mode == "cancel" || $mainmode == "deletepending") && $SAdjId != '') {

    $query = " Select relatedId_AdjustOut ,relatedId_AdjustIN from temp_ProductionSheet 
	             where ProductionSheet_id = $SAdjId ";
    $result = mysqli_query($connection, $query);
    $row = ps_fetch_array($result);

    //$deletedt = " Delete from temp_adjustmentdt where adjustment_id = '$row[0]' or adjustment_id = '$row[1]' ";
    //$resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    //$deletedt = " Delete from temp_adjustment where adjustment_id = '$row[0]' or adjustment_id = '$row[1]' ";
    //$resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    $deletedt = "Delete from temp_productiondt where productiondt_id in (Select Adjust_relatedId from temp_ProductionSheetRM where productionSheet_id='$SAdjId')";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    $deletedt = "Delete from temp_production where production_id in (Select Adjust_relatedId from temp_ProductionSheetFG where productionSheet_id='$SAdjId')";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    $delq = "Delete from temp_ScmixerProductionsheet where Related_ProductionSheetId = $SAdjId";
    mysqli_query($connection, $delq);
    $deletedt = " Delete from temp_ProductionSheetFG where ProductionSheet_id = $SAdjId ";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    $deletedt = " Delete from temp_ProductionSheetRM where ProductionSheet_id = $SAdjId ";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
    $deletedt = " Delete from temp_ProductionSheet where ProductionSheet_id = $SAdjId ";
    $resultdt = mysqli_query($connection, $deletedt) or die(mysqli_error($connection));
}

//EditProductionSheetFromReport Mode	
else if ($mainmode == "EditProductionSheetFromReport" && $SJobCardId != '') {

 $ErrorExists = 0;
    $message  = '';
    $q = "select Related_ProductionSheetId from scmixer where Scmixer_id = $SJobCardId";
    $res = mysqli_query($connection, $q);
    $rows = ps_fetch_array($res);
    $SPrAdjId = ($rows && $rows[0] != '') ? (int)$rows[0] : '';
    if ($SPrAdjId == '') {
        header("Location: ./Form_ProductionSheet.php?message=" . str_replace(' ', '%20', 'Production Sheet not found for this Job Card.'));
        exit;
    }

    $query = "  INSERT INTO temp_productionSheet(productionSheet_id,productionSheet_reference,productionSheet_date,productionSheet_Remark,
	                                              Currency_Code, project_code ,Costcent_code ,User_account,relatedId_AdjustOut ,relatedId_AdjustIN,
                                                  productionSheet_batchNo, productionSheet_weekSchedule,ProductionSheet_Energy,ProductionSheet_Rework,
                                                  ProductionSheet_Variance,ProductionSheet_Labor,related_ScmixerId,ProductionSheet_BelongsToGroup,productionSheet_Confirmed,productionSheet_ConfirmedBy,productionSheet_dtincr )
    SELECT productionSheet_id,productionSheet_reference,productionSheet_date,productionSheet_Remark,
	                                              Currency_Code, project_code ,Costcent_code ,User_account,relatedId_AdjustOut ,relatedId_AdjustIN,
                                                  productionSheet_batchNo, productionSheet_weekSchedule,ProductionSheet_Energy,ProductionSheet_Rework,
                                                  ProductionSheet_Variance,ProductionSheet_Labor,related_ScmixerId,ProductionSheet_BelongsToGroup,productionSheet_Confirmed,productionSheet_ConfirmedBy,productionSheet_dtincr
    FROM  productionSheet
    WHERE productionSheet_id= " . $SPrAdjId;

    if (!updateData($connection, $query, true)) {
        $ErrorExists = 1;
        $message  = mysqli_error($connection);
    }


    //$message.$query; //exit;

    if ($ErrorExists == 0) {

        //Copy Data From Main Tables To Temp Tables
        $get = "Select scmixer_id from scmixer where Related_ProductionSheetId =  $SPrAdjId";
        $resget = mysqli_query($connection, $get);
        while ($rowget = ps_fetch_array($resget)) {
            $q = "insert into temp_ScmixerProductionsheet(scmixer_id,Related_ProductionSheetId) values($rowget[0], $SPrAdjId )";
            if (!updateData($connection, $q, true))
                $message  = mysqli_error($connection);
        }

        //$message.$query;
        $query = " INSERT INTO temp_productionSheetRM(ProductionSheetRM_id,productionSheet_id,productionSheet_date,Item_Code,warehouse_code,Currency_Code,project_code,Costcent_code,
                                  ProductionSheetRM_quantity ,ProductionSheetRM_Cost ,ProductionSheetRM_CostB1 ,ProductionSheetRM_CostB2 ,Adjust_relatedId,ProductionSheetFG_id,
                                  ProductionsheetRM_WasteCost, ProductionsheetRM_WasteCostB1,ProductionsheetRM_WasteCostB2,  ProductionsheetRM_RealCost, ProductionsheetRM_RealCostB1,ProductionsheetRM_RealCostB2,ProductionSheetRM_quantityBefore, ProductionSheetRM_deduction )
                    SELECT ProductionSheetRM_id,productionSheet_id,productionSheet_date,Item_Code,warehouse_code,Currency_Code,project_code,Costcent_code,
                                  ProductionSheetRM_quantity ,ProductionSheetRM_Cost ,ProductionSheetRM_CostB1 ,ProductionSheetRM_CostB2 ,Adjust_relatedId,ProductionSheetFG_id,
                                  ProductionsheetRM_WasteCost, ProductionsheetRM_WasteCostB1,ProductionsheetRM_WasteCostB2,  ProductionsheetRM_RealCost, ProductionsheetRM_RealCostB1,ProductionsheetRM_RealCostB2, ProductionSheetRM_quantityBefore, ProductionSheetRM_deduction 
                     FROM productionSheetRM  WHERE productionSheet_id = " . $SPrAdjId;

        if (!updateData($connection, $query, true))
            $message  = mysqli_error($connection);

        //echo "<br><br>".$message.$query;
        $query = "INSERT INTO temp_productionSheetFG(ProductionSheetFG_id, productionSheet_id, productionSheet_date, Item_Code, warehouse_code, Currency_Code, 
         project_code, Costcent_code, ProductionSheetFG_quantity, ProductionSheetFG_Cost, ProductionSheetFG_CostB1, ProductionSheetFG_CostB2, Adjust_relatedId, 
         directCost, directCostBase1, directCostBase2, ProductionSheetFG_actualQty, ProductionSheetFG_idealQty, ProductionSheetFG_quantityIn, 
         ProductionSheetFG_quantityOut, ProductionSheetFG_netTotalQuantity, unitDirectCost, unitDirectCostB1, unitDirectCostB2, netCostPrice,ProductionSheetFG_CostIn,netCostPricebase1,netCostPricebase2,
         ProductionSheetFG_CostInbase1,ProductionSheetFG_CostInbase2,ProductionSheetFG_quantityWaste )
                 SELECT ProductionSheetFG_id, productionSheet_id, productionSheet_date, Item_Code, warehouse_code, Currency_Code, project_code, Costcent_code, ProductionSheetFG_quantity, 
                 ProductionSheetFG_Cost, ProductionSheetFG_CostB1, ProductionSheetFG_CostB2, Adjust_relatedId, directCost, directCostBase1, directCostBase2,
                  ProductionSheetFG_actualQty, ProductionSheetFG_idealQty, ProductionSheetFG_quantityIn, ProductionSheetFG_quantityOut, ProductionSheetFG_netTotalQuantity, 
                  unitDirectCost, unitDirectCostB1, unitDirectCostB2, netCostPrice,ProductionSheetFG_CostIn,netCostPricebase1,netCostPricebase2,ProductionSheetFG_CostInbase1,ProductionSheetFG_CostInbase2,
                  ProductionSheetFG_quantityWaste
                   FROM productionSheetFG
                WHERE productionSheet_id =" . $SPrAdjId;

        if (!updateData($connection, $query, true))
            $message  = mysqli_error($connection);

    }
	header ("Location: ./Form_ProductionSheet.php?actionmode=&mainaction=edit&txtProdAdjId=".$SPrAdjId."&message=".str_replace(' ', '%20', $message));
	exit;
} 

//Search Mode
else if ($mainmode == "search" && $SPrAdjId != '') {

    $ErrorExists = 0;
    $message  = '';



    // (PHP 5 echoed this query into the response before redirecting)
    $query = "  INSERT INTO temp_productionSheet(productionSheet_id,productionSheet_reference,productionSheet_date,productionSheet_Remark,
	                                              Currency_Code, project_code ,Costcent_code ,User_account,relatedId_AdjustOut ,relatedId_AdjustIN,
                                                  productionSheet_batchNo, productionSheet_weekSchedule,ProductionSheet_Energy,ProductionSheet_Rework,
                                                  ProductionSheet_Variance,ProductionSheet_Labor,related_ScmixerId,ProductionSheet_BelongsToGroup,productionSheet_Confirmed,productionSheet_ConfirmedBy,productionSheet_dtincr )
    SELECT productionSheet_id,productionSheet_reference,productionSheet_date,productionSheet_Remark,
	                                              Currency_Code, project_code ,Costcent_code ,User_account,relatedId_AdjustOut ,relatedId_AdjustIN,
                                                  productionSheet_batchNo, productionSheet_weekSchedule,ProductionSheet_Energy,ProductionSheet_Rework,
                                                  ProductionSheet_Variance,ProductionSheet_Labor,related_ScmixerId,ProductionSheet_BelongsToGroup,productionSheet_Confirmed,productionSheet_ConfirmedBy,productionSheet_dtincr
    FROM  productionSheet
    WHERE productionSheet_id= " . $SPrAdjId;
    // echo$query;exit;
    if (!updateData($connection, $query, true)) {
        $ErrorExists = 1;
        $message  = mysqli_error($connection);
    }


    //$message.$query; //exit;

    if ($ErrorExists == 0) {

        //Copy Data From Main Tables To Temp Tables
        $get = "Select scmixer_id from scmixer where Related_ProductionSheetId =  $SPrAdjId";
        $resget = mysqli_query($connection, $get);
        while ($rowget = ps_fetch_array($resget)) {
            $q = "insert into temp_ScmixerProductionsheet(scmixer_id,Related_ProductionSheetId) values($rowget[0], $SPrAdjId )";
            if (!updateData($connection, $q, true))
                $message  = mysqli_error($connection);
        }

        //$message.$query;
        $query = " INSERT INTO temp_productionSheetRM(ProductionSheetRM_id,productionSheet_id,productionSheet_date,Item_Code,warehouse_code,Currency_Code,project_code,Costcent_code,
                                  ProductionSheetRM_quantity ,ProductionSheetRM_Cost ,ProductionSheetRM_CostB1 ,ProductionSheetRM_CostB2 ,Adjust_relatedId,ProductionSheetFG_id,
                                  ProductionsheetRM_WasteCost, ProductionsheetRM_WasteCostB1,ProductionsheetRM_WasteCostB2,  ProductionsheetRM_RealCost, ProductionsheetRM_RealCostB1,ProductionsheetRM_RealCostB2,ProductionSheetRM_quantityBefore, ProductionSheetRM_deduction )
                    SELECT ProductionSheetRM_id,productionSheet_id,productionSheet_date,Item_Code,warehouse_code,Currency_Code,project_code,Costcent_code,
                                  ProductionSheetRM_quantity ,ProductionSheetRM_Cost ,ProductionSheetRM_CostB1 ,ProductionSheetRM_CostB2 ,Adjust_relatedId,ProductionSheetFG_id,
                                  ProductionsheetRM_WasteCost, ProductionsheetRM_WasteCostB1,ProductionsheetRM_WasteCostB2,  ProductionsheetRM_RealCost, ProductionsheetRM_RealCostB1,ProductionsheetRM_RealCostB2, ProductionSheetRM_quantityBefore, ProductionSheetRM_deduction 
                     FROM productionSheetRM  WHERE productionSheet_id = " . $SPrAdjId;

        if (!updateData($connection, $query, true))
            $message  = mysqli_error($connection);

        //echo "<br><br>".$message.$query;
        $query = "INSERT INTO temp_productionSheetFG(ProductionSheetFG_id, productionSheet_id, productionSheet_date, Item_Code, warehouse_code, Currency_Code, 
         project_code, Costcent_code, ProductionSheetFG_quantity, ProductionSheetFG_Cost, ProductionSheetFG_CostB1, ProductionSheetFG_CostB2, Adjust_relatedId, 
         directCost, directCostBase1, directCostBase2, ProductionSheetFG_actualQty, ProductionSheetFG_idealQty, ProductionSheetFG_quantityIn, 
         ProductionSheetFG_quantityOut, ProductionSheetFG_netTotalQuantity, unitDirectCost, unitDirectCostB1, unitDirectCostB2, netCostPrice,ProductionSheetFG_CostIn,netCostPricebase1,netCostPricebase2,
         ProductionSheetFG_CostInbase1,ProductionSheetFG_CostInbase2,ProductionSheetFG_quantityWaste )
                 SELECT ProductionSheetFG_id, productionSheet_id, productionSheet_date, Item_Code, warehouse_code, Currency_Code, project_code, Costcent_code, ProductionSheetFG_quantity, 
                 ProductionSheetFG_Cost, ProductionSheetFG_CostB1, ProductionSheetFG_CostB2, Adjust_relatedId, directCost, directCostBase1, directCostBase2,
                  ProductionSheetFG_actualQty, ProductionSheetFG_idealQty, ProductionSheetFG_quantityIn, ProductionSheetFG_quantityOut, ProductionSheetFG_netTotalQuantity, 
                  unitDirectCost, unitDirectCostB1, unitDirectCostB2, netCostPrice,ProductionSheetFG_CostIn,netCostPricebase1,netCostPricebase2,ProductionSheetFG_CostInbase1,ProductionSheetFG_CostInbase2,
                  ProductionSheetFG_quantityWaste
                   FROM productionSheetFG
                WHERE productionSheet_id =" . $SPrAdjId;

        if (!updateData($connection, $query, true))
            $message  = mysqli_error($connection);

        //echo "<br><br>".$message.$query;

        //  $queryFG="Select Adjust_relatedId from temp_productionSheetFG WHERE productionSheet_id =" . $SPrAdjId;
        //  $resFG = mysqli_query($connection, $queryFG) or die(mysqli_error($connection));
        //  while($rowFG = ps_fetch_array($resFG)){
        //     $SPrdId = $rowFG[0];
        //    $query = " INSERT INTO temp_production (Production_ID, Production_Reference, Production_Date, Production_ExpireDate, Production_Remark, Currency_Code, Project_Code, Costcenter_code, " .
        //     " Production_Type, Item_code, Warehouse_Code, Production_Quantity, Production_IdealQty, Production_Waste, Production_Total, Production_TotalBase1, Production_TotalBase2, " .
        //     " Production_IdealTotal, Journal_Id, Production_BelongsToGroup, Production_Posted, Production_Edit, Production_Reversed, Production_ItemAccount, Production_DirectStkDbt, " .
        //     " Production_DirectStkCrd, Production_DirectStkCur, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff, PreProduction_id, Production_BatchNo, " .
        //     " User_Account, Logged_Code,RelatedDt_Id,Client_Code,Quantity_Ill,production_shadeStrd, production_shadeAct, production_strengthStrd , production_strengthAct, production_prevBatchno , " .
        //     " production_referenceStd , production_viscosityDirect, production_viscosityReduced, packingdt_amountStrd, packingdt_nbrStrd , packingdt_amountAct, packingdt_nbrAct,packingdt_amountAct2, " .
        //     " packingdt_nbrAct2,production_gloss,production_Adhesion,production_Alkali,production_scuff, transfer_id, transfer_id2, production_totUnit2Qty ) " .
        //     " SELECT Production_ID, Production_Reference, Production_Date, Production_ExpireDate, Production_Remark, Currency_Code, Project_Code, Costcenter_code, " .
        //     " Production_Type, Item_code, Warehouse_Code, Production_Quantity, Production_IdealQty, Production_Waste, Production_Total, Production_TotalBase1, Production_TotalBase2, " .
        //     " Production_IdealTotal, Journal_Id, Production_BelongsToGroup, Production_Posted, Production_Edit, Production_Reversed, Production_ItemAccount, Production_DirectStkDbt, " .
        //     " Production_DirectStkCrd, Production_DirectStkCur, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff, PreProduction_id, Production_BatchNo, " .
        //     " User_Account, '" . $_SESSION['useraccount'] . "',RelatedDt_Id,Client_Code,Quantity_Ill,production_shadeStrd, production_shadeAct, production_strengthStrd , production_strengthAct, " .
        //     " production_prevBatchno , production_referenceStd , production_viscosityDirect, production_viscosityReduced, packingdt_amountStrd, packingdt_nbrStrd , packingdt_amountAct,packingdt_nbrAct, " .
        //     " packingdt_amountAct2, packingdt_nbrAct2,production_gloss,production_Adhesion,production_Alkali,production_scuff, transfer_id, transfer_id2, production_totUnit2Qty " .
        //     " FROM Production " .
        //     " WHERE Production_id = " . $SPrdId;

        //     if (!updateData($connection, $query, true)) {
        //         $ErrorExists = 1;
        //        $message  = mysqli_error($connection);
        //     }

        //      $query = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
        //     " Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
        //     " ProductionDt_CostBase2, ProductionDt_ExpireDate, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
        //     " ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_BatchNo, Logged_Code,productiondt_initialQty, productiondt_addition,productiondt_stage, " .
        //     " productiondt_oldItem, prodcutiondt_isNonStock, prodcutiondt_nonStockPer, productiondt_ItemUnit2, productiondt_ItemUnit2Qty, productiondt_ItemUnit2Val) " .
        //     " SELECT ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
        //     " Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
        //     " ProductionDt_CostBase2, ProductionDt_ExpireDate, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
        //     " ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_BatchNo, '" . $_SESSION['useraccount'] . "' ,productiondt_initialQty, productiondt_addition,productiondt_stage, " .
        //     " productiondt_oldItem, prodcutiondt_isNonStock, prodcutiondt_nonStockPer, productiondt_ItemUnit2, productiondt_ItemUnit2Qty, productiondt_ItemUnit2Val " .
        //     " FROM ProductionDt " .
        //     " WHERE Production_id = " . $SPrdId;

        //     if (!updateData($connection, $query, true))
        //      $message  = mysqli_error($connection);
        //     //echo "<br><br>".$message.$query;
        //  }




    }

    //exit;
}





//Post Mode
else if ($mode == "post" && $SPrAdjId != '') {
    $txtCurr = mysqli_real_escape_string($connection, ps_req('txtCurr'));
    $vAdjDate         = $txtDate;
    $vAdjCurr         = $txtCurr;
    $vAdjProjectCode  = $txtProjectCode;
    $vAdjCostCentCode = $txtCostCentCode;
    $vAdjRemark       = $txtRemark;


    if (!isset($vAdjCurr))
        $vAdjCurr = $base1;



    $vAdjProjectCode  = "" . $vAdjProjectCode;
    $vAdjCostCentCode = "" . $vAdjCostCentCode;

    if ($vAdjCostCentCode == '')    $CostCentCode = 'Null';
    else    $CostCentCode = "'" . $vAdjCostCentCode . "'";

    if ($vAdjProjectCode == '')    $ProjectCode = 'Null';
    else    $ProjectCode = "'" . $vAdjProjectCode . "'";





    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' and curdt_date <='" . insertMySQLDate($vAdjDate) . "' )";
    $result = selectData($connection, $query);
    $rate_dt = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and curdt_date <='" . insertMySQLDate($vAdjDate) . "')";
    $result = selectData($connection, $query);
    $rate_dt1 = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and curdt_date <='" . insertMySQLDate($vAdjDate) . "')";
    $result = selectData($connection, $query);
    $rate_dt2 = $result[0];





    $SaveAllow   = 1;
    $ErrorExists = 0;



    //Check For Project and Costcenter Codes Before Insert
    if ($vAdjCostCentCode != '') {
        $sub_query = " Select Count(Costcent_code) From Costcent " .
            " Where Costcent_code = '" . $vAdjCostCentCode . "'";
        $sub_result = selectData($connection, $sub_query);
        if ($sub_result[0] == 0) {
            $ErrorExists = 1;
            $message = 'Save not allowed. Please check for Costcenter Code.';
        }
    }
    if ($vAdjProjectCode != '') {
        $sub_query = " Select Count(Project_Code) From Project " .
            " Where Project_Code = '" . $vAdjProjectCode . "'";
        $sub_result = selectData($connection, $sub_query);
        if ($sub_result[0] == 0) {
            $ErrorExists = 1;
            $message = 'Save not allowed. Please check for Project Code.';
        }
    }



    if ($ErrorExists == 0) {
        //Checking For Qty Not To Be Zero
        $sub_query = " Select Count(*) From ( " .
            " 	Select ProductionSheetFG.ProductionSheetFG_ID, ProductionSheetFG.Item_code, ifNull(ProductionSheetFG_Quantity,0) as ProductionSheetFG_Quantity " .
            " 	From temp_ProductionSheetFG As ProductionSheetFG " .
            " 	Where ProductionSheetFG.ProductionSheet_id = " . $SPrAdjId .
            " 	And ifNull(ProductionSheetFG_Quantity,0) = 0 " .
            " ) Q1 ";
        //echo $sub_query; exit;
        $sub_result = selectData($connection, $sub_query);
        if ($sub_result[0] > 0) {
            $ErrorExists = 1;
            $message = 'Save not allowed. Please check for Item(s) Quantity [Qty cannot be zero].';
        }
    }

    $sub_query = " Select ifNull(items.Item_NonStock,0) as Item_NonStock,Temp_ProductionSheetRM.item_code,Temp_ProductionSheetRM.warehouse_code,ProductionSheetRM_Quantity " .
        " From Temp_ProductionSheetRM " .
        " left join items on items.item_code=Temp_ProductionSheetRM.item_code" .
        " Where ProductionSheet_id = " . $SPrAdjId;

    $CountRM = 0;
    $itemss = '';
    $sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
    while ($sub_row = ps_fetch_array($sub_result)) {
       // echo$sub_query;exit;
        $QtyExistExceeded = 0;
        $ItemNonStock          = $sub_row[0];
        $txtItemCodeRM         = $sub_row[1];
        $lstWarehouseRM        = $sub_row[2];
        $vAdjDtQty             = $sub_row[3];
        if ($ItemNonStock == 0) {

            $sub_query1  = " Select QtyExists('" . $txtItemCodeRM . "', '" . $lstWarehouseRM . "', '" . insertMySQLDate($vAdjDate) . "', 0, 'AR', '', '') QtyExists From Dual ";
           // echo$sub_query1.'<br>' ;exit;
            $sub_result1 = selectData($connection, $sub_query1);
            $vItemQtyExists = 0;
            $vItemQtyExists = $sub_result1[0];



            $vItemQtyExists = $vItemQtyExists;


            if (abs($vAdjDtQty) > $vItemQtyExists && abs($vAdjDtQty) > 0) {
                $QtyExistExceeded = 1;
            }
            if (!($QtyExistExceeded == 0 || ($Module_NegativeQuantity == 1 && $Login_negativeQty == 1))) {
                //echo"test";
                $CountRM = $CountRM + 1;
                $itemss .= $txtItemCodeRM.",";
            }
            // exit;
        }
    }
    //exit;
    if ($CountRM > 0) {
        $ErrorExists = 1;
        $message = 'Save not allowed. Please review the Raw Material section for any records highlighted in red: '.$itemss;
    }


    if ($ErrorExists == 0) {
        //CheckOUTg For Qty Not To Be Zero
        $sub_query = " Select Count(*) From ( " .
            " 	Select ProductionSheetRM.ProductionSheetRM_ID, ProductionSheetRM.Item_code, ifNull(ProductionSheetRM_Quantity,0) as ProductionSheetRM_Quantity " .
            " 	From temp_ProductionSheetRM As ProductionSheetRM " .
            " 	Where ProductionSheetRM.ProductionSheet_id = " . $SPrAdjId .
            " 	And ifNull(ProductionSheetRM_Quantity,0) = 0 " .
            " ) Q1 ";
        //echo $sub_query; exit;
        $sub_result = selectData($connection, $sub_query);
        if ($sub_result[0] > 0) {
            $ErrorExists = 1;
            $message = 'Save not allowed. Please check for Item(s) Quantity [Qty cannot be zero].';
        }
    }
    $MainCompanyName = explode('_', $_SESSION['dbName']);
    $sub_query = " Select ifNull(AllowLockedPeriod,0) As AllowLockedPeriod, LockedPeriod As LockedPeriodDate, LockedPeriodDays As LockedPeriodDays " .
        " From " . $_SESSION['dbLabel'] . ".ListUserDir  " .
        " Where Usercode='" . $_SESSION['useraccount'] . "' " .
        " And Upper(CompanyName) = Upper('" . $MainCompanyName[0] . "') " .
        " And Upper(Diryear) = Upper('" . $MainCompanyName[1] . "') ";


    $sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
    $rowsperiod = ps_num_rows($sub_result);

    while ($sub_rows = ps_fetch_array($sub_result)) {
        extract($sub_rows);
    }


    if ($rowsperiod > 0 && $AllowLockedPeriod == 1) {
        if (!(empty($LockedPeriodDate)) && $LockedPeriodDate != '' && insertMySQLDate($vAdjDate) < $LockedPeriodDate) $ExceedLockPeriod = 1;
        // if ($LockedPeriodDays != '' && dateDiff(insertMySQLDate(displayToday()),insertMySQLDate($vAdjDate)) > $LockedPeriodDays) $ExceedLockPeriod = 1;

        $qLock = "select DATEDIFF('" .  insertMySQLDate($vAdjDate)   . "', now() )";
        $qLock_result = mysqli_query($connection, $qLock) or die(mysqli_error($connection));
        $qLock_rows = ps_fetch_array($qLock_result);

        if ($LockedPeriodDays != '' && $qLock_rows[0] < 0  && $qLock_rows[0]  < -1 * $LockedPeriodDays) $ExceedLockPeriod = 1;
    }


    //$SaveAllow." == 1 && ".$ErrorExists." == 0";
    if ($SaveAllow == 1 && $ErrorExists == 0 && $ExceedLockPeriod == 0) {

        $vAdjDtPrice      = 0;
        $vAdjDtPriceBase1 = 0;
        $vAdjDtPriceBase2 = 0;

        //Update Detail Amount Columns In Case Currency Is Modified
        $sub_query = " Select ProductionSheetFG_Id, Currency_Code, ifNull(ProductionSheetFG_Cost,0), ifNull(ProductionSheetFG_CostB1,0), 
		               ifNull(ProductionSheetFG_CostB2,0), Adjust_relatedId " .
            " From Temp_ProductionSheetFG " .
            " Where ProductionSheet_id = " . $SPrAdjId;
        //echo$sub_query;exit;
        $sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
        while ($sub_row = ps_fetch_array($sub_result)) {

            $vAdjDtPrice         = $sub_row[2];
            $vAdjDtPriceBase1    = $sub_row[3];
            $vAdjDtPriceBase2    = $sub_row[4];
            $realtedadjustid = $sub_row[5];



            if ($sub_row[1] != $vAdjCurr) {
                $vAdjDtPrice    = ConvertCurrency($sub_row[1], $vAdjCurr, insertMySQLDate($vAdjDate), $vAdjDtPrice, $connection);

                $vAdjDtPriceBase1    = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt1);
                $vAdjDtPriceBase2    = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt2);

                $sub_query1 = " UPDATE Temp_ProductionSheetFG SET  " .
                    " Currency_Code = '" . $vAdjCurr . "', " .
                    " ProductionSheetFG_Cost = $vAdjDtPrice, ProductionSheetFG_CostB1 = $vAdjDtPriceBase1, ProductionSheetFG_CostB2 = $vAdjDtPriceBase2 " .
                    " Where ProductionSheetFG_Id = " . $sub_row[0];

                // echo $sub_query1; exit;
                if (!updateData($connection, $sub_query1, true))
                    $message  = mysqli_error($connection);
            }
        } //End Loop of ProductionSheetFG Query

        //Update Detail Amount Columns In Case Currency Is Modified
        $sub_query = " Select ProductionSheetRM_Id, Currency_Code, ifNull(ProductionSheetRM_Cost,0), ifNull(ProductionSheetRM_CostB1,0),
                       ifNull(ProductionSheetRM_CostB2,0), Adjust_relatedId " .
            " From Temp_ProductionSheetRM " .
            " Where ProductionSheet_id = " . $SPrAdjId;
        $sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
        while ($sub_row = ps_fetch_array($sub_result)) {

            $vAdjDtPrice         = $sub_row[2];
            $vAdjDtPriceBase1    = $sub_row[3];
            $vAdjDtPriceBase2    = $sub_row[4];

            $realtedadjustid = $sub_row[5];

            if ($sub_row[1] != $vAdjCurr) {
                $vAdjDtPrice    = ConvertCurrency($sub_row[1], $vAdjCurr, insertMySQLDate($vAdjDate), $vAdjDtPrice, $connection);

                $vAdjDtPriceBase1    = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt1);
                $vAdjDtPriceBase2    = ps_div(($vAdjDtPrice * $rate_dt), $rate_dt2);

                $sub_query1 = " UPDATE Temp_ProductionSheetRM SET  " .
                    " Currency_Code = '" . $vAdjCurr . "', " .
                    " ProductionSheetRM_Cost = $vAdjDtPrice, ProductionSheetRM_CostB1 = $vAdjDtPriceBase1, ProductionSheetRM_CostB2 = $vAdjDtPriceBase2 " .
                    " Where ProductionSheetRM_Id = " . $sub_row[0];

                //echo $sub_query1; exit;
                if (!updateData($connection, $sub_query1, true))
                    $message  = mysqli_error($connection);
            }
        }  //End Loop of ProductionSheetRM Query

        $selectadjustid = " Select  relatedId_AdjustOut ,relatedId_AdjustIN from temp_ProductionSheet where ProductionSheet_id = $SPrAdjId ";
        $resultadjid = mysqli_query($connection, $selectadjustid);
        $adjRow     = ps_fetch_array($resultadjid);
        $stockin = $adjRow[1];
        $stockout = $adjRow[0];

        $sub_query2 = " UPDATE temp_ProductionSheetRM SET " .
            " Currency_Code = '" . $vAdjCurr . "', ProductionSheet_date = '" . insertMySQLDate($vAdjDate) . "' ";

        if ($Module_ProjectDt != 1)
            $sub_query2 = $sub_query2 . ", Project_Code = $ProjectCode ";
        if ($Module_CostCenterDt != 1)
            $sub_query2 = $sub_query2 . ", CostCent_Code = $CostCentCode ";

        $sub_query2 = $sub_query2 . " WHERE ProductionSheet_id = $SPrAdjId ";

        if (!updateData($connection, $sub_query2, true))
            $message  = mysqli_error($connection);


        $vAdjDate1 = explode("/", $vAdjDate);
        $proddate = $vAdjDate1[2] . "-" . $vAdjDate1[1] . "-" . $vAdjDate1[0];
        $sub_query2 = " UPDATE temp_ProductionSheetFG SET " .
            " Currency_Code = '" . $vAdjCurr . "', ProductionSheet_date = '$proddate 00:00:00' ";

        if ($Module_ProjectDt != 1)
            $sub_query2 = $sub_query2 . ", Project_Code = $ProjectCode ";
        if ($Module_CostCenterDt != 1)
            $sub_query2 = $sub_query2 . ", CostCent_Code = $CostCentCode ";

        $sub_query2 = $sub_query2 . " WHERE ProductionSheet_id = $SPrAdjId ";

        if (!updateData($connection, $sub_query2, true))
            $message  = mysqli_error($connection);

        $query = " UPDATE temp_ProductionSheet SET " .
            " ProductionSheet_date ='$proddate 00:00:00', " .
            " ProductionSheet_Remark = '" . mysqli_real_escape_string($connection, trim($vAdjRemark)) . "', " .
            " ProductionSheet_BelongsToGroup = $FI_BelongsToGrp, " .
            " Currency_Code = '" . $vAdjCurr . "', Project_Code = $ProjectCode, Costcent_code = $CostCentCode" .
            " WHERE ProductionSheet_id = $SPrAdjId ";

        $result = mysqli_query($connection, $query) or die(mysqli_error($connection));;
        //echo $query."<br>";// exit;

        if ($result) {

            //$message = Create_Stock($SPrAdjId, $connection, $FI_BelongsToGrp);
            // $message = Create_Production($SPrAdjId, $connection, $FI_BelongsToGrp,$type);
            if ($mainmode == 'insert') $SMode = 'I';
            if ($mainmode == 'edit')   $SMode = 'U';
            //echo "<br> smode = ".$SMode;//exit;



            $query_checkDelivery  = "select count(*) as AdjustmentExist from ProductionSheet where ProductionSheet_id = '$SPrAdjId'";
            $result_checkDelivery = mysqli_query($connection, $query_checkDelivery);
            $row_checkDelivery    = ps_fetch_array($result_checkDelivery);
            extract($row_checkDelivery);
            if ($AdjustmentExist > 0) {
                $transType = "U";
            } else {
                $transType = "I";
            }
            $company = explode("_", $_SESSION['dbName']);
            $currCompany = strtoupper($company[0]);
            if (empty($SMode)) $SMode = $transType;   // page reloaded without mainaction

            //Check If Record Exists In Temp Tables
            $query = "Select Count(*) From Temp_ProductionSheet where ProductionSheet_ID = '" . $SPrAdjId . "'";
            //echo $query; exit;
            $result = selectData($connection, $query);
            $ExistInTemp = $result[0];
            //echo 'eee';exit;

            if ($ExistInTemp == 1) {
                fbegin($connection);
                $query = "SELECT CopyData_TempProductionSheet('" . $SMode . "', " . $SPrAdjId . ", '" . $_SESSION['useraccount'] . "') FROM Dual ";
                //echo $query; exit;
                $result = selectData($connection, $query);
                $result = $result[0];

                ///echo 'elie';exit;

                ///echo $result;exit;

                if ($result != 0) {
                    fcommit($connection);

                    $query   = " SELECT ProductionSheet_reference, Costcent_code, Project_Code, relatedId_AdjustOut, relatedId_AdjustIn FROM ProductionSheet WHERE ProductionSheet_id = $SPrAdjId ";
                    $result  = selectData($connection, $query);
                    $vAdjRef  = $result[0];
                    $vCostCentCode = $result[1];
                    $vProjectCode  = $result[2];
                    $stockout =  $result[3];
                    $stockin = $result[4];

                    if ($vAdjRef == '') {

                        // new reference from the cashtype sequence (year / journal type / project / costcenter),
                        // as Form_Delivery_Actions.php does for deliveries
                        $vAdjRef = ps_next_reference($connection, ps_mysql_date($vAdjDate), PS_JOURNAL_TYPE, 'ProductionSheet_reference', $vProjectCode, $vCostCentCode);
                        fbegin($connection);
                        $query = " UPDATE ProductionSheet SET " .
                            " ProductionSheet_reference = $vAdjRef " .
                            " WHERE ProductionSheet_id = $SPrAdjId ";
                        if (!updateData($connection, $query, true)) {
                            $message  = mysqli_error($connection);
                            frollback($connection);
                        } else fcommit($connection);

                    // $queryacc = "SELECT distinct user_code, ifnull(nbrofdays,0), ifnull(view_access,0) FROM " . $_SESSION['dbLabel'] . ".notification_access
                    //                                                 where notification_name='SM_Check' and ifnull(view_access,0) = 1 ";
                    // $resacc = mysqli_query($connection, $queryacc);
                    // while ($rwacc = ps_fetch_array($resacc)) {
                    //         $querynot = "call sendNotification('SM_Check', '$rwacc[0]', $rwacc[1], $rwacc[2], $SPrAdjId, '" . $_SESSION['useraccount'] . "') ";
                    //         $resnot = ps_call($connection, $querynot);
                    // }
                    $query_notif_users = "SELECT user_code FROM " . $_SESSION['dbLabel'] . ".Notification_Access WHERE Notification_Name = 'SCHEDULEMIXER_DIRECTCOST' AND View_Access = 1";
                    $result_notif_users = mysqli_query($connection, $query_notif_users);
                    $notif_recipients = [];
                    if ($result_notif_users) {
                        while ($row_notif = mysqli_fetch_row($result_notif_users)) {
                            $notif_recipients[] = $row_notif[0];
                        }
                    }
                    if (!in_array($_SESSION['useraccount'], $notif_recipients)) {
                            $notif_recipients[] = $_SESSION['useraccount'];
                    }
                    foreach ($notif_recipients as $recipient) {
                        $insert = "INSERT INTO `notification` (
                                                        notification_type,
                                                        notification_action,  
                                                        notification_description,
                                                        notification_reference,
                                                        notification_createduser,
                                                        notification_date,
                                                        notification_done,
                                                        notification_checked,
                                                        trans_id,
                                                        notification_table,
                                                        notification_field,
                                                        createdby_user
                                                        ) VALUES (
                                                        'SEMIFINISHED_CONFIRM', 'SEMIFINISHED',
                                                        'Semi-Finished $vAdjRef awaiting confirmation',
                                                        '$vAdjRef', '" . mysqli_real_escape_string($connection, $recipient) . "', NOW(), 0, 0,
                                                        $SPrAdjId, 'Productionsheet', 'ProductionSheet_id','" . $_SESSION['useraccount'] . "'
                                                        )";
                        mysqli_query($connection, $insert);
                    }
                    }
                    $q = "Select scmixer_id from  temp_ScmixerProductionsheet where Related_ProductionSheetId = $SPrAdjId";
                    $res = mysqli_query($connection, $q);
                    while ($rowq = ps_fetch_array($res)) {
                        $qupdate = "update Scmixer set Related_ProductionSheetId =$SPrAdjId where  Scmixer_id =$rowq[0] ";
                        $resupdate = mysqli_query($connection, $qupdate);
                    }
                    $delq = "Delete from temp_ScmixerProductionsheet where Related_ProductionSheetId = $SPrAdjId";
                    mysqli_query($connection, $delq);

                    $getFG = "Select ifNull(Adjust_relatedId,0), ProductionSheet_date from ProductionSheetFG where  ProductionSheet_id = $SPrAdjId";
                    $resFG = mysqli_query($connection, $getFG);
                    while ($resultFG = ps_fetch_array($resFG)) {
                        $prdid = $resultFG[0];
                        $query = "SELECT CopyData_TempAssemble('" . $SMode . "', " . $prdid . ", '" . $_SESSION['useraccount'] . "') FROM Dual ";
                        $result = selectData($connection, $query);
                        $result = $result[0];
                        $date = ps_mysql_date($resultFG[1]);   // PHP 5 read $result[1], a character of the result
                        if ($result != 0) {
                            fbegin($connection);
                            $query   = " SELECT Production_Reference, Costcenter_code, Project_Code FROM production WHERE production_id = $prdid ";
                            $result  = selectData($connection, $query);
                            $vAdjRefOUT  = $result[0];
                            $vCostCentCode = $result[1];
                            $vProjectCode  = $result[2];

                            $query = " UPDATE production  SET " .
                                " Production_Remark = 'Production For Production Sheet#$vAdjRef' ";
                            if ($vAdjRefOUT == '') {

                                // production reference from the cashtype sequence of productions (PD)
                                $vPrdRef = ps_next_reference($connection, $date, PD_JOURNAL_TYPE, 'production_reference', $vProjectCode, $vCostCentCode);
                                $query = $query . " , Production_reference =$vPrdRef ";
                            }
                            $query = $query . " WHERE Production_id = $prdid ";

                            if (!updateData($connection, $query, true))
                                $message  = mysqli_error($connection);
                            fcommit($connection);
                        } else {
                            $message  = 'Error In CopyData_TempAssemble';
                            frollback($connection);
                        }
                    }

                } else {
                    $message  = 'Error In CopyData_TempProductionSheet Function';
                    frollback($connection);
                }

            } else {
                //$message  = mysqli_error($connection);
                $message  = 'Error In CopyData_TempProductionSheet Function';
                frollback($connection);
            }
        } else {
            $message  = mysqli_error($connection);
            frollback($connection);
        }
    } // End if($SaveAllowed == 1)
    else {
        if ($SaveAllow == 0)
            $message = "Save not allowed. Not allowed to load part of Pack/PromoPack Items.";
        else if ($SaveAllow == -1)
            $message = 'Save not allowed. Please check for Item(s) Quantity.';
        //else if ($ErrorExists == 1)
        //$message = 'Save not allowed. Please check for Project/Costcenter/Debit Acc/Credit Acc.';
        else if ($ExceedLockPeriod == 1)
            $message = 'Save not allowed. Exceed Lock Period.';

        frollback($connection);
    }
}

$message    = str_replace(' ', '%20', $message);
$WarningMsg = str_replace(' ', '%20', $WarningMsg);

if ($FormType != '') $addform = "FormType=" . $FormType . "&";
else $addform = "";

// Page modes go back to a page; grid (ajax) modes answer with JSON. PHP 5 sent the redirect header
// and then printed the JSON anyway; the page now stops after the redirect.
$psRedirect = '';
if ($mode == "post") {
    if ($SaveAllow == 1 && $ErrorExists == 0 && $ExceedLockPeriod == 0)
        $psRedirect = "./Form_ProductionSheet.php?actionmode=" . $mode . "&mainaction=" . $mainmode . "&PrAdjId=" . $SPrAdjId . "&PrAdjRef=" . $vAdjRef . "&message=" . $message . "&type=" . $type;
    else
        $psRedirect = "./Form_ProductionSheet.php?actionmode=submitrecord&mainaction=" . $mainmode . "&txtProdAdjId=" . $SPrAdjId . "&message=" . $message . "&type=" . $type;
} else if ($mode == "" && $mainmode == "delete")
    $psRedirect = "./Form_ProductionSheetSearch.php?message=" . $message . "&productionSheet_type=" . $type;
else if ($mode == "import")
    $psRedirect = "./Form_ProductionSheet.php?actionmode=submitrecord&mainaction=" . $mainmode . "&message=" . $message . "&txtProdAdjId=" . $SPrAdjId . "&type=" . $type;
else if ($mode == "" && $mainmode == "deletepending")
    $psRedirect = "./Form_ProductionSheetSearchPending.php?productionSheet_type=" . $type;
else if ($mode == "cancel")
    $psRedirect = "./Form_ProductionSheet.php?message=" . $message . "&type=" . $type;
else if ($mode == "" && $mainmode == "search")
    $psRedirect = "./Form_ProductionSheetSearch.php?PMode=1" . "&type=" . $type;

if ($psRedirect != '') {
    header("Location: " . $psRedirect);
    exit;
}

header('Content-Type: application/json; charset=' . $_SESSION['encodingmode']);
$return_arr = array();
$row_array = array();
$row_array['message'] = $message;
$row_array['transid'] = $SPrAdjId;
$row_array['FG_id'] = $FG_id;
array_push($return_arr, $row_array);
echo json_encode($return_arr);
exit;


function Calculate_MasterAmountsAdjust($PId, $PRate, $PRate1, $PRate2, $connection)
{
    $error = '';


    $vAdjTotalCost      = 0;
    $vAdjTotalCostBase1 = 0;
    $vAdjTotalCostBase2 = 0;

    //Calculating Master Amounts
    $sub_query = " Select ifNull(Sum(ifNull(AdjustmentDt_Quantity,0)*ifNull(AdjustmentDt_Price,0)),0) As TotalCost  " .
        " From Temp_AdjustmentDt " .
        " Where Adjustment_ID = " . $PId;
    $sub_result = selectData($connection, $sub_query);

    //echo $sub_query;exit;

    $vAdjTotalCost       = $sub_result[0];


    //getting totals for base1 and 2 from DB

    $TOTQUERY = " select sum(AdjustmentDt_Quantity * AdjustmentDt_PriceBase1),sum(AdjustmentDt_Quantity *  AdjustmentDt_PriceBase2) from temp_adjustmentdt where adjustment_id = " . $PId;
    $TOT_result = selectData($connection, $TOTQUERY);
    if (isset($TOT_result[0]) && abs($TOT_result[0]) > 0)     $vAdjTotalCostBase1  = $TOT_result[0];
    else $vAdjTotalCostBase1 = 0;
    if (isset($TOT_result[1]) && abs($TOT_result[1]) > 0)  $vAdjTotalCostBase2  = $TOT_result[1];
    else $vAdjTotalCostBase2 = 0;
    // $vAdjTotalCostBase1  = ($vAdjTotalCost*$PRate)/$PRate1;
    // $vAdjTotalCostBase2  = ($vAdjTotalCost*$PRate)/$PRate2;


    fbegin($connection);

    $sub_query1 = " UPDATE Temp_Adjustment SET " .
        " Adjustment_Amount = $vAdjTotalCost, Adjustment_AmountBase1 = $vAdjTotalCostBase1, " .
        " Adjustment_AmountBase2 = $vAdjTotalCostBase2 " .
        " WHERE Adjustment_ID = " . $PId;

    $sub_result1 = mysqli_query($connection, $sub_query1);
    //echo $sub_query1."<br>";exit;
    if ($sub_result1) {
        fcommit($connection);
    } else {
        $message  = mysqli_error($connection);
        $error = 'Error In Function Calculate_MasterAmounts: ' . $message;
        frollback($connection);
    }

    return $error;
}


// $type is optional: most callers pass 5 arguments (PHP 7.1+ throws ArgumentCountError otherwise)
function Calculate_MasterAmounts($PId, $PRate, $PRate1, $PRate2, $connection, $type = '')
{
    $error = '';


    $vAdjTotalCost      = 0;
    $vAdjTotalCostBase1 = 0;
    $vAdjTotalCostBase2 = 0;

    //Calculating Master Amounts

    if ($type == 1) {
        $sub_query = " Select  temp_productionsheetRm.ProductionSheetFG_id,ifNull(Sum(ifNull(ProductionSheetRM_Cost,0)*ifNull(ProductionSheetRM_quantityBefore,0)),0) As TotalCost,
        ifNull(Sum(ifNull(ProductionSheetRM_CostB1,0)*ifNull(ProductionSheetRM_quantityBefore,0)),0) As TotalCostB1,
        ifNull(Sum(ifNull(ProductionSheetRM_CostB2,0)*ifNull(ProductionSheetRM_quantityBefore,0)),0) As TotalCostB2, sum(ProductionSheetRM_quantity)  " .
            " From temp_productionsheetRm
              inner join temp_ProductionsheetFG on temp_productionsheetRm.ProductionsheetFG_id = temp_ProductionsheetFG.ProductionsheetFG_id
              inner join packdt as p1 on p1.item_codePackdt =  temp_productionsheetRm.item_code" .
            " Where temp_productionsheetRm.productionSheet_id = " . $PId . " and p1.item_code =  temp_ProductionsheetFG.item_code
             group by temp_productionsheetRm.ProductionSheetFG_id";
        //echo$sub_query ;exit;

    } else {
        $sub_query = " Select  temp_productionsheetRm.ProductionSheetFG_id,ifNull(Sum(ifNull(ProductionSheetRM_Cost,0)*ifNull(ProductionSheetRM_quantityBefore,0)),0) As TotalCost,
        ifNull(Sum(ifNull(ProductionSheetRM_CostB1,0)*ifNull(ProductionSheetRM_quantityBefore,0)),0) As TotalCostB1,
        ifNull(Sum(ifNull(ProductionSheetRM_CostB2,0)*ifNull(ProductionSheetRM_quantityBefore,0)),0) As TotalCostB2,sum(ProductionSheetRM_quantity)  " .
            " From temp_productionsheetRm
            inner join temp_ProductionsheetFG on temp_productionsheetRm.ProductionsheetFG_id = temp_ProductionsheetFG.ProductionsheetFG_id
            inner join packdt as p1 on p1.item_codePackdt =  temp_productionsheetRm.item_code" .
            " Where temp_productionsheetRm.productionSheet_id = " . $PId . " and p1.item_code =  temp_ProductionsheetFG.item_code
            group by temp_productionsheetRm.ProductionSheetFG_id";
    }

    //echo$sub_query ;exit;
    $sub_result = mysqli_query($connection, $sub_query);
    while ($rowsub = ps_fetch_array($sub_result)) {
        fbegin($connection);

        $sub_query1 = " UPDATE temp_productionsheetFG SET " .
            " ProductionSheetFG_Cost = $rowsub[1], ProductionSheetFG_CostB1 = $rowsub[2], " .
            " ProductionSheetFG_CostB2 =$rowsub[3], ProductionSheetFG_quantity =$rowsub[4]  " .
            " WHERE ProductionSheetFG_id = " . $rowsub[0];

        $sub_result1 = mysqli_query($connection, $sub_query1);
        //echo $sub_query1."<br>";exit;
        if ($sub_result1) {
            fcommit($connection);
            $totalQtyFG = $rowsub[4];
        } else {
            $message  = mysqli_error($connection);
            $error = 'Error In Function Calculate_MasterAmounts: ' . $message;
            frollback($connection);
        }
    }

    //$ProductionSheetFG_netTotalQuantity = $rowsub[4] -  $QtyOut;
    $q =  "Update temp_ProductionSheetFG set 
    ProductionSheetFG_netTotalQuantity=((ProductionSheetFG_quantity - ProductionSheetFG_quantityOut - ProductionSheetFG_quantityWaste)+ProductionSheetFG_quantityIn)
    where productionSheet_id='$PId'";
    //exit;
    $resUpdRM = mysqli_query($connection, $q);

      $q =  "Update temp_ProductionSheetFG set 
     unitDirectCost=(directcost/ (ProductionSheetFG_netTotalQuantity)),
    unitDirectCostB1=(directCostBase1/(ProductionSheetFG_netTotalQuantity)),
    unitDirectCostB2=(directCostBase2/(ProductionSheetFG_netTotalQuantity))
    where productionSheet_id='$PId'";
    //exit;
    $resUpdRM = mysqli_query($connection, $q);

   

    $q =  "Update temp_ProductionSheetFG set
    netCostPrice=((ifnull(directcost,0)+ifnull(ProductionSheetFG_Cost,0)+ifnull(ProductionSheetFG_CostIn,0))/(ifnull(ProductionSheetFG_netTotalQuantity,0)+ifnull(ProductionSheetFG_quantityIn,0))),
    netCostPricebase1=((ifnull(directcostbase1,0)+ifnull(ProductionSheetFG_Costb1,0)+ifnull(ProductionSheetFG_CostInbase1,0))/(ifnull(ProductionSheetFG_netTotalQuantity,0)+ifnull(ProductionSheetFG_quantityIn,0))),
    netCostPricebase2=((ifnull(directcostbase2,0)+ifnull(ProductionSheetFG_Costb2,0)+ifnull(ProductionSheetFG_CostInbase2,0))/(ifnull(ProductionSheetFG_netTotalQuantity,0)+ifnull(ProductionSheetFG_quantityIn,0)))
  
    
    where productionSheet_id='$PId'";
    $resUpdRM = mysqli_query($connection, $q);



    return $error;
}



function Create_Production($prodAdjId, $connection, $FI_BelongsToGrp, $type)
{


    global $base1, $base2, $DecimalBase, $DecimalBase1, $DecimalBase2;
    $message = '';
    $querymodule = " Select ifNull(Module_NegativeQuantity,0) As Module_NegativeQuantity, ifNull(Module_rawmaterial,0) As Module_RawMaterial, " .
        " ifNull(Module_PostToJournal,0) As Module_PostToJournal, ifNull(Module_DirectStockPD,0) As Module_DirectStockPD, " .
        " ifNull(Module_Notification,0) As Module_Notification, " .
        " ifNull(Module_ProjectDt,0) As Module_ProjectDt, ifNull(Module_CostCenterDt,0) As Module_CostCenterDt, " .
        " ifNull(Module_SerialNo,0) As Module_SerialNo, ifNull(Module_ExpireDate,0) As Module_ExpireDate, ifNull(Module_Sorderproduction,0) As Module_Sorderproduction " .
        " From Module";
    $resultmodule = mysqli_query($connection, $querymodule) or die(mysqli_error($connection));
    while ($rowmodule = ps_fetch_array($resultmodule)) {
        extract($rowmodule);
    }

    //Read From ProductionSetup Table
    $queryProductionSetup = "Select ifNull(DisableIdeal,0) As DisableIdeal, ifNull(Actual_Zero,0) As Actual_Zero,ifNull(ShowAdditions,0) as ShowAdditions, ifNull(Production_extraInfo,0) As Production_extraInfo,
					   ifnull(showNonStockItem,0) as showNonStockItem, waste_warehouseCode, ifnull(showUnit2,0) as showUnit2  From ProductionSetup";
    $resultProductionSetup = mysqli_query($connection, $queryProductionSetup) or die(mysqli_error($connection));
    while ($rowProductionSetup = ps_fetch_array($resultProductionSetup)) {
        extract($rowProductionSetup);
    }

    $queryFG = "Select ProductionSheetFG_id, productionSheet_date, item_code, warehouse_code, currency_Code, project_code,Costcent_code,Adjust_relatedId,
                       ProductionSheetFG_quantity
                From temp_ProductionSheetFG where ProductionSheet_id = $prodAdjId";
    $resultFG = mysqli_query($connection, $queryFG) or die(mysqli_error($connection));
    while ($rowFG = ps_fetch_array($resultFG)) {
        $ProductionSheetFG_id = $rowFG[0];
        $vPrdDate = $rowFG[1];
        $txtItemCodeFG = $rowFG[2];
        $warehouseFG = $rowFG[3];
        $vPrdCurr = $rowFG[4];
        $vPrdProjectCode = $rowFG[5];
        if ($vPrdProjectCode == '') $ProjectCode = "NULL";
        else $ProjectCode = "'" . $vPrdProjectCode . "'";

        $vPrdCostCentCode = $rowFG[6];
        if ($vPrdCostCentCode == '') $CostCentCode = "NULL";
        else $CostCentCode = "'" . $vPrdCostCentCode . "'";


        $ajustOUT = $rowFG[7];
        $vPrdQty = $rowFG[8];
        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vPrdCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '$vPrdCurr' and Curdt_date <='$vPrdDate' )";
        $result = selectData($connection, $query);
        $rate_dt = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='$vPrdDate')";
        $result = selectData($connection, $query);
        $rate_dt1 = $result[0];

        $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='$vPrdDate' )";
        $result = selectData($connection, $query);
        $rate_dt2 = $result[0];
        echo "<br> ItemCode = " . $vPrdItemCode = $txtItemCodeFG;

        if ($ajustOUT !=  '') {
            $delete = " Delete From temp_productiondt where production_id = $ajustOUT ";
            mysqli_query($connection, $delete);
            $update = " Update temp_production set Production_Date = '$vPrdDate', Currency_Code = '$vPrdCurr', Costcent_code = $CostCentCode, 
                               project_code =  $ProjectCode, Item_code='$txtItemCodeFG', Warehouse_Code='$warehouseFG',Production_Quantity=$vPrdQty,
                               Production_BelongsToGroup = $FI_BelongsToGrp, Logged_Code='" . $_SESSION['useraccount'] . "',Production_idealqty = $vPrdQty
		                where Production_ID = $ajustOUT ";
            mysqli_query($connection, $update);
            $vPrdId =  $ajustOUT;
        } else {
            fbegin($connection);
            $vPrdId = get_nextsequence1("'" . ps_mysql_date($vPrdDate) . "'", 'Production_id', ps_projcostcent($vPrdProjectCode, $vPrdCostCentCode), $connection);
            fcommit($connection);

            $sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), ifNull(Item_QtyToBeProduced, 1) " .
                " FROM Items WHERE Item_Code = '" . $vPrdItemCode . "'";
            $sub_result = selectData($connection, $sub_query);
            $ItemVat          = $sub_result[0];
            $ItemGroupCode   = $sub_result[1];
            $ItemProd        = $sub_result[2];
            $ItemTTCInc      = $sub_result[3];
            $ItemQtyToBeProd = $sub_result[4];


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
                if ($ItemProd == 1)    $vPrdItemAcc = $vTranStpNonRmVatAcc;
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
                $expdate = explode(' ', $vPrdDate);
                $newdate = $expdate[0];
                $querydate = "select date_format('$newdate','%c'), date_format('$newdate','%y') ;";
                $resdate = mysqli_query($connection, $querydate);
                $rwdate = ps_fetch_row($resdate);
                $vmonth = $rwdate[0];
                $vyear = $rwdate[1];
                $queryseq = "select (prod_ref+1) from jfolio where Journal_Date = '$vmonth'";
                $resseq = mysqli_query($connection, $queryseq);
                $rowseq = ps_fetch_row($resseq);
                $seqno = $rowseq[0];
                if (strlen($seqno) == 1) $seqno = '00' . $seqno;
                else if (strlen($seqno) == 2) $seqno = '0' . $seqno;
                //$vbacthno = $vmonth."".$seqno."/".$vyear;

            }
            //else $vbacthno = '0';
            if ($txtClientCode != '') $clientcode = $txtClientCode;
            if ($vPrdExpireDate == '') $vPrdExpireDate = "NULL";
            fbegin($connection);

            $production_type = 'P';
            if ($type != '') {
                $production_type = $type;
            }
            $query = " INSERT INTO temp_production (Production_ID, Production_Reference, Production_Date, Production_Remark, Currency_Code, Project_Code, Costcenter_code, " .
                " Production_Type, Item_code, Warehouse_Code, Production_Quantity, Production_Total, Production_TotalBase1, Production_TotalBase2, " .
                " Production_IdealTotal, Journal_Id, Production_BelongsToGroup, Production_Posted, Production_Edit, Production_Reversed, Production_ItemAccount, Production_DirectStkDbt, " .
                " Production_DirectStkCrd, Production_DirectStkCur, Production_WasteDebit, Production_WasteCredit, Production_WasteDiff, Production_ExpireDate, Production_BatchNo, User_Account, " .
                " Logged_Code, Production_idealqty,Quantity_Ill, production_totUnit2Qty)";
            $query = $query . " VALUES ( " . $vPrdId . ", Null, '$vPrdDate', NULL, '" . $vPrdCurr . "', $ProjectCode, $CostCentCode, '$production_type', '" . mysqli_real_escape_string($connection, trim($vPrdItemCode)) . "', 
                                       '$warehouseFG', $vPrdQty,  0, 0, 0, 0, Null, $FI_BelongsToGrp, 0, 0, 0, '" . $vPrdItemAcc . "', '" . $vPrdDirectStkDbt . "', '" . $vPrdDirectStkCrd . "', '" . $vPrdDirectStkCur . "', " .
                "          '" . $vPrdWasteDbtAcc . "', '" . $vPrdWasteCrdAcc . "', '" . $vPrdWasteDifAcc . "', $vPrdExpireDate, NULL, " .
                "          '" . $_SESSION['useraccount'] . "', '" . $_SESSION['useraccount'] . "',$vPrdQty, 0, 0 )";

            $result = mysqli_query($connection, $query);
            //$query."<br>";//exit;	

            if ($result) {
                $SPrdId = $vPrdId;
                $PPrdId = $vPrdId;
                if ($Module_ExpireDate == 1 || $Module_Sorderproduction == 1) {
                    $queryupdatebacth = "update jfolio set prod_ref = prod_ref+1 where Journal_Date='$vmonth'";
                    $resupdatebatch = mysqli_query($connection, $queryupdatebacth);
                }
                $qupdate = "Update temp_productionSheetFG set Adjust_relatedId=$vPrdId where ProductionSheetFG_id =  $ProductionSheetFG_id ";
                $quporder = mysqli_query($connection, $qupdate);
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

        $queryRM = " Select Warehouse_Code, Item_code, ProductionSheetRM_quantityBefore, project_code,Costcent_code,ProductionSheetRM_Cost, ProductionSheetRM_CostB1,
	                    ProductionSheetRM_CostB2,ProductionSheetRM_id
	             from temp_ProductionSheetRM where ProductionSheet_id = $prodAdjId and ProductionSheetFG_id =  $ProductionSheetFG_id";
        $resultRM = mysqli_query($connection, $queryRM);
        while ($rowRM = ps_fetch_array($resultRM)) {
            $QtyExistExceeded   = 0;
            $vItemCode = $rowRM[1];
            $sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
                " ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), Project_Code, CostCent_Code " .
                " FROM Items WHERE Item_Code = '" . $vItemCode . "'";
            $sub_result = selectData($connection, $sub_query);
            $ItemVat          = $sub_result[0];
            $ItemGroupCode   = $sub_result[1];
            $ItemProd        = $sub_result[2];
            $ItemTTCInc      = $sub_result[3];
            $ItemCurr         = $sub_result[4];
            $ItemCostMethod  = $sub_result[5];
            $ItemNonStock    = $sub_result[6];
            $ItemProject     = $sub_result[7];
            $ItemCostCent    = $sub_result[8];

            $qpackdt = "Select item_stage from packdt where  PackDt.Item_Code = '" . $vPrdItemCode . "' and Item_CodePackDt='$vItemCode'";
            $resultpackdt = mysqli_query($connection, $qpackdt);
            while ($rowpackdt = ps_fetch_array($resultpackdt)) {
                $SaDtitem_stage = $rowpackdt[0];
            }

            if (empty($rowRM[3]))
                $vPrdDtProject = 'Null';
            else
                $vPrdDtProject = "'" . $rowRM[3] . "'";
            if ($rowRM[4] == '')
                $vPrdDtCostCent = 'Null';
            else
                $vPrdDtCostCent = "'" . $rowRM[4] . "'";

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
                if ($ItemProd == 1)    $vPrdDtItemAcc = $vTranStpNonRmVatAcc;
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



            $vPrdDtQty      = $rowRM[2];

            if ($DisableIdeal == 0) {
                $vPrdDtQtyIdeal = $vPrdDtQty;
                //$vPrdDtQtyIdeal = ($vPrdQtyIdeal*$vPackDtQty)/$ItemQtyToBeProd; 
                $vPrdDtWaste    = $vPrdDtQtyIdeal - $vPrdDtQty;
            } else {
                $vPrdDtQtyIdeal = 0;
                $vPrdDtWaste    = 0;
            }
            if ($ShowAdditions == 1)
                $vPrdDtiniQty   = $vPrdDtQty;
            else $vPrdDtiniQty   = 0;
            //If Item Is Non-Stock And PreCosting True Then Get RawMaterial PreCosting

            $vPrdDtCost = $rowRM[5];

            //$vPrdDtCost = 400;
            $vPrdDtCostBase1 = $rowRM[6];
            $vPrdDtCostBase2 = $rowRM[7];
            if ($itemUnit2Val == '') $itemUnit2Val = 0;
            $itemUnit2Qty = $itemUnit2Val * $vPrdDtQty;
            $whcode = $rowRM[0];
            $resdt = mysqli_query($connection, "select ifnull(max(ProductionDt_id),0) from temp_productiondt where Production_id = " . (int)$vPrdId);
            $rowdt = ps_fetch_row($resdt);
            fbegin($connection);
            $vPrdDtId = get_nextsequencedt($rowdt ? $rowdt[0] : 0, $vPrdId, 'temp_production', 'production_dtincr', 'Production_id', $connection);
            fcommit($connection);

            fbegin($connection);
            $query = " INSERT INTO temp_productiondt (ProductionDt_ID, Production_ID, Currency_Code, Production_Date, Project_Code, CostCenter_Code, Warehouse_Code, " .
                " Item_code, Item_CodePacked, Item_qtyPacked, ProductionDt_Quantity, ProductionDt_IdealQty, ProductionDt_Waste, ProductionDt_Cost, ProductionDt_CostBase1, " .
                " ProductionDt_CostBase2, ProductionDt_Remark, ProductionDt_ItemAccount, ProductionDt_DirectStkDbt, ProductionDt_DirectStkCrd, " .
                " ProductionDt_DirectStkCur, ProductionDt_WasteDebit, ProductionDt_WasteCredit, ProductionDt_Checked, Logged_Code, " .
                " productiondt_initialQty, productiondt_addition";
            if ($SaDtitem_stage != '') $query = $query . ",productiondt_stage";
            $query = $query . ", productiondt_oldItem, productiondt_ItemUnit2Qty,productiondt_ItemUnit2Val) ";
            $query = $query . " VALUES ( " . $vPrdDtId . ", " . $vPrdId . ", '" . $vPrdCurr . "', '$vPrdDate', $vPrdDtProject, $vPrdDtCostCent, '$whcode', " .
                "          '" . mysqli_real_escape_string($connection, trim($vItemCode)) . "',  Null, 0, $vPrdDtQty, $vPrdDtQtyIdeal, $vPrdDtWaste, $vPrdDtCost, $vPrdDtCostBase1, $vPrdDtCostBase2, " .
                "          Null, '" . $vPrdDtItemAcc . "', '" . $vPrdDtDirectStkDbt . "', '" . $vPrdDtDirectStkCrd . "', '" . $vPrdDtDirectStkCur . "', '" . $vPrdDtWasteDbtAcc . "', '" . $vPrdDtWasteCrdAcc . "', " .
                "         1, '" . $_SESSION['useraccount'] . "', $vPrdDtiniQty,0 ";
            if ($SaDtitem_stage != '') $query = $query . ",'$SaDtitem_stage'";
            $query = $query . ",  '" . mysqli_real_escape_string($connection, trim($vItemCode)) . "', " . $itemUnit2Qty . "," . $itemUnit2Val . ") ";
            // echo $query."<br>";//exit;
            $result = mysqli_query($connection, $query);
            //echo $query."<br>";
            //exit;
            if ($result) {
                $ProductionSheetRM_id = $rowRM[8];
                $qupdate = "update temp_productionSheetRM set Adjust_relatedId=$vPrdDtId where ProductionSheetRM_id =$ProductionSheetRM_id ";
                $result = mysqli_query($connection, $qupdate);
                fcommit($connection);
            } else {
                $ErrorExists = 1;
                $message  = mysqli_error($connection);
                frollback($connection);
            }
        }

        $CalculateResult = Calculate_MasterAmountsProduction($vPrdId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
        $message  = $message . $CalculateResult;
    }
    //  exit;
}


function Calculate_MasterAmountsProduction($PId, $PRate, $PRate1, $PRate2, $connection)
{
    $error = '';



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
    $vPrdTotalCostBase1  = ps_div(($vPrdTotalCost * $PRate), $PRate1);
    $vPrdTotalCostBase2  = ps_div(($vPrdTotalCost * $PRate), $PRate2);


    fbegin($connection);

    $sub_query1 = " UPDATE temp_production SET " .
        " Production_Total = $vPrdTotalCost, Production_TotalBase1 = $vPrdTotalCostBase1, " .
        " Production_TotalBase2 = $vPrdTotalCostBase2, Production_IdealTotal = $vPrdTotalCostIdeal " .
        " WHERE Production_ID = " . $PId;

    $sub_result1 = mysqli_query($connection, $sub_query1);
    //echo $sub_query1."<br>";exit;
    if ($sub_result1) {
        fcommit($connection);
    } else {
        $message  = mysqli_error($connection);
        $error = 'Error In Function Calculate_MasterAmountsProduction: ' . $message;
        frollback($connection);
    }

    return $error;
}
function Create_Stock($prodAdjId, $connection, $FI_BelongsToGrp)
{

    global $base1, $base2, $DecimalBase, $DecimalBase1, $DecimalBase2;
    $message = '';
    $q = " Select relatedId_AdjustOut, relatedId_AdjustIN, ProductionSheet_date, Currency_Code,project_code, Costcent_code From temp_ProductionSheet where ProductionSheet_id = $prodAdjId";
    $res = mysqli_query($connection, $q);
    $row = ps_fetch_array($res);
    $ajustOUT = $row[0];
    $adjustIN = $row[1];
    $adjustDate = $row[2];
    $curr = $row[3];
    $project = $row[4];
    $costcent = $row[5];


    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $curr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '$curr' and Curdt_date <='$adjustDate' )";
    $result = selectData($connection, $query);
    $rate_dt = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' and Curdt_date <='$adjustDate')";
    $result = selectData($connection, $query);
    $rate_dt1 = $result[0];

    $query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' and Curdt_date <='$adjustDate' )";
    $result = selectData($connection, $query);
    $rate_dt2 = $result[0];

    if ($ajustOUT !=  '') {
        $delete = " Delete From temp_Adjustmentdt where adjustment_id = $ajustOUT ";
        mysqli_query($connection, $delete);
        $update = " Update temp_adjustment set Adjustment_Date = '$adjustDate', Currency_Code = '$curr', Costcent_code = '$costcent', project_code = '$project' 
		                where adjustment_id = $ajustOUT ";
        mysqli_query($connection, $update);
        $vAdjId =  $ajustOUT;
    } else {
        fbegin($connection);
        $vAdjId = get_nextsequence1("'" . ps_mysql_date($adjustDate) . "'", 'Adjustment_id', ps_projcostcent($project, $costcent), $connection);
        fcommit($connection);


        fbegin($connection);
        $query = " INSERT INTO temp_adjustment (Adjustment_ID, Adjustment_Reference, Adjustment_Date, Adjustment_Remak, Currency_Code, Project_Code, Costcent_code, " .
            "       Adjustment_Type, Adjustment_EntryType, Adjustment_Amount, " .
            " Adjustment_AmountBase1, Adjustment_AmountBase2, Journal_Id, Adjustment_BelongsToGroup, Adjustment_Posted, " .
            " User_Account, Logged_Code ,Adjustment_Rate,Adjustment_RateBase1,Adjustment_RateBase2) " .
            " VALUES ( " . $vAdjId . ", Null, '$adjustDate', 'Stock Out For Production Shhet', '" . $curr . "', " .
            "          '$project', '$costcent', 'AD', 'O',  0, 0, 0, Null, $FI_BelongsToGrp, 0,'" . $_SESSION['useraccount'] . "', '" . $_SESSION['useraccount'] . "',$rate_dt,$rate_dt1,$rate_dt2)";

        //	$query;
        $result = mysqli_query($connection, $query);


        if ($result) {
            fcommit($connection);
            $queryupd = "Update temp_ProductionSheet set relatedId_AdjustOut = $vAdjId where ProductionSheet_id = $prodAdjId ";

            mysqli_query($connection, $queryupd);
        } else {
            $message  = mysqli_error($connection);
            frollback($connection);
        }
    }

    if ($adjustIN !=  '') {
        $delete = " Delete From temp_Adjustmentdt where adjustment_id = $adjustIN ";
        mysqli_query($connection, $delete);
        $update = " Update temp_adjustment set Adjustment_Date = '$adjustDate', Currency_Code = '$curr', Costcent_code = '$costcent', project_code = '$project' 
		                where adjustment_id = $adjustIN ";
        mysqli_query($connection, $update);
        $vAdjId2 =  $adjustIN;
    } else {
        fbegin($connection);
        $vAdjId2 = get_nextsequence1("'" . ps_mysql_date($adjustDate) . "'", 'Adjustment_id', ps_projcostcent($project, $costcent), $connection);
        fcommit($connection);


        fbegin($connection);
        $query = " INSERT INTO temp_adjustment (Adjustment_ID, Adjustment_Reference, Adjustment_Date, Adjustment_Remak, Currency_Code, Project_Code, Costcent_code, " .
            "       Adjustment_Type, Adjustment_EntryType, Adjustment_Amount, " .
            " Adjustment_AmountBase1, Adjustment_AmountBase2, Journal_Id, Adjustment_BelongsToGroup, Adjustment_Posted, " .
            " User_Account, Logged_Code ,Adjustment_Rate,Adjustment_RateBase1,Adjustment_RateBase2) " .
            " VALUES ( " . $vAdjId2 . ", Null, '$adjustDate', 'Stock IN For Production Sheet', '" . $curr . "', " .
            "          '$project', '$costcent', 'AD2', 'I',  0, 0, 0, Null, $FI_BelongsToGrp, 0,'" . $_SESSION['useraccount'] . "', '" . $_SESSION['useraccount'] . "',$rate_dt,$rate_dt1,$rate_dt2)";

        //	$query;
        $result = mysqli_query($connection, $query);
        if ($result) {
            fcommit($connection);
            $queryupd = "Update temp_ProductionSheet set relatedId_AdjustIN = $vAdjId2 where ProductionSheet_id = $prodAdjId ";
            mysqli_query($connection, $queryupd);
        } else {
            $message  = mysqli_error($connection);
            frollback($connection);
        }
    }

    $queryIn = " Select Warehouse_Code, Item_code, ProductionSheetFG_Quantity, project_code,Costcent_code,ProductionSheetFG_Cost, ProductionSheetFG_CostB1,
	                    ProductionSheetFG_CostB2,ProductionSheetFG_id
	             from temp_ProductionSheetFG where ProductionSheet_id = $prodAdjId ";
    $resultIn = mysqli_query($connection, $queryIn);
    while ($rowIn = ps_fetch_array($resultIn)) {
        $resdt = mysqli_query($connection, "select ifnull(max(AdjustmentDt_id),0) from temp_adjustmentdt where Adjustment_id = " . (int)$vAdjId2);
        $rowdt = ps_fetch_row($resdt);
        fbegin($connection);
        $vAdjDtId2 = get_nextsequencedt($rowdt ? $rowdt[0] : 0, $vAdjId2, 'temp_adjustment', 'adjustment_dtincr', 'Adjustment_id', $connection);
        fcommit($connection);


        fbegin($connection);
        $query = " INSERT INTO temp_adjustmentdt (AdjustmentDt_ID, Adjustment_ID, Currency_Code, Adjustment_Date, Project_Code, CostCent_Code, Warehouse_Code, " .
            " Item_code, Item_CodePacked, Item_qtyPacked, AdjustmentDt_Quantity, AdjustmentDt_Price, AdjustmentDt_PriceBase1, AdjustmentDt_PriceBase2, " .
            " AdjustmentDt_ExistingQty, AdjustmentDt_PhysicalQty, Journal_Type, AdjustmentDt_DirectStkDbt, AdjustmentDt_DirectStkCrd, AdjustmentDt_DirectStkCur, " .
            " AdjustmentDt_Posted,  Logged_Code) " .
            " VALUES ( " . $vAdjDtId2 . ", " . $vAdjId2 . ", '" . $curr . "', '$adjustDate', '$rowIn[3]','$rowIn[4]', '$rowIn[0]', " .
            "          '$rowIn[1]', Null, 0,$rowIn[2],$rowIn[5], $rowIn[6],$rowIn[7], 0, 0, 'AI',NULL, " .
            "          NULL, NULL, 0, " .
            "          '" . $_SESSION['useraccount'] . "') ";

        $result = mysqli_query($connection, $query);
        //	$query."<br>";//exit;

        if ($result) {
            fcommit($connection);
            $queryupddt = " Update temp_ProductionSheetFG set Adjust_relatedId = $vAdjDtId2 where ProductionSheetFG_id =$rowIn[8] ";
            mysqli_query($connection, $queryupddt);
        } else {
            $ErrorExists = 1;
            $message  = mysqli_error($connection);
            frollback($connection);
        }
    }


    $queryOUT = " Select Warehouse_Code, Item_code, (-1)*ProductionSheetRM_Quantity, project_code,Costcent_code,ProductionSheetRM_Cost, ProductionSheetRM_CostB1,
	                    ProductionSheetRM_CostB2, ProductionSheetRM_id
	             from temp_ProductionSheetRM where ProductionSheet_id = $prodAdjId ";
    $resultOUT = mysqli_query($connection, $queryOUT);
    while ($rowOUT = ps_fetch_array($resultOUT)) {
        $resdt = mysqli_query($connection, "select ifnull(max(AdjustmentDt_id),0) from temp_adjustmentdt where Adjustment_id = " . (int)$vAdjId);
        $rowdt = ps_fetch_row($resdt);
        fbegin($connection);
        $vAdjDtId = get_nextsequencedt($rowdt ? $rowdt[0] : 0, $vAdjId, 'temp_adjustment', 'adjustment_dtincr', 'Adjustment_id', $connection);
        fcommit($connection);


        fbegin($connection);
        $query = " INSERT INTO temp_adjustmentdt (AdjustmentDt_ID, Adjustment_ID, Currency_Code, Adjustment_Date, Project_Code, CostCent_Code, Warehouse_Code, " .
            " Item_code, Item_CodePacked, Item_qtyPacked, AdjustmentDt_Quantity, AdjustmentDt_Price, AdjustmentDt_PriceBase1, AdjustmentDt_PriceBase2, " .
            "  AdjustmentDt_ExistingQty, AdjustmentDt_PhysicalQty, Journal_Type, AdjustmentDt_DirectStkDbt, AdjustmentDt_DirectStkCrd, AdjustmentDt_DirectStkCur, " .
            " AdjustmentDt_Posted, Logged_Code) " .
            " VALUES ( " . $vAdjDtId . ", " . $vAdjId . ", '" . $curr . "', '$adjustDate', '$rowOUT[3]','$rowOUT[4]', '$rowOUT[0]', " .
            "          '$rowOUT[1]', Null, 0,$rowOUT[2],$rowOUT[5], $rowOUT[6],$rowOUT[7], 0, 0, 'AR',NULL, " .
            "          NULL, NULL, 0,  " .
            "          '" . $_SESSION['useraccount'] . "') ";

        $result = mysqli_query($connection, $query);
        //$query."<br>";//exit;


        if ($result) {
            fcommit($connection);
            $queryupddt = " Update temp_ProductionSheetRM set Adjust_relatedId = $vAdjDtId where ProductionSheetRM_id =$rowOUT[8] ";
            mysqli_query($connection, $queryupddt);
        } else {
            $ErrorExists = 1;
            $message  = mysqli_error($connection);
            frollback($connection);
        }
    }

    $CalculateResult = Calculate_MasterAmountsAdjust($vAdjId, $rate_dt, $rate_dt1, $rate_dt2, $connection);
    $message  = $message . $CalculateResult;
    $CalculateResult = Calculate_MasterAmountsAdjust($vAdjId2, $rate_dt, $rate_dt1, $rate_dt2, $connection);
    $message  = $message . $CalculateResult;
}

function calculcost($vPrAdjId, $connection)
{
    $q = " Select Sum(ProductionSheetRM_Cost*ProductionSheetRM_Quantity), Sum(ProductionSheetRM_CostB1*ProductionSheetRM_Quantity),
	         Sum(ProductionSheetRM_CostB2*ProductionSheetRM_Quantity) from  temp_ProductionSheetRM where ProductionSheet_id = $vPrAdjId";
    $resultq = mysqli_query($connection, $q);
    $row = ps_fetch_array($resultq);
    $totalcostOut = $row[0];
    $totalcostOutbase1 = $row[1];
    $totalcostOutbase2 = $row[2];

    $queryin = " Select ProductionSheetFG_id, ProductionSheetFG_Quantity, Adjust_relatedId, ifnull(itemdt_value,1)
	                       from  temp_ProductionSheetFG
	                         left join itemsdt on itemsdt.item_code = temp_ProductionSheetFG.item_code   
	                      where ProductionSheet_id = $vPrAdjId  and upper(ItemParam_Code) = upper('height') ";

    $resulte = mysqli_query($connection, $queryin);

    while ($row2 = ps_fetch_array($resulte)) {


        $query = " Select sum(ProductionSheetFG_Quantity * ifnull(itemdt_value,1)) from  temp_ProductionSheetFG
		left join itemsdt on itemsdt.item_code = temp_ProductionSheetFG.item_code  
		where ProductionSheet_id = $vPrAdjId  and upper(ItemParam_Code) = upper('height') and ProductionSheetFG_id <> $row2[0] ";
        $result = mysqli_query($connection, $query);
        $row = ps_fetch_array($result);
        if ($row[0] == '') $row[0] = 0;
        $totalqty = $row[0] + ($row2[1] * $row2[3]);

        $cost1 = ps_div((($row2[1] * $row2[3]) * $totalcostOut), $totalqty);
        $cost2base1 = ps_div((($row2[1] * $row2[3]) * $totalcostOutbase1), $totalqty);
        $cost2base2 = ps_div((($row2[1] * $row2[3]) * $totalcostOutbase2), $totalqty);

        $cost1 = ps_div($cost1, $row2[1]);
        $cost2base1 = ps_div($cost2base1, $row2[1]);
        $cost2base2 = ps_div($cost2base2, $row2[1]);
        $update = " Update temp_ProductionSheetFG set ProductionSheetFG_Cost = $cost1, ProductionSheetFG_CostB1 = $cost2base1, ProductionSheetFG_CostB2 = $cost2base2 
	                 where ProductionSheetFG_id = $row2[0] ";
        mysqli_query($connection, $update);

        //$update = " Update temp_adjustmentdt set adjustmentdt_Price = $cost1, adjustmentdt_PriceBase1 = $cost2base1, adjustmentdt_PriceBase2 = $cost2base2 
        //           where adjustmentdt_id = $row2[2] ";
        //mysqli_query($connection, $update);
    }
}




function strformat($str)
{
    global $connection;
    if ($str == '') $str = "NULL";
    else $str = "'" . mysqli_real_escape_string($connection, trim($str)) . "'";
    return $str;
}
// function getDirectCost($selectedid, $Scmixer_Date1, $connection)
// {
//     $directcost = 0;
//     $queryDC  =  " select sum(ifnull(directcost_value,0)) " .
//         " from DirectCost " .
//         " left join Scmixer on Scmixer.Scmixer_id=DirectCost.related_jobcardId " .
//         " where  related_jobcardId in ($selectedid) " .
//         " AND date_format(fromdate,'%Y-%m-%d') <= '$Scmixer_Date1' AND date_format(todate,'%Y-%m-%d') >= '$Scmixer_Date1' " .
//         " group by related_jobcardId";
//     //  echo$queryDC;exit;
//     $resultDC = mysqli_query($connection, $queryDC);
//     while ($rowDC    = ps_fetch_array($resultDC)) {
//         $directcost        = $directcost + $rowDC[0];
//     }

//     if ($directcost == 0) {

//         $getMaster = "Select linked_Scmixer, sum(Scmixer_NbOfMixing) from Scmixer where Scmixer_id in ($selectedid) group by linked_Scmixer";
//         $resMaster = mysqli_query($connection, $getMaster);
//         $countscmixer = ps_num_rows($resMaster);
//         $rowmaster = ps_fetch_array($resMaster);
//         $scmixer_id =  $rowmaster[0];
//         $countscmixer = $rowmaster[1];


//         $getMaster = "Select sum(Scmixer_NbOfMixing) from Scmixer where linked_Scmixer = $scmixer_id";
//         $resMaster = mysqli_query($connection, $getMaster);
//         $rowmaster = ps_fetch_array($resMaster);
//         $countscmixertotal =  $rowmaster[0];


//         $queryDC  =  " select sum(ifnull(directcost_value,0)) " .
//             " from DirectCost " .
//             " left join Scmixer on Scmixer.Scmixer_id=DirectCost.related_jobcardId " .
//             " where  related_jobcardId in ($scmixer_id) " .
//             " AND date_format(fromdate,'%Y-%m-%d') <= '$Scmixer_Date1' AND date_format(todate,'%Y-%m-%d') >= '$Scmixer_Date1' " .
//             " group by related_jobcardId";
//         //  echo$queryDC;exit;
//         $resultDC = mysqli_query($connection, $queryDC);
//         while ($rowDC    = ps_fetch_array($resultDC)) {
//             $directcost        = $directcost + (($rowDC[0] * $countscmixer) / $countscmixertotal);
//         }
//     }
//     return $directcost;
// }

/*
print <<<HERE
</form>
</body>

HERE;
*/
