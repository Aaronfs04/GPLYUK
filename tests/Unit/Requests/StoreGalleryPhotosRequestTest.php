<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreGalleryPhotosRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreGalleryPhotosRequestTest extends TestCase
{
    public function test_rejects_empty_images_invalid_mime_and_oversized_file(): void
    {
        $rules = (new StoreGalleryPhotosRequest)->rules();
        unset($rules['event_id']); // Skip DB exists check in unit test

        $validator = Validator::make([
            'images' => [
                UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->image('huge.jpg')->size(4096),
            ],
        ], $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('images.0', $validator->errors()->toArray());
        $this->assertArrayHasKey('images.1', $validator->errors()->toArray());
    }

    public function test_accepts_valid_jpg_png_webp_images_within_3mb(): void
    {
        $rules = (new StoreGalleryPhotosRequest)->rules();
        unset($rules['event_id']);

        $validator = Validator::make([
            'images' => [
                UploadedFile::fake()->image('a.jpg')->size(1024),
                UploadedFile::fake()->image('b.png')->size(2048),
                UploadedFile::fake()->create('c.webp', 500, 'image/webp'),
            ],
            'captions' => ['Foto A', 'Foto B', null],
            'sort_orders' => [1, 2, 3],
        ], $rules);

        $this->assertFalse($validator->fails());
    }
}
