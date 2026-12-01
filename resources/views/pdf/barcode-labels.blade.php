{{-- 50×30 mm product barcode stickers (mPDF), one per page ($labels): name, option, barcode, number, price. --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<style>
    body { font-family: {{ $fontFamily ?? 'xbriyaz' }}, xbriyaz, dejavusans; color: #000; font-size: 7pt; }
    .name { font-size: 7.5pt; font-weight: bold; text-align: center; line-height: 1.15; height: 6.4mm; overflow: hidden; }
    .option { font-size: 6.5pt; text-align: center; }
    .code { text-align: center; margin-top: 0.6mm; }
    .num { font-family: dejavusans; font-size: 7pt; text-align: center; letter-spacing: 0.4pt; }
    .price { font-family: dejavusans; font-size: 9pt; font-weight: bold; text-align: center; margin-top: 0.4mm; }
</style>
</head>
<body>
@foreach ($labels as $i => $label)
@if ($i > 0)<pagebreak />@endif
<div class="name">{{ \Illuminate\Support\Str::limit($label['name'], 60) }}</div>
@if ($label['option'])<div class="option">{{ \Illuminate\Support\Str::limit($label['option'], 40) }}</div>@endif
<div class="code"><barcode code="{{ $label['code'] }}" type="{{ $label['type'] }}" size="{{ $label['size'] }}" height="{{ $label['height'] }}" /></div>
@if ($label['show_number'])<div class="num"><bdo dir="ltr">{{ $label['code'] }}</bdo></div>@endif
<div class="price"><bdo dir="ltr">{{ $label['price'] }}</bdo></div>
@endforeach
</body>
</html>
