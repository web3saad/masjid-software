<?php

namespace App\Modules\Admin\Livewire;

use App\Core\Audit\AuditLogger;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Settings\Settings as SettingsStore;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Organisation details, accounting and Madrasa rules. Every change is audit-logged. */
class Settings extends Component
{
    use HasToasts;

    #[Url(except: 'organisation')]
    public string $tab = 'organisation';

    public array $jamaatName = ['en' => '', 'kn' => '', 'ml' => ''];

    public array $madrasaName = ['en' => '', 'kn' => '', 'ml' => ''];

    public string $address = '';

    public string $phone = '';

    public int $fyStartMonth = 4;

    public bool $allowSelfApproval = false;

    public int $attendanceEditDays = 0;

    public int $sessionsPerDay = 1;

    public int $lowAttendanceThreshold = 75;

    public function mount(SettingsStore $settings): void
    {
        Gate::authorize('settings.manage');
        $this->jamaatName = array_merge($this->jamaatName, (array) $settings->get('org.jamaat_name'));
        $this->madrasaName = array_merge($this->madrasaName, (array) $settings->get('org.madrasa_name'));
        $this->address = (string) $settings->get('org.address');
        $this->phone = (string) $settings->get('org.phone');
        $this->fyStartMonth = (int) $settings->get('accounts.fy_start_month');
        $this->allowSelfApproval = (bool) $settings->get('accounts.allow_self_approval');
        $this->attendanceEditDays = (int) $settings->get('madrasa.attendance_edit_days');
        $this->sessionsPerDay = (int) $settings->get('madrasa.sessions_per_day');
        $this->lowAttendanceThreshold = (int) $settings->get('madrasa.low_attendance_threshold');
    }

    public function save(SettingsStore $settings, AuditLogger $audit): void
    {
        Gate::authorize('settings.manage');

        $v = $this->validate([
            'jamaatName.en' => ['required', 'string', 'max:150'],
            'jamaatName.kn' => ['nullable', 'string', 'max:150'],
            'jamaatName.ml' => ['nullable', 'string', 'max:150'],
            'madrasaName.en' => ['required', 'string', 'max:150'],
            'madrasaName.kn' => ['nullable', 'string', 'max:150'],
            'madrasaName.ml' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'fyStartMonth' => ['required', 'integer', 'between:1,12'],
            'allowSelfApproval' => ['boolean'],
            'attendanceEditDays' => ['required', 'integer', 'between:0,30'],
            'sessionsPerDay' => ['required', 'integer', 'between:1,3'],
            'lowAttendanceThreshold' => ['required', 'integer', 'between:1,100'],
        ], [], [
            'jamaatName.en' => __('settings.fields.jamaat_name'),
            'madrasaName.en' => __('settings.fields.madrasa_name'),
        ]);

        $new = [
            'org.jamaat_name' => array_map(fn ($s) => trim((string) $s), $v['jamaatName']),
            'org.madrasa_name' => array_map(fn ($s) => trim((string) $s), $v['madrasaName']),
            'org.address' => $v['address'] ?: null,
            'org.phone' => $v['phone'] ?: null,
            'accounts.fy_start_month' => (int) $v['fyStartMonth'],
            'accounts.allow_self_approval' => (bool) $v['allowSelfApproval'],
            'madrasa.attendance_edit_days' => (int) $v['attendanceEditDays'],
            'madrasa.sessions_per_day' => (int) $v['sessionsPerDay'],
            'madrasa.low_attendance_threshold' => (int) $v['lowAttendanceThreshold'],
        ];

        $old = [];
        $changed = [];

        foreach ($new as $key => $value) {
            $current = $settings->get($key);

            if ($current !== $value) {
                $old[$key] = $current;
                $changed[$key] = $value;
                $settings->set($key, $value);
            }
        }

        if ($changed !== []) {
            $audit->record('settings_changed', null, $old, $changed);
        }

        $this->toast(__('settings.saved'));
    }

    public function render()
    {
        return view('admin.settings')->title(__('settings.title'));
    }
}
