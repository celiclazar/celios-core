<?php

namespace Celios\Core\Services\Security;

use Celios\Core\Exceptions\MalwareDetectedException;
use Illuminate\Http\UploadedFile;

interface FileScannerInterface
{
    /**
     * Scan an uploaded file or path for malware and viruses.
     *
     * @return bool True if clean
     *
     * @throws MalwareDetectedException If malware/virus is detected.
     */
    public function scan(UploadedFile|string $file): bool;
}
