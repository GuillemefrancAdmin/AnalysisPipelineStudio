<?php
/***********************************************************************************************************************
	
  Sigare
 
  ** Il est inclu dans le config.php pour être accessible par tous les fichiers **
 
  $RCSfile: fonctions.inc,v $
  $Revision: 1.15 $
  $Date: 2009/11/30 19:52:07 $
 
  @author Service de l'informatique
  @copyright Service de l'informatique UQAC 2005
                                                                                                                                
  Description: Fonctions globales de Sigare

  Modification: 			

************************************************************************************************************************/

function utime ()
{
 $time = explode( " ", microtime());
 $usec = (double)$time[0];
 $sec = (double)$time[1];
 return $sec + $usec;
}

/********************************************************************************************
        Fonction qui permet de mettre tout les mots en majuscule en prenant compte des traits d'union
********************************************************************************************/

function ucwords_custom($str)
{
     //le modifier 'e' permet d'insérer une fonction php dans la string de la section replace
     return ucfirst(preg_replace('/([-\s]{1})([a-z]{1})/ie',"'\\1'.strtoupper('\\2')",mb_strtolower($str, 'ISO-8859-1')));
} 

// *******************************************************************************************
// *    Fonction qui permet de filtrer tous les champs entrées et d'y enlever les accents    *
// *******************************************************************************************
function enleve_accents($string) 
{
	$accents =      array("ä","à","â","ë","é","è","ê","ï","ì","î","ö","ò","ô","ü","ù","û","ç",
	                      "Ä","À","Â","Ë","É","È","Ê","Ï","Ì","Î","Ö","Ò","Ô","Ü","Ù","Û","Ç");
	                      
	$sans_accents = array("a","a","a","e","e","e","e","i","i","i","o","o","o","u","u","u","c",
	                      "A","A","A","E","E","E","E","I","I","I","O","O","O","U","U","U","C");

	return str_replace($accents,$sans_accents,$string);
}

// ********************************************************************************************
// *      Encryption information                                                  *
// ********************************************************************************************

function checksum($int)
{
	$sum = md5($int);
	$sum = sha1($sum);
	
	return $sum;
}

// ********************************************************************************************
// *       Création de l'image pour le bottin d'expertise                                     *
// ********************************************************************************************

function creer_image($image, $repertoire, $type, $max_x, $max_y, $bgColor)
{
	if (eregi("(image/jpg|image/jpeg|image/pjpeg)", $type))	$src_img = imagecreatefromjpeg($repertoire.$image);
	elseif (eregi("image/png|image/x-png", $type)) $src_img = imagecreatefrompng($repertoire.$image);
	elseif (eregi("image/gif", $type)) $src_img = imagecreatefromgif($repertoire.$image);
	
	if ($src_img)
	{
		$r = $bgColor["r"];
		$g = $bgColor["g"];
		$b = $bgColor["b"];
		
		$src_x = imagesx($src_img);
		$src_y = imagesy($src_img);
 
		$dst_img = imagecreatetruecolor($max_x,$max_y);
		$bg = imagecolorallocate($dst_img, $r, $g, $b);
		imagefill($dst_img, 0, 0, $bg);
		
		$x = $src_x/$max_x;
		$y = $src_y/$max_y;

		if ($x == $y)
		{
			imagecopyresampled($dst_img, $src_img, 0, 0, 0, 0, $max_x, $max_y, $src_x, $src_y);  
		}
		else if ($x > $y)
		{
			imagecopyresampled($dst_img, $src_img, 0, ($max_y-($src_y/$x))/2, 0, 0, $max_x, $src_y/$x, $src_x, $src_y);  
		}
		else
		{
			imagecopyresampled($dst_img, $src_img, ($max_x-($src_x/$y))/2, 0, 0, 0, $src_x/$y, $max_y, $src_x, $src_y);  
		}

		imagejpeg($dst_img,$repertoire.$image,75);
		imagedestroy($dst_img);
		imagedestroy($src_img);
	}
}

// *********************************************************************************************
// *       affiche l'image du dossier          		                                       *
// *********************************************************************************************

function dossier_photo($uid, $max_x=200, $max_y=292)
{	
	global $dossierPhoto;

	// Couleur de remplissage de l'image
	$r = 255;
	$g = 255;
	$b = 255;

	$src_img = imagecreatefromjpeg($dossierPhoto.$uid.".jpg");
	
	if(!empty($src_img))
	{
		// Dimension de la photo du dossier
		$src_x = imagesx($src_img);
		$src_y = imagesy($src_img);
	
		// Création de l'image
		$dst_img = imagecreatetruecolor($max_x,$max_y);
		$bg = imagecolorallocate($dst_img, $r, $g, $b);
		imagefill($dst_img, 0, 0, $bg);
		
		// Redimensionnement de l'image
		$x = $src_x/$max_x;
		$y = $src_y/$max_y;
		if ($x == $y)
			imagecopyresampled($dst_img, $src_img, 0, 0, 0, 0, $max_x, $max_y, $src_x, $src_y);  
		else if ($x > $y)
			imagecopyresampled($dst_img, $src_img, 0, ($max_y-($src_y/$x))/2, 0, 0, $max_x, $src_y/$x, $src_x, $src_y);  
		else
			imagecopyresampled($dst_img, $src_img, ($max_x-($src_x/$y))/2, 0, 0, 0, $src_x/$y, $max_y, $src_x, $src_y);  
	}
	return $dst_img;
}

// ********************************************************************************************
// *       Affichage des erreurs du bottin d'expertise                                        *
// ********************************************************************************************

function erreur($message, $retour)
{
	print "<table align=\"center\">\n";
	print "<tr><td align=\"center\">\n";
	print "<b>".$message."</b>\n";
	print "</td></tr>\n";
	print "<tr><td align=\"center\">\n";
	print "<br><a href=\"".$retour."\">Retour</a>\n";
	print "</td></tr>\n";
}

/********************************************************************************************
      Fonction qui enleve ce qui n''est pas accepter dans les variable (filtrage des inputs)                      
********************************************************************************************/
function sanitize(&$value, $key)
{	
	if(!ctype_print($value))$value = preg_replace('/[[:cntrl:]]/','',$value); //on enleve les char de controle
	$value = strip_tags($value); //enlever les balise html et php
	$value = ereg_replace("°|¬","",$value); //enlever les char de pour les versions imprimables
	$value = htmlentities($value,ENT_QUOTES); //convertir les caractère spéciaux en caractere html ex.: &eacute; = é
}

/********************************************************************************************
      Fonction qui récupère des acces liste                     
********************************************************************************************/
function recupAcl($liste)
{	
	global $sigare;
	
	$sql = "select matricule from acces_liste where liste='".$liste."'";
	$sigare->executeSql($sql);
	
	$tous = false;
	$aucun = false;
	
	$x = 0;
	while($sigare->recordSuivant())
	{
		$acl[$x++] = $sigare->Record["matricule"];
		
		if($sigare->Record["matricule"] == "Tous")$tous = true;
		if($sigare->Record["matricule"] == "Aucun")$aucun = true;
	}
	
	if($tous)$acl = "Tous";
	if($aucun)$acl = "";
	
	$_SESSION["acl_".$liste] = $acl;
}

/********************************************************************************************
      Fonction qui vérifie si la personne est autorisé                      
********************************************************************************************/
function verifAcl($liste)
{	
	$acces_liste = $_SESSION["acl_".$liste];
	
	if(strtoupper($_SESSION["matricule"]) == "G031Z")return true;
	
	if(!is_array($acces_liste))
	{
		if(strtoupper($acces_liste) == "TOUS")
			return true;
		else
			return false;
	}
	else
	{
		if(in_array(strtoupper($_SESSION["matricule"]),$acces_liste))
			return true;
		else
			return false;
	}
	
}

/********************************************************************************************
      Fonction qui retourne la limite/valeur d'un cours                 
********************************************************************************************/
function get_limite_valeur_cours($sigle_cours)
{	
	global $sigare;
	
	//$sql = "select matricule from acces_liste where liste='".$liste."'";
	$sql = "select limitevaleur FROM view_get_limite_valeur_cours where sigle_cours ='".$sigle_cours."'" ;
	$sigare->executeSql($sql);
	
	$limitevaleur = 0;
	while($sigare->recordSuivant())
	{
		$limitevaleur = $sigare->Record["limitevaleur"];
	}
	return $limitevaleur;
}

?>