<div class="form-grid">
    @php
        $stockBySize = $product?->sizeMappings?->keyBy('size_id') ?? collect();
        $sizeGroups = $sizes->groupBy('size_type');
        $selectedCategoryId = old('category_id', $product?->category_id);
        $selectedCategory = $categories->firstWhere('category_id', $selectedCategoryId);
        $visibleSizeTypes = $selectedCategory?->sizeTypes() ?? [];
    @endphp
    <div class="form-field form-field-wide"><label for="product_name">Tên sản phẩm</label><input id="product_name" name="product_name" value="{{ old('product_name', $product?->product_name ?? '') }}" required>@error('product_name')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field form-field-wide"><label for="description">Mô tả</label><textarea id="description" name="description" rows="4">{{ old('description', $product?->description ?? '') }}</textarea>@error('description')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field"><label for="category_id">Danh mục</label><select id="category_id" name="category_id" required><option value="" data-size-types="[]">Chọn danh mục</option>@foreach ($categories as $category)<option value="{{ $category->category_id }}" data-size-types='@json($category->sizeTypes())' @selected((string) old('category_id', $product?->category_id) === (string) $category->category_id)>{{ $category->category_name }}</option>@endforeach</select>@error('category_id')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field"><label for="brand_id">Thương hiệu</label><select id="brand_id" name="brand_id" required><option value="">Chọn thương hiệu</option>@foreach ($brands as $brand)<option value="{{ $brand->brand_id }}" @selected((string) old('brand_id', $product?->brand_id) === (string) $brand->brand_id)>{{ $brand->brand_name }}</option>@endforeach</select>@error('brand_id')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field"><label for="league_id">Giải đấu</label><select id="league_id" name="league_id"><option value="">Không chọn</option>@foreach ($leagues as $league)<option value="{{ $league->league_id }}" @selected((string) old('league_id', $product?->league_id) === (string) $league->league_id)>{{ $league->league_name }}</option>@endforeach</select></div>
    <div class="form-field"><label for="team_id">Đội bóng</label><select id="team_id" name="team_id"><option value="">Không chọn</option>@foreach ($teams as $team)<option value="{{ $team->team_id }}" @selected((string) old('team_id', $product?->team_id) === (string) $team->team_id)>{{ $team->team_name }}</option>@endforeach</select></div>
    <div class="form-field"><label for="selling_price">Giá bán (VNĐ)</label><input id="selling_price" name="selling_price" type="number" min="0" step="1000" value="{{ old('selling_price', $product?->selling_price ?? 0) }}" required>@error('selling_price')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field"><label for="import_price">Giá nhập (VNĐ)</label><input id="import_price" name="import_price" type="number" min="0" step="1000" value="{{ old('import_price', $product?->import_price ?? '') }}"></div>
    <div class="form-field"><label for="discount">Giảm giá (%)</label><input id="discount" name="discount" type="number" min="0" max="100" step="0.01" value="{{ old('discount', $product?->discount ?? 0) }}" required></div>
    <div class="form-field"><label for="unit">Đơn vị</label><input id="unit" name="unit" value="{{ old('unit', $product?->unit ?? 'Cái') }}" required></div>
    <div class="form-field"><label for="season">Mùa giải</label><input id="season" name="season" value="{{ old('season', $product?->season ?? '') }}"></div>
    <div class="form-field"><label for="player_name">Tên cầu thủ</label><input id="player_name" name="player_name" value="{{ old('player_name', $product?->player_name ?? '') }}"></div>
    <div class="form-field"><label for="kit_type">Loại áo</label><input id="kit_type" name="kit_type" value="{{ old('kit_type', $product?->kit_type ?? '') }}"></div>
    <div class="form-field"><label for="version">Phiên bản</label><input id="version" name="version" value="{{ old('version', $product?->version ?? '') }}"></div>
    <div class="form-field"><label for="target_group">Đối tượng</label><input id="target_group" name="target_group" value="{{ old('target_group', $product?->target_group ?? '') }}"></div>
    <div class="form-field"><label for="status">Trạng thái</label><select id="status" name="status" required><option value="Active" @selected(old('status', $product?->status ?? 'Active') === 'Active')>Đang bán</option><option value="Inactive" @selected(old('status', $product?->status ?? 'Active') === 'Inactive')>Ngừng bán</option></select></div>
    <div class="form-field form-field-wide">
        <label>Tồn kho theo kích thước</label>
        <p class="form-help" data-size-help>Chọn danh mục để hiển thị nhóm kích thước phù hợp.</p>
        <div class="size-stock-groups" data-size-stock-groups>
            @foreach (['Clothing' => 'Size quần áo', 'Kids' => 'Size trẻ em', 'Shoes' => 'Size giày', 'Free' => 'Size tự do'] as $sizeType => $groupLabel)
                @if ($sizeGroups->has($sizeType))
                    <section class="size-stock-group" data-size-group="{{ $sizeType }}" @if (! in_array($sizeType, $visibleSizeTypes, true)) hidden @endif>
                        <h3>{{ $groupLabel }}</h3>
                        <div class="form-grid">
                            @foreach ($sizeGroups->get($sizeType) as $size)
                                <div class="form-field">
                                    <label for="stock-{{ $size->size_id }}">{{ $size->size_name }}</label>
                                    <input
                                        id="stock-{{ $size->size_id }}"
                                        name="stock[{{ $size->size_id }}]"
                                        type="number"
                                        min="0"
                                        value="{{ old('stock.' . $size->size_id, $stockBySize->get($size->size_id)?->stock_quantity ?? '') }}"
                                        @disabled(! in_array($sizeType, $visibleSizeTypes, true))
                                    >
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
        @error('stock')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field form-field-wide"><label for="image">Tải ảnh từ máy tính</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif"><small class="form-help">Chọn JPG, PNG, WEBP hoặc GIF, tối đa 5MB. Ảnh được lưu trong storage và đường dẫn nằm ở bảng product_images.</small>@error('image')<small class="field-error">{{ $message }}</small>@enderror</div>
    <div class="form-field form-field-wide"><label for="image_url">Hoặc nhập URL/đường dẫn ảnh</label><input id="image_url" name="image_url" value="{{ old('image_url', $product?->mainImage?->getRawOriginal('image_url') ?? '') }}" placeholder="https://... hoặc /images/ao-dau.jpg"><small class="form-help">Ảnh tải lên được ưu tiên nếu chọn đồng thời file và URL.</small>@error('image_url')<small class="field-error">{{ $message }}</small>@enderror</div>
</div>