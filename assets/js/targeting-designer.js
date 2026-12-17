/**
 * Popnova – "Ciblage" panel of the visual editor (declared before the editor starts).
 */
(function (root) {
    'use strict';

    var ext = root.BApopupDesignerExtensions = root.BApopupDesignerExtensions || {};
    ext.panels = ext.panels || [];
    var cfg = root.bapopupProTargeting || {};

    var groups = [
        { title: 'Appareils', fields: [
            { type: 'note', html: 'Le popup s’affiche seulement sur les appareils cochés.' },
            { type: 'toggle', key: 'targeting.device_desktop', label: 'Ordinateur' },
            { type: 'toggle', key: 'targeting.device_tablet', label: 'Tablette' },
            { type: 'toggle', key: 'targeting.device_mobile', label: 'Mobile' }
        ] },
        { title: 'Visiteurs', fields: [
            { type: 'select', key: 'targeting.visitor', label: 'Afficher aux', options: [['all', 'Tous les visiteurs'], ['new', 'Nouveaux visiteurs (première visite)'], ['returning', 'Visiteurs qui reviennent']] },
            { type: 'select', key: 'targeting.login', label: 'Connexion', options: [['all', 'Connectés ou non'], ['logged_out', 'Visiteurs non connectés'], ['logged_in', 'Utilisateurs connectés (clients, membres)']] },
            { type: 'range', key: 'targeting.pages_min', label: 'Après ce nombre de pages vues', min: 0, max: 30, unit: '' },
            { type: 'note', html: '0 ou 1 : dès la première page. Par exemple 3 : le popup apparaît à partir de la 3ᵉ page vue pendant la visite.' }
        ] },
        { title: 'Provenance', fields: [
            { type: 'select', key: 'targeting.source', label: 'Visiteurs venant de', options: [['all', 'Partout'], ['search', 'Un moteur de recherche (Google, Bing…)'], ['social', 'Un réseau social (Facebook, Instagram…)'], ['direct', 'Accès direct (lien tapé, favori)'], ['site', 'Un site précis'], ['campaign', 'Un lien de campagne (UTM…)']] },
            { type: 'text', key: 'targeting.source_value', label: 'Adresse du site', placeholder: 'exemple.com', when: function (d) { return d.targeting.source === 'site'; } },
            { type: 'text', key: 'targeting.source_value', label: 'Le lien d’arrivée contient', placeholder: 'utm_source=newsletter', when: function (d) { return d.targeting.source === 'campaign'; } },
            { type: 'note', html: 'La provenance est celle de la première page de la visite.' }
        ] }
    ];

    if (cfg.woocommerce) {
        groups.push({ title: 'WooCommerce', fields: [
            { type: 'select', key: 'targeting.woo_cart', label: 'Panier', options: [['any', 'Peu importe'], ['not_empty', 'Contient des produits'], ['empty', 'Vide']] },
            { type: 'range', key: 'targeting.woo_cart_min', label: 'Montant minimum du panier' + (cfg.currency ? ' (' + cfg.currency + ')' : ''), min: 0, max: 1000, step: 5, unit: '' },
            { type: 'toggle', key: 'targeting.woo_products', label: 'Seulement sur les pages produit' },
            { type: 'text', key: 'targeting.woo_categories', label: 'Seulement dans ces catégories (slugs, séparés par des virgules)', placeholder: 'robes, chaussures' },
            { type: 'note', html: 'Le montant minimum est vérifié par le serveur : si votre site met ses pages en cache, préférez la règle « Contient des produits ».' }
        ] });
    }

    ext.panels.push({
        id: 'targeting',
        before: 'elements',
        content: true,
        label: 'Ciblage',
        icon: 'dashicons-filter',
        title: 'Ciblage avancé',
        intro: 'Choisissez à qui le popup s’affiche. Ces règles s’ajoutent au déclencheur et aux pages choisis dans les réglages du popup.',
        groups: groups
    });
})(window);
