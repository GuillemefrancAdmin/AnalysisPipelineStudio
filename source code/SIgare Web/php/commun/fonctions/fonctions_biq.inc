<?
//Menu du haut, Paramètres de la banque | Coix de réponses | Questionnaires | Questions
function getMenuHaut($noBanque, $url_img)
{
	?>
		<div id="menu_haut">
		<a href="biqw009.html?noBanque=<?echo $noBanque; ?>">Paramètres de la banque (<? echo getNomBanque($noBanque); ?>)</a>
		<img src="<?=$url_img;?>separateur.gif" align="center" />
		<a href="biqw032.html">Créer des choix de réponses</a>
		<img src="<?=$url_img;?>separateur.gif" align="center" />
		<a href="biqw001e.html">Questionnaires</a>
		<img src="<?=$url_img;?>separateur.gif" align="center" />
		<a href="biqw001d.html">Questions</a>
		</div>	
	<?
}

function getNomBanque($noBanque)
{
	global $sigare_biq;
	
	$rqt = "SELECT nom_banque FROM BIQ_BANQUE WHERE no_banque = " . $noBanque;
	
	$sigare_biq->executeSql($rqt);
	
	if($sigare_biq->recordSuivant())
		return $sigare_biq->Record["nom_banque"];
	else
		return "";
}

// Sert à trouver le nombre de cours-groupe OFFERTS ou à ÉVALUER pour un module à un trimestre donné
//$ses 		: trimestre (string)
//$option 	: Soit "toutes",  "commandees"  OU "hors_campus"
//$code_module : code du module (string)
//return 		: Tableau
//remark 		: fonctionne seulement avec INGRES
function activites_offertes($ses,$option,$code_module)
{	
	global $sigare, $sigare_biq;
	
	// Partie afin de trouver les activités à offertes pour le module désiré (978003 = Code institution de l'UQAC)
	// Requête dans la BD INGRES

	$sql = "SELECT DISTINCT o.no_session, o.sigle_cours, o.grp_cours, c.titre_cours, o.nb_inscrits,
	                   o.code_lieu, o.no_dept, d.desc_dept, o.code_module, mo.nom_module, l.desc_lieu, o.ind_ratio_s
	   FROM offre_crs_gr o, cours c, est_inscrit e, programme p, departement d, modules mo, lieu l
	   WHERE o.code_module = '".$code_module."'
	     AND o.no_session  = '".$ses."'
	     AND o.sigle_cours = c.sigle_cours
	     AND o.sigle_cours = e.sigle_cours
	     AND o.grp_cours   = e.grp_cours
	     AND o.no_session  = e.no_session
	     AND e.sta_ins in ('A','N')
	     AND o.no_dept = d.no_dept
	     AND e.code_prog = p.code_prog
	     AND o.code_module = mo.code_module
	     AND o.code_lieu = l.code_lieu
	     AND o.code_sta_offre = 'O'";
		 // Ajout cours a ratio - billet 180235
	     //AND o.ind_ratio_s != 'R'";

	if ($option == "hors_campus") //Groupe >= 20 -> étudiants hors-campus	
	{
		$sql .= " AND o.grp_cours >= 20";
		$sql .= " ORDER BY code_module, sigle_cours, grp_cours";
	}
	else
		$sql .= " ORDER BY code_module, sigle_cours, grp_cours";
	$sigare->executeSql($sql);
	$nbactivites=0;
	$tableau_offert   = array();
	while ($sigare->recordSuivant())
	{
		// Tableau de données INGRES
		// Il servira à comparer les données INGRES avec l'autre tableau de données MySQL
		$tableau_offert[$nbactivites][sigle_grp]    = Trim($sigare->Record["sigle_cours"])."-".Trim($sigare->Record["grp_cours"]);
		$tableau_offert[$nbactivites][le_sigle]     = Trim($sigare->Record["sigle_cours"]);
		$tableau_offert[$nbactivites][le_groupe]    = Trim($sigare->Record["grp_cours"]);
		$tableau_offert[$nbactivites][nb_inscrit]   = 0;
		$tableau_offert[$nbactivites][code_lieu]     = Trim($sigare->Record["code_lieu"]);
		$tableau_offert[$nbactivites][desc_lieu]     = str_replace("'","''",Trim($sigare->Record["desc_lieu"]));
		$tableau_offert[$nbactivites][no_dept]     = Trim($sigare->Record["no_dept"]);
		$tableau_offert[$nbactivites][code_module]     = str_replace("'","''",Trim($sigare->Record["code_module"]));
		$tableau_offert[$nbactivites][desc_dept]     = Trim($sigare->Record["desc_dept"]);
		$tableau_offert[$nbactivites][titre_sigle]  = str_replace("'","''",Trim($sigare->Record["titre_cours"]));
		$tableau_offert[$nbactivites][ind_ratio_s]     = Trim($sigare->Record["ind_ratio_s"]);
		$nbactivites++;
	} //while
	
	//Boucle pour récupéré le nombre d'étudiant inscrit
	for ($i=0; $i<count($tableau_offert); $i++)
	{
		$tableau_offert[$i][nb_inscrit] = getNbEtudiantsCoursGroupe($ses, $tableau_offert[$i][le_sigle], $tableau_offert[$i][le_groupe]);
	}

	// Requête dans la BD BIQ (MySQL)
	// Sert à trouver les cours qui on déja eu une commande
	$sql     = "SELECT sigle_cours, grp_cours
			  FROM BIQ_QUESTIONNAIRE_COURS
			  WHERE no_session = '".$ses."'";
	$sigare_biq->executeSql($sql);
	
	$y=0;
	$tableau_biq = array();
	while ($sigare_biq->recordSuivant())	
	{
		//Tableau de données MySQL
		$tableau_biq[$y]  = Trim($sigare_biq->Record["sigle_cours"])."-".Trim($sigare_biq->Record["grp_cours"]);
		$y++;
	}
	
	$nbactivites_afficher = 0;
	$nbactivites = count($tableau_offert);
	for ($i=0; $i < $nbactivites; $i++)
	{
		if ($option != "toutes")
		{    // SEULEMENT pour les évaluations déja commandées
			// Pour vérifier si l'évaluation a déja été commandée
			
			if (in_array($tableau_offert[$i][sigle_grp],$tableau_biq))
			{
				$tableau[$nbactivites_afficher][sigle_grp]    = $tableau_offert[$i][sigle_grp];
				$tableau[$nbactivites_afficher][le_sigle]     = $tableau_offert[$i][le_sigle];
				$tableau[$nbactivites_afficher][le_groupe]    = $tableau_offert[$i][le_groupe];
				$tableau[$nbactivites_afficher][nb_inscrit]   = $tableau_offert[$i][nb_inscrit];
			  $tableau[$nbactivites_afficher][code_lieu]      = $tableau_offert[$i][code_lieu];
			  $tableau[$nbactivites_afficher][desc_lieu]      = $tableau_offert[$i][desc_lieu];
			  $tableau[$nbactivites_afficher][no_dept]        = $tableau_offert[$i][no_dept];
			  $tableau[$nbactivites_afficher][desc_dept]      = $tableau_offert[$i][desc_dept];
			  $tableau[$nbactivites_afficher][code_module]    = $tableau_offert[$i][code_module];
				$tableau[$nbactivites_afficher][titre_sigle]  = $tableau_offert[$i][titre_sigle];
				$tableau[$nbactivites_afficher][ind_ratio_s]  = $tableau_offert[$i][ind_ratio_s];
				$tableau[$nbactivites_afficher][commandees]   = true;
				$nbactivites_afficher++;
			}
		}
		else
		{ // Pour TOUTES les activités
			$tableau[$nbactivites_afficher][sigle_grp]    = $tableau_offert[$i][sigle_grp];
			$tableau[$nbactivites_afficher][le_sigle]     = $tableau_offert[$i][le_sigle];
			$tableau[$nbactivites_afficher][le_groupe]    = $tableau_offert[$i][le_groupe];
			$tableau[$nbactivites_afficher][nb_inscrit]   = $tableau_offert[$i][nb_inscrit];
		  $tableau[$nbactivites_afficher][code_lieu]      = $tableau_offert[$i][code_lieu];
		  $tableau[$nbactivites_afficher][desc_lieu]      = $tableau_offert[$i][desc_lieu];
		  $tableau[$nbactivites_afficher][no_dept]        = $tableau_offert[$i][no_dept];
		  $tableau[$nbactivites_afficher][desc_dept]      = $tableau_offert[$i][desc_dept];
		  $tableau[$nbactivites_afficher][code_module]    = $tableau_offert[$i][code_module];
			$tableau[$nbactivites_afficher][titre_sigle]  = $tableau_offert[$i][titre_sigle];
			$tableau[$nbactivites_afficher][ind_ratio_s]  = $tableau_offert[$i][ind_ratio_s];
			// Pour vérifier si l'évaluation a déja été commandée
			if (in_array($tableau_offert[$i][sigle_grp],$tableau_biq))
				$tableau[$nbactivites_afficher][commandees]   = true;
			else
				$tableau[$nbactivites_afficher][commandees]   = false;
			
			$nbactivites_afficher++;	
		}
	}
	
	return $tableau;
} //activites_offertes

// Sert à trouver les date de début et fin pour la commande d'évaluation d'un cours
function trouver_date_eva($letableau,$ses)
{
	global $sigare_biq;
	
	
	$nb_max = count($letableau);
	for ($e=0; $e < $nb_max; $e++)
	{
		/* Ajout du champ Mesure_incitative  DS0309200901 */
		$sql     = "SELECT dt_deb_acces_actv, dt_fin_acces_actv, mesure_incitative
			  	  FROM BIQ_QUESTIONNAIRE_COURS
			  	  WHERE no_session  = '".$ses."'
			  	    AND sigle_cours = '".$letableau[$e][le_sigle]."'
			  	    AND grp_cours   = '".$letableau[$e][le_groupe]."'";
		$sigare_biq->executeSql($sql);
		if ($sigare_biq->recordSuivant())
		{
			$letableau[$e][dt_debut] = $sigare_biq->Record["dt_deb_acces_actv"];
			$letableau[$e][dt_fin]   = $sigare_biq->Record["dt_fin_acces_actv"];
			$letableau[$e][mesure]   = $sigare_biq->Record["mesure_incitative"];
		}
		else
		{
			$letableau[$e][dt_debut] = "";
			$letableau[$e][dt_fin]   = "";
		}
	}
	return $letableau;
	
} //trouver_date_eva
?>