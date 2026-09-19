$!*****************************************************************************
$!	
$!	Procédure sur demande  PROD_1541_SPEC1_20103.COM  pour calcul de rétro
$!	(2 tables 'EMPLOYE'  et 2 tables d'échelle de salaires)
$!	
$!				(non documenter pour l'usager)	
$!				(semblable à GAR_1_5_4_1)
$!	
$!	Tables utilisées :
$!			bck_employe_20100215   (avant les avancements d'échelon du 01/06/2010)
$!			EMPLOYE		  
$!		
$!			BCK_anc_clas_ech   (échelle-salaires 01-06-2009)
$!			anc_clas_ech		échelle de salaires 01-04-2010
$!			bck_classe_echel	(échelle-salaires 01-06-2010)
$!			CLASSE_ECHEL 		(échelle-salaires 01-06-2010 +.5%)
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
$!			(e.dat_fin_con = " " or e.dat_fin_con >  "01/04/2010")
$!
$!		- dates pour les rapports
$!			$  ereport __NODE__::__DATABASE__ gar_1_5_4_1a
$!				(date_param="2010",date_param1="2010")
$!			$ rparams="(date_param=\""01/06/2010\"")"
$  ereport __NODE__::__DATABASE__ gar_1_5_4_2 "''rparams'" 
$!
$!
$!	RAPPORTS:
$!		gar_1_5_4_1_spec1_2010 	fiches salariales
$!		gar_1_5_4_2_spec1_2010 	rapport global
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
/*-------------------------------------------------------------------------       
CREATION DE TT_T_1541: TABLE DES DERNIERS STATUTS ENSEIGNANTS                   
-------------------------------------------------------------------------*/    
destroy TT_T_1541                                                               
RANGE OF A IS A_UN_STA_ENS                                                      
RETRIEVE INTO TT_T_1541 UNIQUE (A.ALL) WHERE                                    
a.no_session <= "20103" and                                                       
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

/*-------------------------------------------------------------------------       
CREATION DE TT_T_1542: TABLE QUI SERA UTILISEE LORS DU "REPORT"                 
la table 'TT_T_1542' va servir pour le rapport                                                               
-------------------------------------------------------------------------*/     
destroy TT_T_1542                                                               
RANGE OF E IS EMPLOYE                                                           
RETRIEVE INTO TT_T_1542 (E.NO_EMP,                                              
E.NOM_EMP, E.PRENOM_EMP, E.NO_UNI_ADM,                                          
DESC_UNI_ADM = "                              ",                                
DESC_STA_ENS = "                               ",code_emp=" ",
SALAIRE_1= 0.0, SALAIRE_2= 0.0,  
ECHELON_1="  ",CATEGORIE_1=" ",                                                          
ECHELON_2=E.ECHELON,CATEGORIE_2=E.CATEGORIE,                                      
SALAIREn_1= 0.0, SALAIREN_2= 0.0,
ECHELONn_1="  ",CATEGORIEn_1=" ",                                                          
ECHELONN_2=E.ECHELON,CATEGORIEN_2=E.CATEGORIE,                                      
E.AN_PERM)                                                                      
WHERE E.NO_EMP = TT_T_1541.NO_EMP AND                                           
(                                                                               
  (                                                                             
	TT_T_1541.CODE_STA_ENS = "13" or TT_T_1541.CODE_STA_ENS = "14"                 
		and                                                                           
	(e.dat_fin_con = " " or e.dat_fin_con >  "01/04/2010")                            
  )                                                                             
        OR                                                                      
	TT_T_1541.CODE_STA_ENS = "01" or TT_T_1541.CODE_STA_ENS = "02"                 
)                                                                               
and (e.dat_depart = " "  or  e.dat_depart > "01/01/2011")
sort by e.nom_emp, e.prenom_emp                                                 
\G                                                                              

/*-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHER LES ANCIENS ÉCHELONS/CATÉGORIES 
		  DANS L'ANCIENNE TABLE D'EMPLOYÉS  (BCK_EMPLOYE)
-------------------------------------------------------------------------*/     
RANGE OF E IS  bck_employe_20100215 
REPLACE TT_T_1542 (
  ECHELON_1=E.ECHELON,CATEGORIE_1=E.CATEGORIE,                                      
  ECHELONN_1=E.ECHELON,CATEGORIEN_1=E.CATEGORIE )
  WHERE E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              

RANGE OF E IS  employe 
REPLACE TT_T_1542 (
  ECHELON_2=E.ECHELON,CATEGORIE_2=E.CATEGORIE,                                      
  ECHELONN_2=E.ECHELON,CATEGORIEN_2=E.CATEGORIE )
  WHERE E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              
/*-------------------------------------------------------------------------       
RANGE OF E IS EMPLOYE                                                           
REPLACE TT_T_1542 (
  ECHELON_2="  " , CATEGORIE_2=" ",
  ECHELONN_2="  ", CATEGORIEN_2= " ")
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_depart != " "  and  e.dat_depart < "01/04/2010")                                                                             
-------------------------------------------------------------------------*/     
/*-------------------------------------------------------------------------       
RANGE OF E IS EMPLOYE                                                           
REPLACE TT_T_1542 (
  ECHELON_2="  " , CATEGORIE_2=" ",
  ECHELONN_2="  ", CATEGORIEN_2= " ")
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_stat_reg != " "  and  e.dat_stat_reg = "01/12/99")                                                                             
-------------------------------------------------------------------------*/     
/*-------------------------------------------------------------------------       
RANGE OF E IS EMPLOYE                                                           
REPLACE TT_T_1542 (
  ECHELON_3="  " , CATEGORIE_3=" ",
  ECHELONN_3="  ", CATEGORIEN_3= " " )
  WHERE E.NO_EMP = TT_T_1542.NO_EMP  
	and (e.dat_depart != " "  and  e.dat_depart < "01/12/99")                                                                             
-------------------------------------------------------------------------*/     

/*-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE LE SALAIRE ACTUEL  ET LE NOUVEAU   # 1
-------------------------------------------------------------------------*/     
RANGE OF E IS EMPLOYE                                                           
RANGE OF C IS  BCK_anc_clas_ech
REPLACE TT_T_1542 (SALAIRE_1=C.SALAIRE)
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIE_1 AND                                           
  C.ECHELON = TT_T_1542.ECHELON_1    and 
  E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              
RANGE OF C IS  anc_clas_ech
REPLACE TT_T_1542 (SALAIREN_1=C.SALAIRE)
  where                                                                             
  C.CATEGORIE = TT_T_1542.CATEGORIEN_1 AND                                           
  C.ECHELON = TT_T_1542.ECHELONN_1   and
  E.NO_EMP = TT_T_1542.NO_EMP 
\g                                                                              


/*-------------------------------------------------------------------------       
MAJ DE TT_T_1542: CHERCHE LE SALAIRE ACTUEL  ET LE NOUVEAU   # 2
-------------------------------------------------------------------------*/     
RANGE OF C IS  bck_classe_echel
REPLACE TT_T_1542 (SALAIRE_2=C.SALAIRE)
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIE_2 AND                                           
  C.ECHELON = TT_T_1542.ECHELON_2                                                   

RANGE OF C IS CLASSE_ECHEL 
REPLACE TT_T_1542 (SALAIREN_2=C.SALAIRE)            
  where                                                                           
  C.CATEGORIE = TT_T_1542.CATEGORIEN_2 AND                                           
  C.ECHELON = TT_T_1542.ECHELONN_2                                                   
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
\q                                                                              
/*-------------------------------------------------------------------------       
MAJ DE EMPLOYE: CHANGEMENT DE CATEGORIE-ECHELON                                 
-------------------------------------------------------------------------*/    
$ rparams="(date_param=\""2010\"",date_param1=\""2010\"")"
$  ereport 'VNODE gar_1_5_4_1_spec1_2010 "''rparams'"
$ rparams="(date_param=\""01/06/2010\"")"
$  ereport 'VNODE gar_1_5_4_2_spec1_2010 "''rparams'"                              
$  equel 'VNODE                                                                    
  destroy TT_T_1541,TT_T_1542 
\g\q                                                                            
$!
$ ENVOYEUR := "sigare@uqac.ca"
$ receveur := "sigare@uqac.ca"
$ SHELL sans-accent gar_1_5_4_1_spec1_2010.lis
$ nojob = F$UNIQUE()
$ P1 := "gar_1_5_4_1_spec1_2010"
$ P6 := "gar_1_5_4_1_spec1_2010"
$ COPY gar_1_5_4_1_spec1_2010.lis 'nojob.mac
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60p -o 'P6.pdf -s -i -b 'nojob.mac
$!
$!====fiches
$ RENAME /NEW_VERSION gar_1_5_4_1_spec1_2010.lis  GAR_1_5_4_1.lis
$@[ln.__ENV__.sources]bon_commande ""gar_1_5_4_1"" ""gar_1_5_4_1"" ""1"" ""1"" ""M"" "" "sigare@uqac.ca"
$!
$ SHELL sans-accent gar_1_5_4_2_spec1_2010.lis
$ nojob = F$UNIQUE()
$ P1 := "gar_1_5_4_2_spec1_2010"
$ P6 := "gar_1_5_4_2_spec1_2010"
$ COPY gar_1_5_4_2_spec1_2010.lis 'nojob.mac
$set noon
$delete 'p6.pdf;*
$set on
$ SHELL filemanager -c -t mac2pdf60 -o 'P6.pdf -s -i -b 'nojob.mac
$!
