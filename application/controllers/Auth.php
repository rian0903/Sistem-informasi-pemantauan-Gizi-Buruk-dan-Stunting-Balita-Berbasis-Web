<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
	public function login()
	{
		if ((int) $this->session->userdata('user_id') > 0)
		{
			redirect('dashboard');
			return;
		}

		if ($this->input->method(TRUE) === 'POST')
		{
			$username = trim((string) $this->input->post('username', TRUE));
			$password = (string) $this->input->post('password', FALSE);

			if ($username === '' || $password === '')
			{
				$this->session->set_flashdata('error', 'Username dan password wajib diisi.');
				redirect('auth/login');
				return;
			}

			$user = $this->user_model->find_by_username_for_login($username);
			if ($user && pg_bool($user['is_active']) && password_verify($password, $user['password_hash']))
			{
				$access = $this->user_model->find_active_with_access((int) $user['id']);
				if ( ! $access || empty($access['roles']))
				{
					$this->audit_model->log('LOGIN_BLOCKED_NO_ROLE', 'users', $user['id'], array('username' => $username), (int) $user['id'], $username);
					$this->session->set_flashdata('error', 'Akun belum memiliki peran aktif. Hubungi Admin.');
					redirect('auth/login');
					return;
				}

				$this->session->sess_regenerate(TRUE);
				$this->session->set_userdata(array(
					'user_id' => (int) $user['id'],
					'username' => $user['username'],
					'nama_lengkap' => $user['nama_lengkap'],
				));
				$this->user_model->touch_last_login((int) $user['id']);
				$this->audit_model->log('LOGIN_SUCCESS', 'users', $user['id'], array('roles' => $access['roles']), (int) $user['id'], $user['username']);
				redirect('dashboard');
				return;
			}

			$this->audit_model->log('LOGIN_FAILED', 'users', NULL, array('username' => $username), NULL, $username);
			$this->session->set_flashdata('error', 'Username atau password tidak valid, atau akun tidak aktif.');
			redirect('auth/login');
			return;
		}

		$this->load->view('auth/login');
	}

	public function logout()
	{
		$uid = (int) $this->session->userdata('user_id');
		$uname = (string) $this->session->userdata('username');
		if ($uid > 0)
		{
			$this->audit_model->log('LOGOUT', 'users', $uid, array(), $uid, $uname);
		}
		$this->session->sess_destroy();
		redirect('auth/login');
	}
}
