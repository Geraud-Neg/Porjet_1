// js/auth-v2.js
// Système d'Authentification - Mode API uniquement (Fini le mode simulation)

console.log("DEBUG: Système d'Authentification Chargé (Mode API Strict)");

const AuthManager = {
    storageKey: 'currentUser',
    
    // URL de l'API Laravel (dynamique pour s'adapter à ngrok et aux smartphones sur le réseau)
    apiUrl: (() => {
        const origin = window.location.origin;
        if (origin.includes('127.0.0.1') || origin.includes('localhost')) {
            return 'http://127.0.0.1:8000/api';
        }
        return `${origin}/api`;
    })(),

    // URL de base du FRONTEND (pour les redirections vers les pages HTML)
    // Utilise l'URL actuelle du navigateur, pas celle de l'API
    baseUrl: (() => {
        const origin = window.location.origin;
        const path = window.location.pathname;
        
        // Sur Laravel dev server (port 8000), le frontend est servi à la racine
        if (window.location.port === '8000') {
            return origin;
        }
        
        // Sur Wamp : on garde le chemin du dossier pour les redirections
        const segments = path.split('/');
        const projectIndex = segments.findIndex(s => s.includes('ArtisanConnect'));
        if (projectIndex !== -1) {
            const basePath = segments.slice(0, projectIndex + 1).join('/');
            return `${origin}${basePath}`.replace(/([^:]\/)\/+/g, "$1");
        }
        
        return origin;
    })(),

    redirectionAccueil() {
        window.location.href = this.baseUrl + '/index.html';
    },

    // Configurations Clés (Public)
    pusherKey: 'b09da78cabd5cc119c9c',
    pusherCluster: 'eu',
    vapidPublicKey: 'BCGD5r8nM6ppbyufC0DADHd6oU2sHlcNDIovqTvebg5H0weWiqb_VrQ-PybQ3aQYo3er2ajgvqudV6uovXkpfD0',

    getCurrentUser() {
        const user = localStorage.getItem(this.storageKey);
        return user ? JSON.parse(user) : null;
    },

    getCurrentMode() {
        const mode = localStorage.getItem('active_mode');
        if (mode) return mode;
        
        const user = this.getCurrentUser();
        return user?.role || 'client';
    },

    switchMode(mode) {
        const user = this.getCurrentUser();
        if (user && user.roles && user.roles.includes(mode)) {
            localStorage.setItem('active_mode', mode);
            window.location.href = this.getDashboardUrl();
        } else {
            console.error("Accès refusé pour le mode " + mode);
            alert("Vous n'avez pas les droits pour accéder au mode " + mode);
        }
    },

    isAuthenticated() {
        const user = this.getCurrentUser();
        // Un utilisateur est authentifié s'il a un token valide qui ne commence pas par "sim-"
        return !!(user && user.token && user.token !== 'undefined' && user.token !== 'null' && !user.token.startsWith('sim-'));
    },

    async login(email, password) {
        if (!email || !password) {
            return { success: false, message: 'Veuillez remplir tous les champs.' };
        }

        const normalizedEmail = this.normalizeEmail(email);

        try {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 15000);

            // Tentative de connexion au serveur
            let response;
            try {
                response = await fetch(`${this.apiUrl}/login`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ email: normalizedEmail, password: password }),
                    signal: controller.signal
                });
            } finally {
                clearTimeout(timeoutId);
            }

            const data = await response.json().catch(() => ({}));

            if (response.ok) {
                const currentUser = { 
                    id: data.user.id, 
                    name: data.user.name, 
                    email: data.user.email,
                    phone: data.user.phone, 
                    roles: data.user.roles,
                    role: data.user.roles ? data.user.roles[0] : (data.user.account_type || 'client'),
                    token: data.access_token || data.token
                };

                if (!currentUser.token || currentUser.token === 'undefined' || currentUser.token === 'null') {
                    return { success: false, message: 'Erreur: Jeton d\'accès invalide reçu du serveur.' };
                }

                localStorage.setItem(this.storageKey, JSON.stringify(currentUser));
                return { success: true, user: currentUser };
            }
            
            return { 
                success: false, 
                message: data.message || 'Identifiants incorrects.',
                requires_verification: data.requires_verification || false,
                identifier: data.identifier,
                email: data.email,
                phone: data.phone,
                otp_channel: data.otp_channel
            };

        } catch (error) {
            console.error('Erreur de connexion API:', error);
            return { 
                success: false, 
                message: 'Le serveur est injoignable. Veuillez vérifier votre connexion.' 
            };
        }
    },

    async register(userData) {
        try {
            const response = await fetch(`${this.apiUrl}/register`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(userData)
            });

            const data = await response.json();

            if (response.ok) {
                return {
                    success: true,
                    message: data.message,
                    email: data.email,
                    phone: data.phone,
                    identifier: data.identifier || data.email || data.phone,
                    otp_channel: data.otp_channel || (data.email ? 'email' : 'sms'),
                    debug_otp: data.debug_otp
                };
            }
            
            return { 
                success: false, 
                message: data.message || 'Erreur lors de l\'inscription.',
                errors: data.errors 
            };

        } catch (error) {
            console.error('Erreur d\'inscription API:', error);
            return { success: false, message: 'Serveur injoignable pendant l\'inscription.' };
        }
    },

    async verifyOTP(identifier, otp) {
        try {
            const response = await fetch(`${this.apiUrl}/verify-otp`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ identifier, otp })
            });

            const data = await response.json();

            if (response.ok) {
                const currentUser = { 
                    id: data.user.id, 
                    name: data.user.name, 
                    email: data.user.email,
                    phone: data.user.phone, 
                    roles: data.user.roles,
                    role: data.user.roles ? data.user.roles[0] : (data.user.account_type || 'client'),
                    token: data.access_token || data.token
                };
                localStorage.setItem(this.storageKey, JSON.stringify(currentUser));
                return { success: true, user: currentUser };
            }
            
            return { success: false, message: data.message || 'Code invalide.' };

        } catch (error) {
            console.error('Erreur verifyOTP API:', error);
            return { success: false, message: 'Serveur injoignable.' };
        }
    },

    async resendOTP(identifier, otpChannel = null) {
        try {
            const payload = { identifier };
            if (otpChannel) payload.otp_channel = otpChannel;

            const response = await fetch(`${this.apiUrl}/resend-otp`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });

            const data = await response.json();
            return {
                success: response.ok && !!data.success,
                message: data.message || (response.ok ? 'Code renvoye.' : 'Erreur renvoi OTP.'),
                identifier: data.identifier || identifier,
                otp_channel: data.otp_channel || otpChannel,
                debug_otp: data.debug_otp
            };
        } catch (error) {
            console.error('Erreur resendOTP API:', error);
            return { success: false, message: 'Serveur injoignable.' };
        }
    },
    async forgotPassword(email) {
        try {
            const response = await fetch(`${this.apiUrl}/password/email`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ email })
            });

            const data = await response.json();
            return { success: response.ok, message: data.message };

        } catch (error) {
            console.error('Erreur forgotPassword API:', error);
            return { success: false, message: 'Serveur injoignable.' };
        }
    },

    normalizeEmail(email) {
        return email ? email.trim().toLowerCase() : '';
    },

    async logout() {
        localStorage.removeItem(this.storageKey);
        AuthManager.redirectionAccueil();
    },

    requireAuth(resumeUrl = null, type = 'login') {
        if (!this.isAuthenticated()) {
            if (resumeUrl) {
                sessionStorage.setItem('post_auth_redirect', resumeUrl);
            }
            this.showAuthModal(type, true);
            return false;
        }
        return true;
    },

    async refreshCurrentUser() {
        const user = this.getCurrentUser();
        if (!user || !user.token || user.token.startsWith('sim-')) return user;

        try {
            const response = await fetch(`${this.apiUrl}/profile`, {
                method: 'GET',
                headers: { 
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${user.token}`
                }
            });

            if (response.ok) {
                const data = await response.json();
                const updatedUser = {
                    ...user,
                    ...data.user,
                    roles: data.user.roles || user.roles,
                    role: data.user.account_type || data.user.roles?.[0] || user.role,
                    token: user.token
                };
                localStorage.setItem(this.storageKey, JSON.stringify(updatedUser));
                return updatedUser;
            }
        } catch (error) {
            console.warn("Impossible de rafraîchir le profil depuis le serveur", error);
        }
        return user;
    },

    async updateProfile(profileData) {
        const user = this.getCurrentUser();
        if (!user || !user.token) return { success: false, message: 'Non authentifié' };

        try {
            const isFormData = profileData instanceof FormData;
            const headers = { 
                'Accept': 'application/json',
                'Authorization': `Bearer ${user.token}`
            };
            if (!isFormData) {
                headers['Content-Type'] = 'application/json';
            }

            const response = await fetch(`${this.apiUrl}/profile/update`, {
                method: 'POST',
                headers: headers,
                body: isFormData ? profileData : JSON.stringify(profileData)
            });

            const data = await response.json();

            if (response.ok) {
                const updatedUser = { 
                    ...user, 
                    name: data.user.name, 
                    role: data.user.account_type,
                    job: data.user.job,
                    location: data.user.location,
                    about: data.user.about,
                    avatar: data.user.avatar
                };
                localStorage.setItem(this.storageKey, JSON.stringify(updatedUser));
                return { success: true, user: updatedUser };
            }
            
            return { success: false, message: data.message || 'Erreur lors de la mise à jour.' };

        } catch (error) {
            console.error('Erreur API Profile:', error);
            return { success: false, message: 'Erreur réseau lors de la mise à jour.' };
        }
    },

    showAuthModal(type = 'login', hardBlocking = false) {
        if (typeof AuthModal !== 'undefined') {
            AuthModal.open(type === 'register' ? 'register' : type, hardBlocking);
        } else if (typeof openAuthModal === 'function') {
            openAuthModal(type === 'register' ? 'signup' : type);
        } else {
            window.location.href = `auth.html?type=${type}&redirect=${encodeURIComponent(window.location.href)}`;
        }
    },

    checkPageAccess() {
        if (this.isAuthenticated()) return true;

        const publicPages = ['index.html', 'auth.html', 'search.html', 'profile-artisan.html', '/', ''];
        const path = window.location.pathname;
        const currentPage = path.split('/').pop() || 'index.html';
        
        if (!publicPages.includes(currentPage)) {
            console.log("Accès restreint à " + currentPage + " : Activation du modal d'authentification");
            sessionStorage.setItem('post_auth_redirect', window.location.href);
            
            setTimeout(() => {
                this.showAuthModal('login', true);
            }, 100);
            return false;
        }
        return true;
    },

    handleProtectedAction(callback, redirectUrl = null) {
        if (this.isAuthenticated()) {
            if (callback) callback();
            else if (redirectUrl) window.location.href = redirectUrl;
            return true;
        } else {
            if (redirectUrl) {
                sessionStorage.setItem('post_auth_redirect', redirectUrl);
            } else if (!callback) {
                sessionStorage.setItem('post_auth_redirect', window.location.href);
            }
            
            const publicPages = ['index.html', 'auth.html', '/', ''];
            const path = window.location.pathname;
            const currentPage = path.split('/').pop() || 'index.html';
            const isProtectedPage = !publicPages.includes(currentPage);
            
            this.showAuthModal('login', isProtectedPage);
            return false;
        }
    },

    getDashboardUrl(user = null) {
        const currentUser = user || this.getCurrentUser();
        const activeMode = localStorage.getItem('active_mode');
        const role = activeMode || currentUser?.role || currentUser?.account_type;

        if (role === 'artisan') return 'dashboard-artisan.html';
        if (role === 'admin') return 'admin-kyc.html';
        return 'dashboard-client.html';
    },

    handlePostAuthRedirect(user = null) {
        const redirectUrl = sessionStorage.getItem('post_auth_redirect');
        if (redirectUrl) {
            sessionStorage.removeItem('post_auth_redirect');
            window.location.href = redirectUrl;
        } else {
            window.location.href = this.getDashboardUrl(user);
        }
    }
};

// --- NETTOYAGE DES DONNÉES DE SIMULATION ---
// Si on trouve des jetons de simulation, on déconnecte l'utilisateur
(function() {
    const user = AuthManager.getCurrentUser();
    if (user && user.token && (user.token.startsWith('sim-') || user.token.startsWith('simulated-'))) {
        console.warn("DEBUG: Jeton de simulation détecté. Nettoyage du localStorage...");
        localStorage.removeItem('currentUser');
        localStorage.removeItem('artisan_accounts');
        localStorage.removeItem('artisan_users');
    }
})();

Object.assign(AuthManager, {
    getCurrentMode() {
        const mode = localStorage.getItem('active_mode');
        const user = this.getCurrentUser();
        if (mode && (!user?.roles || user.roles.includes(mode))) return mode;
        return user?.role || 'client';
    },

    setActiveMode(mode) {
        const user = this.getCurrentUser();
        if (!user) return;

        const roles = user.roles || [];
        if (roles.length && !roles.includes(mode)) return;

        user.role = mode;
        localStorage.setItem('active_mode', mode);
        localStorage.setItem(this.storageKey, JSON.stringify(user));
    },

    async switchMode(mode) {
        const user = this.getCurrentUser();
        if (!user || !user.token) {
            this.showAuthModal('login', true);
            return;
        }

        if (!user.roles || !user.roles.includes(mode)) {
            alert("Vous n'avez pas encore le profil " + mode + ".");
            return;
        }

        try {
            const response = await fetch(`${this.apiUrl}/roles/switch`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${user.token}`
                },
                body: JSON.stringify({ role: mode })
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || data.success === false) {
                alert(data.message || 'Impossible de changer de mode.');
                return;
            }
        } catch (error) {
            console.warn('Bascule role API indisponible, bascule locale conservee.', error);
        }

        this.setActiveMode(mode);
        window.location.href = this.getDashboardUrl({ ...user, role: mode });
    },

    async enableRole(role, payload = {}) {
        const user = this.getCurrentUser();
        if (!user || !user.token) {
            this.showAuthModal('login', true);
            return { success: false, message: 'Non authentifie.' };
        }

        const endpoint = role === 'artisan' ? 'enable-artisan' : 'enable-client';

        try {
            const response = await fetch(`${this.apiUrl}/roles/${endpoint}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${user.token}`
                },
                body: JSON.stringify(payload)
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok || data.success === false) {
                return { success: false, message: data.message || 'Impossible d activer ce profil.' };
            }

            const updatedUser = {
                ...user,
                ...data.user,
                roles: data.roles || data.user?.roles || user.roles || [],
                role: data.active_role || role,
                token: user.token
            };

            localStorage.setItem(this.storageKey, JSON.stringify(updatedUser));
            localStorage.setItem('active_mode', data.active_role || role);

            return { success: true, user: updatedUser, dashboard_url: data.dashboard_url };
        } catch (error) {
            console.error('Erreur activation role:', error);
            return { success: false, message: 'Serveur injoignable pendant l activation du profil.' };
        }
    },

    async enableRoleAndRedirect(role, payload = {}) {
        const result = await this.enableRole(role, payload);
        if (!result.success) {
            alert(result.message || 'Action impossible pour le moment.');
            return result;
        }

        window.location.href = result.dashboard_url || this.getDashboardUrl(result.user);
        return result;
    },

    getDashboardUrl(user = null) {
        const currentUser = user || this.getCurrentUser();
        const activeMode = localStorage.getItem('active_mode');
        const roles = currentUser?.roles || [];
        const role = (activeMode && (!roles.length || roles.includes(activeMode)))
            ? activeMode
            : (currentUser?.role || currentUser?.account_type);

        if (role === 'artisan') return 'dashboard-artisan.html';
        if (role === 'admin') return 'admin-kyc.html';
        return 'dashboard-client.html';
    }
});

window.AuthManager = AuthManager;

// --- INTERCEPTEUR GLOBAL DES REQUÊTES FETCH ---
// Si l'API renvoie une erreur 401 (Non autorisé / Token expiré), on déconnecte proprement l'utilisateur.
(function() {
    const originalFetch = window.fetch;
    window.fetch = async function(...args) {
        const response = await originalFetch.apply(this, args);
        
        // Si l'API renvoie 401 et qu'on n'est pas déjà en train de faire un POST /login
        if (response.status === 401 && !args[0].toString().includes('/login')) {
            console.warn("DEBUG: Jeton expiré ou invalide (Erreur 401). Déconnexion automatique...");
            AuthManager.logout();
        }
        
        return response;
    };
})();
