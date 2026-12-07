<?php

namespace App\Modules\Accounting\Livewire\Concerns;

use App\Core\Settings\Settings;
use App\Modules\Accounting\Enums\PaymentMethod;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/** The "Collect payment" dialog shared by the monthly and special collection screens. */
trait CollectsPayments
{
    use AccountingOptions;

    public bool $showCollect = false;

    /** Household id (monthly) or collection due id (special collection). */
    #[Locked]
    public ?int $collectTarget = null;

    #[Locked]
    public string $collectFor = '';

    #[Locked]
    public string $collectPending = '0';

    public array $payment = [];

    /** The last payment saved, so its receipt can be printed. */
    #[Locked]
    public ?int $receiptId = null;

    #[Locked]
    public ?string $receiptNo = null;

    #[Computed]
    public function collectAccounts(): array
    {
        return $this->accountOptions();
    }

    protected function openCollect(int $target, string $for, string $pending): void
    {
        $this->collectTarget = $target;
        $this->collectFor = $for;
        $this->collectPending = $pending;
        $this->payment = [
            'amount' => rtrim(rtrim($pending, '0'), '.') ?: '',
            'transaction_date' => now()->toDateString(),
            'payment_method' => PaymentMethod::Cash->value,
            'financial_account_id' => (string) (array_key_first($this->collectAccounts) ?? ''),
            'reference_no' => '',
        ];
        $this->resetErrorBag();
        $this->showCollect = true;
    }

    /** @return array{amount: string, transaction_date: string, payment_method: string, financial_account_id: string, reference_no: ?string} */
    protected function validatedPayment(): array
    {
        return $this->validate([
            'payment.amount' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'payment.transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'payment.payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment.financial_account_id' => ['required', 'integer', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'payment.reference_no' => ['nullable', 'string', 'max:100'],
        ], [], [
            'payment.amount' => __('accounting.collections.collect.amount'),
            'payment.transaction_date' => __('accounting.collections.collect.date'),
            'payment.payment_method' => __('accounting.collections.collect.method'),
            'payment.financial_account_id' => __('accounting.collections.collect.account'),
            'payment.reference_no' => __('accounting.collections.collect.reference'),
        ])['payment'];
    }

    protected function paymentSaved(int $transactionId, string $voucherNo, string $amount): void
    {
        $this->showCollect = false;
        $this->receiptId = $transactionId;
        $this->receiptNo = $voucherNo;
        $this->toast(__('accounting.collections.collect.saved', ['amount' => money($amount), 'no' => $voucherNo]));
    }

    protected function jamaatName(): string
    {
        return (string) app(Settings::class)->localized('org.jamaat_name');
    }
}
