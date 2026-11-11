<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>دخول فريق العمل — {{ setting('general.store_name', null, 'ar') }}</title>
    <link rel="icon" href="{{ asset('images/brand/mark.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh items-center justify-center bg-brand-800 px-4 py-10">
    <main class="w-full max-w-sm">
        <div class="mb-6 text-center">
            <x-brand.mark class="mx-auto size-16" tone="light" />
            <h1 class="mt-3 text-xl font-bold text-white">لوحة تحكم مليحة</h1>
            <p class="mt-1 text-sm text-brand-200">دخول فريق العمل</p>
        </div>

        <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4 rounded-2xl bg-white p-6 shadow-xl">
            @csrf
            <div>
                <label for="email" class="field-label">البريد الإلكتروني</label>
                <input id="email" name="email" type="email" dir="ltr" value="{{ old('email') }}" required autofocus autocomplete="username" class="field-input"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <p id="email-error" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="field-label">كلمة المرور</label>
                <input id="password" name="password" type="password" dir="ltr" required autocomplete="current-password" class="field-input">
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" name="remember" value="1" class="accent-brand-700"> تذكرني على هذا الجهاز
            </label>
            <button class="btn btn-primary w-full">دخول</button>
        </form>
    </main>
</body>
</html>
