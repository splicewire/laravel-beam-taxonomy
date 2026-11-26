<?php

namespace Splicewire\Beam\Taxonomy\Tests;

use Composer\Autoload\ClassLoader;
use Orchestra\Testbench\TestCase as Orchestra;
use Rushing\DataFilters\ServiceProvider as DataFiltersServiceProvider;
use Schemastud\DataSchemas\LaravelDataSchemasServiceProvider;
use Spatie\LaravelData\LaravelDataServiceProvider;
use Spatie\LaravelData\Mappers\CamelCaseMapper;
use Spatie\QueryBuilder\QueryBuilderServiceProvider;
use Splicewire\Beam\Agreements\RequirementDeclarations;
use Splicewire\Beam\Agreements\SlotRequirementDeclarations;
use Splicewire\Beam\Localization\TextNamespaces;
use Splicewire\Beam\Particle\ParticleResourceRegistry;
use Splicewire\Beam\Taxonomy\BeamTaxonomyServiceProvider;
use Splicewire\Beam\Taxonomy\Tests\Fixtures\Tag;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            // data-filters, so the Resource Registry the package's `#[ResourceFilter]`
            // declarations register into actually exists under test.
            QueryBuilderServiceProvider::class,
            DataFiltersServiceProvider::class,

            // Testbench does NOT auto-discover: a package harness boots exactly what this
            // method names, while `src/` freely imports anything it can autoload. This package
            // requires `spatie/laravel-data` directly and its whole `src/Data` + `src/Sync` cone
            // extends `Spatie\LaravelData\Data`, but without this line `config('data')` is NULL
            // inside this suite and every `validateAndCreate()` dies with
            // `ErrorException: Trying to access array offset on null` — a FATAL, not a failure,
            // so the DTOs could never be asserted on at all. Measured here before the fix
            // (`config('data') === null` true; SiloInputData::validateAndCreate() fatalled).
            // api-surface-coherence tickets 84 / 85.
            LaravelDataServiceProvider::class,

            // The Config Section acceptance test (ADR-0245) resolves ConfigSectionSchema, which builds its
            // schema from the Schemastud\DataSchemas\Generators\Generator interface — bound only by this
            // provider. It is inert for the rest of the suite (every other test passes with it booted), so
            // it rides the shared base rather than a Config-only subclass, matching the sibling wave-3
            // packages (laravel-beam-workflows boots data-schemas in its base TestCase for the same reason).
            LaravelDataSchemasServiceProvider::class,

            BeamTaxonomyServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        // The scout-prefix sites read the TenancyContext port (B6-1, 2026-10-18); in a real host
        // beam's provider bindIfs this exact central default, but this harness boots only the
        // providers getPackageProviders names — so it supplies the same default the real world gets.
        $app->bind(
            \Splicewire\Beam\Realm\Contracts\TenancyContext::class,
            \Splicewire\Beam\Realm\CentralTenancyContext::class,
        );

        // Stand up beam-core's registry singleton and bind this test's fixture
        // model as the host would, so the provider's guarded registration fires.
        $app->singleton(ParticleResourceRegistry::class);
        $app['config']->set('beam.taxonomy.models.tag', Tag::class);
        $app['config']->set('beam.taxonomy.data.tag', null);

        // agreements 04 (ADR-0247): in a real host beam's BeamServiceProvider bindIfs
        // RequirementDeclarations to SlotRequirementDeclarations, but this harness boots
        // BeamTaxonomyServiceProvider — not the beam-core provider — so it supplies that same central
        // default (as it already does for TenancyContext above). Required since the wave-3 beam co-move
        // (6b685e31): resource definition projection ($registry->definition()) now reads the agreements
        // declarations, so without this bind TaxonomyResourceTest fatals resolving the interface.
        $app->bind(RequirementDeclarations::class, SlotRequirementDeclarations::class);

        // localization 08 (also arrived with the wave-3 beam co-move): the same resource projection now
        // localizes labels AT EMIT through FrameText -> DeclaredText -> TextNamespaces, when a translator is
        // bound (testbench binds one). TextNamespaces takes an `array $packages` the container cannot
        // autowire, so beam-core binds it as a singleton via fromComposer; this minimal harness, which does
        // not boot BeamServiceProvider, supplies that identical central default (ClassLoader's own directory
        // locates the composer vendor dir under testbench exactly as it does in a host).
        $vendorDir = dirname((string) (new \ReflectionClass(ClassLoader::class))->getFileName(), 2);
        $app->singleton(TextNamespaces::class, static fn ($app): TextNamespaces => TextNamespaces::fromComposer(
            $vendorDir,
            dirname($vendorDir).'/composer.json',
            static fn () => $app->make('translator'),
        ));

        // Booting LaravelDataServiceProvider alone would be a FALSE GREEN. The package ships
        // `name_mapping_strategy.input => null`, but the only host that runs this code
        // (`~/Herd/splicewire-app/config/data.php`) sets it to CamelCaseMapper — the one semantic
        // delta between the two files. A DTO hydrates fine under testbench defaults and can still
        // stop mapping under the host's mapper, so the harness mirrors the HOST, not the package
        // default. api-surface-coherence ticket 85.
        $app['config']->set('data.name_mapping_strategy.input', CamelCaseMapper::class);

        // Structure caching points at a path that does not exist under testbench, and a cached
        // reflection analysis carried across runs is exactly what a harness should not hold.
        $app['config']->set('data.structure_caching.enabled', false);
    }
}
