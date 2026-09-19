<?
//Fonctions nécessaires afin de copier un questionnaire

/* Fonction copierQuestionnaire : envoyer le numéro du questionnaire à copier
 * ainsi que la version puis spécifier si c'est une nouvelle version du questionnaire $noQuestionnaire
 * ou encore si l'on doit créer un nouveau questionnaire.
 * 
 * Retourne le nouveau no_questionnaire (Le même que l'ancien si c'est une copie */


function copierQuestionnaire($noQuestionnaire, $noVersion, $nouvelleVersion)
{
	global $sigare_biq;
	
	$newIDQuestionnaire = -1;
	$versionNewQuestionnaire = -1;
	
	$rqtCopierQuestionnaire = "";
	
	//Si c'est une copie
	if(!$nouvelleVersion)
	{
		$rqtDernierID = "select max(no_questionnaire) AS maxID from BIQ_QUESTIONNAIRE";
		
		$sigare_biq->executeSql($rqtDernierID);

		if($sigare_biq->recordSuivant())
			$newIDQuestionnaire = $sigare_biq->Record["maxID"] + 1;
		else
			return false;
			
		$versionNewQuestionnaire = 1;
		
		$rqtCopierQuestionnaire = "insert into BIQ_QUESTIONNAIRE (no_questionnaire, no_version_questionnaire, no_banque, etat_questionnaire, nom_questionnaire, type_questionnaire, objectifs_questionnaire, courriel_si_passation, courriel_si_destruction, lien_hypertexte, titre_lien_hypertexte, mot_passe_questionnaire, acces_questionnaire, acces_compilation, acces_corrige, acces_corrige_fin, affiche_questionnaire, date_debut_questionnaire, date_fin_questionnaire, identification_usager, temps_total, message_a_afficher, affiche_explication, enregistrer_tests, correction_formative, mois_conservation, bouton_questionnaire, bouton_corrige, bouton_compilation, entete_questionnaire, revoir_examen, nbr_mauvaise_reponse, service_acces, portee_minuterie, type_minuterie, cd_langue, cd_design_flash, acces_personnel, acces_etudiant, acces_employe, acces_etudiant_insc, acces_etudiant_diplome, acces_etudiant_actif) 
		select ".$newIDQuestionnaire.", ".$versionNewQuestionnaire.", no_banque, etat_questionnaire, CONCAT('Copie de ', nom_questionnaire), type_questionnaire, objectifs_questionnaire, courriel_si_passation, courriel_si_destruction, lien_hypertexte, titre_lien_hypertexte, mot_passe_questionnaire, acces_questionnaire, acces_compilation, acces_corrige, acces_corrige_fin, affiche_questionnaire, date_debut_questionnaire, date_fin_questionnaire, identification_usager, temps_total, message_a_afficher, affiche_explication, enregistrer_tests, correction_formative, mois_conservation, bouton_questionnaire, bouton_corrige, bouton_compilation, entete_questionnaire, revoir_examen, nbr_mauvaise_reponse, service_acces, portee_minuterie, type_minuterie, cd_langue, cd_design_flash, acces_personnel, acces_etudiant, acces_employe, acces_etudiant_insc, acces_etudiant_diplome, acces_etudiant_actif from BIQ_QUESTIONNAIRE where no_questionnaire='".$noQuestionnaire."' AND no_version_questionnaire='" . $noVersion . "'";
	}
	else	//Nouvelle version du questionnaire
	{
		$newIDQuestionnaire = $noQuestionnaire;
		$versionNewQuestionnaire = $noVersion + 1;
		
		$rqtCopierQuestionnaire = "insert into BIQ_QUESTIONNAIRE (no_questionnaire, no_version_questionnaire, no_banque, etat_questionnaire, nom_questionnaire, type_questionnaire, objectifs_questionnaire, courriel_si_passation, courriel_si_destruction, lien_hypertexte, titre_lien_hypertexte, mot_passe_questionnaire, acces_questionnaire, acces_compilation, acces_corrige, acces_corrige_fin, affiche_questionnaire, date_debut_questionnaire, date_fin_questionnaire, identification_usager, temps_total, message_a_afficher, affiche_explication, enregistrer_tests, correction_formative, mois_conservation, bouton_questionnaire, bouton_corrige, bouton_compilation, entete_questionnaire, revoir_examen, nbr_mauvaise_reponse, service_acces, portee_minuterie, type_minuterie, cd_langue, cd_design_flash, acces_personnel, acces_etudiant, acces_employe, acces_etudiant_insc, acces_etudiant_diplome, acces_etudiant_actif) select ".$newIDQuestionnaire.", ".$versionNewQuestionnaire.", no_banque, etat_questionnaire, nom_questionnaire, type_questionnaire, objectifs_questionnaire, courriel_si_passation, courriel_si_destruction, lien_hypertexte, titre_lien_hypertexte, mot_passe_questionnaire, acces_questionnaire, acces_compilation, acces_corrige, acces_corrige_fin, affiche_questionnaire, date_debut_questionnaire, date_fin_questionnaire, identification_usager, temps_total, message_a_afficher, affiche_explication, enregistrer_tests, correction_formative, mois_conservation, bouton_questionnaire, bouton_corrige, bouton_compilation, entete_questionnaire, revoir_examen, nbr_mauvaise_reponse, service_acces, portee_minuterie, type_minuterie, cd_langue, cd_design_flash, acces_personnel, acces_etudiant, acces_employe, acces_etudiant_insc, acces_etudiant_diplome, acces_etudiant_actif from BIQ_QUESTIONNAIRE where no_questionnaire='".$noQuestionnaire."' AND no_version_questionnaire='" . $noVersion . "'";
	}
	
	$sigare_biq->executeSql($rqtCopierQuestionnaire);
	
	$rqtCopierCommentaire = "insert into BIQ_CORRIGE_COMMENTAIRE (no_questionnaire, no_version_questionnaire, seuil_minimum, seuil_maximum, commentaire_corrige) select " . $newIDQuestionnaire . ", ".$versionNewQuestionnaire.", seuil_minimum, seuil_maximum, commentaire_corrige FROM BIQ_CORRIGE_COMMENTAIRE WHERE no_questionnaire = " . $noQuestionnaire . " AND no_version_questionnaire = " . $noVersion;
	
	$sigare_biq->executeSql($rqtCopierCommentaire);
	
	$rqtCopierApparence = "insert into BIQ_QUESTIONNAIRE_APPARENCE (no_questionnaire, no_version_questionnaire, couleur_fond_ecran, url_fond_ecran, couleur_texte, couleur_liens, couleur_liens_visites, police_caracteres, affiche_enseignant) select " . $newIDQuestionnaire . ", ".$versionNewQuestionnaire.", couleur_fond_ecran, url_fond_ecran, couleur_texte, couleur_liens, couleur_liens_visites, police_caracteres, affiche_enseignant FROM BIQ_QUESTIONNAIRE_APPARENCE WHERE no_questionnaire = " . $noQuestionnaire . " AND no_version_questionnaire = " . $noVersion;

	$sigare_biq->executeSql($rqtCopierApparence);
	
	$rqtCopierCorrige = "insert into BIQ_QUESTIONNAIRE_CORRIGE (no_questionnaire, no_version_questionnaire, affiche_sommaire, affiche_resultat, affiche_libelle, affiche_reponse_usager, affiche_nbr_pts_question, affiche_bonne_reponse, affiche_explication, affiche_retroaction, affiche_repartition_groupe, affiche_moyenne_groupe, affiche_ecart_groupe) select " . $newIDQuestionnaire . ", ".$versionNewQuestionnaire.", affiche_sommaire, affiche_resultat, affiche_libelle, affiche_reponse_usager, affiche_nbr_pts_question, affiche_bonne_reponse, affiche_explication, affiche_retroaction, affiche_repartition_groupe, affiche_moyenne_groupe, affiche_ecart_groupe FROM BIQ_QUESTIONNAIRE_CORRIGE WHERE no_questionnaire = " . $noQuestionnaire . " AND no_version_questionnaire = " . $noVersion;
	
	$sigare_biq->executeSql($rqtCopierCorrige);
	
	copierSections($noQuestionnaire, $noVersion, $nouvelleVersion, $newIDQuestionnaire, $versionNewQuestionnaire);

	return $newIDQuestionnaire;
}

function copierSections($noQuestionnaire, $noVersion, $nouvelleVersion, $newIDQuestionnaire, $versionNewQuestionnaire)
{
	global $sigare_biq;
	
	$rqtCopierSection = "select no_section, no_version_section, no_ordre_section, etat_section, nom_section, nbr_questions, nbr_pts_question, CONVERT(varchar(MAX),commentaire) as commentaire, affiche_no_question, affiche_en_colonne, affiche_no_section, affiche_nom_section, affiche_points, bordure_grille, largeur_case_grille, couleur_sec_grille, nbr_question_requises, nom_section_rapport, aff_no_section_entete, aff_commentaire_section, texte_commentaire_section FROM BIQ_SECTION A WHERE no_questionnaire = " . $noQuestionnaire . " AND no_version_questionnaire = " . $noVersion . " AND no_version_section IN (SELECT MAX(B.no_version_section) FROM BIQ_SECTION B WHERE A.no_section = B.no_section)";

	$sigare_biq->executeSql($rqtCopierSection);

	$sections = array();
	
	while($sigare_biq->recordSuivant())
		$sections[] = $sigare_biq->Record;
	
	foreach($sections AS $section)
	{
		$newIDSection = -1;
		$newVersionSection = -1;
		
		if($nouvelleVersion)
		{
			$newIDSection = $section["no_section"];
			$newVersionSection = $section["no_version_section"] + 1;
		}
		else
		{
			$rqtDernierID = "select max(no_section) AS maxID from BIQ_SECTION";
	
			$sigare_biq->executeSql($rqtDernierID);

			if($sigare_biq->recordSuivant())
				$newIDSection = $sigare_biq->Record["maxID"] + 1;
			else
				return;
				
			$newVersionSection = 1;
		}
		
		$rqtInsertSection = "INSERT INTO BIQ_SECTION VALUES (" .$newIDSection.", " .$newVersionSection.", " .$newIDQuestionnaire.", " .$versionNewQuestionnaire.", " .$section["no_ordre_section"] ."," . 
								"'" . $section["etat_section"] ."', '" . addslashes($section["nom_section"]) ."', " . $section["nbr_questions"] .", " . $section["nbr_pts_question"] .", '" . addslashes($section["commentaire"]) ."'," . 
								"'" . $section["affiche_no_question"] ."', '" . $section["affiche_en_colonne"] ."', '" . $section["affiche_no_section"] ."', '" . $section["affiche_nom_section"] ."'," . 
								"'" . $section["affiche_points"] ."', " . $section["bordure_grille"] .", '" . $section["largeur_case_grille"] ."', '" . $section["couleur_sec_grille"] ."', " . $section["nbr_question_requises"] ."," . 
								"'" . addslashes($section["nom_section_rapport"]) ."', '" . $section["aff_no_section_entete"] ."', '" . $section["aff_commentaire_section"] . "', '" . addslashes($section["texte_commentaire_section"]) . "')";

		$sigare_biq->executeSql($rqtInsertSection);

		$rqtCopieSectionSaut = "INSERT INTO BIQ_SECTION_QUESTION_SAUT SELECT " . $newIDSection . ", ". $newVersionSection . ", no_question, no_version_question, no_section_saut, no_version_section_saut, no_question_saut, no_version_question_saut FROM BIQ_SECTION_QUESTION_SAUT WHERE no_section = " . $section["no_section"]  . " AND no_version_section = " . $section["no_version_section"];

		$sigare_biq->executeSql($rqtCopieSectionSaut);
		
		$rqtCopieSectionChx = "INSERT INTO BIQ_SECTION_QUESTION_CHX_SAUT SELECT " . $newIDSection . ", ". $newVersionSection . ", no_question, no_version_question, no_choix, no_section_saut, no_version_section_saut, no_question_saut, no_version_question_saut FROM BIQ_SECTION_QUESTION_CHX_SAUT WHERE no_section = " . $section["no_section"] . " AND no_version_section = " . $section["no_version_section"];

		$sigare_biq->executeSql($rqtCopieSectionChx);
		
		$rqtCopieSectionQuestion = "INSERT INTO BIQ_SECTION_QUESTION SELECT " . $newIDSection . ", ". $newVersionSection . ", no_question, no_version_question, nbr_points, no_ordre_question, affiche_no_question, alignement, rang_questionnaire FROM BIQ_SECTION_QUESTION WHERE no_section = " . $section["no_section"] . " AND no_version_section = " . $section["no_version_section"];

		$sigare_biq->executeSql($rqtCopieSectionQuestion);
	}
}
?>