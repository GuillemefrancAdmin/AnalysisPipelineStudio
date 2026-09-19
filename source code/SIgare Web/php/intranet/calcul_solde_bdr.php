<?php

// Header à ajouter en début de page
ob_start();
// Inclure le fichier de configuration
include("config/config.php");

//Sélection des bases de données
$besoinSigare=1;

//inclure les fichiers importants avant le header
include($request_var); //récupération des variables de session


// Inclure le header
include($header);


//inclure les fichiers importants apres le header
include ($debut_page);
//inclure le menu
include($c_menu);

print "<form name='form1' id='idform1' action='calcul_solde_bdr.php' method='post'>Choissisez une session:";
afficher_combo_session();
print "<INPUT type='submit' value='Générer le rapport' name='btn_ok'></form>";

function afficher_combo_session ()
	{
		global $sigare;
		$sql="SELECT no_session 
					FROM sessions 
					where no_session > (select dern_ses_fermee from parametres_divers)";
		$sigare->executeSql($sql);
		print "<SELECT name='no_session' >";
		while($sigare->recordSuivant()) 
			{
				if ($_POST["no_session"]==$sigare->Record["no_session"])
					print "<option selected>" . $sigare->Record["no_session"] . "</option>";
				else
					print "<option>" . $sigare->Record["no_session"] . "</option>";
			}
		print "</SELECT>";
	}

if (isset($_POST["no_session"]))
	{
		//requete de depart
		$sql="select distinct e.cdperm, ef.desc_entente_fin, se.desc_sta_etud , ai.desc_acces_info,
					e.solde_age_1 + e.solde_age_2 + e.solde_age_3 + e.solde_age_4 as solde_age,
                    ace.adresse_cour as courriel_uqac, adr_elect_etud as courriel_perso,
                    TRIM(e.adr_etud_0) as ad0, TRIM(e.adr_etud_1) as ad1, TRIM(e.adr_etud_2) as ad2,  TRIM(e.adr_etud_3) AS ad3,e.code_pos_etud
                    FROM etudiant e 
                    INNER JOIN  bilan_sess_prog bsp ON e.cdperm=bsp.cdperm 
                    LEFT JOIN adresses_cour_etud ace ON  e.cdperm = ace.cdperm 
                    LEFT JOIN statut_etud se ON e.sta_etud=se.sta_etud
                    LEFT JOIN acces_information ai ON e.ind_acces_info=ai.ind_acces_info
                    LEFT JOIN a_entente_fin aef ON e.cdperm=aef.cdperm 
                    LEFT JOIN entente_fin ef ON aef.code_entente_fin=ef.code_entente_fin
                    WHERE bsp.no_session='" . $_POST["no_session"] . "'";
		$sigare->executeSql($sql);
		while ($sigare->recordSuivant())
			{
				$tab[$sigare->Record["cdperm"]]["cdperm"]=$sigare->Record["cdperm"];
				$tab[$sigare->Record["cdperm"]]["desc_entente_fin"]=$sigare->Record["desc_entente_fin"];
                $tab[$sigare->Record["cdperm"]]["desc_sta_etud"]=trim($sigare->Record["desc_sta_etud"]);
				$tab[$sigare->Record["cdperm"]]["desc_acces_info"]=trim($sigare->Record["desc_acces_info"]);
				$tab[$sigare->Record["cdperm"]]["courriel_perso"]=$sigare->Record["courriel_perso"];
				$tab[$sigare->Record["cdperm"]]["ad0"]=$sigare->Record["ad0"];
				$tab[$sigare->Record["cdperm"]]["ad1"]=$sigare->Record["ad1"];
				$tab[$sigare->Record["cdperm"]]["ad2"]=$sigare->Record["ad2"];
				$tab[$sigare->Record["cdperm"]]["ad3"]=$sigare->Record["ad3"];
				$tab[$sigare->Record["cdperm"]]["code_postal"]=$sigare->Record["code_pos_etud"];
                $tab[$sigare->Record["cdperm"]]["courriel_uqac"]=$sigare->Record["courriel_uqac"];
                $tab[$sigare->Record["cdperm"]]["solde_age"]=floatval($sigare->Record["solde_age"]);
				$tab[$sigare->Record["cdperm"]]["solde_ant"]=floatval($sigare->Record["solde_age"]);
				$tab[$sigare->Record["cdperm"]]["solde_ses_param"]=0;
				$tab[$sigare->Record["cdperm"]]["solde_ses_ouv"]=0;
				$tab[$sigare->Record["cdperm"]]["aj_charge_fin"]=0;
				$tab[$sigare->Record["cdperm"]]["aju_regu"]=0;
				$tab[$sigare->Record["cdperm"]]["charge_fin"]=0;
				$tab[$sigare->Record["cdperm"]]["encaisse"]=0;
				$tab[$sigare->Record["cdperm"]]["no_session"]=$_POST["no_session"];
			}

		$sql="SELECT  bsf.cdperm, 
									bsf.charge_fin + bsf.aj_charge_fin + bsf.aju_regu - bsf.encaisse AS solde_ses_param,
									bsf.aj_charge_fin,
									bsf.aju_regu,
									bsf.charge_fin,
									bsf.encaisse,
									bsf.no_session
					FROM bilan_sess_fin AS bsf 
					WHERE no_session = '" . $_POST["no_session"] . "'";
		$sigare->executeSql($sql);
		while ($sigare->recordSuivant())
			{
				if ((array_key_exists($sigare->Record["cdperm"], $tab)))
					 {
							$tab[$sigare->Record["cdperm"]]["solde_ses_param"]=floatval($sigare->Record["solde_ses_param"]);
							$tab[$sigare->Record["cdperm"]]["solde_ses_ouv"]=0;
							$tab[$sigare->Record["cdperm"]]["aj_charge_fin"]=floatval($sigare->Record["aj_charge_fin"]);
							$tab[$sigare->Record["cdperm"]]["aju_regu"]=floatval($sigare->Record["aju_regu"]);
							$tab[$sigare->Record["cdperm"]]["charge_fin"]=floatval($sigare->Record["charge_fin"]);
							$tab[$sigare->Record["cdperm"]]["encaisse"]=floatval($sigare->Record["encaisse"]);
						}
			}
		
		$sql="SELECT b.cdperm, sum(B.charge_fin) as charge_fin,
		                 sum(B.aj_charge_fin) as aj_charge_fin,
		                 sum(B.aju_regu) as aju_regu,
		                 sum(B.encaisse) as encaisse
		      FROM bilan_sess_fin b, parametres_divers p
		      WHERE b.no_session > p.dern_ses_fermee
		            and b.no_session < '" . $_POST["no_session"] . "'
		      GROUP BY b.cdperm";
		$sigare->executeSql($sql);
		while ($sigare->recordSuivant())
			{
				if ((array_key_exists($sigare->Record["cdperm"], $tab)))
					 {
						$tab[trim($sigare->Record["cdperm"])]["solde_ses_ouv"]=round(floatval($sigare->Record["charge_fin"]) + floatval($sigare->Record["aj_charge_fin"]) + floatval($sigare->Record["aju_regu"]) - floatval($sigare->Record["encaisse"]),2);
					}
			}      
		            
		if (isset($tab))
			{	
				require_once "./php_writeexcel/class.writeexcel_workbook.inc.php";
				require_once "./php_writeexcel/class.writeexcel_worksheet.inc.php";
				srand((double)microtime()*1000000); 
				$maintenant=substr(uniqid(rand()),-16); 
				/*	On identifie le fichier excel avec le code d'usager */
				$nomFich="./Fichiers/".$matricule."_".$maintenant.".xls";
				$workbook =& new writeexcel_workbook($nomFich);
				$myxls1 =& $workbook->addworksheet('Format 1 ');
				$myxls1->write(1, 0, 'Code permanent');
                $myxls1->write(1, 1, 'Entente Fin');
				$myxls1->write(1, 2, 'Statut Etudiant');
				$myxls1->write(1, 3, 'Desc Acces Info');
                $myxls1->write(1, 4, 'No Session');
				$myxls1->write(1, 5, 'Solde ant');
				$myxls1->write(1, 6, 'charge_fin');
				$myxls1->write(1, 7, 'Solde_ses_param');
				$myxls1->write(1, 8, 'Solde_total');
				$myxls1->write(1, 9, 'aj_charge_fin');
				$myxls1->write(1, 10, 'Aju_regu');
				$myxls1->write(1, 11, 'Encaisse');
				$myxls1->write(1, 12, 'Courriel UQAC');
				$myxls1->write(1, 13, 'Courriel Perso');
				$myxls1->write(1, 14, 'Adresse 0');
				$myxls1->write(1, 15, 'Adresse 1');
				$myxls1->write(1, 16, 'Adresse 2');
				$myxls1->write(1, 17, 'Adresse 3');
				$myxls1->write(1, 18, 'Code Postal');
				
				print "<br/><a href='". $nomFich ."' target='_blank'>Fichier EXCEL</a>";
				/*print "<br/><br/><TABLE border='1'><TR><TH >Code permanent</TH><TH>Solde age</TH><TH>Solde Ant</TH><TH>Solde_ses_param</TH>
													<TH>Solde_ses_ouv</TH><TH>Solde_total</TH><TH>No Session</TH><TH>aj_charge_fin</TH>
													<TH>Aju_regu</TH><TH>charge_fin</TH><TH>Encaisse</TH></TR>";*/
                print "<br/><br/>
                    <TABLE border='1'><TR>
                        <TH >Code permanent</TH>
                        <TH >Entente fin.</TH>
                        <TH >Statut Étudiant</TH>
                        <TH >Desc Acces Info</TH>
                        <TH>No Session</TH>
                        <TH>Solde Ant</TH>
                        <TH>charge_fin</TH>
                        <TH>Solde_ses_param</TH>
                        <TH>Solde_total</TH>
                        <TH>aj_charge_fin</TH>
                        <TH>Aju_regu</TH>
                        <TH>Encaisse</TH>
                        <TH>Courriel UQAC</TH>
                        <TH>Courriel Perso</TH>
                        <TH>Adresse 0</TH>
                        <TH>Adresse 1</TH>
                        <TH>Adresse 2</TH>
                        <TH>Adresse 3</TH>
                        <TH>Code postal</TH>
                        </TR>";
				$cpt=2;
				foreach ($tab as &$value) 
				 {
				  $tab[$value["cdperm"]]["solde_ant"]= round($value["solde_ant"] + $value["solde_ses_ouv"],2);
				 	$tab[$value["cdperm"]]["solde_total"]=round($value["solde_ant"] + $value["solde_ses_param"],2);
				 /*print "<TR><TD>" . $value["cdperm"] . 
				 				"</TD><TD>" . $value["solde_age"] . "</TD><TD>" . $value["solde_ant"] .
				 				"</TD><TD>" . $value["solde_ses_param"] . "</TD><TD>" . $value["solde_ses_ouv"] .
				 				"</TD><TD>" . $value["solde_total"] . "</TD><TD>" . $value["no_session"] .
				 				"</TD><TD>" . $value["aj_charge_fin"] . "</TD><TD>" . $value["aju_regu"] .
				 				"</TD><TD>" . $value["charge_fin"] . "</TD><TD>" . $value["encaisse"] . "</TD></TR>"; */
                    print "<TR><TD>" . $value["cdperm"] . "</TD><TD>" . $value["desc_entente_fin"] . "</TD>" . 
				 				"</TD><TD>" . $value["desc_sta_etud"] . "</TD><TD>" . $value["desc_acces_info"] .                            
				 				"</TD><TD>" . $value["no_session"] . "</TD><TD>" . $value["solde_ant"] .
				 				"</TD><TD>" . $value["charge_fin"] . "</TD><TD>" . $value["solde_ses_param"] .
				 				"</TD><TD>" . $value["solde_total"] . "</TD><TD>" . $value["aj_charge_fin"] .
				 				"</TD><TD>" . $value["aju_regu"] . "</TD><TD>" . $value["encaisse"] .
				 				"</TD><TD>" . $value["courriel_uqac"] . "</TD><TD>" . $value["courriel_perso"] . "</TD>" . 
                                "<TD>" . $value["ad0"] . "</TD><TD>" . $value["ad1"] . "</TD>" .
                                "<TD>" . $value["ad2"] . "</TD><TD>" . $value["ad3"] . "</TD>"
                            . "<TD>" . $value["code_postal"] . "</TD></TR>";

					$myxls1->write($cpt, 0, $value["cdperm"]);
					$myxls1->write($cpt, 1, $value["desc_entente_fin"]);
                    $myxls1->write($cpt, 2, $value["desc_sta_etud"]);
					$myxls1->write($cpt, 3, $value["desc_acces_info"]);
                    $myxls1->write($cpt, 4, $value["no_session"]);
					$myxls1->write($cpt, 5, $value["solde_ant"]);
					$myxls1->write($cpt, 6, $value["charge_fin"]);
					$myxls1->write($cpt, 7, $value["solde_ses_param"]);
					$myxls1->write($cpt, 8, $value["solde_total"] );
					$myxls1->write($cpt, 9, $value["aj_charge_fin"]);
					$myxls1->write($cpt, 10, $value["aju_regu"]);
					$myxls1->write($cpt, 11,  $value["encaisse"]);
					$myxls1->write($cpt, 12, $value["courriel_uqac"]);
					$myxls1->write($cpt, 13, $value["courriel_perso"]);
                    $myxls1->write($cpt, 14, $value["ad0"]);
                    $myxls1->write($cpt, 15, $value["ad1"]);
                    $myxls1->write($cpt, 16, $value["ad2"]);
                    $myxls1->write($cpt, 17, $value["ad3"]);
                    $myxls1->write($cpt, 18, $value["code_postal"]);
                    $cpt++;
				 }
				 
				$workbook->close();
				
				 print "</TABLE>";
			}
		else
			print "Aucune donnée disponible pour cette session.";
	}

?>
