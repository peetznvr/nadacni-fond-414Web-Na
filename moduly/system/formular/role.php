<!-- Krok 3: Moje role v životě (Pro lepší kontext a naši databázi) -->
<h2>Krok 3: Moje role v životě (Pro lepší kontext a naši databázi)</h2>

<div class="checkbox">
  <label>
    <input type="checkbox" name="je_postizeny" id="je_postizeny">
    Jsem zdravotně postižený
  </label>
</div>
<div id="postizeny-detail" class="conditional">
  <div class="sub-checkbox"><label><input type="checkbox" name="postizeny_typ[]" value="chodici"> Chodící</label></div>
  <div class="sub-checkbox"><label><input type="checkbox" name="postizeny_typ[]" value="nechodici"> Nechodící</label></div>
  <div class="sub-checkbox"><label><input type="checkbox" name="postizeny_typ[]" value="vozickar"> Vozíčkář</label></div>
  <div class="sub-checkbox"><label><input type="checkbox" name="postizeny_typ[]" value="mentalne"> Mentálně postižený</label></div>
  <div class="sub-checkbox"><label><input type="checkbox" name="postizeny_typ[]" value="dmo"> DMO</label></div>

  <div id="vozickar-detail" class="conditional" style="margin-top:10px;">
    <strong>Pokud Vozíčkář:</strong><br>
    <div class="sub-checkbox"><label><input type="checkbox" name="vozickar_typ[]" value="paraplegik"> Paraplegik</label></div>
    <div class="sub-checkbox"><label><input type="checkbox" name="vozickar_typ[]" value="kvadruplegik"> Kvadruplegik</label></div>
  </div>
</div>

<div class="checkbox">
  <label>
    <input type="checkbox" name="je_pecejici" id="je_pecejici">
    Jsem pečující
  </label>
</div>
<div id="pecejici-detail" class="conditional">
  <div class="sub-checkbox"><label><input type="checkbox" name="pecejici_typ[]" value="pecovatel"> Pečovatel</label></div>
  <div class="sub-checkbox"><label><input type="checkbox" name="pecejici_typ[]" value="osetrovatel"> Ošetřovatel</label></div>
  <div class="sub-checkbox"><label><input type="checkbox" name="pecejici_typ[]" value="oa"> Osobní asistent (OA)</label></div>
</div>

<div class="checkbox">
  <label>
    <input type="checkbox" name="je_rodic" id="je_rodic">
    Jsem rodič (zdravotně postiženého člověka, o kterého se starám)
  </label>
</div>
<div id="rodic-detail" class="conditional">
  <div class="sub-checkbox"><label><input type="checkbox" name="rodic_typ[]" value="matka"> Matka</label></div>
  <div class="sub-checkbox"><label><input type="checkbox" name="rodic_typ[]" value="otec"> Otec</label></div>
  <div class="sub-checkbox"><label><input type="checkbox" name="rodic_typ[]" value="samozivitel"> Samoživitel/ka</label></div>
</div>