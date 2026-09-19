<?
/***************************************************************************************************
* Codes inclus (include) dans sigare/doss_etud/dossier_adm.html et dossier_etudiant/dossier_adm.html
* Création: 2010-08-31 M.B.
*
* Modifications:
* 2017-JA-FE SG   Correction de multiples illogismes, optimiser et indenter le code.
* 2013-05-02 ST   L'indicateur ind_comment_visible de la table commentaire_adm devrait être la seule information à vérifier pour l'affichage de la description du délai
* 2011-06-20 D.S.  Tenir compte des commentaires et délai visible ou invisible. Aussi, ajuster certaines conditions pour facilité l'implantation des changements de commentaires
* 2011-04-27 D.S.  Enlever référence à la table commentaire_adm_anc
* 2011-03-31 D.S.  Ajouter un bloc Exigence du francais
* 2011-03-22 D.S.  Faire en sorte que le commentaire 9515 proc&egrave;de comme le 9500,
				i.e.: Blocqué l'inscriptiion, affiche un message de contacter le bureau du registraire.
* 2011-03-21a D.S. Ajouter le nouveau code de décision 512
* 2011-03-21b D.S. Corrigé petit bug d'affichage quand la décision est plus grande que 500

***************************************************************************************************/

$sql = "select session_aff_hor, dern_ses_fermee, solde_ret_fin_ins, ses_fin_cour
		from parametres_divers";
$$base_sigare->executeSql($sql);

while($$base_sigare->recordSuivant())
{
	$session_officielle= $$base_sigare->Record["session_aff_hor"];
	$dern_ses_fermee = $$base_sigare->Record["dern_ses_fermee"];
	$solde_ret_fin_ins = $$base_sigare->Record["solde_ret_fin_ins"];
	$ses_fin_cour = $$base_sigare->Record["ses_fin_cour"];
}

// Recherche de la date d'aujourd'hui
$current_date = date("Y-m-d");

// Si on est dans une période d'inscription, $rush = 'O'
$rush = 'N';
$session_insc = $ses_fin_cour;

/* le trim. d'inscription à vérifier est soit le trim.fin.courant ou le suivant(si la date du premier versement est passée) */
$sql = "select date_paie from sessions
		where no_session = '$session_insc'";
$$base_sigare->executeSql($sql);

while ($$base_sigare->recordSuivant())
	$date_paie = $$base_sigare->Record["date_paie"];

if ($current_date > $date_paie)
{
	if (substr($session_insc,5,1) == '3')
		$session_insc = strval(intval($session_insc) + 8);
	else
		$session_insc = strval(intval($session_insc) + 1);
}

$sql = "select no_session,
		ind_etat_prog,
		code_mineure,
		code_majeure,
		code_delai_francais_app,
		math_app,
		code_dip_pre,
		code_dcs,
		code_delai_dcs,
		sanction_grad,
		code_prog_cegep,
		code_instit,
		code_reg,
		ind_mult_prog,
		ind_princ_secon,
		type_paie_adm,
		rep_etud,
		no_version_prog as no_vers_prog
		from est_admis
		where cdperm = '".strtoupper($cdperm)."' and code_prog = '$prog'
		and no_session = '$sess'";
$$base_sigare->executeSql($sql);

while($$base_sigare->recordSuivant())
{
	$sess_adm = $$base_sigare->Record["no_session"];
	$ind_etat_prog = $$base_sigare->Record["ind_etat_prog"];
	$code_mineure = $$base_sigare->Record["code_mineure"];
	$code_majeure = $$base_sigare->Record["code_majeure"];
	$code_delai_francais_app = $$base_sigare->Record["code_delai_francais_app"];
	$math_app = $$base_sigare->Record["math_app"];
	$code_dip_pre = $$base_sigare->Record["code_dip_pre"];
	$code_dcs = $$base_sigare->Record["code_dcs"];
	$code_delai_dcs = $$base_sigare->Record["code_delai_dcs"];
	$sanction_grad = $$base_sigare->Record["sanction_grad"];
	$code_prog_cegep = $$base_sigare->Record["code_prog_cegep"];
	$code_instit = $$base_sigare->Record["code_instit"];
	$code_reg = $$base_sigare->Record["code_reg"];
	$ind_mult_prog = $$base_sigare->Record["ind_mult_prog"];
	$ind_princ_secon = $$base_sigare->Record["ind_princ_secon"];
	$type_paie_adm = $$base_sigare->Record["type_paie_adm"];
	$rep_etud = $$base_sigare->Record["rep_etud"];
	$no_version_prog = $$base_sigare->Record["no_vers_prog"];
}

$sql = "select nom_long_pro, cycle_prog as cycle, code_module_p as code_mod, type_mait as typ_mait,
		nb_ses_max_ea as nb_ses_max_e, nb_ses_min_ea as nb_ses_min_e
		from programme
		where code_prog = '$prog' and no_version_prog = '$no_version_prog'";
$$base_sigare->executeSql($sql);

while ($$base_sigare->recordSuivant())
{
	$nom_long_pro = $$base_sigare->Record["nom_long_pro"];
	$cycle_prog = $$base_sigare->Record["cycle"];
	$code_module_p = $$base_sigare->Record["code_mod"];
	$type_mait = $$base_sigare->Record["typ_mait"];
	$nb_ses_max_ea = $$base_sigare->Record["nb_ses_max_e"];
	$nb_ses_min_ea = $$base_sigare->Record["nb_ses_min_e"];
}

///
// Obtient les informations du module
///
$hasModule=!trim($code_module_p)==false;

if ($hasModule)
{
	$sql = "select direct_modul1, tel_module, secr_module, courriel_module, local_module
			from modules
			where code_module = '$code_module_p'";

	$$base_sigare->executeSql($sql);

	while($$base_sigare->recordSuivant())
	{
		$direct_modul1 = $$base_sigare->Record["direct_modul1"];
		$tel_module = $$base_sigare->Record["tel_module"];
		$secr_module = $$base_sigare->Record["secr_module"];
		$courriel_module = $$base_sigare->Record["courriel_module"];
		$local_module = $$base_sigare->Record["local_module"];
	}

}

$trimestre = $saisons[strpos($sequence,substr($sess_adm,4,5))] . " " . substr($sess_adm,0,4);

$decision = "";
$info_sup = '';

$isSousCondition = false;
$feminin=(substr($cdperm,6,1) >= 5);
$isAutorise=true;
$commentaire_tfi = "Pour information suppl&eacute;mentaire concernant le TFI <a href='https://www.uqac.ca/registraire/admission/tests-de-francais/#exigences-relatives-aux-competences-linguistiques-minimales-avant-ladmission/' title='TFI' target=_blank>cliquez ici</a>";

preg_match("/\b083|084|085\b/", $code_dcs) ? $print_delai_dcs = false : $print_delai_dcs = true;
preg_match("/\b006|008|009|010|011|012|013|014|015|018|028\b/", $code_dcs) ? $print_info_sup = false : $print_info_sup = true;
preg_match("/1|2|3/", $math_app) ? $hasMathAppoint = true : $hasMathAppoint = false;
preg_match("/\b7080|7187|7191|7194|7651|7653|7654|7665|7666|7729|7798|7929|7991\b/", $prog) ? $contingent="" : $contingent = "";
preg_match("/\b8597|8598|9998|9999\b/", $prog) ? $isEtudiantLibre = true : $isEtudiantLibre = false;

$math_array = array(
				'1' => 'R&eacute;ussir le cours de math&eacute;matiques d\'appoint I 8MAT123 ',
				'2' => 'R&eacute;ussir le cours de math&eacute;matiques d\'appoint II 8MAT223 ',
				'3' => 'R&eacute;ussir les cours de math&eacute;matiques d\'appoint I 8MAT123 et d\'appoint II 8MAT223 '
			);

if ($code_dcs == "001")
{
	$decision = 'ADMIS';
	if ($feminin)
		$decision .= 'E';
	$decision .= ' D&Eacute;FINITIVEMENT';
}

if ($code_dcs >= "050" and $code_dcs <= "085")
{
	$decision = 'ADMIS';
	if ($feminin)
		$decision .= 'E';
	$decision .= ' SOUS CONDITION';
	$isSousCondition = true;
}

if ($code_dcs > "004" and $code_dcs <= "028")
{
	$decision = "CANDITATURE NON RETENUE";

	$info_sup = "Nous vous offrons la possibilit&eacute; de faire une demande d&acute;admission dans un autre programme, &agrave; condition que
	celui-ci ne soit pas contingent&eacute;. Vous pouvez communiquer avec le Bureau du registraire au 418&nbsp;545-5005 afin de nous faire
	part de votre choix.";
}

if ($code_dcs == "004")
	$decision = "VOTRE NOM EST SUR UNE LISTE D&acute;ATTENTE";

if (preg_match("/\b500|000\b/", $code_dcs))
	$decision = "DOSSIER &Agrave; L&acute;&Eacute;TUDE";

if ($code_dcs == "501")
	$decision = "D&Eacute;MARRAGE PAR COHORTE";

if ($code_dcs == "512")
	$decision = "SECOND TOUR";

if (($code_dcs >= "004" and $code_dcs <= "028") or preg_match("/\b500|501|512\b/", $code_dcs) or $rep_etud == '2')
	$isAutorise=false;
else
	$isAutorise = true;

$sql = "select desc_dcs_long
		from dcs
		where code_dcs = '$code_dcs'";
$$base_sigare->executeSql($sql);

while($$base_sigare->recordSuivant())
	$desc_dcs_long = $$base_sigare->Record["desc_dcs_long"];

$desc_dcs_050 = '';
$desc_dcs_062 = '';
$desc_dcs_063 = '';
$desc_dcs_065 = '';
$desc_dcs_080 = '';

if (preg_match("/\b051|082\b/", $code_dcs))
{
	$desc_dcs_long_1 = $desc_dcs_long;
	$sql = "select desc_dcs_long
			from dcs
			where code_dcs = '050'";
	$$base_sigare->executeSql($sql);

	while($$base_sigare->recordSuivant()) 
		$desc_dcs_long = $$base_sigare->Record["desc_dcs_long"];
	
	$desc_dcs_050 = $desc_dcs_long;
	$desc_dcs_long = $desc_dcs_long_1;
}

if (preg_match("/\b083|084|085\b/", $code_dcs))
{
	$desc_dcs_long_1 = $desc_dcs_long;
	$sql = "select desc_dcs_long
			from dcs
			where code_dcs = '080'";
	$$base_sigare->executeSql($sql);
	
	while($$base_sigare->recordSuivant())
		$desc_dcs_long = $$base_sigare->Record["desc_dcs_long"];

	$desc_dcs_080 = $desc_dcs_long;
	$desc_dcs_long = $desc_dcs_long_1;
}

if ($code_dcs == "083" )
{
	$desc_dcs_long_1 = $desc_dcs_long;
	$sql = "select desc_dcs_long
			from dcs
			where code_dcs = '062'";
	$$base_sigare->executeSql($sql);
	
	while($$base_sigare->recordSuivant())
		$desc_dcs_long = $$base_sigare->Record["desc_dcs_long"];
	
	$desc_dcs_062 = $desc_dcs_long;
	$desc_dcs_long = $desc_dcs_long_1;
}

if ($code_dcs == "084" )
{
	$desc_dcs_long_1 = $desc_dcs_long;
	$sql = "select desc_dcs_long
			from dcs
			where code_dcs = '063'";
	$$base_sigare->executeSql($sql);
	
	while($$base_sigare->recordSuivant())
		$desc_dcs_long = $$base_sigare->Record["desc_dcs_long"];
	
	$desc_dcs_063 = $desc_dcs_long;
	$desc_dcs_long = $desc_dcs_long_1;
}

if ($code_dcs == "085" )
{
	$desc_dcs_long_1 = $desc_dcs_long;
	$sql = "select desc_dcs_long
			from dcs
			where code_dcs = '065'";
	$$base_sigare->executeSql($sql);
	
	while($$base_sigare->recordSuivant())
		$desc_dcs_long = $$base_sigare->Record["desc_dcs_long"];

	$desc_dcs_065 = $desc_dcs_long;
	$desc_dcs_long = $desc_dcs_long_1;
}

if ($print_delai_dcs)
{
	$sql = "select desc_delai_dcs
			from delai_dcs
			where code_delai_dcs = '$code_delai_dcs'";
	$$base_sigare->executeSql($sql);

	while($$base_sigare->recordSuivant())
		$desc_delai_dcs = $$base_sigare->Record["desc_delai_dcs"];
}

// Math. d'appoint
$desc_delai_dcs_math = "";
if ($hasMathAppoint)
{
	$desc_delai_dcs_1 = $desc_delai_dcs;
	$code_dcs_1 = $code_dcs;

	$sql = "select desc_delai_dcs
			from delai_dcs
			where code_delai_dcs = '02'";
	$$base_sigare->executeSql($sql);

	while ($$base_sigare->recordSuivant())
		$desc_delai_dcs = $$base_sigare->Record["desc_delai_dcs"];

	$desc_delai_dcs_math = $desc_delai_dcs;
	$desc_delai_dcs = $desc_delai_dcs_1;
}

$retenu_inscription = '';
$sql = "select cdperm from retenu_inscription 
		where cdperm = '".strtoupper($cdperm)."'
		and type_retenu in ('B','E','F')";
$$base_sigare->executeSql($sql);

if ($$base_sigare->recordSuivant())
	$retenu_inscription = $$base_sigare->Record["cdperm"];


$flag_retenu = '';
if ($retenu_inscription != '') $flag_retenu = "F" ;
$flag_retenu_eb = '';
$sql = "select sta_fin_etud as sta_fin_e, date_ret_biblio as date_ret_bib, date_ret_serv_etud as date_ret_s,
		solde_age_1 as solde_1, solde_age_2 as solde_2, solde_age_3 as solde_3, solde_age_4 as solde_4,
		code_categ_etud as code_cat, sta_can_etud as statut_can, lang_mat_etud as lang_mat_etud
		from etudiant e
		where e.cdperm = '".strtoupper($cdperm)."' ";
$$base_sigare->executeSql($sql);

while ($$base_sigare->recordSuivant())
{
	$sta_fin_etud = $$base_sigare->Record["sta_fin_e"];
	$date_ret_biblio = substr($$base_sigare->Record["date_ret_bib"],0,10);
	$date_ret_serv_etud = substr($$base_sigare->Record["date_ret_s"],0,10);
	$solde_age_1 = $$base_sigare->Record["solde_1"];
	$solde_age_2 = $$base_sigare->Record["solde_2"];
	$solde_age_3 = $$base_sigare->Record["solde_3"];
	$solde_age_4 = $$base_sigare->Record["solde_4"];
	$code_categ_etud = substr($$base_sigare->Record["code_cat"],0,1);
	$sta_can_etud = $$base_sigare->Record["statut_can"];
	$lang_mat_etud = $$base_sigare->Record["lang_mat_etud"];

}

$sql = "select desc_long_franc_app
		from  delai_francais_app
		where  code_delai_francais_app = '$code_delai_francais_app'";
$$base_sigare->executeSql($sql);

while ($$base_sigare->recordSuivant())
	$desc_long_franc_app = $$base_sigare->Record["desc_long_franc_app"];

$sql = "select nom_dip
		from diplome_presente
		where code_dip_pre = '$code_dip_pre'";
$$base_sigare->executeSql($sql);

while($$base_sigare->recordSuivant())
	$nom_dip = $$base_sigare->Record["nom_dip"];

$base_adm = $nom_dip;
if ($code_dip_pre == 'DEC' or substr($code_dip_pre,0,2) == 'ED')
{
	$sql = "select nom_prog_cegep
			from prog_cegep
			where code_prog_cegep = '$code_prog_cegep'";
	$$base_sigare->executeSql($sql);

	while($$base_sigare->recordSuivant())
		$nom_prog_cegep = $$base_sigare->Record["nom_prog_cegep"];
}

if ($code_dip_pre != 'DEC' and substr($code_dip_pre,0,2) != 'ED' and $code_dip_pre != 'ADU' and $code_dip_pre !='TLR')
{
	$sql = "select nom_prog
			from programme
			where code_prog = '$code_prog_cegep'";
	$$base_sigare->executeSql($sql);

	while($$base_sigare->recordSuivant())
		$nom_prog_cegep = $$base_sigare->Record["nom_prog"];
}

if (isset($nom_prog_cegep) and $nom_prog_cegep == '')
{
	if ($code_dip_pre != 'DEC' and substr($code_dip_pre,0,2) != 'ED' and $code_dip_pre != 'ADU' and $code_dip_pre !='TLR')
	{
		$sql = "select nom_autre_prog
				from  autre_prog
				where code_autre_prog = '$code_prog_cegep'";
		$$base_sigare->executeSql($sql);

		while($$base_sigare->recordSuivant())
			$nom_prog_cegep = $$base_sigare->Record["nom_autre_prog"];
	}
}

if (isset($nom_prog_cegep) and $nom_prog_cegep != '')
	$base_adm1 = $nom_prog_cegep;
else
	$base_adm1 = "";

if ($code_dip_pre != 'ADU' and $code_dip_pre != 'TLR')
{
	$sql = "select nom_instit
			from  institution
			where code_instit = '" . $code_instit . "'";
	$$base_sigare->executeSql($sql);

	while($$base_sigare->recordSuivant())
		$nom_instit = $$base_sigare->Record["nom_instit"];
}

if (isset($nom_instit) and $nom_instit != '')
	$base_adm2 = $nom_instit;
else
	$base_adm2 = "";

$nbr = 0;
if ($flag_retenu != 'F' )
{
	$sql = "select count(cdperm) as nb
			from  a_entente_fin a
			where a.cdperm = '".strtoupper($cdperm)."'
			and a.no_session  <= '$session_insc'
			and a.no_session > '$dern_ses_fermee'
			and a.sta_entente_fin = 'A'
			and a.code_entente_fin != 'A'
			and (code_entente_fin != '@' or (code_entente_fin = '@' and date_entente_fin > 'now')) ";
	$$base_sigare->executeSql($sql);

	while ($$base_sigare->recordSuivant())
		$nbr = $$base_sigare->Record["nb"];
}

if ($nbr == 0 and $flag_retenu != 'F')
{

	$solde_ant =  $solde_age_1 + $solde_age_2 + $solde_age_3 + $solde_age_4;

	$aj_charge_fin = 0;
	$aju_regu = 0;
	$no_session = '';
	$charge_fin = 0;
	$encaisse = 0;

	$sql = "select a.no_session as no_sess , charge_fin as charge_f ,
			aj_charge_fin as aj_charge_f , aju_regu as aju_reg  , encaisse as encais,
			s.date_lim_tot_du, s.date_paie,s.date_paie2, a.balance
			from bilan_sess_fin a, sessions s
			where a.cdperm = '".strtoupper($cdperm)."'
			and a.no_session  < '$session_insc'
			and a.no_session > '$dern_ses_fermee' and
			a.no_session = s.no_session ";
	$$base_sigare->executeSql($sql);

	while($$base_sigare->recordSuivant())
	{
		$no_session = $$base_sigare->Record["no_sess"];
		$charge_fin = $$base_sigare->Record["charge_f"];
		$aj_charge_fin = $$base_sigare->Record["aj_charge_f"];
		$aju_regu = $$base_sigare->Record["aju_reg"];
		$encaisse = $$base_sigare->Record["encais"];
		$date_limite_paie = $$base_sigare->Record["date_lim_tot_du"];
		$date_paie = $$base_sigare->Record["date_paie"];
		$date_paie2 = $$base_sigare->Record["date_paie2"];
		$balance = $$base_sigare->Record["balance"];
		$solde_session = $charge_fin + $aj_charge_fin + $aju_regu - $encaisse;

		if (substr($no_session,4,1) == '2')
			$date_limite_paie = $date_paie;

		if ($current_date > $date_limite_paie)
			$solde_ant += $solde_session;
		else{
			if ($current_date > $date_paie)
				$solde_ant = $solde_ant + $solde_session - $balance;
			else
				$solde_ant = $solde_ant - $encaisse + $aju_regu;
		}
	}

	$aj_charge_fin = 0;
	$aju_regu = 0;
	$charge_fin = 0;
	$encaisse = 0;

	$sql = "select aj_charge_fin as aj_charge_f, aju_regu as aju_reg, encaisse as encais
			from bilan_sess_fin a
			where a.cdperm = '".strtoupper($cdperm)."'
			and a.no_session = '$session_insc'";
	$$base_sigare->executeSql($sql);

	while ($$base_sigare->recordSuivant())
	{
		$aj_charge_fin = $$base_sigare->Record["aj_charge_f"];
		$aju_regu = $$base_sigare->Record["aju_reg"];
		$encaisse = $$base_sigare->Record["encais"];
		$solde_ant = $solde_ant - $encaisse;
	}

	if ($aj_charge_fin < 0)
		$solde_ant += $aj_charge_fin;

	if ($aju_regu < 0)
	{
		$solde_ant += $aju_regu;

		$sql = "SELECT mont_trans_fin
				FROM effectue_trans_fin
				WHERE cdperm = '".strtoupper($cdperm)."'
				AND no_session = '$session_insc'
				AND code_trans_fin like '08%'
				AND (no_session_affect = '' or no_session_affect >= no_session)";
		$$base_sigare->executeSql($sql);

		while ($$base_sigare->recordSuivant())
		{
			$mont_trans_fin = $$base_sigare->Record["mont_trans_fin"];
			$solde_ant = $solde_ant - $mont_trans_fin;
		}
	}

	if (floatval($solde_ant) >= floatval($solde_ret_fin_ins))
		$flag_retenu = "F" ;
}

if ($code_categ_etud != 'E' and ($type_paie_adm == 'N' or $type_paie_adm == 'H') and $isAutorise)
	$flag_retenu = "F" ;

$flag_retenu .= $flag_retenu_eb;
if ($flag_retenu != '')
	$isAutorise = false;

$nb_comments = 0;
$nb_comments_exclu = 0;
$comments = '';
$comments_exclu = '';

$sql = "select a.code_comment_adm as code_comment
		from a_comment_adm a
		where a.cdperm = '".strtoupper($cdperm)."'
		and a.code_prog = '$prog'
		and a.no_session = '$sess_adm' ";
$$base_sigare->executeSql($sql);

while($$base_sigare->recordSuivant())
{
	$code_comment = $$base_sigare->Record["code_comment"];

	if (preg_match("/\b9500|9514|9600|9515|9522\b/", $code_comment))
		$nb_comments_exclu++;

	if ($code_comment < '9500' and $code_comment != '9015')
		$nb_comments++;
		
}

$isNonRetenu=($code_dcs > "004" and $code_dcs <= '028');
$isAutorise = ($nb_comments_exclu == 0 and $sess_adm < $session_officielle and $ind_etat_prog != 'I' and $ind_etat_prog != 'B');
$hasCommentaire=($nb_comments_exclu > 0 or ($rep_etud == "2" and $flag_retenu == ""));
$hasCommentaireAdm=($nb_comments>0);

?>

<table width="75%" align='center'>
<tr>
<td>
<?if ($base_sigare == $base_vxchb2) {?>
	<table width="100%" border="0" align="center" summary="" cellpadding="0" cellspacing="0">
	  <tr>
		<td align="center"><b><?echo "Dossier d'admission de <b>$prenomEtud $nomEtud ($cdperm)<br>"?></b><br /></td>
	  </tr>
	</table>
<?}?>

<table width="100%" border="0" align="center" summary="" cellpadding="0" cellspacing="0">
	<tr>
	<td width="100%" align="center" valign="top" bgcolor="#FFFFFF">
		<!-- bloc décision -->
		<table width="100%" height="100%" border="0" cellpadding="3" cellspacing="0" summary="">
		<tr>
		  <td height="20" align="center" valign="top" class="titre2 bb">
			<!-- titre du bloc -->
			D&Eacute;CISION</td>
		</tr>

		<tr>
			<td>
			<!-- contenu du bloc -->
			<table border="0" align="left" summary="">
				<tr>
					<td width="160" align="left" valign="top" class="moyengras">D&eacute;cision :</td>
					<td><b><? echo "$decision"?></b></td>
				</tr>

		<?
		if ($isNonRetenu)
		{
		?>	
			<tr>
				<td width="160" align="left" valign="top"></td>
				<td><? echo "$desc_dcs_long"?></td>
			</tr>		
		<?	
		}
		
		if ($isSousCondition)
		{
			if (preg_match("/\b083|084|085\b/", $code_dcs) and !$hasCommentaireAdm)
			{
			?>
				<tr>
					<td width="160" align="left" valign="top"></td>
					<td><? echo "$desc_dcs_080 $desc_long_franc_app"?></td>
				</tr>
				<?
				if ($code_dcs == "083")
				{
				?>
					<tr>
						<td width="160" align="left" valign="top"></td>
						<td align="left" valign="top"><? echo "$desc_dcs_062 $desc_delai_dcs"?></td>
					</tr>
				<?
				}
				if ($code_dcs == "084")
				{
				?>
					<tr>
						<td width="160" align="left" valign="top"></td>
						<td align="left" valign="top"><? echo "$desc_dcs_063 $desc_delai_dcs"?></td>
					</tr>
				<?
				}
				if ($code_dcs == "085")
				{
				?>
					<tr>
						<td width="160" align="left" valign="top"></td>
						<td align="left" valign="top"><? echo "$desc_dcs_065 $desc_delai_dcs"?></td>
					</tr>
				<?
				}
			}
			elseif ($code_dcs == "051" and $hasCommentaireAdm)
			{
			?>
				<tr>
					<td width="160" align="left" valign="top"></td>
					<td align="left" valign="top"><? echo "$desc_dcs_050 $desc_delai_dcs"?></td>
				</tr>
			<?
			}
			elseif (($code_dcs >= "050" and $code_dcs <= "085") and ($code_dcs != "051" and $code_dcs != "080"))
			{
			?>
				<tr>
					<td width="160" align="left" valign="top"></td>
					<td align="left" valign="top"><? echo "$desc_dcs_long $desc_delai_dcs"?></td>
				</tr>
			<?
			}
			elseif ($code_dcs == "080")
			{
			?>
				<tr>
					<td width="160" align="left" valign="top"></td>
					<td align="left" valign="top"><? echo "$desc_dcs_long $desc_long_franc_app"?></td>
				</tr>
			<?
			}
		}	// if isSousCondition
		?>
				<tr>
					<td width="160" align="left" valign="top" class="moyengras">Trimestre d&acute;admission :</td>
					<td align="left"><? echo "$trimestre ($sess_adm)"?></td>
				</tr>
				<tr>
					<td width="160" align="left" valign="top" class="moyengras">Programme :</td>
					<td align="left"><? echo "$nom_long_pro  ($prog)$contingent"?></td>
				</tr>

				<tr>
					<td width="160" align="left" valign="top" class="moyengras">Base d'admission :</td>
					<td align="left"><? echo "$base_adm <br /> $base_adm1 <br /> $base_adm2"?></td>
				</tr>

			</table>
			<!-- fin contenu bloc -->
			</td>
		</tr>
		<tr><td align='right' valign='top' class='bh'>&nbsp;</td></tr>
	  </table>
	  <!-- fin bloc décision -->
	</td>
	</tr>

<?

// *******************************************************************************************************************
// ****************************** BLOC CONDITION *********************************************************************
// *******************************************************************************************************************

if ($hasCommentaireAdm or $isSousCondition or $hasMathAppoint or $hasCommentaire)
{
?>
	<tr>
		<td width="100%" align="center" valign="top" bgcolor="#FFFFFF">
		<!-- bloc condition -->
			<table width="100%" height="100%" border="0" cellpadding="3" cellspacing="0" summary="">
				<tr>
				  <td height="20" align="center" valign="top" class="titre2 bb">
					<!-- titre du bloc -->
					CONDITION(S)</td>
				</tr>
				<tr>
					<td>
					<!-- contenu du bloc -->
					<table border="0" summary="">

	<?
	if ($hasMathAppoint)
	{
	?>
		<tr><td align="left" valign="top"><ul><li><? echo "$math_array[$math_app] $desc_delai_dcs_math"?></li></ul></td></tr>
	<?
	}

	if ($hasCommentaire)
	{

		if ($nb_comments_exclu > 0)
		{
			$nb_comments_exclu = 0;
			$comments_exclu = '';

			$sql = "select desc_comment_adm
					from commentaire_adm c, a_comment_adm a
					where a.cdperm = '".strtoupper($cdperm)."'
					and a.code_prog = '$prog'
					and a.no_session = '$sess_adm'
					and c.code_comment_adm = a.code_comment_adm
					and a.code_comment_adm in ('9500','9514','9600','9515','9522')";
			$$base_sigare->executeSql($sql);

			while($$base_sigare->recordSuivant())
			{
				$desc_comment_adm = $$base_sigare->Record["desc_comment_adm"];
				$nb_comments_exclu++;
				$comments_exclu = $desc_comment_adm;

				if ($nb_comments_exclu > 0)
				{
				?>
					<tr>
						<td align="left" valign="top">
							<ul><li>
								<? echo "$comments_exclu"?>
							</li></ul>
						</td>
					</tr>
				<?
				}
			}
		}
		
		if ($rep_etud == "2")
		{
		?>
			<tr>
				<td align="left" valign="top">
				<ul><li>
					<? echo "Vous avez refus&eacute; l&acute;offre d&acute;admission "?>
				</li></ul>
				</td>
			</tr>
		<?
		}

	}

	if ($hasCommentaireAdm)
	{
		$comments = "";

		$sql = "select desc_comment_adm, c.code_comment_adm, a.code_delai_comment_adm, d.desc_delai_dcs, c.ind_delai_visible
				from commentaire_adm c, a_comment_adm a
				Left Join delai_dcs d on a.code_delai_comment_adm = d.code_delai_dcs
				where a.cdperm = '".strtoupper($cdperm)."'
				and a.code_prog = '$prog'
				and a.no_session = '$sess_adm'
				and c.code_comment_adm = a.code_comment_adm
				and c.code_comment_adm != '9015'
				and c.code_comment_adm < '9500'
				and Upper(c.ind_comment_visible) in ('O',' ')
				Order by a.no_seq ";
		$$base_sigare->executeSql($sql);

		while($$base_sigare->recordSuivant())
		{
			$desc_comment_adm   	= $$base_sigare->Record["desc_comment_adm"];
			$code_comment_adm   	= $$base_sigare->Record["code_comment_adm"];
			$code_delai_comment_adm = $$base_sigare->Record["code_delai_comment_adm"];
			$desc_delai_comment 	= $$base_sigare->Record["desc_delai_dcs"];
			$ind_delai_visible 		= StrToUpper($$base_sigare->Record["ind_delai_visible"]);

			$comments = $desc_comment_adm;

			if ($comments != "")
			{
			?>
				<tr>
					<td align="left" valign="top">
						<ul>
							<li>
								<?
								$result = "";
								if ($code_delai_comment_adm == '99')
									$ind_delai_visible != 'N' ? $result = "$comments "."$desc_delai_dcs" : $result = "$comments";
								else
									$ind_delai_visible != 'N' ? print "$comments "."$desc_delai_comment" : $result = "$comments";
								($code_comment_adm == "8155") ? print "$result "."$commentaire_tfi" : print "$result";
								?>
							</li>
						</ul>
					</td>
				</tr>
			<?
			}
		}
	}
?>

					</table>
						<!-- Fin contenu -->
					</td>
				</tr>
				<tr><td align='right' valign='top' class='bh'>&nbsp;</td></tr>
			</table>
			<!-- fin bloc condition -->
		</td>
	</tr>
<?
}

// *********************************************************************************************************************************
// ************************************* PARTIE EXIGENCE(S) DE FRANÇAIS. APPELÉ AUSSI TF_UQAC **************************************
// *********************************************************************************************************************************

// Aller Chercher les informations relatives au test de français
$sql = "SELECT e.francais_app, e.reussite_tf, f.desc_francais_app
		FROM etudiant e
		Left Join francais_appoint f
		On e.francais_app = f.francais_app
		WHERE cdperm = '".strtoupper($cdperm)."'";
$$base_sigare->executeSql($sql);

If ($$base_sigare->recordSuivant())
{
	$francais_app = $$base_sigare->Record["francais_app"];
	$reussite_tf = $$base_sigare->Record["reussite_tf"];
	$desc_francais_app = $$base_sigare->Record["desc_francais_app"];
}

//Infos relatives au delai
$sql = "SELECT desc_long_franc_app
		FROM delai_francais_app
		WHERE code_delai_francais_app = '".$code_delai_francais_app."'";
$$base_sigare->executeSql($sql);

If ($$base_sigare->recordSuivant())
	$desc_delai_francais_app  = $$base_sigare->Record["desc_long_franc_app"];

$condition_francais = $desc_francais_app;
If ($code_delai_francais_app == '0' Or $code_delai_francais_app == '8')
{
	IF ($reussite_tf == '0' or $reussite_tf == '5' or $francais_app == '0')
		$condition_francais = "Satisfaite";
	Else
		$condition_francais = "Ne s&acute;applique pas";
}
ElseIf (($reussite_tf == '4' and $francais_app == '4') OR ($reussite_tf == '1' Or $reussite_tf == '2' Or $reussite_tf == '3'))
{
	If ($francais_app == '0')
		$condition_francais = "Satisfaite";
	Else
	{
		If ($reussite_tf == '4' and $francais_app == '4')
			$condition_francais = "Doit faire le test de fran&ccedil;ais de l&acute;UQAC (TF-UQAC) durant le trimestre d&acute;automne de l&acute;ann&eacute;e d&acute;admission";
		Else
			$condition_francais = $desc_francais_app.' '.$desc_delai_francais_app;
	}
}
ElseIf ($reussite_tf == '0' or $reussite_tf == '5' or $francais_app == '0')
	$condition_francais = "Satisfaite";
ElseIf ($reussite_tf == '9')
	$condition_francais = "Ne s&acute;applique pas";

If ($code_dcs != '000' and Trim(strtoupper($condition_francais)) != 'VALEUR INITIALE')
{
?>
	<tr>
		<td width="100%" align="center" valign="top" bgcolor="#FFFFFF">
		  <!-- bloc inscription -->
		  <table width="100%" height="100%" border="0" cellpadding="3" cellspacing="0" summary="">
			<tr>
			  <td height="20" align="center" valign="top" class="titre2 bb">
				<!-- titre du bloc -->
				EXIGENCE(S) DU FRAN&Ccedil;AIS
			  </td>
			</tr>
			<tr>
			  <td>
				<!-- contenu du bloc -->
				<table border="0" align="left" summary="">
				  <tr>
					<td align="left" valign="top">
					<ul><li>
							<?=$condition_francais;?>
					 </li></ul>
				   </td>
				 </tr>
				</table>
				<!-- fin contenu bloc -->
			  </td>
			</tr>
			<tr><td align='right' valign='top' class='bh'>&nbsp;</td></tr>
		  </table>
		  <!-- fin bloc exigence de francais -->
		</td>
	</tr>

<?
}

// ***************************************************** FIN BLOC TF_UQAC **********************************************************
//----------------------------------------------------------------------------------------------------------------------------------
// 														DEBUT SECTION INSCRIPTION
// *********************************************************************************************************************************
?>

  <tr>
	<td width="100%" align="center" valign="top" bgcolor="#FFFFFF">
	  <!-- bloc inscription -->
	  <table width="100%" height="100%" border="0" cellpadding="3" cellspacing="0" summary="">
		<tr>
		  <td height="20" align="center" valign="top" class="titre2 bb">
			<!-- titre du bloc -->
			INSCRIPTION</td>
		</tr>
		<tr>			
			<td align="center" valign="top"><b><br />VEUILLEZ PRENDRE NOTE QU&acute;IL N&acute;Y A<br />PAS D&acute;INSCRIPTION EN LIGNE</b><br /><br /></td>						
		</tr>
		<tr>
		  <td>
			<!-- contenu du bloc -->
			<table border="0" align="left" summary="">
			
	

<?
$mess_insc = "";
if ($code_categ_etud == 'E' and $isAutorise 
	and (preg_match("/\bM|N|O\b/", $ind_etat_prog) or ($sess_adm == $session_officielle and $ind_etat_prog = 'I')) 
	and preg_match("/\b3|4|5\b/", $sta_can_etud))
	
	$mess_insc = "Veuillez vous pr&eacute;senter au Bureau du registraire pour valider votre statut" ;

if ($mess_insc != '')
{
?>
	<tr>
		<td width="160" align="center" valign="top" class="moyengras"></td>
		<td><b><? echo $mess_insc ?></b></td>
	</tr>
<?
}

//
// VALIDATION POUR ÉTUDES AVANCÉES ----------------------------------------------------------------------------------------------
//
$mess_insc = "";
if (($sess_adm < $session_insc and $cycle_prog != '1') and ($code_dcs == '001' Or ($code_dcs > '050' and $code_dcs < '500' )))
{

	$nb_sess_prec = 0 ;
	$nb_sess_compl = 1;

	if (substr($session_insc,4,1) == '1') 
		$sess_prec = $session_insc - 8;
	else
		$sess_prec = $session_insc - 1;

	$sql = "select no_session, nb_crs_act_prg as nb_crs_act_p, type_ses
			from bilan_sess_prog
			where cdperm = '".strtoupper($cdperm)."'
			and code_prog = '$prog'
			and no_session <= '$session_insc'
			and no_session >= '$sess_adm' ";
	$$base_sigare->executeSql($sql);

	while($$base_sigare->recordSuivant())
	{
		$no_session = $$base_sigare->Record["no_session"];
		$nb_crs_act_prg = $$base_sigare->Record["nb_crs_act_p"];
		$type_ses = $$base_sigare->Record["type_ses"];
		if ($nb_crs_act_prg > 0 and $no_session < $session_insc)
			$nb_sess_compl++;
		if ($no_session == $sess_prec)
			$nb_sess_prec++;
	}

	if ($nb_ses_max_ea > 0 and $type_ses = ' ' and  $nb_ses_max_ea < $nb_sess_compl)
		$mess_insc = "Veuillez contacter le Bureau du registraire (418 545-5005) pour une autorisation de prolongation" ;

	if ($nb_sess_prec == 0)
	{
		if ($mess_insc != '')
			$mess_insc .= " et une autorisation d&acute;absence" ;
		else
			$mess_insc = "Veuillez contacter le Bureau du registraire (418 545-5005) pour une autorisation d&acute;absence" ;
	}
}

if ($mess_insc != '')
{
?>
	<tr>
		<td width="160" align="center" valign="top" class="moyengras"></td>
		<td><b><? echo $mess_insc ?></b></td>
	</tr>
<?
}

$mess_insc = "";

if ($flag_retenu != "" )
{
	$mess_insc = "Veuillez contacter" ;

	if ($flag_retenu == "FBE" )
		$mess_insc .= " le Service des ressources financi&egrave;res (418 545-5020), la Biblioth&egrave;que (418 545-5630) et le Service aux &eacute;tudiants (418 545-5355)";

	if ($flag_retenu == "FB" )
		$mess_insc .= " le Service des ressources financi&egrave;res (418 545-5020) et la Biblioth&egrave;que (418 545-5630)";

	if ($flag_retenu == "F" )
		$mess_insc .= " le Service des ressources financi&egrave;res (418 545-5020)";

	if ($flag_retenu == "BE" )
		$mess_insc .= " la Biblioth&egrave;que (418 545-5630) et le Service aux &eacute;tudiants (418 545-5355)";

	if ($flag_retenu == "B" )
		$mess_insc .= " la Biblioth&egrave;que (418 545-5630)";

	if ($flag_retenu == "E" )
		$mess_insc .= " le Service aux &eacute;tudiants (418 545-5355)";
}

if ($mess_insc != "")
{
?>
	<tr>
		<td width="160" align="center" valign="top" class="moyengras"></td>
		<td><B><? echo $mess_insc ?></B></td> 
	</tr>
<?
}

$adm_valide=true;

switch ($ind_etat_prog)
{

	case "I":

		$dern_ins = 'Aucune inscription &agrave; ce programme';

		$sql = $create."t_100 ".(($besoinAxpchcMysql)?"":" as ").
				"select max(no_session) as no_session
				from  bilan_sess_prog
				where cdperm = '".strtoupper($cdperm)."'
				and code_prog = '$prog'
				and no_session >= '$sess_adm'
				and nb_crs_act_prg >= 1
				group by type_ses $finCreate";
		$$base_sigare->executeSql($sql);

		$sql = "select t100.no_session,b.type_ses
				from ".$preTable."t_100 t100, bilan_sess_prog b
				where b.cdperm = '".strtoupper($cdperm)."'
				and b.code_prog = '$prog'
				and t100.no_session = b.no_session";
		$$base_sigare->executeSql($sql);

		while($$base_sigare->recordSuivant())
		{
			$type_ses= $$base_sigare->Record["type_ses"];
			$dern_ins = $$base_sigare->Record["no_session"];
			$dern_ins = $saisons[strpos($sequence,substr($dern_ins,4,5))] . " " . substr($dern_ins,0,4);
		}

		if ($type_ses == 'V')
				$dern_ins .= ' (En voie de graduation)';
		if ($type_ses == 'P')
				$sess_abs .= ' (Trimestre de prolongation)';
		?>

		<tr>
			<td width="160" align="left" valign="top" class="moyengras">Derni&egrave;re inscription :</td>
			<td><? echo "$dern_ins"?></td>
		</tr>
		<?
		break;

	case "B":

		$sess_abs = '<b>N\'est plus valide</b>';

		$sql = "select max(no_session) as no_session, type_ses
				from  bilan_sess_prog
				where cdperm = '".strtoupper($cdperm)."'
				and code_prog = '" . $prog  . "'
				and no_session >= '" . $sess_adm . "'
				and ind_etat_prog = 'B'
				group by type_ses";
		$$base_sigare->executeSql($sql);

		while($$base_sigare->recordSuivant())
		{
			$type_ses= $$base_sigare->Record["type_ses"];
			$sess_abs = $$base_sigare->Record["no_session"];
			$sess_abs = $saisons[strpos($sequence,substr($sess_abs,4,5))] . " " . substr($sess_abs,0,4);
		}

		if ($type_ses == 'P')
			$sess_abs .= ' (Trimestre de prolongation)';

		?>
		<tr>
			<td width='160' align='left' valign='top' class='moyengras'>Autorisation d&acute;absence :</td>
			<td><? echo "$sess_abs"?></td>
		</tr>
		<?
		break;

	default:

		if ($sess_adm < $session_officielle)
		{
			$adm_valide=false;
			?>
				<tr>
					<td width="160" align="center" valign="top" class="moyengras"></td>
					<td><b>Cette admission n&acute;est plus valide. Vous devez faire une nouvelle demande d&acute;admission</b></td>
				</tr>
			<?
		}
		break;
}
?>


				<tr>
					<td width="160" align="left" valign="top" class="moyengras">P&eacute;riode d&acute;inscription :</td>
					<td valign="top">Cliquez sur ce lien: <a href="<?=$c_cal_univers;?>" title="Calendrier universitaire" target="_blank">Calendrier universitaire</a><br></td>
				</tr>

				<?if ($hasModule){?>
				<tr>
					<td width="160" align="left" valign="top" class="moyengras">Inscription :</td>
					<td valign="top">
					<?
					if ($isEtudiantLibre)
					{
						?>
						Une fois vos cours choisis, vous devez proc&eacute;der &agrave; votre inscription en communiquant avec le Bureau du registraire &agrave; l&acute;adresse suivante :
						<a href='mailto:bdrcommissenior@uqac.ca'>bdrcommissenior@uqac.ca</a>&nbsp;T&eacute;l : 418 545-5005
						<p><a href='http://cours.uqac.ca/' title='TFI' target=_blank>Horaire des cours offerts</a></p>
						<?
					}
					else
					{
						?>
						Pr&eacute;sentez-vous directement au bureau de la secr&eacute;taire du programme (<? echo $local_module ?>) ou communiquez avec <? echo $secr_module ?> au 418&nbsp;545-5011 poste <? echo $tel_module ?>
						<?
					}
					?>
					</td>
				</tr>
				<?}?>
			</table>
			<!-- fin contenu bloc -->
		  </td>
		</tr>
		<tr><td align='right' valign='top' class='bh'>&nbsp;</td></tr>
	  </table>
	  <!-- fin bloc inscription -->
	</td>
  </tr>

</table>

</td>
</tr>

<tr>
<td>
	<table width="100%" border="0" align="center" summary="" cellpadding="0" cellspacing="0">

		<tr>
			<td>
			<?
			if ($print_info_sup and $info_sup != '')
				echo "<p><b>$info_sup</b></p>";

			if ($code_dcs >= "004" and $code_dcs <= "028")
				echo '<p>Nous esp&eacute;rons sinc&egrave;rement que vous choisirez un autre programme d&eacute;tudes de notre institution.</p>';
			elseif ($adm_valide)
			{

				if (!$isEtudiantLibre)
				{
					if ($hasModule)
					{
						echo '<p>Pour tout renseignement suppl&eacute;mentaire sur le contenu du programme, veuillez contacter votre responsable: <b>';
						echo  $direct_modul1 . ' T&eacute;l: 418 545-5011 poste ' . $tel_module;
						echo "</p>";
					}
				}
			}
			?>
			</td>
		</tr>
	</table>
</td>
</tr>

</table>
