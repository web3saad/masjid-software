<?php

namespace App\Modules\Platform\Livewire\Masjids;

use App\Core\Auth\UserAccountService;
use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Accounting\Models\Transaction;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\Plan;
use App\Modules\Platform\Models\SubscriptionPayment;
use App\Modules\Platform\Services\SubscriptionService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One masjid: its subscription, usage, administrators and payments, with the actions to manage them. */
class Show extends Component
{
    use HasToasts;

    #[Locked]
    public int $masjidId;

    public mixed $paymentDialog = false;

    public mixed $trialDialog = false;

    public mixed $suspendDialog = false;

    public mixed $planDialog = false;

    public array $payment = [];

    public int $trialDays = 7;

    public string $suspendReason = '';

    public ?int $planId = null;

    public string $notes = '';

    /** One-time password after a reset, shown once. */
    public ?string $temporaryPassword = null;

    public ?string $temporaryFor = null;

    public function mount(Masjid $masjid): void
    {
        $this->masjidId = $masjid->id;
        $this->notes = (string) $masjid->notes;
        $this->planId = $masjid->plan_id;
    }

    #[Computed]
    public function masjid(): Masjid
    {
        return Masjid::query()->with('plan')->findOrFail($this->masjidId);
    }

    public function openPayment(): void
    {
        $months = 1;
        $this->payment = [
            'months' => $months,
            'amount' => (string) ((float) ($this->masjid->plan?->price_monthly ?? 0) * $months),
            'method' => 'upi',
            'reference' => '',
            'paid_on' => now()->toDateString(),
            'notes' => '',
        ];
        $this->resetErrorBag();
        $this->paymentDialog = true;
    }

    public function updatedPaymentMonths(): void
    {
        $this->payment['amount'] = (string) ((float) ($this->masjid->plan?->price_monthly ?? 0) * max(1, (int) ($this->payment['months'] ?? 1)));
    }

    public function recordPayment(SubscriptionService $subscriptions): void
    {
        $data = $this->validate([
            'payment.months' => ['required', 'integer', 'between:1,36'],
            'payment.amount' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'payment.method' => ['required', Rule::in(SubscriptionPayment::METHODS)],
            'payment.reference' => ['nullable', 'string', 'max:100'],
            'payment.paid_on' => ['required', 'date', 'before_or_equal:today'],
            'payment.notes' => ['nullable', 'string', 'max:255'],
        ], [], collect(__('console.payment.fields'))->mapWithKeys(fn ($label, $field) => ["payment.$field" => $label])->all())['payment'];

        $paid = $subscriptions->recordPayment($this->masjid, $data);
        $this->paymentDialog = false;
        unset($this->masjid);
        $this->toast(__('console.payment.saved', ['date' => $paid->period_end->translatedFormat('d M Y')]));
    }

    public function extendTrial(SubscriptionService $subscriptions): void
    {
        $this->validate(['trialDays' => ['required', 'integer', 'between:1,90']]);
        $subscriptions->extendTrial($this->masjid, $this->trialDays);
        $this->trialDialog = false;
        unset($this->masjid);
        $this->toast(__('console.trial.saved'));
    }

    public function suspend(SubscriptionService $subscriptions): void
    {
        $this->validate(['suspendReason' => ['required', 'string', 'min:5', 'max:255']]);
        $subscriptions->suspend($this->masjid, $this->suspendReason);
        $this->suspendDialog = false;
        $this->suspendReason = '';
        unset($this->masjid);
        $this->toast(__('console.suspend.saved'), 'warning');
    }

    public function reactivate(SubscriptionService $subscriptions): void
    {
        abort_unless(in_array($this->masjid->status, [MasjidStatus::Suspended, MasjidStatus::Cancelled], true), 422);
        $subscriptions->reactivate($this->masjid);
        unset($this->masjid);
        $this->toast(__('console.reactivated'));
    }

    public function changePlan(SubscriptionService $subscriptions): void
    {
        $this->validate(['planId' => ['required', 'integer', Rule::exists('plans', 'id')]]);
        $subscriptions->changePlan($this->masjid, Plan::query()->findOrFail($this->planId));
        $this->planDialog = false;
        unset($this->masjid);
        $this->toast(__('console.plan.saved'));
    }

    public function saveNotes(): void
    {
        $this->validate(['notes' => ['nullable', 'string', 'max:5000']]);
        $this->masjid->update(['notes' => $this->notes ?: null]);
        $this->toast(__('console.notes_saved'));
    }

    /** Support: give one of the masjid's administrators a temporary password. */
    public function resetPassword(int $userId, UserAccountService $accounts, Tenancy $tenancy): void
    {
        $tenancy->run($this->masjid, function () use ($userId, $accounts): void {
            $user = User::query()->findOrFail($userId);
            $this->temporaryPassword = $accounts->resetPassword($user, auth()->user());
            $this->temporaryFor = $user->username;
        });
    }

    public function render(Tenancy $tenancy)
    {
        $masjid = $this->masjid;

        [$usage, $users] = $tenancy->run($masjid, fn () => [
            [
                'users' => User::query()->count(),
                'households' => Household::query()->count(),
                'residents' => Resident::query()->count(),
                'students' => Student::query()->count(),
                'teachers' => Teacher::query()->count(),
                'transactions' => Transaction::query()->count(),
            ],
            User::query()->with('roles')->orderByDesc('last_login_at')->limit(20)->get(),
        ]);

        return view('platform.masjids.show', [
            'masjid' => $masjid,
            'usage' => $usage,
            'users' => $users,
            'payments' => $masjid->payments()->with('recorder')->get(),
            'plans' => Plan::query()->orderBy('sort_order')->get(),
        ])->title($masjid->name);
    }
}
