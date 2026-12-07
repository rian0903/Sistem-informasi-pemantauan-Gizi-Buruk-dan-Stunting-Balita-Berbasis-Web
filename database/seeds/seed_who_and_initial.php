<?php
declare(strict_types=1);

/**
 * Script migrasi & seed resmi untuk Sistem Pemantauan Gizi Buruk dan Stunting Balita.
 *
 * Cara pakai:
 *   php database/seeds/seed_who_and_initial.php
 *   php database/seeds/seed_who_and_initial.php --who-only
 */

if (PHP_SAPI !== 'cli')
{
	fwrite(STDERR, "Script ini hanya dapat dijalankan lewat CLI.\n");
	exit(1);
}

$rootDir = dirname(__DIR__, 2);
require_once $rootDir.'/application/services/GrowthStandardService.php';

function loadDotEnv(string $envPath): void
{
	if (!is_file($envPath) || !is_readable($envPath))
	{
		throw new RuntimeException('.env tidak ditemukan di '.$envPath);
	}
	foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line)
	{
		$line = trim($line);
		if ($line === '' || $line[0] === '#' || strpos($line, '=') === false)
		{
			continue;
		}
		[$key, $value] = explode('=', $line, 2);
		$key = trim($key);
		$value = trim($value);
		if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
			(str_starts_with($value, "'") && str_ends_with($value, "'")))
		{
			$value = substr($value, 1, -1);
		}
		if ($key !== '')
		{
			putenv($key.'='.$value);
			$_ENV[$key] = $value;
		}
	}
}

function connectNeonPg(): PgSql\Connection
{
	$host = (string) (getenv('DB_HOST') ?: '');
	$port = (string) (getenv('DB_PORT') ?: '5432');
	$name = (string) (getenv('DB_NAME') ?: 'neondb');
	$user = (string) (getenv('DB_USER') ?: '');
	$pass = (string) (getenv('DB_PASSWORD') ?: '');
	$sslmode = (string) (getenv('DB_SSLMODE') ?: 'require');
	$options = (string) (getenv('DB_OPTIONS') ?: '');

	if ($options !== '')
	{
		$options = urldecode($options);
	}
	elseif (preg_match('/^([^.]+?)(?:-pooler)?\..+\.neon\.tech$/i', $host, $m))
	{
		$options = 'endpoint='.$m[1];
	}

	$parts = array(
		'host='.$host,
		'port='.$port,
		'dbname='.$name,
		'user='.$user,
		"password='".str_replace("'", "\\'", $pass)."'",
		'sslmode='.$sslmode,
	);
	if ($options !== '')
	{
		$parts[] = "options='".str_replace("'", "\\'", $options)."'";
	}

	$conn = @pg_connect(implode(' ', $parts));
	if (!$conn)
	{
		$err = error_get_last();
		throw new RuntimeException('Gagal konek ke Neon PostgreSQL: '.($err['message'] ?? 'unknown'));
	}
	return $conn;
}

function execSqlOrFail(PgSql\Connection $conn, string $sql, string $label): void
{
	$res = @pg_query($conn, $sql);
	if ($res === false)
	{
		throw new RuntimeException($label.' gagal: '.pg_last_error($conn));
	}
}

function queryParamsOrFail(PgSql\Connection $conn, string $sql, array $params, string $label)
{
	$res = @pg_query_params($conn, $sql, $params);
	if ($res === false)
	{
		throw new RuntimeException($label.' gagal: '.pg_last_error($conn));
	}
	return $res;
}

function readTabRows(string $path): array
{
	$handle = fopen($path, 'r');
	if ($handle === false)
	{
		throw new RuntimeException('Gagal membuka '.$path);
	}
	$header = array_map('trim', fgetcsv($handle, 0, "\t"));
	$rows = array();
	while (($line = fgetcsv($handle, 0, "\t")) !== false)
	{
		if (count($line) === count($header))
		{
			$rows[] = array_combine($header, array_map('trim', $line));
		}
	}
	fclose($handle);
	return $rows;
}

function batchUpsert(PgSql\Connection $conn, string $table, array $cols, array $rows, string $conflictTarget, array $updateCols, int $chunkSize = 500): int
{
	$total = 0;
	foreach (array_chunk($rows, $chunkSize) as $chunk)
	{
		$valuesSql = array();
		foreach ($chunk as $r)
		{
			$escaped = array();
			foreach ($r as $v)
			{
				if ($v === null)
				{
					$escaped[] = 'NULL';
				}
				elseif (is_int($v) || is_float($v))
				{
					$escaped[] = (string) $v;
				}
				else
				{
					$escaped[] = "'".pg_escape_string($conn, (string) $v)."'";
				}
			}
			$valuesSql[] = '('.implode(',', $escaped).')';
		}

		$updateSql = array();
		foreach ($updateCols as $uc)
		{
			$updateSql[] = $uc.' = EXCLUDED.'.$uc;
		}

		$sql = sprintf(
			'INSERT INTO public.%s (%s) VALUES %s ON CONFLICT (%s) DO UPDATE SET %s',
			$table,
			implode(', ', $cols),
			implode(",\n", $valuesSql),
			$conflictTarget,
			implode(', ', $updateSql)
		);
		execSqlOrFail($conn, $sql, 'Batch upsert '.$table);
		$total += count($chunk);
	}
	return $total;
}

loadDotEnv($rootDir.'/.env');
$conn = connectNeonPg();
$whoOnly = in_array('--who-only', $argv, true);

echo "1. Menjalankan migrasi 001_stunting_schema.sql...\n";
$migrationSql = file_get_contents($rootDir.'/database/migrations/001_stunting_schema.sql');
execSqlOrFail($conn, $migrationSql, 'Migrasi skema');
echo "   Migrasi selesai.\n";

echo "2. Mengimpor tabel referensi resmi WHO (WHO-CGS-2006)...\n";
$whoDir = $rootDir.'/database/who';
$ver = GrowthStandardService::STANDARD_VERSION;

$wfaRows = array();
foreach (readTabRows($whoDir.'/weianthro.txt') as $r)
{
	$wfaRows[] = array((int) $r['sex'], (int) $r['age'], (float) $r['l'], (float) $r['m'], (float) $r['s'], $ver);
}
$nWfa = batchUpsert($conn, 'who_lms_wfa', array('sex', 'age_days', 'l', 'm', 's', 'versi_standar'), $wfaRows, 'sex, age_days', array('l', 'm', 's', 'versi_standar'));

$lhfaRows = array();
foreach (readTabRows($whoDir.'/lenanthro.txt') as $r)
{
	$lhfaRows[] = array((int) $r['sex'], (int) $r['age'], strtoupper($r['loh']), (float) $r['l'], (float) $r['m'], (float) $r['s'], $ver);
}
$nLhfa = batchUpsert($conn, 'who_lms_lhfa', array('sex', 'age_days', 'measure_type', 'l', 'm', 's', 'versi_standar'), $lhfaRows, 'sex, age_days', array('measure_type', 'l', 'm', 's', 'versi_standar'));

$whzRows = array();
foreach (readTabRows($whoDir.'/wflanthro.txt') as $r)
{
	$whzRows[] = array((int) $r['sex'], 'L', (float) $r['length'], (float) $r['l'], (float) $r['m'], (float) $r['s'], $ver);
}
foreach (readTabRows($whoDir.'/wfhanthro.txt') as $r)
{
	$whzRows[] = array((int) $r['sex'], 'H', (float) $r['height'], (float) $r['l'], (float) $r['m'], (float) $r['s'], $ver);
}
$nWhz = batchUpsert($conn, 'who_lms_wfl_wfh', array('sex', 'measure_type', 'length_height_cm', 'l', 'm', 's', 'versi_standar'), $whzRows, 'sex, measure_type, length_height_cm', array('l', 'm', 's', 'versi_standar'));

echo "   WHO LMS terimpor: WFA={$nWfa}, LHFA={$nLhfa}, WFL/WFH={$nWhz}.\n";

echo "3. Seed roles & akun awal...\n";
$roles = array(
	array('admin', 'Admin', 'Kelola pengguna, wilayah, master posyandu, dan seluruh data.'),
	array('kader', 'Kader/Posyandu', 'Kelola balita dan input pengukuran pada posyandu yang ditugaskan.'),
	array('petugas_gizi', 'Petugas Gizi/Puskesmas', 'Verifikasi hasil, mencatat tindak lanjut, melihat dashboard dan laporan seluruh wilayah.'),
	array('pimpinan', 'Pimpinan', 'Akses read-only dashboard dan laporan.'),
);
$roleIds = array();
foreach ($roles as [$kode, $nama, $desk])
{
	$res = queryParamsOrFail(
		$conn,
		'INSERT INTO public.roles (kode, nama, deskripsi) VALUES ($1, $2, $3)
		 ON CONFLICT (kode) DO UPDATE SET nama = EXCLUDED.nama, deskripsi = EXCLUDED.deskripsi
		 RETURNING id',
		array($kode, $nama, $desk),
		'Seed role '.$kode
	);
	$roleIds[$kode] = (int) pg_fetch_result($res, 0, 0);
}

$upsertUser = static function (PgSql\Connection $conn, string $username, string $plainPassword, string $namaLengkap, string $jabatan, ?string $noHp = null): int {
	$existing = queryParamsOrFail($conn, 'SELECT id FROM public.users WHERE username = $1', array($username), 'Cek user '.$username);
	if (pg_num_rows($existing) > 0)
	{
		return (int) pg_fetch_result($existing, 0, 0);
	}
	$hash = password_hash($plainPassword, PASSWORD_BCRYPT);
	$res = queryParamsOrFail(
		$conn,
		'INSERT INTO public.users (username, password_hash, nama_lengkap, jabatan, no_hp, is_active)
		 VALUES ($1, $2, $3, $4, $5, TRUE) RETURNING id',
		array($username, $hash, $namaLengkap, $jabatan, $noHp),
		'Insert user '.$username
	);
	return (int) pg_fetch_result($res, 0, 0);
};

$adminId = $upsertUser($conn, 'admin', 'admin123', 'Administrator Sistem', 'Admin Dinas Kesehatan', '081200000001');
queryParamsOrFail(
	$conn,
	'INSERT INTO public.user_roles (user_id, role_id, posyandu_id, created_by)
	 VALUES ($1, $2, NULL, $1) ON CONFLICT (user_id, role_id) WHERE posyandu_id IS NULL DO NOTHING',
	array($adminId, $roleIds['admin']),
	'Assign role admin'
);

if ($whoOnly)
{
	echo "Selesai (--who-only). Login awal: admin / admin123\n";
	exit(0);
}

echo "4. Seed data demo wilayah, posyandu, pengguna, balita, pengukuran, dan tindak lanjut...\n";

// Kecamatan
$kecIds = array();
foreach (array(array('KEC-01', 'Kecamatan Sukamaju'), array('KEC-02', 'Kecamatan Harapan Jaya')) as [$kode, $nama])
{
	$res = queryParamsOrFail(
		$conn,
		'INSERT INTO public.kecamatan (kode, nama, created_by) VALUES ($1, $2, $3)
		 ON CONFLICT (kode) DO UPDATE SET nama = EXCLUDED.nama RETURNING id',
		array($kode, $nama, $adminId),
		'Seed kecamatan '.$kode
	);
	$kecIds[$kode] = (int) pg_fetch_result($res, 0, 0);
}

// Kelurahan/Desa
$kelData = array(
	array('KEL-01', $kecIds['KEC-01'], 'Kelurahan Mekar Sari', 'Kelurahan'),
	array('KEL-02', $kecIds['KEC-01'], 'Desa Cempaka', 'Desa'),
	array('KEL-03', $kecIds['KEC-02'], 'Kelurahan Harapan Baru', 'Kelurahan'),
);
$kelIds = array();
foreach ($kelData as [$kode, $kecId, $nama, $jenis])
{
	$res = queryParamsOrFail(
		$conn,
		'INSERT INTO public.kelurahan (kode, kecamatan_id, nama, jenis, created_by) VALUES ($1, $2, $3, $4, $5)
		 ON CONFLICT (kode) DO UPDATE SET nama = EXCLUDED.nama, jenis = EXCLUDED.jenis RETURNING id',
		array($kode, $kecId, $nama, $jenis, $adminId),
		'Seed kelurahan '.$kode
	);
	$kelIds[$kode] = (int) pg_fetch_result($res, 0, 0);
}

// Posyandu
$posData = array(
	array('POS-01', $kelIds['KEL-01'], 'Posyandu Melati 1', 'Jl. Melati No. 12', 'RW 01', 'Ibu Siti Aminah', '081211110001'),
	array('POS-02', $kelIds['KEL-01'], 'Posyandu Melati 2', 'Jl. Kenanga No. 5', 'RW 03', 'Ibu Ratna Sari', '081211110002'),
	array('POS-03', $kelIds['KEL-02'], 'Posyandu Anggrek', 'Dusun Krajan RT 02', 'RW 02', 'Ibu Dewi Lestari', '081211110003'),
	array('POS-04', $kelIds['KEL-03'], 'Posyandu Mawar', 'Jl. Mawar Raya No. 8', 'RW 04', 'Ibu Nurhayati', '081211110004'),
);
$posIds = array();
foreach ($posData as [$kode, $kelId, $nama, $alamat, $rw, $ketua, $hp])
{
	$res = queryParamsOrFail(
		$conn,
		'INSERT INTO public.posyandu (kode, kelurahan_id, nama, alamat, rw, ketua_kader, no_kontak, is_active, created_by)
		 VALUES ($1, $2, $3, $4, $5, $6, $7, TRUE, $8)
		 ON CONFLICT (kode) DO UPDATE SET nama = EXCLUDED.nama, alamat = EXCLUDED.alamat RETURNING id',
		array($kode, $kelId, $nama, $alamat, $rw, $ketua, $hp, $adminId),
		'Seed posyandu '.$kode
	);
	$posIds[$kode] = (int) pg_fetch_result($res, 0, 0);
}

// Pengguna demo untuk 3 role lainnya
$kaderId = $upsertUser($conn, 'kader1', 'kader123', 'Siti Aminah', 'Kader Posyandu Melati', '081211110001');
$giziId = $upsertUser($conn, 'gizi1', 'gizi123', 'dr. Nadia Putri, S.Gz', 'Petugas Gizi Puskesmas', '081222220001');
$pimpinanId = $upsertUser($conn, 'pimpinan1', 'pimpinan123', 'H. Budi Santoso, SKM', 'Kepala Puskesmas', '081233330001');

foreach (array($posIds['POS-01'], $posIds['POS-02']) as $pId)
{
	queryParamsOrFail(
		$conn,
		'INSERT INTO public.user_roles (user_id, role_id, posyandu_id, created_by)
		 VALUES ($1, $2, $3, $4) ON CONFLICT (user_id, role_id, posyandu_id) DO NOTHING',
		array($kaderId, $roleIds['kader'], $pId, $adminId),
		'Assign kader posyandu'
	);
}
queryParamsOrFail(
	$conn,
	'INSERT INTO public.user_roles (user_id, role_id, posyandu_id, created_by)
	 VALUES ($1, $2, NULL, $3) ON CONFLICT (user_id, role_id) WHERE posyandu_id IS NULL DO NOTHING',
	array($giziId, $roleIds['petugas_gizi'], $adminId),
	'Assign petugas_gizi'
);
queryParamsOrFail(
	$conn,
	'INSERT INTO public.user_roles (user_id, role_id, posyandu_id, created_by)
	 VALUES ($1, $2, NULL, $3) ON CONFLICT (user_id, role_id) WHERE posyandu_id IS NULL DO NOTHING',
	array($pimpinanId, $roleIds['pimpinan'], $adminId),
	'Assign pimpinan'
);

// Data balita demo (menggunakan tanggal relatif terhadap hari ini agar selalu 0-59 bulan)
$today = new DateTimeImmutable('today');
$monthsAgo = static fn (int $m): string => $today->modify("-{$m} months")->format('Y-m-d');
$daysAgo = static fn (int $d): string => $today->modify("-{$d} days")->format('Y-m-d');

$balitaSeeds = array(
	// [nik, nik_ortu, nama, jk, tgl_lahir, ibu, hp, alamat, pos_kode]
	array('3201010101240001', '3201015001950001', 'Alya Ramadhani', 'P', $monthsAgo(18), 'Rina Kartika', '081300001001', 'Jl. Melati No. 3', 'POS-01'),
	array('3201010202240002', '3201015202930002', 'Bima Pratama', 'L', $monthsAgo(28), 'Wati Susanti', '081300001002', 'Jl. Melati No. 9', 'POS-01'),
	array('3201010303250003', '3201015303940003', 'Citra Kirana', 'P', $monthsAgo(10), 'Lina Marlina', '081300001003', 'Jl. Kenanga No. 14', 'POS-02'),
	array(null, '3201015404960004', 'Daffa Alfarizi', 'L', $monthsAgo(32), 'Yuni Astuti', '081300001004', 'Jl. Kenanga No. 21', 'POS-02'),
	array('3201010505230005', '3201015505920005', 'Eka Saputra', 'L', $monthsAgo(40), 'Sri Wahyuni', '081300001005', 'Dusun Krajan RT 03', 'POS-03'),
	array('3201010606250006', '3201015606970006', 'Fathia Zahra', 'P', $monthsAgo(14), 'Maya Indah', '081300001006', 'Dusun Krajan RT 05', 'POS-03'),
	array('3201010707240007', '3201015707910007', 'Gilang Ramadhan', 'L', $monthsAgo(22), 'Neni Kurnia', '081300001007', 'Jl. Mawar No. 18', 'POS-04'),
	array('3201010808230008', '3201015808950008', 'Hana Safira', 'P', $monthsAgo(36), 'Tuti Alawiyah', '081300001008', 'Jl. Mawar No. 25', 'POS-04'),
);

$balitaMap = array();
foreach ($balitaSeeds as [$nik, $nikOrtu, $nama, $jk, $tglLahir, $ibu, $hp, $alamat, $posKode])
{
	$existing = queryParamsOrFail(
		$conn,
		'SELECT id, tanggal_lahir, jenis_kelamin, posyandu_id FROM public.balita WHERE nama = $1 AND nik_orang_tua = $2 LIMIT 1',
		array($nama, $nikOrtu),
		'Cek balita '.$nama
	);
	if (pg_num_rows($existing) > 0)
	{
		$row = pg_fetch_assoc($existing);
		$balitaMap[$nama] = array(
			'id' => (int) $row['id'],
			'tanggal_lahir' => $row['tanggal_lahir'],
			'jenis_kelamin' => $row['jenis_kelamin'],
			'posyandu_id' => (int) $row['posyandu_id'],
		);
		continue;
	}
	$res = queryParamsOrFail(
		$conn,
		'INSERT INTO public.balita (nik, nik_orang_tua, nama, jenis_kelamin, tanggal_lahir, nama_ibu_wali, no_kontak, alamat, posyandu_id, is_active, created_by)
		 VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, TRUE, $10) RETURNING id',
		array($nik, $nikOrtu, $nama, $jk, $tglLahir, $ibu, $hp, $alamat, $posIds[$posKode], $adminId),
		'Insert balita '.$nama
	);
	$balitaMap[$nama] = array(
		'id' => (int) pg_fetch_result($res, 0, 0),
		'tanggal_lahir' => $tglLahir,
		'jenis_kelamin' => $jk,
		'posyandu_id' => $posIds[$posKode],
	);
}

$growthService = GrowthStandardService::fromWhoTextDirectory($whoDir);

// Pengukuran berkala (untuk tren grafik 3 bulan + kasus prioritas)
$measurementSeeds = array(
	// Alya (18 bln P): pertumbuhan normal
	array('Alya Ramadhani', $daysAgo(65), 9.6, 78.5, 'telentang', 14.2, false, 'Kondisi baik', $kaderId, true),
	array('Alya Ramadhani', $daysAgo(35), 9.9, 79.8, 'telentang', 14.4, false, 'Aktif dan nafsu makan baik', $kaderId, true),
	array('Alya Ramadhani', $daysAgo(5), 10.3, 81.0, 'telentang', 14.6, false, 'Sesuai kurva normal', $kaderId, true),

	// Bima (28 bln L): Stunting Berat (HAZ < -3) & belum ditindaklanjuti
	array('Bima Pratama', $daysAgo(62), 10.4, 78.5, 'berdiri', 13.0, false, 'Tinggi badan sangat pendek untuk usia', $kaderId, true),
	array('Bima Pratama', $daysAgo(32), 10.5, 79.0, 'berdiri', 13.1, false, 'Pertambahan tinggi lambat', $kaderId, true),
	array('Bima Pratama', $daysAgo(4), 10.6, 79.2, 'berdiri', 13.1, false, 'Perlu intervensi gizi & rujukan puskesmas', $kaderId, false),

	// Citra (10 bln P): Wasting / Gizi Kurang
	array('Citra Kirana', $daysAgo(38), 6.8, 70.5, 'telentang', 12.1, false, 'Berat turun pasca diare', $kaderId, true),
	array('Citra Kirana', $daysAgo(8), 6.6, 71.2, 'telentang', 11.8, false, 'Perlu PMT pemulihan dan konseling MP-ASI', $kaderId, true),

	// Daffa (32 bln L): Gizi Buruk / Wasting Berat & Edema, belum selesai tindak lanjut
	array('Daffa Alfarizi', $daysAgo(40), 9.3, 89.0, 'berdiri', 11.0, false, 'Berat sangat kurang untuk tinggi badan', $kaderId, true),
	array('Daffa Alfarizi', $daysAgo(3), 9.0, 89.2, 'berdiri', 10.8, true, 'Terlihat edema pada kedua punggung kaki', $kaderId, false),

	// Eka (40 bln L): Stunting sedang, terakhir ditimbang > 35 hari lalu (masuk daftar >30 hari tidak ditimbang)
	array('Eka Saputra', $daysAgo(70), 12.0, 88.5, 'berdiri', 13.8, false, 'Pemantauan rutin', $adminId, true),
	array('Eka Saputra', $daysAgo(38), 12.1, 88.8, 'berdiri', 13.8, false, 'Belum datang penimbangan bulan ini', $adminId, true),

	// Fathia (14 bln P): Berat badan kurang
	array('Fathia Zahra', $daysAgo(34), 7.5, 75.5, 'telentang', 13.0, false, 'Nafsu makan berkurang', $adminId, true),
	array('Fathia Zahra', $daysAgo(6), 7.6, 76.2, 'telentang', 13.1, false, 'Pantau asupan protein hewani', $adminId, true),

	// Gilang (22 bln L): Normal
	array('Gilang Ramadhan', $daysAgo(33), 11.4, 84.5, 'telentang', 14.8, false, 'Pertumbuhan baik', $adminId, true),
	array('Gilang Ramadhan', $daysAgo(7), 11.7, 85.6, 'telentang', 15.0, false, 'Normal', $adminId, true),

	// Hana (36 bln P): Stunting, ditimbang > 42 hari lalu
	array('Hana Safira', $daysAgo(45), 11.8, 86.2, 'berdiri', 13.4, false, 'Perlu kunjungan ulang karena absen > 30 hari', $adminId, true),
);

$latestMeasurementByChild = array();
foreach ($measurementSeeds as [$nama, $tglUkur, $bb, $tb, $posisi, $lila, $edema, $catatan, $petugas, $verified])
{
	$b = $balitaMap[$nama];
	$exists = queryParamsOrFail(
		$conn,
		'SELECT id FROM public.pengukuran WHERE balita_id = $1 AND tanggal_pengukuran = $2',
		array($b['id'], $tglUkur),
		'Cek pengukuran '.$nama.' '.$tglUkur
	);
	if (pg_num_rows($exists) > 0)
	{
		$latestMeasurementByChild[$nama] = (int) pg_fetch_result($exists, 0, 0);
		continue;
	}

	$calc = $growthService->evaluate(array(
		'jenis_kelamin' => $b['jenis_kelamin'],
		'tanggal_lahir' => $b['tanggal_lahir'],
		'tanggal_pengukuran' => $tglUkur,
		'berat_kg' => $bb,
		'tinggi_cm' => $tb,
		'posisi_ukur' => $posisi,
		'edema_bilateral' => $edema,
	));

	$res = queryParamsOrFail(
		$conn,
		'INSERT INTO public.pengukuran (
			balita_id, posyandu_id, tanggal_pengukuran, berat_kg, tinggi_cm, posisi_ukur,
			tinggi_standar_cm, lila_cm, edema_bilateral, catatan,
			umur_hari, umur_bulan, waz, haz, whz,
			klasifikasi_bb_u, klasifikasi_tb_u, klasifikasi_bb_tb, status_prioritas, versi_standar,
			is_verified, verified_by, verified_at, petugas_id, created_by
		) VALUES (
			$1, $2, $3, $4, $5, $6,
			$7, $8, $9, $10,
			$11, $12, $13, $14, $15,
			$16, $17, $18, $19, $20,
			$21, $22, $23, $24, $24
		) RETURNING id',
		array(
			$b['id'], $b['posyandu_id'], $tglUkur, $bb, $tb, $posisi,
			$calc['tinggi_standar_cm'], $lila, $edema ? 't' : 'f', $catatan,
			$calc['umur_hari'], $calc['umur_bulan'], $calc['waz'], $calc['haz'], $calc['whz'],
			$calc['klasifikasi_bb_u'], $calc['klasifikasi_tb_u'], $calc['klasifikasi_bb_tb'], $calc['status_prioritas'], $calc['versi_standar'],
			$verified ? 't' : 'f', $verified ? $giziId : null, $verified ? date('c') : null, $petugas,
		),
		'Insert pengukuran '.$nama.' '.$tglUkur
	);
	$latestMeasurementByChild[$nama] = (int) pg_fetch_result($res, 0, 0);
}

// Tindak lanjut untuk sebagian kasus (sebagian lain sengaja dibiarkan belum ditindaklanjuti untuk daftar prioritas)
$tlCountRes = execSqlOrFail($conn, 'SELECT COUNT(*) FROM public.tindak_lanjut', 'Hitung tindak_lanjut');
$tlRes = pg_query($conn, 'SELECT COUNT(*) FROM public.tindak_lanjut');
if ((int) pg_fetch_result($tlRes, 0, 0) === 0)
{
	$tlSeeds = array(
		array('Citra Kirana', 'PMT', 'Pemberian PMT pemulihan 14 hari dan konseling MP-ASI tinggi protein.', $daysAgo(6), $daysAgo(-8), false),
		array('Eka Saputra', 'Konseling', 'Edukasi pola makan seimbang kepada ibu balita.', $daysAgo(36), $daysAgo(-5), true),
	);
	foreach ($tlSeeds as [$nama, $jenis, $catatan, $tglTindakan, $tglKontrol, $selesai])
	{
		if (!isset($latestMeasurementByChild[$nama]))
		{
			continue;
		}
		queryParamsOrFail(
			$conn,
			'INSERT INTO public.tindak_lanjut (
				pengukuran_id, balita_id, jenis_tindakan, catatan, tanggal_tindakan,
				tanggal_kontrol, status_selesai, tanggal_selesai, petugas_id, created_by
			) VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $9)',
			array(
				$latestMeasurementByChild[$nama],
				$balitaMap[$nama]['id'],
				$jenis,
				$catatan,
				$tglTindakan,
				$tglKontrol,
				$selesai ? 't' : 'f',
				$selesai ? $tglTindakan : null,
				$giziId,
			),
			'Seed tindak lanjut '.$nama
		);
	}
}

echo "Seed selesai!\n";
echo "Akun demo:\n";
echo "  - Admin        : admin / admin123\n";
echo "  - Kader        : kader1 / kader123 (Posyandu Melati 1 & 2)\n";
echo "  - Petugas Gizi : gizi1 / gizi123\n";
echo "  - Pimpinan     : pimpinan1 / pimpinan123\n";
