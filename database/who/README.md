# Referensi Data WHO Child Growth Standards (0–5 Tahun)

Berkas pada direktori ini adalah tabel parameter LMS (Lambda-Mu-Sigma) resmi dari **WHO Child Growth Standards (2006)** untuk anak usia 0–60 bulan:

- Sumber resmi: World Health Organization — *WHO Child Growth Standards* (`worldhealthorganization/anthro`, direktori `data-raw/growthstandards`).
  - Portal WHO: https://www.who.int/tools/child-growth-standards/standards
  - Repositori resmi paket R WHO `anthro`: https://github.com/worldhealthorganization/anthro/tree/master/data-raw/growthstandards
- Berkas yang digunakan:
  1. `weianthro.txt` → tabel `who_lms_wfa` (Weight-for-Age / BB/U, usia 0–1826 hari, `sex` 1 = laki-laki, 2 = perempuan).
  2. `lenanthro.txt` → tabel `who_lms_lhfa` (Length/Height-for-Age / PB/U & TB/U, usia 0–1826 hari, `loh` = `L` untuk < 731 hari dan `H` untuk >= 731 hari).
  3. `wflanthro.txt` → tabel `who_lms_wfl_wfh` dengan `measure_type = 'L'` (Weight-for-Length / BB/PB, panjang badan 45.0–110.0 cm).
  4. `wfhanthro.txt` → tabel `who_lms_wfl_wfh` dengan `measure_type = 'H'` (Weight-for-Height / BB/TB, tinggi badan 65.0–120.0 cm).
- Versi standar yang dicatat di database: `WHO-CGS-2006`.
