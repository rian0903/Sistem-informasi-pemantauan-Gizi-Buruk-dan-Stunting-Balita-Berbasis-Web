<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Audit_model extends CI_Model
{
	public function log(string $aksi, string $entitas, $entitasId = NULL, array $detail = array(), ?int $userId = NULL, ?string $username = NULL): void
	{
		if ($userId === NULL && isset($this->session))
		{
			$sessUid = $this->session->userdata('user_id');
			$userId = $sessUid ? (int) $sessUid : NULL;
		}
		if ($username === NULL && isset($this->session))
		{
			$sessUname = $this->session->userdata('username');
			$username = $sessUname ? (string) $sessUname : NULL;
		}

		$ip = isset($this->input) ? (string) $this->input->ip_address() : '';
		$ua = isset($this->input) ? substr((string) $this->input->user_agent(), 0, 255) : '';

		$this->db->insert('audit_logs', array(
			'user_id' => $userId,
			'username' => $username,
			'aksi' => $aksi,
			'entitas' => $entitas,
			'entitas_id' => $entitasId !== NULL ? (string) $entitasId : NULL,
			'detail' => !empty($detail) ? json_encode($detail, JSON_UNESCAPED_UNICODE) : NULL,
			'ip_address' => $ip !== '' ? $ip : NULL,
			'user_agent' => $ua !== '' ? $ua : NULL,
		));
	}

	public function list_recent(array $filters = array(), int $limit = 100): array
	{
		$this->db->select('a.*, u.nama_lengkap')
			->from('audit_logs a')
			->join('users u', 'u.id = a.user_id', 'left');

		if ( ! empty($filters['entitas']))
		{
			$this->db->where('a.entitas', $filters['entitas']);
		}
		if ( ! empty($filters['aksi']))
		{
			$this->db->where('a.aksi', $filters['aksi']);
		}
		if ( ! empty($filters['q']))
		{
			$q = trim((string) $filters['q']);
			$this->db->group_start()
				->like('LOWER(COALESCE(a.username, \'\'))', strtolower($q))
				->or_like('LOWER(a.aksi)', strtolower($q))
				->or_like('LOWER(a.entitas)', strtolower($q))
				->group_end();
		}

		return $this->db->order_by('a.created_at', 'DESC')
			->limit($limit)
			->get()
			->result_array();
	}
}
