---
id: MP01-P09
title: Requêtes au siège social UQ
source_pdf: MP01-P09 Requêtes au siège social UQ  V1.pdf
source_md: F:\SIGARE\legacy system Source\Processus affaires\UQACProcessus\scripts\documentation\processus\_src-MP01-P09.md
macro_process: Gestion de la banque des programmes et des cours
sector: Décanat des études
version: 1.00
analyzed_at: 2026-09-14
analyzer: extract-script
phase: extract
status: draft

## Traceability: Requêtes au siège social UQ

## 1. Process summary

* **Business outcome:** Modification de programme ou changement de code de programme
* **Trigger / inputs:** Demande écrite (lettre ou courriel) de la part d’un secteur de l'UQAC
* **Final output:** Programme modifié, changement de code de programme, archivage de l'information au dossier de programme papier
* **Actors (roles):** Commis sénior, Coordonnateur, Doyen/Doyenne, Secrétaire de direction
* **Systems named in doc:** SIGARE, AEF_1_1_1.osq, AEF_1_1_3_5.osq, AEF_1_1_3_8.osq
* **Scope note:** Ce processus décrit les activités nécessaires ou les opérations reliées à des requêtes diverses dont l’objet doit être soumis au siège social de l'UQ.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| MP01-P09-A01 | Réception d'une lettre, d'un courriel ou d'une résolution de conseil de module/unité ou d'un comité de programme accompagnée des documents afférents s'il y a lieu | none / low / high | SIGARE |  |
| MP01-P09-A02 | Lecture et analyse de la requête | none / low / high | SIGARE |  |
| MP01-P09-A03 | Consultation/Vérification auprès des personnes concernées (s'il y a lieu) | none / low / high | SIGARE |  |
| MP01-P09-A04 | Préparation et envoi de la correspondance destinée au siège social | none / low / high | Outlook, Word |  |
| MP01-P09-A05 | Réception du suivi donné par le siège social à la requête | none / low / high | SIGARE |  |
| MP01-P09-A06 | Informatisation des modifications (s'il y a lieu) | high | AEF_1_1_1.osq, AEF_1_1_3_5.osq, AEF_1_1_3_8.osq |  |
| MP01-P09-A07 | Avis donné aux personnes concernées par l'issue de la requête | none / low / high | SIGARE |  |
| MP01-P09-A08 | Insertion (si jugé nécessaire) du dossier traité lors de la requête au siège social dans la compilation annuelle (de mars an 1 à avril an 2) de tous les dossiers de modifications mineures | none / low / high | SIGARE |  |

## 3. IT-relevant tasks only

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P09-A06-T01 | S'il y a lieu, mise à jour du programme dans la banque de programmes officielle | AEF_1_1_1.osq | Mise à jour des programmes | Mettre à jour le programme dans la banque de programmes officielle |
| MP01-P09-A06-T02 | S'il y a lieu, produire le programme sur le WEB et produire le tiré à part | AEF_1_1_3_5.osq | Produire des pages WEB et tiré à part de programme | Produire le programme sur le WEB et le tiré à part |
| MP01-P09-A06-T03 | S'il y a lieu, transférer le programme sur le WWW | AEF_1_1_3_8.osq | Transfert de pages WEB de programmes | Transférer le programme sur le WWW |

## 4. Search keys used (content-based)

**Entities / concepts:** Programme, modification, requête
**Fields / codes / classifications:** Code de programme, code de concentration
**Screens / functions named in doc:** AEF_1_1_1.osq, AEF_1_1_3_5.osq, AEF_1_1_3_8.osq
**Web paths named in doc:** WEB institutionnel
**Synonyms / false friends to avoid:**

## 7. Hors code (explicitly not in SIGARE repo)

| Step / task | Tool | Why out of scope for source match |
|---|---|---|
| Réception d'une lettre, d'un courriel ou d'une résolution de conseil de module/unité ou d'un comité de programme accompagnée des documents afférents s'il y a lieu | Word, Outlook |  |
| Lecture et analyse de la requête | SIGARE |  |
| Consultation/Vérification auprès des personnes concernées (s'il y a lieu) | SIGARE |  |
| Préparation et envoi de la correspondance destinée au siège social | Word, Outlook |  |
| Réception du suivi donné par le siège social à la requête | SIGARE |  |
| Avis donné aux personnes concernées par l'issue de la requête | SIGARE |  |
| Insertion (si jugé nécessaire) du dossier traité lors de la requête au siège social dans la compilation annuelle (de mars an 1 à avril an 2) de tous les dossiers de modifications mineures | SIGARE |  |

## 8. Gaps & risks

* Steps with **no** code evidence:
 + Réception d'une lettre, d'un courriel ou d'une résolution de conseil de module/unité ou d'un comité de programme accompagnée des documents afférents s'il y a lieu
 + Lecture et analyse de la requête
 + Consultation/Vérification auprès des personnes concernées (s'il y a lieu)
 + Préparation et envoi de la correspondance destinée au siège social
 + Réception du suivi donné par le siège social à la requête
 + Avis donné aux personnes concernées par l'issue de la requête
 + Insertion (si jugé nécessaire) du dossier traité lors de la requête au siège social dans la compilation annuelle (de mars an 1 à avril an 2) de tous les dossiers de modifications mineures
* Doc cites artefact **not found** in repo:
 + AEF_1_1_1.osq, AEF_1_1_3_5.osq, AEF_1_1_3_8.osq

## 10. Open questions for validation

1. Comment vérifier si les modifications apportées au programme sont bien enregistrées dans la banque de programmes officielle ?
2. Quels sont les critères pour déterminer si une requête doit être traitée comme une modification mineure ou non ?

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
