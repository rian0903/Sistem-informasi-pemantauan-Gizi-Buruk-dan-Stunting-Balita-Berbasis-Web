<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header">
	<h1><?php echo e($page_title); ?></h1>
	<a class="btn btn-secondary" href="<?php echo site_url('balita'); ?>">Kembali ke Daftar</a>
</div>

<section class="card">
	<?php
		$isEdit = ! empty($balita);
		$action = $isEdit ? 'balita/update/'.(int) $balita['id'] : 'balita/store';
	?>
	<?php echo form_open($action); ?>
		<div class="form-grid">
			<div class="field">
				<label for="nama">Nama Lengkap Balita *</label>
				<input id="nama" type="text" name="nama" required maxlength="120" value="<?php echo e($balita['nama'] ?? ''); ?>">
			</div>
			<div class="field">
				<label for="nik">NIK Balita (opsional bila belum tersedia)</label>
				<input id="nik" type="text" name="nik" maxlength="20" value="<?php echo e($balita['nik'] ?? ''); ?>">
			</div>
			<div class="field">
				<label for="nik_orang_tua">NIK Orang Tua / Wali *</label>
				<input id="nik_orang_tua" type="text" name="nik_orang_tua" required minlength="8" maxlength="20" value="<?php echo e($balita['nik_orang_tua'] ?? ''); ?>">
			</div>
			<div class="field">
				<label for="jenis_kelamin">Jenis Kelamin *</label>
				<select id="jenis_kelamin" name="jenis_kelamin" required>
					<option value="">-- Pilih --</option>
					<option value="L" <?php echo ($balita['jenis_kelamin'] ?? '') === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
					<option value="P" <?php echo ($balita['jenis_kelamin'] ?? '') === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
				</select>
			</div>
			<div class="field">
				<label for="tanggal_lahir">Tanggal Lahir *</label>
				<input id="tanggal_lahir" type="date" name="tanggal_lahir" required max="<?php echo date('Y-m-d'); ?>" value="<?php echo e($balita['tanggal_lahir'] ?? ''); ?>">
			</div>
			<div class="field">
				<label for="nama_ibu_wali">Nama Ibu / Wali *</label>
				<input id="nama_ibu_wali" type="text" name="nama_ibu_wali" required maxlength="120" value="<?php echo e($balita['nama_ibu_wali'] ?? ''); ?>">
			</div>
			<div class="field">
				<label for="no_kontak">Nomor Kontak (HP/WA)</label>
				<input id="no_kontak" type="text" name="no_kontak" maxlength="25" value="<?php echo e($balita['no_kontak'] ?? ''); ?>">
			</div>
			<div class="field">
				<label for="posyandu_id">Posyandu Terdaftar *</label>
				<select id="posyandu_id" name="posyandu_id" required>
					<option value="">-- Pilih Posyandu --</option>
					<?php foreach ($posyandu_list as $p): ?>
						<option value="<?php echo (int) $p['id']; ?>" <?php echo (int) ($balita['posyandu_id'] ?? 0) === (int) $p['id'] ? 'selected' : ''; ?>>
							<?php echo e($p['nama'].' — '.$p['kelurahan_nama'].', '.$p['kecamatan_nama']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="is_active">Status Keaktifan</label>
				<?php $aktif = $isEdit ? pg_bool($balita['is_active']) : TRUE; ?>
				<select id="is_active" name="is_active">
					<option value="1" <?php echo $aktif ? 'selected' : ''; ?>>Aktif</option>
					<option value="0" <?php echo ! $aktif ? 'selected' : ''; ?>>Nonaktif (Pindah / Lulus 60 bln)</option>
				</select>
			</div>
		</div>
		<div class="field" style="margin-top:0.85rem;">
			<label for="alamat">Alamat Lengkap *</label>
			<textarea id="alamat" name="alamat" rows="2" required><?php echo e($balita['alamat'] ?? ''); ?></textarea>
		</div>
		<div style="margin-top:1rem;display:flex;gap:0.5rem;">
			<button type="submit" class="btn btn-primary">Simpan Data Balita</button>
			<a href="<?php echo site_url('balita'); ?>" class="btn btn-secondary">Batal</a>
		</div>
	<?php echo form_close(); ?>
</section>
