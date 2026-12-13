<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->longText('searchable_text')->nullable();
        });

        $normalize = static function (array $values): string {
            $text = implode(' ', array_filter(
                $values,
                static fn ($value): bool => is_string($value) && trim($value) !== ''
            ));

            return Str::ascii(Str::lower($text));
        };

        DB::table('products as p')
            ->leftJoin('categories as c', 'c.category_id', '=', 'p.category_id')
            ->leftJoin('brands as b', 'b.brand_id', '=', 'p.brand_id')
            ->leftJoin('teams as t', 't.team_id', '=', 'p.team_id')
            ->leftJoin('leagues as l', 'l.league_id', '=', 'p.league_id')
            ->select([
                'p.product_id',
                'p.product_name',
                'p.description',
                'p.player_name',
                'p.kit_type',
                'p.season',
                'c.category_name',
                'b.brand_name',
                't.team_name',
                'l.league_name',
            ])
            ->orderBy('p.product_id')
            ->chunkById(100, function ($products) use ($normalize): void {
                foreach ($products as $product) {
                    DB::table('products')
                        ->where('product_id', $product->product_id)
                        ->update([
                            'searchable_text' => $normalize([
                                $product->product_name,
                                $product->description,
                                $product->player_name,
                                $product->kit_type,
                                $product->season,
                                $product->category_name,
                                $product->brand_name,
                                $product->team_name,
                                $product->league_name,
                            ]),
                        ]);
                }
            }, 'p.product_id', 'product_id');
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('searchable_text');
        });
    }
};
