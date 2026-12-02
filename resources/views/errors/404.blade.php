<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found | 404</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-slate-50 flex items-center justify-center h-screen font-sans text-slate-800">
    <div class="text-center px-6">
        <div class="mb-8 relative inline-block">
            <h1 class="text-9xl font-black text-slate-200 tracking-tighter">404</h1>
            <div class="absolute inset-0 flex items-center justify-center">
                <div
                    class="w-24 h-24 bg-white rounded-full shadow-lg flex items-center justify-center text-4xl text-rose-500 border-4 border-slate-50">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
        </div>
        <h2 class="text-3xl font-extrabold text-slate-800 mb-3">Page Not Found</h2>
        <p class="text-slate-500 max-w-md mx-auto mb-8">
            The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.
        </p>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <button onclick="window.history.back()"
                class="w-full sm:w-auto px-6 py-3 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl font-bold shadow-sm transition-colors flex items-center justify-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Go Back
            </button>

            <a href="{{ route('home') }}"
                class="w-full sm:w-auto px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold shadow-sm transition-colors flex items-center justify-center gap-2">
                <i class="fa-solid fa-house"></i> Return Home
            </a>
        </div>
    </div>
</body>

</html>