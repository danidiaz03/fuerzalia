<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class ValidatorTest extends TestCase
{
    public function testRequiredDetectaVacioNuloYArrayVacio(): void
    {
        $v = new Validator(['a' => '', 'b' => null, 'c' => [], 'd' => 'x']);
        $v->required('a')->required('b')->required('c')->required('d');

        $this->assertTrue($v->fails());
        $this->assertArrayHasErrors($v, ['a', 'b', 'c']);
        $this->assertFalse(isset($v->errors()['d']));
    }

    public function testEmailValidoYNoValido(): void
    {
        $v = new Validator(['ok' => 'ana@test.local', 'mal' => 'no-es-email']);
        $v->email('ok')->email('mal');

        $this->assertFalse(isset($v->errors()['ok']));
        $this->assertTrue(isset($v->errors()['mal']));
    }

    public function testEmailVacioNoEsError(): void
    {
        // required() ya se encarga de lo obligatorio; email() no debe
        // quejarse de un campo vacío que no es su responsabilidad.
        $v = new Validator(['email' => '']);
        $v->email('email');

        $this->assertFalse($v->fails());
    }

    public function testMinLengthYMaxLength(): void
    {
        $v = new Validator(['pw' => '123', 'name' => str_repeat('a', 200)]);
        $v->minLength('pw', 8)->maxLength('name', 100);

        $this->assertTrue(isset($v->errors()['pw']));
        $this->assertTrue(isset($v->errors()['name']));
    }

    public function testMatchesComparaDosCampos(): void
    {
        $v1 = new Validator(['password' => 'abc12345', 'password2' => 'abc12345']);
        $v1->matches('password2', 'password');
        $this->assertFalse($v1->fails());

        $v2 = new Validator(['password' => 'abc12345', 'password2' => 'otra']);
        $v2->matches('password2', 'password');
        $this->assertTrue($v2->fails());
    }

    public function testInSoloAceptaValoresDeLaLista(): void
    {
        $v = new Validator(['goal' => 'lose_fat', 'otro' => 'inventado']);
        $v->in('goal', ['lose_fat', 'maintain', 'gain_muscle'])
          ->in('otro', ['lose_fat', 'maintain', 'gain_muscle']);

        $this->assertFalse(isset($v->errors()['goal']));
        $this->assertTrue(isset($v->errors()['otro']));
    }

    public function testNumericBetween(): void
    {
        $v = new Validator(['edad' => '150', 'peso' => '80,5', 'raro' => 'x']);
        $v->numericBetween('edad', 10, 100)
          ->numericBetween('peso', 30, 300)
          ->numericBetween('raro', 0, 10);

        $this->assertTrue(isset($v->errors()['edad']));
        $this->assertFalse(isset($v->errors()['peso']), 'la coma decimal debe aceptarse');
        $this->assertTrue(isset($v->errors()['raro']));
    }

    public function testValidDateAceptaYRechaza(): void
    {
        $v = new Validator(['buena' => '2026-01-31', 'mala' => '31-01-2026', 'vacia' => '']);
        $v->validDate('buena')->validDate('mala')->validDate('vacia');

        $this->assertFalse(isset($v->errors()['buena']));
        $this->assertTrue(isset($v->errors()['mala']));
        $this->assertFalse(isset($v->errors()['vacia']), 'un campo vacío no es responsabilidad de validDate');
    }

    public function testCheckReglaLibre(): void
    {
        $v = new Validator([]);
        $v->check('campo', false, 'mensaje personalizado');

        $this->assertSame('mensaje personalizado', $v->errors()['campo']);
    }

    public function testPasswordExigeLetrasYNumeros(): void
    {
        $v = new Validator(['pw' => 'solo letras sin numero']);
        $v->password('pw');
        $this->assertTrue($v->fails());

        $v2 = new Validator(['pw' => 'abc12345']);
        $v2->password('pw');
        $this->assertFalse($v2->fails());
    }

    public function testPasswordRechazaBytesNulos(): void
    {
        $v = new Validator(['pw' => "abc123\0def"]);
        $v->password('pw');

        $this->assertTrue($v->fails());
    }

    public function testFirstErrorDevuelveElPrimeroYSoloUnoPorCampo(): void
    {
        $v = new Validator(['a' => '']);
        $v->required('a', 'primero')->minLength('a', 5, 'segundo');

        $this->assertSame('primero', $v->firstError());
        $this->assertCount(1, $v->errors());
    }

    public function testIntYFloatConvierten(): void
    {
        $v = new Validator(['n' => '42', 'f' => '3,5', 'vacio' => '']);

        $this->assertSame(42, $v->int('n'));
        $this->assertEquals(3.5, $v->float('f'));
        $this->assertNull($v->int('vacio'));
        $this->assertNull($v->float('vacio'));
    }

    public function testBoolReconoceValoresDeCasillasDeVerificacion(): void
    {
        $v = new Validator(['a' => 'on', 'b' => '1', 'c' => 'no', 'd' => null]);

        $this->assertTrue($v->bool('a'));
        $this->assertTrue($v->bool('b'));
        $this->assertFalse($v->bool('c'));
        $this->assertFalse($v->bool('d'));
    }

    /** @param string[] $fields */
    private function assertArrayHasErrors(Validator $v, array $fields): void
    {
        foreach ($fields as $field) {
            $this->assertTrue(isset($v->errors()[$field]), "se esperaba error en \"{$field}\"");
        }
    }
}
