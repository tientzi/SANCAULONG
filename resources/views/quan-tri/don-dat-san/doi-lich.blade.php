@extends('layouts.quan-tri')

@section('tieu-de', 'Đổi lịch đơn '.$don->ma_don_code.' - Quản Trị')

@section('noi-dung')
<div class="max-w-4xl">
    @include('partials.form-doi-lich', [
        'urlQuayLai' => route('quan-tri.don-dat-san.show', $don),
        'urlXemTruoc' => route('quan-tri.don-dat-san.doi-lich.form', [$don, $chiTiet]),
        'urlXacNhan' => route('quan-tri.don-dat-san.doi-lich.xu-ly', [$don, $chiTiet]),
    ])
</div>
@endsection
