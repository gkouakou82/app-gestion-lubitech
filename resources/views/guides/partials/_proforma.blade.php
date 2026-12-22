<div class="guide-section">
    <h2>1. Présentation générale &amp; Tableau de bord Proforma</h2>
    <p>
        Le module <strong>Devis</strong> est centralisé dans l’espace <strong>Gestion de Proforma</strong> du menu principal.
        Il couvre tout le cycle commercial : fiche client, facture proforma numérotée automatiquement (<code>FPjjmmaa-XX</code>),
        vérification du stock en temps réel, bon de commande (<code>BC</code>), bon de livraison (<code>BL</code>), fournisseurs, encaissement en caisse et sortie de stock automatique.
    </p>
    @if($src = $guideImage('proforma_dashboard.png'))
        <figure class="guide-figure">
            <img src="{{ $src }}" alt="Tableau de bord Proforma">
            <figcaption>Capture 1 — Tableau de bord Proforma : indicateurs clés, 5 dernières proformas et raccourcis rapides.</figcaption>
        </figure>
    @endif
    <table class="guide-table">
        <thead>
            <tr>
                <th>Sous-menu</th>
                <th>Rôle principal</th>
            </tr>
        </thead>
        <tbody>
            <tr><td><strong>Tableau de bord Proforma</strong></td><td>KPI (total proformas, montant HT, Brouillon / Validée / Payée), 5 dernières proformas et raccourcis rapides.</td></tr>
            <tr><td><strong>Nouvelle Proforma</strong></td><td>Saisie d’une nouvelle facture proforma avec calculs automatiques HT, TVA 18 % et TTC.</td></tr>
            <tr><td><strong>Liste des Proformas</strong></td><td>Recherche, filtres, consultation, modification, duplication, aperçu exact, impression et export PDF.</td></tr>
            <tr><td><strong>Bons de commande</strong></td><td>Création et suivi des bons de commande (<code>BCjjmmaa-XX</code>), manuellement ou en 1 clic depuis une proforma.</td></tr>
            <tr><td><strong>Bons de livraison</strong></td><td>Création et suivi des bons de livraison (<code>BLjjmmaa-XX</code>) avec quantités livrées et signatures.</td></tr>
            <tr><td><strong>Clients &amp; Produits / Fournisseurs</strong></td><td>Répertoire clients, catalogue produits et accès direct aux 42 fournisseurs par domaine d’activité.</td></tr>
        </tbody>
    </table>
</div>

<div class="guide-section">
    <h2>2. Créer ou modifier une Facture Proforma</h2>
    <ol class="guide-steps">
        <li><strong>Informations générales &amp; Date :</strong> choisissez le <strong>Client</strong> et la <strong>Date</strong>. Pour une saisie rétroactive, utilisez les boutons <strong>← -1 jour</strong>, <strong>Hier</strong>, <strong>Aujourd’hui</strong> ou sélectionnez directement une date antérieure.</li>
        <li><strong>Suivi de l’affaire &amp; conditions commerciales :</strong> renseignez <em>Affaire suivie par</em>, téléphone, fax, e-mail, <em>Notre n° de compte</em>, <em>Réf. DDP</em>, <strong>Mode de paiement</strong>, <strong>Délai de livraison</strong>, <strong>Validité de l’offre</strong> et <strong>TVA (%)</strong> (18 % par défaut).</li>
        <li><strong>Lignes &amp; Liaison Stock en temps réel :</strong> cliquez sur <strong>＋ Ajouter une ligne</strong>. Sélectionnez un <strong>Article Stock (temps réel)</strong>, un article du <strong>Catalogue</strong> ou une ligne libre. Les totaux HT, TVA et TTC sont recalculés automatiquement.</li>
        <li><strong>Enregistrer :</strong> la proforma est créée au statut <strong>Brouillon</strong> avec un numéro unique <code>FPjjmmaa-XX</code>.</li>
    </ol>
    @if($src = $guideImage('proforma_create.png'))
        <figure class="guide-figure">
            <img src="{{ $src }}" alt="Formulaire Nouvelle Facture Proforma">
            <figcaption>Capture 2 — Formulaire Nouvelle Facture Proforma : suivi de l’affaire, date rétrodatable et lignes liées au stock.</figcaption>
        </figure>
    @endif
    <div class="guide-callout guide-callout-warn">
        <strong>Blocage automatique si stock vide ou insuffisant :</strong> lorsqu’une ligne est liée à un article du stock en rupture (<code>0</code>) ou dont le stock disponible est inférieur à la quantité demandée, la plateforme affiche une alerte rouge et <strong>empêche la facturation</strong> tant que le stock n’est pas réapprovisionné.
    </div>
</div>

<div class="guide-section">
    <h2>3. Liste des Proformas, Impression, PDF &amp; Duplication</h2>
    <p>Depuis <strong>Liste des Proformas</strong>, recherchez vos documents, filtrez par statut et ouvrez une fiche pour accéder aux boutons :</p>
    <ul>
        <li><strong>👁 Aperçu exact :</strong> affiche le modèle officiel LUBITECH (logo, coordonnées <em>PLATEAU DOKUI CITE FOREST</em>, bandeau bleu <code>#0A2A5E</code>, bloc CLIENT 2 colonnes, tableau <em>Position | Description | Qté | Unité | P.U HT | Total HT</em>).</li>
        <li><strong>🖨 Imprimer / ↓ Imprimer / Exporter PDF :</strong> lance l’impression directe ou télécharge le PDF officiel.</li>
        <li><strong>⧉ Dupliquer :</strong> crée immédiatement une copie en <strong>Brouillon</strong> avec un nouveau numéro <code>FP...</code>.</li>
    </ul>
    @if($src = $guideImage('proforma_list.png'))
        <figure class="guide-figure">
            <img src="{{ $src }}" alt="Liste des Proformas">
            <figcaption>Capture 3 — Liste des Factures Proforma avec suivi des statuts et actions rapides.</figcaption>
        </figure>
    @endif
</div>

<div class="guide-section">
    <h2>4. Statuts, Encaissement &amp; Sortie de stock automatique</h2>
    <p>Dans le panneau <strong>Statut de la proforma</strong>, faites évoluer le document : <strong>Brouillon → Envoyé → Accepté</strong> (ou <em>Refusé</em>).</p>
    <p>Dès qu’une proforma est au statut <strong>Accepté</strong>, le formulaire <strong>Ajouter en entrée de caisse</strong> apparaît : choisissez la <strong>Caisse</strong>, le <strong>Mode de paiement</strong> et la <strong>Date d’encaissement</strong> (rétrodatable), puis validez.</p>
    <div class="guide-callout guide-callout-info">
        <strong>Automatismes à l’encaissement :</strong> la plateforme enregistre automatiquement l’entrée en caisse du montant TTC, génère un <strong>Bon de sortie de stock validé (<code>BS-...</code>)</strong> pour tous les articles liés au stock et déduit les quantités disponibles en temps réel.
    </div>
</div>

<div class="guide-section">
    <h2>5. Bons de commande (BC), Bons de livraison (BL) &amp; Fournisseurs</h2>
    <ul>
        <li><strong>Bon de commande (<code>BCjjmmaa-XX</code>) :</strong> cliquez sur <strong>→ Bon de commande</strong> depuis une proforma ou créez-en un manuellement. Renseignez le champ <strong>Fournisseur</strong> (auto-complété), suivez les statuts et exportez le PDF.</li>
        <li><strong>Bon de livraison (<code>BLjjmmaa-XX</code>) :</strong> cliquez sur <strong>→ Bon de livraison</strong> depuis une proforma ou un bon de commande. Suivez les quantités commandées vs livrées et imprimez le PDF muni des blocs de signatures.</li>
        <li><strong>Fournisseurs :</strong> consultez et filtrez les 42 fournisseurs par domaine d’activité (<em>Quincaillerie, Ferraille, Tuyauterie, Roulements, EPI, Matériel Électrique…</em>).</li>
    </ul>
    @if($src = $guideImage('proforma_orders.png'))
        <figure class="guide-figure">
            <img src="{{ $src }}" alt="Bons de commande">
            <figcaption>Capture 4 — Suivi des Bons de commande liés aux Factures Proforma.</figcaption>
        </figure>
    @endif
    @if($src = $guideImage('proforma_suppliers.png'))
        <figure class="guide-figure">
            <img src="{{ $src }}" alt="Répertoire des Fournisseurs">
            <figcaption>Capture 5 — Répertoire complet des fournisseurs filtrable par domaine d’activité.</figcaption>
        </figure>
    @endif
</div>

<div class="guide-section">
    <h2>6. Dépannage rapide</h2>
    <table class="guide-table">
        <thead>
            <tr>
                <th>Situation</th>
                <th>Solution</th>
            </tr>
        </thead>
        <tbody>
            <tr><td><strong>Facturation bloquée : stock vide ou insuffisant</strong></td><td>Enregistrez et validez une <em>Entrée de stock</em> dans <strong>Gestion de stock</strong> pour cet article, puis réessayez.</td></tr>
            <tr><td><strong>Bouton Modifier ou Supprimer absent</strong></td><td>La proforma n’est plus en <em>Brouillon</em> ou votre compte n’a pas ce droit. Utilisez <strong>Dupliquer</strong> pour créer une nouvelle version.</td></tr>
            <tr><td><strong>Sous-menu manquant dans la barre</strong></td><td>L’administrateur doit cocher le droit <strong>Voir</strong> correspondant dans <em>Admin → Autorisations / Droits d’accès</em>.</td></tr>
            <tr><td><strong>Saisie d’un document d’une date passée</strong></td><td>Utilisez les boutons <strong>← -1 jour</strong> / <strong>Hier</strong> ou sélectionnez directement la date souhaitée.</td></tr>
        </tbody>
    </table>
</div>
