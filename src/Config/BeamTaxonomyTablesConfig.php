<?php

namespace Splicewire\Beam\Taxonomy\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.taxonomy /tables` (generated with {@see BeamTaxonomySection}). The physical storage table
 * names only — resource keys and search indexes stay tags/silos. Set at deploy/install time.
 */
class BeamTaxonomyTablesConfig extends Data
{
    public function __construct(
        #[Title('Tags'), Description('Table storing Tag rows (default `tags`).'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $tags,
        #[Title('Taggables'), Description('Polymorphic pivot joining tags to tagged models via the taggable morph (default `taggables`).'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $taggables,
        #[Title('Silos'), Description('Table storing Silo rows (default `silos`).'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $silos,
        #[Title('Siloables'), Description('Polymorphic pivot joining silos to siloed models via the siloable morph (default `siloables`).'), ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $siloables,
    ) {
    }
}
