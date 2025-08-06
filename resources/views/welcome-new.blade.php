<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik DHCP API</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .hero-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        .btn-hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 15px;
            padding: 15px 30px;
            font-weight: 600;
            color: white;
            text-decoration: none;
        }
        .btn-hero:hover {
            transform: translateY(-3px);
            color: white;
        }
    </style>
</head>
<body>
    <div class="d-flex align-items-center justify-content-center min-vh-100">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="hero-card p-5 text-center">
                        <i class="fas fa-network-wired mb-4" style="font-size: 4rem; color: #667eea;"></i>
                        <h1 class="display-4 fw-bold mb-4">MikroTik DHCP API</h1>
                        <p class="lead mb-5">Complete CRUD API untuk mengelola DHCP leases di MikroTik RouterOS</p>

                        <div class="d-grid gap-3 d-md-flex justify-content-md-center">
                            <a href="{{ route('dashboard') }}" class="btn-hero">
                                <i class="fas fa-tachometer-alt me-2"></i>
                                Open Dashboard
                            </a>
                            <a href="/api/mikrotik/status" class="btn btn-outline-secondary btn-lg" target="_blank">
                                <i class="fas fa-code me-2"></i>
                                Test API
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
