<?php

namespace Splicewire\Beam\Taxonomy\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.taxonomy /models` (generated with {@see BeamTaxonomySection}). The concrete Eloquent model
 * class each taxonomy resource binds to; a null or missing class leaves the resource unregistered.
 */
class BeamTaxonomyModelsConfig extends Data
{
    public function __construct(
        #[Title('Tag'), Description('The Tag model class the `tags` resource binds to (default the package\'s own Splicewire\\Beam\\Taxonomy\\Models\\Tag). A host that layers tower/tenant behaviour rebinds this to its own subclass. Null leaves the `tags` resource unregistered; HasTags, TaxonomyPivotSync and AuthorityAwareResolver fall back to the package Tag.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $tag,
        #[Title('Silo'), Description('The Silo model class the `silos` resource binds to (default the package\'s own Splicewire\\Beam\\Taxonomy\\Models\\Silo). A host that layers tower/tenant behaviour rebinds this to its own subclass. Null leaves the `silos` resource unregistered; SiloQuery, TaxonomyPivotSync and AuthorityAwareResolver fall back to the package Silo.'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $silo,
    ) {
    }
}
