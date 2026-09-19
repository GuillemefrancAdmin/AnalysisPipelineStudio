<?
/***********************************************************************************************************************

	fichier qui parse les données et les ajoute dans la BD (parse_socrate.php)
	
	Création: 	04 juil 2007 - Nicolas Proulx

	Modification:   25 juil 2007 NP - ajout de "s" à renseignements
	                                  vérifier si les données existe et suppression des anciennes données
	                
	                20 fevr 2008 ST - ajout des array "coursCRC", "programmeRelie" et "CRCProgramme"
	                
	                01 fevr 2012 DD - Ajout d'un array "objectifRelie"

************************************************************************************************************************/

/************************************************************************************************************************
	Parametres Initiaux
************************************************************************************************************************/

echo "<font color='green'>Fichier Parser - " . $filename . "</font><br><br>\n";

//réinitialiser les variables du parser
unset($xml_parser);
unset($sommaireNombreDossier);
unset($eleve);   								//Modifier par ddesbiens    //unset($renseignementsGeneraux);
unset($citoyennete);
unset($dossierIdentification);
unset($inscriptionProgramme);
unset($inscriptionCours);
unset($resultatCours);
unset($coursNonSuivis);
unset($coursSubstitut);
unset($objectifStandard);
unset($stage);
unset($epreuveSynthese);
unset($epreuveMinisterielle);
unset($sanction);
unset($conditionManquante);
unset($codePermanentTransmis);
unset($infoTraitement);
unset($statistiqueDiscipline);
unset($coursCRC);
unset($programmeRelie);
unset($objectifRelie); //Ajouté par ddesbie
unset($CRCProgramme);
unset($infoDPI);
unset($sousProgramme);
unset($infoCrcRetenue);
unset($programmeSpecialite);

//initialiser les variables
$sommaireNombreDossier = array();
$eleve = array();  //Modifier par ddesbie	//$renseignementsGeneraux = array();
$citoyennete = array();
$dossierIdentification = array();
$inscriptionProgramme = array();
$inscriptionCours = array();
$resultatCours = array();
$coursNonSuivis = array();
$coursSubstitut = array();
$objectifStandard = array();
$stage = array();
$epreuveSynthese = array();
$epreuveMinisterielle = array();
$sanction = array();
$conditionManquante = array();
$codePermanentTransmis = array();
$infoTraitement = array();
$statistiqueDiscipline = array();
$coursCRC = array();
$programmeRelie = array();
$objectifRelie = array(); //Ajouté par ddesbie
$CRCProgramme = array();
$infoDPI  = array();
$sousProgramme = array();
$infoCrcRetenue = array();
$programmeSpecialite = array();

$parent = array();
$balise = "";

//Déclaration du parser de XML
$xml_parser = xml_parser_create();
xml_parser_set_option($xml_parser,XML_OPTION_TARGET_ENCODING,"ISO-8859-1");
xml_parser_set_option($xml_parser,XML_OPTION_CASE_FOLDING,0);
xml_parser_set_option($xml_parser,XML_OPTION_SKIP_WHITE,1);

xml_set_element_handler($xml_parser, "ouverture", "fermeture");
xml_set_character_data_handler($xml_parser, "texte");
xml_set_default_handler($xml_parser,"defaut");

/************************************************************************************************************************
	Script
************************************************************************************************************************/

$fp = fopen($filename, "r") or die("Fichier introuvable. L'analyse a ete suspendue");

//parsing
while ($fdata = fread($fp, 2048))
{
	xml_parse($xml_parser, $fdata, feof($fp)) 
		or die(
		sprintf("Erreur XML : %s à la ligne %d\n",
		xml_error_string(xml_get_error_code($xml_parser)),
		xml_get_current_line_number($xml_parser))
		);
}
fclose($fp);

?>