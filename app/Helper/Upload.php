<?php

namespace App\Helper;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Saves uploads under a random name, with the extension taken from the file's content. */
class Upload
{
    const IMAGES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];

    public static function image(UploadedFile $file, $folder, $field = 'image')
    {
        return self::save($file, $folder, self::imageExtension($file), $field);
    }

    public static function receipt(UploadedFile $file, $folder, $field = 'receipt')
    {
        $pdf = file_get_contents($file->getRealPath(), false, null, 0, 5) === '%PDF-';

        return self::save($file, $folder, $pdf ? 'pdf' : self::imageExtension($file), $field);
    }

    private static function imageExtension(UploadedFile $file)
    {
        $info = @getimagesize($file->getRealPath());

        return $info ? (self::IMAGES[$info[2]] ?? null) : null;
    }

    private static function save(UploadedFile $file, $folder, $extension, $field)
    {
        if (!$extension) {
            throw ValidationException::withMessages([$field => trans('main.st_bad_file')]);
        }

        $name = Str::random(32) . '.' . $extension;
        $file->move($folder, $name);

        return $name;
    }
}
