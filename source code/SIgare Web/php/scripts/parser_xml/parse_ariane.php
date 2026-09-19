<?
/***********************************************************************************************************************

	fichier qui parse les données et les ajoute dans la BD (parse_ariane.php)
	
	Création: 	29 mars 2005 - Nicolas Proulx

	Modification:   04 juil 2007 - N.P. modification du nom du fichier
			31 oct  2005 - N.P. ne pas retraité les lots
			24 mai  2005 - N.P. Procédure automatique

	*** Les warning de duplicate key sur la table mess_err_ariane sont normale, c'est quand on recoit un lot déjà traité ***

************************************************************************************************************************/

/************************************************************************************************************************
	Parametres Initiaux
************************************************************************************************************************/

echo "<font color='green'>Fichier Parser - " . $filename . "</font><br><br>\n";

//réinitialiser les variables du parser
unset($data);
unset($parser);
unset($values);
unset($tags);
unset($tdb);
unset($lotDemandes);

//extraction des données
$data = implode("",file($filename));

//Déclaration du parser de XML
$parser = xml_parser_create();
xml_parser_set_option($parser,XML_OPTION_TARGET_ENCODING,"ISO-8859-1");
xml_parser_set_option($parser,XML_OPTION_CASE_FOLDING,0);
xml_parser_set_option($parser,XML_OPTION_SKIP_WHITE,1);
xml_parse_into_struct($parser,$data,$values,$tags);
xml_parser_free($parser);

/************************************************************************************************************************
	Script
************************************************************************************************************************/

//lotDemandes
foreach ($values as $key=>$val) 
{
	if ($val["tag"] == "lotDemandes")
		$lotDemandes = $val["value"];
}

//afficher le lotDemandes
echo "<font color='green'>lotDemandes - " . $lotDemandes . "</font><br><br>\n";

//vérifier si le lot à déjà été traité
$sql = "select distinct No_lot from reponse_ariane where No_lot='".trim($lotDemandes)."'";
$sigare->executeSql($sql);

$lot_existe = false;
if($sigare->recordSuivant())$lot_existe = true;

$integ_reponse = true;
if($lot_existe)
{
	//lorsqu'une réponse existe déjà dans la table, on remettre l'indicateur rep_traitee de la table REPONSE_ARIANE à 'N'
	$sql = "update reponse_ariane set rep_traitee='N' where No_lot='".trim($lotDemandes)."'";
	echo "<b>Lot déjà existant</b><br><font color='darkred'>" . $sql . "</font><br><br>\n";
	$sigare->executeSql($sql);
	
	$integ_reponse = false; //on ne réintègre pas les réponses
}

echo "<br><hr><br>\n";

//On parse les tag du fichier pour récupérer les valeur dans un tableau
foreach ($tags as $key=>$val) 
{		
    if ($key == "demandeIdentification") 
    {
	    $ranges = $val;
		
	    for ($i = 0; $i < count($ranges); $i+=2) 
	    {	
	        $offset = $ranges[$i] + 1;
	        $len = $ranges[$i + 1] - $offset;
	        $tdb[] = parseXml(array_slice($values, $offset, $len));
	    }
    }
}

$nb_err = 0;

//enregistrement de l'information sur les étudiant dans la BD
foreach ($tdb as $key=>$val) 
{	
	//début de construction de la requete d'insertion de la réponse ariane(table reponse_ariane)
	$sql = "insert into reponse_ariane (".
	       "No_lot,".
	       "No_dem_id,".
	       "Id_transaction,".
	       "Code_retour,".
	       "type_dem,".
	       "Cdperm_meq_o,".
	       "Cdperm_meq_d,".
	       "Nom_etud_o,".
	       "Nom_etud_d,".
	       "Deg_fr_nom,".
	       "Prenom_etud_o,".
	       "Prenom_etud_d,".
	       "Deg_fr_prenom,".
	       "Date_nais_etud_o,".
	       "Date_nais_etud_d,".
	       "Sexe_etud_o,".
	       "Sexe_etud_d,".
	       "Parent_m_sexe_o,".
	       "Parent_m_sexe_d,".
	       "Nom_pere_o,".
	       "Nom_pere_d,".
	       "Deg_fr_nom_pere,".
	       "Prenom_pere_o,".
	       "Prenom_pere_d,".
	       "Deg_fr_prenom_pere,".
	       "Code_rais_abs_pere_o,".
	       "Code_rais_abs_pere_d,".
	       "Nom_mere_o,".
	       "Nom_mere_d,".
	       "Deg_fr_nom_mere,".
	       "Prenom_mere_o,".
	       "Prenom_mere_d,".
	       "Deg_fr_prenom_mere,".
	       "Code_rais_abs_mere_o,".
	       "Code_rais_abs_mere_d,".
	       "Ville_nais_o,".
	       "Ville_nais_d,".
	       "Lieu_nais_o,".
	       "Lieu_nais_d,".
	       "Autre_nom_o,".
	       "Autre_nom_d,".
	       "Autres_prenoms_o,".
	       "Autres_prenoms_d,".
	       "Code_rais_abs_aut_pren_o,".
	       "Code_rais_abs_aut_pren_d,".
	       "Code_stat_deces_o,".
	       "Code_stat_deces_d,".
	       "Date_deces_o,".
	       "Date_deces_d,".
	       "Nirec_o,".
	       "Nirec_d,".
	       "rep_traitee,".
	       "dat_rep_ariane".
	       ") Values (";
	
	//début de construction de la requete d'insertion des messages erreurs(table mess_err_ariane)
	$sql2_deb = "insert into mess_err_ariane (".
	        "No_lot,".
	        "No_dem_id,".
	        "Code_systeme,".
	        "No_mess_ariane,".
	        "Sev_mess_ariane,".
	        "Desc_mess_ariane".
	        ") Values (";
	
	//ajouter le numéro de lot
	$sql .= "'".$lotDemandes."',";
	$sql2_deb .= "'".$lotDemandes."',";
	
	//ajout des valeurs dans les requete d'insertion  
	foreach ($val as $tag=>$valeur) 
	{	
		//mettre la clé dans les 2 requetes
		if($tag == "noDemandeIdentification")
		{
			$sql .= "'".$valeur."',";
			$sql2_deb .= "'".$valeur."',";
		}
		
		//valeurs à ajouter dans la requete sur la table reponse_ariane
		//tag Xml contenant des sous-tags
		if($tag_prec == "raisonAbsenceIdentificationPereOriginal" || 
		   $tag_prec == "raisonAbsenceIdentificationPereDecision" ||
		   $tag_prec == "raisonAbsenceIdentificationMereOriginal" || 
		   $tag_prec == "raisonAbsenceIdentificationMereDecision" ||
	           $tag_prec == "lieuNaissanceOriginal" || 
	           $tag_prec == "lieuNaissanceDecision" ||
		   $tag_prec == "raisonAbsenceAutresPrenomsOriginal" || 
		   $tag_prec == "raisonAbsenceAutresPrenomsDecision" ||
		   $tag_prec == "statutDecesOriginal" || 
		   $tag_prec == "statutDecesDecision")
		{
				//sous-tags (il peut y'avoir plusieur tag du meme nom)
				if(substr($tag,0,37) == "codeRaisonAbsenceIdentificationParent" ||
				   substr($tag,0,22) == "codeEntiteGeographique" ||
				   substr($tag,0,30) == "codeRaisonAbsenceAutresPrenoms" ||
				   substr($tag,0,15) == "codeStatutDeces")
				{
					$sql .= "'".$valeur."',"; //mettre la valeur si elle existe
				}
				else
				{
					$sql .= "'',"; //mettre la valeur à blanc
				}
		}
		
		//valeurs à ajouter dans la requete sur la table reponse_ariane
		if($tag == "idTransaction" ||
		   $tag == "codeRetour" ||
		   $tag == "codeTypeDemandeIdentification" ||
		   $tag == "codePermanentOriginal" ||
		   $tag == "codePermanentDecision" ||
		   $tag == "nomFamilleLegalOriginal" ||
		   $tag == "nomFamilleLegalDecision" ||
		   $tag == "degreFrancisationNom" ||
		   $tag == "prenomUsuelOriginal" ||
		   $tag == "prenomUsuelDecision" ||
		   $tag == "degreFrancisationPrenom" ||
		   $tag == "dateNaissanceOriginal" ||
		   $tag == "dateNaissanceDecision" ||
		   $tag == "sexeOriginal" ||
		   $tag == "sexeDecision" ||
		   $tag == "parentMemeSexeOriginal" ||
		   $tag == "parentMemeSexeDecision" ||
		   $tag == "nomFamillePereOriginal" ||
		   $tag == "nomFamillePereDecision" ||
		   $tag == "degreFrancisationNomPere" ||
		   $tag == "prenomPereOriginal" ||
		   $tag == "prenomPereDecision" ||
		   $tag == "degreFrancisationPrenomPere" ||
		   $tag == "nomFamilleMereOriginal" ||
		   $tag == "nomFamilleMereDecision" ||
		   $tag == "degreFrancisationNomMere" ||
		   $tag == "prenomMereOriginal" ||
		   $tag == "prenomMereDecision" ||
		   $tag == "degreFrancisationPrenomMere" ||
		   $tag == "villeNaissanceOriginal" ||
		   $tag == "villeNaissanceDecision" ||
		   $tag == "autreNomFamilleOriginal" ||
		   $tag == "autreNomFamilleDecision" ||
		   $tag == "autresPrenomsOriginal" ||
		   $tag == "autresPrenomsDecision" ||
		   $tag == "dateDecesOriginal" ||
		   $tag == "dateDecesDecision" ||
		   $tag == "noInscriptionEtatCivilOriginal" ||
		   $tag == "noInscriptionEtatCivilDecision")
		{
			$sql .= "'".ereg_replace("'","''",$valeur)."',";
		}
		
		//valeurs à ajouter dans la requete sur la table mess_err_ariane
		if(substr($tag,0,18) == "codeSystemeMessage" ||
		   substr($tag,0,9) == "noMessage" ||
		   substr($tag,0,15) == "severiteMessage")
		{	
			$sql2_fin .= "'".ereg_replace("'","''",$valeur)."',";
		}
		
		//dernier tag ajouté dans la requete + mettre la requete dans tableau de requete d'erreur
		if(substr($tag,0,18) == "descriptionMessage")
		{
			$sql2_fin .= "'".ereg_replace("'","''",$valeur)."')";	//ajout du dernier tag
			
			$sql2[$nb_err] = $sql2_deb . $sql2_fin;			//concat du début et de la fin de la requete 
			
			$sql2_fin = ""; 					//réinitialiser la fin de requete
			
			$nb_err++;						//incrémenter le # d'erreur
		}
		
		//afficher le tag et la valeur
		echo $tag . " - ". $valeur . "<br>\n";
		
		//enregistrer le tag précédent
		$tag_prec = $tag;
		
		//enregistrement du log
		log_buffer();
	}
	
	//fin de la requete sur reponse_ariane
	$sql .= "'N','NOW')";		
	
	//afficher et éxécuter les requetes	
	echo "<br><hr><br>\n";
	
	//requête de la talbe reponse_ariane
	if($integ_reponse)
	{
		echo "<br><b>REPONSE_ARIANE:</b><br>\n";
		echo "<font color='darkred'>" . $sql . "</font><br>\n";
		$sigare->executeSql($sql);
	}
	
	echo "<br><b>MESS_ERR_ARIANE:</b><br>\n";
	
	//requêtes de la table mess_err_ariane
	for ($i = 0; $i < $nb_err; $i++)
	{
		echo "<br><font color='darkred'>" . $sql2[$i] . "</font><br>\n";
		$sigare->executeSql($sql2[$i]);
		
		//enregistrement du log
		log_buffer();
	}
	
	echo "<br><br>\n";
	echo "<hr><br>\n";
	
	//remettre le nombre d'erreur à 0
	$nb_err = 0;
	
	//enregistrement du log
	log_buffer();
}

?>