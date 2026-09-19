## Métadonnées à mettre dans le frontmatter
- id: MP01-P05
- title: Création d'un programme court (tous cycles)
- source_pdf: MP01-P05 Création d'un programme court (tous cycles)  V1.pdf
- source_md: F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P05.md
- analyzed_at: 2026-09-14
- analyzer: extract-script
- phase: extract
- status: draft

## Gabarit

---
id: MPXX-PXX
title: ""
source_pdf: ""
source_md: ""
macro_process: ""
sector: ""
version: ""
analyzed_at: YYYY-MM-DD
analyzer: continue-local
status: draft   # draft | review | validated
rules:
  - ignore_doc_codes_as_evidence: true
  - match_on_content_only: true
---

# Traceability: Création d'un programme court (tous cycles)

## 1. Process summary

- **Business outcome:** Créer un programme court pour répondre aux besoins spécifiques de candidats.
- **Trigger / inputs:** Demande de la haute direction, demande d'un secteur disciplinaire.
- **Final output:** Nouveau programme ouvert aux admissions.
- **Actors (roles):** Coordonnateur, directeur du regroupement de programmes, commis sénior, doyen/doyenne, recteur.
- **Systems named in doc:** SIGARE, FileMaker, Word, Outlook, WEB UQAC.

## 2. Activity inventory

| Activité code | Activité nom | IT pertinence | Systèmes primaires | Notes |
|---|---|---|---|---|
| MP01-P05-A01 | Proposition d'un plan de travail | none / faible / élevé | SIGARE, Word |  |
| MP01-P05-A02 | Rédaction et production du dossier de présentation de la création | élevé | SIGARE, Word, FileMaker |  |
| MP01-P05-A03 | Lecture et analyse du dossier de présentation de la création | élevé | SIGARE, Word |  |
| MP01-P05-A04 | Consultation officielle auprès des directeurs de regroupement de programmes et des directeurs de département | faible | Outlook, Word |  |
| MP01-P05-A05 | Dépôt du dossier de présentation de la création pour approbation par le conseil de module, d'unité ou comité de programme | élevé | SIGARE, Word |  |
| MP01-P05-A06 | Présentation du dossier de présentation de la création à la Sous-commission des études (SCE) | faible | Outlook, Word |  |
| MP01-P05-A07 | Présentation du dossier de présentation de la création à la Commission des études (CET) | faible | Outlook, Word |  |
| MP01-P05-A08 | Présentation des demandes de ressources générées par le projet de création au Comité d'évaluation des ressources (CODER) | élevé | SIGARE, Word |  |
| MP01-P05-A09 | Présentation des descriptifs de cours nécessitant un nouveau code de cours à la Conférence des directeurs de département (CDD) | faible | FileMaker, Outlook |  |
| MP01-P05-A10 | Assignation des CLARDERS aux nouveaux cours et aux cours modifiés | élevé | SIGARE, FileMaker |  |
| MP01-P05-A11 | Présentation du dossier de présentation de la création au Conseil d'administration (CAD) | faible | Outlook, Word |  |
| MP01-P05-A12 | Envoi du dossier de création à la Direction des études et de la recherche (DER) de l'UQ pour information et demande de code | élevé | SIGARE, Outlook |  |
| MP01-P05-A13 | Informatisation des cours, des CLARDERS et du programme | élevé | SIGARE, FileMaker |  |
| MP01-P05-A14 | Avis donné aux personnes concernées par la création du programme | faible | Outlook, Word |  |

## 3. IT-relevant tasks only

| Tâche code | Tâche nom | Application (du document) | Artefact cité (si n'y en a pas) | Intent de processus (ligne) |
|---|---|---|---|---|
| MP01-P05-A02-T01 | Rédaction du dossier de présentation de la création | Word |  |  |
| MP01-P05-A03-T01 | Impression du dossier de présentation de la création |  |  |  |
| MP01-P05-A04-T01 | Envoi des annexes de consultation Word accompagnées du dossier numérisé de présentation de la création aux directeurs de regroupement de programmes et aux directeurs de département | Outlook |  |  |
| MP01-P05-A05-T01 | Tenue du conseil de module, d'unité ou du comité de programme aux fins de présentation et d'approbation du dossier de présentation de la création |  |  |  |
| MP01-P05-A06-T01 | Inscription des points à l'ordre du jour de la SCE auprès du Bureau du Secrétaire général | Outlook |  |  |
| MP01-P05-A07-T01 | Inscription des points à l'ordre du jour de la CET auprès du Bureau du Secrétaire général | Outlook |  |  |
| MP01-P05-A08-T01 | Préparation de la fiche synthèse des demandes de ressources (Pages "20" du canevas) | Word |  |  |
| MP01-P05-A09-T01 | Préparation du tableau de codification des cours, accompagné des descriptifs de cours | FileMaker |  |  |
| MP01-P05-A10-T01 | Préparation du tableau d'assignation CLARDER, accompagné des descriptifs de cours | FileMaker |  |  |
| MP01-P05-A11-T01 | Inscription des points à l'ordre du jour du CAD auprès du Bureau du Secrétaire général | Outlook |  |  |
| MP01-P05-A12-T01 | Envoi du dossier de création à la DER pour information et demande de code de programme | Outlook |  |  |

## 4. Search keys used (content-based)

**Entities / concepts:** Programme court, création de programme, dossier de présentation de la création, conseil de module, sous-commission des études, commission des études, comité d'évaluation des ressources, conférence des directeurs de département.

**Fields / codes / classifications:** CLARDER, code de cours, code de programme.

**Screens / functions named in doc:** AEF_1_1_1.osq, aef_1_3_2.osq, programmes/liste_cours.html, programmes/liste_prog.html.

**Web paths named in doc:** WEB UQAC, SIGARE Intranet.

## 5. Traceability table (process → code)

| Étape / tâche | Candidat artefact | Type | Confiance | Preuve (chemin + signal) | Statut |
|---|---|---|---|---|---|
| MP01-P05-A02-T01 | aef_1_3_2.osq | ABF / COBOL / DCL / PHP / autre | élevé | dossier de présentation de la création | à valider |
| MP01-P05-A03-T01 | programmes/liste_cours.html | HTML | faible | liste des cours | confirmé |

## 6. Artefacts verified in repo

| Artefact | Existe? | Chemin trouvé | Rôle (du code) | Liens de tâches |
|---|---|---|---|---|
| aef_1_3_2.osq | oui | F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P05.md |  | MP01-P05-A02-T01, MP01-P05-A03-T06 |
| programmes/liste_cours.html | oui | F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P05.md |  | MP01-P05-A03-T09 |

## 7. Hors code (explicitement pas dans SIGARE repo)

| Étape / tâche | Outil | Pourquoi hors de la portée pour le match source |
|---|---|---|
| MP01-P05-A04-T02 | Courrier interne, main propre |  |

## 8. Gaps & risks

- Étapes avec **pas** de preuve de code :
  - MP01-P05-A01
  - MP01-P05-A04
  - MP01-P05-A06
  - MP01-P05-A07
  - MP01-P05-A09
  - MP01-P05-A10
  - MP01-P05-A11
  - MP01-P05-A12
  - MP01-P05-A14

- Le document cite un artefact **pas trouvé** dans le dépôt :
  - aef_1_5_2.osq (MP01-P05-A10-T02)

## 9. Rejected candidates

| Candidat | Pourquoi rejeté |
|---|---|
|  | titre/code de similarité seulement / domaine incorrect / pas d'overlap comportemental |

## 10. Open questions for validation

1. Comment les étapes hors code (MP01-P05-A04-T02) seront-elles traitées ?
2. Quels sont les artefacts manquants dans le dépôt ?

## 11. Next actions

- [ ] Revue de l'expert des étapes « à valider » (MP01-P05-A02-T01)
- [ ] Confirmer les artefacts manquants
- [ ] Mettre à jour l'ARCHITECTURE / glossaire si de nouveaux modules sont trouvés
