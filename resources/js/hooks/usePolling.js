import { useEffect, useRef } from 'react';

/**
 * Calls `task` repeatedly, waiting `intervalMs` AFTER each call finishes (so requests never overlap).
 *
 * options.enabled   - polling runs only while true
 * options.immediate - run once right away instead of waiting a full interval first
 * options.resetKey  - changing it restarts the polling loop (e.g. a different ticket)
 */
export default function usePolling(task, intervalMs, { enabled = true, immediate = true, resetKey } = {}) {
    const taskRef = useRef(task);
    const immediateRef = useRef(immediate);

    useEffect(() => {
        taskRef.current = task;
        immediateRef.current = immediate;
    });

    useEffect(() => {
        if (!enabled) return undefined;

        let cancelled = false;
        let timer;

        const run = async () => {
            try {
                await taskRef.current();
            } catch {
                // The task reports its own errors; polling carries on regardless.
            }
            if (!cancelled) timer = setTimeout(run, intervalMs);
        };

        if (immediateRef.current) run();
        else timer = setTimeout(run, intervalMs);

        return () => {
            cancelled = true;
            clearTimeout(timer);
        };
    }, [enabled, intervalMs, resetKey]);
}
