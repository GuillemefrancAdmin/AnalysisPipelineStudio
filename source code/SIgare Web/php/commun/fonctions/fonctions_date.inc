<?
/***********************************************************************************************************************
	
  Commun
 
  $RCSfile: fonctions_date.inc,v $
  $Revision: 1.3 $
  $Date: 2010/01/12 15:39:52 $
 
  @author Service des technologies de l'information 2009
  @copyright Service des technologies de l'information 2009
                                                                                                                                
  Description: Fonctions sur les dates

  Modifications:

************************************************************************************************************************/

//Permet d'obtenir la date du jour
//return : date (jj-mm-aaaa)
function ObtenirDateDuJour()
{
	$datedujour = $_SESSION['datedujouressais'];
	if (isset($datedujour))
	   	return trim($datedujour);
	else
		return trim(date("d-m-Y"));
}

//Permet d'obtenir une date en format texte
//auteur : Guy Tremblay 11-08-2009
//$une_date : date (jj-mm-aaaa)
//$anglais : Mettre à True quand on veux le résultat en anglais
//return : string (1er août 2009)
//remark : Si à blanc ou pas de paramètre retourne date du jour
function date_format_texte($une_date = "", $anglais = false)
{
   if (trim($une_date) == "")
   {
      $jour = date("d");
      if ($jour < "10"){
        if ($jour < "02"){
            $jour = "1er";
        }
        else{
           list($zero,$jour) = split('[0]', $jour);
        }
      }
      
      if ($anglais)
      	$datedujour =  $jour . " " . recup_nom_mois_anglais(date("n"))." ".date("Y");
      else
      	$datedujour =  $jour . " " . recup_nom_mois(date("n"))." ".date("Y");
   }
   else
   {
      list($annee,$mois,$jour) = split("-",$une_date);
      if ($jour < "10")
      {
        if ($jour < "02")
        {
            $jour = "1er";
        }
        else
        {
           list($zero,$jour) = split('[0]', $jour);
        }
      }
      if ($anglais)
      	$datedujour =  $jour . " " .recup_nom_mois_anglais($mois)." ". $annee;
      else
      	$datedujour =  $jour . " " .recup_nom_mois($mois)." ". $annee;
   }
   return trim($datedujour);
}

//Sert à retourner le nom du mois correspondant
//mois : mois en chiffre
//return : mois en lettre
function recup_nom_mois($mois)
{
	$tab_mois = array("","janvier","février","mars","avril","mai","juin",
	                     "juillet","août","septembre","octobre","novembre","décembre");
	return $tab_mois[$mois+0];
}

//Sert à retourner le nom du mois en ANGLAIS
//mois : mois en chiffre
//return : mois en lettre (Anglais)
function recup_nom_mois_anglais($mois)
{
	$tab_mois = array("","january","february","march","april","may","june",
	                     "july","august","september","october","november","december");
	return $tab_mois[$mois+0];
}

//calculer la date selon un nombre de jour
//$date_debut : jj-mm-aaaa
//$nb_jour : entier correspndant à un nombre de jours
//$sens : "avant" ou "apres"
//return : une date jj-mm-aaaa
function calcul_jours($date_debut,$nb_jours,$sens)
{
	//mettre en date julian
	list($jour,$mois,$an) = split("-",$date_debut);
	$stamp_debut = mktime(0, 0, 0, $mois, $jour, $an);
	
	//incrémenter la date
	if($sens == "avant")
		$jour = date("d",$stamp_debut) - $nb_jours;
	else
		$jour = date("d",$stamp_debut) + $nb_jours;
	
	//générer la date de fin
	$stamp_fin = mktime(0, 0, 0, date("m",$stamp_debut), $jour, date("Y",$stamp_debut));
	$date_fin = date("d-m-Y", $stamp_fin);
	
	return $date_fin;
}	

//calculer la date selon un nombre de jour ouvrables
//$date_debut : jj-mm-aaaa
//$nb_jour : entier correspndant à un nombre de jours
//$sens : "avant" ou "apres"
//return : une date jj-mm-aaaa
function calcul_jours_ouvrables($date_debut,$nb_jours,$sens)
{	
	//mettre en date julian
	list($jour,$mois,$an) = split("-",$date_debut);
	$datejd = gregoriantojd($mois,$jour,$an);
	
	$x = 0;
	while($x < $nb_jours)
	{
		//incrémenter la date julian
		if($sens == "avant")
			$datejd--;
		else
			$datejd++;
		
		//jour de la semaine
		$joursem = jddayofweek($datejd);
		
		//ne pas incémenter quand samedi, dimanche et férié
		if($joursem != 0 && $joursem != 6 && !jour_ferie($datejd))
			$x++;
	}
	
	//remettre en gregorian
	$dategd = jdtogregorian($datejd);
	$date_fin = eregi_replace("([0-9].*)/([0-9].*)/([0-9].*)" ,"\\2-\\1-\\3",$dategd); //remettre dans le bon ordre
	
	//ajouter les 0 manquant
	list($jour,$mois,$an) = split("-",$date_fin);
	$date_fin = ($jour < 10 ? "0" : "").$jour."-".($mois < 10 ? "0" : "").$mois."-".$an;
	
	return $date_fin;
}

//vérifier si la date est un jour férié
//$date : date du jour en julian ou en gregorian (jj-mm-aaaa)
//$st_jean (optionnel) : jj-mm-aaaa (default: 24-06-annee_de_la_date)
//$canada (optionnel) : jj-mm-aaaa default: 01-07-annee_de_la_date)
//return : boolean TRUE si le jour est férié
function jour_ferie($date,$st_jean = "",$canada = "")
{
	//gregorian
	if(ereg("-",$date))
		$dategd = $date;
	else
	{
		$dategd = jdtogregorian($date);
		$dategd = eregi_replace("([0-9].*)/([0-9].*)/([0-9].*)" ,"\\2-\\1-\\3",$dategd);
	}
	
	//séparer date
	list($date_jour,$date_mois,$date_an) = split("-",$dategd);
	
	//s'assurer que la date a des 0 dans le jour et le mois
	$dategd = ($date_jour < 10 ? "0" : "").($date_jour+0)."-".($date_mois < 10 ? "0" : "").($date_mois+0)."-".$date_an;
	
	//paques
	$paques = easter_date($date_an); //unix timestamp
	
	//vendredi saint
	$vendredi_saint = mktime(0, 0, 0, date("m",$paques), date("d",$paques)-2, date("Y",$paques)); //-2 jours
	$feries[] = date("d-m-Y",$vendredi_saint);
	
	//lundi paques
	$lundi_paques = mktime(0, 0, 0, date("m",$paques), date("d",$paques)+1, date("Y",$paques)); //+1 jour
	$feries[] = date("d-m-Y",$lundi_paques);
	 
	//patriote (3e lundi mai)
	$lundi = 0;
	for($jour = 1; $jour < 31; $jour++) //mai 31 jours
	{
		if(jddayofweek(gregoriantojd("05",$jour,$date_an)) == 1) //lundi
		{
			$lundi++;
			if($lundi == 3)break;
		}
	}
	$feries[] = ($jour < 10 ? "0" : "").$jour."-05-".$date_an; //avec 0
	
	//travail (1er lundi septembre)
	for($jour = 1; $jour < 30; $jour++) //septembre 30 jours
	{
		if(jddayofweek(gregoriantojd("09",$jour,$date_an)) == 1) //lundi
			break;
	}
	$feries[] = ($jour < 10 ? "0" : "").$jour."-09-".$date_an;
	
	//action grace (2e lundi octobre)
	$lundi = 0;
	for($jour = 1; $jour < 31; $jour++) //octobre 31 jours
	{
		if(jddayofweek(gregoriantojd("10",$jour,$date_an)) == 1) //lundi
		{
			$lundi++;
			if($lundi == 2)break;
		}
	}
	$feries[] = ($jour < 10 ? "0" : "").$jour."-10-".$date_an;
	
	//St-Jean (déplacable/non-fiable)
	if($st_jean != "")
		$feries[] = $st_jean;
	else
		$feries[] = "24-06-".$date_an; 
	
	//Canada (déplacable/non-fiable)
	if($canada != "")
		$feries[] = $canada;
	else
		$feries[] = "01-07-".$date_an; 
	
	$feries[] = "24-12-".$date_an; //Veille Noel
	$feries[] = "25-12-".$date_an; //Noel
	$feries[] = "26-12-".$date_an; //Lendemain Noel
	$feries[] = "31-12-".$date_an; //Veille jour de l'an
	$feries[] = "01-01-".$date_an; //Jour de l'an
	$feries[] = "02-01-".$date_an; //Lendemain jour de l'an
	
	return in_array($dategd,$feries);
}

//valide si une date est dans la périodes (format: jj-mm-aaaa)
//$ladate : date (jj-mm-aaaa)
//$debut : date (jj-mm-aaaa)
//$fin : date (jj-mm-aaaa)
// return : boolean TRUE si la date est dans la période
function valide_periode($ladate,$debut,$fin)
{
	//ladate
	list($jour,$mois,$an) = split("-",$ladate);
	$nd_jours_ladate = gregoriantojd($mois,$jour,$an);
	
	//debut
	list($jour,$mois,$an) = split("-",$debut);
	$nd_jours_debut = gregoriantojd($mois,$jour,$an);
	
	//fin
	list($jour,$mois,$an) = split("-",$fin);
	$nd_jours_fin = gregoriantojd($mois,$jour,$an);
	
	if($nd_jours_ladate >= $nd_jours_debut && 
	   $nd_jours_ladate <= $nd_jours_fin)
	   return true;
	
	return false;
}

//valide si une date est avant ou égale à une autre date
//$ladate : date (jj-mm-aaaa)
//$date : date (jj-mm-aaaa)
// return : boolean TRUE si la date est avant ou égale
function valide_date_avant($ladate,$date)
{
	//ladate
	list($jour,$mois,$an) = split("-",$ladate);
	$nd_jours_ladate = gregoriantojd($mois,$jour,$an);
	
	//date
	list($jour,$mois,$an) = split("-",$date);
	$nd_jours_date = gregoriantojd($mois,$jour,$an);
	
	if($nd_jours_ladate < $nd_jours_date)
	   return true;
	
	return false;
}

//calculer le temps écoulé entre 2 heures
//Note: chevauchement de jours non programmé
//$heure_debut : date (jj-mm-aaaa hh:mm:ss)
//$heure_fin : date (jj-mm-aaaa hh:mm:ss)
//return : nombre de secondes
function calcul_temps_ecoule($heure_debut,$heure_fin)
{
	//secondes debut
	list($date,$heure) = split(" ",$heure_debut);
	list($heure,$min,$sec) = split(":",$heure);
	$sec_debut = $heure * 3600 + $min * 60 + $sec;
	
	//secondes courant
	list($date,$heure) = split(" ",$heure_fin);
	list($heure,$min,$sec) = split(":",$heure);
	$sec_fin = $heure * 3600 + $min * 60 + $sec;
	
	//nom de secondes ecoulees
	$nb_secondes = $sec_fin - $sec_debut;
	
	return $nb_secondes;
}

//formeter un nombre de secondes en minute/secondes
//$nb_secondes : nombre de seconde (integer)
//return : le temps minutes/secondes (string)
function format_minutes_secondes($nb_secondes)
{
	//remettre en minutes/secondes
    	$minutes = floor($nb_secondes % 3600 / 60);
    	$secondes = $nb_secondes % 60; 
	
	if($minutes > 10)
		$temps = sprintf("%02d minutes", $minutes);
	elseif($minutes >= 0)
		$temps = sprintf("%d minutes", $minutes);
	
	if($secondes > 10)
		$temps .= sprintf(" %02d secondes", $secondes);
	elseif($secondes >= 0)
		$temps .= sprintf(" %d secondes", $secondes);
	
	return $temps;
}

//Transformer une date en date julienne
//$ladate : date (jj-mm-aaaa ou jj/mm/aaaa)
//return : date julian
function mettre_date_en_julienne($ladate)
{
	//Pour changer le format de la date de jj-mm-aaaa à aaaa-mm-jj OU jj/mm/aaaa à aaaa-mm-jj
	if (substr($ladate,2,1) == "-" or substr($ladate,2,1) == "/")
	{
		// Remplace les "/" par "-"
		if (substr($ladate,2,1) == "/")
			$ladate = str_replace("/","-",$ladate);
		
		$ladate = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*)" ,"\\3-\\2-\\1",$ladate);
	}
	
	list($an,$mois,$jour) = split("-",$ladate);
	$datejulienne = gregoriantojd(intval($mois),intval($jour),intval($an));
	
	return $datejulienne;
}

// Transformer une date julienne aaaa-mm-jj a mm-jj-aaaa pour conversion sur le VX
function mettre_date_format_vx($ladate) {
	//Pour changer le format de la date de aaaa-mm-jj à mm-jj-aaaa
	if (substr($ladate,2,1) == "-" or substr($ladate,2,1) == "/")
	{
		// Remplace les "/" par "-"
		if (substr($ladate,4,1) == "/")
			$ladate = str_replace("/","-",$ladate);
	}
	
	list($an,$mois,$jour) = split("-",$ladate);
	$datejulienne = $mois ."-". $jour ."-". $an;
	
	return $datejulienne;
}

?>