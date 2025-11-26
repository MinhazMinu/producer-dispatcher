<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class TestingController extends Controller
{
    /**
     * Display the testing dashboard
     */
    public function index()
    {
        $testFiles = $this->getTestFiles();
        return view('testing.index', compact('testFiles'));
    }

    /**
     * Debug endpoint to check available test files
     */
    public function debugFiles()
    {
        $testFiles = $this->getTestFiles();
        return response()->json([
            'success' => true,
            'files' => $testFiles,
            'path' => app_path('Console/Commands/Testing'),
            'path_exists' => File::exists(app_path('Console/Commands/Testing'))
        ]);
    }

    /**
     * Run all test cases
     */
    public function runAllTests()
    {
        $testFiles = $this->getTestFiles();
        $results = [];

        foreach ($testFiles as $testFile) {
            $results[] = $this->runSingleTest($testFile, []);
        }

        return response()->json([
            'success' => true,
            'results' => $results
        ]);
    }

    /**
     * Run a specific test case
     */
    public function runTest(Request $request)
    {
        $testFile = $request->input('test_file');
        $arguments = $request->input('arguments', []);

        // Debug logging
        $availableFiles = $this->getTestFiles();
        Log::info('Run test request', [
            'requested_file' => $testFile,
            'available_files' => $availableFiles,
            'arguments' => $arguments
        ]);

        if (!$testFile || !in_array($testFile, $availableFiles)) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid test file',
                'debug' => [
                    'requested' => $testFile,
                    'available' => $availableFiles
                ]
            ], 400);
        }

        $result = $this->runSingleTest($testFile, $arguments);

        return response()->json([
            'success' => true,
            'result' => $result
        ]);
    }
    /**
     * Get all test files from the Testing folder
     */
    private function getTestFiles()
    {
        $testingPath = app_path('Console/Commands/Testing');

        if (!File::exists($testingPath)) {
            return [];
        }

        $files = File::files($testingPath);
        $testFiles = [];

        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $testFiles[] = $file->getFilenameWithoutExtension();
            }
        }

        return $testFiles;
    }

    /**
     * Run a single test file and capture output
     */
    private function runSingleTest($testFile, $arguments = [])
    {
        $artisanPath = base_path('artisan');
        $commandName = $this->getCommandName($testFile);

        if (!$commandName) {
            return [
                'test_file' => $testFile,
                'success' => false,
                'error' => 'Could not determine command name',
                'output' => '',
                'execution_time' => 0
            ];
        }

        $startTime = microtime(true);

        try {
            // Build command array with arguments
            $command = ['php', $artisanPath, $commandName];

            // Add arguments to command
            if (!empty($arguments)) {
                foreach ($arguments as $key => $value) {
                    if (is_numeric($key)) {
                        // Positional argument
                        $command[] = $value;
                    } else {
                        // Named argument/option
                        if (strpos($key, '--') === 0) {
                            // Option with value: --option=value
                            $command[] = $key . '=' . $value;
                        } else {
                            // Regular argument
                            $command[] = $key;
                            if ($value !== null && $value !== '') {
                                $command[] = $value;
                            }
                        }
                    }
                }
            }

            // Create process to run artisan command
            $process = new Process($command, base_path());

            $process->setTimeout(60); // 60 seconds timeout
            $process->run();

            $endTime = microtime(true);
            $executionTime = round($endTime - $startTime, 2);

            $success = $process->isSuccessful();
            $output = $process->getOutput();
            $errorOutput = $process->getErrorOutput();

            return [
                'test_file' => $testFile,
                'command' => implode(' ', $command),
                'success' => $success,
                'output' => $output ?: $errorOutput,
                'error_output' => $errorOutput,
                'execution_time' => $executionTime,
                'exit_code' => $process->getExitCode()
            ];
        } catch (ProcessFailedException $exception) {
            $endTime = microtime(true);
            $executionTime = round($endTime - $startTime, 2);

            Log::error('Test execution failed', [
                'test_file' => $testFile,
                'command' => $commandName,
                'arguments' => $arguments,
                'exception' => $exception->getMessage()
            ]);

            return [
                'test_file' => $testFile,
                'command' => $commandName,
                'success' => false,
                'error' => $exception->getMessage(),
                'output' => '',
                'execution_time' => $executionTime
            ];
        } catch (\Exception $exception) {
            $endTime = microtime(true);
            $executionTime = round($endTime - $startTime, 2);

            Log::error('Unexpected error during test execution', [
                'test_file' => $testFile,
                'arguments' => $arguments,
                'exception' => $exception->getMessage()
            ]);

            return [
                'test_file' => $testFile,
                'command' => $commandName,
                'success' => false,
                'error' => 'Unexpected error: ' . $exception->getMessage(),
                'output' => '',
                'execution_time' => $executionTime
            ];
        }
    }

    /**
     * Extract command name from test file
     */
    private function getCommandName($testFile)
    {
        $filePath = app_path("Console/Commands/Testing/{$testFile}.php");

        if (!File::exists($filePath)) {
            return null;
        }

        $content = File::get($filePath);

        // Try to extract the signature from the file
        if (preg_match('/protected\s+\$signature\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $matches)) {
            $signature = trim($matches[1]);

            // Extract just the command name (everything before first space or {)
            if (preg_match('/^([^\s{]+)/', $signature, $commandMatches)) {
                $commandName = $commandMatches[1];
                Log::info('Command name extracted', [
                    'test_file' => $testFile,
                    'full_signature' => $signature,
                    'extracted_command' => $commandName
                ]);
                return $commandName;
            }

            return $signature;
        }

        // Fallback: convert filename to kebab-case command
        return $this->convertToKebabCase($testFile);
    }

    /**
     * Convert PascalCase to kebab-case
     */
    private function convertToKebabCase($string)
    {
        return strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $string));
    }

    /**
     * Get command arguments/options from signature
     */
    public function getCommandArguments(Request $request)
    {
        $testFile = $request->input('test_file');

        // Debug logging
        $availableFiles = $this->getTestFiles();
        Log::info('Get arguments request', [
            'requested_file' => $testFile,
            'available_files' => $availableFiles
        ]);

        if (!$testFile || !in_array($testFile, $availableFiles)) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid test file',
                'debug' => [
                    'requested' => $testFile,
                    'available' => $availableFiles
                ]
            ], 400);
        }

        $arguments = $this->parseCommandSignature($testFile);

        return response()->json([
            'success' => true,
            'arguments' => $arguments
        ]);
    }

    /**
     * Parse command signature to extract arguments and options
     */
    private function parseCommandSignature($testFile)
    {
        $filePath = app_path("Console/Commands/Testing/{$testFile}.php");

        if (!File::exists($filePath)) {
            return [];
        }

        $content = File::get($filePath);

        // Try to extract the signature from the file
        if (preg_match('/protected\s+\$signature\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $matches)) {
            $signature = trim($matches[1]);
            return $this->parseSignatureString($signature);
        }

        return [];
    }

    /**
     * Parse signature string to extract arguments and options
     */
    private function parseSignatureString($signature)
    {
        $arguments = [];

        // Remove command name (everything before first space or {)
        $parts = preg_split('/\s+/', $signature, 2);
        if (count($parts) < 2) {
            return [];
        }

        $argsString = $parts[1];

        // Match all {argument} and {--option} patterns
        preg_match_all('/\{([^}]+)\}/', $argsString, $matches);

        foreach ($matches[1] as $match) {
            $argument = [
                'name' => '',
                'type' => 'argument',
                'required' => true,
                'default' => null,
                'description' => ''
            ];

            // Check if it's an option (starts with --)
            if (strpos($match, '--') === 0) {
                $argument['type'] = 'option';
                $match = substr($match, 2); // Remove --
            }

            // Split by : to get description
            $parts = explode(' : ', $match, 2);
            $nameAndDefault = $parts[0];
            $argument['description'] = isset($parts[1]) ? $parts[1] : '';

            // Check for default value (name=default)
            if (strpos($nameAndDefault, '=') !== false) {
                list($name, $default) = explode('=', $nameAndDefault, 2);
                $argument['name'] = $name;
                $argument['default'] = $default;
                $argument['required'] = false;
            } else {
                // Check if optional (name?)
                if (substr($nameAndDefault, -1) === '?') {
                    $argument['name'] = substr($nameAndDefault, 0, -1);
                    $argument['required'] = false;
                } else {
                    $argument['name'] = $nameAndDefault;
                }
            }

            $arguments[] = $argument;
        }

        return $arguments;
    }

    /**
     * View Laravel log file content
     */
    public function viewLog()
    {
        try {

            //make storage path dynamic to fatch current date logfile  laravel-2025-11-17

            $logFile = 'laravel-' . date('Y-m-d') . '.log';

            $logPath = storage_path('logs/' . $logFile);

            if (!File::exists($logPath)) {
                return response()->json([
                    'success' => true,
                    'content' => 'Log file does not exist yet.',
                    'file_path' => $logPath
                ]);
            }

            // Get file size
            $fileSize = File::size($logPath);

            // If file is too large (>5MB), only read the last portion
            if ($fileSize > 5 * 1024 * 1024) {
                // Read last 500KB of the file
                $handle = fopen($logPath, 'r');
                fseek($handle, max(0, $fileSize - 512000)); // 500KB from end
                $content = fread($handle, 512000);
                fclose($handle);

                // Add notice about truncation
                $content = "... [Log truncated - showing last ~500KB] ...\n\n" . $content;
            } else {
                $content = File::get($logPath);
            }

            return response()->json([
                'success' => true,
                'content' => $content,
                'file_size' => $this->formatFileSize($fileSize),
                'file_path' => $logPath
            ]);
        } catch (\Exception $exception) {
            // Don't try to log this error since logging might be what's causing the issue
            return response()->json([
                'success' => false,
                'error' => 'Failed to read log file: ' . $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Clear Laravel log file
     */
    public function clearLog()
    {
        // Completely bypass Laravel's response system to avoid any middleware issues
        try {

            $logFile = 'laravel-' . date('Y-m-d') . '.log';

            $logPath = storage_path('logs/' . $logFile);

            if (file_exists($logPath)) {
                $originalSize = filesize($logPath);

                // Clear the log file
                file_put_contents($logPath, '');

                // Send direct JSON response
                header('Content-Type: application/json');
                header('Cache-Control: no-cache, must-revalidate');

                echo json_encode([
                    'success' => true,
                    'message' => 'Log file cleared successfully',
                    'original_size' => $originalSize,
                    'cleared_at' => date('Y-m-d H:i:s')
                ]);
                exit;
            } else {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Log file does not exist - nothing to clear'
                ]);
                exit;
            }
        } catch (\Throwable $exception) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to clear log file: ' . $exception->getMessage()
            ]);
            exit;
        }
    }
    /**
     * Format file size in human readable format
     */
    private function formatFileSize($bytes)
    {
        if ($bytes == 0) return '0 B';

        $units = ['B', 'KB', 'MB', 'GB'];
        $factor = floor(log($bytes, 1024));

        return sprintf('%.2f %s', $bytes / pow(1024, $factor), $units[$factor]);
    }
}
