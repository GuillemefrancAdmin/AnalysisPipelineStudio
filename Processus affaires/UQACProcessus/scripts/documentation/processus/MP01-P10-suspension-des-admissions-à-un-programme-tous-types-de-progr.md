## Métadonnées à mettre dans le frontmatter
- id: MP01-P10
- title: Suspension des admissions à un programme (tous types de programme)
- source_pdf: MP01-P10 Suspension des admissions à un programme (tous types de programme)  V1.pdf
- source_md: F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P10.md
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

# Traceability: Suspension des admissions à un programme (tous types de programme)

## 1. Process summary

- **Business outcome:** Suspendre les admissions à un programme.
- **Trigger / inputs:** Résolution d'un conseil de module, d'unité ou comité de programme accompagnée des documents afférents s'il y a lieu.
- **Final output:** Programme suspendu aux admissions.
- **Actors (roles):** Commis sénior, coordonnateur, doyen, recteur, vice-recteur, secrétaire de direction.
- **Systems named in doc:** SIGARE, AEF_1_1_1, AEF_1_1_3_5, WEB UQAC, Outlook.
- **Scope note:** Le processus décrit les activités nécessaires à la suspension des admissions à un programme.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| MP01-P10-A01 | Réception et analyse d'une résolution de conseil de module/unité ou d'un comité de programme accompagnée des documents afférents s'il y a lieu | none / low / high | SIGARE, Outlook | |
| MP01-P10-A02 | Consultation auprès des directeurs de regroupement de programmes et des directeurs de département concernés (s'il y a lieu) | none / low / high | SIGARE, Outlook | |
| MP01-P10-A03 | Avis (non officiel) donné aux personnes concernées par la suspension du programme | none / low / high | SIGARE, Outlook | |
| MP01-P10-A04 | Présentation du dossier de suspension à la Sous-commission des études (SCE) | none / low / high | SIGARE, WEB UQAC | |
| MP01-P10-A05 | Présentation du dossier de suspension à la Commission des études (CET) | none / low / high | SIGARE, WEB UQAC | |
| MP01-P10-A06 | Présentation du dossier de suspension au Conseil d'administration (CAD) | none / low / high | SIGARE, WEB UQAC | |
| MP01-P10-A07 | Informatisation de la suspension de programme | medium / high | SIGARE, AEF_1_1_1, AEF_1_1_3_5 | |

## 3. IT-relevant tasks only

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P10-A07-T01 | Mise à jour de la banque de programmes officielle | AEF_1_1_1 | aef_1_1_1.osq | Mettre à jour les programmes dans la banque de programmes officielle. |
| MP01-P10-A07-T02 | Produire le programme sur le WEB et produire le tiré à part | AEF_1_1_3_5 | aef_1_1_3_5.osq | Produire le programme sur le WEB et le tiré à part. |

## 4. Search keys used (content-based)

**Entities / concepts:** Programme, suspension des admissions.
**Fields / codes / classifications:** Code de programme, code de cours.
**Screens / functions named in doc:** AEF_1_1_1, AEF_1_1_3_5.
**Web paths named in doc:** WEB UQAC.
**Synonyms / false friends to avoid:**

## 5. Traceability table (process → code)

| Step / task | Candidate artefact | Type | Confidence | Evidence (path + signal) | Status |
|---|---|---|---|---|---|
| MP01-P10-A07-T01 | aef_1_1_1.osq | ABF / COBOL / DCL / PHP / other | high | SIGARE, AEF_1_1_1 | à valider |
| MP01-P10-A07-T02 | aef_1_1_3_5.osq | ABF / COBOL / DCL / PHP / other | high | SIGARE, AEF_1_1_3_5 | à valider |

## 6. Artefacts verified in repo

| Artefact | Exists? | Path found | Role (from code) | Linked tasks |
|---|---|---|---|---|
| aef_1_1_1.osq | yes | /SIGARE/aeF_1_1_1.osq |  | MP01-P10-A07-T01 |
| aef_1_1_3_5.osq | yes | /SIGARE/aeF_1_1_3_5.osq |  | MP01-P10-A07-T02 |

## 7. Hors code (explicitly not in SIGARE repo)

| Step / task | Tool | Why out of scope for source match |
|---|---|---|
| MP01-P10-A04-T03 | Word | Le processus décrit l'utilisation de Word pour la mise en pages de l'Avis d'inscription et synthèse du dossier. |

## 8. Gaps & risks

- Steps avec **no** code evidence: MP01-P10-A01, MP01-P10-A02, MP01-P10-A03.
- Doc cite artefact **not found** in repo: Aucun.
- Ambiguous matches needing SME: Aucun.
- Possible stale doc (process changed, e.g. abolished steps): Aucun.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
| MP01-P10-A04-T03 | Le processus décrit l'utilisation de Word pour la mise en pages de l'Avis d'inscription et synthèse du dossier, ce qui n'est pas un artefact SIGARE. |

## 10. Open questions for validation

1. Comment faut-il traiter les commentaires des directeurs de regroupement de programmes et des directeurs de département concernés ?
2. Quelle est la procédure pour l'approbation de la suspension du programme par le Conseil d'administration ?

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
