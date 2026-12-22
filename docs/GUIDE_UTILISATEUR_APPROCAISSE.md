# Guide Utilisateur — Module Gestion Approcaisse

**Plateforme :** Portail de Gestion Intégrée **LUBITECHSARL**  
**Module :** **Gestion Approcaisse**  
**Public :** Caissiers, comptables, personnel administratif et administrateurs

---

## 1. Présentation générale & Organisation du module

Le module **Gestion Approcaisse** regroupe l’ensemble des opérations de trésorerie de LUBITECHSARL :

- **Approvisionnement Caisse** (point d’entrée unique : retrait bancaire avec banque et numéro de chèque, fonds propres, paiement client lié à une proforma, autre entrée ou transfert entre caisses) ;
- **Sorties de caisse** classées par catégorie de dépense ;
- **Suivi des soldes** de chaque caisse en temps réel ;
- **Historique / Journal de caisse** filtrable par période et exportable en **PDF**.

> **Formule du solde :** `Solde = Solde initial + Total Approcaisse (Entrées) − Total des sorties`

### Sous-menus disponibles

| Sous-menu | Rôle principal |
| :--- | :--- |
| **Tableau de bord Caisse** | Synthèse des entrées, sorties, solde global, gestion des caisses, formulaire de sortie et historique récent. |
| **Approvisionnement Caisse** | Formulaire unique pour toutes les entrées d’argent en caisse + historique détaillé (avec *Banque / N° Chèque*). |
| **Sorties de caisse** | Accès direct au formulaire de saisie des dépenses et sorties de caisse. |
| **Historique / Journal de caisse** | Journal complet filtrable par dates et caisse, graphique des 6 derniers mois et export PDF. |
| **Solde de caisse** | Vue détaillée de chaque caisse, création, renommage, activation/désactivation et gestion des catégories. |
| **? Guide** | Accès direct au guide utilisateur intégré avec téléchargement PDF. |

---

## 2. Enregistrer un Approvisionnement Caisse (Entrée d’argent)

Ouvrez **Gestion Approcaisse → Approvisionnement Caisse** :

1. **Source \*** :
   - **Approvisionnement (Banque / Fonds propre)** : alimentation de la caisse depuis un compte bancaire ou des fonds propres.
   - **Paiement Client (Proforma)** : affiche le champ **Proforma liée \*** et préremplit automatiquement le montant TTC de la proforma choisie.
   - **Autre Entrée** : remboursement ou encaissement divers.
   - **Transfert entre caisses** : affiche la **Caisse source \*** pour virer des fonds vers la **Caisse destination \***.
2. **Caisse destination \*** et **Date \*** : utilisez les raccourcis **← -1 jour**, **Hier**, **Aujourd’hui**, **+1 jour →** si vous saisissez une opération d’un jour passé.
3. **Montant (FCFA) \*** et **Mode de paiement \*** : `Espèces`, `Mobile Money`, `Virement` ou `Chèque`.
4. **Banque de retrait** et **Numéro de chèque** : pour tout retrait bancaire servant à approvisionner la caisse (ex. *SGBCI*, *BICICI*, *NSIA Banque* et `CHQ-0045892`).
5. **Motif** et **Reçu par** : précisez l’objet et la personne ayant reçu les fonds, puis cliquez sur **Enregistrer l’approvisionnement**.

---

## 3. Enregistrer une Sortie de caisse

Ouvrez **Gestion Approcaisse → Sorties de caisse** :

1. Sélectionnez la **Caisse \*** active à débiter et la **Catégorie de sortie \***.
2. Renseignez le **Montant (FCFA) \***, le **Mode de paiement** et la **Date \*** (rétrodatable).
3. Ajoutez un **Motif** précis, puis cliquez sur **Enregistrer la sortie**.

Pour créer ou modifier les catégories de dépenses, cliquez sur **Gérer les catégories** dans le panneau *Solde de caisse — Mes caisses*.

---

## 4. Gérer les Caisses & Soldes

- **Créer une caisse** : dans le panneau **Solde de caisse — Mes caisses**, saisissez le nom (ex. `Caisse Espèces`) et le **Solde initial (FCFA)**, puis cliquez sur **Créer la caisse**.
- **Renommer / Désactiver / Supprimer** : utilisez les boutons sur la carte de chaque caisse (selon vos autorisations).

---

## 5. Historique / Journal de caisse & Export PDF

Ouvrez **Gestion Approcaisse → Historique / Journal de caisse** :

1. Filtrez par période (**Du** / **Au**) et par **Caisse**, puis cliquez sur **Filtrer**.
2. Consultez les totaux de la période, le graphique d’évolution sur **6 mois**, le **Journal de caisse (Entrées & Sorties)** avec la colonne **Source** et le tableau des **Approvisionnements et transferts** (*Banque / N° Chèque*).
3. Cliquez sur **↓ Exporter le rapport PDF** pour télécharger le rapport officiel imprimable.

---

## 6. Questions fréquentes & Dépannage rapide

| Situation | Solution |
| :--- | :--- |
| **Où est passé le menu « Entrées de caisse » ?** | Il a été fusionné avec **Approvisionnement Caisse**, qui centralise désormais toutes les entrées selon la *Source* choisie. |
| **Où indiquer la banque et le numéro de chèque ?** | Dans le formulaire **Approvisionnement Caisse**, remplissez *Banque de retrait* et *Numéro de chèque* ; ils figurent ensuite dans l’historique et le rapport PDF. |
| **Rattraper une saisie d’hier ou de la semaine passée** | Modifiez le champ **Date** ou utilisez les boutons **← -1 jour** / **Hier** avant de valider. |
| **Un sous-menu Approcaisse n’est pas visible** | Demandez à l’administrateur d’activer vos droits dans **Admin → Autorisations / Droits d’accès**. |
