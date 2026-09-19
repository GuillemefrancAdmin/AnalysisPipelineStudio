---
id: MP01-P10
title: "Suspension des admissions à un programme (tous types de programme)"
source_pdf: "MP01-P10 Suspension des admissions à un programme (tous types de programme)  V1.pdf"
source_md: "F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P10.md"
macro_process: "MP01 - Gestion de la banque des programmes et des cours"
sector: "Décanat des études"
version: "1.0"
analyzed_at: 2026-09-14
analyzer: claude-validation
status: draft
rules:
  - ignore_doc_codes_as_evidence: true
  - match_on_content_only: true
---

# Traceability: Suspension des admissions à un programme (tous types de programme)

## 1. Process summary

- **Business outcome:** Suspendre définitivement les admissions à un programme (tous types de programme), à la demande d'un conseil de module/unité ou d'un comité de programme, après approbation des instances internes (SCE, CET, CAD) et transmission au siège social du réseau UQ.
- **Trigger / inputs:** Résolution d'un conseil de module, d'unité ou d'un comité de programme, accompagnée des documents afférents s'il y a lieu.
- **Final output:** Programme suspendu aux admissions (statut mis à jour dans la banque de programmes officielle et sur le WEB institutionnel).
- **Actors (roles):** Commis sénior, coordonnateur/coordonnatrice, doyen/doyenne, secrétaire de direction, vice-recteur (enseignement-recherche), recteur.
- **Systems named in doc:** SIGARE (intranet + fonctions AEF), Word, Outlook, WEB UQAC.
- **Scope note:** La quasi-totalité du processus (A01 à A06, A08) est administrative — correspondance Outlook, mise en pages Word, dépôt de dossiers papier/numérisés aux instances (SCE/CET/CAD) — hors code SIGARE. Seule A07 (informatisation) touche directement au système SIGARE.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| A01 | Réception et analyse d'une résolution de conseil de module/unité ou d'un comité de programme, accompagnée des documents afférents s'il y a lieu | low | Outlook, SIGARE (consultation) | T05 consulte une fonction SIGARE (voir §4) mais ne modifie rien |
| A02 | Consultation auprès des directeurs de regroupement de programmes et des directeurs de département concernés (s'il y a lieu) | none | Outlook | Purement administratif |
| A03 | Avis (non officiel) donné aux personnes concernées par la suspension du programme | none | Outlook | Avis officieux, avant les instances |
| A04 | Présentation du dossier de suspension à la Sous-commission des études (SCE) | none | Outlook, Word, WEB UQAC | Dépôt + tenue d'instance + extraction résolution |
| A05 | Présentation du dossier de suspension à la Commission des études (CET) | none | Outlook, Word, WEB UQAC | Même structure que A04 |
| A06 | Présentation du dossier de suspension au Conseil d'administration (CAD) | none | Outlook, Word, WEB UQAC | 10 tâches; inclut révision VRER et envoi au siège social |
| A07 | Informatisation de la suspension de programme | high | SIGARE (AEF_1_1_1, AEF_1_1_3_5) | Seule activité qui modifie le système SIGARE |
| A08 | Avis (officiel) donné aux personnes concernées par la suspension du programme | none | Outlook | Avis officiel, après approbation CAD — **absent de l'extraction du LLM local** |

## 3. IT-relevant tasks only

> Exclude pure Word/Outlook/paper unless the doc cites a system function.

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P10-A01-T05 | Analyse de la résolution et de ses impacts éventuels | SIGARE Intranet | sigare/doss_etud/liste_etud_chem.html | Consulter les étudiants actifs/statistiques d'admission du programme avant analyse. |
| MP01-P10-A07-T01 | Mise à jour de la banque de programmes officielle | AEF_1_1_1 | aef_1_1_1.osq | Mettre à jour les programmes dans la banque de programmes officielle. |
| MP01-P10-A07-T02 | Produire le programme sur le WEB et produire le tiré à part | AEF_1_1_3_5 | aef_1_1_3_5.osq | Produire le programme sur le WEB institutionnel et le tiré à part. |

## 4. Search keys used (content-based)

Do **not** use process codes (`MP…`, `P…`, `A…`) as evidence.

**Entities / concepts:** Programme, suspension des admissions, banque de programmes, statut de programme.
**Fields / codes / classifications:** Statut "actif" / "inactif" d'un programme.
**Screens / functions named in doc:** AEF_1_1_1, AEF_1_1_3_5, sigare/doss_etud/liste_etud_chem.html.
**Web paths named in doc:** sigare/doss_etud/liste_etud_chem.html (chemin SIGARE); WEB UQAC (programmation institutionnelle, non détaillé dans le doc).
**Synonyms / false friends to avoid:** "Suspension" ≠ abolition de programme (voir doc lié MP1-P10-1); "programme inactif" est un statut différent de "suspendu".

## 5. Traceability table (process → code)

*Pending — phase match, pas encore réalisée.*

| Step / task | Candidate artefact | Type | Confidence | Evidence (path + signal) | Status |
|---|---|---|---|---|---|
| | | ABF / COBOL / DCL / PHP / other | high / medium / low | | à valider / confirmé / rejeté |

## 6. Artefacts verified in repo

*Pending — nécessite une recherche dans le dépôt de code, non faite ici.*

| Artefact | Exists? | Path found | Role (from code) | Linked tasks |
|---|---|---|---|---|
| | yes / no / partial | | | |

## 7. Hors code (explicitly not in SIGARE repo)

| Step / task | Tool | Why out of scope for source match |
|---|---|---|
| MP01-P10-A01-T01 à T04 | Outlook, papier | Réception/oblitération/vérification/révision manuelle de la résolution reçue. |
| MP01-P10-A02-T01, T02 | Outlook | Consultation par courriel des directeurs de regroupement/département. |
| MP01-P10-A03-T01 | Outlook | Envoi d'un avis non officiel. |
| MP01-P10-A04-T01, T02, T03, T04 | Outlook, Word | Inscription à l'ordre du jour, production et mise en pages de l'Avis d'inscription SCE. |
| MP01-P10-A04-T06 | WEB UQAC | Extraction/impression de la résolution SCE (consultation, pas de modification de données). |
| MP01-P10-A05-T01, T02, T03, T04, T06 | Outlook, Word, WEB UQAC | Même cycle que A04, pour la CET. |
| MP01-P10-A06-T01 à T06, T08, T09, T10 | Outlook, Word, WEB UQAC | Cycle CAD: inscription, production/révision VRER, extraction résolution, envoi/accusé réception siège social. |
| MP01-P10-A08-T01 | Outlook | Envoi de l'avis officiel post-approbation. |

## 8. Gaps & risks

- Steps with **no** code evidence: A01–A06, A08 (bulk of the process is Outlook/Word/paper, by design — see system prompt rule).
- Doc cites artefact **not found** in repo: not evaluated in this extract-only pass (see §6, pending).
- Ambiguous matches needing SME: le document renvoie à une annexe jointe "MP1-P10-1" (exemple d'accusé de réception du réseau) qui n'a pas été analysée séparément ici.
- Possible stale doc (process changed, e.g. abolished steps): le commentaire à l'étape A04 note qu'à la suite d'une restructuration des décanats (février 2013), les sous-commissions premier cycle / cycles supérieurs pourraient avoir fusionné — la distinction SCE/CET pourrait être obsolète.

## 9. Rejected candidates

*Pending — phase match, pas encore réalisée.*

| Candidate | Why rejected |
|---|---|
| | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. La fusion possible des sous-commissions (premier cycle / cycles supérieurs) mentionnée en commentaire de A04 a-t-elle eu lieu, et l'étape CET (A05) est-elle encore distincte de la SCE (A04) dans le processus actuel ?
2. Le document annexe "MP1-P10-1" (exemple d'accusé de réception du réseau) doit-il être analysé comme un processus/artefact séparé ?
3. Le passage d'un programme au statut "inactif" (voir MP1-P6) après diplomation du dernier inscrit fait-il partie de ce processus ou d'un processus distinct à tracer séparément ?

## 11. Next actions

- [ ] SME review of activity/task inventory completeness (8 activités confirmées contre le PDF source)
- [ ] Run phase match (§5/§6/§9) against the SIGARE code repo for aef_1_1_1.osq, aef_1_1_3_5.osq, and sigare/doss_etud/liste_etud_chem.html
- [ ] Update ARCHITECTURE / glossaire if new modules found
