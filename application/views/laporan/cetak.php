<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Cetak Laporan Pemantauan Gizi &amp; Stunting</title>
	<style>
		body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #0f172a; margin: 1.5rem; font-size: 13px; }
		h1 { font-size: 1.25rem; margin: 0 0 0.25rem; }
		h2 { font-size: 1rem; margin: 1.25rem 0 0.5rem; }
		.meta { color: #475569; margin-bottom: 1rem; font-size: 0.88rem; }
		table { width: 100%; border-collapse: collapse; margin-bottom: 1rem; }
		th, td { border: 1px solid #cbd5e1; padding: 0.45rem 0.55rem; text-align: left; }
		th { background: #f1f5f9; }
		.toolbar { margin-bottom: 1rem; }
		.btn { padding: 0.45rem 0.85rem; background: #0f766e; color: #fff; border: 0; border-radius: 6px; cursor: pointer; font-weight: 600; }
		.disclaimer { border: 1px solid #d97706; background: #fffbeb; padding: 0.6rem 0.8rem; margin-bottom: 1rem; font-size: 0.85rem; }
		@media print { .toolbar { display: none; } body { margin: 0.5cm; } }
	</style>
</head>
<body>
	<div class="toolbar">
		<button class="btn" onclick="window.print()">Cetak Halaman</button>
	</div>
	<h1>Laporan Pemantauan Gizi Buruk &amp; Stunting Balita</h1>
	<div class="meta">
		Dicetak: <?php echo date('d-m-Y H:i'); ?> • Petugas: <?php echo e($current_user['nama_lengkap'] ?? ''); ?> • Standar: WHO-CGS-2006<br>
		Filter Tanggal: <?php echo e(($filters['tanggal_dari'] ?: 'Awal').' s.d. '.($filters['tanggal_sampai'] ?: 'Sekarang')); ?>
	</div>

	<div class="disclaimer">
		<strong>Catatan:</strong> Hasil skrining WHO digunakan untuk pemantauan. Keputusan klinis tetap dilakukan tenaga kesehatan. Data identitas sensitif (NIK/kontak/alamat) tidak dicantumkan pada cetakan ini.
	</div>

	<h2>1. Rekapitulasi Kategori Status Gizi</h2>
	<table>
		<thead>
			<tr>
				<th>Balita Aktif</th><th>Ukur Bulan Ini</th><th>Normal</th><th>Stunting</th>
				<th>Stunting Berat</th><th>Wasting</th><th>Gizi Buruk</th><th>BB Kurang</th>
			</tr>
		</thead>
		<tbody>
			<tr>
				<td><?php echo (int) $summary['total_balita']; ?></td>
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

	<h2>2. Rekap Per Posyandu</h2>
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

	<h2>3. Daftar Balita Prioritas / Berisiko</h2>
	<table>
		<thead>
			<tr>
				<th>Kode</th><th>Nama Balita</th><th>JK</th><th>Posyandu</th><th>Wilayah</th>
				<th>Tgl Ukur</th><th>WAZ/HAZ/WHZ</th><th>TB/U &amp; BB/TB</th><th>Prioritas</th>
			</tr>
		</thead>
		<tbody>
			<?php if (empty($prioritas_list)): ?>
				<tr><td colspan="9">Tidak ada kasus prioritas.</td></tr>
			<?php else: ?>
				<?php foreach ($prioritas_list as $row): ?>
					<tr>
						<td>BLT-<?php echo (int) $row['balita_id']; ?></td>
						<td><?php echo e($row['balita_nama']); ?></td>
						<td><?php echo e($row['jenis_kelamin']); ?></td>
						<td><?php echo e($row['posyandu_nama']); ?></td>
						<td><?php echo e($row['kelurahan_nama'].', '.$row['kecamatan_nama']); ?></td>
						<td><?php echo e(format_tanggal_id($row['tanggal_pengukuran'] ?? NULL)); ?></td>
						<td><?php echo e(($row['waz'] ?? '-').' / '.($row['haz'] ?? '-').' / '.($row['whz'] ?? '-')); ?></td>
						<td><?php echo ! empty($row['pengukuran_id']) ? e($row['klasifikasi_tb_u'].' | '.$row['klasifikasi_bb_tb']) : 'Belum diukur'; ?></td>
						<td><?php echo e($row['status_prioritas'] ?? 'Belum Diukur'); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
</body>
</html>
