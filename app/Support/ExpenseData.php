<?php

namespace App\Support;

use Illuminate\Http\Request;

class ExpenseData
{
    public static function validate(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'bill_no' => ['nullable', 'string', 'max:100'],
            'bill_photo' => ['nullable', 'image', 'max:5120'],
            'remove_bill_photo' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.total_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $items = array_map(function (array $item): array {
            $quantity = round((float) $item['quantity'], 3);
            $price = round((float) $item['price'], 2);

            return [
                'name' => $item['name'],
                'quantity' => $quantity,
                'price' => $price,
                'total_price' => round($quantity * $price, 2),
            ];
        }, $validated['items']);

        $amount = round(array_sum(array_column($items, 'total_price')), 2);
        if ($amount > 99999999.99) {
            abort(422, 'The total expense amount exceeds the allowed limit.');
        }

        unset($validated['items'], $validated['bill_photo'], $validated['remove_bill_photo']);

        return [
            ...$validated,
            'category' => 'General',
            'items_detail' => $items,
            'amount' => $amount,
        ];
    }
}
