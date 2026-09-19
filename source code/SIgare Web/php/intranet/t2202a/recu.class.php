<?php
class recu {
	private $sigare;			// Link vers la connection Sigare
	
	public $cdperm;				// Code permanent
	public $annee;				// Année courante du relevé

	private $dernierReleve;		// Le derniere releve d'impots de l'étudiants
	private $infoEtudiant;		// Tableau contenant les informations de la table etudiant pour l'étudiant concerner
	private $bilanFinancier;	// Tableau contenant les informations du bilan financier de l'étudiant pour toutes les sessions concernées
	private $bilanAcademique;	// Tableau contenant les informations du bilan académique de l'étudiant pour les sessions concernées
	private $detailChargeFin;	// Tableau contenant les informations sur les transactions financieres de l'étudiant pour toutes les sessions concernées
	private $transactionFinanciere;	// Tableau contenant toutes les transactions financieres d'un étudiant pour une session

	private $somme;				// Tableau contenant la somme des bilans
	private $bilanImpots;		// Tableau contenant tous les calculs pour les relevés d'un étudiant
	
	/* Class permettant de calculer tous les montants du recu d'un étudiant pour une année donnée
	 * 
	 * @global type $sigare
	 * @param type $recu */
	function __construct($type_recu, $cdperm, $annee=null) {
		// On fait le lien vers la connection Sigare
		Global $sigare;

		$this->sigare			= $sigare;
		
		$this->type_recu		= $type_recu;	// Recu Officiel ou Amendé
		$this->cdperm			= $cdperm;		// Code permanent du recu
		$this->annee			= $annee;		// Annee d'imposition du recu
	}
	
	/* Fonction principal de la class permettant de générer le recu */
	public function calculRecu() {
		ini_set('max_execution_time', '1000');
		
		// Recherche du dernier relevé de l'étudiant pour l'année demandé
		$this->dernierReleve = $this->getDernierReleve($this->cdperm, $this->annee);
		
		// Recherche des informations de l'étudiant
		$this->infoEtudiant = $this->getInfoEtudiant($this->cdperm);
		
		// Recherche du bilan académique de l'étudiant pour les sessions
		$this->bilanAcademique = $this->getBilanAcademique($this->cdperm, $this->annee);
	
		// Recherche du bilan financier de l'étudiant
		$this->bilanFinancier = $this->getBilanFinancier($this->cdperm);
		
		// Recherche des charges financieres de l'étudiant
		$this->detailChargeFin = $this->getDetailChargeFin($this->cdperm);
		
		// Recherche de toutes les transactions financieres de l'étudiant
		$this->transactionFinanciere = $this->getTransactionFinanciere($this->cdperm);
		
		// On initialise les calculs du bilanImpots
		$this->calculBilanImpots();
		
		// On traite les trasactions financieres de l'étudiant pour chaque bilan d'impots
		$this->calculTransaction();
		
		// Calcul final pour les bilans d'impots
		$this->calculFinal();
		
		// Valide recu
		$this->valideRecu($this->type_recu, $this->annee);
		
		// Destrution des variables
		$this->unsetVariable();
	}
	/**Recherche du dernier relevé d'impot de l'étudiant
	 * @return type */
	private function getDernierReleve($cdperm, $annee) {
		if($annee == null)
			$annee = "%";
		
		$sql = "SELECT * 
				FROM t2202a_releve 
				WHERE 
					cdperm = '". $cdperm."' AND
					annee LIKE '". $annee ."'
				ORDER BY date_generation DESC;
				";
		$this->sigare->executeSql($sql);
		while($this->sigare->recordSuivant()) {	
			return $this->sigare->Record;
		}
		
		return NULL;
	}
	/**Fonction retournant les informations de l'étudiant de la table etudiant  
	 * 
	 * @return array Retourne un tableau contenant les informations de l'étudiant */
	private function getInfoEtudiant($cdperm) {
		$sql = "SELECT * FROM etudiant WHERE cdperm = '". $cdperm ."'";
		
		$this->sigare->executeSql($sql);
		while($this->sigare->recordSuivant()) {		
			return $this->sigare->Record;
		}	
		
		return NULL;
	}
	/**Fonction retournant tous les bilans academique de l'étudiant 
	 * 
	 * @return array Retourne un tableau contenant les bilans financier de l'étudiant */
	private function getBilanAcademique($cdperm, $annee) {
		if($annee == null)
			$annee = "%";
		
		$sql = "SELECT * FROM bilan_sess_prog
				WHERE cdperm = '". $cdperm ."' AND left(no_session,4) LIKE '". $annee ."'
				ORDER BY no_session";
		$this->sigare->executeSql($sql);
		
		$bilanAcademique = NULL;
		while($this->sigare->recordSuivant()) {	
            $bilanAcademique[$this->sigare->Record["no_session"]][$this->sigare->Record["code_prog"]] = $this->sigare->Record;
		}
		
		return $bilanAcademique;
	}
	/**Fonction retournant tous les bilans financiés de l'étudiant
	 * Recherche les bilan de la table bilan_sess_fin
	 * 
	 * @return array Retourne un tableau contenant les bilans financier de l'étudiant */
	private function getBilanFinancier($cdperm) {
		$sql = "SELECT * FROM bilan_sess_fin 
				WHERE cdperm = '". $cdperm ."'
				ORDER BY no_session";
		$this->sigare->executeSql($sql);
		
		$bilanFin = NULL;
		while($this->sigare->recordSuivant()) {	
            $bilanFin[$this->sigare->Record["no_session"]] = $this->sigare->Record;
		}
		
		return $bilanFin;
	}
	/**Retourne toutes les charges financieres de l'étudiant pour chaque session affectée pour les sessions plus grande 
	 * que la plus petite session affectée. Recherche les bilan de la table detail_charge_fin
	 * 
	 * @return array Retourne un tableau contenant tous les charges financieres pour chaque session affectées */
	private function getDetailChargeFin($cdperm) {
		$sql = "SELECT * FROM detail_charge_fin
				WHERE cdperm = '". $cdperm ."'
				ORDER BY no_session";
		$this->sigare->executeSql($sql);
		
		$chargeFin = NULL;
		while($this->sigare->recordSuivant()) {	
            $chargeFin[$this->sigare->Record["no_session"]][$this->sigare->Record["code_frais_fin"]] = $this->sigare->Record;
		}
		
		return $chargeFin;
	}
	/**Fonction retournant toutes les transactions financieres de l'étudiants
	 * @param type $minSessAffect
	 * @return type */
	private function getTransactionFinanciere($cdperm) {
		$sql = "SELECT e.*, l.unit_budg
				FROM 
					effectue_trans_fin e 
				LEFT JOIN lot_fin l ON  e.no_lot_fin = l.no_lot_fin
				WHERE 
					e.cdperm = '". $cdperm ."' AND no_session > '19951'";
		$this->sigare->executeSql($sql);
		
		$transaction = NULL;
		while($this->sigare->recordSuivant()) {	
            // Verification de la session affecté
            $no_session = trim($this->sigare->Record["no_session"]);
            $sess_affect = trim($this->sigare->Record["no_session_affect"]);

            if($sess_affect == null || trim($sess_affect) == "" || $sess_affect == $no_session)
                $sess_affect = $no_session;
            else
                $sess_affect = $sess_affect;

            $transaction[$sess_affect][] = $this->sigare->Record;
		}
		
		return $transaction;
	}

	// Fonction initialise tous les bilans d'impots de l'étudiant
	private function calculBilanImpots() {
		// Pour chaque bilan académique on initialise un bilan impots et on calcul les mois de scolarité pour l'étudiant
		if(is_array($this->bilanAcademique)) {
			foreach($this->bilanAcademique as $no_session => $bilanProg) {
				foreach($bilanProg as $code_prog => $bilan) {
					// Si il n'existe pas de bilanImpots pour la session, on l'initialisation
					if(!isset($this->bilanImpots[$no_session]))
						$bImpots = $this->initBilanImpots($no_session);
					else
						$bImpots = $this->bilanImpots[$no_session];

					// On calcul le nombre de mois inscrit par session
					// SESSION HIVER de_mois = 01, a_mois = 04
					if(substr($no_session,4,1) == "1") {
						$bImpots["de_mois"] = "01";
						$bImpots["a_mois"]	= "04";
					}
					// SESSION AUTOMNE de_mois = 09, a_mois = 12
					else if(substr($no_session,4,1) == "3") {
						$bImpots["de_mois"] = "09";
						$bImpots["a_mois"]	= "12";
					}
					/**SESSION ÉTÉ de_mois = 05, a_mois = 08
					 * Si programme 9983 OU 9984 on recherche dans les groupes pour déterminer le nombre de mois
					 * crs_groupe <= 049 de_mois = 05, a_mois = 06
					 8 crs_groupe > 049 de_mois = 07, a_mois = 08 */
					else if(substr($no_session,4,1) == "2") {
						$bImpots["de_mois"] = "05";
						$bImpots["a_mois"]	= "08";	
						
						if($bilan["code_prog"] == "9983" || $bilan["code_prog"] == "9984") {
							if($this->getMinCoursGroupe($this->cdperm, $no_session) <= "049")
								$bImpots["de_mois"] = "05";
							else
								$bImpots["de_mois"] = "07";

							if($this->getMaxCoursGroupe($this->cdperm, $no_session) <= "049") 
								$bImpots["a_mois"]	= "06";
							else
								$bImpots["a_mois"]	= "08";
						}
					}

					/**On calcul le régime temps plein ou temps partiel
					 * On ne calcul pas les étudiants libres (9988, 9985, 9986, 9998 et 9989) et les programmes Bloqué (B)
					 * Certains de ces programmes ont des montants éligibles (3611, 3612, 3613, 8597 et 8598)
					 * C2-48182 (Le programme 9999 est éligible aussi , car il est utilisé avant d'entrer dans un vrai programme)
					 * C2ATOM-936 + 1210 (Programmes post-doc non-élibigle à partir du trimestre 20161) */
					if
					(
						(
							$bilan["ind_etat_prog"] != "B" && $bilan["code_prog"] != "9988" && $bilan["code_prog"] != "9985" && $bilan["code_prog"] != "9986" && $bilan["code_prog"] != "9989" && $bilan["code_prog"] != "9998"
					     	&& $bilan["code_prog"] != "3347" && $bilan["code_prog"] != "3354" && $bilan["code_prog"] != "3369" && $bilan["code_prog"] != "3373" 
							&& $bilan["code_prog"] != "3388" && $bilan["code_prog"] != "3389" && $bilan["code_prog"] != "3398" && $bilan["code_prog"] != "9302"
							&& $bilan["code_prog"] != "3316" && $bilan["code_prog"] != "3372" && $bilan["code_prog"] != "3399"
					     )
					    ||
					    (
					    	$no_session < "20161" && ($bilan["code_prog"] == "3347" || $bilan["code_prog"] == "3354" || $bilan["code_prog"] == "3369" || $bilan["code_prog"] == "3373" 
					    	|| $bilan["code_prog"] == "3388" || $bilan["code_prog"] == "3389" || $bilan["code_prog"] == "3398" || $bilan["code_prog"] == "9302")
							|| $bilan["code_prog"] == "3316" || $bilan["code_prog"] == "3372" || $bilan["code_prog"] == "3399"
					    )
					)
					{
						if($bImpots["nbr_mois_tpl"] == 0) {
							// Si régime_global 1 ou 3 = TEMPS PLEIN
							if($bilan["regime_global"] == "1" || $bilan["regime_global"] == "3") {
								$bImpots["nbr_mois_tpl"] = ($bImpots["a_mois"] - $bImpots["de_mois"] + 1);
							}
							// Si régime_global 2 = TEMPS PARTIEL
							else if($bilan["regime_global"] == "2") {
								$bImpots["nbr_mois_tpa"] = ($bImpots["a_mois"] - $bImpots["de_mois"] + 1);

                                /**Si un étudiant de premier cycle obtient 9 crédits dans sa session
                                 * Il est considéré comme TEMPS PLEIN, malgré sont regime globale a 2
								 * Si programme de 1er cycle et nombre de crédit >= 9 = TEMPS PLEIN */
								if($bilan["nb_cred_act_gl"] >= 9) {
									if($this->is_ProgrammePremierCycle($bilan["code_prog"])) {
										$bImpots["nbr_mois_tpl"] = $bImpots["nbr_mois_tpa"];
										$bImpots["nbr_mois_tpa"] = 0;
									}
								}
							}
						}	
					}

					// On fouille les t2202a antérieur pour vérifier les erreurs possible
					$sql = "SELECT * FROM t2202a_releve_detail WHERE cdperm = '". $bImpots["cdperm"] ."' AND no_session = '". $no_session ."' ORDER BY no_seq ASC";
					$this->sigare->executeSql($sql);

					while($this->sigare->recordSuivant()) {		
						$row = $this->sigare->Record;

						$bImpots["nbr_mois_tpl_ant"]		= $row["nbr_mois_tpl"];
						$bImpots["nbr_mois_tpa_ant"]		= $row["nbr_mois_tpa"];
					}

					$this->bilanImpots[$no_session] = $bImpots;
					unset($bImpots);
				}
			}
		}
		
		// Pour chacun des Bilan Financier de l'étudiant on calcul les bilan d'impots
		if(is_array($this->bilanFinancier)) {
			foreach($this->bilanFinancier as $no_session => $bilan) {
				// Si il n'existe pas de bilanImpots, on l'initialisation du bilanImpot pour la session
				if(!isset($this->bilanImpots[$no_session]))
					$bImpots = $this->initBilanImpots($no_session);
				else
					$bImpots = $this->bilanImpots[$no_session];

				$bImpots["charge"]			= $bilan["charge_fin"];
				$bImpots["charge_reel"]		= $bilan["charge_reel"];
				$bImpots["charge_non_ded"]	= $this->calculFraisNonDeductible($no_session);

				$bImpots["recu_max"]        = $bImpots["charge"] - $bImpots["charge_non_ded"];

				$bImpots["mont_don"]		= $this->getMontantFrais($no_session, "7");
				$bImpots["mont_assur_mal"]	= $this->getMontantFrais($no_session, "I") + $this->getMontantFrais($no_session, "L") + $this->getMontantFrais($no_session, "ASEQ");

				// On fouille les t2202a antérieur pour vérifier les erreurs possible
				$sql = "SELECT * FROM t2202a_releve_detail WHERE cdperm = '". $bImpots["cdperm"] ."' AND no_session = '". $no_session ."' ORDER BY no_seq ASC";
				$this->sigare->executeSql($sql);

				while($this->sigare->recordSuivant()) {		
					$row = $this->sigare->Record;

					$bImpots["mont_don_ant"]		= $row["mont_don"];
					$bImpots["mont_assur_mal_ant"]	= $row["mont_assur_mal"];
					$bImpots["recu_emis"]			= $row["recu_emis"];
				}

				$this->bilanImpots[$no_session] = $bImpots;
				unset($bImpots);
			}
		}
	}
	// Fonction qui modifie les bilans d'impots de l'étudiant en fonction des transactions effectuées dans effectue_trans_fin 
	private function calculTransaction() {
		$this->somme["charge"] = 0;
		$this->somme["trans_non_admiss"] = 0;
		$this->somme["encaisse_admiss"] = 0;
		
		// Pour chaque bilan d'impots, on traite les transactions de la session
		ksort($this->bilanImpots);
		if(is_array($this->bilanImpots)) {
			foreach($this->bilanImpots as $no_session=>$detail) {
                $test = false;
                $rapport = "";
				// **** DEBUG ****
				if($test == true)
					$rapport .= $detail["cdperm"] .": ". $no_session ."<br>------------------------------------------<br>";
				// **** DEBUG ****
				
				$bImpots["charge"]				= $detail["charge"];
				$bImpots["charge_reel"]			= $detail["charge"];
				$bImpots["recu_max"]			= $detail["recu_max"];
				$bImpots["charge_non_ded"]		= $detail["charge_non_ded"];
				$bImpots["alter_recu"]			= $detail["alter_recu"];
				$bImpots["alter_don"]			= $detail["alter_don"];
				$bImpots["alter_maladie"]		= $detail["alter_maladie"];
				$bImpots["alter_trans"]			= $detail["alter_trans"];
				$bImpots["encaisse_admiss"]		= $detail["encaisse_admiss"];
				$bImpots["trans_non_admiss"]	= $detail["trans_non_admiss"];
				$bImpots["mont_don"]			= $detail["mont_don"];
				$bImpots["mont_assur_mal"]		= $detail["mont_assur_mal"];
				$bImpots["solde"]				= number_format(($this->somme["charge"]+$this->somme["trans_non_admiss"]-$this->somme["encaisse_admiss"]), 2);
                
                // **** DEBUG ****
                if($test == true) {
                    $rapport .= "<table><tr><td>Session</td><td>Charge</td><td>Charge Non Déductible</td><td>Charge Déductible</td><td>Pénalité</td><td>Encaisse</td><td>Recu Max</td><td>Mont Don</td><td>Mont. Assur. Mal.</td><td>Solde</td></tr>";
                    $rapport .= "<tr><td>".  $no_session ."</td><td>". $bImpots["charge"] ."</td><td>". $bImpots["charge_non_ded"] ."</td><td>". ($bImpots["charge"] - $bImpots["charge_non_ded"]) ."</td><td>". $bImpots["trans_non_admiss"] ."</td><td>". $bImpots["encaisse_admiss"] ."</td><td>". $bImpots["recu_max"] ."</td><td>".  $bImpots["mont_don"] ."</td><td>". $bImpots["mont_assur_mal"] ."</td><td>". $bImpots["solde"] ."</td></tr>";
                    $rapport .= "</table>";
				
                    $rapport .= "<table><tr><td>Code Trans.</td><td>Session</td><td>Session Affect</td><td>Montant Trans.</td><td>Recu Affect</td><td>Don Affect</td></tr>";
                }
				// **** DEBUG ****
                
				/* Pour chaque transaction de l'école de langue on l'ajoute a la charge et et au recu_max dans ce cas seulement
				   l'encaisse admissible */
				if(isset($this->transactionElf[$no_session])) {
					foreach($this->transactionElf[$no_session] as $noTrans => $transaction) {
						if(isset($transaction["emont"])) {
							// **** DEBUG ****
							if($test == true)
								$rapport .= "<tr><td>096 (ELF)</td><td>".$transaction["no_session"] ."</td><td></td><td>". ($transaction["emont"] / 100) ."</td><td></td><td></td></tr>";  
							// **** DEBUG ****
							
							$bImpots["charge"]			+= ($transaction["emont"] / 100 );
							$bImpots["charge_reel"]		+= ($transaction["emont"] / 100 );
							$bImpots["recu_max"]		+= ($transaction["emont"] / 100 );
							$bImpots["encaisse_admiss"]	+= ($transaction["emont"] / 100);
						}
					}
				}

				// Pour chaque transaction financiere on modifie les résultats
				if(isset($this->transactionFinanciere[$no_session])) {	
					foreach($this->transactionFinanciere[$no_session] as $noTrans => $transaction) {
						$code_frais_fin = trim($transaction["code_trans_fin"]);

						/**Paiements par facturation a un organisme (Un organisme paie la charge de l'étudiant) 
						 * donc si l'étudiant est bloqué, la facture n'a pas été payé
						 * 09H : Facturation externe (crédit)
						 * 09J : Facturation externe avec entente écrite(crédit)
						 * 09K : Facturation externe à l'international (crédit) 
						 * 09R : Remboursement quarantaine (crédit) --- Remboursement fait par l'UQAC frais quarantaine à l'hotel (covid 19)*/
						if(in_array($code_frais_fin, array('09H', '09J', '09K','09R'))) {
							if($this->infoEtudiant["sta_fin_etud"] != 'B' || ($this->infoEtudiant["sta_fin_etud"] == 'B' && $this->infoEtudiant["ses_sta_fin_etud"] != $no_session))
								$code_frais_fin = '03';
						}

						/**Donc si l'étudiant n'est pas bloqué, on considère la facturation comme un remboursement
						 * 08H : Facturation externe (débit)
						 * 08J : Facturation externe avec entente écrite(débit)
						 * 08K : Facturation externe à l'international (débit) 
						 * 08R : Annulation Remboursement quarantaine (débit) --- Annulation du remboursement fait par l'UQAC frais quarantaine à l'hotel (covid 19)*/
						if(in_array($code_frais_fin, array('08H', '08J', '08K', '08R'))) {
							if($this->infoEtudiant["sta_fin_etud"] != 'B' || ($this->infoEtudiant["sta_fin_etud"] == 'B' && $this->infoEtudiant["ses_sta_fin_etud"] != $no_session))
								$code_frais_fin = '10';
						}

						/**Transaction déductible augmentant la charge
						 * 08B	1	Ajout frais afférents MBA
						 * 08C	1	Ajout frais supplémentaires Bacc. plein air
						 * 08D	1	Ajout frais suppl. Bacc. plein air session ant.
						 * 08L 1 Ajout Rédaction de mémoire Doctorat psychologie
						 * 08M 1 Ajout frais MBA cours 1ECC808-01
						 * 08N 1 Ajout frais de passation TF-UQAC 
						 * 08P 1 Ajout charge année courante déductible d'impôt*/
						if(in_array($code_frais_fin, array('08B','08C','08D','08L','08M','08N','08P','08Y'))) {
							$bImpots["charge"]		+= $transaction["mont_trans_fin"];
							$bImpots["charge_reel"]	+= $transaction["mont_trans_fin"];
							$bImpots["recu_max"]	+= $transaction["mont_trans_fin"];
						}
						/**Transaction déductible diminuant la charge
						 * 09B	1	Retrait frais afférents MBA                       
						 * 09C	1	Retrait frais supplémentaires Bacc. plein air     
						 * 09D	1	Retrait frais suppl. Bacc. plein air session ant. 
						 * 09L 1 Retrait Droits de scolarité Doctorat psychologie
						 * 09M 1 Retrait frais MBA cours 1ECC808-01
						 * 09N 1 Retrait frais de passation TF-UQAC
						 * 09P 1 Retrait charge année courante déductible d'impôt*/
						if(in_array($code_frais_fin, array('09B','09C','09D','09L','09M','09N','09P','09Y'))) {
							$bImpots["charge"]		-= $transaction["mont_trans_fin"];
							$bImpots["charge_reel"]	-= $transaction["mont_trans_fin"];
							$bImpots["recu_max"]	-= $transaction["mont_trans_fin"];
						}	
						/**Transaction non déductible augmentant la charge 
						 * 08G	0	Ajout frais matériel pédagogique */
						if(in_array($code_frais_fin, array('08G'))) {
							$bImpots["charge"]			+= $transaction["mont_trans_fin"];
							$bImpots["charge_reel"]		+= $transaction["mont_trans_fin"];
							$bImpots["charge_non_ded"]	+= $transaction["mont_trans_fin"];
						}
						/**Transaction non déductible diminuant la charge 
						 * 09G	0	Retrait frais matériel pédagogique */
						if(in_array($code_frais_fin, array('09G'))) {
							$bImpots["charge"]			-= $transaction["mont_trans_fin"];
							$bImpots["charge_reel"]		-= $transaction["mont_trans_fin"];
							$bImpots["charge_non_ded"]	-= $transaction["mont_trans_fin"];
						}

						/**Transaction pouvant augmenter 
						 * le montant du recu_max ET/OU 
						 * le montant du don ET/OU
						 * le montant de l'encaisse des transactions
						 * 
						 * 083	0	Ajout sur protocoles   
						 * 085	0	Ajout sur arrérages   
						 * 087	0	Ajout sur stagiaires 
						 * 08H	1	Facturation externe (débit)      
						 * 08J	1	Facturation externe avec entente écrite(débit)
						 * 08K	1	Facturation externe à l'international (débit) 
						 * 08R  1   Remboursement quarantaine (crédit) --- Annulation remboursement fait par l'UQAC frais quarantaine à l'hotel (covid 19) */
						if(in_array($code_frais_fin, array('083','085','087', '08H', '08J', '08K', '08R'))) {
							$bImpots["alter_trans"] -= $transaction["mont_trans_fin"];
							$bImpots["alter_recu"]	-= $transaction["mont_recu_affect"];
							$bImpots["alter_don"]	-= $transaction["mont_don_affect"];
							if(substr($transaction["unit_budg"], 0, 5) == "16100")
								$bImpots["alter_maladie"] -= $transaction["mont_trans_fin"];	
						}
						if(in_array($code_frais_fin, array('01'))) {
							$bImpots["alter_trans"]		-= $transaction["mont_trans_fin"];
							$bImpots["alter_recu"]		-= $transaction["mont_trans_fin"];
						}
						/**Transaction pouvant diminuer 
						 * le montant du recu_max ET/OU 
						 * le montant du don ET/OU
						 * le montant de l'encaisse des transactions
						 * 
						 * 093	0	Retrait sur protocoles 
						 * 095	0	Retrait sur arrérages     
						 * 097	0	Retrait sur stagiaires   
						 * 09H	1	Facturation externe (crédit)    
						 * 09J	1	Facturation externe avec entente écrite(crédit)
						 * 09K	1	Facturation externe à l'international (crédit) 
						 * 09R  1   Remboursement quarantaine (crédit) --- Remboursement fait par l'UQAC frais quarantaine à l'hotel (covid 19)*/
						if(in_array($code_frais_fin, array('093','095','097', '09H', '09J', '09K','09R'))) {		
							$bImpots["alter_trans"] += $transaction["mont_trans_fin"];
							$bImpots["alter_recu"]	+= $transaction["mont_recu_affect"];
							$bImpots["alter_don"]	+= $transaction["mont_don_affect"];
							if(substr($transaction["unit_budg"], 0, 5) == "16100")
								$bImpots["alter_maladie"] += $transaction["mont_trans_fin"];
						}
						
						if(in_array($code_frais_fin, array('02'))) {
							$bImpots["alter_trans"]		+= $transaction["mont_trans_fin"];
							$bImpots["alter_recu"]		+= $transaction["mont_trans_fin"];
						}
						/**Transaction augmentant l'encaisse  
						 * 	
						 * 03	1	Paiement - Reçu
						 * 05	1	Ajout sur reçu 
						 * 07	1	Annulation de chèque retourné
						 * 11	1	Annulation de remboursement 
						 * 21   1   Annulation de remboursement organismes internationaux
						 * 094	0	Retrait sur boursiers 
						 * 096	1	Retrait sur reçus impôts
						 * 09I	1	Dépendant ou conjoint (crédit) 
						 * 13   1   Remboursement - Vignette stationnement 
						 * 09U  0	Retrait - Bourse Passeport
						 * 09V  0   Retrait - Bourse Exemption manuelle 
						 * 09W  0   Retrait - Bourses D.D. 
						 */
						if(in_array($code_frais_fin, array('03', '05', '07', '11', '21', '094', '096', '09I', '13', '09U', '09V','09W'))) {
							$bImpots["encaisse_admiss"]	+= $transaction["mont_trans_fin"];
						}
						/**Transaction diminuant l'encaisse  
						 * 	
						 * 04	1	Retrait sur reçu
						 * 06	1	Chèque retourné
						 * 10	1	Remboursement
						 * 20   1   Remboursement organismes internationaux
						 * 084	0	Ajout sur boursiers  
						 * 086	1	Ajout sur reçus impôts 
						 * 08I	1	Dépendant ou conjoint (dédit) 
						 * 08U  0   Ajout - Bourse Passeport
						 * 08V  0   Ajout - Bourse Exemption manuelle 
						 * 08W  0   Ajout - Bourses D.D
						 */
						if(in_array($code_frais_fin, array('04', '06', '10', '20', '084', '086', '08I', '08U', '08V', '08W'))) {
							$bImpots["encaisse_admiss"]	-= $transaction["mont_trans_fin"];
						}
						/**Transaction qui ajoute une pénalité aux transaction non admissible
						 * 
						 * 080	0	Pénalité paiement tardif cohorte 30 jours     
						 * 081	0	Pénalité chèque retourné       
						 * 082	0	Pénalité inscription tardive    
						 * 088	0	Pénalité paiement tardif inscription 24 heures  
						 * 089	0	Pénalité paiement tardif 3e versement    
						 * 08E	0	Pénalité paiement tardif commandite 30 jours  
						 * 08F	0	Pénalité paiement tardif 1er versement
						 * 08X	0	Pénalité paiement tardif 2er versement*/      
						if(in_array($code_frais_fin, array('080', '081', '082', '088', '089', '08E', '08F','08X'))) {
							$bImpots["trans_non_admiss"]	+= $transaction["mont_trans_fin"];
						}
						/**Transaction qui diminue une pénalité aux transaction non admissible
						 * 
						 * 090	0	Retrait pénalité cohorte 30 jours         
						 * 091	0	Retrait pénalité chèque retourné 
						 * 092	0	Retrait pénalité inscription tardive 
						 * 098	0	Retrait pénalité inscription 24 heures
						 * 099	0	Retrait pénalité paiement tardif 3e versement  
						 * 09E	0	Retrait pénalité commandite 30 jours    
						 * 09F	0	Retrait pénalité paiement tardif 1er versement
						 * 09X	0	Retrait pénalité paiement tardif 2er versement */
						if(in_array($code_frais_fin, array('090', '091', '092', '098', '099', '09E', '09F','09X'))) {
							$bImpots["trans_non_admiss"]	-= $transaction["mont_trans_fin"];
						}

						// **** DEBUG ****
						if($test == true)
							$rapport .= "<tr><td>". $code_frais_fin ."</td><td>".$transaction["no_session"] ."</td><td>". $transaction["no_session_affect"] ."</td><td>". $transaction["mont_trans_fin"] ."</td><td>". $transaction["mont_recu_affect"] ."</td><td>". $transaction["mont_don_affect"] ."</td></tr>";  
                        // **** DEBUG ****
					}
				}

				if($test == true)
					$rapport .= "</table>";
				
				$trans = $bImpots["alter_trans"];
				if($bImpots["alter_recu"] != 0) {
					if($bImpots["recu_max"] >= $bImpots["alter_recu"]) {
						$bImpots["recu_max"]	-= $bImpots["alter_recu"];
						$bImpots["charge"]		-= $bImpots["alter_recu"];
						$trans					-= $bImpots["alter_recu"];
					}
					else {
						$bImpots["charge"]			-= $bImpots["recu_max"];
						$trans						-= $bImpots["recu_max"];
						$bImpots["recu_max"]	= 0;
					}
				}
				if($bImpots["alter_don"] != 0) {
					if($bImpots["mont_don"] >= $bImpots["alter_don"]) {
						$bImpots["mont_don"]		-= $bImpots["alter_don"];
						$bImpots["charge"]			-= $bImpots["alter_don"];
						$bImpots["charge_non_ded"]	-= $bImpots["alter_don"];
						$trans						-= $bImpots["alter_don"];
					}
					else {
						$bImpots["charge"]			-= $bImpots["mont_don"];
						$bImpots["charge_non_ded"]	-= $bImpots["mont_don"];
						$trans						-= $bImpots["mont_don"];
						$bImpots["mont_don"]		= 0;
					}
				}
				if($bImpots["alter_maladie"] != 0) {
					if($bImpots["mont_assur_mal"] >= $bImpots["alter_maladie"]) {
						$bImpots["mont_assur_mal"]	-= $bImpots["alter_maladie"];
						$bImpots["charge"]			-= $bImpots["alter_maladie"];
						$bImpots["charge_non_ded"]	-= $bImpots["alter_maladie"];
						$trans						-= $bImpots["alter_maladie"];
					}
					else {
						$bImpots["charge"]			-= $bImpots["mont_assur_mal"];
						$bImpots["charge_non_ded"]	-= $bImpots["mont_assur_mal"];
						$trans						-= $bImpots["mont_assur_mal"];
						$bImpots["mont_assur_mal"]	= 0;
					}
				}
				
				$charge_nd = $bImpots["charge_non_ded"] - $bImpots["mont_don"] - $bImpots["mont_assur_mal"];
				if($charge_nd >= $trans) {
					$bImpots["charge"]			-= $trans;
					$bImpots["charge_non_ded"]	-= $trans;
				}
				else {
					$bImpots["charge"]			-= $charge_nd;
					$trans						-= $charge_nd;
					$bImpots["charge_non_ded"]	= 0 + $bImpots["mont_don"] + $bImpots["mont_assur_mal"];
					
					if($bImpots["mont_assur_mal"] >= $trans) {
						$bImpots["mont_assur_mal"]	-= $trans;
						$bImpots["charge"]			-= $trans;
						$bImpots["charge_non_ded"]	-= $trans;
					}
					else {
						$bImpots["charge"]			-= $bImpots["mont_assur_mal"];
						$bImpots["charge_non_ded"]	-= $bImpots["mont_assur_mal"];
						$trans						-= $bImpots["mont_assur_mal"];
						$bImpots["mont_assur_mal"]	= 0;

						if($bImpots["mont_don"] >= $trans){
							$bImpots["mont_don"]		-= $trans;
							$bImpots["charge"]			-= $trans;
							$bImpots["charge_non_ded"]	-= $trans;
						}
						else {
							$bImpots["charge"]			-= $bImpots["mont_don"];
							$bImpots["charge_non_ded"]	-= $bImpots["mont_don"];
							$trans						-= $bImpots["mont_don"];
							$bImpots["mont_don"]	= 0;

							if($bImpots["charge_non_ded"] >= $trans) {
								$bImpots["charge"]			-= $trans;
								$bImpots["charge_non_ded"]	-= $trans;
							}
							else {
								$bImpots["charge"]			-= $bImpots["charge_non_ded"];
								$trans						-= $bImpots["charge_non_ded"];
								$bImpots["charge_non_ded"]	= 0;
							
								if($bImpots["recu_max"] >= $trans) {
									$bImpots["recu_max"]	-= $trans;
									$bImpots["charge"]		-= $trans;
								}
								else {
									$bImpots["charge"]			-= $bImpots["recu_max"];
									$trans						-= $bImpots["recu_max"];
									$bImpots["recu_max"]	= 0;	

									if($bImpots["trans_non_admiss"] >= $trans) {
										$bImpots["trans_non_admiss"]	-= $trans;
                                        $bImpots["alter_trans"]         -= $trans;
									}
									else {
										$trans							-= $bImpots["trans_non_admiss"];
                                        $bImpots["alter_trans"]         -= $bImpots["trans_non_admiss"];
										$bImpots["trans_non_admiss"]	= 0;
									
										if($trans > 0)
											$bImpots["charge"] -= $trans;
									}
								}
							}
						}
					}
				}

				// On fait la somme de tous les bilans
				$this->somme["encaisse_admiss"]		+= $bImpots["encaisse_admiss"];
				$this->somme["alter_trans"]			+= $bImpots["alter_trans"];
				$this->somme["trans_non_admiss"]	+= $bImpots["trans_non_admiss"];
				$this->somme["charge"]				+= $bImpots["charge"];
				if($bImpots["charge"] < 0) {
					$this->somme["charge_neg"]			+= $bImpots["charge"];
					$this->somme["encaisse_admiss"]		-= $bImpots["charge"];
				}
				
				$bImpots["solde"] = number_format(($this->somme["charge"]+$this->somme["trans_non_admiss"]-$this->somme["encaisse_admiss"]-$this->somme["charge_neg"]), 2); 
				
				// **** DEBUG ****
				if($test == true) {
                    $rapport .= "<table><tr><td>Session</td><td>Charge</td><td>Charge Non Déductible</td><td>Charge Déductible</td><td>Pénalité</td><td>Encaisse</td><td>Recu Max</td><td>Mont Don</td><td>Mont. Assur. Mal.</td><td>Solde</td></tr>";
                    $rapport .= "<tr><td>".  $no_session ."</td><td>". $bImpots["charge"] ."</td><td>". $bImpots["charge_non_ded"] ."</td><td>". ($bImpots["charge"] - $bImpots["charge_non_ded"]) ."</td><td>". $bImpots["trans_non_admiss"] ."</td><td>". $bImpots["encaisse_admiss"] ."</td><td>". $bImpots["recu_max"] ."</td><td>".  $bImpots["mont_don"] ."</td><td>". $bImpots["mont_assur_mal"] ."</td><td>". $bImpots["solde"] ."</td></tr>";
                    $rapport .= "</table>";

                    $rapport .= $no_session ." : Alter_Trans ". $this->somme["alter_trans"] ."<br>";
                    $rapport .= $no_session ." : Pénalité ". $this->somme["trans_non_admiss"] ."<br>";
                    $rapport .= $no_session ." : Encaisse Admissible ". $this->somme["encaisse_admiss"] ."<br>";
                    $rapport .= $no_session ." : Charge ". $this->somme["charge"] ."<br>";
                    $rapport .= $no_session ." : Charge Neg ". $this->somme["charge_neg"] ."<br>";
                    $rapport .= $no_session ." : Solde ". $bImpots["solde"] ."<br><br>";
				}
                // **** DEBUG ****
				
                // Écrire le rapport dans un fichier
                if($test == true) {
                    $path = "/usr/local/apache/shtdocs/sigare/t2202a/rapport/";
                    $fichier = fopen($path ."rapport_". date('Ymd') .".html","a");  
                    fwrite($fichier,$rapport);
                    fclose($fichier);
                }
                
				// On merge les 2 tableaux
				$this->bilanImpots[$no_session] = array_merge($this->bilanImpots[$no_session], $bImpots);
				unset($bImpots);
			}
		}
	}
	/**On calcul les montants des recus d'impots officiels en fonction des regles établies 
     * 
     * On paye
     * 1- Assurance maladie
     * 2- Pénalités
     * 3- Charge déductible
     * 4- Don
     * 5- Charge non déductible */
	private function calculFinal() {
		if(is_array($this->bilanImpots)) {
			ksort($this->bilanImpots);
			// Pour chaque bilan d'impots, on traite les transactions de la session
			foreach($this->bilanImpots as $no_session=>$detail) {
				$recu_a_emettre		= 0;
				$don_a_emettre		= 0;
				$assur_a_emettre	= 0;

				$t_alter_recu		= $detail["alter_recu"];
				$t_alter_don		= $detail["alter_don"];
				$t_encaisse_admiss	= $detail["encaisse_admiss"];
				$t_mont_assur_mal	= $detail["mont_assur_mal"];
				$t_trans_non_admiss	= $detail["trans_non_admiss"];
				$t_recu_max			= $detail["recu_max"];
				$t_charge_non_ded	= $detail["charge_non_ded"];
				$t_mont_don			= $detail["mont_don"];

				$t_som_encaisse_admis	= $this->somme["encaisse_admiss"];
				$t_som_trans_non_admis	= $this->somme["trans_non_admiss"];
				
                /* Ordre de paiement des frais de scolarité 
                 * 
                 * 1- Assurance Maladie
                 * 2- Pénalité
                 * 3- Recu d'impot
                 * 4- Don
                 * 5- Charge non déductible */
                
				// On paye l'assurance maladie
				while($t_mont_assur_mal > 0) {
					$retrait = 0;
					if($t_som_encaisse_admis > 0) {
						if($t_som_encaisse_admis >= $t_mont_assur_mal)
							$retrait = $t_mont_assur_mal;
						else
							$retrait = $t_som_encaisse_admis;

						// Soustraction du montant de la somme des encaisses admissibles
						$t_som_encaisse_admis	-= $retrait;	
					}
					else
						break;

					// Soustraction du montant des charges non déductible
					$t_mont_assur_mal		-= $retrait;
					$t_charge_non_ded		-= $retrait;

					// On additionne le montant a assurance a emettre
					$assur_a_emettre		+= $retrait; 
				}		

				// On paye d'abord les pénalités
				while($t_trans_non_admiss > 0) {
					$retrait = 0;
					if($t_som_encaisse_admis > 0) {
						if($t_som_encaisse_admis >= $t_trans_non_admiss)
							$retrait = $t_trans_non_admiss;
						else
							$retrait = $t_som_encaisse_admis;

						// Soustraction du montant de la somme des encaisses admissibles
						$t_som_encaisse_admis	-= $retrait;	
					}
					else
						break;

					// Soustraction du montant des transaction non admissible et de la somme des transaction non admissible
					$t_trans_non_admiss		-= $retrait;
					$t_som_trans_non_admis	-= $retrait;
				}	

				// On paye le recu d'impot
				while($t_recu_max > 0) {
					$retrait = 0;
					if($t_som_encaisse_admis > 0) {
						if($t_som_encaisse_admis >= $t_recu_max)
							$retrait = $t_recu_max;
						else
							$retrait = $t_som_encaisse_admis;

						// Soustraction du montant de la somme des encaisses admissibles
						$t_som_encaisse_admis	-= $retrait;	
					}
					else
						break;

					// Soustraction du montant du recu max
					$t_recu_max				-= $retrait;

					// On additionne le montant a recu a emettre
					$recu_a_emettre			+= $retrait;
				}		

				// On paye le don
				while($t_mont_don > 0) {
					$retrait = 0;
					if($t_som_encaisse_admis > 0) {
						if($t_som_encaisse_admis >= $t_mont_don)
							$retrait = $t_mont_don;
						else
							$retrait = $t_som_encaisse_admis;

						// Soustraction du montant de la somme des encaisses admissibles
						$t_som_encaisse_admis	-= $retrait;		
					}
					else
						break;

					// Soustraction du montant des charges non déductible
					$t_mont_don				-= $retrait;
					$t_charge_non_ded		-= $retrait;

					// On additionne le montant a recu a emettre
					$don_a_emettre			+= $retrait;
				}	

				// On paye le reste des charges non déductibles
				while($t_charge_non_ded > 0) {
					$retrait = 0;
					if($t_som_encaisse_admis > 0) {
						if($t_som_encaisse_admis >= $t_charge_non_ded)
							$retrait = $t_charge_non_ded;
						else
							$retrait = $t_som_encaisse_admis;

						// Soustraction du montant de la somme des encaisses admissibles
						$t_som_encaisse_admis	-= $retrait;	
					}
					else
						break;

					// Soustraction du montant des charge non déductible 
					$t_charge_non_ded		-= $retrait;
				}	
				
				$bImpots["mont_don"]			= $don_a_emettre;
				$bImpots["mont_assur_mal"]		= $assur_a_emettre;
				$bImpots["recu_a_emettre"]		= $recu_a_emettre;

				if($bImpots["recu_a_emettre"] != 0 && abs($bImpots["recu_a_emettre"]) > 0 && abs($bImpots["recu_a_emettre"]) < 1) {
					$bImpots["recu_a_emettre"] = 0;
				}
                
				$this->somme["encaisse_admiss"]		= $t_som_encaisse_admis;
				$this->somme["trans_non_admiss"]	= $t_som_trans_non_admis;
				
				// On merge les 2 tableaux 
				$this->bilanImpots[$no_session] = array_merge($this->bilanImpots[$no_session], $bImpots);
				unset($bImpots);
			}
		}
	}
	/**Fonction permettant de valider seulement les recus d'impots qui nous interesse pour les années qui nous interesse Officiel ou Amendé
	 * 
	 * @param type $type_recu
	 * @param type $annee */
	private function valideRecu($type_recu, $annee) {
		/* On ne calcul jamais le recu d'un étudiant en créance
		   Recu officiel */
		if($type_recu == "O") {
			if($this->bilanImpots != null) {
				foreach($this->bilanImpots as $no_session=>$detail) {
                    
					// Pour fin de gestion d'erreur si il ya a une 	charge négative, l'afficher dans la liste
					if($detail["charge"]+1 < 0) {
						$emettre_erreur[$no_session] = true;
					}
						
					// On vérifie qu'il n'existe pas de recu officiel pour l'année d'imposition
					if($this->dernierReleve == null) {
						if(substr($no_session,0,4) == $this->annee || $emettre_erreur[$no_session] == true) {
							// On ajoute les informations manquante
							$detail["no_seq"]		= 1;
							$detail["type_releve"]	= "O";
							$detail["code_prog"]	= $this->getMeilleurProgramme($no_session);
							$detail["nom_etud"]		= $this->infoEtudiant["nom_etud"];
							$detail["prenom_etud"]	= $this->infoEtudiant["prenom_etud"];
							$detail["adr_etud_0"]	= $this->infoEtudiant["adr_etud_0"];
							$detail["adr_etud_1"]	= $this->infoEtudiant["adr_etud_1"];
							$detail["adr_etud_2"]	= $this->infoEtudiant["adr_etud_2"];
							$detail["adr_etud_3"]	= $this->infoEtudiant["adr_etud_3"];
							$detail["no_ass_soc_etud"]	= $this->infoEtudiant["no_ass_soc_etud"];
							$detail["code_pos_etud"]	= $this->infoEtudiant["code_pos_etud"];
							$detail["solde"]			= str_replace(",", "", $detail["solde"]);

							if(substr($no_session,0,4) == $this->annee)
								$sql = $this->sql_insert_array('t2202a_off', $detail);
							if($emettre_erreur[$no_session] == true)
								$sql = $this->sql_insert_array('t2202a_off_error', $detail);
							
                            $this->sigare->executeSql($sql);
						}
					}
				}
			}
		}
		// Pour les amendés, on considere toute les sessions et on enregistre seulement ceux qui diffère du résultat du dernier relevé
		else if($type_recu == "A") {
			if($this->bilanImpots != null) {			
				// Si il y a une différence dans l'année on enregistre l'année au complet
				foreach($this->bilanImpots as $no_session=>$detail) {
					$annee_recu = substr($no_session,0,4);
                    
                    // Pour fin de gestion d'erreur si il ya a une 	charge négative, l'afficher dans la liste
					if($detail["charge"]+1 < 0) {
						$emettre_erreur[$no_session] = true;
					}
                    
					// Si l'année du recu est < que l'année du dernier relevé
					if($annee_recu <= $this->dernierReleve["annee"]) {
                        // Si annee == null, on calcul toutes les années sinon on calcul seulement l'année spécifiée
						if($this->annee == null || $annee_recu == $this->annee) {
                            // Vérification si les données on changées depuis le dernier relevé    
							if(	number_format($detail["recu_a_emettre"],2) != number_format($detail["recu_emis"],2) || 
								number_format($detail["mont_don"],2) != number_format($detail["mont_don_ant"],2) || 
								number_format($detail["mont_assur_mal"],2) != number_format($detail["mont_assur_mal_ant"],2) ||
								number_format($detail["nbr_mois_tpl"],2) != number_format($detail["nbr_mois_tpl_ant"],2) ||
								number_format($detail["nbr_mois_tpa"],2) != number_format($detail["nbr_mois_tpa_ant"],2)
							)	
								$emettre_recu[$annee_recu] = true;
						}

                        $sql = "SELECT annee from t2202a_parametres ORDER BY annee DESC";
                        $this->sigare->executeSql($sql);
                        $this->sigare->recordSuivant();
                        $annee_tmp = $this->sigare->Record["annee"];

                        // Si l'année du recu est == a l'année du dernier recu
                        if($annee_recu == $annee_tmp) {
                            // On vérifie si l'adresse de l'étudiant à été modifié
                            if( trim($this->dernierReleve["nom_etud"]) != trim($this->infoEtudiant["nom_etud"]) ||
                                trim($this->dernierReleve["prenom_etud"]) != trim($this->infoEtudiant["prenom_etud"]) ||
                                trim($this->dernierReleve["adr_etud_0"]) != trim($this->infoEtudiant["adr_etud_0"]) ||
                                trim($this->dernierReleve["adr_etud_1"]) != trim($this->infoEtudiant["adr_etud_1"]) ||
                                trim($this->dernierReleve["adr_etud_2"]) != trim($this->infoEtudiant["adr_etud_2"]) ||
                                trim($this->dernierReleve["adr_etud_3"]) != trim($this->infoEtudiant["adr_etud_3"]) ||
                                trim($this->dernierReleve["code_pos_etud"]) != trim($this->infoEtudiant["code_pos_etud"]) ||
                                trim($this->dernierReleve["no_ass_soc_etud"]) != trim($this->infoEtudiant["no_ass_soc_etud"])
                              )
                                $emettre_recu[$annee_recu] = true;   
                        }
					}
				}
                
                // On enregistre les recus qui ont été modifiées dans la table t2202a_amen
				foreach($this->bilanImpots as $no_session=>$detail) {
					if($emettre_recu[substr($no_session,0,4)] == true || $emettre_erreur[$no_session] == true) {
						$detail["no_seq"]		= $this->dernierReleve["no_seq"]+1;
						$detail["type_releve"]	= "A";
						$detail["code_prog"]	= $this->getMeilleurProgramme($no_session);
						$detail["nom_etud"]		= $this->infoEtudiant["nom_etud"];
						$detail["prenom_etud"]	= $this->infoEtudiant["prenom_etud"];
						$detail["adr_etud_0"]	= $this->infoEtudiant["adr_etud_0"];
						$detail["adr_etud_1"]	= $this->infoEtudiant["adr_etud_1"];
						$detail["adr_etud_2"]	= $this->infoEtudiant["adr_etud_2"];
						$detail["adr_etud_3"]	= $this->infoEtudiant["adr_etud_3"];
						$detail["no_ass_soc_etud"]	= $this->infoEtudiant["no_ass_soc_etud"];
						$detail["code_pos_etud"]	= $this->infoEtudiant["code_pos_etud"];
						$detail["solde"]			= str_replace(",", "", $detail["solde"]);
							
						if(substr($no_session,0,4) == $this->annee)
							$sql = $this->sql_insert_array('t2202a_amen', $detail);
						if($emettre_erreur[$no_session] == true)
							$sql = $this->sql_insert_array('t2202a_amen_error', $detail);
								
						$this->sigare->executeSql($sql);
					}
				}
			}
		}
	}
	// Fonction permettant de détruire toute les variables créer dans l'objet permettant ainsi de sauver de la mémoire sur le script
	private function unsetVariable() {
		unset($this->dernierReleve);
		unset($this->infoEtudiant);
		unset($this->bilanFinancier);
		unset($this->detailChargeFin);
		unset($this->transactionFinanciere);
		unset($this->somme);
		unset($this->bilanImpots);
		unset($this->bilanAcademique);
	}
	//Fonction permettant d'initialiser un bilan d'imports pour une session
	private function initBilanImpots($no_session) {
		$bImpots["cdperm"]				= (string)$this->cdperm;
		$bImpots["annee"]				= (string)substr($no_session, 0, 4);
		$bImpots["no_session"]			= (string)$no_session;
		$bImpots["charge"]				= (float)0;
		$bImpots["charge_reel"]			= (float)0;
		$bImpots["charge_non_ded"]		= (float)0;
		$bImpots["recu_max"]			= (float)0;
		$bImpots["recu_emis"]			= (float)0;
		$bImpots["recu_a_emettre"]		= (float)0;
		$bImpots["mont_don"]			= (float)0;
		$bImpots["mont_assur_mal"]		= (float)0;
		$bImpots["mont_don_ant"]		= (float)0;
		$bImpots["mont_assur_mal_ant"]	= (float)0;
		$bImpots["alter_don"]			= (float)0;
		$bImpots["alter_maladie"]		= (float)0;
		$bImpots["alter_recu"]			= (float)0;
		$bImpots["alter_trans"]			= (float)0;
		$bImpots["encaisse_admiss"]		= (float)0;
		$bImpots["trans_non_admiss"]	= (float)0;
		$bImpots["solde"]				= (float)0;
		
		$bImpots["nbr_mois_tpl"]		= (int)0;
		$bImpots["nbr_mois_tpa"]		= (int)0;
		$bImpots["nbr_mois_tpl_ant"]	= (int)0;
		$bImpots["nbr_mois_tpa_ant"]	= (int)0;
		$bImpots["de_mois"]				= 0;
		$bImpots["a_mois"]				= 0;
		
		return $bImpots;
	}
	/** Calculer les frais non déductible d'un étudiant pour une session
	*
	*	MAGE (code_frais_fin = '3')
	*	FEUQ (code_frais_fin = '6')
	*	DON (code_frais_fin = '7')
	*	MATÉRIEL PÉDAGOGIQUE (code_frais_fin = 'D')
	*	REPAS, LOGEMENT (code_frais_fin = 'H')
	*	ASSUR.MALADIE ELFCQ (code_frais_fin = 'I')
	*	SUPPL.RÉSIDENCE (code_frais_fin = 'J')
	*	AIDE À L'HÉBERGEMENT (code_frais_fin = 'K')
	*	ASSUR.MALADIE ÉTRANGERS (code_frais_fin = 'L')
	*	Suppl. hébergement en famille  (code_frais_fin = 'N')
	*	Carte à puce NAD  (code_frais_fin = 'Q')
	*	Fonds de désaffiliation  (code_frais_fin = 'S')
	*	Association(s) étudiante(s) (code_frais_fin = 'X')
	*	Frais assurance étudiants (code_frais_fin = 'ASEQ')
	*	Accès libre STS (code_frais_fin = 'STS')
	*	Fonds de désaffiliation (code_frais_fin = 'FDSD')
	*
	* TODO: Définir a meme la table frais_financier si les frais sont déductible ou non */
	private function calculFraisNonDeductible($no_session) {
		$fraisNonDeductible = 0;
		if(isset($this->detailChargeFin[$no_session])) {
			foreach($this->detailChargeFin[$no_session] as $codeFrais => $detail) {
				if(in_array($codeFrais, array('3','6','7','D','H','I','J','K','L','N','Q','S','X','ASEQ','STS','FDSD')))
					$fraisNonDeductible += $detail["mont_frais_fin"];
			}
		}

		return $fraisNonDeductible;
	}
	// Retourne les montants pour le code_frais_fin et la session
	private function getMontantFrais($no_session, $codeFraisFin) {
		if($this->detailChargeFin[$no_session][$codeFraisFin] != null)
			return $this->detailChargeFin[$no_session][$codeFraisFin]["mont_frais_fin"];
		else
			return 0;
	}
	
	private function getMinCoursGroupe($cdperm, $no_session) {
		$sql = "SELECT cdperm, no_session, min_grp_cours = MIN(grp_cours)
				FROM est_inscrit
				WHERE cdperm = '". $cdperm ."' 
				AND no_session = '". $no_session ."'
				AND sta_ins IN ('N', 'A')
				AND code_prog IN ('9983', '9984')
				GROUP BY cdperm, no_session";
		
		$this->sigare->executeSql($sql);
		$this->sigare->recordSuivant();
		
		return $this->sigare->Record["min_grp_cours"];
	}
	
	private function getMaxCoursGroupe($cdperm, $no_session) {
		$sql = "SELECT cdperm, no_session, max_grp_cours = MAX(grp_cours)
				FROM est_inscrit
				WHERE cdperm = '". $cdperm ."' 
				AND no_session = '". $no_session ."'
				AND sta_ins IN ('N', 'A')
				AND code_prog IN ('9983', '9984')
				GROUP BY cdperm, no_session;";
		
		$this->sigare->executeSql($sql);
		$this->sigare->recordSuivant();
		
		return $this->sigare->Record["max_grp_cours"];
	}

	private function is_ProgrammePremierCycle($code_prog) {
		$sql = "SELECT code_prog FROM programme 
				WHERE code_prog = '". $code_prog ."' AND no_version_prog = '1' AND cycle_prog = '1'";

		$this->sigare->executeSql($sql);
		$this->sigare->recordSuivant();
		
		if($this->sigare->Record["code_prog"] == $code_prog)
			return true;
		else
			return false;
	}
	
	private function getMeilleurProgramme($no_session) {
		$sql = "
			select b.code_prog
			from 
				bilan_sess_prog b, programme p
			where 
				b.cdperm = '". $this->cdperm ."' AND
				b.no_session LIKE '". substr($no_session,0,4) ."%' AND
				b.nb_crs_act_prg > 0 AND
				b.code_prog = p.code_prog AND
				b.code_prog NOT IN ('9999','9988','9985','9986','9998')
			order by cycle_prog, nb_cred_act_prg   
		";
		
		$this->sigare->executeSql($sql);
		while($this->sigare->recordSuivant()) {	
			return $this->sigare->Record["code_prog"];
		}
		
		return NULL;
	}
	
	private function sql_insert_array($table, $data) {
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
}
?>
