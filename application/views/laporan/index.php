<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header">
	<h1>Laporan Pemantauan Gizi &amp; Stunting</h1>
	<?php $qs = http_build_query($filters); ?>
	<div class="no-print" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
		<a class="btn btn-primary" href="<?php echo site_url('laporan/export_csv').($qs ? '?'.$qs : ''); ?>">Export CSV</a>
		<a class="btn btn-secondary" target="_blank" rel="noopener" href="<?php echo site_url('laporan/cetak').($qs ? '?'.$qs : ''); ?>">Halaman Cetak</a>
	</div>
</div>

<section class="card">
	<h2>Filter Laporan</h2>
	<form method="get" action="<?php echo site_url('laporan'); ?>">
		<div class="form-grid">
			<div class="field">
				<label for="l-dari">Tanggal Dari</label>
				<input id="l-dari" type="date" name="tanggal_dari" value="<?php echo e($filters['tanggal_dari']); ?>">
			</div>
			<div class="field">
				<label for="l-sampai">Tanggal Sampai</label>
				<input id="l-sampai" type="date" name="tanggal_sampai" value="<?php echo e($filters['tanggal_sampai']); ?>">
			</div>
			<div class="field">
				<label for="l-kec">Kecamatan</label>
				<select id="l-kec" name="kecamatan_id">
					<option value="">Semua Kecamatan</option>
					<?php foreach ($kecamatan_list as $k): ?>
						<option value="<?php echo (int) $k['id']; ?>" <?php echo (int) $filters['kecamatan_id'] === (int) $k['id'] ? 'selected' : ''; ?>>
							<?php echo e($k['nama']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="l-kel">Kelurahan/Desa</label>
				<select id="l-kel" name="kelurahan_id">
					<option value="">Semua Kelurahan/Desa</option>
					<?php foreach ($kelurahan_list as $kl): ?>
						<option value="<?php echo (int) $kl['id']; ?>" <?php echo (int) $filters['kelurahan_id'] === (int) $kl['id'] ? 'selected' : ''; ?>>
							<?php echo e($kl['nama']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="l-pos">Posyandu</label>
				<select id="l-pos" name="posyandu_id">
					<option value="">Semua Posyandu</option>
					<?php foreach ($posyandu_list as $p): ?>
						<option value="<?php echo (int) $p['id']; ?>" <?php echo (int) $filters['posyandu_id'] === (int) $p['id'] ? 'selected' : ''; ?>>
							<?php echo e($p['nama']); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="l-jk">Jenis Kelamin</label>
				<select id="l-jk" name="jenis_kelamin">
					<option value="">Semua</option>
					<option value="L" <?php echo $filters['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
					<option value="P" <?php echo $filters['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
				</select>
			</div>
		</div>
		<div style="margin-top:0.75rem;display:flex;gap:0.5rem;">
			<button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
			<a href="<?php echo site_url('laporan'); ?>" class="btn btn-secondary btn-sm">Reset</a>
		</div>
	</form>
</section>

<section class="card">
	<h2>Rekapitulasi Kategori Status Gizi</h2>
	<p class="muted" style="margin-top:-0.4rem;">Privasi terjaga: laporan tidak menampilkan NIK lengkap, nomor telepon, maupun alamat rumah pribadi.</p>
	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<th>Balita Aktif</th>
					<th>Ukur Bulan Ini</th>
					<th>Normal</th>
					<th>Stunting</th>
					<th>Stunting Berat</th>
					<th>Wasting</th>
					<th>Gizi Buruk</th>
					<th>BB Kurang</th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><strong><?php echo (int) $summary['total_balita']; ?></strong></td>
					<td><?php echo (int) $summary['pengukuran_bulan_ini']; ?></td>
					<td><?php echo (int) $summary['normal']; ?></td>
					<td><?php echo (int) $summary['stunting']; ?></td>
					<td><?php echo (int) $summary['stunting_berat']; ?></td>
					<td><?php echo (int) $summary['wasting']; ?></td>
					<td><?php echo (int) $summary['gizi_buruk']; ?></td>
					<td><?php echo (int) $summary['berat_kurang']; ?></td>
				</tr>
			</tbody>
		</table>
	</div>
</section>

<div class="grid-2">
	<section class="card">
		<h2>Rekap Per Posyandu</h2>
		<div class="table-wrap">
			<table>
				<thead><tr><th>Posyandu</th><th>Diukur</th><th>Normal</th><th>Stunting</th><th>Wasting</th><th>Kritis</th></tr></thead>
				<tbody>
					<?php foreach ($per_posyandu as $pp): ?>
						<tr>
							<td><?php echo e($pp['posyandu_nama']); ?></td>
							<td><?php echo (int) $pp['total']; ?></td>
							<td><?php echo (int) $pp['normal']; ?></td>
							<td><?php echo (int) $pp['stunting']; ?></td>
							<td><?php echo (int) $pp['wasting']; ?></td>
							<td><?php echo (int) $pp['kritis']; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>
	<section class="card">
		<h2>Rekap Per Wilayah</h2>
		<div class="table-wrap">
			<table>
				<thead><tr><th>Kelurahan/Desa (Kecamatan)</th><th>Diukur</th><th>Normal</th><th>Stunting</th><th>Wasting</th><th>Kritis</th></tr></thead>
				<tbody>
					<?php foreach ($per_wilayah as $pw): ?>
						<tr>
							<td><?php echo e($pw['wilayah_nama']); ?></td>
							<td><?php echo (int) $pw['total']; ?></td>
							<td><?php echo (int) $pw['normal']; ?></td>
							<td><?php echo (int) $pw['stunting']; ?></td>
							<td><?php echo (int) $pw['wasting']; ?></td>
							<td><?php echo (int) $pw['kritis']; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>
</div>

<section class="card">
	<h2>Daftar Balita Berisiko / Prioritas</h2>
	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<th>Kode</th>
					<th>Nama Balita</th>
					<th>JK</th>
					<th>Posyandu / Wilayah</th>
					<th>Tanggal Ukur</th>
					<th>WAZ / HAZ / WHZ</th>
					<th>Status Gizi</th>
					<th>Prioritas</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($prioritas_list)): ?>
					<tr><td colspan="8" class="muted">Tidak ada balita prioritas pada filter ini.</td></tr>
				<?php else: ?>
					<?php foreach ($prioritas_list as $row): ?>
						<tr>
							<td>BLT-<?php echo (int) $row['balita_id']; ?></td>
							<td><a href="<?php echo site_url('balita/show/'.(int) $row['balita_id']); ?>"><?php echo e($row['balita_nama']); ?></a></td>
							<td><?php echo e($row['jenis_kelamin']); ?></td>
							<td><?php echo e($row['posyandu_nama'].' ('.$row['kelurahan_nama'].')'); ?></td>
							<td><?php echo e(format_tanggal_id($row['tanggal_pengukuran'] ?? NULL)); ?></td>
							<td><?php echo e(($row['waz'] ?? '-').' / '.($row['haz'] ?? '-').' / '.($row['whz'] ?? '-')); ?></td>
							<td>
								<?php if ( ! empty($row['pengukuran_id'])): ?>
									TB/U: <?php echo e($row['klasifikasi_tb_u']); ?><br>
									BB/TB: <?php echo e($row['klasifikasi_bb_tb']); ?>
								<?php else: ?>
									Belum diukur
								<?php endif; ?>
							</td>
							<td><span class="<?php echo prioritas_badge_class($row['status_prioritas'] ?? 'Normal'); ?>"><?php echo e($row['status_prioritas'] ?? 'Belum Diukur'); ?></span></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
