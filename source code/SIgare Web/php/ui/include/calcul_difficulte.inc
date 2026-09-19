<?
/***********************************************************************************************************************
	
  Sigare
  Service de l'informatique UQAC 2005
 
  Auteur:     Nicolas Proulx
  Date:       03 et 04 décembre 2003 par Nicolas Proulx
 
  Fichier:     include/calcul_difficulte.inc                                                                                                                                
  Description: Calcul pour déterminer les étudiants en difficulté et modification de la table dre_en_difficulte

  Modification:
	
  10 décembre 2003 N.P.
  15 janvier 2004 N.P. enlever les évaluations à blanc correction d'un petit bug avec les blanc

************************************************************************************************************************/

//echo $session1 ." - ". $sigle ." - ". $groupe ." - ". $_SESSION["matricule"] . "<br><br>";

/*****************************************************************************************
	Récupérer l'information sur les cours et les étudiants
*****************************************************************************************/

//Information sur le cours
$cours = req_info_cours($session1, $sigle, $groupe);

// Recherche de la liste officiel des étudiants
$etudiants = req_etud($session1, $sigle, $groupe, $_SESSION["matricule"], false);

//Recherche de l'information de l'étudiant
$etudiants = req_info_etud($etudiants);
	
// Rechercher toutes les notes intermediaires de la liste d'étudiants
$etudiants = req_notes_etud($etudiants, $session1, $sigle, $groupe, -1);

// Recherche de tous les étudiants en difficulté
$etud_difficult = req_etud_diff($session1, $sigle, $groupe);

/*****************************************************************************************
	Initialisation de la valeur de chaque cote en points
*****************************************************************************************/

$t_moy_cote['A+'] = round(($cours["max_a_plus"] 	+ $cours["max_a"] 	) / 2,2);
$t_moy_cote['A']  = round(($cours["max_a"] 		+ $cours["max_a_moins"] ) / 2,2);
$t_moy_cote['A-'] = round(($cours["max_a_moins"] 	+ $cours["max_b_plus"] 	) / 2,2);
$t_moy_cote['B+'] = round(($cours["max_b_plus"] 	+ $cours["max_b"] 	) / 2,2);
$t_moy_cote['B']  = round(($cours["max_b"]		+ $cours["max_b_moins"] ) / 2,2);
$t_moy_cote['B-'] = round(($cours["max_b_moins"]	+ $cours["max_c_plus"]	) / 2,2);
$t_moy_cote['C+'] = round(($cours["max_c_plus"] 	+ $cours["max_c"]	) / 2,2);

if ($cours["cycle_cours"] == 1){
	$t_moy_cote['C']  = round(($cours["max_c"] 		+ $cours["max_c_moins"] ) / 2,2);
	$t_moy_cote['C-'] = round(($cours["max_c_moins"] 	+ $cours["max_d_plus"] 	) / 2,2);
	$t_moy_cote['D+'] = round(($cours["max_d_plus"] 	+ $cours["max_d"] 	) / 2,2);
	$t_moy_cote['D']  = round(($cours["max_d"] 		+ $cours["max_e"] 	) / 2,2);
}
else
	$t_moy_cote['C']  = round(($cours["max_c"] 		+ $cours["max_e"] ) / 2,2);
	
$t_moy_cote['E']  = round(($cours["max_e"]		+ 0	        	) / 2,2);
$t_moy_cote['S']  = 0;
$t_moy_cote['R']  = 0;
$t_moy_cote['I']  = 0;

/**********************************************************************************************
	Récupérer les éléments d'évaluation 
***********************************************************************************************/

$sql = "select no_colonne, titre_colonne, cd_note_cote, ponderation, total_note ".
       "from dre_entete_col_notes ". 
       "where no_session = '" .$session1 . "' ".
       "and sigle_cours = '" .$sigle . "' ".
       "and grp_cours = '" . $groupe . "' ".
       "and significatif = 'O' ".
       "order by no_colonne";
$sigare->executeSql($sql);

//echo $sql;

$nb_eval = 0;
//$total_pond = 0;

while ($sigare->recordSuivant()) 
{
	$t_no_colonne[$nb_eval] = $sigare->Record["no_colonne"];
	$t_titre_colonne[$nb_eval] = $sigare->Record["titre_colonne"];
	$t_cd_note_cote[$nb_eval] = $sigare->Record["cd_note_cote"];
	$t_ponderation[$nb_eval] = $sigare->Record["ponderation"];
	$t_total_note[$nb_eval] = $sigare->Record["total_note"];
	$nb_eval++;
	
	//additionner les pondérations
	//$total_pond = $total_pond + $sigare->Record["ponderation"];
};	

/****************************************************************************************
	Calcul : Cibler les étudiants en difficulté
******************************************************************************************/

foreach($etudiants as $cdperm=>$attribut)
{	
	if ($attribut["resultat_crs"] != "X" && $attribut["resultat_crs"] != "N")
	{
		$total_eval = 0;
		$moyenne = 0;
		$ind_syst = "";
		$total_pond = 0;
		
		for ($i = 0;$i < $nb_eval;$i++)
		{
			$note = 0;
			
			//numéro du travail
			$no_travail = $t_no_colonne[$i];
			
			if ($attribut[$no_travail] != "")
			{
				//récupérer le résultat pour l'évaluation
				if ($t_cd_note_cote[$i] == "C")
					$note = round(($t_moy_cote[$attribut[$no_travail]] / 100) * $t_ponderation[$i],2);
				else
					$note = round(($attribut[$no_travail] / $t_total_note[$i]) * $t_ponderation[$i],2);
			
				//total de la pondération à date selon les notes entré
				$total_pond = $total_pond + $t_ponderation[$i];
			
				//echo $t_no_colonne[$i] . " " . $t_titre_colonne[$i] . " : " . $t_cd_note_cote[$i] . " - " . $note . "/" . $t_ponderation[$i] . "<br>";
				
				//additionner les évaluations
				$total_eval = $total_eval + $note;
			}
		}
		
		if ($nb_eval > 0)
		{
			//calcul de la moyenne sur 100
			
			if ($total_pond != 0)
				$moyenne = round(($total_eval / $total_pond) * 100,2);
			
			$etudiants[$cdperm]["moyenne_a_date"] = $moyenne;
			
			//echo "<br>" . $total_eval . "/" .$total_pond. "<br>" . $moyenne . "<br><br>";
			
			//Vérification des étudiants en difficulté
			if ($moyenne < $cours["seuil"] && $total_pond != 0)
			{
				$flag_diff = true;
				$etudiants[$cdperm]["ind_syst"] = "O";
			}	
		}
		
	}
}

//Modification de la valeur ind_syst de la table dre_en_difficulte
foreach($etudiants as $cdperm=>$attribut)
{
	$ind_syst = "";
	
	//s'il n'est pas à l'abandon ou auditeur
	if ($attribut["resultat_crs"] != "X" && $attribut["resultat_crs"] != "N")
	{	
		//réinitialiser les variables
		$en_diff = '';
		$en_diff_anc = '';
		
		$ind_syst = ($attribut["ind_syst"] == 'O' ? 'O' : 'N');
		$moyenne_a_date = $attribut["moyenne_a_date"];
			
		//s'il y a au moins un étudiant en difficulté créer l'occurence
		if ($flag_diff && !isset($etud_difficult[$cdperm]))
		{	
			if ($responsableR && $ind_syst == 'O')
				$en_diff = 'O';
			
			$sql = "insert into dre_en_difficulte ".
				   "(no_session, sigle_cours, grp_cours, cdperm, no_emp, ind_syst, ind_ens, moyenne_a_date) ".
				   "values ('". $session1 ."', '". $sigle ."', '". $groupe ."', '". $cdperm ."', '". $_SESSION["matricule"] ."', ".
				   "'" . $ind_syst . "', ' ', '" . $moyenne_a_date . "')";

			$sigare->executeSql($sql);
		}
		elseif(isset($etud_difficult[$cdperm]))
		{
			//récupération des variables de la table dre_en_difficulte
			$ind_ens = $etud_difficult[$cdperm]["ind_ens"];
			$ind_syst_anc = $etud_difficult[$cdperm]["ind_syst"];
			
			if ($responsableR)
			{	
				//vérification avec le nouveau calcul si l'étudiant est en difficulté
				if(($ind_syst == "O" && ($ind_ens == " " || $ind_ens == "O")) || ($ind_syst == "N" && $ind_ens == "O"))
				       	$en_diff = 'O';
						
				//vérification avec le vieux calcul si l'étudiant est en difficulté
				if(($ind_syst_anc == "O" && ($ind_ens == " " || $ind_ens == "O")) || ($ind_syst_anc == "N" && $ind_ens == "O"))
				       	$en_diff_anc = 'O';
			}
			
			$sql = "update dre_en_difficulte ". 
			   	"set ind_syst = '" .$ind_syst. "', ";
			
			if ($ind_syst == $ind_ens)
			   	$sql .=	 "ind_ens = ' ', ";
			   	
			$sql .=	 "moyenne_a_date = '" .$moyenne_a_date. "' ".
			  	 "where no_session = '" .$session1. "' ".
			  	 "and sigle_cours = '" .$sigle. "' ".
			  	 "and grp_cours = '" .$groupe. "' ".
			  	 "and cdperm = '" .$cdperm . "' ";
		 	
			$sigare->executeSql($sql);	
		}
		
		//vérification des étudiants qui deviennent en danger ou ne le sont plus pour le popup
		if (($en_diff != $en_diff_anc) && $responsableR)
		{		
			if ($en_diff == 'O')
				$popup_en_diff .= "<tr><td width='50%'><b>". $cdperm ."</b></td><td width='50%'>". $attribut["nom"] .",&nbsp;". $attribut["prenom"] . "</td></tr>";
			else
				$popup_pas_diff .= "<tr><td width='50%'><b>". $cdperm ."</b></td><td width='50%'>". $attribut["nom"] .",&nbsp;". $attribut["prenom"] . "</td></tr>";
		}
	}
}

//Affichage s'il y a lieu du popup
if (($popup_en_diff != "" || $popup_pas_diff != "") && $responsableR)
{
	if ($popup_en_diff != "")
		$popup .= "<br><b>Les étudiants suivants sont MAINTENANT en difficulté:</b><br><br><table align='center' width='100%'>" . $popup_en_diff . "</table>";
	if ($popup_pas_diff != "")
		$popup .= "<br><b>Les étudiants suivants NE SONT PLUS en difficulté:</b><br><br><table align='center' width='100%'>" . $popup_pas_diff . "</table>";
	
	$popup .= "<br><br><center><input type='button' value='Fermer' onclick='window.close();'></center>"; 
	
	?>
	<script language='javascript'>
	
	var newWindow = window.open("","","scrollbars=yes,height=250,width=400,top=200,left=300")
	
	if (newWindow != null){
	
		var contenu;
		
		contenu = "<html>"
		contenu += "<head><title>Étudiants en difficulté</title></head>"
		contenu += "<body BGCOLOR='#FDFBDE'>"
		contenu += "<?echo $popup;?>"
		contenu += "</body>"
		contenu += "</html>"
	}
	
	newWindow.document.write(contenu)
		
	</script>
	<?
}

?>