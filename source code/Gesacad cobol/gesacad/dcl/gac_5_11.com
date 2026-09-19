$!
$ set noverify
$!
$ @[ln.__ENV__.sources]global.com
$ USERNAME=F$TRNLNM("USERNAME")
$ NODE=F$TRNLNM("NODE")
$ PRODUCTION=F$TRNLNM("PRODUCTION")
$ VNODE=F$TRNLNM("VNODE")
$!
$!
$!************************************************************************
$!
$!	Procedure qui produit la liste des cours annules (GAR_5_11)
$!
$!************************************************************************
$!
$  esql 'VNODE
 set lockmode session where readlock = nolock
\p\g
 create table tt_5111 (no_dept varchar(1) not null with default,
	desc_dept varchar(31) not null with default,
	no_emp c6 not null with default,
	nom_emp c20 not null with default,prenom_emp c20 not null with default,
	code_sta_ens c2 not null with default,
	desc_sta_ens c31 not null with default,
	no_session varchar(5) not null with default,
	sigle_cours varchar(9) not null with default,
	titre_cours varchar(20) not null with default,
	grp_cours varchar(3) not null with default,
	desc_grp varchar(25) not null with default)
\p\g
insert into tt_5111
select distinct o.no_dept,desc_dept=' ',d.no_emp,nom_emp=' ',prenom_emp=' ',
code_Sta_ens=' ',
desc_sta_ens=' ',o.no_session,o.sigle_cours,titre_cours=' ',o.grp_cours,
desc_grp=' '
from offre_crs_gr o,donne d
where o.sigle_cours = d.sigle_cours and
o.grp_cours = d.grp_cours and
o.no_session = d.no_session and
o.code_sta_offre = 'A'
/*001*/
/**/
\p\g
insert into tt_5111
select distinct o.no_dept,desc_dept=' ',o.no_emp,nom_emp=' ',prenom_emp=' ',
code_sta_ens=' ',
desc_sta_ens=' ',o.no_session,o.sigle_cours,titre_cours=' ',o.grp_cours,
desc_grp=' '
from donne o
where
o.etat_cours = '2'
and concat(o.sigle_cours,concat(o.grp_cours,o.no_session))
not in (select concat(sigle_cours,concat(grp_cours,no_session)) from tt_5111)
/*001*/
/**/
\p\g
insert into tt_5111
select distinct o.no_dept,desc_dept=' ',no_emp=' ',nom_emp=' ',prenom_emp=' ',
code_Sta_ens=' ',desc_sta_ens=' ',o.no_session,o.sigle_cours,titre_cours=' ',
o.grp_cours,desc_grp=' '
from offre_crs_gr o
where concat(o.sigle_cours,concat(o.grp_cours,o.no_session))
not in (select concat(sigle_cours,concat(grp_cours,no_session)) from donne)
and o.code_sta_offre = 'A'
/*001*/
/**/
\p\g
update tt_5111 t from statut_ens s
set desc_sta_ens = s.desc_sta_ens
   where t.code_sta_ens = s.code_sta_ens
\p\g
update tt_5111 t from departement d
set desc_dept = d.desc_dept
   where t.no_dept = d.no_dept
\p\g
update tt_5111 t from employe e
set nom_emp=e.nom_emp,prenom_emp=e.prenom_emp,code_sta_ens=e.code_Sta_ens
   where t.no_emp = e.no_emp
\p\g
update tt_5111 t from groupe_cours g
set desc_grp = g.desc_grp
   where t.grp_cours = g.grp_cours
\p\g
update tt_5111 t from cours c
set titre_cours= c.titre_cours
   where t.sigle_cours = c.sigle_cours
\p\g
\q
$  ereport 'VNODE gar_5_11
$  esql 'VNODE
 drop table tt_5111
\p\g
\q
$FINI:
