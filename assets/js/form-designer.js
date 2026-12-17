/**
 * Popnova – "Formulaire" panel of the visual editor.
 * Declared before the editor starts (it reads window.BApopupDesignerExtensions when the page is ready).
 */
(function (root) {
    'use strict';

    var ext = root.BApopupDesignerExtensions = root.BApopupDesignerExtensions || {};
    ext.panels = ext.panels || [];
    ext.elementLabels = ext.elementLabels || [];

    var shown = function (d) { return !!(d.form && d.form.show); };
    var lists = root.bapopupProLists || { options: [['', 'Liste par défaut']], settings: '' };
    var withName = function (d) { return shown(d) && d.form.fields === 'name_email'; };

    ext.elementLabels.push(['form', 'Formulaire d’inscription', shown]);

    /** Settings of the 3 extra field slots: each one's details appear once it is turned on. */
    function extraFields() {
        var out = [{ type: 'note', html: 'Jusqu’à 3 champs en plus de l’email : téléphone, entreprise, liste de choix, case à cocher…' }];
        [1, 2, 3].forEach(function (n) {
            var k = 'form.field' + n + '_';
            var on = function (d) { return shown(d) && !!d.form['field' + n + '_show']; };
            out.push(
                { type: 'toggle', key: k + 'show', label: 'Champ ' + n },
                { type: 'select', key: k + 'type', label: 'Type', when: on, options: [['text', 'Texte'], ['tel', 'Téléphone'], ['number', 'Nombre'], ['select', 'Liste de choix'], ['checkbox', 'Case à cocher']] },
                { type: 'text', key: k + 'label', label: 'Texte affiché', when: on },
                { type: 'text', key: k + 'options', label: 'Choix proposés (séparés par des virgules)', placeholder: 'Promotions, Nouveautés, Conseils', when: function (d) { return on(d) && d.form['field' + n + '_type'] === 'select'; } },
                { type: 'toggle', key: k + 'required', label: 'Obligatoire', when: on },
                { type: 'text', key: k + 'tag', label: 'Nom du champ dans votre outil d’emailing', placeholder: 'PHONE', when: on }
            );
        });
        out.push({ type: 'note', html: 'Nom du champ : le « merge tag » dans Mailchimp (ex. PHONE), l’attribut dans Brevo (ex. SMS), la clé du champ dans MailerLite (ex. phone). Créez le champ dans votre outil s’il n’existe pas : sinon le contact est envoyé sans cette information, qui reste visible dans Inscrits.' });
        return out;
    }

    ext.panels.push({
        id: 'form',
        before: 'elements',
        content: true,
        label: 'Formulaire',
        icon: 'dashicons-email-alt',
        title: 'Formulaire d’inscription',
        intro: 'Collectez des adresses email directement dans le popup. Les inscrits sont listés dans Popnova › Inscrits.',
        groups: [
            { title: 'Formulaire', fields: [
                { type: 'toggle', key: 'form.show', label: 'Afficher le formulaire' },
                { type: 'segmented', key: 'form.fields', label: 'Champs demandés', options: [['email', 'Email'], ['name_email', 'Prénom + email']], when: shown },
                { type: 'text', key: 'form.name_placeholder', label: 'Texte du champ prénom', when: withName },
                { type: 'text', key: 'form.email_placeholder', label: 'Texte du champ email', when: shown },
                { type: 'text', key: 'form.button_text', label: 'Texte du bouton', when: shown },
                { type: 'segmented', key: 'form.layout', label: 'Disposition', options: [['inline', 'Sur une ligne'], ['stacked', 'Empilée']], when: shown },
                { type: 'note', html: 'Le bouton du formulaire reprend le style des boutons d’action (panneau Boutons).', when: shown }
            ] },
            { title: 'Champs supplémentaires', when: shown, fields: extraFields() },
            { title: 'Destination', when: shown, fields: [
                { type: 'select', key: 'form.list', label: 'Envoyer les inscrits vers', options: lists.options },
                { type: 'note', html: 'Les inscrits restent toujours listés dans Popnova › Inscrits.' +
                    (lists.settings ? ' <a href="' + lists.settings + '">Connecter Mailchimp, Brevo ou MailerLite</a>' : '') }
            ] },
            { title: 'Consentement (RGPD)', when: shown, fields: [
                { type: 'toggle', key: 'form.consent_show', label: 'Case à cocher obligatoire' },
                { type: 'text', key: 'form.consent_text', label: 'Texte de la case', when: function (d) { return shown(d) && d.form.consent_show; } }
            ] },
            { title: 'Après l’inscription', when: shown, fields: [
                { type: 'text', key: 'form.success_text', label: 'Message de confirmation' },
                { type: 'select', key: 'form.after_success', label: 'Ensuite', options: [['message', 'Laisser le message affiché'], ['close', 'Fermer le popup'], ['redirect', 'Ouvrir une page']] },
                { type: 'range', key: 'form.close_delay', label: 'Fermer après', min: 1, max: 30, unit: 's', when: function (d) { return shown(d) && d.form.after_success === 'close'; } },
                { type: 'text', key: 'form.redirect_url', label: 'Adresse de la page', placeholder: 'https://', when: function (d) { return shown(d) && d.form.after_success === 'redirect'; } },
                { type: 'note', html: 'Un visiteur inscrit ne revoit plus ce popup.' }
            ] },
            { title: 'Style des champs', when: shown, fields: [
                { type: 'color', key: 'form.input_bg', label: 'Fond' },
                { type: 'color', key: 'form.input_color', label: 'Texte' },
                { type: 'color', key: 'form.input_border', label: 'Bordure' },
                { type: 'range', key: 'form.input_radius', label: 'Arrondi', min: 0, max: 40, unit: 'px' }
            ] }
        ]
    });
})(window);
