<?php

use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Store;

function validSiteSettings(array $override = []): array
{
    return array_merge([
        'contact_email' => 'hello@shop.test',
        'contact_phone' => '+966 55 123 4567',
        'contact_address' => 'Olaya Street, Riyadh',
        'contact_hours' => 'Every day, 10 AM - 10 PM',
        'history_title' => 'Our new story',
        'history_description' => "First paragraph.\n\nSecond paragraph.",
        'milestones' => [
            ['year' => '2019', 'title' => 'Opened', 'text' => 'We opened our doors.'],
            ['year' => 'Today', 'title' => 'Growing', 'text' => 'Still growing.'],
        ],
    ], $override);
}

beforeEach(function () {
    Storage::fake('public'); // uploads go to a temporary disk, never to your real storage folder
});

it('shows the default texts until the admin changes them', function () {
    $this->get('/')->assertInertia(fn(Assert $page) => $page
        ->component('home/Index')
        ->where('history.title', 'Made with care, from the very first piece')
        ->has('history.milestones', 4)
        ->where('site.contact.phone', '+966 50 000 0000'));
});

it('lets an admin save the settings and shows them on the store at once', function () {
    $this->actingAs(Store::admin())
        ->post(route('admin.settings.update'), validSiteSettings())
        ->assertSessionHasNoErrors();

    $this->get('/')->assertInertia(fn(Assert $page) => $page
        ->where('site.contact.email', 'hello@shop.test')
        ->where('history.title', 'Our new story')
        ->where('history.paragraphs', ['First paragraph.', 'Second paragraph.'])
        ->where('history.milestones.0.year', '2019')
        ->has('history.milestones', 2));
});

it('hides the timeline when every milestone is removed', function () {
    $this->actingAs(Store::admin())
        ->post(route('admin.settings.update'), validSiteSettings(['milestones' => []]))
        ->assertSessionHasNoErrors();

    $this->get('/')->assertInertia(fn(Assert $page) => $page->has('history.milestones', 0));
});

it('rejects invalid settings', function (array $override, string|array $errors) {
    $this->actingAs(Store::admin())
        ->post(route('admin.settings.update'), validSiteSettings($override))
        ->assertSessionHasErrors($errors);
})->with([
    'a bad email' => [['contact_email' => 'not-an-email'], 'contact_email'],
    'a phone with letters' => [['contact_phone' => 'call me'], 'contact_phone'],
    'no title' => [['history_title' => ''], 'history_title'],
    'a milestone without a title' => [
        ['milestones' => [['year' => '2020', 'title' => '', 'text' => 'x']]],
        'milestones.0.title',
    ],
    'too many milestones' => [
        ['milestones' => array_fill(0, 9, ['year' => '1', 'title' => 't', 'text' => 'x'])],
        'milestones',
    ],
]);

it('stores an uploaded photo, and replaces (deletes) the old one on the next upload', function () {
    $admin = Store::admin();

    $this->actingAs($admin)->post(route('admin.settings.update'), validSiteSettings([
        'history_image' => UploadedFile::fake()->image('one.jpg', 1200, 675),
    ]))->assertSessionHasNoErrors();

    $first = SiteSetting::get()->history_image_path;
    Storage::disk('public')->assertExists($first);

    $this->actingAs($admin)->post(route('admin.settings.update'), validSiteSettings([
        'history_image' => UploadedFile::fake()->image('two.jpg', 1200, 675),
    ]))->assertSessionHasNoErrors();

    $second = SiteSetting::get()->history_image_path;

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
});

it('removes the photo when asked to', function () {
    $admin = Store::admin();

    $this->actingAs($admin)->post(route('admin.settings.update'), validSiteSettings([
        'history_image' => UploadedFile::fake()->image('one.jpg'),
    ]));

    $path = SiteSetting::get()->history_image_path;

    $this->actingAs($admin)->post(route('admin.settings.update'), validSiteSettings(['remove_image' => true]));

    expect(SiteSetting::get()->history_image_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

it('rejects a photo that is too big or not an image', function () {
    $admin = Store::admin();

    $this->actingAs($admin)->post(route('admin.settings.update'), validSiteSettings([
        'history_image' => UploadedFile::fake()->image('big.jpg')->size(5000), // 5 MB, the limit is 4 MB
    ]))->assertSessionHasErrors('history_image');

    $this->actingAs($admin)->post(route('admin.settings.update'), validSiteSettings([
        'history_image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
    ]))->assertSessionHasErrors('history_image');
});

it('does not let a customer change the settings', function () {
    $this->actingAs(Store::customer())
        ->post(route('admin.settings.update'), validSiteSettings())
        ->assertNotFound();

    expect(SiteSetting::get()->contact_email)->not->toBe('hello@shop.test');
});
