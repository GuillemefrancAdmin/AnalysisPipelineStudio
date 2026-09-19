<?

/************************************************************************************
	Paramètres initiaux
*************************************************************************************/

// Header à ajouter en début de page
ob_start();

// Inclure le fichier de configuration
include("config/config.php");

//Sélection des bases de données
$besoinAxpchcMysql=false;
$besoinSigare = 1;

//titre et lien de la page
$titrePage="Script";

//Page imprimable
$pageAImprimer=false;

// Inclure le header
include($header);

//inclure les fichiers importants apres le header
if($_REQUEST["type"] == "auto")
	include ($ouvre_base);	
else
	include ($debut_page);

//inclure le menu
include($c_menu);

/*********************************************************************
			Affichage de la page
**********************************************************************/

//Préparé le tableau d'enregistrements pour le liste box
$fichier_in = fopen("diplomes_import.txt","r");

$x = 0;

while(!feof($fichier_in)) 
{	
	$buffer = fgets($fichier_in, 4096);
	
	if ($buffer != "")$tabl[$x] = $buffer;
    	
    	$x++;        
}
	       
fclose($fichier_in);

//Fichier contenant les diplômes à envoyer (Canada)
$fichier_out = fopen("diplomes.csv", "w");

//Fichier contenant les diplômes à ne pas envoyer (Hors-Canada)
$fichier_out_2 = fopen("diplomes_hors_canada.csv", "w");

//Fichier contenant les diplômes en erreur
$fichier_out_3 = fopen("diplomes_erreur.csv", "w");

$y = 1;
for($x = 0; $x < count($tabl); $x++)
{
        if (strlen($x+1) == 1)
                $numero = "00" . ($x+1);
        elseif (strlen($x+1) == 2)
                $numero = "0" . ($x+1);
        else
                $numero = ($x+1);    
                
	$cdperm = trim($tabl[$x]);
	
	$sql = "select prenom_etud, nom_etud, adr_etud_1, adr_etud_2, adr_etud_3, code_pos_etud from etudiant where cdperm='".$cdperm."'";
	$sigare->executeSql($sql);
	
	while($sigare->recordSuivant())
	{
		$prenom_etud = trim($sigare->Record["prenom_etud"]);
		$nom_etud = trim($sigare->Record["nom_etud"]);
		$adr_etud_1 = trim($sigare->Record["adr_etud_1"]);
		$adr_etud_2 = trim($sigare->Record["adr_etud_2"]);
		$adr_etud_3 = strtoupper(trim($sigare->Record["adr_etud_3"]));
		$code_pos_etud = trim($sigare->Record["code_pos_etud"]);
        }

        //Formatage des variables avant écriture dans le fichier
        $nb_espaces = 20 - strlen($prenom_etud);
        for ($i=0;$i<$nb_espaces;$i++)
	        $prenom_etud .= " ";
	$nb_espaces = 20 - strlen($nom_etud);       
	for ($i=0;$i<$nb_espaces;$i++)
	        $nom_etud .= " ";
	$nb_espaces = 30 - strlen($adr_etud_1);       
	for ($i=0;$i<$nb_espaces;$i++)
	        $adr_etud_1 .= " ";
	$nb_espaces = 30 - strlen($adr_etud_2);       
	for ($i=0;$i<$nb_espaces;$i++)
	        $adr_etud_2 .= " ";
	$nb_espaces = 6 - strlen($code_pos_etud);       
	for ($i=0;$i<$nb_espaces;$i++)
	        $code_pos_etud .= " ";
	        
	$etud_inter = false;
	$etud_error = false;
	// Vérifie si le code postal est valide
	if (eregi('[ABCEGHJKLMNPRSTVXY][0-9][A-Z][0-9][A-Z][0-9]', $code_pos_etud)) 
		$etud_error = false;
 	else 
		$etud_error = true;
	
/*	for ($i=0;$i<6;$i++)
	{
		if($i % 2 == 0)
		{
			if(ord($code_pos_etud[$i]) < 65 || ord($code_pos_etud[$i]) > 90)
				$etud_error = true;		
		}
		else
		{
			if(ord($code_pos_etud[$i]) < 48 || ord($code_pos_etud[$i]) > 57)
				$etud_error = true;		
		}
	}*/
	
	
	
        switch ($adr_etud_3)
        {
                case 'ALBERTA':
                        $adr_etud_3 = "AB";
                break;
                case 'COLOMBIE-BRITANNIQUE':
                        $adr_etud_3 = "BC";
                break;
                case 'ÎLE-DU-PRINCE-ÉDOUARD':
                        $adr_etud_3 = "PE";
                break;
                case 'MANITOBA':
                        $adr_etud_3 = "MB";
                break;
                case 'NOUVEAU-BRUNSWICK':
                        $adr_etud_3 = "NB";
                break;
                case 'NOUVELLE-ÉCOSSE':
                        $adr_etud_3 = "NS";
                break;
                case 'NUNAVUT':
                        $adr_etud_3 = "NU";
                break;
                case 'ONTARIO':
                        $adr_etud_3 = "ON";
                break;
                case 'QUéBEC':
                        $adr_etud_3 = "QC";
                break;
                case 'SASKATCHEWAN':
                        $adr_etud_3 = "SK";
                break;
                case 'TERRE-NEUVE':
                        $adr_etud_3 = "NL";
                break;
                case 'TERRITOIRES DU NORD-OUEST':
                        $adr_etud_3 = "NT";
                break;
                case 'YUKON':
                        $adr_etud_3 = "YT";
                break;
                default :
                      	$adr_etud_3 = $adr_etud_3;
                        $etud_inter = true;
                break;
        }
	
	if ($etud_inter == false)
	{
		if ($etud_error == false)
		{
			fputs($fichier_out, "\"1\",\"");
                	fputs($fichier_out, $numero."-");
                	fputs($fichier_out, $cdperm."\",\"\",\"");
                	fputs($fichier_out, $prenom_etud."\",\"");
                	fputs($fichier_out, $nom_etud."\",\"\",\"\",\"\",\"");
                	fputs($fichier_out, $adr_etud_1."\",\"\",\"");
                	fputs($fichier_out, $adr_etud_2."\",\"");
                	fputs($fichier_out, $adr_etud_3."\",\"");
                	fputs($fichier_out, $code_pos_etud."\",\"");
                	fputs($fichier_out, "CA\",\"\",\"\",\"\"");
                	fputs($fichier_out, "\n");
		}
		else
		{
			fputs($fichier_out_3, "\"1\",\"");
                	fputs($fichier_out_3, $numero."-");
                	fputs($fichier_out_3, $cdperm."\",\"\",\"");
                	fputs($fichier_out_3, $prenom_etud."\",\"");
                	fputs($fichier_out_3, $nom_etud."\",\"\",\"\",\"\",\"");
                	fputs($fichier_out_3, $adr_etud_1."\",\"\",\"");
                	fputs($fichier_out_3, $adr_etud_2."\",\"");
                	fputs($fichier_out_3, $adr_etud_3."\",\"");
                	fputs($fichier_out_3, $code_pos_etud."\",\"");
                	fputs($fichier_out_3, "CA\",\"\",\"\",\"\"");
                	fputs($fichier_out_3, "\n");
		}
                
        }
        else
        {
                fputs($fichier_out_2, "\"1\",\"");
                fputs($fichier_out_2, $numero."-");
                fputs($fichier_out_2, $cdperm."\",\"\",\"");
                fputs($fichier_out_2, $prenom_etud."\",\"");
                fputs($fichier_out_2, $nom_etud."\",\"\",\"\",\"\",\"");
                fputs($fichier_out_2, $adr_etud_1."\",\"\",\"");
                fputs($fichier_out_2, $adr_etud_2."\",\"");
                fputs($fichier_out_2, $adr_etud_3."\",\"");
                fputs($fichier_out_2, $code_pos_etud."\",\"");
                fputs($fichier_out_2, "\",\"\",\"\",\"\"");
                fputs($fichier_out_2, "\n");
        }
}

fclose($fichier_out);	
fclose($fichier_out_2);
fclose($fichier_out_3);	
	
/************************************************************************************
	Fin de la page
*************************************************************************************/

//fermer les bases de données
include ($ferme_base);

// Pied de page
include ($footer);

//inclure les fichiers importants apres le footer
include($fin_page);

// Impression de l'output
ob_end_flush();


?>