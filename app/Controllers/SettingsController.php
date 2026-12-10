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
        $statusModel = new \App\Models\ModuleStatusModel();
        $data['waste_statuses'] = $statusModel->activeFor('waste');
        $data['module_statuses'] = [];
        foreach (array_keys($statusModel::MODULES) as $module) $data['module_statuses'][$module] = $statusModel->activeFor($module);
        $data['status_builtins'] = [];
        foreach (array_keys($statusModel::MODULES) as $module) $data['status_builtins'][$module] = $statusModel->builtinsFor($module);
        $data['canManageStatuses'] = $this->isAdministrator();

        $data['forecast'] = in_array(strtolower((string) $this->session->get('role')), \App\Libraries\MaintenanceForecast::ROLES, true)
            ? \App\Libraries\MaintenanceForecast::build() : null;

        $data['pms_tasks'] = $data['pms_logs'] = [];
        try {
            $data['pms_tasks'] = $this->db->table('pms_schedules')->orderBy('next_due', 'ASC')->get()->getResultArray();
            $data['pms_logs']  = $this->db->table('pms_logs')->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        } catch (\Throwable $e) {
            // the tables are not there yet (migration not run)
        }

        // FU MIS sync: the administrator, or a role that looks after some personnel categories.
        $role = strtolower((string) $this->session->get('role'));
        $categories = \App\Libraries\PersonnelScope::categoriesFor($role);
        $data['canSyncMis'] = $role === 'administrator' || $categories !== null;
        $data['misSync'] = $data['canSyncMis'] ? (new \App\Libraries\MisPersonnelSync())->lastSync($categories) : null;

        return view('settings/index', $data);
    }

    /** Choices for "Records per page" (Settings > General). 50 is the default. */
    public const RECORDS_PER_PAGE_CHOICES = ['10', '20', '25', '50', '100', '200'];

    public function saveGeneral()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');

        $ok = true;
        foreach (['system_name','university','api_key'] as $key) {
            $ok = $this->upsertSetting($key, $this->request->getPost($key) ?? '') && $ok;
        }

        // Rows shown per page in every list; only the offered choices are accepted.
        $perPage = (string) $this->request->getPost('records_per_page');
        if (in_array($perPage, self::RECORDS_PER_PAGE_CHOICES, true)) {
            $ok = $this->upsertSetting('records_per_page', $perPage) && $ok;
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
        foreach (['notif_replacement','notif_maintenance','notif_vehicle','notif_janitorial','notif_asset'] as $key) {
            $ok = $this->upsertSetting($key, $this->request->getPost($key) ? '1' : '0') && $ok;
        }
        $days = (int) ($this->request->getPost('replace_alert_days') ?: 30);
        $ok = $this->upsertSetting('replace_alert_days', (string) max(1, min(365, $days))) && $ok;
        cache()->delete('replacement_sync_ran'); // check again on the next page, with the new settings

        $this->session->setFlashdata($ok ? 'success' : 'error', $ok ? 'Notification settings saved.' : 'Some notification settings could not be saved.');
        if ($ok) $this->logActivity('Settings', 'Updated notification settings');
        return redirect()->to('/settings');
    }

    private function isAdministrator(): bool
    {
        return strtolower((string) $this->session->get('role')) === 'administrator';
    }

    private function backToStatuses(string $type, string $message)
    {
        $this->session->setFlashdata($type, $message);
        return redirect()->to('/settings#statuses');
    }

    // The name, meaning and colour typed in a status form, tidied up.
    private function statusInput(): array
    {
        $color = (string) $this->request->getPost('color');

        return [
            'label'   => trim(preg_replace('/\s+/', ' ', (string) $this->request->getPost('label'))),
            'meaning' => mb_substr(trim((string) $this->request->getPost('meaning')), 0, 160) ?: null,
            'color'   => isset(\App\Models\ModuleStatusModel::COLORS[$color]) ? $color : 'blue',
        ];
    }

    // Adds a status to a module.
    public function addStatus()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');
        if (!$this->isAdministrator()) return $this->backToStatuses('error', 'Only an administrator can add statuses.');

        $module = (string) $this->request->getPost('module');
        if (!isset(\App\Models\ModuleStatusModel::MODULES[$module])) return $this->backToStatuses('error', 'That module does not take added statuses.');

        $model = new \App\Models\ModuleStatusModel();
        $data = $this->statusInput();
        if ($problem = $model->nameProblem($module, $data['label'])) return $this->backToStatuses('error', $problem);

        if (!$model->insert($data + ['module' => $module, 'created_at' => date('Y-m-d H:i:s')])) {
            return $this->backToStatuses('error', 'The status could not be saved.');
        }

        $this->logActivity('Settings', "Added the {$module} status {$data['label']}");
        return $this->backToStatuses('success', "Status \"{$data['label']}\" added.");
    }

    // Changes an added status (by id) or the wording of a built-in one (by builtin_key).
    public function updateStatus()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');
        if (!$this->isAdministrator()) return $this->backToStatuses('error', 'Only an administrator can edit statuses.');

        $model = new \App\Models\ModuleStatusModel();
        $id = (int) $this->request->getPost('id');
        $key = (string) $this->request->getPost('builtin_key');

        if ($key !== '') {
            $module = (string) $this->request->getPost('module');
            if (!isset(\App\Models\ModuleStatusModel::BUILTINS[$module][$key])) return $this->backToStatuses('error', 'That status no longer exists.');
            $status = $model->where('module', $module)->where('builtin_key', $key)->first();
        } else {
            $status = $model->where('builtin_key', null)->find($id);
            if (!$status) return $this->backToStatuses('error', 'That status no longer exists.');
            $module = $status['module'];
        }

        $data = $this->statusInput();
        if ($key !== '') unset($data['color']); // built-in colours are fixed
        if ($problem = $model->nameProblem($module, $data['label'], $key === '' ? $id : 0, $key)) return $this->backToStatuses('error', $problem);

        $ok = $status
            ? $model->update($status['id'], $data)
            : $model->insert($data + ['module' => $module, 'builtin_key' => $key, 'created_at' => date('Y-m-d H:i:s')]);
        if (!$ok) return $this->backToStatuses('error', 'The status could not be saved.');

        // Records saved under the old name move to the new one.
        $spec = \App\Models\ModuleStatusModel::MODULES[$module];
        if ($key === '' && isset($spec['table']) && $status['label'] !== $data['label']) {
            $this->db->table($spec['table'])->where($spec['column'], $status['label'])->update([$spec['column'] => $data['label']]);
        }

        $this->logActivity('Settings', "Edited the {$module} status {$data['label']}");
        return $this->backToStatuses('success', "Status \"{$data['label']}\" saved.");
    }

    // Deletes (or restores) a built-in status: it is no longer offered in the drop-downs, and records keep it.
    public function toggleBuiltin()
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');
        if (!$this->isAdministrator()) return $this->backToStatuses('error', 'Only an administrator can delete statuses.');

        $module = (string) $this->request->getPost('module');
        $key = (string) $this->request->getPost('builtin_key');
        $model = new \App\Models\ModuleStatusModel();
        $b = $model->builtinsFor($module)[$key] ?? null;
        if (!$b || $b['locked']) return $this->backToStatuses('error', 'The system sets that status itself, so it cannot be deleted.');

        $restore = (bool) $this->request->getPost('restore');
        $row = $model->where('module', $module)->where('builtin_key', $key)->first();
        $mark = ['color' => $restore ? '' : 'deleted'];
        $ok = $row
            ? $model->update($row['id'], $mark)
            : $model->insert($mark + ['module' => $module, 'builtin_key' => $key, 'label' => $b['label'], 'created_at' => date('Y-m-d H:i:s')]);
        if (!$ok) return $this->backToStatuses('error', 'The status could not be saved.');

        $done = $restore ? 'restored' : 'deleted';
        $this->logActivity('Settings', ucfirst($done) . " the {$module} status {$b['label']}");
        return $this->backToStatuses('success', "Status \"{$b['label']}\" {$done}.");
    }

    // Deletes an added status for good. Records using it go back to the default (or automatic) status.
    public function removeStatus($id)
    {
        if (!$this->session->get('isLoggedIn')) return redirect()->to('/login');
        if (!$this->isAdministrator()) return $this->backToStatuses('error', 'Only an administrator can delete statuses.');

        $model = new \App\Models\ModuleStatusModel();
        $status = $model->where('builtin_key', null)->find((int) $id);
        if (!$status) return $this->backToStatuses('error', 'That status no longer exists.');

        $spec = \App\Models\ModuleStatusModel::MODULES[$status['module']] ?? [];
        if ($status['module'] === 'waste') {
            $this->db->table('waste_station_status')->where('status_id', $status['id'])->delete();
        } elseif (isset($spec['table'])) {
            $this->db->table($spec['table'])->where($spec['column'], $status['label'])->update([$spec['column'] => $spec['default']]);
        }
        $model->delete($status['id']);
        $this->logActivity('Settings', "Deleted the {$status['module']} status {$status['label']}");
        return $this->backToStatuses('success', "Status \"{$status['label']}\" deleted.");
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
            'records_per_page'  => '10',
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
            'notif_replacement' => '1',
            'replace_alert_days' => '30',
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