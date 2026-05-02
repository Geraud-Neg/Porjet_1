// js/favorites-manager.js
// Gestion des artisans favoris pour ArtisanConnect

const FavoritesManager = {
    storageKey: 'artisan_favorites',

    // Récupérer la liste des favoris
    getFavorites() {
        const favs = localStorage.getItem(this.storageKey);
        return favs ? JSON.parse(favs) : [];
    },

    // Ajouter ou retirer un favori
    toggleFavorite(artisan) {
        let favs = this.getFavorites();
        const index = favs.findIndex(f => f.id === artisan.id);

        if (index > -1) {
            // Déjà présent, on le retire
            favs.splice(index, 1);
            console.log(`Artisan ${artisan.name} retiré des favoris`);
        } else {
            // Absent, on l'ajoute
            favs.push({
                id: artisan.id,
                name: artisan.name,
                job: artisan.job,
                location: artisan.location,
                rating: artisan.rating || '4.8',
                image: artisan.image,
                price: artisan.price || 'À partir de 15.000 FCFA'
            });
            console.log(`Artisan ${artisan.name} ajouté aux favoris`);
        }

        localStorage.setItem(this.storageKey, JSON.stringify(favs));
        return index === -1; // Retourne true si ajouté, false si retiré
    },

    // Vérifier si un artisan est en favori
    isFavorite(artisanId) {
        const favs = this.getFavorites();
        return favs.some(f => f.id === artisanId);
    }
};

window.FavoritesManager = FavoritesManager;
