<?php

namespace Tests\Feature;

use App\Filament\App\Resources\NotificationChannels\Pages\ListNotificationChannels;
use App\Models\NotificationChannel;
use App\Models\Tenant;
use App\Models\User;
use App\Team\InvitationMail;
use App\Team\TeamRuleException;
use App\Team\TeamService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    private function owner(Tenant $tenant): User
    {
        $user = User::factory()->create();
        $tenant->users()->attach($user, ['role' => 'owner']);

        return $user;
    }

    private function invite(Tenant $tenant, User $by, string $email): bool
    {
        try {
            app(TeamService::class)->invite($tenant, $email, 'viewer', $by);

            return true;
        } catch (TeamRuleException) {
            return false;
        }
    }

    public function test_invitations_are_limited_per_tenant_and_per_address(): void
    {
        Mail::fake();
        [$a, $b] = Tenant::factory()->count(2)->create();
        [$ownerA, $ownerB] = [$this->owner($a), $this->owner($b)];

        foreach (range(1, TeamService::INVITES_PER_ADDRESS_PER_DAY) as $i) {
            $this->assertTrue($this->invite($a, $ownerA, 'same@example.com'));
        }
        $this->assertFalse($this->invite($a, $ownerA, 'same@example.com'));
        // The address limit holds across organizations.
        $this->assertFalse($this->invite($b, $ownerB, 'SAME@example.com'));

        foreach (range(TeamService::INVITES_PER_ADDRESS_PER_DAY + 1, TeamService::INVITES_PER_HOUR) as $i) {
            $this->assertTrue($this->invite($a, $ownerA, "p{$i}@example.com"));
        }
        $this->assertFalse($this->invite($a, $ownerA, 'one-more@example.com'));
        // Another organization is unaffected.
        $this->assertTrue($this->invite($b, $ownerB, 'one-more@example.com'));
        Mail::assertSent(InvitationMail::class, TeamService::INVITES_PER_HOUR + 1);
    }

    public function test_send_test_is_limited(): void
    {
        Mail::fake();
        $tenant = Tenant::factory()->create();
        $channel = NotificationChannel::create(['tenant_id' => $tenant->id, 'name' => 'Ops', 'type' => 'email', 'config' => ['addresses' => ['ops@example.com']]]);
        $this->actingAs($this->owner($tenant));
        Filament::setCurrentPanel(Filament::getPanel('app'));
        Filament::setTenant($tenant);

        $page = Livewire::test(ListNotificationChannels::class);
        foreach (range(1, 4) as $i) {
            $page->callAction(TestAction::make('test')->table($channel));
        }
        $page->assertNotified('Too many tests');
        Mail::assertSentCount(3);
    }
}
