<?

// Création de répertoire
function creer_repertoire($repertoire)
{
     If($repertoire != "")
     {
          If (!file_exists($repertoire))
                mkdir($repertoire, 0777);
     }
}


// Met les caractères accentués en MAJUSCULE
function upper_accents($string)
{
     $accents_min = array("ä","à","â","ë","é","è","ê","ï","ì","î","ö","ò","ô","ü","ù","û","ç");
                           
     $accents_maj = array("Ä","À","Â","Ë","É","È","Ê","Ï","Ì","Î","Ö","Ò","Ô","Ü","Ù","Û","Ç");

     Return str_replace($accents_min,$accents_maj,$string);
}

// Recupérer les données sur les factures dans la BD
function recup_data_facture()
{
     global $sigare;

     $facture = array();
     include "sqlfactures.php";
     $nb=0;
     /* Données de la table FACTURE */
     $sql = "SELECT DISTINCT f.cdperm, e.nom_etud, e.prenom_etud, e.code_pos_etud, e.adr_etud_0, e.adr_etud_1, e.adr_etud_2, e.adr_etud_3,
                    f.no_session, f.date_facture, f.code_prog1, f.code_prog2,
                    prog1.nom_prog as nom_prog1, prog2.nom_prog as nom_prog2, f.regime_global, f.charge_fin, mail.adresse_cour
             FROM (SELECT code_prog,nom_prog 
                     FROM programme p 
                    WHERE no_version_prog = (SELECT MAX(no_version_prog) FROM programme p1 WHERE p1.code_prog = p.code_prog)
                   ) as prog1 (code_prog,nom_prog) 
            LEFT JOIN facture f 
                   ON (f.code_prog1 = prog1.code_prog)
            LEFT JOIN (SELECT code_prog,nom_prog 
                         FROM programme p2 
                        WHERE no_version_prog = (SELECT MAX(no_version_prog) FROM programme p3 WHERE p3.code_prog = p2.code_prog)
                       ) as prog2 (code_prog,nom_prog) 
                   ON (f.code_prog2 = prog2.code_prog)
            LEFT JOIN etudiant e
                   ON (f.cdperm = e.cdperm)
            LEFT JOIN adresses_cour_etud mail
                   ON (f.cdperm = mail.cdperm)
            WHERE f.date_pdf = ''
            ORDER BY f.cdperm";
     $sigare->executeSql($sql);
     While ($sigare->recordSuivant())
     {
          $annee = '';
          $mois  = '';
          $jour  = '';
          
          $cdperm = $sigare->Record["cdperm"];
          
          //Table facture
          $facture[$nb][cdperm]           = $sigare->Record["cdperm"];
          $facture[$nb][nom]              = Trim($sigare->Record["nom_etud"]);
          $facture[$nb][prenom]           = Trim($sigare->Record["prenom_etud"]);
          $facture[$nb][adresse_0]        = Trim($sigare->Record["adr_etud_0"]);
          $facture[$nb][adresse_1]        = Trim($sigare->Record["adr_etud_1"]);
          $facture[$nb][adresse_2]        = Trim($sigare->Record["adr_etud_2"]);
          $facture[$nb][adresse_3]        = Trim($sigare->Record["adr_etud_3"]);
          // Le preg_replace s'assure que c'est un code postal en format canayien et si c'est le cas, on y ajoute un espace entre les 3 premiers caractères et les 3 derniers.
          $facture[$nb][code_postal]      = preg_replace('/^([A-Z]{1}[0-9]{1}[A-Z]{1})([0-9]{1}[A-Z]{1}[0-9]{1})$/i', '\\1 \\2', Trim($sigare->Record["code_pos_etud"]));
          $facture[$nb][session]          = $sigare->Record["no_session"];
          $facture[$nb][email]            = $sigare->Record["adresse_cour"];
          // Va diviser une date en format aaaa-mm-jj dans les 3 variables respectives
          list($annee, $mois, $jour) =  explode('-', SubStr($sigare->Record["date_facture"],0,10));
          $annee = SubStr($annee,2); // Ne pas prendre le siecle
          // La date_facture_VAX est dans le format mmjjaa, pour INGRES
          $facture[$nb][date_facture_VAX] = $mois.$jour.$annee;
          $facture[$nb][date_facture]     = SubStr($sigare->Record["date_facture"],0,10);
          $facture[$nb][date_fac_abr]     = Str_Replace('-','',SubStr($sigare->Record["date_facture"],0,10));
          $facture[$nb][prog1]            = StrToUpper($sigare->Record["code_prog1"]);
          $facture[$nb][nom_prog1]        = Trim(StrToUpper(upper_accents($sigare->Record["nom_prog1"])));
          $facture[$nb][prog2]            = StrToUpper($sigare->Record["code_prog2"]);
          $facture[$nb][nom_prog2]        = Trim(StrToUpper(upper_accents($sigare->Record["nom_prog2"])));
          $facture[$nb][regime]           = $sigare->Record["regime_global"];
          $facture[$nb][charge_tot]       = $sigare->Record["charge_fin"];
          $nb++;
     } //While

     For ($x=0; $x < count($facture); $x++)
     {
          $nb = 0;
          $sigle = array();
          /* Données de la table FACTURE_DETAIL_COURS */    
          $sql = "SELECT crs.cdperm, crs.no_session, crs.date_facture, crs.sigle_cours, crs.grp_cours, crs.sta_ins,
                         crs.date_ins, crs.remarque, crs.code_prog, cours.tit_long_crs, cours.nb_credits
                    FROM facture_detail_cours crs, cours_universel cours
                   WHERE crs.sigle_cours = cours.sigle_cours
                     AND crs.cdperm = '".$facture[$x][cdperm]."'
                     AND crs.date_facture = '".$facture[$x][date_facture_VAX]."'
                     AND crs.no_session = '".$facture[$x][session]."'
                     AND crs.code_instit = cours.code_instit
                    ORDER BY crs.date_ins, crs.sigle_cours";
          $sigare->executeSql($sql);
          While ($sigare->recordSuivant())
          {
               $annee = '';
               $mois  = '';
               $jour  = '';
               
               $sigle[$nb][sigle]       = $sigare->Record["sigle_cours"];
               $sigle[$nb][groupe]      = $sigare->Record["grp_cours"];
               $sigle[$nb][date_ins]    = SubStr($sigare->Record["date_ins"],0,10);
               $sigle[$nb][sta_ins]     = Trim($sigare->Record["sta_ins"]);
               $sigle[$nb][remarque]    = Trim($sigare->Record["remarque"]);
               $sigle[$nb][programme]   = $sigare->Record["code_prog"];
               $sigle[$nb][titre_cours] = Trim($sigare->Record["tit_long_crs"]);
               $sigle[$nb][nb_credits]  = Trim($sigare->Record["nb_credits"]);
               $nb++;
           } //While
           
           $nb = 0;
           $charge = array();
           
           /* Données de la table FACTURE_DETAIL_CHARGE */
           $sql = "SELECT charge.cdperm, charge.no_session, charge.date_facture, charge.code_frais_fin, charge.mont_frais_fin,
                          frais.desc_frais_fin
                     FROM facture_detail_charge charge, frais_financiers frais
                    WHERE charge.cdperm = '".$facture[$x][cdperm]."'
                      AND charge.date_facture = '".$facture[$x][date_facture_VAX]."'
                      AND charge.no_session = '".$facture[$x][session]."'
                      AND charge.code_frais_fin = frais.code_frais_fin
                 ORDER BY charge.code_frais_fin";
          $sigare->executeSql($sql);
          While ($sigare->recordSuivant())
          {
               $charge[$nb][code_trans]  = $sigare->Record["code_frais_fin"];
               $charge[$nb][ses_charge]  = $sigare->Record["no_session"];
               $charge[$nb][desc_charge] = Trim($sigare->Record["desc_frais_fin"]);
               $charge[$nb][mont_charge] = $sigare->Record["mont_frais_fin"];
               $nb++;
          }
          
          /* Ajouter le détail de la description MAGE (code_frais_fin = 3) */
          For ($j=0; $j < count($charge); $j++)
          {
               If ($charge[$j][code_trans] == '3')
               {
                    $sql = "SELECT desc_detail_frais
                              FROM a_tarif_fin
                             WHERE no_session = '".$charge[$j][ses_charge]."'
                               AND code_frais_fin = '".$charge[$j][code_trans]."'
                               AND tarif_fin = '".$charge[$j][mont_charge]."'";
                    $sigare->executeSql($sql);
                    If ($sigare->recordSuivant())
                    {
                         $desc_detail = '';
                         $desc_detail  = $sigare->Record["desc_detail_frais"];
                         //On ne veux pas le texte qui suit la paranthèse fermante! 
                         $pos = strpos($desc_detail, ')');
                         $desc_detail = SubStr($desc_detail,0,$pos+1);
                         $charge[$j][desc_charge] .= $desc_detail;
                    }
               }
          } //For
                    
          // Indice MAX du tableau
          $nb = count($charge);
          // On l'augmente tout suite de un pour pas écraser la dernière valeur du tableau $charge
          $nb++;
     
          /* Données de la table FACTURE_DETAIL_TRANS (pénalité) */
          $sql = "SELECT trans.code_trans_fin, trans.date_trans_fin, trans.mont_trans_fin, trn.signe_trans_fin, trn.desc_trans_fin
                    FROM facture_detail_trans trans, transaction_financiere trn
                   WHERE trans.cdperm = '".$facture[$x][cdperm]."'
                     AND trans.date_facture = '".$facture[$x][date_facture_VAX]."'
                     AND trans.no_session = '".$facture[$x][session]."'
                     AND trans.code_trans_fin = trn.code_trans_fin
                    ORDER BY trans.date_facture";
          $sigare->executeSql($sql);
          While ($sigare->recordSuivant())
          {
               // NOTE : Vue qu'on va afficher les pénalités à la suite des charges sur la facture, j'ai intègre à la suite dans le tableau $charge                                          
               $charge[$nb][code_trans]          = $sigare->Record["code_trans_fin"];
               $charge[$nb][ses_charge]          = '';
               $charge[$nb][desc_charge]         = Trim($sigare->Record["desc_trans_fin"]);
               $charge[$nb][mont_charge]         = $sigare->Record["mont_trans_fin"];
               $signe_trans                      = $sigare->Record["signe_trans_fin"];
               
               /* Multiplier le montant de la charge par son signe + ou - */ 
			$charge[$nb][mont_charge] = number_format($charge[$nb][mont_charge] * $signe_trans,2,'.','');
			
			
               // Augmenter ou diminuer la charge du montant de la pénalité selon le signe_tran
               $facture[$x][charge_tot]  = number_format($facture[$x][charge_tot] + $charge[$nb][mont_charge],2,'.','');
               $nb++;
          }

          //On ajoute le tableau $sigle, $charge et $penalite dans le tableau principal : $facture
           $facture[$x][sigle_crs] = $sigle;
           $facture[$x][charge]    = $charge;
     } //For
               
    // print_r($facture); //pour test
     return $facture;
} //function recup_data_facture


// Creation du fichier XML
function creer_xml_facture($facture)
{
     global $xw, $sigare, $path_file, $noFile, $date_jour;
     
     //Sert à créer le répertoire de data
	creer_repertoire($path_file);
    $date_jour = date("dmY_Hi");
    $noFile = 0;
     
     function balise_xml($etape)
     {
     	global $xw, $args, $path_file, $noFile, $date_jour;
     	
     	if ($etape == 'debut')
     	{
	     	 // Nouvelle Instance de la classe XMLWriter
		     $xw = new xmlWriter();
		     
		     // Nouveau XMLWriter en mémoire
		     $xw->openMemory();
		     
		     // Indentation
		     $xw->setIndent(true);
		     $xw->setIndentString('   ');
		     
		     //Créer le document XML
		     $xw->startDocument('1.0'); //Sera renommé plus bas, évite un bug de la class xmlwriter
		     $xw->startElement('Facture'); // <Facture>
		}
		elseif ($etape == 'fin')
		{
			$xw->endElement(); //Facture
		     $xw->endDocument();
		     
		     $xml = '';
		     $xml_file = '';
		     
		     $seq_data = "_File". ($noFile++);
			$xml_nom_file = "factures_".$date_jour.$seq_data.".xml";
			$xml_file = $path_file.$xml_nom_file;
			
			//Créer le fichier
		     $xml = $xw->flush();
		     $xml = preg_replace('/<\?xml version="1\.0"\?>/i', '<?xml version="1.0" encoding="ISO-8859-1"?>',$xml); //corriger le bug iso-8859-1 de la class xmlwriter
		     file_put_contents($xml_file,$xml);
     		
			//generation_pdf($xml_file);
		}
     }
     	
	balise_xml('debut');
	
	$ct_data = 0;
     ForEach ($facture as $une_facture)
     {
     	// À chaque 3000 étudiants, ont créer un nouveau fichier
     	if(($ct_data % 3000 == 0) && $ct_data != 0)
     	{
		     balise_xml('fin');
	          balise_xml('debut');
     	}
     	
          $date_affichage_1 = '';
          $date_affichage_2 = '';
		  $date_affichage_3 = '';
          // Pour aller chercher les dates de paiements selon le trimestre de l'étudiant
          $sql = "SELECT date_paie,date_paie2, date_lim_tot_du
                  FROM sessions
                  WHERE no_session = '".$une_facture[session]."'";
          $sigare->executeSql($sql); 
          If($sigare->recordSuivant())
          {
               $date_paiem_1ere  = SubStr($sigare->Record["date_paie"],0,10);
			   $date_paiem_2eme  = SubStr($sigare->Record["date_paie2"],0,10);
               $date_paiem_3eme  = SubStr($sigare->Record["date_lim_tot_du"],0,10);
          }
          
          // Formater les dates de paiement.
          $date_affichage_1 = date_format_texte($date_paiem_1ere);
          If ($date_paiem_1ere == $date_paiem_3eme){
               $date_affichage_2 = 'n/a';
			   $date_affichage_3 = 'n/a';
		  }
          Else{
               $date_affichage_2 = date_format_texte($date_paiem_2eme);
			   $date_affichage_3 = date_format_texte($date_paiem_3eme);
		  }
          
          //DETAIL FACTURE
          $xw->startElement('DetailFacture');
          
          // Partie InfosFacture
          $xw->startElement('InfosFacture');
               $xw->writeElement('CdPerm', $une_facture[cdperm]);
               $xw->writeElement('DatePaiementUn',  $date_affichage_1); //Il faut intégrer les dates de paiements dans mon tableau 
               $xw->writeElement('DatePaiementDeux',$date_affichage_2);
			   $xw->writeElement('DatePaiementTrois',$date_affichage_3);
               $xw->writeElement('Trimestre', nomTrimestre($une_facture[session]));
               $xw->writeElement('NoSession', $une_facture[session]);
               
               //Aller chercher le nom du regime d'étude
               $LeRegime = regime_etude($une_facture[regime]);
               
               $xw->writeElement('Regime', $LeRegime);
               $xw->writeElement('DateFactureTxt', date_format_texte($une_facture[date_facture]));
               $xw->writeElement('DateFacture', $une_facture[date_facture]);
               $xw->writeElement('DateFactureNoTiret', $une_facture[date_fac_abr]);
          $xw->endElement(); //InfosFacture
          
          // Partie InfosSocio
          $xw->startElement('InfosSocio');
               $xw->writeElement('NomPrenom', $une_facture[nom].', '.$une_facture[prenom]);
               $xw->writeElement('Adresse0',  $une_facture[adresse_0]);
               $xw->writeElement('Adresse1',  $une_facture[adresse_1]);
               $xw->writeElement('Ville',     $une_facture[adresse_2].' ('.$une_facture[adresse_3].')');
               $xw->writeElement('CodePostal',$une_facture[code_postal]);
               $xw->writeElement('Email',     $une_facture[email]);
          $xw->endElement(); //InfosSocio
                    
          
          // Partie InfosProg
          $xw->startElement('InfosProg');
               $xw->writeElement('Programme1', $une_facture[nom_prog1].' ('.$une_facture[prog1].')');
               If (Trim($une_facture[prog2]) == '')
                    $xw->writeElement('Programme2','');
               Else
                    $xw->writeElement('Programme2', $une_facture[nom_prog2].' ('.$une_facture[prog2].')');
          $xw->endElement(); //InfosProg
     
          // Partie DetailChargeFin
          $xw->startElement('DetailChargeFin');
          
          If (Count($une_facture[charge]) > 0)
          {
               ForEach ($une_facture[charge] as $charge)
               {
                    // Partie TrnCharge
                    $xw->startElement('TrnCharge');
                         $xw->writeElement('LabelCharge',   $charge[desc_charge]);
                         $xw->writeElement('MontantCharge', $charge[mont_charge]);
                    $xw->endElement(); //TrnCharge
               } // Foreach -> charge
          }
          $xw->endElement(); //DetailChargeFin
          
          // Partie DetailCours
          $xw->startElement('DetailCours');
          If (Count($une_facture[sigle_crs]) > 0)
          {
               ForEach ($une_facture[sigle_crs] as $sigle_crs)
               {
                    // Partie SigleCours
                    $xw->startElement('SigleCours');
                         $xw->writeElement('DateCours', $sigle_crs[date_ins]);
                         $xw->writeElement('Cours', Trim($sigle_crs[sigle]));
                         $xw->writeElement('Groupe', $sigle_crs[groupe]);
                         $xw->writeElement('Programme', $sigle_crs[programme]);
                         $xw->writeElement('TitreCours', $sigle_crs[titre_cours]);
                         $xw->writeElement('RemarqueCours', $sigle_crs[remarque]);
                         $xw->writeElement('CreditCours',   $sigle_crs[nb_credits]);
                    $xw->endElement(); //SigleCours
               } // ForEach -> $sigle_crs
          }
          $xw->endElement(); //DetailCours

          $xw->startElement('Autres');
          $xw->writeElement('TotalCharge', $une_facture[charge_tot]." $");
          $xw->endElement(); //Autres        
          $xw->endElement(); //DetailFacture
          
          $ct_data++;
          
     } //ForEach -> $facture
     
     balise_xml('fin');
     
} //creer_xml_facture


// Retourne le libellé du régime selon le code de régime
function regime_etude($regime)
{
     switch($regime)
     {
          case '1' : $LeRegime = 'T.Complet'; Break;
          case '2' : $LeRegime = 'T.Partiel'; Break;
          case '3' : $LeRegime = 'Recherche'; Break;
          case '4' : $LeRegime = 'Annuler T.Complet'; Break;
          case '5' : $LeRegime = 'Annuler T.Partiel'; Break;
          case '6' : $LeRegime = 'Annuler Recherche'; Break;
     }
     Return $LeRegime;
}


// Mettre à jour la date_pdf
function update_date_pdf()
{    
     global $sigare;
     $date_pdf = date("m-d-Y H:i:s");
     $sql = "UPDATE facture
               SET date_pdf = '".$date_pdf."'
               WHERE date_pdf = ''";
     $sigare->executeSql($sql);
     Print("\n  - Mise à jour du champ 'date pdf' complétée");
}
