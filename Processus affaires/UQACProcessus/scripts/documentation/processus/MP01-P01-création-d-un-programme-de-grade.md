## Métadonnées à mettre dans le frontmatter
- id: MP01-P01
- title: Création d’un programme de grade
- source_pdf: MP01-P01 Création d’un programme de grade  V1.pdf
- source_md: F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P01.md
- analyzed_at: 2026-09-13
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

# Traceability: Création d’un programme de grade

## 1. Process summary

- **Business outcome:** Création d'un nouveau programme de grade.
- **Trigger / inputs:** Demande écrite ou verbale en provenance de la haute administration, demande ministérielle, demande en provenance du milieu (industrie, commercial, interordres, etc.).
- **Final output:** Nouveau programme de grade ouvert aux admissions.
- **Actors (roles):** Directeur du regroupement de programmes, coordonnateur-programme, commis sénior, doyen, directeurs de département, registraire, services aux étudiants, etc.
- **Systems named in doc:** SIGARE, FileMaker, Word, Outlook, WEB institutionnel.
- **Scope note:** Le processus décrit les activités nécessaires à la création d'un programme de grade et de ses activités d'enseignement.

## 2. Activity inventory

| Activité code | Activité name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| A01 | Proposition d'un plan de travail accompagné des étapes et de l'échéancier du projet de création | none / low / high | SIGARE, Word, Outlook |  |

## 3. IT-relevant tasks only

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| T01 | Production du document Étapes et échéancier | Word |  | Produire un plan de travail avec les étapes et l'échéancier du projet de création. |

## 4. Search keys used (content-based)

**Entities / concepts:** Programme de grade, cours, CLARDER, classification ministérielle des champs disciplinaires universitaires.
**Fields / codes / classifications:** Code programme, code cours, CLARDER.
**Screens / functions named in doc:** AEF_1_3_2 Faire des recherches sur les cours, AEF_4_3 Faire des recherches sur l'offre de cours-groupe officielle.
**Web paths named in doc:** programmes/index.html, programmes/liste_cours.html.

## 5. Traceability table (process → code)

| Step / task | Candidate artefact | Type | Confidence | Evidence (path + signal) | Status |
|---|---|---|---|---|---|
| Proposition d'un plan de travail accompagné des étapes et de l'échéancier du projet de création | MP01-P01-A01 | Macro process | high |  | à valider |

## 6. Artefacts verified in repo

| Artefact | Exists? | Path found | Role (from code) | Linked tasks |
|---|---|---|---|---|
| aef_1_3_2.osq | yes | AEF_1_3_2 Faire des recherches sur les cours / programmes/liste_cours.html |  | MP01-P01-A02-T06 |

## 7. Hors code (explicitly not in SIGARE repo)

| Step / task | Tool | Why out of scope for source match |
|---|---|---|
| Préparation de la SCE | Word, Outlook | Non documentées dans le présent processus. |

## 8. Gaps & risks

- Steps avec **no** code evidence: MP01-P01-A02-T03, MP01-P01-A04-T08, MP01-P01-A05-T06.
- Doc cite artefact **not found** in repo: AEF_1_5_2.osq (MP01-P01-A10-T02).
- Ambiguous matches needing SME: MP01-P01-A11-T15.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
|  | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Comment les commentaires des directeurs de regroupement de programmes et des directeurs de département sont-ils traités ?
2. Quelle est la procédure pour l'attribution du code de programme et du CLARDER programme ?

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
