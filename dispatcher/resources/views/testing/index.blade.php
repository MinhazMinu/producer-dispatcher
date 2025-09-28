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
                        <button @click="showArgumentsModal('{{ $testFile }}')"
                                class="bg-purple-500 hover:bg-purple-600 text-white px-3 py-1 rounded text-sm font-medium transition-colors">
                            Args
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

            {{-- View and Clear log file --}}
            <!-- Laravel Log Management Section -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">Laravel Log Management</h2>
                        <p class="text-gray-600 text-sm">View and manage your application log file</p>
                    </div>
                    <div class="flex gap-3">
                        <button @click="showLogSection = !showLogSection"
                                class="bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                            <span x-text="showLogSection ? 'Hide Logs' : 'Show Logs'"></span>
                        </button>
                        <button @click="viewLog()"
                                :disabled="isLoadingLog"
                                class="bg-blue-500 hover:bg-blue-600 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
                            <div x-show="isLoadingLog" class="spinner w-4 h-4"></div>
                            <span x-text="isLoadingLog ? 'Loading...' : 'View Log'"></span>
                        </button>
                        <button @click="clearLog()"
                                class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                            Clear Log
                        </button>
                    </div>
                </div>

                <!-- Log Content Display -->
                <div x-show="showLogSection" x-collapse class="mt-4">
                    <div class="bg-gray-900 text-green-400 p-4 rounded-lg">
                        <div class="flex justify-between items-center mb-2">
                            <div class="text-sm font-medium">Log Content:</div>
                            <div class="text-xs text-gray-400" x-text="'Last updated: ' + new Date().toLocaleString()"></div>
                        </div>
                        <div class="output-container">
                            <div class="test-output text-xs" x-text="logContent || 'No log content to display. Click View Log to load the latest log entries.'"></div>
                        </div>
                    </div>
                </div>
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

        <!-- Arguments Modal -->
        <div x-show="showArgumentsForm" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50" @click.self="closeArgumentsModal()">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900" x-text="'Arguments for ' + currentTestFile"></h3>
                        <button @click="closeArgumentsModal()" class="text-gray-400 hover:text-gray-600">
                            ✕
                        </button>
                    </div>

                    <div class="mt-4">
                        <div x-show="commandArguments.length === 0" class="text-gray-500 text-center py-4">
                            No arguments required for this command
                        </div>

                        <div x-show="commandArguments.length > 0" class="space-y-4">
                            <template x-for="arg in commandArguments" :key="arg.name">
                                <div class="space-y-2">
                                    <label class="block text-sm font-medium text-gray-700">
                                        <span x-text="arg.name"></span>
                                        <span x-show="arg.required" class="text-red-500">*</span>
                                        <span x-show="arg.type === 'option'" class="text-blue-500 text-xs">(option)</span>
                                    </label>

                                    <input
                                        type="text"
                                        :placeholder="arg.default || arg.description"
                                        x-model="argumentValues[arg.name]"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">

                                    <div x-show="arg.description" class="text-xs text-gray-500" x-text="arg.description"></div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 mt-6">
                        <button @click="closeArgumentsModal()"
                                class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400 transition-colors">
                            Cancel
                        </button>
                        <button @click="runTestWithArguments()"
                                class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition-colors">
                            Run Test
                        </button>
                    </div>
                </div>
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
                showArgumentsForm: false,
                currentTestFile: '',
                commandArguments: [],
                argumentValues: {},
                // Log management properties
                showLogSection: false,
                logContent: '',
                isLoadingLog: false,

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

                // Helper method to ensure test state is initialized
                ensureTestState(testFile) {
                    if (!this.testStates[testFile]) {
                        this.testStates[testFile] = {
                            running: false,
                            hasResult: false,
                            success: null
                        };
                    }
                },

                async runAllTests() {
                    this.isRunning = true;
                    this.results = [];
                    this.selectedResult = null;

                    // Set all tests as running
                    Object.keys(this.testStates).forEach(testFile => {
                        this.ensureTestState(testFile);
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
                            this.ensureTestState(testFile);
                            this.testStates[testFile].running = false;
                        });
                    }
                },

                async runSingleTest(testFile, customArguments = null) {
                    // Ensure test state is initialized
                    this.ensureTestState(testFile);

                    this.testStates[testFile].running = true;
                    this.testStates[testFile].hasResult = false;

                    try {
                        const response = await fetch('/testing-dashboard/run-test', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify({
                                test_file: testFile,
                                arguments: customArguments || {}
                            })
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

                async showArgumentsModal(testFile) {
                    this.currentTestFile = testFile;
                    this.argumentValues = {};

                    console.log('Requesting arguments for test file:', testFile);

                    try {
                        const response = await fetch('/testing-dashboard/get-arguments', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify({ test_file: testFile })
                        });

                        const data = await response.json();
                        console.log('Arguments response:', data);

                        if (data.success) {
                            this.commandArguments = data.arguments;

                            // Initialize argument values with defaults
                            data.arguments.forEach(arg => {
                                if (arg.default) {
                                    this.argumentValues[arg.name] = arg.default;
                                }
                            });

                            this.showArgumentsForm = true;
                        } else {
                            console.error('Failed to get arguments:', data);
                            alert('Failed to get command arguments: ' + (data.error || 'Unknown error'));
                        }
                    } catch (error) {
                        console.error('Error getting arguments:', error);
                        alert('Failed to get command arguments: ' + error.message);
                    }
                },

                closeArgumentsModal() {
                    this.showArgumentsForm = false;
                    this.currentTestFile = '';
                    this.commandArguments = [];
                    this.argumentValues = {};
                },

                async runTestWithArguments() {
                    // Validate required arguments
                    const missingRequired = this.commandArguments.filter(arg =>
                        arg.required && (!this.argumentValues[arg.name] || this.argumentValues[arg.name].trim() === '')
                    );

                    if (missingRequired.length > 0) {
                        alert('Please fill in all required arguments: ' + missingRequired.map(arg => arg.name).join(', '));
                        return;
                    }

                    // Prepare arguments for the command
                    const preparedArgs = {};
                    this.commandArguments.forEach(arg => {
                        const value = this.argumentValues[arg.name];
                        if (value && value.trim() !== '') {
                            if (arg.type === 'option') {
                                preparedArgs['--' + arg.name] = value.trim();
                            } else {
                                preparedArgs[arg.name] = value.trim();
                            }
                        }
                    });

                    console.log('Running test with arguments:', {
                        testFile: this.currentTestFile,
                        arguments: preparedArgs
                    });

                    // Save the test file name before closing modal
                    const testFileToRun = this.currentTestFile;

                    this.closeArgumentsModal();
                    await this.runSingleTest(testFileToRun, preparedArgs);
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
                },

                async viewLog() {
                    this.isLoadingLog = true;

                    try {
                        // Get CSRF token
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        
                        const headers = {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        };
                        
                        // Add CSRF token if available
                        if (csrfToken) {
                            headers['X-CSRF-TOKEN'] = csrfToken;
                        }
                        
                        const response = await fetch('/testing-dashboard/view-log', {
                            method: 'GET',
                            headers: headers
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.logContent = data.content || 'Log file is empty.';
                            this.showLogSection = true;
                        } else {
                            alert('Failed to load log: ' + (data.error || 'Unknown error'));
                            this.logContent = 'Error loading log file: ' + (data.error || 'Unknown error');
                        }
                    } catch (error) {
                        console.error('Error loading log:', error);
                        alert('Failed to load log: ' + error.message);
                        this.logContent = 'Network error: ' + error.message;
                    } finally {
                        this.isLoadingLog = false;
                    }
                },

                async clearLog() {
                    if (!confirm('Are you sure you want to clear the log file? This action cannot be undone.')) {
                        return;
                    }

                    try {
                        // Get CSRF token
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        
                        const headers = {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        };
                        
                        // Add CSRF token if available
                        if (csrfToken) {
                            headers['X-CSRF-TOKEN'] = csrfToken;
                        }
                        
                        const response = await fetch('/testing-dashboard/clear-log', {
                            method: 'POST',
                            headers: headers
                        });

                        const data = await response.json();

                        if (data.success) {
                            alert('Log file cleared successfully!');
                            this.logContent = 'Log file has been cleared.';
                        } else {
                            alert('Failed to clear log: ' + (data.error || 'Unknown error'));
                        }
                    } catch (error) {
                        console.error('Error clearing log:', error);
                        alert('Failed to clear log: ' + error.message);
                    }
                }
            }
        }
    </script>
</body>
</html>
