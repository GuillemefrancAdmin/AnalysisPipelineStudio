<?

/**********************************************************************
		Global                     
**********************************************************************/

include($_SERVER['DOCUMENT_ROOT']."/global.config.php");

/**********************************************************************
 		Variables pour le path
**********************************************************************/
//Production
if(!$is_dev)
{
	$path_t2202 = "/usr/local/Scripts/t2202a_rl8/";
}
else //localhost ou wdev
{	
	$path_t2202 = $path_root . "Scripts/t2202a_rl8/";
}

$localFichCSE = "/opt/uqac/data/". $env_name . "/transfer/csecontact/cse/";
$melsFichCSEContactIn = "/opt/uqac/data/". $env_name . "/transfer/csecontact/csecontact_in/";
$melsFichCSEContactOut = "/opt/uqac/data/". $env_name . "/transfer/csecontact/csecontact_out/";
/**********************************************************************
		Include                                         
**********************************************************************/

//applications
$regardun     = $path_app . "include/regardun.inc";
$dossier_adm_commun = $path_app . "/doss_etud/dossier_adm_commun.inc";
$releve_comptes_commun = $path_app . "/doss_etud/releve_comptes_commun.inc";

/**********************************************************************
	Fichier CSS
**********************************************************************/

//CSS autres
$c_fic_css_de = $url_app . "css/dossier_etudiant.css";

/**********************************************************************
		Autres variables importantes pour le programme  
**********************************************************************/

//responsable de l'officialisation à la gestion académique
$respAcad="offre_dad";

/**********************************************************************
 		Variables pour la gestion du répertoire des expertises      
**********************************************************************/

//liste des comptes g031* et des courriels qui reçoivent un message 
//en cas de modification d'un dossier par un professeur
$mail_modif_prof = array("g031z","anny_duchesne@uqac.ca","maxime_levesque@uqac.ca");

//comptes qui ont accès à toutes les fiches mais qui ne peuvent valider une fiche 
//d'expertise après modifs, et dont les modifs doivent être validées
$compte_saisie = array("g031u45");

// Période d'implentation des expertise par le DGA
// Permet la modification des fiche par le DGA
$implantationExpertise = true;

?>
