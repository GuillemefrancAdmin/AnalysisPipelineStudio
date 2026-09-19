<?php
include("../config/config.php");
$besoinSigare=1;
$besoinSigareBiq=1;
require_once($fonctions_eva);
require_once($fonctions_sigare);
include($debut_page);

$no_session =  validerDateCompilation();

if($no_session != -1)
{

	compilerInformations($no_session);
	calculMoyenneEnseignants($no_session);
	calculMoyenneDepartementQuestions($no_session);
	calculMoyenneDepartementTotal($no_session);
	calculMoyenneModuleQuestions($no_session);
	calculMoyenneModuleTotal($no_session);
	calculMoyenneProgrammeQuestions($no_session);
	calculMoyenneProgrammeTotal($no_session);
	calculMoyenneUQACQuestions($no_session);
	calculMoyenneUQACTotal($no_session);
	calculRangCentilesEnseignants($no_session);
	calculProfils($no_session);
	
	detruireTablesTemporaires();
}

/*delete FROM EVA.EVA_PROFIL_PROGRAMME where no_session = '20091';
delete FROM EVA.EVA_PROFIL_GROUPE_BASE_ADMIS where no_session = '20091';
delete FROM EVA.EVA_PROFIL_GROUPE where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_UQAC_TOTAL where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_UQAC where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_PROGRAMME_TOTAL where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_PROGRAMME where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_MODULES_TOTAL where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_MODULES where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_DEPT_TOTAL where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_DEPT where no_session = '20091';
delete FROM EVA.EVA_MOYENNE_COURS_ENSEIGNANT where no_session = '20091';*/


//Si la date est valide, on retourne le numéro de la session, sinon on retourne -1
function validerDateCompilation()
{
	global $sigare;
	
	//Ingres demande : mois-jour-année
	$dateDuJour = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*)" ,"\\2-\\1-\\3",ObtenirDateDuJour());

	//Constantes décrivant le nombre de jours décrivant la période d'évaluation JOURS_OUVRABLES_ATTENTE_APRES_SESSION
	//ainsi que le nombre de jours après cette date pendant laquelle le calcul doit se faire
	$JOURS_OUVRABLES_ATTENTE_APRES_SESSION = 0;
	$JOURS_PERIODE_COMPILATION = 60;

	$rqtTrimestre = "SELECT TOP 1 no_session, date_fin_trim FROM sessions WHERE INTERVAL('days', date_deb_trim - date_fin_trim) <> 0 ORDER BY abs(INTERVAL('days', '" . $dateDuJour . "' - date_fin_trim))";
	
	$sigare->executeSql($rqtTrimestre);
	
	$resultats;
	
	if($sigare->recordSuivant())
		$resultats = $sigare->Record;
	else
		return -1;

	$no_session 	= $resultats["no_session"];

	$date_fin_trim 	= eregi_replace("([0-9].*)-([0-9].*)-([0-9].*)" ,"\\3-\\2-\\1",substr($resultats["date_fin_trim"], 0 ,10));
	$date_jour		= ObtenirDateDuJour();

	$dateDebutCompilation 	= calcul_jours_ouvrables($date_fin_trim, $JOURS_OUVRABLES_ATTENTE_APRES_SESSION, "apres");
	$dateFinCompilation 	= calcul_jours_ouvrables($dateDebutCompilation, $JOURS_PERIODE_COMPILATION, "apres");
	
#	echo $dateDebutCompilation;



	
	if(valide_periode($date_jour, $dateDebutCompilation, $dateFinCompilation)){
		return $no_session;}
	else
		return -1;
}

//Vérifie si un ou des enregistrements sont déjà présents pour un no_session
//Retourne TRUE si c'est la première exécution, FALSE si des données sont déjà présentes
function validerPremiereExecution($no_session)
{
	global $sigare_biq;
	
	$rqtResultats = "SELECT moyenne FROM EVA_MOYENNE_UQAC WHERE no_session = '" . $no_session . "'";
	
	$sigare_biq->executeSql($rqtResultats);

	if($sigare_biq->recordSuivant())
		return false;
	else
		return true;
}

//compilerInformations($no_session);
function compilerInformations($no_session)
{
	global $sigare;
	global $sigare_biq;
	
	$rqtExamens = "SELECT bec.no_examen, bec.sigle_cours, bec.grp_cours, be.no_questionnaire, be.no_version_questionnaire, bec.no_emp 
					FROM BIQ_EXAMEN_COURS bec INNER JOIN BIQ_EXAMEN be ON bec.no_examen =  be.no_examen 
					WHERE no_session = '" . $no_session . "' 
					AND etat_examen = 'A'";

	$sigare_biq->executeSql($rqtExamens);
	
	$examens = array();
	
	while($sigare_biq->recordSuivant())
		$examens[] = $sigare_biq->Record;
		
	$rqtCreerTTQuestion = "CREATE TABLE TT_QUESTION_COMPILE (no_session varchar(5), no_questionnaire int(9), no_version_questionnaire int(4), no_question int(9), no_version_question int(4), no_examen int(9), grp_cours varchar(3), sigle_cours varchar(9), no_emp char(6), nbr_points_accordes decimal(5,2), no_dept varchar(1), code_module varchar(4)) COLLATE latin1_general_ci";
	
	$sigare_biq->executeSql($rqtCreerTTQuestion);

	for($i = 0; $i < count($examens); $i++)
	{
		$courant = $examens[$i];
		
		$rqtOffreCours = "SELECT no_dept, code_module 
							FROM offre_crs_gr 
							WHERE sigle_cours = '" . $courant["sigle_cours"] . "' AND 
							grp_cours = '" . $courant["grp_cours"] . "' AND 
							no_session = '" . $no_session . "'";

		$sigare->executeSql($rqtOffreCours);
		
		if($sigare->recordSuivant())
		{
			$courant["code_module"] = $sigare->Record["code_module"];
			$courant["no_dept"] = $sigare->Record["no_dept"];
		}
	
		$examens[$i] = $courant;	
	}
	
	
	for($i = 0; $i < count($examens); $i++)
	{
		$courant = $examens[$i];
		
		if(!empty($courant["code_module"]) && !empty($courant["no_dept"]))
		{
			$rqtRemplirTTQuestion = "INSERT INTO TT_QUESTION_COMPILE 
					(no_session, no_questionnaire, no_version_questionnaire, no_question, no_version_question, no_examen, grp_cours, sigle_cours, no_emp, nbr_points_accordes, no_dept, code_module) 
					SELECT DISTINCT '" . $no_session . "', " . $courant["no_questionnaire"] . ", 
						" . $courant["no_version_questionnaire"] . ", beq.no_question, 
						beq.no_version_question, " . $courant["no_examen"] . ", 
						'" . $courant["grp_cours"] . "', '" . $courant["sigle_cours"] . "', 
						'" . $courant["no_emp"] . "', beq.nbr_points_accordes, '" . 
						$courant["no_dept"] . "', '" . $courant["code_module"] . 
						"' FROM BIQ_EXAMEN be ,BIQ_EXAMEN_QUESTION beq, BIQ_EXAMEN_COURS bec 
						WHERE be.no_examen = beq.no_examen AND 
						bec.no_examen = be.no_examen AND 
						bec.no_session = '" . $no_session . "' AND 
						be.no_questionnaire = " . $courant["no_questionnaire"] . " AND 
						be.no_version_questionnaire = " . $courant["no_version_questionnaire"] . " AND 
						be.no_examen = " . $courant["no_examen"] . " AND 
						bec.grp_cours = '" . $courant["grp_cours"] . "' AND 
						bec.sigle_cours = '" . $courant["sigle_cours"] . "' AND 
						bec.no_emp = '" . $courant["no_emp"] . "'";

			$sigare_biq->executeSql($rqtRemplirTTQuestion);

		}
	}
	
	$rqtCreerTTProgramme = "CREATE table TT_PROGRAMME ( sigle_cours varchar(9), code_prog varchar(4), code_module varchar(4)) COLLATE latin1_general_ci";
	
	$sigare_biq->executeSql($rqtCreerTTProgramme);
#	echo "<br><br>" . $rqtCreerTTProgramme;
	$ttProgrammes = array();
	
	$rqtSigles = "SELECT DISTINCT sigle_cours, grp_cours FROM BIQ_EXAMEN_COURS WHERE no_session = '" . $no_session . "'";
	
	$sigare_biq->executeSql($rqtSigles);
#	echo "<br><br>" . $rqtSigles;
	while($sigare_biq->recordSuivant())
			$sigles[] = $sigare_biq->Record;
	
	foreach($sigles AS $sigle)
	{
		$rqtProgrammes = "SELECT '" . $sigle["sigle_cours"] . "' AS sigle_cours, p.code_prog, p.code_module_p 
					FROM programme p 
					WHERE EXISTS 
					(SELECT * FROM cours_bloc c WHERE 
					c.code_prog = p.code_prog AND 
					c.no_version_prog = p.no_version_prog AND 
					c.no_version = 2 AND 
					c.sigle_cours = '" . $sigle["sigle_cours"] . "') AND 
					p.code_sta_pro = 'A' AND 
					ind_prog_adm = '1' AND 
					p.code_module_p = (SELECT o.code_module FROM offre_crs_gr o 
						WHERE o.no_session = '" . $no_session . "' AND 
						o.sigle_cours = '" . $sigle["sigle_cours"] . "' AND 
						o.grp_cours = '" . $sigle["grp_cours"] . "') 
					GROUP BY p.code_prog, p.code_module_p";

		$sigare->executeSql($rqtProgrammes);
#		echo "<br><br>" . $rqtProgrammes;
		while($sigare->recordSuivant())
			$ttProgrammes[] = $sigare->Record;
	}

	foreach($ttProgrammes AS $programme)
	{
		$rqtInsertProgramme = "INSERT INTO TT_PROGRAMME (sigle_cours, code_prog, code_module) VALUES ('" . $programme["sigle_cours"] . "', '" . $programme["code_prog"] . "', '" . $programme["code_module_p"] . "')";

		$sigare_biq->executeSql($rqtInsertProgramme);
#echo "<br><br>" . $rqtInsertProgramme;
	}
}

//calculMoyenneEnseignants($no_session);
function calculMoyenneEnseignants($no_session)
{
	global $sigare_biq;
	
	$rqtEnseignants = "SELECT DISTINCT no_questionnaire, no_version_questionnaire, sigle_cours, grp_cours, no_emp, no_session, no_dept, code_module FROM BIQ.TT_QUESTION_COMPILE WHERE no_session = '" . $no_session . "'";
	
	$sigare_biq->executeSql($rqtEnseignants);
	echo "<br><br>" . $rqtEnseignants;
	$enseignants = array();
	
	while($sigare_biq->recordSuivant())
		$enseignants[] = $sigare_biq->Record;
			
	foreach($enseignants AS $enseignant)
	{
		$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_COURS_ENSEIGNANT (no_questionnaire, no_version_questionnaire, sigle_cours, groupe_cours, no_employe, no_session, moyenne, no_dept, code_module) SELECT " . $enseignant["no_questionnaire"] . ", " . $enseignant["no_version_questionnaire"] . ", '" . $enseignant["sigle_cours"] . "', '" . $enseignant["grp_cours"] . "', '" . $enseignant["no_emp"] . "', " . $no_session . ", AVG(nbr_points_accordes) AS moyenne_cours, '" . $enseignant["no_dept"] . "', '" . $enseignant["code_module"] . "' FROM BIQ.TT_QUESTION_COMPILE WHERE no_session = '" . $no_session . "' AND nbr_points_accordes > 0 AND no_emp = '" . $enseignant["no_emp"] . "' AND no_questionnaire = " . $enseignant["no_questionnaire"] . " AND no_version_questionnaire = " . $enseignant["no_version_questionnaire"] . " AND sigle_cours = '" . $enseignant["sigle_cours"] . "' AND grp_cours = '" . $enseignant["grp_cours"] . "'";
		$sigare_biq->executeSql($rqtMoy);
	}
}

//calculMoyenneDepartementQuestions($no_session);
function calculMoyenneDepartementQuestions($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_DEPT (no_questionnaire, no_version_questionnaire, no_dept, no_question, no_version_question, no_session, moyenne) SELECT no_questionnaire, no_version_questionnaire, no_dept, no_question, no_version_question, no_session, AVG(nbr_points_accordes) AS moyenne_dept FROM TT_QUESTION_COMPILE WHERE no_session = '" . $no_session . "' AND nbr_points_accordes > 0 GROUP BY no_questionnaire, no_version_questionnaire, no_dept, no_question, no_version_question, no_session";
	
	$sigare_biq->executeSql($rqtMoy);
}

//calculMoyenneDepartementTotal($no_session);
function calculMoyenneDepartementTotal($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_DEPT_TOTAL (no_questionnaire, no_version_questionnaire, no_dept, no_session, moyenne, ecart_type) SELECT no_questionnaire, no_version_questionnaire, no_dept, no_session,  AVG(nbr_points_accordes) AS moyenne_dept, STDEVP(nbr_points_accordes) as ecart_type_dept FROM TT_QUESTION_COMPILE WHERE no_session = '" . $no_session . "' AND nbr_points_accordes > 0 GROUP BY no_questionnaire, no_version_questionnaire, no_dept, no_session";
	
	$sigare_biq->executeSql($rqtMoy);
}

//calculMoyenneModuleQuestions($no_session);
function calculMoyenneModuleQuestions($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_MODULES (no_questionnaire, no_version_questionnaire, code_module, no_question, no_version_question, no_session, moyenne) SELECT q.no_questionnaire, q.no_version_questionnaire, q.code_module, q.no_question, q.no_version_question, q.no_session, AVG(q.nbr_points_accordes) FROM TT_QUESTION_COMPILE q WHERE no_session = '" . $no_session . "' AND nbr_points_accordes > 0 GROUP BY q.no_questionnaire, q.no_version_questionnaire, q.code_module, q.no_question, q.no_version_question, q.no_session";
	
	$sigare_biq->executeSql($rqtMoy);
}

//calculMoyenneModuleTotal($no_session);
function calculMoyenneModuleTotal($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_MODULES_TOTAL (no_questionnaire, no_version_questionnaire, code_module, no_session, moyenne, ecart_type) SELECT q.no_questionnaire, q.no_version_questionnaire, q.code_module, q.no_session, AVG(q.nbr_points_accordes), STDEVP(q.nbr_points_accordes) FROM TT_QUESTION_COMPILE q WHERE no_session = '" . $no_session . "' AND nbr_points_accordes > 0 GROUP BY q.no_questionnaire, q.no_version_questionnaire, q.code_module, q.no_session";
	
	$sigare_biq->executeSql($rqtMoy);
}

//calculMoyenneProgrammeQuestions($no_session);
function calculMoyenneProgrammeQuestions($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_PROGRAMME (no_questionnaire, no_version_questionnaire, code_prog, no_question, no_version_question, no_session, moyenne) SELECT q.no_questionnaire, q.no_version_questionnaire, p.code_prog, q.no_question, q.no_version_question, q.no_session, AVG(q.nbr_points_accordes) FROM TT_QUESTION_COMPILE q, TT_PROGRAMME p WHERE no_session = '" . $no_session . "' AND q.sigle_cours = p.sigle_cours AND q.code_module = p.code_module AND nbr_points_accordes > 0 GROUP BY q.no_questionnaire, q.no_version_questionnaire, p.code_prog, q.no_question, q.no_version_question, q.no_session";
	
	$sigare_biq->executeSql($rqtMoy);
}

//calculMoyenneProgrammeTotal($no_session);
function calculMoyenneProgrammeTotal($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_PROGRAMME_TOTAL (no_questionnaire, no_version_questionnaire, code_prog, no_session, moyenne, ecart_type) SELECT q.no_questionnaire, q.no_version_questionnaire, p.code_prog, q.no_session, AVG(q.nbr_points_accordes), STDEVP(q.nbr_points_accordes) FROM TT_QUESTION_COMPILE q, TT_PROGRAMME p WHERE no_session = '" . $no_session . "' AND q.sigle_cours = p.sigle_cours AND q.code_module = p.code_module AND nbr_points_accordes > 0 GROUP BY q.no_questionnaire, q.no_version_questionnaire, p.code_prog, q.no_session";
	
	$sigare_biq->executeSql($rqtMoy);
}

//calculMoyenneUQACQuestions($no_session);
function calculMoyenneUQACQuestions($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_UQAC (no_questionnaire, no_version_questionnaire, no_question, no_version_question, no_session, moyenne, ecart_type) SELECT q.no_questionnaire, q.no_version_questionnaire, q.no_question, q.no_version_question, q.no_session, AVG(q.nbr_points_accordes), STDEVP(q.nbr_points_accordes) FROM TT_QUESTION_COMPILE q WHERE no_session = '" . $no_session . "' AND q.nbr_points_accordes > 0 GROUP BY q.no_questionnaire, q.no_version_questionnaire, q.no_question, q.no_version_question, q.no_session";
	
	$sigare_biq->executeSql($rqtMoy);
}

//calculMoyenneUQACTotal($no_session);
function calculMoyenneUQACTotal($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "INSERT INTO EVA.EVA_MOYENNE_UQAC_TOTAL (no_questionnaire, no_version_questionnaire, no_session, moyenne, ecart_type) SELECT q.no_questionnaire, q.no_version_questionnaire, q.no_session, AVG(q.nbr_points_accordes), STDEVP(q.nbr_points_accordes) FROM TT_QUESTION_COMPILE q WHERE no_session = '" . $no_session . "' AND q.nbr_points_accordes > 0 GROUP BY q.no_questionnaire, q.no_version_questionnaire, q.no_session";
	
	$sigare_biq->executeSql($rqtMoy);
}

//calculRangCentilesEnseignants($no_session);
function calculRangCentilesEnseignants($no_session)
{
	global $sigare_biq;
	
	$rqtMoy = "SELECT no_questionnaire, no_version_questionnaire, no_session, mce.sigle_cours, groupe_cours, no_employe, moyenne, no_dept, code_module 
	FROM EVA.EVA_MOYENNE_COURS_ENSEIGNANT mce 
	WHERE no_session = '" . $no_session . "'";
	
	$sigare_biq->executeSql($rqtMoy);
	
	$moyennes = array();
	
	while($sigare_biq->recordSuivant())
		$moyennes[] = $sigare_biq->Record;
	
	foreach($moyennes AS $moyenne)
	{
		$rangModule = 1;
		$rangDept 	= 1;
		$rangUniv	= 1;
		
		$rqtRangModule = "SELECT COUNT(*) + 1 AS nombre FROM EVA.EVA_MOYENNE_COURS_ENSEIGNANT mce WHERE mce.moyenne > " . $moyenne["moyenne"] . " AND mce.no_session = '" . $no_session . "' AND mce.code_module = " . $moyenne["code_module"] . " AND mce.no_questionnaire = " . $moyenne["no_questionnaire"] . " AND mce.no_employe Not Like '" . $moyenne["no_employe"] . "' AND mce.no_version_questionnaire = " . $moyenne["no_version_questionnaire"];
		$sigare_biq->executeSql($rqtRangModule);
		if($sigare_biq->recordSuivant())
			$rangModule = $sigare_biq->Record["nombre"];
		
		$rqtRangDept = "SELECT COUNT(*) + 1 AS nombre FROM EVA.EVA_MOYENNE_COURS_ENSEIGNANT mce WHERE mce.moyenne > " . $moyenne["moyenne"] . " AND mce.no_session = '" . $no_session . "' AND mce.no_dept = " . $moyenne["no_dept"] . " AND mce.no_questionnaire = " . $moyenne["no_questionnaire"] . " AND mce.no_employe Not Like '" . $moyenne["no_employe"] . "' AND mce.no_version_questionnaire = " . $moyenne["no_version_questionnaire"];
		$sigare_biq->executeSql($rqtRangDept);
		if($sigare_biq->recordSuivant())
			$rangDept = $sigare_biq->Record["nombre"];
		
		$rqtRangUniv = "SELECT COUNT(*) + 1 AS nombre FROM EVA.EVA_MOYENNE_COURS_ENSEIGNANT mce WHERE mce.moyenne > " . $moyenne["moyenne"] . " AND mce.no_session = '" . $no_session . "' AND mce.no_questionnaire = " . $moyenne["no_questionnaire"] . " AND mce.no_employe Not Like '" . $moyenne["no_employe"] . "' AND mce.no_version_questionnaire = " . $moyenne["no_version_questionnaire"];
		$sigare_biq->executeSql($rqtRangUniv);
		if($sigare_biq->recordSuivant())
			$rangUniv = $sigare_biq->Record["nombre"];
			
		$rqtUpdate = "UPDATE EVA.EVA_MOYENNE_COURS_ENSEIGNANT SET rang_centile_dept = " . $rangDept . ", rang_centile_univ = " . $rangUniv . ", rang_centile_module = " . $rangModule . " WHERE no_questionnaire = " . $moyenne["no_questionnaire"] . " AND no_version_questionnaire = " . $moyenne["no_version_questionnaire"] . " AND no_session = '" . $no_session . "' AND sigle_cours = '" . $moyenne["sigle_cours"] . "' AND groupe_cours = '" . $moyenne["groupe_cours"] . "' AND no_employe = '" . $moyenne["no_employe"] . "'";
		$sigare_biq->executeSql($rqtUpdate);
		
		$rqtProg = "SELECT DISTINCT sigle_cours, code_prog FROM TT_PROGRAMME WHERE sigle_cours = '" . $moyenne["sigle_cours"] . "'";
		$sigare_biq->executeSql($rqtProg);
		$programmes = array();
		
		while($sigare_biq->recordSuivant())
			$programmes[] = $sigare_biq->Record;
		
		foreach($programmes AS $programme)
		{
			$rqtRangProg = "SELECT COUNT(*) + 1 AS nombre FROM EVA.EVA_MOYENNE_COURS_ENSEIGNANT mce, BIQ.TT_PROGRAMME pro WHERE pro.sigle_cours = mce.sigle_cours AND pro.code_prog = " . $programme["code_prog"] . " AND mce.no_session = '" . $no_session . "' AND mce.no_questionnaire = " . $moyenne["no_questionnaire"] . " AND no_version_questionnaire = " . $moyenne["no_version_questionnaire"] . " and mce.moyenne > " . $moyenne["moyenne"];

			$rangProgramme = 1;
			$sigare_biq->executeSql($rqtRangProg);
			if($sigare_biq->recordSuivant())
				$rangProgramme = $sigare_biq->Record["nombre"];
				
			$rqtAjoutRangProg = "INSERT INTO EVA.EVA_RANG_PROGRAMME_COURS (no_questionnaire, no_version_questionnaire, no_session, sigle_cours, groupe_cours, no_employe, code_prog, rang_centile) VALUES (" . $moyenne["no_questionnaire"] . ", " . $moyenne["no_version_questionnaire"] . ", '" . $no_session . "', '" . $moyenne["sigle_cours"] . "', '" . $moyenne["groupe_cours"] . "', '" . $moyenne["no_employe"] . "', '" . $programme["code_prog"] . "', " . $rangProgramme . ")";
			$sigare_biq->executeSql($rqtAjoutRangProg);
		}
	}
}

//calculProfils($no_session);
function calculProfils($no_session)
{
	global $sigare;
	global $sigare_biq;

#  $rqtCreer_Rep_profil= "CREATE TABLE EVA.EVA_REPARTITION_PROFIL 
#                         (cdperm varchar(12), 
#                          sigle_cours varchar(9),
#                          grp_cours varchar(3),
#                          ind_etat_prog char(1), 
#                          code_prog varchar(4), 
#                          code_module varchar(4), 
#                          code_dip_pre varchar(3), 
#                          session_admin varchar(5),
#                          session_est_inscrit varchar(5), 
#                          nom_dip varchar(100), 
#                          nb_cred_reussis decimal(5,2),
#                          code_reg char(1),
#                          ind_hp char(1)) 
#                          COLLATE latin1_general_ci";
#	$sigare_biq->executeSql($rqtCreer_Rep_profil);

	$rqtCreer_Rep_profil_2= "CREATE TABLE EVA.TT_REPARTITION_PROFIL_2 
                         (cdperm varchar(12), 
                          sigle_cours varchar(9),
                          grp_cours varchar(3),
                          ind_etat_prog char(1), 
                          code_prog varchar(4), 
                          code_module varchar(4), 
                          code_dip_pre varchar(3), 
                          session_admin varchar(5),
                          session_est_inscrit varchar(5), 
                          nom_dip varchar(100), 
                          nb_cred_reussis decimal(5,2),
                          code_reg char(1),
                          ind_hp char(1)) 
                          COLLATE latin1_general_ci";
                          
	$sigare_biq->executeSql($rqtCreer_Rep_profil_2);

	$rqtMoyennes = "SELECT DISTINCT no_questionnaire, no_version_questionnaire, no_session,
                         sigle_cours, groupe_cours
	                FROM EVA.EVA_MOYENNE_COURS_ENSEIGNANT 
	                WHERE 
                      no_session = '$no_session'";
	
	$sigare_biq->executeSql($rqtMoyennes);

	$moyennes = array();
	while($sigare_biq->recordSuivant())
		$moyennes[] = $sigare_biq->Record;

	foreach($moyennes AS $moyenne)
	{
		$programmes = array();
	
		$programmes["9999"] = array();
		$programmes["9999"]["co_oblopt_cr"] = 3;

######## Ajout Guy ############

    $rqt_repartition_profil_2="select  distinct e.cdperm,ea.ind_etat_prog,ea.code_prog,
                                   o.code_module,ea.code_dip_pre,
                                   ea.no_session as session_admin,
                                   e.no_session as session_est_inscrit,
                                   dp.nom_dip,ea.nb_cred_reussis,ea.code_reg,
                                   e.ind_hp
                             from offre_crs_gr o,est_inscrit e, est_admis ea,diplome_presente dp
                             where
                              ea.no_session <= '$no_session' and
                              e.code_prog = ea.code_prog and
                              e.cdperm = ea.cdperm and
                              o.sigle_cours = '" . $moyenne["sigle_cours"] . "' and
                              o.grp_cours = '" . $moyenne["groupe_cours"] . "' AND
                              ea.code_dip_pre = dp.code_dip_pre and
                              o.no_session='$no_session' and 
                              o.sigle_cours = e.sigle_cours and
                              o.grp_cours = e.grp_cours and
                              o.no_session = e.no_session and
                              e.sta_ins in ('A','N') and
                              o.code_sta_offre = 'O' and
                              Trim(e.resultat_crs) not in ('X','Y')
                           order by cdperm,code_dip_pre,code_prog,session_admin";
    $sigare->executeSql($rqt_repartition_profil_2);

    while($sigare->recordSuivant())
    {
       $cdperm  = $sigare->Record["cdperm"];
       $sigle_cours = $moyenne["sigle_cours"];
       $grp_cours = $moyenne["groupe_cours"]; 
       $ind_etat_prog = $sigare->Record["ind_etat_prog"]; 
       $code_prog = $sigare->Record["code_prog"]; 
       $code_module = $sigare->Record["code_module"];
       $code_dip_pre = $sigare->Record["code_dip_pre"]; 
       $session_admin = $sigare->Record["session_admin"];
       $session_est_inscrit = $sigare->Record["session_est_inscrit"]; 
       $nom_dip = $sigare->Record["nom_dip"];
       $nom_dip = str_replace("'","''",$nom_dip);
       $nb_cred_reussis = $sigare->Record["nb_cred_reussis"];
       $code_reg = $sigare->Record["code_reg"];
       $ind_hp = $sigare->Record["ind_hp"];

		   $rqt_rempl_repartition_profil_2 = "INSERT INTO EVA.TT_REPARTITION_PROFIL_2 
                                       (cdperm,
                                        sigle_cours,
                                        grp_cours,
                                        ind_etat_prog, 
                                        code_prog, 
                                        code_module, 
                                        code_dip_pre, 
                                        session_admin,
                                        session_est_inscrit, 
                                        nom_dip, 
                                        nb_cred_reussis, 
                                        code_reg,
                                        ind_hp)
                                        VALUE
                                        ('$cdperm',
                                         '$sigle_cours',
                                         '$grp_cours',
                                         '$ind_etat_prog',
                                         '$code_prog',
                                         '$code_module', 
                                         '$code_dip_pre', 
                                         '$session_admin',
                                         '$session_est_inscrit', 
                                         '$nom_dip', 
                                         '$nb_cred_reussis',
                                         '$code_reg',
                                         '$ind_hp')";
			 $sigare_biq->executeSql($rqt_rempl_repartition_profil_2);
  }
                         

		$rqt_epur_profil = "SELECT DISTINCT a.cdperm,a.sigle_cours,a.grp_cours,a.ind_etat_prog,
                                      a.code_prog,a.code_module,a.code_dip_pre,
                                      a.nom_dip,a.nb_cred_reussis,a.session_est_inscrit, 
                                      a.session_admin AS session_admin,a.code_reg,
                                      a.ind_hp
                      FROM EVA.TT_REPARTITION_PROFIL_2 a
                      WHERE 
                         a.sigle_cours = '" . $moyenne["sigle_cours"] . "' AND
                         a.grp_cours = '" . $moyenne["groupe_cours"] . "' AND
                         a.session_est_inscrit = '$no_session' AND
                         a.session_admin IN (SELECT MAX(session_admin) 
                                             FROM EVA.TT_REPARTITION_PROFIL_2
                                             WHERE 
                                                cdperm = a.cdperm AND
                                                sigle_cours = a.sigle_cours AND
                                                grp_cours = a.grp_cours )
                      ORDER BY a.cdperm";

	
		$sigare_biq->executeSql($rqt_epur_profil);
    $i = 1;
    $tbl_rempl_repartition_profil = array();
    while($sigare_biq->recordSuivant())
    {
       $tbl_rempl_repartition_profil[$i]["cdperm"] = $sigare_biq->Record["cdperm"];
       $tbl_rempl_repartition_profil[$i]["sigle_cours"] = $sigare_biq->Record["sigle_cours"];
       $tbl_rempl_repartition_profil[$i]["grp_cours"] = $sigare_biq->Record["grp_cours"];
       $tbl_rempl_repartition_profil[$i]["ind_etat_prog"] = $sigare_biq->Record["ind_etat_prog"];
       $tbl_rempl_repartition_profil[$i]["code_prog"] = $sigare_biq->Record["code_prog"];
       $tbl_rempl_repartition_profil[$i]["code_module"] = $sigare_biq->Record["code_module"];
       $tbl_rempl_repartition_profil[$i]["code_dip_pre"] = $sigare_biq->Record["code_dip_pre"];
       $tbl_rempl_repartition_profil[$i]["session_admin"] = $sigare_biq->Record["session_admin"];
       $tbl_rempl_repartition_profil[$i]["session_est_inscrit"] = $sigare_biq->Record["session_est_inscrit"];
       $tbl_rempl_repartition_profil[$i]["nom_dip"] = $sigare_biq->Record["nom_dip"];
       $tbl_rempl_repartition_profil[$i]["nom_dip"] = str_replace("'","''",$tbl_rempl_repartition_profil[$i]["nom_dip"]);
       $tbl_rempl_repartition_profil[$i]["nb_cred_reussis"] = $sigare_biq->Record["nb_cred_reussis"];
       $tbl_rempl_repartition_profil[$i]["code_reg"] = $sigare_biq->Record["code_reg"];
       $tbl_rempl_repartition_profil[$i]["ind_hp"] = $sigare_biq->Record["ind_hp"];

#echo $tbl_rempl_repartition_profil[$i]["cdperm"] = $sigare_biq->Record["cdperm"] . " " . $tbl_rempl_repartition_profil[$i]["nb_cred_reussis"] . "<br>";
       $i++;
    }

    $nbligne = count($tbl_rempl_repartition_profil);

    if ($nbligne)
    {

      for($i=1; $i <= $nbligne; $i++)
			{
         $cdperm = $tbl_rempl_repartition_profil[$i]["cdperm"];
         $sigle_cours = $tbl_rempl_repartition_profil[$i]["sigle_cours"];
         $grp_cours = $tbl_rempl_repartition_profil[$i]["grp_cours"];
         $ind_etat_prog = $tbl_rempl_repartition_profil[$i]["ind_etat_prog"];
         $code_prog = $tbl_rempl_repartition_profil[$i]["code_prog"];
         $code_module = $tbl_rempl_repartition_profil[$i]["code_module"];
         $code_dip_pre = $tbl_rempl_repartition_profil[$i]["code_dip_pre"];
         $session_admin = $tbl_rempl_repartition_profil[$i]["session_admin"];
         $session_est_inscrit = $tbl_rempl_repartition_profil[$i]["session_est_inscrit"];
         $nom_dip = $tbl_rempl_repartition_profil[$i]["nom_dip"];
         $nb_cred_reussis = $tbl_rempl_repartition_profil[$i]["nb_cred_reussis"];
         $code_reg = $tbl_rempl_repartition_profil[$i]["code_reg"];
         $ind_hp = $tbl_rempl_repartition_profil[$i]["ind_hp"];

		     $rqt_rempl_repartition_profil = "INSERT INTO EVA.EVA_REPARTITION_PROFIL 
                                       (cdperm,
                                        sigle_cours,
                                        grp_cours,
                                        ind_etat_prog, 
                                        code_prog, 
                                        code_module, 
                                        code_dip_pre, 
                                        session_admin,
                                        session_est_inscrit, 
                                        nom_dip, 
                                        nb_cred_reussis,
                                        code_reg,
                                        ind_hp)
                                        VALUE
                                        ('$cdperm',
                                         '$sigle_cours',
                                         '$grp_cours',
                                         '$ind_etat_prog',
                                         '$code_prog',
                                         '$code_module', 
                                         '$code_dip_pre', 
                                         '$session_admin',
                                         '$session_est_inscrit', 
                                         '$nom_dip', 
                                         '$nb_cred_reussis',
                                         '$code_reg',
                                         '$ind_hp')";
			 $sigare_biq->executeSql($rqt_rempl_repartition_profil);
      }
    }
	

		$rqt_TT_REPARTITION_PROFIL = "SELECT DISTINCT cdperm,sigle_cours,grp_cours,
                                  a.ind_etat_prog,code_prog,code_module,code_dip_pre,
                         	        nom_dip,nb_cred_reussis,session_est_inscrit,code_reg,
                                  ind_hp
                    FROM EVA.EVA_REPARTITION_PROFIL
                    WHERE 
						          session_est_inscrit = '" . $no_session . "' AND 
						          sigle_cours = '" . $moyenne["sigle_cours"] . "' AND 
						          grp_cours = '" . $moyenne["groupe_cours"] . "'
                    ORDER BY cdperm";
		
		$sigare_biq->executeSql($rqt_epur_profil);


##########  Fin ajout Guy

// A terminer Guy
	
		$moyenne["nb_etudiants"] = 0;
		$moyenne["nb_etudiants_cours_libre"] = 0;
		$moyenne["nb_etudiants_debutant"] = 0;
		$moyenne["nb_etudiants_intermediaire"] = 0;
		$moyenne["nb_etudiants_experimente"] = 0;
		$moyenne["nb_etudiants_veteran"] = 0;
		$moyenne["nb_etudiants_regime_complet"] = 0;
		$moyenne["nb_etudiants_regime_partiel"] = 0;

		$moyenne["etudiants"] = array();
		
		$moyenne["admissions"] = array(
		    'ADU'	=> 0,
		    'BE'	=> 0,
		    'DE'	=> 0,
		    'DEC'	=> 0,
		    'EAU' => 0,
		    'ED'	=> 0,
		    'EHQ'	=> 0,
		    'ME'	=> 0,
		    'TLR'	=> 0);

		while($sigare_biq->recordSuivant())
			$moyenne["etudiants"][] = $sigare_biq->Record;

		foreach($moyenne["etudiants"] AS $etudiant)
		{

			if(array_key_exists($etudiant["code_prog"], $programmes))
			{
				$etudiant["co_oblopt_cr"] = $programmes[$etudiant["code_prog"]]["co_oblopt_cr"];
				$programmes[$etudiant["code_prog"]]["nb_etudiants"]++;
			}
			else
			{
				$rqtProgramme = "SELECT cb.code_prog, p.no_version_prog, p.no_version_defaut, cb.co_oblopt_cr 
						FROM cours_bloc cb, programme p 
						WHERE cb.code_prog = '" . $etudiant["code_prog"] . "'  AND 
						cb.sigle_cours = '" . $etudiant["sigle_cours"] . "' AND 
						cb.code_prog = p.code_prog AND cb.no_version = 2 AND 
						cb.no_version_prog IN 
							(SELECT MAX(no_version_prog) 
							FROM programme 
							WHERE code_sta_pro = 'A' AND 
							code_prog = '" . $etudiant["code_prog"] . "')";
							
				$sigare->executeSql($rqtProgramme);
				
				if($sigare->recordSuivant())
				{

#echo $sigare->Record["co_oblopt_cr"] . " " . $sigare->Record["no_version_prog"] . " " . $sigare->Record["no_version_defaut"] . "<br>";

					$etudiant["co_oblopt_cr"] = $sigare->Record["co_oblopt_cr"];
					$programmes[$etudiant["code_prog"]] = array();
					$programmes[$etudiant["code_prog"]]["nb_etudiants"] = 1;
					$programmes[$etudiant["code_prog"]]["co_oblopt_cr"] = $sigare->Record["co_oblopt_cr"];
					$programmes[$etudiant["code_prog"]]["no_version_prog"] = $sigare->Record["no_version_prog"];
					$programmes[$etudiant["code_prog"]]["no_version_defaut"] = $sigare->Record["no_version_defaut"];
				}
        else # ajouté par Guy Pour traiter les hors-programmmes et les commandites
        {
          if ($etudiant["ind_hp"] == "H")
          {   #hors-programme
 
				     $rqtProgramme = "select code_prog,no_version_defaut,no_version_prog
                              from programme
                              where 
                                 code_sta_pro = 'A' and
                                 code_prog = '" . $etudiant["code_prog"] . "' and
                                 no_version_prog in (SELECT MAX(no_version_prog) 
                                                     FROM programme 
                                                     WHERE
                                                        code_prog = '" . $etudiant["code_prog"] . "')";

             $sigare->executeSql($rqtProgramme);
             if($sigare->recordSuivant())
             {
					      $etudiant["co_oblopt_cr"] = 0;
					      $programmes[$etudiant["code_prog"]] = array();
					      $programmes[$etudiant["code_prog"]]["nb_etudiants"] = 1;
					      $programmes[$etudiant["code_prog"]]["co_oblopt_cr"] = 0;
					      $programmes[$etudiant["code_prog"]]["no_version_prog"] = $sigare->Record["no_version_prog"];
					      $programmes[$etudiant["code_prog"]]["no_version_defaut"] = $sigare->Record["no_version_defaut"];
             }
          }
          else
          {  # commandite
					   $etudiant["co_oblopt_cr"] = 9;
					   $programmes[$etudiant["code_prog"]] = array();
					   $programmes[$etudiant["code_prog"]]["nb_etudiants"] = 1;
					   $programmes[$etudiant["code_prog"]]["co_oblopt_cr"] = 9;
					   $programmes[$etudiant["code_prog"]]["no_version_prog"] = 1;
					   $programmes[$etudiant["code_prog"]]["no_version_defaut"] = 1;
          }

        }
			}


			$rqtCredits = "SELECT nb_cred_reussis, code_reg, code_dip_pre 
                     FROM EVA.EVA_REPARTITION_PROFIL 
                     WHERE 
                         code_prog = '" . $etudiant["code_prog"] . "' AND 
                         cdperm = '" . $etudiant["cdperm"] . "'";
#echo "$rqtCredits<br>";
			$sigare_biq->executeSql($rqtCredits);
			
			if($sigare_biq->recordSuivant())
			{
				$etudiant["nb_cred_reussis"] 	= $sigare_biq->Record["nb_cred_reussis"];
				$etudiant["code_reg"] 			= $sigare_biq->Record["code_reg"];
				
				$moyenne["admissions"][trim($sigare_biq->Record["code_dip_pre"])]++;
#echo $etudiant["co_oblopt_cr"] . " " . $etudiant["cdperm"] . " " . $etudiant["code_prog"]. " " . $etudiant["code_dip_pre"] . " " . $etudiant["nb_cred_reussis"]."<br>";
			}

			$moyenne["nb_etudiants"]++;
			if($etudiant["co_oblopt_cr"] == 3)
				$moyenne["nb_etudiants_cours_libre"]++;

			switch($etudiant["nb_cred_reussis"])
			{
				case($etudiant["nb_cred_reussis"] <= 29 && $etudiant["nb_cred_reussis"] >= 0):
					$moyenne["nb_etudiants_debutant"]++;
					break;
				case($etudiant["nb_cred_reussis"] <= 59 && $etudiant["nb_cred_reussis"] >= 30):
					$moyenne["nb_etudiants_intermediaire"]++;
					break;
				case($etudiant["nb_cred_reussis"] < 90 && $etudiant["nb_cred_reussis"] >= 60):
					$moyenne["nb_etudiants_experimente"]++;
					break;
				case($etudiant["nb_cred_reussis"] > 90):
					$moyenne["nb_etudiants_veteran"]++;
					break;
			}
			
			if($etudiant["code_reg"] == 1)
				$moyenne["nb_etudiants_regime_complet"]++;
			elseif($etudiant["code_reg"] == 2)
				$moyenne["nb_etudiants_regime_partiel"]++;
			
			
		} #foreach($moyenne["etudiants"] AS $etudiant)

		//On ne veut pas ajouter le programme 9999
		unset($programmes["9999"]);

		$rqtAjoutProfilGroupe = "INSERT INTO EVA.EVA_PROFIL_GROUPE VALUES ('" . $moyenne["sigle_cours"]. "', '" . $moyenne["groupe_cours"]. "', '" . $no_session. "', " . $moyenne["nb_etudiants"]. ", " . $moyenne["nb_etudiants_cours_libre"]. ", " . $moyenne["nb_etudiants_debutant"]. ", " . $moyenne["nb_etudiants_intermediaire"]. ", " . $moyenne["nb_etudiants_experimente"]. ", " . $moyenne["nb_etudiants_veteran"]. ", " . $moyenne["nb_etudiants_regime_complet"]. ", " . $moyenne["nb_etudiants_regime_partiel"]. ")";
		$sigare_biq->executeSql($rqtAjoutProfilGroupe);

		foreach($moyenne["admissions"] AS $code => $valeur)
		{
			$rqtAjoutProfilBaseAdm = "INSERT INTO EVA.EVA_PROFIL_GROUPE_BASE_ADMIS VALUES ('" . $moyenne["sigle_cours"]. "', '" . $moyenne["groupe_cours"]. "', '" . $no_session. "', '" . $code . "', " . $valeur . ")";
			$sigare_biq->executeSql($rqtAjoutProfilBaseAdm);
		}
		
		foreach($programmes AS $code_prog => $programme)
		{
			$rqtAjoutProgilProg = "INSERT INTO EVA.EVA_PROFIL_PROGRAMME VALUES ('" . $moyenne["sigle_cours"]. "', '" . $moyenne["groupe_cours"]. "', '" . $no_session. "', '" . $code_prog . "', '" . $programme["no_version_prog"] . "', '" . $programme["no_version_defaut"] . "', '" . $programme["co_oblopt_cr"] . "', " . $programme["nb_etudiants"] . ")";
			$sigare_biq->executeSql($rqtAjoutProgilProg);
		}
/*	*/

	} # foreach($moyennes AS $moyenne)

} # function calculProfils($no_session)

function detruireTablesTemporaires()
{
	global $sigare_biq;
	
	$rqtDelTTQuestions = "DROP TABLE TT_QUESTION_COMPILE";

	$sigare_biq->executeSql($rqtDelTTQuestions);
	
	$rqtDelTTProgrammes = "DROP TABLE TT_PROGRAMME";
	
	$sigare_biq->executeSql($rqtDelTTProgrammes);

	$rqtDelTTQuestions = "DROP TABLE EVA.TT_REPARTITION_PROFIL_2";
	$sigare_biq->executeSql($rqtDelTTQuestions);
}

include ($ferme_base);
?>