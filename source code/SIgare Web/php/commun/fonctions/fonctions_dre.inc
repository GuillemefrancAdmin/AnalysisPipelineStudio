<?
/***********************************************************************************************************************

  Modification:

	27 avril 2010			M.B. Problème lié au croisement avec epurins_cp (not exists... )	
  12 déc  2006 M.B. Ajout de l'adresse de courrier électronique de l'étudiant à l'uqac  (demande de Claudio Zoccastello)
  
***********************************************************************************************************************/



// **************************************************************************
// *		Retourne la liste des etudiants en difficulté		*
// **************************************************************************
function req_etud_diff($session, $sigle, $groupe)
{
	global $sigare;

    $sql = "select i.cdperm, i.ind_syst, i.ind_ens,i.moyenne_a_date ".
    	   "from dre_en_difficulte i ".
		   "where i.no_session = '$session' and i.sigle_cours = '$sigle' and i.grp_cours = '$groupe' ";
	

    $sigare->executeSql($sql);
    while ($sigare->recordSuivant())
    {
		$cdperm = $sigare->Record["cdperm"];
		$etud_diff[$cdperm]["ind_syst"] = $sigare->Record["ind_syst"];
		$etud_diff[$cdperm]["ind_ens"] = $sigare->Record["ind_ens"];
		$etud_diff[$cdperm]["moyenne_a_date"] = $sigare->Record["moyenne_a_date"];
    }

	return $etud_diff;
}

// **************************************************************************
// *		Retourne la liste des etudiants exclus pour fin de calcul		*
// **************************************************************************
function req_etud_exclus($session, $sigle, $groupe)
{
	global $sigare;

    $sql = "select i.cdperm, i.cd_exclure_moy ".
    	   "from dre_info_etud i ".
		   "where i.no_session = '$session' and i.sigle_cours = '$sigle' and i.grp_cours = '$groupe' ";

    $sigare->executeSql($sql);
    while ($sigare->recordSuivant())
    {
		$cdperm = $sigare->Record["cdperm"];
		$etud_exclus[$cdperm] = $sigare->Record["cd_exclure_moy"];
    }

	return $etud_exclus;
}


// ************************************************************************************
// *		Retourne les informations personnelles des étudiants dans la liste		  *
// ************************************************************************************
function req_info_etud($etudiants)
{
	global $sigare;

	$cdperm_in = "";
	$ct = 0;

	if(is_array($etudiants))
	{
		foreach($etudiants as $cdperm=>$valeur)
		{
			if($ct != (count($etudiants)-1))
				$cdperm_in .= "'". $cdperm ."', ";
			else
				$cdperm_in .= "'". $cdperm ."'";
	
			$ct++;
		}
	}
	
	if(trim($cdperm_in) == "")
		$cdperm_in = "''";
	
	$sql = "select * from etudiant where cdperm IN (". $cdperm_in .")";

	$sigare->executeSql($sql);
	while($sigare->recordSuivant())
	{
		$cdperm = $sigare->Record["cdperm"];
		$etudiants[$cdperm]["nom"] = $sigare->Record["nom_etud"];
		$etudiants[$cdperm]["prenom"] = $sigare->Record["prenom_etud"];
        	$etudiants[$cdperm]["tel"] = $sigare->Record["tel_res_etud"];
		$etudiants[$cdperm]["code_secret"] = $sigare->Record["code_secret"];
		$etudiants[$cdperm]["tel_bur"] = $sigare->Record["tel_bur_etud"];
		$etudiants[$cdperm]["tel_bur_ext"] = $sigare->Record["tel_bur_ext_etud"];
		
	}

	$sql = "select cdperm, adresse_cour from adresses_cour_etud where cdperm IN (". $cdperm_in .")";

	$sigare->executeSql($sql);
	while($sigare->recordSuivant())
	{
		$cdperm = $sigare->Record["cdperm"];
		$etudiants[$cdperm]["adresse_cour"] = $sigare->Record["adresse_cour"];
	}
	
	return $etudiants;
}


// **********************************************************************
// *			Retourne tous les étudiants officiels du cours			*
// **********************************************************************
function req_etud($session, $sigle, $groupe, $matricule, $Supervision)
{
	global $sigare,$non_jumel;

	if($Supervision && substr(strtolower($matricule),0,2) != 'g0')
		$sql = "select i.cdperm, i.code_prog, i.resultat_crs, i.faib_francais from est_inscrit i, jumel_etud_ens j ".
			   "where i.no_session = '$session' and i.sigle_cours = '$sigle' and i.grp_cours = '$groupe' ".
		       "and i.sta_ins in ('N','A') and j.no_session = i.no_session and j.sigle_cours = i.sigle_cours ".
			   "and j.grp_cours = i.grp_cours and j.cdperm = i.cdperm and j.no_emp = '$matricule' ";
	else
		$sql = "select * from est_inscrit i ".
			   "where i.no_session = '$session' and i.sigle_cours = '$sigle' and i.grp_cours = '$groupe' ".
		       "and i.sta_ins in ('N','A')";
	
	//si cours non jumelé
	if ($non_jumel)
		$sql = "select * from est_inscrit i ".
	               "where i.no_session = '$session' ".
	               "and i.sigle_cours = '$sigle' and i.grp_cours = '$groupe' ". 
		       "and i.sta_ins in ('N','A') ".
		       "and i.cdperm NOT IN (select j.cdperm from jumel_etud_ens j where ".
		       "i.sigle_cours = j.sigle_cours and i.grp_cours = j.grp_cours ".
		       "and i.no_session = j.no_session) ";
	
	$sql .= " order by cdperm";
	
	$sigare->executeSql($sql);

	while($sigare->recordSuivant())
	{
		$cote = trim($sigare->Record["resultat_crs"]);
		$code_prog = trim($sigare->Record["code_prog"]);
		$cdperm = $sigare->Record["cdperm"];
		$faib_francais = $sigare->Record["faib_francais"];
		$etudiants[$cdperm]["resultat_crs"] = $cote;
		$etudiants[$cdperm]["code_prog"] = $code_prog;
		$etudiants[$cdperm]["faib_francais"] = $faib_francais;
		if ($cote != "")
			$etudiants[$cdperm]["resultat_off"] = true;
		else
			$etudiants[$cdperm]["resultat_off"] = false;
	}

	return $etudiants;
}


// ******************************************************************************************
// * 				Retourne toutes les notes des étudiants de la liste 					*
// ******************************************************************************************
function req_notes_etud($etudiants, $session, $sigle, $groupe, $travail)
{
	global $sigare, $table_ses_ferm_notes;

	// Si travail = -1, ajouter tous les travaux
	if($travail == -1)
	{
		$sql = "select * from ". $table_ses_ferm_notes ." ".
			   "where no_session = '$session' and sigle_cours = '$sigle' and grp_cours = '$groupe' ";
		$sigare->executeSql($sql);
		while($sigare->recordSuivant())
		{
			$cdperm = $sigare->Record["cdperm"];
			$no_travail = trim($sigare->Record["no_colonne"]);
			$note =trim($sigare->Record["note_cote"]);

			if(isset($etudiants[$cdperm]))
				$etudiants[$cdperm][$no_travail] = $note;
		}
	}
	else
	{
		$sql = "select * from ". $table_ses_ferm_notes ." ".
			   "where no_session = '$session' and sigle_cours = '$sigle' and grp_cours = '$groupe' ".
			   "and no_colonne = '$travail' ";
		
		$sigare->executeSql($sql);
		while($sigare->recordSuivant())
		{
			$cdperm = $sigare->Record["cdperm"];
			$no_travail = trim($sigare->Record["no_colonne"]);
			$note =trim($sigare->Record["note_cote"]);

			if(isset($etudiants[$cdperm]))
				$etudiants[$cdperm][$no_travail] = $note;
		}
	}
	return $etudiants;
}


// **************************************************************************************************
// *				Retourne toutes les cotes finales des étudiants de la liste						*
// **************************************************************************************************
function req_cotes_etud($etudiants, $session, $sigle, $groupe)
{
	global $sigare;

   	$sql = "select i.cdperm, i.ind_off, i.resultat_crs, i.faib_francais from entree_resultats i ".
       	   "where i.no_session = '$session' and i.sigle_cours = '$sigle' and i.grp_cours = '$groupe' ".
		   "";

	$sigare->executeSql($sql);
	while($sigare->recordSuivant())
	{
		$cdperm = $sigare->Record["cdperm"];
		$ind_off = $sigare->Record["ind_off"];
		
		if (isset($etudiants[$cdperm]) && $ind_off != 2)
		{
			$cote = trim($sigare->Record["resultat_crs"]);
			$faib_francais = trim($sigare->Record["faib_francais"]);
			if(isset($etudiants[$cdperm]) && $etudiants[$cdperm]["resultat_crs"] != 'X' && $etudiants[$cdperm]["resultat_crs"] != 'N')
			{
				$etudiants[$cdperm]["ind_off"] = $ind_off;
				$etudiants[$cdperm]["resultat_crs"] = $cote;
				$etudiants[$cdperm]["faib_francais"] = $faib_francais;
			}
		}
	}

	return $etudiants;
}


// **************************************************************************************************
// *					Retourne tous les commentaires aux étudiants de la liste					*
// **************************************************************************************************
function req_commentaire_etud($etudiants, $session, $sigle, $groupe)
{
	global $sigare;

	$sql = "select d.cdperm, d.commentaire_personnel ".
		   "from dre_info_etud d ".
		   "where d.no_session = '$session' and d.sigle_cours = '$sigle' and d.grp_cours = '$groupe' ";

	$sigare->executeSql($sql);
	while ($sigare->recordSuivant())
	{
		$cdperm = $sigare->Record["cdperm"];
		if (isset($etudiants[$cdperm]))
			$etudiants[$cdperm]["commentaire"] = $sigare->Record["commentaire_personnel"];
	}

	return $etudiants;
}


// **************************************************************************************************
// *					 Retourne toutes les informations reliées au cours							*
// **************************************************************************************************
function req_info_cours($session, $sigle, $groupe)
{
	global $sigare;
	$sql = "select * from dre_param_actv ".
		   "where no_session = '" .$session . "' ".
		   "and sigle_cours = '" .$sigle . "' ".
		   "and grp_cours = '" . $groupe . "'";

	$sigare->executeSql($sql);
	while ($sigare->recordSuivant())
	{
		$cours["max_a_plus"]  = $sigare->Record["max_a_plus"];
		$cours["max_a"]	     = $sigare->Record["max_a"];
		$cours["max_a_moins"] = $sigare->Record["max_a_moins"];
		$cours["max_b_plus"]  = $sigare->Record["max_b_plus"];
		$cours["max_b"] 	     = $sigare->Record["max_b"];
		$cours["max_b_moins"] = $sigare->Record["max_b_moins"];
		$cours["max_c_plus"]  = $sigare->Record["max_c_plus"];
		$cours["max_c"]       = $sigare->Record["max_c"];
		$cours["max_c_moins"] = $sigare->Record["max_c_moins"];
		$cours["max_d_plus"]  = $sigare->Record["max_d_plus"];
		$cours["max_d"]       = $sigare->Record["max_d"];
		$cours["max_e"]       = $sigare->Record["max_e"];
		$cours["affiche_moyenne"] = $sigare->Record["affiche_moyenne"];
		$cours["affiche_ecart"] = $sigare->Record["affiche_ecart"];
		$cours["affiche_note_pond"] = $sigare->Record["affiche_note_pond"];
		$cours["affiche_rep_cotes"] = $sigare->Record["affiche_rep_cotes"];
		$cours["diffusion_cote"] = $sigare->Record["diffusion_cote"];
		$cours["commentaire_actv"] = $sigare->Record["commentaire_actv"];
		$cours["affiche_notes_non_pond"] = $sigare->Record["affiche_notes_non_pond"];
		$cours["imprime_bordereau"] = $sigare->Record["imprime_bordereau"];
		$cours["affiche_rep_eval"] = $sigare->Record["affiche_rep_eval"];
		$cours["affiche_rep_notes"] = $sigare->Record["affiche_rep_notes"];
		$cours["max_perte_points"] = $sigare->Record["max_perte_points"];
		$cours["affiche_nom"] = $sigare->Record["affiche_nom"];
		$cours["affiche_programme"] = $sigare->Record["affiche_programme"];
		$cours["affiche_abandon"] = $sigare->Record["affiche_abandon"];
		$cours["retrait_calcul"] = $sigare->Record["retrait_calcul"];
		$cours["retrait_graphique"] = $sigare->Record["retrait_graphique"];
		$cours["date_confirmation"] = $sigare->Record["date_confirmation"];
		$cours["date_approbation"] = $sigare->Record["date_approbation"];
		$cours["date_impression"] = $sigare->Record["date_impression"];
		$cours["date_reception"] = $sigare->Record["date_reception"];
		$cours["date_traitement"] = $sigare->Record["date_traitement"];
		$cours["no_emp_approbation"] = $sigare->Record["no_emp_approbation"];
		$cours["no_emp_confirmation"] = $sigare->Record["no_emp_confirmation"];
		$cours["seuil"] = $sigare->Record["seuil"];
	}

	// Selection du titre du cours
	$sql = " select cycle_cours,titre_cours from cours where sigle_cours = '$sigle'";

	$sigare->executeSql($sql);
	$sigare->recordSuivant();

	$cours["nom_cours"] = $sigare->Record["titre_cours"];
	$cours["cycle_cours"] = $sigare->Record["cycle_cours"];

	return $cours;
}


// *************************************************************************************************
// * 					Retourne toutes les informations relatives à un travail					   *
// *************************************************************************************************
function req_info_travaux($session1, $sigle, $groupe, $mat, $supervise, $travaux)
{
	global $sigare;

	// Si travail = -1, ajouter tous les travaux
	if($travaux == -1)
	{
		$sql = "select no_colonne, no_emp, titre_colonne, en_equipe, cd_note_cote, rang_affichage, ponderation, total_note, diffusion, significatif ".
			   "from dre_entete_col_notes ".
		       "where no_session = '" .$session1 . "' ".
    	   	   "and sigle_cours = '" .$sigle . "' ".
	 	   	   "and grp_cours = '" . $groupe . "' ".
    	 	   "order by rang_affichage";
	}
	else
	{
		$sql = "select no_colonne, no_emp, titre_colonne, en_equipe, cd_note_cote, rang_affichage, ponderation, total_note, diffusion ".
			   "from dre_entete_col_notes ".
		       "where no_session = '" .$session1 . "' ".
    	   	   "and sigle_cours = '" .$sigle . "' ".
	 	   	   "and grp_cours = '" . $groupe . "' ".
			   ($supervise ? "and no_emp = '". $mat ."' " : "") .
			   "and no_colonne = '". $travaux ."' ";
	}

	$sigare->executeSql($sql);

	$no_colonne_max = 0;
	while ($sigare->recordSuivant())
	{
		if ($no_colonne_max < $sigare->Record["no_colonne"] && $travaux == -1)
		{
			$no_colonne_max = $sigare->Record["no_colonne"];
			$travail["no_colonne_max"] = $sigare->Record["no_colonne"];
		}

		if(!$supervise || $mat == $sigare->Record["no_emp"])
		{
			$rang_affichage = trim($sigare->Record["rang_affichage"]);

			$travail[$rang_affichage]["no_colonne"] 	= trim($sigare->Record["no_colonne"]);
			$travail[$rang_affichage]["no_emp"] 		= trim($sigare->Record["no_emp"]);
			$travail[$rang_affichage]["titre_colonne"] 	= trim($sigare->Record["titre_colonne"]);
			$travail[$rang_affichage]["en_equipe"] 		= trim($sigare->Record["en_equipe"]);
			$travail[$rang_affichage]["cd_note_cote"] 	= trim($sigare->Record["cd_note_cote"]);
			$travail[$rang_affichage]["ponderation"] 	= trim($sigare->Record["ponderation"]);
			$travail[$rang_affichage]["total_note"] 	= trim($sigare->Record["total_note"]);
			$travail[$rang_affichage]["diffusion"] 		= trim($sigare->Record["diffusion"]);
			$travail[$rang_affichage]["significatif"] 		= trim($sigare->Record["significatif"]);
		}
	}

	return $travail;
}

//afficher les horaires et locaux
function afficherHoraireLocaux($session1, $sigle, $groupe)
{
	global $sigare, $jrsSemaine, $onPublie;
	
	//afficher l'horaire
	echo '<TABLE BORDER="0" WIDTH="60%">';	
	echo "<tr><td colspan='13' align='left' valign='top'><b>Horaire:</b></td></tr>";
	
        //affichage de l'horaire  
        $tableau3=array();
      	$sql = "select date_deb_act,date_fin_act,hre_deb_act,hre_fin_act,no_local,note_hor,
	               jr_deb_act,jr_fin_act,code_hor 
		from hor_activite  
		where sigle_cours = '". $sigle. "' 
		      and no_session = '" . $session1 . "' 
		      and grp_cours = '" . $groupe . "'";
      	$sigare->executeSql($sql);
	while ($sigare->recordSuivant())$tableau3[] = $sigare->Record;
          
	/*	On visite les horaires	*/
	if (count($tableau3) > 0)
	{	
		for ($yy = 0 ; $yy < count($tableau3) ; $yy++) 
		{
			$jour1 = explode(' ', $tableau3[$yy][0]);
			$jour1 = explode('-',$jour1[0]);
			$jour2 = explode(' ', $tableau3[$yy][1]);
			$jour2 = explode('-',$jour2[0]);
                	
                	echo "<TR valign='top'>\n";
                
			if ($tableau3[$yy][8]=='999') 
				echo "<TD  colspan=13 align=\"left\">Horaire &agrave; d&eacute;terminer</TD>";
			elseif ($tableau3[$yy][8] == "SPE" and $session1 <'20071') 
				echo "<TD  colspan=13 align=\"left\">Horaire sp&eacute;cial</TD>";
			else 
			{
				if ($jour1[0]!="0000")
				{
				    ?>
				    <TD  ALIGN="CENTER" WIDTH="5%">du </TD>
				    <TD  WIDTH="8%"><?= $jrsSemaine[$tableau3[$yy][6]]?></TD>
				    <TD  WIDTH="8%"><?= $jour1[2]."/".$jour1[1]."/".$jour1[0]?> </TD>
				    <TD  ALIGN="CENTER" WIDTH="5%">au</TD>
				    <TD WIDTH="8%"><?= $jrsSemaine[$tableau3[$yy][7]]?></TD>
				    <TD WIDTH="8%"><?= $jour2[2]."/".$jour2[1]."/".$jour2[0]?></TD> 
				    <?
				} 
				else 
				{
				    if (trim($tableau3[$yy][6])!= '' and $tableau3[$yy][6] = $tableau3[$yy][7])
				    {
					?><TD>le <?= trim($jrsSemaine[$tableau3[$yy][6]])?></TD><?
				    } 
				    else
				    {
					?><TD>&nbsp;</TD><?
				    };
				}
								
				if (trim($tableau3[$yy][2]) != "" or trim($tableau3[$yy][3]) != "") 
				{
				    ?>
				    <TD  ALIGN="CENTER" WIDTH="8%">de</TD>
				    <TD WIDTH="5%"><?= substr($tableau3[$yy][2],0,2).":".substr($tableau3[$yy][2],2)?></TD>
				    <TD  ALIGN="CENTER" WIDTH="5%">à</TD>
				    <TD WIDTH="5%"><?= substr($tableau3[$yy][3],0,2).":".substr($tableau3[$yy][3],2)?></TD>
				    <?
				} 
				else 
				{
				    ?><TD colspan="4">&nbsp;</TD><?
				}
    
    				echo '<TD WIDTH="10%" ALIGN="RIGHT">Local: </TD>';
				
				if ($onPublie) 
				{ 
    					echo '<TD ALIGN="LEFT" WIDTH="10%" nowrap>';
					
					if ($tableau3[$yy][4] != null) 
					{
						if ($tableau3[$yy][4] == "XXXXXXXXX")
							echo "aucun";
						else
							echo $tableau3[$yy][4];
					} 
					else
						echo " &agrave; venir";
				
					echo "</TD>\n";
				} 
				else 
				{	
					?><TD ALIGN="LEFT" WIDTH="10%"  nowrap>&agrave; venir</TD><?
				};
   			  	
   			  	echo '<TD ALIGN="LEFT" nowrap>';
   			  	
				if (trim($tableau3[$yy][5]) != "")
				{
					$sql = "select desc_note 
						from notes 
						where note_hor = '" . $tableau3[$yy][5] . "'";
					$sigare->executeSql($sql);
					while ($sigare->recordSuivant()) {
						$descNote = $sigare->Record["desc_note"];
					};
					
					echo "(".strtolower($descNote).")"; 
				};

    				echo "</TD>";
    			}
  			
  			echo "</TR>";
		};	/* for $yy...	*/
	} 
	else 
	{	/*	count($tableau3) > 0	*/
		echo "<tr><td colspan='13'>Horaire non disponible</td></tr>";
	};
	
	echo "</TABLE>";              		         
}

?>