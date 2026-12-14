<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\League;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSize;
use App\Models\ProductSizeMapping;
use App\Models\SystemSetting;
use App\Models\Team;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FootballShopSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedCategories();
        $this->seedBrands();
        $this->seedLeagues();
        $this->seedTeams();
        $this->seedProductSizes();
        $this->seedProducts();
        $this->seedSystemSettings();
        $this->seedCustomersAndAccounts();
        $this->seedSampleOrder();
    }

    protected function seedCategories(): void
    {
        $categories = [
            ['category_name' => 'Áo đấu', 'description' => 'Chất liệu cao cấp, thiết kế tối ưu cho sân cỏ và sân trong.'],
            ['category_name' => 'Giày bóng đá', 'description' => 'Giày thể thao và giày đá banh có độ bám, đệm êm và bền.'],
            ['category_name' => 'Phụ kiện', 'description' => 'Balo, tất, túi, găng tay và vật phẩm hỗ trợ luyện tập.'],
            ['category_name' => 'Bóng', 'description' => 'Bóng đá chính hãng cho tập luyện và thi đấu.'],
            ['category_name' => 'Quần áo tập', 'description' => 'Áo khoác, quần dài và bộ đồ tập luyện.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['category_name' => $category['category_name']], $category);
        }
    }

    protected function seedBrands(): void
    {
        $brands = [
            ['brand_name' => 'Adidas', 'description' => 'Thương hiệu toàn cầu nổi tiếng với công nghệ bóng đá.'],
            ['brand_name' => 'Nike', 'description' => 'Thiết kế thể thao đỉnh cao dành cho vận động viên.'],
            ['brand_name' => 'Puma', 'description' => 'Phong cách mạnh mẽ, hiệu suất bền bỉ.'],
            ['brand_name' => 'New Balance', 'description' => 'Chất lượng cao và sự thoải mái tối ưu.'],
            ['brand_name' => 'Under Armour', 'description' => 'Phù hợp cho tập luyện và thi đấu chuyên nghiệp.'],
        ];

        foreach ($brands as $brand) {
            Brand::updateOrCreate(['brand_name' => $brand['brand_name']], $brand);
        }
    }

    protected function seedLeagues(): void
    {
        $leagues = [
            ['league_name' => 'Premier League', 'country' => 'England', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/en/f/f2/Premier_League_Logo.svg', 'type' => 'Câu lạc bộ'],
            ['league_name' => 'La Liga', 'country' => 'Spain', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/en/5/5c/LaLiga.svg', 'type' => 'Câu lạc bộ'],
            ['league_name' => 'Serie A', 'country' => 'Italy', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/en/0/0a/Serie_A_logo.svg', 'type' => 'Câu lạc bộ'],
            ['league_name' => 'Bundesliga', 'country' => 'Germany', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/en/d/df/Bundesliga_logo_%282017%29.svg', 'type' => 'Câu lạc bộ'],
            ['league_name' => 'UEFA Champions League', 'country' => 'Europe', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/en/2/24/UEFA_Champions_League_logo.svg', 'type' => 'Quốc tế'],
            ['league_name' => 'V.League 1', 'country' => 'Vietnam', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/commons/3/3a/V.League_1_logo.svg', 'type' => 'Câu lạc bộ'],
        ];

        foreach ($leagues as $league) {
            League::updateOrCreate(['league_name' => $league['league_name']], $league);
        }
    }

    protected function seedTeams(): void
    {
        $teams = [
            ['team_name' => 'Real Madrid', 'league_id' => League::where('league_name', 'La Liga')->value('league_id'), 'country' => 'Spain', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/en/5/56/Real_Madrid_CF.svg'],
            ['team_name' => 'Barcelona', 'league_id' => League::where('league_name', 'La Liga')->value('league_id'), 'country' => 'Spain', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/en/4/43/FC_Barcelona.svg'],
            ['team_name' => 'Manchester City', 'league_id' => League::where('league_name', 'Premier League')->value('league_id'), 'country' => 'England', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/en/e/eb/Manchester_City_FC_badge.svg'],
            ['team_name' => 'Bayern Munich', 'league_id' => League::where('league_name', 'Bundesliga')->value('league_id'), 'country' => 'Germany', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/commons/1/1b/FC_Bayern_M%C3%BCnchen_logo_%282017%29.svg'],
            ['team_name' => 'Vietnam National Team', 'league_id' => null, 'country' => 'Vietnam', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/commons/6/6a/Vietnam_national_football_team_logo.svg'],
        ];

        foreach ($teams as $team) {
            Team::updateOrCreate(['team_name' => $team['team_name']], $team);
        }
    }

    protected function seedProductSizes(): void
    {
        $sizes = [
            ['size_name' => 'S', 'size_type' => 'Clothing'],
            ['size_name' => 'M', 'size_type' => 'Clothing'],
            ['size_name' => 'L', 'size_type' => 'Clothing'],
            ['size_name' => 'XL', 'size_type' => 'Clothing'],
            ['size_name' => 'XXL', 'size_type' => 'Clothing'],
            ['size_name' => '16', 'size_type' => 'Kids'],
            ['size_name' => '18', 'size_type' => 'Kids'],
            ['size_name' => '20', 'size_type' => 'Kids'],
            ['size_name' => '22', 'size_type' => 'Kids'],
            ['size_name' => '24', 'size_type' => 'Kids'],
            ['size_name' => '39', 'size_type' => 'Shoes'],
            ['size_name' => '40', 'size_type' => 'Shoes'],
            ['size_name' => '41', 'size_type' => 'Shoes'],
            ['size_name' => '42', 'size_type' => 'Shoes'],
            ['size_name' => '43', 'size_type' => 'Shoes'],
            ['size_name' => '44', 'size_type' => 'Shoes'],
            ['size_name' => 'Free', 'size_type' => 'Free'],
        ];

        foreach ($sizes as $size) {
            ProductSize::updateOrCreate([
                'size_name' => $size['size_name'],
                'size_type' => $size['size_type'],
            ], $size);
        }
    }

    protected function seedProducts(): void
    {
        $products = [
            [
                'product_name' => 'Áo đấu Real Madrid Home 2025/26',
                'description' => 'Áo thi đấu sân nhà chính hãng, công nghệ thấm hút mồ hôi.',
                'category_id' => Category::where('category_name', 'Áo đấu')->value('category_id'),
                'brand_id' => Brand::where('brand_name', 'Adidas')->value('brand_id'),
                'league_id' => League::where('league_name', 'La Liga')->value('league_id'),
                'team_id' => Team::where('team_name', 'Real Madrid')->value('team_id'),
                'unit' => 'Cái',
                'import_price' => 520000,
                'selling_price' => 1450000,
                'discount' => 10,
                'season' => '2025/26',
                'player_name' => 'Vinícius Júnior',
                'kit_type' => 'Home',
                'version' => 'Player',
                'target_group' => 'Men',
                'status' => 'Active',
                'image_url' => 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?auto=format&fit=crop&w=900&q=80',
            ],
            [
                'product_name' => 'Áo thi đấu Barcelona Away 2025/26',
                'description' => 'Áo sân khách với tinh thần chiến đấu và độ bền cao.',
                'category_id' => Category::where('category_name', 'Áo đấu')->value('category_id'),
                'brand_id' => Brand::where('brand_name', 'Nike')->value('brand_id'),
                'league_id' => League::where('league_name', 'La Liga')->value('league_id'),
                'team_id' => Team::where('team_name', 'Barcelona')->value('team_id'),
                'unit' => 'Cái',
                'import_price' => 480000,
                'selling_price' => 1380000,
                'discount' => 12,
                'season' => '2025/26',
                'player_name' => 'Lamine Yamal',
                'kit_type' => 'Away',
                'version' => 'Player',
                'target_group' => 'Men',
                'status' => 'Active',
                'image_url' => 'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?auto=format&fit=crop&w=900&q=80',
            ],
            [
                'product_name' => 'Giày đá banh Predator Elite',
                'description' => 'Giày sân cỏ nhân tạo, bám tốt, phản hồi cao.',
                'category_id' => Category::where('category_name', 'Giày bóng đá')->value('category_id'),
                'brand_id' => Brand::where('brand_name', 'Adidas')->value('brand_id'),
                'league_id' => League::where('league_name', 'Premier League')->value('league_id'),
                'unit' => 'Đôi',
                'import_price' => 620000,
                'selling_price' => 1890000,
                'discount' => 8,
                'season' => '2025',
                'player_name' => 'Theo dõi',
                'kit_type' => null,
                'version' => 'Player',
                'target_group' => 'Men',
                'status' => 'Active',
                'image_url' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80',
            ],
            [
                'product_name' => 'Bóng đá FIFA Pro Match',
                'description' => 'Bóng đá chính hãng, bề mặt chuyên nghiệp cho thi đấu hiệu quả.',
                'category_id' => Category::where('category_name', 'Bóng')->value('category_id'),
                'brand_id' => Brand::where('brand_name', 'Nike')->value('brand_id'),
                'league_id' => League::where('league_name', 'UEFA Champions League')->value('league_id'),
                'unit' => 'Cái',
                'import_price' => 210000,
                'selling_price' => 620000,
                'discount' => 5,
                'season' => '2025',
                'player_name' => null,
                'kit_type' => null,
                'version' => 'Fan',
                'target_group' => 'Men',
                'status' => 'Active',
                'image_url' => 'https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=900&q=80',
            ],
        ];

        $clubs = [
            ['Real Madrid', 'Adidas', 'La Liga'],
            ['Barcelona', 'Nike', 'La Liga'],
            ['Manchester City', 'Puma', 'Premier League'],
            ['Bayern Munich', 'Adidas', 'Bundesliga'],
        ];
        $kitVersions = [
            ['Home', 'Authentic', 'Player', 3990000],
            ['Home', 'Replica', 'Fan', 2690000],
            ['Away', 'Authentic', 'Player', 3990000],
            ['Away', 'Replica', 'Fan', 2690000],
        ];

        foreach ($clubs as [$team, $brand, $league]) {
            foreach ($kitVersions as [$kitType, $edition, $version, $price]) {
                $products[] = [
                    'product_name' => "Áo đấu {$brand} {$team} 2025/26 {$kitType} {$edition}",
                    'description' => "Áo đấu {$team} mùa giải 2025/26 phiên bản {$edition}.",
                    'category' => 'Áo đấu',
                    'brand' => $brand,
                    'league' => $league,
                    'team' => $team,
                    'unit' => 'Cái',
                    'selling_price' => $price,
                    'discount' => $version === 'Fan' ? 5 : 0,
                    'season' => '2025/26',
                    'kit_type' => $kitType,
                    'version' => $version,
                    'target_group' => 'Men',
                ];
            }
        }

        $boots = [
            ['Adidas', 'Predator Elite Fold-Over Tongue Firm Ground', 6900000],
            ['Adidas', 'Predator League Turf', 2400000],
            ['Adidas', 'F50 Elite Firm Ground', 6500000],
            ['Adidas', 'F50 League Turf', 2200000],
            ['Adidas', 'Copa Pure 3 Elite Firm Ground', 6200000],
            ['Adidas', 'Copa Pure 3 League Turf', 2100000],
            ['Nike', 'Mercurial Vapor 16 Elite Firm Ground', 7200000],
            ['Nike', 'Mercurial Superfly 10 Elite Firm Ground', 7800000],
            ['Nike', 'Phantom GX 2 Elite Firm Ground', 6900000],
            ['Nike', 'Tiempo Legend 10 Elite Firm Ground', 6500000],
            ['Nike', 'Tiempo Legend 10 Academy Turf', 2600000],
            ['Nike', 'Phantom GX 2 Academy Turf', 2800000],
            ['Puma', 'FUTURE 8 ULTIMATE Firm Ground', 6500000],
            ['Puma', 'ULTRA 5 ULTIMATE Firm Ground', 6200000],
            ['Puma', 'KING ULTIMATE Firm Ground', 5900000],
            ['New Balance', 'Furon v8 Pro Firm Ground', 5800000],
            ['New Balance', 'Tekela v4+ Pro Firm Ground', 5800000],
            ['Under Armour', 'Magnetico Pro 4 Firm Ground', 5200000],
        ];

        foreach ($boots as [$brand, $model, $price]) {
            $products[] = [
                'product_name' => "Giày bóng đá {$brand} {$model}",
                'description' => "Giày bóng đá {$brand} dòng {$model}, phù hợp thi đấu trên mặt sân tương ứng với loại đế.",
                'category' => 'Giày bóng đá',
                'brand' => $brand,
                'unit' => 'Đôi',
                'selling_price' => $price,
                'discount' => 0,
                'target_group' => 'Men',
            ];
        }

        $balls = [
            ['Adidas', 'UEFA Champions League Pro 2025/26', 3900000],
            ['Adidas', 'UEFA Champions League League 2025/26', 950000],
            ['Adidas', 'Trionda Pro 2026 FIFA World Cup', 4200000],
            ['Adidas', 'Euro 2024 Pro', 3800000],
            ['Nike', 'Flight Soccer Ball', 4200000],
            ['Nike', 'Academy Team', 900000],
            ['Puma', 'Orbita 1 TB', 2600000],
            ['Adidas', 'Tiro Club Football', 850000],
        ];

        foreach ($balls as [$brand, $model, $price]) {
            $products[] = [
                'product_name' => "Bóng đá {$brand} {$model}",
                'description' => "Bóng đá {$brand} dòng {$model}, cỡ tiêu chuẩn dùng cho tập luyện hoặc thi đấu.",
                'category' => 'Bóng',
                'brand' => $brand,
                'unit' => 'Quả',
                'selling_price' => $price,
                'discount' => 0,
                'target_group' => 'Men',
            ];
        }

        $gear = [
            ['Phụ kiện', 'Nike', 'Mercurial Lite Shin Guards', 'Ốp bảo vệ ống đồng Nike Mercurial Lite, thiết kế gọn nhẹ khi thi đấu.', 650000, 'Bộ'],
            ['Phụ kiện', 'Adidas', 'Tiro League Shin Guards', 'Ốp bảo vệ ống đồng adidas Tiro League dành cho cầu thủ bóng đá.', 550000, 'Bộ'],
            ['Phụ kiện', 'Nike', 'Academy Team Backpack', 'Ba lô Nike Academy Team dùng đựng giày và trang phục tập luyện.', 1250000, 'Cái'],
            ['Phụ kiện', 'Adidas', 'Tiro League Duffel Bag', 'Túi thể thao adidas Tiro League có ngăn đựng đồ tập luyện.', 1450000, 'Cái'],
            ['Phụ kiện', 'Adidas', 'Predator Training Goalkeeper Gloves', 'Găng thủ môn adidas Predator dành cho tập luyện.', 950000, 'Đôi'],
            ['Phụ kiện', 'Nike', 'Grip3 Goalkeeper Gloves', 'Găng thủ môn Nike Grip3 với cấu trúc ôm bàn tay.', 2100000, 'Đôi'],
            ['Quần áo tập', 'Adidas', 'Tiro 24 Competition Training Top', 'Áo tập adidas Tiro 24 Competition dành cho buổi tập bóng đá.', 1650000, 'Cái'],
            ['Quần áo tập', 'Nike', 'Dri-FIT Academy 25 Drill Top', 'Áo tập Nike Dri-FIT Academy với chất liệu hỗ trợ thoát mồ hôi.', 1450000, 'Cái'],
        ];

        foreach ($gear as [$category, $brand, $model, $description, $price, $unit]) {
            $products[] = [
                'product_name' => "{$brand} {$model}",
                'description' => $description,
                'category' => $category,
                'brand' => $brand,
                'unit' => $unit,
                'selling_price' => $price,
                'discount' => 0,
                'target_group' => 'Men',
            ];
        }

        if (count($products) !== 54) {
            throw new \LogicException('The football shop seeder must contain four sample products and fifty catalog products.');
        }

        $categoryIds = Category::query()->pluck('category_id', 'category_name');
        $brandIds = Brand::query()->pluck('brand_id', 'brand_name');
        $leagueIds = League::query()->pluck('league_id', 'league_name');
        $teamIds = Team::query()->pluck('team_id', 'team_name');
        $sizes = ProductSize::query()->get()->keyBy('size_name');
        $imageUrls = [
            'Áo đấu' => 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?auto=format&fit=crop&w=900&q=80',
            'Giày bóng đá' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80',
            'Phụ kiện' => 'https://images.unsplash.com/photo-1553062407-98eeb0d2f491?auto=format&fit=crop&w=900&q=80',
            'Bóng' => 'https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=900&q=80',
            'Quần áo tập' => 'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?auto=format&fit=crop&w=900&q=80',
        ];

        foreach ($products as $productData) {
            $categoryName = $productData['category'] ?? Category::query()->where('category_id', $productData['category_id'])->value('category_name');
            $brandName = $productData['brand'] ?? Brand::query()->where('brand_id', $productData['brand_id'])->value('brand_name');
            $leagueName = $productData['league'] ?? null;
            $teamName = $productData['team'] ?? null;
            $categoryId = $categoryIds->get($categoryName);
            $brandId = $brandIds->get($brandName);

            if (! $categoryId || ! $brandId) {
                throw new \RuntimeException("Missing seeded category or brand for product: {$productData['product_name']}.");
            }

            $productPayload = [
                'product_name' => $productData['product_name'],
                'description' => $productData['description'],
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'league_id' => $productData['league_id'] ?? ($leagueName ? $leagueIds->get($leagueName) : null),
                'team_id' => $productData['team_id'] ?? ($teamName ? $teamIds->get($teamName) : null),
                'unit' => $productData['unit'] ?? 'Cái',
                'import_price' => $productData['import_price'] ?? round($productData['selling_price'] * 0.65),
                'selling_price' => $productData['selling_price'],
                'discount' => $productData['discount'],
                'season' => $productData['season'] ?? null,
                'player_name' => $productData['player_name'] ?? null,
                'kit_type' => $productData['kit_type'] ?? null,
                'version' => $productData['version'] ?? null,
                'target_group' => $productData['target_group'] ?? null,
                'status' => 'Active',
            ];

            if (($leagueName && ! $productPayload['league_id']) || ($teamName && ! $productPayload['team_id'])) {
                throw new \RuntimeException("Missing seeded league or team for product: {$productData['product_name']}.");
            }

            $product = Product::updateOrCreate(
                ['product_name' => $productPayload['product_name'], 'brand_id' => $brandId],
                $productPayload
            );

            ProductImage::updateOrCreate(
                ['product_id' => $product->product_id],
                ['image_url' => $productData['image_url'] ?? $imageUrls[$categoryName], 'is_main' => true]
            );

            $sizeNames = match ($categoryName) {
                'Áo đấu', 'Quần áo tập' => ['S', 'M', 'L', 'XL', 'XXL'],
                'Giày bóng đá' => ['39', '40', '41', '42', '43', '44'],
                default => ['Free'],
            };

            foreach ($sizeNames as $sizeName) {
                $size = $sizes->get($sizeName);

                if (! $size) {
                    throw new \RuntimeException("Missing seeded product size: {$sizeName}.");
                }

                ProductSizeMapping::updateOrCreate(
                    ['product_id' => $product->product_id, 'size_id' => $size->size_id],
                    ['stock_quantity' => $sizeName === 'Free' ? 25 : 12, 'is_active' => true]
                );
            }
        }
    }

    protected function seedSystemSettings(): void
    {
        SystemSetting::updateOrCreate(
            ['store_name' => 'Football Shop'],
            [
                'store_name' => 'Football Shop',
                'store_email' => 'contact@footballshop.local',
                'currency' => 'VND',
                'shipping_fee' => 30000,
            ]
        );
    }

    protected function seedCustomersAndAccounts(): void
    {
        Customer::updateOrCreate(
            ['email' => 'customer@example.com'],
            [
                'full_name' => 'Nguyễn Văn A',
                'address' => '123 Đường Láng, Hà Nội',
                'phone' => '0901234567',
                'email' => 'customer@example.com',
                'password' => Hash::make('password123'),
                'status' => true,
            ]
        );

        Account::updateOrCreate(
            ['username' => 'admin'],
            [
                'username' => 'admin',
                'full_name' => 'SEASAR Admin',
                'password' => Hash::make('password123'),
                'email' => 'admin@footballshop.local',
                'phone' => '0912345678',
                'status' => true,
                'is_super_admin' => true,
            ]
        );
    }

    protected function seedSampleOrder(): void
    {
        $customer = Customer::first();
        $product = Product::first();
        $size = ProductSize::where('size_name', 'M')->first();

        if (! $customer || ! $product || ! $size) {
            return;
        }

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_id' => $customer->customer_id,
            'status' => 'Pending',
            'receiver_name' => $customer->full_name,
            'receiver_phone' => $customer->phone,
            'shipping_address' => $customer->address,
            'payment_method' => 'COD',
            'note' => 'Giao hàng trong ngày',
            'shipping_fee' => 30000,
            'discount_amount' => 0,
            'total_price' => $product->selling_price + 30000,
        ]);

        OrderDetail::create([
            'order_id' => $order->order_id,
            'product_id' => $product->product_id,
            'size_id' => $size->size_id,
            'quantity' => 1,
            'unit_price' => $product->selling_price,
            'discount' => $product->discount,
            'subtotal' => $product->selling_price - ($product->selling_price * $product->discount / 100),
        ]);
    }
}
