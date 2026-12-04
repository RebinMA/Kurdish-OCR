# Sorani Kurdish OCR API

<p dir="rtl" lang="ckb"><strong>ناسینەوەی دەقی کوردی</strong></p>

[![tests](https://github.com/RebinMA/Kurdish-OCR/actions/workflows/tests.yml/badge.svg)](https://github.com/RebinMA/Kurdish-OCR/actions/workflows/tests.yml)
[![License: Apache-2.0](https://img.shields.io/badge/license-Apache--2.0-blue.svg)](LICENSE)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777bb4.svg)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20.svg)

**Live demo:** [ocr.rebin.info](https://ocr.rebin.info) — no sign-up needed.

A REST API and a small public web demo that turn images and PDFs of **Sorani Kurdish** text into editable Unicode text. OCR is done by [Tesseract 5](https://github.com/tesseract-ocr/tesseract) with a custom-trained Sorani model (`ckb.traineddata`). The app is built on Laravel 13 and PHP 8.5.

[![The web demo](docs/demo.png)](https://ocr.rebin.info)

## Features

- **Synchronous OCR** of one image: `POST /api/v1/ocr`
- **Asynchronous documents**: upload a PDF or an image, poll for the result. Processed page by page on a dedicated `ocr` queue.
- **Sorani-aware cleanup** of the output: NFC, Arabic look-alike letters mapped to Sorani (`ي`/`ى` → `ی`, `ك` → `ک`), tatweel removed, whitespace tidied. `ه`/`ە` and ZWNJ are kept as they are.
- **Image preprocessing** (grayscale, upscaling of small images) to improve accuracy
- **Optional confidence score**, averaged over Tesseract's word confidences
- **Auth** with Sanctum personal access tokens (ability `ocr`), issued by an Artisan command
- **Rate limits** for the API (per user) and the demo (per IP)
- **Consistent JSON**: `{ "data": … }` on success, `{ "error": { "code", "message", "details"? } }` on failure. Server paths and Tesseract output never leak into errors.
- **Privacy**: uploads get random names on a private disk and are deleted after processing. Finished documents are pruned after 7 days.
- **Public web demo** with drag-and-drop, file picker, and paste-a-screenshot (⌘V)
- **Tests**: unit, feature, and integration tests against the real Tesseract. Plus Docker and GitHub Actions CI.

## Requirements

- PHP **8.5** with `intl`, `gd` and `pdo_sqlite`
- Composer, and Node 22 for building the demo's assets
- **Tesseract 5.x** on the `PATH` (`tesseract --version`)
- **Poppler** (`pdfinfo`, `pdftoppm`) for PDFs
- The Sorani model `ckb.traineddata`

| Platform | Install |
|---|---|
| macOS | `brew install php tesseract poppler` |
| Debian/Ubuntu | `apt-get install tesseract-ocr poppler-utils` |

## The model

The demo runs the custom-trained Sorani model `ckb-v1.1`.

**Accuracy.** `ckb-v1.1` was tested on 300 Sorani sentences it never saw in training, each rendered in all 95 fonts it was trained on. Its average character error rate is 8.3%, against 17.8% for `ckb-v1.0`; for the median font it is 4.8%, against 9.9%. All 95 fonts improved. These test images are clean and computer-generated: real photos and scans are usually harder, and a test on real scans is in progress.

<details>
<summary>Fonts trained on (95)</summary>

- **Unikurd (32):** Chimen, Digital, Ezmer, Goran, Hana, Hejar, Hemen, Hiwa, Jino, Kale, Kawe, Koch, Magroon, Mestan, Nali, Naske, Penos, Peshiw, Qandil, Rawanduz, Reyhan, Roonak, Seyran, Shilan, Siber, Tewar, Tishk, Web, Xani, Xatoon, Xezal, Yadgar
- **News and media (8):** Kurdistan 24 (Bold, Light), Rudaw (Regular, Bold), NRT (Regular, Bold), Speda (Regular, Bold)
- **UniMahan (8):** Baxan, Bilal, Nurhan, Rebin, Rozhnama, Saria, Shahen, Sherwan
- **UniQAIDAR (5):** BiLaL 003, BiLaL 005, Hewal 029, Soz 001, Soz 010
- **UniSalar (3):** F 053, F 220, F 233
- **Peshang Des (5):** 1, 2, 3, 4, 5
- **Nizar (9):** Aldhabi, Afsane, AlHurra, Koufiya (Regular, Bold), Nastaliq Kurdish, OldType, Ruqaa (Regular, Bold)
- **Other Kurdish fonts (12):** Shasenem (Kurd, Serder, Wefayi), Sarchia (Iraq, Banoka), HS Al Basim (A, B), Banan (Regular, Italic), SiRWAN, Ubuntu Kurdish, zKurd Ali
- **General Arabic-script fonts (13):** Noto Naskh Arabic UI (Regular, Bold), Amiri (Regular, Bold), Scheherazade (Regular, Bold), Lateef, Mirza, Adobe Arabic, IRANBlack, Arial, Times New Roman, Microsoft Sans Serif

</details>

The model file is **not** in this repository. It will be published separately, under its own license, together with evaluation results. Until then, try it in the [live demo](https://ocr.rebin.info). To be notified when it's released, watch this repository's releases.

Put `ckb.traineddata` in any folder, and point `OCR_TESSDATA_DIR` at that folder. If you leave `OCR_TESSDATA_DIR` empty, Tesseract looks in its default tessdata folder (on Homebrew, `/opt/homebrew/share/tessdata`).

## Setup

```bash
git clone https://github.com/RebinMA/Kurdish-OCR.git && cd Kurdish-OCR
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Set the model folder in `.env`:

```dotenv
OCR_TESSDATA_DIR=/path/to/folder/with/ckb.traineddata
```

With `OCR_API_ENABLED=true`, check that Tesseract can see the model:

```bash
php artisan serve
curl http://localhost:8000/api/v1/health
```

Create an API token. This creates the user if it doesn't exist, and prints the token **once**:

```bash
php artisan ocr:token you@example.com --name=laptop
php artisan ocr:token you@example.com --revoke   # delete all of this user's tokens
```

Public sign-up is turned off (Fortify's `registration` feature is disabled in `config/fortify.php`). Tokens are issued only with this command.

### Running the queue worker

Documents (`POST /api/v1/documents`) are processed on the `ocr` queue:

```bash
php artisan queue:work --queue=ocr
```

Old documents are pruned by `model:prune`, which runs daily. Run the scheduler with `php artisan schedule:work`, or with a cron entry for `php artisan schedule:run`.

### Configuration

Every option lives in `config/ocr.php` and is read from `.env`. See `.env.example` for the comments.

| Key | Default | Meaning |
|---|---|---|
| `OCR_API_ENABLED` | `false` | Turn on the `/api/v1` endpoints. When off they all return 404; the web demo still works. |
| `OCR_TESSERACT_BINARY` | `tesseract` | Path to the binary. Use an absolute path under Herd, Valet or PHP-FPM, whose `PATH` usually lacks Homebrew. |
| `OCR_PDFINFO_BINARY` | `pdfinfo` | Path to poppler's `pdfinfo` (same advice) |
| `OCR_PDFTOPPM_BINARY` | `pdftoppm` | Path to poppler's `pdftoppm` (same advice) |
| `OCR_TESSDATA_DIR` | *(empty)* | Folder holding `ckb.traineddata` |
| `OCR_LANG` | `ckb` | Tesseract language |
| `OCR_MODEL_VERSION` | `ckb-v1.1` | Returned in every response |
| `OCR_DEFAULT_MODE` | `block` | `line` (PSM 7), `block` (PSM 6), `page` (PSM 3) |
| `OCR_TIMEOUT` | `60` | Seconds per Tesseract call |
| `OCR_PRESERVE_INTERWORD_SPACES` | `false` | Pass `-c preserve_interword_spaces=1`. Off by default, because with this model it drops real spaces between RTL words. |
| `OCR_MAX_UPLOAD_KB` | `10240` | API upload limit |
| `OCR_MAX_PDF_PAGES` | `50` | Max pages per document |
| `OCR_PDF_DPI` | `300` | PDF rasterizing resolution |
| `OCR_PREPROCESS` | `true` | Default for grayscale and upscaling |
| `OCR_KEEP_UPLOADS` | `false` | Keep uploads after processing |
| `OCR_RETENTION_DAYS` | `7` | Prune finished documents after this many days |
| `OCR_RATE_PER_MINUTE` | `30` | API requests per user per minute |
| `OCR_DEMO_RATE_PER_MINUTE` | `10` | Demo requests per IP per minute |
| `OCR_DEMO_MAX_UPLOAD_KB` | `5120` | Demo upload limit |
| `OCR_GITHUB_URL` | this repo | Repository link in the demo footer (empty hides it) |

## API reference

The API is **off by default**. Set `OCR_API_ENABLED=true` to turn it on; until then every `/api/v1` route returns 404.

Base URL: `/api/v1`. Send `Accept: application/json`. Authenticated endpoints need `Authorization: Bearer <token>`.

```bash
export TOKEN=...   # from php artisan ocr:token
export API=http://localhost:8000/api/v1
```

### `GET /health` (public)

```bash
curl $API/health
```

```json
{ "data": { "status": "ok", "tesseract": "5.5.4", "language": "ckb", "language_available": true, "model_version": "ckb-v1.1" } }
```

Returns **503** with `"status": "degraded"` when the language isn't installed. The result is cached for 5 minutes.

### `POST /ocr`: one image, synchronous

| Field | Rules |
|---|---|
| `file` | Required. PNG, JPG, WebP, TIFF or BMP (checked by content), up to `OCR_MAX_UPLOAD_KB` |
| `mode` | `line`, `block` or `page` (default `OCR_DEFAULT_MODE`) |
| `preprocess` | Boolean (default `OCR_PREPROCESS`) |
| `include_confidence` | Boolean (default `false`). Runs a second Tesseract pass. |

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     -F file=@line.jpg -F mode=line -F include_confidence=true \
     $API/ocr
```

```json
{ "data": { "text": "خەیاڵی ئەم ژینە نوێیە بۆ کوێ بەرم", "mode": "line", "confidence": 91.4, "duration_ms": 412, "model_version": "ckb-v1.1" } }
```

### `POST /documents`: PDF or image, asynchronous

Fields: `file` (PDF or image) and `mode`. Returns **202** with a `Location` header pointing to the status URL.

```bash
curl -i -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     -F file=@letter.pdf -F mode=page \
     $API/documents
```

```json
{ "data": { "id": "01jf…", "status": "queued", "original_name": "letter.pdf", "page_count": null, "mode": "page", "error": null, "model_version": "ckb-v1.1", "created_at": "…", "finished_at": null } }
```

### `GET /documents/{id}`: status and result

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/documents/01jf…
```

```json
{ "data": { "id": "01jf…", "status": "done", "original_name": "letter.pdf", "page_count": 3, "mode": "page",
            "text": "…\n\n…\n\n…",
            "pages": [ { "page": 1, "text": "…", "duration_ms": 900 } ],
            "error": null, "model_version": "ckb-v1.1", "created_at": "…", "finished_at": "…" } }
```

`status` is `queued`, `processing`, `done` or `failed`. `text` (the pages joined with a blank line) and `pages` appear only when `done`. Another user's document returns **404**.

### `GET /documents`: your documents

Newest first, 20 per page, without `text` and `pages`.

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" "$API/documents?page=2"
```

### `DELETE /documents/{id}`

Deletes the record and its stored file. Returns **204**.

```bash
curl -X DELETE -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/documents/01jf…
```

### Errors

```json
{ "error": { "code": "validation_failed", "message": "The file field is required.", "details": { "file": ["The file field is required."] } } }
```

| Status | `code` | When |
|---|---|---|
| 401 | `unauthenticated` | Missing or invalid token |
| 403 | `forbidden` | The token lacks the `ocr` ability |
| 404 | `not_found` | Missing, or not yours |
| 413 | `file_too_large` | Upload over the limit |
| 422 | `validation_failed` | Invalid input |
| 429 | `rate_limited` | Too many requests (see `Retry-After`) |
| 500 | `ocr_failed` | Tesseract failed. The message is safe to show. |

## Web demo

Open `http://localhost:8000/`. Pick, drop or paste an image, choose a layout, and press **Run OCR**. The demo posts to `POST /demo/ocr`, which is CSRF-protected, accepts images only (up to `OCR_DEMO_MAX_UPLOAD_KB`), is rate limited per IP, and returns the same JSON as the API.

## Limitations

- Works best on clear printed text: screenshots, scans and clean photos.
- Handwriting, heavily degraded scans and complex multi-column layouts aren't handled well yet.
- Lines mixing Kurdish with other scripts may be less accurate.

## Roadmap

- [x] Model ckb-v1.1: fine-tuned on 95 Kurdish fonts (Dec 2026)
- [ ] Model ckb-v1.2, fine-tuned on real scanned text
- [ ] Public model release with evaluation results (CER / WER)
- [ ] Public test set of real Sorani text images
- [ ] Research paper

## Docker

```bash
cp .env.example .env
php artisan key:generate          # or set APP_KEY in .env by hand
cp /path/to/ckb.traineddata models/
docker compose up --build
```

- `app` serves on **127.0.0.1:8000** (localhost only) and runs migrations on start. Put nginx or Caddy in front of it for HTTPS.
- `queue` runs `php artisan queue:work --queue=ocr`.
- `scheduler` runs `php artisan schedule:work` (daily pruning).

SQLite and uploads live in named volumes. The model is mounted read-only from `./models` to `/opt/ocr-models`, with `OCR_TESSDATA_DIR=/opt/ocr-models`. Create a token inside the container:

```bash
docker compose exec app php artisan ocr:token you@example.com
```

## Tests

```bash
php artisan test                      # everything
php artisan test --group=tesseract    # only the real-Tesseract integration tests
composer test                         # Pint + PHPStan + tests, as in CI
```

Unit and feature tests swap in `FakeOcrEngine`, so they need neither Tesseract nor the model. The `tesseract` group runs the real binary on `tests/Fixtures/sorani-line.jpg` and on a two-page PDF. It checks a character error rate of at most 10%, measured with `grapheme_levenshtein()`, since byte-based `levenshtein()` is wrong for Kurdish. The group **skips itself** when the `ckb` language isn't installed, as in CI.

## Architecture

```
HTTP ──► Controller (thin) ──► OcrService ──► ImagePreprocessor (GD)
                                   │
                                   ├──► OcrEngine (contract)
                                   │       ├─ TesseractEngine  (Process, array commands, timeouts)
                                   │       └─ FakeOcrEngine    (tests)
                                   └──► SoraniNormalizer

POST /documents ──► store file ──► ProcessOcrDocument (queue "ocr")
                                      ├─ PdfRasterizer (pdfinfo + pdftoppm)
                                      ├─ OcrService per page ──► ocr_pages
                                      └─ ocr_documents.text, ocr_usages
```

| Path | Role |
|---|---|
| `app/Contracts/OcrEngine.php` | Engine interface, bound to `TesseractEngine` in `OcrServiceProvider` |
| `app/Ocr/` | Engines, the `OcrOptions`/`OcrResult` readonly DTOs, normalizer, preprocessor, rasterizer, `OcrService` |
| `app/Jobs/ProcessOcrDocument.php` | One try, 30-minute timeout, unique per document. Routed to `ocr` with `Queue::route`. |
| `app/Exceptions/ApiExceptionRenderer.php` | The JSON error envelope for `api/*` and `demo/*` |
| `app/Models/` | `OcrDocument` (ULID, prunable), `OcrPage`, `OcrUsage` |
| `app/Console/Commands/CreateOcrToken.php` | `ocr:token` |

Every external program runs through Laravel's `Process` facade with an argument array, never a shell string, and with a timeout.

## Related projects

- [Kurdish handwriting recognition](https://hcr.rebin.info): write Sorani letters with your finger, a pen or the mouse and turn them into text, right in your browser.

## Citation

> If you use this project in research, please cite it. GitHub's "Cite this repository" button gives APA and BibTeX from [`CITATION.cff`](CITATION.cff).

```bibtex
@software{kurdish_ocr_2026,
  author  = {Ahmed, Rebin M.},
  title   = {Kurdish OCR: A REST API and Web Demo for Sorani Kurdish Text Recognition},
  year    = {2026},
  version = {1.0.0},
  url     = {https://github.com/RebinMA/Kurdish-OCR}
}
```

A paper describing the model is in preparation; this section will be updated when it is published.

## Contributing

- Bug reports and feature requests: [GitHub Issues](https://github.com/RebinMA/Kurdish-OCR/issues).
- Pull requests are welcome. Run `composer test` (Pint, PHPStan and tests) before opening one.
- Security issues: report privately through GitHub's "Report a vulnerability" ([Security tab](https://github.com/RebinMA/Kurdish-OCR/security)), not in public issues.

## Author

Created and maintained by **Rebin** ([@RebinMA](https://github.com/RebinMA)).

## Acknowledgements

- [Tesseract OCR](https://github.com/tesseract-ocr/tesseract) (Apache-2.0)
- Logo: the "Kurdish Language" calligraphy by Effective Light and Sarchia, from Wikimedia Commons, public domain (see [NOTICE](NOTICE))

## License

Copyright 2026 Rebin.

The code is licensed under the [Apache License 2.0](LICENSE); see also [NOTICE](NOTICE). The `ckb.traineddata` model is distributed separately, under its own license.
