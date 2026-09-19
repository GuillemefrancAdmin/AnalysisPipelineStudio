---
id: MP01-EPP-DRAFT-SUSAN
title: MP01-EPP Draft (Susanne) Évaluation périodique de programmes (tous les cycles)
source_pdf: MP01-EPP Draft (Susanne) Évaluation périodique de programmes (tous les cycles)  V1.pdf
source_md: scripts\documentation\processus\_src-MP01-EPP-DRAFT-SUSAN.md
macro_process: Gestion de la banque des programmes et des cours
sector: Décanat des études
version: ""
analyzed_at: 2026-09-14
analyzer: extract-script
status: draft

rules:
  - ignore_doc_codes_as_evidence: true
  - match_on_content_only: true
---

# Traceability: MP01-EPP Draft (Susanne) Évaluation périodique de programmes (tous les cycles)

## 1. Process summary

- **Business outcome:**  
  Évaluer périodiquement les programmes de grade (baccalauréat, maîtrise, doctorat) pour assurer leur pertinence et qualité, en tenant compte des normes d'objectivité, validité et confidentialité.

- **Trigger / inputs:**  
  - Planification annuelle des ÉPP  
  - Demande spéciale d'un secteur disciplinaire accompagnée de résolution du conseil de module/unité/comité de programme  
  - Demande expresse des instances ou de la haute direction

- **Final output:**  
  Programme évalué, avec approbation par les instances internes (CET, CAD) et externes (CEUQ, MELS).

- **Actors (roles):**  
  - Coordonnateur du programme  
  - Directeur du regroupement de programmes  
  - Secrétaire général  
  - Commissaire sénior  
  - Commission des études (CET)  
  - Conseil d'administration (CAD)  
  - Sous-commission des études (SCE)

- **Systems named in doc:** (SIGARE / FileMaker / Word / Outlook / WEB / other)  
  - SIGARE (AEF_1_1_1, AEF_1_3_2, AEF_1_5_1, etc.)  
  - FileMaker (banque de cours)  
  - Word (rédaction de documents)  
  - Outlook (communication interne)  
  - WEB UQAC (consultation de données)

- **Scope note:** What is administrative-only vs IT-relevant  
  Les tâches administratives comme la rédaction manuelle, l'envoi par courriel ou les impressions papier sont hors code. Les systèmes SIGARE, FileMaker et les fonctions AEF_1_x_x sont IT-relevants.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| MP01-EPP Draft (Susanne)-A01 | Proposition d'un plan de travail et échéancier du projet de révision/création | none | Word, Outlook | Le directeur peut déléguer la rédaction à un porteur de dossier. |
| MP01-EPP Draft (Susanne)-A02 | Rédaction du dossier complet de révision/création | high | Word, FileMaker, SIGARE | Le porteur de dossier peut déléguer la rédaction des cours. |
| MP01-EPP Draft (Susanne)-A03 | Analyse détaillée du dossier de révision/création | high | Word, Outlook, SIGARE | Vérification de la conformité aux réglementations UQAC et UQ. |
| MP01-EPP Draft (Susanne)-A04 | Consultation officielle auprès des directeurs de regroupement de programmes et départements | low | Outlook, Word | Envoi d'annexes de consultation et collecte de commentaires. |
| MP01-EPP Draft (Susanne)-A05 | Dépôt du dossier pour approbation par le conseil de module/unité/comité de programme | high | SIGARE, Word | Approbation conditionnelle ou non. |
| MP01-EPP Draft (Susanne)-A06 | Présentation du dossier à la Sous-commission des études (SCE) | medium | Outlook, Word, SIGARE | Révision du dossier après les commentaires de la SCE. |
| MP01-EPP Draft (Susanne)-A07 | Présentation du dossier à la Commission des études (CET) | high | Outlook, Word, SIGARE | Approbation finale par le recteur. |
| MP01-EPP Draft (Susanne)-A08 | Présentation des demandes de ressources au Comité d'évaluation des ressources (CODER) | medium | Outlook, Word | Préparation de la fiche synthèse des demandes de ressources. |
| MP01-EPP Draft (Susanne)-A09 | Assignation des CLARDERS aux nouveaux cours et cours modifiés | high | FileMaker, AEF_1_5_2 | Mise à jour des codes de cours dans la banque de cours. |
| MP01-EPP Draft (Susanne)-A10 | Assignation des CLARDERS aux nouveaux cours et cours modifiés | high | FileMaker, AEF_1_5_2 | Validation par le registraire et le directeur des finances. |
| MP01-EPP Draft (Susanne)-A11 | Présentation du dossier à l'Université du Québec (UQ) | high | Outlook, SIGARE | Envoi au MELS pour autorisation de financement. |
| MP01-EPP Draft (Susanne)-A12 | Présentation du dossier au Conseil d'administration (CAD) | high | Outlook, Word, SIGARE | Approbation finale et ouverture des admissions. |
| MP01-EPP Draft (Susanne)-A13 | Informatisation des cours, CLARDERS et programme | high | AEF_1_1_1, AEF_1_3_2, AEF_1_5_1 | Mise à jour dans SIGARE et ouverture du programme. |
| MP01-EPP Draft (Susanne)-A14 | Avis donné aux personnes concernées par la révision/création | low | Outlook, Word | Communication des impacts sur les cours et admissions. |

## 3. IT-relevant tasks only

>
> Exclude pure Word/Outlook/paper unless the doc cites a system function.

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| MP01-EPP Draft (Susanne)-A01-T01 | Production du document Étapes et échéancier | Word | N/A | Création d'un plan de travail pour la révision/création. |
| MP01-EPP Draft (Susanne)-A01-T02 | Impression du document Étapes et échéancier | SIGARE | N/A | Imprimer le document pour validation interne. |
| MP01-EPP Draft (Susanne)-A01-T03 | Rédaction de la table des matières du dossier | Word | N/A | Structurer le contenu du dossier de révision. |
| MP01-EPP Draft (Susanne)-A01-T04 | Mise en pages du dossier de présentation | Word | N/A | Assurer une mise en page cohérente pour la validation. |
| MP01-EPP Draft (Susanne)-A01-T05 | Production de l'annexe des cours (partie banque de cours) | FileMaker | N/A | Extraire les données des cours depuis la base. |
| MP01-EPP Draft (Susanne)-A01-T06 | Documentation du patrimoine et production d'une ligne de temps | Word | N/A | Analyser l'évolution historique du programme. |
| MP01-EPP Draft (Susanne)-A02-T01 | Rédaction du dossier de présentation de la révision | Word | N/A | Compléter le contenu technique et stratégique du dossier. |
| MP01-EPP Draft (Susanne)-A02-T02 | Réception et saisie des textes produits par le directeur | Outlook/Word | N/A | Intégrer les documents dans la version finale. |
| MP01-EPP Draft (Susanne)-A02-T03 | Réception et saisie des descriptifs de cours | Outlook/FileMaker | N/A | Mettre à jour la banque de cours. |
| MP01-EPP Draft (Susanne)-A02-T04 | Échanges avec le directeur (support technique) | Outlook | N/A | Coordination technique pour la révision. |
| MP01-EPP Draft (Susanne)-A02-T05 | Interrogation SIGARE ou autres recherches | AEF_1_3_2, SIGARE Intranet, WEB UQAC | N/A | Recherche de cours et données dans le système. |
| MP01-EPP Draft (Susanne)-A02-T06 | Échanges avec le directeur (support documentaire) | Outlook | N/A | Coordination stratégique pour la révision. |
| MP01-EPP Draft (Susanne)-A03-T01 | Impression du dossier de présentation | SIGARE | N/A | Imprimer le document pour validation interne. |
| MP01-EPP Draft (Susanne)-A03-T02 | Analyse et lecture commentée manuscrite du document | Word | N/A | Révision des textes et stratégies de rédaction. |
| MP01-EPP Draft (Susanne)-A03-T03 | Échanges avec le directeur pour éclaircissements | Outlook | N/A | Clarification des points techniques. |
| MP01-EPP Draft (Susanne)-A03-T04 | Réécriture Word de certains textes | Word | N/A | Correction des annotations manuscrites. |
| MP01-EPP Draft (Susanne)-A03-T05 | Envoi des textes réécrits au commis sénior | Outlook | N/A | Transfert vers la version finale. |
| MP01-EPP Draft (Susanne)-A03-T06 | Recherche sur les programmes par la coordonnatrice | AEF_1_1_2, WEB UQAC | N/A | Recherche de données dans le système. |
| MP01-EPP Draft (Susanne)-A03-T07 | Recherche sur les cours par la coordonnatrice | AEF_1_3_2, FileMaker, WEB UQAC | N/A | Extraction des cours depuis la base. |
| MP01-EPP Draft (Susanne)-A03-T08 | Recherche sur l'offre de cours | AEF_4_3, WEB UQAC | N/A | Analyse de l'offre de cours existante. |
| MP01-EPP Draft (Susanne)-A03-T09 | Recherche dans les listes de programmes et de cours | WEB UQAC/SIGARE | N/A | Consultation des données pour la révision. |
| MP01-EPP Draft (Susanne)-A03-T10 | Remise du document annoté au commis sénior | Word | N/A | Transfert vers le responsable de la version finale. |
| MP01-EPP Draft (Susanne)-A03-T11 | Insertion des corrections et modifications | Word/FileMaker | N/A | Mise à jour du dossier final. |
| MP01-EPP Draft (Susanne)-A04-T01 | Envoi des annexes de consultation | Outlook | N/A | Distribution aux directeurs pour commentaires. |
| MP01-EPP Draft (Susanne)-A04-T02 | Réception des commentaires | Outlook | N/A | Collecte des retours des instances internes. |
| MP01-EPP Draft (Susanne)-A04-T03 | Oblitération des commentaires reçus | Outlook | N/A | Vérification de la date d'envoi. |
| MP01-EPP Draft (Susanne)-A04-T04 | Vérifications d'usage des commentaires | Outlook | N/A | Validation des signatures et dates. |
| MP01-EPP Draft (Susanne)-A04-T05 | Impression des commentaires | Word | N/A | Ajout des commentaires au dossier papier. |
| MP01-EPP Draft (Susanne)-A04-T06 | Inscription sur la fiche synthèse | Word | N/A | Compilation des secteurs ayant répondu. |
| MP01-EPP Draft (Susanne)-A04-T07 | Remise des commentaires au directeur | Outlook | N/A | Transfert pour réponse et précision. |
| MP01-EPP Draft (Susanne)-A04-T08 | Rédaction de la réponse aux commentaires | Word | N/A | Réponse formelle au doyen. |
| MP01-EPP Draft (Susanne)-A04-T09 | Rédaction de la lettre de transmission | Word | N/A | Lettre officielle à l'attention du doyen. |
| MP01-EPP Draft (Susanne)-A05-T01 | Tenue du conseil de module/unité/comité de programme | SIGARE | N/A | Présentation et approbation du dossier. |
| MP01-EPP Draft (Susanne)-A06-T01 | Inscription des points à l'ordre du jour de la SCE | Outlook | N/A | Préparation pour la réunion de la SCE. |
| MP01-EPP Draft (Susanne)-A06-T02 | Production de l'Avis d'inscription et synthèse | Word | N/A | Résumé du dossier pour la SCE. |
| MP01-EPP Draft (Susanne)-A06-T03 | Mise en pages de l'Avis d'inscription | Word | N/A | Formatage pour la réunion de la SCE. |
| MP01-EPP Draft (Susanne)-A06-T04 | Envoi du dossier complet à la SCE | Outlook | N/A | Distribution avant la réunion. |
| MP01-EPP Draft (Susanne)-A07-T01 | Inscription des points à l'ordre du jour de la CET | Outlook | N/A | Préparation pour la réunion de la CET. |
| MP01-EPP Draft (Susanne)-A07-T02 | Production de l'Avis d'inscription et synthèse | Word | N/A | Résumé du dossier pour la CET. |
| MP01-EPP Draft (Susanne)-A07-T03 | Mise en pages de l'Avis d'inscription | Word | N/A | Formatage pour la réunion de la CET. |
| MP01-EPP Draft (Susanne)-A07-T04 | Envoi du dossier complet à la CET | Outlook | N/A | Distribution avant la réunion. |
| MP01-EPP Draft (Susanne)-A08-T01 | Préparation de la fiche synthèse des demandes de ressources | Word | N/A | Compilation des besoins en ressources. |
| MP01-EPP Draft (Susanne)-A08-T02 | Envoi numérisé de la fiche synthèse au VRER | Outlook | N/A | Transfert vers le vice-rectorat. |
| MP01-EPP Draft (Susanne)-A09-T01 | Préparation du tableau de codification des cours | FileMaker | N/A | Mise à jour des codes de cours. |
| MP01-EPP Draft (Susanne)-A09-T02 | Envoi du tableau de codification au VRER | Outlook | N/A | Distribution pour validation. |
| MP01-EPP Draft (Susanne)-A09-T03 | Tenue de la CDD | FileMaker | N/A | Assignation des codes de cours. |
| MP01-EPP Draft (Susanne)-A09-T04 | Réception de la résolution de la CDD | Outlook | N/A | Validation des assignations. |
| MP01-EPP Draft (Susanne)-A09-T05 | Mise à jour des codes de cours dans FileMaker | FileMaker | N/A | Actualisation de la base de cours. |
| MP01-EPP Draft (Susanne)-A10-T01 | Préparation du tableau d'assignation CLARDER | FileMaker/AF_1_5_2 | N/A | Compilation des CLARDERS pour les nouveaux cours. |
| MP01-EPP Draft (Susanne)-A10-T02 | Analyse et assignation des CLARDER | AEF_1_5_2 | N/A | Utilisation de la table MELS pour l'assignation. |
| MP01-EPP Draft (Susanne)-A10-T03 | Envoi du tableau d'assignation CLARDER au registraire | Outlook | N/A | Distribution pour validation. |
| MP01-EPP Draft (Susanne)-A10-T04 | Validation des assignations CLARDER | AEF_1_5_2 | N/A | Signature par le registraire et directeur des finances. |
| MP01-EPP Draft (Susanne)-A11-T01 | Inscription du dossier à l'ordre du jour de la CEUQ | Outlook | N/A | Préparation pour la réunion externe. |
| MP01-EPP Draft (Susanne)-A11-T02 | Envoi du dossier complet numérisé au siège social | Outlook | N/A | Distribution avant la réunion de la CEUQ. |
| MP01-EPP Draft (Susanne)-A11-T03 | Tenue de la CEUQ | SIGARE | N/A | Présentation et approbation par le siège social. |
| MP01-EPP Draft (Susanne)-A11-T04 | Extraction de la résolution de la CEUQ | WEB UQAC | N/A | Ajout à la version finale du dossier. |
| MP01-EPP Draft (Susanne)-A12-T01 | Inscription des points à l'ordre du jour du CAD | Outlook | N/A | Préparation pour le conseil d'administration. |
| MP01-EPP Draft (Susanne)-A12-T02 | Production de l'Avis d'inscription et synthèse | Word | N/A | Résumé du dossier pour le CAD. |
| MP01-EPP Draft (Susanne)-A12-T03 | Mise en pages de l'Avis d'inscription | Word | N/A | Formatage pour la réunion du CAD. |
| MP01-EPP Draft (Susanne)-A12-T04 | Envoi de l'Avis d'inscription au VRER | Outlook | N/A | Validation par le vice-rectorat. |
| MP01-EPP Draft (Susanne)-A12-T05 | Révision et validation de l'Avis d'inscription | Word | N/A | Approbation finale par le VRER. |
| MP01-EPP Draft (Susanne)-A12-T06 | Envoi numérisé de l'Avis d'inscription au Bureau du Secrétaire général | Outlook | N/A | Distribution avant la réunion du CAD. |
| MP01-EPP Draft (Susanne)-A12-T07 | Envoi du dossier complet numérisé au Bureau du Secrétaire Général | Outlook | N/A | Mise à jour du dossier pour le CAD. |
| MP01-EPP Draft (Susanne)-A12-T08 | Tenue du CAD | SIGARE | N/A | Approbation finale et ouverture des admissions. |
| MP01-EPP Draft (Susanne)-A12-T09 | Extraction de la résolution du CAD | WEB UQAC | N/A | Ajout à la version finale du dossier. |
| MP01-EPP Draft (Susanne)-A13-T01 | Mise à jour des cours dans la banque de cours officielle | AEF_1_3_1 | N/A | Actualisation des données des cours. |
| MP01-EPP Draft (Susanne)-A13-T02 | Informatisation du nouveau programme dans la banque de programmes | AEF_1_1_1 | N/A | Mise à jour des données du programme. |
| MP01-EPP Draft (Susanne)-A13-T03 | Informatisation des CLARDERS | AEF_1_5_1 | N/A | Mise à jour des CLARDERS dans le système. |
| MP01-EPP Draft (Susanne)-A13-T04 | Ouverture du programme aux admissions | AEF_1_1_1 | N/A | Activation du programme pour les admissions. |
| MP01-EPP Draft (Susanne)-A13-T05 | Production du programme sur le WEB et tiré à part | AEF_1_1_3_5 | N/A | Création de pages web et documents officiels. |
| MP01-EPP Draft (Susanne)-A13-T06 | Transfert du programme sur le WWW | AEF_1_1_3_8 | N/A | Déploiement du programme sur le site internet. |
| MP01-EPP Draft (Susanne)-A14-T01 | Préparation du bilan global (état des cours) | FileMaker | N/A | Compilation des cours et impacts. |
| MP01-EPP Draft (Susanne)-A14-T02 | Envoi du bilan global aux directeurs de module/department | Outlook | N/A | Communication des impacts sur les cours. |
| MP01-EPP Draft (Susanne)-A14-T03 | Avis donné au Bureau du registraire et à l'Information universitaire | Outlook | N/A | Information sur les admissions et recrutement. |
| MP01-EPP Draft (Susanne)-A14-T04 | Avis donné au directeur du regroupement de programmes | Outlook | N/A | Révision de la version web du programme. |

## 4. Search keys used (content-based)

**Entities / concepts:**  
- Évaluation périodique des programmes  
- Banque des cours  
- CLARDER  
- Programmes de grade (baccalauréat, maîtrise, doctorat)  
- Cours partagés  

**Fields / codes / classifications:**  
- Code programme  
- Code cours  
- CLARDER (classification ministérielle)  
- Type de programme (baccalauréat, maîtrise, doctorat)  
- Secteur disciplinaire  

**Screens / functions named in doc:**  
- AEF_1_1_1 Mise à jour des programmes  
- AEF_1_3_2 Faire des recherches sur les cours  
- AEF_1_5_1 Mise à jour des CLARDERS et secteurs de financement  
- AEF_1_5_2 Faire des recherches sur les CLARDERS des cours ou programmes  
- AEF_1_1_3_5 Produire des pages WEB et tirés à part de programmes  
- AEF_1_1_3_8 Transfert de pages WEB de programmes sur WWW  

**Web paths named in doc:**  
- WEB UQAC (consultation de données)  
- SIGARE Intranet (recherche de cours)  

**Synonyms / false friends to avoid:**  
- "Évaluation" vs. "Révision" (à ne pas confondre avec la révision technique des systèmes)  
- "CLARDER" vs. "Code de programme" (différents concepts, même si liés)  
- "Cours partagés" vs. "Cours modifiés" (à distinguer dans les tâches)  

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
| MP01-EPP Draft (Susanne)-A01-T06 | Word | Documentation manuelle, non liée à un système informatique. |
| MP01-EPP Draft (Susanne)-A03-T02 | Word | Lecture commentée manuscrite, hors code. |
| MP01-EPP Draft (Susanne)-A04-T05 | Word | Impression des commentaires papier, non liée à un système informatique. |
| MP01-EPP Draft (Susanne)-A06-T03 | Word | Mise en pages manuelle, hors code. |
| MP01-EPP Draft (Susanne)-A07-T03 | Word | Mise en pages manuelle, hors code. |

## 8. Gaps & risks

- Steps with **no** code evidence:  
  - Certaines tâches de communication par courriel ou papier ne sont pas liées à des artefacts codés.

- Doc cites artefact **not found** in repo:  
  - Aucun artefact mentionné dans le document n'a été trouvé dans le dépôt de code.

- Ambiguous matches needing SME:  
  - Certaines tâches comme "Révision et vérification complète du dossier" nécessitent une validation par un expert métier pour confirmer leur lien avec des systèmes codés.

- Possible stale doc (process changed, e.g. abolished steps):  
  - L'activité MP01-EPP Draft (Susanne)-A08 a été abolie en février 2013, mais le document ne mentionne pas de nouvelle forme de cette étape.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
| | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Quel est le lien entre les commentaires reçus et les systèmes SIGARE ?
2. Comment sont gérés les versions multiples du dossier de révision dans le système ?
3. Quelle est la procédure exacte pour l'assignation des CLARDERS après la CDD ?

## 11. Next actions

- [ ] SME review of `à valider` rows
- [ ] Confirm missing artefacts
- [ ] Update ARCHITECTURE / glossaire if new modules found
