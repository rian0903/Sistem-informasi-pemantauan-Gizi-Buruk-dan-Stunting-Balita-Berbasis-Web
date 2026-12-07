<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Masuk | Medis</title></head>
<body>
	<h1>Medis</h1><h2>Masuk Petugas</h2>
	<?php if ($this->session->flashdata('error')): ?><p role="alert"><?php echo html_escape($this->session->flashdata('error')); ?></p><?php endif; ?>
	<?php echo form_open('auth/login'); ?>
		<p><label>Username<br><input name="username" type="text" autocomplete="username" required autofocus></label></p>
		<p><label>Password<br><input name="password" type="password" autocomplete="current-password" required></label></p>
		<button type="submit">Masuk</button>
	<?php echo form_close(); ?>
</body></html>
