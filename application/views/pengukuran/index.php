<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header">
	<h1>Data Pengukuran Antropometri</h1>
	<?php if ( ! empty($can_input_measurement)): ?>
		<a class="btn btn-primary" href="<?php echo site_url('pengukuran/create'); ?>">+ Input Pengukuran</a>
	<?php endif; ?>
</div>

<section class="card">
	<form method="get" action="<?php echo site_url('pengukuran'); ?>">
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
				<label for="f-prio">Status Prioritas</label>
				<select id="f-prio" name="status_prioritas">
					<option value="">Semua</option>
					<option value="Kritis" <?php echo $filters['status_prioritas'] === 'Kritis' ? 'selected' : ''; ?>>Kritis</option>
					<option value="Perlu tindak lanjut" <?php echo $filters['status_prioritas'] === 'Perlu tindak lanjut' ? 'selected' : ''; ?>>Perlu tindak lanjut</option>
					<option value="Normal" <?php echo $filters['status_prioritas'] === 'Normal' ? 'selected' : ''; ?>>Normal</option>
				</select>
			</div>
			<div class="field">
				<label for="f-ver">Verifikasi</label>
				<select id="f-ver" name="is_verified">
					<option value="">Semua</option>
					<option value="1" <?php echo $filters['is_verified'] === '1' ? 'selected' : ''; ?>>Terverifikasi</option>
					<option value="0" <?php echo $filters['is_verified'] === '0' ? 'selected' : ''; ?>>Belum Verifikasi</option>
				</select>
			</div>
		</div>
		<div style="margin-top:0.75rem;display:flex;gap:0.5rem;">
			<button type="submit" class="btn btn-primary btn-sm">Filter</button>
			<a href="<?php echo site_url('pengukuran'); ?>" class="btn btn-secondary btn-sm">Reset</a>
		</div>
	</form>
</section>

<section class="card">
	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<th>Tanggal &amp; Balita</th>
					<th>Posyandu</th>
					<th>Hasil Ukur</th>
					<th>Z-Score (WAZ / HAZ / WHZ)</th>
					<th>Klasifikasi WHO</th>
					<th>Prioritas &amp; Verifikasi</th>
					<th>Aksi</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($pengukuran_list)): ?>
					<tr><td colspan="7" class="muted">Belum ada data pengukuran.</td></tr>
				<?php else: ?>
					<?php foreach ($pengukuran_list as $pg): ?>
						<tr>
							<td>
								<strong><?php echo e(format_tanggal_id($pg['tanggal_pengukuran'])); ?></strong><br>
								<a href="<?php echo site_url('balita/show/'.(int) $pg['balita_id']); ?>"><strong><?php echo e($pg['balita_nama']); ?></strong></a><br>
								<span class="muted"><?php echo $pg['jenis_kelamin'] === 'L' ? 'L' : 'P'; ?> • <?php echo e($pg['umur_bulan']); ?> bln</span>
							</td>
							<td>
								<?php echo e($pg['posyandu_nama']); ?><br>
								<span class="muted"><?php echo e($pg['kelurahan_nama']); ?></span>
							</td>
							<td>
								BB: <strong><?php echo e($pg['berat_kg']); ?> kg</strong><br>
								TB/PB: <strong><?php echo e($pg['tinggi_cm']); ?> cm</strong> (<?php echo e($pg['posisi_ukur']); ?>)<br>
								<span class="muted">Edema: <?php echo pg_bool($pg['edema_bilateral']) ? 'Ya' : 'Tidak'; ?></span>
							</td>
							<td>
								WAZ: <?php echo $pg['waz'] !== NULL ? e($pg['waz']) : '-'; ?><br>
								HAZ: <?php echo $pg['haz'] !== NULL ? e($pg['haz']) : '-'; ?><br>
								WHZ: <?php echo $pg['whz'] !== NULL ? e($pg['whz']) : '-'; ?>
							</td>
							<td>
								<div>BB/U: <?php echo e($pg['klasifikasi_bb_u']); ?></div>
								<div>TB/U: <?php echo e($pg['klasifikasi_tb_u']); ?></div>
								<div>BB/TB: <?php echo e($pg['klasifikasi_bb_tb']); ?></div>
							</td>
							<td>
								<span class="<?php echo prioritas_badge_class($pg['status_prioritas']); ?>"><?php echo e($pg['status_prioritas']); ?></span>
								<div style="margin-top:0.3rem;">
									<?php if (pg_bool($pg['is_verified'])): ?>
										<span class="badge badge-normal">Terverifikasi</span>
									<?php else: ?>
										<span class="badge badge-info">Belum Verifikasi</span>
									<?php endif; ?>
								</div>
								<div class="muted"><?php echo e($pg['petugas_nama']); ?></div>
							</td>
							<td style="white-space:nowrap;">
								<a class="btn btn-secondary btn-sm" href="<?php echo site_url('balita/show/'.(int) $pg['balita_id']); ?>">Profil</a>
								<?php if ( ! empty($can_verify_and_followup) && ! pg_bool($pg['is_verified'])): ?>
									<?php echo form_open('pengukuran/verify/'.(int) $pg['id'], array('style' => 'display:inline;')); ?>
										<button type="submit" class="btn btn-primary btn-sm">Verifikasi</button>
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
