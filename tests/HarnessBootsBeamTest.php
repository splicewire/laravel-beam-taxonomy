<?php

use Splicewire\Beam\Agreements\RequirementDeclarations;
use Splicewire\Beam\Agreements\SlotRequirementDeclarations;
use Splicewire\Beam\BeamServiceProvider;
use Splicewire\Beam\Localization\TextNamespaces;
use Splicewire\Beam\Particle\ParticleResourceRegistry;
use Splicewire\Beam\Realm\CentralTenancyContext;
use Splicewire\Beam\Realm\Contracts\TenancyContext;

/**
 * Ticket 13 folded LOW 4: the harness boots beam's own provider, as a host does, so the central defaults this
 * package reads come from beam and not from a hand copy of its bindings in the TestCase.
 */
it('boots beam\'s own provider, which supplies the central defaults the package reads', function () {
    expect($this->app->getProviders(BeamServiceProvider::class))->not->toBeEmpty();

    expect(app(TenancyContext::class))->toBeInstanceOf(CentralTenancyContext::class);
    expect(app(RequirementDeclarations::class))->toBeInstanceOf(SlotRequirementDeclarations::class);
    expect(app(ParticleResourceRegistry::class))->toBe(app(ParticleResourceRegistry::class));
    expect(app(TextNamespaces::class))->toBe(app(TextNamespaces::class));
});
