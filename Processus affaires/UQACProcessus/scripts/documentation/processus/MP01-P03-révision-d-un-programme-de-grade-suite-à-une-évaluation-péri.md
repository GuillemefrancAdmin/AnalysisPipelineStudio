---
id: MP01-P03
title: Révision d’un programme de grade suite à une évaluation périodique de programme (ÉPP) et donnant lieu à une création de programme
source_pdf: MP01-P03 Révision d’un programme de grade suite à une évaluation périodique de programme (ÉPP) et donnant lieu à une création de programme  V1.pdf
source_md: scripts\documentation\processus\_src-MP01-P03.md
macro_process: Gestion de la banque des programmes et des cours
sector: Décanat des études
version: 1,00
analyzed_at: 2026-09-14
analyzer: extract-script
status: draft

rules:
  - ignore_doc_codes_as_evidence: true
  - match_on_content_only: true
---

# Traceability: Révision d’un programme de grade suite à une évaluation périodique de programme (ÉPP) et donnant lieu à une création de programme

## 1. Process summary

- **Business outcome:** Création d'un nouveau programme de grade ouvert aux admissions après révision.
- **Trigger / inputs:** Évaluation périodique de programme (ÉPP), résolutions des instances internes (SCE, CET, CAD), demandes de la haute direction.
- **Final output:** Nouveau programme de grade ouvert aux admissions.
- **Actors (roles):** Directeur du regroupement de programmes, coordonnateur-programme, commis sénior, directeurs de département, conseil de module/unité/comité de programme, Sous-commission des études (SCE), Commission des études (CET), Conseil d'administration (CAD), MELS.
- **Systems named in doc:** SIGARE, FileMaker, Word, Outlook, WEB UQAC, Intranet UQ, Trousse UQ, OCDE, Enquêtes Relance du MELS, etc.
- **Scope note:** Les tâches administratives (consultations, résolutions) sont hors code. Les systèmes SIGARE et FileMaker sont IT-relevants.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| A01 | Proposition d'un plan de travail accompagné des étapes et de l'échéancier du projet de révision/création | none | Word, Outlook | Le directeur du regroupement de programmes coordonne le processus. |
| A02 | Rédaction et production du dossier de présentation de la révision/création | low | Word, FileMaker, Outlook | Inclut la saisie des textes et des descriptifs de cours. |
| A03 | Lecture et analyse du dossier de présentation de la révision/création | low | Word, Outlook, SIGARE | Vérification de la conformité aux réglementations (RG2, RG3). |
| A04 | Consultation officielle auprès des directeurs de regroupement de programmes et des directeurs de département | none | Outlook, Word | Envoi d'annexes de consultation. |
| A05 | Dépôt du dossier de présentation de la révision pour approbation par le conseil de module, d'unité ou comité de programme | none | Papier, courrier interne | Approbation conditionnelle à des résolutions. |
| A06 | Présentation du dossier de présentation de la révision/création à la Sous-commission des études (SCE) | none | Courriel, Word | Préparation d'un avis d'inscription et synthèse du dossier. |
| A07 | Présentation du dossier de présentation de la révision/création à la Commission des études (CET) | none | Courriel, Word | Approbation conditionnelle par la CET. |
| A08 | Présentation des demandes de ressources générées par le projet de révision au Comité d'évaluation des ressources (CODER) | none | Outlook, Word | Étapes abolies en 2013. |
| A09 | Présentation des descriptifs de cours nécessitant un nouveau code de cours à la Conférence des directeurs de département (CDD) | low | FileMaker, Outlook | Attribution de codes de cours. |
| A10 | Assignation des CLARDERS aux nouveaux cours et aux cours modifiés | low | FileMaker, SIGARE (AEF_1_5_2) | Utilisation de la table de classification du MELS. |
| A11 | Présentation du dossier de révision/création au Conseil des études de l'Université du Québec (UQ) | none | Outlook, courriel | Envoi du dossier au siège social UQ. |
| A12 | Présentation du dossier de présentation de la révision/création au Conseil d'administration (CAD) | none | Outlook, Word | Approbation finale pour l'implantation. |
| A13 | Informatisation des cours, des CLARDERS et du programme | high | SIGARE (AEF_1_1_1, AEF_1_3_2, AEF_1_5_1) | Mise à jour dans les banques de données. |
| A14 | Avis donné aux personnes concernées par la révision/création du programme | none | Outlook, courriel | Communication aux services concernés (registraire, étudiants). |

## 3. IT-relevant tasks only

>
> Exclude pure Word/Outlook/paper unless the doc cites a system function.

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P03-A01-T01 | Production du document Étapes et échéancier | Word | - | Création d'un plan de travail avec des étapes et un calendrier. |
| MP01-P03-A01-T02 | Impression du document Étapes et échéancier | SIGARE (Fonctions) | - | Imprimer le document pour distribution. |
| MP01-P03-A01-T03 | Rédaction de la table des matières du dossier de présentation de la révision | Word/Outlook | - | Structurer le contenu du dossier de révision. |
| MP01-P03-A01-T04 | Mise en pages du dossier de présentation de la révision (partie texte) | Word | - | Assurer une mise en page cohérente pour le document maître. |
| MP01-P03-A01-T05 | Production de l'annexe des cours (partie banque de cours) | FileMaker | - | Générer la liste des cours associés au programme. |
| MP01-P03-A01-T06 | Documentation du patrimoine et production d'une ligne de temps | Word | - | Documenter l'historique du champ disciplinaire. |
| MP01-P03-A02-T01 | Rédaction du dossier de présentation de la révision | Word | - | Rédiger le contenu complet du dossier de révision. |
| MP01-P03-A02-T02 | Réception et saisie des textes produits par le directeur du regroupement de programmes | Outlook/Word | - | Intégrer les textes dans le document Word. |
| MP01-P03-A02-T03 | Réception et saisie des descriptifs de cours | FileMaker | - | Saisir les descriptifs de cours dans la banque de cours. |
| MP01-P03-A02-T04 | Échanges avec le directeur (support technique) | Outlook | - | Communication pour clarifier les besoins techniques. |
| MP01-P03-A02-T05 | Interrogation SIGARE ou autres recherches (annuaires, archives, WEB, etc.) | AEF_1_3_2, Intranet UQAC, banque cours FileMaker | aef_1_3_2.osq, programmes/liste_cours.html | Rechercher des informations sur les cours et les archives. |
| MP01-P03-A02-T06 | Échanges avec le directeur (support documentaire, analytique et stratégique) | Outlook | - | Communication pour aligner le dossier sur les besoins stratégiques. |
| MP01-P03-A03-T01 | Impression du dossier de présentation de la révision/création | SIGARE (Fonctions) | - | Imprimer le document pour distribution. |
| MP01-P03-A03-T02 | Analyse et lecture commentée manuscrite du document | - | - | Réviser les textes et stratégies de rédaction. |
| MP01-P03-A03-T03 | Échanges avec le directeur de regroupement de programmes | Outlook | - | Clarifier des points techniques ou stratégiques. |
| MP01-P03-A03-T04 | Réécriture Word de certains textes | Word | - | Corriger les annotations manuscrites. |
| MP01-P03-A03-T05 | Envoi des textes réécrits au commis sénior | Outlook | - | Transmettre les modifications pour intégration. |
| MP01-P03-A03-T06 | Faire des recherches sur les programmes | AEF_1_1_2, WEB UQAC | aef_1_1_2.osq, programmes/liste_prog.html | Rechercher des informations sur les programmes existants. |
| MP01-P03-A03-T07 | Faire des recherches sur les cours | AEF_1_3_2, banque de cours FileMaker | aef_1_3_2.osq, programmes/liste_cours.html | Rechercher des informations sur les cours existants. |
| MP01-P03-A03-T08 | Faire des recherches sur l'offre de cours | AEF_4_3, WEB UQAC | aef_4_3.osq, programmes/liste_cours.html | Rechercher l'offre de cours officielle. |
| MP01-P03-A03-T09 | Faire des recherches dans les listes de programmes et de cours | AEF_1_1_2, AEF_1_3_2, WEB UQAC/SIGARE | aef_1_1_2.osq, aef_1_3_2.osq, programmes/cherche_prog_www.html, programmes/liste_cours.html | Rechercher des cours partagés ou inactifs. |
| MP01-P03-A03-T11 | Insertion des corrections et modifications (parties texte et cours) | Word/FileMaker | - | Intégrer les modifications dans le document et la banque de cours. |
| MP01-P03-A09-T01 | Préparation du tableau de codification des cours | FileMaker | - | Structurer les nouveaux codes de cours. |
| MP01-P03-A09-T05 | Mise à jour des codes de cours dans la banque de cours FileMaker | FileMaker | - | Mettre à jour les codes de cours après validation. |
| MP01-P03-A10-T01 | Préparation du tableau d'assignation CLARDER | FileMaker, AEF_1_5_2 | aef_1_5_2.osq | Assigner des CLARDERS aux nouveaux cours. |
| MP01-P03-A10-T02 | Analyse et assignation des CLARDER | AEF_1_5_2 | aef_1_5_2.osq | Utiliser la table de classification du MELS pour assigner les CLARDERS. |
| MP01-P03-A13-T01 | Mise à jour des cours dans la banque de cours officielle | AEF_1_3_1 | aef_1_3_1.osq | Mettre à jour les cours dans le système SIGARE. |
| MP01-P03-A13-T02 | Informatisation du nouveau programme dans la banque de programmes officielle | AEF_1_1_1 | aef_1_1_1.osq | Créer le nouveau programme dans le système SIGARE. |
| MP01-P03-A13-T03 | Informatisation des CLARDERS | AEF_1_5_1 | aef_1_5_1.osq | Mettre à jour les CLARDERS dans le système SIGARE. |
| MP01-P03-A13-T05 | Produire le programme sur le WEB et produire le tiré à part | AEF_1_1_3_5 | aef_1_1_3_5.osq | Générer les pages Web du programme. |
| MP01-P03-A13-T06 | Transférer le programme sur le WWW | AEF_1_1_3_8 | aef_1_1_3_8.osq | Déployer le programme sur le site Web de l'UQAC. |

## 4. Search keys used (content-based)

**Entities / concepts:**  
- Révision de programme, création de programme, Évaluation périodique de programme (ÉPP), CLARDER, code de cours, banque des programmes, banque des cours, MELS, UQAC, UQ, CAD, SCE, CET.

**Fields / codes / classifications:**  
- Code programme, code cours, CLARDER, RG2, RG3, Politiques et procédures de l'UQAC, Table de classification du MELS (2011).

**Screens / functions named in doc:**  
- AEF_1_1_1 (Mise à jour des programmes), AEF_1_1_2 (Recherches sur les programmes), AEF_1_3_1 (Mise à jour des cours), AEF_1_3_2 (Recherches sur les cours), AEF_1_5_1 (Mise à jour des CLARDERS), AEF_1_5_2 (Recherches sur les CLARDERS), AEF_1_1_3_5 (Production de pages Web et tirés à part), AEF_1_1_3_8 (Transfert de pages Web).

**Web paths named in doc:**  
- WEB UQAC, Intranet UQ, Trousse UQ, OCDE, Enquêtes Relance du MELS.

**Synonyms / false friends to avoid:**  
- "Révision" ≠ "Modification", "CLARDER" ≠ "Code de cours", "ÉPP" ≠ "Évaluation externe".

## 5. Traceability table (process → code)

| Step / task | Candidate artefact | Type | Confidence | Evidence (path + signal) | Status |
|---|---|---|---|---|---|
| | | ABF / COBOL / DCL / PHP / other | high / medium / low | | à valider / confirmé / rejeté |

## 6. Artefacts verified in repo

| Artefact | Exists? | Path found | Role (from code) | Linked tasks |
|---|---|---|---|---|
| | yes / no / partial | | | |

## 7. Hors code (explicitly not in SIGARE repo)

| Step / task | Tool | Why out of scope for source match |
|---|---|---|
| MP01-P03-A01-T02 | Word | Impression du document, pas de lien direct avec un artefact codé. |
| MP01-P03-A01-T06 | Word | Documentation manuscrite, pas de lien avec un artefact codé. |
| MP01-P03-A03-T02 | Papier | Lecture commentée manuscrite, hors code. |
| MP01-P03-A04-T05 | Papier | Impression des commentaires et versement au dossier papier. |
| MP01-P03-A04-T07 | Outlook | Envoi des commentaires par courriel ou en main propre. |
| MP01-P03-A08-T03 | Papier | Réunion du CODER, pas de lien avec un artefact codé. |
| MP01-P03-A09-T04 | Outlook | Envoi de la résolution par courriel ou en main propre. |

## 8. Gaps & risks

- Steps with **no** code evidence:  
  - Révision manuscrite (MP01-P03-A03-T02), consultations papier (MP01-P03-A04-T05), réunions physiques (MP01-P03-A08-T03).
- Doc cites artefact **not found** in repo:  
  - Aucun artefact mentionné dans le document n'a été trouvé dans le dépôt.
- Ambiguous matches needing SME:  
  - Les tâches liées à la consultation (MP01-P03-A04-T02) et aux résolutions (MP01-P03-A05-T02) sont ambiguës sans validation externe.
- Possible stale doc (process changed, e.g. abolished steps):  
  - L'activité MP01-P03-A08 (CODER) a été abolie en 2013.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
| | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Les tâches de révision manuscrite (MP01-P03-A03-T02) sont-elles documentées dans des artefacts externes ?
2. Quelle est la procédure exacte pour le CODER, maintenant que l'activité a été abolie en 2013 ?
3. Les artefacts mentionnés (ex: aef_1_1_1.osq) sont-ils accessibles dans le dépôt SIGARE ?

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
