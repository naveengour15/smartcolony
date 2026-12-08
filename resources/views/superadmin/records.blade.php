@extends('layouts.superadmin')

@section('title', $module['label'])

@section('panel-content')
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px;">
        <div>
            <p class="muted" style="margin:0 0 5px;font-size:12px;">TENANT DATA</p>
            <h1 style="margin:0;font-size:26px;">{{ $module['label'] }}</h1>
            <p class="muted" style="margin:6px 0 0;font-size:13px;">
                @if ($selectedTenant)
                    {{ $tenants->firstWhere('id', $selectedTenant)?->name }} · {{ number_format($records->total()) }} records
                @else
                    All colonies · {{ number_format($records->total()) }} records
                @endif
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route((request()->routeIs('tenantadmin.*') ? 'tenantadmin' : 'superadmin').'.records', array_filter([
        'module' => $moduleKey,
        'tenant_id' => request()->routeIs('superadmin.*') ? $selectedTenant : null,
    ])) }}" style="display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
        @foreach ($filterDefinitions as $field => $definition)
            <label class="form-field" style="min-width:150px;flex:1;">
                <span class="field-label">{{ $definition['label'] }}</span>
                @if ($definition['type'] === 'select')
                    <select class="field" name="{{ $field }}">
                        <option value="">All</option>
                        @foreach ($definition['options'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters[$field] ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @else
                    <input class="field" name="{{ $field }}" value="{{ $filters[$field] ?? '' }}"
                        type="{{ $definition['type'] === 'date' ? 'date' : 'search' }}" maxlength="100" placeholder="Filter {{ strtolower($definition['label']) }}">
                @endif
            </label>
        @endforeach
        <label class="form-field" style="width:150px;">
            <span class="field-label">Entries per page</span>
            <select class="field" name="per_page">
                @foreach ([10, 20, 50, 100, 200, 500, 1000] as $pageSize)
                    <option value="{{ $pageSize }}" @selected($perPage === $pageSize)>{{ $pageSize }}</option>
                @endforeach
            </select>
        </label>
        <button class="button" type="submit">Apply</button>
        @if (collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty())
            <a class="muted" href="{{ route((request()->routeIs('tenantadmin.*') ? 'tenantadmin' : 'superadmin').'.records', array_filter([
                'module' => $moduleKey,
                'tenant_id' => request()->routeIs('superadmin.*') ? $selectedTenant : null,
                'per_page' => $perPage,
            ])) }}" style="padding:10px 4px;font-size:12px;">Clear filters</a>
        @endif
    </form>

    <div class="panel table-wrap">
        @if ($records->isEmpty())
            <p class="muted" style="padding:24px;">No records found for this module.</p>
        @else
            @php($columns = array_keys($records->first()->toArray()))
            @if ($moduleKey === 'users')
                @php($columns = array_values(array_diff($columns, [
                    'tenant', 'tenant_id', 'id', 'name', 'email', 'email_verified_at',
                    'mobile', 'house_no', 'address', 'block', 'alt_phone', 'member_since',
                    'photo_path', 'role_id', 'members_count', 'dob', 'created_at', 'updated_at',
                ])))
                @php(array_unshift($columns, 'resident'))
                @php($columns[] = 'record_dates')
            @elseif ($moduleKey === 'expenses')
                @php($columns = ['bill_title', 'expense_date', 'bill_photo', 'amount', 'created_by_date'])
            @elseif ($moduleKey === 'complaints')
                @php($columns = ['complaint_resident', 'title', 'category', 'description', 'status', 'admin_remark', 'rating', 'rating_remark', 'created_at'])
            @else
                @php($columns = array_values(array_diff($columns, ['tenant', 'tenant_id', 'id'])))
            @endif
            @php(array_unshift($columns, 'sno'))
            <table>
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th>{{ match ($column) {
                                'sno' => 'S.No.',
                                'resident' => 'Resident',
                                'record_dates' => 'Created / updated',
                                'bill_title' => 'Bill no. / title',
                                'expense_date' => 'Expense date',
                                'bill_photo' => 'Bill photo',
                                'amount' => 'Total price',
                                'created_by_date' => 'Created at / by',
                                'complaint_resident' => 'Resident name',
                                'admin_remark' => 'Admin remark',
                                'rating' => 'Rating',
                                'rating_remark' => 'Resident remark',
                                'created_at' => 'Created at',
                                default => str_replace('_', ' ', $column),
                            } }}</th>
                        @endforeach
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($records as $record)
                        @php($values = $record->toArray())
                        <tr>
                            @foreach ($columns as $column)
                                @if ($column === 'sno')
                                    <td>{{ $records->firstItem() + $loop->parent->index }}</td>
                                @elseif ($column === 'resident')
                                    <td>
                                        <strong>{{ $record->name ?: '—' }}</strong><br>
                                        @if ($record->email)
                                            <span class="muted">{{ $record->email }}</span>
                                            @if ($record->email_verified_at)
                                                <span title="Email verified" aria-label="Email verified" style="color:#4ade80;">&#10003;</span>
                                            @else
                                                <span title="Email not verified" aria-label="Email not verified" style="color:#f87171;">&#10007;</span>
                                            @endif
                                            <br>
                                        @endif
                                        <span class="muted">{{ $record->mobile ?: '—' }}</span><br>
                                        <span class="muted">House {{ $record->house_no ?: '—' }}</span>
                                        @if ($record->members_count !== null)
                                            <br><span class="muted">Members: {{ $record->members_count }}</span>
                                        @endif
                                        @if ($record->dob)
                                            <br><span class="muted">DOB: {{ $record->dob->format('d M Y') }}</span>
                                        @endif
                                    </td>
                                @elseif ($column === 'record_dates')
                                    <td>
                                        <span>{{ $record->created_at?->format('d M Y, h:i A') ?? '—' }}</span><br>
                                        <span class="muted">Updated: {{ $record->updated_at?->format('d M Y, h:i A') ?? '—' }}</span>
                                    </td>
                                @elseif ($moduleKey === 'complaints' && $column === 'complaint_resident')
                                    <td>{{ $record->user?->name ?? '—' }}</td>
                                @elseif ($moduleKey === 'complaints' && $column === 'created_at')
                                    <td>{{ $record->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                                @elseif ($moduleKey === 'complaints' && $column === 'status')
                                    <td>{{ str($record->status)->replace('_', ' ')->title() }}</td>
                                @elseif ($moduleKey === 'complaints' && $column === 'rating')
                                    <td>{{ $record->rating ? $record->rating.' / 5' : '—' }}</td>
                                @elseif ($moduleKey === 'expenses' && $column === 'bill_title')
                                    <td>
                                        <span class="muted" style="display:block;font-size:11px;">{{ $record->bill_no ?: 'No bill number' }}</span>
                                        <strong>{{ $record->title }}</strong>
                                    </td>
                                @elseif ($moduleKey === 'expenses' && $column === 'expense_date')
                                    <td>{{ $record->expense_date?->format('d-m-Y') ?? '—' }}</td>
                                @elseif ($moduleKey === 'expenses' && $column === 'bill_photo')
                                    <td>
                                        @if ($record->bill_photo)
                                            <button type="button" class="bill-photo-preview" data-full-image="{{ asset('storage/'.$record->bill_photo) }}"
                                                data-image-alt="Bill photo for {{ $record->title }}" aria-label="View full bill photo for {{ $record->title }}"
                                                style="display:block;padding:0;border:0;background:none;cursor:zoom-in;">
                                                <img src="{{ asset('storage/'.$record->bill_photo) }}" alt="Bill photo for {{ $record->title }}"
                                                    width="100" height="100" style="width:100px;height:100px;object-fit:cover;border-radius:8px;">
                                            </button>
                                        @else
                                            <span class="muted">—</span>
                                        @endif
                                    </td>
                                @elseif ($moduleKey === 'expenses' && $column === 'amount')
                                    <td>₹{{ number_format((float) $record->amount, 2) }}</td>
                                @elseif ($moduleKey === 'expenses' && $column === 'created_by_date')
                                    <td>
                                        <span>{{ $record->created_at?->format('d-m-Y') ?? '—' }}</span><br>
                                        <span class="muted">By: {{ $record->created_by_name ?? $record->creator?->name ?? '—' }}</span>
                                    </td>
                                @else
                                    @php($value = $values[$column] ?? null)
                                    <td>{{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : ($value ?? '—') }}</td>
                                @endif
                            @endforeach
                            <td @if ($moduleKey === 'complaints') style="min-width:280px;" @endif>
                                @if ($moduleKey === 'expenses')
                                    <button type="button" class="button expense-items-preview"
                                        data-expense-title="{{ $record->title }}"
                                        data-items="{{ json_encode($record->items_detail ?? [], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                                        style="margin:0 6px 6px 0;">Item Detail</button>
                                @elseif ($moduleKey === 'complaints')
                                    <form method="POST" action="{{ route((request()->routeIs('tenantadmin.*') ? 'tenantadmin' : 'superadmin').'.records.complaints.status', array_filter([
                                        'record' => $record->getKey(),
                                        'tenant_id' => request()->routeIs('superadmin.*') ? $record->tenant_id : null,
                                    ], static fn ($value) => $value !== null)) }}" style="display:grid;gap:8px;">
                                        @csrf
                                        @method('PATCH')
                                        <select class="field" name="status" aria-label="Complaint status">
                                            @foreach (['pending' => 'Pending', 'progress' => 'In progress', 'resolved' => 'Resolved'] as $statusValue => $statusLabel)
                                                <option value="{{ $statusValue }}" @selected($record->status === $statusValue)>{{ $statusLabel }}</option>
                                            @endforeach
                                        </select>
                                        <textarea class="field" name="admin_remark" rows="2" maxlength="1000" placeholder="Add a remark for the resident">{{ $record->admin_remark }}</textarea>
                                        <button class="button" type="submit">Update status</button>
                                    </form>
                                @else
                                    <a class="button" href="{{ route((request()->routeIs('tenantadmin.*') ? 'tenantadmin' : 'superadmin').'.records.edit', array_filter([
                                        'module' => $moduleKey,
                                        'record' => $record->getKey(),
                                        'tenant_id' => $selectedTenant,
                                    ])) }}">View / update</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:16px;">
                <span class="muted" style="font-size:12px;">
                    Showing {{ number_format($records->firstItem()) }} to {{ number_format($records->lastItem()) }}
                    of {{ number_format($records->total()) }} records
                </span>
                @if ($records->hasPages())
                    <nav aria-label="Records pagination" style="display:flex;align-items:center;gap:8px;">
                        @if ($records->onFirstPage())
                            <span aria-disabled="true" style="padding:8px 11px;border:1px solid #293247;border-radius:8px;color:#657087;font-size:12px;">Previous</span>
                        @else
                            <a rel="prev" href="{{ $records->previousPageUrl() }}" style="padding:8px 11px;border:1px solid #364158;border-radius:8px;color:#e5e7eb;font-size:12px;">Previous</a>
                        @endif
                        <span aria-current="page" style="color:#bdc7d9;font-size:12px;">Page {{ $records->currentPage() }} of {{ $records->lastPage() }}</span>
                        @if ($records->hasMorePages())
                            <a rel="next" href="{{ $records->nextPageUrl() }}" style="padding:8px 11px;border:1px solid #364158;border-radius:8px;color:#e5e7eb;font-size:12px;">Next</a>
                        @else
                            <span aria-disabled="true" style="padding:8px 11px;border:1px solid #293247;border-radius:8px;color:#657087;font-size:12px;">Next</span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    </div>
    @if ($moduleKey === 'expenses')
        <dialog id="bill-photo-dialog" aria-label="Full-size bill photo"
            style="max-width:95vw;max-height:95vh;padding:12px;border:1px solid #364158;border-radius:14px;background:#0b1020;color:#e5e7eb;">
            <div style="display:flex;justify-content:flex-end;margin-bottom:8px;">
                <button type="button" id="close-bill-photo-dialog" class="button" aria-label="Close bill photo">Close</button>
            </div>
            <img id="bill-photo-dialog-image" alt="" style="display:block;max-width:90vw;max-height:82vh;width:auto;height:auto;object-fit:contain;">
        </dialog>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const dialog = document.querySelector('#bill-photo-dialog');
                const image = document.querySelector('#bill-photo-dialog-image');
                if (!dialog || !image) return;

                document.querySelectorAll('.bill-photo-preview').forEach((preview) => {
                    preview.addEventListener('click', () => {
                        image.src = preview.dataset.fullImage;
                        image.alt = preview.dataset.imageAlt || 'Full-size bill photo';
                        dialog.showModal();
                    });
                });

                document.querySelector('#close-bill-photo-dialog').addEventListener('click', () => dialog.close());
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) dialog.close();
                });
                dialog.addEventListener('close', () => {
                    image.removeAttribute('src');
                    image.alt = '';
                });
            });
        </script>
    @endif
    @if ($moduleKey === 'expenses')
        <dialog id="expense-items-dialog" aria-labelledby="expense-items-dialog-title"
            style="width:min(720px,95vw);max-height:90vh;padding:20px;border:1px solid #364158;border-radius:14px;background:#111827;color:#e5e7eb;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:16px;">
                <div>
                    <h2 id="expense-items-dialog-title" style="margin:0;font-size:20px;">Item Detail</h2>
                    <p id="expense-items-dialog-expense" class="muted" style="margin:5px 0 0;font-size:13px;"></p>
                </div>
                <button type="button" id="close-expense-items-dialog" class="button">Close</button>
            </div>
            <div style="max-height:60vh;overflow:auto;border:1px solid #293247;border-radius:10px;">
                <table style="width:100%;min-width:0;">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th style="text-align:right;">Quantity</th>
                            <th style="text-align:right;">Price</th>
                            <th style="text-align:right;">Total</th>
                        </tr>
                    </thead>
                    <tbody id="expense-items-dialog-body"></tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" style="text-align:right;">Grand Total</th>
                            <th id="expense-items-dialog-total" style="text-align:right;"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </dialog>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const dialog = document.querySelector('#expense-items-dialog');
                const body = document.querySelector('#expense-items-dialog-body');
                const title = document.querySelector('#expense-items-dialog-expense');
                const totalOutput = document.querySelector('#expense-items-dialog-total');
                if (!dialog || !body || !title || !totalOutput) return;

                const money = (amount) => `₹${Number(amount).toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                })}`;

                document.querySelectorAll('.expense-items-preview').forEach((button) => {
                    button.addEventListener('click', () => {
                        const items = JSON.parse(button.dataset.items || '[]');
                        body.replaceChildren();
                        title.textContent = button.dataset.expenseTitle || '';

                        let total = 0;
                        items.forEach((item) => {
                            const row = document.createElement('tr');
                            const itemTotal = Number(item.total_price) || 0;
                            total += itemTotal;
                            [item.name, item.quantity, money(item.price), money(itemTotal)].forEach((value, index) => {
                                const cell = document.createElement('td');
                                cell.textContent = value ?? '';
                                if (index > 0) cell.style.textAlign = 'right';
                                row.append(cell);
                            });
                            body.append(row);
                        });

                        if (items.length === 0) {
                            const row = document.createElement('tr');
                            const cell = document.createElement('td');
                            cell.colSpan = 4;
                            cell.textContent = 'No item details available.';
                            row.append(cell);
                            body.append(row);
                        }

                        totalOutput.textContent = money(total);
                        dialog.showModal();
                    });
                });

                document.querySelector('#close-expense-items-dialog').addEventListener('click', () => dialog.close());
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) dialog.close();
                });
            });
        </script>
    @endif
@endsection
