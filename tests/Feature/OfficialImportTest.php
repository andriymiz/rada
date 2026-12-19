<?php

use App\Enums\Gender;
use App\Filament\Imports\OfficialImporter;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\OrganizationPosition;
use App\Models\OrganizationUnit;
use App\Models\Person;
use App\Models\User;
use Filament\Facades\Filament;

function createOfficialPosition(Organization $organization, string $name, ?OrganizationUnit $unit = null): OrganizationPosition
{
    return OrganizationPosition::factory()->for($organization)->create([
        'name' => $name,
        'unit_id' => $unit?->getKey(),
    ]);
}

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    $this->actingAs(User::factory()->admin()->create());
});

it('imports an official from the posts csv row', function (): void {
    $organization = Organization::factory()->create([
        'edrpou' => '04058410',
        'full_name' => 'ЗБОРІВСЬКА МІСЬКА РАДА ТЕРНОПІЛЬСЬКОГО РАЙОНУ ТЕРНОПІЛЬСЬКОЇ ОБЛАСТІ',
    ]);
    $unit = OrganizationUnit::factory()->for($organization)->create([
        'full_name' => 'Відділ освіти',
        'head_id' => null,
    ]);
    $otherUnit = OrganizationUnit::factory()->for($organization)->create([
        'full_name' => 'Фінансовий відділ',
        'head_id' => null,
    ]);
    $position = createOfficialPosition($organization, 'Міський голова', $unit);
    createOfficialPosition($organization, 'Міський голова', $otherUnit);

    OfficialImporter::test(columnMap: [
        'uid' => 'uid',
        'name' => 'name',
        'gender' => 'gender',
        'position_id' => 'positionName',
        'orgId' => 'orgId',
        'orgName' => 'orgName',
        'image' => 'img',
        'homepage' => 'homepage',
        'social_accounts' => 'socialAccount',
        'phone' => 'telephone',
        'email' => 'email',
        'unitId' => 'unitId',
        'unitName' => 'unitName',
        'opening_hours' => 'openingHours',
        'availability_restriction' => 'availabilityRestriction',
    ])
        ->import([
            'uid' => '04058410-1',
            'name' => 'Максимів Руслан Сергійович',
            'gender' => '1',
            'positionName' => 'Міський голова',
            'orgId' => '04058410',
            'orgName' => 'ЗБОРІВСЬКА МІСЬКА РАДА ТЕРНОПІЛЬСЬКОГО РАЙОНУ ТЕРНОПІЛЬСЬКОЇ ОБЛАСТІ',
            'img' => 'https://example.com/photo.jpg',
            'homepage' => 'https://example.com/official',
            'socialAccount' => 'null',
            'telephone' => '+380354021743',
            'email' => 'rada@example.com',
            'unitId' => $unit->uid,
            'unitName' => $unit->full_name,
            'openingHours' => 'Пн 09:00-12:00',
            'availabilityRestriction' => 'null',
        ])
        ->assertImported();

    $person = Person::query()
        ->where('last_name', 'Максимів')
        ->where('first_name', 'Руслан')
        ->where('middle_name', 'Сергійович')
        ->firstOrFail();
    $official = Employee::query()->whereBelongsTo($person)->firstOrFail();

    expect($person->last_name)->toBe('Максимів')
        ->and($person->first_name)->toBe('Руслан')
        ->and($person->middle_name)->toBe('Сергійович')
        ->and($person->gender)->toBe(Gender::Male)
        ->and($official->organization->is($organization))->toBeTrue()
        ->and($official->organizationPosition->is($position))->toBeTrue()
        ->and($official->image)->toBe('https://example.com/photo.jpg')
        ->and($official->homepage)->toBe('https://example.com/official')
        ->and($official->has_public_post)->toBeTrue();

    expect($official->email)->toBe('rada@example.com')
        ->and($official->phone)->toBe('+380354021743')
        ->and($official->opening_hours)->toBe('Пн 09:00-12:00')
        ->and($official->availability_restriction)->toBeNull();
});

it('imports an official without a reception address', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '04058410']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test()
        ->import([
            'uid' => '04058410-1',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '04058410',
            'orgName' => 'Міська рада',
            'phone' => '+380501234567',
            'email' => 'official@example.com',
        ])
        ->assertImported();

    expect(Employee::query()->sole()->organizationPosition->name)->toBe('Міський голова');
});

it('treats string null values as absent without changing other strings', function (string $nullValue): void {
    $organization = Organization::factory()->create(['edrpou' => '04058410']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test()
        ->import([
            'uid' => '12345678-1',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '04058410',
            'orgName' => 'Міська рада',
            'image' => $nullValue,
            'homepage' => 'https://example.com/null',
            'social_accounts' => $nullValue,
            'phone' => '+380501234567',
            'email' => 'official@example.com',
        ])
        ->assertImported();

    $official = Employee::query()->sole();

    expect($official->image)->toBeNull()
        ->and($official->homepage)->toBe('https://example.com/null')
        ->and($official->social_accounts)->toBeEmpty()
        ->and($official->phone)->toBe('+380501234567')
        ->and($official->email)->toBe('official@example.com');
})->with([
    'lowercase' => ['null'],
    'mixed case with whitespace' => [" \tNuLl \n"],
]);

it('treats a null homepage as absent', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '04058410']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test()
        ->import([
            'uid' => '12345678-1',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '04058410',
            'orgName' => 'Міська рада',
            'homepage' => ' NULL ',
            'phone' => '+380501234567',
            'email' => 'official@example.com',
        ])
        ->assertImported();

    expect(Employee::query()->sole()->homepage)->toBeNull();
});

it('allows blank email and telephone when importing an official', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '04058410']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test()
        ->import([
            'uid' => '04058410-1',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '04058410',
            'orgName' => 'Міська рада',
            'email' => '',
            'phone' => '',
        ])
        ->assertImported();

    $official = Employee::query()->sole();

    expect($official->email)->toBeNull()
        ->and($official->phone)->toBeNull();
});

it('imports an official when email and telephone columns are not mapped', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '04058410']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test(columnMap: [
        'uid' => 'uid',
        'name' => 'name',
        'gender' => 'gender',
        'position_id' => 'position_id',
        'orgId' => 'orgId',
        'orgName' => 'orgName',
        'image' => 'image',
        'homepage' => 'homepage',
        'social_accounts' => 'social_accounts',
        'unitId' => 'unitId',
        'unitName' => 'unitName',
        'opening_hours' => 'opening_hours',
        'availability_restriction' => 'availability_restriction',
    ])
        ->import([
            'uid' => '04058410-1',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '04058410',
            'orgName' => 'Міська рада',
            'image' => 'null',
            'homepage' => 'null',
            'social_accounts' => 'null',
            'unitId' => 'null',
            'unitName' => 'null',
            'opening_hours' => 'null',
            'availability_restriction' => 'null',
        ])
        ->assertImported();

    $official = Employee::query()->sole();

    expect($official->email)->toBeNull()
        ->and($official->phone)->toBeNull();
});

it('rejects comma-separated contacts in singular fields', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test()
        ->import([
            'uid' => '12345678-1',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '12345678',
            'orgName' => 'Міська рада',
            'email' => ', office@example.com',
            'phone' => '+380501234567, ',
        ])
        ->assertHasErrors(['email', 'phone']);
    expect(Employee::query()->exists())->toBeFalse();
});

it('rejects multiple email addresses and telephone numbers in singular fields', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test()
        ->import([
            'uid' => '12345678-1',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '12345678',
            'orgName' => 'Міська рада',
            'email' => 'first@example.com,second@example.com',
            'phone' => '+380501234567,+380501234568',
        ])
        ->assertHasErrors(['email', 'phone']);

    expect(Employee::query()->exists())->toBeFalse();
});

it('imports multiple social accounts from an officials csv row', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test()
        ->import([
            'uid' => '12345678-1',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '12345678',
            'orgName' => 'Міська рада',
            'social_accounts' => 'https://facebook.com/koval, https://instagram.com/koval',
            'phone' => '+380501234567',
            'email' => 'official@example.com',
        ])
        ->assertImported();

    expect(Employee::query()->sole()->social_accounts)->toBe([
        'https://facebook.com/koval',
        'https://instagram.com/koval',
    ]);
});

it('rejects a null string in the singular email field', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    createOfficialPosition($organization, 'Міський голова');

    OfficialImporter::test()
        ->import([
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Міський голова',
            'orgId' => '12345678',
            'orgName' => 'Міська рада',
            'email' => 'first@example.com,null',
        ])
        ->assertHasErrors(['email' => 'email']);

    expect(Employee::query()->count())->toBe(0);
});

it('updates the matching official in the requested organization', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    $otherOrganization = Organization::factory()->create();
    createOfficialPosition($organization, 'Нова посада');
    createOfficialPosition($organization, 'Попередня посада');
    createOfficialPosition($otherOrganization, 'Інша посада');
    $name = ['last_name' => 'Коваль', 'first_name' => 'Олена', 'middle_name' => null];
    $otherPerson = Person::factory()->create($name);
    Person::factory()->create();
    $person = Person::factory()->create($name);
    $otherOfficial = Employee::factory()->for($otherPerson)->for($otherOrganization, 'organization')->create(['position' => 'Інша посада']);
    $official = Employee::factory()->for($person)->for($organization, 'organization')->create([
        'position' => 'Попередня посада',
        'email' => 'old@example.com',
        'phone' => '+380501112233',
        'social_accounts' => ['https://example.com/old'],
        'opening_hours' => 'Старий графік',
        'availability_restriction' => 'Старі обмеження',
    ]);

    OfficialImporter::test()
        ->import([
            'uid' => '12345678-'.$official->order,
            'name' => 'Коваль Олена Оновлена',
            'gender' => '2',
            'position_id' => 'Нова посада',
            'orgId' => '12345678',
            'orgName' => 'Міська рада',
            'email' => 'new@example.com',
            'phone' => '+380674445566',
            'social_accounts' => 'https://example.com/new',
            'opening_hours' => 'Новий графік',
            'availability_restriction' => 'Нові обмеження',
        ])
        ->assertImported();

    expect(Employee::query()->count())->toBe(2)
        ->and($official->refresh()->organizationPosition->name)->toBe('Нова посада')
        ->and($official->has_public_post)->toBeTrue()
        ->and($official->email)->toBe('new@example.com')
        ->and($official->phone)->toBe('+380674445566')
        ->and($official->social_accounts)->toBe(['https://example.com/new'])
        ->and($official->opening_hours)->toBe('Новий графік')
        ->and($official->availability_restriction)->toBe('Нові обмеження')
        ->and($official->person_id)->toBe($person->id)
        ->and($person->refresh()->middle_name)->toBe('Оновлена')
        ->and($otherOfficial->refresh()->position)->toBe('Інша посада');
});

it('does not match an existing official by name when the uid is different', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    createOfficialPosition($organization, 'Нова посада');
    $person = Person::factory()->create([
        'last_name' => 'Коваль',
        'first_name' => 'Олена',
        'middle_name' => null,
    ]);
    $official = Employee::factory()->for($person)->for($organization, 'organization')->create([
        'position' => 'Попередня посада',
    ]);

    OfficialImporter::test()
        ->import([
            'uid' => '12345678-2',
            'name' => 'Коваль Олена',
            'gender' => '2',
            'position_id' => 'Нова посада',
            'orgId' => '12345678',
            'orgName' => 'Міська рада',
            'phone' => '+380501234567',
            'email' => 'official@example.com',
        ])
        ->assertImported();

    $newOfficial = $organization->employees()->where('order', 2)->sole();

    expect($organization->employees()->count())->toBe(2)
        ->and($official->refresh()->position)->toBe('Попередня посада')
        ->and($official->person_id)->toBe($person->id)
        ->and($newOfficial->organizationPosition->name)->toBe('Нова посада')
        ->and($newOfficial->person_id)->not->toBe($person->id)
        ->and($newOfficial->person->full_name)->toBe('Коваль Олена');
});
