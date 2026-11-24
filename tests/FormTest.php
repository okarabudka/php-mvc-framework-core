<?php

declare(strict_types=1);

namespace Okarabudka\PhpMvcCore\Tests;

use Okarabudka\PhpMvcCore\Form\Form;
use Okarabudka\PhpMvcCore\Tests\Fixtures\User;

final class FormTest extends TestCase
{
    public function testBeginPrintsOpeningTagAndEndClosesIt(): void
    {
        $this->createApplication();
        $this->expectOutputString('<form action="/search?a=1&amp;b=2" method="get">');

        $form = Form::begin('/search?a=1&b=2', 'get');

        self::assertSame('</form>', Form::end());
        self::assertSame('email', $form->field(new User(), 'email')->attribute);
    }

    public function testPostFormCarriesTheCsrfTokenOfTheSession(): void
    {
        $app = $this->createApplication();
        $token = $app->session->csrfToken();

        $this->expectOutputString('<form action="/login" method="post"><input type="hidden" name="_csrf" value="' . $token . '">');
        Form::begin('/login', 'post');
    }

    public function testInputFieldRendersLabelValueAndNoError(): void
    {
        $user = new User();
        $user->email = 'ann@example.com';

        $html = (string) new Form()->field($user, 'email');

        self::assertStringContainsString('<label class="form-label">Email</label>', $html);
        self::assertStringContainsString('<input type="text" name="email" value="ann@example.com" class="form-control">', $html);
    }

    public function testInputFieldShowsFirstErrorAndInvalidClass(): void
    {
        $user = new User();
        $user->addError('email', 'Wrong <email>');

        $html = (string) new Form()->field($user, 'email');

        self::assertStringContainsString('class="form-control is-invalid"', $html);
        self::assertStringContainsString('Wrong &lt;email&gt;', $html);
    }

    public function testPasswordFieldNeverPrintsThePassword(): void
    {
        $user = new User();
        $user->password = 'secret-password';

        $html = new Form()->field($user, 'password')->passwordField()->renderInput();

        self::assertSame('<input type="password" name="password" value="" class="form-control">', $html);
    }

    public function testValuesAreEscaped(): void
    {
        $user = new User();
        $user->name = '"><script>alert(1)</script>';

        $html = new Form()->field($user, 'name')->renderInput();

        self::assertStringContainsString('value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    public function testTextareaKeepsValue(): void
    {
        $user = new User();
        $user->name = "line 1\n<line 2>";
        $user->addError('name', 'Too long');

        $html = new Form()->textareaField($user, 'name')->renderInput();

        self::assertSame("<textarea name=\"name\" class=\"form-control is-invalid\">line 1\n&lt;line 2&gt;</textarea>", $html);
    }
}
