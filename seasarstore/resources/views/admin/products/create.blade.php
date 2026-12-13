@extends('layouts.admin')

@section('title', 'Thêm sản phẩm | SEASAR Admin')

@section('content')
    <div class="page-heading"><div><p class="admin-kicker">CATALOG / NEW</p><h1>Thêm sản phẩm</h1></div><a class="back-link" href="{{ route('admin.products.index') }}">← Quay lại</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">@csrf @include('admin.products._form')<div class="form-actions"><a class="secondary-button" href="{{ route('admin.products.index') }}">Hủy</a><button class="primary-button" type="submit">Lưu sản phẩm <span>↗</span></button></div></form></section>
@endsection