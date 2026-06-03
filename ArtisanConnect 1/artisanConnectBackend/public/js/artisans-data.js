/**
 * ArtisanConnect - Central Database of Artisans
 * 64 profils générés avec contexte Africain (Bénin), prestations locales et avatars = photos de réalisations.
 */

const categoriesInfo = {
    'Plomberie': {
        services: [{name: 'Dépannage fuite d\'eau', description: 'Réparation tuyauterie et robinetterie', price: '5 000 FCFA'}, {name: 'Installation suppresseur / polytank', description: 'Réservoir d\'eau et pompe', price: 'Sur Devis'}, {name: 'Débouchage fosse septique', description: 'Canalisations et WC', price: '15 000 FCFA'}],
        portfolio: [
            {title: 'Tuyauterie', url: 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Installation Pompe', url: 'https://images.unsplash.com/photo-1504328345606-18bbc8c9d7d1?auto=format&fit=crop&w=600&q=80'},
            {title: 'Réparation Robinet', url: 'https://images.unsplash.com/photo-1590234900609-b4279930f78d?auto=format&fit=crop&w=600&q=80'},
            {title: 'Chantier Eau', url: 'https://images.unsplash.com/photo-1521207418485-99c705420785?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Électricité': {
        services: [{name: 'Dépannage groupe électrogène', description: 'Maintenance et réparation', price: '10 000 FCFA'}, {name: 'Installation compteur SBEE', description: 'Câblage et raccordement à prépaiement', price: '15 000 FCFA'}, {name: 'Câblage villa', description: 'Installation complète', price: 'Sur Devis'}],
        portfolio: [
            {title: 'Tableau électrique', url: 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Groupe électrogène', url: 'https://images.unsplash.com/photo-1558564205-d1fb7e937303?auto=format&fit=crop&w=600&q=80'},
            {title: 'Câblage Industriel', url: 'https://images.unsplash.com/photo-1454165833764-169826354394?auto=format&fit=crop&w=600&q=80'},
            {title: 'Maintenance', url: 'https://images.unsplash.com/photo-1517524008436-bbdb53c51596?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Menuiserie': {
        services: [{name: 'Confection porte en bois rouge', description: 'Fabrication et pose', price: 'Sur Devis'}, {name: 'Réparation lit / armoire', description: 'Rénovation meubles', price: '8 000 FCFA'}, {name: 'Toiture en bois', description: 'Charpente pour maison', price: 'Sur Devis'}],
        portfolio: [
            {title: 'Atelier bois', url: 'https://images.unsplash.com/photo-1452860606245-08befc0ff44b?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Porte sur mesure', url: 'https://images.unsplash.com/photo-1610505466029-7988514cc679?auto=format&fit=crop&w=600&q=80'},
            {title: 'Finition Meuble', url: 'https://images.unsplash.com/photo-1533090161767-e6ffed986c88?auto=format&fit=crop&w=600&q=80'},
            {title: 'Découpe Bois', url: 'https://images.unsplash.com/photo-1622325350711-20925232845f?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Peinture': {
        services: [{name: 'Peinture de chambre', description: 'Application simple (main d\'œuvre)', price: '5 000 FCFA'}, {name: 'Ravalement de façade (Villa)', description: 'Peinture extérieure résistante', price: 'Sur Devis'}, {name: 'Décoration staff', description: 'Finition intérieure', price: 'Sur Devis'}],
        portfolio: [
            {title: 'Finition mur', url: 'https://images.unsplash.com/photo-1562663474-6cbb3eaa4d14?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Façade', url: 'https://images.unsplash.com/photo-1599839619722-39751411ea63?auto=format&fit=crop&w=600&q=80'},
            {title: 'Décoration', url: 'https://images.unsplash.com/photo-1589939705384-5185137a7f0f?auto=format&fit=crop&w=600&q=80'},
            {title: 'Pinceaux', url: 'https://images.unsplash.com/photo-1525909002-1b05e0c869d8?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Nettoyage': {
        services: [{name: 'Entretien cour et maison', description: 'Balayage, lavage, désherbage', price: '3 000 FCFA'}, {name: 'Nettoyage fin de chantier', description: 'Après construction', price: 'Sur Devis'}, {name: 'Lavage de tapis / moquette', description: 'À domicile', price: '10 000 FCFA'}],
        portfolio: [
            {title: 'Produits entretien', url: 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Maison propre', url: 'https://images.unsplash.com/photo-1527515637462-cff94eecc1ac?auto=format&fit=crop&w=600&q=80'},
            {title: 'Désinfection', url: 'https://images.unsplash.com/photo-1584813470613-5a181bad1a33?auto=format&fit=crop&w=600&q=80'},
            {title: 'Nettoyage Pro', url: 'https://images.unsplash.com/photo-1550963295-019d8a8a61c5?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Maçonnerie': {
        services: [{name: 'Montage de mur (clôture)', description: 'Briques et ciment', price: 'Sur Devis'}, {name: 'Crépissage', description: 'Finition extérieure/intérieure', price: '15 000 FCFA / jour'}, {name: 'Coulage de dalle', description: 'Pour étage ou terrasse', price: 'Sur Devis'}],
        portfolio: [
            {title: 'Mur en brique', url: 'https://images.unsplash.com/photo-1503387762-592deb58ef4e?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Chantier BTP', url: 'https://images.unsplash.com/photo-1517581177682-a085bc7fcb10?auto=format&fit=crop&w=600&q=80'},
            {title: 'Finition Ciment', url: 'https://images.unsplash.com/photo-1590069230002-70cc6a47d33b?auto=format&fit=crop&w=600&q=80'},
            {title: 'Fondation', url: 'https://images.unsplash.com/photo-1541888946425-d81bb19240f5?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Carrelage': {
        services: [{name: 'Pose de carreaux (chambre/salon)', description: 'Mètre carré', price: '2 500 FCFA / m2'}, {name: 'Carrelage cour extérieure', description: 'Pavés ou carreaux rugueux', price: 'Sur Devis'}, {name: 'Faïence douche/cuisine', description: 'Pose murale', price: '3 000 FCFA / m2'}],
        portfolio: [
            {title: 'Pose sol', url: 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Salle de bain', url: 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=600&q=80'},
            {title: 'Carreaux Cuisine', url: 'https://images.unsplash.com/photo-1574362848149-11496d93a7c7?auto=format&fit=crop&w=600&q=80'},
            {title: 'Finition Parfaite', url: 'https://images.unsplash.com/photo-1581858726788-75bc0f6a952d?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Faux-plafond': {
        services: [{name: 'Pose plafond PVC', description: 'Simple et rapide', price: '3 000 FCFA / m2'}, {name: 'Plafond en staff', description: 'Avec moulures', price: 'Sur Devis'}, {name: 'Plafond BA13', description: 'Finition moderne', price: 'Sur Devis'}],
        portfolio: [
            {title: 'Plafond lumineux', url: 'https://images.unsplash.com/photo-1600607686527-6fb886090705?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Staff design', url: 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=600&q=80'},
            {title: 'PVC Plafond', url: 'https://images.unsplash.com/photo-1513161455079-7dc1de15ef3e?auto=format&fit=crop&w=600&q=80'},
            {title: 'Moulures', url: 'https://images.unsplash.com/photo-1620626011761-9963d7521576?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Climatisation': {
        services: [{name: 'Entretien Clim (Lavage complet)', description: 'Nettoyage unité int/ext', price: '5 000 FCFA'}, {name: 'Recharge de Gaz', description: 'R22 ou R410', price: '15 000 FCFA'}, {name: 'Installation Split Neuf', description: 'Pose et raccordement', price: '25 000 FCFA'}],
        portfolio: [
            {title: 'Installation', url: 'https://images.unsplash.com/photo-1585704032915-c3400ca199e7?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Entretien Split', url: 'https://images.unsplash.com/photo-1595191603743-955688220002?auto=format&fit=crop&w=600&q=80'},
            {title: 'Unité Extérieure', url: 'https://images.unsplash.com/photo-1606013347071-79b88938a169?auto=format&fit=crop&w=600&q=80'},
            {title: 'Réparation Clim', url: 'https://images.unsplash.com/photo-1615368305018-809ccb5774b7?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Électricité Auto': {
        services: [{name: 'Dépannage batterie/démarreur', description: 'Voiture ou moto', price: '5 000 FCFA'}, {name: 'Scanner auto', description: 'Diagnostic OBD2', price: '10 000 FCFA'}, {name: 'Réparation climatisation auto', description: 'Gaz et compresseur', price: 'Sur Devis'}],
        portfolio: [
            {title: 'Diagnostic', url: 'https://images.unsplash.com/photo-1619642751034-765dfdf7c58e?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Moteur Auto', url: 'https://images.unsplash.com/photo-1503375806495-21d9fa498a46?auto=format&fit=crop&w=600&q=80'},
            {title: 'Batterie', url: 'https://images.unsplash.com/photo-1590674899484-13da0d1b58f5?auto=format&fit=crop&w=600&q=80'},
            {title: 'Faisceau', url: 'https://images.unsplash.com/photo-1617412702755-4672f04e8d89?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Soudure': {
        services: [{name: 'Confection portail métallique', description: 'Avec motifs', price: 'Sur Devis'}, {name: 'Soudure d\'antivols', description: 'Pour fenêtres et portes', price: 'Sur Devis'}, {name: 'Petite soudure (charnière)', description: 'Réparation rapide', price: '3 000 FCFA'}],
        portfolio: [
            {title: 'Soudure arc', url: 'https://images.unsplash.com/photo-1504328345606-18bbc8c9d7d1?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Atelier fer', url: 'https://images.unsplash.com/photo-1563242203-34e8d3dc2544?auto=format&fit=crop&w=600&q=80'},
            {title: 'Étincelles', url: 'https://images.unsplash.com/photo-1535231544450-b4125215d4cd?auto=format&fit=crop&w=600&q=80'},
            {title: 'Portail Fer', url: 'https://images.unsplash.com/photo-1582139329536-e7284fece509?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Couture': {
        services: [{name: 'Confection tenue en Bazin', description: 'Brodée ou simple', price: '15 000 FCFA'}, {name: 'Couture ensemble Wax (Pagne)', description: 'Modèle sur mesure', price: '7 000 FCFA'}, {name: 'Retouche rapide', description: 'Ourlet, fermeture', price: '1 000 FCFA'}],
        portfolio: [
            {title: 'Machine couture', url: 'https://images.unsplash.com/photo-1556228578-0d85b1a4d571?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Tissus Wax/Bazin', url: 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=600&q=80'},
            {title: 'Atelier Mode', url: 'https://images.unsplash.com/photo-1605518216938-7c31b7b14ad0?auto=format&fit=crop&w=600&q=80'},
            {title: 'Mannequin', url: 'https://images.unsplash.com/photo-1567113463300-102550d24943?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Coiffure': {
        services: [{name: 'Tresses rasta / nattes collées', description: 'Avec ou sans mèches', price: '3 000 FCFA'}, {name: 'Pose de tissage', description: 'Fermeture classique ou invisible', price: '5 000 FCFA'}, {name: 'Coupe homme (Dégradé)', description: 'Tondeuse et finitions', price: '1 000 FCFA'}],
        portfolio: [
            {title: 'Tresses', url: 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Salon Afro', url: 'https://images.unsplash.com/photo-1522337660859-02fbefca4702?auto=format&fit=crop&w=600&q=80'},
            {title: 'Coupe Homme', url: 'https://images.unsplash.com/photo-1592647425550-bd6106c6a5ee?auto=format&fit=crop&w=600&q=80'},
            {title: 'Barbier', url: 'https://images.unsplash.com/photo-1503910368127-b459c72b75c6?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Mécanique': {
        services: [{name: 'Vidange auto', description: 'Huile et filtre', price: '5 000 FCFA (Main d\'œuvre)'}, {name: 'Réparation moto (Zémidjan)', description: 'Moteur, chaîne, carbu', price: '2 000 FCFA'}, {name: 'Révision générale (Voyage)', description: 'Contrôle complet', price: '15 000 FCFA'}],
        portfolio: [
            {title: 'Vidange', url: 'https://images.unsplash.com/photo-1580273916550-e323be2ae537?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Atelier Moto/Auto', url: 'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=600&q=80'},
            {title: 'Moteur Réparé', url: 'https://images.unsplash.com/photo-1605559424843-9e4c228bf1c2?auto=format&fit=crop&w=600&q=80'},
            {title: 'Outils Mécano', url: 'https://images.unsplash.com/photo-1530046339160-ce3e5b0c7a2f?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Vulcanisateur': {
        services: [{name: 'Colmatage pneu moto', description: 'Rustine express', price: '500 FCFA'}, {name: 'Réparation pneu auto', description: 'Démontage et colmatage', price: '1 000 FCFA'}, {name: 'Vente pneu occasion (France Au Revoir)', description: 'Montage inclus', price: 'Sur Devis'}],
        portfolio: [
            {title: 'Pneu', url: 'https://images.unsplash.com/photo-1578844251758-2f71da64c96f?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Démontage', url: 'https://images.unsplash.com/photo-1615368305018-809ccb5774b7?auto=format&fit=crop&w=600&q=80'},
            {title: 'Jante', url: 'https://images.unsplash.com/photo-1563212513-2d07521e05d9?auto=format&fit=crop&w=600&q=80'},
            {title: 'Atelier Pneu', url: 'https://images.unsplash.com/photo-1621213491410-60b73c4155b4?auto=format&fit=crop&w=600&q=80'}
        ]
    },
    'Téléphone': {
        services: [{name: 'Changement d\'écran (Afficheur)', description: 'iPhone, Samsung, Tecno, Itel', price: 'Sur Devis'}, {name: 'Déblocage iCloud / Réseau', description: 'Flashage logiciel', price: '10 000 FCFA'}, {name: 'Remplacement connecteur de charge', description: 'Soudure', price: '3 000 FCFA'}],
        portfolio: [
            {title: 'Composants', url: 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?auto=format&fit=crop&w=600&q=80'}, 
            {title: 'Réparation', url: 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?auto=format&fit=crop&w=600&q=80'},
            {title: 'Écran Cassé', url: 'https://images.unsplash.com/photo-1620288627223-53302f4e8c74?auto=format&fit=crop&w=600&q=80'},
            {title: 'Outils Réparation', url: 'https://images.unsplash.com/photo-1614064641938-3bbee52942c7?auto=format&fit=crop&w=600&q=80'}
        ]
    }
};

const baseArtisans = [
    { id: 'plomb_1', name: 'Marc Dubois', job: 'Plombier Bâtiment', location: 'Cotonou', priceText: 'Sur Devis', rating: 4.9, reviews: 128, about: 'Expert en plomberie pour villas et appartements. Installation de suppresseurs garantie.', category: 'Plomberie', tag: 'Expert', verified: true, latitude: 6.3654, longitude: 2.4183 },
    { id: 'plomb_2', name: 'Paul Dépannage', job: 'Débouchage & Réparation', location: 'Calavi', priceText: '5 000F', rating: 4.2, reviews: 32, about: 'Dépannage d\'urgence pour fuites d\'eau. Arrive très vite sur moto.', category: 'Plomberie', tag: 'Rapide', verified: false, latitude: 6.4480, longitude: 2.3520 },
    { id: 'plomb_3', name: 'Société Eaux & Co', job: 'Installation Polytank', location: 'Akpakpa', priceText: 'Sur Devis', rating: 4.8, reviews: 89, about: 'Société spécialisée dans les installations de châteaux d\'eau et suppresseurs.', category: 'Plomberie', tag: 'Fiable', verified: true, latitude: 6.3630, longitude: 2.4490 },
    { id: 'plomb_4', name: 'Plomberie Pro Benin', job: 'Entrepreneur Plombier', location: 'Godomey', priceText: 'Sur Devis', rating: 5.0, reviews: 210, about: 'Travaux de fosse septique et raccordements complexes.', category: 'Plomberie', tag: 'Sur RDV', verified: true, latitude: 6.4100, longitude: 2.3480 },

    { id: 'elec_1', name: 'Sarah K.', job: 'Électricienne Bâtiment', location: 'Akpakpa', priceText: '10 000F', rating: 4.6, reviews: 94, about: 'Dépannage groupe électrogène et installation de compteurs à carte.', category: 'Électricité', tag: 'Dispo', verified: true, latitude: 6.3635, longitude: 2.4500 },
    { id: 'elec_2', name: 'Élec-Rapide', job: 'Dépannage Électrique', location: 'Cotonou', priceText: '5 000F', rating: 4.8, reviews: 45, about: 'Court-circuit ? Coupure SBEE ? J\'interviens jour et nuit.', category: 'Électricité', tag: 'Urgence', verified: true, latitude: 6.3700, longitude: 2.4200 },
    { id: 'elec_3', name: 'Jean Lumière', job: 'Électricien Résidentiel', location: 'Fidjrossè', priceText: 'Sur Devis', rating: 4.1, reviews: 22, about: 'Câblage complet de nouvelles constructions.', category: 'Électricité', tag: 'Chantier', verified: false, latitude: 6.3500, longitude: 2.3800 },
    { id: 'elec_4', name: 'Techno Élec', job: 'Spécialiste Solaire', location: 'Calavi', priceText: 'Sur Devis', rating: 4.7, reviews: 56, about: 'Installation de plaques solaires et batteries.', category: 'Électricité', tag: 'Écolo', verified: true, latitude: 6.4500, longitude: 2.3600 },

    { id: 'menu_1', name: 'Atelier Boni', job: 'Artisan Menuisier', location: 'Godomey', priceText: 'Sur Devis', rating: 5.0, reviews: 45, about: 'Fabrication de lits, armoires et portes en vrai bois rouge.', category: 'Menuiserie', tag: 'Qualité', verified: true, latitude: 6.4120, longitude: 2.3500 },
    { id: 'menu_2', name: 'Bois de Rêve', job: 'Menuisier Créateur', location: 'Calavi', priceText: 'Sur Devis', rating: 4.7, reviews: 28, about: 'Cuisines modernes et dressings sur mesure.', category: 'Menuiserie', tag: 'Sur mesure', verified: false, latitude: 6.4450, longitude: 2.3550 },
    { id: 'menu_3', name: 'Menuiserie Moderne', job: 'Charpentier', location: 'Cotonou', priceText: 'Sur Devis', rating: 4.9, reviews: 112, about: 'Charpente solide pour toiture de villa.', category: 'Menuiserie', tag: 'Robuste', verified: true, latitude: 6.3600, longitude: 2.4100 },
    { id: 'menu_4', name: 'Koffi Bois', job: 'Réparation Meubles', location: 'Porto-Novo', priceText: '5 000F', rating: 4.3, reviews: 15, about: 'Réparation de serrures, rabotage de portes.', category: 'Menuiserie', tag: 'Rapide', verified: false, latitude: 6.4967, longitude: 2.6289 },

    { id: 'peint_1', name: 'Jean Peintre', job: 'Artisan Peintre', location: 'Fidjrossè', priceText: 'Sur Devis', rating: 4.5, reviews: 67, about: 'Peinture de villa complète, finition propre.', category: 'Peinture', tag: 'Aujourd\'hui', verified: true, latitude: 6.3510, longitude: 2.3850 },
    { id: 'peint_2', name: 'Couleurs Magiques', job: 'Décorateur Intérieur', location: 'Agla', priceText: '5 000F', rating: 4.7, reviews: 15, about: 'Application simple pour rafraîchir vos chambres.', category: 'Peinture', tag: 'Pas cher', verified: false, latitude: 6.3750, longitude: 2.3650 },
    { id: 'peint_3', name: 'Art Déco Peinture', job: 'Peintre Bâtiment', location: 'Calavi', priceText: 'Sur Devis', rating: 4.8, reviews: 88, about: 'Ravalement de façade avec peinture résistante aux intempéries.', category: 'Peinture', tag: 'Extérieur', verified: true, latitude: 6.4400, longitude: 2.3500 },
    { id: 'peint_4', name: 'Pro Peintres Bénin', job: 'Décoration Staff', location: 'Cotonou', priceText: 'Sur Devis', rating: 4.9, reviews: 150, about: 'Peinture décorative sur faux-plafonds staff.', category: 'Peinture', tag: 'Luxe', verified: true, latitude: 6.3680, longitude: 2.4250 },

    { id: 'net_1', name: 'Propre Vite', job: 'Société Nettoyage', location: 'Cotonou', priceText: 'Sur Devis', rating: 4.6, reviews: 50, about: 'Nettoyage complet après construction (ciment, peinture).', category: 'Nettoyage', tag: 'Chantier', verified: true },
    { id: 'net_2', name: 'Afi Ménage', job: 'Femme de ménage', location: 'Akpakpa', priceText: '5 000F', rating: 4.4, reviews: 20, about: 'Lessive, repassage et entretien de la cour.', category: 'Nettoyage', tag: 'Régulier', verified: false },
    { id: 'net_3', name: 'Clean Pro Service', job: 'Lavage Tapis/Moquette', location: 'Calavi', priceText: '10 000F', rating: 4.8, reviews: 75, about: 'Je me déplace avec ma machine pour laver vos moquettes.', category: 'Nettoyage', tag: 'Équipé', verified: true },
    { id: 'net_4', name: 'Nettoyage Industriel', job: 'Entretien Bureaux', location: 'ZIF', priceText: 'Sur Devis', rating: 4.9, reviews: 120, about: 'Entretien régulier de bureaux et locaux commerciaux.', category: 'Nettoyage', tag: 'Certifié', verified: true },

    { id: 'mac_1', name: 'Bâtisseurs Sûrs', job: 'Chef Maçon', location: 'Cotonou', priceText: 'Sur Devis', rating: 4.7, reviews: 56, about: 'Coulage de dalle, fondations, gros travaux.', category: 'Maçonnerie', tag: 'Expert', verified: true },
    { id: 'mac_2', name: 'Pierre Maçon', job: 'Ouvrier Maçon', location: 'Godomey', priceText: '15 000F', rating: 4.5, reviews: 34, about: 'Je monte vos murs et clôtures rapidement.', category: 'Maçonnerie', tag: 'Chantier', verified: false },
    { id: 'mac_3', name: 'Constructions Plus', job: 'Entreprise BTP', location: 'Calavi', priceText: 'Sur Devis', rating: 4.9, reviews: 210, about: 'Construction de votre maison clé en main.', category: 'Maçonnerie', tag: 'Sûr', verified: true },
    { id: 'mac_4', name: 'Petits Travaux Maçon', job: 'Bricoleur', location: 'Fidjrossè', priceText: '10 000F', rating: 4.2, reviews: 18, about: 'Crépissage, réparation de trous ou marches.', category: 'Maçonnerie', tag: 'Rapide', verified: false },

    { id: 'carr_1', name: 'Koffi Design', job: 'Artisan Carreleur', location: 'Akpakpa', priceText: '2 500F', rating: 4.6, reviews: 41, about: 'Pose de carreaux pour salon et chambre.', category: 'Carrelage', tag: 'Précis', verified: false },
    { id: 'carr_2', name: 'Carrelage Parfait', job: 'Poseur Qualifié', location: 'Cotonou', priceText: '3 000F', rating: 4.8, reviews: 65, about: 'Finition impeccable pour douches avec pente parfaite.', category: 'Carrelage', tag: 'Qualité', verified: true },
    { id: 'carr_3', name: 'Mosaïque Pro', job: 'Carrelage Extérieur', location: 'Calavi', priceText: 'Sur Devis', rating: 4.9, reviews: 90, about: 'Pose de pavés ou carreaux granités pour la cour.', category: 'Carrelage', tag: 'Premium', verified: true },
    { id: 'carr_4', name: 'Sika Carreleur', job: 'Carreleur', location: 'Porto-Novo', priceText: '5 000F', rating: 4.3, reviews: 22, about: 'Remplacement de carreaux cassés.', category: 'Carrelage', tag: 'Dépannage', verified: false },

    { id: 'plaf_1', name: 'Plafonds Modernes', job: 'Poseur Placo/PVC', location: 'Godomey', priceText: '3 000F', rating: 4.8, reviews: 24, about: 'Plafonds en PVC ou BA13 posés rapidement.', category: 'Faux-plafond', tag: 'Dispo', verified: true },
    { id: 'plaf_2', name: 'Plâtre Design', job: 'Staffeur', location: 'Cotonou', priceText: 'Sur Devis', rating: 4.5, reviews: 19, about: 'Création de motifs en staff pour salon.', category: 'Faux-plafond', tag: 'Sur RDV', verified: false },
    { id: 'plaf_3', name: 'Staff & Déco', job: 'Architecte Intérieur', location: 'Haie Vive', priceText: 'Sur Devis', rating: 5.0, reviews: 76, about: 'Plafonds de luxe avec corniches et LED intégrés.', category: 'Faux-plafond', tag: 'Luxe', verified: true },
    { id: 'plaf_4', name: 'Installation Rapide', job: 'Ouvrier Plafond', location: 'Calavi', priceText: 'Sur Devis', rating: 4.1, reviews: 12, about: 'Plafonds simples pour boutiques.', category: 'Faux-plafond', tag: 'Moins cher', verified: false },

    { id: 'clim_1', name: 'Climatisation Plus', job: 'Technicien Froid', location: 'Gbégamey', priceText: '5 000F', rating: 5.0, reviews: 15, about: 'Lavage professionnel de votre split pour qu\'il glace bien.', category: 'Climatisation', tag: 'Ce soir', verified: true },
    { id: 'clim_2', name: 'Froid Express', job: 'Dépannage Frigo/Clim', location: 'Cotonou', priceText: '15 000F', rating: 4.7, reviews: 44, about: 'Votre clim ne donne plus ? Je recharge le gaz et vérifie les fuites.', category: 'Climatisation', tag: 'Urgence', verified: true },
    { id: 'clim_3', name: 'Clim Pro Install', job: 'Installation Globale', location: 'Calavi', priceText: '25 000F', rating: 4.9, reviews: 88, about: 'Pose propre de votre nouveau split avec support.', category: 'Climatisation', tag: 'Sûr', verified: true },
    { id: 'clim_4', name: 'Entretien Clim', job: 'Nettoyeur Clim', location: 'Akpakpa', priceText: '5 000F', rating: 4.4, reviews: 30, about: 'Entretien régulier pour éviter les maladies.', category: 'Climatisation', tag: 'Dispo', verified: false },

    { id: 'elau_1', name: 'Auto-Élec Pro', job: 'Électricien Auto/Moto', location: 'Fidjrossè', priceText: '5 000F', rating: 4.4, reviews: 37, about: 'Problème de démarreur ou klaxon sur voiture ou Zémidjan.', category: 'Électricité Auto', tag: 'Rapide', verified: false },
    { id: 'elau_2', name: 'Diag Auto Élec', job: 'Technicien Diag', location: 'Cotonou', priceText: '10 000F', rating: 4.7, reviews: 52, about: 'Voyant moteur allumé ? Je passe mon scanner pour trouver la panne.', category: 'Électricité Auto', tag: 'Expert', verified: true },
    { id: 'elau_3', name: 'Clim Auto Bénin', job: 'Électronique Auto', location: 'Calavi', priceText: 'Sur Devis', rating: 4.9, reviews: 90, about: 'Réparation climatisation voiture, gaz et compresseur.', category: 'Électricité Auto', tag: 'Frais', verified: true },
    { id: 'elau_4', name: 'Dépannage Batterie', job: 'Secours Auto', location: 'Godomey', priceText: '3 000F', rating: 4.3, reviews: 20, about: 'Démarrage aux câbles si batterie déchargée en route.', category: 'Électricité Auto', tag: 'Urgence', verified: false },

    { id: 'soud_1', name: 'Fer & Forge', job: 'Soudeur Métallier', location: 'Kpota', priceText: 'Sur Devis', rating: 4.9, reviews: 18, about: 'Fabrication de portails solides avec peinture antirouille.', category: 'Soudure', tag: 'L-V', verified: true },
    { id: 'soud_2', name: 'Soudure Express', job: 'Soudeur Mobile', location: 'Cotonou', priceText: '5 000F', rating: 4.5, reviews: 33, about: 'Je soude vos antivols ou charnières cassées.', category: 'Soudure', tag: 'Mobile', verified: false },
    { id: 'soud_3', name: 'Métallurgie Bénin', job: 'Entreprise Soudure', location: 'ZIF', priceText: 'Sur Devis', rating: 5.0, reviews: 105, about: 'Hangars, toitures métalliques.', category: 'Soudure', tag: 'Gros œuvres', verified: true },
    { id: 'soud_4', name: 'Petite Soudure', job: 'Soudeur', location: 'Agla', priceText: '3 000F', rating: 4.2, reviews: 15, about: 'Petites soudures à l\'arc rapides.', category: 'Soudure', tag: 'Rapide', verified: false },

    { id: 'cout_1', name: 'Couture Édition', job: 'Styliste', location: 'Maro', priceText: '15 000F', rating: 5.0, reviews: 82, about: 'Ensembles Bazin brodés pour mariages et cérémonies.', category: 'Couture', tag: 'Luxe', verified: true },
    { id: 'cout_2', name: 'Tailleur de Quartier', job: 'Tailleur Homme', location: 'Fidjrossè', priceText: '7 000F', rating: 4.4, reviews: 45, about: 'Couture homme, chemises et tenues en pagne Woodin/Wax.', category: 'Couture', tag: 'Propre', verified: false },
    { id: 'cout_3', name: 'Haute Couture Cotonou', job: 'Créatrice Mode', location: 'Haie Vive', priceText: 'Sur Devis', rating: 4.9, reviews: 120, about: 'Robes sur mesure perlage.', category: 'Couture', tag: 'Soirée', verified: true },
    { id: 'cout_4', name: 'Retouches Rapides', job: 'Retoucheuse', location: 'Calavi', priceText: '1 000F', rating: 4.6, reviews: 30, about: 'Remplacement fermeture éclair, ourlets.', category: 'Couture', tag: 'Express', verified: false },

    { id: 'coif_1', name: 'Salon Beauté', job: 'Coiffeuse', location: 'St-Michel', priceText: '3 000F', rating: 4.8, reviews: 105, about: 'Tresses, nattes, perruques. Très appliquée.', category: 'Coiffure', tag: 'Sans rdv', verified: true },
    { id: 'coif_2', name: 'Tresses Africaines', job: 'Tresceuse', location: 'Agla', priceText: '5 000F', rating: 4.7, reviews: 60, about: 'Tresses rasta, nattes collées, longues durées.', category: 'Coiffure', tag: 'Sur RDV', verified: false },
    { id: 'coif_3', name: 'Coiffure VIP', job: 'Tissage / Soin', location: 'Haie Vive', priceText: '15 000F', rating: 5.0, reviews: 180, about: 'Défrisage, soin profond, pose fermeture invisible.', category: 'Coiffure', tag: 'Premium', verified: true },
    { id: 'coif_4', name: 'Barber Shop Pro', job: 'Barbier / Coupe', location: 'Cotonou', priceText: '1 000F', rating: 4.8, reviews: 90, about: 'Coupe homme classique, traçage net.', category: 'Coiffure', tag: 'Rapide', verified: true },

    { id: 'meca_1', name: 'Garage Central', job: 'Mécanicien Auto', location: 'Agla', priceText: '5 000F', rating: 4.6, reviews: 56, about: 'Vidange auto, changement plaquettes.', category: 'Mécanique', tag: 'Ouvert', verified: true },
    { id: 'meca_2', name: 'Méca Pro', job: 'Spécialiste Moteur', location: 'Cotonou', priceText: 'Sur Devis', rating: 4.8, reviews: 75, about: 'Moteur coulé ? Boîte bloquée ? Je maîtrise.', category: 'Mécanique', tag: 'Expert', verified: true },
    { id: 'meca_3', name: 'Révision Voyage', job: 'Centre Auto', location: 'Calavi', priceText: '15 000F', rating: 4.9, reviews: 150, about: 'Contrôle complet de votre véhicule avant de prendre la route.', category: 'Mécanique', tag: 'Fiable', verified: true },
    { id: 'meca_4', name: 'Dépannage Zémidjan', job: 'Mécano 2 Roues', location: 'Godomey', priceText: '2 000F', rating: 4.5, reviews: 40, about: 'Réparation rapide moto Bajaj, Haojue, Mate.', category: 'Mécanique', tag: 'Moto', verified: false },

    { id: 'vulc_1', name: 'Pneus Rapides', job: 'Vulcanisateur Moto', location: 'Étoile Rouge', priceText: '500F', rating: 4.5, reviews: 31, about: 'Colmatage pneu moto. Rapide et efficace.', category: 'Vulcanisateur', tag: 'Rapide', verified: false },
    { id: 'vulc_2', name: 'Vulcanisateur Nuit', job: 'Dépannage Pneu', location: 'Cotonou', priceText: '1 000F', rating: 4.7, reviews: 45, about: 'Pneu voiture percé ? Rustine solide garantie.', category: 'Vulcanisateur', tag: 'Nuit', verified: true },
    { id: 'vulc_3', name: 'Pneus France Au Revoir', job: 'Garage Pneumatique', location: 'Akpakpa', priceText: 'Sur Devis', rating: 4.8, reviews: 88, about: 'Vente de pneus occasions d\'Europe. Très solides.', category: 'Vulcanisateur', tag: 'Pro', verified: true },
    { id: 'vulc_4', name: 'Dépannage Pneu Auto', job: 'Secours Mobile', location: 'Calavi', priceText: 'Sur Devis', rating: 4.3, reviews: 20, about: 'Je viens avec mon matériel vous dépanner sur la voie.', category: 'Vulcanisateur', tag: 'Mobile', verified: false },

    { id: 'tel_1', name: 'Mobile Doc', job: 'Afficheur & Batterie', location: 'Gbégamey', priceText: 'Sur Devis', rating: 4.9, reviews: 89, about: 'Remplacement d\'écran cassé pour iPhone et Android.', category: 'Téléphone', tag: 'Fiable', verified: true },
    { id: 'tel_2', name: 'Réparation Écran', job: 'Pose Incassable', location: 'Cotonou', priceText: '1 000F', rating: 4.5, reviews: 40, about: 'Pose de vitres de protection incassables.', category: 'Téléphone', tag: 'Rapide', verified: false },
    { id: 'tel_3', name: 'Micro-Soudure Tél', job: 'Expert Carte Mère', location: 'St-Michel', priceText: '3 000F', rating: 5.0, reviews: 110, about: 'Soudure connecteur de charge gâté.', category: 'Téléphone', tag: 'Réparation', verified: true },
    { id: 'tel_4', name: 'Déblocage Flash', job: 'Software Tél', location: 'Calavi', priceText: '10 000F', rating: 4.2, reviews: 25, about: 'Téléphone bloqué iCloud ou mot de passe oublié.', category: 'Téléphone', tag: 'Logiciel', verified: false }
];

// Map logic with index-based image rotation
const categoryCounters = {};
const defaultImage = 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=600&q=80';

const artisans = baseArtisans.map((a) => {
    // Initialize counter for this category if not exists
    if (!categoryCounters[a.category]) categoryCounters[a.category] = 0;
    
    // Safety check: Get category info or use a generic fallback
    const catInfo = categoriesInfo[a.category];
    
    if (catInfo && catInfo.portfolio && catInfo.portfolio.length > 0) {
        const imageIndex = categoryCounters[a.category] % catInfo.portfolio.length;
        a.avatar = catInfo.portfolio[imageIndex].url;
        a.portfolio = catInfo.portfolio;
        a.services = catInfo.services;
    } else {
        // Fallback if category is missing or broken
        a.avatar = defaultImage;
        a.portfolio = [{title: 'Réalisation', url: defaultImage}];
        a.services = [];
    }
    
    // Increment for next artisan in same category
    categoryCounters[a.category]++;
    
    return a;
});

// Map for quick lookup by ID
const artisansData = {};
artisans.forEach(a => {
    artisansData[a.id] = { ...a, location: 'Intervient : ' + a.location };
});

if (typeof module !== 'undefined' && module.exports) {
    module.exports = { artisans, artisansData };
} else {
    window.artisans = artisans;
    window.artisansData = artisansData;
}
