<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header">
	<h1>Profil Balita: <?php echo e($balita['nama']); ?></h1>
	<div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
		<?php if ( ! empty($can_input_measurement)): ?>
			<a class="btn btn-primary" href="<?php echo site_url('pengukuran/create?balita_id='.(int) $balita['id']); ?>">+ Input Pengukuran</a>
			<a class="btn btn-secondary" href="<?php echo site_url('balita/edit/'.(int) $balita['id']); ?>">Ubah Biodata</a>
		<?php endif; ?>
		<a class="btn btn-secondary" href="<?php echo site_url('balita'); ?>">Kembali</a>
	</div>
</div>

<section class="card">
	<h2>Biodata Balita</h2>
	<div class="form-grid">
		<div><span class="muted">Nama Lengkap</span><br><strong><?php echo e($balita['nama']); ?></strong></div>
		<div><span class="muted">Jenis Kelamin</span><br><strong><?php echo $balita['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></strong></div>
		<div><span class="muted">Tanggal Lahir</span><br><strong><?php echo e(format_tanggal_id($balita['tanggal_lahir'])); ?></strong></div>
		<div><span class="muted">NIK Balita</span><br><strong><?php echo e($balita['nik'] ?: 'Belum tersedia'); ?></strong></div>
		<div><span class="muted">NIK Orang Tua / Wali</span><br><strong><?php echo e($balita['nik_orang_tua']); ?></strong></div>
		<div><span class="muted">Nama Ibu / Wali</span><br><strong><?php echo e($balita['nama_ibu_wali']); ?></strong></div>
		<div><span class="muted">Nomor Kontak</span><br><strong><?php echo e($balita['no_kontak'] ?: '-'); ?></strong></div>
		<div><span class="muted">Posyandu &amp; Wilayah</span><br><strong><?php echo e($balita['posyandu_nama'].' ('.$balita['kelurahan_nama'].', '.$balita['kecamatan_nama'].')'); ?></strong></div>
		<div><span class="muted">Alamat</span><br><strong><?php echo e($balita['alamat']); ?></strong></div>
	</div>
</section>

<div class="grid-2">
	<section class="card">
		<h2>Grafik Pertumbuhan Berat Badan (kg) &amp; Tinggi/Panjang Badan (cm)</h2>
		<div class="chart-box"><canvas id="chartAntro"></canvas></div>
	</section>
	<section class="card">
		<h2>Grafik Tren Z-Score WHO (WAZ, HAZ, WHZ)</h2>
		<div class="chart-box"><canvas id="chartZScore"></canvas></div>
	</section>
</div>

<section class="card">
	<h2>Riwayat Pengukuran Antropometri (<?php echo count($pengukuran_list); ?>)</h2>
	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<th>Tanggal &amp; Umur</th>
					<th>BB / TB (Posisi) / LILA / Edema</th>
					<th>WAZ / HAZ / WHZ</th>
					<th>Klasifikasi Status Gizi</th>
					<th>Prioritas &amp; Verifikasi</th>
					<th>Pencatat &amp; Catatan</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($pengukuran_list)): ?>
					<tr><td colspan="6" class="muted">Belum ada riwayat pengukuran.</td></tr>
				<?php else: ?>
					<?php foreach (array_reverse($pengukuran_list) as $pg): ?>
						<tr>
							<td>
								<strong><?php echo e(format_tanggal_id($pg['tanggal_pengukuran'])); ?></strong><br>
								<span class="muted"><?php echo e($pg['umur_bulan']); ?> bln (<?php echo (int) $pg['umur_hari']; ?> hari)</span>
							</td>
							<td>
								BB: <strong><?php echo e($pg['berat_kg']); ?> kg</strong><br>
								TB/PB: <strong><?php echo e($pg['tinggi_cm']); ?> cm</strong> (<?php echo e($pg['posisi_ukur']); ?>; standar <?php echo e($pg['tinggi_standar_cm']); ?> cm)<br>
								<span class="muted">LILA: <?php echo $pg['lila_cm'] !== NULL ? e($pg['lila_cm']).' cm' : '-'; ?> • Edema: <?php echo pg_bool($pg['edema_bilateral']) ? 'Ya' : 'Tidak'; ?></span>
							</td>
							<td>
								WAZ: <strong><?php echo $pg['waz'] !== NULL ? e($pg['waz']) : '-'; ?></strong><br>
								HAZ: <strong><?php echo $pg['haz'] !== NULL ? e($pg['haz']) : '-'; ?></strong><br>
								WHZ: <strong><?php echo $pg['whz'] !== NULL ? e($pg['whz']) : '-'; ?></strong><br>
								<span class="muted"><?php echo e($pg['versi_standar']); ?></span>
							</td>
							<td>
								<div>BB/U: <?php echo e($pg['klasifikasi_bb_u']); ?></div>
								<div>TB/U: <?php echo e($pg['klasifikasi_tb_u']); ?></div>
								<div>BB/TB: <?php echo e($pg['klasifikasi_bb_tb']); ?></div>
							</td>
							<td>
								<span class="<?php echo prioritas_badge_class($pg['status_prioritas']); ?>"><?php echo e($pg['status_prioritas']); ?></span>
								<div style="margin-top:0.35rem;">
									<?php if (pg_bool($pg['is_verified'])): ?>
										<span class="badge badge-normal">Terverifikasi</span>
										<div class="muted"><?php echo e($pg['verifier_nama']); ?></div>
									<?php else: ?>
										<span class="badge badge-info">Belum Verifikasi</span>
										<?php if ( ! empty($can_verify_and_followup)): ?>
											<?php echo form_open('pengukuran/verify/'.(int) $pg['id'], array('style' => 'margin-top:0.35rem;')); ?>
												<input type="hidden" name="return_to" value="balita">
												<button type="submit" class="btn btn-primary btn-sm">Verifikasi</button>
											<?php echo form_close(); ?>
										<?php endif; ?>
									<?php endif; ?>
								</div>
								<?php if (in_array($pg['status_prioritas'], array('Kritis', 'Perlu tindak lanjut'), TRUE) && (int) $pg['jumlah_selesai'] === 0): ?>
									<div style="margin-top:0.25rem;"><span class="badge badge-waspada">Belum Ditindaklanjuti Selesai</span></div>
								<?php endif; ?>
							</td>
							<td>
								<div><?php echo e($pg['petugas_nama']); ?></div>
								<div class="muted"><?php echo e($pg['catatan'] ?: '-'); ?></div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>

<section class="card">
	<h2>Riwayat Tindak Lanjut Intervensi (<?php echo count($tindak_lanjut_list); ?>)</h2>
	<?php if ( ! empty($can_verify_and_followup) && ! empty($pengukuran_list)): ?>
		<details style="margin-bottom:1rem;">
			<summary class="btn btn-primary btn-sm">+ Catat Tindak Lanjut Baru</summary>
			<div style="margin-top:0.75rem;padding:0.9rem;background:#f8fafc;border-radius:8px;">
				<?php echo form_open('tindak_lanjut/store'); ?>
					<input type="hidden" name="return_to" value="balita">
					<div class="form-grid">
						<div class="field">
							<label for="tl-pg">Berdasarkan Pengukuran *</label>
							<select id="tl-pg" name="pengukuran_id" required>
								<?php foreach (array_reverse($pengukuran_list) as $pg): ?>
									<option value="<?php echo (int) $pg['id']; ?>">
										<?php echo e(format_tanggal_id($pg['tanggal_pengukuran']).' — '.$pg['status_prioritas']); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="field">
							<label for="tl-jenis">Jenis Tindakan *</label>
							<select id="tl-jenis" name="jenis_tindakan" required>
								<option value="Konseling">Konseling</option>
								<option value="PMT">PMT (Pemberian Makanan Tambahan)</option>
								<option value="Kunjungan Rumah">Kunjungan Rumah</option>
								<option value="Rujukan Puskesmas">Rujukan Puskesmas</option>
								<option value="Rujukan Rumah Sakit">Rujukan Rumah Sakit</option>
							</select>
						</div>
						<div class="field">
							<label for="tl-tgl">Tanggal Tindakan *</label>
							<input id="tl-tgl" type="date" name="tanggal_tindakan" required value="<?php echo date('Y-m-d'); ?>">
						</div>
						<div class="field">
							<label for="tl-kontrol">Tanggal Kontrol</label>
							<input id="tl-kontrol" type="date" name="tanggal_kontrol">
						</div>
						<div class="field">
							<label for="tl-selesai">Status</label>
							<select id="tl-selesai" name="status_selesai">
								<option value="0">Dalam Pemantauan</option>
								<option value="1">Selesai</option>
							</select>
						</div>
					</div>
					<div class="field" style="margin-top:0.65rem;">
						<label for="tl-catatan">Catatan Tindak Lanjut *</label>
						<textarea id="tl-catatan" name="catatan" rows="2" required></textarea>
					</div>
					<button type="submit" class="btn btn-primary btn-sm" style="margin-top:0.65rem;">Simpan Tindak Lanjut</button>
				<?php echo form_close(); ?>
			</div>
		</details>
	<?php endif; ?>

	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<th>Tanggal Tindakan</th>
					<th>Jenis Tindakan</th>
					<th>Catatan</th>
					<th>Tanggal Kontrol</th>
					<th>Status &amp; Petugas</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($tindak_lanjut_list)): ?>
					<tr><td colspan="5" class="muted">Belum ada catatan tindak lanjut.</td></tr>
				<?php else: ?>
					<?php foreach ($tindak_lanjut_list as $tl): ?>
						<tr>
							<td><?php echo e(format_tanggal_id($tl['tanggal_tindakan'])); ?><br><span class="muted">Ukur: <?php echo e(format_tanggal_id($tl['tanggal_pengukuran'])); ?></span></td>
							<td><strong><?php echo e($tl['jenis_tindakan']); ?></strong></td>
							<td><?php echo e($tl['catatan']); ?></td>
							<td><?php echo e(format_tanggal_id($tl['tanggal_kontrol'])); ?></td>
							<td>
								<?php if (pg_bool($tl['status_selesai'])): ?>
									<span class="badge badge-normal">Selesai (<?php echo e(format_tanggal_id($tl['tanggal_selesai'])); ?>)</span>
								<?php else: ?>
									<span class="badge badge-waspada">Belum Selesai</span>
									<?php if ( ! empty($can_verify_and_followup)): ?>
										<?php echo form_open('tindak_lanjut/complete/'.(int) $tl['id'], array('style' => 'margin-top:0.35rem;')); ?>
											<input type="hidden" name="return_to" value="balita">
											<button type="submit" class="btn btn-primary btn-sm">Tandai Selesai</button>
										<?php echo form_close(); ?>
									<?php endif; ?>
								<?php endif; ?>
								<div class="muted" style="margin-top:0.2rem;"><?php echo e($tl['petugas_nama']); ?></div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>

<script>
(function () {
	if (typeof Chart === 'undefined') return;
	const rows = <?php echo json_encode($pengukuran_list); ?>;
	if (!rows.length) return;

	const labels = rows.map(r => r.tanggal_pengukuran + ' (' + r.umur_bulan + ' bln)');

	new Chart(document.getElementById('chartAntro'), {
		type: 'line',
		data: {
			labels: labels,
			datasets: [
				{ label: 'Berat Badan (kg)', data: rows.map(r => Number(r.berat_kg)), borderColor: '#0f766e', yAxisID: 'yBB', tension: 0.2 },
				{ label: 'Tinggi/Panjang (cm)', data: rows.map(r => Number(r.tinggi_standar_cm)), borderColor: '#0284c7', yAxisID: 'yTB', tension: 0.2 }
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			scales: {
				yBB: { type: 'linear', position: 'left', title: { display: true, text: 'kg' } },
				yTB: { type: 'linear', position: 'right', title: { display: true, text: 'cm' }, grid: { drawOnChartArea: false } }
			}
		}
	});

	new Chart(document.getElementById('chartZScore'), {
		type: 'line',
		data: {
			labels: labels,
			datasets: [
				{ label: 'WAZ (BB/U)', data: rows.map(r => r.waz !== null ? Number(r.waz) : null), borderColor: '#0284c7', tension: 0.2 },
				{ label: 'HAZ (TB/U)', data: rows.map(r => r.haz !== null ? Number(r.haz) : null), borderColor: '#d97706', tension: 0.2 },
				{ label: 'WHZ (BB/TB)', data: rows.map(r => r.whz !== null ? Number(r.whz) : null), borderColor: '#dc2626', tension: 0.2 },
				{ label: 'Batas Stunting/Wasting (-2 SD)', data: labels.map(() => -2), borderColor: '#f59e0b', borderDash: [5, 5], pointRadius: 0 },
				{ label: 'Batas Berat (-3 SD)', data: labels.map(() => -3), borderColor: '#b91c1c', borderDash: [3, 3], pointRadius: 0 }
			]
		},
		options: { responsive: true, maintainAspectRatio: false }
	});
})();
</script>
