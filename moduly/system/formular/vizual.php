<!-- Krok 2: Vizuál a Lokalita -->
<h2>Krok 2: Vizuál a Lokalita</h2>
<label for="fotka">Fotografie / Profilový obrázek (.jpg, .png) *</label>
<input type="file" id="fotka" name="fotka" accept=".jpg,.jpeg,.png" required>

<div class="checkbox"><label><input type="checkbox" name="zobraz_fotku"> Chci zobrazovat svou Fotku v komunitě</label></div>
<div class="checkbox"><label><input type="checkbox" name="nezobraz_fotku"> Nechci zobrazovat svou Fotku v komunitě (Zobrazí se zástupný symbol)</label></div>

<div class="checkbox">
  <label>
    <input type="checkbox" name="mesto_check" id="mesto_check">
    Město / Oblast působení (nepovinné)
  </label>
</div>
<div id="mesto-pole" class="conditional">
  <input type="text" name="mesto" value="Vrchlabí">
</div>