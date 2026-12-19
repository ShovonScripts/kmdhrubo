'use client';

import { Check, Copy } from 'lucide-react';
import { useState } from 'react';

type Props = {
  citationText?: string | null;
  bibtex?: string | null;
};

export function CitationBox({ citationText, bibtex }: Props) {
  const [copied, setCopied] = useState<'apa' | 'bib' | null>(null);

  if (!citationText && !bibtex) {
    return null;
  }

  const copy = async (text: string, kind: 'apa' | 'bib') => {
    await navigator.clipboard.writeText(text);
    setCopied(kind);
    setTimeout(() => setCopied(null), 2000);
  };

  return (
    <div className="kmd-glass kmd-reveal space-y-4 rounded-xl p-6">
      <h2 className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Cite this work
      </h2>

      {citationText ? (
        <div>
          <p className="text-sm text-fg-secondary">{citationText}</p>
          <button
            type="button"
            onClick={() => void copy(citationText, 'apa')}
            className="kmd-btn-glass mt-3 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium"
          >
            {copied === 'apa' ? (
              <Check className="h-3.5 w-3.5" strokeWidth={1.7} aria-hidden="true" />
            ) : (
              <Copy className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
            )}
            <span>{copied === 'apa' ? 'Copied Citation' : 'Copy Citation'}</span>
          </button>
        </div>
      ) : null}

      {bibtex ? (
        <div>
          <pre className="overflow-x-auto rounded-lg border border-[var(--glass-border)] bg-bg/80 p-3.5 font-mono text-xs text-fg-secondary">
            {bibtex}
          </pre>
          <button
            type="button"
            onClick={() => void copy(bibtex, 'bib')}
            className="kmd-btn-glass mt-3 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium"
          >
            {copied === 'bib' ? (
              <Check className="h-3.5 w-3.5" strokeWidth={1.7} aria-hidden="true" />
            ) : (
              <Copy className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
            )}
            <span>{copied === 'bib' ? 'Copied BibTeX' : 'Copy BibTeX'}</span>
          </button>
        </div>
      ) : null}
    </div>
  );
}
