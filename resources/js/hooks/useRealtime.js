import {useMemo, useState} from 'react';
import {config} from '../lib/config.js';
import {useRealtimePoll} from './useRealtimePoll.js';
import {useRealtimeSse} from './useRealtimeSse.js';

function resolveTransport() {
    const mode = String(config.realtime?.mode || 'auto').toLowerCase();
    const sseEnabled = config.realtime?.sse_enabled !== false;

    if (mode === 'poll') {
        return 'poll';
    }
    if (mode === 'sse') {
        return sseEnabled ? 'sse' : 'poll';
    }
    return sseEnabled ? 'sse' : 'poll';
}

export function useRealtime(props) {
    const initialTransport = useMemo(() => resolveTransport(), []);
    const [transport, setTransport] = useState(initialTransport);

    useRealtimeSse({
        ...props,
        user: transport === 'sse' ? props.user : null,
        onFallback: () => setTransport('poll'),
    });

    useRealtimePoll({
        ...props,
        user: transport === 'poll' ? props.user : null,
    });
}
