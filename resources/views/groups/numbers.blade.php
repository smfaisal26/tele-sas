<div><label class="lbl" for="g-numbers">Paste mobile numbers</label><textarea class="inp" id="g-numbers" rows="6" name="numbers" placeholder="One per line:&#10;01711000000&#10;01811000000, Rahim&#10;01911000000, Karim, Mirpur">{{ old('numbers') }}</textarea>
  <p class="text-xs text-slate-500">Each line: number, name (optional), address (optional)</p></div>
<div><label class="lbl" for="g-file">…or upload a file (Excel .xlsx / CSV / TXT)</label><input class="inp" id="g-file" type="file" name="file" accept=".xlsx,.csv,.txt">
  <p class="text-xs text-slate-500">Columns: Phone, Name, Address. Repeated, blacklisted and invalid numbers are skipped.</p></div>
