<?
/*************************************************************************************
	Fichier qui récupère les variables sessions et celles des formulaires
	
	Modifications: 
	
		16/11/2004 N.P. Utilisation du tableau $_SESSION
		28/02/2005 S.L. liste_prog_permis devient une variable passée en paramètre
						et n'est plus une variable session (pour JSRS)
		13-07-06   S.L. Ajout de $sessionEte
		17-01-17   M.B. Ajout de $noEmpResponsableR
*************************************************************************************/

session_start();

//Récupération des variables sessions
$matricule = $_SESSION["matricule"];
$chaineParam = $_SESSION["chaineParam"];
$chaine1 = $_SESSION["chaine1"];
$session1R = $_SESSION["session1R"];
$sigleR = $_SESSION["sigleR"];
$groupeR = $_SESSION["groupeR"];
$url_actualiseR = $_SESSION["url_actualiseR"];
$no_colonneR = $_SESSION["no_colonneR"];
$coursR = $_SESSION["coursR"];
$etudiantR = $_SESSION["etudiantR"];
$travauxR = $_SESSION["travauxR"];
$superviseR = $_SESSION["superviseR"];
$responsableR = $_SESSION["responsableR"];
$noEmpResponsableR = $_SESSION["noEmpResponsableR"];
$affiche_cdpermR = $_SESSION["affiche_cdpermR"];
$affiche_nomR = $_SESSION["affiche_nomR"];
$affiche_resultatR = $_SESSION["affiche_resultatR"];
$affiche_faib_francR = $_SESSION["affiche_faib_francR"];
$affiche_nipR = $_SESSION["affiche_nipR"];   
      
//variable qui contient le login de l'usager soit en tant que sigare ou sigaens
$login_ens = $_SESSION["login_ens"];
$login_categ = $_SESSION["login_categ"];   

//Récupération des variables de formulaires
$liste_prog_permis = $_REQUEST["liste_prog_permis"];
$noDept = $_REQUEST["noDept"];
$sigle = $_REQUEST["sigle"];
$codeProg = $_REQUEST["codeProg"];
$groupe = $_REQUEST["groupe"];
$session1 = $_REQUEST["session1"];
$version = $_REQUEST["version"];
$session = $_REQUEST["session"];
$sessionEte = $_REQUEST["sessionEte"];
$no_employe = $_REQUEST["no_employe"]; 
$genre = $_REQUEST["genre"];
$order = $_REQUEST["order"];
$typeListe = $_REQUEST["typeListe"];
$de = $_REQUEST["de"];
$no_colonne = $_REQUEST["no_colonne"]; 
$affiche_abandon = $_REQUEST["affiche_abandon"]; 
if(isset($_REQUEST["cdperm"]))
	$cdperm = $_REQUEST["cdperm"]; 
$ligne = $_REQUEST["ligne"];
$pondere = $_REQUEST["pondere"];
$owa_annee = $_REQUEST["owa_annee"];
$owa_sigle = $_REQUEST["owa_sigle"];
$owa_groupe = $_REQUEST["owa_groupe"];
$owa_separateur1 = $_REQUEST["owa_separateur1"];  
$mode = $_REQUEST["mode"];  
$supp = $_REQUEST["supp"];  
$anc_diffusion = $_REQUEST["anc_diffusion"];  
$nbr_equipe = $_REQUEST["nbr_equipe"];  
$nbr_etudiant = $_REQUEST["nbr_etudiant"];   
$no_equipe = $_REQUEST["no_equipe"];      
$tempOuPerm = $_REQUEST["tempOuPerm"];      

$Hidden1 = $_REQUEST["Hidden1"];      
$Hidden2 = $_REQUEST["Hidden2"];      
$Hidden3 = $_REQUEST["Hidden3"];      
$Hidden4 = $_REQUEST["Hidden4"];      
$Hidden5 = $_REQUEST["Hidden5"];      
$Hidden6 = $_REQUEST["Hidden6"];

$nom = $_REQUEST["nom"];      
$prenom = $_REQUEST["prenom"];      
$commentaire_personnel = $_REQUEST["commentaire_personnel"];
$owa_a_partir_de = $_REQUEST["owa_a_partir_de"];
$owa_no_colonne = $_REQUEST["owa_no_colonne"];
$owa_date_heure = $_REQUEST["owa_date_heure"];
$owa_total_ponderation = $_REQUEST["owa_total_ponderation"];
$owa_max_perte_points = $_REQUEST["owa_max_perte_points"];
$owa_anc_max_perte_points = $_REQUEST["owa_anc_max_perte_points"];
$owa_trait = $_REQUEST["owa_trait"];
$owa_mode = $_REQUEST["owa_mode"];   
$pourcentage_max = $_REQUEST["pourcentage_max"];   
$ponderation = $_REQUEST["ponderation"];      
$pond_perte = $_REQUEST["pond_perte"];     
$point_perte = $_REQUEST["point_perte"];       
$note_perte = $_REQUEST["note_perte"];       
$a_partir_de = $_REQUEST["a_partir_de"];     

$min_a_plus = $_REQUEST["min_a_plus"];     
$max_a_plus = $_REQUEST["max_a_plus"];     
$min_a = $_REQUEST["min_a"];     
$max_a = $_REQUEST["max_a"];     
$min_a_moins = $_REQUEST["min_a_moins"];     
$max_a_moins = $_REQUEST["max_a_moins"];     
$min_b_plus = $_REQUEST["min_b_plus"];     
$max_b_plus = $_REQUEST["max_b_plus"];     
$min_b = $_REQUEST["min_b"];     
$max_b = $_REQUEST["max_b"];    
$min_b_moins = $_REQUEST["min_b_moins"];     
$max_b_moins = $_REQUEST["max_b_moins"];     
$min_c_plus = $_REQUEST["min_c_plus"];     
$max_c_plus = $_REQUEST["max_c_plus"];     
$min_c = $_REQUEST["min_c"];     
$max_c = $_REQUEST["max_c"];     
$min_c_moins = $_REQUEST["min_c_moins"];     
$max_c_moins = $_REQUEST["max_c_moins"];     
$min_d_plus = $_REQUEST["min_d_plus"];    
$max_d_plus = $_REQUEST["max_d_plus"];     
$min_d = $_REQUEST["min_d"];     
$max_d = $_REQUEST["max_d"];     
$min_e = $_REQUEST["min_e"];   
$max_e = $_REQUEST["max_e"];  
$anc_max_a_plus = $_REQUEST["anc_max_a_plus"]; 
$anc_max_a = $_REQUEST["anc_max_a"]; 
$anc_max_a_moins = $_REQUEST["anc_max_a_moins"]; 
$anc_max_b_plus = $_REQUEST["anc_max_b_plus"]; 
$anc_max_b = $_REQUEST["anc_max_b"]; 
$anc_max_b_moins = $_REQUEST["anc_max_b_moins"]; 
$anc_max_c_plus = $_REQUEST["anc_max_c_plus"]; 
$anc_max_c = $_REQUEST["anc_max_c"]; 
$anc_max_c_moins = $_REQUEST["anc_max_c_moins"]; 
$anc_max_d_plus = $_REQUEST["anc_max_d_plus"]; 
$anc_max_d = $_REQUEST["anc_max_d"]; 
$anc_max_e = $_REQUEST["anc_max_e"]; 
$valide_intervalle = $_REQUEST["valide_intervalle"]; 
$max_perte_points = $_REQUEST["max_perte_points"]; 
$max = $_REQUEST["max"]; 
$min = $_REQUEST["min"]; 

$app = $_REQUEST["app"]; 
$anc_affiche_moyenne = $_REQUEST["anc_affiche_moyenne"]; 
$anc_affiche_ecart = $_REQUEST["anc_affiche_ecart"]; 
$anc_affiche_rep_eval = $_REQUEST["anc_affiche_rep_eval"]; 
$anc_affiche_rep_notes = $_REQUEST["anc_affiche_rep_notes"]; 
$anc_affiche_rep_cotes = $_REQUEST["anc_affiche_rep_cotes"]; 
$anc_retrait_calcul = $_REQUEST["anc_retrait_calcul"]; 
$anc_retrait_graphique = $_REQUEST["anc_retrait_graphique"]; 
$affiche_moyenne = $_REQUEST["affiche_moyenne"]; 
$retrait_calcul = $_REQUEST["retrait_calcul"]; 
$affiche_ecart = $_REQUEST["affiche_ecart"]; 
$affiche_rep_eval = $_REQUEST["affiche_rep_eval"]; 
$retrait_graphique = $_REQUEST["retrait_graphique"]; 
$affiche_rep_notes = $_REQUEST["affiche_rep_notes"]; 
$affiche_rep_cotes = $_REQUEST["affiche_rep_cotes"]; 
$affiche_faib_franc = $_REQUEST["affiche_faib_franc"]; 
$affiche_cdperm = $_REQUEST["affiche_cdperm"]; 
$affiche_nom = $_REQUEST["affiche_nom"]; 
$affiche_resultat = $_REQUEST["affiche_resultat"]; 
$affiche_nip = $_REQUEST["affiche_nip"];