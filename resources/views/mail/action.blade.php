<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $heading }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0f172a;">
    <h1>{{ $heading }}</h1>
    @foreach ($lines as $line)
        <p>{{ $line }}</p>
    @endforeach

    @if ($actionLabel && $actionUrl)
        <p>
            <a href="{{ $actionUrl }}" style="display: inline-block; padding: 10px 16px; background: #f59e0b; color: #111827; text-decoration: none; border-radius: 6px;">
                {{ $actionLabel }}
            </a>
        </p>
    @endif
</body>
</html>
