@php
    $itemRows = old('items', $expense?->items_detail ?? [['name' => '', 'quantity' => 1, 'price' => '']]);
    $nextItemIndex = $itemRows ? max(array_keys($itemRows)) + 1 : 0;
    $formAction = $formAction ?? ($expense ? route('expenses.update', $expense) : route('expenses.store'));
    $formMethod = $formMethod ?? ($expense ? 'PUT' : 'POST');
@endphp

<form method="POST" enctype="multipart/form-data" action="{{ $formAction }}" class="{{ ($panelMode ?? false) ? 'panel-expense-form' : 'glass-card rounded-2xl p-4 border border-white/15 space-y-4' }}">
    @csrf
    @if($formMethod !== 'POST')
        @method($formMethod)
    @endif
    @if(($panelMode ?? false) && ! $isTenantAdmin)
        <input type="hidden" name="tenant_id" value="{{ $selectedTenant }}">
    @endif

    <label class="block">
        <span class="font-mono text-[10px] font-bold text-white/60 uppercase">Task Name</span>
        <input type="text" name="title" value="{{ old('title', $expense?->title) }}" required maxlength="150" placeholder="e.g. Lift repair"
            class="mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-3 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none">
    </label>

    <label class="block">
        <span class="font-mono text-[10px] font-bold text-white/60 uppercase">Description</span>
        <textarea name="description" rows="3" maxlength="5000" placeholder="Details about this expense"
            class="mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-3 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none">{{ old('description', $expense?->description) }}</textarea>
    </label>

    <div class="grid grid-cols-2 gap-3">
        <label class="block">
            <span class="font-mono text-[10px] font-bold text-white/60 uppercase">Bill No.</span>
            <input type="text" name="bill_no" value="{{ old('bill_no', $expense?->bill_no) }}" maxlength="100" placeholder="Optional"
                class="mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-3 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none">
        </label>
        <label class="block">
            <span class="font-mono text-[10px] font-bold text-white/60 uppercase">Date</span>
            <input type="date" name="expense_date" value="{{ old('expense_date', $expense?->expense_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required
                class="mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-2 py-2.5 text-xs text-[#e8ddff] focus:outline-none">
        </label>
    </div>

    <div class="space-y-2">
        <label class="block">
            <span class="font-mono text-[10px] font-bold text-white/60 uppercase">Bill Photo</span>
            <input type="file" name="bill_photo" accept="image/*"
                class="mt-1 w-full bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] file:mr-3 file:rounded-lg file:border-0 file:bg-primary/20 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-primary">
            <span class="mt-1 block text-[10px] text-white/40">Image file, up to 5 MB.</span>
        </label>
        @if($expense?->bill_photo)
            <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.03] p-2">
                <a href="{{ asset('storage/'.$expense->bill_photo) }}" target="_blank" rel="noopener noreferrer">
                    <img src="{{ asset('storage/'.$expense->bill_photo) }}" alt="Current bill"
                        @if($panelMode ?? false)
                            width="300" height="300" style="width:300px;height:300px;object-fit:cover;border-radius:10px;"
                        @else
                            class="h-16 w-16 rounded-lg object-cover"
                        @endif>
                </a>
                <label class="flex items-center gap-2 text-xs text-white/70">
                    <input type="checkbox" name="remove_bill_photo" value="1" class="rounded border-white/30 bg-[#1e1638] text-rose-400 focus:ring-rose-400">
                    Remove current bill photo
                </label>
            </div>
        @endif
    </div>

    <section class="space-y-3 rounded-2xl border border-white/10 bg-white/[0.02] p-3" id="expense-items" data-next-index="{{ $nextItemIndex }}">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="font-display font-bold text-sm text-[#e8ddff]">Items Detail</h2>
                <p class="text-[10px] text-white/50">Quantity × price = total price. Add more items as needed.</p>
            </div>
            <button type="button" id="add-expense-item" class="shrink-0 rounded-xl bg-primary/15 border border-primary/25 px-3 py-2 text-xs font-bold text-primary">
                <span class="material-symbols-outlined text-sm">add</span> Add more
            </button>
        </div>

        <div id="expense-item-rows" class="space-y-3">
            @foreach($itemRows as $index => $item)
                <div class="expense-item-row rounded-xl border border-white/10 bg-white/[0.03] p-3 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-[10px] font-bold uppercase text-white/50">Item</span>
                        <button type="button" class="remove-expense-item text-[10px] font-bold text-rose-300 {{ count($itemRows) === 1 ? 'hidden' : '' }}">Remove</button>
                    </div>
                    <label class="block">
                        <span class="text-[10px] text-white/50">Name</span>
                        <input type="text" name="items[{{ $index }}][name]" value="{{ $item['name'] ?? '' }}" required maxlength="150" placeholder="Item name"
                            class="item-name mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30 focus:outline-none">
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="block">
                            <span class="text-[10px] text-white/50">Quantity</span>
                            <input type="number" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" required min="0.001" max="999999" step="0.001"
                                class="item-quantity mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-2 py-2 text-xs text-[#e8ddff] focus:outline-none">
                        </label>
                        <label class="block">
                            <span class="text-[10px] text-white/50">Price (₹)</span>
                            <input type="number" name="items[{{ $index }}][price]" value="{{ $item['price'] ?? '' }}" required min="0" max="99999999.99" step="0.01" placeholder="0.00"
                                class="item-price mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-2 py-2 text-xs text-[#e8ddff] focus:outline-none">
                        </label>
                        <div>
                            <label class="text-[10px] text-white/50" for="item-total-{{ $index }}">Total (₹)</label>
                            <input id="item-total-{{ $index }}" type="number" name="items[{{ $index }}][total_price]"
                                value="{{ number_format((float) ($item['quantity'] ?? 1) * (float) ($item['price'] ?? 0), 2, '.', '') }}"
                                readonly step="0.01" tabindex="-1"
                                class="item-total mt-1 w-full rounded-xl border border-emerald-400/20 bg-[#1e1638] px-2 py-2 text-xs font-bold text-emerald-200 focus:outline-none">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex items-center justify-between rounded-xl border border-emerald-400/20 bg-emerald-400/5 px-3 py-2">
            <span class="text-xs font-bold text-white/70">Grand Total</span>
            <output id="expense-grand-total" class="font-mono font-bold text-emerald-200">₹0.00</output>
        </div>
    </section>

    <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] px-4 py-3 text-sm font-display font-bold text-[#1a0b3d]">
        {{ $expense ? 'Save changes' : 'Add expense' }}
    </button>
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const section = document.querySelector('#expense-items');
        const rows = document.querySelector('#expense-item-rows');
        const grandTotal = document.querySelector('#expense-grand-total');
        if (!section || !rows || !grandTotal) return;

        let nextIndex = Number(section.dataset.nextIndex || 0);

        const updateTotals = () => {
            let total = 0;
            rows.querySelectorAll('.expense-item-row').forEach((row) => {
                const quantity = Number(row.querySelector('.item-quantity').value) || 0;
                const price = Number(row.querySelector('.item-price').value) || 0;
                const itemTotal = Math.round(quantity * price * 100) / 100;
                row.querySelector('.item-total').value = itemTotal.toFixed(2);
                total += itemTotal;
            });
            grandTotal.textContent = `₹${total.toFixed(2)}`;
            rows.querySelectorAll('.remove-expense-item').forEach((button) => {
                button.classList.toggle('hidden', rows.querySelectorAll('.expense-item-row').length === 1);
            });
        };

        document.querySelector('#add-expense-item').addEventListener('click', () => {
            const index = nextIndex++;
            const row = document.createElement('div');
            row.className = 'expense-item-row rounded-xl border border-white/10 bg-white/[0.03] p-3 space-y-2';
            row.innerHTML = `
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[10px] font-bold uppercase text-white/50">Item</span>
                    <button type="button" class="remove-expense-item text-[10px] font-bold text-rose-300">Remove</button>
                </div>
                <label class="block">
                    <span class="text-[10px] text-white/50">Name</span>
                    <input type="text" name="items[${index}][name]" required maxlength="150" placeholder="Item name"
                        class="item-name mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30 focus:outline-none">
                </label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="block">
                        <span class="text-[10px] text-white/50">Quantity</span>
                        <input type="number" name="items[${index}][quantity]" value="1" required min="0.001" max="999999" step="0.001"
                            class="item-quantity mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-2 py-2 text-xs text-[#e8ddff] focus:outline-none">
                    </label>
                    <label class="block">
                        <span class="text-[10px] text-white/50">Price (₹)</span>
                        <input type="number" name="items[${index}][price]" required min="0" max="99999999.99" step="0.01" placeholder="0.00"
                            class="item-price mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-2 py-2 text-xs text-[#e8ddff] focus:outline-none">
                    </label>
                    <div>
                        <label class="text-[10px] text-white/50" for="item-total-${index}">Total (₹)</label>
                        <input id="item-total-${index}" type="number" name="items[${index}][total_price]" value="0.00" readonly step="0.01" tabindex="-1"
                            class="item-total mt-1 w-full rounded-xl border border-emerald-400/20 bg-[#1e1638] px-2 py-2 text-xs font-bold text-emerald-200 focus:outline-none">
                    </div>
                </div>`;
            rows.append(row);
            updateTotals();
            row.querySelector('.item-name').focus();
        });

        rows.addEventListener('click', (event) => {
            const button = event.target.closest('.remove-expense-item');
            if (button && rows.querySelectorAll('.expense-item-row').length > 1) {
                button.closest('.expense-item-row').remove();
                updateTotals();
            }
        });
        rows.addEventListener('input', updateTotals);
        updateTotals();
    });
</script>
@endpush
