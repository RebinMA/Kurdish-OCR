@php
    $pageTitle = 'Kurdish OCR: Sorani Image to Text, Free | ناسینەوەی دەقی کوردی';
    $pageDescription = 'Free OCR for Sorani Kurdish. Turn photos, scans and screenshots of Kurdish text into editable Unicode text in seconds. No sign-up. وێنە بکە بە دەقی کوردی.';
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'Kurdish OCR',
        'alternateName' => ['ناسینەوەی دەقی کوردی', 'Sorani Kurdish OCR'],
        'url' => $canonicalUrl,
        'description' => $pageDescription,
        'applicationCategory' => 'UtilitiesApplication',
        'operatingSystem' => 'Any',
        'browserRequirements' => 'Requires JavaScript',
        'inLanguage' => ['ckb', 'en'],
        'isAccessibleForFree' => true,
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
        'image' => $shareImageUrl,
        'author' => ['@type' => 'Person', 'name' => 'Rebin', 'url' => 'https://github.com/RebinMA'],
    ];
    $accuracyAnswer = 'In a test with 300 Sorani sentences it had never seen, each printed in 95 common Kurdish fonts, the current model (ckb-v1.1) read about 92% of characters correctly on average, against about 82% for the previous version. More than half of the fonts have an error rate under 5%, and popular fonts such as Rudaw, Unikurd Jino, Banan and Unikurd Goran are under 2%. These were clean, computer-made images: real photos and scans are usually harder, and very decorative or Nastaliq fonts are still weak.';
    $fontsIntro = 'The current model was trained on 95 Kurdish and Arabic-script fonts, including:';
    $fontsOutro = 'Text in other fonts usually works too if the letter shapes are similar. Handwriting and very decorative fonts are much harder.';
    $fontGroups = [
        'Unikurd (32)' => 'Chimen, Digital, Ezmer, Goran, Hana, Hejar, Hemen, Hiwa, Jino, Kale, Kawe, Koch, Magroon, Mestan, Nali, Naske, Penos, Peshiw, Qandil, Rawanduz, Reyhan, Roonak, Seyran, Shilan, Siber, Tewar, Tishk, Web, Xani, Xatoon, Xezal, Yadgar',
        'News and media (8)' => 'Kurdistan 24 (Bold, Light), Rudaw (Regular, Bold), NRT (Regular, Bold), Speda (Regular, Bold)',
        'UniMahan (8)' => 'Baxan, Bilal, Nurhan, Rebin, Rozhnama, Saria, Shahen, Sherwan',
        'UniQAIDAR (5)' => 'BiLaL 003, BiLaL 005, Hewal 029, Soz 001, Soz 010',
        'UniSalar (3)' => 'F 053, F 220, F 233',
        'Peshang Des (5)' => '1, 2, 3, 4, 5',
        'Nizar (9)' => 'Aldhabi, Afsane, AlHurra, Koufiya (Regular, Bold), Nastaliq Kurdish, OldType, Ruqaa (Regular, Bold)',
        'Other Kurdish fonts (12)' => 'Shasenem (Kurd, Serder, Wefayi), Sarchia (Iraq, Banoka), HS Al Basim (A, B), Banan (Regular, Italic), SiRWAN, Ubuntu Kurdish, zKurd Ali',
        'General Arabic-script fonts (13)' => 'Noto Naskh Arabic UI (Regular, Bold), Amiri (Regular, Bold), Scheherazade (Regular, Bold), Lateef, Mirza, Adobe Arabic, IRANBlack, Arial, Times New Roman, Microsoft Sans Serif',
    ];
    $faqData = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => [
            [
                '@type' => 'Question',
                'name' => 'How accurate is it?',
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $accuracyAnswer],
            ],
            [
                '@type' => 'Question',
                'name' => 'Which fonts was it trained on?',
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $fontsIntro.' '.implode(', ', array_keys($fontGroups)).'.'],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" dir="ltr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $pageDescription }}">
        <meta name="robots" content="index, follow, max-image-preview:large">
        <link rel="canonical" href="{{ $canonicalUrl }}">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Kurdish OCR">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $pageDescription }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="{{ $shareImageUrl }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="Kurdish OCR: ناسینەوەی دەقی کوردی, Sorani Kurdish image to text">
        <meta property="og:locale" content="en_US">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $pageTitle }}">
        <meta name="twitter:description" content="{{ $pageDescription }}">
        <meta name="twitter:image" content="{{ $shareImageUrl }}">

        <meta name="theme-color" content="#fafafa" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#09090b" media="(prefers-color-scheme: dark)">
        <link rel="icon" href="/favicon.ico?v=2" sizes="any">
        <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
        <link rel="manifest" href="/site.webmanifest?v=2">

        <script type="application/ld+json">@json($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
        <script type="application/ld+json">@json($faqData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>

        @fonts
        @vite(['resources/css/demo.css', 'resources/js/demo.js'])
    </head>
    <body class="min-h-screen bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <main class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-10 sm:py-16">
            <header class="space-y-2 text-center">
                <x-app-logo-icon class="mx-auto h-16 w-auto" aria-hidden="true" />
                <h1 class="space-y-1">
                    <span class="block font-naskh text-4xl font-semibold leading-relaxed" dir="rtl" lang="ckb">ناسینەوەی دەقی کوردی</span>
                    <span class="block text-lg font-medium">Sorani Kurdish OCR: image to text</span>
                </h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    Drop, pick or paste an image of Sorani Kurdish text. You get editable Unicode text back, free and without signing up.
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

            <section aria-labelledby="about-heading" class="space-y-4 border-t border-zinc-200 pt-8 dark:border-zinc-800">
                <h2 id="about-heading" class="text-xl font-semibold">Free OCR for Sorani Kurdish</h2>
                <p class="leading-relaxed text-zinc-700 dark:text-zinc-300">
                    Kurdish OCR turns photos, scans and screenshots of Sorani (Central Kurdish) text into editable Unicode text
                    that you can copy, search and edit. It uses Tesseract 5 with a model trained for Sorani, fine-tuned on 95 Kurdish fonts, and it cleans up the
                    output so that Arabic look-alike letters such as <span lang="ar">ي</span> and <span lang="ar">ك</span>
                    become the Kurdish <span lang="ckb">ی</span> and <span lang="ckb">ک</span>.
                </p>
                <p class="leading-relaxed text-zinc-700 dark:text-zinc-300">
                    For handwriting, try <a href="https://hcr.rebin.info" class="font-medium underline underline-offset-2">Kurdish handwriting recognition</a>:
                    write Sorani letters with your finger, a pen or the mouse and turn them into text, right in your browser.
                </p>
                <p class="font-naskh text-xl leading-loose text-zinc-700 dark:text-zinc-300" dir="rtl" lang="ckb">
                    ئەم ئامرازە وێنەی دەقی کوردیی سۆرانی دەگۆڕێت بۆ دەقی یونیکۆد کە دەتوانیت کۆپی و دەستکاریی بکەیت.
                    وێنەیەک هەڵبژێرە، ڕایبکێشە ناو چوارچێوەکە یان پەیستی بکە، و لە چەند چرکەیەکدا دەقەکە وەربگرە.
                    بەخۆڕاییە، پێویستی بە خۆتۆمارکردن نییە، و وێنەکان دوای ناسینەوە یەکسەر دەسڕدرێنەوە.
                </p>
            </section>

            <section aria-labelledby="how-heading" class="space-y-4">
                <h2 id="how-heading" class="text-xl font-semibold">How it works</h2>
                <ol class="list-decimal space-y-2 ps-5 leading-relaxed text-zinc-700 dark:text-zinc-300">
                    <li>Choose an image, drop it on the box above, or paste a screenshot.</li>
                    <li>Pick the layout: <strong>Single line</strong> for one line of text, <strong>Paragraph</strong> for a block, or <strong>Full page</strong> for a whole page with columns or headings.</li>
                    <li>Press <strong>Run OCR</strong>, then copy the text or download it as a <code>.txt</code> file.</li>
                </ol>
            </section>

            <section aria-labelledby="faq-heading" class="space-y-4">
                <h2 id="faq-heading" class="text-xl font-semibold">Frequently asked questions</h2>
                <div class="divide-y divide-zinc-200 rounded-2xl border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900">
                    @foreach ([
                        'Which Kurdish does it read?' => 'Sorani (Central Kurdish), written in the Arabic-based Kurdish alphabet, as used in the Kurdistan Region of Iraq and in Iran. Kurmanji in the Latin alphabet is not supported yet.',
                        'How accurate is it?' => $accuracyAnswer,
                        'Is it free? Do I need an account?' => 'It is free, and there is nothing to sign up for. Just upload an image.',
                        'What happens to my images?' => 'Your image is read, recognized and deleted right away. Neither the image nor the recognized text is stored; only basic usage statistics (the time, processing time and IP address) are kept.',
                        'Which files can I upload?' => 'PNG, JPG, WebP, TIFF and BMP images, up to '.number_format($maxUploadKb / 1024, 0).' MB. PDF files are not supported on this page.',
                        'How do I get the best results?' => 'Use a sharp, straight and well-lit image, crop it to the text, and pick the layout that matches it. Printed text works much better than handwriting.',
                    ] as $question => $answer)
                        <details class="group p-4 sm:px-5">
                            <summary class="cursor-pointer list-none font-medium marker:hidden">
                                <span class="flex items-center justify-between gap-4">
                                    {{ $question }}
                                    <span class="text-zinc-400 transition group-open:rotate-45" aria-hidden="true">+</span>
                                </span>
                            </summary>
                            <p class="mt-2 leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $answer }}</p>
                        </details>
                    @endforeach
                    <details class="group p-4 sm:px-5">
                        <summary class="cursor-pointer list-none font-medium marker:hidden">
                            <span class="flex items-center justify-between gap-4">
                                Which fonts was it trained on?
                                <span class="text-zinc-400 transition group-open:rotate-45" aria-hidden="true">+</span>
                            </span>
                        </summary>
                        <p class="mt-2 leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $fontsIntro }}</p>
                        <ul class="mt-2 space-y-1 leading-relaxed text-zinc-600 dark:text-zinc-400">
                            @foreach ($fontGroups as $group => $fonts)
                                <li><span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $group }}:</span> {{ $fonts }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-2 leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $fontsOutro }}</p>
                    </details>
                    <details class="group p-4 sm:px-5">
                        <summary class="cursor-pointer list-none font-medium marker:hidden">
                            <span class="flex items-center justify-between gap-4">
                                Is it open source?
                                <span class="text-zinc-400 transition group-open:rotate-45" aria-hidden="true">+</span>
                            </span>
                        </summary>
                        <p class="mt-2 leading-relaxed text-zinc-600 dark:text-zinc-400">
                            Yes. The code is licensed under Apache-2.0.
                            @if ($githubUrl)
                                The source is <a href="{{ $githubUrl }}" class="underline underline-offset-2" rel="noopener">on GitHub</a>.
                            @endif
                            The OCR model is distributed separately, under its own license.
                        </p>
                    </details>
                </div>
            </section>
        </main>

        <footer class="mx-auto max-w-3xl px-4 pb-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
            <p>Images are deleted right after processing.</p>
            <p class="mt-1">
                @if ($githubUrl)
                    <a href="{{ $githubUrl }}" class="underline underline-offset-2 hover:text-zinc-900 dark:hover:text-zinc-100" rel="noopener">Source on GitHub</a> ·
                @endif
                Made by <a href="https://github.com/RebinMA" class="underline underline-offset-2 hover:text-zinc-900 dark:hover:text-zinc-100" rel="noopener">Rebin</a> ·
                Also by Rebin: <a href="https://hcr.rebin.info" class="underline underline-offset-2 hover:text-zinc-900 dark:hover:text-zinc-100">Kurdish handwriting recognition</a> ·
                Code licensed under <span class="whitespace-nowrap">Apache-2.0</span> · The OCR model has its own license.
            </p>
        </footer>
    </body>
</html>
