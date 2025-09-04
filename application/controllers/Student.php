<?php
/*
============================================
Dosya: Student.php
Konum: /application/controllers/Student.php
Açıklama: Student Dashboard Controller
============================================
*/
defined('BASEPATH') OR exit('No direct script access allowed');

class Student extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        
        // Login kontrolü
        if (!$this->session->userdata('logged_in') || $this->session->userdata('user_type') !== 'student') {
            redirect('auth');
        }
    }

    /**
     * Student Dashboard
     */
    public function index()
    {
        $this->dashboard();
    }

    /**
     * Dashboard ana sayfası
     */
    public function dashboard()
    {
        $data = [
            'title' => 'Öğrenci Paneli - Dashboard',
            'user_name' => $this->session->userdata('user_name'),
            'user_email' => $this->session->userdata('user_email'),
            'user_type' => $this->session->userdata('user_type')
        ];

        // Basit dashboard view
        $this->load->view('student/dashboard', $data);
    }

    /**
     * Profil sayfası
     */
    public function profile()
    {
        $data = [
            'title' => 'Profilim',
            'user_name' => $this->session->userdata('user_name'),
            'user_email' => $this->session->userdata('user_email')
        ];

        echo "<h1>Öğrenci Profil Sayfası</h1>";
        echo "<p>İsim: " . $data['user_name'] . "</p>";
        echo "<p>Email: " . $data['user_email'] . "</p>";
        echo '<a href="' . base_url('auth/logout') . '">Çıkış Yap</a>';
    }
}