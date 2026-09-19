?>remplace le aec_8_5_3_16_inc.sql 
Si vous faites une modification répliquez la dans sqlfactures_debug.sql*/
Les numéros de requêtes sont écrites dans le scripts pour qu elle apparaissent dans le log ça cide au debuggage quand une des reqûetes plantent
Executing query 1
<?

$sql="declare global temporary table session.t_bsp
		as 
		select distinct b.no_session, b.cdperm, ind_diff=' ',CHARGE_FIN=MONEY(0), b.regime_global, nb_cours=0, nb_charge=0, nb_trans=0,
				code_prog1 = '    ', code_prog2 = '    ', date_facture_max=date('')
		from bilan_sess_prog b
		where no_session > (select no_session = dern_ses_fermee from parametres_divers)
		and regime_global != '0'
		and no_session <= (select no_session = max(no_session) 
							from sessions s
							where date('today') >= s.date_facture
							and s.date_facture != '')
		ON COMMIT PRESERVE ROWS WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 2
<?
$sql="CREATE INDEX idxt_bsp ON session.t_bsp ( no_session, cdperm)";
$sigare->executeSql($sql);

?>
Executing query 3
<?
$sql="declare global temporary table session.t_df
		as 
		select no_session, cdperm, date_facture_max = max(date_facture) 
		from facture f
		where exists (select * from session.t_bsp t
					where t.cdperm = f.cdperm
					and t.no_session = f.no_session)
		group by no_session, cdperm
		ON COMMIT PRESERVE ROWS WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 4
<?
$sql="CREATE INDEX idxtt_t_df ON session.t_df ( no_session, cdperm)";
$sigare->executeSql($sql);

?>
Executing query 5
<?
$sql="update session.t_bsp t from session.t_df t1, facture f
		set ind_diff = 'F', charge_fin = f.charge_fin, code_prog1 = f.code_prog1, code_prog2 = f.code_prog2, nb_cours = f.nb_cours, nb_charge = f.nb_charge, nb_trans = f.nb_trans,
			date_facture_max = f.date_facture
		where f.cdperm = t.cdperm
		and f.no_session = t.no_session
	   and f.cdperm = t1.cdperm
	   and f.no_session = t1.no_session
	   and f.date_facture = t1.date_facture_max
	   and t.ind_diff = ''";
$sigare->executeSql($sql);

?>
Executing query 6
<?
$sql = "update session.t_bsp f from bilan_sess_fin b
		set ind_diff='C', charge_fin = b.charge_fin
		where ind_diff = 'F'
		and f.cdperm = b.cdperm
		and f.no_session = b.no_session
		and f.charge_fin != b.charge_fin";
$sigare->executeSql($sql);

?>
Executing query 7
<?
$sql="declare global temporary table session.t_facture_detail_charge 
		as select d.cdperm, d.no_session, date_facture = date('today'), d.code_frais_fin, d.mont_frais_fin
		from session.t_bsp f, detail_charge_fin d
		where f.cdperm = d.cdperm
		and f.no_session = d.no_session
		ON COMMIT PRESERVE ROWS
		WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 8
<?
$sql="declare global temporary table session.nb_charge
		as select no_session, cdperm, nb_charge = count(*) 
		from session.t_facture_detail_charge
		group by no_session, cdperm
		ON COMMIT PRESERVE ROWS
		WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 9
<?
$sql="update session.t_bsp f from session.nb_charge n
	set ind_diff = 'C'
	where ind_diff = 'F'
	and f.cdperm = n.cdperm
	and f.no_session = n.no_session
	and f.nb_charge != n.nb_charge";
$sigare->executeSql($sql);

?>
Executing query 10
<?
$sql="update session.t_bsp f
		set ind_diff='T'
		where ind_diff = 'F'
		and exists (select * from effectue_trans_fin e
					where f.cdperm = e.cdperm
					and f.no_session = e.no_session
					and e.code_trans_fin in ('082','092')
					and f.date_facture_max + '1 day' < e.date_trans_fin)";
$sigare->executeSql($sql);

?>
Executing query 11
<?
$sql="declare global temporary table session.t_facture_detail_trans 
		as select e.cdperm, e.no_session, date_facture = date('today'), e.code_trans_fin, e.date_trans_fin, e.mont_trans_fin
		from session.t_bsp f, effectue_trans_fin e
		where f.cdperm = e.cdperm
		and f.no_session = e.no_session
		and e.code_trans_fin in ('082','092')
		ON COMMIT PRESERVE ROWS WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 12
<?
$sql="declare global temporary table session.nb_trans as 
		select no_session, cdperm, nb_trans = count(*) 
		from session.t_facture_detail_trans
		group by no_session, cdperm
		ON COMMIT PRESERVE ROWS WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 13
<?
$sql="update session.t_bsp f from session.nb_trans n
		set ind_diff = 'T'
		where ind_diff = 'F'
		and f.cdperm = n.cdperm
		and f.no_session = n.no_session
		and f.nb_trans != n.nb_trans";
$sigare->executeSql($sql);

?>
Executing query 14
<?
$sql="update session.t_bsp f
		set ind_diff='I'
		where ind_diff = 'F'
		and exists (select * from est_inscrit i
					where f.cdperm = i.cdperm
					and f.no_session = i.no_session
					and f.date_facture_max + '1 day' < i.date_ins)";
$sigare->executeSql($sql);

?>
Executing query 15
<?
$sql="update session.t_bsp f
		set ind_diff='I'
		where ind_diff = 'F'
		and exists (select * from bordereaux_transf i
					where f.cdperm = i.cdperm
					and f.no_session = i.no_session
					and f.date_facture_max + '1 day' < i.date_ins)";
$sigare->executeSql($sql);

?>
Executing query 16
<?
$sql="update session.t_bsp f
		set ind_diff='R'
		where ind_diff = 'F'
		and exists (select * from bilan_sess_prog b
					where b.cdperm = f.cdperm
					and b.no_session = f.no_session
					and b.regime_global != f.regime_global)";
$sigare->executeSql($sql);

?>
Executing query 17
<?
$sql="update session.t_bsp f
		set ind_diff='M'
		where ind_diff = 'F'
		and exists (select * from bilan_sess_prog i
					where f.cdperm = i.cdperm
					and f.no_session = i.no_session
					and f.date_facture_max + '1 day' < i.date_maj)";
$sigare->executeSql($sql);

/* Identifier parmi ceux qui ont eu une facture et qui ont eu des
** modifications dans leurs cours (autres que des cours ajoutés), ceux qui
** ont des différences
/* si le nb_cours est différent, on refait un facture */
/* compter le nb_cours */
?>
Executing query 18
<?
$sql="declare global temporary table session.t_facture_detail_cours as
		select distinct i.cdperm, i.no_session, date_facture = date('today'),i.sigle_cours, i.grp_cours, i.sta_ins, i.date_ins,
				remarque='                              ',i.code_prog, code_instit = '978003'
				from session.t_bsp f, est_inscrit i
		where f.cdperm = i.cdperm
		and f.no_session = i.no_session
		and i.sta_ins not in ('Z','X')
		ON COMMIT PRESERVE ROWS WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 19
<?
$sql="update session.t_facture_detail_cours d from cohortes_crs_gr c
		set remarque = 'Cohorte 30 jours'
		where d.no_session = c.no_session
		and d.sigle_cours = c.sigle_cours
		and d.grp_cours = c.grp_cours";
$sigare->executeSql($sql);

?>
Executing query 20
<?
$sql="insert into session.t_facture_detail_cours
		select distinct i.cdperm, i.no_session, date_facture = date('today'), i.sigle_cours, grp_cours='', i.sta_ins, i.date_ins, remarque='Cours AEHE                    ',i.code_prog, i.code_instit
		from session.t_bsp f, bordereaux_transf i
		where f.cdperm = i.cdperm
		and f.no_session = i.no_session
		and i.sta_ins not in ('Z','X')";
$sigare->executeSql($sql);

?>
Executing query 21
<?
$sql="declare global temporary table session.nb_cours
	as select no_session, cdperm, nb_cours = count(*) 
	from session.t_facture_detail_cours
	group by no_session, cdperm
	ON COMMIT PRESERVE ROWS
	WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 22
<?
$sql="update session.t_bsp f from session.nb_cours n
		set ind_diff='I'
		where ind_diff = 'M'
		and f.cdperm = n.cdperm
		and f.no_session = n.no_session
		and f.nb_cours != n.nb_cours";
$sigare->executeSql($sql);

?>
Executing query 23
<?
$sql="update session.t_facture_detail_cours t 
		set remarque = 'COURS ANNULÉ PAR L''ÉTUDIANT'
		where sta_ins in ('E','F')";
$sigare->executeSql($sql);

?>
Executing query 24
<?
$sql="update session.t_facture_detail_cours t 
	set remarque = 'COURS ANNULÉ PAR L''UQAC'
	where sta_ins in ('U','V','W')";
$sigare->executeSql($sql);

?>
Executing query 25
<?
$sql="update session.t_bsp f
		set ind_diff = 'I'
		where ind_diff in ('M','F')
		and exists (select * from facture_detail_cours c, session.t_facture_detail_cours t
					where c.cdperm = t.cdperm
					and c.no_session = t.no_session
					and c.code_prog = t.code_prog
					and c.sigle_cours = t.sigle_cours
					and c.grp_cours = t.grp_cours
					and c.date_ins = t.date_ins
					and c.code_instit = t.code_instit
					and c.cdperm = f.cdperm
					and c.no_session = f.no_session
					and c.date_facture = f.date_facture_max
					and (c.sta_ins != t.sta_ins or c.remarque != t.remarque))";
$sigare->executeSql($sql);

?>
Executing query 26
<?
$sql="declare global temporary table session.t_t2
		as select distinct b.no_session, b.cdperm, b.code_prog, b.ind_etat_prog, b.code_reg, b.nb_crs_act_prg, p.cycle_prog, ind_doub= 0
		from bilan_sess_prog b, programme p, session.t_bsp f
		where b.no_session = f.no_session
		and b.cdperm = f.cdperm
		and b.code_prog = p.code_prog
		and exists (select * from session.t_facture_detail_cours i
					where b.cdperm = i.cdperm
					and b.no_session = i.no_session
					and b.code_prog = i.code_prog)
		ON COMMIT PRESERVE ROWS	WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 27
<?
$sql="update session.t_t2 t1
		set ind_doub = 2
		where exists (select * from session.t_t2 t2
						where t1.cdperm = t2.cdperm
						and t1.no_session = t2.no_session
						and t1.code_prog != t2.code_prog)";
$sigare->executeSql($sql);

?>
Executing query 28
<?
$sql="declare global temporary table session.t_t3 
		as select distinct no_session, cdperm, code_prog1='    ', code_prog2='    '
		from session.t_facture_detail_cours
		ON COMMIT PRESERVE ROWS WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 29
<?
$sql="update session.t_t3 f from session.t_t2 t2
		set code_prog1 = t2.code_prog 
		where ind_doub = 0
		and f.cdperm = t2.cdperm
		and f.no_session = t2.no_session";
$sigare->executeSql($sql);

?>
Executing query 30
<?
$sql="delete from session.t_t2 where ind_doub = 0";
$sigare->executeSql($sql);

?>
Executing query 31
<?
$sql="update session.t_t2 t1
	  set ind_doub = 3
	  where exists (select cdperm, count(*) from session.t_t2 t2
					where t1.cdperm = t2.cdperm
					and t1.no_session = t2.no_session
					group by cdperm
					having count(*) > 2)";
$sigare->executeSql($sql);

?>
Executing query 32
<?
$sql="update session.t_t2 set ind_doub = 4
		where ind_doub = 3 
		and (ind_etat_prog != 'I' or code_reg > 3)";
$sigare->executeSql($sql);

?>
Executing query 33
<?
$sql="delete from session.t_t2 t
		where ind_doub = 4
		and exists (select * from session.t_t2 t2
					where t2.cdperm = t.cdperm
					and t2.no_session = t.no_session
					and t2.ind_doub != 4)";
$sigare->executeSql($sql);

?>
Executing query 34
<?
$sql="update session.t_t2 t1
	  set ind_doub = 2
		where ind_doub != 2
		and exists (select cdperm, count(*) from session.t_t2 t2
					where t1.cdperm = t2.cdperm
					and t1.no_session = t2.no_session
					group by cdperm
					having count(*) = 2)";
$sigare->executeSql($sql);

?>
Executing query 35
<?
$sql="update session.t_t2 t1
		set ind_doub = 5
		where ind_doub = 4
		and exists
		(select * from session.t_t2 t2
		where t1.cdperm = t2.cdperm
		and t1.no_session = t2.no_session
		and t1.code_prog != t2.code_prog
		and t1.code_reg > t2.code_reg
		and t1.nb_crs_act_prg = t2.nb_crs_act_prg)";
$sigare->executeSql($sql);

?>
Executing query 36
<?
$sql="delete from session.t_t2 where ind_doub = 5";
$sigare->executeSql($sql);

?>
Executing query 37
<?
$sql="update session.t_t2 t1
		set ind_doub = 5
		where ind_doub = 4
		and exists
		(select * from session.t_t2 t2
		where t1.cdperm = t2.cdperm
		and t1.no_session = t2.no_session
		and t1.code_prog != t2.code_prog
		and t1.code_reg = t2.code_reg
		and t1.nb_crs_act_prg < t2.nb_crs_act_prg)";
$sigare->executeSql($sql);

?>
Executing query 38
<?
$sql="delete from session.t_t2 where ind_doub = 5";
$sigare->executeSql($sql);

?>
Executing query 39
<?
$sql="declare global temporary table session.t_t4 as 
		select no_session, cdperm, code_prog=min(code_prog) 
		from session.t_t2 t1 where ind_doub = 4
		group by no_session, cdperm
		ON COMMIT PRESERVE ROWS
		WITH NORECOVERY";
$sigare->executeSql($sql);

?>
Executing query 40
<?
$sql="update session.t_t2 t1 from session.t_t4 t4
		set ind_doub = 5
		where t1.cdperm = t4.cdperm
		and t1.no_session = t4.no_session
		and t1.code_prog = t4.code_prog";
$sigare->executeSql($sql);

?>
Executing query 41
<?
$sql="delete from session.t_t2 where ind_doub = 4";
$sigare->executeSql($sql);

?>
Executing query 42
<?
$sql="update session.t_t2 t1 set ind_doub = 1 
		where ind_doub != 2
		and exists (select cdperm, count(*) from session.t_t2 t2
					where t1.cdperm = t2.cdperm
					and t1.no_session = t2.no_session
					group by cdperm
					having count(*) = 1)";
$sigare->executeSql($sql);

?>
Executing query 43
<?
$sql="update session.t_t2 t1 set ind_doub = 2
		where ind_doub != 2
		and exists (select cdperm, count(*) from session.t_t2 t2
					where t1.cdperm = t2.cdperm
					and t1.no_session = t2.no_session
					group by cdperm
					having count(*) = 2)";
$sigare->executeSql($sql);

?>
Executing query 44
<?
$sql="update session.t_t2 t1 from session.t_t2 t2
		set ind_doub = 1
		where t1.ind_doub=2
		and t2.ind_doub=2
		and  t1.cdperm = t2.cdperm
		and t1.no_session = t2.no_session
		and t1.code_prog != t2.code_prog
		and t1.cycle_prog > t2.cycle_prog";
$sigare->executeSql($sql);

?>
Executing query 45
<?
$sql="update session.t_t2 t1 from session.t_t2 t2
		set ind_doub = 1
		where t1.ind_doub=2
		and t2.ind_doub=2
		and  t1.cdperm = t2.cdperm
		and t1.no_session = t2.no_session
		and t1.code_prog != t2.code_prog
		and t1.code_reg < t2.code_reg";
$sigare->executeSql($sql);

?>
Executing query 46
<?
$sql="update session.t_t2 t1 from session.t_t2 t2
		set ind_doub = 1
		where t1.ind_doub=2
		and t2.ind_doub=2
		and  t1.cdperm = t2.cdperm
		and t1.no_session = t2.no_session
		and t1.code_prog != t2.code_prog
		and t1.nb_crs_act_prg > t2.nb_crs_act_prg";
$sigare->executeSql($sql);

?>
Executing query 47
<?
$sql="update session.t_t2 t1 from session.t_t2 t2
		set ind_doub = 1
		where t1.ind_doub = 2
		and t2.ind_doub = 2
		and t1.cdperm = t2.cdperm
		and t1.no_session = t2.no_session
		and t1.code_prog < t2.code_prog";
$sigare->executeSql($sql);

?>
Executing query 48
<?
$sql="update session.t_t2 t1 from session.t_t2 t2
		set ind_doub = 1
		where t1.ind_doub = 3
		and t2.ind_doub = 3
		and t1.cdperm = t2.cdperm
		and t1.no_session = t2.no_session 
		AND t1.code_prog  = (SELECT MAX(code_prog) FROM session.t_t2 WHERE cdperm = t1.cdperm AND no_session = t1.no_session AND ind_doub = 3)";
$sigare->executeSql($sql);

?>
Executing query 49
<?
$sql="update session.t_t2 t1 from session.t_t2 t2
		set ind_doub = 2
		where t1.ind_doub = 3
		and t2.ind_doub = 3
		and t1.cdperm = t2.cdperm
		and t1.no_session = t2.no_session 
		AND t1.code_prog  = (SELECT MAX(code_prog) FROM session.t_t2 WHERE cdperm = t1.cdperm AND no_session = t1.no_session AND ind_doub = 3)";
$sigare->executeSql($sql);

?>
Executing query 50
<?
$sql="update session.t_t3 t3 from session.t_t2 t2
		set code_prog1 = t2.code_prog
		where t3.cdperm = t2.cdperm
		and t3.no_session = t2.no_session
		and t2.ind_doub = 1";
$sigare->executeSql($sql);

?>
Executing query 51
<?
$sql="update session.t_t3 t3 from session.t_t2 t2
		set code_prog2 = t2.code_prog
		where t3.cdperm = t2.cdperm
		and t3.no_session = t2.no_session
		and t2.ind_doub = 2";
$sigare->executeSql($sql);

?>
Executing query 52
<?
$sql="update session.t_bsp f from session.t_t3 t
		set ind_diff='P'
		where ind_diff in ('M','F')
		and f.cdperm = t.cdperm
		and f.no_session = t.no_session
		and (f.code_prog1 != t.code_prog1 or f.code_prog2 != t.code_prog2)";
$sigare->executeSql($sql);

/* ON FAIT DES FACTURES POUR CEUX DONT IND_DIFF = '', C, T, I, R, P
	** ' ': N'ONT JAMAIS EU DE FACTURE
	**   C: LA CHARGE A CHANGÉ
	**   T: DES TRANS.FIN. 082, 092 ONT ÉTÉ AJOUTÉES
	**   I: DES INSCRIPTIONS ONT CHANGÉS
	**   R: LE RÉGIME A CHANGÉ
	**   P: LES PROGRAMMES DE L'ÉTUDIANT ONT CHANGÉS*/
	
?>
Executing query 53
<?
$sql="delete from session.t_bsp where ind_diff in ('F','M')";
$sigare->executeSql($sql);

?>
Executing query 54
<?
$sql="update session.t_bsp t from session.t_t3 t3
		set code_prog1 = t3.code_prog1, code_prog2 = t3.code_prog2
		where t.cdperm = t3.cdperm
		and t.no_session = t3.no_session;";
$sigare->executeSql($sql);

?>
Executing query 55
<?
$sql="update session.t_bsp t from bilan_sess_fin b
		set charge_fin = b.charge_fin
		where t.cdperm = b.cdperm
		and t.no_session =  b.no_session";
$sigare->executeSql($sql);

?>
Executing query 56
<?
$sql="delete from session.t_bsp 
		where charge_fin = 0 and code_prog1 = '' and ind_diff = ''";
$sigare->executeSql($sql);

?>
Executing query 57
<?
$sql="update session.t_bsp t from session.nb_charge n
	set nb_charge = n.nb_charge
	where t.cdperm = n.cdperm
	and t.no_session = n.no_session";
$sigare->executeSql($sql);

?>
Executing query 58
<?
$sql="update session.t_bsp t from session.nb_trans n
		set nb_trans = n.nb_trans
		where t.cdperm = n.cdperm
		and t.no_session = n.no_session";
$sigare->executeSql($sql);

?>
Executing query 59
<?
$sql="update session.t_bsp t from session.nb_cours n
		set nb_cours = n.nb_cours
		where t.cdperm = n.cdperm
		and t.no_session = n.no_session";
$sigare->executeSql($sql);

/*mettre a jour les données des factures qui sont today
 Ce sont des facture qui ont été lancé par aef_8_5_3_16 facture a l unité*/
 
?>
Executing query 60
<?
$sql="update facture f
	from session.t_bsp t
	set f.code_prog1=t.code_prog1, 
		f.code_prog2=t.code_prog2,
		f.regime_global=t.regime_global ,
		f.charge_fin=t.charge_fin ,
		f.nb_cours=t.nb_cours,
		f.nb_charge=t.nb_charge,
		f.nb_trans=t.nb_trans,
		f.date_pdf = ''
	where f.date_facture = 'today'
	and f.cdperm = t.cdperm
	and f.no_session = t.no_session";
$sigare->executeSql($sql);


?>
Executing query 61
<?
/*la dernière close du where celle ci ---> "and t.cdperm not in (select cdperm from facture f
								where f.cdperm = t.cdperm
								and f.no_session = t.no_session
								and f.date_facture = 'today')"
ce sont des factures à l'unité qui ont été demandées il faut les exclure du insert sinon ca va faire un duplicate key. Il y a une row c'est qu elle été inséré par l'interface aef_8_5_3_16 
IMPORTANT IMPORTANT IMPORTANT la note sui suit
Si l etudiant a déjà une facture de produite aujd sa nouvelle facture sera prouite le lendemain*/

$sql="insert into facture (facture_id, cdperm, no_session, date_facture, date_pdf, code_prog1, code_prog2, regime_global, charge_fin, nb_cours, nb_charge, nb_trans) 
		select facture_id.nextval, t.* 
		from (select distinct b.cdperm, b.no_session, date_facture = 'today',
					date_pdf = '', t.code_prog1, t.code_prog2,
					b.regime_global, t.charge_fin, t.nb_cours, t.nb_charge, t.nb_trans
					from session.t_bsp t, bilan_sess_prog b
					where t.cdperm = b.cdperm
					and t.no_session = b.no_session			
					and b.regime_global != '0'
					and t.cdperm not in (select cdperm from facture f
								where f.cdperm = t.cdperm
								and f.no_session = t.no_session
								and f.date_facture = 'today')) t";
$sigare->executeSql($sql);

?>
Executing query 62
<?
$sql="delete 
		from facture_detail_cours a
		where exists ( select 1 from session.t_bsp f where f.cdperm = a.cdperm and f.no_session = a.no_session and 'today' = a.date_facture )";

$sigare->executeSql($sql);

?>
Executing query 63
<?
$sql="insert into facture_detail_cours
		select i.*
		from session.t_bsp f, session.t_facture_detail_cours i
		where f.cdperm = i.cdperm
		and f.no_session = i.no_session
		and f.cdperm not in (select cdperm from facture_detail_cours fac
								where fac.cdperm = i.cdperm
								and fac.no_session = i.no_session
								and fac.date_facture = 'today')";
$sigare->executeSql($sql);

?>
Executing query 64
<?
$sql="delete 
		from facture_detail_charge a
		where exists ( select 1 from session.t_bsp f where f.cdperm = a.cdperm and f.no_session = a.no_session and 'today' = a.date_facture )";
		
$sigare->executeSql($sql);

?>
Executing query 65
<?
$sql="insert into facture_detail_charge
		select d.*
		from session.t_bsp f, session.t_facture_detail_charge d
		where f.cdperm = d.cdperm
		and f.no_session = d.no_session
		and f.cdperm not in (select cdperm from facture_detail_charge fac
						where fac.cdperm = d.cdperm
						and fac.no_session = d.no_session
						and fac.date_facture = 'today')";
$sigare->executeSql($sql);

?>
Executing query 66
<?
$sql="delete 
		from facture_detail_trans a
		where exists ( select 1 from session.t_bsp f where f.cdperm = a.cdperm and f.no_session = a.no_session and 'today' = a.date_facture )";

$sigare->executeSql($sql);

?>
Executing query 67
<?
$sql="insert into facture_detail_trans
		select e.*
		from session.t_bsp f, session.t_facture_detail_trans e
		where f.cdperm = e.cdperm
		and f.no_session = e.no_session
		and f.cdperm not in (select cdperm from facture_detail_trans fac
						where fac.cdperm = e.cdperm
						and fac.no_session = e.no_session
						and fac.date_facture = 'today')";
$sigare->executeSql($sql);
