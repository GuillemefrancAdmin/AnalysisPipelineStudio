<?
/***********************************************************************************************************************

	sync_sigare_ad.php

	Synchronise les compte usager ActiveDirectory avec Sigare 
	
	Date :   26 janvier 2011
	Auteur : Nicolas Proulx

************************************************************************************************************************/

/************************************************************************************************************************
	Parametres Initiaux
************************************************************************************************************************/

//démarrage du buffer
ob_start();

@set_time_limit(0);
error_reporting(E_ERROR | E_WARNING);
ini_set("display_errors", "1");
ini_set('log_errors', 'Off');

//inclure le fichier de configurations
include "config/config.php";

//inclure la classe ldap
include($class_ldap);

//Sélection des bases de données
$besoinSigare=1;

//ouverture des base de données
include($ouvre_base);

//ouvrir le fichier de log
$handle = open_logfile();

/************************************************************************************************************************
	Fonction
************************************************************************************************************************/

//ouvrir le fichier de log
function open_logfile()
{
	global $path_log;
	
	//création du repertoire de log
	$date = date("Y-m");
	
	if (!is_dir($path_log."sync_sigare_ad/".$date))
	{
	    umask(007);
	    mkdir($path_log."sync_sigare_ad/".$date, 0777, true);
	}
	
	//ouvrir le fichier de log
	return fopen($path_log."sync_sigare_ad/".$date."/".date("Ymj_His").".log", "w");
}

//enregistrer dans le log
function log_buffer()
{	
	global $handle;
	
	$log = ob_get_contents();
	ob_clean();
	
	progress();
	
	fwrite($handle, $log);
	
	check_for_error($log);
}

//afficher la progression à l'écran
function progress()
{
	static $stars = 0;
	
	echo "*";
	$stars++;
	
	if($stars == 80)
	{
		echo "\n";	
		$stars = 0;
	}
	
	ob_flush();
}

//vérifier s'il y a des erreurs/warning
function check_for_error($log)
{	
	global $conf,$handle,$ferme_base;
	
	if(preg_match("/error|warning/i",$log))
	{
		//envoi d'un courriel d'erreur
		if($conf["errormail"]["enabled"])
		{
			fwrite($handle,"Envoi d'un courriel d'erreur -> ".$conf["errormail"]["adresse"]."\n");
			mail($conf["errormail"]["adresse"],$conf["errormail"]["title"],$log);
		}
	     	
	     	//ajouter la date de fin au log
	     	fwrite($handle,"\n\n".str_repeat("-",80)."\nFin : " . date("Y-m-d H:i:s") . "\n");
	     	fclose($handle);

		//fermeture des base de données
		include($ferme_base);	
		
		exit;	
	}
}

/************************************************************************************************************************
	Script
************************************************************************************************************************/

//ajouter la date de debut au log
echo "Début : " . date("Y-m-d H:i:s") . "\n".str_repeat("-",80)."\n\n";
log_buffer();

//connexion AD
$ad = new ClassAD($conf["ad"]["domain"],$conf["ad"]["container"]);
		
if($ad->connexion($conf["ad"]["user"],$conf["ad"]["pwd"])) //connexion réussi
{		
	//récupérer les enseignants
	$sql = "SELECT no_emp,uid FROM employe";
	$sigare->executeSql($sql);
	
	while($sigare->recordSuivant())
		$employe[] = $sigare->Record;
	
	for($x = 0; $x < count($employe); $x++)
	{	
		echo $employe[$x]["no_emp"]."\n";
		
		//récupérer de AD
		$filter = "employeenumber=" . $employe[$x]["no_emp"];
		$user = $ad->findByFilter("",$filter,array("samaccountname"));
		
		//vérifier si le compte à changé
		if(trim($employe[$x]["uid"]) != trim($user[0]["samaccountname"][0]))
		{
			echo $employe[$x]["uid"] ." -> ". $user[0]["samaccountname"][0]."\n";
			
			//enregistrement dans la BD
			$sql = "UPDATE employe ".
			       "SET uid='".trim($user[0]["samaccountname"][0])."' ".
			       "WHERE no_emp='".$employe[$x]["no_emp"]."'";
			$sigare->executeSql($sql);
		}
		
		log_buffer();
	}
}
else //echec de connexion
{
	echo "Connexion impossible au Controlleur de domaine.\n";
	
	//envoi d'un courriel d'erreur
	if($conf["errormail"]["enabled"])
	{
		echo "Envoi d'un courriel d'erreur -> ".$conf["errormail"]["adresse"]."\n";
		mail($conf["errormail"]["adresse"],$conf["errormail"]["title"],"Connexion impossible au Controlleur de domaine.");
	}		
}

$ad->deconnexion();

//ajouter la date de fin au log
echo "\n\n".str_repeat("-",80)."\nFin : " . date("Y-m-d H:i:s") . "\n";
log_buffer();

/************************************************************************************************************************
	fin du Script
************************************************************************************************************************/

fclose($handle);

//fermeture des base de données
include($ferme_base);

//arret du buffer et affichage
ob_end_clean();

?>