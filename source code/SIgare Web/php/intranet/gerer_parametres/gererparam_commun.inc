<?php
/***********************************************************************************************************************

  Système : Sigare


  @Date: 2008/04/07 11:01:26
  @author Martin Desmeules
  @copyright Service de l'informatique UQAC 2008



  Description: Ce include contient les fonctions communes pour la gestion des paramètres





  * Modifications:
  
  2010-04-16 S.L. Changer split par preg_split
  2010-05-19 S.L. Erreur dans le pattern du preg_split
  2011-03-22 S.L. Bug dû au fait que les champs de l'heure et des minutes de la Date			
  				de publication des locaux n'était pas transmises par le formulaire
  				lorsque ceux-ci étaient "disabled". J'ai remplacé par "readonly" pour
  				régler le problème.
  2011-11-02 G.T Correction d'un bug pour l'affichage du trimestre format court en format long dans 
             la fonction ConvertitEnTrimestreLong.

************************************************************************************************************************/

/***********************************************************************
* fonction LireCategorie
*
* Desc : Cette fonction permet de Lire dans la banque de l'utilisateur
* La catégorie de l'utilisateur
************************************************************************/
function LireCategorieUsager($sMatricule)
	{
	global $sigare;

	$sMatriculeMin=strtolower($sMatricule);
	$sql ="select t.co_categ
				from tmvusgcateg t
				where t.code_usager = '$sMatriculeMin'";


	$sigare->executeSql($sql);
	if($sigare->recordSuivant())
		return $sigare->Record["co_categ"];
	else
		die("<br><br> il ya un problème avec la requête : LireCategorieUsager ");

	}



/***********************************************************************
* ValiderDate
*
* Desc : Permet de valider une date selon les certain principe de base
* entre 1950 et 2100 et que ce soit une date valide
************************************************************************/
function ValiderDate($ChampDate, $IdChamp, $NomDuChamp)
{
if (DateNumHTML($ChampDate) != '')
	{
		if (DateNumHTML($ChampDate) > '21000101' || DateNumHTML($ChampDate) < '19500101' || isDate($ChampDate)==False)
		{
			AjouterMessageErreur($IdChamp, "La date " . $NomDuChamp . " est invalide, veuillez saisir une date valide", True);
		}
	}
}

/***********************************************************************
* VerifierSiModif
*
* Desc : Vérifie si un champ a été modifié de la valeure initiale de la
*        banque
************************************************************************/
function VerifierSiModif($IdChamp, $Valeure)
{
$Tableau_Valeure_Initiale = $_SESSION['Tableau_Valeure_Initiale'];
if ($Tableau_Valeure_Initiale[$IdChamp] != $Valeure)
	return true;
else
	return false;

}
/***********************************************************************
* RecupererValeure
*
* Desc : Cette fonction sert à récupérer la valeure dans le post
*   Par contre si le champ n'a pas été posté car il est Disabled
*   on vérifie dans le tableau des Valeure_Initiliale pour aller chercher
*   sa valeure, s'il n'est pas initiliasé on retourne la valeure par défaut à
*   indiqué
*
*
************************************************************************/

function RecupererValeure($IdChamp, $ValeurDefaut)
{
$Tableau_Valeure_Initiale = $_SESSION['Tableau_Valeure_Initiale'];
if (isset($_POST[$IdChamp]))
	return $_POST[$IdChamp];
elseif (isset($Tableau_Valeure_Initiale[$IdChamp]))
	return $Tableau_Valeure_Initiale[$IdChamp];
else
	return $ValeurDefaut;

}

/***********************************************************************
* InitilialiserTrimestreInput
*
* Desc : Permet de d'initialiser le trimestre comme il se doit
*        s'il n'est pas poster on va chercher la valeure dans le
* 		Tableau des valeures initiales
************************************************************************/
function InitialiserTrimestreInput($IdChamp)
{
$Tableau_Valeure_Initiale = $_SESSION['Tableau_Valeure_Initiale'];

if (isset($_POST[$IdChamp."_Annee"]))
	return $_POST[$IdChamp."_Annee"].$_POST[$IdChamp."_Session"];
elseif (isset($Tableau_Valeure_Initiale[$IdChamp]))
	return $Tableau_Valeure_Initiale[$IdChamp];
else return '99999';

}


/***********************************************************************
* isDate
*
* Desc : Vérifie si c'est une date valide selon le calendrier
************************************************************************/

function isDate($date)
	{
  list($d, $m, $y) = preg_split('/[\/\.-]/', $date);
  $dummy = date("d/m/Y", mktime(0,0,0,$m,$d,$y));
  $date = ereg_replace('-', '/', $date);
  if ($dummy != $date)
    return false;
  else
    return true;
	}


/***********************************************************************
* DateNumHTML
*
* Desc : Cette fonction sert à enlever les tirets d'une date dd/mm/yyyy
* 		 pour faire un nombre qui yyyymmdd
*
************************************************************************/
function DateNumHTML($DateTiret)
	{
	$DateRetour = substr($DateTiret,6 ,4);
	$DateRetour .= substr($DateTiret,3 ,2);
	$DateRetour .= substr($DateTiret,0 ,2);
	return $DateRetour;
	}

/***********************************************************************
* DateNumBD
*
* Desc : Cette fonction convertit une date provenant de la banque yyyy-mm-dd
* 		 pour faire un nombre qui yyyymmdd
*
************************************************************************/
function DateNumBD($DateTiret)
	{
	$DateRetour = substr($DateTiret,0 ,4);
	$DateRetour .= substr($DateTiret,5 ,2);
	$DateRetour .= substr($DateTiret,8 ,2);
	return $DateRetour;
	}

/***********************************************************************
* ConvertitEnDateChampHTML
*
* Desc : Cette fonction convertit une date provenant numérique yyyymmdd
* 		 pour la rendre acceptable pour un champ date HTML
*
************************************************************************/
function ConvertitEnDateChampHTML($DateNum)
{
	if ($DateNum != ""){ 
		$DateRetour = substr($DateNum,6 ,2)."/";
		$DateRetour .= substr($DateNum,4 ,2)."/";
		$DateRetour .= substr($DateNum,0 ,4) ;
	} else 	$DateRetour = "";
	return $DateRetour;	
}

/***********************************************************************
* ConvertitEnDateLongue
*
* Desc : Cette fonction convertit une date provenant numérique yyyymmdd
* 		 pour la rendre en format long ex : 12 décembre 1999
*
************************************************************************/
function ConvertitEnDateLongue($DateNum)
	{
	if ($DateNum != ""){
		$table_mois = array ('01' => "janvier",'02' => "février",'03' => "mars",'04' => "avril",'05' => "mai",'06' => "juin",'07' => "juillet",'08' => "août",'09' => "septembre",'10' => "octobre",'11' => "novembre",'12' => "décembre");
		$table_semaine = array('0' => "dimanche", '1' => "lundi",'2' => "mardi", '3' => "mercredi", '4' => "jeudi",'5' => "vendredi",'6' => "samedi" );
		//Pour Extraire le jour j'utilise un tableau car j'ai eu des problèmes avec Setlocale dans 
		//d'autres environnements
		$LaDate = substr($DateNum,0 ,4) . "/" . substr($DateNum,4 ,2). "/" . substr($DateNum,6 ,2);
		$DateRetour = $table_semaine[date('w', strtotime($LaDate))]. " ";
		
		$DateRetour .= substr($DateNum,6 ,2)." ";
		$DateRetour .= $table_mois[substr($DateNum,4 ,2)] . " ";
		$DateRetour .= substr($DateNum,0 ,4);
	} else $DateRetour = "Non spécifiée";
	return $DateRetour; 
	}



/***********************************************************************
* ConvertitEnDateChampBD
*
* Desc : Cette fonction convertit une date provenant numérique yyyymmdd
* 		 pour la rendre acceptable pour un champ date BD MM-DD-YYYY
*
************************************************************************/
function ConvertitEnDateChampBD($DateNum)
	{
	if ($DateNum != "") {
		$DateRetour = substr($DateNum,4 ,2)."-";
		$DateRetour .= substr($DateNum,6 ,2)."-" ;
		$DateRetour .= substr($DateNum,0 ,4);
	} else $DateRetour = $DateNum;
	return $DateRetour;
	}


/***********************************************************************
* ConvertitEnTrimestreLong
*
* Desc : Cette fonction convertit un trimestre format 20111 
* 		 pour la rendre en format long ex : Hiver 2011
*
************************************************************************/
function ConvertitEnTrimestreLong($Trimestre)
{
	$table_session = array ('1' => "Hiver",'2' => "Été",'3' => "Automne");
	//Extraire le jour
	 return $table_session[substr($Trimestre,4 ,1)]. " " .  substr($Trimestre,0 ,4);
}


/***********************************************************************
* fonction VerifierSiCodeChoisi
*
* Desc : Pour une liste déroulante vérifie si le choix est bien sélectionner
*
************************************************************************/
function VerifierSiCodeChoisi($Code, $CodeChoisi)
{

if ($CodeChoisi == $Code)
	return "selected";
else
	return "";
}


/***********************************************************************
* TrimestreInput
*
* Desc : Permet de générer le HTML pour saisir un trimestre
************************************************************************/
function TrimestreInput($IdChamp, $ValeurChamp, $Securite)
{

?>	<table id="<?echo $IdChamp."_Table";?>"_Table class="tdsp" cellpadding="0px" cellspacing="0px">
		<tr>
			<td style="padding-left: 0px; padding-top: 5px; padding-bottom: 5px ">
				<select name="<?echo $IdChamp?>_Session"  <?echo $Securite ?> maxlength=6 value="<?= substr($ValeurChamp,4,1)?>" ><font color='#d61800'></font>
				<OPTION value="1" <? echo VerifierSiCodeChoisi(substr($ValeurChamp,4,1),'1'); ?> >Hiver</OPTION>
				<OPTION value="2" <? echo VerifierSiCodeChoisi(substr($ValeurChamp,4,1),'2'); ?> >&Eacute;t&eacute;</OPTION>
				<OPTION value="3" <? echo VerifierSiCodeChoisi(substr($ValeurChamp,4,1),'3'); ?> >Automne</OPTION>
				</select>

			</td>
			<td style="padding-top: 5px; padding-bottom: 5px ">
				<input  type="text" name="<?echo $IdChamp?>_Annee" <?echo $Securite ?> maxlength=4 value="<?= substr($ValeurChamp,0,4)?>" ><font color='#d61800'></font>
			</td>
		</tr>
	</table>
<?
}


/***********************************************************************
*	C'est la class pour gérer une date qui contient aussi l'heure	 
*	ça permet de gérer ces champs d'un seul bloc comme dans la bd
*
***********************************************************************/
class DateHeureMinuteInput
{
	
	var $DateSeule;
	var $Heure;
	var $Minute;
	
	
	function InsereHtml($IdChamp , $Securite)
	{
		?>
			
	 	<table id="<?echo $IdChamp."_Table";?>" class="" cellpadding="0px" cellspacing="0px">
			<tr>
				<td class=" ">
					<?php
					if ($Securite == "disabled")
						$Disabled = "true";
					else
						$Disabled = "false";
					
					?>
					<script>DateInput('<? echo $IdChamp; ?>', false , 'DD/MM/YYYY',"<?=$this->DateSeule;?>",<? echo $Disabled ?>)</script>		
				</td>
			</tr>
			<tr>
				<td style="padding-left:12px">
					<input  type="text" name="<? echo $IdChamp . "_Heure" ?>" size= 2 maxlength=2 <? echo ($Securite=="disabled"?"readonly":"");?> value="<?= $this->Heure?>" ><font color='#d61800'></font>
					:
					<input  type="text" name="<? echo $IdChamp . "_Minute" ?>" size=2 maxlength=2 <? echo ($Securite=="disabled"?"readonly":"");?> value="<?= $this->Minute?>" ><font color='#d61800'></font>
				</td>
			</tr>
		</table>
					
		<?php	
	}
	
	
	function RecupererValeur($IdChamp, $ValeurDefaut)
		{
		$Tableau_Valeure_Initiale = $_SESSION['Tableau_Valeure_Initiale'];
		if (isset($_POST[$IdChamp]) && $_POST[$IdChamp] != "" 
		&& isset($_POST[$IdChamp."_Heure"]) && isset($_POST[$IdChamp."_Minute"]) )
			return $_POST[$IdChamp]. " " . $_POST[$IdChamp."_Heure"].":". $_POST[$IdChamp."_Minute"] ;
//		elseif (isset($Tableau_Valeure_Initiale[$IdChamp]))
//		{
//			echo "<br>La valeure initiale retournée (récupérer valeur): " . $Tableau_Valeure_Initiale[$IdChamp]."<br>";
//			return $Tableau_Valeure_Initiale[$IdChamp];
//		}
		else return $ValeurDefaut;
		}
	
	
	function getDate()
	{
		if ($this->Heure != ""){
			return $this->DateSeule. " ". $this->Heure. ":".$this->Minute;
		} 
		else
			return $this->DateSeule;
	}
	
	function setDate($DateHeureMinute)
	{
			
		$this->DateSeule = substr($DateHeureMinute,0,10);
		$this->Heure = substr($DateHeureMinute,11,2);
		$this->Minute =   substr($DateHeureMinute,14,2);
	}
	
	function ValiderHeure()
	{
		if ($this->heure != "" && $this->Minute != "") {
			if (is_numeric($this->Heure)==false || is_numeric($this->Minute)==false)
				return false;
			if ($this->Heure < 0 || $this->Heure >= 24)
				return false;
			if ($this->Minute < 0 || $this->Minute > 60)
				return false;
		}
	return true;
	}
	
	
}
?>