$!-------------------------------------------------------------------------!
$!
$!	PROCÉDURE DE GÉNÉRATION DE LA LISTE DE POINTAGE DES CC ET SS
$!
$!
$!	P1 = trimestre de la liste de pointage
$!	P2 = épuration des eqe 'O' ou 'N'
$!	P3 = courriel de réception
$!
$!-------------------------------------------------------------------------!
$!
$set verify
$!
$!=========================== DÉTECTION VS/VX =============================
$!
$set noverify
$!
$ @[ln.__ENV__.sources]global.com
$ USERNAME=F$TRNLNM("USERNAME")
$ NODE=F$TRNLNM("NODE")
$ PRODUCTION=F$TRNLNM("PRODUCTION")
$ VNODE=F$TRNLNM("VNODE")
$!
$set verify
$ WRITE SYS$OUTPUT "EXECUTION SUR LE --> ''node'"
$!
$!==== CRÉATION DU FICHIER ET DE LA TABLE DE TRANSMISSION DU TRIMESTRE ====
$!
$@[ln.__ENV__.sources]subs 'P1
$!
$  esql 'VNODE
\continue
drop table tt_t_trim_param
\p\g
create table tt_t_trim_param
(no_session varchar(5) not null with default)
\p\g
copy tt_t_trim_param
(no_session = c0nl)
from 'param.out'
\p\g\q
$!
$!======== CRÉATION DES FICHIERS ET DES TABLES DES CC ET SS ===============
$!
$purge/keep=3 fm*.dat
$ass/user_mode fmsess.dat fmsess
$ass/user_mode param.out fparam
$ass/user_mode fmatr.dat fmatr
$ RUN [ln.__ENV__.bin.apps]gap_2_4_1_1.exe
$!
$ RUN [ln.__ENV__.bin.apps]gap_2_4_1_1_suite.exe
$RENAME /NEW_VERSION fmsess.dat fmsess_cc.dat
$RENAME /NEW_VERSION ftransfert.dat ftransfert_cc.dat
$RENAME /NEW_VERSION fmatr.dat fmatr_cc.dat
$!
$!=== table nécessaire à gap_2_4_1_*a_20092.qcb pour sauvé CCSS entre les listes ===
$  esql 'VNODE
\continue
drop table tt_t_tache_cc_ss
\p\g
create table tt_t_tache_cc_ss
as select * from tt_t_fmsess_tab
\p\g\q
$!==================================================================================
$!
$purge/keep=3 fm*.dat
$ass/user_mode fmsess.dat fmsess
$ass/user_mode param.out fparam
$ass/user_mode fmatr.dat fmatr
$ RUN [ln.__ENV__.bin.apps]gap_2_4_1_2.exe
$!
$ RUN [ln.__ENV__.bin.apps]gap_2_4_1_1_suite.exe
$RENAME /NEW_VERSION fmsess.dat fmsess_ss.dat
$RENAME /NEW_VERSION ftransfert.dat ftransfert_ss.dat
$RENAME /NEW_VERSION fmatr.dat fmatr_ss.dat
$!
$!=== table nécessaire à gap_2_4_1_*a_20092.qcb pour sauvé CCSS entre les listes ===
$  esql 'VNODE
\continue
insert into tt_t_tache_cc_ss
select * from tt_t_fmsess_tab
\p\g\q
$!==================================================================================
$!
$!====================== GÉNÉRATION DE LA LISTE DES CC ====================
$!
$ aprotection=F$FILE_ATTRIBUTES("fmsess_cc.dat","PRO")
$ APPEND /PROTECTION=('aprotection') ftransfert_cc.dat fmsess_cc.dat
$ SHELL /ln/__ENV__/sources/gac_2_4_1.sh fmsess_cc.dat
$ sort /key=(position:8,size:40) /key=(position:2,size:6) /key=(position:48,size:5,descending) /key=(position:57,size:12) fmsess_cc.dat fmsest.dat
$!
$  esql 'VNODE
drop table tt_t_eqe
\g
drop table tt_t_cop
\g
create table tt_t_eqe
(no_dept varchar(1) not null with default,
no_session varchar(5) not null with default,
no_emp c6 not null with default,
sigle_cours varchar(9) not null with default,
pnt money not null with default)
\g
drop table tt_t_ajustement_pointage
\g
create table tt_t_ajustement_pointage
(no_dept varchar(1) not null with default,
no_emp char(6) not null with default,
trim_cours char(8) not null with default,
sigle_cours char(9) not null with default,
grp_cours char(3) not null with default,
etat_cours char(1) not null with default,
credit_cours decimal(5,2) not null with default,
pourc_tache decimal(4,3) not null with default,
ajustement decimal(4,3) not null with default,
type_ens char(1) not null with default)
\g \q
$ass/user_mode fmsest.dat fmsest
$ass/user_mode param.out fparam
$ass/user_mode fmatr_cc.dat fmatr
$ass/user_mode aer_4_5_3_19.lis fich_impr
$ RUN [ln.__ENV__.bin.apps]gap_2_4_1_1a_20092.exe
$ rparams="(cod2=\""''P1'\"",cod3=\""C\"")"
$  ereport 'VNODE AER_4_5_3_19 "''rparams'" +t -d
$  esql 'VNODE
drop table tt_t_cop
\g\q
$ rparams="(cod2=\""''P1'\"",cod3=\""C\"")"
$  ereport 'VNODE AER_4_5_3_19A "''rparams'" +t -d
$  esql 'VNODE
delete from a_un_pnt
\g
insert into a_un_pnt select distinct no_emp,no_dept,pnt=tot_pourc + tot_pnt_ses from tt_t_cop
\g
delete from archive_a_un_pnt where no_session in (select no_session from tt_t_trim_param)
\g
insert into archive_a_un_pnt select no_session=p.no_session,t.no_emp,t.no_dept, session_cours=t.no_session,
pnt_session_tache=sum(t.pourc_tache), pnt_session=t.tot_pnt_par_ses,
pnt= t.tot_pourc + t.tot_pnt_ses from tt_t_cop t, tt_t_trim_param p where t.ind_tri not like '%B'
group by t.no_session, t.no_emp, t.no_dept, t.no_session,
t.tot_pnt_par_ses, t.tot_pourc + t.tot_pnt_ses, p.no_session
\g\q
$!
$!========================= MISE À JOUR DES EQE CC ========================
$!
$if ''P2' .eqs. "O"
$then
$  esql 'VNODE
	delete from a_un_eqe
	t where not exists
	(select no_emp,no_dept from a_un_pnt t1 where t.no_emp=t1.no_emp and
	t.no_dept = t1.no_dept )
	\g
	create table tt_t_eqe_nouv as
	select no_emp,no_session,sigle_cours,no_dept,pnt=0.0
	from tt_t_eqe
	\g
	update tt_t_eqe_nouv t from cours c
	set no_dept = c.no_dept
	where c.sigle_cours = t.sigle_cours and t.no_dept = ' '
	\g
	update tt_t_eqe_nouv t from a_un_pnt a
	set pnt = a.pnt
	where t.no_emp = a.no_emp and t.no_dept = a.no_dept
	\g
	delete from tt_t_eqe_nouv
	where pnt = 0.0
	\g
	delete from tt_t_eqe_nouv
	t where exists
	(select no_emp,sigle_cours,no_dept from a_un_eqe t1 where
	t.no_emp = t1.no_emp and t.sigle_cours = t1.sigle_cours
	and t.no_dept = t1.no_dept)
	\g
	select * from tt_t_eqe_nouv
	\g
	insert into a_un_eqe
	(no_emp,no_session,sigle_cours,no_dept)
	select distinct no_emp,no_session,sigle_cours,no_dept
	from tt_t_eqe_nouv
	\g
	drop table tt_t_eqe_nouv
	\g
	insert into a_un_eqe
	(no_emp,no_session,sigle_cours,no_dept)

	Select aue.no_emp, aue.no_session, aue.sigle_cours, t.no_dept_transf from
	a_un_eqe aue,
	(select distinct f.no_emp, f.no_dept as no_dept_transf, o.no_dept as no_dept_orig
	from fmsess_tab f,
	(select distinct cdt.no_dept_transfert,cdt.sigle_cours, c.no_dept
	from cours_dept_transfert cdt, cours c
	where cdt.sigle_cours = c.sigle_cours) as o
	where f.transfert = 'O' and
	o.sigle_cours = f.sigle_cours and
	f.no_dept != o.no_dept) as t
	where
	aue.no_emp = t.no_emp and
	aue.no_dept = t.no_dept_orig and
	not exists
	(select * from
	a_un_eqe aue2
	where
	aue.no_emp = aue2.no_emp and
	aue. sigle_cours = aue2.sigle_cours and
	t.no_dept_transf = aue2.no_dept) \g

	insert into a_un_eqe
	(no_emp,no_session,sigle_cours,no_dept)
	select distinct aue.no_emp, max(aue.no_session),
	edt.sigle_cours_transfert,edt.no_dept_transfert from
	a_un_eqe aue, eqe_dept_transfert edt
	where aue.sigle_cours = edt.sigle_cours and
	aue.no_dept = edt.no_dept_transfert and
	not exists
	(select * from
	a_un_eqe aue2
	where
	aue.no_emp = aue2.no_emp and
	edt.sigle_cours_transfert = aue2. sigle_cours and
	edt.no_dept_transfert = aue2.no_dept)
	group by aue.no_emp, edt.sigle_cours_transfert,
	edt.no_dept_transfert \g\q
$endif
$!=== table nécessaire au cacul du pointage global===
$  esql 'VNODE
\continue
drop table tt_t_fmsess_tab_cc_ss
\p\g
create table tt_t_fmsess_tab_cc_ss
as select *,'cc' as type from fmsess_tab
\p\g\q
$!
$!=============== ENVOI DES RAPPORTS DES CC PAR COURRIEL ==================
$!
$ SHELL filemanager -c -t mac2pdf60 -s -n aer_4_5_3_19_cc.pdf -i -b aer_4_5_3_19.lis
$!
$copy [ln.__ENV__.sources]entete_14x8_cpi12_rv.ps aer_4_5_3_19.ps
$ aprotection=F$FILE_ATTRIBUTES("aer_4_5_3_19.ps","PRO")
$ APPEND /PROTECTION=('aprotection') aer_4_5_3_19.lis aer_4_5_3_19.ps
$!
$!
$!
$! SHELL filemanager -c -t mac2pdf60p -s -n aer_4_5_3_19a_cc.pdf -i -b aer_4_5_3_19a.lis
$!
$purge/keep=4 aer_4_5_3_19*.*
$!
$!====================== GÉNÉRATION DE LA LISTE DES SS ====================
$!
$ aprotection=F$FILE_ATTRIBUTES("fmsess_ss.dat","PRO")
$ APPEND /PROTECTION=('aprotection') ftransfert_ss.dat fmsess_ss.dat
$ SHELL /ln/__ENV__/sources/gac_2_4_1.sh fmsess_ss.dat
$ sort /key=(position:8,size:40) /key=(position:2,size:6) /key=(position:48,size:5,descending) /key=(position:57,size:12) fmsess_ss.dat fmsest.dat
$!
$  esql 'VNODE
drop table tt_t_eqe_sup
\g
drop table tt_t_cop
\g
create table tt_t_eqe_sup
(no_dept varchar(1) not null with default,
no_session varchar(5) not null with default,
no_emp c6 not null with default,
sigle_cours varchar(9) not null with default,
pnt money not null with default)
\g\q
$ass/user_mode fmsest.dat fmsest
$ass/user_mode param.out fparam
$ass/user_mode fmatr_ss.dat fmatr
$ass/user_mode aer_4_5_3_19.lis fich_impr
$ RUN [ln.__ENV__.bin.apps]gap_2_4_1_2a_20092.exe
$!
$ rparams="(cod2=\""''P1'\"")"
$ ereport 'VNODE AER_4_5_3_19c "''rparams'" +t -d
$ SHELL filemanager -c -t mac2pdf60 -s -n aer_4_5_3_19c.pdf -i -b aer_4_5_3_19c.lis
$!
$ rparams="(cod2=\""''P1'\"",cod3=\""S\"")"
$  ereport 'VNODE AER_4_5_3_19 "''rparams'" +t -d
$  esql 'VNODE
drop table tt_t_cop
\g\q
$ rparams="(cod2=\""''P1'\"",cod3=\""S\"")"
$  ereport 'VNODE AER_4_5_3_19A "''rparams'" +t -d
$  esql 'VNODE
delete from a_un_pnt_sup
\g
insert into a_un_pnt_sup select distinct no_emp,no_dept,pnt=tot_pourc + tot_pnt_ses from tt_t_cop
\g
delete from archive_a_un_pnt_sup where no_session in (select no_session from tt_t_trim_param)
\g
insert into archive_a_un_pnt_sup select no_session=p.no_session,t.no_emp,t.no_dept, session_cours=t.no_session,
pnt_session_tache=sum(t.pourc_tache), pnt_session=t.tot_pnt_par_ses,
pnt= t.tot_pourc + t.tot_pnt_ses from tt_t_cop t, tt_t_trim_param p where t.ind_tri not like '%B'
group by t.no_session, t.no_emp, t.no_dept, t.no_session,
t.tot_pnt_par_ses, t.tot_pourc + t.tot_pnt_ses , p.no_session
\g\q
$!
$!======================== MISE À JOUR DES EQE SUP. =======================
$!
$if ''P2' .eqs. "O"
$then
$  esql 'VNODE
	delete from a_un_eqe_sup
	t where not exists
	(select no_emp,no_dept from a_un_pnt_sup t1 where t.no_emp=t1.no_emp and
	t.no_dept = t1.no_dept )
	\g
	create table tt_t_eqe_nouv_sup as
	select no_emp,no_session,sigle_cours,no_dept,pnt=0.0
	from tt_t_eqe_sup
	\g
	update tt_t_eqe_nouv_sup t from cours c
	set no_dept = c.no_dept
	where c.sigle_cours = t.sigle_cours and t.no_dept = ' '
	\g
	update tt_t_eqe_nouv_sup t from a_un_pnt_sup a
	set pnt = a.pnt
	where t.no_emp = a.no_emp and t.no_dept = a.no_dept
	\g
	delete from tt_t_eqe_nouv_sup
	where pnt = 0.0
	\g
	delete from tt_t_eqe_nouv_sup
	t where exists
	(select no_emp,sigle_cours,no_dept from a_un_eqe_sup t1 where
	t.no_emp = t1.no_emp and t.sigle_cours = t1.sigle_cours
	and t.no_dept = t1.no_dept)
	\g
	select * from tt_t_eqe_nouv_sup
	\g
	insert into a_un_eqe_sup
	(no_emp,no_session,sigle_cours,no_dept)
	select distinct no_emp,no_session,sigle_cours,no_dept
	from tt_t_eqe_nouv_sup
	\g
	drop table tt_t_eqe_nouv_sup
	\g
	insert into a_un_eqe_sup
	(no_emp,no_session,sigle_cours,no_dept)

	Select aue.no_emp, aue.no_session, aue.sigle_cours, t.no_dept_transf from
	a_un_eqe_sup aue,
	(select distinct f.no_emp, f.no_dept as no_dept_transf, o.no_dept as no_dept_orig
	from fmsess_tab f,
	(select distinct cdt.no_dept_transfert,cdt.sigle_cours, c.no_dept
	from cours_dept_transfert cdt, cours c
	where cdt.sigle_cours = c.sigle_cours) as o
	where f.transfert = 'O' and
	o.sigle_cours = f.sigle_cours and
	f.no_dept != o.no_dept) as t
	where
	aue.no_emp = t.no_emp and
	aue.no_dept = t.no_dept_orig and
	not exists
	(select * from
	a_un_eqe_sup aue2
	where
	aue.no_emp = aue2.no_emp and
	aue. sigle_cours = aue2.sigle_cours and
	t.no_dept_transf = aue2.no_dept) \g

	insert into a_un_eqe_sup
	(no_emp,no_session,sigle_cours,no_dept)
	select distinct aue.no_emp, max(aue.no_session),
	edt.sigle_cours_transfert,edt.no_dept_transfert from
	a_un_eqe_sup aue, eqe_dept_transfert edt
	where aue.sigle_cours = edt.sigle_cours and
	aue.no_dept = edt.no_dept_transfert and
	not exists
	(select * from
	a_un_eqe_sup aue2
	where
	aue.no_emp = aue2.no_emp and
	edt.sigle_cours_transfert = aue2. sigle_cours and
	edt.no_dept_transfert = aue2.no_dept)
	group by aue.no_emp, edt.sigle_cours_transfert,
	edt.no_dept_transfert \g\q
$endif
$!=== table nécessaire auy calcul du pointage global ===
$  esql 'VNODE
\continue
insert into tt_t_fmsess_tab_cc_ss
select *,'ss' as type from fmsess_tab
\p\g

update tt_t_fmsess_tab_cc_ss set trim_cours = concat(right(trim_cours,4),'1') where trim_cours like 'HIV%'
\p\g
update tt_t_fmsess_tab_cc_ss set trim_cours = concat(right(trim_cours,4),'3') where trim_cours like 'AUT%'
\p\g
update tt_t_fmsess_tab_cc_ss set trim_cours = concat(right(trim_cours,4),'2') where trim_cours like 'ETE%'
\p\g

drop table tt_t_new_pointage_global;
\p\g

create table tt_t_new_pointage_global as
SELECT distinct
	t.no_emp,
	t.trim_cours,
	t.pourc_tache,
	ifnull(t2.point_session_cc,0) + ifnull(t3.point_session_ss,0) as point_session
FROM
	(
		select
			no_emp,
			trim_cours,
			SUM(cast(pourc_tache as decimal(6,2))) as pourc_tache
		from
			tt_t_fmsess_tab_cc_ss
		where
			transfert = 'N' and
			not exists (select sigle_act_cc as sigle_cours from activites_cc where point_tach = 'N' and sigle_act_cc = sigle_cours) and
			not exists (select sigle_act_ss as sigle_cours  from activites_ss where point_tach = 'N' and sigle_act_ss = sigle_cours)
		GROUP BY
			no_emp, trim_cours
	) AS t
	left join(
		select
			no_emp,
			trim_cours,
			1 as point_session_cc
		from
			tt_t_fmsess_tab_cc_ss
		where
			transfert = 'N' and
			not exists (select sigle_act_cc as sigle_cours from activites_cc where point_ses = 'N' and sigle_act_cc = sigle_cours) and
			not exists (select sigle_act_ss as sigle_cours  from activites_ss where point_ses = 'N' and sigle_act_ss = sigle_cours) and
			type = 'cc'
	) AS t2 on
		t.no_emp = t2.no_emp and
		t.trim_cours = t2.trim_cours
	left join(
		select
			no_emp,
			trim_cours,
			1 as point_session_ss
		from
			tt_t_fmsess_tab_cc_ss
		where
			transfert = 'N' and
			not exists (select sigle_act_cc as sigle_cours from activites_cc where point_ses = 'N' and sigle_act_cc = sigle_cours) and
			not exists (select sigle_act_ss as sigle_cours  from activites_ss where point_ses = 'N' and sigle_act_ss = sigle_cours) and
			type = 'ss'
	) AS t3 on
		t.no_emp = t3.no_emp and
		t.trim_cours = t3.trim_cours
where
	t.trim_cours >= '20241'
\p\g

drop table tt_t_pointage_global;
\p\g

create table tt_t_pointage_global as
select
	t.no_emp,
	t.pourc_tache,
	t.point_session,
	t.trim_cours,
	t.total_pourc_tache,
	t.total_point_session,
	t.total,
	t.classe_echelon as classe_echelon_archive,
	sc.classe_echelon,
	a.code_dip
from
	(
		select
			tt1.no_emp,
			tt1.pourc_tache,
			tt1.point_session,
			tt1.trim_cours,
			sum(tt2.pourc_tache) + cc.pnt_session_tache as total_pourc_tache,
			sum(tt2.point_session) + cc.pnt_session as total_point_session,
			sum(tt2.pourc_tache) + sum(tt2.point_session) + cc.pnt as total,
			'' as classe_echelon
		from
			tt_t_new_pointage_global tt1,
			tt_t_new_pointage_global tt2,
			classification_cc_archive cc
		where
			tt1.no_emp = tt2.no_emp and
			tt1.trim_cours >= tt2.trim_cours and
			tt1.no_emp = cc.no_emp
		group by
			tt1.no_emp,
			tt1.pourc_tache,
			tt1.point_session,
			tt1.trim_cours,
			cc.pnt_session_tache,
			cc.pnt_session,
			cc.pnt
		union
		select
			no_emp,
			0 as pourc_tache,
			0 as point_session,
			0 as trim_cours,
			pnt_session_tache as total_pourc_tache,
			pnt_session as total_point_session,
			pnt as total,
			classe_echelon
		from
			classification_cc_archive
		union
			select
			tt1.no_emp,
			tt1.pourc_tache,
			tt1.point_session,
			tt1.trim_cours,
			sum(tt2.pourc_tache) as total_pourc_tache,
			sum(tt2.point_session) as total_point_session,
			sum(tt2.pourc_tache) + sum(tt2.point_session) as total,
			'' as classe_echelon
		from
			tt_t_new_pointage_global tt1,
			tt_t_new_pointage_global tt2
		where
			tt1.no_emp = tt2.no_emp and
			tt1.trim_cours >= tt2.trim_cours and
			tt1.no_emp not in (select no_emp from classification_cc_archive)
		group by
			tt1.no_emp,
			tt1.pourc_tache,
			tt1.point_session,
			tt1.trim_cours
	) as t
	left join sessions as s on
		t.trim_cours = s.no_session
	left join (
		select
			no_emp,
			max(p2.code_dip) as code_dip,
			p2.dat_cert as dat_cert
		from
			possede p2
		where
			p2.dat_cert != ''
	 	group by
	 		no_emp,
	 		p2.dat_cert
	 ) as a on
		a.no_emp = t.no_emp and
		a.dat_cert <= s.date_fin_trim
	left join salaire_cc sc on
		trim_cours != '' and
		t.total between sc.pnt_min and sc.pnt_max and
		sc.no_session = t.trim_cours and
		((left(sc.classe_echelon,1) = 'B' and (a.code_dip is null or a.code_dip <= '21')) or
		(left(sc.classe_echelon,1) = 'M' and a.code_dip = '30') or
		(left(sc.classe_echelon,1) = 'D' and a.code_dip >= '40'))
where
	a.code_dip =
	(	select
			max(code_dip) as code_dip
		from
			possede
		where
			dat_cert != '' and
			no_emp = t.no_emp and
			dat_cert <= s.date_fin_trim
	) or
	a.code_dip is null;
\p\g\q
$!
$ rparams="(cod2=\""''P1'\"")"
$ ereport 'VNODE AER_4_5_3_19b "''rparams'" +t -d
$ SHELL filemanager -c -t mac2pdf60 -s -n aer_4_5_3_19b.pdf -i -b aer_4_5_3_19b.lis
$!
$! MISE À JOUR DE LA TABLE CLASSIFICATION_CC À PARTIR DE TT_T_POINTAGE_GLOBAL (les delete se font dans aef_4_5_1_6)
$ esql 'VNODE
UPDATE
	classification_cc c
FROM
	tt_t_pointage_global as t1
SET
	c.classe_echelon = left(squeeze(concat(ifnull(t1.classe_echelon,''),t1.classe_echelon_archive)),3),
	c.pnt_session_tache = t1.total_pourc_tache,
	c.pnt_session = t1.total_point_session,
	c.pnt = t1.total,
	c.date_maj = date('now'),
	c.code_usager = ''
WHERE
	c.no_emp = t1.no_emp and
	c.no_emp in (select no_emp from classification_cc) and
	t1.trim_cours in (select max(t2.trim_cours) from tt_t_pointage_global t2 where t1.no_emp = t2.no_emp)
\p\g

insert into classification_cc (no_emp,classe_echelon,pnt_session_tache,pnt_session,pnt,date_maj,code_usager)
select
	no_emp,
	left(squeeze(concat(ifnull(classe_echelon,''),classe_echelon_archive)),3),
	total_pourc_tache,
	total_point_session,
	total,
	date('now'),
	''
from tt_t_pointage_global t1
where trim_cours in (select max(t2.trim_cours) from tt_t_pointage_global t2 where t1.no_emp = t2.no_emp)
and no_emp not in (select no_emp from classification_cc)
\p\g\q
$!
$!=============== ENVOI DES RAPPORTS DES SUP. PAR COURRIEL ==================
$!
$ SHELL filemanager -c -t mac2pdf60 -s -n aer_4_5_3_19_sup.pdf -i -b aer_4_5_3_19.lis
$!
$copy [ln.__ENV__.sources]entete_14x8_cpi12_rv.ps aer_4_5_3_19.ps
$ aprotection=F$FILE_ATTRIBUTES("aer_4_5_3_19.ps","PRO")
$ APPEND /PROTECTION=('aprotection') aer_4_5_3_19.lis aer_4_5_3_19.ps
$!
$!
$!
$! SHELL filemanager -c -t mac2pdf60p -s -n aer_4_5_3_19a_sup.pdf -i -b aer_4_5_3_19a.lis
$!
$purge/keep=4 aer_4_5_3_19*.*
