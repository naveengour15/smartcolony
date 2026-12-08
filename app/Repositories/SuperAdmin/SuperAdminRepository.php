<?php

namespace App\Repositories\SuperAdmin;

use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\Concerns\TenantScope;
use App\Models\Event;
use App\Models\EventPayment;
use App\Models\EventRsvp;
use App\Models\MaintenanceBill;
use App\Models\Role;
use App\Models\ServiceProvider;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Models\Visitor;
use App\Support\AdminModules;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SuperAdminRepository
{
    public function modules(): array
    {
        return AdminModules::all();
    }

    public function enabledModules(int $tenantId): array
    {
        $enabledNames = TenantModule::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->pluck('name')
            ->all();

        return array_intersect_key($this->modules(), array_flip($enabledNames));
    }

    public function isModuleEnabled(int $tenantId, string $moduleName): bool
    {
        return TenantModule::query()
            ->where('tenant_id', $tenantId)
            ->where('name', $moduleName)
            ->where('status', 'active')
            ->exists();
    }

    public function dashboard(?int $tenantId = null): array
    {
        $counts = [];
        foreach ($this->modules() as $key => $module) {
            if (! ($module['model'] ?? null)) {
                continue;
            }
            $query = $this->moduleQuery($module['model']);
            if ($tenantId !== null) {
                $query->where('tenant_id', $tenantId);
            }
            $counts[$key] = $query->count();
        }

        return [
            'tenants' => Tenant::query()->orderBy('name')->get(),
            'counts' => $counts,
            'totalRecords' => array_sum($counts),
        ];
    }

    public function rolesWorkspace(?int $tenantId, int $rolePerPage = 10, int $residentPerPage = 10, array $filters = []): array
    {
        $roleQuery = Role::withoutGlobalScope(TenantScope::class)->with('tenant');
        $residentQuery = User::withoutGlobalScope(TenantScope::class)->with('tenant');

        if ($tenantId !== null) {
            $roleQuery->where('tenant_id', $tenantId);
            $residentQuery->where('tenant_id', $tenantId);
        }
        if (filled($filters['role_name'] ?? null)) {
            $roleQuery->where('name', 'like', '%'.$filters['role_name'].'%');
        }
        if (filled($filters['resident'] ?? null)) {
            $residentQuery->where(function (Builder $query) use ($filters): void {
                $term = $filters['resident'];
                $query->where('name', 'like', '%'.$term.'%')
                    ->orWhere('mobile', 'like', '%'.$term.'%')
                    ->orWhere('house_no', 'like', '%'.$term.'%');
            });
        }

        $roles = $roleQuery->orderBy('tenant_id')->orderBy('name')->get();
        $roleRecords = (clone $roleQuery)
            ->orderBy('tenant_id')
            ->orderBy('name')
            ->paginate($rolePerPage, ['*'], 'role_page')
            ->withQueryString();
        $residents = $residentQuery
            ->where('role', 'resident')
            ->orderBy('tenant_id')
            ->orderBy('name')
            ->paginate($residentPerPage, ['*'], 'resident_page')
            ->withQueryString();

        $assignedRoleIds = $residents->getCollection()
            ->pluck('role_id')
            ->filter()
            ->unique();
        $assignedRoles = Role::withoutGlobalScope(TenantScope::class)
            ->whereIn('id', $assignedRoleIds)
            ->get()
            ->keyBy('id');

        return [
            'roles' => $roles,
            'roleRecords' => $roleRecords,
            'residents' => $residents,
            'assignedRoles' => $assignedRoles,
            'permissions' => Role::PERMISSIONS,
        ];
    }

    public function records(string $moduleKey, ?int $tenantId, int $perPage = 10, array $filters = []): LengthAwarePaginator
    {
        abort_unless(isset($this->modules()[$moduleKey]) && ($this->modules()[$moduleKey]['model'] ?? null), 404);

        $module = $this->modules()[$moduleKey];
        $query = $this->moduleQuery($module['model'])->with('tenant');

        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        if ($moduleKey === 'expenses') {
            $query->with('creator');
        } elseif ($moduleKey === 'complaints') {
            $query->with(['user' => fn (BelongsTo $userQuery) => $userQuery
                ->withoutGlobalScope(TenantScope::class)]);
        }

        foreach ($this->filterDefinitions()[$moduleKey] ?? [] as $field => $definition) {
            $value = $filters[$field] ?? null;
            if (! filled($value)) {
                continue;
            }

            if ($definition['type'] === 'search') {
                $query->where(function (Builder $searchQuery) use ($definition, $value): void {
                    foreach ($definition['columns'] as $column) {
                        if (str_contains($column, '.')) {
                            [$relation, $relatedColumn] = explode('.', $column, 2);
                            $searchQuery->orWhereHas($relation, fn (Builder $relatedQuery) => $relatedQuery
                                ->withoutGlobalScope(TenantScope::class)
                                ->where($relatedColumn, 'like', '%'.$value.'%'));
                        } else {
                            $searchQuery->orWhere($column, 'like', '%'.$value.'%');
                        }
                    }
                });
            } elseif ($field === 'user_id') {
                $value === 'assigned' ? $query->whereNotNull('user_id') : $query->whereNull('user_id');
            } elseif ($field === 'poll_question') {
                $value === 'yes' ? $query->whereNotNull('poll_question') : $query->whereNull('poll_question');
            } elseif ($definition['type'] === 'date') {
                $query->whereDate($definition['column'], $value);
            } else {
                $query->where($field, $value);
            }
        }

        return $query->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    public function filterDefinitions(): array
    {
        return [
            'users' => [
                'name' => ['label' => 'Name', 'type' => 'search', 'columns' => ['name']],
                'mobile' => ['label' => 'Mobile', 'type' => 'search', 'columns' => ['mobile']],
                'house_no' => ['label' => 'House number', 'type' => 'search', 'columns' => ['house_no', 'block']],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
                'role' => ['label' => 'Role', 'type' => 'select', 'options' => ['admin' => 'Admin', 'president' => 'President', 'resident' => 'Resident', 'security' => 'Security']],
            ],
            'maintenance-bills' => [
                'resident' => ['label' => 'Resident / house / mobile', 'type' => 'search', 'columns' => ['user.name', 'user.mobile', 'user.house_no']],
                'period' => ['label' => 'Billing period', 'type' => 'search', 'columns' => ['period']],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'paid' => 'Paid', 'overdue' => 'Overdue']],
                'due_date' => ['label' => 'Due date', 'type' => 'date', 'column' => 'due_date'],
            ],
            'expenses' => [
                'task' => ['label' => 'Task / bill number / description', 'type' => 'search', 'columns' => ['title', 'bill_no', 'description']],
                'expense_date' => ['label' => 'Expense date', 'type' => 'date', 'column' => 'expense_date'],
            ],
            'complaints' => [
                'title' => ['label' => 'Issue title', 'type' => 'search', 'columns' => ['title', 'description']],
                'resident' => ['label' => 'Resident / house', 'type' => 'search', 'columns' => ['user.name', 'user.house_no']],
                'category' => ['label' => 'Category', 'type' => 'select', 'options' => ['plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'generator' => 'Generator', 'other' => 'Other']],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'progress' => 'In progress', 'resolved' => 'Resolved']],
            ],
            'visitors' => [
                'visitor_name' => ['label' => 'Visitor / phone / vehicle', 'type' => 'search', 'columns' => ['visitor_name', 'phone', 'vehicle_no']],
                'resident' => ['label' => 'Resident / house', 'type' => 'search', 'columns' => ['resident.name', 'resident.house_no']],
                'purpose' => ['label' => 'Purpose', 'type' => 'search', 'columns' => ['purpose']],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['expected' => 'Expected', 'checked_in' => 'Checked in', 'checked_out' => 'Checked out']],
            ],
            'notices' => [
                'title' => ['label' => 'Headline / details', 'type' => 'search', 'columns' => ['title', 'body']],
                'tag' => ['label' => 'Category', 'type' => 'search', 'columns' => ['tag']],
            ],
            'events' => [
                'title' => ['label' => 'Event / location', 'type' => 'search', 'columns' => ['title', 'location']],
                'amount_type' => ['label' => 'Contribution', 'type' => 'select', 'options' => ['fixed' => 'Fixed amount', 'open' => 'Open contribution']],
                'event_date' => ['label' => 'Event date', 'type' => 'date', 'column' => 'event_date'],
            ],
            'event-organisers' => [
                'name' => ['label' => 'Organiser / mobile', 'type' => 'search', 'columns' => ['name', 'mobile']],
                'event' => ['label' => 'Event', 'type' => 'search', 'columns' => ['event.title']],
            ],
            'event-rsvps' => [
                'resident' => ['label' => 'Resident / house', 'type' => 'search', 'columns' => ['user.name', 'user.house_no']],
                'event' => ['label' => 'Event', 'type' => 'search', 'columns' => ['event.title']],
            ],
            'event-payments' => [
                'resident' => ['label' => 'Resident / house', 'type' => 'search', 'columns' => ['user.name', 'user.house_no']],
                'event' => ['label' => 'Event', 'type' => 'search', 'columns' => ['event.title']],
                'status' => ['label' => 'Payment status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
                'paid_at' => ['label' => 'Paid date', 'type' => 'date', 'column' => 'paid_at'],
            ],
            'parking-slots' => [
                'slot_no' => ['label' => 'Slot / house / vehicle', 'type' => 'search', 'columns' => ['slot_no', 'house_no', 'vehicle_no', 'user.name']],
                'type' => ['label' => 'Vehicle type', 'type' => 'select', 'options' => ['car' => 'Car', 'bike' => 'Bike', 'other' => 'Other']],
                'user_id' => ['label' => 'Assignment', 'type' => 'select', 'options' => ['assigned' => 'Assigned', 'vacant' => 'Vacant']],
            ],
            'service-providers' => [
                'name' => ['label' => 'Provider / phone', 'type' => 'search', 'columns' => ['name', 'phone']],
                'category' => ['label' => 'Category', 'type' => 'search', 'columns' => ['category']],
                'verified' => ['label' => 'Verification', 'type' => 'select', 'options' => ['1' => 'Verified', '0' => 'Unverified']],
            ],
            'community-posts' => [
                'content' => ['label' => 'Announcement', 'type' => 'search', 'columns' => ['content', 'poll_question', 'user.name']],
                'poll_question' => ['label' => 'Poll', 'type' => 'select', 'options' => ['yes' => 'With polls', 'no' => 'Without polls']],
                'poll_question' => ['label' => 'Polls', 'type' => 'select', 'options' => ['yes' => 'With polls', 'no' => 'Without polls']],
            ],
            'healthcare-contacts' => [
                'name' => ['label' => 'Facility / phone', 'type' => 'search', 'columns' => ['name', 'phone']],
                'category' => ['label' => 'Category', 'type' => 'search', 'columns' => ['category']],
            ],
            'job-posts' => [
                'title' => ['label' => 'Title / contact', 'type' => 'search', 'columns' => ['title', 'contact', 'description']],
                'type' => ['label' => 'Listing type', 'type' => 'select', 'options' => ['job' => 'Job', 'service' => 'Service']],
            ],
        ];
    }

    public function recordForEdit(string $moduleKey, int $recordId, ?int $tenantId): Model
    {
        abort_unless(isset($this->modules()[$moduleKey]) && ($this->modules()[$moduleKey]['model'] ?? null), 404);

        $query = $this->moduleQuery($this->modules()[$moduleKey]['model'])->with('tenant');

        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        return $query->findOrFail($recordId);
    }

    public function newRecord(string $moduleKey, int $tenantId): Model
    {
        abort_unless(isset($this->modules()[$moduleKey]) && ($this->modules()[$moduleKey]['model'] ?? null) && $moduleKey !== 'roles', 404);
        $modelClass = $this->modules()[$moduleKey]['model'];
        $record = new $modelClass;
        $record->setAttribute('tenant_id', $tenantId);

        if ($record instanceof User) {
            $record->setAttribute('role', 'resident');
            $record->setAttribute('status', 'approved');
        } elseif ($record instanceof MaintenanceBill || $record instanceof Complaint) {
            $record->setAttribute('status', 'pending');
        } elseif ($record instanceof Visitor || $record instanceof EventPayment) {
            $record->setAttribute('status', 'pending');
        } elseif ($record instanceof ServiceProvider) {
            $record->setAttribute('verified', false);
        }

        return $record;
    }

    public function editableFields(string $moduleKey, Model $record): array
    {
        $columns = collect(Schema::getColumns($record->getTable()))->keyBy('name');

        return collect($record->getFillable())
            ->reject(fn (string $field) => in_array($field, ['password', 'remember_token', 'tenant_id'], true))
            ->filter(fn (string $field) => $columns->has($field))
            ->map(function (string $field) use ($record, $columns): array {
                $column = $columns->get($field);
                $type = $column['type_name'];
                $value = $record->getAttribute($field);

                if ($value instanceof \DateTimeInterface) {
                    $value = $value->format('Y-m-d');
                } elseif (is_array($value)) {
                    $value = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                }

                return [
                    'name' => $field,
                    'label' => str($field)->replace('_', ' ')->title()->toString(),
                    'type' => $type === 'enum' ? 'enum' : (str_starts_with($column['type'], 'tinyint(1)') ? 'boolean' : match ($type) {
                        'text', 'mediumtext', 'longtext' => 'textarea',
                        'json' => 'json',
                        'date' => 'date',
                        'datetime', 'timestamp' => 'datetime-local',
                        'int', 'integer', 'bigint', 'smallint', 'tinyint' => 'number',
                        'decimal', 'float', 'double', 'real' => 'number',
                        default => $field === 'email' ? 'email' : 'text',
                    }),
                    'value' => $value,
                    'nullable' => $column['nullable'],
                    'options' => $type === 'enum' ? $this->enumOptions($column['type']) : [],
                    'step' => in_array($type, ['decimal', 'float', 'double', 'real'], true) ? '0.01' : '1',
                ];
            })
            ->values()
            ->all();
    }

    public function updateRules(string $moduleKey, Model $record): array
    {
        abort_unless(isset($this->modules()[$moduleKey]) && ($this->modules()[$moduleKey]['model'] ?? null), 404);

        $model = new ($this->modules()[$moduleKey]['model']);
        $columns = collect(Schema::getColumns($model->getTable()))->keyBy('name');
        $rules = [];

        foreach ($model->getFillable() as $field) {
            if (in_array($field, ['password', 'remember_token', 'tenant_id'], true) || ! $columns->has($field)) {
                continue;
            }

            $column = $columns->get($field);
            $fieldRules = [$column['nullable'] ? 'nullable' : 'required'];
            $type = $column['type_name'];

            if ($type === 'enum') {
                $fieldRules[] = Rule::in($this->enumOptions($column['type']));
            } elseif ($type === 'json') {
                $fieldRules[] = 'json';
            } elseif (in_array($type, ['int', 'integer', 'bigint', 'smallint', 'tinyint'], true)) {
                $fieldRules[] = 'integer';
            } elseif (in_array($type, ['decimal', 'float', 'double', 'real'], true)) {
                $fieldRules[] = 'numeric';
            } elseif (in_array($type, ['date', 'datetime', 'timestamp'], true)) {
                $fieldRules[] = 'date';
            } else {
                $fieldRules[] = 'string';
                if (preg_match('/\\((\\d+)\\)/', $column['type'], $matches)) {
                    $fieldRules[] = 'max:'.min((int) $matches[1], 10000);
                } else {
                    $fieldRules[] = 'max:10000';
                }
            }

            if ($model instanceof User && in_array($field, ['mobile', 'email'], true)) {
                $fieldRules[] = Rule::unique('users', $field)
                    ->where('tenant_id', $record->tenant_id)
                    ->ignore($record->getKey());
            }

            $rules[$field] = $fieldRules;
        }

        return $rules;
    }

    public function createRules(string $moduleKey, Model $record): array
    {
        $rules = $this->updateRules($moduleKey, $record);

        foreach ([
            'user_id' => User::class,
            'posted_by' => User::class,
            'added_by' => User::class,
            'created_by' => User::class,
            'resident_id' => User::class,
            'assigned_to' => User::class,
            'event_id' => Event::class,
            'complaint_id' => Complaint::class,
            'community_post_id' => CommunityPost::class,
        ] as $field => $relatedModel) {
            if (array_key_exists($field, $rules)) {
                $table = (new $relatedModel)->getTable();
                $rules[$field][] = Rule::exists($table, 'id')
                    ->where('tenant_id', $record->tenant_id);
            }
        }

        if ($record instanceof User) {
            $rules['password'] = ['required', 'string', 'min:8', 'max:255'];
            $rules['role'] = ['required', Rule::in(['resident'])];
            $rules['status'] = ['required', Rule::in(['pending', 'approved'])];
        }

        if ($record instanceof EventRsvp) {
            $rules['user_id'][] = Rule::unique('event_rsvps', 'user_id')
                ->where('tenant_id', $record->tenant_id)
                ->where('event_id', request()->input('event_id'));
        }

        return $rules;
    }

    public function createRecord(Model $record, array $attributes): Model
    {
        return $this->updateRecord($record, $attributes);
    }

    public function updateRecord(Model $record, array $attributes): Model
    {
        foreach ($attributes as $field => $value) {
            if (Schema::getColumnType($record->getTable(), $field) === 'json' && $value !== null) {
                $attributes[$field] = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            }
        }

        $record->fill($attributes);
        $record->save();

        return $record->refresh();
    }

    public function createTenant(array $attributes): Tenant
    {
        return DB::transaction(function () use ($attributes): Tenant {
            $tenant = Tenant::query()->create($attributes);
            $residentRole = new Role([
                'name' => 'Resident',
                'color' => '#5B6472',
                'permissions' => ['View residents'],
            ]);
            $residentRole->tenant_id = $tenant->id;
            $residentRole->save();
            TenantModule::seedForTenant((int) $tenant->id);

            return $tenant;
        });
    }

    public function toggleTenantStatus(Tenant $tenant): Tenant
    {
        $tenant->update(['is_active' => ! $tenant->is_active]);

        return $tenant->refresh();
    }

    private function moduleQuery(string $modelClass): Builder
    {
        $query = $modelClass::withoutGlobalScope(TenantScope::class);

        if ($modelClass === MaintenanceBill::class) {
            $query->withTrashed();
        }

        return $query;
    }

    private function enumOptions(string $definition): array
    {
        preg_match_all("/'((?:\\\\\\\\.|[^'])*)'/", $definition, $matches);

        return array_map(
            static fn (string $option): string => str_replace("\\\\'", "'", $option),
            $matches[1]
        );
    }
}
