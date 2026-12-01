<?php

namespace Splicewire\Beam\Taxonomy\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.taxonomy /data` (generated with {@see BeamTaxonomySection}). The read Data (DTO) class each
 * taxonomy resource serializes its model through, host-rebindable alongside the models.
 */
class BeamTaxonomyDataConfig extends Data
{
    public function __construct(
        #[Title('Tag'), Description('The read Data class the `tags` resource serializes Tag rows through (default the package\'s own TagData). Null lets the resource resolve its read Data from beam\'s registry.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $tag,
        #[Title('Silo'), Description('The read Data class the `silos` resource serializes Silo rows through (default the package\'s own SiloData). Null lets the resource resolve its read Data from beam\'s registry.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $silo,
    ) {
    }
}
