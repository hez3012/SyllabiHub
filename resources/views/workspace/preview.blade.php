<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview</title>
    <style>
        html, body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            font-family: Verdana, "DejaVu Sans", sans-serif;
            font-size: 11pt;
            color: #111827;
        }

        body { padding: 24px; }

        h1 { font-family: Tahoma, sans-serif; font-size: 16pt; text-align: center; }
        h2 { font-family: Tahoma, sans-serif; font-size: 13pt; }

        table {
            border-collapse: collapse;
            width: 100%;
            margin: 8px 0;
        }

        td, th {
            border: 1px solid #7f7f7f;
            padding: 4px;
            vertical-align: top;
        }

        p { margin: 4px 0; }
        ul, ol { margin: 4px 0 4px 18px; }
    </style>
</head>
<body>
    {{-- Rendered inside a sandboxed iframe with scripts disabled. --}}
    {!! $content !!}
</body>
</html>
