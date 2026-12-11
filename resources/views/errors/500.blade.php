<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 - Gangguan Layanan</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #1e293b; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; padding: 2rem 2.5rem; max-width: 420px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
        h1 { font-size: 3rem; margin: 0; color: #b91c1c; }
        h2 { font-size: 1.125rem; margin: .5rem 0; }
        p { font-size: .875rem; color: #64748b; margin: .5rem 0 1.5rem; }
        a { display: inline-block; background: #0f766e; color: #fff; text-decoration: none; padding: .625rem 1.25rem; border-radius: .5rem; font-size: .875rem; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>500</h1>
        <h2>Terjadi Kesalahan Sistem</h2>
        <p>Permintaan Anda tidak dapat diproses saat ini. Silakan coba beberapa saat lagi.</p>
        <a href="{{ url('/') }}">Kembali ke Beranda</a>
    </div>
</body>
</html>
