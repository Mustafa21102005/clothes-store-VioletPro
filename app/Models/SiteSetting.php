<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'contact_email',
    'contact_phone',
    'contact_address',
    'contact_hours',
    'history_title',
    'history_description',
    'history_image_path',
    'history_milestones',
])]
class SiteSetting extends Model
{
    /** @use HasFactory<\Database\Factories\SiteSettingFactory> */
    use HasFactory;

    // The footer is on EVERY page, so the settings are cached instead of read from the database each time.
    private const CACHE_KEY = 'site_settings';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'history_milestones' => 'array', // JSON in the database, a PHP array in the code
        ];
    }

    // Whenever the admin saves, forget the cache, so the next visitor gets the new texts.
    protected static function booted(): void
    {
        static::saved(fn() => Cache::forget(self::CACHE_KEY));
    }

    // The ONE settings row (the admin edits this). If the table is empty, it is created from the defaults.
    public static function get(): self
    {
        return static::query()->first() ?? static::create(static::defaults());
    }

    // What the store pages need, already shaped for the front end: the contact details and the history section.
    public static function forStore(): array
    {
        // We cache the image PATH, not the full URL: a URL contains the site's domain, which changes on deployment.
        $data = Cache::rememberForever(self::CACHE_KEY, function () {
            $s = static::get();

            return [
                'contact' => [
                    'email' => $s->contact_email,
                    'phone' => $s->contact_phone,
                    'address' => $s->contact_address,
                    'hours' => $s->contact_hours,
                ],
                'history' => [
                    'title' => $s->history_title,
                    // Split on blank lines: "paragraph one" + empty line + "paragraph two" becomes two paragraphs.
                    'paragraphs' => array_values(array_filter(array_map(
                        'trim',
                        preg_split('/\R{2,}/', trim($s->history_description)) ?: [],
                    ))),
                    'image_path' => $s->history_image_path,
                    'milestones' => $s->history_milestones ?? [],
                ],
            ];
        });

        $path = $data['history']['image_path'];

        unset($data['history']['image_path']);

        $data['history']['image'] = $path
            ? Storage::disk('public')->url($path)
            : asset('images/our-history.webp');

        return $data;
    }

    // The texts the store starts with (the ones that were written directly into the footer and the history section).
    private static function defaults(): array
    {
        return [
            'contact_email' => 'info@nordstrom.com',
            'contact_phone' => '+966 50 000 0000',
            'contact_address' => 'King Fahd Road, Riyadh, Saudi Arabia',
            'contact_hours' => 'Sun - Thu, 9 AM - 6 PM',
            'history_title' => 'Made with care, from the very first piece',
            'history_description' => "What began as a small passion for good clothes has grown into a store people trust. We still care about the same things: honest quality, comfortable fits, and fair prices.\n\nEvery piece you see here is chosen for how it feels to wear every day, and we are proud to share our story with you.",
            'history_image_path' => null,
            'history_milestones' => [
                [
                    'year' => '2018',
                    'title' => 'A small idea',
                    'text' => 'We started with a few handmade pieces and a simple goal: clothes that feel as good as they look.'
                ],
                [
                    'year' => '2020',
                    'title' => 'Our first collection',
                    'text' => 'We launched our first full collection and opened our online store to customers across the country.'
                ],
                [
                    'year' => '2023',
                    'title' => 'Growing together',
                    'text' => 'Thanks to our customers, we doubled our range and introduced our rewards program.'
                ],
                [
                    'year' => 'Today',
                    'title' => 'Still made with care',
                    'text' => 'Every season we choose fabrics and fits with the same attention we started with.'
                ],
            ],
        ];
    }
}
