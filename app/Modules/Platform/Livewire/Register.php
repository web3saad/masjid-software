<?php

namespace App\Modules\Platform\Livewire;

use App\Core\Auth\PasswordRules;
use App\Modules\Platform\Models\Plan;
use App\Modules\Platform\Services\MasjidRegistrationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Public sign-up: a masjid creates its account and starts a free trial straight away. */
#[Layout('components.layouts.public')]
class Register extends Component
{
    private const MAX_PER_HOUR = 5;

    public string $masjid_name = '';

    public string $city = '';

    public string $district = '';

    public string $state = '';

    public string $address = '';

    public string $contact_name = '';

    public string $phone = '';

    public string $email = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $locale = 'en';

    public ?int $plan_id = null;

    public bool $terms = false;

    /** Honeypot: people never see or fill it; bots usually do. */
    public string $website = '';

    public function mount(): void
    {
        abort_unless(config('platform.registration_open'), 404);
        $this->locale = app()->getLocale();
        $this->plan_id = Plan::query()->active()->value('id');
    }

    public function register(MasjidRegistrationService $registration)
    {
        if ($this->website !== '') {
            return null;
        }

        $key = 'register:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $this->addError('masjid_name', __('platform.register.throttled'));

            return null;
        }

        $this->username = mb_strtolower(trim($this->username));
        $this->email = mb_strtolower(trim($this->email));

        $data = $this->validate([
            'masjid_name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'password' => PasswordRules::rules($this->username),
            'locale' => ['required', Rule::in(array_keys(config('app.supported_locales')))],
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'terms' => ['accepted'],
        ], [], __('platform.register.attributes'));

        RateLimiter::hit($key, 3600);

        [, $user] = $registration->register([...$data, 'email' => $data['email'] ?: null]);

        Auth::login($user);
        session()->regenerate();
        session()->put('locale', $user->locale);
        session()->flash('welcome', true);

        return $this->redirectRoute('home');
    }

    public function render()
    {
        return view('platform.register', [
            'plans' => Plan::query()->active()->get(),
            'trialDays' => (int) config('platform.trial_days'),
        ])->title(__('platform.register.title'));
    }
}
