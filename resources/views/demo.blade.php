<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Sorani Kurdish OCR — {{ config('app.name') }}</title>
        <meta name="description" content="Turn images of Sorani Kurdish text into editable text.">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600&display=swap">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/demo.js'])
    </head>
    <body class="min-h-screen bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <main class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-10 sm:py-16">
            <header class="space-y-2 text-center">
                <x-app-logo-icon class="mx-auto h-16 w-auto" aria-hidden="true" />
                <h1 class="font-naskh text-4xl font-semibold leading-relaxed" dir="rtl" lang="ckb">ناسینەوەی دەقی کوردی</h1>
                <p class="text-lg font-medium">Sorani Kurdish OCR</p>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    Drop, pick or paste an image of Sorani text. You get editable Unicode text back.
                </p>
            </header>

            <form id="ocr-form" action="{{ route('demo.ocr') }}" method="post" enctype="multipart/form-data"
                  data-max-kb="{{ $maxUploadKb }}"
                  class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
                @csrf

                <label id="dropzone" for="file" tabindex="0"
                       class="group relative flex min-h-44 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-zinc-300 p-6 text-center transition hover:border-zinc-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-500 data-[dragging]:border-zinc-900 data-[dragging]:bg-zinc-100 dark:border-zinc-700 dark:hover:border-zinc-500 dark:data-[dragging]:border-zinc-100 dark:data-[dragging]:bg-zinc-800">
                    <img id="preview" alt="Preview of the selected image" class="hidden max-h-64 rounded-md object-contain">
                    <span id="dropzone-hint" class="space-y-1">
                        <span class="block font-medium">Click to choose an image, or drop it here</span>
                        <span class="block text-sm text-zinc-500 dark:text-zinc-400">
                            You can also paste a screenshot (<kbd class="rounded border border-zinc-300 px-1 font-sans text-xs dark:border-zinc-600">⌘ V</kbd> / <kbd class="rounded border border-zinc-300 px-1 font-sans text-xs dark:border-zinc-600">Ctrl V</kbd>).
                            PNG, JPG, WebP, TIFF or BMP, up to {{ number_format($maxUploadKb / 1024, 0) }} MB.
                        </span>
                    </span>
                    <span id="file-name" class="hidden text-sm text-zinc-500 dark:text-zinc-400"></span>
                    <input id="file" name="file" type="file" accept="image/png,image/jpeg,image/webp,image/tiff,image/bmp" class="sr-only">
                </label>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <label class="flex flex-1 flex-col gap-1 text-sm font-medium">
                        Layout
                        <select name="mode" id="mode"
                                class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-base font-normal dark:border-zinc-700 dark:bg-zinc-900">
                            @foreach (['line' => 'Single line', 'block' => 'Paragraph', 'page' => 'Full page'] as $value => $label)
                                <option value="{{ $value }}" @selected($defaultMode->value === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <button type="submit" id="run" disabled
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-zinc-900 px-5 py-2.5 font-medium text-white transition hover:bg-zinc-700 disabled:cursor-not-allowed disabled:opacity-40 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-300">
                        <svg id="spinner" class="hidden size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/>
                            <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                        <span id="run-label">Run OCR</span>
                    </button>
                </div>

                <p id="error" role="alert" class="hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950 dark:text-red-300"></p>
            </form>

            <section id="result-section" class="hidden space-y-3" aria-live="polite">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">Result</h2>
                    <div class="flex gap-2">
                        <button type="button" id="copy"
                                class="rounded-lg border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">Copy</button>
                        <button type="button" id="download"
                                class="rounded-lg border border-zinc-300 px-3 py-1.5 text-sm font-medium hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">Download .txt</button>
                    </div>
                </div>

                <textarea id="result" dir="rtl" lang="ckb" rows="8" aria-label="Recognized text"
                          class="w-full rounded-xl border border-zinc-200 bg-white p-4 font-naskh text-2xl leading-loose shadow-sm focus:outline-none focus:ring-2 focus:ring-zinc-500 dark:border-zinc-800 dark:bg-zinc-900"></textarea>

                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    <span id="duration"></span> · Model <span id="model-version">{{ $modelVersion }}</span>
                </p>
            </section>
        </main>

        <footer class="mx-auto max-w-3xl px-4 pb-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
            <p>Images are deleted right after processing.</p>
            <p class="mt-1">
                @if ($githubUrl)
                    <a href="{{ $githubUrl }}" class="underline underline-offset-2 hover:text-zinc-900 dark:hover:text-zinc-100" rel="noopener">Source on GitHub</a> ·
                @endif
                Made by <a href="https://github.com/RebinMA" class="underline underline-offset-2 hover:text-zinc-900 dark:hover:text-zinc-100" rel="noopener">Rebin</a> ·
                Code licensed under Apache-2.0 · The OCR model has its own license.
            </p>
        </footer>
    </body>
</html>
