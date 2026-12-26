<?php

namespace App\Http\Requests;

use App\Models\DonationPayment;
use App\Services\GeneralSupportSettings;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DonationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ! AdminDashboardAccess::isStaffRole($user)
            && $user->can('donate');
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1000', 'max:9999999999999.99', 'decimal:0,2'],
            'general_support_percentage' => [
                'required',
                'integer',
                'min:'.app(GeneralSupportSettings::class)->allocationPercentage(),
                'max:100',
            ],
            'payment_method' => ['required', Rule::in(array_keys(DonationPayment::METHODS))],
            'transaction_reference' => ['exclude_if:payment_method,cash', 'required', 'string', 'max:255'],
            'payment_screenshot' => [
                'exclude_if:payment_method,cash',
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }
}
