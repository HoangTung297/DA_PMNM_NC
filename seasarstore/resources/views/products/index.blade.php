@extends('layouts.store')

@section('title', 'Sản phẩm | SEASAR')

@section('content')
    <section class="catalog-intro shell">
        <p class="eyebrow eyebrow-blue"><span></span> SEASAR FOOTBALL SUPPLY</p>
        <h1>Tất cả <em>sản phẩm.</em></h1>
        <p>Khám phá đầy đủ áo đấu, giày và phụ kiện bóng đá. Lọc theo danh mục, thương hiệu hoặc mức giá để tìm món đồ phù hợp.</p>
    </section>

    @include('products._catalog', [
        'catalogRoute' => 'products.index',
        'catalogKicker' => 'BỘ SƯU TẬP SEASAR',
        'catalogTitle' => 'Chọn đồ cho',
        'catalogTitleAccent' => 'trận tới.',
    ])
@endsection
