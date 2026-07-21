<?php

use Illuminate\Support\Facades\Route;
use App\Ai\Agents\ChatAgent;

Route::get('/chat', function () {
    return view('chat');
});
Route::get('/test-ai', function (\App\Ai\Agents\ChatAgent $agent) {
    return $agent->prompt('Say hello in one sentence.');
});
Route::get('/chat/stream', function (\Illuminate\Http\Request $request, ChatAgent $agent) {
    $message = $request->query('message', '');

    if (trim($message) === '') {
        abort(400, 'Message is required');
    }

    return $agent->stream($message);
});