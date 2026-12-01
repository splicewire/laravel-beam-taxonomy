<?php

namespace Splicewire\Beam\Taxonomy\Tests\Config;

use Schemastud\DataSchemas\Migration\AcceptanceGate;
use Splicewire\Beam\Config\ConfigSectionCoverage;
use Splicewire\Beam\Config\ConfigSectionDeclarations;
use Splicewire\Beam\Config\ConfigSectionRegistry;
use Splicewire\Beam\Config\ConfigSectionSchema;
use Splicewire\Beam\Config\RegisteredConfigSection;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;
use Splicewire\Beam\Taxonomy\Config\BeamTaxonomySection;

/**
 * The `beam.taxonomy` Config Section (ticket 13, ADR-0245): BeamTaxonomyServiceProvider registers it, the
 * declaration covers every key of the shipped config/beam/taxonomy.php, that default validates through the
 * data-schemas AcceptanceGate against the generated (nested) section schema, and every key — the flat
 * `api_root` plus the nested tables/models/data/input leaves — is declared Host-tier / Deploy-effect with a
 * clean declarations walk (no secret keys in this section).
 *
 * Runs under the base {@see \Splicewire\Beam\Taxonomy\Tests\TestCase}, which boots the data-schemas
 * provider so {@see ConfigSectionSchema::for()} can resolve the `Generator` it builds the section schema
 * from (the sibling wave-3 packages boot it in their base harness for the same reason).
 * Coverage + acceptance run against the package's OWN shipped defaults, loaded from the file, NOT
 * `config('beam.taxonomy')`: the base TestCase::defineEnvironment overrides `beam.taxonomy.models.tag` to a
 * fixture and `beam.taxonomy.data.tag` to null for the resource tests, so the runtime config no longer
 * carries the shipped package defaults this contract is meant to certify.
 */

/**
 * The package's shipped default config — the contract this section must cover and accept, independent of
 * the harness's runtime overrides. Re-required per call so each test gets a fresh array.
 *
 * @return array<string, mixed>
 */
function taxonomyDefaults(): array
{
    return require dirname(__DIR__, 2).'/config/beam/taxonomy.php';
}

it('registers beam.taxonomy from the package service provider', function () {
    $entry = app(ConfigSectionRegistry::class)->get('beam.taxonomy');

    expect($entry)->toBeInstanceOf(RegisteredConfigSection::class);
    expect($entry->section)->toBe(BeamTaxonomySection::class);
    expect($entry->owner)->toBe('splicewire/laravel-beam-taxonomy');

    // The registered package-tier defaults file must resolve to this package's own shipped config, so a
    // wrong packageFile cannot pass unnoticed behind an acceptance gate run against the defaults.
    expect($entry->packageFile)->not->toBeNull();
    expect($entry->packageFile)->toEndWith('config/beam/taxonomy.php');
    expect(is_file($entry->packageFile))->toBeTrue();
});

it('covers every key of the package default config', function () {
    $uncovered = ConfigSectionCoverage::uncovered(BeamTaxonomySection::class, taxonomyDefaults());

    expect($uncovered)->toBe([]);
});

it('validates the package default config through the acceptance gate', function () {
    $schema = app(ConfigSectionSchema::class)->for(BeamTaxonomySection::class);

    expect(app(AcceptanceGate::class)->accepts(taxonomyDefaults(), $schema))->toBeTrue();
});

it('declares every key Host-tier / Deploy-effect with a clean declarations walk', function () {
    // Assert the RESOLVED declaration of every shipped LEAF explicitly, as pointer => enum maps so a
    // mismatch names the offending key. This section is nested (tables/models/data/input are container
    // keys), so the walk targets the leaf segment-paths rather than top-level keys. findings() === []
    // alone would still pass if a non-secret key silently changed ceiling or effect (that raises no
    // misdeclaration finding), so this locks the Host / Deploy contract per leaf.
    $leaves = [
        'api_root' => ['api_root'],
        'tables.tags' => ['tables', 'tags'],
        'tables.taggables' => ['tables', 'taggables'],
        'tables.silos' => ['tables', 'silos'],
        'tables.siloables' => ['tables', 'siloables'],
        'models.tag' => ['models', 'tag'],
        'models.silo' => ['models', 'silo'],
        'data.tag' => ['data', 'tag'],
        'data.silo' => ['data', 'silo'],
        'input.silo' => ['input', 'silo'],
    ];

    $ceilings = array_map(
        fn (array $segments): ConfigTier => BeamTaxonomySection::keyDeclaration($segments)->ceiling,
        $leaves,
    );
    $effects = array_map(
        fn (array $segments): ConfigEffect => BeamTaxonomySection::keyDeclaration($segments)->effect,
        $leaves,
    );

    expect($ceilings)->toBe(array_fill_keys(array_keys($leaves), ConfigTier::Host));
    expect($effects)->toBe(array_fill_keys(array_keys($leaves), ConfigEffect::Deploy));

    // The declarations walk is also clean: Host ceiling never admits the operator tier and this section
    // carries no secret keys, so no misdeclaration finding (secret-open-to-operator / secret-in-list / …).
    expect(ConfigSectionDeclarations::findings(BeamTaxonomySection::class))->toBe([]);
});

it('declares models, data and input as nullable class-strings: the gate takes null or a class and refuses junk', function () {
    // Ticket 13 folded LOW 3: these leaves were declared `string`, but null is each one's real host value. A null
    // model leaves its resource unregistered (the provider's class_exists guard), a null data class lets
    // ParticleResource resolve its read Data from beam's registry, and a null input is ParticleResource's
    // undeclared default. `?string` is strictly wider than `string`, so nothing that passed before is refused.
    $schema = app(ConfigSectionSchema::class)->for(BeamTaxonomySection::class);
    $gate = app(AcceptanceGate::class);

    foreach ([['models', 'tag'], ['models', 'silo'], ['data', 'tag'], ['data', 'silo'], ['input', 'silo']] as [$group, $key]) {
        $with = function (mixed $value) use ($group, $key): array {
            $config = taxonomyDefaults();
            $config[$group][$key] = $value;

            return $config;
        };

        expect($gate->accepts($with(null), $schema))->toBeTrue("{$group}.{$key} accepts null");
        expect($gate->accepts($with('App\\Models\\HostTaxonomyClass'), $schema))->toBeTrue("{$group}.{$key} accepts a class-string");

        foreach (['int' => 42, 'list' => ['App\\Models\\HostTaxonomyClass'], 'true' => true] as $label => $junk) {
            expect($gate->accepts($with($junk), $schema))->toBeFalse("{$group}.{$key} refuses {$label}");
        }
    }

    // input.silo is declared `string|false|null`: ParticleResource's input also takes `false` (accept nothing), and
    // data-schemas projects the literal as its own `{type: boolean, const: false}` arm, so the gate accepts false
    // there and nowhere else. The model and data leaves stay `?string` and refuse it.
    foreach ([['models', 'tag'], ['models', 'silo'], ['data', 'tag'], ['data', 'silo'], ['input', 'silo']] as [$group, $key]) {
        $config = taxonomyDefaults();
        $config[$group][$key] = false;
        $accepts = $group === 'input';

        expect($gate->accepts($config, $schema))->toBe($accepts, "{$group}.{$key} ".($accepts ? 'accepts' : 'refuses').' false');
    }
});
