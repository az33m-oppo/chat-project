<?php

namespace App\Ai\Agents;

use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatAgent
{
    /**
     * The base URL Ollama is reachable on.
     * Set OLLAMA_URL in your .env (use host.docker.internal if running Laravel in Docker).
     */
    protected string $baseUrl;

    /**
     * The model to use (e.g. llama3, mistral, phi3).
     */
    protected string $model;

    /**
     * Basic system prompt for the assistant.
     */
    protected string $systemPrompt = 'You are a helpful, friendly AI assistant. Keep answers clear and concise.';

    public function __construct()
    {
        $this->baseUrl = rtrim(env('OLLAMA_URL', 'http://localhost:11434'), '/');
        $this->model   = env('OLLAMA_MODEL', 'llama3');
    }

    /**
     * Get a full (non-streamed) response from Ollama.
     */
    public function prompt(string $message): string
    {
        $response = Http::timeout(120)->post("{$this->baseUrl}/api/chat", [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $this->systemPrompt],
                ['role' => 'user', 'content' => $message],
            ],
            'stream' => false,
        ]);

        if ($response->failed()) {
            return 'Error: could not reach Ollama at ' . $this->baseUrl;
        }

        return $response->json('message.content', '');
    }

    /**
     * Stream a real-time response from Ollama as Server-Sent Events (SSE).
     * Frontend should connect via EventSource to the route using this method.
     */
    public function stream(string $message): StreamedResponse
    {
        $baseUrl = $this->baseUrl;
        $model = $this->model;
        $systemPrompt = $this->systemPrompt;

        return response()->stream(function () use ($baseUrl, $model, $systemPrompt, $message) {

            // Flush headers immediately so the browser starts receiving events.
            if (ob_get_level() > 0) {
                ob_end_flush();
            }

            $payload = json_encode([
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $message],
                ],
                'stream' => true,
            ]);

            $ch = curl_init("{$baseUrl}/api/chat");

            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_TIMEOUT => 0, // no timeout, this is a long-lived stream
                // Ollama sends newline-delimited JSON objects, one per token/chunk.
                CURLOPT_WRITEFUNCTION => function ($curlHandle, $chunk) {
                    foreach (explode("\n", trim($chunk)) as $line) {
                        if (trim($line) === '') {
                            continue;
                        }

                        $data = json_decode($line, true);

                        if (! $data) {
                            continue;
                        }

                        $token = $data['message']['content'] ?? '';

                        if ($token !== '') {
                            echo 'data: ' . json_encode(['token' => $token]) . "\n\n";
                            if (ob_get_level() > 0) {
                                ob_flush();
                            }
                            flush();
                        }

                        // Ollama sets "done": true on the final chunk.
                        if (! empty($data['done'])) {
                            echo "data: [DONE]\n\n";
                            if (ob_get_level() > 0) {
                                ob_flush();
                            }
                            flush();
                        }
                    }

                    return strlen($chunk);
                },
            ]);

            $success = curl_exec($ch);

            if ($success === false) {
                echo 'data: ' . json_encode([
                    'error' => 'Could not reach Ollama at ' . $baseUrl,
                ]) . "\n\n";
                echo "data: [DONE]\n\n";
                flush();
            }

            curl_close($ch);

        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no', // tells Nginx not to buffer this response
            'Connection' => 'keep-alive',
        ]);
    }
}