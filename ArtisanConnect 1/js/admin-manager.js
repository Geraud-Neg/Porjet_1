/**
 * AdminManager - Gestion du dashboard admin (KYC + Litiges)
 */
class AdminManager {
    static API = (typeof AuthManager !== 'undefined') ? AuthManager.apiUrl : 'http://127.0.0.1:8000/api';
    static token = JSON.parse(localStorage.getItem('currentUser') || '{}')?.token;

    static headers() {
        return { 'Authorization': 'Bearer ' + this.token, 'Accept': 'application/json', 'Content-Type': 'application/json' };
    }

    static toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const isOpen = !sidebar.classList.contains('-translate-x-full');
    if (isOpen) {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    } else {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
    }
}

static closeSidebar() {
    document.getElementById('sidebar')?.classList.add('-translate-x-full');
    document.getElementById('sidebar-overlay')?.classList.add('hidden');
}

    // ============================================================ NAVIGATION ============================================================
    static switchSection(sectionId, title) {
        document.querySelectorAll('.admin-section').forEach(s => s.classList.add('hidden'));
        document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
        const sec = document.getElementById('section-' + sectionId);
        if (sec) sec.classList.remove('hidden');
        const nav = document.getElementById('nav-' + sectionId);
        if (nav) nav.classList.add('active');
        const pt = document.getElementById('page-title');
        if (pt) pt.textContent = title;
        // Charger les donnees de la section
        if (sectionId === 'kyc') this.loadKYC();
        if (sectionId === 'disputes') this.loadDisputes();
        if (sectionId === 'overview') this.loadStats();
        if (sectionId === 'users') this.loadUsers();
        if (sectionId === 'withdrawals') this.loadWithdrawals();
        if (sectionId === 'contracts') this.loadContracts();
        if (sectionId === 'artisans-stats') this.loadArtisansStats();
        this.closeSidebar();
    }

    // ============================================================ STATS ============================================================
    static async loadStats() {
        try {
            const r = await fetch(this.API + '/admin/stats', { headers: this.headers() });
            const d = await r.json();
            if (d.success) {
                const s = d.stats;
                this.setText('stat-kyc-pending', s.kyc_pending);
                this.setText('stat-disputes', s.disputes_open);
                this.setText('stat-escrow', Number(s.escrow_total || 0).toLocaleString() + ' FCFA');
                this.setText('stat-commissions-total', Number(s.commissions_total || 0).toLocaleString() + ' FCFA');
                this.setText('stat-commissions-mois', Number(s.commissions_mois || 0).toLocaleString() + ' FCFA');
                this.setText('stat-commissions-semaine', Number(s.commissions_semaine || 0).toLocaleString() + ' FCFA');
                this.setText('stat-contrats', s.contrats_payes || 0);
                this.setText('stat-users-total', s.users_total || 0);
                this.setText('stat-clients-total', s.clients_count || 0);
                this.setText('stat-artisans-total', s.artisans_count || 0);
                this.setText('stat-taux-litiges', s.taux_litiges || 0);
                
                // Badges sidebar
                this.setText('kyc-count-badge', s.kyc_pending || 0);
                this.setText('disputes-count-badge', s.disputes_open || 0);

                // Top categories
                const topCats = document.getElementById('stat-top-categories');
                if (topCats && s.top_categories) {
                    topCats.innerHTML = s.top_categories.length ? s.top_categories.map((c, i) => `
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center"><span class="w-6 h-6 rounded-full bg-gray-100 flex items-center justify-center text-xs font-bold mr-3">${i+1}</span><span class="text-gray-700">${c.metier}</span></div>
                            <span class="font-bold text-gray-900">${c.total}</span>
                        </div>
                    `).join('') : '<p class="text-sm text-gray-400">Aucune donnee.</p>';
                }

                // Repartition Geo
                const topGeo = document.getElementById('stat-repartition-villes');
                if (topGeo && s.repartition_villes) {
                    topGeo.innerHTML = s.repartition_villes.length ? s.repartition_villes.map((v, i) => `
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center"><i class="fa-solid fa-location-dot text-gray-300 mr-3"></i><span class="text-gray-700">${v.ville}</span></div>
                            <span class="font-bold text-gray-900">${v.total} artisans</span>
                        </div>
                    `).join('') : '<p class="text-sm text-gray-400">Aucune donnee.</p>';
                }
            }
        } catch (e) { console.error('Stats error:', e); }
        this.loadCommissions();
    }

    static async loadCommissions(periode = 'all') {
        const tbody = document.getElementById('commissions-tbody');
        const totalEl = document.getElementById('commissions-period-total');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-6 text-gray-400"><i class="fa-solid fa-spinner fa-spin"></i> Chargement...</td></tr>';
        try {
            const r = await fetch(this.API + '/admin/commissions?periode=' + periode, { headers: this.headers() });
            const d = await r.json();
            if (!d.success || !d.data.data.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-6 text-gray-400">Aucune transaction trouvee.</td></tr>';
                if (totalEl) totalEl.textContent = '0 FCFA';
                return;
            }
            tbody.innerHTML = '';
            d.data.data.forEach((p, i) => {
                const contrat = p.contrat || {};
                const res = contrat.reservation || {};
                const date = new Date(p.created_at).toLocaleDateString();
                tbody.innerHTML += `
                <tr class="border-b border-gray-50 hover:bg-gray-50 text-sm">
                    <td class="px-4 py-3 text-gray-500">#${p.id}</td>
                    <td class="px-4 py-3 font-medium text-gray-900">${p.client?.name || '-'}</td>
                    <td class="px-4 py-3 text-gray-700">${p.artisan?.name || '-'}</td>
                    <td class="px-4 py-3 text-right font-bold text-gray-900">${Number(p.montant_total || 0).toLocaleString()}</td>
                    <td class="px-4 py-3 text-right font-bold text-green-600">${Number(p.montant_commission || 0).toLocaleString()}</td>
                    <td class="px-4 py-3 text-right text-gray-700">${Number(p.montant_artisan || 0).toLocaleString()}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">${date}</td>
                    <td class="px-4 py-3 text-xs">${this.getPaymentStatusBadge(p.statut)}</td>
                </tr>`;
            });
            if (totalEl) totalEl.textContent = Number(d.totaux.commissions || 0).toLocaleString() + ' FCFA';
        } catch (e) { console.error('Commissions error:', e); tbody.innerHTML = '<tr><td colspan="8" class="text-center py-6 text-red-500">Erreur de chargement.</td></tr>'; }
    }

    // ============================================================ MODULE KYC ============================================================
    static async loadKYC(statut = 'all') {
        const list = document.getElementById('kyc-list');
        if (!list) return;
        list.innerHTML = '<div class="text-center py-12 text-gray-400"><i class="fa-solid fa-spinner fa-spin text-2xl"></i><p class="mt-2 text-sm">Chargement...</p></div>';
        try {
            const r = await fetch(this.API + '/admin/kyc?statut=' + statut, { headers: this.headers() });
            const d = await r.json();
            if (!d.success || !d.data.data.length) {
                list.innerHTML = '<div class="text-center py-12 text-gray-400"><i class="fa-regular fa-folder-open text-3xl mb-2"></i><p class="text-sm">Aucun dossier KYC trouve.</p></div>';
                return;
            }
            list.innerHTML = '';
            d.data.data.forEach(a => this.renderKycCard(a, list));
        } catch (e) { console.error('KYC error:', e); list.innerHTML = '<p class="text-red-500 text-center py-8">Erreur de chargement.</p>'; }
    }

    static renderKycCard(artisan, container) {
        const user = artisan.user || {};
        const docs = artisan.kyc_documents || [];
        const decisions = artisan.kyc_decisions || [];
        const statusBadge = this.getKycBadge(artisan.kyc_status);

        const docTypeLabels = {
            CNI:'Carte Nationale d\'Identité', CNI_RECTO:'CNI — Recto', CIP:'Carte d\'Identité Pro',
            CIP_RECTO:'CIP — Recto', CNI_VERSO:'CNI — Verso', CIP_VERSO:'CIP — Verso',
            PASSEPORT:'Passeport', SELFIE:'Selfie', DIPLOME:'Diplôme / CQM', PORTFOLIO:'Photo de réalisation',
        };

        // Grouping logic for versions
        const activeDocs = [];
        const docHistoryMap = {}; 

        const nonPortfolioTypes = ['CNI_RECTO', 'CNI_VERSO', 'SELFIE', 'DIPLOME', 'CNI', 'CIP', 'CIP_RECTO', 'CIP_VERSO', 'PASSEPORT'];
        
        nonPortfolioTypes.forEach(type => {
            const typeDocs = docs.filter(d => d.type_document === type).sort((a,b) => b.id - a.id);
            if (typeDocs.length > 0) {
                const active = typeDocs[0];
                activeDocs.push(active);
                docHistoryMap[active.id] = typeDocs.slice(1);
            }
        });

        // Group portfolio (allowing multiple photos in latest batch, archiving older ones)
        const portfolioDocs = docs.filter(d => d.type_document === 'PORTFOLIO').sort((a,b) => b.id - a.id);
        if (portfolioDocs.length > 0) {
            const newestTime = new Date(portfolioDocs[0].created_at).getTime();
            const activePortfolio = portfolioDocs.filter(d => Math.abs(new Date(d.created_at).getTime() - newestTime) < 10 * 60 * 1000);
            const historyPortfolio = portfolioDocs.filter(d => !activePortfolio.includes(d));

            activePortfolio.forEach((pDoc, idx) => {
                activeDocs.push(pDoc);
                if (idx === 0) {
                    docHistoryMap[pDoc.id] = historyPortfolio;
                } else {
                    docHistoryMap[pDoc.id] = [];
                }
            });
        }

        const hasDocs = activeDocs.length > 0;

        let docsHtml = '';
        activeDocs.forEach(doc => {
            const ocr = doc.donnees_ocr || {};
            let ocrText = '';
            if (Array.isArray(ocr) && ocr.length) {
                ocrText = ocr
                    .filter(p => p.label || p.ocr_text || p.text || p.value)
                    .map(p => {
                        const label = p.label || p.field || p.key || 'champ';
                        const value = p.ocr_text || p.text || p.value || '-';
                        return `<span class="text-gray-500">${label}:</span> ${value}`;
                    }).join('<br>') || '<span class="text-gray-400 italic">Pas de données OCR</span>';
            } else if (typeof ocr === 'object' && Object.keys(ocr).length) {
                ocrText = Object.entries(ocr).map(([k,v]) => {
                    if (typeof v === 'object') return `<span class="text-gray-500">${k}:</span> <span class="text-gray-400">[objet]</span>`;
                    return `<span class="text-gray-500">${k}:</span> ${v}`;
                }).join('<br>');
            } else {
                ocrText = '<span class="text-gray-400 italic">Pas de données OCR</span>';
            }
            const typeLabel = docTypeLabels[doc.type_document] || doc.type_document;
            const commentaire = doc.commentaire_admin
                ? `<p class="text-[10px] text-gray-400 mt-1 italic">${doc.commentaire_admin}</p>` : '';
            
            // Build history HTML for this document
            const history = docHistoryMap[doc.id] || [];
            let historyHtml = '';
            if (history.length > 0) {
                let itemsHtml = '';
                history.forEach((hDoc, index) => {
                    const verNum = history.length - index;
                    const dateStr = new Date(hDoc.created_at).toLocaleDateString();
                    const statusBadge = this.getDocStatusBadge(hDoc.statut);
                    const motifText = hDoc.commentaire_admin ? `<p class="text-gray-500 italic mt-0.5">${hDoc.commentaire_admin}</p>` : '';
                    itemsHtml += `
                        <div class="py-2 border-b border-gray-100 last:border-0 text-[10px]">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-700">Version v${verNum} (${dateStr})</span>
                                <span>${statusBadge}</span>
                            </div>
                            ${motifText}
                            <button onclick="AdminManager.previewHistoryDoc(${hDoc.id})" class="mt-1 text-primary hover:underline font-bold flex items-center gap-1">
                                <i class="fa-solid fa-eye text-[9px]"></i> Voir le fichier
                            </button>
                        </div>`;
                });
                historyHtml = `
                    <details class="mt-2.5 pt-2 border-t border-gray-150">
                        <summary class="text-[10px] font-bold text-gray-500 cursor-pointer hover:text-primary flex items-center gap-1 select-none">
                            <i class="fa-solid fa-clock-rotate-left"></i> Versions précédentes (${history.length})
                        </summary>
                        <div class="mt-1.5 space-y-1.5 pl-1.5 border-l-2 border-gray-200 max-h-32 overflow-y-auto">
                            ${itemsHtml}
                        </div>
                    </details>`;
            }

            docsHtml += `
            <div class="border border-gray-200 rounded-xl p-3 bg-gray-50 flex flex-col justify-between" id="doc-card-${doc.id}">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-[10px] font-bold text-gray-500 uppercase truncate max-w-[120px] sm:max-w-none" title="${typeLabel}"><i class="fa-solid fa-file-image mr-1 text-primary"></i>${typeLabel}</p>
                        <span id="doc-status-badge-${doc.id}">${this.getDocStatusBadge(doc.statut)}</span>
                    </div>
                    <div id="kyc-preview-${doc.id}" class="bg-white border border-gray-150 rounded-lg p-1.5 h-28 flex items-center justify-center overflow-hidden">
                        <div class="text-gray-300 text-center">
                            <i class="fa-solid fa-spinner fa-spin text-xl"></i>
                        </div>
                    </div>
                    ${commentaire}
                    ${historyHtml}
                </div>
                
                <!-- Commandes & OCR Collapsible -->
                <div class="mt-2.5 pt-2 border-t border-gray-200 flex items-center justify-between">
                    <!-- Bouton Robot OCR -->
                    <button onclick="AdminManager.toggleOcr(event, 'ocr-panel-${doc.id}')" 
                            title="Voir les données de reconnaissance OCR" 
                            class="w-7 h-7 flex items-center justify-center rounded-lg bg-gray-100 text-gray-500 hover:bg-gray-200 transition-colors shadow-sm">
                        <i class="fa-solid fa-robot text-xs"></i>
                    </button>
                    <!-- Boutons d'action iconographiques -->
                    ${this.renderKycDocActions(artisan.id, doc)}
                </div>
                
                <!-- Panel OCR caché par défaut -->
                <div id="ocr-panel-${doc.id}" class="hidden mt-2 p-2 bg-white border border-gray-150 rounded-lg text-[10px] font-mono leading-normal max-h-24 overflow-y-auto">
                    <p class="font-bold text-gray-400 uppercase text-[9px] mb-1"><i class="fa-solid fa-robot mr-1"></i>Reconnaissance OCR :</p>
                    ${ocrText}
                </div>
            </div>`;
        });
        if (!hasDocs) docsHtml = '<p class="text-sm text-gray-400 italic py-4 text-center col-span-full">Aucun document soumis.</p>';

        let historyHtml = '';
        decisions.slice(0, 5).forEach(dec => {
            const admin = dec.admin || {};
            const icon = dec.decision === 'valider' ? 'fa-check text-green-500' : dec.decision === 'rejeter' ? 'fa-xmark text-red-500' : 'fa-envelope text-blue-500';
            historyHtml += `<div class="flex items-start gap-2 text-xs py-2 border-b border-gray-50 last:border-0">
                <i class="fa-solid ${icon} mt-0.5"></i>
                <div><span class="font-bold">${dec.decision.charAt(0).toUpperCase() + dec.decision.slice(1)}</span> par ${admin.name || 'Admin'}<br><span class="text-gray-400">${dec.motif || '-'} — ${new Date(dec.created_at).toLocaleDateString()}</span></div>
            </div>`;
        });

        const card = document.createElement('div');
        card.className = 'bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden';
        card.innerHTML = `
            <div class="p-6 border-b border-gray-100">
                <div class="flex justify-between items-start mb-4">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 bg-primary/10 rounded-xl flex items-center justify-center text-primary text-xl font-bold">${(user.name || 'A').substring(0, 2).toUpperCase()}</div>
                        <div>
                            <h3 class="text-lg font-bold text-gray-900 font-poppins">${user.name || 'Artisan'}</h3>
                            <p class="text-sm text-gray-500">${artisan.metier || '-'} — ${user.email || ''}</p>
                            <p class="text-xs text-gray-400 mt-0.5">Badge actuel : <strong>Niveau ${artisan.badge_level || 0}</strong></p>
                        </div>
                    </div>
                    ${statusBadge}
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">${docsHtml}</div>
            </div>
            <div class="px-6 py-4 bg-gray-50">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    ${decisions.length ? '<details class="flex-1 min-w-[200px]"><summary class="text-xs font-bold text-gray-500 cursor-pointer hover:text-primary"><i class="fa-solid fa-clock-rotate-left mr-1"></i>Historique (' + decisions.length + ')</summary><div class="mt-2 pl-2 border-l-2 border-gray-200">' + historyHtml + '</div></details>' : '<div></div>'}
                    
                    <!-- Actions globales en Dropdown -->
                    <div class="relative inline-block text-left select-none">
                        <button onclick="AdminManager.toggleDropdown(event, 'dropdown-global-kyc-${artisan.id}')"
                                class="bg-primary hover:bg-primary-dark text-white text-xs font-bold py-2 px-4 rounded-lg transition-all flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-sliders"></i> Actions globales <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </button>
                        <div id="dropdown-global-kyc-${artisan.id}" class="hidden absolute right-0 bottom-full mb-2 w-56 bg-white border border-gray-150 rounded-xl shadow-xl z-30 py-1 overflow-hidden">
                            ${this.renderKycGlobalActions(artisan.id, hasDocs)}
                        </div></div>
                </div>
            </div>`;
        container.appendChild(card);
        activeDocs.forEach(doc => this.loadKycDocumentPreview(doc.id));
    }

    static async loadKycDocumentPreview(docId) {
        const box = document.getElementById('kyc-preview-' + docId);
        if (!box) return;

        try {
            const response = await fetch(`${this.API}/kyc/files/${docId}/preview`, { headers: this.headers() });
            const data = await response.json();

            if (!data.success || !data.base64) {
                throw new Error(data.message || 'Apercu indisponible');
            }

            const mime = data.mime_type || '';
            const dataUrl = `data:${mime};base64,${data.base64}`;

            if (mime.startsWith('image/')) {
                box.innerHTML = `<img src="${dataUrl}" class="max-h-full object-contain rounded cursor-zoom-in" onclick="AdminManager.openKycPreview('${dataUrl}')">`;
                return;
            }

            box.innerHTML = `
                <div class="text-gray-400 text-center">
                    <i class="fa-solid fa-file-pdf text-4xl"></i>
                    <p class="text-xs mt-1">Document non image</p>
                    <button onclick="AdminManager.openKycPreview('${dataUrl}')" class="mt-2 text-[10px] text-primary font-bold hover:underline">Ouvrir</button>
                </div>`;
        } catch (error) {
            console.warn('KYC preview error:', error);
            box.innerHTML = `
                <div class="text-gray-300 text-center">
                    <i class="fa-solid fa-file-circle-xmark text-4xl"></i>
                    <p class="text-xs mt-1">Apercu indisponible</p>
                </div>`;
        }
    }

    static openKycPreview(dataUrl) {
        const win = window.open();
        if (!win) return;
        win.document.write(`<iframe src="${dataUrl}" style="border:0;width:100vw;height:100vh;"></iframe>`);
        win.document.close();
    }

    static async previewHistoryDoc(docId) {
        try {
            const response = await fetch(`${this.API}/kyc/files/${docId}/preview`, { headers: this.headers() });
            const data = await response.json();
            if (data.success && data.base64) {
                const mime = data.mime_type || 'image/jpeg';
                this.openKycPreview(`data:${mime};base64,${data.base64}`);
            } else {
                this.toast(data.message || "Impossible d'ouvrir ce document", 'error');
            }
        } catch (e) {
            this.toast('Erreur réseau.', 'error');
        }
    }

    static renderKycDocActions(artisanId, doc) {
        const locked = ['valide', 'rejete', 'complement_requis'].includes(doc.statut);

        if (locked) {
            return `
                <div class="flex items-center gap-1.5">
                    <span class="text-[10px] text-gray-400 font-semibold px-2">Décision prise</span>
                    <button onclick="AdminManager.kycDocAction(${artisanId},${doc.id},'revoquer')" title="Révoquer la décision (rétablir en cours d'examen)" class="kyc-doc-action w-7 h-7 flex items-center justify-center rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-600 hover:text-white transition-colors shadow-sm">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                    </button>
                </div>`;
        }

        return `
            <div class="flex items-center gap-1.5">
                <button onclick="AdminManager.kycDocAction(${artisanId},${doc.id},'valider')" title="Valider ce document" class="kyc-doc-action w-7 h-7 flex items-center justify-center rounded-lg bg-green-50 text-green-600 hover:bg-green-600 hover:text-white transition-colors shadow-sm disabled:opacity-35 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-check text-xs"></i>
                </button>
                <button onclick="AdminManager.kycDocAction(${artisanId},${doc.id},'complement')" title="Demander un complement" class="kyc-doc-action w-7 h-7 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-colors shadow-sm disabled:opacity-35 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-envelope text-xs"></i>
                </button>
                <button onclick="AdminManager.kycDocAction(${artisanId},${doc.id},'rejeter')" title="Rejeter" class="kyc-doc-action w-7 h-7 flex items-center justify-center rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-colors shadow-sm disabled:opacity-35 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>`;
    }

    static renderKycGlobalActions(artisanId, hasDocs) {
        const disabled = hasDocs ? '' : 'disabled';
        return `
            <button ${disabled} onclick="AdminManager.kycAction(${artisanId},'valider')" class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-green-50 text-green-600 flex items-center gap-2 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fa-solid fa-check-double w-4 text-green-500"></i> Tout valider
            </button>
            <button ${disabled} onclick="AdminManager.kycAction(${artisanId},'complement')" class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-blue-50 text-blue-600 flex items-center gap-2 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fa-solid fa-envelope w-4 text-blue-500"></i> Complement global
            </button>
            <button ${disabled} onclick="AdminManager.kycAction(${artisanId},'rejeter')" class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-red-50 text-red-600 flex items-center gap-2 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fa-solid fa-xmark w-4 text-red-500"></i> Tout rejeter
            </button>
            <hr class="border-gray-100">
            <button onclick="AdminManager.kycAction(${artisanId},'bloquer')" class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-gray-100 text-gray-800 flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-ban w-4 text-gray-500"></i> Bloquer le compte
            </button>`;
    }

    static kycDocAction(artisanId, docId, action) {
        this.openKycDecisionModal({ scope: 'document', artisanId, docId, action });
    }

    static kycAction(artisanId, action) {
        this.openKycDecisionModal({ scope: 'global', artisanId, action });
    }

    static openKycDecisionModal(context) {
        this.ensureKycDecisionModal();
        const modal = document.getElementById('kyc-decision-modal');
        const content = document.getElementById('kyc-decision-modal-content');
        const title = document.getElementById('kyc-decision-title');
        const subtitle = document.getElementById('kyc-decision-subtitle');
        const motif = document.getElementById('kyc-decision-motif');
        const confirm = document.getElementById('kyc-decision-confirm');
        const error = document.getElementById('kyc-decision-error');
        const submitBtn = document.getElementById('btn-submit-kyc-decision');
        const tag = document.getElementById('kyc-decision-tag');
        const alertBox = document.getElementById('kyc-decision-info-alert');
        const alertText = document.getElementById('kyc-decision-alert-text');

        const labels = { 
            valider: 'Valider le document', 
            rejeter: 'Rejeter le document', 
            complement: 'Demander un complément', 
            bloquer: 'Bloquer le compte',
            revoquer: 'Révoquer la décision'
        };

        const globalLabels = { 
            valider: 'Tout valider', 
            rejeter: 'Tout rejeter', 
            complement: 'Complément global', 
            bloquer: 'Bloquer le compte'
        };

        modal.dataset.scope = context.scope;
        modal.dataset.artisanId = context.artisanId;
        modal.dataset.docId = context.docId || '';
        modal.dataset.action = context.action;

        // Custom style depending on action
        let btnCls = 'bg-primary hover:bg-primary-dark text-white shadow-lg hover:shadow-primary/20';
        let tagCls = 'text-primary bg-primary/10';
        
        if (context.action === 'valider') {
            btnCls = 'bg-green-600 hover:bg-green-700 text-white shadow-lg hover:shadow-green-600/20';
            tagCls = 'text-green-700 bg-green-50 border border-green-200';
            alertBox.className = 'bg-green-50/80 border border-green-100 rounded-xl p-4 text-xs text-green-800 flex items-start gap-3';
            alertText.textContent = "Le document sera validé. L'artisan recevra une notification positive.";
        } else if (context.action === 'rejeter' || context.action === 'bloquer') {
            btnCls = 'bg-red-600 hover:bg-red-700 text-white shadow-lg hover:shadow-red-600/20';
            tagCls = 'text-red-700 bg-red-50 border border-red-200';
            alertBox.className = 'bg-red-50/80 border border-red-100 rounded-xl p-4 text-xs text-red-800 flex items-start gap-3';
            alertText.textContent = "Le document/compte sera rejeté/bloqué. Le motif saisi est obligatoire et sera envoyé à l'artisan.";
        } else if (context.action === 'complement') {
            btnCls = 'bg-blue-600 hover:bg-blue-700 text-white shadow-lg hover:shadow-blue-600/20';
            tagCls = 'text-blue-700 bg-blue-50 border border-blue-200';
            alertBox.className = 'bg-blue-50/80 border border-blue-100 rounded-xl p-4 text-xs text-blue-800 flex items-start gap-3';
            alertText.textContent = "Un complément sera demandé. Indiquez précisément ce qui doit être corrigé ou rajouté.";
        } else if (context.action === 'revoquer') {
            btnCls = 'bg-amber-600 hover:bg-amber-700 text-white shadow-lg hover:shadow-amber-600/20';
            tagCls = 'text-amber-700 bg-amber-50 border border-amber-200';
            alertBox.className = 'bg-amber-50/80 border border-amber-100 rounded-xl p-4 text-xs text-amber-800 flex items-start gap-3';
            alertText.textContent = "La décision sur ce document sera révoquée. Il reviendra au statut 'En cours d'examen'.";
        }

        tag.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider mb-2 ${tagCls}`;
        tag.innerHTML = `<i class="fa-solid fa-shield-halved"></i> KYC - ${context.scope}`;

        title.textContent = context.scope === 'global' ? globalLabels[context.action] : labels[context.action];
        subtitle.textContent = context.scope === 'document'
            ? 'Cette décision sera appliquée uniquement au document sélectionné.'
            : 'Cette décision sera appliquée au dossier KYC complet de l\'artisan.';

        motif.value = '';
        motif.placeholder = context.action === 'revoquer' 
            ? 'Expliquez pourquoi vous révoquez cette décision (facultatif)...' 
            : (context.action === 'rejeter' || context.action === 'bloquer' ? 'Expliquez obligatoirement le motif du rejet (requis)...' : 'Expliquez clairement la décision...');
        
        confirm.checked = false;
        error.classList.add('hidden');
        
        submitBtn.className = `flex-1 font-bold py-3 px-4 rounded-xl text-sm transition-all ${btnCls}`;
        submitBtn.textContent = context.action === 'revoquer' ? 'Révoquer' : 'Confirmer';

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        });
    }

    static closeKycDecisionModal() {
        const modal = document.getElementById('kyc-decision-modal');
        const content = document.getElementById('kyc-decision-modal-content');
        if (!modal || !content) return;
        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => modal.classList.add('hidden'), 300);
    }

    static async submitKycDecision() {
        const modal = document.getElementById('kyc-decision-modal');
        const motif = document.getElementById('kyc-decision-motif')?.value.trim() || '';
        const confirm = document.getElementById('kyc-decision-confirm')?.checked;
        const error = document.getElementById('kyc-decision-error');
        const btn = document.getElementById('btn-submit-kyc-decision');
        if (!modal || !btn) return;

        if (!confirm) {
            error.textContent = 'Veuillez confirmer la décision avant de continuer.';
            error.classList.remove('hidden');
            return;
        }

        const scope = modal.dataset.scope;
        const artisanId = modal.dataset.artisanId;
        const docId = modal.dataset.docId;
        const action = modal.dataset.action;

        if ((action === 'rejeter' || action === 'bloquer') && !motif) {
            error.textContent = 'Le motif est obligatoire pour un rejet ou un blocage.';
            error.classList.remove('hidden');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>Application...';

        if (scope === 'document') await this.executeKycDocDecision(artisanId, docId, action, motif);
        else await this.executeKycGlobalDecision(artisanId, action, motif);

        btn.disabled = false;
        btn.innerHTML = 'Appliquer la décision';
    }

    static async executeKycDocDecision(artisanId, docId, action, motif) {
        try {
            this.lockKycDocActions(docId);
            const r = await fetch(`${this.API}/admin/kyc/${artisanId}/documents/${docId}/decision`, {
                method: 'POST', headers: this.headers(),
                body: JSON.stringify({ action, motif: motif || null })
            });
            const d = await r.json();
            if (d.success) {
                this.toast(d.message, 'success');
                this.closeKycDecisionModal();
                setTimeout(() => this.loadKYC(), 1000);
            } else {
                this.toast(d.message || 'Erreur', 'error');
                this.loadKYC(); // Refresh to restore UI state
            }
        } catch (e) { 
            this.toast('Erreur réseau.', 'error'); 
            this.loadKYC();
        }
    }

    static async executeKycGlobalDecision(artisanId, action, motif) {
        try {
            this.lockKycGlobalActions(artisanId);
            const r = await fetch(this.API + '/admin/kyc/' + artisanId + '/decision', {
                method: 'POST', headers: this.headers(),
                body: JSON.stringify({ action, motif: motif || null })
            });
            const d = await r.json();
            if (d.success) { 
                this.toast(d.message, 'success'); 
                this.closeKycDecisionModal(); 
                this.loadKYC(); 
            } else {
                this.toast(d.message || 'Erreur', 'error');
                this.loadKYC();
            }
        } catch (e) { 
            this.toast('Erreur réseau.', 'error'); 
            this.loadKYC();
        }
    }

    static lockKycDocActions(docId) {
        const card = document.getElementById('doc-card-' + docId);
        if (!card) return;
        card.querySelectorAll('button').forEach(btn => {
            btn.disabled = true;
            btn.classList.add('opacity-35', 'cursor-not-allowed');
        });
    }

    static lockKycGlobalActions(artisanId) {
        const card = document.querySelector(`[id^="dropdown-global-kyc-${artisanId}"]`);
        const parentCard = card ? card.closest('.bg-white') : null;
        if (parentCard) {
            parentCard.querySelectorAll('button').forEach(btn => {
                btn.disabled = true;
                btn.classList.add('opacity-35', 'cursor-not-allowed');
            });
        }
    }

    static ensureKycDecisionModal() {
        if (document.getElementById('kyc-decision-modal')) return;
        const modal = document.createElement('div');
        modal.id = 'kyc-decision-modal';
        modal.className = 'fixed inset-0 bg-black/50 backdrop-blur-md z-[120] flex items-center justify-center hidden opacity-0 transition-all duration-300 px-4';
        modal.innerHTML = `
            <div id="kyc-decision-modal-content" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full transform scale-95 opacity-0 transition-all duration-300 overflow-hidden border border-gray-100">
                <!-- Header -->
                <div class="p-6 border-b border-gray-100 flex justify-between items-start gap-4 bg-gray-50/50">
                    <div>
                        <span id="kyc-decision-tag" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10px] font-bold text-primary bg-primary/10 uppercase tracking-wider mb-2">
                            <i class="fa-solid fa-shield-halved"></i> KYC Admin
                        </span>
                        <h3 class="text-lg font-bold text-gray-900 font-outfit tracking-tight" id="kyc-decision-title">Décision KYC</h3>
                        <p class="text-xs text-gray-500 mt-1" id="kyc-decision-subtitle">Appliquez une action sur le document ou le dossier.</p>
                    </div>
                    <button onclick="AdminManager.closeKycDecisionModal()" class="w-8 h-8 rounded-full bg-white hover:bg-red-50 text-gray-400 hover:text-red-500 shadow-sm border border-gray-100 flex items-center justify-center transition-colors shrink-0">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
                
                <!-- Body -->
                <div class="p-6 space-y-4">
                    <!-- Info Alert -->
                    <div id="kyc-decision-info-alert" class="bg-blue-50/80 border border-blue-100 rounded-xl p-4 text-xs text-blue-800 flex items-start gap-3">
                        <i class="fa-solid fa-circle-info mt-0.5 text-blue-500 text-sm animate-pulse"></i>
                        <div class="leading-relaxed">
                            <p class="font-bold mb-0.5">Notification de l'artisan</p>
                            <p id="kyc-decision-alert-text">Le commentaire rédigé sera sauvegardé et envoyé directement par e-mail et notification à l'artisan.</p>
                        </div>
                    </div>
                    
                    <!-- Textarea -->
                    <div>
                        <label for="kyc-decision-motif" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Motif / Commentaire de décision</label>
                        <textarea id="kyc-decision-motif" rows="4" maxlength="1000" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent resize-none text-sm bg-gray-50/50 transition-all placeholder-gray-400" placeholder="Rédigez un motif clair pour l'artisan..."></textarea>
                    </div>
                    
                    <!-- Checkbox -->
                    <label id="kyc-decision-confirm-label" class="flex items-start gap-3 bg-gray-50 hover:bg-gray-100/70 border border-gray-100 rounded-xl p-4 cursor-pointer transition-colors">
                        <input id="kyc-decision-confirm" type="checkbox" class="mt-1 w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary focus:ring-offset-0">
                        <span class="text-xs text-gray-600 leading-relaxed font-medium">Je confirme vouloir appliquer cette décision. Cette action mettra à jour le statut du dossier.</span>
                    </label>
                    
                    <p id="kyc-decision-error" class="hidden text-xs text-red-500 font-semibold bg-red-50 border border-red-100 rounded-lg p-3"></p>
                    
                    <!-- Actions -->
                    <div class="flex gap-3 pt-2">
                        <button onclick="AdminManager.closeKycDecisionModal()" class="flex-1 bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 font-bold py-3 px-4 rounded-xl text-sm transition-all">
                            Annuler
                        </button>
                        <button id="btn-submit-kyc-decision" onclick="AdminManager.submitKycDecision()" class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-3 px-4 rounded-xl text-sm transition-all shadow-lg hover:shadow-primary/20">
                            Appliquer
                        </button>
                    </div>
                </div>
            </div>`;
        document.body.appendChild(modal);
    }
    // ============================================================ MODULE LITIGES ============================================================
    static async loadDisputes(statut = 'all') {
        const list = document.getElementById('disputes-list');
        if (!list) return;
        list.innerHTML = '<div class="text-center py-12 text-gray-400"><i class="fa-solid fa-spinner fa-spin text-2xl"></i><p class="mt-2 text-sm">Chargement...</p></div>';
        try {
            const r = await fetch(this.API + '/admin/disputes?statut=' + statut, { headers: this.headers() });
            const d = await r.json();
            if (!d.success || !d.data.data.length) {
                list.innerHTML = '<div class="text-center py-12 text-gray-400"><i class="fa-solid fa-scale-balanced text-3xl mb-2"></i><p class="text-sm">Aucun litige trouve.</p></div>';
                return;
            }
            list.innerHTML = '';
            d.data.data.forEach(t => this.renderDisputeCard(t, list));
        } catch (e) { console.error('Disputes error:', e); list.innerHTML = '<p class="text-red-500 text-center py-8">Erreur de chargement.</p>'; }
    }
    static renderDisputeCard(ticket, container) {
        const res = ticket.reservation || {};
        const client = res.client_user || {};
        const artisan = res.artisan_user || {};
        const contrat = (res.contrats || []).slice(-1)[0] || {};
        const montant = ticket.paiement?.montant || contrat.montant || 0;
        const statusBadge = this.getDisputeBadge(ticket.statut);
        const createdAt = new Date(ticket.created_at).toLocaleDateString();
        const expDate = ticket.date_expiration ? new Date(ticket.date_expiration) : null;
        const now = new Date();
        const hoursLeft = expDate ? Math.max(0, Math.round((expDate - now) / 3600000)) : null;
        const disputeInfo = this.parseDisputeInfo(ticket);
        const openedByBadge = this.getDisputeOpenedByBadge(disputeInfo.openedBy);
        const proofsHtml = this.renderDisputeProofs(ticket);
        const openedByName = disputeInfo.openedBy === 'artisan'
            ? (artisan.name || 'Artisan')
            : (client.name || 'Client');
        const oppositeParty = disputeInfo.openedBy === 'artisan' ? 'Client' : 'Artisan';

        const card = document.createElement('div');
        card.className = 'bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden';
        card.innerHTML = `
            <div class="p-6">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="font-bold text-gray-900 font-poppins">Litige #${ticket.id}</h3>
                        <p class="text-sm text-gray-500">${createdAt}</p>
                    </div>
                    <div class="flex items-center gap-2">${statusBadge}${hoursLeft !== null && ticket.statut === 'litige_ouvert' ? '<span class="text-[10px] bg-red-50 text-red-600 px-2 py-1 rounded-lg font-bold"><i class="fa-solid fa-clock mr-1"></i>'+hoursLeft+'h restantes</span>' : ''}</div>
                </div>
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    ${openedByBadge}
                    <span class="text-xs bg-gray-100 text-gray-600 px-2.5 py-1 rounded-lg font-bold">Ouvert par : ${openedByName}</span>
                    <span class="text-xs bg-indigo-50 text-indigo-600 px-2.5 py-1 rounded-lg font-bold">Réponse attendue : ${oppositeParty}</span>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div class="bg-blue-50 rounded-xl p-3"><p class="text-[10px] font-bold text-blue-500 uppercase mb-1">Client</p><p class="text-sm font-bold text-gray-900">${client.name || '-'}</p><p class="text-xs text-gray-500">${client.email || ''}</p></div>
                    <div class="bg-amber-50 rounded-xl p-3"><p class="text-[10px] font-bold text-amber-500 uppercase mb-1">Artisan</p><p class="text-sm font-bold text-gray-900">${artisan.name || '-'}</p><p class="text-xs text-gray-500">${artisan.email || ''}</p></div>
                </div>
                ${disputeInfo.category ? `<div class="bg-red-50 border border-red-100 rounded-xl p-3 mb-3">
                    <p class="text-[10px] font-bold text-red-500 uppercase mb-1">Catégorie</p>
                    <p class="text-sm font-bold text-red-700">${disputeInfo.category}</p>
                </div>` : ''}
                <div class="bg-gray-50 border rounded-xl p-4 mb-4">
                    <p class="text-xs font-bold text-gray-500 uppercase mb-1">Motif du litige</p>
                    <p class="text-sm text-gray-700">${disputeInfo.description || 'Non precise'}</p>
                </div>
                ${proofsHtml}
                <div class="flex items-center justify-between bg-gray-50 rounded-xl p-3 mb-4">
                    <span class="text-sm text-gray-600">Montant en jeu</span>
                    <span class="text-lg font-bold text-gray-900">${montant.toLocaleString()} FCFA</span>
                </div>
                <div class="flex items-center gap-2 select-none">
                    <button onclick="AdminManager.openDisputeDetail(${ticket.id})" 
                            class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold py-2.5 px-4 rounded-lg transition-all flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-eye text-gray-500"></i> Conversation
                    </button>
                    
                    ${ticket.statut === 'litige_ouvert' || ticket.statut === 'attente_reponse_artisan' ? `
                    <div class="flex-1 relative inline-block text-left">
                        <button onclick="AdminManager.toggleDropdown(event, 'dropdown-dispute-${ticket.id}')" 
                                class="w-full bg-primary hover:bg-primary-dark text-white text-xs font-bold py-2.5 px-4 rounded-lg transition-all flex items-center justify-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-gavel"></i> Gérer <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </button>
                        <div id="dropdown-dispute-${ticket.id}" class="hidden absolute right-0 mt-2 w-48 bg-white border border-gray-150 rounded-xl shadow-xl z-30 py-1 overflow-hidden">
                            ${ticket.statut === 'litige_ouvert' ? `
                                <button onclick="AdminManager.resolveDispute(${ticket.id},'rembourser_client',${montant})" class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-red-50 text-red-600 flex items-center gap-2 transition-colors">
                                    <i class="fa-solid fa-rotate-left"></i> Rembourser le client
                                </button>
                                <button onclick="AdminManager.resolveDispute(${ticket.id},'liberer_artisan',${montant})" class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-green-50 text-green-600 flex items-center gap-2 transition-colors">
                                    <i class="fa-solid fa-hand-holding-dollar"></i> Libérer l'artisan
                                </button>
                            ` : ''}
                            ${ticket.statut === 'attente_reponse_artisan' ? `
                                <button onclick="AdminManager.resolveDispute(${ticket.id},'resolution_amiable',${montant})" class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-blue-50 text-blue-600 flex items-center gap-2 transition-colors">
                                    <i class="fa-solid fa-handshake"></i> Résolution amiable
                                </button>
                                <button onclick="AdminManager.resolveDispute(${ticket.id},'penalite_artisan',${montant})" class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-gray-100 text-gray-800 flex items-center gap-2 transition-colors">
                                    <i class="fa-solid fa-ban"></i> Pénaliser l'artisan
                                </button>
                            ` : ''}
                        </div>
                    </div>
                    ` : ''}
                </div>
                ${ticket.resolution ? `<div class="mt-3 bg-green-50 border border-green-100 rounded-xl p-3"><p class="text-xs font-bold text-green-600 mb-1">Résolution</p><p class="text-sm text-gray-700">${ticket.resolution}</p></div>` : ''}
            </div>`;
        container.appendChild(card);
    }

    static async openDisputeDetail(ticketId) {
        try {
            const r = await fetch(this.API + '/admin/disputes/' + ticketId, { headers: this.headers() });
            const d = await r.json();
            if (!d.success) { this.toast('Erreur chargement details.', 'error'); return; }
            const ticket = d.data;
            const messages = ticket.reservation?.messages || [];
            const disputeInfo = this.parseDisputeInfo(ticket);
            const openedByBadge = this.getDisputeOpenedByBadge(disputeInfo.openedBy);
            const proofsHtml = this.renderDisputeProofs(ticket);
            let messagesHtml = messages.map(m => {
                const isClient = m.expediteur_id !== ticket.reservation.artisan_id;
                const name = m.expediteur?.name || (isClient ? 'Client' : 'Artisan');
                const align = isClient ? 'items-start' : 'items-end';
                const bg = isClient ? 'bg-blue-50 border-blue-100' : 'bg-amber-50 border-amber-100';
                let contenu = m.contenu;
                try { const p = JSON.parse(contenu); contenu = p.text || contenu; } catch(e) {}
                return `<div class="flex flex-col ${align}"><div class="${bg} border rounded-xl px-3 py-2 max-w-[80%]"><p class="text-[10px] font-bold ${isClient ? 'text-blue-600' : 'text-amber-600'}">${name}</p><p class="text-sm text-gray-700">${contenu}</p><p class="text-[10px] text-gray-400 text-right">${new Date(m.created_at).toLocaleString()}</p></div></div>`;
            }).join('');
            if (!messages.length) messagesHtml = '<p class="text-center text-gray-400 text-sm py-8">Aucun message dans cette conversation.</p>';

            // Afficher dans la modal
            const modal = document.getElementById('dispute-modal');
            document.getElementById('dispute-modal-messages').innerHTML = `
                <div class="bg-gray-50 border border-gray-100 rounded-2xl p-4 mb-5">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        ${openedByBadge}
                        ${disputeInfo.category ? `<span class="text-xs bg-red-50 text-red-600 px-2.5 py-1 rounded-lg font-bold">${disputeInfo.category}</span>` : ''}
                    </div>
                    <p class="text-xs font-bold text-gray-500 uppercase mb-1">Résumé du litige</p>
                    <p class="text-sm text-gray-700">${disputeInfo.description || 'Non precise'}</p>
                </div>
                ${proofsHtml}
                ${messagesHtml}
            `;
            document.getElementById('dispute-modal-title').textContent = 'Litige #' + ticketId + ' - Conversation';
            modal.classList.remove('hidden');
            setTimeout(() => { modal.classList.remove('opacity-0'); modal.querySelector('.modal-box').classList.remove('scale-95'); }, 10);
        } catch (e) { this.toast('Erreur reseau.', 'error'); }
    }

    static closeDisputeModal() {
        const modal = document.getElementById('dispute-modal');
        modal.classList.add('opacity-0');
        modal.querySelector('.modal-box').classList.add('scale-95');
        setTimeout(() => modal.classList.add('hidden'), 300);
    }

    static resolveDispute(ticketId, decision, montant) {
        const labels = {
            'rembourser_client': 'REMBOURSER le client',
            'liberer_artisan': 'LIBERER les fonds pour l\'artisan',
            'resolution_amiable': 'RESOLUTION AMIABLE (Post-Retrait)',
            'penalite_artisan': 'PENALISER l\'artisan (Suspension + Blacklist + Fond de Garantie)'
        };

        const modal = document.getElementById('resolve-dispute-modal');
        const box = modal?.querySelector('.modal-box');
        if (!modal || !box) return;

        modal.dataset.ticketId = ticketId;
        modal.dataset.decision = decision;
        modal.dataset.montant = montant;

        this.setText('resolve-dispute-title', labels[decision] || 'Résoudre le litige');
        this.setText('resolve-dispute-ticket', '#' + ticketId);
        this.setText('resolve-dispute-amount', Number(montant || 0).toLocaleString() + ' FCFA');
        this.setText('resolve-dispute-subtitle', 'Décision sélectionnée : ' + (labels[decision] || decision));
        const note = document.getElementById('resolve-dispute-note');
        const confirm = document.getElementById('resolve-dispute-confirm');
        const error = document.getElementById('resolve-dispute-error');
        if (note) note.value = '';
        if (confirm) confirm.checked = false;
        if (error) error.classList.add('hidden');

        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            box.classList.remove('scale-95');
        }, 10);
    }

    static closeResolveDisputeModal() {
        const modal = document.getElementById('resolve-dispute-modal');
        const box = modal?.querySelector('.modal-box');
        if (!modal || !box) return;

        modal.classList.add('opacity-0');
        box.classList.add('scale-95');
        setTimeout(() => modal.classList.add('hidden'), 300);
    }

    static showResolveDisputeError(message) {
        const error = document.getElementById('resolve-dispute-error');
        if (!error) return;
        error.textContent = message;
        error.classList.remove('hidden');
    }

    static async submitResolveDispute() {
        const modal = document.getElementById('resolve-dispute-modal');
        const btn = document.getElementById('btn-confirm-resolve-dispute');
        const originalText = btn?.innerHTML || '';
        const ticketId = modal?.dataset.ticketId;
        const decision = modal?.dataset.decision;
        const montant = Number(modal?.dataset.montant || 0);
        const note = document.getElementById('resolve-dispute-note')?.value.trim() || '';
        const confirmed = document.getElementById('resolve-dispute-confirm')?.checked;

        document.getElementById('resolve-dispute-error')?.classList.add('hidden');

        if (!ticketId || !decision) {
            this.showResolveDisputeError('Dossier de litige introuvable.');
            return;
        }

        if (note.length < 15) {
            this.showResolveDisputeError('La note de résolution doit contenir au moins 15 caractères.');
            return;
        }

        if (!confirmed) {
            this.showResolveDisputeError('Veuillez confirmer la décision avant de continuer.');
            return;
        }

        try {
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>Application...';
            }

            const r = await fetch(this.API + '/admin/disputes/' + ticketId + '/resolve', {
                method: 'POST', headers: this.headers(),
                body: JSON.stringify({ decision, montant, note_resolution: note })
            });
            const d = await r.json();
            if (d.success) {
                this.toast('Action appliquee avec succes !', 'success');
                this.closeResolveDisputeModal();
                this.loadDisputes();
                this.loadStats();
            }
            else this.showResolveDisputeError(d.message || 'Erreur pendant la résolution.');
        } catch (e) {
            this.showResolveDisputeError('Erreur reseau.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
    }

    
    static async loadUsers(role = 'all', status = 'all') {
        const tbody = document.getElementById('users-tbody');
        const totalEl = document.getElementById('users-total');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-6 text-gray-400"><i class="fa-solid fa-spinner fa-spin"></i> Chargement...</td></tr>';
        try {
            const r = await fetch(this.API + '/admin/users?role=' + role + '&status=' + status, { headers: this.headers() });
            const d = await r.json();
            if (!d.success || !d.data.data.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-6 text-gray-400">Aucun utilisateur trouve.</td></tr>';
                if (totalEl) totalEl.textContent = '0';
                return;
            }
            const users = d.data.data;
            if (totalEl) totalEl.textContent = d.data.total || users.length;
            tbody.innerHTML = '';
            users.forEach((u) => {
                const roles = u.roles || [];
                const isDual = roles.includes('client') && roles.includes('artisan');
                const roleLabel = roles.map(r => r.charAt(0).toUpperCase() + r.slice(1)).join(', ');
                
                const metier = u.artisan?.metier || '-';
                const kyc = u.artisan ? this.getKycBadge(u.artisan.kyc_status) : '-';
                const created = new Date(u.created_at).toLocaleDateString();
                const statusBadge = u.is_suspended
                    ? '<span class="bg-red-100 text-red-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Suspendu</span>'
                    : '<span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Actif</span>';
                tbody.innerHTML += `
                <tr class="border-b border-gray-50 hover:bg-gray-50 text-sm">
                    <td class="px-4 py-3 text-gray-500">#${u.id}</td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-900">${u.name || '-'}</div>
                        ${isDual ? '<span class="bg-indigo-50 text-indigo-600 text-[9px] font-bold px-1.5 py-0.5 rounded uppercase tracking-tighter">Dual Profile</span>' : ''}
                    </td>
                    <td class="px-4 py-3 text-gray-700">${u.email || '-'}</td>
                    <td class="px-4 py-3 text-gray-700">${u.phone || '-'}</td>
                    <td class="px-4 py-3"><span class="text-xs font-bold text-gray-600">${roleLabel}</span></td>
                    <td class="px-4 py-3 text-gray-700">${metier}</td>
                    <td class="px-4 py-3">${kyc}</td>
                    <td class="px-4 py-3">${statusBadge}<div class="text-[10px] text-gray-400 mt-1">${created}</div></td>
                </tr>`;
            });
        } catch (e) {
            console.error('Users error:', e);
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-6 text-red-500">Erreur de chargement.</td></tr>';
        }
    }

    static async loadWithdrawals(statut = 'all') {
        const tbody = document.getElementById('withdrawals-tbody');
        const totalDone = document.getElementById('withdraw-total-traite');
        const totalPending = document.getElementById('withdraw-total-attente');
        const totalFailed = document.getElementById('withdraw-total-echoue');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-6 text-gray-400"><i class="fa-solid fa-spinner fa-spin"></i> Chargement...</td></tr>';
        try {
            const r = await fetch(this.API + '/admin/withdrawals?statut=' + statut, { headers: this.headers() });
            const d = await r.json();
            if (totalDone) totalDone.textContent = Number(d.totaux?.traites || 0).toLocaleString() + ' FCFA';
            if (totalPending) totalPending.textContent = Number(d.totaux?.en_attente || 0).toLocaleString() + ' FCFA';
            if (totalFailed) totalFailed.textContent = Number(d.totaux?.echoues || 0).toLocaleString() + ' FCFA';
            if (!d.success || !d.data.data.length) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-6 text-gray-400">Aucun retrait trouve.</td></tr>';
                return;
            }
            tbody.innerHTML = '';
            d.data.data.forEach((w) => {
                const date = new Date(w.created_at).toLocaleString();
                tbody.innerHTML += `
                <tr class="border-b border-gray-50 hover:bg-gray-50 text-sm">
                    <td class="px-4 py-3 text-gray-500">#${w.id}</td>
                    <td class="px-4 py-3 font-medium text-gray-900">${w.user?.name || '-'}</td>
                    <td class="px-4 py-3 text-gray-700">${w.user?.email || '-'}</td>
                    <td class="px-4 py-3 text-gray-700">${w.operateur || '-'}</td>
                    <td class="px-4 py-3 text-gray-700">${w.numero_telephone || '-'}</td>
                    <td class="px-4 py-3 text-right font-bold text-gray-900">${Number(w.montant || 0).toLocaleString()} FCFA</td>
                    <td class="px-4 py-3 text-xs">${this.getWithdrawStatusBadge(w.statut)}<div class="text-[10px] text-gray-400 mt-1">${date}</div></td>
                </tr>`;
            });
        } catch (e) {
            console.error('Withdrawals error:', e);
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-6 text-red-500">Erreur de chargement.</td></tr>';
        }
    }

    static async loadContracts(statut = 'all') {
        const tbody = document.getElementById('contracts-tbody');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-6 text-gray-400"><i class="fa-solid fa-spinner fa-spin"></i> Chargement...</td></tr>';
        try {
            const r = await fetch(this.API + '/admin/contracts?statut=' + statut, { headers: this.headers() });
            const d = await r.json();
            if (!d.success || !d.data.data.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-6 text-gray-400">Aucun contrat trouve.</td></tr>';
                return;
            }
            tbody.innerHTML = '';
            d.data.data.forEach((c) => {
                const client = c.reservation?.client_user?.name || '-';
                const artisan = c.reservation?.artisan_user?.name || '-';
                const dateDebut = new Date(c.created_at).toLocaleDateString();
                const dateExp = c.date_expiration_depot ? new Date(c.date_expiration_depot).toLocaleDateString() : '-';
                const isExpired = c.statut === 'accepted' && c.date_expiration_depot && new Date(c.date_expiration_depot) < new Date();
                
                tbody.innerHTML += `
                <tr class="border-b border-gray-50 hover:bg-gray-50 text-sm">
                    <td class="px-4 py-3 text-gray-500">#${c.id}</td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-900">${client}</div>
                        <div class="text-[10px] text-gray-500">vs ${artisan}</div>
                    </td>
                    <td class="px-4 py-3 font-bold text-gray-900">${Number(c.montant).toLocaleString()} FCFA</td>
                    <td class="px-4 py-3 text-xs">
                        <div class="text-gray-700">Du ${dateDebut}</div>
                        <div class="text-[10px] ${isExpired ? 'text-red-500 font-bold' : 'text-gray-400'}">Exp: ${dateExp}</div>
                    </td>
                    <td class="px-4 py-3">${isExpired ? '<span class="bg-red-100 text-red-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Expiré</span>' : this.getContractStatusBadge(c.statut)}</td>
                </tr>`;
            });
        } catch (e) {
            console.error('Contracts error:', e);
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-6 text-red-500">Erreur de chargement.</td></tr>';
        }
    }

    static async loadArtisansStats() {
        const tbody = document.getElementById('artisans-stats-tbody');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-6 text-gray-400"><i class="fa-solid fa-spinner fa-spin"></i> Chargement...</td></tr>';
        try {
            const r = await fetch(this.API + '/admin/artisans-stats', { headers: this.headers() });
            const d = await r.json();
            if (!d.success || !d.data.data.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-6 text-gray-400">Aucun artisan trouve.</td></tr>';
                return;
            }
            tbody.innerHTML = '';
            d.data.data.forEach((a) => {
                const user = a.user || {};
                tbody.innerHTML += `
                <tr class="border-b border-gray-50 hover:bg-gray-50 text-sm">
                    <td class="px-4 py-3">
                        <div class="font-bold text-gray-900">${user.name || '-'}</div>
                        <div class="text-[10px] text-gray-400">${user.email}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-gray-700">${a.metier || '-'}</div>
                        <div class="text-[10px] text-gray-500">${a.ville || '-'}</div>
                    </td>
                    <td class="px-4 py-3 text-center font-bold text-blue-600">${a.contrats_actifs || 0}</td>
                    <td class="px-4 py-3 text-center font-bold text-green-600">${a.contrats_finis || 0}</td>
                    <td class="px-4 py-3 text-center font-bold ${a.litiges > 0 ? 'text-red-600' : 'text-gray-400'}">${a.litiges || 0}</td>
                    <td class="px-4 py-3">${this.getKycBadge(a.kyc_status)}</td>
                </tr>`;
            });
        } catch (e) {
            console.error('Artisan Stats error:', e);
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-6 text-red-500">Erreur de chargement.</td></tr>';
        }
    }

    static getContractStatusBadge(status) {
        const map = {
            pending: '<span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Devis envoyé</span>',
            accepted: '<span class="bg-amber-100 text-amber-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Signé / Attente dépôt</span>',
            paye: '<span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Payé / Attente démarrage</span>',
            active: '<span class="bg-blue-600 text-white text-[10px] font-bold px-2 py-1 rounded-lg uppercase">En cours</span>',
            pending_validation: '<span class="bg-indigo-100 text-indigo-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Fini (Artisan)</span>',
            termine: '<span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Clôturé</span>',
            refused: '<span class="bg-red-50 text-red-400 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Refusé</span>',
            litige: '<span class="bg-red-100 text-red-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">En litige</span>'
        };
        return map[status] || `<span class="bg-gray-100 text-gray-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">${status || '-'}</span>`;
    }

    static getPaymentStatusBadge(status) {
        const map = {
            bloque: '<span class="bg-amber-100 text-amber-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Escrow</span>',
            libere: '<span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Libere</span>',
            complete: '<span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Complete</span>',
            rembourse: '<span class="bg-purple-100 text-purple-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Rembourse</span>',
            en_attente: '<span class="bg-gray-100 text-gray-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">En attente</span>'
        };
        return map[status] || `<span class="bg-gray-100 text-gray-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">${status || '-'}</span>`;
    }

    static getWithdrawStatusBadge(status) {
        const map = {
            traite: '<span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Traite</span>',
            en_attente: '<span class="bg-amber-100 text-amber-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">En attente</span>',
            echoue: '<span class="bg-red-100 text-red-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">Echoue</span>'
        };
        return map[status] || `<span class="bg-gray-100 text-gray-700 text-[10px] font-bold px-2 py-1 rounded-lg uppercase">${status || '-'}</span>`;
    }
    // ============================================================ HELPERS ============================================================
    static getKycBadge(status) {
        const map = {
            'pending_verification': '<span class="bg-yellow-100 text-yellow-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase">En attente</span>',
            'under_review': '<span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase">En cours</span>',
            'verified': '<span class="bg-green-100 text-green-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase"><i class="fa-solid fa-check mr-1"></i>Verifie</span>',
            'rejected': '<span class="bg-red-100 text-red-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase">Rejete</span>',
        };
        return map[status] || map['pending_verification'];
    }
    static getDocStatusBadge(s) {
        const m = { 'en_attente': '<span class="text-yellow-600 font-bold">En attente</span>', 'valide': '<span class="text-green-600 font-bold">Valide</span>', 'rejete': '<span class="text-red-600 font-bold">Rejete</span>', 'complement_requis': '<span class="text-blue-600 font-bold">Complement requis</span>' };
        return m[s] || s;
    }
    static getDisputeBadge(s) {
        const m = {
            'actif': '<span class="bg-red-100 text-red-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase animate-pulse">Ouvert</span>',
            'litige_ouvert': '<span class="bg-red-100 text-red-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase animate-pulse">Ouvert</span>',
            'attente_reponse_artisan': '<span class="bg-orange-100 text-orange-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase animate-pulse">Post-Retrait: Attente Artisan</span>',
            'resolu': '<span class="bg-green-100 text-green-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase">Resolu</span>',
            'rembourse': '<span class="bg-purple-100 text-purple-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase">Rembourse</span>',
            'artisan_suspendu': '<span class="bg-gray-900 text-white text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase">Penalise (Remb. Garantie)</span>',
        };
        return m[s] || '<span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase">'+s+'</span>';
    }

    static parseDisputeInfo(ticket) {
        const raw = ticket?.motif_litige || '';
        const match = raw.match(/^\[([^\]]+)\]\s*(.*)$/s);
        return {
            openedBy: ticket?.opened_by || 'client',
            category: match ? match[1] : '',
            description: match ? match[2] : raw
        };
    }

    static getDisputeOpenedByBadge(openedBy) {
        if (openedBy === 'artisan') {
            return '<span class="bg-amber-100 text-amber-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase"><i class="fa-solid fa-hammer mr-1"></i>Ouvert par artisan</span>';
        }
        return '<span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2.5 py-1 rounded-lg uppercase"><i class="fa-solid fa-user mr-1"></i>Ouvert par client</span>';
    }

    static renderDisputeProofs(ticket) {
        const proofs = Array.isArray(ticket?.preuves) ? ticket.preuves : [];
        if (!proofs.length) return '';

        const items = proofs.map((proof, index) => {
            const name = proof.original_name || `preuve_${index + 1}`;
            const safeName = this.escapeHtml(name);
            return `
                <button onclick="AdminManager.openDisputeProof(${ticket.id}, ${index}, '${this.escapeAttr(name)}')"
                    class="inline-flex items-center gap-2 bg-white border border-gray-200 hover:border-primary hover:text-primary px-3 py-2 rounded-lg text-xs font-bold text-gray-600 transition-all">
                    <i class="fa-solid fa-paperclip"></i>
                    <span class="max-w-[160px] truncate">${safeName}</span>
                </button>
            `;
        }).join('');

        return `
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 mb-4">
                <p class="text-xs font-bold text-blue-600 uppercase mb-2">Preuves jointes (${proofs.length})</p>
                <div class="flex flex-wrap gap-2">${items}</div>
            </div>
        `;
    }

    static async openDisputeProof(ticketId, index, filename = 'preuve') {
        try {
            const r = await fetch(`${this.API}/disputes/${ticketId}/proofs/${index}`, {
                headers: this.headers()
            });

            if (!r.ok) {
                this.toast('Impossible de charger la preuve.', 'error');
                return;
            }

            const blob = await r.blob();
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 30000);
        } catch (e) {
            this.toast('Erreur reseau pendant le chargement de la preuve.', 'error');
        }
    }

    static escapeAttr(value) {
        return String(value || '')
            .replace(/\\/g, '\\\\')
            .replace(/'/g, "\\'")
            .replace(/"/g, '&quot;')
            .replace(/\n/g, ' ');
    }

    static escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    static setText(id, val) { const e = document.getElementById(id); if (e) e.textContent = val; }
    static toast(msg, type = 'info') {
        if (typeof ChatManager !== 'undefined') { ChatManager.showToast(msg, 4000, type); return; }
        alert(msg);
    }

    static toggleDropdown(event, dropdownId) {
        event.stopPropagation();
        const target = document.getElementById(dropdownId);
        if (!target) return;
        
        // Hide all other dropdowns
        document.querySelectorAll('[id^="dropdown-"]').forEach(el => {
            if (el.id !== dropdownId) el.classList.add('hidden');
        });
        
        target.classList.toggle('hidden');
    }

    static toggleOcr(event, panelId) {
        event.stopPropagation();
        const panel = document.getElementById(panelId);
        if (!panel) return;
        panel.classList.toggle('hidden');
    }
}

// Fermer les dropdowns lors d'un clic en dehors
document.addEventListener('click', () => {
    document.querySelectorAll('[id^="dropdown-"]').forEach(el => el.classList.add('hidden'));
});
