<?
/**********************************************************************
		Path racine du serveur web                      
**********************************************************************/

$path_root = $_SERVER['DOCUMENT_ROOT'];

/***********************************************************************
                Env                                           
***********************************************************************/

include($path_root . "/env.inc");

/**********************************************************************
 		Variables pour les paths de l'application       
**********************************************************************/

//récupérer le nom de l'application
preg_match("/([^\/]+)/i",$_SERVER["REQUEST_URI"],$domaine);
$nom_app = $domaine[1];

//path de l'application partir du serveur
$path_app = $_SERVER['DOCUMENT_ROOT'] . "/".$nom_app."/";

//url de l'application a partir du web
$url_app = "https://".$_SERVER["HTTP_HOST"] . "/".$nom_app."/";
if($is_intranet && !$is_dev) $url_app = "https://".$_SERVER["HTTP_X_FORWARDED_HOST"]."/";

/**********************************************************************
		Variables pour les paths de commun              
**********************************************************************/

//path de commun partir du serveur
$path_commun = $path_app;

//url de commun a partir du web
$url_commun = $url_app;

/**********************************************************************
		Variable pour le path du dossier étudiant     
**********************************************************************/

$url_de = "https://".$_SERVER["SERVER_NAME"]."/etudiant/";

/**********************************************************************
		Variables pour les paths de prog_par_module       
**********************************************************************/

$url_ppm = "http://programmes.uqac.ca/";

/**********************************************************************
		Variable pour le path des cours      
**********************************************************************/

$url_offre = "http://cours.uqac.ca/";

/**********************************************************************
 		Variables pour le url des images     
**********************************************************************/

$url_img = $url_app . "images/";

/**********************************************************************
 		Variables pour les fonction javascript     
**********************************************************************/

$url_js = $url_commun ."js/";
$c_overlib    = $url_js . "overlib/overlib.js";
$calendrier   = $url_js . "calendarDateInput.js";

/**********************************************************************
		Include                                         
**********************************************************************/

// Include Commun (Utiliser $path_commun pour les includes)
$ouvre_base   = $path_commun ."bd/ouvrebase.inc";
$ferme_base   = $path_commun ."bd/fermebase.inc";
$base_odbc    = $path_commun ."bd/base_odbc.inc";
$base_mssql   = $path_commun ."bd/base_mssql.inc";
$c_gestion_erreurs = $path_commun . "gestion_erreurs/gestion_erreurs.php";

// Include Application (Utiliser $path_app pour les includes)
$header       = $path_app . "include/header.inc";
$header2      = $path_app . "include/header.inc";
$header3      = $path_app . "include/no_header.inc";
$footer       = $path_app . "include/footer.inc";
$c_menu       = $path_app . "include/menu.inc";
$debut_page   = $path_app . "include/debut_page.inc";
$fin_page     = $path_app . "include/fin_page.inc";
$footer_sydre = $path_app . "include/footer.inc";

$verif_imp    = $path_app . "include/verif_imp.inc";
$request_var  = $path_app . "include/request.inc";
$msg_erreur   = $path_app . "include/msg_erreur.inc";
$calcul_diff  = $path_app . "include/calcul_difficulte.inc";
$verif_cours  = $path_app . "include/verificationcours.inc";


//*************************f

//fichier fonctions
$fonctions        = $path_commun . "fonctions/fonctions.inc";
$fonctions_dre    = $path_commun . "fonctions/fonctions_dre.inc";
$fonctions_biq	  = $path_commun . "fonctions/fonctions_biq.inc";
$fonctions_date   = $path_commun . "fonctions/fonctions_date.inc";
$fonctions_sigare = $path_commun . "fonctions/fonctions_sigare.inc";
$fonctions_eva    = $path_commun . "fonctions/fonctions_eva.inc";
$encode           = $path_commun . "fonctions/encode.inc";

//classes
$fpdf           = $path_commun . "classes/fpdf.inc";
$class_stattab  = $path_commun . "classes/class.stattab.inc";
$c_ldap	       = $path_commun ."classes/class_ldap.inc";

//les fontes FPDF
define('FPDF_FONTPATH',$path_commun . 'fonts/fpdf/');

// Erreurs
$erreur_backup  = $url_app ."erreurs/erreur_backup.html";
$erreur_base    = $url_app ."erreurs/erreur_base.html";
$erreur_compte  = $url_app ."erreurs/erreur_compte.html";
$erreur_fichier = $url_app ."erreurs/erreur_fichier.html";
$erreur_login   = $url_app ."erreurs/erreur_login.html";
$erreur_requete = $url_app ."erreurs/erreur_requete.html";
$sigare_na      = $url_app ."erreurs/sigare_na.html";
$erreur_doss_etud = $url_app ."erreurs/erreur_doss_etud.html";

//url www
$url_www = "http://www.uqac.ca/";
$c_cal_univers = $url_www."documents-officiels/";
$c_confident = $url_www."direction_services/secretariat_general/manuel/3/025.pdf";
$c_cdtic_outil = $url_www."direction_services/sti/cdtic/outils/";

$caches  = $url_www . "direction_services/sti/support.php";
$cookies = $url_www . "direction_services/sti/support.php";
$ssl     = $url_www . "direction_services/sti/support.php";

//autres
$attend       = $url_app . "attend.html";

/**********************************************************************
	Fichier CSS
**********************************************************************/

//Commun
$c_css_glyphicons = $url_commun . "css/glyphicons.css";

// CSS global
$fic_css = $url_app ."css/site.css";
$fic_css_new = $url_app ."css/site_new.css"; //pour les nouvelles pages

if (eregi('/biq/',$_SERVER['SCRIPT_NAME']))
	$fic_css_print = $url_app ."css/print_biq.css";
else
	$fic_css_print = $url_app ."css/print.css";


//CSS section
$fic_css_biq = $url_app ."css/biq.css";

/**********************************************************************
		Variables pour les paths des différents programmes
**********************************************************************/

//chemin de retour à l'application
$retour = $url_app;

/*********************************************************************
		Quelle base de donnée on utilise	
*********************************************************************/
$base_vxchb2 	  = "sigare";
$base_mssql_biq = "sigare_biq";

$sel="qazwsxedcrfv1234";

/**********************************************************************
			Variables lors des tests de programmation
**********************************************************************/

// Redirection lors d'erreur de base de donnée
$redirection_bd = false;

// variable qui permet l'envoi des mail ou non (T or F)
$mail_enabled = $is_prod;

//afficher le sql
$echo_sql = false;

/**********************************************************************
		Autres variables importantes pour le programme  
**********************************************************************/

$menu = true;		//afficher le menu de gauche
$menu_quitter = true;	//afficher le bouton Quitter dans le menu
$menu_mail_aide = true;	//afficher les boutons ? et @ dans le menu

//titre de l'application à afficher dans le menu de gauche
$sous_titre_page = "SIGARE"; 

//Temp d'inactivité avant le refresh de la page
$set_time_refresh = 25200;

//timestamp
srand((double)microtime()*1000000);
$maintenant=substr(uniqid(rand()),-16);

setlocale (LC_CTYPE, 'fr_CA');

/* Pour l'affichage des horaires	*/
$jrsSemaine=array('Di'=>'Dimanche','Lu'=>'Lundi','Ma'=>'Mardi','Me'=>'Mercredi','Je'=>'Jeudi','Ve'=>'Vendredi','Sa'=>'Samedi');

//Proxy UQAC
$proxy = "proxysvr.uqac.ca:8080";

/**********************************************************************
 		Definition de toutes les codes de couleurs      
**********************************************************************/

$Couleur_BG = "#FDFBDE";
$Couleur_Menu = "#CEC67B";
$Couleur_Ln_Pair = "#FDFBDE";
$Couleur_Ln_Impair = "#E4E4E4";
$Couleur_Abandon = "#527ACD";
$Couleur_Auditeur = "#339999";

/**********************************************************************
		Légendes                                        
**********************************************************************/

/* pour les catégories de cours */
$legende["OUVERT"]="Cours demandé par un secteur pour les besoins de sa clientèle mais auquel peut s'inscrire un étudiant d'un autre secteur aux conditions suivantes : le cours apparaît dans son programme de formation et il a suivi les cours préalables.";
$legende["RÉSERVÉ"]="Cours demandé par un secteur et auquel seuls les inscripteurs dudit secteur peuvent inscrire les étudiants.  Une demande spéciale peut être faite par l'étudiant auprès du directeur de programme dont le cours fait partie. ";
$legende["OUVERT À TOUS"]="Cours dans lequel tous les étudiants peuvent s'inscrire.";

/***********************************************************************
		Active Directory (AD)						
***********************************************************************/

// AD employe
$conf["ad"]["domain"] = "uqac.ca";
$conf["ad"]["container"] = "DC=uqac,DC=ca";
$conf["ad"]["user"] = $compte_ad_user;
$conf["ad"]["pwd"] = $compte_ad_password;

// AD etudiant
$conf["adetu"]["domain"] = "adetu.uqac.ca";
$conf["adetu"]["domain_user"] = "etu.uqac.ca";
$conf["adetu"]["container"] = "DC=etu,DC=uqac,DC=ca";

/***********************************************************************
		Fichier de fonctions globales de Sigare					
***********************************************************************/

include($fonctions);

?>
