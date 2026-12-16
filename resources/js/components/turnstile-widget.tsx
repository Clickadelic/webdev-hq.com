import { useEffect, useRef, useState } from 'react';

type TurnstileRenderOptions = {
    sitekey: string;
    action: string;
    callback: (token: string) => void;
    'error-callback': () => void;
    'expired-callback': () => void;
};

declare global {
    interface Window {
        turnstile?: {
            render: (container: HTMLElement, options: TurnstileRenderOptions) => string;
            reset: (widgetId?: string) => void;
            remove: (widgetId?: string) => void;
        };
    }
}

let turnstileScriptPromise: Promise<void> | undefined;

function loadTurnstileScript(): Promise<void> {
    if (window.turnstile) {
        return Promise.resolve();
    }

    if (turnstileScriptPromise) {
        return turnstileScriptPromise;
    }

    turnstileScriptPromise = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.defer = true;
        script.onload = () => resolve();
        script.onerror = () => {
            turnstileScriptPromise = undefined;
            reject(new Error('Turnstile failed to load.'));
        };
        document.head.appendChild(script);
    });

    return turnstileScriptPromise;
}

type TurnstileWidgetProps = {
    sitekey: string | null;
    action: string;
    processing: boolean;
};

export default function TurnstileWidget({ sitekey, action, processing }: TurnstileWidgetProps) {
    const containerRef = useRef<HTMLDivElement>(null);
    const widgetIdRef = useRef<string | null>(null);
    const previousProcessing = useRef(processing);
    const [errorMessage, setErrorMessage] = useState<string | null>(null);

    useEffect(() => {
        if (!sitekey) {
            return;
        }

        let isActive = true;

        loadTurnstileScript()
            .then(() => {
                if (!isActive) {
                    return;
                }

                if (!containerRef.current || !window.turnstile) {
                    throw new Error('Turnstile did not initialize.');
                }

                widgetIdRef.current = window.turnstile.render(containerRef.current, {
                    sitekey,
                    action,
                    callback: () => setErrorMessage(null),
                    'error-callback': () => setErrorMessage('Security verification failed. Please reload and try again.'),
                    'expired-callback': () => setErrorMessage('Security verification expired. Please complete it again.'),
                });
            })
            .catch(() => {
                if (isActive) {
                    setErrorMessage('Security verification could not be loaded. Please reload and try again.');
                }
            });

        return () => {
            isActive = false;

            if (widgetIdRef.current && window.turnstile) {
                window.turnstile.remove(widgetIdRef.current);
                widgetIdRef.current = null;
            }
        };
    }, [action, sitekey]);

    useEffect(() => {
        if (previousProcessing.current && !processing && widgetIdRef.current && window.turnstile) {
            window.turnstile.reset(widgetIdRef.current);
            setErrorMessage(null);
        }

        previousProcessing.current = processing;
    }, [processing]);

    return (
        <>
            <div ref={containerRef} />
            {(!sitekey || errorMessage) && <p role="alert">{sitekey ? errorMessage : 'Security verification is not configured.'}</p>}
        </>
    );
}
