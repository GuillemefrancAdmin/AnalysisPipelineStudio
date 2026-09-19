$!*****************************************************************************
$!	
$!	Procédure sur demande  PROD_1541_SPEC1.COM  pour calcul de rétro
$!	(2 tables 'EMPLOYE'  et 3 tables d'échelle de salaires)
$!	
$!				(non documenter pour l'usager)	
$!				(semblable à GAR_1_5_4_1)
$!	
$!	Tables utilisées :
$!			bck_employe_070199  (avant les avancements d'échelon)
$!			EMPLOYE		  
$!		
$!			BCK_CLASSE_ECH_1997	(ancienne échelle-salaires 1997)
$!			BCK_CLASSE_ECH_121998   (ancienne échelle-salaires 1998)
$!			CLASSE_ECHEL 		(échelle-salaires 1999)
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
$!			(e.dat_fin_con = " " or e.dat_fin_con >  "01/03/93")
$!
$!		- dates pour les rapports
$!			$  ereport __NODE__::__DATABASE__ gar_1_5_4_1a
$!				(date_param="01/06/93",date_act="01/03/93")
$!			$ rparams="(date_param=\""01/06/93\"")"
$  ereport __NODE__::__DATABASE__ gar_1_5_4_2 "''rparams'" 
$!
$!
$!	RAPPORTS:
$!		gar_1_5_4_1_spec1 	fiches salariales
$!		gar_1_5_4_2_spec1 	rapport global
$!
$!*****************************************************************************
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
$ assign MULTINATIONAL		ii_date_format 
$!
$  equel 'VNODE                                                                    
 set lockmode session where readlock = nolock                                   
\g                                                                              
-------------------------------------------------------------------------       
CREATION DE TT_T_1541: TABLE DES DERNIERS STATUTS ENSEIGNANTS                   
-------------------------------------------------------------------------\R     
destroy TT_T_1541                                                               
RANGE OF A IS A_UN_STA_ENS                                                      
RETRIEVE INTO TT_T_1541 UNIQUE (A.ALL) WHERE                                    
a.no_session <= "20002" and                                                       
(A.CODE_STA_ENS = "01" or a.code_sta_ens = "02" OR                              
A.CODE_STA_ENS = "13" OR  A.CODE_STA_ENS = "14")                                
SORT BY A.NO_EMP, A.NO_SESSION                                                  
\g                                                                              
range of a is TT_T_1541                                                         
range of b is TT_T_1541                                                         
delete  a                                                                       
where a.no_session < b.no_sESSION                                               
AND A.NO_EMP = B.NO_EMP                                                         
\g                                                                              

-------------------------------------------------------------------------       
CREATION DE TT_T_1542: TABLE QUI SERA UTILISEE LORS DU "REPORT"                 
la table 'TT_T_1542' va servir pour le rapport                                                               
-------------------------------------------------------------------------\R     
destroy TT_T_1542                                                               
RANGE OF E IS EMPLOYE                                                           
RETRIEVE INTO TT_T_1542 (E.NO_EMP,                                              
E.NOM_EMP, E.PRENOM_EMP, E.NO_UNI_ADM,                                          
DESC_UNI_ADM = "                              ",                                
DESC_STA_ENS = "                               ",code_emp=" ",
SALAIRE_1= 0.0, SALAIRE_2= 0.0, SALAIRE_3= 0.0, 
ECHELON_1="  ",CATEGORIE_1=" ",                                                          
ECHELON_2=E.ECHELON,CATEGORIE_2=E.CATEGORIE,                                      
ECHELON_3=E.ECHELON,CATEGORIE_3=E.CATEGORIE,                                      
SALAIREn_1= 0.0, SALAIREN_2= 0.0, SALAIREN_3= 0.0, 
ECHELONn_1="  ",CATEGORIEn_1=" ",                                                          
ECHELONN_2=E.ECHELON,CATEGORIEN_2=E.CATEGORIE,                                      
ECHELONN_3=E.ECHELON,CATEGORIEN_3=E.CATEGORIE,                                      
E.AN_PERM)                                                                      
WHERE E.NO_EMP = TT_T_1541.NO_EMP AND                                           
(                                                                               
  (                                                                             
	TT_T_1541.CODE_STA_ENS = "13" or TT_T_1541.CODE_STA_ENS = "14"                 
		and                                                                           
	(e.dat_fin_con = " " or e.dat_fin_con >  "01/08/98")                            
  )                                                                             
        OR                                                                      
	TT_T_1541.CODE_STA_ENS = "01" or TT_T_1541.CODE_STA_ENS = "02"                 
)                                                                               
and (e.dat_depart = " "  or  e.dat_depart > "01/12/98")
sort by e.nom_emp, e.prenom_emp                                                 
\G                                                                              

-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHER LES ANCIENS ÉCHELONS/CATÉGORIES 
		  DANS L'ANCIENNE TABLE D'EMPLOYÉS  (BCK_EMPLOYE_270599)
-------------------------------------------------------------------------\R     
RANGE OF E IS  bck_employe_070199
REPLACE TT_T_1542 (
  ECHELON_1=E.ECHELON,CATEGORIE_1=E.CATEGORIE,                                      
  ECHELONN_1=E.ECHELON,CATEGORIEN_1=E.CATEGORIE )
  WHERE E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              

RANGE OF E IS EMPLOYE                                                           
REPLACE TT_T_1542 (
  ECHELON_2="  " , CATEGORIE_2=" ",
  ECHELONN_2="  ", CATEGORIEN_2= " ")
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_depart != " "  and  e.dat_depart < "01/06/99")
\g                                                                              
RANGE OF E IS EMPLOYE                                                           
REPLACE TT_T_1542 (
  ECHELON_2="  " , CATEGORIE_2=" ",
  ECHELONN_2="  ", CATEGORIEN_2= " ")
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_stat_reg != " "  and  e.dat_stat_reg = "01/12/99")
\g                                                                              
RANGE OF E IS EMPLOYE                                                           
REPLACE TT_T_1542 (
  ECHELON_3="  " , CATEGORIE_3=" ",
  ECHELONN_3="  ", CATEGORIEN_3= " " )
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_depart != " "  and  e.dat_depart < "01/12/99")
\g                                                                              

-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE LE SALAIRE ACTUEL  ET LE NOUVEAU   # 1
-------------------------------------------------------------------------\R     
RANGE OF E IS EMPLOYE                                                           
RANGE OF C IS  BCK_CLASSE_ECH_1997
REPLACE TT_T_1542 (SALAIRE_1=C.SALAIRE)
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIE_1 AND                                           
  C.ECHELON = TT_T_1542.ECHELON_1    and 
  E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              

RANGE OF C IS  BCK_CLASSE_ECH_121998
REPLACE TT_T_1542 (SALAIREN_1=C.SALAIRE)
  where                                                                             
  C.CATEGORIE = TT_T_1542.CATEGORIEN_1 AND                                           
  C.ECHELON = TT_T_1542.ECHELONN_1   and
  E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              

-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE LE SALAIRE ACTUEL  ET LE NOUVEAU   # 2
-------------------------------------------------------------------------\R     
RANGE OF E IS EMPLOYE                                                           
RANGE OF C IS  BCK_CLASSE_ECH_1997
REPLACE TT_T_1542 (SALAIRE_2=C.SALAIRE)
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIE_2 AND                                           
  C.ECHELON = TT_T_1542.ECHELON_2  and
  E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              

RANGE OF C IS  BCK_CLASSE_ECH_121998
REPLACE TT_T_1542 (SALAIREN_2=C.SALAIRE)
  where                                                                             
  C.CATEGORIE = TT_T_1542.CATEGORIEN_2 AND                                           
  C.ECHELON = TT_T_1542.ECHELONN_2   and
  E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              

-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE LE SALAIRE ACTUEL  ET LE NOUVEAU   # 3
-------------------------------------------------------------------------\R     
RANGE OF C IS  BCK_CLASSE_ECH_1997
REPLACE TT_T_1542 (SALAIRE_3=C.SALAIRE)
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIE_3 AND                                           
  C.ECHELON = TT_T_1542.ECHELON_3                                                   

RANGE OF C IS CLASSE_ECHEL 
REPLACE TT_T_1542 (SALAIREN_3=C.SALAIRE)            
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIEN_3 AND                                           
  C.ECHELON = TT_T_1542.ECHELONN_3                                                   
\g                                                                              
-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE L'UNITE ADM.                                          
-------------------------------------------------------------------------\R     
RANGE OF U IS UNITE_ADM                                                         
REPLACE TT_T_1542 (DESC_UNI_ADM = U.DESC_UNI_ADM)                               
WHERE U.NO_UNI_ADM = TT_T_1542.NO_UNI_ADM                                       
\G                                                                              
-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE LA DESC. DU STATUT ENSEIGNANT                         
-------------------------------------------------------------------------\R     
range of s is statut_ens                                                        
REPLACE TT_T_1542 (DESC_STA_ENS = S.DESC_STA_ENS)                               
WHERE TT_T_1541.CODE_STA_ENS  = S.CODE_STA_ENS                                  
AND TT_T_1542.NO_EMP = TT_T_1541.NO_EMP                                         
\G                                                                              
\q                                                                              
-------------------------------------------------------------------------       
MAJ DE EMPLOYE: CHANGEMENT DE CATEGORIE-ECHELON                                 
-------------------------------------------------------------------------\R     
$ rparams="(date_param=\""1998\"",date_param1=\""2000\"")"
$  ereport 'VNODE gar_1_5_4_1_spec1 "''rparams'"
$ rparams="(date_param=\""01/12/99\"")"
$  ereport 'VNODE gar_1_5_4_2_spec1 "''rparams'"                              
$  equel 'VNODE                                                                    
  destroy TT_T_1541,TT_T_1542 
\g\q                                                                            
