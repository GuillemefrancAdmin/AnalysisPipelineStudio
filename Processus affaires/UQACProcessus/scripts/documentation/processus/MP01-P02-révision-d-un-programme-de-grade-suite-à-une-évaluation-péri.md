---
id: MP01-P02
title: Révision d’un programme de grade suite à une évaluation périodique de programme (ÉPP) et Modification majeure de programme (tous types de programme)
source_pdf: MP01-P02 Révision d’un programme de grade suite à une évaluation périodique de programme (ÉPP) et Modification majeure de programme (tous types de programme)  V1.pdf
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

# Traceability: Révision d’un programme de grade suite à une évaluation périodique de programme (ÉPP) et Modification majeure de programme (tous types de programme)

## 1. Process summary

- **Business outcome:**  
  Réviser un programme de grade suite à une ÉPP ou une modification majeure, en incluant la mise à jour des banques de cours, programmes, CLARDERS et publication sur le WEB.
  
- **Trigger / inputs:**  
  - Rapport d’évaluation périodique (ÉPP) avec résolutions SCE/CET/CAD  
  - Résolution de conseil de module/unité/comité de programme  
  - Modification du RG2/RG3 ou réglementation interne  
  - Suivi d’une résolution externe (ex. tests pour programmes de formation initiale des maîtres)

- **Final output:**  
  Programme modifié, avec mise à jour dans SIGARE et publication sur le WEB.

- **Actors (roles):**  
  Directeur du regroupement de programmes, coordonnateur-programme, commis sénior, doyen, secrétaire de direction, recteur, vice-recteur ER, registraire, DER, DRE.

- **Systems named in doc:** (SIGARE / FileMaker / Word / Outlook / WEB / other)  
  SIGARE, FileMaker, Word, Outlook, WEB UQAC, AEF_1_1_1, AEF_1_3_2, aef_1_5_2.osq.

- **Scope note:** What is administrative-only vs IT-relevant  
  - **Administrative-only:** Réunions (SCE/CET/CAD), courriels, documents papier.  
  - **IT-relevant:** Informatisation dans SIGARE, mise à jour de banques (cours/programmes/CLARDERS), publication sur le WEB.

## 2. Activity inventory

| Activity code | Activity name | IT relevance | Primary systems | Notes |
|---|---|---|---|---|
| A01 | Proposition d'un plan de travail | low | Word, Outlook | Inclut un échéancier et des guides |
| A02 | Rédaction du dossier de présentation | medium | Word, FileMaker, Outlook | Requiert étude de marché et faisabilité financière |
| A03 | Lecture/analyse du dossier | low | Word, Outlook, SIGARE | Vérification conformité RG2/RG3 |
| A04 | Consultation officielle auprès des directeurs | low | Outlook, Word | Annexes de consultation Word |
| A05 | Dépôt du dossier pour approbation par le conseil | low | Outlook | Résolution du conseil |
| A06 | Présentation à la SCE | medium | Word, Outlook | Avis d'inscription et synthèse |
| A07 | Présentation à la CET | medium | Word, Outlook | Avis d'inscription et synthèse |
| A08 | Présentation aux CODER | low | Outlook | Fiche synthèse des ressources |
| A09 | Codification des cours à la CDD | medium | FileMaker, Outlook | Tableau de codification |
| A10 | Assignation des CLARDERS | medium | FileMaker, AEF_1_5_2 | Recherche sur les CLARDERS |
| A11 | Présentation au CAD | medium | Word, Outlook | Validation par le VRER |
| A12 | Envoi du dossier à la DER | low | Outlook | Accusé de réception |
| A13 | Informatisation des cours/CLARDERS/programmes | high | SIGARE (AEF_1_1_1, AEF_1_3_2, AEF_1_5_1) | Mise à jour banques et publication WEB |
| A14 | Avis aux parties prenantes | low | Outlook, Word | Bilan global des cours |

## 3. IT-relevant tasks only

>
> Exclude pure Word/Outlook/paper unless the doc cites a system function.

| Task code | Task name | Application (from doc) | Doc-cited artefact (if any) | Process intent (1 line) |
|---|---|---|---|---|
| A01-T01 | Production du document Étapes et échéancier | Word | - | Générer un plan de travail avec échéancier |
| A01-T02 | Impression du document Étapes et échéancier | Coordonnateur | - | Imprimer le plan de travail |
| A01-T03 | Production du canevas de présentation | FileMaker (banque cours/programmes) | Banque de cours, banque de programmes, aef_1_1_1.osq | Créer un canevas pour la révision |
| A01-T04 | Rencontre de lancement avec les intervenants | - | - | Présenter le dossier à des parties prenantes |
| A02-T01 | Rédaction du dossier de présentation | Word | - | Rédiger le dossier complet |
| A02-T02 | Réception et saisie des textes dans FileMaker | Outlook/FileMaker | - | Insérer les textes dans la base de données |
| A02-T03 | Réception et saisie des descriptifs de cours | Outlook/FileMaker | - | Saisir les descriptions de cours |
| A02-T04 | Échanges avec le directeur (support technique) | Outlook | - | Communication technique |
| A02-T05 | Interrogation SIGARE ou autres recherches | AEF_1_3_2, WEB UQAC, banque cours FileMaker | aef_1_3_2.osq, programmes/liste_cours.html | Rechercher des informations sur les cours |
| A02-T06 | Échanges avec le directeur (support documentaire) | Outlook | - | Communication stratégique |
| A02-T07 | Tableaux à compléter par le DE | FileMaker | - | Compléter des tableaux de données |
| A03-T01 | Impression du dossier de présentation | - | - | Imprimer le dossier |
| A03-T02 | Analyse manuscrite du document | - | - | Annotations et révisions |
| A03-T03 | Échanges avec le directeur (clarifications) | Outlook | - | Clarifier des points |
| A03-T04 | Réécriture Word de certains textes | Word | - | Corriger les textes |
| A03-T05 | Envoi des textes réécrits au commis sénior | Outlook | - | Transmettre les corrections |
| A03-T06 | Recherche sur les programmes (sur demande) | AEF_1_1_2, WEB UQAC | aef_1_1_2.osq, programmes/liste_prog.html | Rechercher des informations sur les programmes |
| A03-T07 | Recherche sur les cours (sur demande) | AEF_1_3_2, banque cours FileMaker | aef_1_3_2.osq, programmes/liste_cours.html | Rechercher des cours existants |
| A03-T08 | Recherche sur l'offre de cours (sur demande) | AEF_4_3 | aef_4_3.osq | Analyser l'offre de cours |
| A03-T09 | Recherche dans les listes de programmes/cours | WEB UQAC/SIGARE | aef_1_1_2.osq, aef_1_3_2.osq, programmes/liste_cours.html, programmes/liste_prog.html | Explorer les données des cours/programmes |
| A03-T10 | Remise du document révisé au commis sénior | - | - | Transmettre le document annoté |
| A03-T11 | Insertion des corrections dans FileMaker | FileMaker | - | Mettre à jour la base de données |
| A03-T12 | Impression du dossier final | - | - | Imprimer le dossier révisé |
| A03-T13 | Numérisation du dossier | - | - | Créer une version numérique |
| A04-T01 | Envoi des annexes de consultation | Outlook | - | Envoyer les documents à consulter |
| A04-T02 | Réception des commentaires | Outlook | - | Collecter les retours |
| A04-T03 | Oblitération des commentaires reçus | - | - | Vérifier la réception |
| A04-T04 | Vérification des commentaires signés | - | - | Assurer la validité des commentaires |
| A04-T05 | Impression et versement des commentaires | - | - | Ajouter les commentaires au dossier |
| A04-T06 | Inscription sur fiche synthèse | - | - | Enregistrer les réponses reçues |
| A04-T07 | Remise des commentaires au directeur | Outlook | - | Transmettre les retours |
| A04-T08 | Rédaction de la réponse aux commentaires | Word | - | Répondre aux remarques |
| A04-T09 | Lettre de transmission du dossier | Word | - | Préparer une lettre pour le doyen |
| A04-T10 | Réception des documents (réponse et lettre) | Outlook | - | Vérifier la réception |
| A04-T11 | Oblitération des documents reçus | - | - | Confirmer la réception |
| A04-T12 | Vérification de signature/date | - | - | Assurer la validité des documents |
| A04-T13 | Versement des documents au dossier | - | - | Ajouter les documents au dossier |
| A05-T01 | Tenue du conseil de module/unité/comité | - | - | Présenter le dossier et obtenir l'approbation |
| A05-T02 | Réception de la résolution | Outlook | - | Vérifier la validation |
| A05-T03 | Oblitération de la résolution | - | - | Confirmer la réception |
| A05-T04 | Vérification des coordonnées du conseil | - | - | Assurer les détails de la réunion |
| A05-T05 | Versement de la résolution au dossier | - | - | Ajouter la résolution au dossier |
| A05-T06 | Révision complète du dossier | - | - | Vérifier le contenu avant envoi |
| A05-T07 | Numérisation du dossier pour SCE | - | - | Créer une version numérique |
| A06-T01 | Inscription à l'ordre du jour de la SCE | Outlook | - | Préparer les documents pour la SCE |
| A06-T02 | Production d'Avis d'inscription | Word | - | Synthétiser le dossier |
| A06-T03 | Mise en page de l'Avis | Word | - | Formater le document |
| A06-T04 | Envoi du dossier à la SCE | Outlook | - | Transmettre les documents |
| A06-T05 | Tenue de la SCE | - | - | Présenter et obtenir l'approbation |
| A06-T06 | Suivi auprès du directeur | Outlook | - | Informer le directeur des décisions |
| A06-T07 | Corrections aux textes/cours | FileMaker | - | Mettre à jour les descriptions |
| A06-T08 | Extraction de la résolution de la SCE | WEB UQAC | - | Imprimer la résolution |
| A06-T09 | Numérisation du dossier après modifications | - | - | Créer une version mise à jour |
| A07-T01 | Inscription à l'ordre du jour de la CET | Outlook | - | Préparer les documents pour la CET |
| A07-T02 | Production d'Avis d'inscription | Word | - | Synthétiser le dossier |
| A07-T03 | Mise en page de l'Avis | Word | - | Formater le document |
| A07-T04 | Envoi du dossier à la CET | Outlook | - | Transmettre les documents |
| A07-T05 | Tenue de la CET | - | - | Présenter et obtenir l'approbation |
| A07-T06 | Suivi auprès du directeur | Outlook | - | Informer le directeur des décisions |
| A07-T07 | Corrections aux textes/cours | FileMaker | - | Mettre à jour les descriptions |
| A07-T08 | Extraction de la résolution de la CET | WEB UQAC | - | Imprimer la résolution |
| A07-T09 | Numérisation du dossier après modifications | - | - | Créer une version mise à jour |
| A08-T01 | Préparation fiche synthèse ressources | Word | - | Générer un tableau de ressources |
| A08-T02 | Envoi numérisé de la fiche synthèse | Outlook | - | Transmettre aux instances |
| A08-T03 | Tenue du CODER | - | - | Présenter les demandes de ressources |
| A08-T04 | Tenue de la Régie du recteur | - | - | Vérifier l'approbation des ressources |
| A08-T05 | Réception de l'Avis CODER | Outlook | - | Ajouter le document au dossier |
| A09-T01 | Préparation tableau codification cours | FileMaker | - | Créer un tableau pour la CDD |
| A09-T02 | Envoi du tableau à VRER | Outlook | - | Transmettre les données |
| A09-T03 | Tenue de la CDD | - | - | Assigner les cours aux départements |
| A09-T04 | Réception résolution CDD | Outlook | - | Vérifier l'approbation |
| A09-T05 | Mise à jour banque cours FileMaker | FileMaker | - | Mettre à jour la base de données |
| A10-T01 | Préparation tableau assignation CLARDER | FileMaker/AF_1_5_2 | aef_1_5_2.osq | Créer un tableau pour les CLARDERS |
| A10-T02 | Analyse et assignation des CLARDERS | AEF_1_5_2 | aef_1_5_2.osq | Assigner les codes CLARDER |
| A10-T03 | Envoi du tableau CLARDER au registraire | Outlook | - | Transmettre les données |
| A10-T04 | Validation des assignations CLARDER | AEF_1_5_2 | aef_1_5_2.osq | Valider avec le registraire et le directeur des finances |
| A11-T01 | Inscription à l'ordre du jour du CAD | Outlook | - | Préparer les documents pour le CAD |
| A11-T02 | Production d'Avis d'inscription | Word | - | Synthétiser le dossier |
| A11-T03 | Mise en page de l'Avis | Word | - | Formater le document |
| A11-T04 | Envoi à VRER pour validation | Outlook | - | Transmettre les documents |
| A11-T05 | Révision par VRER | Word | - | Valider le dossier |
| A11-T06 | Envoi numérisé du dossier au Secrétaire Général | Outlook | - | Préparer la présentation au CAD |
| A11-T07 | Envoi nouveau dossier si nécessaire | Outlook | - | Transmettre les modifications |
| A11-T08 | Tenue du CAD | - | - | Présenter et obtenir l'approbation finale |
| A11-T09 | Extraction de la résolution du CAD | WEB UQAC | - | Imprimer la résolution |
| A12-T01 | Envoi du dossier à la DER | Outlook | - | Informer le siège social |
| A12-T02 | Réception de l'avis d'accusé réception | Outlook | - | Vérifier la validation |
| A12-T03 | Suivi des demandes de précisions | Outlook | - | Corriger les points soulevés |
| A12-T04 | Réception fiche attribution code programme | Outlook | - | Ajouter le nouveau code au dossier |
| A13-T01 | Mise à jour cours dans banque officielle | AEF_1_3_1 | aef_1_3_1.osq | Mettre à jour les cours |
| A13-T02 | Mise à jour programme dans banque officielle | AEF_1_1_1 | aef_1_1_1.osq | Mettre à jour le programme |
| A13-T03 | Informatisation des CLARDERS | AEF_1_5_1 | aef_1_5_1.osq | Assigner les codes CLARDER |
| A13-T04 | Ouverture du programme aux admissions | AEF_1_1_1 | aef_1_1_1.osq | Activer la nouvelle version ou code |
| A13-T05 | Production du programme sur le WEB | AEF_1_1_3_5 | aef_1_1_3_5.osq | Publier le programme |
| A13-T06 | Transfert du programme sur le WWW | AEF_1_1_3_8 | aef_1_1_3_8.osq | Déployer sur le site web |
| A13-T07 | Suivi des modifications dans les cours partagés | AEF_1_1_1 | aef_1_1_1.osq | Mettre à jour les cours associés |
| A14-T01 | Préparation du bilan global (cours) | FileMaker | - | Créer un état des cours |
| A14-T02 | Envoi du bilan aux directeurs | Outlook | - | Informer les parties prenantes |
| A14-T03 | Avis au Bureau du registraire | Outlook | - | Informer le registraire |
| A14-T04 | Avis au directeur pour vérification | Outlook | - | Vérifier la version finale sur le WEB |

## 4. Search keys used (content-based)

**Entities / concepts:**  
- Révision de programme, modification majeure, ÉPP, CLARDER, RG2, RG3, banque des cours, banque des programmes, CDD, CODER, SCE, CET, CAD.

**Fields / codes / classifications:**  
- Code programme, code cours, CLARDER, RG2, RG3, EQE (exigences de qualification pour l'enseignement), type de programme (grade/formation courte).

**Screens / functions named in doc:**  
- AEF_1_1_1 (mise à jour programmes), AEF_1_3_2 (recherche cours), aef_1_5_2.osq (CLARDER), AEF_1_1_3_5 (production programme sur le WEB), AEF_1_1_3_8 (transfert sur WWW).

**Web paths named in doc:**  
- programmes/liste_cours.html, programmes/liste_prog.html.

**Synonyms / false friends to avoid:**  
- "Révision" ≠ "Modification mineure", "CLARDER" ≠ "Code de cours", "RG2/RG3" ≠ "Règlement interne".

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
| A01-T01 | Word | Utilisé pour la rédaction de documents, pas lié à un système informatique |
| A04-T02 | Outlook | Communication via courriel, non liée à une fonction SIGARE |
| A05-T01 | Paper | Réunion physique, sans lien avec un artefact informatique |

## 8. Gaps & risks

- Steps with **no** code evidence:  
  - A04-T02 (réception commentaires via courriel), A05-T01 (tenue du conseil de module/unité/comité).
  
- Doc cites artefact **not found** in repo:  
  - aef_1_3_1.osq (mise à jour cours) – mentionné dans le document mais non trouvé dans le dépôt.

- Ambiguous matches needing SME:  
  - A02-T05 (AEF_1_3_2) pourrait être lié à d'autres fonctions de recherche, nécessite validation par un expert.

- Possible stale doc (process changed, e.g. abolished steps):  
  - Mention de l'abolition de la phase CODER en février 2013 – doit être vérifié si cette étape est encore active.

## 9. Rejected candidates

| Candidate | Why rejected |
|---|---|
| | title/code similarity only / wrong domain / no behavioral overlap |

## 10. Open questions for validation

1. Est-ce que l'abolition du CODER en février 2013 affecte les étapes A08-T01 à A08-T05 ?
2. Pourquoi aef_1_3_1.osq n'est-il pas trouvé dans le dépôt, alors qu'il est mentionné dans la tâche A13-T01 ?
3. Quel est le lien exact entre AEF_1_1_3_8.osq et la tâche A13-T06 (transfert sur le WWW) ?

## 11. Next actions

- [ ] SME review of `à valider` rows  
- [ ] Confirm missing artefacts (ex: aef_1_3_1.osq, aef_1_5_1.osq)  
- [ ] Update ARCHITECTURE / glossaire if new modules found
