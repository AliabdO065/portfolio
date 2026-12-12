<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class ImageUpload
{
    public function store(UploadedFile $file): string
    {
        return 'uploads/'.$file->store('', 'uploads');
    }
}
