<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · ai.ther</title>
        <style>
            :root { color-scheme: light; font-family: system-ui, sans-serif; }
            body { margin: 0; background: #FAF7F1; color: #3A2444; }
            main { max-width: 52rem; margin: 0 auto; padding: 3rem 1.25rem 5rem; }
            header, footer { border-bottom: 2px solid #3A2444; padding: 1rem 1.25rem; }
            footer { border-top: 2px solid #3A2444; border-bottom: 0; }
            header a, footer a { color: inherit; font-weight: 700; }
            h1 { font-size: clamp(2rem, 6vw, 4rem); line-height: 1; margin: 2rem 0 1rem; }
            h2 { margin-top: 2rem; }
            p, li { line-height: 1.7; }
            .meta { margin: .25rem 0 1.5rem; font-size: .9rem; color: #6B5478; }
            .notice { border: 2px solid #3A2444; padding: 1rem; background: #F1C7D8; }

            /* Callout de destaque (ex.: política de créditos do X). Borda grossa e
               sombra dura para não passar despercebido no meio do texto corrido. */
            .highlight { margin: 2rem 0; border: 4px solid #3A2444; background: #F3E3A4; padding: 1.25rem 1.5rem; box-shadow: 6px 6px 0 #3A2444; }
            .highlight h2 { margin-top: 0; }
            .highlight > :last-child { margin-bottom: 0; }
            .highlight .tag { display: inline-block; margin-bottom: .5rem; background: #3A2444; color: #FAF7F1; font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; padding: .2rem .55rem; }
        </style>
    </head>
    <body>
        <header><a href="{{ config('app.url') }}">ai.ther</a></header>
        <main>
            <p><a href="{{ route('legal.terms') }}">Termos</a> · <a href="{{ route('legal.privacy') }}">Privacidade</a> · <a href="{{ route('legal.cookies') }}">Cookies</a> · <a href="{{ route('legal.license') }}">Licença AGPL-3.0</a></p>
            @yield('content')
        </main>
        <footer>
            <p>
                Código-fonte correspondente:
                <a href="{{ route('legal.source') }}">acesse o repositório público</a>.
                <a href="{{ route('legal.license') }}">Consulte a licença GNU AGPL-3.0</a>.
            </p>
        </footer>
    </body>
</html>
