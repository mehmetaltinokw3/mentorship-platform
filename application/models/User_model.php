<?php
/*
============================================
Dosya: User_model.php
Konum: /application/models/User_model.php
Açıklama: Multi-user authentication model (Student/Mentor/Admin)  
============================================
*/
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model {

    private $tables = [
        'student' => 'students',
        'mentor' => 'mentors', 
        'admin' => 'admins'
    ];

    /**
     * Kullanıcı doğrulama (tüm user type'lar için)
     */
    public function validate_user($email, $password)
    {
        foreach ($this->tables as $user_type => $table) {
            $user = $this->check_user_in_table($table, $email, $password);
            if ($user) {
                $user->user_type = $user_type;
                return $user;
            }
        }
        return FALSE;
    }

    /**
     * Belirtilen tabloda kullanıcı kontrolü
     */
    private function check_user_in_table($table, $email, $password)
    {
        $this->db->select('id, name, email, password, status');
        $this->db->where('email', $email);
        $this->db->where('status', 'active');
        $this->db->limit(1);
        
        $query = $this->db->get($table);
        
        if ($query->num_rows() == 1) {
            $user = $query->row();
            if (password_verify($password, $user->password)) {
                return $user;
            }
        }
        return FALSE;
    }

    /**
     * Son giriş zamanını güncelle
     */
    public function update_last_login($user_id, $user_type)
    {
        $table = $this->tables[$user_type] ?? FALSE;
        if (!$table) return FALSE;

        $data = [
            'last_login' => date('Y-m-d H:i:s'),
            'last_login_ip' => $this->input->ip_address()
        ];

        $this->db->where('id', $user_id);
        return $this->db->update($table, $data);
    }

    /**
     * User bilgilerini getir
     */
    public function get_user($user_id, $user_type)
    {
        $table = $this->tables[$user_type] ?? FALSE;
        if (!$table) return FALSE;

        $this->db->select('id, name, email, status, created_at, last_login');
        
        // Tabloya özel ek alanlar
        switch($user_type) {
            case 'student':
                $this->db->select('phone, package_type');
                break;
            case 'mentor':
                $this->db->select('phone, expertise, experience_years');
                break;
            case 'admin':
                $this->db->select('role, permissions');
                break;
        }

        $this->db->where('id', $user_id);
        $this->db->where('status', 'active');
        
        $query = $this->db->get($table);
        
        if ($query->num_rows() == 1) {
            $user = $query->row();
            $user->user_type = $user_type;
            return $user;
        }
        return FALSE;
    }

    /**
     * Email ile kullanıcı ara (şifre sıfırlama için)
     */
    public function get_user_by_email($email)
    {
        foreach ($this->tables as $user_type => $table) {
            $this->db->select('id, name, email, status');
            $this->db->where('email', $email);
            $this->db->where('status', 'active');
            
            $query = $this->db->get($table);
            
            if ($query->num_rows() == 1) {
                $user = $query->row();
                $user->user_type = $user_type;
                return $user;
            }
        }
        return FALSE;
    }

    /**
     * Şifre güncelle
     */
    public function update_password($user_id, $user_type, $new_password)
    {
        $table = $this->tables[$user_type] ?? FALSE;
        if (!$table) return FALSE;

        $data = [
            'password' => password_hash($new_password, PASSWORD_DEFAULT),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $this->db->where('id', $user_id);
        return $this->db->update($table, $data);
    }

    /**
     * Mentor'ün öğrencilerini getir
     */
    public function get_mentor_students($mentor_id)
    {
        $this->db->select('s.id, s.name, s.email, s.phone, s.package_type, msa.assigned_date, msa.status as assignment_status');
        $this->db->from('students s');
        $this->db->join('mentor_student_assignments msa', 'msa.student_id = s.id');
        $this->db->where('msa.mentor_id', $mentor_id);
        $this->db->where('msa.status', 'active');
        $this->db->where('s.status', 'active');
        
        return $this->db->get()->result();
    }

    /**
     * Mentor'ün belirli öğrenciye erişimi var mı?
     */
    public function mentor_has_student_access($mentor_id, $student_id)
    {
        $this->db->where('mentor_id', $mentor_id);
        $this->db->where('student_id', $student_id);
        $this->db->where('status', 'active');
        
        return $this->db->get('mentor_student_assignments')->num_rows() > 0;
    }

    /**
     * Admin: Öğrenci-Mentor eşleştir
     */
    public function assign_student_to_mentor($student_id, $mentor_id, $package_type)
    {
        // Önce mevcut aktif eşleştirmeyi pasif yap
        $this->db->where('student_id', $student_id);
        $this->db->where('status', 'active');
        $this->db->update('mentor_student_assignments', ['status' => 'completed']);

        // Yeni eşleştirme oluştur
        $data = [
            'mentor_id' => $mentor_id,
            'student_id' => $student_id,
            'package_type' => $package_type,
            'status' => 'active'
        ];

        return $this->db->insert('mentor_student_assignments', $data);
    }
}