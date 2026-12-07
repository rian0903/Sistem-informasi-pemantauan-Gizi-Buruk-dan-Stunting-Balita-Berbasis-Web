<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Master extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_auth();
		$this->require_role('admin');
		$this->load->model('wilayah_model');
	}

	public function users()
	{
		$editId = (int) $this->input->get('edit');
		$editUser = $editId > 0 ? $this->user_model->find_by_id($editId) : NULL;

		$this->render('master/users', array(
			'page_title' => 'Kelola Pengguna & Penugasan Posyandu',
			'active_nav' => 'users',
			'users' => $this->user_model->list_all_with_roles(),
			'roles' => $this->user_model->list_roles(),
			'posyandu_list' => $this->wilayah_model->list_posyandu(NULL, FALSE),
			'edit_user' => $editUser,
		));
	}

	public function user_save()
	{
		$this->require_post();
		$editId = (int) $this->input->post('id');

		$this->form_validation->set_rules('username', 'Username', 'trim|required|min_length[3]|max_length[50]|alpha_dash');
		$this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'trim|required|max_length[120]');
		$this->form_validation->set_rules('role_id', 'Peran', 'required|integer|greater_than[0]');
		if ($editId <= 0)
		{
			$this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
		}
		elseif ((string) $this->input->post('password', FALSE) !== '')
		{
			$this->form_validation->set_rules('password', 'Password', 'min_length[6]');
		}

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error', validation_errors(' ', ' '));
			redirect('master/users'.($editId > 0 ? '?edit='.$editId : ''));
			return;
		}

		$username = strtolower(trim((string) $this->input->post('username', TRUE)));
		if ($this->user_model->username_exists($username, $editId > 0 ? $editId : NULL))
		{
			$this->session->set_flashdata('error', 'Username sudah digunakan.');
			redirect('master/users'.($editId > 0 ? '?edit='.$editId : ''));
			return;
		}

		$roleId = (int) $this->input->post('role_id');
		$posyanduIds = (array) $this->input->post('posyandu_ids');

		$roleRow = $this->db->select('kode')->from('roles')->where('id', $roleId)->get()->row_array();
		if ( ! $roleRow)
		{
			$this->session->set_flashdata('error', 'Peran tidak ditemukan.');
			redirect('master/users');
			return;
		}
		if ($roleRow['kode'] === 'kader' && empty(array_filter(array_map('intval', $posyanduIds))))
		{
			$this->session->set_flashdata('error', 'Kader/Posyandu wajib ditugaskan ke minimal satu Posyandu.');
			redirect('master/users'.($editId > 0 ? '?edit='.$editId : ''));
			return;
		}

		$payload = array(
			'username' => $username,
			'password' => (string) $this->input->post('password', FALSE),
			'nama_lengkap' => trim((string) $this->input->post('nama_lengkap', TRUE)),
			'email' => trim((string) $this->input->post('email', TRUE)),
			'no_hp' => trim((string) $this->input->post('no_hp', TRUE)),
			'jabatan' => trim((string) $this->input->post('jabatan', TRUE)),
			'is_active' => $this->input->post('is_active') === '1',
		);

		$savedId = $this->user_model->save_user($payload, $roleId, $posyanduIds, (int) $this->currentUser['id'], $editId > 0 ? $editId : NULL);
		$this->audit_model->log(
			$editId > 0 ? 'USER_UPDATE' : 'USER_CREATE',
			'users',
			$savedId,
			array('username' => $username, 'role' => $roleRow['kode'], 'posyandu_ids' => $posyanduIds)
		);

		$this->session->set_flashdata('success', 'Data pengguna berhasil disimpan.');
		redirect('master/users');
	}

	public function wilayah()
	{
		$editKecId = (int) $this->input->get('edit_kec');
		$editKelId = (int) $this->input->get('edit_kel');

		$editKec = $editKecId > 0 ? $this->db->get_where('kecamatan', array('id' => $editKecId))->row_array() : NULL;
		$editKel = $editKelId > 0 ? $this->db->get_where('kelurahan', array('id' => $editKelId))->row_array() : NULL;

		$this->render('master/wilayah', array(
			'page_title' => 'Master Wilayah (Kecamatan & Kelurahan/Desa)',
			'active_nav' => 'wilayah',
			'kecamatan_list' => $this->wilayah_model->list_kecamatan(),
			'kelurahan_list' => $this->wilayah_model->list_kelurahan(),
			'edit_kec' => $editKec,
			'edit_kel' => $editKel,
		));
	}

	public function kecamatan_save()
	{
		$this->require_post();
		$id = (int) $this->input->post('id');
		$this->form_validation->set_rules('kode', 'Kode Kecamatan', 'trim|required|max_length[20]');
		$this->form_validation->set_rules('nama', 'Nama Kecamatan', 'trim|required|max_length[100]');

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error', validation_errors(' ', ' '));
			redirect('master/wilayah');
			return;
		}

		$data = array(
			'kode' => strtoupper(trim((string) $this->input->post('kode', TRUE))),
			'nama' => trim((string) $this->input->post('nama', TRUE)),
		);
		$savedId = $this->wilayah_model->save_kecamatan($data, (int) $this->currentUser['id'], $id > 0 ? $id : NULL);
		$this->audit_model->log($id > 0 ? 'KECAMATAN_UPDATE' : 'KECAMATAN_CREATE', 'kecamatan', $savedId, $data);

		$this->session->set_flashdata('success', 'Data kecamatan berhasil disimpan.');
		redirect('master/wilayah');
	}

	public function kelurahan_save()
	{
		$this->require_post();
		$id = (int) $this->input->post('id');
		$this->form_validation->set_rules('kecamatan_id', 'Kecamatan', 'required|integer|greater_than[0]');
		$this->form_validation->set_rules('kode', 'Kode Kelurahan/Desa', 'trim|required|max_length[20]');
		$this->form_validation->set_rules('nama', 'Nama Kelurahan/Desa', 'trim|required|max_length[100]');
		$this->form_validation->set_rules('jenis', 'Jenis', 'required|in_list[Kelurahan,Desa]');

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error', validation_errors(' ', ' '));
			redirect('master/wilayah');
			return;
		}

		$data = array(
			'kecamatan_id' => (int) $this->input->post('kecamatan_id'),
			'kode' => strtoupper(trim((string) $this->input->post('kode', TRUE))),
			'nama' => trim((string) $this->input->post('nama', TRUE)),
			'jenis' => trim((string) $this->input->post('jenis', TRUE)),
		);
		$savedId = $this->wilayah_model->save_kelurahan($data, (int) $this->currentUser['id'], $id > 0 ? $id : NULL);
		$this->audit_model->log($id > 0 ? 'KELURAHAN_UPDATE' : 'KELURAHAN_CREATE', 'kelurahan', $savedId, $data);

		$this->session->set_flashdata('success', 'Data kelurahan/desa berhasil disimpan.');
		redirect('master/wilayah');
	}

	public function posyandu()
	{
		$editId = (int) $this->input->get('edit');
		$editPos = $editId > 0 ? $this->wilayah_model->find_posyandu($editId) : NULL;

		$this->render('master/posyandu', array(
			'page_title' => 'Master Posyandu',
			'active_nav' => 'posyandu',
			'posyandu_list' => $this->wilayah_model->list_posyandu(NULL, FALSE),
			'kelurahan_list' => $this->wilayah_model->list_kelurahan(),
			'edit_posyandu' => $editPos,
		));
	}

	public function posyandu_save()
	{
		$this->require_post();
		$id = (int) $this->input->post('id');
		$this->form_validation->set_rules('kelurahan_id', 'Kelurahan/Desa', 'required|integer|greater_than[0]');
		$this->form_validation->set_rules('kode', 'Kode Posyandu', 'trim|required|max_length[30]');
		$this->form_validation->set_rules('nama', 'Nama Posyandu', 'trim|required|max_length[120]');

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error', validation_errors(' ', ' '));
			redirect('master/posyandu'.($id > 0 ? '?edit='.$id : ''));
			return;
		}

		$data = array(
			'kelurahan_id' => (int) $this->input->post('kelurahan_id'),
			'kode' => strtoupper(trim((string) $this->input->post('kode', TRUE))),
			'nama' => trim((string) $this->input->post('nama', TRUE)),
			'alamat' => trim((string) $this->input->post('alamat', TRUE)),
			'rw' => trim((string) $this->input->post('rw', TRUE)),
			'ketua_kader' => trim((string) $this->input->post('ketua_kader', TRUE)),
			'no_kontak' => trim((string) $this->input->post('no_kontak', TRUE)),
			'is_active' => $this->input->post('is_active') === '1',
		);
		$savedId = $this->wilayah_model->save_posyandu($data, (int) $this->currentUser['id'], $id > 0 ? $id : NULL);
		$this->audit_model->log($id > 0 ? 'POSYANDU_UPDATE' : 'POSYANDU_CREATE', 'posyandu', $savedId, $data);

		$this->session->set_flashdata('success', 'Data posyandu berhasil disimpan.');
		redirect('master/posyandu');
	}

	public function audit_logs()
	{
		$filters = array(
			'entitas' => trim((string) $this->input->get('entitas', TRUE)),
			'q' => trim((string) $this->input->get('q', TRUE)),
		);
		$this->render('master/audit_logs', array(
			'page_title' => 'Log Audit Aktivitas',
			'active_nav' => 'audit_logs',
			'logs' => $this->audit_model->list_recent($filters, 150),
			'filters' => $filters,
		));
	}
}
