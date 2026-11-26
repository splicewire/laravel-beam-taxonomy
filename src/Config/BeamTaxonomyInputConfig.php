<?php

namespace Splicewire\Beam\Taxonomy\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.taxonomy /input` (generated with {@see BeamTaxonomySection}). The write/input DTO class for a
 * taxonomy resource whose write shape is declared separately from its read Data. Only Silo ships one;
 * Tag is a read-only, index-only surface.
 */
class BeamTaxonomyInputConfig extends Data
{
    public function __construct(
        #[Title('Silo'), Description('The write/input DTO class the `silos` resource accepts on create/update (default the package\'s own SiloInputData); the provider passes it as the ParticleResource input.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $silo,
    ) {
    }
}
