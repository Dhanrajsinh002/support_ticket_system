<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HelpdeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_ticket_with_attachments(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $category = Category::create(['name' => 'Billing']);
        $file = UploadedFile::fake()->create('doc.pdf', 500, 'application/pdf');

        $response = $this->actingAs($customer)->post(route('tickets.store'), [
            'category_id' => $category->id,
            'subject'     => 'Invoice discrepancy',
            'description' => 'Please check the attached invoice PDF.',
            'priority'    => TicketPriority::High->value,
            'attachments' => [$file],
        ]);

        $ticket = Ticket::first();
        $this->assertNotNull($ticket);

        $response->assertRedirect(route('tickets.show', $ticket));

        $this->assertDatabaseHas('tickets', [
            'id'          => $ticket->id,
            'customer_id' => $customer->id,
            'subject'     => 'Invoice discrepancy',
        ]);

        $attachment = $ticket->attachments()->first();
        $this->assertNotNull($attachment);
        $this->assertEquals('doc.pdf', $attachment->original_name);

        Storage::disk('local')->assertExists($attachment->file_path);
    }

    public function test_customer_cannot_view_another_customers_ticket_or_attachment(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => UserRole::Customer]);
        $intruder = User::factory()->create(['role' => UserRole::Customer]);
        $category = Category::create(['name' => 'Technical Support']);

        $ticket = Ticket::create([
            'customer_id' => $owner->id,
            'category_id' => $category->id,
            'subject'     => 'Private account issue',
            'description' => 'Sensitive details',
            'status'      => TicketStatus::Open,
        ]);

        $path = UploadedFile::fake()->create('secret.pdf', 200)->store('attachments', 'local');
        $attachment = $ticket->attachments()->create([
            'original_name' => 'secret.pdf',
            'file_path'     => $path,
            'mime_type'     => 'application/pdf',
            'file_size'     => 204800,
        ]);

        // Attempt to view another customer's ticket
        $this->actingAs($intruder)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();

        // Attempt to download another customer's attachment (IDOR check)
        $this->actingAs($intruder)
            ->get(route('attachments.download', $attachment))
            ->assertForbidden();
    }

    public function test_internal_notes_are_hidden_from_customers_and_not_emailed(): void
    {
        Notification::fake();

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $agent = User::factory()->create(['role' => UserRole::Agent]);
        $category = Category::create(['name' => 'General']);

        $ticket = Ticket::create([
            'customer_id'       => $customer->id,
            'assigned_agent_id' => $agent->id,
            'category_id'       => $category->id,
            'subject'           => 'Bug report',
            'description'       => 'Steps to reproduce...',
            'status'            => TicketStatus::InProgress,
        ]);

        // Agent posts an internal note
        $this->actingAs($agent)
            ->post(route('tickets.reply', $ticket), [
                'body'        => 'Internal note: Customer needs tier-2 escalation.',
                'is_internal' => true,
            ])
            ->assertRedirect();

        // Assert customer received no notification
        Notification::assertNothingSentTo($customer);

        // Assert customer API response filters out the internal note
        Sanctum::actingAs($customer);

        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.replies')
            ->assertJsonMissing(['body' => 'Internal note: Customer needs tier-2 escalation.']);
    }

    public function test_closed_ticket_rejects_new_replies(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $category = Category::create(['name' => 'Account']);

        $ticket = Ticket::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'subject'     => 'Resolved request',
            'description' => 'All done.',
            'status'      => TicketStatus::Closed,
        ]);

        $this->actingAs($customer)
            ->post(route('tickets.reply', $ticket), [
                'body' => 'Trying to reply after closure.',
            ])
            ->assertForbidden();
    }

    public function test_api_authentication_and_ticket_listing(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $category = Category::create(['name' => 'Sales']);

        Ticket::create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'subject'     => 'Enterprise pricing inquiry',
            'description' => 'Looking for 50 seats.',
            'status'      => TicketStatus::Open,
            'priority'    => TicketPriority::Medium,
        ]);

        Sanctum::actingAs($customer);

        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'number',
                        'subject',
                        'description',
                        'status',
                        'priority',
                        'category',
                        'customer',
                        'assigned_agent',
                        'created_at',
                    ],
                ],
                'links',
                'meta',
            ])
            ->assertJsonFragment([
                'subject' => 'Enterprise pricing inquiry',
            ]);
    }
}
