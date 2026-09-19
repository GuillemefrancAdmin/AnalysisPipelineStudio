$!*****************************************************************************
$!
$!  GAC_8_2_1A :  PROCEDURE POUR MIXER LA LISTE DES EQE  DES SUPERVISEURS
$!		  PAR MATRICULE ET PAR SIGLE
$!		  à partir :
$!			 .  de la table A_UN_EQE_SUP dont la session >= "922"
$!
$! MODIFICATIONS :
$! 2013-03-12 (ST)  Détachement du département N et 7 à partir de 20133
$! 2011-03-24 (ST) Ajouté le traitement du département "S"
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
$  esql 'VNODE
	SET LOCKMODE SESSION WHERE READLOCK=NOLOCK;
	drop table tt_t_8211a;
 \g
	create table tt_t_8211a  as
	  select  e.no_emp,e.sigle_cours,e.no_session,e.no_dept,pnt=0.0
	   from a_un_eqe_sup e;
 \g
	 update tt_t_8211a t
	  from a_un_pnt_sup a
	   set pnt = a.pnt
	   where  t.no_emp = a.no_emp  and a.no_dept = t.no_dept
 \g
	select * from tt_t_8211a
	  where pnt = 0.0;
 \g
	delete from tt_t_8211a
	  where pnt = 0.0;
 \g
 \quit
$!
$!*****************************
$!**** 22/05/96 (F.T.) transfert de cours a des dept. avec aucun cours donné
$!**	delete from tt_t_8211a
$!**	  where pnt = 0.0;
$!** \g
$!*****************************
$!
$!
$DELETE gar_8_2_1_1a.LIS;*
$DELETE gar_8_2_1_2a.LIS;*
$DELETE gar_8_2_1_ta*.LIS;*
$!
$ rparams="(SESS=''P1',DEPT=\""1\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""1\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_Ta1.LIS
$ rparams="(SESS=''P1',DEPT=\""2\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""2\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_Ta2.LIS
$ rparams="(SESS=''P1',DEPT=\""3\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""3\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_Ta3.LIS
$ rparams="(SESS=''P1',DEPT=\""4\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""4\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_Ta4.LIS
$ rparams="(SESS=''P1',DEPT=\""6\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""6\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_Ta6.LIS
$ rparams="(SESS=''P1',DEPT=\""7\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""7\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_Ta7.LIS
$ rparams="(SESS=''P1',DEPT=\""8\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""8\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_Ta8.LIS
$!2011-03-24 (ST) Début modif
$ rparams="(SESS=''P1',DEPT=\""S\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""S\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_TaS.LIS
$!2013-03-12 (ST) Début modif
$ rparams="(SESS=''P1',DEPT=\""N\"")"
$  ereport 'VNODE gar_8_2_1_1a "''rparams'"
$ rparams="(SESS=''P1',DEPT=\""N\"")"
$  ereport 'VNODE gar_8_2_1_2a "''rparams'"
$COPY gar_8_2_1_1a.LIS,gar_8_2_1_2a.LIS gar_8_2_1_TaN.LIS
$!
$COPY gar_8_2_1_Ta1.LIS,-
      gar_8_2_1_Ta2.LIS,-
	  gar_8_2_1_Ta3.LIS,-
	  gar_8_2_1_Ta4.LIS,-
	  gar_8_2_1_Ta6.LIS,-
	  gar_8_2_1_Ta7.LIS,-
	  gar_8_2_1_Ta8.LIS,-
	  gar_8_2_1_TaS.LIS,-
	  gar_8_2_1_TaN.LIS  gar_8_2_1a.LIS
$!2011-03-24 (ST) Fin modif
$!
$DELETE gar_8_2_1_1a.LIS;*
$DELETE gar_8_2_1_2a.LIS;*
$!
$!
$  esql 'VNODE
	drop table tt_t_8211a;
 \g
 \quit
$!
