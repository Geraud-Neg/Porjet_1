/**
 * js/push-manager.js
 * Gestionnaire des Notifications Web Push pour ArtisanConnect
 */

const PushManager = {
    publicVapidKey: AuthManager.vapidPublicKey,
    isSupported: 'serviceWorker' in navigator && 'PushManager' in window,

    async init() {
        if (!this.isSupported) {
            console.warn("Les notifications Push ne sont pas supportées par ce navigateur.");
            this.showBannerMessage(
                "Les notifications push ne sont pas supportees par ce navigateur.",
                "Compris",
                () => this.hideBanner()
            );
            return;
        }

        // Enregistrer le Service Worker
        try {
            const registration = await navigator.serviceWorker.register('sw.js');
            console.log('Service Worker enregistré:', registration.scope);

            if (Notification.permission === 'default') {
                this.showActivationBanner();
            } else if (Notification.permission === 'denied') {
                this.showDeniedBanner();
            } else if (Notification.permission === 'granted' && AuthManager.isAuthenticated()) {
                await this.subscribeUser();
            }
        } catch (error) {
            console.error('Échec de l\'enregistrement du Service Worker:', error);
            this.showBannerMessage(
                "Impossible d'activer les notifications : le service worker n'a pas pu etre enregistre.",
                "Reessayer",
                () => this.init()
            );
        }
    },

    async requestPermission() {
        if (!this.isSupported) return false;

        try {
            const permission = await Notification.requestPermission();
            if (permission === 'granted') {
                const subscription = await this.subscribeUser();
                if (subscription) {
                    this.hideBanner();
                    return subscription;
                }

                this.showBannerMessage(
                    "La permission est accordee, mais l'abonnement n'a pas pu etre enregistre. Verifiez votre connexion puis reessayez.",
                    "Reessayer",
                    () => this.requestPermission()
                );
                return false;
            }

            if (permission === 'denied') {
                this.showDeniedBanner();
            } else {
                this.showActivationBanner();
            }
        } catch (error) {
            console.error('Erreur permission notifications:', error);
            this.showBannerMessage(
                "Impossible de demander la permission de notification pour le moment.",
                "Reessayer",
                () => this.requestPermission()
            );
        }

        return false;
    },

    async subscribeUser() {
        try {
            const registration = await navigator.serviceWorker.ready;
            
            // Vérifier si un abonnement existe déjà
            let subscription = await registration.pushManager.getSubscription();
            
            if (subscription) {
                console.log('Ancien abonnement trouvé, renouvellement...');
                await subscription.unsubscribe();
            }

            // Créer un nouvel abonnement
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: this.urlBase64ToUint8Array(this.publicVapidKey)
            });

            console.log('Utilisateur abonné:', subscription);
            
            const saved = await this.sendSubscriptionToBackend(subscription);
            if (!saved) {
                await subscription.unsubscribe();
                return null;
            }
            
            return subscription;
        } catch (error) {
            console.error('Erreur lors de l\'abonnement Push:', error);
            return null;
        }
    },

    async sendSubscriptionToBackend(subscription) {
        const user = AuthManager.getCurrentUser();
        if (!user || !user.token) return false;

        try {
            const response = await fetch(`${AuthManager.apiUrl}/push-subscribe`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${user.token}`
                },
                body: JSON.stringify(subscription)
            });

            const data = await response.json();
            console.log('Abonnement enregistré sur le serveur:', data);
            return response.ok && data.success;
        } catch (error) {
            console.error('Erreur lors de l\'envoi de l\'abonnement au serveur:', error);
            return false;
        }
    },

    showActivationBanner() {
        this.showBannerMessage(
            "Restez informe en temps reel ! Activez les notifications push sur cet appareil.",
            "Activer les notifications",
            () => this.requestPermission()
        );
    },

    showDeniedBanner() {
        this.showBannerMessage(
            "Les notifications sont bloquees pour ce site. Activez-les dans les parametres du navigateur, puis revenez ici pour reessayer.",
            "Compris",
            () => this.hideBanner()
        );
    },

    showBannerMessage(message, buttonText, onClick) {
        const banner = document.getElementById('push-activation-banner');
        if (!banner) return;

        const text = banner.querySelector('p');
        const button = banner.querySelector('button');

        if (text) text.textContent = message;
        if (button) {
            button.textContent = buttonText;
            button.onclick = async (event) => {
                event.preventDefault();
                if (typeof onClick === 'function') await onClick();
            };
        }

        banner.classList.remove('hidden');
    },

    hideBanner() {
        const banner = document.getElementById('push-activation-banner');
        if (banner) banner.classList.add('hidden');
    },

    urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding)
            .replace(/\-/g, '+')
            .replace(/_/g, '/');

        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);

        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }
};

// Initialisation au chargement
document.addEventListener('DOMContentLoaded', () => {
    PushManager.init();
});

window.PushManager = PushManager;
