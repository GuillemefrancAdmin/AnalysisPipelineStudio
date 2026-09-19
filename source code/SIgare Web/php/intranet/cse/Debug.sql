/*
DROP tt_t_ml_session_t_amb;
DROP tt_t_ml_session_t_bil;
DROP tt_t_ml_session_t_adm;
DROP tt_t_ml_session_t_abx;
DROP tt_t_ml_session_t_aby;
DROP tt_t_ml_session_t_stage;
DROP tt_t_ml_session_t_stage1;
*/

/* Vider la table cse_contact */
UPDATE cse_contact
   SET cdperm = '',
       statut_ident_n = '',
       code_prog_meq_n = '',
       type_formation_n = '',
       code_activite_n = '',
       ind_frais_scol_n = '',
       nb_unit_crs_n = '',
       statut_etud_n = '',
       date_effet_n = '',
       nb_unit_maint_ab_n = '',
       motif_recon_n = '',
       code_entente_fin = '',
       solde_age = 0,
       solde_ant = 0,
       solde_sess = 0,
       flag_double = 0,
       code_prog = '',
       no_version_prog = 1,
       nom_etud = '',
       prenom_etud = '',
       mont_depan_etud = 0,
       code_entente_fin = '',
       code_raison_contact = '';
       
/* Vérifie les Ambigous Replace */
SELECT DISTINCT t1.cdperm_meq
  FROM cse_contact t1, cse_contact t2
 WHERE     t1.cdperm_meq = t2.cdperm_meq
       AND t1.no_session = t2.no_session
       AND t1.tid != t2.tid;
       
/* On supprimer les ambigous replace */
CREATE TABLE tt_t_t_ml_session_t_amb
AS
   SELECT e.cdperm,
          t.cdperm_meq,
          t.no_session,
          ttid = t.tid
     FROM etudiant e, cse_contact t
    WHERE t.cdperm_meq = e.cdperm_meq;
    
/* On supprimer les ambigous replace */
UPDATE tt_t_t_ml_session_t_amb t2
  FROM tt_t_t_ml_session_t_amb t1 
   SET cdperm = ''
 WHERE     t2.cdperm_meq = t1.cdperm_meq
       AND t1.no_session = t2.no_session
       AND t2.ttid > t1.ttid;
       
/* On supprimer les ambigous replace */
DELETE FROM tt_t_t_ml_session_t_amb
 WHERE cdperm = '';
 
/* On supprimer les ambigous replace */
UPDATE cse_contact t
  FROM etudiant e, tt_t_t_ml_session_t_amb ta 
   SET cdperm = e.cdperm,
       nom_etud = e.nom_etud,
       prenom_etud = e.prenom_etud,
       mont_depan_etud = e.mont_depan_etud,
       solde_age =
          e.solde_age_1 + e.solde_age_2 + e.solde_age_3 + e.solde_age_4,
       solde_ant =
          e.solde_age_1 + e.solde_age_2 + e.solde_age_3 + e.solde_age_4,
       solde_sess =
          e.solde_age_1 + e.solde_age_2 + e.solde_age_3 + e.solde_age_4
 WHERE     t.cdperm_meq = e.cdperm_meq
       AND t.cdperm_meq = ta.cdperm_meq
       AND t.tid = ta.ttid;
       
/* Rechercher infos de bilan_sess_prog */
CREATE TABLE tt_t_t_ml_session_t_bil
AS
   SELECT DISTINCT t.cdperm,
                   b.no_session,
                   b.code_prog,
                   nb_cred_act_gl,
                   nb_cred_act_prg,
                   code_reg,
                   regime_global,
                   nb_cred_abx = money(0),
                   nb_cred_aby = money(0),
                   ind_doub = 0,
                   ind_princ_secon = ' ',
                   sess_adm = ' ',
                   cycle_prog = ' ',
                   typ_dip = ' ',
                   type_mait = ' ',
                   no_version_prog = 1
     FROM cse_contact t, bilan_sess_prog b
    WHERE t.cdperm = b.cdperm AND t.no_session = b.no_session;
    
/* Éliminer les doubles bilans */
/* Identifier les doubles bilans même session */
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_bil t2 
   SET ind_doub = 1
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.tid != t2.tid;
       
/* Privilégier les régimes les moins élevés ind_doub = 3 */
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_bil t2 
   SET ind_doub = 3
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.code_reg > t2.code_reg
       AND t1.ind_doub = 1
       AND t2.ind_doub = 1;
   
       
/* Chercher les infos de est_admis des étudiants qui ont des doubles (pour permettre d'éliminer les doubles bilans) */
/* Session d'admission la plus récente pour les programmes du trimestre */
CREATE TABLE tt_t_t_ml_session_t_adm
AS
   SELECT DISTINCT a.cdperm,
                   a.code_prog,
                   a.no_version_prog,
                   t.no_session,
                   a.code_lieu,
                   sess_adm = a.no_session,
                   a.ind_etat_prog,
                   a.ind_princ_secon
     FROM est_admis a, tt_t_t_ml_session_t_bil t
    WHERE     t.ind_doub = 1
          AND t.cdperm = a.cdperm
          AND t.no_session >= a.no_session
          AND t.code_prog = a.code_prog
   GROUP BY a.cdperm,
            a.code_prog,
            a.no_version_prog,
            t.no_session,
            a.code_lieu,
            a.no_session,
            a.ind_etat_prog,
            a.ind_princ_secon;
            
            
DELETE FROM tt_t_t_ml_session_t_adm
 WHERE tid IN
          (SELECT t1.tid
             FROM tt_t_t_ml_session_t_adm t1, tt_t_t_ml_session_t_adm t2
            WHERE     t1.cdperm = t2.cdperm
                  AND t1.no_session = t2.no_session
                  AND t1.code_prog = t2.code_prog
                  AND t1.sess_adm < t2.sess_adm);

DELETE FROM tt_t_t_ml_session_t_adm
 WHERE tid IN
          (SELECT t1.tid
             FROM tt_t_t_ml_session_t_adm t1, tt_t_t_ml_session_t_adm t2
            WHERE     t1.cdperm = t2.cdperm
                  AND t1.no_session = t2.no_session
                  AND t1.code_prog = t2.code_prog
                  AND t1.ind_etat_prog < t2.ind_etat_prog);
                  
DELETE FROM tt_t_t_ml_session_t_adm
 WHERE tid IN
          (SELECT t1.tid
             FROM tt_t_t_ml_session_t_adm t1, tt_t_t_ml_session_t_adm t2
            WHERE     t1.cdperm = t2.cdperm
                  AND t1.no_session = t2.no_session
                  AND t1.code_prog = t2.code_prog
                  AND t1.code_lieu < t2.code_lieu);
                        
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_adm ta 
   SET ind_princ_secon = ta.ind_princ_secon,
       sess_adm = ta.sess_adm,
       no_version_prog = ta.no_version_prog
 WHERE     t1.cdperm = ta.cdperm
       AND t1.no_session = ta.no_session
       AND t1.ind_doub = 1
       AND t1.code_prog = ta.code_prog;
       
   
/* On remplit les informations des programmes */
UPDATE tt_t_t_ml_session_t_bil t
FROM programme p 
   SET cycle_prog = p.cycle_prog,
       typ_dip = p.typ_dip,
       type_mait = p.type_mait
 WHERE t.code_prog = p.code_prog AND t.no_version_prog = p.no_version_prog;
 
/* Privilégier les cycles de prog. les plus élevés ind_doub = 4 */
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_bil t2 
   SET ind_doub = 4
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.cycle_prog < t2.cycle_prog
       AND t1.ind_doub = 1
       AND t2.ind_doub = 1;
       
/* Privilégier le nb. crédits le plus élevés ind_doub = 5 */
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_bil t2 
   SET ind_doub = 5
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.ind_doub = 1
       AND t2.ind_doub = 1
       AND t1.nb_cred_act_prg < t2.nb_cred_act_prg;
       
/* Privilégier le trim. d'adm. le plus élevé (le plus récent) ind_doub = 6 */ 
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_bil t2 
   SET ind_doub = 6
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.sess_adm < t2.sess_adm
       AND t1.ind_doub = 1
       AND t2.ind_doub = 1;
       
/* Privilégier les progr. principaux ind_doub = 7 */
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_bil t2 
   SET ind_doub = 7
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.code_prog != t2.code_prog
       AND t1.ind_princ_secon = 'S'
       AND t2.ind_princ_secon = 'P'
       AND t1.ind_doub = 1
       AND t2.ind_doub = 1;
   
/* Si il reste des doublons, choisir au hasard */    
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_bil t2 
   SET ind_doub = 8
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.ind_doub = 1
       AND t2.ind_doub = 1
       AND t1.tid < t2.tid;
       
/* Identifier le bon double dont l'autre est de cycle diff. ind_doub = 2 */
UPDATE tt_t_t_ml_session_t_bil t1
FROM tt_t_t_ml_session_t_bil t2 
   SET ind_doub = 2
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.cycle_prog != t2.cycle_prog
       AND t1.ind_doub = 1
       AND t2.ind_doub >= 3;
       
/* On supprime les doublons plus grand que 2 */
DELETE FROM tt_t_t_ml_session_t_bil
 WHERE ind_doub > 2;
 
/* Prog. uqac pris dans bilan_sess_prog */
/* On garde l'information à propos des doubles pour le mentionner sur le web */
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET flag_double = b.ind_doub,
       code_prog = b.code_prog,
       no_version_prog = b.no_version_prog
 WHERE t.cdperm = b.cdperm AND t.no_session = b.no_session;
 

/* Modification du statut_etudiant a NINS pour Regime Global >= 4 ou 0 */
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET statut_etud_n = 'NINS'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.regime_global >= '4'
       AND t.statut_etud_n = '';
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET statut_etud_n = 'NINS'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.regime_global = '0'
       AND t.statut_etud_n = '';
       
/* On force statut ITPL (Temps plein) pour regime global = 1 ou 3 */
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET statut_etud_n = 'ITPL'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.regime_global IN ('1', '3')
       AND t.statut_etud_n = '';
      
/* On force statut ITPA (Temps partiel) pour regime global = 2 */ 
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET statut_etud_n = 'ITPA'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.regime_global = '2'
       AND t.statut_etud_n = '';
       
/* Pour ceux qui ont un ind_doub = 2 
/* On force statut ITPL (Temps plein) pour regime global = 1 ou 3 */
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET statut_etud_n = 'ITPL'
 WHERE     t.cdperm = b.cdperm
 		AND ind_doub = '2'
       AND t.no_session = b.no_session
       AND b.code_reg IN ('1', '3');
      
/* On force statut ITPA (Temps partiel) pour regime global = 2 */ 
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET statut_etud_n = 'ITPA'
 WHERE     t.cdperm = b.cdperm
 		AND ind_doub = '2'
       	AND t.no_session = b.no_session
       	AND b.code_reg = '2';

CREATE TABLE tt_t_t_ml_session_t_abx
AS
   SELECT cdperm, no_session, sum(sum_nb_cred_abx) AS nb_cred_abx
   FROM (
   SELECT t.cdperm, t.no_session,  sum(c.nb_credits) AS sum_nb_cred_abx
     FROM cse_contact t, est_inscrit e, cours c
    WHERE     t.cdperm = e.cdperm
          AND trim(t.statut_etud_n) != ''
          AND t.no_session = e.no_session
          AND e.resultat_crs = 'X'
          AND e.sta_ins IN ('N', 'A')
          AND e.sigle_cours = c.sigle_cours
   GROUP BY t.cdperm, t.no_session

   UNION

   SELECT t.cdperm, t.no_session,  sum(c.nb_credits) AS sum_nb_cred_abx
     FROM cse_contact t, bordereaux_transf e, cours_universel c
    WHERE     t.cdperm = e.cdperm
          AND trim(t.statut_etud_n) != ''
          AND t.no_session = e.no_session
          AND e.resultat = 'X'
          AND e.sta_ins IN ('N', 'A')
          AND e.sigle_cours = c.sigle_cours
          AND e.code_instit = c.code_instit
          GROUP BY t.cdperm, t.no_session) AS test
   GROUP BY cdperm, no_session;
   
UPDATE tt_t_t_ml_session_t_bil t
FROM tt_t_t_ml_session_t_abx abx 
   SET nb_cred_abx = abx.nb_cred_abx
 WHERE t.cdperm = abx.cdperm AND t.no_session = abx.no_session;
 
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET statut_etud_n = 'ABAN'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.nb_cred_abx > 0;
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET nb_unit_crs_n = varchar(int2(b.nb_cred_act_gl * 100))
 WHERE t.cdperm = b.cdperm AND t.no_session = b.no_session;
 
CREATE TABLE tt_t_t_ml_session_t_aby
AS
   SELECT t.cdperm,
          t.no_session,
          nb_cred_aby = sum(c.nb_credits),
          date_maj = max(e.date_maj)
     FROM cse_contact t, est_inscrit e, cours c
    WHERE     t.cdperm = e.cdperm
          AND trim(t.statut_etud_n) != ''
          AND t.no_session = e.no_session
          AND e.resultat_crs = 'Y'
          AND e.sta_ins IN ('N', 'A')
          AND e.sigle_cours = c.sigle_cours
   GROUP BY t.cdperm, t.no_session
   UNION
   SELECT t.cdperm,
          t.no_session,
          nb_cred_aby = sum(c.nb_credits),
          date_maj = max(e.date_maj)
     FROM cse_contact t, bordereaux_transf e, cours_universel c
    WHERE     t.cdperm = e.cdperm
          AND trim(t.statut_etud_n) != ''
          AND t.no_session = e.no_session
          AND e.resultat = 'Y'
          AND e.sta_ins IN ('N', 'A')
          AND e.sigle_cours = c.sigle_cours
          AND e.code_instit = c.code_instit
   GROUP BY t.cdperm, t.no_session;
   
UPDATE tt_t_t_ml_session_t_bil t
FROM tt_t_t_ml_session_t_aby aby 
   SET nb_cred_aby = aby.nb_cred_aby
 WHERE t.cdperm = aby.cdperm AND t.no_session = aby.no_session;
 
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET statut_etud_n = 'ABRB'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.nb_cred_aby > 0;
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_aby aby 
   SET date_effet_n =
          concat(
             varchar(date_part('year', aby.date_maj)),
             concat(varchar(date_part('month', aby.date_maj)),
                    varchar(date_part('day', aby.date_maj))))
 WHERE     t.cdperm = aby.cdperm
       AND t.no_session = aby.no_session
       AND aby.nb_cred_aby > 0
       AND length(varchar(date_part('month', aby.date_maj))) = 2
       AND length(varchar(date_part('day', aby.date_maj))) = 2;
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_aby aby 
   SET date_effet_n =
          concat(
             varchar(date_part('year', aby.date_maj)),
             concat(varchar(date_part('month', aby.date_maj)),
                    varchar(date_part('day', aby.date_maj))))
 WHERE     t.cdperm = aby.cdperm
       AND t.no_session = aby.no_session
       AND aby.nb_cred_aby > 0
       AND length(varchar(date_part('month', aby.date_maj))) = 2
       AND length(varchar(date_part('day', aby.date_maj))) = 2;
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_aby aby 
   SET date_effet_n =
          concat(
             varchar(date_part('year', aby.date_maj)),
             concat(
                '0',
                concat(varchar(date_part('month', aby.date_maj)),
                       varchar(date_part('day', aby.date_maj)))))
 WHERE     t.cdperm = aby.cdperm
       AND t.no_session = aby.no_session
       AND aby.nb_cred_aby > 0
       AND length(varchar(date_part('month', aby.date_maj))) = 1
       AND length(varchar(date_part('day', aby.date_maj))) = 2;
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_aby aby 
   SET date_effet_n =
          concat(
             varchar(date_part('year', aby.date_maj)),
             concat(
                '0',
                concat(varchar(date_part('month', aby.date_maj)),
                       concat('0', varchar(date_part('day', aby.date_maj))))))
 WHERE     t.cdperm = aby.cdperm
       AND t.no_session = aby.no_session
       AND aby.nb_cred_aby > 0
       AND length(varchar(date_part('month', aby.date_maj))) = 1
       AND length(varchar(date_part('day', aby.date_maj))) = 1;
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_aby aby 
   SET date_effet_n =
          concat(
             varchar(date_part('year', aby.date_maj)),
             concat(varchar(date_part('month', aby.date_maj)),
                    concat('0', varchar(date_part('day', aby.date_maj)))))
 WHERE     t.cdperm = aby.cdperm
       AND t.no_session = aby.no_session
       AND aby.nb_cred_aby > 0
       AND length(varchar(date_part('month', aby.date_maj))) = 2
       AND length(varchar(date_part('day', aby.date_maj))) = 1;
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET nb_unit_crs_n = varchar(int2((b.nb_cred_act_gl - b.nb_cred_aby) * 100))
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND statut_etud_n = 'ABRB';
       
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_bil b 
   SET nb_unit_maint_ab_n =
          varchar(
             int2((b.nb_cred_act_gl - b.nb_cred_abx - b.nb_cred_aby) * 100))
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND statut_etud_n IN ('ABAN', 'ABRB');
       
UPDATE cse_contact
   SET nb_unit_crs_n = '00000'
 WHERE nb_unit_crs_n = '';
 
UPDATE cse_contact
   SET nb_unit_crs_n = concat('0000', nb_unit_crs_n)
 WHERE length(nb_unit_crs_n) = 1;

UPDATE cse_contact
   SET nb_unit_crs_n = concat('000', nb_unit_crs_n)
 WHERE length(nb_unit_crs_n) = 2;

UPDATE cse_contact
   SET nb_unit_crs_n = concat('00', nb_unit_crs_n)
 WHERE length(nb_unit_crs_n) = 3;

UPDATE cse_contact
   SET nb_unit_crs_n = concat('0', nb_unit_crs_n)
 WHERE length(nb_unit_crs_n) = 4;
 
UPDATE cse_contact
   SET nb_unit_maint_ab_n = '00000'
 WHERE nb_unit_maint_ab_n = '';

UPDATE cse_contact
   SET nb_unit_maint_ab_n = concat('0000', nb_unit_maint_ab_n)
 WHERE length(nb_unit_maint_ab_n) = 1 AND statut_etud_n IN ('ABAN', 'ABRB');

UPDATE cse_contact
   SET nb_unit_maint_ab_n = concat('000', nb_unit_maint_ab_n)
 WHERE length(nb_unit_maint_ab_n) = 2 AND statut_etud_n IN ('ABAN', 'ABRB');

UPDATE cse_contact
   SET nb_unit_maint_ab_n = concat('00', nb_unit_maint_ab_n)
 WHERE length(nb_unit_maint_ab_n) = 3 AND statut_etud_n IN ('ABAN', 'ABRB');

UPDATE cse_contact
   SET nb_unit_maint_ab_n = concat('0', nb_unit_maint_ab_n)
 WHERE length(nb_unit_maint_ab_n) = 4 AND statut_etud_n IN ('ABAN', 'ABRB');
 
drop tt_t_t_ml_session_t_adm;

CREATE TABLE tt_t_t_ml_session_t_adm
AS
   SELECT DISTINCT a.cdperm,
                   a.code_prog,
                   a.no_version_prog,
                   t.no_session,
                   a.ind_etat_prog,
                   a.ind_princ_secon,
                   a.code_reg,
                   sess_adm = max(a.no_session),
                   ind_doub = 0
     FROM est_admis a, cse_contact t
    WHERE     t.statut_etud_n = ''
          AND t.code_prog = ''
          AND t.cdperm = a.cdperm
          AND t.no_session >= a.no_session
   GROUP BY a.cdperm,
            a.code_prog,
            a.no_version_prog,
            t.no_session,
            ind_etat_prog,
            ind_princ_secon,
            code_reg;
            
UPDATE tt_t_t_ml_session_t_adm t1
FROM tt_t_t_ml_session_t_adm t2 
   SET ind_doub = 2
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.tid != t2.tid;

UPDATE tt_t_t_ml_session_t_adm t1
FROM tt_t_t_ml_session_t_adm t2 
   SET ind_doub = 4
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.code_prog != t2.code_prog
       AND t1.code_reg > t2.code_reg
       AND t1.ind_doub = 2
       AND t2.ind_doub = 2;

UPDATE tt_t_t_ml_session_t_adm t1
FROM tt_t_t_ml_session_t_adm t2 
   SET ind_doub = 5
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.ind_etat_prog = 'R'
       AND t2.ind_etat_prog != 'R'
       AND t1.ind_doub = 2
       AND t2.ind_doub = 2;

UPDATE tt_t_t_ml_session_t_adm t1
FROM tt_t_t_ml_session_t_adm t2 
   SET ind_doub = 5
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.ind_etat_prog = 'A'
       AND t2.ind_etat_prog != 'A'
       AND t1.ind_doub = 2
       AND t2.ind_doub = 2;

UPDATE tt_t_t_ml_session_t_adm t1
FROM tt_t_t_ml_session_t_adm t2 
   SET ind_doub = 6
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.ind_etat_prog != 'I'
       AND t2.ind_etat_prog = 'I'
       AND t1.ind_doub = 2
       AND t2.ind_doub = 2;

UPDATE tt_t_t_ml_session_t_adm t1
FROM tt_t_t_ml_session_t_adm t2 
   SET ind_doub = 7
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.sess_adm < t2.sess_adm
       AND t1.ind_doub = 2
       AND t2.ind_doub = 2;

UPDATE tt_t_t_ml_session_t_adm t1
FROM tt_t_t_ml_session_t_adm t2 
   SET ind_doub = 8
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.code_prog != t2.code_prog
       AND t1.ind_princ_secon = 'S'
       AND t2.ind_princ_secon = 'P'
       AND t1.ind_doub = 2
       AND t2.ind_doub = 2;

UPDATE tt_t_t_ml_session_t_adm t1
FROM tt_t_t_ml_session_t_adm t2 
   SET ind_doub = 9
 WHERE     t1.cdperm = t2.cdperm
       AND t1.no_session = t2.no_session
       AND t1.tid > t2.tid
       AND t1.ind_doub = 2
       AND t2.ind_doub = 2;

DELETE FROM tt_t_t_ml_session_t_adm
 WHERE ind_doub > 2;
 
UPDATE cse_contact t
FROM tt_t_t_ml_session_t_adm a 
   SET statut_etud_n = 'NINS',
       code_prog = a.code_prog,
       no_version_prog = a.no_version_prog,
       flag_double = a.ind_doub
 WHERE     t.cdperm = a.cdperm
       AND t.no_session = a.no_session
       AND a.ind_etat_prog IN ('I', 'B', 'A', 'F');

UPDATE cse_contact t
FROM tt_t_t_ml_session_t_adm a 
   SET statut_etud_n = 'ADMI',
       code_prog = a.code_prog,
       no_version_prog = a.no_version_prog,
       flag_double = a.ind_doub
 WHERE     t.cdperm = a.cdperm
       AND t.no_session = a.no_session
       AND a.ind_etat_prog IN ('O', 'M');

UPDATE cse_contact t
FROM tt_t_t_ml_session_t_adm a 
   SET statut_etud_n = 'EADM',
       code_prog = a.code_prog,
       no_version_prog = a.no_version_prog,
       flag_double = a.ind_doub
 WHERE     t.cdperm = a.cdperm
       AND t.no_session = a.no_session
       AND a.ind_etat_prog = 'N';

UPDATE cse_contact t
FROM tt_t_ml_session_t_adm a 
   SET statut_etud_n = 'NADM',
       code_prog = a.code_prog,
       no_version_prog = a.no_version_prog,
       flag_double = a.ind_doub
 WHERE     t.cdperm = a.cdperm
       AND t.no_session = a.no_session
       AND a.ind_etat_prog = 'R';

UPDATE cse_contact
   SET statut_etud_n = 'NADM'
 WHERE statut_etud_n = '' AND cdperm != '';

INSERT INTO tt_t_ml_session_t_bil
   SELECT DISTINCT a.cdperm,
                   a.no_session,
                   a.code_prog,
                   nb_cred_act_gl = 0,
                   nb_cred_act_prg = 0,
                   a.code_reg,
                   regime_global = a.code_reg,
                   nb_cred_abx = 0,
                   nb_cred_aby = 0,
                   a.ind_doub,
                   a.ind_princ_secon,
                   a.sess_adm,
                   cycle_prog = ' ',
                   typ_dip = ' ',
                   type_mait = ' ',
                   a.no_version_prog
     FROM tt_t_ml_session_t_adm a;

UPDATE tt_t_ml_session_t_bil t
FROM programme p 
   SET cycle_prog = p.cycle_prog, type_mait = p.type_mait
 WHERE t.code_prog = p.code_prog AND t.no_version_prog = p.no_version_prog;
 
UPDATE cse_contact t
FROM tt_t_ml_session_t_bil b 
   SET code_activite_n = 'ET',
       type_formation_n = 'BA',
       ind_frais_scol_n = 'V'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.cycle_prog = '1'
       AND code_activite_n = '';

UPDATE cse_contact t
FROM tt_t_ml_session_t_bil b 
   SET code_activite_n = 'ET',
       type_formation_n = 'MS',
       ind_frais_scol_n = 'V'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.cycle_prog >= '2'
       AND b.type_mait != 'B'
       AND code_activite_n = '';

UPDATE cse_contact t
FROM tt_t_ml_session_t_bil b 
   SET code_activite_n = 'ET',
       type_formation_n = 'MR',
       ind_frais_scol_n = 'F'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.cycle_prog = '2'
       AND b.regime_global != '3'
       AND b.type_mait = 'B'
       AND code_activite_n = '';

UPDATE cse_contact t
FROM tt_t_ml_session_t_bil b 
   SET code_activite_n = 'RE',
       type_formation_n = 'MR',
       ind_frais_scol_n = 'F'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.cycle_prog = '2'
       AND b.regime_global = '3'
       AND b.type_mait = 'B'
       AND code_activite_n = '';

UPDATE cse_contact t
FROM tt_t_ml_session_t_bil b 
   SET code_activite_n = 'ET',
       type_formation_n = 'DO',
       ind_frais_scol_n = 'F'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.cycle_prog = '3'
       AND b.regime_global != '3'
       AND b.type_mait = 'B'
       AND code_activite_n = '';

UPDATE cse_contact t
FROM tt_t_ml_session_t_bil b 
   SET code_activite_n = 'RE',
       type_formation_n = 'DO',
       ind_frais_scol_n = 'F'
 WHERE     t.cdperm = b.cdperm
       AND t.no_session = b.no_session
       AND b.cycle_prog = '3'
       AND b.regime_global = '3'
       AND b.type_mait = 'B'
       AND code_activite_n = '';

UPDATE cse_contact
   SET statut_etud_n = 'ITPL'
 WHERE     right(no_session, 1) = '1'
       AND code_prog = '3809'
       AND statut_etud_n = 'ITPA';

UPDATE cse_contact
   SET code_activite_n = 'ST'
 WHERE right(no_session, 1) = '1' AND code_prog = '3809';

CREATE TABLE tt_t_ml_session_t_stage
AS
   SELECT e.cdperm, e.no_session
     FROM est_inscrit e, cours c, cse_contact t
    WHERE     e.cdperm = t.cdperm
          AND e.code_prog IN ('3598', '7944', '7338', '7943', '7947', '7480')
          AND e.no_session = t.no_session
          AND e.sigle_cours = c.sigle_cours
          AND e.sta_ins IN ('N', 'A')
          AND e.resultat_crs NOT IN ('X', 'Y')
          AND c.code_typ_crs IN ('S', 'W')
   UNION
   SELECT e.cdperm, e.no_session
     FROM bordereaux_transf e, cours_universel c, cse_contact t
    WHERE     e.cdperm = t.cdperm
          AND e.code_prog IN ('3598', '7944', '7338', '7943', '7947', '7480')
          AND e.no_session = t.no_session
          AND e.sigle_cours = c.sigle_cours
          AND e.code_instit = c.code_instit
          AND e.sta_ins IN ('N', 'A')
          AND e.resultat NOT IN ('X', 'Y')
          AND c.code_typ_crs IN ('S', 'W');

UPDATE cse_contact t
FROM tt_t_ml_session_t_stage s 
   SET statut_etud_n = 'ITPL'
 WHERE t.cdperm = s.cdperm AND t.no_session = s.no_session;
 
CREATE TABLE tt_t_ml_session_t_stage1
AS
   SELECT t.cdperm, t.no_session
     FROM cse_contact t
    WHERE EXISTS
             (SELECT *
                FROM EST_INSCRIT I
               WHERE     I.CDPERM = T.CDPERM
                     AND I.NO_SESSION = T.NO_SESSION
                     AND I.STA_INS IN ('N', 'A')
                     AND I.RESULTAT_CRS NOT IN ('X', 'Y')
                     AND I.SIGLE_COURS IN (SELECT SIGLE_COURS
                                             FROM COURS
                                            WHERE CODE_TYP_CRS IN ('S', 'W')));


INSERT INTO tt_t_ml_session_t_stage1
   SELECT t.cdperm, t.no_session
     FROM cse_contact t
    WHERE EXISTS
             (SELECT *
                FROM BORDEREAUX_TRANSF I
               WHERE     I.CDPERM = T.CDPERM
                     AND I.NO_SESSION = T.NO_SESSION
                     AND I.STA_INS IN ('N', 'A')
                     AND I.RESULTAT NOT IN ('X', 'Y')
                     AND EXISTS
                            (SELECT *
                               FROM COURS_UNIVERSEL U
                              WHERE     U.SIGLE_COURS = I.SIGLE_COURS
                                    AND U.CODE_INSTIT = I.CODE_INSTIT
                                    AND U.CODE_TYP_CRS IN ('S', 'W')));

DELETE FROM tt_t_ml_session_t_stage1 t 
  WHERE EXISTS 
            (SELECT * 
                FROM EST_INSCRIT I 
              WHERE     I.CDPERM = T.CDPERM 
                    AND I.NO_SESSION = T.NO_SESSION 
                    AND I.STA_INS IN ('N','A') 
                    AND I.RESULTAT_CRS NOT IN ('X','Y') 
                    AND I.SIGLE_COURS NOT IN 
                          (SELECT SIGLE_COURS 
                              FROM COURS 
                            WHERE CODE_TYP_CRS IN ('S', 'W') ) );
                            
DELETE FROM tt_t_ml_session_t_stage1 t 
  WHERE EXISTS 
              (SELECT * 
                  FROM BORDEREAUX_TRANSF I 
                WHERE I.CDPERM = T.CDPERM 
                      AND I.NO_SESSION = T.NO_SESSION 
                      AND I.STA_INS IN ('N','A') 
                      AND I.RESULTAT NOT IN ('X','Y') 
                      AND NOT EXISTS 
                              (SELECT * 
                                  FROM COURS_UNIVERSEL U 
                                WHERE U.SIGLE_COURS = I.SIGLE_COURS 
                                      AND U.CODE_INSTIT = I.CODE_INSTIT 
                                      AND U.CODE_TYP_CRS IN ('S','W')));

UPDATE cse_contact t
FROM tt_t_ml_session_t_stage1 s 
   SET code_activite_n = 'ST'
 WHERE t.cdperm = s.cdperm AND t.no_session = s.no_session;
 
UPDATE cse_contact t
FROM cse_contact_tcomplet c 
   SET statut_etud_n = 'ITPL', code_raison_contact = c.code_raison_contact
 WHERE     t.cdperm = c.cdperm
       AND t.no_session = c.no_session
       AND statut_etud_n != 'ITPL';
       
UPDATE cse_contact t
FROM prog_uqac_sae_cse p 
   SET code_prog_meq_n = p.code_prog_meq
 WHERE t.code_prog = p.code_prog AND code_prog_meq_n = ''
        and p.trimestre = (SELECT MAX(p1.trimestre) FROM prog_uqac_sae_cse p1 WHERE p1.trimestre <= t.no_session and p.code_prog = t.code_prog);
 
UPDATE cse_contact
   SET code_prog_meq_n = '?????'
 WHERE code_prog_meq_n = '';

UPDATE cse_contact
   SET code_prog_meq_n = code_prog_meq,
       code_activite_n = code_activite,
       type_formation_n = type_formation,
       ind_frais_scol_n = ind_frais_scol
 WHERE statut_etud_n NOT IN ('ITPL', 'ABAN', 'ABRB');
 
UPDATE cse_contact
   SET nb_unit_maint_ab_n = ''
 WHERE statut_etud_n NOT IN ('ABAN', 'ABRB');

CREATE TABLE tt_t_t_ml_session_t_fin
AS
   SELECT b.cdperm,
          charge_fin = sum(charge_fin),
          aj_charge_fin = sum(aj_charge_fin),
          aju_regu = sum(b.aju_regu),
          encaisse = sum(encaisse)
     FROM bilan_sess_fin b, cse_contact t, parametres_divers p
    WHERE     b.cdperm = t.cdperm
          AND b.no_session > p.dern_ses_fermee
          AND b.no_session < t.no_session
   GROUP BY b.cdperm;

UPDATE cse_contact t
FROM tt_t_t_ml_session_t_fin b 
   SET solde_ant =
            t.solde_age
          + b.charge_fin
          + b.aj_charge_fin
          + b.aju_regu
          - b.encaisse,
       solde_sess =
            t.solde_age
          + b.charge_fin
          + b.aj_charge_fin
          + b.aju_regu
          - b.encaisse
 WHERE t.cdperm = b.cdperm;drop tt_t_t_ml_session_t_fin;

CREATE TABLE tt_t_t_ml_session_t_fin
AS
   SELECT b.cdperm,
          charge_fin = sum(charge_fin),
          aj_charge_fin = sum(aj_charge_fin),
          aju_regu = sum(b.aju_regu),
          encaisse = sum(encaisse)
     FROM bilan_sess_fin b, cse_contact t
    WHERE b.cdperm = t.cdperm AND b.no_session = t.no_session
   GROUP BY b.cdperm;

UPDATE cse_contact t
FROM tt_t_t_ml_session_t_fin b 
   SET solde_sess =
            solde_ant
          + b.charge_fin
          + b.aj_charge_fin
          + b.aju_regu
          - b.encaisse
 WHERE t.cdperm = b.cdperm;
 
UPDATE $nom_table_cse_xx t 
FROM  retenu_inscription e
        SET no_session_epurins = 'X'
        WHERE t.cdperm = e.cdperm 
		AND e.type_retenu in ('B','E','F');

UPDATE cse_contact
   SET statut_ident_n = 'E'
 WHERE statut_etud_n = 'NCON';
 
UPDATE cse_contact t2
FROM cse_contact t1 , tt_t_ml_session_t_amb ta 
   SET cdperm = t1.cdperm,
       code_prog = t1.code_prog,
       no_version_prog = t1.no_version_prog,
       code_prog_meq_n = t1.code_prog_meq_n,
       type_formation_n = t1.type_formation_n,
       code_activite_n = t1.code_activite_n,
       ind_frais_scol_n = t1.ind_frais_scol_n,
       nb_unit_crs_n = t1.nb_unit_crs_n,
       statut_etud_n = t1.statut_etud_n,
       date_effet_n = t1.date_effet_n,
       nb_unit_maint_ab_n = t1.nb_unit_maint_ab_n,
       motif_recon_n = t1.motif_recon_n,
       nom_etud = t1.nom_etud,
       prenom_etud = t1.prenom_etud,
       mont_depan_etud = t1.mont_depan_etud,
       solde_sess = t1.solde_sess,
       solde_ant = t1.solde_ant,
       solde_age = t1.solde_age,
       code_entente_fin = t1.code_entente_fin,
       no_session_epurins = t1.no_session_epurins,
       flag_double = t1.flag_double
 WHERE     t2.cdperm_meq = t1.cdperm_meq
       AND t2.cdperm_meq = ta.cdperm_meq
       AND t2.cdperm = ''
       AND t1.cdperm != ''
       AND t2.no_session = ta.no_session
       AND t1.no_session = ta.no_session;

UPDATE cse_info_contact
   SET date_maj_auto = 'now';
   
SELECT DISTINCT cdperm_meq
  FROM cse_contact
 WHERE cdperm = '';

UPDATE cse_contact
   SET statut_ident_n = 'E',
       statut_etud_n = 'NCON',
       code_prog_meq_n = code_prog_meq,
       code_activite_n = code_activite,
       type_formation_n = type_formation,
       ind_frais_scol_n = ind_frais_scol,
       nb_unit_crs_n = nb_unit_crs,
       nb_unit_maint_ab_n = nb_unit_maint_ab
 WHERE cdperm = '';

SELECT cdperm_meq, cdperm
  FROM cse_contact
 WHERE left(cdperm_meq, 10) != left(cdperm, 10) AND cdperm != '';