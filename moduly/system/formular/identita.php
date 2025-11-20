<!-- Krok 1: Základní vstup a Identita -->
<h2>Krok 1: Základní vstup a Identita</h2>
<p><strong>E-mail:</strong> <code>peetznvr@seznam.cz</code> (Vypíše se po registraci, neměnný)</p>

<label for="jmeno">Jméno a příjmení *</label>
<input type="text" id="jmeno" name="jmeno" value="Petr Karel" required>

<div class="checkbox"><label><input type="checkbox" name="zobraz_jmeno"> Chci zobrazovat jen Jméno</label></div>
<div class="checkbox"><label><input type="checkbox" name="zobraz_jmeno_prijmeni" checked> Chci zobrazovat Jméno a Příjmení</label></div>
<div class="checkbox"><label><input type="checkbox" name="nezobraz_jmeno"> Nechci zobrazovat Jméno</label></div>
<div class="checkbox"><label><input type="checkbox" name="nezobraz_prijmeni"> Nechci zobrazovat Příjmení</label></div>

<div class="checkbox">
  <label>
    <input type="checkbox" name="nick_check" id="nick_check">
    Nick/přezdívka (Použije se v chatu)
  </label>
</div>
<div id="nick-pole" class="conditional">
  <input type="text" name="nick" placeholder="Zadejte přezdívku">
</div>

<label>Pohlaví</label>
<div class="radio"><label><input type="radio" name="pohlavi" value="muz" checked> Muž</label></div>
<div class="radio"><label><input type="radio" name="pohlavi" value="zena"> Žena</label></div>

<div class="checkbox">
  <label>
    <input type="checkbox" name="datum_narozeni_check" id="datum_narozeni_check">
    Datum narození
  </label>
</div>
<div id="datum-pole" class="conditional">
  <input type="date" name="datum_narozeni" value="1973-12-02">
  <div class="checkbox" style="margin-top: 10px;">
    <label><input type="checkbox" name="informovat_narozeniny"> Informovat ostatní, že se blíží mé narozeniny.</label>
  </div>
  <p style="font-size:0.9em; margin-top:8px;"><em>Pokud zadáte datum, systém automaticky zobrazí Váš věk v profilu.</em></p>
</div>