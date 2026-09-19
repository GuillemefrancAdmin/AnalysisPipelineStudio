$ set noverify
$!
$ @[ln.__ENV__.sources]global.com
$ USERNAME=F$TRNLNM("USERNAME")
$ NODE=F$TRNLNM("NODE")
$ PRODUCTION=F$TRNLNM("PRODUCTION")
$ VNODE=F$TRNLNM("VNODE")
$!
$!
$  equel 'VNODE
 set lockmode session where readlock = nolock
\g
destroy TT_T_2451
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_2451 UNIQUE (A.ALL) WHERE
/*001*/
A.NO_SESSION <= "19893" AND
/**/
A.CODE_STA_ENS = "05" 
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_2451
range of b is TT_T_2451
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
DESTROY TT_T_2452
range of E is EMPLOYE
range of de is departement
range of d is donne
RETRIEVE INTO TT_T_2452
(d.no_dept,
D.SIGLE_COURS,
D.GRP_COURS,
E.no_emp, 
E.nom_emp, 
E.prenom_emp,
E.nas_emp,
E.dat_nais_emp,
E.adr_emp_1,
E.adr_emp_2,
E.code_pos_emp,
E.sexe_emp,
E.tel_res_emp,
E.tel_bur_emp,
DE.desc_dept)
WHERE		E.no_emp = D.no_emp   
		AND DE.NO_DEPT = D.NO_DEPT
		AND D.CODE_ENS = "4" 
		AND D.ETAT_COURS = "1"
		AND TT_T_2451.NO_EMP = E.NO_EMP
		AND TT_T_2451.CODE_STA_ENS = "05"
/*002*/
		AND D.NO_SESSION = "19893"
/**/
\G
\q
/*008*/
$ rparams="(sessions=\""19893\"")"
$  ereport 'VNODE gar_2_4_5 "''rparams'"
/**/
$  equel 'VNODE
 destroy TT_T_2451,TT_T_2452
\G\q
