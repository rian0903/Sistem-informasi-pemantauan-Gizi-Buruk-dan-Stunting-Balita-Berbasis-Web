<?php
declare(strict_types=1);

/**
 * GrowthStandardService
 *
 * Layanan perhitungan antropometri balita (0-59 bulan) berdasarkan
 * WHO Child Growth Standards (2006) menggunakan metode LMS dan interpolasi linear.
 *
 * Catatan klinis: Hasil perhitungan adalah alat skrining/pemantauan.
 * Keputusan klinis dan rujukan tetap dilakukan oleh tenaga kesehatan.
 */
class GrowthStandardService
{
	public const STANDARD_VERSION = 'WHO-CGS-2006';
	public const DAYS_PER_MONTH = 30.4375; // 365.25 / 12 sesuai konvensi WHO anthro
	public const MAX_AGE_MONTHS_EXCLUSIVE = 60.0;
	public const MAX_AGE_DAYS = 1826; // 0..1826 hari (< 60 bulan)
	public const LENGTH_HEIGHT_CUTOFF_DAYS = 731; // < 731 hari (0-23 bln) = L, >= 731 hari (24-59 bln) = H
	public const LENGTH_HEIGHT_ADJUSTMENT_CM = 0.7;

	/** @var callable(int, int): ?array{l:float,m:float,s:float} */
	private $wfaLookup;

	/** @var callable(int, int): ?array{l:float,m:float,s:float,measure_type:string} */
	private $lhfaLookup;

	/** @var callable(int, string, float): ?array{l:float,m:float,s:float} */
	private $wflWfhLookup;

	/**
	 * @param callable(int, int): ?array $wfaLookup       (sex 1|2, ageDays) => ['l'=>, 'm'=>, 's'=>]
	 * @param callable(int, int): ?array $lhfaLookup      (sex 1|2, ageDays) => ['l'=>, 'm'=>, 's'=>, 'measure_type'=>'L'|'H']
	 * @param callable(int, string, float): ?array $wflWfhLookup (sex 1|2, 'L'|'H', cm) => ['l'=>, 'm'=>, 's'=>]
	 */
	public function __construct(callable $wfaLookup, callable $lhfaLookup, callable $wflWfhLookup)
	{
		$this->wfaLookup = $wfaLookup;
		$this->lhfaLookup = $lhfaLookup;
		$this->wflWfhLookup = $wflWfhLookup;
	}

	/**
	 * Factory untuk membaca langsung dari berkas referensi resmi WHO di database/who/.
	 */
	public static function fromWhoTextDirectory(string $dir): self
	{
		$wfa = array(1 => array(), 2 => array());
		$lhfa = array(1 => array(), 2 => array());
		$wflWfh = array(
			1 => array('L' => array(), 'H' => array()),
			2 => array('L' => array(), 'H' => array()),
		);

		foreach (self::readTabFile($dir.DIRECTORY_SEPARATOR.'weianthro.txt') as $row)
		{
			$sex = (int) $row['sex'];
			$age = (int) $row['age'];
			$wfa[$sex][$age] = array(
				'l' => (float) $row['l'],
				'm' => (float) $row['m'],
				's' => (float) $row['s'],
			);
		}

		foreach (self::readTabFile($dir.DIRECTORY_SEPARATOR.'lenanthro.txt') as $row)
		{
			$sex = (int) $row['sex'];
			$age = (int) $row['age'];
			$lhfa[$sex][$age] = array(
				'l' => (float) $row['l'],
				'm' => (float) $row['m'],
				's' => (float) $row['s'],
				'measure_type' => strtoupper(trim($row['loh'])),
			);
		}

		foreach (self::readTabFile($dir.DIRECTORY_SEPARATOR.'wflanthro.txt') as $row)
		{
			$sex = (int) $row['sex'];
			$cmKey = self::formatCmKey((float) $row['length']);
			$wflWfh[$sex]['L'][$cmKey] = array(
				'l' => (float) $row['l'],
				'm' => (float) $row['m'],
				's' => (float) $row['s'],
			);
		}

		foreach (self::readTabFile($dir.DIRECTORY_SEPARATOR.'wfhanthro.txt') as $row)
		{
			$sex = (int) $row['sex'];
			$cmKey = self::formatCmKey((float) $row['height']);
			$wflWfh[$sex]['H'][$cmKey] = array(
				'l' => (float) $row['l'],
				'm' => (float) $row['m'],
				's' => (float) $row['s'],
			);
		}

		return new self(
			static function (int $sex, int $ageDays) use ($wfa): ?array {
				return $wfa[$sex][$ageDays] ?? null;
			},
			static function (int $sex, int $ageDays) use ($lhfa): ?array {
				return $lhfa[$sex][$ageDays] ?? null;
			},
			static function (int $sex, string $measureType, float $cm) use ($wflWfh): ?array {
				$key = self::formatCmKey($cm);
				return $wflWfh[$sex][$measureType][$key] ?? null;
			}
		);
	}

	/**
	 * Factory untuk tabel WHO di PostgreSQL melalui CI_DB atau koneksi PgSql\Connection.
	 */
	public static function fromCodeIgniterDb(object $db): self
	{
		$wfaStmtCache = array();
		$lhfaStmtCache = array();
		$whzStmtCache = array();

		$wfaLookup = static function (int $sex, int $ageDays) use ($db, &$wfaStmtCache): ?array {
			$cacheKey = $sex.':'.$ageDays;
			if (array_key_exists($cacheKey, $wfaStmtCache))
			{
				return $wfaStmtCache[$cacheKey];
			}
			$row = $db->select('l, m, s')
				->from('who_lms_wfa')
				->where('sex', $sex)
				->where('age_days', $ageDays)
				->limit(1)
				->get()
				->row_array();

			$result = $row ? array('l' => (float) $row['l'], 'm' => (float) $row['m'], 's' => (float) $row['s']) : null;
			$wfaStmtCache[$cacheKey] = $result;
			return $result;
		};

		$lhfaLookup = static function (int $sex, int $ageDays) use ($db, &$lhfaStmtCache): ?array {
			$cacheKey = $sex.':'.$ageDays;
			if (array_key_exists($cacheKey, $lhfaStmtCache))
			{
				return $lhfaStmtCache[$cacheKey];
			}
			$row = $db->select('l, m, s, measure_type')
				->from('who_lms_lhfa')
				->where('sex', $sex)
				->where('age_days', $ageDays)
				->limit(1)
				->get()
				->row_array();

			$result = $row ? array(
				'l' => (float) $row['l'],
				'm' => (float) $row['m'],
				's' => (float) $row['s'],
				'measure_type' => trim((string) $row['measure_type']),
			) : null;
			$lhfaStmtCache[$cacheKey] = $result;
			return $result;
		};

		$wflWfhLookup = static function (int $sex, string $measureType, float $cm) use ($db, &$whzStmtCache): ?array {
			$cmKey = self::formatCmKey($cm);
			$cacheKey = $sex.':'.$measureType.':'.$cmKey;
			if (array_key_exists($cacheKey, $whzStmtCache))
			{
				return $whzStmtCache[$cacheKey];
			}
			$row = $db->select('l, m, s')
				->from('who_lms_wfl_wfh')
				->where('sex', $sex)
				->where('measure_type', $measureType)
				->where('length_height_cm', $cmKey)
				->limit(1)
				->get()
				->row_array();

			$result = $row ? array('l' => (float) $row['l'], 'm' => (float) $row['m'], 's' => (float) $row['s']) : null;
			$whzStmtCache[$cacheKey] = $result;
			return $result;
		};

		return new self($wfaLookup, $lhfaLookup, $wflWfhLookup);
	}

	/**
	 * Hitung seluruh metrik antropometri dan klasifikasi status gizi.
	 *
	 * @param array{
	 *   jenis_kelamin: string,
	 *   tanggal_lahir: string,
	 *   tanggal_pengukuran: string,
	 *   berat_kg: float|int|string,
	 *   tinggi_cm: float|int|string,
	 *   posisi_ukur: string,
	 *   edema_bilateral?: bool|int|string
	 * } $input
	 *
	 * @return array{
	 *   umur_hari: int,
	 *   umur_bulan: float,
	 *   posisi_standar: string,
	 *   tinggi_standar_cm: float,
	 *   waz: ?float,
	 *   haz: ?float,
	 *   whz: ?float,
	 *   klasifikasi_bb_u: string,
	 *   klasifikasi_tb_u: string,
	 *   klasifikasi_bb_tb: string,
	 *   status_prioritas: string,
	 *   versi_standar: string,
	 *   peringatan: string[]
	 * }
	 */
	public function evaluate(array $input): array
	{
		$sex = $this->normalizeSex((string) ($input['jenis_kelamin'] ?? ''));
		$tglLahir = $this->parseDate((string) ($input['tanggal_lahir'] ?? ''), 'Tanggal lahir');
		$tglUkur = $this->parseDate((string) ($input['tanggal_pengukuran'] ?? ''), 'Tanggal pengukuran');

		if ($tglUkur < $tglLahir)
		{
			throw new InvalidArgumentException('Tanggal pengukuran tidak boleh sebelum tanggal lahir.');
		}

		$umurHari = (int) $tglLahir->diff($tglUkur)->days;
		$umurBulanExact = $umurHari / self::DAYS_PER_MONTH;

		if ($umurHari < 0 || $umurBulanExact >= self::MAX_AGE_MONTHS_EXCLUSIVE || $umurHari > self::MAX_AGE_DAYS)
		{
			throw new InvalidArgumentException('Usia balita harus berada pada rentang 0 hingga 59 bulan.');
		}

		$beratKg = (float) ($input['berat_kg'] ?? 0);
		$tinggiCm = (float) ($input['tinggi_cm'] ?? 0);
		if ($beratKg < 0.5 || $beratKg > 50.0)
		{
			throw new InvalidArgumentException('Berat badan harus berada di antara 0.5 kg dan 50.0 kg.');
		}
		if ($tinggiCm < 30.0 || $tinggiCm > 150.0)
		{
			throw new InvalidArgumentException('Panjang/tinggi badan harus berada di antara 30.0 cm dan 150.0 cm.');
		}

		$posisiUkur = strtolower(trim((string) ($input['posisi_ukur'] ?? '')));
		if (!in_array($posisiUkur, array('telentang', 'berdiri'), true))
		{
			throw new InvalidArgumentException('Posisi pengukuran harus telentang atau berdiri.');
		}

		$edema = $this->normalizeBool($input['edema_bilateral'] ?? false);

		$standardized = $this->standardizeLengthHeight($tinggiCm, $posisiUkur, $umurHari);
		$tinggiStandarCm = $standardized['tinggi_standar_cm'];
		$targetMeasureType = $standardized['measure_type']; // 'L' atau 'H'
		$peringatan = $standardized['peringatan'];

		// 1. HAZ (TB/U atau PB/U) tetap dihitung walau edema bilateral ada
		$lhfaLms = $this->lookupAgeBasedLms($this->lhfaLookup, $sex, (float) $umurHari);
		if ($lhfaLms === null)
		{
			throw new RuntimeException('Data referensi WHO TB/U tidak ditemukan untuk usia '.$umurHari.' hari.');
		}
		$haz = round($this->computeLmsZScore($tinggiStandarCm, $lhfaLms['l'], $lhfaLms['m'], $lhfaLms['s']), 2);

		// 2. WAZ (BB/U) & WHZ (BB/PB atau BB/TB)
		// Sesuai standar WHO, edema bilateral memengaruhi berat badan sehingga WAZ/WHZ tidak dinilai normal.
		$waz = null;
		$whz = null;

		if ($edema)
		{
			$peringatan[] = 'Edema bilateral terdeteksi: indikator BB/PB (WHZ) langsung diklasifikasikan sebagai Gizi Buruk / Wasting Berat.';
		}
		else
		{
			$wfaLms = $this->lookupAgeBasedLms($this->wfaLookup, $sex, (float) $umurHari);
			if ($wfaLms === null)
			{
				throw new RuntimeException('Data referensi WHO BB/U tidak ditemukan untuk usia '.$umurHari.' hari.');
			}
			$waz = round($this->computeLmsZScore($beratKg, $wfaLms['l'], $wfaLms['m'], $wfaLms['s']), 2);

			$whzLms = $this->lookupLengthHeightLms($sex, $targetMeasureType, $tinggiStandarCm);
			if ($whzLms !== null)
			{
				$whz = round($this->computeLmsZScore($beratKg, $whzLms['l'], $whzLms['m'], $whzLms['s']), 2);
			}
			else
			{
				$rangeText = $targetMeasureType === 'L' ? '45.0–110.0 cm' : '65.0–120.0 cm';
				$peringatan[] = 'Tinggi/panjang standar ('.$tinggiStandarCm.' cm) berada di luar rentang tabel WHO BB/PB-BB/TB ('.$rangeText.').';
			}
		}

		$klasifikasiBbU = $this->classifyWaz($waz, $edema);
		$klasifikasiTbU = $this->classifyHaz($haz);
		$klasifikasiBbTb = $this->classifyWhz($whz, $edema);
		$statusPrioritas = $this->determinePriority($klasifikasiBbU, $klasifikasiTbU, $klasifikasiBbTb, $edema);

		return array(
			'umur_hari' => $umurHari,
			'umur_bulan' => round($umurBulanExact, 2),
			'posisi_standar' => $targetMeasureType === 'L' ? 'telentang' : 'berdiri',
			'tinggi_standar_cm' => $tinggiStandarCm,
			'waz' => $waz,
			'haz' => $haz,
			'whz' => $whz,
			'klasifikasi_bb_u' => $klasifikasiBbU,
			'klasifikasi_tb_u' => $klasifikasiTbU,
			'klasifikasi_bb_tb' => $klasifikasiBbTb,
			'status_prioritas' => $statusPrioritas,
			'versi_standar' => self::STANDARD_VERSION,
			'peringatan' => $peringatan,
		);
	}

	/**
	 * Rumus LMS WHO:
	 * - jika L != 0: z = (((nilai / M) ^ L) - 1) / (L * S)
	 * - jika L == 0: z = ln(nilai / M) / S
	 */
	public function computeLmsZScore(float $value, float $l, float $m, float $s): float
	{
		if ($value <= 0 || $m <= 0 || $s <= 0)
		{
			throw new InvalidArgumentException('Nilai pengukuran, M, dan S harus lebih besar dari 0.');
		}

		if (abs($l) < 1e-12)
		{
			return log($value / $m) / $s;
		}

		return (pow($value / $m, $l) - 1.0) / ($l * $s);
	}

	/**
	 * Konversi panjang badan (telentang) <-> tinggi badan (berdiri) sesuai aturan WHO:
	 * - Usia < 731 hari (0-23 bulan): standar adalah panjang badan (telentang / L).
	 *   Jika diukur berdiri, ditambah 0.7 cm.
	 * - Usia >= 731 hari (24-59 bulan): standar adalah tinggi badan (berdiri / H).
	 *   Jika diukur telentang, dikurangi 0.7 cm.
	 *
	 * @return array{tinggi_standar_cm: float, measure_type: string, posisi_standar: string, peringatan: string[]}
	 */
	public function standardizeLengthHeight(float $tinggiCm, string $posisiUkur, int $umurHari): array
	{
		$peringatan = array();
		if ($umurHari < self::LENGTH_HEIGHT_CUTOFF_DAYS)
		{
			$measureType = 'L';
			$posisiStandar = 'telentang';
			if ($posisiUkur === 'berdiri')
			{
				$standar = round($tinggiCm + self::LENGTH_HEIGHT_ADJUSTMENT_CM, 2);
				$peringatan[] = 'Anak < 24 bulan diukur berdiri: dilakukan penyesuaian WHO +0.7 cm ke panjang badan standar.';
			}
			else
			{
				$standar = round($tinggiCm, 2);
			}
		}
		else
		{
			$measureType = 'H';
			$posisiStandar = 'berdiri';
			if ($posisiUkur === 'telentang')
			{
				$standar = round($tinggiCm - self::LENGTH_HEIGHT_ADJUSTMENT_CM, 2);
				$peringatan[] = 'Anak >= 24 bulan diukur telentang: dilakukan penyesuaian WHO -0.7 cm ke tinggi badan standar.';
			}
			else
			{
				$standar = round($tinggiCm, 2);
			}
		}

		return array(
			'tinggi_standar_cm' => $standar,
			'measure_type' => $measureType,
			'posisi_standar' => $posisiStandar,
			'peringatan' => $peringatan,
		);
	}

	/**
	 * Interpolasi linear untuk parameter LMS berbasis usia (hari).
	 *
	 * @return ?array{l:float,m:float,s:float}
	 */
	public function lookupAgeBasedLms(callable $lookup, int $sex, float $ageDays): ?array
	{
		$low = (int) floor($ageDays);
		$upp = (int) ceil($ageDays);

		$lowRow = $lookup($sex, $low);
		if ($lowRow === null)
		{
			return null;
		}
		if ($low === $upp)
		{
			return $lowRow;
		}

		$uppRow = $lookup($sex, $upp);
		if ($uppRow === null)
		{
			return $lowRow;
		}

		$fraction = $ageDays - $low;
		return $this->interpolateLms($lowRow, $uppRow, $fraction);
	}

	/**
	 * Interpolasi linear untuk tabel BB/PB dan BB/TB yang berskala 0.1 cm.
	 *
	 * @return ?array{l:float,m:float,s:float}
	 */
	public function lookupLengthHeightLms(int $sex, string $measureType, float $cm): ?array
	{
		$minCm = $measureType === 'L' ? 45.0 : 65.0;
		$maxCm = $measureType === 'L' ? 110.0 : 120.0;

		if ($cm < $minCm || $cm > $maxCm)
		{
			return null;
		}

		// Hindari kesalahan presisi floating-point pada kelipatan 0.1 cm
		$scaled = round($cm * 10.0, 6);
		$lowInt = (int) floor($scaled);
		$uppInt = (int) ceil($scaled);

		$lowCm = $lowInt / 10.0;
		$uppCm = $uppInt / 10.0;

		$lowRow = ($this->wflWfhLookup)($sex, $measureType, $lowCm);
		if ($lowRow === null)
		{
			return null;
		}
		if ($lowInt === $uppInt)
		{
			return $lowRow;
		}

		$uppRow = ($this->wflWfhLookup)($sex, $measureType, $uppCm);
		if ($uppRow === null)
		{
			return null;
		}

		$fraction = ($cm - $lowCm) / 0.1;
		return $this->interpolateLms($lowRow, $uppRow, $fraction);
	}

	public function classifyHaz(float $haz): string
	{
		if ($haz < -3.0)
		{
			return 'Stunting Berat';
		}
		if ($haz < -2.0)
		{
			return 'Stunting';
		}
		return 'Normal';
	}

	public function classifyWhz(?float $whz, bool $edemaBilateral): string
	{
		if ($edemaBilateral || ($whz !== null && $whz < -3.0))
		{
			return 'Gizi Buruk / Wasting Berat';
		}
		if ($whz === null)
		{
			return 'Di Luar Rentang WHO';
		}
		if ($whz < -2.0)
		{
			return 'Gizi Kurang / Wasting';
		}
		return 'Normal';
	}

	public function classifyWaz(?float $waz, bool $edemaBilateral): string
	{
		if ($edemaBilateral || $waz === null)
		{
			return 'Tidak Dinilai (Edema)';
		}
		if ($waz < -3.0)
		{
			return 'Berat Badan Sangat Kurang';
		}
		if ($waz < -2.0)
		{
			return 'Berat Badan Kurang';
		}
		return 'Normal';
	}

	public function determinePriority(string $klasifikasiBbU, string $klasifikasiTbU, string $klasifikasiBbTb, bool $edemaBilateral): string
	{
		if (
			$edemaBilateral
			|| $klasifikasiBbTb === 'Gizi Buruk / Wasting Berat'
			|| $klasifikasiTbU === 'Stunting Berat'
		)
		{
			return 'Kritis';
		}

		if (
			$klasifikasiTbU === 'Stunting'
			|| $klasifikasiBbTb === 'Gizi Kurang / Wasting'
			|| $klasifikasiBbU === 'Berat Badan Kurang'
			|| $klasifikasiBbU === 'Berat Badan Sangat Kurang'
		)
		{
			return 'Perlu tindak lanjut';
		}

		return 'Normal';
	}

	/**
	 * @param array{l:float,m:float,s:float} $low
	 * @param array{l:float,m:float,s:float} $upp
	 * @return array{l:float,m:float,s:float}
	 */
	private function interpolateLms(array $low, array $upp, float $fraction): array
	{
		return array(
			'l' => $low['l'] + $fraction * ($upp['l'] - $low['l']),
			'm' => $low['m'] + $fraction * ($upp['m'] - $low['m']),
			's' => $low['s'] + $fraction * ($upp['s'] - $low['s']),
		);
	}

	private function normalizeSex(string $sex): int
	{
		$s = strtoupper(trim($sex));
		if ($s === 'L' || $s === '1' || $s === 'M')
		{
			return 1;
		}
		if ($s === 'P' || $s === '2' || $s === 'F')
		{
			return 2;
		}
		throw new InvalidArgumentException('Jenis kelamin harus L (Laki-laki) atau P (Perempuan).');
	}

	private function parseDate(string $dateStr, string $label): DateTimeImmutable
	{
		$dateStr = trim($dateStr);
		$dt = DateTimeImmutable::createFromFormat('!Y-m-d', $dateStr);
		$errors = DateTimeImmutable::getLastErrors();
		if ($dt === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)))
		{
			throw new InvalidArgumentException($label.' tidak valid (gunakan format YYYY-MM-DD).');
		}
		return $dt;
	}

	private function normalizeBool($val): bool
	{
		if (is_bool($val))
		{
			return $val;
		}
		if (is_int($val))
		{
			return $val === 1;
		}
		$str = strtolower(trim((string) $val));
		return in_array($str, array('1', 'true', 't', 'ya', 'y', 'yes', 'on'), true);
	}

	public static function formatCmKey(float $cm): string
	{
		return number_format($cm, 1, '.', '');
	}

	/**
	 * @return array<int, array<string, string>>
	 */
	private static function readTabFile(string $path): array
	{
		if (!is_file($path) || !is_readable($path))
		{
			throw new RuntimeException('Berkas WHO tidak ditemukan: '.$path);
		}
		$handle = fopen($path, 'r');
		if ($handle === false)
		{
			throw new RuntimeException('Gagal membuka berkas WHO: '.$path);
		}

		$header = fgetcsv($handle, 0, "\t");
		if ($header === false)
		{
			fclose($handle);
			return array();
		}
		$header = array_map('trim', $header);

		$rows = array();
		while (($line = fgetcsv($handle, 0, "\t")) !== false)
		{
			if (count($line) !== count($header))
			{
				continue;
			}
			$rows[] = array_combine($header, array_map('trim', $line));
		}
		fclose($handle);
		return $rows;
	}
}
