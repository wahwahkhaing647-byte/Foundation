<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\FoundationRbacSeeder;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMessageSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            MasterDataCategorySeeder::class,
            MasterDataItemSeeder::class,
        ]);
    }

    public function test_guest_can_submit_contact_message(): void
    {
        $this->post(route('public.contact.store'), [
            'visitor_name' => 'Guest Visitor',
            'visitor_email' => 'Guest@example.test',
            'message' => 'I would like general information.',
        ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHas('success');

        $message = ContactMessage::query()->firstOrFail();
        $this->assertNull($message->user_id);
        $this->assertSame('Guest Visitor', $message->visitor_name);
        $this->assertSame('guest@example.test', $message->visitor_email);
        $this->assertSame('new', $message->status->key);
    }

    public function test_contact_submission_notifies_authorized_staff_without_message_content(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $staffRole = Role::query()->where('name', 'super-admin')->firstOrFail();
        $staff = User::factory()->create();
        $staff->assignRole($staffRole);
        $body = 'Sensitive contact message body.';

        $this->post(route('public.contact.store'), [
            'visitor_name' => 'Guest Visitor',
            'visitor_email' => 'guest@example.test',
            'message' => $body,
        ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHas('success');

        $message = ContactMessage::query()->firstOrFail();
        $notification = $staff->notifications()->firstOrFail();
        $this->assertSame('contact_message.submitted', $notification->data['event']);
        $this->assertSame(
            route('role.contact-messages.show', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $message->getKey(),
            ]),
            $notification->data['action_url']
        );
        $this->assertStringNotContainsString($body, json_encode($notification->data));
    }

    public function test_contact_form_does_not_render_a_subject_field(): void
    {
        $this->get(route('public.contact'))
            ->assertOk()
            ->assertDontSee('name="subject_id"', false)
            ->assertDontSee('contact-subject');
    }

    public function test_guest_contact_form_shows_empty_editable_identity_fields(): void
    {
        $this->get(route('public.contact'))
            ->assertOk()
            ->assertSee('id="contact-name" name="visitor_name"', false)
            ->assertSee('id="contact-email" name="visitor_email"', false)
            ->assertSee('value=""', false)
            ->assertDontSee('readonly', false)
            ->assertDontSee('disabled', false);
    }

    public function test_guest_and_authenticated_contact_pages_keep_the_same_top_aligned_layout(): void
    {
        $layoutClass = 'grid items-start gap-8 lg:grid-cols-2 lg:gap-10';

        $this->get(route('public.contact'))
            ->assertOk()
            ->assertSee($layoutClass, false);

        $user = User::factory()->create();
        $response = $this->actingAs($user)
            ->withSession(['success' => 'Welcome back.'])
            ->get(route('public.contact'))
            ->assertOk()
            ->assertSee($layoutClass, false)
            ->assertSee('Submitting as', false)
            ->assertSee($user->name)
            ->assertSee('id="contact-name" name="visitor_name"', false)
            ->assertSee('id="contact-email" name="visitor_email"', false)
            ->assertSee('value="'.$user->name.'"', false)
            ->assertSee('value="'.$user->email.'"', false)
            ->assertSee('readonly', false)
            ->assertDontSee('disabled', false);

        $html = $response->getContent();
        $formCardPosition = strpos($html, 'aria-labelledby="send-message-title"');
        $successNoticePosition = strpos($html, 'Welcome back.');

        $this->assertNotFalse($formCardPosition);
        $this->assertGreaterThan($formCardPosition, $successNoticePosition);
    }

    public function test_authenticated_user_submission_uses_account_identity(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Authenticated',
            'last_name' => 'Member',
            'email' => 'authenticated@example.test',
        ]);
        $this->actingAs($user)
            ->post(route('public.contact.store'), [
                'visitor_name' => 'Forged Name',
                'visitor_email' => 'forged@example.test',
                'message' => 'I need donation support.',
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHas('success');

        $message = ContactMessage::query()->firstOrFail();
        $this->assertSame($user->id, $message->user_id);
        $this->assertSame($user->name, $message->visitor_name);
        $this->assertSame($user->email, $message->visitor_email);
        $this->assertNotSame('Forged Name', $message->visitor_name);
        $this->assertNotSame('forged@example.test', $message->visitor_email);
    }

    public function test_authenticated_submission_with_invalid_forged_identity_fields_still_succeeds(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Valid',
            'last_name' => 'Account',
            'email' => 'valid-account@example.test',
        ]);
        $this->actingAs($user)
            ->post(route('public.contact.store'), [
                'visitor_name' => str_repeat('A', 151),
                'visitor_email' => 'not-an-email',
                'message' => 'Valid submission from an authenticated account.',
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHas('success');

        $message = ContactMessage::query()->firstOrFail();
        $this->assertSame($user->id, $message->user_id);
        $this->assertSame($user->name, $message->visitor_name);
        $this->assertSame($user->email, $message->visitor_email);
    }

    public function test_guest_submission_requires_name(): void
    {
        $this->from(route('public.contact'))
            ->post(route('public.contact.store'), [
                'visitor_name' => '',
                'visitor_email' => 'guest@example.test',
                'message' => 'A valid message.',
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHasErrors('visitor_name');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_guest_submission_requires_email(): void
    {
        $this->from(route('public.contact'))
            ->post(route('public.contact.store'), [
                'visitor_name' => 'Guest Visitor',
                'visitor_email' => '',
                'message' => 'A valid message.',
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHasErrors('visitor_email');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_guest_submission_rejects_invalid_email(): void
    {
        $this->from(route('public.contact'))
            ->post(route('public.contact.store'), [
                'visitor_name' => 'Guest Visitor',
                'visitor_email' => 'not-an-email',
                'message' => 'A valid message.',
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHasErrors('visitor_email');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_submission_requires_message(): void
    {
        $this->from(route('public.contact'))
            ->post(route('public.contact.store'), [
                'visitor_name' => 'Guest Visitor',
                'visitor_email' => 'guest@example.test',
                'message' => '',
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHasErrors('message');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_submission_rejects_message_over_maximum_length(): void
    {
        $this->from(route('public.contact'))
            ->post(route('public.contact.store'), [
                'visitor_name' => 'Guest Visitor',
                'visitor_email' => 'guest@example.test',
                'message' => str_repeat('A', 5001),
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHasErrors('message');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_client_cannot_choose_status(): void
    {
        $closed = $this->activeStatus('closed');

        $this->from(route('public.contact'))
            ->post(route('public.contact.store'), [
                'visitor_name' => 'Guest Visitor',
                'visitor_email' => 'guest@example.test',
                'status_id' => $closed->id,
                'message' => 'A valid message.',
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHasErrors('status_id');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_client_cannot_supply_review_tracking_fields(): void
    {
        $reviewer = User::factory()->create();

        $this->from(route('public.contact'))
            ->post(route('public.contact.store'), [
                'visitor_name' => 'Guest Visitor',
                'visitor_email' => 'guest@example.test',
                'message' => 'A valid message.',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now()->toDateTimeString(),
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHasErrors(['reviewed_by', 'reviewed_at']);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_missing_active_new_status_is_handled_without_persisting(): void
    {
        $newStatus = $this->activeStatus('new');
        $newStatus->update(['is_active' => false]);

        $this->from(route('public.contact'))
            ->post(route('public.contact.store'), [
                'visitor_name' => 'Guest Visitor',
                'visitor_email' => 'guest@example.test',
                'message' => 'A valid message.',
            ])
            ->assertRedirect(route('public.contact'))
            ->assertSessionHasErrors('contact');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    private function activeStatus(string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()
            ->where('key', 'contact-message-status')
            ->firstOrFail();

        return MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->where('key', $key)
            ->where('is_active', true)
            ->firstOrFail();
    }
}
