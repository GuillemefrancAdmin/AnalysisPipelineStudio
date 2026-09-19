<?
/***********************************************************************************************************************
	
  Scripts
 
  $RCSfile: fonctions.php,v $
  $Revision: 1.00 $
  $Date: 2009/01/14 15:07:41 $
 
  @author Nicolas Proulx
  @copyright Service des technologies de l'information UQAC 2009
                                                                                                                                
  Description: fichier de fonctions pour les t2202a et relevé 8

************************************************************************************************************************/
$t1 = "tt_t_".uniqid();
$t2 = "tt_t_".uniqid();
$lock_file = "/run/lock/uqac/". $env_name . "/t2202a_rl8.lock";
$path_file = "/opt/uqac/data/". $env_name . "/transfer/t2202a_rl8/";	

//locker le script
function lock()
{
	global $lock_file;
	$fh = fopen($lock_file, 'w');
	fclose($fh);
}

function unlock()
{
	global $lock_file;
	unlink($lock_file);
}

function is_locked()
{
	global $lock_file;
	return file_exists($lock_file);
}


function calcul_recu($type, $annee, $cdperm, $ViderTabletmp) {
	global $sigare, $path_app;
	// Valider les arguments
	if($type == 1)	$type = "O";
	if($type == 4)	$type = "A";
	// Inclusion de la class recu
	require_once("recu.class.php");

	if($type == "O") {
		if($cdperm == null)
			$cdperm = "%";
		
		// On vide la table t2202a_officiel
		$sql = "delete from t2202a_off";
		$sigare->executeSql($sql);
		$sql = "delete from t2202a_off_error";
		$sigare->executeSql($sql);

		$sql = "
			SELECT distinct 
				cdperm, annee=left(no_session,4)
			FROM
				bilan_sess_prog as b
			WHERE 
				b.no_session like '". $annee ."%' AND
				b.cdperm LIKE '". $cdperm ."' AND
				b.cdperm NOT IN (SELECT cdperm FROM t2202a_releve as t WHERE t.cdperm = b.cdperm AND t.annee = '". $annee ."' AND t.type_releve = 'O')";
	}
	else if($type == "A") {
		if($annee == null)
			$annee = "%";

		if($cdperm == null)
			$cdperm = "%";
		
		if ($ViderTabletmp != "on")  {
		// On vide la table t2202a_amen
		$sql = "delete from t2202a_amen";
		$sigare->executeSql($sql);
		$sql = "delete from t2202a_amen_error";
		$sigare->executeSql($sql);
		}							
									
		// On amende pas plus que 10 ans en arrière
		// Si aucune transaction depuis Automne 2011 on ne produit aucune amendé
        if(strlen($cdperm) == 12)
            $sql = "SELECT 
                        distinct cdperm, annee
                    FROM t2202a_releve 
                    WHERE 
                        cdperm LIKE '". $cdperm ."' AND 
                        annee LIKE '". $annee ."';";
        else          
            $sql = "SELECT 
                    distinct cdperm, annee
                FROM t2202a_releve 
                WHERE 
                    cdperm LIKE '". $cdperm ."' AND 
                    annee LIKE '". $annee ."' AND
                    cdperm IN 
                        (SELECT distinct cdperm
                        FROM 
                            effectue_trans_fin e 
                        WHERE 
                            e.cdperm LIKE '". $cdperm ."' AND e.date_trans_fin > '2013-12-31')        
                            and annee > year(date_trunc('YEAR',date('now'))    - '10 year') and annee < year(date_trunc('YEAR',date('now'))- '1 year')";
	}
	else exit();
	$sigare->executeSql($sql);

	while($sigare->recordSuivant())	{
		// Création des recu
		$tabRecu[] = new recu($type, $sigare->Record["cdperm"], $sigare->Record["annee"]);
	}
	
	if(isset($tabRecu)) {
		foreach($tabRecu as $no=>$recu) {
			// Calcul du recu
			$recu->calculRecu();
		}
	}
}

function generer_recu($type, $annee, $cdperm) {
	Global $sigare;
	
	// Valider les arguments
	if($type == 1)	$type = "O";
	if($type == 4)	$type = "A";
	
	if($type == "O") {
		if($annee == null)
			$annee = date("Y")-1;
		
		if($cdperm == null)
			$cdperm = "%";
		
		$sql = "
			SELECT *
			FROM t2202a_off
			WHERE
				no_session like '". $annee ."%' AND
				cdperm LIKE '". $cdperm ."'
			ORDER BY cdperm, no_session
		";
	}
	else if($type == "A") {
		if($annee == null)
			$annee = "%";
		
		if($cdperm == null)
			$cdperm = "%";
	
		$sql = "
			SELECT DISTINCT *
			FROM t2202a_amen a
			WHERE
				no_session like '". $annee ."%' AND
				cdperm LIKE '". $cdperm ."' AND
				no_seq = (SELECT MAX(no_seq) FROM t2202a_amen a2 WHERE a.cdperm = a2.cdperm AND a.no_session = a2.no_session)
			ORDER BY cdperm, no_session
		";
	}
	
	$sigare->executeSql($sql);
	$x=0;
	while($sigare->recordSuivant())	{
		// On enregistre les détails des recus
		$releve_detail[$x]["cdperm"]			= $sigare->Record["cdperm"];	
		$releve_detail[$x]["no_session"]		= $sigare->Record["no_session"];	
		$releve_detail[$x]["no_seq"]			= $sigare->Record["no_seq"];	
		$releve_detail[$x]["date_generation"]	= mettre_date_format_vx(date("Y-m-d")) ." ". date("H:i:s");
		$releve_detail[$x]["nbr_mois_tpl"]		= $sigare->Record["nbr_mois_tpl"];	
		$releve_detail[$x]["nbr_mois_tpa"]		= $sigare->Record["nbr_mois_tpa"];	
		$releve_detail[$x]["de_mois"]			= $sigare->Record["de_mois"];	
		$releve_detail[$x]["a_mois"]			= $sigare->Record["a_mois"];	
		$releve_detail[$x]["recu_emis"]			= $sigare->Record["recu_a_emettre"];	
		$releve_detail[$x]["mont_don"]			= $sigare->Record["mont_don"];
		$releve_detail[$x]["mont_assur_mal"]	= $sigare->Record["mont_assur_mal"];
		
		// On calcul les temps plein
		if($sigare->Record["nbr_mois_tpl"] != 0)
			$sessionTempsPlein[$sigare->Record["cdperm"]][$sigare->Record["annee"]]++;
		
		$cdperm = $sigare->Record["cdperm"];
		$annee	= $sigare->Record["annee"];
		
		$releve[$cdperm][$annee]["cdperm"]				= $sigare->Record["cdperm"];
		$releve[$cdperm][$annee]["annee"]				= $sigare->Record["annee"];
		$releve[$cdperm][$annee]["no_seq"]				= $sigare->Record["no_seq"];
		$releve[$cdperm][$annee]["type_releve"]			= $sigare->Record["type_releve"];
		$releve[$cdperm][$annee]["date_generation"]		= mettre_date_format_vx(date("Y-m-d")) ." ". date("H:i:s");
		$releve[$cdperm][$annee]["date_xml"]			= NULL;
		$releve[$cdperm][$annee]["date_approb_mrq"]		= NULL;
		$releve[$cdperm][$annee]["date_pdf"]			= NULL;
		$releve[$cdperm][$annee]["code_prog"]			= $sigare->Record["code_prog"];
		$releve[$cdperm][$annee]["cdperm"]				= $sigare->Record["cdperm"];
		$releve[$cdperm][$annee]["nom_etud"]			= $sigare->Record["nom_etud"];
		$releve[$cdperm][$annee]["prenom_etud"]			= $sigare->Record["prenom_etud"];
		$releve[$cdperm][$annee]["adr_etud_0"]			= $sigare->Record["adr_etud_0"];
		$releve[$cdperm][$annee]["adr_etud_1"]			= $sigare->Record["adr_etud_1"];
		$releve[$cdperm][$annee]["adr_etud_2"]			= $sigare->Record["adr_etud_2"];
		$releve[$cdperm][$annee]["adr_etud_3"]			= str_replace(",", ":", $sigare->Record["adr_etud_3"]);  // On enleve les virgules car non accepté dans le schema
		$releve[$cdperm][$annee]["no_ass_soc_etud"]		= $sigare->Record["no_ass_soc_etud"];
		$releve[$cdperm][$annee]["code_pos_etud"]		= $sigare->Record["code_pos_etud"];
		$releve[$cdperm][$annee]["tot_recu_emis"]		+= $sigare->Record["recu_a_emettre"] + $sigare->Record["mont_don"] + $sigare->Record["mont_assur_mal"];
		$releve[$cdperm][$annee]["no_seq_releve_qc"]	= 0;
		$releve[$cdperm][$annee]["mnt_post_sec"]		= 0;	
		
		$x++;
	}
	// On enregistre les données dans la base de donnée
	if(isset($releve_detail)) {
		foreach($releve_detail as $no=>$detail) {
			// On insert chaque releve détail dans le t2202a_releve_detail
			$sql = sql_insert_array('t2202a_releve_detail', $detail);
			$sigare->executeSql($sql);
		}

		// On enregistre les relevés
		foreach($releve as $cdperm=>$recu) {
			foreach($recu as $annee=>$detail) {
				// On remplit le reste du relevé
				$sql = "SELECT * FROM t2202a_parametres WHERE annee = '". $annee ."'";
				$sigare->executeSql($sql);
				$sigare->recordSuivant();

				$detail["no_seq_releve_qc"] = (string)$sigare->Record["no_seq_releve_qc"] . (string)($sigare->Record["no_seq_releve_qc"] % 7);
				if($sessionTempsPlein[$detail["cdperm"]][$annee] > 2)
					$detail["mnt_post_sec"] = (2 * $sigare->Record["mnt_post_secondaire"]);
				else
					$detail["mnt_post_sec"] = ($sessionTempsPlein[$detail["cdperm"]][$annee] * $sigare->Record["mnt_post_secondaire"]);

                // On recherche le dernier relevé
				$sql = "SELECT * FROM t2202a_releve WHERE cdperm = '". $detail["cdperm"] ."' AND annee = '". $detail["annee"] ."' ORDER BY no_seq DESC";
				$sigare->executeSql($sql);
				$sigare->recordSuivant();
				
                /*
                 * On ne produit pas de donnée XML SI:
                 * 
                 * 1- Si les données monétaires sont identique à l'ancien relevé
                 * 2- Si l'année du relevé Amendé est < 2008
                 * 
                 */
                
				if($sigare->Record != null) {
					if($sigare->Record["tot_recu_emis"] == $detail["tot_recu_emis"] && $sigare->Record["mnt_post_sec"] == $detail["mnt_post_sec"])
                        $detail["date_xml"] = $detail["date_generation"];
				}
                
                $sql = sql_insert_array('t2202a_releve', $detail);
                $sigare->executeSql($sql);

                $sql = "UPDATE t2202a_parametres SET no_seq_releve_qc = no_seq_releve_qc+1 WHERE annee = '". $annee ."'";
                $sigare->executeSql($sql);
				
				if($detail["type_releve"] == "A") {
					$sql = "DELETE FROM t2202a_amen WHERE cdperm = '". $cdperm ."' AND annee = '". $annee ."'";
					$sigare->executeSql($sql);
					$sql = "DELETE FROM t2202a_amen_error WHERE cdperm = '". $cdperm ."' AND annee = '". $annee ."'";
					$sigare->executeSql($sql);
				}
				else if($detail["type_releve"] == "O"){
					$sql = "DELETE FROM t2202a_off WHERE cdperm = '". $cdperm ."' AND annee = '". $annee ."'";
					$sigare->executeSql($sql);
					$sql = "DELETE FROM t2202a_off_error WHERE cdperm = '". $cdperm ."' AND annee = '". $annee ."'";
					$sigare->executeSql($sql);
				}
				
			}
		}
		
	}
	return $x;
}

//recupérer les données sur les relevés dans la BD
function recup_data_releves($args)
{
	global $sigare,$t1,$t2;
	
	if($args["annee"] == null)
		$args["annee"] = "%";
	
	if($args["cdperm"] == null)
		$args["cdperm"] = "%";
	
	//type generation 
	$generation = type_generation($args);
	
	//récupérer condition selon le type d'envoi
	$type_envoi = type_envoi($args["type_envoi"]);
	if($generation != "" && $type_envoi != "")
	{	
		$sql = "DECLARE GLOBAL TEMPORARY TABLE session.".$t1." AS
				SELECT distinct r.*,
				       a.adresse_cour,
				       nom_long_pro = varchar('                                                                                                    '),
				       no_session = int(0),
			               nbr_mois_tpl_1 = int(0), nbr_mois_tpa_1 = int(0),
			               nbr_mois_tpl_2 = int(0), nbr_mois_tpa_2 = int(0),
			               nbr_mois_tpl_3 = int(0), nbr_mois_tpa_3 = int(0), 
			               de_mois_1 = char('  '), a_mois_1 = char('  '),
			               de_mois_2 = char('  '), a_mois_2 = char('  '),
			               de_mois_3 = char('  '), a_mois_3 = char('  '),
			               recu_emis_1 = money(0),
			               recu_emis_2 = money(0),
			               recu_emis_3 = money(0),
			               nbr_mois_tpl_total = int(0),
			               nbr_mois_tpa_total = int(0),
			               recu_emis_total = money(0),
			               mont_don = money(0),
			               mont_assur_mal = money(0)
			        FROM t2202a_releve r 
			             LEFT JOIN adresses_cour_etud a ON r.cdperm = a.cdperm 	
			        WHERE r.cdperm LIKE '". $args["cdperm"] ."'
						  AND r.annee LIKE '".$args["annee"]."'
			              AND ".$type_envoi."
			              AND ".$generation."
			              ".$data_test ."
			ON COMMIT PRESERVE ROWS
			WITH NORECOVERY";
		$sigare->executeSql($sql);
		//ajouter le programme
		$sql = "UPDATE session.".$t1." t1 
	          	FROM programme p
		          SET nom_long_pro = p.nom_long_pro
		          WHERE t1.code_prog = p.code_prog
		            AND p.no_version_prog = (SELECT max(no_version_prog) FROM programme WHERE code_prog = t1.code_prog)";
		$sigare->executeSql($sql); 
		//session hiver
		$sql = "UPDATE session.".$t1." t1 
	          	FROM t2202a_releve_detail d
		          SET nbr_mois_tpl_1 = d.nbr_mois_tpl,
		              nbr_mois_tpa_1 = d.nbr_mois_tpa,
		              de_mois_1 = d.de_mois,
		              a_mois_1 = d.a_mois,
		              recu_emis_1 = d.recu_emis,
		              nbr_mois_tpl_total = (t1.nbr_mois_tpl_total + d.nbr_mois_tpl),
		              nbr_mois_tpa_total = (t1.nbr_mois_tpa_total + d.nbr_mois_tpa),
		              recu_emis_total = (t1.recu_emis_total + d.recu_emis),
		              mont_don = (t1.mont_don + d.mont_don),
		              mont_assur_mal = (t1.mont_assur_mal + d.mont_assur_mal)
		          WHERE t1.cdperm = d.cdperm
		            AND d.no_seq = (SELECT MAX(no_seq) FROM t2202a_releve_detail d1 WHERE cdperm=t1.cdperm AND right(d1.no_session,1)=1 AND left(d1.no_session,4)=t1.annee)
		            AND t1.annee = left(d.no_session,4)
		            AND right(d.no_session,1) = 1";
		//echo $sql . "\n\n";
		$sigare->executeSql($sql); 
		
		//session été
		$sql = "UPDATE session.".$t1." t1 
	          	FROM t2202a_releve_detail d
		          SET nbr_mois_tpl_2 = d.nbr_mois_tpl,
		              nbr_mois_tpa_2 = d.nbr_mois_tpa,
		              de_mois_2 = d.de_mois,
		              a_mois_2 = d.a_mois,
		              recu_emis_2 = d.recu_emis,
		              nbr_mois_tpl_total = (t1.nbr_mois_tpl_total + d.nbr_mois_tpl),
		              nbr_mois_tpa_total = (t1.nbr_mois_tpa_total + d.nbr_mois_tpa),
		              recu_emis_total = (t1.recu_emis_total + d.recu_emis),
		              mont_don = (t1.mont_don + d.mont_don),
		              mont_assur_mal = (t1.mont_assur_mal + d.mont_assur_mal)
		          WHERE t1.cdperm = d.cdperm
		            AND d.no_seq = (SELECT MAX(no_seq) FROM t2202a_releve_detail d1 WHERE cdperm=t1.cdperm AND right(d1.no_session,1)=2 AND left(d1.no_session,4)=t1.annee)
		            AND t1.annee = left(d.no_session,4)
		            AND right(d.no_session,1) = 2";
		//echo $sql . "\n\n";
		$sigare->executeSql($sql); 
		
		//session automne
		$sql = "UPDATE session.".$t1." t1 
	          	FROM t2202a_releve_detail d
		          SET nbr_mois_tpl_3 = d.nbr_mois_tpl,
		              nbr_mois_tpa_3 = d.nbr_mois_tpa,
		              de_mois_3 = d.de_mois,
		              a_mois_3 = d.a_mois,
		              recu_emis_3 = d.recu_emis,
		              nbr_mois_tpl_total = (t1.nbr_mois_tpl_total + d.nbr_mois_tpl),
		              nbr_mois_tpa_total = (t1.nbr_mois_tpa_total + d.nbr_mois_tpa),
		              recu_emis_total = (t1.recu_emis_total + d.recu_emis),
		              mont_don = (t1.mont_don + d.mont_don),
		              mont_assur_mal = (t1.mont_assur_mal + d.mont_assur_mal)
		          WHERE t1.cdperm = d.cdperm
		            AND d.no_seq = (SELECT MAX(no_seq) FROM t2202a_releve_detail d1 WHERE cdperm=t1.cdperm AND right(d1.no_session,1)=3 AND left(d1.no_session,4)=t1.annee)
		            AND t1.annee = left(d.no_session,4)
		            AND right(d.no_session,1) = 3";
		//echo $sql . "\n\n";
		$sigare->executeSql($sql); 
		
		//retirer les doublons (garder seulement les relevés avec le < no_seq)
		$sql = "DECLARE GLOBAL TEMPORARY TABLE session.".$t2." AS
				SELECT * from session.".$t1." t1
			        WHERE no_seq = (SELECT min(no_seq) FROM session.".$t1." 
			                         WHERE cdperm=t1.cdperm AND annee=t1.annee)
			ON COMMIT PRESERVE ROWS
			WITH NORECOVERY";
		//echo $sql."\n\n";
		$sigare->executeSql($sql);
		
		//récupérer les relevés
		$sql = "SELECT * from session.".$t2." 
			ORDER BY annee,cdperm,no_seq,no_session";
		$sigare->executeSql($sql);
		
		while($sigare->recordSuivant())
		{
			$cdperm = $sigare->Record["cdperm"];
			$annee = $sigare->Record["annee"];
			
			
			$data[$annee][$cdperm]["cdperm"] = $cdperm;
			$data[$annee][$cdperm]["annee"] = $annee;
			$data[$annee][$cdperm]["no_seq"] = $sigare->Record["no_seq"];
			$data[$annee][$cdperm]["annee"] = $sigare->Record["annee"];
			$data[$annee][$cdperm]["type_releve"] = $sigare->Record["type_releve"];
			$data[$annee][$cdperm]["code_prog"] = $sigare->Record["code_prog"];
			$data[$annee][$cdperm]["nom_long_pro"] = trim($sigare->Record["nom_long_pro"]);
			$data[$annee][$cdperm]["nom_etud"] = trim($sigare->Record["nom_etud"]);
			$data[$annee][$cdperm]["prenom_etud"] = trim($sigare->Record["prenom_etud"]);
			$data[$annee][$cdperm]["adr_etud_0"] = trim($sigare->Record["adr_etud_0"]);
			$data[$annee][$cdperm]["adr_etud_1"] = trim($sigare->Record["adr_etud_1"]);
			$data[$annee][$cdperm]["adr_etud_2"] = trim($sigare->Record["adr_etud_2"]);
			$data[$annee][$cdperm]["adr_etud_3"] = trim($sigare->Record["adr_etud_3"]);
			$data[$annee][$cdperm]["code_pos_etud"] = $sigare->Record["code_pos_etud"];
			$data[$annee][$cdperm]["no_seq_releve_qc"] = $sigare->Record["no_seq_releve_qc"];
			$data[$annee][$cdperm]["mnt_post_sec"] = $sigare->Record["mnt_post_sec"];
			$data[$annee][$cdperm]["adresse_cour"] = trim($sigare->Record["adresse_cour"]);		
			$data[$annee][$cdperm]["no_ass_soc_etud"] = valideNAS(trim($sigare->Record["no_ass_soc_etud"]), $cdperm);
			
			//detail t2202a
			$data[$annee][$cdperm]["de_mois_1"] = trim($sigare->Record["de_mois_1"]);
			$data[$annee][$cdperm]["a_mois_1"] = trim($sigare->Record["a_mois_1"]);
			$data[$annee][$cdperm]["de_mois_2"] = trim($sigare->Record["de_mois_2"]);
			$data[$annee][$cdperm]["a_mois_2"] = trim($sigare->Record["a_mois_2"]);
			$data[$annee][$cdperm]["de_mois_3"] = trim($sigare->Record["de_mois_3"]);
			$data[$annee][$cdperm]["a_mois_3"] = trim($sigare->Record["a_mois_3"]);
			$data[$annee][$cdperm]["recu_emis_1"] = $sigare->Record["recu_emis_1"];
			$data[$annee][$cdperm]["recu_emis_2"] = $sigare->Record["recu_emis_2"];
			$data[$annee][$cdperm]["recu_emis_3"] = $sigare->Record["recu_emis_3"];
			$data[$annee][$cdperm]["nbr_mois_tpl_1"] = $sigare->Record["nbr_mois_tpl_1"]; 
			$data[$annee][$cdperm]["nbr_mois_tpa_1"] = $sigare->Record["nbr_mois_tpa_1"];
			$data[$annee][$cdperm]["nbr_mois_tpl_2"] = $sigare->Record["nbr_mois_tpl_2"]; 
			$data[$annee][$cdperm]["nbr_mois_tpa_2"] = $sigare->Record["nbr_mois_tpa_2"]; 
			$data[$annee][$cdperm]["nbr_mois_tpl_3"] = $sigare->Record["nbr_mois_tpl_3"]; 
			$data[$annee][$cdperm]["nbr_mois_tpa_3"] = $sigare->Record["nbr_mois_tpa_3"]; 
			
			//totaux
			$data[$annee][$cdperm]["nbr_mois_tpl_total"] = $sigare->Record["nbr_mois_tpl_total"]; 	
			$data[$annee][$cdperm]["nbr_mois_tpa_total"] = $sigare->Record["nbr_mois_tpa_total"]; 
			$data[$annee][$cdperm]["recu_emis_total"] = $sigare->Record["recu_emis_total"]; 
			$data[$annee][$cdperm]["mont_don"] = $sigare->Record["mont_don"];
			$data[$annee][$cdperm]["mont_assur_mal"] = $sigare->Record["mont_assur_mal"]; 	   
		}
	}
	
	//echo count($data);	
	//exit;
		
	return $data;
}


//récupérer les dernier numéro de relevés (pour les amendés XML)
function recup_dern_no_releve($annee)
{
	global $sigare;
	
		//récupérer les dernier relevés émis
		$sql = "SELECT distinct cdperm,no_seq_releve_qc
			FROM t2202a_releve
			WHERE annee = ".$annee."
				  AND type_releve IN ('O','A')
				  AND date_xml!=''
			ORDER BY cdperm,no_seq DESC";
		//echo $sql."\n\n";
		$sigare->executeSql($sql);

		while($sigare->recordSuivant())
		{
			$cdperm = $sigare->Record["cdperm"];

			if($data[$cdperm] == "")
				$data[$cdperm] = $sigare->Record["no_seq_releve_qc"];
		}
	
	return $data;
}

//Mettre à jour la date_xml
function update_date_xml($releve)
{	
	global $sigare,$t2;
	
	if($t2 != "")
	{
		//date actuel
		$date_xml = mettre_date_format_vx(date("Y-m-d")) ." ". date("H:i:s");
		
		//maj date xml
		$sql = "UPDATE t2202a_releve 
		          SET date_xml='".$date_xml."'
		          WHERE cdperm = '". $releve["cdperm"] ."'
		            AND annee = '". $releve["annee"] ."'
		            AND no_seq = '". $releve["no_seq"] ."'";
		          
		//echo $sql."\n\n";
		$sigare->executeSql($sql);
	}
	
	return $date_xml;
}

//Mettre à jour la date_pdf
function update_date_pdf()
{	
	global $sigare,$t2;
	
	if($t2 != "")
	{
		//date actuel
		$date_pdf = mettre_date_format_vx(date("Y-m-d")) ." ". date("H:i:s");
		
		//maj
		$sql = "UPDATE t2202a_releve r
			FROM session.".$t2." t2
		          SET date_pdf='".$date_pdf."'
		          WHERE r.cdperm = t2.cdperm 
		          AND r.annee = t2.annee 
		          AND r.no_seq = t2.no_seq";
		//echo $sql."\n\n";
		$sigare->executeSql($sql);
	}
	
	return $date_pdf;
}

//Suivi du MRQ
function creer_suivi_mrq($date_xml,$xml_file, $no_file)
{
	global $sigare;
	
	$sql = "INSERT INTO t2202a_suivi_mrq (cdperm,annee,no_seq,date_xml,statut,nom_fichier_xml, no_file)
	          SELECT cdperm,annee,no_seq,date_xml,
	                 '0' as statut,'".eregi_replace(".xml","",$xml_file)."' as nom_fichier_xml, '". $no_file ."' as no_file  
	          FROM t2202a_releve
	          WHERE date_xml='".$date_xml."'";
	//echo $sql."\n\n";
	$sigare->executeSql($sql);
}

function update_suivi_mrq($xml_file)
{
	global $sigare;
	
	$sql = "UPDATE t2202a_suivi_mrq SET statut=1 WHERE nom_fichier_xml='".eregi_replace(".xml","",$xml_file)."'";
	//echo $sql."\n\n";
	$sigare->executeSql($sql);
}

//numéro séquentiel xml
function recup_seq_xml($annee)
{
	global $sigare;
	
	$seq = 0;
	
	$sql = "SELECT no_fichier_xml 
	        FROM t2202a_parametres
	        WHERE annee = '".$annee."'";

	$sigare->executeSql($sql);
	
	if($sigare->recordSuivant())
		$seq = $sigare->Record["no_fichier_xml"];
	
	return $seq;
}

//incrémente no_seq xml
function increment_seq_xml($annee)
{
	global $sigare;
	
	$sql = "UPDATE t2202a_parametres
	        SET no_fichier_xml = no_fichier_xml + 1
	        WHERE annee = '".$annee."'";

	$sigare->executeSql($sql);
}

//type de génération
function type_generation($args)
{
	$generation = "";
	
	//vérifier si la date est inférieur à 2008 (on fesait pas de xml avant)
	$old = false;
	if($args["annee"] != "%" && $args["annee"] < "2008")
		$old = true;
	
	//fichier data pour planetpress
	if($args["pdf"])
		$generation = " r.date_pdf = '' ";
		
	//fichier xml
	if($args["xml"] && !$old)
		$generation = " r.date_xml = '' AND r.date_approb_mrq = '' ";
	
	return $generation;
}

//type d'envoi pour les requêtes
function type_envoi($type_envoi)
{
	$condition = "";
	switch($type_envoi)
	{
		//originaux
		case 1 : $condition = " r.no_seq = 1 AND r.type_releve ='O' ";
		break;
		//amendés
		case 4 : $condition = " r.type_releve ='A' ";
		break;
	}
	return $condition;
}

//creation du fichier de data pour planetpress
function data_file_releves($releves, $label)
{	
	Global $path_file,$if_dev;
	
	// La date des relevés créer
	$dateReleve = date("Ymd_His");
	
	// Nouvelle Instance de la classe XMLWriter
  $xw = new xmlWriter();

  // Nouveau XMLWriter en mémoire
  $xw->openMemory();

  // Indentation
  $xw->setIndent(true);
  $xw->setIndentString(' ');

  //Créer le document XML
  $xw->startDocument('1.0');

  $xw->startElement('DataPlanetPress'); // <DataPlanetPress>

		foreach($releves as $releve1)
		{
			foreach($releve1 as $releve) 
			{		
				$xml_nom_file = $dateReleve ."_Releves_". $releve["annee"]. $label .".xml";
				$xml_file = $path_file.$xml_nom_file;
				$xw->startElement('T2202'); // <T2202>
				$xw->writeElement ('environnement',"PROD");
				$xw->writeElement ('date_jour',date("Y-m-d"));
				//Adresse électronique
				$xw->writeElement ('adresse_cour',$releve["adresse_cour"]);
				//CDPERM
				$xw->writeElement ('cdperm',$releve["cdperm"]);
				//Année imposition
				$xw->writeElement ('annee',$releve["annee"]);
				$xw->writeElement ('no_seq',$releve["no_seq"]);
				//Montant étude post-secondaires
				$xw->writeElement ('mnt_post_sec',str_pad(number_format($releve["mnt_post_sec"], 2, '.', ' '), 9, " ", STR_PAD_LEFT));
				//type de relevé
				if($releve["type_releve"] == "A" || $test == "A")
					$xw->writeElement ('type_releve',"AMENDE");
				else if($releve["type_releve"] == "D" || $test == "D")
					$xw->writeElement ('type_releve',"ANNULE");
		      else
		      	$xw->writeElement ('type_releve',"OFFICIEL");
				//Nom
				$xw->writeElement ('nom',$releve["nom_etud"].", ".$releve["prenom_etud"]);
				//Adresse
				$xw->writeElement ('adresse',$releve["adr_etud_1"]."|".($releve["adr_etud_0"] != "" ? $releve["adr_etud_0"]."|" : "" ).$releve["adr_etud_2"]." ".$releve["adr_etud_3"]." ".$releve["code_pos_etud"]);
				//Frais scolarité
				$xw->writeElement ('recu_emis_total',str_pad(number_format($releve["recu_emis_total"], 2, '.', ' '), 9, " ", STR_PAD_LEFT));
				//nas
				$xw->writeElement ('nas',$releve["no_ass_soc_etud"]);
				//Don
				$xw->writeElement ('don',"108161126RR0001");
				if($releve["mont_don"] > 0)
					$xw->writeElement ('mont_don',str_pad(number_format($releve["mont_don"], 2, '.', ' '), 5, " ", STR_PAD_LEFT));
				else
					$xw->writeElement ('mont_don',"s/o");
				//Programmes
				$xw->writeElement ('code_prog',$releve["code_prog"]." - ".$releve["nom_long_pro"]);
				//trimestre 1
				$compteur_trimestre = 0;
				if(($releve["de_mois_1"] != "" && $releve["de_mois_1"] != "0") && ($releve["a_mois_1"] != "" && $releve["a_mois_1"] != "0"))
				{
					$compteur_trimestre++;
					$xw->startElement('trimestre'.$compteur_trimestre);
						$xw->writeElement ('annee',$releve["annee"]);
						$xw->writeElement ('de_mois_'.$compteur_trimestre,$releve["de_mois_1"]);
						$xw->writeElement ('a_mois_'.$compteur_trimestre,$releve["a_mois_1"]);
						$xw->writeElement ('recu_emis_'.$compteur_trimestre,str_pad(number_format($releve["recu_emis_1"], 2, '.', ' '), 9, " ", STR_PAD_LEFT));
						$xw->writeElement ('nbr_mois_tpa_'.$compteur_trimestre,str_pad($releve["nbr_mois_tpa_1"], 2, "0", STR_PAD_LEFT));
						$xw->writeElement ('nbr_mois_tpl_'.$compteur_trimestre,str_pad($releve["nbr_mois_tpl_1"], 2, "0", STR_PAD_LEFT));
					$xw->endElement();
				}
				//trimestre 2
				if(($releve["de_mois_2"] != "" && $releve["de_mois_2"] != "0") && ($releve["a_mois_2"] != "" && $releve["a_mois_2"] != "0"))
				{
					$compteur_trimestre++;
					$xw->startElement('trimestre'.$compteur_trimestre);
						$xw->writeElement ('annee',$releve["annee"]);
						$xw->writeElement ('de_mois_'.$compteur_trimestre,$releve["de_mois_2"]);
						$xw->writeElement ('a_mois_'.$compteur_trimestre,$releve["a_mois_2"]);
						$xw->writeElement ('recu_emis_'.$compteur_trimestre,str_pad(number_format($releve["recu_emis_2"], 2, '.', ' '), 9, " ", STR_PAD_LEFT));
						$xw->writeElement ('nbr_mois_tpa_'.$compteur_trimestre,str_pad($releve["nbr_mois_tpa_2"], 2, "0", STR_PAD_LEFT));
						$xw->writeElement ('nbr_mois_tpl_'.$compteur_trimestre,str_pad($releve["nbr_mois_tpl_2"], 2, "0", STR_PAD_LEFT));
					$xw->endElement();
					}
				//trimestre 3
				if(($releve["de_mois_3"] != "" && $releve["de_mois_3"] != "0") && ($releve["a_mois_3"] != "" && $releve["a_mois_3"] != "0"))
				{
					$compteur_trimestre++;
					$xw->startElement('trimestre'.$compteur_trimestre); 
						$xw->writeElement ('annee',$releve["annee"]);
						$xw->writeElement ('de_mois_'.$compteur_trimestre,$releve["de_mois_3"]);
						$xw->writeElement ('a_mois_'.$compteur_trimestre,$releve["a_mois_3"]);
						$xw->writeElement ('recu_emis_'.$compteur_trimestre,str_pad(number_format($releve["recu_emis_3"], 2, '.', ' '), 9, " ", STR_PAD_LEFT));
						$xw->writeElement ('nbr_mois_tpa_'.$compteur_trimestre,str_pad($releve["nbr_mois_tpa_3"], 2, "0", STR_PAD_LEFT));
						$xw->writeElement ('nbr_mois_tpl_'.$compteur_trimestre,str_pad($releve["nbr_mois_tpl_3"], 2, "0", STR_PAD_LEFT));
					$xw->endElement();
				}
				//total temp partiel et plein
				$xw->writeElement ('nbr_mois_tpa_total',str_pad($releve["nbr_mois_tpa_total"], 2, "0", STR_PAD_LEFT));
				$xw->writeElement ('nbr_mois_tpl_total',str_pad($releve["nbr_mois_tpl_total"], 2, "0", STR_PAD_LEFT));
	
				//No relevé 8
				if($releve["no_seq_releve_qc"] > 0)
				{
					$no_releve = "00".$releve["no_seq_releve_qc"];
					$xw->writeElement ('no_seq_releve_qc',substr($no_releve,0,3)." ".substr($no_releve,3,3)." ".substr($no_releve,6));
				}
				//Assurance Maladie
				if($releve["mont_assur_mal"] > 0)
					$xw->writeElement ('mont_assur_mal',str_pad(number_format($releve["mont_assur_mal"], 2, '.', ' '), 9, " ", STR_PAD_LEFT));
				else
					$xw->writeElement ('mont_assur_mal',"s/o");
				// Dernier numéro relevé si Amende
				if($releve["type_releve"] == "A" || $test == "A" || $releve["type_releve"] == "D" || $test == "D")
				{
					$dern_releves = recup_dern_no_releve($releve["annee"]);
						
					$cdperm = $releve["cdperm"];
					
					$xw->writeElement ('dern_releves',"00".substr($dern_releves[$cdperm],0,1)." ".substr($dern_releves[$cdperm],1,3)." ".substr($dern_releves[$cdperm],4));
				}
				else
					$xw->writeElement ('dern_releves',"");
						
				  // Pour Année 2013 on ajoute la case B1 et B2
				if($releve["annee"] == "2013")
					{
						$xw->writeElement ('recu_emis_1',str_pad(number_format($releve["recu_emis_1"], 2, '.', ' '), 9, " ", STR_PAD_LEFT));
						$xw->writeElement ('recu_emis_2',str_pad(number_format(($releve["recu_emis_2"]+$releve["recu_emis_3"]), 2, '.',' '), 9, " ", STR_PAD_LEFT));
					}
				  else
					{
						$xw->writeElement ('recu_emis_1',str_pad(number_format(($releve["recu_emis_1"]+$releve["recu_emis_2"]+$releve["recu_emis_3"]), 2, '.',' '), 9, " ", STR_PAD_LEFT));
					}
				$xw->endElement(); // <T2202>
			}
		}
		
	$xw->endElement(); // <DataPlanetPress>  

  //Fin du document XML
  $xw->endDocument();

  //Créer le fichier
  $xml = $xw->flush();
  $xml = str_ireplace("<?xml version=\"1.0\"?>","<?xml version=\"1.0\" encoding=\"ISO-8859-1\"?>",$xml); //corriger le bug iso-8859-1 de la class xmlwriter
	file_put_contents($xml_file,$xml);			

	$dataFiles[$releve["annee"]][0] = $xml_file;
	
	return $dataFiles;
}

//creation du fichier XML
function xml_rl8($releves,$type_envoi)
{
	global $xw, $path_file;
 	foreach($releves as $annee => $releve1)
	{
        $nb_releves = 0;

        //récupérer les dernier # de relevés
        if($type_envoi == "4" || $type_envoi == "3")
            $dern_releves = recup_dern_no_releve($annee);
    
        $nb_releves = count($releve1);
        $max_releve = count($releve1);

        if($nb_releves > 0)
        {
            $ct_releves = 0;
            $noFile = 1;
            $listeCas0 = "";
            foreach($releve1 as $releve) {
                $compteurReleve++;
                if($ct_releves % 1000 == 0) {
                    $seq_data = "File". ($noFile++);
                    $no_seq = recup_seq_xml($annee);

                    $xml_nom_file = "MRQ_".$annee."_004363".str_pad($no_seq, 3, "0", STR_PAD_LEFT)."_". $seq_data .".xml";

                    $xml_file = $path_file.$xml_nom_file;

                    // Nouvelle Instance de la classe XMLWriter
                    $xw = new xmlWriter();

                    // Nouveau XMLWriter en mémoire
                    $xw->openMemory();

                    // Indentation
                    $xw->setIndent(true);
                    $xw->setIndentString(' ');

                    //Créer le document XML
                    $xw->startDocument('1.0');
                    //$xw->startDocument('1.0','ISO-8859-1');

                    $xw->startElement('Transmission'); // <Transmission >
                    $xw->writeAttribute('VersionSchema', get_shema($annee));
                    $xw->writeAttribute('xmlns', 'http://www.mrq.gouv.qc.ca/T5');

                    //FICHE DE PRODUCTION
                    $xw->startElement('P'); // <P>
                    $xw->writeElement ('Annee', $annee);									//2011 ou 2012
                    if($test == "R") 
                        $xw->writeElement ('TypeEnvoi',1);
                    else if($test == "A") 
                        $xw->writeElement ('TypeEnvoi',4);
                    else if($test == "D") 
                        $xw->writeElement ('TypeEnvoi',6);
                    else 
                        $xw->writeElement ('TypeEnvoi',$type_envoi);								//1 2 3 4 5 6 7 8						
					
					if($annee <= 2018) // balise avant 2019	pour les amendés				
						$xw->writeElement ('Provenance','C');
					
                    $xw->startElement('Preparateur'); // <Preparateur>
                    if($test)
                        $xw->writeElement ('No','NP088880');
                    else
                        $xw->writeElement ('No','NP004363');
                    $xw->writeElement ('Type','1');										// 1 2 3 (Facultatif)
                    $xw->writeElement ('Nom1','Université du Québec');
                    $xw->writeElement ('Nom2','à Chicoutimi');
                    $xw->startElement('Adresse'); // <Adresse>
                    $xw->writeElement ('Ligne1','555 Boulevard de l\'Université');
                    $xw->writeElement ('Ville','Chicoutimi');
                    $xw->writeElement ('Province','Québec');
                    $xw->writeElement ('CodePostal','G7H2B1');
                    $xw->endElement(); // </Adresse>
                    $xw->endElement(); // </Preparateur>
                    $xw->startElement('Informatique'); // <Informatique>
                    $xw->writeElement ('Nom','Kevin Tremblay');
                    $xw->writeElement ('IndRegional','418');
                    $xw->writeElement ('Tel','545-5011');
                    $xw->writeElement ('PosteTel','2393');
                    $xw->writeElement ('Langue','F');
                    $xw->endElement(); // </Informatique>
                    $xw->startElement('Comptabilite'); // <Comptabilite>
                    $xw->writeElement ('Nom','Sophie Boily');
                    $xw->writeElement ('IndRegional','418');
                    $xw->writeElement ('Tel','545-5011');
                    $xw->writeElement ('PosteTel','2124');
                    $xw->writeElement ('Langue','F');
                    $xw->endElement(); // </Comptabilite>
                    $xw->writeElement ('NoCertification',get_no_certification($annee,$type_envoi));

                    if($annee >= 2010) //balises à partir du shémas 2010.1
                    {
                        //$xw->writeElement ('NomLogiciel',''); //facultatif
                        //$xw->writeElement ('VersionLogiciel',''); //facultatif
                        $xw->writeElement ('CourrielResponsable','support_finances@uqac.ca');
                        $xw->writeElement ('CourrielLangue','F');
                    }
                    
                    if($annee >= 2014) // Nouvelle balises a partir du shémas 2014.1
                    {
                        $xw->writeElement ('IdPartenaireReleves','00000000000003F2');
                        $xw->writeElement ('IdProduitReleves','0000000000001536');
                        if($test)
                            $xw->writeElement ('NoCasEssai',$casEssai);
                    }

                    $xw->endElement(); // </P>

                    //RELEVÉS 8
                    $xw->startElement('Groupe08'); // </Groupe08>
                }

                //FICHE DES RELEVÉS 8 ORIGINAUX
                if($releve["type_releve"] == "O" || $test == "R")
                {	
                    $nb_releve++;

                    if($test) {
                        $noSeqRQ++;
                        $releve["no_seq_releve_qc"] = (string)$noSeqRQ . (string)($noSeqRQ % 7);
                    }
                    
                    // On affiche pas dans le XML les cas ou la CASE A et la case B sont a 0
                    if($releve["mnt_post_sec"] != 0 || $releve["recu_emis_total"] != 0) {
                        $xw->startElement('R'); // <R>
                        xml_rl8_etudiant($releve);
                        xml_rl8_adresse($releve);
                        xml_rl8_montants($releve);
                        $xw->endElement(); // </R>
                    }
                    else {
                        $listeCas0 .= $releve["cdperm"] ."\n";
                        $nb_releves--;
                        $nb_releve--;
                        $ct_releves--;
                    }
                }

                //FICHE DES RELEVÉS 8 MODIFIÉS
                if($releve["type_releve"] == "A" || $test == "A") {
                    $nb_releve++;
                    $cdperm = $releve["cdperm"];
                    
                    if($test) {
                        $noSeqRQ++;
                        $noTmp = $noSeqRQ + $max_releve;
                        $releve["no_seq_releve_qc"] = (string)($noTmp) . (string)($noTmp % 7);
                        $dern_releves[$cdperm] = (string)$noSeqRQ . (string)($noSeqRQ % 7);
                    }
                 
                    // On affiche pas dans le XML les cas ou la CASE A et la case B sont a 0
                    if($releve["mnt_post_sec"] != 0 || $releve["recu_emis_total"] != 0) {
                       
                        $xw->startElement('A'); // <A>
                        xml_rl8_etudiant($releve);
                        xml_rl8_adresse($releve);
                        xml_rl8_montants($releve);
                        $xw->writeElement ('NoReleveDerniereTrans',"00".$dern_releves[$cdperm]);
                        $xw->endElement(); // </A>
                    }
                    else {
                        $listeCas0 .= $releve["cdperm"] ."\n";
                        $nb_releves--;
                        $nb_releve--;
                        $ct_releves--;
                    }
                }

                //FICHE DES RELEVÉS 8 ANNULÉS
                if($test == "D") {
                    $noSeqRQ++;
                    $noTmp = $noSeqRQ + $max_releve;
                    $releve["no_seq_releve_qc"] = (string)($noTmp) . (string)($noTmp % 7);
                 
                    $nb_releve++;
                    $xw->startElement('D'); // <D>
                    xml_rl8_etudiant($releve);
                    $xw->endElement(); // </D>	
                }

                $ct_releves++;

                //Ajouter la date
                $date_xml = update_date_xml($releve);

                if($ct_releves % 1000 == 0 || $ct_releves == $nb_releves) {
                    //FICHE DES TOTAUX DES RELEVÉS 8
                    $xw->startElement('T'); // <T>
                    $xw->writeElement ('Annee',$annee);
                    $xw->writeElement ('NbReleves',$nb_releve);
                    $xw->startElement('EtablissementEnseignement'); // <EtablissementEnseignement>
                    $xw->writeElement ('Code','978003');
                    $xw->writeElement ('Nom1','Université du Québec');
                    $xw->writeElement ('Nom2','à Chicoutimi');
                    $xw->startElement('Adresse'); // <Adresse>
                    $xw->writeElement ('Ligne1','555 Boulevard de l\'Université');
                    $xw->writeElement ('Ville','Chicoutimi');
                    $xw->writeElement ('Province','Québec');
                    $xw->writeElement ('CodePostal','G7H2B1');
                    $xw->endElement(); // </Adresse>
                    $xw->endElement(); // </EtablissementEnseignement>
                    $xw->endElement(); // </T>

                    $xw->endElement(); // </Groupe08>

                    $xw->endElement(); // </Transmission>

                    //Fin du document XML
                    $xw->endDocument();

                    //Créer le fichier
                    $xml = $xw->flush();

                    $xml = str_ireplace("<?xml version=\"1.0\"?>","<?xml version=\"1.0\" encoding=\"ISO-8859-1\"?>",$xml); //corriger le bug iso-8859-1 de la class xmlwriter
                    
                    if($annee >= 2008)
                        file_put_contents($xml_file,$xml);

                    if($test == null)
                    {	
                        //suivi
                        if($date_xml != "")
                        {
                            creer_suivi_mrq($date_xml,$xml_nom_file,$noFile); //garder un suivi des fichier xml
                        }
                    }
                }
            }
		}
             
		increment_seq_xml($annee);
		if($listeCas0 != "")
			sendErreur("Voici la liste des Cas 0: \n\n");

	}
	
	return $nb_releves;
}

//xml releve 8 étudiant
function xml_rl8_etudiant($releve)
{	
	global $xw;
	
	$xw->writeElement ('Annee',$releve["annee"]);
	$xw->writeElement ('NoReleve',"00".$releve["no_seq_releve_qc"]); //ajouter 00 au début
	$xw->startElement('Etudiant'); // <Etudiant>
	$xw->writeElement ('NAS',$releve["no_ass_soc_etud"]);
	
	$xw->writeElement ('CodePermanent',$releve["cdperm"]);
	$xw->writeElement ('NomFamille',$releve["nom_etud"]);
	$xw->writeElement ('Prenom',$releve["prenom_etud"]);
	$xw->endElement(); // </Etudiant>
}

//xml releve 8 adresse
function xml_rl8_adresse($releve)
{
	global $xw;
	
	$xw->startElement('Adresse'); // <Adresse>
	
	if($releve["adr_etud_1"] != "")
		$xw->writeElement ('Ligne1',$releve["adr_etud_1"]);
	
	if($releve["adr_etud_0"] != "")
	{
		if($releve["adr_etud_1"] != "")
			$xw->writeElement ('Ligne2',$releve["adr_etud_0"]);
		else
			$xw->writeElement ('Ligne1',$releve["adr_etud_0"]);
	}

	// Ajouter la valeur non définit lorsqu'il manque une valeur a l'adresse et envoyer un message d'erreur
	if($releve["adr_etud_1"] == "" && $releve["adr_etud_0"] == "") {
		$xw->writeElement ('Ligne1',"Non définie");
		sendErreur("Attention, l'étudiant ". $releve["cdperm"] ." a une adresse Non définie.");
	}
	
	// Ajouter la valeur non définit lorsqu'il manque une valeur a l'adresse et envoyer un message d'erreur
	if(trim($releve["adr_etud_3"]) == "") {
		$releve["adr_etud_3"] = "Non définie";
		//sendErreur("Attention, l'étudiant ". $releve["cdperm"] ." a une province Non définie.");
	}
	
	$xw->writeElement ('Ville',$releve["adr_etud_2"]);
	$xw->writeElement ('Province',SubStr($releve["adr_etud_3"],0,20));  //Longueur maximum doit être 20, la table en contient 24.
	$xw->writeElement ('CodePostal',$releve["code_pos_etud"]);
	$xw->endElement(); // </Adresse>
}

//xml releve 8 montants
function xml_rl8_montants($releve)
{
	global $xw;
	
	$xw->startElement('Montants'); // <Montants>
	$xw->writeElement ('A_EtudesPostSecondaires',number_format($releve["mnt_post_sec"], 2, '.',''));
    
    /* 
     * Modification en 2013
     * A partir de la session 20132, mettre les recus dans la case B2
     */
    if($releve["annee"] < 2013)
        $xw->writeElement ('B_FraisScolarite',number_format($releve["recu_emis_total"], 2, '.',''));
    elseif($releve["annee"] == 2013) {
        $xw->writeElement ('B1_FraisScolariteOuExamen20',number_format($releve["recu_emis_1"], 2, '.',''));
        $xw->writeElement ('B2_FraisScolariteOuExamen8',number_format(($releve["recu_emis_2"]+$releve["recu_emis_3"]), 2, '.',''));
    }
    else
        $xw->writeElement ('B_FraisScolariteOuExamen',number_format($releve["recu_emis_total"], 2, '.',''));
        
	$xw->writeElement ('C_Dons',number_format($releve["mont_don"], 2, '.',''));
	$xw->endElement(); // </Montants>
}



//récupérer le numero du shéma
function get_shema($annee)
{
	$shema = "";
	
	switch($annee)
	{
		case 2024 : $shema = "2024.1";
		break;
		case 2023 : $shema = "2023.1";
		break;
		case 2022 : $shema = "2022.1";
		break;
		case 2021 : $shema = "2021.1";
		break;
		case 2020 : $shema = "2020.1";
		break;
		case 2019 : $shema = "2019.1";
		break;
		case 2018 : $shema = "2018.1";
		break;
		case 2017 : $shema = "2017.2";
		break;
		case 2016 : $shema = "2016.1";
		break;	
		case 2015 : $shema = "2015.1";
		break;
		case 2014 : $shema = "2014.1";
		break;
		case 2013 : $shema = "2013.1";
		break;
		case 2012 : $shema = "2012.1";
		break;
		case 2011 : $shema = "2011.1";
		break;
		case 2010 : $shema = "2010.1";
		break;
		case 2009 : $shema = "2009.1.1";
		break;
		case 2008 : $shema = "2008.1";
		break;
	}
	
	
	return $shema;
}

//récupérer le numero du shéma
function get_no_certification($annee,$type_envoi)
{
    /* $type_envoi: 3 == TEST */
    
	$no_cert = "";
	
	switch($annee)
	{	
		case 2024 : if ($type_envoi == 3)
				 $no_cert = "RQ-24-99-999";
			 	else
				 $no_cert = "RQ-24-08-021";
				break;
		case 2023 : if ($type_envoi == 3)
				 $no_cert = "RQ-22-99-999";
			 	else
				 $no_cert = "RQ-23-08-024";
				break;
		case 2022 : if ($type_envoi == 3)
				 $no_cert = "RQ-22-99-999";
			 	else
				 $no_cert = "RQ-22-08-016";
				break;			
		case 2021 : if ($type_envoi == 3)
				 $no_cert = "RQ-21-99-999";
			 	else
				 $no_cert = "RQ-21-08-020";
				break;
		case 2020 : if ($type_envoi == 3)
				 $no_cert = "RQ-20-99-999";
			 	else
				 $no_cert = "RQ-20-08-020";
				break;
		case 2019 : if ($type_envoi == 3)
				 $no_cert = "RQ-19-99-999";
			    else
				 $no_cert = "RQ-19-08-020";
				break;
		case 2018 : if ($type_envoi == 3)
				 $no_cert = "RQ-18-99-999";
			    else
				 $no_cert = "RQ-18-08-027";
				break;
		case 2017 : if ($type_envoi == 3)
				 $no_cert = "RQ-17-99-999";
			    else
				 $no_cert = "RQ-17-08-035";
				break;
		case 2016 : if ($type_envoi == 3)
				 $no_cert = "RQ-16-99-999";
			    else
				 $no_cert = "RQ-16-08-025";
				break;
		case 2015 : if ($type_envoi == 3)
				 $no_cert = "RQ-15-99-999";
			    else
				 $no_cert = "RQ-15-08-026";
				break;
		case 2014 : if ($type_envoi == 3)
				 $no_cert = "RQ-14-99-999";
			    else
				 $no_cert = "RQ-14-08-021";
				break;
		case 2013 : if ($type_envoi == 3)
				 $no_cert = "RQ-13-99-999";
			    else
				 $no_cert = "RQ-13-08-028";
				break;
		case 2012 : if ($type_envoi == 3)
				 $no_cert = "RQ-12-99-999";
			    else
				 $no_cert = "RQ-12-08-026";
				break;
		case 2011 : if ($type_envoi == 3)
				 $no_cert = "RQ-11-99-999";
			    else
				 $no_cert = "RQ-11-08-026";
				break;
				
		case 2010 : if ($type_envoi == 3)
				$no_cert = "RQ-10-99-999";
			    else
				$no_cert = "RQ-10-08-019";
			    break;
		case 2009 : if ($type_envoi == 3)
				$no_cert = "RQ-09-99-999";
			    else
				$no_cert = "RQ-09-08-025";
			    break;
		case 2008 : if ($type_envoi == 3)
				$no_cert = "RQ-08-99-999";
			    else
				$no_cert = "RQ-08-08-014";
			    break;
	}
	
	return $no_cert;
}

// fonction permettant d'envoyer une erreur par courriel
function sendErreur($msg) {
	Global $mail_result_xml,$mail_result_sender;
	
	$sujet = "Message de T2202a Relevé 8";
	$message = $msg;
	
	//mail($mail_result_xml,$sujet,$message,'From: '.$mail_result_sender);
}

function valideNAS($nas, $cdperm) {
	if($nas == "999999999" or trim($nas) == '')
		$nas = "000000000";

	if($nas != "000000000")
	{
		$num[0] = (substr($nas, 0, 1) * 1);
		$num[1] = (substr($nas, 1, 1) * 2);
		$num[2] = (substr($nas, 2, 1) * 1);
		$num[3] = (substr($nas, 3, 1) * 2);
		$num[4] = (substr($nas, 4, 1) * 1);
		$num[5] = (substr($nas, 5, 1) * 2);
		$num[6] = (substr($nas, 6, 1) * 1);
		$num[7] = (substr($nas, 7, 1) * 2);
		$num[8] = (substr($nas, 8, 1) * 1);
	
		$somme = 0;
		foreach($num as $no=>$chiffre) {
			if($chiffre > 9)
				$chiffre = substr($chiffre, 0, 1) + substr($chiffre, 1, 1);
			$somme += $chiffre;
		}
	
		if($somme % 10 == 0)
			return $nas;
		else {
			sendErreur("Attention le NAS de l'étudiant ". $cdperm ." est invalide, veuillez le vérifier et le modifier manuellement");
			return "000000000";
		}	
	}
	else
		return $nas;
}

function sql_insert_array($table, $data) {
	Global $sigare;
	foreach ($data as $field=>$value) {
		$fields[] = "" . $field . "";
		if(is_float($value))
			$value = number_format($value, 2, '.','');
		$values[] = "'". str_replace("'", "''", $value) ."'";
	}

	$field_list = join(',', $fields);
	$value_list = join(', ', $values);

	$query = "INSERT INTO " . $table . " (" . $field_list . ") VALUES (" . $value_list . ")";

	return $query;
}


// Transformer une date julienne aaaa-mm-jj a mm-jj-aaaa pour conversion sur le VX
function mettre_date_format_vx($ladate) {
	//Pour changer le format de la date de aaaa-mm-jj à mm-jj-aaaa
	if (substr($ladate,2,1) == "-" or substr($ladate,2,1) == "/")
	{
		// Remplace les "/" par "-"
		if (substr($ladate,4,1) == "/")
			$ladate = str_replace("/","-",$ladate);
	}
	
	list($an,$mois,$jour) = split("-",$ladate);
	$datejulienne = $mois ."-". $jour ."-". $an;
	
	return $datejulienne;
}
?>
