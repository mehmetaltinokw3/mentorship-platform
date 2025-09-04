<?php
/*
============================================
Dosya: Auth_model.php
Konum: /application/models/Auth_model.php
Açıklama: Authentication Database Operations - Fixed Complete Version
============================================
*/
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth_model extends CI_Model {

    /**
     * Email ile kullanıcı al
     */
    public function get_user_by_email($email)
    {
        $this->db->select('u.*, up.package_type, up.expertise, up.admin_role, up.avatar');
        $this->db->from('users u');
        $this->db->join('user_profiles up', 'up.user_id = u.id', 'left');
        $this->db->where('u.email', $email);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    /**
     * ID ile kullanıcı al
     */
    public function get_user_by_id($user_id)
    {
        $this->db->select('u.*, up.package_type, up.expertise, up.admin_role, up.avatar, up.bio');
        $this->db->from('users u');
        $this->db->join('user_profiles up', 'up.user_id = u.id', 'left');
        $this->db->where('u.id', $user_id);
        $this->db->where('u.status', 'active');
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    /**
     * Remember token ile kullanıcı al
     */
    public function get_user_by_remember_token($token)
    {
        $this->db->select('u.*, up.package_type');
        $this->db->from('users u');
        $this->db->join('user_profiles up', 'up.user_id = u.id', 'left');
        $this->db->where('u.remember_token', $token);
        $this->db->where('u.status', 'active');
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    /**
     * Login bilgilerini güncelle
     */
    public function update_login_info($user_id)
    {
        $data = [
            'last_login' => date('Y-m-d H:i:s'),
            'last_login_ip' => $this->input->ip_address(),
            'failed_login_attempts' => 0, // Reset failed attempts
            'locked_until' => NULL // Clear any lock
        ];

        $this->db->where('id', $user_id);
        return $this->db->update('users', $data);
    }

    /**
     * Başarısız giriş denemesi sayısını arttır
     */
    public function increment_failed_attempts($user_id)
    {
        $this->db->set('failed_login_attempts', 'failed_login_attempts + 1', FALSE);
        $this->db->where('id', $user_id);
        return $this->db->update('users');
    }

    /**
     * Kullanıcıyı kilitle
     */
    public function lock_user($email, $lock_until)
    {
        $data = [
            'locked_until' => $lock_until,
            'failed_login_attempts' => 0
        ];

        $this->db->where('email', $email);
        return $this->db->update('users', $data);
    }

    /**
     * Remember token kaydet
     */
    public function save_remember_token($user_id, $token, $expires)
    {
        $data = [
            'remember_token' => $token,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $this->db->where('id', $user_id);
        return $this->db->update('users', $data);
    }

    /**
     * Remember token temizle
     */
    public function clear_remember_token($user_id)
    {
        $data = [
            'remember_token' => NULL,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $this->db->where('id', $user_id);
        return $this->db->update('users', $data);
    }

    /**
     * Password reset token kaydet
     */
    public function save_password_reset_token($user_id, $token, $expires)
    {
        $data = [
            'password_reset_token' => $token,
            'password_reset_expires' => $expires,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $this->db->where('id', $user_id);
        return $this->db->update('users', $data);
    }

    /**
     * Login denemesini logla
     */
    public function log_login_attempt($data)
    {
        return $this->db->insert('login_attempts', $data);
    }

    /**
     * IP bazlı son başarısız denemeleri al
     */
    public function get_recent_failed_attempts_by_ip($ip_address, $minutes = 15)
    {
        $since = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));
        
        $this->db->where('ip_address', $ip_address);
        $this->db->where('success', 0);
        $this->db->where('attempted_at >=', $since);
        
        return $this->db->count_all_results('login_attempts');
    }

    /**
     * Email bazlı son başarısız denemeleri al
     */
    public function get_recent_failed_attempts_by_email($email, $minutes = 30)
    {
        $since = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));
        
        $this->db->where('email', $email);
        $this->db->where('success', 0);
        $this->db->where('attempted_at >=', $since);
        
        return $this->db->count_all_results('login_attempts');
    }

    /**
     * Eski login attempt kayıtlarını temizle
     */
    public function cleanup_old_login_attempts($days = 30)
    {
        $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        $this->db->where('attempted_at <', $cutoff);
        return $this->db->delete('login_attempts');
    }

    /**
     * Kullanıcı istatistikleri
     */
    public function get_user_stats()
    {
        // Total users by type
        $this->db->select('user_type, COUNT(*) as count');
        $this->db->from('users');
        $this->db->where('status', 'active');
        $this->db->group_by('user_type');
        $user_counts = $this->db->get()->result();

        // Recent logins (last 24h)
        $since = date('Y-m-d H:i:s', strtotime('-24 hours'));
        $this->db->where('last_login >=', $since);
        $recent_logins = $this->db->count_all_results('users');

        // Failed attempts today
        $today = date('Y-m-d 00:00:00');
        $this->db->where('attempted_at >=', $today);
        $this->db->where('success', 0);
        $failed_today = $this->db->count_all_results('login_attempts');

        return [
            'user_counts' => $user_counts,
            'recent_logins' => $recent_logins,
            'failed_attempts_today' => $failed_today
        ];
    }

    /**
     * Mentor'ün öğrencilerini al
     */
    public function get_mentor_students($mentor_id)
    {
        $this->db->select('u.id, u.name, u.email, u.phone, u.last_login, up.package_type, msa.assigned_at, msa.status as assignment_status');
        $this->db->from('users u');
        $this->db->join('user_profiles up', 'up.user_id = u.id');
        $this->db->join('mentor_student_assignments msa', 'msa.student_id = u.id');
        $this->db->where('msa.mentor_id', $mentor_id);
        $this->db->where('msa.status', 'active');
        $this->db->where('u.status', 'active');
        $this->db->order_by('msa.assigned_at', 'DESC');

        return $this->db->get()->result();
    }

    /**
     * Mentor'ün öğrenciye erişimi var mı?
     */
    public function mentor_has_student_access($mentor_id, $student_id)
    {
        $this->db->where('mentor_id', $mentor_id);
        $this->db->where('student_id', $student_id);
        $this->db->where('status', 'active');
        
        return $this->db->get('mentor_student_assignments')->num_rows() > 0;
    }

    /**
     * Öğrenci-Mentor eşleştirmesi (Admin için)
     */
    public function assign_student_to_mentor($student_id, $mentor_id, $assigned_by, $package_type)
    {
        // Önce mevcut eşleştirmeyi kapat
        $this->db->where('student_id', $student_id);
        $this->db->where('status', 'active');
        $this->db->update('mentor_student_assignments', ['status' => 'completed']);

        // Yeni eşleştirme
        $data = [
            'mentor_id' => $mentor_id,
            'student_id' => $student_id,
            'assigned_by' => $assigned_by,
            'package_type' => $package_type,
            'status' => 'active'
        ];

        return $this->db->insert('mentor_student_assignments', $data);
    }

    /**
     * Şifre güncelle
     */
    public function update_password($user_id, $new_password)
    {
        $data = [
            'password' => password_hash($new_password, PASSWORD_DEFAULT),
            'password_reset_token' => NULL,
            'password_reset_expires' => NULL,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $this->db->where('id', $user_id);
        return $this->db->update('users', $data);
    }

    /**
     * Profil güncelle
     */
    public function update_profile($user_id, $profile_data)
    {
        // Users tablosu için alanlar
        $user_fields = ['name', 'email', 'phone'];
        $user_data = array_intersect_key($profile_data, array_flip($user_fields));
        
        if (!empty($user_data)) {
            $user_data['updated_at'] = date('Y-m-d H:i:s');
            $this->db->where('id', $user_id);
            $this->db->update('users', $user_data);
        }

        // User_profiles tablosu için alanlar
        $profile_fields = ['package_type', 'expertise', 'experience_years', 'admin_role', 'avatar', 'bio'];
        $profile_update = array_intersect_key($profile_data, array_flip($profile_fields));
        
        if (!empty($profile_update)) {
            $profile_update['updated_at'] = date('Y-m-d H:i:s');
            
            // Upsert operation
            $this->db->where('user_id', $user_id);
            if ($this->db->get('user_profiles')->num_rows() > 0) {
                $this->db->where('user_id', $user_id);
                $this->db->update('user_profiles', $profile_update);
            } else {
                $profile_update['user_id'] = $user_id;
                $this->db->insert('user_profiles', $profile_update);
            }
        }

        return true;
    }

    /**
     * Tüm aktif kullanıcıları al (Admin için)
     */
    public function get_all_users($user_type = null, $limit = null, $offset = null)
    {
        $this->db->select('u.*, up.package_type, up.expertise, up.admin_role');
        $this->db->from('users u');
        $this->db->join('user_profiles up', 'up.user_id = u.id', 'left');
        $this->db->where('u.status', 'active');
        
        if ($user_type) {
            $this->db->where('u.user_type', $user_type);
        }
        
        if ($limit) {
            $this->db->limit($limit, $offset);
        }
        
        $this->db->order_by('u.created_at', 'DESC');
        
        return $this->db->get()->result();
    }

    /**
     * Kullanıcı sayısını al
     */
    public function count_users($user_type = null)
    {
        $this->db->from('users');
        $this->db->where('status', 'active');
        
        if ($user_type) {
            $this->db->where('user_type', $user_type);
        }
        
        return $this->db->count_all_results();
    }

    /**
     * Yeni kullanıcı oluştur
     */
    public function create_user($user_data, $profile_data = [])
    {
        $this->db->trans_start();
        
        // Users tablosuna ekle
        $user_insert = [
            'name' => $user_data['name'],
            'email' => $user_data['email'],
            'phone' => $user_data['phone'] ?? null,
            'password' => password_hash($user_data['password'], PASSWORD_DEFAULT),
            'user_type' => $user_data['user_type'],
            'status' => $user_data['status'] ?? 'active',
            'email_verified' => $user_data['email_verified'] ?? 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->insert('users', $user_insert);
        $user_id = $this->db->insert_id();
        
        // Profile tablosuna ekle
        if (!empty($profile_data)) {
            $profile_insert = array_merge($profile_data, [
                'user_id' => $user_id,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            $this->db->insert('user_profiles', $profile_insert);
        }
        
        $this->db->trans_complete();
        
        return $this->db->trans_status() ? $user_id : false;
    }

    /**
     * Kullanıcı durumunu güncelle
     */
    public function update_user_status($user_id, $status)
    {
        $data = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->where('id', $user_id);
        return $this->db->update('users', $data);
    }

    /**
     * Email doğrulama
     */
    public function verify_email($user_id)
    {
        $data = [
            'email_verified' => 1,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->where('id', $user_id);
        return $this->db->update('users', $data);
    }

    /**
     * Password reset token ile kullanıcı al
     */
    public function get_user_by_reset_token($token)
    {
        $this->db->select('*');
        $this->db->where('password_reset_token', $token);
        $this->db->where('password_reset_expires >', date('Y-m-d H:i:s'));
        $this->db->where('status', 'active');
        
        return $this->db->get('users')->row();
    }
}