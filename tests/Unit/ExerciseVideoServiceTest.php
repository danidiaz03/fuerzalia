<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class ExerciseVideoServiceTest extends TestCase
{
    public function testReconoceLasFormasDeYoutube(): void
    {
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ',
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            'https://m.youtube.com/watch?feature=share&v=dQw4w9WgXcQ',
            'dQw4w9WgXcQ',
        ] as $url) {
            $info = ExerciseVideoService::parse($url);
            $this->assertTrue($info !== null, "no reconoce $url");
            $this->assertSame('youtube', $info['provider']);
            $this->assertSame('dQw4w9WgXcQ', $info['id']);
            $this->assertContains('youtube-nocookie.com/embed/dQw4w9WgXcQ', $info['embed']);
            $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', ExerciseVideoService::normalize($url));
        }
    }

    public function testReconoceVimeo(): void
    {
        $info = ExerciseVideoService::parse('https://vimeo.com/123456789');
        $this->assertSame('vimeo', $info['provider']);
        $this->assertSame('123456789', $info['id']);
        $this->assertContains('player.vimeo.com/video/123456789', $info['embed']);
    }

    public function testRechazaLoQueNoEsUnVideo(): void
    {
        foreach (['', 'https://ejemplo.com/video.mp4', 'https://www.youtube.com/watch?v=corto', 'javascript:alert(1)', 'https://vimeo.com/about'] as $url) {
            $this->assertTrue(ExerciseVideoService::parse($url) === null, "acepta $url");
        }
    }

    public function testBusquedaEnYoutubeLlevaElNombre(): void
    {
        $this->assertContains(rawurlencode('Press de banca con barra técnica ejecución'), ExerciseVideoService::searchUrl('Press de banca con barra'));
    }
}
