<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Balita extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_auth();
		$this->load->model(array('balita_model', 'wilayah_model', 'pengukuran_model', 'tindak_lanjut_model'));
	}

	public function index()
	{
		$filters = array(
			'q' => trim((string) $this->input->get('q', TRUE)),
			'posyandu_id' => (int) $this->input->get('posyandu_id'),
			'jenis_kelamin' => trim((string) $this->input->get('jenis_kelamin', TRUE)),
			'is_active' => $this->input->get('is_active', TRUE),
		);

		$this->render('balita/index', array(
			'page_title' => 'Data Balita',
			'active_nav' => 'balita',
			'balita_list' => $this->balita_model->list_balita($filters, $this->assignedPosyanduIds),
			'posyandu_list' => $this->wilayah_model->list_posyandu($this->assignedPosyanduIds, FALSE),
			'filters' => $filters,
		));
	}

	public function create()
	{
		$this->require_write_access();
		$this->require_role(array('admin', 'kader', 'petugas_gizi'));

		$this->render('balita/form', array(
			'page_title' => 'Tambah Data Balita',
			'active_nav' => 'balita',
			'balita' => NULL,
			'posyandu_list' => $this->wilayah_model->list_posyandu($this->assignedPosyanduIds, TRUE),
		));
	}

	public function store()
	{
		$this->require_post();
		$this->require_write_access();
		$this->require_role(array('admin', 'kader', 'petugas_gizi'));
		$this->save_balita(NULL);
	}

	public function edit($id)
	{
		$this->require_write_access();
		$this->require_role(array('admin', 'kader', 'petugas_gizi'));

		$balita = $this->balita_model->find_by_id((int) $id);
		if ( ! $balita)
		{
			show_404();
		}
		$this->assert_posyandu_access((int) $balita['posyandu_id']);

		$this->render('balita/form', array(
			'page_title' => 'Ubah Data Balita',
			'active_nav' => 'balita',
			'balita' => $balita,
			'posyandu_list' => $this->wilayah_model->list_posyandu($this->assignedPosyanduIds, FALSE),
		));
	}

	public function update($id)
	{
		$this->require_post();
		$this->require_write_access();
		$this->require_role(array('admin', 'kader', 'petugas_gizi'));

		$balita = $this->balita_model->find_by_id((int) $id);
		if ( ! $balita)
		{
			show_404();
		}
		$this->assert_posyandu_access((int) $balita['posyandu_id']);
		$this->save_balita((int) $id);
	}

	public function show($id)
	{
		$balita = $this->balita_model->find_by_id((int) $id);
		if ( ! $balita)
		{
			show_404();
		}
		$this->assert_posyandu_access((int) $balita['posyandu_id']);

		$pengukuranList = $this->pengukuran_model->list_by_balita((int) $id);
		$tindakLanjutList = $this->tindak_lanjut_model->list_by_balita((int) $id);

		$this->render('balita/show', array(
			'page_title' => 'Profil & Riwayat Pertumbuhan: '.$balita['nama'],
			'active_nav' => 'balita',
			'balita' => $balita,
			'pengukuran_list' => $pengukuranList,
			'tindak_lanjut_list' => $tindakLanjutList,
		));
	}

	private function save_balita(?int $id): void
	{
		$this->form_validation->set_rules('nama', 'Nama Balita', 'trim|required|max_length[120]');
		$this->form_validation->set_rules('nik', 'NIK Balita', 'trim|max_length[20]');
		$this->form_validation->set_rules('nik_orang_tua', 'NIK Orang Tua/Wali', 'trim|required|min_length[8]|max_length[20]');
		$this->form_validation->set_rules('jenis_kelamin', 'Jenis Kelamin', 'required|in_list[L,P]');
		$this->form_validation->set_rules('tanggal_lahir', 'Tanggal Lahir', 'trim|required');
		$this->form_validation->set_rules('nama_ibu_wali', 'Nama Ibu/Wali', 'trim|required|max_length[120]');
		$this->form_validation->set_rules('alamat', 'Alamat', 'trim|required');
		$this->form_validation->set_rules('posyandu_id', 'Posyandu', 'required|integer|greater_than[0]');

		$redirectBack = $id ? 'balita/edit/'.$id : 'balita/create';
		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error', validation_errors(' ', ' '));
			redirect($redirectBack);
			return;
		}

		$posyanduId = (int) $this->input->post('posyandu_id');
		$this->assert_posyandu_access($posyanduId);

		$tglLahirStr = trim((string) $this->input->post('tanggal_lahir', TRUE));
		$tglLahir = DateTimeImmutable::createFromFormat('!Y-m-d', $tglLahirStr);
		$today = new DateTimeImmutable('today');
		if ($tglLahir === FALSE || $tglLahir > $today)
		{
			$this->session->set_flashdata('error', 'Tanggal lahir tidak valid atau tidak boleh melebihi hari ini.');
			redirect($redirectBack);
			return;
		}

		$nik = trim((string) $this->input->post('nik', TRUE));
		if ($nik !== '' && $this->balita_model->nik_exists($nik, $id))
		{
			$this->session->set_flashdata('error', 'NIK balita sudah terdaftar pada anak lain.');
			redirect($redirectBack);
			return;
		}

		$data = array(
			'nik' => $nik,
			'nik_orang_tua' => trim((string) $this->input->post('nik_orang_tua', TRUE)),
			'nama' => trim((string) $this->input->post('nama', TRUE)),
			'jenis_kelamin' => trim((string) $this->input->post('jenis_kelamin', TRUE)),
			'tanggal_lahir' => $tglLahirStr,
			'nama_ibu_wali' => trim((string) $this->input->post('nama_ibu_wali', TRUE)),
			'no_kontak' => trim((string) $this->input->post('no_kontak', TRUE)),
			'alamat' => trim((string) $this->input->post('alamat', TRUE)),
			'posyandu_id' => $posyanduId,
			'is_active' => $this->input->post('is_active') === '1',
		);

		$savedId = $this->balita_model->save_balita($data, (int) $this->currentUser['id'], $id);
		$this->audit_model->log(
			$id ? 'BALITA_UPDATE' : 'BALITA_CREATE',
			'balita',
			$savedId,
			array('nama' => $data['nama'], 'posyandu_id' => $posyanduId, 'is_active' => $data['is_active'])
		);

		$this->session->set_flashdata('success', 'Data balita berhasil disimpan.');
		redirect('balita/show/'.$savedId);
	}
}
