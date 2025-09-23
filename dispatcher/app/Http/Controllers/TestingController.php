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
     * Run all test cases
     */
    public function runAllTests()
    {
        $testFiles = $this->getTestFiles();
        $results = [];

        foreach ($testFiles as $testFile) {
            $results[] = $this->runSingleTest($testFile);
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

        if (!$testFile || !in_array($testFile, $this->getTestFiles())) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid test file'
            ], 400);
        }

        $result = $this->runSingleTest($testFile);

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
    private function runSingleTest($testFile)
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
            // Create process to run artisan command
            $process = new Process([
                'php',
                $artisanPath,
                $commandName
            ], base_path());

            $process->setTimeout(60); // 60 seconds timeout
            $process->run();

            $endTime = microtime(true);
            $executionTime = round($endTime - $startTime, 2);

            $success = $process->isSuccessful();
            $output = $process->getOutput();
            $errorOutput = $process->getErrorOutput();

            return [
                'test_file' => $testFile,
                'command' => $commandName,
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
            return trim($matches[1]);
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
}
