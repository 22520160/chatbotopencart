<?php

/**
 * ITX Chatbot API Test Endpoint
 * Tests API connection without processing full chat context
 */

// Set content type to JSON
header('Content-Type: application/json');

// Enable CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

try {
    // Get test parameters
    $api_provider = $_POST['api_provider'] ?? '';
    $api_key = $_POST['api_key'] ?? '';
    $model = $_POST['model'] ?? '';
    $cloudflare_account_id = $_POST['cloudflare_account_id'] ?? '';
    $ollama_server_url = $_POST['ollama_server_url'] ?? '';

    // Basic validation
    if (empty($api_provider) || empty($model)) {
        echo json_encode(['error' => 'Missing required parameters: API provider and model.']);
        exit;
    }

    // Check API key requirement for providers that need it
    if ($api_provider !== 'ollama' && empty($api_key)) {
        echo json_encode(['error' => 'API key is required for ' . $api_provider . ' provider.']);
        exit;
    }

    // Load AI client library
    require_once(__DIR__ . '/ai_client.php');

    // Create AI client instance
    $ai_client = new \ItxChatbot\AiClient($api_provider, $api_key, $model, $cloudflare_account_id, $ollama_server_url);

    // Test with a simple message
    $test_message = "Hello, this is a test message. Please respond with 'Test successful' if you can hear me.";
    $response = $ai_client->sendMessage($test_message, [], 'You are a helpful AI assistant. Respond briefly to test messages.');

    if (!empty($response)) {
        echo json_encode([
            'success' => 'API connection successful! Response: ' . substr($response, 0, 100) . (strlen($response) > 100 ? '...' : '')
        ]);
    } else {
        echo json_encode([
            'error' => 'API connected but no response received. Check your model and API key.'
        ]);
    }
} catch (Exception $e) {
    error_log('AI Chatbot Test Error: ' . $e->getMessage());
    echo json_encode([
        'error' => 'API test failed: ' . $e->getMessage()
    ]);
} catch (Error $e) {
    error_log('AI Chatbot Test Fatal Error: ' . $e->getMessage());
    echo json_encode([
        'error' => 'API test failed: ' . $e->getMessage()
    ]);
}
