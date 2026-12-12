<?php
namespace App\Services\Catalog;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Temporary, private, user-bound downloads. No second browser upload. */
final class PreparedPoster
{
    private const DIR='prepared-posters';
    private const TTL=1800;

    private static function path(int $user,string $token): string
    {
        if(!preg_match('/^[a-zA-Z0-9]{48}$/D',$token))throw ValidationException::withMessages(['poster_token'=>'Invalid poster selection.']);
        return self::DIR.'/'.$user.'-'.$token.'.bin';
    }

    public static function prepare(int $user,string $token,string $bytes): void
    {
        if(!Media::inspectBytes($bytes))throw ValidationException::withMessages(['poster_token'=>'Unsupported poster image.']);
        if(!Storage::disk('local')->put(self::path($user,$token),$bytes))
            throw ValidationException::withMessages(['poster_token'=>'Temporary poster storage failed. Check storage permissions.']);
    }

    public static function read(int $user,string $token): string
    {
        $disk=Storage::disk('local');$path=self::path($user,$token);
        if(!$disk->exists($path)||$disk->lastModified($path)<time()-self::TTL)
            throw ValidationException::withMessages(['poster_token'=>'Poster selection expired. Fetch and select a poster again.']);
        $bytes=$disk->get($path);
        if(!is_string($bytes)||!Media::inspectBytes($bytes))
            throw ValidationException::withMessages(['poster_token'=>'Invalid prepared poster. Fetch the image again.']);
        return $bytes;
    }

    public static function forget(int $user,string $token): void
    {
        Storage::disk('local')->delete(self::path($user,$token));
    }

    public static function prune(): void
    {
        $disk=Storage::disk('local');
        foreach($disk->files(self::DIR) as $path)
            if($disk->lastModified($path)<time()-self::TTL)$disk->delete($path);
    }
}
