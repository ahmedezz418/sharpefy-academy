import axios from 'axios';

export async function fetchAssistantState() {
    const { data } = await axios.get('/assistant');
    return data;
}

export async function updateAssistantConsent(accepted, version) {
    const { data } = await axios.put('/assistant/consent', { accepted, version });
    return data;
}

export async function fetchConversation(conversationId) {
    const { data } = await axios.get(`/assistant/conversations/${conversationId}`);
    return data;
}

/**
 * Streams an SSE response from POST /assistant/stream.
 * Parses `event: delta` and `event: done` frames.
 */
export async function streamAssistantPrompt(payload, { onDelta, onDone }) {
    const csrf =
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
        decodeURIComponent(
            document.cookie
                .split('; ')
                .find((row) => row.startsWith('XSRF-TOKEN='))
                ?.split('=')[1] || '',
        );

    const response = await fetch('/assistant/stream', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'text/event-stream, application/json',
            ...(csrf ? { 'X-XSRF-TOKEN': csrf } : {}),
        },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
    });

    if (!response.ok) {
        let errData = {};
        try {
            errData = await response.json();
        } catch {
            // Non-JSON error
        }
        const message =
            errData?.message ||
            Object.values(errData?.errors || {}).flat()[0] ||
            'Request failed';
        const error = new Error(message);
        error.status = response.status;
        throw error;
    }

    const reader = response.body?.getReader();
    const decoder = new TextDecoder();
    let buffer = '';

    if (!reader) {
        const raw = await response.text();
        parseSseChunk(raw, { onDelta, onDone });
        return;
    }

    while (true) {
        const { done, value } = await reader.read();
        if (done) break;
        buffer += decoder.decode(value, { stream: true });
        const frames = buffer.split('\n\n');
        buffer = frames.pop() || '';
        for (const frame of frames) {
            parseSseChunk(frame, { onDelta, onDone });
        }
    }
    if (buffer.trim()) {
        parseSseChunk(buffer, { onDelta, onDone });
    }
}

function parseSseChunk(frame, { onDelta, onDone }) {
    const lines = frame.split('\n');
    let event = 'message';
    let dataStr = '';
    for (const line of lines) {
        if (line.startsWith('event:')) event = line.slice(6).trim();
        else if (line.startsWith('data:')) dataStr += line.slice(5).trim();
    }
    if (!dataStr) return;
    try {
        const parsed = JSON.parse(dataStr);
        if (event === 'delta' && parsed.text) onDelta?.(parsed.text);
        else if (event === 'done') onDone?.(parsed);
    } catch {
        // Ignore malformed frame
    }
}
