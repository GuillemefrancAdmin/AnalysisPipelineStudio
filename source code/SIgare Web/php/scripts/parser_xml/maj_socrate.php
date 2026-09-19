<?
/***********************************************************************************************************************

	fichier qui parse les fichiers de réponses automatiquement (maj_socrate.php)
	
	Création: 	04 juil 2007 - Nicolas Proulx

	Modification:   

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
ini_set('memory_limit', '-1');

//inclure le fichier de configurations
include "config/config.php";
//inclure le fichier de fonctions
include "include/fonctions.php";
//inclure les fonctions du parser socrate
include "include/fonctions_socrate.php";


//Sélection des bases de données
$besoinSigare=1;

//ouverture des base de données
include($ouvre_base);

$liste_traite = array(); //liste des fichiers a traiter
$liste_a_traite = array(); //liste des fichiers à traiter dans une prochaine éxécution du script
$liste_non_traite = ""; //liste des fichiers non traiter
$aff_liste_fichier = "";
$taille_global = 0; //taille global des fichiers a traiter

/************************************************************************************************************************
	Affichage de la page
************************************************************************************************************************/

//récupération la liste des fichier commencant par "B" pour réponse
if($liste = glob($repertoire_reponse_socrate."B*.XML*"))
{	
	//récupérer et vérifier les fichiers
	for($x = 0; $x < count($liste); $x++)
	{
		$filename = basename($liste[$x]);
		
		//récupération du fichier
		if(@copy($liste[$x], $path_file.$filename))
		{
			$taille = filesize($path_file.$filename) / (1024 * 1024);
			
			//si le fichier est + petit que la taille maximale
			if ($taille < $taille_max)
			{	
				//si l'ensemble des fichiers est + petit que la taille maximale
				if (($taille_global + $taille) < $taille_max)
				{
					$aff_liste_fichier .= $filename . "<br>";
					$liste_traite[] = $filename;
					$taille_global += $taille;
				}
				else
				{
					//supprimer le fichier
					unlink($path_file.$filename);
					
					$liste_a_traite[] = $filename;	
				}
			}
			else
			{
				//supprimer le fichier
				unlink($path_file.$filename);
				
				//garder le nom du fichier pour le courriel
				$liste_non_traite .= strtoupper($filename) . " - " . sprintf("%1.2f Mo",$taille) . " \n";
			}	
		}
	}
	
	//s'il y a des fichiers à traiter
	if (count($liste_traite) > 0)
	{
		//création du repertoire
		$date = date("Y-m");
		$log_nom = $path_log."socrate/".$date."/".date("Ymj_His").".html";
		
		if (!is_dir($path_log."socrate/".$date))
		{
		    umask(007);
		    mkdir($path_log."socrate/".$date, 0777, true);
		}
		
		//ouvrir le fichier log
		$handle = fopen($log_nom, "w");
		fwrite($handle, $log);
		
		//début du fichier log
		echo "<b>Fichiers traités:</b><br><br>";
		echo "<font color='blue'>" . $aff_liste_fichier . "</font>";
		log_buffer();
		
		//traitement des fichiers
		for($x = 0; $x < count($liste_traite); $x++)
		{
			$filename = $path_file.$liste_traite[$x]; //path pour le parser
			
			echo "<br><br>\n";
			echo "************************************************************************************************************************<br>\n";
			echo $filename. "<br>\n";
			echo "************************************************************************************************************************<br>\n";
			echo "<br>\n";
			
			//enregistrement du log
			log_buffer();
			
			//traitement des fichiers XML avec le parser
			include("parse_socrate.php");
			
			echo "<br><br>\n";
			echo "FIN traitement du fichier " . $filename . "\n";
			
			//renommer le fichier apres traitement
			@rename($repertoire_reponse_socrate.$liste_traite[$x],$repertoire_reponse_socrate."X_".$liste_traite[$x]);
			
			//effacer le fichier local
			unlink($filename);	
		}
		
		//enregistrement du log
		log_buffer();
		
		//fermer le fichier log
		fclose($handle);
	}
}

// Fermeture de la connexion
@ftp_close($conn_id);

//envoi d'un courriel quand les fichiers sont trop gros
if ($liste_non_traite != "")
{
	$headers  = 'MIME-Version: 1.0' . "\r\n";
        $headers .= 'From: '.ereg_replace(".uqac.ca","",$_SERVER["SERVER_NAME"]).' <'.ereg_replace(".uqac.ca","",$_SERVER["SERVER_NAME"]).'@uqac.ca>' . "\r\n";
	
	$message =  "\n Des fichiers sont trop volumineux pour le parseur XML.\n\n".
		            " Voici la liste des fichiers:\n\n" .
		            $liste_non_traite . "\n" .
		            " ** Veuillez procéder à la vérification.\n";
		
	mail($mail_erreur,"SOCRATE : Fichiers trop volumineux", $message, $headers);
}

//réexécute le script
if (count($liste_a_traite) > 0)
{
	@exec("/usr/bin/php maj_socrate.php");
}

/************************************************************************************************************************
	fin de la page
************************************************************************************************************************/

//fermeture des base de données
include($ferme_base);

//arret du buffer et affichage
ob_end_clean();

//détruire le process (unix)
if(function_exists('apache_child_terminate')) {
  apache_child_terminate();
}

?>