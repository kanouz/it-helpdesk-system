<?php
// config/groq.php

function getGroqApiKey(): string
{
    $apiKey = getenv('GROQ_API_KEY');
    return is_string($apiKey) ? trim($apiKey) : '';
}

function askGroq(array $messages, ?string $model = null): string
{
    $apiKey = getGroqApiKey();

    if ($apiKey === '') {
        throw new RuntimeException('Groq API key is missing. Set the GROQ_API_KEY environment variable for the web server.');
    }

    // Llama 3.1 8B was retired for Free/Developer Groq accounts.
    $model = $model ?: 'openai/gpt-oss-20b';

    $payload = [
        'model' => $model,
        'messages' => $messages,
        'temperature' => 0.7,
        'max_tokens' => 800,
    ];

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError !== '') {
        throw new RuntimeException('Groq request failed: ' . $curlError);
    }

    if ($httpCode >= 400) {
        $errorData = json_decode($response, true);
        $message = $errorData['error']['message'] ?? 'Unknown Groq API error.';
        throw new RuntimeException('Groq API error: ' . $message . ' (HTTP ' . $httpCode . ')');
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded) || empty($decoded['choices'][0]['message']['content'])) {
        throw new RuntimeException('Invalid response from Groq API.');
    }

    return trim($decoded['choices'][0]['message']['content']);
}
