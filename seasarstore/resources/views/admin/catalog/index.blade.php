@extends('layouts.admin')

@section('title', $catalog['label'].' | SEASAR Admin')

@section('content')
    <div class="page-heading">
        <div>
            <p class="admin-kicker">CATALOG / SETTINGS</p>
            <h1>Quản lý {{ mb_strtolower($catalog['label']) }}</h1>
            <p class="page-description">Cập nhật dữ liệu dùng trong biểu mẫu sản phẩm.</p>
        </div>
    </div>

    <nav class="catalog-tabs" aria-label="Danh mục dữ liệu sản phẩm">
        @foreach (['categories' => 'Danh mục', 'brands' => 'Thương hiệu', 'sizes' => 'Kích cỡ', 'leagues' => 'Giải đấu', 'teams' => 'Đội bóng'] as $type => $label)
            <a class="{{ $catalogType === $type ? 'active' : '' }}" href="{{ route('admin.catalog.index', $type) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <section class="panel">
        <h2>Thêm {{ mb_strtolower($catalog['singular']) }}</h2>
        <form class="catalog-create-form" method="POST" action="{{ route('admin.catalog.store', $catalogType) }}">
            @csrf
            @foreach ($catalog['fields'] as $field)
                <div class="form-field">
                    <label for="new-{{ $field['name'] }}">{{ $field['label'] }}</label>
                    @if ($field['type'] === 'select')
                        <select id="new-{{ $field['name'] }}" name="{{ $field['name'] }}" @required($field['name'] === $catalog['name_field'])>
                            @if (! array_key_exists('', $field['options']))
                                <option value="">Chọn {{ mb_strtolower($field['label']) }}</option>
                            @endif
                            @foreach ($field['options'] as $value => $label)
                                <option value="{{ $value }}" @selected((string) old($field['name']) === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="new-{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] === 'url' ? 'url' : 'text' }}" value="{{ old($field['name']) }}" @required($field['name'] === $catalog['name_field']) @if ($field['name'] === $catalog['name_field']) maxlength="{{ $catalogType === 'sizes' ? 20 : 100 }}" @endif>
                    @endif
                    @error($field['name'])<small class="field-error">{{ $message }}</small>@enderror
                </div>
            @endforeach
            <button class="primary-button" type="submit">Thêm mới</button>
        </form>

        <form class="toolbar catalog-search" method="GET" action="{{ route('admin.catalog.index', $catalogType) }}">
            <input name="search" value="{{ request('search') }}" placeholder="Tìm {{ mb_strtolower($catalog['label']) }}..." aria-label="Tìm {{ mb_strtolower($catalog['label']) }}">
            <button class="secondary-button" type="submit">Tìm kiếm</button>
        </form>

        <div class="table-wrap">
            <table class="admin-table catalog-table">
                <thead><tr>@foreach ($catalog['fields'] as $field)<th>{{ $field['label'] }}</th>@endforeach<th>Thao tác</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        @php($formId = 'update-catalog-'.$catalogType.'-'.$record->getKey())
                        <tr>
                            @foreach ($catalog['fields'] as $field)
                                <td>
                                    @if ($field['type'] === 'select')
                                        <select form="{{ $formId }}" name="{{ $field['name'] }}" aria-label="{{ $field['label'] }} {{ $record->{$catalog['name_field']} }}" @required($field['name'] === $catalog['name_field'])>
                                            @foreach ($field['options'] as $value => $label)
                                                <option value="{{ $value }}" @selected((string) $record->{$field['name']} === (string) $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input form="{{ $formId }}" name="{{ $field['name'] }}" type="{{ $field['type'] === 'url' ? 'url' : 'text' }}" value="{{ $record->{$field['name']} }}" aria-label="{{ $field['label'] }} {{ $record->{$catalog['name_field']} }}" @required($field['name'] === $catalog['name_field']) @if ($field['name'] === $catalog['name_field']) maxlength="{{ $catalogType === 'sizes' ? 20 : 100 }}" @endif>
                                    @endif
                                </td>
                            @endforeach
                            <td class="actions">
                                <form id="{{ $formId }}" method="POST" action="{{ route('admin.catalog.update', [$catalogType, $record->getKey()]) }}">
                                    @csrf
                                    @method('PATCH')
                                </form>
                                <button class="catalog-save-button" type="submit" form="{{ $formId }}">Lưu</button>
                                <form method="POST" action="{{ route('admin.catalog.destroy', [$catalogType, $record->getKey()]) }}" onsubmit="return confirm('Xóa dữ liệu này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($catalog['fields']) + 1 }}" class="empty-state">Chưa có dữ liệu phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $records->links() }}</div>
    </section>
@endsection
