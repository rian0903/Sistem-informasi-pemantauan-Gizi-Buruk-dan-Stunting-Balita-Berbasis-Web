<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header">
	<h1>Data Balita (0–59 Bulan)</h1>
	<?php if ( ! empty($can_input_measurement)): ?>
		<a class="btn btn-primary" href="<?php echo site_url('balita/create'); ?>">+ Tambah Balita</a>
	<?php endif; ?>
</div>

<section class="card">
	<form method="get" action="<?php echo site_url('balita'); ?>">
		<div class="form-grid">
			<div class="field">
				<label for="q">Cari Nama / NIK / Ibu</label>
				<input id="q" type="text" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Nama balita, NIK, atau ibu...">
			</div>
			<div class="field">
				<label for="posyandu_id">Posyandu</label>
				<select id="posyandu_id" name="posyandu_id">
					<option value="">Semua Posyandu</option>
					<?php foreach ($posyandu_list as $p): ?>
						<option value="<?php echo (int) $p['id']; ?>" <?php echo (int) $filters['posyandu_id'] === (int) $p['id'] ? 'selected' : ''; ?>>
							<?php echo e($p['nama'].' ('.$p['kelurahan_nama'].')'); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="jenis_kelamin">Jenis Kelamin</label>
				<select id="jenis_kelamin" name="jenis_kelamin">
					<option value="">Semua</option>
					<option value="L" <?php echo $filters['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
					<option value="P" <?php echo $filters['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
				</select>
			</div>
			<div class="field">
				<label for="is_active">Status Aktif</label>
				<select id="is_active" name="is_active">
					<option value="">Semua</option>
					<option value="1" <?php echo $filters['is_active'] === '1' ? 'selected' : ''; ?>>Aktif</option>
					<option value="0" <?php echo $filters['is_active'] === '0' ? 'selected' : ''; ?>>Nonaktif</option>
				</select>
			</div>
		</div>
		<div style="margin-top:0.75rem;display:flex;gap:0.5rem;">
			<button type="submit" class="btn btn-primary btn-sm">Cari</button>
			<a href="<?php echo site_url('balita'); ?>" class="btn btn-secondary btn-sm">Reset</a>
		</div>
	</form>
</section>

<section class="card">
	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<th>Nama Balita &amp; NIK</th>
					<th>JK &amp; Tgl Lahir</th>
					<th>Ibu / Wali &amp; Kontak</th>
					<th>Posyandu / Wilayah</th>
					<th>Pengukuran Terakhir</th>
					<th>Status Prioritas</th>
					<th>Aksi</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($balita_list)): ?>
					<tr><td colspan="7" class="muted">Belum ada data balita.</td></tr>
				<?php else: ?>
					<?php foreach ($balita_list as $b): ?>
						<tr>
							<td>
								<strong><a href="<?php echo site_url('balita/show/'.(int) $b['id']); ?>"><?php echo e($b['nama']); ?></a></strong><br>
								<span class="muted">NIK: <?php echo e(mask_nik($b['nik'])); ?></span>
								<?php if ( ! pg_bool($b['is_active'])): ?>
									<span class="badge badge-info">Nonaktif</span>
								<?php endif; ?>
							</td>
							<td>
								<?php echo $b['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?><br>
								<span class="muted"><?php echo e(format_tanggal_id($b['tanggal_lahir'])); ?></span>
							</td>
							<td>
								<?php echo e($b['nama_ibu_wali']); ?><br>
								<span class="muted"><?php echo e($b['no_kontak'] ?: '-'); ?></span>
							</td>
							<td>
								<?php echo e($b['posyandu_nama']); ?><br>
								<span class="muted"><?php echo e($b['kelurahan_nama'].', '.$b['kecamatan_nama']); ?></span>
							</td>
							<td>
								<?php if ( ! empty($b['last_tanggal'])): ?>
									<?php echo e(format_tanggal_id($b['last_tanggal'])); ?> (<?php echo e($b['last_umur_bulan']); ?> bln)<br>
									<span class="muted">BB <?php echo e($b['last_berat_kg']); ?> kg • TB <?php echo e($b['last_tinggi_cm']); ?> cm</span>
								<?php else: ?>
									<span class="muted">Belum pernah diukur</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty($b['last_prioritas'])): ?>
									<span class="<?php echo prioritas_badge_class($b['last_prioritas']); ?>"><?php echo e($b['last_prioritas']); ?></span>
								<?php else: ?>
									<span class="badge badge-info">Belum Diukur</span>
								<?php endif; ?>
							</td>
							<td style="white-space:nowrap;">
								<a class="btn btn-secondary btn-sm" href="<?php echo site_url('balita/show/'.(int) $b['id']); ?>">Profil</a>
								<?php if ( ! empty($can_input_measurement)): ?>
									<a class="btn btn-primary btn-sm" href="<?php echo site_url('pengukuran/create?balita_id='.(int) $b['id']); ?>">+ Ukur</a>
									<a class="btn btn-secondary btn-sm" href="<?php echo site_url('balita/edit/'.(int) $b['id']); ?>">Ubah</a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
