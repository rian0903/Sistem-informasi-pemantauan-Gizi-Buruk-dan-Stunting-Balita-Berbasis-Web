<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
	/** @var array<string, mixed>|null */
	protected $currentUser = NULL;

	/** @var string[] */
	protected $currentRoles = array();

	/** @var int[]|null Null = akses seluruh wilayah; array = khusus posyandu ditugaskan */
	protected $assignedPosyanduIds = NULL;

	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('user_model', 'audit_model'));
	}

	protected function require_auth(): void
	{
		$userId = (int) $this->session->userdata('user_id');
		if ($userId <= 0)
		{
			$this->session->set_flashdata('error', 'Silakan masuk terlebih dahulu.');
			redirect('auth/login');
			exit;
		}

		$user = $this->user_model->find_active_with_access($userId);
		if ( ! $user)
		{
			$this->session->sess_destroy();
			redirect('auth/login');
			exit;
		}

		$this->currentUser = $user;
		$this->currentRoles = $user['roles'];

		if ($this->has_role(array('admin', 'petugas_gizi', 'pimpinan')))
		{
			$this->assignedPosyanduIds = NULL;
		}
		else
		{
			$this->assignedPosyanduIds = $user['posyandu_ids'];
		}
	}

	/**
	 * @param string|string[] $roles
	 */
	protected function has_role($roles): bool
	{
		$roles = is_array($roles) ? $roles : array($roles);
		foreach ($roles as $role)
		{
			if (in_array($role, $this->currentRoles, TRUE))
			{
				return TRUE;
			}
		}
		return FALSE;
	}

	/**
	 * @param string|string[] $roles
	 */
	protected function require_role($roles): void
	{
		if ( ! $this->has_role($roles))
		{
			show_error('Anda tidak memiliki hak akses untuk halaman atau tindakan ini.', 403, 'Akses Ditolak (403)');
		}
	}

	protected function require_write_access(): void
	{
		if ($this->is_read_only())
		{
			show_error('Akun Pimpinan bersifat hanya-baca (read-only) dan tidak dapat mengubah data.', 403, 'Akses Ditolak (403)');
		}
	}

	protected function is_read_only(): bool
	{
		return $this->has_role('pimpinan') && ! $this->has_role(array('admin', 'kader', 'petugas_gizi'));
	}

	protected function assert_posyandu_access(int $posyanduId): void
	{
		if ($this->assignedPosyanduIds === NULL)
		{
			return;
		}
		if ( ! in_array($posyanduId, $this->assignedPosyanduIds, TRUE))
		{
			show_error('Anda hanya dapat mengakses data pada posyandu yang ditugaskan kepada Anda.', 403, 'Akses Posyandu Ditolak');
		}
	}

	protected function require_post(): void
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Metode permintaan harus POST.', 405, 'Metode Tidak Diizinkan');
		}
	}

	protected function render(string $view, array $data = array()): void
	{
		$data['current_user'] = $this->currentUser;
		$data['current_roles'] = $this->currentRoles;
		$data['assigned_posyandu_ids'] = $this->assignedPosyanduIds;
		$data['is_read_only'] = $this->is_read_only();
		$data['can_manage_master'] = $this->has_role('admin');
		$data['can_verify_and_followup'] = $this->has_role(array('admin', 'petugas_gizi'));
		$data['can_input_measurement'] = $this->has_role(array('admin', 'kader', 'petugas_gizi'));

		$this->load->view('layouts/header', $data);
		$this->load->view($view, $data);
		$this->load->view('layouts/footer', $data);
	}
}
