<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/application/services/GrowthStandardService.php';

$whoDir = dirname(__DIR__).'/database/who';
$service = GrowthStandardService::fromWhoTextDirectory($whoDir);

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
	global $passed, $failed;
	if ($cond)
	{
		$passed++;
	}
	else
	{
		$failed++;
		fwrite(STDERR, "FAIL: {$label}\n");
	}
}

function assertApprox(float $actual, float $expected, float $eps, string $label): void
{
	assertTrue(abs($actual - $expected) <= $eps, "{$label} (got {$actual}, expected {$expected})");
}

// 1. Formula LMS L != 0 dan L == 0
assertApprox($service->computeLmsZScore(10.0, 0.0, 10.0, 0.1), 0.0, 1e-9, 'LMS L=0 median');
assertApprox($service->computeLmsZScore(10.0 * exp(0.2), 0.0, 10.0, 0.1), 2.0, 1e-9, 'LMS L=0 z=+2');
assertApprox($service->computeLmsZScore(3.3464, 0.3487, 3.3464, 0.14602), 0.0, 1e-9, 'LMS L!=0 median');

// 2. Anak baru lahir laki-laki tepat pada median WHO (day 0: M_wfa=3.3464, M_lhfa=49.8842; length 49.9 M=3.310)
$resMedian = $service->evaluate(array(
	'jenis_kelamin' => 'L',
	'tanggal_lahir' => '2026-01-01',
	'tanggal_pengukuran' => '2026-01-01',
	'berat_kg' => 3.35,
	'tinggi_cm' => 49.9,
	'posisi_ukur' => 'telentang',
	'edema_bilateral' => false,
));
assertTrue($resMedian['umur_hari'] === 0, 'Umur 0 hari');
assertTrue($resMedian['umur_bulan'] === 0.0, 'Umur 0.0 bulan');
assertApprox((float) $resMedian['waz'], 0.0, 0.05, 'WAZ bayi baru lahir mendekati 0');
assertApprox((float) $resMedian['haz'], 0.0, 0.05, 'HAZ bayi baru lahir mendekati 0');
assertTrue($resMedian['klasifikasi_bb_u'] === 'Normal', 'Klasifikasi BB/U Normal');
assertTrue($resMedian['klasifikasi_tb_u'] === 'Normal', 'Klasifikasi TB/U Normal');
assertTrue($resMedian['klasifikasi_bb_tb'] === 'Normal', 'Klasifikasi BB/TB Normal');
assertTrue($resMedian['status_prioritas'] === 'Normal', 'Status prioritas Normal');
assertTrue($resMedian['versi_standar'] === 'WHO-CGS-2006', 'Versi standar tercatat');

// 3. Konversi panjang <-> tinggi badan 0.7 cm sesuai WHO
// Usia < 731 hari diukur berdiri -> +0.7 cm
$resUnder2Stand = $service->evaluate(array(
	'jenis_kelamin' => 'P',
	'tanggal_lahir' => '2025-01-01',
	'tanggal_pengukuran' => '2026-06-01', // ~516 hari (< 731)
	'berat_kg' => 9.8,
	'tinggi_cm' => 78.0,
	'posisi_ukur' => 'berdiri',
	'edema_bilateral' => false,
));
assertApprox($resUnder2Stand['tinggi_standar_cm'], 78.7, 0.01, 'Anak < 24 bln diukur berdiri +0.7 cm');
assertTrue($resUnder2Stand['posisi_standar'] === 'telentang', 'Posisi standar < 24 bln adalah telentang');

// Usia >= 731 hari diukur telentang -> -0.7 cm
$resOver2Lie = $service->evaluate(array(
	'jenis_kelamin' => 'L',
	'tanggal_lahir' => '2023-01-01',
	'tanggal_pengukuran' => '2026-01-01', // 1096 hari (>= 731)
	'berat_kg' => 14.3,
	'tinggi_cm' => 96.8,
	'posisi_ukur' => 'telentang',
	'edema_bilateral' => false,
));
assertApprox($resOver2Lie['tinggi_standar_cm'], 96.1, 0.01, 'Anak >= 24 bln diukur telentang -0.7 cm');
assertTrue($resOver2Lie['posisi_standar'] === 'berdiri', 'Posisi standar >= 24 bln adalah berdiri');

// 4. Interpolasi linear WHZ pada panjang badan 75.05 cm (antara 75.0 dan 75.1)
$lms750 = $service->lookupLengthHeightLms(1, 'L', 75.0);
$lms751 = $service->lookupLengthHeightLms(1, 'L', 75.1);
$lms7505 = $service->lookupLengthHeightLms(1, 'L', 75.05);
assertTrue($lms750 !== null && $lms751 !== null && $lms7505 !== null, 'Lookup WHZ 75.0/75.05/75.1 berhasil');
if ($lms750 && $lms751 && $lms7505)
{
	assertApprox($lms7505['m'], ($lms750['m'] + $lms751['m']) / 2.0, 1e-7, 'Interpolasi M pada 75.05 cm');
}

// 5. Deteksi Stunting Berat & Gizi Buruk
$resStuntingBerat = $service->evaluate(array(
	'jenis_kelamin' => 'L',
	'tanggal_lahir' => '2024-01-01',
	'tanggal_pengukuran' => '2026-01-01', // 731 hari (24 bln)
	'berat_kg' => 11.5,
	'tinggi_cm' => 76.0, // sangat pendek untuk 24 bln (M ~ 87.1 cm)
	'posisi_ukur' => 'berdiri',
	'edema_bilateral' => false,
));
assertTrue((float) $resStuntingBerat['haz'] < -3.0, 'HAZ < -3 terdeteksi');
assertTrue($resStuntingBerat['klasifikasi_tb_u'] === 'Stunting Berat', 'Klasifikasi Stunting Berat');
assertTrue($resStuntingBerat['status_prioritas'] === 'Kritis', 'Status prioritas Kritis untuk Stunting Berat');

// 6. Edema bilateral otomatis Gizi Buruk / Kritis walau berat normal
$resEdema = $service->evaluate(array(
	'jenis_kelamin' => 'P',
	'tanggal_lahir' => '2025-01-01',
	'tanggal_pengukuran' => '2026-01-01',
	'berat_kg' => 9.0,
	'tinggi_cm' => 74.0,
	'posisi_ukur' => 'telentang',
	'edema_bilateral' => true,
));
assertTrue($resEdema['klasifikasi_bb_tb'] === 'Gizi Buruk / Wasting Berat', 'Edema bilateral => Gizi Buruk / Wasting Berat');
assertTrue($resEdema['status_prioritas'] === 'Kritis', 'Edema bilateral => Kritis');
assertTrue($resEdema['waz'] === null && $resEdema['whz'] === null, 'Edema bilateral menonaktifkan skor WAZ/WHZ');

// 7. Boundary klasifikasi
assertTrue($service->classifyHaz(-3.01) === 'Stunting Berat', 'HAZ -3.01 => Stunting Berat');
assertTrue($service->classifyHaz(-3.00) === 'Stunting', 'HAZ -3.00 => Stunting');
assertTrue($service->classifyHaz(-2.01) === 'Stunting', 'HAZ -2.01 => Stunting');
assertTrue($service->classifyHaz(-2.00) === 'Normal', 'HAZ -2.00 => Normal');
assertTrue($service->classifyWhz(-3.01, false) === 'Gizi Buruk / Wasting Berat', 'WHZ -3.01 => Gizi Buruk');
assertTrue($service->classifyWhz(-2.50, false) === 'Gizi Kurang / Wasting', 'WHZ -2.50 => Gizi Kurang');
assertTrue($service->classifyWaz(-3.01, false) === 'Berat Badan Sangat Kurang', 'WAZ -3.01 => BB Sangat Kurang');
assertTrue($service->classifyWaz(-2.50, false) === 'Berat Badan Kurang', 'WAZ -2.50 => BB Kurang');

// 8. Validasi tanggal dan usia >= 60 bulan
$caughtFuture = false;
try
{
	$service->evaluate(array(
		'jenis_kelamin' => 'L',
		'tanggal_lahir' => '2026-05-01',
		'tanggal_pengukuran' => '2026-01-01',
		'berat_kg' => 5.0,
		'tinggi_cm' => 60.0,
		'posisi_ukur' => 'telentang',
	));
}
catch (InvalidArgumentException $e)
{
	$caughtFuture = true;
}
assertTrue($caughtFuture, 'Menolak tanggal pengukuran sebelum tanggal lahir');

$caughtOverAge = false;
try
{
	$service->evaluate(array(
		'jenis_kelamin' => 'L',
		'tanggal_lahir' => '2020-01-01',
		'tanggal_pengukuran' => '2025-01-02', // > 60 bulan (> 1826 hari)
		'berat_kg' => 18.0,
		'tinggi_cm' => 110.0,
		'posisi_ukur' => 'berdiri',
	));
}
catch (InvalidArgumentException $e)
{
	$caughtOverAge = true;
}
assertTrue($caughtOverAge, 'Menolak usia >= 60 bulan');

echo "GrowthStandardServiceTest: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
