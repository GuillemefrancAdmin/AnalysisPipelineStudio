<?
/***********************************************************************************************************************
	
  Sigare
  Service de l'informatique UQAC 2005
 
  Fichier:     include/verificationcours.inc                                                                                                                                
  Description: Fichier à inclure pour effectuer différente vérification sur la base de donnée 

  Modification:
	
	27 avril 2010			M.B. Problème lié au croisement avec epurins_cp (not exists... )
  17 Janvier 2007	  M.B. Vérifier si responsable (assignations multiples) et mettre le matricule dans $noEmpResponsableR
  13 Décembre 2007 M.B. Par défaut, on va maintenant afficher les résultats pondérés (en plus des résultats non pondérés) pour la vision de l'étudiant
  16 Novembre 2004 N.P. Utilisation du tableau global $_SESSION 
  25 aout 2003     N.P. Réparation du bugs dans l'affichage des étudiants

************************************************************************************************************************/

// Vérifie si le matricule est bien le bon
if (!isset($_SESSION["matricule"]))
{
	$url=$erreur_login;
	include ($ferme_base);
	header("Location: $url");
	exit;
};

if ($login_ens != "sigare")
	$no_employe = $_SESSION["matricule"];

// Verifie les "Session", "Sigle", "Groupe" sont correspondant au variable de session
if ((isset($_SESSION["session1R"]) && $session1 != $session1R) ||
	(isset($_SESSION["sigleR"]) && $sigle != $sigleR) ||
	(isset($_SESSION["groupeR"]) && $groupe != $groupeR))
{
	$url = $url_actualiseR;
	include ($ferme_base);
	header("Location: $url");
	exit;
}
else
{
	$session1R = $session1;
	$sigleR = $sigle;
	$groupeR = $groupe;
        $url_actualiseR = $url_actualise;
        if(eregi("liste_cours|pcow007", $_SERVER["HTTP_REFERER"]))
        {
		$_SESSION["session1R"] = $session1R;
		$_SESSION["sigleR"] = $sigleR;
		$_SESSION["groupeR"] = $groupeR;
        	$_SESSION["url_actualiseR"] = $url_actualiseR;
        }
}

// Verifie le numero de colonne pour drew006 et drew00o
if (!eregi("drew006", $page) && !eregi("drew00o", $page))
{
	if (isset($_SESSION["no_colonneR"]))
		unset($_SESSION["no_colonneR"]);
}


$table_ses_ferm_notes = "dre_notes_intermediaires";
$table_ses_ferm_equipes = "dre_col_resu_equipe";
$table_ses_ferm_membres = "dre_membre_equipe";


/*
Flag de session

$coursR --> Le cours existe dans dre_param_actv
$superviseR --> Definit si le professeur en question est un superviseur
$travauxR --> Des travaux sont enregistrés pour le cours
$etudiantR --> Des étudiants sont inscrit au cours
$responsableR --> Vrai si l'enseignant est le responsable du cours
$noEmpResponsableR -->no employe du professeur responsable

*/

// Vérifie si le cours existe dans dre_param_actv
if(!isset($_SESSION["coursR"]) || !$coursR)
{
	
    $max_a_plus = null;
    $sql = "select max_a_plus ".
    	   "from dre_param_actv ".
           "where no_session = '". $session1 ."' and sigle_cours = '". $sigle ."' and grp_cours = '". $groupe ."'";
    $sigare->executeSql($sql);

    while($sigare->recordSuivant())
    {
    	$max_a_plus = $sigare->Record["max_a_plus"];
    }

    if ($max_a_plus != null || $max_a_plus != 0)
   		$coursR = true;
    else
    {
	// Aller chercher le numéro du departement   	
        $sql = "select distinct no_dept from offre_crs_gr where sigle_cours = '". $sigleR ."'";
        $sigare->executeSql($sql);
        $sigare->recordSuivant();
        
        $num_dept = $sigare->Record["no_dept"];
        
    	$sql = "select * from dre_inter_cotes where no_dept = '". $num_dept ."'";
        $sigare->executeSql($sql);
        $sigare->recordSuivant();
        
	if(trim($sigare->Record["no_dept"]) == "")
        {
	    $sql = "select * from dre_inter_cotes where no_dept = 'd'";
	    $sigare->executeSql($sql);
    	    $sigare->recordSuivant();
        }
        
	$max_a_plus = $sigare->Record["max_a_plus"];
	$max_a      = $sigare->Record["max_a"];
	$max_a_moins= $sigare->Record["max_a_moins"];
	$max_b_plus = $sigare->Record["max_b_plus"];
	$max_b      = $sigare->Record["max_b"];
	$max_b_moins= $sigare->Record["max_b_moins"];
	$max_c_plus = $sigare->Record["max_c_plus"];
	$max_c      = $sigare->Record["max_c"];
	$max_c_moins= $sigare->Record["max_c_moins"];
	$max_d_plus = $sigare->Record["max_d_plus"];
	$max_d      = $sigare->Record["max_d"];
	$max_e      = $sigare->Record["max_e"];
	$affiche_notes_non_pond = 'N';
	$affiche_notes_pond = 'O';
	$affiche_valeur_cote = 'O';
	$affiche_nom            = 'N';
	$affiche_programme      = 'N'; 
	$affiche_abandon        = 'N'; 

	$sql = "insert into dre_param_actv (
        no_session,
        sigle_cours, 
        grp_cours, 
        max_a_plus, 
        max_a, 
        max_a_moins, 
        max_b_plus, 
        max_b, 
        max_b_moins, 
        max_c_plus, 
        max_c, 
        max_c_moins, 
        max_d_plus,
	max_d, 
        max_e, 
        affiche_moyenne, 
        affiche_ecart, 
        affiche_rep_cotes, 
        diffusion_cote, 
	commentaire_actv, 
        affiche_notes_non_pond, 
        imprime_bordereau, 
        affiche_rep_eval, 
	affiche_rep_notes, 
        max_perte_points, 
        affiche_nom, 
        affiche_programme, 
        affiche_abandon, 
	retrait_calcul, 
        retrait_graphique, 
        date_confirmation, 
        date_approbation, 
        date_impression,
	date_reception        , 
	date_traitement       , 
	no_emp_approbation    ,
	no_emp_confirmation,
	affiche_note_pond,
	affiche_valeur_cote,
	seuil  )
	values (
	'" . $session1 . "',
	'" . $sigle . "',
	'" . $groupe . "',
	'" . $max_a_plus . "',
	'" . $max_a      . "',
	'" . $max_a_moins. "',
	'" . $max_b_plus . "',
	'" . $max_b      . "',
	'" . $max_b_moins. "',
	'" . $max_c_plus . "',
	'" . $max_c      . "',
	'" . $max_c_moins. "',
	'" . $max_d_plus . "',
	'" . $max_d      . "',
	'" . $max_e      . "',
	'N','N','N','N',' ',
	'" . $affiche_notes_non_pond . "',
	'N','N','N','0',
	'" . $affiche_nom        . "',
	'" . $affiche_programme  . "',
	'" . $affiche_abandon    . "',
	'N','N',
	' ',' ',' ',' ',' ',' ',' ',
	'" . $affiche_notes_pond . "',
	'" . $affiche_valeur_cote . "',
	'$max_e')";
	$sigare->executeSql($sql);

	$coursR = true;
    } 
    $_SESSION["coursR"] = $coursR;
}

// Vérifie si le prof est un superviseur
if (!isset($_SESSION["superviseR"]))
{
   $sql = "select ind_ratio_s ".
   	  "from offre_crs_gr ".
          "where no_session = '$session1' and sigle_cours = '$sigle' and grp_cours = '$groupe'";
	  $sigare->executeSql($sql);     
	  $sigare->recordSuivant();
    
    if ($sigare->Record["ind_ratio_s"] != "R")
    	$superviseR = false;
    else
    {
		/*
	   	$sql = "select distinct no_emp ".
			   "from donne ". 
       		   "where no_session = '$session1' and sigle_cours = '$sigle' and grp_cours = '$groupe' ". 
			   "union ".
			   "select distinct no_emp ".
			   "from supervise ". 
		       "where no_session = '$session1' and sigle_cours = '$sigle' and grp_cours = '$groupe' ". 
			   "union ".
			   "select distinct no_emp ".
			   "from entree_taches_prof ".
			   "where no_session = '$session1' and sigle_cours = '$sigle' and grp_cours = '$groupe' ".
			   "and flag_off = '0'";
		$sigare->executeSql($sql);
                $nb_emp = 0;  
		while($sigare->recordSuivant())
        {
        	$nb_emp++;
        }
        
        if ($nb_emp == 1)
        	$superviseR = false;
        else
        	$superviseR = true;    	
		*/
		
		$superviseR = true; 
  	}
    
    $_SESSION["superviseR"] = $superviseR;
}

// Vérifier si il y a des travaux enregistrés pour un cours
if(!isset($_SESSION["travauxR"]) || $travauxR == false)
{
    $sql = "select count(no_colonne) as nb ".
    	   "from dre_entete_col_notes ".
	   "where no_session = '". $session1 ."' and sigle_cours = '". $sigle ."' ".
	   "and grp_cours = '". $groupe ."'";
    $sigare->executeSql($sql);
    $sigare->recordSuivant();
    
    if ($sigare->Record["nb"] > 0)
    	$travauxR = true;
    else
    	$travauxR = false;
    
    $_SESSION["travauxR"] = $travauxR;
}
 
// Vérifie si il doit y avoir un professeur responsable
if(!isset($_SESSION["responsableR"]))
{
	if (strtoupper(substr($matricule,0,1))!="G"){
		$noEmpResponsable = "";
		$sql = "select no_emp ".
	    	   "from enseignant_responsable where no_session = '$session1' and sigle_cours = '$sigle' and grp_cours = '$groupe' ";
		$sigare->executeSql($sql);     
		if ($sigare->recordSuivant()) $noEmpResponsableR = $sigare->Record["no_emp"];
	  
	  	if($superviseR == true)
			$responsableR = true;
	    	elseif($noEmpResponsableR == $no_employe)
	    		$responsableR = true;
	    	else
	    	{
		   	$sql = "select distinct no_emp ".
			   "from donne ". 
	       		   "where no_session = '$session1' and sigle_cours = '$sigle' and grp_cours = '$groupe' ". 
			   "union ".
			   "select distinct no_emp ".
			   "from supervise ". 
			   "where no_session = '$session1' and sigle_cours = '$sigle' and grp_cours = '$groupe' ". 
			   "union ".
			   "select distinct no_emp ".
			   "from entree_taches_prof ".
			   "where no_session = '$session1' and sigle_cours = '$sigle' and grp_cours = '$groupe' ".
			   "and flag_off = '0'";
			
			$sigare->executeSql($sql);  
	        	$nb_emp = 0;
			while($sigare->recordSuivant())
	       		 {
	        		$nb_emp++;
	       		 }
	        
	        	if ($nb_emp == 1)
	       		 	$responsableR = true;
	        	else
	        		$responsableR =false;    	
	    	}
	}
	else
		$responsableR = true;
	
	$_SESSION["responsableR"] = $responsableR;
	$_SESSION["noEmpResponsableR"] = $noEmpResponsableR;
}

// Vérifier si il y a des étudiants inscrit a un cours
if(!isset($_SESSION["etudiantR"]) || $etudiantR == false)
{
    $jumel_ens = "";
    $jumel_ens1 = "";           
    if ($superviseR && substr(strtolower($no_employe),0,2) != 'g0' )
    {
     	$jumel_ens = ", jumel_etud_ens j ";
    	$jumel_ens1 = " and j.no_session = e.no_session and j.sigle_cours = e.sigle_cours and j.grp_cours = e.grp_cours and e.cdperm = j.cdperm and j.no_emp = '$no_employe' ";
    }
	
    $sql = "select count(e.cdperm) as nb ".
	   "from est_inscrit e ". $jumel_ens .
           "where e.no_session = '". $session1 ."' and e.sigle_cours = '". $sigle ."' and e.grp_cours = '". $groupe ."' ".
	   "and e.sta_ins in ('N','A') ".
	   $jumel_ens1;
    $sigare->executeSql($sql);
    $sigare->recordSuivant();
    
    if ($sigare->Record["nb"] > 0)
    	$etudiantR = true;
    else
    	$etudiantR = false;
    
    $_SESSION["etudiantR"] = $etudiantR;
}
?>