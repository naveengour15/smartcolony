<?php

namespace App\Support;

use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\Event;
use App\Models\EventOrganiser;
use App\Models\EventPayment;
use App\Models\EventRsvp;
use App\Models\Expense;
use App\Models\HealthcareContact;
use App\Models\JobPost;
use App\Models\MaintenanceBill;
use App\Models\Notice;
use App\Models\ParkingSlot;
use App\Models\Role;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Models\Visitor;

class AdminModules
{
    public static function all(): array
    {
        return [
            'users' => ['label' => 'Residents & admins', 'model' => User::class],
            'maintenance-bills' => ['label' => 'Maintenance bills', 'model' => MaintenanceBill::class],
            'expenses' => ['label' => 'Expenses', 'model' => Expense::class],
            'complaints' => ['label' => 'Complaints', 'model' => Complaint::class],
            'visitors' => ['label' => 'Visitors', 'model' => Visitor::class],
            'notices' => ['label' => 'Notices', 'model' => Notice::class],
            'events' => ['label' => 'Events', 'model' => Event::class],
            'event-organisers' => ['label' => 'Event organisers', 'model' => EventOrganiser::class],
            'event-rsvps' => ['label' => 'Event RSVPs', 'model' => EventRsvp::class],
            'event-payments' => ['label' => 'Event payments', 'model' => EventPayment::class],
            'parking-slots' => ['label' => 'Parking slots', 'model' => ParkingSlot::class],
            'service-providers' => ['label' => 'Service providers', 'model' => ServiceProvider::class],
            'community-posts' => ['label' => 'Community posts', 'model' => CommunityPost::class],
            'healthcare-contacts' => ['label' => 'Healthcare Contacts', 'model' => HealthcareContact::class],
            'job-posts' => ['label' => 'Jobs & services', 'model' => JobPost::class],
            'smart-city' => ['label' => 'Smart City', 'model' => null],
            'roles' => ['label' => 'Roles', 'model' => Role::class],
        ];
    }
}
