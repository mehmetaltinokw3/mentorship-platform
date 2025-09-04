<?php
/*
============================================
Dosya: Mentor.php  
Konum: /application/controllers/Mentor.php
Açıklama: Mentor Dashboard Controller
============================================
*/
defined('BASEPATH') OR exit('No direct script access allowed');

class Mentor extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        
        // Login kontrolü
        if (!$this->session->userdata('logged_in') || $this->session->userdata('user_type') !== 'mentor') {
            redirect('auth');
        }
    }

    /**
     * Mentor Dashboard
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
            'title' => 'Mentor Paneli - Dashboard',
            'user_name' => $this->session->userdata('user_name'),
            'user_email' => $this->session->userdata('user_email'),
            'user_type' => $this->session->userdata('user_type')
        ];

        echo "<div style='padding: 20px; font-family: Arial;'>";
        echo "<h1>🎓 Mentor Dashboard</h1>";
        echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3>Hoş Geldiniz, " . $data['user_name'] . "!</h3>";
        echo "<p><strong>Email:</strong> " . $data['user_email'] . "</p>";
        echo "<p><strong>Rol:</strong> " . ucfirst($data['user_type']) . "</p>";
        echo "</div>";
        
        echo "<div style='margin: 20px 0;'>";
        echo "<h4>📊 Hızlı İşlemler:</h4>";
        echo "<a href='" . base_url('mentor/students') . "' style='display: inline-block; padding: 10px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Öğrencilerim</a>";
        echo "<a href='" . base_url('mentor/profile') . "' style='display: inline-block; padding: 10px 15px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Profilim</a>";
        echo "<a href='" . base_url('auth/logout') . "' style='display: inline-block; padding: 10px 15px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px;'>Çıkış Yap</a>";
        echo "</div>";
        echo "</div>";
    }

    /**
     * Öğrencilerim
     */
    public function students()
    {
        echo "<h1>📚 Öğrencilerim</h1>";
        echo "<p>Bu sayfada mentör olarak atanmış olduğunuz öğrencilerin listesi görüntülenecek.</p>";
        echo '<a href="' . base_url('mentor/dashboard') . '">← Dashboard\'a Dön</a>';
    }

    /**
     * Profil sayfası
     */
    public function profile()
    {
        echo "<h1>👤 Mentor Profil</h1>";
        echo "<p>İsim: " . $this->session->userdata('user_name') . "</p>";
        echo "<p>Email: " . $this->session->userdata('user_email') . "</p>";
        echo '<a href="' . base_url('mentor/dashboard') . '">← Dashboard\'a Dön</a>';
    }
}