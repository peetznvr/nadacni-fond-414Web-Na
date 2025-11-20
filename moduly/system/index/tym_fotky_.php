<!DOCTYPE html>
<html lang="cs">
<head>
  <meta charset="UTF-8">
  <title>414 Endowment Fund – Náš tým</title>
  <style>
    body {
      background-color: #ffffff; /* bílé pozadí */
      color: #333333;
      font-family: Arial, sans-serif;
      margin: 0;
      padding: 0;
    }

    .team-section {
      max-width: 1200px;
      margin: 0 auto;
      padding: 2rem;
    }

    .team-section h2 {
      text-align: center;
      margin-bottom: 2rem;
      font-size: 1.8rem;
      color: #444444;
    }

    .team-grid {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 2rem;
    }

    .team-member {
      text-align: center;
      flex: 1 1 220px; /* každý člen zabírá minimálně 220px, ale se přizpůsobí */
      max-width: 250px;
    }

    .team-member img {
      width: 180px;
      height: 180px;
      object-fit: cover;
      border-radius: 8px; /* <-- Mírné zaoblení */
      display: block;
      margin: 0 auto 1rem;
    }

    .member-info h3 {
      margin: 0.5rem 0 0.2rem;
      font-size: 1.2rem;
    }

    .member-info .position,
    .member-info .contact {
      margin: 0;
      font-size: 0.95rem;
      color: #666666;
    }

    .member-info .contact a {
      color: #555555;
      text-decoration: none;
    }

    .member-info .contact a:hover {
      color: #000000;
      text-decoration: underline;
    }
  </style>
</head>
<body>

  <section class="team-section">
    <h2>NÁŠ TÝM</h2>
    <div class="team-grid">
      <!-- ŘÁDEK 1: 4 členové -->
      <div class="team-member">
        <img 
          src="/fotky/petr_zeman.jpg" 
          alt="Petr Zeman, zakladatel a předseda správní rady 414 Endowment Fund" 
        />
        <div class="member-info">
          <h3>Petr Zeman</h3>
          <p class="position">Zakladatel · Předseda správní rady</p>
          <p class="contact"><a href="mailto:petrzeman@nf414.cz">petrzeman@nf414.cz</a></p>
        </div>
      </div>

      <div class="team-member">
        <img 
          src="/fotky/miloslava_martinova.jpg" 
          alt="Mgr. Miloslava Martinová, člen správní rady" 
        />
        <div class="member-info">
          <h3>Mgr. Miloslava Martinová</h3>
          <p class="position">Člen správní rady</p>
          <p class="contact"><a href="mailto:miloslavamartinova@nf414.cz">miloslavamartinova@nf414.cz</a></p>
        </div>
      </div>

      <div class="team-member">
        <img 
          src="/fotky/ivo_hladik.jpg" 
          alt="Ivo Hladík, člen správní rady" 
        />
        <div class="member-info">
          <h3>Ivo Hladík</h3>
          <p class="position">Člen správní rady</p>
          <p class="contact"><a href="mailto:ivohladik@nf414.cz">ivohladik@nf414.cz</a></p>
        </div>
      </div>

      <div class="team-member">
        <img 
          src="/fotky/lucie_zikesova.jpg" 
          alt="Lucie Zikešová, revizor" 
        />
        <div class="member-info">
          <h3>Lucie Zikešová</h3>
          <p class="position">Revizor</p>
          <p class="contact"><a href="mailto:luciezikesova@nf414.cz">luciezikesova@nf414.cz</a></p>
        </div>
      </div>

      <!-- ŘÁDEK 2: 2 členové -->
      <div class="team-member">
        <img 
          src="/fotky/petr_kolar.jpg" 
          alt="Petr Kolář, DiS, projektový ředitel" 
        />
        <div class="member-info">
          <h3>Petr Kolář, DiS</h3>
          <p class="position">Projektový ředitel / Vedení a kontrola</p>
          <p class="contact"><a href="mailto:petrkolar@nf414.cz">petrkolar@nf414.cz</a></p>
        </div>
      </div>

      <div class="team-member">
        <img 
          src="/fotky/nikita_nemtsov.jpg" 
          alt="Nikita Nemtsov" 
        />
        <div class="member-info">
          <h3>Nikita Nemtsov</h3>
          <p class="position">[Pozice dle vašeho uvážení]</p>
        </div>
      </div>
    </div>
  </section>

</body>
</html>