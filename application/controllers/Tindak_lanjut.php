<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Tindak_lanjut extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_auth();
		$this->load->model(array('tindak_lanjut_model', 'pengukuran_model', 'wilayah_model'));
	}

	public function index()
	{
		$filters = array(
			'status_selesai' => $this->input->get('status_selesai', TRUE),
			'posyandu_id' => (int) $this->input->get('posyandu_id'),
		);

		$selectedPgId = (int) $this->input->get('pengukuran_id');

		$this->render('tindak_lanjut/index', array(
			'page_title' => 'Tindak Lanjut & Intervensi Gizi',
			'active_nav' => 'tindak_lanjut',
			'tindak_lanjut_list' => $this->tindak_lanjut_model->list_all($filters, $this->assignedPosyanduIds, 150),
			'pending_measurements' => $this->tindak_lanjut_model->list_pending_measurements($this->assignedPosyanduIds),
			'posyandu_list' => $this->wilayah_model->list_posyandu($this->assignedPosyanduIds, FALSE),
			'selected_pengukuran_id' => $selectedPgId,
			'filters' => $filters,
		));
	}

	public function store()
	{
		$this->require_post();
		$this->require_write_access();
		$this->require_role(array('admin', 'petugas_gizi'));

		$this->form_validation->set_rules('pengukuran_id', 'Pengukuran', 'required|integer|greater_than[0]');
		$this->form_validation->set_rules('jenis_tindakan', 'Jenis Tindakan', 'required|in_list[Konseling,PMT,Kunjungan Rumah,Rujukan Puskesmas,Rujukan Rumah Sakit]');
		$this->form_validation->set_rules('catatan', 'Catatan Tindak Lanjut', 'trim|required');
		$this->form_validation->set_rules('tanggal_tindakan', 'Tanggal Tindakan', 'trim|required');

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error', validation_errors(' ', ' '));
			redirect('tindak_lanjut');
			return;
		}

		$pengukuranId = (int) $this->input->post('pengukuran_id');
		$pg = $this->pengukuran_model->find_by_id($pengukuranId);
		if ( ! $pg)
		{
			$this->session->set_flashdata('error', 'Data pengukuran tidak ditemukan.');
			redirect('tindak_lanjut');
			return;
		}

		$data = array(
			'pengukuran_id' => $pengukuranId,
			'balita_id' => (int) $pg['balita_id'],
			'jenis_tindakan' => trim((string) $this->input->post('jenis_tindakan', TRUE)),
			'catatan' => trim((string) $this->input->post('catatan', TRUE)),
			'tanggal_tindakan' => trim((string) $this->input->post('tanggal_tindakan', TRUE)),
			'tanggal_kontrol' => trim((string) $this->input->post('tanggal_kontrol', TRUE)),
			'status_selesai' => $this->input->post('status_selesai') === '1',
			'petugas_id' => (int) $this->currentUser['id'],
		);

		$newId = $this->tindak_lanjut_model->create($data);
		$this->audit_model->log('TINDAK_LANJUT_CREATE', 'tindak_lanjut', $newId, array(
			'pengukuran_id' => $pengukuranId,
			'balita_id' => (int) $pg['balita_id'],
			'jenis_tindakan' => $data['jenis_tindakan'],
		));

		$this->session->set_flashdata('success', 'Tindak lanjut berhasil dicatat.');
		if ($this->input->post('return_to') === 'balita')
		{
			redirect('balita/show/'.(int) $pg['balita_id']);
			return;
		}
		redirect('tindak_lanjut');
	}

	public function complete($id)
	{
		$this->require_post();
		$this->require_write_access();
		$this->require_role(array('admin', 'petugas_gizi'));

		$tl = $this->tindak_lanjut_model->find_by_id((int) $id);
		if ( ! $tl)
		{
			show_404();
		}

		$this->tindak_lanjut_model->mark_complete((int) $id);
		$this->audit_model->log('TINDAK_LANJUT_COMPLETE', 'tindak_lanjut', (int) $id, array('balita_id' => (int) $tl['balita_id']));
		$this->session->set_flashdata('success', 'Tindak lanjut ditandai selesai.');

		if ($this->input->post('return_to') === 'balita')
		{
			redirect('balita/show/'.(int) $tl['balita_id']);
			return;
		}
		redirect('tindak_lanjut');
	}
}
