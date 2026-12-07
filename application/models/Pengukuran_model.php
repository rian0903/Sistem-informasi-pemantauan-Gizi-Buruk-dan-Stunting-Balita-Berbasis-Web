<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengukuran_model extends CI_Model
{
	public function exists_for_date(int $balitaId, string $tanggalPengukuran, ?int $excludeId = NULL): bool
	{
		$sql = 'SELECT COUNT(*) AS cnt FROM public.pengukuran WHERE balita_id = ? AND tanggal_pengukuran = ?';
		$params = array($balitaId, $tanggalPengukuran);
		if ($excludeId !== NULL && $excludeId > 0)
		{
			$sql .= ' AND id != ?';
			$params[] = $excludeId;
		}
		$row = $this->db->query($sql, $params)->row_array();
		return ((int) ($row['cnt'] ?? 0)) > 0;
	}

	public function create(array $data): int
	{
		$res = $this->db->query(
			'INSERT INTO public.pengukuran (
				balita_id, posyandu_id, tanggal_pengukuran, berat_kg, tinggi_cm, posisi_ukur,
				tinggi_standar_cm, lila_cm, edema_bilateral, catatan,
				umur_hari, umur_bulan, waz, haz, whz,
				klasifikasi_bb_u, klasifikasi_tb_u, klasifikasi_bb_tb, status_prioritas, versi_standar,
				is_verified, petugas_id, created_by
			) VALUES (
				?, ?, ?, ?, ?, ?,
				?, ?, ?, ?,
				?, ?, ?, ?, ?,
				?, ?, ?, ?, ?,
				FALSE, ?, ?
			) RETURNING id',
			array(
				(int) $data['balita_id'],
				(int) $data['posyandu_id'],
				$data['tanggal_pengukuran'],
				$data['berat_kg'],
				$data['tinggi_cm'],
				$data['posisi_ukur'],
				$data['tinggi_standar_cm'],
				$data['lila_cm'],
				$data['edema_bilateral'] ? 't' : 'f',
				$data['catatan'],
				(int) $data['umur_hari'],
				$data['umur_bulan'],
				$data['waz'],
				$data['haz'],
				$data['whz'],
				$data['klasifikasi_bb_u'],
				$data['klasifikasi_tb_u'],
				$data['klasifikasi_bb_tb'],
				$data['status_prioritas'],
				$data['versi_standar'],
				(int) $data['petugas_id'],
				(int) $data['petugas_id'],
			)
		);
		return (int) $res->row_array()['id'];
	}

	public function find_by_id(int $id): ?array
	{
		$sql = '
			SELECT pg.*, b.nama AS balita_nama, b.jenis_kelamin, b.tanggal_lahir,
				b.nama_ibu_wali, p.nama AS posyandu_nama,
				kl.nama AS kelurahan_nama, kc.nama AS kecamatan_nama,
				u.nama_lengkap AS petugas_nama, uv.nama_lengkap AS verifier_nama
			FROM public.pengukuran pg
			JOIN public.balita b ON b.id = pg.balita_id
			JOIN public.posyandu p ON p.id = pg.posyandu_id
			JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
			JOIN public.kecamatan kc ON kc.id = kl.kecamatan_id
			JOIN public.users u ON u.id = pg.petugas_id
			LEFT JOIN public.users uv ON uv.id = pg.verified_by
			WHERE pg.id = ?
			LIMIT 1
		';
		$row = $this->db->query($sql, array($id))->row_array();
		return $row ?: NULL;
	}

	public function verify(int $id, int $verifierId): void
	{
		$this->db->query(
			'UPDATE public.pengukuran SET is_verified = TRUE, verified_by = ?, verified_at = NOW() WHERE id = ?',
			array($verifierId, $id)
		);
	}

	public function list_by_balita(int $balitaId): array
	{
		$sql = '
			SELECT pg.*, u.nama_lengkap AS petugas_nama, uv.nama_lengkap AS verifier_nama,
				(SELECT COUNT(*) FROM public.tindak_lanjut tl WHERE tl.pengukuran_id = pg.id) AS jumlah_tindak_lanjut,
				(SELECT COUNT(*) FROM public.tindak_lanjut tl WHERE tl.pengukuran_id = pg.id AND tl.status_selesai = TRUE) AS jumlah_selesai
			FROM public.pengukuran pg
			JOIN public.users u ON u.id = pg.petugas_id
			LEFT JOIN public.users uv ON uv.id = pg.verified_by
			WHERE pg.balita_id = ?
			ORDER BY pg.tanggal_pengukuran ASC, pg.id ASC
		';
		return $this->db->query($sql, array($balitaId))->result_array();
	}

	public function list_recent(array $filters = array(), ?array $scopedPosyanduIds = NULL, int $limit = 150): array
	{
		if ($scopedPosyanduIds !== NULL && empty($scopedPosyanduIds))
		{
			return array();
		}

		$sql = '
			SELECT pg.*, b.nama AS balita_nama, b.jenis_kelamin, b.nik,
				p.nama AS posyandu_nama, kl.nama AS kelurahan_nama, kc.nama AS kecamatan_nama,
				u.nama_lengkap AS petugas_nama, uv.nama_lengkap AS verifier_nama,
				(SELECT COUNT(*) FROM public.tindak_lanjut tl WHERE tl.pengukuran_id = pg.id) AS jumlah_tindak_lanjut
			FROM public.pengukuran pg
			JOIN public.balita b ON b.id = pg.balita_id
			JOIN public.posyandu p ON p.id = pg.posyandu_id
			JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
			JOIN public.kecamatan kc ON kc.id = kl.kecamatan_id
			JOIN public.users u ON u.id = pg.petugas_id
			LEFT JOIN public.users uv ON uv.id = pg.verified_by
			WHERE 1=1
		';
		$params = array();
		$this->appendFilterSql($sql, $params, $filters, $scopedPosyanduIds, TRUE);

		if ( ! empty($filters['status_prioritas']))
		{
			$sql .= ' AND pg.status_prioritas = ?';
			$params[] = $filters['status_prioritas'];
		}
		if (isset($filters['is_verified']) && $filters['is_verified'] !== '')
		{
			$sql .= ' AND pg.is_verified = ?';
			$params[] = ($filters['is_verified'] === '1') ? 't' : 'f';
		}

		$sql .= ' ORDER BY pg.tanggal_pengukuran DESC, pg.id DESC LIMIT '.(int) $limit;
		return $this->db->query($sql, $params)->result_array();
	}

	public function get_dashboard_data(array $filters = array(), ?array $scopedPosyanduIds = NULL): array
	{
		$empty = array(
			'summary' => array(
				'total_balita' => 0,
				'pengukuran_bulan_ini' => 0,
				'normal' => 0,
				'stunting' => 0,
				'stunting_berat' => 0,
				'wasting' => 0,
				'gizi_buruk' => 0,
				'berat_kurang' => 0,
			),
			'prioritas' => array(),
			'tren_bulanan' => array(),
			'per_posyandu' => array(),
			'per_wilayah' => array(),
		);

		if ($scopedPosyanduIds !== NULL && empty($scopedPosyanduIds))
		{
			return $empty;
		}

		// 1. Total balita aktif sesuai filter wilayah/posyandu/jenis_kelamin
		$bSql = '
			SELECT COUNT(*) AS total_balita
			FROM public.balita b
			JOIN public.posyandu p ON p.id = b.posyandu_id
			JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
			WHERE b.is_active = TRUE
		';
		$bParams = array();
		$this->appendBalitaScopeSql($bSql, $bParams, $filters, $scopedPosyanduIds);
		$totalBalita = (int) ($this->db->query($bSql, $bParams)->row_array()['total_balita'] ?? 0);

		// 2. Jumlah pengukuran bulan ini
		$mSql = "
			SELECT COUNT(*) AS cnt
			FROM public.pengukuran pg
			JOIN public.balita b ON b.id = pg.balita_id
			JOIN public.posyandu p ON p.id = pg.posyandu_id
			JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
			WHERE DATE_TRUNC('month', pg.tanggal_pengukuran) = DATE_TRUNC('month', CURRENT_DATE)
		";
		$mParams = array();
		$this->appendFilterSql($mSql, $mParams, $filters, $scopedPosyanduIds, FALSE);
		$pengukuranBulanIni = (int) ($this->db->query($mSql, $mParams)->row_array()['cnt'] ?? 0);

		// 3. Rekap status gizi berdasarkan pengukuran terakhir tiap balita dalam rentang filter
		$latestSql = '
			WITH latest_pg AS (
				SELECT DISTINCT ON (pg.balita_id)
					pg.*,
					b.nama AS balita_nama,
					b.jenis_kelamin,
					b.tanggal_lahir,
					b.nama_ibu_wali,
					b.no_kontak,
					p.nama AS posyandu_nama,
					kl.id AS kelurahan_id,
					kl.nama AS kelurahan_nama,
					kc.id AS kecamatan_id,
					kc.nama AS kecamatan_nama
				FROM public.pengukuran pg
				JOIN public.balita b ON b.id = pg.balita_id
				JOIN public.posyandu p ON p.id = pg.posyandu_id
				JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
				JOIN public.kecamatan kc ON kc.id = kl.kecamatan_id
				WHERE b.is_active = TRUE
		';
		$lParams = array();
		$this->appendFilterSql($latestSql, $lParams, $filters, $scopedPosyanduIds, TRUE);
		$latestSql .= '
				ORDER BY pg.balita_id, pg.tanggal_pengukuran DESC, pg.id DESC
			)
			SELECT
				COUNT(*) FILTER (WHERE status_prioritas = \'Normal\') AS normal,
				COUNT(*) FILTER (WHERE klasifikasi_tb_u = \'Stunting\') AS stunting,
				COUNT(*) FILTER (WHERE klasifikasi_tb_u = \'Stunting Berat\') AS stunting_berat,
				COUNT(*) FILTER (WHERE klasifikasi_bb_tb = \'Gizi Kurang / Wasting\') AS wasting,
				COUNT(*) FILTER (WHERE klasifikasi_bb_tb = \'Gizi Buruk / Wasting Berat\') AS gizi_buruk,
				COUNT(*) FILTER (WHERE klasifikasi_bb_u IN (\'Berat Badan Kurang\', \'Berat Badan Sangat Kurang\')) AS berat_kurang
			FROM latest_pg
		';
		$recap = $this->db->query($latestSql, $lParams)->row_array() ?: array();

		// 4. Daftar prioritas:
		//    - Gizi buruk / stunting berat
		//    - Belum ditindaklanjuti (status Kritis / Perlu tindak lanjut tanpa tindak lanjut selesai)
		//    - Tidak ditimbang > 30 hari (atau belum pernah ditimbang)
		$prioSql = "
			SELECT
				b.id AS balita_id,
				b.nama AS balita_nama,
				b.jenis_kelamin,
				b.tanggal_lahir,
				b.nama_ibu_wali,
				p.nama AS posyandu_nama,
				kl.nama AS kelurahan_nama,
				kc.nama AS kecamatan_nama,
				lp.id AS pengukuran_id,
				lp.tanggal_pengukuran,
				lp.umur_bulan,
				lp.waz,
				lp.haz,
				lp.whz,
				lp.edema_bilateral,
				lp.klasifikasi_bb_u,
				lp.klasifikasi_tb_u,
				lp.klasifikasi_bb_tb,
				lp.status_prioritas,
				(CURRENT_DATE - lp.tanggal_pengukuran) AS hari_tidak_timbang,
				COALESCE(tl_agg.jumlah_tl, 0) AS jumlah_tindak_lanjut,
				COALESCE(tl_agg.jumlah_selesai, 0) AS jumlah_tl_selesai
			FROM public.balita b
			JOIN public.posyandu p ON p.id = b.posyandu_id
			JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
			JOIN public.kecamatan kc ON kc.id = kl.kecamatan_id
			LEFT JOIN LATERAL (
				SELECT pg.*
				FROM public.pengukuran pg
				WHERE pg.balita_id = b.id
				ORDER BY pg.tanggal_pengukuran DESC, pg.id DESC
				LIMIT 1
			) lp ON TRUE
			LEFT JOIN LATERAL (
				SELECT
					COUNT(*) AS jumlah_tl,
					COUNT(*) FILTER (WHERE status_selesai = TRUE) AS jumlah_selesai
				FROM public.tindak_lanjut tl
				WHERE tl.pengukuran_id = lp.id
			) tl_agg ON TRUE
			WHERE b.is_active = TRUE
		";
		$pParams = array();
		$this->appendBalitaScopeSql($prioSql, $pParams, $filters, $scopedPosyanduIds);
		$prioSql .= "
			AND (
				lp.id IS NULL
				OR lp.status_prioritas = 'Kritis'
				OR (lp.status_prioritas = 'Perlu tindak lanjut' AND COALESCE(tl_agg.jumlah_selesai, 0) = 0)
				OR (CURRENT_DATE - lp.tanggal_pengukuran) > 30
			)
			ORDER BY
				CASE
					WHEN lp.status_prioritas = 'Kritis' THEN 1
					WHEN lp.status_prioritas = 'Perlu tindak lanjut' THEN 2
					WHEN lp.id IS NULL OR (CURRENT_DATE - lp.tanggal_pengukuran) > 30 THEN 3
					ELSE 4
				END,
				COALESCE(lp.tanggal_pengukuran, DATE '1900-01-01') ASC
		";
		$prioritas = $this->db->query($prioSql, $pParams)->result_array();

		// 5. Grafik tren bulanan
		$trenSql = "
			SELECT
				TO_CHAR(DATE_TRUNC('month', pg.tanggal_pengukuran), 'YYYY-MM') AS bulan,
				COUNT(*) AS total,
				COUNT(*) FILTER (WHERE pg.status_prioritas = 'Normal') AS normal,
				COUNT(*) FILTER (WHERE pg.klasifikasi_tb_u IN ('Stunting', 'Stunting Berat')) AS stunting,
				COUNT(*) FILTER (WHERE pg.klasifikasi_bb_tb IN ('Gizi Kurang / Wasting', 'Gizi Buruk / Wasting Berat')) AS wasting,
				COUNT(*) FILTER (WHERE pg.status_prioritas = 'Kritis') AS kritis
			FROM public.pengukuran pg
			JOIN public.balita b ON b.id = pg.balita_id
			JOIN public.posyandu p ON p.id = pg.posyandu_id
			JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
			WHERE 1=1
		";
		$tParams = array();
		$this->appendFilterSql($trenSql, $tParams, $filters, $scopedPosyanduIds, TRUE);
		$trenSql .= " GROUP BY DATE_TRUNC('month', pg.tanggal_pengukuran) ORDER BY bulan ASC";
		$trenBulanan = $this->db->query($trenSql, $tParams)->result_array();

		// 6. Agregat per posyandu (pengukuran terbaru per balita)
		$posSql = "
			WITH latest_pg AS (
				SELECT DISTINCT ON (pg.balita_id) pg.*, p.nama AS posyandu_nama
				FROM public.pengukuran pg
				JOIN public.balita b ON b.id = pg.balita_id
				JOIN public.posyandu p ON p.id = pg.posyandu_id
				JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
				WHERE b.is_active = TRUE
		";
		$posParams = array();
		$this->appendFilterSql($posSql, $posParams, $filters, $scopedPosyanduIds, TRUE);
		$posSql .= "
				ORDER BY pg.balita_id, pg.tanggal_pengukuran DESC, pg.id DESC
			)
			SELECT
				posyandu_id,
				posyandu_nama,
				COUNT(*) AS total,
				COUNT(*) FILTER (WHERE status_prioritas = 'Normal') AS normal,
				COUNT(*) FILTER (WHERE klasifikasi_tb_u IN ('Stunting', 'Stunting Berat')) AS stunting,
				COUNT(*) FILTER (WHERE klasifikasi_bb_tb IN ('Gizi Kurang / Wasting', 'Gizi Buruk / Wasting Berat')) AS wasting,
				COUNT(*) FILTER (WHERE status_prioritas = 'Kritis') AS kritis
			FROM latest_pg
			GROUP BY posyandu_id, posyandu_nama
			ORDER BY posyandu_nama ASC
		";
		$perPosyandu = $this->db->query($posSql, $posParams)->result_array();

		// 7. Agregat per wilayah (kelurahan/kecamatan)
		$wilSql = "
			WITH latest_pg AS (
				SELECT DISTINCT ON (pg.balita_id)
					pg.*,
					kl.id AS kelurahan_id,
					kl.nama AS kelurahan_nama,
					kc.nama AS kecamatan_nama
				FROM public.pengukuran pg
				JOIN public.balita b ON b.id = pg.balita_id
				JOIN public.posyandu p ON p.id = pg.posyandu_id
				JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
				JOIN public.kecamatan kc ON kc.id = kl.kecamatan_id
				WHERE b.is_active = TRUE
		";
		$wParams = array();
		$this->appendFilterSql($wilSql, $wParams, $filters, $scopedPosyanduIds, TRUE);
		$wilSql .= "
				ORDER BY pg.balita_id, pg.tanggal_pengukuran DESC, pg.id DESC
			)
			SELECT
				kelurahan_id,
				kelurahan_nama || ' (' || kecamatan_nama || ')' AS wilayah_nama,
				COUNT(*) AS total,
				COUNT(*) FILTER (WHERE status_prioritas = 'Normal') AS normal,
				COUNT(*) FILTER (WHERE klasifikasi_tb_u IN ('Stunting', 'Stunting Berat')) AS stunting,
				COUNT(*) FILTER (WHERE klasifikasi_bb_tb IN ('Gizi Kurang / Wasting', 'Gizi Buruk / Wasting Berat')) AS wasting,
				COUNT(*) FILTER (WHERE status_prioritas = 'Kritis') AS kritis
			FROM latest_pg
			GROUP BY kelurahan_id, kelurahan_nama, kecamatan_nama
			ORDER BY wilayah_nama ASC
		";
		$perWilayah = $this->db->query($wilSql, $wParams)->result_array();

		return array(
			'summary' => array(
				'total_balita' => $totalBalita,
				'pengukuran_bulan_ini' => $pengukuranBulanIni,
				'normal' => (int) ($recap['normal'] ?? 0),
				'stunting' => (int) ($recap['stunting'] ?? 0),
				'stunting_berat' => (int) ($recap['stunting_berat'] ?? 0),
				'wasting' => (int) ($recap['wasting'] ?? 0),
				'gizi_buruk' => (int) ($recap['gizi_buruk'] ?? 0),
				'berat_kurang' => (int) ($recap['berat_kurang'] ?? 0),
			),
			'prioritas' => $prioritas,
			'tren_bulanan' => $trenBulanan,
			'per_posyandu' => $perPosyandu,
			'per_wilayah' => $perWilayah,
		);
	}

	private function appendBalitaScopeSql(string &$sql, array &$params, array $filters, ?array $scopedPosyanduIds): void
	{
		if ($scopedPosyanduIds !== NULL)
		{
			$placeholders = implode(',', array_fill(0, count($scopedPosyanduIds), '?'));
			$sql .= " AND b.posyandu_id IN ({$placeholders})";
			foreach ($scopedPosyanduIds as $pid)
			{
				$params[] = (int) $pid;
			}
		}
		if ( ! empty($filters['posyandu_id']))
		{
			$sql .= ' AND b.posyandu_id = ?';
			$params[] = (int) $filters['posyandu_id'];
		}
		if ( ! empty($filters['kelurahan_id']))
		{
			$sql .= ' AND p.kelurahan_id = ?';
			$params[] = (int) $filters['kelurahan_id'];
		}
		if ( ! empty($filters['kecamatan_id']))
		{
			$sql .= ' AND kl.kecamatan_id = ?';
			$params[] = (int) $filters['kecamatan_id'];
		}
		if ( ! empty($filters['jenis_kelamin']))
		{
			$sql .= ' AND b.jenis_kelamin = ?';
			$params[] = $filters['jenis_kelamin'];
		}
	}

	private function appendFilterSql(string &$sql, array &$params, array $filters, ?array $scopedPosyanduIds, bool $includeDateRange): void
	{
		if ($scopedPosyanduIds !== NULL)
		{
			$placeholders = implode(',', array_fill(0, count($scopedPosyanduIds), '?'));
			$sql .= " AND pg.posyandu_id IN ({$placeholders})";
			foreach ($scopedPosyanduIds as $pid)
			{
				$params[] = (int) $pid;
			}
		}
		if ( ! empty($filters['posyandu_id']))
		{
			$sql .= ' AND pg.posyandu_id = ?';
			$params[] = (int) $filters['posyandu_id'];
		}
		if ( ! empty($filters['kelurahan_id']))
		{
			$sql .= ' AND p.kelurahan_id = ?';
			$params[] = (int) $filters['kelurahan_id'];
		}
		if ( ! empty($filters['kecamatan_id']))
		{
			$sql .= ' AND kl.kecamatan_id = ?';
			$params[] = (int) $filters['kecamatan_id'];
		}
		if ( ! empty($filters['jenis_kelamin']))
		{
			$sql .= ' AND b.jenis_kelamin = ?';
			$params[] = $filters['jenis_kelamin'];
		}
		if ($includeDateRange)
		{
			if ( ! empty($filters['tanggal_dari']))
			{
				$sql .= ' AND pg.tanggal_pengukuran >= ?';
				$params[] = $filters['tanggal_dari'];
			}
			if ( ! empty($filters['tanggal_sampai']))
			{
				$sql .= ' AND pg.tanggal_pengukuran <= ?';
				$params[] = $filters['tanggal_sampai'];
			}
		}
	}
}
