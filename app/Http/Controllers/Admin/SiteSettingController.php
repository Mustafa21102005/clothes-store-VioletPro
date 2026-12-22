<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingController extends Controller
{
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(): Response
    {
        $settings = SiteSetting::get();

        return Inertia::render('admin/settings/Edit', [
            'settings' => [
                'contact_email' => $settings->contact_email,
                'contact_phone' => $settings->contact_phone,
                'contact_address' => $settings->contact_address,
                'contact_hours' => $settings->contact_hours,
                'history_title' => $settings->history_title,
                'history_description' => $settings->history_description,
                'history_image_url' => $settings->history_image_path
                    ? Storage::disk('public')->url($settings->history_image_path)
                    : null,
                'milestones' => $settings->history_milestones ?? [],
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $settings = SiteSetting::get();

        $imagePath = $settings->history_image_path;

        if ($request->hasFile('history_image')) {
            // A new photo: save it FIRST, and only then delete the old one, so a failed upload never leaves us with nothing.
            $newPath = $request->file('history_image')->store('site', 'public');

            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            $imagePath = $newPath;
        } elseif ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        $settings->update([
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
            'contact_address' => $data['contact_address'],
            'contact_hours' => $data['contact_hours'],
            'history_title' => $data['history_title'],
            'history_description' => $data['history_description'],
            'history_image_path' => $imagePath,
            // array_values makes sure the list has keys 0, 1, 2... in the order the admin arranged it.
            'history_milestones' => array_values($data['milestones'] ?? []),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Settings saved.']);

        return back();
    }
}
