$!
$!*****************************************************************************
$! Modifier:
$!
$! 2005-10-25 (FT) Exclure les cours qui sont dans les tables ACTIVITES_CC et
$!	ACTIVITES_SS
$! 20-03-2003 (FT) Ajuster certains 'REPLACE' avec des 'SUM...BY'
$!*****************************************************************************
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
==============================================================
CREATION DE TT_T_5421 : TABLE DES ACTIVITES DE DONNE
==============================================================\P\R
 destroy TT_T_5421
 retrieve into TT_T_5421 unique
 (
   no_dept=donne.no_dept,
   no_session = donne.no_session,
   cycle_cours=cours.cycle_cours,
   nb_credits=cours.nb_credits,
   nb_reg=0.0,
   nb_ant=0.0,
   nb_appoint=0.0,
   nb_autre=0.0,
   nb_rep=0.0
 ) where
        donne.sigle_cours = cours.sigle_cours
/*001*/
        and donne.no_session >= "19882"
        and donne.no_session <= "19891"
/**/
        and (donne.etat_cours = "" or donne.etat_cours = "1")
   sort by
        no_session,
        no_dept,
        cycle_cours,
        nb_credits
\G
range of a is TT_T_1541a
range of b is TT_T_1541a
delete  a
where a.no_session < b.no_sESSION
AND A.NO_EMP = B.NO_EMP


==============================================================
MAJ DE TT_T_5421 : AVEC LES ACTIVITES DE DONNE  - reg
==============================================================\P\R
 replace TT_T_5421
  (
   nb_reg= sum (donne.pourc_tache
                by
                  donne.no_dept,
                  donne.no_session,
                  cours.cycle_cours,
                  cours.nb_credits
                where
                  (donne.code_ens = "1" or donne.code_ens = "2")
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
                )
    )
WHERE
        (donne.code_ens = "1" or donne.code_ens = "2")
        and donne.sigle_cours = cours.sigle_cours
/*001*/
        and donne.no_session >= "19882"
	and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
\G
==============================================================
MAJ DE TT_T_5421 : AVEC LES ACTIVITES DE DONNE  - ant
==============================================================\P\R
 replace TT_T_5421
  (
   nb_ant= sum (donne.pourc_tache
                by
                  donne.no_dept,
                  donne.no_session,
                  cours.cycle_cours,
                  cours.nb_credits
                where
                  donne.code_ens = "B"
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
                )
    )
where
                  donne.code_ens = "B" 
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
\G
==============================================================
MAJ DE TT_T_5421 : AVEC LES ACTIVITES DE DONNE  - appoint
==============================================================\P\R
 replace TT_T_5421
  (
   nb_appoint= sum (donne.pourc_tache
                by
                  donne.no_dept,
                  donne.no_session,
                  cours.cycle_cours,
                  cours.nb_credits
                where
                  donne.code_ens = "3"
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
                )
   )
where
                  donne.code_ens = "3"
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
\G
==============================================================
MAJ DE TT_T_5421 : AVEC LES ACTIVITES DE DONNE  - autre tache
==============================================================\P\R
 replace TT_T_5421
  (
   nb_autre= sum (donne.pourc_tache
                by
                  donne.no_dept,
                  donne.no_session,
                  cours.cycle_cours,
                  cours.nb_credits
                where
                  donne.code_ens != "1"
		  and donne.code_ens != "2"
                  and donne.code_ens != "B"
		  and donne.code_ens != "C"
		  and donne.code_ens != "3"
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
                )
  )
where
                  donne.code_ens != "1"
		  and donne.code_ens != "2"
                  and donne.code_ens != "B"
		  and donne.code_ens != "C"
		  and donne.code_ens != "3"
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
\G
==============================================================
MAJ DE TT_T_5421 : AVEC LES ACTIVITES DE DONNE  - autre charge
==============================================================\P\R
replace TT_T_5421 (nb_autre= TT_T_5421.nb_autre +
 sum (donne.pourc_charg
   by donne.no_dept, donne.no_session, cours.cycle_cours, cours.nb_credits
   where donne.code_ens != "1" and donne.code_ens != "2"
     and donne.code_ens != "B" and donne.code_ens != "C"
     and donne.code_ens != "3" and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
   and donne.etat_cours = "1" 
   ))
where donne.code_ens != "1" and donne.code_ens != "2"
  and donne.code_ens != "B" and donne.code_ens != "C"
  and donne.code_ens != "3" and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
   and donne.etat_cours = "1" 
     and TT_T_5421.no_dept = donne.no_dept
     and TT_T_5421.no_session = donne.no_session
     and TT_T_5421.cycle_cours = cours.cycle_cours
     and TT_T_5421.nb_credits = cours.nb_credits
\g
==============================================================
MAJ DE TT_T_5421 : AVEC LES ACTIVITES DE DONNE  - rep
==============================================================\P\R
 replace TT_T_5421
  (
   nb_rep= sum (donne.pourc_tache
                by
                  donne.no_dept,
                  donne.no_session,
                  cours.cycle_cours,
                  cours.nb_credits
                where
                  donne.code_ens = "C"
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
                )
    )
where
                  donne.code_ens = "C" 
                  and donne.sigle_cours = cours.sigle_cours
/*001*/
                  and donne.no_session >= "19882"
                  and donne.no_session <= "19891"
/**/
        and TT_T_5421.no_dept = donne.no_dept
        and TT_T_5421.no_session = donne.no_session
        and TT_T_5421.cycle_cours = cours.cycle_cours
        and TT_T_5421.nb_credits = cours.nb_credits
\G
==============================================================
CREATION DE TT_T_5422 : TABLE DES ACTIVITES DE SUPERVISE
==============================================================\P\R
 destroy TT_T_5422
 retrieve into TT_T_5422 unique
 (
   no_dept=supervise.no_dept,
   no_session = supervise.no_session,
   cycle_cours=cours.cycle_cours,
   nb_credits= 99,
   nb_reg=0.0,
   nb_ant=0.0,
   nb_appoint=0.0,
   nb_autre=0.0,
   nb_rep=0.0
 ) where
        supervise.sigle_cours = cours.sigle_cours
/*002*/
        and supervise.no_session >= "19882"
        and supervise.no_session <= "19891"
/**/
   sort by
        no_session,
        no_dept,
        cycle_cours,
        nb_credits
\G
==============================================================
MAJ DE TT_T_5422 : AVEC LES ACTIVITES DE SUPERVISE - reg
==============================================================\P\R
 replace TT_T_5422
  (
   nb_reg= sum (supervise.pourc_superv
                by
                  supervise.no_dept,
                  supervise.no_session,
                  cours.cycle_cours
                where
                  (supervise.code_ens = "1" or supervise.code_ens = "2")
                  and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
	          and TT_T_5422.no_dept = supervise.no_dept
        	  and TT_T_5422.no_session = supervise.no_session
        	  and TT_T_5422.cycle_cours = cours.cycle_cours
        	  and TT_T_5422.nb_credits = 99
                )
   )
where
                  (supervise.code_ens = "1" or supervise.code_ens = "2")
                  and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
	          and TT_T_5422.no_dept = supervise.no_dept
        	  and TT_T_5422.no_session = supervise.no_session
        	  and TT_T_5422.cycle_cours = cours.cycle_cours
        	  and TT_T_5422.nb_credits = 99
\G
==============================================================
MAJ DE TT_T_5422 : AVEC LES ACTIVITES DE SUPERVISE - ant
==============================================================\P\R
 replace TT_T_5422
  (
   nb_ant= sum (supervise.pourc_superv
                by
                  supervise.no_dept,
                  supervise.no_session,
                  cours.cycle_cours
                where
                  supervise.code_ens = "B" 
                  and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
	          and TT_T_5422.no_dept = supervise.no_dept
        	  and TT_T_5422.no_session = supervise.no_session
        	  and TT_T_5422.cycle_cours = cours.cycle_cours
        	  and TT_T_5422.nb_credits = 99
                )
   )
where
                  supervise.code_ens = "B"
                  and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
	          and TT_T_5422.no_dept = supervise.no_dept
        	  and TT_T_5422.no_session = supervise.no_session
        	  and TT_T_5422.cycle_cours = cours.cycle_cours
        	  and TT_T_5422.nb_credits = 99
\G
==============================================================
MAJ DE TT_T_5422 : AVEC LES ACTIVITES DE SUPERVISE - appoint
==============================================================\P\R
 replace TT_T_5422
  (
   nb_appoint= sum (supervise.pourc_superv
                by
                  supervise.no_dept,
                  supervise.no_session,
                  cours.cycle_cours
                where
                  supervise.code_ens = "3"
                  and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
	          and TT_T_5422.no_dept = supervise.no_dept
        	  and TT_T_5422.no_session = supervise.no_session
        	  and TT_T_5422.cycle_cours = cours.cycle_cours
        	  and TT_T_5422.nb_credits = 99
                )
   )
where
                  supervise.code_ens = "3"
                  and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
	          and TT_T_5422.no_dept = supervise.no_dept
        	  and TT_T_5422.no_session = supervise.no_session
        	  and TT_T_5422.cycle_cours = cours.cycle_cours
        	  and TT_T_5422.nb_credits = 99
\G
==============================================================
MAJ DE TT_T_5422 : AVEC LES ACTIVITES DE SUPERVISE - autre
==============================================================\P\R
replace TT_T_5422 (nb_autre=
 sum (supervise.pourc_superv
  by supervise.no_dept, supervise.no_session, cours.cycle_cours
  where supervise.code_ens != "1" and supervise.code_ens != "2"
    and supervise.code_ens != "B" and supervise.code_ens != "C"
    and supervise.code_ens != "3" and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
     and TT_T_5422.no_dept = supervise.no_dept
     and TT_T_5422.no_session = supervise.no_session
     and TT_T_5422.cycle_cours = cours.cycle_cours
     and TT_T_5422.nb_credits = 99
)) where supervise.code_ens != "1" and supervise.code_ens != "2"
     and supervise.code_ens != "B" and supervise.code_ens != "C"
     and supervise.code_ens != "3" and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
     and TT_T_5422.no_dept = supervise.no_dept
     and TT_T_5422.no_session = supervise.no_session
     and TT_T_5422.cycle_cours = cours.cycle_cours
     and TT_T_5422.nb_credits = 99
\g
=====================================================================================
MAJ DE TT_T_5422 : AVEC LES ACTIVITES DE SUPERVISE - rep (pas suppose dans supervise)
=====================================================================================\P\R
 replace TT_T_5422
  (
   nb_rep= sum (supervise.pourc_superv
                by
                  supervise.no_dept,
                  supervise.no_session,
                  cours.cycle_cours
                where
                  supervise.code_ens = "C" 
                  and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
	          and TT_T_5422.no_dept = supervise.no_dept
        	  and TT_T_5422.no_session = supervise.no_session
        	  and TT_T_5422.cycle_cours = cours.cycle_cours
        	  and TT_T_5422.nb_credits = 99
                )
   )
where
                  supervise.code_ens = "C"
                  and supervise.sigle_cours = cours.sigle_cours
/*002*/
                  and supervise.no_session >= "19882"
                  and supervise.no_session <= "19891"
/**/
	          and TT_T_5422.no_dept = supervise.no_dept
        	  and TT_T_5422.no_session = supervise.no_session
        	  and TT_T_5422.cycle_cours = cours.cycle_cours
        	  and TT_T_5422.nb_credits = 99
\G
==============================================================
COPIE DE TT_T_5422 A LA FIN DE TT_T_5421 
==============================================================\P\R
append to TT_T_5421 (
   no_dept=TT_T_5422.no_dept,
   no_session = TT_T_5422.no_session,
   cycle_cours= TT_T_5422.cycle_cours,
   nb_credits= TT_T_5422.nb_credits,
   nb_reg= TT_T_5422.nb_reg,
   nb_ant= TT_T_5422.nb_ant,
   nb_appoint= TT_T_5422.nb_appoint,
   nb_autre= TT_T_5422.nb_autre,
   nb_rep= TT_T_5422.nb_rep)
\g
 destroy TT_T_5423
 retrieve into TT_T_5423 unique
 (
   no_session = TT_T_5421.no_session,
   cycle_cours=TT_T_5421.cycle_cours,
   nb_credits=TT_T_5421.nb_credits,
   nb_reg= 0.0,
   nb_ant= 0.0,
   nb_appoint= 0.0,
   nb_autre= 0.0,
   nb_rep= 0.0)
   sort by
        no_session,
        cycle_cours,
        nb_credits
\G
replace TT_T_5423
  (
   nb_reg= sum (TT_T_5421.nb_reg
                by
                  TT_T_5421.no_session,
                  TT_T_5421.cycle_cours,
                  TT_T_5421.nb_credits
                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
))                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
\G
replace TT_T_5423
  (
   nb_ant= sum (TT_T_5421.nb_ant
                by
                  TT_T_5421.no_session,
                  TT_T_5421.cycle_cours,
                  TT_T_5421.nb_credits
                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
))                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
\G
replace TT_T_5423
  (
   nb_appoint= sum (TT_T_5421.nb_appoint
                by
                  TT_T_5421.no_session,
                  TT_T_5421.cycle_cours,
                  TT_T_5421.nb_credits
                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
))                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
\G
replace TT_T_5423
  (
   nb_autre=sum (TT_T_5421.nb_autre
                by
                  TT_T_5421.no_session,
                  TT_T_5421.cycle_cours,
                  TT_T_5421.nb_credits
                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
))                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
\G
replace TT_T_5423
  (
   nb_rep= sum (TT_T_5421.nb_rep
                by
                  TT_T_5421.no_session,
                  TT_T_5421.cycle_cours,
                  TT_T_5421.nb_credits
                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
))                where
	TT_T_5423.no_session = TT_T_5421.no_session 
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits
\G
 destroy TT_T_5424
 retrieve into TT_T_5424 unique
 (
   cycle_cours=TT_T_5421.cycle_cours,
   nb_credits=TT_T_5421.nb_credits,
   nb_reg= 0.0,
   nb_ant= 0.0,
   nb_appoint= 0.0,
   nb_autre= 0.0,
   nb_rep= 0.0)
   sort by
        cycle_cours,
        nb_credits
\G
replace TT_T_5424
  (
   nb_reg= sum (TT_T_5421.nb_reg
                by
                  TT_T_5421.cycle_cours,
                  TT_T_5421.nb_credits
                where
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits
))                where
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits
\G
replace TT_T_5424
  (
   nb_ant= sum (TT_T_5421.nb_ant
                by
                  TT_T_5421.cycle_cours,
                  TT_T_5421.nb_credits
                where
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits
))
                where
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits
\G
replace TT_T_5424
  (
   nb_appoint= sum (TT_T_5421.nb_appoint
                by
                  TT_T_5421.cycle_cours,
                  TT_T_5421.nb_credits
                where
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits
))
                where
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits
\G
replace TT_T_5424                                                                                   
  (                                                                                                 
   nb_autre=sum (TT_T_5421.nb_autre                                                                 
                by                                                                                  
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5424                                                                                   
  (                                                                                                 
   nb_rep= sum (TT_T_5421.nb_rep                                                                    
                by                                                                                  
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
 destroy TT_T_5423                                                                                  
 retrieve into TT_T_5423 unique                                                                     
 (                                                                                                  
   no_session = TT_T_5421.no_session,                                                               
   cycle_cours=TT_T_5421.cycle_cours,                                                               
   nb_credits=TT_T_5421.nb_credits,                                                                 
   nb_reg= 0.0,                                                                                     
   nb_ant= 0.0,                                                                                     
   nb_appoint= 0.0,                                                                                 
   nb_autre= 0.0,                                                                                   
   nb_rep= 0.0)                                                                                     
   sort by                                                                                          
        no_session,                                                                                 
        cycle_cours,                                                                                
        nb_credits                                                                                  
\G                                                                                                  
replace TT_T_5423                                                                                   
  (                                                                                                 
   nb_reg= sum (TT_T_5421.nb_reg                                                                    
                by                                                                                  
                  TT_T_5421.no_session,                                                             
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5423                                                                                   
  (                                                                                                 
   nb_ant= sum (TT_T_5421.nb_ant                                                                    
                by                                                                                  
                  TT_T_5421.no_session,                                                             
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5423                                                                                   
  (                                                                                                 
   nb_appoint= sum (TT_T_5421.nb_appoint                                                            
                by                                                                                  
                  TT_T_5421.no_session,                                                             
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5423                                                                                   
  (                                                                                                 
   nb_autre=sum (TT_T_5421.nb_autre                                                                 
                by                                                                                  
                  TT_T_5421.no_session,                                                             
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5423                                                                                   
  (                                                                                                 
   nb_rep= sum (TT_T_5421.nb_rep                                                                    
                by                                                                                  
                  TT_T_5421.no_session,                                                             
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
	TT_T_5423.no_session = TT_T_5421.no_session                                                        
        and TT_T_5423.cycle_cours = TT_T_5421.cycle_cours                                           
        and TT_T_5423.nb_credits = TT_T_5421.nb_credits                                             
\G
 destroy TT_T_5424                                                                                  
 retrieve into TT_T_5424 unique                                                                     
 (                                                                                                  
   cycle_cours=TT_T_5421.cycle_cours,                                                               
   nb_credits=TT_T_5421.nb_credits,                                                                 
   nb_reg= 0.0,                                                                                     
   nb_ant= 0.0,                                                                                     
   nb_appoint= 0.0,                                                                                 
   nb_autre= 0.0,                                                                                   
   nb_rep= 0.0)                                                                                     
   sort by                                                                                          
        cycle_cours,                                                                                
        nb_credits                                                                                  
\G                                                                                                  
replace TT_T_5424                                                                                   
  (                                                                                                 
   nb_reg= sum (TT_T_5421.nb_reg                                                                    
                by                                                                                  
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5424                                                                                   
  (                                                                                                 
   nb_ant= sum (TT_T_5421.nb_ant                                                                    
                by                                                                                  
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5424                                                                                   
  (                                                                                                 
   nb_appoint= sum (TT_T_5421.nb_appoint                                                            
                by                                                                                  
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5424                                                                                   
  (                                                                                                 
   nb_autre=sum (TT_T_5421.nb_autre                                                                 
                by                                                                                  
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5424                                                                                   
  (                                                                                                 
   nb_rep= sum (TT_T_5421.nb_rep                                                                    
                by                                                                                  
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5424.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5424.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
 destroy TT_T_5425                                                                                  
 retrieve into TT_T_5425 unique                                                                     
 (                                                                                                  
   no_dept=TT_T_5421.no_dept,
   cycle_cours=TT_T_5421.cycle_cours,                                                               
   nb_credits=TT_T_5421.nb_credits,                                                                 
   nb_reg= 0.0,                                                                                     
   nb_ant= 0.0,                                                                                     
   nb_appoint= 0.0,                                                                                 
   nb_autre= 0.0,                                                                                   
   nb_rep= 0.0)                                                                                     
   sort by                                                                                          
	no_dept,
        cycle_cours,                                                                                
        nb_credits                                                                                  
\G                                                                                                  
replace TT_T_5425                                                                                   
  (                                                                                                 
   nb_reg= sum (TT_T_5421.nb_reg                                                                    
                by                                                                                  
                  TT_T_5421.no_dept,
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5425                                                                                   
  (                                                                                                 
   nb_ant= sum (TT_T_5421.nb_ant                                                                    
                by                                                                                  
                  TT_T_5421.no_dept,
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5425                                                                                   
  (                                                                                                 
   nb_appoint= sum (TT_T_5421.nb_appoint                                                            
                by                                                                                  
                  TT_T_5421.no_dept,
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5425                                                                                   
  (                                                                                                 
   nb_autre=sum (TT_T_5421.nb_autre                                                                 
                by                                                                                  
                  TT_T_5421.no_dept,
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
replace TT_T_5425                                                                                   
  (                                                                                                 
   nb_rep= sum (TT_T_5421.nb_rep                                                                    
                by                                                                                  
                  TT_T_5421.no_dept,
                  TT_T_5421.cycle_cours,                                                            
                  TT_T_5421.nb_credits                                                              
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
		)
  )
                where                                                                               
        TT_T_5425.no_dept = TT_T_5421.no_dept  and
        TT_T_5425.cycle_cours = TT_T_5421.cycle_cours                                               
        and TT_T_5425.nb_credits = TT_T_5421.nb_credits                                             
\G                                                                                                  
\q                                                                                                  
$  ereport 'VNODE gar_5_4_2_1
$  ereport 'VNODE gar_5_4_2_1a
$  ereport 'VNODE gar_5_4_2_2
$  ereport 'VNODE gar_5_4_2_3
$copy gar_5_4_2_1.lis, gar_5_4_2_1a.lis, gar_5_4_2_2.lis, gar_5_4_2_3.lis gar_5_4_2.lis
$  equel 'VNODE
 destroy TT_T_5421,TT_T_5422,TT_T_5423,TT_T_5424,TT_T_5425
\g\q
