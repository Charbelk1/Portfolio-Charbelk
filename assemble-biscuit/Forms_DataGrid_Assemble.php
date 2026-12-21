<?php

session_start();
header("Content-type: text/html; charset=" . $_SESSION['encodingmode']);
if (!function_exists('ConvertCurrency')) {
	function ConvertCurrency($FromCurr, $ToCurr, $FromDate, $Amount, $connection)
	{
		$query = "SELECT ifNull(convertcurfunc('" . $FromCurr . "', '" . $ToCurr . "', '" . $FromDate . "', 0, 0, '', '', ifNull($Amount,0)),0) From Dual ";
		$result = selectData($connection, $query);
		//echo $query;
		return	$result[0];
	}  
}
 
if (!empty($_GET["action"])) {
	$dftorderby   = @$_GET["dftorderby"];
	$action 	  = @$_GET["action"];
	$orderby 	  = @$_GET["orderby"];
	$morelines	  = @$_GET["morelines"];
	$startrange   = @$_GET["startrange"];
	$perpage 	  = @$_GET["perpage"];
	$totalrows    = @$_GET["totalrows"];
	$direction    = @$_GET["direction"];
	$filepath     = @$_GET["filepath"];
	$transid      = @$_GET["transid"];
	$transdtid    = @$_GET["transdtid"];
	$form      	  = @$_GET["form"];



	include("config.inc.php");
	include("Functions_Sales.php");
	include("Functions_UserAccess.php"); // initFormLanguageUI for the grid/summary labels (same includes as Forms_DataGrid_Delivery.php)

	$connection = @mysqli_connect($config['dbServer'], $config['dbUser'], $config['dbPass']) or die("Could not connect to DB");
	mysqli_select_db($connection, $_SESSION['dbName']) or die("Could not find DB");

	if ($_SESSION['encodingmode'] == 'utf8' || $_SESSION['encodingmode'] == 'utf-8') {
		mysqli_query($connection, "SET NAMES 'utf8'");
		mysqli_query($connection, 'SET CHARACTER SET utf8');
		mysqli_set_charset($connection, 'utf8');
	}
$PRODDIV = proddiv_boot($connection, array('production' => array('transid')));


	//echo $_SESSION['dbName']."<br>";


	if ($form == 'ASS') {
		ShowAssembleDtGrid($connection, $form, $transid, $_SESSION['gass_parameters'], $_SESSION['gass_arrayaccess'], $dftorderby, $action, $orderby, $morelines, $startrange, $perpage, $totalrows, $direction);
	} else if ($form == 'ASS-TOT') {
		ShowAssembleTotals($connection, $transid, $_SESSION['gass_parameters'], $_SESSION['gass_arrayaccess']);
	}
}


function ShowAssembleDtGrid($connection, $form, $PPrdId, $arrayparams, $arrayaccess, $dftorderby, $action, $orderby, $morelines, $startrange, $perpage, $totalrows, $direction)
{

	$Module_Pack 				= $arrayparams['Module_Pack'];
	$Module_DoubleUnit 			= $arrayparams['Module_DoubleUnit'];
	$Module_ProjectDt 			= $arrayparams['Module_ProjectDt'];
	$Module_CostCenterDt 		= $arrayparams['Module_CostCenterDt'];
	$Module_Project 			= $arrayparams['Module_Project'];
	$Module_CostCenter 			= $arrayparams['Module_CostCenter'];
	$Module_RestrictProjCost 	= $arrayparams['Module_RestrictProjCost'];
	$Module_RestrictCost 		= $arrayparams['Module_RestrictCost'];
	$ShowCostCentLayout 		= $arrayparams['ShowCostCentLayout'];
	$ShowProjectLayout	 		= $arrayparams['ShowProjectLayout'];
	$Module_SerialNo 			= $arrayparams['Module_SerialNo'];
	$Module_ExpireDate 			= $arrayparams['Module_ExpireDate'];

	$SetupDftWareHouse 			= $arrayparams['SetupDftWareHouse'];
	$defaultwarehouse  			= $arrayparams['defaultwarehouse'];
	$FI_ShowCostPrice  			= $arrayparams['FI_ShowCostPrice'];

	$DecimalBase 				= $arrayparams['DecimalBase'];
	$Base1 						= $arrayparams['Base1'];
	$Base2 						= $arrayparams['Base2'];

	$txtDate         			= $arrayparams['txtDate'];
	$txtCurrCode     			= $arrayparams['txtCurrCode'];
	$DisableIdeal    			= $arrayparams['DisableIdeal'];
	$actionmode    				= $arrayparams['actionmode'];

	$ShowStage 					= $arrayparams['ShowStage'];
	$ShowAdditions 				= $arrayparams['ShowAdditions'];

	$Module_Heatno 				= $arrayparams['Module_Heatno'];

	// Module_BiscuitPacking: Unit KG / Coefficient / Total KG columns (ported from the PHP5 grid)
	$Module_BiscuitPacking 		= isset($arrayparams['Module_BiscuitPacking']) ? $arrayparams['Module_BiscuitPacking'] : 0;
	$bpUnit2 					= ($Module_BiscuitPacking == 1 && !empty($arrayparams['showUnit2']));
	$Actual_Zero 				= $arrayparams['Actual_Zero'];

	if ($PPrdId != '') {
		$sub_query = " Select Date_Format(Production_Date,'%d/%m/%Y') As Production_Date, Production.Currency_Code " .
			" From Temp_Production As Production " .
			" Where Production_ID = " . $PPrdId;
		$sub_result = selectData($connection, $sub_query);
		$txtDate 	 = $sub_result[0];
		$txtCurrCode = $sub_result[1];
	}

	/* ===================== Grid labels (same pattern as Forms_DataGrid_Delivery.php) ===================== */
	$FieldArray = array();
	$FieldArray['asmgitemcodepacked']['FieldLabel'] = 'Item Code Packed';
	$FieldArray['asmgitemcode']['FieldLabel']       = 'Item Code';
	$FieldArray['asmgdesc']['FieldLabel']           = 'Description';
	$FieldArray['asmgwarehouse']['FieldLabel']      = 'Warehouse';
	$FieldArray['asmgstage']['FieldLabel']          = 'Stage';
	$FieldArray['asmgheatno']['FieldLabel']         = 'HeatNo';
	$FieldArray['asmgunit1']['FieldLabel']          = 'Unit1';
	$FieldArray['asmgidealqty']['FieldLabel']       = 'Recipe Qty';
	$FieldArray['asmginitialqty']['FieldLabel']     = 'Initial Qty';
	$FieldArray['asmgaddition']['FieldLabel']       = 'Addition';
	$FieldArray['asmgactualqty']['FieldLabel']      = 'Actual Qty';
	$FieldArray['asmgqtyexists']['FieldLabel']      = 'Qty Exists';
	$FieldArray['asmgdifference']['FieldLabel']     = 'Difference';
	$FieldArray['asmgcostprice']['FieldLabel']      = 'Cost Price';
	$FieldArray['asmgactualtotal']['FieldLabel']    = 'Actual Total';
	$FieldArray['asmgidealtotal']['FieldLabel']     = 'Recipe Total';
	$FieldArray['asmgproject']['FieldLabel']        = 'Project';
	$FieldArray['asmgcostcenter']['FieldLabel']     = 'Costcenter';
	$FieldArray['asmgbatchno']['FieldLabel']        = 'Batch No';
	$FieldArray['asmgexpiredate']['FieldLabel']     = 'Expire Date';
	$FieldArray['asmgremark']['FieldLabel']         = 'Remark';
	// row actions / popups (caption-only)
	$FieldArray['asmgdeleterecord']['FieldLabel']   = 'Delete Record';
	$FieldArray['asmgclearrecord']['FieldLabel']    = 'Clear Record';
	$FieldArray['asmgsubmitrecord']['FieldLabel']   = 'Submit Record';
	$FieldArray['asmgshowdetails']['FieldLabel']    = 'Show Details';
	$FieldArray['asmgselectitem']['FieldLabel']     = 'Select Item';
	$FieldArray['asmgselectitemopt']['FieldLabel']  = 'Select Item Option';
	$FieldArray['asmgselectwh']['FieldLabel']       = 'Select Warehouse';
	$FieldArray['asmgselectheatno']['FieldLabel']   = 'Select HeatNo';
	$FieldArray['asmgselectproject']['FieldLabel']  = 'Select Project';
	$FieldArray['asmgselectcostcent']['FieldLabel'] = 'Select Costcenter';
	$FieldArray['asmgselectbatchno']['FieldLabel']  = 'Select Batch No';
	$FieldArray['asmgexistqty']['FieldLabel']       = 'Existing Qty';
	$FieldArray['asmgbookingqty']['FieldLabel']     = 'Booking Qty';
	$FieldArray['asmgavailqty']['FieldLabel']       = 'Available Qty';
	$FieldArray['asmgexistunit2qty']['FieldLabel']  = 'Existing Unit2Qty';
	$FieldArray['asmgclose']['FieldLabel']          = 'Close';
	$FieldArray['asmgunit2']['FieldLabel']          = 'Unit KG';
	$FieldArray['asmgunit2val']['FieldLabel']       = 'Coefficient';
	$FieldArray['asmgunit2qty']['FieldLabel']       = 'Total KG';
	if (function_exists('initFormLanguageUI')) initFormLanguageUI('Production', $_SESSION['dbLabel'], $connection, $FieldArray);


	//Initializations

	$ClassE = 'grid_roundedtext1';
	$ClassI = 'grid_roundedtext2';

	$filepath = 'Forms_DataGrid_Assemble.php';

	$i = 0;
	$k = 0;

	if ($startrange == '') $startrange = 0;
	if ($perpage == '')	 $perpage = 100;
	if ($orderby == '')	 $orderby = $dftorderby;
	if ($morelines == '')	 $morelines = 1;

	if ($action == 'COR' || $direction == '') {
		if ($direction == 'asc') $direction = 'desc';
		else if ($direction == 'desc') $direction = 'asc';
		else $direction = 'asc';
	}

	$columnsarray = array("itemcode", "itemdescription", "warehousecode");

	if ($Module_Heatno == 1)
		array_push($columnsarray, "HeatNo");

	if ($ShowAdditions == 1) {
		array_push($columnsarray, "prddtinitialquantity");
		array_push($columnsarray, "prddtaddquantity");
	}
	array_push($columnsarray, "prddtquantity");



	if ($DisableIdeal == 0) {
		//array_push($columnsarray, 'prddtwaste');
	}
	array_push($columnsarray, 'costprice');



	if ($DisableIdeal == 0) {
		array_push($columnsarray, 'prddttotalideal');
	}

	if ($Module_ProjectDt == 1 && $ShowProjectLayout == 1) {
		array_push($columnsarray, 'projectcodedt');
	}
	if ($Module_CostCenterDt == 1 && $ShowCostCentLayout == 1) {
		array_push($columnsarray, 'costcentcodedt');
	}
	if ($Module_ExpireDate == 1) {
		array_push($columnsarray, 'batchno');
		array_push($columnsarray, 'expiredate');
	}
	array_push($columnsarray, 'remarkdt');


	$columnsarrayall = array(
		"itemcode", "itemdescription", "warehousecode", "prddtquantity", "prddtidealqty", "prddtwastecalc", "prddtwaste", "costprice", "prddttotal",
		"prddttotalideal", "projectcodedt", "costcentcodedt", "expiredate", "batchno", "remarkdt", "prddtid", "existingqty", "bookingqty", "availableqty",
		"itemunit1", "itemvat", "itemexpire", "itemunitcoef"
	);
	$orderbyarray = array("ProductionDt.Item_CodePacked", "Items.Item_Code", "Items.Item_Description", "ProductionDt.Warehouse_Code", "Items.Item_UnitSalesDesc");

	for ($j = 1; $j <= count($orderbyarray); $j++) {

		$index = array_search($orderby, $orderbyarray);
		$index += 1;

		$orderimg = 'orderimg' . $index;

		if (in_array($orderby, $orderbyarray) && $direction == 'asc')
			$$orderimg = "<img src='img/asc-2.png' name='w' width='10'  height='10' class='grid-order-icon'>";
		else if (in_array($orderby, $orderbyarray) && $direction == 'desc')
			$$orderimg = "<img src='img/desc-2.png' name='w' width='10'  height='10' class='grid-order-icon'>";
		else
			$$orderimg = "";
	}


	$columnslist = implode(',', $columnsarray);

	$columnslistall = implode(',', $columnsarrayall);


	$TableWidth = 1185;
	//if ($Module_SerialNo == 1)     $TableWidth += 20;
	if ($Module_Pack == 1)         $TableWidth += 125;
	if ($DisableIdeal == 0)	       $TableWidth += 330;
	//if ($Module_SerialNo == 1)     $TableWidth += 50;
	if ($Module_ProjectDt == 1 && $ShowProjectLayout == 1)    $TableWidth += 160;
	if ($Module_CostCenterDt == 1 && $ShowCostCentLayout == 1) $TableWidth += 160;
	if ($Module_ExpireDate == 1)   $TableWidth += 170;
	if ($ShowStage == 1) $TableWidth += 90;
	if ($ShowAdditions == 1) $TableWidth += 160;
	$TableWidthStyle = 'width:' . $TableWidth . 'px;';

	// $widthTable: px sum of the .grid-col-* tier of every visible column (same convention as
	// Forms_DataGrid_Delivery.php). Base = 3 leading action cols + Item Code + Description + Warehouse
	// + Unit1 + Actual Qty + Qty Exists + fluid Remark floor.
	$widthTable = (25 * 3) + 160 + 160 + 115 + 75 + 90 + 90 + 200;
	if ($Module_Pack == 1) $widthTable += 160;
	if ($ShowStage == 1) $widthTable += 90;
	if ($Module_Heatno == 1) $widthTable += 160;
	if ($DisableIdeal == 0) $widthTable += 90 + 90;
	if ($ShowAdditions == 1) $widthTable += 90 + 90;
	if ($FI_ShowCostPrice == 1) {
		$widthTable += 90 + 100;
		if ($DisableIdeal == 0) $widthTable += 100;
	}
	if ($Module_ProjectDt == 1 && $ShowProjectLayout == 1) $widthTable += 160;
	if ($Module_CostCenterDt == 1 && $ShowCostCentLayout == 1) $widthTable += 160;
	if ($Module_ExpireDate == 1) $widthTable += 100 + 100;
	if ($bpUnit2) $widthTable += 3 * 90;

	echo "<div id='container' class='grid-container-relative'>";
	echo "	<div id='Loader' class=''></div>";
	echo " 	<div id='grid_headerDiv' class='grid_headerDiv'>";
	echo "	<div id='tablespan' class='table-responsive'>
			<table class='table table-bordered table-striped grid-fixed-cols' id='grid_datatable' style='width:100%;min-width:{$widthTable}px'>";

	echo "<thead><tr class='grid-header-row'>";
	echo "  <th class='grid-header-cell grid-col-xxxs'><span class='grid-header-label'>&nbsp;</span></th>";
	echo "  <th class='grid-header-cell grid-col-xxxs'><span class='grid-header-label'>&nbsp;</span></th>";
	echo "  <th class='grid-header-cell grid-col-xxxs'><span class='grid-header-label'>&nbsp;</span></th>";

	/*if ($Module_SerialNo == 1) {
			echo"  <th width='25px;' align='center'><span>&nbsp;</span></th>";
		}*/

	if ($Module_Pack == 1)
		echo "  <th class='grid-header-cell grid-col-lg' onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $PPrdId . "', 'datagrid', 1, '" . $dftorderby . "', 'COR','ProductionDt.Item_CodePacked','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');\"><span class='grid-header-label'>" . $FieldArray['asmgitemcodepacked']['FieldLabel'] . $orderimg1 . "</span></th>";

	echo "  <th class='grid-header-cell grid-col-lg' onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $PPrdId . "', 'datagrid', 1, '" . $dftorderby . "', 'COR','Items.Item_Code','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');\"><span class='grid-header-label'>" . $FieldArray['asmgitemcode']['FieldLabel'] . $orderimg2 . "</span></th>";
	echo "  <th class='grid-header-cell grid-col-lg' onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $PPrdId . "', 'datagrid', 1, '" . $dftorderby . "', 'COR','Items.Item_Description','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');\"><span class='grid-header-label'>" . $FieldArray['asmgdesc']['FieldLabel'] . $orderimg3 . "</span></th>";
	echo "  <th class='grid-header-cell grid-col-md' onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $PPrdId . "', 'datagrid', 1, '" . $dftorderby . "', 'COR','ProductionDt.Warehouse_Code','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');\"><span class='grid-header-label'>" . $FieldArray['asmgwarehouse']['FieldLabel'] . $orderimg4 . "</span></th>";

	if ($ShowStage == 1)
		echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgstage']['FieldLabel'] . "</span></th>";
	if ($Module_Heatno == 1)
		echo "  <th class='grid-header-cell grid-col-lg' onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $PPrdId . "', 'datagrid', 1, '" . $dftorderby . "', 'COR','ProductionDt.ProductionDt_Heatno','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');\"><span class='grid-header-label'>" . $FieldArray['asmgheatno']['FieldLabel'] . "</span></th>";


	echo "  <th class='grid-header-cell grid-col-unit' onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $PPrdId . "', 'datagrid', 1, '" . $dftorderby . "', 'COR','Items.Item_UnitSalesDesc','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');\"><span class='grid-header-label'>" . $FieldArray['asmgunit1']['FieldLabel'] . $orderimg5 . "</span></th>";


	if ($DisableIdeal == 0) echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgidealqty']['FieldLabel'] . "</span></th>";
	if ($ShowAdditions == 1) {
		echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmginitialqty']['FieldLabel'] . "</span></th> ";
		echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgaddition']['FieldLabel'] . "</span></th> ";
	}
	echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgactualqty']['FieldLabel'] . "</span></th> ";
	if ($bpUnit2) {
		echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgunit2']['FieldLabel'] . "</span></th>";
		echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgunit2val']['FieldLabel'] . "</span></th>";
		echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgunit2qty']['FieldLabel'] . "</span></th>";
	}
	echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgqtyexists']['FieldLabel'] . "</span></th> ";

	if ($DisableIdeal == 0) {
		echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgdifference']['FieldLabel'] . "</span></th>";
		//echo "  <th width='75px;' align='center'><span>Actual Waste</span></th>";
	}

	/*if ($Module_SerialNo == 1) {
			echo"  <th width='55px;' align='center'><span>S/N Bal</span></th>";
		}*/

	if ($FI_ShowCostPrice == 1) {
		echo "  <th class='grid-header-cell grid-col-xs'><span class='grid-header-label'>" . $FieldArray['asmgcostprice']['FieldLabel'] . "</span></th>";
		echo "  <th class='grid-header-cell grid-col-sm-plus'><span class='grid-header-label'>" . $FieldArray['asmgactualtotal']['FieldLabel'] . "</span></th>";

		if ($DisableIdeal == 0) {
			echo "  <th class='grid-header-cell grid-col-sm-plus'><span class='grid-header-label'>" . $FieldArray['asmgidealtotal']['FieldLabel'] . "</span></th>";
		}
	}

	if ($Module_ProjectDt == 1 && $ShowProjectLayout == 1) {
		echo "  <th class='grid-header-cell grid-col-lg'><span class='grid-header-label'>" . $FieldArray['asmgproject']['FieldLabel'] . "</span></th>";
	}
	if ($Module_CostCenterDt == 1 && $ShowCostCentLayout == 1) {
		echo "  <th class='grid-header-cell grid-col-lg'><span class='grid-header-label'>" . $FieldArray['asmgcostcenter']['FieldLabel'] . "</span></th>";
	}

	if ($Module_ExpireDate == 1) {
		echo "  <th class='grid-header-cell grid-col-sm-plus'><span class='grid-header-label'>" . $FieldArray['asmgbatchno']['FieldLabel'] . "</span></th>";
		echo "  <th class='grid-header-cell grid-col-sm-plus'><span class='grid-header-label'>" . $FieldArray['asmgexpiredate']['FieldLabel'] . "</span></th>";
	}

	echo "  <th class='grid-header-cell grid-col-fluid'><span class='grid-header-label'>" . $FieldArray['asmgremark']['FieldLabel'] . "</span></th>";
	echo "</tr></thead>";

	echo "<input type='hidden' name='SelectedRec' id='SelectedRec' value='$SelectedRec'>
			 <input type='hidden' name='SelectedRecColor' id='SelectedRecColor' value='$SelectedRecColor'>
			 <input type='hidden' name='ModRec_G1' id='ModRec_G1' value='$ModRec_G1'>";




	if ($PPrdId != '') {

		$TotalQty = 0;
		$i_nonstock  = 0;
		$i_zeroprice = 0;
		$i_minprice  = 0;
		$i_unitcoef  = 1;
		$i_expire    = 0;

		$query = " Select ProductionDt.ProductionDt_ID, ProductionDt.Item_CodePacked, ProductionDt.Item_code, Item_Description, ProductionDt.Warehouse_Code, " .
			" ProductionDt_Remark, round(ProductionDt_Quantity," . $DecimalBase . ") as ProductionDt_Quantity, round(ProductionDt_IdealQty," . $DecimalBase . ") as ProductionDt_IdealQty, Round(ProductionDt_Cost, " . $DecimalBase . "), ProductionDt_CostBase1, ProductionDt_CostBase2, " .
			" round(ifNull(ProductionDt_IdealQty,0) - ifNull(ProductionDt_Quantity,0)," . $DecimalBase . ") As ProductionDtWasteCalc, round(ProductionDt_Waste," . $DecimalBase . ") as ProductionDt_Waste, " .
			" Round((ProductionDt_Quantity*ProductionDt_Cost), " . $DecimalBase . ") As TotalActual, " .
			" Round((ProductionDt_IdealQty*ProductionDt_Cost), " . $DecimalBase . ") As TotalIdeal, " .
			" ifNull(item_withserialno,0) As ItemWithSerialNo, Count(Temp_Purchasesserialno.SerialNo_Code) As CountSerialNo, Item_UnitSalesDesc, " .
			" Date_Format(ProductionDt_ExpireDate,'%d/%m/%Y') As ProductionDt_ExpireDate, ProductionDt_BatchNo, ProductionDt.Project_code, " .
			" ProductionDt.CostCenter_Code, ifNull(ProductionDt_Checked,1) as ProductionDt_Checked, productionDt_heatNo, productiondt_stage as item_stage, " .
			" round(productiondt_initialQty," . $DecimalBase . ") as productiondt_initialQty, 
			 round(productiondt_addition," . $DecimalBase . ") as productiondt_addition, productiondt_stage, productiondt_oldItem, InsertedDetail " . ($bpUnit2 ? ", productiondt_ItemUnit2, productiondt_ItemUnit2Qty, productiondt_ItemUnit2Val " : "") .
			" From Temp_ProductionDt As ProductionDt Left Join Items on ProductionDt.Item_code = Items.Item_code " .
			" Left Join Temp_Purchasesserialno on ProductionDt.ProductionDt_ID = Temp_Purchasesserialno.PurchaseDt_ID " .
			" And Temp_Purchasesserialno.Journal_Type = 'PD' " .
			" And Temp_Purchasesserialno.PurchaseDt_ID Is Not Null " .
			" Where ProductionDt.Production_ID = " . $PPrdId .
			" Group By  ProductionDt.ProductionDt_ID " .
			" Order By $orderby $direction ";

		//echo $query;

		$result = mysqli_query($connection, $query);
		$totalrows = mysqli_num_rows($result);

		$query = $query . " limit " . $startrange . "," . $perpage;
		$resultdt = mysqli_query($connection, $query);


		while ($rowsdt = mysqli_fetch_array($resultdt)) {

			$recno = $i + 1;
			$k = $k + 1;

			if ($i % 2 == 0) $bgcolor = 'grid-row-even';
			else $bgcolor = 'grid-row-odd';

			$TextColor = 'style7';

			$productiondt_heatno[$i] = $rowsdt[23];

			$sub_query = " SELECT ifNull(Item_Pack, 0), ifNull(item_zeroPrice, 0), Item_UnitSalesDesc, Item_UnitPurchaseDesc, ifNull(Item_Unit,1), ifNull(Item_NonStock, 0), ifNull(Item_MinimumPrice, 0), ifNull(Item_Expire,0), ifNull(item_withserialno,0) " .
				" FROM Items " .
				" WHERE Items.Item_Code = '" . $rowsdt[2] . "'";

			//echo "<br><br>".$sub_query;
			$sub_result = selectData($connection, $sub_query);
			$i_pack       = $sub_result[0];
			$i_zeroprice  = $sub_result[1];
			$i_unit1      = $sub_result[2];
			$i_unit2 	  = $sub_result[3];
			$i_unitcoef	  = $sub_result[4];
			$i_nonstock   = $sub_result[5];
			$i_minprice   = $sub_result[6];
			$i_expire	  = $sub_result[7];
			$i_withserial = $sub_result[8];


			$txtItemWithSerial[$i] = $i_withserial;
			$txtItemUnitCoef[$i]   = $i_unitcoef;
			$txtItemExpire[$i]     = $i_expire;




			//Checking For Difference Btw Qty and Count SerialNo (row marked in red, as Forms_DataGrid_Delivery.php)
			$RecClass = '';
			if (($rowsdt[6] != $rowsdt[16] && $rowsdt[15] != 0 && $Module_SerialNo == 1) || ($rowsdt[6] == 0 && $rowsdt[15] != 0 && $Module_SerialNo == 1) || ($rowsdt[6] == 0)) {
				$RecClass = ' grid-row-error';
			}

			$KeyDown   = 'onkeydown="return dokey(event,this,' . $i . ',\'' . $columnslist . '\',\'imgSubmit[' . $i . ']\')"';


			$SelRecord = 'R' . $k;
			$$SelRecord = $rowsdt[0];
			echo "<tr id='CurRec$i' class='$bgcolor table-focus-g1'>";
			// Keep checkbox hidden inside the row-number cell for existing posting scripts.
			echo "<td class='grid-action-cell$RecClass'>$recno<input type='checkbox' hidden name='$SelRecord' id='$SelRecord' value='" . $$SelRecord . "' onclick='UnSelectRecord();' ";
			if ((float)$rowsdt[6] > 0) echo "checked />";
			else echo "/>";
			echo "</td>";
			echo "<td class='grid-action-cell'><img src='img/delete.png' class='grid-action-img' onMouseOver=\"style.cursor='pointer'\" onclick=\"DeleteRecordGrid('" . $filepath . "','" . $form . "', '" . $PPrdId . "','" . $rowsdt[0] . "','" . $i . "','" . $dftorderby . "','" . $orderby . "','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $direction . "');return false;\" title='" . $FieldArray['asmgdeleterecord']['FieldLabel'] . "'  ></td>";
			echo "	<td class='grid-action-cell'><input type='button' id='imgSubmit[$i]' class='grid-action-img' onclick=\"SubmitRecordGrid('" . $i . "','" . $filepath . "', '" . $form . "', '" . $PPrdId . "', '" . $dftorderby . "','" . $orderby . "','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $direction . "',$Module_RestrictProjCost,$Module_RestrictCost,$Module_Project,$Module_CostCenter,$Module_ExpireDate,$Module_SerialNo); return false;\" title='" . $FieldArray['asmgsubmitrecord']['FieldLabel'] . "' style='cursor:pointer; outline:none; border:0px; background:url(img/confirm-1.png) no-repeat center / contain;' ></td>";

			// If ItemWithSerialNo True And ModuleSerialNo True
			/*if ($rowsdt[15] == 1 && $Module_SerialNo == 1) {
					echo "	<td width='25px;' align='center' valign='center'><img src='img/button_addserial.png' onMouseOver=\"style.cursor='hand'\" onclick=\"AddSerialNo('".$rowsdt[0]."','".htmlentities($rowsdt[2])."','".$rowsdt[6]."','".$rowsdt[4]."')\" title='Add Serial Nos'  ></td>";
				}
				else if ($rowsdt[15] == 0 && $Module_SerialNo == 1) {
					echo "	<td width='25px;' align='center' valign='center'>&nbsp;</td>";
				}*/

			$Qry_QtyBookTemp = "SELECT ifnull(QtyBooking_Temp('" . $rowsdt[2] . "', '" . $rowsdt[4] . "', '" . insertMySQLDate($txtDate) . "', $rowsdt[0]),0) ";
			$result = selectData($connection, $Qry_QtyBookTemp);
			if ($result[0] < 0) {
				$result[0] = 0;
			}
			$min_book_qty = $result[0];

			$Qry_QtyExists = " SELECT ifnull(QtyExists('" . $rowsdt[2] . "', '" . $rowsdt[4] . "', '" . insertMySQLDate($txtDate) . "', $rowsdt[0], 'DI', '', ''),0) As QtyExists ";
			$result = selectData($connection, $Qry_QtyExists);
			$min_exists_qty = $result[0];
			//echo $Qry_QtyExists;

			$Qry_Unit2QtyExists = " SELECT ifnull(Unit2QtyExists('" . $rowsdt[2] . "', '" . $rowsdt[4] . "', '" . insertMySQLDate($txtDate) . "', $rowsdt[0], 'DI', '', ''),0) As QtyExists ";
			$result = selectData($connection, $Qry_Unit2QtyExists);
			$min_exists_unit2qty = $result[0];
			//echo $Qry_Unit2QtyExists;

			$Qry_QtyAvailable = " Select QtyExistsWSorder_Temp('" . $rowsdt[2] . "', '" . $rowsdt[4] . "', '" . insertMySQLDate($txtDate) . "', $rowsdt[0], 'DI', '', '', 0) QtyExists From Dual ";
			$result = selectData($connection, $Qry_QtyAvailable);
			$min_available_qty = $result[0];
			//echo $Qry_QtyAvailable;

			$Qry_QtyInTemp = " Select ifNull(Sum(ifNull(DeliveryDt_Quantity,0)),0) FROM Temp_Deliverydt " .
				" WHERE Item_code = '" . $rowsdt[2] . "'  And  Warehouse_code = '" . $rowsdt[4] . "' And Delivery_ID = $PSaId And DeliveryDt_ID != ifNull('" . $rowsdt[0] . "',0) ";
			$result = selectData($connection, $Qry_QtyInTemp);
			$QtyTemp_DI = $result[0];


			$min_available_qty = $min_available_qty - $QtyTemp_DI;
			$min_exists_qty = $min_exists_qty - $QtyTemp_DI;
			$min_book_qty = $min_book_qty;

			$txtBookingQty[$i]    = $min_book_qty;
			$txtAvailableQty[$i]  = $min_available_qty;
			$txtExistingQty[$i]   = $min_exists_qty;
			$txtExistUnit2Qty[$i] = $min_exists_unit2qty;



			if ($Module_Pack == 1)
				echo "	<td class='grid-col-lg'><span class='" . $TextColor . "'>" . $rowsdt[1] . "</span></td>";

			echo "	<td class='grid-cell-nowrap grid-col-lg' title='" . $rowsdt[2] . "'>
							<input type='hidden' name='txtPrdDtId[$i]' id='prddtid[$i]' value='" . $rowsdt[0] . "' >
							<input type='hidden' name='txtItemVat[$i]' id='itemvat[$i]' value='$txtItemVat[$i]' >
							<input type='hidden' name='txtItemExpire[$i]' id='itemexpire[$i]' value='$txtItemExpire[$i]' >
							<input type='hidden' name='txtItemWithSerial[$i]' id='itemwithserial[$i]' value='$txtItemWithSerial[$i]' >
							<input type='hidden' name='txtItemUnitCoef[$i]' id='itemunitcoef[$i]' value='$txtItemUnitCoef[$i]' >
							<input type='hidden' name='txtExistingQty[$i]' id='existingqty[$i]' value='$txtExistingQty[$i]' >
							<input type='hidden' name='txtBookingQty[$i]' id='bookingqty[$i]' value='$txtBookingQty[$i]' >
							<input type='hidden' name='txtAvailableQty[$i]' id='availableqty[$i]' value='$txtAvailableQty[$i]' >
							<input type='hidden' name='txtOldItem[$i]' id='olditem[$i]' value='" . $rowsdt[28] . "'  maxlength='20'>
							<div class='grid-inline-control'>
								<span class='style4 grid-input-wrap'><input type='text' name='txtItemCode[$i]' id='itemcode[$i]' value='" . $rowsdt[2] . "'  maxlength='20' class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i'); GetItemCost(this.id,'costprice[$i]','getitemcost','" . $i . "','" . $txtDate . "','" . $txtCurrCode . "'); CheckLookup('chkcodeexists','items','item_code',this.value,'lstItemCode[$i]');\" onkeyup=\"AutoCompleteData(event,this.id,'itemcode[$i]','itemdescription[$i]','items');getQtyExists('$i','$rowsdt[0]');" . ($bpUnit2 ? "getUnit2Info('$i','$DecimalBase');" : '') . "\" " . $KeyDown . "></span>
								<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectitem']['FieldLabel'] . "' id='lstItemCode[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistItems(1,$i); '>
								<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectitemopt']['FieldLabel'] . "' id='lstItem[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistItemsOpt(1,$i); '>
							</div>

						</td>";

			echo "  	<td class='grid-col-lg'><div class='grid-inline-control'><span class='grid-input-wrap'><input type='text' name='txtItemDesc[$i]' id='itemdescription[$i]' value='" . $rowsdt[3] . "' class='roundedtext_amortization_small' onchange=\"CheckLookup('chkcodeexists','items','item_description',this.value,'lstItemDesc[$i]');\" " . $KeyDown . " /></span>
							<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectitem']['FieldLabel'] . "' id='lstItemDesc[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistItemsDesc(1,$i); ' style='display:none;'>
						</div></td>";
			echo "  	<td class='grid-col-md'><div class='grid-inline-control'>
							<span class='style4 grid-input-wrap'><input type='text' name='txtWarehouseCode[$i]' id='warehousecode[$i]' value='" . $rowsdt[4] . "'  maxlength='20' class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i'); CheckLookup('chkcodeexists','warehouse','warehouse_code',this.value,'lstWarehouseCode[$i]');\" onkeyup=\"AutoCompleteData(event,this.id,'warehousecode[$i]','warehousename[$i]','warehouse');\" " . $KeyDown . "   /></span>
							<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectwh']['FieldLabel'] . "' id='lstWarehouseCode[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistWarehouse($i);'>
						</div></td>";
			if ($ShowStage == 1) {
				if ($rowsdt[27] != '') $itemstage = $rowsdt[27];
				else $itemstage = $rowsdt[24];
				echo "<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='item_stage[$i]' id='item_stage[$i]' value='" . $itemstage . "'  maxlength='20' class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i'); " . $KeyDown . "  /></span></td>";
			}
			if ($Module_Heatno == 1)
				echo "  	<td class='grid-col-lg'><div class='grid-inline-control'>
							<span class='grid-input-wrap'><input type='text' name='productiondt_heatno[$i]' id='productiondt_heatno[$i]' value='" . $productiondt_heatno[$i] . "'  maxlength='20' class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i'); CheckLookup('chkcodeexists','warehouse','warehouse_code',this.value,'lstWarehouseCode[$i]');\" onkeyup=\"AutoCompleteData(event,this.id,'warehousecode[$i]','warehousename[$i]','warehouse');\" " . $KeyDown . "   /></span>
							<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectheatno']['FieldLabel'] . "' id='lstHeatNo[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistHeatNo($i);'>
						</div></td>";
			else echo "<input type='hidden' name='productiondt_heatno[$i]' id='productiondt_heatno[$i]' value='" . $productiondt_heatno[$i] . "'  maxlength='20' onchange=\"SetModRecord('ModRec_G1','$i'); CheckLookup('chkcodeexists','warehouse','warehouse_code',this.value,'lstWarehouseCode[$i]');\" onkeyup=\"AutoCompleteData(event,this.id,'warehousecode[$i]','warehousename[$i]','warehouse');\" " . $KeyDown . "   />";




			echo "	<td class='grid-col-unit'><span class='" . $TextColor . "'>" . $rowsdt[17] . "</span></td>";


			if ($DisableIdeal == 0) {
				if ($actionmode == 'loadmaterials')	$readonlyval = '';
				else 	$readonlyval = 'readonly';
				echo "  <td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtQtyIdeal[$i]' id='prddtidealqty[$i]' value='" . $rowsdt[7] . "' maxlength='20'  class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold' $readonlyval ></span></td>";
			}
			if ($ShowAdditions == 1) {
				echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtIniQty[$i]' id='prddtinitialquantity[$i]' value='" . $rowsdt[25] . "' maxlength='20' onKeyup=\"CalcAddition($DecimalBase,$i);\"  class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold'  onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " ></span></td>";

				echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtAddQty[$i]' id='prddtaddquantity[$i]' value='" . $rowsdt[26] . "' maxlength='20' onKeyup=\"CalcAddition($DecimalBase,$i);\" class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold'  onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " ></span></td>";
			}
			echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtQty[$i]' id='prddtquantity[$i]' value='" . $rowsdt[6] . "' maxlength='20'  class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold' onKeyup=\"CalcPrdDtTotal($DecimalBase,$i);setRecord('$i');" . ($bpUnit2 ? "calculateNewQuantity('$i','$DecimalBase');" : '') . "\" onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " ></span></td>";
			if ($Module_BiscuitPacking == 1) echo asm_bp_unit2_cells($i, $bpUnit2, isset($rowsdt[29]) ? $rowsdt[29] : '', isset($rowsdt[31]) ? $rowsdt[31] : '', isset($rowsdt[30]) ? $rowsdt[30] : '', $DecimalBase, $KeyDown);
			echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtQtyExists[$i]' id='prddtqtyexists[$i]' value='$txtAvailableQty[$i]' maxlength='20'  readonly class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold'></span></td>";

			if ($DisableIdeal == 0) {
				echo "  <td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtWasteCalc[$i]' id='prddtwastecalc[$i]' value='" . $rowsdt[11] . "' maxlength='20'  class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold' readonly ></span></td>";
				echo "  <input type='hidden' name='txtPrdDtWaste[$i]' id='prddtwaste[$i]' value='" . $rowsdt[12] . "' maxlength='20' onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " >";
			} else {
				echo "  <input type='hidden' name='txtPrdDtQtyIdeal[$i]' id='prddtidealqty[$i]' value='' >";
				echo "  <input type='hidden' name='txtPrdDtWasteCalc[$i]' id='prddtwastecalc[$i]' value='' >";
				echo "  <input type='hidden' name='txtPrdDtWaste[$i]' id='prddtwaste[$i]' value='' >";
			}



			/*if ($Module_SerialNo == 1) {
					echo"  <td width='55px;' align='center'><span class='".$TextColor."'>".$rowsdt[16]."</span></td>";
				}*/

			if ($FI_ShowCostPrice == 1) {
				echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtCostPrice[$i]' id='costprice[$i]' value='" . $rowsdt[8] . "' maxlength='20' onKeyup='CalcPrdDtTotal($DecimalBase,$i);' onchange=\"SetModRecord('ModRec_G1','$i');\" class='roundedtext_amortization_small grid-cell-numeric' " . $KeyDown . "  ></span></td>";
				echo "   <td class='grid-col-sm-plus'><span class='grid-single-control'><input type='text' name='txtPrdDtTotal[$i]' id='prddttotal[$i]' value='" . $rowsdt[13] . "' maxlength='20' class='roundedtext_amortization_small grid-cell-numeric' " . $KeyDown . " ></span></td>";

				if ($DisableIdeal == 0) {
					echo "   <td class='grid-col-sm-plus'><span class='grid-single-control'><input type='text' name='txtPrdDtTotalIdeal[$i]' id='prddttotalideal[$i]' value='" . $rowsdt[14] . "' maxlength='20' class='roundedtext_amortization_small grid-cell-numeric' " . $KeyDown . " ></span></td>";
				}
			}
			if ($Module_ProjectDt == 1 && $ShowProjectLayout == 1) {
				echo "<td class='grid-col-lg'><div class='grid-inline-control'><span class='grid-input-wrap'><input type='text' name='txtProjectCodeDt[$i]' id='projectcodedt[$i]' value='" . $rowsdt[20] . "' class='roundedtext_amortization_small' maxlength='15' onchange=\"SetModRecord('ModRec_G1','$i'); CheckLookup('chkcodeexists','project','project_code',this.value,'lstProjectCode[$i]');\" " . $KeyDown . " /></span>
							<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectproject']['FieldLabel'] . "' id='lstProjectCode[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistProjectDt(1,$i); '></div></td>";
			} else {
				echo "  <input type='hidden' name='txtProjectCodeDt[$i]' id='projectcodedt[$i]' value='' >";
			}
			if ($Module_CostCenterDt == 1 && $ShowCostCentLayout == 1) {
				echo "<td class='grid-col-lg'><div class='grid-inline-control'><span class='grid-input-wrap'><input type='text' name='txtCostCentCodeDt[$i]' id='costcentcodedt[$i]' value='" . $rowsdt[21] . "' class='roundedtext_amortization_small' maxlength='15' onchange=\"SetModRecord('ModRec_G1','$i'); CheckLookup('chkcodeexists','costcent','costcent_code',this.value,'lstCostCentCode[$i]');\" " . $KeyDown . " /></span>
							<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectcostcent']['FieldLabel'] . "' id='lstCostCentCode[$i]' onMouseOver=\"style.cursor='pointer'\"  onClick='showlistCostcenterDt(1,$i); '></div></td>";
			} else {
				echo "  <input type='hidden' name='txtCostCentCodeDt[$i]' id='costcentcodedt[$i]' value='' >";
			}

			if ($Module_ExpireDate == 1) {
				echo " 	<td class='grid-col-sm-plus'><div class='grid-inline-control'><span class='grid-input-wrap'><input type='text' name='txtPurDtBatchNo[$i]' id='batchno[$i]' value='" . htmlspecialchars($rowsdt[19], ENT_QUOTES) . "'  maxlength='40' onchange=\"SetModRecord('ModRec_G1','$i');\" class='roundedtext_amortization_small' " . $KeyDown . " ></span>
								<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectbatchno']['FieldLabel'] . "' id='lstBatchNo[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistBatchNo(1,$i); '></div></td>
							<td class='grid-col-sm-plus'><span class='grid-single-control'><input type='text' name='txtPurDtExpireDate[$i]' id='expiredate[$i]' value='" . $rowsdt[18] . "' maxlength='10' onchange=\"SetModRecord('ModRec_G1','$i');\" class='roundedtext_amortization_small date' " . $KeyDown . " ></span></td>";
			} else {
				echo " <input type='hidden' name='txtPurDtExpireDate[$i]' id='expiredate[$i]' value=''>";
				echo " <input type='hidden' name='txtPurDtBatchNo[$i]' id='batchno[$i]' value=''>";
			}

			echo "	<td class='grid-cell-nowrap grid-col-fluid'><span class='grid-single-control'><input type='text' name='txtPurDtRemark[$i]' id='remarkdt[$i]' value='" . htmlspecialchars($rowsdt[5], ENT_QUOTES) . "'  maxlength='200'  class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " ></span></td>";
			echo "</tr>";


			$i += 1;

			$LastItemWarehouse = $rowsdt[4];
		}
	}

	echo "<input type='hidden' name='ChkCounter' id='ChkCounter' value='$k'>";

	for ($k = 1; $k <= 1; $k++) {
		$recno = $i + 1;
		$mode = 'i';

		if ($i % 2 == 0) $bgcolor = 'grid-row-even';
		else $bgcolor = 'grid-row-odd';

		if (empty($txtWarehouseCode[$i])) {
			if (!empty($LastItemWarehouse))
				$txtWarehouseCode[$i] = $LastItemWarehouse;
			else if (!empty($SetupDftWareHouse))
				$txtWarehouseCode[$i] = $SetupDftWareHouse;
			else
				$txtWarehouseCode[$i] = $defaultwarehouse;
		}

		$KeyDown   = 'onkeydown="return dokey(event,this,' . $i . ',\'' . $columnslist . '\',\'imgSubmit[' . $i . ']\')"';


		// new-entry row: no table-focus-g1 class, as before (no auto-save on focus for the empty row)
		echo "<tr id='CurRec$i' class='$bgcolor'>";
		echo "	<td class='grid-action-cell'>$recno</td>";
		echo "	<td class='grid-action-cell'><img src='img/undo-1.png' class='grid-action-img' onmouseover=\"style.cursor='pointer'\" onclick=\"ClearRecordGrid('" . $columnslistall . "','" . $i . "','ModRec_G1');return false;\" title='" . $FieldArray['asmgclearrecord']['FieldLabel'] . "'></td>";
		echo "	<td class='grid-action-cell'><input type='button' id='imgSubmit[$i]' class='grid-action-img' onclick=\"SubmitRecordGrid('" . $i . "','" . $filepath . "', '" . $form . "', '" . $PPrdId . "', '" . $dftorderby . "','" . $orderby . "','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $direction . "',$Module_RestrictProjCost,$Module_RestrictCost,$Module_Project,$Module_CostCenter,$Module_ExpireDate,$Module_SerialNo); return false;\" title='" . $FieldArray['asmgsubmitrecord']['FieldLabel'] . "' style='cursor:pointer; outline:none; border:0px; background:url(img/confirm-1.png) no-repeat center / contain;' ></td>";

		/*if ($Module_SerialNo == 1) {
				echo "	<td width='25px;' align='center' valign='center'>&nbsp;</td>";
			}*/
		if ($Module_Pack == 1)
			echo "  <td class='grid-col-lg'>&nbsp;</td>";

		echo "	<td class='grid-cell-nowrap grid-col-lg'>
						<input type='hidden' name='txtPrdDtId[$i]' id='prddtid[$i]' value='$txtPrdDtId[$i]' >
						<input type='hidden' name='txtItemVat[$i]' id='itemvat[$i]' value='$txtItemVat[$i]' >
						<input type='hidden' name='txtItemExpire[$i]' id='itemexpire[$i]' value='$txtItemExpire[$i]' >
						<input type='hidden' name='txtItemWithSerial[$i]' id='itemwithserial[$i]' value='$txtItemWithSerial[$i]' >
						<input type='hidden' name='txtItemUnitCoef[$i]' id='itemunitcoef[$i]' value='$txtItemUnitCoef[$i]' >
						<input type='hidden' name='txtExistingQty[$i]' id='existingqty[$i]' value='$txtExistingQty[$i]' >
						<input type='hidden' name='txtBookingQty[$i]' id='bookingqty[$i]' value='$txtBookingQty[$i]' >
						<input type='hidden' name='txtAvailableQty[$i]' id='availableqty[$i]' value='$txtAvailableQty[$i]' >
						<input type='hidden' name='txtOldItem[$i]' id='olditem[$i]' value='$txtOldItem[$i]'  maxlength='20'>
						<div class='grid-inline-control'>
							<span class='style4 grid-input-wrap'><input type='text' name='txtItemCode[$i]' id='itemcode[$i]' value='$txtItemCode[$i]'  maxlength='20'  class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i'); GetSelectedItem(this.id,'getitem','" . $i . "','" . $txtDate . "','" . $txtCurrCode . "','-2'); CheckLookup('chkcodeexists','items','item_code',this.value,'lstItemCode[$i]');getQtyExists('$i','');\" onkeyup=\"AutoCompleteData(event,this.id,'itemcode[$i]','itemdescription[$i]','items');" . ($bpUnit2 ? "getUnit2Info('$i','$DecimalBase');" : '') . "\"   " . $KeyDown . "></span>
							<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectitem']['FieldLabel'] . "' id='lstItemCode[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistItems(1,$i); '>
						</div>
					</td>";

		echo "  	<td class='grid-col-lg'><div class='grid-inline-control'><span class='grid-input-wrap'><input type='text' name='txtItemDesc[$i]' id='itemdescription[$i]' value='$txtItemDesc[$i]'  class='roundedtext_amortization_small' onchange=\"CheckLookup('chkcodeexists','items','item_description',this.value,'lstItemDesc[$i]');\" " . $KeyDown . " /></span>
						<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectitem']['FieldLabel'] . "' id='lstItemDesc[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistItemsDesc(1,$i); ' style='display:none;'>
					</div></td>";
		echo "  	<td class='grid-col-md'><div class='grid-inline-control'>
						<span class='style4 grid-input-wrap'><input type='text' name='txtWarehouseCode[$i]' id='warehousecode[$i]' value='$txtWarehouseCode[$i]'  maxlength='20'  class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i'); CheckLookup('chkcodeexists','warehouse','warehouse_code',this.value,'lstWarehouseCode[$i]'); \" onkeyup=\"AutoCompleteData(event,this.id,'warehousecode[$i]','warehousename[$i]','warehouse');\"  " . $KeyDown . "  /></span>
						<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectwh']['FieldLabel'] . "' id='lstWarehouseCode[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistWarehouse($i);'>
					</div></td>";
		if ($ShowStage == 1)
			echo "<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='item_stage[$i]' id='item_stage[$i]' value='" . $item_stage[$i] . "'  maxlength='20' class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i'); " . $KeyDown . "  /></span></td>";
		if ($Module_Heatno == 1)
			echo "  	<td class='grid-col-lg'><div class='grid-inline-control'>
							<span class='grid-input-wrap'><input type='text' name='productiondt_heatno[$i]' id='productiondt_heatno[$i]' value='" . $productiondt_heatno[$i] . "'  maxlength='20' class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i'); " . $KeyDown . "   /></span>
							<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectheatno']['FieldLabel'] . "' id='lstHeatNo[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistHeatNo($i);'>
					</div></td>";
		else
			echo "<input type='hidden' name='productiondt_heatno[$i]' id='productiondt_heatno[$i]' value='" . $productiondt_heatno[$i] . "'  maxlength='20' onchange=\"SetModRecord('ModRec_G1','$i'); " . $KeyDown . "   />";

		echo "   <td class='grid-col-unit'><span class='grid-single-control'><input type='text' name='txtItemUnit1' id='itemunit1[$i]' value='$txtItemUnit1' maxlength='20' class='roundedtext_amortization_small grid-cell-numeric' readonly></span></td>";
		if ($DisableIdeal == 0)
			echo "  <td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtQtyIdeal[$i]' id='prddtidealqty[$i]' value='$txtPrdDtQtyIdeal[$i]' maxlength='20'  class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold' readonly ></span></td>";
		else echo "  <input type='hidden' name='txtPrdDtQtyIdeal[$i]' id='prddtidealqty[$i]' value='' >";
		if ($ShowAdditions == 1) {
			echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtIniQty[$i]' id='prddtinitialquantity[$i]' value='$txtPrdDtAddQty[$i]' maxlength='20' onKeyup=\"CalcAddition($DecimalBase,$i);\"  class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold'  onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " ></span></td>";

			echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtAddQty[$i]' id='prddtaddquantity[$i]' value='$txtPrdDtAddQty[$i]' maxlength='20'  onKeyup=\"CalcAddition($DecimalBase,$i);\" class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold'  onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " ></span></td>";
		}
		echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtQty[$i]' id='prddtquantity[$i]' value='$txtPrdDtQty[$i]' maxlength='20'  class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold' onKeyup=\"CalcPrdDtTotal($DecimalBase,$i);" . ($bpUnit2 ? "calculateNewQuantity('$i','$DecimalBase');" : '') . "\" onchange=\"SetModRecord('ModRec_G1','$i'); \" " . $KeyDown . " ></span></td>";

		if ($Module_BiscuitPacking == 1) echo asm_bp_unit2_cells($i, $bpUnit2, isset($txtItemUnit2[$i]) ? $txtItemUnit2[$i] : '', isset($txtItemUnit2Val[$i]) ? $txtItemUnit2Val[$i] : '', isset($txtItemUnit2Qty[$i]) ? $txtItemUnit2Qty[$i] : '', $DecimalBase, $KeyDown);
		echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtQtyExists[$i]' id='prddtqtyexists[$i]' value='' maxlength='20'  readonly class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold'></span></td>";
		if ($DisableIdeal == 0) {
			echo "  <td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtWasteCalc[$i]' id='prddtwastecalc[$i]' value='$txtPrdDtWasteCalc[$i]' maxlength='20'  class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold' readonly ></span></td>";
			echo " <input type='hidden' name='txtPrdDtWaste[$i]' id='prddtwaste[$i]' value='$txtPrdDtWaste[$i]' maxlength='20' onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " >";
		} else {

			echo "  <input type='hidden' name='txtPrdDtWasteCalc[$i]' id='prddtwastecalc[$i]' value='' >";
			echo "  <input type='hidden' name='txtPrdDtWaste[$i]' id='prddtwaste[$i]' value='' >";
		}


		/*if ($Module_SerialNo == 1) {
				echo"  <td width='55px;' align='center'><span class='".$TextColor."'>&nbsp;</span></td>";
			}*/
		if ($FI_ShowCostPrice == 1) {
			echo "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtPrdDtCostPrice[$i]' id='costprice[$i]' value='$txtPrdDtCostPrice[$i]' maxlength='20' onKeyup='CalcPrdDtTotal($DecimalBase,$i);' onchange=\"SetModRecord('ModRec_G1','$i');\" class='roundedtext_amortization_small grid-cell-numeric' " . $KeyDown . "  ></span></td>";
			echo "   <td class='grid-col-sm-plus'><span class='grid-single-control'><input type='text' name='txtPrdDtTotal[$i]' id='prddttotal[$i]' value='$txtPrdDtTotal[$i]' maxlength='20' class='roundedtext_amortization_small grid-cell-numeric' " . $KeyDown . " ></span></td>";

			if ($DisableIdeal == 0) {
				echo "   <td class='grid-col-sm-plus'><span class='grid-single-control'><input type='text' name='txtPrdDtTotalIdeal[$i]' id='prddttotalideal[$i]' value='$txtPrdDtTotalIdeal[$i]' maxlength='20' class='roundedtext_amortization_small grid-cell-numeric' " . $KeyDown . " ></span></td>";
			}
		}

		if ($Module_ProjectDt == 1 && $ShowProjectLayout == 1) {
			echo "<td class='grid-col-lg'><div class='grid-inline-control'><span class='grid-input-wrap'><input type='text' name='txtProjectCodeDt[$i]' id='projectcodedt[$i]' value='$txtProjectCodeDt[$i]' class='roundedtext_amortization_small' maxlength='15' onchange=\"SetModRecord('ModRec_G1','$i'); CheckLookup('chkcodeexists','project','project_code',this.value,'lstProjectCode[$i]');\" " . $KeyDown . " /></span>
						<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectproject']['FieldLabel'] . "' id='lstProjectCode[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistProjectDt(1,$i); '></div></td>";
		} else {
			echo "  <input type='hidden' name='txtProjectCodeDt[$i]' id='projectcodedt[$i]' value='' >";
		}
		if ($Module_CostCenterDt == 1 && $ShowCostCentLayout == 1) {
			echo "<td class='grid-col-lg'><div class='grid-inline-control'><span class='grid-input-wrap'><input type='text' name='txtCostCentCodeDt[$i]' id='costcentcodedt[$i]' value='$txtCostCentCodeDt[$i]' class='roundedtext_amortization_small' maxlength='15' onchange=\"SetModRecord('ModRec_G1','$i'); CheckLookup('chkcodeexists','costcent','costcent_code',this.value,'lstCostCentCode[$i]');\" " . $KeyDown . " /></span>
						<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectcostcent']['FieldLabel'] . "' id='lstCostCentCode[$i]' onMouseOver=\"style.cursor='pointer'\"  onClick='showlistCostcenterDt(1,$i); '></div></td>";
		} else {
			echo "  <input type='hidden' name='txtCostCentCodeDt[$i]' id='costcentcodedt[$i]' value='' >";
		}

		if ($Module_ExpireDate == 1) {
			echo " 	<td class='grid-col-sm-plus'><div class='grid-inline-control'><span class='grid-input-wrap'><input type='text' name='txtPurDtBatchNo[$i]' id='batchno[$i]' value='" . htmlspecialchars($txtPurDtBatchNo[$i], ENT_QUOTES) . "'  maxlength='40' onchange=\"SetModRecord('ModRec_G1','$i');\" class='roundedtext_amortization_small' " . $KeyDown . " ></span>
							<img src='img/openlist.png' class='grid-action-img' title='" . $FieldArray['asmgselectbatchno']['FieldLabel'] . "' id='lstBatchNo[$i]' onMouseOver=\"style.cursor='pointer'\" onClick='showlistBatchNo(1,$i); '></div></td>
						<td class='grid-col-sm-plus'><span class='grid-single-control'><input type='text' name='txtPurDtExpireDate[$i]' id='expiredate[$i]' value='$txtPurDtExpireDate[$i]' maxlength='10' onchange=\"SetModRecord('ModRec_G1','$i');\" class='roundedtext_amortization_small date' " . $KeyDown . " ></span></td>";
		} else {
			echo " <input type='hidden' name='txtPurDtExpireDate[$i]' id='expiredate[$i]' value=''>";
			echo " <input type='hidden' name='txtPurDtBatchNo[$i]' id='batchno[$i]' value=''>";
		}

		echo "	<td class='grid-cell-nowrap grid-col-fluid'><span class='grid-single-control'><input type='text' name='txtPurDtRemark[$i]' id='remarkdt[$i]' value='" . htmlspecialchars($txtPurDtRemark[$i], ENT_QUOTES) . "'  maxlength='200' class='roundedtext_amortization_small' onchange=\"SetModRecord('ModRec_G1','$i');\" " . $KeyDown . " ></span></td>";
		echo "</tr>";

		$i += 1;
	}



	echo "	</table>";
	echo "	</div>"; // closes #tablespan

	showDataGridFooter($filepath, $form, $PPrdId, 'datagrid', $dftorderby, $action, $orderby, $morelines, $startrange, $perpage, $totalrows, $direction, '', '', '');

	echo "</div>"; // closes #grid_headerDiv
	echo "</div>"; // closes #container
}


function ShowAssembleTotals($connection, $PPrdId, $arrayparams, $arrayaccess)
{

	$DecimalBase  = $arrayparams['DecimalBase'];

	$Base1 = $arrayparams['Base1'];
	$Base2 = $arrayparams['Base2'];
	$txtCurr = $arrayparams['txtCurrCode'];
	$FI_ShowCostPrice = $arrayparams['FI_ShowCostPrice'];
	$Production_extraInfo = $arrayparams['Production_extraInfo'];
	$Module_BiscuitPacking = isset($arrayparams['Module_BiscuitPacking']) ? $arrayparams['Module_BiscuitPacking'] : 0;

	// summary input style: same INPUT_BORDER switch as the form
	$assembledesign = function_exists('getSmodulevalue') ? getSmodulevalue('INPUT_BORDER', 'int', $_SESSION['logincompany'], $_SESSION['dbLabel'], $connection) : 0;
	if ($assembledesign == 0) $inputClass = "inputBox-clean";
	else $inputClass = "inputBox";

	$FieldArray = array();
	$FieldArray['asmtactualtotcost']['FieldLabel']  = 'Actual Tot.Cost';
	$FieldArray['asmtactualcostunit']['FieldLabel'] = 'Actual Cost Price/Unit:';
	$FieldArray['asmtlastcost']['FieldLabel']       = 'Last Cost';
	$FieldArray['asmtlastref']['FieldLabel']        = 'Reference';
	$FieldArray['asmtlastunitcost']['FieldLabel']   = 'Unit Cost:';
	$FieldArray['asmtlasttotalcost']['FieldLabel']  = 'Total Cost:';
	$FieldArray['asmtdirectcost']['FieldLabel']     = 'Total Direct Cost';
	$FieldArray['asmtnettotal']['FieldLabel']       = 'NetTotal Cost Actual';
	$FieldArray['asmtdirectunit']['FieldLabel']     = 'Direct Cost/Unit Actual:';
	$FieldArray['asmtnetunit']['FieldLabel']        = 'NetUnit Cost Actual:';
	if (function_exists('initFormLanguageUI')) initFormLanguageUI('Production', $_SESSION['dbLabel'], $connection, $FieldArray);

	if ($PPrdId != "") {
		$sub_query = " Select Round(Production_Total, " . $DecimalBase . ") As ProductionTotal, " .
			" Round(Production_IdealTotal, " . $DecimalBase . ") As ProductionIdealTotal, " .
			" if($Production_extraInfo=1,Round(Production_Total/if(Quantity_Ill is null or Quantity_Ill=0,1,Quantity_Ill), " . $DecimalBase . "),Round(Production_Total/ifNull(Production_Quantity,1), " . $DecimalBase . ")) As CostPricePerUnit, " .
			" Round(Production_IdealTotal/ifNull(Production_IdealQty,1), " . $DecimalBase . ") As CostPricePerUnitIdeal, production_date as ProductionDate, item_code as ItemCode " .
			" From Temp_Production As Production " .
			" Where Production_ID = " . $PPrdId;

		//echo $sub_query;
		$sub_result = selectData($connection, $sub_query);

		$txtPrdTotal      		= $sub_result[0];
		$txtPrdTotalIdeal		= $sub_result[1];
		$txtPrdCostPerUnit   	= $sub_result[2];
		$txtPrdCostPerUnitIdeal = $sub_result[3];
		$ProductionDate         = $sub_result[4];
		$ItemCode               = $sub_result[5];

		// Module_BiscuitPacking: direct cost of the production (job card) on top of the material cost
		$bpDirect = 0; $bpDirectUnit = 0;
		if ($Module_BiscuitPacking == 1) {
			$bpRes = mysqli_query($connection, "Select Round(ifnull(production_directCost,0), " . (int)$DecimalBase . "), Round(ifnull(production_directCost,0)/if(ifnull(Production_Quantity,0)=0,1,Production_Quantity), " . (int)$DecimalBase . ") From Temp_Production Where Production_ID = " . (float)$PPrdId);
			if ($bpRes && ($bpRow = mysqli_fetch_row($bpRes))) { $bpDirect = $bpRow[0]; $bpDirectUnit = $bpRow[1]; }
		}
		$bpNetTotal = $txtPrdTotal + $bpDirect;
		$bpNetUnit  = $txtPrdCostPerUnit + $bpDirectUnit;

		$query_lastcost = "select production_reference as LastCostRef, format(production_total, $DecimalBase) as LastCostTotal, format((production_total/production_quantity), $DecimalBase) as LastCostUnit, production_date
from production where item_code = '$ItemCode' and production_date < '$ProductionDate'
order by production_date desc limit 1";
		//echo $query_lastcost;
		$result_lastcost = mysqli_query($connection, $query_lastcost);
		$row_lastcost    = mysqli_fetch_array($result_lastcost);
		if (is_array($row_lastcost)) extract($row_lastcost); // no previous production -> Last Cost stays empty
	}


	if ($FI_ShowCostPrice == 1) {

		$bpRow = function ($label, $id, $name, $value) use ($inputClass) {
			return "  <div class='row summary-row'>
            <div class='summary-label-col'>
                <span class='style10'>" . $label . "</span>&nbsp;
            </div>
            <div class='summary-input-col'>
                <input class='$inputClass summary-input' type='text' id='$id' name='$name' value='$value' maxlength='20' readonly>
            </div>
        </div>";
		};
		echo "<div class='summary-totals'>";
		echo "  <div class='row summary-row'>
            <div class='summary-label-col'>
                <span class='style10'>" . $FieldArray['asmtactualtotcost']['FieldLabel'] . "</span>&nbsp;
            </div>
            <div class='summary-input-col'>
                <input class='$inputClass summary-input' type='text' id='totalactual'  name='txtPrdTotal' value='$txtPrdTotal' maxlength='20' readonly>
            </div>
        </div>";
		if ($Module_BiscuitPacking == 1) {
			echo $bpRow($FieldArray['asmtdirectcost']['FieldLabel'] . ':', 'totdirect', 'totdirect', $bpDirect);
			echo $bpRow($FieldArray['asmtnettotal']['FieldLabel'] . ':', 'nettotalactual', 'nettotalactual', $bpNetTotal);
		}
		echo "  <div class='row summary-row'>
            <div class='summary-label-col'>
                <span class='style10'>" . $FieldArray['asmtactualcostunit']['FieldLabel'] . "</span>&nbsp;
            </div>
            <div class='summary-input-col'>
                <input class='$inputClass summary-input' type='text' id='unitcostactual' name='txtPrdCostPerUnit' value='$txtPrdCostPerUnit' maxlength='20' readonly>
            </div>
        </div>";
		if ($Module_BiscuitPacking == 1) {
			echo $bpRow($FieldArray['asmtdirectunit']['FieldLabel'], 'unitDirectcost', 'unitDirectcost', $bpDirectUnit);
			echo $bpRow($FieldArray['asmtnetunit']['FieldLabel'], 'nettotalunit', 'nettotalunit', $bpNetUnit);
		}

		echo"<input type='hidden' id='totalideal' name='txtPrdTotalIdeal' value='$txtPrdTotalIdeal'>
			<input type='hidden' id='unitcostideal' name='txtPrdCostPerUnitIdeal' value='$txtPrdCostPerUnitIdeal'>";
		echo "</div>";

		echo "<div class='summary-totals summary-bp-section'>";
		echo "  <div class='row summary-row'>
            <div class='summary-label-col'>
                <span class='style10'>" . $FieldArray['asmtlastcost']['FieldLabel'] . "</span>
            </div>
        </div>";
		echo "  <div class='row summary-row'>
            <div class='summary-label-col'>
                <span class='style10'>" . $FieldArray['asmtlastref']['FieldLabel'] . "</span>&nbsp;
            </div>
            <div class='summary-input-col'>
                <input class='$inputClass summary-input' type='text' id='totalactual'  name='LastCostRef' value='$LastCostRef' maxlength='20' readonly>
            </div>
        </div>";
		echo "  <div class='row summary-row'>
            <div class='summary-label-col'>
                <span class='style10'>" . $FieldArray['asmtlastunitcost']['FieldLabel'] . "</span>&nbsp;
            </div>
            <div class='summary-input-col'>
                <input class='$inputClass summary-input' type='text' id='totalactual'  name='LastCostUnit' value='$LastCostUnit' maxlength='20' readonly>
            </div>
        </div>";
		echo "  <div class='row summary-row'>
            <div class='summary-label-col'>
                <span class='style10'>" . $FieldArray['asmtlasttotalcost']['FieldLabel'] . "</span>&nbsp;
            </div>
            <div class='summary-input-col'>
                <input class='$inputClass summary-input' type='text' id='totalactual'  name='LastCostTotal' value='$LastCostTotal' maxlength='20' readonly>
            </div>
        </div>";
		echo "</div>";

	}
}


function showDataGridFooter($filepath, $form, $transid, $gridid, $dftorderby, $action, $orderby, $morelines, $startrange, $perpage, $totalrows, $direction, $query_journal_labels, $connection)
{
	//echo $query_journal_labels;
	// the grid calls this with no label query/connection: only read labels when a query is given
	// (same result as before on PHP 7, and no TypeError on PHP 8)
	$row_journal_labels = null;
	if ($query_journal_labels != '' && $connection) {
		$result_journal_labels = mysqli_query($connection, $query_journal_labels);
		//echo $result_journal_labels;
		if ($result_journal_labels) $row_journal_labels = mysqli_fetch_array($result_journal_labels);
	}
	//echo $row_journal_labels;
	if (is_array($row_journal_labels)) extract($row_journal_labels);
	// label fallbacks (same texts as Forms_DataGrid_Delivery.php) when no label row was read
	if ($NoRecords == '') $NoRecords = 'No records to view';
	if ($Perpage == '') $Perpage = 'Per Page';
	if ($Page == '') $Page = 'Page';

	echo "<div>
			<table width='100%' border=0>
			<tr class='datagrid-footer-row'>";

	$rangefrom = ($startrange + 1);
	if (($startrange + $perpage) >= $totalrows) $rangeto = $totalrows;
	else $rangeto = ($startrange + $perpage);

	if ($totalrows > 0)
		echo "	<td class='datagrid-footer-view'><span class='toolbar_style'>View " . $rangefrom . " - " . $rangeto . " of " . $totalrows . "</span></td>";
	else
		echo "	<td class='datagrid-footer-view'><span class='toolbar_style'>" . $NoRecords . "</span></td>";

	echo "		<td class='datagrid-footer-perpage'><span class='toolbar_style'>" . $Perpage . " </span><span class='toolbar_style'><select name='perpage' id='perpage' value='$perpage' onchange=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $transid . "', '" . $gridid . "', 1, '" . $dftorderby . "', 'CP','" . $orderby . "','" . $morelines . "',0,this.value,'" . $totalrows . "','" . $direction . "');\">";

	if ($perpage == 10)		 $s10 = 'selected';
	else if ($perpage == 20)	 $s20 = 'selected';
	else if ($perpage == 30)	 $s30 = 'selected';
	else if ($perpage == 40)	 $s40 = 'selected';
	else if ($perpage == 50)	 $s50 = 'selected';
	else if ($perpage == 100)	 $s100 = 'selected';
	else if ($perpage == 1000) $s1000 = 'selected';


	echo '<option ' . $s10 . ' value="10">10</option>
					 <option ' . $s20 . ' value="20">20</option>
					 <option ' . $s30 . ' value="30">30</option>
					 <option ' . $s40 . ' value="40">40</option>
					 <option ' . $s50 . ' value="50">50</option>
					 <option ' . $s100 . ' value="100">100</option>
					 <option ' . $s1000 . ' value="1000">1000</option>
					 </select></span>
				</td>';

	echo "		<td class='datagrid-footer-nav-prev'>";

	if ($startrange > 0)
		echo "<img src='img/firstpage.png' title='First Page' onMouseOver=\"style.cursor='pointer'\"    onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $transid . "', '" . $gridid . "', 1, '" . $dftorderby . "', 'F','" . $orderby . "','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');return false;\" >";

	$diff = $startrange - $perpage;

	if (($diff) >= 0) {
		$prvstartrange = $startrange - $perpage;
		echo "&nbsp;&nbsp;<img src='img/arrowleft.png' title='Previous' onMouseOver=\"style.cursor='pointer'\"  onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $transid . "', '" . $gridid . "', 1, '" . $dftorderby . "', 'P','" . $orderby . "','" . $morelines . "','" . $prvstartrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');return false;\" >";
	} else
		echo "&nbsp;";

	echo "		</td><td class='datagrid-footer-nav-next'>";


	if ($startrange <= $totalrows) {
		$startrange1 = $startrange + $perpage;
		if ($startrange1 < $totalrows) {
			echo "<img src='img/arrowright.png' title='Next' onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $transid . "', '" . $gridid . "', 1, '" . $dftorderby . "', 'N','" . $orderby . "','" . $morelines . "','" . $startrange1 . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');return false;\" onmouseover=\"style.cursor='pointer'\" >";
			echo "&nbsp;&nbsp;<img src='img/lastpage.png' title='Last Page' onMouseOver=\"style.cursor='pointer'\" onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $transid . "', '" . $gridid . "', 1, '" . $dftorderby . "', 'L','" . $orderby . "','" . $morelines . "','" . $prvstartrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');return false;\" >";
		}
	} else
		echo "&nbsp;";


	$currentpage = ($startrange / $perpage) + 1;
	$totalpages  = ceil($totalrows / $perpage);

	echo "		</td><td class='datagrid-footer-page'>&nbsp;<span class='toolbar_style'>" . $Page . " $currentpage / $totalpages</span></td>";



	echo "		<td class='datagrid-footer-refresh'><img src='img/Refresh-icon.png'  onMouseOver=\"style.cursor='pointer'\"  width='20' height='20' onclick=\"ReloadGrid('" . $filepath . "', '" . $form . "', '" . $transid . "', '" . $gridid . "', 1, '" . $dftorderby . "', 'R','" . $orderby . "','" . $morelines . "','" . $startrange . "','" . $perpage . "','" . $totalrows . "','" . $direction . "');\" ></td>";
	echo "		<td class='datagrid-footer-spacer'>&nbsp;</td>";

	echo "	</tr>";
	echo "	</table></div>";
}

// Module_BiscuitPacking: the three Unit2 cells of a grid row (visible when showUnit2 is on, otherwise hidden inputs so the values still post)
if (!function_exists('asm_bp_unit2_cells')) {
	function asm_bp_unit2_cells($i, $show, $unit, $coef, $qty, $DecimalBase, $KeyDown)
	{
		$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES); };
		if (!$show)
			return "<input type='hidden' name='txtItemUnit2[$i]' id='itemunit2[$i]' value='" . $h($unit) . "'>" .
				"<input type='hidden' name='txtItemUnit2Qty[$i]' id='itemunit2qty[$i]' value='" . $h($qty) . "'>" .
				"<input type='hidden' name='txtItemUnit2Val[$i]' id='itemunit2val[$i]' value='" . $h($coef) . "'>";
		return "	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtItemUnit2[$i]' id='itemunit2[$i]' value='" . $h($unit) . "' maxlength='20' class='roundedtext_amortization_small grid-cell-numeric' readonly></span></td>" .
			"	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtItemUnit2Val[$i]' id='itemunit2val[$i]' value='" . $h($coef) . "' maxlength='20' class='roundedtext_amortization_small grid-cell-numeric' readonly></span></td>" .
			"	<td class='grid-col-xs'><span class='grid-single-control'><input type='text' name='txtItemUnit2Qty[$i]' id='itemunit2qty[$i]' value='" . $h($qty) . "' maxlength='20' class='roundedtext_amortization_small grid-cell-numeric grid-cell-bold' onkeyup=\"calculateNewQuantity('$i','$DecimalBase');\" readonly></span></td>";
	}
}
