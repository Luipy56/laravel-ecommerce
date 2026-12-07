import React, { useEffect, useId, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { api } from '../api';

const SCRIPT_ID = 'cf-turnstile-api';
const SCRIPT_SRC = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

let scriptPromise = null;

function loadTurnstileScript() {
  if (typeof window === 'undefined') {
    return Promise.reject(new Error('no window'));
  }
  if (window.turnstile) {
    return Promise.resolve(window.turnstile);
  }
  if (scriptPromise) {
    return scriptPromise;
  }
  scriptPromise = new Promise((resolve, reject) => {
    const existing = document.getElementById(SCRIPT_ID);
    if (existing) {
      existing.addEventListener('load', () => resolve(window.turnstile));
      existing.addEventListener('error', () => reject(new Error('turnstile script failed')));
      return;
    }
    const script = document.createElement('script');
    script.id = SCRIPT_ID;
    script.src = SCRIPT_SRC;
    script.async = true;
    script.defer = true;
    script.onload = () => resolve(window.turnstile);
    script.onerror = () => {
      scriptPromise = null;
      reject(new Error('turnstile script failed'));
    };
    document.head.appendChild(script);
  });
  return scriptPromise;
}

/**
 * Cloudflare Turnstile challenge. Hidden when site key is not configured.
 */
export default function TurnstileWidget({ onTokenChange, className = '' }) {
  const { t, i18n } = useTranslation();
  const containerRef = useRef(null);
  const widgetIdRef = useRef(null);
  const onTokenChangeRef = useRef(onTokenChange);
  const [siteKey, setSiteKey] = useState(null);
  const [enabled, setEnabled] = useState(false);
  const [loadError, setLoadError] = useState(false);
  const reactId = useId();
  const containerDomId = `cf-turnstile-${reactId.replace(/:/g, '')}`;

  useEffect(() => {
    onTokenChangeRef.current = onTokenChange;
  }, [onTokenChange]);

  useEffect(() => {
    let cancelled = false;
    api.get('auth/turnstile-config')
      .then(({ data }) => {
        if (cancelled || !data?.success) {
          return;
        }
        const next = data.data ?? {};
        setEnabled(!!next.enabled && !!next.site_key);
        setSiteKey(next.site_key || null);
        if (!next.enabled) {
          onTokenChangeRef.current?.('');
        }
      })
      .catch(() => {
        if (!cancelled) {
          setEnabled(false);
          setSiteKey(null);
          onTokenChangeRef.current?.('');
        }
      });
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    if (!enabled || !siteKey || !containerRef.current) {
      return undefined;
    }

    let cancelled = false;

    const renderWidget = async () => {
      try {
        const turnstile = await loadTurnstileScript();
        if (cancelled || !containerRef.current || !turnstile) {
          return;
        }
        if (widgetIdRef.current != null) {
          try {
            turnstile.remove(widgetIdRef.current);
          } catch {
            /* ignore */
          }
          widgetIdRef.current = null;
        }
        containerRef.current.innerHTML = '';
        widgetIdRef.current = turnstile.render(containerRef.current, {
          sitekey: siteKey,
          language: i18n.language || 'auto',
          callback: (token) => {
            onTokenChangeRef.current?.(token || '');
          },
          'expired-callback': () => {
            onTokenChangeRef.current?.('');
          },
          'error-callback': () => {
            onTokenChangeRef.current?.('');
            setLoadError(true);
          },
        });
        setLoadError(false);
      } catch {
        if (!cancelled) {
          setLoadError(true);
          onTokenChangeRef.current?.('');
        }
      }
    };

    renderWidget();

    return () => {
      cancelled = true;
      if (widgetIdRef.current != null && window.turnstile) {
        try {
          window.turnstile.remove(widgetIdRef.current);
        } catch {
          /* ignore */
        }
        widgetIdRef.current = null;
      }
    };
  }, [enabled, siteKey, i18n.language]);

  if (!enabled) {
    return null;
  }

  return (
    <div className={`form-field w-full ${className}`.trim()}>
      <div
        id={containerDomId}
        ref={containerRef}
        className="cf-turnstile"
        data-testid="turnstile-widget"
      />
      {loadError ? (
        <p className="validator-hint text-error mt-1">{t('auth.turnstile_load_error')}</p>
      ) : null}
    </div>
  );
}
