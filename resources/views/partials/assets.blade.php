@if(file_exists(public_path('assets/app.css')))
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
@else
    <script src="https://cdn.tailwindcss.com"></script>
@endif
