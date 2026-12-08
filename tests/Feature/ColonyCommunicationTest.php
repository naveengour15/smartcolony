<?php

namespace Tests\Feature;

use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\Concerns\TenantContext;
use App\Models\Concerns\TenantScope;
use App\Models\SuperAdmin\SuperAdmin;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ColonyCommunicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::set(1);
    }

    public function test_all_approved_residents_can_view_and_reply_to_colony_issues(): void
    {
        $resident = $this->resident('Resident One', '9811111101');
        $otherResident = $this->resident('Resident Two', '9811111102');
        $complaint = Complaint::create([
            'user_id' => $resident->id,
            'category' => 'other',
            'title' => 'Broken gate',
            'status' => 'pending',
        ]);

        $this->actingAs($otherResident)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('Broken gate')
            ->assertSee('Colony discussion');
        $this->get(route('complaints.index', [
            'q' => 'Broken',
            'category' => 'other',
            'status' => 'pending',
        ]))->assertOk()->assertSee('Broken gate');
        $this->get(route('complaints.index', ['q' => 'missing issue']))
            ->assertOk()
            ->assertDontSee('Broken gate');

        $this->post(route('complaints.messages.store', $complaint), ['body' => 'I can help coordinate the repair.'])
            ->assertRedirect()
            ->assertSessionHas('toast', 'Reply added to issue');

        $this->assertDatabaseHas('complaint_messages', [
            'tenant_id' => 1,
            'complaint_id' => $complaint->id,
            'user_id' => $otherResident->id,
            'body' => 'I can help coordinate the repair.',
        ]);
    }

    public function test_residents_can_attach_an_image_to_a_complaint(): void
    {
        Storage::fake('public');
        $resident = $this->resident('Image Reporter', '9811111198');

        $this->actingAs($resident)
            ->get(route('complaints.create'))
            ->assertOk()
            ->assertSee('Attach Image (Optional)')
            ->assertSee('enctype="multipart/form-data"', false);

        $this->post(route('complaints.store'), [
            'category' => 'other',
            'title' => 'Broken lobby window',
            'description' => 'The lower panel is cracked.',
            'image' => UploadedFile::fake()->image('broken-window.jpg'),
        ])->assertRedirect(route('complaints.index'))
            ->assertSessionHas('toast', 'Complaint submitted');

        $complaint = Complaint::where('title', 'Broken lobby window')->firstOrFail();
        $this->assertNotNull($complaint->image_path);
        $this->assertTrue(Storage::disk('public')->exists($complaint->image_path));

        $this->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('Image attached to Broken lobby window')
            ->assertSee(asset('storage/'.$complaint->image_path));
    }

    public function test_tenant_admin_and_superadmin_can_attach_images_to_complaints(): void
    {
        Storage::fake('public');
        $tenant = Tenant::query()->findOrFail(1);
        $tenant->update([
            'email' => 'colony-admin@example.test',
            'password' => 'tenant-admin-password',
        ]);
        $resident = $this->resident('Admin Complaint Resident', '9811111197');

        $this->actingAs($tenant, 'tenant')
            ->get(route('tenantadmin.records.create', 'complaints'))
            ->assertOk()
            ->assertSee('Complaint image')
            ->assertSee('Resident name')
            ->assertSee('Admin Complaint Resident');
        $this->post(route('tenantadmin.records.store', 'complaints'), [
            'user_id' => $resident->id,
            'category' => 'other',
            'title' => 'Tenant admin complaint',
            'description' => 'Complaint raised by tenant admin.',
            'status' => 'pending',
            'image' => UploadedFile::fake()->image('tenant-complaint.jpg'),
        ])->assertRedirect(route('tenantadmin.records', 'complaints'));

        $tenantComplaint = Complaint::where('title', 'Tenant admin complaint')->firstOrFail();
        $this->assertDatabaseHas('complaints', [
            'id' => $tenantComplaint->id,
            'user_id' => $resident->id,
        ]);
        $this->get(route('tenantadmin.records', 'complaints'))
            ->assertOk()
            ->assertSee('Resident name')
            ->assertSee('Admin Complaint Resident')
            ->assertSee($tenantComplaint->created_at->format('d-m-Y H:i'))
            ->assertSee('Update status')
            ->assertDontSee('View / Edit')
            ->assertDontSee('updated_at')
            ->assertDontSee('Updated:');
        $this->assertNotNull($tenantComplaint->image_path);
        $this->assertTrue(Storage::disk('public')->exists($tenantComplaint->image_path));

        Auth::guard('tenant')->logout();
        $superAdmin = SuperAdmin::create([
            'name' => 'Complaint Platform Admin',
            'email' => 'complaint-platform-admin@example.test',
            'password' => 'strong-password',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin, 'superadmin')
            ->get(route('superadmin.records.create', ['module' => 'complaints', 'tenant_id' => 1]))
            ->assertOk()
            ->assertSee('Complaint image')
            ->assertSee('Resident name')
            ->assertSee('Admin Complaint Resident');
        $this->post(route('superadmin.records.store', 'complaints'), [
            'tenant_id' => 1,
            'user_id' => $resident->id,
            'category' => 'electrical',
            'title' => 'Superadmin complaint',
            'description' => 'Complaint raised by superadmin.',
            'status' => 'pending',
            'image' => UploadedFile::fake()->image('superadmin-complaint.png'),
        ])->assertRedirect(route('superadmin.records', ['module' => 'complaints', 'tenant_id' => 1]));

        $superAdminComplaint = Complaint::where('title', 'Superadmin complaint')->firstOrFail();
        $this->assertDatabaseHas('complaints', [
            'id' => $superAdminComplaint->id,
            'user_id' => $resident->id,
        ]);
        $this->assertNotNull($superAdminComplaint->image_path);
        $this->assertTrue(Storage::disk('public')->exists($superAdminComplaint->image_path));
    }

    public function test_panel_complaints_are_not_editable_but_status_and_remarks_can_be_updated(): void
    {
        $tenant = Tenant::query()->findOrFail(1);
        $tenant->update([
            'email' => 'colony-admin@example.test',
            'password' => 'tenant-admin-password',
        ]);
        $resident = $this->resident('Status Reporter', '9811111196');
        $complaint = Complaint::create([
            'user_id' => $resident->id,
            'category' => 'other',
            'title' => 'Lobby light broken',
            'status' => 'pending',
        ]);

        $this->actingAs($tenant, 'tenant')
            ->get(route('tenantadmin.records.edit', ['module' => 'complaints', 'record' => $complaint->id]))
            ->assertNotFound();
        $this->patch(route('tenantadmin.records.update', ['module' => 'complaints', 'record' => $complaint->id]), [
            'title' => 'Changed title',
        ])->assertNotFound();
        $this->patch(route('tenantadmin.records.complaints.status', $complaint->id), [
            'status' => 'progress',
            'admin_remark' => 'The electrician is checking the fixture.',
        ])->assertRedirect(route('tenantadmin.records', 'complaints'));
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'title' => 'Lobby light broken',
            'status' => 'progress',
            'admin_remark' => 'The electrician is checking the fixture.',
        ]);
        $this->get(route('tenantadmin.records', 'complaints'))
            ->assertOk()
            ->assertSee('The electrician is checking the fixture.')
            ->assertSee('In progress')
            ->assertDontSee('View / update');

        Auth::guard('tenant')->logout();
        $superAdmin = SuperAdmin::create([
            'name' => 'Status Platform Admin',
            'email' => 'status-platform-admin@example.test',
            'password' => 'strong-password',
            'is_active' => true,
        ]);
        $this->actingAs($superAdmin, 'superadmin')
            ->patch(route('superadmin.records.complaints.status', [
                'record' => $complaint->id,
                'tenant_id' => 1,
            ]), [
                'status' => 'resolved',
                'admin_remark' => 'The fixture has been repaired.',
            ])->assertRedirect(route('superadmin.records', ['module' => 'complaints', 'tenant_id' => 1]));
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'resolved',
            'admin_remark' => 'The fixture has been repaired.',
        ]);
    }

    public function test_only_the_complainant_can_rate_a_resolved_complaint_once(): void
    {
        $resident = $this->resident('Rating Reporter', '9811111195');
        $otherResident = $this->resident('Other Rating Resident', '9811111194');
        $complaint = Complaint::create([
            'user_id' => $resident->id,
            'category' => 'other',
            'title' => 'Water pump issue',
            'status' => 'pending',
        ]);

        $this->actingAs($resident)
            ->post(route('complaints.rating', $complaint), [
                'rating' => 5,
                'rating_remark' => 'test before resolution',
            ])->assertForbidden();
        $complaint->update(['status' => 'resolved']);

        $this->actingAs($otherResident)
            ->post(route('complaints.rating', $complaint), [
                'rating' => 5,
                'rating_remark' => 'Not my complaint',
            ])->assertForbidden();

        $this->actingAs($resident)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('Rate the resolution');
        $this->post(route('complaints.rating', $complaint), [
            'rating' => 5,
            'rating_remark' => 'The pump works well now.',
        ])->assertRedirect()
            ->assertSessionHas('toast', 'Thank you for rating the resolved complaint.');
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'rating' => 5,
            'rating_remark' => 'The pump works well now.',
        ]);
        $this->post(route('complaints.rating', $complaint), [
            'rating' => 1,
            'rating_remark' => 'Trying to replace my rating.',
        ])->assertRedirect()
            ->assertSessionHas('warning', 'A rating has already been submitted for this complaint.');
        $this->get(route('complaints.index'))
            ->assertOk()
            ->assertSee('Your rating: 5 / 5')
            ->assertSee('The pump works well now.');

        $tenant = Tenant::query()->findOrFail(1);
        $tenant->update([
            'email' => 'rating-admin@example.test',
            'password' => 'tenant-admin-password',
        ]);
        $this->actingAs($tenant, 'tenant')
            ->get(route('tenantadmin.records', 'complaints'))
            ->assertOk()
            ->assertSee('5 / 5')
            ->assertSee('The pump works well now.');
    }

    public function test_colony_officers_can_publish_polls_and_residents_can_vote_only_once(): void
    {
        $officer = User::create([
            'name' => 'Colony President',
            'mobile' => '9811111103',
            'password' => 'password',
            'role' => 'president',
            'status' => 'approved',
        ]);
        $resident = $this->resident('Poll Voter', '9811111104');
        $otherResident = $this->resident('Second Poll Voter', '9811111105');

        $this->actingAs($officer)
            ->post(route('community.store'), [
                'content' => 'Choose the best time for the meeting.',
                'poll_question' => 'Meeting time?',
                'poll_options' => ['Saturday', 'Sunday', '', ''],
            ])
            ->assertRedirect()
            ->assertSessionHas('toast', 'Post shared with community');

        $post = CommunityPost::firstOrFail();
        $this->actingAs($resident)
            ->get(route('community.index'))
            ->assertOk()
            ->assertSee('Meeting time?')
            ->assertSee('Saturday');

        $this->post(route('community.comments.store', $post), ['body' => 'Sunday works for my family.'])
            ->assertRedirect()
            ->assertSessionHas('toast', 'Comment added');
        $this->actingAs($otherResident)
            ->post(route('community.comments.store', $post), ['body' => 'Saturday works for us.'])
            ->assertRedirect()
            ->assertSessionHas('toast', 'Comment added');
        $this->get(route('community.index'))
            ->assertOk()
            ->assertSee('Sunday works for my family.')
            ->assertSee('Saturday works for us.');
        $this->actingAs($resident);
        $this->patch(route('community.update', $post), [
            'content' => 'Unauthorized edit attempt',
        ])->assertForbidden();
        $this->post(route('community.vote', $post), ['option_index' => 1])
            ->assertRedirect()
            ->assertSessionHas('toast', 'Your vote has been recorded');
        $this->post(route('community.vote', $post), ['option_index' => 0])
            ->assertRedirect()
            ->assertSessionHas('warning', 'You have already voted in this poll.');

        $this->assertDatabaseHas('community_poll_votes', [
            'community_post_id' => $post->id,
            'user_id' => $resident->id,
            'option_index' => 1,
        ]);
        $this->assertDatabaseCount('community_poll_votes', 1);
        $this->actingAs($officer)
            ->get(route('community.index'))
            ->assertOk()
            ->assertSee('Edit announcement / poll');
        $this->patch(route('community.update', $post), [
            'content' => 'Updated meeting announcement.',
            'poll_question' => 'Updated meeting day?',
            'poll_options' => ['Friday', 'Monday'],
        ])
            ->assertRedirect()
            ->assertSessionHas('toast', 'Announcement updated. Poll votes were reset because the options changed.');
        $this->assertDatabaseHas('community_posts', [
            'id' => $post->id,
            'content' => 'Updated meeting announcement.',
            'poll_question' => 'Updated meeting day?',
        ]);
        $this->assertDatabaseCount('community_poll_votes', 0);
        $this->actingAs($resident);
        $this->post(route('community.store'), ['content' => 'Resident-authored announcement'])
            ->assertForbidden();
    }

    public function test_colony_admin_can_generate_monthly_bills_and_publish_notices(): void
    {
        $admin = User::create([
            'name' => 'Colony Admin',
            'mobile' => '9811111106',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'approved',
        ]);
        $this->resident('Billing Resident One', '9811111107');
        $this->resident('Billing Resident Two', '9811111108');

        $this->actingAs($admin)
            ->post(route('maintenance.store'), [
                'user_id' => 'all',
                'period' => 'November 2026',
                'amount' => 1800,
                'due_date' => '2026-11-20',
            ])
            ->assertRedirect(route('maintenance.index'));

        $this->post(route('notices.store'), [
            'title' => 'Admin published notice',
            'body' => 'Colony meeting next week.',
            'tag' => 'Notice',
        ])->assertRedirect(route('notices.index'));

        $this->assertDatabaseCount('maintenance_bills', 2);
        $this->assertDatabaseHas('notices', [
            'title' => 'Admin published notice',
            'posted_by' => $admin->id,
        ]);
    }

    public function test_colony_admin_can_add_roles_from_the_top_level_add_flow(): void
    {
        $admin = User::create([
            'name' => 'Role Admin',
            'mobile' => '9811111199',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertSee('aria-label="Home"', false)
            ->assertSeeText('Add Role');

        $this->post(route('roles.store'), [
            'name' => 'Community Moderator',
            'color' => '#2255AA',
            'permissions' => ['Manage complaints', 'Post notices'],
        ])->assertRedirect()
            ->assertSessionHas('toast', 'Community Moderator role created');

        $this->assertDatabaseHas('roles', [
            'tenant_id' => 1,
            'name' => 'Community Moderator',
            'color' => '#2255AA',
        ]);
    }

    public function test_superadmin_can_manage_records_only_in_the_selected_colony(): void
    {
        $primaryAnnouncement = CommunityPost::create([
            'user_id' => null,
            'content' => 'Primary colony announcement.',
        ]);
        $tenant = Tenant::create([
            'name' => 'Second Colony',
            'slug' => 'second-colony',
            'domain' => 'second-colony.example.test',
            'is_active' => true,
        ]);
        TenantContext::set($tenant->id);
        $resident = $this->resident('Second Colony Resident', '9811111105');
        $complaint = Complaint::create([
            'user_id' => $resident->id,
            'category' => 'other',
            'title' => 'Second colony issue',
            'status' => 'pending',
        ]);
        TenantContext::set(1);

        $superAdmin = SuperAdmin::create([
            'name' => 'Platform Admin',
            'email' => 'platform@example.test',
            'password' => 'strong-password',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin, 'superadmin')
            ->get(route('superadmin.colonies.operations', $tenant))
            ->assertOk()
            ->assertSee('Second Colony operations')
            ->assertSee('Second Colony Resident')
            ->assertSee('Manage announcements')
            ->assertSee('aria-label="Home"', false)
            ->assertSee('Add announcement');
        $this->get(route('superadmin.records', [
            'module' => 'healthcare-contacts',
            'tenant_id' => $tenant->id,
        ]))->assertOk()->assertSee('Add');
        $this->get(route('superadmin.records.create', [
            'module' => 'healthcare-contacts',
            'tenant_id' => $tenant->id,
        ]))->assertOk()->assertSee('Add Healthcare Contacts');
        $this->post(route('superadmin.records.store', 'healthcare-contacts'), [
            'tenant_id' => $tenant->id,
            'name' => 'Second Colony Clinic',
            'category' => 'Clinic',
            'phone' => '9812345678',
            'address' => 'Sector 4',
        ])->assertRedirect(route('superadmin.records', [
            'module' => 'healthcare-contacts',
            'tenant_id' => $tenant->id,
        ]));
        $this->get(route('superadmin.colonies.operations', [
            'tenant' => $tenant->id,
            'status' => 'pending',
            'category' => 'other',
            'q' => 'Second colony issue',
        ]))->assertOk()->assertSee('Second colony issue');
        $this->get(route('superadmin.dashboard', [
            'tenant_q' => 'Second Colony',
            'tenant_status' => 'active',
        ]))->assertOk()->assertSee('<td>Second Colony</td>', false);

        $this->post(route('superadmin.colonies.maintenance.store', $tenant), [
            'user_id' => 'all',
            'period' => 'October 2026',
            'amount' => 2500,
            'due_date' => '2026-10-31',
        ])->assertRedirect();
        $this->post(route('superadmin.colonies.notices.store', $tenant), [
            'title' => 'Second Colony notice',
            'body' => 'Water outage tomorrow.',
            'tag' => 'Urgent',
        ])->assertRedirect();
        $this->post(route('superadmin.colonies.announcements.store', $tenant), [
            'content' => 'Vote for the clubhouse time.',
            'poll_question' => 'What time?',
            'poll_options' => ['Morning', 'Evening'],
        ])->assertRedirect();
        $this->patch(route('superadmin.colonies.issues.status', [$tenant, $complaint]), [
            'status' => 'resolved',
        ])->assertRedirect();
        $this->post(route('superadmin.colonies.issues.messages.store', [$tenant, $complaint]), [
            'body' => 'The repair is complete.',
        ])->assertRedirect();

        $this->assertDatabaseHas('maintenance_bills', [
            'tenant_id' => $tenant->id,
            'user_id' => $resident->id,
            'period' => 'October 2026',
        ]);
        $this->assertDatabaseHas('notices', [
            'tenant_id' => $tenant->id,
            'title' => 'Second Colony notice',
        ]);
        $this->assertDatabaseHas('community_posts', [
            'tenant_id' => $tenant->id,
            'user_id' => null,
            'content' => 'Vote for the clubhouse time.',
        ]);
        $announcement = CommunityPost::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('content', 'Vote for the clubhouse time.')
            ->firstOrFail();
        $this->patch(route('superadmin.colonies.announcements.update', [$tenant, $announcement->id]), [
            'content' => 'Updated clubhouse announcement.',
            'poll_question' => 'Which day?',
            'poll_options' => ['Friday', 'Saturday'],
        ])->assertRedirect()
            ->assertSessionHas('status', 'Announcement updated for Second Colony.');
        $this->assertDatabaseHas('community_posts', [
            'tenant_id' => $tenant->id,
            'id' => $announcement->id,
            'content' => 'Updated clubhouse announcement.',
            'poll_question' => 'Which day?',
        ]);
        $this->assertDatabaseHas('healthcare_contacts', [
            'tenant_id' => $tenant->id,
            'name' => 'Second Colony Clinic',
        ]);
        $this->patch(route('superadmin.colonies.announcements.update', [$tenant, $primaryAnnouncement->id]), [
            'content' => 'Cross-colony edit attempt.',
            'poll_options' => [],
        ])->assertNotFound();
        $this->assertDatabaseHas('complaints', [
            'tenant_id' => $tenant->id,
            'id' => $complaint->id,
            'status' => 'resolved',
        ]);
        $this->assertDatabaseHas('complaint_messages', [
            'tenant_id' => $tenant->id,
            'complaint_id' => $complaint->id,
            'author_name' => 'Super Admin',
        ]);
        $this->assertDatabaseMissing('maintenance_bills', [
            'tenant_id' => 1,
            'user_id' => $resident->id,
            'period' => 'October 2026',
        ]);

        $this->get(route('superadmin.records', [
            'module' => 'complaints',
            'tenant_id' => $tenant->id,
            'status' => 'resolved',
            'category' => 'other',
        ]))->assertOk()->assertSee('Second colony issue');
        $this->get(route('superadmin.records', [
            'module' => 'complaints',
            'tenant_id' => $tenant->id,
            'status' => 'pending',
        ]))->assertOk()->assertDontSee('Second colony issue');
        $this->get(route('superadmin.records', [
            'module' => 'maintenance-bills',
            'tenant_id' => $tenant->id,
            'period' => 'October',
            'status' => 'pending',
            'resident' => 'Second Colony Resident',
        ]))->assertOk()->assertSee('October 2026');
    }

    public function test_dashboard_digital_member_id_generates_qr_code_with_resident_details(): void
    {
        $resident = User::create([
            'name' => 'Kavita Verma',
            'mobile' => '9822334455',
            'password' => 'password',
            'role' => 'resident',
            'status' => 'approved',
            'house_no' => 'B-204',
            'block' => 'B',
            'dob' => '1990-05-12',
            'member_since' => '2023-01-15',
            'members_count' => 3,
        ]);

        $payload = $resident->getMemberIdQrPayload();
        $this->assertStringContainsString('Colony Name: Shingapore Radhakunj', $payload);
        $this->assertStringContainsString('Resident Name: Kavita Verma', $payload);
        $this->assertStringContainsString('Role: Resident', $payload);
        $this->assertStringContainsString('Birth Date: 12-05-1990', $payload);
        $this->assertStringContainsString('House No: B-204 (Block B)', $payload);
        $this->assertStringContainsString('Member Since: 15-01-2023', $payload);
        $this->assertStringContainsString('Family Member Count: 3', $payload);
        $this->assertStringContainsString('Mobile No: 9822334455', $payload);

        $qrCode = $resident->getMemberIdQrCode();
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrCode);

        $this->actingAs($resident)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Digital Member ID')
            ->assertSee('data:image/svg+xml;base64,')
            ->assertSee('openQrModal()', false)
            ->assertSee('Kavita Verma')
            ->assertSee('9822334455')
            ->assertSee('12-05-1990');
    }

    private function resident(string $name, string $mobile): User
    {
        return User::create([
            'name' => $name,
            'mobile' => $mobile,
            'password' => 'password',
            'role' => 'resident',
            'status' => 'approved',
        ]);
    }
}
