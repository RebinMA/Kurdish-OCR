<?php

namespace App\Ocr;

use App\Contracts\OcrEngine;
use App\Exceptions\OcrFailedException;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class TesseractEngine implements OcrEngine
{
    public function __construct(
        private readonly string $binary,
        private readonly string $language,
        private readonly ?string $tessdataDir,
        private readonly int $timeout,
        private readonly string $modelVersion,
        private readonly bool $preserveInterwordSpaces = false,
    ) {}

    public function recognize(string $imagePath, OcrOptions $options): OcrResult
    {
        $startedAt = hrtime(true);

        $command = $this->recognizeCommand($imagePath, $options);

        $text = $this->run($command)->output();

        $confidence = $options->withConfidence
            ? $this->averageConfidence($this->run([...$command, '-c', 'tessedit_create_tsv=1'])->output())
            : null;

        return new OcrResult(
            text: $text,
            confidence: $confidence,
            durationMs: (int) round((hrtime(true) - $startedAt) / 1_000_000),
            modelVersion: $this->modelVersion,
        );
    }

    public function version(): ?string
    {
        $result = Process::timeout(10)->run([$this->binary, '--version']);

        if ($result->failed()) {
            return null;
        }

        $firstLine = array_first(explode("\n", trim($result->output().$result->errorOutput())));

        return Str::match('/tesseract\s+v?(\S+)/i', $firstLine) ?: null;
    }

    public function availableLanguages(): array
    {
        $result = Process::timeout(10)->run([$this->binary, ...$this->tessdataArguments(), '--list-langs']);

        if ($result->failed()) {
            return [];
        }

        $lines = array_map(trim(...), explode("\n", $result->output()));

        return array_values(array_filter(
            $lines,
            fn (string $line): bool => $line !== '' && ! str_starts_with($line, 'List of available languages'),
        ));
    }

    /**
     * The recognition command for the text pass. The TSV pass appends "-c tessedit_create_tsv=1"
     * rather than the "tsv" config name, because a tessdata dir holding only the model has no configs/ folder.
     *
     * @return list<string>
     */
    private function recognizeCommand(string $imagePath, OcrOptions $options): array
    {
        return [
            $this->binary, $imagePath, 'stdout',
            '-l', $this->language,
            '--psm', (string) $options->mode->psm(),
            ...($this->preserveInterwordSpaces ? ['-c', 'preserve_interword_spaces=1'] : []),
            ...$this->tessdataArguments(),
        ];
    }

    /**
     * @return list<string>
     */
    private function tessdataArguments(): array
    {
        return $this->tessdataDir ? ['--tessdata-dir', $this->tessdataDir] : [];
    }

    /**
     * Run a Tesseract command, turning every failure into a safe exception.
     *
     * @param  list<string>  $command
     *
     * @throws OcrFailedException
     */
    private function run(array $command): ProcessResult
    {
        try {
            $result = Process::timeout($this->timeout)->run($command);
        } catch (ProcessTimedOutException) {
            Log::warning('Tesseract timed out.', ['timeout' => $this->timeout]);

            throw OcrFailedException::timedOut();
        }

        if ($result->successful()) {
            return $result;
        }

        $stderr = $result->errorOutput();

        Log::error('Tesseract failed.', ['exit_code' => $result->exitCode(), 'stderr' => $stderr]);

        if (str_contains($stderr, 'Failed loading language') || str_contains($stderr, 'Error opening data file')) {
            throw OcrFailedException::languageMissing($this->language);
        }

        if (str_contains($stderr, 'Error in pixRead') || str_contains($stderr, 'Unsupported image type')) {
            throw OcrFailedException::unreadableImage();
        }

        throw OcrFailedException::engineFailed();
    }

    /**
     * Average the "conf" column over word rows (level 5) with a known confidence.
     */
    private function averageConfidence(string $tsv): ?float
    {
        $lines = explode("\n", trim($tsv));
        $header = explode("\t", array_shift($lines));
        $levelColumn = array_search('level', $header, true);
        $confColumn = array_search('conf', $header, true);

        if ($levelColumn === false || $confColumn === false) {
            return null;
        }

        $confidences = [];

        foreach ($lines as $line) {
            $row = explode("\t", $line);

            if (($row[$levelColumn] ?? null) !== '5' || ! is_numeric($row[$confColumn] ?? null)) {
                continue;
            }

            $confidence = (float) $row[$confColumn];

            if ($confidence >= 0) {
                $confidences[] = $confidence;
            }
        }

        return $confidences === [] ? null : round(array_sum($confidences) / count($confidences), 1);
    }
}
