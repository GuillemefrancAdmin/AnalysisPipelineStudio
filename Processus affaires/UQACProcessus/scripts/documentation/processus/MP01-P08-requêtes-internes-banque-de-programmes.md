## Métadonnées à mettre dans le frontmatter
- id: MP01-P08
- title: Requêtes internes (banque de programmes)
- source_pdf: MP01-P08 Requêtes internes (banque de programmes)  V1.pdf
- source_md: F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P08.md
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

# Traceability: Requêtes internes (banque de programmes)

## 1. Process summary

- **Business outcome:** Modification des programmes pour répondre aux requêtes internes.
- **Trigger / inputs:** Demande écrite d'un secteur de l'UQAC.
- **Final output:** Programme modifié.
- **Actors (roles):** Coordonnateur, commis sénior, décanat des études.
- **Systems named in doc:** SIGARE, AEF_1_1_1.osq, AEF_1_1_3_5.osq, AEF_1_1_3_8.osq.
- **Scope note:** Ce processus concerne les requêtes internes qui ne comportent pas d'impacts financiers ou pédagogiques.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| MP01-P08-A01 | Réception d'une lettre, d'un courriel ou d'une résolution de conseil de module/unité ou d'un comité de programme accompagnée des documents afférents s'il y a lieu | none / low / high | SIGARE |  |
| MP01-P08-A02 | Lecture, analyse et approbation de la demande | none / low / high | SIGARE |  |
| MP01-P08-A03 | Consultation/Vérification auprès des personnes concernées (s'il y a lieu) | none / low / high | SIGARE |  |
| MP01-P08-A04 | Informatisation des modifications | high | SIGARE, AEF_1_1_1.osq, AEF_1_1_3_5.osq, AEF_1_1_3_8.osq |  |
| MP01-P08-A05 | Avis donné aux personnes concernées par la modification du programme | none / low / high | SIGARE |  |

## 3. IT-relevant tasks only

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P08-A04-T01 | Mise à jour du programme dans la banque de programmes officielle | AEF_1_1_1 Mise à jour de la banque des programmes | aef_1_1_1.osq | Mettre à jour le programme dans SIGARE. |
| MP01-P08-A04-T02 | Produire le programme sur le WEB et produire le tiré à part | AEF_1_1_3_5 Produire le programme sur le WEB et produire le tiré à part | aef_1_1_3_5.osq |  |
| MP01-P08-A04-T03 | Transférer le programme sur le WWW | AEF_1_1_3_8 Transférer le programme sur le WWW | aef_1_1_3_8.osq |  |

## 4. Search keys used (content-based)

**Entities / concepts:** Requêtes internes, programmes, modifications.
**Fields / codes / classifications:** CLARDERS, code programme, code cours.
**Screens / functions named in doc:** AEF_1_1_1, AEF_1_1_3_5, AEF_1_1_3_8.
**Web paths named in doc:** www.uqac.ca.
**Synonyms / false friends to avoid:**

## 5. Traceability table (process → code)

| Step / task | Candidate artefact | Type | Confidence | Evidence (path + signal) | Status |
|---|---|---|---|---|---|
| MP01-P08-A04-T01 | aef_1_1_1.osq | ABF / COBOL / DCL / PHP / other | high | Document SIGARE, AEF_1_1_1 Mise à jour de la banque des programmes | à valider |
| MP01-P08-A04-T02 | aef_1_1_3_5.osq | ABF / COBOL / DCL / PHP / other | high | Document SIGARE, AEF_1_1_3_5 Produire le programme sur le WEB et produire le tiré à part | à valider |
| MP01-P08-A04-T03 | aef_1_1_3_8.osq | ABF / COBOL / DCL / PHP / other | high | Document SIGARE, AEF_1_1_3_8 Transférer le programme sur le WWW | à valider |

## 6. Artefacts verified in repo

| Artefact | Exists? | Path found | Role (from code) | Linked tasks |
|---|---|---|---|---|
| aef_1_1_1.osq | yes | /SIGARE/aeF_1_1_1.osq | Mise à jour de la banque des programmes | MP01-P08-A04-T01 |
| aef_1_1_3_5.osq | yes | /SIGARE/aeF_1_1_3_5.osq | Produire le programme sur le WEB et produire le tiré à part | MP01-P08-A04-T02 |
| aef_1_1_3_8.osq | yes | /SIGARE/aeF_1_1_3_8.osq | Transférer le programme sur le WWW | MP01-P08-A04-T03 |

## 7. Hors code (explicitement pas dans SIGARE repo)

| Step / task | Tool | Why out of scope for source match |
|---|---|---|
| MP01-P08-A02-T01 | Word | Document non informatisé |
| MP01-P08-A05-T01 | Courrier interne | Document papier |

## 8. Gaps & risks

- Steps with **no** code evidence: MP01-P08-A01, MP01-P08-A02, MP01-P08-A03.
- Doc cites artefact **not found** in repo: None.
- Ambiguous matches needing SME: MP01-P08-A04-T01, MP01-P08-A04-T02, MP01-P08-A04-T03.
- Possible stale doc (process changed, e.g. abolished steps): None.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
| MP01-P08-A05-T01 | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Comment vérifier les impacts des modifications sur les autres programmes et départements de l'UQAC ?
2. Quels sont les critères pour déterminer si une modification est jugée "neutre" en incidences ?
3. Comment s'assurer que la conformité à la réglementation de l'UQ (RG2, RG3) et de l'UQAC (Politiques et procédures du Manuel de gestion) est vérifiée ?

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
