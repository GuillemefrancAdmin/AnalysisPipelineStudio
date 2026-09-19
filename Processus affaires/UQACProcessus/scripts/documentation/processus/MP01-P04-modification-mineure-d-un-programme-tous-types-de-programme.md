---
id: MP01-P04
title: Modification mineure d'un programme (tous types de programme)
source_pdf: MP01-P04 Modification mineure d'un programme (tous types de programme)  V1.pdf
source_md: scripts\documentation\processus\_src-MP01-P04.md
macro_process: Gestion de la banque des programmes et des cours
sector: Décanat des études
version: 1,00
analyzed_at: 2026-09-14
analyzer: extract-script
status: draft
rules:
  - ignore_doc_codes_as_evidence: true
  - match_on_content_only: true
---

# Traceability: Modification mineure d'un programme (tous types de programme)

## 1. Process summary

- **Business outcome:** Mettre à jour un programme sans impacts interdépartementaux ou interprogrammes notables.
- **Trigger / inputs:** Résolution d’un conseil de module/unité ou comité de programme, accompagnée des documents afférents.
- **Final output:** Programme modifié et mis en application.
- **Actors (roles):** Doyen, coordonnateur-programme, commis sénior, directeurs de regroupement de programmes, directeurs de département, secrétaire d’assemblée.
- **Systems named in doc:** SIGARE / FileMaker / Word / Outlook / WEB UQAC.
- **Scope note:** Les étapes administratives (comme la consultation par courriel ou les réunions) sont hors code. Seules les tâches impliquant des systèmes comme SIGARE, FileMaker ou des fonctions spécifiques (AEF_1_1_1.osq) sont IT-relevants.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| MP01-P04-A01 | Réception d'une résolution de conseil de module/unité ou comité de programme | none | Outlook, papier | Échange par téléphone ou courriel |
| MP01-P04-A02 | Montage d'un dossier de modification mineure | low | FileMaker / WEB UQAC | Utilisation de la banque de cours FileMaker |
| MP01-P04-A03 | Lecture et analyse du dossier de présentation de la modification | low | Outlook, Word, SIGARE | Analyse manuscrite et réécriture en Word |
| MP01-P04-A04 | Consultation auprès des directeurs de regroupement de programmes et des directeurs de département concernés | none | Outlook | Correspondance par courriel |
| MP01-P04-A05 | Approbation et signature du dossier de présentation de la modification par le doyen | none | Papier | Signature manuscrite |
| MP01-P04-A06 | Informatisation des cours, des CLARDERS et du programme | high | SIGARE (AEF_1_1_1.osq, AEF_1_3_1.osq, AEF_1_5_1.osq) | Mises à jour dans les systèmes |
| MP01-P04-A07 | Avis donné aux personnes concernées par la modification du programme | none | Outlook / Word | Envoi de courriels et préparation de bilans |
| MP01-P04-A08 | Compilation annuelle (de mars an 1 à avril an 2) de tous les dossiers de modifications mineures | low | Word, Outlook | Préparation de fiches synthèse et numérisation |
| MP01-P04-A09 | Présentation du dossier de compilation annuelle des modifications mineures à la Sous-commission des études (SCE) | none | Outlook / Word | Envoi d’avis d’inscription et réunion |
| MP01-P04-A10 | Présentation du dossier de compilation annuelle des modifications mineures à la Commission des études (CET) | none | Outlook / Word | Envoi d’avis d’inscription et réunion |
| MP01-P04-A11 | Présentation des descriptifs de cours nécessitant un nouveau code de cours à la Conférence des directeurs de département (CDD) | low | FileMaker, Outlook | Préparation de tableaux de codification |
| MP01-P04-A12 | Assignation des CLARDERS aux nouveaux cours et aux cours modifiés | high | SIGARE (AEF_1_5_2.osq) | Utilisation de la Table de classification du MELS |
| MP01-P04-A13 | Envoi du dossier de compilation annuelle des modifications mineures au siège social UQ | none | Outlook | Envoi numérisé et réception d’avis |

## 3. IT-relevant tasks only

>
> Exclude pure Word/Outlook/paper unless the doc cites a system function.

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-P04-A02-T01 | Préparation du document Dossier de présentation des modifications de programme à partir de la version officielle à jour du programme | FileMaker / WEB UQAC | aef_1_1_1.osq, programmes/liste_prog.html | Importer les données du programme depuis le WEB dans FileMaker |
| MP01-P04-A03-T06 | Faire des recherches sur les programmes au besoin, sur demande de la coordonnatrice | AEF_1_1_2 / WEB UQAC | aef_1_1_2.osq, programmes/liste_prog.html | Rechercher des informations sur les programmes |
| MP01-P04-A03-T07 | Faire des recherches sur les cours au besoin, sur demande de la coordonnatrice | AEF_1_3_2 / FileMaker / WEB UQAC | aef_1_3_2.osq, programmes/liste_cours.html | Rechercher des informations sur les cours |
| MP01-P04-A03-T08 | Faire des recherches sur l'offre de cours au besoin, sur demande de la coordonnatrice | AEF_4_3 / WEB UQAC | aef_4_3.osq | Rechercher des informations sur l’offre de cours |
| MP01-P04-A03-T09 | Faire des recherches dans les listes de programmes et de cours | WEB UQAC / AEF_1_3_2 | aef_1_1_2.osq, aef_1_3_2.osq, programmes/liste_cours.html, programmes/liste_prog.html | Rechercher des informations sur les programmes et cours |
| MP01-P04-A06-T01 | Mise à jour des cours dans la banque de cours officielle s'il y a lieu | AEF_1_3_1 / FileMaker | aef_1_3_1.osq | Mettre à jour les cours dans la banque |
| MP01-P04-A06-T02 | Mise à jour du programme dans la banque de programmes officielle | AEF_1_1_1 / FileMaker | aef_1_1_1.osq | Mettre à jour le programme dans la banque |
| MP01-P04-A06-T03 | Informatisation des CLARDERS s'il y a lieu | AEF_1_5_1 / FileMaker | aef_1_5_1.osq | Mettre à jour les CLARDERS dans le système |
| MP01-P04-A06-T04 | Produire le programme sur le WEB et produire le tiré à part | AEF_1_1_3_5 / FileMaker | aef_1_1_3_5.osq | Générer des pages Web et tirés à part |
| MP01-P04-A06-T05 | Transférer le programme sur le WWW | AEF_1_1_3_8 / FileMaker | aef_1_1_3_8.osq | Transférer le programme vers le site Web |
| MP01-P04-A11-T01 | Préparation du tableau de codification des cours, accompagné des descriptifs de cours | FileMaker | - | Préparer les tableaux pour la CDD |
| MP01-P04-A12-T01 | Préparation du tableau d'assignation CLARDER, accompagné des descriptifs de cours | FileMaker / AEF_1_5_2 | aef_1_5_2.osq | Préparer les tableaux pour l’assignation des CLARDERS |
| MP01-P04-A12-T02 | Analyse et assignation des CLARDER | AEF_1_5_2 / FileMaker | aef_1_5_2.osq | Assigner les CLARDERS selon la classification du MELS |

## 4. Search keys used (content-based)

**Entities / concepts:**  
- Modification mineure, programme, cours, CLARDER, banque des programmes, banque des cours.

**Fields / codes / classifications:**  
- Code programme, code cours, CLARDER, RG2, RG3, Politiques et procédures du Manuel de gestion.

**Screens / functions named in doc:**  
- AEF_1_1_1.osq (banque des programmes), AEF_1_3_1.osq (banque des cours), AEF_1_5_1.osq (CLARDERS), AEF_1_5_2.osq (recherche CLARDER), AEF_4_3.osq (offre de cours).

**Web paths named in doc:**  
- programmes/liste_prog.html, programmes/liste_cours.html.

**Synonyms / false friends to avoid:**  
- "Modification mineure" ≠ "Révision en profondeur", "CLARDER" ≠ "Code de cours".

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
| MP01-P04-A01-T01 | Word / Outlook / papier | Échange par téléphone ou courriel, pas de lien avec un système informatique |
| MP01-P04-A03-T02 | Papier (annotations manuscrites) | Analyse manuelle sur papier, non liée à un système |
| MP01-P04-A05-T01 / T02 | Papier | Signature manuelle et remise en main propre |
| MP01-P04-A07-T01 | FileMaker (bilan partiel) | Utilisation de FileMaker, mais pas de lien direct avec un artefact codé |
| MP01-P04-A08-T03 / T04 | Word / Outlook | Préparation de fiches synthèse et numérisation, non liée à un système informatique |

## 8. Gaps & risks

- **Steps with no code evidence:**  
  - Échanges téléphoniques (MP01-P04-A04-T01), réunions en présentiel (MP01-P04-A09-T05, MP01-P04-A10-T05).
- **Doc cites artefact not found in repo:**  
  - "aef_1_1_2.osq", "aef_1_3_2.osq", "aef_4_3.osq" (mentionnés dans le document, mais non confirmés comme existants dans le repo).
- **Ambiguous matches needing SME:**  
  - Lien entre les tâches de consultation et les systèmes (Outlook) vs. absence de lien avec des artefacts codés.
- **Possible stale doc (process changed):**  
  - Mention d’une restructuration des décanats en février 2013, mais pas de mise à jour des processus dans le repo.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
| | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Confirmer si les artefacts "aef_1_1_2.osq", "aef_1_3_2.osq", "aef_4_3.osq" existent dans le repo.
2. Valider si les tâches de consultation (MP01-P04-A04-T01) sont liées à des artefacts codés ou non.
3. Confirmer si les fichiers "programmes/liste_prog.html", "programmes/liste_cours.html" existent dans le repo.

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
