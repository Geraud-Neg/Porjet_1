// js/booking-manager.js

class BookingManager {
    constructor() {
        this.storageKey = 'artisan_bookings';
        this.initStorage();
    }

    initStorage() {
        // Force la réinitialisation pour la démo
        const currentVersion = 'v4';
        if (localStorage.getItem('booking_version') !== currentVersion) {
            localStorage.removeItem(this.storageKey);
            localStorage.setItem('booking_version', currentVersion);
        }

        if (!localStorage.getItem(this.storageKey)) {
            // On commence avec une liste vide pour ne pas polluer avec des faux "Marc Dubois"
            localStorage.setItem(this.storageKey, JSON.stringify([]));
        }
    }

    getAllBookings() {
        return JSON.parse(localStorage.getItem(this.storageKey));
    }

    getArtisanBookings(artisanId) {
        let bookings = this.getAllBookings();
        if(artisanId) {
             bookings = bookings.filter(b => String(b.artisanId) === String(artisanId));
        }
        return bookings.sort((a,b) => new Date(b.createdAt) - new Date(a.createdAt));
    }

    getClientBookings(clientName = 'Mon Compte') {
        // Dans une vraie app, on filtrerait par clientId
        // Pour la maquette, on prend tout ce qui n'est pas Julien/Sara/Franck
        // ou on filtre par un clientId fictif.
        let bookings = this.getAllBookings();
        return bookings.filter(b => b.clientName === clientName || b.clientId === 'client_123').sort((a,b) => new Date(b.createdAt) - new Date(a.createdAt));
    }

    createBooking(bookingData) {
        const bookings = this.getAllBookings();
        const id = 'RES-' + Math.floor(Math.random() * 10000).toString().padStart(4, '0');
        const newBooking = {
            ...bookingData,
            id: id,
            status: bookingData.status || 'pending',
            clientId: 'client_123', // Utilisateur courant factice
            clientName: bookingData.clientName || 'Me (Client)',
            createdAt: new Date().toISOString()
        };
        bookings.push(newBooking);
        localStorage.setItem(this.storageKey, JSON.stringify(bookings));
        return id;
    }

    updateBookingStatus(id, newStatus) {
        const bookings = this.getAllBookings();
        const index = bookings.findIndex(b => b.id === id);
        if (index !== -1) {
            bookings[index].status = newStatus;
            localStorage.setItem(this.storageKey, JSON.stringify(bookings));
            return true;
        }
        return false;
    }
}

window.bookingManager = new BookingManager();
