<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo e($page_title ?? 'Sistem Pemantauan Gizi'); ?> | SiGizi Balita</title>
	<style>
		:root {
			--bg: #f1f5f9;
			--surface: #ffffff;
			--primary: #0f766e;
			--primary-dark: #115e59;
			--primary-soft: #ccfbf1;
			--text: #0f172a;
			--muted: #475569;
			--border: #cbd5e1;
			--border-light: #e2e8f0;
			--danger-bg: #fee2e2;
			--danger-text: #991b1b;
			--warn-bg: #fef3c7;
			--warn-text: #92400e;
			--ok-bg: #d1fae5;
			--ok-text: #065f46;
			--info-bg: #e0f2fe;
			--info-text: #075985;
		}
		* { box-sizing: border-box; }
		body {
			margin: 0;
			font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
			background: var(--bg);
			color: var(--text);
			line-height: 1.5;
		}
		a { color: var(--primary-dark); }
		a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
			outline: 3px solid #14b8a6;
			outline-offset: 2px;
		}
		.skip-link {
			position: absolute;
			left: -9999px;
			top: 0;
			background: var(--primary);
			color: #fff;
			padding: 0.5rem 1rem;
			z-index: 1000;
		}
		.skip-link:focus { left: 0.5rem; top: 0.5rem; }
		.topbar {
			background: var(--primary);
			color: #fff;
			padding: 0.75rem 1.25rem;
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 0.75rem;
		}
		.brand-wrap { display: flex; align-items: center; gap: 0.65rem; }
		.brand-logo {
			background: rgba(255,255,255,0.18);
			border-radius: 8px;
			padding: 0.35rem 0.55rem;
			font-weight: 700;
			font-size: 0.95rem;
		}
		.brand-title { font-weight: 700; font-size: 1rem; color: #fff; text-decoration: none; }
		.user-bar { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; font-size: 0.875rem; }
		.role-pill {
			background: rgba(255,255,255,0.2);
			padding: 0.2rem 0.6rem;
			border-radius: 999px;
			font-size: 0.78rem;
			font-weight: 600;
		}
		.btn-logout {
			background: rgba(255,255,255,0.15);
			border: 1px solid rgba(255,255,255,0.35);
			color: #fff;
			padding: 0.35rem 0.7rem;
			border-radius: 6px;
			cursor: pointer;
			font-size: 0.85rem;
		}
		.btn-logout:hover { background: rgba(255,255,255,0.25); }
		.navbar {
			background: var(--surface);
			border-bottom: 1px solid var(--border);
			padding: 0.4rem 1.25rem;
			display: flex;
			flex-wrap: wrap;
			gap: 0.35rem;
		}
		.nav-link {
			text-decoration: none;
			color: var(--muted);
			font-weight: 600;
			font-size: 0.9rem;
			padding: 0.45rem 0.75rem;
			border-radius: 6px;
		}
		.nav-link:hover { background: #f1f5f9; color: var(--text); }
		.nav-link.active { background: var(--primary-soft); color: var(--primary-dark); }
		.container {
			max-width: 1280px;
			margin: 0 auto;
			padding: 1.25rem;
		}
		.page-header {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 0.75rem;
			margin-bottom: 1rem;
		}
		.page-header h1 { margin: 0; font-size: 1.4rem; }
		.card {
			background: var(--surface);
			border: 1px solid var(--border-light);
			border-radius: 10px;
			padding: 1.1rem 1.2rem;
			margin-bottom: 1rem;
			box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
		}
		.card h2 { margin: 0 0 0.75rem; font-size: 1.05rem; }
		.grid-kpi {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
			gap: 0.75rem;
			margin-bottom: 1rem;
		}
		.kpi-card {
			background: var(--surface);
			border: 1px solid var(--border-light);
			border-radius: 10px;
			padding: 0.9rem 1rem;
		}
		.kpi-label { font-size: 0.8rem; color: var(--muted); font-weight: 600; }
		.kpi-value { font-size: 1.65rem; font-weight: 700; margin-top: 0.25rem; }
		.kpi-danger { border-left: 4px solid #dc2626; }
		.kpi-warn { border-left: 4px solid #d97706; }
		.kpi-ok { border-left: 4px solid #059669; }
		.kpi-info { border-left: 4px solid #0284c7; }
		.grid-2 {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
			gap: 1rem;
		}
		.form-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
			gap: 0.85rem;
		}
		.field label {
			display: block;
			font-weight: 600;
			font-size: 0.85rem;
			margin-bottom: 0.25rem;
		}
		.field input, .field select, .field textarea {
			width: 100%;
			padding: 0.5rem 0.65rem;
			border: 1px solid var(--border);
			border-radius: 6px;
			font-size: 0.92rem;
			font-family: inherit;
			background: #fff;
		}
		.btn {
			display: inline-block;
			padding: 0.5rem 0.9rem;
			border-radius: 6px;
			border: 1px solid transparent;
			font-weight: 600;
			font-size: 0.88rem;
			cursor: pointer;
			text-decoration: none;
		}
		.btn-primary { background: var(--primary); color: #fff; }
		.btn-primary:hover { background: var(--primary-dark); }
		.btn-secondary { background: #fff; border-color: var(--border); color: var(--text); }
		.btn-secondary:hover { background: #f8fafc; }
		.btn-sm { padding: 0.3rem 0.6rem; font-size: 0.8rem; }
		.table-wrap { overflow-x: auto; }
		table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
		th, td {
			text-align: left;
			padding: 0.55rem 0.65rem;
			border-bottom: 1px solid var(--border-light);
			vertical-align: top;
		}
		th { background: #f8fafc; font-weight: 700; color: var(--muted); white-space: nowrap; }
		.badge {
			display: inline-block;
			padding: 0.15rem 0.55rem;
			border-radius: 999px;
			font-size: 0.76rem;
			font-weight: 700;
			white-space: nowrap;
		}
		.badge-kritis { background: var(--danger-bg); color: var(--danger-text); }
		.badge-waspada { background: var(--warn-bg); color: var(--warn-text); }
		.badge-normal { background: var(--ok-bg); color: var(--ok-text); }
		.badge-info { background: var(--info-bg); color: var(--info-text); }
		.alert {
			padding: 0.75rem 1rem;
			border-radius: 8px;
			margin-bottom: 1rem;
			font-size: 0.9rem;
			border: 1px solid transparent;
		}
		.alert-error { background: var(--danger-bg); color: var(--danger-text); border-color: #fecaca; }
		.alert-success { background: var(--ok-bg); color: var(--ok-text); border-color: #a7f3d0; }
		.alert-warning { background: var(--warn-bg); color: var(--warn-text); border-color: #fde68a; }
		.disclaimer-bar {
			background: #fffbeb;
			border: 1px solid #fde68a;
			color: #78350f;
			padding: 0.6rem 0.9rem;
			border-radius: 8px;
			font-size: 0.84rem;
			margin-bottom: 1rem;
		}
		.muted { color: var(--muted); font-size: 0.84rem; }
		.chart-box { position: relative; min-height: 260px; }
		@media print {
			.topbar, .navbar, .no-print { display: none !important; }
			body { background: #fff; }
			.card { box-shadow: none; border-color: #94a3b8; }
		}
	</style>
	<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body>
	<a class="skip-link" href="#main-content">Lewati ke konten utama</a>
	<header class="topbar">
		<div class="brand-wrap">
			<span class="brand-logo" aria-hidden="true">SiGizi</span>
			<a class="brand-title" href="<?php echo site_url('dashboard'); ?>">Pemantauan Gizi Buruk &amp; Stunting Balita</a>
		</div>
		<div class="user-bar">
			<span><?php echo e($current_user['nama_lengkap'] ?? ''); ?></span>
			<span class="role-pill"><?php echo e(implode(', ', $current_user['role_names'] ?? array())); ?></span>
			<?php if ( ! empty($current_user['posyandu_names'])): ?>
				<span class="role-pill"><?php echo e(implode(', ', $current_user['posyandu_names'])); ?></span>
			<?php endif; ?>
			<?php echo form_open('auth/logout', array('style' => 'display:inline;margin:0;')); ?>
				<button type="submit" class="btn-logout">Keluar</button>
			<?php echo form_close(); ?>
		</div>
	</header>

	<nav class="navbar" aria-label="Navigasi Utama">
		<?php $active = $active_nav ?? ''; ?>
		<a class="nav-link <?php echo $active === 'dashboard' ? 'active' : ''; ?>" href="<?php echo site_url('dashboard'); ?>">Dashboard</a>
		<a class="nav-link <?php echo $active === 'balita' ? 'active' : ''; ?>" href="<?php echo site_url('balita'); ?>">Data Balita</a>
		<a class="nav-link <?php echo $active === 'pengukuran' ? 'active' : ''; ?>" href="<?php echo site_url('pengukuran'); ?>">Pengukuran</a>
		<a class="nav-link <?php echo $active === 'tindak_lanjut' ? 'active' : ''; ?>" href="<?php echo site_url('tindak_lanjut'); ?>">Tindak Lanjut</a>
		<a class="nav-link <?php echo $active === 'laporan' ? 'active' : ''; ?>" href="<?php echo site_url('laporan'); ?>">Laporan</a>
		<?php if ( ! empty($can_manage_master)): ?>
			<a class="nav-link <?php echo $active === 'wilayah' ? 'active' : ''; ?>" href="<?php echo site_url('master/wilayah'); ?>">Wilayah</a>
			<a class="nav-link <?php echo $active === 'posyandu' ? 'active' : ''; ?>" href="<?php echo site_url('master/posyandu'); ?>">Posyandu</a>
			<a class="nav-link <?php echo $active === 'users' ? 'active' : ''; ?>" href="<?php echo site_url('master/users'); ?>">Pengguna</a>
			<a class="nav-link <?php echo $active === 'audit_logs' ? 'active' : ''; ?>" href="<?php echo site_url('master/audit_logs'); ?>">Log Audit</a>
		<?php endif; ?>
	</nav>

	<main id="main-content" class="container">
		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-error" role="alert"><?php echo e($this->session->flashdata('error')); ?></div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('success')): ?>
			<div class="alert alert-success" role="status"><?php echo e($this->session->flashdata('success')); ?></div>
		<?php endif; ?>

		<div class="disclaimer-bar" role="note">
			<strong>Catatan Skrining WHO:</strong> Hasil perhitungan antropometri (WHO Child Growth Standards 2006) merupakan alat skrining dan pemantauan. Keputusan klinis, diagnosis, dan rujukan tetap dilakukan oleh tenaga kesehatan.
		</div>
