// Service Worker pour ArtisanConnect
// Gère les notifications Push en arrière-plan

self.addEventListener('install', (event) => {
    self.skipWaiting(); // Force le SW à devenir actif immédiatement
});

self.addEventListener('activate', (event) => {
    event.waitUntil(clients.claim()); // Prend le contrôle des pages immédiatement
});

self.addEventListener('push', function(event) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }

    let data = {};
    if (event.data) {
        try {
            data = event.data.json();
        } catch (e) {
            data = { title: 'ArtisanConnect', body: event.data.text() };
        }
    }

    const title = data.title || 'Nouvelle notification';
    const options = {
        body: data.body || 'Vous avez reçu une nouvelle mise à jour sur ArtisanConnect.',
        icon: '/favicon.ico', // Utiliser le favicon ou une icône générique
        badge: '/favicon.ico',
        data: data.url || '/',
        tag: 'artisan-connect-notif', // Regroupe les notifications
        renotify: true,
        vibrate: [200, 100, 200],
        actions: [
            { action: 'open', title: 'Voir maintenant' }
        ]
    };

    // Mise à jour du badge de l'application (si supporté)
    if ('setAppBadge' in navigator) {
        navigator.setAppBadge();
    }

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    
    if ('clearAppBadge' in navigator) {
        navigator.clearAppBadge();
    }

    if (event.action === 'close') return;

    let urlToOpen = event.notification.data || '/';
    
    // S'assurer que l'URL est absolue
    if (urlToOpen.startsWith('/')) {
        urlToOpen = self.location.origin + urlToOpen;
    }

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(clientList) {
            // Chercher si un onglet est déjà ouvert sur cette URL ou sur le domaine
            for (let i = 0; i < clientList.length; i++) {
                let client = clientList[i];
                if (client.url === urlToOpen && 'focus' in client) {
                    return client.focus();
                }
            }
            // Sinon, chercher n'importe quel onglet de l'app et le rediriger
            if (clientList.length > 0) {
                let client = clientList[0];
                if ('navigate' in client) {
                    client.navigate(urlToOpen);
                    return client.focus();
                }
            }
            // Sinon, ouvrir une nouvelle fenêtre
            if (clients.openWindow) {
                return clients.openWindow(urlToOpen);
            }
        })
    );
});
