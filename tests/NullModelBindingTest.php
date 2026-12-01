<?php

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Splicewire\Beam\Taxonomy\Models\Concerns\HasTags;
use Splicewire\Beam\Taxonomy\Models\Silo;
use Splicewire\Beam\Taxonomy\Models\Tag;
use Splicewire\Beam\Taxonomy\QueryBuilders\SiloQuery;

/**
 * `beam.taxonomy.models.{tag,silo}` are `?string` (ticket 13, LOW 3), and the gate accepts a null binding. A null
 * model leaves its ParticleResource unregistered, but every other reader of the leaf has to keep working: it falls
 * back to the package's own model, as TaxonomyPivotSync and AuthorityAwareResolver already do.
 */
class NullBindingTagHost extends Illuminate\Database\Eloquent\Model
{
    use HasTags;

    protected $table = 'null_binding_hosts';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];
}

beforeEach(function () {
    config([
        'database.default' => 'testing',
        'database.connections.testing' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
    ]);
});

it('falls back to the package Tag model when models.tag is null, so HasTags keeps working', function () {
    config(['beam.taxonomy.models.tag' => null]);
    foreach (['create_tags_table', 'create_silos_table'] as $stem) {
        (require __DIR__.'/../database/migrations/shared/'.$stem.'.php.stub')->up();
    }
    Schema::create('null_binding_hosts', fn (Blueprint $table) => $table->uuid('id')->primary());
    $tagId = '00000000-0000-4000-8000-0000000000a1';
    $hostId = '00000000-0000-4000-8000-0000000000a2';
    DB::table('tags')->insert(['id' => $tagId, 'name' => 'Shared', 'slug' => 'shared']);
    $host = NullBindingTagHost::create(['id' => $hostId]);
    $tag = Tag::findOrFail($tagId);

    // At 79a037cf, tagModel() returned the null straight through its `string` return type: a TypeError.
    expect($host->tags()->getRelated())->toBeInstanceOf(Tag::class);

    $host->attachTag($tag);

    expect($host->tags->modelKeys())->toBe([$tagId])
        ->and(NullBindingTagHost::withAnyTags([$tag])->pluck('id')->all())->toBe([$hostId]);
});

it('authorizes and queries the package Silo model when models.silo is null', function () {
    config(['beam.taxonomy.models.silo' => null]);
    $authorized = 'nothing';
    Gate::before(function (?Authenticatable $user, string $ability, array $arguments) use (&$authorized) {
        if ($ability === 'viewAny') {
            $authorized = $arguments[0] ?? 'no model';
        }

        return true;
    });

    // `config(key, Silo::class)` only defaults a MISSING key, so a null binding reached Gate::authorize as no model
    // and then `null::query()`. The row scope after the authorize is not under test here.
    $query = (new ReflectionClass(SiloQuery::class))->newInstanceWithoutConstructor();
    try {
        (new ReflectionMethod($query, 'baseQuery'))->invoke($query, Request::create('/'));
    } catch (Throwable) {
    }

    expect($authorized)->toBe(Silo::class);
});
