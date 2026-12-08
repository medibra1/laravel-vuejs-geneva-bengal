<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One row per image uploaded while editing a CMS page — inline images in
 * a text block, or the photos of an image/gallery block. Holds no content of its own — it exists so medialibrary has a model to
 * morph the upload to before the page itself is saved.
 */
class EditorUpload extends Model implements HasMedia
{
    use InteractsWithMedia;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('editor-uploads')->singleFile();
    }

    /**
     * Same responsive sizes as Cat/Gallery/Page, so image and gallery
     * blocks can serve a srcset. nonQueued() first — see
     * Gallery::registerMediaConversions() for why.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (['sm' => 480, 'md' => 800, 'lg' => 1400] as $name => $width) {
            $this->addMediaConversion($name)
                ->nonQueued()
                ->width($width)
                ->format('webp')
                ->quality(80);
        }
    }
}
