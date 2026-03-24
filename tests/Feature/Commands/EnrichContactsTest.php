<?php

use App\Ai\Agents\EmailGuesser;
use App\Ai\Agents\JobCategoryClassifier;
use App\Models\Contact;
use App\Models\Office;
use App\Models\Territory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('fails when no option is specified', function () {
    $this->artisan('app:enrich-contacts')
        ->assertFailed();
});

it('classifies job title categories', function () {
    JobCategoryClassifier::fake(function () {
        return [
            'classifications' => [
                ['id' => 1, 'category' => 'Principal'],
                ['id' => 2, 'category' => 'Sales'],
                ['id' => 3, 'category' => null],
            ],
        ];
    });

    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->create(['id' => 1, 'office_id' => $office->id, 'job_title' => 'President', 'job_title_category' => null]);
    Contact::factory()->create(['id' => 2, 'office_id' => $office->id, 'job_title' => 'Spec Sales Rep', 'job_title_category' => null]);
    Contact::factory()->create(['id' => 3, 'office_id' => $office->id, 'job_title' => 'Controls', 'job_title_category' => 'Sales']);

    $this->artisan('app:enrich-contacts --classify-categories')
        ->assertSuccessful();

    expect(Contact::find(1)->job_title_category)->toBe('Principal');
    expect(Contact::find(2)->job_title_category)->toBe('Sales');
    expect(Contact::find(3)->job_title_category)->toBeNull();
});

it('classifies categories in dry run without saving', function () {
    JobCategoryClassifier::fake(function () {
        return [
            'classifications' => [
                ['id' => 1, 'category' => 'Principal'],
            ],
        ];
    });

    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->create(['id' => 1, 'office_id' => $office->id, 'job_title' => 'President', 'job_title_category' => null]);

    $this->artisan('app:enrich-contacts --classify-categories --dry-run')
        ->assertSuccessful();

    expect(Contact::find(1)->job_title_category)->toBeNull();
});

it('validates territory websites', function () {
    Http::fake(['*' => Http::response('OK', 200)]);

    $territory = Territory::factory()->create(['website' => 'https://example.com']);

    $this->artisan('app:enrich-contacts --validate-websites')
        ->assertSuccessful();

    $territory->refresh();
    expect($territory->website_status)->toBe('reachable');
    expect($territory->website_checked_at)->not->toBeNull();
});

it('validates websites in dry run without saving', function () {
    Http::fake(['*' => Http::response('OK', 200)]);

    $territory = Territory::factory()->create(['website' => 'https://example.com']);

    $this->artisan('app:enrich-contacts --validate-websites --dry-run')
        ->assertSuccessful();

    $territory->refresh();
    expect($territory->website_status)->toBeNull();
});

it('guesses missing emails', function () {
    EmailGuesser::fake(function () {
        return [
            'pattern' => 'first.last@acme.com',
            'confidence' => 'high',
            'guesses' => [
                ['contact_id' => 2, 'guessed_email' => 'jane.smith@acme.com'],
            ],
        ];
    });

    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->create(['id' => 1, 'office_id' => $office->id, 'first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john.doe@acme.com']);
    Contact::factory()->create(['id' => 2, 'office_id' => $office->id, 'first_name' => 'Jane', 'last_name' => 'Smith', 'email' => null]);

    $this->artisan('app:enrich-contacts --guess-emails')
        ->assertSuccessful();

    $contact = Contact::find(2);
    expect($contact->email)->toBe('jane.smith@acme.com');
    expect($contact->email_source)->toBe('ai_guessed');
});

it('skips email guessing for territories with no reference emails', function () {
    EmailGuesser::fake();

    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->create(['office_id' => $office->id, 'email' => null]);

    $this->artisan('app:enrich-contacts --guess-emails')
        ->assertSuccessful();

    EmailGuesser::assertNeverPrompted();
});

it('marks contacts at unreachable territories as unusable', function () {
    $unreachableTerritory = Territory::factory()->create(['website_status' => 'unreachable']);
    $reachableTerritory = Territory::factory()->create(['website_status' => 'reachable']);
    $unreachableOffice = Office::factory()->create(['territory_id' => $unreachableTerritory->id]);
    $reachableOffice = Office::factory()->create(['territory_id' => $reachableTerritory->id]);

    $unusableContact = Contact::factory()->create(['office_id' => $unreachableOffice->id, 'is_enrichment_unusable' => false]);
    $usableContact = Contact::factory()->create(['office_id' => $reachableOffice->id, 'is_enrichment_unusable' => false]);

    $this->artisan('app:enrich-contacts --mark-unusable')
        ->assertSuccessful();

    expect($unusableContact->fresh()->is_enrichment_unusable)->toBeTrue();
    expect($usableContact->fresh()->is_enrichment_unusable)->toBeFalse();
});

it('nullifies placeholder email addresses', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    $placeholder = Contact::factory()->create(['office_id' => $office->id, 'email' => 'info@example.com']);
    $valid = Contact::factory()->create(['office_id' => $office->id, 'email' => 'john@acme.com']);

    $this->artisan('app:enrich-contacts --clean-emails')
        ->assertSuccessful();

    expect($placeholder->fresh()->email)->toBeNull();
    expect($valid->fresh()->email)->toBe('john@acme.com');
});

it('nullifies non-email strings', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    $contact = Contact::factory()->create(['office_id' => $office->id, 'email' => 'not-an-email']);

    $this->artisan('app:enrich-contacts --clean-emails')
        ->assertSuccessful();

    expect($contact->fresh()->email)->toBeNull();
});

it('does not nullify legitimate emails with domains containing invalid domain substrings', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    $contact = Contact::factory()->create(['office_id' => $office->id, 'email' => 'rich@lightsourceindiana.com']);

    $this->artisan('app:enrich-contacts --clean-emails')
        ->assertSuccessful();

    expect($contact->fresh()->email)->toBe('rich@lightsourceindiana.com');
});

it('cleans emails in dry run without saving', function () {
    $territory = Territory::factory()->create();
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    $contact = Contact::factory()->create(['office_id' => $office->id, 'email' => 'info@example.com']);

    $this->artisan('app:enrich-contacts --clean-emails --dry-run')
        ->assertSuccessful();

    expect($contact->fresh()->email)->toBe('info@example.com');
});

it('runs all tasks with --all flag', function () {
    JobCategoryClassifier::fake(function () {
        return [
            'classifications' => [
                ['id' => 1, 'category' => 'Sales'],
            ],
        ];
    });
    EmailGuesser::fake(function () {
        return [
            'pattern' => 'first@domain',
            'confidence' => 'medium',
            'guesses' => [],
        ];
    });
    Http::fake(['*' => Http::response('OK', 200)]);

    $territory = Territory::factory()->create(['website' => 'https://example.com']);
    $office = Office::factory()->create(['territory_id' => $territory->id]);
    Contact::factory()->create(['id' => 1, 'office_id' => $office->id, 'job_title' => 'Sales Rep']);

    $this->artisan('app:enrich-contacts --all')
        ->assertSuccessful();
});
