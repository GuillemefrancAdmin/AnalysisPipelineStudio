<?
/***********************************************************************************************************************
	
  Dossier Sigare
 
  $RCSfile: fonctions_sigare.inc,v $
  $Revision: 1.19 $
  $Date: 2010/06/03 15:13:04 $
 
  @author Service des technologies de l'information 2009
  @copyright Service des technologies de l'information 2009
                                                                                                                                
  Description: Fonctions génériques à l'ensemble du système sigare

  Modification: 

************************************************************************************************************************/

//******************************************************************************
// Fonctions sur les paramètres
//******************************************************************************

//Permet d'obtenir un paramètre de la table parametres_traitements
//$connexion : connexion à une BD (objet)
//$CleduParametre : nom du paramètre
//return : la valeur du paramètre
function ObtenirParametre($CleduParametre)
{
	global $sigare;

	$sql="SELECT valeur_param
	      FROM parametres_traitement 
	      WHERE code_tit_param = '".$CleduParametre."'";

	$sigare->executeSql($sql);
	if($sigare->recordSuivant())
		return $sigare->Record["valeur_param"];
	else
	{
		echo "<br /> <br /> Paramètre introuvable ! : " . $CleduParametre ;
		exit();
	}
	//return $CleduParametre;
}

//******************************************************************************
// Fonctions sur les trimestres (sessions)
//******************************************************************************

//nom long du trimestre
//$session : numéro de trimestre ex.: 20081
//$anglais : Mettre à True quand on veux le résultat en anglais (DS: 2010-01-20)
//return : nom long trimestre ex.: Hiver 2008
function nomTrimestre($session1, $anglais = false)
{
	If ($anglais)
	{
		switch($session1{4})
		{
			case 1:	$trimestre = "Winter ". substr($session1,0,4); break; 
			case 2:	$trimestre = "Summer ". substr($session1,0,4); break;
			case 3: $trimestre = "Fall ". substr($session1,0,4); break;
		}
	}
	Else
	{
		switch($session1{4})
		{
			case 1:	$trimestre = "Hiver ". substr($session1,0,4); break; 
			case 2:	$trimestre = "Été ". substr($session1,0,4); break;
			case 3: $trimestre = "Automne ". substr($session1,0,4); break;
		}
	}
	
	return $trimestre;
}

//récupérer les dates du trimestre
//$connexion : connexion à une BD (objet)
//$session1 : numéro de trimestre
//return : array qui contient les dates du trimestre
function recupDatesTrimestre($connexion,$session1)
{	
	$sql = "SELECT date_fin_trim,date_deb_trim
	        FROM sessions
	        WHERE no_session='".$session1."'";
	$connexion->executeSql($sql);
	
	if($connexion->recordSuivant())
	{
		//on met la date dans l'ordre jj-mm-aaaa et on ne garde pas l'heure (\\4)
		$date_trim["date_fin"] = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*) ([0-9].*)" ,"\\3-\\2-\\1",$connexion->Record["date_fin_trim"]);
		$date_trim["date_debut"] = eregi_replace("([0-9].*)-([0-9].*)-([0-9].*) ([0-9].*)" ,"\\3-\\2-\\1",$connexion->Record["date_deb_trim"]);
	}
	
	return $date_trim;
}

//Liste des trimestres non terminés (incluant le trimestre courant)
//$connexion : connexion à une BD (objet)
//return : Liste de trimestres 
function getTrimestresNonTermines($connexion)
{	
	$session = array();
	
	$sql = "SELECT no_session, date_fin_trim 
		   FROM sessions
		   WHERE date_fin_trim >= 'NOW'";
	$connexion->executeSql($sql);
	
	$nb_ses=0;
	while ($connexion->recordSuivant())
	{
		$session[$nb_ses] = $connexion->Record["no_session"];
		$nb_ses++;
	}

	return $session;
}

//******************************************************************************
// Fonctions sur les enseignants (professeurs)
//******************************************************************************

//récupérer un enseignant à partir du matricule
//$connexion : connexion à une BD (objet)
//$no_emp : matricule enseignant
//return : enseignant (array)
function getEnseignant($connexion,$no_emp)
{
	$sql =  "SELECT nom_emp,prenom_emp
	     	 FROM employe
	     	 WHERE no_emp = '".$no_emp."'";
	$connexion->executeSql($sql);
	
	$enseignant = array();
	
	if($connexion->recordSuivant()) 
		$enseignant = $connexion->Record;
	
	return 	$enseignant;
}	

//nom de l'enseignant
//$connexion : connexion à une BD (objet)
//$no_emp : matricule enseignant
//return : nom enseignant
function getNomEnseignant($connexion,$no_emp)
{
	$enseignant = getEnseignant($connexion,$no_emp);
	
	$nom_enseignant = trim($enseignant["nom_emp"]) .", ". trim($enseignant["prenom_emp"]);
	$nom_enseignant = ucwords(strtolower($nom_enseignant));
	
	return 	$nom_enseignant;
}

//récupérer les enseignants du cours
//$connexion : connexion à une BD (objet)
//$session1 : numéro de trimestre
//$sigle : sigle du groupe
//$groupe : groupe du cours
//return ; array informations sur les enseignants du cours
function getEnseignantsCours($connexion,$session1,$sigle,$groupe)
{	
	$sql =  "SELECT distinct 
			e.nom_emp,e.prenom_emp,
			e.no_emp 
	     	 FROM donne d, employe e
	     	 WHERE d.no_session = '".$session1."'  
	     	   AND d.sigle_cours = '".$sigle."' AND d.grp_cours = '".$groupe."'  
	     	   AND d.no_emp = e.no_emp
           AND d.etat_cours in ('1','')
	     	 UNION 
	     	 SELECT distinct 
		     	e.nom_emp,e.prenom_emp,
		     	e.no_emp
	     	 FROM supervise d, employe e 
	     	 WHERE d.no_session = '".$session1."'  
	     	   AND d.sigle_cours = '".$sigle."' AND d.grp_cours = '".$groupe."'  
	     	   AND d.no_emp = e.no_emp 
	     	 UNION 
	     	 SELECT distinct 
		     	e.nom_emp,e.prenom_emp,
		     	e.no_emp 
	     	 FROM entree_taches_prof d, employe e
	     	 WHERE d.no_session = '".$session1."'  
	     	   AND d.sigle_cours = '".$sigle."' AND d.grp_cours = '".$groupe."'  
	     	   AND d.no_emp = e.no_emp 
	     	   AND d.flag_off = '0'";
	$connexion->executeSql($sql);
	
	$x = 0;
	while ($connexion->recordSuivant()) 
	{	
		$arr_enseignants[$x]["no_emp"] = $connexion->Record["no_emp"];
		
		$arr_enseignants[$x]["nom"] = trim($connexion->Record["nom_emp"]) .", ". trim($connexion->Record["prenom_emp"]);
		$arr_enseignants[$x]["nom"] = ucwords(strtolower($arr_enseignants[$x]["nom"]));
		$x++;
	};
	
	return $arr_enseignants;
}

//******************************************************************************
// Fonctions sur les modules (regroupements de programmes)
//******************************************************************************

//Sert à retourner le nom du module
//$connexion : connexion à une BD (objet)
//$code_module : code du module (string)
//return : le nom du module
function getModule($connexion,$code_module)
{	
	$module = array();
	
	// Petite requête afin de trouver le nom du programme
	$sql = "SELECT nom_module, cycle_module
		   FROM modules
		   WHERE code_module = '".$code_module."'";
	$connexion->executeSql($sql);
	
	if ($connexion->recordSuivant())
		$module = $connexion->Record;

	return $module;
} //nom_module

//récupérer la liste des modules à partir du cycle
//$connexion : connexion à une BD (objet)
//$cycle_module : cycle (string) [optionnel]
//return : liste de modules (array)
//remark : Si cycle à blanc on recupère tous les cycles
function getModulesCycle($connexion, $cycle_module = "")
{
	global $sigare;
	
	$ret = array();
	
	switch ($cycle_module) {
	    case 1:
	        $req_cycle = "('1','U')";
	        break;
	    case "S":
	        $req_cycle = "('S')";
	        break;
	    default:
	    	   $req_cycle = "('1','U','S')";
	        break;
	}
	
	$rqtModules = "SELECT code_module, nom_module FROM modules WHERE code_sta_mod = 'A' AND
		      cycle_module IN ".$req_cycle;		      
			
	$sigare->executeSql($rqtModules);
	
	while($sigare->recordSuivant())
		$ret[] = $sigare->Record;

	return $ret;
}

//Retourne le nom du module correspondant au champs uadm de TMVUSAGER selon le code_usager
//$connexion : connexion à une BD (objet)
//$code_usager : code d'usager SIGARE (string)
//return : nom du module (string)
function getNomModuleUsager($connexion, $code_usager)
{
	$code_module = getCodeModuleUsager($connexion,$code_usager);
	
	if(!empty($code_module))
	{
		$module = getModule($connexion,$code_module);
		return $module["nom_module"];
	}
	else
		return "";
}

//Retourne l'unité administrative d'un usager SIGARE
//$connexion : connexion à une BD (objet)
//$code_usager : code d'usager SIGARE (string)
//return : unité administrative (string)
function getCodeModuleUsager($connexion,$code_usager)
{
	$rqtModule = "SELECT uadm FROM TMVUSAGER WHERE code_usager = '" . $code_usager . "'";
	
	$connexion->executeSql($rqtModule);
	
	if($connexion->RecordSuivant())
		return $connexion->Record["uadm"];
	else
		return;
}

function getCodesModulesUsager($connexion,$code_usager)
{
	$rqtModule = "SELECT DISTINCT uadm, nom_module, cycle_module FROM TMVUSAGER tmv INNER JOIN modules m on tmv.uadm = m.code_module WHERE code_usager = '".$code_usager."' OR compte_commun = '".$code_usager."' order by cycle_module";
	
	$connexion->executeSql($rqtModule);	
	$ret = array();	
	while ($connexion->recordSuivant()){
		$ret[] = $connexion->Record;
	}	
	return $ret;
}


// Liste des modules accessible par un usager SIGARE
//$connexion : connexion à une BD (objet)
// $code_usager : code d'usager SIGARE (string)
//$cycle : Cycle du module (string)
// return : liste de module (array)
// remark : les modules sont associés à l'unité administrative de l'usager
function getModulesUsager($connexion,$code_usager,$choix_cycle=1)
{	
	switch ($choix_cycle) {
	    case 1:
	        $req_cycle = "('1','U')";
	        break;
	    case 2:
	        $req_cycle = "('S')";
	        break;
	    case 3:
	        $req_cycle = "('1','U','S')";
	        break;
	    default:
	    	   $req_cycle = "('1','U','S')";
	        break;
	}
	// Sert à trouver la catégorie du compte
     $sql = "SELECT co_categ
            FROM tmvusgcateg 
            WHERE upper(code_usager) = '".$code_usager."'";
	$connexion->executeSql($sql);
	if ($connexion->recordSuivant())            
     	$categorie = StrToUpper(trim($connexion->Record["co_categ"]));


	//Vérifie les droits de l'usager
	if (StrToUpper($code_usager) == 'G031Z' or $categorie == 'BEPC_PILOTE' or $categorie == 'DBA')
			$suite_sql = ""; //Tous les regroupements
	else
	{
		$sql = "SELECT uadm 
			   FROM tmvusager
			   WHERE upper(code_usager) = '".$code_usager."'";
		$connexion->executeSql($sql);
		if ($connexion->recordSuivant())
		{
			$unit_adm = $connexion->Record["uadm"];
			$suite_sql = "AND code_module = '".$unit_adm."'"; //Regroupement de l'unité administrative
		}
	}
	
	$sql = "SELECT UPPER(nom_module) as nom_module, code_module
		   FROM modules 
		   WHERE code_sta_mod = 'A' 
		     AND cycle_module in ".$req_cycle." ".$suite_sql." 
		   ORDER BY code_module";

	$connexion->executeSql($sql);

	$nb_module=0;
	while ($connexion->recordSuivant())
	{
		$nom_module[$nb_module][NomMod] = str_replace("é","É",StrToUpper($connexion->Record["nom_module"]));
		$nom_module[$nb_module][CodeMod] = StrToUpper($connexion->Record["code_module"]);
		$nb_module++;
	}
	
	return $nom_module;

}

//******************************************************************************
// Fonctions sur les cours (activités)
//******************************************************************************

//recupérer l'information d'un cours
// $connexion : connexion à une BD (objet)
// $sigle_cours : code du cours (string)
// return : le cours (array) 
function getCours($connexion, $sigle_cours)
{	
	$ret = array();
	
	$rqtTitreCours = "SELECT titre_cours, cycle_cours 
	                  FROM cours_universel
			  WHERE code_instit='978003'
			    AND sigle_cours = '" . $sigle_cours . "'";			
	$connexion->executeSql($rqtTitreCours);
	
	if($connexion->recordSuivant())
		$ret = $connexion->Record;
	
	return $ret;
}


//Les cours-groupe offerts pour un programme à un trimestre
// $connexion : connexion à une BD (objet)
// $session : trimsetre (string)
// $code_prog : code de programme (string)
// $no_version_prog : numéro de version programme (integer)
// return : liste des cours (array)
function getCoursOffertsProgramme($connexion, $session, $code_prog, $no_version_prog, $code_module)
{
	$ret = array();
	
	$rqt = "SELECT DISTINCT ocg.sigle_cours, ocg.grp_cours 
			FROM cours_bloc cb, offre_crs_gr ocg 
			WHERE cb.code_prog = '" . $code_prog . "' 
			AND cb.no_version_prog = " . $no_version_prog . " 
			AND cb.no_version = 2 
			AND cb.sigle_cours = ocg.sigle_cours 
			AND ocg.no_session = '" . $session . "' 
			AND ocg.code_module = '" . $code_module . "'";
	$connexion->executeSql($rqt);
	
	while($connexion->recordSuivant())
		$ret[] = $connexion->Record;
		
	return $ret;
}

//récupérer les cours-groupe offerts pour un module à un trimestre
// $connexion : connexion à une BD (objet)
// $session : trimsetre (string)
// $code_module : code de module (string)
// return : liste des cours (array)
function getCoursOffertsModule($connexion, $session, $code_module)
{
	$ret = 0;
	
	$ret = array();
	
	$rqt = "SELECT sigle_cours, grp_cours 
	        FROM offre_crs_gr
	        WHERE no_session = '".$session."'
	          AND code_module='".trim($code_module)."'";
	$connexion->executeSql($rqt);
	
	while($connexion->recordSuivant())
		$ret[] = $connexion->Record;
	
	//foreach($programmes AS $programme)
	//	$ret += count(getCoursOffertsProgramme($connexion, $session, $programme["code_prog"], $programme["no_version_prog"]));
		
	return $ret;
}

//récupérer le lieu d'un cours groupe
//$connexion : connexion à une BD (objet)
//$trimestre : numéro de trimestre
//$sigle_cours : sigle du groupe
//$grp_cours : groupe du cours
function getLieuCoursGroupe($connexion, $trimestre, $sigle_cours, $grp_cours)
{
	$ret = array("nom_lieu" => "&nbsp;");
	
	$rqtLieu = "SELECT l.nom_lieu 
				FROM offre_crs_gr o, lieu l
				WHERE l.code_lieu = o.code_lieu AND
				o.sigle_cours = '" . $sigle_cours . "' AND 
				o.grp_cours = '" . $grp_cours . "' AND 
				o.no_session = '" . $trimestre . "'";
			
	$connexion->executeSql($rqtLieu);
	
	if($connexion->recordSuivant())
		$ret = $connexion->Record;
		
	return $ret;
}

//******************************************************************************
// Fonctions sur les programmes
//******************************************************************************

//récupérer un programme à partir du code
// $connexion : connexion à une BD (objet)
// $code_prog : code du programmes (string)
//return : le programme (array)
function getProgramme($connexion,$code_prog)
{	
	$ret = array();
	
	$rqtNom = "SELECT nom_long_pro, code_prog, no_version_prog FROM PROGRAMME p1 
	          WHERE code_prog = '" . $code_prog . "' 
	          AND code_sta_pro = 'A' 
	          AND no_version_prog IN (SELECT MAX(no_version_prog) FROM PROGRAMME p2 WHERE p1.code_prog = p2.code_prog)";
	
	$connexion->executeSql($rqtNom);
	
	if($connexion->recordSuivant())
		$ret = $connexion->Record;
	
	return $ret;	
}

//récupérer les programmes d'un module pour un cycle (0 pour tous les cycles)
// $connexion : connexion à une BD (objet)
// $code_module : code du module (string)
// $cycle : numéro du cycle (integer)
// return : liste de programmes (array)
function getProgrammesModule($connexion, $code_module, $cycle)
{	
	$rqt = "SELECT nom_long_pro, code_prog, no_version_prog, code_module_p 
	        FROM PROGRAMME p1 
	        WHERE code_module_p = '" . $code_module . "' AND code_sta_pro = 'A' 
	        AND no_version_prog IN 
	        (SELECT MAX(no_version_prog) 
	        FROM PROGRAMME p2 
	        WHERE p1.code_prog = p2.code_prog)";

	if($cycle != 0)
		$rqt .= " AND cycle_prog = " . $cycle;
		
	$connexion->executeSql($rqt);
	
	$ret = array();
	
	while ($connexion->recordSuivant())
		$ret[] = $connexion->Record;

	return $ret;
}

//******************************************************************************
// Fonctions sur résultats (cotes) finales
//******************************************************************************

//recupérer le résultat final d'un Étudiant pour un cours donné
//$connexion : connexion à une BD (objet)
//$session1 : numéro de trimestre
//$sigle : sigle du groupe
//$groupe : groupe du cours
//$cdperm : code permanent de l'étudiant
//return : array contenant l'information sur le résultat final
function getResultatFinalCours($connexion,$session1,$sigle,$groupe,$cdperm)
{	
	//récupérer info sur la cote
	$sql = "SELECT e.resultat_crs, e.faib_francais, 
	               r.resultat_crs as resultat_crs_r, r.ind_off,r.faib_francais as faib_francais_r
	        FROM est_inscrit e LEFT JOIN entree_resultats r 
	          ON e.sigle_cours = r.sigle_cours and e.grp_cours = r.grp_cours and 
	             e.no_session = r.no_session and e.cdperm = r.cdperm
	        WHERE e.no_session='".$session1."'
	          AND e.sigle_cours='".$sigle."'
	          AND e.grp_cours='".$groupe."'
	          AND e.cdperm='".$cdperm."'
		UNION
	        SELECT resultat as resultat_crs, ' ' as faib_francais, 
	               ' ' as resultat_crs_r, '2' as ind_off, ' ' as faib_francais_r
	        FROM bordereaux_transf
	        WHERE no_session='".$session1."'
	          AND sigle_cours='".$sigle."'
	          AND cdperm='".$cdperm."'";        
	$connexion->executeSql($sql);
	
	if($connexion->recordSuivant())
	{
		//** Faire passer la cote 'Y' pour la cote 'X'
	   	if($connexion->Record["resultat_crs"] == 'Y')
	   		$resultats["cote"] = 'X';
	   	else
	   		$resultats["cote"] = $connexion->Record["resultat_crs"];
	   	//**
		
		$resultats["officiel"] = $connexion->Record["ind_off"];
		
		switch ($resultats["officiel"]) 
	   	{
		        case "0":
		        case "1":
		        	$resultats["cote"] = $connexion->Record["resultat_crs_r"];
		        	$resultats["faib_francais"] = $connexion->Record["faib_francais_r"];
		          	break;
		        default:
		        	$resultats["cote"] = $connexion->Record["resultat_crs"];
		        	$resultats["faib_francais"] = $connexion->Record["faib_francais"];
		          	break;
		}
	}
	
	return $resultats;
}

//vérifier s'il y a des cotes émises
//$connexion : connexion à une BD (objet)
//$trimestre : numéro de trimestre
//$sigle_cours : sigle du groupe
//$grp_cours : groupe du cours
//return : Faux si cotes non émises (boolean)
//Cote émise officielle
function getCotesFinalesEmises($connexion, $trimestre, $sigle_cours, $grp_cours)
{

  $rqtNotes = "SELECT resultat_crs 
				FROM est_inscrit 
				WHERE no_session = '" . $trimestre . "' AND sigle_cours = '" . $sigle_cours . "' 
				AND grp_cours = '" . $grp_cours .
				"' AND resultat_crs NOT IN ('', 'N','X','Y')
				AND sta_ins IN ('A', 'N')";
					
	$connexion->executeSql($rqtNotes);
	
	if($connexion->recordSuivant())
  {
		$connexion->free();
		return true;
  }

  $connexion->free();
	return false;
}
function trouverDateDebutFinCours($connexion, $trimestre, $sigle_cours, $grp_cours){
	
	$rqt_cours = "SELECT MIN(date_deb_act) as date_deb, MAX(date_fin_act) as date_fin FROM hor_activite WHERE no_session = '".$trimestre."' AND sigle_cours = '".$sigle_cours."' AND grp_cours = '".$grp_cours."' AND nbr_semaines >= 1";
	$connexion->executeSql($rqt_cours);
	if($connexion->recordSuivant())
	{
		$resultat["date_debut"] = $connexion->Record["date_deb"];
		$resultat["date_fin"] = $connexion->Record["date_fin"];
	}
	return $resultat;
}

?>