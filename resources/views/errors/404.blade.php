<!DOCTYPE html>
<html lang="tet">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Pájina La Hetan | Ministériu Interiór</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #09101f 0%, #1e3a8a 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            font-family: 'Inter', system-ui, sans-serif;
        }
        .err-card {
            max-width: 460px;
            width: 100%;
            border-radius: 1rem;
            border: none;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.35);
        }
    </style>
</head>
<body>
<div class="card err-card text-center p-4 p-md-5">
    <div class="text-danger mb-2" style="font-size:3.5rem;font-weight:800;line-height:1;">404</div>
    <h5 class="fw-bold text-dark mb-2">Not Found – Pájina ka Diretóriu La Hetan</h5>
    <p class="text-muted small mb-4">
        Deskulpa, enderesu ka diretóriu ne'ebé ita buka la eziste ka la iha autorizasaun atu asesu diretamente.
    </p>
    <a href="{{ url('/') }}" class="btn btn-primary">
        <i class="bi bi-house-door me-1"></i>Fila ba Pájina Prinsipál
    </a>
</div>
</body>
</html>
