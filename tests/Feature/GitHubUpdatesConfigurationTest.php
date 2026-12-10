<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\GitHubReleaseClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GitHubUpdatesConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_page_defaults_to_the_rzkstore_repository_and_explains_when_it_has_no_release(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        config(['services.rzkstore.repository' => '']);
        config(['services.rzkstore.update_channel' => 'stable']);
        Http::fake([
            'api.github.com/repos/RZKCore/rzkstore/releases/latest' => Http::response(['message' => 'Not Found'], 404),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.updates'))
            ->assertOk()
            ->assertSee('RZKCore/rzkstore')
            ->assertSee('Nenhuma Release estável encontrada')
            ->assertDontSee('Repositório GitHub não configurado');

        Http::assertSent(fn ($request) => $request->url() === 'https://api.github.com/repos/RZKCore/rzkstore/releases/latest');
    }

    public function test_rc_channel_finds_a_prerelease_without_selecting_a_stable_release(): void
    {
        config([
            'services.rzkstore.repository' => '',
            'services.rzkstore.update_channel' => 'rc',
        ]);
        $manifest = [
            'schema' => 1,
            'version' => '0.1.0-rc.2',
            'channel' => 'rc',
            'asset' => 'rzkstore-0.1.0-rc.2.zip',
            'sha256' => str_repeat('a', 64),
            'size' => 1,
            'files' => [],
        ];
        Http::fake([
            'api.github.com/repos/RZKCore/rzkstore/releases?per_page=50' => Http::response([
                ['tag_name' => 'v1.0.0', 'draft' => false, 'prerelease' => false, 'assets' => []],
                ['tag_name' => 'v0.1.0-rc.2', 'draft' => false, 'prerelease' => true, 'assets' => [
                    ['name' => 'rzkstore.manifest.json', 'browser_download_url' => 'https://github.com/RZKCore/rzkstore/releases/download/v0.1.0-rc.2/rzkstore.manifest.json'],
                    ['name' => 'rzkstore.manifest.json.sig', 'browser_download_url' => 'https://github.com/RZKCore/rzkstore/releases/download/v0.1.0-rc.2/rzkstore.manifest.json.sig'],
                ]],
            ]),
            '*/rzkstore.manifest.json' => Http::response($manifest),
            '*/rzkstore.manifest.json.sig' => Http::response('test-signature'),
        ]);

        $candidate = app(GitHubReleaseClient::class)->latest();

        $this->assertSame('v0.1.0-rc.2', $candidate['release']['tag_name']);
        $this->assertSame('0.1.0-rc.2', $candidate['manifest']['version']);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/releases?per_page=50'));
    }

    public function test_rc_channel_chooses_the_highest_semantic_version_when_github_returns_an_unsorted_list(): void
    {
        config([
            'services.rzkstore.repository' => '',
            'services.rzkstore.update_channel' => 'rc',
        ]);
        $manifest = [
            'schema' => 1,
            'version' => '0.1.3-rc.10',
            'channel' => 'rc',
            'asset' => 'rzkstore-0.1.3-rc.10.zip',
            'sha256' => str_repeat('b', 64),
            'size' => 1,
            'files' => [],
        ];
        $release = static function (string $version): array {
            $tag = 'v'.$version;
            return [
                'tag_name' => $tag,
                'draft' => false,
                'prerelease' => true,
                'assets' => [
                    ['name' => 'rzkstore.manifest.json', 'browser_download_url' => "https://github.com/RZKCore/rzkstore/releases/download/{$tag}/rzkstore.manifest.json"],
                    ['name' => 'rzkstore.manifest.json.sig', 'browser_download_url' => "https://github.com/RZKCore/rzkstore/releases/download/{$tag}/rzkstore.manifest.json.sig"],
                ],
            ];
        };
        Http::fake([
            'api.github.com/repos/RZKCore/rzkstore/releases?per_page=50' => Http::response([
                $release('0.1.3-rc.9'),
                $release('0.1.3-rc.10'),
            ]),
            '*/v0.1.3-rc.10/rzkstore.manifest.json' => Http::response($manifest),
            '*/v0.1.3-rc.10/rzkstore.manifest.json.sig' => Http::response('test-signature'),
        ]);

        $candidate = app(GitHubReleaseClient::class)->latest();

        $this->assertSame('v0.1.3-rc.10', $candidate['release']['tag_name']);
        $this->assertSame('0.1.3-rc.10', $candidate['manifest']['version']);
    }
}
