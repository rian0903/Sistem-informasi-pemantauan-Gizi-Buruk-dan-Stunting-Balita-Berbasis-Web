<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_auth();
		$this->load->model(array('pengukuran_model', 'wilayah_model'));
	}

	public function index()
	{
		$filters = array(
			'tanggal_dari' => trim((string) $this->input->get('tanggal_dari', TRUE)),
			'tanggal_sampai' => trim((string) $this->input->get('tanggal_sampai', TRUE)),
			'kecamatan_id' => (int) $this->input->get('kecamatan_id'),
			'kelurahan_id' => (int) $this->input->get('kelurahan_id'),
			'posyandu_id' => (int) $this->input->get('posyandu_id'),
			'jenis_kelamin' => trim((string) $this->input->get('jenis_kelamin', TRUE)),
		);

		$dashboard = $this->pengukuran_model->get_dashboard_data($filters, $this->assignedPosyanduIds);

		$this->render('dashboard/index', array(
			'page_title' => 'Dashboard Pemantauan Stunting & Gizi Buruk',
			'active_nav' => 'dashboard',
			'filters' => $filters,
			'summary' => $dashboard['summary'],
			'prioritas_list' => $dashboard['prioritas'],
			'tren_bulanan' => $dashboard['tren_bulanan'],
			'per_posyandu' => $dashboard['per_posyandu'],
			'per_wilayah' => $dashboard['per_wilayah'],
			'kecamatan_list' => $this->wilayah_model->list_kecamatan(),
			'kelurahan_list' => $this->wilayah_model->list_kelurahan(),
			'posyandu_list' => $this->wilayah_model->list_posyandu($this->assignedPosyanduIds, FALSE),
		));
	}
}
