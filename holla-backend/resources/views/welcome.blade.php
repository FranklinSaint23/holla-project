<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>HOLLA API</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet" />

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/mixins/_banner.min.css" rel="stylesheet" />
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

        <style>
            body {
                font-family: 'Figtree', sans-serif;
                background-color: #f8f9fa; /* Un fond gris très léger pour faire ressortir la carte */
            }
        </style>
    </head>
    <body class="d-flex justify-content-center align-items-center vh-100">
        
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-md-6 col-sm-10">
                    <div class="card shadow-lg border-0 p-5 rounded-4">
                        <div class="card-body">
                            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 bg-success bg-opacity-10 text-success rounded-pill small mb-4 fw-bold">
                                <span class="spinner-grow spinner-grow-sm" role="status" aria-hidden="true"></span>
                                API Live
                            </div>
                            
                            <h1 class="h2 text-dark fw-bold mb-3">Hi, running <span class="text-success">HOLLA</span> backend API</h1>
                            <p class="text-muted mb-0">L'environnement de développement est opérationnel pour l'application mobile.</p>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-3">&copy; {{ date('Y') }} HOLLA - Tous droits réservés.</small>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    </body>
</html>