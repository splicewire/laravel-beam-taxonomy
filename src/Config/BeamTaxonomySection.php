<?php

namespace Splicewire\Beam\Taxonomy\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Config\Attributes\ConfigRoot;
use Splicewire\Beam\Config\ConfigSection;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * The `beam.taxonomy` Config Section (ADR-0245): the host-bound wiring for beam-taxonomy's Tag/Silo
 * ParticleResource surface. The provider reads these keys at boot to mount the taxonomy routes
 * (`api_root`), name the physical storage tables, and bind each resource's concrete model, read Data
 * class and write DTO — so a foundation-tier package never depends UP on the host's model tier.
 *
 * Every key is host-ceiling, deploy-effect: it shapes which classes and tables a beam site stands up
 * at deploy/install time, not runtime behaviour an operator or tenant tunes. None holds a credential.
 */
#[ConfigRoot(root: 'beam.taxonomy', title: 'Beam taxonomy', description: 'Where tags and silos are stored and served: their routes, database tables, models and data classes.')]
class BeamTaxonomySection extends ConfigSection
{
    public function __construct(
        #[Title('API root'), Description('The URI prefix the taxonomy routes mount under (default `beam/taxonomy`). The package mounts the read-only tags index beneath it today; a host can mount further taxonomy ParticleResource routes under the same prefix via Route::particleResource.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy, env: 'BEAM_TAXONOMY_API_ROOT')]
        public string $api_root,
        #[Title('Tables'), Description('Physical database table names backing the taxonomy models. Resource keys and search indexes stay tags/silos regardless; set these before publishing/running the package migrations, since renaming them does not move existing rows.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public BeamTaxonomyTablesConfig $tables,
        #[Title('Models'), Description('The concrete Eloquent model class each taxonomy ParticleResource binds to. Host-rebindable so the package depends on no host model; a resource whose model is null or missing is not registered (the provider guards on class_exists). Defaults point at the package\'s own reusable models.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public BeamTaxonomyModelsConfig $models,
        #[Title('Data'), Description('The read Data (DTO) class each taxonomy resource serializes its model through, host-rebindable alongside the models. Defaults point at the package\'s own TagData/SiloData.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public BeamTaxonomyDataConfig $data,
        #[Title('Input'), Description('The write/input DTO class for a taxonomy resource whose write shape is declared separately from its read Data. Only Silo ships one (Tag is a read-only, index-only surface); the provider passes it as the ParticleResource input.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public BeamTaxonomyInputConfig $input,
    ) {
    }
}
