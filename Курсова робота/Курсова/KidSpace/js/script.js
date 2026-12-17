document.addEventListener("DOMContentLoaded", () => {
    const menuToggle = document.getElementById("menuToggle");
    const navigation = document.getElementById("navigation");
    const cartCount = document.getElementById("cartCount");

    if (menuToggle && navigation) {
        menuToggle.addEventListener("click", () => {
            const open = navigation.classList.toggle("show");
            menuToggle.setAttribute("aria-expanded", String(open));
        });

        navigation.querySelectorAll("a").forEach(link => {
            link.addEventListener("click", () => {
                navigation.classList.remove("show");
                menuToggle.setAttribute("aria-expanded", "false");
            });
        });
    }

    if (cartCount) {
        try {
            const CART_KEY = "kidspaceCart_" + document.body.dataset.userId;
const cart = JSON.parse(localStorage.getItem(CART_KEY)) || [];

            cartCount.textContent = Array.isArray(cart)
                ? cart.reduce((sum, item) => {
                    const quantity = Number(item?.quantity);

                    return sum + (
                        Number.isFinite(quantity) && quantity > 0
                            ? quantity
                            : 0
                    );
                }, 0)
                : 0;

        } catch {
            cartCount.textContent = "0";
        }
    }

    document.querySelectorAll(".home-brand-logo-slot img").forEach(img => {
        const updateImage = () => {
            const loaded = img.naturalWidth > 0;

            img.classList.toggle("is-loaded", loaded);
            img.hidden = !loaded;
        };

        if (img.complete) {
            updateImage();
        } else {
            img.addEventListener("load", updateImage, { once: true });
            img.addEventListener("error", updateImage, { once: true });
        }
    });
});

document.addEventListener("DOMContentLoaded", () => {
    const links = document.querySelectorAll(
        ".home-navigation a"
    );

    const sections = [...links]
        .map(link => {
            const hash = new URL(link.href).hash;

            if (!hash) return null;

            const section = document.getElementById(hash.slice(1));

            return section ? { link, section } : null;
        })
        .filter(Boolean)
        .sort((a, b) => a.section.offsetTop - b.section.offsetTop);

    const homeLink = [...links].find(
        link => link.textContent.trim() === "Головна"
    );

    function setActive(link) {
        links.forEach(item => {
            item.classList.toggle("active", item === link);
        });
    }

    function updateNavigation() {
        const header = document.querySelector(".home-header");
        const position = window.scrollY + (header?.offsetHeight || 80) + 40;

        let activeLink = homeLink;

        sections.forEach(({ link, section }) => {
            if (section.offsetTop <= position) {
                activeLink = link;
            }
        });

        if (
            window.scrollY > 0 &&
            window.scrollY + window.innerHeight >=
            document.documentElement.scrollHeight - 5 &&
            sections.length
        ) {
            activeLink = sections[sections.length - 1].link;
        }

        setActive(activeLink);
    }

    links.forEach(link => {
        link.addEventListener("click", () => setActive(link));
    });

    window.addEventListener("scroll", updateNavigation, {
        passive: true
    });

    window.addEventListener("resize", updateNavigation);

    updateNavigation();
});