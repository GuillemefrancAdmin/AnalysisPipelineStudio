$!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
$!  ATTENTION AUX MODIFICATIONS -   
$!          GAC_1_5_4.com est  semblable  à  PROD_1541A.COM 
$!
$! Modifier:
$! 2006-05-01 (FT) Ajouter un échelon au classe 3 et 4 (3-25 et 4-21)
$! 2005-05-06 (FT) Ajouter un échelon au classe 3 et 4 (3-24 et 4-20)
$! 2004-05-03 (FT) Ajouter un échelon au classe 3 et 4 (3-23 et 4-19)
$!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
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
-------------------------------------------------------------------------
******
   	cette procedure peut etre soumise par les programmes :
		GAP_1_5_4.qcb (fiche salariale)
		GAP_1_8.qcb (avancement d'echelon des professeurs au 1er juin)
******
CREATION DE TT_T_1541: TABLE DES DERNIERS STATUTS ENSEIGNANTS
-------------------------------------------------------------------------
\R
destroy TT_T_1541a
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_1541a UNIQUE (A.NO_EMP,A.NO_SESSION,A.CODE_STA_ENS) WHERE
/*001*/
A.NO_SESSION <= "19892" AND
/**/
A.NO_EMP != "     "
SORT BY A.NO_EMP, A.NO_SESSION
\g
range of a is TT_T_1541a
range of b is TT_T_1541a
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP
\g
RANGE OF A IS  TT_T_1541a
RETRIEVE INTO TT_T_1541 UNIQUE (A.ALL) WHERE
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR 
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14")
SORT BY A.NO_EMP, A.NO_SESSION
\g
destroy TT_T_1541a                                                               
\g
-------------------------------------------------------------------------
CREATION DE TT_T_1542: TABLE QUI SERA UTILISEE LORS DU "REPORT"
-------------------------------------------------------------------------
\R
destroy TT_T_1542
RANGE OF E IS EMPLOYE
RETRIEVE INTO TT_T_1542 (E.NO_EMP, 
E.NOM_EMP, E.PRENOM_EMP, E.NO_UNI_ADM,
DESC_UNI_ADM = "                              ",
DESC_STA_ENS = "                               ",code_emp=" ",
SALAIRE= 0.0, SALID=0,                                                          
E.ECHELON,E.CATEGORIE,
SALAIREN=0.0,
ECHELONN=E.ECHELON,CATEGORIEN=E.CATEGORIE,
E.AN_PERM)
WHERE E.NO_EMP = TT_T_1541.NO_EMP AND
( 
  (
	TT_T_1541.CODE_STA_ENS = "13" or TT_T_1541.CODE_STA_ENS = "14" 
		and 
/*002*/
     (e.dat_fin_con = " " or e.dat_fin_con > "01/06/1989")
/**/
  )
        OR 
	TT_T_1541.CODE_STA_ENS = "01" or TT_T_1541.CODE_STA_ENS = "02" 
)
and e.dat_depart = " " 
sort by e.nom_emp, e.prenom_emp
\G
-------------------------------------------------------------------------
  Modifier les départ. 05 à 04
-------------------------------------------------------------------------
\R
REPLACE TT_T_1542 (NO_UNI_ADM = "04")
WHERE TT_T_1542.NO_UNI_ADM = "05"
\G
-------------------------------------------------------------------------
MAJ DE TT_T_1542: CHERCHE LE SALAIRE ACTUEL dans la table ANC_CLAS_ECH
RANGE OF C IS CLASSE_ECHEL
REPLACE TT_T_1542 (SALAIRE=c.SALAIRE,SALID=C.TID,SALAIREN=C.SALAIRE)
where
 C.CATEGORIE = TT_T_1542.CATEGORIE AND C.ECHELON = TT_T_1542.ECHELON 
-------------------------------------------------------------------------
\R
RANGE OF anc IS anc_clas_ech
RANGE OF C IS CLASSE_ECHEL
REPLACE TT_T_1542 (SALAIRE=anc.SALAIRE,SALID=C.TID,SALAIREN=C.SALAIRE)
where
  anc.CATEGORIE = TT_T_1542.CATEGORIE AND anc.ECHELON = TT_T_1542.ECHELON 
and C.CATEGORIE = TT_T_1542.CATEGORIE AND C.ECHELON = TT_T_1542.ECHELON 
\g
-------------------------------------------------------------------------
MAJ DE TT_T_1542: code_emp = "N" ---> PAS D'AVANCEMENT D'ÉCHELON
-------------------------------------------------------------------------
\R
REPLACE TT_T_1542 (code_emp="N")
where                                                                           
        (TT_T_1542.CATEGORIE = "3" AND TT_T_1542.ECHELON = "26") or
        (TT_T_1542.CATEGORIE = "4" AND TT_T_1542.ECHELON = "22") 
\g                                                                              
-------------------------------------------------------------------------
MAJ DE TT_T_1542: CHERCHE LE NOUVEAU SALAIRE 
-------------------------------------------------------------------------
\R
REPLACE TT_T_1542 (SALAIREN=C.SALAIRE,
  ECHELONN=C.ECHELON  ,CATEGORIEN=C.CATEGORIE) WHERE                 
  C.echelon = TT_T_1542.echelon + 1   AND
  C.categorie = TT_T_1542.categorie  AND
  (                                                                           
	(TT_T_1542.CATEGORIE != "2" AND TT_T_1542.CATEGORIE != "3"
	 AND TT_T_1542.CATEGORIE != "4")                    
	OR (TT_T_1542.CATEGORIE = "2" AND TT_T_1542.ECHELON != "16")           
	OR (TT_T_1542.CATEGORIE = "3" AND TT_T_1542.ECHELON != "26")           
	OR (TT_T_1542.CATEGORIE = "4" AND TT_T_1542.ECHELON != "22") 
  )                                                                          
\g
-------------------------------------------------------------------------
CREATION DE TT_T_1543: PERM. QUI SONT A II-9 ET SUIV.
-------------------------------------------------------------------------
\R
DESTROY TT_T_1543
RETRIEVE INTO TT_T_1543 UNIQUE (
TT_T_1542.NO_EMP, CATEGORIEN = C.CATEGORIE, ECHELONN = C.ECHELON, 
SALAIREN = C.SALAIRE)
WHERE
TT_T_1542.CATEGORIE = "2"
AND TT_T_1542.ECHELON >= "09"
/*003*/
	AND TT_T_1542.AN_PERM <= "1999"
/**/
AND TT_T_1542.AN_PERM != ""
AND C.CATEGORIE = "3"
AND C.SALAIRE >= TT_T_1542.SALAIREN
SORT BY TT_T_1542.NO_EMP
\G
-------------------------------------------------------------------------
MAJ DE TT_T_1543: DESTRUCTION DES DOUBLES
-------------------------------------------------------------------------
\R
range of a is TT_T_1543
range of b is TT_T_1543
delete  a
where a.ECHELONN > b.ECHELONN
AND A.NO_EMP = B.NO_EMP
\g
-------------------------------------------------------------------------
MAJ DE TT_T_1542: CHERCHE LE NOUVEAU SALAIRE DES PERM. QUI SONT A II-9 ET SUIV.
-------------------------------------------------------------------------
\R
REPLACE TT_T_1542 (SALAIREN=TT_T_1543.SALAIREN,
ECHELONN=TT_T_1543.ECHELONN,CATEGORIEN=TT_T_1543.CATEGORIEN) WHERE
TT_T_1542.NO_EMP = TT_T_1543.NO_EMP
\g
-------------------------------------------------------------------------
CREATION DE TT_T_1543: DOCTEURS QUI SONT A II-9 ET SUIV.
-------------------------------------------------------------------------
\R
DESTROY TT_T_1543
RETRIEVE INTO TT_T_1543 UNIQUE (
TT_T_1542.NO_EMP, CATEGORIEN = C.CATEGORIE, ECHELONN = C.ECHELON, 
SALAIREN = C.SALAIRE)
WHERE
TT_T_1542.CATEGORIE = "2"
AND TT_T_1542.ECHELON >= "09"
AND TT_T_1542.NO_EMP = POSSEDE.NO_EMP
AND POSSEDE.CODE_DIP = "40"
AND POSSEDE.dip_scol_com != "N"
AND C.TID = TT_T_1542.SALID+12
SORT BY TT_T_1542.NO_EMP
\G
-------------------------------------------------------------------------
MAJ DE TT_T_1542: CHERCHE LE NOUVEAU SALAIRE DES DOCT. QUI SONT A II-9 ET SUIV.
-------------------------------------------------------------------------
\R
REPLACE TT_T_1542 (SALAIREN=TT_T_1543.SALAIREN,
ECHELONN=TT_T_1543.ECHELONN,CATEGORIEN=TT_T_1543.CATEGORIEN) WHERE
TT_T_1542.NO_EMP = TT_T_1543.NO_EMP
\g
-------------------------------------------------------------------------
MAJ DE TT_T_1542: CHERCHE L'UNITE ADM.
-------------------------------------------------------------------------
\R
RANGE OF U IS UNITE_ADM
REPLACE TT_T_1542 (DESC_UNI_ADM = U.DESC_UNI_ADM)
WHERE U.NO_UNI_ADM = TT_T_1542.NO_UNI_ADM
\G
-------------------------------------------------------------------------
MAJ DE TT_T_1542: CHERCHE LA DESC. DU STATUT ENSEIGNANT
-------------------------------------------------------------------------
\R
range of s is statut_ens
REPLACE TT_T_1542 (DESC_STA_ENS = S.DESC_STA_ENS)
WHERE TT_T_1541.CODE_STA_ENS  = S.CODE_STA_ENS 
AND TT_T_1542.NO_EMP = TT_T_1541.NO_EMP 
\G
\q
-------------------------------------------------------------------------
MAJ DE EMPLOYE: CHANGEMENT DE CATEGORIE-ECHELON
-------------------------------------------------------------------------
\R
/*004*/
$ rparams="(date_param=\""01/06/1989\"",date_act=\""01/12/1988\"")"
$  ereport 'VNODE gar_1_5_4_1 "''rparams'"
/**/
/*005*/
$ rparams="(date_param=\""01/08/1989\"")"
$  ereport 'VNODE gar_1_5_4_2 "''rparams'"
/**/
$  equel 'VNODE
  destroy TT_T_1541,TT_T_1542,TT_T_1543
\g\q

