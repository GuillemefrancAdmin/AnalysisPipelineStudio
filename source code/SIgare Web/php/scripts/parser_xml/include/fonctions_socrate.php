<?php

/***********************************************************************************************************************

	fichier qui parse les données et les ajoute dans la BD (fonctions_socrate.php)
	
	Création: 	05 sept 2007 - Nicolas Proulx

	Modification:
	20-02-2008 S.T. Ajout de champs dans l'insertion des fonctions citoyennete() et inscriptionProgramme()
			Ajout des fonctions "coursCRC()", "programmeRelie()" et "CRCProgramme()"
	
	12-03-2008 S.T. Ajout de select après chaque insert qui sert à vérifier si l'insertion a fonctionnée.
	25-06-2010 N.P. Ajout d'une balise dans coursCRC()
	
	01-02-2012 D.D. Remplacer la balise ListeRenseignementGeneraux par listeEleve
									Remplacer la balise renseignementGeneraux par eleve
									Ajouter le champs anneetrimestredebut(trim_debut) dans socrate_citoyennete
									Ajout balise objectifRelieet la table socrate_prog_obj_relie
									remplacer la balise codeCoursSubstituant par codeCoursSubstitut
									
	01-08-2013 D.D. Ajout la balise moyenneNotesRetenuesCRC dans la table socrate_cours_crc 		
	
	20-10-2014 D.D.		
									Dans la section « listeDossierIdentification » :
									-	« noDA » devient « numeroDossierAdmission »
									-	« listeInscriptionProgramme » devient « listeProgramme »
									-	« inscriptionProgramme » devient « programme »
									-	« listeInscriptionCours » devient « listeCours »
									-	« inscriptionCours » devient « cours »

									Dans la section « listeCoursCRC » :
									-	« listeObjectifRelie » devient « listeObjectifStandardRelie »
									-	« objectifRelie" devient « objectifStandardRelie »
									-	« codeObjectifRelie » devient « codeObjectifStandardRelie »
									-	« listeCoursNonSuivis » devient « listeCoursNonSuivi »
									-	« coursNonSuivis » devient « coursNonSuivi »
									
									Dans la section « listeEpreuveSynthese » :
									-	« codeEpreuveCollegial » devient « codeEpreuveCollegiale »
									-	« nomEpreuveCollegial » devient « nomEpreuveCollegiale »

									Ces changements concernent la section « listeEpreuveLangueSeconde » :
									-	« listeEpreuveLangueSeconde » devient « listeTestLangueSeconde »
									-	« epreuveLangueSeconde » devient « testLangueSeconde »
									-	« codeEpreuveCollegial » devient « codeTestCollegial »
									-	« anneeCivileVersionProgrammeCollegialEpreuve » devient « anneeCivileVersionProgrammeCollegialTest »
									-	« nomEpreuveCollegial » devient « nomTestCollegial »
									-	« verdictEpreuveLangueSeconde » devient « resultatHabilete »

************************************************************************************************************************/

/************************************************************************************************************************
	Fonctions Parser
************************************************************************************************************************/

//ouverture de balise
function ouverture ($parser, $name, $attrs)
{	
	global $parent, $balise;
	
	//reinit tableau et ajoute le nom du tag à la liste des parents
 	switch($name)
 	{
 		case "sommaireNombreDossier" :
 		case "eleve" :
 		case "citoyennete" : 
 		case "dossierIdentification" :
 		case "programme" : 
 		case "cours" :
 		case "resultatCours" :
 		case "coursNonSuivi" :
 		case "coursSubstitut" :
 		case "objectifStandard" : 
 		case "stage" : 
 		case "epreuveSynthese" :
 		case "epreuveMinisterielle" :
 		case "sanction" : 
 		case "conditionManquante" : 
 		case "codePermanentTransmis" :
		case "infoTraitement" :
		case "statistiqueDiscipline" :
		case "coursCRC" :
		case "programmeRelie" :
		case "objectifRelie" : //Ajouté par ddesbie
		case "CRCProgramme" :
		case "infoDPI" :
		case "sousProgramme" :
		case "infoCrcRetenue" :
		case "programmeSpecialite" :        $GLOBALS[$name] = array(); 
 		                                    array_push($parent,$name); 
 		                                    break;
 		
 		//log
 		case "reponseBEC" :                 	echo "<hr><b>REPONSE BEC :</b><br><hr>"; break;
 		case "listeEleve" : 	echo "<br><hr><b>LISTE ELEVE :</b>"; break; 
 		case "sommaireCodePermanent" :      	echo "<br><hr><b>SOMMAIRE CODE PERMANENT :</b>"; break;
 		case "listeCitoyennete" :           
 		case "listeDossierIdentification" : 
 		case "listeObjectifStandard" :      
 		case "listeSanction" :              
 		case "listeProgramme" :  
 		case "listeCours" :      
 		case "listeResultatCours" :         
 		case "listeCoursNonSuivi" :       
 		case "listeStage" :                 
 		case "listeEpreuveSynthese" :      
 		case "listeEpreuveMinisterielle" :  
 		case "listeStatistiqueDiscipline" :
 		case "listeCoursCRC" :
 		case "listeObjectifStandardRelie" : //Ajouté par ddesbie
 		case "listeCRCProgramme" :
 		case "listeDPI" :
 		case "listeSousProgramme" :
 		case "listeProgrammeSpecialite" : 	echo "<br><font color='blue'>".$name." :</font><br>"; break;
 		                     
 		default : $balise = $name;
 	}	
}

//fermeture de balise
function fermeture ($parser, $name)
{
	global $parent, $balise;
	
	//enregistrement des données
	switch($name)
 	{
 		case "sommaireNombreDossier" : sommaireNombreDossier(); break;
 		case "eleve" : 								 eleve(); break; 
 		case "codePermanent" :         codePermanent(); break;
 		case "citoyennete" :           citoyennete(); break;
 		case "dossierIdentification" : dossierIdentification(); break;
 		case "programme" :             inscriptionProgramme(); break;
 		case "cours" :                 inscriptionCours(); break;
 		case "resultatCours" :         resultatCours(); break;
 		case "coursNonSuivi" :         coursNonSuivis(); break;
 		case "coursSubstitut" :        coursSubstitut(); break;
 		case "objectifStandard" :      objectifStandard(); break;
 		case "stage" :                 stage(); break;
 		case "epreuveSynthese" :       epreuveSynthese(); break;
 		case "epreuveMinisterielle" :  epreuveMinisterielle(); break;
 		case "sanction" :              sanction(); break;
 		case "conditionManquante" :    conditionManquante();break;
 		case "codePermanentTransmis" : codePermanentTransmis(); break;
		case "infoTraitement" :        infoTraitement(); break;
		case "statistiqueDiscipline" : statistiqueDiscipline(); break;
		case "coursCRC" : 						 coursCRC(); break;
		case "programmeRelie" : 			 programmeRelie(); break;
		case "objectifRelie" : 		 		 objectifRelie(); break; //Ajouté par ddesbie
		case "CRCProgramme" :					 CRCProgramme(); break;
		case "infoDPI" :							 infoDPI(); break;
		case "sousProgramme" :				 sousProgramme(); break;
		case "infoCrcRetenue" :				 infoCrcRetenue(); break;
		case "programmeSpecialite" :	 programmeSpecialite(); break;
 		default : $balise = "";
 	}
}

//texte entre les balises
function texte ($parser, $data)
{
	global $parent, $balise;
	
	//assigner le texte au bon tableau
	if (trim($balise) != "" and trim($data) != "")
	{		
		$index = count($parent) - 1;
		$tab = $parent[$index];
		$GLOBALS[$tab][$balise] .= $data; //on concatène (.) car il y a un problème de troncage des string à cause des charactères spéciaux
	}
}

function defaut (){
 return TRUE;

}

/************************************************************************************************************************
	Fonctions enregistrements
************************************************************************************************************************/

function sommaireNombreDossier()
{
	global $sigare, $parent, $sommaireNombreDossier;
	array_pop($parent);
	
	/**************** Procedure pour enlever les duplicate record ********************************/
	$sql = "DELETE from socrate_reponse where ".
	       "codeetab=".($sommaireNombreDossier["codeEtab"] == "" ? 0 : $sommaireNombreDossier["codeEtab"])." and ".
	       "anneecyclen=".($sommaireNombreDossier["anneeCycleN"] == "" ? 0 : $sommaireNombreDossier["anneeCycleN"])." and ".
	       "nomfichierrecu="."'".formatString(substr($sommaireNombreDossier["nomFichierRecu"],0,14))."' and ".
	       "dateheurefichierrecu="."'".formatDate($sommaireNombreDossier["dateHeureFichierRecu"])."' and ".
	       "dateheurefintraitement="."'".formatDate($sommaireNombreDossier["dateHeureFinTraitement"])."' and ".
	       "nombrecperrecu=".($sommaireNombreDossier["nombreCperRecu"] == "" ? 0 : $sommaireNombreDossier["nombreCperRecu"])." and ".
	       "nombrecpererreur=".($sommaireNombreDossier["nombreCperErreur"] == "" ? 0 : $sommaireNombreDossier["nombreCperErreur"])." and ".
	       "nombrecperinvalide=".($sommaireNombreDossier["nombreCperInvalide"] == "" ? 0 : $sommaireNombreDossier["nombreCperInvalide"])." and ".
	       "nombrecperinexistant=".($sommaireNombreDossier["nombreCperInexistant"] == "" ? 0 : $sommaireNombreDossier["nombreCperInexistant"])." and ".
	       "nombredosstraite=".($sommaireNombreDossier["nombreDossTraite"] == "" ? 0 : $sommaireNombreDossier["nombreDossTraite"])." and ".
	       "nombrecpernouveau=".($sommaireNombreDossier["nombreCperNouveau"] == "" ? 0 : $sommaireNombreDossier["nombreCperNouveau"])." and ".
	       "nombredejademinchange=".($sommaireNombreDossier["nombreDejaDemInchange"] == "" ? 0 : $sommaireNombreDossier["nombreDejaDemInchange"])." and ".
	       "nombredejademmaj=".($sommaireNombreDossier["nombreDejaDemMaj"] == "" ? 0 : $sommaireNombreDossier["nombreDejaDemMaj"])." and ".
	       "nombredossiermaj=".($sommaireNombreDossier["nombreDossierMaj"] == "" ? 0 : $sommaireNombreDossier["nombreDossierMaj"])." and ".
	       "nombredevinexistant=".($sommaireNombreDossier["nombreDevInexistant"] == "" ? 0 : $sommaireNombreDossier["nombreDevInexistant"])." and ".
	       "totaldossiertransmis=".($sommaireNombreDossier["totalDossierTransmis"] == "" ? 0 : $sommaireNombreDossier["totalDossierTransmis"])." and ".
	       "totalcpertransmis=".($sommaireNombreDossier["totalCperTransmis"] == "" ? 0 : $sommaireNombreDossier["totalCperTransmis"]);
   
	$sigare->executeSql($sql);
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	/*******************************************************/
		
	$sql = "INSERT INTO socrate_reponse (".
	       "codeetab,".
	       "anneecyclen,".
	       "nomfichierrecu,".
	       "dateheurefichierrecu,".
	       "dateheurefintraitement,".
	       "nombrecperrecu,".
	       "nombrecpererreur,".
	       "nombrecperinvalide,".
	       "nombrecperinexistant,".
	       "nombredosstraite,".
	       "nombrecpernouveau,".
	       "nombredejademinchange,".
	       "nombredejademmaj,".
	       "nombredossiermaj,".
	       "nombredevinexistant,".
	       "totaldossiertransmis,".
	       "totalcpertransmis".
	       ") VALUES (".
	       ($sommaireNombreDossier["codeEtab"] == "" ? 0 : $sommaireNombreDossier["codeEtab"]).",".
	       ($sommaireNombreDossier["anneeCycleN"] == "" ? 0 : $sommaireNombreDossier["anneeCycleN"]).",".
	       "'".formatString($sommaireNombreDossier["nomFichierRecu"])."',".
	       "'".formatDate($sommaireNombreDossier["dateHeureFichierRecu"])."',".
	       "'".formatDate($sommaireNombreDossier["dateHeureFinTraitement"])."',".
	       ($sommaireNombreDossier["nombreCperRecu"] == "" ? 0 : $sommaireNombreDossier["nombreCperRecu"]).",".
	       ($sommaireNombreDossier["nombreCperErreur"] == "" ? 0 : $sommaireNombreDossier["nombreCperErreur"]).",".
	       ($sommaireNombreDossier["nombreCperInvalide"] == "" ? 0 : $sommaireNombreDossier["nombreCperInvalide"]).",".
	       ($sommaireNombreDossier["nombreCperInexistant"] == "" ? 0 : $sommaireNombreDossier["nombreCperInexistant"]).",".
	       ($sommaireNombreDossier["nombreDossTraite"] == "" ? 0 : $sommaireNombreDossier["nombreDossTraite"]).",".
	       ($sommaireNombreDossier["nombreCperNouveau"] == "" ? 0 : $sommaireNombreDossier["nombreCperNouveau"]).",".
	       ($sommaireNombreDossier["nombreDejaDemInchange"] == "" ? 0 : $sommaireNombreDossier["nombreDejaDemInchange"]).",".
	       ($sommaireNombreDossier["nombreDejaDemMaj"] == "" ? 0 : $sommaireNombreDossier["nombreDejaDemMaj"]).",".
	       ($sommaireNombreDossier["nombreDossierMaj"] == "" ? 0 : $sommaireNombreDossier["nombreDossierMaj"]).",".
	       ($sommaireNombreDossier["nombreDevInexistant"] == "" ? 0 : $sommaireNombreDossier["nombreDevInexistant"]).",".
	       ($sommaireNombreDossier["totalDossierTransmis"] == "" ? 0 : $sommaireNombreDossier["totalDossierTransmis"]).",".
	       ($sommaireNombreDossier["totalCperTransmis"] == "" ? 0 : $sommaireNombreDossier["totalCperTransmis"]).")";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/	
	$sql = "select * from socrate_reponse where ".
	       "codeetab=".($sommaireNombreDossier["codeEtab"] == "" ? 0 : $sommaireNombreDossier["codeEtab"])." and ".
	       "anneecyclen=".($sommaireNombreDossier["anneeCycleN"] == "" ? 0 : $sommaireNombreDossier["anneeCycleN"])." and ".
	       "nomfichierrecu="."'".formatString(substr($sommaireNombreDossier["nomFichierRecu"],0,14))."' and ".
	       "dateheurefichierrecu="."'".formatDate($sommaireNombreDossier["dateHeureFichierRecu"])."' and ".
	       "dateheurefintraitement="."'".formatDate($sommaireNombreDossier["dateHeureFinTraitement"])."' and ".
	       "nombrecperrecu=".($sommaireNombreDossier["nombreCperRecu"] == "" ? 0 : $sommaireNombreDossier["nombreCperRecu"])." and ".
	       "nombrecpererreur=".($sommaireNombreDossier["nombreCperErreur"] == "" ? 0 : $sommaireNombreDossier["nombreCperErreur"])." and ".
	       "nombrecperinvalide=".($sommaireNombreDossier["nombreCperInvalide"] == "" ? 0 : $sommaireNombreDossier["nombreCperInvalide"])." and ".
	       "nombrecperinexistant=".($sommaireNombreDossier["nombreCperInexistant"] == "" ? 0 : $sommaireNombreDossier["nombreCperInexistant"])." and ".
	       "nombredosstraite=".($sommaireNombreDossier["nombreDossTraite"] == "" ? 0 : $sommaireNombreDossier["nombreDossTraite"])." and ".
	       "nombrecpernouveau=".($sommaireNombreDossier["nombreCperNouveau"] == "" ? 0 : $sommaireNombreDossier["nombreCperNouveau"])." and ".
	       "nombredejademinchange=".($sommaireNombreDossier["nombreDejaDemInchange"] == "" ? 0 : $sommaireNombreDossier["nombreDejaDemInchange"])." and ".
	       "nombredejademmaj=".($sommaireNombreDossier["nombreDejaDemMaj"] == "" ? 0 : $sommaireNombreDossier["nombreDejaDemMaj"])." and ".
	       "nombredossiermaj=".($sommaireNombreDossier["nombreDossierMaj"] == "" ? 0 : $sommaireNombreDossier["nombreDossierMaj"])." and ".
	       "nombredevinexistant=".($sommaireNombreDossier["nombreDevInexistant"] == "" ? 0 : $sommaireNombreDossier["nombreDevInexistant"])." and ".
	       "totaldossiertransmis=".($sommaireNombreDossier["totalDossierTransmis"] == "" ? 0 : $sommaireNombreDossier["totalDossierTransmis"])." and ".
	       "totalcpertransmis=".($sommaireNombreDossier["totalCperTransmis"] == "" ? 0 : $sommaireNombreDossier["totalCperTransmis"]);
   
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
	//enregistrement du log
	log_buffer();
}

function eleve() 
{
	global $handle, $sigare, $parent, $sommaireNombreDossier, $eleve;
	array_pop($parent);
	
	/**************** Procedure pour enlever les duplicate record ********************************/
	$sql = "DELETE from socrate_rens_gen where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "une116="."'".formatString($eleve["nomFamille"])."' and ".
	       "une198="."'".formatString($eleve["prenom"])."' and ".
	       "srt100="."'".formatDate($eleve["dateMAJDossierEleve"])."'";

	$sigare->executeSql($sql);
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	/************************************************/
	
	$sql = "INSERT INTO socrate_rens_gen (".
	       "une100,".
	       "une116,".
	       "une198,".
	       "srt100".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".formatString($eleve["nomFamille"])."',".
	       "'".formatString($eleve["prenom"])."',".
	       "'".formatDate($eleve["dateMAJDossierEleve"])."')";
	
	echo "<br><font color='blue'>eleve :</font><br>";
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_rens_gen where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "une116="."'".formatString($eleve["nomFamille"])."' and ".
	       "une198="."'".formatString($eleve["prenom"])."' and ".
	       "srt100="."'".formatDate($eleve["dateMAJDossierEleve"])."'";

	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
	/**************** Procedure pour enlever les duplicate record ********************************/
	$sql = "DELETE from socrate_fichier where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "nomfichierrecu="."'".formatString(substr($sommaireNombreDossier["nomFichierRecu"],0,14))."'";
	       
	$sigare->executeSql($sql);
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	/**************** Procedure pour enlever les duplicate record ********************************/
	
	$sql = "INSERT INTO socrate_fichier (".
	       "une100,".
	       "nomfichierrecu".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".formatString($sommaireNombreDossier["nomFichierRecu"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_fichier where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "nomfichierrecu="."'".formatString(substr($sommaireNombreDossier["nomFichierRecu"],0,14))."'";
	       
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
	//enregistrement du log
	log_buffer();
}

function codePermanent()
{
	global $sigare, $parent, $eleve,$codePermanentTransmis;
	
	if (in_array("eleve",$parent))
	{
		echo "<br><hr><br>";
		echo "<font color='green'>codePermanent - ".$eleve["codePermanent"]."</font>";
		echo "<br>";
		
		//vérifier si les renseignement existe
		echo "<br><font color='blue'>Vérifier si les renseignements existent :</font><br>";
		$sql = "select * from socrate_rens_gen where une100='".$eleve["codePermanent"]."'";
		echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
		$sigare->executeSql($sql);
		
		$rens_existe = false;
		if($sigare->recordSuivant())$rens_existe = true;
		echo "<br><font color='darkred'>" . ($rens_existe ? "TRUE" : "FALSE") . "</font><br>\n";
		
		//effacer le BEC
		if($rens_existe)
		{
			echo "<br><font color='blue'>Suppression des anciennes données :</font><br>";
			
			$sql = "delete from socrate_rens_gen where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_citoyennete where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
		
			$sql = "delete from socrate_doss_ident where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_insc_prog where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_insc_cours where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_res_cours where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_cours_non_suivis where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_cours_subst where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_obj_stand where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_stage where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_epr_synt where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_epr_minis where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_sanction where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_cond_manq where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_cours_crc where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_prog_relie where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_prog_obj_relie where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_crc_prog where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_info_dpi where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
			
			$sql = "delete from socrate_info_crc_retenue where une100='".$eleve["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
		}
	}
	if (in_array("codePermanentTransmis",$parent))
	{
		echo "<br><hr><br>";
		echo "<font color='green'>codePermanent - ".$codePermanentTransmis["codePermanent"]."</font>";
		echo "<br>";
		
		//vérifier si les renseignement existe
		echo "<br><font color='blue'>Vérifier si les renseignements existent :</font><br>";
		$sql = "select * from socrate_info_trait where une100='".$codePermanentTransmis["codePermanent"]."'";
		echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
		$sigare->executeSql($sql);
		
		$rens_existe = false;
		if($sigare->recordSuivant())$rens_existe = true;
		echo "<br><font color='darkred'>" . ($rens_existe ? "TRUE" : "FALSE") . "</font><br>\n";
		
		//effacer les stats
		if($rens_existe)
		{
			echo "<br><font color='blue'>Suppression des anciennes données :</font><br>";
			
			$sql = "delete from socrate_stat_disc where une100='".$codePermanentTransmis["codePermanent"]."'";
			echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
			$sigare->executeSql($sql);
		}
	}
}

function citoyennete()
{
	global $sigare, $parent, $eleve, $citoyennete;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_citoyennete (".
	       "une100,".
	       "uno010,".
	       "crm913,".
	       "crm912,".
	       "crm143,".
	       "trim_debut,". //Modifier par ddesbie	//"crm901,".
	       "crm141,".
	       "crm913_C,".
	       "crm912_C".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$citoyennete["codeOrganisme"]."',".
	       "'".formatDate($citoyennete["dateEntreeVigueurCritereStatutResidentQuebec"])."',".
	       "'".formatDate($citoyennete["dateExpirationCritereStatutResidentQuebec"])."',".
	       "'".$citoyennete["statutResidentQuebec"]."',".
	       "'".$citoyennete["anneeTrimestreDebut"]."',". //Modifier par ddesbie	//"'".formatDate($citoyennete["dateMAJ"])."',".
	       "'".$citoyennete["statutLegalCanada"]."',".
	       "'".formatDate($citoyennete["dateEntreeVigueurStatutLegalCanada"])."',".
	       "'".formatDate($citoyennete["dateExpirationStatutLegalCanada"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_citoyennete where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$citoyennete["codeOrganisme"]."' and ".
	       "crm913="."'".formatDate($citoyennete["dateEntreeVigueurCritereStatutResidentQuebec"])."' and ".
	       "crm912="."'".formatDate($citoyennete["dateExpirationCritereStatutResidentQuebec"])."' and ".
	       "crm143="."'".$citoyennete["statutResidentQuebec"]."' and ".
	       "trim_debut="."'".$citoyennete["anneeTrimestreDebut"]."' and ".	//Modifier par ddesbie	//"crm901,". //"'".formatDate($citoyennete["dateMAJ"])."',".
	       "crm141="."'".$citoyennete["statutLegalCanada"]."' and ".
	       "crm913_C="."'".formatDate($citoyennete["dateEntreeVigueurStatutLegalCanada"])."' and ".
	       "crm912_C="."'".formatDate($citoyennete["dateExpirationStatutLegalCanada"])."'";
  
	$sigare->executeSql($sql);
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function dossierIdentification()
{
	global $sigare, $parent, $eleve, $dossierIdentification;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_doss_ident (".
	       "une100,".
	       "uno010,".
	       "uno016,".
	       "srt022,".
	       "crm901".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$dossierIdentification["codeOrganisme"]."',".
	       "'".formatString($dossierIdentification["nomOrganisme"])."',".
	       ($dossierIdentification["numeroDossierAdmission"] == "" ? "0" : $dossierIdentification["numeroDossierAdmission"] ).",".
	       "'".formatDate($dossierIdentification["dateMAJOrganisme"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_doss_ident where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$dossierIdentification["codeOrganisme"]."' and ".
	       "uno016="."'".formatString($dossierIdentification["nomOrganisme"])."' and ".
	       "srt022=".($dossierIdentification["numeroDossierAdmission"] == "" ? "0" : $dossierIdentification["numeroDossierAdmission"] )." and ".
	       "crm901="."'".formatDate($dossierIdentification["dateMAJOrganisme"])."'";

	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
}

function inscriptionProgramme()
{
	global $sigare, $parent, $eleve, $programme;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_insc_prog (".
	       "une100,".
	       "uno010,".
	       "crm200,".
	       "crm210,".
	       "oec004,".
	       "oec005,".
	       "oec002,".
	       "srt185,".
	       "crm901,".
	       "crm061".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$programme["codeOrganisme"]."',".
	       "'".substr($programme["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($programme["anneeTrimestre"])."',".
	       "'".$programme["codeProgrammeCollegial"]."',".
	       ($programme["anneeCivileVersionProgrammeCollegial"] == "" ? 0 : $programme["anneeCivileVersionProgrammeCollegial"]).",".
	       "'".formatString($programme["nomProgrammeCollegial"])."',".
	       "'".$programme["indicateurCheminementDecBacc"]."',".
	       "'".formatDate($programme["dateMAJ"])."',".
	       "'".$programme["typeFrequentationScolaire"]."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_insc_prog where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$programme["codeOrganisme"]."' and ".
	       "crm200="."'".substr($programme["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($programme["anneeTrimestre"])."' and ".
	       "oec004="."'".$programme["codeProgrammeCollegial"]."' and ".
	       "oec005=".($programme["anneeCivileVersionProgrammeCollegial"] == "" ? 0 : $programme["anneeCivileVersionProgrammeCollegial"])." and ".
	       "oec002 ".(formatString(substr($programme["nomProgrammeCollegial"],0,26)) == "" ? "=''" : "like '".formatString(substr($programme["nomProgrammeCollegial"],0,26))."%'")." and ".
	       "srt185="."'".$programme["indicateurCheminementDecBacc"]."' and ".
	       "crm901="."'".formatDate($programme["dateMAJ"])."' and ".
	       "crm061="."'".$programme["typeFrequentationScolaire"]."'";

	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function inscriptionCours()
{
	global $sigare, $parent, $eleve, $cours;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_insc_cours (".
	       "une100,".
	       "uno010,".
	       "crm200,".
	       "crm210,".
	       "srt136,".
	       "oec003,".
	       "oec001,".
	       "srt135,".
	       "oec001p,".
	       "serv_ens_cours,".
	       "srt010,".
	       "crm901".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$cours["codeOrganismeCRC"]."',".
	       "'".substr($cours["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($cours["anneeTrimestre"])."',".
	       "'',".
	       "'".$cours["codeCoursCollegial"]."',".
	       "'".formatString($cours["nomCoursCollegial"])."',".
	       "'',".
	       "'".formatString($cours["nomCoursOrganismePartenaire"])."',".
	       "'".$cours["serviceEnseignementCours"]."',".
	       ($cours["groupeHoraire"] == "" ? 0 : $cours["groupeHoraire"]).",".
	       "'".formatDate($cours["dateMAJ"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_insc_cours where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$cours["codeOrganismeCRC"]."' and ".
	       "crm200="."'".substr($cours["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($cours["anneeTrimestre"])."' and ".
	       "srt136='' and ".
	       "oec003="."'".$cours["codeCoursCollegial"]."' and ".
	       "oec001 ".(formatString(substr($cours["nomCoursCollegial"],0,29)) == "" ? "=''" : "like '".formatString(substr($cours["nomCoursCollegial"],0,29))."%'")." and ".
	       "srt135='' and ".
	       "oec001p ".(formatString(substr($cours["nomCoursOrganismePartenaire"],0,29)) == "" ? "=''" : "like '".formatString(substr($cours["nomCoursOrganismePartenaire"],0,29))."%'" )." and ".
	       "serv_ens_cours="."'".$cours["serviceEnseignementCours"]."' and ".
	       "srt010=".($cours["groupeHoraire"] == "" ? 0 : $cours["groupeHoraire"])." and ".
	       "crm901="."'".formatDate($cours["dateMAJ"])."'";

	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function resultatCours()
{
	global $sigare, $parent, $eleve, $resultatCours;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_res_cours (".
	       "une100,".
	       "uno010,".
	       "crm200,".
	       "crm210,".
	       "srt136,".
	       "oec003,".
	       "oec001,".
	       "serv_ens_cours,".
	       "srt010,".
	       "srt135,".
	       "oec001p,".
	       "srt009,".
	       "srt021,".
	       "srt020,".
	       "srt146,".
	       "srt075,".
	       "srt032,".
	       "srt063,".
	       "srt069,".
	       "crm901".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$resultatCours["codeOrganismeCRC"]."',".
	       "'".substr($resultatCours["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($resultatCours["anneeTrimestre"])."',".
	       "'".$resultatCours["codeOrganismePartenaire"]."',".
	       "'".$resultatCours["codeCoursCollegial"]."',".
	       "'".formatString($resultatCours["nomCoursCollegial"])."',".
	       "'".$resultatCours["serviceEnseignementCours"]."',".
	       ($resultatCours["groupeHoraire"] == "" ? 0 : $resultatCours["groupeHoraire"]).",".
	       "'".$resultatCours["codeCoursOrganismePartenaire"]."',".
	       "'".formatString($resultatCours["nomCoursCollegialPartenaire"])."',".
	       ($resultatCours["groupeEvaluation"] == "" ? 0 : $resultatCours["groupeEvaluation"]).",".
	       ($resultatCours["noteScolaire"] == "" ? 0 : $resultatCours["noteScolaire"]).",".
	       ($resultatCours["moyenneGroupeEvaluation"] == "" ? 0 : $resultatCours["moyenneGroupeEvaluation"]).",".
	       "'".$resultatCours["typeResultatCoursSuivi"]."',".
	       ($resultatCours["nombreUnitesCours"] == "" ? 0 : $resultatCours["nombreUnitesCours"]).",".
	       "'".$resultatCours["langueActivite"]."',".
	       ($resultatCours["CRC"] == "" ? 0 : $resultatCours["CRC"]).",".
	       "'".$resultatCours["situationCRC"]."',".
	       "'".formatDate($resultatCours["dateMAJ"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_res_cours where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$resultatCours["codeOrganismeCRC"]."' and ".
	       "crm200="."'".substr($resultatCours["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($resultatCours["anneeTrimestre"])."' and ".
	       "srt136="."'".$resultatCours["codeOrganismePartenaire"]."' and ".
	       "oec003="."'".$resultatCours["codeCoursCollegial"]."' and ".
	       "oec001 ".(formatString(substr($resultatCours["nomCoursCollegial"],0,29))== "" ? "=''" : "like '".formatString(substr($resultatCours["nomCoursCollegial"],0,29))."%'" )." and ".
	       "serv_ens_cours="."'".$resultatCours["serviceEnseignementCours"]."' and ".
	       "srt010=".($resultatCours["groupeHoraire"] == "" ? 0 : $resultatCours["groupeHoraire"])." and ".
	       "srt135="."'".$resultatCours["codeCoursOrganismePartenaire"]."' and ".
	       "oec001p ".(formatString(substr($resultatCours["nomCoursCollegialPartenaire"],0,29)) == "" ? "=''" : "like '".formatString(substr($resultatCours["nomCoursCollegialPartenaire"],0,29))."%'" )." and ".
	       "srt009=".($resultatCours["groupeEvaluation"] == "" ? 0 : $resultatCours["groupeEvaluation"])." and ".
	       "srt021=".($resultatCours["noteScolaire"] == "" ? 0 : $resultatCours["noteScolaire"])." and ".
	       "srt020=".($resultatCours["moyenneGroupeEvaluation"] == "" ? 0 : $resultatCours["moyenneGroupeEvaluation"])." and ".
	       "srt146="."'".$resultatCours["typeResultatCoursSuivi"]."' and ".
	       "srt075=".($resultatCours["nombreUnitesCours"] == "" ? 0 : $resultatCours["nombreUnitesCours"])." and ".
	       "srt032="."'".$resultatCours["langueActivite"]."' and ".
	       "srt063=".($resultatCours["CRC"] == "" ? 0 : $resultatCours["CRC"])." and ".
	       "srt069="."'".$resultatCours["situationCRC"]."' and ".
	       "crm901="."'".formatDate($resultatCours["dateMAJ"])."'";

	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
}

function coursNonSuivis()
{
	global $sigare, $parent, $eleve, $coursNonSuivi;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_cours_non_suivis (".
	       "une100,".
	       "uno010,".
	       "crm200,".
	       "crm210,".
	       "oec003,".
	       "oec001,".
	       "srt133,".
	       "srt075,".
	       "srt032,".
	       "crm901".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$coursNonSuivi["codeOrganismeCRC"]."',".
	       "'".substr($coursNonSuivi["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($coursNonSuivi["anneeTrimestre"])."',".
	       "'".$coursNonSuivi["codeCoursCollegial"]."',".
	       "'".formatString($coursNonSuivi["nomCoursCollegial"])."',".
	       "'".$coursNonSuivi["typeCoursNonSuivi"]."',".
	       (trim($coursNonSuivi["nombreUnitesCours"]) == "" ? 0 : $coursNonSuivi["nombreUnitesCours"]).",".
	       "'".$coursNonSuivi["langueActivite"]."',".
	       "'".formatDate($coursNonSuivi["dateMAJ"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_cours_non_suivis where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$coursNonSuivi["codeOrganismeCRC"]."' and ".
	       "crm200="."'".substr($coursNonSuivi["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($coursNonSuivi["anneeTrimestre"])."' and ".
	       "oec003="."'".$coursNonSuivi["codeCoursCollegial"]."' and ".
	       "oec001 ".(formatString(substr($coursNonSuivi["nomCoursCollegial"],0,29))== "" ? "=''" : "like '".formatString(substr($coursNonSuivi["nomCoursCollegial"],0,29))."%'" )." and ".
	       "srt133="."'".$coursNonSuivi["typeCoursNonSuivi"]."' and ".
	       "srt075=".(trim($coursNonSuivi["nombreUnitesCours"]) == "" ? 0 : $coursNonSuivi["nombreUnitesCours"])." and ".
	       "srt032="."'".$coursNonSuivi["langueActivite"]."' and ".
	       "crm901="."'".formatDate($coursNonSuivi["dateMAJ"])."'";

	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function coursSubstitut()
{
	global $sigare, $parent, $eleve, $coursNonSuivi, $coursSubstitut;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_cours_subst (".
	       "une100,".
	       "uno010,".
	       "crm200,".
	       "crm210,".
	       "oec003,".
	       "srt139".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$coursNonSuivi["codeOrganismeCRC"]."',".
	       "'".substr($coursNonSuivi["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($coursNonSuivi["anneeTrimestre"])."',".
	       "'".$coursNonSuivi["codeCoursCollegial"]."',".
	       "'".formatString($coursSubstitut["codeCoursSubstitut"])."')"; //modifier par ddesbie	//"'".formatString($coursSubstitut["codeCoursSubstituant"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_cours_subst where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$coursNonSuivi["codeOrganismeCRC"]."' and ".
	       "crm200="."'".substr($coursNonSuivi["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($coursNonSuivi["anneeTrimestre"])."' and ".
	       "oec003="."'".$coursNonSuivi["codeCoursCollegial"]."' and ".
	       "srt139="."'".formatString($coursNonSuivi["codeCoursSubstitut"])."'";
	       
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
}

function objectifStandard()
{
	global $sigare, $parent, $eleve, $objectifStandard;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_obj_stand (".
	       "une100,".
	       "uno010,".
	       "crm200,".
	       "crm210,".
	       "oec008,".
	       "oec008n,".
	       "sec010,".
	       "sec020,".
	       "sec040,".
	       "crm901".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$objectifStandard["codeOrganisme"]."',".
	       "'".substr($objectifStandard["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($objectifStandard["anneeTrimestre"])."',".
	       "'".$objectifStandard["codeObjectifStandard"]."',".
	       "'".formatString($objectifStandard["nomObjectifStandard"])."',".
	       "'".$objectifStandard["natureAtteinteObjectifStandard"]."',".
	       "'".$objectifStandard["indicateurValiditeOSA"]."',".
	       "'".$objectifStandard["langueObjectif"]."',".
	       "'".formatDate($objectifStandard["dateMAJ"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_obj_stand where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$objectifStandard["codeOrganisme"]."' and ".
	       "crm200="."'".substr($objectifStandard["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($objectifStandard["anneeTrimestre"])."' and ".
	       "oec008="."'".$objectifStandard["codeObjectifStandard"]."' and ".
	       "oec008n ".(formatString(substr($objectifStandard["nomObjectifStandard"],0,30))== "" ? "=''" : "like '".formatString(substr($objectifStandard["nomObjectifStandard"],0,30))."%'" )." and ".
	       "sec010="."'".$objectifStandard["natureAtteinteObjectifStandard"]."' and ".
	       "sec020="."'".$objectifStandard["indicateurValiditeOSA"]."' and ".
	       "sec040="."'".$objectifStandard["langueObjectif"]."' and ".
	       "crm901="."'".formatDate($objectifStandard["dateMAJ"])."'";

	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function stage()
{
	global $sigare, $parent, $eleve, $stage;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_stage (".
	       "une100,".
	       "uno001,".
	       "crm200,".
	       "crm210,".
	       "oec007,".
	       "oec005,".
	       "oec007n,".
	       "srt032,".
	       "srt019,".
	       "crm901".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$stage["codeOrganismeCRC"]."',".
	       "'".substr($stage["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($stage["anneeTrimestre"])."',".
	       "'".$stage["codeStageCollegialATE"]."',".
	       (trim($stage["anneeCivileVersionProgrammeCollegialATE"]) == "" ? 0 : $stage["anneeCivileVersionProgrammeCollegialATE"]).",".
	       "'".formatString($stage["nomStageCollegialATE"])."',".
	       "'".$stage["langueActivite"]."',".
	       (trim($stage["nombreHeuresStageATE"]) == "" ? 0 : $stage["nombreHeuresStageATE"]).",".
	       "'".formatDate($stage["dateMAJ"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_stage where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno001="."'".$stage["codeOrganismeCRC"]."' and ".
	       "crm200="."'".substr($stage["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($stage["anneeTrimestre"])."' and ".
	       "oec007="."'".$stage["codeStageCollegialATE"]."' and ".
	       "oec005=".(trim($stage["anneeCivileVersionProgrammeCollegialATE"]) == "" ? 0 : $stage["anneeCivileVersionProgrammeCollegialATE"])." and ".
	       "oec007n="."'".formatString(substr($stage["nomStageCollegialATE"],0,30))."' and ".
	       "srt032="."'".$stage["langueActivite"]."' and ".
	       "srt019=".(trim($stage["nombreHeuresStageATE"]) == "" ? 0 : $stage["nombreHeuresStageATE"])." and ".
	       "crm901="."'".formatDate($stage["dateMAJ"])."'";
	       
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function epreuveSynthese()
{
	global $sigare, $parent, $eleve, $epreuveSynthese;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_epr_synt (".
	       "une100,".
	       "uno001,".
	       "crm200,".
	       "crm210,".
	       "oec006,".
	       "oec005,".
	       "oec006n,".
	       "srt080,".
	       "srt032,".
	       "crm901".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$epreuveSynthese["codeOrganismeCRC"]."',".
	       "'".substr($epreuveSynthese["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($epreuveSynthese["anneeTrimestre"])."',".
	       "'".$epreuveSynthese["codeEpreuveCollegiale"]."',".
	       (trim($epreuveSynthese["anneeCivileVersionProgrammeCollegialEpreuve"]) == "" ? 0 : $epreuveSynthese["anneeCivileVersionProgrammeCollegialEpreuve"]).",".
	       "'".formatString($epreuveSynthese["nomEpreuveCollegiale"])."',".
	       "'".$epreuveSynthese["verdictEpreuveSynthese"]."',".
	       "'".$epreuveSynthese["langueActivite"]."',".
	       "'".formatDate($epreuveSynthese["dateMAJ"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_epr_synt where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno001="."'".$epreuveSynthese["codeOrganismeCRC"]."' and ".
	       "crm200="."'".substr($epreuveSynthese["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($epreuveSynthese["anneeTrimestre"])."' and ".
	       "oec006="."'".$epreuveSynthese["codeEpreuveCollegiale"]."' and ".
	       "oec005=".(trim($epreuveSynthese["anneeCivileVersionProgrammeCollegialEpreuve"]) == "" ? 0 : $epreuveSynthese["anneeCivileVersionProgrammeCollegialEpreuve"])." and ".
	       "oec006n ".(formatString(substr($epreuveSynthese["nomEpreuveCollegiale"],0,30))== "" ? "=''" : "like '".formatString(substr($epreuveSynthese["nomEpreuveCollegiale"],0,30))."%'" )." and ".
	       "srt080="."'".$epreuveSynthese["verdictEpreuveSynthese"]."' and ".
	       "srt032="."'".$epreuveSynthese["langueActivite"]."' and ".
	       "crm901="."'".formatDate($epreuveSynthese["dateMAJ"])."'";
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function epreuveMinisterielle()
{
	global $sigare, $parent, $eleve, $epreuveMinisterielle;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_epr_minis (".
	       "une100,".
	       "uno010,".
	       "crm200,".
	       "crm210,".
	       "code_epr_minis,".
	       "oec005,".
	       "emc002,".
	       "crm901".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$epreuveMinisterielle["codeOrganisme"]."',".
	       "'".substr($epreuveMinisterielle["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($epreuveMinisterielle["anneeTrimestre"])."',".
	       "'".$epreuveMinisterielle["codeEpreuveMinisterielle"]."',".
	       (trim($epreuveMinisterielle["anneeCivileVersionProgrammeCollegial"]) == "" ? 0 : $epreuveMinisterielle["anneeCivileVersionProgrammeCollegial"]).",".
	       "'".$epreuveMinisterielle["verdict"]."',".
	       "'".formatDate($epreuveMinisterielle["dateMAJ"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_epr_minis where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$epreuveMinisterielle["codeOrganisme"]."' and ".
	       "crm200="."'".substr($epreuveMinisterielle["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($epreuveMinisterielle["anneeTrimestre"])."' and ".
	       "code_epr_minis="."'".$epreuveMinisterielle["codeEpreuveMinisterielle"]."' and ".
	       "oec005=".(trim($epreuveMinisterielle["anneeCivileVersionProgrammeCollegial"]) == "" ? 0 : $epreuveMinisterielle["anneeCivileVersionProgrammeCollegial"])." and ".
	       "emc002="."'".$epreuveMinisterielle["verdict"]."' and ".
	       "crm901="."'".formatDate($epreuveMinisterielle["dateMAJ"])."'";
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function sanction()
{
	global $sigare, $parent, $eleve, $sanction;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_sanction (".
	       "une100,".
	       "uno010,".
	       "sec140,".
	       "crm200,".
	       "sec155,".
	       "sec031,".
	       "oec005,".
	       "crm009,".
	       "ind_droit_dec,".
	       "srt032,".
	       "sec250".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$sanction["codeOrganisme"]."',".
	       "'".$sanction["codeOrganismeCollaborateur"]."',".
	       "'".substr($sanction["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($sanction["anneeTrimestre"])."',".
	       "'".$sanction["codeProgrammeCollegial"]."',".
	       (trim($sanction["anneeCivileVersionProgrammeCollegial"]) == "" ? 0 : $sanction["anneeCivileVersionProgrammeCollegial"]).",".
	       "'".$sanction["typeDiplome"]."',".
	       "'".$sanction["indicateurDroitDEC"]."',".
	       "'".$sanction["langue"]."',".
	       "'".formatDate($sanction["dateMAJ"])."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_sanction where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$sanction["codeOrganisme"]."' and ".
	       "sec140="."'".$sanction["codeOrganismeCollaborateur"]."' and ".
	       "crm200="."'".substr($sanction["anneeTrimestre"],0,4)."' and ".
	       "sec155="."'".formatTrimestre($sanction["anneeTrimestre"])."' and ".
	       "sec031="."'".$sanction["codeProgrammeCollegial"]."' and ".
	       "oec005=".(trim($sanction["anneeCivileVersionProgrammeCollegial"]) == "" ? 0 : $sanction["anneeCivileVersionProgrammeCollegial"])." and ".
	       "crm009="."'".$sanction["typeDiplome"]."' and ".
	       "ind_droit_dec ".(substr($sanction["indicateurDroitDEC"],0,1)== "" ? "=''" : "like '".substr($sanction["indicateurDroitDEC"],0,1)."%'" )." and ".
	       "srt032="."'".$sanction["langue"]."' and ".
	       "sec250="."'".formatDate($sanction["dateMAJ"])."'";
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function conditionManquante()
{
	global $sigare, $parent, $eleve, $sanction, $conditionManquante;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_cond_manq (".
	       "une100,".
	       "uno010,".
	       "crm200,".
	       "sec155,".
	       "sec031,".
	       "cond_manq_sanction,".
	       "oec002,".
	       "nbr_min_unite".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$sanction["codeOrganisme"]."',".
	       "'".substr($sanction["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($sanction["anneeTrimestre"])."',".
	       "'".$sanction["codeProgrammeCollegial"]."',".
	       "'".$conditionManquante["conditionManquantePourSanction"]."',".
	       "'".formatString($conditionManquante["nomProgrammeCollegial"])."',".
	       (trim($conditionManquante["nombreMinimunUnitesProgramme"]) == "" ? 0 : $conditionManquante["nombreMinimunUnitesProgramme"]).")";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_cond_manq where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$sanction["codeOrganisme"]."' and ".
	       "crm200="."'".substr($sanction["anneeTrimestre"],0,4)."' and ".
	       "sec155="."'".formatTrimestre($sanction["anneeTrimestre"])."' and ".
	       "sec031="."'".$sanction["codeProgrammeCollegial"]."' and ".
	       "cond_manq_sanction="."'".$conditionManquante["conditionManquantePourSanction"]."' and ".
	       "oec002 ".(formatString(substr($conditionManquante["nomProgrammeCollegial"],0,26))== "" ? "=''" : "like '".formatString(substr($conditionManquante["nomProgrammeCollegial"],0,26))."%'" )." and ".
	       "nbr_min_unite=".(trim($conditionManquante["nombreMinimunUnitesProgramme"]) == "" ? 0 : $conditionManquante["nombreMinimunUnitesProgramme"]);

	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function codePermanentTransmis()
{
	global $parent;
	array_pop($parent);
}

function infoTraitement()
{
	global $sigare, $parent, $sommaireNombreDossier, $codePermanentTransmis, $infoTraitement;
	array_pop($parent);
	
	/**************** Procedure pour enlever les duplicate record ********************************/
	$sql = "DELETE from socrate_info_trait where ".
	       "une100="."'".$codePermanentTransmis["codePermanent"]."' and ". 
	       "nomfichierrecu="."'".formatString(substr($sommaireNombreDossier["nomFichierRecu"],0,14))."' and ".
	       "datedernieremajdossier="."'".formatDate($infoTraitement["dateDerniereMajDossier"])."' and ".
	       "typemessage="."'".$infoTraitement["typeMessage"]."' and ".
	       "codemessage="."'".$infoTraitement["codeMessage"]."' and ".
	       "nommessage="."'".formatString(substr($infoTraitement["message"],0,30))."' and ".
	       "coderaisontransmission="."'".$infoTraitement["codeRaisonTransmission"]."' and ".
	       "raisontransmission="."'".formatString(substr($infoTraitement["raisonTransmission"],0,30))."'";
	
	$sigare->executeSql($sql);
	echo "<font color='darkred'>.$sql.</font><br>";
	/**************** Procedure pour enlever les duplicate record ********************************/
	
	$sql = "INSERT INTO socrate_info_trait (".
	       "une100,".
	       "nomfichierrecu,".
	       "datedernieremajdossier,".
	       "typemessage,".
	       "codemessage,".
	       "nommessage,".
	       "coderaisontransmission,".
	       "raisontransmission".
	       ") VALUES (".
	       "'".$codePermanentTransmis["codePermanent"]."',". 
	       "'".formatString($sommaireNombreDossier["nomFichierRecu"])."',".
	       "'".formatDate($infoTraitement["dateDerniereMajDossier"])."',".
	       "'".$infoTraitement["typeMessage"]."',".
	       "'".$infoTraitement["codeMessage"]."',".
	       "'".formatString($infoTraitement["message"])."',".
	       "'".$infoTraitement["codeRaisonTransmission"]."',".
	       "'".formatString($infoTraitement["raisonTransmission"])."')";
	   
	echo "<br><font color='blue'>infoTraitement :</font><br>";       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_info_trait where ".
	       "une100="."'".$codePermanentTransmis["codePermanent"]."' and ". 
	       "nomfichierrecu="."'".formatString(substr($sommaireNombreDossier["nomFichierRecu"],0,14))."' and ".
	       "datedernieremajdossier="."'".formatDate($infoTraitement["dateDerniereMajDossier"])."' and ".
	       "typemessage="."'".$infoTraitement["typeMessage"]."' and ".
	       "codemessage="."'".$infoTraitement["codeMessage"]."' and ".
	       "nommessage="."'".formatString(substr($infoTraitement["message"],0,30))."' and ".
	       "coderaisontransmission="."'".$infoTraitement["codeRaisonTransmission"]."' and ".
	       "raisontransmission="."'".formatString(substr($infoTraitement["raisonTransmission"],0,30))."'";
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
	//enregistrement du log
	log_buffer();
}

function statistiqueDiscipline()
{
	global $sigare, $parent, $codePermanentTransmis, $statistiqueDiscipline;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_stat_disc(".
	       "une100,".
	       "code_discipl,".
	       "moy_pond_crc,".
	       "nbr_crs_moy_pond,".
	       "nbr_un_moy_pond".
	       ") VALUES (".
	       "'".$codePermanentTransmis["codePermanent"]."',". 
	       "'".$statistiqueDiscipline["codeDiscipline"]."',".
	       (trim($statistiqueDiscipline["moyPondCrcDisc"]) == "" ? 0 : $statistiqueDiscipline["moyPondCrcDisc"]).",".
	       (trim($statistiqueDiscipline["nombreCoursMoyPondCrcDisc"]) == "" ? 0 : $statistiqueDiscipline["nombreCoursMoyPondCrcDisc"]).",".
	       (trim($statistiqueDiscipline["nombreUniteMoyPondCrcDisc"]) == "" ? 0 : $statistiqueDiscipline["nombreUniteMoyPondCrcDisc"]).")";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_stat_disc where ".
	       "une100="."'".$codePermanentTransmis["codePermanent"]."' and ". 
	       "code_discipl="."'".$statistiqueDiscipline["codeDiscipline"]."' and ".
	       "moy_pond_crc=".(trim($statistiqueDiscipline["moyPondCrcDisc"]) == "" ? 0 : $statistiqueDiscipline["moyPondCrcDisc"])." and ".
	       "nbr_crs_moy_pond=".(trim($statistiqueDiscipline["nombreCoursMoyPondCrcDisc"]) == "" ? 0 : $statistiqueDiscipline["nombreCoursMoyPondCrcDisc"])." and ".
	       "nbr_un_moy_pond=".(trim($statistiqueDiscipline["nombreUniteMoyPondCrcDisc"]) == "" ? 0 : $statistiqueDiscipline["nombreUniteMoyPondCrcDisc"]);
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function coursCRC()
{
	
	global $sigare, $parent, $eleve, $coursCRC;
	array_pop($parent);
	
/**
 * Mathieu Landry à la demande de Annie Duchesne 2015-08-21 
 * Nous devons valider si il y a une duplication de données avant l'insertion dans la table socrate_cours_crc
 */
 	$sql = "select * from socrate_cours_crc where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
           "crm200="."'".substr($coursCRC["anneeTrimestre"],0,4)."' and ".
           "crm210="."'".formatTrimestre($coursCRC["anneeTrimestre"])."' and ".
           "oec003="."'".$coursCRC["codeCoursCollegial"]."' and ".
	       "oec001 ".(formatString(substr($coursCRC["nomCoursCollegial"],0,29))== "" ? "=''" : "like '".formatString(substr($coursCRC["nomCoursCollegial"],0,29))."%'" )." and ".
	       "srt009=".($coursCRC["groupeEvaluation"] == "" ? 0 : $coursCRC["groupeEvaluation"])." and ".
	       "srt021=".($coursCRC["noteScolaire"] == "" ? 0 : $coursCRC["noteScolaire"])." and ".
	       "srt075=".($coursCRC["nombreUnitesCours"] == "" ? 0 : $coursCRC["nombreUnitesCours"])." and ".
	       "srt063=".($coursCRC["CRC"] == "" ? 0 : $coursCRC["CRC"])." and ". 
	       "srt069="."'".$coursCRC["situationCRC"]."' and ".
	       "uno010="."'".$coursCRC["codeOrganismeCRC"]."' and ".
	       "serv_ens_cours="."'".$coursCRC["serviceEnseignementCours"]."' and ".
	       "srt010=".($coursCRC["groupeHoraire"] == "" ? 0 : $coursCRC["groupeHoraire"]) ."' and ".
           "moy_notes_ret=".($coursCRC["moyenneNotesRetenuesCRC"] == "" ? 0 : $coursCRC["moyenneNotesRetenuesCRC"]);
    $sigare->executeSql($sql);
    
    echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";  
    /*************************************************************************************/

    $sql = "INSERT INTO socrate_cours_crc(".
           "une100,".
           "uno010,".
           "oec003,".
           "oec001,".
           "crm200,".
           "crm210,".
           "srt021,".
           "srt009,".
           "srt063,".
           "srt075,".
           "srt069,".
           "serv_ens_cours,".
           "srt010,".
           "moy_notes_ret".
           ") VALUES (".
           "'".$eleve["codePermanent"]."',".
           "'".$coursCRC["codeOrganismeCRC"]."',".
           "'".$coursCRC["codeCoursCollegial"]."',".
           "'".formatString($coursCRC["nomCoursCollegial"])."',".
           "'".substr($coursCRC["anneeTrimestre"],0,4)."',".
           "'".formatTrimestre($coursCRC["anneeTrimestre"])."',".
           ($coursCRC["noteScolaire"] == "" ? 0 : $coursCRC["noteScolaire"]).",".
           ($coursCRC["groupeEvaluation"] == "" ? 0 : $coursCRC["groupeEvaluation"]).",".
           ($coursCRC["CRC"] == "" ? 0 : $coursCRC["CRC"]).",". 
           ($coursCRC["nombreUnitesCours"] == "" ? 0 : $coursCRC["nombreUnitesCours"]).",".
           "'".$coursCRC["situationCRC"]."',".
           "'".$coursCRC["serviceEnseignementCours"]."',".
           ($coursCRC["groupeHoraire"] == "" ? 0 : $coursCRC["groupeHoraire"]).",".
           ($coursCRC["moyenneNotesRetenuesCRC"] == "" ? 0 : $coursCRC["moyenneNotesRetenuesCRC"]).")";

        // Si le record n'existe pas on l'insert SINON on envoit un mail temporaire a mlandry pour test
        if(!$sigare->recordSuivant())
        {
            echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
            $sigare->executeSql($sql);
        }
        else
        {
            mail("mlandry@uqac.ca","Verification duplicat socrate_cours_crc", "Fichier fonctions_socrate.php<br>SQL: ". $sql);
        }

	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_cours_crc where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "uno010="."'".$coursCRC["codeOrganismeCRC"]."' and ".
	       "oec003="."'".$coursCRC["codeCoursCollegial"]."' and ".
	       "oec001 ".(formatString(substr($coursCRC["nomCoursCollegial"],0,29))== "" ? "=''" : "like '".formatString(substr($coursCRC["nomCoursCollegial"],0,29))."%'" )." and ".
	       "crm200="."'".substr($coursCRC["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($coursCRC["anneeTrimestre"])."' and ".
	       "srt021=".($coursCRC["noteScolaire"] == "" ? 0 : $coursCRC["noteScolaire"])." and ".
	       "srt009=".($coursCRC["groupeEvaluation"] == "" ? 0 : $coursCRC["groupeEvaluation"])." and ".
	       "srt063=".($coursCRC["CRC"] == "" ? 0 : $coursCRC["CRC"])." and ". 
	       "srt075=".($coursCRC["nombreUnitesCours"] == "" ? 0 : $coursCRC["nombreUnitesCours"])." and ".
	       "srt069="."'".$coursCRC["situationCRC"]."' and ".
	       "serv_ens_cours="."'".$coursCRC["serviceEnseignementCours"]."' and ".
	       "srt010=".($coursCRC["groupeHoraire"] == "" ? 0 : $coursCRC["groupeHoraire"]);
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function programmeRelie()
{
	global $sigare, $parent, $eleve, $coursCRC, $programmeRelie;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_prog_relie(".
	       "une100,".
	       "crm200,".
	       "crm210,".
	       "oec003,".
	       "oec004".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".substr($coursCRC["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($coursCRC["anneeTrimestre"])."',".
	       "'".$coursCRC["codeCoursCollegial"]."',".
	       "'".$programmeRelie["codeProgrammeCollegial"]."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_prog_relie where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "crm200="."'".substr($coursCRC["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($coursCRC["anneeTrimestre"])."' and ".
	       "oec003="."'".$coursCRC["codeCoursCollegial"]."' and ".
	       "oec004="."'".$programmeRelie["codeProgrammeCollegial"]."'";
	       
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
}

function objectifRelie() //Ajouter par ddesbie
{
	global $sigare, $parent, $eleve, $coursCRC, $programmeRelie, $objectifRelie;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_prog_obj_relie(".
	       "une100,".
	       "crm200,".
	       "crm210,".
	       "oec003,".
	       "oec004,".
	       "code_obj_relie".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".substr($coursCRC["anneeTrimestre"],0,4)."',".
	       "'".formatTrimestre($coursCRC["anneeTrimestre"])."',".
	       "'".$coursCRC["codeCoursCollegial"]."',".
	       "'".$programmeRelie["codeProgrammeCollegial"]."',".
	       "'".$objectifRelie["codeObjectifStandardRelie"]."')";
	       
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_prog_obj_relie where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "crm200="."'".substr($coursCRC["anneeTrimestre"],0,4)."' and ".
	       "crm210="."'".formatTrimestre($coursCRC["anneeTrimestre"])."' and ".
	       "oec003="."'".$coursCRC["codeCoursCollegial"]."' and ".
	       "oec004="."'".$programmeRelie["codeProgrammeCollegial"]."' and ".
	       "code_obj_relie="."'".$objectifRelie["codeObjectifStandardRelie"]."'";
	       
	$sigare->executeSql($sql);
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
	
}

function CRCProgramme()
{
	global $sigare, $parent, $eleve, $CRCProgramme;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_crc_prog(".
	       "une100,".
	       "oec004,".
	       "srt072,".
	       "srt033,".
	       "srt034,".
	       "srt073,".
	       "srt075".
	       ") VALUES (".
	       "'".$eleve["codePermanent"]."',".
	       "'".$CRCProgramme["codeProgrammeCollegial"]."',".
	       ($CRCProgramme["moyennePondereeCRCProgramme"] == "" ? 0 : $CRCProgramme["moyennePondereeCRCProgramme"]).",".
	       ($CRCProgramme["bonnification"] == "" ? 0 : $CRCProgramme["bonnification"]).",".
	       ($CRCProgramme["moyennePondereeCRCDAvantBonificationProgramme"] == "" ? 0 : $CRCProgramme["moyennePondereeCRCDAvantBonificationProgramme"]).",".
	       ($CRCProgramme["nombreCoursRetenusmoyennePondereeCRCProgramme"] == "" ? 0 : $CRCProgramme["nombreCoursRetenusmoyennePondereeCRCProgramme"]).",".
	       ($CRCProgramme["nombreUnitesRetenuesmoyennePondereeCRCProgramme"] == "" ? 0 : $CRCProgramme["nombreUnitesRetenuesmoyennePondereeCRCProgramme"]).")";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_crc_prog where ".
	       "une100="."'".$eleve["codePermanent"]."' and ".
	       "oec004="."'".$CRCProgramme["codeProgrammeCollegial"]."' and ".
	       "srt072=".($CRCProgramme["moyennePondereeCRCProgramme"] == "" ? 0 : $CRCProgramme["moyennePondereeCRCProgramme"])." and ".
	       "srt033=".($CRCProgramme["bonnification"] == "" ? 0 : $CRCProgramme["bonnification"])." and ".
	       "srt034=".($CRCProgramme["moyennePondereeCRCDAvantBonificationProgramme"] == "" ? 0 : $CRCProgramme["moyennePondereeCRCDAvantBonificationProgramme"])." and ".
	       "srt073=".($CRCProgramme["nombreCoursRetenusmoyennePondereeCRCProgramme"] == "" ? 0 : $CRCProgramme["nombreCoursRetenusmoyennePondereeCRCProgramme"])." and ".
	       "srt075=".($CRCProgramme["nombreUnitesRetenuesmoyennePondereeCRCProgramme"] == "" ? 0 : $CRCProgramme["nombreUnitesRetenuesmoyennePondereeCRCProgramme"])."";
	     
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/
}

function infoDPI()
{
	global $sigare, $parent, $codePermanentTransmis, $infoDPI;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_info_dpi(".
	       "une100,".
	       "prem_annee_trim,".
	       "dern_annee_trim,".
	       "uno010,".
	       "oec004,".
	       "oec005,".
	       "no_prog_sup,".
	       "type_formation".
	       ") VALUES (".
	       "'".$codePermanentTransmis["codePermanent"]."',". 
	       "'".$infoDPI["premAnneeTrimestre"]."',".
	       "'".$infoDPI["dernAnneeTrimestre"]."',".
	       "'".$infoDPI["codeOrganisme"]."',".
	       "'".$infoDPI["codeProgrammeCollegial"]."',".
	       (trim($infoDPI["anneeCivileVersionProgrammeCollegial"]) == "" ? 0 : $infoDPI["anneeCivileVersionProgrammeCollegial"]).",".
	       "'".$infoDPI["noProgrammeSup"]."',".
	       "'".$infoDPI["typeFormation"]."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_info_dpi where ".
	       "une100="."'".$codePermanentTransmis["codePermanent"]."' and ". 
	       "prem_annee_trim="."'".$infoDPI["premAnneeTrimestre"]."' and ".
	       "dern_annee_trim="."'".$infoDPI["dernAnneeTrimestre"]."' and ".
	       "uno010="."'".$infoDPI["codeOrganisme"]."' and ".
	       "oec004="."'".$infoDPI["codeProgrammeCollegial"]."' and ".
	       "oec005=".(trim($infoDPI["anneeCivileVersionProgrammeCollegial"]) == "" ? 0 : $infoDPI["anneeCivileVersionProgrammeCollegial"])." and ".
	       "no_prog_sup="."'".$infoDPI["noProgrammeSup"]."' and ".
	       "type_formation="."'".$infoDPI["typeFormation"]."'";
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/	
}

function sousProgramme()
{
	global $sigare, $parent, $codePermanentTransmis, $infoDPI, $sousProgramme;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_info_dpi_sous_prog(".
	       "une100,".
	       "oec004,".
	       "code_sous_prog".
	       ") VALUES (".
	       "'".$codePermanentTransmis["codePermanent"]."',". 
	       "'".$infoDPI["codeProgrammeCollegial"]."',".
	       "'".$sousProgramme["codeProgrammeCollegial"]."')";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_info_dpi_sous_prog where ".
	       "une100="."'".$codePermanentTransmis["codePermanent"]."' and ". 
	       "oec004="."'".$infoDPI["codeProgrammeCollegial"]."' and ".
	       "code_sous_prog="."'".$sousProgramme["codeProgrammeCollegial"]."'";
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/	
}

function infoCrcRetenue()
{
	global $sigare, $parent, $codePermanentTransmis, $infoCrcRetenue;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_info_crc_retenue(".
	       "une100,".
	       "nature_prog_retenu,".
	       "oec004,".
	       "no_prog_combine,".
	       "OEC005,".
	       "type_formation,".
	       "SRT072,".
	       "SRT033,".
	       "SRT034,".
	       "SRT073,".
	       "SRT075".
	       ") VALUES (".
	       "'".$codePermanentTransmis["codePermanent"]."',". 
	       "'".$infoCrcRetenue["natureProgrammeRetenu"]."',".
	       "'".$infoCrcRetenue["codeProgrammeCollegial"]."',".
	       "'".$infoCrcRetenue["noProgrammeCombine"]."',".
	       ($infoCrcRetenue["anneeVersionProgrammeCombine"] == "" ? 0 : $infoCrcRetenue["anneeVersionProgrammeCombine"]).",".
	       "'".$infoCrcRetenue["typeFormation"]."',".
	       ($infoCrcRetenue["moyennePondereeCRCProgramme"] == "" ? 0 : $infoCrcRetenue["moyennePondereeCRCProgramme"]).",".
	       ($infoCrcRetenue["bonnification"] == "" ? 0 : $infoCrcRetenue["bonnification"]).",".
	       ($infoCrcRetenue["moyennePondereeCRCDAvantBonificationProgramme"] == "" ? 0 : $infoCrcRetenue["moyennePondereeCRCDAvantBonificationProgramme"]).",".
	       ($infoCrcRetenue["nombreCoursRetenusmoyennePondereeCRCProgramme"] == "" ? 0 : $infoCrcRetenue["nombreCoursRetenusmoyennePondereeCRCProgramme"]).",".
	       ($infoCrcRetenue["nombreUnitesRetenuesmoyennePondereeCRCProgramme"] == "" ? 0 : $infoCrcRetenue["nombreUnitesRetenuesmoyennePondereeCRCProgramme"]).")";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_info_crc_retenue where ".
	       "une100="."'".$codePermanentTransmis["codePermanent"]."' and ". 
	       "nature_prog_retenu="."'".$infoCrcRetenue["natureProgrammeRetenu"]."' and ".
	       "oec004="."'".$infoCrcRetenue["codeProgrammeCollegial"]."' and ".
	       "no_prog_combine="."'".$infoCrcRetenue["noProgrammeCombine"]."' and ".
	       "oec005=".(trim($infoCrcRetenue["anneeVersionProgrammeCombine"]) == "" ? 0 : $infoCrcRetenue["anneeVersionProgrammeCombine"])." and ".
	       "type_formation="."'".$infoCrcRetenue["typeFormation"]."' and ".
	       "srt072=".($infoCrcRetenue["moyennePondereeCRCProgramme"] == "" ? 0 : $infoCrcRetenue["moyennePondereeCRCProgramme"])." and ".
	       "srt033=".($infoCrcRetenue["bonnification"] == "" ? 0 : $infoCrcRetenue["bonnification"])." and ".
	       "srt034=".($infoCrcRetenue["moyennePondereeCRCDAvantBonificationProgramme"] == "" ? 0 : $infoCrcRetenue["moyennePondereeCRCDAvantBonificationProgramme"])." and ".
	       "srt073=".($infoCrcRetenue["nombreCoursRetenusmoyennePondereeCRCProgramme"] == "" ? 0 : $infoCrcRetenue["nombreCoursRetenusmoyennePondereeCRCProgramme"])." and ".
	       "srt075=".($infoCrcRetenue["nombreUnitesRetenuesmoyennePondereeCRCProgramme"] == "" ? 0 : $infoCrcRetenue["nombreUnitesRetenuesmoyennePondereeCRCProgramme"])."";
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/	
}

function programmeSpecialite()
{
	global $sigare, $parent, $codePermanentTransmis, $infoCrcRetenue, $programmeSpecialite;
	array_pop($parent);
	
	$sql = "INSERT INTO socrate_info_crc_retenue_prog(".
	       "une100,".
	       "oec004,".
	       "code_prog_collegial,".
	       "oec005".
	       ") VALUES (".
	       "'".$codePermanentTransmis["codePermanent"]."',". 
	       "'".$infoCrcRetenue["codeProgrammeCollegial"]."',".
	       "'".$programmeSpecialite["codeProgrammeCollegial"]."',".
	       ($programmeSpecialite["anneeCivileVersionProgrammeCollegial"] == "" ? 0 : $programmeSpecialite["anneeCivileVersionProgrammeCollegial"]).")";
	       
	echo "<br><font color='darkred'>" . $sql . "</font><br>\n";
	$sigare->executeSql($sql);
	
	/***************************verif de l'insertion****************************/
	$sql = "select * from socrate_info_crc_retenue_prog where ".
	       "une100="."'".$codePermanentTransmis["codePermanent"]."' and ". 
	       "oec004="."'".$infoCrcRetenue["codeProgrammeCollegial"]."' and ".
	       "code_prog_collegial="."'".$programmeSpecialite["codeProgrammeCollegial"]."' and ".
	       "oec005=".($programmeSpecialite["anneeCivileVersionProgrammeCollegial"] == "" ? 0 : $programmeSpecialite["anneeCivileVersionProgrammeCollegial"])."";
	
	$sigare->executeSql($sql);
	if(!$sigare->recordSuivant())
		echo "<font color='red'>ECHEC DE L'INSERTION</font><br>";
	/***************************verif de l'insertion****************************/	
}

?>