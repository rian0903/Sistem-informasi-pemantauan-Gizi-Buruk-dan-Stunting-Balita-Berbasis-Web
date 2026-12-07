<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model
{
	public function find_by_username_for_login(string $username): ?array
	{
		$row = $this->db->select('id, username, password_hash, nama_lengkap, email, no_hp, jabatan, is_active')
			->from('users')
			->where('username', $username)
			->limit(1)
			->get()
			->row_array();

		return $row ?: NULL;
	}

	public function find_active_with_access(int $userId): ?array
	{
		$user = $this->db->select('id, username, nama_lengkap, email, no_hp, jabatan, is_active')
			->from('users')
			->where('id', $userId)
			->where('is_active', TRUE)
			->limit(1)
			->get()
			->row_array();

		if ( ! $user)
		{
			return NULL;
		}

		$accessRows = $this->db->select('r.kode AS role_kode, r.nama AS role_nama, ur.posyandu_id, p.nama AS posyandu_nama')
			->from('user_roles ur')
			->join('roles r', 'r.id = ur.role_id')
			->join('posyandu p', 'p.id = ur.posyandu_id', 'left')
			->where('ur.user_id', $userId)
			->get()
			->result_array();

		$roles = array();
		$roleNames = array();
		$posyanduIds = array();
		$posyanduNames = array();

		foreach ($accessRows as $ar)
		{
			if ( ! in_array($ar['role_kode'], $roles, TRUE))
			{
				$roles[] = $ar['role_kode'];
				$roleNames[] = $ar['role_nama'];
			}
			if ($ar['posyandu_id'] !== NULL)
			{
				$pid = (int) $ar['posyandu_id'];
				if ( ! in_array($pid, $posyanduIds, TRUE))
				{
					$posyanduIds[] = $pid;
					$posyanduNames[] = $ar['posyandu_nama'];
				}
			}
		}

		$user['roles'] = $roles;
		$user['role_names'] = $roleNames;
		$user['posyandu_ids'] = $posyanduIds;
		$user['posyandu_names'] = $posyanduNames;
		return $user;
	}

	public function touch_last_login(int $userId): void
	{
		$this->db->query('UPDATE public.users SET last_login_at = NOW() WHERE id = ?', array($userId));
	}

	public function list_roles(): array
	{
		return $this->db->select('id, kode, nama, deskripsi')
			->from('roles')
			->order_by('id', 'ASC')
			->get()
			->result_array();
	}

	public function list_all_with_roles(): array
	{
		$users = $this->db->select('id, username, nama_lengkap, email, no_hp, jabatan, is_active, last_login_at, created_at')
			->from('users')
			->order_by('id', 'ASC')
			->get()
			->result_array();

		$assignments = $this->db->select('ur.user_id, ur.role_id, ur.posyandu_id, r.kode AS role_kode, r.nama AS role_nama, p.nama AS posyandu_nama')
			->from('user_roles ur')
			->join('roles r', 'r.id = ur.role_id')
			->join('posyandu p', 'p.id = ur.posyandu_id', 'left')
			->order_by('ur.id', 'ASC')
			->get()
			->result_array();

		$byUser = array();
		foreach ($assignments as $a)
		{
			$byUser[(int) $a['user_id']][] = $a;
		}

		foreach ($users as &$u)
		{
			$uid = (int) $u['id'];
			$u['assignments'] = $byUser[$uid] ?? array();
		}
		return $users;
	}

	public function find_by_id(int $userId): ?array
	{
		$user = $this->db->select('id, username, nama_lengkap, email, no_hp, jabatan, is_active')
			->from('users')
			->where('id', $userId)
			->limit(1)
			->get()
			->row_array();

		if ( ! $user)
		{
			return NULL;
		}

		$assign = $this->db->select('ur.role_id, ur.posyandu_id, r.kode AS role_kode')
			->from('user_roles ur')
			->join('roles r', 'r.id = ur.role_id')
			->where('ur.user_id', $userId)
			->get()
			->result_array();

		$user['role_id'] = ! empty($assign) ? (int) $assign[0]['role_id'] : 0;
		$user['role_kode'] = ! empty($assign) ? $assign[0]['role_kode'] : '';
		$user['posyandu_ids'] = array();
		foreach ($assign as $a)
		{
			if ($a['posyandu_id'] !== NULL)
			{
				$user['posyandu_ids'][] = (int) $a['posyandu_id'];
			}
		}
		return $user;
	}

	public function username_exists(string $username, ?int $excludeId = NULL): bool
	{
		$this->db->from('users')->where('username', $username);
		if ($excludeId !== NULL && $excludeId > 0)
		{
			$this->db->where('id !=', $excludeId);
		}
		return $this->db->count_all_results() > 0;
	}

	public function save_user(array $data, int $roleId, array $posyanduIds, int $actorId, ?int $editId = NULL): int
	{
		$this->db->trans_start();

		if ($editId !== NULL && $editId > 0)
		{
			$sql = 'UPDATE public.users SET username = ?, nama_lengkap = ?, email = ?, no_hp = ?, jabatan = ?, is_active = ?';
			$params = array(
				$data['username'],
				$data['nama_lengkap'],
				$data['email'],
				$data['no_hp'],
				$data['jabatan'],
				$data['is_active'] ? 't' : 'f',
			);
			if ( ! empty($data['password']))
			{
				$sql .= ', password_hash = ?';
				$params[] = password_hash($data['password'], PASSWORD_BCRYPT);
			}
			$sql .= ' WHERE id = ?';
			$params[] = $editId;
			$this->db->query($sql, $params);
			$userId = $editId;
		}
		else
		{
			$hash = password_hash($data['password'], PASSWORD_BCRYPT);
			$res = $this->db->query(
				'INSERT INTO public.users (username, password_hash, nama_lengkap, email, no_hp, jabatan, is_active, created_by)
				 VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
				array(
					$data['username'],
					$hash,
					$data['nama_lengkap'],
					$data['email'],
					$data['no_hp'],
					$data['jabatan'],
					$data['is_active'] ? 't' : 'f',
					$actorId,
				)
			);
			$row = $res->row_array();
			$userId = (int) $row['id'];
		}

		$this->db->query('DELETE FROM public.user_roles WHERE user_id = ?', array($userId));

		$roleRow = $this->db->select('kode')->from('roles')->where('id', $roleId)->get()->row_array();
		$roleKode = $roleRow['kode'] ?? '';

		if ($roleKode === 'kader' && ! empty($posyanduIds))
		{
			foreach (array_unique(array_map('intval', $posyanduIds)) as $pid)
			{
				if ($pid > 0)
				{
					$this->db->query(
						'INSERT INTO public.user_roles (user_id, role_id, posyandu_id, created_by) VALUES (?, ?, ?, ?)',
						array($userId, $roleId, $pid, $actorId)
					);
				}
			}
		}
		else
		{
			$this->db->query(
				'INSERT INTO public.user_roles (user_id, role_id, posyandu_id, created_by) VALUES (?, ?, NULL, ?)',
				array($userId, $roleId, $actorId)
			);
		}

		$this->db->trans_complete();
		return $userId;
	}
}
