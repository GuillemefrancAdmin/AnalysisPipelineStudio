<?
/**********************************************************************
		Path racine du serveur web                      
**********************************************************************/
$path_root =  $_SERVER["U_SOURCES"]."/web";

$_SERVER['DOCUMENT_ROOT'] = $path_root."/scripts";

/***********************************************************************
                Env                                           
***********************************************************************/
include($path_root . "/env.inc");

/**********************************************************************
		Variables pour les paths de commun              
**********************************************************************/
$path_commun = $path_root."/commun/";

/**********************************************************************
		Variables pour les paths de commun              
**********************************************************************/
$path_log = $_SERVER["U_LOG"]."/scripts/";

/**********************************************************************
		Include                                         
**********************************************************************/
$ouvre_base   = $path_commun ."bd/ouvrebase.inc";
$ferme_base   = $path_commun ."bd/fermebase.inc";
$base_odbc    = $path_commun ."bd/base_odbc.inc";

$class_ldap = $path_commun ."classes/class_ldap.inc";

/*********************************************************************
		Quelle base de donnée on utilise	
*********************************************************************/
$base_vxchb2     = "sigare";
$redirection_bd = false;
$echo_sql = false;
?>