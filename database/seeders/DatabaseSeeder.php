<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Users
        $admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'admin@123',
            'role' => 'admin',
        ]);

        $alice = User::factory()->create([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'alice@123',
            'role' => 'agent',
        ]);

        $bob = User::factory()->create([
            'name' => 'Bob',
            'email' => 'bob@example.com',
            'password' => 'bob@123',
            'role' => 'agent',
        ]);

        $john = User::factory()->create([
            'name' => 'John',
            'email' => 'john@example.com',
            'password' => 'john@123',
            'role' => 'customer',
        ]);

        $nelson = User::factory()->create([
            'name' => 'Nelson',
            'email' => 'nelson@example.com',
            'password' => 'nelson@123',
            'role' => 'customer',
        ]);

        $mike = User::factory()->create([
            'name' => 'Mike',
            'email' => 'mike@example.com',
            'password' => 'mike@123',
            'role' => 'customer',
        ]);

        // 2. Categories
        $product = Category::create(['name' => 'Product']);
        $service = Category::create(['name' => 'Service']);
        $support = Category::create(['name' => 'Support']);

        // 3. Tickets
        $ticket1 = Ticket::create([
            'number' => '123456789',
            'subject' => 'Defective Product',
            'description' => 'The device arrived with a cracked screen and does not power on.',
            'category_id' => $product->id,
            'priority' => 'high',
            'status' => 'open',
            'customer_id' => $john->id,
            'assigned_agent_id' => $bob->id,
        ]);

        $ticket2 = Ticket::create([
            'number' => '7265492461',
            'subject' => 'Need support with billing',
            'description' => 'I was charged twice for my monthly subscription.',
            'category_id' => $support->id,
            'priority' => 'medium',
            'status' => 'in_progress',
            'customer_id' => $mike->id,
            'assigned_agent_id' => $alice->id,
        ]);

        $ticket3 = Ticket::create([
            'number' => '9876543210',
            'subject' => 'Installation Service Delay',
            'description' => 'Technician did not arrive during the scheduled window.',
            'category_id' => $service->id,
            'priority' => 'low',
            'status' => 'closed',
            'customer_id' => $nelson->id,
            'assigned_agent_id' => $alice->id,
        ]);

        // 4. Ticket Replies (includes both public replies and internal notes)
        TicketReply::create([
            'ticket_id' => $ticket1->id,
            'user_id' => $bob->id,
            'body' => 'Hi John, sorry about the damaged unit. Could you share a photo of the packaging?',
            'is_internal' => 0,
        ]);

        TicketReply::create([
            'ticket_id' => $ticket1->id,
            'user_id' => $bob->id,
            'body' => 'Internal note: Checked warehouse batch #402, several units had transit damage.',
            'is_internal' => 1,
        ]);

        TicketReply::create([
            'ticket_id' => $ticket2->id,
            'user_id' => $alice->id,
            'body' => 'Hello Mike, I am reviewing your duplicate invoice with our billing team.',
            'is_internal' => 0,
        ]);

        // 5. Ticket Attachments
        TicketAttachment::create([
            'attachable_id' => $ticket1->id,
            'attachable_type' => Ticket::class,
            'type' => 'image',
            'uploaded_by' => $john->id,
            'original_name' => 'cracked_screen.jpg',
            'file_path' => 'attachments/tickets/1/cracked_screen.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => '245760',
        ]);

        TicketAttachment::create([
            'attachable_id' => $ticket2->id,
            'attachable_type' => Ticket::class,
            'type' => 'document',
            'uploaded_by' => $mike->id,
            'original_name' => 'duplicate_receipt.pdf',
            'file_path' => 'attachments/tickets/2/duplicate_receipt.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => '104857',
        ]);

        // 6. Ticket Activities
        TicketActivity::create([
            'ticket_id' => $ticket1->id,
            'user_id' => $john->id,
            'action' => 'created',
            'description' => 'Ticket #123456789 created by customer John.',
        ]);

        TicketActivity::create([
            'ticket_id' => $ticket1->id,
            'user_id' => $admin->id,
            'action' => 'assigned',
            'description' => 'Ticket assigned to agent Bob.',
        ]);

        TicketActivity::create([
            'ticket_id' => $ticket2->id,
            'user_id' => $alice->id,
            'action' => 'status_changed',
            'description' => 'Status updated from open to in_progress.',
        ]);
    }
}
