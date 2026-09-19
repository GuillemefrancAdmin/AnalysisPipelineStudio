---
id: MP01-P07
title: Entretien de la banque de cours (tous types de cours)
source_pdf: MP01-P07 Entretien de la banque de cours (tous types de cours)  V1.pdf
source_md: scripts\documentation\processus\_src-MP01-P07.md
macro_process: Gestion de la banque des programmes et des cours
sector: Décanat des études
version: 1,00
analyzed_at: 2026-09-14
analyzer: extract-script
status: draft   # draft | review | validated
rules:
  - ignore_doc_codes_as_evidence: true
  - match_on_content_only: true
---

# Traceability: Entretien de la banque de cours (tous types de cours)

## 1. Process summary

- **Business outcome:** Maintenir la précision et l'actualité de la banque des cours en rendant inactifs les cours non utilisés.
- **Trigger / inputs:** Cours actifs sans programme, demandes des directeurs de regroupement de programmes (par courriel).
- **Final output:** Cours marqués comme "inactifs".
- **Actors (roles):** Commis sénior, Directeur de regroupement de programmes.
- **Systems named in doc:** (SIGARE / FileMaker / Word / Outlook / WEB / other) SIGARE, AEF_1_3_1.osq, Word, Outlook.
- **Scope note:** Les tâches administratives comme la communication par courriel sont hors code. L'application AEF_1_3_1.osq est IT-relevante.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| MP01-P07-A01 | Rendre des cours inactifs | high | SIGARE, AEF_1_3_1.osq | Annuelle |

## 3. IT-relevant tasks only
>
> Exclude pure Word/Outlook/paper unless the doc cites a system function.

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P07-A01-T01 | Mise à jour de la banque de cours officielle | AEF_1_3_1 | aef_1_3_1.osq | Mettre à jour les cours dans la banque officielle via l'application SIGARE |

## 4. Search keys used (content-based)

Do **not** use process codes (`MP…`, `P…`, `A…`) as evidence.

**Entities / concepts:**  
- Cours, CLARDERS, statut "H", statut "Inactif"

**Fields / codes / classifications:** (e.g. CLARDER, code programme, code cours)  
- Code cours, code programme

**Screens / functions named in doc:** (e.g. AEF_1_1_1)  
- AEF_1_3_1.osq

**Web paths named in doc:**  
- 

**Synonyms / false friends to avoid:**  
- "Inactif" vs "H", "Cours actifs sans programme"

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
| Communication par courriel entre directeur et commis sénior | Outlook / Word | Les échanges de courriel sont hors code |

## 8. Gaps & risks

- Steps with **no** code evidence: La communication via courriel, la gestion des demandes manuelles.
- Doc cites artefact **not found** in repo: aef_1_3_1.osq (à confirmer).
- Ambiguous matches needing SME: L'exacte correspondance entre AEF_1_3_1.osq et les tâches de mise à jour.
- Possible stale doc (process changed, e.g. abolished steps): Le processus mentionne la version 1.00 sans date précise.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
| | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Confirmer l'existence de l'artefact aef_1_3_1.osq dans le repo SIGARE.
2. Clarifier si la version 1.00 du processus est toujours applicable.
3. Vérifier si les tâches hors code (courriel) sont bien exclusives à la phase administrative.

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
