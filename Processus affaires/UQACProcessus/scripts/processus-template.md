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

# Traceability: <title>

## 1. Process summary

- **Business outcome:**
- **Trigger / inputs:**
- **Final output:**
- **Actors (roles):**
- **Systems named in doc:** (SIGARE / FileMaker / Word / Outlook / WEB / other)
- **Scope note:** What is administrative-only vs IT-relevant

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| A01 | | none / low / high | | |

## 3. IT-relevant tasks only
>
> Exclude pure Word/Outlook/paper unless the doc cites a system function.

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| | | | | |

## 4. Search keys used (content-based)

Do **not** use process codes (`MP…`, `P…`, `A…`) as evidence.

**Entities / concepts:**  
**Fields / codes / classifications:** (e.g. CLARDER, code programme, code cours)  
**Screens / functions named in doc:** (e.g. AEF_1_1_1)  
**Web paths named in doc:**  
**Synonyms / false friends to avoid:**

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
| | Word / Outlook / FileMaker / paper | |

## 8. Gaps & risks

- Steps with **no** code evidence:
- Doc cites artefact **not found** in repo:
- Ambiguous matches needing SME:
- Possible stale doc (process changed, e.g. abolished steps):

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
| | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1.
2.
3.

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
