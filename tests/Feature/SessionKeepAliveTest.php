<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SessionKeepAliveTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->integer('role')->default(2);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('alertes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('militaire_id');
            $table->string('type_alerte')->nullable();
            $table->text('message')->nullable();
            $table->date('date_echeance')->nullable();
            $table->boolean('est_vue')->default(false);
            $table->timestamps();
        });

        $this->admin = User::create([
            'name' => 'Admin Session',
            'email' => 'admin-session@test.local',
            'password' => bcrypt('password'),
            'role' => 2,
        ]);
    }

    public function test_keep_alive_returns_fresh_csrf_token_for_authenticated_user(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('session.keep-alive'));

        $response->assertOk()
            ->assertJsonStructure(['ok', 'csrf_token'])
            ->assertJson(['ok' => true]);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_keep_alive_returns_401_json_when_unauthenticated(): void
    {
        $this->getJson(route('session.keep-alive'))
            ->assertStatus(401);
    }

    public function test_csrf_token_endpoint_returns_token_for_login_page(): void
    {
        $response = $this->getJson(route('session.csrf-token'));

        $response->assertOk()
            ->assertJsonStructure(['csrf_token']);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_inertia_shares_csrf_token_on_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->whereType('csrf_token', 'string')
            );
    }

    public function test_419_on_inertia_request_when_unauthenticated_redirects_to_login(): void
    {
        Route::post('/_test-419-check', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        })->middleware('web');

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeaders(['X-Inertia' => 'true'])
            ->post('/_test-419-check')
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', '/login');
    }

    public function test_419_on_login_submission_triggers_automatic_page_refresh(): void
    {
        Route::post('/_test-login-419', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        })->middleware('web')->name('password.test419');

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->withHeaders(['X-Inertia' => 'true'])
            ->post('/_test-login-419')
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', '/login');
    }

    public function test_authenticated_user_is_logged_out_after_10_minutes_of_inactivity(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['last_activity_ts' => time() - 601])
            ->get(route('profile.edit'))
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_inertia_request_after_10_minutes_inactivity_triggers_location_redirect_to_login(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['last_activity_ts' => time() - 601])
            ->withHeaders(['X-Inertia' => 'true'])
            ->get(route('profile.edit'))
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', '/login');

        $this->assertGuest();
    }
}
