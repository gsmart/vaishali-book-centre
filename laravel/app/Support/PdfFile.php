<?php

namespace App\Support;

use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\ExecutableFinder;

/** Reads a PDF with the Poppler tools of the server (pdfinfo and pdftoppm). */
class PdfFile
{
    private const LONG_SIDE = 1600;

    private function __construct(private readonly string $path) {}

    public static function open(string $path): self
    {
        return new self($path);
    }

    public static function isSupported(): bool
    {
        return self::tool('pdfinfo') && self::tool('pdftoppm');
    }

    public function pages(): int
    {
        $result = Process::timeout(30)->run([self::toolOrFail('pdfinfo'), $this->path]);
        $pages = preg_match('/^Pages:\s+(\d+)/m', $result->output(), $found) ? (int) $found[1] : 0;
        $most = config('vbc.reader.max_pages');

        if (! $result->successful() || ! $pages) {
            self::refuse('This PDF could not be read. If it has a password, please save it without one.');
        }

        if ($pages > $most) {
            self::refuse("This PDF has {$pages} pages. The most is {$most}; please split it.");
        }

        return $pages;
    }

    /** One page as JPEG. */
    public function picture(int $page): string
    {
        $result = Process::timeout(60)->run([
            self::toolOrFail('pdftoppm'), '-jpeg', '-jpegopt', 'quality=88', '-scale-to', (string) self::LONG_SIDE,
            '-f', (string) $page, '-l', (string) $page, '-singlefile', $this->path,
        ]);

        if (! $result->successful() || $result->output() === '') {
            self::refuse("Page {$page} of the PDF could not be read.");
        }

        return $result->output();
    }

    private static function tool(string $name): ?string
    {
        // Web servers often start without Homebrew's folder in the path.
        return (new ExecutableFinder)->find($name, null, array_filter([config('vbc.reader.poppler'), '/usr/bin', '/usr/local/bin', '/opt/homebrew/bin']));
    }

    private static function toolOrFail(string $name): string
    {
        return self::tool($name) ?? self::refuse('This server cannot read PDFs yet: the Poppler tools are not installed.');
    }

    private static function refuse(string $message): never
    {
        throw ValidationException::withMessages(['pdf' => $message]);
    }
}
