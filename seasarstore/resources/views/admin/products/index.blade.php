@extends('layouts.admin')

@section('title', 'Sản phẩm | SEASAR Admin')

@section('content')
    <div class="page-heading">
        <div><p class="admin-kicker">CATALOG / PRODUCTS</p><h1>Sản phẩm</h1><p class="page-description">Thêm, sửa và kiểm soát tồn kho sản phẩm.</p></div>
        <a class="primary-button" href="{{ route('admin.products.create') }}">Thêm sản phẩm <span>+</span></a>
    </div>

    <section class="panel">
        <form class="toolbar" method="GET" action="{{ route('admin.products.index') }}">
            <input name="search" value="{{ request('search') }}" placeholder="Tìm theo tên, thương hiệu..." aria-label="Tìm sản phẩm">
            <button class="secondary-button" type="submit">Tìm kiếm</button>
        </form>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th></th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td><div class="product-cell"><img src="{{ $product->image_url }}" alt=""><div><strong>{{ $product->product_name }}</strong><small>{{ $product->brand?->brand_name ?? 'Chưa có thương hiệu' }}</small></div></div></td>
                            <td>{{ $product->category?->category_name ?? '—' }}</td>
                            <td>{{ number_format((float) $product->selling_price, 0, ',', '.') }}đ</td>
                            <td><span class="stock {{ ($product->total_stock ?? 0) <= 5 ? 'stock-low' : '' }}">{{ $product->total_stock ?? 0 }}</span></td>
                            <td class="actions"><a href="{{ route('admin.products.edit', $product) }}">Sửa</a><form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Xóa sản phẩm này?')">@csrf @method('DELETE')<button type="submit">Xóa</button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Không tìm thấy sản phẩm.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="product-pagination-footer">
            <p class="pagination-summary">
                @if ($products->total() > 0)
                    Hiển thị <strong>{{ $products->firstItem() }}–{{ $products->lastItem() }}</strong>
                    trên <strong>{{ $products->total() }}</strong> sản phẩm
                @else
                    Không có sản phẩm để hiển thị
                @endif
            </p>

            @if ($products->hasPages())
                @php
                    $currentPage = $products->currentPage();
                    $lastPage = $products->lastPage();
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($lastPage, $currentPage + 2);
                @endphp

                <nav class="product-pagination" aria-label="Điều hướng trang sản phẩm">
                    @if ($products->onFirstPage())
                        <span class="pagination-control is-disabled" aria-disabled="true"><span aria-hidden="true">‹</span> Trước</span>
                    @else
                        <a class="pagination-control" href="{{ $products->previousPageUrl() }}" rel="prev"><span aria-hidden="true">‹</span> Trước</a>
                    @endif

                    <div class="pagination-pages">
                        @if ($startPage > 1)
                            <a class="pagination-page" href="{{ $products->url(1) }}">1</a>
                            @if ($startPage > 2)
                                <span class="pagination-ellipsis" aria-hidden="true">…</span>
                            @endif
                        @endif

                        @for ($page = $startPage; $page <= $endPage; $page++)
                            @if ($page === $currentPage)
                                <span class="pagination-page is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="pagination-page" href="{{ $products->url($page) }}">{{ $page }}</a>
                            @endif
                        @endfor

                        @if ($endPage < $lastPage)
                            @if ($endPage < $lastPage - 1)
                                <span class="pagination-ellipsis" aria-hidden="true">…</span>
                            @endif
                            <a class="pagination-page" href="{{ $products->url($lastPage) }}">{{ $lastPage }}</a>
                        @endif
                    </div>

                    @if ($products->hasMorePages())
                        <a class="pagination-control" href="{{ $products->nextPageUrl() }}" rel="next">Sau <span aria-hidden="true">›</span></a>
                    @else
                        <span class="pagination-control is-disabled" aria-disabled="true">Sau <span aria-hidden="true">›</span></span>
                    @endif
                </nav>
            @endif
        </div>
    </section>
@endsection