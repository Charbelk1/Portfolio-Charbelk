<?php

session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if ($_SESSION['dbName'] == "") {
	header("location:../index.php");
	exit;
}

// Legacy page (register_globals style): reads many request keys without isset(). Notices/warnings
// printed into the response would break the JSON the grid ajax calls expect, so they stay out of it.
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);

include("config.inc.php");
set_time_limit(0);

$connection = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");

include("Functions_Purchase.php");      // its top-level code uses $connection, so it is included after connecting
include("Functions_UserAccess.php");

if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
	mysqli_query($connection, "SET NAMES 'utf8'");
	mysqli_query($connection, 'SET CHARACTER SET utf8');
	mysqli_set_charset($connection, 'utf8');
}

if (!ini_get('register_globals')) {
	$superglobals = array(
		$_SERVER,
		$_ENV,
		$_FILES,
		$_COOKIE,
		$_POST,
		$_GET
	);
	if (isset($_SESSION)) {
		array_unshift($superglobals, $_SESSION);
	}
	foreach ($superglobals as $superglobal) {
		extract($superglobal, EXTR_SKIP);
	}
}

if (!function_exists('fbegin')) {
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
}

function rw_request($key)
{
	if (isset($_POST[$key]) && $_POST[$key] !== '') return $_POST[$key];
	if (isset($_GET[$key])) return $_GET[$key];
	return '';
}

function rw_setup_value($name, $connection)
{
	if (function_exists('getSmodulevalue'))
		return getSmodulevalue($name, 'string', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$result = mysqli_query($connection, "select " . $name . " from setup");
	$row = $result ? mysqli_fetch_row($result) : null;
	return $row ? $row[0] : '';
}

function rw_company_value($name, $connection)
{
	if (function_exists('getCompanyConditionsvalue'))
		return getCompanyConditionsvalue($name, $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	return 0;
}

if ($config['log_file'] == 1) {
	$connection_history = mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
	mysqli_select_db($connection_history, $config['dbName_history']) or die("Could not find DB");
}

$base1 = rw_setup_value('base1', $connection);
$base2 = rw_setup_value('base2', $connection);

$Module_ReferenceByBelongsToGroup = rw_company_value('Module_ReferenceByBelongsToGroup', $connection);
$Module_ReferenceByProject        = rw_company_value('Module_ReferenceByProject', $connection);
$Module_ReferenceByCostcenter     = rw_company_value('Module_ReferenceByCostcenter', $connection);

$Sequence_ByCostcent = getCompanyConditionsvalue('Sequence_ByCostcent', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
$Sequence_ByProject  = getCompanyConditionsvalue('Sequence_ByProject', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);

//Read From Module Table
$querymodule = " Select ifNull(Module_DoubleUnit,0) As Module_DoubleUnit, ifNull(Module_Unit1Method,0) As Module_Unit1Method From Module ";
$resultmodule = mysqli_query($connection, $querymodule) or die(mysqli_error($connection));
while ($rowmodule = mysqli_fetch_array($resultmodule)) {
	extract($rowmodule);
}

//User Access
$query_login = "select ifnull(access_belongstogrp,0) as FI_BelongsToGrp
			from " . $_SESSION['dbLabel'] . ".access
			where access_code='" . $_SESSION['useraccount'] . "' and access_id='" . $_SESSION['accessid'] . "' ";
$resultlogin = mysqli_query($connection, $query_login) or die(mysqli_error($connection));
while ($rows = mysqli_fetch_array($resultlogin)) {
	extract($rows);
}

$getaccessform_id = "Select menutitle_id from " . $_SESSION['dbLabel'] . ".accessforms where upper(accessform_name)=upper('Reworker') and upper(accessform_defaulttype)='DEFAULT'";
$resultaccessform_id = mysqli_query($connection, $getaccessform_id) or die(mysqli_error($connection));
$rowaccessform_id = mysqli_fetch_array($resultaccessform_id);
$menutitle_id = $rowaccessform_id['menutitle_id'];

$getaccesscycle_id = "Select accesscycle_id from " . $_SESSION['dbLabel'] . ".accesscycle where menutitle_id = " . (int)$menutitle_id . " and upper(concat(accessschema_name, '_', diryear)) = upper('" . $_SESSION['dbName'] . "')";
$resultaccesscycle_id = mysqli_query($connection, $getaccesscycle_id) or die(mysqli_error($connection));
$rowaccesscycle_id = mysqli_fetch_array($resultaccesscycle_id);
$accesscycle_id = $rowaccesscycle_id['accesscycle_id'];

$mode       = rw_request('mode');
$mainmode   = rw_request('mainmode');
$actionmode = rw_request('actionmode');
$type       = rw_request('type');
if (!in_array($type, array('RW', 'NRU', 'PKW'))) $type = '';

// Ids are numeric; an empty value stays empty so "new record" checks keep working
$txtRWId = rw_request('txtRWId');
$txtRWId = ($txtRWId === '') ? '' : (string)(int)$txtRWId;
$RWDtId  = rw_request('RWDtId');
$RWDtId  = ($RWDtId === '') ? '' : (string)(int)$RWDtId;
$txtSMId = rw_request('txtSMId');
$txtSMId = ($txtSMId === '') ? '' : (string)(int)$txtSMId;

$selectedid = implode(',', array_filter(array_map('intval', explode(',', (string)rw_request('selectedid')))));
if ($selectedid == '') $selectedid = '0';

$txtDate = preg_replace('/[^0-9\/ :\-]/', '', (string)rw_request('txtDate'));
$vshipingStat = (int)rw_request('vshipingStat');

// Free text used inside SQL: the raw copies are for GetSQLValueString (which escapes), the others are already escaped
$txtItemCodeRaw = trim(strtoupper(rw_request('txtItemCode')));
$txtShiftRaw    = rw_request('txtShift');
$txtItemCode    = mysqli_real_escape_string($connection, $txtItemCodeRaw);
$txtShift       = mysqli_real_escape_string($connection, $txtShiftRaw);
$ItemFG         = mysqli_real_escape_string($connection, rw_request('ItemFG'));
$shift          = mysqli_real_escape_string($connection, rw_request('shift'));
$machine        = mysqli_real_escape_string($connection, rw_request('machine'));
$txtProductCode = mysqli_real_escape_string($connection, rw_request('txtProductCode'));

// Grid value: empty = NULL, otherwise it has to be numeric
$value = str_replace(',', '', trim((string)rw_request('value')));
$valueInvalid = 0;
if ($value === '') {
	$value = 'NULL';
} else if (!is_numeric($value)) {
	$value = 'NULL';
	$valueInvalid = 1;
}

$message      = '';
$ErrorExists  = 0;
$SRWId        = '';
$WarningMsg   = '';
$SaveAllow    = 0;
$EditAllow    = 0;
$ExceedLockPeriod = 0;

if ($mode == 'loadData') {
	$InsertAllow = 1;
	if ($txtRWId == "" && $ErrorExists == 0) {

		fbegin($connection);
		$txtRWId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworker_Id', '', $connection);
		fcommit($connection);
          $getitemcode = "Select Distinct ItemCode from scmixer where scmixer_id = $txtSMId";
		   $resgetcode = mysqli_query($connection, $getitemcode);
		   $rowitemcode = mysqli_fetch_array($resgetcode);
		   $txtItemCode = $rowitemcode[0];

		$query = " INSERT INTO temp_Reworker (Reworker_Id, Reworker_Reference, Reworker_Date,Reworker_Type,Reworker_ItemCode,Reworker_Shift) " . //,Scmixer_Id
			" VALUES ( " . $txtRWId . ", Null, '" . insertMySQLDate($txtDate) . "','$type','$txtItemCode','$txtShift')";
		$result = mysqli_query($connection, $query);

		$message  = mysqli_error($connection);

		if ($result) {

			$SRWId = $txtRWId;
			fcommit($connection);
		} else {
			$txtRWId = "";
			$SRWId = "";
			$message  = mysqli_error($connection);
			$ErrorExists = 1;
			$InsertAllow = 0;
			frollback($connection);
		}
	}

	if ($txtRWId != "" && $ErrorExists == 0) {

		if ($InsertAllow == 1) {

			$queryMachines  = "select Routing_code as Machine_Code, Routing_name from routing where ifNull(Routing_Active,0)=1";
			$resultMachines = mysqli_query($connection, $queryMachines) or die(mysqli_error($connection));
			while ($rowsMachines   = mysqli_fetch_array($resultMachines)) {
				extract($rowsMachines);

				fbegin($connection);
				$txtRWDtId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworkerdt_Id', '', $connection);
				fcommit($connection);

				fbegin($connection);
				$query = " INSERT INTO temp_Reworkerdt  (Reworkerdt_Id, Reworker_Id, ItemCode, Reworker_Shift, Machine, Reworker_Value,relateddt_ScmixerId  ) " .
					" VALUES ( " . $txtRWDtId . ", " . $txtRWId . ", '" . trim(strtoupper($txtItemCode)) . "', '" . $txtShift . "','" . $Machine_Code . "',NULL," . GetSQLValueString($txtSMId, 'int', $connection) . " ) ";

				$result = mysqli_query($connection, $query);

				if ($result) {
					$SRWId = $txtRWId;

					fcommit($connection);
				} else {
					$txtRWDtId = "";
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} // End Case Insert In Detail Tables
		}
	}
}

if ($mode == 'loadDataall') {
	$InsertAllow = 1;
	if ($txtRWId == "" && $ErrorExists == 0) {

		fbegin($connection);
		$txtRWId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworker_Id', '', $connection);
		fcommit($connection);
 $getitemcode = "Select Distinct ItemCode from scmixer where scmixer_id in ($selectedid)";
		   $resgetcode = mysqli_query($connection, $getitemcode);
		   $rowitemcode = mysqli_fetch_array($resgetcode);
		   $txtItemCode = $rowitemcode[0];

		$query = " INSERT INTO temp_Reworker (Reworker_Id, Reworker_Reference, Reworker_Date,Reworker_Type,Reworker_ItemCode,Reworker_Shift) " . //,Scmixer_Id
			" VALUES ( " . $txtRWId . ", Null, '" . insertMySQLDate($txtDate) . "','$type','$txtItemCode','$txtShift')";
		$result = mysqli_query($connection, $query);

		$message  = mysqli_error($connection);

		if ($result) {

			$SRWId = $txtRWId;
			fcommit($connection);
		} else {
			$txtRWId = "";
			$SRWId = "";
			$message  = mysqli_error($connection);
			$ErrorExists = 1;
			$InsertAllow = 0;
			frollback($connection);
		}
	}

	if ($txtRWId != "" && $ErrorExists == 0) {

		if ($InsertAllow == 1) {

                $selectedids = explode(",", $selectedid);
			$queryMachines  = "select Routing_code as Machine_Code, Routing_name from routing where ifNull(Routing_Active,0)=1";
			$resultMachines = mysqli_query($connection, $queryMachines) or die(mysqli_error($connection));
			while ($rowsMachines   = mysqli_fetch_array($resultMachines)) {
				extract($rowsMachines);
				foreach($selectedids as $txtSMId ){

				fbegin($connection);
				$txtRWDtId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworkerdt_Id', '', $connection);
				fcommit($connection);

				fbegin($connection);
				$query = " INSERT INTO temp_Reworkerdt  (Reworkerdt_Id, Reworker_Id, ItemCode, Reworker_Shift, Machine, Reworker_Value,relateddt_ScmixerId  ) " .
					" VALUES ( " . $txtRWDtId . ", " . $txtRWId . ", '" . trim(strtoupper($txtItemCode)) . "', '" . $txtShift . "','" . $Machine_Code . "',NULL," . GetSQLValueString($txtSMId, 'int', $connection) . " ) ";

				$result = mysqli_query($connection, $query);

				if ($result) {
					$SRWId = $txtRWId;

					fcommit($connection);
				} else {
					$txtRWDtId = "";
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} // End Case Insert In Detail Tables
		}
		}
	}
	header("Location: ./Form_LoadScheduleMixedDetails.php?PMode=1&GeneratedId=" . $txtRWId . "&message=" . $message  . "&option=4");

		exit;
}

if ($mode == 'loadData2') {
	$InsertAllow = 1;
	if ($txtRWId == "" && $ErrorExists == 0) {

		fbegin($connection);
		$txtRWId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworker_Id', '', $connection);
		fcommit($connection);

		$query = " INSERT INTO temp_Reworker (Reworker_Id, Reworker_Reference, Reworker_Date,Reworker_Type,Reworker_ItemCode,Reworker_Shift,related_ScmixerId) " . //,Scmixer_Id
			" VALUES ( " . $txtRWId . ", Null, '" . insertMySQLDate($txtDate) . "','$type','$txtItemCode','$txtShift'," . GetSQLValueString($txtSMId, 'int', $connection) . ")";
		$result = mysqli_query($connection, $query);

		$message  = mysqli_error($connection);

		if ($result) {

			$SRWId = $txtRWId;
			fcommit($connection);
		} else {
			$txtRWId = "";
			$SRWId = "";
			$message  = mysqli_error($connection);
			$ErrorExists = 1;
			$InsertAllow = 0;
			frollback($connection);
		}
	}

	if ($txtRWId != "" && $ErrorExists == 0) {

		if ($InsertAllow == 1) {

			$queryMachines  = "select Routing_code as Machine_Code, Routing_name from routing where ifNull(Routing_Active,0)=1 and Routing_code='PackingMC' ";
			$resultMachines = mysqli_query($connection, $queryMachines) or die(mysqli_error($connection));
			while ($rowsMachines   = mysqli_fetch_array($resultMachines)) {
				extract($rowsMachines);
			}

			$querydt  = " select Productiondt.Item_Code ".
						" from Production ".
						" left join Productiondt on Productiondt.Production_id=Production.Production_id ".
						" Where production.Item_Code='" . $txtItemCode . "' and Production.Related_ScmixerId=" . GetSQLValueString($txtSMId, 'int', $connection) . " ".
						" group by Productiondt.Item_Code";
						
						
						
			$resultdt = mysqli_query($connection, $querydt) or die(mysqli_error($connection));
			while ($rowsdt   = mysqli_fetch_array($resultdt)) {

				fbegin($connection);
				$txtRWDtId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworkerdt_Id', '', $connection);
				fcommit($connection);

				fbegin($connection);
				$query = " INSERT INTO temp_Reworkerdt  (Reworkerdt_Id, Reworker_Id, ItemCode, Reworker_Shift, Machine, Reworker_Value ) " .
					" VALUES ( " . $txtRWDtId . ", " . $txtRWId . ", '" . trim(strtoupper($rowsdt[0])) . "', '" . $txtShift . "','" . $Machine_Code . "',NULL ) ";

				$result = mysqli_query($connection, $query);

				if ($result) {
					$SRWId = $txtRWId;

					fcommit($connection);
				} else {
					$txtRWDtId = "";
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} // End Case Insert In Detail Tables
		}
	}
}

if ($mode == 'loadNewData') {
	$InsertAllow = 1;

	$query = " update temp_Reworker SET " .
			" Reworker_Date = '" . insertMySQLDate($txtDate) . "', " .
			" related_ScmixerId = " . GetSQLValueString($txtSMId, 'int', $connection) . ", " .
			" Reworker_ItemCode = " . GetSQLValueString($txtItemCodeRaw, 'text') . ", " .
			" Reworker_Shift = " . GetSQLValueString($txtShiftRaw, 'text') . " " .
			" Where Reworker_Id = $txtRWId ";
	$result = mysqli_query($connection, $query);

	$message  = mysqli_error($connection);

		if ($result) {

			$SRWId = $txtRWId;
			fcommit($connection);
		} else {
			$txtRWId = "";
			$SRWId = "";
			$message  = mysqli_error($connection);
			$ErrorExists = 1;
			$InsertAllow = 0;
			frollback($connection);
		}
	

	if ($txtRWId != "" && $ErrorExists == 0) {

		if ($InsertAllow == 1) {

			$delete="delete from temp_Reworkerdt where Reworker_Id='$txtRWId';";
			$result=mysqli_query($connection, $delete) or die(mysqli_error($connection));
			$queryMachines  = "select Routing_code as Machine_Code, Routing_name from routing where ifNull(Routing_Active,0)=1";
			$resultMachines = mysqli_query($connection, $queryMachines) or die(mysqli_error($connection));
			while ($rowsMachines   = mysqli_fetch_array($resultMachines)) {
				extract($rowsMachines);

				fbegin($connection);
				$txtRWDtId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworkerdt_Id', '', $connection);
				fcommit($connection);

				fbegin($connection);
				$query = " INSERT INTO temp_Reworkerdt  (Reworkerdt_Id, Reworker_Id, ItemCode, Reworker_Shift, Machine, Reworker_Value ) " .
					" VALUES ( " . $txtRWDtId . ", " . $txtRWId . ", '" . trim(strtoupper($txtItemCode)) . "', '" . $txtShift . "','" . $Machine_Code . "',NULL ) ";

				$result = mysqli_query($connection, $query);

				if ($result) {
					$SRWId = $txtRWId;

					fcommit($connection);
				} else {
					$txtRWDtId = "";
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} // End Case Insert In Detail Tables
		}
	}
}

if ($mode == 'loadNewData2') {
	$InsertAllow = 1;

		$query = " update temp_Reworker SET " .
			" Reworker_Date = '" . insertMySQLDate($txtDate) . "', " .
			" related_ScmixerId = " . GetSQLValueString($txtSMId, 'int', $connection) . ", " .
			" Reworker_ItemCode = " . GetSQLValueString($txtItemCodeRaw, 'text') . ", " .
			" Reworker_Shift = " . GetSQLValueString($txtShiftRaw, 'text') . " " .
			" Where Reworker_Id = $txtRWId ";
		$result = mysqli_query($connection, $query);

		$message  = mysqli_error($connection);

		if ($result) {

			$SRWId = $txtRWId;
			fcommit($connection);
		} else {
			$txtRWId = "";
			$SRWId = "";
			$message  = mysqli_error($connection);
			$ErrorExists = 1;
			$InsertAllow = 0;
			frollback($connection);
		}
	

	if ($txtRWId != "" && $ErrorExists == 0) {

		if ($InsertAllow == 1) {

			$delete="delete from temp_Reworkerdt where Reworker_Id='$txtRWId';";
			$result=mysqli_query($connection, $delete) or die(mysqli_error($connection));
			$queryMachines  = "select Routing_code as Machine_Code, Routing_name from routing where ifNull(Routing_Active,0)=1 and Routing_code='PackingMC' ";
			$resultMachines = mysqli_query($connection, $queryMachines) or die(mysqli_error($connection));
			while ($rowsMachines   = mysqli_fetch_array($resultMachines)) {
				extract($rowsMachines);
			}

			$querydt  = " select Productiondt.Item_Code ".
						" from Production ".
						" left join Productiondt on Productiondt.Production_id=Production.Production_id ".
						" Where production.Item_Code='" . $txtItemCode . "' and Production.Related_ScmixerId=" . GetSQLValueString($txtSMId, 'int', $connection) . " ".
						" group by Productiondt.Item_Code";
						
						
			$resultdt = mysqli_query($connection, $querydt) or die(mysqli_error($connection));
			while ($rowsdt   = mysqli_fetch_array($resultdt)) {

				fbegin($connection);
				$txtRWDtId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworkerdt_Id', '', $connection);
				fcommit($connection);

				fbegin($connection);
				$query = " INSERT INTO temp_Reworkerdt  (Reworkerdt_Id, Reworker_Id, ItemCode, Reworker_Shift, Machine, Reworker_Value ) " .
					" VALUES ( " . $txtRWDtId . ", " . $txtRWId . ", '" . trim(strtoupper($rowsdt[0])) . "', '" . $txtShift . "','" . $Machine_Code . "',NULL ) ";

				$result = mysqli_query($connection, $query);

				if ($result) {
					$SRWId = $txtRWId;

					fcommit($connection);
				} else {
					$txtRWDtId = "";
					$ErrorExists = 1;
					$message  = mysqli_error($connection);
					frollback($connection);
				}
			} // End Case Insert In Detail Tables
		}
	}
}

if ($mode == "submitrecord"  || $mode == "submitrecord-ajax") {

	$ErrorExists = $valueInvalid;
	$InsertAllow = 1;
	if ($valueInvalid == 1) $message = 'Value should be a NUMERIC value.';

	if ($txtRWId == "" && $ErrorExists == 0) {

		fbegin($connection);
		$txtRWId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworker_Id', '', $connection);
		fcommit($connection);

		$query = " INSERT INTO temp_Reworker (Reworker_Id, Reworker_Reference, Reworker_Date,Reworker_Type,related_scmixerid) " .
			" VALUES ( " . $txtRWId . ", Null, '" . insertMySQLDate($txtDate) . "','$type'," . GetSQLValueString($txtSMId, 'int', $connection) . ")";
		$result = mysqli_query($connection, $query);

		$message  = mysqli_error($connection);

		if ($result) {

			$SRWId = $txtRWId;
			fcommit($connection);
		} else {
			$txtRWId = "";
			$SRWId = "";
			$ErrorExists = 1;
			$message  = mysqli_error($connection);
			frollback($connection);
		}
	}

	if ($value == '') {
		$value = 'NULL';
	}
	if ($txtRWId != "" && $RWDtId == ""  && $ErrorExists == 0) {

		if ($InsertAllow == 1) {

           $getjobcardid = "Select Distinct relateddt_ScmixerId from temp_Reworkerdt where Reworker_Id = $txtRWId";
			$sub_result = selectData($connection, $getjobcardid);
			$jobcardid = $sub_result[0];
			if($jobcardid =='') $jobcardid="NULL";

			fbegin($connection);
			$txtRWDtId = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Reworkerdt_Id', '', $connection);
			fcommit($connection);

			fbegin($connection);
			$query = " INSERT INTO temp_Reworkerdt  (Reworkerdt_Id, Reworker_Id, ItemCode, Reworker_Shift, Machine, Reworker_Value,productcode,relateddt_ScmixerId ) " .
				" VALUES ( " . $txtRWDtId . ", " . $txtRWId . ", '" . trim(strtoupper($txtItemCode)) . "', '" . $shift . "','" . $machine . "',$value,
				'" . trim(strtoupper($txtProductCode)) . "', $jobcardid ) ";

			$result = mysqli_query($connection, $query);

			if ($result) {
				$SRWId = $txtRWId;

				fcommit($connection);
			} else {
				$txtRWDtId = "";
				$ErrorExists = 1;
				$message  = mysqli_error($connection);
				frollback($connection);
			}
		} // End Case Insert In Detail Tables

	}
}

else if ($mode == "editdt" || $mode == "editdt-ajax") {

	$ErrorExists = $valueInvalid;
	if ($valueInvalid == 1) $message = 'Value should be a NUMERIC value.';

	if ($txtItemCode != '') {
		$sub_query = " Select Count(Item_Code) From Items " .
			" Where Item_Code = '" . trim(strtoupper($txtItemCode)) . "' and ifnull(item_active,0) = 1";
		$sub_result = selectData($connection, $sub_query);
		if ($sub_result[0] == 0) {
			$ErrorExists = 1;
			$message = 'Insert not allowed. Please check for Item Code.';
		}
	}

	if ($txtRWId != "" && $RWDtId != "" && $ErrorExists == 0) {
		if ($value == '') {
			$value = 'NULL';
		}
		fbegin($connection);

		$query = " update temp_Reworkerdt SET " .
			" Reworker_Value = $value, Reworker_Shift = '" . $shift . "', ";
		$query = $query . " Machine='" . $machine . "', itemcode = '" . str_replace('\\', '\\\\', trim(strtoupper($txtItemCode))) . "',
		 				productcode='" . str_replace('\\', '\\\\', trim(strtoupper($txtProductCode))) . "'";

		$query = $query . " Where Reworkerdt_Id  = " . $RWDtId;
		// echo$query;exit;
		$result = mysqli_query($connection, $query);
		if ($result) {
			$SRWId = $txtRWId;
			fcommit($connection);
		} else {
			$message  = mysqli_error($connection);
			frollback($connection);
		}
	}
}

else if ($mode == "deletedt") {

	$DeleteAllow = 0;
	$ErrorExists = 0;
	$message  = '';

	if ($DeleteAllow == 0) {
		fbegin($connection);
		$query = " DELETE from temp_Reworkerdt  " .
			" Where Reworkerdt_Id  = " . $RWDtId;

		if (!updateData($connection, $query, true)) {
			$message  = mysqli_error($connection);
			$ErrorExists = 1;
			frollback($connection);
		} else {
			fcommit($connection);
		}
	} // End If No Constraints Found On Delete

	$SRWId = $txtRWId;
}

else if ($mode == "" && $mainmode == "delete" && $txtRWId != '') {

	$DeleteAllow = 1;
	$message  = '';

	$MainCompanyName = explode('_', $_SESSION['dbName']);

	$sub_query = " Select ifNull(AllowLockedPeriod,0) As AllowLockedPeriod, LockedPeriod As LockedPeriodDate, LockedPeriodDays As LockedPeriodDays " .
		" From " . $_SESSION['dbLabel'] . ".ListUserDir  " .
		" Where Usercode='" . $_SESSION['useraccount'] . "' " .
		" And Upper(CompanyName) = Upper('" . $MainCompanyName[0] . "') " .
		" And Upper(Diryear) = Upper('" . $MainCompanyName[1] . "') ";

	$sub_result = mysqli_query($connection, $sub_query) or die(mysqli_error($connection));
	$rowsperiod = mysqli_num_rows($sub_result);

	while ($sub_rows = mysqli_fetch_array($sub_result)) {
		extract($sub_rows);
	}
	if ($rowsperiod > 0 && $AllowLockedPeriod == 1) {
		$query = "SELECT date_format(Reworker_Date,'%d/%m/%Y') FROM Reworker Where Reworker_Id = " . $txtRWId;
		$result = selectData($connection, $query);
		$txtDate  = $result[0];

		if (!(empty($LockedPeriodDate)) && $LockedPeriodDate != '' && date('Y-m-d', strtotime(insertMySQLDate($txtDate))) <= date('Y-m-d', strtotime($LockedPeriodDate))) $DeleteAllow = 0;
		if ($LockedPeriodDays != '' && dateDiff(insertMySQLDate(displayToday()), insertMySQLDate($txtDate)) > $LockedPeriodDays) $DeleteAllow = 0;
		if ($DeleteAllow == 0) $message  = 'Delete not allowed, Exceed Lock Period.';
	}

	if ($DeleteAllow == 1) {
		$query="Delete from adjustmentdt where adjustment_id in (Select ifnull(related_adjustmentIdIN,0) from Reworker  Where Reworker_Id = " . $txtRWId.")";
updateData($connection, $query, true);
$query="Delete from adjustmentdt where adjustment_id in (Select ifnull(related_adjustmentIdOUT,0)  from Reworker  Where Reworker_Id = " . $txtRWId.")";
updateData($connection, $query, true);

$query="Delete from adjustment where adjustment_id in (Select ifnull(related_adjustmentIdIN,0)  from Reworker  Where Reworker_Id = " . $txtRWId.")";
updateData($connection, $query, true);
$query="Delete from adjustment where adjustment_id in (Select ifnull(related_adjustmentIdOUT,0)  from Reworker  Where Reworker_Id = " . $txtRWId.")";
updateData($connection, $query, true);

		$query = " DELETE FROM Reworkerdt  " .
			" Where Reworker_Id = " . $txtRWId;

		if (updateData($connection, $query, true)) {

			$query = " DELETE FROM Reworker " .
				" Where Reworker_Id = " . $txtRWId;

			if (!updateData($connection, $query, true))
				$message  = mysqli_error($connection);
		} else
			$message  = mysqli_error($connection);
	}
}

else if (($mode == "cancel" || $mainmode == "deletepending") && $txtRWId != '') {

		$query="Delete from temp_adjustmentdt where adjustment_id in (Select ifnull(related_adjustmentIdIN,0) from temp_Reworker  Where Reworker_Id = " . $txtRWId.")";
updateData($connection, $query, true);
$query="Delete from temp_adjustmentdt where adjustment_id in (Select ifnull(related_adjustmentIdOUT,0)  from temp_Reworker  Where Reworker_Id = " . $txtRWId.")";
updateData($connection, $query, true);

$query="Delete from temp_adjustment where adjustment_id in (Select ifnull(related_adjustmentIdIN,0)  from temp_Reworker  Where Reworker_Id = " . $txtRWId.")";
updateData($connection, $query, true);
$query="Delete from temp_adjustment where adjustment_id in (Select ifnull(related_adjustmentIdOUT,0)  from temp_Reworker  Where Reworker_Id = " . $txtRWId.")";
updateData($connection, $query, true);

	$query = " DELETE from temp_Reworkerdt  " .
		" Where Reworker_Id = " . $txtRWId;
	if (updateData($connection, $query, true)) {
		$query = " DELETE from temp_Reworker " .
			" Where Reworker_Id = " . $txtRWId;

		if (!updateData($connection, $query, true))
			$message  = mysqli_error($connection);
	} else
		$message  = mysqli_error($connection);
}

else if ($mainmode == "search" && $txtRWId != '') {

	$EditAllow   = 1;
	$ErrorExists = 0;
	$message  = '';

	if ($EditAllow == 1) {

		$query11 = " INSERT INTO temp_Reworker (Reworker_Id, Reworker_Reference, Reworker_Date,Reworker_Type,Reworker_ItemCode,Reworker_Shift,related_adjustmentIdIN,related_adjustmentIdOUT,related_ScmixerId,reworker_confirmed,reworker_confirmedBy ) " .
			" SELECT Reworker_Id, Reworker_Reference, Reworker_Date,Reworker_Type,Reworker_ItemCode,Reworker_Shift,related_adjustmentIdIN,related_adjustmentIdOUT,related_ScmixerId,reworker_confirmed,reworker_confirmedBy " .
			" FROM Reworker " .
			" WHERE Reworker_Id = " . $txtRWId;
		if (!updateData($connection, $query11, true)) {
			$ErrorExists = 1;
			$message  = mysqli_error($connection);
		}

		if ($ErrorExists == 0) {

			$query2 = " INSERT INTO temp_Reworkerdt  (Reworkerdt_Id, Reworker_Id, ItemCode, Reworker_Shift, Machine, Reworker_Value,productcode,relateddt_ScmixerId )" .
				" Select Reworkerdt_Id, Reworker_Id, ItemCode, Reworker_Shift, Machine, Reworker_Value,productcode,relateddt_ScmixerId " .
				" FROM Reworkerdt " .
				" WHERE Reworker_Id = " . $txtRWId;
			if (!updateData($connection, $query2, true))
				$message  = mysqli_error($connection);

			$queryAdj  = "select related_adjustmentIdIN,related_adjustmentIdOUT from Reworker where Reworker_id='$txtRWId'";
			$resultAdj = mysqli_query($connection, $queryAdj);
			$rowsAdj   = mysqli_fetch_array($resultAdj);
			$related_adjustmentIdIN  = $rowsAdj[0];
			$related_adjustmentIdOUT = $rowsAdj[1];

			$query = " INSERT INTO temp_adjustment (Adjustment_ID, Adjustment_Reference, Adjustment_Date, Adjustment_Remak, Currency_Code, Project_Code, Costcent_code, " .
				" Adjustment_RequestBy, Adjustment_Type, Adjustment_EntryType, Adjustment_isInvoice, InvDebitAccount, InvCreditAccount, Adjustment_Amount, " .
				" Adjustment_AmountBase1, Adjustment_AmountBase2, Journal_Id, Adjustment_BelongsToGroup, Adjustment_Posted, Entry_Type, Adjustment_confirm, Confirmed_user, " .
				" client_code, adj_division, chk_loadToChanging, PrePM_id, adjustment_manualNo,Truck_no, form_type, related_stockInId, User_Account, Logged_Code ) " .
				" SELECT Adjustment_ID, Adjustment_Reference, Adjustment_Date, Adjustment_Remak, Currency_Code, Project_Code, Costcent_code, Adjustment_RequestBy, " .
				" Adjustment_Type, Adjustment_EntryType, Adjustment_isInvoice, InvDebitAccount, InvCreditAccount, Adjustment_Amount, Adjustment_AmountBase1, " .
				" Adjustment_AmountBase2, Journal_Id, Adjustment_BelongsToGroup, Adjustment_Posted, Entry_Type, Adjustment_confirm, Confirmed_user, client_code, adj_division, chk_loadToChanging, PrePM_id, " .
				" adjustment_manualNo,Truck_no, form_type, related_stockInId, User_Account, '" . $_SESSION['useraccount'] . "' " .
				" FROM Adjustment " .
				" WHERE Adjustment_id IN ( '" . $related_adjustmentIdIN . "' ,'" . $related_adjustmentIdOUT . "')";
			if (!updateData($connection, $query, true)) {
				$ErrorExists = 1;
				$message  = mysqli_error($connection);
			}

			if ($ErrorExists == 0) {
				$query = " INSERT INTO Temp_AdjustmentDivisions (AdjustmentDivisions_Id, Adjustment_Id, Divisions_Id ) " .
					" SELECT AdjustmentDivisions_Id, Adjustment_Id, Divisions_Id " .
					" FROM AdjustmentDivisions " .
					" WHERE Adjustment_id IN ( " . $related_adjustmentIdIN . " ," . $related_adjustmentIdOUT . ")";

				if (!updateData($connection, $query, true))
					$message  = mysqli_error($connection);

				$query = " INSERT INTO temp_adjustmentdt (AdjustmentDt_ID, Adjustment_ID, Currency_Code, Adjustment_Date, Project_Code, CostCent_Code, Warehouse_Code, " .
					" Item_code, Item_CodePacked, Item_qtyPacked, AdjustmentDt_Quantity, AdjustmentDt_Price, AdjustmentDt_PriceBase1, AdjustmentDt_PriceBase2, " .
					" AdjustmentDt_ExistingQty, AdjustmentDt_PhysicalQty, Journal_Type, AdjustmentDt_DirectStkDbt, AdjustmentDt_DirectStkCrd, AdjustmentDt_DirectStkCur, " .
					" AdjustmentDt_Posted, Item_UnitCoef, Item_Unit2Qty, AdjustmentDt_ExpireDate, AdjustmentDt_BatchNo, Logged_Code , adjustmentdt_heatno, InvDEBITaccount) " .
					" SELECT AdjustmentDt_ID, Adjustment_ID, Currency_Code, Adjustment_Date, Project_Code, CostCent_Code, Warehouse_Code, " .
					" Item_code, Item_CodePacked, Item_qtyPacked, AdjustmentDt_Quantity, AdjustmentDt_Price, AdjustmentDt_PriceBase1, AdjustmentDt_PriceBase2, " .
					" AdjustmentDt_ExistingQty, AdjustmentDt_PhysicalQty, Journal_Type, AdjustmentDt_DirectStkDbt, AdjustmentDt_DirectStkCrd, AdjustmentDt_DirectStkCur, " .
					" AdjustmentDt_Posted, Item_UnitCoef, Item_Unit2Qty, AdjustmentDt_ExpireDate, AdjustmentDt_BatchNo, '" . $_SESSION['useraccount'] . "', adjustmentdt_heatno, InvDEBITaccount  " .
					" FROM AdjustmentDt " .
					" WHERE Adjustment_id IN ( '" . $related_adjustmentIdIN . "' ,'" . $related_adjustmentIdOUT . "')";

				if (!updateData($connection, $query, true))
					$message  = mysqli_error($connection);

				$query = " INSERT INTO Temp_AdjustmentDtDivisions (AdjustmentDtDivisions_Id, AdjustmentDt_Id, Divisions_Id ) " .
					" SELECT AdjustmentDtDivisions_Id, AdjustmentDtDivisions.AdjustmentDt_Id, Divisions_Id " .
					" FROM AdjustmentDtDivisions " .
					" Inner Join AdjustmentDt on AdjustmentDtDivisions.AdjustmentDt_ID = AdjustmentDt.AdjustmentDt_ID " .
					" WHERE  AdjustmentDt.Adjustment_id IN ( '" . $related_adjustmentIdIN . "' ,'" . $related_adjustmentIdOUT . "')";

				if (!updateData($connection, $query, true))
					$message  = mysqli_error($connection);

				$query = " INSERT INTO temp_purchasesserialno (Serial_ID, Journal_Type, PurchaseDt_ID, AdjustmentDt_ID, Item_Code, SerialNo_Code, SerialNo_Used, RelatedSerial_Id, SerialNo_Quantity, SerialNo_QuantitySold, Warehouse_code, Item_ExpireDate, Item_BatchNo, Logged_Code ) " .
					" SELECT Serial_ID, Purchasesserialno.Journal_Type, Purchasesserialno.PurchaseDt_ID, Purchasesserialno.AdjustmentDt_ID, Purchasesserialno.Item_Code, SerialNo_Code, SerialNo_Used, RelatedSerial_Id, SerialNo_Quantity, " .
					" SerialNo_QuantitySold, Purchasesserialno.Warehouse_code, Item_ExpireDate, Item_BatchNo, '" . $_SESSION['useraccount'] . "' " .
					" FROM Purchasesserialno " .
					" Inner Join Temp_AdjustmentDt on Purchasesserialno.PurchaseDt_ID = Temp_AdjustmentDt.AdjustmentDt_ID " .
					" WHERE  AdjustmentDt.Adjustment_id IN ( '" . $related_adjustmentIdIN . "' ,'" . $related_adjustmentIdOUT . "')";
				" AND Purchasesserialno.Journal_Type = Temp_AdjustmentDt.Journal_Type ";

				if (!updateData($connection, $query, true))
					$message  = mysqli_error($connection);
			}
		}
	}
}

else if ($mode == "post" && $txtRWId != '') {

	$AllowLockedPeriod = getConditionsvalue('AllowLockedPeriod', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$LockedPeriodDate = getConditionsvalue('LockedPeriod', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$LockedPeriodDays = getConditionsvalue('LockedPeriodDays', $_SESSION['accessid'], $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$rowsperiod = 1;

	$ExceedLockPeriod = 0;
	if ($rowsperiod > 0 && $AllowLockedPeriod == 1) {
		if (!(empty($LockedPeriodDate)) && $LockedPeriodDate != '' && insertMySQLDate($txtDate) < $LockedPeriodDate) $ExceedLockPeriod = 1;
		if ($LockedPeriodDays != '' && dateDiff(insertMySQLDate(displayToday()), insertMySQLDate($txtDate)) > $LockedPeriodDays) $ExceedLockPeriod = 1;
	}
	$SaveAllow = 1;
	if ($SaveAllow == 1 && $ErrorExists == 0 && $ExceedLockPeriod == 0) {
		$query = " update temp_Reworker SET " .
			" Reworker_Date = '" . insertMySQLDate($txtDate) . "', " .
			" related_ScmixerId = " . GetSQLValueString($txtSMId, 'int', $connection) . ", " .
			" Reworker_ItemCode = " . GetSQLValueString($txtItemCodeRaw, 'text') . ", " .
			" Reworker_Shift = " . GetSQLValueString($txtShiftRaw, 'text') . " " .
			" Where Reworker_Id = $txtRWId ";

		$result = mysqli_query($connection, $query);

		if ($result) {

			if ($mainmode == 'insert') $SMode = 'I';
			if ($mainmode == 'edit') $SMode = 'U';

			$vOldProjCode  	= '';

			$query = "Select Count(*) from temp_Reworker Where Reworker_Id = '" . $txtRWId . "'";
			$result = selectData($connection, $query);
			$ExistInTemp = $result[0];
			if ($ExistInTemp == 1) {
				fbegin($connection);

				$querycopy = "SELECT CopyData_TempReworker ('" . $SMode . "', " . $txtRWId . ", '" . $_SESSION['useraccount'] . "') FROM Dual ";
				$resultcopy = selectData($connection, $querycopy);
				$resultcopyy = $resultcopy[0];
				if ($resultcopyy != 0) {
					fcommit($connection);

					$query   = " SELECT Reworker_Reference,Reworker_Type FROM Reworker Where Reworker_Id = $txtRWId ";
					$result  = selectData($connection, $query);
					$vRURef = $result[0];
					$Reworker_Type = $result[1];

					$existCode = 0;

					if ($vRURef == '' || ($vOldProjCode != $txtProjectCode && $Module_ReferenceByProject == 1 && $existCode == 0)) {

						if ($Module_ReferenceByProject == 1) $vProjCostCent = $vProjectCode;
						else $vProjCostCent = '';

						fbegin($connection);
						$vRURef = get_nextsequence_belongsToGroup("'" . insertMySQLDate($txtDate) . "'", 'CashType_Reference', $FI_BelongsToGrp, $connection, '', $Reworker_Type, '', '', $accesscycle_id);
						fcommit($connection);

						$query = " UPDATE Reworker SET Reworker_reference = $vRURef ";

						$query = $query . " Where Reworker_id = $txtRWId ";
						if (!updateData($connection, $query, true))
							$message  = mysqli_error($connection);

						if( $txtRWId!='' && $message==''){ 

								// $queryacc = "SELECT distinct user_code, ifnull(nbrofdays,0), ifnull(view_access,0) FROM " . $_SESSION['dbLabel'] . ".notification_access
								// 														where notification_name='Rework_Created' and ifnull(view_access,0) = 1 ";
								// $resacc = mysqli_query($connection, $queryacc);
								// while ($rwacc = mysqli_fetch_array($resacc)) {
								// 	$querynot = "call sendNotification('Rework_Created', '$rwacc[0]', $rwacc[1], $rwacc[2], $txtRWId, '" . $_SESSION['useraccount'] . "') ";
								// 	$resnot = mysqli_query($connection, $querynot);
								// }
								    $query_notif_users = "SELECT user_code FROM " . $_SESSION['dbLabel'] . ".Notification_Access WHERE Notification_Name = 'RECYCLE_CONFIRM' AND View_Access = 1";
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
																		'RECYCLE_CONFIRM', 'RECYCLE',
																		'RW $vRURef awaiting confirmation',
																		'$vRURef', '" . mysqli_real_escape_string($connection, $recipient) . "', NOW(), 0, 0,
																		$txtRWId, 'reworker', 'reworker_id','" . $_SESSION['useraccount'] . "'
																		)";
										mysqli_query($connection, $insert);
									}

							}
					}

					if ($message == '') {
						$queryAdjId   = "select related_adjustmentIdIN,related_adjustmentIdOUT,related_ScmixerId from Reworker Where Reworker_id = $txtRWId";
						$resultAdjId  = selectData($connection, $queryAdjId);
						$vAdjIdIN     = $resultAdjId[0];
						$vAdjIdOUT    = $resultAdjId[1];
						$related_SMId = $resultAdjId[2];
						$txtRef       = '';
						if($related_SMId==''){
							$queryJCDt  = "select distinct relateddt_ScmixerId from reworkerdt  Where Reworker_id = $txtRWId ";
							$resultJCDt = mysqli_query($connection, $queryJCDt) or die(mysqli_error($connection));
							while($rowsJCDt   = mysqli_fetch_array($resultJCDt)){
								$queryJC  	  = "select ifNull(isLinked_Scmixer,0),isLinkedCount_Scmixer,Scmixer_reference from Scmixer where Scmixer_Id='".$rowsJCDt[0]."'";
								$resultJC     = selectData($connection, $queryJC);
								$isLinked_Scmixer      = $resultJC[0];
								$isLinkedCount_Scmixer = $resultJC[1];
								$Scmixer_reference 	   = $resultJC[2];
								if($isLinked_Scmixer!=0){
									if($isLinkedCount_Scmixer<10){
										$txtRef .= $Scmixer_reference.'_0'.$isLinkedCount_Scmixer.',';
									}else{
										$txtRef .= $Scmixer_reference.'_'.$isLinkedCount_Scmixer.',';
									}
							
								}else{
									$txtRef = $Scmixer_reference.',';
								}
							}
						}else{
							$queryJC  	  = "select ifNull(isLinked_Scmixer,0),isLinkedCount_Scmixer,Scmixer_reference from Scmixer where Scmixer_Id='$related_SMId'";
							$resultJC     = selectData($connection, $queryJC);
							$isLinked_Scmixer      = $resultJC[0];
							$isLinkedCount_Scmixer = $resultJC[1];
							$Scmixer_reference 	   = $resultJC[2];
							if($isLinked_Scmixer!=0){
								if($isLinkedCount_Scmixer<10){
										$txtRef .= $Scmixer_reference.'_0'.$isLinkedCount_Scmixer.',';
									}else{
										$txtRef .= $Scmixer_reference.'_'.$isLinkedCount_Scmixer.',';
									}
						
							}else{
									$txtRef = $Scmixer_reference.',';
							}
						}

						$txtRef = mysqli_real_escape_string($connection, $txtRef);

						if($Reworker_Type==''){
							$Reworker_Type = 'RW';
						}

						if ($vAdjIdIN == '' && $Reworker_Type != 'PKW') {

							fbegin($connection);
							if ($ProjectCode == '') {
								$ProjectCode = 'NA';
							}
							if ($CostCentCode == '') {
								$CostCentCode = 'NA';
							}
							if ($Sequence_ByCostcent == 1) $ProjCostCent = $ProjectCode;
							else if ($Sequence_ByProject == 1) $ProjCostCent = $CostCentCode;
							else $ProjCostCent = '';
							$vAdjIdIN = get_nextsequence1("'" . insertMySQLDate($txtDate) . "'", 'Adjustment_id', $ProjCostCent, $connection);
							fcommit($connection);

							fbegin($connection);
							$AdjustType = 'I';

							if (!isset($vAdjCurr))
								$vAdjCurr = $base2;

							$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' )";
							$result = selectData($connection, $query);
							$rate_dt = $result[0];

							$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
							$result = selectData($connection, $query);
							$rate_dt1 = $result[0];

							$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
							$result = selectData($connection, $query);
							$rate_dt2 = $result[0];

							if ($ProjectCode == '') {
								$ProjectCode = 'NA';
							}
							if ($CostCentCode == '') {
								$CostCentCode = 'NA';
							}
							if ($vAdjIsInvoice == '') {
								$vAdjIsInvoice = 0;
							}
							if ($txtloadToChanging == '') {
								$txtloadToChanging = 0;
							}
							if ($txtAdjDivision == '') {
								$txtAdjDivision = 0;
							}
							if ($vAdjDtExpireDate == '') {
								$vAdjDtExpireDate = 'NULL';
							}
							$query = " INSERT INTO temp_adjustment (Adjustment_ID, Adjustment_Reference, Adjustment_Date, Adjustment_Remak, Currency_Code, Project_Code, Costcent_code, " .
								" Adjustment_RequestBy, Adjustment_Type, Adjustment_EntryType, Adjustment_isInvoice, InvDebitAccount, InvCreditAccount, Adjustment_Amount, " .
								" Adjustment_AmountBase1, Adjustment_AmountBase2, Journal_Id, Adjustment_BelongsToGroup, Adjustment_Posted, Entry_Type, adj_division, chk_loadToChanging, " .
								" adjustment_manualNo,Truck_no, User_Account, Logged_Code, form_type ,Adjustment_Rate,Adjustment_RateBase1,Adjustment_RateBase2) " .
								" VALUES ( " . $vAdjIdIN . ", Null, '" . insertMySQLDate($txtDate) . "', '" . $Reworker_Type . "#: $vRURef JobCard Ref# $txtRef', '" . $vAdjCurr . "', " . //curr
								"          " . GetSQLValueString($ProjectCode, 'text') . ", " . GetSQLValueString($CostCentCode, 'text') . ", '" . mysqli_real_escape_string($connection, trim($vAdjRequestBy)) . "', 'AD', '" . $AdjustType . "', $vAdjIsInvoice, " .
								"          " . GetSQLValueString($AdjInvDebit, 'text') . ", " . GetSQLValueString($AdjInvCredit, 'text') . ", 0, 0, 0, Null, $FI_BelongsToGrp, 0, '$vAdjEntryType',  " . $txtAdjDivision . ", " . $txtloadToChanging . ", " .
								"          " . GetSQLValueString($txtManualNo, 'text', $connection) . ",'$txtTruckNo' ,'" . $_SESSION['useraccount'] . "', '" . $_SESSION['useraccount'] . "', '" . mysqli_real_escape_string($connection, trim($FormType)) . "',$rate_dt,$rate_dt1,$rate_dt2)";
							// echo$query;exit;
								$result = mysqli_query($connection, $query);
							$message = mysqli_error($connection);
							if ($message == '') {
								$queryItem  = "select Reworker_ItemCode from Reworker where Reworker_id='$txtRWId'";
								$resItem    = selectData($connection, $queryItem);
								$vItemCode  = $resItem[0];

								$queryItemPackdt  = "select Item_CodePackDt from packdt where Item_Code='$vItemCode' and Group_Code='DOUGH'";
								$resItemPackdt    = selectData($connection, $queryItemPackdt);
								$vItemCodePackdt  = $resItemPackdt[0];
								if ($vItemCodePackdt == '') {
									$vItemCodePackdt = $vItemCode;
								}
								$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
									" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), ifNull(Item_Unit, 0), ifnull(item_calculatedCost,0),item_Reusable,item_nonReusable " .
									" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
								$sub_result = selectData($connection, $sub_query);
								$ItemVat 	     = $sub_result[0];
								$ItemGroupCode   = $sub_result[1];
								$ItemProd        = $sub_result[2];
								$ItemTTCInc      = $sub_result[3];
								$ItemCurr		 = $sub_result[4];
								$ItemCostMethod  = 0;
								$ItemNonStock    = $sub_result[6];
								$ItemUnit   	 = $sub_result[7];
								$calculatedCost	 = $sub_result[8];
								$ItemCodeRU		 = $sub_result[9];
								$ItemCodeNRU	 = $sub_result[10];
   
								if ($Reworker_Type == 'RW') {
									$ItemCodeDT = $vItemCodePackdt;
									$lstWarehouse = getCycleConditionsvalue('Reworker_StockInWH', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection, $accesscycle_id);
									//if ($lstWarehouse == '') $lstWarehouse = $config['AdjStockOut_WareHouseCode'];
								} else if ($Reworker_Type == 'NRU') {
									$ItemCodeDT = $vItemCodePackdt;
									$lstWarehouse = $config['AdjStockOutNRU_WareHouseCode'];
								} else if ($Reworker_Type == 'PKW') {
									$lstWarehouse = $config['AdjStockOutPKW_WareHouseCode'];
								}

								$queryRU    = " select sum(ifNull(Reworker_Value,0)) from Reworkerdt " .
									" left join items on items.item_code=Reworkerdt.ItemCode " .
									" where Reworker_id=$txtRWId group by items.item_code ";
								$resultRU   = selectData($connection, $queryRU);
								$totQty     = $resultRU[0];
								$vAdjDtQty  = $totQty;

								fbegin($connection);
								$querydtadj = "select ifnull(max(AdjustmentDt_id),0) from temp_adjustmentdt where adjustment_id = " . $vAdjIdIN;
$resdtadj = mysqli_query($connection, $querydtadj) or die(mysqli_error($connection));
$rowdtadj = mysqli_fetch_row($resdtadj);
$MaxDtId = $rowdtadj[0];
$vAdjDtId = get_nextsequencedt($MaxDtId, $vAdjIdIN, 'temp_adjustment', 'adjustment_dtincr', 'Adjustment_id', $connection);
								fcommit($connection);

								if ($ProjectCodeDt == '') {
									$ProjectCodeDt = 'NA';
								}
								if ($CostCentCodeDt == '') {
									$CostCentCodeDt = 'NA';
								}

								$JourType = 'AI';

								$query = "SELECT ifNull(MeanCostCurByWH('" . $ItemCodeDT . "', '" . insertMySQLDate($txtDate) . "',if('$vAdjCurr' = '$base2', 2, 1), if('$vAdjCurr' = '$base2', '$base2', '$base1'), '" . $vAdjCurr . "','".$lstWarehouse."'),0) From Dual ";
								$result = selectData($connection, $query);
								$vAdjDtPrice = $result[0];

								$vAdjDtPriceBase1 = ConvertCurrency($vAdjCurr, $base1, insertMySQLDate($txtDate), $vAdjDtPrice, $connection);
								$vAdjDtPriceBase2 = ConvertCurrency($vAdjCurr, $base2, insertMySQLDate($txtDate), $vAdjDtPrice, $connection);

								$vItemUnitCoef = 0;
								$vItemUnit2Qty = 0;
								$vAdjDtQty2    = $txtAdjDtQty2;

								if ($Module_DoubleUnit == 1) {
									$vItemUnitCoef = $ItemUnit;

									if ($Module_Unit1Method == 1)
										$vItemUnit2Qty = $vAdjDtQty * $vItemUnitCoef;
									else
										$vItemUnit2Qty = ($vItemUnitCoef != 0 ? $vAdjDtQty / $vItemUnitCoef : 0);
								}

								fbegin($connection);
								if ($Reworker_Type == 'PKW') {
									$queryPKW = "SELECT ItemCode,Reworker_Value FROM Reworkerdt where ifnull(Reworker_Value,0)<>0  and Reworker_id=$txtRWId";
									$resultPKW = mysqli_query($connection, $queryPKW);
									while ($rowPKW = mysqli_fetch_array($resultPKW)) {
										$ItemCodePKW = $rowPKW[0];
										$ItemCodeDT  = $ItemCodePKW;
										$totQty     = $rowPKW[1];
										$vAdjDtQty  = $totQty;
										$query = "SELECT ifNull(MeanCostCurByWH('" . $ItemCodeDT . "', '" . insertMySQLDate($txtDate) . "',if('$vAdjCurr' = '$base2', 2, 1), if('$vAdjCurr' = '$base2', '$base2', '$base1'), '" . $vAdjCurr . "','".$lstWarehouse."'),0) From Dual ";
										$result = selectData($connection, $query);
										$vAdjDtPrice = $result[0];
										$vAdjDtPriceBase1 = ConvertCurrency($vAdjCurr, $base1, insertMySQLDate($txtDate), $vAdjDtPrice, $connection);
										$vAdjDtPriceBase2 = ConvertCurrency($vAdjCurr, $base2, insertMySQLDate($txtDate), $vAdjDtPrice, $connection);

										$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
											" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), ifNull(Item_Unit, 0), ifnull(item_calculatedCost,0) " .
											" FROM Items WHERE Item_Code = '" . $ItemCodeDT . "'";
										$sub_result = selectData($connection, $sub_query);
										$ItemUnit   	 = $sub_result[7];

										if ($Module_DoubleUnit == 1) {
											$vItemUnitCoef = $ItemUnit;

											if ($Module_Unit1Method == 1)
												$vItemUnit2Qty = $vAdjDtQty * $vItemUnitCoef;
											else
												$vItemUnit2Qty = ($vItemUnitCoef != 0 ? $vAdjDtQty / $vItemUnitCoef : 0);
										}

										fbegin($connection);
										$querydtadj = "select ifnull(max(AdjustmentDt_id),0) from temp_adjustmentdt where adjustment_id = " . $vAdjIdIN;
$resdtadj = mysqli_query($connection, $querydtadj) or die(mysqli_error($connection));
$rowdtadj = mysqli_fetch_row($resdtadj);
$MaxDtId = $rowdtadj[0];
$vAdjDtId = get_nextsequencedt($MaxDtId, $vAdjIdIN, 'temp_adjustment', 'adjustment_dtincr', 'Adjustment_id', $connection);
										fcommit($connection);
										$querydt = " INSERT INTO temp_adjustmentdt (AdjustmentDt_ID, Adjustment_ID, Currency_Code, Adjustment_Date, Project_Code, CostCent_Code, Warehouse_Code, " .
											" Item_code, Item_CodePacked, Item_qtyPacked, AdjustmentDt_Quantity, AdjustmentDt_Price, AdjustmentDt_PriceBase1, AdjustmentDt_PriceBase2, " .
											" AdjustmentDt_ExistingQty, AdjustmentDt_PhysicalQty, Journal_Type, AdjustmentDt_DirectStkDbt, AdjustmentDt_DirectStkCrd, AdjustmentDt_DirectStkCur, " .
											" AdjustmentDt_Posted, Item_UnitCoef, Item_Unit2Qty, AdjustmentDt_ExpireDate, AdjustmentDt_BatchNo, Logged_Code, adjustmentdt_heatno, InvDEBITaccount ) " .

											" VALUES ( " . $vAdjDtId . ", " . $vAdjIdIN . ", '" . $vAdjCurr . "', '" . insertMySQLDate($txtDate) . "', " . GetSQLValueString($ProjectCodeDt, 'text') . ", " . GetSQLValueString($CostCentCodeDt, 'text') . ", '" . mysqli_real_escape_string($connection, trim($lstWarehouse)) . "', " .
											"          '" . trim(strtoupper($ItemCodeDT)) . "', Null, 0, $totQty, $vAdjDtPrice, $vAdjDtPriceBase1, $vAdjDtPriceBase2, 0, 0, '" . $JourType . "', '" . $vAdjDtDirectStkDbt . "', " .
											"          '" . $vAdjDtDirectStkCrd . "', '" . $vAdjDtDirectStkCur . "', 0, " . GetSQLValueString($vItemUnitCoef, 'double', $connection) . ", $vItemUnit2Qty, $vAdjDtExpireDate, '" . mysqli_real_escape_string($connection, trim($txtAdjDtBatchNo)) . "', " .
											"          '" . $_SESSION['useraccount'] . "', '" . $adjustmentdt_heatno . "', '" . $PAdjdtInvDebit . "' ) ";
										$resultdt = mysqli_query($connection, $querydt);
										$message = mysqli_error($connection);
									}
								} else {
									fbegin($connection);
									$querydtadj = "select ifnull(max(AdjustmentDt_id),0) from temp_adjustmentdt where adjustment_id = " . $vAdjIdIN;
$resdtadj = mysqli_query($connection, $querydtadj) or die(mysqli_error($connection));
$rowdtadj = mysqli_fetch_row($resdtadj);
$MaxDtId = $rowdtadj[0];
$vAdjDtId = get_nextsequencedt($MaxDtId, $vAdjIdIN, 'temp_adjustment', 'adjustment_dtincr', 'Adjustment_id', $connection);
									fcommit($connection);
									$querydt = " INSERT INTO temp_adjustmentdt (AdjustmentDt_ID, Adjustment_ID, Currency_Code, Adjustment_Date, Project_Code, CostCent_Code, Warehouse_Code, " .
										" Item_code, Item_CodePacked, Item_qtyPacked, AdjustmentDt_Quantity, AdjustmentDt_Price, AdjustmentDt_PriceBase1, AdjustmentDt_PriceBase2, " .
										" AdjustmentDt_ExistingQty, AdjustmentDt_PhysicalQty, Journal_Type, AdjustmentDt_DirectStkDbt, AdjustmentDt_DirectStkCrd, AdjustmentDt_DirectStkCur, " .
										" AdjustmentDt_Posted, Item_UnitCoef, Item_Unit2Qty, AdjustmentDt_ExpireDate, AdjustmentDt_BatchNo, Logged_Code, adjustmentdt_heatno, InvDEBITaccount ) " .

										" VALUES ( " . $vAdjDtId . ", " . $vAdjIdIN . ", '" . $vAdjCurr . "', '" . insertMySQLDate($txtDate) . "', " . GetSQLValueString($ProjectCodeDt, 'text') . ", " . GetSQLValueString($CostCentCodeDt, 'text') . ", '" . mysqli_real_escape_string($connection, trim($lstWarehouse)) . "', " .
										"          '" . trim(strtoupper($ItemCodeDT)) . "', Null, 0, $totQty, $vAdjDtPrice, $vAdjDtPriceBase1, $vAdjDtPriceBase2, 0, 0, '" . $JourType . "', '" . $vAdjDtDirectStkDbt . "', " .
										"          '" . $vAdjDtDirectStkCrd . "', '" . $vAdjDtDirectStkCur . "', 0, " . GetSQLValueString($vItemUnitCoef, 'double', $connection) . ", $vItemUnit2Qty, $vAdjDtExpireDate, '" . mysqli_real_escape_string($connection, trim($txtAdjDtBatchNo)) . "', " .
										"          '" . $_SESSION['useraccount'] . "', '" . $adjustmentdt_heatno . "', '" . $PAdjdtInvDebit . "' ) ";
									//echo$querydt;exit;
									$resultdt = mysqli_query($connection, $querydt);
									$message = mysqli_error($connection);
								}
							}
						} else {

							fbegin($connection);
							$AdjustType = 'I';

							if (!isset($vAdjCurr))
								$vAdjCurr = $base2;

							$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $vAdjCurr . "' )";
							$result = selectData($connection, $query);
							$rate_dt = $result[0];

							$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base1 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base1 . "' )";
							$result = selectData($connection, $query);
							$rate_dt1 = $result[0];

							$query = "SELECT Curdt_Rate FROM curdt WHERE Currency_Code = '" . $base2 . "' AND Curdt_date = (SELECT MAX(Curdt_date) FROM curdt WHERE Currency_Code = '" . $base2 . "' )";
							$result = selectData($connection, $query);
							$rate_dt2 = $result[0];

							if ($ProjectCode == '') {
								$ProjectCode = 'NA';
							}
							if ($CostCentCode == '') {
								$CostCentCode = 'NA';
							}
							if ($vAdjIsInvoice == '') {
								$vAdjIsInvoice = 0;
							}
							if ($txtloadToChanging == '') {
								$txtloadToChanging = 0;
							}
							if ($txtAdjDivision == '') {
								$txtAdjDivision = 0;
							}
							if ($vAdjDtExpireDate == '') {
								$vAdjDtExpireDate = 'NULL';
							}
							$updateQuery = "UPDATE temp_adjustment SET
													Adjustment_Date = '" . insertMySQLDate($txtDate) . "',
													Adjustment_Remak = '" . $Reworker_Type . "#: $vRURef JobCard Ref# $txtRef',
													Currency_Code = '$vAdjCurr',
													Project_Code = " . GetSQLValueString($ProjectCode, 'text') . ",
													Costcent_code = " . GetSQLValueString($CostCentCode, 'text') . ",
													Adjustment_RequestBy = '" . mysqli_real_escape_string($connection, trim($vAdjRequestBy)) . "',
													Adjustment_Type = 'AD',
													Adjustment_EntryType = '$AdjustType',
													Adjustment_isInvoice = $vAdjIsInvoice,
													InvDebitAccount = " . GetSQLValueString($AdjInvDebit, 'text') . ",
													InvCreditAccount = " . GetSQLValueString($AdjInvCredit, 'text') . ",
													Adjustment_Amount = 0,
													Adjustment_AmountBase1 = 0,
													Adjustment_AmountBase2 = 0,
													Journal_Id = NULL,
													Adjustment_BelongsToGroup = $FI_BelongsToGrp,
													Adjustment_Posted = 0,
													Entry_Type = '$vAdjEntryType',
													adj_division = $txtAdjDivision,
													chk_loadToChanging = $txtloadToChanging,
													adjustment_manualNo = " . GetSQLValueString($txtManualNo, 'text', $connection) . ",
													Truck_no = '$txtTruckNo',
													Logged_Code = '" . $_SESSION['useraccount'] . "',
													form_type = '" . mysqli_real_escape_string($connection, trim($FormType)) . "',
													Adjustment_Rate = $rate_dt,
													Adjustment_RateBase1 = $rate_dt1,
													Adjustment_RateBase2 = $rate_dt2
												WHERE Adjustment_ID = $vAdjIdIN";

							$result = mysqli_query($connection, $updateQuery);
							$message = mysqli_error($connection);
							if ($message == '') {

								$queryDt  = "Delete from temp_adjustmentdt WHERE Adjustment_ID = $vAdjIdIN ";
								$resultDt = mysqli_query($connection, $queryDt);

								$queryItem  = "select Reworker_ItemCode from Reworker where Reworker_id='$txtRWId'";
								$resItem    = selectData($connection, $queryItem);
								$vItemCode  = $resItem[0];

								$queryItemPackdt  = "select Item_CodePackDt from packdt where Item_Code='$vItemCode' and Group_Code='DOUGH'";
								$resItemPackdt    = selectData($connection, $queryItemPackdt);
								$vItemCodePackdt  = $resItemPackdt[0];
								if ($vItemCodePackdt == '') {
									$vItemCodePackdt = $vItemCode;
								}

								$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
									" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), ifNull(Item_Unit, 0), ifnull(item_calculatedCost,0),item_Reusable,item_nonReusable " .
									" FROM Items WHERE Item_Code = '" . $vItemCode . "'";
								$sub_result = selectData($connection, $sub_query);
								$ItemVat 	     = $sub_result[0];
								$ItemGroupCode   = $sub_result[1];
								$ItemProd        = $sub_result[2];
								$ItemTTCInc      = $sub_result[3];
								$ItemCurr		 = $sub_result[4];
								$ItemCostMethod  = 0;
								$ItemNonStock    = $sub_result[6];
								$ItemUnit   	 = $sub_result[7];
								$calculatedCost	 = $sub_result[8];
								$ItemCodeRU		 = $sub_result[9];
								$ItemCodeNRU	 = $sub_result[10];

								if ($Reworker_Type == 'RW') {
									$ItemCodeDT = $vItemCodePackdt;
									$lstWarehouse = getCycleConditionsvalue('Reworker_StockInWH', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection, $accesscycle_id);
									if ($lstWarehouse == '') $lstWarehouse = $config['AdjStockOut_WareHouseCode'];
								} else if ($Reworker_Type == 'NRU') {
									$ItemCodeDT = $vItemCodePackdt;
									$lstWarehouse = $config['AdjStockOutNRU_WareHouseCode'];
								} else if ($Reworker_Type == 'PKW') {
									$lstWarehouse = $config['AdjStockOutPKW_WareHouseCode'];
								}

								$queryRU    = " select sum(Reworker_Value) from Reworkerdt " .
									" left join items on items.item_code=Reworkerdt.ItemCode " .
									" where Reworker_id=$txtRWId group by items.item_code ";
								$resultRU   = selectData($connection, $queryRU);
								$totQty     = $resultRU[0];
								$vAdjDtQty  = $totQty;

								fbegin($connection);
								$querydtadj = "select ifnull(max(AdjustmentDt_id),0) from temp_adjustmentdt where adjustment_id = " . $vAdjIdIN;
$resdtadj = mysqli_query($connection, $querydtadj) or die(mysqli_error($connection));
$rowdtadj = mysqli_fetch_row($resdtadj);
$MaxDtId = $rowdtadj[0];
$vAdjDtId = get_nextsequencedt($MaxDtId, $vAdjIdIN, 'temp_adjustment', 'adjustment_dtincr', 'Adjustment_id', $connection);
								fcommit($connection);

								if ($ProjectCodeDt == '') {
									$ProjectCodeDt = 'NA';
								}
								if ($CostCentCodeDt == '') {
									$CostCentCodeDt = 'NA';
								}

								$JourType = 'AI';

								$query = "SELECT ifNull(MeanCostCurByWH('" . $vItemCode . "', '" . insertMySQLDate($txtDate) . "',if('$vAdjCurr' = '$base2', 2, 1), if('$vAdjCurr' = '$base2', '$base2', '$base1'), '" . $vAdjCurr . "','".$lstWarehouse."'),0) From Dual ";
								$result = selectData($connection, $query);
								$vAdjDtPrice = $result[0];

								$vAdjDtPriceBase1 = ConvertCurrency($vAdjCurr, $base1, insertMySQLDate($txtDate), $vAdjDtPrice, $connection);
								$vAdjDtPriceBase2 = ConvertCurrency($vAdjCurr, $base2, insertMySQLDate($txtDate), $vAdjDtPrice, $connection);

								$vItemUnitCoef = 0;
								$vItemUnit2Qty = 0;
								$vAdjDtQty2    = $txtAdjDtQty2;

								if ($Module_DoubleUnit == 1) {
									$vItemUnitCoef = $ItemUnit;

									if ($Module_Unit1Method == 1)
										$vItemUnit2Qty = $vAdjDtQty * $vItemUnitCoef;
									else
										$vItemUnit2Qty = ($vItemUnitCoef != 0 ? $vAdjDtQty / $vItemUnitCoef : 0);
								}

								fbegin($connection);
								if ($Reworker_Type == 'PKW') {
									$queryPKW = "SELECT ItemCode,Reworker_Value FROM Reworkerdt where ifnull(Reworker_Value,0)<>0  and Reworker_id=$txtRWId";
									$resultPKW = mysqli_query($connection, $queryPKW);
									while ($rowPKW = mysqli_fetch_array($resultPKW)) {
										$ItemCodePKW = $rowPKW[0];
										$ItemCodeDT  = $ItemCodePKW;
										$totQty     = ($rowPKW[1]);
										$vAdjDtQty  = $totQty;

										
										$query = "SELECT ifNull(MeanCostCurByWH('" . $ItemCodeDT . "', '" . insertMySQLDate($txtDate) . "',if('$vAdjCurr' = '$base2', 2, 1), if('$vAdjCurr' = '$base2', '$base2', '$base1'), '" . $vAdjCurr . "','".$lstWarehouse."'),0) From Dual ";
										$result = selectData($connection, $query);
										$vAdjDtPrice = $result[0];
										$vAdjDtPriceBase1 = ConvertCurrency($vAdjCurr, $base1, insertMySQLDate($txtDate), $vAdjDtPrice, $connection);
										$vAdjDtPriceBase2 = ConvertCurrency($vAdjCurr, $base2, insertMySQLDate($txtDate), $vAdjDtPrice, $connection);

										$sub_query = " SELECT Item_Vat, Group_code, ifNull(Item_Production, 0), ifNull(Item_TTCInclude, 0), Currency_Code, " .
											" ifNull(Item_CostMethod,0), ifNull(Item_NonStock,0), ifNull(Item_Unit, 0), ifnull(item_calculatedCost,0) " .
											" FROM Items WHERE Item_Code = '" . $ItemCodeDT . "'";
										$sub_result = selectData($connection, $sub_query);
										$ItemUnit   	 = $sub_result[7];

										if ($Module_DoubleUnit == 1) {
											$vItemUnitCoef = $ItemUnit;

											if ($Module_Unit1Method == 1)
												$vItemUnit2Qty = $vAdjDtQty * $vItemUnitCoef;
											else
												$vItemUnit2Qty = ($vItemUnitCoef != 0 ? $vAdjDtQty / $vItemUnitCoef : 0);
										}

										fbegin($connection);
										$querydtadj = "select ifnull(max(AdjustmentDt_id),0) from temp_adjustmentdt where adjustment_id = " . $vAdjIdIN;
$resdtadj = mysqli_query($connection, $querydtadj) or die(mysqli_error($connection));
$rowdtadj = mysqli_fetch_row($resdtadj);
$MaxDtId = $rowdtadj[0];
$vAdjDtId = get_nextsequencedt($MaxDtId, $vAdjIdIN, 'temp_adjustment', 'adjustment_dtincr', 'Adjustment_id', $connection);
										fcommit($connection);
										$querydt = " INSERT INTO temp_adjustmentdt (AdjustmentDt_ID, Adjustment_ID, Currency_Code, Adjustment_Date, Project_Code, CostCent_Code, Warehouse_Code, " .
											" Item_code, Item_CodePacked, Item_qtyPacked, AdjustmentDt_Quantity, AdjustmentDt_Price, AdjustmentDt_PriceBase1, AdjustmentDt_PriceBase2, " .
											" AdjustmentDt_ExistingQty, AdjustmentDt_PhysicalQty, Journal_Type, AdjustmentDt_DirectStkDbt, AdjustmentDt_DirectStkCrd, AdjustmentDt_DirectStkCur, " .
											" AdjustmentDt_Posted, Item_UnitCoef, Item_Unit2Qty, AdjustmentDt_ExpireDate, AdjustmentDt_BatchNo, Logged_Code, adjustmentdt_heatno, InvDEBITaccount ) " .

											" VALUES ( " . $vAdjDtId . ", " . $vAdjIdIN . ", '" . $vAdjCurr . "', '" . insertMySQLDate($txtDate) . "', " . GetSQLValueString($ProjectCodeDt, 'text') . ", " . GetSQLValueString($CostCentCodeDt, 'text') . ", '" . mysqli_real_escape_string($connection, trim($lstWarehouse)) . "', " .
											"          '" . trim(strtoupper($ItemCodeDT)) . "', Null, 0, $totQty, $vAdjDtPrice, $vAdjDtPriceBase1, $vAdjDtPriceBase2, 0, 0, '" . $JourType . "', '" . $vAdjDtDirectStkDbt . "', " .
											"          '" . $vAdjDtDirectStkCrd . "', '" . $vAdjDtDirectStkCur . "', 0, " . GetSQLValueString($vItemUnitCoef, 'double', $connection) . ", $vItemUnit2Qty, $vAdjDtExpireDate, '" . mysqli_real_escape_string($connection, trim($txtAdjDtBatchNo)) . "', " .
											"          '" . $_SESSION['useraccount'] . "', '" . $adjustmentdt_heatno . "', '" . $PAdjdtInvDebit . "' ) ";
										$resultdt = mysqli_query($connection, $querydt);
										$message = mysqli_error($connection);
									}
								} else {
									fbegin($connection);
									$querydtadj = "select ifnull(max(AdjustmentDt_id),0) from temp_adjustmentdt where adjustment_id = " . $vAdjIdIN;
$resdtadj = mysqli_query($connection, $querydtadj) or die(mysqli_error($connection));
$rowdtadj = mysqli_fetch_row($resdtadj);
$MaxDtId = $rowdtadj[0];
$vAdjDtId = get_nextsequencedt($MaxDtId, $vAdjIdIN, 'temp_adjustment', 'adjustment_dtincr', 'Adjustment_id', $connection);
									fcommit($connection);
									$querydt = " INSERT INTO temp_adjustmentdt (AdjustmentDt_ID, Adjustment_ID, Currency_Code, Adjustment_Date, Project_Code, CostCent_Code, Warehouse_Code, " .
										" Item_code, Item_CodePacked, Item_qtyPacked, AdjustmentDt_Quantity, AdjustmentDt_Price, AdjustmentDt_PriceBase1, AdjustmentDt_PriceBase2, " .
										" AdjustmentDt_ExistingQty, AdjustmentDt_PhysicalQty, Journal_Type, AdjustmentDt_DirectStkDbt, AdjustmentDt_DirectStkCrd, AdjustmentDt_DirectStkCur, " .
										" AdjustmentDt_Posted, Item_UnitCoef, Item_Unit2Qty, AdjustmentDt_ExpireDate, AdjustmentDt_BatchNo, Logged_Code, adjustmentdt_heatno, InvDEBITaccount ) " .
										" VALUES ( " . $vAdjDtId . ", " . $vAdjIdIN . ", '" . $vAdjCurr . "', '" . insertMySQLDate($txtDate) . "', " . GetSQLValueString($ProjectCodeDt, 'text') . ", " . GetSQLValueString($CostCentCodeDt, 'text') . ", '" . mysqli_real_escape_string($connection, trim($lstWarehouse)) . "', " .
										"          '" . trim(strtoupper($ItemCodeDT)) . "', Null, 0, $totQty, $vAdjDtPrice, $vAdjDtPriceBase1, $vAdjDtPriceBase2, 0, 0, '" . $JourType . "', '" . $vAdjDtDirectStkDbt . "', " .
										"          '" . $vAdjDtDirectStkCrd . "', '" . $vAdjDtDirectStkCur . "', 0, " . GetSQLValueString($vItemUnitCoef, 'double', $connection) . ", $vItemUnit2Qty, $vAdjDtExpireDate, '" . mysqli_real_escape_string($connection, trim($txtAdjDtBatchNo)) . "', " .
										"          '" . $_SESSION['useraccount'] . "', '" . $adjustmentdt_heatno . "', '" . $PAdjdtInvDebit . "' ) ";
									$resultdt = mysqli_query($connection, $querydt);
									$message = mysqli_error($connection);
								}
							}
						}

						if ($message == '') {

							$CalculateResult = Calculate_MasterAmounts($vAdjIdIN, $rate_dt, $rate_dt1, $rate_dt2, $connection);
							$message  = $message . $CalculateResult;

							$query = "Select Count(*) From Temp_Adjustment where Adjustment_ID = '" . $vAdjIdIN . "'";

							$result = selectData($connection, $query);
							$ExistInTemp = $result[0];

							$query_checkDelivery  = "select count(*) as AdjustmentExist from adjustment where adjustment_id = '$vAdjIdIN'";
							$result_checkDelivery = mysqli_query($connection, $query_checkDelivery);
							$row_checkDelivery    = mysqli_fetch_array($result_checkDelivery);
							extract($row_checkDelivery);
							if ($AdjustmentExist > 0) {
								$transType = "U";
							} else {
								$transType = "I";
							}
							$company = explode("_", $_SESSION['dbName']);
							$currCompany = strtoupper($company[0]);
							$SMode = $transType;

							$vOldProjCode  	= '';
							$vOldCostCentCode = '';
							$query   = " SELECT Project_Code, Costcent_code  FROM Adjustment WHERE Adjustment_id = $vAdjIdIN ";
							$result  = selectData($connection, $query);
							$vOldProjCode     = $result[0];
							$vOldCostCentCode = $result[1];

							if ($ExistInTemp == 1) {
								fbegin($connection);
								$query = "SELECT CopyData_TempAdjustment('" . $SMode . "', " . $vAdjIdIN . ", '" . $_SESSION['useraccount'] . "') FROM Dual ";
								//echo$query;exit;
								$result = selectData($connection, $query);
								$result = $result[0];

								if ($result != 0) {
									fcommit($connection);

									$query   = " SELECT Adjustment_Reference, Adjustment_EntryType, Costcent_code, Project_Code FROM Adjustment WHERE Adjustment_id = $vAdjIdIN ";
									$result  = selectData($connection, $query);
									$vAdjRef  = $result[0];
									$vAdjType = $result[1];
									$vCostCentCode = $result[2];
									$vProjectCode  = $result[3];

									$existCode = 0;
									if ($vOldCostCentCode != $CostCentCode && $Module_ReferenceByCostcenter == 1 && $vAdjRef != '') {
										$querychk = "select 1 from sequence where '$vOldCostCentCode' like Concat(Sequence.CostCenter,'%') and '$CostCentCode' like Concat(Sequence.CostCenter,'%') ";
										$reschk = mysqli_query($connection, $querychk);
										$rwchk = mysqli_fetch_row($reschk);
										$existCode = $rwchk[0];
									}
									if ($vOldProjCode != $ProjectCode && $Module_ReferenceByProject == 1 && $vAdjRef != '') {
										$querychk = "select 1 from sequence where '$vOldProjCode' like Concat(Sequence.Project,'%') and '$ProjectCode' like Concat(Sequence.Project,'%') ";
										$reschk = mysqli_query($connection, $querychk);
										$rwchk = mysqli_fetch_row($reschk);
										$existCode = $rwchk[0];
									}

									if (($vAdjRef == '' || ($vOldProjCode != $ProjectCode && $Module_ReferenceByProject == 1 && $existCode == 0) ||
											($vOldCostCentCode != $CostCentCode && $Module_ReferenceByCostcenter == 1 && $existCode == 0)) ||
										($Module_ReferenceByBelongsToGroup == 1 && $vAdjRef == '')
									) {

										if ($Module_ReferenceByCostcenter == 1)   $vProjCostCent = $vCostCentCode;
										else if ($Module_ReferenceByProject == 1) $vProjCostCent = $vProjectCode;
										else $vProjCostCent = '';

										fbegin($connection);

										if ($vAdjType == 'O')
											$vAdjRef = get_nextsequence_belongsToGroup_Adjustment("'" . insertMySQLDate($txtDate) . "'", 'CashType_Reference', $FI_BelongsToGrp, $connection, '', 'AD', $vProjectCode, $vCostCentCode, $accesscycle_id, 'AR');
										else if ($vAdjType == 'I')
											$vAdjRef = get_nextsequence_belongsToGroup_Adjustment("'" . insertMySQLDate($txtDate) . "'", 'CashType_Reference', $FI_BelongsToGrp, $connection, '', 'AD', $vProjectCode, $vCostCentCode, $accesscycle_id, 'AI');
										else
											$vAdjRef = get_nextsequence_belongsToGroup_Adjustment("'" . insertMySQLDate($txtDate) . "'", 'CashType_Reference', $FI_BelongsToGrp, $connection, '', 'AD', $vProjectCode, $vCostCentCode, $accesscycle_id, '');
										fcommit($connection);

										$query = " UPDATE Adjustment SET " .
											" Adjustment_Reference = $vAdjRef " .
											" WHERE Adjustment_id = $vAdjIdIN ";

										if (!updateData($connection, $query, true))
											$message  = mysqli_error($connection);

										$query = " UPDATE Reworker SET " .
											" related_adjustmentIdIn = $vAdjIdIN " .
											" WHERE Reworker_id = $txtRWId ";
										$res = mysqli_query($connection, $query);
									}

								} else {
									$message  = 'Error In CopyData_TempAdjustment Function';
									frollback($connection);
								}
							}
						}

										

					}
					$related_SMId = '';
					$get="Select Distinct relateddt_ScmixerId from reworkerdt where reworker_Id = $txtRWId";
					$resget = mysqli_query($connection, $get);
					while($rowget=mysqli_fetch_array($resget)){
						if($related_SMId == '') $related_SMId =$rowget[0];
						else  $related_SMId  = $related_SMId.",".$rowget[0];

					}
					$message = Repost_ForProductionSheet($related_SMId,$_SESSION['useraccount'],$base1,$base2,$connection,'');
				} else {
					$message  = 'Error In CopyData_TempReworker  Function';
					frollback($connection);
				}
			}
		} else {
			$message  = mysqli_error($connection);
			frollback($connection);
		}
	} // End if($SaveAllowed == 1)
	else {
		if ($ExceedLockPeriod == 1)
			$message = 'Save not allowed. Exceed Lock Period.';

		frollback($connection);
	}
}

else if ($mode == "updateStatusConfirm" && $txtRWId != '') {
	$vshipingStat = ((int)$vshipingStat == 1) ? 1 : 0;
	$txtRWId = (int)$txtRWId;
	$resPrev = mysqli_query($connection, "select ifNull(reworker_confirmed,0) from reworker where reworker_id = $txtRWId");
	$rowPrev = ($resPrev instanceof mysqli_result) ? mysqli_fetch_row($resPrev) : null;
	$query= " update reworker set reworker_confirmed =$vshipingStat , reworker_confirmedBy  = '".mysqli_real_escape_string($connection, $_SESSION['useraccount'])."'". 
			" where reworker_id=$txtRWId";
	$result=mysqli_query($connection, $query);

	// notify only when this click really confirmed it
	if ($result && $vshipingStat == 1 && $rowPrev && (int)$rowPrev[0] == 0) rw_notify_confirmed($connection, $txtRWId);

	header("Location: ./Form_ReworkStatus.php?");
 
}else if ($mode == "confirmSelected") {
	$fromdate  = $_POST['txtFromDate'];
	$todate    = $_POST['txtToDate'];
	$search_PO = $_POST['search_PO'];
	$groupBy   = $_POST['groupBy'];

	$ids = array();
	foreach (explode(',', $_POST['selectedIds']) as $id) {
		$id = preg_replace('/[^0-9]/', '', $id);
		if ($id != '') $ids[] = $id;
	}

	$pendingIds = array();
	if (count($ids) > 0) {
		$queryPending = "select reworker_id from reworker where reworker_id in (" . implode(',', $ids) . ") and ifNull(reworker_confirmed,0) = 0";
		$resPending = mysqli_query($connection, $queryPending) or die(mysqli_error($connection));
		while ($rowPending = mysqli_fetch_array($resPending)) {
			$pendingIds[] = $rowPending[0];
		}
	}

	if (count($pendingIds) > 0) {
		$query = "update reworker set reworker_confirmed = 1, reworker_confirmedBy = '" . $_SESSION['useraccount'] . "' where reworker_id in (" . implode(',', $pendingIds) . ")";
		$result = mysqli_query($connection, $query) or die(mysqli_error($connection));

		foreach ($pendingIds as $reworkId) rw_notify_confirmed($connection, $reworkId);
	}

	$message = count($pendingIds) . " record(s) confirmed";
	header("Location:Form_ReworkStatus.php?fromdate=" . urlencode($fromdate) . "&todate=" . urlencode($todate) . "&search_PO=" . urlencode($search_PO) . "&groupBy=" . urlencode($groupBy) . "&message=" . urlencode($message));
	exit;
}

// notify that a rework was confirmed: the users with RECYCLE_CONFIRM access and the person who
// confirmed it
function rw_notify_confirmed($connection, $reworkId)
{
	$reworkId = (int)$reworkId;
	$res = mysqli_query($connection, "select ifnull(Reworker_Reference,'') from reworker where reworker_id = $reworkId");
	$rw = ($res instanceof mysqli_result) ? mysqli_fetch_row($res) : null;
	if (!$rw) return;
	$ref = (string)$rw[0];

	$recipients = array();
	$resUsers = mysqli_query($connection, "SELECT user_code FROM " . $_SESSION['dbLabel'] . ".Notification_Access WHERE Notification_Name = 'RECYCLE_CONFIRM' AND View_Access = 1");
	while (($resUsers instanceof mysqli_result) && ($u = mysqli_fetch_row($resUsers))) $recipients[$u[0]] = $u[0];
	$recipients[$_SESSION['useraccount']] = $_SESSION['useraccount'];

	$refSql  = mysqli_real_escape_string($connection, $ref);
	$descSql = mysqli_real_escape_string($connection, 'RW ' . $ref . ' was confirmed');
	$bySql   = mysqli_real_escape_string($connection, $_SESSION['useraccount']);
	foreach ($recipients as $recipient) {
		mysqli_query($connection, "INSERT INTO `notification` (notification_type, notification_action, notification_description, notification_reference,
				notification_createduser, notification_date, notification_done, notification_checked, trans_id, notification_table, notification_field, createdby_user)
			VALUES ('RECYCLE_CONFIRMED', 'RECYCLE', '$descSql', '$refSql', '" . mysqli_real_escape_string($connection, $recipient) . "', NOW(), 0, 0,
				$reworkId, 'reworker', 'reworker_id', '$bySql')");
	}
}

$messageUrl = rawurlencode($message);

if ($mode == "post") {
	if ($SaveAllow == 1 && $ErrorExists == 0 && $ExceedLockPeriod == 0)
		header("Location: ./Form_ReWorker.php?actionmode=" . $mode . "&mainaction=" . urlencode($mainmode) . "&message=" . $messageUrl . "&type=" . $type);
	else
		header("Location: ./Form_ReWorker.php?actionmode=submitrecord&mainaction=" . urlencode($mainmode) . "&txtRWId=" . $txtRWId . "&message=" . $messageUrl . "&type=" . $type);
	exit;
} else if ($mode == "" && $mainmode == "delete") {
	header("Location: ./Form_ReWorkerSearch.php?message=" . $messageUrl . "&type=" . $type);
	exit;
} else if ($mode == "" && $mainmode == "deletepending") {
	header("Location: ./Form_ReWorkerSearchPending.php?type=" . $type);
	exit;
} else if ($mode == "cancel") {
	header("Location: ./Form_ReWorker.php?message=" . $messageUrl . "&type=" . $type);
	exit;
} else if ($mode == "" && $mainmode == "search") {
	if ($EditAllow == 1)
		header("Location: ./Form_ReWorkerSearch.php?PMode=1");
	else
		header("Location: ./Form_ReWorkerSearch.php?PMode=0&message=" . $messageUrl);
	exit;
} else if ($mode == "loadData" || $mode == "loadData2" || $mode == "loadNewData" || $mode == "loadNewData2") {
	header("Location: ./Form_ReWorker.php?message=" . $messageUrl . "&type=" . $type . "&txtRWId=" . $SRWId);
	exit;
}

$return_arr = array();
$row_array = array();
$row_array['message'] = $messageUrl;
$row_array['transid'] = $SRWId;
array_push($return_arr, $row_array);
echo json_encode($return_arr);

function explodewordrequest($date)
{
	$trim = explode('/', $date);
	$trim = "$trim[2]" . "-" . "$trim[1]" . "-" . "$trim[0]";

	return $trim;
}

function get_nextsequence_belongsToGroup_Adjustment($tr_date, $SeqField, $belongsToGroup, $connection, $cashtypecode, $journaltype, $project_code, $costcent_code, $accesscycle_id, $childtype)
{
	if ($tr_date == '') $tr_date = 'NOW()';

	$Module_ReferenceByBelongsToGroup  = getCompanyConditionsvalue('Module_ReferenceByBelongsToGroup', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$Module_ReferenceByProject = getCompanyConditionsvalue('Module_ReferenceByProject', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$Module_ReferenceByCostcenter = getCompanyConditionsvalue('Module_ReferenceByCostcenter', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection);
	$ReferenceByCashtype = getCycleConditionsvalue('Reference_ByCashtype', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection, $accesscycle_id, NULL);

	$where = " and ifnull(CashType_Code,'') = ''";
	if ($cashtypecode != '' && $ReferenceByCashtype == 1) $where = " and upper(CashType_Code) = Upper('$cashtypecode')";
	if ($Module_ReferenceByBelongsToGroup == 1) $where = $where . " and ifnull(belongtogrp,0) = '$belongsToGroup'";
	if ($Module_ReferenceByProject == 1) $where = $where . " and upper(project_code) = Upper('$project_code')";
	if ($Module_ReferenceByCostcenter == 1) $where = $where . " and upper(CostCent_Code) = Upper('$costcent_code')";
	$where = $where . " and ifnull(ChildJour_type,'') = '$childtype'";

	$query = "Select Count(*) From cashtype where DATE_FORMAT(" . $tr_date . ",'%Y-%m-%d %h:%i:%s') between startdate and enddate and Journal_Type='$journaltype'" . $where;
	$result1 = mysqli_query($connection, $query) or die(mysqli_error($connection));
	$row = mysqli_fetch_row($result1);

	if ($row[0] == 0) {
		$belongsToGroupSql = ($belongsToGroup == '' || $Module_ReferenceByBelongsToGroup == 0) ? "NULL" : $belongsToGroup;
		$projectCodeSql    = ($project_code == '' || $Module_ReferenceByProject == 0) ? "NULL" : "'" . $project_code . "'";
		$costcentCodeSql   = ($costcent_code == '' || $Module_ReferenceByCostcenter == 0) ? "NULL" : "'" . $costcent_code . "'";
		$journaltypeSql    = ($journaltype == '') ? "NULL" : "'" . $journaltype . "'";
		$childtypeSql      = ($childtype == '') ? "NULL" : "'" . $childtype . "'";

		$query = "Insert Into cashtype (" . $SeqField . ",belongtogrp, CashType_Code,project_code,CostCent_Code,startdate, enddate,Journal_Type,ChildJour_type)
		                            value(1,$belongsToGroupSql, '$cashtypecode', $projectCodeSql,$costcentCodeSql, concat(year($tr_date),'-01-01 00:00:00'), concat(year($tr_date),'-12-31 23:59:59'), $journaltypeSql, $childtypeSql)";
		mysqli_query($connection, $query) or die(mysqli_error($connection));
	} else {
		$query = " Update cashtype Set " . $SeqField . "=LAST_INSERT_ID(ifnull(" . $SeqField . ",0)+1) Where DATE_FORMAT($tr_date,'%Y-%m-%d %h:%i:%s') between startdate and enddate and Journal_Type='$journaltype' " . $where;
		mysqli_query($connection, $query) or die(mysqli_error($connection));
	}

	$query = " SELECT " . $SeqField . " from cashtype Where DATE_FORMAT($tr_date,'%Y-%m-%d %h:%i:%s') between startdate and enddate and Journal_Type='$journaltype' " . $where;
	$result1 = mysqli_query($connection, $query) or die(mysqli_error($connection));
	$row = mysqli_fetch_row($result1);

	$NextValue = $row[0];
	if ($NextValue == '')
		$NextValue = 1;

	return $NextValue;
}

function GetSQLValueString($theValue, $theType, $connection = null)
{
	if ($connection === null) $connection = $GLOBALS['connection'];
	$theValue = trim($theValue);
	$theValue = mysqli_real_escape_string($connection, $theValue);

	switch ($theType) {
		case "text":
			$theValue = ($theValue != "") ? "'" . $theValue . "'" : "Null";
			break;
		case "long":
		case "int":
			$theValue = ($theValue != "") ? intval($theValue) : "Null";
			break;
		case "double":
			$theValue = ($theValue != "") ? "'" . doubleval($theValue) . "'" : "Null";
			break;
		case "date":
			$theValue = ($theValue != "") ? "'" . $theValue . "'" : "Null";
			break;
	}
	return $theValue;
}

function sendmail($Subject, $Body, $emails, $SPreqId, $connection)
{
	$recipients = "";

	require 'PHPMailer-master/class.phpmailer.php';

	$query_mailsetup = "select hostname,mailagent,port,SenderEmail,ReceiverEmail,password from configurationemail";
	$result_mailsetup = mysqli_query($connection, $query_mailsetup);
	$row_setup = mysqli_fetch_row($result_mailsetup);
	$hostname = $row_setup[0];
	$port = $row_setup[2];
	$sender = $row_setup[3];
	$pswd = $row_setup[5];

	$mail = new PHPMailer;
	$mail->IsSMTP();
	$mail->Host = $hostname;
	$mail->SMTPAuth = true;
	$mail->Username = $sender;
	$mail->Password = $pswd;
	$mail->SMTPSecure = 'tls';
	$mail->From = $sender;
	$mail->WordWrap = 50;
	$mail->Body    =  $Body;
	$mail->IsHTML(true);
	$mail->Subject = $Subject;
	$mail->SMTPDebug = 1;
	$mail->Port = $row_setup[2];

	$emailtechs = explode(';', $emails);
	foreach ($emailtechs as $emailtech) {
		$mail->AddAddress($emailtech, '');
		$recipients = $recipients . " $emailtech,";
	}

	if (!$mail->Send()) {
		$error = $mail->ErrorInfo;
		return false;
	}

	return true;
}

function Calculate_MasterAmounts($PId, $PRate, $PRate1, $PRate2, $connection)
{
	$error = '';
	$vAdjTotalCost      = 0;
	$vAdjTotalCostBase1 = 0;
	$vAdjTotalCostBase2 = 0;

	$sub_query = " Select ifNull(Sum(ifNull(AdjustmentDt_Quantity,0)*ifNull(AdjustmentDt_Price,0)),0) As TotalCost  " .
		" From Temp_AdjustmentDt " .
		" Where Adjustment_ID = " . $PId;
	$sub_result = selectData($connection, $sub_query);

	$vAdjTotalCost       = $sub_result[0];

	$TOTQUERY = " select sum(AdjustmentDt_Quantity * AdjustmentDt_PriceBase1),sum(AdjustmentDt_Quantity *  AdjustmentDt_PriceBase2) from temp_adjustmentdt where adjustment_id = " . $PId;
	$TOT_result = selectData($connection, $TOTQUERY);
	if (isset($TOT_result[0]) && abs($TOT_result[0]) > 0) 	$vAdjTotalCostBase1  = $TOT_result[0];
	else $vAdjTotalCostBase1 = 0;
	if (isset($TOT_result[1]) && abs($TOT_result[1]) > 0)  $vAdjTotalCostBase2  = $TOT_result[1];
	else $vAdjTotalCostBase2 = 0;

	fbegin($connection);

	$sub_query1 = " UPDATE Temp_Adjustment SET " .
		" Adjustment_Amount = $vAdjTotalCost, Adjustment_AmountBase1 = $vAdjTotalCostBase1, " .
		" Adjustment_AmountBase2 = $vAdjTotalCostBase2 " .
		" WHERE Adjustment_ID = " . $PId;

	$sub_result1 = mysqli_query($connection, $sub_query1);
	if ($sub_result1) {
		fcommit($connection);  
	} else {
		$message  = mysqli_error($connection);
		$error = 'Error In Function Calculate_MasterAmounts: ' . $message;
		frollback($connection);
	}

	return $error;
}