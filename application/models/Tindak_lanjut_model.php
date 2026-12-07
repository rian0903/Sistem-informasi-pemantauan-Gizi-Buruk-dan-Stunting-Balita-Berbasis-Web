<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Tindak_lanjut_model extends CI_Model
{
	public function list_all(array $filters = array(), ?array $scopedPosyanduIds = NULL, int $limit = 150): array
	{
		if ($scopedPosyanduIds !== NULL && empty($scopedPosyanduIds))
		{
			return array();
		}

		$sql = '
			SELECT tl.*,
				b.nama AS balita_nama, b.jenis_kelamin,
				p.id AS posyandu_id, p.nama AS posyandu_nama,
				kl.nama AS kelurahan_nama, kc.nama AS kecamatan_nama,
				pg.tanggal_pengukuran, pg.status_prioritas, pg.klasifikasi_tb_u, pg.klasifikasi_bb_tb,
				u.nama_lengkap AS petugas_nama
			FROM public.tindak_lanjut tl
			JOIN public.balita b ON b.id = tl.balita_id
			JOIN public.pengukuran pg ON pg.id = tl.pengukuran_id
			JOIN public.posyandu p ON p.id = pg.posyandu_id
			JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
			JOIN public.kecamatan kc ON kc.id = kl.kecamatan_id
			JOIN public.users u ON u.id = tl.petugas_id
			WHERE 1=1
		';
		$params = array();

		if ($scopedPosyanduIds !== NULL)
		{
			$placeholders = implode(',', array_fill(0, count($scopedPosyanduIds), '?'));
			$sql .= " AND pg.posyandu_id IN ({$placeholders})";
			foreach ($scopedPosyanduIds as $pid)
			{
				$params[] = (int) $pid;
			}
		}
		if (isset($filters['status_selesai']) && $filters['status_selesai'] !== '')
		{
			$sql .= ' AND tl.status_selesai = ?';
			$params[] = ($filters['status_selesai'] === '1') ? 't' : 'f';
		}
		if ( ! empty($filters['posyandu_id']))
		{
			$sql .= ' AND pg.posyandu_id = ?';
			$params[] = (int) $filters['posyandu_id'];
		}

		$sql .= ' ORDER BY tl.status_selesai ASC, tl.tanggal_tindakan DESC, tl.id DESC LIMIT '.(int) $limit;
		return $this->db->query($sql, $params)->result_array();
	}

	public function list_by_balita(int $balitaId): array
	{
		$sql = '
			SELECT tl.*, pg.tanggal_pengukuran, pg.status_prioritas, u.nama_lengkap AS petugas_nama
			FROM public.tindak_lanjut tl
			JOIN public.pengukuran pg ON pg.id = tl.pengukuran_id
			JOIN public.users u ON u.id = tl.petugas_id
			WHERE tl.balita_id = ?
			ORDER BY tl.tanggal_tindakan DESC, tl.id DESC
		';
		return $this->db->query($sql, array($balitaId))->result_array();
	}

	public function list_pending_measurements(?array $scopedPosyanduIds = NULL): array
	{
		if ($scopedPosyanduIds !== NULL && empty($scopedPosyanduIds))
		{
			return array();
		}

		$sql = "
			SELECT pg.id, pg.balita_id, pg.tanggal_pengukuran, pg.status_prioritas,
				pg.klasifikasi_tb_u, pg.klasifikasi_bb_tb, pg.klasifikasi_bb_u,
				b.nama AS balita_nama, p.nama AS posyandu_nama
			FROM public.pengukuran pg
			JOIN public.balita b ON b.id = pg.balita_id
			JOIN public.posyandu p ON p.id = pg.posyandu_id
			LEFT JOIN LATERAL (
				SELECT COUNT(*) AS selesai_cnt
				FROM public.tindak_lanjut tl
				WHERE tl.pengukuran_id = pg.id AND tl.status_selesai = TRUE
			) tl_s ON TRUE
			WHERE pg.status_prioritas IN ('Kritis', 'Perlu tindak lanjut')
			  AND COALESCE(tl_s.selesai_cnt, 0) = 0
		";
		$params = array();
		if ($scopedPosyanduIds !== NULL)
		{
			$placeholders = implode(',', array_fill(0, count($scopedPosyanduIds), '?'));
			$sql .= " AND pg.posyandu_id IN ({$placeholders})";
			foreach ($scopedPosyanduIds as $pid)
			{
				$params[] = (int) $pid;
			}
		}
		$sql .= ' ORDER BY pg.tanggal_pengukuran DESC, pg.id DESC LIMIT 100';
		return $this->db->query($sql, $params)->result_array();
	}

	public function find_by_id(int $id): ?array
	{
		$row = $this->db->query('SELECT * FROM public.tindak_lanjut WHERE id = ? LIMIT 1', array($id))->row_array();
		return $row ?: NULL;
	}

	public function create(array $data): int
	{
		$res = $this->db->query(
			'INSERT INTO public.tindak_lanjut (
				pengukuran_id, balita_id, jenis_tindakan, catatan,
				tanggal_tindakan, tanggal_kontrol, status_selesai, tanggal_selesai,
				petugas_id, created_by
			) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
			array(
				(int) $data['pengukuran_id'],
				(int) $data['balita_id'],
				$data['jenis_tindakan'],
				$data['catatan'],
				$data['tanggal_tindakan'],
				$data['tanggal_kontrol'] !== '' ? $data['tanggal_kontrol'] : NULL,
				$data['status_selesai'] ? 't' : 'f',
				$data['status_selesai'] ? $data['tanggal_tindakan'] : NULL,
				(int) $data['petugas_id'],
				(int) $data['petugas_id'],
			)
		);
		return (int) $res->row_array()['id'];
	}

	public function mark_complete(int $id): void
	{
		$this->db->query(
			'UPDATE public.tindak_lanjut SET status_selesai = TRUE, tanggal_selesai = CURRENT_DATE WHERE id = ?',
			array($id)
		);
	}
}
