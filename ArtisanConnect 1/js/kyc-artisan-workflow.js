/**
 * kyc-artisan-workflow.js — Workflow KYC Artisan (Trust & Safety)
 * Gère les 3 étapes : Identité → Diplômes/CQM → Réalisations
 * Synchronisation parfaite avec notifications toast + admin
 */

const KycArtisanWorkflow = {
    // État interne
    state: {
        identity: { selfie: null, front: null, back: null, submitted: false, validated: false, status: 'none' },
        diploma: { file: null, submitted: false, validated: false, status: 'none' },
        portfolio: { files: [], validated: false, status: 'none' },
    },

    // Types de capture
    captureType: null,
    cameraStream: null,

    /**
     * Initialisation : charge l'état depuis l'API ou localStorage
     */
    async init() {
        await this.loadStatusFromApi();
        this.renderProgress();
        this.renderStepUI();
    },

    /**
     * Récupère le statut KYC depuis l'API
     */
    async loadStatusFromApi() {
        const user = AuthManager.getCurrentUser();
        if (!user) return;
        try {
            const resp = await fetch(`${AuthManager.apiUrl}/kyc/status`, {
                headers: {
                    'Authorization': `Bearer ${user.token}`,
                    'Accept': 'application/json'
                }
            });
            const data = await resp.json();
            if (data.success && data.kyc) {
                const k = data.kyc;
                this.state.identity.status = k.identity_status || 'none';
                this.state.identity.validated = k.identity_status === 'verified';
                this.state.identity.submitted = k.identity_status !== 'unverified';
                this.state.diploma.status = k.diploma_status || 'none';
                this.state.diploma.validated = k.diploma_status === 'verified';
                this.state.diploma.submitted = k.diploma_status !== 'unverified';
                this.state.portfolio.status = k.work_status || 'none';
                this.state.portfolio.validated = k.work_status === 'verified';
            }
        } catch (e) {
            console.warn('KYC status API error:', e);
        }
    },

    /**
     * Calcule le pourcentage de progression
     */
    getProgress() {
        if (this.state.portfolio.validated) return 100;
        if (this.state.diploma.validated) return 70;
        if (this.state.identity.validated) return 40;
        if (this.state.identity.submitted) return 25;
        return 10;
    },

    /**
     * Met à jour la barre de progression et les badges
     */
    renderProgress() {
        const progress = this.getProgress();
        const bar = document.getElementById('trust-progress-bar');
        const pill = document.getElementById('trust-progress-pill');
        const text = document.getElementById('trust-progress-text');
        const finalMsg = document.getElementById('trust-final-message');

        if (bar) {
            bar.style.width = `${progress}%`;
            bar.style.transition = 'width 0.6s cubic-bezier(0.16, 1, 0.3, 1)';
        }
        if (pill) pill.textContent = `${progress}% complété`;
        if (text) {
            if (progress < 40) text.textContent = '🔹 Étape 1 sur 3 : Vérification d\'identité';
            else if (progress < 70) text.textContent = '🔹 Étape 2 sur 3 : Diplôme / CQM';
            else if (progress < 100) text.textContent = '🔹 Étape 3 sur 3 : Portfolio / Réalisations';
            else text.textContent = '✅ Workflow complété — Compte en approbation';
        }
        if (finalMsg) {
            finalMsg.textContent = progress === 100
                ? '✅ Toutes les étapes sont complétées. Votre profil est en cours d\'approbation finale par notre équipe.'
                : '📋 Complétez les étapes ci-dessous pour activer votre profil public.';
        }

        // Mise à jour des badges d'étape
        this.updateStepBadge('step1-badge', this.state.identity);
        this.updateStepBadge('step2-badge', this.state.diploma);
        this.updateStepBadge('step3-badge', this.state.portfolio);

        // Activer/désactiver les étapes
        this.toggleStep('step1-content', true);
        this.toggleStep('step2-content', this.state.identity.validated);
        this.toggleStep('step3-content', this.state.diploma.validated);
    },

    updateStepBadge(elementId, stepState) {
        const badge = document.getElementById(elementId);
        if (!badge) return;
        if (stepState.validated) {
            badge.className = 'step-badge verified';
            badge.innerHTML = '<i class="fa-solid fa-check-circle mr-1"></i> Validé';
        } else if (stepState.submitted) {
            badge.className = 'step-badge pending';
            badge.innerHTML = '<i class="fa-solid fa-clock mr-1"></i> En attente';
        } else if (stepState === this.state.identity || this.canAccessStep(elementId)) {
            badge.className = 'step-badge available';
            badge.innerHTML = '<i class="fa-solid fa-circle-up mr-1"></i> Disponible';
        } else {
            badge.className = 'step-badge locked';
            badge.innerHTML = '<i class="fa-solid fa-lock mr-1"></i> Bloqué';
        }
    },

    canAccessStep(elementId) {
        // L'étape 1 est toujours accessible
        if (elementId === 'step1-badge') return true;
        // L'étape 2 nécessite l'identité validée
        if (elementId === 'step2-badge') return this.state.identity.validated;
        // L'étape 3 nécessite le diplôme validé
        if (elementId === 'step3-badge') return this.state.diploma.validated;
        return false;
    },

    toggleStep(elementId, enabled) {
        const content = document.getElementById(elementId);
        if (!content) return;
        if (enabled) {
            content.classList.remove('opacity-50', 'pointer-events-none', 'grayscale');
        } else {
            content.classList.add('opacity-50', 'pointer-events-none', 'grayscale');
        }
    },

    /**
     * Met à jour l'UI des étapes (verrouillage/déverrouillage)
     */
    renderStepUI() {
        this.renderProgress();
        
        // Gestion des boutons
        const identityBtn = document.getElementById('btn-submit-kyc-identity');
        const identityReady = !!(this.state.identity.selfie && this.state.identity.front && this.state.identity.back);
        if (identityBtn) identityBtn.disabled = !identityReady || this.state.identity.validated || this.state.identity.submitted;

        const diplomaBtn = document.getElementById('btn-submit-diploma');
        const diplomaFile = document.getElementById('kyc-diploma-file');
        if (diplomaBtn) diplomaBtn.disabled = !this.state.identity.validated || !diplomaFile?.files?.[0] || this.state.diploma.submitted;
    },

    // ================================================================
    // ÉTAPE 1 : CAPTURE CAMERA
    // ================================================================

    openCamera(type) {
        const modal = document.getElementById('kyc-camera-modal');
        const title = document.getElementById('kyc-camera-title');
        const circleGuide = document.getElementById('kyc-camera-guide-circle');
        const rectGuide = document.getElementById('kyc-camera-guide-rect');
        const video = document.getElementById('kyc-camera-video');

        this.captureType = type;
        const isSelfie = type === 'selfie';
        title.textContent = isSelfie ? '📸 Selfie frontal' : (type === 'front' ? '🪪 Scan carte (Recto)' : '🪪 Scan carte (Verso)');
        circleGuide.classList.toggle('hidden', !isSelfie);
        rectGuide.classList.toggle('hidden', isSelfie);

        // Message guide
        const hint = document.getElementById('kyc-recadrage-hint');
        if (hint) {
            hint.textContent = isSelfie
                ? '🧑 Placez votre visage dans le cercle pour un auto-portrait parfait'
                : '📄 Cadrez la carte d\'identité dans le rectangle';
            hint.classList.remove('hidden');
        }

        navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: isSelfie ? 'user' : 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            },
            audio: false
        }).then(stream => {
            this.cameraStream = stream;
            video.srcObject = stream;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modal.querySelector('.modal-box')?.classList.remove('scale-95');
            }, 10);
        }).catch(() => {
            ChatManager.showToast('📵 Impossible d\'accéder à la caméra.', 3000, 'error');
        });
    },

    closeCamera() {
        const modal = document.getElementById('kyc-camera-modal');
        modal.classList.add('opacity-0');
        modal.querySelector('.modal-box')?.classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 300);
        if (this.cameraStream) {
            this.cameraStream.getTracks().forEach(t => t.stop());
            this.cameraStream = null;
        }
    },

    capturePhoto() {
        const video = document.getElementById('kyc-camera-video');
        if (!video || !this.captureType) return;
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth || 1080;
        canvas.height = video.videoHeight || 1080;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        canvas.toBlob((blob) => {
            if (!blob) return;
            const file = new File([blob], `kyc_${this.captureType}_${Date.now()}.jpg`, { type: 'image/jpeg' });
            this.state.identity[this.captureType] = file;

            const previewId = this.captureType === 'selfie' ? 'kyc-selfie-preview'
                : this.captureType === 'front' ? 'kyc-front-preview' : 'kyc-back-preview';
            const preview = document.getElementById(previewId);
            if (preview) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('bg-gray-100');
            }

            // Vérification du ratio pour le selfie
            if (this.captureType === 'selfie') {
                const ratio = canvas.width / canvas.height;
                const hint = document.getElementById('kyc-recadrage-hint');
                if (hint) {
                    if (ratio > 0.9 && ratio < 1.1) {
                        hint.textContent = '✅ Cadrage parfait !';
                        hint.className = 'text-xs text-green-600 font-medium';
                    } else {
                        hint.textContent = '⚠️ Ratio inhabituel, vérifiez le cadrage';
                        hint.className = 'text-xs text-amber-600 font-medium';
                    }
                }
            }

            this.closeCamera();
            this.renderStepUI();
            ChatManager.showToast('📸 Photo capturée avec succès', 2000, 'success');
        }, 'image/jpeg', 0.92);
    },

    // ================================================================
    // ÉTAPE 1 : SOUMISSION IDENTITÉ
    // ================================================================

    async submitIdentity() {
        const btn = document.getElementById('btn-submit-kyc-identity');
        const user = AuthManager.getCurrentUser();
        if (!this.state.identity.selfie || !this.state.identity.front || !this.state.identity.back) {
            ChatManager.showToast('📸 Veuillez capturer selfie + recto + verso de la carte.', 4000, 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('identity_front', this.state.identity.front);
        formData.append('identity_back', this.state.identity.back);
        formData.append('selfie', this.state.identity.selfie);
        formData.append('identity_type', 'CNI');

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>Soumission en cours...';
        
        try {
            const response = await fetch(`${AuthManager.apiUrl}/kyc/identity`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${user.token}`,
                    'Accept': 'application/json'
                },
                body: formData
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Échec de la soumission');
            }

            this.state.identity.submitted = true;
            this.state.identity.status = 'pending_verification';
            this.renderProgress();
            
            // Toast synchronisé
            ChatManager.showToast('✅ Identité soumise ! L\'OCR analyse vos documents. Progression à 25%.', 5000, 'success');
            
        } catch (error) {
            ChatManager.showToast('❌ ' + (error.message || 'Erreur réseau lors de la soumission KYC'), 4000, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Soumettre l\'identité';
        }
    },

    // ================================================================
    // ÉTAPE 2 : DIPLÔME
    // ================================================================

    async submitDiploma() {
        const input = document.getElementById('kyc-diploma-file');
        const user = AuthManager.getCurrentUser();
        const btn = document.getElementById('btn-submit-diploma');

        if (!this.state.identity.validated) {
            ChatManager.showToast('🔒 Veuillez d\'abord valider votre identité (Étape 1).', 4000, 'warning');
            return;
        }
        if (!input?.files?.[0]) {
            ChatManager.showToast('📄 Veuillez sélectionner votre diplôme ou CQM.', 4000, 'warning');
            return;
        }

        this.state.diploma.file = input.files[0];
        
        const formData = new FormData();
        formData.append('diploma', this.state.diploma.file);
        
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>Soumission en cours...';
        }

        try {
            const response = await fetch(`${AuthManager.apiUrl}/kyc/diploma`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${user.token}`,
                    'Accept': 'application/json'
                },
                body: formData
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Échec de la soumission du diplôme');
            }

            this.state.diploma.submitted = true;
            this.state.diploma.status = 'pending';
            this.renderProgress();
            ChatManager.showToast('📜 Diplôme soumis avec succès ! En attente de validation par notre équipe.', 5000, 'success');
        } catch (error) {
            ChatManager.showToast('❌ ' + (error.message || 'Erreur réseau lors de la soumission du diplôme'), 4000, 'error');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = 'Soumettre le diplôme';
            }
        }
    },

    // ================================================================
    // ÉTAPE 3 : PORTFOLIO / RÉALISATIONS
    // ================================================================

    handlePortfolioUpload(input) {
        const container = document.getElementById('portfolio-preview-container');
        if (!container || !input?.files?.length) return;
        
        Array.from(input.files).forEach((file) => {
            const thumb = document.createElement('div');
            thumb.className = 'relative group portfolio-item';
            thumb.innerHTML = `
                <img src="${URL.createObjectURL(file)}" class="w-full h-24 object-cover rounded-xl border-2 border-gray-100 group-hover:border-primary transition-all duration-200">
                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/30 rounded-xl transition-all duration-200 flex items-center justify-center">
                    <button type="button" class="opacity-0 group-hover:opacity-100 w-8 h-8 rounded-full bg-white/90 shadow-lg flex items-center justify-center text-red-500 hover:bg-red-500 hover:text-white transition-all" onclick="this.closest('.portfolio-item').remove(); KycArtisanWorkflow.recalcPortfolio();">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
                <div class="absolute bottom-1 right-1 bg-green-500 text-white text-[8px] px-1.5 py-0.5 rounded font-bold opacity-0 group-hover:opacity-100 transition-opacity">
                    ✓
                </div>
            `;
            container.appendChild(thumb);
        });
        this.recalcPortfolio();
    },

    async submitPortfolioFinal() {
        const user = AuthManager.getCurrentUser();
        const input = document.getElementById('kyc-portfolio-files'); // Assumant que c'est l'id de l'input file
        const btn = document.getElementById('btn-submit-portfolio');

        if (!this.state.diploma.validated) {
            ChatManager.showToast('🔒 Veuillez d\'abord valider votre diplôme (Étape 2).', 4000, 'warning');
            return;
        }

        const filesArray = Array.from(input?.files || []);
        if (filesArray.length < 2) {
            ChatManager.showToast('📷 Veuillez ajouter au moins 2 photos de réalisations.', 4000, 'warning');
            return;
        }

        const formData = new FormData();
        filesArray.forEach((file) => formData.append('photos[]', file));

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>Soumission en cours...';
        }

        try {
            const response = await fetch(`${AuthManager.apiUrl}/kyc/portfolio`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${user.token}`,
                    'Accept': 'application/json'
                },
                body: formData
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Échec de la soumission du portfolio');
            }

            this.state.portfolio.files = filesArray;
            this.state.portfolio.validated = false;
            this.state.portfolio.submitted = true;
            this.state.portfolio.status = 'pending';
            
            this.renderProgress();
            ChatManager.showToast('🎉 Portfolio complété et soumis ! Votre profil est en cours d\'approbation finale.', 5000, 'success');
        } catch (error) {
            ChatManager.showToast('❌ ' + (error.message || 'Erreur réseau lors de la soumission du portfolio'), 4000, 'error');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = 'Soumettre le portfolio';
            }
        }
    },

    recalcPortfolio() {
        const count = document.querySelectorAll('#portfolio-preview-container > .portfolio-item').length;
        const validatedLocally = count >= 2 && this.state.diploma.validated;
        
        // This is just a visual validation before submit. Real validation is on backend.
        const btn = document.getElementById('btn-submit-portfolio');
        if (btn) btn.disabled = !validatedLocally;

        const hint = document.getElementById('portfolio-count-hint');
        if (hint) {
            hint.innerHTML = count >= 2
                ? `<span class="text-green-600 font-bold"><i class="fa-solid fa-check-circle mr-1"></i> ${count} réalisation(s) — Critère atteint ✅</span>`
                : `<span class="text-gray-500">📷 ${count} réalisation(s) ajoutée(s). Minimum 2 requis.</span>`;
        }
    },

    // ================================================================
    // RÉINITIALISATION
    // ================================================================

    reset() {
        this.state = {
            identity: { selfie: null, front: null, back: null, submitted: false, validated: false, status: 'none' },
            diploma: { file: null, submitted: false, validated: false, status: 'none' },
            portfolio: { files: [], validated: false, status: 'none' },
        };
        this.renderProgress();
        this.renderStepUI();
    }
};

// Exposer globalement
window.KycArtisanWorkflow = KycArtisanWorkflow;