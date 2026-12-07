<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Model_petugas extends CI_Model
{
	public function find_by_username($username)
	{
		return $this->db
			->select('id, username, password, nama_lengkap')
			->from('petugas')
			->where('username', $username)
			->limit(1)
			->get()
			->row();
	}
}
