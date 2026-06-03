/**
 * js/auth-modal-shared.js
 * Centralized Authentication Modal for ArtisanConnect
 * Premium Glassmorphism Design + Ultra-High Performance.
 */

const AuthModal = {
    modalId: 'auth-modal',
    isHardBlocking: false,

    init() {
        if (document.getElementById(this.modalId)) return;

        const style = document.createElement('style');
        style.textContent = `
            #auth-modal {
                display: none;
                position: fixed;
                inset: 0;
                z-index: 99999;
                background-color: rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
                align-items: center;
                justify-content: center;
                animation: modalFadeIn 0.25s ease-out forwards;
            }
            @keyframes modalFadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            .modal-content-container {
                animation: modalSlideUp 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
                background: rgba(15, 23, 18, 0.8) !important;
                backdrop-filter: blur(25px) !important;
                -webkit-backdrop-filter: blur(25px) !important;
                border: 1px solid rgba(255, 255, 255, 0.1) !important;
                box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.8) !important;
                will-change: transform, opacity;
            }
            @keyframes modalSlideUp {
                from { transform: translateY(20px) scale(0.98); opacity: 0; }
                to { transform: translateY(0) scale(1); opacity: 1; }
            }
            body.modal-active > :not(#auth-modal) {
                filter: blur(8px) brightness(0.7);
                pointer-events: none;
                transition: filter 0.3s ease;
            }
            .modal-left-panel {
                background: linear-gradient(135deg, #1f2d24 0%, #0a0f0c 100%);
                position: relative;
                overflow: hidden;
            }
            .modal-left-panel::after {
                content: '';
                position: absolute;
                inset: 0;
                background: radial-gradient(circle at top left, rgba(90, 107, 94, 0.2), transparent 70%);
            }
            .modal-input-field {
                width: 100%;
                padding: 1rem 1.25rem;
                border-radius: 1.25rem;
                border: 1px solid rgba(255, 255, 255, 0.08);
                background: rgba(255, 255, 255, 0.02);
                color: #fff;
                outline: none;
                transition: all 0.2s;
                font-size: 0.9rem;
            }
            .modal-input-field:focus {
                border-color: #5a6b5e;
                background: rgba(255, 255, 255, 0.05);
                box-shadow: 0 0 0 4px rgba(90, 107, 94, 0.2);
            }
            .modal-btn-primary {
                width: 100%;
                background: linear-gradient(135deg, #5a6b5e 0%, #3d4a40 100%);
                color: white;
                font-weight: 800;
                padding: 1.2rem;
                border-radius: 1.25rem;
                transition: all 0.2s;
                text-transform: uppercase;
                letter-spacing: 0.1em;
                box-shadow: 0 10px 30px -5px rgba(90, 107, 94, 0.3);
            }
            .modal-btn-primary:hover {
                transform: translateY(-2px);
                filter: brightness(1.1);
            }
            .custom-scrollbar::-webkit-scrollbar { width: 4px; }
            .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
        `;
        document.head.appendChild(style);

        const modalHtml = `
            <div id="${this.modalId}">
                <div class="modal-content-container relative w-full max-w-[1050px] rounded-[40px] flex flex-col md:flex-row overflow-hidden shadow-2xl">
                    
                    <!-- Close Button -->
                    <button onclick="AuthModal.close()" class="absolute top-6 right-6 w-10 h-10 rounded-full bg-white/5 flex items-center justify-center text-white/50 hover:text-white hover:bg-red-500 transition-all z-50 border border-white/10">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>

                    <!-- Left: Branding -->
                    <div class="hidden md:flex w-[38%] modal-left-panel p-12 flex-col justify-between text-white z-10 border-r border-white/5">
                        <div class="space-y-8">
                            <div class="inline-flex items-center space-x-3 bg-white/5 backdrop-blur-xl px-5 py-2.5 rounded-full border border-white/10">
                                <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                                <span class="text-[10px] font-black uppercase tracking-[0.3em] text-white/80">ArtisanConnect PRO</span>
                            </div>
                            <h2 id="modal-welcome-title" class="text-4xl font-black leading-[1.1] tracking-tighter">
                                L'Excellence <br><span class="font-light italic text-white/50">sans compromis.</span>
                            </h2>
                            <p id="modal-welcome-desc" class="text-white/30 text-sm leading-relaxed max-w-[260px]">
                                Rejoignez le réseau n°1 des artisans qualifiés au Bénin.
                            </p>
                        </div>
                        <div class="flex items-center text-xl font-black font-poppins tracking-tighter">
                            <i class="fa-solid fa-hammer text-secondary mr-4 text-2xl"></i>
                            <span class="text-2xl">Artisan<span class="text-secondary">Connect</span></span>
                        </div>
                    </div>

                    <!-- Right: Forms -->
                    <div class="w-full md:w-[62%] p-10 md:p-16 max-h-[92vh] overflow-y-auto custom-scrollbar z-10 flex flex-col bg-black/20">
                        
                        <!-- Tab Switcher -->
                        <div class="relative flex bg-white/5 p-1.5 rounded-[1.75rem] mb-12 w-80 mx-auto border border-white/10 shadow-2xl">
                            <div id="modal-auth-slider" class="absolute inset-y-1.5 left-1.5 w-[calc(50%-6px)] bg-white/10 rounded-[1.5rem] shadow-xl transition-transform duration-300 ease-out z-0 border border-white/10"></div>
                            <button id="modal-btn-login" onclick="switchAuthTab('login')" class="flex-1 py-4 text-[11px] font-black uppercase tracking-[0.25em] text-white z-10">Connexion</button>
                            <button id="modal-btn-signup" onclick="switchAuthTab('register')" class="flex-1 py-4 text-[11px] font-medium uppercase tracking-[0.25em] text-white/40 z-10">Inscription</button>
                        </div>

                        <!-- Login Container -->
                        <div id="modal-login-container" class="space-y-8">
                            <div class="text-center">
                                <h3 class="text-4xl font-black text-white font-outfit mb-3 tracking-tight">Bienvenue</h3>
                                <p class="text-white/30 text-sm font-medium">Connectez-vous pour continuer.</p>
                            </div>
                            <form onsubmit="AuthModal.handleLogin(event)" class="space-y-6">
                                <div id="modal-login-error" class="hidden p-5 bg-red-500/10 border border-red-500/10 text-red-400 rounded-2xl text-[11px] font-bold text-center"></div>
                                <div class="space-y-5">
                                    <div class="group">
                                        <label class="block text-[10px] font-black text-white/30 mb-3 ml-5 uppercase tracking-[0.3em]">Identifiant</label>
                                        <input type="text" id="modal-login-phone" class="modal-input-field" placeholder="Email ou Numéro">
                                    </div>
                                    <div class="group">
                                        <div class="flex justify-between mb-3 ml-5 pr-5">
                                            <label class="text-[10px] font-black text-white/30 uppercase tracking-[0.3em]">Mot de passe</label>
                                            <a href="#" onclick="AuthModal.switchTab('forgot')" class="text-[9px] font-black text-secondary uppercase hover:underline">Oublié ?</a>
                                        </div>
                                        <input type="password" id="modal-login-password" class="modal-input-field" placeholder="••••••••">
                                    </div>
                                </div>
                                <button type="submit" id="modal-login-submit" class="modal-btn-primary !mt-12">Se connecter</button>
                            </form>
                        </div>

                        <!-- Register Container -->
                        <div id="modal-signup-container" class="hidden space-y-8">
                            <div class="text-center">
                                <h3 class="text-4xl font-black text-white font-outfit mb-3 tracking-tight">Inscription</h3>
                                <p class="text-white/30 text-sm font-medium">Rejoignez-nous en quelques secondes.</p>
                            </div>
                            <div class="flex space-x-4 mb-8">
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="modal_account_type" value="client" class="peer hidden" checked onchange="AuthModal.toggleAccountType()">
                                    <div class="border border-white/5 bg-white/[0.02] rounded-[2rem] p-5 text-center transition-all peer-checked:border-secondary peer-checked:bg-secondary/10">
                                        <h4 class="font-black text-[11px] text-white/40 uppercase tracking-tighter peer-checked:text-white">Client</h4>
                                    </div>
                                </label>
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="modal_account_type" value="artisan" class="peer hidden" onchange="AuthModal.toggleAccountType()">
                                    <div class="border border-white/5 bg-white/[0.02] rounded-[2rem] p-5 text-center transition-all peer-checked:border-primary peer-checked:bg-primary/10">
                                        <h4 class="font-black text-[11px] text-white/40 uppercase tracking-tighter peer-checked:text-white">Artisan</h4>
                                    </div>
                                </label>
                            </div>
                            <form onsubmit="AuthModal.handleRegister(event)" class="space-y-5">
                                <div id="modal-register-error" class="hidden p-5 bg-red-500/10 border border-red-500/10 text-red-400 rounded-2xl text-[11px] font-bold text-center"></div>
                                <div class="grid grid-cols-2 gap-5">
                                    <input type="text" id="modal-reg-firstname" class="modal-input-field" placeholder="Prénom">
                                    <input type="text" id="modal-reg-lastname" class="modal-input-field" placeholder="Nom">
                                </div>
                                <div id="modal-artisan-fields" class="hidden grid-cols-2 gap-5">
                                    <select id="modal-reg-metier" class="modal-input-field appearance-none">
                                        <option value="" disabled selected>Métier...</option>
                                        <option>Plomberie</option>
                                        <option>Électricité</option>
                                        <option>Menuiserie</option>
                                        <option>Peinture</option>
                                    </select>
                                    <input type="text" id="modal-reg-localite" class="modal-input-field" placeholder="Ville">
                                </div>
                                <div class="grid grid-cols-2 gap-5">
                                    <div class="relative">
                                        <span class="absolute left-6 top-1/2 -translate-y-1/2 text-white/30 font-bold text-xs">+229</span>
                                        <input type="tel" id="modal-reg-whatsapp" class="modal-input-field pl-16" placeholder="Numéro">
                                    </div>
                                    <input type="password" id="modal-reg-password" class="modal-input-field" placeholder="Mot de passe">
                                </div>
                                <input type="email" id="modal-reg-email" class="modal-input-field" placeholder="Email (Obligatoire pour OTP)">
                                <button type="submit" id="modal-btn-register-submit" class="modal-btn-primary !mt-12">S'inscrire</button>
                            </form>
                        </div>

                        <!-- Forgot Password Container -->
                        <div id="modal-forgot-container" class="hidden space-y-8">
                            <div class="text-center">
                                <h3 class="text-4xl font-black text-white font-outfit mb-3 tracking-tight">Récupération</h3>
                                <p class="text-white/30 text-sm font-medium">Entrez votre email pour recevoir un lien de réinitialisation.</p>
                            </div>
                            <form onsubmit="AuthModal.handleForgotPassword(event)" class="space-y-8">
                                <div id="modal-forgot-error" class="hidden p-5 rounded-2xl text-[11px] font-bold text-center"></div>
                                <div class="group">
                                    <label class="block text-[10px] font-black text-white/30 mb-3 ml-5 uppercase tracking-[0.3em]">Email du compte</label>
                                    <input type="email" id="modal-forgot-email" class="modal-input-field" placeholder="votre@email.com" required>
                                </div>
                                <button type="submit" id="modal-forgot-submit" class="modal-btn-primary">Envoyer le lien</button>
                                <p onclick="AuthModal.switchTab('login')" class="text-center text-[10px] text-white/20 uppercase tracking-widest font-bold cursor-pointer hover:text-white transition-colors">Retour à la connexion</p>
                            </form>
                        </div>

                        <!-- OTP Container -->
                        <div id="modal-otp-container" class="hidden space-y-8">
                            <div class="text-center">
                                <h3 class="text-4xl font-black text-white font-outfit mb-3 tracking-tight">Vérification</h3>
                                <p class="text-white/30 text-sm font-medium">Entrez le code a 6 chiffres envoye a <br><span id="modal-otp-email-display" class="text-secondary" data-otp-channel="email">votre email</span></p>
                            </div>
                            <form onsubmit="AuthModal.handleVerifyOTP(event)" class="space-y-8">
                                <div id="modal-otp-error" class="hidden p-5 bg-red-500/10 border border-red-500/10 text-red-400 rounded-2xl text-[11px] font-bold text-center"></div>
                                <div class="flex justify-center">
                                    <input type="text" id="modal-otp-code" class="modal-input-field text-center text-3xl font-black tracking-[0.5em] w-64" placeholder="000000" maxlength="6">
                                </div>
                                <button type="submit" id="modal-otp-submit" class="modal-btn-primary">Vérifier le compte</button>
                                <p onclick="AuthModal.handleResendOTP()" class="text-center text-[10px] text-white/20 uppercase tracking-widest font-bold cursor-pointer hover:text-white transition-colors">Renvoyer le code</p>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        `;
        const div = document.createElement('div');
        div.innerHTML = modalHtml.trim();
        document.body.appendChild(div.firstChild);
    },

    open(tab = 'login', hardBlocking = false) {
        this.init();
        this.isHardBlocking = hardBlocking;
        const modal = document.getElementById(this.modalId);
        if (!modal) return;

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        document.body.classList.add('modal-active');
        this.switchTab(tab);
    },

    close() {
        if (this.isHardBlocking) {
            AuthManager.redirectionAccueil();
            return;
        }
        const modal = document.getElementById(this.modalId);
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
            document.body.classList.remove('modal-active');
        }
    },

    switchTab(tab) {
        const loginContainer = document.getElementById('modal-login-container');
        const signupContainer = document.getElementById('modal-signup-container');
        const otpContainer = document.getElementById('modal-otp-container');
        const forgotContainer = document.getElementById('modal-forgot-container');
        const btnLogin = document.getElementById('modal-btn-login');
        const btnSignup = document.getElementById('modal-btn-signup');
        const slider = document.getElementById('modal-auth-slider');
        const welcomeTitle = document.getElementById('modal-welcome-title');
        const welcomeDesc = document.getElementById('modal-welcome-desc');

        if (!loginContainer || !signupContainer || !otpContainer || !forgotContainer) return;

        const isLogin = tab === 'login';
        const isRegister = tab === 'register';
        const isOTP = tab === 'otp';
        const isForgot = tab === 'forgot';

        loginContainer.classList.toggle('hidden', !isLogin);
        signupContainer.classList.toggle('hidden', !isRegister);
        otpContainer.classList.toggle('hidden', !isOTP);
        forgotContainer.classList.toggle('hidden', !isForgot);
        
        // Hide switcher if OTP or Forgot (sécurisé : vérif null)
        const switcher = document.querySelector('.relative.flex.bg-white\\/5');
        if (switcher) {
            switcher.style.display = (isOTP || isForgot) ? 'none' : 'flex';
        }

        if (isOTP) {
            welcomeTitle.innerHTML = 'Sécurité <br><span class="font-light italic text-white/50">maximale.</span>';
            welcomeDesc.innerText = 'Veuillez valider votre identité pour activer votre accès.';
            return;
        }

        if (isForgot) {
            welcomeTitle.innerHTML = 'Accès <br><span class="font-light italic text-white/50">perdu ?</span>';
            welcomeDesc.innerText = 'Ne vous inquiétez pas, nous allons vous aider à le retrouver.';
            return;
        }

        slider.style.transform = isLogin ? 'translateX(0)' : 'translateX(calc(100% + 4px))';
        
        btnLogin.classList.toggle('font-black', isLogin);
        btnLogin.classList.toggle('text-white', isLogin);
        btnLogin.classList.toggle('text-white/40', !isLogin);
        
        btnSignup.classList.toggle('font-black', !isLogin);
        btnSignup.classList.toggle('text-white', !isLogin);
        btnSignup.classList.toggle('text-white/40', isLogin);

        if (isLogin) {
            welcomeTitle.innerHTML = 'L\'Excellence <br><span class="font-light italic text-white/50">sans compromis.</span>';
            welcomeDesc.innerText = 'Rejoignez le réseau n°1 des artisans qualifiés au Bénin.';
        } else {
            welcomeTitle.innerHTML = 'Rejoignez <br><span class="font-light italic text-white/50">l\'élite du métier.</span>';
            welcomeDesc.innerText = 'Créez votre profil et recevez vos premiers clients.';
        }
    },

    async handleLogin(event) {
        event.preventDefault();
        const phone = document.getElementById('modal-login-phone').value.trim();
        const password = document.getElementById('modal-login-password').value;
        const submitBtn = document.getElementById('modal-login-submit');
        const errorDiv = document.getElementById('modal-login-error');
        let shouldRedirect = false;

        errorDiv.classList.add('hidden');
        errorDiv.innerText = '';
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-3"></i>...';

        try {
            const result = await AuthManager.login(phone, password);
            if (!result.success) {
                if (result.requires_verification) {
                    const otpDisplay = document.getElementById('modal-otp-email-display');
                    if (otpDisplay) {
                        otpDisplay.innerText = result.identifier || result.email || result.phone;
                        otpDisplay.dataset.otpChannel = result.otp_channel || (result.email ? 'email' : 'sms');
                    }
                    this.switchTab('otp');

                    const otpErrorDiv = document.getElementById('modal-otp-error');
                    if (otpErrorDiv) {
                        otpErrorDiv.innerText = "Votre compte n'est pas encore vérifié. Veuillez valider le code OTP.";
                        otpErrorDiv.classList.remove('hidden');
                    }
                    return;
                }
                errorDiv.classList.remove('bg-green-500/10', 'border-green-500/20', 'text-green-400');
                errorDiv.classList.add('bg-red-500/10', 'border-red-500/10', 'text-red-400');
                errorDiv.innerText = result.message;
                errorDiv.classList.remove('hidden');
                return;
            }

            shouldRedirect = true;
            errorDiv.classList.remove('bg-red-500/10', 'border-red-500/10', 'text-red-400');
            errorDiv.classList.add('bg-green-500/10', 'border-green-500/20', 'text-green-400');
            errorDiv.innerText = 'Connexion réussie. Redirection vers votre espace...';
            errorDiv.classList.remove('hidden');
            submitBtn.innerHTML = '<i class="fa-solid fa-circle-check mr-3"></i>Connexion réussie';
            setTimeout(() => AuthManager.handlePostAuthRedirect(result.user), 700);
        } catch (e) {
            console.error(e);
            errorDiv.classList.remove('bg-green-500/10', 'border-green-500/20', 'text-green-400');
            errorDiv.classList.add('bg-red-500/10', 'border-red-500/10', 'text-red-400');
            errorDiv.innerText = 'Erreur de connexion. Veuillez réessayer.';
            errorDiv.classList.remove('hidden');
        } finally {
            if (!shouldRedirect) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Se connecter';
            }
        }
    },

    toggleAccountType() {
        const role = document.querySelector('input[name="modal_account_type"]:checked').value;
        const artisanFields = document.getElementById('modal-artisan-fields');
        if (role === 'artisan') {
            artisanFields.classList.remove('hidden');
            artisanFields.classList.add('grid');
        } else {
            artisanFields.classList.add('hidden');
            artisanFields.classList.remove('grid');
        }
    },

    async handleRegister(event) {
        event.preventDefault();
        const errorDiv = document.getElementById('modal-register-error');
        errorDiv.classList.add('hidden');

        const role = document.querySelector('input[name="modal_account_type"]:checked').value;
        const firstname = document.getElementById('modal-reg-firstname').value.trim();
        const lastname = document.getElementById('modal-reg-lastname').value.trim();
        const whatsapp = document.getElementById('modal-reg-whatsapp').value.trim();
        const password = document.getElementById('modal-reg-password').value;
        const email = document.getElementById('modal-reg-email').value.trim();

        if (!firstname || !lastname || !whatsapp || !password) {
            errorDiv.innerText = "Veuillez remplir tous les champs obligatoires.";
            errorDiv.classList.remove('hidden');
            return;
        }

        const userData = {
            name: `${firstname} ${lastname}`,
            phone: whatsapp,
            password: password,
            roles: [role]
        };

        if (email) userData.email = email;

        if (role === 'artisan') {
            const metierEl = document.getElementById('modal-reg-metier');
            const localiteEl = document.getElementById('modal-reg-localite');
            if (!metierEl.value || !localiteEl.value.trim()) {
                errorDiv.innerText = "Veuillez préciser votre métier et votre ville.";
                errorDiv.classList.remove('hidden');
                return;
            }
            userData.metier = metierEl.value;
            userData.ville = localiteEl.value.trim();
        }

        if (navigator.geolocation) {
            try {
                const position = await new Promise((resolve, reject) => {
                    navigator.geolocation.getCurrentPosition(resolve, reject, {
                        enableHighAccuracy: true,
                        timeout: 5000,
                        maximumAge: 300000
                    });
                });
                userData.latitude = position.coords.latitude;
                userData.longitude = position.coords.longitude;
            } catch (e) {
                console.warn("Position non disponible pendant l'inscription");
            }
        }

        const btn = document.getElementById('modal-btn-register-submit');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-3"></i>...';
        btn.disabled = true;

        try {
            const result = await AuthManager.register(userData);
            if (result.success) {
                // Succès : Passer à l'écran OTP
                const otpDisplay = document.getElementById('modal-otp-email-display');
                otpDisplay.innerText = result.identifier || result.email || result.phone;
                otpDisplay.dataset.otpChannel = result.otp_channel || (result.email ? 'email' : 'sms');
                this.switchTab('otp');
                
                // En mode debug, on peut pré-remplir le code pour faciliter les tests
                if (result.debug_otp) {
                    console.log("DEBUG OTP:", result.debug_otp);
                    // document.getElementById('modal-otp-code').value = result.debug_otp;
                }
            } else {
                errorDiv.innerText = result.message || "Erreur lors de l'inscription.";
                errorDiv.classList.remove('hidden');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        } catch (e) {
            console.error(e);
            errorDiv.innerText = "Erreur de connexion.";
            errorDiv.classList.remove('hidden');
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    },

    async handleVerifyOTP(event) {
        event.preventDefault();
        const otp = document.getElementById('modal-otp-code').value.trim();
        const identifier = document.getElementById('modal-otp-email-display').innerText;
        const btn = document.getElementById('modal-otp-submit');
        const errorDiv = document.getElementById('modal-otp-error');

        if (otp.length !== 6) {
            errorDiv.innerText = "Veuillez entrer un code à 6 chiffres.";
            errorDiv.classList.remove('hidden');
            return;
        }

        errorDiv.classList.add('hidden');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-3"></i>Vérification...';

        try {
            const result = await AuthManager.verifyOTP(identifier, otp);
            if (result.success) {
                errorDiv.classList.remove('bg-red-500/10', 'text-red-400');
                errorDiv.classList.add('bg-green-500/10', 'border-green-500/20', 'text-green-400');
                errorDiv.innerText = "Compte vérifié ! Redirection...";
                errorDiv.classList.remove('hidden');
                
                setTimeout(() => {
                    AuthManager.handlePostAuthRedirect(result.user);
                }, 1500);
            } else {
                errorDiv.innerText = result.message || "Code invalide.";
                errorDiv.classList.remove('hidden');
                btn.disabled = false;
                btn.innerHTML = 'Vérifier le compte';
            }
        } catch (e) {
            errorDiv.innerText = "Erreur réseau.";
            errorDiv.classList.remove('hidden');
            btn.disabled = false;
            btn.innerHTML = 'Vérifier le compte';
        }
    },

    async handleResendOTP() {
        const display = document.getElementById('modal-otp-email-display');
        const errorDiv = document.getElementById('modal-otp-error');
        const identifier = display ? display.innerText.trim() : '';
        const otpChannel = display ? display.dataset.otpChannel : null;

        if (!identifier) return;

        errorDiv.classList.add('hidden');
        const result = await AuthManager.resendOTP(identifier, otpChannel);
        errorDiv.innerText = result.message || (result.success ? 'Code renvoye.' : 'Erreur lors du renvoi.');
        errorDiv.classList.remove('hidden');

        if (result.success) {
            errorDiv.classList.remove('bg-red-500/10', 'text-red-400');
            errorDiv.classList.add('bg-green-500/10', 'border-green-500/20', 'text-green-400');
            if (result.debug_otp) console.log('DEBUG OTP:', result.debug_otp);
        } else {
            errorDiv.classList.remove('bg-green-500/10', 'border-green-500/20', 'text-green-400');
            errorDiv.classList.add('bg-red-500/10', 'text-red-400');
        }
    },
    async handleForgotPassword(event) {
        event.preventDefault();
        const email = document.getElementById('modal-forgot-email').value.trim();
        const btn = document.getElementById('modal-forgot-submit');
        const errorDiv = document.getElementById('modal-forgot-error');

        if (!email) return;

        errorDiv.classList.add('hidden');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-3"></i>Envoi...';

        try {
            const result = await AuthManager.forgotPassword(email);
            if (result.success) {
                errorDiv.classList.remove('bg-red-500/10', 'text-red-400');
                errorDiv.classList.add('bg-green-500/10', 'border-green-500/20', 'text-green-400');
                errorDiv.innerText = "Lien envoyé ! Vérifiez votre boîte mail.";
                errorDiv.classList.remove('hidden');
            } else {
                errorDiv.classList.remove('bg-green-500/10', 'text-green-400');
                errorDiv.classList.add('bg-red-500/10', 'text-red-400');
                errorDiv.innerText = result.message || "Email inconnu.";
                errorDiv.classList.remove('hidden');
                btn.disabled = false;
                btn.innerHTML = 'Envoyer le lien';
            }
        } catch (e) {
            errorDiv.innerText = "Erreur réseau.";
            errorDiv.classList.remove('hidden');
            btn.disabled = false;
            btn.innerHTML = 'Envoyer le lien';
        }
    }
};

window.openAuthModal = (tab = 'login') => AuthModal.open(tab);
window.closeAuthModal = () => AuthModal.close();
window.switchAuthTab = (tab) => AuthModal.switchTab(tab);

document.addEventListener('DOMContentLoaded', () => AuthModal.init());
