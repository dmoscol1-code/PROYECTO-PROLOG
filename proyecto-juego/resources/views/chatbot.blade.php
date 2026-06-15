<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot de Juego - Prolog Simulator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Limita la altura del historial y permite scroll vertical */
        .chat-history { max-height: 60vh; overflow-y: auto; }
        /* En pantallas grandes fija el historial con top offset */
        @media (min-width: 992px) {
            .chat-history { position: sticky; top: 1rem; }
        }
        /* Asegura que las columnas ocupen altura completa para alineación vertical */
        .full-height { min-height: 1px; }
    </style>
</head>
<body class="bg-light">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h1 class="h4 mb-0">Chatbot del juego de rol</h1>
                        <p class="mb-0 small">Escribe una instrucción y el sistema simulará una consulta basada en tu juego Prolog.</p>
                    </div>
                    <div class="card-body">
                        <div class="row gx-4">
                            <div class="col-lg-7 full-height d-flex flex-column">
                                <form action="{{ route('chatbot.ask') }}" method="POST" class="mb-4">
                                    @csrf
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-10">
                                            <div class="mb-3">
                                                <label for="instruction" class="form-label">Instrucción</label>
                                                <input type="text" class="form-control form-control-lg" id="instruction" name="instruction" placeholder="ingresa tu instruccion" autocomplete="off">
                                            </div>
                                        </div>
                                        <div class="col-md-2 d-grid">
                                            <button type="submit" class="btn btn-success btn-lg">Enviar</button>
                                        </div>
                                    </div>
                                </form>

                                <div>
                                    <h2 class="h6">Ejemplos de instrucciones</h2>
                                    <div class="row gx-2 gy-2">
                                        @foreach ($examples as $example)
                                            <div class="col-sm-6 col-lg-4">
                                                <div class="card border-primary h-100">
                                                    <div class="card-body p-3">
                                                        <p class="mb-0">{{ $example }}</p>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5 full-height d-flex flex-column">
                                <div class="mb-4 chat-history">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h2 class="h6 mb-0">Historia de la conversación</h2>
                                        <a href="{{ route('chatbot.index', ['clear' => 1]) }}" class="btn btn-outline-secondary btn-sm">Borrar historial</a>
                                    </div>
                                    @if (count($history) === 0)
                                        <div class="alert alert-info mb-0">No hay consultas todavía. Prueba una de las instrucciones sugeridas más abajo.</div>
                                    @else
                                        <div class="list-group">
                                            @foreach (array_reverse($history) as $item)
                                                <div class="list-group-item {{ $item['role'] === 'user' ? 'bg-white text-dark' : 'bg-secondary text-white' }}">
                                                    <div class="d-flex justify-content-between">
                                                        <strong>{{ $item['role'] === 'user' ? 'Tú' : 'Chatbot' }}</strong>
                                                        <span class="text-muted small">{{ $item['role'] === 'user' ? 'Solicitud' : 'Respuesta' }}</span>
                                                    </div>
                                                    <pre class="mb-0 bg-transparent border-0 p-0" style="white-space: pre-wrap;">{{ $item['text'] }}</pre>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</html>
