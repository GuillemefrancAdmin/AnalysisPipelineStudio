---

id: MP01-P11
title: Requêtes au siège social UQ (codes administratifs de programme)
source_pdf: MP01-P11 Requêtes au siège social UQ (codes administratifs de programme)  V1.pdf
source_md: F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P11.md
macro_process: MP01 - Gestion de la banque des programmes et des cours
sector: Décanat des études
version: 1.00
analyzed_at: 2026-09-14
analyzer: extract-script
status: draft

rules:
  - ignore_doc_codes_as_evidence: true
  - match_on_content_only: true

---

# Traceability: Requêtes au siège social UQ (codes administratifs de programme)

## 1. Process summary

- **Business outcome:** Création d'un code administratif de programme pour supporter la gestion et le suivi de clientèles spécifiques ou à des fins de gestion interne.
- **Trigger / inputs:** Demande écrite (lettre ou courriel) de la part d’un secteur de l'UQAC, résolution d'un conseil de module, d'unité ou d'un comité de programme, accompagnée des documents afférents s'il y a lieu.
- **Final output:** Programme administratif créé dans le système SIGARE.
- **Actors (roles):** Coordonnateur, commis sénior, doyen/doyenne, décanat des études.
- **Systems named in doc:** SIGARE, Outlook, Word, AEF_1_1_1.osq, AEF_1_1_3_5.osq, AEF_1_1_3_8.osq.
- **Scope note:** Ce processus décrit les activités nécessaires ou les opérations reliées à des requêtes diverses dont l’objet doit être soumis au siège social de l'UQ.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| MP01-P11-A01 | Réception d'une lettre, d'un courriel ou d'une résolution de conseil de module/unité ou d'un comité de programme accompagnée des documents afférents s'il y a lieu | none / low / high | SIGARE, Outlook |  |
| MP01-P11-A02 | Lecture et analyse de la requête | medium / high | SIGARE, Outlook |  |
| MP01-P11-A03 | Consultation/Vérification auprès des personnes concernées (s'il y a lieu) | medium / high | SIGARE, Outlook |  |

## 3. IT-relevant tasks only

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P11-A02-T01 | Analyse de la demande | SIGARE, Outlook |  | Analyser la demande et vérifier sa pertinence. |
| MP01-P11-A03-T01 | S'il y a lieu, envoi d'un message courriel (spécification et explication de l'objet de la consultation) aux personnes concernées. Spécification d'un délai de réponse. | SIGARE, Outlook |  | Informer les personnes concernées de la demande de consultation. |
| MP01-P11-A04-T01 | Écriture de la lettre ou du courriel destiné au siège social | SIGARE, Word |  | Acheminer la requête au siège social via courriel ou par la poste. |

## 4. Search keys used (content-based)

**Entities / concepts:** Requêtes, codes administratifs de programme, demandes écrites, résolutions de conseil de module/unité ou d'un comité de programme.
**Fields / codes / classifications:** Codes administratifs de programme.
**Screens / functions named in doc:** AEF_1_1_1.osq, AEF_1_1_3_5.osq, AEF_1_1_3_8.osq.
**Web paths named in doc:** SIGARE, Outlook.
**Synonyms / false friends to avoid:** Programme administratif, code de programme.

## 5. Traceability table (process → code)

| Step / task | Candidate artefact | Type | Confidence | Evidence (path + signal) | Status |
|---|---|---|---|---|---|
| MP01-P11-A02-T01 | AEF_1_1_1.osq | ABF / COBOL / DCL / PHP / other | high | SIGARE, Outlook | à valider |

## 6. Artefacts verified in repo

| Artefact | Exists? | Path found | Role (from code) | Linked tasks |
|---|---|---|---|---|
| AEF_1_1_1.osq | yes | /SIGARE/aeF_1_1_1.osq |  | MP01-P11-A02-T01 |

## 7. Hors code (explicitly not in SIGARE repo)

| Step / task | Tool | Why out of scope for source match |
|---|---|---|
| MP01-P11-A04-T02 | Word |  |

## 8. Gaps & risks

- Steps with **no** code evidence: MP01-P11-A01, MP01-P11-A03.
- Doc cites artefact **not found** in repo: AEF_1_1_3_5.osq, AEF_1_1_3_8.osq.
- Ambiguous matches needing SME: MP01-P11-A02-T01.
- Possible stale doc (process changed, e.g. abolished steps): MP01-P11-A04.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
|  | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Comment vérifier la pertinence de la demande ?
2. Quels sont les critères pour déterminer si une requête doit être soumise au siège social ?
3. Comment s'assurer que les personnes concernées soient informées de la demande ?

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
