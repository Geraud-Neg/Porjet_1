// js/auth-v2.js
// Système d'Authentification - Mode Hybride (API + Simulation Locale)

// Alerte pour confirmer que le nouveau script est bien chargé (à supprimer plus tard)
console.log("DEBUG: Système d'Authentification Chargé (Version 3.1)");

const AuthManager = {
    storageKey: 'currentUser',
    usersKey: 'artisan_accounts',
    
    // URL de l'API Laravel
    apiUrl: window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' || window.location.protocol === 'file:' 
            ? 'http://127.0.0.1:8000/api' 
            : 'artisanConnectBackend/public/api',

    // Simulation de base de données locale
    getUsers() {
        const users = localStorage.getItem(this.usersKey);
        if(!users) {
            const defaultUsers = [
                { id: 'admin_1', email: 'admin@artisan.com', password: 'admin', role: 'admin', name: 'Administrateur' },
                { id: 'client_1', email: 'client@artisan.com', password: 'client', role: 'client', name: 'Client Test' },
                { id: 'artisan_1', email: 'artisan@artisan.com', password: 'artisan', role: 'artisan', name: 'Artisan Test' }
            ];
            localStorage.setItem(this.usersKey, JSON.stringify(defaultUsers));
            return defaultUsers;
        }
        return JSON.parse(users);
    },

    getCurrentUser() {
        const user = localStorage.getItem(this.storageKey);
        return user ? JSON.parse(user) : null;
    },

    isAuthenticated() {
        const user = this.getCurrentUser();
        return !!(user && user.token && user.token !== 'undefined' && user.token !== 'null');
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
                    role: data.user.account_type, 
                    token: data.access_token,
                    job: data.user.job,
                    location: data.user.location,
                    about: data.user.about,
                    avatar: data.user.avatar
                };
                localStorage.setItem(this.storageKey, JSON.stringify(currentUser));
                return { success: true, user: currentUser };
            }
            
            // Si l'API renvoie une erreur mais que c'est un compte de simulation, on l'autorise (Mode Démo)
            const localUsers = this.getUsers();
            const simulatedUser = localUsers.find(u => u.email === normalizedEmail && u.password === password);
            
            if (simulatedUser) {
                console.log("Connexion via mode simulation (Démo)");
                const currentUser = { ...simulatedUser, token: 'simulated-token-' + Date.now() };
                localStorage.setItem(this.storageKey, JSON.stringify(currentUser));
                return { success: true, user: currentUser };
            }

            return { success: false, message: data.message || 'Identifiants incorrects.' };

        } catch (error) {
            console.error('Erreur de connexion API:', error);
            
            // Fallback total sur la simulation si le serveur est éteint
            const localUsers = this.getUsers();
            const simulatedUser = localUsers.find(u => u.email === normalizedEmail && u.password === password);
            
            if (simulatedUser) {
                console.log("Serveur injoignable : Mode simulation activé");
                const currentUser = { ...simulatedUser, token: 'simulated-token-' + Date.now() };
                localStorage.setItem(this.storageKey, JSON.stringify(currentUser));
                return { success: true, user: currentUser };
            }

            return { 
                success: false, 
                message: 'Le serveur est injoignable et ce compte n\'existe pas en mode simulation.' 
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
                const currentUser = { 
                    id: data.user.id, 
                    name: data.user.name, 
                    email: data.user.email, 
                    role: data.user.account_type, 
                    token: data.access_token 
                };
                localStorage.setItem(this.storageKey, JSON.stringify(currentUser));
                return { success: true, user: currentUser };
            }
            
            return { 
                success: false, 
                message: data.message || 'Erreur lors de l\'inscription.',
                errors: data.errors 
            };

        } catch (error) {
            console.error('Erreur d\'inscription API:', error);
            
            // Simulation d'inscription si le serveur est éteint (Mode Démo)
            const newUser = {
                id: 'sim_' + Date.now(),
                ...userData,
                role: userData.account_type,
                token: 'sim-token-' + Date.now()
            };
            
            const users = this.getUsers();
            users.push(newUser);
            localStorage.setItem(this.usersKey, JSON.stringify(users));
            localStorage.setItem(this.storageKey, JSON.stringify(newUser));
            
            return { success: true, user: newUser, message: 'Inscription réussie (Mode Simulation)' };
        }
    },

    normalizeEmail(email) {
        return email ? email.trim().toLowerCase() : '';
    },

    async logout() {
        localStorage.removeItem(this.storageKey);
        window.location.href = 'index.html';
    },

    getDashboardUrl(user = null) {
        const currentUser = user || this.getCurrentUser();
        const role = currentUser?.role || currentUser?.account_type;

        if (role === 'artisan') return 'dashboard-artisan.html';
        if (role === 'admin') return 'admin-kyc.html';
        return 'dashboard-client.html';
    },

    requireAuth(resumeUrl = null, type = 'login') {
        if (!this.isAuthenticated()) {
            let url = 'auth.html';
            const params = [];
            
            if (type) {
                params.push(`type=${type}`);
            }
            if (resumeUrl) {
                params.push(`redirect=${encodeURIComponent(resumeUrl)}`);
            }
            
            if (params.length > 0) {
                url += '?' + params.join('&');
            }
            
            window.location.href = url;
            return false;
        }
        return true;
    },

    async refreshCurrentUser() {
        const user = this.getCurrentUser();
        if (!user || !user.token || user.token.startsWith('simulated-')) return user;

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
                    name: data.user.name, 
                    role: data.user.account_type,
                    job: data.user.job,
                    location: data.user.location,
                    about: data.user.about,
                    avatar: data.user.avatar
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
                // Mettre à jour l'utilisateur stocké localement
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
            console.error('Erreur API Profile (Mode Simulation):', error);
            
            // Helper to convert File to Base64
            const fileToBase64 = (file) => new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = () => resolve(reader.result);
                reader.onerror = error => reject(error);
            });

            // Mode Simulation
            let updatedUser = { ...user };
            
            if (profileData instanceof FormData) {
                // We use for...of with await to handle Base64 conversion
                for (let [key, value] of profileData.entries()) {
                    if (value instanceof File) {
                        try {
                            const b64 = await fileToBase64(value);
                            if (key === 'portfolio_images[]') {
                                if (!updatedUser.portfolio) updatedUser.portfolio = [];
                                updatedUser.portfolio.push(b64);
                            } else {
                                updatedUser[key] = b64;
                            }
                        } catch (e) {
                            console.error("Erreur conversion Base64", e);
                        }
                    } else if (key !== '_method') {
                        updatedUser[key] = value;
                    }
                }
            } else {
                updatedUser = { ...user, ...profileData };
            }
            
            // 1. Update current logged in user
            localStorage.setItem(this.storageKey, JSON.stringify(updatedUser));

            // 2. Sync with the global artisans list for simulation
            const artisans = JSON.parse(localStorage.getItem('artisan_users') || '[]');
            const idx = artisans.findIndex(a => String(a.id) === String(updatedUser.id));
            if (idx !== -1) {
                artisans[idx] = { ...artisans[idx], ...updatedUser };
            } else {
                artisans.push(updatedUser);
            }
            localStorage.setItem('artisan_users', JSON.stringify(artisans));

            return { success: true, user: updatedUser, message: 'Profil mis à jour localement (Mode Démo)' };
        }
    },

    showAuthModal(type = 'login') {
        window.location.href = `auth.html?type=${type}`;
    }
};

window.AuthManager = AuthManager;
