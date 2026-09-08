<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContentRequest;
use App\Models\GalleryItem;
use App\Models\BeanMomentImage;
use App\Models\StoryStage;
use App\Models\Testimonial;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function __construct(private MediaService $media) {}

    private function config(string $type): array
    {
        return match ($type) {
            'bean-moment' => [BeanMomentImage::class, ['image_path', 'alt_text', 'sort_order', 'active']],
            'story' => [StoryStage::class, ['eyebrow', 'title', 'body', 'image_path', 'sort_order', 'active']], 'gallery' => [GalleryItem::class, ['alt_text', 'caption', 'image_path', 'sort_order', 'active']], 'testimonials' => [Testimonial::class, ['status', 'customer_name', 'quote', 'rating', 'image_path', 'sort_order', 'active']],default => abort(404)
        };
    }

    public function index(string $type): View
    {
        [$class] = $this->config($type);

        return view('admin.content.index', ['type' => $type, 'records' => $class::orderBy('sort_order')->get()]);
    }

    public function create(string $type): View
    {
        [$class] = $this->config($type);

        return view('admin.content.form', ['type' => $type, 'record' => new $class]);
    }

    public function store(ContentRequest $request, string $type): RedirectResponse
    {
        [$class] = $this->config($type);
        if ($type === 'bean-moment' || ($type === 'gallery' && $request->hasFile('images'))) {
            $paths = [];
            try {
                \Illuminate\Support\Facades\DB::transaction(function () use ($request, &$paths, $class, $type) {
                    foreach ($request->file('images') as $offset => $image) {
                        $paths[] = $path = $this->media->storeImage($image, $type);
                        $class::create($request->safe()->except(['image', 'images']) + [
                            'image_path' => $path,
                        ])->update(['active' => $request->boolean('active'), 'sort_order' => (int) $request->sort_order + $offset]);
                    }
                });
            } catch (\Throwable $error) {
                foreach ($paths as $path) $this->media->deleteOwned($path, $type);
                throw $error;
            }
            return redirect()->route('admin.content.index', $type)->with('success', 'Images uploaded. Edit individual captions and order below.');
        }
        $data = $request->safe()->except(['image', 'images']);
        $data['active'] = $request->boolean('active');
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->media->storeImage($request->file('image'), $type);
        }
        $class::create($data);

        return redirect()->route('admin.content.index', $type)->with('success', 'Content created.');
    }

    public function edit(string $type, int $id): View
    {
        [$class] = $this->config($type);

        return view('admin.content.form', ['type' => $type, 'record' => $class::findOrFail($id)]);
    }

    public function update(ContentRequest $request, string $type, int $id): RedirectResponse
    {
        [$class] = $this->config($type);
        $record = $class::findOrFail($id);
        $data = $request->safe()->except(['image', 'images']);
        $data['active'] = $request->boolean('active');
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->media->storeImage($request->file('image'), $type);
            $this->media->deleteOwned($record->image_path, $type);
        }
        $record->update($data);

        return redirect()->route('admin.content.index', $type)->with('success', 'Content updated.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        [$class] = $this->config($type);
        $record = $class::findOrFail($id);
        $this->media->deleteOwned($record->image_path ?? null, $type);
        $record->delete();

        return back()->with('success', 'Content deleted.');
    }
}
