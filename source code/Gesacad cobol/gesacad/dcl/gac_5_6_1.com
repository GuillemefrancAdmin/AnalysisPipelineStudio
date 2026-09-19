$!
!******************************************************************************
$!  Modifier:
$!  07-02-2014 (DS)  Ajout du département N -> Centre NAD
$!  28-04-2011 (ST) la table temporaire qu'il cré pour le rapport gar_5_6_1.rw 
$!		    prend désormais en compte le département "S"
$!  19-03-2003 (FT) Ajuster les divisions (/0.00)
$!******************************************************************************
$ set noverify
$!
$ @[ln.__ENV__.sources]global.com
$ USERNAME=F$TRNLNM("USERNAME")
$ NODE=F$TRNLNM("NODE")
$ PRODUCTION=F$TRNLNM("PRODUCTION")
$ VNODE=F$TRNLNM("VNODE")
$!
$  equel 'VNODE
 set lockmode session where readlock = nolock
\g
==================================================================
CREATION DE TT_T_5611 : TABLE DES STATUT_ENS PAR SESSION
==================================================================\P\R
destroy TT_T_5611
RANGE OF E IS EMPLOYE
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_5611 UNIQUE (A.ALL) WHERE
/*001*/
A.NO_SESSION <= "19882" AND
/**/
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR 
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14" or
A.CODE_STA_ENS = "17" OR  A.CODE_STA_ENS = "05"
OR  A.CODE_STA_ENS = "21")  AND
E.NO_EMP = A.NO_EMP   AND
/*008*/
/**/
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_5611
range of b is TT_T_5611
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
destroy TT_T_5612
RANGE OF E IS EMPLOYE
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_5612 UNIQUE (A.ALL) WHERE
/*002*/
A.NO_SESSION <= "19883" AND
/**/
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR 
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14" or
A.CODE_STA_ENS = "17" OR  A.CODE_STA_ENS = "05"
OR  A.CODE_STA_ENS = "21")  AND
E.NO_EMP = A.NO_EMP   AND
/*009*/
/**/
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_5612
range of b is TT_T_5612
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
destroy TT_T_5613
RANGE OF E IS EMPLOYE
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_5613 UNIQUE (A.ALL) WHERE
/*003*/
A.NO_SESSION <= "19891" AND
/**/
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR 
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14" or
A.CODE_STA_ENS = "17" OR  A.CODE_STA_ENS = "05"
OR  A.CODE_STA_ENS = "21")  AND
E.NO_EMP = A.NO_EMP   AND
/*010*/
/**/
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_5613
range of b is TT_T_5613
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
/*004*/
replace TT_T_5611 (no_session = "19882")
/**/
\g
append to TT_T_5611 (no_emp = TT_T_5612.no_emp,
code_sta_ens = TT_T_5612.code_sta_ens,
/*005*/
no_session = "19883")
/**/
\g
append to TT_T_5611 (no_emp = TT_T_5613.no_emp,
code_sta_ens = TT_T_5613.code_sta_ens,
/*006*/
no_session = "19891")
/**/
\g
modify TT_T_5611 to btree unique on no_session, no_emp
RETRIEVE (CPU=_CPU_MS)
\G
==================================================================
CREATION DE TT_T_5612 : TABLE DU NB. PROF. PAR DEPT, SESSION
==================================================================\P\R
destroy TT_T_5612
retrieve into TT_T_5612 unique
(DEPARTEMENT.no_dept,
SESSIONS.no_session,
NB_reg=0,
nb_inv=0,
nb_subst=0,
nb_octroi=0,
nb_chargcrs=0,
nb_superv=0)
/*007*/
where SESSIONS.no_session >= "19882"
and SESSIONS.no_session <= "19891"
/**/
 and (departement.no_dept < "9" or departement.no_dept = "S" 
   or departement.no_dept = "N")
 sort by no_dept, no_session
\g
==================================================================
MAJ DE TT_T_5612 : PROF. REG.
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_REG = 
	countu ( TT_T_5611.no_emp
		by 	d.no_dept,
			TT_T_5611.no_session
		where	e.no_emp = TT_T_5611.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and (TT_T_5611.code_sta_ens = "01" OR TT_T_5611.code_sta_ens = "02" )
	    )
)
		where
			TT_T_5612.no_dept = d.no_dept
			and TT_T_5612.no_session = TT_T_5611.no_session
\g
==================================================================
MAJ DE TT_T_5612 : PROF. INV.
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_INV = 
	countu ( TT_T_5611.no_emp
		by 	d.no_dept,
			TT_T_5611.no_session
		where	e.no_emp = TT_T_5611.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5611.code_sta_ens = "13" 
	    )
)
		where
			TT_T_5612.no_dept = d.no_dept
			and TT_T_5612.no_session = TT_T_5611.no_session
\g
==================================================================
MAJ DE TT_T_5612 : PROF. SUBST.
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_SUBST = 
	countu ( TT_T_5611.no_emp
		by 	d.no_dept,
			TT_T_5611.no_session
		where	e.no_emp = TT_T_5611.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5611.code_sta_ens = "14" 
	    )
)
		where
			TT_T_5612.no_dept = d.no_dept
			and TT_T_5612.no_session = TT_T_5611.no_session
\g
==================================================================
MAJ DE TT_T_5612 : PROF. OCTROI.
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_OCTROI = 
	countu ( TT_T_5611.no_emp
		by 	d.no_dept,
			TT_T_5611.no_session
		where	e.no_emp = TT_T_5611.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5611.code_sta_ens = "17" 
	    )
)
		where
			TT_T_5612.no_dept = d.no_dept
			and TT_T_5612.no_session = TT_T_5611.no_session
\g
==================================================================
MAJ DE TT_T_5612 : CHARGE DE COURS
==================================================================\P\R

destroy tt_t_56121
\g
retrieve into tt_t_56121 (donne.no_emp,
			donne.no_dept,
			donne.no_Session,
			donne.pourc_charg)
		where	DONNE.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "05" 
			AND donne.no_session = TT_T_5611.no_session
			AND donne.code_ens = "4"
			and donne.etat_cours = "1"
			and donne.sigle_cours != "?PERFECT"
			and donne.sigle_cours != "?ACTSYN"
			and donne.sigle_cours != "?OBSSYN"
			and donne.sigle_cours != "?CL8.05"
\g

append tt_t_56121 (supervise.no_emp,
			supervise.no_dept,
			supervise.no_Session,
			pourc_charg=supervise.pourc_superv)
		where	supervise.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "05" 
			AND supervise.no_session = TT_T_5611.no_session
			AND supervise.code_ens = "4"
\g

range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_CHARGCRS = 
	countu ( tt_t_56121.no_emp
		by 	tt_t_56121.no_dept,
			tt_t_56121.no_session
	    )
)
		where
			TT_T_5612.no_dept = tt_t_56121.no_dept
			and TT_T_5612.no_session = tt_t_56121.no_session
\g
==================================================================
MAJ DE TT_T_5612 : superviseurs de stages
==================================================================\P\R

destroy tt_t_56122
\g
retrieve into tt_t_56122 (supervise.no_emp,
			supervise.no_dept,
			supervise.no_Session,
			pourc_charg=supervise.pourc_superv)
		where	supervise.no_emp = TT_T_5611.no_emp
			and (TT_T_5611.code_sta_ens = "05" or
				TT_T_5611.code_sta_ens = "21") 
			AND supervise.no_session = TT_T_5611.no_session
			AND supervise.code_ens = "9"
			and SUPERVISE.sigle_cours != "?PERFES"
			and SUPERVISE.sigle_cours != "?ACTSYS"
			and SUPERVISE.sigle_cours != "?OBSSYS"
\g

range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_SUPERV = 
	countu ( tt_t_56122.no_emp
		by 	tt_t_56122.no_dept,
			tt_t_56122.no_session
	    )
)
		where
			TT_T_5612.no_dept = tt_t_56122.no_dept
			and TT_T_5612.no_session = tt_t_56122.no_session
\g
==================================================================
MAJ DE TT_T_5612 : AJOUT DE LA SESSION 99999 (TOUTE L'ANNEE
==================================================================\P\R
APPEND TO TT_T_5612 
(DEPARTEMENT.no_dept,
NO_SESSION = "99999",
NB_reg=0,
nb_inv=0,
nb_subst=0,
nb_octroi=0,
nb_chargcrs=0,
nb_superv=0)
\g
 DELETE TT_T_5612 where TT_T_5612.no_dept >= "9" and
 TT_T_5612.no_dept != "S" and TT_T_5612.no_dept != "N"
\g
==================================================================
MAJ DE TT_T_5612 : PROF. REG. A LA SESSION 99999
==================================================================\P\R
REPLACE TT_T_5612
(
NB_REG = 
	countu ( TT_T_5611.no_emp
		by 	d.no_dept
		where	e.no_emp = TT_T_5611.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and (TT_T_5611.code_sta_ens = "01" OR TT_T_5611.code_sta_ens = "02" )
	    )
)
		where
			TT_T_5612.no_dept = d.no_dept
			and TT_T_5612.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5612 : PROF. INV. A LA SESSION 99999
==================================================================\P\R
REPLACE TT_T_5612
(
NB_INV = 
	countu ( TT_T_5611.no_emp
		by 	d.no_dept
		where	e.no_emp = TT_T_5611.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5611.code_sta_ens = "13" 
	    )
)
		where
			TT_T_5612.no_dept = d.no_dept
			and TT_T_5612.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5612 : PROF. SUBST. A LA SESSION 99999
==================================================================\P\R
REPLACE TT_T_5612
(
NB_SUBST = 
	countu ( TT_T_5611.no_emp
		by 	d.no_dept
		where	e.no_emp = TT_T_5611.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5611.code_sta_ens = "14" 
	    )
)
		where
			TT_T_5612.no_dept = d.no_dept
			and TT_T_5612.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5612 : PROF. OCTROI. A LA SESSION 99999
==================================================================\P\R
REPLACE TT_T_5612
(
NB_OCTROI = 
	countu ( TT_T_5611.no_emp
		by 	d.no_dept
		where	e.no_emp = TT_T_5611.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5611.code_sta_ens = "17" 
	    )
)
		where
			TT_T_5612.no_dept = d.no_dept
			and TT_T_5612.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5612 : CHARGE DE COURS POUR 99999 (TOUTE L'ANNEE
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_CHARGCRS = 
	countu ( tt_t_56121.no_emp
		by 	tt_t_56121.no_dept
	    )
)
		where
			TT_T_5612.no_dept = tt_t_56121.no_dept
			and TT_T_5612.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5612 : superviseurs de stages pour toute l'année
==================================================================\P\R

range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_SUPERV = 
	countu ( tt_t_56122.no_emp
		by 	tt_t_56122.no_dept
	    )
)
		where
			TT_T_5612.no_dept = tt_t_56122.no_dept
			and TT_T_5612.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5612 : AJOUT DU DEPARTEMENT Z (TOTAL POUR L'UQAC)
==================================================================\P\R
APPEND TO TT_T_5612
(NO_DEPT = "Z",NO_SESSION = TT_T_5612.NO_SESSION,
NB_REG=SUM(TT_T_5612.NB_REG BY TT_T_5612.NO_SESSION),
NB_INV=SUM(TT_T_5612.NB_INV BY TT_T_5612.NO_SESSION),
NB_SUBST=SUM(TT_T_5612.NB_SUBST BY TT_T_5612.NO_SESSION),
NB_OCTROI=SUM(TT_T_5612.NB_OCTROI BY TT_T_5612.NO_SESSION),
NB_CHARGCRS=0,nb_superv=0)
\G
==================================================================
MAJ DE TT_T_5612 : replace DU DEPARTEMENT Z (TOTAL POUR L'UQAC) charge de cours
(pour ne pas compter deux fois le meme charge de cours si ds 2 dept
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_CHARGCRS = 
	countu ( tt_t_56121.no_emp)
)
	where
		TT_T_5612.no_dept = "Z"
		and TT_T_5612.no_session = "99999"
\g
REPLACE TT_T_5612
(
NB_CHARGCRS = 
	countu ( tt_t_56121.no_emp
		by 	tt_t_56121.no_session
	    )
)
		where
			TT_T_5612.no_dept = "Z"
			and TT_T_5612.no_session = tt_t_56121.no_session
\g
==================================================================
MAJ DE TT_T_5612 : superviseurs de stages
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5612
(
NB_SUPERV = 
	countu ( tt_t_56122.no_emp)
)
	where
		TT_T_5612.no_dept = "Z"
		and TT_T_5612.no_session = "99999"
\g
REPLACE TT_T_5612
(
NB_SUPERV = 
	countu ( tt_t_56122.no_emp
		by 	tt_t_56122.no_session
	    )
)
		where
			TT_T_5612.no_dept = "Z"
			and TT_T_5612.no_session = tt_t_56122.no_session
\g

==================================================================
CREATION DE TT_T_5613 : TABLE DU NB. ACTIVITES D'ENSEIGNEMENT
==================================================================\P\R
destroy TT_T_5613
retrieve into TT_T_5613 unique
(DEPARTEMENT.no_dept,
SESSIONS.no_session,
ACT_reg=0.0,
ACT_inv=0.0,
ACT_subst=0.0,
ACT_octroi=0.0,
ACT_chargcrs=0.0,
ACT_SUPERV=0.0)
/*007*/
where SESSIONS.no_session >= "19882"
and SESSIONS.no_session <= "19891"
/**/
 and (departement.no_dept < "9" or departement.no_dept = "S" 
   or departement.no_dept = "N")
 sort by no_dept, no_session
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : REG
==================================================================\P\R
REPLACE TT_T_5613
(ACT_REG = 
	sum (donne.pourc_tache
		by	donne.no_dept,
			donne.no_session
		where	donne.no_session = TT_T_5611.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5611.no_emp
			and (TT_T_5611.code_sta_ens = "01" or TT_T_5611.code_sta_ens = "02")
		)
)
		where
			TT_T_5613.no_dept = donne.no_dept
			and TT_T_5613.no_session = donne.no_session
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : REG (supervise)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_REG = TT_T_5613.act_reg + 
	sum (supervise.pourc_superv
		by	supervise.no_dept,
			supervise.no_session
		where	supervise.no_session = TT_T_5611.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5611.no_emp
			and (TT_T_5611.code_sta_ens = "01" or TT_T_5611.code_sta_ens = "02")
		)
)
		where
			TT_T_5613.no_dept = supervise.no_dept
			and TT_T_5613.no_session = supervise.no_session
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : inv
==================================================================\P\R
REPLACE TT_T_5613
(ACT_inv = 
	sum (donne.pourc_tache
		by	donne.no_dept,
			donne.no_session
		where	donne.no_session = TT_T_5611.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "13"
		)
)
		where
			TT_T_5613.no_dept = donne.no_dept
			and TT_T_5613.no_session = donne.no_session
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : inv (supervise)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_inv = TT_T_5613.act_inv + 
	sum (supervise.pourc_superv
		by	supervise.no_dept,
			supervise.no_session
		where	supervise.no_session = TT_T_5611.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "13"
		)
)
		where
			TT_T_5613.no_dept = supervise.no_dept
			and TT_T_5613.no_session = supervise.no_session
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : subst
==================================================================\P\R
REPLACE TT_T_5613
(ACT_subst = 
	sum (donne.pourc_tache
		by	donne.no_dept,
			donne.no_session
		where	donne.no_session = TT_T_5611.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "14"
		)
)
		where
			TT_T_5613.no_dept = donne.no_dept
			and TT_T_5613.no_session = donne.no_session
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : subst (supervise)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_subst = TT_T_5613.act_subst + 
	sum (supervise.pourc_superv
		by	supervise.no_dept,
			supervise.no_session
		where	supervise.no_session = TT_T_5611.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "14"
		)
)
		where
			TT_T_5613.no_dept = supervise.no_dept
			and TT_T_5613.no_session = supervise.no_session
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : octroi
==================================================================\P\R
REPLACE TT_T_5613
(ACT_octroi = 
	sum (donne.pourc_tache
		by	donne.no_dept,
			donne.no_session
		where	donne.no_session = TT_T_5611.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "17"
		)
)
		where
			TT_T_5613.no_dept = donne.no_dept
			and TT_T_5613.no_session = donne.no_session
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : octroi (supervise)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_octroi = TT_T_5613.act_octroi + 
	sum (supervise.pourc_superv
		by	supervise.no_dept,
			supervise.no_session
		where	supervise.no_session = TT_T_5611.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "17"
		)
)
		where
			TT_T_5613.no_dept = supervise.no_dept
			and TT_T_5613.no_session = supervise.no_session
\G
==================================================================
MAJ DE TT_T_5613 : nb. act. d'enseignement: charges 
==================================================================\P\R
REPLACE TT_T_5613
(act_chargcrs = 
	sum (TT_T_56121.pourc_charg
		by	TT_T_56121.no_dept,
			TT_T_56121.no_session)
)
		where
			TT_T_5613.no_dept = TT_T_56121.no_dept
			and TT_T_5613.no_session = TT_T_56121.no_session
\g

==================================================================
MAJ DE TT_T_5613 : nb. act. d'enseignement: superviseurs de stages
==================================================================\P\R
REPLACE TT_T_5613
(act_superv = 
	sum (TT_T_56122.pourc_charg
		by	TT_T_56122.no_dept,
			TT_T_56122.no_session)
)
		where
			TT_T_5613.no_dept = TT_T_56122.no_dept
			and TT_T_5613.no_session = TT_T_56122.no_session
\g

==================================================================
MAJ DE TT_T_5613 : AJOUT DE LA SESSION 999 (L'ANNEE)
==================================================================\P\R
APPEND TO TT_T_5613 
(DEPARTEMENT.no_dept,
no_session="99999",
ACT_reg=0.0,
ACT_inv=0.0,
ACT_subst=0.0,
ACT_octroi=0.0,
ACT_chargcrs=0.0,
ACT_superv=0.0)
\G
 DELETE TT_T_5613 where TT_T_5613.no_dept >= "9" and 
 TT_T_5613.no_dept != "S" and TT_T_5613.no_dept != "N"
\g
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : REG (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_REG = 
	sum (donne.pourc_tache
		by	donne.no_dept
		where	donne.no_session = TT_T_5611.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5611.no_emp
			and (TT_T_5611.code_sta_ens = "01" or TT_T_5611.code_sta_ens = "02")
		)
)
		where
			TT_T_5613.no_dept = donne.no_dept
			and TT_T_5613.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : REG (supervise)(POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_REG = TT_T_5613.act_reg + 
	sum (supervise.pourc_superv
		by	supervise.no_dept
		where	supervise.no_session = TT_T_5611.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5611.no_emp
			and (TT_T_5611.code_sta_ens = "01" or TT_T_5611.code_sta_ens = "02")
		)
)
		where
			TT_T_5613.no_dept = supervise.no_dept
			and TT_T_5613.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : inv (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_inv = 
	sum (donne.pourc_tache
		by	donne.no_dept
		where	donne.no_session = TT_T_5611.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "13"
		)
)
		where
			TT_T_5613.no_dept = donne.no_dept
			and TT_T_5613.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : inv (supervise) (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_inv = TT_T_5613.act_inv + 
	sum (supervise.pourc_superv
		by	supervise.no_dept
		where	supervise.no_session = TT_T_5611.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "13"
		)
)
		where
			TT_T_5613.no_dept = supervise.no_dept
			and TT_T_5613.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : subst (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_subst = 
	sum (donne.pourc_tache
		by	donne.no_dept
		where	donne.no_session = TT_T_5611.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "14"
		)
)
		where
			TT_T_5613.no_dept = donne.no_dept
			and TT_T_5613.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : subst (supervise) (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_subst = TT_T_5613.act_subst + 
	sum (supervise.pourc_superv
		by	supervise.no_dept
		where	supervise.no_session = TT_T_5611.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "14"
		)
)
		where
			TT_T_5613.no_dept = supervise.no_dept
			and TT_T_5613.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : octroi (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_octroi = 
	sum (donne.pourc_tache
		by	donne.no_dept
		where	donne.no_session = TT_T_5611.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "17"
		)
)
		where
			TT_T_5613.no_dept = donne.no_dept
			and TT_T_5613.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5613 : NB. ACTIVITES D'ENSEIGNEMENT : octroi (supervise) (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(ACT_octroi = TT_T_5613.act_octroi + 
	sum (supervise.pourc_superv
		by	supervise.no_dept
		where	supervise.no_session = TT_T_5611.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5611.no_emp
			and TT_T_5611.code_sta_ens = "17"
		)
)
		where
			TT_T_5613.no_dept = supervise.no_dept
			and TT_T_5613.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5613 : nb. act. d'enseignement: charges (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5613
(act_chargcrs = 
	sum (TT_T_56121.pourc_charg
		by	TT_T_56121.no_dept)
)
		where
			TT_T_5613.no_dept = TT_T_56121.no_dept
			and TT_T_5613.no_session = "99999"
\g

==================================================================
MAJ DE TT_T_5613 : nb. act. d'enseignement: superviseurs de stages
==================================================================\P\R
REPLACE TT_T_5613
(act_superv = 
	sum (TT_T_56122.pourc_charg
		by	TT_T_56122.no_dept)
)
		where
			TT_T_5613.no_dept = TT_T_56122.no_dept
			and TT_T_5613.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5613 : AJOUT DU DEPARTEMENT Z (TOTAL POUR L'UQAC)
==================================================================\P\R
APPEND TO TT_T_5613
(NO_DEPT = "Z",NO_SESSION = TT_T_5613.NO_SESSION,
ACT_REG=SUM(TT_T_5613.ACT_REG BY TT_T_5613.NO_SESSION),
ACT_INV=SUM(TT_T_5613.ACT_INV BY TT_T_5613.NO_SESSION),
ACT_SUBST=SUM(TT_T_5613.ACT_SUBST BY TT_T_5613.NO_SESSION),
ACT_OCTROI=SUM(TT_T_5613.ACT_OCTROI BY TT_T_5613.NO_SESSION),
ACT_CHARGCRS=SUM(TT_T_5613.ACT_CHARGCRS BY TT_T_5613.NO_SESSION),
ACT_SUPERV=SUM(TT_T_5613.ACT_SUPERV BY TT_T_5613.NO_SESSION))
\G
==================================================================
CREATION DE TT_T_5614 : TABLE UTILISEE POUR LE REPORT
==================================================================\P\R
$  equel 'VNODE 
DESTROY TT_T_5614
RETRIEVE INTO TT_T_5614 UNIQUE
(TT_T_5613.no_dept,
DESC_DEPT="                                 ",
TT_T_5613.no_session,
reg= 0.0,
act_reg= 0.0,
nb_reg= 0.0,
INV= 0.0,
act_INV= 0.0,
nb_INV= 0.0,
SUBST= 0.0,
act_SUBST= 0.0,
nb_SUBST= 0.0,
OCTROI= 0.0,
act_OCTROI= 0.0,
nb_OCTROI= 0.0,
CHARGCRS= 0.0,
act_CHARGCRS= 0.0,
nb_CHARGCRS= 0.0,
SUPERV= 0.0,
act_SUPERV= 0.0,
nb_SUPERV= 0.0,
nb_activ= 0.0,
nb_prof= 0.0,
MOYDEPT= 0.0)
sort by no_dept, no_session
\G
==================================================================
MAJ DE TT_T_5614 : DEPARTEMENT
==================================================================\P\R
REPLACE TT_T_5614
(DESC_DEPT = DEPARTEMENT.DESC_DEPT)
WHERE DEPARTEMENT.NO_DEPT = TT_T_5614.NO_DEPT
\G
REPLACE TT_T_5614
(DESC_DEPT = "MOYENNE PAR STATUT ENSEIGNANT")
WHERE TT_T_5614.NO_DEPT= "Z"
\G
==================================================================
MAJ DE TT_T_5614 : REG
==================================================================\P\R
REPLACE TT_T_5614
(
reg= TT_T_5613.ACT_REG / TT_T_5612.NB_REG)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
AND TT_T_5612.NB_REG > 0.00
\G
REPLACE TT_T_5614
(
act_reg= TT_T_5613.ACT_REG)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
REPLACE TT_T_5614
(
nb_reg= TT_T_5612.NB_REG)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
==================================================================
MAJ DE TT_T_5614 : INV
==================================================================\P\R
REPLACE TT_T_5614
(
INV= TT_T_5613.ACT_INV / TT_T_5612.NB_INV)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
AND TT_T_5612.NB_INV > 0.00
\G
REPLACE TT_T_5614
(
act_INV= TT_T_5613.ACT_INV)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
REPLACE TT_T_5614
(
nb_INV= TT_T_5612.NB_INV)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
==================================================================
MAJ DE TT_T_5614 : SUBST
==================================================================\P\R
REPLACE TT_T_5614
(
SUBST= TT_T_5613.ACT_SUBST / TT_T_5612.NB_SUBST)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
AND TT_T_5612.NB_SUBST > 0.00
\G
REPLACE TT_T_5614
(
act_SUBST= TT_T_5613.ACT_SUBST)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
REPLACE TT_T_5614
(
nb_SUBST= TT_T_5612.NB_SUBST)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
==================================================================
MAJ DE TT_T_5614 : OCTROI
==================================================================\P\R
REPLACE TT_T_5614
(
OCTROI= TT_T_5613.ACT_OCTROI / TT_T_5612.NB_OCTROI)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
AND TT_T_5612.NB_OCTROI > 0.00
\G
REPLACE TT_T_5614
(
act_OCTROI= TT_T_5613.ACT_OCTROI)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
REPLACE TT_T_5614
(
nb_OCTROI= TT_T_5612.NB_OCTROI)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
==================================================================
MAJ DE TT_T_5614 : CHARGCRS
==================================================================\P\R
REPLACE TT_T_5614
(
CHARGCRS= TT_T_5613.ACT_CHARGCRS / TT_T_5612.NB_CHARGCRS)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
AND TT_T_5612.NB_CHARGCRS > 0.00
\G
REPLACE TT_T_5614
(
act_CHARGCRS= TT_T_5613.ACT_CHARGCRS)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
REPLACE TT_T_5614
(
nb_CHARGCRS= TT_T_5612.NB_CHARGCRS)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G

==================================================================
MAJ DE TT_T_5614 : SUPERV
==================================================================\P\R
REPLACE TT_T_5614
(
SUPERV= TT_T_5613.ACT_SUPERV / TT_T_5612.NB_SUPERV)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
AND TT_T_5612.NB_SUPERV > 0.00
\G
REPLACE TT_T_5614
(
act_SUPERV= TT_T_5613.ACT_SUPERV)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
REPLACE TT_T_5614
(
nb_SUPERV= TT_T_5612.NB_SUPERV)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G

==================================================================
MAJ DE TT_T_5614 : MOYDEPT
==================================================================\P\R
REPLACE TT_T_5614
(
nb_activ=
	(TT_T_5613.ACT_REG +
	TT_T_5613.ACT_INV +
	TT_T_5613.ACT_SUBST +
	TT_T_5613.ACT_OCTROI +
	TT_T_5613.ACT_CHARGCRS +
	TT_T_5613.ACT_SUPERV ) 
)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
REPLACE TT_T_5614
(
nb_prof=
	(TT_T_5612.NB_REG +
	TT_T_5612.NB_INV +
	TT_T_5612.NB_SUBST +
	TT_T_5612.NB_OCTROI +
	TT_T_5612.NB_SUPERV +
	TT_T_5612.NB_CHARGCRS) 
)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
\G
REPLACE TT_T_5614
(
MOYDEPT=
	(TT_T_5613.ACT_REG +
	TT_T_5613.ACT_INV +
	TT_T_5613.ACT_SUBST +
	TT_T_5613.ACT_OCTROI +
	TT_T_5613.ACT_SUPERV +
	TT_T_5613.ACT_CHARGCRS) /
	(TT_T_5612.NB_REG +
	TT_T_5612.NB_INV +
	TT_T_5612.NB_SUBST +
	TT_T_5612.NB_OCTROI +
	TT_T_5612.NB_SUPERV +
	TT_T_5612.NB_CHARGCRS) 
)
WHERE TT_T_5613.NO_DEPT = TT_T_5612.NO_DEPT
AND TT_T_5613.NO_SESSION = TT_T_5612.NO_SESSION
AND TT_T_5614.NO_DEPT = TT_T_5613.NO_DEPT
AND TT_T_5614.NO_SESSION = TT_T_5613.NO_SESSION
AND (TT_T_5612.NB_REG +
     TT_T_5612.NB_INV +
     TT_T_5612.NB_SUBST +
     TT_T_5612.NB_OCTROI +
     TT_T_5612.NB_SUPERV +
     TT_T_5612.NB_CHARGCRS) > 0.00
\G
\Q
/*011*/
$  ereport 'VNODE gar_5_6_1
/**/
$  equel 'VNODE
 destroy TT_T_5611,TT_T_5612,TT_T_5613,TT_T_5614
\g\q
