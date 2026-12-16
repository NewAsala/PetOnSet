<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethodEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSalePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'payments' => [
                'required',
                'array',
                'min:1',
            ],

            'payments.*.amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999999999',
            ],

            'payments.*.currency' => [
                'required',
                Rule::in(['USD', 'LBP']),
            ],

            'payments.*.payment_method' => [
                'nullable',
                Rule::in(PaymentMethodEnum::values()),
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {

            foreach ($this->input('payments', []) as $index => $payment) {

                if (
                    ($payment['currency'] ?? null) === 'LBP' &&
                    isset($payment['amount']) &&
                    is_numeric($payment['amount']) &&
                    bccomp(
                        (string) $payment['amount'],
                        bcadd((string) $payment['amount'], '0', 0),
                        8
                    ) !== 0
                ) {
                    $validator->errors()->add(
                        "payments.$index.amount",
                        'LBP amount must be a whole number.'
                    );
                }
            }
        });
    }
}
