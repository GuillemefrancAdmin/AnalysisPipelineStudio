$ set noverify
$!
$ @[ln.__ENV__.sources]global.com
$ USERNAME=F$TRNLNM("USERNAME")
$ NODE=F$TRNLNM("NODE")
$ PRODUCTION=F$TRNLNM("PRODUCTION")
$ VNODE=F$TRNLNM("VNODE")
$!
$!
$assign iso ii_date_format
$  equel 'VNODE 
 set lockmode session where readlock = nolock
\g
 LISTE DES PROFESSEURS DONT LES CONTRATS ET/OU CONGES SE TERMINENT EN...
==================================================================
CREATION DE TT_T_1550 : TABLE DES STATUT_ENS PAR SESSION
==================================================================\P\R
destroy TT_T_1550
destroy TT_T_1551
\g
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_1550 UNIQUE (A.ALL) WHERE
/*001*/
A.NO_SESSION <= "19893"
/**/
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_1550
range of b is TT_T_1550
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
range of a is TT_T_1550
range of e is employe
RETRIEVE INTO TT_T_1551 UNIQUE (A.ALL) WHERE
/*002*/
/**/
SORT BY A.NO_EMP, A.code_sta_ens
\g
==========================================================================
CREATION DE TT_T_1552 (TABLE de ceux dont le contrat-cong se termine en..
==========================================================================\p\r
destroy TT_T_1552
range of e is employe
range of u is unite_adm
retrieve into TT_T_1552(e.no_emp,e.nom_emp,e.prenom_emp,e.no_uni_adm,
		e.dat_deb_con,e.dat_fin_con,e.dat_deb_cong,
		e.dat_fin_cong,u.desc_uni_adm,TT_T_1551.code_sta_ens)
	where
		((e.no_uni_adm = u.no_uni_adm and
		e.no_emp = TT_T_1551.no_emp and
/*003*/
		 e.dat_fin_con <= "31/12/1989" and e.dat_fin_con >= "01/01/1989" and
/**/
		 e.dat_fin_con != "          ")  or
		(e.no_uni_adm = u.no_uni_adm and
		e.no_emp = TT_T_1551.no_emp and
/*004*/
		 e.dat_fin_cong <= "31/12/1989" and e.dat_fin_cong >= "01/01/1989" and
/**/
		 e.dat_fin_cong != "          "))    
\g
================================================================
On met a blanc les dates qui ne sont pas concernees
================================================================\p\r
replace TT_T_1552 (dat_deb_con="          ",dat_fin_con="          ") where
/*005*/
	TT_T_1552.dat_fin_con > "31/12/1989" or gat_1552.dat_fin_con < "01/01/1989"
/**/
\g
replace TT_T_1552 (dat_deb_cong="          ",dat_fin_cong="          ") where
/*006*/
	TT_T_1552.dat_fin_cong > "31/12/1989" or gat_1552.dat_fin_cong < "01/01/1989"
/**/
\g
\q
/*008*/
$  ereport 'VNODE gar_1_5_5 
/**/
$  equel 'VNODE
  destroy TT_T_1550,TT_T_1551,TT_T_1552
\g\q
