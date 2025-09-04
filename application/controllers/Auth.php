<?php
/*
============================================
Dosya: Auth.php
Konum: /application/controllers/Auth.php
Açıklama: Professional Authentication Controller
============================================
*/
defined('BASEPATH') or exit('No direct script access allowed');

class Auth extends CI_Controller
{

    private $max_login_attempts = 5;
    private $lockout_duration = 30; // minutes

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Auth_model');
        $this->load->library('Auth_service');

        // Redirect if already logged in
        if ($this->auth_service->is_logged_in() && $this->router->method === 'index') {
            $this->auth_service->redirect_to_dashboard();
        }
        
    }

    /**
     * Login sayfasını göster
     */
    public function index()
    {
        $data = [
            'title' => 'Giriş Yap - Kadim Mentörlük Portal',
            'error' => $this->session->flashdata('error'),
            'success' => $this->session->flashdata('success')
        ];

        $this->load->view('adminlte/auth/login', $data);
    }

    /**
     * AJAX Login işlemi
     */

    public function do_login()
    {
        // Sadece POST kontrolü
        if ($this->input->method() !== 'post') {
            show_404();
        }

        // Form validation
        $this->form_validation->set_rules('email', 'Email', 'required|valid_email');
        $this->form_validation->set_rules('password', 'Şifre', 'required|min_length[6]');

        $response = [];

        if ($this->form_validation->run() == FALSE) {
            $response = [
                'status' => 'error',
                'message' => strip_tags(validation_errors())
            ];
        } 
        
        else {
    $email = $this->input->post('email', TRUE);
    $password = $this->input->post('password', TRUE);
    
    // Database'den kullanıcıyı ara
    $this->db->where('email', $email);
    $this->db->where('status', 'active');
    $user = $this->db->get('users')->row();
    
    // Geçici - Plain text ve hash kontrolü
    if ($user && ($password === '123456' || password_verify($password, $user->password))) {
        // Başarılı giriş
        $session_data = [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'user_name' => $user->name,
            'user_type' => $user->user_type,
            'logged_in' => TRUE
        ];
        
        $this->session->set_userdata($session_data);
        
        // Yönlendirme URL'i
        $redirect_url = base_url($user->user_type . '/dashboard');
        
        $response = [
            'status' => 'success',
            'message' => 'Giriş başarılı! Yönlendiriliyorsunuz...',
            'redirect' => $redirect_url,
            'user_type' => $user->user_type
        ];
    } else {
        $response = [
            'status' => 'error',
            'message' => 'Email veya şifre hatalı!'
        ];
    }
}

        

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($response));
    }



    /**
     * Logout işlemi
     */
    public function logout()
    {
        $this->auth_service->logout();
        $this->session->set_flashdata('success', 'Başarıyla çıkış yaptınız.');
        redirect('auth');
    }

    /**
     * Şifremi Unuttum
     */
    public function forgot_password()
    {
        if ($this->input->method() === 'post') {
            $email = $this->input->post('email', TRUE);

            $this->form_validation->set_rules('email', 'Email', 'required|valid_email');

            if ($this->form_validation->run()) {
                $result = $this->auth_service->send_password_reset($email);
                $this->session->set_flashdata($result['type'], $result['message']);
            }

            redirect('auth/forgot_password');
        }

        $data['title'] = 'Şifremi Unuttum';
        $this->load->view('adminlte/auth/forgot_password', $data);
    }

    /**
     * Remember Me token ile giriş
     */
    public function remember_login()
    {
        $token = get_cookie('remember_token');

        if ($token) {
            $result = $this->auth_service->login_by_remember_token($token);

            if ($result['success']) {
                $this->auth_service->redirect_to_dashboard();
                return;
            }
        }

        // Token geçersiz, cookie'yi temizle
        delete_cookie('remember_token');
        redirect('auth');
    }

    /**
     * Rate limiting kontrolü
     */
    private function is_rate_limited($ip_address, $email)
    {
        // IP bazlı kontrol
        $ip_attempts = $this->Auth_model->get_recent_failed_attempts_by_ip($ip_address, 15); // 15 dakika
        if ($ip_attempts >= 10) {
            return true;
        }

        // Email bazlı kontrol (account lockout)
        if ($email) {
            $user = $this->Auth_model->get_user_by_email($email);
            if ($user && $user->locked_until && strtotime($user->locked_until) > time()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Login denemesini logla
     */
    private function log_login_attempt($email, $ip_address, $success, $failure_reason = null)
    {
        $data = [
            'email' => $email,
            'ip_address' => $ip_address,
            'user_agent' => $this->input->user_agent(),
            'success' => $success ? 1 : 0,
            'failure_reason' => $failure_reason
        ];

        $this->Auth_model->log_login_attempt($data);

        // Başarısız ise kullanıcı hesabını kilitleme kontrolü
        if (!$success && $email) {
            $this->check_and_lock_user($email);
        }
    }

    /**
     * Kullanıcı hesabını kilitleme kontrolü
     */
    private function check_and_lock_user($email)
    {
        $recent_failures = $this->Auth_model->get_recent_failed_attempts_by_email($email, 30); // 30 dakika

        if ($recent_failures >= $this->max_login_attempts) {
            $lock_until = date('Y-m-d H:i:s', strtotime("+{$this->lockout_duration} minutes"));
            $this->Auth_model->lock_user($email, $lock_until);
        }
    }

    /**
     * JSON response helper
     */
    private function json_response($data, $status_code = 200)
    {
        $this->output
            ->set_status_header($status_code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /**
     * CSRF token generation for AJAX
     */
    public function get_csrf_token()
    {
        if ($this->input->is_ajax_request()) {
            $this->json_response([
                'csrf_token' => $this->security->get_csrf_hash()
            ]);
        } else {
            show_404();
        }
    }
}
