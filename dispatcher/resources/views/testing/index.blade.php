<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Testing Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <style>
        .output-container {
            max-height: 400px;
            overflow-y: auto;
        }
        .test-output {
            font-family: 'Courier New', monospace;
            white-space: pre-wrap;
        }
        .spinner {
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3498db;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8" x-data="testingDashboard()">
        <div class="max-w-6xl mx-auto">
            <!-- Header -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Testing Dashboard</h1>
                        <p class="text-gray-600 mt-2">Run and monitor test cases from the Testing folder</p>
                    </div>
                    <div class="flex gap-3">
                        <button @click="runAllTests()"
                                :disabled="isRunning"
                                class="bg-blue-500 hover:bg-blue-600 disabled:bg-gray-400 text-white px-6 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
                            <div x-show="isRunning" class="spinner"></div>
                            <span x-text="isRunning ? 'Running...' : 'Run All Tests'"></span>
                        </button>
                        <button @click="clearResults()"
                                class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg font-medium transition-colors">
                            Clear Results
                        </button>
                    </div>
                </div>
            </div>

            <!-- Test Files Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                @foreach($testFiles as $testFile)
                <div class="bg-white rounded-lg shadow p-4 border border-gray-200">
                    <div class="flex justify-between items-start mb-3">
                        <h3 class="font-semibold text-gray-800 text-sm">{{ $testFile }}</h3>
                        <span class="text-xs px-2 py-1 rounded"
                              :class="getStatusClass('{{ $testFile }}')"
                              x-text="getStatusText('{{ $testFile }}')">
                        </span>
                    </div>

                    <div class="flex gap-2">
                        <button @click="runSingleTest('{{ $testFile }}')"
                                :disabled="isRunning"
                                class="bg-green-500 hover:bg-green-600 disabled:bg-gray-400 text-white px-3 py-1 rounded text-sm font-medium transition-colors flex items-center gap-1">
                            <div x-show="testStates['{{ $testFile }}']?.running" class="spinner w-3 h-3"></div>
                            <span>Run</span>
                        </button>
                        <button @click="viewResult('{{ $testFile }}')"
                                x-show="testStates['{{ $testFile }}']?.hasResult"
                                class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm font-medium transition-colors">
                            View
                        </button>
                    </div>
                </div>
                @endforeach
            </div>

            <!-- Results Section -->
            <div class="bg-white rounded-lg shadow-lg p-6" x-show="results.length > 0 || selectedResult">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Test Results</h2>

                <!-- Selected Result Detail -->
                <div x-show="selectedResult" class="mb-6">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="text-lg font-semibold" x-text="selectedResult?.test_file"></h3>
                        <button @click="selectedResult = null" class="text-gray-500 hover:text-gray-700">
                            ✕
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div class="bg-gray-50 p-3 rounded">
                            <div class="text-sm text-gray-600">Status</div>
                            <div class="font-medium"
                                 :class="selectedResult?.success ? 'text-green-600' : 'text-red-600'"
                                 x-text="selectedResult?.success ? 'Success' : 'Failed'"></div>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <div class="text-sm text-gray-600">Execution Time</div>
                            <div class="font-medium" x-text="(selectedResult?.execution_time || 0) + 's'"></div>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <div class="text-sm text-gray-600">Command</div>
                            <div class="font-medium text-sm" x-text="selectedResult?.command"></div>
                        </div>
                    </div>

                    <div class="bg-gray-900 text-green-400 p-4 rounded-lg output-container">
                        <div class="text-sm font-medium mb-2">Output:</div>
                        <div class="test-output" x-text="selectedResult?.output || selectedResult?.error || 'No output'"></div>
                    </div>
                </div>

                <!-- Results Summary -->
                <div x-show="!selectedResult && results.length > 0">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div class="bg-green-50 border border-green-200 p-4 rounded-lg">
                            <div class="text-green-800 text-2xl font-bold" x-text="getSuccessCount()"></div>
                            <div class="text-green-600 text-sm">Passed</div>
                        </div>
                        <div class="bg-red-50 border border-red-200 p-4 rounded-lg">
                            <div class="text-red-800 text-2xl font-bold" x-text="getFailureCount()"></div>
                            <div class="text-red-600 text-sm">Failed</div>
                        </div>
                        <div class="bg-blue-50 border border-blue-200 p-4 rounded-lg">
                            <div class="text-blue-800 text-2xl font-bold" x-text="results.length"></div>
                            <div class="text-blue-600 text-sm">Total</div>
                        </div>
                    </div>

                    <!-- Results List -->
                    <div class="space-y-2">
                        <template x-for="result in results" :key="result.test_file">
                            <div class="border border-gray-200 rounded-lg p-4 cursor-pointer hover:bg-gray-50 transition-colors"
                                 @click="viewResult(result.test_file)">
                                <div class="flex justify-between items-center">
                                    <div class="flex items-center gap-3">
                                        <div class="w-3 h-3 rounded-full"
                                             :class="result.success ? 'bg-green-500' : 'bg-red-500'"></div>
                                        <span class="font-medium" x-text="result.test_file"></span>
                                        <span class="text-sm text-gray-500" x-text="result.command"></span>
                                    </div>
                                    <div class="flex items-center gap-3 text-sm text-gray-600">
                                        <span x-text="result.execution_time + 's'"></span>
                                        <span x-text="result.success ? 'Passed' : 'Failed'"
                                              :class="result.success ? 'text-green-600' : 'text-red-600'"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div x-show="results.length === 0 && !selectedResult" class="bg-white rounded-lg shadow-lg p-8 text-center">
                <div class="text-gray-500 text-lg">No test results yet</div>
                <div class="text-gray-400 text-sm mt-2">Run some tests to see results here</div>
            </div>
        </div>
    </div>

    <script>
        function testingDashboard() {
            return {
                results: [],
                selectedResult: null,
                isRunning: false,
                testStates: {},

                init() {
                    // Initialize test states
                    @foreach($testFiles as $testFile)
                    this.testStates['{{ $testFile }}'] = {
                        running: false,
                        hasResult: false,
                        success: null
                    };
                    @endforeach
                },

                async runAllTests() {
                    this.isRunning = true;
                    this.results = [];
                    this.selectedResult = null;

                    // Set all tests as running
                    Object.keys(this.testStates).forEach(testFile => {
                        this.testStates[testFile].running = true;
                        this.testStates[testFile].hasResult = false;
                    });

                    try {
                        const response = await fetch('/testing-dashboard/run-all', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            }
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.results = data.results;

                            // Update test states
                            data.results.forEach(result => {
                                this.testStates[result.test_file] = {
                                    running: false,
                                    hasResult: true,
                                    success: result.success
                                };
                            });
                        } else {
                            alert('Failed to run tests: ' + (data.error || 'Unknown error'));
                        }
                    } catch (error) {
                        console.error('Error running tests:', error);
                        alert('Failed to run tests: ' + error.message);
                    } finally {
                        this.isRunning = false;
                        // Set all running states to false
                        Object.keys(this.testStates).forEach(testFile => {
                            this.testStates[testFile].running = false;
                        });
                    }
                },

                async runSingleTest(testFile) {
                    this.testStates[testFile].running = true;
                    this.testStates[testFile].hasResult = false;

                    try {
                        const response = await fetch('/testing-dashboard/run-test', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify({ test_file: testFile })
                        });

                        const data = await response.json();

                        if (data.success) {
                            // Update or add result
                            const existingIndex = this.results.findIndex(r => r.test_file === testFile);
                            if (existingIndex >= 0) {
                                this.results[existingIndex] = data.result;
                            } else {
                                this.results.push(data.result);
                            }

                            this.testStates[testFile] = {
                                running: false,
                                hasResult: true,
                                success: data.result.success
                            };
                        } else {
                            alert('Failed to run test: ' + (data.error || 'Unknown error'));
                        }
                    } catch (error) {
                        console.error('Error running test:', error);
                        alert('Failed to run test: ' + error.message);
                    } finally {
                        this.testStates[testFile].running = false;
                    }
                },

                viewResult(testFile) {
                    const result = this.results.find(r => r.test_file === testFile);
                    if (result) {
                        this.selectedResult = result;
                    }
                },

                clearResults() {
                    this.results = [];
                    this.selectedResult = null;
                    // Reset test states
                    Object.keys(this.testStates).forEach(testFile => {
                        this.testStates[testFile] = {
                            running: false,
                            hasResult: false,
                            success: null
                        };
                    });
                },

                getStatusClass(testFile) {
                    const state = this.testStates[testFile];
                    if (state?.running) return 'bg-yellow-100 text-yellow-800';
                    if (state?.hasResult) {
                        return state.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                    }
                    return 'bg-gray-100 text-gray-800';
                },

                getStatusText(testFile) {
                    const state = this.testStates[testFile];
                    if (state?.running) return 'Running';
                    if (state?.hasResult) {
                        return state.success ? 'Passed' : 'Failed';
                    }
                    return 'Ready';
                },

                getSuccessCount() {
                    return this.results.filter(r => r.success).length;
                },

                getFailureCount() {
                    return this.results.filter(r => !r.success).length;
                }
            }
        }
    </script>
</body>
</html>
