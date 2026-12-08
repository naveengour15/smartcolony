@extends('layouts.superadmin')

@section('title', 'Colony Settings')

@section('panel-content')
    @php($routePrefix = $isSuperAdmin ? 'superadmin' : 'tenantadmin')
    <div style="max-width:1100px;margin:0 auto;">
        <div style="margin-bottom:22px;">
            <p class="muted" style="margin:0 0 5px;font-size:12px;">ADMINISTRATION</p>
            <h1 style="margin:0;font-size:28px;">Colony Settings</h1>
            <p class="muted" style="margin:7px 0 0;font-size:13px;">Manage colony details and payment bank accounts.</p>
        </div>

        @if ($errors->any())
            <div class="panel" role="alert" style="margin-bottom:18px;padding:14px;color:#fca5a5;font-size:13px;">
                @foreach ($errors->all() as $error)
                    <p style="margin:4px 0;">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($isSuperAdmin && ! $tenant)
            <form method="GET" action="{{ route('superadmin.settings.index') }}" class="panel" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap;padding:18px;margin-bottom:20px;">
                <label style="min-width:240px;flex:1;">
                    <span class="field-label">Select colony</span>
                    <select class="field" name="tenant_id" required>
                        <option value="">Choose a colony</option>
                        @foreach ($tenants as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="button" type="submit">Open settings</button>
            </form>
        @endif

        @if ($tenant)
            <section class="panel" style="padding:22px;margin-bottom:24px;">
                <h2 style="margin:0 0 18px;font-size:20px;">Tenant Settings · {{ $tenant->name }}</h2>
                <form method="POST" enctype="multipart/form-data"
                    action="{{ route($routePrefix.'.settings.tenant.update', $isSuperAdmin ? ['tenant_id' => $tenant->id] : []) }}">
                    @csrf
                    @method('PUT')

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:14px;">
                        <label>
                            <span class="field-label">Colony Name *</span>
                            <input class="field" name="name" value="{{ old('name', $tenant->name) }}" required maxlength="150">
                        </label>
                        <label>
                            <span class="field-label">Contact</span>
                            <input class="field" name="contact" value="{{ old('contact', $tenant->contact) }}" maxlength="30">
                        </label>
                        <label>
                            <span class="field-label">Email</span>
                            <input class="field" type="email" name="email" value="{{ old('email', $tenant->email) }}" maxlength="191">
                        </label>
                        <label>
                            <span class="field-label">Colony Registration No.</span>
                            <input class="field" name="registration_no" value="{{ old('registration_no', $tenant->registration_no) }}" maxlength="100">
                        </label>
                        <label>
                            <span class="field-label">State</span>
                            <input class="field" name="state" value="{{ old('state', $tenant->state) }}" maxlength="100">
                        </label>
                        <label>
                            <span class="field-label">City</span>
                            <input class="field" name="city" value="{{ old('city', $tenant->city) }}" maxlength="100">
                        </label>
                        <label>
                            <span class="field-label">Pincode</span>
                            <input class="field" name="pincode" value="{{ old('pincode', $tenant->pincode) }}" maxlength="20">
                        </label>
                        <label>
                            <span class="field-label">Latitude</span>
                            <input class="field" type="number" name="latitude" value="{{ old('latitude', $tenant->latitude) }}" min="-90" max="90" step="0.0000001">
                        </label>
                        <label>
                            <span class="field-label">Longitude</span>
                            <input class="field" type="number" name="longitude" value="{{ old('longitude', $tenant->longitude) }}" min="-180" max="180" step="0.0000001">
                        </label>
                        <label style="grid-column:1/-1;">
                            <span class="field-label">Address</span>
                            <textarea class="field" name="address" rows="3" maxlength="2000">{{ old('address', $tenant->address) }}</textarea>
                        </label>
                        <label>
                            <span class="field-label">Colony Image</span>
                            <input class="field" type="file" name="colony_image" accept="image/jpeg,image/png,image/webp">
                            @if ($tenant->colony_image)
                                <img src="{{ asset('storage/'.$tenant->colony_image) }}" alt="Current colony image" style="display:block;width:90px;height:90px;margin-top:8px;object-fit:cover;border-radius:8px;">
                            @endif
                        </label>
                        <label>
                            <span class="field-label">Colony Logo</span>
                            <input class="field" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
                            @if ($tenant->logo)
                                <img src="{{ asset('storage/'.$tenant->logo) }}" alt="Current colony logo" style="display:block;width:90px;height:90px;margin-top:8px;object-fit:contain;border-radius:8px;background:#fff;">
                            @endif
                        </label>
                    </div>

                    <div style="margin-top:20px;">
                        <button class="button" type="submit">Save tenant settings</button>
                    </div>
                </form>
            </section>

            <section class="panel" style="padding:22px;margin-bottom:24px;">
                <h2 style="margin:0 0 18px;font-size:20px;">Add Bank Account</h2>
                <form method="POST" enctype="multipart/form-data"
                    action="{{ route($routePrefix.'.settings.banks.store', $isSuperAdmin ? ['tenant_id' => $tenant->id] : []) }}">
                    @csrf
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px;">
                        <label>
                            <span class="field-label">Bank Account Name *</span>
                            <input class="field" name="bank_account_name" value="{{ old('bank_account_name') }}" required maxlength="150">
                        </label>
                        <label>
                            <span class="field-label">Bank *</span>
                            <input class="field" name="bank" value="{{ old('bank') }}" required maxlength="150">
                        </label>
                        <label>
                            <span class="field-label">Bank Account No. *</span>
                            <input class="field" name="bank_account_no" value="{{ old('bank_account_no') }}" required maxlength="50">
                        </label>
                        <label>
                            <span class="field-label">IFSC No. *</span>
                            <input class="field" name="ifsc_no" value="{{ old('ifsc_no') }}" required maxlength="20">
                        </label>
                        <label>
                            <span class="field-label">QR Code Photo</span>
                            <input class="field" type="file" name="qr_code_photo" accept="image/jpeg,image/png,image/webp">
                        </label>
                        <label>
                            <span class="field-label">Status *</span>
                            <select class="field" name="status" required>
                                <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                            </select>
                        </label>
                    </div>
                    <div style="margin-top:18px;">
                        <button class="button" type="submit">Add bank account</button>
                    </div>
                </form>
            </section>

            <section>
                <h2 style="margin:0 0 14px;font-size:20px;">Saved Bank Details</h2>
                @forelse ($bankDetails as $bank)
                    <article class="panel" style="padding:20px;margin-bottom:14px;">
                        <form method="POST" enctype="multipart/form-data"
                            action="{{ route($routePrefix.'.settings.banks.update', array_filter(['bankDetail' => $bank->id, 'tenant_id' => $isSuperAdmin ? $tenant->id : null])) }}">
                            @csrf
                            @method('PUT')
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px;">
                                <label>
                                    <span class="field-label">Bank Account Name</span>
                                    <input class="field" name="bank_account_name" value="{{ $bank->bank_account_name }}" required maxlength="150">
                                </label>
                                <label>
                                    <span class="field-label">Bank</span>
                                    <input class="field" name="bank" value="{{ $bank->bank }}" required maxlength="150">
                                </label>
                                <label>
                                    <span class="field-label">Bank Account No.</span>
                                    <input class="field" name="bank_account_no" value="{{ $bank->bank_account_no }}" required maxlength="50">
                                </label>
                                <label>
                                    <span class="field-label">IFSC No.</span>
                                    <input class="field" name="ifsc_no" value="{{ $bank->ifsc_no }}" required maxlength="20">
                                </label>
                                <label>
                                    <span class="field-label">Replace QR Code Photo</span>
                                    <input class="field" type="file" name="qr_code_photo" accept="image/jpeg,image/png,image/webp">
                                    @if ($bank->qr_code_photo)
                                        <img src="{{ asset('storage/'.$bank->qr_code_photo) }}" alt="Bank QR code" style="display:block;width:100px;height:100px;margin-top:8px;object-fit:contain;border-radius:8px;background:#fff;">
                                        <span style="display:flex;align-items:center;gap:7px;margin-top:8px;">
                                            <input type="checkbox" name="remove_qr_code" value="1">
                                            <span class="muted" style="font-size:12px;">Remove QR code</span>
                                        </span>
                                    @endif
                                </label>
                                <label>
                                    <span class="field-label">Status</span>
                                    <select class="field" name="status" required>
                                        <option value="active" @selected($bank->status === 'active')>Active</option>
                                        <option value="inactive" @selected($bank->status === 'inactive')>Inactive</option>
                                    </select>
                                </label>
                            </div>
                            <div style="display:flex;gap:10px;margin-top:16px;">
                                <button class="button" type="submit">Save bank details</button>
                        </form>
                                <form method="POST" action="{{ route($routePrefix.'.settings.banks.destroy', array_filter(['bankDetail' => $bank->id, 'tenant_id' => $isSuperAdmin ? $tenant->id : null])) }}" onsubmit="return confirm('Delete these bank details?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button" type="submit" style="background:#7f1d1d;color:#fee2e2;">Delete</button>
                                </form>
                            </div>
                    </article>
                @empty
                    <div class="panel muted" style="padding:18px;">No bank details have been added for this colony.</div>
                @endforelse
            </section>
        @endif
    </div>
@endsection
