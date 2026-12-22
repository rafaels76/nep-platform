<?php

namespace Tests\Feature\Seeders;

use App\Models\Company;
use Database\Seeders\GeoSeeder;
use Database\Seeders\InitialCompaniesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitialCompaniesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_32_companies_with_code_name_and_venezuela_state(): void
    {
        $this->seed(GeoSeeder::class);
        $this->seed(InitialCompaniesSeeder::class);

        $companies = Company::with(['country', 'countryState'])->whereNotNull('code')->get();

        $this->assertCount(32, $companies);
        $this->assertSame(32, $companies->pluck('code')->unique()->count());
        $this->assertTrue($companies->every(fn (Company $c) => $c->country?->iso2 === 'VE'));

        $byState = $companies->groupBy(fn (Company $c) => $c->countryState?->name)->map->count();
        $this->assertSame(16, $byState->get('Monagas'));
        $this->assertSame(16, $byState->get('Anzoátegui'));
        $this->assertSame(2, $byState->count());

        $first = $companies->firstWhere('code', 'EMP-0002');
        $this->assertSame('SYSVENCOL, C.A.', $first->name);
        $this->assertSame('Monagas', $first->countryState->name);

        $accented = $companies->firstWhere('code', 'EMP-0148');
        $this->assertSame('MJ Ingeniería, C.A.', $accented->name);
        $this->assertSame('Anzoátegui', $accented->countryState->name);

        // La cuarta columna del CSV (A/B) se ignora.
        $this->assertFalse($companies->contains(fn (Company $c) => in_array($c->name, ['A', 'B'], true)));

        // Se provisionan los roles por empresa.
        $this->assertDatabaseHas('roles', ['name' => 'empresa', 'team_id' => $first->id]);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(GeoSeeder::class);
        $this->seed(InitialCompaniesSeeder::class);
        $this->seed(InitialCompaniesSeeder::class);

        $this->assertSame(32, Company::whereNotNull('code')->count());
    }
}
