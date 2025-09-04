<?php
/*
============================================
Dosya: Admin.php
Konum: /application/controllers/Admin.php  
Açıklama: Admin Dashboard Controller
============================================
*/
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        
        // Login kontrolü
        if (!$this->session->userdata('logged_in') || $this->session->userdata('user_type') !== 'admin') {
            redirect('auth');
        }
    }

    /**
     * Admin Dashboard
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
            'title' => 'Admin Paneli - Dashboard', 
            'user_name' => $this->session->userdata('user_name'),
            'user_email' => $this->session->userdata('user_email'),
            'user_type' => $this->session->userdata('user_type')
        ];

        echo "<div style='padding: 20px; font-family: Arial;'>";
        echo "<h1>⚙️ Admin Dashboard</h1>";
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; border: 1px solid #ffeaa7;'>";
        echo "<h3>Hoş Geldiniz, " . $data['user_name'] . "!</h3>";
        echo "<p><strong>Email:</strong> " . $data['user_email'] . "</p>";
        echo "<p><strong>Yetki:</strong> " . ucfirst($data['user_type']) . " (Tam Erişim)</p>";
        echo "</div>";
        
        echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;'>";
        
        echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px;'>";
        echo "<h4>👥 Kullanıcı Yönetimi</h4>";
        echo "<a href='" . base_url('admin/users') . "' style='color: #1976d2; text-decoration: none;'>Tüm Kullanıcılar →</a>";
        echo "</div>";
        
        echo "<div style='background: #f3e5f5; padding: 15px; border-radius: 8px;'>";
        echo "<h4>🎯 Eşleştirmeler</h4>";
        echo "<a href='" . base_url('admin/assignments') . "' style='color: #7b1fa2; text-decoration: none;'>Mentor-Öğrenci →</a>";
        echo "</div>";
        
        echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px;'>";
        echo "<h4>📊 Raporlar</h4>";
        echo "<a href='" . base_url('admin/reports') . "' style='color: #388e3c; text-decoration: none;'>İstatistikler →</a>";
        echo "</div>";
        
        echo "<div style='background: #ffebee; padding: 15px; border-radius: 8px;'>";
        echo "<h4>⚙️ Sistem</h4>";
        echo "<a href='" . base_url('admin/settings') . "' style='color: #d32f2f; text-decoration: none;'>Ayarlar →</a>";
        echo "</div>";
        
        echo "</div>";
        
        echo "<div style='margin: 30px 0;'>";
        echo "<a href='" . base_url('admin/profile') . "' style='display: inline-block; padding: 10px 20px; background: #17a2b8; color: white; text-decoration: none; border-radius: 5px; margin-right: 10px;'>👤 Profilim</a>";
        echo "<a href='" . base_url('auth/logout') . "' style='display: inline-block; padding: 10px 20px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px;'>🚪 Çıkış Yap</a>";
        echo "</div>";
        echo "</div>";
    }

    /**
     * Kullanıcılar
     */
    public function users()
    {
        echo "<h1>👥 Tüm Kullanıcılar</h1>";
        echo "<p>Bu sayfada sistem kullanıcılarının listesi ve yönetim paneli olacak.</p>";
        echo '<a href="' . base_url('admin/dashboard') . '">← Dashboard\'a Dön</a>';
    }

    /**
     * Eşleştirmeler
     */
    public function assignments()
    {
        echo "<h1>🎯 Mentor-Öğrenci Eşleştirmeleri</h1>";
        echo "<p>Bu sayfada mentor ve öğrenci eşleştirme yönetimi olacak.</p>";
        echo '<a href="' . base_url('admin/dashboard') . '">← Dashboard\'a Dön</a>';
    }

    /**
     * Profil
     */
    public function profile()
    {
        echo "<h1>👤 Admin Profil</h1>";
        echo "<p>İsim: " . $this->session->userdata('user_name') . "</p>";
        echo "<p>Email: " . $this->session->userdata('user_email') . "</p>";
        echo "<p>Yetki Seviyesi: Süper Admin</p>";
        echo '<a href="' . base_url('admin/dashboard') . '">← Dashboard\'a Dön</a>';
    }
}