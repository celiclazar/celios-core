<?php

namespace Celios\Core\Services\Security;

use Celios\Core\Exceptions\MalwareDetectedException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class ClamAvFileScanner implements FileScannerInterface
{
    /**
     * Scan an uploaded file or path for malware using ClamAV daemon or CLI.
     */
    public function scan(UploadedFile|string $file): bool
    {
        $filePath = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $failClosed = (bool) config('security.scanner.fail_closed', false);

        if (! is_string($filePath) || $filePath === '' || ! is_file($filePath) || ! is_readable($filePath)) {
            Log::warning('[SECURITY_SCANNER] File does not exist or is unreadable for scanning', ['path' => $filePath]);

            if ($failClosed) {
                throw new \RuntimeException('File is missing or unreadable for security scanning and fail_closed policy is active.');
            }

            return true;
        }

        // 1. Try scanning via ClamAV Socket / Network Daemon
        $daemonResult = $this->scanViaDaemon($filePath);
        if ($daemonResult !== null) {
            return $daemonResult;
        }

        // 2. Try scanning via clamscan CLI binary (opt-in only to prevent OOM under concurrency)
        $binaryResult = $this->scanViaBinary($filePath);
        if ($binaryResult !== null) {
            return $binaryResult;
        }

        // 3. Fallback when ClamAV is unavailable
        if ($failClosed) {
            throw new \RuntimeException('Security antivirus scanner is unavailable and fail_closed policy is active.');
        }

        Log::info('[SECURITY_SCANNER] ClamAV daemon/binary unavailable; skipping file scan according to fail_open policy.');

        return true;
    }

    /**
     * Connect to clamd via UNIX or TCP socket and scan stream or path.
     */
    protected function scanViaDaemon(string $filePath): ?bool
    {
        $socketPath = config('security.scanner.clamav.socket', '/var/run/clamav/clamd.ctl');
        $host = config('security.scanner.clamav.host', '127.0.0.1');
        $port = (int) config('security.scanner.clamav.port', 3310);
        $timeout = (int) config('security.scanner.clamav.timeout', 10);

        $socket = null;

        // Try UNIX domain socket first
        if (file_exists($socketPath)) {
            $socket = @fsockopen('unix://'.$socketPath, -1, $errno, $errstr, $timeout);
        }

        // Fall back to TCP socket
        if (! $socket && $host && $port) {
            $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        }

        if (! $socket) {
            return null;
        }

        stream_set_timeout($socket, $timeout);

        // Stream file bytes using zINSTREAM protocol so remote/containerized clamd works without shared filesystem paths
        $streamHandle = @fopen($filePath, 'rb');
        if ($streamHandle === false) {
            fclose($socket);

            return null;
        }

        fwrite($socket, "zINSTREAM\0");
        while (! feof($streamHandle)) {
            $chunk = fread($streamHandle, 8192);
            if ($chunk === false || $chunk === '') {
                break;
            }
            fwrite($socket, pack('N', strlen($chunk)).$chunk);
        }
        fclose($streamHandle);
        fwrite($socket, pack('N', 0));

        $response = trim((string) fgets($socket), "\0\r\n ");
        fclose($socket);

        if (empty($response)) {
            return null;
        }

        // Response format: "/path/to/file: OK" or "/path/to/file: Eicar-Signature FOUND"
        if (str_ends_with($response, 'OK')) {
            return true;
        }

        if (str_contains($response, 'FOUND')) {
            $virusName = trim(explode(':', $response)[1] ?? 'Unknown');
            $virusName = str_replace('FOUND', '', $virusName);
            $virusName = trim($virusName);

            Log::alert('[SECURITY_AUDIT] Malware detected by ClamAV daemon', [
                'file' => basename($filePath),
                'virus' => $virusName,
                'raw_response' => $response,
            ]);

            throw new MalwareDetectedException("Malware detected in uploaded file: {$virusName}", $virusName);
        }

        return null;
    }

    /**
     * Execute clamscan CLI binary (disabled by default; opt-in via CLAMAV_ALLOW_CLI_FALLBACK=true).
     */
    protected function scanViaBinary(string $filePath): ?bool
    {
        if (! (bool) config('security.scanner.clamav.allow_cli_fallback', false)) {
            return null;
        }

        $binary = (string) config('security.scanner.clamav.binary_path', '/usr/bin/clamscan');

        if ($binary === '' || ! is_file($binary) || ! is_executable($binary)) {
            return null;
        }

        $process = new Process([$binary, '--no-summary', '--', $filePath]);
        $process->setTimeout(max(10, (int) config('security.scanner.clamav.timeout', 10) * 3));

        try {
            $process->run();
        } catch (\Throwable $e) {
            Log::warning('[SECURITY_SCANNER] clamscan CLI execution failed', [
                'file' => basename($filePath),
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        $returnCode = $process->getExitCode();

        // 0 = Clean, 1 = Infected, 2 = Error
        if ($returnCode === 0) {
            return true;
        }

        if ($returnCode === 1) {
            $rawOutput = trim($process->getOutput().' '.$process->getErrorOutput());
            Log::alert('[SECURITY_AUDIT] Malware detected by clamscan CLI', [
                'file' => basename($filePath),
                'output' => $rawOutput,
            ]);

            throw new MalwareDetectedException('Malware detected in uploaded file: '.$rawOutput);
        }

        return null;
    }
}
