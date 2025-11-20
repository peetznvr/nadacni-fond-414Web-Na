<script>
document.addEventListener('DOMContentLoaded', function() {
    const burger = document.getElementById('burger');
    const navMenu = document.getElementById('nav-menu');
    const navLinks = navMenu.querySelectorAll('a'); 
    const linkCount = navLinks.length;

    // Pokud nejsou prvky nalezeny, ukončíme skript
    if (!burger || !navMenu) {
        console.error("Chyba: Nenalezen 'burger' nebo 'nav-menu'.");
        return;
    }

    // === Funkce pro pípnutí (Beep 2) ===
    function beep() {
        try {
            const context = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = context.createOscillator();
            const gainNode = context.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(context.destination);

            oscillator.type = 'sine';
            oscillator.frequency.value = 600;
            gainNode.gain.value = 0.1;

            oscillator.start();
            setTimeout(() => {
                oscillator.stop();
            }, 150);
        } catch (e) {
            console.warn("Zvuková funkce není podporována v tomto prohlížeči.");
        }
    }

    // Funkce pro zavření menu
    function closeMenu() {
        navMenu.classList.remove('active');
        burger.classList.remove('active');
        burger.setAttribute('aria-expanded', 'false');
    }

    // Funkce pro otevření menu (NYNÍ OBSAHUJE LOGIKU PRO FOKUS)
    function openMenu() {
        navMenu.classList.add('active');
        burger.classList.add('active');
        burger.setAttribute('aria-expanded', 'true');
        
        // KLÍČOVÁ LOGIKA PRO TABULÁTOR: Přesun fokusu na první odkaz v menu
        if (linkCount > 0) {
            setTimeout(() => {
                navLinks[0].focus(); 
            }, 350);
        }
    }

    // --- Event Listeners ---

    // 1. Kliknutí na hamburger ikonu
    burger.addEventListener('click', () => {
        if (navMenu.classList.contains('active')) {
            closeMenu();
        } else {
                openMenu();
        }
    });

    // 2. Kliknutí na odkaz v menu (zavře menu)
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            closeMenu();
        });
    });

    // 3. Kliknutí mimo menu (zavře menu)
    document.addEventListener('click', (event) => {
        const header = document.querySelector('header');
        if (navMenu.classList.contains('active') && !header.contains(event.target)) {
            closeMenu();
        }
    });

    // 4. Stisknutí klávesy ESC (zavře menu)
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && navMenu.classList.contains('active')) {
            closeMenu();
            burger.focus(); // Přesune fokus zpět na burger
        }
    });
    
    // 5. Otevření/zavření menu klávesou Enter nebo Mezerník (při fokusu na burgeru)
    burger.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault(); 
            
            if (navMenu.classList.contains('active')) {
                closeMenu();
            } else {
                openMenu();
            }
        }
    });
    
    // 6. Navigace kurzorovými klávesami (šipky) v otevřeném menu
    navMenu.addEventListener('keydown', (event) => {
        const focusedElement = document.activeElement;
        let currentFocusIndex = Array.from(navLinks).indexOf(focusedElement);
        
        // Šipka DOLŮ
        if (event.key === 'ArrowDown' || event.keyCode === 40) {
            event.preventDefault(); // Zabrání scrollování stránky
            let nextIndex = currentFocusIndex + 1;
            if (nextIndex >= linkCount) {
                nextIndex = 0; // Přejít na začátek (cyklická navigace)
            }
            navLinks[nextIndex].focus();
            beep();
        }
        
        // Šipka NAHORU
        else if (event.key === 'ArrowUp' || event.keyCode === 38) {
            event.preventDefault(); // Zabrání scrollování stránky
            let prevIndex = currentFocusIndex - 1;
            if (prevIndex < 0) {
                prevIndex = linkCount - 1; // Přejít na konec (cyklická navigace)
            }
            navLinks[prevIndex].focus();
            beep();
        }
    });
    
    // Dynamický rok v patičce
    document.getElementById('year')?.textContent && (document.getElementById('year').textContent = new Date().getFullYear());
});
</script>