<?php
/*
============================================
Dosya: Auth_service.php
Konum: /application/libraries/Auth_service.php
Açıklama: Authentication Business Logic
============================================
*/
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth_service {

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Auth_model');
    }

    /**
     * Kullanıcı authentication
     */
    public function authenticate($email, $password, $remember_me = false)
    {
        // Kullanıcıyı bul
        $user = $this->CI->Auth_model->get_user_by_email($email);

        // Kullanıcı bulunamadı
        if (!$user) {
            return [
                'success' => false,
                'message' => 'Email veya şifre hatalı!'
            ];
        }

        // Hesap durumu kontrolü
        if ($user->status !== 'active') {
            return [
                'success' => false,
                'message' => 'Hesabınız aktif değil. Destek ile iletişime geçin.'
            ];
        }

        // Email doğrulama kontrolü
        if (!$user->email_verified) {
            return [
                'success' => false,
                'message' => 'Email adresinizi doğrulamanız gerekiyor.'
            ];
        }

        // Account lockout kontrolü
        if ($user->locked_until && strtotime($user->locked_until) > time()) {
            $remaining = ceil((strtotime($user->locked_until) - time()) / 60);
            return [
                'success' => false,
                'message' => "Hesabınız kilitli. {$remaining} dakika sonra tekrar deneyin."
            ];
        }

        // Şifre kontrolü
        if (!password_verify($password, $user->password)) {
            // Failed attempt count arttır
            $this->CI->Auth_model->increment_failed_attempts($user->id);
            
            return [
                'success' => false,
                'message' => 'Email veya şifre hatalı!'
            ];
        }

        // Başarılı giriş - session oluştur
        $session_data = $this->create_session($user, $remember_me);

        // User bilgilerini güncelle
        $this->CI->Auth_model->update_login_info($user->id);

        return [
            'success' => true,
            'message' => 'Giriş başarılı!',
            'user_type' => $user->user_type,
            'redirect_url' => $this->get_dashboard_url($user->user_type)
        ];
    }

    /**
     * Session oluştur
     */
    private function create_session($user, $remember_me = false)
    {
        // Session data
        $session_data = [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'user_name' => $user->name,
            'user_type' => $user->user_type,
            'logged_in' => true,
            'login_time' => time(),
            'last_activity' => time()
        ];

        $this->CI->session->set_userdata($session_data);

        // Remember me
        if ($remember_me) {
            $this->set_remember_token($user->id);
        }

        // Session regenerate (security)
        $this->CI->session->sess_regenerate(true);

        return $session_data;
    }

    /**
     * Remember me token oluştur
     */
    private function set_remember_token($user_id)
    {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

        // Database'e kaydet
        $this->CI->Auth_model->save_remember_token($user_id, $token, $expires);

        // Cookie oluştur
        $this->CI->input->set_cookie([
            'name' => 'remember_token',
            'value' => $token,
            'expire' => 86400 * 30, // 30 days
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    /**
     * Remember token ile giriş
     */
    public function login_by_remember_token($token)
    {
        $user = $this->CI->Auth_model->get_user_by_remember_token($token);

        if (!$user || $user->status !== 'active') {
            return ['success' => false];
        }

        // Session oluştur
        $this->create_session($user, false);

        // Login bilgilerini güncelle
        $this->CI->Auth_model->update_login_info($user->id);

        return [
            'success' => true,
            'user_type' => $user->user_type
        ];
    }

    /**
     * Çıkış işlemi
     */
    public function logout()
    {
        $user_id = $this->CI->session->userdata('user_id');

        // Remember token'ı temizle
        if ($user_id) {
            $this->CI->Auth_model->clear_remember_token($user_id);
        }

        // Cookie temizle
        delete_cookie('remember_token');

        // Session temizle
        $this->CI->session->sess_destroy();
    }

    /**
     * Giriş kontrolü
     */
    public function is_logged_in()
    {
        $logged_in = $this->CI->session->userdata('logged_in');
        $login_time = $this->CI->session->userdata('login_time');

        // Session timeout kontrolü (24 saat)
        if ($logged_in && $login_time && (time() - $login_time) > 86400) {
            $this->logout();
            return false;
        }

        return $logged_in === true;
    }

    /**
     * Kullanıcı yetkisi kontrolü
     */
    public function has_permission($required_role)
    {
        if (!$this->is_logged_in()) {
            return false;
        }

        $user_type = $this->CI->session->userdata('user_type');
        
        // Role hierarchy
        $roles = [
            'student' => 1,
            'mentor' => 2, 
            'admin' => 3
        ];

        $user_level = $roles[$user_type] ?? 0;
        $required_level = $roles[$required_role] ?? 0;

        return $user_level >= $required_level;
    }

    /**
     * Dashboard URL'i al
     */
    public function get_dashboard_url($user_type)
    {
        $urls = [
            'student' => base_url('student/dashboard'),
            'mentor' => base_url('mentor/dashboard'),
            'admin' => base_url('admin/dashboard')
        ];

        return $urls[$user_type] ?? base_url('auth');
    }

    /**
     * Dashboard'a yönlendir
     */
    public function redirect_to_dashboard()
    {
        $user_type = $this->CI->session->userdata('user_type');
        $redirect_url = $this->get_dashboard_url($user_type);
        redirect($redirect_url);
    }

    /**
     * Password reset email gönder
     */
    public function send_password_reset($email)
    {
        $user = $this->CI->Auth_model->get_user_by_email($email);

        if (!$user) {
            // Security: Don't reveal if email exists
            return [
                'type' => 'success',
                'message' => 'Eğer email adresiniz kayıtlıysa, şifre sıfırlama linki gönderildi.'
            ];
        }

        // Reset token oluştur
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $this->CI->Auth_model->save_password_reset_token($user->id, $token, $expires);

        // Email gönder (implement email service)
        // $this->CI->email->send_password_reset($user->email, $token);

        return [
            'type' => 'success',
            'message' => 'Şifre sıfırlama linki email adresinize gönderildi.'
        ];
    }

    /**
     * Mevcut kullanıcı bilgilerini al
     */
    public function get_current_user()
    {
        if (!$this->is_logged_in()) {
            return null;
        }

        $user_id = $this->CI->session->userdata('user_id');
        return $this->CI->Auth_model->get_user_by_id($user_id);
    }
}