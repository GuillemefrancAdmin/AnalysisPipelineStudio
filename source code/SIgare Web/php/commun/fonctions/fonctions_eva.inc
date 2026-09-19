<?
/***********************************************************************************************************************
	
  Commun
 
  $RCSfile: fonctions_eva.inc,v $
  $Revision: 1.52 $
  $Date: 2010/07/22 15:51:58 $
 
  @author Nicolas Proulx
  @copyright Service des technologies de l'information 2008
                                                                                                                                
  Description: Fonctions pour les évaluation d'enseignement

// MODIFICATION   : IIJJMMAAAAVV :  II = Initiale;  JJ = Jour; MM = Mois; AAAA = Année; VV = Ittération du jour
// 	DS1908200901 : Changer 70 jours ajouter à la date du début du trimestre par 84 jours. (Demande de G. Trembaly)
// 	DS1908200902 : Changer 15 jours ajouter à la date de fin du trimestre par 10 jours. (Demande de G. Trembaly)
//   DS0309200901 : Traiter un nouveau champ, mesure_incitative pour la page evaw000b.html
//   DS0412200901 : Changer une requête pour calculer les Nb_Inscrits sans les abandons
************************************************************************************************************************/	

//importation des librairies
require_once($path_library . "fonctions_date.inc");
require_once($path_library . "fonctions_sigare.inc");

function mssql_escape($data)
	{
		if(is_numeric($data))
			return $data;
		$unpacked = unpack('H*hex', $data);
		return '0x' . $unpacked['hex'];
	}
	
function recup_date_debut_fin_eva($no_session,$sigle_cours,$grp_cours)
{
   global $sigare_biq;

   $rqt = "select dt_deb_acces_actv,dt_fin_acces_actv
           from BIQ_QUESTIONNAIRE_COURS
           where
              no_session = '$no_session' and
              sigle_cours = '$sigle_cours' and
              grp_cours = '$grp_cours'";
	$sigare_biq->executeSql($rqt);

	if($sigare_biq->recordSuivant())
	{
		$date_debut_fin["dt_deb_acces_actv"] = $sigare_biq->Record["dt_deb_acces_actv"];
		$date_debut_fin["dt_fin_acces_actv"] = $sigare_biq->Record["dt_fin_acces_actv"];
  }

  return $date_debut_fin;
}

function recup_numero_questionnaire($no_session,$sigle_cours,$grp_cours)
{
   global $sigare_biq;

   $numero_questi = 0;

   $rqt = "select no_questionnaire
           from BIQ_QUESTIONNAIRE_COURS
           where
              no_session = '$no_session' and
              sigle_cours = '$sigle_cours' and
              grp_cours = '$grp_cours'";
	$sigare_biq->executeSql($rqt);

	if($sigare_biq->recordSuivant())
	{
		$numero_questi = $sigare_biq->Record["no_questionnaire"];
  }

  return $numero_questi;
}

//vérifier l'état de l'évaluation
//$session1 : numéro de trimestre
//$sigle : sigle du groupe
//$groupe : groupe du cours
//$cdperm : code permanent de l'étudiant
//$simul_date : simuler la date actuel pour test (date jj-mm-aaaa)
//return : array qui contient l'information sur l'état de la session

function etat_evaluation($connexion,$session1,$sigle,$groupe,$cdperm,$simul_date = "")
{
	//recuperer les enseignants
	$enseignants = getEnseignantsCours($connexion,$session1,$sigle,$groupe);
# à enlever Guy
#$simul_date = "23-11-2010";
	
	//recuperer le questionnaire
	$info_questionnaire = recup_questionnaire_cours($session1,$sigle,$groupe);
	
	//date actuel
	if($simul_date == "")
		$date_actuel = date("d-m-Y");
	else
		$date_actuel = $simul_date;
	
	//vérifier s'il y a un questionnaire
	if(empty($info_questionnaire))
		return NULL; //pas d'évaluations
	
	//verifier si on est dans la periodes d'évaluation
	if(valide_periode($date_actuel,$info_questionnaire["date_debut_eval"],$info_questionnaire["date_fin_eval"]))
		$etat_evaluation["periode_evaluation"] = true;
	else
		$etat_evaluation["periode_evaluation"] = false;
		
	//verifier si on est dans la periodes du questionnaire
    /*print "debut" . $info_questionnaire["date_debut"]."<br>";
    print "fin" . $info_questionnaire["date_fin"]."<br>";*/
	if(valide_periode($date_actuel,$info_questionnaire["date_debut"],$info_questionnaire["date_fin"]))
		$etat_evaluation["periode_questionnaire"] = true;
	else
		$etat_evaluation["periode_questionnaire"] = false;
	//vérifier si l'évaluation est obligatoire
	$date_trim = recupDatesTrimestre($connexion,$session1);

################################################
#
# Suite aux nouvelle politiques du commité d'évaluation on ne calcul plus le nombre de jour
# avant  la fin du trimestre pour calculer le début et la fin de la mesures incitatives.
# la mesure débute au début de l'évaluation et se termine à la fin de l'évaluation.
#
# Tout les cours on une mesure incitative
#
#   Guy Tremblay              17 août 2010
#
################################################

	$etat_evaluation["date_debut_obligatoire"] = calcul_jours($date_trim["date_fin"],14,"avant"); //14 jours avant
	$etat_evaluation["date_fin_obligatoire"] = calcul_jours_ouvrables($date_trim["date_fin"],10,"apres"); //10 jours apres

  $date_evaluation = recup_date_debut_fin_eva($session1,$sigle,$groupe);
  list($annee,$mois,$jour) = split("-",$date_evaluation["dt_deb_acces_actv"]);
  $etat_evaluation["date_debut_obligatoire"] = $jour . "-" . $mois . "-" . $annee;
  list($annee,$mois,$jour) = split("-",$date_evaluation["dt_fin_acces_actv"]);
  $etat_evaluation["date_fin_obligatoire"] = $jour . "-" . $mois . "-" . $annee;

	if(valide_periode($date_actuel,$etat_evaluation["date_debut_obligatoire"],$etat_evaluation["date_fin_obligatoire"]))
		$etat_evaluation["periode_obligatoire"] = true;
	else
		$etat_evaluation["periode_obligatoire"] = false;
	
	//recuperer les examens
	$examens = recup_examens($cdperm,$info_questionnaire["no_questionnaire"],$info_questionnaire["no_version"],$session1,$sigle,$groupe);

	//verifier les évaluations
	$etat_evaluation["complete"] = true;

	for($x = 0; $x < count($enseignants); $x++)
	{
		$no_emp = $enseignants[$x]["no_emp"];

		//vérifier si l'examen n'est pas complété
		if($examens[$no_emp]["etat_examen"] != "A")
		{
			//modifier indicateur tous les évaluations complete
			$etat_evaluation["complete"] = false;
			
			//examen statut débuté
			if($examens[$no_emp]["no_examen"] != "")
				$examens[$no_emp]["debute"] = true;
		}
		else
		{
			//examen statut complété
			$examens[$no_emp]["complete"] = true;
		}
	}
	
	//garder les résultats

	$etat_evaluation["enseignants"] = $enseignants;
	$etat_evaluation["questionnaire"] = $info_questionnaire;
	$etat_evaluation["examens"] = $examens;
	
	return $etat_evaluation;
}

//recuperer le questionnaire d'un cours
//$session1 : numéro de trimestre
//$sigle : sigle du groupe
//$groupe : groupe du cours
//return : array Information du questionnaire pour un cours
function recup_questionnaire_cours($session1,$sigle,$groupe)
{
	global $sigare_biq;
	
	//Récupérer le numéro de questionnaire
	$sql = "SELECT dt_deb_acces_actv,dt_fin_acces_actv,
	               no_questionnaire,no_version_questionnaire,
	               mesure_incitative
	        FROM BIQ_QUESTIONNAIRE_COURS
	        WHERE no_session='".$session1."' 
	          AND sigle_cours='".$sigle."'
	          AND grp_cours='".$groupe."'";
    
	$sigare_biq->executeSql($sql);
	
	if($sigare_biq->recordSuivant())
	{
		$questionnaire_cours["no_questionnaire"] = $sigare_biq->Record["no_questionnaire"];
		$questionnaire_cours["no_version"] = $sigare_biq->Record["no_version_questionnaire"];
		$questionnaire_cours["date_debut_eval"] = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*)" ,"\\3-\\2-\\1",$sigare_biq->Record["dt_deb_acces_actv"]);
		$questionnaire_cours["date_fin_eval"] = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*)" ,"\\3-\\2-\\1",$sigare_biq->Record["dt_fin_acces_actv"]);
		$questionnaire_cours["mesure_incitative"] = $sigare_biq->Record["mesure_incitative"];
	}	
		
	//recuperer le questionnaire
	$questionnaire = recup_questionnaire($questionnaire_cours["no_questionnaire"],$questionnaire_cours["no_version"]);
	
	//merger les data du questionnaire
	if(!empty($questionnaire_cours) && !empty($questionnaire))
		$questionnaire_cours = array_merge($questionnaire_cours,$questionnaire);
	
	return $questionnaire_cours;
}

//recuperer un questionnaire
//$no_questionnaire : numéro du questionnaire
//$no_version : numéro version du questionnaire
//return : array information sur le questionnaire
function recup_questionnaire($no_questionnaire,$no_version)
{
	global $sigare_biq;
		
	//recuperer le questionnaire
	$sql = "SELECT no_questionnaire,no_version_questionnaire,
		       date_debut_questionnaire,date_fin_questionnaire,
	               bouton_questionnaire,CONVERT(varchar(MAX),objectifs_questionnaire) as objectifs_questionnaire,CONVERT(varchar(MAX),message_a_afficher) as message_a_afficher
	        FROM BIQ_QUESTIONNAIRE
	        WHERE no_questionnaire='".$no_questionnaire."'
	          AND no_version_questionnaire='".$no_version."'
	          AND etat_questionnaire != 'D'";
	$sigare_biq->executeSql($sql);
	
	if($sigare_biq->recordSuivant())
	{
		$questionnaire["date_debut"] = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*)" ,"\\3-\\2-\\1",$sigare_biq->Record["date_debut_questionnaire"]);
		$questionnaire["date_fin"] = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*)" ,"\\3-\\2-\\1",$sigare_biq->Record["date_fin_questionnaire"]);
		$questionnaire["bouton_questionnaire"] = $sigare_biq->Record["bouton_questionnaire"];
		$questionnaire["objectifs_questionnaire"] = $sigare_biq->Record["objectifs_questionnaire"];
		$questionnaire["message_a_afficher"] = stripslashes($sigare_biq->Record["message_a_afficher"]);
	}
	
	return $questionnaire;
}



//recuperer les examens
//$cdperm : code permanent de l'étudiant
//$no_questionnaire : numéro du questionnaire
//$no_version : numéro version du questionnaire
//$session1 : numéro de trimestre
//$sigle : sigle du groupe
//$groupe : groupe du cours
//$no_emp (optionnel) : matricule enseignant 
//return : array Information examens pour un cours
function recup_examens($cdperm,$no_questionnaire,$no_version,$session1,$sigle,$groupe,$no_emp = "")
{
	global $sigare_biq;
	
	//verifier si le questionnaire peut être accédé
	$sql = "SELECT no_examen,etat_examen,no_emp
	        FROM BIQ_EXAMEN
	        WHERE 
	          identification_personne='".$cdperm."'
	          AND no_questionnaire='".$no_questionnaire."'
	          AND no_version_questionnaire='".$no_version."'
	          AND no_session = '".$session1."'
	          AND sigle_cours = '".$sigle."'
	          AND grp_cours = '".$groupe."'
	          ".($no_emp != "" ? "AND no_emp = '".$no_emp."'" : "")."
	          AND etat_examen != 'D'
	          AND masque != 'O'";
	$sigare_biq->executeSql($sql);

  $examens = array();
	while($sigare_biq->recordSuivant())
	{
		$examens[$sigare_biq->Record["no_emp"]]["no_examen"] = $sigare_biq->Record["no_examen"];
		$examens[$sigare_biq->Record["no_emp"]]["etat_examen"] = $sigare_biq->Record["etat_examen"];	
	}	

	return $examens;
}

//Creer un examens
//$ident : code d'identification ex.: code permanent
//$no_questionnaire : numéro du questionnaire
//$no_version : numéro version du questionnaire
//$session1 : numéro de trimestre
//$sigle : sigle du groupe
//$groupe : groupe du cours
//$no_emp (optionnel) : matricule enseignant 
//return : array Information examens pour un cours
function creer_examen($ident,$no_questionnaire,$no_version,$session1,$sigle,$groupe,$no_emp,$nom_enseignant)
{
	global $sigare_biq;

  $adresse_ip = $_SERVER["REMOTE_ADDR"];
  $date_du_jour = date("Y-m-d");

  list($nom_emp,$prenom_emp) = split(",",$nom_enseignant);

	$nom_emp = trim(str_replace("'","''",$nom_emp));
	$prenom_emp = trim(str_replace("'","''",$prenom_emp));

	//Creer examen
	$sql = "INSERT INTO BIQ_EXAMEN 
	               (no_questionnaire,
                  no_version_questionnaire,
                  etat_examen,
                  identification_personne,
                  adresse_ip,
                  ind_type_ident,
                  date_ouverture,
                  no_session,
                  sigle_cours,
                  grp_cours,
                  nom_emp,
                  prenom_emp,
                  no_emp)
	                VALUES 
	               ('$no_questionnaire',
                  '$no_version',
                  'M',
                  '$ident',
                  '$adresse_ip',
                  'P',
                  '$date_du_jour',
                  '$session1',
                  '$sigle',
                  '$groupe',
                  '$nom_emp',
                  '$prenom_emp',
                  '$no_emp')";



	$sigare_biq->executeSql($sql);


	return recup_examens($ident,$no_questionnaire,$no_version,$session1,$sigle,$groupe);
}

//indiquer que l'examen est terminer
//$no_examen : numéro de l'examen
function Terminer_Examen($no_examen)
{

	global $sigare_biq;

  if (trim($no_examen != ""))
	{
	   $sql = "UPDATE BIQ_EXAMEN 
	           SET etat_examen='A',date_fermeture=getdate()
	           WHERE 
                no_examen=".$no_examen;
	   $sigare_biq->executeSql($sql);
  }
}


//récupérer les sections du questionnaire
//$no_questionnaire : numéro du questionnaire
//$no_version : numéro version du questionnaire
//return : array Informations sections d'un questionnaire
function recup_sections($no_questionnaire,$no_version)
{
	global $sigare_biq;


	$sql = "SELECT no_section,no_version_section,
		       nom_section,nbr_questions,
		       CONVERT(varchar(MAX),commentaire) as commentaire, aff_commentaire_section, texte_commentaire_section 
	        FROM BIQ_SECTION
	        WHERE no_questionnaire='".$no_questionnaire."'
	          AND no_version_questionnaire='".$no_version ."'";
	$sigare_biq->executeSql($sql);
	
	while($sigare_biq->recordSuivant())
	{
		$no_section = $sigare_biq->Record["no_section"];
		$sections[$no_section] = $sigare_biq->Record;
	}
	
	return $sections;
}

//recupérer le nombre de questions
//$no_questionnaire : numéro du questionnaire
//$no_version : numéro version du questionnaire
//return : le nombre de questions d'un questionnaire
function recup_nb_questions($no_questionnaire,$no_version)
{
	global $sigare_biq;
	
	$sections = recup_sections($no_questionnaire,$no_version);

	//recuperer le nombre de questions
	$nb_questions = 0;
	foreach($sections as $section)
		$nb_questions += $section["nbr_questions"];
		
	return $nb_questions;
}

//recupérer les questions
//$no_section : numéro de la section
//$no_version : numéro version de la section
//return : array Information sur les questions d'une section
function recup_section_questions($no_section,$no_version)
{
	global $sigare_biq;

	$sql = "SELECT q.no_question, q.no_version_question, q.question, q.type_question,
     		       bc.texte_choix, bc.no_choix, bc.nbr_points_choix
	        FROM BIQ_QUESTION q LEFT JOIN BIQ_CHOIX bc 
	                            ON bc.no_question = q.no_question
	                            AND bc.no_version_question = q.no_version_question,
	             BIQ_SECTION_QUESTION sq
	        WHERE sq.no_question = q.no_question 
	          AND sq.no_version_question = q.no_version_question
	          AND sq.no_section = '$no_section'
	          AND sq.no_version_section = '$no_version'
	          AND q.etat_question != 'D'
	        ORDER BY sq.no_section,sq.no_version_section,
	                 q.no_question,q.no_version_question,
	                 bc.no_ordre_choix ASC";

	$sigare_biq->executeSql($sql);
	

while($sigare_biq->recordSuivant())
	{
		//questions
		if($no_question_prec != $sigare_biq->Record["no_question"])
		{
			$no_question = $sigare_biq->Record["no_question"];
			$questions[$no_question]["no_question"] = $sigare_biq->Record["no_question"];
			$questions[$no_question]["no_version"] = $sigare_biq->Record["no_version_question"];
		     	$questions[$no_question]["type_question"] = $sigare_biq->Record["type_question"];
		     	$questions[$no_question]["question"] = $sigare_biq->Record["question"];
		}
		
		//choix reponse
		if($sigare_biq->Record["type_question"] == "C")
		{
			$no_choix = $sigare_biq->Record["no_choix"];
			$questions[$no_question]["choix"][$no_choix]["no_choix"] = $sigare_biq->Record["no_choix"];
		     	$questions[$no_question]["choix"][$no_choix]["texte_choix"] = $sigare_biq->Record["texte_choix"];
		     	$questions[$no_question]["choix"][$no_choix]["nbr_points_choix"] = $sigare_biq->Record["nbr_points_choix"];
		}
		
		$no_question_prec = $sigare_biq->Record["no_question"];
	}
	
	return $questions;
}

//récupère le nombres de question dans une section
//$no_section : numéro de la section
//$no_version : numéro version de la section
//return : nombre de questions (integer)
function getNbQuestionsSection($no_section, $no_version_section)
{
	global $sigare_biq;
	
	$rqt = "SELECT COUNT(no_question) AS nb_questions 
	        FROM BIQ_SECTION_QUESTION bsq1 
	        WHERE no_section = " . $no_section . " 
	        AND no_version_section = " . $no_version_section . " 
	        AND no_version_question IN (SELECT MAX(bsq2.no_version_question)
	                                    FROM BIQ_SECTION_QUESTION bsq2 
	                                    WHERE bsq2.no_version_question = bsq1.no_version_question)";

	$sigare_biq->executeSql($rqt);
	
	if($sigare_biq->recordSuivant())
		return $sigare_biq->Record["nb_questions"];
	else
		return 0;
}

//récupérer les réponses
//$no_examen : numéro de l'examen
//return : array Réponses d'un examens
function recup_reponses_examen($no_examen)
{	
	global $sigare_biq;
	
	$sql = "SELECT no_question,CONVERT(varchar(MAX),reponse_question) as reponse_question
	        FROM BIQ_EXAMEN_QUESTION
	        WHERE no_examen=".$no_examen;
	$sigare_biq->executeSql($sql);
	
  $reponses = array();
	while($sigare_biq->recordSuivant())
	{
		$no_question = $sigare_biq->Record["no_question"];
		$reponses[$no_question] = stripslashes($sigare_biq->Record["reponse_question"]);
	}
	
	return $reponses;
}

//enregistrer une réponse
//$no_examen : numéro de l'examen
//$no_question: numéro de la question
//$no_version_question : numéro de version de la question
//$reponse : la reponse à la question
//$no_section : numéro de la section affiché à l'écran
//$no_question_aff : numéro de la question affiché à l'écran
//$nb_points : nombre de point que vaut la réponse
//$temps_reponse : nombre de temps en seconde pour la réponse
function enregistrer_reponse_examen($no_examen,$no_question,$no_version_question,$reponse,$no_section_aff,
                                    $no_question_aff,$nb_points,$temps_reponse)
{
	global $sigare_biq;
	
	//préparer les données pour la BD

	$reponse = mssql_escape(trim($reponse));

	//effacer l'ancienne réponse
	$sql = "DELETE 
	        FROM BIQ_EXAMEN_QUESTION
	        WHERE no_examen=".$no_examen."
	          AND no_question=".$no_question."
	          AND no_version_question=".$no_version_question;
	$sigare_biq->executeSql($sql);

	//enregistrer la nouvelle réponse
	if($reponse != "")
	{
		$sql = "INSERT INTO BIQ_EXAMEN_QUESTION
			       (no_examen,no_question,no_version_question,reponse_question,no_section_affiche,no_question_affiche,
			        nbr_points_accordes,temps_reponse_sec)
			VALUES
			       (".$no_examen.",".$no_question.",".$no_version_question.",".$reponse.",".$no_section_aff.",".$no_question_aff.",
			        '".$nb_points."','".$temps_reponse."')";

		$sigare_biq->executeSql($sql);
	}
}

//-Mark modif, retourne le champs commentaire de la table BIQ_EXAMEN_COMMENTAIRE_SECTION
//$no_examen : numéro de l'examen
//$no_section : numéro de la section
//$no_version_section : numéro de version de la section
//return : String commentaire d'une section d'examen
function getExamenCommentaireSection($no_examen, $no_section, $no_version_section)
{
	global $sigare_biq;
	
	$rqtCommentaire = 	"SELECT CONVERT(varchar(MAX),commentaire) as commentaire FROM BIQ_EXAMEN_COMMENTAIRE_SECTION 
						WHERE no_examen = " . $no_examen . " 
						AND no_section = " . $no_section . " 
						AND no_version_section = " . $no_version_section;				
	$sigare_biq->executeSql($rqtCommentaire);
	if($sigare_biq->recordSuivant()){
		return stripslashes($sigare_biq->Record["commentaire"]);
	}
	else
		return "";
}

//-Mark modif, sauvegarde commentaire dans BIQ_EXAMEN_COMMENTAIRE_SECTION
//$no_examen : numéro de l'examen
//$no_section : numéro de la section
//$no_version_section : numéro de version de la section
//$commentaire : commentaire à sauvegarder
function sauvegarderCommentaireSection($no_examen, $no_section, $no_version_section, $commentaire)
{
	global $sigare_biq;
	
	$rqtDelete = "DELETE 
	        FROM BIQ_EXAMEN_COMMENTAIRE_SECTION
	        WHERE no_examen = " . $no_examen . "
	          AND no_section = " . $no_section . "
	          AND no_version_section = " . $no_version_section;
	$sigare_biq->executeSql($rqtDelete);
	
	$commentaire = mssql_escape(stripslashes($commentaire));
	if(!empty($commentaire))
	{
		$rqtAjout = "INSERT INTO BIQ_EXAMEN_COMMENTAIRE_SECTION
			       (no_examen, no_section, no_version_section, commentaire) 
			VALUES
			       (".$no_examen.", ".$no_section.", ".$no_version_section.", ".$commentaire.")";

		$sigare_biq->executeSql($rqtAjout);
	}
}
	
// Sert à trouver un questionnaire selon sigle de cours, si pas là, 
//	on l'insère avec le questionnaire 1 -> Cours Magistraux
//$lesigle : sigle cours
//return : Nombre correspondant au type_eval_actv correspondant au sigle_cours
function trouver_ajouter_type_questionnaire($lesigle)
{
	global $sigare_biq;
	
	$sql = "SELECT type_eval_actv
		   FROM   BIQ_TB_SIGLE_TYPE_ACTV
		   WHERE  sigle_cours = '".$lesigle."'";
	$sigare_biq->executeSql($sql);
	
	if ($sigare_biq->recordSuivant())
	{
		$le_questionnaire = $sigare_biq->Record["type_eval_actv"];
		return $le_questionnaire;
	}
	else 
	{    // Innexistant, alors on l'insère dans la table et on force son type à 1 équivalent à COURS MAGISTRAUX
		$sql = "INSERT INTO BIQ_TB_SIGLE_TYPE_ACTV(sigle_cours, type_eval_actv)
			   VALUES('".$lesigle."','1')";
		$sigare_biq->executeSql($sql);
		$le_questionnaire = "1";
		return $le_questionnaire;
	}

} //trouver_ajouter_type_questionnaire


// Sert à trouver un no questionnaire selon le type_eval_actv
//$num_actv : Numéro type_eval_actv
//$ses : Numéro de la session
//return : Retourne le numéro du questionnaire correspondant
function trouver_no_questionnaire($num_actv, $ses)
{
	global $sigare_biq;

	$sql = "Select no_questionnaire 
	        FROM BIQ_TB_PARAM_QUEST
		   WHERE anses_questionnaire <= '".$ses."'
		     AND type_eval_actv = '".$num_actv."'
		   ORDER by anses_questionnaire DESC";
	$sigare_biq->executeSql($sql);
	if ($sigare_biq->recordSuivant())		
		$no_questionnaire = $sigare_biq->Record["no_questionnaire"];
	
	return $no_questionnaire;
}

// Sert à renvoyer le dernier numéro de version du questionnaire
//$no_questionnaire : Numéro du questionnaire duquel on veut la version
//return : Retourne le dernier numéro de version du questionnaire 
function trouver_no_version($no_questionnaire)
{
	global $sigare_biq;
	
	$sql = "Select MAX(no_version_questionnaire) as laversion FROM BIQ_QUESTIONNAIRE
		   WHERE no_questionnaire = '".$no_questionnaire."'";
	$sigare_biq->executeSql($sql);
	if ($sigare_biq->recordSuivant())		
		$no_version = $sigare_biq->Record["laversion"];
	
	return $no_version;
}

// Sert à trouver toute la liste de type de questionnaire
//return : Retourne les enregistrements de la table EVA_TV_PARAMETRES (Array)
function liste_questionnaire()
{
	global $sigare_biq;
	
	$sql = "SELECT distinct type_eval_actv as numero, titre_type as titre
		      FROM BIQ_TB_PARAMETRES";
	$sigare_biq->executeSql($sql);
	$j=0;
	while ($sigare_biq->recordSuivant())
	{
		$questionnaire[$j][numero] = $sigare_biq->Record["numero"];
		$questionnaire[$j][titre]  = $sigare_biq->Record["titre"];
		$j++;
	}
	return $questionnaire;
} //liste_questionnaire



// Fait la mise-à-jour du numéro d'activité relié au sigle de cours
//$sigle : Sigle du cours
//$no_actv : Le nouveau type_eval_actv désiré
function maj_sigle_actv($sigle, $no_actv)
{
	global $sigare_biq;
	
	// faire un update dans la table BIQ_TB_SIGLE_TYPE_ACTV
	$sql = "UPDATE BIQ_TB_SIGLE_TYPE_ACTV
		   SET type_eval_actv = '".$no_actv."'
		   WHERE sigle_cours  = '".$sigle."'";
	$sigare_biq->executeSql($sql);
	
	return;
}

// Sert à calculer le nombre d'occurence du sigle de cours à la session dans la table BIQ_EXAMEN_COURS
//$lasession : Numéro de la session
//$lesigle : Sigle du cours pour lequel on veut compter le nombre d'activités
//$legroupe : Groupe du cours
//return : Retourne le nombre d'examens complétés pour un cours groupe
function trouver_nb_occurence_actv($lasession, $lesigle,$legroupe)
{
	global $sigare_biq;
	
	$sql = "SELECT count(BIQ_EXAMEN_COURS.no_examen) as nb_actv
		   FROM BIQ_EXAMEN_COURS, BIQ_EXAMEN
		   WHERE BIQ_EXAMEN_COURS.no_examen = BIQ_EXAMEN.no_examen
		     AND BIQ_EXAMEN.etat_examen = 'A'
		     AND BIQ_EXAMEN_COURS.no_session = '".$lasession."'
		     AND BIQ_EXAMEN_COURS.sigle_cours = '".$lesigle."'
		     AND BIQ_EXAMEN_COURS.grp_cours = '".$legroupe."'";
	$sigare_biq->executeSql($sql);
	if ($sigare_biq->recordSuivant())
		$nb = $sigare_biq->Record["nb_actv"];
	else
		$nb = 0;
		
	return $nb;
} //trouver_nb_occurence_actv

//Sert à récupérer le code permanent des étudiants pour lesquels existent une commande d'examen
//$lasession : Numéro de la session
//$lesigle : Sigle du cours pour lequel on veut compter le nombre d'activités
//$legroupe : Groupe du cours
//$letableau : Tableau que l'on retourne avec les code_perm
//return : Retourne le code_perm des étudiants pour lesquels existe un examen(Array)
function trouver_nb_etudiants_evaluateurs($lasession, $lesigle, $legroupe,$letableau)
{
	global $sigare_biq;	
	
	$ind = count($letableau);
	
	$sql = "SELECT distinct identification_personne
		   FROM BIQ_EXAMEN, BIQ_EXAMEN_COURS
		   WHERE BIQ_EXAMEN.no_examen = BIQ_EXAMEN_COURS.no_examen
		     AND BIQ_EXAMEN_COURS.no_session = '".$lasession."'
		     AND BIQ_EXAMEN_COURS.sigle_cours = '".$lesigle."'
		     AND BIQ_EXAMEN_COURS.grp_cours = '".$legroupe."'";
	$sigare_biq->executeSql($sql);
	while ($sigare_biq->recordSuivant())
	{
		$codeperm = $sigare_biq->Record["identification_personne"];
		if ($ind == 0)
		{
			$letableau[$ind] = $codeperm;
			$ind++;
		}	
		elseif (! in_array($codeperm,$letableau))
		{
			$letableau[$ind] = $codeperm;
			$ind++;
		}//if
	}// while
	
	return $letableau;
}//trouver_nb_etudiants_evaluateurs

//Récupérer le numéro d'examen 
//$ses : Numéro de la session
//$sigle : Sigle du cours 
//$groupe : Groupe du cours
//$no_emp : Numéro de l'employé
//return : Numéro d'examen pour un cours groupe à une session pour un employé
function recup_no_examen($ses, $sigle, $groupe, $no_emp)
{
	global $sigare_biq;
	
	$sql = "SELECT DISTINCT no_examen,no_questionnaire, no_version_questionnaire
		   FROM BIQ_EXAMEN
		   WHERE no_session = '".$ses."'
		   	AND sigle_cours = '".$sigle."' 
		   	AND grp_cours = '".$groupe."'
		   	AND no_emp = '".$no_emp."'";
	$sigare_biq->executeSql($sql);

	if ($sigare_biq->recordSuivant())
  {
		$tab_infos["no_examen"] = $sigare_biq->Record["no_examen"];
		$tab_infos["questionnaire"] = $sigare_biq->Record["no_questionnaire"];
		$tab_infos["version"]       = $sigare_biq->Record["no_version_questionnaire"];
	}

	return $tab_infos;
} //recup_no_examen

// Récupérer le no_questionnaire ainsi que le no_version
//$no_exam : Numéro de l'examen
//return : Array contenant questionnaire et version
function recup_questionnaire_et_version($no_exam)
{
	global $sigare_biq;
		
	$sql = "SELECT DISTINCT no_questionnaire, no_version_questionnaire
		   FROM BIQ_EXAMEN
		   WHERE no_examen = '".$no_exam."'";
	$sigare_biq->executeSql($sql);
	if ($sigare_biq->recordSuivant())
	{
		$tab_infos[questionnaire] = $sigare_biq->Record["no_questionnaire"];
		$tab_infos[version]       = $sigare_biq->Record["no_version_questionnaire"];
	}
		
	return $tab_infos;
} //recup_questionnaire_et_version

//Récupérer les commentaires post-evaluation
//$ses : Numéro de la session
//$sigle : Sigle du cours 
//$groupe : Groupe du cours
//$no_emp : Numéro de l'employé
//return : Retourne un array de array contenant les commentaires et éméteurs
function recup_commentaire($ses, $sigle, $groupe, $no_emp)
{
	global $sigare_biq;
	
	$sql	= "SELECT CONVERT(varchar(MAX),commentaire) as commentaire, nom_usager_emetteur
		   FROM BIQ_ENS_COMMENTAIRE
		   WHERE no_session = '".$ses."'
		     AND sigle_cours = '".$sigle."'
		     AND groupe_cours = '".$groupe."'
		     AND no_employe = '".$no_emp."'";
	$sigare_biq->executeSql($sql);
	$i=0;
	while ($sigare_biq->recordSuivant())
	{
		$commentaire[$i][commentaire] = stripslashes($sigare_biq->Record["commentaire"]);
		$commentaire[$i][emetteur] = $sigare_biq->Record["nom_usager_emetteur"];
		$i++;
	}
	
	return $commentaire;
	
} //recup_commentaire

//Ajout d'un timestamp lorsqu'un étudiant accède à l'évaluation
//$no_examen : Numéro de l'examen
function ajoutHistoExamen($no_examen)
{
	global $sigare_biq;
	
	$rqt = "INSERT INTO BIQ_HISTO_EXAMEN (no_examen, dt_examen) VALUES (" . $no_examen . ", CURDATE())";
	$sigare_biq->executeSql($rqt);
}


function Chercher_infos_prof_cours_eva($code_usager)
{
	global $sigare_biq, $sigare;
	
	// Date du jour en julienne
	$date_jour = mettre_date_en_julienne(ObtenirDateDuJour());
	
	$i=0;
	// J'ai besoin de savoir comment de cours il existe par trimestre (pour les valeurs des <td rowspan> )

     // Sert à trouver les infos des cours évalués
  $sql = "SELECT DISTINCT a.no_session,a.sigle_cours,a.grp_cours,b.titre_cours AS titre_crs,
                b.dt_fin_acces_actv AS datefin,b.nb_inscrits,b.code_module,c.date_acces_rapport,
                (SELECT  COUNT(identification_personne)
                 FROM BIQ_EXAMEN
                 WHERE
                    no_emp = a.no_emp AND
                    no_session = a.no_session AND
                    sigle_cours = a.sigle_cours AND
                    grp_cours = a.grp_cours AND
                    etat_examen = 'A') AS nb_repondant,
                (SELECT COUNT(DISTINCT CONCAT(sigle_cours,grp_cours))
                 FROM BIQ_EXAMEN
                 WHERE
                    no_emp = a.no_emp AND
                    no_session = a.no_session
                  GROUP BY no_session) AS nb
          FROM BIQ_EXAMEN a,BIQ_QUESTIONNAIRE_COURS b,BIQ_SESSIONS c
          WHERE
            a.no_emp = '$code_usager' AND
            a.sigle_cours = b.sigle_cours AND
            a.grp_cours = b.grp_cours AND
            a.no_session = b.no_session AND
            a.no_session = c.no_session order by a.no_session";

	$sigare_biq->executeSql($sql);
	while ($sigare_biq->recordSuivant())
	{
		$dispo = true;
		// La date ici est en format aaaa-mm-jj.  Donc indice : [0] = aaaa ; [1] = mm ; [2] = jj ;
		$date_traiter = split("-",$sigare_biq->Record["datefin"]);
		if (trim($date_traiter[0]) == '')
		{
			$dispo = false;
		}
		else
		{
			$date_fin_eva =  mettre_date_en_julienne($date_traiter[2]."-".$date_traiter[1]."-".$date_traiter[0]);
# Mettre un # pour consulter en test Guy
			if ($date_fin_eva >= $date_jour)

				$dispo = false;

		}

		// Sert à vérifier si la période d'évaluation pour ce cours est terminé, si non, on ne comptabilise pas les données
		if ($dispo)
		{
			$tab_infos[$i][nb]           = $sigare_biq->Record["nb"];
			$tab_infos[$i][ses]          = $sigare_biq->Record["no_session"];
			$tab_infos[$i][sigle_cours]  = trim($sigare_biq->Record["sigle_cours"]);
			$tab_infos[$i][grp_cours]    = trim($sigare_biq->Record["grp_cours"]);
			$tab_infos[$i][sigle_grp]    = trim($sigare_biq->Record["sigle_cours"])."-".trim($sigare_biq->Record["grp_cours"]);
			$tab_infos[$i][date_fin]     = $date_traiter[2]." ".recup_nom_mois($date_traiter[1])." ".$date_traiter[0];
      $tab_infos[$i][titre_crs] =   stripslashes(trim($sigare_biq->Record["titre_crs"]));
      $tab_infos[$i][denominateur] = $sigare_biq->Record["nb_inscrits"];
      $tab_infos[$i][numerateur] = $sigare_biq->Record["nb_repondant"];
      $tab_infos[$i][date_acces_rapport] = $sigare_biq->Record["date_acces_rapport"];
			$tab_infos[$i][disponible]   = true;
			$tab_infos[$i][code_module]    = trim($sigare_biq->Record["code_module"]);

			$i++;
		} // if
	} //while
	
	// Boucle servant à aller chercher des infos supplémentaires
	for ($i=0; $i < count($tab_infos); $i++)
	{		
	     			
		     $tab_infos[$i][transmis]= getCotesFinalesEmises($sigare, $tab_infos[$i][ses], $tab_infos[$i][sigle_cours], $tab_infos[$i][grp_cours]);

			// Vérification des notes transmis pour tous les étudiants du cours
     		if (!$tab_infos[$i][transmis]) //1 = true
     		{ //On affiche pas les résultats si le profs n'a pas transmis tous ses résultats.
     			$tab_infos[$i][disponible] = false;
     			$tab_infos[$i][messages]   = "Cotes finales non transmises";
     		}

     		//Vérifier compilations des résultats pour ce cours à ce trimestre
     		if ($tab_infos[$i][date_acces_rapport] > date("Y-m-d") && $tab_infos[$i][disponible])
     		{
     			$tab_infos[$i][disponible] = false;
		      $date_traiter = split("-",$tab_infos[$i][date_acces_rapport]);
          $date_dispo = $date_traiter[2]." ".recup_nom_mois($date_traiter[1])." ".$date_traiter[0];
     			$tab_infos[$i][messages]   = "Disponibilité des appréciations : " . $date_dispo;
     		}

        if ($tab_infos[$i][disponible])
        {
     			$tab_infos[$i][messages]   = "Rapport d'appréciation disponible";
        }
#######################################################################################
#
#  Suite aux nouvelles politiques du commité d'évaluation 6 août 2010
#
#  Ne transmettre aux enseignants que les rapports dont le nombre d'étudiants ayant
#  répondus est supérieur ou égal à 6.
#
#  Guy tremblay
#
#  Le 7 février 2012. 
#
#  Selon le Décanat des études de premier cycle, Il y a eu erreur d'interprétation sur le
#  nombre de répondants permettant la transmission des rapports d'évaluation aux enseignants.
#  Voir requête C2 #12390 et #12370 Ça ne serait plus 6 au minimum mais tout les rapports doivent
#  être transmis aux enseignants sans exception. 
#  
#  J'ai donc porté la validation du nombre de répondant à < que 1 plutôt que 6.

#######################################################################################

        if ($tab_infos[$i][numerateur] < 1)
        {
          $tab_infos[$i][disponible] = false;
     			$tab_infos[$i][messages]   = "Rapport d'appréciation non disponibe. Le nombre d'étudiants ayant répondu est inférieur à 6";
        }

	}//for
			
	return $tab_infos;
	
} // Chercher_infos_prof_cours_eva

// Vérifier si toutes les statistiques pour le trimestre en cours on été compilées.
//$ses : Numéro de la session
//$sigle : Sigle du cours 
//$groupe : Groupe du cours
//return : Vrai ou faux (boolean)
function verif_result_compiler($ses, $sigle, $groupe)
{
	Global $sigare_biq;
	
	$sql = "SELECT * 
		   FROM EVA.EVA_MOYENNE_UQAC
		   WHERE no_session = '".$ses."'";
	$sigare_biq->executeSql($sql);
	if ($sigare_biq->recordSuivant())
		$value = true;
	else
		$value = false;
	
	return $value;
	
} //verif_result_compiler


//Récupérer la liste des cours groupes pour lesquels une évaluationa  été commandée
//$session : Numéro de la session
//$code_prog : Code du programme
//$no_version_prog : Numéro de version du programme
//return : Array de array contenant sigle_cours, grp_cours, no_questionnaire, no_version_questionnaire
function getCoursGroupesEvalCommandesProgramme($sigare, $session, $code_prog, $no_version_prog, $code_module, $type_eval_actv, $groupes = array())
{
	if(empty($groupes))
		$groupes = getCoursOffertsProgramme($sigare, $session, $code_prog, $no_version_prog, $code_module);

	$ret = array();
	foreach($groupes AS $groupe)
		if(getAEtreEvalueCoursGroupe($session, $type_eval_actv, $groupe["sigle_cours"], $groupe["grp_cours"]))
    {
			$ret[] = $groupe;
		}	
	return $ret;
}


//Vérifier si un cours groupe a été commandé pour l'évaluation
//$session : Numéro de la session
//$type_eval_actv : Numéro du BIQ_TB_PARAM_QUEST correspondant au questionnaire voulu
//$sigle_cours : Sigle du cours 
//$grp_cours : Groupe du cours
//return : Vrai ou faux (boolean)
function getAEtreEvalueCoursGroupe($session, $type_eval_actv, $sigle_cours, $grp_cours)
{
	global $sigare_biq;
	
	$rqtNb = "SELECT bqc.sigle_cours FROM BIQ.BIQ_QUESTIONNAIRE_COURS bqc" .
			" WHERE bqc.no_session = '" . $session . "' AND bqc.sigle_cours = '" . $sigle_cours . "' AND " .
			"bqc.grp_cours = '" . $grp_cours . "' AND bqc.no_questionnaire IN " .
			"(SELECT etp1.no_questionnaire FROM BIQ_TB_PARAM_QUEST etp1 WHERE " .
			"etp1.anses_questionnaire = (SELECT MAX(etp2.anses_questionnaire) " .
			"FROM BIQ_TB_PARAM_QUEST etp2 WHERE etp2.type_eval_actv = '" . $type_eval_actv . "'))";
	
	$sigare_biq->executeSql($rqtNb);
	
	if($sigare_biq->recordSuivant())
		return 1;
	else
		return 0;
}

//Récupérer le nombre de cours pour lesquels une évaluationa été commandée pour un programme
//$session : Numéro de la session
//$code_prog : Code du programme
//$no_version_prog : Numéro de version du programme
//$type_eval_actv : Numéro du BIQ_TB_PARAM_QUEST correspondant au questionnaire voulu
//return : Nombre de cours groupes à être évalués dans le programme
function getNombreEvaluationsProgramme($sigare, $session, $code_prog, $no_version_prog, $code_module, $type_eval_actv, $groupes = array())
{

	return count(getCoursGroupesEvalCommandesProgramme($sigare, $session, $code_prog, 
									$no_version_prog, $code_module, $type_eval_actv, $groupes));
}


//Récupérer le nombre d'étudiants * nombre de profs dans un programme
//$sigare : Connexion vers sigare
//$session : Numéro de la session
//$code_prog : Code du programme
//$no_version_prog : Numéro de version du programme
//$type_eval_actv : Numéro du BIQ_TB_PARAM_QUEST correspondant au questionnaire voulu
//return : Nombre d'étudiants * profs
function getNbEtudiantsProfsEvaluationsProgramme($sigare, $session, $code_prog, $no_version_prog, $code_module, $type_eval_actv, $groupes = array())
{	
	if(empty($groupes))
		$groupes = getCoursOffertsProgramme($sigare, $session, $code_prog, $no_version_prog, $code_module);
	
	$nbEtudiantsProfs = 0;
	$compteur = 0;
	foreach($groupes AS $groupe)
	{
		
		$nbEtud 	= getNbEtudiantsCoursGroupe($session, $groupe["sigle_cours"], $groupe["grp_cours"]);
		$nbProfs 	= count(getEnseignantsCours($sigare,$session,$groupe["sigle_cours"], $groupe["grp_cours"]));
		if($nbEtud > 6)
			$nbEtudiantsProfs += $nbEtud * $nbProfs;
	}
	return $nbEtudiantsProfs;
}

//Récupérer le nombre d'étudiants dans un cours groupe
//$session : Numéro de la session
//$sigle_cours : Sigle du cours 
//$grp_cours : Groupe du cours
//return : Nombre d'étudiants dans le cours groupe à la session session
function getNbEtudiantsCoursGroupe($session, $sigle_cours, $grp_cours)
{
	global $sigare;

	$rqtNbEtudiants = "SELECT count(DISTINCT e.cdperm) as nb_inscrits
				FROM offre_crs_gr o, est_inscrit e
				WHERE o.sigle_cours = '".$sigle_cours."'
				AND o.grp_cours     = '".$grp_cours."'
				AND o.no_session    = '".$session."'
				AND o.sigle_cours = e.sigle_cours
				AND o.grp_cours = e.grp_cours
				AND o.no_session = e.no_session
				AND e.sta_ins in ('A','N')
				AND Trim(e.resultat_crs) not in ('X','Y')
				AND o.code_sta_offre = 'O'
				GROUP BY o.sigle_cours, o.grp_cours";			
	$sigare->executeSql($rqtNbEtudiants);
	
	if($sigare->recordSuivant())
		return $sigare->Record["nb_inscrits"];
	else
		return 0;
}

//Retourne le nom du questionnaire pour la MAX version
//$no_questionnaire : Le numéro du questionnaire
//return : Champs nom_questionnaire (String)
function getNomQuestionnaireDerniereVersion($no_questionnaire)
{
	global $sigare_biq;
	
	$ret = "";
	
	$rqtNom = "SELECT nom_questionnaire FROM BIQ_QUESTIONNAIRE q1 WHERE no_questionnaire = " . $no_questionnaire . " AND etat_questionnaire <> 'D' AND no_version_questionnaire "
            . "IN (SELECT MAX(q2.no_version_questionnaire) FROM BIQ_QUESTIONNAIRE q2 WHERE q1.no_questionnaire = q2.no_questionnaire)";
	
	$sigare_biq->executeSql($rqtNom);
	
	if($sigare_biq->recordSuivant())
		$ret = $sigare_biq->Record["nom_questionnaire"];
	
	return $ret;	
}


//Retourne le no_questionnaire correspondant au type_eval_actv dans BIQ_TB_PARAM_QUEST
//$trimestre : Numéro de la session
//$type_eval_actv : Numéro du BIQ_TB_PARAM_QUEST correspondant au questionnaire voulu
//return : Retourne le no_questionnaire
function getNoQuestionnaireTypeEval($trimestre, $type_eval_actv)
{
	global $sigare_biq;
	
	$ret = "";
	
	$rqtNoQuestionnaire = "SELECT t.no_questionnaire FROM BIQ_TB_PARAM_QUEST t WHERE 
							type_eval_actv = '" . $type_eval_actv . "' AND anses_questionnaire = '" . $trimestre . "'";

	$sigare_biq->executeSql($rqtNoQuestionnaire);
	
	if($sigare_biq->recordSuivant())
		$ret = $sigare_biq->Record["no_questionnaire"];
	
	return $ret;
}

// Fonction pour calculer les dates d'évaluation quand hors période.
// $connexion : connexion à une BD (objet)
// $lasession : trimestre (string)
// $lesigle : sigle du cours (string)
// $legroupe : groupe du cours (string)
// return :  dates d'évaluation calculées (array)

function calculeDatesEvaluation($connexion, $lasession, $lesigle, $legroupe)
{		
	//Initialisation des valeurs
	$nb_semaines = true;
	$date_debut_prec = '9999-12-31';
	$date_fin_prec   = '1950-01-01';
	$sql = "SELECT sigle_cours, grp_cours, date_deb_act, date_fin_act, nbr_semaines
		    FROM hor_activite
		   WHERE sigle_cours = '".$lesigle."'
		     AND grp_cours = '".$legroupe."'
		     AND no_session = '".$lasession."'
		     AND nbr_semaines > 0";
	$connexion->executeSql($sql);
	while ($connexion->recordSuivant())
	{
		if ($connexion->Record["nbr_semaines"] < 11)
			$nb_semaines = false;
		
		$date_debut_prec_jd = mettre_date_en_julienne($date_debut_prec);
		$date_debut_jd = mettre_date_en_julienne(substr($connexion->Record["date_deb_act"],0,10));

		//Garder la date de début la plus petite
		if ($date_debut_jd < $date_debut_prec_jd AND $date_debut_jd <> 0)
		{
			$date_debut_prec_jd = $date_debut_jd;
			$date_debut_prec = substr($connexion->Record["date_deb_act"],0,10);
		}
		
		$date_fin_prec_jd = mettre_date_en_julienne($date_fin_prec);
		$date_fin_jd = mettre_date_en_julienne(substr($connexion->Record["date_fin_act"],0,10));
		
		//Garder la date de fin la plus grande
		if ($date_fin_jd > $date_fin_prec_jd)
		{
			$date_fin_prec_jd = $date_fin_jd;
			$date_fin_prec = substr($connexion->Record["date_fin_act"],0,10);
		}
	}
		
	// Pour trouver la date de debut et de fin du trimestre, retourne un tableau
	$date_session = recupDatesTrimestre($connexion,$lasession);
	
	//Pour la date de début d'évaluation
	if ($nb_semaines)
	{		
		//Si oui, il faut prendre la date du début du trimestre et y ajouter 84 jours	
		$date_debut_jd = mettre_date_en_julienne($date_session["date_debut"]);
		$date_debut_jd = $date_debut_jd + 84; //DS1908200901
		//Et enfin, on remet la date julienne en date normal
		$ladate_debut = cal_from_jd($date_debut_jd, CAL_GREGORIAN);
		
		//Afin d'ajouter le premier digit si il est un zéro
		if (strlen($ladate_debut[month]) == 1)
			$ladate_debut[month] = "0".$ladate_debut[month];
		if (strlen($ladate_debut[day]) == 1)
			$ladate_debut[day] = "0".$ladate_debut[day];
		
		$date_debut = $ladate_debut[year]."-".$ladate_debut[month]."-".$ladate_debut[day];
	}	
	else
	{
		//Sinon on prends la date de début la plus PETITE($date_debut_prec_jd) et la date de fin la plus GRANDE($date_fin_prec_jd) trouvé plus haut.		
		// Ensuite on trouve la différence de jours entre les deux dates
		$ecart_jours = $date_fin_prec_jd - $date_debut_prec_jd;
		
		//Ensuite, il faut prendre les 2/3 de cette écart de jours et l'ajouter à la date de début la plus petite.
		$result = Round(($ecart_jours * 2)/3);
		$date_debut_jd = $date_debut_prec_jd + $result;
		
		//Et enfin, on remet la date julienne en date normal
		$ladate_debut = cal_from_jd($date_debut_jd, CAL_GREGORIAN);
		//Afin d'ajouter le premier digit si il est un zéro
		if (strlen($ladate_debut[month]) == 1)
			$ladate_debut[month] = "0".$ladate_debut[month];
		if (strlen($ladate_debut[day]) == 1)
			$ladate_debut[day] = "0".$ladate_debut[day];
			
		$date_debut = $ladate_debut[year]."-".$ladate_debut[month]."-".$ladate_debut[day];
	}

########################################################################
#
# En fonction des nouvelles politiques du commité d'évaluation la date
# de fin de l'évaluation est établie à la fin de la 14ième semaine de cours et
# non plus 10 jour ouvrable après la fin du trimestre.
# 
# Maintenant c'est 20 jours ouvrables après la date de début de l'évaluation.
# 
#  Guy Tremblay 12 août 2010
#
##########################################################################

	//Ajouter 10 jours ouvrable à la date de fin du trimestre
#	$date_fin = calcul_jours_ouvrables($date_session["date_fin"],10,'apres'); //DS1908200902

  list($date_annee,$date_mois,$date_jour) = split("-",$date_debut);
  $date_fin = strftime("%Y-%m-%d",mktime(0,0,0,$date_mois,$date_jour+20,$date_annee));

	$tableau_date[debut] = $date_debut;
  $tableau_date[fin] = $date_fin;
#	$tableau_date[fin]   = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*)" ,"\\3-\\2-\\1",$date_fin);

	return $tableau_date;
	
} //calcule_date_evaluation


//récupérer les cours-groupe offerts pour un module à un trimestre
// $connexion : connexion à une BD (objet)
// $session : trimsetre (string)
// $code_module : code de module (string)
// return : liste des cours (array)
function getCoursOffertsModuleEVA($connexion, $session, $code_module)
{
	$ret = 0;
	
	$ret = array();
	
	$rqt = "select distinct o.no_session,o.sigle_cours,o.grp_cours,c.titre_cours,o.nb_inscrits,
			o.code_lieu,o.no_dept,d.desc_dept,o.code_module,mo.nom_module
			from offre_crs_gr o,cours c,est_inscrit e, programme p,departement d,modules mo
			where 
			o.code_module ='".trim($code_module)."' and
			o.no_session='".$session."' and 
			o.sigle_cours = c.sigle_cours and
			o.sigle_cours = e.sigle_cours and
			o.grp_cours = e.grp_cours and
			o.no_session = e.no_session and
			o.no_dept = d.no_dept and
			e.code_prog = p.code_prog and
			e.sta_ins in ('A','N') and
			o.code_module = mo.code_module and
			o.code_sta_offre = 'O' and
			o.nb_inscrits > 6 and
			Trim(e.resultat_crs) not in ('X','Y')
			order by code_module,sigle_cours";

	$connexion->executeSql($rqt);
	
	while($connexion->recordSuivant())
		$ret[] = $connexion->Record;
			
	return $ret;
}


/* getDerniereVersionQuestionnaire

 Récupère la dernière version d'un questionnaire

 Ramène l'informations suivantes

    no_version_questionnaire = La dernière version d'un questionnaire

 Demandé par : 

      evaw031C.html

 Paramêtre:
    no_questionnaire

*/

function getDerniereVersionQuestionnaire($no_questionnaire)
{
   // 2021-03-07
   //la valeur est toujours égale à 1 dans la base de données. Toutefois, dans cette table, la valeur peut être différente de 1 et ceci cause des problèmes partout.
   // Désactiver cette fonction pour le moment et retourne toujours la valeur 1. Il reste à voir si on doit modifier ce comportement un jour.
	/*global $sigare_biq;
	
	$rqt = "SELECT MAX(no_version_questionnaire) AS no_version_questionnaire
			FROM BIQ_QUESTIONNAIRE
			WHERE no_questionnaire = '" . $no_questionnaire . "'";
			
	$sigare_biq->executeSql($rqt);
	
	if($sigare_biq->recordSuivant())
		return $sigare_biq->Record["no_version_questionnaire"];
	else
		return -1;*/

      return 1;
}


/* getSectionsQuestionnaire

 Récupère le détail des sections ou des dimensions d'un questionnaire

 Ramène l'informations suivantes

    no_section = Le numéro d'une section ou d'une dimension
    no_version_section = Le version d'un numéro de section ou d'une dimension
    nom_section = Le nom de la section ou de la dimension

 Demandé par : 

      evaw031C.html

 Paramêtre:
    no_questionnaire, 
    no_version_questionnaire,

*/

function getSectionsQuestionnaire($no_questionnaire, $no_version_questionnaire)
{
	global $sigare_biq;
	
	$ret = array();
	
	$rqt = "SELECT no_section, no_version_section, nom_section
			FROM BIQ_SECTION
			WHERE no_questionnaire = '" . $no_questionnaire . "'
			AND no_version_questionnaire = '" . $no_version_questionnaire . "'
			ORDER BY no_ordre_section";
			
	$sigare_biq->executeSql($rqt);
	
	while($sigare_biq->recordSuivant())
		$ret[] = $sigare_biq->Record;
	
	return $ret;
}

/* getQuestionsSection

 Récupère le détail des questions d'une section ou dimension

 Ramène l'informations suivantes

     question = Les questions d'une dimension
     no_question = Le numéro de la question
     type_question = Type de question
                          C- Choix de réponse
                          O- Ouverte
     no_ordre_question = L'ordre des question
     

 Demandé par : 

      evaw031C.html

 Paramêtre:
    no_session, 
    sigle_cours,
    grp_cours

*/

function getQuestionsSection($no_section, $no_version_section)
{
	global $sigare_biq;
	
	$ret = array();
	
	$rqt = "SELECT bq.question, bsq.no_question, bsq.no_version_question, bq.type_question, bsq.no_ordre_question
			FROM BIQ_SECTION_QUESTION bsq, BIQ_QUESTION bq
			WHERE bsq.no_section = '" . $no_section . "'
			AND bsq.no_version_section = '" . $no_version_section . "'
			AND bq.no_question = bsq.no_question
			AND bq.no_version_question = bsq.no_version_question";
			
	$sigare_biq->executeSql($rqt);
	
	while($sigare_biq->recordSuivant())
		$ret[] = $sigare_biq->Record;
	
	return $ret;
}



function getProgrammeEVA($connexion, $code_prog)
{
	$ret = array();
	
	$rqtNom = "SELECT distinct nom_long_pro, code_prog, no_version_prog 
             FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS 
	           WHERE 
                code_prog = '$code_prog'";
	
	$connexion->executeSql($rqtNom);
	
	if($connexion->recordSuivant())
		$ret = $connexion->Record;
	
	return $ret;	
   
}


/* getNb_prof_par_cours

 Récupère le nombre de prof responsable d'un cours groupe et met à jour le champ nb_prof 
 de la table BIQ_QUESTIONNAIRE_COURS

 Ramène l'informations suivantes

     nb_prof = Le nombre de prof dans un cours groupe

 Demandé par : 

      evaw00bm.html

 Paramêtre:
    no_session, 
    sigle_cours,
    grp_cours

*/

function getNb_prof_par_cours($no_session, $sigle_cours,$grp_cours)
{
	global $sigare;

  $nb_prof = 0;
  $requete_nb_prof = "SELECT count(distinct e.nom_emp) as nombre
                      FROM donne d, employe e 
                      WHERE d.no_session = '$no_session' AND 
                         d.sigle_cours = '$sigle_cours' AND 
                         d.grp_cours = '$grp_cours' AND 
                         d.no_emp = e.no_emp and
                         d.etat_cours in ('1','')
                      UNION 
                      SELECT count(distinct e.nom_emp) as nombre
                      FROM supervise d, employe e 
                      WHERE d.no_session = '$no_session' AND 
                         d.sigle_cours = '$sigle_cours' AND 
                         d.grp_cours = '$grp_cours' AND 
                         d.no_emp = e.no_emp 
                      UNION 
                      SELECT count(distinct e.nom_emp) as nombre
                      FROM entree_taches_prof d, employe e
                      WHERE d.no_session = '$no_session' AND 
                         d.sigle_cours = '$sigle_cours' AND 
                         d.grp_cours = '$grp_cours' AND 
                         d.no_emp = e.no_emp AND 
                         d.flag_off = '0'
                      order by nombre";
  $sigare->executeSql($requete_nb_prof);
	while($sigare->recordSuivant())
  {
		$nb_prof = $sigare->Record["nombre"];
  }
  return $nb_prof;
}

/* getProgrammeCoursModule

 Récupère les programmes et les cours d'un module ou regroupement de programme

 Remplie la table BIQ_PROGRAMME_QUESTIONNAIRE_COURS

 Ramène l'informations suivantes

     sigle_cours =  Le sigle du cours
     grp_cours = Le groupe cours
     code_prog = Le code de programme de l'étudiant
     nom_long_pro = Nom du programme
     code_module = Le code de module du programme de l'étudiant
     cycle_prog = cycle du programme
     no_version_prog = Le numéro de version du programme
     co_oblopt_cr = Cours obligatoire ou optionnel. 1-obligatoire 2-optionnel


 Demandé par : 

      evaw00bm.html

 Paramêtre:
    code_module,
    no_session

*/


function getProgrammeCoursModule($code_module,$no_session)
{
	global $sigare;

  $rqt = "SELECT distinct ocg.sigle_cours,ocg.grp_cours,p1.code_prog,
                                     p1.nom_long_pro,ocg.code_module,p1.cycle_prog,
                                     p1.no_version_prog,cb.co_oblopt_cr
          FROM programme p1,cours_bloc cb, offre_crs_gr ocg
          WHERE 
             p1.code_module_p = '$code_module' AND 
             p1.code_module_p = ocg.code_module AND 
             cb.sigle_cours = ocg.sigle_cours AND
             p1.code_prog = cb.code_prog AND
             cb.no_version = 2 AND
             p1.code_sta_pro = 'A'  AND 
             ocg.code_sta_offre = 'O'  AND 
             ocg.no_session = '$no_session' AND
             p1.no_version_prog = cb.no_version_prog and
             ocg.nb_inscrits > 6 AND
             p1.no_version_prog IN (SELECT MAX(no_version_prog) 
                                    FROM cours_bloc
                                    WHERE 
                                      code_prog = p1.code_prog and
                                      no_version = 2 AND
                                      sigle_cours = ocg.sigle_cours)
            order by ocg.code_module,p1.code_prog";
	$sigare->executeSql($rqt);
  $i = 1;
	while($sigare->recordSuivant())
  {
     $ret[$i]["sigle_cours"] = $sigare->Record["sigle_cours"];
     $ret[$i]["grp_cours"] = $sigare->Record["grp_cours"];
     $ret[$i]["code_prog"] = $sigare->Record["code_prog"];
     $ret[$i]["nom_long_pro"] = $sigare->Record["nom_long_pro"];
     $ret[$i]["code_module"] = $sigare->Record["code_module"];
     $ret[$i]["cycle_prog"] = $sigare->Record["cycle_prog"];
     $ret[$i]["no_version_prog"] = $sigare->Record["no_version_prog"];
     $ret[$i]["co_oblopt_cr"] = $sigare->Record["co_oblopt_cr"];
     $i++;
  }
  return $ret;
}


/* getDetailModule

 Récupère le nombre d'activités offert et le nom d'un module lors des commandes de cours
 à un trimestre donné. Permet le remplissage de la table BIQ_MODULE_QUESTIONNAIRE_COURS 

 Ramène l'informations suivantes

     code_module = Le code de module du programme de l'étudiant
     nom_module = Le nom d'un module
     nb_activites_module = le nombre d'activités offertes dans un moduleau trimestre de la
                           commande de cours.

 Demandé par : 

      evaw00bm.html

 Paramêtre:
    code_module,
    no_session

*/

//2017-02-14
//DM: Modifier la requête, elle ne fonctionnait plus dans sigare
function getDetailModule($code_module,$no_session)
{
	global $sigare;
                                                   
	$rqt = "select COUNT(distinct concat(o.sigle_cours, o.grp_cours)) as nb_activite,o.code_module,mo.nom_module
				from 
       				offre_crs_gr o,
       				est_inscrit e, 
       				programme p,
       				modules mo,
       				(select count(*) AS Nb
             					from est_inscrit 
             				where 
                    			sigle_cours = o.sigle_cours and 
                    			grp_cours = o.grp_cours and 
                    			no_session = o.no_session and
                    			resultat_crs not in ('X','Y') and 
                    			sta_ins in ('A','N')
       				) as CountEtu 
			where 
				o.code_module = '$code_module' and
	               o.no_session = '$no_session' and
       			o.sigle_cours = e.sigle_cours and 
       			o.grp_cours = e.grp_cours and 
       			o.no_session = e.no_session and 
       			e.code_prog = p.code_prog and 
       			e.sta_ins in ('A','N') and 
       			o.code_module = mo.code_module and 
       			CountEtu.Nb > 6 and
       			o.code_sta_offre = 'O'
			GROUP BY o.code_module,mo.nom_module 
			order by code_module";
			                  
	$sigare->executeSql($rqt);
	while($sigare->recordSuivant())
  	{
  		$ret["nb_activite_module"] = $sigare->Record["nb_activite"]; 
  		$ret["code_module"] = $sigare->Record["code_module"];    	
     	$ret["nom_module"] = $sigare->Record["nom_module"];
  	}  	

  return $ret;
}

/* getRepartitionProfil

 Récupère lors des commandes de cours pour une évaluation les données relatives au
 cheminement d'un étudiant à un session d'évaluation. 

 Remplie la table BIQ_REPARTITION_PROFIL

 Ramène l'informations suivantes

     cdperm = Le code permanent
     sigle_cours =  Le sigle du cours
     grp_cours = Le groupe cours
     ind_etat_prog = L'indicateur d'état de programme au moment de la commande de cours pour 
                     une évaluation.
     code_prog = Le code de programme de l'étudiant
     code_module = Le code de module du programme de l'étudiant
     code_dip_pre = Le code de diplôme présenté lors de l'admission d'un étudiant
     nom_dip = le nom du diplôme présenté lors de sont admission
     session_admin = La session d'admission d'un étudiant
     session_est_inscrit = Le trimestre courrant ou l'étudiant c'est inscrit au cours à
                           être évalué
     nb_cred_réussis = Le nombre de crédits réussis par l'étudiant au moment de la commande
                       de cours
     code_reg = Le code de régime de l'étudiant(1=temps complet,2=temps partiel)
     id_hp = l'indicateur hors programme pour indiquer si l'étudiant suit ce cours
     nom_long_pro = Nom du programme
     co_oblopt_cr = Cours obligatoire ou optionnel 1-obligatoire 2-optionnel

 Demandé par : 

      evaw00bm.html

 Paramêtre:
   no_session,
   sigle_cours,
   grp_cours
*/

function getRepartitionProfil($no_session,$sigle_cours,$grp_cours)
{
	global $sigare;

#########################################################
#
# Ajout dans la requête les critères ind_etat_prog = ea.ind_etat_prog et
#                                      ind_etat_prog != 'R'
#
#  Guy Tremblay 31 àout 2010
#
##################################################

  $rqt = "select distinct e.cdperm,ea.ind_etat_prog,e.code_prog,
                 o.code_module,ea.code_dip_pre,
                 ea.no_session as session_admin,
                 e.no_session as session_est_inscrit,
                 dp.nom_dip,ea.nb_cred_reussis,ea.code_reg,
                 e.ind_hp,p.nom_long_pro
          from offre_crs_gr o,est_inscrit e, est_admis ea,
               diplome_presente dp, programme p
          where
             ea.no_session in (select MAX(no_session) 
                               from est_admis 
                               where 
                                   no_session <= '$no_session' and
                                   cdperm = e.cdperm  and
                                   code_prog = e.code_prog and
                                   ind_etat_prog = ea.ind_etat_prog and
                                   e.sigle_cours = '$sigle_cours' and
																	 e.grp_cours = '$grp_cours') and
             ea.ind_etat_prog in (select MAX(ind_etat_prog) 
                                  from est_admis 
                                  where 
                                    no_session <= '$no_session' and
                                    cdperm = e.cdperm  and
                                    code_prog = e.code_prog and
                                    ind_etat_prog != 'R' and
																		e.sigle_cours = '$sigle_cours' and
																		e.grp_cours = '$grp_cours') and
             e.cdperm = ea.cdperm and
             e.code_prog = ea.code_prog and
             e.code_prog = p.code_prog and
             o.sigle_cours = '$sigle_cours' and
             o.grp_cours = '$grp_cours' AND
             ea.code_dip_pre = dp.code_dip_pre and
             o.no_session='$no_session' and 
             o.sigle_cours = e.sigle_cours and
             o.grp_cours = e.grp_cours and
             o.no_session = e.no_session and
             e.sta_ins in ('A','N') and
             o.code_sta_offre = 'O' and
             Trim(e.resultat_crs) not in ('X','Y')
             order by e.cdperm,ea.ind_etat_prog";

	$sigare->executeSql($rqt);
	while($sigare->recordSuivant())
  {
		 $ret[] = $sigare->Record;
  }
  return $ret;
}


/* getProgrammesModuleEVA

 Calcul les statistiques total de tout les programmes d'un module

 Ramène l'informations suivantes

     code_prog = Le code de programme
     nom_long_pro =  Le nom du programme
     no_version_prog = Le numéro de version du programme
     actv_offertes = Le nombre d'activitées offertes par le programme. Le nombre d'inscrits
                     doit être supérieur à 6 étudiants
     actv_commande = Le nombre d'activitées commandées pour une évaluation par le programme
     ayant_participe = Le nombre d'étudiants ayant participés à l'évaluation pour un programme. Il est à noter ici
                       qu'un étudiant est compté autant de fois qu'il a fait d'évaluations.
                       ex.: un étudiant ayant fait 3 évaluations parmis 5 cours est compté 3 fois.
     nb_inscrits = Le nombre d'étudiants évaluateurs dans le programme. Il est à noter ici
                   qu'un étudiant est compté autant de fois qu'il a d'évaluations à effectuer.
                   ex.: un étudiant ayant 5 cours à évaluer est compté 5 fois.
     moyenne = moyenne total pour le programme
     ecart_type = écart type total pour le programme

NB : Il est à noter que dans le cas ou un cours groupe est donné par plus d'un professeur,
     le nombre d'étudiants est multiplié par le nombre de professeurs

 Demandé par : 

      evaw022a.html
      evaw031b.html

 Paramêtre:

   $connexion : connexion à une BD (objet)
   $code_module,
   $cycle,
   $no_session,
   $no_questionnaire

Modification 24 août 2010

Il faut inclure les cours orphelins (cours sans programme) d'un regroupement de programme. 
J'ai ajouté un UNION dans la requête qui permet de les inclures

*/

function getProgrammesModuleEVA($connexion, $code_module, $no_session,$no_questionnaire)
{
        $no_version_questionnaire 	= getDerniereVersionQuestionnaire($no_questionnaire);

		//La première partie du UNION a été refaite le 2018-03-27
		//Refaire les deux autres évantuellement
	$rqt = "
	SELECT bpqc.code_prog, bpqc.nom_long_pro,bpqc.cycle_prog, bpqc.no_version_prog,COUNT(DISTINCT CONCAT(bpqc.sigle_cours,bpqc.grp_cours)) AS actv_offertes, COUNT(DISTINCT CONCAT(be.sigle_cours,be.grp_cours)) AS actv_commande,COUNT(DISTINCT be.no_examen) AS ayant_participe,inscrits_prog.nb_inscrits,ROUND(AVG(beq.nbr_points_accordes),2) AS moyenne, ROUND(STDEVP(beq.nbr_points_accordes),2) AS ecart_type
	FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS bpqc 
	INNER JOIN BIQ_QUESTIONNAIRE_COURS bqc ON 
        bpqc.no_session = bqc.no_session AND 
	    bpqc.sigle_cours = bqc.sigle_cours AND 
	    bpqc.grp_cours = bqc.grp_cours 
	INNER JOIN (SELECT bpqc.code_prog,bqc.no_session,SUM(bqc.nb_inscrits * bqc.nb_prof) AS nb_inscrits 
                FROM BIQ_QUESTIONNAIRE_COURS bqc 
                INNER JOIN BIQ_PROGRAMME_QUESTIONNAIRE_COURS bpqc ON
	                bpqc.no_session = bqc.no_session AND 
	                bpqc.sigle_cours = bqc.sigle_cours AND 
	                bpqc.grp_cours = bqc.grp_cours 
                GROUP BY bpqc.code_prog,bqc.no_session) AS inscrits_prog ON
		bpqc.code_prog = inscrits_prog.code_prog AND
	    bpqc.no_session = inscrits_prog.no_session
	LEFT JOIN BIQ_EXAMEN be ON 
	    bqc.no_questionnaire = be.no_questionnaire AND 
	    bqc.no_version_questionnaire = be.no_version_questionnaire AND 
	    bqc.sigle_cours = be.sigle_cours AND 
	    bqc.grp_cours = be.grp_cours AND 
	    bqc.no_session = be.no_session AND
	    be.etat_examen = 'A' 
	LEFT JOIN BIQ_EXAMEN_QUESTION beq ON 
	    be.no_examen = beq.no_examen AND 
	    beq.nbr_points_accordes > 0 
	WHERE bpqc.code_module = '$code_module' AND 
	    bpqc.no_session = '$no_session' AND 
	    bqc.no_questionnaire = '$no_questionnaire' AND 
	    bqc.no_version_questionnaire = '$no_version_questionnaire' 
	GROUP BY bpqc.code_prog ,bpqc.nom_long_pro,bpqc.cycle_prog, bpqc.no_version_prog,inscrits_prog.nb_inscrits,bqc.no_session,bqc.code_module,bqc.no_questionnaire,bqc.no_version_questionnaire
				
    UNION
    SELECT '%' AS code_prog,'Cours sans programme' AS nom_long_pro,'%' AS no_version_prog,'%' as cycle_prog,
        COUNT(DISTINCT CONCAT(a.sigle_cours,a.grp_cours)) AS actv_offertes,
        COUNT(DISTINCT CONCAT(a.sigle_cours,a.grp_cours)) AS actv_commande,
        COUNT(b.no_examen) AS ayant_participe,
        (SELECT SUM(nb_inscrits * nb_prof)
         FROM BIQ_QUESTIONNAIRE_COURS
         WHERE
            CONCAT(sigle_cours,grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                  FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                  WHERE
                                                     no_session = a.no_session AND
                                                     code_module = a.code_module) AND
            no_session = a.no_session AND
            no_questionnaire = a.no_questionnaire AND
            no_version_questionnaire = a.no_version_questionnaire AND
            code_module IN ('$code_module')) AS nb_inscrits,           
         (SELECT ROUND(AVG(d.nbr_points_accordes),2) 
         FROM BIQ_QUESTIONNAIRE_COURS b,BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d 
         WHERE 
           b.code_module IN ('$code_module') AND
           CONCAT(b.sigle_cours,b.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                     FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                     WHERE
                                                        no_session = b.no_session AND
                                                        code_module = b.code_module) AND
           b.no_session = a.no_session AND 
           b.no_questionnaire = a.no_questionnaire AND 
           b.no_version_questionnaire = a.no_version_questionnaire AND 
           b.no_questionnaire = c.no_questionnaire AND 
           b.no_version_questionnaire = c.no_version_questionnaire AND
           b.no_session = c.no_session AND 
           b.sigle_cours = c.sigle_cours AND 
           b.grp_cours = c.grp_cours AND 
           c.etat_examen = 'A' AND 
           c.no_examen = d.no_examen AND 
           d.nbr_points_accordes > 0 
        GROUP BY b.no_questionnaire,b.no_version_questionnaire) AS moyenne,
        (SELECT ROUND(STDEVP(d.nbr_points_accordes),2) 
         FROM BIQ_QUESTIONNAIRE_COURS b,BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d 
         WHERE 
           b.code_module IN ('$code_module') AND
           CONCAT(b.sigle_cours,b.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                     FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                     WHERE
                                                        no_session = b.no_session AND
                                                        code_module = b.code_module) AND
           b.no_session = a.no_session AND 
           b.no_questionnaire = a.no_questionnaire AND 
           b.no_version_questionnaire = a.no_version_questionnaire AND 
           b.no_questionnaire = c.no_questionnaire AND 
           b.no_version_questionnaire = c.no_version_questionnaire AND
           b.no_session = c.no_session AND 
           b.sigle_cours = c.sigle_cours AND 
           b.grp_cours = c.grp_cours AND 
           c.etat_examen = 'A' AND 
           c.no_examen = d.no_examen AND 
           d.nbr_points_accordes > 0 
        GROUP BY b.no_questionnaire,b.no_version_questionnaire) AS ecart_type
   FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_EXAMEN b
   WHERE
      CONCAT(a.sigle_cours,a.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                WHERE
                                                  no_session = a.no_session AND
                                                  code_module = a.code_module) AND
      a.no_session = '$no_session' AND
      a.no_session = b.no_session AND
      a.no_questionnaire = '$no_questionnaire' AND
      a.no_version_questionnaire = '$no_version_questionnaire' AND
      a.no_questionnaire = b.no_questionnaire AND
      a.no_version_questionnaire = b.no_version_questionnaire AND
      a.sigle_cours = b.sigle_cours AND
      a.grp_cours = b.grp_cours AND
      b.etat_examen = 'A'  AND
      a.code_module IN ('$code_module')
   GROUP BY a.no_session,a.code_module,a.no_questionnaire,a.no_version_questionnaire

   UNION
   SELECT '*' AS code_prog,'Groupes cours partagés' AS nom_long_pro,'%' AS no_version_prog,'%' as cycle_prog,
        COUNT(DISTINCT CONCAT(a.sigle_cours,a.grp_cours)) AS actv_offertes,
        COUNT(DISTINCT CONCAT(a.sigle_cours,a.grp_cours)) AS actv_commande,
        COUNT(b.no_examen) AS ayant_participe,
        (SELECT SUM(nb_inscrits * nb_prof)
         FROM BIQ_QUESTIONNAIRE_COURS bqc, BIQ_PARTAGE_EVA_GRP_COURS bp
         WHERE
            bqc.no_session = a.no_session AND
            bqc.no_questionnaire = a.no_questionnaire AND
            bqc.no_version_questionnaire = a.no_version_questionnaire AND
            bqc.no_session = bp.no_session AND
            bqc.sigle_cours = bp.sigle_cours AND
            bp.code_module_cible IN ('$code_module') AND
            bqc.grp_cours = bp.grp_cours) AS nb_inscrits,           
         (SELECT ROUND(AVG(d.nbr_points_accordes),2) 
         FROM BIQ_QUESTIONNAIRE_COURS b,BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d,BIQ_PARTAGE_EVA_GRP_COURS bp
         WHERE 
           b.code_module =  bp.code_module_resp AND
           b.no_session = bp.no_session AND 
           b.no_questionnaire = a.no_questionnaire AND 
           b.no_version_questionnaire = a.no_version_questionnaire AND 
           b.no_questionnaire = c.no_questionnaire AND 
           b.no_version_questionnaire = c.no_version_questionnaire AND
           b.no_session = c.no_session AND 
           b.sigle_cours = c.sigle_cours AND 
           b.grp_cours = c.grp_cours AND 
           b.no_session = bp.no_session AND 
           b.sigle_cours = bp.sigle_cours AND 
           b.grp_cours = bp.grp_cours AND 
           c.etat_examen = 'A' AND 
           c.no_examen = d.no_examen AND 
           bp.code_module_cible IN ('$code_module') AND
           d.nbr_points_accordes > 0 
        GROUP BY b.no_questionnaire,b.no_version_questionnaire) AS moyenne,
        (SELECT ROUND(STDEVP(d.nbr_points_accordes),2) 
         FROM BIQ_QUESTIONNAIRE_COURS b,BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d, BIQ_PARTAGE_EVA_GRP_COURS bp 
         WHERE 
           b.code_module =  bp.code_module_resp AND
           b.no_session = a.no_session AND 
           b.no_questionnaire = a.no_questionnaire AND 
           b.no_version_questionnaire = a.no_version_questionnaire AND 
           b.no_questionnaire = c.no_questionnaire AND 
           b.no_version_questionnaire = c.no_version_questionnaire AND
           b.no_session = c.no_session AND 
           b.sigle_cours = c.sigle_cours AND 
           b.grp_cours = c.grp_cours AND 
           b.no_session = bp.no_session AND 
           b.sigle_cours = bp.sigle_cours AND 
           b.grp_cours = bp.grp_cours AND 
           c.etat_examen = 'A' AND 
           c.no_examen = d.no_examen AND 
           bp.code_module_cible IN ('$code_module') AND
           d.nbr_points_accordes > 0 
        GROUP BY b.no_questionnaire,b.no_version_questionnaire) AS ecart_type
   FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_EXAMEN b, BIQ_PARTAGE_EVA_GRP_COURS bp
   WHERE
      a.no_session = '$no_session' AND
      a.no_session = b.no_session AND
      a.no_questionnaire = '$no_questionnaire' AND
      a.no_version_questionnaire = '$no_version_questionnaire' AND
      a.no_questionnaire = b.no_questionnaire AND
      a.no_version_questionnaire = b.no_version_questionnaire AND
      a.sigle_cours = b.sigle_cours AND
      a.grp_cours = b.grp_cours AND
      b.etat_examen = 'A'  AND
      a.no_session = bp.no_session AND
      a.sigle_cours = bp.sigle_cours AND
      a.grp_cours = bp.grp_cours AND
      a.code_module = bp.code_module_resp AND
      bp.code_module_cible IN ('$code_module')
   GROUP BY a.no_session,a.code_module,a.no_questionnaire,a.no_version_questionnaire
   ORDER BY nom_long_pro";

	$connexion->executeSql($rqt);

	$ret = array();

	while ($connexion->recordSuivant())
		$ret[] = $connexion->Record;

	return $ret;
}


/* getSommaireModuleEVA

 Calcul les statistiques total pour un module donné

 Ramène l'informations suivantes

     code_module = Le code de module
     nom_module =  Nom du module
     actv_offertes = Le nombre d'activitées offertes par le module. Le nombre d'inscrits
                     doit être supérieur à 6 étudiants
     actv_commande = Le nombre d'activités commandées pour une évaluation par le module
     numerateur = Le nombre d'étudiants ayant participés à l'évaluation pour un module. Il est à noter ici
                  qu'un étudiant est compté autant de fois qu'il a fait d'évaluations.
                  ex.: un étudiant ayant fait 3 évaluations parmis 5 cours est compté 3 fois.
     denominateur = Le nombre d'étudiants évaluateurs dans le module. Il est à noter ici
                  qu'un étudiant est compté autant de fois qu'il a d'évaluations à effectuer.
                  ex.: un étudiant ayant 5 cours à évaluer est compté 5 fois.
     moyenne = moyenne total pour le module
     ecart_type = écart type total pour le module
     nb_etudiant_evaluateur = Nombre d'étudiants évaluateur distinct dans le module 

NB : Il est à noter que dans le cas ou un cours groupe est donné par plus d'un professeur,
     le nombre d'étudiants est multiplié par le nombre de professeurs

 Demandé par : 

      evaw000c.html
      evaw011b.html
      evaw022a.html
      evaw031a.html
      evaw031b.html

 Paramêtre:

   $connexion : connexion à une BD (objet)
   $code_module,
   $no_session,
   $no_questionnaire

*/

function getSommaireModuleEVA($connexion,$code_module,$no_session,$no_questionnaire)
{
    $no_version_questionnaire 	= getDerniereVersionQuestionnaire($no_questionnaire);

	$rqt = "SELECT bqc.code_module, bmqc.nom_module,COUNT(DISTINCT CONCAT(bqc.sigle_cours,bqc.grp_cours)) AS actv_offertes, COUNT(DISTINCT CONCAT(be.sigle_cours,be.grp_cours)) AS actv_commande,COUNT(DISTINCT be.no_examen) AS ayant_participe,inscrits_module.nb_inscrits,ROUND(AVG(beq.nbr_points_accordes),2) AS moyenne,ROUND(STDEVP(beq.nbr_points_accordes),2) AS ecart_type,COUNT(DISTINCT be.identification_personne) AS nb_etudiant_evaluateur 
	        FROM BIQ_QUESTIONNAIRE_COURS bqc 
	        INNER JOIN BIQ_MODULE_QUESTIONNAIRE_COURS bmqc ON
	            bqc.code_module = bmqc.code_module AND
	            bqc.no_session = bmqc.no_session 
			INNER JOIN (SELECT bqc.code_module,bqc.no_session,SUM(bqc.nb_inscrits * bqc.nb_prof) AS nb_inscrits 
                        FROM BIQ_QUESTIONNAIRE_COURS bqc 
                        INNER JOIN BIQ_MODULE_QUESTIONNAIRE_COURS bmqc ON
	                        bqc.code_module = bmqc.code_module AND
	                        bqc.no_session = bmqc.no_session
                        GROUP BY bqc.code_module,bqc.no_session) as inscrits_module ON
				bqc.code_module = inscrits_module.code_module AND
	            bqc.no_session = inscrits_module.no_session
	        LEFT JOIN BIQ_EXAMEN be ON 
	            bqc.no_questionnaire = be.no_questionnaire AND 
	            bqc.no_version_questionnaire = be.no_version_questionnaire AND 
	            bqc.sigle_cours = be.sigle_cours AND 
	            bqc.grp_cours = be.grp_cours AND 
	            bqc.no_session = be.no_session AND
	            be.etat_examen = 'A' 
	        LEFT JOIN BIQ_EXAMEN_QUESTION beq ON 
	            be.no_examen = beq.no_examen AND 
	            beq.nbr_points_accordes > 0 
	        WHERE 
			    bqc.code_module = '$code_module' AND 
	            bqc.no_session = '$no_session' AND 
	            bqc.no_questionnaire = '$no_questionnaire' AND 
	            bqc.no_version_questionnaire = '$no_version_questionnaire'
            GROUP BY bqc.code_module,bmqc.nom_module,inscrits_module.nb_inscrits";		
			
	$connexion->executeSql($rqt);

	while($connexion->recordSuivant())
  {
     $ret["code_module"] = $connexion->Record["code_module"];
     $ret["nom_module"] = $connexion->Record["nom_module"];
	 $ret["actv_offertes"] = $connexion->Record["actv_offertes"];
	 $ret["actv_commande"] = $connexion->Record["actv_commande"];
     $ret["numerateur"] = $connexion->Record["ayant_participe"];
     $ret["denominateur"] = $connexion->Record["nb_inscrits"];
     $ret["moyenne"] = $connexion->Record["moyenne"];
     $ret["ecart_type"] = $connexion->Record["ecart_type"];
     $ret["nb_etudiant_evaluateur"] = $connexion->Record["nb_etudiant_evaluateur"];
  }
  return $ret;

}

/* getCoursGroupesEvalCommandesProgrammeEVA

 Donne les cours commandés pour une évaluation dans un programme. Elle compte également le
 nombre 

 Ramène l'informations suivantes

    - sigle_cours : un sigle de cours
    - grp_groupe : un groupe cours
    - titre_cours`: le titre du cours
    - code_prog : code de programme à évaluer
    - cycle_prog : cycle du programme à évaluer
    - no_version_prog : no de version du programme du cours
    - code_module : le code de module
    - code_lieu : code lieu ou est donné le cours
    - desc_lieu : la description du  lieu
    - no_questionnaire : 
    - no_emp : matricule du prof ou du chargé de cours
    - nom : nom du prof ou du chargé de cours 
    - moyenne : moyenne totale de l'évaluation pour l'enseignement d'un enseigant
    - ecart_type : Écart type total de l'évaluation pour l'enseignement d'un enseigant
    - commentaire : Les commentaires d'un enseigant
    - no_version_questionnaire : Un numéro de version du questionnaire 

 Demandé par : 

      evaw022b.html
      rappdf_evaw022b.html

 Paramêtre:

   $connexion : connexion à une BD (objet)
   $no_session,
   $sigle_cours,
   $grp_cours,
   $code_prog,
   $no_questionnaire

Requête modifiée le 24 août en fonction des cours orphelins(sans programme). Dans le cas ou le programme
est = % le cours est sans programme. il faut aller chercher la diférence dans la bd BIQ. Ce
qui est dans la table BIQ_QUESTIONNAIRE_COURS pour un module et n'est pas dans la table
BIQ_PROGRAMME_QUESTIONNAIRE_COURS.


Guy Tremblay
*/


function getCoursGroupesEvalCommandesProgrammeEVA($connexion, $no_session, $code_prog, 
                                                  $no_version_prog, $code_module,$no_questionnaire)
{

  $no_version_questionnaire 	= getDerniereVersionQuestionnaire($no_questionnaire);

  if (trim($code_prog) != "%" && trim($code_prog) != "*")
  {

	   $rqt = "SELECT a.sigle_cours,a.grp_cours,a.titre_cours,b.code_prog,b.cycle_prog,b.no_version_prog,
                 a.code_module,a.code_lieu,a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,a.no_session,
                 (SELECT COUNT(no_examen)
                  FROM BIQ_EXAMEN
                  WHERE
                     no_session = a.no_session AND
                     no_questionnaire = a.no_questionnaire AND
                     no_version_questionnaire = a.no_version_questionnaire AND
                     sigle_cours = a.sigle_cours AND
                     grp_cours = a.grp_cours AND
                     etat_examen = 'A'
                  GROUP BY sigle_cours,grp_cours,no_questionnaire,no_version_questionnaire) AS numerateur,
                  SUM(distinct a.nb_inscrits * a.nb_prof) AS denominateur
          FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_PROGRAMME_QUESTIONNAIRE_COURS b
          WHERE
             a.no_questionnaire = '$no_questionnaire' AND
             a.no_version_questionnaire = '$no_version_questionnaire' and
             a.no_session = '$no_session' AND
             b.code_prog like '$code_prog' AND
             a.sigle_cours = b.sigle_cours AND
             a.grp_cours = b.grp_cours AND
             a.no_session = b.no_session AND
             a.code_module = b.code_module
          GROUP BY a.sigle_cours,a.grp_cours,a.titre_cours,b.code_prog,
                   b.cycle_prog,b.no_version_prog,a.code_module,a.code_lieu,
                   a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,a.no_session";
  }
  elseif (trim($code_prog) == "%")
  {
/**** Inclusion des cours sans programme *****/
     $rqt = "SELECT a.sigle_cours,a.grp_cours,a.titre_cours,'%' as code_prog,'','',
                    a.code_mOdule,a.code_lieu,a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,a.no_session,
                    (SELECT COUNT(no_examen)
                     FROM BIQ_EXAMEN
                     WHERE
                        no_session = a.no_session AND
                        no_questionnaire = a.no_questionnaire AND
                        no_version_questionnaire = a.no_version_questionnaire AND
                        sigle_cours = a.sigle_cours AND
                        grp_cours = a.grp_cours AND
                        etat_examen = 'A'
                     GROUP BY sigle_cours,grp_cours,no_questionnaire,no_version_questionnaire) AS numerateur,
                     SUM(distinct a.nb_inscrits * a.nb_prof) AS denominateur
             FROM BIQ_QUESTIONNAIRE_COURS a
             WHERE
               CONCAT(a.sigle_cours,a.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                WHERE
                                                  no_session = a.no_session AND
                                                  code_module = a.code_module) AND
               a.code_module = '$code_module' AND
               a.no_questionnaire = '$no_questionnaire' AND
               a.no_version_questionnaire = '$no_version_questionnaire' AND
               a.no_session = '$no_session'
            GROUP BY a.sigle_cours,a.grp_cours,a.titre_cours,a.code_module,a.code_lieu,a.desc_lieu,
                     a.no_questionnaire,a.no_version_questionnaire,a.no_session";
  }
  else
  {
/**** Inclusion des cours partagés *****/
      $rqt = "SELECT b.sigle_cours,b.grp_cours,a.titre_cours,'*' as code_prog,'','',
                    a.code_module,a.code_lieu,a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,a.no_session,
                    (SELECT COUNT(no_examen)
                     FROM BIQ_EXAMEN
                     WHERE
                        no_session = a.no_session AND
                        no_questionnaire = a.no_questionnaire AND
                        no_version_questionnaire = a.no_version_questionnaire AND
                        sigle_cours = a.sigle_cours AND
                        grp_cours = a.grp_cours AND
                        etat_examen = 'A'
                     GROUP BY sigle_cours,grp_cours,no_questionnaire,no_version_questionnaire) AS numerateur,
                     SUM(DISTINCT a.nb_inscrits * a.nb_prof) AS denominateur
            FROM BIQ_QUESTIONNAIRE_COURS a,BIQ_PARTAGE_EVA_GRP_COURS b
            WHERE
               b.code_module_cible = '$code_module' AND
               a.no_questionnaire = '$no_questionnaire' AND
               a.no_version_questionnaire = '$no_version_questionnaire' AND
               a.no_session = '$no_session' AND
               a.code_module = b.code_module_resp AND
               b.no_session = b.no_session AND
               a.sigle_cours = b.sigle_cours
            GROUP BY b.sigle_cours,b.grp_cours,a.titre_cours,a.code_module,a.code_lieu,a.desc_lieu,
                     a.no_questionnaire,a.no_version_questionnaire,a.no_session";
  }
	$connexion->executeSql($rqt);

	$ret = array();

	while ($connexion->recordSuivant())
  {
		$ret[] = $connexion->Record;
  }


	return $ret;
}


/* getEnseignantsCoursEVA

 Donne l'information sur un cours et calcul ça moyenne et son écart type 

 Ramène l'informations suivantes

    - sigle_cours : un sigle de cours
    - grp_groupe : un groupe cours
    - titre_cours`: le titre du cours
    - code_prog : code de programme à évaluer
    - cycle_prog : cycle du programme à évaluer
    - no_version_prog : no de version du programme du cours
    - code_module : le code de module
    - code_lieu : code lieu ou est donné le cours
    - desc_lieu : la description du  lieu
    - no_questionnaire : 
    - no_emp : matricule du prof ou du chargé de cours
    - nom : nom du prof ou du chargé de cours 
    - moyenne : moyenne totale de l'évaluation pour l'enseignement d'un enseigant
    - ecart_type : Écart type total de l'évaluation pour l'enseignement d'un enseigant
    - commentaire_ens : Les commentaires d'un enseigant
    - commentaire_dir : Commentaire emis par la direction
    - no_version_questionnaire : Un numéro de version du questionnaire 

 Demandé par : 

      evaw022b.html
      rappdf_evaw022b.html

 Paramêtre:

   $connexion : connexion à une BD (objet)
   $no_session,
   $sigle_cours,
   $grp_cours,
   $code_prog,
   $no_questionnaire

Requête modifiée le 24 août en fonction des cours orphelins(sans programme). Dans le cas ou le programme
est = % le cours est sans programme. il faut aller chercher la diférence dans la bd BIQ. Ce
qui est dans la table BIQ_QUESTIONNAIRE_COURS pour un module et n'est pas dans la table
BIQ_PROGRAMME_QUESTIONNAIRE_COURS.


Guy Tremblay

*/

function getEnseignantsCoursEVA($connexion,$no_session,$sigle_cours,$grp_cours,$code_prog,$code_module,$no_questionnaire)
{
   $no_version_questionnaire 	= getDerniereVersionQuestionnaire($no_questionnaire);


   if (trim($code_prog) != '%' && trim($code_prog) != '*')
   {
     $rqt = "SELECT DISTINCT a.sigle_cours,a.grp_cours,a.titre_cours,b.code_prog,
                           b.cycle_prog,b.no_version_prog,a.code_module,a.code_lieu,
                           a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,
                           c.no_emp,
                           CONCAT(ltrim(rtrim(c.nom_emp)),', ',ltrim(rtrim(c.prenom_emp))) as nom,
                           ROUND(AVG(d.nbr_points_accordes),2) AS moyenne,
                           ROUND(STDEVP(d.nbr_points_accordes),2) AS ecart_type,
                           (SELECT ltrim(rtrim(CONVERT(varchar(MAX),commentaire))) as commentaire_ens
                            FROM BIQ_ENS_COMMENTAIRE
                            WHERE
                               no_session = a.no_session AND
                               sigle_cours = a.sigle_cours AND
                               groupe_cours = a.grp_cours AND
                               no_employe = c.no_emp) AS commentaire_ens,
                           (SELECT ltrim(rtrim(CONVERT(varchar(MAX),commentaire))) as commentaire_dir
                            FROM BIQ_DIR_COMMENTAIRE
                            WHERE
                               no_session = a.no_session AND
                               sigle_cours = a.sigle_cours AND
                               groupe_cours = a.grp_cours AND
                               no_employe = c.no_emp) AS commentaire_dir 
           FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_PROGRAMME_QUESTIONNAIRE_COURS b,BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d
           WHERE
              a.no_session = '$no_session' AND
              b.code_prog like '$code_prog' AND
              a.sigle_cours = '$sigle_cours' AND
              a.grp_cours = '$grp_cours' AND
              a.sigle_cours = b.sigle_cours AND
              a.grp_cours = b.grp_cours AND
              a.no_session = b.no_session AND
              a.code_module = b.code_module AND
              a.sigle_cours = c.sigle_cours AND
              a.grp_cours = c.grp_cours AND
              a.no_session = c.no_session AND
              a.no_questionnaire = '$no_questionnaire' AND
              a.no_version_questionnaire = '$no_version_questionnaire' AND
              a.no_questionnaire = c.no_questionnaire AND
              a.no_version_questionnaire = c.no_version_questionnaire AND
              c.etat_examen = 'A' AND
              c.no_examen = d.no_examen AND
              d.nbr_points_accordes > 0
           GROUP BY a.sigle_cours,a.grp_cours,a.titre_cours,b.code_prog,
                    b.cycle_prog,b.no_version_prog,a.code_module,a.code_lieu,
                    a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,
                    c.no_emp,c.nom_emp,c.prenom_emp,a.no_session
           ORDER BY nom";

   }
   elseif (trim($code_prog) == '%')
   {
      $rqt = "SELECT DISTINCT a.sigle_cours,a.grp_cours,a.titre_cours,'%' AS code_prog,
                           '%' AS cylce_prog,'%' AS no_version_prog,a.code_module,a.code_lieu,
                           a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,
                           c.no_emp,
                           CONCAT(ltrim(rtrim(c.nom_emp)),', ',ltrim(rtrim(c.prenom_emp))) AS nom,
                           ROUND(AVG(d.nbr_points_accordes),2) AS moyenne,
                           ROUND(STDEVP(d.nbr_points_accordes),2) AS ecart_type,
                           (SELECT ltrim(rtrim(CONVERT(varchar(MAX),commentaire))) as commentaire_ens
                            FROM BIQ_ENS_COMMENTAIRE
                            WHERE
                               no_session = a.no_session AND
                               sigle_cours = a.sigle_cours AND
                               groupe_cours = a.grp_cours AND
                               no_employe = c.no_emp) AS commentaire_ens,
                           (SELECT ltrim(rtrim(CONVERT(varchar(MAX),commentaire))) as commentaire
                            FROM BIQ_DIR_COMMENTAIRE
                            WHERE
                               no_session = a.no_session AND
                               sigle_cours = a.sigle_cours AND
                               groupe_cours = a.grp_cours AND
                               no_employe = c.no_emp) AS commentaire_dir
              FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d
              WHERE
                CONCAT(a.sigle_cours,a.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                       FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                       WHERE
                                                          no_session = a.no_session AND
                                                          code_module = a.code_module) AND
                a.no_session = '$no_session' AND
                a.code_module = '$code_module' AND
                a.sigle_cours = '$sigle_cours' AND
                a.grp_cours = '$grp_cours' AND
                a.sigle_cours = c.sigle_cours AND
                a.grp_cours = c.grp_cours AND
                a.no_session = c.no_session AND
                a.no_questionnaire = '$no_questionnaire' AND
                a.no_version_questionnaire = '$no_version_questionnaire' AND
                a.no_questionnaire = c.no_questionnaire AND
                a.no_version_questionnaire = c.no_version_questionnaire AND
                c.etat_examen = 'A' AND
                c.no_examen = d.no_examen AND
                d.nbr_points_accordes > 0
              GROUP BY a.sigle_cours,a.grp_cours,a.titre_cours,
                    a.code_module,a.code_lieu,
                    a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,
                    c.no_emp,c.nom_emp,c.prenom_emp,a.no_session
              ORDER BY nom";
   }
   else
   {
      $rqt = "SELECT DISTINCT a.sigle_cours,a.grp_cours,a.titre_cours,'%' AS code_prog,
                           '%' AS cylce_prog,'%' AS no_version_prog,a.code_module,a.code_lieu,
                           a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,
                           c.no_emp,
                           CONCAT(ltrim(rtrim(c.nom_emp)),', ',ltrim(rtrim(c.prenom_emp))) AS nom,
                           ROUND(AVG(d.nbr_points_accordes),2) AS moyenne,
                           ROUND(STDEVP(d.nbr_points_accordes),2) AS ecart_type,
                           (SELECT ltrim(rtrim(CONVERT(varchar(MAX),commentaire))) as commentaire_ens
                            FROM BIQ_ENS_COMMENTAIRE
                            WHERE
                               no_session = a.no_session AND
                               sigle_cours = a.sigle_cours AND
                               groupe_cours = a.grp_cours AND
                               no_employe = c.no_emp) AS commentaire_ens,
                           (SELECT ltrim(rtrim(CONVERT(varchar(MAX),commentaire))) as commentaire
                            FROM BIQ_DIR_COMMENTAIRE
                            WHERE
                               no_session = a.no_session AND
                               sigle_cours = a.sigle_cours AND
                               groupe_cours = a.grp_cours AND
                               no_employe = c.no_emp) AS commentaire_dir
              FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_PARTAGE_EVA_GRP_COURS b, BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d
              WHERE
                a.no_session = '$no_session' AND
                a.no_session = b.no_session AND
                b.code_module_cible = '$code_module' AND
                a.code_module = b.code_module_resp AND
                a.sigle_cours = '$sigle_cours' AND
                a.grp_cours = '$grp_cours' AND
                a.sigle_cours = b.sigle_cours AND
                a.grp_cours = b.grp_cours AND
                a.sigle_cours = c.sigle_cours AND
                a.grp_cours = c.grp_cours AND
                a.no_session = c.no_session AND
                a.no_questionnaire = '$no_questionnaire' AND
                a.no_version_questionnaire = '$no_version_questionnaire' AND
                a.no_questionnaire = c.no_questionnaire AND
                a.no_version_questionnaire = c.no_version_questionnaire AND
                c.etat_examen = 'A' AND
                c.no_examen = d.no_examen AND
                d.nbr_points_accordes > 0
              GROUP BY a.sigle_cours,a.grp_cours,a.titre_cours,
                    a.code_module,a.code_lieu,
                    a.desc_lieu,a.no_questionnaire,a.no_version_questionnaire,
                    c.no_emp,c.nom_emp,c.prenom_emp,a.no_session
              ORDER BY nom";

   }
   
	 $connexion->executeSql($rqt);
	 $x = 0;
	 while ($connexion->recordSuivant()) 
	 {	
		  $ret[$x]["no_emp"] = $connexion->Record["no_emp"];
		  $ret[$x]["nom"] = $connexion->Record["nom"];
		  $ret[$x]["nom"] = ucwords(strtolower($ret[$x]["nom"]));
		  $ret[$x]["commentaire_ens"] = stripslashes($connexion->Record["commentaire_ens"]);
          $ret[$x]["commentaire_dir"] = stripslashes($connexion->Record["commentaire_dir"]);
		  $ret[$x]["moyenne"] = $connexion->Record["moyenne"];
		  $ret[$x]["ecart_type"] = $connexion->Record["ecart_type"];
		  $x++;
	};
	
	return $ret;
}

/* getMoyenneProgrammeEval

 Calcul la moyenne et l'écart type total pour un
 programme à une session

 Ramène l'informations suivantes

    - code_prog : code de programme à évaluer
    - cycle_prog : cycle du programme à évaluer
    - code_module : le code de module du programme
    - moyenne : La moyenne du programme
    - ecart_type : L'écart type du programme

 Demandé par : 

        evaw022b.html
        evaw031c.html
        rappdf_evaw011b.html
        rappdf_evaw022b.html
        rappdf_evaw031C.html

  Paramêtre:

   $connexion : connexion à une BD (objet)
   $no_session, 
   $code_prog, 
   $no_version_prog, 
   $no_questionnaire


Requête modifiée le 24 août en fonction des cours orphelins(sans programme). Dans le cas ou le programme
est = % le cours est sans programme. il faut aller chercher la diférence dans la bd BIQ. Ce
qui est dans la table BIQ_QUESTIONNAIRE_COURS pour un module et n'est pas dans la table
BIQ_PROGRAMME_QUESTIONNAIRE_COURS.


Guy Tremblay


*/
                       
function getMoyenneProgrammeEval($connexion,$no_session,$code_prog, 
                                 $no_version_prog,$code_module,$no_questionnaire)
{

   $no_version_questionnaire 	= getDerniereVersionQuestionnaire($no_questionnaire);
   if (trim($code_prog) != "%" && trim($code_prog) != "*")
   {
      $rqt = "SELECT DISTINCT b.code_prog,b.cycle_prog,
          a.code_module,
          ROUND(AVG(d.nbr_points_accordes),2) AS moyenne,ROUND(STDEVP(d.nbr_points_accordes),2) AS ecart_type
          FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_PROGRAMME_QUESTIONNAIRE_COURS b,BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d
          WHERE
            a.no_session = '$no_session' AND
            b.code_prog = '$code_prog' AND
            a.sigle_cours = b.sigle_cours AND
            a.grp_cours = b.grp_cours AND
            a.no_session = b.no_session AND
            a.code_module = b.code_module AND
            a.sigle_cours = c.sigle_cours AND
            a.grp_cours = c.grp_cours AND
            a.no_session = c.no_session AND
            a.no_questionnaire = '$no_questionnaire' AND
            a.no_version_questionnaire = '$no_version_questionnaire' and
            a.no_questionnaire = c.no_questionnaire AND
            a.no_version_questionnaire = c.no_version_questionnaire AND
            c.etat_examen = 'A' AND
            c.no_examen = d.no_examen AND
            d.nbr_points_accordes > 0
          GROUP BY b.code_prog,b.cycle_prog,
                   a.code_module,a.no_questionnaire,a.no_version_questionnaire";
   }
   elseif (trim($code_prog) == "%")
   {
/** Cours sans programme **/
      $rqt = "SELECT DISTINCT '%' AS code_prog,'%' AS cycle_prog,a.code_module,
              ROUND(AVG(d.nbr_points_accordes),2) AS moyenne,ROUND(STDEVP(d.nbr_points_accordes),2) AS ecart_type
              FROM BIQ_QUESTIONNAIRE_COURS a,BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d
              WHERE
                 CONCAT(a.sigle_cours,a.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                       FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                       WHERE
                                                          no_session = a.no_session AND
                                                          code_module = a.code_module) AND
                 a.no_session = '$no_session' AND
                 a.code_module = '$code_module' AND
                 a.sigle_cours = c.sigle_cours AND
                 a.grp_cours = c.grp_cours AND
                 a.no_session = c.no_session AND
                 a.no_questionnaire = '$no_questionnaire' AND
                 a.no_version_questionnaire = '$no_version_questionnaire' AND
                 a.no_questionnaire = c.no_questionnaire AND
                 a.no_version_questionnaire = c.no_version_questionnaire AND
                 c.etat_examen = 'A' AND
                 c.no_examen = d.no_examen AND
                 d.nbr_points_accordes > 0
               GROUP BY a.code_module,a.no_questionnaire,a.no_version_questionnaire";
   }
   else
   {
/** Cours partagés **/
      $rqt = "SELECT DISTINCT '*' AS code_prog,'%' AS cycle_prog,a.code_module,
              ROUND(AVG(d.nbr_points_accordes),2) AS moyenne,ROUND(STDEVP(d.nbr_points_accordes),2) AS ecart_type
              FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_PARTAGE_EVA_GRP_COURS b, BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d
              WHERE
                 a.no_session = '$no_session' AND
                 a.no_session = b.no_session AND
                 a.code_module = b.code_module_resp AND
                 a.sigle_cours = b.sigle_cours AND
                 a.grp_cours = b.grp_cours AND
                 b.code_module_cible = '$code_module' AND
                 a.sigle_cours = c.sigle_cours AND
                 a.grp_cours = c.grp_cours AND
                 a.no_session = c.no_session AND
                 a.no_questionnaire = '$no_questionnaire' AND
                 a.no_version_questionnaire = '$no_version_questionnaire' AND
                 a.no_questionnaire = c.no_questionnaire AND
                 a.no_version_questionnaire = c.no_version_questionnaire AND
                 c.etat_examen = 'A' AND
                 c.no_examen = d.no_examen AND
                 d.nbr_points_accordes > 0
               GROUP BY a.code_module,a.no_questionnaire,a.no_version_questionnaire";
   }
	 $connexion->executeSql($rqt);
	 $ret = array();

	 while ($connexion->recordSuivant())
		$ret = $connexion->Record;

	return $ret;

}

/* getMoyenneModuleEval

 Calcul la moyenne et l'écart type total pour un regroupement de 
 programme à une session

 Ramène l'informations suivantes

    - moyenne : La moyenne pour une dimension à un regroupement de programme
    - ecart_type : L'écart type pour une dimension à un regroupement de programme

 Demandé par : 

        evaw011b.html
        evaw031c.html

  Paramêtre:

   $connexion : connexion à une BD (objet)
   $no_session, 
   $code_module,
   $no_questionnaire

*/

function getMoyenneModuleEval($connexion,$no_session, $code_module,$no_questionnaire)
{

    $no_version_questionnaire 	= getDerniereVersionQuestionnaire($no_questionnaire);

	$rqt = "
	    SELECT DISTINCT ROUND(AVG(beq.nbr_points_accordes),2) AS moyenne, ROUND(STDEVP(beq.nbr_points_accordes),2) AS ecart_type
        FROM BIQ_QUESTIONNAIRE_COURS bqc 
        INNER JOIN BIQ_EXAMEN be ON 
            bqc.no_session = be.no_session AND
            bqc.sigle_cours = be.sigle_cours AND 
            bqc.grp_cours = be.grp_cours AND 
            bqc.no_questionnaire = be.no_questionnaire AND 
            bqc.no_version_questionnaire = be.no_version_questionnaire AND 
            be.etat_examen = 'A'  
        INNER JOIN BIQ_EXAMEN_QUESTION beq ON      
            be.no_examen = beq.no_examen AND 
            beq.nbr_points_accordes > 0         
        WHERE
            bqc.code_module = '$code_module' AND
            bqc.no_session = '$no_session' AND
            bqc.no_questionnaire = '$no_questionnaire' AND 
            bqc.no_version_questionnaire = '$no_version_questionnaire'
        GROUP BY bqc.code_module";

	$connexion->executeSql($rqt);
	$ret = array();

	while ($connexion->recordSuivant())
		$ret = $connexion->Record;
	return $ret;
}


/* getMoyenneEcartSectionProgrammeEval

 Donne le nombre de répondants et calcul la moyenne et 
 l'écart type total d'une dimension  pour un regroupement de 
 programme à une session

 Ramène l'informations suivantes

    - nb_repondant : Nombre de répondants totals au programme.
    - moyenne : La moyenne pour une dimension pour un programme
    - ecart_type : L'écart type pour une dimension pour un programme

 Demandé par : 

        evaw031C.html
        rappdf_evaw031C.html

  Paramêtre:

   $connexion : connexion à une BD (objet)
   $no_session, 
   $code_module,
   $no_questionnaire,
   $no_version_questionnaire,
   $no_version_question,
   $no_section,
   $no_version_section,
   $code_prog
   variable_context : La variable de context sert principalement pour les cours orphelins et
                      prévoir d'ou la demande de fonction provient. Si elle arrive des 
                      rapports du regroupement de programmes et que c'est un cours orphelin
                      alors :
                         code_prog = % et 
                         variable contexte = 1 ou true. 
                           
                      Si elle arrive des demandes de consultation des professeurs le code de
                      programme et les cours orphelin n'ont pas d'importance alors
                         code_prog = % et 
                         variable contexte = "" ou false. Guy Tremblay

Requête modifiée le 24 août en fonction des cours orphelins(sans programme). Dans le cas ou le programme
est = % le cours est sans programme. il faut aller chercher la diférence dans la bd BIQ. Ce
qui est dans la table BIQ_QUESTIONNAIRE_COURS pour un module et n'est pas dans la table
BIQ_PROGRAMME_QUESTIONNAIRE_COURS.


Guy Tremblay

*/


function getMoyenneEcartSectionProgrammeEval($connexion,$no_session, $code_module,
                                             $no_questionnaire,$no_version_questionnaire,
                                             $no_section,$no_version_section,$code_prog,
                                             $variable_context="")
{

   $from_where_clause = "FROM BIQ_EXAMEN a,BIQ_EXAMEN_QUESTION b,BIQ_SECTION_QUESTION c,BIQ_QUESTIONNAIRE_COURS d,
                              BIQ_PROGRAMME_QUESTIONNAIRE_COURS e
                         WHERE
                            e.code_prog = '$code_prog' AND
                            e.no_session = d.no_session AND
                            e.sigle_cours = d.sigle_cours AND
                            e.grp_cours = d.grp_cours AND   
                            e.code_module = d.code_module AND
                            d.code_module = '$code_module' AND 
                            a.no_session = '$no_session'  AND 
                            a.no_session = d.no_session AND
                            a.sigle_cours = d.sigle_cours AND
                            a.grp_cours = d.grp_cours AND
                            a.etat_examen = 'A' AND
                            a.no_questionnaire = '$no_questionnaire' AND
                            a.no_version_questionnaire = '$no_version_questionnaire' AND
                            a.no_questionnaire = d.no_questionnaire  AND
                            a.no_version_questionnaire = d.no_version_questionnaire AND
                            b.nbr_points_accordes > 0 AND 
                            a.no_examen = b.no_examen AND
                            c.no_question = b.no_question AND
                            c.no_version_question = b.no_version_question AND
                            c.no_section = '$no_section' AND
                            c.no_version_section = '$no_version_section'
                         GROUP BY e.code_prog,e.nom_long_pro,e.no_version_prog";

   if ((trim($code_prog) == "%" || trim($code_prog) == "") && $variable_context)
   {
      $from_where_clause = "FROM BIQ_EXAMEN a,BIQ_EXAMEN_QUESTION b,BIQ_SECTION_QUESTION c,BIQ_QUESTIONNAIRE_COURS d
                            WHERE
                               CONCAT(d.sigle_cours,d.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                                         FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                                         WHERE
                                                                            no_session = d.no_session AND
                                                                            code_module = d.code_module) AND
                               d.code_module = '$code_module' AND 
                               a.no_session = '$no_session'  AND 
                               a.no_session = d.no_session AND
                               a.sigle_cours = d.sigle_cours AND
                               a.grp_cours = d.grp_cours AND
                               a.etat_examen = 'A' AND
                               a.no_questionnaire = '$no_questionnaire' AND
                               a.no_version_questionnaire = '$no_version_questionnaire' AND
                               a.no_questionnaire = d.no_questionnaire  AND
                               a.no_version_questionnaire = d.no_version_questionnaire AND
                               b.nbr_points_accordes > 0 AND 
                               a.no_examen = b.no_examen AND
                               c.no_question = b.no_question AND
                               c.no_version_question = b.no_version_question AND
                               c.no_section = '$no_section' AND
                               c.no_version_section = '$no_version_section'
                            GROUP BY d.code_module";
   }
   $rqt = "SELECT COUNT(DISTINCT b.no_examen)AS nb_repondant,ROUND(AVG(b.nbr_points_accordes),2) AS moyenne,
           ROUND(STDEVP(b.nbr_points_accordes),2) AS ecart_type
           $from_where_clause";


	$connexion->executeSql($rqt);
	$ret = array();

	while ($connexion->recordSuivant())
		$ret = $connexion->Record;
	return $ret;
}

/* getMoyenneEcartSectionModuleEval

 Donne le nombre de répondants et calcul la moyenne et 
 l'écart type total d'une dimension  pour un regroupement de 
 programme à une session

 Ramène l'informations suivantes

    - nb_repondant : Nombre de répondants totals à un regroupement de programme.
    - moyenne : La moyenne pour une dimension à un regroupement de programme
    - ecart_type : L'écart type pour une dimension à un regroupement de programme

 Demandé par : 

        evaw011b.html

  Paramêtre:

   $connexion : connexion à une BD (objet)
   $no_session, 
   $code_module,
   $no_questionnaire,
   $no_version_questionnaire,
   $no_version_question,
   $no_section,
   $no_version_section

*/
function getMoyenneEcartSectionModuleEval($connexion,$no_session, $code_module,$no_questionnaire,
                                     $no_version_questionnaire,$no_version_question,
                                     $no_section,$no_version_section)
{

   $rqt = "SELECT COUNT(DISTINCT b.no_examen)AS nb_repondant,ROUND(AVG(b.nbr_points_accordes),2) AS moyenne,
           ROUND(STDEVP(b.nbr_points_accordes),2) AS ecart_type
           FROM BIQ_EXAMEN a,BIQ_EXAMEN_QUESTION b,BIQ_SECTION_QUESTION c,BIQ_QUESTIONNAIRE_COURS d
           WHERE
             d.code_module = '$code_module' AND 
             a.no_session = '$no_session'  AND 
             a.no_session = d.no_session AND
             a.sigle_cours = d.sigle_cours AND
             a.grp_cours = d.grp_cours AND
             a.etat_examen = 'A' AND
             a.no_questionnaire = '$no_questionnaire' AND
             a.no_version_questionnaire = '$no_version_questionnaire' AND
             a.no_questionnaire = d.no_questionnaire  AND
             a.no_version_questionnaire = d.no_version_questionnaire AND
             b.nbr_points_accordes > 0 AND 
             a.no_examen = b.no_examen AND
             c.no_question = b.no_question AND
             c.no_version_question = b.no_version_question AND
             c.no_section = '$no_section' AND
             c.no_version_section = '$no_version_section'";


	$connexion->executeSql($rqt);
	$ret = array();

	while ($connexion->recordSuivant())
		$ret = $connexion->Record;
	return $ret;
}

/* getMoyenneEcartSectionInstitEval 

 Donne le nombre de répondants institutionnels et calcul la moyenne et 
 l'écart type total d'une dimension pour l'institution à un trimestre

 Rammène l'informations suivantes

    - nb_repondant : Nombre de répondants totals pour une dimension niveau institutionnelle
    - moyenne : La moyenne institutionnelle pour une dimension
    - ecart_type : L'écart type institutionnelle pour une dimension

 Demandé par : 

        evaw011b.html

  Paramêtre:

   $connexion : connexion à une BD (objet)
   $no_session,
   $no_questionnaire,
   $no_version_questionnaire,
   $no_version_question,
   $no_section,
   $no_version_section

*/

function getMoyenneEcartSectionInstitEval($connexion,$no_session,$no_questionnaire,
                                     $no_version_questionnaire,$no_version_question,
                                     $no_section,$no_version_section)
{

   $rqt = "SELECT COUNT(DISTINCT b.no_examen)AS nb_repondant,ROUND(AVG(b.nbr_points_accordes),2) AS moyenne,
           ROUND(STDEVP(b.nbr_points_accordes),2) AS ecart_type
           FROM BIQ_EXAMEN a,BIQ_EXAMEN_QUESTION b,BIQ_SECTION_QUESTION c
           WHERE
             a.no_session = '$no_session'  AND 
             a.etat_examen = 'A' AND
             a.no_questionnaire = '$no_questionnaire' AND
             a.no_version_questionnaire = '$no_version_questionnaire' AND
             b.nbr_points_accordes > 0 AND 
             a.no_examen = b.no_examen AND
             c.no_question = b.no_question AND
             c.no_version_question = b.no_version_question AND
             c.no_section = '$no_section' AND
             c.no_version_section = '$no_version_section'";

	$connexion->executeSql($rqt);
	$ret = array();

	while ($connexion->recordSuivant())
		$ret = $connexion->Record;
	return $ret;
}


/* getMoyenneInstitutionSessionEVA 

Calcul la moyenne et l'écart type total pour l'institution pour une session

 Ramène l'informations suivantes

    - moyenne : La moyenne institutionnelle
    - ecart_type : L'écart type institutionnelle

 Demandé par : 
        evaw011b.html
        evaw022b.html
        evaw031a.html
        evaw031c.html

  Paramêtre:
   $connexion : connexion à une BD (objet)
   $session : trimsetre (string)
   $no_questionnaire

*/


function getMoyenneInstitutionSessionEVA($connexion,$no_session, $no_questionnaire)
{
   $no_version_questionnaire 	= getDerniereVersionQuestionnaire($no_questionnaire);

   $rqt = "SELECT DISTINCT 
                  ROUND(AVG(d.nbr_points_accordes),2) AS moyenne,
                  ROUND(STDEVP(d.nbr_points_accordes),2) AS ecart_type
           FROM BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d
           WHERE
                 c.no_session = '$no_session' AND
                 c.no_questionnaire = '$no_questionnaire' AND 
                 c.no_version_questionnaire = '$no_version_questionnaire' AND
                 c.no_examen = d.no_examen AND
                 c.etat_examen = 'A' AND
                 c.no_examen = d.no_examen AND
                 d.nbr_points_accordes > 0
           GROUP BY c.no_questionnaire,c.no_version_questionnaire";

	$connexion->executeSql($rqt);
	$ret = array();

	while ($connexion->recordSuivant())
		$ret = $connexion->Record;

	return $ret;
}

/* getStatQuestionEVA

 Calcul les statistiques suivantes pour une question par programme et par module

 Ramène l'informations suivantes

    - no_question : Numéro de question
    - no_ordre_question : Le numéro de séquence de la question
    - question : La question
    - moyenne : La moyenne des points accordés à une question pour un programme
    - ecart_type : L'écart type d'une question pour un programme
    - moyenne_module : La moyenne d'une question pour un regroupement de programme
    - ecart_type_module : La moyenne d'une question pour un regroupement de programme
    - moyenne_uqac : La moyenne d'une question pour l'institution (UQAC)
    - ecart_type_uqac : La moyenne d'une question pour l'institution (UQAC)

  Demandé par :
        evaw011b.html
        evaw031c.html

  Paramêtre:
   $connexion : connexion à une BD (objet)
   $no_question
   $no_version_question
   $session : trimsetre (string)
   $code_prog
   $no_questionnaire
   $no_version_questionnaire
   $no_section
   $no_version_section
   $code_module
   variable_context : La variable de context sert principalement pour les cours orphelins et
                      prévoir d'ou la demande de fonction provient. Si elle arrive des 
                      rapports du regroupement de programmes et que c'est un cours orphelin
                      alors :
                         code_prog = % et 
                         variable contexte = 1 ou true. 
                           
                      Si elle arrive des demandes de consultation des professeurs le code de
                      programme et les cours orphelin n'ont pas d'importance alors
                         code_prog = % et 
                         variable contexte = "" ou false. Guy Tremblay

Requête modifiée le 24 août en fonction des cours orphelins(sans programme). Dans le cas ou le programme
est = % le cours est sans programme. il faut aller chercher la diférence dans la bd BIQ. Ce
qui est dans la table BIQ_QUESTIONNAIRE_COURS pour un module et n'est pas dans la table
BIQ_PROGRAMME_QUESTIONNAIRE_COURS.


Guy Tremblay
*/

function getStatQuestionEVA($connexion,$no_question,$no_version_question, 
														            $no_session, $code_prog, $no_questionnaire,
														            $no_version_questionnaire,$no_section,
                                        $no_version_section,$code_module,$variable_context = "")
{

   $from_where_clause = "FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_PROGRAMME_QUESTIONNAIRE_COURS b,BIQ_EXAMEN c,
                         BIQ_EXAMEN_QUESTION d,BIQ_QUESTION e, BIQ_SECTION_QUESTION f
                         WHERE
                              a.no_session = '$no_session' AND
                              a.code_module like '$code_module' AND
                              b.code_prog like '$code_prog' AND
                              a.sigle_cours = b.sigle_cours AND
                              a.grp_cours = b.grp_cours AND
                              a.no_session = b.no_session AND
                              a.code_module = b.code_module AND
                              a.sigle_cours = c.sigle_cours AND
                              a.grp_cours = c.grp_cours AND
                              a.no_session = c.no_session AND
                              a.no_questionnaire = '$no_questionnaire' AND
                              a.no_version_questionnaire = '$no_version_questionnaire' AND
                              d.no_question = '$no_question' AND
                              d.no_version_question = '$no_version_question' AND
                              a.no_questionnaire = c.no_questionnaire AND
                              a.no_version_questionnaire = c.no_version_questionnaire AND
                              c.etat_examen = 'A' AND
                              c.no_examen = d.no_examen AND
                              d.no_question = e.no_question AND
                              d.no_version_question = e.no_version_question AND
                              d.nbr_points_accordes > 0 AND
                              e.etat_question = 'A' AND
                              e.no_question = f.no_question AND
                              e.no_version_question = f.no_version_question AND
                              f.no_section = '$no_section' AND
                              f.no_version_section = '$no_version_section'
                            group by d.no_question,f.no_ordre_question,e.question,a.no_session,a.no_questionnaire,a.no_version_questionnaire,c.etat_examen,e.no_question,e.no_version_question";

   if (trim($code_prog) == "%" && $variable_context)
   {
      $from_where_clause = "FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_EXAMEN c,
                                 BIQ_EXAMEN_QUESTION d,BIQ_QUESTION e, BIQ_SECTION_QUESTION f
                            WHERE
                              CONCAT(a.sigle_cours,a.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                                FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                                WHERE
                                                                  no_session = a.no_session AND
                                                                  code_module = a.code_module) AND
                              a.no_session = '$no_session' AND
                              a.code_module like '$code_module' AND
                              a.sigle_cours = c.sigle_cours AND
                              a.grp_cours = c.grp_cours AND
                              a.no_session = c.no_session AND
                              a.no_questionnaire = '$no_questionnaire' AND
                              a.no_version_questionnaire = '$no_version_questionnaire' AND
                              d.no_question = '$no_question' AND
                              d.no_version_question = '$no_version_question' AND
                              a.no_questionnaire = c.no_questionnaire AND
                              a.no_version_questionnaire = c.no_version_questionnaire AND
                              c.etat_examen = 'A' AND
                              c.no_examen = d.no_examen AND
                              d.no_question = e.no_question AND
                              d.no_version_question = e.no_version_question AND
                              d.nbr_points_accordes > 0 AND
                              e.etat_question = 'A' AND
                              e.no_question = f.no_question AND
                              e.no_version_question = f.no_version_question AND
                              f.no_section = '$no_section' AND
                              f.no_version_section = '$no_version_section'
                            group by d.no_question,f.no_ordre_question,e.question,a.no_session,a.no_questionnaire,a.no_version_questionnaire,c.etat_examen,e.no_question,e.no_version_question";
   }

   elseif (trim($code_prog) == "*")
   {

      $from_where_clause = "FROM BIQ_QUESTIONNAIRE_COURS a, BIQ_PARTAGE_EVA_GRP_COURS b,
                                 BIQ_EXAMEN c,BIQ_EXAMEN_QUESTION d,BIQ_QUESTION e, 
                                 BIQ_SECTION_QUESTION f 
                            WHERE 
                               b.code_module_cible LIKE '$code_module' AND
                               a.no_session = '$no_session' AND
                               a.sigle_cours = b.sigle_cours AND
                               a.grp_cours = b.grp_cours AND
                               a.no_session = b.no_session AND
                               a.sigle_cours = c.sigle_cours AND
                               a.grp_cours = c.grp_cours AND
                               a.no_session = c.no_session AND
                               a.no_questionnaire = '$no_questionnaire' AND
                               a.no_version_questionnaire = '$no_version_questionnaire' AND
                               d.no_question = '$no_question' AND
                               d.no_version_question = '$no_version_question' AND
                               a.no_questionnaire = c.no_questionnaire AND
                               a.no_version_questionnaire = c.no_version_questionnaire AND
                               c.etat_examen = 'A' AND
                               c.no_examen = d.no_examen AND
                               d.no_question = e.no_question AND
                               d.no_version_question = e.no_version_question AND
                               d.nbr_points_accordes > 0 AND
                               e.etat_question = 'A' AND
                               e.no_question = f.no_question AND
                               e.no_version_question = f.no_version_question AND
                               f.no_section = '$no_section' AND
                                f.no_version_section = '$no_version_section'
                             GROUP BY d.no_question,f.no_ordre_question,e.question,a.no_session,a.no_questionnaire,a.no_version_questionnaire,c.etat_examen,e.no_question,e.no_version_question";
   }
   $rqt = "SELECT DISTINCT d.no_question,f.no_ordre_question,e.question, 
                           ROUND(AVG(d.nbr_points_accordes),2) AS moyenne,
                           ROUND(STDEVP(d.nbr_points_accordes),2) AS ecart_type,
                (SELECT DISTINCT ROUND(AVG(i.nbr_points_accordes),2)            
                 FROM BIQ_QUESTIONNAIRE_COURS g, BIQ_EXAMEN h,
                      BIQ_EXAMEN_QUESTION i
                 WHERE
                    g.no_session = a.no_session AND
                    g.code_module = '$code_module' AND
                    g.sigle_cours = h.sigle_cours AND
                    g.grp_cours = h.grp_cours AND
                    g.no_session = h.no_session AND
                    g.no_questionnaire = a.no_questionnaire AND
                    g.no_version_questionnaire = a.no_version_questionnaire AND
                    g.no_questionnaire = h.no_questionnaire AND
                    g.no_version_questionnaire = h.no_version_questionnaire AND
                    h.etat_examen = c.etat_examen AND
                    h.no_examen = i.no_examen AND
                    i.no_question = e.no_question AND
                    i.no_version_question = e.no_version_question AND
                    i.nbr_points_accordes > 0) AS moyenne_module,
                (SELECT DISTINCT ROUND(STDEVP(i.nbr_points_accordes),2)            
                 FROM BIQ_QUESTIONNAIRE_COURS g, BIQ_EXAMEN h,
                      BIQ_EXAMEN_QUESTION i
                 WHERE
                    g.no_session = a.no_session AND
                    g.code_module = '$code_module' AND
                    g.sigle_cours = h.sigle_cours AND
                    g.grp_cours = h.grp_cours AND
                    g.no_session = h.no_session AND
                    g.no_questionnaire = a.no_questionnaire AND
                    g.no_version_questionnaire = a.no_version_questionnaire AND
                    g.no_questionnaire = h.no_questionnaire AND
                    g.no_version_questionnaire = h.no_version_questionnaire AND
                    h.etat_examen = c.etat_examen AND
                    h.no_examen = i.no_examen AND
                    i.no_question = e.no_question AND
                    i.no_version_question = e.no_version_question AND
                    i.nbr_points_accordes > 0) AS ecart_type_module,
                (SELECT DISTINCT ROUND(AVG(i.nbr_points_accordes),2)            
                 FROM BIQ_QUESTIONNAIRE_COURS g, BIQ_EXAMEN h,
                      BIQ_EXAMEN_QUESTION i
                 WHERE
                    g.no_session = a.no_session AND
                    g.sigle_cours = h.sigle_cours AND
                    g.grp_cours = h.grp_cours AND
                    g.no_session = h.no_session AND
                    g.no_questionnaire = a.no_questionnaire AND
                    g.no_version_questionnaire = a.no_version_questionnaire AND
                    g.no_questionnaire = h.no_questionnaire AND
                    g.no_version_questionnaire = h.no_version_questionnaire AND
                    h.etat_examen = c.etat_examen AND
                    h.no_examen = i.no_examen AND
                    i.no_question = e.no_question AND
                    i.no_version_question = e.no_version_question AND
                    i.nbr_points_accordes > 0) AS moyenne_uqac,
                (SELECT DISTINCT ROUND(STDEVP(i.nbr_points_accordes),2)            
                 FROM BIQ_QUESTIONNAIRE_COURS g, BIQ_EXAMEN h,
                      BIQ_EXAMEN_QUESTION i
                 WHERE
                    g.no_session = a.no_session AND
                    g.sigle_cours = h.sigle_cours AND
                    g.grp_cours = h.grp_cours AND
                    g.no_session = h.no_session AND
                    g.no_questionnaire = a.no_questionnaire AND
                    g.no_version_questionnaire = a.no_version_questionnaire AND
                    g.no_questionnaire = h.no_questionnaire AND
                    g.no_version_questionnaire = h.no_version_questionnaire AND
                    h.etat_examen = c.etat_examen AND
                    h.no_examen = i.no_examen AND
                    i.no_question = e.no_question AND
                    i.no_version_question = e.no_version_question AND
                    i.nbr_points_accordes > 0) AS ecart_type_uqac                           
             $from_where_clause";

	$connexion->executeSql($rqt);
	$ret = array();
	

	while ($connexion->recordSuivant())
		$ret = $connexion->Record;
	return $ret;
}


/* ActCommandeProgModInst

 Compte le nombre d'activités commandées pour une évaluation pour un programme,son module et
 l'institution

 Ramène l'informations suivantes

    - actv_commande_prog : Nombre d'activités commandés pour le programme
    - actv_commande_mod : Nombre d'activités commandés pour le module
    - actv_commande_inst : Nombre d'activités commandés pour l'institution

  Demandé par :
        evaw031c.html
        rappdf_evaw011b.html
        rappdf_evaw022b.html
        rappdf_evaw031C.html
        rappdf_evaw011a.html

  Paramêtre:
   $connexion : connexion à une BD (objet)
   no_session,
   code_module,
   code_prog,
   cycle_prog,$no_questionnaire
   variable_context : La variable de context sert principalement pour les cours orphelins et
                      prévoir d'ou la demande de fonction provient. Si elle arrive des 
                      rapports du regroupement de programmes et que c'est un cours orphelin
                      alors :
                         code_prog = % et 
                         variable contexte = 1 ou true. 
                           
                      Si elle arrive des demandes de consultation des professeurs le code de
                      programme et les cours orphelin n'ont pas d'importance alors
                         code_prog = % et 
                         variable contexte = "" ou false. Guy Tremblay

Requête modifiée le 24 août en fonction des cours orphelins(sans programme). Dans le cas ou le programme
est = % le cours est sans programme. il faut aller chercher la diférence dans la bd BIQ. Ce
qui est dans la table BIQ_QUESTIONNAIRE_COURS pour un module et n'est pas dans la table
BIQ_PROGRAMME_QUESTIONNAIRE_COURS.


Guy Tremblay

*/

function ActCommandeProgModInst($connexion,$no_session,$code_module,$code_prog,
                                $cycle_prog,$no_questionnaire,$variable_context="")
{
   $no_version_questionnaire 	= getDerniereVersionQuestionnaire($no_questionnaire);

   $from_where_clause = "FROM BIQ_QUESTIONNAIRE_COURS b,BIQ_PROGRAMME_QUESTIONNAIRE_COURS a
                         WHERE
                            a.code_prog like '$code_prog' AND
                            a.no_session = '$no_session' AND
                            a.code_module like '$code_module' AND
                            a.cycle_prog like '$cycle_prog' AND
                            a.sigle_cours = b.sigle_cours AND
                            a.grp_cours = b.grp_cours AND
                            a.no_session = b.no_session AND 
                            b.no_questionnaire = '$no_questionnaire' AND 
                            b.no_version_questionnaire = '$no_version_questionnaire'
                         GROUP BY code_prog,nom_long_pro,a.no_session";

   if (trim($code_prog) == "%" && $variable_context)
   {
      $from_where_clause = "FROM BIQ_QUESTIONNAIRE_COURS a
                            WHERE
                               CONCAT(a.sigle_cours,a.grp_cours) NOT IN (SELECT CONCAT(sigle_cours,grp_cours)
                                                                         FROM BIQ_PROGRAMME_QUESTIONNAIRE_COURS
                                                                         WHERE
                                                                            no_session = a.no_session AND
                                                                            code_module = a.code_module) AND
                               a.no_session = '$no_session' AND
                               a.code_module LIKE '$code_module' AND
                               a.no_questionnaire = '$no_questionnaire' AND 
                               a.no_version_questionnaire = '$no_version_questionnaire'
                            GROUP BY a.code_module,a.no_session";
   }

   if (trim($code_prog) == "*")
   {
      $from_where_clause = "FROM BIQ_QUESTIONNAIRE_COURS a,BIQ_PARTAGE_EVA_GRP_COURS b
                            WHERE
                               a.no_session = '$no_session' AND
                               a.no_session = b.no_session AND 
                               b.code_module_cible LIKE '$code_module' AND
                               a.no_questionnaire = '$no_questionnaire' AND 
                               CONCAT(a.sigle_cours, a.grp_cours) = CONCAT(b.sigle_cours, b.grp_cours) AND
                               a.no_version_questionnaire = '$no_version_questionnaire'
                            GROUP BY b.code_module_cible,a.no_session";
   }

   $rqt = "SELECT COUNT(DISTINCT CONCAT(a.sigle_cours, a.grp_cours)) AS actv_commande_prog,
       (SELECT COUNT(DISTINCT CONCAT(sigle_cours, grp_cours))
        FROM BIQ_QUESTIONNAIRE_COURS
        WHERE
           code_module = '$code_module' AND
           no_session = a.no_session AND
           no_questionnaire = '$no_questionnaire' AND
           no_version_questionnaire = '$no_version_questionnaire') AS actv_commande_mod,
       (SELECT COUNT(DISTINCT CONCAT(sigle_cours, grp_cours))
        FROM BIQ_QUESTIONNAIRE_COURS
        WHERE
           no_session = a.no_session AND
           no_questionnaire = '$no_questionnaire' AND
           no_version_questionnaire = '$no_version_questionnaire') AS actv_commande_inst
        $from_where_clause";

	$connexion->executeSql($rqt);

	$ret = array();

	while ($connexion->recordSuivant())
		$ret = $connexion->Record;

	return $ret;
}

/* calculer_moyenne_ecart_type_section

   Calcule la moyenne et l'écart_type pour une section ou dimension pour un cours groupe
   à un trimestre
   

 Ramène l'informations suivantes

    - nb_repondant : Nombre de répondant
    - moyenne : La moyenne de la dimension
    - ecart_type : l'écart_type de la dimension

  Demandé par :
        evaw011a.html
        evaw011b.html

  Paramêtre:
     ses, 
     sigle, 
     groupe, 
     no_emp, 
     no_question, 
     no_version_question, 
     no_questionnaire,
     no_version_questionnaire,
     no_section,
     no_version_section
*/

function calculer_moyenne_ecart_type_section($ses, $sigle, $groupe, $no_emp, $no_question, 
                                             $no_version_question,$no_questionnaire,
                                             $no_version_questionnaire,$no_section,
                                             $no_version_section)
{
	global $sigare_biq;


	$sql = "SELECT COUNT(b.no_examen)as nb_repondant,ROUND(AVG(b.nbr_points_accordes),2) AS moyenne,
                 ROUND(STDEVP(b.nbr_points_accordes),2) AS ecart_type
          FROM BIQ_EXAMEN a,BIQ_EXAMEN_QUESTION b,BIQ_SECTION_QUESTION c
          WHERE 
                   a.no_session = '$ses'  AND 
                   a.sigle_cours = '$sigle' AND 
                   a.grp_cours = '$groupe' AND 
                   a.etat_examen = 'A' AND
                   a.no_emp = '$no_emp' AND 
                   a.no_questionnaire = '$no_questionnaire' AND
                   a.no_version_questionnaire = '$no_version_questionnaire' AND
                   b.nbr_points_accordes > 0 AND 
                   a.no_examen = b.no_examen AND
                   c.no_question = b.no_question AND
                   c.no_version_question = b.no_version_question AND
                   c.no_section = '$no_section' AND
                   c.no_version_section = '$no_version_section'";
	$sigare_biq->executeSql($sql);
	if ($sigare_biq->recordSuivant())
  {
		$moyenne_ecart_type_section["ecart_type"] = $sigare_biq->Record["ecart_type"];
		$moyenne_ecart_type_section["moyenne"] = $sigare_biq->Record["moyenne"];
		$moyenne_ecart_type_section["nb_repondant"] = $sigare_biq->Record["nb_repondant"];
  }
	return $moyenne_ecart_type_section;
	
}


/* calculer_moyenne_ecart_type_questionnaire

Calcule la moyenne et l'écart_type pour un questionnaire complet dans un 
   cours groupe donnée à un trimestre
   

 Ramène l'informations suivantes

    - nb_repondant : Nombre de répondant
    - moyenne : La moyenne aux réponses du questionnaire
    - ecart_type : l'écart_type aux réponses du questionnaire

  Demandé par :
        evaw011a.html
        evaw011b.html

  Paramêtre:
     ses, 
     sigle, 
     groupe, 
     no_emp, 
     no_question, 
     no_version_question, 
     no_questionnaire,
     no_version_questionnaire,
     no_section,
     no_version_section
*/

function calculer_moyenne_ecart_type_questionnaire($ses, $sigle, $groupe, $no_emp ,$no_questionnaire,
                                                   $no_version_questionnaire)
{
	global $sigare_biq;

	$sql = "SELECT COUNT(b.no_examen)as nb_repondant,ROUND(AVG(b.nbr_points_accordes),2) AS moyenne,
                 ROUND(STDEVP(b.nbr_points_accordes),2) AS ecart_type
                 FROM BIQ_EXAMEN a,BIQ_EXAMEN_QUESTION b
                 WHERE 
                   a.no_session = '$ses'  AND 
                   a.sigle_cours = '$sigle' AND 
                   a.grp_cours = '$groupe' AND 
                   a.etat_examen = 'A' AND
                   a.no_emp = '$no_emp' AND 
                   a.no_questionnaire = '$no_questionnaire' AND
                   a.no_version_questionnaire = '$no_version_questionnaire' AND
                   b.nbr_points_accordes > 0 AND 
                   a.no_examen = b.no_examen";

	$sigare_biq->executeSql($sql);
	if ($sigare_biq->recordSuivant())
  {
		$moyenne_ecart_type_questionnaire["ecart_type"] = $sigare_biq->Record["ecart_type"];
		$moyenne_ecart_type_questionnaire["moyenne"] = $sigare_biq->Record["moyenne"];
		$moyenne_ecart_type_questionnaire["nb_repondant"] = $sigare_biq->Record["nb_repondant"];
  }
	return $moyenne_ecart_type_questionnaire;
	
}

/* calculer_moyenne_ecart_type

   Calcule la moyenne et l'écart_type pour une question dans un 
   cours groupe donnée à un trimestre
   

 Ramène l'informations suivantes

    - nb_repondant : Nombre de répondant
    - moyenne : La moyenne aux réponses du questionnaire
    - ecart_type : l'écart_type aux réponses du questionnaire

  Demandé par :
        evaw011a.html
        evaw011b.html

  Paramêtre:
      ses, 
      sigle,
      groupe, 
      no_emp,
      no_question,
      no_version_question,
      no_questionnaire,
      no_version_questionnaire

*/

function calculer_moyenne_ecart_type($ses, $sigle, $groupe, $no_emp, $no_question, $no_version_question,$no_questionnaire,$no_version_questionnaire)
{
	global $sigare_biq;

	$sql = "SELECT COUNT(b.no_examen)as nb_repondant,ROUND(AVG(b.nbr_points_accordes),2) AS moyenne,
          ROUND(STDEVP(b.nbr_points_accordes),2) AS ecart_type
          FROM BIQ_EXAMEN a,BIQ_EXAMEN_QUESTION b
          WHERE 
            a.no_session = '$ses'  AND 
            a.sigle_cours = '$sigle' AND 
            a.grp_cours = '$groupe' AND 
            a.etat_examen = 'A' AND
            a.no_emp = '$no_emp' AND 
            a.no_questionnaire = '$no_questionnaire' AND
            a.no_version_questionnaire = '$no_version_questionnaire' AND
            b.nbr_points_accordes > 0 AND 
            b.no_question = '$no_question' AND 
            b.no_version_question = '$no_version_question' AND
            a.no_examen = b.no_examen";

	$sigare_biq->executeSql($sql);
	if ($sigare_biq->recordSuivant())
  {
		$moyenne_ecart_type["ecart_type"] = $sigare_biq->Record["ecart_type"];
		$moyenne_ecart_type["moyenne"] = $sigare_biq->Record["moyenne"];
		$moyenne_ecart_type["nb_repondant"] = $sigare_biq->Record["nb_repondant"];
  }

	return $moyenne_ecart_type;
	
}

function getResultatFinalCours_EVA($connexion,$no_session,$sigle_cours,$grp_cours,$cdperm)
{
  $compte = 0;
  $rqt = "select count(distinct cdperm) as compte
          from est_inscrit
          where
             sigle_cours = '$sigle_cours' and
             grp_cours = '$grp_cours' and
             no_session = '$no_session' and
					   cdperm = '$cdperm' and
             resultat_crs in ('X','Y') and
             sta_ins in ('A','N')";

  $connexion->executeSql($rqt);
  if ($connexion->recordSuivant())
  {
     $compte = $connexion->Record["compte"];
  }

  return $compte;

}

function getStatutEnseignantEva($connexion,$no_session,$no_emp)
{
  $compte = 0;
  $rqt = "select distinct b.code_sta_ens,b.desc_sta_ens 
					from a_un_sta_ens a, statut_ens b
					where
   				   a.no_session = '$no_session' and
   					 a.no_emp = '$no_emp' and
   					 a.code_sta_ens = b.code_sta_ens";

  $connexion->executeSql($rqt);
  if ($connexion->recordSuivant())
  {
		 $statut_ens["code_sta_ens"] = $connexion->Record["code_sta_ens"];
     $statut_ens["desc_sta_ens"] = $connexion->Record["desc_sta_ens"];
  }
  else
  {
    $rqt = "select e.code_sta_ens,s.desc_sta_ens
						from employe e,statut_ens s
						where 
   							e.no_emp = '$no_emp' and
   							e.code_sta_ens = s.code_sta_ens";

    $connexion->executeSql($rqt);
    if ($connexion->recordSuivant())
    {
		   $statut_ens["code_sta_ens"] = $connexion->Record["code_sta_ens"];
       $statut_ens["desc_sta_ens"] = $connexion->Record["desc_sta_ens"];
    }
  }


  return $statut_ens;

}

function getQuestionnaire_var_context()
{
	global $sigare_biq;
	
	$rqtQuestionnaire = "SELECT no_quest_var_context,question_var_context
                       FROM BIQ_QUEST_VAR_CONTEXT
                       ORDER BY no_quest_var_context";

	$sigare_biq->executeSql($rqtQuestionnaire);

	$tableau_questionnaire = array();
  $i = 1;
	while($sigare_biq->recordSuivant())
  {
		$tableau_questionnaire[$i]["no_quest_var_context"] = $sigare_biq->Record["no_quest_var_context"];
		$tableau_questionnaire[$i]["question_var_context"] = $sigare_biq->Record["question_var_context"];
    $i++;
  }
	return $tableau_questionnaire;
}

function getReponsesQuestionnaire_var_context($no_quest_var_context,$no_session,$sigle_cours,$grp_cours,$no_emp)
{

	global $sigare_biq;
	
	$rqtRepQuestionnaire = "SELECT reponse_var_context
                       FROM BIQ_REPONSE_VAR_CONTEXT 
                       WHERE
                          no_session = '$no_session' and
                          no_quest_var_context = '$no_quest_var_context' and
												  sigle_cours = '$sigle_cours' and
												  grp_cours = '$grp_cours' and
													no_emp = '$no_emp'";

	$sigare_biq->executeSql($rqtRepQuestionnaire);
  $reponse_var_context = "";


	while($sigare_biq->recordSuivant())
  {
		$reponse_var_context = stripslashes($sigare_biq->Record["reponse_var_context"]);
  }
	return $reponse_var_context;
}


/* getPresenceSectionEvalue

 Permet de vérifier si une dimension a déjà fait l'objet d'une évaluation. Si
 le nombre de questions dans BIQ_SECTION_QUESTION correspond au nombre de questions dans 
 

 Ramène l'informations suivantes

    - present = 

  Demandé par :
        biqw017.html


  Paramêtre:
      no_section
      no_version_section
*/

function getPresenceSectionEvalue($no_section,$no_version_section)
{

	global $sigare_biq;
	
	$rqtRepQuestionnaire = "SELECT COUNT(DISTINCT bsq.no_question) AS nbr_question_evalue,
																	(SELECT nbr_questions 
                                   FROM BIQ_SECTION 
                                   WHERE 
                                     no_section = '$no_section' AND
                                     no_version_section = '$no_version_section') AS nbr_questions_section
													FROM BIQ_SECTION_QUESTION bsq, BIQ_EXAMEN_QUESTION bqe
													WHERE 
   													bsq.no_section = '$no_section' AND 
   													bsq.no_version_section = '$no_version_section' AND 
   													bsq.no_question = bqe.no_question AND 
   													bsq.no_version_question = bqe.no_version_question";

	$sigare_biq->executeSql($rqtRepQuestionnaire);

	while($sigare_biq->recordSuivant())
  {
		if ($sigare_biq->Record["nbr_questions_section"] == $sigare_biq->Record["nbr_questions_section"])
    {
       $present = true;
    }
  }
	return $present;
}


/* getHoraireLocal

 Donne la période horaire d'un cours-groupe
 

 Ramène l'informations suivantes

    - hre_deb_act : Heure de début
	  - hre_fin_act : Heure de fin
	  - no_local    : numéro de local
	  - jr_deb_act  : journée

  Demandé par :
        biqw013.html dans EVA


  Paramêtres:
      $no_session
      $sigle_cours
      $grp_cours
*/

function getHoraireLocal($no_session,$sigle_cours,$grp_cours)
{

	global $sigare;

  $rqtHoraireLocal = "select distinct hre_deb_act,hre_fin_act,no_local,jr_deb_act
                    from hor_activite
                    where
                       no_session = '$no_session' and
                       sigle_cours like '$sigle_cours' and
                       grp_cours = '$grp_cours'";	
			
	$sigare->executeSql($rqtHoraireLocal);

	while($sigare->recordSuivant())
  {
		$HoraireLocal["hre_deb_act"] = $sigare->Record["hre_deb_act"];
		$HoraireLocal["hre_fin_act"] = $sigare->Record["hre_fin_act"];
		$HoraireLocal["no_local"] = $sigare->Record["no_local"];
		$HoraireLocal["jr_deb_act"] = $sigare->Record["jr_deb_act"];
  }

	return $HoraireLocal;

}


/* getSigleCdpermEva

 Ramenne le code permanent d'un étudiant le numéro d'examen et le sigle de cours qu'il a évalué.
 

 Ramène l'informations suivantes

    - no_examen : le numéro de l'examen
	  - etat_examen : l'état de l'examen (terminé ou non)
	  - identification : L'équivalent du code permanent
	  - no_emp : Le matricule de l'employé
    - nom_prenom : Nom et prénom de l'employé
    - sigle_cours : Le sigle du cours
    - grp_cours : Le groupe cours

  Demandé par :
        biqw044.html dans EVA


  Paramêtres:
      $trimestre
      $cdperm
*/

function getSigleCdpermEva($cdperm,$trimestre)
{
	global $sigare_biq, $sigare;


/* Nous devons aller chercher tous les cours suivis par l'étudiant même ceux qu'il n'a pas évalués. Ainsi,
   les cours qui ne sont pas dans BIQ_EXAMEN apparaîtront dans la liste de cours pouvant être permutés*/

  $rqt = "SELECT sigle_cours,grp_cours
           FROM BIQ_REPARTITION_PROFIL
           WHERE
              cdperm = '$cdperm' AND
              session_est_inscrit = '$trimestre'";

	$sigare_biq->executeSql($rqt);

	$SigleCoursEmp = array();
	$SigleCoursCdperm = array();
  $j = 0;
	while($sigare_biq->recordSuivant())
  {
/* Pour aller chercher les infos des prof dont le cours groupes n'a pas été évalué par l'étudiant */
    $enseignants = getEnseignantsCours($sigare,$trimestre,$sigare_biq->Record["sigle_cours"],$sigare_biq->Record["grp_cours"]);  
    for($i = 0; $i < count($enseignants); $i++)
    {
       $SigleCoursEmp[$j]["no_emp"] = $enseignants[$i]["no_emp"];
       $SigleCoursEmp[$j]["nom"] = $enseignants[$i]["nom"];
       $SigleCoursEmp[$j]["sigle_cours"] = $sigare_biq->Record["sigle_cours"];
       $SigleCoursEmp[$j]["grp_cours"] = $sigare_biq->Record["grp_cours"];
       $j++;
    }   
  }

  $SigleCoursCdperm = array();
  $j=0;
  for($i = 0; $i < count($SigleCoursEmp); $i++)
  {
     $no_emp = $SigleCoursEmp[$i]["no_emp"];
     $sigle_cours = $SigleCoursEmp[$i]["sigle_cours"];
     $grp_cours = $SigleCoursEmp[$i]["grp_cours"];
     list($nom_emp,$prenom_emp) = split(",",trim($SigleCoursEmp[$i]["nom"]));
	   $rqt = "SELECT no_examen, etat_examen, no_emp,
                 nom_emp,prenom_emp,
                 sigle_cours,grp_cours,no_questionnaire,
                 no_version_questionnaire,date_ouverture,date_fermeture,
                 adresse_ip
           FROM BIQ_EXAMEN
           WHERE
              identification_personne = '$cdperm' AND
              no_session = '$trimestre' AND
              sigle_cours = '$sigle_cours' and
              grp_cours = '$grp_cours' and
              no_emp = '$no_emp'
          ORDER BY sigle_cours,no_examen";
	   $sigare_biq->executeSql($rqt);
     $present = false;
     while($sigare_biq->recordSuivant())
     {
/* On entre les cours ayant fait l'objet d'une évaluation donc présent dans
   BIQ_EXAMEN.
*/
		    $SigleCoursCdperm[$j]["no_examen"] = $sigare_biq->Record["no_examen"];
		    $SigleCoursCdperm[$j]["etat_examen"] = $sigare_biq->Record["etat_examen"];
		    $SigleCoursCdperm[$j]["no_emp"] = $sigare_biq->Record["no_emp"];
		    $SigleCoursCdperm[$j]["nom_emp"] = $sigare_biq->Record["nom_emp"];
		    $SigleCoursCdperm[$j]["prenom_emp"] = $sigare_biq->Record["prenom_emp"];
		    $SigleCoursCdperm[$j]["sigle_cours"] = $sigare_biq->Record["sigle_cours"];
		    $SigleCoursCdperm[$j]["grp_cours"] = $sigare_biq->Record["grp_cours"];
		    $SigleCoursCdperm[$j]["no_questionnaire"] = $sigare_biq->Record["no_questionnaire"];
		    $SigleCoursCdperm[$j]["no_version_questionnaire"] = $sigare_biq->Record["no_version_questionnaire"];
		    $SigleCoursCdperm[$j]["date_ouverture"] = $sigare_biq->Record["date_ouverture"];
		    $SigleCoursCdperm[$j]["date_fermeture"] = $sigare_biq->Record["date_fermeture"];
		    $SigleCoursCdperm[$j]["adresse_ip"] = $sigare_biq->Record["adresse_ip"];
        $present = true;
        $j++;
     }
/* On entre les cours n'ayant pas fait l'objet d'une évaluation donc absent dans
   BIQ_EXAMEN.
*/
     if (!$present)
     {
		    $SigleCoursCdperm[$j]["no_examen"] = 0;
		    $SigleCoursCdperm[$j]["etat_examen"] = "";
		    $SigleCoursCdperm[$j]["no_emp"] = $SigleCoursEmp[$i]["no_emp"];
		    $SigleCoursCdperm[$j]["nom_emp"] = $nom_emp;
		    $SigleCoursCdperm[$j]["prenom_emp"] = $prenom_emp;
		    $SigleCoursCdperm[$j]["sigle_cours"] = $SigleCoursEmp[$i]["sigle_cours"];
		    $SigleCoursCdperm[$j]["grp_cours"] = $SigleCoursEmp[$i]["grp_cours"];
		    $SigleCoursCdperm[$j]["no_questionnaire"] = "";
		    $SigleCoursCdperm[$j]["no_version_questionnaire"] = "";
		    $SigleCoursCdperm[$j]["date_ouverture"] = "";
		    $SigleCoursCdperm[$j]["date_fermeture"] = "";
		    $SigleCoursCdperm[$j]["adresse_ip"] = "";
        $j++;
     }

  }

	return $SigleCoursCdperm;
}
function getModulePartageEva()
{
	global $sigare;

  $rqtGetModulePartageEva = "SELECT distinct c.code_usager,c.nom_usager,c.uadm, d.nom_module
                             FROM tmvcateg a,tmvusgcateg b, tmvusager c, modules d
                             WHERE
                               TRIM(a.co_categ) = 'MODULE_Z_EVA' AND 
                               TRIM(a.co_categ) = TRIM(b.co_categ) and 
                               TRIM(b.code_usager) = TRIM(c.code_usager) AND
                               TRIM(c.uadm) != '' AND
                               TRIM(c.uadm) = TRIM(d.code_module) AND
                               TRIM(d.code_sta_mod) = 'A'
                             ORDER BY d.nom_module";

	$sigare->executeSql($rqtGetModulePartageEva);

	while ($sigare->recordSuivant())
  {
		$module[] = $sigare->Record;
  }

	return $module;
}


function getGrpCoursPartage($trimestre,$module_resp,$module_cible)
{
   global $sigare_biq;
   
   $i = 0;
   $rqt = "SELECT DISTINCT a.sigle_cours,a.grp_cours,a.titre_cours,
                           (SELECT COUNT(no_examen)
                           FROM BIQ_EXAMEN
                           WHERE
                              no_questionnaire = a.no_questionnaire AND
                              no_version_questionnaire = a.no_version_questionnaire AND
                              no_session = a.no_session AND
                              sigle_cours = a.sigle_cours AND
                              grp_cours = a.grp_cours AND
                              etat_examen = 'A'
                           GROUP BY sigle_cours,grp_cours,no_questionnaire,no_version_questionnaire) AS ayant_participe,
                           (SELECT DISTINCT CONCAT(nom_emp,', ',prenom_emp)
                           FROM BIQ_EXAMEN
                           WHERE
                              no_questionnaire = a.no_questionnaire AND
                              no_version_questionnaire = a.no_version_questionnaire AND
                              no_session = a.no_session AND
                              sigle_cours = a.sigle_cours AND
                              grp_cours = a.grp_cours AND
                              etat_examen = 'A'
                           GROUP BY sigle_cours,grp_cours,no_questionnaire,no_version_questionnaire) AS nom_prenom,
                           (SELECT COUNT(DISTINCT sigle_cours) 
                            FROM BIQ_PARTAGE_EVA_GRP_COURS
                            WHERE
                              no_session = a.no_session AND
                              sigle_cours = a.sigle_cours AND
                              grp_cours = a.grp_cours AND
                              code_module_resp = '$module_resp' AND
                              code_module_cible = '$module_cible') AS grp_cours_partage
           FROM BIQ_QUESTIONNAIRE_COURS a
           WHERE
              a.no_session = '$trimestre' AND
              a.code_module = '$module_resp' and
              a.sigle_cours IN (SELECT sigle_cours
                                FROM BIQ_EXAMEN 
                                WHERE
                                  sigle_cours = a.sigle_cours AND
                                  grp_cours = a.grp_cours AND
                                  no_session = a.no_session)
           ORDER BY sigle_cours,grp_cours";

	 $sigare_biq->executeSql($rqt);
	 while ($sigare_biq->recordSuivant())
   {
		 $GrpCoursPartage[$i]["sigle_cours"] = $sigare_biq->Record["sigle_cours"];
		 $GrpCoursPartage[$i]["grp_cours"] = $sigare_biq->Record["grp_cours"];
		 $GrpCoursPartage[$i]["titre_cours"] = $sigare_biq->Record["titre_cours"];
		 $GrpCoursPartage[$i]["ayant_participe"] = $sigare_biq->Record["ayant_participe"];
		 $GrpCoursPartage[$i]["nom_prenom"] = $sigare_biq->Record["nom_prenom"];
		 $GrpCoursPartage[$i]["grp_cours_partage"] = $sigare_biq->Record["grp_cours_partage"];

#echo "grp_cours_partage = " . $GrpCoursPartage[$i]["grp_cours_partage"] . "<br>";

     $i++;
   }

   return $GrpCoursPartage;
}

//Sert à décoder les URL, encoder avec base64_encode
function base64_param($param)
{
	$param_tmp = base64_decode($param);
                
     $tabParam  = explode("&", $param_tmp);

	Foreach($tabParam as $value) 
	{
		$tmp = explode("=", $value);
          $_GET[$tmp[0]] = $tmp[1];
	}
}
?>