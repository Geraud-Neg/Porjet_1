class ChatManager {
    static API_BASE_URL = 'http://127.0.0.1:8000/api';
    static currentReservationId = null;
    static chatInterval = null;
    static presenceUsers = new Set();

    static getAuthToken() {
        const user = (typeof AuthManager !== 'undefined' && AuthManager.getCurrentUser)
            ? AuthManager.getCurrentUser()
            : null;
        return user?.token;
    }

    static isArtisanUser(user) {
        if (!user) return false;
        if (Array.isArray(user.roles)) return user.roles.includes('artisan');
        return user.role === 'artisan' || user.account_type === 'artisan';
    }

    static getApiBaseUrl() {
        if (typeof AuthManager !== 'undefined' && AuthManager.apiUrl) {
            return AuthManager.apiUrl;
        }
        return this.API_BASE_URL;
    }

    static _unreadInterval = null;

    /**
     * Ouverture/fermeture du dropdown de notifications
     */
    static toggleNotificationsDropdown(event) {
        console.log("DEBUG: Tentative d'ouverture de la cloche...");
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        const dropdown = document.getElementById('notifications-dropdown');
        if (!dropdown) {
            console.error("DEBUG ERROR: Element 'notifications-dropdown' introuvable !");
            return;
        }
        
        const isHidden = dropdown.classList.contains('hidden');
        if (isHidden) {
            console.log("DEBUG: Ouverture du dropdown");
            dropdown.classList.remove('hidden');
            // Forcer un reflow pour la transition
            dropdown.offsetHeight; 
            dropdown.classList.remove('opacity-0');
            
            if (this._lastNotifications && this._lastNotifications.length > 0) {
                this.renderNotifications(this._lastNotifications);
            }
            this.loadNotifications();
        } else {
            console.log("DEBUG: Fermeture du dropdown");
            dropdown.classList.add('opacity-0');
            setTimeout(() => dropdown.classList.add('hidden'), 200);
        }
    }

    /**
     * Fermeture au clic exterieur
     */
    static setupNotificationsCloseOnOutsideClick() {
        document.addEventListener('click', (e) => {
            const dropdown = document.getElementById('notifications-dropdown');
            const container = document.getElementById('notifications-container');
            if (!dropdown || !container) return;
            if (!dropdown.classList.contains('hidden') && !container.contains(e.target)) {
                dropdown.classList.add('opacity-0');
                setTimeout(() => dropdown.classList.add('hidden'), 200);
            }
        });
    }

    /**
     * Charge les notifications Laravel depuis l'API
     */
    static async loadNotifications() {
        try {
            console.log("DEBUG: Chargement des notifications...");
            const response = await fetch(`${this.getApiBaseUrl()}/notifications`, {
                headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' }
            });
            const data = await response.json();
            console.log("DEBUG: Notifications recues:", data);
            if (data.success && data.notifications) {
                this._lastNotifications = data.notifications;
                this.renderNotifications(data.notifications);
            }
        } catch (e) { 
            console.error("DEBUG ERROR: Echec du chargement des notifications", e);
        }
    }

    static _lastNotifications = [];

    /**
     * Affiche les notifications dans le dropdown
     */
    static renderNotifications(notifications) {
        const container = document.getElementById('notifications-list-container');
        if (!container) return;
        const unread = notifications.filter(n => !n.read_at);
        const badge = document.getElementById('notifications-badge');
        if (badge) {
            if (unread.length > 0) { badge.textContent = unread.length; badge.classList.remove('hidden'); }
            else { badge.classList.add('hidden'); }
        }
        const badgeDropdown = document.getElementById('notifications-badge-dropdown');
        if (badgeDropdown) badgeDropdown.textContent = unread.length + ' non lue(s)';
        container.innerHTML = '';
        if (notifications.length === 0) {
            container.innerHTML = '<div class="px-4 py-6 text-center text-xs text-gray-400">Aucune notification</div>';
            return;
        }
        notifications.slice(0, 5).forEach(n => {
            const isUnread = !n.read_at;
            const msg = n.contenu || n.message || 'Nouveau message';
            const time = this.formatDateTime(n.created_at);
            const div = document.createElement('div');
            div.className = `px-4 py-3 border-b border-gray-50 hover:bg-gray-50 cursor-pointer transition-smooth flex items-start gap-3 ${isUnread ? 'bg-blue-50/30' : ''}`;
            div.innerHTML = `<div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-primary flex-shrink-0"><i class="fa-solid fa-message text-xs"></i></div><div class="flex-1 min-w-0"><p class="text-xs text-gray-900 font-medium truncate">${msg.length > 60 ? msg.substring(0,60)+'...' : msg}</p><p class="text-[10px] text-gray-400 mt-0.5">${time}</p></div>${isUnread ? '<div class="w-2 h-2 rounded-full bg-red-500 flex-shrink-0 mt-1"></div>' : ''}`;
            div.onclick = () => {
                const messagesLink = document.querySelector('a[onclick*="messages"]');
                if (messagesLink) messagesLink.click();
                this.toggleNotificationsDropdown();
            };
            container.appendChild(div);
        });
        if (unread.length > 0) {
            const markAll = document.createElement('div');
            markAll.className = 'px-4 py-2 text-center';
            markAll.innerHTML = `<button onclick="ChatManager.markAllNotificationsRead()" class="text-[10px] text-primary font-bold hover:underline">Tout marquer comme lu (${unread.length})</button>`;
            container.appendChild(markAll);
        }
    }

    /**
     * Marque toutes les notifications comme lues
     */
    static async markAllNotificationsRead() {
        try {
            await fetch(`${this.getApiBaseUrl()}/notifications/read-all`, {
                method: 'POST',
                headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' }
            });
            this.loadNotifications();
            this.updateUnreadCount();
        } catch (e) { console.error('Erreur marquage lectures', e); }
    }

    /**
     * Demarre la mise a jour automatique du badge
     */
   static startUnreadPolling() {
    if (this._unreadInterval) return; 
    
    this.loadNotifications();
    this.updateUnreadCount();

    this._unreadInterval = setInterval(() => {
        this.updateUnreadCount();
        this.loadNotifications();
    }, 120000); // Passé de 15s à 2min (120000ms) pour alléger le serveur, Pusher gère le temps réel.

    // Echo : temps reel
    try {
        if (window.Echo) {
            const currentUserId = this._getCurrentUserId();
            console.log("DEBUG: Souscription Echo canal prive user." + currentUserId);
            if (currentUserId && !this._echoUnreadListenerAttached) {
                window.Echo.private(`user.${currentUserId}`)
                    .listen('.notification', (e) => {
                        console.log("DEBUG: Notification recue via Echo:", e);
                        this.updateUnreadCount();
                        this.loadNotifications();
                        this.refreshReservationViews(e);

                        const messagesSection = document.getElementById('section-messages');
                        const isOnMessages = messagesSection && !messagesSection.classList.contains('hidden');

                        if (!isOnMessages) {
                            let preview = e.contenu || e.message || 'Nouvelle notification';
                            let title = e.title || 'Notification';
                            let type = 'info';

                            if (e.type === 'payment_confirmed') {
                                title = '💰 Paiement Reçu !';
                                type = 'success';
                            } else if (e.title?.includes('terminé')) {
                                title = '🏁 Travaux Terminés';
                                type = 'success';
                            } else if (e.title?.includes('démarré')) {
                                title = '🚀 Travaux en cours';
                                type = 'info';
                            }

                            ChatManager.showToast(preview, 8000, type, title);
                        } else if (this.currentReservationId === e.reservation_id) {
                            this.fetchMessages(false, true);
                        }
                    });
                this._echoUnreadListenerAttached = true;
            }
        }
    } catch (e) { console.warn('Echo unread listener error', e); }
}

    static refreshReservationViews(event = {}) {
        if (!event || !event.reservation_id) return;

        if (typeof window.renderClientBookings === 'function') {
            window.renderClientBookings();
        }

        if (typeof window.loadArtisanReservations === 'function') {
            window.loadArtisanReservations();
        }

        if (typeof window.renderArtisanReservations === 'function') {
            window.renderArtisanReservations();
        }
    }

    /**
     * Charge la liste des conversations
     */
    static async loadConversations() {
        if (this.chatInterval) {
            clearInterval(this.chatInterval);
            this.chatInterval = null;
        }

        try {
            const response = await fetch(`${this.getApiBaseUrl()}/reservations`, {
                headers: {
                    'Authorization': `Bearer ${this.getAuthToken()}`,
                    'Accept': 'application/json'
                }
            });
            const data = await response.json();
            let reservations = [];

            if (Array.isArray(data)) {
                reservations = data;
            } else if (data && Array.isArray(data.reservations)) {
                reservations = data.reservations;
            } else if (data && Array.isArray(data.data)) {
                reservations = data.data;
            } else if (data && data.success && data.reservation) {
                reservations = [data.reservation];
            }

            this.renderConversationsSidebar(reservations);
            this.updateUnreadCount();

            const pendingReservationId = sessionStorage.getItem('pending_chat_reservation_id');
            const targetReservationId = pendingReservationId || this.currentReservationId;
            const targetReservation = targetReservationId
                ? reservations.find(res => String(res.id) === String(targetReservationId))
                : null;

            if (targetReservation || (!this.currentReservationId && reservations.length > 0)) {
                const firstRes = targetReservation || reservations[0];
                const currentUser = (typeof AuthManager !== 'undefined' && AuthManager.getCurrentUser) ? AuthManager.getCurrentUser() : null;
                const isArtisan = String(currentUser?.id) === String(firstRes.artisan_id || firstRes.artisan?.id);
                const client = firstRes.clientUser || firstRes.client_user || firstRes.client || null;
                const artisan = firstRes.artisanUser || firstRes.artisan_user || firstRes.artisan || null;
                const pendingContactName = sessionStorage.getItem('pending_chat_contact_name');
                const contactName = pendingContactName || (isArtisan ? (client?.name || 'Client') : (artisan?.name || 'Artisan'));
                
                setTimeout(() => {
                    const firstElem = document.getElementById(`conv-tab-${firstRes.id}`);
                    this.selectConversation(firstRes.id, contactName, firstElem);
                    if (pendingReservationId) {
                        sessionStorage.removeItem('pending_chat_reservation_id');
                        sessionStorage.removeItem('pending_chat_contact_name');
                    }
                }, 100);
            }
        } catch (error) {
            console.error("Erreur de chargement des conversations", error);
        }
    }

    /**
     * Met a jour les badges de notification
     */
    static async updateUnreadCount() {
        try {
            // 1. Messages non lus
            const msgResponse = await fetch(`${this.getApiBaseUrl()}/messages/unread-count`, {
                headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' }
            });
            const msgData = await msgResponse.json();
            
            // 2. Notifications Laravel non lues
            let notifCount = 0;
            try {
                const notifResponse = await fetch(`${this.getApiBaseUrl()}/notifications/unread-count`, {
                    headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' }
                });
                const notifData = await notifResponse.json();
                notifCount = notifData.count || 0;
            } catch (e2) { 
                console.warn("DEBUG: Erreur unread-count notifications", e2);
            }

            console.log(`DEBUG: Unread count - Messages: ${msgData.count || 0}, Notifs: ${notifCount}`);
            
            // Badge Messages (messages non lus uniquement)
            const sidebarBadge = document.getElementById('unread-messages-count');
            if (sidebarBadge) {
                const messageCount = msgData.count || 0;
                if (messageCount > 0) {
                    sidebarBadge.textContent = messageCount;
                    sidebarBadge.classList.remove('hidden');
                } else {
                    sidebarBadge.classList.add('hidden');
                }
            }

            // Badge Cloche (Uniquement Notifs Laravel)
            const bellBadge = document.getElementById('notifications-badge');
            if (bellBadge) {
                if (notifCount > 0) {
                    bellBadge.textContent = notifCount;
                    bellBadge.classList.remove('hidden');
                } else {
                    bellBadge.classList.add('hidden');
                }
            }
        } catch (e) { 
            console.error("DEBUG ERROR: Echec updateUnreadCount", e);
        }
    }

    /**
     * Liste des conversations sidebar
     */
    static renderConversationsSidebar(reservations) {
        const container = document.getElementById('conversations-list');
        if (!container) return;
        
        container.innerHTML = '';
        const currentUser = (typeof AuthManager !== 'undefined' && AuthManager.getCurrentUser) ? AuthManager.getCurrentUser() : null;

        if (!reservations || reservations.length === 0) {
            container.innerHTML = '<div class="p-4 text-center text-sm text-gray-400">Aucune conversation.</div>';
            return;
        }

        reservations.forEach(res => {
            const isArtisan = String(currentUser?.id) === String(res.artisan_id || res.artisan?.id);
            const client = res.clientUser || res.client_user || res.client || null;
            const artisan = res.artisanUser || res.artisan_user || res.artisan || null;
            let contactName;
            try {
                if (isArtisan) {
                    contactName = client?.name || 'Client';
                } else {
                    contactName = (artisan?.name) || (client?.name) || (res.contact_name) || 'Contact';
                }
            } catch (e) {
                contactName = 'Contact';
            }
            const initials = contactName.substring(0, 2).toUpperCase();

            const div = document.createElement('div');
            div.className = `p-4 hover:bg-blue-50 cursor-pointer transition-smooth border-l-4 border-transparent`;
            div.id = `conv-tab-${res.id}`;
            div.onclick = () => this.selectConversation(res.id, contactName, div);

            div.innerHTML = `
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-blue-100 text-primary flex items-center justify-center font-bold mr-3">${initials}</div>
                    <div class="flex-1 overflow-hidden">
                        <div class="flex justify-between items-center">
                            <h4 class="font-bold text-sm text-gray-900">${contactName}</h4>
                        </div>
                        <p class="text-xs text-gray-500 font-medium truncate">Demande: ${res.problem_description || res.description || ''}</p>
                    </div>
                </div>
            `;
            container.appendChild(div);
        });
    }

    /**
     * Ouvre une conversation spécifique
     */
    static async selectConversation(reservationId, contactName, element) {
        if (this.chatInterval) {
            clearInterval(this.chatInterval);
            this.chatInterval = null;
        }

        if (this.currentReservationId && window.Echo) {
            window.Echo.leave(`reservation.${this.currentReservationId}`);
        }

        this.currentReservationId = reservationId;
        this.presenceUsers.clear();
        this.updatePresenceStatus(false);

        document.querySelectorAll('#conversations-list > div').forEach(div => {
            div.classList.remove('bg-blue-50/30', 'border-primary');
            div.classList.add('border-transparent');
        });
        if (element) {
            element.classList.add('bg-blue-50/30', 'border-primary');
            element.classList.remove('border-transparent');
        }

        document.getElementById('chat-with-name').textContent = 'Discussion avec ' + contactName;
        const avatarEl = document.getElementById('chat-current-avatar');
        if (avatarEl) avatarEl.textContent = contactName.substring(0, 2).toUpperCase();

        this.showChatWindowOnMobile();

        await this.fetchMessages();

        try {
            await fetch(`${this.getApiBaseUrl()}/notifications/mark-read-by-reservation`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${this.getAuthToken()}`,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ reservation_id: reservationId })
            });
            
            // Également marquer les MESSAGES comme lus
            await fetch(`${this.getApiBaseUrl()}/reservations/${reservationId}/mark-read`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${this.getAuthToken()}`,
                    'Accept': 'application/json'
                }
            });

            // Petit délai pour laisser le temps au serveur de mettre à jour le décompte
            setTimeout(() => this.updateUnreadCount(), 500);
        } catch (e) { 
            console.error("Erreur marquage lecture par réservation", e);
        }

        if (window.Echo) {
            const currentUserId = this._getCurrentUserId();
            window.Echo.join(`reservation.${this.currentReservationId}`)
                .here((users) => {
                    this.presenceUsers = new Set(
                        (users || [])
                            .map(user => String(user.id ?? user.user_id ?? ''))
                            .filter(id => id && id !== currentUserId)
                    );
                    this.updatePresenceStatus(this.presenceUsers.size > 0);
                })
                .joining((user) => {
                    const userId = String(user.id ?? user.user_id ?? '');
                    if (userId && userId !== currentUserId) {
                        this.presenceUsers.add(userId);
                        this.updatePresenceStatus(true);
                    }
                })
                .leaving((user) => {
                    const userId = String(user.id ?? user.user_id ?? '');
                    if (userId && userId !== currentUserId) {
                        this.presenceUsers.delete(userId);
                        this.updatePresenceStatus(this.presenceUsers.size > 0);
                    }
                })
                .listen('.message.sent', (e) => {
                    this.appendMessage(e.message);
                    // Dès qu'un message arrive, on rafraîchit les décomptes
                    setTimeout(() => this.updateUnreadCount(), 200);
                });
        }

        // Fallback de sécurité (toutes les 60 secondes au lieu de 5s) si jamais la connexion WebSocket saute
        this.chatInterval = setInterval(() => {
            if (this.currentReservationId) {
                this.fetchMessages(false,true);
            }
        }, 60000);

        this.updateUnreadCount();
    }

    static isMobileChatLayout() {
        return window.matchMedia && window.matchMedia('(max-width: 767px)').matches;
    }

    static showChatWindowOnMobile() {
        if (!this.isMobileChatLayout()) return;

        const sidebar = document.getElementById('chat-sidebar');
        const windowEl = document.getElementById('chat-window');

        if (sidebar) sidebar.classList.add('hidden');
        if (windowEl) {
            windowEl.classList.remove('hidden');
            windowEl.classList.add('flex');
        }
    }

    static showChatSidebarOnMobile() {
        if (!this.isMobileChatLayout()) return;

        const sidebar = document.getElementById('chat-sidebar');
        const windowEl = document.getElementById('chat-window');

        if (sidebar) sidebar.classList.remove('hidden');
        if (windowEl) {
            windowEl.classList.add('hidden');
            windowEl.classList.remove('flex');
        }
    }

    static messagesPage = 0;
    static allMessages = [];
    static PAGE_SIZE = 20;

    /**
     * Recupere les messages
     */
    static async fetchMessages(scrollToBottom = true, loadMore = false) {
        if (!this.currentReservationId) return;

        try {
            if (!loadMore) {
                this.messagesPage = 0;
                this.allMessages = [];
            }

            const response = await fetch(`${this.getApiBaseUrl()}/reservations/${this.currentReservationId}/messages`, {
                headers: {
                    'Authorization': `Bearer ${this.getAuthToken()}`,
                    'Accept': 'application/json'
                }
            });
            const data = await response.json();
            
            if (data.success) {
                this.allMessages = data.messages;
                this.renderMessages(scrollToBottom);
            }
        } catch (error) {
            console.error("Erreur de recuperation des messages", error);
        }
    }

    /**
     * Plus de messages
     */
    static loadMoreMessages() {
        this.messagesPage++;
        this.renderMessages(false, true);
    }

    static _getCurrentUserId() {
        const user = (typeof AuthManager !== 'undefined' && AuthManager.getCurrentUser) ? AuthManager.getCurrentUser() : null;
        return String(user?.id ?? user?.user_id ?? '');
    }

    static updatePresenceStatus(isOnline) {
        const indicator = document.getElementById('chat-presence-indicator');
        const text = document.getElementById('chat-presence-text');

        if (indicator) {
            indicator.classList.toggle('bg-green-500', isOnline);
            indicator.classList.toggle('bg-gray-300', !isOnline);
            indicator.classList.toggle('animate-pulse', isOnline);
        }

        if (text) {
            text.textContent = isOnline ? 'En ligne' : 'Hors ligne';
            text.classList.toggle('text-green-500', isOnline);
            text.classList.toggle('text-gray-400', !isOnline);
        }
    }

    static escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    static truncateFileName(name, max = 34) {
        const value = String(name || 'piece-jointe');
        if (value.length <= max) return value;
        const dotIndex = value.lastIndexOf('.');
        const extension = dotIndex > -1 ? value.slice(dotIndex) : '';
        const base = dotIndex > -1 ? value.slice(0, dotIndex) : value;
        return `${base.slice(0, Math.max(8, max - extension.length - 3))}...${extension}`;
    }

    static isImageAttachment(fileUrl = '', mime = '') {
        const cleanUrl = String(fileUrl).split('?')[0].toLowerCase();
        return String(mime).toLowerCase().startsWith('image/')
            || /\.(png|jpe?g|gif|webp|bmp|svg)$/i.test(cleanUrl)
            || String(fileUrl).startsWith('data:image/');
    }

    static normalizeAttachmentUrl(fileUrl = '') {
        const value = String(fileUrl || '').trim();
        if (!value) return '';
        if (/^(https?:\/\/|\/storage\/|data:)/i.test(value)) return value;
        if (/^storage\//i.test(value)) return '/' + value;
        if (!value.includes('/') && /\.(png|jpe?g|gif|webp|bmp|svg|pdf|docx?|xlsx?|zip)$/i.test(value.split('?')[0])) {
            return '/storage/messages/' + value;
        }
        return value;
    }

    static renderAttachment(fileUrl, filename = 'piece-jointe', mime = '') {
        const normalizedUrl = this.normalizeAttachmentUrl(fileUrl);
        const safeUrl = this.escapeHtml(normalizedUrl);
        const safeName = this.escapeHtml(filename || 'piece-jointe');
        const shortName = this.escapeHtml(this.truncateFileName(filename));
        const isImage = this.isImageAttachment(normalizedUrl, mime || filename);

        if (isImage) {
            return `
                <div class="chat-attachment mt-1 max-w-[240px]">
                    <div class="relative inline-block group rounded-xl overflow-hidden border border-black/10 bg-black/5">
                        <a href="${safeUrl}" target="_blank" rel="noopener">
                            <img src="${safeUrl}" alt="${safeName}" class="max-w-[240px] max-h-[260px] object-cover block">
                        </a>
                        <a href="${safeUrl}" download="${safeName}" title="Telecharger" class="absolute top-2 right-2 w-8 h-8 rounded-full bg-black/60 text-white flex items-center justify-center hover:bg-black transition-colors">
                            <i class="fa-solid fa-download text-xs"></i>
                        </a>
                    </div>
                </div>
            `;
        }

        return `
            <a href="${safeUrl}" target="_blank" rel="noopener" download="${safeName}" class="mt-1 flex items-center gap-3 max-w-[260px] rounded-xl border border-black/10 bg-white/70 px-3 py-2 text-sm hover:bg-white transition-colors">
                <span class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-file-arrow-down"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold truncate">${shortName}</span>
                    <span class="block text-[10px] opacity-60">Ouvrir ou telecharger</span>
                </span>
                <i class="fa-solid fa-download text-xs opacity-70"></i>
            </a>
        `;
    }

    static renderMessageContent(contenu) {
        const raw = String(contenu ?? '');
        if (!raw) return '';

        try {
            const parsed = JSON.parse(raw);
            if (parsed && parsed.file) {
                const textHtml = parsed.text ? `<div class="mb-1">${this.escapeHtml(parsed.text)}</div>` : '';
                const filename = parsed.filename || String(parsed.file).split('/').pop() || 'piece-jointe';
                return textHtml + this.renderAttachment(parsed.file, filename, parsed.mime || '');
            }
        } catch (e) {
            // Le message n'est pas un JSON structuré, on tente un rendu de secours.
        }

        const trimmed = raw.trim();
        const looksLikeFileUrl = /^(https?:\/\/|\/storage\/|storage\/|data:image\/)/i.test(trimmed)
            && /\.(png|jpe?g|gif|webp|bmp|svg|pdf|docx?|xlsx?|zip)(\?.*)?$/i.test(trimmed.split('#')[0]);

        if (looksLikeFileUrl || trimmed.startsWith('data:image/')) {
            const filename = trimmed.startsWith('data:image/') ? 'image.png' : trimmed.split('/').pop().split('?')[0];
            return this.renderAttachment(trimmed, filename);
        }

        return this.escapeHtml(raw);
    }

    /**
     * Ajoute un message
     */
    static appendMessage(msg) {
        const container = document.getElementById('chat-messages-container');
        if (!container) return;
        
        const currentUserId = this._getCurrentUserId();
        const senderId = String(msg.expediteur_id ?? msg.expediteur?.id ?? msg.sender_id ?? '');
        const isMe = senderId !== '' && senderId === currentUserId;
        const time = this.formatDateTime(msg.created_at || new Date());

        let contentHtml = this.renderMessageContent(msg.contenu);

        let isSystem = false;
        if (typeof contentHtml === 'string' && contentHtml.startsWith('[SYSTEM]')) {
            isSystem = true;
            contentHtml = contentHtml.substring(8).trim();
        }

        const msgDiv = document.createElement('div');
        if (isSystem) {
            const user = AuthManager.getCurrentUser();
            const isArtisan = ChatManager.isArtisanUser(user);

            // Dynamically translate system messages
            if (contentHtml.includes("L'artisan a déclaré les travaux terminés. Un code PIN de validation a été envoyé au client par email.")) {
                contentHtml = isArtisan 
                    ? "Vous avez déclaré les travaux terminés. Un code PIN de validation a été envoyé au client par email."
                    : "L'artisan a déclaré les travaux terminés. Un code PIN de validation vous a été envoyé par email.";
            } else if (contentHtml.includes("Votre mission est terminée. Félicitations ! Le paiement de") && contentHtml.includes("a été libéré sur le solde de l'artisan.")) {
                if (isArtisan) {
                    contentHtml = contentHtml.replace("a été libéré sur le solde de l'artisan.", "a été libéré sur votre solde.");
                } else {
                    contentHtml = contentHtml.replace("Votre mission", "La mission");
                }
            }

            msgDiv.className = `flex justify-center my-4`;
            msgDiv.innerHTML = `
                <div class="bg-gray-100 text-gray-600 text-xs px-4 py-2 rounded-2xl border border-gray-200 shadow-sm flex items-center gap-2 max-w-[85%] text-center">
                    <i class="fa-solid fa-bell text-gray-400 shrink-0"></i>
                    <div class="font-medium">${contentHtml} <span class="opacity-50 block text-[9px] mt-0.5">${time}</span></div>
                </div>
            `;
        } else {
            let statusIcon = '';
            if (isMe) {
                statusIcon = msg.lu 
                    ? '<i class="fa-solid fa-check-double text-blue-400 ml-1 text-[10px]"></i>' 
                    : '<i class="fa-solid fa-check-double text-gray-400 opacity-70 ml-1 text-[10px]"></i>';
            }
            
            msgDiv.className = `chat-message ${isMe ? 'msg-sent' : 'msg-received'}`;
            msgDiv.innerHTML = `
                <div class="bubble">
                    <div class="bubble-text">${contentHtml}</div>
                    <span class="bubble-time flex items-center justify-end">${time} ${statusIcon}</span>
                </div>
            `;
        }
        container.appendChild(msgDiv);
        container.scrollTop = container.scrollHeight;
    }

    /**
     * Affiche les bulles
     */
    static renderMessages(scrollToBottom, fromLoadMore) {
        const container = document.getElementById('chat-messages-container');
        if (!container) return;
        
        const currentUserId = this._getCurrentUserId();

        if (!this.allMessages || this.allMessages.length === 0) {
            container.innerHTML = '<div class="text-center my-4 text-xs text-gray-400">Debut de la conversation protegee. Aucun numero de telephone ne doit etre partage.</div>';
            return;
        }

        const total = this.allMessages.length;
        const maxVisible = (this.messagesPage + 1) * this.PAGE_SIZE;
        const visibleMessages = this.allMessages.slice(Math.max(0, total - maxVisible), total);
        const hasMore = total > maxVisible;

        if (!fromLoadMore) {
            container.innerHTML = '';
        }

        if (fromLoadMore) {
            const existingBtn = container.querySelector('.load-more-btn');
            if (existingBtn) existingBtn.remove();
        }

        if (hasMore && !fromLoadMore) {
            const loadMoreBtn = document.createElement('div');
            loadMoreBtn.className = 'text-center py-2 load-more-btn';
            loadMoreBtn.innerHTML = `<button onclick="ChatManager.loadMoreMessages()" class="text-xs text-primary font-bold hover:underline"><i class="fa-solid fa-chevron-up mr-1"></i> Afficher les messages precedents (${total - maxVisible} de plus)</button>`;
            container.appendChild(loadMoreBtn);
        } else if (hasMore && fromLoadMore) {
            const loadMoreBtn = document.createElement('div');
            loadMoreBtn.className = 'text-center py-2 load-more-btn';
            const remaining = total - (this.messagesPage + 1) * this.PAGE_SIZE;
            if (remaining > 0) {
                loadMoreBtn.innerHTML = `<button onclick="ChatManager.loadMoreMessages()" class="text-xs text-primary font-bold hover:underline"><i class="fa-solid fa-chevron-up mr-1"></i> Afficher les messages precedents (${remaining} de plus)</button>`;
                if (container.firstChild) {
                    container.insertBefore(loadMoreBtn, container.firstChild);
                } else {
                    container.appendChild(loadMoreBtn);
                }
            }
        }

        visibleMessages.forEach(msg => {
            const senderId = String(msg.expediteur_id ?? msg.expediteur?.id ?? msg.sender_id ?? '');
            const isMe = senderId !== '' && senderId === currentUserId;
            const time = this.formatDateTime(msg.created_at);
            
            const msgDiv = document.createElement('div');
            msgDiv.className = `chat-message ${isMe ? 'msg-sent' : 'msg-received'}`;
            
            let contentHtml = this.renderMessageContent(msg.contenu);

            let isSystem = false;
            if (typeof contentHtml === 'string' && contentHtml.startsWith('[SYSTEM]')) {
                isSystem = true;
                contentHtml = contentHtml.substring(8).trim();
            }

            if (isSystem) {
                msgDiv.className = `flex justify-center my-4`;
                
                const user = AuthManager.getCurrentUser();
                const isArtisan = ChatManager.isArtisanUser(user);
                const isClient = !isArtisan;

                // Dynamically translate system messages
                if (contentHtml.includes("L'artisan a déclaré les travaux terminés. Un code PIN de validation a été envoyé au client par email.")) {
                    contentHtml = isArtisan 
                        ? "Vous avez déclaré les travaux terminés. Un code PIN de validation a été envoyé au client par email."
                        : "L'artisan a déclaré les travaux terminés. Un code PIN de validation vous a été envoyé par email.";
                } else if (contentHtml.includes("Votre mission est terminée. Félicitations ! Le paiement de") && contentHtml.includes("a été libéré sur le solde de l'artisan.")) {
                    if (isArtisan) {
                        contentHtml = contentHtml.replace("a été libéré sur le solde de l'artisan.", "a été libéré sur votre solde.");
                    } else {
                        contentHtml = contentHtml.replace("Votre mission", "La mission");
                    }
                }

                // Détection d'un devis ou d'un changement de statut contrat
                let actionButtonsHtml = '';
                const lowerContent = contentHtml.toLowerCase();
                const isDevis = lowerContent.includes('devis') || lowerContent.includes('contrat');
                const isPaye = lowerContent.includes('sécurisé') || lowerContent.includes('payé');
                const isTermine = (lowerContent.includes('terminés') || lowerContent.includes('terminé')) 
                                  && !lowerContent.includes('libéré') 
                                  && !lowerContent.includes('félicitations');

                // Cas 1 : Devis reçu par le client
                if (isDevis && isClient) {
                    actionButtonsHtml = `
                        <div class="mt-3 flex flex-wrap justify-center gap-2" id="actions-${msg.id}">
                            <button onclick="ChatManager.handleContractAction(${this.currentReservationId}, 'view')" class="px-3 py-1.5 bg-primary text-white text-[10px] font-bold rounded-lg hover:bg-primary-dark transition-all shadow-sm">
                                <i class="fa-solid fa-eye mr-1"></i> Voir le Devis
                            </button>
                            <button onclick="ChatManager.handleContractAction(${this.currentReservationId}, 'accept')" class="px-3 py-1.5 bg-green-500 text-white text-[10px] font-bold rounded-lg hover:bg-green-600 transition-all shadow-sm">
                                <i class="fa-solid fa-check mr-1"></i> Accepter
                            </button>
                        </div>
                    `;
                }
                
                // Cas 2 : Paiement sécurisé -> L'artisan peut démarrer
                if (isPaye && isArtisan) {
                    actionButtonsHtml = `
                        <div class="mt-3 flex flex-wrap justify-center gap-2" id="actions-${msg.id}">
                            <button onclick="ChatManager.handleContractAction(${this.currentReservationId}, 'start')" class="px-4 py-2 bg-secondary text-white text-[10px] font-bold rounded-lg hover:bg-secondary-dark transition-all shadow-md">
                                <i class="fa-solid fa-play mr-1"></i> Démarrer les Travaux
                            </button>
                        </div>
                    `;
                }

                // Cas 3 : Travaux en cours -> L'artisan peut terminer
                if (lowerContent.includes('démarrés') && isArtisan) {
                    actionButtonsHtml = `
                        <div class="mt-3 flex flex-wrap justify-center gap-2" id="actions-${msg.id}">
                            <button onclick="ChatManager.handleContractAction(${this.currentReservationId}, 'finish')" class="px-4 py-2 bg-green-600 text-white text-[10px] font-bold rounded-lg hover:bg-green-700 transition-all shadow-md">
                                <i class="fa-solid fa-flag-checkered mr-1"></i> Marquer comme Terminé
                            </button>
                        </div>
                    `;
                }

                // Cas 4 : Travaux terminés -> Le client doit valider
                if (isTermine && isClient) {
                    actionButtonsHtml = `
                        <div class="mt-3 flex flex-wrap justify-center gap-2" id="actions-${msg.id}">
                            <button onclick="ChatManager.handleContractAction(${this.currentReservationId}, 'validate')" class="px-4 py-2 bg-blue-600 text-white text-[10px] font-bold rounded-lg hover:bg-blue-700 transition-all shadow-md">
                                <i class="fa-solid fa-certificate mr-1"></i> Valider & Débloquer les fonds
                            </button>
                        </div>
                    `;
                }

                msgDiv.innerHTML = `
                    <div class="bg-gray-100 text-gray-600 text-xs px-4 py-2 rounded-2xl border border-gray-200 shadow-sm flex flex-col items-center gap-1 max-w-[85%] text-center">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-bell text-gray-400 shrink-0"></i>
                            <div class="font-medium">${contentHtml}</div>
                        </div>
                        ${actionButtonsHtml}
                        <span class="opacity-50 block text-[9px] mt-0.5">${time}</span>
                    </div>
                `;
            } else {
                let statusIcon = '';
                if (isMe) {
                    statusIcon = msg.lu 
                        ? '<i class="fa-solid fa-check-double text-blue-400 ml-1 text-[10px]"></i>' 
                        : '<i class="fa-solid fa-check-double text-gray-400 opacity-70 ml-1 text-[10px]"></i>';
                }

                msgDiv.innerHTML = `
                    <div class="bubble">
                        <div class="bubble-text">${contentHtml}</div>
                        <span class="bubble-time flex items-center justify-end">${time} ${statusIcon}</span>
                    </div>
                `;
            }
            container.appendChild(msgDiv);
        });

        if (scrollToBottom) {
            setTimeout(() => { container.scrollTop = container.scrollHeight; }, 50);
        }
    }

    /**
     * Envoie un message
     */
    static async sendMessage() {
        const input = document.getElementById('chat-input');
        const fileInput = document.getElementById('chat-file-input');
        const content = input ? input.value.trim() : '';

        const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
        if (!this.currentReservationId) return;
        if (!content && !hasFile) return;

        if (input) input.value = '';
        
        // Optimisme : masquer le preview du fichier s'il y en avait un
        const filePreviewContainer = document.getElementById('chat-file-preview');
        if (filePreviewContainer) filePreviewContainer.classList.add('hidden');

        const container = document.getElementById('chat-messages-container');
        const time = "Envoi...";
        const optimisticDiv = document.createElement('div');
        optimisticDiv.className = 'chat-message msg-sent opacity-60';
        optimisticDiv.dataset.optimistic = 'true';

        if (hasFile) {
            const f = fileInput.files[0];
            optimisticDiv.innerHTML = `
                <div class="bubble">
                    <div class="bubble-text">${content ? content + '<br/>' : ''}<strong>Fichier:</strong> ${f.name}</div>
                    <span class="bubble-time">${time}</span>
                </div>
            `;
        } else {
            optimisticDiv.innerHTML = `
                <div class="bubble">
                    <div class="bubble-text">${content}</div>
                    <span class="bubble-time">${time}</span>
                </div>
            `;
        }
        container.appendChild(optimisticDiv);
        container.scrollTop = container.scrollHeight;

        try {
            let fetchOptions = { method: 'POST', headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' } };
            if (hasFile) {
                const f = fileInput.files[0];
                const form = new FormData();
                form.append('reservation_id', this.currentReservationId);
                form.append('contenu', content);
                form.append('file', f);
                fetchOptions.body = form;
            } else {
                fetchOptions.headers['Content-Type'] = 'application/json';
                fetchOptions.body = JSON.stringify({ reservation_id: this.currentReservationId, contenu: content });
            }

            const response = await fetch(`${this.getApiBaseUrl()}/messages`, fetchOptions);
            let data = {};
            try { data = await response.json(); } catch (e) { }

            if (response.ok && data.success) {
                if (hasFile && fileInput) { 
                    fileInput.value = null; 
                    const nameEl = document.getElementById('chat-file-name'); 
                    if (nameEl) nameEl.textContent = ''; 
                }
                await this.fetchMessages(); 
                // Force rafraîchissement badges après envoi
                setTimeout(() => this.updateUnreadCount(), 300);
                return;
            }

            input.value = content; 
            ChatManager.showToast(data?.message || 'Erreur lors de l\'envoi.', 4000);
        } catch (error) {
            input.value = content; 
            ChatManager.showToast('Erreur reseau.', 4000);
        }
    }

    /**
     * Formate date et heure (Conversion UTC vers Local)
     */
    static formatDateTime(dateStr) {
        if (!dateStr) return '';
        
        let normalizedDateStr = dateStr;
        // Si le format est "YYYY-MM-DD HH:MM:SS" (SQL sans fuseau), on suppose que c'est de l'UTC
        if (typeof dateStr === 'string' && !dateStr.includes('T') && !dateStr.includes('Z') && !dateStr.includes('+')) {
            // Mais seulement si l'heure semble être en UTC (proche de maintenant ou dans le passé)
            // Pour éviter de rajouter Z sur une heure déjà locale.
            // En fait, on va juste transformer l'espace en T et ajouter Z.
            normalizedDateStr = dateStr.replace(' ', 'T') + 'Z';
        }
        
        let date = new Date(normalizedDateStr);
        
        // Si la date résultante est dans le futur de plus de 30 minutes, 
        // c'est probablement qu'on a ajouté Z sur une heure déjà locale.
        // On annule alors la normalisation.
        if (!isNaN(date.getTime()) && (date.getTime() - Date.now() > 30 * 60 * 1000)) {
            date = new Date(dateStr);
        }

        const now = new Date();
        const isToday = date.toDateString() === now.toDateString();
        
        const timeStr = date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        
        if (isToday) {
            return "Aujourd'hui " + timeStr;
        } else {
            const dateOptions = { day: '2-digit', month: '2-digit' };
            if (date.getFullYear() !== now.getFullYear()) {
                dateOptions.year = 'numeric';
            }
            return date.toLocaleDateString([], dateOptions) + ' ' + timeStr;
        }
    }

    /**
     * Gère le changement de fichier (Ajout du format et bouton X)
     */
    static handleFileSelect(event) {
        const input = event.target;
        const container = document.getElementById('chat-file-preview');
        const nameEl = document.getElementById('chat-file-name');
        
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const extension = file.name.split('.').pop().toUpperCase();
            const size = (file.size / 1024).toFixed(1); // KB
            
            if (nameEl) {
                nameEl.innerHTML = `
                    <span class="font-bold text-primary">[${extension}]</span> ${file.name} 
                    <span class="text-[10px] text-gray-400">(${size} KB)</span>
                `;
            }
            
            if (container) container.classList.remove('hidden');
        } else {
            if (container) container.classList.add('hidden');
        }
    }

    /**
     * Annule la sélection de fichier
     */
    static clearFile() {
        const input = document.getElementById('chat-file-input');
        const container = document.getElementById('chat-file-preview');
        if (input) input.value = '';
        if (container) container.classList.add('hidden');
    }

    /**
     * Toast Premium & Animé
     */
    static showToast(message, timeout = 5000, type = 'info', title = null) {
        // Supprimer l'ancien toast s'il existe
        const oldToast = document.getElementById('app-toast');
        if (oldToast) oldToast.remove();

        const toast = document.createElement('div');
        toast.id = 'app-toast';
        
        // Configuration selon le type
        const configs = {
            'info': { icon: 'fa-circle-info', color: 'bg-blue-600', sound: null },
            'success': { icon: 'fa-circle-check', color: 'bg-green-600', sound: 'https://assets.mixkit.co/active_storage/sfx/2354/2354-preview.mp3' },
            'error': { icon: 'fa-circle-xmark', color: 'bg-red-600', sound: 'https://assets.mixkit.co/active_storage/sfx/2358/2358-preview.mp3' },
            'warning': { icon: 'fa-triangle-exclamation', color: 'bg-amber-500', sound: null }
        };
        const config = configs[type] || configs.info;

        toast.className = `fixed top-6 right-6 ${config.color} text-white px-6 py-4 rounded-2xl shadow-2xl z-[9999] transform transition-all duration-500 translate-x-full opacity-0 flex items-start gap-4 min-w-[300px] max-w-[450px] border border-white/20 backdrop-blur-md`;
        
        const iconHtml = `<div class="bg-white/20 p-2 rounded-xl shrink-0"><i class="fa-solid ${config.icon} text-lg text-white"></i></div>`;
        const titleHtml = title ? `<h4 class="font-bold text-sm mb-1 uppercase tracking-wider">${title}</h4>` : '';
        
        toast.innerHTML = `
            ${iconHtml}
            <div class="flex-1">
                ${titleHtml}
                <p class="text-sm font-medium opacity-90 leading-relaxed">${message}</p>
            </div>
            <button onclick="this.parentElement.remove()" class="text-white/50 hover:text-white transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        `;

        document.body.appendChild(toast);

        // Son de notification
        if (config.sound) {
            const audio = new Audio(config.sound);
            audio.volume = 0.4;
            audio.play().catch(e => console.warn("Audio playback blocked", e));
        }

        // Animation Entrée
        setTimeout(() => {
            toast.classList.remove('translate-x-full', 'opacity-0');
            toast.classList.add('translate-x-0', 'opacity-100');
        }, 50);

        // Auto-fermeture
        setTimeout(() => {
            if (toast.parentElement) {
                toast.classList.remove('translate-x-0', 'opacity-100');
                toast.classList.add('translate-x-full', 'opacity-0');
                setTimeout(() => toast.remove(), 500);
            }
        }, timeout);
    }

    /**
     * Gère les actions sur les contrats (Devis) depuis le chat
     */
    static async handleContractAction(reservationId, action) {
        try {
            const resp = await fetch(`${this.getApiBaseUrl()}/reservations/${reservationId}`, {
                headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' }
            });
            const data = await resp.json();
            
            if (!data.success || !data.reservation.contrats || data.reservation.contrats.length === 0) {
                this.showToast("Aucun devis trouvé pour cette discussion.", 4000, 'warning');
                return;
            }

            const contract = data.reservation.contrats[data.reservation.contrats.length - 1];

            if (action === 'view') {
                alert(`--- Détails du Devis ---\n\nMontant: ${contract.montant} FCFA\nDélai: ${contract.delai_jours} jours\n\nTravaux: ${contract.scope_travaux}\n\nCommentaire: ${contract.commentaire || 'Aucun'}`);
            } else if (action === 'accept') {
                if (confirm(`Acceptez-vous ce devis de ${contract.montant} FCFA ?\nCela va générer le contrat officiel.`)) {
                    const acceptResp = await fetch(`${this.getApiBaseUrl()}/contracts/${contract.id}/accept`, {
                        method: 'POST',
                        headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' }
                    });
                    const acceptData = await acceptResp.json();
                    if (acceptData.success) {
                        this.showToast("Devis accepté ! Redirection vers le paiement...", 5000, 'success');
                        this.initiateContractPayment(contract.id);
                    } else {
                        this.showToast(acceptData.message || "Erreur lors de l'acceptation.", 4000, 'error');
                    }
                }
            } else if (action === 'start') {
                if (confirm("Confirmez-vous le démarrage des travaux ? Le client sera notifié.")) {
                    const startResp = await fetch(`${this.getApiBaseUrl()}/contracts/${contract.id}/start`, {
                        method: 'POST',
                        headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' }
                    });
                    const startData = await startResp.json();
                    if (startData.success) {
                        this.showToast("Travaux démarrés !", 5000, 'info', 'Démarrage');
                        await this.fetchMessages();
                    } else {
                        this.showToast(startData.message || "Erreur lors du démarrage.", 4000, 'error');
                    }
                }
            } else if (action === 'finish') {
                if (confirm("Avez-vous réellement terminé les travaux ? Un code de validation sera généré.")) {
                    const finishResp = await fetch(`${this.getApiBaseUrl()}/contracts/${contract.id}/finish`, {
                        method: 'POST',
                        headers: { 'Authorization': `Bearer ${this.getAuthToken()}`, 'Accept': 'application/json' }
                    });
                    const finishData = await finishResp.json();
                    if (finishData.success) {
                        this.showToast("Travaux terminés ! Code de validation envoyé au client.", 6000, 'success', 'Terminé');
                        await this.fetchMessages();
                    } else {
                        this.showToast(finishData.message || "Erreur lors de la validation.", 4000, 'error');
                    }
                }
            } else if (action === 'validate') {
                const code = prompt("Veuillez saisir le code PIN à 4 chiffres fourni par l'artisan pour débloquer les fonds :");
                if (code) {
                    const completeResp = await fetch(`${this.getApiBaseUrl()}/contracts/${contract.id}/complete`, {
                        method: 'POST',
                        headers: { 
                            'Authorization': `Bearer ${this.getAuthToken()}`, 
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ validation_code: code })
                    });
                    const completeData = await completeResp.json();
                    if (completeData.success) {
                        this.showToast("Merci ! Les fonds ont été libérés pour l'artisan.", 5000, 'success', 'Validé');
                        await this.fetchMessages();
                        if (typeof openReviewModal === 'function') openReviewModal();
                    } else {
                        this.showToast(completeData.message || "Code incorrect.", 4000, 'error');
                    }
                }
            }
        } catch (error) {
            console.error("Action contrat error:", error);
            this.showToast("Erreur lors de l'action.", 4000, 'error');
        }
    }

    /**
     * Lance le flux FedaPay pour un contrat
     */
    static async initiateContractPayment(contractId) {
        try {
            this.showToast("Initialisation du paiement sécurisé...", 3000, 'info');
            const resp = await fetch(`${this.getApiBaseUrl()}/payments/init`, {
                method: 'POST',
                headers: { 
                    'Authorization': `Bearer ${this.getAuthToken()}`, 
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ contrat_id: contractId })
            });
            const data = await resp.json();
            if (data.success && data.url) {
                window.location.href = data.url;
            } else {
                this.showToast(data.message || "Erreur initialisation paiement.", 4000, 'error');
            }
        } catch (error) {
            console.error("Payment init error:", error);
            this.showToast("Erreur de connexion au service de paiement.", 4000, 'error');
        }
    }
}

function toggleChatSidebar() {
    ChatManager.showChatSidebarOnMobile();
}
