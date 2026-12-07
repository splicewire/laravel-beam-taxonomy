<?php

use Schemastud\Frame\Registry\ContextManifest;
use Splicewire\Beam\Taxonomy\Data\SiloData;

it('projects the silo name and path as readable roster columns without changing its wire', function () {
    $context = (new ContextManifest)->forResource(SiloData::class);
    $columns = [];
    foreach ($context['byNode'] as $field => $contexts) {
        if ($contexts['list-column']['participates'] ?? false) {
            $columns[$field] = $contexts['list-column']['sort'];
        }
    }
    asort($columns);
    expect(array_keys($columns))->toBe(['name', 'namePath']);

    $silo = new SiloData(id: '01a23ae6-a3ec-713e-8bf0-4995f43b58f7', name: 'Food Safety', namePath: 'Policies / Food Safety');
    expect($silo->toArray())->toBe([
        'id' => '01a23ae6-a3ec-713e-8bf0-4995f43b58f7',
        'name' => 'Food Safety', 'slug' => null, 'parentId' => null,
        'namePath' => 'Policies / Food Safety', 'childrenCount' => null,
        'conceptsCount' => null, 'rulesCount' => null, 'evidenceCount' => null,
    ])->and(SiloData::schemaName())->toBe('taxonomy/silo')
        // The payload above is unchanged, but the SCHEMA is not: the two Column attributes are
        // part of it, so taxonomy/silo/1 (frozen in the host, write-once) no longer matches and
        // the host's SchemaDriftGate refuses v1. Version 2, with an identity v1 -> v2 step.
        ->and(SiloData::schemaVersion())->toBe(2);
});
