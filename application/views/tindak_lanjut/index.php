<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header">
	<h1>Tindak Lanjut &amp; Intervensi Kasus Gizi</h1>
</div>

<?php if ( ! empty($can_verify_and_followup)): ?>
<section class="card">
	<h2>Catat Tindak Lanjut Baru</h2>
	<?php if (empty($pending_measurements)): ?>
		<p class="muted">Saat ini tidak ada pengukuran berisiko (Kritis / Perlu tindak lanjut) yang menunggu tindak lanjut baru.</p>
	<?php else: ?>
		<?php echo form_open('tindak_lanjut/store'); ?>
			<div class="form-grid">
				<div class="field">
					<label for="pengukuran_id">Pilih Pengukuran Berisiko *</label>
					<select id="pengukuran_id" name="pengukuran_id" required>
						<option value="">-- Pilih Pengukuran --</option>
						<?php foreach ($pending_measurements as $pm): ?>
							<option value="<?php echo (int) $pm['id']; ?>" <?php echo (int) $selected_pengukuran_id === (int) $pm['id'] ? 'selected' : ''; ?>>
								<?php echo e($pm['balita_nama'].' ('.$pm['posyandu_nama'].') — '.format_tanggal_id($pm['tanggal_pengukuran']).' ['.$pm['status_prioritas'].']'); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="field">
					<label for="jenis_tindakan">Jenis Tindakan *</label>
					<select id="jenis_tindakan" name="jenis_tindakan" required>
						<option value="Konseling">Konseling</option>
						<option value="PMT">PMT (Pemberian Makanan Tambahan)</option>
						<option value="Kunjungan Rumah">Kunjungan Rumah</option>
						<option value="Rujukan Puskesmas">Rujukan Puskesmas</option>
						<option value="Rujukan Rumah Sakit">Rujukan Rumah Sakit</option>
					</select>
				</div>
				<div class="field">
					<label for="tanggal_tindakan">Tanggal Tindakan *</label>
					<input id="tanggal_tindakan" type="date" name="tanggal_tindakan" required value="<?php echo date('Y-m-d'); ?>">
				</div>
				<div class="field">
					<label for="tanggal_kontrol">Tanggal Kontrol</label>
					<input id="tanggal_kontrol" type="date" name="tanggal_kontrol">
				</div>
				<div class="field">
					<label for="status_selesai">Status</label>
					<select id="status_selesai" name="status_selesai">
						<option value="0">Belum Selesai (Pemantauan)</option>
						<option value="1">Selesai</option>
					</select>
				</div>
			</div>
			<div class="field" style="margin-top:0.75rem;">
				<label for="catatan">Catatan Tindak Lanjut *</label>
				<textarea id="catatan" name="catatan" rows="2" required placeholder="Detail intervensi, edukasi gizi, atau rencana rujukan..."></textarea>
			</div>
			<button type="submit" class="btn btn-primary" style="margin-top:0.75rem;">Simpan Tindak Lanjut</button>
		<?php echo form_close(); ?>
	<?php endif; ?>
</section>
<?php endif; ?>

<section class="card">
	<h2>Daftar Riwayat Tindak Lanjut</h2>
	<form method="get" action="<?php echo site_url('tindak_lanjut'); ?>" style="margin-bottom:0.9rem;">
		<div class="form-grid">
			<div class="field">
				<label for="f-pos">Posyandu</label>
				<select id="f-pos" name="posyandu_id">
					<option value="">Semua Posyandu</option>
					<?php foreach ($posyandu_list as $p): ?>
						<option value="<?php echo (int) $p['id']; ?>" <?php echo (int) $filters['posyandu_id'] === (int) $p['id'] ? 'selected' : ''; ?>>
							<?php echo e($p['nama']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="f-status">Status Penyelesaian</label>
				<select id="f-status" name="status_selesai">
					<option value="">Semua</option>
					<option value="0" <?php echo $filters['status_selesai'] === '0' ? 'selected' : ''; ?>>Belum Selesai</option>
					<option value="1" <?php echo $filters['status_selesai'] === '1' ? 'selected' : ''; ?>>Selesai</option>
				</select>
			</div>
		</div>
		<button type="submit" class="btn btn-secondary btn-sm" style="margin-top:0.6rem;">Filter</button>
	</form>

	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<th>Balita &amp; Posyandu</th>
					<th>Pengukuran</th>
					<th>Tindakan &amp; Catatan</th>
					<th>Tanggal Kontrol</th>
					<th>Status &amp; Petugas</th>
					<th>Aksi</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($tindak_lanjut_list)): ?>
					<tr><td colspan="6" class="muted">Belum ada data tindak lanjut.</td></tr>
				<?php else: ?>
					<?php foreach ($tindak_lanjut_list as $tl): ?>
						<tr>
							<td>
								<strong><a href="<?php echo site_url('balita/show/'.(int) $tl['balita_id']); ?>"><?php echo e($tl['balita_nama']); ?></a></strong><br>
								<span class="muted"><?php echo e($tl['posyandu_nama'].', '.$tl['kelurahan_nama']); ?></span>
							</td>
							<td>
								<?php echo e(format_tanggal_id($tl['tanggal_pengukuran'])); ?><br>
								<span class="<?php echo prioritas_badge_class($tl['status_prioritas']); ?>"><?php echo e($tl['status_prioritas']); ?></span>
							</td>
							<td>
								<strong><?php echo e($tl['jenis_tindakan']); ?></strong> (<?php echo e(format_tanggal_id($tl['tanggal_tindakan'])); ?>)<br>
								<span class="muted"><?php echo e($tl['catatan']); ?></span>
							</td>
							<td><?php echo e(format_tanggal_id($tl['tanggal_kontrol'])); ?></td>
							<td>
								<?php if (pg_bool($tl['status_selesai'])): ?>
									<span class="badge badge-normal">Selesai (<?php echo e(format_tanggal_id($tl['tanggal_selesai'])); ?>)</span>
								<?php else: ?>
									<span class="badge badge-waspada">Belum Selesai</span>
								<?php endif; ?>
								<div class="muted"><?php echo e($tl['petugas_nama']); ?></div>
							</td>
							<td>
								<?php if ( ! empty($can_verify_and_followup) && ! pg_bool($tl['status_selesai'])): ?>
									<?php echo form_open('tindak_lanjut/complete/'.(int) $tl['id']); ?>
										<button type="submit" class="btn btn-primary btn-sm">Tandai Selesai</button>
									<?php echo form_close(); ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
