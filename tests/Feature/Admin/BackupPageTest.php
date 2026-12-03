<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Setup\Backups;

beforeEach(function () {
    // Backups go to a throwaway folder; the test database is in memory.
    $this->dir = sys_get_temp_dir().'/bp-backups-'.uniqid();
    mkdir($this->dir);
    $this->app->instance(Backups::class, new class($this->dir) extends Backups
    {
        public function __construct(private string $dir) {}

        public function directory(): string
        {
            return $this->dir;
        }

        public function create(): string
        {
            $path = $this->dir.'/byahengpabama-'.now()->format('Y-m-d-Hi').'.sql';
            file_put_contents($path, '-- backup');

            return $path;
        }

        public function all(): array
        {
            return glob($this->dir.'/byahengpabama-*.sql') ?: [];
        }
    });
    $this->admin = User::factory()->create(['role' => Role::Admin]);
});

afterEach(function () {
    array_map('unlink', glob($this->dir.'/*') ?: []);
    @rmdir($this->dir);
});

test('the admin can back up now, see it listed, and download it; both are logged', function () {
    $this->actingAs($this->admin)->get('/admin/backups')->assertOk()->assertSee('No backups yet')
        ->assertSee("doesn't seem to be running", false);

    $this->post('/admin/backups')->assertRedirect()->assertSessionHas('status');
    $file = basename(glob($this->dir.'/*.sql')[0]);

    $this->get('/admin/backups')->assertSee($file)->assertSee('The nightly backup is running');
    $this->get('/admin/backups/'.$file)->assertOk()->assertDownload($file);

    expect(AuditLog::pluck('action')->all())->toContain('backup.created', 'backup.downloaded');
});

test('only files in the list can be downloaded, and only by an admin', function () {
    file_put_contents($this->dir.'/secret.txt', 'x');

    $this->actingAs($this->admin)->get('/admin/backups/secret.txt')->assertNotFound();
    $this->get('/admin/backups/..%2F..%2F.env')->assertNotFound();

    $inspector = User::factory()->create(['role' => Role::Inspector]);
    $this->actingAs($inspector)->get('/admin/backups')->assertForbidden();
});
