<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ArtisanConnect - Trouvez les meilleurs artisans locaux</title>
    <!-- Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&family=Outfit:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Tailwind CSS (CDN for development) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Tailwind Configuration -->
    <script src="{{ asset('js/tailwind-config.js') }}"></script>
    <script src="{{ asset('js/auth-v2.js?v=301') }}"></script>
    <script src="{{ asset('js/favorites-manager.js') }}"></script>

    <!-- Custom CSS -->
    <style type="text/tailwindcss">
        html { scroll-behavior: smooth; }
        body { background-color: theme('colors.background'); }
        .transition-smooth { transition: all 0.3s ease-in-out; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: theme('colors.gray.300'); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: theme('colors.primary.DEFAULT'); }
        .input-field { @apply w-full px-4 py-3 rounded-card border border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-smooth; }
        .btn-primary { @apply bg-primary hover:bg-primary-dark text-white font-medium py-3 px-6 rounded-btn transition-smooth transform hover:-translate-y-1 shadow-card hover:shadow-hover; }
        .btn-secondary { @apply bg-secondary hover:bg-secondary-dark text-white font-medium py-3 px-6 rounded-btn transition-smooth transform hover:-translate-y-1 shadow-card hover:shadow-hover; }
        .btn-outline { @apply border-2 border-primary text-primary hover:bg-primary hover:text-white font-medium py-3 px-6 rounded-btn transition-smooth; }
        @keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-10px); } 100% { transform: translateY(0px); } }
        .animate-float { animation: float 4s ease-in-out infinite; }
        @layer utilities {
            .glass {
                @apply bg-white bg-opacity-90 backdrop-filter backdrop-blur-lg;
            }
        }
    </style>
</head>

<body class="font-sans text-text antialiased">

    <!-- Navbar -->
    <nav class="fixed w-full z-50 glass shadow-sm transition-smooth" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center cursor-pointer">
                    <span class="text-primary text-2xl font-bold font-poppins"><i
                            class="fa-solid fa-hammer mr-2 text-secondary"></i>ArtisanConnect</span>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="index.html"
                        class="text-primary font-medium hover:text-secondary transition-smooth">Accueil</a>
                    <a href="search.html"
                        class="text-gray-600 font-medium hover:text-primary transition-smooth">Artisans</a>
                    <a href="search.html"
                        class="text-gray-600 font-medium hover:text-primary transition-smooth">Services</a>
                    <a href="index.html#comment-ca-marche"
                        class="text-gray-600 font-medium hover:text-primary transition-smooth">Comment ça marche</a>
                </div>

                <!-- Auth Buttons -->
                <div class="hidden md:flex items-center space-x-4">
                    <button onclick="AuthManager.showAuthModal('login')"
                        class="text-gray-600 font-medium hover:text-primary transition-smooth">Connexion</button>
                    <button onclick="AuthManager.showAuthModal('register')" class="btn-primary">Inscription</button>
                </div>

                <!-- Mobile menu button -->
                <div class="md:hidden flex items-center">
                    <button class="text-gray-600 hover:text-primary focus:outline-none" id="mobile-menu-btn">
                        <i class="fa-solid fa-bars text-2xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="md:hidden hidden bg-white shadow-xl absolute w-full z-50 border-t border-gray-200" id="mobile-menu">
            <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3">
                <a href="index.html" class="block px-3 py-2 text-base font-medium text-primary">Accueil</a>
                <a href="search.html"
                    class="block px-3 py-2 text-base font-medium text-gray-600 hover:text-primary">Artisans</a>
                <button onclick="AuthManager.showAuthModal('login')"
                    class="w-full text-left max-w-full block px-3 py-2 text-base font-medium text-gray-600 hover:text-primary">Connexion</button>
                <button onclick="AuthManager.showAuthModal('register')"
                    class="w-full text-left max-w-full block px-3 py-2 text-base font-medium text-primary hover:text-primary-dark">Inscription</button>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden bg-cover bg-center bg-no-repeat"
        style="background-image: url('{{ asset('assets/page d\'acceuillir.jpg') }}');">
        <div class="absolute inset-0 bg-white/80 z-0"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center max-w-3xl mx-auto">
                <span
                    class="inline-block py-1 px-3 rounded-full bg-blue-100 text-primary text-sm font-semibold mb-4 animate-bounce">
                    <i class="fa-solid fa-star text-secondary mr-1"></i> La référence des artisans locaux
                </span>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-poppins font-bold text-gray-900 leading-tight mb-6">
                    Trouvez l'artisan idéal pour vos <span class="text-primary relative inline-block">projets <svg
                            class="absolute w-full h-3 -bottom-1 left-0 text-secondary" viewBox="0 0 100 20"
                            preserveAspectRatio="none">
                            <path d="M0 10 Q 50 20 100 10" fill="transparent" stroke="currentColor" stroke-width="4">
                            </path>
                        </svg></span>
                </h1>
                <p class="text-lg text-gray-600 mb-10">Plombiers, électriciens, menuisiers, ... Réservez des
                    professionnels qualifiés et évalués près de chez vous en quelques clics.</p>

                <!-- Search Box -->
                <div
                    class="bg-white/90 backdrop-blur-md p-2 rounded-2xl shadow-premium flex flex-col md:flex-row items-center relative z-20 max-w-4xl mx-auto border border-white/50">
                    <div
                        class="flex-1 w-full flex items-center px-6 py-4 border-b md:border-b-0 md:border-r border-gray-100">
                        <i class="fa-solid fa-magnifying-glass text-primary/40 mr-3"></i>
                        <input type="text" id="main-search-input" placeholder="Quel service recherchez-vous ?"
                            class="w-full bg-transparent focus:outline-none text-gray-700 font-medium">
                    </div>
                    <div
                        class="flex-1 w-full flex items-center px-6 py-4 border-b md:border-b-0 md:border-r border-gray-100">
                        <i class="fa-solid fa-location-dot text-primary/40 mr-3"></i>
                        <input type="text" id="main-location-input" placeholder="Lieu (ex: Cotonou)"
                            class="w-full bg-transparent focus:outline-none text-gray-700 font-medium">
                    </div>
                    <button onclick="performSearch()"
                        class="w-full md:w-auto mt-2 md:mt-0 bg-primary hover:bg-primary-dark text-white font-bold py-4 px-10 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg shadow-primary/20 flex justify-center items-center">
                        <i class="fa-solid fa-search mr-2"></i> Rechercher
                    </button>
                </div>

                <!-- Quick Categories -->
                <div class="mt-10 flex flex-wrap justify-center gap-4 text-sm font-medium">
                    <a href="search.html?category=Plomberie"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-wrench mr-2 text-gray-400"></i>Plomberie</a>
                    <a href="search.html?category=Électricité"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-bolt mr-2 text-gray-400"></i>Électricité</a>
                    <a href="search.html?category=Menuiserie"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-chair mr-2 text-gray-400"></i>Menuiserie</a>
                    <a href="search.html?category=Peinture"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-paint-roller mr-2 text-gray-400"></i>Peinture</a>
                    <a href="search.html?category=Nettoyage"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-broom mr-2 text-gray-400"></i>Nettoyage</a>
                    <a href="search.html?category=Maçonnerie"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-trowel-bricks mr-2 text-gray-400"></i>Maçonnerie</a>
                    <a href="search.html?category=Carrelage"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-border-all mr-2 text-gray-400"></i>Carrelage</a>
                    <a href="search.html?category=Faux-plafond"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-layer-group mr-2 text-gray-400"></i>Faux-plafond</a>
                    <a href="search.html?category=Climatisation"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-snowflake mr-2 text-gray-400"></i>Climatisation</a>
                    <a href="search.html?category=Électricité+Auto"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-car-battery mr-2 text-gray-400"></i>Élec Auto</a>
                    <a href="search.html?category=Soudure"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-fire-burner mr-2 text-gray-400"></i>Soudure</a>
                    <a href="search.html?category=Couture"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-scissors mr-2 text-gray-400"></i>Couture</a>
                    <a href="search.html?category=Coiffure"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-spa mr-2 text-gray-400"></i>Coiffure</a>
                    <a href="search.html?category=Mécanique"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-car mr-2 text-gray-400"></i>Mécanique</a>
                    <a href="search.html?category=Vulcanisateur"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-dharmachakra mr-2 text-gray-400"></i>Vulcanisateur</a>
                    <a href="search.html?category=Téléphone"
                        class="px-4 py-2 bg-white rounded-full text-gray-600 shadow-sm hover:shadow-md cursor-pointer transition-smooth border border-gray-100 hover:border-primary hover:text-primary"><i
                            class="fa-solid fa-mobile-screen-button mr-2 text-gray-400"></i>Téléphone</a>
                </div>
            </div>
        </div>

        <!-- Decorative Elements -->
        <div
            class="absolute top-1/4 left-10 w-24 h-24 bg-primary rounded-full mix-blend-multiply filter blur-2xl opacity-20 animate-float">
        </div>
        <div class="absolute top-1/3 right-10 w-32 h-32 bg-secondary rounded-full mix-blend-multiply filter blur-2xl opacity-20 animate-float"
            style="animation-delay: 2s;"></div>
    </section>

    <!-- How it works -->
    <section id="comment-ca-marche" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl font-poppins font-bold text-gray-900 mb-4">Comment ça marche ?</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">Trouver un artisan n'a jamais été aussi simple. Suivez ces
                    étapes pour réaliser vos travaux en toute sérénité.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-10 relative">
                <!-- Connecting Line (Desktop) -->
                <div
                    class="hidden md:block absolute top-1/2 left-1/6 right-1/6 h-0.5 bg-gray-200 -z-10 transform -translate-y-1/2">
                </div>

                <!-- Step 1 -->
                <div class="text-center relative group">
                    <div
                        class="w-20 h-20 mx-auto bg-white border-4 border-primary rounded-full flex items-center justify-center mb-6 shadow-lg group-hover:scale-110 transition-smooth">
                        <i class="fa-solid fa-search text-2xl text-primary"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">1. Recherchez</h3>
                    <p class="text-gray-600 text-sm">Indiquez votre besoin et votre localisation pour trouver les
                        meilleurs artisans.</p>
                </div>

                <!-- Step 2 -->
                <div class="text-center relative group">
                    <div
                        class="w-20 h-20 mx-auto bg-white border-4 border-secondary rounded-full flex items-center justify-center mb-6 shadow-lg group-hover:scale-110 transition-smooth">
                        <i class="fa-solid fa-calendar-check text-2xl text-secondary"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">2. Réservez</h3>
                    <p class="text-gray-600 text-sm">Consultez les profils, les avis et réservez la date qui vous
                        convient.</p>
                </div>

                <!-- Step 3 -->
                <div class="text-center relative group">
                    <div
                        class="w-20 h-20 mx-auto bg-white border-4 border-green-500 rounded-full flex items-center justify-center mb-6 shadow-lg group-hover:scale-110 transition-smooth">
                        <i class="fa-solid fa-star text-2xl text-green-500"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">3. Évaluez</h3>
                    <p class="text-gray-600 text-sm">Payez en ligne de façon sécurisée et laissez un avis
                        post-prestation.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Test API WhatsApp (Démonstration) -->
    <section class="py-20 bg-gray-50 border-t border-gray-200">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl font-poppins font-bold text-gray-900 mb-6">Réserver via WhatsApp</h2>
            <p class="text-gray-600 mb-8">Testez l'intégration de notre API WhatsApp pour envoyer une demande de
                réservation directement à l'artisan.</p>

            <form id="formReservation"
                class="bg-white p-8 rounded-2xl shadow-lg border border-gray-100 flex flex-col gap-4">
                <input type="text" id="nom_client" placeholder="Votre nom complet" required class="input-field">
                <input type="text" id="service" placeholder="Service souhaité (ex: Soudure, Plomberie)" required
                    class="input-field">
                <button type="submit"
                    class="bg-green-500 hover:bg-green-600 text-white font-bold py-4 px-8 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg flex justify-center items-center mt-4">
                    <i class="fa-brands fa-whatsapp text-xl mr-3"></i> Réserver par WhatsApp
                </button>
            </form>
        </div>
    </section>

    <!-- Popular Artisans -->
    <section class="py-20 bg-background">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-end mb-12">
                <div>
                    <h2 class="text-3xl font-poppins font-bold text-gray-900 mb-2">Artisans populaires</h2>
                    <p class="text-gray-600">Découvrez les professionnels les mieux notés de votre région.</p>
                </div>
                <a href="search.html"
                    class="hidden sm:inline-flex text-primary font-medium hover:text-primary-dark transition-smooth items-center">
                    Voir tout <i class="fa-solid fa-arrow-right ml-2"></i>
                </a>
            </div>

            <!-- Dynamic Artisans Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8" id="featured-artisans-grid">
                <!-- Les artisans seront chargés ici dynamiquement -->
                <div class="col-span-full text-center py-10 text-gray-400">
                    <i class="fa-solid fa-spinner fa-spin mr-2"></i> Chargement des artisans...
                </div>
            </div>

            <div class="mt-8 text-center sm:hidden">
                <a href="search.html" class="btn-outline w-full block">Voir tous les artisans</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
                <div class="col-span-1 md:col-span-1">
                    <span class="text-2xl font-bold font-poppins mb-4 block"><i
                            class="fa-solid fa-hammer mr-2 text-secondary"></i>ArtisanConnect</span>
                    <p class="text-gray-400 text-sm mb-6">La plateforme numéro 1 pour trouver des artisans locaux
                        qualifiés et de confiance.</p>
                    <div class="flex space-x-4">
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-primary transition-smooth"><i
                                class="fa-brands fa-facebook-f"></i></a>
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-primary transition-smooth"><i
                                class="fa-brands fa-twitter"></i></a>
                        <a href="#"
                            class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-primary transition-smooth"><i
                                class="fa-brands fa-instagram"></i></a>
                    </div>
                </div>
                <div>
                    <h4 class="font-bold mb-4 uppercase text-sm tracking-wider">Liens Utiles</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="index.html#comment-ca-marche" class="hover:text-primary transition-smooth">Comment
                                ça marche</a></li>
                        <li><a href="search.html" class="hover:text-primary transition-smooth">Tous les services</a>
                        </li>
                        <li><a href="#" class="hover:text-primary transition-smooth">Tarifs</a></li>
                        <li><a href="#" class="hover:text-primary transition-smooth">FAQ</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold mb-4 uppercase text-sm tracking-wider">Pour les artisans</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="auth.html?type=register" class="hover:text-primary transition-smooth">Devenir
                                artisan</a></li>
                        <li><a href="#" class="hover:text-primary transition-smooth">Espace pro</a></li>
                        <li><a href="#" class="hover:text-primary transition-smooth">Conseils & Astuces</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold mb-4 uppercase text-sm tracking-wider">Contact</h4>
                    <ul class="space-y-3 text-gray-400 text-sm">
                        <li class="flex items-start"><i class="fa-solid fa-envelope mt-1 mr-3"></i>
                            geraudnonvide@gmail.com</li>
                        <li class="flex items-start"><i class="fa-solid fa-phone mt-1 mr-3"></i> +229 01 97 52 71 12
                        </li>
                    </ul>
                </div>
            </div>
            <div
                class="border-t border-gray-800 pt-8 flex flex-col md:flex-row justify-between items-center text-gray-500 text-sm">
                <p>&copy; 2026 ArtisanConnect. Tous droits réservés.</p>
                <div class="space-x-4 mt-4 md:mt-0">
                    <a href="#" class="hover:text-white transition-smooth">Conditions générales</a>
                    <a href="#" class="hover:text-white transition-smooth">Politique de confidentialité</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="{{ asset('js/auth-v2.js?v=301') }}"></script>
    <script src="{{ asset('js/artisans-data.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const grid = document.getElementById('featured-artisans-grid');

            let apiArtisans = [];
            try {
                // 1. Charger les artisans depuis l'API avec timeout
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 1500);
                const response = await fetch(`${AuthManager.apiUrl}/artisans`, { signal: controller.signal });
                clearTimeout(timeoutId);

                if (response.ok) {
                    apiArtisans = await response.json();
                }
            } catch (error) {
                console.warn("API indisponible, chargement des données locales...");
            }

            try {
                // 2. Combiner avec les statiques et prendre les 4 premiers
                const all = [...apiArtisans];
                // Ajouter les statiques s'il n'y en a pas assez
                if (typeof artisans !== 'undefined') {
                    artisans.forEach(a => {
                        if (all.length < 8 && !all.find(exist => exist.name === a.name)) {
                            all.push(a);
                        }
                    });
                }

                // 3. Afficher
                if (all.length === 0) {
                    grid.innerHTML = '<p class="col-span-full text-center text-gray-500">Aucun artisan disponible pour le moment.</p>';
                    return;
                }

                // Vérifier si l'utilisateur actuel a une photo locale pour l'afficher sur sa carte
                const currentUser = AuthManager.getCurrentUser();
                let localAvatar = null;
                if (currentUser) {
                    localAvatar = localStorage.getItem(`avatar_${currentUser.email}`);
                }

                grid.innerHTML = all.slice(0, 4).map(a => {
                    // Si c'est l'utilisateur actuel, on utilise sa photo locale
                    let displayAvatar = a.avatar;
                    if (currentUser && currentUser.name === a.name && localAvatar) {
                        displayAvatar = localAvatar;
                    }

                    return `
                    <div class="bg-white rounded-card overflow-hidden shadow-card hover:shadow-hover transition-smooth group cursor-pointer" onclick="window.location.href='profile-artisan.html?id=${a.id}'">
                        <div class="h-48 bg-gray-200 relative overflow-hidden">
                            <img src="${displayAvatar}" alt="${a.name}" class="w-full h-full object-cover group-hover:scale-105 transition-smooth duration-500">
                            <!-- Bouton Favoris (Cœur) -->
                            <div class="absolute top-4 right-4 bg-white/90 backdrop-blur-sm p-2 rounded-full text-gray-400 hover:text-red-500 transition-smooth shadow-sm z-10" 
                                 onclick="toggleHeart(event, '${a.id}', this, '${a.name}', '${a.job}', '${a.location}', '${displayAvatar}')">
                                <i class="fa-regular fa-heart"></i>
                            </div>
                            <div class="absolute bottom-4 left-4 bg-white px-3 py-1 rounded-full text-xs font-bold text-primary shadow-sm">
                                ${a.category}
                            </div>
                        </div>
                        <div class="p-5">
                            <h3 class="text-lg font-bold text-gray-900 mb-2">${a.name}</h3>
                            <div class="flex items-center text-sm text-gray-500 mb-4">
                                <i class="fa-solid fa-location-dot mr-2"></i> ${a.location}
                            </div>
                            <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-100">
                                <div class="flex items-center">
                                    <i class="fa-solid fa-star text-yellow-400 text-sm"></i>
                                    <span class="ml-1 font-bold text-gray-900 text-sm">${a.rating || '5.0'}</span>
                                </div>
                                <span class="font-bold text-secondary text-base">${a.priceText || 'Sur Devis'}</span>
                            </div>
                        </div>
                    </div>
                `}).join('');

            } catch (error) {
                console.error("Erreur chargement artisans accueil:", error);
                grid.innerHTML = '<p class="col-span-full text-center text-gray-500">Erreur lors de la récupération des artisans.</p>';
            }
        });

        function toggleHeart(event, id, element, name, job, location, avatar) {
            event.stopPropagation();

            const artisan = {
                id: id,
                name: name,
                job: job,
                location: location,
                image: avatar
            };

            const isAdded = FavoritesManager.toggleFavorite(artisan);
            const icon = element.querySelector('i');

            if (isAdded) {
                icon.classList.replace('fa-regular', 'fa-solid');
                element.classList.replace('text-gray-400', 'text-red-500');
                element.classList.add('scale-125');
                setTimeout(() => element.classList.remove('scale-125'), 200);
            } else {
                icon.classList.replace('fa-solid', 'fa-regular');
                element.classList.replace('text-red-500', 'text-gray-400');
            }
        }

        document.getElementById('mobile-menu-btn').addEventListener('click', function () {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });

        function performSearch() {
            const query = document.getElementById('main-search-input').value;
            const location = document.getElementById('main-location-input').value;
            window.location.href = `search.html?query=${encodeURIComponent(query)}&location=${encodeURIComponent(location)}`;
        }

        // --- DÉMONSTRATION API WHATSAPP ---
        document.getElementById('formReservation').addEventListener('submit', function (e) {
            e.preventDefault();

            // REMPLACE CES DEUX LIGNES AVEC TES INFOS META
            const token = "EAASTgfdbbygBRfPdMlsuYikDHM6gyrrlA5EZBXJHlfDgOMOvl6MlChE0YI4aFgZCRF5oV5F5jgRkuDAfZCylT64JnXg3zso5PvYssgLHxy0VNBAPvzdf85UsIZAZAGKQ1QLzg7K4diNB5LY497RwRPuPBSXWjmkXttQ7sLGExpLJM9Vy9rZAS0xjPLwpSKQcEEjJMC2QbgO7I706nWNPDyfZCVAZBT0usVeSbRKYtIchvXIuZA57MvLrF9fnElndDgNwf8gEAjpZA3uZBJbppvdWWydWp5ZB";
            const phoneId = "1000807246458682";
            const destination = "22997527112"; // Ton numéro WhatsApp (avec indicatif)

            const nom = document.getElementById('nom_client').value;
            const service = document.getElementById('service').value;

            const url = `https://graph.facebook.com/v18.0/${phoneId}/messages`;

            const data = {
                messaging_product: "whatsapp",
                to: destination,
                type: "template",
                template: {
                    name: "hello_world",
                    language: { code: "en_us" }
                }
            };

            const btn = e.target.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Envoi...';

            fetch(url, {
                method: "POST",
                headers: {
                    "Authorization": `Bearer ${token}`,
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(data)
            })
                .thengit status
res => res.json())
                .then(json => {
                    if (json.messages) {
                        alert("✅ Réservation envoyée à l'artisan par WhatsApp !");
                    } else {
                        alert("❌ Erreur. Vérifie la console (F12).");
                        console.log("Erreur API WhatsApp:", json);
                    }
                })
                .catch(err => {
                    console.error("Erreur réseau:", err);
                    alert("❌ Erreur de connexion.");
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                });
        });
    </script>
</body>

</html>