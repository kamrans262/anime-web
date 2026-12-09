<?php
namespace Tests\Unit;

use App\Services\Catalog\VideoProvider;
use PHPUnit\Framework\TestCase;

class VideoProviderTest extends TestCase
{
    public function test_normalizes_official_players(): void
    {
        $this->assertSame('https://www.dailymotion.com/embed/video/x123abc',VideoProvider::normalize('https://www.dailymotion.com/video/x123abc')['embed_url']);
        $this->assertSame('https://geo.dailymotion.com/player/player123.html?video=x123abc',VideoProvider::normalize('https://geo.dailymotion.com/player/player123.html?video=x123abc&foo=bar')['embed_url']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',VideoProvider::normalize('https://youtu.be/dQw4w9WgXcQ')['embed_url']);
        $this->assertSame('https://rumble.com/embed/v123abc/',VideoProvider::normalize('https://rumble.com/embed/v123abc/')['embed_url']);
    }

    public function test_rejects_untrusted_urls(): void
    {
        foreach(['http://dai.ly/x1','https://dailymotion.com.evil.example/video/x1','https://www.dailymotion.com@evil.example/video/x1','javascript:alert(1)','https://www.youtube.com/watch?v[]=bad','https://127.0.0.1/video/x1','https://www.youtube.com:9999/watch?v=dQw4w9WgXcQ'] as $url) $this->assertNull(VideoProvider::normalize($url));
    }
}
