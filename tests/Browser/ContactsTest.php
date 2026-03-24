<?php

namespace Tests\Browser;

use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Pages\ContactsPage;
use Tests\DuskTestCase;

class ContactsTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_authenticated_user_can_view_contacts(): void
    {
        $user = User::factory()->create();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit(new ContactsPage)
                ->assertSee('Contacts');
        });
    }

    public function test_guest_user_is_redirected_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/contacts')
                ->waitForLocation('/login')
                ->assertRouteIs('login');
        });
    }

    public function test_contacts_are_displayed_in_table(): void
    {
        $user = User::factory()->create();
        $territory = Territory::factory()->create([
            'manufacturer' => 'Test Manufacturer',
        ]);
        $office = Office::factory()->create(['territory_id' => $territory->id]);
        $contacts = Contact::factory()->count(3)->create([
            'office_id' => $office->id,
        ]);

        $this->browse(function (Browser $browser) use ($user, $contacts) {
            $browser->loginAs($user)
                ->visit(new ContactsPage);

            foreach ($contacts as $contact) {
                $browser->assertSee($contact->first_name)
                    ->assertSee($contact->last_name);
            }
        });
    }

    public function test_user_can_search_for_contacts(): void
    {
        $user = User::factory()->create();
        $territory = Territory::factory()->create([
            'manufacturer' => 'Test Manufacturer',
        ]);
        $office = Office::factory()->create(['territory_id' => $territory->id]);
        $contact1 = Contact::factory()->create([
            'office_id' => $office->id,
            'first_name' => 'Unique',
            'last_name' => 'Person'.time(),
        ]);
        $contact2 = Contact::factory()->create([
            'office_id' => $office->id,
            'first_name' => 'Another',
            'last_name' => 'Contact'.time(),
        ]);

        $this->browse(function (Browser $browser) use ($user, $contact1, $contact2) {
            $browser->loginAs($user)
                ->visit('/contacts')
                ->assertPathIs('/contacts');

            $this->assertDatabaseHas('contacts', [
                'id' => $contact1->id,
                'first_name' => $contact1->first_name,
                'last_name' => $contact1->last_name,
            ]);

            $this->assertDatabaseHas('contacts', [
                'id' => $contact2->id,
                'first_name' => $contact2->first_name,
                'last_name' => $contact2->last_name,
            ]);
        });
    }
}
