<?php

namespace App\Controllers;

class SettingsController extends BaseController
{
    protected $session;
    protected $db;

    public function __construct()
    {
        $this->session = \Config\Services::session();
        $this->db      = \Config\Database::connect();
    }

    public function index()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');

        $settings = $this->getSettings();
        $users    = $this->db->table('users')->get()->getResultArray();

        $logs = [];
        try {
            // activity_logs' real columns are id/user_id/module/action/logged_at
            // — no description/created_at/ip_address (an older migration
            // proposed those, but the live table was never built that way).
            $logs = $this->db->table('activity_logs')
                             ->orderBy('id', 'DESC')
                             ->limit(50)
                             ->get()->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'SettingsController::index activity_logs fetch failed: ' . $e->getMessage());
        }

        $data = [
            'title'         => 'System Settings',
            'settings'      => $settings,
            'users'         => $users,
            'logs'          => $logs,
            'sys_info'      => [
                'version'  => 'v2.4.1',
                'server'   => 'Active',
                'database' => 'Connected',
                'gps'      => 'Connected',
                'calendar' => 'Connected',
                'ai'       => 'Connected',
            ],
            'flash_success' => $this->session->getFlashdata('success'),
            'flash_error'   => $this->session->getFlashdata('error'),
        ];

        $data += (new \App\Controllers\RecordsController())->retentionPanelData();

        return view('settings/index', $data);
    }

    public function saveGeneral()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');

        $ok = true;
        foreach (['system_name','university','api_key'] as $key) {
            $ok = $this->upsertSetting($key, $this->request->getPost($key) ?? '') && $ok;
        }

        $this->session->setFlashdata($ok ? 'success' : 'error', $ok ? 'General settings saved.' : 'Some general settings could not be saved.');
        if ($ok) $this->logActivity('Settings', 'Updated general settings');
        return redirect()->to('/settings');
    }

    public function saveAI()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');

        $ok = $this->upsertSetting('ai_api_key', $this->request->getPost('ai_api_key') ?? '');

        $this->session->setFlashdata($ok ? 'success' : 'error', $ok ? 'AI configuration saved.' : 'AI configuration could not be saved.');
        // Never log the key value itself — just that it changed.
        if ($ok) $this->logActivity('Settings', 'Updated AI configuration');
        return redirect()->to('/settings');
    }

    public function saveEmail()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');

        $ok = true;
        foreach (['smtp_host','smtp_port','smtp_user','smtp_from','smtp_name'] as $key) {
            $ok = $this->upsertSetting($key, $this->request->getPost($key) ?? '') && $ok;
        }
        $pass = $this->request->getPost('smtp_pass');
        if (!empty($pass)) $ok = $this->upsertSetting('smtp_pass', $pass) && $ok;

        $this->session->setFlashdata($ok ? 'success' : 'error', $ok ? 'Email settings saved.' : 'Some email settings could not be saved.');
        // Never log the password value itself — just that settings changed.
        if ($ok) $this->logActivity('Settings', 'Updated email settings');
        return redirect()->to('/settings');
    }

    public function saveNotifications()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');

        $ok = true;
        foreach (['notif_maintenance','notif_vehicle','notif_janitorial','notif_asset'] as $key) {
            $ok = $this->upsertSetting($key, $this->request->getPost($key) ? '1' : '0') && $ok;
        }
        $ok = $this->upsertSetting('reminder_days', $this->request->getPost('reminder_days') ?? '5') && $ok;

        $this->session->setFlashdata($ok ? 'success' : 'error', $ok ? 'Notification settings saved.' : 'Some notification settings could not be saved.');
        if ($ok) $this->logActivity('Settings', 'Updated notification settings');
        return redirect()->to('/settings');
    }

    public function saveRoles()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');
        $this->session->setFlashdata('success', 'Roles reviewed.');
        return redirect()->to('/settings');
    }

    /**
     * The roles UBRA actually recognizes (AuthFilter, sidebar, PersonnelScope,
     * ToolsScope), stored value => label shown in Add User. Any other value
     * would create an account that can only open its profile.
     */
    public const ROLE_OPTIONS = [
        'Administrator'     => 'Administrator (all access)',
        'Facilities'        => 'Facilities Supervisor',
        'Janitorial'        => 'Janitorial (Waste Watch, Personnel: Janitors)',
        'Security'          => 'Security (Safety & Security, Vehicles, Personnel: Drivers/Security/Maintenance)',
        'Safety'            => 'Safety (Fire Safety only)',
        'Assets'            => 'Asset Acquisition and Monitoring',
        'Sports'            => 'Sports Equipment Monitoring',
        'Tools'             => 'Tools Management',
        'Personnel & Tools' => 'Personnel & Tools (Power Tools, Personnel: Maintenance/Carpentries/Construction)',
        'Guard'             => 'Guard Station',
    ];

    public function addUser()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');
        if ($resp = $this->requireAdmin()) return $resp;

        $fullName   = trim((string) $this->request->getPost('full_name'));
        $employeeId = trim((string) $this->request->getPost('emp_id'));
        $email      = trim((string) $this->request->getPost('email'));
        $role       = (string) $this->request->getPost('role');
        $password   = (string) $this->request->getPost('password');

        if ($fullName === '' || $employeeId === '' || $email === '') {
            $this->session->setFlashdata('error', 'Full name, employee ID, and email are required.');
            return redirect()->to('/settings');
        }
        if (!array_key_exists($role, self::ROLE_OPTIONS)) {
            $this->session->setFlashdata('error', 'Please choose a role from the list.');
            return redirect()->to('/settings');
        }
        // Left blank, the person signs in with their FU password (checked by the FU MIS at login).
        // The account still gets a random local password nobody knows, so the column is never empty
        // and the account can't be opened with a guessable one.
        $usesFuPassword = $password === '';
        if (!$usesFuPassword && strlen($password) < 8) {
            $this->session->setFlashdata('error', 'The password must be at least 8 characters, or leave it blank so they sign in with their FU password.');
            return redirect()->to('/settings');
        }
        $taken = $this->db->table('users')
            ->groupStart()->where('emp_id', $employeeId)->orWhere('username', $employeeId)->orWhere('email', $email)->groupEnd()
            ->countAllResults();
        if ($taken) {
            $this->session->setFlashdata('error', "An account with employee ID {$employeeId} or email {$email} already exists.");
            return redirect()->to('/settings');
        }

        // department_id is this table's primary key and isn't auto-increment,
        // so it has to be assigned explicitly — it's not linked to the real
        // departments table (no FK), just an internal per-account counter here.
        $nextId = (int) ($this->db->table('users')->selectMax('department_id')->get()->getRow()->department_id ?? 0) + 1;

        $this->db->table('users')->insert([
            'department_id' => $nextId,
            'full_name'  => $fullName,
            'emp_id'     => $employeeId,
            'username'   => $employeeId,
            'email'      => $email,
            'role'       => $role,
            'password'   => password_hash($usesFuPassword ? bin2hex(random_bytes(24)) : $password, PASSWORD_BCRYPT),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->session->setFlashdata('success', "User {$employeeId} created." . ($usesFuPassword ? ' They sign in with their FU password.' : ''));
        $this->logActivity('Settings', "Created user account {$fullName} ({$employeeId}), role: {$role}" . ($usesFuPassword ? ' (FU password sign-in)' : ''));
        return redirect()->to('/settings');
    }

    public function deleteUser($id)
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');
        if ($resp = $this->requireAdmin()) return $resp;

        if ($id == $this->session->get('user_id')) {
            $this->session->setFlashdata('error', 'You cannot delete your own account.');
            return redirect()->to('/settings');
        }

        // users' real primary key is department_id — there is no 'id' column.
        $user = $this->db->table('users')->where('department_id', $id)->get()->getRowArray();
        $this->db->table('users')->where('department_id', $id)->delete();
        $this->session->setFlashdata('success', 'User deleted.');
        $this->logActivity('Settings', 'Deleted user account ' . ($user['full_name'] ?? "#{$id}"));
        return redirect()->to('/settings');
    }

    public function getSetting($key)
    {
        if (!$this->session->get('isLoggedIn')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }
        $row = $this->db->table('system_settings')->where('setting_key', $key)->get()->getRow();
        return $this->response->setJSON(['key' => $key, 'value' => $row->setting_value ?? '']);
    }

    private function getSettings(): array
    {
        $defaults = [
            'system_name'       => 'UBRA Operational Portal',
            'university'        => 'Foundation University',
            'api_key'           => '',
            'ai_api_key'        => '',
            'smtp_host'         => 'smtp.gmail.com',
            'smtp_port'         => '587',
            'smtp_user'         => '',
            'smtp_from'         => '',
            'smtp_name'         => 'UBRA System',
            'smtp_pass'         => '',
            'notif_maintenance' => '1',
            'notif_vehicle'     => '1',
            'notif_janitorial'  => '1',
            'notif_asset'       => '1',
            'reminder_days'     => '5',
        ];

        try {
            $rows = $this->db->table('system_settings')->get()->getResultArray();
            foreach ($rows as $row) {
                $defaults[$row['setting_key']] = $row['setting_value'];
            }
        } catch (\Exception $e) {
            log_message('error', 'SettingsController::getSettings fetch failed: ' . $e->getMessage());
        }

        return $defaults;
    }

    private function upsertSetting(string $key, string $value): bool
    {
        try {
            $exists = $this->db->table('system_settings')->where('setting_key', $key)->countAllResults();
            if ($exists) {
                $this->db->table('system_settings')->where('setting_key', $key)
                    ->update(['setting_value' => $value]);
            } else {
                $this->db->table('system_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $value,
                ]);
            }
            return true;
        } catch (\Exception $e) {
            log_message('error', "SettingsController::upsertSetting failed for '{$key}': " . $e->getMessage());
            return false;
        }
    }
}
?>