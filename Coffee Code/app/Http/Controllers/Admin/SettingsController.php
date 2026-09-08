<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\SiteSetting;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(private MediaService $media) {}

    public function edit(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        return view('admin.settings', ['settings' => SiteSetting::values(), 'homeSeasonalItems' => \App\Models\MenuItem::orderBy('name')->get(['id','name','active','available'])]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $mediaFields = ['logo', 'favicon', 'hero_image', 'hero_mobile_image', 'hero_video'];
        foreach ($request->safe()->except($mediaFields) as $key => $value) {
            SiteSetting::put($key, $value);
        }

        foreach (['logo', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                $old = SiteSetting::values()[$field] ?? null;
                $new = $this->media->storeImage($request->file($field), 'brand');
                $owned = str_starts_with((string) $old, 'storage/') ? substr($old, 8) : $old;
                SiteSetting::put($field, 'storage/'.$new, 'image');
                $this->media->deleteOwned($owned, 'brand');
            }
        }

        foreach (['hero_image', 'hero_mobile_image'] as $field) {
            if ($request->hasFile($field)) {
                $old = SiteSetting::values()[$field] ?? null;
                $new = $this->media->storeImage($request->file($field), 'hero');
                SiteSetting::put($field, $new, 'image');
                $this->media->deleteOwned($old, 'hero');
            }
        }

        if ($request->hasFile('hero_video')) {
            $old = SiteSetting::values()['hero_video'] ?? null;
            $new = $this->media->storeVideo($request->file('hero_video'));
            SiteSetting::put('hero_video', $new, 'video');
            $this->media->deleteOwned($old, 'hero');
        }

        return back()->with('success', 'Site settings updated.');
    }
}
