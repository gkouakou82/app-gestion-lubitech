<div class="guide-section">
    <h2>1. Présentation générale &amp; Tableau de bord Caisse</h2>
    <p>
        Le module <strong>Gestion Approcaisse</strong> centralise tous les mouvements financiers des caisses de LUBITECHSARL :
        approvisionnements (retraits bancaires par chèque, fonds propres, paiements clients liés aux proformas, transferts entre caisses),
        sorties de caisse, suivi des soldes en temps réel et édition du journal de caisse en PDF.
    </p>
    <div class="guide-callout guide-callout-info">
        <strong>Formule de calcul du solde :</strong> <code>Solde = Solde initial + Total Approcaisse (Entrées) − Total des sorties</code>.
        Chaque opération validée met à jour instantanément le solde de la caisse concernée.
    </div>
    @if($src = $guideImage('caisse_dashboard.png'))
        <figure class="guide-figure">
            <img src="{{ $src }}" alt="Tableau de bord Caisse, Soldes et Sorties">
            <figcaption>Capture 1 — Tableau de bord Approcaisse : soldes par caisse, gestion des caisses, formulaire de sortie et historique récent.</figcaption>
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
            <tr><td><strong>Tableau de bord Caisse</strong></td><td>Vue globale : Total Approcaisse (Entrées), Total des sorties, Solde global, liste des caisses, formulaire de sortie et historique récent.</td></tr>
            <tr><td><strong>Approvisionnement Caisse</strong></td><td>Point d’entrée <strong>unique</strong> pour toutes les entrées d’argent (banque/chèque, paiement client Proforma, autre entrée ou transfert entre caisses).</td></tr>
            <tr><td><strong>Sorties de caisse</strong></td><td>Accès direct au formulaire d’enregistrement des dépenses et sorties de fonds par catégorie.</td></tr>
            <tr><td><strong>Historique / Journal de caisse</strong></td><td>Journal complet filtrable par période et par caisse, graphique des 6 derniers mois et export PDF officiel.</td></tr>
            <tr><td><strong>Solde de caisse</strong></td><td>Vue détaillée du solde de chaque caisse, création, renommage, activation/désactivation et gestion des catégories.</td></tr>
        </tbody>
    </table>
</div>

<div class="guide-section">
    <h2>2. Enregistrer un Approvisionnement Caisse (Entrée d’argent)</h2>
    <p>Ouvrez <strong>Gestion Approcaisse → Approvisionnement Caisse</strong>. Toutes les entrées de caisse passent par ce formulaire unifié :</p>
    <ol class="guide-steps">
        <li>
            <strong>Choisissez la Source * :</strong>
            <ul>
                <li><strong>Approvisionnement (Banque / Fonds propre) :</strong> retrait bancaire ou apport pour alimenter la caisse.</li>
                <li><strong>Paiement Client (Proforma) :</strong> affiche le champ <strong>Proforma liée *</strong> et préremplit automatiquement le montant TTC de la proforma choisie.</li>
                <li><strong>Autre Entrée :</strong> remboursement, recette diverse ou autre encaissement.</li>
                <li><strong>Transfert entre caisses :</strong> affiche la <strong>Caisse source *</strong> pour transférer des fonds vers la <strong>Caisse destination *</strong>.</li>
            </ul>
        </li>
        <li><strong>Caisse destination * &amp; Date * :</strong> sélectionnez la caisse créditée et la date (avec boutons <strong>← -1 jour</strong>, <strong>Hier</strong>, <strong>Aujourd’hui</strong>, <strong>+1 jour →</strong> pour les saisies rétroactives).</li>
        <li><strong>Montant (FCFA) * &amp; Mode de paiement * :</strong> renseignez le montant et choisissez <em>Espèces</em>, <em>Mobile Money</em>, <em>Virement</em> ou <em>Chèque</em>.</li>
        <li><strong>Banque de retrait &amp; Numéro de chèque :</strong> pour un retrait bancaire destiné à approvisionner la caisse, indiquez la <strong>Banque de retrait</strong> (<em>SGBCI, BICICI, NSIA Banque, Ecobank…</em>) et le <strong>Numéro de chèque</strong> (ex. <code>CHQ-0045892</code>).</li>
        <li><strong>Motif &amp; Reçu par :</strong> précisez le motif et la personne ayant réceptionné les fonds, puis cliquez sur <strong>Enregistrer l’approvisionnement</strong>.</li>
    </ol>
    @if($src = $guideImage('caisse_appro.png'))
        <figure class="guide-figure">
            <img src="{{ $src }}" alt="Formulaire Approvisionnement Caisse">
            <figcaption>Capture 2 — Approvisionnement Caisse : source d’entrée, banque de retrait, numéro de chèque, date rétrodatable et historique.</figcaption>
        </figure>
    @endif
</div>

<div class="guide-section">
    <h2>3. Enregistrer une Sortie de caisse &amp; Gérer les Caisses</h2>
    <p>Ouvrez <strong>Gestion Approcaisse → Sorties de caisse</strong> (ou le bloc <em>Nouvelle sortie de caisse</em> sur le tableau de bord) :</p>
    <ol class="guide-steps">
        <li>Sélectionnez la <strong>Caisse *</strong> active à débiter et la <strong>Catégorie de sortie *</strong> (carburant, fournitures, transport, etc.).</li>
        <li>Indiquez le <strong>Montant (FCFA) *</strong>, le <strong>Mode de paiement</strong>, la <strong>Date *</strong> (rétrodatable) et le <strong>Motif</strong>, puis cliquez sur <strong>Enregistrer la sortie</strong>.</li>
    </ol>
    <div class="guide-callout guide-callout-warn">
        <strong>Astuce catégories :</strong> cliquez sur <strong>Gérer les catégories</strong> (dans le panneau <em>Solde de caisse — Mes caisses</em>) pour créer ou modifier vos catégories de dépenses.
    </div>
</div>

<div class="guide-section">
    <h2>4. Historique / Journal de caisse &amp; Export PDF</h2>
    <p>Ouvrez <strong>Gestion Approcaisse → Historique / Journal de caisse</strong> pour consulter et exporter vos états financiers :</p>
    <ol class="guide-steps">
        <li>Filtrez par période (<strong>Du</strong> / <strong>Au</strong>) et par <strong>Caisse</strong> (ou <em>Toutes les caisses</em>), puis cliquez sur <strong>Filtrer</strong>.</li>
        <li>Analysez les 4 cartes récapitulatives, le graphique d’évolution sur les <strong>6 derniers mois</strong>, le <strong>Journal de caisse</strong> (colonne <strong>Source</strong>) et le tableau des <strong>Approvisionnements et transferts</strong> (<em>Banque / N° Chèque</em>).</li>
        <li>Cliquez sur <strong>↓ Exporter le rapport PDF</strong> pour télécharger le rapport officiel imprimable.</li>
    </ol>
    @if($src = $guideImage('caisse_journal.png'))
        <figure class="guide-figure">
            <img src="{{ $src }}" alt="Historique et Journal de caisse">
            <figcaption>Capture 3 — Historique / Journal de caisse : filtres par période, graphique 6 mois, détail des opérations et export PDF.</figcaption>
        </figure>
    @endif
</div>

<div class="guide-section">
    <h2>5. Dépannage rapide</h2>
    <table class="guide-table">
        <thead>
            <tr>
                <th>Situation</th>
                <th>Solution</th>
            </tr>
        </thead>
        <tbody>
            <tr><td><strong>Je cherche le menu « Entrées de caisse »</strong></td><td>Les entrées et approvisionnements ont été fusionnés : utilisez uniquement <strong>Approvisionnement Caisse</strong> en choisissant la <em>Source</em> adaptée.</td></tr>
            <tr><td><strong>Où saisir le numéro de chèque et la banque ?</strong></td><td>Dans <strong>Approvisionnement Caisse</strong>, remplissez les champs <strong>Banque de retrait</strong> et <strong>Numéro de chèque</strong> ; ils apparaissent ensuite dans l’historique et le rapport PDF.</td></tr>
            <tr><td><strong>Saisir une opération oubliée hier ou avant-hier</strong></td><td>Modifiez le champ <strong>Date</strong> ou cliquez sur <strong>← -1 jour</strong> / <strong>Hier</strong> avant d’enregistrer.</td></tr>
            <tr><td><strong>Impossible d’accéder à un sous-menu Caisse</strong></td><td>Demandez à l’administrateur d’activer les droits dans <strong>Admin → Autorisations / Droits d’accès</strong>.</td></tr>
        </tbody>
    </table>
</div>
