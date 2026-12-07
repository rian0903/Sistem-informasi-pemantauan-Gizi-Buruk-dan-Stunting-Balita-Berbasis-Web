<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Wilayah_model extends CI_Model
{
	public function list_kecamatan(): array
	{
		return $this->db->select('k.*, (SELECT COUNT(*) FROM public.kelurahan kl WHERE kl.kecamatan_id = k.id) AS jumlah_kelurahan')
			->from('kecamatan k')
			->order_by('k.nama', 'ASC')
			->get()
			->result_array();
	}

	public function save_kecamatan(array $data, int $actorId, ?int $id = NULL): int
	{
		if ($id !== NULL && $id > 0)
		{
			$this->db->query(
				'UPDATE public.kecamatan SET kode = ?, nama = ? WHERE id = ?',
				array($data['kode'], $data['nama'], $id)
			);
			return $id;
		}
		$res = $this->db->query(
			'INSERT INTO public.kecamatan (kode, nama, created_by) VALUES (?, ?, ?) RETURNING id',
			array($data['kode'], $data['nama'], $actorId)
		);
		return (int) $res->row_array()['id'];
	}

	public function list_kelurahan(?int $kecamatanId = NULL): array
	{
		$this->db->select('kl.*, kc.nama AS kecamatan_nama, (SELECT COUNT(*) FROM public.posyandu p WHERE p.kelurahan_id = kl.id) AS jumlah_posyandu')
			->from('kelurahan kl')
			->join('kecamatan kc', 'kc.id = kl.kecamatan_id');
		if ($kecamatanId !== NULL && $kecamatanId > 0)
		{
			$this->db->where('kl.kecamatan_id', $kecamatanId);
		}
		return $this->db->order_by('kc.nama', 'ASC')
			->order_by('kl.nama', 'ASC')
			->get()
			->result_array();
	}

	public function save_kelurahan(array $data, int $actorId, ?int $id = NULL): int
	{
		if ($id !== NULL && $id > 0)
		{
			$this->db->query(
				'UPDATE public.kelurahan SET kecamatan_id = ?, kode = ?, nama = ?, jenis = ? WHERE id = ?',
				array((int) $data['kecamatan_id'], $data['kode'], $data['nama'], $data['jenis'], $id)
			);
			return $id;
		}
		$res = $this->db->query(
			'INSERT INTO public.kelurahan (kecamatan_id, kode, nama, jenis, created_by) VALUES (?, ?, ?, ?, ?) RETURNING id',
			array((int) $data['kecamatan_id'], $data['kode'], $data['nama'], $data['jenis'], $actorId)
		);
		return (int) $res->row_array()['id'];
	}

	public function list_posyandu(?array $scopedPosyanduIds = NULL, bool $onlyActive = FALSE): array
	{
		$this->db->select('p.*, kl.nama AS kelurahan_nama, kl.jenis AS kelurahan_jenis, kl.kecamatan_id, kc.nama AS kecamatan_nama')
			->from('posyandu p')
			->join('kelurahan kl', 'kl.id = p.kelurahan_id')
			->join('kecamatan kc', 'kc.id = kl.kecamatan_id');

		if ($scopedPosyanduIds !== NULL)
		{
			if (empty($scopedPosyanduIds))
			{
				return array();
			}
			$this->db->where_in('p.id', $scopedPosyanduIds);
		}
		if ($onlyActive)
		{
			$this->db->where('p.is_active', TRUE);
		}

		return $this->db->order_by('kc.nama', 'ASC')
			->order_by('kl.nama', 'ASC')
			->order_by('p.nama', 'ASC')
			->get()
			->result_array();
	}

	public function find_posyandu(int $id): ?array
	{
		$row = $this->db->select('p.*, kl.nama AS kelurahan_nama, kl.kecamatan_id, kc.nama AS kecamatan_nama')
			->from('posyandu p')
			->join('kelurahan kl', 'kl.id = p.kelurahan_id')
			->join('kecamatan kc', 'kc.id = kl.kecamatan_id')
			->where('p.id', $id)
			->limit(1)
			->get()
			->row_array();

		return $row ?: NULL;
	}

	public function save_posyandu(array $data, int $actorId, ?int $id = NULL): int
	{
		if ($id !== NULL && $id > 0)
		{
			$this->db->query(
				'UPDATE public.posyandu SET kelurahan_id = ?, kode = ?, nama = ?, alamat = ?, rw = ?, ketua_kader = ?, no_kontak = ?, is_active = ? WHERE id = ?',
				array(
					(int) $data['kelurahan_id'],
					$data['kode'],
					$data['nama'],
					$data['alamat'],
					$data['rw'],
					$data['ketua_kader'],
					$data['no_kontak'],
					$data['is_active'] ? 't' : 'f',
					$id,
				)
			);
			return $id;
		}
		$res = $this->db->query(
			'INSERT INTO public.posyandu (kelurahan_id, kode, nama, alamat, rw, ketua_kader, no_kontak, is_active, created_by)
			 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
			array(
				(int) $data['kelurahan_id'],
				$data['kode'],
				$data['nama'],
				$data['alamat'],
				$data['rw'],
				$data['ketua_kader'],
				$data['no_kontak'],
				$data['is_active'] ? 't' : 'f',
				$actorId,
			)
		);
		return (int) $res->row_array()['id'];
	}
}
