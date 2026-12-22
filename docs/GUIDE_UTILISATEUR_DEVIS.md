# Guide Utilisateur — Module Devis (Gestion de Proforma)

**Plateforme :** Portail de Gestion Intégrée **LUBITECHSARL**  
**Module :** **Gestion de Proforma** (anciennement *Devis*)  
**Public :** Commerciaux, vendeurs, personnel administratif et administrateurs

---

## 1. Présentation générale & Accès

Le module **Devis** est centralisé dans l’espace **Gestion de Proforma** du menu principal. Il couvre l’ensemble du cycle commercial : de la création de la fiche client et de la facture proforma jusqu’au bon de commande, au bon de livraison, à la déduction automatique du stock et à l’encaissement en caisse.

### Se connecter à la plateforme

1. Ouvrez la page de connexion (`/connexion`).
2. Saisissez uniquement l’identifiant de votre adresse professionnelle (ex. `sales` ou `fanta.djebi`) : le domaine **`@lubitech-ci.com`** est complété automatiquement.
3. Entrez votre mot de passe et cliquez sur **Connexion**.

> **Remarque :** Lors de la première connexion avec le mot de passe initial, la plateforme vous demande obligatoirement de définir un nouveau mot de passe personnel. Vous pouvez également ouvrir plusieurs comptes sur le même ordinateur sans déconnecter vos autres onglets grâce au sélecteur de compte en haut à droite.

### Structure du menu « Gestion de Proforma »

Cliquez sur **Gestion de Proforma** dans la barre supérieure pour afficher les sous-menus disponibles selon vos droits :

| Sous-menu | Rôle principal |
| :--- | :--- |
| **Tableau de bord Proforma** | Vue synthétique : nombre de proformas, montants HT/TTC, répartition par statut et 5 dernières proformas. |
| **Nouvelle Proforma** | Création rapide d’une nouvelle facture proforma numérotée automatiquement (`FPjjmmaa-XX`). |
| **Liste des Proformas** | Recherche, filtrage, consultation, modification, duplication, impression et suivi des statuts. |
| **Bons de commande** | Création et suivi des bons de commande (`BCjjmmaa-XX`), manuellement ou en 1 clic depuis une proforma. |
| **Bons de livraison** | Création et suivi des bons de livraison (`BLjjmmaa-XX`), avec suivi des quantités livrées et signatures. |
| **Clients** | Répertoire complet des clients (entreprise, contact, pays, téléphone, e-mail). |
| **Produits / Articles** | Catalogue des produits et prestations récurrents utilisés dans les proformas. |
| **Droits d’accès** *(Admin)* | Gestion rapide des permissions sur les sous-menus du module Proforma. |

---

## 2. Vue d’ensemble du cycle commercial

1. **Fiche Client** → 2. **Facture Proforma (`FP`)** → 3. **Envoi & Validation client**  
   - → 4. **Bon de commande (`BC`)** → 5. **Bon de livraison (`BL`)**  
   - → 6. **Encaissement en Caisse** → 7. **Bon de sortie de stock automatique (`BS`)**

---

## 3. Tableau de bord Proforma

Accessible en cliquant sur **Gestion de Proforma** (ou **Tableau de bord Proforma**), il présente :

- **Indicateurs clés (KPI)** : nombre total de proformas, montant total HT, répartition **Brouillon / Validée (Acceptée) / Payée (Encaissée)**.
- **5 dernières proformas** : accès direct au détail de chaque document récent.
- **Raccourcis rapides** : boutons **+ Nouveau Client** et **+ Nouvelle Proforma** pour démarrer sans changer de page.

---

## 4. Gérer les Clients et les Produits / Articles

### Clients

Avant d’établir une proforma pour un nouveau client :

1. Ouvrez **Gestion de Proforma → Clients** et cliquez sur **+ Nouveau client**.
2. Renseignez les informations qui apparaîtront dans le bloc **CLIENT** de la proforma :
   - **Nom et prénom** (interlocuteur / contact)
   - **Entreprise**
   - **Pays**
   - **Téléphone** et **E-mail**
3. Enregistrez la fiche. Le client est immédiatement sélectionnable dans les proformas, bons de commande, bons de livraison et visites clients.

### Produits / Articles (catalogue)

1. Ouvrez **Gestion de Proforma → Produits / Articles**.
2. Créez vos prestations ou articles fréquents avec leur **désignation** et leur **prix unitaire HT** afin de préremplir vos lignes de proforma en un clic.

> **Conseil :** Pour les marchandises suivies physiquement en entrepôt, sélectionnez directement un **Article Stock (temps réel)** dans le formulaire de proforma afin de bénéficier du contrôle de rupture et de la sortie de stock automatique.

---

## 5. Créer ou modifier une Facture Proforma

Ouvrez **Gestion de Proforma → Nouvelle Proforma**.

### Étape 1 — Informations générales et date

- **Numéro automatique** : généré par le système au format **`FPjjmmaa-XX`** (exemple : `FP281026-02`).
- **Client \*** : sélectionnez le client dans la liste déroulante.
- **Date \*** : définie par défaut à la date du jour. Si vous saisissez un document avec retard, utilisez les raccourcis de saisie rétroactive situés sous le champ date (**← -1 jour**, **Hier**, **Aujourd’hui**, **+1 jour →**) ou sélectionnez directement une date antérieure.
- **Votre référence (Référence client)** : référence de la demande de prix / RFQ du client (ex. `RFQ-FAB YOP-ADM-COLIS FIN D'ANNEE FLT`).

### Étape 2 — Suivi de l’affaire & conditions commerciales

Renseignez les champs qui alimenteront l’en-tête officiel LUBITECH :

| Champ | Exemple / Valeur par défaut |
| :--- | :--- |
| **Affaire suivie par** | `ROSE-MONDE OULAI` |
| **Téléphone suivi** / **Fax suivi** / **E-mail suivi** | Coordonnées du commercial en charge |
| **Notre n° de compte** / **Réf. DDP** | Références internes facultatives |
| **Mode de paiement** | `Virement`, `Espèces`, `Mobile Money` ou `Chèque` |
| **Délai de livraison** | `Disponible sauf vente` (modifiable) |
| **Validité de l’offre** | `1 mois` (modifiable) |
| **TVA (%) \*** | `18` par défaut (modifiable si exonéré : `0`) |
| **Date d’échéance** | Facultative |

### Étape 3 — Ajouter les lignes et lier le stock en temps réel

Cliquez sur **＋ Ajouter une ligne** pour ajouter autant de postes que nécessaire. Chaque ligne comporte :

1. **Pos.** : numéro de position (1, 2, 3…).
2. **Article Stock (temps réel)** : choisissez un article du stock pour activer le contrôle en temps réel, ou laissez **Hors stock (prestation)** pour un service.
3. **Catalogue** : optionnel, pour préremplir depuis le catalogue Produits / Articles.
4. **Description \*** : libellé affiché sur la facture proforma.
5. **Qté \*** et **Unité** : quantité et unité (`PCE`, `LOT`, `L`, `KG`, `CARTON`, etc.).
6. **PU HT \*** : prix unitaire hors taxes en FCFA.
7. **Total HT** : calculé automatiquement (`Qté × PU HT`), tout comme le **Total HT**, la **TVA 18 %** et le **Total TTC** en bas du formulaire.

> **Attention — Blocage automatique en cas de stock vide ou insuffisant :**  
> Si vous sélectionnez un article lié au stock dont la quantité disponible est égale à **0 (RUPTURE)** ou inférieure à la quantité demandée, un bandeau rouge d’alerte s’affiche immédiatement et la plateforme **bloque l’enregistrement, l’acceptation et la facturation** de la proforma tant que le stock n’est pas réapprovisionné.

### Étape 4 — Enregistrer

Cliquez sur le bouton d’enregistrement en bas du formulaire. La proforma est créée au statut **Brouillon** et s’ouvre sur sa fiche détaillée.

---

## 6. Consulter, Imprimer, Exporter en PDF et Dupliquer

Sur la page de détail d’une facture proforma (**Liste des Proformas → cliquer sur un numéro**), plusieurs actions sont disponibles en haut à droite :

- **👁 Aperçu exact** : ouvre dans un nouvel onglet la mise en page officielle LUBITECH (logo, coordonnées `PLATEAU DOKUI CITE FOREST`, bandeau bleu `#0A2A5E`, tableau CLIENT 2 colonnes, tableau `Position | Description | Qté | Unité | P.U HT | Total HT`, totaux HT / TVA 18 % / TTC).
- **🖨 Imprimer** : lance l’impression directe depuis le navigateur.
- **↓ Imprimer / Exporter PDF** : télécharge le fichier PDF officiel prêt à être envoyé au client par e-mail ou WhatsApp.
- **⧉ Dupliquer** : crée instantanément une copie en **Brouillon** avec un nouveau numéro `FP...` — idéal pour préparer rapidement une offre similaire pour un autre client.
- **Modifier la proforma** / **Supprimer** : accessibles dans le panneau **Actions** tant que la proforma est au statut **Brouillon** (selon vos droits).

---

## 7. Cycle des statuts, Encaissement & Sortie de stock automatique

### Faire évoluer le statut de la proforma

Dans le panneau **Statut de la proforma** (en bas de la fiche), choisissez le statut et cliquez sur **Mettre à jour** :

| Statut | Signification |
| :--- | :--- |
| **Brouillon** | Proforma en cours de rédaction : modifiable et supprimable. |
| **Envoyé** | Proforma transmise au client en attente de retour. |
| **Accepté** | Offre validée par le client : le formulaire d’encaissement en caisse devient disponible. |
| **Refusé** | Offre déclinée par le client (conservée dans l’historique). |

### Encaisser la proforma en caisse

Lorsque la proforma est au statut **Accepté** (et que vous disposez de l’accès Caisse) :

1. Dans le panneau **Statut de la proforma**, sélectionnez :
   - La **Caisse** de destination ;
   - Le **Mode de paiement** (`Espèces`, `Orange Money`, `Wave`, `Banque`, `Autre`) ;
   - La **Date d’encaissement** (avec possibilité de choisir une date passée grâce aux raccourcis de rétrodatation).
2. Vérifiez que le tableau **Liaison Stock (temps réel)** indique **Disponible** pour tous les articles liés.
3. Cliquez sur **Ajouter en entrée de caisse**.

> **À l’encaissement, la plateforme effectue automatiquement :**
> 1. L’enregistrement d’une **entrée de caisse** du montant TTC dans la caisse choisie.
> 2. La génération automatique d’un **Bon de sortie validé (`BS-...`)** et la déduction des quantités du stock disponible pour tous les articles liés au stock.
> 3. L’affichage du lien vers le bon de sortie généré directement dans le panneau **Liaison Stock (temps réel)** de la proforma.

---

## 8. Bons de commande (BC) et Bons de livraison (BL)

### Bons de commande (`BCjjmmaa-XX`)

- **Depuis une proforma (recommandé)** : ouvrez la proforma et cliquez sur **→ Bon de commande**. Toutes les lignes et les informations client sont reprises automatiquement.
- **Création directe** : allez dans **Gestion de Proforma → Bons de commande → + Nouveau bon de commande**.
- **Champs clés** : **Client**, **Fournisseur** (avec auto-complétion des fournisseurs enregistrés), **Date** (rétrodatable), **Référence commande**, **Mode de paiement**, **Délai de livraison** et lignes d’articles.
- **Statuts** : `Brouillon` → `Confirmé` → `En cours` → `Livré` (ou `Annulé`).
- **Actions** : export **PDF**, impression, et conversion en 1 clic vers un bon de livraison via **→ Bon de livraison**.

### Bons de livraison (`BLjjmmaa-XX`)

- **Depuis une proforma ou un bon de commande** : cliquez sur **→ Bon de livraison** pour préremplir le document.
- **Création directe** : allez dans **Gestion de Proforma → Bons de livraison → + Nouveau bon de livraison**.
- **Champs clés** : **Client**, **Fournisseur**, **Date de livraison** (rétrodatable), **Adresse de livraison**, **Livré par**, **Réceptionné par**, ainsi que pour chaque ligne la **Quantité commandée** et la **Quantité livrée** (permet de gérer les livraisons partielles).
- **Statuts** : `En préparation` → `Livraison partielle` → `Livré` (ou `Annulé`).
- **Impression / PDF** : génère un bon de livraison professionnel avec en-tête LUBITECH et **espaces de signatures** (*Livreur* et *Client / Réceptionnaire*).

---

## 9. Droits d’accès et Paramétrage du module

### Matrice des autorisations (Administrateurs)

Dans **Admin → Utilisateurs → Autorisations / Droits d’accès** (ou via le sous-menu **Droits d’accès** du module Proforma), l’administrateur attribue pour chaque utilisateur et chaque sous-menu jusqu’à **5 niveaux de droits** :

- **Voir** : affiche le sous-menu et autorise la consultation (si décoché, le menu disparaît et l’accès direct est bloqué avec *Accès non autorisé*).
- **Créer** : affiche les boutons *Nouveau / Ajouter*.
- **Modifier** : autorise l’édition des documents.
- **Supprimer** : autorise la suppression (réservée par défaut aux comptes administrateurs / `sales@lubitech-ci.com`).
- **Valider** : autorise les validations critiques.

### Paramètres globaux du module Proforma

Dans **Admin → Gestion des modules**, l’administrateur peut personnaliser sans toucher au code :

- Le préfixe de numérotation (`FP`),
- Le taux de TVA par défaut (`18 %`),
- Le délai de livraison, la validité d’offre et le mode de paiement par défaut,
- Les règles de **blocage en cas de stock vide** et de **déduction automatique du stock à la facturation**.

---

## 10. Questions fréquentes & Dépannage rapide

| Situation rencontrée | Cause probable & Solution |
| :--- | :--- |
| **« Facturation bloquée : stock vide ou insuffisant »** | Un article lié au stock sur la proforma n’a plus assez de quantité disponible. Enregistrez d’abord une **Entrée de stock** dans *Gestion de stock → Entrées de stock* (et validez-la), puis revenez sur la proforma. |
| **Le bouton « Modifier » ou « Supprimer » n’apparaît pas** | Soit la proforma n’est plus au statut **Brouillon** (elle a été envoyée, acceptée ou encaissée), soit votre compte ne dispose pas du droit *Modifier* / *Supprimer*. Utilisez **Dupliquer** pour créer une nouvelle version si besoin. |
| **Un sous-menu n’apparaît pas dans ma barre** | Le droit **Voir** pour ce sous-menu n’est pas activé sur votre compte. Demandez à l’administrateur de le cocher dans *Autorisations / Droits d’accès*. |
| **Je dois saisir une proforma datée d’hier ou de la semaine dernière** | Cliquez dans le champ **Date** ou utilisez les boutons **← -1 jour** / **Hier** situés juste en dessous pour renseigner la date réelle de l’opération. |
| **Le client ne figure pas dans la liste déroulante** | Créez d’abord sa fiche dans **Gestion de Proforma → Clients → + Nouveau client**, puis revenez sur le formulaire de proforma. |
