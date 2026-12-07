<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header">
	<h1>Input Pengukuran Antropometri Balita</h1>
	<a class="btn btn-secondary" href="<?php echo site_url('pengukuran'); ?>">Kembali</a>
</div>

<section class="card">
	<p class="muted" style="margin-top:0;">
		Sistem akan menghitung umur tepat (hari &amp; bulan), konversi panjang/tinggi badan WHO (0,7 cm bila posisi ukur berbeda dengan kelompok usia &lt;24 vs &ge;24 bulan), serta skor Z (WAZ, HAZ, WHZ) berdasarkan tabel resmi <strong>WHO-CGS-2006</strong>.
	</p>

	<?php echo form_open('pengukuran/store'); ?>
		<div class="form-grid">
			<div class="field">
				<label for="balita_id">Pilih Balita *</label>
				<select id="balita_id" name="balita_id" required>
					<option value="">-- Pilih Balita --</option>
					<?php foreach ($balita_list as $b): ?>
						<option value="<?php echo (int) $b['id']; ?>" <?php echo (int) $selected_balita_id === (int) $b['id'] ? 'selected' : ''; ?>>
							<?php echo e($b['nama'].' ('.($b['jenis_kelamin'] === 'L' ? 'L' : 'P').', lahir '.format_tanggal_id($b['tanggal_lahir']).') — '.$b['posyandu_nama']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="tanggal_pengukuran">Tanggal Pengukuran *</label>
				<input id="tanggal_pengukuran" type="date" name="tanggal_pengukuran" required max="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>">
			</div>
			<div class="field">
				<label for="berat_kg">Berat Badan (kg) *</label>
				<input id="berat_kg" type="number" name="berat_kg" step="0.01" min="0.5" max="50" required placeholder="Contoh: 9.45">
			</div>
			<div class="field">
				<label for="tinggi_cm">Panjang / Tinggi Badan (cm) *</label>
				<input id="tinggi_cm" type="number" name="tinggi_cm" step="0.1" min="30" max="150" required placeholder="Contoh: 76.5">
			</div>
			<div class="field">
				<label for="posisi_ukur">Posisi Pengukuran *</label>
				<select id="posisi_ukur" name="posisi_ukur" required>
					<option value="telentang">Telentang (Panjang Badan — standar &lt; 24 bln)</option>
					<option value="berdiri">Berdiri (Tinggi Badan — standar &ge; 24 bln)</option>
				</select>
			</div>
			<div class="field">
				<label for="lila_cm">Lingkar Lengan Atas / LILA (cm, opsional)</label>
				<input id="lila_cm" type="number" name="lila_cm" step="0.1" min="5" max="35" placeholder="Contoh: 13.5">
			</div>
			<div class="field">
				<label for="edema_bilateral">Edema Bilateral (Bengkak kedua punggung kaki) *</label>
				<select id="edema_bilateral" name="edema_bilateral" required>
					<option value="0">Tidak</option>
					<option value="1">Ya (Terdeteksi Edema Bilateral)</option>
				</select>
			</div>
		</div>
		<div class="field" style="margin-top:0.85rem;">
			<label for="catatan">Catatan Pemeriksaan</label>
			<textarea id="catatan" name="catatan" rows="2" placeholder="Keluhan, kondisi anak saat ditimbang, nafsu makan, riwayat sakit..."></textarea>
		</div>
		<div style="margin-top:1rem;display:flex;gap:0.5rem;">
			<button type="submit" class="btn btn-primary">Simpan &amp; Hitung Status Gizi WHO</button>
			<a href="<?php echo site_url('pengukuran'); ?>" class="btn btn-secondary">Batal</a>
		</div>
	<?php echo form_close(); ?>
</section>
