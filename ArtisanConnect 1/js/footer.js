(() => {
    function buildFooterHtml(extraClass = "", transparent = false) {
        const bgClass = transparent ? "bg-transparent border-none" : "bg-white border-t border-gray-200";
        const textClass = transparent ? "text-white/30" : "text-gray-500";
        return `
    <footer class="${bgClass} py-6 ${extraClass} w-full">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="text-sm ${textClass}">&copy; 2026 ArtisanConnect. Tous droits réservés.</p>
        </div>
    </footer>`;
    }

    function injectFooter() {
        if (document.querySelector("footer")) return;
        const page = (window.location.href || "").toLowerCase();
        const isArtisanDashboard = page.includes("dashboard-artisan.html");
        const isClientDashboard = page.includes("dashboard-client.html");
        const isAdminDashboard = page.includes("admin-kyc.html");

        if (isArtisanDashboard || isClientDashboard || isAdminDashboard) {
            const main = document.querySelector("main");
            if (!main) return;

            // On s'assure juste que le main peut accueillir un footer en bas sans casser le reste
            if (!main.classList.contains("flex")) {
                main.classList.add("flex", "flex-col");
            }

            const extraClass = "mt-auto border-t border-gray-100 py-4";
            main.insertAdjacentHTML("beforeend", buildFooterHtml(extraClass, false));
            const footer = main.querySelector("footer");
            
            const messagesSection = document.getElementById("section-messages");
            if (footer && messagesSection) {
                const syncFooterVisibility = () => {
                    if (!messagesSection.classList.contains("hidden")) {
                        footer.style.display = "none";
                    } else {
                        footer.style.display = "block";
                    }
                };
                syncFooterVisibility();
                setInterval(syncFooterVisibility, 500);
                new MutationObserver(syncFooterVisibility).observe(messagesSection, {
                    attributes: true,
                    attributeFilter: ["class"]
                });
            }
            return;
        }

        // Pour les autres pages
        const isDarkAuth = page.includes("auth.html") || page.includes("reset-password.html");
        if (document.body.classList.contains("flex") && !document.body.classList.contains("flex-col")) {
            document.body.classList.add("flex-col");
        }
        document.body.insertAdjacentHTML("beforeend", buildFooterHtml("mt-auto", isDarkAuth));
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", injectFooter);
    } else {
        injectFooter();
    }
})();
