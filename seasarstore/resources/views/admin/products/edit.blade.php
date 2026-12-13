@extends('layouts.admin')

@section('title', 'Sửa sản phẩm | SEASAR Admin')

@section('content')
    <div class="page-heading"><div><p class="admin-kicker">CATALOG / EDIT</p><h1>Sửa sản phẩm</h1></div><a class="back-link" href="{{ route('admin.products.index') }}">← Quay lại</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">@csrf @method('PUT') @include('admin.products._form', ['product' => $product])<div class="form-actions"><a class="secondary-button" href="{{ route('admin.products.index') }}">Hủy</a><button class="primary-button" type="submit">Cập nhật <span>↗</span></button></div></form></section>
@endsection