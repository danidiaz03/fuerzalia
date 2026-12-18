<?php
/**
 * Foto de perfil (perfil-f): validación por contenido, guardado recortado,
 * cambio, quitar, quién puede verla y que se borra con la cuenta.
 *
 * Los usuarios se crean con un id alto y aleatorio: los archivos van a
 * public/uploads/progreso/{id}/ de verdad, y así nunca se tocan las
 * carpetas de los usuarios de desarrollo (id 1, 2...).
 */

declare(strict_types=1);

require_once __DIR__ . '/../DbTestCase.php';

final class AvatarTest extends DbTestCase
{
    /** @var array<int, int> */
    private array $created = [];

    public function tearDown(): void
    {
        foreach ($this->created as $id) {
            ProgressPhotoService::removeAllFor($id);
        }
        $this->created = [];

        parent::tearDown();
    }

    private function user(string $name = 'Lucía', int $public = 0): int
    {
        $id = 900000000 + random_int(1, 90000000);

        Database::insert('users', [
            'id'             => $id,
            'email'          => 'foto' . $id . '@test.local',
            'password_hash'  => password_hash('Prueba12345', PASSWORD_DEFAULT),
            'name'           => $name,
            'public_enabled' => $public,
        ]);
        $this->created[] = $id;

        return $id;
    }

    /** PNG de verdad, apaisado, hecho con GD (o un PNG mínimo si no hay GD). */
    private function png(int $w = 600, int $h = 400): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return (string) base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
            );
        }

        $img = imagecreatetruecolor($w, $h);
        imagefilledrectangle($img, 0, 0, $w, $h, (int) imagecolorallocate($img, 30, 120, 200));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    public function testRechazaLoQueNoEsUnaImagen(): void
    {
        $this->assertFalse(AvatarService::validate('')['ok'], 'vacío');
        $this->assertFalse(AvatarService::validate('<?php echo "hola"; ?>')['ok'], 'un script');
        $this->assertFalse(AvatarService::validate("\xFF\xD8\xFF\xE0 esto no es un JPEG")['ok'], 'solo la firma de JPEG');
        $this->assertFalse(AvatarService::validate('GIF89a' . str_repeat("\0", 20))['ok'], 'un GIF no se admite');

        $ok = AvatarService::validate($this->png());
        $this->assertTrue($ok['ok']);
        $this->assertSame('image/png', $ok['mime']);
    }

    public function testRechazaUnArchivoDemasiadoGrande(): void
    {
        $result = AvatarService::validate(str_repeat('a', AvatarService::MAX_BYTES + 1));

        $this->assertFalse($result['ok']);
        $this->assertContains('5 MB', (string) $result['error']);
    }

    public function testGuardaLaFotoRecortadaEnCuadradoYEnSuCarpetaPrivada(): void
    {
        $id    = $this->user();
        $error = AvatarService::replace($this->png(), $id);

        $this->assertNull($error);

        $stored = User::avatarPathFor($id);
        $this->assertNotNull($stored);
        $this->assertSame($stored, Database::value('SELECT avatar_path FROM users WHERE id = ?', [$id]));
        $this->assertMatches('#^uploads/progreso/' . $id . '/[a-f0-9]{32}\.jpg$#', (string) $stored);

        $file = AvatarService::absolutePath($id);
        $this->assertNotNull($file);
        $this->assertTrue(is_file(dirname((string) $file) . '/.htaccess'), 'la carpeta niega el acceso directo');

        if (function_exists('imagecreatetruecolor')) {
            $info = getimagesize((string) $file);
            $this->assertSame(AvatarService::SIZE, $info[0]);
            $this->assertSame(AvatarService::SIZE, $info[1]);
            $this->assertSame('image/jpeg', $info['mime']);
        }
    }

    public function testNoGuardaNadaSiLaFotoNoVale(): void
    {
        $id = $this->user();

        $this->assertNotNull(AvatarService::replace('no soy una foto', $id));
        $this->assertNull(User::avatarPathFor($id));
        $this->assertNull(AvatarService::absolutePath($id));
    }

    public function testCambiarLaFotoBorraLaAnteriorYQuitarlaBorraElArchivo(): void
    {
        $id = $this->user();

        AvatarService::replace($this->png(), $id);
        $first = (string) AvatarService::absolutePath($id);

        AvatarService::replace($this->png(300, 500), $id);
        $second = (string) AvatarService::absolutePath($id);

        $this->assertNotSame($first, $second);
        $this->assertFalse(is_file($first), 'la foto anterior se borra del disco');
        $this->assertTrue(is_file($second));

        AvatarService::remove($id);

        $this->assertFalse(is_file($second), 'quitar la foto borra el archivo');
        $this->assertNull(Database::value('SELECT avatar_path FROM users WHERE id = ?', [$id]));
        $this->assertNull(User::avatarPathFor($id));
    }

    public function testQuienPuedeVerLaFoto(): void
    {
        $owner    = $this->user('Lucía');
        $friend   = $this->user('Marta');
        $stranger = $this->user('Pablo');
        $public   = $this->user('Pública', 1);

        Database::insert('friendships', [
            'requester_id' => $owner,
            'addressee_id' => $friend,
            'status'       => 'accepted',
        ]);

        $this->assertTrue(User::canSeeAvatar($owner, $owner), 'la tuya');
        $this->assertTrue(User::canSeeAvatar($friend, $owner), 'la de un amigo');
        $this->assertFalse(User::canSeeAvatar($stranger, $owner), 'la de un desconocido');
        $this->assertFalse(User::canSeeAvatar(null, $owner), 'sin sesión');
        $this->assertTrue(User::canSeeAvatar(null, $public), 'perfil público: cualquiera');
        $this->assertTrue(User::canSeeAvatar($stranger, $public));
    }

    public function testAvatarHtmlEnsenaLaInicialOLaFoto(): void
    {
        $id = $this->user('lucía');

        $html = avatar_html(['id' => $id, 'name' => 'lucía'], 40);
        $this->assertContains('>L</span>', $html);
        $this->assertNotContains('<img', $html);

        AvatarService::replace($this->png(), $id);

        $html = avatar_html(['id' => $id, 'name' => 'lucía', 'avatar_path' => User::avatarPathFor($id)], 40, 'soc-avatar');
        $this->assertContains('<img', $html);
        $this->assertContains('/perfil/foto/' . $id . '?v=', $html);
        $this->assertContains('soc-avatar has-photo', $html);
    }

    public function testBorrarLaCuentaBorraLaFoto(): void
    {
        $id = $this->user();
        AvatarService::replace($this->png(), $id);
        $file = (string) AvatarService::absolutePath($id);
        $this->assertTrue(is_file($file));

        AccountDeletionService::delete($id, 'account_deleted', $id);

        $this->assertFalse(is_file($file));
        $this->assertFalse(is_dir(dirname($file)));
    }
}
