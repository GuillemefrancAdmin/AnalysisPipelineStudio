<?
/**********************************************************************
		Global                     
**********************************************************************/

include("../scripts.config.php");

/**********************************************************************
		Fichiers                                         
**********************************************************************/

$path_file = $_SERVER["U_TMP"]."/scripts/";

/************************************************************************
	Autres variables importantes pour le programme
************************************************************************/

// variable qui permet l'envoi des mail ou non (T or F)
$mail_enabled = $is_prod;

// Timestamp
srand((double)microtime()*1000000);
$timestamp = substr(uniqid(rand()),-16);

// Langage de conversion pour les fonctions php
setlocale (LC_CTYPE, 'fr_CA');

//mail pour les message d'erreur
$mail_erreur = "sigare@uqac.ca";

//repertoire qui contient les réponse
$repertoire_reponse_ariane = "/ln/".$env_name."/data/transfer/ariane/receive/";
$repertoire_reponse_socrate = "/ln/".$env_name."/data/transfer/socrate/receive/";

//taille maximal du traitement de fichier
$taille_max = 23; //en Mo

?>