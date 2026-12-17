/**
 * BApopup – template library.
 * Each template is a partial design merged over the defaults (includes/class-design.php).
 */
(function (root) {
    'use strict';

    /**
     * Design of an image-only popup: no badge, title, text, footnote or button, the image fills the frame
     * and gives it its height (the renderer then adds "bap-image-only": no empty padded text block).
     * overrides: partial design merged section by section.
     */
    function imageOnly(overrides) {
        var base = {
            frame: { padding: 0, bg_color: '#ffffff', border_width: 0, shadow: 'strong', height_mode: 'auto' },
            content: { source: 'builder', badge: '', badge_show: false, title_show: false, text_show: false, footnote_show: false },
            image: { position: 'top', fit_frame: true, fit: 'cover', top_height: 0, link_url: '' },
            buttons: { primary_show: false, secondary_show: false },
            close: { position: 'corner-right', bg: '#0f172a', color: '#ffffff', hover_bg: '#ffffff', hover_color: '#0f172a', size: 34, icon_size: 15 }
        };
        Object.keys(overrides || {}).forEach(function (section) {
            base[section] = base[section] || {};
            Object.keys(overrides[section]).forEach(function (key) { base[section][key] = overrides[section][key]; });
        });
        return base;
    }

    root.BApopupTemplates = function (img) {
        img = img || '';

        return [
            {
                id: 'classic',
                name: 'Classique',
                category: 'essentiel',
                description: 'Carte blanche centrée, sobre et efficace.',
                design: {}
            },
            {
                id: 'newsletter-split',
                name: 'Newsletter Split',
                category: 'newsletter',
                description: 'Image à gauche, texte et appel à l’action à droite.',
                design: {
                    layout: { align: 'left', animation: 'slide-up' },
                    frame: { width: 760, padding: 44, radius: 20, font: 'inter' },
                    content: {
                        badge: 'Newsletter', badge_bg: '#ffe4e6', badge_color: '#e11d48',
                        title: 'Restez dans la boucle', title_font: 'inter', title_size: 32, title_weight: '800',
                        text: 'Recevez nos nouveautés, conseils et offres exclusives directement dans votre boîte mail.',
                        footnote: 'Pas de spam. Désinscription en un clic.'
                    },
                    image: { url: img + 'sunset.svg', position: 'left', side_width: 42 },
                    buttons: { primary_text: 'Je m’inscris' },
                    button: { bg: '#e11d48', hover_bg: '#be123c', border_color: '#e11d48', radius: 999, effect: 'lift' },
                    close: { bg: '#ffffff', hover_bg: '#f1f5f9' }
                }
            },
            {
                id: 'flash-promo',
                name: 'Promo Flash',
                category: 'promo',
                description: 'Dégradé vibrant, gros titre et bouton pulsé.',
                design: {
                    layout: { animation: 'zoom' },
                    overlay: { color: '#1e1b4b', opacity: 70, blur: 4 },
                    frame: {
                        width: 520, padding: 48, radius: 28, bg_type: 'gradient',
                        gradient_from: '#7c3aed', gradient_to: '#ec4899', gradient_angle: 135,
                        text_color: '#fdf4ff', shadow: 'strong', font: 'poppins'
                    },
                    content: {
                        badge: 'Offre limitée', badge_bg: '#ffffff', badge_color: '#7c3aed',
                        title: '-30 % sur tout le site', title_font: 'poppins', title_size: 44, title_weight: '800', title_color: '#ffffff',
                        text: 'Seulement pendant 48 h. Utilisez le code <strong>FLASH30</strong> au moment du paiement.'
                    },
                    buttons: { primary_text: 'J’en profite', secondary_show: true, secondary_text: 'Plus tard' },
                    button: {
                        bg: '#ffffff', color: '#7c3aed', hover_bg: '#fdf4ff', hover_color: '#6d28d9',
                        border_color: '#ffffff', radius: 999, font_weight: '700', effect: 'none', idle_effect: 'pulse', secondary_style: 'link',
                        padding_x: 36
                    },
                    close: { bg: 'transparent', color: '#ffffff', hover_bg: '#ffffff', hover_color: '#7c3aed', border_width: 2, border_color: '#ffffff' }
                }
            },
            {
                id: 'minimal',
                name: 'Minimal',
                category: 'essentiel',
                description: 'Noir et blanc, angles droits, typographie serif.',
                design: {
                    layout: { animation: 'fade', align: 'left' },
                    overlay: { color: '#ffffff', opacity: 75, blur: 6 },
                    frame: { width: 480, padding: 48, radius: 0, border_width: 1, border_color: '#111827', shadow: 'none', text_color: '#374151', font: 'georgia' },
                    content: { title: 'Une nouvelle collection', title_font: 'georgia', title_size: 34, title_weight: '400', title_color: '#111827',
                        text: 'Des pièces intemporelles, pensées pour durer. Découvrez-les en avant-première.' },
                    buttons: { primary_text: 'Découvrir' },
                    button: { bg: '#111827', hover_bg: '#000000', border_color: '#111827', radius: 0, transform: 'uppercase', letter_spacing: 15, font_size: 13, effect: 'none' },
                    close: { shape: 'none', icon: 'x-thin', color: '#111827', icon_size: 22, offset: 12 }
                }
            },
            {
                id: 'dark-elegant',
                name: 'Sombre Élégant',
                category: 'premium',
                description: 'Fond nuit, accents dorés et typographie raffinée.',
                design: {
                    layout: { animation: 'slide-up' },
                    overlay: { color: '#000000', opacity: 75 },
                    frame: { width: 540, padding: 52, radius: 6, bg_color: '#0b0b0f', border_width: 1, border_color: '#3f3a2b', text_color: '#d6d3d1', shadow: 'strong', font: 'lato' },
                    content: { badge: 'Membres privilège', badge_bg: '#1c1917', badge_color: '#fbbf24',
                        title: 'Une expérience d’exception', title_font: 'playfair', title_size: 36, title_weight: '600', title_color: '#fef3c7',
                        text: 'Rejoignez notre cercle privé et accédez à des ventes réservées.' },
                    buttons: { primary_text: 'Rejoindre le cercle' },
                    button: { bg: '#d4a73c', color: '#0b0b0f', hover_bg: '#fbbf24', hover_color: '#0b0b0f', border_color: '#d4a73c', radius: 4,
                        transform: 'uppercase', letter_spacing: 20, font_size: 13, font_weight: '700', effect: 'shine' },
                    close: { shape: 'circle', bg: 'transparent', color: '#d4a73c', hover_bg: '#1c1917', hover_color: '#fbbf24', border_width: 1, border_color: '#3f3a2b' }
                }
            },
            {
                id: 'image-card',
                name: 'Carte illustrée',
                category: 'essentiel',
                description: 'Grande image en haut, contenu centré en dessous.',
                design: {
                    frame: { width: 440, padding: 32, radius: 24, font: 'dm-sans' },
                    content: { title: 'Bienvenue 👋', title_font: 'dm-sans', title_size: 28,
                        text: 'Découvrez tout ce que nous avons préparé pour vous cette saison.' },
                    image: { url: img + 'abstract.svg', position: 'top', top_height: 200 },
                    buttons: { primary_text: 'C’est parti', full_width: true },
                    button: { bg: '#6366f1', hover_bg: '#4f46e5', border_color: '#6366f1', radius: 14 },
                    close: { position: 'inside-right', bg: '#ffffff', hover_bg: '#eef2ff', color: '#4f46e5' }
                }
            },
            {
                id: 'fullscreen-hero',
                name: 'Plein écran',
                category: 'premium',
                description: 'Popup immersif plein écran avec image de fond.',
                design: {
                    layout: { mode: 'fullscreen', animation: 'fade', duration: 500 },
                    frame: { bg_type: 'image', bg_image: img + 'night.svg', bg_color: '#0b0a1f', bg_overlay_color: '#000000', bg_overlay_opacity: 20,
                        padding: 48, text_color: '#e0e7ff', shadow: 'none', font: 'montserrat' },
                    content: { badge: 'Lancement', badge_bg: '#312e81', badge_color: '#c7d2fe',
                        title: 'Le futur commence maintenant', title_font: 'montserrat', title_size: 64, title_weight: '900', title_color: '#ffffff',
                        text: 'Découvrez notre nouvelle plateforme, pensée pour vous faire gagner du temps chaque jour.', text_size: 19, gap: 22 },
                    buttons: { primary_text: 'Découvrir', secondary_show: true, secondary_text: 'Continuer vers le site' },
                    button: { bg: '#818cf8', hover_bg: '#a5b4fc', color: '#0b0a1f', hover_color: '#0b0a1f', border_color: '#818cf8', radius: 999,
                        padding_y: 16, padding_x: 40, font_size: 17, effect: 'grow', secondary_style: 'ghost' },
                    close: { size: 48, icon_size: 22, bg: '#ffffff', color: '#1e1b4b', hover_bg: '#c7d2fe', offset: 24 }
                }
            },
            {
                id: 'announcement-bar',
                name: 'Barre d’annonce',
                category: 'annonce',
                description: 'Bandeau fin en bas de page, sans assombrir le site.',
                design: {
                    layout: { mode: 'bar', position: 'bottom', animation: 'slide-up' },
                    overlay: { show: false },
                    frame: { padding: 14, radius: 0, bg_color: '#111827', text_color: '#e5e7eb', shadow: 'soft', font: 'inter' },
                    content: { title: '🚚 Livraison offerte', title_font: 'inter', title_size: 16, title_weight: '700', title_color: '#ffffff',
                        text: 'dès 50 € d’achat, jusqu’à dimanche.', text_size: 15, gap: 14 },
                    buttons: { primary_text: 'Voir les produits' },
                    button: { bg: '#facc15', color: '#111827', hover_bg: '#fde047', hover_color: '#111827', border_color: '#facc15',
                        padding_y: 8, padding_x: 18, font_size: 14, radius: 8, effect: 'none' },
                    close: { size: 28, icon_size: 14, bg: 'transparent', color: '#9ca3af', hover_bg: '#1f2937', hover_color: '#ffffff', offset: 14 }
                }
            },
            {
                id: 'slide-in',
                name: 'Slide-in discret',
                category: 'annonce',
                description: 'Petite carte en bas à droite, ne bloque pas la navigation.',
                design: {
                    layout: { mode: 'slidein', position: 'bottom-right', animation: 'slide-left', align: 'left', margin: 20 },
                    overlay: { show: false },
                    frame: { width: 360, padding: 24, radius: 18, border_width: 1, border_color: '#e5e7eb', shadow: 'medium', font: 'inter' },
                    content: { title: 'Besoin d’aide ?', title_font: 'inter', title_size: 20, title_weight: '700',
                        text: 'Notre équipe vous répond en moins de 5 minutes.', text_size: 14, gap: 10 },
                    image: { url: img + 'logo.svg', position: 'inline', inline_width: 44, radius: 12 },
                    buttons: { primary_text: 'Discuter' },
                    button: { bg: '#10b981', hover_bg: '#059669', border_color: '#10b981', padding_y: 10, padding_x: 20, font_size: 14, radius: 10 },
                    close: { size: 28, icon_size: 13, offset: 10 }
                }
            },
            {
                id: 'age-gate',
                name: 'Vérification d’âge',
                category: 'verification',
                description: 'Deux choix clairs, fond flouté, sans bouton de fermeture.',
                design: {
                    layout: { animation: 'fade' },
                    overlay: { color: '#0a0a0a', opacity: 85, blur: 10, close_on_click: false },
                    frame: { width: 460, padding: 44, radius: 18, bg_color: '#18181b', text_color: '#a1a1aa', border_width: 1, border_color: '#27272a', shadow: 'strong', font: 'inter' },
                    content: { title: 'Avez-vous plus de 18 ans ?', title_font: 'inter', title_size: 28, title_weight: '800', title_color: '#fafafa',
                        text: 'Ce site est réservé aux personnes majeures. Merci de confirmer votre âge pour continuer.', text_size: 15,
                        footnote: 'L’abus d’alcool est dangereux pour la santé.' },
                    image: { url: img + 'logo.svg', position: 'inline', inline_width: 64, radius: 16 },
                    buttons: { primary_text: 'Oui, j’ai plus de 18 ans', primary_action: 'age_confirm',
                        secondary_show: true, secondary_text: 'Non, quitter', secondary_action: 'link', secondary_url: 'https://www.google.com',
                        layout: 'stacked', full_width: true },
                    button: { bg: '#fbbf24', color: '#18181b', hover_bg: '#f59e0b', hover_color: '#18181b', border_color: '#fbbf24', radius: 12, font_weight: '700', secondary_style: 'ghost' },
                    close: { show: false, esc: false }
                }
            },
            {
                id: 'glass',
                name: 'Glassmorphism',
                category: 'premium',
                description: 'Cadre translucide sur fond flouté, très moderne.',
                design: {
                    overlay: { color: '#312e81', opacity: 35, blur: 14 },
                    frame: { width: 480, padding: 44, radius: 28, bg_color: '#ffffff', bg_opacity: 22, border_width: 1, border_color: '#ffffff',
                        text_color: '#eef2ff', shadow: 'strong', font: 'space-grotesk' },
                    content: { badge: 'Nouveau', badge_bg: '#ffffff', badge_color: '#4338ca',
                        title: 'Version 3.0 disponible', title_font: 'space-grotesk', title_size: 34, title_color: '#ffffff',
                        text: 'Plus rapide, plus simple, plus belle. Découvrez toutes les nouveautés.' },
                    buttons: { primary_text: 'Voir les nouveautés' },
                    button: { bg: '#ffffff', color: '#312e81', hover_bg: '#e0e7ff', hover_color: '#312e81', border_color: '#ffffff', radius: 999, effect: 'shine' },
                    close: { bg: 'transparent', color: '#ffffff', hover_bg: '#ffffff', hover_color: '#312e81', border_width: 1, border_color: '#ffffff' }
                }
            },
            {
                id: 'gift',
                name: 'Cadeau de bienvenue',
                category: 'promo',
                description: 'Image à droite, ton chaleureux et code promo.',
                design: {
                    layout: { align: 'left', animation: 'flip' },
                    frame: { width: 720, padding: 44, radius: 22, bg_color: '#fffbeb', text_color: '#78350f', font: 'poppins' },
                    content: { badge: 'Cadeau', badge_bg: '#fde68a', badge_color: '#92400e',
                        title: 'Un cadeau vous attend 🎁', title_font: 'poppins', title_size: 32, title_weight: '800', title_color: '#451a03',
                        text: 'Pour votre première visite, profitez de <strong>15 % offerts</strong> avec le code <strong>BIENVENUE</strong>.' },
                    image: { url: img + 'gift.svg', position: 'right', side_width: 40 },
                    buttons: { primary_text: 'Utiliser mon code', secondary_show: true, secondary_text: 'Non merci' },
                    button: { bg: '#f43f5e', hover_bg: '#e11d48', border_color: '#f43f5e', radius: 12, effect: 'lift', secondary_style: 'link' },
                    close: { position: 'corner-right', bg: '#451a03', color: '#fffbeb', hover_bg: '#f43f5e', hover_color: '#ffffff', size: 34 }
                }
            },
            {
                id: 'cookie-notice',
                name: 'Bandeau info',
                category: 'annonce',
                description: 'Petit encart d’information en bas à gauche.',
                design: {
                    layout: { mode: 'slidein', position: 'bottom-left', animation: 'slide-up', align: 'left', margin: 20 },
                    overlay: { show: false },
                    frame: { width: 380, padding: 22, radius: 14, bg_color: '#1f2937', text_color: '#d1d5db', shadow: 'strong', font: 'system' },
                    content: { title: '🍪 Un petit mot', title_size: 17, title_weight: '700', title_color: '#ffffff',
                        text: 'Nous utilisons des cookies pour améliorer votre expérience sur notre site.', text_size: 14, gap: 10 },
                    buttons: { primary_text: 'J’ai compris', primary_action: 'close', secondary_show: true, secondary_text: 'En savoir plus', secondary_action: 'link' },
                    button: { bg: '#3b82f6', hover_bg: '#2563eb', border_color: '#3b82f6', padding_y: 9, padding_x: 18, font_size: 14, radius: 8, effect: 'none', secondary_style: 'link' },
                    close: { show: false }
                }
            },
            {
                id: 'neon',
                name: 'Néon',
                category: 'promo',
                description: 'Fond sombre, couleurs électriques et halo lumineux.',
                design: {
                    layout: { animation: 'zoom' },
                    overlay: { color: '#020617', opacity: 80 },
                    frame: { width: 500, padding: 46, radius: 16, bg_color: '#0f172a', border_width: 2, border_color: '#22d3ee', text_color: '#94a3b8', shadow: 'glow', font: 'space-grotesk' },
                    content: { badge: 'Black Friday', badge_bg: '#083344', badge_color: '#22d3ee',
                        title: 'Jusqu’à -50 %', title_font: 'bebas', title_size: 72, title_weight: '400', title_color: '#f0abfc',
                        text: 'Les meilleures offres de l’année, pendant 3 jours seulement.' },
                    buttons: { primary_text: 'Voir les offres' },
                    button: { bg: '#22d3ee', color: '#020617', hover_bg: '#67e8f9', hover_color: '#020617', border_color: '#22d3ee', radius: 8,
                        transform: 'uppercase', letter_spacing: 15, font_weight: '700', effect: 'none', idle_effect: 'pulse' },
                    close: { bg: '#0f172a', color: '#22d3ee', hover_bg: '#22d3ee', hover_color: '#0f172a', border_width: 2, border_color: '#22d3ee', position: 'corner-right' }
                }
            },
            {
                id: 'exit-intent',
                name: 'Attendez !',
                category: 'promo',
                description: 'Retient le visiteur qui s’apprête à partir avec une offre.',
                design: {
                    layout: { animation: 'slide-down' },
                    overlay: { color: '#111827', opacity: 70, blur: 3 },
                    frame: { width: 500, padding: 46, radius: 20, bg_color: '#fef08a', text_color: '#422006', border_width: 3, border_color: '#111827', shadow: 'strong', font: 'poppins' },
                    content: { badge: 'Avant de partir…', badge_bg: '#111827', badge_color: '#fef08a',
                        title: 'Attendez ! ✋', title_font: 'poppins', title_size: 46, title_weight: '800', title_color: '#111827',
                        text: 'Voici <strong>10 € offerts</strong> sur votre première commande. Il serait dommage de passer à côté.',
                        footnote: 'Offre valable 24 h, dès 40 € d’achat.' },
                    buttons: { primary_text: 'Récupérer mes 10 €', secondary_show: true, secondary_text: 'Non, je préfère payer plein tarif', layout: 'stacked' },
                    button: { bg: '#111827', color: '#fef08a', hover_bg: '#000000', hover_color: '#ffffff', border_color: '#111827', radius: 12,
                        font_weight: '700', effect: 'grow', secondary_style: 'link' },
                    close: { bg: '#111827', color: '#fef08a', hover_bg: '#000000', hover_color: '#ffffff', position: 'corner-right', size: 34 }
                }
            },
            {
                id: 'pastel-nature',
                name: 'Pastel nature',
                category: 'newsletter',
                description: 'Tons verts apaisants, image végétale à gauche.',
                design: {
                    layout: { align: 'left', animation: 'fade', duration: 450 },
                    overlay: { color: '#1c2b18', opacity: 45, blur: 4 },
                    frame: { width: 740, padding: 46, radius: 26, bg_color: '#f6f8f2', text_color: '#4d5b45', shadow: 'medium', font: 'dm-sans' },
                    content: { badge: 'Le journal vert', badge_bg: '#dfe8d6', badge_color: '#3f5a35',
                        title: 'Un peu de calme dans votre boîte mail', title_font: 'playfair', title_size: 32, title_weight: '600', title_color: '#24331f',
                        text: 'Une lettre par mois : nos inspirations, des conseils pour un quotidien plus doux et nos nouveautés en avant-première.',
                        footnote: 'Une lettre par mois, jamais plus.' },
                    image: { url: img + 'leaf.svg', position: 'left', side_width: 40 },
                    buttons: { primary_text: 'Recevoir la lettre' },
                    button: { bg: '#3f5a35', hover_bg: '#2b3f25', border_color: '#3f5a35', radius: 999, effect: 'lift', padding_x: 32 },
                    close: { bg: '#ffffff', color: '#3f5a35', hover_bg: '#dfe8d6', hover_color: '#24331f' }
                }
            },
            {
                id: 'webinar',
                name: 'Webinaire',
                category: 'evenement',
                description: 'Bannière en haut, date mise en avant et inscription.',
                design: {
                    layout: { animation: 'slide-up' },
                    overlay: { color: '#0b1220', opacity: 70, blur: 4 },
                    frame: { width: 520, padding: 36, radius: 20, bg_color: '#ffffff', text_color: '#475569', shadow: 'strong', font: 'inter' },
                    content: { badge: 'Jeudi · 18 h 00 · En ligne', badge_bg: '#ccfbf1', badge_color: '#0f766e',
                        title: 'Webinaire gratuit : doublez vos ventes en 30 jours', title_font: 'inter', title_size: 26, title_weight: '800', title_color: '#0e3a5c',
                        text: '45 minutes de méthodes concrètes, suivies d’une session de questions-réponses en direct.', text_size: 15,
                        footnote: 'Places limitées · Replay envoyé aux inscrits.' },
                    image: { url: img + 'banner.svg', position: 'top', top_height: 200 },
                    buttons: { primary_text: 'Réserver ma place', full_width: true },
                    button: { bg: '#0f766e', hover_bg: '#115e59', border_color: '#0f766e', radius: 12, font_weight: '700', effect: 'lift' },
                    close: { bg: '#ffffff', color: '#0e3a5c', hover_bg: '#ccfbf1' }
                }
            },
            {
                id: 'top-bar',
                name: 'Bandeau haut',
                category: 'annonce',
                description: 'Barre colorée en haut de page pour une annonce courte.',
                design: {
                    layout: { mode: 'bar', position: 'top', animation: 'slide-down' },
                    overlay: { show: false },
                    frame: { padding: 12, radius: 0, bg_type: 'gradient', gradient_from: '#4f46e5', gradient_to: '#db2777', gradient_angle: 90,
                        text_color: '#fdf2f8', shadow: 'soft', font: 'inter' },
                    content: { title: '✨ Nouveauté', title_font: 'inter', title_size: 15, title_weight: '800', title_color: '#ffffff',
                        text: 'Notre application mobile est enfin disponible.', text_size: 15, gap: 14 },
                    buttons: { primary_text: 'Télécharger' },
                    button: { bg: '#ffffff', color: '#4f46e5', hover_bg: '#eef2ff', hover_color: '#3730a3', border_color: '#ffffff',
                        padding_y: 7, padding_x: 16, font_size: 13, font_weight: '700', radius: 999, effect: 'none' },
                    close: { size: 26, icon_size: 13, bg: 'transparent', color: '#ffffff', hover_bg: '#ffffff', hover_color: '#4f46e5', offset: 14 }
                }
            },
            {
                id: 'brutalist',
                name: 'Brutaliste',
                category: 'premium',
                description: 'Bordures épaisses, angles droits et couleurs franches.',
                design: {
                    layout: { animation: 'slide-up', align: 'left' },
                    overlay: { color: '#fafaf9', opacity: 80 },
                    frame: { width: 500, padding: 40, radius: 0, bg_color: '#a3e635', text_color: '#1a1a1a', border_width: 4, border_color: '#1a1a1a', shadow: 'none', font: 'space-grotesk' },
                    content: { badge: 'Drop #07', badge_bg: '#1a1a1a', badge_color: '#a3e635',
                        title: 'SORTIE LIMITÉE', title_font: 'bebas', title_size: 76, title_weight: '400', title_color: '#1a1a1a',
                        text: '200 pièces. Pas une de plus. Inscrivez-vous pour un accès 1 h avant tout le monde.', text_size: 17 },
                    buttons: { primary_text: 'Accès anticipé →' },
                    button: { bg: '#1a1a1a', color: '#ffffff', hover_bg: '#ffffff', hover_color: '#1a1a1a', border_width: 3, border_color: '#1a1a1a',
                        radius: 0, transform: 'uppercase', letter_spacing: 10, font_weight: '700', effect: 'none', hover_x: -3, hover_y: -3 },
                    close: { shape: 'square', bg: '#ffffff', color: '#1a1a1a', hover_bg: '#1a1a1a', hover_color: '#a3e635', border_width: 3, border_color: '#1a1a1a', icon: 'x-bold', position: 'corner-right', size: 38 }
                }
            },
            {
                id: 'feedback',
                name: 'Votre avis',
                category: 'annonce',
                description: 'Petite carte qui invite à donner son avis, sans bloquer.',
                design: {
                    layout: { mode: 'slidein', position: 'bottom-right', animation: 'slide-up', margin: 20 },
                    overlay: { show: false },
                    frame: { width: 340, padding: 26, radius: 20, bg_color: '#ffffff', border_width: 1, border_color: '#ede9fe', shadow: 'medium', font: 'dm-sans' },
                    content: { title: 'Votre avis compte ⭐', title_font: 'dm-sans', title_size: 20, title_weight: '700', title_color: '#1e1b4b',
                        text: 'Deux minutes pour nous dire ce que vous pensez de votre expérience ?', text_size: 14, gap: 12 },
                    buttons: { primary_text: 'Donner mon avis', secondary_show: true, secondary_text: 'Plus tard', layout: 'stacked', full_width: true },
                    button: { bg: '#7c3aed', hover_bg: '#6d28d9', border_color: '#7c3aed', padding_y: 11, font_size: 14, radius: 12, effect: 'lift', secondary_style: 'ghost' },
                    close: { size: 28, icon_size: 13, offset: 10, bg: '#f5f3ff', color: '#7c3aed', hover_bg: '#ede9fe' }
                }
            },
            {
                id: 'holidays',
                name: 'Fêtes de fin d’année',
                category: 'evenement',
                description: 'Rouge profond, doré et typographie classique pour les fêtes.',
                design: {
                    layout: { animation: 'zoom', duration: 450 },
                    overlay: { color: '#1a0505', opacity: 70, blur: 3 },
                    frame: { width: 500, padding: 50, radius: 18, bg_type: 'gradient', gradient_from: '#7f1d1d', gradient_to: '#450a0a', gradient_angle: 160,
                        border_width: 1, border_color: '#b08d3c', text_color: '#fde7c8', shadow: 'strong', font: 'lato' },
                    content: { badge: '🎄 Édition limitée', badge_bg: '#14532d', badge_color: '#fde68a',
                        title: 'Joyeuses fêtes !', title_font: 'playfair', title_size: 44, title_weight: '700', title_color: '#fde68a',
                        text: 'Livraison garantie avant le 24 décembre et emballage cadeau offert sur toutes les commandes.',
                        footnote: 'Commandez avant le 20 décembre.' },
                    buttons: { primary_text: 'Trouver le cadeau idéal' },
                    button: { bg: '#d4a73c', color: '#450a0a', hover_bg: '#fde68a', hover_color: '#450a0a', border_color: '#d4a73c', radius: 999,
                        font_weight: '700', effect: 'shine' },
                    close: { bg: 'transparent', color: '#fde68a', hover_bg: '#fde68a', hover_color: '#7f1d1d', border_width: 1, border_color: '#b08d3c' }
                }
            },

            /* Image only: the image is imported / chosen when the template is used (pickImage). */
            {
                id: 'image-only',
                name: 'Image seule',
                category: 'image',
                pickImage: true,
                description: 'Importez une image (affiche, visuel promo…) : elle est affichée seule, sans texte.',
                design: imageOnly({
                    layout: { animation: 'zoom' },
                    overlay: { color: '#0f172a', opacity: 70, blur: 2 },
                    frame: { width: 460, radius: 16 },
                    image: { url: img + 'poster.svg', alt: 'Visuel promotionnel' }
                })
            },
            {
                id: 'image-wide',
                name: 'Image large',
                category: 'image',
                pickImage: true,
                description: 'Une image au format paysage (bannière), centrée en grand.',
                design: imageOnly({
                    layout: { animation: 'fade', duration: 450 },
                    overlay: { color: '#020617', opacity: 75, blur: 4 },
                    frame: { width: 820, radius: 12 },
                    image: { url: img + 'banner.svg', alt: 'Bannière' },
                    close: { position: 'outside-right', bg: '#ffffff', color: '#0f172a', hover_bg: '#e2e8f0', hover_color: '#0f172a' }
                })
            },
            {
                id: 'image-corner',
                name: 'Image en coin',
                category: 'image',
                pickImage: true,
                description: 'Petite image en bas à droite, sans assombrir le site.',
                design: imageOnly({
                    layout: { mode: 'slidein', position: 'bottom-right', animation: 'slide-left', margin: 20 },
                    overlay: { show: false },
                    frame: { width: 300, radius: 14, shadow: 'strong' },
                    image: { url: img + 'poster.svg', alt: 'Visuel promotionnel' },
                    close: { size: 28, icon_size: 13, offset: 8 }
                })
            }
        ];
    };

    root.BApopupTemplateCategories = {
        all: 'Tous',
        essentiel: 'Essentiels',
        promo: 'Promotions',
        newsletter: 'Newsletter',
        annonce: 'Annonces',
        evenement: 'Événements',
        image: 'Image seule',
        premium: 'Élégants',
        verification: 'Vérification'
    };
})(window);
