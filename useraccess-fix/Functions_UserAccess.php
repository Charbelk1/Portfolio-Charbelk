<?php


function getCaptionsByType($code, $type, $language_id, $connection) {
    $query = "SELECT Caption_name
              FROM captions
              WHERE (Caption_form = '' OR Caption_form IS NULL)
              AND upper(Caption_type) = upper('$type')
			  AND upper(Caption_code) = upper('$code')
              AND language_id = '$language_id'";

    $result = mysqli_query($connection, $query);

    if ($row = mysqli_fetch_assoc($result)) {
        return $row['Caption_name'];
    }

    return '';
}

// Stored-data translation for conditions: condition_name (stable/shared across every company
// that adopted that DEFAULT template) links to Caption_type='CONDITION' rows via Caption_code,
// parallel to getCaptionsByType() above. Name and Description are both translated this way and
// share the same Caption_type/Caption_code, so Caption_labeltype ('NAME'/'DESCRIPTION') is
// required to tell them apart. Shared here (moved out of Form_Conditions.php) so any
// conditions-editing screen can resolve the same per-language display text.
function fetchConditionCaptionMap($labelType, $languageId, $dbLabel, $connection) {
	$map = [];
	if (empty($languageId)) return $map;
	$q = "SELECT Caption_code, Caption_name FROM " . $dbLabel . ".captions
	      WHERE upper(Caption_type) = 'CONDITION' AND upper(Caption_labeltype) = ? AND language_id = ?";
	$stmt = mysqli_prepare($connection, $q);
	mysqli_stmt_bind_param($stmt, "ss", $labelType, $languageId);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	while ($row = mysqli_fetch_assoc($result)) {
		if ($row['Caption_code'] !== null && $row['Caption_name'] !== '') {
			$map[strtolower($row['Caption_code'])] = $row['Caption_name'];
		}
	}
	return $map;
}

// Resolves the display text for a condition: a matching translation if one exists, else the
// row's own condition_caption/condition_description snapshot, else condition_name as the last resort.
function resolveConditionDisplay($conditionName, $fallbackText, $captionMap) {
	$key = strtolower($conditionName);
	if (isset($captionMap[$key]) && $captionMap[$key] !== '') return $captionMap[$key];
	// 'layout' and 'Project Code' are markers the code tests for, not readable captions.
	if (!empty($fallbackText) && !in_array(strtolower(trim($fallbackText)), array('layout', 'project code'), true)) return $fallbackText;
	return $conditionName;
}

// condition_name (lowercase) => that condition's own condition_caption, for lists that only selected the name.
function fetchConditionOwnCaptions($dbLabel, $connection) {
	$map = array();
	$result = mysqli_query($connection, "SELECT condition_name, condition_caption FROM " . $dbLabel . ".conditions
	      WHERE upper(condition_actiontype) = 'CONDITION' AND IFNULL(condition_caption, '') <> ''");
	while ($result && ($row = mysqli_fetch_row($result))) {
		if (!in_array(strtolower(trim($row[1])), array('layout', 'project code'), true)) {
			$map[strtolower($row[0])] = $row[1];
		}
	}
	return $map;
}

 
 
function getLoginstk($field, $dblabel, $useraccount, $connection){
	 $query = "Select distinct $field from " . $dblabel . ".loginstk " .
	                 " where user_account='" . $useraccount . "' and (ifnull($field,'') <> '')";
	  
    $result = mysqli_query($connection, $query) or die(mysqli_error($connection));
	return $result;

}
function GetAllApplication($connection){
	$query="select accessapplication_id,accessapplication_name,accessapplication_defaulttype from ".$_SESSION['dbLabel'].".accessapplication where upper(accessapplication_defaulttype)=upper('Default') and accessschema_id is null 
	and accessapplication_purchased = 1 order by accessapplication_name";
	// echo $query;
	$result = mysqli_query($connection,$query);
	return $result;
}

	
function getPaidConditionsvalue($PFieldName,$PAccessid, $PCompany_Id,$PAccessDb,$connection){
	$query=" Select condition_fromvalue from $PAccessDb.PurchasedConditions where company_id =$PCompany_Id 
	            and upper(condition_name) = upper('$PFieldName') and ifnull(condition_defaulttype,'') <>'DEFAULT'";
    if($PAccessid != '') $query = $query." and access_id = $PAccessid";
	$result = mysqli_query($connection,$query);
	$row_result=mysqli_fetch_row($result); 
	return $row_result[0];	


}
	
function getConditionsvalue($PFieldName,$PAccessid, $PCompany_Id,$PAccessDb,$connection){
	 $query=" Select condition_fromvalue from $PAccessDb.conditions where company_id =$PCompany_Id 
	            and upper(condition_name) = upper('$PFieldName') and ifnull(condition_defaulttype,'') <>'DEFAULT' and condition_actiontype = 'CONDITION' ";
    if($PAccessid != '') $query = $query." and access_id = $PAccessid";
	//echo "<br><br>".$query;
	$result = mysqli_query($connection,$query);
	$row_result=mysqli_fetch_row($result);
	return $row_result[0];	


}
function getOptionsvalue($PFieldName,$PAccessid, $PCompany_Id,$PAccessDb,$connection){
	 $query=" Select condition_fromvalue from $PAccessDb.conditions where company_id =$PCompany_Id 
	            and upper(condition_name) = upper('$PFieldName') and ifnull(condition_defaulttype,'') <>'DEFAULT' and condition_actiontype = 'OPTION' ";
    if($PAccessid != '') $query = $query." and access_id = $PAccessid";
	//echo $query;
	$result = mysqli_query($connection,$query);
	$row_result=mysqli_fetch_row($result);
	return $row_result[0];	


}
function getFormConditionsvalue($PFieldName,$PAccessid, $PCompany_Id,$PAccessDb,$connection,$PAccessuserId=null){
	 $query=" Select condition_fromvalue from $PAccessDb.conditions where company_id =$PCompany_Id 
	            and upper(condition_name) = upper('$PFieldName') and ifnull(condition_defaulttype,'') <>'DEFAULT'
				and upper(condition_type) ='FORM'";
    if($PAccessid != '') $query = $query." and accessform_id = $PAccessid";
	if($PAccessuserId !== null) $query .= " and access_id = $PAccessuserId";
	//echo $query;
	$result = mysqli_query($connection,$query);
	$row_result=mysqli_fetch_row($result);
	return $row_result[0];	
}
function getCycleConditionsvalue($PFieldName, $PCompany_Id, $PAccessDb, $connection, $PAccessCycleId = null,$PAccessId = null) {
    $fieldName = mysqli_real_escape_string($connection, $PFieldName);
    $companyId = intval($PCompany_Id);
    
    $query = "SELECT accesscycle_id, condition_fromvalue 
              FROM $PAccessDb.conditions 
              WHERE company_id = $companyId 
              AND UPPER(condition_name) = UPPER('$fieldName') 
              AND UPPER(condition_type) = 'CYCLE'";
    
    if ($PAccessCycleId !== null) {
        $accessCycleId = intval($PAccessCycleId);
        $query .= " AND accesscycle_id = $accessCycleId";
    } else {
        $query .= " AND accesscycle_id > 0";
    }
	if($PAccessId !== null){
		$query .= " And access_id = $PAccessId";
	}
    //echo $query;
    $result = mysqli_query($connection, $query);
    
    if ($PAccessCycleId !== null) {
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            return $row['condition_fromvalue'];  
        }
        return '';
    }
    
    $conditions = array(); 
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            if ($row['accesscycle_id'] > 0) {
                $conditions[$row['accesscycle_id']] = $row['condition_fromvalue'];
            }
        }
    } 
    return $conditions; 
}
function getCompanyConditionsvalue($PFieldName, $PCompany_Id,$PAccessDb,$connection){
	 $query=" Select condition_fromvalue from $PAccessDb.conditions where company_id =$PCompany_Id 
	            and upper(condition_name) = upper('$PFieldName') and ifnull(condition_defaulttype,'') <>'DEFAULT' 
				and upper(condition_type) =upper('Company')";
	//echo $query;
	$result = mysqli_query($connection,$query);
	$row_result=mysqli_fetch_row($result);
	return $row_result[0];	


}

function atp_get_smodule_image($connection, $dbLabel, $imageName, $companyId)
{
    $query = "SELECT smodule_value FROM " . $dbLabel . ".smodule
              WHERE smodule_name = '" . mysqli_real_escape_string($connection, $imageName) . "'
              AND smodule_valuetype = 'BLOB'
              AND company_id = '" . mysqli_real_escape_string($connection, $companyId) . "'
              LIMIT 1";
    $result = mysqli_query($connection, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        if (!empty($row['smodule_value'])) {
            return 'data:image/jpeg;base64,' . base64_encode($row['smodule_value']);
        }
    }
    return '';
}

function atp_render_company_block($connection)
{
    $companyId = $_SESSION['logincompany'];
    $dbLabel = $_SESSION['dbLabel'];

    $companyName = (isset($_SESSION['logincompanyname']) && trim((string)$_SESSION['logincompanyname']) != '')
        ? trim((string)$_SESSION['logincompanyname'])
        : getSmodulevalue('COMPANY_NAME', 'string', $companyId, $dbLabel, $connection);

    $companyMemo = getSmodulevalue('COMPANY_MEMO', 'string', $companyId, $dbLabel, $connection);
    $companyPhone = getSmodulevalue('COMPANY_TELEPHONE', 'string', $companyId, $dbLabel, $connection);
    $companyCity = getSmodulevalue('COMPANY_CITY', 'string', $companyId, $dbLabel, $connection);
    $companyCountry = getSmodulevalue('COMPANY_COUNTRY', 'string', $companyId, $dbLabel, $connection);
    $companyEmail = getSmodulevalue('COMPANY_EMAIL', 'string', $companyId, $dbLabel, $connection);
    $companyVat = getSmodulevalue('Setup_VatNo', 'string', $companyId, $dbLabel, $connection);
    $companyWebsite = getSmodulevalue('COMPANY_WEBSITEURL', 'string', $companyId, $dbLabel, $connection);
    $logoWidth = getSmodulevalue('SETUP_LOGOWIDTH', 'double', $companyId, $dbLabel, $connection);
    $logoHeight = getSmodulevalue('Setup_LogoHeight', 'double', $companyId, $dbLabel, $connection);
    $companyLogo = atp_get_smodule_image($connection, $dbLabel, 'company_logo', $companyId);

    // $q = "SELECT ifnull(Company_Name,'') AS Company_Name,
    //              ifnull(Company_Memo,'') AS Company_Memo,
    //              ifnull(Company_City,'') AS Company_City,
    //              ifnull(Company_Country,'') AS Company_Country,
    //              ifnull(COMPANY_TELEPHONE,'') AS COMPANY_TELEPHONE,
    //              ifnull(company_email,'') AS company_email,
    //              ifnull(website,'') AS website,
    //              ifnull(company_address,'') AS company_address,
    //              ifnull(Setup_VatNo,'') AS Setup_VatNo,
    //              ifnull(Setup_LogoWidth,0) AS Setup_LogoWidth,
    //              ifnull(Setup_LogoHeight,0) AS Setup_LogoHeight,
    //              company_logo
    //       FROM setup LIMIT 1";
    // $r = mysqli_query($connection, $q);
    // if ($r && $row = mysqli_fetch_assoc($r)) {
    //     if ($companyName == '') $companyName = $row['Company_Name'];
    //     if ($companyMemo == '') $companyMemo = $row['Company_Memo'];
    //     if ($companyMemo == '' && $row['company_address'] != '') $companyMemo = $row['company_address'];
    //     if ($companyPhone == '') $companyPhone = $row['COMPANY_TELEPHONE'];
    //     if ($companyCity == '') $companyCity = $row['Company_City'];
    //     if ($companyCountry == '') $companyCountry = $row['Company_Country'];
    //     if ($companyEmail == '') $companyEmail = $row['company_email'];
    //     if ($companyWebsite == '') $companyWebsite = $row['website'];
    //     if ($companyVat == '') $companyVat = $row['Setup_VatNo'];
    //     if ((float)$logoWidth <= 0) $logoWidth = $row['Setup_LogoWidth'];
    //     if ((float)$logoHeight <= 0) $logoHeight = $row['Setup_LogoHeight'];
    //     if ($companyLogo == '' && !empty($row['company_logo'])) {
    //         $companyLogo = 'data:image/jpeg;base64,' . base64_encode($row['company_logo']);
    //     }
    // }

    if ($companyLogo == '') $companyLogo = 'LogoFile.php';
    if ((float)$logoWidth <= 0) $logoWidth = 120;
    if ((float)$logoHeight <= 0) $logoHeight = 55;

    $companyMemo = atp_memo_without_duplicate_name($companyName, $companyMemo);
	
    echo '<div class="rpt-company-logo-wrap"><img class="rpt-company-logo" src="' . rpt_h($companyLogo) . '" alt="Company Logo" width="' . (float)$logoWidth . '" height="' . (float)$logoHeight . '"></div>';
    echo '<div class="rpt-company-details">';
    echo '<div class="rpt-company-name">' . rpt_h($companyName) . '</div>';
    if ($companyMemo != '') echo '<div class="rpt-company-addr">' . nl2br(rpt_h($companyMemo)) . '</div>';
    echo '<div class="rpt-company-contact">';
    if ($companyPhone != '') echo '<span><b>Tel:</b> ' . rpt_h($companyPhone) . '</span>';
    if ($companyEmail != '') echo '<span><b>Email:</b> ' . rpt_h($companyEmail) . '</span>';
    if ($companyWebsite != '') echo '<span><b>Web:</b> ' . rpt_h($companyWebsite) . '</span>';
    $location = trim($companyCity . (($companyCity != '' && $companyCountry != '') ? ', ' : '') . $companyCountry);
    if ($location != '') echo '<span><b>Location:</b> ' . rpt_h($location) . '</span>';
    if ($companyVat != '') echo '<span><b>VAT:</b> ' . rpt_h($companyVat) . '</span>';
    echo '</div></div>';
}
function atp_memo_without_duplicate_name($companyName, $memo)
{
    $companyName = trim((string)$companyName);
    $memo = trim((string)$memo);
    if ($companyName == '' || $memo == '') return $memo;

    $clean = array();
    foreach (preg_split('/\r\n|\r|\n/', $memo) as $line) {
        if (strcasecmp(trim($line), $companyName) == 0) continue;
        $clean[] = $line;
    }
    return implode("\n", $clean);
}

function rpt_h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}


function getSmodulevalue($PFieldName,$PValueType,$PCompany_Id,$PAccessDb,$connection){

	$query = " select ".$PAccessDb.".Get_SmoduleValue('".$PFieldName."','".$PCompany_Id."','".$PValueType."') ";
	//echo$query."<BR>";
	$result = mysqli_query($connection,$query);
	$row_result=mysqli_fetch_row($result);
	return $row_result[0];	
}

function getsetupparameter($field, $connection){
	$field = mysqli_real_escape_string($connection, $field);
	$query = "SELECT setupparameterdt_id,setupparameterdt_name FROM ".$_SESSION['dbName'].".setupparameters,".$_SESSION['dbName'].".setupparametersdt
			where ".$_SESSION['dbName'].".setupparameters.setupparameter_id=".$_SESSION['dbName'].".setupparametersdt.setupparameter_id
			and setupparameter_name = '".$field."'";
	//echo $query;
	$result = mysqli_query($connection, $query);
	return $result;
}

function GetSubMenu($PCompany_Id,$connection,$PAccessSchemaId=null){
	$query="select distinct menutitle.menutitle_id,upper(menutitle_name),if(menutitle_check='1',".$_SESSION['dbLabel'].".Check_AllowedModule(menutitle_name,'$PCompany_Id'),1)
			as CheckModule
			from ".$_SESSION['dbLabel'].".menutitle inner join ".$_SESSION['dbLabel'].".accessforms a1 on
			menutitle.menutitle_id = a1.menutitle_id
			inner join ".$_SESSION['dbLabel'].".accessapplication a2 on a1.accessapplication_id = a2.accessapplication_id
			inner join ".$_SESSION['dbLabel'].".accessapplication a3 on a2.accessapplication_application = a3.accessapplication_id
			where a3.accessapplication_purchased=1 and menutitle.menutitle_id in (select menutitle_id from ".$_SESSION['dbLabel'].".menutitle where (if(menutitle_check='1',".$_SESSION['dbLabel'].".Check_AllowedModule(menutitle_name,'$PCompany_Id'),1))=1)";
	if($PAccessSchemaId !== null && $PAccessSchemaId !== ''){
		$query .= " and a1.accessschema_id='".$PAccessSchemaId."'";
	}
	$query .= " order by menutitle_name ";
	// echo$query;
	$result = mysqli_query($connection,$query) or die(mysqli_error($connection));
	return $result;
}
function GetSubMenu_forscreen($PCompany_Id,$connection,$PAccessSchemaId=null){
	$query="select distinct menutitle.menutitle_id,upper(menutitle_name),if(menutitle_check='1',".$_SESSION['dbLabel'].".Check_AllowedModule(menutitle_name,'$PCompany_Id'),1)
			as CheckModule
			from ".$_SESSION['dbLabel'].".menutitle order by menutitle_name ";
	// echo$query;
	$result = mysqli_query($connection,$query) or die(mysqli_error($connection));
	return $result;
}

function GetCompanies($connection){
	$query="select company_id,company_name from ".$_SESSION['dbLabel'].".companies
			where root_level='".$_SESSION['root_level']."'";
	//echo$query;
	$result = mysqli_query($connection,$query);
	return $result;
}

function GetLanguages($connection){
	$query="select language_id,language_name from ".$_SESSION['dbLabel'].".languages";
	$result = mysqli_query($connection,$query);
	return $result;
}

function GetDefaultSchemas($connection){
	$query="select accessschema_id , accessschema_name,diryear from ".$_SESSION['dbLabel'].".accessschema
			inner join ".$_SESSION['dbLabel'].".companies on companies.company_id = accessschema.company_id
			where upper(defaulttype)='DEFAULT'
			and companies.root_level='".$_SESSION['root_level']."'";
	$result = mysqli_query($connection,$query);
	return $result;
}

function GetGroups($connection){
	$query="select access_id ,access_code,access_name  from ".$_SESSION['dbLabel'].".access where access_type=1
			and root_level='".$_SESSION['root_level']."'";
	$result = mysqli_query($connection,$query);
	return $result;
}

function GetShifts($connection){
	$query="select usershift_id ,usershift_description  from usershift";
	$result = mysqli_query($connection,$query);
	return $result;
}

function GetDefaultAccessSchemas($PAccessId,$connection){
	$query="select accessschema_id,accessschema_name,diryear from ".$_SESSION['dbLabel'].".accessschema
			inner join ".$_SESSION['dbLabel'].".companies on companies.company_id = accessschema.company_id
			where upper(defaulttype)='DEFAULT'
			and companies.root_level='".$_SESSION['root_level']."'
			and accessschema_id not in (select accessschema_id_default from ".$_SESSION['dbLabel'].".accessschema where access_id='".$PAccessId."'
			and accessschema_id_default is not null)
			and not exists (select 1 from ".$_SESSION['dbLabel'].".accessschema u
				where u.access_id='".mysqli_real_escape_string($connection,$PAccessId)."'
				and 1=1
				and upper(trim(u.accessschema_name)) = upper(trim(accessschema.accessschema_name))
				and upper(trim(ifnull(u.diryear,''))) = upper(trim(ifnull(accessschema.diryear,''))))";
	//echo$query;
	$result = mysqli_query($connection,$query);
	return $result;
}

function GetUserAccessSchemas($PAccessId,$connection){
	$query="select accessschema_id,accessschema_name,diryear from ".$_SESSION['dbLabel'].".accessschema
			inner join ".$_SESSION['dbLabel'].".access on access.access_id = accessschema.access_id
			where accessschema.access_id='".mysqli_real_escape_string($connection,$PAccessId)."'
			and access.root_level='".mysqli_real_escape_string($connection,$_SESSION['root_level'])."'";
	//echo$query;
	$result = mysqli_query($connection,$query);
	return $result;
}

function GetDefaultApplications($PAccessSchemaId,$connection){
	$query="select accessapplication_id,accessapplication_name from ".$_SESSION['dbLabel'].".accessapplication where upper(accessapplication_defaulttype)='DEFAULT'
			and accessapplication_id not in (select accessapplication_application from ".$_SESSION['dbLabel'].".accessapplication where accessschema_id='".$PAccessSchemaId."')
			and accessapplication_purchased =1
			and exists (select 1 from ".$_SESSION['dbLabel'].".accessschema a
				inner join ".$_SESSION['dbLabel'].".companies co on co.company_id = a.company_id
				where a.accessschema_id='".mysqli_real_escape_string($connection,$PAccessSchemaId)."' and co.root_level='".mysqli_real_escape_string($connection,$_SESSION['root_level'])."')";
	//echo$query;
	$result = mysqli_query($connection,$query) or die(mysqli_error($connection));
	return $result;
}

function GetUserApplications($PAccessSchemaId,$connection){

	$query="select accessapplication_id,accessapplication_name from ".$_SESSION['dbLabel'].".accessapplication where accessschema_id='".$PAccessSchemaId."'
	and accessapplication_purchased= 1
	and exists (select 1 from ".$_SESSION['dbLabel'].".accessschema a
		inner join ".$_SESSION['dbLabel'].".companies co on co.company_id = a.company_id
		where a.accessschema_id='".mysqli_real_escape_string($connection,$PAccessSchemaId)."' and co.root_level='".mysqli_real_escape_string($connection,$_SESSION['root_level'])."')";
	//echo$query;
	$result = mysqli_query($connection,$query);
	return $result;
}

function GetDefaultConditions($PType,$PKeyword,$connection){
	$query="select condition_id,condition_name,condition_caption from ".$_SESSION['dbLabel'].".conditions where upper(condition_defaulttype)='DEFAULT'
			and upper(condition_actiontype)='CONDITION' and upper(condition_type)=upper('$PType')";
			
			if($PKeyword!=''){
				$query=$query . " and ((condition_name like ('%".$PKeyword."%') or (condition_caption like ('%".$PKeyword."%'))))";
			}
	
	$result = mysqli_query($connection,$query);
	return $result;
}
function GetDefaultOptions($PType,$PKeyword,$connection){
	$query="select condition_id,condition_name,condition_caption from ".$_SESSION['dbLabel'].".conditions where upper(condition_defaulttype)='DEFAULT'
			and upper(condition_actiontype)='OPTION' and upper(condition_type)=upper('$PType')";
			
			if($PKeyword!=''){
				$query=$query . " and ((condition_name like ('%".$PKeyword."%') or (condition_caption like ('%".$PKeyword."%'))))";
			}
	
	$result = mysqli_query($connection,$query);
	return $result;
}
function GetDefaultFilters($PKeyword,$connection){
	$query="select condition_id,condition_name,condition_caption from ".$_SESSION['dbLabel'].".conditions where upper(condition_defaulttype)='DEFAULT'
			and upper(condition_actiontype)='FILTER'";
		
			if($PKeyword!=''){
				$query=$query . " and ((condition_name like ('%".$PKeyword."%') or (condition_caption like ('%".$PKeyword."%'))))";
			}	
			
	$result = mysqli_query($connection,$query);
	return $result;
}

function Get_FieldList($PFieldName,$PSchemaName,$connection){
	
	if(strtoupper($PFieldName)==strtoupper('project') || strtoupper($PFieldName)==strtoupper('costcenter')){
		$query="select divisions_id,divisions_name from ".$PSchemaName.".divisions
				inner join ".$PSchemaName.".divisiontypes on ".$PSchemaName.".divisiontypes.divisiontypes_id=".$PSchemaName.".divisions.divisiontypes_id
				where upper(DivisionTypes_Name)=upper('$PFieldName')"; 
		//echo$query;
		$result=mysqli_query($connection,$query);
	}
	
	
	else if(strtoupper($PFieldName)==strtoupper('groupcode')){
		$query= " select  group_id,grouping.group_code, group_name from ".$PSchemaName.".grouping ";
		$result=mysqli_query($connection,$query);
	}
	
	else if(strtoupper($PFieldName)==strtoupper('warehousecode')){
		$query= " select  warehouse_id,warehouse.warehouse_code, warehouse_name from ".$PSchemaName.".warehouse ";
		$result=mysqli_query($connection,$query);
	}
	
	else if(strtoupper($PFieldName)==strtoupper('subgroupcode')){
		$query= " select  subgroup_id,subgroup.subgroup_code, subgroup_name from ".$PSchemaName.".subgroup where subgroup_type<>'A' ";
		$result=mysqli_query($connection,$query);
	}
	
	else if(strtoupper($PFieldName)==strtoupper('areacode')){
		$query= " select  area_id,area.area_code, area_name from ".$PSchemaName.".area ";
		$result=mysqli_query($connection,$query);
	
	
	}
	else if(strtoupper($PFieldName)==strtoupper('ledgernumber')){
		$query= " select  ledger_id,ledger_number, ledger_name from ".$PSchemaName.".ledger ";
		//echo$query."<BR>";
		$result=mysqli_query($connection,$query);
	}
	// else if(strtoupper($PFieldName)==strtoupper('selectedConvertingType')){
	// 	$query= " select setupparameterdt_code,setupparameterdt_name
	// 			from ".$PSchemaName.".setupparameters
	// 			left join ".$PSchemaName.".setupparametersdt on setupparameters.setupparameter_id=setupparametersdt.setupparameter_id
	// 			where upper(setupparameter_code)=upper('ConvertingType') order by setupparameterdt_code ";
	// 	//echo$query."<BR>";
	// 	$result=mysqli_query($connection,$query);
	// }

	return $result;

}



/*


function get_conditionsonusers($PAccessSchema_id,$Pgroup_AccessSchema_id,$PAccess_Type,$connection){

	$query="select condition_id,condition_event,Condition_caption,condition_description,condition_fromvalue,
			condition_tovalue,condition_actiontype,condition_formtype,condition_caption from conditions
			where upper(condition_type)=upper('User')  ";
			
					
			
	$query=$query."  and (condition_id not in(select condition_id_default from conditions where condition_id_default is not null
						and accessschema_id='".$PAccessSchema_id."')";
						
	if($PAccess_Type=='User' && $Pgroup_AccessSchema_id!='' )	{	
						
		$query=$query."  and ((condition_id_default not in (select condition_id_default from conditions where condition_id_default is not null
						and accessschema_id='".$PAccessSchema_id."') and upper(condition_defaulttype)=upper('Group') and accessschema_id='".$Pgroup_AccessSchema_id."') 
												and (condition_id not in (select condition_id_default from conditions where condition_id_default is not null
						and accessschema_id='".$PAccessSchema_id."') and upper(condition_defaulttype)=upper('Group') and accessschema_id='".$Pgroup_AccessSchema_id."')";
	}						
						

		$query=$query."	and upper(condition_defaulttype)=upper('Default')
						or (upper(condition_actiontype)=upper('filter') and upper(condition_defaulttype)=upper('Default')))";
		
	//if($PAccess_Type=='Group')
	//	$query=$query." and upper(condition_defaulttype)=upper('Default') and condition_id not in (select condition_id_default from conditions where accessschema_id='".$PAccessSchema_id."'
	///					and condition_id_default is not null)";
	//echo$query;

	return $query;
}


*/


function getformdetails($PFormName,$PAccessSchema_id,$PAccessDb){
	
	include("config.inc.php");
	$conn = mysqli_connect($config['dbServer'],$config['dbUser_log'],$config['dbPass_log'])
		or die("Could not connect to DB1");

	mysqli_select_db($conn, $PAccessDb) or die("Could not find DB");
	$resultvars = mysqli_query( $conn,"set @resultlabel :=0,@resultinsert :=0,@resultedit :=0,@resultdelete :=0,@resultprint :=0,@result_preview:=0,@result_export :=0,@result_view :=0 ");

	// Getting user access
	$query = " call Get_UserAccess('".$PAccessSchema_id."','".$PFormName."',@resultlabel,@resultinsert,@resultedit,@resultdelete,@resultprint,@result_preview,
			@result_export,@result_view) ";
	// echo $query;//exit;
	$result = mysqli_query($conn, $query);
	
	$query = " select @resultlabel,@resultinsert,@resultedit,@resultdelete,@resultprint,@result_preview, @result_export,@result_view	
					from dual";
		// echo$query;
		//exit;
	$result = mysqli_query($conn, $query);
	return $result;
}

function getCondition($PFieldname,$PAccessSchema_id,$PAccessDb,$connection){

	$query = " select ".$PAccessDb.".Get_ConditionValues('".$PFieldname."','".$PAccessSchema_id."') ";
	$result = mysqli_query($connection, $query);
	$row_result=mysqli_fetch_row($result);
	return $row_result[0];		
}

function get_defaultvalue($PFieldName,$PAccessSchema_id,$PAccessDb,$PFormType,$connection){

	$query="select condition_value_default  from ".$PAccessDb.".conditions where  upper(condition_actiontype)=upper('Filter') 
			and accessschema_id='".$PAccessSchema_id."'
			and upper(condition_name)=upper('".$PFieldName."') 
			and upper(condition_formtype)=upper('".$PFormType."')
			and (condition_value_default is not null and condition_value_default!='' ) limit 1";
	//echo$query;
	$result= mysqli_query($connection,$query);
	$row_default=mysqli_fetch_row($result);
	
	return $row_default[0];
}

function get_mandatory($PFormname,$PAccessSchema_id,$PAccessDb,$connection){

	// Base query — same columns/ordering as before; the schema vs. DEFAULT
	// filter is appended below so we can fall back the same way
	// get_fields_for_render() does. Without this fallback a user whose
	// accessschema has no row for $PFormname gets an EMPTY result here even
	// though get_fields_for_render() still hands them the DEFAULT accessform's
	// field order/size — so the form renders with layout but no
	// hide/edit/mandatory/searchable/preview metadata.
	$base="SELECT ifnull(accessfield_edit,0),ifnull(accessfield_mandatory,0),lower(accessfield_fieldcode),ifnull(accessfield_searchable,0),accessfield_id,ifnull(accessfield_hide,0),
	                  accessfield_fieldname,ifnull(accessfield_preview,0),accessfield_type
			FROM ".$PAccessDb.".accessfields inner join ".$PAccessDb.".accessforms on ".$PAccessDb.".accessforms.accessform_id=".$PAccessDb.".accessfields.accessform_id
			WHERE upper(accessform_name)=upper('".$PFormname."') ";

	$orderBy=" ORDER BY
    			CASE WHEN accessfield_type = 'mainform' THEN 1
        			 WHEN accessfield_type = 'preview' THEN 2
        			 WHEN accessfield_type = 'search' THEN 3
        			 WHEN accessfield_type = 'report' THEN 4
        			 WHEN accessfield_type = 'grid' THEN 5
        			 WHEN accessfield_type = 'summary' THEN 6
        			 ELSE 7 END";

	// Try the current schema first
	$schemaQuery=$base." and accessschema_id='".$PAccessSchema_id."' ".$orderBy;
	$probe=mysqli_query($connection, $schemaQuery);
	if ($probe && mysqli_num_rows($probe) > 0)
		return mysqli_query($connection, $schemaQuery);

	// Fall back to the DEFAULT accessform if this schema has nothing registered
	return mysqli_query($connection, $base." and upper(accessform_defaulttype)='DEFAULT' ".$orderBy);
}

// ============================================================
// STEP 1 — Dynamic Layout (get_mandatory is NOT modified)
//
// LAYOUT vs. PER-USER SETTINGS — the split this function enforces:
//
//   * accessfield_order + accessfield_size  = LAYOUT. It is the SAME for
//     every user (the field arrangement of a form is not a per-person
//     thing). It is read ONLY from the one global DEFAULT accessform for
//     this form name (accessform_defaulttype='DEFAULT', accessschema_id
//     NULL) -- never from the caller's own schema copy.
//
//   * accessfield_hide = PER SCHEMA unless an Access Fields save is applied
//     to all users. Read from the caller's own schema
//     (LEFT JOIN below), falling back to the DEFAULT's value when that
//     schema has no row for the field. accessfield_mandatory / _edit /
//     _searchable / _preview stay per-user too, but those come through
//     get_mandatory(), not here.
//
// Why: every schema's accessfields are SEEDED from the DEFAULT at schema-
// creation time and then drift independently (per-schema edits, or just
// never being kept in sync). That drift is what let two users in the same
// company end up with different field orders/sizes for the same form.
// Reading order/size from the DEFAULT only means the per-schema copies of
// those two columns are simply never consulted -- so they can't cause
// drift again, new users included. To change a form's layout for everyone,
// edit the DEFAULT accessform's rows.
//
// Returns rows shaped {fieldcode, is_hidden, field_order, field_size},
// ordered by the DEFAULT's accessfield_order, for the render loop. Fields
// with no accessfield_order set (0/null) sort LAST, not first.
// ============================================================
function get_fields_for_render($PFormname, $PAccessSchema_id, $PAccessDb, $connection, $PType = '') {

	$formSafe   = mysqli_real_escape_string($connection, $PFormname);
	$schemaSafe = mysqli_real_escape_string($connection, $PAccessSchema_id);

	$typeFilterD = '';
	$typeFilterS = '';
	if (!empty($PType)) {
		$typeSafe    = mysqli_real_escape_string($connection, $PType);
		$typeFilterD = " AND upper(d.accessfield_type) = upper('" . $typeSafe . "') ";
		$typeFilterS = " AND upper(s.accessfield_type) = upper('" . $typeSafe . "') ";
	}

	// Primary: DEFAULT accessform drives order/size; caller's schema overlays hide.
	// MIN()/MAX() + GROUP BY collapse any duplicate fieldcode rows on either side
	// (a stray double registration otherwise multiplies the join). If ANY schema
	// copy of a field says hidden, it renders hidden.
	$primary = "
		SELECT lower(d.accessfield_fieldcode)                                  AS fieldcode,
		       ifnull(MAX(s.accessfield_hide), ifnull(MIN(d.accessfield_hide), 0)) AS is_hidden,
		       ifnull(MIN(d.accessfield_order), 0)                             AS field_order,
		       ifnull(MIN(d.accessfield_size), 6)                              AS field_size
		FROM " . $PAccessDb . ".accessfields d
		INNER JOIN " . $PAccessDb . ".accessforms df
		        ON df.accessform_id = d.accessform_id
		       AND upper(df.accessform_name) = upper('" . $formSafe . "')
		       AND upper(df.accessform_defaulttype) = 'DEFAULT'
		LEFT JOIN " . $PAccessDb . ".accessforms sf
		        ON upper(sf.accessform_name) = upper('" . $formSafe . "')
		       AND sf.accessschema_id = '" . $schemaSafe . "'
		LEFT JOIN " . $PAccessDb . ".accessfields s
		        ON s.accessform_id = sf.accessform_id
		       AND lower(s.accessfield_fieldcode) = lower(d.accessfield_fieldcode)
		       " . $typeFilterS . "
		WHERE 1=1 " . $typeFilterD . "
		GROUP BY lower(d.accessfield_fieldcode), d.accessfield_type
		ORDER BY (ifnull(MIN(d.accessfield_order), 0) = 0) ASC, ifnull(MIN(d.accessfield_order), 0) ASC, MIN(d.accessfield_id) ASC";
   // echo "<br>".$primary;
	$probe = mysqli_query($connection, $primary);
	if ($probe && mysqli_num_rows($probe) > 0)
		return mysqli_query($connection, $primary);

	// Safety fallback -- only reached when this form has NO DEFAULT accessform
	// registered at all (older forms that were only ever registered per-schema).
	// Preserves the original schema-first / DEFAULT-second behaviour so nothing
	// that renders today can suddenly render empty.
	$legacyType = '';
	if (!empty($PType)) {
		$legacyType = " AND upper(accessfield_type) = upper('" . mysqli_real_escape_string($connection, $PType) . "') ";
	}
	$legacyBase = "SELECT lower(accessfield_fieldcode) AS fieldcode,
	                      ifnull(accessfield_hide, 0)  AS is_hidden,
	                      ifnull(accessfield_order, 0) AS field_order,
	                      ifnull(accessfield_size, 6)  AS field_size
	               FROM " . $PAccessDb . ".accessfields
	               INNER JOIN " . $PAccessDb . ".accessforms
	                       ON " . $PAccessDb . ".accessforms.accessform_id = " . $PAccessDb . ".accessfields.accessform_id
	               WHERE upper(accessform_name) = upper('" . $formSafe . "') " . $legacyType;
	$legacyOrder  = " ORDER BY (ifnull(accessfield_order,0) = 0) ASC, ifnull(accessfield_order,0) ASC, accessfield_id ASC";
	$legacySchema = $legacyBase . " AND accessschema_id = '" . $schemaSafe . "'" . $legacyOrder;
	// echo "<br>".$legacySchema;
	$legacyProbe  = mysqli_query($connection, $legacySchema);
	if ($legacyProbe && mysqli_num_rows($legacyProbe) > 0)
		return mysqli_query($connection, $legacySchema);
	return mysqli_query($connection, $legacyBase . " AND upper(accessform_defaulttype) = 'DEFAULT'" . $legacyOrder);
}

// ============================================================
// STEP 1b — Shared render loop (N independent column streams, one CSS grid).
//
// Replaces the old copy-pasted while-loop AND the L/R two-stream packer
// (render_fields_tag_row / render_fields_column_tags / render_fields_flush_block
// -- all removed). The old two-stream code drifted diagonally because its
// columns had no shared row grid; this one pins every field to an explicit
// grid-row so column-A "row 3" and column-B "row 3" always sit at the same y.
//
// COLUMN COUNT
//   $cols (4th arg): 2 (default), 3, 4 or 6 -- an explicit request wins.
//   $cols = 0 => AUTO: 3 columns when EVERY non-full field has an explicit
//   accessfield_size <= 4 (the confirm/approve, JobCard, Fleet "three
//   columns of 4" case), otherwise 2. A form with size-6 or unset fields
//   is therefore ALWAYS 2 columns -- the existing, working 2-col forms are
//   byte-for-byte unchanged.
//   columnWidth = 12 / numCols (2->6, 3->4, 4->3, 6->2).
//
// PASS 1 -- decide each field's COLUMN index (0 .. numCols-1) over the
//   FULL list (hidden included), by flat-packing a 12-unit row: a field
//   never straddles a column boundary (if it would, it jumps to the next
//   column); a field wider than one column is clamped to columnWidth;
//   overflow past 12 starts a new pack row. That column index is fixed --
//   hiding a field never moves it to another column.
//   size>=10 or $soloFields -> FULL (its own full-width row).
//
// PASS 2 -- place only the VISIBLE fields. Every column has its OWN row
//   cursor, stacked independently. So hiding a field in column 1 pulls the
//   rest of column 1 up one row while columns 0 and 2 stay exactly where
//   they were. Small fields pass-1 put in the same column still share a row.
//
// Hidden fields are emitted display:none AFTER the grid (JS still reads
// them). One <div class='render-grid'> (12 tracks, row-gap:0, css/style.css);
// each field `grid-column: <start> / span <=columnWidth>` (or `1 / span 12`
// full) + `grid-row: <n>`. RTL automatic (grid lines count from the right
// under direction:rtl). Per-field markup is byte-identical to the old loop.
// ============================================================
// $placeholderCodes (optional): fieldcodes that a form's module/permission gate turned OFF. They must
//   still have a $fieldHtml entry (any value) so PASS 1 counts them when packing columns -- that keeps
//   every other field in the same left/right column whether the gate is on or off -- but PASS 2 draws
//   nothing for them (no cell, no hidden div; the form emits its own hidden fallback input).
function render_fields_grid($render_result, $fieldHtml, $soloFields, $cols = 0, $placeholderCodes = array()) {
	// Normalise codes to lowercase
	$fieldHtml        = array_change_key_case($fieldHtml, CASE_LOWER);
	$soloFields       = array_map('strtolower', (array)$soloFields);
	$placeholderCodes = array_map('strtolower', (array)$placeholderCodes);

	// Keep only the fields this form actually built HTML for, in order.
	$fields = array();
	$registeredCodes = array();
	while ($rf = mysqli_fetch_assoc($render_result)) {
		if (isset($fieldHtml[$rf['fieldcode']])) {
			$fields[] = $rf;
			$registeredCodes[$rf['fieldcode']] = true;
		}
	}

	// Fallback for any field the form built HTML for but whose accessfield row
	// never came back from $render_result (not registered for this form/schema,
	// not just hidden) -- e.g. missing from the DEFAULT accessform. Without this,
	// such a field's <input> never prints at all, so any JS reading it by name
	// throws on a missing element instead of just seeing an invisible field.
	// $placeholderCodes are excluded here -- those are a deliberate module/permission
	// gate where the form already emits its own hidden fallback input, so adding
	// one here too would just duplicate the element name.
	$missingHtml = "";
	foreach ($fieldHtml as $code => $html) {
		if (!isset($registeredCodes[$code]) && !in_array($code, $placeholderCodes)) {
			$missingHtml .= "<div style='display:none' id='{$code}FieldCol'>" . $html . "</div>";
		}
	}

	// -- Column count: explicit $cols wins; else auto (3 only when every
	//    non-full field is an explicit size <= 4, otherwise 2).
	$numCols = (int)$cols;
	if ($numCols < 1) {
		$sawField = false;
		$allNarrow = true;
		foreach ($fields as $rf) {
			if (in_array($rf['fieldcode'], $soloFields)) continue;
			$s = (int)$rf['field_size'];
			if ($s < 1)  $s = 6;   // unset counts as "wide" -> stays 2-col
			if ($s >= 10) continue;
			$sawField = true;
			if ($s > 4) { $allNarrow = false; break; }
		}
		$numCols = ($sawField && $allNarrow) ? 3 : 2;
	}
	if ($numCols > 6) $numCols = 6;
	if (12 % $numCols !== 0) $numCols = 2;      // columns must sit on the 12-track grid
	$colWidth = intdiv(12, $numCols);           // 2->6, 3->4, 4->3, 6->2

	// -- PASS 1: fixed column index per field, over the FULL list.
	$col  = array();   // fieldcode => int 0..numCols-1, or 'FULL'
	$used = 0;          // units consumed on the current pack row (0..12)
	foreach ($fields as $rf) {
		$code = $rf['fieldcode'];
		$size = (int)$rf['field_size'];
		if ($size < 1) $size = 6;

		if (in_array($code, $soloFields) || $size >= 10) {
			$col[$code] = 'FULL';
			$used = 0;
			continue;
		}
		$span = ($size > $colWidth) ? $colWidth : $size;
		$idx  = intdiv($used, $colWidth);
		if ($used + $span > ($idx + 1) * $colWidth) {   // would straddle -> next column
			$idx++;
			$used = $idx * $colWidth;
		}
		if ($idx >= $numCols) { $idx = 0; $used = 0; }  // past the last column -> new pack row
		$col[$code] = $idx;
		$used += $span;
	}

	// -- PASS 2: place the VISIBLE fields; every column stacks independently.
	$hiddenHtml = "";
	$curRow  = array_fill(0, $numCols, 1);
	$curUsed = array_fill(0, $numCols, 0);

	// Emit the field <div>s in READING order -- down column 0, down column 1,
	// ... -- instead of raw accessfield_order. A full-width field closes the
	// current "band" and starts a new one, so anything before it stays before
	// it. Every field still carries its own explicit grid-column / grid-row,
	// so this reordering changes NOT ONE PIXEL of layout: it only makes Tab,
	// Enter (EnableEnterAsTab walks the DOM) and screen-reader order follow the
	// columns the user actually sees -- even after a hidden/omitted field has
	// shifted the packing. Sort key: [band, columnBucket, gridRow, startLine,
	// seq]; the trailing seq is a stable-sort tiebreaker (usort isn't stable
	// before PHP 8).
	$items = array();
	$band  = 0;
	$seq   = 0;

	foreach ($fields as $rf) {
		$code = $rf['fieldcode'];

		if (in_array($code, $placeholderCodes)) continue;   // counted in PASS 1 only, nothing drawn

		if (!empty($rf['is_hidden'])) {
			$hiddenHtml .= "<div style='display:none' id='{$code}FieldCol'>" . $fieldHtml[$code] . "</div>";
			continue;
		}

		$size = (int)$rf['field_size'];
		if ($size < 1) $size = 6;
		$c = isset($col[$code]) ? $col[$code] : 0;

		if ($c === 'FULL') {
			$gr = 1;
			for ($i = 0; $i < $numCols; $i++) {
				$free = $curUsed[$i] > 0 ? $curRow[$i] + 1 : $curRow[$i];
				if ($free > $gr) $gr = $free;
			}
			$style = "grid-column: 1 / span 12; grid-row: {$gr};";
			for ($i = 0; $i < $numCols; $i++) { $curRow[$i] = $gr + 1; $curUsed[$i] = 0; }
			// column bucket $numCols => sorts after every real column of this band
			$key = array($band, $numCols, $gr, 0, $seq++);
			$band++;
		} else {
			$span = ($size > $colWidth) ? $colWidth : $size;
			if ($curUsed[$c] + $span > $colWidth) { $curRow[$c]++; $curUsed[$c] = 0; }
			$startLine = 1 + $c * $colWidth + $curUsed[$c];
			$style = "grid-column: {$startLine} / span {$span}; grid-row: {$curRow[$c]};";
			$key = array($band, $c, $curRow[$c], $startLine, $seq++);
			$curUsed[$c] += $span;
		}

		$items[] = array(
			'key'  => $key,
			'html' => "<div class='render-field-col field-col' id='{$code}FieldCol' style=\"{$style}\"><div class='field-row'>" . $fieldHtml[$code] . "</div></div>",
		);
	}

	usort($items, function ($a, $b) { return $a['key'] <=> $b['key']; });

	$html = "<div class='render-grid'>";
	foreach ($items as $it) $html .= $it['html'];
	$html .= "</div>";
	echo $html . $hiddenHtml . $missingHtml;
}

// ============================================================
// Shared "generic mandatory-check" JS-array builder -- companion to
// get_mandatory()/render_fields_grid() above, same division of labor:
// the FORM builds its own per-field map (fieldcode -> DOM element name +
// structural existence 'gate', same role $fieldHtml plays for
// render_fields_grid()); this function is the shared engine that turns it
// into the array literal js/CheckMandatoryFields.js expects, driven purely
// off accessfields (accessfield_mandatory, already resolved into
// $FieldArray[code]['MandatoryLabel'] by get_mandatory()).
//
// Fixes the "only the fields someone remembered to hardcode were ever
// enforced" gap: any fieldcode in $fieldMap picks up whatever mandatory
// setting accessfields actually has for it, with no per-field code. First
// extracted from Form_AdjustmentRequest.php's CheckFields() (2026-09-18).
//
// $fieldMap: array( fieldcode => array('el' => 'formElementName', 'gate' => bool), ... )
//   'el'   the field's own <input>/<select> name/id on the form (read via
//          x.<el>.value in JS -- 'x' must be the form's own document.<name>
//          alias, same convention CheckFields() already uses everywhere).
//   'gate' whether the field is even rendered as a real editable input
//          right now (vs a hidden fallback) -- e.g. Module_Project==1.
//          A field behind a false gate can NEVER be reported mandatory,
//          no matter what accessfields says, so a hidden fallback field
//          never blocks a submit the user has no way to fix.
// $mandatorySuffixKey: the form's own $FieldArray key for the translated
//   "is mandatory!" suffix (e.g. 'adjustmentrequestmandatory'), appended
//   to each field's own FieldLabel for the alert() text.
//
// Returns a comma-newline-joined string of JS object literals, meant to be
// dropped straight into a heredoc: CheckMandatoryFields([{$xMandatoryFieldsJs}]).
// Usage (per form):
//   $xMandatoryFieldMap = array(
//     'xdate' => array('el' => 'txtDate', 'gate' => true),
//     'xproject' => array('el' => 'txtProjectCode', 'gate' => ($Module_Project == 1)),
//   );
//   $xMandatoryFieldsJs = build_mandatory_fields_js($FieldArray, $xMandatoryFieldMap, 'xmandatory');
// ============================================================
// 'hardcoded' (optional, per field, default false): when true, 'mandatory'
// is decided ONLY by 'gate' -- accessfields/MandatoryLabel is never
// consulted, so no admin/schema setting can turn this field optional. For
// core fields the business logic itself requires (never a per-company
// configuration choice). 'gate' still applies either way -- a hardcoded
// field behind an off module/permission flag is still never mandatory.
// 'labelCode' (optional, per field): use $FieldArray[labelCode]['FieldLabel']
// as the alert's full, already-translated message instead of composing
// "<FieldLabel> <suffix>" from $mandatorySuffixKey -- for forms (e.g. Journal)
// that already have a complete, separately-captioned alert fieldcode per
// field. Omitted entirely by every pre-existing caller, so default behavior
// is unchanged.
function build_mandatory_fields_js($FieldArray, $fieldMap, $mandatorySuffixKey) {
	$parts = array();
	foreach ($fieldMap as $code => $def) {
		if (!empty($def['hardcoded']))
			$mandatory = !empty($def['gate']) ? 1 : 0;
		else
			$mandatory = (!empty($def['gate']) && !empty($FieldArray[$code]['MandatoryLabel'])) ? 1 : 0;
		if (!empty($def['labelCode']))
			$label = addslashes($FieldArray[$def['labelCode']]['FieldLabel']);
		else
			$label = addslashes($FieldArray[$code]['FieldLabel'] . ' ' . $FieldArray[$mandatorySuffixKey]['FieldLabel']);
		$parts[] = "{ value: x.{$def['el']}.value, mandatory: {$mandatory}, el: x.{$def['el']}, label: '{$label}' }";
	}
	return implode(",\n\t\t", $parts);
}

// ============================================================
// Indexed variant of build_mandatory_fields_js() -- for repeating grid rows
// instead of a single static form (e.g. an item-grid "Add Row" submit),
// where the same fieldcode's DOM element name repeats per row as
// <el>[vrec] rather than being a single fixed x.<el>. Pairs with
// js/CheckMandatoryFields.js's CheckMandatoryIndexedFields(fields, vrec),
// which resolves each element as document.getElementById(el + '[' + vrec + ']')
// at call time -- so this function only needs to bake the STATIC per-field
// data (mandatory flag + label), not any per-row value.
//
// $fieldMap: same shape as build_mandatory_fields_js() -- array(fieldcode
//   => array('el' => 'elementBaseName', 'gate' => bool)).
// Returns a comma-newline-joined string of `'elementBaseName': { mandatory, label }`
// entries, meant to be dropped into an object literal: { {$xGridMandatoryFieldsJs} }.
// ============================================================
// 'hardcoded' (optional, per field, default false): same meaning as in
// build_mandatory_fields_js() above -- 'gate' alone decides 'mandatory',
// accessfields/MandatoryLabel is never consulted for that field.
// 'labelCode' (optional, per field): same meaning as in
// build_mandatory_fields_js() above -- uses that fieldcode's own FieldLabel
// as the full alert message instead of composing one from the shared suffix.
function build_indexed_mandatory_fields_js($FieldArray, $fieldMap, $mandatorySuffixKey) {
	$parts = array();
	foreach ($fieldMap as $code => $def) {
		if (!empty($def['hardcoded']))
			$mandatory = !empty($def['gate']) ? 1 : 0;
		else
			$mandatory = (!empty($def['gate']) && !empty($FieldArray[$code]['MandatoryLabel'])) ? 1 : 0;
		if (!empty($def['labelCode']))
			$label = addslashes($FieldArray[$def['labelCode']]['FieldLabel']);
		else
			$label = addslashes($FieldArray[$code]['FieldLabel'] . ' ' . $FieldArray[$mandatorySuffixKey]['FieldLabel']);
		$parts[] = "'{$def['el']}': { mandatory: {$mandatory}, label: '{$label}' }";
	}
	return implode(",\n\t\t", $parts);
}

if (!function_exists('h')) {
	function h($value)
	{
		return htmlspecialchars((string)$value, ENT_QUOTES);
	}
}

// ============================================================
// Shared "results list" grid-table renderer -- header row + colored/
// alternating data rows + an ordered, variable-length list of row-action
// icon columns (edit/delete/preview/duplicate/... -- forms differ in how
// many and which). Column set/order comes from the same ordered-visible-
// fieldcode-list shape get_fields_for_render() produces (accessfield_type
// ='grid'). Companion to render_fields_grid() above -- same idea, applied
// to the read-only results table instead of the entry-form fields.
//
// First extracted from Form_JournalButton.php's own
// renderJournalButtonTableHtml() (2026-08-13). The row-coloring/
// style5-style8/#1e87a5-highlight/grid-action-cell/grid-action-img/
// search-grid-header-cell conventions baked in here are confirmed shared
// with Form_SubGroup.php's own (still hardcoded-column) grid too --
// independently re-derived there, not copied from Form_JournalButton.php
// -- so this is a real repeated pattern, not a one-form guess.
//
// $cellValueCallback: callable($fieldcode, $row) -> string (already
// HTML-escaped), the grid's own equivalent of $fieldHtml -- inherently
// per-form, since it's the only piece that actually knows the row shape.
//
// $actions: ordered array of action-icon column definitions, e.g.
//   array(
//     array('enabled' => $FA_Mod == 1, 'icon' => 'img/edit.png',
//           'title' => $FieldArray['editrecord']['FieldLabel'],
//           'onclick' => "SetButton('%s');"),
//     array('enabled' => $FA_Del == 1, 'omit_when_disabled' => false,
//           'icon' => 'img/delete.png',
//           'title' => $FieldArray['deleterecord']['FieldLabel'],
//           'onclick' => "confirm_delete('%s');"),
//   )
// Any number of actions, any order -- not hardcoded to exactly "edit
// then delete". 'omit_when_disabled' defaults true: header+cell fully
// absent when disabled (matches every known form's edit column). Set
// false to keep the column present but empty when disabled (matches
// every known form's delete column, so the grid's column count stays
// stable regardless of per-user delete permission, instead of the whole
// table reflowing). '%s' in 'onclick' is replaced with the row's own
// (already HTML-escaped) id.
//
// $options: 'id_key' (default 'id'), 'selected_id', 'grid_color1',
// 'grid_color2', 'selected_color' (default '#1e87a5'), 'style_normal'
// (default 'style5'), 'style_selected' (default 'style8'), 'wrapper_id'
// (default 'tablespan'), 'wrapper_class' (default 'table-responsive
// pt-3'), 'no_records_text'.
// ============================================================
function render_grid_table($rows, $FieldArray, $gridColumns, $cellValueCallback, $actions = array(), $options = array())
{
	$idKey         = isset($options['id_key']) ? $options['id_key'] : 'id';
	$selectedId    = isset($options['selected_id']) ? $options['selected_id'] : '';
	$gridColor1    = isset($options['grid_color1']) ? $options['grid_color1'] : '';
	$gridColor2    = isset($options['grid_color2']) ? $options['grid_color2'] : '';
	$selectedColor = isset($options['selected_color']) ? $options['selected_color'] : '#1e87a5';
	$styleNormal   = isset($options['style_normal']) ? $options['style_normal'] : 'style5';
	$styleSelected = isset($options['style_selected']) ? $options['style_selected'] : 'style8';
	$wrapperId     = isset($options['wrapper_id']) ? $options['wrapper_id'] : 'tablespan';
	$wrapperClass  = isset($options['wrapper_class']) ? $options['wrapper_class'] : 'table-responsive pt-3';
	$noRecordsText = isset($options['no_records_text']) ? $options['no_records_text'] : 'No records found.';

	// Normalize once so the header loop and every row loop agree on column count.
	$visibleActions = array();
	foreach ($actions as $action) {
		$enabled = !empty($action['enabled']);
		$omitWhenDisabled = array_key_exists('omit_when_disabled', $action) ? $action['omit_when_disabled'] : true;
		if (!$enabled && $omitWhenDisabled) continue;
		$action['enabled'] = $enabled;
		$visibleActions[] = $action;
	}

	ob_start();
	echo "<div id='" . h($wrapperId) . "' class='" . h($wrapperClass) . "'>
	<table class='table table-bordered table-sm' style='font-size:11px;'>
	<thead><tr>";
	foreach ($visibleActions as $action) {
		echo "<th class='grid-action-cell'>&nbsp;</th>";
	}
	foreach ($gridColumns as $code) {
		if (!isset($FieldArray[$code])) continue;
		echo "<th class='search-grid-header-cell'><span class='search-grid-header-label'>" . h($FieldArray[$code]['FieldLabel']) . "</span></th>";
	}
	echo "</tr></thead><tbody>";
	if (count($rows) > 0) {
		for ($i = 0; $i < count($rows); $i++) {
			$row = $rows[$i];
			$rowId = isset($row[$idKey]) ? $row[$idKey] : '';
			$Color = ($i % 2 == 0) ? $gridColor1 : $gridColor2;
			$stylefont = $styleNormal;
			if ($selectedId !== '' && $rowId == $selectedId) {
				$Color = $selectedColor;
				$stylefont = $styleSelected;
			}
			echo "<tr style='background-color:" . h($Color) . ";'>";
			foreach ($visibleActions as $action) {
				echo "<td class='grid-action-cell'>";
				if ($action['enabled']) {
					$onclick = sprintf($action['onclick'], h($rowId));
					$iconClass = isset($action['class']) ? $action['class'] : 'grid-action-img';
					echo "<img border='0' src='" . h($action['icon']) . "' class='" . h($iconClass) . "' title='" . h($action['title']) . "' onmouseover=\"this.style.cursor='pointer'\" onclick=\"$onclick\">";
				} else {
					echo "&nbsp;";
				}
				echo "</td>";
			}
			foreach ($gridColumns as $code) {
				if (!isset($FieldArray[$code])) continue;
				echo "<td><span class='$stylefont'>" . call_user_func($cellValueCallback, $code, $row) . "</span></td>";
			}
			echo "</tr>";
		}
	} else {
		$colspan = count($visibleActions) + count($gridColumns);
		echo "<tr><td colspan='$colspan' align='center'><span class='style1'>" . h($noRecordsText) . "</span></td></tr>";
	}
	echo "</tbody></table></div>";
	return ob_get_clean();
}

function get_labelnames($PFormname,$PAccessDb,$PAccessId,$PFieldName,$connection){
    // same lookup as get_labelnames_bylanguage(), which loads the labels once per page
    return get_labelnames_bylanguage($PFormname,$PAccessDb,$_SESSION['languageid'] ?? '',$PFieldName,$connection);

    // Debugging output for label fetch
    //echo "<script>console.log('Label fetch: form=" . addslashes($PFormname) . ", field=" . addslashes($PFieldName) . ", dbLabel=" . addslashes($PAccessDb) . ", accessid=" . addslashes($PAccessId) . "');</script>";

    $query_labels="SELECT Caption_name from ".$PAccessDb.".captions ";
	  //  inner join ".$PAccessDb.".access on ".$PAccessDb.".access.language_id=".$PAccessDb.".captions.language_id
	$query_labels.=" where upper(Caption_form)=upper('".$PFormname."')
	    and upper(Caption_type)=upper('label')";
	    //and ".$PAccessDb.".access.access_id='".$PAccessId."'
	$query_labels.="and lower(Caption_component)=lower('".$PFieldName."')  
		and language_id =". $_SESSION['languageid']." limit 1";
    
    // Debug: Show the actual query
    //echo "<script>console.log('SQL Query: " . addslashes($query_labels) . "');</script>";
    
    $result_labels= mysqli_query($connection, $query_labels);
    
    // Debug: Check for query errors
    //if(!$result_labels) {
    //    echo "<script>console.log('SQL ERROR: " . addslashes(mysqli_error($connection)) . "');</script>";
    //    return '';
    //}
    
    // Debug: Check rows returned
    $num_rows = mysqli_num_rows($result_labels);
    //echo "<script>console.log('Query returned " . $num_rows . " rows');</script>";
    
    $row_label=mysqli_fetch_row($result_labels);
    
    if($row_label) {
        //echo "<script>console.log('Caption found: " . addslashes($row_label[0]) . "');</script>";
        return $row_label[0];
    } else {
        //echo "<script>console.log('NO CAPTION FOUND - row is null');</script>";
        return '';
    }
}
function get_labelbuttons($PAccessDb,$PAccessId,$connection){

	$query_labels="select Caption_code,Caption_name,caption_title from ".$PAccessDb.".captions ";
				//inner join ".$PAccessDb.".access on ".$PAccessDb.".access.language_id=".$PAccessDb.".captions.language_id

	$query_labels.=" where upper(Caption_type)=upper('label')
				and upper(Caption_labeltype)=upper('Button') ";
			//	and ".$PAccessDb.".access.access_id='".$PAccessId."' 
	$query_labels.=" and language_id = ".$_SESSION['languageid'];
	//echo$query_labels."<BR>";
	$result_labels= mysqli_query($connection,$query_labels);
	return $result_labels;
}

// ============================================================
// Pre-login label lookup (e.g. index.php). Same captions table as get_labelnames(),
// but keyed directly off language_id instead of access_id: pre-login pages have a
// language the user picked (session/dropdown) but no access_id yet, since no login
// has succeeded. Used for every displayed string on such pages (field labels, button
// text, headings, messages) by varying $PFieldName - there is no separate mandatory/
// order/hide concept here, unlike accessfields-driven data-entry forms.
// ============================================================
function get_labelnames_bylanguage($PFormname,$PAccessDb,$PLanguageId,$PFieldName,$connection){

    // Load all labels of this language ONCE per page. One query per label scanned the whole
    // captions table each time (upper()/lower() cannot use an index) and pages with many
    // labels ran past the 30 second limit.
    static $cache = array();
    $cacheKey = $PAccessDb.'|'.$PLanguageId;

    if (!isset($cache[$cacheKey])) {
        $cache[$cacheKey] = array();
        $query_labels="SELECT Caption_form, Caption_component, Caption_name from ".$PAccessDb.".captions
            where Caption_type='label'
            and language_id='".$PLanguageId."'";
        $result_labels= mysqli_query($connection, $query_labels);
        while($result_labels && ($row_label=mysqli_fetch_row($result_labels))) {
            $key = strtolower(rtrim((string)$row_label[0])).'|'.strtolower(rtrim((string)$row_label[1]));
            if (!isset($cache[$cacheKey][$key])) $cache[$cacheKey][$key] = $row_label[2];
        }
    }

    $key = strtolower(rtrim((string)$PFormname)).'|'.strtolower(rtrim((string)$PFieldName));
    return isset($cache[$cacheKey][$key]) ? $cache[$cacheKey][$key] : '';
}


function initFormLanguageUI($PFormname, $PAccessDb, $connection, &$FieldArray, &$ButtonArray = null)
{
	$language_id = '';

	
	if (isset($_SESSION['languageid']) && $_SESSION['languageid'] != '') {
		$language_id = $_SESSION['languageid'];
	}

	if ($language_id == '' && isset($_SESSION['accessid']) && $_SESSION['accessid'] != '') {
		$safeAccessId = mysqli_real_escape_string($connection, $_SESSION['accessid']);

		$query_lang = "SELECT language_id
					   FROM ".$PAccessDb.".access
					   WHERE access_id = '".$safeAccessId."'
					   LIMIT 1";

		$result_lang = mysqli_query($connection, $query_lang);

		if ($result_lang && mysqli_num_rows($result_lang) > 0) {
			$row_lang = mysqli_fetch_row($result_lang);
			$language_id = $row_lang[0];
			$_SESSION['languageid'] = $language_id;
		}
	}

		$language_name = 'English';
		$lang_code = 'EN';
		$language_alignment = 'ltr';

	if ($language_id != '') {
		$safeLanguageId = mysqli_real_escape_string($connection, $language_id);

	$query_language = "SELECT language_name, lang_code, language_alignment
                   FROM ".$PAccessDb.".languages
                   WHERE language_id = '".$safeLanguageId."'
                   LIMIT 1";

		$result_language = mysqli_query($connection, $query_language);

		if ($result_language && mysqli_num_rows($result_language) > 0) {
			$row_language = mysqli_fetch_assoc($result_language);

			if (isset($row_language['language_name']) && $row_language['language_name'] != '') {
				$language_name = trim($row_language['language_name']);
			}

			if (isset($row_language['lang_code']) && $row_language['lang_code'] != '') {
				$lang_code = strtoupper(trim($row_language['lang_code']));
			}
			if (isset($row_language['language_alignment']) && $row_language['language_alignment'] != '') {
		  		$language_alignment = strtolower(trim($row_language['language_alignment']));
			}
		}
	}

	$is_rtl = 0;

	if ($language_alignment != 'rtl') {
    $language_alignment = 'ltr';
}

$is_rtl = ($language_alignment == 'rtl') ? 1 : 0;

$_SESSION['languageid'] = $language_id;
$_SESSION['language_name'] = $language_name;
$_SESSION['lang_code'] = $lang_code;
$_SESSION['language_alignment'] = $language_alignment;
$_SESSION['is_rtl'] = $is_rtl;

	if (is_array($FieldArray) && $language_id != '') {
		foreach ($FieldArray as $vFieldCode => $vFieldData) {
			$vDbLabel = get_labelnames_bylanguage($PFormname, $PAccessDb, $language_id, $vFieldCode, $connection);

			if ($vDbLabel != '') {
				$FieldArray[$vFieldCode]['FieldLabel'] = $vDbLabel;
			}
		}
	}

	if (is_array($ButtonArray) && $language_id != '') {
		$safeLanguageId = mysqli_real_escape_string($connection, $language_id);

		$query_buttons = "SELECT Caption_code, Caption_name, caption_title
						  FROM ".$PAccessDb.".captions
						  WHERE language_id = '".$safeLanguageId."'
						  AND upper(Caption_type) = upper('label')
						  AND upper(Caption_labeltype) = upper('Button')";

		$result_buttons = mysqli_query($connection, $query_buttons);

		if ($result_buttons) {
			while ($row_button = mysqli_fetch_row($result_buttons)) {
				$ButtonArray[$row_button[0]]['ButtonLabel'] = $row_button[1];
				$ButtonArray[$row_button[0]]['ButtonTitle'] = $row_button[2];
			}
		}
	}

	return array(
		'language_id'     => $language_id,
		'language_name'   => $language_name,
		'lang_code'       => $lang_code,
		'language_alignment' => $language_alignment,
		'is_rtl'          => $is_rtl,

		'dir' 			  => $language_alignment,
		'html_lang'       => strtolower($lang_code),

		'class'           => ($is_rtl == 1 ? 'rtl-direction rtl-container' : 'ltr-direction'),
		'body_class'      => ($is_rtl == 1 ? 'rtl-direction rtl-container' : 'ltr-direction'),
		'container_class' => ($is_rtl == 1 ? 'rtl-direction rtl-container' : 'ltr-direction'),

		'align'           => ($is_rtl == 1 ? 'right' : 'left'),
		'opposite_align'  => ($is_rtl == 1 ? 'left' : 'right')
	);
}

function uiBodyAttr($ui, $extraClass = '')
{
	if (!is_array($ui)) {
		return "class='".trim($extraClass)."'";
	}

	return "dir='".$ui['dir']."' class='".trim($ui['body_class'].' '.$extraClass)."'";
}

;
function uiClass($ui, $extraClass = '')
{
	if (!is_array($ui)) {
		return trim($extraClass);
	}

	return trim($ui['class'].' '.$extraClass);
}


function uiContainerClass($ui, $extraClass = '')
{
	if (!is_array($ui)) {
		return trim($extraClass);
	}

	return trim($ui['container_class'].' '.$extraClass);
}

function get_belongstogroup($PAccessDb,$PAccessId,$connection){

	$query_belongs="select access_belongstogrp from ".$PAccessDb.".access where access_id='".$PAccessId."' and root_level='".mysqli_real_escape_string($connection,$_SESSION['root_level'])."'";
	$result= mysqli_query($connection,$query_belongs);
	$row = mysqli_fetch_row($result);
	$belongstogroup=$row[0];
	return $belongstogroup;
}

function get_conditionsonforms($PDefaultForm_id,$PAccessSchema_id,$Pgroup_AccessSchema_id,$PAccess_Type,$PAccessApplication_id,$connection){

	$query="select condition_id,condition_event,condition_name,condition_description,condition_fromvalue,
			condition_tovalue,condition_actiontype,condition_formtype,condition_caption from ".$_SESSION['dbLabel'].".conditions
			where upper(condition_type)=upper('form')  and accessapplication_id='".$PAccessApplication_id."'";
		$query=$query." and upper(condition_actiontype)=upper('condition')";	
		if($PAccess_Type=='User')				
					$query=$query." and (condition_id not in(select condition_id_default from ".$_SESSION['dbLabel'].".conditions where condition_id_default is not null
						and (accessschema_id='".$Pgroup_AccessSchema_id."' or accessschema_id='".$PAccessSchema_id."'))
						and condition_defaulttype='Default' and accessform_id='".$PDefaultForm_id."')  
						or (condition_id_default not in (select condition_id_default from ".$_SESSION['dbLabel'].".conditions where condition_id_default is not null
						and accessschema_id='".$PAccessSchema_id."') and condition_defaulttype='Group' and accessschema_id='".$Pgroup_AccessSchema_id."'
						and accessform_id_default='".$PDefaultForm_id."') ";
		if($PAccess_Type=='Group')
			$query=$query." and upper(condition_defaulttype)=upper('Default') and condition_id not in (select condition_id_default from ".$_SESSION['dbLabel'].".conditions where accessschema_id='".$PAccessSchema_id."'
							and condition_id_default is not null)
							and accessform_id='".$PDefaultForm_id."'";

	
	$result = mysqli_query($connection,$query);
	return $result;
}


function getdatestatus($PAccessSchema_id,$PAccessDb,$PType,$PPosted,$PDate,$connection){
	
	$query_datestatus="select ".$PAccessDb.".CheckUserSchemaRestrictions('".$PDate."','".$PPosted."','".$PAccessSchema_id."','".$PType."') from dual ";
	$result= mysqli_query($connection,$query_datestatus);
	$row_date=mysqli_fetch_row($result);
	return $row_date[0];
}

function getEventConditions($PEvent,$PLoginSchema,$PAccessDb,$PAccessId,$PAccessSchemaId,$PTransId,$PFormName,$PTemp){

	include("config.inc.php");
	$conn = mysqli_connect($config['dbServer'],$config['dbUser_log'],$config['dbPass_log'])
		or die("Could not connect to DB");

	mysqli_select_db($conn,$PAccessDb) or die("Could not find DB");
	
	$query_usercondition="select condition_index from ".$_SESSION['dbLabel'].".conditions 
					inner join accessforms on accessforms.accessform_id=conditions.accessform_id
					where upper(accessform_name)=upper('".$PFormName."') and conditions.accessschema_id='".$PAccessSchemaId."'
					and upper(condition_event)=upper('".$PEvent."')";
				
	$resultusercondition= mysqli_query($conn,$query_usercondition);
	
	
	$ResultArray   = Array();
	//Default value in Array= true
	$ResultArray['status']='1';
	$ResultArray['message']='';
	
	fbegin($connection);
	while($row_index=mysqli_fetch_row($resultusercondition)){
			//Calling procedure
			$resultvars = mysqli_query($conn,"set @PResult :='1',@PMessage=''");
			
			$query = "call ".$_SESSION['dbLabel'].".get_conditionresult('".$row_index[0]."','".$PLoginSchema."','".$PAccessSchemaId."','".$PAccessId."','FormSalesOrder','".$PTemp."','".$PTransId."',@PResult,@PMessage) ";
			
			$result = mysqli_query($conn,$query);
			$message=mysqli_error($conn);
		
			$queryresult = " select @PResult,@PMessage from dual";
			$resultconditions = mysqli_query($conn,$queryresult);
			$row_condition=mysqli_fetch_row($resultconditions);
			
			if($row_condition[0]==0){
				$ResultArray['status']='0';
				$ResultArray['message']=$row_condition[1];
				break;
			}
	}
	fcommit($connection);
	return $ResultArray;
}

//Check if Div type has filters in access
function CheckAccessFiltersDiv($PFieldName,$PFormType,$PAccessSchema_Id,$PAccessDb,$connection){

	$query= " select distinct Divisions.Divisions_Code, Divisions_Name from divisions ".
				" inner join divisiontypes on divisiontypes.DivisionTypes_Id=divisions.DivisionTypes_Id ". 
				" inner join ".$PAccessDb.".conditions on conditions.condition_fromvalue=divisions.Divisions_Id ".
				" and upper(condition_name)=upper('$PFieldName') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '') ".
				" and upper(DivisionTypes_Name)=upper('$PFieldName') ";
	//echo$query."<BR>";			
	$result = mysqli_query($connection,$query) or die(mysqli_error($connection));
	$FilterExist  = mysqli_num_rows($result);

	return $FilterExist;
}

function CheckAccessFilters($PFieldName,$PFormType,$PAccessSchema_Id,$PAccessDb,$connection){

	if(strtoupper($PFieldName)==strtoupper('groupcode')){
		$query= " select distinct grouping.group_code, group_name from grouping ".
				" inner join ".$PAccessDb.".conditions on conditions.condition_fromvalue=grouping.group_id ".
				" and upper(condition_name)=upper('groupcode') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')";
	}
	
	else if(strtoupper($PFieldName)==strtoupper('warehousecode')){
		$query= " select distinct warehouse.warehouse_code, warehouse_name from warehouse ".
				" inner join ".$PAccessDb.".conditions on conditions.condition_fromvalue=warehouse.warehouse_id ".
				" and upper(condition_name)=upper('warehousecode') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')";
			
	}
	
	else if(strtoupper($PFieldName)==strtoupper('subgroupcode')){
		$query= " select distinct subgroup.subgroup_code, subgroup_name from subgroup ".
				" inner join ".$PAccessDb.".conditions on conditions.condition_fromvalue=subgroup.subgroup_id ".
				" and upper(condition_name)=upper('subgroupcode') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')";
	}
	
	else if(strtoupper($PFieldName)==strtoupper('areacode')){
		$query= " select distinct area.area_code, area_name from area ".
				" inner join ".$PAccessDb.".conditions on conditions.condition_fromvalue=area.Increment ".
				" and upper(condition_name)=upper('areacode') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')";
	}
		
	$result = mysqli_query($connection,$query) or die(mysqli_error($connection));
	$FilterExist  = mysqli_num_rows($result);

	return $FilterExist;
}

function CheckAccessFiltersLedger($PFieldName,$PFormType,$PAccessSchema_Id,$PAccessDb,$connection){
	$query= " select distinct ledger.ledger_number, ifnull(conditions.condition_include,0) from ledger ".
				" inner join ".$PAccessDb.".conditions on conditions.condition_fromvalue=ledger.ledger_id ".
				" and upper(condition_name)=upper('ledgernumber') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')";
	$result = mysqli_query($connection,$query) or die(mysqli_error($connection));
	//echo$query;
	return $result;
}

function GetAccessFiltersDivQuery($PFieldName,$PFormType,$PAccessSchema_Id,$PAccessDb,$connection){

		$Q='Q'.$PFieldName;
		
		$query= "Inner join ( select distinct Divisions.Divisions_Code as code,condition_fromvalue,condition_name ".
				" from ".$PAccessDb.".conditions ".
				" Inner join Divisions  on Divisions.Divisions_Id=conditions.condition_fromvalue ".
				" inner join divisiontypes on divisiontypes.DivisionTypes_Id=divisions.DivisionTypes_Id ". 
				" where upper(condition_name)=upper('$PFieldName') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '') ".
				" and upper(DivisionTypes_Name)=upper('$PFieldName') ) $Q ";
		return $query;		
}

function GetAccessFiltersQuery($PFieldName,$PFormType,$PAccessSchema_Id,$PAccessDb,$connection){

	if(strtoupper($PFieldName)==strtoupper('groupcode')){
		$query= "Inner join ( select distinct g1.group_code as code,condition_fromvalue,condition_name ".
				" from ".$PAccessDb.".conditions ".
				" Inner join grouping g1 on g1.group_id=conditions.condition_fromvalue ".
				" where upper(condition_name)=upper('groupcode') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')) QG ";
				
	}
	
	else if(strtoupper($PFieldName)==strtoupper('warehousecode')){
		$query= "Inner join ( select distinct w1.warehouse_code as code,condition_fromvalue,condition_name ".
				" from ".$PAccessDb.".conditions ".
				" Inner join warehouse w1 on w1.warehouse_id=conditions.condition_fromvalue ".
				" where upper(condition_name)=upper('warehousecode') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')) QW ";
	}
	
	else if(strtoupper($PFieldName)==strtoupper('subgroupcode')){
		$query= "Inner join ( select distinct s1.subgroup_code as code,condition_fromvalue,condition_name ".
				" from ".$PAccessDb.".conditions ".
				" Inner join subgroup s1 on s1.subgroup_id=conditions.condition_fromvalue ".
				" where upper(condition_name)=upper('subgroupcode') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')) QS ";
			
	}
	
	else if(strtoupper($PFieldName)==strtoupper('areacode')){
		$query= "Inner join ( select distinct a1.area_code as code,condition_fromvalue,condition_name ".
				" from ".$PAccessDb.".conditions ".
				" Inner join area a1 on a1.area_id=conditions.condition_fromvalue ".
				" where upper(condition_name)=upper('areacode') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')) Q6 ";
			//	" on (area.area_code like concat(Q6.code,'%')) ";
	}
	
	else if(strtoupper($PFieldName)==strtoupper('ledgernumber')){
		$query= " Inner join (select  l1.ledger_number as code".
				" from ".$PAccessDb.".conditions ".
				" Inner join ledger l1 on l1.ledger_id=conditions.condition_fromvalue ".
				//" Inner join ledger l2 on (l2.ledger_number like concat(l1.ledger_number,'%')) ".
				" where upper(condition_name)=upper('ledgernumber') ".
				" and upper(condition_actiontype)=upper('filter') ".
				" and upper(condition_formtype)=upper('$PFormType') ".
				" and accessschema_id='".$PAccessSchema_Id."' ".
				" and (condition_fromvalue is not null and condition_fromvalue != '')) QL";
			 
	}
	
	return $query;
}

function CheckTab($PTabName,$PAccessDb,$PAccessSchema_id,$PFormName,$connection){
	  $query = " select ".$PAccessDb.".TabForm_Visibility('".$PTabName."','".$PAccessSchema_id."','".$PFormName."') ";
	
	//  exit;
	$result = mysqli_query($connection,$query);
	$row_result=mysqli_fetch_row($result);
	$displaytab=$row_result[0];
	
	return $displaytab;
}

function Check_AllowedModule($PCycleName,$PCompanyID,$PAccessDb,$connection){
	$vAllowedModule=0;
	$query="select ".$PAccessDb.".Check_AllowedModule('".$PCycleName."','".$PCompanyID."') ";
	//echo$query."<BR>";
	$result = mysqli_query($connection,$query);
	$row_result=mysqli_fetch_row($result);
	$vAllowedModule=$row_result[0];
	
	return $vAllowedModule;
}



// Allows only one safe SELECT query for dashboard charts.

function validateDashboardSelectQuery($sql, &$error = '')
{
    $sql = trim((string)$sql);

    if ($sql === '') {
        $error = 'Query is empty.';
        return false;
    }

    // Remove UTF-8 BOM
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);

    // Block null bytes
    if (strpos($sql, "\0") !== false) {
        $error = 'Invalid query content.';
        return false;
    }

    // Block comments because attackers can hide payloads
    if (preg_match('/(--|#|\/\*)/', $sql)) {
        $error = 'SQL comments are not allowed.';
        return false;
    }

    // Only one statement
    if (strpos($sql, ';') !== false) {
        $error = 'Only one SQL statement is allowed.';
        return false;
    }

    $normalized = strtolower(preg_replace('/\s+/', ' ', $sql));
    $normalized = trim($normalized);

    // Query must start with SELECT
    if (!preg_match('/^select\s+/i', $normalized)) {
        $error = 'Only SELECT queries are allowed.';
        return false;
    }

    $blocked = array(
        'insert', 'update', 'delete', 'drop', 'alter', 'create', 'truncate',
        'replace', 'rename', 'call', 'exec', 'execute',
        'grant', 'revoke', 'commit', 'rollback',
        'lock', 'unlock',
        'outfile', 'dumpfile', 'load_file',
        'information_schema', 'performance_schema', 'mysql.',
        'sleep', 'benchmark'
    );

    foreach ($blocked as $word) {
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $normalized)) {
            $error = 'Blocked SQL keyword/function: ' . $word;
            return false;
        }
    }

    /*
        Allow SELECT ... UNION SELECT ...
        Allow SELECT ... UNION ALL SELECT ...
        Allow SELECT ... UNION DISTINCT SELECT ...

        But every UNION part must also start with SELECT.
    */
    $parts = preg_split('/\bunion(?:\s+all|\s+distinct)?\b/i', $normalized);

    if (!$parts || count($parts) == 0) {
        $error = 'Invalid query.';
        return false;
    }

    foreach ($parts as $index => $part) {
        $part = trim($part);

        if ($part == '') {
            $error = 'Invalid UNION query part.';
            return false;
        }

        if (!preg_match('/^select\s+/i', $part)) {
            $error = 'Every UNION part must be a SELECT query.';
            return false;
        }
    }

    return true;
}

if (!function_exists('userCanManageAccessFormFields')) {
    function userCanManageAccessFormFields($accessSchemaId, $dbLabel) {
        $result = getformdetails('AccessForm', $accessSchemaId, $dbLabel);
        $row = mysqli_fetch_row($result);
        return ($row && intval($row[7]) == 1 && intval($row[2]) == 1);
    }
}
if (!function_exists('normalizeRenderedAccessFieldCodes')) {
    function normalizeRenderedAccessFieldCodes($fieldCodes) {
        if (!is_array($fieldCodes)) return array();
        $normalized = array();
        foreach ($fieldCodes as $code) {
            $code = strtolower(trim((string)$code));
            if ($code == '') continue;
            if (!in_array($code, $normalized)) $normalized[] = $code;
        }
        return $normalized;
    }
}

if (!function_exists('isRenderedAccessFieldFunctionalType')) {
    function isRenderedAccessFieldFunctionalType($accessFieldType) {
        $accessFieldType = strtolower(trim((string)$accessFieldType));
        return in_array($accessFieldType, array('mainform', 'mainmulti', 'grid', 'summary', 'preview', 'search', 'report'));
    }
}

if (!function_exists('loadRenderedAccessFields')) {
    function loadRenderedAccessFields($connection, $dbLabel, $accessSchemaId, $formName, $fieldCodes, $accessFieldType = '') {
        $codes = normalizeRenderedAccessFieldCodes($fieldCodes);
        $hasCodes = count($codes) > 0;
        $accessFieldType = strtolower(trim((string)$accessFieldType));
        $hasValidType = isRenderedAccessFieldFunctionalType($accessFieldType);

        if (!$hasCodes && !$hasValidType) return array();
        if ($accessFieldType != '' && !$hasValidType) return array();

        $dbLabelSafe = str_replace('`', '``', $dbLabel);
        $escapedCodes = array();
        foreach ($codes as $code) {
            $escapedCodes[] = "'" . mysqli_real_escape_string($connection, $code) . "'";
        }
        $formNameSafe = mysqli_real_escape_string($connection, $formName);
        $schemaSafe = mysqli_real_escape_string($connection, $accessSchemaId);
        $typeFilter = '';
        if ($hasValidType) {
            $typeSafe = mysqli_real_escape_string($connection, $accessFieldType);
            $typeFilter = " AND lower(af.accessfield_type) = lower('" . $typeSafe . "') ";
        }
        $codeFilter = '';
        if ($hasCodes) {
            $codeFilter = " AND lower(af.accessfield_fieldcode) IN (" . implode(',', $escapedCodes) . ") ";
        }
        $orderBy = $hasCodes
            ? "FIELD(lower(af.accessfield_fieldcode), " . implode(',', $escapedCodes) . "), ifnull(af.accessfield_order,999999), af.accessfield_id"
            : "ifnull(af.accessfield_order,999999), af.accessfield_id";
        $query = "SELECT af.accessfield_id, lower(af.accessfield_fieldcode) AS fieldcode, af.accessfield_fieldname, ifnull(af.accessfield_order,999999) AS accessfield_order, ifnull(af.accessfield_hide,0) AS is_hidden, ifnull(af.accessfield_edit,0) AS can_edit, ifnull(af.accessfield_mandatory,0) AS is_mandatory, ifnull(af.accessfield_searchable,0) AS is_searchable, ifnull(af.accessfield_preview,0) AS is_preview
                 FROM `" . $dbLabelSafe . "`.accessfields af
                 INNER JOIN `" . $dbLabelSafe . "`.accessforms f ON f.accessform_id = af.accessform_id
                 WHERE f.accessschema_id = '" . $schemaSafe . "'
                 AND upper(f.accessform_name) = upper('" . $formNameSafe . "')
                 AND lower(ifnull(af.accessfield_type,'')) <> 'translation'
                 " . $typeFilter . "
                 " . $codeFilter . "
                 ORDER BY " . $orderBy;
        $result = mysqli_query($connection, $query);
        $rows = array();
        if (!$result) return $rows;
        while ($row = mysqli_fetch_assoc($result)) {
            if (isset($_SESSION['languageid']) && $_SESSION['languageid'] != '') {
                $translatedFieldName = get_labelnames_bylanguage($formName, $dbLabel, $_SESSION['languageid'], $row['fieldcode'], $connection);
                if ($translatedFieldName != '') {
                    $row['accessfield_fieldname'] = $translatedFieldName;
                }
            }
            $rows[] = $row;
        }
        return $rows;
    }
}

if (!function_exists('updateRenderedAccessFieldHidden')) {
    function updateRenderedAccessFieldHidden($connection, $dbLabel, $accessSchemaId, $formName, $fieldCodes, $accessFieldId, $hidden, $settings = null, $accessFieldType = '') {
        if (!userCanManageAccessFormFields($accessSchemaId, $dbLabel)) return array('success' => false, 'message' => 'Access denied.');
        $codes = normalizeRenderedAccessFieldCodes($fieldCodes);
        $hasCodes = count($codes) > 0;
        $accessFieldType = strtolower(trim((string)$accessFieldType));
        $hasValidType = isRenderedAccessFieldFunctionalType($accessFieldType);

        if (!$hasCodes && !$hasValidType) return array('success' => false, 'message' => 'Invalid field list.');
        if ($accessFieldType != '' && !$hasValidType) return array('success' => false, 'message' => 'Invalid field type.');

        $dbLabelSafe = str_replace('`', '``', $dbLabel);
        $fieldIdSafe = mysqli_real_escape_string($connection, $accessFieldId);
        $schemaSafe = mysqli_real_escape_string($connection, $accessSchemaId);
        $formNameSafe = mysqli_real_escape_string($connection, $formName);
        $typeFilter = '';
        if ($hasValidType) {
            $typeSafe = mysqli_real_escape_string($connection, $accessFieldType);
            $typeFilter = " AND lower(af.accessfield_type) = lower('" . $typeSafe . "') ";
        }
        $query = "SELECT af.accessfield_id, lower(af.accessfield_fieldcode) AS fieldcode, lower(af.accessfield_type) AS fieldtype
          FROM `" . $dbLabelSafe . "`.accessfields af
          INNER JOIN `" . $dbLabelSafe . "`.accessforms f ON f.accessform_id = af.accessform_id
          WHERE af.accessfield_id = '" . $fieldIdSafe . "'
          AND f.accessschema_id = '" . $schemaSafe . "'
          AND upper(f.accessform_name) = upper('" . $formNameSafe . "')
          AND lower(ifnull(af.accessfield_type,'')) <> 'translation'
          " . $typeFilter . "
          LIMIT 1";
        $result = mysqli_query($connection, $query);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        if (!$row) return array('success' => false, 'message' => 'Invalid field.');
        if ($hasCodes && !in_array(strtolower($row['fieldcode']), $codes)) return array('success' => false, 'message' => 'Invalid field.');
        $hidden = intval($hidden) == 1 ? 1 : 0;
        $edit = is_array($settings) && isset($settings['edit']) ? (intval($settings['edit']) == 1 ? 1 : 0) : 0;
        $mandatory = is_array($settings) && isset($settings['mandatory']) ? (intval($settings['mandatory']) == 1 ? 1 : 0) : 0;
        $searchable = is_array($settings) && isset($settings['searchable']) ? (intval($settings['searchable']) == 1 ? 1 : 0) : 0;
        $preview = is_array($settings) && isset($settings['preview']) ? (intval($settings['preview']) == 1 ? 1 : 0) : 0;
        $scopeCookie = 'datacom_accessfields_apply_all_' . md5(strtolower(trim((string)$formName)));
        $applyAll = isset($_COOKIE[$scopeCookie]) && $_COOKIE[$scopeCookie] === '1';
        $fieldTypeSafe = mysqli_real_escape_string($connection, $row['fieldtype']);
        $fieldCodeSafe = mysqli_real_escape_string($connection, $row['fieldcode']);
        $where = "upper(f.accessform_name) = upper('" . $formNameSafe . "')
                  AND lower(af.accessfield_type) = '" . $fieldTypeSafe . "'
                  AND lower(af.accessfield_fieldcode) = '" . $fieldCodeSafe . "'";
        if (!$applyAll) $where .= " AND f.accessschema_id = '" . $schemaSafe . "'";
        $update = "UPDATE `" . $dbLabelSafe . "`.accessfields af
                   INNER JOIN `" . $dbLabelSafe . "`.accessforms f ON f.accessform_id = af.accessform_id
                   SET accessfield_hide = " . $hidden . ",
                       accessfield_edit = " . $edit . ",
                       accessfield_mandatory = " . $mandatory . ",
                       accessfield_searchable = " . $searchable . ",
                       accessfield_preview = " . $preview . "
                   WHERE " . $where;
        if (!mysqli_query($connection, $update)) return array('success' => false, 'message' => mysqli_error($connection));
        return array('success' => true, 'message' => 'Saved.');
    }
}

   if (!function_exists('renderAccessFieldsModal')) {
    function renderAccessFieldsModal($dbLabel, $connection, $formName = '')
    {
        $modalFieldArray = array();

        $modalFieldArray['accessfieldstitle']['FieldLabel']      = 'Fields';
        $modalFieldArray['accessfieldsmainform']['FieldLabel']   = 'Main Form';
        $modalFieldArray['accessfieldsgrid']['FieldLabel']       = 'Detail Grid';
        $modalFieldArray['accessfieldssummary']['FieldLabel']    = 'Summary';
		$modalFieldArray['accessfieldspreview']['FieldLabel'] = 'Preview';
$modalFieldArray['accessfieldssearch']['FieldLabel']  = 'Search';
$modalFieldArray['accessfieldsreport']['FieldLabel']  = 'Report';
        $modalFieldArray['accessfieldsfieldname']['FieldLabel']  = 'Field Name';
        $modalFieldArray['accessfieldsedit']['FieldLabel']       = 'Edit';
        $modalFieldArray['accessfieldsmandatory']['FieldLabel']  = 'Mandatory';
        $modalFieldArray['accessfieldssearchable']['FieldLabel'] = 'Searchable';
        $modalFieldArray['accessfieldspreview']['FieldLabel']    = 'Preview';
        $modalFieldArray['accessfieldshidden']['FieldLabel']     = 'Hidden';

        $modalFieldArray['accessfieldssave']['FieldLabel']       = 'Save';
        $modalFieldArray['accessfieldsapplyall']['FieldLabel']   = 'Apply to all users';
        $modalFieldArray['accessfieldsclose']['FieldLabel']      = 'Close';

        $modalUi = initFormLanguageUI(
            'AccessForm',
            $dbLabel,
            $connection,
            $modalFieldArray
        );

        $labels = array(
            'title'        => $modalFieldArray['accessfieldstitle']['FieldLabel'],
            'mainform'     => $modalFieldArray['accessfieldsmainform']['FieldLabel'],
            'grid'         => $modalFieldArray['accessfieldsgrid']['FieldLabel'],
            'summary'      => $modalFieldArray['accessfieldssummary']['FieldLabel'],
			'previewscope' => $modalFieldArray['accessfieldspreview']['FieldLabel'],
			'searchscope'  => $modalFieldArray['accessfieldssearch']['FieldLabel'],
			'reportscope'  => $modalFieldArray['accessfieldsreport']['FieldLabel'],
            'fieldname'    => $modalFieldArray['accessfieldsfieldname']['FieldLabel'],
            'edit'         => $modalFieldArray['accessfieldsedit']['FieldLabel'],
            'mandatory'    => $modalFieldArray['accessfieldsmandatory']['FieldLabel'],
            'searchable'   => $modalFieldArray['accessfieldssearchable']['FieldLabel'],
            'preview'      => $modalFieldArray['accessfieldspreview']['FieldLabel'],
            'hidden'       => $modalFieldArray['accessfieldshidden']['FieldLabel'],

            'save'         => $modalFieldArray['accessfieldssave']['FieldLabel'],
            'applyall'     => $modalFieldArray['accessfieldsapplyall']['FieldLabel'],
            'close'        => $modalFieldArray['accessfieldsclose']['FieldLabel']
        );

        $headerRtlClass = !empty($modalUi['is_rtl'])
            ? ' field-settings-modal__header--rtl'
            : '';

        $headerDir = !empty($modalUi['is_rtl']) ? 'rtl' : 'ltr';
		$availableScopes = array(
		    'mainform' => false,
		    'grid'     => false,
		    'summary'  => false,
		    'preview'  => false,
		    'search'   => false,
		    'report'   => false
		);
		
		if ($formName != '') {
		
		    $dbLabelSafe = str_replace('`', '``', $dbLabel);
		    $formNameSafe = mysqli_real_escape_string($connection, $formName);
		    $schemaSafe = mysqli_real_escape_string(
		        $connection,
		        $_SESSION['accessschemaid']
		    );
		
		    $scopeQuery = "
    SELECT DISTINCT LOWER(af.accessfield_type) AS accessfield_type
    FROM `" . $dbLabelSafe . "`.accessfields af
    INNER JOIN `" . $dbLabelSafe . "`.accessforms f
        ON f.accessform_id = af.accessform_id
    WHERE UPPER(f.accessform_name) = UPPER('" . $formNameSafe . "')
      AND f.accessschema_id = '" . $schemaSafe . "'
";
		
		    $scopeResult = mysqli_query($connection, $scopeQuery);
		
		    if ($scopeResult) {
		        while ($scopeRow = mysqli_fetch_assoc($scopeResult)) {
		            $scopeName = strtolower($scopeRow['accessfield_type']);
		
		            if (isset($availableScopes[$scopeName])) {
		                $availableScopes[$scopeName] = true;
		            }
		        }
		    }
		}
        ob_start();
        ?>

        <script type="text/javascript">
        window.accessFieldsLabels = <?php
            echo json_encode(
                $labels,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        ?>;
        </script>

        <div class="modal fade field-settings-modal"
             id="field-settings-modal"
             tabindex="-1"
             role="dialog"
             aria-hidden="true">

            <div class="modal-dialog modal-lg" role="document">

                <div class="modal-content field-settings-modal__content">

                    <div class="modal-header field-settings-modal__header<?php echo $headerRtlClass; ?>"
                         dir="<?php echo $headerDir; ?>">
						<div class="Topbar-title">
                        <h6 class="modal-title field-settings-modal__title">
                            <?php
                            echo htmlspecialchars(
                                $labels['title'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </h6>

                        <select id="field-settings-modal-scope"
                                class="topbar-select"
                                title="<?php echo htmlspecialchars($labels['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                onchange="changeAccessFieldsScope(this);return false;">

                         <?php if ($availableScopes['mainform']) { ?>
							<option value="mainform">
							    <?php echo htmlspecialchars($labels['mainform'], ENT_QUOTES, 'UTF-8'); ?>
							</option>
							<?php } ?>

							<?php if ($availableScopes['grid']) { ?>
							<option value="grid">
							    <?php echo htmlspecialchars($labels['grid'], ENT_QUOTES, 'UTF-8'); ?>
							</option>
							<?php } ?>

							<?php if ($availableScopes['summary']) { ?>
							<option value="summary">
							    <?php echo htmlspecialchars($labels['summary'], ENT_QUOTES, 'UTF-8'); ?>
							</option>
							<?php } ?>

							<?php if ($availableScopes['preview']) { ?>
							<option value="preview">
							    <?php echo htmlspecialchars($labels['previewscope'], ENT_QUOTES, 'UTF-8'); ?>
							</option>
							<?php } ?>

							<?php if ($availableScopes['search']) { ?>
							<option value="search">
							    <?php echo htmlspecialchars($labels['searchscope'], ENT_QUOTES, 'UTF-8'); ?>
							</option>
							<?php } ?>

							<?php if ($availableScopes['report']) { ?>
							<option value="report">
							    <?php echo htmlspecialchars($labels['reportscope'], ENT_QUOTES, 'UTF-8'); ?>
							</option>
							<?php } ?>

                        </select> </div>

                        <div class="field-settings-modal__actions">

                            <label for="field-settings-apply-all" class="text-white mb-0">
                                <input type="checkbox" id="field-settings-apply-all" checked>
                                <?php echo htmlspecialchars($labels['applyall'], ENT_QUOTES, 'UTF-8'); ?>
                            </label>

                            <button type="button"
                                    class="btn-top btn-top-success"
                                    onclick="saveAccessFieldsModal();return false;">

                                <i class="fa fa-save"></i>

                                <span>
                                    <?php echo htmlspecialchars($labels['save'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>

                            </button>

                            <button type="button"
                                    class="btn-top btn-top-danger"
                                    onclick="closeAccessFieldsModal();return false;">

                                <i class="fa fa-times"></i>

                                <span>
                                    <?php echo htmlspecialchars($labels['close'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>

                            </button>

                        </div>

                    </div>

                    <div class="modal-body field-settings-modal__body"
                         id="field-settings-modal-body">
                    </div>

                </div>

            </div>

        </div>

        <script type="text/javascript">
        (function () {
            var checkbox = document.getElementById('field-settings-apply-all');
            if (!checkbox) return;
            var cookieName = <?php echo json_encode('datacom_accessfields_apply_all_' . md5(strtolower(trim((string)$formName)))); ?>;
            function saveScope() {
                var path = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1);
                document.cookie = cookieName + '=' + (checkbox.checked ? '1' : '0') + '; path=' + path + '; SameSite=Lax';
            }
            checkbox.addEventListener('change', saveScope);
            saveScope();
        }());
        </script>

        <?php

        return ob_get_clean();
    }
}



/* =====================================================================================
 * AZAR: Finish Production / Semi Production - mode, form permission, FG/SF item rules, server-side gate.
 *   FINISH : Form_Assemble.php        (permission form 'Production')
 *   SEMI   : Form_SemiProduction.php  (permission form 'SemiProduction')
 * Only decides WHICH mode a request belongs to, whether the user may work in it and whether the item is
 * allowed. Stock, costing, journals and posting stay in Form_Assemble_Actions.php / CopyData_TempAssemble.
 *   FINISH items: SemiFinished = 0 AND Pack = 0 AND (Production = 1 OR ReverseProduction = 1)
 *   SEMI   items: SemiFinished = 1 AND Pack = 0
 * Documents are split by the SemiFinished flag of their item only, so no historical document disappears.
 * ===================================================================================== */
if (!function_exists('prod_rq')) {

	/* Request value without relying on register_globals. */
	function prod_rq($name)
	{
		if (isset($_POST[$name])) return is_array($_POST[$name]) ? '' : (string)$_POST[$name];
		if (isset($_GET[$name])) return is_array($_GET[$name]) ? '' : (string)$_GET[$name];
		return '';
	}

	/* Requested mode: constant set by Form_SemiProduction.php, else prodmode parameter. '' when none. */
	function prod_req_mode()
	{
		if (defined('PROD_MODE')) return PROD_MODE === 'SEMI' ? 'SEMI' : 'FINISH';
		$m = strtoupper(trim(prod_rq('prodmode')));
		return ($m === 'SEMI' || $m === 'FINISH') ? $m : '';
	}

	function prod_mode()
	{
		$m = prod_req_mode();
		return $m === '' ? 'FINISH' : $m;
	}

	/* Permission form identity used for the access check only. */
	function prod_access_form($mode)
	{
		return $mode === 'SEMI' ? 'SemiProduction' : 'Production';
	}

	function prod_home($mode)
	{
		return $mode === 'SEMI' ? 'Form_SemiProduction.php' : 'Form_Assemble.php';
	}

	function prod_title($mode)
	{
		return $mode === 'SEMI' ? 'Semi Production' : 'Finish Production';
	}

	/* Rights of the current user on a mode's form: array(view, add, mod, del) as ints. */
	function prod_rights($mode)
	{
		$r = array('view' => 0, 'add' => 0, 'mod' => 0, 'del' => 0);
		if (!function_exists('getformdetails')) return $r;
		$res = getformdetails(function_exists('proddiv_form') ? proddiv_form(prod_access_form($mode)) : prod_access_form($mode), $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
		$row = $res ? mysqli_fetch_row($res) : null;
		if (!$row) return $r;
		$r['add']  = (int)$row[1];
		$r['mod']  = (int)$row[2];
		$r['del']  = (int)$row[3];
		$r['view'] = (int)$row[7];
		return $r;
	}

	/* Item Type (items.items_type) is the production classification: SEMIFINISHED = Semi Production output, FINISHEDGOOD = Packing output.
	   PACKING (packaging material) and a blank type are not production outputs. Accounts and pack explosion keep their legacy flags. */
	function prod_type_of_mode($mode)
	{
		return $mode === 'SEMI' ? 'SEMIFINISHED' : 'FINISHEDGOOD';
	} 

	function prod_mode_of_type($type)
	{
		$t = strtoupper(trim((string)$type));
		return $t === 'SEMIFINISHED' ? 'SEMI' : ($t === 'FINISHEDGOOD' ? 'FINISH' : '');
	}

	function prod_type_sql($a = 'Items', $col = 'items_type')
	{
		/* the Item Type of an ITEM comes from its checkboxes (same rule the Items form saves); items.items_type is not read */
		if ($col === 'items_type')
			return "(CASE WHEN IFNULL($a.Item_Pack,0)=1 THEN 'PACKING' WHEN IFNULL($a.Item_SemiFinished,0)=1 THEN 'SEMIFINISHED' WHEN IFNULL($a.Item_Production,0)=1 THEN 'FINISHEDGOOD' ELSE 'RAWMATERIAL' END)";
		return "UPPER(TRIM(IFNULL($a.$col,'')))";
	}

	/* SQL predicate on an Items alias: the item's Item Type belongs to the mode. */
	function prod_item_pred($mode, $a = 'Items')
	{
		return "(" . prod_type_sql($a) . "='" . prod_type_of_mode($mode) . "')";
	}

	/* Same predicate for lookups that start from an item (job cards, pre-production plans): no document header exists yet. */
	function prod_doc_pred($mode, $a = 'Items')
	{
		return prod_item_pred($mode, $a);
	}

	/* Document partition predicate on a production header alias: the Production_ItemType saved on the document. */
	function prod_hdr_pred($mode, $a = 'Production')
	{
		return "(" . prod_type_sql($a, 'Production_ItemType') . "='" . prod_type_of_mode($mode) . "')";
	}

	function prod_item_exists($c, $code)
	{
		$code = mysqli_real_escape_string($c, $code);
		$r = mysqli_query($c, "SELECT 1 FROM Items WHERE Item_Code='$code' LIMIT 1");
		return $r && mysqli_fetch_row($r) ? true : false;
	}

	function prod_item_eligible($c, $mode, $code)
	{
		$code = mysqli_real_escape_string($c, $code);
		$r = mysqli_query($c, "SELECT 1 FROM Items WHERE Item_Code='$code' AND " . prod_item_pred($mode) . " LIMIT 1");
		return $r && mysqli_fetch_row($r) ? true : false;
	}

	/* Item Type of an item, upper case: '' when it has none, null when the item does not exist. */
	function prod_item_type($c, $code)
	{
		$code = mysqli_real_escape_string($c, $code);
		$r = mysqli_query($c, "SELECT " . prod_type_sql('Items') . " FROM Items WHERE Item_Code='$code' LIMIT 1");
		$row = $r ? mysqli_fetch_row($r) : null;
		return $row ? (string)$row[0] : null;
	}

	/* Mode of an item by its Item Type ('' when the item is unknown, untyped or Packing). */
	function prod_item_mode($c, $code)
	{
		$t = prod_item_type($c, $code);
		return $t === null ? '' : prod_mode_of_type($t);
	}

	/* Item code of an existing document: pending (temp) copy first, else the posted one. */
	function prod_doc_item($c, $id)
	{
		$id = (float)$id;
		if ($id <= 0) return '';
		foreach (array('temp_production', 'production') as $t) {
			$r = mysqli_query($c, "SELECT Item_Code FROM $t WHERE Production_ID=$id LIMIT 1");
			$row = $r ? mysqli_fetch_row($r) : null;
			if ($row && $row[0] !== null && $row[0] !== '') return (string)$row[0];
		}
		return '';
	}

	/* Item Type saved on an existing document (the pending copy when there is one, else the posted one; the first row found decides, a blank type is never completed from the other table): '' when it has none, null when not found. */
	function prod_doc_type($c, $id, $tables = '')
	{
		$id = (float)$id;
		if ($id <= 0) return null;
		$list = $tables === 'temp_production' ? array('temp_production') : array('temp_production', 'production');
		foreach ($list as $t) {
			$r = mysqli_query($c, "SELECT UPPER(TRIM(IFNULL(Production_ItemType,''))) FROM $t WHERE Production_ID=$id LIMIT 1");
			$row = $r ? mysqli_fetch_row($r) : null;
			if ($row) return (string)$row[0];
		}
		return null;
	}

	/* Mode of an existing document by its saved type: '' when not found, 'UNTYPED' when it has no Semi/Packing type. */
	function prod_doc_mode($c, $id)
	{
		$t = prod_doc_type($c, $id);
		if ($t === null) return '';
		$m = prod_mode_of_type($t);
		return $m === '' ? 'UNTYPED' : $m;
	}

	function prod_type_msg($type, $mode)
	{
		$t = strtoupper(trim((string)$type));
		$own = $mode === 'SEMI' ? 'Semi Finished' : 'Finished Good';
		if ($t === '') return 'It has no Item Type. Set its Item Type to ' . $own . ' in the Items form.';
		if ($t === 'PACKING') return 'Item Type Packing is for packaging materials and cannot be produced.';
		if ($t === 'SEMIFINISHED' || $t === 'FINISHEDGOOD') return 'Its Item Type is ' . ($t === 'SEMIFINISHED' ? 'Semi Finished' : 'Finished Good') . ', which belongs to ' . prod_title($t === 'SEMIFINISHED' ? 'SEMI' : 'FINISH') . '.';
		return 'Its Item Type is ' . $t . ', which is not handled in the production cycle.';
	}

	/* Saves the Item Type on a new production header and verifies it. The type comes from the header's output item (or,
	   when $srcId is given, from the saved type of the source document) and must be the type of the form's mode.
	   A saved type is never changed. Returns '' on success, else the refusal text. */
	function prod_save_type($c, $table, $id, $mode, $srcId = 0)
	{
		$want = prod_type_of_mode($mode);
		$t = strtolower($table) === 'production' ? 'production' : 'temp_production';
		$id = (float)$id;
		if ($id <= 0) return 'The Item Type of the document could not be saved. Nothing was created.';
		if ((float)$srcId > 0) {
			$have = prod_doc_type($c, $srcId);
		} else {
			$r = mysqli_query($c, "SELECT " . prod_type_sql('i') . " FROM $t p JOIN Items i ON i.Item_Code = p.Item_Code WHERE p.Production_ID = $id");
			$row = $r ? mysqli_fetch_row($r) : null;
			$have = $row ? (string)$row[0] : null;
		}
		if ($have === null) return 'The Item Type of the document could not be determined: no output item. Nothing was created.';
		if ($have !== $want) return 'The output item cannot be used in ' . prod_title($mode) . '. ' . prod_type_msg($have, $mode) . ' Nothing was created.';
		if (!mysqli_query($c, "UPDATE $t SET Production_ItemType = '$want' WHERE Production_ID = $id AND TRIM(IFNULL(Production_ItemType,'')) = ''")) return 'The Item Type of the document could not be saved. Nothing was created.';
		$r = mysqli_query($c, "SELECT UPPER(TRIM(IFNULL(Production_ItemType,''))) FROM $t WHERE Production_ID = $id");
		$row = $r ? mysqli_fetch_row($r) : null;
		return ($row && $row[0] === $want) ? '' : 'The Item Type of the document could not be saved. Nothing was created.';
	}

	/* A posted production copied to the temp tables for editing keeps its saved type. Returns '' on success, else the refusal text. */
	function prod_load_type($c, $id)
	{
		$id = (float)$id;
		if ($id <= 0 || !mysqli_query($c, "UPDATE temp_production t JOIN production p ON p.Production_ID = t.Production_ID SET t.Production_ItemType = p.Production_ItemType WHERE t.Production_ID = $id AND TRIM(IFNULL(t.Production_ItemType,'')) = ''"))
			return 'The Item Type of the document could not be loaded. The document was not opened.';
		$r = mysqli_query($c, "SELECT UPPER(TRIM(IFNULL(Production_ItemType,''))) FROM temp_production WHERE Production_ID = $id");
		$row = $r ? mysqli_fetch_row($r) : null;
		return ($row && prod_mode_of_type($row[0]) !== '') ? '' : 'This document has no Item Type classification (Semi Production or Packing). It was not opened.';
	}

	/* Posting: the pending document must carry this mode's type before the copy; afterwards the posted row gets the same type. */
	function prod_post_check($c, $id, $mode)
	{
		$t = prod_doc_type($c, $id, 'temp_production');
		if ($t === null) return 'The pending document was not found. The posting was cancelled.';
		if ($t === '') return 'The pending document has no Item Type classification. The posting was cancelled.';
		return $t === prod_type_of_mode($mode) ? '' : 'The pending document is classified as ' . $t . ', which does not belong to ' . prod_title($mode) . '. The posting was cancelled.';
	}

	function prod_post_type($c, $id, $mode)
	{
		$want = prod_type_of_mode($mode);
		$id = (float)$id;
		if ($id <= 0 || !mysqli_query($c, "UPDATE production SET Production_ItemType = '$want' WHERE Production_ID = $id AND TRIM(IFNULL(Production_ItemType,'')) = ''"))
			return 'The Item Type of the document could not be saved. The posting was cancelled.';
		$r = mysqli_query($c, "SELECT UPPER(TRIM(IFNULL(Production_ItemType,''))) FROM production WHERE Production_ID = $id");
		$row = $r ? mysqli_fetch_row($r) : null;
		return ($row && $row[0] === $want) ? '' : 'The Item Type of the document could not be saved. The posting was cancelled.';
	}

	function prod_deny($mode, $msg, $redirect)
	{
		if ($redirect) {
			header('Location: ./' . prod_home($mode) . '?' . (function_exists('proddiv_qs') ? proddiv_qs() . '&' : '') . 'message=' . rawurlencode($msg));
		} else {
			echo json_encode(array(array('message' => $msg, 'transid' => '', 'totalQty' => 0)));
		}
		exit;
	}

	/* Does this Actions request answer with a redirect (true) or with JSON (false)? */
	function prod_redirect_req()
	{
		$act = prod_rq('mode');
		$main = prod_rq('mainmode');
		$redirectModes = array('post', 'cancel', 'editdt', 'loadmaterials', 'loadmaterialsproj', 'addNonStock', 'changecurrency',
			'changeprodqty', 'changeprodqtyideal', 'submitrecord', 'editqty', 'transferDataFG');
		return in_array($act, $redirectModes, true) ||
			($act === '' && in_array($main, array('delete', 'deletepending', 'search', 'loadpreprod', 'loadsorder', 'duplicateProduction'), true));
	}

	/*
	 * Server-side gate for Form_Assemble_Actions.php. Authoritative: it does not
	 * trust the page. Call once, right after the DB connection is open.
	 * Returns the effective mode.
	 */
	function prod_gate($c)
	{
		$act      = prod_rq('mode');
		$main     = prod_rq('mainmode');
		$actmode  = prod_rq('actionmode');
		$sprd     = prod_rq('SPrdId');
		if ($sprd === '') $sprd = prod_rq('PrdId');

		$readOnly = array('CheckQtyExists', 'CheckExtraInfo', 'checkduplicate', 'getitemname');
		$redirect = prod_redirect_req();

		$req = prod_req_mode();

		// 1. effective mode: the document's own item decides; else the posted item; else the request.
		$docMode = '';
		if ($sprd !== '' && is_numeric($sprd)) $docMode = prod_doc_mode($c, $sprd);
		$postedItem = trim(prod_rq('txtItemCodeFG'));
		if ($postedItem === '') $postedItem = trim(prod_rq('PPrdItemCode'));
		$itemMode = $postedItem !== '' ? prod_item_mode($c, $postedItem) : '';
		if ($docMode === 'UNTYPED')
			prod_deny($req !== '' ? $req : 'FINISH', 'This document has no Item Type classification (Semi Production or Packing). It cannot be handled until it is reviewed.', $redirect);

		$mode = $docMode !== '' ? $docMode : ($req !== '' ? $req : ($itemMode !== '' ? $itemMode : 'FINISH'));
		$isRead = in_array($act, $readOnly, true) || ($act === '' && $main === 'search');
		// Read-only helper calls that carry no document, item or mode: allow when the user may view either form.
		if ($isRead && $docMode === '' && $req === '' && $itemMode === '' && !prod_rights('FINISH')['view'] && prod_rights('SEMI')['view'])
			$mode = 'SEMI';
		if ($req !== '' && $docMode !== '' && $req !== $docMode)
			prod_deny($req, 'This document belongs to ' . prod_title($docMode) . ' and cannot be handled in ' . prod_title($req) . '.', $redirect);

		// 2. permissions of the effective mode's form.
		$rt = prod_rights($mode);
		if (!$rt['view'])
			prod_deny($mode, 'You do not have permission to use ' . prod_title($mode) . '.', $redirect);

		if (!$isRead && $actmode !== 'updateProduction') {
			if ($act === '' && $main === 'delete') {
				if (!$rt['del']) prod_deny($mode, 'You do not have permission to delete in ' . prod_title($mode) . '.', $redirect);
			} else {
				if (!$rt['add']) prod_deny($mode, 'You do not have permission to add or change in ' . prod_title($mode) . '.', $redirect);
				if ($main === 'edit' && !$rt['mod'])
					prod_deny($mode, 'You do not have permission to edit posted documents in ' . prod_title($mode) . '.', $redirect);
			}
		} elseif ($actmode === 'updateProduction') {
			if (!$rt['mod']) prod_deny($mode, 'You do not have permission to edit posted documents in ' . prod_title($mode) . '.', $redirect);
		}

		// 3. item restrictions (FG/SF) for anything that writes an item onto a document.
		if (!$isRead && $postedItem !== '') {
			$docItem = ($sprd !== '' && is_numeric($sprd)) ? prod_doc_item($c, $sprd) : '';
			$same = ($docItem !== '' && strcasecmp(trim($docItem), $postedItem) === 0);
			if (!$same && !prod_item_eligible($c, $mode, $postedItem))
				prod_deny($mode, 'Item ' . $postedItem . ' is not allowed in ' . prod_title($mode) . '. ' . prod_type_msg(prod_item_type($c, $postedItem), $mode), $redirect);
		}
		return $mode;
	}
}

/* =====================================================================================
 * Production divisions: one set of production-cycle pages, the division travels as ?proddivision=.
 * Stored on dailyjob.dailyjob_division, productionjobcard.productionjobcard_division and
 * temp_production/production.Production_Cycle. proddiv_map() is the only mapping point.
 * ===================================================================================== */
if (!function_exists('proddiv_map')) {

	/* 'suffix': access form name = "<base form> <suffix>". PLASTIC keeps the existing form names.
	   'registered' must be set to 1 once the division's access forms exist. Until then every page, popup and action of that
	   division is refused (fail closed): no division ever runs under another division's or the base form's rights. */
	function proddiv_map()
	{
		return array(
			'PAINT'   => array('title' => 'Production Paint',          'suffix' => 'Paint', 'registered' => 0),
			'ALKYD'   => array('title' => 'Production Alkyd / Synrez', 'suffix' => 'Alkyd', 'registered' => 0),
			'PLASTIC' => array('title' => 'Production Plastic',        'suffix' => '',      'registered' => 1),
			'METAL'   => array('title' => 'Production Metal',          'suffix' => 'Metal', 'registered' => 0),
		);
	}

	/* Division of a request that names none (the existing Plastic menu entries keep working without a parameter). */
	function proddiv_default()
	{
		return 'PLASTIC';
	}

	/* Division that records without a stored division fall back to. '' = none: such records belong to no division, are listed
	   nowhere and cannot be opened until ProductionDivision_Backfill is applied after reviewing ProductionDivision_LegacyReport.
	   Set it to a division code only on an installation where that report proved all of the old records belong to it. */
	function proddiv_legacy()
	{
		return '';
	}

	/* Applies the legacy fallback (if any) to a SQL expression that may be NULL. */
	function proddiv_fb($expr)
	{
		return proddiv_legacy() === '' ? $expr : "IFNULL($expr, '" . proddiv_legacy() . "')";
	}

	function proddiv_valid($d)
	{
		$d = strtoupper(trim((string)$d));
		$m = proddiv_map();
		return isset($m[$d]) ? $d : '';
	}

	function proddiv_raw()
	{
		if (isset($_POST['proddivision']) && !is_array($_POST['proddivision'])) return trim((string)$_POST['proddivision']);
		if (isset($_GET['proddivision']) && !is_array($_GET['proddivision'])) return trim((string)$_GET['proddivision']);
		return '';
	}

	/* Division of this request: the one resolved by proddiv_boot(), else the requested one, else the default division. */
	function proddiv_current()
	{
		if (!empty($GLOBALS['PRODDIV_CURRENT'])) return $GLOBALS['PRODDIV_CURRENT'];
		$r = proddiv_valid(proddiv_raw());
		return $r !== '' ? $r : proddiv_default();
	}

	function proddiv_title($d = null)
	{
		$m = proddiv_map();
		$d = $d === null ? proddiv_current() : proddiv_valid($d);
		return isset($m[$d]) ? $m[$d]['title'] : 'Production';
	}

	function proddiv_enabled($d)
	{
		$m = proddiv_map();
		$d = proddiv_valid($d);
		return $d !== '' && (int)$m[$d]['registered'] === 1;
	}

	/* Access form name for a base production form in a division. A division that is not registered is refused here, so no
	   rights lookup can ever be answered with another form's rights. */
	function proddiv_form($base, $d = null)
	{
		$m = proddiv_map();
		$d = $d === null ? proddiv_current() : proddiv_valid($d);
		if (!proddiv_enabled($d)) proddiv_deny('This production division is not enabled yet.');
		return $m[$d]['suffix'] === '' ? $base : $base . ' ' . $m[$d]['suffix'];
	}

	function proddiv_qs($d = null)
	{
		return 'proddivision=' . rawurlencode($d === null ? proddiv_current() : proddiv_valid($d));
	}

	function proddiv_pages_re()
	{
		return '/(^|[\/\\\\])(Form_(DailyJob|DPProduction|MaterialReceipt|ProductionInspection|ProductionJobCard|SemiProduction|Assemble)[A-Za-z_]*|rep_ProductionJobCard|Forms_DataGrid_(Assemble|ProductionPlan))\.php$/i';
	}

	/* Adds the division to a relative URL of a production-cycle page when it does not carry one yet. */
	function proddiv_url($url, $d = null)
	{
		$url = (string)$url;
		$path = $url;
		$hash = '';
		$p = strpos($path, '#');
		if ($p !== false) { $hash = substr($path, $p); $path = substr($path, 0, $p); }
		$base = strpos($path, '?') !== false ? substr($path, 0, strpos($path, '?')) : $path;
		if (!preg_match(proddiv_pages_re(), $base)) return $url;
		if (preg_match('/[?&]proddivision=/i', $path)) return $url;
		return $path . (strpos($path, '?') !== false ? '&' : '?') . proddiv_qs($d) . $hash;
	}

	function proddiv_hidden()
	{
		return "<input type='hidden' name='proddivision' id='proddivision' value='" . htmlspecialchars(proddiv_current(), ENT_QUOTES) . "'>";
	}

	/* ---- SQL: every expression returns the division code, or NULL when the record cannot be attributed. Division
	   values are whitelisted by proddiv_valid() before they are put into SQL. ---- */
	function proddiv_dj_expr($a = 'j')
	{
		return proddiv_fb("$a.dailyjob_division");
	}

	function proddiv_jc_expr($a = 'c')
	{
		return "IFNULL($a.productionjobcard_division, " . proddiv_fb("(SELECT pdj.dailyjob_division FROM dailyjobdt pdd JOIN dailyjob pdj ON pdj.dailyjob_id = pdd.dailyjob_id
			WHERE pdd.dailyjobdt_id = $a.dailyjobdt_id)") . ")";
	}

	/* Production rows without Production_Cycle belong to the cycle only when their batch number is a Job Card batch. */
	function proddiv_prod_expr($a = 'p')
	{
		return "IFNULL($a.Production_Cycle, (SELECT " . proddiv_jc_expr('pjc') . " FROM productionjobcard pjc
			WHERE IFNULL($a.Production_BatchNo, '') <> '' AND pjc.productionjobcard_batchno = $a.Production_BatchNo ORDER BY pjc.productionjobcard_id DESC LIMIT 1))";
	}

	function proddiv_dj_pred($a = 'j', $d = null)
	{
		$d = $d === null ? proddiv_current() : proddiv_valid($d);
		return "(" . proddiv_dj_expr($a) . " = '$d')";
	}

	function proddiv_jc_pred($a = 'c', $d = null)
	{
		$d = $d === null ? proddiv_current() : proddiv_valid($d);
		return "(" . proddiv_jc_expr($a) . " = '$d')";
	}

	function proddiv_prod_pred($a = 'p', $d = null)
	{
		$d = $d === null ? proddiv_current() : proddiv_valid($d);
		return "(" . proddiv_prod_expr($a) . " = '$d')";
	}

	/* Plans of a Transfer Request created by a Production Plan (Document_RefNo 'PLAN:<plan ref>|...'). */
	function proddiv_treq_pred($a = 't', $d = null)
	{
		$d = $d === null ? proddiv_current() : proddiv_valid($d);
		return "EXISTS (SELECT 1 FROM dailyjob pdt WHERE pdt.dailyjob_reference = SUBSTRING_INDEX(SUBSTRING($a.Document_RefNo, 6), '|', 1) AND " . proddiv_dj_pred('pdt', $d) . ")";
	}

	/* ---- division of one document: code, '' when the document does not exist, '?' when it cannot be attributed ---- */
	function proddiv_one($c, $sql)
	{
		$r = mysqli_query($c, $sql);
		$row = $r ? mysqli_fetch_row($r) : null;
		if (!$row) return '';
		return $row[0] === null || $row[0] === '' ? '?' : strtoupper((string)$row[0]);
	}

	function proddiv_of($c, $type, $id)
	{
		$id = (float)$id;
		if ($id <= 0) return '';
		if ($type === 'dailyjob') return proddiv_one($c, "SELECT " . proddiv_dj_expr('j') . " FROM dailyjob j WHERE j.dailyjob_id = $id");
		if ($type === 'dailyjobdt') return proddiv_one($c, "SELECT " . proddiv_dj_expr('j') . " FROM dailyjobdt d JOIN dailyjob j ON j.dailyjob_id = d.dailyjob_id WHERE d.dailyjobdt_id = $id");
		if ($type === 'jobcard') return proddiv_one($c, "SELECT " . proddiv_jc_expr('c') . " FROM productionjobcard c WHERE c.productionjobcard_id = $id");
		if ($type === 'production') {
			$d = proddiv_one($c, "SELECT " . proddiv_prod_expr('p') . " FROM temp_production p WHERE p.Production_ID = $id");
			return $d !== '' ? $d : proddiv_one($c, "SELECT " . proddiv_prod_expr('p') . " FROM production p WHERE p.Production_ID = $id");
		}
		if ($type === 'treq') return proddiv_one($c, "SELECT " . proddiv_dj_expr('j') . " FROM transferrequest t JOIN dailyjob j
			ON j.dailyjob_reference = SUBSTRING_INDEX(SUBSTRING(t.Document_RefNo, 6), '|', 1) WHERE t.transferrequest_id = $id AND t.Document_RefNo LIKE 'PLAN:%'");
		return '';
	}

	function proddiv_deny($msg, $json = false)
	{
		if (is_callable($json)) call_user_func($json, $msg);
		if ($json) {
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(array('ok' => false, 'message' => $msg, 'error' => $msg));
		} else {
			echo "<div class='topbar-message'>" . htmlspecialchars($msg, ENT_QUOTES) . "</div>";
		}
		exit;
	}

	/* Resolves the division of the request. $docs: type => request parameter names holding document ids (single or arrays).
	   An existing document keeps its own division: a different requested division is refused, a missing one is taken from
	   the document. A document without an attributable division is refused. Returns the division. */
	function proddiv_boot($c, $docs = array(), $json = false)
	{
		$raw = proddiv_raw();
		$req = proddiv_valid($raw);
		if ($raw !== '' && $req === '') proddiv_deny('Unknown production division ' . $raw . '.', $json);
		$found = '';
		foreach ($docs as $type => $params) {
			foreach ((array)$params as $p) {
				$vals = array();
				foreach (array($_POST, $_GET) as $src) {
					if (!isset($src[$p])) continue;
					foreach ((is_array($src[$p]) ? array_values($src[$p]) : array($src[$p])) as $v) $vals = array_merge($vals, is_array($v) ? array() : explode(',', (string)$v));
				}
				foreach ($vals as $v) {
					$v = trim($v);
					if (!is_numeric($v) || (float)$v <= 0) continue;
					$d = proddiv_of($c, $type, $v);
					if ($d === '') continue;
					if ($d === '?' || proddiv_valid($d) === '') proddiv_deny('This document has no production division. It cannot be opened in the production cycle.', $json);
					if ($req !== '' && $d !== $req) proddiv_deny('This document belongs to ' . proddiv_title($d) . ' and cannot be handled in ' . proddiv_title($req) . '.', $json);
					if ($found !== '' && $found !== $d) proddiv_deny('The selected documents belong to different production divisions.', $json);
					$found = $d;
				}
			}
		}
		$res = $req !== '' ? $req : ($found !== '' ? $found : proddiv_default());
		if (!proddiv_enabled($res)) proddiv_deny(proddiv_title($res) . ' is not enabled yet.', $json);
		$GLOBALS['PRODDIV_CURRENT'] = $res;
		if (function_exists('header_register_callback')) header_register_callback('proddiv_fix_location');
		return $GLOBALS['PRODDIV_CURRENT'];
	}

	/* Saves the division on one production header explicitly, by its own id, and verifies it. Only a header without a division
	   is filled in: a saved division is never changed. Returns true only when the row exists and carries exactly this division
	   afterwards; false for an invalid argument, a failed UPDATE or SELECT, a missing row, an empty or a different division. */
	function proddiv_save($c, $table, $id, $d = null)
	{
		$d = $d === null ? proddiv_current() : proddiv_valid($d);
		$t = strtolower($table) === 'production' ? 'production' : 'temp_production';
		$id = (float)$id;
		if ($d === '' || $id <= 0) return false;
		if (!mysqli_query($c, "UPDATE $t SET Production_Cycle = '$d' WHERE Production_ID = $id AND Production_Cycle IS NULL")) return false;
		$r = mysqli_query($c, "SELECT Production_Cycle FROM $t WHERE Production_ID = $id");
		if (!$r) return false;
		$row = mysqli_fetch_row($r);
		return $row && $row[0] !== null && strtoupper(trim((string)$row[0])) === $d;
	}

	/* A posted production copied to the temp tables for editing keeps its saved division; a legacy one without a division
	   gets the request's division, which proddiv_boot() has already proven to be the document's own. Returns proddiv_save()'s result. */
	function proddiv_load($c, $id)
	{
		$id = (float)$id;
		if ($id <= 0) return false;
		if (!mysqli_query($c, "UPDATE temp_production t JOIN production p ON p.Production_ID = t.Production_ID SET t.Production_Cycle = p.Production_Cycle WHERE t.Production_ID = $id")) return false;
		return proddiv_save($c, 'temp_production', $id);
	}

	/* Rolls back the open transaction (if any) and ends the request with the message. $json: see proddiv_deny(). */
	function proddiv_fail($c, $msg, $json = false)
	{
		if (function_exists('frollback')) frollback($c);
		proddiv_deny($msg, $json);
	}

	/* A batch number belongs to the division of its productions and job cards. Returns '' when every row carrying the batch
	   is of the division, else the refusal text (another division, or a row that cannot be attributed). */
	function proddiv_batch_conflict($c, $batch, $d = null)
	{
		$b = trim((string)$batch);
		if ($b === '') return '';
		$d = $d === null ? proddiv_current() : proddiv_valid($d);
		$e = mysqli_real_escape_string($c, $b);
		$sql = array(
			"SELECT DISTINCT IFNULL(" . proddiv_prod_expr('p') . ", '?') FROM production p WHERE p.Production_BatchNo = '$e'",
			"SELECT DISTINCT IFNULL(" . proddiv_prod_expr('p') . ", '?') FROM temp_production p WHERE p.Production_BatchNo = '$e'",
			"SELECT DISTINCT IFNULL(" . proddiv_jc_expr('c') . ", '?') FROM productionjobcard c WHERE c.productionjobcard_batchno = '$e'"
		);
		foreach ($sql as $q) {
			$r = mysqli_query($c, $q);
			if (!$r) return 'Batch ' . $b . ' could not be verified against the production division.';
			while (($row = mysqli_fetch_row($r))) {
				if (strtoupper((string)$row[0]) === $d) continue;
				return $row[0] === '?' ? 'Batch ' . $b . ' cannot be attributed to a production division.'
					: 'Batch ' . $b . ' belongs to ' . proddiv_title($row[0]) . ' and cannot be used in ' . proddiv_title($d) . '.';
			}
		}
		return '';
	}

	/* Refuses (and ends the request) when any of the named request values is a batch of another division. */
	function proddiv_batch_guard($c, $names, $json = false)
	{
		foreach ((array)$names as $n) {
			foreach (array($_POST, $_GET) as $src) {
				if (!isset($src[$n]) || is_array($src[$n])) continue;
				$m = proddiv_batch_conflict($c, $src[$n]);
				if ($m !== '') proddiv_deny($m, $json);
			}
		}
	}

	/* Server redirects to production-cycle pages keep the division. */
	function proddiv_fix_location()
	{
		foreach (headers_list() as $h) {
			if (stripos($h, 'Location:') !== 0) continue;
			$url = trim(substr($h, 9));
			$pre = '';
			if (strpos($url, './') === 0) { $pre = './'; $url = substr($url, 2); }
			$new = proddiv_url($url);
			if ($new !== $url) header('Location: ' . $pre . $new, true);
		}
	}

	/* Same rule in the browser: requests, popups, links and form posts to production-cycle pages keep the division. */
	function proddiv_js()
	{
		$d = json_encode(proddiv_current());
		$t = json_encode(proddiv_title());
		$re = '/(^|[\\/\\\\])(Form_(DailyJob|DPProduction|MaterialReceipt|ProductionInspection|ProductionJobCard|SemiProduction|Assemble)[A-Za-z_]*|rep_ProductionJobCard|Forms_DataGrid_(Assemble|ProductionPlan))\\.php$/i';
		return "<script type='text/javascript'>
(function () {
	var D = $d, P = $re;
	function add(u) {
		if (typeof u !== 'string' || u === '') return u;
		var h = '', i = u.indexOf('#');
		if (i >= 0) { h = u.slice(i); u = u.slice(0, i); }
		if (!P.test(u.split('?')[0]) || /[?&]proddivision=/i.test(u)) return u + h;
		return u + (u.indexOf('?') >= 0 ? '&' : '?') + 'proddivision=' + encodeURIComponent(D) + h;
	}
	window.proddivUrl = add;
	window.proddivCode = D;
	var xo = XMLHttpRequest.prototype.open;
	XMLHttpRequest.prototype.open = function (m, u) { var a = Array.prototype.slice.call(arguments); a[1] = add(u); return xo.apply(this, a); };
	var wo = window.open;
	window.open = function (u) { var a = Array.prototype.slice.call(arguments); a[0] = add(u); return wo.apply(window, a); };
	if (window.fetch) { var fo = window.fetch; window.fetch = function (u) { var a = Array.prototype.slice.call(arguments); if (typeof u === 'string') a[0] = add(u); return fo.apply(window, a); }; }
	function fix(f) {
		if (!f || !f.elements) return;
		var act = f.getAttribute('action') || '';
		if (act !== '' && !P.test(act.split('?')[0])) return;
		if (f.elements['proddivision']) return;
		var i = document.createElement('input');
		i.type = 'hidden'; i.name = 'proddivision'; i.value = D;
		f.appendChild(i);
	}
	document.addEventListener('submit', function (e) { fix(e.target); }, true);
	var fs = HTMLFormElement.prototype.submit;
	HTMLFormElement.prototype.submit = function () { fix(this); return fs.apply(this, arguments); };
	document.addEventListener('DOMContentLoaded', function () {
		var s = document.querySelector('.topbar .topbar-title span');
		if (s && s.textContent.indexOf($t) < 0) s.appendChild(document.createTextNode(' - ' + $t));
	});
	document.addEventListener('click', function (e) {
		var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
		if (!a) return;
		var h = a.getAttribute('href');
		if (h && h.indexOf('javascript:') !== 0 && h.charAt(0) !== '#') a.setAttribute('href', add(h));
	}, true);
})();
</script>";
	}
}

/* Asset Register bridge for Fleet and Machine Master records. */
if (!function_exists('assetRegisterSync')) {
	function assetRegisterSync($connection, $moduleCode, $moduleRefId, $typeCode, $serial, $description, $projectCode, $userAccount)
	{
		$moduleCode = strtoupper(trim((string)$moduleCode));
		$moduleRefId = (int)$moduleRefId;
		if ($moduleCode === '' || $moduleRefId <= 0) return 'Asset register sync skipped: invalid source record.';
		$cut = function ($value, $length) {
			$value = trim((string)$value);
			return function_exists('mb_substr') ? mb_substr($value, 0, $length, 'UTF-8') : substr($value, 0, $length);
		};
		$typeCode = $cut($typeCode, 20);
		$serial = $cut($serial, 100);
		$description = $cut($description, 100);
		$projectCode = $cut($projectCode, 20);
		$userAccount = $cut($userAccount, 20);

		try {
			$sourceSql = "module_code='" . mysqli_real_escape_string($connection, $moduleCode) . "' AND module_ref_id=" . $moduleRefId;
			$check = mysqli_query($connection, "SELECT assetregister_id FROM assetregister WHERE " . $sourceSql . " LIMIT 1");
			if ($check === false) throw new RuntimeException(mysqli_error($connection));
			$exists = mysqli_fetch_assoc($check);
			$serialSql = "'" . mysqli_real_escape_string($connection, $serial) . "'";
			$descriptionSql = "'" . mysqli_real_escape_string($connection, $description) . "'";
			$projectSql = $projectCode === '' ? 'NULL' : "'" . mysqli_real_escape_string($connection, $projectCode) . "'";
			$userSql = $userAccount === '' ? 'NULL' : "'" . mysqli_real_escape_string($connection, $userAccount) . "'";

			if ($exists) {
				$sql = "UPDATE assetregister SET serial_number=" . $serialSql . ", source_description=" . $descriptionSql . ", project_code=" . $projectSql . ", source_present=1, modified_by=" . $userSql . ", modified_at=NOW() WHERE assetregister_id=" . (int)$exists['assetregister_id'];
				if (!mysqli_query($connection, $sql)) throw new RuntimeException(mysqli_error($connection));
				return '';
			}

			$sql = "INSERT INTO assetregister (module_code, module_ref_id, asset_type_code, serial_number, source_description, project_code, source_present, asset_status, created_by, created_at) VALUES ('" . mysqli_real_escape_string($connection, $moduleCode) . "', " . $moduleRefId . ", '" . mysqli_real_escape_string($connection, $typeCode) . "', " . $serialSql . ", " . $descriptionSql . ", " . $projectSql . ", 1, 'REGISTERED', " . $userSql . ", NOW())";
			if (!mysqli_query($connection, $sql)) throw new RuntimeException(mysqli_error($connection));
			$assetId = (int)mysqli_insert_id($connection);
			$sql = "UPDATE assetregister SET assetregister_code=CONCAT('AST-', LPAD(" . $assetId . ", 8, '0')) WHERE assetregister_id=" . $assetId;
			if (!mysqli_query($connection, $sql)) throw new RuntimeException(mysqli_error($connection));
			return '';
		} catch (Throwable $error) {
			error_log('assetRegisterSync: ' . $error->getMessage());
			return 'Asset Register was not synchronized: ' . $error->getMessage();
		}
	}
}

if (!function_exists('assetRegisterDetach')) {
	function assetRegisterDetach($connection, $moduleCode, $moduleRefId, $checkOnly = false)
	{
		$moduleCode = strtoupper(trim((string)$moduleCode));
		$moduleRefId = (int)$moduleRefId;
		if ($moduleCode === '' || $moduleRefId <= 0) return '';
		try {
			$sourceSql = "module_code='" . mysqli_real_escape_string($connection, $moduleCode) . "' AND module_ref_id=" . $moduleRefId;
			$check = mysqli_query($connection, "SELECT assetregister_id, source_assets_id, source_assetsdt_id FROM assetregister WHERE " . $sourceSql . " LIMIT 1");
			if ($check === false) throw new RuntimeException(mysqli_error($connection));
			$row = mysqli_fetch_assoc($check);
			if (!$row) return '';
			if ($row['source_assets_id'] !== null || $row['source_assetsdt_id'] !== null)
				return 'Delete not allowed: this record is linked to a Fixed Asset acquisition.';
			if ($checkOnly) return '';
			if (!mysqli_query($connection, "DELETE FROM assetregister WHERE assetregister_id=" . (int)$row['assetregister_id']))
				throw new RuntimeException(mysqli_error($connection));
			return '';
		} catch (Throwable $error) {
			error_log('assetRegisterDetach: ' . $error->getMessage());
			return 'Asset Register link could not be removed: ' . $error->getMessage();
		}
	}
}

// ---------------------------------------------------------------------------
// Dashboard engine: chart types, filter injection, execution, access checks.
// Used by dashboard.php, dashboardindex.php, charts.php, chartsEdit.php,
// admin/getdetails.php and admin/fetch_datalist.php.
// ---------------------------------------------------------------------------

// One definition of chart types and the result shape each one expects.
function dashboardChartTypes()
{
    return array(
        'card'       => array('label' => 'Card',        'group' => 'Widgets',                   'shape' => 'scalar',   'renderer' => ''),
        'list'       => array('label' => 'List',        'group' => 'Widgets',                   'shape' => 'table',    'renderer' => ''),
        'gauge'      => array('label' => 'Gauge',       'group' => 'Widgets',                   'shape' => 'gauge',    'renderer' => 'gauge'),
        'bar'        => array('label' => 'Bar',         'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'hbar'),
        'column'     => array('label' => 'Column',      'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'bar'),
        'line'       => array('label' => 'Line',        'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'line'),
        'area'       => array('label' => 'Area',        'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'area'),
        'pie'        => array('label' => 'Pie',         'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'doughnut'),
        'doughnut'   => array('label' => 'Doughnut',    'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'doughnut'),
        'rose'       => array('label' => 'Rose',        'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'rose'),
        'radar'      => array('label' => 'Radar',       'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'radar'),
        'funnel'     => array('label' => 'Funnel',      'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'funnel'),
        'treemap'    => array('label' => 'Treemap',     'group' => 'Categories (label, value)', 'shape' => 'category', 'renderer' => 'treemap'),
        'stackedbar' => array('label' => 'Stacked Bar', 'group' => 'Series (x, series, value)', 'shape' => 'series',   'renderer' => 'stackedbar'),
        'multiline'  => array('label' => 'Multi Line',  'group' => 'Series (x, series, value)', 'shape' => 'series',   'renderer' => 'multiline'),
        'heatmap'    => array('label' => 'Heatmap',     'group' => 'Series (x, series, value)', 'shape' => 'series',   'renderer' => 'heatmap'),
        'bar3d'      => array('label' => '3D Bar',      'group' => 'Series (x, series, value)', 'shape' => 'series',   'renderer' => 'bar3d')
    );
}

function dashboardChartShapes()
{
    return array(
        'scalar'   => array('min' => 1, 'max' => 0, 'columns' => 'value (first column of the first row)'),
        'table'    => array('min' => 1, 'max' => 0, 'columns' => 'any columns'),
        'gauge'    => array('min' => 2, 'max' => 3, 'columns' => 'label, value, optional max'),
        'category' => array('min' => 2, 'max' => 2, 'columns' => 'label, value'),
        'series'   => array('min' => 3, 'max' => 3, 'columns' => 'x, series, value')
    );
}

function dashboardChartTypeOptionsHtml($selected)
{
    $groups = array();
    foreach (dashboardChartTypes() as $code => $def) {
        $groups[$def['group']][$code] = $def['label'];
    }
    $html = '<option></option>';
    foreach ($groups as $group => $types) {
        $html .= '<optgroup label="' . htmlspecialchars($group, ENT_QUOTES, 'UTF-8') . '">';
        foreach ($types as $code => $label) {
            $html .= '<option value="' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '"' . ((string)$selected === (string)$code ? ' selected' : '') . '>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        $html .= '</optgroup>';
    }
    return $html;
}

// Chart type map for js/dashboard-charts.js (renderer + expected columns).
function dashboardChartTypesForJs()
{
    $shapes = dashboardChartShapes();
    $out = array();
    foreach (dashboardChartTypes() as $code => $def) {
        $out[$code] = array('renderer' => $def['renderer'], 'shape' => $def['shape'], 'columns' => $shapes[$def['shape']]['columns']);
    }
    return $out;
}

function dashboardPeriodOptions()
{
    return array('today' => 'Today', 'yesterday' => 'Yesterday', 'thisweek' => 'This Week', 'last15days' => 'Last 15 Days', 'thismonth' => 'This Month', 'thisyear' => 'This Year');
}

function dashboardPeriodRange($period)
{
    switch ($period) {
        case 'today':      return array(date('Y-m-d'), date('Y-m-d'));
        case 'yesterday':  return array(date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day')));
        case 'thisweek':   return array(date('Y-m-d', strtotime('sunday last week')), date('Y-m-d'));
        case 'last15days': return array(date('Y-m-d', strtotime('-15 days')), date('Y-m-d'));
        case 'thismonth':  return array(date('Y-m-01'), date('Y-m-d'));
        case 'thisyear':   return array(date('Y-01-01'), date('Y-m-d'));
    }
    return array('', '');
}

// Accepts YYYY, YYYY-MM, YYYY-MM-DD and DD/MM/YYYY. Returns YYYY-MM-DD (first or last day of the period).
function dashboardNormalizeDateBound($value, $isEnd, &$error)
{
    $value = trim((string)$value);
    if ($value === '') return '';
    if (preg_match('/^(\d{4})$/', $value, $m)) {
        return $isEnd ? $m[1] . '-12-31' : $m[1] . '-01-01';
    }
    if (preg_match('/^(\d{4})-(\d{1,2})$/', $value, $m) && (int)$m[2] >= 1 && (int)$m[2] <= 12) {
        $first = sprintf('%04d-%02d-01', $m[1], $m[2]);
        return $isEnd ? date('Y-m-t', strtotime($first)) : $first;
    }
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
    }
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
        return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    }
    $error = 'Invalid date "' . $value . '".';
    return false;
}

function dashboardValidateCode($value)
{
    $value = trim((string)$value);
    if ($value === '') return '';
    if (strlen($value) > 50 || !preg_match('/^[\p{L}\p{N} ._\/-]+$/u', $value)) return false;
    return $value;
}

// Table.FieldName mapping: 1 to 3 dotted identifiers, plain or `quoted`.
function dashboardParseColumnMapping($value, &$error)
{
    $value = trim((string)$value);
    if ($value === '') return array('column' => '', 'qualifier' => '');
    $part = '(?:[A-Za-z_][A-Za-z0-9_$]*|`[^`]+`)';
    if (!preg_match('/^' . $part . '(?:\s*\.\s*' . $part . '){0,2}$/', $value)) {
        $error = 'Column mapping "' . $value . '" must be Table.FieldName (letters, digits, underscore).';
        return false;
    }
    preg_match_all('/' . $part . '/', $value, $m);
    $parts = $m[0];
    $qualifier = count($parts) >= 2 ? trim($parts[count($parts) - 2], '`') : '';
    return array('column' => preg_replace('/\s+/', '', $value), 'qualifier' => $qualifier);
}

function dashboardSqlString($conn, $value)
{
    if ($conn instanceof mysqli) return mysqli_real_escape_string($conn, $value);
    return str_replace(array('\\', "'", "\0"), array('\\\\', "\\'", ''), $value);
}

// ---------------------------------------------------------------------------
// SQL structure parser: finds the clauses of each query block at its own
// nesting level so filters are added to the right SELECT only.
// ---------------------------------------------------------------------------

function dashboardSqlTokens($sql, &$error)
{
    $tokens = array();
    $len = strlen($sql);
    $i = 0;
    while ($i < $len) {
        $ch = $sql[$i];
        if (ctype_space($ch)) { $i++; continue; }
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $start = $i;
            $i++;
            while ($i < $len) {
                if ($ch !== '`' && $sql[$i] === '\\') { $i += 2; continue; }
                if ($sql[$i] === $ch) {
                    if ($i + 1 < $len && $sql[$i + 1] === $ch) { $i += 2; continue; }
                    break;
                }
                $i++;
            }
            if ($i >= $len) { $error = 'Unterminated quoted text in query.'; return false; }
            $i++;
            $raw = substr($sql, $start, $i - $start);
            if ($ch === '`') {
                $tokens[] = array('t' => 'id', 'v' => str_replace('``', '`', substr($raw, 1, -1)), 'u' => '', 's' => $start, 'e' => $i);
            } else {
                $tokens[] = array('t' => 'str', 'v' => $raw, 'u' => '', 's' => $start, 'e' => $i);
            }
            continue;
        }
        if ($ch === '#' || substr($sql, $i, 2) === '--' || substr($sql, $i, 2) === '/*') {
            $error = 'SQL comments are not allowed.';
            return false;
        }
        if (preg_match('/[A-Za-z0-9_$\x80-\xFF]/', $ch)) {
            $start = $i;
            while ($i < $len && preg_match('/[A-Za-z0-9_$\x80-\xFF]/', $sql[$i])) $i++;
            $word = substr($sql, $start, $i - $start);
            $tokens[] = array('t' => 'word', 'v' => $word, 'u' => strtoupper($word), 's' => $start, 'e' => $i);
            continue;
        }
        $tokens[] = array('t' => 'p', 'v' => $ch, 'u' => $ch, 's' => $i, 'e' => $i + 1);
        $i++;
    }
    return $tokens;
}

function dashboardSqlParse($sql, &$error)
{
    $tokens = dashboardSqlTokens($sql, $error);
    if ($tokens === false) return false;
    if (!count($tokens)) { $error = 'Query is empty.'; return false; }
    $match = array();
    $stack = array();
    foreach ($tokens as $k => $tk) {
        if ($tk['t'] === 'p' && $tk['v'] === '(') $stack[] = $k;
        if ($tk['t'] === 'p' && $tk['v'] === ')') {
            if (!count($stack)) { $error = 'Unbalanced parentheses in query.'; return false; }
            $match[array_pop($stack)] = $k;
        }
        if ($tk['t'] === 'p' && $tk['v'] === ';') { $error = 'Only one SQL statement is allowed.'; return false; }
    }
    if (count($stack)) { $error = 'Unbalanced parentheses in query.'; return false; }
    $ctx = array('tokens' => $tokens, 'match' => $match);
    return dashboardSqlParseQuery($ctx, 0, count($tokens), $error);
}

function dashboardSqlParseQuery(&$ctx, $from, $to, &$error)
{
    $tokens = $ctx['tokens'];
    $branches = array();
    $bs = $from;
    $k = $from;
    while ($k <= $to) {
        if ($k < $to) {
            $tk = $tokens[$k];
            if ($tk['t'] === 'p' && $tk['v'] === '(') { $k = $ctx['match'][$k] + 1; continue; }
            if ($tk['t'] === 'word' && ($tk['u'] === 'INTERSECT' || $tk['u'] === 'EXCEPT')) {
                $error = 'INTERSECT / EXCEPT queries are not supported by dashboard filters.';
                return false;
            }
            if (!($tk['t'] === 'word' && $tk['u'] === 'UNION')) { $k++; continue; }
        }
        if ($k === $bs) { $error = 'Invalid UNION query part.'; return false; }
        $block = dashboardSqlParseBlock($ctx, $bs, $k, $error);
        if ($block === false) return false;
        $branches[] = $block;
        if ($k >= $to) break;
        $k++;
        if ($k < $to && $tokens[$k]['t'] === 'word' && ($tokens[$k]['u'] === 'ALL' || $tokens[$k]['u'] === 'DISTINCT')) $k++;
        $bs = $k;
        if ($bs >= $to) { $error = 'Invalid UNION query part.'; return false; }
    }
    return array('branches' => $branches);
}

function dashboardSqlIsSubquery(&$ctx, $open)
{
    $tokens = $ctx['tokens'];
    $close = $ctx['match'][$open];
    $k = $open + 1;
    while ($k < $close && $tokens[$k]['t'] === 'p' && $tokens[$k]['v'] === '(') $k++;
    return $k < $close && $tokens[$k]['t'] === 'word' && $tokens[$k]['u'] === 'SELECT';
}

function dashboardSqlParseBlock(&$ctx, $bs, $be, &$error)
{
    $tokens = $ctx['tokens'];
    if (!($tokens[$bs]['t'] === 'word' && $tokens[$bs]['u'] === 'SELECT')) {
        $error = 'Every query part must start with SELECT.';
        return false;
    }
    $block = array(
        'start' => $tokens[$bs]['s'], 'end' => $tokens[$be - 1]['e'],
        'clauses' => array(), 'declared' => array(), 'derived' => array(), 'exprs' => array()
    );
    $clause = 'select';
    $expectTable = false;
    $notAlias = array('ON', 'USING', 'JOIN', 'INNER', 'LEFT', 'RIGHT', 'CROSS', 'NATURAL', 'STRAIGHT_JOIN', 'WHERE', 'GROUP', 'ORDER',
        'HAVING', 'LIMIT', 'UNION', 'USE', 'FORCE', 'IGNORE', 'PARTITION', 'WINDOW', 'FOR', 'LOCK', 'OUTER', 'INTO', 'PROCEDURE', 'FULL', 'LATERAL');
    $k = $bs + 1;
    while ($k < $be) {
        $tk = $tokens[$k];
        if ($tk['t'] === 'p' && $tk['v'] === '(') {
            $close = $ctx['match'][$k];
            if (dashboardSqlIsSubquery($ctx, $k)) {
                $inner = $k + 1;
                $innerEnd = $close;
                while ($tokens[$inner]['t'] === 'p' && $tokens[$inner]['v'] === '(' && $ctx['match'][$inner] === $innerEnd - 1) { $inner++; $innerEnd--; }
                $sub = dashboardSqlParseQuery($ctx, $inner, $innerEnd, $error);
                if ($sub === false) return false;
                if ($clause === 'from' && $expectTable) {
                    $n = $close + 1;
                    if ($n < $be && $tokens[$n]['t'] === 'word' && $tokens[$n]['u'] === 'AS') $n++;
                    $alias = '';
                    if ($n < $be && ($tokens[$n]['t'] === 'id' || ($tokens[$n]['t'] === 'word' && !in_array($tokens[$n]['u'], $notAlias)))) {
                        $alias = $tokens[$n]['v'];
                        $n++;
                    }
                    $block['derived'][] = array('alias' => $alias, 'query' => $sub);
                    if ($alias !== '') $block['declared'][] = strtolower($alias);
                    $expectTable = false;
                    $k = $n;
                    continue;
                }
                $block['exprs'][] = $sub;
            } else if ($clause === 'from' && $expectTable) {
                $group = dashboardSqlParseFromGroup($ctx, $k + 1, $close, $error);
                if ($group === false) return false;
                $block['declared'] = array_merge($block['declared'], $group['declared']);
                $block['derived'] = array_merge($block['derived'], $group['derived']);
                $block['exprs'] = array_merge($block['exprs'], $group['exprs']);
                $expectTable = false;
            } else {
                $found = dashboardSqlCollectExprs($ctx, $k + 1, $close, $error);
                if ($found === false) return false;
                $block['exprs'] = array_merge($block['exprs'], $found);
            }
            $k = $close + 1;
            continue;
        }
        if ($tk['t'] === 'word') {
            $u = $tk['u'];
            $next = ($k + 1 < $be) ? $tokens[$k + 1]['u'] : '';
            if ($u === 'FROM' && $clause === 'select') { $clause = 'from'; $expectTable = true; $block['clauses']['from'] = array('s' => $tk['s'], 'e' => $tk['e']); $k++; continue; }
            if ($u === 'WHERE') { $clause = 'where'; $block['clauses']['where'] = array('s' => $tk['s'], 'e' => $tk['e']); $k++; continue; }
            if (($u === 'GROUP' || $u === 'ORDER') && $next === 'BY') {
                $clause = strtolower($u);
                $block['clauses'][$clause] = array('s' => $tk['s'], 'e' => $tokens[$k + 1]['e']);
                $k += 2;
                continue;
            }
            if ($u === 'HAVING' || $u === 'WINDOW' || $u === 'LIMIT') {
                $clause = strtolower($u);
                $block['clauses'][$clause] = array('s' => $tk['s'], 'e' => $tk['e']);
                $k++;
                continue;
            }
            if ($u === 'INTO' || $u === 'FOR' || $u === 'PROCEDURE' || $u === 'LOCK') {
                $error = 'SELECT ... ' . $u . ' is not supported in dashboard queries.';
                return false;
            }
            if ($clause === 'from') {
                $r = dashboardSqlFromWord($ctx, $k, $be, $expectTable, $notAlias);
                if ($r['declared'] !== '') $block['declared'][] = strtolower($r['declared']);
                $expectTable = $r['expect'];
                $k = $r['next'];
                continue;
            }
        } else if ($tk['t'] === 'id' && $clause === 'from') {
            $r = dashboardSqlFromWord($ctx, $k, $be, $expectTable, $notAlias);
            if ($r['declared'] !== '') $block['declared'][] = strtolower($r['declared']);
            $expectTable = $r['expect'];
            $k = $r['next'];
            continue;
        } else if ($tk['t'] === 'p' && $tk['v'] === ',' && $clause === 'from') {
            $expectTable = true;
        }
        $k++;
    }
    return $block;
}

// Handles one word inside a FROM clause: join keywords or a table factor.
function dashboardSqlFromWord(&$ctx, $k, $be, $expectTable, $notAlias)
{
    $tokens = $ctx['tokens'];
    $tk = $tokens[$k];
    $u = $tk['u'];
    if ($tk['t'] === 'word') {
        if ($u === 'JOIN' || $u === 'STRAIGHT_JOIN') return array('declared' => '', 'expect' => true, 'next' => $k + 1);
        if (in_array($u, array('INNER', 'LEFT', 'RIGHT', 'OUTER', 'CROSS', 'NATURAL', 'LATERAL'))) return array('declared' => '', 'expect' => $expectTable, 'next' => $k + 1);
        if ($u === 'ON' || $u === 'USING') return array('declared' => '', 'expect' => false, 'next' => $k + 1);
    }
    if (!$expectTable) return array('declared' => '', 'expect' => false, 'next' => $k + 1);
    $name = $tk['v'];
    $n = $k + 1;
    while ($n + 1 < $be && $tokens[$n]['t'] === 'p' && $tokens[$n]['v'] === '.' && ($tokens[$n + 1]['t'] === 'word' || $tokens[$n + 1]['t'] === 'id')) {
        $name = $tokens[$n + 1]['v'];
        $n += 2;
    }
    if ($n < $be && $tokens[$n]['t'] === 'word' && $tokens[$n]['u'] === 'PARTITION' && $n + 1 < $be && $tokens[$n + 1]['v'] === '(') {
        $n = $ctx['match'][$n + 1] + 1;
    }
    $alias = '';
    if ($n < $be && $tokens[$n]['t'] === 'word' && $tokens[$n]['u'] === 'AS') $n++;
    if ($n < $be && ($tokens[$n]['t'] === 'id' || ($tokens[$n]['t'] === 'word' && !in_array($tokens[$n]['u'], $notAlias)))) {
        $alias = $tokens[$n]['v'];
        $n++;
    }
    return array('declared' => ($alias !== '' ? $alias : $name), 'expect' => false, 'next' => $n);
}

// Parenthesised join group inside FROM, e.g. FROM (a JOIN b ON ...).
function dashboardSqlParseFromGroup(&$ctx, $from, $to, &$error)
{
    $tokens = $ctx['tokens'];
    $out = array('declared' => array(), 'derived' => array(), 'exprs' => array());
    $notAlias = array('ON', 'USING', 'JOIN', 'INNER', 'LEFT', 'RIGHT', 'CROSS', 'NATURAL', 'STRAIGHT_JOIN', 'USE', 'FORCE', 'IGNORE', 'PARTITION', 'OUTER', 'LATERAL');
    $expectTable = true;
    $k = $from;
    while ($k < $to) {
        $tk = $tokens[$k];
        if ($tk['t'] === 'p' && $tk['v'] === '(') {
            $close = $ctx['match'][$k];
            if (dashboardSqlIsSubquery($ctx, $k)) {
                $sub = dashboardSqlParseQuery($ctx, $k + 1, $close, $error);
                if ($sub === false) return false;
                if ($expectTable) {
                    $n = $close + 1;
                    if ($n < $to && $tokens[$n]['u'] === 'AS') $n++;
                    $alias = '';
                    if ($n < $to && ($tokens[$n]['t'] === 'id' || ($tokens[$n]['t'] === 'word' && !in_array($tokens[$n]['u'], $notAlias)))) { $alias = $tokens[$n]['v']; $n++; }
                    $out['derived'][] = array('alias' => $alias, 'query' => $sub);
                    if ($alias !== '') $out['declared'][] = strtolower($alias);
                    $expectTable = false;
                    $k = $n;
                    continue;
                }
                $out['exprs'][] = $sub;
            } else if ($expectTable) {
                $inner = dashboardSqlParseFromGroup($ctx, $k + 1, $close, $error);
                if ($inner === false) return false;
                $out['declared'] = array_merge($out['declared'], $inner['declared']);
                $out['derived'] = array_merge($out['derived'], $inner['derived']);
                $out['exprs'] = array_merge($out['exprs'], $inner['exprs']);
                $expectTable = false;
            } else {
                $found = dashboardSqlCollectExprs($ctx, $k + 1, $close, $error);
                if ($found === false) return false;
                $out['exprs'] = array_merge($out['exprs'], $found);
            }
            $k = $close + 1;
            continue;
        }
        if ($tk['t'] === 'p' && $tk['v'] === ',') { $expectTable = true; $k++; continue; }
        if ($tk['t'] === 'word' || $tk['t'] === 'id') {
            $r = dashboardSqlFromWord($ctx, $k, $to, $expectTable, $notAlias);
            if ($r['declared'] !== '') $out['declared'][] = strtolower($r['declared']);
            $expectTable = $r['expect'];
            $k = $r['next'];
            continue;
        }
        $k++;
    }
    return $out;
}

// Subqueries inside expressions (IN (...), scalar subqueries, EXISTS ...).
function dashboardSqlCollectExprs(&$ctx, $from, $to, &$error)
{
    $tokens = $ctx['tokens'];
    $found = array();
    $k = $from;
    while ($k < $to) {
        if ($tokens[$k]['t'] === 'p' && $tokens[$k]['v'] === '(') {
            $close = $ctx['match'][$k];
            if (dashboardSqlIsSubquery($ctx, $k)) {
                $sub = dashboardSqlParseQuery($ctx, $k + 1, $close, $error);
                if ($sub === false) return false;
                $found[] = $sub;
            } else {
                $more = dashboardSqlCollectExprs($ctx, $k + 1, $close, $error);
                if ($more === false) return false;
                $found = array_merge($found, $more);
            }
            $k = $close + 1;
            continue;
        }
        if ($k === $from && $tokens[$k]['t'] === 'word' && $tokens[$k]['u'] === 'SELECT') {
            $sub = dashboardSqlParseQuery($ctx, $from, $to, $error);
            if ($sub === false) return false;
            return array($sub);
        }
        $k++;
    }
    return $found;
}

function dashboardSqlBlockDeclares($block, $qualifier)
{
    return in_array(strtolower($qualifier), $block['declared']);
}

function dashboardSqlQueryMentions($query, $qualifier)
{
    foreach ($query['branches'] as $b) {
        if (dashboardSqlBlockDeclares($b, $qualifier)) return true;
        foreach ($b['derived'] as $d) if (dashboardSqlQueryMentions($d['query'], $qualifier)) return true;
        foreach ($b['exprs'] as $q) if (dashboardSqlQueryMentions($q, $qualifier)) return true;
    }
    return false;
}

// Shallowest query blocks (this block or its derived tables) that declare the qualifier.
function dashboardSqlFindScopes($block, $qualifier)
{
    $level = array($block);
    while (count($level)) {
        $found = array();
        $next = array();
        foreach ($level as $b) {
            if (dashboardSqlBlockDeclares($b, $qualifier)) $found[] = $b;
            foreach ($b['derived'] as $d) foreach ($d['query']['branches'] as $db) $next[] = $db;
        }
        if (count($found)) return $found;
        $level = $next;
    }
    return array();
}

/*
 Adds filter conditions to a SELECT without changing the rest of its meaning.
 $filters: array of array('column' => 'alias.field', 'qualifier' => 'alias', 'condition' => 'SQL', 'label' => 'Date')
 A qualified column is applied in the shallowest query block that declares the alias
 (the main SELECT or a derived table in FROM). An unqualified column is applied to
 the main SELECT. Each UNION part is filtered. Existing WHERE text is wrapped in
 parentheses so OR conditions keep their meaning. Returns the SQL or false.
*/
function dashboardApplyFilters($sql, $filters, &$error, &$notes = null)
{
    $notes = array();
    if (!count($filters)) return $sql;
    $tree = dashboardSqlParse($sql, $error);
    if ($tree === false) return false;
    $edits = array();
    foreach ($filters as $f) {
        foreach ($tree['branches'] as $bi => $branch) {
            if ($f['qualifier'] === '') {
                $targets = array($branch);
            } else {
                $targets = dashboardSqlFindScopes($branch, $f['qualifier']);
                if (!count($targets)) {
                    $part = count($tree['branches']) > 1 ? ' in UNION part ' . ($bi + 1) : '';
                    $inExpr = false;
                    foreach ($branch['exprs'] as $q) if (dashboardSqlQueryMentions($q, $f['qualifier'])) $inExpr = true;
                    if (!$inExpr) foreach ($branch['derived'] as $d) foreach ($d['query']['branches'] as $db) foreach ($db['exprs'] as $q) if (dashboardSqlQueryMentions($q, $f['qualifier'])) $inExpr = true;
                    if ($inExpr) {
                        $error = $f['label'] . ' mapping "' . $f['column'] . '": table "' . $f['qualifier'] . '" is only used inside a subquery in an expression (IN / EXISTS / scalar)' . $part . '. Dashboard filters can be applied to the main SELECT or to a derived table in FROM only.';
                    } else {
                        $error = $f['label'] . ' mapping "' . $f['column'] . '": table or alias "' . $f['qualifier'] . '" is not used in the FROM clause' . $part . '.';
                    }
                    return false;
                }
                if (count($targets) > 1) $notes[] = $f['label'] . ' filter applied to ' . count($targets) . ' derived tables that use "' . $f['qualifier'] . '".';
            }
            foreach ($targets as $t) {
                $key = $t['start'];
                if (!isset($edits[$key])) $edits[$key] = array('block' => $t, 'conds' => array());
                $edits[$key]['conds'][] = $f['condition'];
            }
        }
    }
    $inserts = array();
    foreach ($edits as $edit) {
        $b = $edit['block'];
        $cond = '(' . implode(') AND (', $edit['conds']) . ')';
        $nextClause = $b['end'];
        foreach (array('group', 'having', 'window', 'order', 'limit') as $c) {
            if (isset($b['clauses'][$c]) && (!isset($b['clauses']['where']) || $b['clauses'][$c]['s'] > $b['clauses']['where']['s'])) {
                $nextClause = min($nextClause, $b['clauses'][$c]['s']);
            }
        }
        if (isset($b['clauses']['where'])) {
            $inserts[] = array($b['clauses']['where']['e'], ' ' . $cond . ' AND (');
            $inserts[] = array($nextClause, $nextClause === $b['end'] ? ')' : ') ');
        } else if ($nextClause === $b['end']) {
            $inserts[] = array($nextClause, ' WHERE ' . $cond);
        } else {
            $inserts[] = array($nextClause, 'WHERE ' . $cond . ' ');
        }
    }
    usort($inserts, function ($a, $b) { return $b[0] - $a[0]; });
    foreach ($inserts as $ins) {
        $sql = substr($sql, 0, $ins[0]) . $ins[1] . substr($sql, $ins[0]);
    }
    return $sql;
}

// Appends LIMIT to the outer query when it has none. Returns the SQL or false.
function dashboardApplyLimit($sql, $limit, &$error, &$hadLimit = null)
{
    $hadLimit = false;
    $limit = (int)$limit;
    if ($limit <= 0) return $sql;
    $tree = dashboardSqlParse($sql, $error);
    if ($tree === false) return false;
    $last = $tree['branches'][count($tree['branches']) - 1];
    if (isset($last['clauses']['limit'])) { $hadLimit = true; return $sql; }
    return rtrim($sql) . ' LIMIT ' . $limit;
}

/*
 Previous helper kept for other callers: adds $condition to the main SELECT of
 each UNION part (never inside subqueries) and keeps existing WHERE logic intact.
 Returns false with $error for structures it cannot handle.
*/
function dashboardInjectCondition($sql, $condition, $wrap = false, &$error = '')
{
    return dashboardApplyFilters($sql, array(array('column' => '', 'qualifier' => '', 'condition' => $condition, 'label' => 'Filter')), $error);
}

// ---------------------------------------------------------------------------
// Request filters, chart filters and execution
// ---------------------------------------------------------------------------

function dashboardRequestFilters($src)
{
    $f = array('gPeriod' => '', 'gFrom' => '', 'gTo' => '', 'gProjectCode' => '', 'gCostCentCode' => '', 'gLedgerNumber' => '', 'errors' => array());
    $period = isset($src['gPeriod']) ? trim((string)$src['gPeriod']) : '';
    if ($period !== '') {
        if (isset(dashboardPeriodOptions()[$period])) $f['gPeriod'] = $period;
        else $f['errors'][] = 'Unknown period ignored.';
    }
    foreach (array('gFrom' => false, 'gTo' => true) as $key => $isEnd) {
        if (!isset($src[$key]) || trim((string)$src[$key]) === '') continue;
        $err = '';
        $value = trim((string)$src[$key]);
        if (!preg_match('/^\d{4}-\d{1,2}-\d{1,2}$|^\d{1,2}\/\d{1,2}\/\d{4}$/', $value)) {
            $f['errors'][] = 'Invalid date "' . $value . '" ignored.';
            continue;
        }
        $norm = dashboardNormalizeDateBound($value, $isEnd, $err);
        if ($norm === false) $f['errors'][] = $err . ' Ignored.';
        else $f[$key] = $norm;
    }
    if ($f['gFrom'] !== '' && $f['gTo'] !== '' && $f['gFrom'] > $f['gTo']) {
        $f['errors'][] = 'From date is after To date.';
    }
    foreach (array('gProjectCode', 'gCostCentCode', 'gLedgerNumber') as $key) {
        if (!isset($src[$key])) continue;
        $code = dashboardValidateCode($src[$key]);
        if ($code === false) $f['errors'][] = 'Invalid filter value ignored.';
        else $f[$key] = $code;
    }
    return $f;
}

// Active filters as URL parameters (dates as YYYY-MM-DD).
function dashboardFilterParams($req)
{
    $out = array();
    foreach (array('gPeriod', 'gFrom', 'gTo', 'gProjectCode', 'gCostCentCode', 'gLedgerNumber') as $key) {
        if (isset($req[$key]) && $req[$key] !== '') $out[$key] = $req[$key];
    }
    return $out;
}

function dashboardDateOption($value)
{
    $value = trim((string)$value);
    return isset(dashboardPeriodOptions()[$value]) ? $value : '';
}

/*
 Builds the filter conditions for one chart.
 Order: chart default dates -> page period -> page From / To -> chart period option.
 Codes: chart default, replaced by the page filter when the chart has a mapping.
*/
function dashboardChartFilters($conn, $row, $req, $dateOption, $detail, &$error)
{
    $sfx = $detail ? 'dt' : '';
    $maps = array(
        'date'     => array('Date',        isset($row['datetable' . $sfx]) ? $row['datetable' . $sfx] : ''),
        'project'  => array('Project',     isset($row['projecttable' . $sfx]) ? $row['projecttable' . $sfx] : ''),
        'costcent' => array('Cost center', isset($row['costcenttable' . $sfx]) ? $row['costcenttable' . $sfx] : ''),
        'ledger'   => array('Ledger',      isset($row['ledggernumbertable' . $sfx]) ? $row['ledggernumbertable' . $sfx] : '')
    );
    $parsed = array();
    foreach ($maps as $key => $info) {
        $err = '';
        $p = dashboardParseColumnMapping($info[1], $err);
        if ($p === false) { $error = $info[0] . ': ' . $err; return false; }
        $parsed[$key] = $p;
    }

    $err = '';
    $from = dashboardNormalizeDateBound(isset($row['fromlabel']) ? $row['fromlabel'] : '', false, $err);
    $to = dashboardNormalizeDateBound(isset($row['tolabel']) ? $row['tolabel'] : '', true, $err);
    if ($from === false || $to === false) { $error = 'Chart default period: ' . $err; return false; }
    if ($req['gPeriod'] !== '') { $r = dashboardPeriodRange($req['gPeriod']); $from = $r[0]; $to = $r[1]; }
    if ($req['gFrom'] !== '') $from = $req['gFrom'];
    if ($req['gTo'] !== '') $to = $req['gTo'];
    if ($dateOption !== '') { $r = dashboardPeriodRange($dateOption); $from = $r[0]; $to = $r[1]; }

    $codes = array(
        'project'  => array(isset($row['project_code']) ? trim((string)$row['project_code']) : '', $req['gProjectCode']),
        'costcent' => array(isset($row['costCent_code']) ? trim((string)$row['costCent_code']) : '', $req['gCostCentCode']),
        'ledger'   => array(isset($row['ledger_number']) ? trim((string)$row['ledger_number']) : '', $req['gLedgerNumber'])
    );

    $filters = array();
    foreach ($codes as $key => $pair) {
        $value = $pair[0];
        if ($pair[1] !== '' && $parsed[$key]['column'] !== '') $value = $pair[1];
        if ($value === '') continue;
        if ($parsed[$key]['column'] === '') {
            $error = $maps[$key][0] . ' "' . $value . '" is set but the ' . ($detail ? 'TableDetail' : 'Table') . '.FieldName mapping is empty.';
            return false;
        }
        $like = str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $value);
        $filters[] = array('column' => $parsed[$key]['column'], 'qualifier' => $parsed[$key]['qualifier'], 'label' => $maps[$key][0],
            'condition' => $parsed[$key]['column'] . " LIKE '" . dashboardSqlString($conn, $like) . "%'");
    }
    if ($from !== '' || $to !== '') {
        if ($parsed['date']['column'] === '') {
            $error = 'A date range is active but the ' . ($detail ? 'TableDetail' : 'Table') . '.FieldName date mapping is empty.';
            return false;
        }
        $expr = "date_format(" . $parsed['date']['column'] . ", '%Y-%m-%d')";
        if ($from !== '' && $to !== '') $cond = $expr . " between '" . $from . "' and '" . $to . "'";
        else if ($from !== '') $cond = $expr . " >= '" . $from . "'";
        else $cond = $expr . " <= '" . $to . "'";
        $filters[] = array('column' => $parsed['date']['column'], 'qualifier' => $parsed['date']['qualifier'], 'label' => 'Date', 'condition' => $cond);
    }
    return $filters;
}

function dashboardSanitizeDiagnostic($text)
{
    global $config;
    $text = (string)$text;
    $text = preg_replace("/for user '[^']*'@'[^']*'/i", "for user '***'", $text);
    $text = preg_replace('/\(using password: (YES|NO)\)/i', '', $text);
    if (isset($config) && is_array($config)) {
        foreach (array('dbPass', 'dbPass_log', 'dbUser', 'dbUser_log', 'dbServer') as $key) {
            if (!empty($config[$key]) && strlen($config[$key]) > 2) $text = str_replace($config[$key], '***', $text);
        }
    }
    return $text;
}

function dashboardFetchRows($conn, $sql, $maxRows, &$out)
{
    $out = array('columns' => array(), 'rows' => array(), 'truncated' => false, 'errno' => 0, 'error' => '');
    try {
        $res = mysqli_query($conn, $sql);
        if ($res === false) {
            $out['errno'] = mysqli_errno($conn);
            $out['error'] = mysqli_error($conn);
            return false;
        }
        if ($res === true) {
            $out['error'] = 'The query did not return a result set.';
            return false;
        }
        foreach (mysqli_fetch_fields($res) as $field) $out['columns'][] = $field->name;
        while ($r = mysqli_fetch_row($res)) {
            if ($maxRows > 0 && count($out['rows']) >= $maxRows) { $out['truncated'] = true; break; }
            $out['rows'][] = $r;
        }
        mysqli_free_result($res);
    } catch (Throwable $e) {
        $out['errno'] = (int)$e->getCode();
        $out['error'] = $e->getMessage();
        return false;
    }
    return true;
}

/*
 Runs a chart's main (or detail) query with its filters.
 $opts: detail (bool), limit (append LIMIT when the query has none), maxRows (stop fetching).
 Never stops the page: failures come back in 'error' (short) and 'diag' (developer detail).
*/
function dashboardExecuteChart($conn, $row, $req, $dateOption, $opts = array())
{
    $detail = !empty($opts['detail']);
    $limit = isset($opts['limit']) ? (int)$opts['limit'] : 0;
    $maxRows = isset($opts['maxRows']) ? (int)$opts['maxRows'] : 0;
    $result = array('ok' => false, 'stage' => 'validate', 'error' => '', 'diag' => '', 'sql' => '', 'columns' => array(), 'rows' => array(), 'truncated' => false, 'notes' => array());
    $sql = trim((string)($detail ? $row['sqlQuerydt'] : $row['SqlQuery']));
    $sql = rtrim($sql, " \t\n\r\0\x0B;");
    $label = $detail ? 'Detail query' : 'Query';
    $error = '';
    if (!validateDashboardSelectQuery($sql, $error)) {
        $result['error'] = $label . ' blocked: ' . $error;
        $result['diag'] = $result['error'];
        return $result;
    }
    $result['stage'] = 'filter';
    $filters = dashboardChartFilters($conn, $row, $req, $dateOption, $detail, $error);
    if ($filters === false) {
        $result['error'] = 'Filter setup is invalid.';
        $result['diag'] = $error;
        return $result;
    }
    $notes = array();
    $final = dashboardApplyFilters($sql, $filters, $error, $notes);
    if ($final === false) {
        $result['error'] = 'Filters cannot be applied to this query.';
        $result['diag'] = $error;
        return $result;
    }
    $result['notes'] = $notes;
    if ($limit > 0) {
        $final = dashboardApplyLimit($final, $limit, $error);
        if ($final === false) {
            $result['error'] = 'Query structure is not supported.';
            $result['diag'] = $error;
            return $result;
        }
    }
    if (!empty($opts['timeoutMs'])) {
        $final = preg_replace('/^\s*select\b/i', 'SELECT /*+ MAX_EXECUTION_TIME(' . (int)$opts['timeoutMs'] . ') */', $final, 1);
    }
    $result['sql'] = $final;
    $result['stage'] = 'query';
    $out = array();
    if (!dashboardFetchRows($conn, $final, $maxRows, $out)) {
        $result['error'] = $label . ' failed.';
        $result['diag'] = dashboardSanitizeDiagnostic(($out['errno'] ? 'MySQL ' . $out['errno'] . ': ' : '') . $out['error']);
        return $result;
    }
    $result['ok'] = true;
    $result['stage'] = 'done';
    $result['columns'] = $out['columns'];
    $result['rows'] = $out['rows'];
    $result['truncated'] = $out['truncated'];
    return $result;
}

function dashboardIsNumber($value)
{
    return $value !== null && $value !== '' && is_numeric($value);
}

/*
 Checks a result against the chart type's expected shape and builds what the
 renderer needs. Returns array('errors', 'warnings', 'value' | 'points').
*/
function dashboardShapeResult($type, $columns, $rows, $listColumns = '')
{
    $types = dashboardChartTypes();
    $shapes = dashboardChartShapes();
    $out = array('errors' => array(), 'warnings' => array(), 'value' => null, 'points' => array());
    if (!isset($types[$type])) { $out['errors'][] = 'Unsupported chart type "' . $type . '".'; return $out; }
    $shapeKey = $types[$type]['shape'];
    $shape = $shapes[$shapeKey];
    $n = count($columns);
    $expect = $types[$type]['label'] . ' expects columns: ' . $shape['columns'] . '.';
    if ($n < $shape['min'] && !($shapeKey === 'series' && $n === 2)) {
        $out['errors'][] = 'The query returns ' . $n . ' column(s). ' . $expect;
        return $out;
    }
    if ($shapeKey === 'series' && $n === 2) {
        $out['warnings'][] = 'Only 2 columns returned; it will be drawn as a simple ' . ($type === 'multiline' ? 'line' : 'bar') . ' chart. ' . $expect;
    } else if ($shape['max'] > 0 && $n > $shape['max']) {
        $out['warnings'][] = 'The query returns ' . $n . ' columns; columns after ' . $shape['max'] . ' are ignored. ' . $expect;
    }
    if ($shapeKey === 'scalar') {
        if (!count($rows)) $out['warnings'][] = 'The query returned no rows; the card will be empty.';
        else $out['value'] = $rows[0][0];
        if (count($rows) > 1) $out['warnings'][] = 'The query returned ' . count($rows) . ' rows; the card shows the first row only.';
        return $out;
    }
    if ($shapeKey === 'table') {
        $configured = array_values(array_filter(array_map('trim', explode(',', (string)$listColumns)), 'strlen'));
        if (count($configured) && count($configured) > $n) $out['warnings'][] = count($configured) . ' list headers are configured but the query returns ' . $n . ' column(s); extra headers stay empty.';
        if (count($configured) && count($configured) < $n) $out['warnings'][] = 'The query returns ' . $n . ' columns but only ' . count($configured) . ' list headers are configured; the rest are not shown.';
        return $out;
    }
    $valueIdx = ($shapeKey === 'series' && $n >= 3) ? 2 : 1;
    $bad = 0;
    $seen = 0;
    foreach ($rows as $r) {
        if ($r[$valueIdx] === null || $r[$valueIdx] === '') continue;
        $seen++;
        if (!is_numeric($r[$valueIdx])) $bad++;
    }
    $colName = isset($columns[$valueIdx]) ? $columns[$valueIdx] : ('#' . ($valueIdx + 1));
    if ($seen > 0 && $bad === $seen) {
        $out['errors'][] = 'Column "' . $colName . '" must be numeric. ' . $expect;
        return $out;
    }
    if ($bad > 0) $out['warnings'][] = $bad . ' value(s) in column "' . $colName . '" are not numeric and are drawn as 0.';
    if ($shapeKey === 'gauge') {
        if (count($rows) > 1) $out['warnings'][] = 'A gauge uses the first row only.';
        if ($n >= 3 && count($rows) && $rows[0][2] !== null && $rows[0][2] !== '' && !is_numeric($rows[0][2])) $out['errors'][] = 'Gauge max (3rd column) must be numeric.';
    }
    foreach ($rows as $r) {
        $p = array('label' => $r[0] === null ? '' : (string)$r[0]);
        if ($shapeKey === 'series' && $n >= 3) {
            $p['y'] = $r[1] === null ? '' : (string)$r[1];
            $p['z'] = dashboardIsNumber($r[2]) ? (float)$r[2] : null;
        } else {
            $p['y'] = dashboardIsNumber($r[1]) ? (float)$r[1] : null;
            if ($n >= 3) $p['z'] = dashboardIsNumber($r[2]) ? (float)$r[2] : $r[2];
        }
        $out['points'][] = $p;
    }
    return $out;
}

// ---------------------------------------------------------------------------
// Access: existing 'Dashboard setup' form rights and accessdashboard pages
// ---------------------------------------------------------------------------

function dashboardSetupRights()
{
    static $rights = null;
    if ($rights !== null) return $rights;
    $rights = array('view' => false, 'insert' => false, 'edit' => false, 'delete' => false);
    if (empty($_SESSION['accessschemaid']) || empty($_SESSION['dbLabel'])) return $rights;
    $res = getformdetails('Dashboard setup', $_SESSION['accessschemaid'], $_SESSION['dbLabel']);
    $row = $res ? mysqli_fetch_row($res) : null;
    if ($row) {
        $rights['view'] = intval($row[7]) == 1;
        $rights['insert'] = $rights['view'] && intval($row[1]) == 1;
        $rights['edit'] = $rights['view'] && intval($row[2]) == 1;
        $rights['delete'] = $rights['view'] && intval($row[3]) == 1;
    }
    return $rights;
}

// Developers who may edit charts also see technical error details.
function dashboardCanDiagnose()
{
    $r = dashboardSetupRights();
    return $r['insert'] || $r['edit'];
}

// Viewer pages: assigned in accessdashboard; setup users can open every page (as dashboard.php already lists them).
function dashboardUserCanViewPage($conn, $pageId)
{
    $pageId = (int)$pageId;
    if ($pageId <= 0) return false;
    $res = mysqli_query($conn, "SELECT id FROM pages WHERE id = " . $pageId);
    if (!$res || !mysqli_fetch_row($res)) return false;
    $rights = dashboardSetupRights();
    if ($rights['view']) return true;
    $res = mysqli_query($conn, "SELECT count(*) FROM " . $_SESSION['dbLabel'] . ".accessdashboard WHERE access_id = " . (int)$_SESSION['accessid'] . " AND page_id = " . $pageId);
    $row = $res ? mysqli_fetch_row($res) : null;
    return $row && (int)$row[0] > 0;
}

function dashboardDeny($status, $message, $json = false)
{
    http_response_code($status);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => false, 'error' => $message));
    } else {
        echo '<div class="modal-error">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>';
    }
    exit;
}

// Loads a chart for a viewer endpoint after checking its page access.
function dashboardLoadChartForViewer($conn, $chartId, $pageId, $json = false)
{
    $chartId = (int)$chartId;
    if ($chartId <= 0) dashboardDeny(400, 'Invalid chart.', $json);
    $res = mysqli_query($conn, "SELECT * FROM charts2 WHERE id = " . $chartId);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    if (!$row) dashboardDeny(404, 'Chart not found.', $json);
    if ((string)$pageId !== '' && (int)$pageId !== (int)$row['page_id']) dashboardDeny(403, 'This chart does not belong to the requested page.', $json);
    if (!dashboardUserCanViewPage($conn, $row['page_id'])) dashboardDeny(403, 'You do not have access to this dashboard page.', $json);
    return $row;
}

// ---------------------------------------------------------------------------
// Dashboard grid rendering, shared by dashboard.php and dashboardindex.php
// ---------------------------------------------------------------------------

function dashboardLabel($labels, $key, $fallback)
{
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback;
}

function dashboardErrorHtml($result, $labels, $canDiagnose, $compact = false)
{
    $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
    $html = '<div class="dash-error' . ($compact ? ' dash-error-compact' : '') . '" role="alert">';
    $html .= '<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>';
    $html .= '<div class="dash-error-text"><strong>' . $h(dashboardLabel($labels, 'chartfailed', 'This chart could not be loaded.')) . '</strong>';
    $html .= '<span>' . $h($result['error']) . '</span>';
    if ($canDiagnose && ($result['diag'] !== '' || $result['sql'] !== '')) {
        $html .= '<details class="dash-error-diag"><summary>' . $h(dashboardLabel($labels, 'developerdetails', 'Developer details')) . '</summary>';
        if ($result['diag'] !== '') $html .= '<div class="dash-error-msg">' . $h($result['diag']) . '</div>';
        if ($result['sql'] !== '') $html .= '<pre>' . $h($result['sql']) . '</pre>';
        $html .= '</details>';
    }
    $html .= '</div></div>';
    return $html;
}

function dashboardPeriodSelectHtml($idq, $selected, $class, $labels)
{
    $html = '<select id="dateOption' . (int)$idq . '" name="dateOption' . (int)$idq . '" class="' . $class . '" onchange="document.dash.submit();" aria-label="' . htmlspecialchars(dashboardLabel($labels, 'period', 'Period'), ENT_QUOTES, 'UTF-8') . '"><option value="">' . htmlspecialchars(dashboardLabel($labels, 'period', 'Period'), ENT_QUOTES, 'UTF-8') . '</option>';
    foreach (dashboardPeriodOptions() as $code => $label) {
        $html .= '<option value="' . $code . '"' . ($selected === $code ? ' selected' : '') . '>' . htmlspecialchars(dashboardLabel($labels, 'period' . $code, $label), ENT_QUOTES, 'UTF-8') . '</option>';
    }
    return $html . '</select>';
}

function dashboardFormatCell($value)
{
    if (is_numeric($value) && strpos((string)$value, '.') !== false) return number_format((float)$value, 2);
    return $value === null ? '' : (string)$value;
}

/*
 Renders every widget of a page in chart_order, keeping the existing row/column
 layout (nbofcolperpage). Returns the chart payloads for dashRenderCharts().
 $options: rowClass, canDiagnose, listLimit.
*/
function dashboardRenderPageItems($conn, $pageid, $req, $labels, $options = array())
{
    $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
    $pageid = (int)$pageid;
    $rowClass = isset($options['rowClass']) ? $options['rowClass'] : 'row';
    $canDiagnose = !empty($options['canDiagnose']);
    $listLimit = isset($options['listLimit']) ? (int)$options['listLimit'] : 100;
    $types = dashboardChartTypes();
    $payloads = array();

    $res = mysqli_query($conn, "SELECT ifnull(nbofcolperpage,3) FROM pages WHERE id = " . $pageid);
    $pageRow = $res ? mysqli_fetch_row($res) : null;
    $numofcolperpage = $pageRow ? (int)$pageRow[0] : 3;
    if ($numofcolperpage <= 0) $numofcolperpage = 1;
    $coll = round(12 / $numofcolperpage);
    $class = "col-lg-$coll mb-4";

    $res = mysqli_query($conn, "SELECT * FROM charts2 WHERE page_id = " . $pageid . " ORDER BY chart_order");
    $items = array();
    if ($res) while ($r = mysqli_fetch_assoc($res)) $items[] = $r;
    $totalrows = count($items);
    if ($totalrows > 0 && $totalrows < $numofcolperpage) {
        $coll = round(12 / $totalrows);
        $class = "col-lg-$coll mb-4";
    }
    if (!$totalrows) {
        echo '<div class="dash-page-empty"><i class="fa fa-chart-pie" aria-hidden="true"></i><span>' . $h(dashboardLabel($labels, 'nowidgets', 'No charts on this page yet.')) . '</span></div>';
        return $payloads;
    }

    $i = 0;
    foreach ($items as $row) {
        $idq = (int)$row['id'];
        $type = (string)$row['chart_type'];
        $title = trim(strip_tags((string)$row['title']));
        $dateOption = dashboardDateOption(isset($_GET['dateOption' . $idq]) ? $_GET['dateOption' . $idq] : '');
        $hasDetail = trim((string)$row['sqlQuerydt']) !== '';

        if ($i % $numofcolperpage == 0) {
            if ($i > 0) {
                if ($i == ($totalrows - 1)) $class = "col-lg-12 mb-4";
                echo '</div>';
            }
            echo '<div class="' . $h($rowClass) . '">';
        }

        if ($hasDetail) {
            echo '<div id="vendorModal' . $idq . '" class="dash-modal" role="dialog" aria-modal="true" aria-hidden="true">'
                . '<div class="dash-modal-dialog"><div class="dash-modal-header"><div>'
                . '<div class="dash-modal-title">' . $h(dashboardLabel($labels, 'modaldetailstitle', 'Details')) . '</div>'
                . '<div class="dash-modal-subtitle">' . $h($title) . '</div></div>'
                . '<button type="button" class="dash-modal-close" onclick="closeVendorModal(' . $idq . ')" aria-label="Close">&times;</button>'
                . '</div><div class="dash-modal-body" id="vendorModalContent' . $idq . '"></div></div></div>';
        }
        $detailBtn = $hasDetail ? '<button type="button" class="chart-icon-btn" onclick="openVendorModal(' . $idq . ')" title="' . $h(dashboardLabel($labels, 'showdetails', 'Show details')) . '" aria-label="' . $h(dashboardLabel($labels, 'showdetails', 'Show details')) . '"><i class="fa fa-eye"></i></button>' : '';

        if (!isset($types[$type])) {
            $bad = array('error' => 'Unsupported chart type "' . $type . '".', 'diag' => '', 'sql' => '');
            echo '<div class="' . $h($class) . ' dash-item"><div class="chart-modern-card dash-has-error"><div class="chart-modern-header"><h6 class="chart-modern-title">' . $h($title) . '</h6></div><div class="chart-modern-body">' . dashboardErrorHtml($bad, $labels, $canDiagnose) . '</div></div></div>';
            $i++;
            continue;
        }

        if ($type === 'card') {
            $result = dashboardExecuteChart($conn, $row, $req, $dateOption, array('maxRows' => 1));
            $shape = $result['ok'] ? dashboardShapeResult($type, $result['columns'], $result['rows']) : null;
            if ($result['ok'] && count($shape['errors'])) { $result['ok'] = false; $result['error'] = implode(' ', $shape['errors']); }
            $click = $hasDetail ? ' onclick="openVendorModal(' . $idq . ')" role="button" tabindex="0" onkeydown="if(event.key===\'Enter\')openVendorModal(' . $idq . ')"' : '';
            echo '<div class="' . $h($class) . ' dash-item dash-kpi' . ($hasDetail ? ' dash-clickable' : '') . '" data-chart-id="' . $idq . '"' . $click . '>';
            echo '<div class="kpi-modern-card' . ($result['ok'] ? '' : ' dash-has-error') . '"><div class="kpi-modern-content"><div class="kpi-modern-main">';
            echo '<div class="kpi-modern-label">' . $h($title) . '</div>';
            if ($result['ok']) {
                $value = $shape['value'];
                $kpiRaw = is_numeric($value) ? (float)$value : null;
                if ($kpiRaw !== null) $value = number_format($kpiRaw, 2);
                echo '<div class="kpi-modern-value"' . ($kpiRaw !== null ? ' data-countup="' . $kpiRaw . '"' : '') . '>' . $h($value) . '</div>';
            } else {
                echo dashboardErrorHtml($result, $labels, $canDiagnose, true);
            }
            echo '</div><div class="kpi-modern-icon"><i class="' . $h($row['icon']) . '"></i></div></div></div></div>';
        } else if ($type === 'list') {
            $result = dashboardExecuteChart($conn, $row, $req, $dateOption, array('limit' => $listLimit));
            $columns = array_values(array_filter(array_map('trim', explode(',', (string)$row['ColumnsList'])), 'strlen'));
            echo '<div class="' . $h($class) . ' dash-item" data-chart-id="' . $idq . '"><div class="table-modern-card' . ($result['ok'] ? '' : ' dash-has-error') . '">';
            echo '<div class="table-modern-header"><h6 class="table-modern-title">' . $h($title) . '</h6><div class="table-modern-actions">';
            if ($result['ok']) {
                echo '<label class="dash-list-search"><i class="fa fa-search" aria-hidden="true"></i><input type="search" id="search' . $idq . '" placeholder="' . $h(dashboardLabel($labels, 'search', 'Search')) . '" aria-label="' . $h(dashboardLabel($labels, 'search', 'Search')) . '" oninput="dashQueueListLoad(' . $idq . ')" onkeydown="if(event.key===\'Enter\'){event.preventDefault();}"></label>';
                echo '<select id="select' . $idq . '" class="table-modern-filter dash-list-limit" onchange="loadData(' . $idq . ')" aria-label="' . $h(dashboardLabel($labels, 'rows', 'Rows')) . '">';
                foreach (array(10, 25, 50, 100) as $opt) echo '<option value="' . $opt . '"' . ($opt == $listLimit ? ' selected' : '') . '>' . $opt . '</option>';
                echo '<option value="-1">' . $h(dashboardLabel($labels, 'all', 'All')) . '</option></select>';
            }
            echo $detailBtn . dashboardPeriodSelectHtml($idq, $dateOption, 'table-modern-filter', $labels) . '</div></div>';
            echo '<div class="table-modern-body">';
            if ($result['ok']) {
                echo '<div class="table-modern-scroll"><table class="table-modern"><thead><tr>';
                foreach ($columns as $col) echo '<th scope="col">' . $h($col) . '</th>';
                echo '</tr></thead><tbody id="tablebody' . $idq . '">';
                foreach ($result['rows'] as $r) {
                    echo '<tr>';
                    for ($ii = 0; $ii < count($columns); $ii++) echo '<td>' . $h(dashboardFormatCell(isset($r[$ii]) ? $r[$ii] : '')) . '</td>';
                    echo '</tr>';
                }
                echo '</tbody></table></div>';
            } else {
                echo dashboardErrorHtml($result, $labels, $canDiagnose);
            }
            echo '</div>';
            if ($result['ok']) echo '<div class="table-modern-footer"><span class="dash-list-count" id="listcount' . $idq . '">' . count($result['rows']) . ' ' . $h(dashboardLabel($labels, 'rowsshown', 'rows')) . '</span></div>';
            echo '</div></div>';
        } else {
            $result = dashboardExecuteChart($conn, $row, $req, $dateOption, array('maxRows' => 5000));
            $payload = array('id' => 'chartContainer' . $idq, 'type' => $type, 'title' => trim(strip_tags((string)$row['description'])), 'points' => array(), 'error' => '', 'html' => '');
            if ($result['ok']) {
                $shape = dashboardShapeResult($type, $result['columns'], $result['rows']);
                if (count($shape['errors'])) { $result['ok'] = false; $result['error'] = implode(' ', $shape['errors']); }
                else $payload['points'] = $shape['points'];
                if ($result['ok'] && $result['truncated']) $payload['note'] = 'Showing the first 5000 rows.';
            }
            if (!$result['ok']) {
                $payload['error'] = $result['error'];
                $payload['html'] = dashboardErrorHtml($result, $labels, $canDiagnose);
            }
            $payloads[] = $payload;
            echo '<div class="' . $h($class) . ' dash-item" data-chart-id="' . $idq . '"><div class="chart-modern-card' . ($result['ok'] ? '' : ' dash-has-error') . '">';
            echo '<div class="chart-modern-header"><h6 class="chart-modern-title">' . $h($title) . '</h6><div class="chart-modern-actions">' . $detailBtn . dashboardPeriodSelectHtml($idq, $dateOption, 'chart-modern-filter', $labels) . '</div></div>';
            echo '<div class="chart-modern-body"><div id="chartContainer' . $idq . '" class="echart-container' . ($result['ok'] ? '' : ' echart-container-error') . '">' . ($result['ok'] ? '' : $payload['html']) . '</div></div></div></div>';
        }
        $i++;
    }
    echo '</div>';
    return $payloads;
}

// Settings shared with js/dashboard-charts.js.
function dashboardClientConfig($labels, $req, $pageId, $baseUrl = '')
{
    return array(
        'noDataLabel' => dashboardLabel($labels, 'nodataforperiod', 'No data for selected period'),
        'glUrl' => 'https://cdn.jsdelivr.net/npm/echarts-gl@2.0.9/dist/echarts-gl.min.js',
        'chartTypes' => dashboardChartTypesForJs(),
        'filters' => dashboardFilterParams($req),
        'pageId' => (int)$pageId,
        'detailUrl' => $baseUrl . 'admin/getdetails.php',
        'listUrl' => $baseUrl . 'admin/fetch_datalist.php',
        'previewUrl' => $baseUrl . 'charts.php?mode=preview',
        'labels' => array(
            'loading' => dashboardLabel($labels, 'loading', 'Loading...'),
            'loadfailed' => dashboardLabel($labels, 'loadfailed', 'Could not load data.'),
            'chartfailed' => dashboardLabel($labels, 'chartfailed', 'This chart could not be loaded.'),
            'rowsshown' => dashboardLabel($labels, 'rowsshown', 'rows'),
            'columns' => dashboardLabel($labels, 'columns', 'Columns'),
            'samplerows' => dashboardLabel($labels, 'samplerows', 'Sample rows'),
            'mainquery' => dashboardLabel($labels, 'mainquery', 'Main query'),
            'detailquery' => dashboardLabel($labels, 'detailquery', 'Detail query'),
            'previewok' => dashboardLabel($labels, 'previewok', 'Query is valid for this chart type.'),
            'warnings' => dashboardLabel($labels, 'warnings', 'Warnings'),
            'errors' => dashboardLabel($labels, 'errors', 'Errors'),
            'finalsql' => dashboardLabel($labels, 'finalsql', 'Executed SQL'),
            'nodetail' => dashboardLabel($labels, 'nodetail', 'No detail query.')
        )
    );
}
