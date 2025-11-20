<header>
    <a href="#top">
        <img class="logo" src="/logo_.png" alt="Logo Nadačního fondu 414">
    </a>
    
    <nav>
        <ul id="nav-menu">
            <li><a href="/moduly/system/index/uvod.php">Úvod</a></li>
            <li><a href="/moduly/system/index/onas.php">O nás</a></li>
            <li><a href="/moduly/system/index/verime.php">Věříme</a></li>
            <li><a href="/moduly/system/index/pribeh.php">Příběh</a></li>
            <li><a href="/moduly/system/index/kontakt.php">Kontakt</a></li>
            <li><a href="/moduly/system/index/kariera.php">Kariéra</a></li>
            <li><a href="/moduly/system/prihlaseni/">Přihlášení</a></li>
        </ul>
        <button class="burger" id="burger" type="button" aria-controls="nav-menu" aria-expanded="false" aria-label="Otevřít navigační menu">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </nav>
</header>

<style>
    #nav-menu a:focus {
        background-color: #ccc;
        outline: none;
    }

    .burger:focus {
        outline: none;
    }
</style>

<script>
    // === Kontrola, že se skript načetl ===
    console.log("JavaScript: Header načten a spuštěn.");

    document.addEventListener('DOMContentLoaded', function() {
        console.log("DOM: Načteno, spouštím menu...");

        const burger = document.getElementById('burger');
        const navMenu = document.getElementById('nav-menu');
        const menuItems = navMenu.querySelectorAll('a');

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

        // === Otevření/zavření menu ===
        function toggleMenu() {
            const isExpanded = burger.getAttribute('aria-expanded') === 'true';
            navMenu.classList.toggle('active');
            burger.classList.toggle('active');
            burger.setAttribute('aria-expanded', !isExpanded);

            if (!isExpanded) {
                menuItems[0]?.focus();
            }
        }

        burger.addEventListener('click', toggleMenu);

        burger.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleMenu();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (!navMenu.classList.contains('active')) return;

            const links = Array.from(menuItems);
            const focusedIndex = links.indexOf(document.activeElement);

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const nextIndex = (focusedIndex + 1) % links.length;
                links[nextIndex].focus();
                beep();
            }

            if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevIndex = focusedIndex <= 0 ? links.length - 1 : focusedIndex - 1;
                links[prevIndex].focus();
                beep();
            }

            if (e.key === 'Escape') {
                navMenu.classList.remove('active');
                burger.classList.remove('active');
                burger.setAttribute('aria-expanded', 'false');
                burger.focus();
            }
        });

        menuItems.forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
                burger.classList.remove('active');
                burger.setAttribute('aria-expanded', 'false');
            });
        });

        document.addEventListener('click', function(event) {
            if (!burger.contains(event.target) && !navMenu.contains(event.target)) {
                navMenu.classList.remove('active');
                burger.classList.remove('active');
                burger.setAttribute('aria-expanded', 'false');
            }
        });
    });
</script>