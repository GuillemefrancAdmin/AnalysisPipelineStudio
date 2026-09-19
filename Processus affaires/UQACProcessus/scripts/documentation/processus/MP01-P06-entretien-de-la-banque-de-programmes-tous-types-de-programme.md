## Métadonnées à mettre dans le frontmatter
- id: MP01-P06
- title: Entretien de la banque de programmes (tous types de programmes)
- source_pdf: MP01-P06 Entretien de la banque de programmes (tous types de programmes)  V1.pdf
- source_md: F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P06.md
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

# Traceability: Entretien de la banque de programmes (tous types de programmes)

## 1. Process summary

- **Business outcome:** Rendre les programmes inactifs dans la banque de programmes.
- **Trigger / inputs:** Programmes suspendus aux admissions susceptibles d'être rendus "inactifs".
- **Final output:** Programmes "inactifs".
- **Actors (roles):** Commis sénior, Décanat des études.
- **Systems named in doc:** SIGARE, Outlook, AEF_1_1_1.
- **Scope note:** L'activité annuelle consiste à rendre des programmes inactifs dans la banque de programmes.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| MP01-P06-A01 | Rendre des programmes inactifs | high | SIGARE, Outlook | Cette activité annuelle consiste à rendre des programmes inactifs dans la banque de programmes. |

## 3. IT-relevant tasks only
>
> Exclude pure Word/Outlook/paper unless the doc cites a system function.

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P06-A01-T01 | Envoi d'une requête au Bureau du registraire | Outlook |  | Demander une liste des programmes fermés aux admissions qui n’ont plus aucun étudiant actif. |
| MP01-P06-A01-T02 | Réception de la liste des programmes fermés aux admissions | Outlook |  | Recevoir la liste produite par le chargé de gestion au dossier étudiant du Bureau du registraire sur fichier Excel. |
| MP01-P06-A01-T03 | Mise à jour de la banque de programmes officielle | AEF_1_1_1 | aef_1_1_1.osq | Mettre à jour la banque de programmes officielle avec les informations reçues. |

## 4. Search keys used (content-based)

**Entities / concepts:** Programmes, étudiants, admissions.
**Fields / codes / classifications:** CLARDERS, code programme.
**Screens / functions named in doc:** AEF_1_1_1, mise à jour de la banque des programmes.
**Web paths named in doc:**  (aucun)
**Synonyms / false friends to avoid:** (aucun)

## 5. Traceability table (process → code) - PENDING

| Step / task | Candidate artefact | Type | Confidence | Evidence (path + signal) | Status |
|---|---|---|---|---|---|
| | | ABF / COBOL / DCL / PHP / other | high / medium / low | | à valider / confirmé / rejeté |

## 6. Artefacts verified in repo - PENDING

| Artefact | Exists? | Path found | Role (from code) | Linked tasks |
|---|---|---|---|---|
| aef_1_1_1.osq | yes / no / partial | | Fonction SIGARE | MP01-P06-A01-T03 |

## 7. Hors code (explicitly not in SIGARE repo)

| Step / task | Tool | Why out of scope for source match |
|---|---|---|
| Envoi d'une requête au Bureau du registraire | Word / Outlook / paper | Cette tâche est réalisée sur papier. |

## 8. Gaps & risks

- Steps with **no** code evidence: MP01-P06-A01-T02.
- Doc cites artefact **not found** in repo: (aucun).
- Ambiguous matches needing SME: (aucun).
- Possible stale doc (process changed, e.g. abolished steps): (aucun).

## 9. Rejected candidates - PENDING

| Candidate | Why rejected |
|---|---|
| | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Comment la mise à jour de la banque des programmes officielle est-elle réalisée ?
2. Quels sont les critères pour déterminer si un programme doit être rendu inactif ?

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
