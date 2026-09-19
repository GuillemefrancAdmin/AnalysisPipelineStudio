<?
/*******************************************************************************
	Modifié le:
	2012-12-03	S.G.	Afficher une pastille pour les étudiants qui sont dans la catégorie N11 (code_categ_etud)	
	2012-01-12     D.S. Pour le détail financier, ne pas aller plus loin que l'hiver 2000 puisque y'a des débalancements avec BADOFE avant ça. Demande de Aglaé au Finance
	2010-11-29	M.B.	Avertissement si étudiant bloqué

/************************************************************************************
	Affichage de la page
*************************************************************************************/

$date_jour = date("Y-m-j");

/*	On va chercher le trimestre en cours   */
$sql = "SELECT session_aff_hor,dern_ses_fermee 
 	   FROM parametres_divers";
$$base_sigare->executeSql($sql);
while($$base_sigare->recordSuivant()) 
{
	$sessionAffichage = $$base_sigare->Record["session_aff_hor"];
	$dernSessFermee = $$base_sigare->Record["dern_ses_fermee"];
}

$sess = substr($sessionAffichage,-1,1);
if ($sess == '1') 
{
	$sessionParam = (string) (((int) $sessionAffichage) - 8);
} 
else 
{
	$sessionParam = (string) (((int) $sessionAffichage) - 1);
}
$sessf = substr($dernSessFermee,-1,1);
if ($sessf == '3')
{
	$sessionParamFerme = (string) (((int) $dernSessFermee) + 8);
}
else
{
	$sessionParamFerme = (string) (((int) $dernSessFermee) + 1);
}

$saisons = Array("HIVER","ÉTÉ","AUTOMNE");
$sequence = "123";
$trimestreFerme = $saisons[strpos($sequence,substr($sessionParamFerme,4,5))] . " " . substr($sessionParamFerme,0,4);

/* Vérifier le code de statut financier de l'étudiant et afficher le message correspondant au besoin */
$code_statut_fin = '';
$v_code_categ_etud = '';	// S.G.
$sql = "select sta_fin_etud, code_categ_etud from etudiant where cdperm = '".strtoupper($cdperm)."'";
$$base_sigare->executeSql($sql);
if ($$base_sigare->recordSuivant())
{
	$code_statut_fin = $$base_sigare->Record["sta_fin_etud"];
	$v_code_categ_etud = $$base_sigare->Record["code_categ_etud"];		// S.G.
}
$v_pastille = '';	// S.G.
$v_code_categ_etud = strtoupper($v_code_categ_etud);
//echo $v_code_categ_etud;
if ($v_code_categ_etud == 'N11') 
{	
	$v_pastille = "<p><FONT color=\"red\">Conformément à la politique ministérielle sur le statut de résidence vos frais de scolarité ont été majorés en raison de l'absence d'un document confirmant votre résidence au Québec. Vous devez nous fournir un certificat de naissance confirmant un lieu de naissance au Québec et nous annulerons cette majoration.</p><p>Pour toute information, veuillez communiquer avec le Bureau du Registraire.</font></p>";
}

$retenu_inscription = '';
$sql = "select cdperm from retenu_inscription 
		where cdperm = '".strtoupper($cdperm)."'
		and type_retenu in ('B','E','F')";
$$base_sigare->executeSql($sql);
if ($$base_sigare->recordSuivant()) $retenu_inscription = $$base_sigare->Record["cdperm"];     		


if ($code_statut_fin == 'B')
{
	 echo " <p align=center><FONT color=\"red\"> Veuillez noter que le payeur n'a toujours pas acquitté votre solde.</font></p>";
}
elseif ($code_statut_fin == 'F' or $retenu_inscription != '')
{
	$erreur = 10;
        include ($msg_erreur);
	echo '<p>';
}
elseif ($code_statut_fin == 'C')
{
	 echo " <p align=center><FONT color=\"red\"> Votre dossier sera disponible lorsque votre paiement sera effectué en totalité.</font></p>";
}


$sql="select solde_age_1, solde_age_2, solde_age_3, solde_age_4, nom_etud, prenom_etud
from etudiant 
where cdperm = '".$cdperm."'";

$$base_sigare->executeSql($sql);
while($$base_sigare->recordSuivant()) 
{
	$solde_age_1 = $$base_sigare->Record["solde_age_1"];
	$solde_age_2 = $$base_sigare->Record["solde_age_2"];
	$solde_age_3 = $$base_sigare->Record["solde_age_3"];
	$solde_age_4 = $$base_sigare->Record["solde_age_4"];
    $nomEtud     = trim($$base_sigare->Record["nom_etud"]);
    $prenomEtud  = trim($$base_sigare->Record["prenom_etud"]);
}

echo "<p> $nomEtud &nbsp $prenomEtud &nbsp (" . strToUpper($cdperm) . ") </p>";


?>
<h3 id='souligner' align="center">Relev&eacute; de compte</h3>
<?
	
	
if ($_GET["trimestre"]=="deb")
{
	$sql="select no_session 
	      from bilan_sess_fin 
	      where cdperm = '".$cdperm."'
	      And no_session >= '20001'";  // Avant ça y'a des trucs de BADOFE que l'on veux pas, Aglaé à approuvé    2012-01-12
}	
else
{
	if ($vars['menu'] == '')	
		echo "<p><A HREF=\"".$url_app.(($base_sigare=='sigare')?"doss_etud/":"")."releve_comptes.html?trimestre=deb\">Pour voir les trimestres précédents</A>";
	else // Provient de PEL, on ne veux pas afficher le menu à gauche dans ce temps là DS2010
		echo "<p><A HREF=\"".$url_app."releve_comptes.html?trimestre=deb&menu=false\">Pour voir les trimestres précédents</A>";
		
		$solde_ant = $solde_age_1 + $solde_age_2 + $solde_age_3 + $solde_age_4;
		$mont_a_payer = $solde_ant;
		
		$sql="select no_session 
		      from bilan_sess_fin 
		      where cdperm = '".$cdperm."' 
		        and no_session > '".$dernSessFermee."'";
}
$$base_sigare->executeSql($sql);

$j=0;
while($$base_sigare->recordSuivant())
{
	$tab_ses[$j][ses] = $$base_sigare->Record["no_session"];
	$tab_ses[$j][nom_ses] = $saisons[strpos($sequence,substr($tab_ses[$j][ses],4,5))] . " " . substr($tab_ses[$j][ses],0,4);
	$j++;
}

$sql = "select max(no_session) as SesMax from bilan_sess_prog where cdperm = '$cdperm'";
$$base_sigare->executeSql($sql);
if ($$base_sigare->recordSuivant())
{
	$trimestre_ant = $$base_sigare->Record["SesMax"];
	$trimestre_anterieur = nomTrimestre($trimestre_ant);
}


if ($solde_ant != 0)
{
		echo "<table width='100%' border='0'>
		  <tr>
		    <td width='70%'><b>Solde antérieur: </b></td>
		    <td width='15%' align='right' >&nbsp;</td>
		    <td width='15%' align='right'><b>" . number_format($solde_ant,2,'.','') . 
		    	"$</b><br />&nbsp;</td>
		  </tr>
		  </table>\n";
}

if (count($tab_ses) <= 0)  // Partie quand aucune occurence dans bilan_sess_fin des trimestres ouverts
{
	If ($solde_ant > 0)
	{		
		     //Sert à aller chercher le plus vieux trimestre inscrit
			$sql = "Select max(no_session) as trimestre_max
				   From bilan_sess_fin
				   Where cdperm = '".$cdperm."'
				     And no_session <= '".$dernSessFermee."'
          			And charge_fin > 0";
          	$$base_sigare->executeSql($sql);
			If ($$base_sigare->recordSuivant())
				$max_ses = $$base_sigare->Record["trimestre_max"];
          	
			?>
			<div id="tableauPaiement">         
			<table  cellpadding="0" cellspacing="0">
				<tr>
					<th>DESCRIPTION</th>
					<th>MONTANT</th>
					<th>ÉCHÉANCE</th>
				</tr>
			
				<tr>
					<td class="centre">Solde antérieur (<?=nomTrimestre($max_ses);?>)</td>
					<td><?=$solde_ant;?> $</td>
					<td class="centre">IMMÉDIATEMMENT</td>
				</tr>
			</table>
			</div>
			<?
	}
	
	echo $v_pastille;
	echo '<table width="100%" border="0">';
	echo '<tr class="bordure">
	         <td colspan="3" class="bordure" width="70%"><span class="gauche"><b>SOLDE TOTAL : </span> <span class="droite">'.number_format($mont_a_payer,2,'.','')."$</span></td>
	       </tr>\n";
	echo '</table>';
}    
else //Donc à une trace dans Bilan_sess_fin a un trimestre ouvert
{
	for ($i=0; $i < count($tab_ses); $i++)
	{
		$total_frais = 0;
		$total_trans = 0;
		$premiere_fois = true;
		//billet C2 27443
		$sql1="SELECT desc_detail_frais 
			   FROM a_tarif_fin AS atf 
			   WHERE atf.no_session ='" .$tab_ses[$i][ses] . "' 
			   AND atf.code_frais_fin=3 AND atf.ss_code_frais=3";
		$$base_sigare->executeSql($sql1);
		$$base_sigare->recordSuivant();
		$desc_cot_mage= $$base_sigare->Record["desc_detail_frais"];
		$pos = strpos($desc_cot_mage, ')');
		$desc_cot_mage = SubStr($desc_cot_mage,0,$pos+1);

		//fin billet C2 27443

		if ($_GET["trimestre"]=="deb")
		{
			$sql1 = "select f.desc_frais_fin, d.mont_frais_fin ,d.code_frais_fin
			     from  detail_charge_fin d, frais_financiers f 
				where d.cdperm = '" . $cdperm . "' and d.no_session = '" . $tab_ses[$i][ses] . "' 
				and d.code_frais_fin = f.code_frais_fin" ;
		}
		else
		{
			$sql1 = "select f.desc_frais_fin, d.mont_frais_fin , d.code_frais_fin
			     from  detail_charge_fin d, frais_financiers f ,parametres_divers p
				where d.cdperm = '" . $cdperm . "' and d.no_session = '" . $tab_ses[$i][ses] . "' 
				and d.code_frais_fin = f.code_frais_fin and d.no_session > p.dern_ses_fermee" ;
		};

		$$base_sigare->executeSql($sql1);
		$total_frais=0;
		$j=0;
		while($$base_sigare->recordSuivant())
		{
			If ($premiere_fois)
			{
				$premiere_fois = false;
				echo "<table width='100%' border='0'>
				  <tr>
				    <td width='70%'><b>Détail des droits de scolarité et autres frais pour le trimestre d'".$tab_ses[$i][nom_ses]."</td>
				    <td width='15%' align='right'>&nbsp;</td>
				    <td width='15%' align='right'>&nbsp;</td>
				  </tr>
				  </table>";
			}
	
			$flag_frais = true;
			if ($$base_sigare->Record["code_frais_fin"]==3)
				$tab_infos[$j][desc]    = $$base_sigare->Record["desc_frais_fin"] . " " . $desc_cot_mage;
			else
				$tab_infos[$j][desc]    = $$base_sigare->Record["desc_frais_fin"];
			$tab_infos[$j][montant] = $$base_sigare->Record["mont_frais_fin"];
			$total_frais += $tab_infos[$j][montant];
			
			echo '
			<table width="100%" border="0">
			  <tr>
			    <td width="70%">&nbsp;&nbsp;'.$tab_infos[$j][desc].'</td>
			    <td width="15%" align="right">'.$tab_infos[$j][montant].'</td>
			    <td width="15%" align="right">&nbsp;</td>
			  </tr>
			  </table>';
			  $j++;
		}//while

		if ($total_frais <> 0)
		{
			echo "<table width='100%' border='0'>
			  <tr>
			    <td width='70%'><b>Total des frais d'".$tab_ses[$i][nom_ses]."&nbsp;:</td>
			    <td width='15%'>&nbsp;</td>
			    <td width='15%' align='right'><b>" . number_format($total_frais,2,'.','') .
			    	 "$</b></td>
			  </tr>
			  </table>
			  <br/>";
		}

	  if ($base_sigare == 'sigareAxpchc')		
			$sql1 = "SELECT t.desc_trans_fin, e.mont_trans_fin, e.signe_trans_fin, e.date_trans_fin,	 e.no_session_affect, 				 
					 substring(e.date_trans_fin,9,2) as jour_trans,
					 substring(e.date_trans_fin,6,2) as mois_trans,
					 substring(date_trans_fin,1,4) as annee_trans
				FROM  effectue_trans_fin e, transaction_financiere t 
				WHERE e.cdperm = '$cdperm'
				  AND e.no_session = '".$tab_ses[$i][ses]."' 
				  AND e.code_trans_fin = t.code_trans_fin 
				ORDER BY annee_trans, mois_trans, jour_trans";
		else
			$sql1 = "SELECT t.desc_trans_fin, e.mont_trans_fin, e.signe_trans_fin, e.date_trans_fin,	 e.no_session_affect, 				 
					 right(concat('0',varchar(date_part('day',e.date_trans_fin))),2) as jour_trans,
					 right(concat('0',varchar(date_part('month',e.date_trans_fin))),2) as mois_trans,
					 date_part('year',date_trans_fin) as annee_trans
				FROM  effectue_trans_fin e, transaction_financiere t 
				WHERE e.cdperm = '$cdperm'
				  AND e.no_session = '".$tab_ses[$i][ses]."' 
				  AND e.code_trans_fin = t.code_trans_fin 
				ORDER BY annee_trans, mois_trans, jour_trans";
	
		$$base_sigare->executeSql($sql1);

		
		$total_trans=0;
		$deja_fait = false;
		while($$base_sigare->recordSuivant()) 
		{
			if ($deja_fait == false)
			{
				echo "<table width='100%' border='0'>
				  <tr>
				    <td width='70%'><b>Entente, paiements et ajustements</td>
				    <td width='15%' align='right'>&nbsp;</td>
				    <td width='15%' align='right'>&nbsp;</td>
				  </tr>
				  </table>";
				$deja_fait=true;
			}
			
			$flag_trans = true;			
		  	$desc_trans_fin  = $$base_sigare->Record["desc_trans_fin"];
			$mont_trans_fin  = $$base_sigare->Record["mont_trans_fin"];		 	
			$signe_trans_fin = $$base_sigare->Record["signe_trans_fin"];
			$jour_trans_fin  = $$base_sigare->Record["jour_trans"];
			$mois_trans_fin  = $$base_sigare->Record["mois_trans"];
			$annee_trans_fin = $$base_sigare->Record["annee_trans"];
			$ses_affect      = $$base_sigare->Record["no_session_affect"];
	
			if ($ses_affect <> $tab_ses[$i][ses] and trim($ses_affect) <> '')
			{
				$SesTemp = nomTrimestre($ses_affect);
				$session_affect = '('.$SesTemp.')';
			}
			else
				$session_affect = '';
			
			echo '<table width="100%" border="0">
			  <tr>
			    <td width="70%">&nbsp;&nbsp;'.$desc_trans_fin.' le '.$annee_trans_fin.'/'.$mois_trans_fin.'/'.$jour_trans_fin .' '.$session_affect.' </td>
			    <td width="15%" align="right">';
				$mont_trans_fin = $mont_trans_fin * $signe_trans_fin;
				$total_trans += $mont_trans_fin;
				echo number_format ($mont_trans_fin,2,'.','');
				echo '</td>
			    <td width="15%"  align="right">&nbsp;</td>
			  </tr>
			  </table>';
		}//while
	


		if ($flag_trans)
		{	
		    echo '<table width="100%" border="0">
			  <tr>
			    <td width="70%"><b>Total des paiements et/ou ajustements :</b></td>
			    <td width="15%" >&nbsp;</td>
			    <td width="15%" align="right"><b>' . number_format($total_trans,2,'.','') .
			    	 "$</b></td>
			  </tr>
			  </table>\n";
		    $flag_trans = false;
		}
		
          /*$mont_a_payer = $total_trans + $total_frais + $solde_ant;*/
		  /*Méchante patch de béret Il y une erreur de calcul en quelque part dans ce foutu calcul
		  Nous avons le solde du dans une table et il est toujours OK
		  Je bypass tous ce grand calcul pour afficher la valeur de etudiant_solde_du*/
		$sql = "select solde_du from etudiant_solde_du  Where cdperm = '".$cdperm."'";
		$$base_sigare->executeSql($sql);
		/*k7tremb c2-34744  Calcul du solde par session (frais + transaction)*/
		$solde_session = $total_frais + $total_trans;
		if (number_format($solde_session,2,'.','') == -0.00)
               $solde_session = 0;
			   
			If ($$base_sigare->recordSuivant())
				$mont_a_payer  = $$base_sigare->Record["solde_du"];

          if (number_format($mont_a_payer,2,'.','') == -0.00)
               $mont_a_payer = 0;
     	
          $solde_ant = $mont_a_payer;

          echo "<table width='100%' border='0'>
            <tr>
              <td width='70%'>&nbsp;</td>
              <td width='18%' >&nbsp;</td>
              <td width='15%' align='right'><hr></td>
            </tr>
            
              <tr><td width='70%'><b>Solde :</td>
              <td width='15%' >&nbsp;</td>
              <td width='15%' align='right'><b>" . number_format($solde_session,2,'.','') . "$</b></td></tr>
			  
			  \n";
         
          echo '
            <tr>
              <td width="70%">&nbsp;</td>
              <td width="15%" >&nbsp;</td>
              <td width="15%" align="right"><b>&nbsp;</b></td>
            </tr>
            </table>';
          		
		
			// 16-12-2009 D.S. Début de la modif ici!
			// Initialisation des variables
			$montant_du = 0;
			$date_entente = '';
			$date_affichage_entente = '';
			$entente = False;
			
			$elfcq = False;
			/* Sert à trouver le programme de l'étudiant */
			/* Si le programme est 9983, alors on affiche pas les dates de paiements */
			$sql = "SELECT code_prog
				   FROM bilan_sess_prog
				   WHERE ind_etat_prog = 'I'
				     And no_session = '".$tab_ses[$i][ses]."'
				     And cdperm = '".$cdperm."'";
			$$base_sigare->executeSql($sql);
			If($$base_sigare->recordSuivant())
			{
				$programme = $$base_sigare->Record["code_prog"];
				If ($programme == '9983')
					$elfcq = True;
			}
			
			
			/* Pour aller chercher les dates de paiements */
			$sql = "SELECT date_paie,date_paie2, date_lim_tot_du
				   FROM sessions
				   WHERE no_session = '".$tab_ses[$i][ses]."'";
			$$base_sigare->executeSql($sql);
			If($$base_sigare->recordSuivant())
			{	 		
				$date_paiem_1ere  = '';
				$date_paiem_2eme  = '';		
				$date_paiem_3eme  = '';					
				$date_paiem_1ere  = SubStr($$base_sigare->Record["date_paie"],0,10);
				$date_paiem_2eme  = SubStr($$base_sigare->Record["date_paie2"],0,10);
				$date_paiem_3eme  = SubStr($$base_sigare->Record["date_lim_tot_du"],0,10);
			}
			
			// Les dates affichage peuvent être modifier selon certaines règles.
			$date_affichage_1 = date_format_texte($date_paiem_1ere);
		 	$date_affichage_2 = date_format_texte($date_paiem_2eme);
			$date_affichage_3 = date_format_texte($date_paiem_3eme);
			
			
			/* Requête pour aller chercher la date de l'entente ainsi que son montant dû.  Entente = Commandite(AEHE) et/ou Cohorte */
			$sql = "SELECT montant_du, date_entente_fin
				   FROM a_entente_fin 
				   WHERE cdperm     = '".$cdperm."'
				     AND no_session = '".$tab_ses[$i][ses]."'";
			$$base_sigare->executeSql($sql);
			If ($$base_sigare->recordSuivant())
			{
				$montant_du = $$base_sigare->Record["montant_du"];
				If ($montant_du != 0)
				{
					$date_entente  = SubStr($$base_sigare->Record["date_entente_fin"],0,10);
					$date_affichage_entente = date_format_texte($date_entente);
					$entente = True;
					
					If ($elfcq)
						$entente_dans_page = False;
					Else	
						$entente_dans_page = True; //Sert seulement à savoir si y faut afficher la description de la notion AEHE à la fin de la page
				}
			}
			
			/* Sert à trouver le paiement minimum de l'étudiant ainsi que sa balance de solde */
			$sql = "SELECT paiem_min,paiem_min2, balance
				   FROM bilan_sess_fin
				   WHERE cdperm     = '".$cdperm."'
				     AND no_session = '".$tab_ses[$i][ses]."'";
			$$base_sigare->executeSql($sql);
			If ($$base_sigare->recordSuivant())
			{
				$paie_min = 0;
				$paie_min2 = 0;
				$balance  = 0;
				
				$paie_min = $$base_sigare->Record["paiem_min"];
				$paie_min2 = $$base_sigare->Record["paiem_min2"];
				$balance  = $$base_sigare->Record["balance"];
			}
			
			//Si la date de l'entente est plus petite que la date du 1er paiement, alors la date de l'entente devient la date du 1er paiement
			If ($date_entente < $date_paiem_1ere And $entente)
				$date_affichage_entente = $date_affichage_1;
			//Si la date de l'entente est plus petite que la date du 1er paiement, alors la date de l'entente devient la date du 1er paiement
			else If ($date_entente < $date_paiem_2eme And $entente)
				$date_affichage_entente = $date_affichage_2;
				
			// Sert à vérifier si l'étudiant est inscrit au trimestre en cours (L'affichage des dates de paiements est différent selon ce critères)
			$sql = "Select count(*) as nb 
				   From bilan_sess_fin
	        		   Where cdperm = '".$cdperm."'
	        		   	AND no_session > '".$dernSessFermee."'
	          	     And charge_fin > 0";
			$$base_sigare->executeSql($sql);
			If ($$base_sigare->recordSuivant())
				$nb = $$base_sigare->Record["nb"];
			
			If ($nb > 0)
				$Est_inscrit = True;
			Else
				$Est_inscrit = False;
				
			If ($Est_inscrit and !$elfcq)
			{
				$debut_tableau = False;
				If ($paie_min != 0 Or $balance != 0 or $entente)
				{
					$debut_tableau = True;
					?> 
					<div id="tableauPaiement">         
						<table  cellpadding="0" cellspacing="0">
						<tr>
							<th>DESCRIPTION</th>
							<th>MONTANT</th>
							<th>ÉCHÉANCE</th>
						</tr>
					<?
						
					If ($paie_min != 0)
					{
						?>
						<tr>
							<td>1er versement - <?=$tab_ses[$i][nom_ses];?></td>
							<td><?=$paie_min;?> $</td>
							<td class="centre"><?=$date_affichage_1;?></td>
						</tr>
						<? 
					}
					
					/* Sert à trouver l'emplacement du paiement pour AEHE/Cohorte */
				     If ($date_entente < $date_paiem_2eme and $date_entente >= $date_paiem_1ere And $entente)
					{
						?>
						<tr>
							<td>versement (AEHE / Cohorte) - <?=$tab_ses[$i][nom_ses];?></td>
							<td><?=$montant_du;?> $</td>
							<td class="centre"> <?=$date_affichage_entente;?> </td>
						</tr>
						<? 
					}
					
					If ($paie_min2 != 0)
					{
						?>
						<tr>
							<td>2ième versement - <?=$tab_ses[$i][nom_ses];?></td>
							<td><?=$paie_min2;?> $</td>
							<td class="centre"><?=$date_affichage_2;?></td>
						</tr>
						<? 
					}

					/* Sert à trouver l'emplacement du paiement pour AEHE/Cohorte */
				     If ($date_entente < $date_paiem_3eme and $date_entente >= $date_paiem_2eme And $entente)
					{
						?>
						<tr>
							<td>versement (AEHE / Cohorte) - <?=$tab_ses[$i][nom_ses];?></td>
							<td><?=$montant_du;?> $</td>
							<td class="centre"> <?=$date_affichage_entente;?> </td>
						</tr>
						<? 
					}
					
					
					If ($balance != 0)
					{
						?>
						<tr>
							<td>3ième versement - <?=$tab_ses[$i][nom_ses];?></td>
							<td><?=$balance;?> $</td>
							<td class="centre"><?=$date_affichage_3;?> </td>
						</tr>
						<?
					}
					
					/* Sert à trouver l'emplacement du paiement pour AEHE/Cohorte */
				     If ($date_entente >= $date_paiem_3eme And $entente)
					{
						?>
						<tr>
							<td>versement (AEHE / Cohorte) - <?=$tab_ses[$i][nom_ses];?></td>
							<td><?=$montant_du;?> $</td>
							<td class="centre"> <?=$date_affichage_entente;?> </td>
						</tr>
						<? 
					}
				}
				
				If ($debut_tableau)
				{
					echo"</table>
						</div>";
				}
			} //If (Est_inscrit)
			ElseIf ($paie_min > 0)
			{
				//Quand pas inscrit à un trimestre, il n'aura jamais plus de un montant paie_min > 0
				//Donc $solde_anterieur correspond au Solde total
				$solde_anterieur = $paie_min;
			}
	} //For
	
	//Sert à afficher le montant restant à payer de l'étudiant (Non-inscrit avec solde antérieur)
	// On met le code ici au lieu que dans la boucle for parce qu'on veux dans ce cas là qui 
	//  s'affiche compltement en bas de page, juste avant le solde total
	If ($Est_inscrit == False And $solde_anterieur > 0)
	{
			//Sert à aller chercher le plus vieux trimestre inscrit
			$sql = "Select max(no_session) as trimestre_max
				   From bilan_sess_fin
				   Where cdperm = '".$cdperm."'
				     And no_session <= '".$dernSessFermee."'
          			And charge_fin > 0";
          	$$base_sigare->executeSql($sql);
			If ($$base_sigare->recordSuivant())
				$max_ses = $$base_sigare->Record["trimestre_max"];
          	
			?>
			<div id="tableauPaiement">         
			<table  cellpadding="0" cellspacing="0">
				<tr>
					<th>DESCRIPTION</th>
					<th>MONTANT</th>
					<th>ÉCHÉANCE</th>
				</tr>
			
				<tr>
					<td class="centre">Solde antérieur (<?=nomTrimestre($max_ses);?>)</td>
					<td><?=$solde_anterieur;?> $</td>
					<td class="centre">IMMÉDIATEMMENT</td>
				</tr>
		
			</table>
			</div>
			<?
	}
	
	/*$mont_a_payer = $total_trans + $total_frais + $solde_ant;*/
	/*Méchante patch de béret Il y une erreur de calcul en quelque part dans ce foutu calcul
	Nous avons le solde du dans une table et il est toujours OK
	Je bypass tous ce grand calcul pour afficher la valeur de etudiant_solde_du*/

	
	$sql = "select solde_du from etudiant_solde_du  Where cdperm = '".$cdperm."'";
	$$base_sigare->executeSql($sql);
	If ($$base_sigare->recordSuivant())
		$mont_a_payer  = $$base_sigare->Record["solde_du"];
	
	
     echo '<table width="100%" border="0">';
     	if ($entente_dans_page)
     	{
     		echo "<tr><td class='centre'>AEHE : Autorisation d'étude hors établissement (délai de paiement 30 jours)</td></tr><br />";
     	}
     	else
     	{
     		echo '<tr><td>&nbsp;</td></tr>';
     	}

	 echo $v_pastille;
     echo 
			'
            <tr class="bordure">
              <td colspan="3" class="bordure" width="70%"><span class="gauche"><b>SOLDE TOTAL : </span> <span class="droite">'.number_format($mont_a_payer,2,'.','')."$</span></td>
            </tr>\n";
     echo '</table>';
	
}//if

if ($mont_a_payer < -5.00 and $mont_a_payer != 0)
{
	echo '      <p align="center">' . "Si vous désirez obtenir un remboursement, veuillez en faire la demande soit par courriel à l'adresse suivante : srf@uqac.ca, par téléphone au numéro suivant : 418 545-5020, poste 1 ou vous présenter directement au Service des ressources financières (local P1-1080).
\n</p>";
}

if ($flag_frais)
{ 
	echo "<p align='justify'>";
			echo "* Frais assurance étudiants : Cette cotisation automatique non obligatoire, aux trimestres Automne et Hiver, peut être annulée par l'étudiant.  Pour plus d'information, pour connaître les dates de retrait ou pour exercer votre droit de retrait, consultez <u>www.aseq.ca</u> ou appelez au 1 855 535-3211.";
	echo "</p>";
	echo "<p align='justify'>";
			echo "Note : Les informations actuelles sont conformes aux tarifs présentement en vigueur au sein de notre institution.  Tout changement peut être apporté sans préavis et entraîne automatiquement une « mise à jour ».";
	echo "</p>";
}

/************************************************************************************
	fin de l'affichage de la page
*************************************************************************************/
?>