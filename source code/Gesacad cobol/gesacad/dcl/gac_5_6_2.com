$!
$!******************************************************************************
$!  Modifier:
$!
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
CREATION DE TT_T_5621 : TABLE DES STATUT_ENS PAR SESSION
==================================================================\P\R
destroy TT_T_5621
range of e is employe
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_5621 UNIQUE (A.ALL) WHERE
/*001*/
A.NO_SESSION <= "19882" AND
/**/
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR 
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14" or
A.CODE_STA_ENS = "17" )  and
e.no_emp = a.no_emp   and
/*008*/
/**/
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_5621
range of b is TT_T_5621
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
destroy TT_T_5622
range of e is employe
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_5622 UNIQUE (A.ALL) WHERE
/*002*/
A.NO_SESSION <= "19883" AND
/**/
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR 
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14" or
A.CODE_STA_ENS = "17" )  and
e.no_emp = a.no_emp   and
/*009*/
/**/
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_5622
range of b is TT_T_5622
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
destroy TT_T_5623
range of e is employe
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_5623 UNIQUE (A.ALL) WHERE
/*003*/
A.NO_SESSION <= "19891" AND
/**/
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR 
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14" or
A.CODE_STA_ENS = "17" )  and
e.no_emp = a.no_emp   and
/*010*/
/**/
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_5623
range of b is TT_T_5623
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
/*004*/
replace TT_T_5621 (no_session = "19882")
/**/
\g
append to TT_T_5621 (no_emp = TT_T_5622.no_emp,
code_sta_ens = TT_T_5622.code_sta_ens,
/*005*/
no_session = "19883")
/**/
\g
append to TT_T_5621 (no_emp = TT_T_5623.no_emp,
code_sta_ens = TT_T_5623.code_sta_ens,
/*006*/
no_session = "19891")
/**/
\g
modify TT_T_5621 to btree unique on no_session, no_emp
RETRIEVE (CPU=_CPU_MS)
\G
==================================================================
CREATION DE TT_T_5622 : TABLE DU NB. PROF. PAR DEPT, SESSION
==================================================================\P\R
destroy TT_T_5622
retrieve into TT_T_5622 unique
(DEPARTEMENT.no_dept,
SESSIONS.no_session,
NB_reg=0,
nb_inv=0,
nb_subst=0,
nb_octroi=0)
/*007*/
where SESSIONS.no_session >= "19882"
and SESSIONS.no_session <= "19891"
/**/
 and departement.no_dept < "9"
 sort by no_dept, no_session
\g
==================================================================
MAJ DE TT_T_5622 : PROF. REG.
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5622
(
NB_REG = 
	countu ( TT_T_5621.no_emp
		by 	d.no_dept,
			TT_T_5621.no_session
		where	e.no_emp = TT_T_5621.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and (TT_T_5621.code_sta_ens = "01" OR TT_T_5621.code_sta_ens = "02" )
	    )
)
		where
			TT_T_5622.no_dept = d.no_dept
			and TT_T_5622.no_session = TT_T_5621.no_session
\g
==================================================================
MAJ DE TT_T_5622 : PROF. INV.
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5622
(
NB_INV = 
	countu ( TT_T_5621.no_emp
		by 	d.no_dept,
			TT_T_5621.no_session
		where	e.no_emp = TT_T_5621.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5621.code_sta_ens = "13" 
	    )
)
		where
			TT_T_5622.no_dept = d.no_dept
			and TT_T_5622.no_session = TT_T_5621.no_session
\g
==================================================================
MAJ DE TT_T_5622 : PROF. SUBST.
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5622
(
NB_SUBST = 
	countu ( TT_T_5621.no_emp
		by 	d.no_dept,
			TT_T_5621.no_session
		where	e.no_emp = TT_T_5621.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5621.code_sta_ens = "14" 
	    )
)
		where
			TT_T_5622.no_dept = d.no_dept
			and TT_T_5622.no_session = TT_T_5621.no_session
\g
==================================================================
MAJ DE TT_T_5622 : PROF. OCTROI.
==================================================================\P\R
range of e is employe
range of d is departement
range of u is unite_adm
REPLACE TT_T_5622
(
NB_OCTROI = 
	countu ( TT_T_5621.no_emp
		by 	d.no_dept,
			TT_T_5621.no_session
		where	e.no_emp = TT_T_5621.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5621.code_sta_ens = "17" 
	    )
)
		where
			TT_T_5622.no_dept = d.no_dept
			and TT_T_5622.no_session = TT_T_5621.no_session
\g
==================================================================
MAJ DE TT_T_5622 : AJOUT DE LA SESSION 99999 (TOUTE L'ANNEE
==================================================================\P\R
APPEND TO TT_T_5622 
(DEPARTEMENT.no_dept,
NO_SESSION = "99999",
NB_reg=0,
nb_inv=0,
nb_subst=0,
nb_octroi=0)
\g
 DELETE TT_T_5622 where TT_T_5622.no_dept >= "9"
\g
==================================================================
MAJ DE TT_T_5622 : PROF. REG. A LA SESSION 99999
==================================================================\P\R
REPLACE TT_T_5622
(
NB_REG = 
	countu ( TT_T_5621.no_emp
		by 	d.no_dept
		where	e.no_emp = TT_T_5621.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and (TT_T_5621.code_sta_ens = "01" OR TT_T_5621.code_sta_ens = "02" )
	    )
)
		where
			TT_T_5622.no_dept = d.no_dept
			and TT_T_5622.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5622 : PROF. INV. A LA SESSION 99999
==================================================================\P\R
REPLACE TT_T_5622
(
NB_INV = 
	countu ( TT_T_5621.no_emp
		by 	d.no_dept
		where	e.no_emp = TT_T_5621.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5621.code_sta_ens = "13" 
	    )
)
		where
			TT_T_5622.no_dept = d.no_dept
			and TT_T_5622.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5622 : PROF. SUBST. A LA SESSION 99999
==================================================================\P\R
REPLACE TT_T_5622
(
NB_SUBST = 
	countu ( TT_T_5621.no_emp
		by 	d.no_dept
		where	e.no_emp = TT_T_5621.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5621.code_sta_ens = "14" 
	    )
)
		where
			TT_T_5622.no_dept = d.no_dept
			and TT_T_5622.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5622 : PROF. OCTROI. A LA SESSION 99999
==================================================================\P\R
REPLACE TT_T_5622
(
NB_OCTROI = 
	countu ( TT_T_5621.no_emp
		by 	d.no_dept
		where	e.no_emp = TT_T_5621.no_emp
			and e.no_uni_adm = d.no_uni_adm
			and TT_T_5621.code_sta_ens = "17" 
	    )
)
		where
			TT_T_5622.no_dept = d.no_dept
			and TT_T_5622.no_session = "99999"
\g
==================================================================
MAJ DE TT_T_5622 : AJOUT DU DEPARTEMENT Z (TOTAL POUR L'UQAC)
==================================================================\P\R
APPEND TO TT_T_5622
(NO_DEPT = "Z",NO_SESSION = TT_T_5622.NO_SESSION,
NB_REG=SUM(TT_T_5622.NB_REG BY TT_T_5622.NO_SESSION),
NB_INV=SUM(TT_T_5622.NB_INV BY TT_T_5622.NO_SESSION),
NB_SUBST=SUM(TT_T_5622.NB_SUBST BY TT_T_5622.NO_SESSION),
NB_OCTROI=SUM(TT_T_5622.NB_OCTROI BY TT_T_5622.NO_SESSION))
\G
==================================================================
CREATION DE TT_T_5623 : TABLE DU NB. ACTIVITES D'ENSEIGNEMENT
==================================================================\P\R
destroy TT_T_5623
retrieve into TT_T_5623 unique
(DEPARTEMENT.no_dept,
SESSIONS.no_session,
ACT_reg=0.0,
ACT_inv=0.0,
ACT_subst=0.0,
ACT_octroi=0.0)
/*007*/
where SESSIONS.no_session >= "19882"
and SESSIONS.no_session <= "19891"
/**/
 and departement.no_dept < "9"
 sort by no_dept, no_session
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : REG
==================================================================\P\R
REPLACE TT_T_5623
(ACT_REG = 
	sum (donne.pourc_tache
		by	donne.no_dept,
			donne.no_session
		where	donne.no_session = TT_T_5621.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5621.no_emp
			and (TT_T_5621.code_sta_ens = "01" or TT_T_5621.code_sta_ens = "02")
		)
)
		where
			TT_T_5623.no_dept = donne.no_dept
			and TT_T_5623.no_session = donne.no_session
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : REG (supervise)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_REG = TT_T_5623.act_reg + 
	sum (supervise.pourc_superv
		by	supervise.no_dept,
			supervise.no_session
		where	supervise.no_session = TT_T_5621.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5621.no_emp
			and (TT_T_5621.code_sta_ens = "01" or TT_T_5621.code_sta_ens = "02")
		)
)
		where
			TT_T_5623.no_dept = supervise.no_dept
			and TT_T_5623.no_session = supervise.no_session
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : inv
==================================================================\P\R
REPLACE TT_T_5623
(ACT_inv = 
	sum (donne.pourc_tache
		by	donne.no_dept,
			donne.no_session
		where	donne.no_session = TT_T_5621.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "13"
		)
)
		where
			TT_T_5623.no_dept = donne.no_dept
			and TT_T_5623.no_session = donne.no_session
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : inv (supervise)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_inv = TT_T_5623.act_inv + 
	sum (supervise.pourc_superv
		by	supervise.no_dept,
			supervise.no_session
		where	supervise.no_session = TT_T_5621.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "13"
		)
)
		where
			TT_T_5623.no_dept = supervise.no_dept
			and TT_T_5623.no_session = supervise.no_session
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : subst
==================================================================\P\R
REPLACE TT_T_5623
(ACT_subst = 
	sum (donne.pourc_tache
		by	donne.no_dept,
			donne.no_session
		where	donne.no_session = TT_T_5621.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "14"
		)
)
		where
			TT_T_5623.no_dept = donne.no_dept
			and TT_T_5623.no_session = donne.no_session
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : subst (supervise)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_subst = TT_T_5623.act_subst + 
	sum (supervise.pourc_superv
		by	supervise.no_dept,
			supervise.no_session
		where	supervise.no_session = TT_T_5621.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "14"
		)
)
		where
			TT_T_5623.no_dept = supervise.no_dept
			and TT_T_5623.no_session = supervise.no_session
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : octroi
==================================================================\P\R
REPLACE TT_T_5623
(ACT_octroi = 
	sum (donne.pourc_tache
		by	donne.no_dept,
			donne.no_session
		where	donne.no_session = TT_T_5621.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "17"
		)
)
		where
			TT_T_5623.no_dept = donne.no_dept
			and TT_T_5623.no_session = donne.no_session
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : octroi (supervise)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_octroi = TT_T_5623.act_octroi + 
	sum (supervise.pourc_superv
		by	supervise.no_dept,
			supervise.no_session
		where	supervise.no_session = TT_T_5621.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "17"
		)
)
		where
			TT_T_5623.no_dept = supervise.no_dept
			and TT_T_5623.no_session = supervise.no_session
\G
==================================================================
MAJ DE TT_T_5623 : AJOUT DE LA SESSION 99999 (L'ANNEE)
==================================================================\P\R
APPEND TO TT_T_5623 
(DEPARTEMENT.no_dept,
no_session="99999",
ACT_reg=0.0,
ACT_inv=0.0,
ACT_subst=0.0,
ACT_octroi=0.0)
\G
 DELETE TT_T_5623 where TT_T_5623.no_dept >= "9"
\g
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : REG (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_REG = 
	sum (donne.pourc_tache
		by	donne.no_dept
		where	donne.no_session = TT_T_5621.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5621.no_emp
			and (TT_T_5621.code_sta_ens = "01" or TT_T_5621.code_sta_ens = "02")
		)
)
		where
			TT_T_5623.no_dept = donne.no_dept
			and TT_T_5623.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : REG (supervise)(POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_REG = TT_T_5623.act_reg + 
	sum (supervise.pourc_superv
		by	supervise.no_dept
		where	supervise.no_session = TT_T_5621.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5621.no_emp
			and (TT_T_5621.code_sta_ens = "01" or TT_T_5621.code_sta_ens = "02")
		)
)
		where	
			TT_T_5623.no_dept = supervise.no_dept
			and TT_T_5623.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : inv (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_inv = 
	sum (donne.pourc_tache
		by	donne.no_dept
		where	donne.no_session = TT_T_5621.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "13"
		)
)
		where
			TT_T_5623.no_dept = donne.no_dept
			and TT_T_5623.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : inv (supervise) (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_inv = TT_T_5623.act_inv + 
	sum (supervise.pourc_superv
		by	supervise.no_dept
		where	supervise.no_session = TT_T_5621.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "13"
		)
)
		where
			TT_T_5623.no_dept = supervise.no_dept
			and TT_T_5623.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : subst (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_subst = 
	sum (donne.pourc_tache
		by	donne.no_dept
		where	donne.no_session = TT_T_5621.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "14"
		)
)
		where
			TT_T_5623.no_dept = donne.no_dept
			and TT_T_5623.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : subst (supervise) (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_subst = TT_T_5623.act_subst + 
	sum (supervise.pourc_superv
		by	supervise.no_dept
		where	supervise.no_session = TT_T_5621.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "14"
		)
)
		where
			TT_T_5623.no_dept = supervise.no_dept
			and TT_T_5623.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : octroi (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_octroi = 
	sum (donne.pourc_tache
		by	donne.no_dept
		where	donne.no_session = TT_T_5621.NO_SESSION
			and donne.code_ens != "C"
			and donne.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "17"
		)
)
		where
			TT_T_5623.no_dept = donne.no_dept
			and TT_T_5623.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5623 : NB. ACTIVITES D'ENSEIGNEMENT : octroi (supervise) (POUR L'ANNEE)
==================================================================\P\R
REPLACE TT_T_5623
(ACT_octroi = TT_T_5623.act_octroi + 
	sum (supervise.pourc_superv
		by	supervise.no_dept
		where	supervise.no_session = TT_T_5621.NO_SESSION
			and supervise.code_ens != "C"
			and supervise.no_emp = TT_T_5621.no_emp
			and TT_T_5621.code_sta_ens = "17"
		)
)
		where
			TT_T_5623.no_dept = supervise.no_dept
			and TT_T_5623.no_session = "99999"
\G
==================================================================
MAJ DE TT_T_5623 : AJOUT DU DEPARTEMENT Z (TOTAL POUR L'UQAC)
==================================================================\P\R
APPEND TO TT_T_5623
(NO_DEPT = "Z",NO_SESSION = TT_T_5623.NO_SESSION,
ACT_REG=SUM(TT_T_5623.ACT_REG BY TT_T_5623.NO_SESSION),
ACT_INV=SUM(TT_T_5623.ACT_INV BY TT_T_5623.NO_SESSION),
ACT_SUBST=SUM(TT_T_5623.ACT_SUBST BY TT_T_5623.NO_SESSION),
ACT_OCTROI=SUM(TT_T_5623.ACT_OCTROI BY TT_T_5623.NO_SESSION))
\G
==================================================================
CREATION DE TT_T_5624 : TABLE UTILISEE POUR LE REPORT
==================================================================\P\R
$  equel 'VNODE
DESTROY TT_T_5624
RETRIEVE INTO TT_T_5624 UNIQUE
(TT_T_5623.no_dept,
DESC_DEPT="                                 ",
TT_T_5623.no_session,
reg= 0.0,
ACT_REG= 0.0,
NB_REG= 0.0,
INV= 0.0,
ACT_INV= 0.0,
NB_INV= 0.0,
SUBST= 0.0,
ACT_SUBST= 0.0,
NB_SUBST= 0.0,
OCTROI= 0.0,
ACT_OCTROI= 0.0,
NB_OCTROI= 0.0,
NB_ACTIV= 0.0,
NB_PROF= 0.0,
MOYDEPT= 0.0)
sort by no_dept, no_session
\G
==================================================================
MAJ DE TT_T_5624 : DEPARTEMENT
==================================================================\P\R
REPLACE TT_T_5624
(DESC_DEPT = DEPARTEMENT.DESC_DEPT)
WHERE DEPARTEMENT.NO_DEPT = TT_T_5624.NO_DEPT
\G
REPLACE TT_T_5624
(DESC_DEPT = "MOYENNE PAR STATUT ENSEIGNANT")
WHERE TT_T_5624.NO_DEPT= "Z"
\G
==================================================================
MAJ DE TT_T_5624 : REG
==================================================================\P\R
REPLACE TT_T_5624
(
reg= TT_T_5623.ACT_REG / TT_T_5622.NB_REG)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
AND TT_T_5622.NB_REG > 0.00
\G
REPLACE TT_T_5624
(
ACT_REG= TT_T_5623.ACT_REG)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
REPLACE TT_T_5624
(
NB_REG= TT_T_5622.NB_REG)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
==================================================================
MAJ DE TT_T_5624 : INV
==================================================================\P\R
REPLACE TT_T_5624
(
INV= TT_T_5623.ACT_INV / TT_T_5622.NB_INV)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
AND TT_T_5622.NB_INV > 0.00
\G
REPLACE TT_T_5624
(
ACT_INV= TT_T_5623.ACT_INV)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
REPLACE TT_T_5624
(
NB_INV= TT_T_5622.NB_INV)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
==================================================================
MAJ DE TT_T_5624 : SUBST
==================================================================\P\R
REPLACE TT_T_5624
(
SUBST= TT_T_5623.ACT_SUBST / TT_T_5622.NB_SUBST)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
AND TT_T_5622.NB_SUBST > 0.00
\G
REPLACE TT_T_5624
(
ACT_SUBST= TT_T_5623.ACT_SUBST)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
REPLACE TT_T_5624
(
NB_SUBST= TT_T_5622.NB_SUBST)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
==================================================================
MAJ DE TT_T_5624 : OCTROI
==================================================================\P\R
REPLACE TT_T_5624
(
OCTROI= TT_T_5623.ACT_OCTROI / TT_T_5622.NB_OCTROI)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
AND TT_T_5622.NB_OCTROI > 0.00
\G
REPLACE TT_T_5624
(
ACT_OCTROI= TT_T_5623.ACT_OCTROI)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
REPLACE TT_T_5624
(
NB_OCTROI= TT_T_5622.NB_OCTROI)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
==================================================================
MAJ DE TT_T_5624 : MOYDEPT
==================================================================\P\R
REPLACE TT_T_5624
(
NB_ACTIV=
	(TT_T_5623.ACT_REG +
	TT_T_5623.ACT_INV +
	TT_T_5623.ACT_SUBST +
	TT_T_5623.ACT_OCTROI) 
)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
REPLACE TT_T_5624
(
NB_PROF=
	(TT_T_5622.NB_REG +
	TT_T_5622.NB_INV +
	TT_T_5622.NB_SUBST +
	TT_T_5622.NB_OCTROI)
)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
\G
REPLACE TT_T_5624
(
MOYDEPT=
	(TT_T_5623.ACT_REG +
	TT_T_5623.ACT_INV +
	TT_T_5623.ACT_SUBST +
	TT_T_5623.ACT_OCTROI) /
	(TT_T_5622.NB_REG +
	TT_T_5622.NB_INV +
	TT_T_5622.NB_SUBST +
	TT_T_5622.NB_OCTROI)
)
WHERE TT_T_5623.NO_DEPT = TT_T_5622.NO_DEPT
AND TT_T_5623.NO_SESSION = TT_T_5622.NO_SESSION
AND TT_T_5624.NO_DEPT = TT_T_5623.NO_DEPT
AND TT_T_5624.NO_SESSION = TT_T_5623.NO_SESSION
AND (TT_T_5622.NB_REG +
     TT_T_5622.NB_INV +
     TT_T_5622.NB_SUBST +
     TT_T_5622.NB_OCTROI) > 0.00
\G
\Q
/*011*/
$  ereport 'VNODE GAR_5_6_2
/**/
$  equel 'VNODE
  DESTROY TT_T_5621,TT_T_5622,TT_T_5623,TT_T_5624
\G\Q
