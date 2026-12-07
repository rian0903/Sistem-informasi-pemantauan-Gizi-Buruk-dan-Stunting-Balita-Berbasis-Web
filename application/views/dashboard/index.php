<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header">
	<h1>Dashboard Pemantauan Gizi &amp; Stunting</h1>
	<?php if ( ! empty($can_input_measurement)): ?>
		<div class="no-print" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
			<a class="btn btn-primary" href="<?php echo site_url('pengukuran/create'); ?>">+ Input Pengukuran</a>
			<a class="btn btn-secondary" href="<?php echo site_url('balita/create'); ?>">+ Daftarkan Balita</a>
		</div>
	<?php endif; ?>
</div>

<section class="card no-print" aria-label="Filter Dashboard">
	<form method="get" action="<?php echo site_url('dashboard'); ?>">
		<div class="form-grid">
			<div class="field">
				<label for="f-dari">Tanggal Dari</label>
				<input id="f-dari" type="date" name="tanggal_dari" value="<?php echo e($filters['tanggal_dari']); ?>">
			</div>
			<div class="field">
				<label for="f-sampai">Tanggal Sampai</label>
				<input id="f-sampai" type="date" name="tanggal_sampai" value="<?php echo e($filters['tanggal_sampai']); ?>">
			</div>
			<div class="field">
				<label for="f-kec">Kecamatan</label>
				<select id="f-kec" name="kecamatan_id">
					<option value="">Semua Kecamatan</option>
					<?php foreach ($kecamatan_list as $k): ?>
						<option value="<?php echo (int) $k['id']; ?>" <?php echo (int) $filters['kecamatan_id'] === (int) $k['id'] ? 'selected' : ''; ?>>
							<?php echo e($k['nama']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="f-kel">Kelurahan/Desa</label>
				<select id="f-kel" name="kelurahan_id">
					<option value="">Semua Kelurahan/Desa</option>
					<?php foreach ($kelurahan_list as $kl): ?>
						<option value="<?php echo (int) $kl['id']; ?>" <?php echo (int) $filters['kelurahan_id'] === (int) $kl['id'] ? 'selected' : ''; ?>>
							<?php echo e($kl['nama']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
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
				<label for="f-jk">Jenis Kelamin</label>
				<select id="f-jk" name="jenis_kelamin">
					<option value="">Semua</option>
					<option value="L" <?php echo $filters['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
					<option value="P" <?php echo $filters['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
				</select>
			</div>
		</div>
		<div style="margin-top:0.75rem;display:flex;gap:0.5rem;">
			<button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
			<a href="<?php echo site_url('dashboard'); ?>" class="btn btn-secondary btn-sm">Reset</a>
		</div>
	</form>
</section>

<section class="grid-kpi" aria-label="Ringkasan Indikator">
	<div class="kpi-card kpi-info">
		<div class="kpi-label">Balita Terdaftar (Aktif)</div>
		<div class="kpi-value"><?php echo (int) $summary['total_balita']; ?></div>
	</div>
	<div class="kpi-card kpi-info">
		<div class="kpi-label">Pengukuran Bulan Ini</div>
		<div class="kpi-value"><?php echo (int) $summary['pengukuran_bulan_ini']; ?></div>
	</div>
	<div class="kpi-card kpi-ok">
		<div class="kpi-label">Status Normal</div>
		<div class="kpi-value"><?php echo (int) $summary['normal']; ?></div>
	</div>
	<div class="kpi-card kpi-warn">
		<div class="kpi-label">Stunting</div>
		<div class="kpi-value"><?php echo (int) $summary['stunting']; ?></div>
	</div>
	<div class="kpi-card kpi-danger">
		<div class="kpi-label">Stunting Berat</div>
		<div class="kpi-value"><?php echo (int) $summary['stunting_berat']; ?></div>
	</div>
	<div class="kpi-card kpi-warn">
		<div class="kpi-label">Wasting (Gizi Kurang)</div>
		<div class="kpi-value"><?php echo (int) $summary['wasting']; ?></div>
	</div>
	<div class="kpi-card kpi-danger">
		<div class="kpi-label">Gizi Buruk / Wasting Berat</div>
		<div class="kpi-value"><?php echo (int) $summary['gizi_buruk']; ?></div>
	</div>
	<div class="kpi-card kpi-warn">
		<div class="kpi-label">Berat Badan Kurang</div>
		<div class="kpi-value"><?php echo (int) $summary['berat_kurang']; ?></div>
	</div>
</section>

<section class="card" aria-labelledby="prioritas-heading">
	<h2 id="prioritas-heading">Daftar Prioritas Penanganan (<?php echo count($prioritas_list); ?>)</h2>
	<p class="muted" style="margin-top:-0.4rem;">Mencakup balita dengan status Gizi Buruk / Stunting Berat, kasus berisiko yang belum selesai ditindaklanjuti, atau balita yang tidak ditimbang lebih dari 30 hari.</p>
	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<th>Nama Balita</th>
					<th>Posyandu / Wilayah</th>
					<th>Ukur Terakhir</th>
					<th>Skor Z (WAZ / HAZ / WHZ)</th>
					<th>Klasifikasi</th>
					<th>Prioritas &amp; Alasan</th>
					<th class="no-print">Aksi</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($prioritas_list)): ?>
					<tr><td colspan="7" class="muted">Tidak ada kasus prioritas pada filter ini.</td></tr>
				<?php else: ?>
					<?php foreach ($prioritas_list as $row): ?>
						<?php
							$alasan = array();
							if (empty($row['pengukuran_id']))
							{
								$alasan[] = 'Belum pernah diukur';
							}
							else
							{
								if ($row['status_prioritas'] === 'Kritis') $alasan[] = 'Kritis (Gizi Buruk/Stunting Berat/Edema)';
								if (in_array($row['status_prioritas'], array('Kritis', 'Perlu tindak lanjut'), TRUE) && (int) $row['jumlah_tl_selesai'] === 0) $alasan[] = 'Belum selesai ditindaklanjuti';
								if ($row['hari_tidak_timbang'] !== NULL && (int) $row['hari_tidak_timbang'] > 30) $alasan[] = 'Tidak ditimbang '.(int) $row['hari_tidak_timbang'].' hari';
							}
						?>
						<tr>
							<td>
								<strong><a href="<?php echo site_url('balita/show/'.(int) $row['balita_id']); ?>"><?php echo e($row['balita_nama']); ?></a></strong><br>
								<span class="muted"><?php echo $row['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?> • Ibu: <?php echo e($row['nama_ibu_wali']); ?></span>
							</td>
							<td>
								<?php echo e($row['posyandu_nama']); ?><br>
								<span class="muted"><?php echo e($row['kelurahan_nama'].', '.$row['kecamatan_nama']); ?></span>
							</td>
							<td>
								<?php if ( ! empty($row['tanggal_pengukuran'])): ?>
									<?php echo e(format_tanggal_id($row['tanggal_pengukuran'])); ?><br>
									<span class="muted"><?php echo e($row['umur_bulan']); ?> bln</span>
								<?php else: ?>
									<span class="muted">Belum diukur</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty($row['pengukuran_id'])): ?>
									WAZ: <strong><?php echo $row['waz'] !== NULL ? e($row['waz']) : '-'; ?></strong><br>
									HAZ: <strong><?php echo $row['haz'] !== NULL ? e($row['haz']) : '-'; ?></strong><br>
									WHZ: <strong><?php echo $row['whz'] !== NULL ? e($row['whz']) : '-'; ?></strong>
								<?php else: ?>
									-
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty($row['pengukuran_id'])): ?>
									<div>TB/U: <?php echo e($row['klasifikasi_tb_u']); ?></div>
									<div>BB/TB: <?php echo e($row['klasifikasi_bb_tb']); ?></div>
									<div>BB/U: <?php echo e($row['klasifikasi_bb_u']); ?></div>
								<?php else: ?>
									-
								<?php endif; ?>
							</td>
							<td>
								<span class="<?php echo prioritas_badge_class($row['status_prioritas'] ?? 'Normal'); ?>">
									<?php echo e($row['status_prioritas'] ?? 'Belum Diukur'); ?>
								</span>
								<div class="muted" style="margin-top:0.25rem;"><?php echo e(implode('; ', $alasan)); ?></div>
							</td>
							<td class="no-print">
								<a class="btn btn-secondary btn-sm" href="<?php echo site_url('balita/show/'.(int) $row['balita_id']); ?>">Profil</a>
								<?php if ( ! empty($can_verify_and_followup) && ! empty($row['pengukuran_id'])): ?>
									<a class="btn btn-primary btn-sm" style="margin-top:0.25rem;" href="<?php echo site_url('tindak_lanjut?pengukuran_id='.(int) $row['pengukuran_id']); ?>">Tindak Lanjut</a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>

<div class="grid-2">
	<section class="card" aria-labelledby="chart-bulan-h">
		<h2 id="chart-bulan-h">Tren Status Gizi Per Bulan</h2>
		<div class="chart-box"><canvas id="chartBulan"></canvas></div>
	</section>
	<section class="card" aria-labelledby="chart-pos-h">
		<h2 id="chart-pos-h">Sebaran Status Gizi Per Posyandu</h2>
		<div class="chart-box"><canvas id="chartPosyandu"></canvas></div>
	</section>
</div>

<section class="card" aria-labelledby="chart-wil-h">
	<h2 id="chart-wil-h">Sebaran Status Gizi Per Wilayah (Kelurahan/Desa)</h2>
	<div class="chart-box"><canvas id="chartWilayah"></canvas></div>
</section>

<script>
(function () {
	if (typeof Chart === 'undefined') return;

	const tren = <?php echo json_encode($tren_bulanan); ?>;
	const perPos = <?php echo json_encode($per_posyandu); ?>;
	const perWil = <?php echo json_encode($per_wilayah); ?>;

	new Chart(document.getElementById('chartBulan'), {
		type: 'line',
		data: {
			labels: tren.map(r => r.bulan),
			datasets: [
				{ label: 'Normal', data: tren.map(r => Number(r.normal)), borderColor: '#059669', backgroundColor: 'rgba(5,150,105,0.12)', tension: 0.25 },
				{ label: 'Stunting', data: tren.map(r => Number(r.stunting)), borderColor: '#d97706', backgroundColor: 'rgba(217,119,6,0.12)', tension: 0.25 },
				{ label: 'Wasting', data: tren.map(r => Number(r.wasting)), borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,0.12)', tension: 0.25 }
			]
		},
		options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
	});

	new Chart(document.getElementById('chartPosyandu'), {
		type: 'bar',
		data: {
			labels: perPos.map(r => r.posyandu_nama),
			datasets: [
				{ label: 'Normal', data: perPos.map(r => Number(r.normal)), backgroundColor: '#10b981' },
				{ label: 'Stunting', data: perPos.map(r => Number(r.stunting)), backgroundColor: '#f59e0b' },
				{ label: 'Wasting/Gizi Buruk', data: perPos.map(r => Number(r.wasting)), backgroundColor: '#ef4444' }
			]
		},
		options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
	});

	new Chart(document.getElementById('chartWilayah'), {
		type: 'bar',
		data: {
			labels: perWil.map(r => r.wilayah_nama),
			datasets: [
				{ label: 'Normal', data: perWil.map(r => Number(r.normal)), backgroundColor: '#10b981' },
				{ label: 'Stunting', data: perWil.map(r => Number(r.stunting)), backgroundColor: '#f59e0b' },
				{ label: 'Wasting/Gizi Buruk', data: perWil.map(r => Number(r.wasting)), backgroundColor: '#ef4444' }
			]
		},
		options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
	});
})();
</script>
