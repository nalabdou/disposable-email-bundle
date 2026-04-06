<?php

declare(strict_types=1);

/*
 *  This file is part of the nalabdou/disposable-email-bundle package.
 *
 *  (c) Nadim AL ABDOU <nadim.alabdou@gmail.com>
 *
 *  For the full copyright and license information, please view
 *  the LICENSE file that was distributed with this source code.
 *
 */

namespace Nalabdou\DisposableEmailBundle\Loader;

use Nalabdou\DisposableEmailBundle\Contract\DomainLoaderInterface;
use Nalabdou\DisposableEmailBundle\Exception\DomainLoaderException;

/**
 * Base class for loaders that read plain-text files (one domain per line).
 * Subclass this to add your own file-based sources.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
abstract class AbstractFileLoader implements DomainLoaderInterface
{
    public function isEnabled(): bool
    {
        return true;
    }

    /**
     * Parse a single .txt file into a generator of lowercase domain strings.
     *
     * @return \Generator<string>
     *
     * @throws DomainLoaderException
     */
    protected function parseFile(string $path): \Generator
    {
        if (!\is_readable($path)) {
            throw DomainLoaderException::forLoader($this->getName(), \sprintf('File "%s" is not readable.', $path));
        }

        $handle = \fopen($path, 'r');

        if (false === $handle) {
            throw DomainLoaderException::forLoader($this->getName(), \sprintf('Unable to open file "%s".', $path));
        }

        try {
            while (($line = \fgets($handle)) !== false) {
                $domain = $this->sanitize($line);

                if (null !== $domain) {
                    yield $domain;
                }
            }
        } finally {
            \fclose($handle);
        }
    }

    /**
     * Parse every .txt file in a directory (non-recursive).
     *
     * @return \Generator<string>
     */
    protected function parseDirectory(string $dir): \Generator
    {
        if (!\is_dir($dir)) {
            return;
        }

        $iterator = new \FilesystemIterator(
            $dir,
            \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::CURRENT_AS_FILEINFO,
        );

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && 'txt' === \strtolower($file->getExtension())) {
                yield from $this->parseFile($file->getRealPath());
            }
        }
    }

    /**
     * Normalize and validate a single raw line.
     * Returns null for comments, blank lines, or invalid domains.
     */
    private function sanitize(string $line): ?string
    {
        $domain = \strtolower(\trim($line));

        if ('' === $domain || '#' === $domain[0]) {
            return null;
        }

        // Must contain at least one dot and no whitespace
        if (!\str_contains($domain, '.') || \preg_match('/\s/', $domain)) {
            return null;
        }

        return $domain;
    }
}
