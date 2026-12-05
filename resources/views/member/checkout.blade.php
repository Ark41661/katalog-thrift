<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - {{ $storeName }}</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;background:#f5f5f5;color:#1a1a1a}
        .header{background:#fff;border-bottom:1px solid #e5e5e5;position:sticky;top:0;z-index:100}
        .h-inner{max-width:1100px;margin:0 auto;display:flex;align-items:center;height:56px;padding:0 16px}
        .h-brand{font-size:16px;font-weight:800;letter-spacing:1px;text-decoration:none;color:#1a1a1a}
        .h-nav{margin-left:auto;display:flex;gap:12px}
        .h-nav a{font-size:13px;font-weight:600;color:#666;text-decoration:none}
        .h-nav a:hover{color:#dc2626}
        .container{max-width:1100px;margin:16px auto;padding:0 16px;display:grid;grid-template-columns:1fr 360px;gap:16px;align-items:start}
        @media(max-width:860px){.container{grid-template-columns:1fr}}
        .main-panel,.side-panel{display:flex;flex-direction:column;gap:14px}
        .card{background:#fff;border:1px solid #e5e5e5;border-radius:10px;padding:18px}
        .card-title{font-size:14px;font-weight:800;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #f0f0f0;display:flex;align-items:center;gap:6px}
        .card-title .step{background:#dc2626;color:#fff;width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;margin-right:4px}
        label{display:block;font-size:12px;font-weight:700;color:#444;margin-bottom:4px;margin-top:10px}
        label:first-of-type{margin-top:0}
        input[type=text],input[type=tel],input[type=number],textarea,select{width:100%;padding:9px 12px;border:1px solid #d9d9d9;border-radius:7px;font-size:14px;font-family:inherit;background:#fff;color:#1a1a1a;transition:border .15s,box-shadow .15s}
        input:focus,textarea:focus,select:focus{outline:0;border-color:#dc2626;box-shadow:0 0 0 2px rgba(220,38,38,.12)}
        textarea{resize:vertical;min-height:65px}
        .row2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .btn{display:flex;align-items:center;justify-content:center;gap:6px;padding:12px 24px;border-radius:8px;font-size:14px;font-weight:700;border:0;cursor:pointer;width:100%;transition:all .15s}
        .btn-primary{background:#dc2626;color:#fff}
        .btn-primary:hover{background:#b91c1c}
        .btn-primary:disabled{opacity:.5;cursor:not-allowed}
        .item{display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #f0f0f0;font-size:13px}
        .item:last-child{border-bottom:0;padding-bottom:0}
        .item img{width:50px;height:63px;object-fit:cover;border-radius:6px;flex-shrink:0}
        .item .i-info{flex:1;min-width:0}
        .item .i-name{font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .item .i-meta{color:#888;font-size:11px;margin-top:2px}
        .item .i-price{font-weight:700;color:#dc2626;white-space:nowrap}
        .s-row{display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:#555}
        .s-row.s-total{font-size:16px;font-weight:900;color:#1a1a1a;border-top:1px solid #e5e5e5;padding-top:10px;margin-top:10px}
        .addr-card{display:flex;gap:10px;padding:11px 13px;border:1.5px solid #e5e5e5;border-radius:8px;cursor:pointer;font-size:13px;transition:all .12s;background:#fafafa;margin-bottom:6px}
        .addr-card.selected{border-color:#dc2626;background:#fff}
        .addr-card .ac-radio{width:16px;height:16px;border:2px solid #ccc;border-radius:50%;flex-shrink:0;margin-top:2px;display:flex;align-items:center;justify-content:center}
        .addr-card.selected .ac-radio{border-color:#dc2626}
        .addr-card.selected .ac-radio::after{content:'';width:8px;height:8px;background:#dc2626;border-radius:50%}
        .addr-card .ac-name{font-weight:700;font-size:13px}
        .addr-card .ac-detail{color:#777;font-size:11px;margin-top:1px}
        .payment-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
        .pay-card{display:flex;align-items:center;gap:10px;padding:12px;border:1.5px solid #e5e5e5;border-radius:8px;cursor:pointer;font-size:13px;transition:all .12s;background:#fafafa}
        .pay-card.selected{border-color:#dc2626;background:#fff}
        .pay-card .pc-icon{font-size:22px}
        .pay-card .pc-label{font-weight:700;font-size:13px}
        .pay-card .pc-desc{font-size:10px;color:#888}
        .pay-card.disabled{opacity:.5;cursor:not-allowed}
        .info-box{padding:11px 13px;border-radius:8px;font-size:12px;line-height:1.6;margin-top:8px}
        .info-box.info{background:#f0f7ff;border:1px solid #cce5ff;color:#004085}
        .info-box.success{background:#e8f5e9;border:1px solid #c8e6c9;color:#2e7d32}
        .info-box.warn{background:#fff8e1;border:1px solid #ffe082;color:#795548}
        .zone-tag{display:inline-block;padding:3px 7px;border-radius:4px;font-size:10px;font-weight:700}
        .zone-tag.pusat{background:#e8f5e9;color:#2e7d32}
        .zone-tag.jabodetabek{background:#e3f2fd;color:#1565c0}
        .zone-tag.jawa{background:#fff8e1;color:#f57f17}
        .zone-tag.luar_pulau{background:#fbe9e7;color:#bf360c}
        .cod-badge{display:inline-block;padding:2px 7px;border-radius:4px;font-size:10px;font-weight:700;margin-left:4px}
        .cod-badge.available{background:#e8f5e9;color:#2e7d32}
        .cod-badge.unavailable{background:#fbe9e7;color:#bf360c}
        .map-wrap{border-radius:7px;overflow:hidden;border:1px solid #e5e5e5;margin-top:8px}
        #map{height:240px}
        .search-bar{display:flex;gap:6px;margin-bottom:6px;position:relative}
        .search-bar input{flex:1}
        .search-bar button{padding:9px 14px;border:1px solid #d9d9d9;border-radius:7px;background:#f5f5f5;font-weight:700;font-size:13px;cursor:pointer;white-space:nowrap}
        .search-bar button:hover{background:#e5e5e5}
        .sg-box{position:absolute;top:100%;left:0;right:80px;background:#fff;border:1px solid #e5e5e5;border-radius:7px;box-shadow:0 4px 12px rgba(0,0,0,.1);z-index:999;max-height:200px;overflow-y:auto;display:none}
        .sg-item{padding:10px 12px;font-size:12px;border-bottom:1px solid #f0f0f0;cursor:pointer}
        .sg-item:hover{background:#f9f9f9}
        .loc-result{background:#e8f5e9;border:1px solid #c8e6c9;border-radius:7px;padding:8px 11px;font-size:12px;color:#2e7d32;margin-top:6px;display:none}
        .bank-card{border:1px solid #e5e5e5;border-radius:8px;padding:14px;margin-top:8px;background:#fafafa}
        .bank-card .bc-row{display:flex;justify-content:space-between;padding:3px 0;font-size:13px}
        .bank-card .bc-row .bc-lb{color:#888}
        .courier-opt{margin-top:6px}
        .courier-opt label{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1.5px solid #e5e5e5;border-radius:8px;cursor:pointer;font-size:13px;margin-top:0;font-weight:400;color:#1a1a1a}
        .courier-opt label.selected{border-color:#dc2626}
        .courier-opt input[type=radio]{accent-color:#dc2626;width:15px;height:15px;flex-shrink:0}
        .courier-opt .co-name{font-weight:700}
        .courier-opt .co-desc{font-size:11px;color:#888}
        .hidden{display:none!important}
        .flex{display:flex;align-items:center;gap:6px;margin-top:6px}
        .exp-field{margin-top:8px;padding:10px;background:#fafafa;border-radius:7px;border:1px solid #e5e5e5}
        .exp-field label{margin-top:0;margin-bottom:8px;}
        .srv-label{display:block;padding:10px;border:1px solid #e5e5e5;border-radius:7px;margin-bottom:6px;cursor:pointer;background:#fff;font-size:13px;margin-top:0}
        .srv-label:hover{border-color:#ccc}
        .srv-label.selected{border-color:#dc2626;background:#fef2f2}
        .srv-row{display:flex;justify-content:space-between;align-items:center}
        .dist-display{font-size:13px;font-weight:700;color:#dc2626;margin-top:4px}
        .load{display:none;font-size:12px;color:#888;margin-top:6px}
        .sticky-total{display:none}@media(max-width:860px){.sticky-total{display:flex;position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid #e5e5e5;padding:10px 16px;z-index:200;align-items:center;justify-content:space-between;gap:10px}.sticky-total .st-val{font-size:16px;font-weight:900}.sticky-total .btn{width:auto;padding:10px 20px;font-size:13px}body{padding-bottom:60px}}
    </style>
    @include('partials.editorial-theme-bridge')
</head>
<body>
<div class="header">
    <div class="h-inner">
        <a href="{{ route('catalog.index') }}" class="h-brand">{{ $storeName }}</a>
        <nav class="h-nav">
            <a href="{{ route('cart.index') }}">← Kembali</a>
        </nav>
    </div>
</div>

<div class="container">

{{-- MAIN --}}
<div class="main-panel">

@if(session('error'))
    <div style="background:#fef2f2;color:#991b1b;padding:12px 14px;border-radius:8px;font-size:13px;border:1px solid #fecaca">{{ session('error') }}</div>
@endif

<form method="POST" action="{{ route('checkout.store') }}" id="co-form">
@csrf

{{-- 1. ALAMAT --}}
<div class="card">
    <div class="card-title"><span class="step">1</span> Alamat Pengiriman</div>

    {{-- Saved addresses --}}
    @if($addresses->isNotEmpty())
        @foreach($addresses as $addr)
        <div class="addr-card {{ $loop->first ? 'selected' : '' }}" onclick="pickAddr(this, {{ $addr->id }})">
            <div class="ac-radio"></div>
            <div>
                <div class="ac-name">{{ $addr->label }} · {{ $addr->recipient }}</div>
                <div class="ac-detail">{{ $addr->street }}, {{ $addr->city }}, {{ $addr->province }} {{ $addr->postal_code }} · {{ $addr->phone }}</div>
            </div>
        </div>
        @endforeach
    @endif

    {{-- Cari lokasi --}}
    <label>Pilih Lokasi Pengiriman (Otomatis Isi Alamat)</label>
    <div class="search-bar">
        <input type="text" id="map-search" placeholder="Ketik nama jalan / daerah..." oninput="suggestMap()" onkeydown="if(event.key==='Enter'){event.preventDefault();searchMap()}">
        <button type="button" onclick="searchMap()">Cari</button>
        <div class="sg-box" id="sg-box"></div>
    </div>
    <div class="map-wrap"><div id="map"></div></div>

    <input type="hidden" name="delivery_lat" id="f-lat">
    <input type="hidden" name="delivery_lng" id="f-lng">
    <div class="loc-result" id="loc-result">✅ Lokasi dipilih</div>

    {{-- Form --}}
    <label>Nama Penerima</label>
    <input type="text" name="recipient" id="f-recipient" value="{{ old('recipient', $addresses->first()?->recipient ?? auth()->user()->name) }}" required>
    
    <label>No. HP</label>
    <input type="tel" name="phone" value="{{ old('phone', $addresses->first()?->phone ?? auth()->user()->phone) }}" required>

    <div id="manual-address-group">
        <div class="row2">
            <div><label>Kode Pos</label><input type="text" name="postal_code" id="f-postal" value="{{ old('postal_code', $addresses->first()?->postal_code ?? '') }}" required></div>
            <div><label>Provinsi</label><input type="text" name="province" id="f-province" value="{{ old('province', $addresses->first()?->province ?? '') }}" required></div>
        </div>

        <label>Alamat Lengkap</label>
        <textarea name="address" id="f-address" required>{{ old('address', $addresses->first()?->street ?? '') }}</textarea>

        <label>Kota (Penting untuk Ongkir)</label>
        <input type="text" name="city" id="f-city" value="{{ old('city', $addresses->first()?->city ?? '') }}" required onchange="onCityChange()">
    </div>

    <label>Catatan (opsional)</label>
    <textarea name="notes" placeholder="Catatan untuk penjual...">{{ old('notes') }}</textarea>
</div>

{{-- 2. PENGIRIMAN --}}
<div class="card">
    <div class="card-title"><span class="step">2</span> Pengiriman</div>

    <div class="info-box info" id="zone-box">
        <div><strong>📍 Zona & Jarak</strong></div>
        <div id="zone-text">Pilih lokasi di peta untuk cek ongkir.</div>
    </div>
    <div class="load" id="load">🔄 Mengecek...</div>

    <div class="courier-opt">
        <label id="l-toko" class="selected">
            <input type="radio" name="courier_type" value="toko" checked onchange="toggleCourier()">
            <div><div class="co-name">🏍 Kurir Toko</div><div class="co-desc">Armada motor — dihitung per km</div></div>
        </label>
        <label id="l-ekspedisi">
            <input type="radio" name="courier_type" value="ekspedisi" onchange="toggleCourier()">
            <div><div class="co-name">🚚 Ekspedisi</div><div class="co-desc">JNE / J&T / SiCepat — untuk jarak jauh</div></div>
        </label>
    </div>

    <div id="toko-section">
        <div class="dist-display" id="dist-text">—</div>
        <input type="hidden" name="distance_km" id="f-dist" value="0">
        <div style="background:#fafafa;border:1px solid #e5e5e5;border-radius:7px;padding:10px;margin-top:6px;font-size:12px;color:#888;line-height:1.6;">
            🏍 Tarif: 0–4 km Rp5.000–12.000, km berikut Rp2.500–3.000<br>
            <span style="font-size:16px;font-weight:900;color:#dc2626;" id="shipping-cost">Rp 0</span>
        </div>
    </div>

    <div id="exp-section" class="hidden">
        <div class="exp-field">
            <label>Layanan Ekspedisi (RajaOngkir)</label>
            <div id="exp-services-container">
                <div style="font-size:12px;color:#888;">Silakan tentukan lokasi / kota Anda terlebih dahulu.</div>
            </div>
            
            <input type="hidden" name="expedition_courier" id="f-exp-courier">
            <input type="hidden" name="expedition_service" id="f-exp-service">
            <input type="hidden" name="expedition_etd" id="f-exp-etd">
            <input type="hidden" name="expedition_cost" id="exp-cost" value="0">
        </div>
    </div>
</div>

{{-- 3. PEMBAYARAN --}}
<div class="card">
    <div class="card-title"><span class="step">3</span> Pembayaran</div>

    <div class="payment-grid">
        <div class="pay-card selected" onclick="payMethod('transfer')">
            <div class="pc-icon">🏦</div>
            <div><div class="pc-label">Transfer Bank</div><div class="pc-desc">BCA / Mandiri / BRI</div></div>
            <input type="radio" name="payment_method" value="transfer" checked style="display:none">
        </div>
        <div class="pay-card" id="pay-cod" onclick="payMethod('cod')">
            <div class="pc-icon">💵</div>
            <div><div class="pc-label">COD</div><div class="pc-desc">Bayar pas sampai</div></div>
            <input type="radio" name="payment_method" value="cod" style="display:none">
        </div>
    </div>

    <div id="bank-info" class="bank-card">
        <div class="bc-row"><span class="bc-lb">Bank</span><strong>BCA</strong></div>
        <div class="bc-row"><span class="bc-lb">No. Rekening</span><strong style="font-size:16px;letter-spacing:2px;">1234567890</strong></div>
        <div class="bc-row"><span class="bc-lb">a.n.</span><strong>Katalog Thrift</strong></div>
        <div style="margin-top:8px;font-size:11px;color:#aaa;border-top:1px solid #e5e5e5;padding-top:8px;">Konfirmasi via WhatsApp setelah transfer</div>
    </div>

    <div id="cod-info" class="bank-card" style="display:none;border-color:#c8e6c9;">
        <div style="font-weight:700;color:#2e7d32;">💵 Bayar di Tempat (COD)</div>
        <div style="font-size:12px;color:#666;margin-top:2px;">Bayar tunai saat kurir tiba. Hanya untuk jarak ≤20 km dari toko.</div>
    </div>
</div>

<button type="submit" class="btn btn-primary" id="submit-btn">Buat Pesanan</button>
</form>
</div>

{{-- SIDE --}}
<div class="side-panel">
    <div class="card">
        <div class="card-title">🛒 Ringkasan</div>
        @foreach($cartItems as $item)
        @php $p = $item->product; $price = $item->variant?->price ?? $p->price; @endphp
        <div class="item">
            <img src="{{ $p->image_url }}" alt="">
            <div class="i-info">
                <div class="i-name">{{ $p->name }}</div>
                <div class="i-meta">{{ $item->variant?->size ?? $p->size }} × {{ $item->quantity }}</div>
            </div>
            <div class="i-price">Rp{{ number_format($price * $item->quantity,0,',','.') }}</div>
        </div>
        @endforeach

        <div class="s-row"><span>Subtotal</span><span>Rp{{ number_format($subtotal,0,',','.') }}</span></div>
        <div class="s-row" id="s-ship"><span>Ongkos Kirim</span><span id="d-ship">Rp0</span></div>
        <div class="s-row hidden" id="s-exp"><span>Ongkos Ekspedisi</span><span id="d-exp">Rp0</span></div>
        <div class="s-row s-total"><span>Total</span><span id="d-total">Rp{{ number_format($subtotal,0,',','.') }}</span></div>
    </div>
</div>

{{-- Mobile sticky total --}}
<div class="sticky-total">
    <div><div style="font-size:11px;color:#888">Total</div><div class="st-val" id="st-total">Rp{{ number_format($subtotal,0,',','.') }}</div></div>
    <button class="btn btn-primary" onclick="document.getElementById('co-form').submit()">Buat Pesanan</button>
</div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const subtotal = {{ $subtotal }};
const slat = {{ $storeLat }}, slng = {{ $storeLng }};
let map, marker, storeMarker, lastCity = '', sgTimeout;

function initMap(){
    map = L.map('map').setView([slat,slng], 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution:'© OSM', maxZoom:19}).addTo(map);
    storeMarker = L.marker([slat,slng], {icon:L.divIcon({className:'',html:'🏪',iconSize:[22,22],iconAnchor:[11,11]})}).addTo(map).bindTooltip('Toko',{permanent:true,direction:'top'});
    map.on('click', e => { placeMarker(e.latlng.lat, e.latlng.lng); revGeo(e.latlng.lat,e.latlng.lng); });
    
    document.addEventListener('click', e => {
        if(!e.target.closest('.search-bar')) document.getElementById('sg-box').style.display='none';
    });
}

function placeMarker(lat,lng){
    if(marker) marker.setLatLng([lat,lng]); else { marker = L.marker([lat,lng],{draggable:true}).addTo(map); marker.on('dragend',()=>{const p=marker.getLatLng();revGeo(p.lat,p.lng);}); }
    document.getElementById('f-lat').value=lat; document.getElementById('f-lng').value=lng;
    document.getElementById('loc-result').style.display='block';
    document.getElementById('manual-address-group').style.display='none';
    map.setView([lat,lng],Math.max(13,map.getZoom()));
}

function suggestMap(){
    const q = document.getElementById('map-search').value.trim();
    const bx = document.getElementById('sg-box');
    if(!q || q.length < 3) { bx.style.display='none'; return; }
    
    clearTimeout(sgTimeout);
    sgTimeout = setTimeout(() => {
        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&countrycodes=id&limit=5`)
        .then(r=>r.json()).then(data=>{
            if(data.length){
                bx.innerHTML = data.map(d => `<div class="sg-item" onclick="selSg(${d.lat},${d.lon})">${d.display_name}</div>`).join('');
                bx.style.display='block';
            }else{
                bx.style.display='none';
            }
        });
    }, 500);
}

function selSg(lat, lng){
    document.getElementById('sg-box').style.display='none';
    placeMarker(lat, lng);
    revGeo(lat, lng);
}

function searchMap(){
    const q = document.getElementById('map-search').value.trim(); if(!q) return;
    document.getElementById('load').style.display='block';
    fetch('{{ route("checkout.search-location") }}', {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({q})})
    .then(r=>r.json()).then(d=>{document.getElementById('load').style.display='none'; if(d.lat&&d.lng){placeMarker(d.lat,d.lng);revGeo(d.lat,d.lng);} else alert('Lokasi tidak ditemukan');})
    .catch(()=>{document.getElementById('load').style.display='none'; alert('Gagal mencari');});
}

function revGeo(lat,lng){
    document.getElementById('load').style.display='block';
    fetch('{{ route("checkout.reverse-geocode") }}', {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({lat,lng})})
    .then(r=>r.json()).then(d=>{document.getElementById('load').style.display='none';if(d.city)document.getElementById('f-city').value=d.city; if(d.province)document.getElementById('f-province').value=d.province; if(d.postal_code)document.getElementById('f-postal').value=d.postal_code; if(d.display_name)document.getElementById('f-address').value=d.display_name; if(d.city){document.getElementById('loc-result').textContent='✅ '+d.display_name;onCityChange();}})
    .catch(()=>{document.getElementById('load').style.display='none';});
}

function onCityChange(){
    const city = document.getElementById('f-city').value.trim(); if(!city||city===lastCity) return; lastCity=city;
    document.getElementById('load').style.display='block';
    document.getElementById('zone-text').textContent='Mengecek...'; document.getElementById('dist-text').textContent='Menghitung...';
    
    // Check Zone & Toko Distance
    fetch('{{ route("checkout.check-zone") }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({city})})
    .then(r=>r.json()).then(d=>{
        const z=d.zone||{},zn=z.zone||'',lb=z.label||'',km=d.distance_km||0,dr=d.duration||'',codAv=d.cod_available;
        const zt=document.getElementById('zone-text');
        let html='<span class="zone-tag '+zn+'">'+lb+'</span>';
        html+=' · <strong>'+km+' km</strong>'+(dr?' ('+dr+')':'');
        html+=' · '+(codAv?'<span class="cod-badge available">✅ COD</span>':'<span class="cod-badge unavailable">❌ COD</span>');
        zt.innerHTML=html;
        document.getElementById('dist-text').textContent='🏍 '+km+' km'+(dr?' ('+dr+')':'');
        document.getElementById('f-dist').value=km;

        // courier visibility
        document.getElementById('l-toko').style.display=(zn==='pusat'||zn==='jabodetabek')?'flex':'none';
        document.getElementById('l-ekspedisi').style.display=(zn==='jawa'||zn==='luar_pulau'||zn==='jabodetabek')?'flex':'none';
        if(zn==='jawa'||zn==='luar_pulau'){document.querySelector('#l-ekspedisi input').checked=true;toggleCourier();}
        else if(zn==='pusat'){document.querySelector('#l-toko input').checked=true;toggleCourier();}

        // cod availability
        const pc=document.getElementById('pay-cod');
        if(codAv){pc.classList.remove('disabled');}else{pc.classList.add('disabled');if(document.querySelector('input[name="payment_method"][value="cod"]').checked)payMethod('transfer');}
        calcTotal();
    }).catch(()=>{document.getElementById('zone-text').textContent='Gagal cek lokasi';});

    // Cek Ongkir Ekspedisi (RajaOngkir)
    const ec = document.getElementById('exp-services-container');
    ec.innerHTML = '<div style="font-size:12px;color:#888;">Mencari layanan RajaOngkir...</div>';
    
    fetch('{{ route("checkout.check-shipping-cost") }}', {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({city})})
    .then(r=>r.json()).then(res=>{
        document.getElementById('load').style.display='none';
        if(!res.success || !res.services || res.services.length === 0){
            ec.innerHTML = '<div style="font-size:12px;color:#dc2626;">Gagal memuat layanan ekspedisi atau kota tidak didukung.</div>';
            return;
        }
        let html = '';
        res.services.forEach((s, idx) => {
            html += `
            <label class="srv-label ${idx===0?'selected':''}" onclick="selExp(this, ${s.cost}, '${s.courier}', '${s.service}', '${s.etd}')">
                <div class="srv-row">
                    <div>
                        <div style="font-weight:700;text-transform:uppercase;">${s.courier_name} - ${s.service}</div>
                        <div style="font-size:11px;color:#666;">Estimasi: ${s.etd} hari</div>
                    </div>
                    <div style="font-weight:900;color:#dc2626;">Rp${s.cost.toLocaleString('id-ID')}</div>
                </div>
            </label>
            `;
        });
        ec.innerHTML = html;
        if(res.services.length > 0){
            const first = res.services[0];
            updateExpVal(first.cost, first.courier, first.service, first.etd);
        }
    }).catch(()=>{
        document.getElementById('load').style.display='none';
        ec.innerHTML = '<div style="font-size:12px;color:#dc2626;">Terjadi kesalahan saat memuat ekspedisi.</div>';
    });
}

function selExp(el, cost, courier, service, etd){
    document.querySelectorAll('.srv-label').forEach(e=>e.classList.remove('selected'));
    el.classList.add('selected');
    updateExpVal(cost, courier, service, etd);
}

function updateExpVal(cost, courier, service, etd){
    document.getElementById('exp-cost').value = cost;
    document.getElementById('f-exp-courier').value = courier;
    document.getElementById('f-exp-service').value = service;
    document.getElementById('f-exp-etd').value = etd;
    calcTotal();
}

function toggleCourier(){
    const t=document.querySelector('#l-toko input').checked;
    document.getElementById('toko-section').classList.toggle('hidden',!t);
    document.getElementById('exp-section').classList.toggle('hidden',t);
    document.getElementById('s-ship').classList.toggle('hidden',!t);
    document.getElementById('s-exp').classList.toggle('hidden',t);
    calcTotal();
}

function payMethod(m){
    document.querySelectorAll('.pay-card').forEach(c=>c.classList.remove('selected'));
    if(m==='cod'&&document.getElementById('pay-cod').classList.contains('disabled')) return;
    document.getElementById('pay-'+m).classList.add('selected');
    document.querySelector('input[name="payment_method"][value="'+m+'"]').checked=true;
    document.getElementById('bank-info').style.display=m==='transfer'?'block':'none';
    document.getElementById('cod-info').style.display=m==='cod'?'block':'none';
}

function shipCost(km){km=Math.max(0,parseInt(km)||0);return km<=4?7000:7000+(km-4)*2500;}
function fmt(n){return'Rp'+n.toLocaleString('id-ID')}

function calcTotal(){
    const t=document.querySelector('#l-toko input').checked;
    const km=parseInt(document.getElementById('f-dist').value||0);
    const sc=t?shipCost(km):0;
    const ec=t?0:parseInt(document.getElementById('exp-cost').value||0);
    document.getElementById('shipping-cost').textContent=fmt(sc);
    document.getElementById('d-ship').textContent=fmt(sc);
    document.getElementById('d-exp').textContent=fmt(ec);
    const total=subtotal+sc+ec;
    document.getElementById('d-total').textContent=fmt(total);
    document.getElementById('st-total').textContent=fmt(total);
}

function pickAddr(el,id){
    document.querySelectorAll('.addr-card').forEach(a=>a.classList.remove('selected'));
    el.classList.add('selected');
}

document.addEventListener('DOMContentLoaded', () => {
    initMap();
    if(document.getElementById('f-city').value) onCityChange();
});
calcTotal();
</script>
</body>
</html>
