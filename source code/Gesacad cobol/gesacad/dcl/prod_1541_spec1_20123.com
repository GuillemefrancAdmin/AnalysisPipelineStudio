$!*****************************************************************************
$!	
$!	Procédure sur demande  PROD_1541_SPEC1_20123.COM  pour calcul de rétro   
$!	(2 tables 'EMPLOYE'  et 3 tables d'échelle de salaires)
$!	
$!	2020/06/01 : Cette procédure a été modifiée pour imprimer les fiches salariales suite aux augmentations de salaire des profs
$!
$!			1. 2% le 1er juin 2019
$!		  2. 2% le 1er juin 2020
$!		  3. Avancement d'échelon du 1er juin
$!
$!				(non documenté pour l'usager)	
$!				(semblable à GAR_1_5_4_1)
$!	
$!		salaire_1  : salaire au 1er juin 2018
$!		salaire_n1 : augmentation de 2% au 1er juin 2019
$!		salaire_2  : augmentation de 2% au 1er juin 2020			/* pas nécessaire - absent de la fiche salariale */
$!		salaire_n2 : changement d'échelon 
$!
$!	Tables utilisées (2020):
$!	
$!			bck_employe_20200601    (avant les avancements d'échelon du 01/06/2012)
$!			employe 
$!		
$!			tt_salaire_prof_20180601  (Classe_echel_Anny_20180601 )   (échelle-salaires du 01-06-2018)
$!			tt_salaire_prof_20190601  (Classe_echel_Anny_20190601)		(échelle-salaires du 01-06-2019 - aug. 2%)
$!			tt_salaire_prof_20200601  (CLASSE_ECHEL) 								  (échelle-salaires 01-06-2020 - aug. 2%)
$!
$!	Paramètres:
$!		
$!		- session --->	Pour la sélection des codes de statuts ensei-	
$!				gnants.
$!
$!		- codes de statuts enseignants ---> RÉGULIERS (01,02,13,14,15,
$!							       16,17)	
$!						    CHARGÉS DE COURS (05,18)
$!
$!		- date de sélection pour les fin de contrats
$!		  exemple:
$!			(e.dat_fin_con = " " or e.dat_fin_con >  "01/04/2012")
$!
$!		- dates pour les rapports
$!			$  ereport __NODE__::__DATABASE__ gar_1_5_4_1a
$!				(date_param="2012",date_param1="2012")
$!			$ rparams="(date_param=\""01/06/2012\"")"
$!
$!!!!!!!!!!!!!!!!!!  ereport __NODE__::__DATABASE__ gar_1_5_4_2 "''rparams'" 
$!
$!
$!	RAPPORTS:
$!		gar_1_5_4_1_spec1_2012 	fiches salariales
$!		gar_1_5_4_2_spec1_2012 	rapport global
$!
$!*****************************************************************************
$!
$!
$ write sys$output "Début du traitement "
$!
$!
$ set verify
$!
$ @[ln.__ENV__.sources]global.com
$ USERNAME=F$TRNLNM("USERNAME")
$ NODE=F$TRNLNM("NODE")
$ PRODUCTION=F$TRNLNM("PRODUCTION")
$ VNODE=F$TRNLNM("VNODE")
$!
$!
$ assign MULTINATIONAL		ii_date_format 
$!
$  equel 'VNODE                                                                   
 set lockmode session where readlock = nolock                                  
\g                                                                              
/*-------------------------------------------------------------------------       
CREATION DE TT_T_1541: TABLE DES DERNIERS STATUTS ENSEIGNANTS                   
-------------------------------------------------------------------------*/    
destroy TT_T_1541a
RANGE OF A IS A_UN_STA_ENS
RETRIEVE INTO TT_T_1541a UNIQUE (A.NO_EMP,A.NO_SESSION,A.CODE_STA_ENS) WHERE
/*001*/
A.NO_SESSION <= "20202" AND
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

\g
/******* SORT BY  A.NO_EMP, A.NO_SESSION ASCENDING ********/
RANGE OF A IS TT_T_1541A
RETRIEVE INTO tt_t_ad_a (A.ALL)                                                              
\g   
RANGE OF A IS TT_T_1541
RETRIEVE INTO tt_t_ad (A.ALL)                                                              
\g   
destroy tt_t_1541a
\g

/*********************
		avant modif.
destroy TT_T_1541                                                               
RANGE OF A IS A_UN_STA_ENS                                                      
RETRIEVE INTO TT_T_1541 UNIQUE (A.ALL) WHERE                                    
a.no_session <= "19892" and                                                      
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR                              
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14")                                
SORT BY A.NO_EMP, A.NO_SESSION                                                  
\g                                                                              
range of a is TT_T_1541                                                         
range of b is TT_T_1541                                                         
delete  a                                                                       
where a.no_session < b.no_sESSION                                               
AND A.NO_EMP = B.NO_EMP
*************************/                                                                                                                                      
/*-------------------------------------------------------------------------       
CREATION DE TT_T_1542: TABLE QUI SERA UTILISEE LORS DU "REPORT"                 **** e.dat_fin_con > '01/06/2020'  .... dat_depart ***
la table 'TT_T_1542' va servir pour le rapport                                                               
-------------------------------------------------------------------------*/     
destroy TT_T_1542                                                               
RANGE OF E IS employe                                                      
RETRIEVE INTO TT_T_1542 (E.NO_EMP,                                              
E.NOM_EMP, E.PRENOM_EMP, E.NO_UNI_ADM,                                          
DESC_UNI_ADM = "                              ",                                
DESC_STA_ENS = "                               ",code_emp=" ",
SALAIRE_1= 0.0, SALAIRE_2= 0.0,  
ECHELON_1="  ",CATEGORIE_1=" ",                                                          
ECHELON_2="  ",CATEGORIE_2=" ",                                      
SALAIREn_1= 0.0, SALAIREN_2= 0.0,
ECHELONn_1="  ",CATEGORIEn_1=" ",                                                          
ECHELONN_2=E.ECHELON,CATEGORIEN_2=E.CATEGORIE,                                      
E.AN_PERM)                                                                      
WHERE E.NO_EMP = TT_T_1541.NO_EMP AND                                                                                                                                                                          
(                                                                               
  (                                                                             
	TT_T_1541.CODE_STA_ENS = "13" or TT_T_1541.CODE_STA_ENS = "14"                 
		and                                                                           
	(e.dat_fin_con = " " or e.dat_fin_con >  "01/06/1989")                            
  )                                                                             
        OR                                                                      
	TT_T_1541.CODE_STA_ENS = "01" or TT_T_1541.CODE_STA_ENS = "02"                 
)  
and e.dat_depart = " "                                                                             

sort by e.nom_emp, e.prenom_emp          
\g 

/*-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHER LES ANCIENS ÉCHELONS/CATÉGORIES 
		  DANS L'ANCIENNE TABLE D'EMPLOYÉS  (BCK_EMPLOYE)
-------------------------------------------------------------------------*/     
RANGE OF E IS  bck_employe_20200601 
REPLACE TT_T_1542 (
  ECHELON_1=E.ECHELON,CATEGORIE_1=E.CATEGORIE,                                      
  ECHELONN_1=E.ECHELON,CATEGORIEN_1=E.CATEGORIE,
  ECHELON_2=E.ECHELON,CATEGORIE_2=E.CATEGORIE)
  WHERE E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              

/**** inutile
RANGE OF E IS  employe 
REPLACE TT_T_1542 (                                      
  ECHELONN_2=E.ECHELON,CATEGORIEN_2=E.CATEGORIE )
  WHERE E.NO_EMP = TT_T_1542.NO_EMP 
\g                                             
******/
                                 
/****************************
*****************************		ETAIT EN COMMENTAIRE EN 20123  */

/*-------------------------------------------------------------------------       
RANGE OF E IS employe                                                           
REPLACE TT_T_1542 (
  ECHELON_2="  " , CATEGORIE_2=" ",
  ECHELONN_2="  ", CATEGORIEN_2= " ")
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_depart != " "  and  e.dat_depart < "01/04/2012")                                                                             
-------------------------------------------------------------------------*/     
/*-------------------------------------------------------------------------       
RANGE OF E IS employe                                                           
REPLACE TT_T_1542 (
  ECHELON_2="  " , CATEGORIE_2=" ",
  ECHELONN_2="  ", CATEGORIEN_2= " ")
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_stat_reg != " "  and  e.dat_stat_reg = "01/12/99")                                                                             
-------------------------------------------------------------------------*/     
/*-------------------------------------------------------------------------       
RANGE OF E IS employe                                                           
REPLACE TT_T_1542 (
  ECHELON_3="  " , CATEGORIE_3=" ",
  ECHELONN_3="  ", CATEGORIEN_3= " " )
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_depart != " "  and  e.dat_depart < "01/12/99")                                                                             
-------------------------------------------------------------------------*/     

/****************************
*****************************		FIN DU COMMENTAIRE EN 20123  */



/*------------------------------------------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE LES SALAIRES AVANT L'AUGMENTATION DE 2% (SALAIRE_1) DU 1/06/19 ET APRÈS (SALAIREN_1)
--------------------------------------------------------------------------------------------------------------*/     
RANGE OF E IS bck_employe_20200601                                                           
RANGE OF C IS  tt_salaire_prof_20180601
REPLACE TT_T_1542 (SALAIRE_1=C.SALAIRE)
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIE_1 AND                                           
  C.ECHELON = TT_T_1542.ECHELON_1    and 
  E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              
RANGE OF C IS  tt_salaire_prof_20190601
REPLACE TT_T_1542 (SALAIREN_1=C.SALAIRE)
  where                                                                             
  C.CATEGORIE = TT_T_1542.CATEGORIEN_1 AND                                           
  C.ECHELON = TT_T_1542.ECHELONN_1   and
  E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              


/*------------------------------------------------------------------------------------------------------------------------------------      
MAJ DE TT_T_1542: CHERCHE LES SALAIRES APRÈS L'AUGMENTATION DE 2% (SALAIRE_2) DU 1/06/20 ET APRÈS LE CHANGEMENT D'ÉCHELON (SALAIREN_2)
-------------------------------------------------------------------------------------------------------------------------------------*/     
RANGE OF E IS bck_employe_20200601
RANGE OF C IS  tt_salaire_prof_20200601
REPLACE TT_T_1542 (SALAIRE_2=C.SALAIRE)
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIE_2 AND                                           
  C.ECHELON = TT_T_1542.ECHELON_2  AND
  E.NO_EMP = TT_T_1542.NO_EMP                                                 
\g
RANGE OF E IS EMPLOYE
RANGE OF C IS tt_salaire_prof_20200601 
REPLACE TT_T_1542 (SALAIREN_2=C.SALAIRE)            
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIEN_2 AND                                           
  C.ECHELON = TT_T_1542.ECHELONN_2 AND
  E.NO_EMP = TT_T_1542.NO_EMP                                                   
\g                                                                              
/*-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE L'UNITE ADM.                                          
-------------------------------------------------------------------------*/     
RANGE OF U IS UNITE_ADM                                                         
REPLACE TT_T_1542 (DESC_UNI_ADM = U.DESC_UNI_ADM)                               
WHERE U.NO_UNI_ADM = TT_T_1542.NO_UNI_ADM                                       
\G                                                                              
/*-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE LA DESC. DU STATUT ENSEIGNANT                         
-------------------------------------------------------------------------*/     
range of s is statut_ens                                                        
REPLACE TT_T_1542 (DESC_STA_ENS = S.DESC_STA_ENS)                               
WHERE TT_T_1541.CODE_STA_ENS  = S.CODE_STA_ENS                                  
AND TT_T_1542.NO_EMP = TT_T_1541.NO_EMP                                         
\G                                                                              
                                                                              /*-------------------------------------------------------------------------       
MAJ DE EMPLOYE: CHANGEMENT DE CATEGORIE-ECHELON                                 
-------------------------------------------------------------------------*/    
$
$ rparams="(date_param=\""2019\"",date_param1=\""2020\"")"
$  ereport 'VNODE gar_1_5_4_1_spec1_2012 "''rparams'"
$ rparams="(date_param=\""01/06/2019\"")"
$  ereport 'VNODE gar_1_5_4_2_spec1_2012 "''rparams'"                              
$  equel 'VNODE                                                                    
\g\q                                                                            
$!
$!  à déplacer après le equel 'VNODE			destroy TT_T_1541,TT_T_1542 
$ ENVOYEUR := "sigare@uqac.ca"
$ receveur := "aduchesn@uqac.ca"
$ SHELL sans-accent gar_1_5_4_1_spec1_2012.lis
$ nojob = F$UNIQUE()
$ P1 := "gar_1_5_4_1_spec1_2012"
$ P6 := "gar_1_5_4_1_spec1_2012"
$ COPY gar_1_5_4_1_spec1_2012.lis 'nojob.mac
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60p -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!====fiches
$ RENAME /NEW_VERSION gar_1_5_4_1_spec1_2012.lis  GAR_1_5_4_1.lis
$if "''PRODUCTION'" .eqs. "true"
$then
$@[ln.__ENV__.sources]bon_commande ""gar_1_5_4_1"" ""gar_1_5_4_1"" ""1"" ""1"" ""D"" "" "sigare@uqac.ca"
$else
$@[ln.__ENV__.sources]bon_commande ""gar_1_5_4_1"" ""gar_1_5_4_1"" ""1"" ""1"" ""M"" "" "sigare@uqac.ca"
$endif
$!
$ SHELL sans-accent gar_1_5_4_2_spec1_2012.lis
$ nojob = F$UNIQUE()
$ P1 := "gar_1_5_4_2_spec1_2012"
$ P6 := "gar_1_5_4_2_spec1_2012"
$ COPY gar_1_5_4_2_spec1_2012.lis 'nojob.mac
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60 -o 'P6.pdf -s -i -b 'nojob.mac
$!
