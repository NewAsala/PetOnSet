<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethodEnum;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'invoice_number' => [
                'required',
                'string',
                'max:255',
                'unique:sales,invoice_number',
            ],

            'customer_id' => [
                'nullable',
                'exists:customers,id',
            ],

            'discount' => [
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                'exists:products,id',
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],

            'items.*.discount' => [
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            // Initial payments when creating the invoice.
            'payments' => [
                'nullable',
                'array',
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

            $items = $this->input('items', []);

            if (!is_array($items) || empty($items)) {
                return;
            }

            $productIds = collect($items)
                ->pluck('product_id')
                ->filter()
                ->unique();

            $products = Product::whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            $subtotal = '0.00';

            foreach ($items as $index => $item) {

                if (
                    empty($item['product_id']) ||
                    !isset($item['quantity']) ||
                    !$products->has($item['product_id'])
                ) {
                    continue;
                }

                $product = $products->get($item['product_id']);

                $price = (string) $product->selling_price;
                $quantity = (string) ((int) $item['quantity']);
                $itemDiscount = (string) ($item['discount'] ?? '0');

                $itemTotal = bcmul($price, $quantity, 2);

                if (bccomp($itemDiscount, $itemTotal, 2) > 0) {
                    $validator->errors()->add(
                        "items.$index.discount",
                        __('The item discount cannot exceed its total.')
                    );

                    continue;
                }

                $netItemTotal = bcsub(
                    $itemTotal,
                    $itemDiscount,
                    2
                );

                $subtotal = bcadd(
                    $subtotal,
                    $netItemTotal,
                    2
                );
            }

            $discount = (string) $this->input('discount', '0');

            if (bccomp($discount, $subtotal, 2) > 0) {
                $validator->errors()->add(
                    'discount',
                    __('The invoice discount cannot exceed the subtotal after item discounts.')
                );
            }

            // Validate LBP payments as whole numbers.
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

    public function messages(): array
    {
        return [
            'invoice_number.unique' => __('This invoice number already exists.'),
            'customer_id.exists' => __('The selected customer does not exist.'),
            'items.required' => __('Please add at least one product.'),
            'items.min' => __('The sale must contain at least one product.'),
            'items.*.product_id.distinct' => __('You cannot add the same product more than once.'),
            'items.*.quantity.min' => __('Product quantity must be at least 1.'),
            'items.*.product_id.exists' => __('One of the selected products does not exist.'),
        ];
    }
}
