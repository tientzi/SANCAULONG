@extends('layouts.khach')

@section('tieu-de', 'Đổi lịch đơn '.$don->ma_don_code)

@section('noi-dung')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @include('partials.form-doi-lich', [
        'urlQuayLai' => route('don-cua-toi.show', $don),
        'urlXemTruoc' => route('don-cua-toi.doi-lich.form', [$don, $chiTiet]),
        'urlXacNhan' => route('don-cua-toi.doi-lich.xu-ly', [$don, $chiTiet]),
    ])
</div>
@endsection
