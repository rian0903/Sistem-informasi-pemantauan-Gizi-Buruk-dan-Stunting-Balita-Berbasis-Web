<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Balita_model extends CI_Model
{
	public function list_balita(array $filters = array(), ?array $scopedPosyanduIds = NULL): array
	{
		if ($scopedPosyanduIds !== NULL && empty($scopedPosyanduIds))
		{
			return array();
		}

		$sql = "
			SELECT
				b.*,
				p.nama AS posyandu_nama,
				kl.nama AS kelurahan_nama,
				kc.nama AS kecamatan_nama,
				lp.id AS last_pengukuran_id,
				lp.tanggal_pengukuran AS last_tanggal,
				lp.umur_bulan AS last_umur_bulan,
				lp.berat_kg AS last_berat_kg,
				lp.tinggi_standar_cm AS last_tinggi_cm,
				lp.waz AS last_waz,
				lp.haz AS last_haz,
				lp.whz AS last_whz,
				lp.klasifikasi_bb_u AS last_bb_u,
				lp.klasifikasi_tb_u AS last_tb_u,
				lp.klasifikasi_bb_tb AS last_bb_tb,
				lp.status_prioritas AS last_prioritas,
				(CURRENT_DATE - lp.tanggal_pengukuran) AS hari_sejak_ukur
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
			WHERE 1=1
		";

		$params = array();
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
		if (isset($filters['is_active']) && $filters['is_active'] !== '')
		{
			$sql .= ' AND b.is_active = ?';
			$params[] = ($filters['is_active'] === '1' || $filters['is_active'] === TRUE) ? 't' : 'f';
		}
		if ( ! empty($filters['q']))
		{
			$q = '%'.strtolower(trim((string) $filters['q'])).'%';
			$sql .= ' AND (LOWER(b.nama) LIKE ? OR LOWER(COALESCE(b.nik, \'\')) LIKE ? OR LOWER(b.nama_ibu_wali) LIKE ?)';
			$params[] = $q;
			$params[] = $q;
			$params[] = $q;
		}

		$sql .= ' ORDER BY b.is_active DESC, b.nama ASC';
		return $this->db->query($sql, $params)->result_array();
	}

	public function find_by_id(int $id): ?array
	{
		$sql = '
			SELECT b.*, p.nama AS posyandu_nama, kl.id AS kelurahan_id, kl.nama AS kelurahan_nama,
				kc.id AS kecamatan_id, kc.nama AS kecamatan_nama
			FROM public.balita b
			JOIN public.posyandu p ON p.id = b.posyandu_id
			JOIN public.kelurahan kl ON kl.id = p.kelurahan_id
			JOIN public.kecamatan kc ON kc.id = kl.kecamatan_id
			WHERE b.id = ?
			LIMIT 1
		';
		$row = $this->db->query($sql, array($id))->row_array();
		return $row ?: NULL;
	}

	public function nik_exists(string $nik, ?int $excludeId = NULL): bool
	{
		$nik = trim($nik);
		if ($nik === '')
		{
			return FALSE;
		}
		$sql = 'SELECT COUNT(*) AS cnt FROM public.balita WHERE nik = ?';
		$params = array($nik);
		if ($excludeId !== NULL && $excludeId > 0)
		{
			$sql .= ' AND id != ?';
			$params[] = $excludeId;
		}
		$row = $this->db->query($sql, $params)->row_array();
		return ((int) ($row['cnt'] ?? 0)) > 0;
	}

	public function save_balita(array $data, int $actorId, ?int $id = NULL): int
	{
		$nik = trim((string) ($data['nik'] ?? ''));
		$nikVal = $nik !== '' ? $nik : NULL;

		if ($id !== NULL && $id > 0)
		{
			$this->db->query(
				'UPDATE public.balita
				 SET nik = ?, nik_orang_tua = ?, nama = ?, jenis_kelamin = ?, tanggal_lahir = ?,
				     nama_ibu_wali = ?, no_kontak = ?, alamat = ?, posyandu_id = ?, is_active = ?
				 WHERE id = ?',
				array(
					$nikVal,
					$data['nik_orang_tua'],
					$data['nama'],
					$data['jenis_kelamin'],
					$data['tanggal_lahir'],
					$data['nama_ibu_wali'],
					$data['no_kontak'],
					$data['alamat'],
					(int) $data['posyandu_id'],
					$data['is_active'] ? 't' : 'f',
					$id,
				)
			);
			return $id;
		}

		$res = $this->db->query(
			'INSERT INTO public.balita (
				nik, nik_orang_tua, nama, jenis_kelamin, tanggal_lahir,
				nama_ibu_wali, no_kontak, alamat, posyandu_id, is_active, created_by
			) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
			array(
				$nikVal,
				$data['nik_orang_tua'],
				$data['nama'],
				$data['jenis_kelamin'],
				$data['tanggal_lahir'],
				$data['nama_ibu_wali'],
				$data['no_kontak'],
				$data['alamat'],
				(int) $data['posyandu_id'],
				$data['is_active'] ? 't' : 'f',
				$actorId,
			)
		);
		return (int) $res->row_array()['id'];
	}
}
