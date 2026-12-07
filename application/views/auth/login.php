<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Masuk | Sistem Pemantauan Gizi Buruk &amp; Stunting Balita</title>
	<style>
		:root {
			--bg: #f1f5f9;
			--surface: #ffffff;
			--primary: #0f766e;
			--primary-dark: #115e59;
			--text: #0f172a;
			--muted: #475569;
			--border: #cbd5e1;
			--danger-bg: #fee2e2;
			--danger-text: #991b1b;
		}
		* { box-sizing: border-box; }
		body {
			margin: 0;
			font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
			background: linear-gradient(135deg, #ecfdf5 0%, #f1f5f9 55%, #e0f2fe 100%);
			color: var(--text);
			min-height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 1.5rem;
		}
		.login-card {
			width: 100%;
			max-width: 440px;
			background: var(--surface);
			border: 1px solid var(--border);
			border-radius: 14px;
			padding: 2rem;
			box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
		}
		.brand {
			display: flex;
			align-items: center;
			gap: 0.75rem;
			margin-bottom: 1.25rem;
		}
		.brand-badge {
			width: 44px;
			height: 44px;
			border-radius: 10px;
			background: var(--primary);
			color: #fff;
			font-weight: 700;
			display: grid;
			place-items: center;
			font-size: 1.1rem;
			flex-shrink: 0;
		}
		h1 { font-size: 1.15rem; margin: 0; line-height: 1.3; }
		.subtitle { font-size: 0.875rem; color: var(--muted); margin: 0.2rem 0 0; }
		.alert {
			background: var(--danger-bg);
			color: var(--danger-text);
			border: 1px solid #fecaca;
			padding: 0.75rem 0.9rem;
			border-radius: 8px;
			font-size: 0.9rem;
			margin-bottom: 1rem;
		}
		label {
			display: block;
			font-weight: 600;
			font-size: 0.9rem;
			margin-bottom: 0.35rem;
		}
		input[type="text"], input[type="password"] {
			width: 100%;
			padding: 0.65rem 0.8rem;
			border: 1px solid var(--border);
			border-radius: 8px;
			font-size: 1rem;
			margin-bottom: 1rem;
		}
		input:focus-visible, button:focus-visible {
			outline: 3px solid #14b8a6;
			outline-offset: 2px;
		}
		button {
			width: 100%;
			padding: 0.75rem 1rem;
			border: 0;
			border-radius: 8px;
			background: var(--primary);
			color: #fff;
			font-size: 1rem;
			font-weight: 600;
			cursor: pointer;
		}
		button:hover { background: var(--primary-dark); }
		.note {
			margin-top: 1.25rem;
			padding-top: 1rem;
			border-top: 1px solid #e2e8f0;
			font-size: 0.82rem;
			color: var(--muted);
			line-height: 1.45;
		}
	</style>
</head>
<body>
	<main class="login-card" aria-labelledby="login-title">
		<div class="brand">
			<div class="brand-badge" aria-hidden="true">SG</div>
			<div>
				<h1 id="login-title">Sistem Pemantauan Gizi Buruk &amp; Stunting Balita</h1>
				<p class="subtitle">Posyandu &amp; Puskesmas • Standar WHO 0–59 Bulan</p>
			</div>
		</div>

		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert" role="alert"><?php echo e($this->session->flashdata('error')); ?></div>
		<?php endif; ?>

		<?php echo form_open('auth/login'); ?>
			<div>
				<label for="username">Username</label>
				<input id="username" name="username" type="text" autocomplete="username" required autofocus>
			</div>
			<div>
				<label for="password">Kata Sandi</label>
				<input id="password" name="password" type="password" autocomplete="current-password" required>
			</div>
			<button type="submit">Masuk ke Sistem</button>
		<?php echo form_close(); ?>

		<div class="note">
			Gunakan akun yang diberikan oleh Admin Posyandu/Puskesmas. Semua aktivitas dicatat dalam log audit sistem.
		</div>
	</main>
</body>
</html>
